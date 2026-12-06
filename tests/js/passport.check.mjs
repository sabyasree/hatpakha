// D393: the passport photo tool's geometry (resources/js/tools/passport.js). Run: node tests/js/passport.check.mjs → prints "ok".
import { RULES, DIGITAL, guide, headSize, coverCrop, mostW, leastW, clampCrop, zoomCrop, moveCrop, sliderToW, wToSlider, drawRect, sheet4x6, fileName } from '../../resources/js/tools/passport.js';

const bad = [];
const ok = (cond, what) => { if (!cond) bad.push(what); };
const eq = (a, b, what = '') => ok(JSON.stringify(a) === JSON.stringify(b), `${what} ${JSON.stringify(a)} ≠ ${JSON.stringify(b)}`);
const near = (a, b, what, e = 1e-6) => ok(Math.abs(a - b) < e, `${what} ${a} ≠ ${b}`);

// the rules in inches: head 1 to 1 3/8 in, eyes 1 1/8 to 1 3/8 in from the bottom, of a 2 in photo
near(RULES.headMin * 2, 1, 'head min 1 in');
near(RULES.headMax * 2, 1.38, 'head max 1 3/8 in (1.375, the Department rounds to 69%)');
near(RULES.eyeMin * 2, 1.12, 'eyes from 1 1/8 in');
near(RULES.eyeMax * 2, 1.38, 'eyes to 1 3/8 in');
eq(DIGITAL, [600, 1200], 'digital sizes');
eq(headSize(0.5), { inches: 1, ok: true }, '1 in head');
eq(headSize(0.69).ok, true, '69%');
eq(headSize(0.7).ok, false, 'too big');
eq(headSize(0.45).ok, false, 'too small');

// the guide: both ovals in the frame, their heads at the two limits, the eyes inside the eye band
const g = guide();
for (const o of [g.small, g.large]) {
    ok(o.top > 0 && o.chin < 1, 'oval inside the frame');
    ok(g.eyeY > o.top && g.eyeY < o.chin, 'eyes inside the head');
}
near(g.small.chin - g.small.top, 0.5, 'small oval = 1 in');
near(g.large.chin - g.large.top, 0.69, 'large oval = 1 3/8 in');
near(1 - g.eyeBottom, 0.56, 'eye band bottom 56% from the bottom');
near(1 - g.eyeTop, 0.69, 'eye band top 69% from the bottom');
ok(g.eyeY > g.eyeTop && g.eyeY < g.eyeBottom, 'eye line in the band');

// crops: a 3000 x 4000 portrait photo
const W = 3000; const H = 4000;
eq(coverCrop(W, H), { x: 0, y: 500, w: 3000 }, 'cover');
eq(mostW(W, H), 4000, 'most');
eq(leastW(W, H), 300, 'least');
eq(clampCrop({ x: -50, y: 3900, w: 1000 }, W, H), { x: 0, y: 3000, w: 1000 }, 'kept on the photo');
eq(clampCrop({ x: 0, y: 0, w: 4000 }, W, H), { x: 0, y: 0, w: 4000 }, 'zoomed out: the photo stays inside');
eq(clampCrop({ x: 200, y: 0, w: 4000 }, W, H), { x: 0, y: 0, w: 4000 }, 'zoomed out: never past the photo');
eq(clampCrop({ x: -2000, y: 0, w: 4000 }, W, H), { x: -1000, y: 0, w: 4000 }, 'zoomed out: white on one side at most');
eq(clampCrop({ x: 0, y: 0, w: 9000 }, W, H).w, 4000, 'never wider than the whole photo');
eq(clampCrop({ x: 0, y: 0, w: 10 }, W, H).w, 300, 'never closer than a tenth');
const z = zoomCrop({ x: 0, y: 500, w: 3000 }, 2, W, H);
eq(z, { x: 750, y: 1250, w: 1500 }, 'zoom in around the centre');
eq(zoomCrop(z, 0.5, W, H), { x: 0, y: 500, w: 3000 }, 'and back');
eq(zoomCrop({ x: 0, y: 500, w: 3000 }, 2, W, H, 0, 0), { x: 0, y: 500, w: 1500 }, 'zoom in around the top left');
eq(moveCrop({ x: 0, y: 500, w: 3000 }, 100, -100, W, H), { x: 0, y: 400, w: 3000 }, 'move');
near(sliderToW(0, W, H), 4000, 'slider 0 = whole photo');
near(sliderToW(100, W, H), 300, 'slider 100 = closest');
near(wToSlider(sliderToW(37, W, H), W, H), 37, 'slider round trip', 0.06);

// drawing: whole photo inside a zoomed-out square leaves white on the sides
eq(drawRect({ x: -500, y: 0, w: 4000 }, W, H, 600), { sx: 0, sy: 0, sw: 3000, sh: 4000, dx: 75, dy: 0, dw: 450, dh: 600 }, 'drawRect zoomed out');
eq(drawRect({ x: 0, y: 500, w: 3000 }, W, H, 600), { sx: 0, sy: 500, sw: 3000, sh: 3000, dx: 0, dy: 0, dw: 600, dh: 600 }, 'drawRect cover');

// the 4 x 6 print: 1800 x 1200, every photo exactly 2 in (600 px), none past the edge, none overlapping
for (const layout of ['six', 'two']) {
    const s = sheet4x6(layout);
    eq([s.w, s.h, s.s], [1800, 1200, 600], layout + ' size');
    eq(s.cells.length, layout === 'six' ? 6 : 2, layout + ' count');
    for (const c of s.cells) ok(c.x >= 0 && c.y >= 0 && c.x + c.s <= 1800 && c.y + c.s <= 1200 && c.s === 600, layout + ' inside');
    for (const a of s.cells) for (const b of s.cells) if (a !== b) ok(a.x + a.s <= b.x || b.x + b.s <= a.x || a.y + a.s <= b.y || b.y + b.s <= a.y, layout + ' overlap');
}
eq(sheet4x6('two').cells, [{ x: 225, y: 300, s: 600 }, { x: 975, y: 300, s: 600 }], 'two: centred, half an inch apart');
eq(fileName('2x2', 600, 600), 'passport-photo-2x2-600x600.jpg', 'file name');

console.log(bad.length ? bad.join('\n') : 'ok');
