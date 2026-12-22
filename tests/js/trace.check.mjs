// The rules of the tracing sheets (resources/js/tools/trace.js), run by tests/Feature/TracingSheetsTest.php with the
// words the letter pages trace and the pattern names the pages offer: node tests/js/trace.check.mjs <file.json>.
// Prints "ok", or what is wrong.
import { readFileSync } from 'node:fs';
import { shape, known, START, DIGITS, NUMBER_WORDS, PATTERNS, BODY, LINES, singlePage, rowPages, patternPages, countDots, findGrid, writeRows, tenFrame, rng } from '../../resources/js/tools/trace.js';

const given = process.argv[2] ? JSON.parse(readFileSync(process.argv[2], 'utf8')) : { words: ['ant', 'jug', 'zip'], patterns: Object.keys(PATTERNS) };
const bad = [];
const check = (ok, what) => { if (!ok) bad.push(what); };
const width = (text, S) => (shape(text).width * S) / 100;
const ABC = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

// every letter and numeral has a shape, a start dot that lies on it, and stays inside the lines
for (const ch of [...ABC, ...ABC.toLowerCase(), ...'0123456789']) {
    check(known(ch), `${ch} has no shape`);
    const s = shape(ch);
    check(s.strokes.length > 0 && s.width > 0, `${ch} is empty`);
    const pts = s.strokes.flat();
    check(pts.every(([x, y]) => x >= -0.01 && x <= s.width + 0.01 && y >= -100.01 && y <= 50.01), `${ch} leaves its box`);
    check(Boolean(START[ch]), `${ch} has no start dot`);
    if (START[ch]) check(pts.some(([x, y]) => Math.hypot(x - START[ch][0], y - START[ch][1]) < 6), `${ch} starts off its own line`);
    if ((ABC.includes(ch) && ch !== 'Q') || /\d/.test(ch)) check(pts.every(([, y]) => y <= 0.01), `${ch} goes under the bottom line`);
}
check(Object.keys(DIGITS).length === 10, 'ten numerals');
check(NUMBER_WORDS.length === 21 && NUMBER_WORDS[13] === 'thirteen' && NUMBER_WORDS[20] === 'twenty', 'number words 0 to 20');
for (const w of [...given.words, ...NUMBER_WORDS]) check(known(w), `"${w}" cannot be drawn`);

// the rows of every page fit the paper, for every number of lines
const inside = (rows, H, what) => rows.forEach((r) => check(r.top >= -0.01 && r.base <= H + 0.01 && r.base > r.top, `${what}: a row leaves the page`));
for (const paper of ['letter', 'a4']) {
    const [W, H] = BODY[paper];
    for (let lines = LINES.min; lines <= LINES.max; lines++) {
        for (const U of ABC) {
            const l = U.toLowerCase();
            const page = singlePage({ kind: 'latin', item: { model: U + l, units: [U, l, U + l], word: given.words.filter((w) => w.includes(l)).slice(0, 3) }, width, paper, lines, blank: 2 });
            check(page.rows.length === lines, `${U}: ${lines} lines asked, ${page.rows.length} drawn`);
            inside(page.rows, H, `${U} ${paper} ${lines}`);
            check(page.model.x + page.model.w <= W, `${U}: the model is too wide`);
            for (const r of page.rows) for (const c of r.cells) check(c.x >= -0.01 && c.x + width(c.text, r.S) <= W + 0.01, `${U} ${paper} ${lines}: "${c.text}" runs off the line`);
            check(page.rows.some((r) => r.kind === 'trace') && page.rows.at(-1).kind === 'blank', `${U}: rows to trace, then rows to write`);
        }
        const all = rowPages({ kind: 'latin', items: [...ABC].map((U) => ({ model: U + U.toLowerCase() })), width, paper, lines });
        check(all.pages.length === Math.ceil(26 / lines), `whole alphabet at ${lines} lines: ${all.pages.length} pages`);
        check(all.pages.reduce((a, p) => a + p.rows.length, 0) === 26, 'whole alphabet: every letter once');
        const dotW = (n, S) => countDots(n, S * 0.07).w;
        const nums = rowPages({ kind: 'latin', items: Array.from({ length: 20 }, (_, i) => ({ model: String(i + 1), dots: i + 1, word: NUMBER_WORDS[i + 1] })), width, paper, lines, dotW });
        for (const p of [...all.pages, ...nums.pages]) {
            inside(p.rows, H, `rows ${paper} ${lines}`);
            for (const r of p.rows) {
                check(r.cells.length >= 2 && r.cells[0].solid && !r.cells[1].solid, 'a row is a dark model, then dotted copies');
                const end = Math.max(...r.cells.map((c) => c.x + width(c.text, r.S)), r.word ? r.word.x + width(r.word.text, r.S) : 0);
                check(end <= W + 0.01, `rows ${paper} ${lines}: "${r.item.model}" runs off the line`);
                if (r.word) check(r.cells.at(-1).x + width(r.cells.at(-1).text, r.S) <= r.word.x + 0.01, `"${r.item.model}": the copies run into the word`);
            }
        }
        for (const single of [true, false]) {
            for (const band of ['pattern', 'cut']) {
                const pat = patternPages({ patterns: given.patterns, single, paper, lines, band });
                check(pat.pages.length === (single ? given.patterns.length : Math.ceil(given.patterns.length / lines)), `patterns: ${pat.pages.length} pages`);
                for (const p of pat.pages) {
                    inside(p.rows, H, `patterns ${paper} ${lines}`);
                    for (const r of p.rows) {
                        check(r.strokes.length > 0, `${r.pattern}: nothing to trace`);
                        check(r.strokes.flat().every(([x, y]) => x >= -0.01 && x <= W + 0.01 && y <= 0.01 && y >= -r.S - 0.01), `${r.pattern} ${paper} ${lines}: the line leaves its row`);
                    }
                }
            }
        }
        const wr = writeRows({ units: ['G', 'g', 'Gg'], paper, lines });
        check(wr.rows.length === lines && wr.rows[1].text === 'g', 'rows to write alone');
        inside(wr.rows, H, 'write alone');
    }
}
for (const p of given.patterns) check(p in PATTERNS, `the page offers "${p}", which is not drawn`);

// counting dots: as many as the number, in rows of ten
for (let n = 1; n <= 20; n++) {
    const d = countDots(n, 1);
    check(d.pts.length === n, `${n} dots`);
    check(d.pts.every(([x, y]) => x <= d.w + 0.01 && y <= d.h + 0.01), `${n}: a dot outside its block`);
}

// find and circle: the letter is there, the count is right, the same sheet every time
for (const U of ABC) {
    const targets = [U, U.toLowerCase()];
    const a = findGrid({ targets, pool: [...ABC, ...ABC.toLowerCase()], seed: U.charCodeAt(0) });
    const b = findGrid({ targets, pool: [...ABC, ...ABC.toLowerCase()], seed: U.charCodeAt(0) });
    check(JSON.stringify(a) === JSON.stringify(b), `${U}: the find sheet changes between prints`);
    const flat = a.cells.flat();
    check(a.cells.length === 6 && flat.length === 36, `${U}: six rows of six`);
    check(flat.filter((c) => targets.includes(c)).length === a.count && a.count >= 12 && a.count <= 18, `${U}: ${a.count} to find`);
    check(a.cells.every((row) => row.some((c) => targets.includes(c)) && row.some((c) => !targets.includes(c))), `${U}: a row with nothing to find, or nothing else`);
}
for (let n = 1; n <= 10; n++) {
    const g = findGrid({ targets: [String(n)], pool: ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10'], rows: 2, cols: 8, seed: n });
    check(g.cells.flat().filter((c) => c === String(n)).length === g.count && g.count >= 4, `number ${n}: ${g.count} to find`);
    const f = tenFrame(n);
    check(f.length === 10 && f.filter(([, , on]) => on).length === n && f.slice(0, n).every(([, , on]) => on), `ten frame for ${n}`);
}
const r1 = rng(5), r2 = rng(5);
check([1, 2, 3].every(() => { const v = r1(); return v === r2() && v >= 0 && v < 1; }), 'the random source repeats');

console.log(bad.length ? [...new Set(bad)].slice(0, 25).join('\n') : 'ok');
process.exit(bad.length ? 1 : 0);
