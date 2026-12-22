// Dot-to-dot pictures and the national-day sheets (App\Support\DotsAndDays): the rules, with no drawing and nothing
// random, so that tests/js/dots.check.mjs can check them without a browser. A picture (resources/dots/pictures.php) is an
// ordered list of points on its outline, in its own units, with details that are already drawn ("extra": lines, "rings":
// circles). Here it is put on the sheet in millimetres, each dot gets its number or letter where it touches nothing, and
// a picture's faults are named. Also here: the measures of the flag of India and of the Ashoka Chakra, as the sheets draw them.

/** the room a picture gets on a sheet (mm): the same on Letter and on A4 */
export const FIT = [166, 180];
export const DOT_R = 0.8;          // a dot's radius (mm)
export const FONT_MM = 3.6;        // the size of a number beside a dot (mm)
const CHAR_W = 0.6 * FONT_MM;      // a digit's width, on the safe side
const BOX_H = 0.78 * FONT_MM;      // a number's height
const GAP = 0.7;                   // between a dot and its number
export const MIN_DOTS = 6;         // two dots are never nearer than this (mm)
export const ROOM = 9;             // round a picture, for the numbers of the dots on its edge (mm)
export const LEVELS = { easy: [1, 20], medium: [21, 40], hard: [41, 99] };
export const MODES = { 1: 'Numbers 1, 2, 3', 2: 'Count by 2s', 5: 'Count by 5s', 10: 'Count by 10s', abc: 'Letters A, B, C' };

export const levelOf = (n) => Object.keys(LEVELS).find((k) => n >= LEVELS[k][0] && n <= LEVELS[k][1]);

/** What stands beside the dots: 1, 2, 3; 2, 4, 6; 5, 10, 15; 10, 20, 30; or A, B, C (null when there are more than 26 dots). */
export function labelsFor(n, mode) {
    if (mode === 'abc') return n <= 26 ? Array.from({ length: n }, (_, i) => String.fromCharCode(65 + i)) : null;
    const step = [2, 5, 10].includes(Number(mode)) ? Number(mode) : 1;
    return Array.from({ length: n }, (_, i) => String((i + 1) * step));
}

const ringPts = ([x, y, r], n = 28) => Array.from({ length: n + 1 }, (_, i) => [x + r * Math.cos(i * 2 * Math.PI / n), y + r * Math.sin(i * 2 * Math.PI / n)]);

/** A picture's box in its own units: the dots and everything already drawn. */
export function bounds(pic) {
    const all = [...pic.points, ...(pic.extra ?? []).flat(), ...(pic.rings ?? []).flatMap(([x, y, r]) => [[x - r, y - r], [x + r, y + r]])];
    const xs = all.map((p) => p[0]);
    const ys = all.map((p) => p[1]);
    return [Math.min(...xs), Math.min(...ys), Math.max(...xs), Math.max(...ys)];
}

/** The picture in millimetres, as large as the room allows: { w, h, k, pts, extra, rings, closed }. */
export function place(pic, fit = FIT) {
    const [x0, y0, x1, y1] = bounds(pic);
    const k = Math.min(fit[0] / (x1 - x0), fit[1] / (y1 - y0));
    const at = ([x, y]) => [(x - x0) * k, (y - y0) * k];
    return { w: (x1 - x0) * k, h: (y1 - y0) * k, k, closed: pic.closed !== false, pts: pic.points.map(at),
        extra: (pic.extra ?? []).map((line) => line.map(at)), rings: (pic.rings ?? []).map(([x, y, r]) => [...at([x, y]), r * k]),
        avoid: (pic.avoid ?? []).map(([a, b, c, d]) => [...at([a, b]), ...at([c, d])]) };
}

/** the lines of the finished picture: [[a, b], ...] in the order they are drawn */
export function pathSegs(p) {
    const segs = p.pts.slice(1).map((q, i) => [p.pts[i], q]);
    if (p.closed) segs.push([p.pts[p.pts.length - 1], p.pts[0]]);
    return segs;
}

// ---------- geometry ----------
const dist = (a, b) => Math.hypot(a[0] - b[0], a[1] - b[1]);
function pointSeg(p, [a, b]) {
    const dx = b[0] - a[0];
    const dy = b[1] - a[1];
    const len = dx * dx + dy * dy;
    const t = len ? Math.max(0, Math.min(1, ((p[0] - a[0]) * dx + (p[1] - a[1]) * dy) / len)) : 0;
    return Math.hypot(p[0] - a[0] - t * dx, p[1] - a[1] - t * dy);
}
const side = (a, b, c) => Math.sign((b[0] - a[0]) * (c[1] - a[1]) - (b[1] - a[1]) * (c[0] - a[0]));
/** two lines cross (a shared end or a touch is not a crossing) */
export function cross([a, b], [c, d]) {
    const s1 = side(a, b, c);
    const s2 = side(a, b, d);
    const s3 = side(c, d, a);
    const s4 = side(c, d, b);
    return s1 * s2 < 0 && s3 * s4 < 0;
}
const corners = (b) => [[b.x - b.hw, b.y - b.hh], [b.x + b.hw, b.y - b.hh], [b.x + b.hw, b.y + b.hh], [b.x - b.hw, b.y + b.hh]];
const inBox = (p, b) => Math.abs(p[0] - b.x) <= b.hw && Math.abs(p[1] - b.y) <= b.hh;
const pointBox = (p, b) => Math.hypot(Math.max(Math.abs(p[0] - b.x) - b.hw, 0), Math.max(Math.abs(p[1] - b.y) - b.hh, 0));
/** from a box to a line: 0 when they touch */
function boxSeg(b, seg) {
    if (inBox(seg[0], b) || inBox(seg[1], b)) return 0;
    const c = corners(b);
    for (let i = 0; i < 4; i++) if (cross([c[i], c[(i + 1) % 4]], seg)) return 0;
    return Math.min(...c.map((q) => pointSeg(q, seg)), pointBox(seg[0], b), pointBox(seg[1], b));
}
const boxBox = (a, b) => Math.hypot(Math.max(Math.abs(a.x - b.x) - a.hw - b.hw, 0), Math.max(Math.abs(a.y - b.y) - a.hh - b.hh, 0));

const boxOf = (text) => ({ hw: text.length * CHAR_W / 2 + 0.15, hh: BOX_H / 2 });

/**
 * Where each dot's number goes: [{ x, y, text, clear }], x and y the middle of the number (mm), clear the nearest
 * thing to it (another number, another dot, a line of the picture or a detail). Sixteen places round the dot are tried
 * and the freest is kept; three rounds, so that the numbers make room for each other.
 */
export function layout(p, labels) {
    const n = p.pts.length;
    const segs = pathSegs(p);
    const fixed = [...p.extra.flatMap((line) => line.slice(1).map((q, i) => [line[i], q])), ...p.rings.flatMap((r) => { const c = ringPts(r, 20); return c.slice(1).map((q, i) => [c[i], q]); })];
    const out = Array(n).fill(null);
    const clearOf = (i, box) => {
        let c = 99;
        for (let j = 0; j < n; j++) {
            if (j !== i) c = Math.min(c, pointBox(p.pts[j], box) - DOT_R);
            if (j !== i && out[j]) c = Math.min(c, boxBox(box, out[j]));
            if (c <= 0) return c;
        }
        // a part of the picture where no number may stand (the flag itself)
        for (const [a, b, c2, d] of p.avoid) if (box.x + box.hw > a && box.x - box.hw < c2 && box.y + box.hh > b && box.y - box.hh < d) return 0;
        for (const s of segs) { c = Math.min(c, boxSeg(box, s)); if (c <= 0) return 0; }
        for (const s of fixed) { c = Math.min(c, boxSeg(box, s)); if (c <= 0) return 0; }
        // never off the picture's own box by much: the sheet has a little room round it, no more
        c = Math.min(c, box.x - box.hw + ROOM, box.y - box.hh + ROOM, p.w + ROOM - box.x - box.hw, p.h + ROOM - box.y - box.hh);
        return c;
    };
    for (let round = 0; round < 3; round++) {
        for (let i = 0; i < n; i++) {
            const size = boxOf(labels[i]);
            let best = null;
            for (const gap of [GAP, GAP + 1.2, GAP + 2.4]) {
                for (let a = 0; a < 16; a++) {
                    const ang = -Math.PI / 2 + a * Math.PI / 8;
                    const [cx, cy] = [Math.cos(ang), Math.sin(ang)];
                    const reach = DOT_R + gap + Math.min(size.hw / Math.max(Math.abs(cx), 1e-6), size.hh / Math.max(Math.abs(cy), 1e-6));
                    const box = { ...size, x: p.pts[i][0] + cx * reach, y: p.pts[i][1] + cy * reach };
                    const clear = clearOf(i, box);
                    const score = Math.min(clear, 2.2) - (gap - GAP) * 0.25;
                    if (!best || score > best.score + 1e-9) best = { ...box, clear, score };
                }
                if (best.clear >= 0.6) break;
            }
            out[i] = best;
        }
    }
    return out.map((b, i) => ({ x: b.x, y: b.y, hw: b.hw, hh: b.hh, text: labels[i], clear: b.clear }));
}

/** What is wrong with a picture, in words (an empty list: nothing). Checked with every kind of label it can carry. */
export function faults(pic) {
    const bad = [];
    const n = pic.points?.length ?? 0;
    if (!pic.id || !pic.name || n < 5) return [`${pic.id ?? '?'}: needs an id, a name and five points or more`];
    if (pic.points.some((q) => !Array.isArray(q) || q.length !== 2 || !q.every(Number.isFinite))) return [`${pic.id}: a point is not two numbers`];
    if (levelOf(n) !== pic.level) bad.push(`${pic.id}: ${n} dots is ${levelOf(n)}, not ${pic.level}`);
    const p = place(pic);
    for (let i = 0; i < n; i++) {
        for (let j = i + 1; j < n; j++) {
            if (dist(p.pts[i], p.pts[j]) < MIN_DOTS) bad.push(`${pic.id}: dots ${i + 1} and ${j + 1} are ${dist(p.pts[i], p.pts[j]).toFixed(1)} mm apart`);
        }
    }
    const segs = pathSegs(p);
    for (let i = 0; i < segs.length; i++) {
        for (let j = i + 1; j < segs.length; j++) {
            if (cross(segs[i], segs[j])) bad.push(`${pic.id}: the line after dot ${i + 1} crosses the line after dot ${j + 1}`);
        }
        // no line runs through a dot that is not its own
        for (let j = 0; j < n; j++) {
            if (j !== i && j !== (i + 1) % n && pointSeg(p.pts[j], segs[i]) < DOT_R + 0.4) bad.push(`${pic.id}: the line after dot ${i + 1} runs through dot ${j + 1}`);
        }
    }
    if (p.closed) {
        // the last line, back to dot 1, is a line like the others: not a long jump across the page
        const lens = segs.slice(0, -1).map(([a, b]) => dist(a, b));
        const last = dist(...segs[segs.length - 1]);
        if (last > Math.max(...lens) * 1.25) bad.push(`${pic.id}: the way back to dot 1 (${last.toFixed(0)} mm) is longer than any other line`);
    }
    for (const mode of Object.keys(MODES)) {
        const labels = labelsFor(n, mode);
        if (!labels) continue;
        for (const l of layout(p, labels)) {
            if (l.clear < 0.25) bad.push(`${pic.id} (${mode}): the label ${l.text} touches something (${l.clear.toFixed(2)} mm)`);
        }
    }
    return bad;
}

// ---------- the flag of India and the Ashoka Chakra, as the sheets draw them ----------
/** The flag is three wide to two high, in three equal bands; top to bottom: */
export const FLAG = { ratio: [3, 2], bands: ['saffron', 'white', 'green'], wheel: 'navy blue', spokes: 24 };

/** The flag `w` wide with its top left corner at x, y: its height, the two lines between the bands and the wheel's middle and radius. */
export function flagBox(x, y, w) {
    const h = w * FLAG.ratio[1] / FLAG.ratio[0];
    const band = h / 3;
    return { x, y, w, h, band, lines: [y + band, y + 2 * band], cx: x + w / 2, cy: y + h / 2, r: band * 0.75 / 2 };   // the wheel is three quarters of the white band across
}

/** The wheel's 24 spokes, 15 degrees apart, the first straight up: [[x1, y1, x2, y2], ...] from the hub to the rim. */
export function spokes(cx, cy, r, from = 0.16, to = 0.86) {
    return Array.from({ length: FLAG.spokes }, (_, i) => {
        const a = -Math.PI / 2 + i * 2 * Math.PI / FLAG.spokes;
        return [cx + Math.cos(a) * r * from, cy + Math.sin(a) * r * from, cx + Math.cos(a) * r * to, cy + Math.sin(a) * r * to];
    });
}

/**
 * The flag on its pole as a dot-to-dot picture (the same form as resources/dots/pictures.php): the dots go round the pole,
 * the flag and the base; the two lines between the bands and the wheel are already drawn; no number stands on the flag.
 */
export function flagPicture() {
    const f = flagBox(10, 4, 90);
    const points = [[4, 4], [10, 4], [25, 4], [40, 4], [55, 4], [70, 4], [85, 4], [100, 4], [100, 24], [100, 44], [100, 64], [85, 64], [70, 64], [55, 64], [40, 64], [25, 64], [10, 64],
        [10, 84], [10, 104], [10, 124], [22, 124], [22, 133], [7, 133], [-8, 133], [-8, 124], [4, 124], [4, 104], [4, 84], [4, 64], [4, 44], [4, 24]];
    return { id: 'flag', name: 'the flag of India on its pole', level: 'medium', closed: true, points,
        extra: [[[10, f.lines[0]], [100, f.lines[0]]], [[10, f.lines[1]], [100, f.lines[1]]], ...spokes(f.cx, f.cy, f.r, 0.18, 1).map(([a, b, c, d]) => [[a, b], [c, d]])],
        rings: [[f.cx, f.cy, f.r], [f.cx, f.cy, f.r * 0.18], [7, -1, 2.6]], avoid: [[10.5, 4.5, 99.5, 63.5], [4.6, 6, 9.4, 122]] };
}
