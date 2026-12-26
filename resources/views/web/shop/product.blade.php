@extends('web.layouts.app')

@section('title', env('APP_NAME') .' | '. $product->name )
@section('meta_title', $product->name)
@section('meta_description', ((strip_tags($product->description))) )

@section('meta_keywords', 'polystyrene manufacturer,expanded polystyrene / Expanded Polystyrene (EPS),extruded polystyrene / Extruded Polystyrene (XPS),polystyrene factory,polystyrene products,polystyrene insulation,Styrofoam supplier,styrofoam blocks / EPS styrofoam blocks,GCC / GCC region,Qatar,Saudi Arabia / KSA,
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

@section('og_image', ('https://www.styroq.com/storages/images/shop/'.$product->image)) 

@section('css')
<!--Title-->
<!--<title>{{env('APP_NAME')}} | {{$product->name}}</title>-->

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
          right: 33% !important;
          width: 35px !important;
          height: 35px !important;
          background: url('https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/images/close.png') no-repeat center center !important;
          background-size: contain !important;
          z-index: 9999 !important;
          opacity: 1 !important;
        }
</style>
@endsection

@section('js')


<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/axios/1.7.8/axios.min.js" integrity="sha512-v8+bPcpk4Sj7CKB11+gK/FnsbgQ15jTwZamnBf/xDmiQDcgOIYufBo6Acu1y30vrk8gg5su4x0CG3zfPaq5Fcg==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>
    function addToCart(id){
        axios.post("{{route('web.cart.store')}}", {
            "_token": "{{ csrf_token() }}",
            "product_id": id
        }, {
            headers: {
                'X-CSRF-TOKEN': "{{ csrf_token() }}",
                'Accept': 'application/json'
            }
        }).then(function ({data}) {
            if(data.status == true){
                if (typeof window.updateHeaderCartCount === 'function' && typeof data.cart_count !== 'undefined') {
                    window.updateHeaderCartCount(data.cart_count);
                }
                Swal.fire({
                    icon: 'success',
                    title: "{{__('web.done')}}",
                    text: data.message,
                })
            }
        }).catch(function (error) {
            if (error.response && error.response.status==401) {
                window.location.href = "{{route('web.login.show')}}";
            }
        })
    }
</script>
<script type="application/ld+json">
{!! json_encode([
    "\x40context" => "https://schema.org",
    "@type" => "Product",
    "name" => $product->name,
    "image" => ['https://www.styroq.com/storages/images/shop/'.$product->image],
    "description" => strip_tags($product->description),
    "sku" => $product->sku ?? "",
    "brand" => [
        "@type" => "Brand",
        "name" => $product->brand ?? "StyroQ"
    ],
    "offers" => [
        "@type" => "Offer",
        "priceCurrency" => "kwt",
        "price" => $product->price,
        "availability" => "https://schema.org/InStock",
        "url" => url()->current()
    ]
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_HEX_TAG | JSON_HEX_AMP) !!}
</script>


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
                                    <a href="javascript:history.back()" class="btn btn-info mb-5" >
                                        <i class="bi bi-arrow-left"></i> {{__('web.back')}}
                                    </a>
                                    <a href="javascript:void(0);" onclick="addToCart({{$product->id}})" class="btn btn-info mb-5 styroq-add-to-cart-btn">
                                        <svg class="styroq-cart-svg" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                            <circle cx="9" cy="21" r="1"></circle>
                                            <circle cx="20" cy="21" r="1"></circle>
                                            <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                                        </svg>
                                        <span>{{__('web.add_to_cart')}}</span>
                                    </a>
                                </div>
                            </div>
                            <div class="col-md-6 col-12">
                                <!-- blog-wrap -->
                                <div class="blog-wrap pb-3">
                                    <!-- blog-info-wrap -->
                                    <div class="blog-info-wrap b-radius-8 card">
                                        <!-- blog img -->
                                        
                                        
                                        
                                        <div class="blog-single-img">
                                            <a href="{{asset(env('STORAGE_PATH').'/images/shop/'.$product->image)}}" data-lightbox="gallery" data-title="{{$product->id}}">
                                                <img src="{{asset(env('STORAGE_PATH').'/images/shop/'.$product->image)}}" class="img-fluid b-radius-8 " alt="{{$product->name}}">
                                            </a>
                                            
                                        </div>
                                        
                                        <div class="text-center">
                                            {{-- <h5 class="my-2">{{__('web.currency')}} {{$product->final_price}}</h5> --}}
                                            <h2 class="font-w-600 theme-color mb-0 py-3">
                                                @if ($product->discount>0)
                                                <span class="text-danger text-decoration-line-through text-small">{{__('web.currency')}} {{$product->price}}</span>
                                                {{__('web.currency')}} {{$product->final_price}}
                                                @else
                                                <span>{{__('web.currency')}} {{$product->price}}</span>
                                                @endif
                                            </h2>
                                        </div>
                                        @if($product->box_models != '' && $product->box_models != null )
                                            <script type="module"
                                                src="https://unpkg.com/@google/model-viewer/dist/model-viewer.min.js">
                                            </script>
                                            <div style="position:relative">
                                                <model-viewer
                                                    id="myModel"
                                                    src="{{ '/public/models/'.$product->box_models }}"
                                                    camera-controls
                                                    auto-rotate
                                                    style="width:100%; height:500px;">
                                                </model-viewer>
                                                
                                                
                                               <div id="loader-container" style="position:absolute; top:0; left:0; width:100%; height:100%; display:flex; align-items:center; justify-content:center; background:#fff; flex-direction:column; z-index:10;">
                                                    <div id="loader-text">{{__('web.loading')}}</div>
                                                    <div id="progress-bar" style="width:200px; height:8px; background:#eee; margin-top:10px; border-radius:4px;">
                                                        <div id="progress-fill" style="width:0%; height:100%; background:#007BFF; border-radius:4px;"></div>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                           
                                            
                                            <script>
                                                const modelViewer = document.querySelector('#myModel');
                                                const loaderContainer = document.getElementById('loader-container');
                                                const progressFill = document.getElementById('progress-fill');
                                                
                                                modelViewer.addEventListener('progress', (event) => {
                                                    const percent = Math.round(event.detail.totalProgress * 100);
                                                    progressFill.style.width = percent + '%';
                                                });
                                                
                                                modelViewer.addEventListener('load', () => {
                                                    loaderContainer.style.display = 'none';
                                                });
                                                modelViewer.addEventListener('error', () => {
                                                    loaderContainer.style.display = 'none';
                                                });
                                            </script>
                                        @endif
                                    </div>
                                    <!-- blog-info-wrap -->
                                </div>
                                <!-- blog-wrap -->
                            </div>
                            <div class="col-md-6 col-12">
                                <!-- blog-wrap -->
                                <div class="blog-wrap pb-3">
                                    <!-- blog-info-wrap -->
                                    <h2 class="blog-title text-info mb-3">{{__('web.description')}}</h2>
                                    <div class="blog-info-wrap b-radius-8" style="white-space: pre-wrap">{!! \App\Support\StorefrontHtml::clean($product->description) !!}</div>
                                    <!-- blog-info-wrap -->
                                </div>
                                <!-- blog-wrap -->
                            </div>
                            @foreach ($images as $image)
                            <div class="col-md-4 col-12">
                                <!-- blog-wrap -->
                                <div class="blog-wrap pb-3">
                                    <!-- blog-info-wrap -->
                                    <div class="blog-info-wrap">
                                        <!-- blog img -->
                                        <div class="blog-single-img">
                                            <a href="{{asset(env('STORAGE_PATH').'/images/shop_products/'.$image)}}" data-lightbox="gallery" data-title="{{$image}}">
                                             <img src="{{asset(env('STORAGE_PATH').'/images/shop_products/'.$image)}}" class="img-fluid b-radius-8" alt="blog-img">
                                            </a>
                                        </div>
                                    </div>
                                    <!-- blog-info-wrap -->
                                </div>
                                <!-- blog-wrap -->
                            </div>
                            @endforeach
                            
                            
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
                                                    <img src="{{asset(env('STORAGE_PATH').'/images/shop/'.$next_product['image'])}}" class="img-fluid" width="767" height="641" alt="blog-img" />
                                                </div>
                                                <div class="blog-details">
                                                    <div class="top-meta">
                                                        <ul class="top-meta-list d-flex">
                                                            <li><div class="post-date"><a href="{{route('web.shop.show', $next_product['id'])}}">{{$next_product['name']}}</a></div></li>
                                                        </ul>
                                                    </div>
                                                    <div class="blog-title">
                                                        <h3 class="margin-bottom-10 ps-2">
                                                            @if ($next_product['discount']>0)
                                                            <span class="text-danger text-decoration-line-through text-small">{{__('web.currency')}} {{$next_product['price']}}</span>
                                                            <br>
                                                            {{__('web.currency')}} {{$next_product['final_price']}}
                                                            @else
                                                            <span>{{__('web.currency')}} {{$next_product['price']}}</span>
                                                            @endif
                                                        </h3>
                                                    </div>														
                                                    <div class="post-desc mt-2">
                                                        <div class="blog-link p-2">
                                                            <a href="{{route('web.shop.show', $next_product['id'])}}" class="link font-w-500">
                                                                <i class="icon-link"></i> @lang('web.show')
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
<script>
    
</script>


@endsection