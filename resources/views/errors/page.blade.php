{{-- One plain page for every error, in the reader's language. No links back into private pages. --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __("errors.$code.title") }} — {{ config('app.name') }}</title>
    @include('web.style')
</head>
<body>
<div class="wrap">
    <div class="bar">@include('web.brand')</div>
    <div class="card">
        <h1>{{ __("errors.$code.title") }}</h1>
        <p class="muted">{{ __("errors.$code.body") }}</p>
    </div>
</div>
</body>
</html>
