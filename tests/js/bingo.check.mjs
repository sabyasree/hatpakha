// D393: the bingo card rules (resources/js/tools/bingo.js). Run: node tests/js/bingo.check.mjs → prints "ok".
import {
    makeCards, parseWords, wordsNeeded, callerList, letterFor, signature, squares, rng, cardLayout, orientation, fitSize, tooLong, lineCount,
    cardNo, PAPER, FOOT, PT, MIN_PT, BAND, LARGE_MIN_PT, callItems, readGame, shuffle,
} from '../../resources/js/tools/bingo.js';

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

// D433: the printed sheet. Every card fits its slot inside the printable area, with square cells; 2 to a page turns
// sideways so each card keeps the tall card shape; bigger cells with fewer cards to a page.
for (const paper of ['letter', 'a4']) {
    const cells = {};
    for (const per of [1, 2, 4]) {
        for (const size of [3, 4, 5]) {
            const L = cardLayout(paper, per, size);
            const [W, H] = L.page;
            eq(L.land ? [H, W] : [W, H], PAPER[paper], `${paper} ${per} page`);
            eq(L.cols * L.rows, per, `${paper} ${per} slots`);
            ok(L.slot[0] * L.cols <= W + 1e-9 && L.slot[1] * L.rows <= H - FOOT + 1e-9, `${paper} ${per} slots fit the page`);
            ok(L.grid <= L.slot[0] - 2 * L.margin + 1e-9, `${paper} ${per} card fits across`);
            ok(L.cardH <= L.slot[1] - 2 * L.margin + 1e-9, `${paper} ${per} card fits down`);
            ok(Math.abs(L.cell * size - L.grid) < 1e-9 && Math.abs(L.band - L.grid * BAND) < 1e-9, 'square cells, the B-I-N-G-O row');
            ok(L.cardH / L.grid > 1, `${paper} ${per} a card is taller than wide`);
            if (size === 5) cells[per] = L.cell;
        }
    }
    eq(orientation(2), 'landscape'); eq(orientation(1), 'portrait'); eq(orientation(4), 'portrait');
    ok(cells[1] > cells[2] && cells[2] > cells[4], `${paper}: fewer cards to a page, bigger squares`);
    ok(cells[2] >= 22, `${paper}: 2 to a page gives squares of 22 mm or more (${cells[2].toFixed(1)})`);
    ok(cells[4] >= 16, `${paper}: 4 to a page still 16 mm squares`);
}

// the words on a card: ONE size per card, the longest word fits its cell, at most three lines, never under 9 pt
const fake = (t) => String(t).length * 0.5;   // a monospaced stand-in for the font: half an em a character
const cell = 22;
const room = cell * 0.86;
const phrases = ['Car seat', 'Diapers', 'Twinkle Twinkle Little Star', 'Bib'];
const fs = fitSize(phrases, cell, fake);
ok(fs >= MIN_PT * PT && fs <= cell * 0.26, 'size in range');
for (const p of phrases) {
    for (const w of p.split(' ')) ok(fake(w) * fs <= room + 1e-9, `"${w}" fits across`);
    ok(lineCount(p, fs, room, fake) <= 3, `"${p}" on three lines at most`);
}
ok(fitSize(['Bib', 'Cup'], cell, fake) > fs, 'shorter words, bigger letters');
eq(lineCount('a b c', 1, 100, fake), 1); eq(lineCount('aaaa bbbb', 1, 3, fake), 2);
eq(fitSize(['x'.repeat(40)], 16.8, fake), MIN_PT * PT, 'never under 9 pt');
eq(tooLong(['x'.repeat(40), 'Bib'], 16.8, fake), ['x'.repeat(40)], 'the long one is reported');
eq(tooLong(phrases, cell, fake), [], 'the usual words fit 2 to a page');
eq([cardNo(7, 20), cardNo(7, 100), cardNo(3, 9)], ['07', '007', '3'], 'card numbers');

// large print: one card to a page whatever "cards per page" says, upright, on the page, with bigger squares, title and
// card number than the ordinary 1-to-a-page card, for every card size and both papers
for (const paper of ['letter', 'a4']) {
    for (const size of [3, 4, 5]) {
        const plain = cardLayout(paper, 1, size);
        for (const per of [1, 2, 4]) {
            const L = cardLayout(paper, per, size, true);
            eq([L.per, L.land, L.large], [1, false, true], `${paper} large print: one upright card`);
            eq(L.page, PAPER[paper], `${paper} large print page`);
            ok(L.grid <= L.slot[0] - 2 * L.margin + 1e-9 && L.cardH <= L.slot[1] - 2 * L.margin + 1e-9, `${paper} ${size} large print card fits its page`);
            ok(L.cell > plain.cell && L.titlePt > plain.titlePt && L.metaPt >= 12, `${paper} ${size} large print is bigger`);
        }
        eq(plain.large, false, 'not large unless asked');
    }
}
ok(LARGE_MIN_PT > MIN_PT, 'large print has its own smallest size');
eq(tooLong(['Grandmother'], 22, fake), [], 'fits at 9 pt');
eq(tooLong(['Grandmother'], 22, fake, LARGE_MIN_PT), ['Grandmother'], 'but is too long to print large in that square');

// the online caller: every number once with its letter, or every word once; a saved game is read back safely
const nums = callItems('classic');
eq(nums.length, 75, '75 numbers to call');
eq([nums[0], nums[15], nums[74]], ['B 1', 'I 16', 'O 75'], 'with their letters');
eq(new Set(nums).size, 75, 'each once');
eq(callItems('words', ['Rattle', 'Bib', 'crib']), ['Bib', 'crib', 'Rattle'], 'the words of the list');
const order = shuffle(nums, rng(5));
eq(order.slice().sort(), nums.slice().sort(), 'a shuffle keeps every one, once');
ok(order.join() !== nums.join(), 'and mixes them');
eq(readGame({ sig: 'a', order: ['x', 'y'], pos: 1 }), { sig: 'a', order: ['x', 'y'], pos: 1 }, 'a saved game');
eq(readGame({ sig: 'a', order: ['x', 'y'], pos: 9 }).pos, 2, 'never past the end');
eq(readGame({ sig: 'a', order: ['x', 'y'], pos: -3 }).pos, 0, 'never before the start');
for (const junk of [null, 'x', 7, {}, { sig: 'a', order: [] }, { sig: 'a', order: 'xy' }, { sig: 1, order: ['x'] }, { sig: 'a', order: ['x', 5] },
    { sig: 'a', order: ['x'.repeat(99)] }, { sig: 'a', order: Array(301).fill('x') }]) eq(readGame(junk), null, 'junk in storage is dropped');

if (bad.length) { console.error(bad.join('\n')); process.exit(1); }
console.log('ok');
