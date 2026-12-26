@extends('web.layouts.app')
@section('css')
<!--Title-->
@section('title', config('app.name').' | '.$product->name)

<style>
    .test{
        border-radius: 8px;
        height: 300px;
        background-position: center;
        background-size: cover;
        /* width: 100%; */
    }
    .blog-single-img img{
        padding: 1px;
    }
    .img-hover:hover{
        opacity: 0.8;
        padding: 2px;
    }
    .lb-close {
  position: absolute !important;
  top: 10px !important;
  right: 15px !important;
  width: 35px !important;
  height: 35px !important;
  background: url('https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/images/close.png') no-repeat center center !important;
  background-size: contain !important;
  z-index: 9999 !important;
  opacity: 1 !important;
}
</style>
@endsection
@section('content')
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
<div class="content-wrapper pad-none">
    <div class="content-inner">
        <div class="row" dir="{{__('web.dir')}}">
            
            <!-- Blog Single Section -->
            <section id="blog-single" class="blog-single col-lg-8">
                <div class="container">
                    <!-- Blog Main Wrap -->
                    <div class="blog-main-wrap blog-list">
                        <!-- Row -->
                        <div class="row ql-snow" style="color:#666666">
                            <!-- Col -->
                            <div class="col-12">
                                <!-- Go Back Link -->
                                <div class="go-back-link">
                                    <a href="{{route('web.category', $product->category->slug)}}" class="btn btn-info mb-5" >
                                        <i class="bi bi-arrow-left"></i> {{$product->category->name}}
                                    </a>
                                </div>
                            </div>
                            
                            {{-- @foreach ($images as $image)
                            <div class="col-12 col-md-4 p-1 mb-2">
                                <!-- blog-wrap -->
                                <div class="test" style="background-image: url({{asset('storages/'.$image)}})">
                                    
                                </div>
                                <!-- blog-wrap -->
                            </div>
                            @endforeach --}}
                            
                            @foreach ($images as $image)
                            <div href="{{asset('storages/images/products/'.$product->id.'/'.$image->image)}}"  class="{{count($images)>1?'col-md-4':'col-md-6'}} col-12">
                                <!-- blog-wrap -->
                                <div class="blog-wrap pb-3">
                                    <!-- blog-info-wrap -->
                                    <div class="blog-info-wrap b-radius-8 card">
                                        <!-- blog img -->
                                        <div class="blog-single-img">
                                            <a href="{{asset('storages/images/products/'.$product->id.'/'.$image->image)}}" data-lightbox="gallery" data-title="{{$product->id}}">
                                                <img src="{{asset('storages/images/products/'.$product->id.'/'.$image->image)}}" class="img-fluid b-radius-8 {{$image->link?'img-hover':''}}" alt="{{$product->name}}">
                                            </a>
                                            
                                        </div>
                                        @if ($image->description)
                                        <!-- img description -->
                                        <a href="{{$image->link}}" class="text-center m-1">
                                            <h5 class="my-2">{{$image->description}}</h5>
                                        </a>
                                        @endif
                                    </div>
                                    <!-- blog-info-wrap -->
                                </div>
                                <!-- blog-wrap -->
                            </div>
                            @endforeach
                            
                            
                            @foreach ($product->sections as $section)
                            <div class="col-12 {{$section->class}} ql-editor dfdf">
                                {!! \App\Support\StorefrontHtml::clean($section->content) !!}
                            </div>
                            @endforeach   
                            
                            <!-- Col -->
                            <!-- Sidebar -->
                            <!-- Col -->
                            {{-- 
                            <div class="col-lg-4 ps-5 px-sm-15">
                                <!-- Sidebar -->
                                <div class="sidebar right-sidebar">
                                    
                                    <!-- Categories -->
                                    <div class="widget category-widget">
                                        <div class="widget-title">
                                            <!-- Title -->
                                            <h2 class="title">Our Products</h2>
                                        </div>
                                        <ul class="category-list">
                                            @foreach ($products as $product)
                                            <li class="cat-item">
                                                @if ($product->slug==$slug)
                                                <a href="javascript:void(0);" class="text-black-50">{{$product->name}}</a>
                                                @else
                                                <a href="{{route('web.product', $product->slug)}}" class="text-dark">{{$product->name}}</a>
                                                @endif
                                            </li>
                                            @endforeach
                                            
                                        </ul>
                                    </div>
                                    <!-- Categories -->											
                                    
                                    <!-- Tag Cloud -->
                                    <div class="widget tag-cloud">
                                        <div class="widget-title">
                                            <!-- Title -->
                                            <h3 class="title">Tag List</h3>
                                        </div>
                                        <div class="tagcloud">
                                            <a href="#" class="tag-cloud-link">All</a>
                                            <a href="#" class="tag-cloud-link">Commercial</a>
                                            <a href="#" class="tag-cloud-link">Development</a>
                                            <a href="#" class="tag-cloud-link">Residential</a>
                                            <a href="#" class="tag-cloud-link">Kitchen</a>
                                            <a href="#" class="tag-cloud-link">Construction</a>
                                            <a href="#" class="tag-cloud-link">Interior</a>																								
                                        </div>
                                    </div>
                                    <!-- Tag Cloud -->											
                                    
                                </div>
                                <!-- Sidebar -->
                            </div> 
                            --}}
                            
                            
                            
                            <!-- Row -->
                        </div>
                        <!-- Blog Main Wrap -->
                    </div>
                </div>
                <!-- Container -->
            </section>
            <!-- Blogs Section End -->
            
            
            <section id="blog-section" class="blog-section pad-bottom-70 col-lg-4 ps-5 px-sm-15">
                <div class="container">
                    <!-- Blog Main Wrap -->
                    <div class="blog-main-wrap blog-grid masonry-grid-default">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="isotope-grid" data-gutter="20" data-cols="1">											
                                    @foreach ($next_products as $next_product)
                                    <!-- isotope-item-->
                                    <div class="isotope-item">
                                        <div class="blog-style-1 post-type post-grid">
                                            <!--Blog Inner-->
                                            <div class="blog-inner mb-4">
                                                <div class="blog-thumb relative">
                                                    <img src="/storages/images/products/{{$next_product['image']}}" class="img-fluid" width="767" height="641" alt="{{$product->name}}" />
                                                </div>
                                                <div class="blog-details" style="padding: .5rem;">
                                                    <div class="top-meta">
                                                        <ul class="top-meta-list d-flex">
                                                            <li><div class="post-date"><a href="{{route('web.product', $next_product['slug'])}}">{{$next_product['name']}}</a></div></li>
                                                        </ul>
                                                    </div>
                                                    <div class="blog-title">
                                                        <h2 class="margin-bottom-10" style="
    line-height: 15px;
    font-size: 30px;"><a href="{{route('web.product', $next_product['slug'])}}" class="blog-name text-dark">{{$next_product['description']}}</a></h2>
                                                    </div>														
                                                    <div class="post-desc mt-2">
                                                        <div class="blog-link">
                                                            <a href="{{route('web.product', $next_product['slug'])}}" class="link font-w-500">
                                                                <i class="icon-link"></i> @lang('web.read_more')
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <!--Blog Inner Ends-->
                                        </div>
                                    </div>
                                    <!-- isotope-item end-->
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            
            
            
            <!-- Get a Quote Section -->
            <section id="get-quote-section" class="get-quote-section bg-theme pad-none pad-tb-md-none relative o-visible index-1">
                <div class="container">
                    <div class="pad-top-35 pad-bottom-30 pe-2 pe-lg-0 ps-lg-0 ps-2">
                        <!-- Row -->						
                        <div class="row">
                            <!-- Col -->
                            <div class="col-md-12">
                                <h3 class="get-quote text-center text-uppercase">{{__('web.get_quote')}}
                                    <a class="btn-link" href="{{route('web.contact')}}">														
                                        {{__('web.contact')}}													
                                    </a>
                                </h3>
                            </div>
                            <!-- Col -->																		
                        </div>
                        <!-- Row -->
                        <div class="move-top page-scroll">
                            <a href="#page">
                                <i class="bi bi-arrow-up"></i>
                            </a>
                        </div>
                    </div>	
                </div>
                <!-- Container -->
            </section>
            <!-- Get a Quote Section End -->
        </div>
    </div>
</div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js"></script>

    <script>
        // Optional: Lightbox settings
        lightbox.option({
          'resizeDuration': 200,
          'wrapAround': true
        })
    </script>
@endsection

