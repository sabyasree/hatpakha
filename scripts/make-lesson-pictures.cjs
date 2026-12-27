// D525: the finished pictures of the drawing lessons (App\Support\DrawingLessons) as files, so image search can read
// them: public/images/kids/draw/{page}-{lesson}.png, 1200 x 1000. A local authoring step, like make-kids-previews.cjs:
// run it by hand after a lesson's lines change and commit the pictures. It uses the Playwright of the dev container.
//   php artisan serve --port=8123   (after npm run build; the page gives the site's fonts)
//   BASE=http://127.0.0.1:8123 node scripts/make-lesson-pictures.cjs
let chromium;
try { ({ chromium } = require('playwright')); } catch (e) { ({ chromium } = require(require('child_process').execSync('npm root -g').toString().trim() + '/playwright')); }
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');
const root = path.join(__dirname, '..');
const base = process.env.BASE || 'http://127.0.0.1:8123';
const page0 = 'republic-day-drawing';
const php = 'echo json_encode(array_map(fn ($l) => App\\Support\\DrawingLessons::svg($l), App\\Support\\DrawingLessons::all()));';
const pics = JSON.parse(execFileSync('php', [path.join(root, 'artisan'), 'tinker', '--execute=' + php]).toString());
// 16 colours are plenty for line art: a small, sharp PNG
const shrink = '[$_, $f] = $argv; $i = imagecreatefrompng($f); imagetruecolortopalette($i, false, 16); imagepng($i, $f, 9); echo filesize($f);';
(async () => {
  const out = path.join(root, 'public/images/kids/draw');
  fs.mkdirSync(out, { recursive: true });
  const browser = await chromium.launch();
  const page = await browser.newPage({ viewport: { width: 1200, height: 1000 } });
  await page.goto(`${base}/${page0}/`, { waitUntil: 'networkidle' });
  for (const [id, svg] of Object.entries(pics)) {
    await page.evaluate((s) => { document.querySelector('#lesson-shot')?.remove(); const d = document.createElement('div'); d.id = 'lesson-shot'; d.setAttribute('style', 'position:fixed;inset:0;z-index:2147483647;background:#fff;width:1200px;height:1000px'); d.innerHTML = s; document.body.append(d); }, svg);
    await page.evaluate(() => document.fonts.load('800 40px "Anek Bangla"'));
    await page.waitForTimeout(150);
    const file = path.join(out, `${page0}-${id}.png`);
    await page.locator('#lesson-shot').screenshot({ path: file });
    console.log(id, Math.round(Number(execFileSync('php', ['-r', shrink, file]).toString()) / 1024) + ' KB');
  }
  await browser.close();
})();
