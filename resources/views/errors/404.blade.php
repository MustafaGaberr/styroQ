@php
    $reqLocale = request()->segment(1) === 'ar' ? 'ar' : (app()->getLocale() === 'ar' ? 'ar' : 'en');
    app()->setLocale($reqLocale);
    $isRtl = $reqLocale === 'ar';
    $homeUrl = url('/'.$reqLocale);
    $shopUrl = url('/'.$reqLocale.'/shop');
    $safeData = is_array($data ?? null) ? $data : [];
    $logoFile = $safeData['logo_image'] ?? null;
    $logoUrl = $logoFile
        ? asset('storages/images/site/'.$logoFile)
        : asset('web_assets/images/logo-light-2.png');
@endphp
@extends('web.layouts.app')

@section('title', config('app.name').' | 404 — '.__('web.error_404_title'))
@section('robots', 'noindex, nofollow')

@section('css')
<link rel="stylesheet" href="{{ asset('web_assets/css/phase10-final-qa.css?v=01') }}" />
@endsection

@section('content')
<section class="sq-error-page" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" aria-labelledby="sq-error-heading">
    <div class="container">
        <div class="sq-error-card">
            <div class="sq-error-brand">
                <img src="{{ $logoUrl }}" alt="StyroQ" width="146" height="40" decoding="async" />
            </div>
            <div class="sq-error-code" aria-hidden="true">404</div>
            <h1 id="sq-error-heading" class="sq-error-title">{{ __('web.error_404_heading') }}</h1>
            <p class="sq-error-message">{{ __('web.error_404_message') }}</p>
            <div class="sq-error-actions">
                <a href="{{ $homeUrl }}" class="sq-error-btn sq-error-btn--primary">{{ __('web.back_to_home') }}</a>
                <a href="{{ $shopUrl }}" class="sq-error-btn sq-error-btn--secondary">{{ __('web.visit_shop') }}</a>
            </div>
        </div>
    </div>
</section>
@endsection
