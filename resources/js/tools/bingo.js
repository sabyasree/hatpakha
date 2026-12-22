// D393 Bingo card generator: the rules, kept apart from the page (resources/js/tools/bingo-page.js) so they can be checked
// in node (tests/js/bingo.check.mjs). A set is made from a seed, so the same set number always gives the same cards.
// Classic US bingo: 75 balls, B 1-15, I 16-30, N 31-45, G 46-60, O 61-75, five numbers per column, a FREE centre.

export const COLUMNS = [['B', 1], ['I', 16], ['N', 31], ['G', 46], ['O', 61]];   // letter, first number (15 in each)
export const SIZES = [3, 4, 5];
export const MAX_CARDS = 100;
export const MAX_WORD = 40;      // characters in one square; longer ones are cut and reported
export const MAX_WORDS = 300;

/** A small seeded random number generator (mulberry32): the same seed always gives the same run. */
export function rng(seed) {
    let a = seed >>> 0;
    return () => {
        a = (a + 0x6D2B79F5) >>> 0;
        let t = a;
        t = Math.imul(t ^ (t >>> 15), t | 1);
        t ^= t + Math.imul(t ^ (t >>> 7), t | 61);
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}

/** A set number the reader can see and type again: 1 to 999999. */
export const newSeed = () => 1 + Math.floor(Math.random() * 999999);

export function shuffle(list, rand) {
    const a = list.slice();
    for (let i = a.length - 1; i > 0; i--) {
        const j = Math.floor(rand() * (i + 1));
        [a[i], a[j]] = [a[j], a[i]];
    }
    return a;
}

/** The pasted list as words: one per line (commas too), trimmed, inner spaces tidied, repeats (any case) left out. */
export function parseWords(text) {
    const seen = new Set();
    const words = [];
    let cut = 0;
    let repeats = 0;
    for (let line of String(text ?? '').split(/[\n\r,]+/)) {
        line = line.replace(/\s+/g, ' ').trim();
        if (!line) continue;
        if (line.length > MAX_WORD) { line = line.slice(0, MAX_WORD).trim(); cut++; }
        const key = line.toLowerCase();
        if (seen.has(key)) { repeats++; continue; }
        seen.add(key);
        if (words.length < MAX_WORDS) words.push(line);
    }
    return { words, cut, repeats };
}

/** A free square only sits in the middle of an odd grid (3x3, 5x5). */
export const hasFree = (size, free) => Boolean(free) && size % 2 === 1;
export const squares = (size, free) => size * size - (hasFree(size, free) ? 1 : 0);

/** How many words a card of this size needs, and how many more the list needs (0 when it is enough). */
export function wordsNeeded(size, free, count) {
    const need = squares(size, free);
    return { need, more: Math.max(0, need - count) };
}

/** How many different cards the words allow (capped): choosing and ordering `k` of `n`. */
function arrangements(n, k, cap) {
    let x = 1;
    for (let i = 0; i < k; i++) { x *= n - i; if (x >= cap) return cap; }
    return x;
}

/**
 * One classic card: 5 columns of 5 numbers from each column's 15, in random order (as printed cards are).
 * Returned as rows: cells[row][col], a number or 'FREE'.
 */
function classicCard(rand, free) {
    const cols = COLUMNS.map(([, first], c) => {
        const pool = Array.from({ length: 15 }, (_, i) => first + i);
        const pick = shuffle(pool, rand).slice(0, 5);
        if (c === 2 && free) pick[2] = 'FREE';
        return pick;
    });
    return Array.from({ length: 5 }, (_, r) => cols.map((col) => col[r]));
}

function wordCard(rand, words, size, free) {
    const pick = shuffle(words, rand).slice(0, squares(size, free));
    const cells = [];
    const mid = hasFree(size, free) ? Math.floor(size / 2) : -1;
    let k = 0;
    for (let r = 0; r < size; r++) {
        const row = [];
        for (let c = 0; c < size; c++) row.push(r === mid && c === mid ? 'FREE' : pick[k++]);
        cells.push(row);
    }
    return cells;
}

export const signature = (cells) => cells.map((row) => row.join('\u0001')).join('\u0002');

/**
 * A set of cards, every one different (no two with the same squares in the same places).
 * opts: { mode: 'classic'|'words', words, size, free, count, seed }
 * Returns { cards: [cells...], error } — error says what is missing, and then cards is empty.
 */
export function makeCards(opts) {
    const mode = opts.mode === 'words' ? 'words' : 'classic';
    const size = mode === 'classic' ? 5 : (SIZES.includes(+opts.size) ? +opts.size : 5);
    const free = mode === 'classic' ? Boolean(opts.free) : hasFree(size, opts.free);
    const count = Math.min(MAX_CARDS, Math.max(1, Math.floor(+opts.count) || 1));
    const words = mode === 'words' ? (opts.words ?? []) : [];
    if (mode === 'words') {
        const { need, more } = wordsNeeded(size, free, words.length);
        if (more > 0) return { cards: [], size, free, count, error: { need, more, have: words.length } };
        // never true with a full list today (8 words on a 3x3 can still be ordered 40,320 ways), kept so the promise holds
        if (arrangements(words.length, need, count) < count) return { cards: [], size, free, count, error: { need, more: 1, have: words.length } };
    }
    const rand = rng(opts.seed ?? 1);
    const seen = new Set();
    const cards = [];
    let tries = 0;
    while (cards.length < count && tries < count * 50) {
        tries++;
        const cells = mode === 'classic' ? classicCard(rand, free) : wordCard(rand, words, size, free);
        const sig = signature(cells);
        if (seen.has(sig)) continue;   // the guarantee: a repeat is thrown away and another drawn
        seen.add(sig);
        cards.push(cells);
    }
    return { cards, size, free, count, error: null };
}

/** The caller's sheet: every number by column (classic), or every word, A to Z. */
export function callerList(mode, words) {
    if (mode !== 'words') return COLUMNS.map(([letter, first]) => [letter, Array.from({ length: 15 }, (_, i) => first + i)]);
    // numbers in number order (D432: multiplication bingo's answers read 1, 2, 3 … 100, not 1, 10, 100, 12)
    return [['', words.slice().sort((a, b) => a.localeCompare(b, 'en', { sensitivity: 'base', numeric: true }))]];
}

/** Which column letter a classic number belongs to (for the caller: "B 7"). */
export const letterFor = (n) => COLUMNS[Math.min(4, Math.floor((n - 1) / 15))][0];

// ---------- D433: the printed sheet and the words on a card (direction.md §7.2) ----------
// Shared by the preview on the mat and the printed sheets (resources/js/tools/bingo-page.js), so both are one drawing.

/** The printable area inside the 11 mm page margins (tools.js printOnly), portrait, in mm. */
export const PAPER = { letter: [192, 254], a4: [186, 272] };
export const FOOT = 5;          // mm kept at the foot of every sheet for the 7pt credit
export const PT = 25.4 / 72;    // one point in mm
export const MIN_PT = 9;        // no word on a card is printed smaller than this
export const BAND = 0.124;      // the B-I-N-G-O row, as a share of the grid's width (60% of a 5x5 cell + the frame)
export const MAX_LINES = 3;     // a phrase wraps on at most three lines

// 1 to a page: a big portrait card; 2: the sheet turns sideways so each card keeps the tall card shape (a stacked pair on
// portrait paper would leave square cells of 18 mm with 5 cm of empty paper at each side); 4: two by two, portrait.
const SHEETS = {
    1: { cols: 1, rows: 1, land: false, margin: 10, titleH: 14, titlePt: 28, metaPt: 9 },
    2: { cols: 2, rows: 1, land: true, margin: 8, titleH: 10, titlePt: 20, metaPt: 8 },
    4: { cols: 2, rows: 2, land: false, margin: 6, titleH: 8, titlePt: 15, metaPt: 8 },   // nothing printed under 8 pt but the credit
};
// Large print (for seniors and low-vision players): always one card to a page, the card as wide as the paper allows,
// a bigger title and card number, and (in the page script) each word as big and bold as its own square takes.
const LARGE = { cols: 1, rows: 1, land: false, margin: 4, titleH: 16, titlePt: 34, metaPt: 14 };
export const LARGE_MIN_PT = 14;   // large print: no word smaller than this
export const PER = [1, 2, 4];
export const orientation = (per) => (SHEETS[per] ?? SHEETS[2]).land ? 'landscape' : 'portrait';

/**
 * Where everything goes, in mm: the page, its slots (one card each, cut apart), and the card inside a slot:
 * a small meta line (set and card number), the title row, the B-I-N-G-O row and a grid of square cells.
 */
export function cardLayout(paper, per, size = 5, large = false) {
    const s = large ? LARGE : (SHEETS[per] ?? SHEETS[2]);
    let [W, H] = PAPER[paper] ?? PAPER.letter;
    if (s.land) [W, H] = [H, W];
    const slot = [W / s.cols, (H - FOOT) / s.rows];
    const w = slot[0] - 2 * s.margin;
    const h = slot[1] - 2 * s.margin;
    const meta = s.metaPt * PT * 1.5;
    const head = meta + s.titleH + 1.5;
    const grid = Math.min(w, (h - head) / (1 + BAND));
    return {
        page: [W, H], cols: s.cols, rows: s.rows, land: s.land, per: s.cols * s.rows, slot, margin: s.margin,
        titleH: s.titleH, titlePt: s.titlePt, metaPt: s.metaPt, meta, head, grid, band: grid * BAND, cell: grid / size,
        cardH: head + grid * (1 + BAND), large: Boolean(large),
    };
}

/** How many lines `text` takes at font size `fs` (mm) in a line `room` mm wide, wrapped at spaces as the browser does. */
export function lineCount(text, fs, room, measure) {
    let lines = 1;
    let line = 0;
    const space = measure(' ') * fs;
    for (const w of String(text).split(' ').filter(Boolean)) {
        const ww = measure(w) * fs;
        if (line && line + space + ww > room) { lines++; line = ww; } else line += (line ? space : 0) + ww;
    }
    return lines;
}

/**
 * ONE font size (mm) for all the words of a card: the largest at which the longest single word fits the cell's width and
 * every phrase fits in at most three lines, never under 9 pt. `measure(text)` gives a width in em (the font it prints in).
 */
export function fitSize(phrases, cell, measure, max = cell * 0.26) {
    const room = cell * 0.86;
    const min = MIN_PT * PT;
    let fs = max;
    for (const p of phrases) for (const w of String(p).split(' ').filter(Boolean)) fs = Math.min(fs, room / Math.max(measure(w), 0.01));
    const fits = (f) => phrases.every((p) => { const n = lineCount(p, f, room, measure); return n <= MAX_LINES && n * f * 1.12 <= room; });
    for (let i = 0; i < 60 && fs > min && !fits(fs); i++) fs *= 0.96;
    return Math.max(min, fs);
}

/** The phrases that cannot fit a cell even at 9 pt (the page warns about them; it never shrinks one cell on its own). */
export function tooLong(phrases, cell, measure, minPt = MIN_PT) {
    const room = cell * 0.86;
    const min = minPt * PT;
    return phrases.filter((p) => String(p).split(' ').some((w) => measure(w) * min > room)
        || lineCount(p, min, room, measure) > MAX_LINES);
}

/** "07" in "Card 07 of 20": the card number with as many digits as the number of cards. */
export const cardNo = (n, total) => String(n).padStart(String(total).length, '0');

// ---------- the online caller ("Call the game" on the page) ----------

/** What the caller reads out, in the order of the caller's sheet: "B 1" … "O 75" (classic), or the words A to Z. */
export function callItems(mode, words = []) {
    if (mode !== 'words') return callerList('classic').flatMap(([l, nums]) => nums.map((n) => `${l} ${n}`));
    return callerList('words', words)[0][1];
}

/** A game kept in the browser, read back safely: {sig, order, pos} with every item a short string, or null. */
export function readGame(x) {
    if (!x || typeof x !== 'object' || typeof x.sig !== 'string' || !Array.isArray(x.order)) return null;
    if (!x.order.length || x.order.length > MAX_WORDS || !x.order.every((w) => typeof w === 'string' && w.length <= MAX_WORD + 2)) return null;
    const pos = Number.isInteger(x.pos) ? Math.min(x.order.length, Math.max(0, x.pos)) : 0;
    return { sig: x.sig, order: x.order.slice(), pos };
}
