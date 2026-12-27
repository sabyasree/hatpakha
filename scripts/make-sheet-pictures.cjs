// D527: pictures of the sheets a printable page draws in the reader's browser, exactly as the page draws them, so image
// search (and a reader) can see them. App\Support\SheetPictures says which pages, and shows them.
//   packs:  public/images/kids/sheets/{pack}-{sheet}.png        one for each of the seven sheets
//   others: public/images/kids/sheets/{page}-{n}.png            the first sheets of the page's own preview
// 680 px wide, 8 grays. resources/sheets.json keeps each picture's label, taken from the page itself.
// A local authoring step (it uses the Playwright of the dev container); run after a sheet's look changes:
//   php artisan serve --port=8123   (after npm run build)
//   BASE=http://127.0.0.1:8123 ONLY=winter-activities node scripts/make-sheet-pictures.cjs   (no ONLY: every page)
let chromium;
try { ({ chromium } = require('playwright')); } catch (e) { ({ chromium } = require(require('child_process').execSync('npm root -g').toString().trim() + '/playwright')); }
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const root = path.join(__dirname, '..');
const base = process.env.BASE || 'http://127.0.0.1:8123';
const out = path.join(root, 'public/images/kids/sheets');
const listFile = path.join(root, 'resources/sheets.json');
const php = 'echo json_encode(App\\Support\\SheetPictures::plan());';
const plan = JSON.parse(execFileSync('php', [path.join(root, 'artisan'), 'tinker', '--execute=' + php]).toString());
const only = process.env.ONLY ? process.env.ONLY.split(',') : null;
const labels = fs.existsSync(listFile) ? JSON.parse(fs.readFileSync(listFile, 'utf8')) : {};
const shrinker = path.join(__dirname, 'shrink-sheet.php');

(async () => {
  fs.mkdirSync(out, { recursive: true });
  const browser = await chromium.launch();
  const todo = Object.entries(plan).filter(([slug]) => !only || only.includes(slug));
  const failed = [];
  let bytes = 0;
  let count = 0;
  const shoot = async (page, name) => {
    const file = path.join(out, `${name}.png`);
    await page.locator('.pk-stack .pk-sheet .pkp-page').first().screenshot({ path: file });
    bytes += Number(execFileSync('php', [shrinker, file]).toString());
    count += 1;
  };
  const work = async () => {
    const page = await browser.newPage({ viewport: { width: 1280, height: 1400 }, deviceScaleFactor: 3 });
    for (let next = todo.shift(); next; next = todo.shift()) {
      const [slug, how] = next;
      try {
        await page.goto(`${base}/${slug}/`, { waitUntil: 'load' });
        await page.addStyleTag({ content: '[data-welcome],[data-later],.tl-ad,body>header,.pk-stack::before,.pk-stack::after{display:none!important}.pk-sheet{box-shadow:none!important;border:0!important;transform:none!important}' });
        await page.waitForSelector('.pk-stack .pk-sheet .pkp-page', { timeout: 15000 });
        await page.evaluate(() => document.fonts.ready);
        await page.waitForTimeout(200);
        const made = {};
        if (how.sheets) {
          for (const [key, label] of Object.entries(how.sheets)) {
            await page.evaluate((k) => document.querySelectorAll('[data-pk-sheet]').forEach((c) => { if (c.checked !== (c.dataset.pkSheet === k)) c.click(); }), key);
            await page.waitForTimeout(120);
            await shoot(page, `${slug}-${key}`);
            made[key] = label;
          }
        } else {
          // the page's first choice (which kind of sheet, which theme, which level): one picture for each of its options
          const seen = new Set();
          const add = async (label) => {
            const words = label.replace(/\s+/g, ' ').trim();
            if (!words || seen.has(words) || Object.keys(made).length >= how.max) return;
            seen.add(words);
            const n = Object.keys(made).length + 1;
            await shoot(page, `${slug}-${n}`);
            made[n] = how.names?.[n - 1] || words;
          };
          const options = how.arrows ? [] : await page.evaluate(() => {
            const bench = document.querySelector('.tl-bench') || document.querySelector('[data-tool]');
            const ok = (c) => !/paper|accent|answers/.test(`${c.name} ${c.id}`) && c.offsetParent !== null;
            // the words of a label, a comma before its small second line
            const text = (el) => {
              const small = el.querySelector('small');
              const rest = small ? small.textContent.trim() : '';
              const all = el.textContent.replace(/\s+/g, ' ').trim();
              return rest && all.endsWith(rest) ? `${all.slice(0, -rest.length).trim()}, ${rest}` : all;
            };
            // a tracing page: its kinds of sheet are ticks
            const ticks = [...bench.querySelectorAll('[data-tr-sheet]')];
            if (ticks.length >= 3) {
              return ticks.map((c, i) => {
                c.dataset.shotPick = String(i);
                const said = c.closest('label').querySelector('span').cloneNode(true);
                said.querySelector('small')?.remove();
                return { i, tick: true, label: said.textContent };
              });
            }
            const named = (words, group) => (/^[\d\s\u2013-]+$|^.{1,3}$/.test(words) && group ? `${group}: ${words}` : words);
            const many = (c) => (c.tagName === 'SELECT' ? c.options.length : bench.querySelectorAll(`input[name="${c.name}"]`).length) >= 3;
            const first = [...bench.querySelectorAll('select, input[type=radio]')].find((c) => (c.tagName === 'SELECT' ? ok(c) : !/paper|accent|answers/.test(c.name)) && many(c));
            if (!first) return [];
            if (first.tagName === 'SELECT') {
              first.dataset.shotPick = '1';
              const group = first.labels && first.labels[0] ? first.labels[0].textContent.trim() : '';
              return [...first.options].map((o, i) => ({ i, label: named(o.textContent.trim(), group) }));
            }
            const legend = first.closest('fieldset')?.querySelector('legend')?.textContent.trim() || '';
            return [...bench.querySelectorAll(`input[name="${first.name}"]`)].map((r, i) => {
              r.dataset.shotPick = String(i);
              return { i, radio: true, label: named(text(r.labels && r.labels[0] ? r.labels[0] : r.parentElement), legend) };
            });
          });
          if (options.length >= 3) {
            for (const o of options.slice(0, how.max)) {
              await page.evaluate((x) => {
                if (x.tick) {
                  // the wanted one first, so there is always one ticked
                  const all = [...document.querySelectorAll('[data-tr-sheet]')];
                  if (!all[x.i].checked) all[x.i].click();
                  all.forEach((c, i) => { if (i !== x.i && c.checked) c.click(); });
                } else if (x.radio) document.querySelector(`[data-shot-pick="${x.i}"]`).click();
                else {
                  const s = document.querySelector('select[data-shot-pick]');
                  s.selectedIndex = x.i;
                  s.dispatchEvent(new Event('input', { bubbles: true }));
                  s.dispatchEvent(new Event('change', { bubbles: true }));
                }
              }, o);
              await page.waitForTimeout(180);
              await add(o.label);
            }
          }
          // otherwise the page's own arrows: the title printed at the top of each sheet names the picture
          for (let i = 0; options.length < 3 && i < 40 && Object.keys(made).length < how.max; i += 1) {
            await add(await page.evaluate(() => {
              const h = document.querySelector('.pk-stack .pk-sheet .pkp-page .pkp-title, .pk-stack .pk-sheet .pkp-page h1, .pk-stack .pk-sheet .pkp-page h2');
              const said = document.querySelector('.pk-nav p');
              return h ? h.textContent : (said ? said.textContent.replace(/^.*?:\s*/, '') : '');
            }));
            const arrow = page.locator('.pk-nav button').last();
            if (!(await arrow.count()) || !(await arrow.isEnabled())) break;
            await arrow.click();
            await page.waitForTimeout(100);
          }
        }
        labels[slug] = made;
        console.log(slug, Object.values(made).join(' | '));
      } catch (e) {
        failed.push(slug);
        console.log(`FAILED ${slug}: ${String(e.message).split('\n')[0]}`);
      }
    }
  };
  await Promise.all([work(), work(), work()]);
  await browser.close();
  const sorted = Object.fromEntries(Object.keys(labels).sort().map((k) => [k, labels[k]]));
  fs.writeFileSync(listFile, JSON.stringify(sorted, null, 1) + '\n');
  console.log(`${count} pictures, ${Math.round(bytes / 1024)} KB` + (failed.length ? `; FAILED: ${failed.join(', ')}` : ''));
  process.exit(failed.length ? 1 : 0);
})();
