// The coloring pages' share pictures (App\Support\ColoringPages). A picture is an SVG, which social sites do not take as
// a link's picture, so each one gets two JPEGs in public/images/coloring/: {slug}-share.jpg (1200 x 630, the page's
// og:image) and {slug}-pin.jpg (1000 x 1500, for Pinterest and the image sitemap). The drawing is shown as it prints,
// black on white, on a sheet; the card around it is in the logo palette. Only pictures that pass the site's own check
// (ColoringArt::check) and are in the plan are drawn, from the checked copy.
//   node scripts/make-coloring-share.cjs            (only pictures that have no JPEG yet, or whose SVG is newer)
//   FORCE=1 node scripts/make-coloring-share.cjs    (every picture again)
//   ONLY=elephant-coloring-page,lion-coloring-page node scripts/make-coloring-share.cjs
// No server is needed. Uses the Playwright preinstalled in the dev container (not a project dependency).
let chromium;
try { ({ chromium } = require('playwright')); } catch (e) { ({ chromium } = require(require('child_process').execSync('npm root -g').toString().trim() + '/playwright')); }
const { execFileSync } = require('child_process');
const fs = require('fs');
const root = __dirname + '/../';
const out = root + 'public/images/coloring/';
const MAX = 90 * 1024;
const pics = JSON.parse(execFileSync('php', [root + 'artisan', 'tinker', '--execute=' +
  'echo json_encode(collect(App\\Support\\ColoringPages::plan())->keyBy("slug")->intersectByKeys(App\\Support\\ColoringArt::files())->map(function ($r) { $c = App\\Support\\ColoringArt::check(file_get_contents(App\\Support\\ColoringArt::files()[$r["slug"]])); return $c["ok"] ? ["title" => $r["title"], "set" => App\\Support\\ColoringPages::categories()[$r["category"]]["title"], "svg" => $c["clean"], "at" => filemtime(App\\Support\\ColoringArt::files()[$r["slug"]])] : null; })->filter());'],
  { maxBuffer: 64 * 1024 * 1024 }).toString());
const font = fs.readFileSync(root + 'public/fonts/anek-bangla-latin.woff2').toString('base64');
const esc = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;');
const css = `@font-face{font-family:'Anek Bangla';font-weight:100 800;src:url(data:font/woff2;base64,${font}) format('woff2')}
*{box-sizing:border-box;margin:0}body{font-family:'Anek Bangla',sans-serif;color:#13212C;background:#FBEBD8;overflow:hidden}
.sheet{background:#fff;border:2px solid #E8DCCB;box-shadow:10px 12px 0 #EFC08D}.sheet svg{display:block;width:100%;height:100%}
.tag{display:inline-block;background:#CB1B32;color:#fff;font-weight:800;letter-spacing:.06em;text-transform:uppercase;border-radius:999px}`;
const share = (p) => `<style>${css}
body{width:1200px;height:630px;display:flex;align-items:center;gap:70px;padding:0 80px 0 96px}
.sheet{flex:none;width:400px;height:518px;transform:rotate(-2.5deg)}
.tag{font-size:24px;padding:10px 22px}h1{margin:26px 0 18px;font-size:${p.title.length > 30 ? 62 : 76}px;line-height:1.04;font-weight:800;letter-spacing:-.01em}
p{font-size:30px;color:#4D5A63;font-weight:500}b{color:#13212C;font-weight:800}</style>
<div class="sheet">${p.svg}</div><div><span class="tag">Free printable</span><h1>${esc(p.title)}</h1><p>Print it or download it<br><b>hatpakha.com</b></p></div>`;
const pin = (p) => `<style>${css}
body{width:1000px;height:1500px;display:flex;flex-direction:column;align-items:center}
header{width:100%;background:#13212C;color:#fff;padding:44px 60px 40px;text-align:center}
.tag{font-size:26px;padding:10px 24px}h1{margin-top:20px;font-size:${p.title.length > 30 ? 62 : 74}px;line-height:1.05;font-weight:800}
.sheet{width:760px;height:984px;margin-top:54px;transform:rotate(-1.2deg)}
p{margin-top:auto;padding-bottom:44px;font-size:32px;font-weight:500;color:#4D5A63}b{color:#13212C;font-weight:800}</style>
<header><span class="tag">Free printable</span><h1>${esc(p.title)}</h1></header><div class="sheet">${p.svg}</div><p>${esc(p.set)} · <b>hatpakha.com</b></p>`;

(async () => {
  fs.mkdirSync(out, { recursive: true });
  const only = process.env.ONLY ? process.env.ONLY.split(',') : null;
  const b = await chromium.launch();
  let made = 0;
  for (const [slug, p] of Object.entries(pics)) {
    if (only && !only.includes(slug)) continue;
    for (const [kind, html, w, h] of [['share', share(p), 1200, 630], ['pin', pin(p), 1000, 1500]]) {
      const file = `${out}${slug}-${kind}.jpg`;
      if (!process.env.FORCE && fs.existsSync(file) && fs.statSync(file).mtimeMs / 1000 >= p.at) continue;
      const page = await b.newPage({ viewport: { width: w, height: h } });
      await page.setContent(html, { waitUntil: 'load' });
      await page.evaluate(() => document.fonts.ready);
      let quality = 82; let buf;
      do { buf = await page.screenshot({ type: 'jpeg', quality }); quality -= 8; } while (buf.length > MAX && quality >= 34);
      fs.writeFileSync(file, buf);
      await page.close();
      made++;
      console.log(`${slug}-${kind}.jpg ${Math.round(buf.length / 1024)} KB${buf.length > MAX ? '  (over 90 KB)' : ''}`);
    }
  }
  // a JPEG whose picture is gone is removed, so nothing stale is shared
  for (const f of fs.readdirSync(out)) {
    const m = f.match(/^(.*)-(share|pin)\.jpg$/);
    if (m && !pics[m[1]]) { fs.unlinkSync(out + f); console.log('removed ' + f); }
  }
  await b.close();
  console.log(`${made} picture(s) made; ${Object.keys(pics).length} coloring pictures in all.`);
})();
