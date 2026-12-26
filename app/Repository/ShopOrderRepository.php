<?php

namespace App\Repository;

use App\Models\Shop\Order;
use App\Repository\Facades\ShopCartFacade;
use App\Repository\Interfaces\ShopOrderRepositoryInterface;
use App\Services\OrderPaymentReconciliationService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Mail\OrderSuccessMail;
use Illuminate\Support\Facades\Mail;


class ShopOrderRepository implements ShopOrderRepositoryInterface {
    
    protected $model;
    protected $lang;
    
    /**
    * BaseRepository constructor.
    *
    * @param Model $model
    */
    public function __construct(Order $model)
    {
        $this->model = $model;
        $this->lang = app()->getLocale();
    }
    
    public function index(array $filter) {
        $archivedScope = $filter['archived'] ?? 'active';
        $paymentStatus = isset($filter['payment_status']) && $filter['payment_status'] !== ''
            ? strtolower((string) $filter['payment_status'])
            : null;
        $fulfillmentStatus = isset($filter['fulfillment_status']) && $filter['fulfillment_status'] !== ''
            ? strtolower((string) $filter['fulfillment_status'])
            : null;
        $legacyStatus = isset($filter['status']) && $filter['status'] !== ''
            ? (string) $filter['status']
            : null;
        $search = isset($filter['search']) ? trim((string) $filter['search']) : '';

        $data = $this->model->with('details.product', 'shipping_method', 'country', 'user')
            ->when($archivedScope === 'active', function ($q) {
                $q->whereNull('archived_at');
            })
            ->when($archivedScope === 'archived', function ($q) {
                $q->whereNotNull('archived_at');
            })
            ->when($paymentStatus !== null, function ($q) use ($paymentStatus) {
                if ($paymentStatus === 'paid') {
                    $q->where('status', 1);
                } elseif ($paymentStatus === 'failed') {
                    $q->where('status', 0)->where('mf_last_status', 'Failed');
                } elseif ($paymentStatus === 'expired') {
                    $q->where('status', 0)->where('mf_last_status', 'Expired');
                } elseif (in_array($paymentStatus, ['canceled', 'cancelled'], true)) {
                    $q->where('status', 0)->whereIn('mf_last_status', ['Canceled', 'Cancelled']);
                } elseif ($paymentStatus === 'pending') {
                    $q->where('status', 0)->where(function ($pending) {
                        $pending->whereNull('mf_last_status')->orWhere('mf_last_status', 'Pending');
                    });
                } elseif ($paymentStatus === 'legacy_unknown') {
                    $q->whereIn('status', [2, 3])
                        ->whereNull('payment_amount')
                        ->whereNull('mf_invoice_id');
                }
            })
            ->when($fulfillmentStatus !== null && in_array($fulfillmentStatus, Order::FULFILLMENT_STATUSES, true), function ($q) use ($fulfillmentStatus) {
                $q->where('fulfillment_status', $fulfillmentStatus);
            })
            ->when($paymentStatus === null && $fulfillmentStatus === null && $legacyStatus !== null, function ($q) use ($legacyStatus) {
                if ($legacyStatus === '0') {
                    $q->where('status', 0);
                } elseif ($legacyStatus === '1') {
                    $q->where('status', 1);
                } elseif ($legacyStatus === '2') {
                    $q->where('fulfillment_status', Order::FULFILLMENT_DELIVERED);
                } elseif ($legacyStatus === '3') {
                    $q->where('fulfillment_status', Order::FULFILLMENT_CANCELLED);
                }
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($query) use ($search) {
                    $term = '%'.$search.'%';
                    $query->where('email', 'like', $term)
                        ->orWhere('phone', 'like', $term)
                        ->orWhere('mf_invoice_id', 'like', $term);
                    if (ctype_digit($search)) {
                        $query->orWhere('id', (int) $search);
                    }
                });
            })
            ->latest()->paginate(10);

        return $data;
    }
    
    public function create(Request $request): Order {
        try {
            DB::beginTransaction();
            $user_id = $request->user()->id;
            // Serialize checkout for the same customer and preserve the original cart on failure.
            DB::table('users')->where('id', $user_id)->lockForUpdate()->first();
            $shipping = DB::table('shop_shipping_methods')->where('id', $request->shipping_method_id)->first();
            abort_if($shipping === null, 422);
            $products = ShopCartFacade::index(['user_id' => $user_id]);
            abort_if($products->isEmpty(), 422);
            $totalFils = (int) round((float) $shipping->cost * 1000);
            abort_if($totalFils < 0, 422);
            $order = $this->model->create([
                'user_id' => $user_id,
                'fname' => $request->fname,
                'lname' => $request->lname,
                'email' => $request->email,
                'phone' => $request->phone,
                'address_1' => $request->address_1,
                'company' => $request->company,
                'country_id' => $request->country_id,
                'shipping_method_id' => $request->shipping_method_id,
                'address_2' => $request->address_2,
                'city' => $request->city,
                'postcode' => $request->postcode,
                'notes' => $request->notes,
                'payment_shipping' => $shipping->cost,
                'payment_currency' => 'KWD',
            ]);
            $details = [];
            foreach ($products as $product) {
                $unitFils = (int) round((float) $product->final_price * 1000);
                abort_if($unitFils < 0 || (int) $product->qty < 1, 422);
                $totalFils += $unitFils * (int) $product->qty;
                abort_if($totalFils > 999999999999999, 422);
                $details[] = [
                    'price' => number_format($unitFils / 1000, 3, '.', ''),
                    'product_id' => $product->product_id,
                    'qty' => $product->qty,
                ];
            }
            abort_if($totalFils <= 0, 422);
            $order->update(['payment_amount' => number_format($totalFils / 1000, 3, '.', '')]);
            ShopCartFacade::destroyAll($user_id);
            $order->details()->createMany($details);
            DB::commit();
            
            
            
            return $this->model->with('details')->find($order->id);
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    
    public function updateStatus(Order $order, int $status): bool {
        if ($order->payment_amount !== null) {
            abort_unless((int) $order->status === $status, 409);

            return true;
        }

        return $order->update(['status' => $status]);
    }

    public function updateFulfillmentStatus(Order $order, string $fulfillmentStatus): Order {
        return DB::transaction(function () use ($order, $fulfillmentStatus) {
            $locked = $this->model->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->archived_at !== null) {
                $this->throwLocalizedError(
                    409,
                    'Restore this archived order before changing its operational status.',
                    'يرجى استعادة الطلب المؤرشف قبل تعديل حالته التشغيلية.'
                );
            }

            $locked->fulfillment_status = $fulfillmentStatus;
            $locked->save();

            return $locked->fresh(['details.product', 'shipping_method', 'country', 'user']);
        });
    }

    public function archive(Order $order): Order {
        return DB::transaction(function () use ($order) {
            $locked = $this->model->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->archived_at === null) {
                $locked->archived_at = now();
                $locked->save();
            }

            return $locked->fresh(['details.product', 'shipping_method', 'country', 'user']);
        });
    }

    public function restore(Order $order): Order {
        return DB::transaction(function () use ($order) {
            $locked = $this->model->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->archived_at !== null) {
                $locked->archived_at = null;
                $locked->save();
            }

            return $locked->fresh(['details.product', 'shipping_method', 'country', 'user']);
        });
    }
    
    public function update(Request $request): bool {
        $userId = auth()->id();
        
        $this->model->where('user_id', $userId)->delete();
        
        $data = [];
        foreach ($request->products as $product) {
            $data[] = [
                'user_id' => $userId,
                'product_id' => $product['product_id'],
                'qty' => $product['qty'],
            ];
        }
        
        $this->model->insert($data);
        return true;
    }
    
    public function destroy(Order $order) : bool {
        $fresh = $this->model->findOrFail($order->id);

        if ((int) $fresh->status !== 0) {
            $this->throwLocalizedError(
                409,
                'Paid or legacy historical orders cannot be deleted. Use Archive to preserve financial records.',
                'لا يمكن حذف الطلبات المدفوعة أو التاريخية. استخدم الأرشفة للحفاظ على السجلات المالية.'
            );
        }

        if ($fresh->mf_invoice_id === null && $fresh->mf_invoice_started_at !== null) {
            $this->throwLocalizedError(
                409,
                'Invoice creation was initiated with an uncertain gateway status. Use Archive instead of Delete.',
                'تم بدء إنشاء فاتورة بحالة غير مؤكدة لدى بوابة الدفع. استخدم الأرشفة بدلاً من الحذف.'
            );
        }

        if ($fresh->mf_invoice_id !== null) {
            $reconciler = app(OrderPaymentReconciliationService::class);
            try {
                $result = $reconciler->reconcileOrder($fresh);
            } catch (\Throwable) {
                $this->throwLocalizedError(
                    502,
                    'Unable to verify invoice status with MyFatoorah; deletion is blocked to protect financial records. You may archive the order instead.',
                    'تعذر التحقق من حالة الفاتورة لدى MyFatoorah؛ تم منع الحذف لحماية السجلات المالية. يمكنك أرشفة الطلب بدلاً من ذلك.'
                );
            }

            $fresh = $result['order'];
            if ((int) $fresh->status === 1) {
                $this->throwLocalizedError(
                    409,
                    'MyFatoorah confirmed this invoice is Paid; the order cannot be deleted. Use Archive instead.',
                    'أكدت MyFatoorah أن هذه الفاتورة مدفوعة؛ لا يمكن حذف الطلب. استخدم الأرشفة بدلاً من ذلك.'
                );
            }

            if (! $reconciler->isInvoiceTerminallyNonPayable($result['invoice'])) {
                $this->throwLocalizedError(
                    409,
                    'This order has an active or retryable MyFatoorah invoice that has not expired yet. Use Archive instead of Delete.',
                    'لهذا الطلب فاتورة MyFatoorah نشطة أو قابلة لإعادة المحاولة ولم تنتهِ صلاحيتها بعد. استخدم الأرشفة بدلاً من الحذف.'
                );
            }
        }

        return DB::transaction(function () use ($fresh) {
            $locked = $this->model->whereKey($fresh->id)->lockForUpdate()->firstOrFail();

            if ((int) $locked->status !== 0) {
                $this->throwLocalizedError(
                    409,
                    'Order payment state changed to Paid; deletion was cancelled. Use Archive instead.',
                    'تغيرت حالة دفع الطلب إلى مدفوع؛ تم إلغاء الحذف. استخدم الأرشفة بدلاً من ذلك.'
                );
            }

            if ($locked->mf_invoice_id !== null && ! $locked->isEligibleForHardDelete()) {
                $this->throwLocalizedError(
                    409,
                    'This order is no longer eligible for deletion. Use Archive instead.',
                    'لم يعد هذا الطلب مؤهلاً للحذف النهائي. استخدم الأرشفة بدلاً من ذلك.'
                );
            }

            $locked->details()->delete();

            return $locked->delete() === true;
        });
    }

    private function throwLocalizedError(int $status, string $messageEn, string $messageAr): never
    {
        $localeHeader = strtolower((string) request()->header('Accept-Language', 'en'));
        $isArabic = str_starts_with(trim($localeHeader), 'ar');

        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => $isArabic ? $messageAr : $messageEn,
            'message_en' => $messageEn,
            'message_ar' => $messageAr,
        ], $status));
    }
    
    public function destroyAll(int $user_id) : bool {
        return $this->model->where('user_id', $user_id)->delete();
    }
}