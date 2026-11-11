@extends('web.layouts.app')
@section('css')
<!--Title-->
<title>{{env('APP_NAME')}} | {{__('web.resources')}}</title>

<style>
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
                            <span class="current">{{__('web.resources')}}</span>
                        </div>
                        <h1 class="page-title mb-0">{{__('web.resources')}}</h1>                                    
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
                    <div class="offset-md-2 col-md-8">
                        <div class="title-wrap text-center">
                            <div class="section-title">
                                <h2 class="title mb-0"><span class="theme-color">{{$data['resources_title']}}</span></h2>	
                            </div>										
                        </div>
                    </div>
                    
                    <!-- Col -->
                    <div class="col-md-12">
                        <div class="row portfolio-wrap portfolio-classic">
                            <div class="filter-style-3" align="left">
                                <div class="filter-wrap">
                                    <button class="btn btn-default filter-button active" data-filter="all">All</button>
                                    @foreach ($categories as $category)
                                    <button class="btn btn-default filter-button" data-filter="{{"cat".$category->id}}">{{$category->name}}</button>
                                    @endforeach
                                </div>	
                            </div>
                            <br>										
                            @foreach ($resources as $resource)
                            <!-- .portfolio-item -->											
                            <div class="portfolio-item portfolio-overlay-wrap col-md-6 filter cat{{$resource->category_id}}">
                                <div class="card col-12">
                                    @if (pathinfo($resource->path)['extension'] == 'pdf')
                                    <img class="card-img-top mt-2" src="{{asset('web_assets/images/pdf.png')}}" style="width: 50px;" alt="Pdf image">
                                    @else
                                    <img class="card-img-top mt-2" src="{{asset('web_assets/images/jpg.png')}}" style="width: 50px;" alt="Jpg image">
                                    @endif
                                    <h3 class="text-center mb-0">{{$resource->name}}</h4>
                                    <div class="row px-3 my-2">
                                        <div class="col-6 px-2">
                                            <a href="{{asset('storages/resources/'.$resource->path)}}" target="_blank" class="btn btn-info col-12">
                                                <i class="fa fa-eye"></i> Show
                                            </a>
                                        </div>
                                        <div class="col-6 px-2">
                                            <a href="{{asset('storages/resources/'.$resource->path)}}" target="_blank" download="{{$resource->path}}" class="btn btn-primary col-12">
                                                <i class="fa fa-download"></i> Download
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div> 
                            <!-- .portfolio-overlay-wrap -->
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
                            <h3 class="get-quote text-center text-uppercase">Get A Free Quote / Need a Help ?
                                <a class="btn-link" href="{{route('web.contact')}}">														
                                    Contact Us													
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