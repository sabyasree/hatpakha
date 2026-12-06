// D380: the photo and signature resizer's arithmetic (resources/js/tools/resize.js), with plain node. Prints "ok".
import { PRESETS, matchPreset, parseNum, customSize, maxBytes, minBytes, kb, fitCrop, containCrop, clampCrop, zoomCrop, moveCrop, drawRect, levels, whiten, histogram, findQuality, fileName } from '../../resources/js/tools/resize.js';

const bad = [];
const ok = (cond, what) => { if (!cond) bad.push(what); };
const eq = (a, b, what = '') => ok(JSON.stringify(a) === JSON.stringify(b), `${what} ${JSON.stringify(a)} ≠ ${JSON.stringify(b)}`);
const near = (a, b, what) => ok(Math.abs(a - b) < 1e-6, `${what}: ${a} ≠ ${b}`);

// the ready sizes (D386): 3.5×4.5 cm and 2×2 in at 300 dpi
eq([PRESETS.pass.w, PRESETS.pass.h], [Math.round(3.5 / 2.54 * 300), Math.round(4.5 / 2.54 * 300)], '3.5×4.5 cm');
eq([PRESETS.sq600.w, PRESETS.sq600.h], [600, 600], '2×2 in');
eq(PRESETS.sign.kind, 'sign'); eq(PRESETS.sq300.kind, 'photo');
eq(matchPreset({ w: 300, h: 80, maxKB: 60, minKB: 0 }), 'sign', 'a preset is recognised');
eq(matchPreset({ w: 300, h: 81, maxKB: 60, minKB: 0 }), null, 'a changed number is the reader\'s own');

// numbers as people type them
eq(parseNum('১০০'), 100); eq(parseNum('100KB'), 100); eq(parseNum(' 60 kb '), 60); eq(parseNum('৩০০px'), 300); eq(parseNum('1,200'), 1200);
eq(parseNum('abc'), null); eq(parseNum(''), null); eq(parseNum('-5'), null);
eq(customSize({ w: '৩০০', h: '৪০০', maxKB: '৫০', minKB: '' }), { w: 300, h: 400, maxKB: 50, minKB: 0 }, 'custom size');
eq(customSize({ w: '300', h: '400', maxKB: '50', minKB: '20' }).minKB, 20, 'min KB');
ok(customSize({ w: '5', h: '400', maxKB: '50' }).error, 'too narrow is refused');
eq(customSize({ w: '300', h: '400', maxKB: '', minKB: '20' }).maxKB, 0, 'no upper limit');
ok(customSize({ w: '300', h: '400', maxKB: 'abc' }).error, 'a wrong max KB is refused');
ok(customSize({ w: '300', h: '400', maxKB: '50', minKB: '60' }).error, 'min above max is refused');

// sizes: under the limit whichever KB the portal means
eq(maxBytes(100), 100000); eq(minBytes(20), 20480); eq(kb(102400), 100); eq(kb(99999), 97.7); eq(kb(1), 0.1);

// crops
eq(fitCrop(4000, 3000, 1), { x: 500, y: 0, w: 3000, h: 3000 }, 'landscape photo, square crop');
eq(fitCrop(1200, 1600, 300 / 80), { x: 0, y: 640, w: 1200, h: 320 }, 'portrait photo, signature crop');
eq(containCrop(1200, 1600, 1), { x: -200, y: 0, w: 1600, h: 1600 }, 'whole photo');
eq(clampCrop({ x: -50, y: 2000, w: 1000, h: 1000 }, 4000, 3000), { x: 0, y: 2000, w: 1000, h: 1000 }, 'pulled back inside');
eq(clampCrop({ x: 30, y: 9, w: 1600, h: 1600 }, 1200, 1600), { x: -200, y: 0, w: 1600, h: 1600 }, 'wider than the photo: centred');
const base = fitCrop(4000, 3000, 1);
const z = zoomCrop(base, 2, 4000, 3000, 1);
eq(z, { x: 1250, y: 750, w: 1500, h: 1500 }, 'zoom in around the centre');
eq(zoomCrop(base, 100, 4000, 3000, 1).w, 375, 'at most 8× closer');
eq(zoomCrop(base, 0.01, 4000, 3000, 1).w, 4000, 'at most the whole photo');
eq(moveCrop(z, 5000, -5000, 4000, 3000), { x: 2500, y: 0, w: 1500, h: 1500 }, 'moved to the corner, not off it');
near(z.w / z.h, 1, 'zoom keeps the shape');
const zs = zoomCrop(fitCrop(1200, 1600, 3.75), 1.7, 1200, 1600, 3.75);
near(zs.w / zs.h, 3.75, 'signature zoom keeps the shape');

// where the photo lands: all of it, or with white bands when zoomed out
eq(drawRect(base, 4000, 3000, 300, 300), { sx: 500, sy: 0, sw: 3000, sh: 3000, dx: 0, dy: 0, dw: 300, dh: 300 }, 'cover');
eq(drawRect(containCrop(1200, 1600, 1), 1200, 1600, 300, 300), { sx: 0, sy: 0, sw: 1200, sh: 1600, dx: 38, dy: 0, dw: 225, dh: 300 }, 'contain');

// whitening: grey paper becomes white, ink stays dark
const px = [];
for (let i = 0; i < 90; i++) px.push(200, 198, 190, 255);       // paper photographed in a room
for (let i = 0; i < 10; i++) px.push(40, 45, 90, 255);          // blue-black ink
const data = Uint8ClampedArray.from(px);
const L = levels(histogram(data));
ok(L.hi < 200 && L.lo <= 50, 'levels from the histogram: ' + JSON.stringify(L));
whiten(data, L);
eq([data[0], data[1], data[2]], [255, 255, 255], 'paper is white');
ok(data[360] < 30 && data[362] < 120, 'ink stays dark: ' + [data[360], data[361], data[362]]);

// the quality search: a fake encoder whose size grows with quality
const enc = (q) => Promise.resolve(Math.round(20000 + q * 150000));   // q 0.1 → 35 KB, 0.95 → 162.5 KB
const r = await findQuality(enc, 100000);
ok(r.ok && r.bytes <= 100000 && r.q > 0.5 && r.q < 0.54, 'best quality under 100 KB: ' + JSON.stringify(r));
eq(await findQuality(enc, 500000), { q: 0.95, bytes: 162500, ok: true }, 'already small enough');
eq(await findQuality(enc, 10000), { q: 0.1, bytes: 35000, ok: false }, 'too big even at the lowest');
const blobs = await findQuality((q) => Promise.resolve({ size: q < 0.5 ? 1000 : 9000 }), 5000);
ok(blobs.ok && blobs.q < 0.5, 'encoder may return a blob');

eq(fileName('photo', 300, 300), 'hatpakha-photo-300x300.jpg');
eq(fileName('signature', 300, 80), 'hatpakha-signature-300x80.jpg');

console.log(bad.length ? bad.join('\n') : 'ok');
