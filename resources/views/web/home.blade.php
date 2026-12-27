@extends('web.layouts.app')

@section('title', config('app.name').' | '.__('web.home_page'))

@section('css')
<link rel="stylesheet" href="{{ asset('web_assets/css/phase08-homepage-inner-pages.css?v=04') }}" />
@if(__('web.dir') == 'rtl')
<style>
    .ar-x-large{
        font-size: x-large;
    }
</style>
@endif
<style>
    .rs-layer p{
        text-align: center!important;
    }
</style>
@endsection

@section('content')
<div class="content-wrapper pad-none sq-home-page">
    <div class="content-inner">
        <!-- START home 3 REVOLUTION SLIDER 6.6.7 -->
        <p class="rs-p-wp-fix"></p>
        <rs-module-wrap id="rev_slider_2_1_wrapper" data-alias="home-3" data-source="gallery" style="visibility:hidden;background:transparent;padding:0;margin:0px auto;margin-top:0;margin-bottom:0;">
            <rs-module id="rev_slider_2_1" style="" data-version="6.6.7">
                <rs-slides style="overflow: hidden; position: absolute;">
                    <rs-slide style="position: absolute;" data-key="rs-6" data-title="Slide" data-thumb="rs-plugin/assets/slidermask-100x50.jpg" data-duration="8970" data-anim="ms:600;r:0;" data-in="o:0;" data-out="a:false;">
                        <img src="{{asset('storages/images/site/'.$data['header_image'])}}" alt="{{ $data['home_title_1'] ?? config('app.name') }}" class="rev-slidebg tp-rs-img rs-lazyload" data-lazyload="{{asset('storages/images/site/'.$data['header_image'])}}" data-no-retina>
                    </rs-slide>
                    <rs-slide style="position: absolute;" data-key="rs-7" data-title="Slide" data-thumb="rs-plugin/assets/slidermask-100x50.jpg" data-duration="8970" data-anim="ms:600;" data-in="o:0;" data-out="a:false;">
                        <img src="{{asset('storages/images/site/'.$data['header_image2'])}}" alt="{{ $data['home_title_2'] ?? config('app.name') }}" class="rev-slidebg tp-rs-img rs-lazyload" data-lazyload="{{asset('storages/images/site/'.$data['header_image2'])}}" data-no-retina>
                    </rs-slide>
                    @if ($data['header_image3'])
                    <rs-slide style="position: absolute;" data-key="rs-8" data-title="Slide" data-thumb="rs-plugin/assets/slidermask-100x50.jpg" data-duration="8970" data-anim="ms:600;" data-in="o:0;" data-out="a:false;">
                        <img src="{{asset('storages/images/site/'.$data['header_image3'])}}" alt="{{ $data['home_title_3'] ?? config('app.name') }}" class="rev-slidebg tp-rs-img rs-lazyload" data-lazyload="{{asset('storages/images/site/'.$data['header_image3'])}}" data-no-retina>
                    </rs-slide>
                    @endif
                    @if ($data['header_image4'])
                    <rs-slide style="position: absolute;" data-key="rs-9" data-title="Slide" data-thumb="rs-plugin/assets/slidermask-100x50.jpg" data-duration="8970" data-anim="ms:600;" data-in="o:0;" data-out="a:false;">
                        <img src="{{asset('storages/images/site/'.$data['header_image4'])}}" alt="{{ config('app.name') }}" class="rev-slidebg tp-rs-img rs-lazyload" data-lazyload="{{asset('storages/images/site/'.$data['header_image4'])}}" data-no-retina>
                    </rs-slide>
                    @endif
                </rs-slides>
            </rs-module>
        </rs-module-wrap>
        <!-- END REVOLUTION SLIDER -->

        <!-- Services / Industrial Categories Section -->
        <section id="services-section" class="services-section top-up pad-bottom-md-none pad-top-none index-1 relative">
            <div class="container">
                <div class="row">
                    <div class="col-md-12">
                        <div class="owl-carousel service-main-wrapper" data-loop="1" data-nav="0" data-dots="0" data-autoplay="1" data-autoplaypause="0" data-autoplaytime="2500" data-smartspeed="1000" data-margin="30" data-items="3" data-items-tab="2" data-items-mob="1">
                            @foreach ($categories as $category)
                            <div class="item">
                                <div class="service-box-wrap service-box-style-2">
                                    <div class="service-box-inner">
                                        <div class="service-thumb">
                                            <img class="img-fluid squared w-100" src="{{asset('storages/images/categories/'.$category->image)}}" title="{{$category->name}}" alt="{{$category->name}}">
                                        </div>
                                        <div class="service-main-content">
                                            <div class="mb-0 service-title"><a href="{{route('web.category', $category->slug)}}">{{$category->name}}</a></div>
                                            <div class="service-link">
                                                <a href="{{route('web.category', $category->slug)}}" class="link" aria-label="{{$category->name}}"><i class="ti-arrow-top-right" aria-hidden="true"></i></a>
                                            </div>
                                        </div>
                                        <div class="service-overlay-content">
                                            <div class="service-meta">
                                                <div class="mb-2 service-title"><a href="{{route('web.category', $category->slug)}}">{{$category->name}}</a></div>
                                                <div class="service-link">
                                                    <a href="{{route('web.category', $category->slug)}}" class="link" aria-label="{{$category->name}}"><i class="ti-arrow-top-right" aria-hidden="true"></i></a>
                                                </div>
                                            </div>
                                            <div class="service-desc">
                                                <p class="mb-0">{{$category->description}}</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!-- Services Section End -->

        <!-- About Section -->
        <section id="section-about" class="section-about semi-dark">
            <div class="container">
                <div class="row d-flex align-items-center g-4 g-lg-5" dir="{{__('web.dir')}}">
                    <div class="col-lg-6">
                        <div class="about-wrap relative">
                            <div class="about-wrap-inner">
                                <div class="about-wrap-details">
                                    <div class="text-center">
                                        <div class="about-img sq-about-media">
                                            <img src="{{asset('storages/images/site/'.$data['about_us_image'])}}" title="{{$data['about_us_title']}}" width="460" height="460" alt="{{$data['about_us_title']}}">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="title-wrap mb-0">
                            <div class="section-title">
                                <span class="sub-title theme-color text-uppercase ar-x-large">@lang('web.about_us')</span>
                                <h1 class="section-title">{{$data['about_us_title']}}</h1>
                                <span class="sq-about-divider" aria-hidden="true"></span>
                            </div>
                            <div class="ql-snow ql-editor sq-prose">
                                {!! \App\Support\StorefrontHtml::clean($data['about_us_description']) !!}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!-- About Section End -->

        <!-- Videos Section -->
        <section class="blog-section sq-videos-section full-dark">
            <div class="container">
                <div class="row">
                    <div class="offset-md-2 col-md-8">
                        <div class="title-wrap text-center">
                            <div class="section-title">
                                <h2 class="section-title">
                                    @lang('web.latest')
                                    <span class="theme-color">@lang('web.updates')</span>
                                </h2>
                            </div>
                            <p>@lang('web.video_title')</p>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="owl-carousel blog-main-wrapper blog-style-1" data-loop="0" data-nav="0" data-dots="1" data-autoplay="0" data-autoplaypause="1" data-autoplaytime="5000" data-smartspeed="1000" data-margin="24" data-items="3" data-items-tab="2" data-items-mob="1">
                            @for ($v = 1; $v <= 4; $v++)
                            @php($videoId = trim((string) ($data['video'.$v.'_link'] ?? '')))
                            <div class="item">
                                <div class="sq-video-card" data-video-id="{{ $videoId }}">
                                    <iframe src="https://www.youtube.com/embed/{{ $videoId }}" title="{{ __('web.video_title') }} {{ $v }}" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy"></iframe>
                                    <div class="sq-video-drag-layer" aria-hidden="true"></div>
                                </div>
                            </div>
                            @endfor
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!-- Videos Section End -->

        <!-- Partner / Client Logos Strip -->
        <section id="get-quote-section" class="get-quote-section bg-theme relative o-visible index-1">
            <div class="container">
                <div class="pe-2 pe-lg-0 ps-lg-0 ps-2">
                    @if (!empty($data['logos']))
                    <div class="row sq-logos-row index-1 relative">
                        <div class="col-md-12 text-center">
                            <div class="owl-carousel-wrap">
                                <div class="owl-carousel image-carousel-wrap" data-loop="1" data-nav="0" data-dots="0" data-autoplay="1" data-autoplaypause="1" data-autoplaytime="5000" data-smartspeed="250" data-margin="30" data-items="5" data-items-tab="3" data-items-mob="2">
                                    @foreach ($data['logos'] as $logo)
                                    <div class="item">
                                        <div class="client">
                                            <img src="{{asset('storages/'.$logo)}}" title="partner_{{ $loop->iteration }}" class="img-fluid mb-0" width="120" alt="partner_{{ $loop->iteration }}" />
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif
                    <div class="move-top page-scroll">
                        <a href="#page" aria-label="{{ __('web.home') }}">
                            <i class="bi bi-arrow-up" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </div>
        </section>
        <!-- Partner Logos Strip End -->
    </div>
</div>
@endsection

@section('js')
<script>
    (function () {
        var dragState = null;

        document.addEventListener('pointerdown', function (e) {
            var layer = e.target.closest ? e.target.closest('.sq-video-drag-layer') : null;
            if (!layer) {
                dragState = null;
                return;
            }
            dragState = {
                layer: layer,
                x: e.clientX,
                y: e.clientY
            };
        });

        document.addEventListener('pointerup', function (e) {
            if (!dragState) {
                return;
            }
            var dx = Math.abs(e.clientX - dragState.x);
            var dy = Math.abs(e.clientY - dragState.y);
            var layer = dragState.layer;
            dragState = null;

            // Only unlock inline YouTube playback on a clean click (not a mouse drag)
            if (dx <= 6 && dy <= 6) {
                var card = layer.closest('.sq-video-card');
                if (!card) {
                    return;
                }
                card.classList.add('is-playing');
                var iframe = card.querySelector('iframe');
                var videoId = (card.getAttribute('data-video-id') || '').trim();
                if (iframe && videoId) {
                    var currentSrc = iframe.getAttribute('src') || '';
                    if (currentSrc.indexOf('autoplay=1') === -1) {
                        var sep = currentSrc.indexOf('?') === -1 ? '?' : '&';
                        iframe.setAttribute('src', currentSrc + sep + 'autoplay=1&rel=0');
                    }
                }
            }
        });
    })();
</script>
@endsection
