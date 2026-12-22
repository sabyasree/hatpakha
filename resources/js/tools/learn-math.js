// The maths worksheets (App\Support\KidsLearning; pages such as /addition-worksheets/ and /telling-time-worksheets/): the
// rules only, no drawing. Every sheet is made from a seed, so the answer key printed after it is the key of that very
// sheet; tests/js/learn.check.mjs works every answer out again. The drawing is in ./learn-sheets.js.
import { rng } from './word-search.js';

export { rng };

export const shuffle = (list, rand) => {
    const a = [...list];
    for (let i = a.length - 1; i > 0; i--) {
        const j = Math.floor(rand() * (i + 1));
        [a[i], a[j]] = [a[j], a[i]];
    }
    return a;
};
export const int = (rand, lo, hi) => lo + Math.floor(rand() * (hi - lo + 1));
/** `count` items from a pool, none twice until the pool runs out (then it is shuffled again) */
export function take(pool, count, rand) {
    const out = [];
    while (out.length < count && pool.length) out.push(...shuffle(pool, rand).slice(0, count - out.length));
    return out;
}

// ---------- number names ----------
const ONES = ['zero', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve', 'thirteen', 'fourteen',
    'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'];
const TENS = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];
/** 0 to 999 in words: "forty-two", "one hundred", "one hundred five" */
export function numberName(n) {
    if (!Number.isInteger(n) || n < 0 || n > 999) return '';
    if (n < 20) return ONES[n];
    if (n < 100) return TENS[Math.floor(n / 10)] + (n % 10 ? '-' + ONES[n % 10] : '');
    return ONES[Math.floor(n / 100)] + ' hundred' + (n % 100 ? ' ' + numberName(n % 100) : '');
}
export const NAME_RANGES = { '1-10': [1, 10], '1-20': [1, 20], '21-50': [21, 50], '1-50': [1, 50], '51-100': [51, 100], '1-100': [1, 100] };
/** numbers for a number-names sheet, none twice while the range lasts */
export function makeNames({ range = '1-20', count = 14 }, rand) {
    const [lo, hi] = NAME_RANGES[range] ?? NAME_RANGES['1-20'];
    const pool = [];
    for (let n = lo; n <= hi; n++) pool.push(n);
    return take(pool, count, rand);
}

// ---------- addition and subtraction ----------
export const ARITH_RANGES = [5, 10, 20, 100];
/**
 * Every sum a sheet may ask: [a, b] pairs. "Within 10" means the answer (addition) or the first number (subtraction) is
 * at most 10. regroup is asked only within 100: 'no' (no carrying or borrowing), 'yes' (every sum carries or borrows) or 'mixed'.
 */
export function arithPool(op, range, regroup = 'mixed') {
    const pool = [];
    const fits = (a, b) => {
        if (range !== 100 || regroup === 'mixed') return true;
        const carry = op === 'add' ? (a % 10) + (b % 10) >= 10 : (a % 10) < (b % 10);
        return regroup === 'yes' ? carry : !carry;
    };
    if (op === 'add') {
        const [minA, minB, minSum] = { 5: [0, 0, 1], 10: [1, 1, 2], 20: [1, 1, 11], 100: [10, 2, 21] }[range];
        for (let a = minA; a <= range; a++) for (let b = minB; a + b <= range; b++) if (a + b >= minSum && fits(a, b)) pool.push([a, b]);
    } else {
        const [minA, maxA, minB] = { 5: [1, 5, 0], 10: [2, 10, 1], 20: [11, 20, 1], 100: [21, 99, 2] }[range];
        for (let a = minA; a <= maxA; a++) for (let b = minB; b <= (range === 100 ? a - 1 : a); b++) if (fits(a, b)) pool.push([a, b]);
    }
    return pool;
}
export const answer = (op, a, b) => (op === 'add' ? a + b : a - b);
export function makeArith({ op = 'add', range = 10, regroup = 'mixed', count = 20 }, rand) {
    return take(arithPool(op, range, regroup), count, rand).map(([a, b]) => ({ op, a, b, answer: answer(op, a, b) }));
}

// ---------- counting, number bonds, more and less ----------
/** how many things to draw in each box: lo to hi, none twice while the range lasts */
export function makeCounts({ min = 1, max = 10, count = 8 }, rand) {
    const pool = [];
    for (let n = min; n <= max; n++) pool.push(n);
    return take(pool, count, rand);
}
/** number bonds: a whole and its two parts, one part hidden. whole: a number, or 'upto' with max (wholes from 3 to max). */
export function makeBonds({ whole = 10, max = 10, count = 12 }, rand) {
    const pool = [];
    const add = (w) => { for (let a = 0; a <= w; a++) pool.push([w, a]); };
    if (whole === 'upto') for (let w = 3; w <= max; w++) add(w); else add(whole);
    return take(pool, count, rand).map(([w, a]) => ({ whole: w, a, b: w - a, hide: rand() < 0.5 ? 'a' : 'b' }));
}
/** two numbers to compare; equal: whether a pair may be the same (never for "circle the bigger group") */
export function makeCompare({ min = 1, max = 10, count = 5, equal = false }, rand) {
    const pool = [];
    for (let a = min; a <= max; a++) for (let b = min; b <= max; b++) if (a !== b || equal) pool.push([a, b]);
    let list = take(pool, count * 4, rand);
    // a sheet of numbers gets one equal pair at most in every eight, so that "=" is used but rare
    const same = list.filter(([a, b]) => a === b).slice(0, Math.max(1, Math.floor(count / 8)));
    list = [...(equal ? same : []), ...list.filter(([a, b]) => a !== b)].slice(0, count);
    return shuffle(list, rand).map(([a, b]) => ({ a, b, sign: a > b ? '>' : a < b ? '<' : '=' }));
}

// ---------- before, after, between ----------
/**
 * Rows of two or three numbers in counting order with blanks: { full: [6, 7, 8], blank: [true, false, false] }.
 * type: before, after, between, both (before and after) or mixed.
 */
export function makeBeforeAfter({ type = 'mixed', max = 20, count = 16 }, rand) {
    const kinds = type === 'mixed' ? ['before', 'after', 'between', 'both'] : [type];
    const pool = [];
    for (const k of kinds) {
        for (let n = 1; n <= max; n++) {
            if (k === 'before' && n >= 2) pool.push({ type: k, full: [n - 1, n], blank: [true, false] });
            if (k === 'after' && n < max) pool.push({ type: k, full: [n, n + 1], blank: [false, true] });
            if (k === 'between' && n >= 2 && n < max) pool.push({ type: k, full: [n - 1, n, n + 1], blank: [false, true, false] });
            if (k === 'both' && n >= 2 && n < max) pool.push({ type: k, full: [n - 1, n, n + 1], blank: [true, false, true] });
        }
    }
    return take(pool, count, rand);
}

// ---------- hundred chart, skip counting ----------
/** the numbers left out of a hundred chart: about `share` of them, as a sorted list */
export function makeMissing({ to = 100, share = 0.3 }, rand) {
    const all = [];
    for (let n = 1; n <= to; n++) all.push(n);
    return shuffle(all, rand).slice(0, Math.round(to * share)).sort((a, b) => a - b);
}
export const multiples = (by, to) => {
    const out = [];
    for (let n = by; n <= to; n += by) out.push(n);
    return out;
};
/**
 * Number lines for skip counting: { by, values: [5, 10, …], hidden: [false, true, …] }. The first number always shows;
 * blanks 'some' hides about half of the rest, 'most' shows only the first two (enough to see the step).
 */
export function makeSkipLines({ by = 2, count = 6, length = 8, blanks = 'some' }, rand) {
    const steps = by === 'mixed' ? [2, 5, 10] : [by];
    const out = [];
    for (let i = 0; i < count; i++) {
        const step = steps[i % steps.length];
        const start = i < steps.length ? step : step * int(rand, 2, step === 10 ? 5 : 9);
        const values = Array.from({ length }, (_, k) => start + k * step);
        let hidden;
        if (blanks === 'most') hidden = values.map((_, k) => k > 1);
        else {
            const pick = new Set(shuffle([...Array(length - 1).keys()].map((k) => k + 1), rand).slice(0, Math.floor(length / 2)));
            hidden = values.map((_, k) => pick.has(k));
        }
        out.push({ by: step, values, hidden });
    }
    return out;
}

// ---------- telling time ----------
export const TIME_LEVELS = { hour: [0], half: [0, 30], quarter: [0, 15, 30, 45], five: [0, 5, 10, 15, 20, 25, 30, 35, 40, 45, 50, 55] };
/** clock times { h: 1–12, m }, none twice while the level's times last; on "half" and after, most are not o'clock */
export function makeTimes({ level = 'hour', count = 9 }, rand) {
    const minutes = TIME_LEVELS[level] ?? TIME_LEVELS.hour;
    const pool = [];
    for (let h = 1; h <= 12; h++) for (const m of minutes) if (m !== 0 || level === 'hour' || h % 4 === 0) pool.push({ h, m });
    return take(pool, count, rand);
}
export const timeText = ({ h, m }) => `${h}:${String(m).padStart(2, '0')}`;
/** where the hands point, in degrees clockwise from 12: the hour hand moves on with the minutes */
export const handAngles = ({ h, m }) => ({ hour: (h % 12) * 30 + m * 0.5, minute: m * 6 });

// ---------- multiplication tables ----------
export const TABLE_RANGES = { '1-10': [1, 10, 10], '1-12': [1, 12, 12], '2-10': [2, 10, 10], '11-20': [11, 20, 10], '2-20': [2, 20, 10], '21-30': [21, 30, 10] };   // first table, last table, "times" up to
export const tableRows = (n, upTo) => Array.from({ length: upTo }, (_, i) => [n, i + 1, n * (i + 1)]);
/** which answers of a practice sheet are left for the child: a Set of "n×i" keys, about `share` of them */
export function makeTableBlanks({ from, to, upTo, share = 0.5 }, rand) {
    const all = [];
    for (let n = from; n <= to; n++) for (let i = 1; i <= upTo; i++) all.push(`${n}×${i}`);
    return new Set(shuffle(all, rand).slice(0, Math.round(all.length * share)));
}

// ---------- shapes ----------
/** the flat shapes: name, straight sides, corners, and the corner points in a 100 x 100 box (curved shapes have none) */
const regular = (n, r = 46, turn = -90) => Array.from({ length: n }, (_, i) => {
    const a = (turn + i * 360 / n) * Math.PI / 180;
    return [Math.round((50 + r * Math.cos(a)) * 10) / 10, Math.round((50 + r * Math.sin(a)) * 10) / 10];
});
export const SHAPES = [
    { id: 'circle', name: 'circle', sides: 0, corners: 0, round: [46, 46] },
    { id: 'square', name: 'square', sides: 4, corners: 4, points: [[10, 10], [90, 10], [90, 90], [10, 90]] },
    { id: 'triangle', name: 'triangle', sides: 3, corners: 3, points: [[50, 10], [94, 88], [6, 88]] },
    { id: 'rectangle', name: 'rectangle', sides: 4, corners: 4, points: [[4, 24], [96, 24], [96, 76], [4, 76]] },
    { id: 'oval', name: 'oval', sides: 0, corners: 0, round: [47, 30] },
    { id: 'diamond', name: 'diamond', sides: 4, corners: 4, points: [[50, 4], [84, 50], [50, 96], [16, 50]] },
    { id: 'star', name: 'star', sides: 10, corners: 10, points: [[50, 6], [61.2, 36.6], [93.7, 37.8], [68.1, 57.9], [77, 89.2], [50, 71], [23, 89.2], [31.9, 57.9], [6.3, 37.8], [38.8, 36.6]] },
    // a heart is all curves and one point: it is traced and found, never asked about for sides and corners
    { id: 'heart', name: 'heart', sides: null, corners: null, d: 'M50 90 C20 66 6 48 6 31 C6 17 17 8 29 8 C38 8 46 13 50 22 C54 13 62 8 71 8 C83 8 94 17 94 31 C94 48 80 66 50 90 Z' },
    { id: 'pentagon', name: 'pentagon', sides: 5, corners: 5, points: regular(5, 47) },
    { id: 'hexagon', name: 'hexagon', sides: 6, corners: 6, points: regular(6, 47, 0) },
    { id: 'octagon', name: 'octagon', sides: 8, corners: 8, points: regular(8, 47, 22.5) },
];
export const SHAPE_SETS = { first: 4, more: 6, pre: 8, all: 11 };
export const shapeSet = (set) => SHAPES.slice(0, SHAPE_SETS[set] ?? 4);
export const shapeById = (id) => SHAPES.find((s) => s.id === id) ?? null;
/** SVG path data of a shape in its 100 x 100 box */
export function shapePath(s) {
    if (s.d) return s.d;
    if (s.round) {
        const [rx, ry] = s.round;
        return `M${50 + rx} 50 A${rx} ${ry} 0 1 1 ${50 - rx} 50 A${rx} ${ry} 0 1 1 ${50 + rx} 50 Z`;
    }
    return 'M' + s.points.map((p) => p.join(' ')).join(' L') + ' Z';
}
/**
 * "Find the squares": `count` shapes from the first eight, of which 4 to 7 are the one looked for, in a mixed order.
 * Returns the shapes' ids.
 */
const LOOKALIKE = { circle: ['oval'], oval: ['circle'], square: ['rectangle', 'diamond'], rectangle: ['square'], diamond: ['square'] };
export function makeFind({ target, count = 15 }, rand) {
    const others = shapeSet('pre').map((s) => s.id).filter((id) => id !== target);
    const hits = int(rand, 4, 7);
    // the look-alikes are always there, twice each: finding squares means telling them from rectangles
    const list = [...Array(hits).fill(target), ...(LOOKALIKE[target] ?? []).flatMap((id) => [id, id])];
    while (list.length < count) list.push(...shuffle(others, rand).slice(0, count - list.length));
    return shuffle(list, rand);
}

export const chunk = (list, n) => {
    const out = [];
    for (let i = 0; i < list.length; i += n) out.push(list.slice(i, i + n));
    return out;
};
