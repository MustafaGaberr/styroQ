@component('mail::message')
# Order Confirmation

Hi, Admin

You received a new Order OrderID: {{ $order->id }} 

**Order ID:** {{ $order->id }}  
**Total:** {{ $order->total }} KWD

@component('mail::button', ['url' => "https://styroq.com/en/th/orders/".$order->id])
View Your Order
@endcomponent

Thanks,  
{{ config('app.name') }}
@endcomponent
