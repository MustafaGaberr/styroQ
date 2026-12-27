@extends('web.layouts.app')

@section('title', config('app.name').' | '.__('web.reset_password'))

@section('css')
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.min.css" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('web_assets/css/phase03-authentication.css?v=01') }}">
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
        <!-- Authentication Section -->
        <section id="coming-soon" class="coming-soon sq-auth-section typo-white section-bg-img" dir="{{ __('web.dir') }}" data-bg="{{asset('web_assets/images/bg/pattern-bg.jpg')}}">
            <div class="container">
                <div class="sq-auth-card">
                    <div class="cs-wrap">
                        <div class="cs-content">
                            <div class="section-title sq-auth-header text-center">
                                <h2 class="section-title">{{__('web.reset_password')}}</h2>
                                <span class="border-bottom border-white center"></span>
                            </div>
                            <p class="sq-auth-subtitle">{{__('web.welcome_to', ['name' => config('app.name')])}}</p>
                            <div class="login-form">
                                @if (session('status'))
                                    <div class="alert alert-success" role="status">{{ session('status') }}</div>
                                @endif
                                <form method="POST" action="{{ route('web.password.update') }}">
                                    @csrf
                                    <input type="hidden" name="token" value="{{ $token }}">

                                    <div class="form-group sq-auth-field">
                                        <label for="reset-email" class="sq-auth-label">{{__('web.email_address')}}</label>
                                        <input id="reset-email" type="email" name="email" value="{{ old('email', $email) }}" class="form-control {{$errors->has('email') ? 'is-invalid' : ''}}" @if($errors->has('email')) aria-invalid="true" @endif autocomplete="email" required>
                                        @error('email') <span class="text-danger sq-auth-field-error" role="alert">{{ $message }}</span> @enderror
                                    </div>

                                    <div class="form-group sq-auth-field">
                                        <label for="reset-password" class="sq-auth-label">{{__('web.new_password')}}</label>
                                        <input id="reset-password" type="password" name="password" class="form-control {{$errors->has('password') ? 'is-invalid' : ''}}" @if($errors->has('password')) aria-invalid="true" @endif autocomplete="new-password" required>
                                        @error('password') <span class="text-danger sq-auth-field-error" role="alert">{{ $message }}</span> @enderror
                                    </div>

                                    <div class="form-group sq-auth-field">
                                        <label for="reset-password-confirmation" class="sq-auth-label">{{__('web.confirm_password')}}</label>
                                        <input id="reset-password-confirmation" type="password" name="password_confirmation" class="form-control {{$errors->has('password_confirmation') || $errors->has('password') ? 'is-invalid' : ''}}" @if($errors->has('password_confirmation') || $errors->has('password')) aria-invalid="true" @endif autocomplete="new-password" required>
                                    </div>

                                    <button type="submit" class="btn btn-default w-100 mt-4">{{__('web.reset_password')}}</button>
                                </form>
                            </div>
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
