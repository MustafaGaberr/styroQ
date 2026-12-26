<?php

namespace App\Console\Commands;

use App\Models\Shop\Order;
use App\Services\OrderPaymentReconciliationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ReconcilePendingOrders extends Command
{
    protected $signature = 'orders:reconcile-pending {--limit=25 : Maximum orders to check per run} {--min-age=2 : Minimum minutes since invoice initiation before first check}';

    protected $description = 'Periodically reconcile pending MyFatoorah invoices against authoritative gateway status.';

    public function handle(OrderPaymentReconciliationService $reconciler): int
    {
        $lock = Cache::lock('orders:reconcile-pending', 600);
        if (! $lock->get()) {
            $this->info('Reconciliation already running; skipping overlapping run.');
            Log::info('orders:reconcile-pending skipped due to active lock');

            return self::SUCCESS;
        }

        $summary = [
            'checked' => 0,
            'paid' => 0,
            'failed' => 0,
            'expired' => 0,
            'cancelled' => 0,
            'pending' => 0,
            'errors' => 0,
        ];

        try {
            $limit = max(1, min(100, (int) $this->option('limit')));
            $minAge = max(0, (int) $this->option('min-age'));
            $now = now();

            $orders = Order::query()
                ->where('status', 0)
                ->whereNotNull('mf_invoice_id')
                ->where(function ($q) {
                    $q->whereNull('mf_last_status')
                        ->orWhereNotIn('mf_last_status', ['Expired', 'Canceled', 'Cancelled']);
                })
                ->where(function ($q) use ($now, $minAge) {
                    $q->where(function ($first) use ($now, $minAge) {
                        $first->whereNull('mf_verified_at')
                            ->whereRaw('COALESCE(mf_invoice_started_at, created_at) <= ?', [$now->copy()->subMinutes($minAge)]);
                    })->orWhere(function ($recent) use ($now) {
                        $recent->where('created_at', '>=', $now->copy()->subHours(24))
                            ->where('mf_verified_at', '<=', $now->copy()->subMinutes(5));
                    })->orWhere(function ($aging) use ($now) {
                        $aging->where(function ($window) use ($now) {
                            $window->where('created_at', '>=', $now->copy()->subDays(14))
                                ->orWhere(function ($expiry) use ($now) {
                                    $expiry->whereNotNull('mf_invoice_expires_at')
                                        ->where('mf_invoice_expires_at', '>=', $now->copy()->subHours(6));
                                });
                        })->where('mf_verified_at', '<=', $now->copy()->subHour());
                    });
                })
                ->orderByRaw('CASE WHEN mf_verified_at IS NULL THEN 0 ELSE 1 END ASC')
                ->orderBy('mf_verified_at')
                ->orderBy('id')
                ->limit($limit)
                ->get();

            foreach ($orders as $order) {
                $summary['checked']++;
                try {
                    $result = $reconciler->reconcileOrder($order);
                    $statusKey = strtolower($result['gateway_status']);
                    if (in_array($statusKey, ['canceled', 'cancelled'], true)) {
                        $summary['cancelled']++;
                    } elseif (array_key_exists($statusKey, $summary)) {
                        $summary[$statusKey]++;
                    } else {
                        $summary['pending']++;
                    }
                } catch (\Throwable $e) {
                    // Never treat transient API/network failures as payment failures.
                    $summary['errors']++;
                    Log::warning('Pending order reconciliation failed transiently', [
                        'order_id' => $order->id,
                        'mf_invoice_id' => $order->mf_invoice_id,
                        'error' => substr($e->getMessage(), 0, 200),
                    ]);
                }
            }

            $this->info('Reconciliation complete: '.json_encode($summary));
            Log::info('orders:reconcile-pending completed', $summary);

            return self::SUCCESS;
        } finally {
            $lock->release();
        }
    }
}
