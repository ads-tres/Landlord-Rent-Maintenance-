// Builds the pilot invitation pictures (1080x1350, for Telegram): node build.cjs <output folder> [phone]
// Without a phone number the picture asks people to reply to the message instead.
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path');
const [out = '.', phone = ''] = process.argv.slice(2);
const png = (p) => 'data:image/png;base64,' + fs.readFileSync(path.join(__dirname, p)).toString('base64');

const text = {
  am: {
    name: 'ኪራይ', picture: '../landlord-guide/pictures/home.png',
    title: 'ማን እንደከፈለ፣ ማን እንዳልከፈለ በአንድ እይታ',
    who: 'ከ2 እስከ 15 ቤት ለሚያከራዩ የአዲስ አበባ አከራዮች',
    points: ['ኪራይ በቀላሉ ይመዘግባሉ', 'ተከራዩ ደረሰኝ በስልኩ ይደርሰዋል', 'ያልተከፈለ ኪራይን ያስታውሳል', 'የሩብ ዓመት የገቢ ሪፖርት ያዘጋጃል'],
    big: 'ለ8 ሳምንት በነጻ', offer: '7 አከራዮችን እንፈልጋለን። እኛው መጥተን አብረን እናስጀምራለን።',
    call: phone ? `ይደውሉ፦ ${phone}` : 'መሞከር ይፈልጋሉ? ለዚህ መልዕክት ይመልሱ', soon: 'በቅርቡ እንጀምራለን · ለአንድሮይድ ስልክ',
  },
  en: {
    name: 'Kiray', picture: 'home-en.png',
    title: 'See who paid and who didn’t, at a glance',
    who: 'For Addis Ababa landlords with 2 to 15 homes',
    points: ['Record rent in a few taps', 'Tenants get a receipt on their phone', 'Reminds tenants about unpaid rent', 'Prepares your quarterly income report'],
    big: 'Free for 8 weeks', offer: 'We are looking for 7 landlords. We come to you and set it up together.',
    call: phone ? `Call ${phone}` : 'Want to try it? Reply to this message', soon: 'Starting soon · For Android phones',
  },
};
const res = (p) => fs.readFileSync(path.join(__dirname, '../../resources', p), 'utf8');
const mark = res('images/mark.svg');

const page = (lang, t) => `<!doctype html><html lang="${lang}"><meta charset="utf-8"><style>
*{box-sizing:border-box;margin:0}body{width:1080px;height:1350px;overflow:hidden;font-family:Inter,"Noto Sans Ethiopic",sans-serif;color:#17171f;background:#d3e4ff;position:relative}
.top{position:absolute;left:64px;top:84px;display:flex;align-items:center;gap:20px;font-size:44px;font-weight:700}.top svg{width:76px;height:76px}
h1{position:absolute;left:64px;top:200px;width:952px;font-size:${lang === 'am' ? 62 : 66}px;line-height:1.24;font-weight:700;text-wrap:balance}
.who{position:absolute;left:64px;top:384px;font-size:33px;color:#5e5e6b}
ul{position:absolute;left:64px;top:486px;width:490px;list-style:none;padding:0;display:grid;gap:34px}
li{font-size:36px;line-height:1.35;padding-left:46px;position:relative}li:before{content:"";position:absolute;left:4px;top:15px;width:18px;height:18px;border-radius:5px;background:#e8733c}
.phone{position:absolute;right:76px;top:470px;width:390px;height:530px;border:10px solid #17171f;border-bottom:0;border-radius:46px 46px 0 0;overflow:hidden}.phone img{width:100%;display:block}
.offer{position:absolute;left:0;right:0;top:980px;bottom:0;background:#fff;border-radius:48px 48px 0 0;padding:48px 64px 0}
.big{font-size:66px;line-height:1.2;font-weight:700;color:#1b55f0}.offer p{font-size:31px;line-height:1.4;margin-top:8px;text-wrap:balance}
.call{display:inline-block;background:#1b55f0;color:#fff;border-radius:22px;padding:15px 32px;font-size:34px;font-weight:700;margin-top:20px}.soon{position:absolute;right:64px;top:98px;font-size:27px;background:#fff;border-radius:14px;padding:6px 24px}
</style><body><div class="top">${mark}${t.name}</div><div class="soon">${t.soon}</div><h1>${t.title}</h1><div class="who">${t.who}</div>
<ul>${t.points.map((p) => `<li>${p}</li>`).join('')}</ul><div class="phone"><img src="${png(t.picture)}"></div>
<div class="offer"><div class="big">${t.big}</div><p>${t.offer}</p><div class="call">${t.call}</div></div></body></html>`;

(async () => {
  const b = await chromium.launch(), p = await b.newPage({ viewport: { width: 1080, height: 1350 } });
  for (const [lang, t] of Object.entries(text)) {
    await p.setContent(page(lang, t));
    await p.evaluate(() => document.fonts.ready);
    await p.screenshot({ path: path.join(out, `kiray-invitation-${lang}.png`) });
  }
  await b.close();
})();
