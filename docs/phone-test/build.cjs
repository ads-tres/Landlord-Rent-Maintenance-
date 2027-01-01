// Builds the one-page A4 checklist for trying the app on a real phone (PDF): node build.cjs <output folder>
const { chromium } = require('playwright');
const path = require('path');
const out = process.argv[2] || '.';
const b = (en, am) => `<b>${en}</b> <span lang="am">(${am})</span>`;
let n = 0;
const rows = (...a) => `<table>${a.map(([todo, see]) => `<tr><td class="n">${++n}</td><td>${todo}</td><td>${see}</td><td class="box"><i></i></td></tr>`).join('')}</table>`;

const html = `<!doctype html><html lang="en"><meta charset="utf-8"><title>Kiray: phone test</title><style>
@page{size:A4;margin:0}*{box-sizing:border-box;margin:0;padding:0}
body{width:210mm;height:297mm;overflow:hidden;font:10pt/1.4 Inter,"Noto Sans Ethiopic",sans-serif;color:#17171f;display:flex;flex-direction:column}
header{border-bottom:.6mm solid #1b55f0;margin:9mm 13mm 0;padding-bottom:3mm}
h1{font-size:19pt;line-height:1.2;color:#1b55f0}header p{color:#5e5e6b}
main{flex:1;padding:3.5mm 13mm 0;display:flex;flex-direction:column;gap:3.4mm}
h2{font-size:12.5pt;color:#1b55f0;margin-bottom:.8mm}h2 span{font-weight:400;font-size:9.6pt;color:#5e5e6b}
table{width:100%;border-collapse:collapse}td{border-bottom:.25mm solid #c9c9d2;padding:1.35mm 3mm 1.35mm 0;vertical-align:top;width:50%}
td.n{width:7mm;color:#1b55f0;font-weight:600}td.box{width:7mm;padding-right:0}td.box i{display:block;width:4.6mm;height:4.6mm;border:.35mm solid #1b55f0;border-radius:.8mm}
td [lang=am]{color:#5e5e6b}
.notes{flex:1;min-height:18mm;border:.25mm solid #8b8b98;border-radius:2mm;padding:1.6mm 3mm;color:#5e5e6b;font-size:9.4pt}
footer{margin:3mm 13mm 8mm;background:#ffede3;border-radius:2mm;padding:2.4mm 3.5mm}
</style><body><header><h1>Try Kiray on a real phone</h1><p>Do the step on the left. Tick the box if you see what is on the right. If not, write the step number below and take a screenshot.</p></header><main>
<section><h2>Part 1 <span>no server needed</span></h2>${rows(
    ['Open the app file on your phone. If Android asks, allow installing from this source.', 'The blue Kiray icon with four windows appears with your other apps'],
    ['Open Kiray. Tap <b>English</b>, then <b lang="am">አማርኛ</b>.', 'All words change, and the Amharic letters look right'],
    [`Turn on airplane mode, type your number and tap ${b('Send code', 'ኮድ ላክ')}.`, 'A clear message about the connection. The app doesn’t close.'],
    ['In the phone’s own settings, make the text bigger. Open Kiray again.', 'Nothing is cut off, and you can reach every button'])}</section>
<section><h2>Part 2 <span>when the server is ready. For the “tenant”, use a second phone number you own.</span></h2>${rows(
    ['Log in with your own number.', 'The code comes by SMS. Seconds it took: ________'],
    [`Tap ${b('Get started', 'እንጀምር')}. Add a property, a room, the tenant and a lease.`, 'Each finished step gets a green tick'],
    [`On Home, tap ${b('Record payment', 'ክፍያ መዝግብ')}, choose the tenant and save a payment.`, 'The tenant’s phone gets one SMS, and its link opens the receipt'],
    ['Turn on airplane mode. Save another payment. Close the app fully and open it again.', `It says ${b('Saved on this phone', 'በዚህ ስልክ ላይ ተቀምጧል')} after saving. The payment is still waiting when you reopen.`],
    ['Turn airplane mode off. Keep the app open for two minutes.', 'The payment is sent by itself, and is in the list <b>only once</b>'],
    ['Send the tenant page from the lease. On the tenant’s phone, report a repair with a photo.', 'The repair and its photo show in your app'],
    [`Open the repair. Tap ${b('Add photo', 'ፎቶ ጨምር')} and take one with the camera.`, 'The photo is clear and the right way up'],
    ['Open the lease and share the PDF statement to your own Telegram.', 'The PDF opens, and the Amharic is easy to read'],
    [`Copy a real payment SMS. In a new payment, tap the paste icon next to the tenant’s name.`, 'The amount and reference number are filled in correctly'],
    [`Log out ${'<span lang="am">(ውጣ)</span>'} and log in again.`, 'Everything you entered is still there'])}</section>
<div class="notes">What went wrong: step number, what you saw, phone model</div>
</main><footer><b>Only you should use the test app.</b> Use made-up names, not real tenants. Uninstall it before installing the final app, or the final one won’t install.</footer></body></html>`;

(async () => {
  const br = await chromium.launch(), p = await br.newPage({ viewport: { width: 794, height: 1123 } });
  await p.setContent(html);
  await p.evaluate(() => document.fonts.ready);
  const over = await p.evaluate(() => document.body.scrollHeight - document.body.clientHeight);
  if (over > 0) console.error('Too long by', over, 'px');
  await p.pdf({ path: path.join(out, 'Kiray phone test.pdf'), preferCSSPageSize: true, printBackground: true });
  await br.close();
})();
