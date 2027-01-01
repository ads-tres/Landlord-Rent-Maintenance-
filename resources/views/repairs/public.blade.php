<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('repairs.page.title') }} — {{ config('app.name') }}</title>
    @include('web.style')
</head>
<body>
<div class="wrap">
    <div class="hero">
        <div class="sky">
            <div class="bar">@include('web.brand')</div>
            @include('web.scene')
        </div>
        <h1>{{ __('repairs.page.title') }}</h1>
        <div class="muted">{{ $lease->unit->label }}@if ($lease->unit->property) · {{ $lease->unit->property->name }}@endif</div>
        <div class="muted">{{ __('repairs.page.hello', ['name' => $lease->tenant->full_name]) }}</div>
    </div>

    <div class="card">
        @if (session('sent'))
            <div class="ok" role="status">{{ __('repairs.page.sent') }}</div>
        @endif

        <form method="POST" action="{{ route('repairs.public.store', $token) }}" enctype="multipart/form-data">
            @csrf
            <div class="hp" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>

            <label for="category">{{ __('repairs.page.what') }}</label>
            <select id="category" name="category" required>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected(old('category') === $category)>{{ __('repairs.categories.'.$category) }}</option>
                @endforeach
            </select>
            @error('category') <div class="error">{{ $message }}</div> @enderror

            <label for="description">{{ __('repairs.page.describe') }}</label>
            <textarea id="description" name="description" required maxlength="1000">{{ old('description') }}</textarea>
            @error('description') <div class="error">{{ $message }}</div> @enderror

            <label for="photo">{{ __('repairs.page.photo') }}</label>
            <input id="photo" name="photo" type="file" accept="image/*">
            @error('photo') <div class="error">{{ $message }}</div> @enderror

            <button class="btn" type="submit">{{ __('repairs.page.submit') }}</button>
        </form>
    </div>

    @if ($recent->isNotEmpty())
        <div class="card">
            <strong>{{ __('repairs.page.recent') }}</strong>
            @foreach ($recent as $item)
                <div class="row">
                    <div>
                        <div>{{ $item->title }}</div>
                        <div class="muted">{{ \App\Support\DateDisplay::date($item->opened_at, app()->getLocale(), $lease->landlord->calendar_pref ?? 'gregorian') }}@if ($item->resolution_note) · {{ $item->resolution_note }}@endif</div>
                    </div>
                    <span class="pill s-{{ $item->status }}">{{ __('repairs.statuses.'.$item->status) }}</span>
                </div>
            @endforeach
        </div>
    @endif

    <p class="muted" style="text-align:center">{{ __('repairs.page.privacy') }} <a href="{{ route('privacy') }}">{{ __('privacy.title') }}</a></p>
    @if (config('telegram.username'))
        <p style="text-align:center"><a href="https://t.me/{{ config('telegram.username') }}?start=tenant">{{ __('payments.telegram_cta') }}</a></p>
    @endif
    <p class="links"><a href="?lang={{ app()->getLocale() === 'am' ? 'en' : 'am' }}">{{ app()->getLocale() === 'am' ? 'English' : 'አማርኛ' }}</a></p>
</div>
</body>
</html>
