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
const mark = '<svg viewBox="0 0 100 100"><rect width="100" height="100" rx="27" fill="#0a3b2c"/><path d="M24 46 50 24 76 46" fill="none" stroke="#fff" stroke-width="8.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M50 46.5 65.5 62 50 77.5 34.5 62z" fill="#d9a94a"/><path d="m50 56 6 6-6 6-6-6z" fill="#0a3b2c"/></svg>';
const tibeb = "url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 18 18'%3E%3Cpath d='M9 3.6 14.4 9 9 14.4 3.6 9z' fill='none' stroke='%23d9a94a' stroke-width='1.1'/%3E%3Cpath d='m9 7 2 2-2 2-2-2zM0 7.6 1.4 9 0 10.4zM18 7.6 16.6 9l1.4 1.4z' fill='%23d9a94a'/%3E%3C/svg%3E\")";

const page = (lang, t) => `<!doctype html><html lang="${lang}"><meta charset="utf-8"><style>
*{box-sizing:border-box;margin:0}body{width:1080px;height:1350px;overflow:hidden;font-family:Inter,"Noto Sans Ethiopic",sans-serif;color:#fff;background:linear-gradient(140deg,#0f6348,#0a3b2c 62%);position:relative}
.band{position:absolute;left:0;right:0;height:45px;background:#0a3b2c ${tibeb} 0 0/45px 45px}
.top{position:absolute;left:64px;top:84px;display:flex;align-items:center;gap:20px;font-size:44px;font-weight:700}.top svg{width:76px;border-radius:21px;outline:2px solid #ffffff40}
h1{position:absolute;left:64px;top:200px;width:952px;font-size:${lang === 'am' ? 62 : 66}px;line-height:1.24;font-weight:700;text-wrap:balance}
.who{position:absolute;left:64px;top:384px;font-size:33px;color:#cfe0d8}
ul{position:absolute;left:64px;top:486px;width:490px;list-style:none;padding:0;display:grid;gap:34px}
li{font-size:36px;line-height:1.35;padding-left:46px;position:relative}li:before{content:"";position:absolute;left:4px;top:15px;width:18px;height:18px;background:#d9a94a;transform:rotate(45deg)}
.phone{position:absolute;right:76px;top:470px;width:390px;height:530px;border:10px solid #062a1f;border-bottom:0;border-radius:46px 46px 0 0;overflow:hidden}.phone img{width:100%;display:block}
.offer{position:absolute;left:0;right:0;top:980px;bottom:45px;background:#f4f6f4;color:#14211b;padding:34px 64px 0}
.big{font-size:66px;line-height:1.2;font-weight:700;color:#0f6e4f}.offer p{font-size:31px;line-height:1.4;margin-top:8px;text-wrap:balance}
.call{display:inline-block;background:#d9a94a;border-radius:22px;padding:15px 32px;font-size:34px;font-weight:700;margin-top:20px}.soon{position:absolute;right:64px;top:98px;font-size:27px;border:2px solid #ffffff55;border-radius:99px;padding:6px 24px}
</style><body><div class="band" style="top:0"></div><div class="top">${mark}${t.name}</div><div class="soon">${t.soon}</div><h1>${t.title}</h1><div class="who">${t.who}</div>
<ul>${t.points.map((p) => `<li>${p}</li>`).join('')}</ul><div class="phone"><img src="${png(t.picture)}"></div>
<div class="offer"><div class="big">${t.big}</div><p>${t.offer}</p><div class="call">${t.call}</div></div>
<div class="band" style="bottom:0"></div></body></html>`;

(async () => {
  const b = await chromium.launch(), p = await b.newPage({ viewport: { width: 1080, height: 1350 } });
  for (const [lang, t] of Object.entries(text)) {
    await p.setContent(page(lang, t));
    await p.evaluate(() => document.fonts.ready);
    await p.screenshot({ path: path.join(out, `kiray-invitation-${lang}.png`) });
  }
  await b.close();
})();
