<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('privacy.title') }} — {{ config('app.name') }}</title>
    @include('web.style')
    <style>
        .wrap { max-width:720px; line-height:1.6; }
        h2 { margin:22px 0 6px; }
        ul { margin:0; padding-inline-start:20px; }
        li { margin:0 0 6px; }
    </style>
</head>
<body>
<div class="wrap">
    <a class="bar" href="{{ route('landing') }}">@include('web.brand')</a>
    <p><a href="?lang={{ app()->getLocale() === 'am' ? 'en' : 'am' }}">{{ app()->getLocale() === 'am' ? 'English' : 'አማርኛ' }}</a></p>
    <div class="card">
        <h1>{{ __('privacy.title') }}</h1>
        <p class="muted">{{ __('privacy.updated') }}</p>
        @foreach (__('privacy.sections') as $section)
            <h2>{{ $section['h'] }}</h2>
            @if (is_array($section['p']))
                <ul>
                    @foreach ($section['p'] as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
            @else
                <p>{{ str_replace(':app', config('app.name'), $section['p']) }}</p>
            @endif
        @endforeach
        @if (filled(config('app.privacy_contact')))
            <p>{{ __('privacy.contact_us', ['contact' => config('app.privacy_contact')]) }}</p>
        @endif
    </div>
</div>
</body>
</html>
