// Tracing sheets (App\Support\TracingSheets): the drawing rules, pure (no DOM). The page script is ./trace-page.js;
// checked by tests/js/trace.check.mjs (node tests/js/trace.check.mjs → "ok").
//
// Three kinds of thing are traced:
//  - English letters and numerals: the site's own single-line "ball and stick" letters (./name-tracing.js) and the
//    numerals below, drawn as strokes, so a tracing row is real dots along the middle of each stroke.
//  - Pre-writing patterns (standing, sleeping and slanting lines, curves, zigzags, waves, loops, circles): paths.
//  - Devanagari and Bengali: the letters of a font, drawn by the page script as a dotted outline (a conjunct or a matra
//    is shaped by the browser, never built here); this file only decides sizes and places, from widths the page measures.
//
// Letter units, as in name-tracing.js: baseline y = 0, midline y = -50, top line y = -100, tails reach y = 50.
import { GLYPHS, dotsAlong } from './name-tracing.js';

export { dotsAlong };

/** The room for a sheet's body in mm: [width, height] under the frame's head, name line and instruction line (pack-sheets.js). */
export const BODY = { letter: [192, 254 - 18 - 10 - 8 - 9], a4: [186, 272 - 18 - 10 - 8 - 9] };
export const LINES = { min: 4, max: 10 };
const SPACING = 14;   // between two letters of a word, letter units
const PAD = 4;        // mm from the body's edge to the first letter
const MODEL = 46;     // mm for the large model at the top of a one-item page

// ---------- numerals (the same construction as the letters) ----------
const L = (...p) => { const out = []; for (let i = 0; i < p.length; i += 2) out.push([p[i], p[i + 1]]); return out; };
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
const S = (...parts) => parts.flat().filter((p, i, all) => i === 0 || Math.hypot(p[0] - all[i - 1][0], p[1] - all[i - 1][1]) > 0.01);
const g = (w, s) => ({ w, s, d: [] });

export const DIGITS = {
    0: g(56, [E(28, -50, 28, 50, -90, -450)]),
    1: g(26, [L(2, -78, 24, -100, 24, 0)]),
    2: g(56, [S(E(29, -72, 25, 28, -180, 40), L(48.2, -54, 2, 0, 56, 0))]),
    3: g(54, [S(E(26, -75, 24, 25, -160, 90), E(26, -25, 27, 25, -90, 160))]),
    4: g(56, [L(8, -100, 8, -40, 56, -40), L(42, -100, 42, 0)]),
    5: g(56, [S(L(10, -100, 10, -53), E(27, -30, 27, 30, -130, 150)), L(10, -100, 52, -100)]),
    6: g(56, [S(C(46, -100, 22, -92, 2, -62, 2, -28), E(28, -28, 26, 28, 180, -180))]),
    7: g(54, [L(0, -100, 54, -100, 18, 0)]),
    8: g(56, [S(E(28, -76, 21, 24, -30, -270), E(28, -26, 26, 26, -90, 270), E(28, -76, 21, 24, 90, -30))]),
    9: g(56, [E(28, -68, 26, 32, -30, -390), L(54, -100, 54, 0)]),
};
export const NUMBER_WORDS = ['zero', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve', 'thirteen',
    'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen', 'twenty'];

const ALL = { ...GLYPHS, ...DIGITS };

/**
 * Where the pencil first touches each letter, [x, y] in letter units: the big dot on a tracing letter. The strokes in
 * name-tracing.js are stored for drawing, not in writing order (several stems run upward), so the start is written
 * here, the way print letters are taught: from the top, and round letters from the "two o'clock" point.
 */
export const START = {
    A: [30, -100], B: [0, -100], C: [60, -82], D: [0, -100], E: [0, -100], F: [0, -100], G: [63.6, -82], H: [0, -100], I: [20, -100],
    J: [46, -100], K: [0, -100], L: [0, -100], M: [0, -100], N: [0, -100], O: [40, -100], P: [0, -100], Q: [40, -100], R: [0, -100],
    S: [57, -84], T: [30, -100], U: [0, -100], V: [0, -100], W: [0, -100], X: [0, -100], Y: [0, -100], Z: [0, -100],
    a: [44.8, -37.5], b: [0, -100], c: [41.6, -41], d: [44.8, -37.5], e: [1, -25], f: [40, -93], g: [44.8, -37.5], h: [0, -100], i: [8, -50],
    j: [26, -50], k: [0, -100], l: [4, -100], m: [0, -50], n: [0, -50], o: [24, -50], p: [0, -50], q: [44.8, -37.5], r: [0, -50],
    s: [37, -42], t: [14, -84], u: [0, -50], v: [0, -50], w: [0, -50], x: [0, -50], y: [0, -50], z: [0, -50],
    0: [28, -100], 1: [2, -78], 2: [4, -72], 3: [3.4, -83.6], 4: [8, -100], 5: [10, -100], 6: [46, -100], 7: [0, -100], 8: [46.2, -88], 9: [50.5, -84],
};

/** A word in letter units from x = 0: { strokes, dots (the dot of i and j), starts (one per letter), width }. */
export function shape(text) {
    const out = { strokes: [], dots: [], starts: [], width: 0 };
    let x = 0;
    [...String(text)].forEach((ch, i) => {
        const gl = ALL[ch];
        if (!gl) return;
        if (i > 0) x += SPACING;
        const move = (p) => [p[0] + x, p[1]];
        gl.s.forEach((st) => out.strokes.push(st.map(move)));
        gl.d.forEach((d) => out.dots.push(move(d)));
        if (START[ch]) out.starts.push(move(START[ch]));
        x += gl.w;
    });
    out.width = x;
    return out;
}
export const known = (text) => [...String(text)].every((ch) => ch in ALL);

// ---------- pre-writing patterns ----------
// Each makes the strokes of one row in a band 100 units tall (y from -100 at the top to 0), `wu` units wide. `v` is the
// row's turn (0, 1, 2 …), so a page of one pattern can change direction from row to row. Every stroke begins where the
// pencil starts and runs the way the hand moves.
// one shape after another along the row: `w` is how wide one is, so the last one ends inside the row
const span = (wu, first, step, w, fn) => { const out = []; for (let x = first; x + w <= wu || !out.length; x += step) out.push(fn(x)); return out; };
export const PATTERNS = {
    standing: (wu) => span(wu, 16, 36, 4, (x) => L(x, -100, x, 0)),
    sleeping: (wu) => span(wu, 6, 96, 70, (x) => L(x, -50, x + 70, -50)),
    slanting: (wu, v = 0) => span(wu, 10, 58, 46, (x) => (v % 2 ? L(x + 46, -100, x, 0) : L(x, -100, x + 46, 0))),
    curves: (wu, v = 0) => span(wu, 8, 92, 68, (x) => (v % 2 ? E(x + 34, -8, 34, 84, 180, 360) : E(x + 34, -92, 34, 84, 180, 0))),
    zigzag: (wu) => { const p = []; for (let x = 8, up = true; x <= wu - 12; x += 34, up = !up) p.push([x, up ? -100 : 0]); return [p]; },
    waves: (wu) => { const p = []; for (let x = 8; x <= wu - 12; x += 4) p.push([x, -50 - 44 * Math.sin(((x - 8) / 120) * 2 * Math.PI)]); return [p]; },
    loops: (wu) => {
        const p = [];
        const turns = Math.max(1, Math.floor((wu - 40) / 69.1));
        for (let i = 0; i <= turns * 40; i++) { const t = (i / 40) * 2 * Math.PI; p.push([16 + 11 * t + 22 * Math.sin(t), -50 + 46 * Math.cos(t)]); }
        return [p];
    },
    circles: (wu) => span(wu, 6, 112, 96, (x) => E(x + 48, -50, 48, 48, -90, -450)),
    // lines to cut along with scissors (the cutting practice page): each strip is cut from its left end, the snips from its top edge
    snips: (wu) => span(wu, 34, 46, 4, (x) => L(x, -100, x, -48)),
    cutstraight: (wu) => [L(16, -50, wu - 14, -50)],
    cutzigzag: (wu) => { const p = []; for (let x = 16, up = true; x <= wu - 14; x += 42, up = !up) p.push([x, up ? -72 : -28]); return [p]; },
    cutwaves: (wu) => { const p = []; for (let x = 16; x <= wu - 14; x += 4) p.push([x, -50 - 24 * Math.sin(((x - 16) / 150) * 2 * Math.PI)]); return [p]; },
    cutcurves: (wu) => { const hills = span(wu, 16, 96, 96, (x) => E(x + 48, -22, 48, 54, 180, 360)); return hills.length ? [S(...hills)] : []; },
};
export const PATTERN_KEYS = Object.keys(PATTERNS);

// ---------- sizes ----------
/**
 * How a row is built for a kind of writing, as parts of the writing space S (top line or headline down to the baseline):
 * `above` and `below` are the room over and under it, `max` the largest S in mm, `gap` the least room between two rows.
 *  - latin: capitals fill S, tails hang half an S below.
 *  - font (Devanagari, Bengali): the letters hang from the headline; signs sit above it (ि ी े, ই ঈ, রেফ) and below the
 *    baseline (ु ू ृ, ু ূ ৃ), so both sides get half a writing space.
 *  - pattern: the band alone.
 */
export const BANDS = {
    latin: { above: 0.06, below: 0.5, max: 22, gap: 2.5 },
    font: { above: 0.55, below: 0.5, max: 15, gap: 1.5 },
    pattern: { above: 0.04, below: 0.04, max: 30, gap: 5 },
    cut: { above: 0, below: 0, max: 80, gap: 0 },   // strips to cut apart: they fill the page edge to edge
};
const clampLines = (n) => Math.min(LINES.max, Math.max(LINES.min, Math.round(Number(n)) || 6));

/** The writing space that lets `rows` rows share `room` mm. */
export function sizeFor(kind, room, rows) {
    const b = BANDS[kind];
    const pitch = room / rows;
    return { S: Math.min(b.max, (pitch - b.gap) / (b.above + 1 + b.below)), pitch };
}
const rowAt = (kind, y0, pitch, S, i) => {
    const b = BANDS[kind];
    const band = (b.above + 1 + b.below) * S;
    const top = y0 + i * pitch + (pitch - band) / 2 + b.above * S;
    return { top, base: top + S, S };
};
/** `n` copies of something `w` wide, spread evenly from PAD to the right edge: their left edges. */
const spread = (W, w, n) => {
    if (n <= 1) return [PAD];
    const free = W - 2 * PAD - n * w;
    return Array.from({ length: n }, (_, i) => PAD + i * (w + free / (n - 1)));
};
const copies = (W, w, gap, most = 12) => Math.max(1, Math.min(most, Math.floor((W - 2 * PAD + gap) / (w + gap))));

/**
 * One item on a page of its own: a large model on top, rows to trace, rows to write alone.
 *  item: { units: [text, ...] (what the tracing rows repeat, in turn), model: text, word: [text, ...]|null }
 *  width(text, S) → mm. Returns { model: { text, x, top, base, S, h }, rows: [{ top, base, S, kind, cells: [{ x, text }] }] }.
 */
export function singlePage({ kind = 'latin', item, width, paper = 'letter', lines = 6, blank = 2, words = true }) {
    const [W, H] = BODY[paper] ?? BODY.letter;
    const b = BANDS[kind];
    const n = clampLines(lines);
    const ratio = b.above + 1 + b.below;
    // the model: as large as its zone allows, never wider than half the sheet
    let MS = (MODEL - 6) / ratio;
    const mw = width(item.model, MS);
    if (mw > W * 0.42) MS *= (W * 0.42) / mw;
    const model = { text: item.model, x: PAD + 2, top: 3 + b.above * MS, base: 3 + b.above * MS + MS, S: MS, h: MODEL, w: width(item.model, MS) };

    const room = H - MODEL;
    let { S, pitch } = sizeFor(kind, room, n);
    const widest = Math.max(...item.units.map((u) => width(u, S)), ...(words && item.word ? item.word.map((w) => width(w, S)) : [0]));
    if (widest > W - 2 * PAD) S *= (W - 2 * PAD) / widest;
    const hasWord = Boolean(words && item.word && item.word.length);
    const blanks = Math.max(0, Math.min(Math.round(Number(blank)) || 0, n - 1 - (hasWord ? 1 : 0)));
    const traced = n - blanks - (hasWord ? 1 : 0);
    const rows = [];
    for (let i = 0; i < n; i++) {
        const r = rowAt(kind, MODEL, pitch, S, i);
        if (i < traced) {
            const text = item.units[i % item.units.length];
            const w = width(text, S);
            const count = copies(W, w, S * (kind === 'latin' ? 0.55 : 0.5));
            rows.push({ ...r, kind: 'trace', cells: spread(W, w, count).map((x) => ({ x, text })) });
        } else if (hasWord && i === traced) {
            // the words side by side, as many as fit, spread across the line
            const fit = [];
            let used = 0;
            for (const w of item.word) {
                const ww = width(w, S);
                if (used + ww + (fit.length ? S * 0.9 : 0) > W - 2 * PAD) break;
                used += ww + (fit.length ? S * 0.9 : 0);
                fit.push([w, ww]);
            }
            const free = W - 2 * PAD - fit.reduce((a, [, ww]) => a + ww, 0);
            let x = PAD;
            const cells = fit.map(([text, ww]) => { const c = { x, text }; x += ww + (fit.length > 1 ? free / (fit.length - 1) : 0); return c; });
            rows.push({ ...r, kind: 'word', cells });
        } else {
            rows.push({ ...r, kind: 'blank', cells: [] });
        }
    }
    return { W, H, model, rows, S };
}

/**
 * Several items to a page, one row each: the item in solid letters, copies to trace, then room to write alone.
 *  item: { model: text, cells: [text, ...]|null (a table row: every cell is traced, evenly spaced), dots: n|null, word: text|null }
 * Returns pages: [{ rows: [{ top, base, S, item, cells: [{ x, text, solid }], dots: { x, n }|null, word: { x, text }|null }] }].
 */
export function rowPages({ kind = 'latin', items, width, paper = 'letter', lines = 8, dotW = () => 0 }) {
    const [W, H] = BODY[paper] ?? BODY.letter;
    const n = clampLines(lines);
    let { S, pitch } = sizeFor(kind, H, n);
    const gap = (s) => s * (kind === 'latin' ? 0.6 : 0.55);
    // one size for the whole print: the widest row decides
    const need = (it, s) => {
        if (it.cells) return it.cells.reduce((a, c) => Math.max(a, width(c, s)), 0) * it.cells.length * 1.12;
        const m = width(it.model, s);
        return PAD * 2 + m * 3 + gap(s) * 3 + (it.dots ? dotW(it.dots, s) + gap(s) : 0) + (it.word ? width(it.word, s) + gap(s) : 0);
    };
    const worst = Math.max(...items.map((it) => need(it, S)));
    if (worst > W) S *= W / worst;

    const pages = [];
    items.forEach((it, i) => {
        if (i % n === 0) pages.push({ rows: [] });
        const r = rowAt(kind, 0, pitch, S, i % n);
        const row = { ...r, item: it, cells: [], dots: null, word: null };
        if (it.cells) {
            const col = (W - 2 * PAD) / it.cells.length;
            row.cells = it.cells.map((text, k) => ({ x: PAD + k * col + (col - width(text, S)) / 2, text, solid: k === 0 }));
        } else {
            const m = width(it.model, S);
            let x = PAD;
            row.cells.push({ x, text: it.model, solid: true });
            x += m + gap(S);
            if (it.dots) { row.dots = { x, n: it.dots }; x += dotW(it.dots, S) + gap(S); }
            let end = W - PAD;
            if (it.word) { const ww = width(it.word, S); row.word = { x: end - ww, text: it.word }; end -= ww + gap(S); }
            // copies to trace: over a little more than half of what is left; the rest stays empty for the child's own
            const limit = it.word ? end : x + (end - x) * 0.6;
            let made = 0;
            while (made < 2 || x + m <= limit) {
                if (x + m > end + 0.01) break;
                row.cells.push({ x, text: it.model, solid: false });
                x += m + gap(S);
                made++;
                if (made >= 8) break;
            }
        }
        pages.at(-1).rows.push(row);
    });
    return { W, H, S, pages };
}

/**
 * Pre-writing pages. `single`: one pattern to a page, `lines` rows of it (the last `blank` rows show only where to
 * start). Otherwise the chosen patterns take turns down the page until it is full.
 * Returns pages: [{ pattern|null, rows: [{ top, base, S, pattern, v, strokes (mm), faint }] }].
 */
export function patternPages({ patterns, single = true, paper = 'letter', lines = 6, blank = 0, band = 'pattern' }) {
    const [W, H] = BODY[paper] ?? BODY.letter;
    const list = patterns.filter((p) => p in PATTERNS);
    if (!list.length) return { W, H, S: 0, pages: [] };
    const n = clampLines(lines);
    const { S, pitch } = sizeFor(band, H, n);
    const wu = ((W - 2 * PAD) / S) * 100;
    const make = (p, v) => PATTERNS[p](wu, v).map((st) => st.map(([x, y]) => [PAD + (x * S) / 100, (y * S) / 100]));
    const blanks = Math.max(0, Math.min(Math.round(Number(blank)) || 0, n - 1));
    const pages = [];
    const row = (i, p, v, faint) => ({ ...rowAt(band, 0, pitch, S, i), pattern: p, v, strokes: make(p, v), faint });
    if (single) {
        for (const p of list) pages.push({ pattern: p, rows: Array.from({ length: n }, (_, i) => row(i, p, i, i >= n - blanks)) });
    } else {
        const count = Math.ceil(list.length / n);
        for (let pg = 0; pg < count; pg++) {
            // a page that the chosen patterns do not fill goes round them again, turned the other way
            pages.push({ pattern: null, rows: Array.from({ length: n }, (_, i) => { const k = pg * n + i; return row(i, list[k % list.length], Math.floor(k / list.length), false); }) });
        }
    }
    return { W, H, S, pages };
}

/** The counting dots beside a numeral: rows of `per`, in fives. Returns { r, pts: [[x, y]], w, h } in mm from the block's top left. */
export function countDots(n, r, per = 10) {
    const step = r * 2.7;
    const pts = [];
    for (let i = 0; i < n; i++) {
        const c = i % per;
        pts.push([r + c * step + Math.floor(c / 5) * r * 1.2, r + Math.floor(i / per) * step]);
    }
    const cols = Math.min(n, per);
    return { r, pts, w: cols ? 2 * r + (cols - 1) * step + Math.floor((cols - 1) / 5) * r * 1.2 : 0, h: n ? 2 * r + Math.floor((n - 1) / per) * step : 0 };
}

/** How the pen looks for a writing space of S mm. */
export const pen = (S) => ({ stroke: S * 0.06, dot: Math.max(0.3, S * 0.022), step: Math.max(1.25, S * 0.08), start: Math.max(0.75, S * 0.05) });

// ---------- the other sheets of a letter page and a number page ----------
/** A small repeatable random source (the same sheet every time for the same letter). */
export function rng(seed) {
    let a = (seed >>> 0) || 1;
    return () => { a = (Math.imul(a, 1664525) + 1013904223) >>> 0; return a / 4294967296; };
}
const shuffled = (list, rand) => { const a = [...list]; for (let i = a.length - 1; i > 0; i--) { const j = Math.floor(rand() * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; } return a; };

/**
 * "Find and circle": a grid of letters or numerals in which the targets hide among others. Every row has two or three
 * targets, never side by side with themselves more than twice, and the others take turns so each appears.
 * Returns { cells: [[text, ...], ...], count } (count = how many targets there are to find).
 */
export function findGrid({ targets, pool, rows = 6, cols = 6, seed = 1 }) {
    const rand = rng(seed);
    const others = pool.filter((x) => !targets.includes(x));
    let bag = [];
    const next = () => { if (!bag.length) bag = shuffled(others, rand); return bag.pop(); };
    const cells = [];
    let count = 0;
    for (let r = 0; r < rows; r++) {
        const k = 2 + (rand() < 0.5 ? 1 : 0);
        const at = new Set(shuffled([...Array(cols).keys()], rand).slice(0, k));
        cells.push(Array.from({ length: cols }, (_, c) => {
            if (!at.has(c)) return next();
            count++;
            return targets[(r + c) % targets.length];
        }));
    }
    return { cells, count };
}

/** Rows to write alone: a model at the start of each line, the rest empty. Returns { W, H, S, rows: [{ top, base, S, text }] }. */
export function writeRows({ kind = 'latin', units, paper = 'letter', lines = 6 }) {
    const [W, H] = BODY[paper] ?? BODY.letter;
    const n = clampLines(lines);
    const { S, pitch } = sizeFor(kind, H, n);
    return { W, H, S, x: PAD, rows: Array.from({ length: n }, (_, i) => ({ ...rowAt(kind, 0, pitch, S, i), text: units[i % units.length] })) };
}

/** A ten frame: two rows of five boxes, filled from the top left. Returns the ten boxes as [col, row, filled]. */
export const tenFrame = (n) => Array.from({ length: 10 }, (_, i) => [i % 5, Math.floor(i / 5), i < n]);
