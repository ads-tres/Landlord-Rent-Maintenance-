{{-- The look of every public page, the same as the app's. Most are opened from an SMS on a basic
     phone: no scripts, no web fonts, no outside requests, everything inline and small. --}}
<meta name="theme-color" content="#0a3b2c">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Crect width='100' height='100' rx='27' fill='%230a3b2c'/%3E%3Cpath d='M24 46 50 24 76 46' fill='none' stroke='%23fff' stroke-width='8.5' stroke-linecap='round' stroke-linejoin='round'/%3E%3Cpath d='M50 46.5 65.5 62 50 77.5 34.5 62z' fill='%23d9a94a'/%3E%3Cpath d='m50 56 6 6-6 6-6-6z' fill='%230a3b2c'/%3E%3C/svg%3E">
<style>
    * { box-sizing:border-box; }
    body { margin:0; background:#f4f6f4; color:#14211b; font-family:"Noto Sans Ethiopic","Nyala","Abyssinica SIL",system-ui,sans-serif; line-height:1.5; overflow-wrap:break-word; }
    .wrap { max-width:520px; margin:0 auto; padding:16px; }
    .card, .receipt { background:#fff; border:1px solid #e3e8e4; border-radius:18px; padding:18px; margin-bottom:12px; }
    .bar { display:flex; align-items:center; gap:10px; font-weight:700; font-size:1.1rem; color:inherit; text-decoration:none; }
    .bar svg { width:32px; height:32px; flex:none; }
    .wrap > .bar { margin:0 0 14px; }
    /* Deep green, finished with a tibeb: the woven border of Ethiopian cotton dress. */
    .hero { position:relative; overflow:hidden; background:#0a3b2c linear-gradient(135deg,#0e5a41,#0a3b2c); color:#fff; border-radius:24px; padding:18px 20px 36px; margin-bottom:12px; }
    .hero .bar { font-size:1rem; margin-bottom:14px; }
    .hero .bar svg { border-radius:9px; outline:1px solid rgba(255,255,255,.25); }
    .hero .muted { color:#cfe0d8; }
    .hero:after, .receipt:before { content:""; display:block; height:18px; border-top:1px solid #8f8143; background:#0a3b2c url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 18 18'%3E%3Cpath d='M9 3.6 14.4 9 9 14.4 3.6 9z' fill='none' stroke='%23d9a94a' stroke-opacity='.8' stroke-width='1.1'/%3E%3Cpath d='m9 7 2 2-2 2-2-2zM0 7.6 1.4 9 0 10.4zM18 7.6 16.6 9l1.4 1.4z' fill='%23d9a94a'/%3E%3C/svg%3E") 0 0/18px 18px round; }
    .hero:after { position:absolute; left:0; right:0; bottom:0; }
    .receipt { position:relative; overflow:hidden; padding:20px; }
    .receipt:before { margin:-20px -20px 18px; border-top:0; }
    h1 { font-size:1.35rem; line-height:1.3; margin:0 0 4px; }
    h2 { font-size:1.05rem; margin:0 0 8px; }
    a { color:#0f6e4f; }
    .muted { color:#5b6661; font-size:.9rem; }
    .brand { font-weight:700; color:#0f6e4f; font-size:1.2rem; }
    .big { font-size:1.9rem; line-height:1.3; font-weight:700; }
    .due, .error { color:#b42318; }
    .error { font-size:.9rem; margin-top:4px; }
    .row { display:flex; justify-content:space-between; gap:12px; padding:10px 0; border-bottom:1px solid #e9edea; }
    .row:last-child { border-bottom:0; }
    .row > :last-child:not(:first-child) { text-align:right; }
    .amount { white-space:nowrap; }
    .btn { display:block; width:100%; margin-top:14px; background:#0f6e4f; color:#fff; border:0; border-radius:14px; padding:14px; font:inherit; font-weight:600; text-align:center; text-decoration:none; cursor:pointer; }
    .btn:hover { background:#0a5139; }
    .btn.light { background:#dff0e7; color:#0a3b2c; }
    .ok { background:#dff0e7; color:#0a3b2c; border-radius:14px; padding:12px 14px; font-weight:600; margin-bottom:12px; }
    .note, .warn { background:#fbeed3; color:#4a3508; border-radius:14px; padding:12px 14px; margin-bottom:12px; }
    .card > .ok:last-child, .card > .warn:last-child { margin-bottom:0; }
    .pill { font-size:.8rem; font-weight:600; border-radius:999px; padding:2px 10px; white-space:nowrap; align-self:flex-start; background:#fbeed3; color:#6b4a06; }
    .pill.done, .pill.s-done { background:#dff0e7; color:#0a5139; }
    .pill.s-open { background:#fde4e1; color:#b42318; }
    label { display:block; font-weight:600; margin:14px 0 6px; }
    input, select, textarea { width:100%; font:inherit; color:inherit; padding:12px; border:1px solid #cfd7d2; border-radius:14px; background:#fff; }
    input:focus, select:focus, textarea:focus { outline:2px solid #0f6e4f; outline-offset:-1px; border-color:#0f6e4f; }
    a:focus-visible, .btn:focus-visible, summary:focus-visible { outline:3px solid #d9a94a; outline-offset:2px; }
    input[type=checkbox] { width:20px; height:20px; padding:0; vertical-align:-4px; accent-color:#0f6e4f; }
    textarea { min-height:90px; resize:vertical; }
    details summary { cursor:pointer; color:#0f6e4f; font-weight:600; margin-top:8px; }
    .hp { position:absolute; left:-9999px; }
    .links { text-align:center; margin:16px 0; }
    .links a { display:inline-block; padding:6px; }
    .link { background:none; border:0; color:#5b6661; text-decoration:underline; font:inherit; font-size:.85rem; cursor:pointer; padding:6px; }
    /* Receipts and deposit statements share their body with the PDFs. */
    .head { display:flex; justify-content:space-between; gap:12px; }
    .strong { font-weight:700; }
    .right { text-align:right; }
    .center { text-align:center; }
    .receipt .amount { font-size:2rem; font-weight:700; text-align:center; margin:20px 0 4px; }
    table { width:100%; border-collapse:collapse; margin-top:16px; }
    th, td { padding:9px 0; border-bottom:1px solid #e9edea; text-align:left; vertical-align:top; }
    td.right, th.right { text-align:right; }
    .details th { color:#5b6661; font-weight:400; width:40%; padding-right:10px; }
    .lines th { color:#5b6661; font-weight:600; font-size:.9rem; }
    .total td { font-weight:700; border-bottom:0; }
    .receipt .note { margin:16px 0 0; }
    .footer { margin-top:20px; text-align:center; }
</style>
