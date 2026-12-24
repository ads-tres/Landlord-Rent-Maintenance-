<!DOCTYPE html>
<html lang="{{ $r['locale'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $r['number'] }} — {{ config('app.name') }}</title>
    @include('web.style')
</head>
<body>
<div class="wrap">
    @include('receipts._body', ['r' => $r])
    @if (config('telegram.username'))
        <p class="links"><a href="https://t.me/{{ config('telegram.username') }}?start=tenant">{{ __('payments.telegram_cta', [], $r['locale']) }}</a></p>
    @endif
    <p class="links">
        <a href="{{ route('privacy') }}">{{ __('privacy.title', [], $r['locale']) }}</a>
        · <a href="?lang={{ $r['locale'] === 'am' ? 'en' : 'am' }}">{{ $r['locale'] === 'am' ? 'English' : 'አማርኛ' }}</a>
    </p>
</div>
</body>
</html>
