<?php

namespace App\Services;

use App\Models\Shop\Order;
use Carbon\Carbon;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use MyFatoorah\Library\API\Payment\MyFatoorahPaymentStatus;

class OrderPaymentReconciliationService
{
    /** @var array<string, mixed> */
    private array $mfConfig;

    private ?Closure $gatewayStatusFetcher;

    public function __construct(?Closure $gatewayStatusFetcher = null)
    {
        $this->mfConfig = [
            'apiKey' => config('myfatoorah.api_key'),
            'isTest' => config('myfatoorah.test_mode'),
            'countryCode' => config('myfatoorah.country_iso'),
        ];
        $this->gatewayStatusFetcher = $gatewayStatusFetcher;
    }

    public function fetchInvoiceById(string $invoiceId): object
    {
        return $this->fetchInvoice($invoiceId, 'InvoiceId');
    }

    public function fetchInvoiceByPaymentId(string $paymentId): object
    {
        return $this->fetchInvoice($paymentId, 'PaymentId');
    }

    private function fetchInvoice(string $key, string $keyType): object
    {
        if ($this->gatewayStatusFetcher !== null) {
            return ($this->gatewayStatusFetcher)($key, $keyType);
        }

        $gateway = new MyFatoorahPaymentStatus($this->mfConfig);

        return $gateway->getPaymentStatus($key, $keyType);
    }

    /**
     * Query MyFatoorah for an order's bound invoice and reconcile local state.
     * Throws on gateway transport errors without altering any local order state.
     *
     * @return array{order: Order, gateway_status: string, changed: bool, late_paid_on_inactive: bool, invoice: object}
     */
    public function reconcileOrder(Order $order): array
    {
        abort_if(empty($order->mf_invoice_id), 409);

        $invoice = $this->fetchInvoiceById((string) $order->mf_invoice_id);
        $result = $this->applyGatewayInvoice($invoice, $order);
        $result['invoice'] = $invoice;

        return $result;
    }

    /**
     * Validate and apply an authoritative MyFatoorah invoice payload to the bound order.
     * Preserves fulfillment_status and archived_at on late paid confirmations.
     *
     * @return array{order: Order, gateway_status: string, changed: bool, late_paid_on_inactive: bool}
     */
    public function applyGatewayInvoice(object $invoice, ?Order $expectedOrder = null): array
    {
        $reference = $invoice->CustomerReference ?? null;
        abort_unless($this->validInvoiceId($reference) && strlen((string) $reference) <= 19, 422);

        if ($expectedOrder !== null) {
            abort_unless((string) $reference === (string) $expectedOrder->id, 422);
        }

        $order = Order::findOrFail($reference);
        $rawStatus = $invoice->InvoiceStatus ?? null;
        abort_unless(is_string($rawStatus) && trim($rawStatus) !== '', 422);

        $normalizedStatus = $this->normalizeGatewayStatus($rawStatus);
        $expiresAt = $this->parseExpiryDate($invoice->ExpiryDate ?? null);

        if ($order->payment_amount !== null) {
            abort_if($order->mf_invoice_id === null, 409);
            abort_unless(
                $this->validInvoiceId($invoice->InvoiceId ?? null)
                    && $order->mf_invoice_id === (string) $invoice->InvoiceId,
                422
            );
        } else {
            abort_unless(config('myfatoorah.allow_legacy_payment_return'), 409);
        }

        // Validate Paid invoice currency & amount before entering mutation transaction.
        if ($normalizedStatus === 'Paid' && (int) $order->status === 0) {
            $this->assertPaidInvoiceMatchesOrder($invoice, $order);
        }

        return DB::transaction(function () use ($order, $invoice, $normalizedStatus, $expiresAt) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $previousStatus = (int) $locked->status;
            $previousMfStatus = $locked->mf_last_status;
            $latePaidOnInactive = false;
            $changed = false;

            if ($normalizedStatus === 'Paid') {
                if ($previousStatus === 0) {
                    $this->assertPaidInvoiceMatchesOrder($invoice, $locked);
                    $locked->status = 1;
                    $changed = true;

                    if (($locked->fulfillment_status ?? Order::FULFILLMENT_OPEN) === Order::FULFILLMENT_CANCELLED
                        || $locked->archived_at !== null) {
                        $latePaidOnInactive = true;
                        Log::warning('Verified paid invoice reconciled on cancelled or archived order', [
                            'order_id' => $locked->id,
                            'mf_invoice_id' => $locked->mf_invoice_id,
                            'fulfillment_status' => $locked->fulfillment_status,
                            'archived' => $locked->archived_at !== null,
                        ]);
                    }
                }

                $locked->mf_last_status = 'Paid';
                $locked->mf_verified_at = now();
                if ($expiresAt !== null) {
                    $locked->mf_invoice_expires_at = $expiresAt;
                }
                if ($previousMfStatus !== 'Paid') {
                    $changed = true;
                }
                $locked->save();
            } else {
                // Never downgrade a verified Paid order.
                if ($previousStatus === 1) {
                    $locked->mf_verified_at = now();
                    $locked->save();
                } else {
                    $locked->mf_last_status = $normalizedStatus;
                    $locked->mf_verified_at = now();
                    if ($expiresAt !== null) {
                        $locked->mf_invoice_expires_at = $expiresAt;
                    }
                    if ($previousMfStatus !== $normalizedStatus) {
                        $changed = true;
                    }
                    $locked->save();
                }
            }

            return [
                'order' => $locked->fresh(['details.product', 'shipping_method', 'country', 'user']),
                'gateway_status' => $normalizedStatus,
                'changed' => $changed,
                'late_paid_on_inactive' => $latePaidOnInactive,
            ];
        });
    }

    public function isInvoiceTerminallyNonPayable(object $invoice): bool
    {
        $status = $this->normalizeGatewayStatus((string) ($invoice->InvoiceStatus ?? ''));
        if (in_array($status, ['Expired', 'Canceled', 'Cancelled'], true)) {
            return true;
        }

        if ($status === 'Failed') {
            $expiresAt = $this->parseExpiryDate($invoice->ExpiryDate ?? null);

            return $expiresAt !== null && now()->greaterThanOrEqualTo($expiresAt);
        }

        return false;
    }

    public function normalizeGatewayStatus(string $status): string
    {
        $trimmed = trim($status);

        return match (strtolower($trimmed)) {
            'paid' => 'Paid',
            'failed' => 'Failed',
            'expired' => 'Expired',
            'canceled', 'cancelled' => 'Canceled',
            'pending' => 'Pending',
            default => substr($trimmed, 0, 32),
        };
    }

    public function parseExpiryDate(mixed $expiryDate): ?Carbon
    {
        if (! is_string($expiryDate) || trim($expiryDate) === '') {
            return null;
        }

        try {
            $trimmed = trim($expiryDate);
            $parsed = Carbon::parse($trimmed);
            // Date-only values like "December 29, 2026" remain valid through end of that day.
            if (! preg_match('/\d{1,2}:\d{2}/', $trimmed)) {
                $parsed = $parsed->endOfDay();
            }

            return $parsed;
        } catch (\Throwable) {
            return null;
        }
    }

    public function validInvoiceId(mixed $id): bool
    {
        return (is_int($id) || is_string($id)) && preg_match('/\A[1-9][0-9]{0,63}\z/', (string) $id) === 1;
    }

    private function assertPaidInvoiceMatchesOrder(object $invoice, Order $order): void
    {
        $display = $invoice->InvoiceDisplayValue ?? null;
        $currency = $order->payment_currency ?? 'KWD';
        $amount = $order->payment_amount;
        if ($amount === null) {
            abort_unless($order->shipping_method, 422);
            $amount = number_format($order->total, 3, '.', '');
        }
        abort_unless(
            is_string($display)
                && preg_match('/\A((?:[0-9]{1,3}(?:,[0-9]{3})+|[0-9]+)(?:\.[0-9]{1,3})?)\s+([A-Z]{3}|KD)\z/', trim($display), $parts),
            422
        );

        $invoiceCurrency = $parts[2];
        if ($invoiceCurrency === 'KD') {
            // GetPaymentStatus uses KD as the display label for Kuwaiti invoices.
            abort_unless(($this->mfConfig['countryCode'] ?? null) === 'KWT', 422);
            $invoiceCurrency = 'KWD';
        }

        abort_unless(
            $invoiceCurrency === $currency && $this->minorUnits($parts[1]) === $this->minorUnits($amount),
            422
        );
    }

    private function minorUnits(string $amount): string
    {
        [$units, $fraction] = array_pad(explode('.', str_replace(',', '', $amount), 2), 2, '');

        return ltrim($units.str_pad($fraction, 3, '0'), '0');
    }
}
