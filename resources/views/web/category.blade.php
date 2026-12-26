@extends('web.layouts.app')
@section('css')
<!--Title-->
@section('title', config('app.name').' | '.$category->name)

<style>
.portfolio-classic .portfolio-overlay-wrap .portfolio-thumb:before {
    content: "";
    display:none !important;
}
.portfolio-classic .portfolio-overlay-wrap .portfolio-thumb:after {
    content: "";
    display:none !important;
}
.portfolio-thumb {
    aspect-ratio: 2 / 3;   /* keeps consistent ratio */
    overflow: hidden;
}

.portfolio-thumb img {
    width: 100%;
    height: 100%;
    min-height:300px;
    object-fit: cover;
}
</style>
@endsection
@section('content')
 <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css">
<!-- page-header -->
<div class="page-title-wrap typo-white">
    <div class="page-title-wrap-inner section-bg-img" data-bg="{{asset('web_assets/images/bg/page-title-bg.jpg')}}"  data-alt="Product-bg-1" data-title="Product-bg-1">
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

<div class="content-wrapper pad-none">
    <div class="content-inner">					
        <!-- Portfolio Section -->
        <section id="portfolio-section" class="portfolio-section">
            <div class="container">
                <div class="row">
                    <!-- Col -->
                    {{-- <div class="offset-md-2 col-md-8">
                        <div class="title-wrap text-center">
                            <div class="section-title">
                                <h2 class="title mb-0">We Are <span class="theme-color">Experts</span></h2>	
                            </div>										
                        </div>
                    </div> --}}
                    
                    <!-- Col -->
                    
                    <div class="col-md-12">
                        <div class="row portfolio-wrap portfolio-classic">
                            @foreach ($products as $product)
                            <!-- .portfolio-item start-->  
                           
                            <div class="portfolio-item portfolio-overlay-wrap col-lg-4 col-md-4 col-sm-4 col-xs-6 filter kitchen">
                                <!-- .portfolio-thumb -->
                                
                                <div class="portfolio-thumb relative">
                                    <a href="{{route('web.product', $product->slug)}}" >
                                    <img src="{{asset('storages/images/products/'.$product->image)}}" class="img-fluid" 
                                         alt="{{$product->name}}" title="{{$product->name}}" />
                                         </a>
                                    <!-- .portfolio-wrap -->
                                    <div class="portfolio-wrap">
                                        <div class="portfolio-details-overlay">
                                            <h2 class="mb-1">
                                                <a href="{{route('web.product', $product->slug)}}" >{{$product->name}}</a>
                                            </h2>
                                            <div class="portfolio-icons">
                                                <!-- {{route('web.product', $product->slug)}}  -->
                                                <a href="{{route('web.product', $product->slug)}}"  class="link-icon">
                                                    <i class="icon-link"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- .portfolio-wrap -->
                                    
                                </div>
                               
                            </div>
                            <!-- .portfolio-item end-->
                            @endforeach
                            
                        </div>
                    </div>	
                </div>
            </div>
        </section>
        <!-- Portfolio Section End -->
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

@endsection

@section('js')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js"></script>

    <script>
        // Optional: Lightbox settings
        lightbox.option({
          'resizeDuration': 200,
          'wrapAround': true
        })
    </script>
<script type="text/javascript">

    

    jQuery(document).ready(function () {
        //javascript on click go to link
        jQuery(document).on('click', '.portfolio-thumb', function (e) {
            console.log(e);
            
            e.preventDefault();
            var href = jQuery(this).find('a').attr('href');
            window.location.href = href;
        });
    });
</script>
@endsection