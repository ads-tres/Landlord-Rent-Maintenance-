@extends('admin.layout')
@section('content')
<h1>{{ $landlord->name ?: $landlord->phone }} @if ($landlord->is_pilot)<span class="pill">{{ __('admin.dashboard.pilot') }}</span>@endif</h1>
<p class="muted">{{ $landlord->phone }} · {{ $landlord->locale }} · {{ $landlord->calendar_pref }}</p>

@if ($row)
<div class="grid">
    <div class="card stat"><div class="v">{{ $row['occupied'] }}/{{ $row['units'] }}</div><div class="l">{{ __('admin.dashboard.table.units') }}</div></div>
    <div class="card stat"><div class="v">{{ $row['active_leases'] }}</div><div class="l">{{ __('admin.dashboard.table.leases') }}</div></div>
    <div class="card stat"><div class="v">{{ $row['on_time']['percent'] !== null ? $row['on_time']['percent'].'%' : '—' }}</div><div class="l">{{ __('admin.dashboard.table.on_time') }}</div></div>
    <div class="card stat"><div class="v">{{ $row['payments_this_month'] }}</div><div class="l">{{ __('admin.dashboard.table.payments') }}</div></div>
    <div class="card stat"><div class="v">{{ $row['sms_this_month'] }}</div><div class="l">{{ __('admin.dashboard.sms') }}</div></div>
</div>
@endif

<div class="card">
    <h2>{{ __('admin.landlord.activity') }}</h2>
    <table><tr>@foreach (array_reverse($weeks) as $w)<th>{{ $w['week'] }}</th>@endforeach</tr><tr>@foreach (array_reverse($weeks) as $w)<td>{{ $w['active'] }}/7</td>@endforeach</tr></table>
</div>

<div class="card">
    <h2>{{ __('admin.pilot.months') }}</h2>
    <table>
        <tr>@foreach (__('admin.pilot.months_table') as $label)<th>{{ $label }}</th>@endforeach</tr>
        @foreach ($months as $m)
        <tr><td>{{ $m['month'] }}</td><td>{{ $m['active_days'] }}</td><td>{{ $m['recorded'] }}/{{ $m['due'] }}</td><td>{{ $m['payments'] }}</td><td>{{ $m['sms'] }}</td><td @if ($m['sms_failed']) class="err" @endif>{{ $m['sms_failed'] }}</td></tr>
        @endforeach
    </table>
</div>

<div class="card">
    <h2>{{ __('admin.pilot.plan') }} <span class="pill">{{ __("admin.pilot.states.{$plan['state']}", ['date' => $plan['until']?->toDateString()]) }}</span></h2>
    @if ($fees->isEmpty())
        <p class="muted">{{ __('admin.pilot.fee_none') }}</p>
    @else
    <table>
        <tr><th>{{ __('admin.pilot.fee_date') }}</th><th>{{ __('admin.pilot.fee_amount') }}</th><th>{{ __('admin.pilot.fee_months') }}</th><th>{{ __('admin.pilot.fee_reference') }}</th><th></th></tr>
        @foreach ($fees as $fee)
        <tr>
            <td>{{ $fee->paid_on->toDateString() }}</td><td>{{ number_format($fee->amount / 100, 2) }}</td><td>{{ $fee->months }}</td><td>{{ $fee->reference }}</td>
            <td><form method="POST" action="{{ route('admin.landlords.fees.destroy', [$landlord, $fee]) }}" onsubmit="return confirm(@js(__('admin.pilot.fee_delete_confirm')))">@csrf @method('DELETE')<button class="linkbtn err">{{ __('admin.pilot.fee_delete') }}</button></form></td>
        </tr>
        @endforeach
    </table>
    @endif
    <form method="POST" action="{{ route('admin.landlords.fees.store', $landlord) }}" class="row" style="margin-top:12px">
        @csrf
        <label>{{ __('admin.pilot.fee_date') }}<br><input type="date" name="paid_on" value="{{ old('paid_on', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></label>
        <label>{{ __('admin.pilot.fee_amount') }}<br><input type="number" name="amount_birr" step="0.01" min="1" value="{{ old('amount_birr', $price ? $price / 100 : '') }}" required></label>
        <label>{{ __('admin.pilot.fee_months') }}<br><input type="number" name="months" min="1" max="12" value="{{ old('months', 1) }}" required></label>
        <label>{{ __('admin.pilot.fee_reference') }}<br><input name="reference" maxlength="100" value="{{ old('reference') }}"></label>
        <button class="btn">{{ __('admin.pilot.fee_add') }}</button>
    </form>
    <p class="muted">{{ __('admin.pilot.fee_help') }}</p>
    <form method="POST" action="{{ route('admin.landlords.pilot', $landlord) }}" class="row">
        @csrf @method('PUT')
        <label>{{ __('admin.pilot.started') }}<br><input type="date" name="pilot_started_on" value="{{ old('pilot_started_on', $landlord->pilot_started_on?->toDateString()) }}"></label>
        <button class="btn light">{{ __('admin.settings.save') }}</button>
    </form>
    <p class="muted">{{ __('admin.pilot.started_help', ['date' => $plan['started']?->toDateString() ?? __('admin.dashboard.never')]) }}</p>
</div>

<div class="card">
    <h2>{{ __('admin.landlord.import_title') }}</h2>
    <p class="muted">{{ __('admin.landlord.import_help') }}</p>
    <p><a href="{{ route('admin.import.template') }}">{{ __('admin.landlord.template') }}</a> · <code>{{ implode(', ', $columns) }}</code></p>
    <form method="POST" action="{{ route('admin.landlords.import.preview', $landlord) }}" enctype="multipart/form-data" class="row">
        @csrf
        <input type="file" name="file" accept=".csv,text/csv" required>
        <button class="btn">{{ __('admin.landlord.upload') }}</button>
    </form>
</div>
@endsection
