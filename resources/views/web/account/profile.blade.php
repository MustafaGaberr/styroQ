@extends('web.layouts.app')

@section('title', config('app.name').' | '.__('web.my_account'))

@section('css')
<link rel="stylesheet" href="{{ asset('web_assets/css/phase09-customer-account.css?v=03') }}" />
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

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var emailInput = document.getElementById('account-email');
        var currentPwdWrap = document.getElementById('sq-profile-current-password-wrap');
        var currentPwdInput = document.getElementById('profile-current-password');
        if (!emailInput || !currentPwdWrap) {
            return;
        }
        var originalEmail = (emailInput.getAttribute('data-original-email') || '').trim().toLowerCase();
        var syncVisibility = function () {
            var changed = emailInput.value.trim().toLowerCase() !== originalEmail;
            currentPwdWrap.classList.toggle('is-email-changed', changed);
            if (currentPwdInput) {
                currentPwdInput.required = changed;
            }
        };
        emailInput.addEventListener('input', syncVisibility);
        syncVisibility();
    });
</script>
@endsection

@section('content')
@php
    $memberSinceDate = $user->created_at ? $user->created_at->format('Y-m-d') : null;
    $hasPassword = $hasPassword ?? filled($user->password);
    $isGoogleLinked = $isGoogleLinked ?? filled($user->google_id);
    $isRecentlyReconfirmed = $isRecentlyReconfirmed ?? false;
    $pendingEmail = $pendingEmail ?? null;
@endphp

<!-- page-header -->
<div class="page-title-wrap typo-white sq-account-header" dir="{{ __('web.dir') }}">
    <div class="page-title-wrap-inner section-bg-img" style="background-image: url('{{ asset('web_assets/images/bg/page-title-bg.jpg') }}');" data-bg="{{ asset('web_assets/images/bg/page-title-bg.jpg') }}">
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
                                            <img src="{{ asset('web_assets/images/icons/google-g.svg') }}" alt="" width="16" height="16" class="sq-google-icon" aria-hidden="true" />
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

                            @if($pendingEmail)
                                <div class="sq-info-banner sq-pending-email-banner" role="status">
                                    <span>{{ __('web.email_verification_pending', ['email' => $pendingEmail]) }}</span>
                                    <form method="POST" action="{{ route('web.account.email.cancel') }}" class="sq-inline-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="sq-btn sq-btn--outline sq-btn--sm">
                                            {{ __('web.cancel_pending_email') }}
                                        </button>
                                    </form>
                                </div>
                            @endif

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
                                            data-original-email="{{ $user->email }}"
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

                                    @if($hasPassword)
                                        <div id="sq-profile-current-password-wrap" class="sq-form-field sq-form-field--full sq-email-confirm-wrap{{ $errors->profile->has('current_password') ? ' is-email-changed' : '' }}">
                                            <label for="profile-current-password" class="sq-field-label">
                                                {{ __('web.current_password') }}
                                            </label>
                                            <input
                                                id="profile-current-password"
                                                type="password"
                                                name="current_password"
                                                class="sq-input{{ $errors->profile->has('current_password') ? ' is-invalid' : '' }}"
                                                autocomplete="current-password"
                                                @if($errors->profile->has('current_password')) aria-invalid="true" aria-describedby="profile-current-password-error" @endif
                                            />
                                            <p class="sq-field-hint">{{ __('web.email_change_verification_note') }}</p>
                                            @if($errors->profile->has('current_password'))
                                                <p id="profile-current-password-error" class="sq-field-error">{{ $errors->profile->first('current_password') }}</p>
                                            @endif
                                        </div>
                                    @else
                                        <div class="sq-form-field sq-form-field--full">
                                            <p class="sq-field-hint">{{ __('web.email_change_verification_note') }}</p>
                                        </div>
                                    @endif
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
                                @if(! $hasPassword && $isRecentlyReconfirmed)
                                    <div class="sq-meta-pills">
                                        <span class="sq-meta-pill sq-meta-pill--verified">{{ __('web.identity_confirmed_badge') }}</span>
                                    </div>
                                @endif
                            </div>

                            @if(! $hasPassword && ! $isRecentlyReconfirmed)
                                <div class="sq-info-banner">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <line x1="12" y1="16" x2="12" y2="12"></line>
                                        <line x1="12" y1="8" x2="12.01" y2="8"></line>
                                    </svg>
                                    <span>{{ __('web.confirm_identity_prompt') }}</span>
                                </div>

                                @if($errors->password->any())
                                    <div class="sq-error-summary" role="alert">
                                        <ul>
                                            @foreach($errors->password->all() as $error)
                                                <li>{{ $error }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                <div class="sq-reconfirm-actions">
                                    @if($isGoogleLinked)
                                        <form method="POST" action="{{ route('web.account.reconfirm.google') }}">
                                            @csrf
                                            <button type="submit" class="sq-btn sq-btn--outline">
                                                <img src="{{ asset('web_assets/images/icons/google-g.svg') }}" alt="" width="16" height="16" class="sq-google-icon" aria-hidden="true" />
                                                {{ __('web.confirm_with_google') }}
                                            </button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('web.account.reconfirm.email') }}">
                                        @csrf
                                        <button type="submit" class="sq-btn sq-btn--dark">
                                            {{ __('web.send_reconfirm_link') }}
                                        </button>
                                    </form>
                                </div>
                            @else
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
                            @endif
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
                        <a href="#page" aria-label="{{ __('web.back_to_top') }}">
                            <i class="bi bi-arrow-up" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>
@endsection
