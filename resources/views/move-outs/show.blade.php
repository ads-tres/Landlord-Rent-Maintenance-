<!DOCTYPE html>
<html lang="{{ $s['locale'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('move_out.statement.title', [], $s['locale']) }} — {{ config('app.name') }}</title>
    @include('web.style')
</head>
<body>
<div class="wrap">
    @include('move-outs._body', ['s' => $s])
    <p class="links">
        <a href="{{ route('privacy') }}">{{ __('privacy.title', [], $s['locale']) }}</a>
        · <a href="?lang={{ $s['locale'] === 'am' ? 'en' : 'am' }}">{{ $s['locale'] === 'am' ? 'English' : 'አማርኛ' }}</a>
    </p>
</div>
</body>
</html>
