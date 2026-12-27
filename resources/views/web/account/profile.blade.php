@extends('web.layouts.app')

@section('title', config('app.name').' | '.__('web.my_account'))

@section('css')
<link rel="stylesheet" href="{{ asset('web_assets/css/phase09-customer-account.css?v=02') }}" />
@endsection

@section('js')
@if(session('account_success'))
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (window.styroqToast) {
            window.styroqToast.success(@json(session('account_success')), {
                id: 'account-success',
                duration: 4200
            });
        }
    });
</script>
@endif

@if($errors->profile->any() || $errors->password->any())
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (window.styroqToast) {
            window.styroqToast.error(@json($errors->profile->first() ?: $errors->password->first()), {
                id: 'account-error',
                duration: 5000
            });
        }
    });
</script>
@endif
@endsection

@section('content')
@php
    $memberSinceDate = $user->created_at ? $user->created_at->format('Y-m-d') : null;
@endphp

<!-- page-header -->
<div class="page-title-wrap typo-white sq-account-header" dir="{{ __('web.dir') }}">
    <div class="page-title-wrap-inner section-bg-img" data-bg="{{ asset('web_assets/images/bg/page-title-bg.jpg') }}">
        <span class="black-overlay"></span>
        <div class="container">
            <div class="row text-center">
                <div class="col-md-12">
                    <div class="page-title-inner">
                        <nav id="breadcrumb" class="breadcrumb mb-2" aria-label="Breadcrumb">
                            <a href="{{ route('web.home') }}" class="theme-color">{{ __('web.home') }}</a>
                            <span class="current" aria-current="page">{{ __('web.my_account') }}</span>
                        </nav>
                        <h1 class="page-title mb-0">{{ __('web.account_settings') }}</h1>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- page-header -->

<div class="content-wrapper pad-none sq-account-page" dir="{{ __('web.dir') }}">
    <div class="content-inner">
        <section class="sq-account-section">
            <div class="container sq-account-container">
                <div class="sq-account-shell">
                    @include('web.account.partials.nav', ['user' => $user, 'ordersCount' => $ordersCount])

                    <div class="sq-account-main">
                        <!-- Personal Information Card -->
                        <section class="sq-account-card" aria-labelledby="sq-profile-heading">
                            <div class="sq-card-head">
                                <div class="sq-card-head-title-wrap">
                                    <span class="sq-card-icon" aria-hidden="true">
                                        @include('web.partials.icon', ['name' => 'user'])
                                    </span>
                                    <div>
                                        <h2 id="sq-profile-heading" class="sq-card-title">{{ __('web.profile_info') }}</h2>
                                        <p class="sq-card-subtitle">{{ __('web.profile_subtitle') }}</p>
                                    </div>
                                </div>
                                <div class="sq-meta-pills">
                                    @if($isGoogleLinked)
                                        <span class="sq-meta-pill sq-meta-pill--google">
                                            <img src="{{ asset('web_assets/images/google-g.svg') }}" alt="" class="sq-google-icon" aria-hidden="true" />
                                            {{ __('web.google_connected') }}
                                        </span>
                                    @endif
                                    @if($memberSinceDate)
                                        <span class="sq-meta-pill tabular-nums">
                                            {{ __('web.member_since', ['date' => $memberSinceDate]) }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            @if($errors->profile->any())
                                <div class="sq-error-summary" role="alert">
                                    <ul>
                                        @foreach($errors->profile->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('web.account.profile.update') }}" novalidate>
                                @csrf
                                @method('PUT')

                                <div class="sq-form-grid">
                                    <div class="sq-form-field">
                                        <label for="account-name" class="sq-field-label">
                                            {{ __('web.full_name') }}<span class="sq-required-mark" aria-hidden="true">*</span>
                                        </label>
                                        <input
                                            id="account-name"
                                            type="text"
                                            name="name"
                                            class="sq-input{{ $errors->profile->has('name') ? ' is-invalid' : '' }}"
                                            value="{{ old('name', $user->name) }}"
                                            autocomplete="name"
                                            maxlength="255"
                                            required
                                            @if($errors->profile->has('name')) aria-invalid="true" aria-describedby="account-name-error" @endif
                                        />
                                        @if($errors->profile->has('name'))
                                            <p id="account-name-error" class="sq-field-error">{{ $errors->profile->first('name') }}</p>
                                        @endif
                                    </div>

                                    <div class="sq-form-field">
                                        <label for="account-email" class="sq-field-label">
                                            {{ __('web.email') }}<span class="sq-required-mark" aria-hidden="true">*</span>
                                        </label>
                                        <input
                                            id="account-email"
                                            type="email"
                                            name="email"
                                            class="sq-input{{ $errors->profile->has('email') ? ' is-invalid' : '' }}"
                                            value="{{ old('email', $user->email) }}"
                                            autocomplete="email"
                                            inputmode="email"
                                            dir="ltr"
                                            maxlength="254"
                                            required
                                            @if($errors->profile->has('email')) aria-invalid="true" aria-describedby="account-email-error" @endif
                                        />
                                        @if($errors->profile->has('email'))
                                            <p id="account-email-error" class="sq-field-error">{{ $errors->profile->first('email') }}</p>
                                        @endif
                                    </div>
                                </div>

                                <div class="sq-form-actions">
                                    <button type="submit" class="sq-btn sq-btn--primary">
                                        {{ __('web.save_changes') }}
                                    </button>
                                </div>
                            </form>
                        </section>

                        <!-- Password & Security Card -->
                        <section class="sq-account-card" aria-labelledby="sq-password-heading">
                            <div class="sq-card-head">
                                <div class="sq-card-head-title-wrap">
                                    <span class="sq-card-icon" aria-hidden="true">
                                        @include('web.partials.icon', ['name' => 'lock'])
                                    </span>
                                    <div>
                                        <h2 id="sq-password-heading" class="sq-card-title">
                                            {{ $hasPassword ? __('web.change_password') : __('web.set_password') }}
                                        </h2>
                                        <p class="sq-card-subtitle">{{ __('web.password_subtitle') }}</p>
                                    </div>
                                </div>
                            </div>

                            @if(! $hasPassword)
                                <div class="sq-info-banner">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <line x1="12" y1="16" x2="12" y2="12"></line>
                                        <line x1="12" y1="8" x2="12.01" y2="8"></line>
                                    </svg>
                                    <span>{{ __('web.google_password_note') }}</span>
                                </div>
                            @endif

                            @if($errors->password->any())
                                <div class="sq-error-summary" role="alert">
                                    <ul>
                                        @foreach($errors->password->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('web.account.password.update') }}" novalidate>
                                @csrf
                                @method('PUT')

                                <div class="sq-form-grid">
                                    @if($hasPassword)
                                        <div class="sq-form-field sq-form-field--full">
                                            <label for="current-password" class="sq-field-label">
                                                {{ __('web.current_password') }}<span class="sq-required-mark" aria-hidden="true">*</span>
                                            </label>
                                            <input
                                                id="current-password"
                                                type="password"
                                                name="current_password"
                                                class="sq-input{{ $errors->password->has('current_password') ? ' is-invalid' : '' }}"
                                                autocomplete="current-password"
                                                required
                                                @if($errors->password->has('current_password')) aria-invalid="true" aria-describedby="current-password-error" @endif
                                            />
                                            @if($errors->password->has('current_password'))
                                                <p id="current-password-error" class="sq-field-error">{{ $errors->password->first('current_password') }}</p>
                                            @endif
                                        </div>
                                    @endif

                                    <div class="sq-form-field">
                                        <label for="new-password" class="sq-field-label">
                                            {{ __('web.new_password') }}<span class="sq-required-mark" aria-hidden="true">*</span>
                                        </label>
                                        <input
                                            id="new-password"
                                            type="password"
                                            name="password"
                                            class="sq-input{{ $errors->password->has('password') ? ' is-invalid' : '' }}"
                                            autocomplete="new-password"
                                            minlength="8"
                                            required
                                            @if($errors->password->has('password')) aria-invalid="true" aria-describedby="new-password-error" @endif
                                        />
                                        @if($errors->password->has('password'))
                                            <p id="new-password-error" class="sq-field-error">{{ $errors->password->first('password') }}</p>
                                        @endif
                                    </div>

                                    <div class="sq-form-field">
                                        <label for="confirm-password" class="sq-field-label">
                                            {{ __('web.confirm_password') }}<span class="sq-required-mark" aria-hidden="true">*</span>
                                        </label>
                                        <input
                                            id="confirm-password"
                                            type="password"
                                            name="password_confirmation"
                                            class="sq-input"
                                            autocomplete="new-password"
                                            minlength="8"
                                            required
                                        />
                                    </div>
                                </div>

                                <div class="sq-form-actions">
                                    <button type="submit" class="sq-btn sq-btn--dark">
                                        {{ $hasPassword ? __('web.update_password') : __('web.set_password') }}
                                    </button>
                                </div>
                            </form>
                        </section>
                    </div>
                </div>
            </div>
        </section>

        <!-- Get a Quote Section -->
        <section id="get-quote-section" class="get-quote-section bg-theme pad-none pad-tb-md-none relative o-visible index-1">
            <div class="container">
                <div class="pad-top-35 pad-bottom-30 pe-2 pe-lg-0 ps-lg-0 ps-2">
                    <div class="row">
                        <div class="col-md-12">
                            <h3 class="get-quote text-center text-uppercase">{{ __('web.get_quote') }}
                                <a class="btn-link" href="{{ route('web.contact') }}">
                                    {{ __('web.contact') }}
                                </a>
                            </h3>
                        </div>
                    </div>
                    <div class="move-top page-scroll">
                        <a href="#page">
                            <i class="bi bi-arrow-up"></i>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>
@endsection
