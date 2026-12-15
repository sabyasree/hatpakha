// D393 Bingo card generator: the page (resources/views/printables/bingo-card-generator.blade.php). The rules are in ./bingo.js.
// The printed sheets are built here with inline styles in millimetres, so they print the same whatever the screen.
// Settings are kept in this browser only (h.store). User text only ever goes in through .textContent / .value.
import { makeCards, parseWords, wordsNeeded, callerList, newSeed, hasFree, MAX_CARDS } from './bingo.js';

// the printable area inside the 11 mm margins that h.printOnly sets, less a little so a sheet never spills onto a blank page
const PAPER = { letter: [192, 254], a4: [186, 272] };
const FONT = 'Arial, Helvetica, sans-serif';

const el = (tag, style = '', text = null) => {
    const e = document.createElement(tag);
    if (style) e.style.cssText = style;
    if (text !== null) e.textContent = text;
    return e;
};

// text is measured with the font it prints in, so a word is never broken in the middle ("Grandm a")
let ctx = null;
const width = (t) => {
    ctx ??= document.createElement('canvas').getContext('2d');
    ctx.font = `700 100px ${FONT}`;
    return ctx.measureText(t).width / 100;   // in em
};

/** a font size (mm) that lets the text fit a square cell of `cell` mm, on as many lines as it needs */
function fitText(text, cell) {
    const words = String(text).split(' ');
    const room = cell * 0.82;
    let fs = Math.min(cell * 0.3, room / Math.max(...words.map(width), 0.5));
    for (let i = 0; i < 30; i++) {
        // wrap word by word, as the browser will
        let lines = 1;
        let line = 0;
        for (const w of words) {
            const add = (line ? width(' ' + w) : width(w)) * fs;
            if (line && line + add > room) { lines++; line = width(w) * fs; } else line += add;
        }
        if (lines * fs * 1.18 <= cell * 0.84) break;
        fs *= 0.93;
    }
    return Math.max(1.6, fs);
}

export function init(root, h) {
    const $ = (s) => root.querySelector(s);
    // D432: a themed page (/bridal-shower-bingo/ …) opens on its own word list and remembers its own settings,
    // so it never takes over the plain generator's (and the other way round)
    const theme = root.dataset.bgTheme || '';
    const start = theme ? root.querySelector(`[data-bg-list="${CSS.escape(root.dataset.bgStart || '')}"]`) : null;
    const KEY = theme ? `hp.bingo.${theme}` : 'hp.bingo';
    const WORDS = `${KEY}.words`;
    const fresh = theme && !h.store.get(KEY, null);
    const saved = fresh ? { mode: 'words', title: start?.dataset.title ?? '', count: +root.dataset.bgCards || 12 } : h.store.get(KEY, {});
    const st = {
        mode: saved.mode === 'words' ? 'words' : 'classic',
        size: [3, 4, 5].includes(saved.size) ? saved.size : 5,
        per: [1, 2, 4].includes(saved.per) ? saved.per : 2,
        paper: saved.paper === 'a4' ? 'a4' : 'letter',
        free: saved.free !== false,
        caller: saved.caller !== false,
        title: typeof saved.title === 'string' ? saved.title.slice(0, 40) : '',
        count: Number.isInteger(saved.count) ? Math.min(MAX_CARDS, Math.max(1, saved.count)) : 12,
        seed: Number.isInteger(saved.seed) && saved.seed > 0 ? saved.seed : newSeed(),
    };
    const input = $('[data-bg-in]');
    const msg = $('[data-bg-msg]');
    const info = $('[data-bg-info]');
    const countMsg = $('[data-bg-count]');
    const box = $('[data-bg-box]');
    const scaleBox = $('[data-bg-scale]');
    const preview = $('[data-bg-preview]');
    let set = null;
    let words = [];
    let printWhat = 'cards';
    let timer = null;

    const save = () => { h.store.set(KEY, st); h.store.set(WORDS, input.value.length < 12000 ? input.value : ''); };
    const press = (attr, value) => root.querySelectorAll(`[${attr}]`).forEach((b) => b.setAttribute('aria-pressed', String(b.getAttribute(attr) === String(value))));

    // ---- the printed sheets ----
    const pageBox = (last) => {
        const [w, hh] = PAPER[st.paper];
        return el('div', `width:${w}mm;height:${hh}mm;position:relative;box-sizing:border-box;overflow:hidden;background:#fff;color:#000;font-family:${FONT};`
            + (last ? '' : 'break-after:page;page-break-after:always;'));
    };
    const credit = (text) => el('div', 'position:absolute;left:0;right:0;bottom:0;text-align:center;font-size:2.6mm;color:#555;', text);

    /** one card, drawn to fit a slot of sw × sh mm */
    function card(cells, n, sw, sh) {
        const size = cells.length;
        const classic = st.mode === 'classic';
        // a clear margin inside each cut-out slot, so the card does not touch the cutting line
        const w = sw - (st.per > 1 ? 16 : 8);
        const hh = sh - (st.per > 1 ? 16 : 8);
        const u = Math.min(w, hh);
        const titleH = st.title ? Math.min(14, u * 0.1) : 0;
        const metaH = Math.max(3.5, u * 0.035);
        const g = Math.min(w, (hh - titleH - metaH) / (1 + (classic ? 0.7 / size : 0)));
        const cell = g / size;
        const wrap = el('div', `width:${g}mm;margin:0 auto;`);
        if (st.title) wrap.append(el('div', `height:${titleH}mm;line-height:${titleH}mm;font-size:${titleH * 0.62}mm;font-weight:700;text-align:center;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;`, st.title));
        const table = el('table', `width:${g}mm;border-collapse:collapse;table-layout:fixed;`);
        if (classic) {
            const tr = el('tr');
            for (const l of 'BINGO') tr.append(el('th', `height:${cell * 0.7}mm;font-size:${cell * 0.5}mm;font-weight:900;text-align:center;padding:0;border:0.5mm solid #000;background:#000;color:#fff;-webkit-print-color-adjust:exact;print-color-adjust:exact;`, l));
            table.append(tr);
        }
        for (const row of cells) {
            const tr = el('tr');
            for (const x of row) {
                const free = x === 'FREE';
                const fs = free ? cell * 0.24 : (typeof x === 'number' ? cell * 0.42 : fitText(x, cell));
                tr.append(el('td', `width:${cell}mm;height:${cell}mm;padding:0 ${cell * 0.05}mm;border:0.45mm solid #000;text-align:center;vertical-align:middle;`
                    + `font-size:${fs}mm;line-height:1.15;font-weight:${free || typeof x === 'number' ? 800 : 600};overflow-wrap:break-word;`
                    + (free ? 'background:#e6e6e6;-webkit-print-color-adjust:exact;print-color-adjust:exact;' : ''), free ? 'FREE' : String(x)));
            }
            table.append(tr);
        }
        wrap.append(table);
        const meta = el('div', `height:${metaH}mm;line-height:${metaH}mm;font-size:${Math.min(3, metaH * 0.75)}mm;color:#444;display:flex;justify-content:space-between;`);
        meta.append(el('span', '', `Card ${n} of ${set.cards.length}`), el('span', '', `Set ${st.seed}`));
        wrap.append(meta);
        return wrap;
    }

    function cardPages(onlyFirst = false) {
        const [W, H] = PAPER[st.paper];
        const cols = st.per === 4 ? 2 : 1;
        const rows = st.per === 1 ? 1 : 2;
        const sw = W / cols;
        const sh = (H - 5) / rows;
        const pages = [];
        const total = Math.ceil(set.cards.length / st.per);
        for (let p = 0; p < (onlyFirst ? 1 : total); p++) {
            const page = pageBox(p === total - 1 && !(st.caller && printWhat === 'cards'));
            const grid = el('div', `display:grid;grid-template-columns:repeat(${cols},${sw}mm);grid-template-rows:repeat(${rows},${sh}mm);`);
            for (let k = 0; k < st.per; k++) {
                const i = p * st.per + k;
                const slot = el('div', `display:flex;align-items:center;justify-content:center;box-sizing:border-box;`
                    + (st.per > 1 ? 'outline:0.2mm dashed #bbb;outline-offset:-0.1mm;' : ''));
                if (i < set.cards.length) slot.append(card(set.cards[i], i + 1, sw, sh));
                grid.append(slot);
            }
            page.append(grid, credit('Free bingo cards from hatpakha.com'));
            pages.push(page);
        }
        return pages;
    }

    function callerPages() {
        const [W, H] = PAPER[st.paper];
        const head = (title) => [
            el('div', 'font-size:7mm;font-weight:800;text-align:center;margin-bottom:1mm;', title),
            el('div', 'font-size:3.2mm;text-align:center;color:#333;margin-bottom:4mm;', 'Cut the squares apart and draw them one at a time, or tick each one as you call it.'),
        ];
        const name = (st.title || 'Bingo') + ': caller\'s sheet';
        const pages = [];
        if (st.mode === 'classic') {
            const page = pageBox(true);
            page.append(...head(name));
            const cw = Math.min(W / 5, 30);
            const ch = Math.min(13.5, (H - 30) / 16);
            const t = el('table', `margin:0 auto;border-collapse:collapse;table-layout:fixed;width:${cw * 5}mm;`);
            const tr = el('tr');
            for (const [l] of callerList('classic')) tr.append(el('th', `height:${ch}mm;font-size:${ch * 0.6}mm;font-weight:900;background:#000;color:#fff;border:0.4mm solid #000;-webkit-print-color-adjust:exact;print-color-adjust:exact;`, l));
            t.append(tr);
            const cols = callerList('classic');
            for (let r = 0; r < 15; r++) {
                const row = el('tr');
                for (const [l, nums] of cols) row.append(el('td', `height:${ch}mm;border:0.3mm dashed #555;text-align:center;font-size:${ch * 0.42}mm;font-weight:700;`, `${l} ${nums[r]}`));
                t.append(row);
            }
            page.append(t, credit('Free bingo cards from hatpakha.com'));
            pages.push(page);
            return pages;
        }
        const list = callerList('words', words)[0][1];
        const cols = 4;
        const cw = (W - 1) / cols;   // a millimetre to spare, so the right-hand cut line is not clipped at the page edge
        const ch = 12;
        const perPage = cols * Math.floor((H - 24) / ch);
        for (let s = 0, p = 0; s < list.length; s += perPage, p++) {
            const page = pageBox(s + perPage >= list.length);
            if (p === 0) page.append(...head(name));
            else page.append(el('div', 'font-size:4mm;font-weight:700;text-align:center;margin-bottom:3mm;', name + ' (continued)'));
            const t = el('table', `border-collapse:collapse;table-layout:fixed;width:${W - 1}mm;margin:0 auto;`);
            const chunk = list.slice(s, s + perPage);
            for (let r = 0; r < chunk.length; r += cols) {
                const row = el('tr');
                for (let c = 0; c < cols; c++) {
                    const x = chunk[r + c];
                    row.append(el('td', `width:${cw}mm;height:${ch}mm;border:0.3mm dashed #555;text-align:center;padding:0 1.5mm;font-size:${x ? Math.min(4.2, fitText(x, cw) * 0.9) : 3}mm;font-weight:700;overflow-wrap:break-word;`, x ?? ''));
                }
                t.append(row);
            }
            page.append(t, credit('Free bingo cards from hatpakha.com'));
            pages.push(page);
        }
        return pages;
    }

    const printDoc = () => {
        const doc = el('div', 'background:#fff;');
        if (!set?.cards.length) return doc;
        if (printWhat === 'caller') doc.append(...callerPages());
        else doc.append(...cardPages(), ...(st.caller ? callerPages() : []));
        return doc;
    };

    // ---- the screen ----
    const fit = () => {
        const page = preview.firstElementChild;
        if (!page) { scaleBox.style.transform = ''; scaleBox.style.height = '0px'; return; }
        const s = Math.min(1, (box.clientWidth - 16) / page.offsetWidth);
        scaleBox.style.transform = `scale(${s})`;
        scaleBox.style.width = page.offsetWidth * s + 'px';
        scaleBox.style.height = page.offsetHeight * s + 'px';
    };

    function draw() {
        clearTimeout(timer);
        const parsed = parseWords(input.value);
        words = parsed.words;
        const free = st.mode === 'classic' ? st.free : hasFree(st.size, st.free);
        $('[data-bg-free-note]').hidden = !(st.mode === 'words' && st.size === 4);
        $('[data-bg-free]').disabled = st.mode === 'words' && st.size === 4;
        if (st.mode === 'words') {
            const { need, more } = wordsNeeded(st.size, st.free, words.length);
            const extra = [];
            if (parsed.repeats) extra.push(`${parsed.repeats} repeated word${parsed.repeats > 1 ? 's' : ''} left out`);
            if (parsed.cut) extra.push(`${parsed.cut} cut to 40 characters`);
            countMsg.textContent = `${words.length} word${words.length === 1 ? '' : 's'}`
                + (more ? `: a ${st.size} × ${st.size} card needs ${need}, so add ${more} more.` : ` (a ${st.size} × ${st.size} card uses ${need}).`)
                + (extra.length ? ' ' + extra.join(', ') + '.' : '');
            countMsg.classList.toggle('text-red', more > 0);
        }
        set = makeCards({ mode: st.mode, words, size: st.size, free, count: st.count, seed: st.seed });
        preview.replaceChildren();
        if (set.error) {
            info.textContent = 'Preview';
            msg.textContent = `Add ${set.error.more} more word${set.error.more > 1 ? 's' : ''} to make the cards (${set.error.have} of ${set.error.need}).`;
        } else {
            msg.textContent = '';
            const pages = Math.ceil(set.cards.length / st.per);
            info.textContent = `Page 1 of ${pages}: ${set.cards.length} card${set.cards.length > 1 ? 's' : ''}, all different`
                + (st.caller ? ', then the caller\'s sheet' : '');
            preview.append(cardPages(true)[0]);
        }
        fit();
        save();
    }
    const redraw = () => { clearTimeout(timer); timer = setTimeout(draw, 200); };

    h.printOnly(printDoc, () => st.paper);
    const go = (what) => {
        draw();
        if (set.error) { if (st.mode === 'words') input.focus(); return; }
        printWhat = what;
        window.print();
    };
    addEventListener('afterprint', () => { printWhat = 'cards'; });   // the browser's own Print prints the cards
    $('[data-bg-print]').addEventListener('click', () => go('cards'));
    $('[data-bg-print-caller]').addEventListener('click', () => go('caller'));

    const showMode = () => { press('data-bg-mode', st.mode); $('[data-bg-words]').hidden = st.mode !== 'words'; };
    root.querySelectorAll('[data-bg-mode]').forEach((b) => b.addEventListener('click', () => { st.mode = b.dataset.bgMode; showMode(); draw(); }));
    root.querySelectorAll('[data-bg-size]').forEach((b) => b.addEventListener('click', () => { st.size = +b.dataset.bgSize; press('data-bg-size', st.size); draw(); }));
    root.querySelectorAll('[data-bg-per]').forEach((b) => b.addEventListener('click', () => { st.per = +b.dataset.bgPer; press('data-bg-per', st.per); draw(); }));
    root.querySelectorAll('[data-bg-paper]').forEach((b) => b.addEventListener('click', () => { st.paper = b.dataset.bgPaper; press('data-bg-paper', st.paper); draw(); }));
    root.querySelectorAll('[data-bg-list]').forEach((b) => b.addEventListener('click', () => {
        input.value = b.dataset.words.split('|').join('\n');
        // the list's own title, unless the reader wrote one of their own
        if (!st.title || [...root.querySelectorAll('[data-bg-list]')].some((x) => st.title === x.dataset.title)) {
            st.title = b.dataset.title;
            $('[data-bg-title]').value = st.title;
        }
        draw();
        msg.textContent = '';
        countMsg.textContent = `${b.textContent.trim()} list added. ` + countMsg.textContent;
    }));
    input.addEventListener('input', redraw);
    const titleIn = $('[data-bg-title]');
    titleIn.addEventListener('input', () => { st.title = titleIn.value.trim().slice(0, 40); redraw(); });
    const countIn = $('[data-bg-count-in]');
    countIn.addEventListener('input', () => {
        const n = Math.floor(+countIn.value);
        if (!n) return;
        st.count = Math.min(MAX_CARDS, Math.max(1, n));
        redraw();
    });
    countIn.addEventListener('change', () => { countIn.value = String(st.count); });
    const seedIn = $('[data-bg-seed]');
    seedIn.addEventListener('input', () => {
        const n = parseInt(seedIn.value.replace(/\D/g, ''), 10);
        if (n > 0) { st.seed = n; redraw(); }
    });
    seedIn.addEventListener('change', () => { seedIn.value = String(st.seed); });
    $('[data-bg-new]').addEventListener('click', () => { st.seed = newSeed(); seedIn.value = String(st.seed); draw(); msg.textContent = ''; info.textContent = `New set ${st.seed}. ` + info.textContent; });
    $('[data-bg-free]').addEventListener('change', (e) => { st.free = e.target.checked; draw(); });
    $('[data-bg-caller]').addEventListener('change', (e) => { st.caller = e.target.checked; draw(); });
    addEventListener('resize', fit);

    input.value = h.store.get(WORDS, '') || (start ? start.dataset.words.split('|').join('\n') : '');
    titleIn.value = st.title;
    countIn.value = String(st.count);
    seedIn.value = String(st.seed);
    $('[data-bg-free]').checked = st.free;
    $('[data-bg-caller]').checked = st.caller;
    press('data-bg-size', st.size);
    press('data-bg-per', st.per);
    press('data-bg-paper', st.paper);
    showMode();
    draw();
}
