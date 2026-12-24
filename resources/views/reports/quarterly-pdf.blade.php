<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    @include('pdf.style', ['margin' => [46, 36]])
    <style>
        h1 { font-size: 20px; margin: 0; }
        .total { font-size: 26px; font-weight:700; line-height: 1.2; }
        h2 { font-size: 14px; margin: 22px 0 6px; }
        table { }
        th, td { padding:6px 0; }
        th { color:#5b6661; font-weight:400; }
        .indent { padding-left: 16px; color:#5b6661; }
        .note { margin-top: 26px; font-size: 10px; color:#5b6661; }
    </style>
</head>
<body>
    @include('pdf.band')
    @include('pdf.brand')
    <h1>{{ __('reports.title') }} · {{ $r['label'] }}</h1>
    <div class="muted">{{ $r['from_display'] }} – {{ $r['to_display'] }} · {{ $landlord }}</div>

    <div class="panel" style="margin-top:14px">
        <div class="total">{{ $birr($r['total']) }}</div>
        <div class="muted">{{ trans_choice('reports.payments_count', $r['payments_count'], ['count' => $r['payments_count']]) }}</div>
    </div>

    <h2>{{ __('reports.by_month') }}</h2>
    <table>
        @forelse ($r['by_month'] as $m)
            <tr><td>{{ $m['label'] }}</td><td class="right">{{ $birr($m['total']) }}</td></tr>
        @empty
            <tr><td class="muted">{{ __('reports.none') }}</td><td></td></tr>
        @endforelse
        <tr><td class="strong">{{ __('reports.total') }}</td><td class="right strong">{{ $birr($r['total']) }}</td></tr>
    </table>

    <h2>{{ __('reports.expenses') }}</h2>
    <table>
        @forelse ($r['expenses_by_category'] as $c)
            <tr><td>{{ $c['label'] }}</td><td class="right">{{ $birr($c['total']) }}</td></tr>
        @empty
            <tr><td class="muted">{{ __('reports.no_expenses') }}</td><td></td></tr>
        @endforelse
        <tr><td class="strong">{{ __('reports.expenses_total') }}</td><td class="right strong">{{ $birr($r['expenses_total']) }}</td></tr>
    </table>

    <h2>{{ __('reports.net') }}</h2>
    <table>
        <tr><td>{{ __('reports.total') }}</td><td class="right">{{ $birr($r['total']) }}</td></tr>
        @if ($r['refunded'] > 0)
            <tr><td>{{ __('reports.refunded') }}</td><td class="right">− {{ $birr($r['refunded']) }}</td></tr>
        @endif
        <tr><td>{{ __('reports.expenses_total') }}</td><td class="right">− {{ $birr($r['expenses_total']) }}</td></tr>
        <tr><td class="strong">{{ __('reports.net') }}</td><td class="right strong">{{ $r['net'] < 0 ? '− ' : '' }}{{ $birr(abs($r['net'])) }}</td></tr>
    </table>

    @if ($r['by_property'])
        <h2>{{ __('reports.by_property') }}</h2>
        <table>
            @foreach ($r['by_property'] as $p)
                <tr><td class="strong">{{ $p['property'] }}</td><td class="right strong">{{ $birr($p['total']) }}</td></tr>
                @foreach ($p['units'] as $u)
                    <tr><td class="indent">{{ $u['unit'] }}</td><td class="right muted">{{ $birr($u['total']) }}</td></tr>
                @endforeach
            @endforeach
        </table>
    @endif

    @if ($r['by_method'])
        <h2>{{ __('reports.by_method') }}</h2>
        <table>
            @foreach ($r['by_method'] as $m)
                <tr><td>{{ __('payments.methods.'.$m['method']) }}</td><td class="right">{{ $birr($m['total']) }}</td></tr>
            @endforeach
        </table>
    @endif

    <p class="note">{{ __('reports.disclaimer') }}</p>
    <p class="note">{{ __('reports.expenses_note') }}</p>
    <p class="note">{{ __('reports.generated', ['date' => \App\Support\DateDisplay::date(now(), $locale, $r['calendar'])]) }}</p>
</body>
</html>
