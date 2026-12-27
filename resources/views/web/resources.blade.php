@extends('web.layouts.app')

@section('title', config('app.name').' | '.__('web.resources'))
@section('meta_description', __('web.meta_description_resources'))
@section('structured_data')
<script type="application/ld+json">
{!! json_encode(\App\Support\StorefrontSeo::breadcrumbSchema([
    ['name' => __('web.home'), 'url' => route('web.home')],
    ['name' => __('web.resources'), 'url' => route('web.resources')],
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
                            <span class="current">{{__('web.resources')}}</span>
                        </div>
                        <h1 class="page-title mb-0">{{__('web.resources')}}</h1>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- page-header -->

<div class="content-wrapper pad-none sq-resources-page" dir="{{ __('web.dir') }}">
    <div class="content-inner">
        <!-- Resources Section -->
        <section id="portfolio-section" class="portfolio-section sq-resources-section">
            <div class="container">
                @if (!empty($data['resources_title']))
                <div class="sq-resources-heading">
                    <h2>{{ $data['resources_title'] }}</h2>
                </div>
                @endif

                <div class="sq-resource-filters" role="group" aria-label="{{ __('web.categories') }}">
                    <button type="button" class="btn btn-default filter-button active" data-filter="all">{{__('web.all')}}</button>
                    @foreach ($categories as $category)
                    <button type="button" class="btn btn-default filter-button" data-filter="{{"cat".$category->id}}">{{$category->name}}</button>
                    @endforeach
                </div>

                <div class="sq-resources-grid">
                    @forelse ($resources as $resource)
                    @php
                        $ext = strtolower(pathinfo($resource->path, PATHINFO_EXTENSION) ?: 'file');
                        $isPdf = $ext === 'pdf';
                        $fileUrl = asset('storages/resources/'.$resource->path);
                    @endphp
                    <div class="sq-resource-item filter cat{{$resource->category_id}}">
                        <div class="sq-resource-card">
                            <div class="sq-resource-icon-wrap">
                                @if ($isPdf)
                                <img src="{{ asset('web_assets/images/pdf.png') }}" alt="PDF" width="44" height="44" loading="lazy">
                                @else
                                <img src="{{ asset('web_assets/images/jpg.png') }}" alt="{{ strtoupper($ext) }}" width="44" height="44" loading="lazy">
                                @endif
                            </div>
                            <span class="sq-resource-ext">{{ strtoupper($ext) }}</span>
                            <h3 class="sq-resource-title">{{ $resource->name }}</h3>
                            <div class="sq-resource-actions">
                                <a href="{{ $fileUrl }}" target="_blank" rel="noopener" class="sq-resource-btn sq-resource-btn--show">
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                    <span>{{ __('web.show') }}</span>
                                </a>
                                <a href="{{ $fileUrl }}" target="_blank" rel="noopener" download="{{ $resource->path }}" class="sq-resource-btn sq-resource-btn--download">
                                    <i class="bi bi-download" aria-hidden="true"></i>
                                    <span>{{ __('web.download') }}</span>
                                </a>
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="sq-resources-empty">
                        <p class="mb-0">{{ __('web.resources') }}</p>
                    </div>
                    @endforelse
                </div>
            </div>
        </section>
        <!-- Resources Section End -->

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
