@extends('web.layouts.app')
@section('css')
<!--Title-->
@section('title', config('app.name').' | '.__('web.home_page'))
{{--<title>{{env('APP_NAME')}} | Home Page</title>--}}
@if(__('web.dir') == 'rtl')
<style>
    .ar-x-large{
        font-size: x-large;
    }
</style>
@endif
<style>
    .client img{
        filter: grayscale(0);
    }
    .owl-carousel .owl-item img{
        width: 65%;
    }
    .rs-layer p{
        text-align: center!important;
    }
</style>
@endsection
@section('content')
<div class="content-wrapper pad-none" style="background:#28292d !important;">
    <div class="content-inner">
        <!-- START home 3 REVOLUTION SLIDER 6.6.7 -->
        <p class="rs-p-wp-fix"></p>
        {{-- <rs-module-wrap id="rev_slider_2_1_wrapper" data-alias="home-3" data-source="gallery" style="visibility:hidden;background:transparent;padding:0;margin:0px auto;margin-top:0;margin-bottom:0;">
            <rs-module id="rev_slider_2_1" style="" data-version="6.6.7">
                <rs-slides style="overflow: hidden; position: absolute;">
                    @for ($i = 1; $i <= 3; $i++)
                    <rs-slide style="position: absolute;" data-key="rs-6" data-title="Slide" data-thumb="{{asset('storages/images/site/'.$data['header_image'])}}')}}" data-duration="8970" data-anim="ms:600;r:0;" data-in="o:0;" data-out="a:false;">
                        <img src="{{asset('web_assets/{{asset('storages/images/site/'.$data['header_image'])}}')}}" title="{{$data['home_title_'.$i]}}}" alt="" class="rev-slidebg tp-rs-img rs-lazyload" data-lazyload="{{asset('storages/images/site/'.$data['header_image'])}}" data-no-retina>
                        <rs-bgvideo data-video="w:100%;h:100%;nse:false;l:true;ptimer:true;vfc:true;" data-videowebm="http://themes.styroq.com/metal/wp-content/uploads/2016/01/fire_works.webm"></rs-bgvideo>
                        <h1 id="{{'slider-2-slide-6-layer-'.$i}}" class="rs-layer" data-type="text" data-rsp_ch="on" data-xy="x:c;y:m;yo:-4px,-3px,18px,14px;" data-text="w:normal;s:45,37,28,17;l:45,37,28,17;fw:700;" data-frame_999="o:0;st:w;" style="z-index:6;font-family:'Oswald';">
                            <div>{!! \App\Support\StorefrontHtml::clean($data['home_title_'.$i]) !!}</div>
                        </h1>
                    </rs-slide>
                    @endfor 
                    <rs-slide style="position: absolute;" data-key="rs-6" data-title="Slide" data-thumb="{{asset('storages/images/site/'.$data['header_image'])}}" data-duration="8970" data-anim="ms:600;r:0;" data-in="o:0;" data-out="a:false;">
                        <img src="{{asset('web_assets/{{asset('storages/images/site/'.$data['header_image'])}}')}}" title="{{$data['home_title_1']}}}" alt="" class="rev-slidebg tp-rs-img rs-lazyload" data-lazyload="{{asset('storages/images/site/'.$data['header_image'])}}" data-no-retina>
                        <rs-bgvideo data-video="w:100%;h:100%;nse:false;l:true;ptimer:true;vfc:true;" data-videowebm="http://themes.styroq.com/metal/wp-content/uploads/2016/01/fire_works.webm"></rs-bgvideo>
                        <h1 id="slider-2-slide-6-layer-7" class="rs-layer" data-type="text" data-rsp_ch="on" data-xy="x:c;y:m;yo:-4px,-3px,18px,14px;" data-text="w:normal;s:45,37,28,17;l:45,37,28,17;fw:700;" data-frame_999="o:0;st:w;" style="z-index:6;font-family:'Oswald';">
                            <div>{!! \App\Support\StorefrontHtml::clean($data['home_title_1']) !!}</div>
                        </h1>
                    </rs-slide>
                    <rs-slide style="position: absolute;" data-key="rs-57" data-title="Slide" data-thumb="{{asset('storages/images/site/'.$data['header_image'])}}" data-duration="8970" data-anim="ms:600;" data-in="o:0;" data-out="a:false;">
                        <img src="{{asset('web_assets/{{asset('storages/images/site/'.$data['header_image'])}}')}}" title="{{$data['home_title_2']}}}" alt="" class="rev-slidebg tp-rs-img rs-lazyload" data-lazyload="{{asset('storages/images/site/'.$data['header_image'])}}" data-no-retina>
                        <rs-bgvideo 
                        data-video="w:100%;h:100%;nse:false;l:true;ptimer:true;vfc:true;"
                        data-videowebm="http://themes.styroq.com/metal/wp-content/uploads/2016/01/fire_works.webm"
                        ></rs-bgvideo>
                        <h1 id="slider-2-slide-6-layer-6" class="rs-layer" data-type="text" data-rsp_ch="on" data-xy="x:c;y:m;yo:-4px,-3px,18px,14px;" data-text="w:normal;s:45,37,28,17;l:45,37,28,17;fw:700;" data-frame_999="o:0;st:w;" style="z-index:6;font-family:'Oswald';">
                            <div>{!! \App\Support\StorefrontHtml::clean($data['home_title_2']) !!}</div>
                        </h1>
                    </rs-slide>
                    <rs-slide style="position: absolute;" data-key="rs-57" data-title="Slide" data-thumb="{{asset('storages/images/site/'.$data['header_image'])}}" data-duration="8970" data-anim="ms:600;" data-in="o:0;" data-out="a:false;">
                        <img src="{{asset('web_assets/{{asset('storages/images/site/'.$data['header_image'])}}')}}" title="{{$data['home_title_3']}}}" alt="" class="rev-slidebg tp-rs-img rs-lazyload" data-lazyload="{{asset('storages/images/site/'.$data['header_image'])}}" data-no-retina>
                        <rs-bgvideo 
                        data-video="w:100%;h:100%;nse:false;l:true;ptimer:true;vfc:true;"
                        data-videowebm="http://themes.styroq.com/metal/wp-content/uploads/2016/01/fire_works.webm"
                        ></rs-bgvideo>
                        <h1 id="slider-2-slide-6-layer-5" class="rs-layer" data-type="text" data-rsp_ch="on" data-xy="x:c;y:m;yo:-4px,-3px,18px,14px;" data-text="w:normal;s:45,37,28,17;l:45,37,28,17;fw:700;" data-frame_999="o:0;st:w;" style="z-index:6;font-family:'Oswald';">
                            <div>{!! \App\Support\StorefrontHtml::clean($data['home_title_3']) !!}</div>
                        </h1>
                    </rs-slide>
                </rs-slides>
            </rs-module>
            
            <script>
                if(typeof revslider_showDoubleJqueryError === "undefined") {function revslider_showDoubleJqueryError(sliderID) {console.log("You have some jquery.js library include that comes after the Slider Revolution files js inclusion.");console.log("To fix this, you can:");console.log("1. Set 'Module General Options' -> 'Advanced' -> 'jQuery & OutPut Filters' -> 'Put JS to Body' to on");console.log("2. Find the double jQuery.js inclusion and remove it");return "Double Included jQuery Library";}}
            </script>
        </rs-module-wrap>--}}
        
        <rs-module-wrap id="rev_slider_2_1_wrapper" data-alias="home-3" data-source="gallery" style="visibility:hidden;background:transparent;padding:0;margin:0px auto;margin-top:0;margin-bottom:0;">
            <rs-module id="rev_slider_2_1" style="" data-version="6.6.7">
                <rs-slides style="overflow: hidden; position: absolute;">
                    <rs-slide style="position: absolute;" data-key="rs-6" data-title="Slide" data-thumb="rs-plugin/assets/slidermask-100x50.jpg" data-duration="8970" data-anim="ms:600;r:0;" data-in="o:0;" data-out="a:false;">
                        <img src="{{asset('storages/images/site/'.$data['header_image'])}}" alt="" class="rev-slidebg tp-rs-img rs-lazyload" data-lazyload="{{asset('storages/images/site/'.$data['header_image'])}}" data-no-retina>
                    </rs-slide>
                    <rs-slide style="position: absolute;" data-key="rs-7" data-title="Slide" data-thumb="rs-plugin/assets/slidermask-100x50.jpg" data-duration="8970" data-anim="ms:600;" data-in="o:0;" data-out="a:false;">
                        <img src="{{asset('storages/images/site/'.$data['header_image2'])}}" alt="" class="rev-slidebg tp-rs-img rs-lazyload" data-lazyload="{{asset('storages/images/site/'.$data['header_image2'])}}" data-no-retina>
                    </rs-slide>
                    @if ($data['header_image3'])
                    <rs-slide style="position: absolute;" data-key="rs-8" data-title="Slide" data-thumb="rs-plugin/assets/slidermask-100x50.jpg" data-duration="8970" data-anim="ms:600;" data-in="o:0;" data-out="a:false;">
                        <img src="{{asset('storages/images/site/'.$data['header_image3'])}}" alt="" class="rev-slidebg tp-rs-img rs-lazyload" data-lazyload="{{asset('storages/images/site/'.$data['header_image3'])}}" data-no-retina>
                    </rs-slide>
                    @endif
                    @if ($data['header_image4'])
                    <rs-slide style="position: absolute;" data-key="rs-9" data-title="Slide" data-thumb="rs-plugin/assets/slidermask-100x50.jpg" data-duration="8970" data-anim="ms:600;" data-in="o:0;" data-out="a:false;">
                        <img src="{{asset('storages/images/site/'.$data['header_image4'])}}" alt="" class="rev-slidebg tp-rs-img rs-lazyload" data-lazyload="{{asset('storages/images/site/'.$data['header_image4'])}}" data-no-retina>
                    </rs-slide>
                    @endif
                </rs-slides>
            </rs-module>
        </rs-module-wrap>
        
        
        <!-- END REVOLUTION SLIDER -->
        <!-- Services Section -->
        <section id="services-section" class="services-section top-up pad-bottom-md-none pad-top-none index-1 relative">
            <div class="container">
                <!-- Row -->
                <div class="row">								
                    <!-- Col -->
                    <div class="col-md-12">
                        <!--Service Main Slider-->
                        <div class="owl-carousel service-main-wrapper" data-loop="1" data-nav="0" data-dots="0" data-autoplay="1" data-autoplaypause="0" data-autoplaytime="2500" data-smartspeed="1000" data-margin="30" data-items="3" data-items-tab="2" data-items-mob="1">
                            @foreach ($categories as $category)
                            <!--Item-->
                            <div class="item">
                                <!-- Service Box -->
                                <div class="service-box-wrap service-box-style-2">
                                    <div class="service-box-inner">
                                        <div class="service-thumb">
                                            <img class="img-fluid squared w-100" src="{{asset('storages/images/categories/'.$category->image)}}" title="{{$category->name}}" alt="Agricultural Processing">
                                        </div>											
                                        <!-- Service Content -->
                                        <div class="service-main-content">												
                                            <div class="mb-0 service-title"><a href="{{route('web.category', $category->slug)}}" class="">{{$category->name}}</a></div>
                                            <div class="service-link">
                                                <a href="{{route('web.category', $category->slug)}}" class="link"><i class="ti-arrow-top-right"></i></a>
                                            </div>
                                        </div>
                                        <div class="service-overlay-content">
                                            <div class="service-meta">
                                                <div class="mb-2 service-title"><a href="{{route('web.category', $category->slug)}}" class="">{{$category->name}}</a></div>
                                                <div class="service-link">
                                                    <a href="{{route('web.category', $category->slug)}}" class="link"><i class="ti-arrow-top-right"></i></a>
                                                </div>
                                            </div>	
                                            <div class="service-desc">
                                                <p class="mb-0">{{$category->description}}</p>
                                            </div>												
                                        </div>
                                    </div>
                                </div>
                                <!-- Service Box -->
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                <!-- Row -->
            </div>
            <!-- Container -->
        </section>
        <!-- Services Section End -->						
        <!-- About Section -->
        <!-- class="section-about pad-top-none pad-bottom-none pb-lg-0 semi-dark" -->
        <section id="section-about" class="section-about pad-top-none semi-dark">
            <div class="container">
                <!-- Row -->
                <div class="row d-flex align-items-center" dir="{{__('web.dir')}}" >
                    <!-- Col -->
                    <div class="col-lg-6">
                        <!-- about wrap -->
                        <div class="about-wrap relative">
                            <div class="about-wrap-inner">
                                <!-- about details -->
                                <div class="about-wrap-details">
                                    <!-- about button -->
                                    <div class="text-center">
                                        <div class="about-img mb-4 mb-md-0">
                                            {{-- web_assets/images/about-us/builder-women.png --}}
                                            <img src="{{asset('storages/images/site/'.$data['about_us_image'])}}" title="about" width="430" height="580" class="" alt="about-img">
                                        </div>
                                        <!-- .col -->
                                    </div>
                                </div>
                                <!-- about details End-->
                            </div>
                        </div>
                        <!-- about wrap end -->
                    </div>
                    <!-- .col -->
                    <!-- Col -->
                    <div class="col-lg-6 ps-lg-0">
                        <div class="title-wrap margin-bottom-30">
                            <div class="section-title">
                                <span class="sub-title theme-color text-uppercase ar-x-large">@lang('web.about_us')</span>
                                <h1 class="section-title margin-top-5 margin-bottom-35 pb-3">{{$data['about_us_title']}}</h1>
                                <span class="border-bottom"></span>
                            </div>
                            <div class="ql-snow ql-editor">
                                {!! \App\Support\StorefrontHtml::clean($data['about_us_description']) !!}
                            </div>
                        </div>
                        
                    </div>
                    <!-- Col -->
                </div>
                <!-- Row -->
            </div>
            <!-- Container -->
        </section>
        <!-- About Section End -->
        
        
        <!-- Blog Section -->
        <section class="blog-section pad-top-80 pad-bottom-80 full-dark">
            <div class="container">
                <!-- Blog Wrap -->
                <div class="row">
                    <div class="offset-md-3 col-md-6">
                        <div class="title-wrap text-center">
                            <div class="section-title">								            
                                <h2 class="section-title margin-top-5 mb-0">
                                    @lang('web.latest') 
                                   <span class="theme-color">@lang('web.updates')</span>
                                </h2>
                            </div>
                           <!-- $data['video_title'] --> 
                            <p>@lang('web.video_title')</p>
                        </div>
                    </div>
                    <div class="col-md-12">                                    
                        <div class="row">
                            <!--Blog Main Slider-->
                            <div class="owl-carousel blog-main-wrapper blog-style-1" data-loop="0" data-nav="0" data-dots="1" data-autoplay="0" data-autoplaypause="1" data-autoplaytime="5000" data-smartspeed="1000" data-margin="30" data-items="3" data-items-tab="2" data-items-mob="1">
                                <!--Item-->
                                <div class="item">
                                    <!--Blog Inner-->
                                    <div class="blog-inner">
                                        <iframe src="https://www.youtube.com/embed/{{$data['video1_link']}}" frameborder="0" class="w-100" height="400px"></iframe>
                                    </div>
                                    <!--Blog Inner Ends-->
                                </div>
                                <!--Item Ends-->
                                <!--Item-->
                                <div class="item">
                                    <!--Blog Inner-->
                                    <div class="blog-inner">
                                        <iframe src="https://www.youtube.com/embed/{{$data['video2_link']}}" frameborder="0" class="w-100" height="400px"></iframe>
                                    </div>
                                    <!--Blog Inner Ends-->
                                </div>
                                <!--Item Ends-->
                                <!--Item-->
                                <div class="item">
                                    <!--Blog Inner-->
                                    <div class="blog-inner">
                                        <iframe src="https://www.youtube.com/embed/{{$data['video3_link']}}" frameborder="0" class="w-100" height="400px"></iframe>
                                    </div>
                                    <!--Blog Inner Ends-->
                                </div>
                                <!--Item Ends-->
                                <!--Item-->
                                <div class="item">
                                    <!--Blog Inner-->
                                    <div class="blog-inner">
                                        <iframe src="https://www.youtube.com/embed/{{$data['video4_link']}}" frameborder="0" class="w-100" height="400px"></iframe>
                                    </div>
                                    <!--Blog Inner Ends-->
                                </div>
                                <!--Item Ends-->
                                
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Blog Wrap -->
            </div>
        </section>
        <!-- Blog Section End -->
        {{-- 
        <!-- Circle Progress Section Start -->
        <section class="circle-progress-section pad-bottom-90 div-bg-img semi-dark" data-bg="images/bg/bg-1.jpg')}}">
            <div class="container">        
                <div class="offset-md-2 col-md-8">
                    <div class="title-wrap text-center">
                        <div class="section-title">
                            <span class="sub-title theme-color text-uppercase ar-x-large">@lang('web.our_team')</span>
                            <h2 class="section-title margin-bottom-60 pb-3">@lang('web.our_numbers')</h2>
                            <span class="border-bottom center"></span>											
                        </div>
                    </div>
                </div>                    
                <div class="circle-progress-wrap circle-progress-style1 typo-white">
                    <div class="row text-center">
                        <div class="col-sm-6 col-md-3">
                            <div class="circle-progress-item mb-5 mb-md-0">                                            
                                <div class="circle-progress-circle mb-3" data-value="92" data-size="160" data-thickness="10" data-duration="2000" data-empty="#eaeaea" data-scolor="#00acee" data-ecolor="#00acee">
                                    <span class="progress-value">92%</span>
                                </div>
                                <div class="circle-progress-title">
                                    <h4>@lang('web.project_delivered')</h4>
                                </div>
                            </div>
                        </div>
                        <!-- .col -->
                        <div class="col-sm-6 col-md-3">
                            <div class="circle-progress-item mb-5 mb-md-0">                                            
                                <div class="circle-progress-circle mb-3" data-value="83" data-size="160" data-thickness="10" data-duration="2000" data-empty="#eaeaea" data-scolor="#00acee" data-ecolor="#00acee">
                                    <span class="progress-value">83%</span>
                                </div>
                                <div class="circle-progress-title">
                                    <h4>@lang('web.happy_clients')</h4>
                                </div>
                            </div>
                        </div>
                        <!-- .col -->
                        <div class="col-sm-6 col-md-3">
                            <div class="circle-progress-item mb-5 mb-md-0">                                            
                                <div class="circle-progress-circle mb-3" data-value="67" data-size="160" data-thickness="10" data-duration="2000" data-empty="#eaeaea" data-scolor="#00acee" data-ecolor="#00acee">
                                    <span class="progress-value">67%</span>
                                </div>
                                <div class="circle-progress-title">
                                    <h4>@lang('web.winning_awards')</h4>
                                </div>
                            </div>
                        </div>
                        <!-- .col -->
                        <div class="col-sm-6 col-md-3">
                            <div class="circle-progress-item mb-md-0">                                            
                                <div class="circle-progress-circle mb-3" data-value="36" data-size="160" data-thickness="10" data-duration="2000" data-empty="#eaeaea" data-scolor="#00acee" data-ecolor="#00acee">
                                    <span class="progress-value">36%</span>
                                </div>
                                <div class="circle-progress-title">
                                    <h4>@lang('web.countries_covered')</h4>
                                </div>
                            </div>
                        </div>
                        <!-- .col -->
                        
                    </div>
                    <!-- .row -->
                </div>
                <!-- .circle progress end -->
            </div>
        </section>
        <!-- Circle Progress Section End -->
        --}}
        
        {{-- <!-- Testimonial Section -->
        <section id="section-client" class="section-client section-bg-img pad-tb-md-none pad-none o-visible bg-theme">
            <div class="container">
                <!-- Client Wrap -->
                <div class="row pad-20 b-radius-10 index-1 relative">
                    <div class="col-md-12 text-center">
                        <div class="owl-carousel-wrap">
                            <!--Client Main Slider-->
                            <div class="owl-carousel image-carousel-wrap" data-loop="1" data-nav="0" data-dots="0" data-autoplay="1" data-autoplaypause="1" data-autoplaytime="5000" data-smartspeed="250" data-margin="30" data-items="5" data-items-tab="3" data-items-mob="2">
                                
                                @foreach ($data['logos'] as $logo)
                                <!--Item-->
                                <div class="item">
                                    <!--Image Inner-->
                                    <div class="client">
                                        <img src="{{asset('storages/'.$logo)}}" class="img-fluid mb-0" width="120" alt="client-img" />
                                    </div>
                                    <!--Image Inner Ends-->
                                </div>
                                <!--Item End-->
                                @endforeach
                                
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Client Wrap -->
            </div>
            <!-- Container -->
        </section>
        <!-- Testimonial Section End -->	 --}}
        
        <!-- Get a Quote Section -->
        <section id="get-quote-section" class="get-quote-section bg-theme pad-none pad-top-md-none pad-bottom-md-none relative o-visible index-1">
            <div class="container">
                <div class="pe-2 pe-lg-0 ps-lg-0 ps-2">
                    <!-- Row -->						
                    <div class="row pad-20 b-radius-10 index-1 relative">
                        <div class="col-md-12 text-center">
                            <div class="owl-carousel-wrap">
                                <!--Client Main Slider-->
                                <div class="owl-carousel image-carousel-wrap" data-loop="1" data-nav="0" data-dots="0" data-autoplay="1" data-autoplaypause="1" data-autoplaytime="5000" data-smartspeed="250" data-margin="30" data-items="5" data-items-tab="3" data-items-mob="2">
                                    
                                    @foreach ($data['logos'] as $logo)
                                    <!--Item-->
                                    <div class="item">
                                        <!--Image Inner-->
                                        <div class="client">
                                            <img src="{{asset('storages/'.$logo)}}" title="partner_{{ $loop->iteration }}" class="img-fluid mb-0" width="120" alt="client-img" />
                                        </div>
                                        <!--Image Inner Ends-->
                                    </div>
                                    <!--Item End-->
                                    @endforeach
                                    
                                </div>
                            </div>
                        </div>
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
