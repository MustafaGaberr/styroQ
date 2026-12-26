<?php

namespace App\Http\Controllers\API\Admin\Shop;

use App\Http\Controllers\Controller;
use App\Models\Shop\{Order};
use App\Repository\Facades\ShopOrderFacade as OrderFacade;
use App\Services\OrderPaymentReconciliationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrdersController extends Controller
{
    public function index(Request $request)
    {
        $success['orders'] = OrderFacade::index($request->filter ?? []);

        return response()->json(['success' => $success], 200);
    }

    public function update(Request $request, Order $order)
    {
        // Reject manual payment status mutations; only authoritative gateway reconciliation may mark Paid.
        if (! $request->filled('fulfillment_status') && $request->has('status')) {
            $rawStatus = $request->input('status');
            if (! is_numeric($rawStatus)) {
                return $this->localizedJson(
                    $request,
                    422,
                    false,
                    'Invalid order status value.',
                    'قيمة حالة الطلب غير صالحة.'
                );
            }

            $statusInt = (int) $rawStatus;
            if ($statusInt === 1) {
                if ((int) $order->status === 1) {
                    return $this->localizedJson(
                        $request,
                        200,
                        true,
                        'Order payment is already verified as Paid.',
                        'تم التحقق من دفع هذا الطلب مسبقاً كمدفوع.',
                        ['order' => $order->fresh(['details.product', 'shipping_method', 'country', 'user'])]
                    );
                }

                return $this->localizedJson(
                    $request,
                    409,
                    false,
                    'Orders cannot be marked Paid manually. Use Reconcile Payment to verify status with MyFatoorah.',
                    'لا يمكن تحويل الطلب إلى «مدفوع» يدوياً. استخدم زر مطابقة الدفع للتحقق من الحالة لدى MyFatoorah.'
                );
            }

            if ($statusInt === 0 && (int) $order->status === 1) {
                return $this->localizedJson(
                    $request,
                    409,
                    false,
                    'A verified Paid order cannot be reverted to Pending manually.',
                    'لا يمكن إعادة طلب مدفوع ومُتحقّق منه إلى حالة «قيد الانتظار» يدوياً.'
                );
            }

            $mapped = match ($statusInt) {
                0 => Order::FULFILLMENT_OPEN,
                2 => Order::FULFILLMENT_DELIVERED,
                3 => Order::FULFILLMENT_CANCELLED,
                default => null,
            };

            if ($mapped === null) {
                return $this->localizedJson(
                    $request,
                    422,
                    false,
                    'The selected operational status is invalid.',
                    'الحالة التشغيلية المحددة غير صالحة.'
                );
            }

            $request->merge(['fulfillment_status' => $mapped]);
        }

        $validated = $request->validate([
            'fulfillment_status' => ['required', 'string', Rule::in(Order::FULFILLMENT_STATUSES)],
        ]);

        $updated = OrderFacade::updateFulfillmentStatus($order, $validated['fulfillment_status']);

        [$msgEn, $msgAr] = match ($validated['fulfillment_status']) {
            Order::FULFILLMENT_DELIVERED => [
                'Order marked as Delivered. Verified payment status was preserved.',
                'تم تعيين الطلب كمُسلَّم مع الحفاظ على حالة الدفع الموثّقة.',
            ],
            Order::FULFILLMENT_CANCELLED => [
                'Order marked as Cancelled. Verified payment status was preserved (not marked refunded or unpaid).',
                'تم إلغاء الطلب تشغيلياً مع الحفاظ على حالة الدفع الموثّقة دون اعتباره مسترداً أو غير مدفوع.',
            ],
            default => [
                'Order operational status updated to Open.',
                'تم تحديث الحالة التشغيلية للطلب إلى مفتوح.',
            ],
        };

        return $this->localizedJson($request, 200, true, $msgEn, $msgAr, ['order' => $updated]);
    }

    public function reconcile(Request $request, Order $order, OrderPaymentReconciliationService $reconciler)
    {
        if (empty($order->mf_invoice_id)) {
            return $this->localizedJson(
                $request,
                409,
                false,
                'This order does not have a MyFatoorah invoice reference to reconcile.',
                'لا يحتوي هذا الطلب على مرجع فاتورة MyFatoorah لمطابقته.'
            );
        }

        try {
            $result = $reconciler->reconcileOrder($order);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            return $this->localizedJson(
                $request,
                $e->getStatusCode(),
                false,
                'MyFatoorah invoice verification rejected due to mismatched invoice reference or amount.',
                'تم رفض مطابقة الفاتورة لعدم تطابق مرجع الفاتورة أو المبلغ مع MyFatoorah.'
            );
        } catch (\Throwable) {
            return $this->localizedJson(
                $request,
                502,
                false,
                'Unable to reach MyFatoorah to verify invoice status. No order status was changed.',
                'تعذر الاتصال ببوابة MyFatoorah للتحقق من حالة الفاتورة. لم يتم تغيير أي حالة للطلب.'
            );
        }

        $gwStatus = $result['gateway_status'];
        if ($result['late_paid_on_inactive']) {
            $msgEn = 'MyFatoorah confirmed Paid. Payment status was updated to Paid while keeping the order cancelled/archived for review.';
            $msgAr = 'أكدت MyFatoorah إتمام الدفع. تم توثيق حالة الدفع كمدفوع مع إبقاء الطلب ملغى/مؤرشفاً للمراجعة.';
        } else {
            [$msgEn, $msgAr] = match (strtolower($gwStatus)) {
                'paid' => [
                    'MyFatoorah confirmed this order is Paid.',
                    'أكدت MyFatoorah أن هذا الطلب مدفوع.',
                ],
                'failed' => [
                    'MyFatoorah status is Failed. The order remains unpaid and eligible for retry until expiry.',
                    'حالة MyFatoorah هي فشل الدفع. يبقى الطلب غير مدفوع وقابلاً لإعادة المحاولة حتى انتهاء الصلاحية.',
                ],
                'expired' => [
                    'MyFatoorah confirmed the invoice is Expired.',
                    'أكدت MyFatoorah أن الفاتورة منتهية الصلاحية.',
                ],
                'canceled', 'cancelled' => [
                    'MyFatoorah confirmed the invoice is Cancelled.',
                    'أكدت MyFatoorah أن الفاتورة ملغاة.',
                ],
                default => [
                    'MyFatoorah status is still Pending.',
                    'حالة الفاتورة لدى MyFatoorah لا تزال قيد الانتظار.',
                ],
            };
        }

        return $this->localizedJson($request, 200, true, $msgEn, $msgAr, [
            'gateway_status' => $gwStatus,
            'late_paid_on_inactive' => $result['late_paid_on_inactive'],
            'order' => $result['order'],
        ]);
    }

    public function archive(Request $request, Order $order)
    {
        $archived = OrderFacade::archive($order);

        return $this->localizedJson(
            $request,
            200,
            true,
            'Order archived. Financial records and invoice references were preserved.',
            'تمت أرشفة الطلب مع الحفاظ على السجلات المالية ومراجع الفاتورة.',
            ['order' => $archived]
        );
    }

    public function restore(Request $request, Order $order)
    {
        $restored = OrderFacade::restore($order);

        return $this->localizedJson(
            $request,
            200,
            true,
            'Order restored from archive.',
            'تمت استعادة الطلب من الأرشيف.',
            ['order' => $restored]
        );
    }

    public function destroy(Request $request, Order $order)
    {
        OrderFacade::destroy($order);

        return $this->localizedJson(
            $request,
            200,
            true,
            'Order deleted successfully.',
            'تم حذف الطلب بنجاح.'
        );
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function localizedJson(
        Request $request,
        int $status,
        bool $success,
        string $messageEn,
        string $messageAr,
        array $extra = []
    ): JsonResponse {
        $localeHeader = strtolower((string) $request->header('Accept-Language', 'en'));
        $isArabic = str_starts_with(trim($localeHeader), 'ar');

        return response()->json(array_merge([
            'success' => $success,
            'message' => $isArabic ? $messageAr : $messageEn,
            'message_en' => $messageEn,
            'message_ar' => $messageAr,
        ], $extra), $status);
    }
}
