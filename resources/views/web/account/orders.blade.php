@extends('web.layouts.app')

@section('title', config('app.name').' | '.__('web.my_orders'))

@section('css')
<link rel="stylesheet" href="{{ asset('web_assets/css/phase09-customer-account.css?v=03') }}" />
@endsection

@section('content')
@php
    $isRtl = __('web.dir') === 'rtl';
    $currency = __('web.currency');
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
                            <span class="current" aria-current="page">{{ __('web.my_orders') }}</span>
                        </nav>
                        <h1 class="page-title mb-0">{{ __('web.my_orders') }}</h1>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- page-header -->

<div class="content-wrapper pad-none sq-account-page" dir="{{ __('web.dir') }}">
    <div class="content-inner">
        <section class="sq-account-section">
            <div class="container sq-account-container">
                <div class="sq-account-shell">
                    @include('web.account.partials.nav', ['user' => $user, 'ordersCount' => $ordersCount])

                    <div class="sq-account-main">
                        <section class="sq-account-card" aria-labelledby="sq-orders-heading">
                            <div class="sq-card-head">
                                <div class="sq-card-head-title-wrap">
                                    <span class="sq-card-icon" aria-hidden="true">
                                        @include('web.partials.icon', ['name' => 'orders'])
                                    </span>
                                    <div>
                                        <h2 id="sq-orders-heading" class="sq-card-title">{{ __('web.orders_history') }}</h2>
                                        <p class="sq-card-subtitle">{{ __('web.orders_subtitle') }}</p>
                                    </div>
                                </div>
                                <div class="sq-meta-pills">
                                    <span class="sq-meta-pill tabular-nums">
                                        {{ __('web.orders_count_label') }}: {{ (int) $ordersCount }}
                                    </span>
                                </div>
                            </div>

                            @if($orders->isEmpty())
                                <div class="sq-empty-orders">
                                    <span class="sq-empty-orders-icon" aria-hidden="true">
                                        @include('web.partials.icon', ['name' => 'orders'])
                                    </span>
                                    <h3>{{ __('web.no_orders_title') }}</h3>
                                    <p>{{ __('web.no_orders_text') }}</p>
                                    <a href="{{ route('web.shop') }}" class="sq-btn sq-btn--primary">
                                        {{ __('web.start_shopping') }}
                                    </a>
                                </div>
                            @else
                                <!-- Desktop Table -->
                                <div class="sq-orders-table-wrap">
                                    <table class="sq-orders-table">
                                        <thead>
                                            <tr>
                                                <th scope="col">{{ __('web.order_reference') }}</th>
                                                <th scope="col">{{ __('web.order_date') }}</th>
                                                <th scope="col">{{ __('web.order_total') }}</th>
                                                <th scope="col">{{ __('web.payment_status') }}</th>
                                                <th scope="col">{{ __('web.fulfillment_status') }}</th>
                                                <th scope="col" class="text-end">{{ __('web.order_actions') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($orders as $order)
                                                @php
                                                    $itemCount = (int) $order->details->sum('qty');
                                                    $canResume = $order->isPayableState()
                                                        && ! $order->isGatewayInvoiceTerminal()
                                                        && filled($order->mf_invoice_url);
                                                @endphp
                                                <tr>
                                                    <td>
                                                        <span class="sq-order-ref">INV-{{ $order->id }}</span>
                                                        <span class="sq-order-ref-sub tabular-nums">{{ __('web.items_count', ['count' => $itemCount]) }}</span>
                                                    </td>
                                                    <td class="tabular-nums sq-order-date-cell"><span dir="ltr">{{ $order->created_at ? $order->created_at->format('Y-m-d') : '—' }}</span></td>
                                                    <td>
                                                        <span class="sq-order-total">
                                                            @if($isRtl)
                                                                {{ number_format((float) $order->total, 3) }} <span class="sq-currency">{{ $currency }}</span>
                                                            @else
                                                                <span class="sq-currency">{{ $currency }}</span> {{ number_format((float) $order->total, 3) }}
                                                            @endif
                                                        </span>
                                                    </td>
                                                    <td>
                                                        @include('web.account.partials.status-badges', ['order' => $order, 'mode' => 'payment'])
                                                    </td>
                                                    <td>
                                                        @include('web.account.partials.status-badges', ['order' => $order, 'mode' => 'fulfillment'])
                                                    </td>
                                                    <td>
                                                        <div class="sq-order-actions">
                                                            @if($canResume)
                                                                <a href="{{ route('web.shop.resume-payment', $order) }}" rel="noreferrer" class="sq-btn sq-btn--resume sq-btn--sm">
                                                                    {{ __('web.resume_payment') }}
                                                                </a>
                                                            @endif
                                                            <a href="{{ route('web.shop.showorder', $order->id) }}" class="sq-btn sq-btn--outline sq-btn--sm">
                                                                {{ __('web.view_receipt') }}
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Mobile / Tablet Cards -->
                                <div class="sq-orders-cards">
                                    @foreach($orders as $order)
                                        @php
                                            $itemCount = (int) $order->details->sum('qty');
                                            $canResume = $order->isPayableState()
                                                && ! $order->isGatewayInvoiceTerminal()
                                                && filled($order->mf_invoice_url);
                                        @endphp
                                        <article class="sq-order-card">
                                            <div class="sq-order-card-top">
                                                <div>
                                                    <span class="sq-order-ref">INV-{{ $order->id }}</span>
                                                    <div class="sq-order-card-date tabular-nums">
                                                        <span dir="ltr">{{ $order->created_at ? $order->created_at->format('Y-m-d') : '—' }}</span>
                                                        · {{ __('web.items_count', ['count' => $itemCount]) }}
                                                    </div>
                                                </div>
                                                <div class="sq-order-total">
                                                    @if($isRtl)
                                                        {{ number_format((float) $order->total, 3) }} <span class="sq-currency">{{ $currency }}</span>
                                                    @else
                                                        <span class="sq-currency">{{ $currency }}</span> {{ number_format((float) $order->total, 3) }}
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="sq-order-card-meta">
                                                <div>
                                                    <span class="sq-order-meta-label">{{ __('web.payment_status') }}</span>
                                                    @include('web.account.partials.status-badges', ['order' => $order, 'mode' => 'payment'])
                                                </div>
                                                <div>
                                                    <span class="sq-order-meta-label">{{ __('web.fulfillment_status') }}</span>
                                                    @include('web.account.partials.status-badges', ['order' => $order, 'mode' => 'fulfillment'])
                                                </div>
                                            </div>

                                            <div class="sq-order-card-actions">
                                                <a href="{{ route('web.shop.showorder', $order->id) }}" class="sq-btn sq-btn--outline sq-btn--sm">
                                                    {{ __('web.view_receipt') }}
                                                </a>
                                                @if($canResume)
                                                    <a href="{{ route('web.shop.resume-payment', $order) }}" rel="noreferrer" class="sq-btn sq-btn--resume sq-btn--sm">
                                                        {{ __('web.resume_payment') }}
                                                    </a>
                                                @endif
                                            </div>
                                        </article>
                                    @endforeach
                                </div>

                                @if($orders->hasPages())
                                    {{ $orders->links('components.pagination') }}
                                @endif
                            @endif
                        </section>
                    </div>
                </div>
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
