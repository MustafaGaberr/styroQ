@extends('web.layouts.app')

@section('title', config('app.name').' | '.__('web.order_confirmation').' INV-'.$order->id)

@section('css')
<link rel="stylesheet" href="{{ asset('web_assets/css/phase09-customer-account.css?v=03') }}" />
@endsection

@section('content')
@php
    $isRtl = __('web.dir') === 'rtl';
    $currency = __('web.currency');
    $storageBase = trim((string) (env('STORAGE_PATH') ?: 'storages'), '/');
    $shippingMethod = $order->shipping_method;
    $shippingName = $shippingMethod
        ? ($isRtl ? ($shippingMethod->name_ar ?: $shippingMethod->name_en) : ($shippingMethod->name_en ?: $shippingMethod->name_ar))
        : '—';
    $country = $order->country;
    $countryName = $country
        ? ($isRtl ? ($country->name_ar ?: $country->name_en) : ($country->name_en ?: $country->name_ar))
        : null;
    $itemsSubtotal = 0.0;
    foreach ($order->details as $detail) {
        $itemsSubtotal += ((float) $detail->price) * ((int) $detail->qty);
    }
    $shippingCost = $order->payment_shipping !== null
        ? (float) $order->payment_shipping
        : (float) ($shippingMethod?->cost ?? 0);
    $grandTotal = (float) $order->total;
    $canResume = $order->isPayableState()
        && ! $order->isGatewayInvoiceTerminal()
        && filled($order->mf_invoice_url);
    $logoFile = $data['logo_image'] ?? 'logo.png';
@endphp

<!-- page-header -->
<div class="page-title-wrap typo-white sq-account-header" dir="{{ __('web.dir') }}">
    <div class="page-title-wrap-inner section-bg-img" style="background-image: url('{{ asset('web_assets/images/bg/page-title-bg.jpg') }}');" data-bg="{{ asset('web_assets/images/bg/page-title-bg.jpg') }}">
        <span class="black-overlay"></span>
        <div class="container">
            <div class="row text-center">
                <div class="col-md-12">
                    <div class="page-title-inner">
                        <nav id="breadcrumb" class="breadcrumb mb-2" aria-label="Breadcrumb">
                            <a href="{{ route('web.home') }}" class="theme-color">{{ __('web.home') }}</a>
                            <a href="{{ route('web.account.profile') }}" class="theme-color">{{ __('web.my_account') }}</a>
                            <a href="{{ route('web.account.orders') }}" class="theme-color">{{ __('web.my_orders') }}</a>
                            <span class="current" aria-current="page">INV-{{ $order->id }}</span>
                        </nav>
                        <h1 class="page-title mb-0">{{ __('web.order_confirmation') }}</h1>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- page-header -->

<div class="content-wrapper pad-none sq-receipt-page" dir="{{ __('web.dir') }}">
    <div class="content-inner">
        <section id="shop-section" class="sq-receipt-section">
            <div class="container sq-receipt-container">
                <!-- Action Bar -->
                <div class="sq-receipt-actions">
                    <div class="sq-receipt-actions-group">
                        <a href="{{ route('web.account.orders') }}" class="sq-btn sq-btn--outline sq-btn--sm">
                            @include('web.partials.icon', ['name' => 'orders'])
                            <span>{{ __('web.back_to_orders') }}</span>
                        </a>
                        <a href="{{ route('web.shop') }}" class="sq-btn sq-btn--outline sq-btn--sm">
                            <span>{{ __('web.continue_shopping') }}</span>
                        </a>
                    </div>
                    <div class="sq-receipt-actions-group">
                        @if($canResume)
                            <a href="{{ route('web.shop.resume-payment', $order) }}" rel="noreferrer" class="sq-btn sq-btn--resume sq-btn--sm">
                                <span>{{ __('web.resume_payment') }}</span>
                            </a>
                        @endif
                        <button type="button" class="sq-btn sq-btn--dark sq-btn--sm" onclick="window.print();">
                            @include('web.partials.icon', ['name' => 'printer'])
                            <span>{{ __('web.print_receipt') }}</span>
                        </button>
                    </div>
                </div>

                <!-- Receipt Card -->
                <article class="sq-receipt-card">
                    <div class="sq-receipt-top">
                        <div class="sq-receipt-brand">
                            <div class="sq-receipt-logo-box">
                                <img src="{{ asset('storages/images/site/'.$logoFile) }}" alt="StyroQ" width="132" height="36" />
                            </div>
                        </div>

                        <div class="sq-receipt-inv-block">
                            <h2 class="sq-receipt-inv-num tabular-nums">{{ __('web.invoice_number') }} <span dir="ltr">INV-{{ $order->id }}</span></h2>
                            <div class="sq-receipt-date tabular-nums">
                                {{ __('web.order_date') }}: <span dir="ltr">{{ $order->created_at ? $order->created_at->format('Y-m-d') : '—' }}</span>
                            </div>
                            <div class="sq-receipt-status-row">
                                <span class="sq-receipt-status-pair">
                                    <span>{{ __('web.payment_status') }}:</span>
                                    @include('web.account.partials.status-badges', ['order' => $order, 'mode' => 'payment'])
                                </span>
                                <span class="sq-receipt-status-pair">
                                    <span>{{ __('web.fulfillment_status') }}:</span>
                                    @include('web.account.partials.status-badges', ['order' => $order, 'mode' => 'fulfillment'])
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Billing & Shipping Info Grid -->
                    <div class="sq-receipt-info-grid">
                        <div class="sq-receipt-info-box">
                            <h3>{{ __('web.bill_to') }}</h3>
                            <div class="sq-receipt-info-lines">
                                <div><strong>{{ trim($order->fname.' '.$order->lname) }}</strong></div>
                                @if(filled($order->company))
                                    <div><span class="sq-muted-label">{{ __('web.company_label') }}:</span> <span class="sq-receipt-bidi">{{ $order->company }}</span></div>
                                @endif
                                <div dir="ltr">{{ $order->email }}</div>
                                @if(filled($order->phone))
                                    <div dir="ltr">{{ $order->phone }}</div>
                                @endif
                                <div>
                                    {{ $order->address_1 }}@if(filled($order->address_2)), {{ $order->address_2 }}@endif
                                </div>
                                <div>
                                    {{ $order->city }}@if(filled($order->postcode)), {{ $order->postcode }}@endif @if($countryName)— {{ $countryName }}@endif
                                </div>
                            </div>
                        </div>

                        <div class="sq-receipt-info-box">
                            <h3>{{ __('web.shipping_details') }}</h3>
                            <div class="sq-receipt-info-lines">
                                <div>
                                    <span class="sq-muted-label">{{ __('web.shipping_method') }}:</span>
                                    <strong>{{ $shippingName }}</strong>
                                </div>
                                <div>
                                    <span class="sq-muted-label">{{ __('web.shipping_cost') }}:</span>
                                    <span class="tabular-nums">
                                        @if($isRtl)
                                            {{ number_format($shippingCost, 3) }} {{ $currency }}
                                        @else
                                            {{ $currency }} {{ number_format($shippingCost, 3) }}
                                        @endif
                                    </span>
                                </div>
                                @if(filled($order->notes))
                                    <div class="mt-2">
                                        <span class="sq-muted-label">{{ __('web.order_notes_label') }}:</span>
                                        <div class="sq-receipt-bidi">{{ $order->notes }}</div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Order Items -->
                    <h3 class="sq-receipt-section-heading">{{ __('web.order_items') }}</h3>

                    <!-- Desktop Table -->
                    <div class="sq-receipt-items-desktop">
                        <table class="sq-receipt-items-table">
                            <thead>
                                <tr>
                                    <th scope="col">#</th>
                                    <th scope="col">{{ __('web.product') }}</th>
                                    <th scope="col" class="text-center">{{ __('web.quantity') }}</th>
                                    <th scope="col" class="text-end">{{ __('web.unit_price') }}</th>
                                    <th scope="col" class="text-end">{{ __('web.line_total') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($order->details as $key => $item)
                                    @php
                                        $product = $item->product;
                                        $qty = (int) $item->qty;
                                        $unitPrice = (float) $item->price;
                                        $lineTotal = $unitPrice * $qty;
                                        $productName = $product ? $product->name : '...';
                                        $productImg = ($product && filled($product->image))
                                            ? asset($storageBase.'/images/shop/'.$product->image)
                                            : null;
                                    @endphp
                                    <tr>
                                        <td class="tabular-nums">{{ $key + 1 }}</td>
                                        <td>
                                            <div class="sq-receipt-item-product">
                                                @if($productImg)
                                                    <span class="sq-receipt-thumb">
                                                        <img src="{{ $productImg }}" alt="{{ $productName }}" loading="lazy" />
                                                    </span>
                                                @endif
                                                @if($product)
                                                    <a href="{{ route('web.shop.show', $product->id) }}" class="sq-receipt-item-name">{{ $productName }}</a>
                                                @else
                                                    <span class="sq-receipt-item-name">{{ $productName }}</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="text-center tabular-nums">{{ $qty }}</td>
                                        <td class="text-end tabular-nums">
                                            @if($isRtl)
                                                {{ number_format($unitPrice, 3) }} <span class="sq-currency">{{ $currency }}</span>
                                            @else
                                                <span class="sq-currency">{{ $currency }}</span> {{ number_format($unitPrice, 3) }}
                                            @endif
                                        </td>
                                        <td class="text-end tabular-nums">
                                            <strong>
                                                @if($isRtl)
                                                    {{ number_format($lineTotal, 3) }} <span class="sq-currency">{{ $currency }}</span>
                                                @else
                                                    <span class="sq-currency">{{ $currency }}</span> {{ number_format($lineTotal, 3) }}
                                                @endif
                                            </strong>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Stacked Cards -->
                    <div class="sq-receipt-items-mobile">
                        @foreach($order->details as $key => $item)
                            @php
                                $product = $item->product;
                                $qty = (int) $item->qty;
                                $unitPrice = (float) $item->price;
                                $lineTotal = $unitPrice * $qty;
                                $productName = $product ? $product->name : '...';
                                $productImg = ($product && filled($product->image))
                                    ? asset($storageBase.'/images/shop/'.$product->image)
                                    : null;
                            @endphp
                            <div class="sq-receipt-item-card">
                                <div class="sq-receipt-item-card-head">
                                    @if($productImg)
                                        <span class="sq-receipt-thumb">
                                            <img src="{{ $productImg }}" alt="{{ $productName }}" loading="lazy" />
                                        </span>
                                    @endif
                                    @if($product)
                                        <a href="{{ route('web.shop.show', $product->id) }}" class="sq-receipt-item-name">{{ $productName }}</a>
                                    @else
                                        <span class="sq-receipt-item-name">{{ $productName }}</span>
                                    @endif
                                </div>
                                <div class="sq-receipt-item-card-nums tabular-nums">
                                    <div>
                                        <span class="sq-receipt-num-label">{{ __('web.quantity') }}</span>
                                        <strong>{{ $qty }}</strong>
                                    </div>
                                    <div>
                                        <span class="sq-receipt-num-label">{{ __('web.unit_price') }}</span>
                                        <span>{{ number_format($unitPrice, 3) }} {{ $currency }}</span>
                                    </div>
                                    <div>
                                        <span class="sq-receipt-num-label">{{ __('web.line_total') }}</span>
                                        <strong>{{ number_format($lineTotal, 3) }} {{ $currency }}</strong>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Server-Authoritative Totals Summary -->
                    <div class="sq-receipt-summary-wrap">
                        <div class="sq-receipt-summary" aria-label="{{ __('web.order_summary') }}">
                            <div class="sq-receipt-summary-row">
                                <span>{{ __('web.items_subtotal') }}</span>
                                <span class="tabular-nums">
                                    @if($isRtl)
                                        {{ number_format($itemsSubtotal, 3) }} <span class="sq-currency">{{ $currency }}</span>
                                    @else
                                        <span class="sq-currency">{{ $currency }}</span> {{ number_format($itemsSubtotal, 3) }}
                                    @endif
                                </span>
                            </div>
                            <div class="sq-receipt-summary-row">
                                <span>{{ __('web.shipping_cost') }}</span>
                                <span class="tabular-nums">
                                    @if($isRtl)
                                        {{ number_format($shippingCost, 3) }} <span class="sq-currency">{{ $currency }}</span>
                                    @else
                                        <span class="sq-currency">{{ $currency }}</span> {{ number_format($shippingCost, 3) }}
                                    @endif
                                </span>
                            </div>
                            <div class="sq-receipt-summary-row sq-receipt-summary-row--total">
                                <span>{{ __('web.grand_total') }}</span>
                                <span class="tabular-nums sq-grand-amount">
                                    @if($isRtl)
                                        {{ number_format($grandTotal, 3) }} <span class="sq-currency">{{ $currency }}</span>
                                    @else
                                        <span class="sq-currency">{{ $currency }}</span> {{ number_format($grandTotal, 3) }}
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>
                </article>
            </div>
        </section>

        <!-- Get a Quote Section -->
        <section id="get-quote-section" class="get-quote-section bg-theme pad-none pad-tb-md-none relative o-visible index-1">
            <div class="container">
                <div class="pad-top-35 pad-bottom-30 pe-2 pe-lg-0 ps-lg-0 ps-2">
                    <div class="row">
                        <div class="col-md-12">
                            <h3 class="get-quote text-center text-uppercase">{{ __('web.get_quote') }}
                                <a class="btn-link" href="{{ route('web.contact') }}">
                                    {{ __('web.contact') }}
                                </a>
                            </h3>
                        </div>
                    </div>
                    <div class="move-top page-scroll">
                        <a href="#page" aria-label="{{ __('web.back_to_top') }}">
                            <i class="bi bi-arrow-up" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>
@endsection
