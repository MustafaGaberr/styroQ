@extends('web.layouts.app')

@section('title', 'Latest Posts | ' . config('app.name'))
@section('meta_description', 'Read the latest articles.')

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
      height: 250px;
      object-fit: cover;
    }
    .pagination_blogs{
      text-align: center;
    }
    .pagination_blogs svg{
      width: 24px !important;
      height: 24px !important;
      color:#000;
    }
    .pagination_blogs span{
      color:#000 !important;
    }
    .pagination_blogs p{
      color:#000 !important;
    }
    .pagination_blogs a{
      color:#000 !important;
    }
    
    .card {
      position: relative;
      width: 100%;
      height: 250px;
      overflow: hidden;
      border-radius: 10px;
      box-shadow: 0 8px 20px rgba(0,0,0,0.4);
    }

    .card img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      transition: transform 0.5s ease;
    }

    .card:hover img {
      transform: scale(1.1);
    }

    .card .content {
      position: absolute;
      top: 20px;
      left: 20px;
      background: white;
      padding: 20px;
      width: 70%;
      border-radius: 5px;
      box-shadow: 0 4px 10px rgba(0,0,0,0.2);
    }

    .card .content h2 {
      font-size: 20px;
      margin: 0;
      line-height: 1.4;
    }

    .card .content h2 span {
      display: block;
      font-weight: bold;
      color: #333;
    }

    .card .content p {
      font-size: 13px;
      color: #555;
      margin-top: 8px;
      line-height: 1.5;
    }

    
   </style>
    <!-- <h1 class="text-2xl font-bold mb-4">Latest Posts</h1> -->
    <!-- page-header -->
    <div class="page-title-wrap typo-white">
        <div class="page-title-wrap-inner section-bg-img" data-bg="{{asset('web_assets/images/bg/page-title-bg.jpg')}}">
            <span class="black-overlay"></span>
            <div class="container">
                <div class="row text-center">
                    <div class="col-md-12">
                        <div class="page-title-inner">
                            <div id="breadcrumb" class="breadcrumb mb-1 mb-lg-2">
                                <a href="{{route('web.home')}}" class="theme-color">{{__('web.home')}}</a>
                                <span class="current">Blogs</span>
                            </div>
                            <h1 class="page-title mb-0">Blogs</h1>                                    
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- page-header -->
  <div class="content-wrapper pad-none shop-page">
    <div class="content-inner">
    <!-- Shop Section -->
    <section id="shop-section" class="shop-section pad-bottom-65">
      <div class="container shop" @if(app()->getLocale() == 'en') style="direction:ltr;" @else style="direction:rtl;" @endif  >
      <div class="row g-4">
        @foreach($posts as $post)
        <!-- Blog Card 1 -->
        <div class="col-lg-6 col-lg-offset-0 col-md-6 col-md-offset-0 col-sm-10 col-sm-offset-1 col-xs-12 mb-3">
            <div class="card">
            <img src="{{ \Str::startsWith($post->image, 'http') ? $post->image : asset('storages/' . $post->image) }}" alt="city">
            <div class="content">
              <h2>
                  @if(app()->getLocale() == 'en')
                  <span>{{ Str::limit(strip_tags($post->title_en ?? $post->title_en), 30) }}</span>
                  @else
                  <span>{{ Str::limit(strip_tags($post->title ?? $post->title), 30) }}</span>
                  @endif
               </h2>
              
                 @if(app()->getLocale() == 'en')
                   <p>{{ Str::limit(strip_tags($post->excerpt_en ?? $post->body_en), 70) }}</p>
                 @else
                   <p>{{ Str::limit(strip_tags($post->excerpt ?? $post->body), 70) }}</p>
                 @endif
                  
              
              <a href="/blogs/{{ $post->slug }}" class="link" style="color:#000;">Read More</a>
            </div>
          </div>
        </div>
       <!-- <div class="col-md-4"> 
        <div class="card h-100 shadow-sm border-0">
        <img src="{{ \Str::startsWith($post->image, 'http') ? $post->image : asset('storages/' . $post->image) }}" class="card-img-top" alt="Blog Title">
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
        <a href="/blogs/{{ $post->slug }}" class="btn btn-outline-primary btn-sm">Read More</a>
        </div>
        <div class="card-footer bg-white border-0 text-muted small">
        <i class="bi bi-calendar-event"></i> {{ optional($post->published_at)->translatedFormat('d M Y') }}
        </div>
        </div>
        </div>-->
        
      @endforeach
      </div>

      <div class="mt-5 pagination_blogs">{{ $posts->links() }}</div>
      </div>
    </section>
    </div>
  </div>
@endsection