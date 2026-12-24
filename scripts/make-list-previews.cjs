// D484: the small pictures on the list pages' cards (resources/views/printables/partials/card.blade.php): the first
// sheet of each browser-drawn printable page, exactly as the page draws it, saved as
//   public/images/previews/{slug}.webp   400 px wide (a landscape sheet: 400 px wide too), under 25 KB
// The page list is App\Support\PrintableCards::previewPages(). A page without a sheet preview is skipped: its card
// keeps its line drawing. A picture whose page is gone is removed.
// A local authoring step, like scripts/make-kids-previews.cjs: run it by hand and commit the pictures. It is not a
// dependency of the site and does not run in CI. It uses the Playwright already installed in the dev container and
// PHP's GD (WebP) for the resize; nothing is added to composer.json or package.json.
//   php artisan serve --port=8123   (after npm run build)
//   node scripts/make-list-previews.cjs                    (only pictures that are missing)
//   FORCE=1 node scripts/make-list-previews.cjs            (every picture again, e.g. after a sheet's design changed)
//   ONLY=addition-worksheets,printable-mazes node scripts/make-list-previews.cjs
//   BASE=http://127.0.0.1:8161 node scripts/make-list-previews.cjs
let chromium;
try { ({ chromium } = require('playwright')); } catch (e) { ({ chromium } = require(require('child_process').execSync('npm root -g').toString().trim() + '/playwright')); }
const { execFileSync } = require('child_process');
const fs = require('fs');
const os = require('os');
const path = require('path');
const root = path.join(__dirname, '..');
const base = process.env.BASE || 'http://127.0.0.1:8123';
const out = path.join(root, 'public/images/previews');
const WIDTH = 400;
const MAX = 25 * 1024;
const pages = JSON.parse(execFileSync('php', [path.join(root, 'artisan'), 'tinker', '--execute=echo json_encode(App\\Support\\PrintableCards::previewPages());'], { maxBuffer: 64 * 1024 * 1024 }).toString());
// PNG → WebP at 400 px wide, the quality stepped down until the file is under the cap (argv: png, webp, width, cap)
const toWebp = `[$_, $png, $webp, $w, $max] = $argv; $src = imagecreatefrompng($png); $sw = imagesx($src); $sh = imagesy($src); $h = (int) round($sh * $w / $sw);
$dst = imagecreatetruecolor((int) $w, $h); imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); imagecopyresampled($dst, $src, 0, 0, 0, 0, (int) $w, $h, $sw, $sh);
for ($q = 80; $q >= 20; $q -= 10) { imagewebp($dst, $webp, $q); clearstatcache(); if (filesize($webp) <= $max) break; } echo filesize($webp);`;

(async () => {
  fs.mkdirSync(out, { recursive: true });
  const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'list-previews-'));
  const only = process.env.ONLY ? process.env.ONLY.split(',') : null;
  const force = !!process.env.FORCE;
  const browser = await chromium.launch();
  const page = await browser.newPage({ viewport: { width: 1280, height: 1400 }, deviceScaleFactor: 2 });
  let made = 0; const skipped = []; const over = [];
  for (const [slug, where] of Object.entries(pages)) {
    if (only && !only.includes(slug)) continue;
    const file = path.join(out, slug + '.webp');
    if (!force && fs.existsSync(file)) continue;
    try {
      await page.goto(base + where, { waitUntil: 'networkidle' });
      await page.addStyleTag({ content: '[data-welcome],[data-later],.tl-ad,body>header,[data-en-nav],.en-nav{display:none!important}.pk-sheet{box-shadow:none!important;border:0!important;transform:none!important}' });
      const el = await page.waitForSelector('.pk-stack .pk-sheet .pkp-page', { timeout: 6000 });
      await page.evaluate(() => document.fonts.ready);
      await page.waitForTimeout(200);
      const png = path.join(tmp, slug + '.png');
      await el.screenshot({ type: 'png', path: png });
      const size = Number(execFileSync('php', ['-r', toWebp, png, file, String(WIDTH), String(MAX)]).toString());
      made++;
      if (size > MAX) over.push(slug);
      console.log(`${slug} ${Math.round(size / 1024)} KB${size > MAX ? '  (over the cap)' : ''}`);
    } catch (e) { skipped.push(slug); console.log(`no sheet: ${slug} (${String(e.message).split('\n')[0].slice(0, 80)})`); }
  }
  await browser.close();
  fs.rmSync(tmp, { recursive: true, force: true });
  for (const f of fs.readdirSync(out)) if (f.endsWith('.webp') && !pages[f.slice(0, -5)]) { fs.unlinkSync(path.join(out, f)); console.log('removed ' + f); }
  const all = fs.readdirSync(out).filter((f) => f.endsWith('.webp'));
  console.log(`${made} made; ${all.length} pictures for ${Object.keys(pages).length} pages, ${Math.round(all.reduce((n, f) => n + fs.statSync(path.join(out, f)).size, 0) / 1024)} KB in all.`
    + (skipped.length ? ` No sheet preview (the card keeps its drawing): ${skipped.join(', ')}.` : '') + (over.length ? ` OVER THE CAP: ${over.join(', ')}.` : ''));
  process.exit(over.length ? 1 : 0);
})();
