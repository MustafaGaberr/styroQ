@extends('web.layouts.app')

@php
    $isEn = app()->getLocale() === 'en';
    $postTitle = $isEn ? ($post->title_en ?: $post->title) : ($post->title ?: $post->title_en);
    $postCategoryName = $post->category ? ($isEn ? ($post->category->name_en ?? $post->category->name) : $post->category->name) : null;
@endphp

@section('title', $post->meta_title ?? $postTitle)
@section('meta_description', $post->meta_description ?? Str::limit(strip_tags($post->excerpt ?? $post->body), 155))
@section('canonical', $post->canonical_url ?? url()->current())
@section('meta_keywords', $post->meta_keywords ?? '')
@section('meta_image', $post->image ?? asset('images/default-post-image.jpg'))

@section('css')
<link rel="stylesheet" href="{{ asset('web_assets/css/phase08-homepage-inner-pages.css?v=08') }}" />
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
                            <a href="{{ route('web.home') }}" class="theme-color">{{ __('web.home') }}</a>
                            <a href="{{ route('web.blogs') }}" class="theme-color">{{ __('web.blogs') }}</a>
                            @if ($post->category)
                            <a href="{{ route('web.category.show', $post->category->slug) }}" class="theme-color">{{ $postCategoryName }}</a>
                            @endif
                        </div>
                        <h1 class="page-title mb-0">{{ $postTitle }}</h1>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- page-header -->

<div class="content-wrapper pad-none sq-blog-detail-page" dir="{{ __('web.dir') }}">
    <div class="content-inner">
        <section id="shop-section" class="sq-article-section">
            <div class="container">
                <article class="sq-article-shell">
                    @if ($post->category || $post->published_at)
                    <div class="sq-article-meta">
                        @if ($post->category)
                        <a href="{{ route('web.category.show', $post->category->slug) }}" class="sq-article-meta-cat">{{ $postCategoryName }}</a>
                        @endif
                        @if ($post->published_at)
                        <span class="sq-article-meta-date">
                            <i class="bi bi-calendar3" aria-hidden="true"></i>
                            <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->translatedFormat('d M Y') }}</time>
                        </span>
                        @endif
                    </div>
                    @endif

                    @if($imageUrl = $post->image_url)
                    <div class="sq-article-hero">
                        <img src="{{ $imageUrl }}" alt="{{ $postTitle }}" class="img-fluid"/>
                    </div>
                    @endif

                    <div class="sq-article-body ql-snow">
                        @if($isEn)
                        {!! \App\Support\StorefrontHtml::clean($post->body_en) !!}
                        @else
                        {!! \App\Support\StorefrontHtml::clean($post->body) !!}
                        @endif
                    </div>

                    <div class="sq-article-footer">
                        <a href="{{ route('web.blogs') }}" class="sq-article-back">
                            <i class="bi bi-arrow-left" aria-hidden="true"></i>
                            <span>{{ __('web.blogs') }}</span>
                        </a>
                    </div>
                </article>
            </div>
        </section>
    </div>
</div>
@endsection
