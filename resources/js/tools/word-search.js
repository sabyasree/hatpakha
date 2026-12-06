// D393 Word search maker: the rules, kept apart from the page (resources/js/tools/word-search-page.js) so they can be checked
// in node (tests/js/word-search.check.mjs). A puzzle is made from a seed: the same words, size, level and seed give the same grid.

export const MIN_SIZE = 10;
export const MAX_SIZE = 20;
export const MAX_WORDS = 40;

/** [row step, column step] for each way a word can run. */
export const DIRS = {
    right: [0, 1], down: [1, 0], downRight: [1, 1],
    left: [0, -1], up: [-1, 0], upLeft: [-1, -1], upRight: [-1, 1], downLeft: [1, -1],
};
/** Easy: left to right and top to bottom. Medium: also diagonally down. Hard: all eight ways, backwards too. */
export const LEVELS = {
    easy: ['right', 'down'],
    medium: ['right', 'down', 'downRight'],
    hard: Object.keys(DIRS),
};

/** mulberry32: a small seeded random number generator. */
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
export const newSeed = () => 1 + Math.floor(Math.random() * 999999);
export const clampSize = (n) => Math.min(MAX_SIZE, Math.max(MIN_SIZE, Math.round(+n) || 15));

/**
 * The typed list, one word per line (commas too). Each word is shown as typed (in capitals) and hidden without its
 * spaces, hyphens, apostrophes and full stops ("New York" → NEWYORK). Accents are dropped (Café → CAFE).
 * Returns { words: [{ word, show }], rejected: [{ show, reason }] }. Nothing is left out without a reason.
 */
export function parseWords(text, size) {
    const words = [];
    const rejected = [];
    const seen = new Set();
    for (let line of String(text ?? '').split(/[\n\r,]+/)) {
        line = line.replace(/\s+/g, ' ').trim();
        if (!line) continue;
        const show = line.toUpperCase();
        const word = show.normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[\s'’.\-]/g, '');
        if (!/^[A-Z]+$/.test(word)) { rejected.push({ show, reason: 'letters only (no numbers or signs)' }); continue; }
        if (word.length < 2) { rejected.push({ show, reason: 'too short' }); continue; }
        if (word.length > size) { rejected.push({ show, reason: `longer than ${size} letters, the grid's width` }); continue; }
        if (seen.has(word)) continue;   // the same word twice is simply one word
        if (words.length >= MAX_WORDS) { rejected.push({ show, reason: `more than ${MAX_WORDS} words` }); continue; }
        seen.add(word);
        words.push({ word, show });
    }
    return { words, rejected };
}

/** Try to lay all words in one grid; longest first, crossing where the letters agree. */
function attempt(words, size, dirs, rand) {
    const grid = Array.from({ length: size }, () => Array(size).fill(''));
    const placed = [];
    const missing = [];
    // shuffled, then longest first (the sort keeps the shuffled order among words of one length)
    const order = words.map((w) => [rand(), w]).sort((a, b) => a[0] - b[0]).map(([, w]) => w).sort((a, b) => b.word.length - a.word.length);
    for (const w of order) {
        const L = w.word.length;
        const spots = [];
        for (const d of dirs) {
            const [dr, dc] = DIRS[d];
            for (let r = 0; r < size; r++) {
                for (let c = 0; c < size; c++) {
                    const er = r + dr * (L - 1);
                    const ec = c + dc * (L - 1);
                    if (er < 0 || er >= size || ec < 0 || ec >= size) continue;
                    let fits = true;
                    let cross = 0;
                    for (let i = 0; i < L; i++) {
                        const ch = grid[r + dr * i][c + dc * i];
                        if (ch && ch !== w.word[i]) { fits = false; break; }
                        if (ch) cross++;
                    }
                    // a word lying wholly on top of another (or itself) would hide nothing new
                    if (fits && cross < L) spots.push([r, c, d, cross]);
                }
            }
        }
        if (!spots.length) { missing.push(w); continue; }
        // mostly random, now and then a crossing, so the grid looks like a real puzzle
        const crossing = spots.filter((s) => s[3] > 0);
        const pool = crossing.length && rand() < 0.4 ? crossing : spots;
        const [r, c, d] = pool[Math.floor(rand() * pool.length)];
        const [dr, dc] = DIRS[d];
        for (let i = 0; i < L; i++) grid[r + dr * i][c + dc * i] = w.word[i];
        placed.push({ ...w, row: r, col: c, dir: d });
    }
    return { grid, placed, missing };
}

/**
 * The puzzle. opts: { words: [{word, show}], size, level, seed }.
 * Returns { grid: [[letter]], placed: [{word, show, row, col, dir}], missing: [{word, show}] }.
 * A word that cannot be placed is listed in `missing`, never dropped quietly; the best of several tries is kept.
 */
export function makePuzzle(opts) {
    const size = clampSize(opts.size);
    const dirs = LEVELS[opts.level] ?? LEVELS.medium;
    const rand = rng(opts.seed ?? 1);
    let best = null;
    for (let t = 0; t < 40; t++) {
        const r = attempt(opts.words ?? [], size, dirs, rand);
        if (!best || r.missing.length < best.missing.length) best = r;
        if (!best.missing.length) break;
    }
    const A = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    for (const row of best.grid) for (let c = 0; c < size; c++) if (!row[c]) row[c] = A[Math.floor(rand() * 26)];
    const byShow = (a, b) => a.show.localeCompare(b.show, 'en');
    return { size, grid: best.grid, placed: best.placed.sort(byShow), missing: best.missing.sort(byShow) };
}

/** The squares a placed word covers, first letter first. */
export function cells(p) {
    const [dr, dc] = DIRS[p.dir];
    return Array.from({ length: p.word.length }, (_, i) => [p.row + dr * i, p.col + dc * i]);
}
