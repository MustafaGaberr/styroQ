@php
    $paymentState = $order->payment_state;
    $paymentLabel = match ($paymentState) {
        'paid' => __('web.payment_paid'),
        'failed' => __('web.payment_failed'),
        'expired' => __('web.payment_expired'),
        'cancelled' => __('web.payment_cancelled'),
        'legacy_unknown' => __('web.payment_legacy'),
        default => __('web.payment_pending'),
    };
    $paymentClass = 'sq-status--pay-' . $paymentState;

    $fulfillmentState = $order->fulfillment_status ?? 'open';
    if (! in_array($fulfillmentState, ['open', 'delivered', 'cancelled'], true)) {
        $fulfillmentState = 'open';
    }
    $fulfillmentLabel = match ($fulfillmentState) {
        'delivered' => __('web.fulfillment_delivered'),
        'cancelled' => __('web.fulfillment_cancelled'),
        default => __('web.fulfillment_open'),
    };
    $fulfillmentClass = 'sq-status--ful-' . $fulfillmentState;
@endphp
@if(($mode ?? 'both') === 'payment' || ($mode ?? 'both') === 'both')
<span class="sq-status-badge {{ $paymentClass }}" data-payment-state="{{ $paymentState }}">
    <span class="sq-status-dot" aria-hidden="true"></span>
    {{ $paymentLabel }}
</span>
@endif
@if(($mode ?? 'both') === 'fulfillment' || ($mode ?? 'both') === 'both')
<span class="sq-status-badge {{ $fulfillmentClass }}" data-fulfillment-state="{{ $fulfillmentState }}">
    <span class="sq-status-dot" aria-hidden="true"></span>
    {{ $fulfillmentLabel }}
</span>
@endif
