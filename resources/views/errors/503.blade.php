@php
    $isRtl = request()->segment(1) === 'ar';
    $locale = $isRtl ? 'ar' : 'en';
    $title = $isRtl ? 'الموقع غير متاح مؤقتاً' : 'Temporarily Unavailable';
    $heading = $isRtl ? 'سنعود قريباً' : 'We will be right back';
    $message = $isRtl ? 'يخضع موقع ستايروك لصيانة مؤقتة. يرجى المحاولة بعد قليل.' : 'StyroQ is temporarily undergoing maintenance. Please check back shortly.';
    $homeLabel = $isRtl ? 'إعادة المحاولة' : 'Try Again';
@endphp
<!doctype html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>StyroQ | 503 — {{ $title }}</title>
    <link rel="icon" href="/web_assets/images/favicon.png">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; background: radial-gradient(circle at top, #172030 0%, #0e1319 72%); color: #f8fafc; font-family: {{ $isRtl ? '"Cairo", "Segoe UI", Tahoma, Arial, sans-serif' : '"Segoe UI", Arial, sans-serif' }}; }
        .card { width: 100%; max-width: 560px; background: rgba(15, 23, 42, 0.92); border: 1px solid rgba(148, 163, 184, 0.22); border-top: 4px solid #00acee; border-radius: 16px; padding: 40px 32px; text-align: center; box-shadow: 0 24px 60px rgba(0, 0, 0, 0.45); }
        .brand img { height: 38px; width: auto; max-width: 100%; margin-bottom: 18px; }
        .code { font-size: clamp(56px, 12vw, 88px); font-weight: 800; line-height: 1; color: #00acee; letter-spacing: 0.04em; margin-bottom: 12px; }
        h1 { font-size: 24px; margin: 0 0 12px; color: #ffffff; }
        p { font-size: 15px; line-height: 1.65; color: #cbd5e1; margin: 0 0 28px; }
        a { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; padding: 0 22px; border-radius: 10px; font-weight: 600; font-size: 14px; text-decoration: none; background: #00acee; color: #0e1319; }
    </style>
</head>
<body>
    <main class="card">
        <div class="brand"><img src="/web_assets/images/logo-light-2.png" alt="StyroQ" width="139" height="38"></div>
        <div class="code" aria-hidden="true">503</div>
        <h1>{{ $heading }}</h1>
        <p>{{ $message }}</p>
        <a href="/{{ $locale }}">{{ $homeLabel }}</a>
    </main>
</body>
</html>
