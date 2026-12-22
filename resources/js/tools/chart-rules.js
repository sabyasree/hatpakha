// The printable makers for parents and teachers (App\Support\ChartMakers): the rules, with no drawing in them, so that
// tests/js/chart.check.mjs can run them in node. What is typed is cleaned here (control characters out, lengths and row
// counts capped) and every sheet's measurements are worked out in millimetres so that nothing leaves the page.
// The drawing is in ./chart-sheets.js, the page's controls in ./chart-page.js.
import { PAPER } from './pack-sheets.js';

/** the printable area in mm, upright or sideways */
export const sheetSize = (paper, landscape = false) => {
    const [w, h] = PAPER[paper === 'a4' ? 'a4' : 'letter'];
    return landscape ? [h, w] : [w, h];
};

/** one typed line: control characters and runs of spaces out, cut to `max` characters */
export const clean = (s, max = 60) => [...String(s ?? '').replace(/[\u0000-\u001f\u007f\u2028\u2029]+/g, ' ').replace(/\s+/g, ' ').trim()].slice(0, max).join('').trim();

/** a typed list, one item to a line: { items, left, cut } where `left` is how many lines did not fit and `cut` how many of the lines kept were too long and lost their end */
export function parseList(text, { max = 10, len = 40 } = {}) {
    const typed = String(text ?? '').split(/\r?\n/).map((l) => clean(l, 400)).filter(Boolean);
    const kept = typed.slice(0, max);
    return { items: kept.map((l) => clean(l, len)), left: Math.max(0, typed.length - max), cut: kept.filter((l) => [...l].length > len).length };
}

const TIME = /^(\d{1,2}[:.]\d{2}(?:\s*[ap]\.?m\.?)?|\d{1,2}\s*[ap]\.?m\.?)(?:\s*[-–|,]\s*|\s+)(.+)$/i;
/** the small pictures a routine row may carry: only where the word plainly names the thing */
const ICON_WORDS = [
    ['moon', /\b(lights? out|good ?night)\b/i],
    ['bed', /\b(bed|sleep|nap)\b/i],
    ['sun', /\b(wake|get up|rise)\b/i],
    ['book', /\b(read|reading|book|books|story|homework|study)\b/i],
    ['clock', /\b(alarm|timer|on time)\b/i],
];
export const ICONS = ['sun', 'moon', 'star', 'book', 'bed', 'clock'];
export const iconFor = (task) => (ICON_WORDS.find(([, re]) => re.test(task)) ?? [null])[0];

/** a routine's rows: "7:00 Wake up" → { time: '7:00', task: 'Wake up', icon: 'sun' }; a line without a time has none */
export function parseRoutine(text, max = 10) {
    const { items, left, cut } = parseList(text, { max, len: 80 });
    return {
        cut,
        rows: items.map((line) => {
            const m = TIME.exec(line);
            const task = m ? m[2].trim() : line;
            return { time: m ? m[1].replace(/\s+/g, ' ').replace('.', ':').replace(/([ap])\.?m\.?$/i, (x, a) => `${a.toLowerCase()}m`) : '', task, icon: iconFor(task) };
        }),
        left,
    };
}

export const DAYS = {
    mon7: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
    sun7: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
    mon6: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
    mon5: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'],
};
export const DAY_NAMES = { Mon: 'Monday', Tue: 'Tuesday', Wed: 'Wednesday', Thu: 'Thursday', Fri: 'Friday', Sat: 'Saturday', Sun: 'Sunday' };
export const days = (key) => DAYS[key] ?? DAYS.mon7;

/** "Maya" → "Maya’s Reward Chart", "James" → "James’ Reward Chart"; no name → the plain title */
export const titled = (name, what) => (name ? `${name}${/s$/i.test(name) ? '’' : '’s'} ${what}` : what);

/** a rough width of a line of text in mm, for where the browser cannot measure (node, a missing canvas) */
export const roughWidth = (text, pt, bold = true) => [...text].reduce((w, ch) => w + (/[\u0900-\u0dff]/.test(ch) ? 0.72 : /[A-ZMW@%]/.test(ch) ? 0.7 : /[ilj.,'’!|:; ]/.test(ch) ? 0.3 : /[mw]/.test(ch) ? 0.86 : 0.56), 0) * pt * 0.3528 * (bold ? 1.04 : 1);

/** the largest size (pt) between minPt and maxPt at which the text is no wider than maxMm; `measure(text, pt)` gives mm */
export function fitPt(text, maxMm, maxPt, minPt = 8, measure = roughWidth) {
    if (!text) return maxPt;
    const at = measure(text, maxPt);
    if (at <= maxMm) return maxPt;
    return Math.max(minPt, Math.floor(maxPt * (maxMm / at) * 10) / 10);
}

/**
 * A table of boxes (days across, tasks down, or the other way): the measurements in mm that keep it on the sheet.
 * `room` is the height left for the table; a row is never taller than `maxRow`.
 */
export function gridPlan({ W, room, cols, rows, headW = null, maxRow = 30, headH = 11 }) {
    const hw = headW ?? Math.min(70, Math.max(34, W * (cols <= 5 ? 0.34 : cols <= 7 ? 0.28 : 0.2)));
    const colW = (W - hw) / Math.max(cols, 1);
    const rowH = Math.min(maxRow, (room - headH) / Math.max(rows, 1));
    const mark = Math.min(colW, rowH) * (rowH < 9 ? 0.68 : 0.62);
    const pt = rowH >= 16 ? 13 : rowH >= 12 ? 11.5 : rowH >= 9 ? 10 : 8.5;
    return { headW: hw, colW, headH, rowH, mark, pt, height: headH + rowH * rows, width: W };
}

/** N shapes to color in on a reward chart: how many to a row and how big, inside W x room mm */
export function starsPlan(n, W, room) {
    const perRow = n > 20 ? 6 : 5;
    const rows = Math.ceil(n / perRow);
    const cell = Math.min(W / perRow, room / rows, 40);
    return { perRow, rows, cell, size: cell * 0.8, width: cell * perRow, height: cell * rows };
}

/** the cards of a sheet (name tags, labels, bookmarks): columns, rows and a card's size in mm, with `gap` between them */
export const CARD_SHEETS = {
    'tags-8': [2, 4], 'tags-10': [2, 5],
    'labels-large': [1, 5], 'labels-medium': [2, 6], 'labels-small': [3, 8],
    'book-8': [2, 4], 'book-10': [2, 5],
    bookmarks: [4, 1],
};
export function cardPlan(key, W, H, { gap = 0, foot = 6, maxH = null } = {}) {
    const [cols, rows] = CARD_SHEETS[key];
    const w = (W - gap * (cols - 1)) / cols;
    let h = (H - foot - gap * (rows - 1)) / rows;
    if (maxH) h = Math.min(h, maxH);
    return { cols, rows, per: cols * rows, w, h, gap, width: cols * w + gap * (cols - 1), height: rows * h + gap * (rows - 1) };
}

/** a list cut into sheets of `per`; an empty list gives one sheet of blanks (nulls) */
export function sheetsOf(items, per, { fill = false } = {}) {
    if (!items.length) return [Array(per).fill(null)];
    if (fill && items.length < per) return [Array.from({ length: per }, (_, i) => items[i % items.length])];
    const out = [];
    for (let i = 0; i < items.length; i += per) out.push(items.slice(i, i + per));
    return out;
}

/** a time table's subjects: one line for each day, the periods with commas between them ("Mon: Maths, Science") */
export function timetableCells(text, nDays, nCols) {
    const lines = String(text ?? '').split(/\r?\n/).map((l) => l.trim()).filter(Boolean).slice(0, nDays);
    return Array.from({ length: nDays }, (_, d) => {
        const line = (lines[d] ?? '').replace(/^\s*(mon|tue|wed|thu|fri|sat|sun)[a-z]*\s*[:\-–]\s*/i, '');
        const parts = line.split(/[,;|\t]/).map((p) => clean(p, 22));
        return Array.from({ length: nCols }, (_, c) => parts[c] ?? '');
    });
}

/** the ready choices of the certificate and the sign, and what a page may be asked for */
export const BORDERS = ['lines', 'stars', 'dots', 'ribbons'];
export const ACCENTS = { black: '#13212C', red: '#CB1B32' };   // the one optional accent is the logo's red: it prints as a mid gray
export const accentOf = (key) => ACCENTS[key] ?? ACCENTS.black;

/** the points of a five-pointed star in a box of `s`, as path data */
export function starPath(cx, cy, r, inner = 0.42) {
    let d = '';
    for (let i = 0; i < 10; i++) {
        const a = -Math.PI / 2 + i * Math.PI / 5;
        const q = i % 2 ? r * inner : r;
        d += `${i ? 'L' : 'M'}${(cx + q * Math.cos(a)).toFixed(2)} ${(cy + q * Math.sin(a)).toFixed(2)}`;
    }
    return d + 'Z';
}

/** where the small marks of a border sit: evenly along the four sides of a w x h box, `step` apart at most, `inset` in */
export function borderMarks(w, h, inset, step) {
    const out = [];
    const nx = Math.max(2, Math.round((w - 2 * inset) / step));
    const ny = Math.max(2, Math.round((h - 2 * inset) / step));
    for (let i = 0; i <= nx; i++) {
        const x = inset + (w - 2 * inset) * i / nx;
        out.push([x, inset], [x, h - inset]);
    }
    for (let j = 1; j < ny; j++) {
        const y = inset + (h - 2 * inset) * j / ny;
        out.push([inset, y], [w - inset, y]);
    }
    return out;
}

/**
 * A sticker path: n circles in rows of `perRow`, the rows running left to right and back again like a winding road,
 * and a star at the end below the last row. Centers in mm inside W x room; every circle stays on the sheet.
 */
export function pathPlan(n, W, room, perRow = 5) {
    const rows = Math.ceil(n / perRow);
    const pitchX = W / perRow;
    const pitchY = Math.min(room / (rows + 1), 46);
    const r = Math.min(pitchX, pitchY) * 0.5 - 3.2;
    const pts = [];
    for (let i = 0; i < n; i++) {
        const row = Math.floor(i / perRow);
        const k = i % perRow;
        const col = row % 2 ? perRow - 1 - k : k;
        pts.push([pitchX * (col + 0.5), pitchY * (row + 0.5)]);
    }
    const last = pts[n - 1];
    return { rows, r, pts, star: [W / 2, pitchY * (rows + 0.5)], starR: Math.min(pitchY * 0.5 - 1, 20), height: pitchY * (rows + 1), last };
}

/**
 * How many lines of each typed list fit on a sheet, and how long a line may be: kind of page => field => [lines, characters].
 * The sheets cut a list here (./chart-sheets.js); the check makes sure every ready list of a page fits (tests/js/chart.check.mjs).
 */
export const CAPS = {
    reward: { tasks: [6, 60], kids: [30, 40] },
    potty: { steps: [6, 30] },
    chore: { chores: [10, 60], kids: [6, 24] },
    behavior: { goals: [6, 60], periods: [9, 24] },
    planner: { parts: [6, 20] },
    timetable: { periods: [9, 16] },
    certificate: { names: [40, 40] },
    nametags: { names: [120, 40] },
    labels: { words: [120, 40] },
    booklabels: { subjects: [40, 26] },
    bookmarks: { names: [40, 40] },
    routine: { morning: [10, 80], after: [10, 80], bed: [10, 80] },
};
