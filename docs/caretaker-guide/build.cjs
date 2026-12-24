// Builds the one-page Amharic caretaker guide (PNG for Telegram, PDF for printing):
//   node build.cjs <output folder> [landlord's or help phone]
// Pictures are 390x844 app screens; marker positions use the same units.
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path');
const [out = '.', phone = ''] = process.argv.slice(2);
const W = 1080, H = 1920;

const shot = (name, [a, b], marks) => {
  const k = 400 / 390, img = fs.readFileSync(path.join(__dirname, 'pictures', name + '.png')).toString('base64');
  return `<div class="shot" style="height:${(b - a) * k}px"><img style="top:${-a * k}px" src="data:image/png;base64,${img}">${marks
    .map(([n, x, y]) => `<b class="mark" style="left:${x * k}px;top:${(y - a) * k}px">${n}</b>`).join('')}</div>`;
};
const part = (title, steps, pic, tips = []) => `<div class="part"><div><h2>${title}</h2><ol>${steps.map((s) => `<li>${s}</li>`).join('')}</ol>${tips.map((t) => `<p class="tip">${t}</p>`).join('')}</div>${pic}</div>`;

const html = `<!doctype html><html lang="am"><meta charset="utf-8"><title>ኪራይ፦ የጠባቂዎች መመሪያ</title><style>
@page{size:${W}px ${H}px;margin:0}*{box-sizing:border-box;margin:0;padding:0}
body{width:${W}px;height:${H}px;overflow:hidden;font-family:"Noto Sans Ethiopic",sans-serif;color:#14211b;background:#f4f6f4;font-size:30px;line-height:1.45;display:flex;flex-direction:column}
header{background:linear-gradient(140deg,#0f6348,#0a3b2c 62%);color:#fff;padding:34px 56px 30px;border-bottom:4px solid #d9a94a}
h1{font-size:54px;line-height:1.25}header p{font-size:31px;color:#cfe0d8}
main{flex:1;padding:24px 56px 0;display:flex;flex-direction:column;gap:20px}
.part{display:grid;grid-template-columns:1fr 400px;gap:36px;align-items:start}
h2{font-size:38px;line-height:1.3;color:#0f6e4f;margin-bottom:12px}q{quotes:none;font-weight:700}
ol{list-style:none;counter-reset:n}ol li{counter-increment:n;position:relative;padding-left:58px;margin-bottom:12px}
ol li:before{content:counter(n);position:absolute;left:0;top:1px}ol li:before,.mark{width:42px;height:42px;border-radius:50%;background:#c2410c;color:#fff;font:700 25px/42px sans-serif;text-align:center}
.mark{position:absolute;transform:translate(-50%,-50%);box-shadow:0 0 0 4px #fff}
.shot{position:relative;width:400px;overflow:hidden;border-radius:20px;outline:2px solid #b9c4be;background:#fff}.shot img{position:absolute;left:0;width:400px}
.tip{background:#e2f1e9;border-radius:18px;padding:14px 20px;font-size:27px;margin-top:12px}
.login{background:#fff;border-radius:22px;padding:16px 30px}
.rules{display:grid;grid-template-columns:1fr 1fr;gap:22px}.rules div{border-radius:22px;padding:22px 28px;font-size:28px}
.rules h2{font-size:32px;margin-bottom:6px}.rules ul{list-style:none}.rules li{padding-left:28px;position:relative;margin-bottom:6px}.rules li:before{content:"•";position:absolute;left:4px}
.do{background:#e2f1e9}.no{background:#fdf0e2}.no h2{color:#a8380a}
footer{background:#0a3b2c;color:#fff;font-size:32px;font-weight:700;padding:22px 56px;margin-top:20px}
</style><body><header><h1>ኪራይ፦ የጠባቂዎች መመሪያ</h1><p>ክፍያና ጥገና በስልክዎ ይመዝግቡ</p></header><main>
<div class="login"><h2>መጀመሪያ ይግቡ</h2>አከራዩ ሲያክሉዎት SMS ይደርስዎታል። መተግበሪያውን ከፍተው በዚያው ስልክ ቁጥር ይግቡ። በSMS የሚደርስዎትን ባለ 6 አሃዝ ኮድ ያስገቡ።</div>
${part('ኪራይ ሲቀበሉ', [
    'ከታች <q>ኪራይ</q>፣ ከዚያ የከፈሉትን ተከራይ ይንኩ።',
    'የተከፈለውን መጠን ያስገቡ።',
    'የክፍያ ዘዴውን ይምረጡ።',
    'አረጋግጠው <q>ክፍያ መዝግብ</q> ይንኩ። ተከራዩ ደረሰኝ ይደርሳቸዋል።',
  ], shot('paynew', [68, 722], [[2, 300, 212], [3, 215, 337], [4, 345, 683]]), [
    'የቴሌብር ወይም የባንክ SMS ካለዎት <q>የክፍያ SMS ይለጥፉ</q> ይንኩ፤ ቅጹ በራሱ ይሞላል።',
    'ያልከፈለ ተከራይ ለማስታወስ፦ <q>መነሻ</q> → <q>የዘገዩ ተከራዮች</q> → <q>ወዳጃዊ ማስታወሻ</q>።',
  ])}
${part('ጥገና ሲኖር', [
    'ከታች <q>ጥገና</q> ይንኩ። አዲስ ከሆነ <q>ጥገና መዝግብ</q> ይንኩ።',
    'ጥገናውን ከፍተው ፎቶ ይጨምሩ።',
    'ሲያልቅ <q>ተጠናቋል በል</q> ይንኩ።',
  ], shot('repair', [60, 412], [[2, 240, 314], [3, 345, 376]]))}
<div class="rules"><div class="do"><h2>ያስታውሱ</h2><ul><li>ገንዘብ ሲቀበሉ ወዲያው ይመዝግቡ። ኢንተርኔት ባይኖርም ይቻላል።</li><li>ከተሳሳቱ ወዲያው ለአከራዩ ይንገሩ። የተመዘገበ ክፍያ መሰረዝ የሚችሉት አከራዩ ብቻ ናቸው።</li></ul></div>
<div class="no"><h2>አያድርጉ</h2><ul><li>የመግቢያ ኮድዎን ለማንም አይንገሩ።</li><li>የተከራዮችን ስልክ ቁጥርና መረጃ ለሌላ ሰው አይስጡ።</li><li>ክፍያው መፈጸሙን ሳያረጋግጡ አይመዝግቡ።</li></ul></div></div>
</main><footer>እገዛ ይፈልጋሉ? ይደውሉ፦ ${phone || '____________________'}</footer></body></html>`;

(async () => {
  const b = await chromium.launch(), p = await b.newPage({ viewport: { width: W, height: H } });
  await p.setContent(html);
  await p.evaluate(() => document.fonts.ready);
  const over = await p.evaluate(() => document.body.scrollHeight - document.body.clientHeight);
  if (over > 0) console.error('Too long by', over, 'px');
  await p.screenshot({ path: path.join(out, 'kiray-caretaker-guide-am.png') });
  await p.pdf({ path: path.join(out, 'Kiray caretaker guide (Amharic).pdf'), width: W + 'px', height: H + 'px', printBackground: true });
  await b.close();
})();
