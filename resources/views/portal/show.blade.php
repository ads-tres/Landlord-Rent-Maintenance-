<!DOCTYPE html>
@php($l = $p['locale'])
<html lang="{{ $l }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('portal.title', [], $l) }} — {{ config('app.name') }}</title>
    @include('web.style')
</head>
<body>
<div class="wrap">
    @if (session('sent'))
        <div class="ok" role="status">{{ __('repairs.page.sent', [], $l) }}</div>
    @endif

    <div class="hero">
        <div class="sky">
            <div class="bar">@include('web.brand')</div>
            @include('web.scene')
        </div>
        <h1>{{ $p['tenant'] ? __('portal.hello', ['name' => $p['tenant']], $l) : __('portal.title', [], $l) }}</h1>
        <div class="muted">{{ $p['unit'] }} · {{ $p['property'] }}</div>
    </div>
    @unless ($p['active'])
        <div class="note">{{ __('portal.ended', ['date' => $p['lease_to']], $l) }}</div>
    @endunless

    @if ($p['active'])
        <div class="card">
            @if ($p['balance_raw'] > 0)
                <div class="muted">{{ __('portal.overdue', [], $l) }}</div>
                <div class="big due">{{ $p['balance'] }}</div>
                @foreach ($p['overdue'] as $c)
                    <div class="row">
                        <span>{{ $c['label'] }}<br><span class="muted">{{ __('portal.was_due_on', ['date' => $c['date']], $l) }}</span></span>
                        <strong class="due amount">{{ $c['amount'] }}</strong>
                    </div>
                @endforeach
            @else
                <div class="muted">{{ __('portal.balance', [], $l) }}</div>
                <div class="big">{{ __('portal.nothing_overdue', [], $l) }}</div>
            @endif
            @if ($p['next_due'])
                <div class="muted" style="margin-top:12px">{{ __('portal.next_payment', [], $l) }}</div>
                <div class="row">
                    <span>{{ $p['next_due']['label'] }}<br><span class="muted">{{ __('portal.due_on', ['date' => $p['next_due']['date']], $l) }}</span></span>
                    <strong class="amount">{{ $p['next_due']['amount'] }}</strong>
                </div>
            @endif
            @if ($p['pay_url'])
                <a class="btn" href="{{ $p['pay_url'] }}">{{ __('portal.pay_online', [], $l) }}</a>
            @endif
        </div>
    @endif

    @if ($p['statement_url'])
        <div class="card">
            <a class="btn" href="{{ $p['statement_url'] }}">{{ __('portal.statement', [], $l) }}</a>
        </div>
    @endif

    <div class="card">
        <h2>{{ __('portal.payments', [], $l) }}</h2>
        @forelse ($p['payments'] as $pay)
            <div class="row">
                <span>{{ $pay['date'] }}<br><span class="muted">{{ $pay['method'] }}</span></span>
                <span><strong>{{ $pay['amount'] }}</strong><br><a href="{{ $pay['receipt_url'] }}">{{ __('portal.receipt', [], $l) }}</a></span>
            </div>
        @empty
            <div class="muted">{{ __('portal.no_payments', [], $l) }}</div>
        @endforelse
    </div>

    <div class="card">
        <h2>{{ __('portal.repairs', [], $l) }}</h2>
        @foreach ($p['repairs'] as $r)
            <div class="row">
                <span>{{ $r['title'] }}<br><span class="muted">{{ $r['date'] }}</span></span>
                <span class="pill {{ $r['done'] ? 'done' : '' }}">{{ $r['status'] }}</span>
            </div>
        @endforeach
        @if ($p['repair_url'])
            <details @if ($errors->any()) open @endif>
                <summary>{{ __('repairs.page.title', [], $l) }}</summary>
                <form method="POST" action="{{ $p['repair_url'] }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="back" value="portal">
                    <div class="hp" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>
                    <label for="category">{{ __('repairs.page.what', [], $l) }}</label>
                    <select id="category" name="category" required>
                        @foreach (\App\Models\MaintenanceRequest::CATEGORIES as $category)
                            <option value="{{ $category }}" @selected(old('category') === $category)>{{ __('repairs.categories.'.$category, [], $l) }}</option>
                        @endforeach
                    </select>
                    <label for="description">{{ __('repairs.page.describe', [], $l) }}</label>
                    <textarea id="description" name="description" required maxlength="1000">{{ old('description') }}</textarea>
                    @error('description') <div class="error">{{ $message }}</div> @enderror
                    <label for="photo">{{ __('repairs.page.photo', [], $l) }}</label>
                    <input id="photo" name="photo" type="file" accept="image/*">
                    @error('photo') <div class="error">{{ $message }}</div> @enderror
                    <button class="btn" type="submit">{{ __('repairs.page.submit', [], $l) }}</button>
                </form>
            </details>
        @elseif (empty($p['repairs']))
            <div class="muted">{{ __('portal.no_repairs', [], $l) }}</div>
        @endif
    </div>

    @if ($p['announcements'])
        <div class="card">
            <h2>{{ __('portal.announcements', [], $l) }}</h2>
            @foreach ($p['announcements'] as $a)
                <div class="row"><span>{{ $a['body'] }}<br><span class="muted">{{ $a['date'] }}</span></span></div>
            @endforeach
        </div>
    @endif

    <div class="card">
        <h2>{{ __('portal.lease', [], $l) }}</h2>
        <div class="row"><span>{{ __('portal.lease_dates', [], $l) }}</span><span>{{ $p['lease_from'] }} – {{ $p['lease_to'] }}</span></div>
        <div class="row"><span>{{ __('portal.monthly_rent', [], $l) }}</span><span>{{ $p['monthly_rent'] }}</span></div>
        @if ($p['days_left'] !== null)
            <div class="row"><span>{{ __('portal.days_left', [], $l) }}</span><span>{{ $p['days_left'] }}</span></div>
        @endif
        @if ($p['landlord_phone'])
            <div class="row"><span>{{ __('portal.landlord', [], $l) }}</span><span>@if ($p['landlord']){{ $p['landlord'] }} · @endif<a href="tel:{{ $p['landlord_phone'] }}">{{ $p['landlord_phone'] }}</a></span></div>
        @endif
    </div>

    <div class="muted" style="text-align:center">{{ __('portal.private', [], $l) }}</div>
    <div class="links">
        <a href="{{ route('privacy') }}">{{ __('privacy.title', [], $l) }}</a>
        · <a href="?lang={{ $l === 'am' ? 'en' : 'am' }}">{{ $l === 'am' ? 'English' : 'አማርኛ' }}</a>
    </div>
</div>
</body>
</html>
