// The printable makers (App\Support\ChartMakers): the rules in resources/js/tools/chart-rules.js.
// Run: node tests/js/chart.check.mjs <pages.json> → prints "ok".
// The promises: typed text is cleaned and capped; every table, star chart, sticker path and sheet of cards stays inside the
// page on Letter and A4, upright and sideways, at the largest number of rows; a text is never set wider than its room;
// and every ready list of every page fits on its sheet with nothing left out.
// <pages.json> (optional) is the pages' own data as the server holds it: [{ slug, kind, fields: { id: field }, presets: [{...}] }, ...].
import fs from 'node:fs';
import { sheetSize, clean, parseList, parseRoutine, iconFor, ICONS, days, DAYS, DAY_NAMES, titled, roughWidth, fitPt, gridPlan, starsPlan, pathPlan,
    CARD_SHEETS, cardPlan, sheetsOf, timetableCells, BORDERS, ACCENTS, accentOf, starPath, borderMarks, CAPS } from '../../resources/js/tools/chart-rules.js';

const bad = [];
const ok = (cond, what) => { if (!cond) bad.push(what); };
const eq = (a, b, what = '') => ok(JSON.stringify(a) === JSON.stringify(b), `${what} ${JSON.stringify(a)} ≠ ${JSON.stringify(b)}`);

// ---------- paper ----------
eq(sheetSize('letter'), [192, 254], 'letter');
eq(sheetSize('a4', true), [272, 186], 'a4 sideways');
eq(sheetSize('nonsense'), [192, 254], 'an unknown paper is Letter');

// ---------- what is typed ----------
eq(clean('  Maya\t\u0000 Rose \n'), 'Maya Rose', 'clean');
eq(clean('<b>x</b>'), '<b>x</b>', 'markup is kept as plain characters: the sheet writes text nodes');
eq(clean('abcdefghij', 4), 'abcd', 'cut');
eq([...clean('😀😀😀😀', 3)].length, 3, 'cut by characters, not half characters');
eq(clean(null), '', 'nothing typed');
eq(parseList('a\n\n b \r\nc\nd', { max: 3 }), { items: ['a', 'b', 'c'], left: 1, cut: 0 }, 'list');
eq(parseList('', { max: 3 }), { items: [], left: 0, cut: 0 }, 'empty list');
ok(parseList('x'.repeat(500), { max: 3, len: 40 }).items[0].length === 40, 'a long line is cut');

// a routine: a time at the start of the line goes to its own column
eq(parseRoutine('7:00 Wake up\n7.30am Eat breakfast\n8 pm Lights out\nBrush teeth\n5 minutes of reading').rows.map((r) => [r.time, r.task]),
    [['7:00', 'Wake up'], ['7:30am', 'Eat breakfast'], ['8 pm', 'Lights out'], ['', 'Brush teeth'], ['', '5 minutes of reading']], 'routine times');
eq(parseRoutine(Array(14).fill('x').join('\n')).left, 4, 'ten rows to a routine');
// pictures only where the word names the thing
eq(['Wake up', 'Go to bed', 'Read a book', 'Homework', 'Lights out', 'Brush teeth', 'Get dressed', 'Eat breakfast', 'Bedroom tidy'].map(iconFor),
    ['sun', 'bed', 'book', 'book', 'moon', null, null, null, null], 'icons');
ok(['sun', 'moon', 'bed', 'book', 'clock'].every((i) => ICONS.includes(i)), 'every picture named is one that is drawn');

// ---------- days and titles ----------
eq(days('sun7')[0], 'Sun');
eq(days('mon6').length, 6);
eq(days('nonsense'), DAYS.mon7, 'unknown days are Monday to Sunday');
ok(Object.values(DAYS).flat().every((d) => DAY_NAMES[d]), 'every short day has its full name');
eq(titled('Maya', 'Reward Chart'), 'Maya’s Reward Chart');
eq(titled('James', 'Reward Chart'), 'James’ Reward Chart');
eq(titled('', 'Reward Chart'), 'Reward Chart');

// ---------- fitting a line of text ----------
eq(fitPt('', 50, 30), 30, 'nothing to fit');
eq(fitPt('Al', 100, 30), 30, 'a short name keeps the largest size');
for (const text of ['Alexandria Montgomery-Washington', 'WWWWWWWWWWWWWWWWWWWWWW', 'আনন্দময়ী বন্দ্যোপাধ্যায়']) {
    const pt = fitPt(text, 80, 40, 6);
    ok(pt < 40 && pt >= 6, `${text}: made smaller`);
    ok(roughWidth(text, pt) <= 80.5 || pt === 6, `${text}: fits at ${pt}pt`);
}
eq(fitPt('WWWWWWWWWWWWWWWWWWWWWWWWWWWWWWWWWWWW', 10, 40, 9), 9, 'never below the smallest size');

// ---------- tables, star charts, the sticker path and sheets of cards stay on the page ----------
for (const paper of ['letter', 'a4']) {
    for (const landscape of [false, true]) {
        const [W, H] = sheetSize(paper, landscape);
        const room = H - 64;   // what a chart's heading, lines and note box leave
        for (let cols = 1; cols <= 10; cols++) {
            for (let rows = 1; rows <= (landscape ? 9 : 30); rows++) {   // a sideways sheet has a row for each day or part of the day
                const g = gridPlan({ W, room, cols, rows });
                const label = `${paper}${landscape ? ' sideways' : ''} ${cols}x${rows}:`;
                ok(g.height <= room + 0.01, label + ' table too tall');
                ok(Math.abs(g.headW + g.colW * cols - W) < 0.01, label + ' table as wide as the sheet');
                ok(g.colW >= 12 && g.rowH > 3.5, label + ' squares too small');
                ok(g.mark <= Math.min(g.colW, g.rowH) && g.mark >= 3.5, label + ' mark fits its square');
            }
        }
        if (!landscape) {
            for (const n of [10, 20, 30]) {
                const s = starsPlan(n, W, room);
                ok(s.perRow * s.rows >= n && s.width <= W + 0.01 && s.height <= room + 0.01 && s.size >= 22, `${paper} ${n} stars`);
            }
            const path = pathPlan(20, W, room);
            eq(path.pts.length, 20, 'path');
            ok(path.r >= 12.7, `${paper}: a path circle holds an inch-wide sticker (${path.r})`);
            ok(path.pts.every(([x, y]) => x - path.r >= 0 && x + path.r <= W && y - path.r >= 0 && y + path.r <= path.height), `${paper}: path circles on the sheet`);
            ok(path.height <= room + 0.01 && path.star[1] + path.starR <= path.height + 0.01, `${paper}: the star on the sheet`);
            // the road goes row by row, each circle next to the one before
            for (let i = 1; i < 20; i++) {
                const d = Math.hypot(path.pts[i][0] - path.pts[i - 1][0], path.pts[i][1] - path.pts[i - 1][1]);
                ok(d > 2 * path.r && d < 60, `${paper}: path step ${i}`);
            }
            for (const key of Object.keys(CARD_SHEETS)) {
                const c = cardPlan(key, W, H, key === 'bookmarks' ? { maxH: 196 } : {});
                ok(c.width <= W + 0.01 && c.height <= H - 6 + 0.01, `${paper} ${key}: cards on the sheet`);
                ok(c.per === CARD_SHEETS[key][0] * CARD_SHEETS[key][1] && c.w > 40 && c.h > 28, `${paper} ${key}: card size ${c.w}x${c.h}`);
            }
        }
    }
}
// name tags: 8 and 10 to a page; the sizes the page's text promises (inches on Letter)
const inch = (mm) => mm / 25.4;
const t8 = cardPlan('tags-8', 192, 254);
const t10 = cardPlan('tags-10', 192, 254);
ok(Math.abs(inch(t8.w) - 3.75) < 0.1 && Math.abs(inch(t8.h) - 2.5) < 0.1, 'name tags, 8 to a page: about 3¾ by 2½ inches');
ok(Math.abs(inch(t10.w) - 3.75) < 0.1 && Math.abs(inch(t10.h) - 2) < 0.1, 'name tags, 10 to a page: about 3¾ by 2 inches');
const bm = cardPlan('bookmarks', 192, 254, { maxH: 196 });
ok(inch(bm.w) < 2 && Math.abs(inch(bm.h) - 7.75) < 0.1, 'bookmarks: under 2 inches by about 7¾');

// ---------- sheets ----------
eq(sheetsOf([], 4), [[null, null, null, null]], 'no names: one sheet of blanks');
eq(sheetsOf(['a'], 4, { fill: true }), [['a', 'a', 'a', 'a']], 'one name fills the sheet');
eq(sheetsOf(['a', 'b', 'c'], 4, { fill: true }), [['a', 'b', 'c', 'a']], 'a short sheet is filled');
eq(sheetsOf(['a', 'b', 'c', 'd', 'e'], 4).map((s) => s.length), [4, 1], 'five on sheets of four');
eq(sheetsOf(Array(120).fill('x'), 8).length, 15, '120 name tags');

// ---------- the time table's subjects ----------
eq(timetableCells('Maths, English,, Hindi\nMon: Science; Art', 3, 4), [['Maths', 'English', '', 'Hindi'], ['Science', 'Art', '', ''], ['', '', '', '']], 'subjects');
eq(timetableCells('a,b,c,d,e,f', 1, 3), [['a', 'b', 'c']], 'no more periods than columns');
eq(timetableCells('', 2, 2), [['', ''], ['', '']], 'no subjects');

// ---------- borders and accents ----------
eq(BORDERS, ['lines', 'stars', 'dots', 'ribbons'], 'four borders');
eq(Object.keys(ACCENTS), ['black', 'red'], 'black, and one accent');
eq(accentOf('nonsense'), ACCENTS.black, 'an unknown accent is black');
ok(/^M[\d. -]+(L[\d. -]+){9}Z$/.test(starPath(10, 10, 8)), 'a star is ten points');
for (const [w, h] of [[192, 248], [254, 186], [272, 180], [186, 132]]) {
    const marks = borderMarks(w, h, 4.6, 11);
    ok(marks.every(([x, y]) => x >= 4.5 && x <= w - 4.5 && y >= 4.5 && y <= h - 4.5), `${w}x${h}: border marks inside the sheet`);
    eq(new Set(marks.map((m) => m.map((v) => v.toFixed(2)).join())).size, marks.length, `${w}x${h}: no mark drawn twice`);
    ok(marks.filter(([x, y]) => x < 5 && y < 5).length === 1, `${w}x${h}: a mark in the corner`);
}

// ---------- the pages' own data: every ready list fits, and names only fields the page has ----------
if (process.argv[2]) {
    const pages = JSON.parse(fs.readFileSync(process.argv[2], 'utf8'));
    eq(pages.length, 13, 'thirteen pages');
    for (const p of pages) {
        const caps = CAPS[p.kind] ?? {};
        ok(Object.keys(caps).every((id) => id in p.fields), `${p.slug}: a capped list is a field of the page`);
        const check = (id, text, where) => {
            if (!(id in caps)) return;
            const [max, len] = caps[id];
            const lines = String(text).split('\n').filter((l) => l.trim());
            const got = p.kind === 'routine' ? parseRoutine(text, max) : parseList(text, { max, len });
            eq(got.left, 0, `${p.slug} ${where}: every line fits`);
            ok(lines.every((l) => [...l.trim()].length <= len), `${p.slug} ${where}: no line is cut (${len} characters)`);
        };
        for (const [id, f] of Object.entries(p.fields)) if (f.type === 'list' && f.value) check(id, f.value, `the starting ${id}`);
        for (const preset of p.presets) {
            for (const [name, values] of Object.entries(preset.items)) {
                for (const [id, text] of Object.entries(values)) {
                    ok(id in p.fields, `${p.slug} “${name}”: ${id} is a field`);
                    check(id, text, `“${name}” ${id}`);
                }
            }
        }
        for (const [id, f] of Object.entries(p.fields)) {
            if (f.show) {
                const [on, values] = f.show.split('=');
                const of = p.fields[on];
                ok(of, `${p.slug} ${id}: shown by a field of the page (${on})`);
                if (of?.options) {
                    const all = Object.entries(of.options).flatMap(([k, v]) => (typeof v === 'object' && !Array.isArray(v) ? Object.entries(v).map(([k2, v2]) => (/^\d+$/.test(k2) ? v2 : k2)) : Array.isArray(v) && typeof v[0] === 'string' && !/^\d+$/.test(k) && of.type === 'select' ? v : [k]));
                    ok(values.split('|').every((v) => all.map(String).includes(v)), `${p.slug} ${id}: shown for a choice that exists (${f.show})`);
                }
            }
        }
    }
}

console.log(bad.length ? bad.slice(0, 30).join('\n') : 'ok');
process.exit(bad.length ? 1 : 0);
