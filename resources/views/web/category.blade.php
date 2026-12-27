@extends('web.layouts.app')

@section('title', config('app.name').' | '.$category->name)

@section('css')
<link rel="stylesheet" href="{{ asset('web_assets/css/phase08-homepage-inner-pages.css?v=03') }}" />
@endsection

@section('content')
<!-- page-header -->
<div class="page-title-wrap typo-white sq-inner-header">
    <div class="page-title-wrap-inner section-bg-img" data-bg="{{asset('web_assets/images/bg/page-title-bg.jpg')}}">
        <span class="black-overlay"></span>
        <div class="container">
            <div class="row text-center">
                <div class="col-md-12">
                    <div class="page-title-inner">
                        <div id="breadcrumb" class="breadcrumb mb-1 mb-lg-2">
                            <a href="{{route('web.home')}}" class="theme-color">{{__('web.home')}}</a>
                            <span class="current">{{$category->name}}</span>
                        </div>
                        <h1 class="page-title mb-0">{{$category->name}}</h1>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- page-header -->

<div class="content-wrapper pad-none sq-category-page" dir="{{ __('web.dir') }}">
    <div class="content-inner">
        <!-- Industrial Products Section -->
        <section id="portfolio-section" class="portfolio-section sq-category-section">
            <div class="container">
                @if ($products->isNotEmpty())
                <div class="sq-ind-grid">
                    @foreach ($products as $product)
                    <a href="{{ route('web.product', $product->slug) }}" class="sq-ind-card">
                        <div class="sq-ind-card-media">
                            <img src="{{ asset('storages/images/products/'.$product->image) }}" alt="{{ $product->name }}" title="{{ $product->name }}" loading="lazy" />
                            <div class="sq-ind-card-scrim" aria-hidden="true">
                                <span class="sq-ind-card-view-badge">
                                    <i class="bi bi-arrow-up-right"></i>
                                </span>
                            </div>
                        </div>
                        <div class="sq-ind-card-body">
                            <h2 class="sq-ind-card-title">{{ $product->name }}</h2>
                            <span class="sq-ind-card-cta">
                                {{ __('web.read_more') }}
                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </span>
                        </div>
                    </a>
                    @endforeach
                </div>
                @else
                <div class="sq-ind-empty">
                    <p class="mb-0">{{ $category->name }}</p>
                </div>
                @endif
            </div>
        </section>
        <!-- Industrial Products Section End -->

        <!-- Get a Quote Section -->
        <section id="get-quote-section" class="get-quote-section bg-theme pad-none pad-tb-md-none relative o-visible index-1">
            <div class="container">
                <div class="pad-top-35 pad-bottom-30 pe-2 pe-lg-0 ps-lg-0 ps-2">
                    <div class="row">
                        <div class="col-md-12">
                            <h3 class="get-quote text-center text-uppercase">{{__('web.get_quote')}}
                                <a class="btn-link" href="{{route('web.contact')}}">
                                    {{__('web.contact')}}
                                </a>
                            </h3>
                        </div>
                    </div>
                    <div class="move-top page-scroll">
                        <a href="#page" aria-label="{{ __('web.home') }}">
                            <i class="bi bi-arrow-up" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </div>
        </section>
        <!-- Get a Quote Section End -->
    </div>
</div>
@endsection
