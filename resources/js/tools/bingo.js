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
