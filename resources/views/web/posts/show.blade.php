@extends('web.layouts.app')

@section('title', $post->meta_title ?? $post->title)
@section('meta_description', $post->meta_description ?? Str::limit(strip_tags($post->excerpt ?? $post->body), 155))
@section('canonical', $post->canonical_url ?? url()->current())
@section('meta_keywords', $post->meta_keywords??  '')
@section('meta_image', $post->image ?? asset('images/default-post-image.jpg'))

@section('content')
  <div class="content-wrapper pad-none shop-page">
    <div class="content-inner">
    <!-- Shop Section -->
    <section id="shop-section" class="shop-section pad-bottom-65" @if(app()->getLocale() == 'en') style="direction:ltr;" @else style="direction:rtl;" @endif>
      <div class="container shop">
      <nav class="text-sm text-gray-500 mb-4" style="color:#000;">
        <a href="{{ route('web.home') }}" style="color:#000;">{{__('web.home')}}</a>
        @if($post->category)
      &nbsp;/&nbsp;
      <a href="{{ route('web.category.show', $post->category->slug) }}" style="color:#000;">{{ $post->category->name }}</a>
      @endif
      </nav>

      <article class="prose lg:prose-lg max-w-none" >
        @if($imageUrl = $post->image_url)
        <img src="{{ $imageUrl }}" class="img-fluid mb-3"/>
        @endif
        <h1 class="mb-3">
            @if(app()->getLocale() == 'en')  {{  $post->title_en }}  @else  {{  $post->title }} @endif
        </h1>
        <div style="color:#000"> 
         @if(app()->getLocale() == 'en') 
          {!! \App\Support\StorefrontHtml::clean($post->body_en) !!}
         @else  
          {!! \App\Support\StorefrontHtml::clean($post->body) !!}
         @endif
        </div>
      </article>

      <div class="mt-8" style="color:#000;display:none;">
        <strong>Tags:</strong>
        @foreach($post->tags as $tag)
      <a class="inline-block text-xs bg-gray-200 rounded px-2 py-1 mr-1" style="color:#000;"  href="{{ route('web.tag.show', $tag->slug) }}">
      {{ $tag->name }}
      </a>
      @endforeach
      </div>
      </div>
    </section>
    </div>
  </div>
@endsection
