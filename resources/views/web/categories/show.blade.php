@extends('web.layouts.app')

@section('title', $category->meta_title ?? ($category->name . ' | ' . config('app.name')))
@section('meta_description', $category->meta_description ?? 'Articles in ' . $category->name)

@section('content')
<style>
  .shop-section {
    padding: 2rem 0;
  }

  .shop-section .card {
    transition: transform 0.3s ease;
  }

  .shop-section .card:hover {
    transform: translateY(-5px);
  }

  .shop-section .card img {
    height: 200px;
    object-fit: cover;
  }

  .pagination_blogs {
    text-align: center;
  }

  .pagination_blogs svg {
    width: 24px !important;
    height: 24px !important;
    color: #000;
  }

  .pagination_blogs span {
    color: #000 !important;
  }

  .pagination_blogs p {
    color: #000 !important;
  }

  .pagination_blogs a {
    color: #000 !important;
  }
</style>
<!-- <h1 class="text-2xl font-bold mb-4">Latest Posts</h1> -->
<div class="content-wrapper pad-none shop-page">
  <div class="content-inner">
    <!-- Shop Section -->
    <section id="shop-section" class="shop-section pad-bottom-65">
      <div class="container shop">
        <h1 class="text-2xl font-bold mb-4">{{ $category->name }}</h1>
        <div class="row g-4">
          @foreach($posts as $post)
          <!-- Blog Card 1 -->
          <div class="col-md-4">
            <div class="card h-100 shadow-sm border-0">
              @if($imageUrl = $post->image_url)
              <img src="{{ $imageUrl }}" class="card-img-top" alt="Blog Title">
              @endif
              <div class="card-body">
                <span class="badge bg-primary mb-2">
                  {{ $post->category ? $post->category->name : 'Uncategorized' }}
                </span>
                <h5 class="card-title">
                  {{ $post->title }}
                </h5>
                <p class="card-text text-muted">
                  {{ Str::limit(strip_tags($post->excerpt ?? $post->body), 140) }}
                </p>
                <a href="{{ route('web.post.show', $post->slug) }}" class="btn btn-outline-primary btn-sm">{{__('web.read_more')}}</a>
              </div>
              <div class="card-footer bg-white border-0 text-muted small">
                <i class="bi bi-calendar-event"></i> {{ optional($post->published_at)->translatedFormat('d M Y') }}
              </div>
            </div>
          </div>
         
         
          @endforeach

        </div>

        <div class="mt-5 pagination_blogs">{{ $posts->links() }}</div>
      </div>
    </section>
  </div>
</div>

@endsection