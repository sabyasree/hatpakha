// D377: a share picture per tool (public/images/og/tool-{slug}.jpg), drawn once in a browser with the site's fonts
// (GD cannot shape Bengali, D88). Run with the dev server up (php artisan serve --port=8123):  node scripts/make-tool-og.cjs
// Uses the Playwright preinstalled in the dev container (not a project dependency).
const { chromium } = require('playwright');
const { execSync } = require('child_process');
const base = process.env.BASE || 'http://127.0.0.1:8123';
const out = __dirname + '/../public/images/og/';
const tools = JSON.parse(execSync(`php ${__dirname}/../artisan tinker --execute='echo json_encode(App\\Support\\Tools::LIST, JSON_UNESCAPED_UNICODE);'`).toString());
// one line that shows what the tool does (true examples of each tool's output)
const example = {
  'bijoy-converter': ['Avwg evsjvq Mvb MvB', 'আমি বাংলায় গান গাই'],
  'bangla-typing': ['ami banglay gan gai', 'আমি বাংলায় গান গাই'],
  'bangla-typing-test': ['মিনিটে কত শব্দ?', 'গতি আর নির্ভুলতা'],
  'bangla-text-on-photo': ['বৃষ্টি, ক্ষমা, শ্রদ্ধা', 'যুক্তাক্ষর ঠিকঠাক'],
  'bangla-number-to-words': ['১২৫০০', 'বারো হাজার পাঁচ শত টাকা মাত্র'],
  'bangla-word-counter': ['শব্দ · অক্ষর · বাক্য', 'সঙ্গে সঙ্গে গোনা'],
  'bangla-date-converter': ['৪ ডিসেম্বর ২০২৬', '১৯ অগ্রহায়ণ ১৪৩৩'],
  'bangla-age-calculator': ['জন্মতারিখ', 'বছর · মাস · দিন'],
  'bangla-text-fixer': ['আিম েতামােক', 'আমি তোমাকে'],
  'bangla-handwriting-sheet': ['নাম বা শব্দ', 'দেখে লেখা · বোলানো · নিজে লেখা'],
  // D380
  'unicode-to-bijoy': ['আমি বাংলায় গান গাই', 'Avwg evsjvq Mvb MvB'],
  'bangla-calendar-pdf': ['বঙ্গাব্দ ১৪৩৩', '১২ মাস · ছাপার PDF'],
  'photo-signature-resizer': ['যে মাপে চান, যত KB-তে', 'ছবি আর স্বাক্ষর'],
  'land-measurement-converter': ['৩৩ শতক', '১৯ কাঠা ১৫.৪৪ ছটাক'],
  'gpa-calculator': ['৯ বিষয় + চতুর্থ বিষয়', 'জিপিএ ৪.৭২'],
  'bangla-invitation-card': ['নাম · তারিখ · ঠিকানা', 'নিমন্ত্রণপত্রের ছবি'],
  // D432
  'bangla-application-letter': ['ছুটি · প্রশংসাপত্র · চাকরি', 'দরখাস্ত তৈরি, ছাপুন'],
};
const card = (name, [a, b]) => `<link rel="stylesheet" href="${base}/fonts/fonts.css"><style>*{margin:0;box-sizing:border-box}body{width:1200px;height:630px;font-family:'Anek Bangla',sans-serif;color:#13212C;background:#FFFBF4;position:relative;overflow:hidden}</style>
<body>
  <div style="position:absolute;left:72px;top:56px;display:flex;align-items:center;gap:20px"><img src="${base}/images/logo-wordmark.png" style="height:70px">
    <span style="background:#CB1B32;color:#fff;font-weight:800;font-size:30px;padding:10px 20px 8px;border-radius:999px">বাংলা টুলস</span></div>
  <div style="position:absolute;left:72px;right:72px;top:170px;font-size:${[...name].length > 16 ? 76 : 92}px;font-weight:800;line-height:1.15">${name}</div>
  <div style="position:absolute;left:72px;right:72px;top:${[...name].length > 16 ? 300 : 320}px;display:flex;align-items:center;gap:24px;background:#FBEBD8;border:3px solid #13212C;border-radius:24px;padding:22px 28px;box-shadow:8px 8px 0 #13212C;font-family:'Noto Serif Bengali',serif;font-size:42px;font-weight:600">
    <span style="${/^[\x00-\x7F]+$/.test(a) ? "font-family:monospace;font-size:36px" : ''}">${a}</span><span style="color:#CB1B32;font-weight:800">→</span><span>${b}</span></div>
  <div style="position:absolute;left:76px;bottom:56px;font-size:30px;font-weight:600;color:#4D5A63">বিনামূল্যে · কিছু ইনস্টল করতে হয় না · hatpakha.com</div>
  <div style="position:absolute;left:0;right:0;bottom:0;height:18px;background:#CB1B32"></div></body>`;
(async () => {
  const b = await chromium.launch(); const p = await b.newPage({ viewport: { width: 1200, height: 630 } });
  for (const [slug, t] of Object.entries(tools)) {
    await p.setContent(card(t.name, example[slug] || [t.short, '']), { waitUntil: 'networkidle' });
    await p.evaluate(() => document.fonts.ready);
    await p.screenshot({ path: `${out}tool-${slug}.jpg`, type: 'jpeg', quality: 86 });
    console.log(`tool-${slug}.jpg`);
  }
  await b.close(); })();
