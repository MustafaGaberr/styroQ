@extends('web.layouts.app')
@section('css')
<!--Title-->
<title>{{env('APP_NAME')}} | {{__('web.shop')}}</title>
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.min.css" rel="stylesheet">

<style>
    .filter-box{
        border: #c6c9cc 1px solid;
        border-radius: 4px;
    }
    .product-img img{
        border-radius: 8%;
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
        }).then(function ({data}) {
            if(data.status == true){
                Swal.fire({
                    icon: 'success',
                    title: "{{__('web.done')}}",
                    text: data.message,
                })
            }
        }).catch(function (error) {
            if (error.response.status==401) {
                window.location.href = "{{route('web.login.show')}}";
            }
        })
    }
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
                            <a href="index.html" class="theme-color">{{__('web.home')}}</a>
                            <span class="current">{{__('web.shop')}}</span>
                        </div>
                        <h1 class="page-title mb-0">{{__('web.shop')}}</h1>                                    
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- page-header -->
<!-- Page Content -->
<div class="content-wrapper pad-none shop-page">
    <div class="content-inner">					
        <!-- Shop Section -->
        <section id="shop-section" class="shop-section pad-bottom-65">
            <div class="container shop">
                <form action="{{route('web.shop')}}" method="GET" class="row mb-4 py-3 filter-box" dir="{{__('web.dir')}}">
                    <div class="col-md-3">
                        <label for="srtSelect" class="text-body">{{__('web.product_name')}} :</label> <br>
                        <input type="text" name="s" value="{{request('s')}}" blaceholder="{{__('web.search')}}" class="form-control p-2 w-100">
                        
                    </div>
                    <div class="col-md-3">
                        <label for="catSelect" class="text-body">{{__('web.category')}} :</label> <br>
                        <select id="catSelect" name="cat" class="form-control" blaceholder="Select Category">
                            <option value="" selected="selected">{{__('web.all_categories')}}</option>
                            @foreach ($shop_categories as $category)
                            <option value="{{$category->id}}" {{request('cat') == $category->id ? 'selected' : ''}}>{{$category->name}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <br>
                        
                        <input type="submit" value="{{__('web.filter')}}" class="btn btn-default mt-1 p-2 w-100">
                    </div>
                    <div class="col-md-3">
                        <br>
                        
                        <input type="button" onclick="window.location.href='{{route('web.shop')}}'" value="{{__('web.clear')}}" style="background-color: #ffc107" class="btn btn-warning mt-1 p-2 w-100">
                    </div>
                    <div class="col-md-12">
                        <div class="results text-center text-body">Showing {{$products->firstItem()}}–{{$products->lastItem()}} of {{$products->total()}} Results</div>
                    </div>
                </form>
                <div class="row">
                    @foreach ($products as $product)
                    <div class="col-md-3 col-sm-6">
                        <div class="product-item margin-bottom-35">
                            <div class="product-img">
                                <a href="javascript:void(0);">
                                    <img src="{{asset('storage/images/shop/'.$product->image)}}" class="p-3 pb-0" />
                                </a>
                                <div class="add-to-cart pb-3 pt-3 text-center">
                                    <a href="javascript:void(0);" onclick="addToCart({{$product->id}})" class="btn btn-default">
                                        Add to Cart
                                    </a>
                                </div>
                            </div>
                            <div class="product-details mt-3 text-center text-center">
                                <a href="shop-single.html"><h4 class="mb-0 font-w-600">{{$product->name}}</h4></a>
                                <h5 class="font-w-600 theme-color mb-0">KWD {{$product->price}}</h5>
                            </div>										
                        </div>
                    </div>
                    @endforeach
                </div>
                <x-pagination :paginator="$products" />
                
            </div>
        </section>
        <!-- Shop Section End -->
        <!-- Get a Quote Section -->
        <section id="get-quote-section" class="get-quote-section bg-theme pad-none pad-tb-md-none relative o-visible index-1">
            <div class="container">
                <div class="pad-top-35 pad-bottom-30 pe-2 pe-lg-0 ps-lg-0 ps-2">
                    <!-- Row -->						
                    <div class="row">
                        <!-- Col -->
                        <div class="col-md-12">
                            <h3 class="get-quote text-center text-uppercase">Get A Free Quote / Need a Help ?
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