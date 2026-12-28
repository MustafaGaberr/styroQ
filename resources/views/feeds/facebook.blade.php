{{-- resources/views/feeds/facebook.blade.php --}}
<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0">
  <channel>
    <title>{{ config('app.name') }} Product Feed</title>
    <link>{{ url('/') }}</link>
    <description>Product feed for Facebook / Meta Catalog</description>

@foreach($products as $product)
    <item>
      <g:id>{{ htmlspecialchars($product->sku ?: $product->id) }}</g:id>
      <g:title><![CDATA[{{ $product->title }}]]></g:title>
      <g:description><![CDATA[{{ $product->description ?: $product->title }}]]></g:description>

      {{-- Availability mapping --}}
      <g:availability>{{ strtolower($product->availability ?: 'in stock') }}</g:availability>

      <g:condition>{{ strtolower($product->condition ?: 'new') }}</g:condition>

      <g:price>{{ number_format($product->price, 2, '.', '') }} {{ strtoupper($product->currency ?: 'USD') }}</g:price>

      {{-- Link to product page (absolute) --}}
      <g:link>{{ $product->link_absolute }}</g:link>

      {{-- Image link (absolute) --}}
      @if($product->image_link_absolute)
      <g:image_link>{{ $product->image_link_absolute }}</g:image_link>
      @endif

      @if($product->brand)
      <g:brand><![CDATA[{{ $product->brand }}]]></g:brand>
      @endif

      @if($product->gtin)
      <g:gtin>{{ $product->gtin }}</g:gtin>
      @endif

      @if($product->mpn)
      <g:mpn>{{ $product->mpn }}</g:mpn>
      @endif

      {{-- Optional: shipping weight --}}
      @if($product->shipping_weight)
      <g:shipping>
        <g:country>US</g:country>
        <g:service>Standard</g:service>
        <g:price>0.00 USD</g:price> {{-- replace if you have per-product shipping --}}
      </g:shipping>

      <g:shipping_weight>{{ $product->shipping_weight }} {{ $product->shipping_weight_unit ?: 'kg' }}</g:shipping_weight>
      @endif
    </item>
@endforeach

  </channel>
</rss>
