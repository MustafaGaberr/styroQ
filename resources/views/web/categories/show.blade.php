@extends('web.layouts.app')

@php
    $isEn = app()->getLocale() === 'en';
    $catHeading = $isEn ? ($category->name_en ?? $category->name) : $category->name;
@endphp

@section('title', ($category->meta_title ?? $catHeading) . ' | ' . config('app.name') . ($posts->currentPage() > 1 ? ' - '.$posts->currentPage() : ''))
@section('meta_description', $category->meta_description ?? __('web.meta_description_blogs'))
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
    ['name' => $catHeading, 'url' => route('web.category.show', $category->slug)],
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
                            <a href="{{ route('web.home') }}" class="theme-color">{{ __('web.home') }}</a>
                            <a href="{{ route('web.blogs') }}" class="theme-color">{{ __('web.blogs') }}</a>
                            <span class="current">{{ $catHeading }}</span>
                        </div>
                        <h1 class="page-title mb-0">{{ $catHeading }}</h1>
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
                        $postTitle = $isEn ? ($post->title_en ?: $post->title) : ($post->title ?: $post->title_en);
                        $postExcerptRaw = $isEn ? ($post->excerpt_en ?: $post->body_en ?: $post->excerpt ?: $post->body) : ($post->excerpt ?: $post->body);
                        $postExcerpt = Str::limit(trim(strip_tags((string) $postExcerptRaw)), 160);
                        $postCategory = $post->category ? ($isEn ? ($post->category->name_en ?? $post->category->name) : $post->category->name) : null;
                    @endphp
                    <article class="sq-blog-card">
                        @if($imageUrl = $post->image_url)
                        <div class="sq-blog-card-media">
                            <img src="{{ $imageUrl }}" alt="{{ strip_tags($postTitle) }}" loading="lazy">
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
                    <p class="mb-0">{{ $catHeading }}</p>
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
