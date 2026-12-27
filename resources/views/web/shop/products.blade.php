@extends('web.layouts.app')
@section('meta_description', '')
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
@section('css')
    <!--Title-->
    @section('title', config('app.name').' | '.__('web.shop'))
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{asset('web_assets/css/phase04-shop.css?v=02')}}" />

    <style>
        .slier-bg-ly {
            height: 500px;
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
    <script src="https://cdnjs.cloudflare.com/ajax/libs/axios/1.7.8/axios.min.js"
        integrity="sha512-v8+bPcpk4Sj7CKB11+gK/FnsbgQ15jTwZamnBf/xDmiQDcgOIYufBo6Acu1y30vrk8gg5su4x0CG3zfPaq5Fcg=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script>
        function addToCart(id) {
            console.log(id);
            axios.post("{{route('web.cart.store')}}", {
                "_token": "{{ csrf_token() }}",
                "product_id": id
            }, {
                headers: {
                    'X-CSRF-TOKEN': "{{ csrf_token() }}",
                    'Accept': 'application/json'
                }
            }).then(function ({ data }) {
                if (data.status == true) {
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
                if (error.response && error.response.status == 401) {
                    window.location.href = "{{route('web.login.show')}}";
                }
            })
        }
    </script>
@endsection
@section('content')
    <!-- page-header -->

    <rs-module-wrap id="rev_slider_2_1_wrapper" data-alias="home-3" data-source="gallery" style="visibility:hidden;background:transparent;padding:0;margin:0px auto;margin-top:0;margin-bottom:0;">
            <rs-module id="rev_slider_2_1" style="" data-version="6.6.7">
                <rs-slides style="overflow: hidden; position: absolute;">
                    
                    @foreach($slides as $key => $slide)
                    <rs-slide style="position: absolute;" data-key="rs-{{$key + 1}}" data-title="Slide" 
                    data-thumb="rs-plugin/assets/slidermask-100x50.jpg" data-duration="8970" data-anim="ms:600;r:0;" data-in="o:0;" data-out="a:false;">
                        <img src="{{'https://styroq.com/storages/'.$slide}}" alt="" class="rev-slidebg tp-rs-img rs-lazyload" data-lazyload="{{'https://styroq.com/storages/'.$slide}}" data-no-retina>
                    </rs-slide>
                    @endforeach
                   
                  
                </rs-slides>
            </rs-module>
        </rs-module-wrap>
    
   <!-- <div class="page-title-wrap typo-white slier-bg-ly">
        <div class="page-title-wrap-inner section-bg-img" style="height: 100%;"
            data-bg="{{asset('web_assets/images/bg/page-title-bg.jpg')}}">
            <span class="black-overlay"></span>
            <div class="container" style="position: relative;top: 40%;">
                <div class="row text-center">
                    <div class="col-md-12">
                        <div class="page-title-inner">
                            <div id="breadcrumb" class="breadcrumb mb-1 mb-lg-2">
                                <a href="{{route('web.home')}}" class="theme-color">{{__('web.home')}}</a>
                                <span class="current">{{__('web.shop')}}</span>
                            </div>
                            <h1 class="page-title mb-0">{{$data['shop_title']}}</h1>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>-->
    <!-- page-header -->
    <!-- Page Content -->
    <div class="content-wrapper pad-none shop-page sq-shop-page">
        <div class="content-inner">
            <!-- Shop Section -->
            <section id="shop-section" class="shop-section pad-bottom-65">
                <div class="container shop" dir="{{__('web.dir')}}">
                    <form action="{{route('web.shop')}}" method="GET" class="row g-3 align-items-end filter-box sq-shop-filter-box"
                        dir="{{__('web.dir')}}">
                        <div class="col-12 col-md-4">
                            <label for="srtSelect" class="sq-shop-label">{{__('web.product_name')}} :</label>
                            <input type="text" id="srtSelect" name="s" value="{{request('s')}}" placeholder="{{__('web.search')}}"
                                class="form-control sq-shop-input">
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="catSelect" class="sq-shop-label">{{__('web.category')}} :</label>
                            <select id="catSelect" name="cat" class="form-control sq-shop-select" aria-label="{{__('web.category')}}">
                                <option value="" {{request('cat') ? '' : 'selected'}}>{{__('web.all_categories')}}</option>
                                @foreach ($shop_categories as $category)
                                    <option value="{{$category->id}}" {{request('cat') == $category->id ? 'selected' : ''}}>
                                        {{$category->name}}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <input type="submit" value="{{__('web.filter')}}" class="btn btn-default sq-shop-btn-filter">
                        </div>
                        <div class="col-6 col-md-2">
                            <input type="button" onclick="window.location.href='{{route('web.shop')}}'"
                                value="{{__('web.clear')}}"
                                class="btn btn-warning sq-shop-btn-clear">
                        </div>
                        <div class="col-12">
                            <div class="results sq-shop-results">{{__('web.showing_results', ['from' => $products->firstItem() ?? 0, 'to' => $products->lastItem() ?? 0, 'total' => $products->total()])}}</div>
                        </div>
                    </form>
                    <div class="row g-4 sq-shop-grid" dir="{{__('web.dir')}}">
                        <div class="col-12">
                            <h1 style="display:none;">Products</h1>
                        </div>
                        @forelse ($products as $product)
                            <div class="col-12 col-sm-6 col-md-4 col-lg-3 d-flex">
                                <div class="product-item sq-product-card">
                                    <div class="product-img sq-product-media">
                                        @if ($product->discount > 0)
                                            <span class="offer bg-danger sq-offer-badge">{{__('web.offer')}}</span>
                                        @endif
                                        <a href="{{route('web.shop.show', $product->id)}}" class="sq-product-media-link">
                                            <img src="{{asset(env('STORAGE_PATH') . '/images/shop/' . $product->image)}}" alt="{{$product->name}}" />
                                        </a>
                                    </div>
                                    <div class="product-details sq-product-body">
                                        <a href="{{route('web.shop.show', $product->id)}}" class="sq-product-title-link">
                                            <h2 class="sq-product-title">{{$product->name}}</h2>
                                        </a>
                                        <h3 class="sq-product-price">
                                            @if ($product->discount > 0)
                                                <span class="text-danger text-decoration-line-through sq-price-original">{{__('web.currency')}} {{$product->price}}</span>
                                                <span class="sq-price-current">{{__('web.currency')}} {{$product->final_price}}</span>
                                            @else
                                                <span class="sq-price-current">{{__('web.currency')}} {{$product->price}}</span>
                                            @endif
                                        </h3>
                                        <div class="add-to-cart sq-product-actions">
                                            <a href="javascript:void(0);" onclick="addToCart({{$product->id}})"
                                                class="btn btn-default styroq-add-to-cart-btn">
                                                <svg class="styroq-cart-svg" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                                    <circle cx="9" cy="21" r="1"></circle>
                                                    <circle cx="20" cy="21" r="1"></circle>
                                                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                                                </svg>
                                                <span>{{__('web.add_to_cart')}}</span>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12">
                                <div class="sq-shop-empty">
                                    <div class="sq-shop-empty-icon" aria-hidden="true">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                                            <circle cx="11" cy="11" r="8"></circle>
                                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                        </svg>
                                    </div>
                                    <p class="sq-shop-empty-text">{{__('web.showing_results', ['from' => 0, 'to' => 0, 'total' => 0])}}</p>
                                    <input type="button" onclick="window.location.href='{{route('web.shop')}}'"
                                        value="{{__('web.clear')}}"
                                        class="btn btn-warning sq-shop-btn-clear">
                                </div>
                            </div>
                        @endforelse
                    </div>
                    <x-pagination :paginator="$products" />

                </div>
            </section>
            <!-- Shop Section End -->
            <!-- Get a Quote Section -->
            <section id="get-quote-section"
                class="get-quote-section bg-theme pad-none pad-tb-md-none relative o-visible index-1">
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