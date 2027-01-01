{{-- The look shared by every PDF, the same as the app's. $margin: page margin in px, [top and bottom, sides].
     One font covers Latin and Ge'ez, so Amharic renders without missing glyphs. --}}
<style>
    @font-face { font-family: "Noto Sans Ethiopic"; font-weight: 400; src: url("{{ resource_path('fonts/NotoSansEthiopic-400.ttf') }}") format("truetype"); }
    @font-face { font-family: "Noto Sans Ethiopic"; font-weight: 700; src: url("{{ resource_path('fonts/NotoSansEthiopic-700.ttf') }}") format("truetype"); }
    @page { margin: {{ $margin[0] }}px {{ $margin[1] }}px; }
    body { font-family: "Noto Sans Ethiopic", sans-serif; color:#17171f; font-size: 12px; line-height: 1.45; }
    /* A blue edge along the top of every page. */
    .band { position: fixed; top: -{{ $margin[0] }}px; left: -{{ $margin[1] }}px; width: 794px; height: 8px; background:#1b55f0; }
    .brand { font-weight:700; font-size:16px; line-height: 26px; }
    .brand img { width: 26px; height: 26px; margin-right: 7px; }
    .brand span { position: relative; top: -7px; }
    .muted { color:#5e5e6b; }
    .strong { font-weight:700; }
    .right { text-align:right; }
    .center { text-align:center; }
    table { width:100%; border-collapse:collapse; }
    th, td { border-bottom:1px solid #e6e6ec; text-align:left; vertical-align:top; }
    .panel { background:#f5f6f9; border-radius:10px; padding:12px 16px; }
</style>
