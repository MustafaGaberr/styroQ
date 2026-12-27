@extends('web.layouts.app')

@section('title', config('app.name').' | '.$product->name)
@section('meta_description', Str::limit(trim(strip_tags((string) $product->description)), 160) ?: __('web.default_meta_description'))
@section('use_quill', '1')
@section('structured_data')
<script type="application/ld+json">
{!! json_encode(\App\Support\StorefrontSeo::breadcrumbSchema(array_values(array_filter([
    ['name' => __('web.home'), 'url' => route('web.home')],
    $product->category ? ['name' => $product->category->name, 'url' => route('web.category', $product->category->slug)] : null,
    ['name' => $product->name, 'url' => route('web.product', $product->slug)],
]))), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}
</script>
@endsection

@section('css')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css">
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
                            @if ($product->category)
                            <a href="{{route('web.category', $product->category->slug)}}" class="theme-color">{{$product->category->name}}</a>
                            @endif
                            <span class="current">{{$product->name}}</span>
                        </div>
                        <h1 class="page-title mb-0">{{$product->name}}</h1>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- page-header -->

<!-- Page Content -->
<div class="content-wrapper pad-none sq-product-page" dir="{{ __('web.dir') }}">
    <div class="content-inner">
        <section class="sq-product-section">
            <div class="container">
                <div class="sq-product-layout">
                    <!-- Main Product Column -->
                    <article class="sq-product-main">
                        @if ($product->category)
                        <a href="{{route('web.category', $product->category->slug)}}" class="sq-product-back">
                            <i class="bi bi-arrow-left" aria-hidden="true"></i>
                            <span>{{$product->category->name}}</span>
                        </a>
                        @endif

                        @if ($images->isNotEmpty())
                        <div class="sq-product-gallery {{ count($images) === 1 ? 'is-single' : '' }}">
                            @foreach ($images as $image)
                            <div class="sq-gallery-card">
                                <a href="{{asset('storages/images/products/'.$product->id.'/'.$image->image)}}" class="sq-gallery-card-link" data-lightbox="gallery" data-title="{{ $image->description ?: $product->name }}">
                                    <img src="{{asset('storages/images/products/'.$product->id.'/'.$image->image)}}" alt="{{ $image->description ?: $product->name }}" width="600" height="450" @if($loop->first) fetchpriority="high" decoding="async" @else loading="lazy" decoding="async" @endif>
                                </a>
                                @if ($image->description)
                                <div class="sq-gallery-caption">
                                    @if ($image->link)
                                    <a href="{{ $image->link }}">{{ $image->description }}</a>
                                    @else
                                    <span>{{ $image->description }}</span>
                                    @endif
                                </div>
                                @endif
                            </div>
                            @endforeach
                        </div>
                        @endif

                        <div class="sq-ind-sections ql-snow">
                            @foreach ($product->sections as $section)
                            <div class="sq-ind-section-block {{$section->class}} ql-editor">
                                {!! \App\Support\StorefrontHtml::clean($section->content) !!}
                            </div>
                            @endforeach
                        </div>
                    </article>

                    <!-- Related Products Sidebar -->
                    @if (!empty($next_products))
                    <aside class="sq-ind-related" aria-label="{{ __('web.related_products') }}">
                        <h2 class="sq-ind-related-heading">{{ __('web.related_products') }}</h2>
                        @foreach ($next_products as $next_product)
                        <a href="{{ route('web.product', $next_product['slug']) }}" class="sq-ind-related-card">
                            <div class="sq-ind-related-media">
                                <img src="/storages/images/products/{{$next_product['image']}}" alt="{{ $next_product['name'] }}" loading="lazy" />
                            </div>
                            <div class="sq-ind-related-body">
                                <h3 class="sq-ind-related-title">{{ $next_product['name'] }}</h3>
                                @if (!empty($next_product['description']))
                                <p class="sq-ind-related-desc">{{ $next_product['description'] }}</p>
                                @endif
                                <span class="sq-ind-related-cta">
                                    {{ __('web.read_more') }}
                                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                </span>
                            </div>
                        </a>
                        @endforeach
                    </aside>
                    @endif
                </div>
            </div>
        </section>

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

@section('js')
<script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js"></script>
<script>
    if (typeof lightbox !== 'undefined') {
        lightbox.option({
            'resizeDuration': 200,
            'wrapAround': true
        });
    }
</script>
@endsection
