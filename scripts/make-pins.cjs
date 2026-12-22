// D394: a tall Pinterest picture (1000 x 1500, public/images/pins/{key}.jpg) for each English printable page that
// App\Support\PinterestPrintables pins. Drawn once in a browser with the site's fonts; the facts on them (dates,
// holidays, first lines) come from the site itself. Run with the dev server up (php artisan serve --port=8123):
//   node scripts/make-pins.cjs            (YEARS=2027,2028 by default: the calendar years with their own pictures)
//   ONLY=packs node scripts/make-pins.cjs (only the activity packs: their pins and their 1200 x 630 share pictures in images/og/)
// Uses the Playwright preinstalled in the dev container (not a project dependency).
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const base = process.env.BASE || 'http://127.0.0.1:8123';
const out = __dirname + '/../public/images/pins/';
const years = (process.env.YEARS || '2027,2028').split(',');
const php = (code) => JSON.parse(execFileSync('php', [__dirname + '/../artisan', 'tinker', '--execute=' + code]).toString());

const pages = {};
const facts = {};
for (const y of years) {
  Object.assign(pages, php(`echo json_encode(App\\Support\\PinterestPrintables::pages(Carbon\\CarbonImmutable::create(${y - 1}, 12, 1, 0, 0, 0, 'America/New_York')));`));
  facts[y] = php(`echo json_encode(['jan' => Carbon\\CarbonImmutable::create(${y},1,1)->dayOfWeek, 'hol' => collect(App\\Support\\UsHolidays::federal(${y}))->map(fn ($h) => [$h['name'], $h['date']->format('M j'), $h['observed']->eq($h['date']) ? '' : $h['observed']->format('M j')])->all()]);`);
}
const firsts = php(`echo json_encode(collect(App\\Support\\Classics::slugs())->mapWithKeys(fn ($s) => [$s => (function ($c) { $b = App\\Support\\Classics::blocks($c['text'])[0]; $l = explode("\\n", $b); return [$c['title'], $c['author'], $c['year'], $c['kind'], $c['kind'] === 'poem' ? implode("\\n", array_slice($l, 0, 2)) : mb_substr($b, 0, 150).'…']; })(App\\Support\\Classics::load($s))])->all());`);

// D457: the first 24 words of each themed bingo page's own list, for its picture
const themes = php(`echo json_encode(collect(App\\Support\\Printables::BINGO_THEMES)->mapWithKeys(fn ($s) => [$s => array_slice(array_values(collect(App\\Support\\Printables::content($s)['words']['lists'])->first()[1]), 0, 24)]));`);
// The activity packs: each pack's own shape and color-by-number picture, for a collage of its real sheets
const packs = php(`echo json_encode(collect(App\\Support\\ActivityPacks::slugs())->mapWithKeys(fn ($s) => [$s => (function ($p) { return ['name' => $p['name'], 'h1' => $p['h1'], 'shape' => App\\Support\\ActivityPacks::SHAPES[$p['shape']], 'picture' => $p['picture'], 'words' => array_slice($p['words'], 0, 6)]; })(App\\Support\\ActivityPacks::load($s))]));`);
// the crayon colors a picture's key names (the printable itself is black and white; the pin shows it colored in)
const CRAYON = { red: '#E0312F', pink: '#F58FB0', white: '#FFFFFF', orange: '#F58A1F', yellow: '#FFD23F', blue: '#2E6FD9', green: '#3BA846', brown: '#8B5A2B', purple: '#8E55C7',
  'light blue': '#A8D8F5', black: '#262626', 'light green': '#9BD770', 'dark green': '#1E7A3C', gray: '#9AA3A9' };
let puzzle = null;   // resources/js/tools/pack.js and word-search.js (ES modules), loaded in main()
/** the pack's picture colored in, `w` px wide, as a sheet of squared paper */
function colored(pic, w) {
  const cols = pic.rows[0].length; const n = pic.rows.length;
  let cells = '';
  pic.rows.forEach((row, r) => [...row].forEach((d, c) => {
    const hex = CRAYON[pic.key[d]];
    if (!hex) throw new Error('no crayon for ' + pic.key[d]);
    cells += `<rect x="${c}" y="${r}" width="1.02" height="1.02" fill="${hex}"/>`;
  }));
  let grid = '';
  for (let c = 1; c < cols; c++) grid += `M${c} 0V${n}`;
  for (let r = 1; r < n; r++) grid += `M0 ${r}H${cols}`;
  return `<svg viewBox="-0.15 -0.15 ${cols + 0.3} ${n + 0.3}" width="${w}" height="${Math.round(w * (n + 0.3) / (cols + 0.3))}" style="display:block">${cells}<path d="${grid}" stroke="#13212C" stroke-opacity=".28" stroke-width=".04" fill="none"/><rect x="0" y="0" width="${cols}" height="${n}" fill="none" stroke="#13212C" stroke-width=".14"/></svg>`;
}
/** a real maze from the packs' own code (the easy size), `w` px wide, with the pack's shape at the start and the finish */
function mazeArt(shape, seed, w) {
  const [cols, rows] = puzzle.MAZE_SIZES.easy;
  const m = puzzle.makeMaze(cols, rows, puzzle.rng(seed));
  const d = puzzle.mazeWalls(m).map(([x1, y1, x2, y2]) => `M${x1} ${y1 + 1.6}L${x2} ${y2 + 1.6}`).join('');
  const mark = (x, y) => `<path d="${shape}" transform="translate(${x} ${y}) scale(.013)" fill="#fff" stroke="#13212C" stroke-width="6" stroke-linejoin="round"/>`;
  return `<svg viewBox="-0.2 0 ${cols + 0.4} ${rows + 3.2}" width="${w}" height="${Math.round(w * (rows + 3.2) / (cols + 0.4))}" style="display:block"><path d="${d}" fill="none" stroke="#13212C" stroke-width=".16" stroke-linecap="square"/>${mark(-0.15, 0.1)}${mark(cols - 1.15, rows + 1.8)}</svg>`;
}
const paper = (inner, style) => `<div style="position:absolute;background:#fff;border:4px solid #13212C;border-radius:10px;box-shadow:10px 10px 0 #13212C;${style}">${inner}</div>`;
const sheetHead = (kick, size = 22) => `<div style="font-weight:800;font-size:${size}px;letter-spacing:3px;text-transform:uppercase;border-bottom:3px solid #13212C;padding-bottom:8px;margin-bottom:14px">${kick}</div>`;
const CHIPS = ['Word search', 'Maze', 'Color by number', 'Secret code', 'Word scramble'].map((c) => `<span style="background:#fff;border:4px solid #13212C;border-radius:999px;padding:6px 22px;font-size:30px;font-weight:700">${c}</span>`).join('');
/** the collage for a pack's pin: its picture colored in on one sheet, its maze on another */
function packMotif(key) {
  const p = packs[key];
  const tall = p.picture.rows.length / p.picture.rows[0].length;
  const pw = tall > 1.1 ? 400 : tall < 0.8 ? 560 : 440;
  const ph = Math.round(pw * (p.picture.rows.length + 0.3) / (p.picture.rows[0].length + 0.3)) + 110;   // the colored sheet's height
  const flat = tall < 0.8;   // a wide picture (the flag, the rainbow): the maze sits under it, not beside it
  const h = flat ? ph + 400 : Math.max(ph + 40, 640);
  return `<div style="position:relative;height:${h}px;margin:0 60px">
    ${paper(sheetHead('Maze') + mazeArt(p.shape, key.length * 97 + 5, flat ? 220 : 290), flat ? `right:40px;top:${ph - 110}px;padding:22px 24px 20px;transform:rotate(4deg)` : `right:0;top:${Math.max(h - 600, 60)}px;padding:22px 24px 20px;transform:rotate(4deg)`)}
    ${paper(sheetHead('Color by number') + colored(p.picture, pw), 'left:0;top:0;padding:24px 26px 26px;transform:rotate(-2.5deg)')}
    ${flat ? `<div style="position:absolute;left:0;top:${ph + 60}px;width:480px;display:flex;flex-wrap:wrap;gap:12px">${CHIPS}</div>` : ''}
  </div>${flat ? '' : `<div style="margin:36px 60px 0;display:flex;flex-wrap:wrap;gap:12px">${CHIPS}</div>`}`;
}
/** the 1200 x 630 share picture of a pack (og:image, public/images/og/pack-{slug}.jpg) */
const ogHtml = (key) => { const p = packs[key]; const tall = p.picture.rows.length / p.picture.rows[0].length; const pw = tall > 1.1 ? 250 : tall < 0.8 ? 400 : 300; return `<link rel="stylesheet" href="${base}/fonts/fonts.css"><style>*{margin:0;box-sizing:border-box}body{width:1200px;height:630px;font-family:'Anek Bangla',sans-serif;color:#13212C;background:#FFFBF4;position:relative;overflow:hidden}</style>
<body>
  <div style="position:absolute;left:0;top:0;bottom:0;width:22px;background:#CB1B32"></div>
  <div style="position:absolute;left:70px;top:60px;width:520px">
    <div style="display:inline-block;background:#CB1B32;color:#fff;font-weight:800;font-size:24px;letter-spacing:3px;padding:8px 18px 4px;border-radius:6px">FREE PRINTABLE</div>
    <h1 style="margin-top:26px;font-size:${p.h1.length > 30 ? 62 : 72}px;line-height:1.06;font-weight:800">${esc(p.h1)}</h1>
    <p style="margin-top:22px;font-size:30px;font-weight:600;color:#4D5A63;line-height:1.3">Word search, maze, color by number, secret code</p>
  </div>
  <div style="position:absolute;left:70px;bottom:50px;display:flex;align-items:center;gap:24px"><img src="${base}/images/logo-wordmark.png" style="height:60px"><b style="font-size:30px;color:#12304A">hatpakha.com</b></div>
  ${paper(sheetHead('Maze', 16) + mazeArt(p.shape, key.length * 97 + 5, tall < 0.8 ? 150 : 190), `right:60px;top:${tall < 0.8 ? 225 : 170}px;padding:16px 18px;transform:rotate(4deg)`)}
  ${paper(sheetHead('Color by number', 16) + colored(p.picture, pw), `right:${tall < 0.8 ? 150 : 270}px;top:${tall < 0.8 ? 60 : 70}px;padding:16px 18px 18px;transform:rotate(-2.5deg)`)}
</body>`; };
const esc = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;');
const card = (inner, extra = '') => `<div style="margin:0 70px;background:#fff;border:5px solid #13212C;border-radius:36px;box-shadow:14px 14px 0 #13212C;padding:40px;${extra}">${inner}</div>`;

function motif(key) {
  const y = (key.match(/(20\d\d)$/) || [])[1];
  if (key.startsWith('printable-calendar-')) {
    const f = facts[y]; const days = ['S', 'M', 'T', 'W', 'T', 'F', 'S'];
    let cells = days.map((d) => `<b style="color:#4D5A63;font-size:30px">${d}</b>`).join('');
    for (let i = 0; i < f.jan; i++) cells += '<span></span>';
    const red = { 1: 1, [f.hol[1][1].split(' ')[1]]: 1 };
    for (let d = 1; d <= 31; d++) cells += `<span style="${red[d] ? 'background:#CB1B32;color:#fff;border-radius:999px;' : ''}font-size:34px;font-weight:700;line-height:64px">${d}</span>`;
    return card(`<div style="display:flex;justify-content:space-between;align-items:baseline"><b style="font-size:60px">January</b><b style="font-size:52px;color:#CB1B32">${y}</b></div>
      <div style="display:grid;grid-template-columns:repeat(7,1fr);text-align:center;margin-top:18px;gap:4px 0">${cells}</div>
      <p style="margin-top:22px;font-size:30px;color:#4D5A63">+ 11 more months · year on one page</p>`);
  }
  if (key.startsWith('federal-holidays-')) {
    const rows = facts[y].hol.filter((h) => h[2]).concat(facts[y].hol.filter((h) => !h[2])).slice(0, 6)
      .map((h) => `<div style="display:flex;justify-content:space-between;gap:20px;border-top:3px solid #E8DCCB;padding:14px 0;font-size:34px"><b>${esc(h[0])}</b><span>${h[1]}${h[2] ? ` <b style="color:#CB1B32">→ off ${h[2]}</b>` : ''}</span></div>`).join('');
    return card(`<b style="font-size:40px">Day off when it falls on a weekend</b>${rows}`);
  }
  if (key === 'high-school-gpa-calculator' || key === 'college-gpa-calculator') {
    return card(`<p style="font-size:34px;color:#4D5A63">Example</p><div style="display:flex;gap:40px;align-items:baseline;margin-top:10px"><b style="font-size:150px;color:#CB1B32;line-height:1">3.64</b><span style="font-size:40px;font-weight:700">${key.startsWith('high') ? 'weighted<br>3.34 unweighted' : 'semester<br>3.17 cumulative'}</span></div>
      <div style="display:flex;gap:14px;flex-wrap:wrap;margin-top:30px">${(key.startsWith('high') ? ['AP', 'Honors', 'IB', '4.0', '5.0 scale'] : ['A to F', 'credit hours', 'target GPA']).map((t) => `<span style="border:4px solid #13212C;border-radius:999px;padding:8px 24px;font-size:32px;font-weight:700">${t}</span>`).join('')}</div>`);
  }
  if (key === 'final-grade-calculator') {
    return card(`<p style="font-size:36px">Now 85% · final counts 20% · want 90%</p><p style="font-size:40px;margin-top:20px">You need</p><b style="font-size:160px;color:#CB1B32;line-height:1">110%</b><p style="font-size:32px;color:#4D5A63;margin-top:14px">…so aim for a B: you need 60%</p>`);
  }
  if (key === 'name-tracing-worksheet') {
    const line = (solid) => `<div style="position:relative;height:150px;border-top:3px solid #4D5A63;border-bottom:3px solid #4D5A63;margin-top:26px"><div style="position:absolute;left:0;right:0;top:72px;border-top:3px dashed #9AA3A9"></div>
      <svg width="100%" height="150" style="position:absolute;inset:0"><text x="20" y="140" font-family="Anek Bangla" font-size="150" font-weight="500" fill="${solid ? '#13212C' : 'none'}" stroke="${solid ? 'none' : '#13212C'}" stroke-width="4" stroke-dasharray="2 12" stroke-linecap="round">Emma</text></svg></div>`;
    return card(`<b style="font-size:34px">Name: ____________</b>${line(true)}${line(false)}${line(false)}`);
  }
  if (key === 'passport-photo-2x2') {
    return card(`<div style="display:flex;gap:40px;align-items:center"><div style="width:360px;height:360px;border:5px solid #13212C;position:relative;background:#fff;flex:none"><div style="position:absolute;left:90px;right:90px;top:30px;bottom:70px;border:5px dashed #CB1B32;border-radius:50%"></div><b style="position:absolute;bottom:10px;left:0;right:0;text-align:center;font-size:28px">2 x 2 in</b></div>
      <div style="font-size:38px;font-weight:700;line-height:1.35">Head 1 to 1⅜ in<br>Six on one 4 x 6<br><span style="color:#4D5A63;font-size:32px">Photo stays on your phone</span></div></div>`);
  }
  if (packs[key]) return packMotif(key);
  if (themes[key]) {
    const w = themes[key].slice(0, 12).concat(['FREE'], themes[key].slice(12, 24));
    return card(`<div style="display:grid;grid-template-columns:repeat(5,1fr);text-align:center">${'BINGO'.split('').map((c) => `<b style="background:#13212C;color:#fff;font-size:58px;padding:6px 0">${c}</b>`).join('')}
      ${w.map((x) => `<span style="border:2px solid #13212C;height:118px;padding:0 6px;display:flex;align-items:center;justify-content:center;overflow:hidden;line-height:1.15;font-size:${x === 'FREE' ? 34 : x.length > 16 ? 19 : x.length > 9 ? 23 : 28}px;font-weight:${x === 'FREE' ? 800 : 600};${x === 'FREE' ? 'color:#CB1B32' : ''}">${esc(x)}</span>`).join('')}</div>`, 'padding:28px;');
  }
  if (key === 'bingo-card-generator') {
    const words = ['Bottle', 'Rattle', 'Crib', 'Bib', 'Onesie', 'Diaper', 'Teddy', 'Blanket', 'Stroller', 'Socks', 'Pacifier', 'Bath', 'FREE', 'Lullaby', 'Mittens', 'Booties', 'Wipes', 'Crayon', 'Bonnet', 'Toys', 'Book', 'Hug', 'Smile', 'Nap', 'Burp'];
    return card(`<div style="display:grid;grid-template-columns:repeat(5,1fr);text-align:center">${'BINGO'.split('').map((c) => `<b style="background:#13212C;color:#fff;font-size:58px;padding:6px 0">${c}</b>`).join('')}
      ${words.map((w) => `<span style="border:2px solid #13212C;height:118px;display:flex;align-items:center;justify-content:center;font-size:${w === 'FREE' ? 34 : 26}px;font-weight:${w === 'FREE' ? 800 : 600};${w === 'FREE' ? 'color:#CB1B32' : ''}">${w}</span>`).join('')}</div>`);
  }
  if (key === 'word-search-maker') {
    const g = ['TURKEYPIEX', 'QAPUMPKINS', 'LEAVESFALL', 'CRANBERRYO', 'HARVESTMOK', 'GRAVYCORNB'];
    return card(`<div style="font-family:monospace;font-size:56px;font-weight:700;letter-spacing:22px;line-height:84px;position:relative">${g.map((r, i) => `<div style="${i === 0 ? '' : ''}">${r.split('').map((c, j) => (i === 0 && j < 6) || (i === 1 && j >= 2 && j < 9) || (i === 3 && j < 9) ? `<span style="background:#FBEBD8;color:#CB1B32">${c}</span>` : c).join('')}</div>`).join('')}</div><p style="font-size:30px;color:#4D5A63;margin-top:12px">+ answer key</p>`);
  }
  if (firsts[key]) {
    const [t, a, yr, kind, first] = firsts[key];
    return card(`<p style="font-size:30px;font-weight:700;color:#CB1B32;text-transform:uppercase;letter-spacing:2px">${kind === 'poem' ? 'Poem' : 'Short story'} · ${yr}</p><p style="font-family:'Noto Serif',Georgia,serif;font-size:${kind === 'poem' ? 42 : 34}px;line-height:1.45;margin-top:16px;white-space:pre-line;font-style:italic">${esc(first)}</p><p style="font-size:34px;font-weight:700;margin-top:18px">${esc(a)}</p>`);
  }
  // hubs
  const chips = key === 'classic-poems-and-stories' ? ['The Raven', 'The Road Not Taken', 'The Gift of the Magi', 'The Tell-Tale Heart', 'To Build a Fire', '+ 5 more'] : ['2027 calendar', 'GPA calculator', 'Name tracing', 'Bingo cards', 'Word search', 'Passport photo'];
  return card(`<div style="display:flex;flex-wrap:wrap;gap:18px">${chips.map((c) => `<span style="border:4px solid #13212C;border-radius:999px;padding:12px 28px;font-size:38px;font-weight:700">${c}</span>`).join('')}</div>`);
}

const html = (key, title) => `<link rel="stylesheet" href="${base}/fonts/fonts.css"><style>*{margin:0;box-sizing:border-box}body{width:1000px;height:1500px;font-family:'Anek Bangla',sans-serif;color:#13212C;background:#FFFBF4;position:relative;overflow:hidden;display:flex;flex-direction:column}</style>
<body>
  <div style="background:#CB1B32;color:#fff;font-weight:800;font-size:40px;letter-spacing:4px;text-align:center;padding:26px 0 20px">FREE · PRINTABLE · NO SIGN-UP</div>
  <h1 style="margin:${packs[key] ? '50px 70px 44px' : '60px 70px 50px'};font-size:${title.length > 44 ? 76 : 88}px;line-height:1.08;font-weight:800">${esc(title)}</h1>
  ${motif(key)}
  <div style="margin-top:auto;padding:0 70px 60px;display:flex;align-items:center;justify-content:space-between"><img src="${base}/images/logo-wordmark.png" style="height:84px"><b style="font-size:40px;color:#12304A">hatpakha.com</b></div>
  <div style="height:22px;background:#2DAAE2"></div></body>`;

(async () => {
  puzzle = { ...(await import('../resources/js/tools/pack.js')), ...(await import('../resources/js/tools/word-search.js')) };
  const b = await chromium.launch(); const p = await b.newPage({ viewport: { width: 1000, height: 1500 } });
  for (const [key, [title]] of Object.entries(pages)) {
    if (process.env.ONLY === 'bingo' && !themes[key]) continue;   // draw only the themed bingo pictures
    if (process.env.ONLY === 'packs' && !packs[key]) continue;    // draw only the activity packs' pictures
    await p.setContent(html(key, title), { waitUntil: 'networkidle' });
    await p.evaluate(() => document.fonts.ready);
    await p.screenshot({ path: out + key + '.jpg', type: 'jpeg', quality: packs[key] ? 74 : 84 });   // a pack's picture has many small colored squares: a little more compression keeps it near 150 KB
    console.log(key);
  }
  // the packs' share pictures (og:image), 1200 x 630
  if (!process.env.ONLY || process.env.ONLY === 'packs') {
    await p.setViewportSize({ width: 1200, height: 630 });
    for (const key of Object.keys(packs)) {
      await p.setContent(ogHtml(key), { waitUntil: 'networkidle' });
      await p.evaluate(() => document.fonts.ready);
      await p.screenshot({ path: out + '../og/pack-' + key + '.jpg', type: 'jpeg', quality: 82 });
    }
  }
  await b.close();
})();
