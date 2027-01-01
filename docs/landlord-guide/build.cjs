// Builds the Amharic landlord guide (PDF, phone-shaped pages): node build.cjs <output folder> [help phone]
// Pictures are 390x844 app screens; marker positions use the same units.
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path');
const [out = '.', phone = ''] = process.argv.slice(2);

const mark = 'data:image/svg+xml;base64,' + fs.readFileSync(path.join(__dirname, '../../resources/images/mark.svg')).toString('base64');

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
    shot('login', [170, 690], [[1, 345, 545], [2, 345, 612]], 60),
    tip('ኮዱን ለማንም አይንገሩ። እኛም በፍጹም አንጠይቅዎትም።')],
  ['ከዝርዝሩ ይጀምሩ', steps('ለመጀመሪያ ጊዜ ሲገቡ በ<q>መነሻ</q> ገጽ <q>እንጀምር</q> ይንኩ።', 'እርምጃዎቹን ከ1 እስከ 7 በቅደም ተከተል ይንኩ። የጨረሱት አረንጓዴ ምልክት ያገኛል።'),
    shot('setup', [0, 800], [[2, 345, 181]], 52),
    tip('ሌላ ክፍል፣ ተከራይ ወይም ውል ለመጨመር ያንኑ እርምጃ እንደገና ይንኩ። የሚቀጥሉት ገጾች እያንዳንዱን እርምጃ ያብራራሉ።')],
  ['ንብረትና ቤቶችን ይመዝግቡ', steps('ከታች <q>ቤቶች</q>፣ ከዚያ <q>ንብረት ጨምር</q> ይንኩ። የግቢውን ስምና አድራሻ ያስገቡ። ሌላ ንብረት ለመጨመር ከላይ <q>+</q> ይንኩ።', 'በንብረቱ ገጽ <q>ቤት ጨምር</q> ይንኩ። የሚያከራዩትን እያንዳንዱን ክፍል ወይም ቤት ለየብቻ ይመዝግቡ።', 'ብዙ ክፍሎች ካሉ <q>አስቀምጥና ሌላ ጨምር</q> ይንኩ። ሲጨርሱ <q>ጨርሻለሁ</q> ይንኩ።'),
    `<div class="col">${shot('propnew', [385, 765], [[1, 345, 520]], 50)}${shot('unitnew', [375, 765], [[2, 345, 502], [3, 345, 664]], 50)}</div>`],
  ['ተከራይ ይጨምሩ', steps('በ<q>መነሻ</q> ገጽ ከላይ <q>ተከራይ ይፈልጉ</q>፣ ከዚያ <q>ተከራይ ጨምር</q> ይንኩ። ስምና ስልክ ቁጥር ያስገቡ።', 'የግላዊነት ማሳሰቢያውን ለተከራዩ ያንብቡላቸው፤ ከዚያ ሳጥኑን ይንኩ።', '<q>አስቀምጥ</q> ይንኩ።'),
    shot('tenantnew', [20, 740], [[1, 345, 131], [2, 345, 597], [3, 345, 692]], 57)],
  ['ውል ይፍጠሩ', steps('በ<q>ቤቶች</q> ገጽ <q>ባዶ</q> የሚለውን ቤት ይንኩ፤ <q>ውል ፍጠር</q> ይምረጡ። ከዚያ ተከራዩን ይምረጡ።', 'ቀኖቹን፣ ወርሃዊ ኪራዩን፣ ማስያዣውንና ኪራይ የሚከፈልበትን ቀን ያስገቡ።', 'የቤቱን ሁኔታ ይጻፉ፤ ከዚያ <q>ውል ፍጠር</q> ይንኩ።'),
    shot('leaseform', [80, 740], [[1, 285, 133], [2, 172, 354], [3, 345, 695]], 46),
    tip('ውሉ ቀደም ብሎ የጀመረ ከሆነ <q>ኪራይ የተከፈለው እስከ</q> የሚለውን ይምረጡ፤ የተከፈሉት ወራት እንደ ዕዳ አይቆጠሩም። የማብቂያ ቀኑ ገና የሚመጣ ቀን መሆኑን ያረጋግጡ። ከውሉ ገጽ <q>የውል PDF</q> አትመው መፈራረም ይችላሉ።')],
  ['ክፍያ ይመዝግቡ', steps('ከታች <q>ክፍያዎች</q>፣ ከዚያ የከፈሉትን ተከራይ ይንኩ። የቴሌብር ወይም የባንክ SMS ካለዎት ከተከራዩ ስም አጠገብ ያለውን የመለጠፊያ ምልክት ይንኩ፤ ቅጹ በራሱ ይሞላል።', 'ካልሆነ መጠኑንና የክፍያ ዘዴውን ይምረጡ።', 'ሁሉንም አረጋግጠው ከታች <q>መዝግብ</q> የሚለውን ይንኩ። ተከራዩ ደረሰኝ ይደርሳቸዋል።'),
    shot('paynew', [90, 844], [[1, 290, 134], [2, 372, 454], [3, 345, 806]], 41),
    tip('ኢንተርኔት ባይኖርም ይመዝግቡ። ግንኙነት ሲመለስ በራሱ ይላካል። እስኪላክ ድረስ ከመተግበሪያው አይውጡ (<q>ውጣ</q> አይንኩ)።')],
  ['ማን አልከፈለም?', steps('ከታች <q>ክፍያዎች</q> ይንኩ። <q>የዘገየ</q> የሚለው ቀኑ ያለፈበት ኪራይ ነው።', 'ለማስታወስ በ<q>መነሻ</q> ገጽ ከተከራዩ ስም በታች <q>አስታውስ</q> ይንኩ። መጀመሪያ <q>ወዳጃዊ ማስታወሻ</q> ይላኩ።', 'አሁንም ካልከፈሉ <q>ጠንካራ ማሳሰቢያ</q> ይላኩ።'),
    `<div class="row">${shot('rent', [100, 600], [[1, 288, 353]], 46)}${shot('arrear', [80, 580], [[2, 345, 365], [3, 345, 421]], 46)}</div>`,
    tip('መተግበሪያው ከክፍያ ቀኑ 3 ቀን በፊትና በዕለቱ ለተከራዮች በራሱ ያስታውሳል።')],
  ['ጥገና ይከታተሉ', steps('ከታች <q>ጥገና</q> ይንኩ። ተከራዮች ያሳወቁትና እርስዎ የመዘገቡት እዚህ ይታያል።', 'ጥገናውን ከፍተው ማስታወሻ ወይም ፎቶ ይጨምሩ። ሲያልቅ <q>ተጠናቋል በል</q> ይንኩ።'),
    `<div class="row">${shot('repairs', [0, 440], [[1, 250, 177]], 46)}${shot('repair', [0, 440], [[2, 345, 394]], 46)}</div>`],
  ['ውሉ ሲያበቃ', steps('ውሉ ሊያበቃ ሲቃረብ በውሉ ገጽ ላይ <q>ውል ያድሱ</q> የሚል ማሳሰቢያ ይታያል። ተከራዩ የሚቆዩ ከሆነ <q>አድስ</q> ይንኩ።', 'አዲሱን ማብቂያ ቀንና ኪራይ ያረጋግጡ፤ ከዚያ <q>አድስ</q> ይንኩ።'),
    `<div class="row">${shot('leaseend', [0, 560], [[1, 350, 502]], 46)}${shot('renew', [284, 844], [[2, 345, 794]], 46)}</div>`,
    tip('<b>ያስታውሱ፦</b> የውሉ ጊዜ ካለፈ በኋላ እስኪያድሱት ድረስ አዲስ ኪራይ አይጠየቅም። ተከራዩ ከለቀቁ በውሉ ገጽ ከላይ ባለው ⋮ ውስጥ <q>ቤት መልቀቅ</q> ይምረጡ።')],
  ['ተከራዩ የሚያየው', steps('ተከራዩ መተግበሪያ አያስፈልጋቸውም። ከውሉ ገጽ <q>የተከራይ ገጽ</q> ሊንኩን ይላኩላቸው።', 'በዚያ ገጽ ቀሪ ሂሳባቸውን፣ ደረሰኞቻቸውን ያያሉ፤ ጥገናም ያሳውቃሉ።'),
    shot('portal', [0, 760], [], 56),
    tip('ሊንኩ የግል ነው። ለተከራዩ ብቻ ይላኩ።')],
];

const html = `<!doctype html><html lang="am"><meta charset="utf-8"><title>ኪራይ፦ የአከራዮች መመሪያ</title><style>
@page{size:108mm 192mm;margin:0}*{box-sizing:border-box}body{margin:0;font-family:"Noto Sans Ethiopic",sans-serif;color:#17171f;font-size:12.5pt;line-height:1.5}
section{width:108mm;height:192mm;padding:9mm 7mm 11mm;position:relative;overflow:hidden;break-after:page;display:flex;flex-direction:column;background:#fff}
section:last-child{break-after:auto}h1{font-size:30pt;line-height:1.2;margin:0}h2{font-size:19pt;line-height:1.3;margin:0 0 3mm;color:#1b55f0}
ol{margin:0 0 4mm;padding:0;list-style:none;counter-reset:n}li{counter-increment:n;position:relative;padding-left:9mm;margin-bottom:2mm}
li:before{content:counter(n);position:absolute;left:0;top:.6mm}li:before,.mark{width:6mm;height:6mm;border-radius:50%;background:#c2410c;color:#fff;font:700 10.5pt/6mm sans-serif;text-align:center}
.mark{position:absolute;transform:translate(-50%,-50%);box-shadow:0 0 0 .6mm #fff}q{quotes:none;font-weight:700}
.shot{position:relative;overflow:hidden;border-radius:3mm;outline:.35mm solid #c9c9d2;margin:0 auto;flex:none}.shot img{position:absolute;left:0}
.row{display:flex;gap:2mm}.col{display:flex;flex-direction:column;gap:3mm}
.tip{background:#eaf1ff;border-radius:3mm;padding:2.5mm 3.5mm;margin:auto 0 0;font-size:11.5pt}
.no{position:absolute;bottom:4mm;right:7mm;font-size:9pt;color:#5e5e6b}
.cover{background:#d3e4ff}.cover h1{display:flex;align-items:center;gap:3.5mm}.cover h1 img{width:12mm}.cover p{font-size:14pt;margin:3mm 0 6mm}.cover .shot{outline:none}
.list li{padding-left:7mm}.list li:before{content:"✓";background:none;color:#0a7150;font-size:13pt;left:0;width:5mm}.help{font-size:13pt}
</style><body><section class="cover"><h1><img src="${mark}">ኪራይ</h1><p>የአከራዮች መመሪያ<br>ኪራይ፣ ደረሰኝና ጥገና በአንድ ቦታ</p>${shot('home', [0, 844], [], 62)}</section>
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
