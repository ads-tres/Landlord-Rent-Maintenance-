<!DOCTYPE html>
<html lang="{{ $s['locale'] }}">
<head>
    <meta charset="utf-8">
    @include('pdf.style', ['margin' => [38, 28]])
    <style>
        table { margin-top:16px; }
        th, td { padding:7px 0; }
        .details th { color:#5e5e6b; font-weight:400; width:35%; }
        .lines th { color:#5e5e6b; }
        .total td { font-weight:700; border-bottom:0; }
        .note { background:#ffede3; color:#8f2f06; padding:8px; margin-top:16px; }
    </style>
</head>
<body>
    @include('pdf.band')
    @include('move-outs._body', ['s' => $s, 'pdf' => true])
</body>
</html>
