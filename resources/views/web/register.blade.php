@extends('web.layouts.app')

@section('css')

<title>{{env('APP_NAME')}} | {{__('web.cart')}}</title>
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.min.css" rel="stylesheet">
<style>
    input{
        color: rgb(24, 24, 24) !important;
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
                    <div class="col-md-12 ">
                        <div class="cs-wrap">
                            <div class="cs-content">
                                <div class="section-title text-center">
                                    <h2 class="section-title">{{__('web.register')}}</h2>
                                    <span class="border-bottom border-white center"></span>
                                </div>
                                <!-- Day Counter -->
                                <div class="day-counter-wrapper pt-5 day-counter-1 day-counter-transparent text-center">
                                    <p class="w-50 mx-auto mb-3 pb-4 pt-3">Welcome to {{env('APP_NAME')}}</p>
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
                                            <form action="{{route('web.register')}}" method="post">
                                                @csrf
                                                {{-- <label for="name" class="text-start ps-2">{{__('web.user_name')}}</label> --}}
                                                <input type="text" name="name" placeholder="{{__('web.name')}}" value="{{old('name')}}" class="form-control mb-4 {{$errors->has('name') ? 'is-invalid' : ''}}" required>
                                                {{-- <input type="text" name="phone" placeholder="{{__('web.phone')}}" value="{{old('phone')}}" class="form-control mb-4 {{$errors->has('phone') ? 'is-invalid' : ''}}" required> --}}
                                                <input type="email" name="email" placeholder="{{__('web.email')}}" value="{{old('email')}}" class="form-control mb-4 {{$errors->has('password') ? 'is-invalid' : ''}}" required>
                                                <input type="password" name="password" placeholder="{{__('web.password')}}" class="form-control mb-4 {{$errors->has('password') ? 'is-invalid' : ''}}" required>
                                                <input type="password" name="password_confirmation" placeholder="{{__('web.password_confirmation')}}" class="form-control mb-4 {{$errors->has('password') ? 'is-invalid' : ''}}" required>
                                                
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
                                                        <div class="form-check">
                                                            {{-- <a href="{{route('password.request')}}">{{__('web.forgot_password')}}?</a> --}}
                                                        </div>
                                                    </div>
                                                </div>
                                                <button type="submit" class="btn btn-default w-100 mt-4">{{__('web.login')}}</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <!-- .day-counter-wrapper -->
                                <!-- Newsletter -->
                                
                            </div>
                        </div>
                    </div>
                    <!-- Col -->
                    <div class="col-md-12 text-center mt-2">
                        <a href="{{route('web.login.show')}}">{{__('web.login_now')}}</a>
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