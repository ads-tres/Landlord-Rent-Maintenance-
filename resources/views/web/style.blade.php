{{-- The look of every public page, the same as the app's. Most are opened from an SMS on a basic
     phone: no scripts, no web fonts, no outside requests, everything inline and small. --}}
<meta name="theme-color" content="#ffffff">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 34 34'%3E%3Crect width='34' height='34' rx='10' fill='%231b55f0'/%3E%3Crect x='7' y='7' width='8.5' height='8.5' rx='2.2' fill='%23fff'/%3E%3Crect x='18.5' y='7' width='8.5' height='8.5' rx='2.2' fill='%23fff'/%3E%3Crect x='7' y='18.5' width='8.5' height='8.5' rx='2.2' fill='%23fff'/%3E%3Crect x='18.5' y='18.5' width='8.5' height='8.5' rx='2.2' fill='%23ff8b4e'/%3E%3C/svg%3E">
<style>
    * { box-sizing:border-box; }
    body { margin:0; background:#fff; color:#17171f; font-family:"Noto Sans Ethiopic","Nyala","Abyssinica SIL",system-ui,sans-serif; line-height:1.5; overflow-wrap:break-word; }
    .wrap { max-width:520px; margin:0 auto; padding:20px; }
    .card { border:1px solid #e6e6ec; border-radius:16px; padding:18px; margin-bottom:14px; }
    .bar { display:flex; align-items:center; gap:10px; font-weight:600; font-size:1.1rem; color:inherit; text-decoration:none; }
    .bar svg { width:34px; height:34px; flex:none; }
    .wrap > .bar { margin:0 0 20px; }
    /* A drawn building under a blue sky, and the page rising over its foot. */
    .hero { margin:-20px -20px 20px; }
    .sky { position:relative; overflow:hidden; background:#d3e4ff; padding:20px 20px 0; }
    .sky:after { content:""; position:absolute; left:0; right:0; bottom:-1px; height:24px; background:#fff; border-radius:24px 24px 0 0; }
    .scene { display:block; width:100%; height:200px; margin-top:4px; overflow:visible; }
    .hero h1, .hero > .muted { margin-left:20px; margin-right:20px; }
    h1 { font-size:1.6rem; line-height:1.25; font-weight:600; letter-spacing:-.01em; margin:4px 0 6px; }
    h2 { font-size:1.15rem; font-weight:600; margin:0 0 8px; }
    a { color:#1b55f0; }
    strong { font-weight:600; }
    .muted { color:#5e5e6b; font-size:.9rem; }
    .big { font-size:2rem; line-height:1.3; font-weight:600; letter-spacing:-.01em; }
    .due, .error { color:#b53d0a; }
    .error { font-size:.9rem; margin-top:4px; }
    .row { display:flex; justify-content:space-between; gap:12px; padding:12px 0; border-bottom:1px solid #e6e6ec; }
    .row:last-child { border-bottom:0; padding-bottom:0; }
    .row > :last-child:not(:first-child) { text-align:right; }
    .amount { white-space:nowrap; }
    .btn { display:block; width:100%; margin-top:14px; background:#1b55f0; color:#fff; border:1px solid #1b55f0; border-radius:12px; padding:14px; font:inherit; font-weight:600; text-align:center; text-decoration:none; cursor:pointer; }
    .btn:hover { background:#1546cc; }
    .btn.light { background:#fff; color:#17171f; border-color:#17171f; }
    .btn.light:hover { background:#f5f6f9; }
    .ok { background:#e1f5ec; color:#0b5a41; border-radius:12px; padding:12px 14px; font-weight:600; margin-bottom:14px; }
    .note, .warn { background:#ffede3; color:#8f2f06; border-radius:12px; padding:12px 14px; margin-bottom:14px; }
    .card > .ok:last-child, .card > .warn:last-child { margin-bottom:0; }
    .pill { font-size:.8rem; font-weight:600; border-radius:6px; padding:2px 8px; white-space:nowrap; align-self:flex-start; background:#eaf1ff; color:#123a9e; }
    .pill.done, .pill.s-done { background:#e1f5ec; color:#0b5a41; }
    .pill.s-open { background:#ffede3; color:#8f2f06; }
    label { display:block; font-weight:600; margin:16px 0 6px; }
    input, select, textarea { width:100%; font:inherit; color:inherit; padding:13px 14px; border:1px solid #8b8b98; border-radius:14px; background:#fff; }
    input:focus, select:focus, textarea:focus { outline:2px solid #1b55f0; outline-offset:-1px; border-color:#1b55f0; }
    a:focus-visible, .btn:focus-visible, .link:focus-visible, summary:focus-visible { outline:3px solid #17171f; outline-offset:2px; }
    input[type=checkbox] { width:20px; height:20px; padding:0; vertical-align:-4px; accent-color:#1b55f0; }
    textarea { min-height:90px; resize:vertical; }
    details summary { cursor:pointer; color:#1b55f0; font-weight:600; margin-top:12px; }
    .hp { position:absolute; left:-9999px; }
    .links { text-align:center; margin:16px 0; }
    .links a { display:inline-block; padding:6px; }
    .link { background:none; border:0; color:#5e5e6b; text-decoration:underline; font:inherit; font-size:.85rem; cursor:pointer; padding:6px; }
    /* Receipts and deposit statements share their body with the PDFs. */
    .receipt { background:#f5f6f9; border-radius:24px; padding:22px; margin-bottom:14px; }
    .head { display:flex; justify-content:space-between; gap:12px; }
    .brand { font-weight:600; font-size:1.2rem; }
    .strong { font-weight:600; }
    .right { text-align:right; }
    .from { margin-top:22px; }
    .receipt .amount { font-size:2.2rem; line-height:1.3; font-weight:600; letter-spacing:-.01em; }
    table { width:100%; border-collapse:collapse; margin-top:18px; }
    th, td { padding:12px 0; border-bottom:1px solid #e0e1e8; text-align:left; vertical-align:top; }
    td.right, th.right { text-align:right; white-space:nowrap; padding-left:12px; }
    /* Torn off like a paper receipt. */
    .details { border-top:2px dashed #c9c9d2; }
    .details th { color:#5e5e6b; font-weight:400; width:40%; padding-right:10px; }
    .details td { font-weight:600; text-align:right; }
    .lines th { color:#5e5e6b; font-weight:400; font-size:.9rem; }
    .total td { font-weight:600; border-bottom:0; }
    .receipt .note { margin:16px 0 0; }
    .footer { margin:20px 0 0; text-align:center; }
</style>
