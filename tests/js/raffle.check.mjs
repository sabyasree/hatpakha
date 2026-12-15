// D432/D433: the raffle ticket rules (resources/js/tools/raffle.js). Run: node tests/js/raffle.check.mjs → prints "ok".
import {
    formatNumber, normalise, ticketNumbers, grid, ticketSize, sheets, backSlots, slipLayout, slipPages,
    formatDate, formatTime, drawWhen, formatPrice, PAPER, FOOT, MARK, MAX_TICKETS, MAX_RATIO, orientation, area,
} from '../../resources/js/tools/raffle.js';

const bad = [];
const ok = (cond, what) => { if (!cond) bad.push(what); };
const eq = (a, b, what = '') => ok(JSON.stringify(a) === JSON.stringify(b), `${what} ${JSON.stringify(a)} ≠ ${JSON.stringify(b)}`);

// numbers: leading zeros, a prefix, never cut short
eq(formatNumber(1, 4), '0001', 'four digits');
eq(formatNumber(7, 0), '7', 'no zeros');
eq(formatNumber(12, 3, 'A-'), 'A-012', 'prefix');
eq(formatNumber(12345, 3), '12345', 'a long number is not cut');
eq(formatNumber(5, 9), '5', 'an unknown width means no zeros');

// the settings, made safe
eq(normalise({}), { start: 1, count: 1, pad: 4, prefix: '', per: 8, paper: 'letter', stack: false }, 'defaults');
eq(normalise({ count: 5000 }).count, MAX_TICKETS, 'at most 1000');
eq(normalise({ count: -3 }).count, 1, 'at least one');
eq(normalise({ start: 'abc' }).start, 1, 'a start that is not a number');
eq(normalise({ start: 250000 }).start, 99999, 'start capped');
eq(normalise({ pad: '0' }).pad, 0, 'no zeros chosen');
eq(normalise({ per: 9 }).per, 8, 'unknown layout → 8');
eq(normalise({ prefix: 'ABCDEFGHIJ' }).prefix, 'ABCDEF', 'prefix cut to 6');
eq(normalise({ paper: 'a4' }).paper, 'a4');

// the list
eq(ticketNumbers({ start: 98, count: 4, pad: 3 }), ['098', '099', '100', '101'], 'runs on');
eq(ticketNumbers({ start: 1, count: 500, pad: 4 }).at(-1), '0500', 'to 500');
eq(new Set(ticketNumbers({ start: 1, count: 1000, pad: 0 })).size, 1000, 'all different');

// the sheets: across the page
eq(sheets(20, 8), [[0, 1, 2, 3, 4, 5, 6, 7], [8, 9, 10, 11, 12, 13, 14, 15], [16, 17, 18, 19, null, null, null, null]], 'across');
eq(sheets(0, 8), [], 'nothing');
// down the stack: page p, slot s holds s·P + p; every ticket exactly once
const st = sheets(20, 8, true);
eq(st.length, 3, 'three pages');
eq(st[0], [0, 3, 6, 9, 12, 15, 18, 21 >= 20 ? null : 21], 'stack page 1');
eq(st[1].slice(0, 3), [1, 4, 7], 'stack page 2');
for (const [count, per] of [[20, 8], [500, 10], [37, 12], [1000, 8], [1, 10]]) {
    for (const stack of [false, true]) {
        const all = sheets(count, per, stack).flat().filter((x) => x !== null).sort((a, b) => a - b);
        eq(all, Array.from({ length: count }, (_, i) => i), `${count}/${per}/${stack} each once`);
        ok(sheets(count, per, stack).every((p) => p.length === per), `${count}/${per} full pages`);
    }
}
// cutting a pile of stack-ordered sheets: each slot's pile reads in order from the top sheet down
const pile = sheets(40, 8, true);
for (let s = 0; s < 8; s++) {
    const col = pile.map((p) => p[s]);
    ok(col.every((x, i) => i === 0 || x === col[i - 1] + 1), `slot ${s} pile in order`);
}

// the layouts fit the page (D433: 8 to a sheet prints sideways; crop marks in a band round the grid)
eq(orientation(8), 'landscape', '8 sideways');
eq(orientation(10), 'portrait');
eq(orientation(12), 'portrait');
eq(area('letter', 8), [PAPER.letter[1], PAPER.letter[0]], 'turned');
for (const paper of ['letter', 'a4']) {
    for (const per of [8, 10, 12]) {
        const { cols, rows } = grid(per);
        eq(cols * rows, per, `${per} slots`);
        const t = ticketSize(paper, per);
        const [W, H] = area(paper, per);
        eq(t.page, [W, H], `${paper} ${per} page`);
        ok(t.left >= MARK - 0.01 && t.left + t.w * cols <= W - MARK + 0.01, `${paper} ${per} width with the crop-mark band`);
        ok(t.top + t.h * rows + MARK + FOOT <= H + 0.01, `${paper} ${per} height`);
        ok(Math.abs(t.left * 2 + t.w * cols - W) < 0.05, `${paper} ${per} centred`);
        ok(t.h >= 35, `${paper} ${per} tall enough for three lines`);
        ok(t.w / t.h <= MAX_RATIO + 0.01, `${paper} ${per} not longer than a real ticket`);
        ok(t.stub > 22 && t.stub < t.w / 2, `${paper} ${per} stub`);
    }
    // 8 to a sheet keeps the ticket shape (about 2.5–2.8 : 1), not the old fat 1.5 : 1
    const e = ticketSize(paper, 8);
    ok(e.w / e.h > 2.5, `${paper} 8 a sheet is ticket-shaped (${(e.w / e.h).toFixed(2)})`);
    for (const land of [false, true]) {
        const sl = slipLayout(paper, land);
        eq(sl.per, 24, `${paper} ${land} 24 slips`);
        ok(sl.h >= 18 && sl.rows * sl.h + 12 + FOOT <= sl.page[1] + 0.01 && sl.cols * sl.w <= sl.page[0] + 0.01, `${paper} ${land} slips fit`);
    }
}
eq(slipPages(0, 'letter'), 0);
eq(slipPages(slipLayout('letter').per + 1, 'letter'), 2, 'one more slip, one more page');
eq(slipPages(100, 'a4', true), 5, 'sideways slips');

// the back of a sheet: columns swap, rows stay
eq(backSlots(8), [1, 0, 3, 2, 5, 4, 7, 6], 'mirrored');
eq([...backSlots(12)].sort((a, b) => a - b), Array.from({ length: 12 }, (_, i) => i), 'every front has a back');

// the draw date (fixed dates, so the check never depends on today)
eq(formatDate('2027-03-14'), 'Sunday, March 14, 2027', 'date');
eq(formatDate('2028-02-29'), 'Tuesday, February 29, 2028', 'leap day');
eq(formatDate('2027-02-29'), '', 'no such day');
eq(formatDate(''), '', 'no date');
eq(formatTime('19:30'), '7:30 PM');
eq(formatTime('00:05'), '12:05 AM');
eq(formatTime('12:00'), '12:00 PM', 'noon');
eq(formatTime('25:00'), '', 'no such time');
eq(drawWhen('2027-03-14', '19:30'), 'Sunday, March 14, 2027 at 7:30 PM');
eq(drawWhen('', '19:30'), '7:30 PM');
eq(drawWhen('', ''), '');

// the price
eq(formatPrice('$', '5'), '$5');
eq(formatPrice('$', '2.5'), '$2.50');
eq(formatPrice('€', '10'), '€10');
eq(formatPrice('USD', '5'), 'USD 5', 'letters get a space');
eq(formatPrice('$', '5 for $20'), '5 for $20', 'free text stays');
eq(formatPrice('$', ''), '', 'no price');
eq(formatPrice('', '3'), '3');

if (bad.length) { console.error(bad.join('\n')); process.exit(1); }
console.log('ok');
