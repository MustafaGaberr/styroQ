@extends('web.layouts.app')

@section('title', config('app.name').' | '.__('web.contact'))
@section('meta_description', __('web.meta_description_contact'))
@section('structured_data')
<script type="application/ld+json">
{!! json_encode(\App\Support\StorefrontSeo::breadcrumbSchema([
    ['name' => __('web.home'), 'url' => route('web.home')],
    ['name' => __('web.contact'), 'url' => route('web.contact')],
]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}
</script>
@endsection

@section('css')
<link rel="stylesheet" href="{{ asset('web_assets/css/phase08-homepage-inner-pages.css?v=08') }}" />
@endsection

@section('js')
@if(session()->has('success_message'))
<script type="text/javascript">
    document.addEventListener('DOMContentLoaded', function () {
        if (window.styroqToast) {
            window.styroqToast.success(@json(__('web.success_message')), {
                title: @json(__('web.thank_you')),
                duration: 4500
            });
        }
    });
</script>
@endif

@if($errors->any())
<script type="text/javascript">
    document.addEventListener('DOMContentLoaded', function () {
        if (window.styroqToast) {
            window.styroqToast.error(@json($errors->first()), {
                id: 'contact-errors',
                duration: 5000
            });
        }
    });
</script>
@endif
@endsection

@section('content')
<!-- page-header -->
<div class="page-title-wrap typo-white sq-inner-header">
    <div class="page-title-wrap-inner section-bg-img" style="background-image: url('{{asset('web_assets/images/bg/page-title-bg.jpg')}}');" data-bg="{{asset('web_assets/images/bg/page-title-bg.jpg')}}">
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

<div class="content-wrapper pad-none sq-contact-page" dir="{{ __('web.dir') }}">
    <div class="content-inner">
        <!-- Equal-Height Contact Info Cards -->
        <section id="contact-section" class="sq-contact-cards-section">
            <div class="container">
                <div class="sq-contact-cards-grid">
                    <!-- Location 1 -->
                    <div class="sq-contact-card" style="background-image: url('{{asset('web_assets/images/bg/bg-2.jpg')}}');">
                        <div class="sq-contact-card-inner">
                            <div class="sq-contact-icon" aria-hidden="true">
                                <i class="ti-location-pin"></i>
                            </div>
                            <h2 class="sq-contact-card-title">{{__('web.our_location')}}</h2>
                            <div class="sq-contact-card-body">
                                <p>{{$data['address']}}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Location 2 -->
                    <div class="sq-contact-card" style="background-image: url('{{asset('web_assets/images/bg/bg-2.jpg')}}');">
                        <div class="sq-contact-card-inner">
                            <div class="sq-contact-icon" aria-hidden="true">
                                <i class="ti-location-pin"></i>
                            </div>
                            <h2 class="sq-contact-card-title">{{__('web.our_location')}}</h2>
                            <div class="sq-contact-card-body">
                                <p>{{$data['address2']}}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Phone -->
                    <div class="sq-contact-card" style="background-image: url('{{asset('web_assets/images/bg/bg-3.jpg')}}');">
                        <div class="sq-contact-card-inner">
                            <div class="sq-contact-icon" aria-hidden="true">
                                <i class="ti-headphone-alt"></i>
                            </div>
                            <h2 class="sq-contact-card-title">{{__('web.phone_number')}}</h2>
                            <div class="sq-contact-card-body">
                                <a class="sq-contact-card-link" dir="ltr" href="https://wa.me/{{str_replace(['+','-','(', ')',' '], '', $data['hotline'])}}">{{$data['hotline']}}</a>
                                @if (!empty($data['hotline2']) && $data['hotline2'] !== $data['hotline'])
                                <br>
                                <a class="sq-contact-card-link" dir="ltr" href="https://wa.me/{{str_replace(['+','-','(', ')',' '], '', $data['hotline2'])}}">{{$data['hotline2']}}</a>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Email -->
                    <div class="sq-contact-card" style="background-image: url('{{asset('web_assets/images/bg/bg-4.jpg')}}');">
                        <div class="sq-contact-card-inner">
                            <div class="sq-contact-icon" aria-hidden="true">
                                <i class="ti-email"></i>
                            </div>
                            <h2 class="sq-contact-card-title">{{__('web.email_address')}}</h2>
                            <div class="sq-contact-card-body">
                                <a class="sq-contact-card-link" href="mailto:{{$data['email']}}">{{$data['email']}}</a>
                                @if (!empty($data['email2']) && $data['email2'] !== $data['email'])
                                <br>
                                <a class="sq-contact-card-link" href="mailto:{{$data['email2']}}">{{$data['email2']}}</a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!-- Contact Info Cards End -->

        <!-- Contact Form & Map -->
        <section class="sq-contact-form-section">
            <div class="container">
                <div class="sq-contact-main-grid">
                    <!-- Form Column -->
                    <div class="sq-contact-form-card">
                        @if($errors->any())
                        <div class="sq-contact-error-summary" role="alert">
                            <ul>
                                @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                        @endif

                        <form id="contact-form" class="contact-form" action="{{ route('web.contact_us') }}" method="post">
                            @csrf
                            <div class="sq-contact-field">
                                <label for="name" class="sq-contact-label">{{__('web.name')}}</label>
                                <input id="name" dir="{{__('web.dir')}}" class="form-control sq-contact-input {{ $errors->has('name') ? 'is-invalid' : ''}}" name="name" value="{{old('name')}}" placeholder="{{__('web.name')}}" autocomplete="name" type="text" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror />
                                @error('name')
                                <span id="name-error" class="sq-field-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="sq-contact-field">
                                <label for="email" class="sq-contact-label">{{__('web.email')}}</label>
                                <input id="email" dir="{{__('web.dir')}}" class="form-control sq-contact-input {{ $errors->has('email') ? 'is-invalid' : ''}}" name="email" value="{{old('email')}}" placeholder="{{__('web.email')}}" autocomplete="email" type="email" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror />
                                @error('email')
                                <span id="email-error" class="sq-field-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="sq-contact-field">
                                <label for="phone" class="sq-contact-label">{{__('web.phone')}}</label>
                                <input id="phone" dir="ltr" class="form-control sq-contact-input {{ $errors->has('phone') ? 'is-invalid' : ''}}" name="phone" value="{{old('phone')}}" placeholder="{{__('web.phone')}}" autocomplete="tel" inputmode="tel" type="tel" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror />
                                @error('phone')
                                <span id="phone-error" class="sq-field-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="sq-contact-field">
                                <label for="message" class="sq-contact-label">{{__('web.message')}}</label>
                                <textarea id="message" dir="{{__('web.dir')}}" class="form-control sq-contact-textarea {{ $errors->has('message') ? 'is-invalid' : ''}}" rows="5" name="message" placeholder="{{__('web.message')}}" @error('message') aria-invalid="true" aria-describedby="message-error" @enderror>{{old('message')}}</textarea>
                                @error('message')
                                <span id="message-error" class="sq-field-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <button type="submit" id="contact-submit" class="sq-contact-submit">{{__('web.send')}}</button>
                        </form>

                        <div class="captcha-parent sq-contact-captcha">
                            <div class="g-recaptcha" data-sitekey="6LcuIvEcAAAAAFnQUTIoRRn6Gvc54vbWAf0GSEdP" data-callback="verifyRecaptchaCallback"></div>
                        </div>
                        <p id="contact-status-msg" class="hide"></p>
                    </div>

                    <!-- Map Column -->
                    <div class="sq-contact-map-card">
                        <img class="img-fluid" src="{{asset('web_assets/images/about-us/world-map.png')}}" width="828" height="465" alt="{{ __('web.our_location') }}" loading="lazy">
                    </div>
                </div>
            </div>
        </section>
        <!-- Contact Form & Map End -->
    </div>
</div>
@endsection
