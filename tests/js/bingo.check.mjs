// D393: the bingo card rules (resources/js/tools/bingo.js). Run: node tests/js/bingo.check.mjs → prints "ok".
import { makeCards, parseWords, wordsNeeded, callerList, letterFor, signature, squares, rng } from '../../resources/js/tools/bingo.js';

const bad = [];
const ok = (cond, what) => { if (!cond) bad.push(what); };
const eq = (a, b, what = '') => ok(JSON.stringify(a) === JSON.stringify(b), `${what} ${JSON.stringify(a)} ≠ ${JSON.stringify(b)}`);

// the same seed gives the same run, another seed another
eq(rng(42)(), rng(42)(), 'seeded');
ok(rng(42)() !== rng(43)(), 'another seed');

// classic cards: each column from its own 15, no repeats, FREE in the middle, all 100 different
const set = makeCards({ mode: 'classic', count: 100, free: true, seed: 12345 });
eq(set.cards.length, 100, 'hundred cards');
eq(set.error, null);
const sigs = new Set(set.cards.map(signature));
eq(sigs.size, 100, 'all different');
for (const card of set.cards) {
    eq(card.length, 5, 'five rows');
    eq(card[2][2], 'FREE', 'free centre');
    for (let c = 0; c < 5; c++) {
        const col = card.map((row) => row[c]).filter((x) => x !== 'FREE');
        eq(new Set(col).size, col.length, 'no repeat in a column');
        for (const n of col) ok(n >= 1 + 15 * c && n <= 15 + 15 * c, `column ${c} holds ${n}`);
    }
}
// the same set number gives the same cards
eq(makeCards({ mode: 'classic', count: 100, free: true, seed: 12345 }).cards, set.cards, 'reproducible');
ok(signature(makeCards({ mode: 'classic', count: 1, free: true, seed: 12346 }).cards[0]) !== signature(set.cards[0]), 'another set number, another card');
// free space off: 25 numbers, N column has five
const noFree = makeCards({ mode: 'classic', count: 3, free: false, seed: 7 }).cards[0];
ok(noFree.flat().every((x) => typeof x === 'number'), 'no FREE when off');
eq(new Set(noFree.flat()).size, 25, '25 different numbers');
// counts are kept between 1 and 100
eq(makeCards({ mode: 'classic', count: 500, seed: 1 }).cards.length, 100, 'at most 100');
eq(makeCards({ mode: 'classic', count: 0, seed: 1 }).cards.length, 1, 'at least 1');

// word lists
const p = parseWords('Diapers\n  baby   bottle \n\ndiapers\nRattle, Crib\n' + 'x'.repeat(60));
eq(p.words, ['Diapers', 'baby bottle', 'Rattle', 'Crib', 'x'.repeat(40)], 'parsed');
eq(p.repeats, 1, 'repeat counted');
eq(p.cut, 1, 'long one cut');

// how many words are needed
eq(wordsNeeded(5, true, 20), { need: 24, more: 4 }, '5x5 with free');
eq(wordsNeeded(5, false, 24), { need: 25, more: 1 }, '5x5 no free');
eq(wordsNeeded(4, true, 16), { need: 16, more: 0 }, '4x4 has no middle');
eq(wordsNeeded(3, true, 8), { need: 8, more: 0 }, '3x3 with free');
eq(squares(4, true), 16);

const words = Array.from({ length: 30 }, (_, i) => 'word' + i);
const short = makeCards({ mode: 'words', words: words.slice(0, 20), size: 5, free: true, count: 10, seed: 3 });
eq(short.cards.length, 0, 'too few words gives no cards');
eq(short.error, { need: 24, more: 4, have: 20 }, 'and says how many more');

for (const [size, free] of [[3, true], [3, false], [4, true], [5, true], [5, false]]) {
    const pool = size === 3 ? words.slice(0, free ? 8 : 9) : words;   // even the smallest list that is enough
    const r = makeCards({ mode: 'words', words: pool, size, free, count: 100, seed: 99 });
    eq(r.cards.length, 100, `${size}x${size} free=${free} hundred`);
    eq(new Set(r.cards.map(signature)).size, 100, `${size}x${size} all different`);
    for (const card of r.cards) {
        eq(card.length, size);
        const cells = card.flat();
        const real = cells.filter((x) => x !== 'FREE');
        eq(new Set(real).size, real.length, 'no word twice on a card');
        ok(real.every((w) => pool.includes(w)), 'only listed words');
        eq(cells.includes('FREE'), free && size % 2 === 1, `free square ${size}`);
        if (free && size % 2 === 1) eq(card[(size - 1) / 2][(size - 1) / 2], 'FREE', 'free in the middle');
    }
}

// caller's sheet
const calls = callerList('classic');
eq(calls.map(([l]) => l).join(''), 'BINGO');
eq(calls.flatMap(([, n]) => n).length, 75);
eq(calls[4][1][14], 75);
eq(callerList('words', ['pear', 'Apple', 'banana'])[0][1], ['Apple', 'banana', 'pear'], 'A to Z');
eq(callerList('words', ['100', '12', '9', '42', '1'])[0][1], ['1', '9', '12', '42', '100'], 'numbers in number order (D432)');
eq([1, 15, 16, 45, 46, 75].map(letterFor).join(''), 'BBINGO', 'letters');

if (bad.length) { console.error(bad.join('\n')); process.exit(1); }
console.log('ok');
