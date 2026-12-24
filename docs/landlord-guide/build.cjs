// Builds the Amharic landlord guide (PDF, phone-shaped pages): node build.cjs <output folder> [help phone]
// Pictures are 390x844 app screens; marker positions use the same units.
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path');
const [out = '.', phone = ''] = process.argv.slice(2);

// shot(picture, [top, bottom], [[number, x, y], ...], width in mm)
const shot = (name, [a, b], marks = [], w = 64) => {
  const k = w / 390, img = fs.readFileSync(path.join(__dirname, 'pictures', name + '.png')).toString('base64');
  return `<div class="shot" style="width:${w}mm;height:${(b - a) * k}mm"><img style="width:${w}mm;top:${-a * k}mm" src="data:image/png;base64,${img}">${marks
    .map(([n, x, y]) => `<b class="mark" style="left:${x * k}mm;top:${(y - a) * k}mm">${n}</b>`).join('')}</div>`;
};
const steps = (...s) => `<ol>${s.map((t) => `<li>${t}</li>`).join('')}</ol>`;
const tip = (t) => `<p class="tip">${t}</p>`;

const pages = [
  ['ይግቡ', steps('ስልክ ቁጥርዎን ያስገቡ።', '<q>ኮድ ላክ</q> ይንኩ። ባለ 6 አሃዝ ኮድ በSMS ይደርስዎታል፤ ያስገቡት።'),
    shot('login', [60, 450], [[1, 345, 338], [2, 345, 408]], 74),
    tip('ኮዱን ለማንም አይንገሩ። እኛም በፍጹም አንጠይቅዎትም።')],
  ['ከዝርዝሩ ይጀምሩ', steps('ለመጀመሪያ ጊዜ ሲገቡ በ<q>መነሻ</q> ገጽ <q>እንጀምር</q> ይንኩ።', 'እርምጃዎቹን ከ1 እስከ 7 በቅደም ተከተል ይንኩ። የጨረሱት አረንጓዴ ምልክት ያገኛል።'),
    shot('setup', [0, 800], [[2, 345, 151]], 52),
    tip('ሌላ ክፍል፣ ተከራይ ወይም ውል ለመጨመር ያንኑ እርምጃ እንደገና ይንኩ። የሚቀጥሉት ገጾች እያንዳንዱን እርምጃ ያብራራሉ።')],
  ['ንብረትና ቤቶችን ይመዝግቡ', steps('ከታች <q>ንብረቶች</q>፣ ከዚያ <q>ንብረት ጨምር</q> ይንኩ። የግቢውን ስምና አድራሻ ያስገቡ።', 'ንብረቱን ከፍተው <q>ቤት ጨምር</q> ይንኩ። የሚያከራዩትን እያንዳንዱን ክፍል ወይም ቤት ለየብቻ ይመዝግቡ።', 'ብዙ ክፍሎች ካሉ <q>አስቀምጥና ሌላ ጨምር</q> ይንኩ። ሲጨርሱ <q>ጨርሻለሁ</q> ይንኩ።'),
    `<div class="col">${shot('propnew', [405, 765], [[1, 345, 536]], 54)}${shot('unitnew', [440, 755], [[2, 345, 520], [3, 345, 668]], 54)}</div>`],
  ['ተከራይ ይጨምሩ', steps('ከታች <q>ተከራዮች</q>፣ ከዚያ <q>ተከራይ ጨምር</q> ይንኩ። ስምና ስልክ ቁጥር ያስገቡ።', 'የግላዊነት ማሳሰቢያውን ለተከራዩ ያንብቡላቸው፤ ከዚያ ሳጥኑን ይንኩ።', '<q>አስቀምጥ</q> ይንኩ።'),
    shot('tenantnew', [0, 645], [[1, 345, 96], [2, 345, 517], [3, 345, 604]], 66)],
  ['ውል ይፍጠሩ', steps('ንብረቱን ከፍተው <q>ባዶ</q> የሚለውን ቤት ይንኩ፤ <q>ውል ፍጠር</q> ይምረጡ። ከዚያ ተከራዩን ይምረጡ።', 'ቀኖቹን፣ ወርሃዊ ኪራዩን፣ ማስያዣውንና ኪራይ የሚከፈልበትን ቀን ያስገቡ።', 'የቤቱን ሁኔታ ይጻፉ፤ ከዚያ <q>ውል ፍጠር</q> ይንኩ።'),
    shot('leaseform', [50, 640], [[1, 300, 96], [2, 172, 297], [3, 345, 610]], 52),
    tip('ውሉ ቀደም ብሎ የጀመረ ከሆነ <q>ኪራይ የተከፈለው እስከ</q> የሚለውን ይምረጡ፤ የተከፈሉት ወራት እንደ ዕዳ አይቆጠሩም። የማብቂያ ቀኑ ገና የሚመጣ ቀን መሆኑን ያረጋግጡ። ከውሉ ገጽ <q>የውል PDF</q> አትመው መፈራረም ይችላሉ።')],
  ['ክፍያ ይመዝግቡ', steps('ከታች <q>ኪራይ</q>፣ ከዚያ የከፈሉትን ተከራይ ይንኩ። የቴሌብር ወይም የባንክ SMS ካለዎት <q>የክፍያ SMS ይለጥፉ</q> ይንኩ፤ ቅጹ በራሱ ይሞላል።', 'ካልሆነ መጠኑንና የክፍያ ዘዴውን ይምረጡ።', 'ሁሉንም አረጋግጠው <q>ክፍያ መዝግብ</q> ይንኩ። ተከራዩ ደረሰኝ ይደርሳቸዋል።'),
    shot('paynew', [122, 710], [[1, 345, 156], [2, 372, 369], [3, 345, 683]], 57),
    tip('ኢንተርኔት ባይኖርም ይመዝግቡ። ግንኙነት ሲመለስ በራሱ ይላካል። እስኪላክ ድረስ ከመተግበሪያው አይውጡ (<q>ውጣ</q> አይንኩ)።')],
  ['ማን አልከፈለም?', steps('ከታች <q>ኪራይ</q> ይንኩ። ቀይ <q>የዘገየ</q> የሚለው ቀኑ ያለፈበት ኪራይ ነው።', 'ለማስታወስ ከ<q>መነሻ</q> ገጽ <q>የዘገዩ ተከራዮች</q> ይንኩና ተከራዩን ይምረጡ። መጀመሪያ <q>ወዳጃዊ ማስታወሻ</q> ይላኩ።', 'አሁንም ካልከፈሉ <q>ጠንካራ ማሳሰቢያ</q> ይላኩ።'),
    `<div class="row">${shot('rent', [100, 600], [[1, 262, 352]], 46)}${shot('arrear', [50, 550], [[2, 345, 224], [3, 345, 273]], 46)}</div>`,
    tip('መተግበሪያው ከክፍያ ቀኑ 3 ቀን በፊትና በዕለቱ ለተከራዮች በራሱ ያስታውሳል።')],
  ['ጥገና ይከታተሉ', steps('ከታች <q>ጥገና</q> ይንኩ። ተከራዮች ያሳወቁትና እርስዎ የመዘገቡት እዚህ ይታያል።', 'ጥገናውን ከፍተው ማስታወሻ ወይም ፎቶ ይጨምሩ። ሲያልቅ <q>ተጠናቋል በል</q> ይንኩ።'),
    `<div class="row">${shot('repairs', [0, 440], [[1, 285, 133]], 46)}${shot('repair', [0, 440], [[2, 345, 375]], 46)}</div>`],
  ['ውሉ ሲያበቃ', steps('ውሉ ሊያበቃ ሲቃረብ በውሉ ገጽ ላይ <q>ውል ያድሱ</q> የሚል ማሳሰቢያ ይታያል። ተከራዩ የሚቆዩ ከሆነ <q>አድስ</q> ይንኩ።', 'አዲሱን ማብቂያ ቀንና ኪራይ ያረጋግጡ፤ ከዚያ <q>አድስ</q> ይንኩ።'),
    `<div class="row">${shot('leaseend', [0, 560], [[1, 358, 114]], 46)}${shot('renew', [284, 844], [[2, 345, 798]], 46)}</div>`,
    tip('<b>ያስታውሱ፦</b> የውሉ ጊዜ ካለፈ በኋላ እስኪያድሱት ድረስ አዲስ ኪራይ አይጠየቅም። ተከራዩ ከለቀቁ በውሉ ገጽ ከላይ ባለው ⋮ ውስጥ <q>ቤት መልቀቅ</q> ይምረጡ።')],
  ['ተከራዩ የሚያየው', steps('ተከራዩ መተግበሪያ አያስፈልጋቸውም። ከውሉ ገጽ <q>የተከራይ ገጽ</q> ሊንኩን ይላኩላቸው።', 'በዚያ ገጽ ቀሪ ሂሳባቸውን፣ ደረሰኞቻቸውን ያያሉ፤ ጥገናም ያሳውቃሉ።'),
    shot('portal', [0, 760], [], 56),
    tip('ሊንኩ የግል ነው። ለተከራዩ ብቻ ይላኩ።')],
];

const html = `<!doctype html><html lang="am"><meta charset="utf-8"><title>ኪራይ፦ የአከራዮች መመሪያ</title><style>
@page{size:108mm 192mm;margin:0}*{box-sizing:border-box}body{margin:0;font-family:"Noto Sans Ethiopic",sans-serif;color:#1d2421;font-size:12.5pt;line-height:1.5}
section{width:108mm;height:192mm;padding:9mm 7mm 11mm;position:relative;overflow:hidden;break-after:page;display:flex;flex-direction:column;background:#fff}
section:last-child{break-after:auto}h1{font-size:30pt;line-height:1.2;margin:0;color:#fff}h2{font-size:19pt;line-height:1.3;margin:0 0 3mm;color:#0f6e4f}
ol{margin:0 0 4mm;padding:0;list-style:none;counter-reset:n}li{counter-increment:n;position:relative;padding-left:9mm;margin-bottom:2mm}
li:before{content:counter(n);position:absolute;left:0;top:.6mm}li:before,.mark{width:6mm;height:6mm;border-radius:50%;background:#c2410c;color:#fff;font:700 10.5pt/6mm sans-serif;text-align:center}
.mark{position:absolute;transform:translate(-50%,-50%);box-shadow:0 0 0 .6mm #fff}q{quotes:none;font-weight:700}
.shot{position:relative;overflow:hidden;border-radius:3mm;outline:.35mm solid #b9c4be;margin:0 auto;flex:none}.shot img{position:absolute;left:0}
.row{display:flex;gap:2mm}.col{display:flex;flex-direction:column;gap:3mm}
.tip{background:#e7f3ed;border-radius:3mm;padding:2.5mm 3.5mm;margin:auto 0 0;font-size:11.5pt}
.no{position:absolute;bottom:4mm;right:7mm;font-size:9pt;color:#5b6661}
.cover{background:linear-gradient(135deg,#0f6e4f,#0a3b2c 70%);color:#fff}.cover:after{content:"";position:absolute;left:0;right:0;bottom:0;height:5mm;border-top:.3mm solid #d9a94a;background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 10'%3E%3Cpath d='M4 1.5 7.5 5 4 8.5.5 5zM10 4l1 1-1 1-1-1z' fill='none' stroke='%23d9a94a' stroke-width='.8'/%3E%3C/svg%3E") 0 0/6mm 5mm}.cover p{font-size:14pt;margin:3mm 0 6mm}.cover .shot{outline:none}
.list li{padding-left:7mm}.list li:before{content:"✓";background:none;color:#0f6e4f;font-size:13pt;left:0;width:5mm}.help{font-size:13pt}
</style><body><section class="cover"><h1>ኪራይ</h1><p>የአከራዮች መመሪያ<br>ኪራይ፣ ደረሰኝና ጥገና በአንድ ቦታ</p>${shot('home', [0, 844], [], 62)}</section>
${pages.map(([t, ...b], i) => `<section><h2>${i + 1}. ${t}</h2>${b.join('')}<span class="no">${i + 2}</span></section>`).join('')}
<section><h2>በየወሩ የሚያደርጉት</h2><ol class="list"><li>ኪራይ ሲቀበሉ ወዲያው ይመዝግቡ።</li><li>በሳምንት አንድ ጊዜ <q>የዘገየ</q> ኪራይ ይመልከቱ።</li><li>የተከፈቱ ጥገናዎችን ይከታተሉ።</li></ol>
<h2>ጠቃሚ ምክሮች</h2><ol class="list"><li>ክፍያ የሚመዘግብ ወይም ጥገና የሚከታተል ጠባቂ ካለዎት፦ <q>ቅንብሮች</q> → <q>ቡድን</q> → <q>ጠባቂ ያክሉ</q>። ጠባቂ የተቀመጠ የመታወቂያ ቁጥር አያይም።</li><li>ቤቶቹን ከባለቤትዎ ወይም ከአጋርዎ ጋር ካስተዳደሩ፦ እዚያው <q>ሁለተኛ ባለቤት ያክሉ</q>። እያንዳንዳችሁ በራሳችሁ ስልክ ትገባላችሁ።</li><li>የመግቢያ ኮድዎን አያጋሩ።</li><li>ቋንቋና የቀን አቆጣጠር በ<q>ቅንብሮች</q> ይቀየራል።</li><li>የመረጃዎን ቅጂ ለመያዝ፦ <q>ቅንብሮች</q> → <q>መረጃዬን አውርድ</q>።</li></ol>
<div class="tip help"><b>እገዛ ይፈልጋሉ?</b><br>${phone ? `ይደውሉ፦ ${phone}` : 'ይደውሉ፦ ____________________'}</div><span class="no">${pages.length + 2}</span></section></body></html>`;

(async () => {
  const b = await chromium.launch(), p = await b.newPage();
  await p.setContent(html);
  await p.evaluate(() => document.fonts.ready);
  const over = await p.evaluate(() => [...document.querySelectorAll('section')].map((s, i) => [i + 1, s.scrollHeight - s.clientHeight]).filter((x) => x[1] > 0));
  if (over.length) console.error('Too long (page, px):', JSON.stringify(over));
  await p.pdf({ path: path.join(out, 'Kiray landlord guide (Amharic).pdf'), preferCSSPageSize: true, printBackground: true });
  await b.close();
})();
