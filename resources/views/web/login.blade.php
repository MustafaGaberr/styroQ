@extends('web.layouts.app')

@section('css')

@section('title', config('app.name').' | '.__('web.login'))
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.min.css" rel="stylesheet">
<style>
    input{
        color: rgb(24, 24, 24) !important;
    }
    .google-btn{
        color: rgb(255, 255, 255)!important;
        background-color: rgb(233 66 52 / 74%) !important;
        border-color: rgb(233 66 52 / 74%)!important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
    }
    .google-btn-icon-wrap{
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background-color: #ffffff;
        flex-shrink: 0;
    }
    .google-btn-icon{
        display: block;
        width: 16px;
        height: 16px;
    }
</style>
@endsection

@section('js')

@if(session()->has('success_message'))
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
<script type="text/javascript">
    jQuery(document).ready(function () {
        Swal.fire({
            icon: 'success',
            title: "{{__('web.thank_you')}}",
            text: "{{__('web.success_message')}}",
        })
    });
</script>
@endif

@endsection
@section('content')
<div class="content-wrapper pad-none">
    <div class="content-inner">
        <!-- Coming Soon Section -->
        <section id="coming-soon" class="coming-soon pad-top-90 typo-white section-bg-img" data-bg="{{asset('web_assets/images/bg/pattern-bg.jpg')}}">
            <div class="container">
                <!-- Row -->
                <div class="row pt-4">
                    <!-- Col -->
                    <div class="col-md-12">
                        <div class="cs-wrap">
                            <div class="cs-content">
                                <div class="section-title text-center">
                                    <h2 class="section-title">{{__('web.login')}}</h2>
                                    <span class="border-bottom border-white center"></span>
                                </div>
                                <!-- Day Counter -->
                                <div class="day-counter-wrapper pt-5 day-counter-1 day-counter-transparent text-center">
                                    <p class="w-50 mx-auto mb-3 pb-4 pt-3">{{__('web.welcome_to', ['name' => config('app.name')])}}</p>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 offset-md-3">
                                        <div class="login-form">
                                            @if ($errors->any())
                                            <div class="alert alert-danger text-center">
                                                <ul>
                                                    @foreach ($errors->all() as $error)
                                                    <li>{{ $error }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                            @endif
                                            <form action="{{route('web.login')}}" method="post">
                                                @csrf
                                                <input type="email" name="email" placeholder="{{__('web.email')}}" value="{{old('email')}}" class="form-control mb-4 {{$errors->has('password') ? 'is-invalid' : ''}}" required>
                                                <input type="password" name="password" placeholder="{{__('web.password')}}" class="form-control mb-4 {{$errors->has('password') ? 'is-invalid' : ''}}" required>
                                                
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="checkbox" value="" id="flexCheckDefault">
                                                            <label class="form-check-label" for="flexCheckDefault">
                                                                {{__('web.remember_me')}}
                                                            </label>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="form-check" style="text-align: end;">
                                                             <a href="{{route('web.password.request')}}">{{__('web.forgot_password')}}</a> 
                                                        </div>
                                                    </div>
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
                                <!-- .day-counter-wrapper -->
                                <!-- Newsletter -->
                                
                            </div>
                        </div>
                    </div>
                    <!-- Col -->
                    <div class="col-md-12 text-center mt-2">
                        <a href="{{route('web.register.show')}}">{{__('web.register_now')}}</a>
                    </div>
                    
                </div>
                <!-- Row -->
            </div>
            <!-- Container -->
        </section>
        <!-- Coming Soon Section End -->
    </div>
</div>
@endsection