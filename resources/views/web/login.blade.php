@extends('web.layouts.app')

@section('title', config('app.name').' | '.__('web.login'))

@section('css')
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.min.css" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('web_assets/css/phase03-authentication.css?v=01') }}">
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
<div class="content-wrapper pad-none">
    <div class="content-inner">
        <!-- Authentication Section -->
        <section id="coming-soon" class="coming-soon sq-auth-section typo-white section-bg-img" dir="{{ __('web.dir') }}" data-bg="{{asset('web_assets/images/bg/pattern-bg.jpg')}}">
            <div class="container">
                <div class="sq-auth-card">
                    <div class="cs-wrap">
                        <div class="cs-content">
                            <div class="section-title sq-auth-header text-center">
                                <h2 class="section-title">{{__('web.login')}}</h2>
                                <span class="border-bottom border-white center"></span>
                            </div>
                            <p class="sq-auth-subtitle">{{__('web.welcome_to', ['name' => config('app.name')])}}</p>
                            <div class="login-form">
                                @if ($errors->any())
                                <div class="alert alert-danger" role="alert">
                                    <ul>
                                        @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                                @endif
                                <form action="{{route('web.login')}}" method="post">
                                    @csrf
                                    <div class="sq-auth-field">
                                        <input type="email" name="email" placeholder="{{__('web.email')}}" value="{{old('email')}}" class="form-control {{$errors->has('email') ? 'is-invalid' : ''}}" @if($errors->has('email')) aria-invalid="true" @endif autocomplete="email" required>
                                    </div>
                                    <div class="sq-auth-field">
                                        <input type="password" name="password" placeholder="{{__('web.password')}}" class="form-control {{$errors->has('password') ? 'is-invalid' : ''}}" @if($errors->has('password')) aria-invalid="true" @endif autocomplete="current-password" required>
                                    </div>

                                    <div class="sq-auth-options">
                                        <div class="form-check sq-auth-remember">
                                            <input class="form-check-input" type="checkbox" value="" id="flexCheckDefault">
                                            <label class="form-check-label" for="flexCheckDefault">
                                                {{__('web.remember_me')}}
                                            </label>
                                        </div>
                                        <a href="{{route('web.password.request')}}" class="sq-auth-forgot-link">{{__('web.forgot_password')}}</a>
                                    </div>
                                    <button type="submit" class="btn btn-default w-100 mt-4">{{__('web.login')}}</button>
                                </form>
                            </div>
                            <a href="{{ url('auth/google') }}" class="btn btn-danger google-btn w-100 mt-4">
                                <span class="google-btn-icon-wrap" aria-hidden="true">
                                    <img src="{{ asset('web_assets/images/icons/google-g.svg') }}" alt="" width="16" height="16" class="google-btn-icon">
                                </span>
                                <span>{{__('web.google_login')}}</span>
                            </a>
                        </div>
                    </div>
                    <div class="sq-auth-footer">
                        <a href="{{route('web.register.show')}}" class="sq-auth-switch-link">{{__('web.register_now')}}</a>
                    </div>
                </div>
            </div>
            <!-- Container -->
        </section>
        <!-- Authentication Section End -->
    </div>
</div>
@endsection
