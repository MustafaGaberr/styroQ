@extends('web.layouts.app')

@section('title', config('app.name').' | '.$category->name)
@section('meta_description', Str::limit(trim(strip_tags((string) $category->description)), 160) ?: __('web.default_meta_description'))
@section('structured_data')
<script type="application/ld+json">
{!! json_encode(\App\Support\StorefrontSeo::breadcrumbSchema([
    ['name' => __('web.home'), 'url' => route('web.home')],
    ['name' => $category->name, 'url' => route('web.category', $category->slug)],
]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}
</script>
@endsection

@section('css')
<link rel="stylesheet" href="{{ asset('web_assets/css/phase08-homepage-inner-pages.css?v=08') }}" />
@endsection

@section('content')
<!-- page-header -->
<div class="page-title-wrap typo-white sq-inner-header">
    <div class="page-title-wrap-inner section-bg-img" style="background-image: url('{{asset('web_assets/images/bg/page-title-bg.jpg')}}');" data-bg="{{asset('web_assets/images/bg/page-title-bg.jpg')}}">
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
                    <a href="{{ route('web.product', $product->slug) }}" class="sq-ind-card" aria-label="{{ $product->name }}">
                        <img src="{{ asset('storages/images/products/'.$product->image) }}" alt="{{ $product->name }}" width="400" height="300" @if($loop->index < 3) decoding="async" @else loading="lazy" decoding="async" @endif />
                        <div class="sq-ind-card-scrim" aria-hidden="true"></div>
                        <div class="sq-ind-card-overlay">
                            <div class="sq-ind-card-icon-wrap" aria-hidden="true">
                                <span class="sq-ind-card-icon">
                                    <i class="icon-link"></i>
                                </span>
                            </div>
                            <div class="sq-ind-card-title-wrap">
                                <h2 class="sq-ind-card-title">{{ $product->name }}</h2>
                            </div>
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
                        <a href="#page" aria-label="{{ __('web.back_to_top') }}">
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
