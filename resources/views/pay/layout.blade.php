<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') — {{ config('app.name') }}</title>
    @include('web.style')
</head>
<body>
<div class="wrap">
    @yield('content')
    <p class="links">
        <a href="?lang={{ app()->getLocale() === 'am' ? 'en' : 'am' }}">{{ app()->getLocale() === 'am' ? 'English' : 'አማርኛ' }}</a> ·
        <a href="{{ route('privacy') }}">{{ __('privacy.title') }}</a>
    </p>
</div>
</body>
</html>
