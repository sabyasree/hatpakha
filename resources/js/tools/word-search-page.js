// D393 Word search maker: the page (resources/views/printables/word-search-maker.blade.php). The rules are in ./word-search.js.
// The printed pages are built here with inline styles in millimetres and an SVG grid, so they print crisp on any printer.
// Settings are kept in this browser only (h.store). User text only ever goes in through .textContent / .value.
import { makePuzzle, parseWords, cells, newSeed, clampSize } from './word-search.js';

const KEY = 'hp.wordsearch';
const WORDS = 'hp.wordsearch.words';
// the printable area inside the 11 mm margins that h.printOnly sets, less a little so a page never spills onto a blank one
const PAPER = { letter: [192, 254], a4: [186, 272] };
const FONT = 'Arial, Helvetica, sans-serif';
const SVG = 'http://www.w3.org/2000/svg';
const NOTES = {
    easy: 'Words run left to right and top to bottom.',
    medium: 'Words run across, down, and diagonally down to the right.',
    hard: 'Words run in all eight directions, backwards too.',
};

const el = (tag, style = '', text = null) => {
    const e = document.createElement(tag);
    if (style) e.style.cssText = style;
    if (text !== null) e.textContent = text;
    return e;
};
const svg = (tag, attrs = {}) => {
    const e = document.createElementNS(SVG, tag);
    for (const [k, v] of Object.entries(attrs)) e.setAttribute(k, String(v));
    return e;
};

export function init(root, h) {
    const $ = (s) => root.querySelector(s);
    const saved = h.store.get(KEY, {});
    const st = {
        title: typeof saved.title === 'string' ? saved.title.slice(0, 50) : '',
        level: ['easy', 'medium', 'hard'].includes(saved.level) ? saved.level : 'medium',
        size: clampSize(saved.size ?? 15),
        paper: saved.paper === 'a4' ? 'a4' : 'letter',
        key: saved.key !== false,
        name: saved.name !== false,
        seed: Number.isInteger(saved.seed) && saved.seed > 0 ? saved.seed : newSeed(),
    };
    const input = $('[data-ws-in]');
    const msg = $('[data-ws-msg]');
    const info = $('[data-ws-info]');
    const count = $('[data-ws-count]');
    const box = $('[data-ws-box]');
    const scaleBox = $('[data-ws-scale]');
    const preview = $('[data-ws-preview]');
    const show = $('[data-ws-show]');
    let puz = null;
    let timer = null;

    const save = () => { h.store.set(KEY, st); h.store.set(WORDS, input.value.length < 4000 ? input.value : ''); };
    const press = (attr, value) => root.querySelectorAll(`[${attr}]`).forEach((b) => b.setAttribute('aria-pressed', String(b.getAttribute(attr) === String(value))));

    /** the grid as SVG, `g` mm wide; with `answers`, the hidden words are marked and the filler letters greyed */
    function grid(g, answers) {
        const n = puz.size;
        const s = svg('svg', { viewBox: `0 0 ${n * 10} ${n * 10}`, width: `${g}mm`, height: `${g}mm`, role: 'img', 'aria-label': answers ? 'Answer key' : 'Word search grid' });
        s.style.display = 'block';
        s.style.margin = '0 auto';
        s.append(svg('rect', { x: 0.3, y: 0.3, width: n * 10 - 0.6, height: n * 10 - 0.6, fill: 'none', stroke: '#000', 'stroke-width': 0.6, rx: 2 }));
        const used = new Set();
        if (answers) {
            for (const p of puz.placed) {
                const c = cells(p);
                c.forEach(([r, k]) => used.add(r * n + k));
                const [r1, c1] = c[0];
                const [r2, c2] = c[c.length - 1];
                const line = { x1: c1 * 10 + 5, y1: r1 * 10 + 5, x2: c2 * 10 + 5, y2: r2 * 10 + 5, 'stroke-linecap': 'round' };
                // a rounded band around the word: a dark edge, then a light middle
                s.append(svg('line', { ...line, stroke: '#000', 'stroke-width': 8.4, 'stroke-opacity': 0.55 }));
                s.append(svg('line', { ...line, stroke: '#e4e4e4', 'stroke-width': 7.2 }));
            }
        }
        for (let r = 0; r < n; r++) {
            for (let c = 0; c < n; c++) {
                const t = svg('text', { x: c * 10 + 5, y: r * 10 + 5, dy: '0.36em', 'text-anchor': 'middle', 'font-size': 6.2, 'font-family': FONT, 'font-weight': answers && used.has(r * n + c) ? 800 : 600, fill: answers && !used.has(r * n + c) ? '#9a9a9a' : '#000' });
                t.textContent = puz.grid[r][c];
                s.append(t);
            }
        }
        return s;
    }

    function page(answers, last) {
        const [W, H] = PAPER[st.paper];
        const p = el('div', `width:${W}mm;height:${H}mm;position:relative;box-sizing:border-box;overflow:hidden;background:#fff;color:#000;font-family:${FONT};`
            + (last ? '' : 'break-after:page;page-break-after:always;'));
        const title = (st.title || 'Word Search') + (answers ? ': answer key' : '');
        p.append(el('div', 'font-size:8mm;font-weight:800;text-align:center;line-height:11mm;height:11mm;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;', title));
        let top = 11;
        if (st.name && !answers) {
            const line = el('div', 'display:flex;gap:6mm;font-size:3.6mm;height:9mm;align-items:flex-end;padding-bottom:2mm;box-sizing:border-box;');
            line.append(el('span', 'flex:2;border-bottom:0.3mm solid #000;', 'Name'), el('span', 'flex:1;border-bottom:0.3mm solid #000;', 'Date'));
            p.append(line);
            top += 9;
        }
        // the word bank: A to Z, in columns, under the grid
        const words = puz.placed.map((w) => w.show);
        const longest = Math.max(...words.map((w) => w.length), 4);
        const cols = longest > 16 ? 2 : longest > 11 ? 3 : 4;
        const rows = Math.ceil(words.length / cols);
        const rowH = 6;
        const bankH = rows * rowH + 9;
        const g = Math.min(W, H - top - bankH - 9);
        p.append(el('div', 'height:3mm;'), grid(g, answers));
        const bank = el('div', `margin-top:5mm;display:grid;grid-template-columns:repeat(${cols},1fr);grid-auto-flow:column;grid-template-rows:repeat(${rows},${rowH}mm);column-gap:4mm;font-size:4.2mm;font-weight:700;letter-spacing:0.2mm;`);
        for (const w of words) {
            const item = el('div', 'display:flex;align-items:center;gap:2mm;white-space:nowrap;overflow:hidden;');
            item.append(el('span', `display:inline-block;width:3mm;height:3mm;border:0.3mm solid #000;flex:none;${answers ? 'background:#000;-webkit-print-color-adjust:exact;print-color-adjust:exact;' : ''}`), el('span', '', w));
            bank.append(item);
        }
        p.append(bank);
        p.append(el('div', 'position:absolute;left:0;right:0;bottom:0;text-align:center;font-size:2.6mm;color:#555;', 'Free word search maker at hatpakha.com'));
        return p;
    }

    const printDoc = () => {
        const doc = el('div', 'background:#fff;');
        if (!puz?.placed.length) return doc;
        doc.append(page(false, !st.key));
        if (st.key) doc.append(page(true, true));
        return doc;
    };

    const fit = () => {
        const p = preview.firstElementChild;
        if (!p) { scaleBox.style.transform = ''; scaleBox.style.height = '0px'; return; }
        const s = Math.min(1, (box.clientWidth - 16) / p.offsetWidth);
        scaleBox.style.transform = `scale(${s})`;
        scaleBox.style.width = p.offsetWidth * s + 'px';
        scaleBox.style.height = p.offsetHeight * s + 'px';
    };

    function draw() {
        clearTimeout(timer);
        const parsed = parseWords(input.value, st.size);
        puz = makePuzzle({ words: parsed.words, size: st.size, level: st.level, seed: st.seed });
        $('[data-ws-level-note]').textContent = NOTES[st.level];
        count.textContent = parsed.words.length ? `${parsed.words.length} word${parsed.words.length > 1 ? 's' : ''}, ${puz.placed.length} hidden in the grid.` : '';
        // nothing is left out without saying so
        const notes = [];
        if (puz.missing.length) notes.push(`Did not fit: ${puz.missing.map((w) => w.show).join(', ')}. Make the grid bigger, use fewer words, or press New puzzle to try again.`);
        if (parsed.rejected.length) notes.push(`Not used: ${parsed.rejected.map((r) => `${r.show} (${r.reason})`).join(', ')}.`);
        msg.textContent = notes.join(' ');
        preview.replaceChildren();
        if (!puz.placed.length) {
            info.textContent = 'Preview';
            if (!notes.length) msg.textContent = 'Type some words, or pick a ready-made list.';
        } else {
            info.textContent = show.checked ? 'Preview: the answer key' : 'Preview: the puzzle';
            preview.append(page(show.checked, true));
        }
        fit();
        save();
    }
    const redraw = () => { clearTimeout(timer); timer = setTimeout(draw, 250); };

    h.printOnly(printDoc, () => st.paper);
    $('[data-ws-print]').addEventListener('click', () => {
        draw();
        if (!puz.placed.length) { input.focus(); return; }
        window.print();
    });
    $('[data-ws-new]').addEventListener('click', () => { st.seed = newSeed(); draw(); });
    root.querySelectorAll('[data-ws-level]').forEach((b) => b.addEventListener('click', () => { st.level = b.dataset.wsLevel; press('data-ws-level', st.level); draw(); }));
    root.querySelectorAll('[data-ws-paper]').forEach((b) => b.addEventListener('click', () => { st.paper = b.dataset.wsPaper; press('data-ws-paper', st.paper); draw(); }));
    const sizeIn = $('[data-ws-size]');
    sizeIn.addEventListener('change', () => { st.size = clampSize(sizeIn.value); draw(); });
    const titleIn = $('[data-ws-title]');
    titleIn.addEventListener('input', () => { st.title = titleIn.value.trim().slice(0, 50); redraw(); });
    root.querySelectorAll('[data-ws-list]').forEach((b) => b.addEventListener('click', () => {
        input.value = b.dataset.words.split('|').join('\n');
        if (!st.title || [...root.querySelectorAll('[data-ws-list]')].some((x) => st.title === x.dataset.title)) {
            st.title = b.dataset.title;
            titleIn.value = st.title;
        }
        if (st.size < 15) { st.size = 15; sizeIn.value = '15'; }   // every ready-made list fits a 15 x 15 grid
        draw();
    }));
    input.addEventListener('input', redraw);
    $('[data-ws-key]').addEventListener('change', (e) => { st.key = e.target.checked; save(); });
    $('[data-ws-name]').addEventListener('change', (e) => { st.name = e.target.checked; draw(); });
    show.addEventListener('change', draw);
    addEventListener('resize', fit);

    input.value = h.store.get(WORDS, '') || $('[data-ws-list]').dataset.words.split('|').join('\n');
    if (!h.store.get(WORDS, '') && !st.title) st.title = $('[data-ws-list]').dataset.title;
    titleIn.value = st.title;
    sizeIn.value = String(st.size);
    $('[data-ws-key]').checked = st.key;
    $('[data-ws-name]').checked = st.name;
    press('data-ws-level', st.level);
    press('data-ws-paper', st.paper);
    draw();
}
