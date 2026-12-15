// D393/D433 Word search maker: the page (resources/views/printables/word-search-maker.blade.php). The rules are in
// ./word-search.js. The printed pages are built here in millimetres with an SVG grid in the site's fonts (look:
// resources/css/tools/word-search.css), so they print crisp on any printer; the preview on the mat is the same page,
// scaled. Settings are kept in this browser only (h.store). User text only ever goes in through .textContent / .value.
import '../../css/tools/word-search.css';
import { makePuzzle, parseWords, cells, newSeed, clampSize, MAX_SIZE } from './word-search.js';

const KEY = 'hp.wordsearch';
const WORDS = 'hp.wordsearch.words';
// the printable area inside the 11 mm margins that h.printOnly sets, less a little so a page never spills onto a blank one
const PAPER = { letter: [192, 254], a4: [186, 272] };
const PX = 96 / 25.4;
const FONT = "'Anek Bangla', system-ui, sans-serif";
const SVG = 'http://www.w3.org/2000/svg';
const NOTES = {
    easy: 'Words run left to right and top to bottom.',
    medium: 'Words run across, down, and diagonally down to the right.',
    hard: 'Words run in all eight directions, backwards too.',
};

const el = (tag, cls = '', text = null) => {
    const e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text !== null) e.textContent = text;
    return e;
};
const svg = (tag, attrs = {}) => {
    const e = document.createElementNS(SVG, tag);
    for (const [k, v] of Object.entries(attrs)) e.setAttribute(k, String(v));
    return e;
};

// the hatpakha fan (the logo's hand-fan, as in resources/views/components/fan.blade.php): a fixed drawing, no user text
const FAN = (() => {
    let d = '';
    for (let k = 0; k < 16; k++) {
        const p = (a) => `${(100 + 98 * Math.cos(a)).toFixed(2)} ${(100 + 98 * Math.sin(a)).toFixed(2)}`;
        d += `<path d="M100 100 L${p(Math.PI + Math.PI * k / 16)} A98 98 0 0 1 ${p(Math.PI + Math.PI * (k + 1) / 16)} Z" fill="${k % 2 ? '#F08D90' : '#CB1B32'}"/>`;
    }
    return `<svg class="wsp-fan" viewBox="0 0 200 100" aria-hidden="true">${d}<path d="M62 100 A38 38 0 0 1 138 100 Z" fill="#EFC08D"/></svg>`;
})();

export function init(root, h) {
    const $ = (s) => root.querySelector(s);
    const $$ = (s) => [...root.querySelectorAll(s)];
    const saved = h.store.get(KEY, {});
    const st = {
        title: typeof saved.title === 'string' ? saved.title.slice(0, 50) : '',
        level: ['easy', 'medium', 'hard'].includes(saved.level) ? saved.level : 'medium',
        size: clampSize(saved.size ?? 15),
        paper: saved.paper === 'a4' ? 'a4' : 'letter',
        key: saved.key !== false,
        name: saved.name !== false,
        ink: saved.ink === true,
        seed: Number.isInteger(saved.seed) && saved.seed > 0 ? saved.seed : newSeed(),
    };
    const input = $('[data-ws-in]');
    const msg = $('[data-ws-msg]');
    const count = $('[data-ws-count]');
    const warn = $('[data-ws-warn]');
    const stack = $('[data-ws-box]');
    const front = $('[data-ws-preview]');
    const behind = $('[data-ws-behind]');
    const show = $('[data-ws-show]');
    const lists = $('[data-ws-lists]');
    const titleIn = $('[data-ws-title]');
    const sizeIn = $('[data-ws-size]');
    let puz = null;
    let timer = null;
    let scalers = [];

    const save = () => { h.store.set(KEY, st); h.store.set(WORDS, input.value.length < 4000 ? input.value : ''); };

    /** the grid as SVG, `g` mm wide; with `answers`, the hidden words are marked and the filler letters greyed */
    function grid(g, answers) {
        const n = puz.size;
        const s = svg('svg', { viewBox: `-1 -1 ${n * 10 + 2} ${n * 10 + 2}`, width: `${g}mm`, height: `${g}mm`, class: 'wsp-grid' });
        s.append(svg('rect', { x: 0, y: 0, width: n * 10, height: n * 10, fill: '#fff', stroke: '#13212C', 'stroke-width': 0.7, rx: 2.4 }));
        const used = new Set();
        if (answers) {
            for (const p of puz.placed) {
                const c = cells(p);
                c.forEach(([r, k]) => used.add(r * n + k));
                const [r1, c1] = c[0];
                const [r2, c2] = c[c.length - 1];
                const line = { x1: c1 * 10 + 5, y1: r1 * 10 + 5, x2: c2 * 10 + 5, y2: r2 * 10 + 5, 'stroke-linecap': 'round' };
                // a rounded band around the word: an edge, then a light middle
                s.append(svg('line', { ...line, stroke: st.ink ? '#555555' : '#1A86C2', 'stroke-width': 8.2, 'stroke-opacity': st.ink ? 0.6 : 0.9 }));
                s.append(svg('line', { ...line, stroke: st.ink ? '#ececec' : '#DDF1FA', 'stroke-width': 7 }));
            }
        }
        for (let r = 0; r < n; r++) {
            for (let c = 0; c < n; c++) {
                const hit = used.has(r * n + c);
                const t = svg('text', { x: c * 10 + 5, y: r * 10 + 5, dy: '0.35em', 'text-anchor': 'middle', 'font-size': 6, 'font-family': FONT,
                    'font-weight': answers && hit ? 800 : 600, fill: answers && !hit ? '#A9B1B7' : '#13212C' });
                t.textContent = puz.grid[r][c];
                s.append(t);
            }
        }
        return s;
    }

    function page(answers) {
        const [W, H] = PAPER[st.paper];
        const p = el('div', 'wsp-page' + (st.ink ? ' is-ink' : ''));
        p.style.width = `${W}mm`;
        p.style.height = `${H}mm`;
        const head = el('header', 'wsp-head');
        const left = el('div', 'wsp-head-l');
        left.append(el('span', 'wsp-kick', answers ? 'Answer key' : 'Word search'), el('div', 'wsp-title', st.title || 'Word Search'));
        head.append(left);
        if (!st.ink) head.insertAdjacentHTML('beforeend', FAN);   // a fixed drawing, no user text
        p.append(head);
        let top = 20;
        if (st.name && !answers) {
            const line = el('div', 'wsp-name');
            line.append(el('span', '', 'Name'), el('span', '', 'Date'));
            p.append(line);
            top += 10;
        }
        // the word bank: A to Z, in columns, under the grid
        const words = puz.placed.map((w) => w.show);
        const longest = Math.max(...words.map((w) => w.length), 4);
        const cols = longest > 16 ? 2 : longest > 11 ? 3 : 4;
        const rows = Math.ceil(words.length / cols);
        const rowH = 6.4;
        const bankH = rows * rowH + 14;
        const g = Math.min(W, H - top - bankH - 10);
        const gw = el('div', 'wsp-gridbox');
        gw.append(grid(g, answers));
        p.append(gw);
        const bank = el('div', 'wsp-bank');
        bank.append(el('p', 'wsp-bank-h', answers ? `${words.length} words, all marked` : `Find these ${words.length} words`));
        const list = el('ul', 'wsp-words');
        list.style.cssText = `grid-template-columns:repeat(${cols},minmax(0,1fr));grid-template-rows:repeat(${rows},${rowH}mm);`;
        for (const w of words) {
            const item = el('li', answers ? 'is-done' : '');
            item.append(el('i'), el('span', '', w));
            list.append(item);
        }
        bank.append(list);
        p.append(bank, el('footer', 'wsp-credit', 'hatpakha.com'));
        return p;
    }

    const printDoc = () => {
        const doc = el('div', 'wsp');
        if (!puz?.placed.length) return doc;
        doc.append(page(false));
        if (st.key) doc.append(page(true));
        return doc;
    };

    /** put a page into a box, scaled to the box's width */
    function fitInto(box, pg) {
        const wrap = el('div', 'ws-fit');
        wrap.append(pg);
        box.replaceChildren(wrap);
        const scale = () => {
            const k = (box.clientWidth || 1) / (parseFloat(pg.style.width) * PX);
            pg.style.transform = `scale(${k})`;
            wrap.style.height = `${parseFloat(pg.style.height) * PX * k}px`;
        };
        scale();
        return scale;
    }
    const rescale = () => scalers.forEach((f) => f());

    function draw() {
        clearTimeout(timer);
        const parsed = parseWords(input.value, st.size);
        puz = makePuzzle({ words: parsed.words, size: st.size, level: st.level, seed: st.seed });
        $('[data-ws-level-note]').textContent = NOTES[st.level];
        const typed = parsed.words.length + parsed.rejected.length;
        count.textContent = typed ? `${typed} word${typed > 1 ? 's' : ''} typed, ${puz.placed.length} hidden in the grid.` : '';
        // nothing is left out without saying so: next to the words (seen on a phone too) and in the print bar
        const notes = [];
        const letters = (r) => r.show.normalize('NFD').replace(/[^A-Za-z]/g, '').length;
        const long = parsed.rejected.filter((r) => r.reason.startsWith('longer'));
        const other = parsed.rejected.filter((r) => !r.reason.startsWith('longer'));
        for (const r of long) {
            const n = letters(r);
            notes.push(n <= MAX_SIZE
                ? `Not in the puzzle: ${r.show} has ${n} letters, too long for a ${st.size} × ${st.size} grid. Choose a grid size of ${n} × ${n} or more under “The puzzle”, or shorten the word.`
                : `Not in the puzzle: ${r.show} has ${n} letters, longer than the biggest grid (${MAX_SIZE} × ${MAX_SIZE}). Shorten it or split it into two words.`);
        }
        if (puz.missing.length) notes.push(`Did not fit: ${puz.missing.map((w) => w.show).join(', ')}. Make the grid bigger, use fewer words, or press New puzzle to try again.`);
        if (other.length) notes.push(`Not used: ${other.map((r) => `${r.show} (${r.reason})`).join(', ')}.`);
        msg.textContent = notes.join(' ');
        warn.replaceChildren(...notes.map((t) => el('span', '', t)));
        warn.hidden = !notes.length;

        const [W, H] = PAPER[st.paper];
        stack.style.aspectRatio = `${W} / ${H}`;
        stack.style.setProperty('--ws-ar', (W / H).toFixed(4));
        const n = puz.placed.length;
        const pages = st.key ? 2 : 1;
        scalers = [];
        if (!n) {
            front.replaceChildren();
            behind.hidden = true;
            if (!notes.length) msg.textContent = 'Type some words, or pick a ready-made list and press Use this list.';
            $('[data-ws-info]').textContent = 'No words yet';
            $('[data-ws-info-sub]').textContent = 'Type your words, one per line, or start from a list.';
        } else {
            const pg = page(show.checked);
            pg.setAttribute('role', 'img');
            pg.setAttribute('aria-label', show.checked ? 'Preview: the answer key' : `Preview: a ${puz.size} by ${puz.size} word search with ${n} words`);
            scalers.push(fitInto(front, pg));
            behind.hidden = !st.key;
            if (st.key) scalers.push(fitInto(behind, page(!show.checked)));
            $('[data-ws-info]').textContent = `${puz.size} × ${puz.size} puzzle, ${n} word${n > 1 ? 's' : ''}`;
            $('[data-ws-info-sub]').textContent = `${st.paper === 'a4' ? 'A4' : 'US Letter'}: the puzzle and its word bank on page 1${st.key ? ', the answer key on page 2' : ''}. ${NOTES[st.level]}`;
        }
        const mini = $('[data-ws-mini]');
        mini.className = 'tl-sheet ws-mini' + (st.paper === 'a4' ? ' is-a4' : '');
        mini.replaceChildren(...['i', 'b', 'b'].map((t) => el(t)));
        $('[data-ws-print-label]').textContent = st.key ? 'Print puzzle and answer key' : 'Print puzzle';
        $('[data-ws-mini-b]').textContent = n ? `${n} words` : 'No words yet';
        $('[data-ws-mini-sub]').textContent = `${pages} page${pages > 1 ? 's' : ''}, ${st.paper === 'a4' ? 'A4' : 'Letter'}`;
        save();
    }
    const redraw = () => { clearTimeout(timer); timer = setTimeout(draw, 250); };

    h.printOnly(printDoc, () => st.paper);
    $('[data-ws-print]').addEventListener('click', async () => {
        draw();
        if (!puz.placed.length) { input.focus(); return; }
        await h.fontsReady();   // the puzzle prints in the site's own fonts
        window.print();
    });
    $$('[data-ws-new]').forEach((b) => b.addEventListener('click', () => { st.seed = newSeed(); draw(); }));
    for (const [name, key] of [['ws-level', 'level'], ['ws-paper', 'paper']]) {
        $$(`input[name="${name}"]`).forEach((r) => {
            r.checked = r.value === st[key];
            r.addEventListener('change', () => { if (r.checked) { st[key] = r.value; draw(); } });
        });
    }
    sizeIn.addEventListener('change', () => { st.size = clampSize(sizeIn.value); draw(); });
    titleIn.addEventListener('input', () => { st.title = titleIn.value.trim().slice(0, 50); redraw(); });
    const listTitles = () => [...lists.options].map((o) => o.dataset.title);
    const useList = () => {
        const o = lists.selectedOptions[0];
        input.value = o.dataset.words.split('|').join('\n');
        if (!st.title || listTitles().includes(st.title)) {
            st.title = o.dataset.title;
            titleIn.value = st.title;
        }
        if (st.size < 15) { st.size = 15; sizeIn.value = '15'; }   // every ready-made list fits a 15 x 15 grid
        draw();
    };
    $('[data-ws-use]').addEventListener('click', useList);
    input.addEventListener('input', redraw);
    for (const [attr, key] of [['data-ws-key', 'key'], ['data-ws-name', 'name'], ['data-ws-ink', 'ink']]) {
        const c = $(`[${attr}]`);
        c.checked = st[key];
        c.addEventListener('change', () => { st[key] = c.checked; draw(); });
    }
    show.addEventListener('change', draw);
    if (typeof ResizeObserver === 'function') new ResizeObserver(rescale).observe(stack);
    else addEventListener('resize', rescale);

    // a first visit starts from the list the page chose for the season (shown in the list box), never from invented words
    const had = h.store.get(WORDS, '');
    input.value = had || lists.selectedOptions[0].dataset.words.split('|').join('\n');
    if (!had && !st.title) st.title = lists.selectedOptions[0].dataset.title;
    titleIn.value = st.title;
    sizeIn.value = String(st.size);
    draw();
    h.fontsReady().then(rescale);
}
