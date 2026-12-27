@extends('web.layouts.app')

@section('css')

@section('title', config('app.name').' | '.__('web.contact'))
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.min.css" rel="stylesheet">

@endsection

@section('js')

@if(session()->has('success_message'))
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
<script type="text/javascript">
    document.addEventListener('DOMContentLoaded', function () {
        if (window.styroqToast) {
            window.styroqToast.success("{{__('web.success_message')}}", {
                title: "{{__('web.thank_you')}}",
                duration: 4000
            });
        } else if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'success',
                title: "{{__('web.thank_you')}}",
                text: "{{__('web.success_message')}}",
            });
        }
    });
</script>
@endif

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
                            <span class="current">{{__('web.contact')}}</span>
                        </div>
                        <h1 class="page-title mb-0">{{__('web.contact')}}</h1>                                    
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- page-header -->

<div class="content-wrapper pad-none">
    <div class="content-inner">
        <!-- Contact Section -->
        <section id="contact-section" class="contact-section pad-bottom-none">
            <div class="container">
                <!-- Row -->
                <div class="row">
                    <!-- Col -->
                    <div class="col-md-3 col-12 mb-lg-0 mb-4 mt-2">
                        <div class="div-bg-img b-radius-20" data-bg="{{asset('web_assets/images/bg/bg-2.jpg')}}">
                            <div class="f-box c-page text-center typo-white">
                                <div class="feature-icon margin-bottom-10">
                                    <i class="ti-location-pin"></i>
                                </div>
                                <div class="feature-content">
                                    <div class="feature-title">
                                        <h2 class="mb-2" style="    font-size: 22px;">{{__('web.our_location')}}</h2>
                                    </div>
                                    <p class="mb-0">{{$data['address']}}</p>
                                </div>											
                            </div>
                        </div>
                    </div>
                    <!-- Col -->
                    <div class="col-md-3 col-12 mb-lg-0 mb-4 mt-2">
                        <div class="div-bg-img b-radius-20" data-bg="{{asset('web_assets/images/bg/bg-2.jpg')}}">
                            <div class="f-box c-page text-center typo-white">
                                <div class="feature-icon margin-bottom-10">
                                    <i class="ti-location-pin"></i>
                                </div>
                                <div class="feature-content">
                                    <div class="feature-title">
                                        <h2 class="mb-2" style="    font-size: 22px;">{{__('web.our_location')}}</h2>
                                    </div>
                                    <p class="mb-0">{{$data['address2']}}</p>
                                </div>											
                            </div>
                        </div>
                    </div>
                    <!-- Col -->
                    <div class="col-md-3 col-12 mb-lg-0 mb-4 mt-2">
                        <div class="div-bg-img b-radius-20" data-bg="{{asset('web_assets/images/bg/bg-3.jpg')}}">
                            <div class="f-box c-page text-center typo-white">
                                <div class="feature-icon margin-bottom-10">
                                    <i class="ti-headphone-alt"></i>
                                </div>
                                <div class="feature-content">
                                    <div class="feature-title">
                                        <h2 class="mb-2" style="    font-size: 22px;">{{__('web.phone_number')}}</h2>
                                    </div>
                                    <a href="https://wa.me/{{str_replace(['+','-','(', ')',' '], '', $data['hotline'])}}">{{$data['hotline']}}</a>
                                    @if (!empty($data['hotline2']) && $data['hotline2'] !== $data['hotline'])                                    
                                    <br>
                                    <a href="https://wa.me/{{str_replace(['+','-','(', ')',' '], '', $data['hotline2'])}}">{{$data['hotline2']}}</a>
                                    @endif

                                </div>											
                            </div>
                        </div>
                    </div>
                    <!-- Col -->
                    <div class="col-md-3 col-12 mb-lg-0 mb-4 mt-2">
                        <div class="div-bg-img b-radius-20" data-bg="{{asset('web_assets/images/bg/bg-4.jpg')}}">
                            <div class="f-box c-page text-center typo-white">
                                <div class="feature-icon margin-bottom-10">
                                    <i class="ti-email"></i>
                                </div>
                                <div class="feature-content">
                                    <div class="feature-title">
                                        <h2 class="mb-2" style="    font-size: 22px;">{{__('web.email_address')}}</h2>
                                    </div>
                                    <a href="mailto:{{$data['email']}}">{{$data['email']}}</a>
                                    @if (!empty($data['email2']) && $data['email2'] !== $data['email'])
                                    <br>
                                    <a href="mailto:{{$data['email2']}}">{{$data['email2']}}</a>
                                    @endif

                                </div>											
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Row -->
            </div>
            <!-- Container -->
        </section>
        <!-- Contact Section End -->
        <!-- Contact Section -->
        <section class="contact-form-section form-with-img" dir="{{__('web.dir')}}">
            <div class="container">
                <div class="row">
                    <!-- col -->
                    <div class="col-lg-5">                                    
                        <!-- Contact Form -->
                        <div class="contact-form-4">
                            <!-- Form -->
                            <div class="contact-form-wrap">
                                <!-- form inputs -->
                                <form id="contact-form" class="contact-form" action="{{ route('web.contact_us') }}" method="post">
                                    @csrf
                                    <div class="row">
                                        <div class="col-md-12">
                                            <!-- form group -->
                                            <div class="form-group">
                                                <input id="name" dir="{{__('web.dir')}}" class="form-control {{ $errors->has('name') ? 'is-invalid' : ''}}" name="name" value="{{old('name')}}" placeholder="{{__('web.name')}}" data-bv-field="name" type="text" />
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <!-- form group -->
                                            <div class="form-group">
                                                <input id="email" dir="{{__('web.dir')}}" class="form-control {{ $errors->has('email') ? 'is-invalid' : ''}}" name="email" value="{{old('email')}}" placeholder="{{__('web.email')}}" data-bv-field="email" type="email">
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <!-- form group -->
                                            <div class="form-group">                                                            
                                                <input id="phone" dir="{{__('web.dir')}}" class="form-control {{ $errors->has('phone') ? 'is-invalid' : ''}}" name="phone" value="{{old('phone')}}" placeholder="{{__('web.phone')}}" data-bv-field="phone" type="text">
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="contact-message">
                                                <!-- form group -->
                                                <div class="form-group">
                                                    <textarea id="message" dir="{{__('web.dir')}}" class="form-control textarea {{ $errors->has('message') ? 'is-invalid' : ''}}" rows="5" name="message" placeholder="{{__('web.message')}}" data-bv-field="message">{{old('message')}}</textarea>
                                                </div>
                                            </div> 
                                            {{-- <!-- form group -->
                                            <div class="form-group height-zero mb-0">
                                                <input class="height-zero" type="text" id="hidden-grecaptcha" name="hidden-grecaptcha" value=""/>
                                            </div>
                                            <!-- form button --> --}}
                                            <ul class='text-danger'>
                                                @if($errors->any())
                                                @foreach ($errors->all() as $error)
                                                <li>{{ $error }}</li>
                                                @endforeach
                                                @endif
                                            </ul>
                                            <button type="submit" id="contact-submit" class="btn btn-default mt-0 theme-btn">{{__('web.send')}}</button>
                                        </div>
                                    </div>
                                    <span class="clearfix"></span>
                                </form>
                                <div class="captcha-parent">
                                    <div class="g-recaptcha" data-sitekey="6LcuIvEcAAAAAFnQUTIoRRn6Gvc54vbWAf0GSEdP" data-callback="verifyRecaptchaCallback"></div>
                                </div>
                                <!-- form inputs end -->
                                <p id="contact-status-msg" class="hide"></p>
                            </div>
                            <!-- Form End-->
                        </div>
                        <!-- contact-form-1 -->
                    </div>
                    <!-- .col -->
                    <div class="col-lg-7">
                        <div class="contact-img">
                            <img class="img-fluid" src="{{asset('web_assets/images/about-us/world-map.png')}}" width="828" height="465" alt="Contact Map">
                        </div>
                    </div>
                    <!-- Col -->
                </div>
            </div>
        </section>
        <!-- Contact Form Section End -->					
        <!-- Contact Map -->
        <section class="contact-map pad-top-none">
            <div class="container">
                <div class="row">
                    <!-- col -->
                    <div class="col-md-12"> 
                        <!-- Screan Reader Text -->
                        <h2 class="screen-reader-text">Map</h2>
                        <!-- Container Fluid -->
                        <div class="container-fluid pad-none">
                            <!-- Map -->
                            <div class="map mt-0">
                                {{-- <div id="site-google-map" class="b-radius-0" style="width:100%;height:400px;" data-map-style="Silver"></div> --}}
                            </div>
                            <!-- Map -->
                        </div>
                        <!-- Container Fluid -->
                    </div>
                    <!-- col -->
                </div>
            </div>	
        </section>
        <!-- Contact Map End -->									
    </div>
</div>
@endsection