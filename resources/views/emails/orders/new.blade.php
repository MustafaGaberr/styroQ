@component('mail::message')
# Thank you for your order!

Hi {{ $order->fname.' '. $order->lname }},

Your order **#{{ $order->id }}** has been successfully placed.

@component('mail::panel')
**Order Total:** {{ number_format($order->total, 2) }} KWD  
**Order Date:** {{ $order->created_at->format('Y-m-d') }}
@endcomponent

@component('mail::button', ['url' => 'https://styroq.com/en/th/orders/'.$order->id])
View Your Order
@endcomponent

We’ll notify you once your items are shipped.

Thanks,  
{{ config('app.name') }}
@endcomponent
