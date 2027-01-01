<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} — {{ __('landing.title') }}</title>
    <meta name="description" content="{{ __('landing.tagline') }}">
    @include('web.style')
    <style>
        .wrap { max-width:1040px; }
        header { display:flex; justify-content:space-between; align-items:center; padding:0 0 20px; }
        .lang { color:#17171f; font-weight:600; text-decoration:none; border:1px solid #c9c9d2; border-radius:12px; padding:8px 16px; }
        .hero { position:relative; overflow:hidden; display:grid; gap:28px; margin:0; padding:32px 24px 0; border-radius:24px; background:#d3e4ff; }
        .hero > * { position:relative; }
        .hero h1 { font-size:clamp(1.9rem,5vw,2.9rem); line-height:1.2; margin:0 0 12px; }
        .tagline { font-size:1.15rem; margin:0; }
        .hero .btn, form .btn { display:inline-block; width:auto; padding:14px 26px; }
        .hero .btn { margin-top:24px; }
        .hero .scene { position:absolute; left:0; bottom:0; height:190px; margin:0; }
        .phone { display:block; width:min(260px,76%); height:auto; aspect-ratio:480/800; object-fit:cover; object-position:top; margin:0 auto; border:6px solid #17171f; border-bottom:0; border-radius:28px 28px 0 0; }
        section { padding:40px 0 0; }
        h2 { font-size:1.5rem; margin:0 0 16px; }
        .problems, .grid { display:grid; gap:14px; grid-template-columns:repeat(auto-fit,minmax(240px,1fr)); margin:0; padding:0; list-style:none; }
        .problems li { padding:0 0 0 24px; position:relative; }
        .problems li:before { content:""; position:absolute; left:2px; top:7px; width:10px; height:10px; border-radius:3px; background:#e8733c; }
        .grid .card { margin:0; }
        .grid h3 { margin:0 0 6px; font-size:1.05rem; font-weight:600; }
        .grid p { margin:0; color:#5e5e6b; }
        #join .card { max-width:620px; margin:0 auto; padding:24px; }
        .small { font-size:.85rem; color:#5e5e6b; }
        footer { padding:28px 0 40px; color:#5e5e6b; font-size:.85rem; }
        @media (min-width:760px) {
            .hero { grid-template-columns:1.25fr 1fr; padding:0 48px; }
            .hero .words { padding:52px 0 230px; }
            .hero .scene { width:56%; height:210px; }
            .phone { width:280px; align-self:end; margin-top:44px; }
        }
    </style>
</head>
<body>
<div class="wrap">
    <header>
        <a class="bar" href="{{ route('landing') }}">@include('web.brand')</a>
        <a class="lang" href="?lang={{ app()->getLocale() === 'am' ? 'en' : 'am' }}">{{ __('landing.language') }}</a>
    </header>

    <div class="hero">
        @include('web.scene')
        <div class="words">
            <h1>{{ __('landing.title') }}</h1>
            <p class="tagline">{{ __('landing.tagline') }}</p>
            <a class="btn" href="#join">{{ __('landing.cta') }}</a>
        </div>
        <img class="phone" src="/images/app-{{ app()->getLocale() === 'am' ? 'am' : 'en' }}.webp" width="480" height="800" alt="">
    </div>

    <section>
        <h2>{{ __('landing.problem_title') }}</h2>
        <ul class="problems">
            @foreach (__('landing.problems') as $problem)
                <li>{{ $problem }}</li>
            @endforeach
        </ul>
    </section>

    <section>
        <h2>{{ __('landing.features_title') }}</h2>
        <div class="grid">
            @foreach (__('landing.features') as $feature)
                <div class="card">
                    <h3>{{ $feature['title'] }}</h3>
                    <p>{{ $feature['body'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section id="join">
        <div class="card">
            <h2>{{ __('landing.form_title') }}</h2>
            <p class="small">{{ __('landing.form_intro') }}</p>

            @if (session('joined'))
                <div class="ok" role="status">{{ __('landing.joined') }}</div>
            @endif

            <form method="POST" action="{{ route('waitlist.store') }}" novalidate>
                @csrf
                <input type="hidden" name="source" value="{{ old('source', $source) }}">
                <div class="hp" aria-hidden="true">
                    <label for="website">Website</label>
                    <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                </div>

                <div class="field">
                    <label for="phone">{{ __('landing.phone') }}</label>
                    <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="09XX XXX XXX" value="{{ old('phone') }}" required>
                    @error('phone') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="field">
                    <label for="name">{{ __('landing.name') }}</label>
                    <input id="name" name="name" type="text" autocomplete="name" value="{{ old('name') }}">
                    @error('name') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="field">
                    <label for="unit_count">{{ __('landing.unit_count') }}</label>
                    <input id="unit_count" name="unit_count" type="number" inputmode="numeric" min="1" max="500" value="{{ old('unit_count') }}" required>
                    @error('unit_count') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="field">
                    <label for="current_tracking">{{ __('landing.current_tracking') }}</label>
                    <select id="current_tracking" name="current_tracking">
                        <option value=""></option>
                        @foreach ($trackingOptions as $option)
                            <option value="{{ $option }}" @selected(old('current_tracking') === $option)>{{ __('landing.tracking.'.$option) }}</option>
                        @endforeach
                    </select>
                    @error('current_tracking') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="field">
                    <label for="biggest_problem">{{ __('landing.biggest_problem') }}</label>
                    <textarea id="biggest_problem" name="biggest_problem">{{ old('biggest_problem') }}</textarea>
                    @error('biggest_problem') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="field">
                    <label for="monthly_price_birr">{{ __('landing.monthly_price') }}</label>
                    <input id="monthly_price_birr" name="monthly_price_birr" type="number" inputmode="numeric" min="0" value="{{ old('monthly_price_birr') }}">
                    @error('monthly_price_birr') <div class="error">{{ $message }}</div> @enderror
                </div>

                <button class="btn" type="submit">{{ __('landing.submit') }}</button>
                <p class="small">{{ __('landing.privacy') }}</p>
            </form>
        </div>
    </section>

    <footer>
        <div>&copy; {{ date('Y') }} {{ config('app.name') }}</div>
        <div>{{ __('landing.disclaimer') }}</div>
        <div><a href="{{ route('privacy') }}" style="color:inherit">{{ __('privacy.title') }}</a></div>
    </footer>
</div>
</body>
</html>
