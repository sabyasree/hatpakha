// The print-and-play pages: the rules in resources/js/tools/kids-play.js. Run: node tests/js/kids-play.check.mjs → "ok".
// The promises: every number on a dice mat can be rolled; a clip card has exactly one right answer; the mini-book's
// panels come out in reading order when the sheet is folded; dot marker circles never touch; nothing overlaps on an
// I-spy sheet and its counts are true; a fortune teller has eight answers that fit; each mystery picture is a sound
// picture whose color lists cover every colored square once; the board's path runs from START to FINISH with no gap;
// the paper die's opposite faces add up to seven; and the same seed always gives the same sheet.
import { readFileSync } from 'node:fs';
import { rng, ROLL_SPREAD, ROLL_COLS, makeRollMat, MINI_PANELS, MINI_CUT, MINI_BOOKS, miniPages, miniFolds, SHEET, MARGIN, CLIP_KINDS, makeClipCards,
    DOT, DOT_SHAPES, outline, dotPage, REPORTS, REPORT_TOPICS, SPY_SETS, SPY_GRID, makeSpy, TELLER_FLAPS, TELLER_SETS, TELLER_TOPICS, TELLER_CAPS, makeTeller,
    tellerLayout, tellerLines, PIC_COLORS, pictureFaults, colorKey, ranges, BOARD, boardPath, boardSpaces, CARD_SETS, CARD_TOPICS, makeCards, DIE_NET, PIPS } from '../../resources/js/tools/kids-play.js';

const bad = [];
const ok = (cond, what) => { if (!cond) bad.push(what); };
const eq = (a, b, what = '') => ok(JSON.stringify(a) === JSON.stringify(b), `${what} ${JSON.stringify(a)} ≠ ${JSON.stringify(b)}`);
const seeds = Array.from({ length: 60 }, (_, i) => 1 + i * 7919);
const read = (f) => readFileSync(new URL(`../../${f}`, import.meta.url), 'utf8');
// the thirteen code-drawn shapes (App\Support\ActivityPacks::SHAPES) and the mystery pictures, read from their PHP files
const SHAPES = Object.fromEntries([...read('app/Support/ActivityPacks.php').matchAll(/'(\w+)' => '(M[^']+)'/g)].map((m) => [m[1], m[2]]));
eq(Object.keys(SHAPES).length, 13, 'thirteen shapes');
const PICTURES = Object.fromEntries([...read('resources/play/pictures.php').matchAll(/'(\w+)' => \['title' => '([^']+)', 'name' => '([^']+)', 'rows' => \[((?:\s*'[^']*',)+)/g)]
    .map((m) => [m[1], { title: m[2], name: m[3], rows: [...m[4].matchAll(/'([^']*)'/g)].map((r) => r[1]) }]));

// ---------- 1. roll and cover ----------
for (const [dice, lo, hi] of [['one', 1, 6], ['two', 2, 12]]) {
    eq(Object.values(ROLL_SPREAD[dice]).reduce((a, b) => a + b, 0), 24, `${dice}: 24 spaces`);
    for (const seed of seeds) {
        const mat = makeRollMat({ dice }, rng(seed));
        eq(mat.length, 24, `${dice} mat size`);
        ok(mat.every((n) => Number.isInteger(n) && n >= lo && n <= hi), `${dice}: a number that cannot be rolled`);
        for (let n = lo; n <= hi; n++) eq(mat.filter((v) => v === n).length, ROLL_SPREAD[dice][n], `${dice}: how often ${n} appears`);
        eq(makeRollMat({ dice }, rng(seed)), mat, 'the same seed gives the same mat');
    }
    ok(new Set(seeds.map((s) => makeRollMat({ dice }, rng(s)).join())).size > 50, `${dice}: mats differ from seed to seed`);
}
eq(24 % ROLL_COLS, 0, 'full rows');
// with two dice, a sum that is rolled more often never has fewer spaces
const ways = (s) => 6 - Math.abs(7 - s);
for (let a = 2; a <= 12; a++) for (let b = 2; b <= 12; b++) if (ways(a) > ways(b)) ok(ROLL_SPREAD.two[a] >= ROLL_SPREAD.two[b], `two dice: ${a} is rolled more often than ${b}`);
eq(ROLL_SPREAD.two[7], Math.max(...Object.values(ROLL_SPREAD.two)), '7 has the most spaces');

// ---------- 3. the mini-book ----------
eq(MINI_PANELS.map((p) => p.page).sort(), [1, 2, 3, 4, 5, 6, 7, 8], 'eight pages, each once');
const at = (col, row) => MINI_PANELS.find((p) => p.col === col && p.row === row);
ok(MINI_PANELS.every((p) => p.turned === (p.row === 0)), 'the top row is printed upside down, the bottom row upright');
eq([0, 1, 2, 3].map((c) => at(c, 1).page), [8, 1, 2, 3], 'bottom row');
eq([0, 1, 2, 3].map((c) => at(c, 0).page), [7, 6, 5, 4], 'top row');
// Folded: the sheet is folded along its middle (print outside) and its ends pushed together, so the cut opens. Four
// leaves then stand round the spine; going round, each leaf's two faces are: the two bottom middle panels (joined at
// the fold between them), the right-hand column (bottom, then top), the two top middle panels, the left-hand column
// (top, then bottom). A book reads the faces in that order, starting at the cover.
const round = [at(1, 1), at(2, 1), at(3, 1), at(3, 0), at(2, 0), at(1, 0), at(0, 0), at(0, 1)].map((p) => p.page);
eq(round, [1, 2, 3, 4, 5, 6, 7, 8], 'the pages come out in order when folded');
// the spine of a right-hand page (odd) is on its left, of a left-hand page (even) on its right: the spine is the fold
// between columns 0|1 for columns 0 and 1, and between 2|3 for columns 2 and 3; a turned panel swaps left and right
for (const p of MINI_PANELS) {
    const spineOnSheetLeft = p.col === 1 || p.col === 3;
    const spineOnPageLeft = p.turned ? !spineOnSheetLeft : spineOnSheetLeft;
    eq(spineOnPageLeft, p.page % 2 === 1, `page ${p.page}: the spine is on the right side of the page`);
}
eq(MINI_CUT, { row: 1, fromCol: 1, toCol: 3 }, 'the cut runs under the two middle panels');
for (const paper of ['letter', 'a4']) {
    const { xs, y } = miniFolds(paper);
    const [pw, ph] = SHEET[paper];
    eq(xs.map((x) => Math.round((x + MARGIN) * 100) / 100), [pw / 4, pw / 2, (3 * pw) / 4].map((x) => Math.round(x * 100) / 100), `${paper}: the folds are the paper's quarters`);
    eq(y + MARGIN, ph / 2, `${paper}: the long fold is the paper's middle`);
}
eq(Object.keys(MINI_BOOKS).length, 11, 'the blank book and ten readers');
const sentences = [];
for (const [id, b] of Object.entries(MINI_BOOKS)) {
    const pages = miniPages(id);
    eq(pages.map((p) => p.page), [1, 2, 3, 4, 5, 6, 7, 8], `${id}: eight pages`);
    eq([pages[0].kind, pages[7].kind], ['cover', 'end'], `${id}: cover first, the end last`);
    eq(b.pages.length, 6, `${id}: six pages inside`);
    if (id === 'blank') { ok(b.pages.every((p) => p.say === ''), 'the blank book has no words'); continue; }
    ok(b.title.length > 0 && b.title.length <= 22, `${id}: a title that fits the cover`);
    for (const p of b.pages) {
        ok(p.say.length >= 6 && p.say.length <= 26, `${id}: "${p.say}" fits a small page`);
        ok(/^[A-Z]/.test(p.say) && /[.!]$|\.\.\.$/.test(p.say), `${id}: "${p.say}" is a sentence`);
        sentences.push(p.say);
        if (p.pic[0] === 'shape' || p.pic[0] === 'count' || p.pic[0] === 'sized') ok(p.pic[1] in SHAPES, `${id}: the shape ${p.pic[1]} exists`);
        if (p.pic[0] === 'count') ok(new RegExp(`^(One|Two|Three|Four|Five|Here)`).test(p.say), `${id}: a counting sentence`);
    }
    ok(b.words.length >= 5 && b.words.length <= 10, `${id}: a short word list`);
    const text = b.pages.map((p) => p.say.toLowerCase()).join(' ');
    for (const w of b.words) ok(text.includes(w.toLowerCase()), `${id}: the word "${w}" is in the book`);
}
eq(new Set(sentences).size, sentences.length, 'no sentence is used in two books');
// the counting book shows as many things as it says
const NUM = { One: 1, Two: 2, Three: 3, Four: 4, Five: 5 };
for (const p of MINI_BOOKS.count.pages.slice(0, 5)) eq(p.pic[2], NUM[p.say.split(' ')[0]], `counting book: ${p.say}`);
eq(miniPages('colors', '  My Own Title  ')[0].say, 'My Own Title', 'a typed title is used');
eq(miniPages('colors', '')[0].say, 'I See Colors', 'the book\'s own title otherwise');

// ---------- 4. clip cards ----------
eq(CLIP_KINDS.length, 10, 'ten kinds of clip card');
const clockOf = (h, m) => `${h}:${String(m).padStart(2, '0')}`;
for (const kind of CLIP_KINDS) {
    for (const seed of seeds) {
        const cards = makeClipCards({ kind, count: 8 }, rng(seed));
        eq(cards.length, 8, `${kind}: eight cards`);
        for (const c of cards) {
            eq(c.options.length, 3, `${kind}: three answers`);
            eq(new Set(c.options).size, 3, `${kind}: three different answers`);
            eq(c.options.filter((o) => o === c.answer).length, 1, `${kind}: exactly one right answer`);
            const [what, a, b] = c.show;
            // the answer worked out again from what the card shows
            if (what === 'things' || what === 'frames') eq(c.answer, a, `${kind}: the count`);
            if (what === 'sum') { const [x, op, y] = a.split(' '); eq(c.answer, op === '+' ? +x + +y : +x - +y, `${kind}: ${a}`); ok(c.answer >= 0 && c.answer <= 10, `${kind}: within 10`); }
            if (what === 'words') eq(c.answer, Math.max(...c.options), 'the biggest');
            if (what === 'clock') { eq(c.answer, clockOf(a, b), 'the time'); ok(a >= 1 && a <= 12 && [0, 30].includes(b), 'an hour or a half hour'); }
            if (what === 'row') { const by = a[1] - a[0]; ok([2, 5, 10].includes(by) && a[2] - a[1] === by && a[3] === '?', 'a skip-counting row'); eq(c.answer, a[2] + by, 'what comes next'); }
            if (what === 'shape') eq(c.answer, a, 'the shape');
            if (typeof c.answer === 'number') ok(c.options.every((o) => Number.isInteger(o) && o >= 0), `${kind}: no answer below zero`);
        }
        if (kind !== 'biggest') eq(new Set(cards.map((c) => JSON.stringify(c.show))).size, 8, `${kind}: no question twice on a sheet`);
        eq(makeClipCards({ kind, count: 8 }, rng(seed)), cards, `${kind}: the same seed gives the same cards`);
    }
}
ok(makeClipCards({ kind: 'count10' }, rng(3)).every((c) => c.answer >= 1 && c.answer <= 10), 'count to 10');
ok(makeClipCards({ kind: 'count20' }, rng(3)).every((c) => c.answer >= 11 && c.answer <= 20), 'count 11 to 20');

// ---------- 5. dot marker pages ----------
const boxes = [[186, 172], [180, 190]];
const items = [...'ABCDEFGHIJKLMNOPQRSTUVWXYZ'].map((item) => ({ kind: 'letter', item })), numbers = Array.from({ length: 11 }, (_, n) => ({ kind: 'number', item: String(n) }));
const shapeIds = ['circle', 'square', 'triangle', 'diamond', 'star', 'heart', 'apple', 'pumpkin', 'egg', 'tree', 'leaf'];
for (const what of [...items, ...numbers, ...shapeIds.map((item) => ({ kind: 'shape', item }))]) {
    for (const [bw, bh] of boxes) {
        const page = dotPage(what, bw, bh, SHAPES);
        ok(page !== null, `${what.item}: can be drawn`);
        if (!page) continue;
        ok(page.dots.length >= 5 && page.dots.length <= 30, `${what.item}: ${page.dots.length} circles`);
        eq(page.r, DOT.r, 'the circle is the size of a dot marker');
        for (const [x, y] of page.dots) ok(x >= page.r - 0.01 && x <= bw - page.r + 0.01 && y >= page.r - 0.01 && y <= bh - page.r + 0.01, `${what.item}: a circle outside the page`);
        for (let i = 0; i < page.dots.length; i++) for (let j = i + 1; j < page.dots.length; j++) {
            ok(Math.hypot(page.dots[i][0] - page.dots[j][0], page.dots[i][1] - page.dots[j][1]) >= 2 * page.r + 0.49, `${what.item}: two circles touch`);
        }
    }
}
ok(dotPage({ kind: 'letter', item: '?' }, 180, 170) === null, 'an unknown letter gives nothing');
ok(dotPage({ kind: 'shape', item: 'no-such' }, 180, 170, SHAPES) === null, 'an unknown shape gives nothing');
for (const id of ['heart', 'apple', 'pumpkin', 'egg', 'tree', 'leaf']) {
    const pts = outline(SHAPES[id]);
    ok(pts.length > 8 && pts[0][0] === pts.at(-1)[0] && pts[0][1] === pts.at(-1)[1], `${id}: a closed outline`);
    ok(pts.every(([x, y]) => x >= 0 && x <= 100 && y >= 0 && y <= 100), `${id}: inside its box`);
}
ok(Object.values(DOT_SHAPES).every((pts) => Math.hypot(pts[0][0] - pts.at(-1)[0], pts[0][1] - pts.at(-1)[1]) < 1e-9), 'the plain shapes are closed');

// ---------- 6. the report sheets ----------
eq(REPORT_TOPICS.length, 10, 'ten report sheets');
const prompts = [];
for (const [id, r] of Object.entries(REPORTS)) {
    eq(r.young.length, 3, `${id}: three sentence starters`);
    ok(r.older.length >= 4 && r.older.length <= 5, `${id}: four or five headings`);
    const lines = r.older.reduce((n, [, k]) => n + k, 0);
    ok(lines >= 8 && lines <= 10, `${id}: ${lines} lines fit the page`);
    ok(r.older.every(([h, k]) => h.length <= 40 && k >= 1 && k <= 3), `${id}: headings fit`);
    // a frame only: no sentence here ends in a full stop, because none is a statement
    ok([...r.young, ...r.older.map(([h]) => h), r.title, r.nameLine, r.draw].every((t) => !/[.!?]$/.test(t)), `${id}: headings and starters, never a finished fact`);
    prompts.push(r.title);
}
eq(new Set(prompts).size, 10, 'ten different titles');

// ---------- 8. I spy ----------
eq(Object.keys(SPY_SETS).length, 10, 'ten I spy themes');
for (const [set, kinds] of Object.entries(SPY_SETS)) {
    eq(kinds.length, 5, `${set}: five kinds`);
    eq(new Set(kinds).size, 5, `${set}: five different kinds`);
    ok(kinds.every((k) => (k.startsWith('plain:') ? ['circle', 'square', 'triangle', 'diamond', 'star'].includes(k.slice(6)) : k in SHAPES)), `${set}: every picture exists`);
    for (const level of ['easy', 'more']) {
        for (const seed of seeds) {
            const d = makeSpy({ set, level }, rng(seed));
            const [n, lo, hi] = level === 'easy' ? [4, 2, 6] : [5, 3, 9];
            eq(d.kinds, kinds.slice(0, n), `${set} ${level}: the kinds`);
            ok(d.counts.every((c) => c >= lo && c <= hi), `${set} ${level}: counts in range`);
            eq(new Set(d.counts).size, n, `${set} ${level}: no two counts the same`);
            // the answer key's numbers are what is really on the sheet
            d.counts.forEach((c, k) => eq(d.items.filter((it) => it.kind === k).length, c, `${set} ${level}: the count of ${d.kinds[k]}`));
            eq(new Set(d.items.map((it) => `${it.col},${it.row}`)).size, d.items.length, `${set} ${level}: two pictures in one place`);
            ok(d.items.every((it) => it.col >= 0 && it.col < SPY_GRID.cols && it.row >= 0 && it.row < SPY_GRID.rows && Math.abs(it.dx) <= 1 && Math.abs(it.dy) <= 1 && Math.abs(it.turn) <= 25), `${set} ${level}: inside the field`);
            eq(makeSpy({ set, level }, rng(seed)), d, 'the same seed gives the same sheet');
        }
    }
}
ok(5 * 9 <= SPY_GRID.cols * SPY_GRID.rows, 'room for the fullest sheet');

// ---------- 10. the fortune teller ----------
eq(TELLER_TOPICS.length, 10, 'ten fortune tellers');
for (const [id, flaps] of Object.entries(TELLER_FLAPS)) { eq(flaps.length, 4, `${id}: four flaps`); eq(new Set(flaps).size, 4, `${id}: four different flaps`); ok(flaps.every((f) => f in SHAPES), `${id}: every flap picture exists`); }
const said = [];
for (const [id, list] of Object.entries(TELLER_SETS)) {
    eq(list.length, 8, `${id}: eight answers`);
    eq(new Set(list).size, 8, `${id}: eight different answers`);
    for (const q of list) { ok(tellerLines(q) !== null, `${id}: "${q}" fits its triangle`); said.push(q); }
}
eq(new Set(said).size, said.length, 'no answer is in two sets');
ok(tellerLines('This sentence is far too long to be written under the flap of a paper fortune teller, whatever the size') === null, 'a long answer is refused');
ok(tellerLines('Hop on one foot 5 times.').every((l, i, all) => l.length <= TELLER_CAPS[all.length - 1 - i]), 'the lines fit, the last on the wide side');
for (const topic of TELLER_TOPICS) {
    for (const seed of seeds) {
        for (const table of topic === 'times' ? [2, 7, 12] : [2]) {
            const list = makeTeller({ topic, table }, rng(seed));
            eq(list.length, 8, `${topic}: eight answers`);
            if (topic !== 'blank') eq(new Set(list.map((x) => x.q)).size, 8, `${topic}: eight different questions`);
            for (const { q, a } of list) {
                const m = q.match(/^(\d+) ([+−×]) (\d+) = \?$/);
                if (['times', 'add', 'sub'].includes(topic)) {
                    ok(m !== null, `${topic}: "${q}" is a sum`);
                    if (m) eq(a, m[2] === '+' ? +m[1] + +m[3] : m[2] === '−' ? +m[1] - +m[3] : +m[1] * +m[3], q);
                    if (topic === 'times' && m) eq(+m[1], table, 'the chosen table');
                    ok(a >= 0, 'no answer below zero');
                } else eq(a, null, `${topic}: no one answer`);
            }
        }
    }
}
const L = tellerLayout();
eq([L.flaps.length, L.numbers.length, L.answers.length], [4, 8, 8], 'four flaps, eight numbers, eight answers');
const area = (pts) => Math.abs(pts.reduce((n, p, i) => n + p[0] * pts[(i + 1) % pts.length][1] - pts[(i + 1) % pts.length][0] * p[1], 0)) / 2;
const total = [...L.flaps, ...L.numbers, ...L.answers].reduce((n, r) => n + area(r.pts), 0);
ok(Math.abs(total - (4 / 16 + 8 / 32 + 8 / 32)) < 1e-9, 'the spaces have the sizes of the folded parts');
const inside = (p, pts) => { let s = 0; for (let i = 0; i < pts.length; i++) { const a = pts[i], b = pts[(i + 1) % pts.length]; const c = (b[0] - a[0]) * (p[1] - a[1]) - (b[1] - a[1]) * (p[0] - a[0]); if (Math.abs(c) < 1e-12) continue; if (s === 0) s = Math.sign(c); else if (Math.sign(c) !== s) return false; } return true; };
for (const r of [...L.flaps, ...L.numbers, ...L.answers]) ok(inside(r.at, r.pts), 'the words sit inside their own space');
// Folding: a corner is folded to the middle (a mirror in the line through the two nearest edge middles), the sheet
// turned over, and the new corner folded to the middle (a mirror in the nearest side of the inner square). After both,
// number i must lie exactly on answer i, and its words must read upright for someone outside that edge.
const fold = (k) => {   // the two mirrors for the flap of edge k, as functions on points
    const rot = (p, n) => { let [x, y] = p; for (let i = 0; i < ((n % 4) + 4) % 4; i++) [x, y] = [1 - y, x]; return [x, y]; };
    const first = ([x, y], left) => (left ? [0.5 - y, 0.5 - x] : [y + 0.5, x - 0.5]);   // top edge: the left corner, the right corner
    const second = ([x, y]) => [x, 0.5 - y];
    return (p, left) => rot(second(first(rot(p, 4 - k), left)), k);
};
const same = (a, b) => a.length === b.length && a.every((p) => b.some((q) => Math.hypot(p[0] - q[0], p[1] - q[1]) < 1e-9));
L.numbers.forEach((nb, i) => {
    const f = fold(Math.floor(i / 2));
    const left = i % 2 === 0;
    ok(same(nb.pts.map((p) => f(p, left)), L.answers[i].pts), `number ${i + 1} folds onto answer ${i + 1}`);
    // the way the number's top points on the sheet, carried through the folds, must point to the middle of the square
    const t = (nb.turn * Math.PI) / 180, up = [Math.sin(t), -Math.cos(t)];
    const a = f(nb.at, left), b = f([nb.at[0] + up[0] * 0.01, nb.at[1] + up[1] * 0.01], left);
    const dir = [b[0] - a[0], b[1] - a[1]], toMiddle = [0.5 - a[0], 0.5 - a[1]];
    const edge = [[0, 1], [-1, 0], [0, -1], [1, 0]][Math.floor(i / 2)];   // from edge k toward the middle
    ok(dir[0] * edge[0] + dir[1] * edge[1] > 0.009, `number ${i + 1} reads upright from outside when folded`);
    ok(toMiddle[0] * edge[0] + toMiddle[1] * edge[1] > 0, `number ${i + 1} lies on its own flap`);
});
L.answers.forEach((an, i) => {
    const t = (an.turn * Math.PI) / 180, up = [Math.sin(t), -Math.cos(t)];
    const edge = [[0, 1], [-1, 0], [0, -1], [1, 0]][Math.floor(i / 2)];
    ok(Math.abs(up[0] - edge[0]) < 1e-9 && Math.abs(up[1] - edge[1]) < 1e-9, `answer ${i + 1} reads upright from outside`);
});

// ---------- 11. mystery pictures ----------
eq(Object.keys(PICTURES).length, 11, 'eleven mystery pictures');
eq(Object.keys(PIC_COLORS).length, 8, 'eight crayon colors');
for (const [id, pic] of Object.entries(PICTURES)) {
    eq(pictureFaults(pic.rows), [], `${id}: a sound picture`);
    const key = colorKey(pic.rows);
    const all = key.flatMap(([, list]) => list);
    eq(new Set(all).size, all.length, `${id}: no number in two lists`);
    ok(all.every((n) => Number.isInteger(n) && n >= 1 && n <= 100), `${id}: numbers 1 to 100`);
    // every colored square is in the list of its own color, and no white square is in any
    for (let n = 1; n <= 100; n++) {
        const ch = pic.rows[Math.floor((n - 1) / 10)][(n - 1) % 10];
        const inList = key.find(([, list]) => list.includes(n));
        if (ch === '.') ok(!inList, `${id}: ${n} stays white`);
        else ok(inList && inList[0] === PIC_COLORS[ch], `${id}: ${n} is ${PIC_COLORS[ch]}`);
    }
    for (const [, list] of key) eq([...list].sort((a, b) => a - b), list, `${id}: a list in counting order`);
    ok(/^(an?|the) /.test(pic.name), `${id}: a name for "The picture is ..."`);
}
// pictures that are the same on both sides are drawn so
for (const id of ['pumpkin', 'tree', 'star', 'rocket', 'flower', 'lamp', 'penguin']) ok(PICTURES[id].rows.every((r) => [...r].every((ch, c) => (ch === '.') === (r[9 - c] === '.'))), `${id}: the same shape left and right`);
eq(pictureFaults(['..........']), ['not ten rows of ten'], 'a short picture is refused');
eq(pictureFaults(Array(10).fill('rrrrrrrrrr')), ['two to four colors'], 'one color is not a picture');
ok(pictureFaults(['rrrrrr....', 'rrrrrr....', 'rrrrrr....', '..........', '..........', '..........', '....bbbbbb', '....bbbbbb', '....bbbbbb', '..........']).includes('in more than one piece'), 'two pieces are refused');
eq(ranges([1, 2, 3, 5, 7, 8, 10, 11, 12, 13]), ['1-3', '5', '7', '8', '10-13'], 'ranges');

// ---------- 12. the board game ----------
const path = boardPath();
eq(path.length, BOARD.spaces, '32 spaces');
eq([path[0].n, path.at(-1).n], [0, 31], 'numbered from START to FINISH');
eq(new Set(path.map((p) => `${p.col},${p.row}`)).size, 32, 'no space twice');
for (let i = 1; i < path.length; i++) eq(Math.abs(path[i].col - path[i - 1].col) + Math.abs(path[i].row - path[i - 1].row), 1, `space ${i} touches the one before`);
ok(path.every((p) => p.col >= 0 && p.col < BOARD.cols && p.row >= 0 && p.row < 5), 'on the board');
// no dead space: nothing branches off the path, so each space touches only its neighbors along the path (and START and FINISH one)
for (const p of path) {
    const near = path.filter((q) => Math.abs(q.col - p.col) + Math.abs(q.row - p.row) === 1).map((q) => q.n);
    eq(near.sort((a, b) => a - b), [p.n - 1, p.n + 1].filter((n) => n >= 0 && n < 32), `space ${p.n}: only the path leads on`);
}
for (const seed of seeds) {
    const kinds = boardSpaces(rng(seed));
    eq(kinds.length, 32, 'a kind for each space');
    eq([kinds[0], kinds[31]], ['start', 'finish'], 'START and FINISH');
    eq(kinds.filter((k) => k === 'start' || k === 'finish').length, 2, 'one START, one FINISH');
    eq(kinds.filter((k) => k === 'card').length, 8, 'eight card spaces');
    const arrows = kinds.map((k, i) => [k, i]).filter(([k]) => k === 'back' || k === 'ahead');
    ok(arrows.length >= 3 && arrows.length <= 5, `seed ${seed}: ${arrows.length} arrow spaces`);
    for (const [k, i] of arrows) {
        const to = k === 'back' ? i - 2 : i + 2;
        ok(to > 0 && to < 31, 'an arrow never leaves the path or ends the game');
        ok(kinds[to] === 'plain' || kinds[to] === 'card', `seed ${seed}: the arrow at ${i} lands on another arrow`);
    }
    eq(boardSpaces(rng(seed)), kinds, 'the same seed gives the same board');
}
eq(CARD_TOPICS.length, 10, 'ten kinds of card');
const tasks = [];
for (const [id, list] of Object.entries(CARD_SETS)) {
    eq(list.length, 12, `${id}: twelve cards`);
    eq(new Set(list).size, 12, `${id}: twelve different cards`);
    ok(list.every((t) => t.length <= 40 && /[.?]$|: \w+$/.test(t)), `${id}: short cards`);
    tasks.push(...list);
}
for (const topic of CARD_TOPICS) {
    for (const seed of seeds) {
        const cards = makeCards({ topic }, rng(seed));
        eq(cards.length, 12, `${topic}: twelve cards`);
        if (topic !== 'blank') eq(new Set(cards.map((c) => c.q)).size, 12, `${topic}: twelve different cards`);
        for (const { q, a } of cards) {
            const m = q.match(/^(\d+) ([+−×]) (\d+) = \?$/);
            if (['add', 'sub', 'times'].includes(topic)) {
                ok(m !== null, `${topic}: "${q}" is a sum`);
                if (m) eq(a, m[2] === '+' ? +m[1] + +m[3] : m[2] === '−' ? +m[1] - +m[3] : +m[1] * +m[3], q);
                ok(a >= 0, 'no answer below zero');
            } else eq(a, null, `${topic}: no one answer`);
        }
    }
}
eq(DIE_NET.faces.length, 6, 'six faces');
eq(DIE_NET.faces.map((f) => f.pips).sort(), [1, 2, 3, 4, 5, 6], 'one to six, each once');
eq(new Set(DIE_NET.faces.map((f) => `${f.col},${f.row}`)).size, 6, 'six different squares');
for (const [a, b] of DIE_NET.opposite) eq(DIE_NET.faces[a].pips + DIE_NET.faces[b].pips, 7, 'opposite faces add up to seven');
// which faces are opposite, worked out by rolling the cube over the net: a face two steps away in a straight line is opposite
for (const [a, b] of DIE_NET.opposite) {
    const A = DIE_NET.faces[a], B = DIE_NET.faces[b];
    ok((A.col === B.col && Math.abs(A.row - B.row) === 2) || (A.row === B.row && Math.abs(A.col - B.col) === 2), 'opposite faces are two apart in a line');
}
// a cube has twelve edges; the net joins five, so seven tabs glue the rest, each on an outer edge of its square
eq(DIE_NET.tabs.length, 7, 'seven tabs');
const has = (c, r) => DIE_NET.faces.some((f) => f.col === c && f.row === r);
for (const t of DIE_NET.tabs) {
    ok(has(t.col, t.row), 'a tab is on a face');
    const [dc, dr] = { top: [0, -1], bottom: [0, 1], left: [-1, 0], right: [1, 0] }[t.side];
    ok(!has(t.col + dc, t.row + dr), 'a tab is on an outer edge');
}
eq(new Set(DIE_NET.tabs.map((t) => `${t.col},${t.row},${t.side}`)).size, 7, 'seven different edges');
for (let n = 1; n <= 6; n++) eq(PIPS[n].length, n, `${n} pips`);

if (bad.length) { console.error([...new Set(bad)].slice(0, 40).join('\n')); process.exit(1); }
console.log('ok');
