// The print-and-play pages (App\Support\KidsPlay; /roll-and-cover-printables/, /printable-mini-book-template/,
// /count-and-clip-cards/, /dot-marker-printables/, /animal-report-template/, /i-spy-printables/,
// /cootie-catcher-template/, /hundred-chart-mystery-pictures/, /printable-board-games/): the rules only, no drawing.
// Everything random comes from a seed, so an answer key is the key of the very sheet before it. The promises made here
// (every number on a dice mat can be rolled, a clip card has exactly one right answer, the mini-book's pages come out
// in order when folded, a fortune teller has eight answers, the board's path has no gap) are checked by
// tests/js/kids-play.check.mjs. The drawing is in ./kids-play-sheets.js. Every sentence here is our own.
import { rng, shuffle, int, take } from './learn-math.js';
import { GLYPHS, dotsAlong } from './name-tracing.js';
import { DIGITS } from './trace.js';

export { rng, shuffle };

// ---------- 1. roll and cover ----------
/** How many spaces each number gets on a mat of 24: one die is even; two dice follow how often a sum is rolled. */
export const ROLL_SPREAD = {
    one: { 1: 4, 2: 4, 3: 4, 4: 4, 5: 4, 6: 4 },
    two: { 2: 1, 3: 1, 4: 2, 5: 3, 6: 3, 7: 4, 8: 3, 9: 3, 10: 2, 11: 1, 12: 1 },
};
export const ROLL_COLS = 4;
/** The numbers of a mat, row by row (24 spaces, 4 across). No number sits beside itself in a row when that can be helped. */
export function makeRollMat({ dice = 'one' } = {}, rand) {
    const spread = ROLL_SPREAD[dice] ?? ROLL_SPREAD.one;
    const pool = Object.entries(spread).flatMap(([n, k]) => Array(k).fill(+n));
    let best = shuffle(pool, rand);
    const clashes = (a) => a.reduce((n, v, i) => n + (i % ROLL_COLS && a[i - 1] === v ? 1 : 0) + (i >= ROLL_COLS && a[i - ROLL_COLS] === v ? 1 : 0), 0);
    for (let i = 0; i < 40 && clashes(best) > 0; i++) {
        const next = shuffle(pool, rand);
        if (clashes(next) < clashes(best)) best = next;
    }
    return best;
}

// ---------- 3. the one-sheet mini-book ----------
/**
 * Where each page of the little book is printed on the sheet (turned sideways, four panels across and two down):
 * the bottom row reads 8, 1, 2, 3 and stands upright; the top row reads 7, 6, 5, 4 and is printed upside down.
 * The one cut runs along the middle fold under the two middle panels.
 */
export const MINI_PANELS = [
    { page: 7, col: 0, row: 0, turned: true }, { page: 6, col: 1, row: 0, turned: true }, { page: 5, col: 2, row: 0, turned: true }, { page: 4, col: 3, row: 0, turned: true },
    { page: 8, col: 0, row: 1, turned: false }, { page: 1, col: 1, row: 1, turned: false }, { page: 2, col: 2, row: 1, turned: false }, { page: 3, col: 3, row: 1, turned: false },
];
export const MINI_CUT = { row: 1, fromCol: 1, toCol: 3 };   // along the line above row 1, from the left of column 1 to the left of column 3

/** The whole paper in mm (sideways) and the margin the print helper sets: the folds must fall on the paper's own halves and quarters. */
export const SHEET = { letter: [279.4, 215.9], a4: [297, 210] };
export const MARGIN = 11;
/** The fold lines of the mini-book inside the drawn area (W x H mm, which starts at the margin): { xs: [three], y }. */
export function miniFolds(paper) {
    const [pw, ph] = SHEET[paper] ?? SHEET.letter;
    return { xs: [1, 2, 3].map((k) => (pw * k) / 4 - MARGIN), y: ph / 2 - MARGIN };
}

// what a page of a little book shows: { say: the sentence, pic: what is drawn } (pic is read by the drawing code)
const B = (say, pic) => ({ say, pic });
/**
 * The little books: id => { title, by: the cover picture, pages: six pages (2 to 7), words: the word list of page 8 }.
 * 'blank' has lines to write on and boxes to draw in. Sentences are short and repeat a pattern, for a child who is
 * starting to read; none states a fact that needs checking.
 */
export const MINI_BOOKS = {
    blank: { title: '', cover: ['draw'], pages: Array.from({ length: 6 }, () => B('', ['draw'])), words: [] },
    colors: { title: 'I See Colors', cover: ['shapes', ['heart', 'sun', 'leaf']], words: ['I', 'see', 'a', 'red', 'yellow', 'green', 'orange', 'pink', 'blue'], pages: [
        B('I see a red apple.', ['shape', 'apple']), B('I see a yellow sun.', ['shape', 'sun']), B('I see a green leaf.', ['shape', 'leaf']),
        B('I see an orange pumpkin.', ['shape', 'pumpkin']), B('I see a pink heart.', ['shape', 'heart']), B('I see a blue star.', ['shape', 'star'])] },
    count: { title: 'I Can Count to 5', cover: ['digits', '1 2 3'], words: ['one', 'two', 'three', 'four', 'five', 'count'], pages: [
        B('One sun.', ['count', 'sun', 1]), B('Two apples.', ['count', 'apple', 2]), B('Three hearts.', ['count', 'heart', 3]),
        B('Four stars.', ['count', 'star', 4]), B('Five flowers.', ['count', 'flower', 5]), B('I can count to five!', ['digits', '1 2 3 4 5'])] },
    shapes: { title: 'My Book of Shapes', cover: ['plain', ['circle', 'square', 'triangle']], words: ['this', 'is', 'a', 'circle', 'square', 'triangle', 'star', 'heart'], pages: [
        B('This is a circle.', ['plain', ['circle']]), B('This is a square.', ['plain', ['square']]), B('This is a triangle.', ['plain', ['triangle']]),
        B('This is a rectangle.', ['plain', ['rectangle']]), B('This is a star.', ['plain', ['star']]), B('This is a heart.', ['plain', ['heart']])] },
    feelings: { title: 'My Feelings', cover: ['face', 'happy'], words: ['I', 'feel', 'happy', 'sad', 'mad', 'sleepy', 'today'], pages: [
        B('I feel happy.', ['face', 'happy']), B('I feel sad.', ['face', 'sad']), B('I feel mad.', ['face', 'mad']),
        B('I feel surprised.', ['face', 'surprised']), B('I feel sleepy.', ['face', 'sleepy']), B('Today I feel ...', ['face', 'blank'])] },
    weather: { title: 'What Is the Weather?', cover: ['weather', 'sunny'], words: ['it', 'is', 'sunny', 'cloudy', 'rainy', 'windy', 'snowy'], pages: [
        B('It is sunny.', ['weather', 'sunny']), B('It is cloudy.', ['weather', 'cloudy']), B('It is rainy.', ['weather', 'rainy']),
        B('It is windy.', ['weather', 'windy']), B('It is snowy.', ['weather', 'snowy']), B('Today it is ...', ['draw'])] },
    seasons: { title: 'The Four Seasons', cover: ['shapes', ['flower', 'sun', 'leaf', 'snowflake']], words: ['in', 'I', 'see', 'spring', 'summer', 'fall', 'winter'], pages: [
        B('In spring I see flowers.', ['shape', 'tulip']), B('In summer I see the sun.', ['shape', 'sun']), B('In fall I see leaves.', ['shape', 'leaf']),
        B('In winter I see snow.', ['shape', 'snowflake']), B('I like all four seasons.', ['shapes', ['flower', 'sun', 'leaf', 'snowflake']]), B('My best season is ...', ['draw'])] },
    me: { title: 'All About Me', cover: ['draw'], words: ['this', 'is', 'my', 'me', 'I', 'like', 'to'], pages: [
        B('This is me.', ['draw']), B('This is my family.', ['draw']), B('This is my home.', ['draw']),
        B('I like to eat ...', ['draw']), B('I like to play ...', ['draw']), B('This is my friend.', ['draw'])] },
    opposites: { title: 'Big and Small', cover: ['pair', 'star', 1, 0.45], words: ['big', 'small', 'tall', 'short', 'many', 'one'], pages: [
        B('This star is big.', ['sized', 'star', 1]), B('This star is small.', ['sized', 'star', 0.4]), B('This tree is tall.', ['sized', 'tree', 1]),
        B('This tree is short.', ['sized', 'tree', 0.45]), B('Here are many apples.', ['count', 'apple', 6]), B('Here is one apple.', ['count', 'apple', 1])] },
    fall: { title: 'Look! It Is Fall', cover: ['shapes', ['leaf', 'pumpkin', 'acorn']], words: ['look', 'a', 'an', 'leaf', 'acorn', 'apple', 'pumpkin', 'tree'], pages: [
        B('Look! A leaf.', ['shape', 'leaf']), B('Look! An acorn.', ['shape', 'acorn']), B('Look! An apple.', ['shape', 'apple']),
        B('Look! A pumpkin.', ['shape', 'pumpkin']), B('Look! A tree.', ['shape', 'tree']), B('Look what I found!', ['draw'])] },
    spring: { title: 'Hello, Spring', cover: ['shapes', ['tulip', 'egg', 'flower']], words: ['hello', 'tulip', 'flower', 'egg', 'sun', 'spring'], pages: [
        B('Hello, tulip.', ['shape', 'tulip']), B('Hello, flower.', ['shape', 'flower']), B('Hello, egg.', ['shape', 'egg']),
        B('Hello, sun.', ['shape', 'sun']), B('Hello, green leaf.', ['shape', 'leaf']), B('Hello, spring!', ['shapes', ['tulip', 'sun', 'flower']])] },
};
/** The eight pages of a book, in reading order: [{ page, kind: 'cover'|'page'|'end', say, pic }]. */
export function miniPages(id, title = '') {
    const b = MINI_BOOKS[id] ?? MINI_BOOKS.blank;
    const name = String(title).trim().slice(0, 28) || b.title;
    return [
        { page: 1, kind: 'cover', say: name, pic: b.cover },
        ...b.pages.map((p, i) => ({ page: i + 2, kind: 'page', say: p.say, pic: p.pic })),
        { page: 8, kind: 'end', say: 'The End', pic: null, words: b.words },
    ];
}

// ---------- 4. count and clip cards ----------
export const CLIP_KINDS = ['count10', 'count20', 'frames10', 'frames20', 'add10', 'sub10', 'biggest', 'shapes', 'time', 'skip'];
const CLIP_SHAPES = ['circle', 'square', 'triangle', 'rectangle', 'oval', 'diamond', 'star', 'heart'];
const timeWord = ({ h, m }) => `${h}:${String(m).padStart(2, '0')}`;
/** three choices in a mixed order, the right one among them: near misses that are never the answer and never repeat */
function choices(answer, near, rand) {
    const wrong = [];
    for (const w of shuffle(near, rand)) if (w !== answer && !wrong.includes(w) && wrong.length < 2) wrong.push(w);
    return shuffle([answer, ...wrong], rand);
}
/**
 * `count` cards of one kind: [{ show: what the top of the card draws, options: three things to clip, answer }].
 * No two cards of a sheet ask the same thing while the kind has enough questions.
 */
export function makeClipCards({ kind = 'count10', count = 8 } = {}, rand) {
    const nums = (lo, hi) => Array.from({ length: hi - lo + 1 }, (_, i) => lo + i);
    const near = (n, lo, hi) => [n - 1, n + 1, n - 2, n + 2].filter((v) => v >= lo && v <= hi);
    const pick = (pool) => take(pool, count, rand);
    switch (CLIP_KINDS.includes(kind) ? kind : 'count10') {
        case 'count20':
            return pick(nums(11, 20)).map((n) => ({ show: ['things', n, int(rand, 0, 5)], options: choices(n, near(n, 9, 22), rand), answer: n }));
        case 'frames10':
            return pick(nums(1, 10)).map((n) => ({ show: ['frames', n], options: choices(n, near(n, 0, 11), rand), answer: n }));
        case 'frames20':
            return pick(nums(11, 20)).map((n) => ({ show: ['frames', n], options: choices(n, near(n, 9, 20), rand), answer: n }));
        case 'add10': {
            const pool = [];
            for (let a = 1; a <= 9; a++) for (let b = 1; a + b <= 10; b++) pool.push([a, b]);
            return pick(pool).map(([a, b]) => ({ show: ['sum', `${a} + ${b}`], options: choices(a + b, near(a + b, 0, 12), rand), answer: a + b }));
        }
        case 'sub10': {
            const pool = [];
            for (let a = 2; a <= 10; a++) for (let b = 1; b < a; b++) pool.push([a, b]);
            return pick(pool).map(([a, b]) => ({ show: ['sum', `${a} − ${b}`], options: choices(a - b, near(a - b, 0, 10), rand), answer: a - b }));
        }
        case 'biggest':
            return Array.from({ length: count }, () => {
                const three = shuffle(nums(1, 20), rand).slice(0, 3);
                return { show: ['words', 'Which is the biggest?'], options: three, answer: Math.max(...three) };
            });
        case 'shapes':
            return pick(CLIP_SHAPES).map((id) => ({ show: ['shape', id], options: choices(id, CLIP_SHAPES, rand), answer: id }));
        case 'time': {
            const pool = [];
            for (let h = 1; h <= 12; h++) for (const m of [0, 30]) pool.push({ h, m });
            return pick(pool).map((t) => {
                const other = [{ h: t.h % 12 + 1, m: t.m }, { h: (t.h + 10) % 12 + 1, m: t.m }, { h: t.h, m: t.m === 0 ? 30 : 0 }].map(timeWord);
                return { show: ['clock', t.h, t.m], options: choices(timeWord(t), other, rand), answer: timeWord(t) };
            });
        }
        case 'skip': {
            const pool = [];
            for (const by of [2, 5, 10]) for (let k = 1; k <= 6; k++) pool.push([by, k]);
            return pick(pool).map(([by, k]) => {
                const next = by * (k + 3);
                return { show: ['row', [by * k, by * (k + 1), by * (k + 2), '?']], options: choices(next, [next - 1, next + 1, next + by, next - by + 1], rand), answer: next };
            });
        }
        default:
            return pick(nums(1, 10)).map((n) => ({ show: ['things', n, int(rand, 0, 5)], options: choices(n, near(n, 0, 12), rand), answer: n }));
    }
}

// ---------- 5. dot marker pages ----------
export const DOT = { r: 9, gap: 2 };   // a dauber's mark is about 18 mm across; 2 mm of paper stays between two marks
/** the first closed outline of an SVG path (M, L, C and Z in absolute numbers), as points in the path's own units */
export function outline(d) {
    const tokens = String(d).match(/[MLCZ]|-?\d*\.?\d+/g) ?? [];
    const pts = [];
    let i = 0, cmd = '';
    const num = () => +tokens[i++];
    while (i < tokens.length) {
        if (/[MLCZ]/.test(tokens[i])) {
            cmd = tokens[i++];
            if (cmd === 'Z' || (cmd === 'M' && pts.length)) break;
            continue;
        }
        if (cmd === 'M' || cmd === 'L') pts.push([num(), num()]);
        else if (cmd === 'C') {
            const [x0, y0] = pts.at(-1);
            const [x1, y1, x2, y2, x3, y3] = [num(), num(), num(), num(), num(), num()];
            for (let k = 1; k <= 12; k++) {
                const t = k / 12, u = 1 - t;
                pts.push([u * u * u * x0 + 3 * u * u * t * x1 + 3 * u * t * t * x2 + t * t * t * x3, u * u * u * y0 + 3 * u * u * t * y1 + 3 * u * t * t * y2 + t * t * t * y3]);
            }
        } else break;
    }
    if (pts.length > 2) pts.push(pts[0]);
    return pts;
}
const ring = (rx, ry) => Array.from({ length: 61 }, (_, i) => [50 + rx * Math.cos((i * 6 * Math.PI) / 180), 50 + ry * Math.sin((i * 6 * Math.PI) / 180)]);
const poly = (...p) => [...p, p[0]];
/** The plain shapes of the dot pages, as closed outlines in a 100 x 100 box. */
export const DOT_SHAPES = {
    circle: ring(46, 46),
    square: poly([8, 8], [92, 8], [92, 92], [8, 92]),
    triangle: poly([50, 8], [94, 88], [6, 88]),
    diamond: poly([50, 4], [88, 50], [50, 96], [12, 50]),
    star: poly([50, 6], [61.2, 36.6], [93.7, 37.8], [68.1, 57.9], [77, 89.2], [50, 71], [23, 89.2], [31.9, 57.9], [6.3, 37.8], [38.8, 36.6]),
};
/**
 * The marks along the strokes of a letter, numeral or shape. `strokes` are point lists in mm. Marks are spaced evenly
 * along each stroke, at least a mark and a gap apart, and a mark that would touch one already placed (where two strokes
 * meet) is left out. Returns the centres in mm.
 */
export function dabDots(strokes, { r = DOT.r, gap = DOT.gap } = {}) {
    const min = (2 * r + gap) * 1.08;   // along a curve two marks are a little closer than along the stroke, so the step is a little longer
    const clear = 2 * r + 0.5;          // and no two marks ever touch
    const out = [];
    for (const pts of strokes) {
        const total = pts.slice(1).reduce((n, p, i) => n + Math.hypot(p[0] - pts[i][0], p[1] - pts[i][1]), 0);
        const closed = Math.hypot(pts[0][0] - pts.at(-1)[0], pts[0][1] - pts.at(-1)[1]) < 0.01;
        const n = Math.max(1, Math.floor(total / min));
        const list = total < min / 2 ? [pts[0]] : dotsAlong(pts, total / n);
        for (const p of closed ? list.slice(0, n) : list) {
            if (out.every((q) => Math.hypot(p[0] - q[0], p[1] - q[1]) >= clear)) out.push(p);
        }
    }
    return out;
}
/** The strokes of a capital letter, a small letter or a numeral in letter units (top line y = -100, baseline 0), or null. */
export function glyphStrokes(ch) {
    const g = GLYPHS[ch] ?? DIGITS[ch];
    return g && g.s.length ? { w: g.w, strokes: g.s } : null;
}
/**
 * A letter, a number (0 to 10) or a shape, placed in a box of bw x bh mm and marked with dots.
 * what: { kind: 'letter'|'number'|'shape', item }, shapes: name => path data (for the outline shapes).
 * Returns { strokes (mm), dots (mm), r } or null when there is nothing to draw.
 */
export function dotPage({ kind = 'letter', item = 'A' }, bw, bh, shapes = {}) {
    const r = DOT.r;
    let strokes = [];
    let w = 0, top = -100, h = 100;
    if (kind === 'shape') {
        const pts = DOT_SHAPES[item] ?? (shapes[item] ? outline(shapes[item]) : null);
        if (!pts || pts.length < 3) return null;
        strokes = [pts];
        const xs = pts.map((p) => p[0]), ys = pts.map((p) => p[1]);
        const x0 = Math.min(...xs);
        top = Math.min(...ys);
        w = Math.max(...xs) - x0;
        h = Math.max(...ys) - top;
        strokes = [pts.map((p) => [p[0] - x0, p[1]])];
    } else {
        let x = 0;
        for (const ch of String(item)) {
            const g = glyphStrokes(ch);
            if (!g) return null;
            if (x > 0) x += 34;
            strokes.push(...g.strokes.map((s) => s.map((p) => [p[0] + x, p[1]])));
            x += g.w;
        }
        w = x;
        const ys = strokes.flat().map((p) => p[1]);
        top = Math.min(...ys);
        h = Math.max(...ys) - top;
    }
    // the marks sit on the strokes, so the strokes stay one mark's radius inside the box
    const k = Math.min((bw - 2 * r) / Math.max(w, 1), (bh - 2 * r) / Math.max(h, 1));
    const ox = (bw - w * k) / 2, oy = (bh - h * k) / 2;
    const placed = strokes.map((s) => s.map((p) => [ox + p[0] * k, oy + (p[1] - top) * k]));
    return { strokes: placed, dots: dabDots(placed), r };
}

// ---------- 6. the report sheets ----------
// A report sheet gives frames and questions only: the child finds and writes the facts. [title, the thing's name line, the draw box, prompts for the young level, prompts for the older level]
const R = (title, nameLine, draw, young, older) => ({ title, nameLine, draw, young, older });
export const REPORTS = {
    animal: R('My Animal Report', 'My animal', 'Draw your animal', ['It lives', 'It eats', 'It has'],
        [['Where it lives', 2], ['What it eats', 2], ['What its body is like', 2], ['How it grows up', 2], ['What it must watch out for', 2]]),
    pet: R('My Pet Report', 'The pet', 'Draw the pet', ['Its name is', 'It eats', 'It likes to'],
        [['Kind of animal and its name', 1], ['What it eats', 2], ['Where it sleeps', 1], ['How to take care of it', 3], ['What it likes to do', 2]]),
    bird: R('My Bird Report', 'My bird', 'Draw your bird', ['It lives', 'It eats', 'Its feathers are'],
        [['Where it lives', 2], ['What it eats', 2], ['Feathers, beak and feet', 2], ['Nest and eggs', 2], ['The sound it makes', 1]]),
    insect: R('My Insect Report', 'My insect', 'Draw your insect', ['It lives', 'It eats', 'It has'],
        [['Where it lives', 2], ['What it eats', 2], ['Body parts I can count', 2], ['How it changes as it grows', 2], ['How it moves', 1]]),
    ocean: R('My Ocean Animal Report', 'My ocean animal', 'Draw your ocean animal', ['It lives', 'It eats', 'It can'],
        [['Which part of the sea it lives in', 2], ['What it eats', 2], ['How it moves and breathes', 2], ['How big it is', 1], ['What it must watch out for', 2]]),
    dinosaur: R('My Dinosaur Report', 'My dinosaur', 'Draw your dinosaur', ['It was as big as', 'It ate', 'It had'],
        [['What its name means', 1], ['When it lived', 1], ['What it ate', 2], ['Size and body', 2], ['Where its fossils were found', 2]]),
    plant: R('My Plant Report', 'My plant', 'Draw your plant', ['It grows', 'It needs', 'It has'],
        [['Where it grows', 2], ['What it needs to grow', 2], ['Roots, stem, leaves, flowers', 2], ['How it makes new plants', 2], ['How people or animals use it', 1]]),
    country: R('My Country Report', 'My country', 'Draw its flag', ['It is in', 'People there speak', 'A food from there is'],
        [['Continent and capital city', 1], ['Languages people speak', 1], ['Land and weather', 2], ['Food and festivals', 2], ['Animals and plants found there', 2]]),
    planet: R('My Planet Report', 'My planet', 'Draw your planet', ['It looks', 'It is', 'It has'],
        [['Its place from the Sun', 1], ['What it looks like', 2], ['What it is made of', 2], ['Its moons or rings', 1], ['How long its day and year are', 2]]),
    person: R('A Person I Read About', 'The person', 'Draw the person', ['This person was born in', 'This person is known for', 'I learned that'],
        [['When and where the person was born', 1], ['What the person is known for', 3], ['A hard thing the person faced', 2], ['Why I chose this person', 2]]),
};
export const REPORT_TOPICS = Object.keys(REPORTS);

// ---------- 8. I spy, count and graph ----------
/** The sets of things to find: five shapes each (names of the code-drawn shapes; 'plain:' marks a plain shape). */
export const SPY_SETS = {
    fall: ['leaf', 'acorn', 'apple', 'pumpkin', 'tree'],
    halloween: ['pumpkin', 'star', 'apple', 'leaf', 'acorn'],
    winter: ['snowflake', 'tree', 'star', 'heart', 'acorn'],
    christmas: ['tree', 'star', 'snowflake', 'heart', 'apple'],
    valentines: ['heart', 'flower', 'tulip', 'star', 'sun'],
    stpatricks: ['shamrock', 'star', 'heart', 'sun', 'flower'],
    spring: ['flower', 'tulip', 'egg', 'sun', 'leaf'],
    easter: ['egg', 'tulip', 'flower', 'sun', 'heart'],
    summer: ['sun', 'flower', 'star', 'apple', 'leaf'],
    shapes: ['plain:circle', 'plain:square', 'plain:triangle', 'plain:diamond', 'plain:star'],
};
export const SPY_GRID = { cols: 8, rows: 6 };
/**
 * A field of things to count. level 'easy': four kinds, 2 to 6 of each; 'more': five kinds, 3 to 9 of each.
 * Each thing sits in a square of its own on an 8 x 6 grid, moved a little inside it, so no two can overlap.
 * Returns { kinds: [name], counts: [n], items: [{ kind (index), col, row, dx, dy (-1..1), turn (degrees) }] }.
 */
export function makeSpy({ set = 'fall', level = 'more' } = {}, rand) {
    const all = SPY_SETS[set] ?? SPY_SETS.fall;
    const easy = level === 'easy';
    const kinds = easy ? all.slice(0, 4) : all;
    const [lo, hi] = easy ? [2, 6] : [3, 9];
    // no two kinds have the same count where that can be helped: a graph with bars of different heights reads better
    const counts = shuffle(Array.from({ length: hi - lo + 1 }, (_, i) => lo + i), rand).slice(0, kinds.length);
    const cells = shuffle(Array.from({ length: SPY_GRID.cols * SPY_GRID.rows }, (_, i) => i), rand);
    const items = [];
    kinds.forEach((_, k) => {
        for (let i = 0; i < counts[k]; i++) {
            const cell = cells.pop();
            items.push({ kind: k, col: cell % SPY_GRID.cols, row: Math.floor(cell / SPY_GRID.cols), dx: rand() * 2 - 1, dy: rand() * 2 - 1, turn: Math.round(rand() * 50 - 25) });
        }
    });
    return { kinds, counts, items: shuffle(items, rand) };
}

// ---------- 10. the paper fortune teller ----------
/** What is drawn on the four outside flaps (the corner squares): four shapes whose names a child spells while opening and closing. */
export const TELLER_FLAPS = {
    classic: ['star', 'heart', 'sun', 'flower'],
    fall: ['leaf', 'apple', 'pumpkin', 'acorn'],
    winter: ['snowflake', 'tree', 'star', 'heart'],
    spring: ['tulip', 'egg', 'flower', 'shamrock'],
};
/** The ready-made answers under the flaps: eight each, our own words, short enough for a small triangle. */
export const TELLER_SETS = {
    moves: ['Hop on one foot 5 times.', 'Touch your toes 4 times.', 'Do 6 star jumps.', 'Spin around twice.', 'March on the spot. Count to 10.', 'Balance on one leg. Count to 8.', 'Reach up high, then crouch low.', 'Tiptoe across the room.'],
    find: ['Find something red.', 'Find something round.', 'Find something soft.', 'Find something smaller than your hand.', 'Find something with a letter on it.', 'Find something blue.', 'Find something that makes a sound.', 'Find something with four corners.'],
    rather: ['Fly like a bird or swim like a fish?', 'Live in a tree house or on a boat?', 'Have a pet dragon or a pet robot?', 'Eat only soup or only bread?', 'Be very tall or very small?', 'Ride a horse or ride a bike?', 'Play in snow or play in sand?', 'Read minds or be invisible?'],
    talk: ['What made you smile today?', 'What game do you like best?', 'What food would you eat every day?', 'Who do you like to play with?', 'What would you like to learn?', 'What is your best place to read?', 'What sound do you like?', 'What do you want to draw next?'],
    kind: ['You are a good friend.', 'You make people smile.', 'You are fun to play with.', 'You try hard. Keep going!', 'You have great ideas.', 'You are a kind helper.', 'You ask good questions.', 'I am glad you are here.'],
    words: ['Read it: said', 'Read it: they', 'Read it: come', 'Read it: here', 'Read it: what', 'Read it: where', 'Read it: there', 'Read it: could'],
};
export const TELLER_TOPICS = ['times', 'add', 'sub', ...Object.keys(TELLER_SETS), 'blank'];
/**
 * The eight questions under the flaps, with the answer where there is one: [{ q, a }]. For 'times' the table is `table`
 * (2 to 12); sums come from the seed. 'blank' gives eight empty spaces to write in.
 */
export function makeTeller({ topic = 'times', table = 2 } = {}, rand) {
    if (topic === 'blank') return Array.from({ length: 8 }, () => ({ q: '', a: null }));
    if (TELLER_SETS[topic]) return TELLER_SETS[topic].map((q) => ({ q, a: null }));
    if (topic === 'add') {
        const pool = [];
        for (let a = 2; a <= 9; a++) for (let b = a; b <= 9; b++) pool.push([a, b]);
        return take(pool, 8, rand).map(([a, b]) => ({ q: `${a} + ${b} = ?`, a: a + b }));
    }
    if (topic === 'sub') {
        const pool = [];
        for (let a = 6; a <= 18; a++) for (let b = 2; b <= 9 && b < a; b++) if (a - b <= 9) pool.push([a, b]);
        return take(pool, 8, rand).map(([a, b]) => ({ q: `${a} − ${b} = ?`, a: a - b }));
    }
    const t = Math.min(12, Math.max(2, Math.round(+table) || 2));
    return shuffle([2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12], rand).slice(0, 8).map((n) => ({ q: `${t} × ${n} = ?`, a: t * n }));
}
/**
 * Where everything sits on the square (side 1, the middle at 0.5, 0.5; y runs down) and which way its words face:
 *  - flaps: the four corner squares (the outside of the folded teller), words facing the corner;
 *  - numbers: eight small triangles along the edges (seen when the teller is closed, four flaps of two);
 *  - answers: eight triangles round the middle (seen when a flap is lifted), words read from outside.
 * Each is { pts: polygon, at: where the words go, turn: degrees clockwise }. Numbers i and answers i share a flap.
 */
export function tellerLayout() {
    const rot = (p, k) => { let [x, y] = p; for (let i = 0; i < k; i++) [x, y] = [1 - y, x]; return [x, y]; };
    const flaps = [], numbers = [], answers = [];
    for (let k = 0; k < 4; k++) {
        const R = (pts) => pts.map((p) => rot(p, k));
        flaps.push({ pts: R([[0, 0], [0.25, 0], [0.25, 0.25], [0, 0.25]]), at: rot([0.125, 0.125], k), turn: -45 + 90 * k });
        // along the top edge: left of the middle, then right of it; after the two folds both read upright from outside
        numbers.push({ pts: R([[0.25, 0], [0.5, 0], [0.25, 0.25]]), at: rot([0.335, 0.085], k), turn: 90 + 90 * k });
        numbers.push({ pts: R([[0.75, 0], [0.5, 0], [0.75, 0.25]]), at: rot([0.665, 0.085], k), turn: -90 + 90 * k });
        answers.push({ pts: R([[0.5, 0.5], [0.25, 0.25], [0.5, 0.25]]), at: rot([0.42, 0.3], k), turn: 180 + 90 * k, edge: R([[0.25, 0.25], [0.5, 0.25]]) });
        answers.push({ pts: R([[0.5, 0.5], [0.5, 0.25], [0.75, 0.25]]), at: rot([0.58, 0.3], k), turn: 180 + 90 * k, edge: R([[0.5, 0.25], [0.75, 0.25]]) });
    }
    return { flaps, numbers, answers };
}
/** Break words into lines of at most the given lengths (letters), the first line the longest; null when they do not fit. */
export function wrapInto(words, caps) {
    const lines = [];
    let line = '';
    for (const w of String(words).split(/\s+/).filter(Boolean)) {
        const cap = caps[lines.length];
        if (cap === undefined) return null;
        if (!line) line = w;
        else if ((line + ' ' + w).length <= cap) line += ' ' + w;
        else { lines.push(line); line = w; }
        if (line.length > (caps[lines.length] ?? 0)) return null;
    }
    if (line) lines.push(line);
    return lines.length <= caps.length ? lines : null;
}
export const TELLER_CAPS = [20, 17, 13, 9];   // letters that fit on the lines of an answer's triangle, from its wide side inward
/** An answer as lines, top to bottom: the last line sits on the triangle's wide side, so the lines grow longer downward. Null when too long. */
export function tellerLines(words) {
    for (let n = 1; n <= TELLER_CAPS.length; n++) {
        const lines = wrapInto(words, TELLER_CAPS.slice(0, n).reverse());
        if (lines) return lines;
    }
    return null;
}

// ---------- 11. mystery pictures on a hundred chart ----------
export const PIC_COLORS = { r: 'red', o: 'orange', y: 'yellow', g: 'green', b: 'blue', n: 'brown', k: 'black', p: 'pink' };
/** What is wrong with a picture (ten rows of ten letters; '.' stays white): an empty list means it is sound. */
export function pictureFaults(rows) {
    const bad = [];
    if (!Array.isArray(rows) || rows.length !== 10 || rows.some((r) => typeof r !== 'string' || r.length !== 10)) return ['not ten rows of ten'];
    const cells = rows.join('');
    if (/[^.roygbnkp]/.test(cells)) bad.push('a letter that is no color');
    const used = [...new Set(cells.replace(/\./g, ''))];
    if (used.length < 2 || used.length > 4) bad.push('two to four colors');
    const on = cells.replace(/\./g, '').length;
    if (on < 30) bad.push('too little to color');
    // one piece: every colored square can be reached from the first, going to a neighbor (corners count)
    const at = (r, c) => r >= 0 && r < 10 && c >= 0 && c < 10 && rows[r][c] !== '.';
    const first = cells.search(/[^.]/);
    const seen = new Set([first]);
    const todo = [first];
    while (todo.length) {
        const i = todo.pop();
        const r = Math.floor(i / 10), c = i % 10;
        for (let dr = -1; dr <= 1; dr++) for (let dc = -1; dc <= 1; dc++) {
            const j = (r + dr) * 10 + c + dc;
            if (at(r + dr, c + dc) && !seen.has(j)) { seen.add(j); todo.push(j); }
        }
    }
    if (seen.size !== on) bad.push('in more than one piece');
    return bad;
}
/** The color key of a picture: [[color name, [numbers 1 to 100 in order]], ...], in the order the colors first appear. */
export function colorKey(rows) {
    const key = new Map();
    rows.join('').split('').forEach((ch, i) => {
        if (ch === '.') return;
        if (!key.has(ch)) key.set(ch, []);
        key.get(ch).push(i + 1);
    });
    return [...key.entries()].map(([ch, list]) => [PIC_COLORS[ch], list, ch]);
}
/** "3, 4, 5, 6" as "3-6": runs of three or more are written as a range, to keep a list short. */
export function ranges(list) {
    const out = [];
    for (let i = 0; i < list.length; i++) {
        let j = i;
        while (j + 1 < list.length && list[j + 1] === list[j] + 1) j++;
        if (j - i >= 2) { out.push(`${list[i]}-${list[j]}`); i = j; } else out.push(String(list[i]));
    }
    return out;
}

// ---------- 12. the board game ----------
export const BOARD = { cols: 10, spaces: 32 };
/**
 * The path: 32 spaces that wind across the board: a row of ten to the right, one step down, a row of ten to the left,
 * one step down, a row of ten to the right. Returns [{ n, col, row }] (rows 0 to 4), START first, FINISH last.
 */
export function boardPath() {
    const out = [];
    for (let c = 0; c < 10; c++) out.push({ col: c, row: 0 });
    out.push({ col: 9, row: 1 });
    for (let c = 9; c >= 0; c--) out.push({ col: c, row: 2 });
    out.push({ col: 0, row: 3 });
    for (let c = 0; c < 10; c++) out.push({ col: c, row: 4 });
    return out.map((p, n) => ({ n, ...p }));
}
/**
 * What each space is: 'start', 'finish', 'card' (take a card), 'back' (go back 2), 'ahead' (go ahead 2) or 'plain'.
 * Every fourth space is a card space; a few plain ones send a counter two back or two ahead, always onto a plain space
 * or a card space, never onto another arrow, so no move goes on for ever.
 */
export function boardSpaces(rand) {
    const n = BOARD.spaces;
    const kinds = Array.from({ length: n }, (_, i) => (i === 0 ? 'start' : i === n - 1 ? 'finish' : i % 4 === 2 ? 'card' : 'plain'));
    const free = shuffle(kinds.map((k, i) => (k === 'plain' && i > 3 && i < n - 3 ? i : -1)).filter((i) => i >= 0), rand);
    const arrows = [];
    for (const i of free) {
        if (arrows.length === 5) break;
        const kind = arrows.filter((a) => a[1] === 'back').length < 3 ? 'back' : 'ahead';
        const to = kind === 'back' ? i - 2 : i + 2;
        // the landing space is not an arrow, and no other arrow lands here or sits beside this one
        if (arrows.some(([j]) => j === to || Math.abs(j - i) < 3) || arrows.some(([j, k]) => (k === 'back' ? j - 2 : j + 2) === i)) continue;
        arrows.push([i, kind]);
    }
    for (const [i, kind] of arrows) kinds[i] = kind;
    return kinds;
}
export const CARD_SETS = {
    moves: ['Hop 3 times.', 'Clap 5 times.', 'Touch your nose, then your toes.', 'Spin around once.', 'Stand on one foot. Count to 5.', 'Wave to every player.', 'Jump as high as you can.', 'Stretch up tall.', 'Pat your head 4 times.', 'March on the spot. Count to 6.', 'Wiggle your fingers. Count to 10.', 'Take a big bow.'],
    talk: ['Name your best game.', 'Name a food you like.', 'Say something kind to a player.', 'Name an animal you like.', 'What color do you like best?', 'Name a book you enjoyed.', 'What makes you laugh?', 'Name something you can do well.', 'What do you like about today?', 'Name a place you want to visit.', 'Who helps you at home?', 'What would you like to learn?'],
    shapes: ['Name something round.', 'Draw a triangle in the air.', 'How many sides has a square?', 'Find a rectangle in the room.', 'Draw a circle in the air.', 'How many corners has a triangle?', 'Name something shaped like a box.', 'Make a circle with your arms.', 'Find something with four corners.', 'Draw a star in the air.', 'How many sides has a rectangle?', 'Point to something square.'],
    letters: ['Say a word that starts with B.', 'Say a word that starts with M.', 'Say a word that starts with S.', 'Say a word that starts with T.', 'Say a word that starts with P.', 'Say a word that starts with C.', 'Say a word that starts with F.', 'Say a word that starts with R.', 'What letter does your name start with?', 'Say the letter after D.', 'Say the letter before H.', 'Say a word that starts with L.'],
    words: ['Read it: the', 'Read it: and', 'Read it: said', 'Read it: you', 'Read it: was', 'Read it: they', 'Read it: have', 'Read it: come', 'Read it: here', 'Read it: what', 'Read it: with', 'Read it: like'],
    count: ['Count to 10.', 'Count back from 5.', 'Clap 7 times and count.', 'What comes after 9?', 'What comes before 6?', 'Count by 2s to 10.', 'Count by 10s to 50.', 'Show 8 fingers.', 'What comes after 12?', 'Count the players.', 'Count back from 10.', 'Show 3 fingers on each hand.'],
};
export const CARD_TOPICS = ['add', 'sub', 'times', ...Object.keys(CARD_SETS), 'blank'];
/** Twelve task cards: [{ q, a }]; a is the answer of a sum (null for a task with no one answer). */
export function makeCards({ topic = 'add' } = {}, rand) {
    if (topic === 'blank') return Array.from({ length: 12 }, () => ({ q: '', a: null }));
    if (CARD_SETS[topic]) return shuffle(CARD_SETS[topic], rand).map((q) => ({ q, a: null }));
    const pool = [];
    if (topic === 'sub') { for (let a = 3; a <= 12; a++) for (let b = 1; b < a && b <= 9; b++) pool.push([`${a} − ${b}`, a - b]); }
    else if (topic === 'times') { for (let a = 2; a <= 5; a++) for (let b = 2; b <= 10; b++) pool.push([`${a} × ${b}`, a * b]); }
    else { for (let a = 1; a <= 9; a++) for (let b = 1; b <= 9; b++) if (a + b <= 12) pool.push([`${a} + ${b}`, a + b]); }
    return take(pool, 12, rand).map(([q, a]) => ({ q: `${q} = ?`, a }));
}
/**
 * The paper die: six squares in a cross (a column of four with one on each side of the second) and seven glue tabs.
 * faces: [{ col, row, pips }]; tabs: [{ col, row, side }]. Faces that end up opposite each other add up to 7.
 */
export const DIE_NET = {
    faces: [{ col: 1, row: 0, pips: 1 }, { col: 1, row: 1, pips: 2 }, { col: 1, row: 2, pips: 6 }, { col: 1, row: 3, pips: 5 }, { col: 0, row: 1, pips: 3 }, { col: 2, row: 1, pips: 4 }],
    tabs: [{ col: 0, row: 1, side: 'top' }, { col: 0, row: 1, side: 'bottom' }, { col: 2, row: 1, side: 'top' }, { col: 2, row: 1, side: 'bottom' },
        { col: 1, row: 3, side: 'left' }, { col: 1, row: 3, side: 'right' }, { col: 1, row: 3, side: 'bottom' }],
    // which faces end up opposite: the first and third of the column, the second and fourth, and the two at the sides
    opposite: [[0, 2], [1, 3], [4, 5]],
};
/** Where the pips of a die face sit, in a square from 0 to 1. */
export const PIPS = {
    1: [[0.5, 0.5]], 2: [[0.27, 0.27], [0.73, 0.73]], 3: [[0.27, 0.27], [0.5, 0.5], [0.73, 0.73]],
    4: [[0.27, 0.27], [0.73, 0.27], [0.27, 0.73], [0.73, 0.73]], 5: [[0.27, 0.27], [0.73, 0.27], [0.5, 0.5], [0.27, 0.73], [0.73, 0.73]],
    6: [[0.27, 0.25], [0.73, 0.25], [0.27, 0.5], [0.73, 0.5], [0.27, 0.75], [0.73, 0.75]],
};
