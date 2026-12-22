// Pictures of the children's printables as they print (App\Support\KidsPreviews), for image search, link previews and
// Pinterest. The sheets are drawn in the reader's browser, so this opens each page on a local server, takes the first
// sheet of its preview exactly as the page drew it, and saves:
//   public/images/kids/{slug}.jpg      the sheet, 1000 x 1294 (1294 x 1000 for a landscape sheet), under about 90 KB
//   public/images/og/kids-{slug}.jpg   the 1200 x 630 link picture
//   public/images/pins/{slug}.jpg      the 1000 x 1500 pin, only for the pages KidsPreviews marks 'pin'
// A hub (/kids/, /lkg-worksheets/ ...) has no sheet of its own: its link picture and pin show three sheets it lists.
// Run with the dev server up (php artisan serve --port=8123, after npm run build):
//   node scripts/make-kids-previews.cjs                      (only pictures that are missing)
//   FORCE=1 node scripts/make-kids-previews.cjs              (every picture again, e.g. after a sheet's design changed)
//   ONLY=multiplication-chart,kids node scripts/make-kids-previews.cjs
//   BASE=http://127.0.0.1:8093 node scripts/make-kids-previews.cjs
// The card around a sheet is in the logo palette, like the coloring pictures (scripts/make-coloring-share.cjs).
// Uses the Playwright preinstalled in the dev container (not a project dependency).
let chromium;
try { ({ chromium } = require('playwright')); } catch (e) { ({ chromium } = require(require('child_process').execSync('npm root -g').toString().trim() + '/playwright')); }
const { execFileSync } = require('child_process');
const fs = require('fs');
const root = __dirname + '/../';
const base = process.env.BASE || 'http://127.0.0.1:8123';
const dirs = { sheet: root + 'public/images/kids/', share: root + 'public/images/og/', pin: root + 'public/images/pins/' };
const file = { sheet: (s) => `${dirs.sheet}${s}.jpg`, share: (s) => `${dirs.share}kids-${s}.jpg`, pin: (s) => `${dirs.pin}${s}.jpg` };
const MAX = { sheet: 85 * 1024, share: 60 * 1024, pin: 95 * 1024 };
const pages = JSON.parse(execFileSync('php', [root + 'artisan', 'tinker', '--execute=echo json_encode(App\\Support\\KidsPreviews::catalogue());'], { maxBuffer: 64 * 1024 * 1024 }).toString());
const b64 = (f) => fs.readFileSync(root + 'public/fonts/' + f).toString('base64');
const esc = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;');
const css = `@font-face{font-family:'Anek Bangla';font-weight:100 800;src:url(data:font/woff2;base64,${b64('anek-bangla-latin.woff2')}) format('woff2');unicode-range:U+0000-00FF,U+2000-206F}
@font-face{font-family:'Anek Bangla';font-weight:100 800;src:url(data:font/woff2;base64,${b64('anek-bangla-bengali.woff2')}) format('woff2');unicode-range:U+0951-0952,U+0964-0965,U+0980-09FE,U+200C-200D,U+25CC}
*{box-sizing:border-box;margin:0}body{font-family:'Anek Bangla',sans-serif;color:#13212C;background:#FBEBD8;overflow:hidden}
.sheet{background:#fff;border:2px solid #E8DCCB;box-shadow:10px 12px 0 #EFC08D;flex:none;overflow:hidden;padding:3.4%}.sheet img{display:block;width:100%;height:100%;object-fit:fill}
.tag{display:inline-block;background:#CB1B32;color:#fff;font-weight:800;letter-spacing:.06em;text-transform:uppercase;border-radius:999px}`;
const size = (t, big, small) => (t.length > 44 ? small - 12 : t.length > 28 ? small : big);
/** the sheets of a picture, side by side and a little turned: one for a page, up to three for a hub */
const fan = (shots, w, turn) => {
  if (shots.length === 1) {
    const wide = shots[0].wide;
    const sw = wide ? Math.round(w * 1.22) : w;
    return `<div class="sheet" style="width:${sw}px;height:${Math.round(sw * (wide ? 1000 / 1294 : 1294 / 1000))}px;transform:rotate(${turn}deg)"><img src="${shots[0].url}"></div>`;
  }
  const each = Math.round(w * 0.78);
  return `<div style="display:flex;flex:none;align-items:center">` + shots.map((s, i) => `<div class="sheet" style="width:${each}px;height:${Math.round(each * (s.wide ? 1000 / 1294 : 1294 / 1000))}px;` +
    `margin-left:${i ? -Math.round(each * 0.42) : 0}px;transform:rotate(${[-5, 1.5, 6][i]}deg) translateY(${[10, -14, 12][i]}px);position:relative;z-index:${i + 1}"><img src="${s.url}"></div>`).join('') + `</div>`;
};
const share = (p, shots) => `<style>${css}
body{width:1200px;height:630px;display:flex;align-items:center;gap:${shots.length > 1 ? 44 : 64}px;padding:0 64px 0 ${shots.length > 1 ? 56 : shots[0].wide ? 60 : 96}px}
.tag{font-size:24px;padding:10px 22px}h1{margin:24px 0 16px;font-size:${size(p.name, 72, 58)}px;line-height:1.06;font-weight:800;letter-spacing:-.01em}
p{font-size:30px;color:#4D5A63;font-weight:500}b{color:#13212C;font-weight:800}</style>
${fan(shots, shots.length > 1 ? 330 : 400, -2.5)}<div><span class="tag">Free printable</span><h1>${esc(p.name)}</h1><p>${p.family === 'hub' ? 'Pick a sheet and print' : 'Print it or save it as PDF'}<br><b>hatpakha.com</b></p></div>`;
const pin = (p, shots) => `<style>${css}
body{width:1000px;height:1500px;display:flex;flex-direction:column;align-items:center}
header{width:100%;background:#13212C;color:#fff;padding:44px 60px 40px;text-align:center}
.tag{font-size:26px;padding:10px 24px}h1{margin-top:20px;font-size:${size(p.name, 74, 62)}px;line-height:1.05;font-weight:800}
.art{flex:1;display:flex;align-items:center;justify-content:center;min-height:0}
p{padding-bottom:44px;font-size:32px;font-weight:500;color:#4D5A63}b{color:#13212C;font-weight:800}</style>
<header><span class="tag">Free printable</span><h1>${esc(p.name)}</h1></header><div class="art">${fan(shots, shots.length > 1 ? 560 : shots[0].wide ? 700 : 740, -1.2)}</div><p>${p.family === 'hub' ? 'Worksheets to print' : 'Print or save as PDF'} · <b>hatpakha.com</b></p>`;

(async () => {
  Object.values(dirs).forEach((d) => fs.mkdirSync(d, { recursive: true }));
  const only = process.env.ONLY ? process.env.ONLY.split(',') : null;
  const force = !!process.env.FORCE;
  const browser = await chromium.launch();
  const live = await browser.newPage({ viewport: { width: 1280, height: 1400 }, deviceScaleFactor: 4.2 });
  const card = await browser.newPage({ viewport: { width: 1200, height: 630 } });
  let made = 0; let bytes = 0; const failed = [];
  const save = async (kind, slug, html, w, h) => {
    await card.setViewportSize({ width: w, height: h });
    await card.setContent(html, { waitUntil: 'load' });
    await card.evaluate(() => document.fonts.ready);
    let quality = 80; let buf;
    do { buf = await card.screenshot({ type: 'jpeg', quality }); quality -= 6; } while (buf.length > MAX[kind] && quality >= 30);
    fs.writeFileSync(file[kind](slug), buf);
    made++; bytes += buf.length;
    console.log(`${kind} ${slug} ${Math.round(buf.length / 1024)} KB${buf.length > MAX[kind] ? '  (over the limit)' : ''}`);
  };
  /** the first sheet of a page's preview, as a PNG the cards are made from: {url, wide} */
  const shotOf = {};
  const shoot = async (slug) => {
    if (shotOf[slug]) return shotOf[slug];
    await live.goto(`${base}/${slug}/`, { waitUntil: 'networkidle' });
    await live.addStyleTag({ content: '[data-welcome],[data-later],.tl-ad,body>header,[data-en-nav],.en-nav{display:none!important}.pk-sheet{box-shadow:none!important;border:0!important;transform:none!important}' });
    const el = await live.waitForSelector('.pk-stack .pk-sheet .pkp-page', { timeout: 15000 });
    await live.evaluate(() => document.fonts.ready);
    await live.waitForTimeout(250);
    const box = await el.boundingBox();
    const png = await el.screenshot({ type: 'png' });
    return (shotOf[slug] = { url: 'data:image/png;base64,' + png.toString('base64'), wide: box.width > box.height });
  };
  const todo = Object.entries(pages).filter(([slug]) => !only || only.includes(slug));
  // the pages with a sheet first, then the hubs that show them
  for (const [slug, p] of [...todo.filter(([, p]) => p.family !== 'hub'), ...todo.filter(([, p]) => p.family === 'hub')]) {
    const kinds = [...(p.family === 'hub' ? [] : ['sheet']), 'share', ...(p.pin ? ['pin'] : [])].filter((k) => force || !fs.existsSync(file[k](slug)));
    if (!kinds.length) continue;
    try {
      const shots = [];
      for (const s of (p.family === 'hub' ? p.from : [slug])) shots.push(await shoot(s));
      if (!shots.length) throw new Error('no sheet to show');
      for (const kind of kinds) {
        if (kind === 'sheet') {
          const [w, h] = shots[0].wide ? [1294, 1000] : [1000, 1294];
          await save('sheet', slug, `<style>*{margin:0;box-sizing:border-box}body{background:#fff;overflow:hidden;width:${w}px;height:${h}px;padding:${Math.round(h * 0.034)}px ${Math.round(w * 0.034)}px}img{display:block;width:100%;height:100%;object-fit:fill}</style><img src="${shots[0].url}">`, w, h);
        } else if (kind === 'share') await save('share', slug, share(p, shots), 1200, 630);
        else await save('pin', slug, pin(p, shots), 1000, 1500);
      }
    } catch (e) { failed.push(slug); console.log(`FAILED ${slug}: ${String(e.message).split('\n')[0]}`); }
  }
  // a picture whose page is gone is removed, so nothing stale is shared (the pins folder also holds other pages' pins: left alone)
  for (const f of fs.readdirSync(dirs.sheet)) if (f.endsWith('.jpg') && !pages[f.slice(0, -4)]) { fs.unlinkSync(dirs.sheet + f); console.log('removed images/kids/' + f); }
  for (const f of fs.readdirSync(dirs.share)) { const m = f.match(/^kids-(.*)\.jpg$/); if (m && !pages[m[1]]) { fs.unlinkSync(dirs.share + f); console.log('removed images/og/' + f); } }
  await browser.close();
  const all = Object.keys(pages).flatMap((s) => ['sheet', 'share', 'pin'].map((k) => file[k](s))).filter((f) => fs.existsSync(f));
  console.log(`${made} picture(s) made, ${Math.round(bytes / 1024)} KB; ${all.length} pictures for ${Object.keys(pages).length} pages in all, ${(all.reduce((n, f) => n + fs.statSync(f).size, 0) / 1048576).toFixed(1)} MB.` + (failed.length ? ` FAILED: ${failed.join(', ')}` : ''));
  process.exit(failed.length ? 1 : 0);
})();
