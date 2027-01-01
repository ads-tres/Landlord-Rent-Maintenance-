<!DOCTYPE html>
<html lang="{{ $r['locale'] }}">
<head>
    <meta charset="utf-8">
    @include('pdf.style', ['margin' => [38, 28]])
    <style>
        .head { width:100%; }
        .head > div { display:inline-block; vertical-align:top; width:49%; }
        .from { margin-top:22px; }
        .amount { font-size:28px; font-weight:700; }
        table { margin-top:16px; }
        th, td { padding:7px 0; }
        .details th { color:#5e5e6b; font-weight:400; width:35%; }
        .lines th { color:#5e5e6b; }
        .total td { font-weight:700; border-bottom:0; }
        .note { background:#ffede3; color:#8f2f06; padding:8px; margin-top:16px; }
        .footer { margin-top:24px; text-align:center; }
    </style>
</head>
<body>
    @include('pdf.band')
    @include('receipts._body', ['r' => $r, 'pdf' => true])
    <p class="center muted">{{ $r['url'] }}</p>
</body>
</html>
