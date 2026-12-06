// D393: name tracing worksheet, the drawing rules (pure; no DOM). The page is resources/js/tools/name-tracing-page.js;
// checked by tests/js/name-tracing.check.mjs (node tests/js/name-tracing.check.mjs → "ok").
//
// The letters are our own single-line "ball and stick" print letters (straight lines and circles, the manuscript style
// most US preschools and kindergartens start with), drawn as strokes so a tracing row can be printed as real dots along
// the middle of each stroke, not as a dotted outline of a font. Letter units: the baseline is y = 0, the dashed midline
// y = -50, the top line y = -100 (capitals and tall letters), and the tails of g j p q y reach y = 50 (half a writing
// space below the baseline). x runs from 0 to the letter's width `w`.

/** Printable area inside the 11 mm print margins (the margin printOnly in tools.js sets), mm: [width, height]. */
export const PAPER = { letter: [215.9 - 22, 279.4 - 22], a4: [210 - 22, 297 - 22] };
/** The writing space (top line to baseline) in mm for each letter size. */
export const SIZES = { large: 24, medium: 18, small: 13 };
export const CASES = ['cap', 'upper', 'lower'];
export const MAX_NAMES = 40;
export const MAX_LETTERS = 30;

const HEADER = 16;    // mm for "Name: ____ Date: ____"
const TOP = 4;        // mm above the first row when there is no header
const FOOTER = 7;     // mm for the credit line
const GAP = 0.25;     // space between one row's tails and the next row's top line, in writing spaces
const SPACING = 14;   // between letters, in letter units
const PAD = 3;        // mm from the sheet's edge to the first letter
const SQUEEZE = 0.84; // a long name is first made a little narrower, then (if still too long) smaller

// ---------- the letters ----------
const L = (...p) => { const out = []; for (let i = 0; i < p.length; i += 2) out.push([p[i], p[i + 1]]); return out; };
/** an elliptical arc by angles in degrees (0 = right, 90 = down, -90 = up); a0 > a1 runs anticlockwise on paper */
const E = (cx, cy, rx, ry, a0, a1) => {
    const n = Math.max(4, Math.ceil(Math.abs(a1 - a0) / 6));
    return Array.from({ length: n + 1 }, (_, i) => {
        const a = ((a0 + ((a1 - a0) * i) / n) * Math.PI) / 180;
        return [cx + rx * Math.cos(a), cy + ry * Math.sin(a)];
    });
};
const C = (x0, y0, x1, y1, x2, y2, x3, y3) => Array.from({ length: 13 }, (_, i) => {
    const t = i / 12, u = 1 - t;
    return [u * u * u * x0 + 3 * u * u * t * x1 + 3 * u * t * t * x2 + t * t * t * x3, u * u * u * y0 + 3 * u * u * t * y1 + 3 * u * t * t * y2 + t * t * t * y3];
});
/** one stroke from several pieces, without repeating the point where two pieces meet */
const S = (...parts) => parts.flat().filter((p, i, all) => i === 0 || Math.hypot(p[0] - all[i - 1][0], p[1] - all[i - 1][1]) > 0.01);
const g = (w, strokes, dots = []) => ({ w, s: strokes, d: dots });
const ring = (cx, cy, rx, ry, from = -90) => E(cx, cy, rx, ry, from, from - 360);

const UPPER = {
    A: g(60, [L(0, 0, 30, -100, 60, 0), L(12, -38, 48, -38)]),
    B: g(54, [L(0, 0, 0, -100), S(L(0, -100, 27, -100), E(27, -75, 25, 25, -90, 90), L(27, -50, 0, -50)), S(L(0, -50, 29, -50), E(29, -25, 25, 25, -90, 90), L(29, 0, 0, 0))]),
    C: g(66, [E(34, -50, 34, 50, -40, -320)]),
    D: g(60, [L(0, 0, 0, -100), S(L(0, -100, 18, -100), E(18, -50, 42, 50, -90, 90), L(18, 0, 0, 0))]),
    E: g(50, [L(0, -100, 0, 0), L(0, -100, 50, -100), L(0, -50, 40, -50), L(0, 0, 50, 0)]),
    F: g(48, [L(0, -100, 0, 0), L(0, -100, 48, -100), L(0, -50, 40, -50)]),
    G: g(72, [S(E(36, -50, 36, 50, -40, -360), L(72, -50, 44, -50))]),
    H: g(56, [L(0, -100, 0, 0), L(56, -100, 56, 0), L(0, -50, 56, -50)]),
    I: g(40, [L(20, -100, 20, 0), L(0, -100, 40, -100), L(0, 0, 40, 0)]),
    J: g(48, [S(L(46, -100, 46, -24), E(23, -24, 23, 24, 0, 180))]),
    K: g(54, [L(0, -100, 0, 0), L(52, -100, 0, -50, 54, 0)]),
    L: g(46, [L(0, -100, 0, 0, 46, 0)]),
    M: g(70, [L(0, 0, 0, -100, 35, -20, 70, -100, 70, 0)]),
    N: g(56, [L(0, 0, 0, -100, 56, 0, 56, -100)]),
    O: g(80, [ring(40, -50, 40, 50)]),
    P: g(52, [L(0, 0, 0, -100), S(L(0, -100, 26, -100), E(26, -74, 26, 26, -90, 90), L(26, -48, 0, -48))]),
    Q: g(82, [ring(40, -50, 40, 50), L(50, -24, 82, 2)]),
    R: g(54, [L(0, 0, 0, -100), S(L(0, -100, 26, -100), E(26, -74, 26, 26, -90, 90), L(26, -48, 0, -48)), L(24, -48, 54, 0)]),
    S: g(60, [S(C(57, -84, 52, -96, 41, -100, 29, -100), C(29, -100, 13, -100, 3, -91, 3, -76), C(3, -76, 3, -45, 58, -56, 58, -24),
        C(58, -24, 58, -8, 45, 0, 29, 0), C(29, 0, 15, 0, 4, -6, 0, -17))]),
    T: g(60, [L(0, -100, 60, -100), L(30, -100, 30, 0)]),
    U: g(56, [S(L(0, -100, 0, -30), E(28, -30, 28, 30, 180, 0), L(56, -30, 56, -100))]),
    V: g(60, [L(0, -100, 30, 0, 60, -100)]),
    W: g(80, [L(0, -100, 20, 0, 40, -100, 60, 0, 80, -100)]),
    X: g(56, [L(0, -100, 56, 0), L(56, -100, 0, 0)]),
    Y: g(60, [L(0, -100, 30, -50, 60, -100), L(30, -50, 30, 0)]),
    Z: g(58, [L(0, -100, 56, -100, 0, 0, 58, 0)]),
};
const LOWER = {
    a: g(48, [E(24, -25, 24, 25, -30, -390), L(48, -50, 48, 0)]),
    b: g(48, [L(0, -100, 0, 0), ring(24, -25, 24, 25, 180)]),
    c: g(44, [E(24, -25, 23, 25, -40, -320)]),
    d: g(48, [E(24, -25, 24, 25, -30, -390), L(48, -100, 48, 0)]),
    e: g(48, [S(L(1, -25, 47, -25), E(24, -25, 23, 25, 0, -315))]),
    f: g(40, [S(C(40, -93, 36, -98, 31, -100, 26, -100), C(26, -100, 18, -100, 13, -94, 13, -84), L(13, -84, 13, 0)), L(0, -50, 30, -50)]),
    g: g(48, [E(24, -25, 24, 25, -30, -390), S(L(48, -50, 48, 30), E(26, 30, 22, 20, 0, 180))]),
    h: g(44, [L(0, -100, 0, 0), S(E(22, -28, 22, 22, 180, 360), L(44, -28, 44, 0))]),
    i: g(16, [L(8, -50, 8, 0)], [[8, -74]]),
    j: g(30, [S(L(26, -50, 26, 32), E(13, 32, 13, 18, 0, 180))], [[26, -74]]),
    k: g(42, [L(0, -100, 0, 0), L(40, -50, 0, -22, 42, 0)]),
    l: g(8, [L(4, -100, 4, 0)]),
    m: g(64, [L(0, -50, 0, 0), S(E(16, -30, 16, 20, 180, 360), L(32, -30, 32, 0)), S(E(48, -30, 16, 20, 180, 360), L(64, -30, 64, 0))]),
    n: g(44, [L(0, -50, 0, 0), S(E(22, -28, 22, 22, 180, 360), L(44, -28, 44, 0))]),
    o: g(48, [ring(24, -25, 24, 25)]),
    p: g(48, [L(0, -50, 0, 50), ring(24, -25, 24, 25, 180)]),
    q: g(48, [E(24, -25, 24, 25, -30, -390), L(48, -50, 48, 50)]),
    r: g(36, [L(0, -50, 0, 0), E(22, -28, 22, 22, 180, 300)]),
    s: g(38, [S(C(37, -42, 34, -48, 27, -50, 20, -50), C(20, -50, 10, -50, 3, -45, 3, -38), C(3, -38, 3, -23, 38, -28, 38, -12),
        C(38, -12, 38, -4, 30, 0, 20, 0), C(20, 0, 11, 0, 3, -3, 0, -9))]),
    t: g(30, [L(14, -84, 14, 0), L(0, -50, 30, -50)]),
    u: g(44, [S(L(0, -50, 0, -22), E(22, -22, 22, 22, 180, 0)), L(44, -50, 44, 0)]),
    v: g(44, [L(0, -50, 22, 0, 44, -50)]),
    w: g(60, [L(0, -50, 15, 0, 30, -50, 45, 0, 60, -50)]),
    x: g(42, [L(0, -50, 42, 0), L(42, -50, 0, 0)]),
    y: g(44, [L(0, -50, 22, 0), L(44, -50, 0, 50)]),
    z: g(42, [L(0, -50, 40, -50, 0, 0, 42, 0)]),
};
const OTHER = {
    ' ': g(36, []),
    '-': g(30, [L(4, -40, 26, -40)]),
    "'": g(8, [L(4, -100, 4, -80)]),
    '’': g(8, [L(4, -100, 4, -80)]),
    '.': g(8, [], [[4, -3]]),
};
export const GLYPHS = { ...UPPER, ...LOWER, ...OTHER };

/** accents over (or, the cedilla, under) a letter, for names like José, Zoë, Renée, Muñoz, François */
const MARKS = {
    '́': (c, t) => ({ s: [L(c - 5, t - 6, c + 6, t - 18)] }),                 // acute
    '̀': (c, t) => ({ s: [L(c + 5, t - 6, c - 6, t - 18)] }),                 // grave
    '̂': (c, t) => ({ s: [L(c - 10, t - 6, c, t - 17, c + 10, t - 6)] }),     // circumflex
    '̌': (c, t) => ({ s: [L(c - 10, t - 17, c, t - 6, c + 10, t - 17)] }),    // caron
    '̈': (c, t) => ({ d: [[c - 9, t - 11], [c + 9, t - 11]] }),               // diaeresis
    '̃': (c, t) => ({ s: [C(c - 12, t - 8, c - 6, t - 18, c + 6, t - 4, c + 12, t - 14)] }), // tilde
    '̊': (c, t) => ({ s: [ring(c, t - 13, 6, 6)] }),                           // ring
    '̧': (c) => ({ s: [L(c, 0, c + 3, 7, c - 5, 13)] }),                       // cedilla
};

const isUpper = (ch) => ch !== ch.toLowerCase();

/** A name in the chosen letter case. "Capitalized" keeps letters the writer capitalised inside a word (McKenzie, O'Brien),
 *  unless the whole name was typed in one case. */
export function caseName(name, mode) {
    const s = String(name);
    if (mode === 'upper') return s.toUpperCase();
    if (mode === 'lower') return s.toLowerCase();
    const one = s === s.toUpperCase() || s === s.toLowerCase();
    const body = one ? s.toLowerCase() : s;
    return body.replace(/(^|[\s-])(\p{L})/gu, (m, a, b) => a + b.toUpperCase());
}

/** The names from the box: one per line, spaces tidied, at most MAX_NAMES of MAX_LETTERS letters. */
export function parseNames(text) {
    return String(text ?? '').split(/\r?\n/)
        .map((l) => [...l.normalize('NFC').replace(/[\u0000-\u001F\u007F]/g, '').replace(/\s+/g, ' ').trim()].slice(0, MAX_LETTERS).join('').trim())
        .filter(Boolean)
        .slice(0, MAX_NAMES);
}

/** The letters of a name in letter units from x = 0: strokes, dots, and any character we have no letter for (drawn
 *  from the site's font instead). */
export function shapeName(name) {
    const out = { strokes: [], dots: [], texts: [], width: 0, missing: [] };
    let x = 0;
    const clusters = [...String(name).normalize('NFD').matchAll(/\P{M}\p{M}*/gu)].map((m) => m[0]);
    clusters.forEach((cl, i) => {
        const [base, ...marks] = [...cl];
        const gl = GLYPHS[base];
        if (i > 0) x += SPACING;
        if (!gl) {
            // East Asian characters are a full square wide; drawn 1 writing space tall, other characters about a capital tall
            const wide = /[\u1100-\u11FF\u2E80-\uA4CF\uAC00-\uD7AF\uF900-\uFAFF\uFF00-\uFF60]/u.test(cl);
            const w = wide ? 100 : 60;
            out.texts.push({ x: x + w / 2, ch: cl.normalize('NFC'), wide });
            out.missing.push(cl.normalize('NFC'));
            x += w;
            return;
        }
        const move = (p) => [p[0] + x, p[1]];
        const above = marks.some((m) => m !== '̧');
        gl.s.forEach((st) => out.strokes.push(st.map(move)));
        // an i or j with an accent drops its own dot (í, ï)
        if (!(above && (base === 'i' || base === 'j'))) gl.d.forEach((d) => out.dots.push(move(d)));
        const top = isUpper(base) || 'bdfhklt'.includes(base) ? -100 : -50;
        const c = base === 'i' ? 8 : base === 'j' ? 26 : gl.w / 2;
        marks.forEach((m) => {
            const mk = MARKS[m]?.(c, top);
            if (!mk) return;
            (mk.s || []).forEach((st) => out.strokes.push(st.map(move)));
            (mk.d || []).forEach((d) => out.dots.push(move(d)));
        });
        x += gl.w;
    });
    out.width = x;
    return out;
}

const len = (pts) => pts.reduce((a, p, i) => (i ? a + Math.hypot(p[0] - pts[i - 1][0], p[1] - pts[i - 1][1]) : 0), 0);

/** Dots along a stroke, evenly spaced about `step` apart, one on each end (a closed stroke, like O, has no double dot). */
export function dotsAlong(pts, step) {
    const total = len(pts);
    if (total < 1e-6) return [pts[0]];
    const n = Math.max(1, Math.round(total / step));
    const closed = Math.hypot(pts[0][0] - pts.at(-1)[0], pts[0][1] - pts.at(-1)[1]) < step / 3;
    const want = Array.from({ length: closed ? n : n + 1 }, (_, i) => (i * total) / n);
    const out = [];
    let seg = 0, done = 0;
    for (const d of want) {
        while (seg < pts.length - 2 && done + Math.hypot(pts[seg + 1][0] - pts[seg][0], pts[seg + 1][1] - pts[seg][1]) < d) {
            done += Math.hypot(pts[seg + 1][0] - pts[seg][0], pts[seg + 1][1] - pts[seg][1]);
            seg++;
        }
        const [a, b] = [pts[seg], pts[seg + 1]];
        const l = Math.hypot(b[0] - a[0], b[1] - a[1]) || 1;
        const t = Math.min(1, Math.max(0, (d - done) / l));
        out.push([a[0] + (b[0] - a[0]) * t, a[1] + (b[1] - a[1]) * t]);
    }
    return out;
}

/**
 * One page for one name. Returns sizes in mm inside the print margins:
 * { w, h, S, header: y|null, credit: y, rows: [{ top, mid, base, kind: 'model'|'trace'|'blank' }],
 *   x, sx, k, shape, shrunk, fit } — a letter point (ux, uy) is drawn at (x + ux·k·sx, base + uy·k).
 */
export function layoutPage({ name = '', paper = 'letter', size = 'large', rows = 'fill', blank = 0, header = true } = {}) {
    const [w, h0] = PAPER[paper] ?? PAPER.letter;
    const h = h0 - 1.5;   // never let rounding push the sheet onto a second page
    const S0 = SIZES[size] ?? SIZES.large;
    const top = header ? HEADER : TOP;
    const avail = h - top - FOOTER;
    const pitch = S0 * (1.5 + GAP);
    const fit = Math.max(1, Math.floor((avail + S0 * GAP) / pitch));
    const want = rows === 'fill' ? fit : Math.max(1, Math.min(8, Math.round(Number(rows)) || fit));
    const n = Math.min(want, fit);
    const extra = (avail - (n * S0 * 1.5 + (n - 1) * S0 * GAP)) / n;   // the room left over, shared out between the rows
    const b = Math.max(0, Math.min(Math.round(Number(blank)) || 0, n - 1));

    // the name's width; a long name is squeezed a little, then the whole page's writing is made smaller to fit
    const shape = shapeName(name);
    const room = w - 2 * PAD;
    let S = S0, sx = 1;
    const at = (s) => (shape.width * s) / 100;
    if (at(S) > room) {
        sx = Math.max(SQUEEZE, room / at(S));
        if (at(S) * sx > room) S = (room / sx / shape.width) * 100;
    }
    const k = S / 100;

    const out = [];
    for (let i = 0; i < n; i++) {
        const rowTop = top + extra / 2 + i * (S0 * (1.5 + GAP) + extra) + (S0 - S);   // a smaller writing space sits on the same baseline
        const kind = i === 0 ? 'model' : i >= n - b ? 'blank' : 'trace';
        out.push({ top: rowTop, mid: rowTop + S / 2, base: rowTop + S, kind });
    }
    return { w, h, S, header: header ? 9 : null, credit: h - 1.5, rows: out, x: PAD, sx, k, shape, shrunk: S < S0 - 1e-9 || sx < 1, fit };
}

/** A letter point in mm on a row's baseline. */
export const place = (page, base, [ux, uy]) => [page.x + ux * page.k * page.sx, base + uy * page.k];

/** How thick the solid letters are and how the dots are spaced, from the writing space (mm). */
export function pen(S) {
    return { stroke: S * 0.06, dot: Math.max(0.32, S * 0.022), step: Math.max(1.3, S * 0.08), bigDot: S * 0.045 };
}
