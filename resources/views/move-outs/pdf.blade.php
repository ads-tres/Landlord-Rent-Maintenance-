<!DOCTYPE html>
<html lang="{{ $s['locale'] }}">
<head>
    <meta charset="utf-8">
    @include('pdf.style', ['margin' => [38, 28]])
    <style>
        .head { width:100%; }
        .head > div { display:inline-block; vertical-align:top; width:49%; }
        .amount { font-size:28px; font-weight:700; text-align:center; margin:22px 0 4px; }
        table { margin-top:16px; }
        th, td { padding:7px 0; }
        .details th { color:#5b6661; font-weight:400; width:35%; }
        .lines th { color:#5b6661; }
        .total td { font-weight:700; border-bottom:0; }
        .note { background:#fbeed3; padding:8px; margin-top:16px; }
        .footer { margin-top:24px; text-align:center; }
    </style>
</head>
<body>
    @include('pdf.band')
    @include('move-outs._body', ['s' => $s, 'pdf' => true])
</body>
</html>
