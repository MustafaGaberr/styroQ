@extends('web.layouts.app')

@section('css')

<title>{{env('APP_NAME')}} | {{__('web.cart')}}</title>
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.min.css" rel="stylesheet">
<style>
    input{
        color: rgb(24, 24, 24) !important;
    }
    .google-btn{
        color: rgb(255, 255, 255)!important;
        background-color: rgb(233 66 52 / 74%) !important;
        border-color: rgb(233 66 52 / 74%)!important;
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
                                    <h2 class="section-title">{{__('Forgot Password')}}</h2>
                                    <span class="border-bottom border-white center"></span>
                                </div>
                                <!-- Day Counter -->
                                <div class="day-counter-wrapper pt-5 day-counter-1 day-counter-transparent text-center">
                                    <p class="w-50 mx-auto mb-3 pb-4 pt-3">Welcome to {{env('APP_NAME')}}</p>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 offset-md-3">
                                        <div class="login-form">
                                             @if (session('status'))
                                                    <div class="alert alert-success">{{ session('status') }}</div>
                                                @endif
                                             <form method="POST" action="{{ route('web.password.update') }}">
                                                    @csrf
                                                    <input type="hidden" name="token" value="{{ $token }}">

                                                    <div class="form-group">
                                                        <label>Email Address</label>
                                                        <input type="email" name="email" value="{{$email}}" class="form-control" required>
                                                        @error('email') <span class="text-danger">{{ $message }}</span> @enderror
                                                    </div>
                                            
                                                    <div class="form-group mt-3">
                                                        <label>New Password</label>
                                                        <input type="password" name="password" class="form-control" required>
                                                        @error('password') <span class="text-danger">{{ $message }}</span> @enderror
                                                    </div>
                                            
                                                    <div class="form-group mt-3">
                                                        <label>Confirm Password</label>
                                                        <input type="password" name="password_confirmation" class="form-control" required>
                                                    </div>
                                               
                                                <button type="submit" class="btn btn-default w-100 mt-4">{{__('Reset Password')}}</button>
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

<div class="container">
    <h2>Reset Password</h2>
    <form method="POST" action="{{ route('web.password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" class="form-control" required>
            @error('email') <span class="text-danger">{{ $message }}</span> @enderror
        </div>

        <div class="form-group mt-3">
            <label>New Password</label>
            <input type="password" name="password" class="form-control" required>
            @error('password') <span class="text-danger">{{ $message }}</span> @enderror
        </div>

        <div class="form-group mt-3">
            <label>Confirm Password</label>
            <input type="password" name="password_confirmation" class="form-control" required>
        </div>

        <button type="submit" class="btn btn-success mt-3">Reset Password</button>
    </form>
</div>
@endsection
