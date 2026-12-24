<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — {{ config('app.name') }}</title>
    @include('web.style')
    <style>
        .wrap { max-width:560px; }
        .rent { font-size:1.6rem; font-weight:700; color:#0f6e4f; }
        .photos { display:flex; gap:8px; overflow-x:auto; margin-bottom:12px; }
        .photos img { height:200px; border-radius:18px; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="bar">@include('web.brand')</div>
    @yield('content')
    <p class="links">
        <a href="?lang={{ app()->getLocale() === 'am' ? 'en' : 'am' }}">{{ app()->getLocale() === 'am' ? 'English' : 'አማርኛ' }}</a> ·
        <a href="{{ route('privacy') }}">{{ __('privacy.title') }}</a>
    </p>
</div>
</body>
</html>
