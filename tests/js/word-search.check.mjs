// D393: the word search rules (resources/js/tools/word-search.js). Run: node tests/js/word-search.check.mjs → prints "ok".
// The main promise: every word the puzzle says it placed is really in the grid, letter by letter, at the place it reports.
import { makePuzzle, parseWords, cells, LEVELS, DIRS, clampSize } from '../../resources/js/tools/word-search.js';

const bad = [];
const ok = (cond, what) => { if (!cond) bad.push(what); };
const eq = (a, b, what = '') => ok(JSON.stringify(a) === JSON.stringify(b), `${what} ${JSON.stringify(a)} ≠ ${JSON.stringify(b)}`);

// the list
const p = parseWords('turkey\nNew York\n  pie \nO\'Hare\ncafé\nR2D2\nturkey\nA\nsupercalifragilistic', 15);
eq(p.words.map((w) => w.word), ['TURKEY', 'NEWYORK', 'PIE', 'OHARE', 'CAFE'], 'cleaned');
eq(p.words[1].show, 'NEW YORK', 'shown as typed, in capitals');
eq(p.rejected.map((r) => r.show), ['R2D2', 'A', 'SUPERCALIFRAGILISTIC'], 'rejected with a reason');
ok(p.rejected.every((r) => r.reason), 'every rejection says why');
eq(clampSize(4), 10); eq(clampSize(99), 20); eq(clampSize('12'), 12);

const LIST = ['PILGRIM', 'TURKEY', 'PUMPKIN', 'HARVEST', 'GRATITUDE', 'FAMILY', 'GRAVY', 'STUFFING', 'CRANBERRY', 'PARADE',
    'FOOTBALL', 'AUTUMN', 'FEAST', 'THANKFUL', 'CORN', 'PIE', 'SQUASH', 'NOVEMBER', 'LEAVES', 'BLESSING'].map((w) => ({ word: w, show: w }));

const verify = (puz, level, label) => {
    eq(puz.grid.length, puz.size, label + ' rows');
    for (const row of puz.grid) { eq(row.length, puz.size, label + ' cols'); ok(row.every((ch) => /^[A-Z]$/.test(ch)), label + ' filled with letters'); }
    for (const w of puz.placed) {
        ok(LEVELS[level].includes(w.dir), `${label} ${w.word} runs ${w.dir}, not allowed on ${level}`);
        const got = cells(w).map(([r, c]) => (puz.grid[r] ?? [])[c]).join('');
        eq(got, w.word, `${label} ${w.word} at ${w.row},${w.col} ${w.dir}`);
    }
    // nothing lost: placed + missing = the list
    eq(puz.placed.length + puz.missing.length, LIST.length, label + ' every word accounted for');
    eq(puz.placed.map((w) => w.show), puz.placed.map((w) => w.show).slice().sort((a, b) => a.localeCompare(b, 'en')), label + ' A to Z');
};

let seen = 0;
for (const level of ['easy', 'medium', 'hard']) {
    for (const size of [10, 15, 20]) {
        for (let seed = 1; seed <= 25; seed++) {
            const puz = makePuzzle({ words: LIST, size, level, seed });
            verify(puz, level, `${level} ${size} #${seed}`);
            if (size >= 15) eq(puz.missing.length, 0, `${level} ${size} #${seed} all fit`);
            seen++;
        }
    }
}
// hard uses every direction across a few puzzles
const used = new Set();
for (let seed = 1; seed <= 30; seed++) makePuzzle({ words: LIST, size: 15, level: 'hard', seed }).placed.forEach((w) => used.add(w.dir));
eq([...used].sort(), Object.keys(DIRS).sort(), 'hard uses all eight ways');

// the same seed gives the same puzzle; a new seed a new one
eq(makePuzzle({ words: LIST, size: 15, level: 'hard', seed: 5 }), makePuzzle({ words: LIST, size: 15, level: 'hard', seed: 5 }), 'reproducible');
ok(JSON.stringify(makePuzzle({ words: LIST, size: 15, level: 'hard', seed: 5 }).grid) !== JSON.stringify(makePuzzle({ words: LIST, size: 15, level: 'hard', seed: 6 }).grid), 'reshuffled');

// too many long words for a small grid: the ones that do not fit are reported, never dropped
const crowd = Array.from({ length: 30 }, (_, i) => 'ABCDEFGHIJ'.split('').map((ch, k) => String.fromCharCode(65 + ((i * 7 + k * 3) % 26))).join('')).map((w) => ({ word: w, show: w }));
const tight = makePuzzle({ words: crowd, size: 10, level: 'easy', seed: 2 });
ok(tight.missing.length > 0, 'a crowded grid reports words that did not fit');
eq(tight.placed.length + tight.missing.length, crowd.length, 'crowded: every word accounted for');
for (const w of tight.placed) eq(cells(w).map(([r, c]) => tight.grid[r][c]).join(''), w.word, 'crowded placed word');

if (bad.length) { console.error(bad.slice(0, 20).join('\n')); process.exit(1); }
console.log('ok', seen, 'puzzles');
