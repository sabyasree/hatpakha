// Dot to dot and India's national-day sheets: the rules in resources/js/tools/dots-rules.js.
// Run: node tests/js/dots.check.mjs <pictures.json> → prints "ok".
// The promises: every picture has room for each number and letter beside its dot, no two dots too near, no line crossing
// another or running through a dot, and a way back to dot 1 no longer than the other lines; the labels count as they
// say; the flag is three to two, saffron over white over green, and its wheel has exactly 24 spokes, evenly spaced.
// <pictures.json> is the pictures as the server sends them: [{ id, name, level, closed, points, extra, rings }, ...].
import fs from 'node:fs';
import { LEVELS, MODES, levelOf, labelsFor, bounds, place, pathSegs, layout, faults, cross, FLAG, flagBox, spokes, flagPicture, FIT, ROOM, MIN_DOTS } from '../../resources/js/tools/dots-rules.js';

const bad = [];
const ok = (cond, what) => { if (!cond) bad.push(what); };
const eq = (a, b, what = '') => ok(JSON.stringify(a) === JSON.stringify(b), `${what} ${JSON.stringify(a)} ≠ ${JSON.stringify(b)}`);

// ---------- labels ----------
eq(labelsFor(5, '1'), ['1', '2', '3', '4', '5'], 'counting');
eq(labelsFor(4, '2'), ['2', '4', '6', '8'], 'by 2s');
eq(labelsFor(4, '5'), ['5', '10', '15', '20'], 'by 5s');
eq(labelsFor(3, '10'), ['10', '20', '30'], 'by 10s');
eq(labelsFor(26, 'abc').join(''), 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'the alphabet');
eq(labelsFor(27, 'abc'), null, 'no 27th letter');
eq(Object.keys(MODES).sort(), ['1', '10', '2', '5', 'abc'].sort(), 'the kinds of label');
eq([levelOf(8), levelOf(20), levelOf(21), levelOf(40), levelOf(41), levelOf(72)], ['easy', 'easy', 'medium', 'medium', 'hard', 'hard'], 'levels');
ok(cross([[0, 0], [10, 10]], [[0, 10], [10, 0]]) && !cross([[0, 0], [10, 0]], [[10, 0], [10, 10]]) && !cross([[0, 0], [10, 0]], [[0, 5], [10, 5]]), 'crossing lines');

// ---------- the faults are found ----------
const square = { id: 'square', name: 'a square', level: 'easy', closed: true, points: [[0, 0], [50, 0], [100, 0], [100, 50], [100, 100], [50, 100], [0, 100], [0, 50]], extra: [], rings: [] };
eq(faults(square), [], 'a plain square');
ok(faults({ ...square, points: [[0, 0], [100, 100], [100, 0], [50, 0], [0, 100], [0, 50], [50, 100], [100, 50]] }).some((f) => f.includes('crosses')), 'a crossing is found');
ok(faults({ ...square, points: [...square.points.slice(0, 7), [0, 98]] }).some((f) => f.includes('mm apart')), 'two dots too near are found');
ok(faults({ ...square, level: 'hard' }).some((f) => f.includes('is easy')), 'a wrong level is found');
ok(faults({ ...square, closed: true, points: [[0, 0], [10, 0], [20, 0], [30, 0], [40, 0], [50, 0], [60, 0], [100, 60]] }).some((f) => f.includes('way back')), 'a long jump home is found');
ok(faults({ ...square, points: [[0, 0], [100, 0], [100, 100], [50, 100], [0, 100], [0, 50], [50, 0.2], [20, 30]] }).some((f) => f.includes('runs through')), 'a line through a dot is found');

// ---------- every picture ----------
const file = process.argv[2];
const pics = file ? JSON.parse(fs.readFileSync(file, 'utf8')) : [];
if (file) {
    ok(pics.length >= 20 && pics.length <= 24, `20 to 24 pictures, not ${pics.length}`);
    for (const level of Object.keys(LEVELS)) ok(pics.filter((p) => p.level === level).length >= 5, `five ${level} pictures or more`);
    ok(pics.some((p) => p.points.length === 26), 'one picture has 26 dots, for A to Z');
    ok(pics.some((p) => p.points.length >= 60), 'one picture has 60 dots or more');
    eq(new Set(pics.map((p) => p.id)).size, pics.length, 'ids are different');
}
for (const pic of [...pics, flagPicture()]) {
    for (const f of faults(pic)) bad.push(f);
    const p = place(pic);
    ok(p.w <= FIT[0] + 1e-6 && p.h <= FIT[1] + 1e-6, `${pic.id}: fits its room`);
    eq(pathSegs(p).length, pic.points.length - (pic.closed === false ? 1 : 0), `${pic.id}: lines`);
    const [x0, y0, x1, y1] = bounds(pic);
    ok(x1 > x0 && y1 > y0, `${pic.id}: has a size`);
    // a number never leaves the sheet's room round the picture, and never sits on the flag
    for (const l of layout(p, labelsFor(pic.points.length, '10'))) {
        ok(l.x - l.hw >= -ROOM && l.x + l.hw <= p.w + ROOM && l.y - l.hh >= -ROOM && l.y + l.hh <= p.h + ROOM, `${pic.id}: the label ${l.text} is off the sheet`);
        for (const [a, b, c, d] of p.avoid) ok(!(l.x + l.hw > a && l.x - l.hw < c && l.y + l.hh > b && l.y - l.hh < d), `${pic.id}: the label ${l.text} stands on the flag`);
    }
}
ok(MIN_DOTS >= 6, 'dots stay 6 mm apart or more');

// ---------- the flag of India ----------
eq(FLAG, { ratio: [3, 2], bands: ['saffron', 'white', 'green'], wheel: 'navy blue', spokes: 24 }, 'the flag');
const f = flagBox(10, 20, 150);
eq([f.h, f.band, f.lines, f.cx, f.cy], [100, 100 / 3, [20 + 100 / 3, 20 + 200 / 3], 85, 70], 'three to two, three equal bands, the wheel in the middle');
ok(Math.abs(2 * f.r - 0.75 * f.band) < 1e-9 && f.cy - f.r > f.lines[0] && f.cy + f.r < f.lines[1], 'the wheel is three quarters of the white band and stays inside it');
const sp = spokes(0, 0, 10);
eq(sp.length, 24, 'spokes');
const angles = sp.map(([, , x, y]) => Math.round(Math.atan2(y, x) * 180 / Math.PI * 1000) / 1000).sort((a, b) => a - b);
ok(angles.every((a, i) => i === 0 || Math.abs(a - angles[i - 1] - 15) < 1e-6), 'the spokes are 15 degrees apart');
ok(Math.abs(sp[0][2]) < 1e-9 && sp[0][3] < 0, 'the first spoke points straight up');
const flag = flagPicture();
eq(flag.extra.length, 2 + 24, 'the dot-to-dot flag: two band lines and 24 spokes');
eq(flag.points.length, 31, 'the dot-to-dot flag: 31 dots');
// the flag's own box in that picture is three to two
const fx = flag.points.filter(([x, y]) => x >= 10 && y <= 64).map(([x]) => x);
const fy = flag.points.filter(([x, y]) => x >= 10 && y <= 64).map(([, y]) => y);
eq([(Math.max(...fx) - Math.min(...fx)) * 2, (Math.max(...fy) - Math.min(...fy)) * 3], [180, 180], 'the dot-to-dot flag is three to two');

console.log(bad.length ? bad.join('\n') : 'ok');
