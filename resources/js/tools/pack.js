// Activity packs (/valentines-day-activities/ and the rest) and the puzzle pages (/printable-mazes/ and the rest): the rules,
// kept apart from the pages (./pack-page.js, ./puzzle-page.js; the drawing is in ./pack-sheets.js) so they can
// be checked in node (tests/js/pack.check.mjs). Everything is made from a seeded random number generator (rng in
// ./word-search.js): the same seed gives the same maze, the same scrambles and the same code key.

/** [columns, rows] of the maze at each level. */
export const MAZE_SIZES = { easy: [8, 10], medium: [14, 18], hard: [22, 28] };

const shuffle = (list, rand) => {
    const a = list.slice();
    for (let i = a.length - 1; i > 0; i--) {
        const j = Math.floor(rand() * (i + 1));
        [a[i], a[j]] = [a[j], a[i]];
    }
    return a;
};

/**
 * A maze with exactly one way between any two squares (a depth-first "recursive backtracker", written as a loop so a
 * 22 x 28 maze never runs out of stack). east[r][c] is true when you can walk from (r, c) to (r, c + 1); south[r][c] from
 * (r, c) to (r + 1, c). The way in is the top of the top-left square, the way out the bottom of the bottom-right square.
 */
export function makeMaze(cols, rows, rand) {
    const east = Array.from({ length: rows }, () => Array(cols).fill(false));
    const south = Array.from({ length: rows }, () => Array(cols).fill(false));
    const seen = Array.from({ length: rows }, () => Array(cols).fill(false));
    const stack = [[0, 0]];
    seen[0][0] = true;
    while (stack.length) {
        const [r, c] = stack[stack.length - 1];
        const next = shuffle([[r - 1, c], [r + 1, c], [r, c - 1], [r, c + 1]], rand).find(([y, x]) => y >= 0 && y < rows && x >= 0 && x < cols && !seen[y][x]);
        if (!next) { stack.pop(); continue; }
        const [y, x] = next;
        if (y === r) east[r][Math.min(c, x)] = true;
        else south[Math.min(r, y)][c] = true;
        seen[y][x] = true;
        stack.push(next);
    }
    return { cols, rows, east, south, entry: [0, 0], exit: [rows - 1, cols - 1] };
}

/**
 * n mazes of one size for one print (/printable-mazes/), no two alike: each is made from its own seed (`rngOf` is rng of
 * ./word-search.js), and a maze that came out the same as an earlier one is made again from the next seed.
 */
export function makeMazes(n, cols, rows, seed, rngOf) {
    const out = [];
    const seen = new Set();
    for (let i = 0, k = 0; i < n; k++) {
        const m = makeMaze(cols, rows, rngOf(seed + 11 + k * 7919));
        const id = JSON.stringify([m.east, m.south]);
        if (seen.has(id)) continue;
        seen.add(id);
        out.push(m);
        i++;
    }
    return out;
}

/** Can you step from square a to the square next to it, b? */
export function open(m, [r, c], [y, x]) {
    if (y < 0 || y >= m.rows || x < 0 || x >= m.cols) return false;
    if (r === y && Math.abs(c - x) === 1) return m.east[r][Math.min(c, x)];
    if (c === x && Math.abs(r - y) === 1) return m.south[Math.min(r, y)][c];
    return false;
}

/** The way through, square by square from the entry to the exit ([] if there is none, which a checked maze never has). */
export function solveMaze(m) {
    const key = (r, c) => r * m.cols + c;
    const from = new Map([[key(...m.entry), null]]);
    const queue = [m.entry];
    while (queue.length) {
        const at = queue.shift();
        if (at[0] === m.exit[0] && at[1] === m.exit[1]) break;
        for (const n of [[at[0] - 1, at[1]], [at[0] + 1, at[1]], [at[0], at[1] - 1], [at[0], at[1] + 1]]) {
            if (open(m, at, n) && !from.has(key(...n))) { from.set(key(...n), at); queue.push(n); }
        }
    }
    if (!from.has(key(...m.exit))) return [];
    const path = [];
    for (let at = m.exit; at; at = from.get(key(...at))) path.unshift(at);
    return path;
}

/**
 * The walls to draw, in squares: [x1, y1, x2, y2] each one square long. The outside wall is whole but for the way in (the
 * top of the entry square) and the way out (the bottom of the exit square).
 */
export function mazeWalls(m) {
    const w = [];
    for (let c = 0; c < m.cols; c++) {
        if (!(m.entry[0] === 0 && m.entry[1] === c)) w.push([c, 0, c + 1, 0]);
        if (!(m.exit[0] === m.rows - 1 && m.exit[1] === c)) w.push([c, m.rows, c + 1, m.rows]);
    }
    for (let r = 0; r < m.rows; r++) {
        w.push([0, r, 0, r + 1], [m.cols, r, m.cols, r + 1]);
        for (let c = 0; c < m.cols; c++) {
            if (c < m.cols - 1 && !m.east[r][c]) w.push([c + 1, r, c + 1, r + 1]);
            if (r < m.rows - 1 && !m.south[r][c]) w.push([c, r + 1, c + 1, r + 1]);
        }
    }
    return w;
}

/** A word's letters in another order, never the word itself (null for a word that cannot be mixed, like "AA"). */
export function scramble(word, rand) {
    const letters = [...word];
    if (new Set(letters).size < 2) return null;
    for (let i = 0; i < 50; i++) {
        const s = shuffle(letters, rand).join('');
        if (s !== word) return s;
    }
    return letters.slice(1).concat(letters[0]).join('') !== word ? letters.slice(1).concat(letters[0]).join('') : letters.reverse().join('');
}

/** The secret code has one sign for each letter: SIGNS names them (drawn in ./pack-page.js). */
export const SIGNS = 26;
const A = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

/** A code key: for each letter A to Z, the number of its sign (each sign used once). */
export function makeKey(rand) {
    return shuffle([...Array(SIGNS).keys()], rand);
}

/** The message in code: a list of words, each a list of signs (a number) or, for anything that is not a letter, the mark itself. */
export function encode(message, key) {
    return String(message).toUpperCase().trim().split(/\s+/).map((word) => [...word].map((ch) => (A.includes(ch) ? key[A.indexOf(ch)] : ch)));
}

/** Back from code to letters. */
export function decode(words, key) {
    return words.map((word) => word.map((t) => (typeof t === 'number' ? A[key.indexOf(t)] : t)).join('')).join(' ');
}

/** What is wrong with a color-by-number picture (rows of digits and its key), or [] when it is sound. */
export function pictureFaults(rows, key) {
    const faults = [];
    if (!Array.isArray(rows) || !rows.length) return ['no rows'];
    const width = rows[0].length;
    rows.forEach((row, i) => {
        if (row.length !== width) faults.push(`row ${i + 1} has ${row.length} squares, not ${width}`);
        if (!/^[1-9]+$/.test(row)) faults.push(`row ${i + 1} has something that is not a digit from 1 to 9`);
        for (const d of new Set(row)) if (!(d in key)) faults.push(`row ${i + 1} uses ${d}, which the key does not name`);
    });
    for (const d of Object.keys(key)) if (!rows.some((row) => row.includes(d))) faults.push(`the key names ${d}, which the picture never uses`);
    return faults;
}
