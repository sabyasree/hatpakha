// D393: the name tracing worksheet's rules (resources/js/tools/name-tracing.js). Run: node tests/js/name-tracing.check.mjs → prints "ok".
import { caseName, parseNames, shapeName, dotsAlong, layoutPage, place, pen, GLYPHS, PAPER, SIZES, MAX_NAMES, MAX_LETTERS } from '../../resources/js/tools/name-tracing.js';

const bad = [];
const ok = (cond, what) => { if (!cond) bad.push(what); };
const eq = (a, b, what = '') => ok(JSON.stringify(a) === JSON.stringify(b), `${what} ${JSON.stringify(a)} ≠ ${JSON.stringify(b)}`);
const near = (a, b, what, tol = 0.01) => ok(Math.abs(a - b) <= tol, `${what} ${a} ≉ ${b}`);

// letter case
eq(caseName('emma', 'cap'), 'Emma', 'capitalized');
eq(caseName('EMMA', 'cap'), 'Emma', 'all caps typed');
eq(caseName('mary-kate lee', 'cap'), 'Mary-Kate Lee', 'every part of the name');
eq(caseName('McKenzie', 'cap'), 'McKenzie', 'a capital inside a name is kept');
eq(caseName('josé', 'cap'), 'José', 'accented');
eq(caseName('Emma', 'upper'), 'EMMA', 'all caps');
eq(caseName('Emma', 'lower'), 'emma', 'lowercase');

// the names box
eq(parseNames('  emma \n\n  Liam   Smith\r\nNoah'), ['emma', 'Liam Smith', 'Noah'], 'one per line, tidied');
eq(parseNames(''), [], 'empty');
eq(parseNames(Array(60).fill('Ava').join('\n')).length, MAX_NAMES, 'at most MAX_NAMES');
eq([...parseNames('A'.repeat(50))[0]].length, MAX_LETTERS, 'at most MAX_LETTERS letters');

// every letter exists and stays inside its lines
const range = (gl) => {
    const pts = [...gl.s.flat(), ...gl.d];
    return { minX: Math.min(...pts.map((p) => p[0])), maxX: Math.max(...pts.map((p) => p[0])), minY: Math.min(...pts.map((p) => p[1])), maxY: Math.max(...pts.map((p) => p[1])) };
};
for (const ch of 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz') {
    const gl = GLYPHS[ch];
    ok(gl && gl.s.length, `letter ${ch}`);
    if (!gl) continue;
    const r = range(gl);
    ok(r.minX >= -0.5 && r.maxX <= gl.w + 0.5, `${ch} inside its width (${r.minX.toFixed(1)}..${r.maxX.toFixed(1)} of ${gl.w})`);
    ok(r.maxY <= (ch === 'Q' ? 3 : 0.5) || 'gjpqy'.includes(ch), `${ch} sits on the baseline (${r.maxY.toFixed(1)})`);
    ok(r.maxY >= -0.5, `${ch} reaches the baseline (${r.maxY.toFixed(1)})`);
    if ('gjpqy'.includes(ch)) near(r.maxY, 50, `${ch} tail reaches half a space below`, 0.6);
    if (ch >= 'A' && ch <= 'Z') near(r.minY, -100, `${ch} reaches the top line`, 0.6);
    else if ('bdhkl'.includes(ch)) near(r.minY, -100, `${ch} tall letter reaches the top line`, 0.6);
    else if ('acemnorsuvwxzgpqy'.includes(ch)) near(r.minY, -50, `${ch} reaches the midline`, 0.6);
}

// a name's shape
const emma = shapeName('Emma');
ok(emma.strokes.length === 4 + 3 + 3 + 2, 'Emma has its strokes');
eq(emma.missing, [], 'nothing missing in Emma');
eq(emma.width, 50 + 64 + 64 + 48 + 3 * 14, 'Emma width');
const jose = shapeName('José');
ok(jose.strokes.length === shapeName('Jose').strokes.length + 1, 'é has its accent');
eq(shapeName('Zoë').dots.length, 2, 'ë has two dots');
eq(shapeName('Ïa').dots.length, 2, 'only the accent dots on Ï');
eq(shapeName('ín').dots.length, 0, 'í drops its own dot');
eq(shapeName('li').dots.length, 1, 'i keeps its dot');
eq(shapeName('A3').missing, ['3'], 'a character with no letter is drawn from the font');
eq(shapeName('李明').width, 100 + 14 + 100, 'East Asian characters get a full square each');

// dots along a stroke: both ends, evenly spaced
const d = dotsAlong([[0, 0], [10, 0]], 2);
eq(d.length, 6, 'a 10 mm line at 2 mm');
eq(d[0], [0, 0], 'first dot at the start');
near(d.at(-1)[0], 10, 'last dot at the end');
const circle = shapeName('o').strokes[0];
const cd = dotsAlong(circle, 10);
ok(Math.hypot(cd[0][0] - cd.at(-1)[0], cd[0][1] - cd.at(-1)[1]) > 5, 'a closed letter has no double dot');

// pages: rows fit inside the page for every paper, size and header
for (const paper of Object.keys(PAPER)) for (const size of Object.keys(SIZES)) for (const header of [true, false]) for (const rows of ['fill', 4, 6, 8]) {
    const p = layoutPage({ name: 'Emma', paper, size, rows, header, blank: 1 });
    const last = p.rows.at(-1);
    ok(last.base + p.S * 0.5 <= p.credit - 3, `${paper} ${size} ${header} ${rows}: last row's tails above the credit line`);
    ok(p.rows[0].top >= (header ? 13 : 3), `${paper} ${size} ${header} ${rows}: first row below the header`);
    for (let i = 1; i < p.rows.length; i++) ok(p.rows[i].top >= p.rows[i - 1].base + p.S * 0.5 + 2, `${paper} ${size} ${rows}: rows do not touch`);
    ok(p.rows.length <= (rows === 'fill' ? p.fit : rows), `${paper} ${size} ${rows}: no more rows than asked`);
    eq(p.rows[0].kind, 'model', 'first row solid');
    eq(p.rows.at(-1).kind, p.rows.length > 1 ? 'blank' : 'model', 'blank row last');
    ok(p.h <= PAPER[paper][1], 'the sheet is no taller than the paper');
}
eq(layoutPage({ size: 'large', paper: 'letter' }).fit, 5, 'large on Letter: 5 rows');
eq(layoutPage({ size: 'medium', paper: 'letter' }).fit, 7, 'medium on Letter: 7 rows');
eq(layoutPage({ size: 'small', paper: 'letter' }).fit, 10, 'small on Letter: 10 rows');
for (const [size, n] of [['large', 6], ['medium', 8], ['small', 11]]) eq(layoutPage({ size, paper: 'a4' }).fit, n, `${size} on A4`);   // the table on the page says the same
eq(layoutPage({ size: 'large', rows: 8 }).rows.length, 5, 'large never asks more rows than fit');
eq(layoutPage({ size: 'small', rows: 6 }).rows.length, 6, 'small, six rows');
eq(layoutPage({ rows: 4, blank: 2 }).rows.map((r) => r.kind), ['model', 'trace', 'blank', 'blank'], 'model, trace, blanks');
eq(layoutPage({ rows: 4, blank: 0 }).rows.map((r) => r.kind), ['model', 'trace', 'trace', 'trace'], 'no blank rows');

// the lines: midline halfway, the writing space as chosen
const p = layoutPage({ name: 'Emma', size: 'medium' });
near(p.rows[0].base - p.rows[0].top, 18, 'medium writing space 18 mm');
near(p.rows[0].mid, (p.rows[0].top + p.rows[0].base) / 2, 'midline halfway');
eq(p.shrunk, false, 'a short name is not shrunk');
eq(place(p, 100, [0, -100]), [p.x, 100 - 18], 'a capital reaches the top line');

// a long name shrinks to fit the row, and stays on its lines
for (const name of ['Maximilian Alexander', 'Bartholomew Montgomery', 'WWWWWWWWWWWWWWWWWWWWWWWWWWWWWW']) for (const paper of ['letter', 'a4']) {
    const q = layoutPage({ name, paper, size: 'large' });
    const right = place(q, 0, [q.shape.width, 0])[0];
    ok(right <= q.w - q.x + 0.01, `${name} on ${paper} fits (${right.toFixed(1)} ≤ ${(q.w - q.x).toFixed(1)})`);
    ok(q.shrunk, `${name} is shrunk`);
    near(place(q, q.rows[0].base, [0, -100])[1], q.rows[0].top, `${name}: capitals still reach the top line`);
}
const sq = layoutPage({ name: 'Christopher', size: 'large' });
ok(sq.sx >= 0.84 - 1e-9, 'a squeeze never narrower than 84%');

// pen
ok(pen(24).step > pen(24).dot * 2, 'dots do not touch');
ok(pen(13).dot >= 0.32, 'small dots still print');

if (bad.length) { console.error(bad.join('\n')); process.exit(1); }
console.log('ok');
