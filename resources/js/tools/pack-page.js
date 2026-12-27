// Activity packs: the page (resources/views/packs/show.blade.php). The rules are in ./pack.js (maze, scramble, code) and
// ./word-search.js (the word search). Every sheet is built here in millimetres, black on white, with SVG drawings in the
// site's fonts (look: resources/css/tools/packs.css), so it prints crisp on any printer; the preview on the mat is the same
// sheet, scaled. The pack's words come from the page (a JSON block written by the server); the reader types nothing.
import '../../css/tools/packs.css';
import { makePuzzle, parseWords, cells, rng, newSeed } from './word-search.js';
import { MAZE_SIZES, makeMaze, solveMaze, scramble, makeKey, encode } from './pack.js';
import { PAPER, FONT, INK, el, svg, mm, r2, shapeAt as shapeOf, sheetFrame, say, mazeBody, colorBody, scrambleBody, scrambleAnswers, fitInto } from './pack-sheets.js';

const KEY = 'hp.pack';
const SHEETS = ['wordsearch', 'maze', 'color', 'code', 'scramble', 'makewords', 'letters'];
/** what a level means on each sheet: the word search's grid, directions and number of words */
const LEVELS = {
    easy: { size: 11, words: 8, longest: 8, note: 'Easy: a small maze, 8 words running across and down, and a word box on the scramble.' },
    medium: { size: 13, words: 12, longest: 11, note: 'Medium: a bigger maze and 12 words, some of them diagonal.' },
    hard: { size: 15, words: 16, longest: 15, note: 'Hard: the biggest maze and 16 words running every way, backwards too.' },
};
const A = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

// the 26 signs of the secret code, each in a 10 x 10 box: [[path, filled?], ...]
const CIRCLE = 'M9 5 A4 4 0 1 1 1 5 A4 4 0 1 1 9 5 Z';
const SQUARE = 'M1.5 1.5 H8.5 V8.5 H1.5 Z';
const TRI = 'M5 1.2 L9 8.5 L1 8.5 Z';
const DIAMOND = 'M5 0.8 L8.6 5 L5 9.2 L1.4 5 Z';
const HEART = 'M5 8.8 C2 6.4 0.8 4.7 0.8 3.1 C0.8 1.7 1.9 0.8 3 0.8 C3.9 0.8 4.6 1.3 5 2.2 C5.4 1.3 6.1 0.8 7 0.8 C8.1 0.8 9.2 1.7 9.2 3.1 C9.2 4.7 8 6.4 5 8.8 Z';
const SIGNS = [
    [[CIRCLE]], [[SQUARE]], [[TRI]], [['M1 1.5 L9 1.5 L5 8.8 Z']], [[DIAMOND]],
    [['M5 1 V9 M1 5 H9']], [['M1.6 1.6 L8.4 8.4 M8.4 1.6 L1.6 8.4']],
    [['M5 0.6 L6.12 3.66 L9.37 3.78 L6.81 5.79 L7.7 8.92 L5 7.1 L2.3 8.92 L3.19 5.79 L0.63 3.78 L3.88 3.66 Z']],
    [[HEART]], [['M6.8 1 A4.2 4.2 0 1 0 6.8 9 A5.4 5.4 0 0 1 6.8 1 Z']],
    [['M5 9 V1.2 M2 4.2 L5 1.2 L8 4.2']], [['M1 5 H8.8 M5.8 2 L8.8 5 L5.8 8']], [['M5 1 V8.8 M2 5.8 L5 8.8 L8 5.8']], [['M9 5 H1.2 M4.2 2 L1.2 5 L4.2 8']],
    [[CIRCLE, true]], [[SQUARE, true]], [[TRI, true]], [['M1 7.5 A4 4 0 0 1 9 7.5 Z']],
    [['M2.9 1.4 H7.1 L9.2 5 L7.1 8.6 H2.9 L0.8 5 Z']], [['M1.5 3.4 H8.5 M1.5 6.6 H8.5']], [['M1 7.5 L3 2.5 L5 7.5 L7 2.5 L9 7.5']],
    [[CIRCLE], ['M6 5 A1 1 0 1 1 4 5 A1 1 0 1 1 6 5 Z', true]], [[SQUARE], ['M1.5 1.5 L8.5 8.5 M8.5 1.5 L1.5 8.5']],
    [[DIAMOND, true]], [[CIRCLE], ['M5 1 V9 M1 5 H9']], [[HEART, true]],
];

export function init(root, h) {
    const $ = (s) => root.querySelector(s);
    const $$ = (s) => [...root.querySelectorAll(s)];
    if (!$('[data-pk-data]')) return;   // the hub (/printable-activities/) only needs this file's styles
    const D = JSON.parse($('[data-pk-data]').textContent);
    if (!D.picture) $$('[data-pk-sheet="color"]').forEach((c) => { c.checked = false; c.disabled = true; });
    const has = (k) => k !== 'color' || !!D.picture;
    const saved = h.store.get(KEY, {});
    const st = {
        level: saved.level in LEVELS ? saved.level : 'medium',
        paper: saved.paper === 'a4' ? 'a4' : 'letter',
        answers: saved.answers !== false,
        sheets: Array.isArray(saved.sheets) && saved.sheets.some((k) => SHEETS.includes(k)) ? SHEETS.filter((k) => saved.sheets.includes(k)) : SHEETS.slice(),
        seed: newSeed(),
        view: 0,
    };
    const stack = $('[data-pk-box]');
    const front = $('[data-pk-preview]');
    const msg = $('[data-pk-msg]');
    let made = null;
    let scaler = null;
    let measure = null;
    let solo = false;   // one sheet asked for from its picture: not remembered for the next pack

    const save = () => h.store.set(KEY, { level: st.level, paper: st.paper, answers: st.answers, sheets: st.sheets });

    /** everything random about the set, made once per seed and level, so the puzzle and its answer page agree */
    function make() {
        const L = LEVELS[st.level];
        const list = D.words.filter((w) => w.replace(/[^A-Z]/gi, '').length <= L.longest).slice(0, L.words);
        const puz = makePuzzle({ words: parseWords(list.join('\n'), L.size).words, size: L.size, level: st.level, seed: st.seed });
        const [cols, rows] = MAZE_SIZES[st.level];
        const maze = makeMaze(cols, rows, rng(st.seed + 11));
        const rand = rng(st.seed + 23);
        const mixed = D.scramble.map((w) => [w, scramble(w, rand)]).filter(([, s]) => s);
        const key = makeKey(rng(st.seed + 37));
        const message = D.messages[st.seed % D.messages.length];
        return { puz, maze, path: solveMaze(maze), mixed, key, message, coded: encode(message, key) };
    }

    /** the pack's own shape, `s` mm across, as an outline to color */
    const shapeAt = (x, y, s, w = 0.5) => shapeOf(D.shape, x, y, s, w);
    /** a sheet's frame (./pack-sheets.js) on the chosen paper, with the pack's shape at the top */
    const sheet = (kick, title, name = true) => sheetFrame(st.paper, kick, title, { name, shape: D.shape });

    // ---------- 1. word search ----------
    function wordSearch(answers) {
        const { puz } = made;
        const { p, body, W, bh } = sheet(answers ? 'Answer key' : 'Word search', `${D.name} Word Search`, !answers);
        const words = puz.placed.map((w) => w.show);
        const cols = Math.max(...words.map((w) => w.length), 4) > 11 ? 3 : 4;
        const rows = Math.ceil(words.length / cols);
        const rowH = 7;
        const g = Math.min(W - 12, bh - rows * rowH - 26);
        const n = puz.size;
        const s = svg('svg', { viewBox: `-1 -1 ${n * 10 + 2} ${n * 10 + 2}`, width: mm(g), height: mm(g), class: 'pkp-center' });
        s.append(svg('rect', { x: 0, y: 0, width: n * 10, height: n * 10, fill: '#fff', stroke: INK, 'stroke-width': 0.7, rx: 2.4 }));
        const used = new Set();
        if (answers) {
            for (const w of puz.placed) {
                const c = cells(w);
                c.forEach(([r, k]) => used.add(r * n + k));
                const line = { x1: c[0][1] * 10 + 5, y1: c[0][0] * 10 + 5, x2: c[c.length - 1][1] * 10 + 5, y2: c[c.length - 1][0] * 10 + 5, 'stroke-linecap': 'round' };
                s.append(svg('line', { ...line, stroke: '#6b7379', 'stroke-width': 8.2 }), svg('line', { ...line, stroke: '#ececec', 'stroke-width': 7 }));
            }
        }
        for (let r = 0; r < n; r++) {
            for (let c = 0; c < n; c++) {
                const hit = used.has(r * n + c);
                s.append(svg('text', { x: c * 10 + 5, y: r * 10 + 5, dy: '0.35em', 'text-anchor': 'middle', 'font-size': 6, 'font-family': FONT,
                    'font-weight': answers && hit ? 800 : 600, fill: answers && !hit ? '#A9B1B7' : INK }, puz.grid[r][c]));
            }
        }
        const box = el('div', 'pkp-gridbox');
        box.append(s);
        const bank = el('div', 'pkp-bank');
        bank.append(el('p', 'pkp-h', answers ? `${words.length} words, all marked` : `Find these ${words.length} words`));
        const list = el('ul', 'pkp-words');
        list.style.cssText = `grid-template-columns:repeat(${cols},minmax(0,1fr));grid-template-rows:repeat(${rows},${rowH}mm);`;
        for (const w of words) {
            const item = el('li', answers ? 'is-done' : '');
            item.append(el('i'), el('span', '', w));
            list.append(item);
        }
        bank.append(list);
        body.append(box, bank);
        return p;
    }

    // ---------- 2. maze ----------
    function mazePage(solution) {
        const { maze, path } = made;
        const { p, body, W, bh } = sheet(solution ? 'Solution' : 'Maze', `${D.name} Maze`, !solution);
        const top = say(body, solution ? 'The way through is marked in gray.' : `Start at the ${D.shapeName} at the top. Find the way to the ${D.shapeName} at the bottom without crossing a line.`);
        mazeBody(body, W, bh - top, { maze, path: solution ? path : null, stroke: { easy: 1.1, medium: 0.8, hard: 0.6 }[st.level], shape: D.shape });
        return p;
    }

    // ---------- 3. color by number ----------
    function colorPage() {
        const pic = D.picture;
        const { p, body, W, bh } = sheet('Color by number', `${D.name} Color by Number`);
        const top = say(body, 'Color each square with the color of its number. What do you see?');
        colorBody(body, W, bh - top, pic);
        return p;
    }

    // ---------- 4. crack the code ----------
    const sign = (n, s) => {
        const g = svg('svg', { viewBox: '0 0 10 10', width: mm(s), height: mm(s), 'aria-hidden': 'true' });
        for (const [d, filled] of SIGNS[n]) g.append(svg('path', { d, fill: filled ? INK : 'none', stroke: INK, 'stroke-width': 0.9, 'stroke-linejoin': 'round', 'stroke-linecap': 'round' }));
        return g;
    };
    function codePage() {
        const { key, coded } = made;
        const { p, body, W } = sheet('Crack the code', `${D.name} Secret Message`);
        say(body, 'Each sign stands for a letter. Find each sign in the key, write its letter on the line, and read the message.');
        const table = el('div', 'pkp-codekey');
        [...A].forEach((ch, i) => {
            const c = el('div');
            c.append(sign(key[i], 6.5), el('b', '', ch));
            table.append(c);
        });
        body.append(table);
        const longest = Math.max(...coded.map((w) => w.length));
        const cw = Math.min(15, (W - 4) / longest);
        const lines = el('div', 'pkp-code');
        lines.style.setProperty('--cw', mm(r2(cw)));
        for (const word of coded) {
            const w = el('div', 'pkp-codeword');
            for (const t of word) {
                const c = el('span');
                if (typeof t === 'number') c.append(sign(t, r2(cw * 0.62)), el('i'));
                else c.append(el('em', '', t));
                w.append(c);
            }
            lines.append(w);
        }
        body.append(lines);
        return p;
    }

    // ---------- 5. word scramble ----------
    function scramblePage() {
        const { mixed } = made;
        const { p, body, bh } = sheet('Word scramble', `${D.name} Word Scramble`);
        const top = say(body, 'The letters of each word are mixed up. Write the word on the line.');
        scrambleBody(body, bh - top, mixed, st.level === 'easy');
        return p;
    }

    // ---------- 6. how many words ----------
    function makeWordsPage() {
        const { p, body, W, bh } = sheet('How many words?', `${D.name} Word Maker`);
        const top = say(body, 'How many words can you make from the letters below? Use a letter only as many times as you see it.');
        const tiles = el('div', 'pkp-tiles');
        const words = D.make.split(' ');
        for (const word of words) {
            const w = el('div');
            for (const ch of word) w.append(el('b', '', ch));
            tiles.append(w);
        }
        body.append(tiles);
        // one row of letter tiles, as big as the row allows
        const total = D.make.replace(/ /g, '').length + (words.length - 1) * 0.6;
        const tile = Math.min(16, (W - 6) / total / 1.12);
        tiles.style.setProperty('--t', mm(r2(tile)));
        const n = Math.floor((bh - top - tile - 26) / 11.5);
        const lines = el('div', 'pkp-lines');
        for (let i = 0; i < n * 2; i++) lines.append(el('i'));
        body.append(lines, el('p', 'pkp-small', '10 words: good start.   20 words: great work.   30 words: word wizard!'));
        return p;
    }

    // ---------- 7. letters to color ----------
    function textWidth(text) {
        // the width of a line in ems, measured in the site's own font once it has loaded
        measure ??= document.createElement('canvas').getContext('2d');
        if (!measure) return text.length * 0.66;
        measure.font = `800 100px ${FONT}`;
        return measure.measureText(text).width / 100;
    }
    function lettersPage() {
        const { p, body, W, bh: room } = sheet('Color the letters', `${D.name} Coloring Page`);
        const bh = room - 4;   // a little air under the name line
        const s = svg('svg', { viewBox: `0 0 ${W} ${bh}`, width: mm(W), height: mm(bh), class: 'pkp-center pkp-letters' });
        const size = 12;
        const nx = Math.floor((W + 5) / 17);
        const ny = Math.floor((bh + 5) / 17);
        const gx = (W - size) / (nx - 1);
        const gy = (bh - size) / (ny - 1);
        for (let i = 0; i < nx; i++) s.append(shapeAt(i * gx, 0, size), shapeAt(i * gx, bh - size, size));
        for (let j = 1; j < ny - 1; j++) s.append(shapeAt(0, j * gy, size), shapeAt(W - size, j * gy, size));
        const inW = W - 2 * size - 14;
        const inH = bh - 2 * size - 14;
        const big = 44;   // the three big shapes under the words
        const lines = D.greeting;
        const sizes = lines.map((t) => Math.min(inW / textWidth(t), (inH - big - 10) / lines.length / 0.98, 52));
        const fs = Math.min(...sizes) > 30 ? Math.min(...sizes) : null;   // one size when every line can be large; else each line as big as it fits
        const heights = sizes.map((v) => (fs ?? v) * 0.98);
        let y = size + 7 + (inH - big - 10 - heights.reduce((a, b) => a + b, 0)) / 2;
        lines.forEach((t, i) => {
            const f = fs ?? sizes[i];
            y += heights[i];
            s.append(svg('text', { x: W / 2, y: r2(y - f * 0.2), 'text-anchor': 'middle', 'font-size': r2(f), 'font-weight': 800, 'font-family': FONT, fill: '#fff', stroke: INK,
                'stroke-width': 1.5, 'stroke-linejoin': 'round', 'paint-order': 'stroke' }, t));   // the stroke lies under the white fill (half of it shows), so the font's overlapping outlines never show inside a letter
        });
        const by = bh - size - 7 - big;
        const gap = (inW - 3 * big) / 4;
        for (let i = 0; i < 3; i++) s.append(shapeAt(size + 7 + gap + i * (big + gap), by, big, 0.7));
        body.append(s);
        return p;
    }

    // ---------- the answers to the scramble and the code ----------
    function answersPage(parts) {
        const { mixed, message } = made;
        const { p, body } = sheet('Answers', `${D.name} Answers`, false);
        if (parts.includes('scramble')) {
            body.append(el('p', 'pkp-h', 'Word scramble'));
            scrambleAnswers(body, mixed);
        }
        if (parts.includes('code')) body.append(el('p', 'pkp-h', 'Secret message'), el('p', 'pkp-message', message));
        return p;
    }

    /** the pages in the order they print: [what it is, a function that draws it] */
    function pages() {
        const on = (k) => st.sheets.includes(k) && has(k);
        const out = [];
        if (on('wordsearch')) out.push(['Word search', () => wordSearch(false)]);
        if (on('maze')) out.push(['Maze', () => mazePage(false)]);
        if (on('color')) out.push(['Color by number', colorPage]);
        if (on('code')) out.push(['Crack the code', codePage]);
        if (on('scramble')) out.push(['Word scramble', scramblePage]);
        if (on('makewords')) out.push(['How many words?', makeWordsPage]);
        if (on('letters')) out.push(['Letters to color', lettersPage]);
        if (st.answers) {
            if (on('wordsearch')) out.push(['Word search answer key', () => wordSearch(true)]);
            if (on('maze')) out.push(['Maze solution', () => mazePage(true)]);
            const parts = ['scramble', 'code'].filter(on);
            if (parts.length) out.push(['Answers', () => answersPage(parts)]);
        }
        return out;
    }

    const printDoc = () => {
        made ??= make();
        const doc = el('div', 'pkp');
        for (const [, build] of pages()) doc.append(build());
        return doc;
    };

    function draw() {
        made ??= make();
        const list = pages();
        const [W, H] = PAPER[st.paper];
        stack.style.aspectRatio = `${W} / ${H}`;
        stack.style.setProperty('--pk-ar', (W / H).toFixed(4));
        st.view = Math.min(Math.max(st.view, 0), Math.max(list.length - 1, 0));
        const paper = st.paper === 'a4' ? 'A4' : 'US Letter';
        const n = list.length;
        $$('[data-pk-step]').forEach((b) => { b.disabled = n < 2; });
        if (!n) {
            front.replaceChildren();
            scaler = null;
            $('[data-pk-info]').textContent = 'No sheets chosen';
            $('[data-pk-info-sub]').textContent = 'Tick at least one sheet under “Sheets to print”.';
            $('[data-pk-where]').textContent = '';
            msg.textContent = 'Tick at least one sheet to print.';
        } else {
            const [label, build] = list[st.view];
            const pg = build();
            pg.setAttribute('role', 'img');
            pg.setAttribute('aria-label', `Preview of page ${st.view + 1}: ${label}`);
            scaler = fitInto(front, pg);
            $('[data-pk-info]').textContent = `${n} page${n > 1 ? 's' : ''}, ${paper}`;
            $('[data-pk-info-sub]').textContent = `${list.map(([l]) => l).join(', ')}. Black and white, one sheet to a page.`;
            $('[data-pk-where]').textContent = `Page ${st.view + 1} of ${n}: ${label}`;
            msg.textContent = '';
        }
        $('[data-pk-level-note]').textContent = LEVELS[st.level].note;
        $('[data-pk-print-label]').textContent = n ? `Print ${n} page${n > 1 ? 's' : ''}` : 'Print';
        $('[data-pk-mini-b]').textContent = n ? `${n} page${n > 1 ? 's' : ''}` : 'No sheets';
        $('[data-pk-mini-sub]').textContent = paper;
        if (!solo) save();
    }
    const remake = () => { made = null; draw(); };

    h.printOnly(printDoc, () => st.paper);
    $('[data-pk-print]').addEventListener('click', async () => {
        if (!pages().length) { msg.textContent = 'Tick at least one sheet to print.'; $('[data-pk-sheet]').focus(); return; }
        await h.fontsReady();   // the sheets print in the site's own fonts
        window.print();
    });
    $$('[data-pk-new]').forEach((b) => b.addEventListener('click', () => {
        st.seed = newSeed();
        remake();
        msg.textContent = 'New puzzles made: a new word search, maze, scramble and code.';
    }));
    $$('[data-pk-step]').forEach((b) => b.addEventListener('click', () => {
        const n = pages().length;
        if (n) { st.view = (st.view + Number(b.dataset.pkStep) + n) % n; draw(); }
    }));
    for (const [name, key] of [['pk-level', 'level'], ['pk-paper', 'paper']]) {
        $$(`input[name="${name}"]`).forEach((r) => {
            r.checked = r.value === st[key];
            r.addEventListener('change', () => { if (r.checked) { st[key] = r.value; if (key === 'level') remake(); else draw(); } });
        });
    }
    $$('[data-pk-sheet]').forEach((c) => {
        const k = c.dataset.pkSheet;
        if (!c.disabled) c.checked = st.sheets.includes(k);
        c.addEventListener('change', () => {
            solo = false;
            st.sheets = SHEETS.filter((s) => $$('[data-pk-sheet]').some((x) => x.dataset.pkSheet === s && x.checked));
            // show the sheet just ticked
            if (c.checked) { const at = pages().findIndex(([l]) => l === c.dataset.pkLabel); if (at >= 0) st.view = at; }
            draw();
        });
    });
    // D527: "Print this sheet" beside a sheet's picture: that one (and its answers), and back up to the print button
    $$('[data-pk-only]').forEach((b) => b.addEventListener('click', () => {
        solo = true;
        st.sheets = [b.dataset.pkOnly];
        st.view = 0;
        $$('[data-pk-sheet]').forEach((c) => { c.checked = c.dataset.pkSheet === b.dataset.pkOnly; });
        draw();
        msg.textContent = 'This sheet is ready to print. Tick more sheets to add them.';
        stack.scrollIntoView({ block: 'center' });
        $('[data-pk-print]').focus({ preventScroll: true });
    }));
    const answers = $('[data-pk-answers]');
    answers.checked = st.answers;
    answers.addEventListener('change', () => { st.answers = answers.checked; draw(); });
    const rescale = () => scaler?.();
    if (typeof ResizeObserver === 'function') new ResizeObserver(rescale).observe(stack);
    else addEventListener('resize', rescale);

    draw();
    // the big letters are sized by measuring the site's bold font: ask for it now, and draw again once it is here
    Promise.all([h.fontsReady(), document.fonts?.load?.(`800 40px ${FONT}`, 'Happy') ?? null]).catch(() => {}).then(draw);
}
