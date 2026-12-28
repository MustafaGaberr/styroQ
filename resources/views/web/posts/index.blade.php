@extends('web.layouts.app')

@section('title', __('web.latest_posts') . ' | ' . config('app.name') . ($posts->currentPage() > 1 ? ' - '.$posts->currentPage() : ''))
@section('meta_description', __('web.meta_description_blogs'))
@section('seo_pagination_links')
@if($posts->previousPageUrl())
<link rel="prev" href="{{ \App\Support\StorefrontSeo::toProductionUrl($posts->previousPageUrl()) }}">
@endif
@if($posts->nextPageUrl())
<link rel="next" href="{{ \App\Support\StorefrontSeo::toProductionUrl($posts->nextPageUrl()) }}">
@endif
@endsection
@section('structured_data')
<script type="application/ld+json">
{!! json_encode(\App\Support\StorefrontSeo::breadcrumbSchema([
    ['name' => __('web.home'), 'url' => route('web.home')],
    ['name' => __('web.blogs'), 'url' => route('web.blogs')],
]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}
</script>
@endsection

@section('meta_keywords', 'EIFS system cost in the GCC,
و دى حاجة related بجمل للبلوج,
uses of XPS boards in the GCC,
styrofoam blocks construction in the GCC,
polystyrene manufacturer,expanded polystyrene / Expanded Polystyrene (EPS),extruded polystyrene / Extruded Polystyrene (XPS),polystyrene factory,polystyrene products,polystyrene insulation,Styrofoam supplier,styrofoam blocks / EPS styrofoam blocks,GCC / GCC region,Qatar,Saudi Arabia / KSA,
largest expanded polystyrene manufacturer in Qatar,leading polystyrene manufacturers in Saudi Arabia and the GCC region,Insulation EPS,Lightweight fill EPS,Packaging EPS,EPS formwork,XPS polystyrene boards,EPS foam panels for thermal insulation,expanded polystyrene blocks,external insulation system / EIFS,insulating brick filling,lightweight packaging solutions,
geofoam blocks,
EPS filling for voids,
foam floats,
raised flooring solutions,
expanded polystyrene granules,
cork ice boxes,
vegetable boxes,
polystyrene building blocks,
foam molds for complex shapes,
foam arches,
foam cornices,
foam columns,
foam domes,
thermal insulation,
building construction,
civil engineering,
floatation,
architectural design,
packaging,
void filling,
lightweight fill,
innovative polystyrene solutions,
high-quality EPS and XPS products,
class A fire‑retardant products,quality and sustainability,EPS product innovation,excellent customer service')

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
                            <span class="current">{{__('web.blogs')}}</span>
                        </div>
                        <h1 class="page-title mb-0">{{__('web.blogs')}}</h1>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- page-header -->

<div class="content-wrapper pad-none sq-blogs-page" dir="{{ __('web.dir') }}">
    <div class="content-inner">
        <section id="shop-section" class="sq-blogs-section">
            <div class="container">
                @if ($posts->isNotEmpty())
                <div class="sq-blogs-grid">
                    @foreach($posts as $post)
                    @php
                        $isEn = app()->getLocale() === 'en';
                        $postTitle = $isEn ? ($post->title_en ?: $post->title) : ($post->title ?: $post->title_en);
                        $postExcerptRaw = $isEn ? ($post->excerpt_en ?: $post->body_en ?: $post->excerpt ?: $post->body) : ($post->excerpt ?: $post->body);
                        $postExcerpt = Str::limit(trim(strip_tags((string) $postExcerptRaw)), 160);
                        $postCategory = $post->category ? ($isEn ? ($post->category->name_en ?? $post->category->name) : $post->category->name) : null;
                    @endphp
                    <article class="sq-blog-card">
                        @if($imageUrl = $post->image_url)
                        <div class="sq-blog-card-media">
                            <img src="{{ $imageUrl }}" alt="{{ strip_tags($postTitle) }}" width="400" height="250" @if($loop->index < 3) decoding="async" @else loading="lazy" decoding="async" @endif>
                        </div>
                        @endif
                        <div class="sq-blog-card-body">
                            @if ($postCategory || $post->published_at)
                            <div class="sq-blog-card-meta">
                                @if ($postCategory)
                                <span class="sq-blog-card-cat">{{ $postCategory }}</span>
                                @endif
                                @if ($post->published_at)
                                <span class="sq-blog-card-date">
                                    <i class="bi bi-calendar3" aria-hidden="true"></i>
                                    <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->translatedFormat('d M Y') }}</time>
                                </span>
                                @endif
                            </div>
                            @endif

                            <h2 class="sq-blog-card-title">
                                <a href="{{ route('web.post.show', $post->slug) }}" class="sq-blog-card-link">{{ strip_tags($postTitle) }}</a>
                            </h2>

                            @if ($postExcerpt !== '')
                            <p class="sq-blog-card-excerpt">{{ $postExcerpt }}</p>
                            @endif

                            <span class="sq-blog-card-cta" aria-hidden="true">
                                {{ __('web.read_more') }}
                                <i class="bi bi-arrow-right"></i>
                            </span>
                        </div>
                    </article>
                    @endforeach
                </div>
                @else
                <div class="sq-blogs-empty">
                    <p class="mb-0">{{ __('web.blogs') }}</p>
                </div>
                @endif

                @if ($posts->hasPages())
                <div class="sq-blogs-pagination">{{ $posts->links() }}</div>
                @endif
            </div>
        </section>
    </div>
</div>
@endsection
