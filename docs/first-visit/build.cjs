// Builds the one-page A4 sheet for the first visit to a pilot landlord (PDF and PNG): node build.cjs <output folder>
const { chromium } = require('playwright');
const path = require('path');
const out = process.argv[2] || '.';
const ticks = (...a) => `<ul>${a.map((t) => `<li>${t}</li>`).join('')}</ul>`;
const ask = (...a) => `<table>${a.map(([am, en]) => `<tr><td><b lang="am">${am}</b><i>${en}</i></td><td class="line"></td></tr>`).join('')}</table>`;

const html = `<!doctype html><html lang="en"><meta charset="utf-8"><title>Kiray: first visit sheet</title><style>
@page{size:A4;margin:0}*{box-sizing:border-box;margin:0;padding:0}
body{width:210mm;height:297mm;overflow:hidden;font:10.4pt/1.42 Inter,"Noto Sans Ethiopic",sans-serif;color:#14211b;display:flex;flex-direction:column}
header{border-bottom:.6mm solid #0f6e4f;margin:9mm 13mm 0;padding-bottom:3mm;display:flex;justify-content:space-between;align-items:end}
h1{font-size:19pt;line-height:1.2;color:#0f6e4f}header p{color:#4d5853}
main{flex:1;padding:4mm 13mm 0;display:flex;flex-direction:column;gap:3.6mm}
.fields{display:grid;grid-template-columns:1.6fr 1fr 1fr;gap:5mm}.fields div{border-bottom:.25mm solid #7b8781;height:8mm;display:flex;align-items:end;color:#4d5853;font-size:9.4pt;padding-bottom:.6mm}
.two{display:grid;grid-template-columns:1fr 1fr;gap:7mm}
h2{font-size:12.5pt;color:#0f6e4f;margin-bottom:1.2mm}h2 span{font-weight:400;font-size:9.6pt;color:#4d5853}
ul{list-style:none}li{position:relative;padding-left:6.5mm;margin-bottom:1.1mm}li:before{content:"";position:absolute;left:0;top:.7mm;width:3.7mm;height:3.7mm;border:.35mm solid #0f6e4f;border-radius:.7mm}
.say{background:#e7f3ed;border-radius:2mm;padding:2.4mm 3.5mm}
table{width:100%;border-collapse:collapse}td{border-bottom:.25mm solid #b9c4be;padding:1.3mm 0;vertical-align:top}td:first-child{width:58%;padding-right:4mm}td b,td i{display:block}td b{font-weight:600}td i{font-style:normal;color:#4d5853;font-size:9.2pt}
.stuck{border:.25mm solid #7b8781;border-radius:2mm;height:19mm;padding:1.6mm 3mm;color:#4d5853;font-size:9.4pt}
footer{margin:3mm 13mm 8mm;background:#fdf0e2;border-radius:2mm;padding:2.4mm 3.5mm}
</style><body><header><div><h1>First visit to a landlord</h1><p>About one hour. Let them hold the phone and do the tapping.</p></div><p>Kiray pilot</p></header><main>
<div class="fields"><div>Landlord</div><div>Date</div><div>Number of homes</div></div>
<div class="two"><section><h2>Before you go</h2>${ticks(
    'Create their account in the admin panel',
    'Agree a day just before rent is due',
    'Ask them to have their lease papers and rent notebook ready',
    'Send the app and the Amharic guide to your own Telegram')}</section>
<section><h2>Bring</h2>${ticks(
    'Your phone, charged, with mobile data to share',
    'A power bank',
    'This sheet and a pen',
    'A printed caretaker guide, if they have a caretaker')}</section></div>
<section><h2>Do together <span>in this order</span></h2>${ticks(
    'Install the app and log in with <b>their own</b> phone number',
    'Add one home, one tenant and one lease. Read the privacy notice aloud; they must read it to every tenant.',
    'Record one real payment, and check that the tenant got the receipt',
    'Ask them to add the next home <b>alone</b>. Watch quietly, and write below where they stop.',
    'Add their caretaker, if they have one, and give them the caretaker guide',
    'Send the Amharic guide in a private Telegram chat, and save your help number in their phone')}
</section><div class="stuck">Where they stopped or asked for help</div>
<section><h2>Ask <span>and listen; don’t explain or defend the app</span></h2>${ask(
    ['እስካሁን ኪራይን እንዴት ነው የሚመዘግቡት?', 'How have you been recording rent until now?'],
    ['ኪራይ የሚቀበሉት በቴሌብር፣ በባንክ ወይስ በጥሬ ገንዘብ?', 'How do you receive rent: Telebirr, bank or cash?'],
    ['ኪራይ ሲዘገይ ምን ያደርጋሉ?', 'What do you do when rent is late?'],
    ['ዛሬ ካየነው ውስጥ ግልጽ ያልሆነ ነገር አለ?', 'Was anything we did today unclear?'])}</section>
<section><h2>Before you leave</h2>${ticks(
    'Ask for 3 to 5 real payment SMS. Hide names, phone, account and reference numbers first.',
    'Agree the day of your first call, within 3 days. Date: ____________________')}</section>
<section class="say"><b lang="am">ነጻ ሙከራው ለ8 ሳምንት ነው። ችግር ሲያጋጥምዎት በማንኛውም ጊዜ ይደውሉልኝ።</b><br>Say this before you go: “The free trial is 8 weeks. If you have any problem, call me any time.”</section>
</main><footer><b>Keep tenants private.</b> Don’t write tenants’ names, phone or ID numbers on this sheet. Don’t ask for the landlord’s login code. Delete any photo of their notebook after use.</footer></body></html>`;

(async () => {
  const b = await chromium.launch(), p = await b.newPage({ viewport: { width: 794, height: 1123 }, deviceScaleFactor: 2 });
  await p.setContent(html);
  await p.evaluate(() => document.fonts.ready);
  const over = await p.evaluate(() => document.body.scrollHeight - document.body.clientHeight);
  if (over > 0) console.error('Too long by', over, 'px');
  await p.screenshot({ path: path.join(out, 'kiray-first-visit.png') });
  await p.pdf({ path: path.join(out, 'Kiray first visit sheet.pdf'), preferCSSPageSize: true, printBackground: true });
  await b.close();
})();
