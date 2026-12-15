// D393/D433 Bingo card generator: the page (resources/views/printables/bingo-card-generator.blade.php). The rules and the
// sheet layout are in ./bingo.js; the card's look in resources/css/tools/bingo.css. One renderer draws the card everywhere:
// every length is calc(var(--u) * mm), and --u is 1mm on paper and a share of the box's width on screen (the preview on the
// mat, the two style thumbnails), so the preview is the printed card. Site fonts on paper; text is measured and printed only
// after they are loaded. Settings stay in this browser (h.store). User text only ever goes in through .textContent / .value.
import '../../css/tools/bingo.css';
import {
    makeCards, parseWords, wordsNeeded, callerList, newSeed, hasFree, MAX_CARDS, PER, PT, cardLayout, orientation, fitSize,
    tooLong, cardNo, FOOT,
} from './bingo.js';

const STYLES = ['color', 'ink'];
const PAPERS = { letter: 'US Letter', a4: 'A4' };
const LETTERS = 'BINGO';
const U = (x) => `calc(var(--u) * ${Number(x).toFixed(3)})`;
// the hatpakha fan (the logo's hand-fan, as in resources/views/components/fan.blade.php): filled for the colour card,
// drawn in outline for the ink saver. A fixed drawing, never user text.
const fan = (outline) => {
    let d = '';
    for (let k = 0; k < 12; k++) {
        const p = (a) => `${(100 + 96 * Math.cos(a)).toFixed(2)} ${(100 + 96 * Math.sin(a)).toFixed(2)}`;
        const a1 = Math.PI + Math.PI * k / 12;
        const a2 = Math.PI + Math.PI * (k + 1) / 12;
        d += outline
            ? `<path d="M100 100 L${p(a1)} A96 96 0 0 1 ${p(a2)} Z" fill="none" stroke="#13212C" stroke-width="3" stroke-linejoin="round"/>`
            : `<path d="M100 100 L${p(a1)} A96 96 0 0 1 ${p(a2)} Z" fill="${k % 2 ? '#F08D90' : '#CB1B32'}"/>`;
    }
    const hub = outline ? '<path d="M64 100 A36 36 0 0 1 136 100 Z" fill="#fff" stroke="#13212C" stroke-width="3"/>' : '<path d="M64 100 A36 36 0 0 1 136 100 Z" fill="#EFC08D"/>';
    return `<svg class="bc-fan" viewBox="0 0 200 102" aria-hidden="true">${d}${hub}</svg>`;
};
const FAN = { color: fan(false), ink: fan(true) };

const el = (tag, cls = '', text = null) => {
    const e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text !== null) e.textContent = text;
    return e;
};

// text is measured in the font it prints in, so a word is never broken in the middle ("Grandm a")
let ctx = null;
const measurer = (font) => {
    const cache = new Map();
    return (t) => {
        if (cache.has(t)) return cache.get(t);
        ctx ??= document.createElement('canvas').getContext('2d');
        ctx.font = font;
        const w = ctx.measureText(t).width / 100;   // in em
        cache.set(t, w);
        return w;
    };
};
let wordW = null;
let titleW = null;
const fontsChanged = () => {
    wordW = measurer('600 100px "Anek Bangla", system-ui, sans-serif');
    titleW = measurer('700 100px "Noto Serif Bengali", serif');
};
fontsChanged();

export function init(root, h) {
    const $ = (s) => root.querySelector(s);
    const $$ = (s) => [...root.querySelectorAll(s)];
    // D432: a themed page (/bridal-shower-bingo/ …) opens on its own word list and remembers its own settings,
    // so it never takes over the plain generator's (and the other way round)
    const theme = root.dataset.bgTheme || '';
    const listSel = $('[data-bg-lists]');
    const optionFor = (k) => [...listSel.options].find((o) => o.dataset.bgList === k) ?? null;
    const start = theme ? optionFor(root.dataset.bgStart || '') : null;
    const KEY = theme ? `hp.bingo.${theme}` : 'hp.bingo';
    const WORDS = `${KEY}.words`;
    const fresh = theme && !h.store.get(KEY, null);
    const saved = fresh ? { mode: 'words', title: start?.dataset.title ?? '', count: +root.dataset.bgCards || 12 } : (h.store.get(KEY, {}) ?? {});
    const st = {
        mode: saved.mode === 'words' ? 'words' : 'classic',
        size: [3, 4, 5].includes(saved.size) ? saved.size : 5,
        per: PER.includes(saved.per) ? saved.per : 2,
        paper: saved.paper === 'a4' ? 'a4' : 'letter',
        style: STYLES.includes(saved.style) ? saved.style : 'color',
        free: saved.free !== false,
        caller: saved.caller !== false,
        title: typeof saved.title === 'string' ? saved.title.slice(0, 40) : '',
        count: Number.isInteger(saved.count) ? Math.min(MAX_CARDS, Math.max(1, saved.count)) : 12,
        seed: Number.isInteger(saved.seed) && saved.seed > 0 ? saved.seed : newSeed(),
    };
    const input = $('[data-bg-in]');
    const msg = $('[data-bg-msg]');
    const countMsg = $('[data-bg-count]');
    const longMsg = $('[data-bg-long]');
    const front = $('[data-bg-front]');
    const behind = $('[data-bg-behind]');
    const sheetEl = $('[data-bg-sheet]');
    let set = null;
    let words = [];
    let printWhat = 'cards';
    let timer = null;

    const save = () => { h.store.set(KEY, st); h.store.set(WORDS, input.value.length < 12000 ? input.value : ''); };
    const free = () => (st.mode === 'classic' ? st.free : hasFree(st.size, st.free));
    const size = () => (st.mode === 'classic' ? 5 : st.size);
    const title = () => st.title.trim() || 'Bingo';

    // ---- one card, in its slot (the piece of paper it is cut to) ----
    /**
     * cells: the card's rows; n: its number; L: cardLayout(); style: color|ink. trim: the slot hugs the card (the
     * preview: the card lying on the mat), otherwise it is the full share of the sheet (the printed page).
     */
    function card(cells, n, L, style = st.style, trim = false) {
        const sz = cells.length;
        const pad = 4;
        const sw = trim ? L.grid + 2 * pad : L.slot[0];
        const sh = trim ? L.cardH + 2 * pad : L.slot[1];
        const slot = el('div', `bc-slot bc-${style}`);
        slot.style.cssText = `--W:${sw.toFixed(3)};width:${U(sw)};height:${U(sh)};`;
        const c = el('div', 'bc-card');
        c.style.cssText = `width:${U(L.grid)};height:${U(L.cardH)};`;

        // set and card number, small, over the title
        const meta = el('div', 'bc-meta');
        meta.style.cssText = `height:${U(L.meta)};font-size:${U(L.metaPt * PT)};`;
        meta.append(el('span', '', `Set ${st.seed}`), el('span', '', `Card ${cardNo(n, set?.cards.length || 1)} of ${set?.cards.length || 1}`));

        // the title in the serif, with the fan at its left; long titles get smaller, never cut
        const t = title();
        const fanW = L.titlePt * PT * 1.3;
        const room = L.grid - 2 * (fanW + 2);
        const fs = Math.max(L.titlePt * PT * 0.55, Math.min(L.titlePt * PT, room / Math.max(titleW(t), 0.01)));
        const head = el('div', 'bc-title');
        head.style.cssText = `height:${U(L.titleH)};gap:${U(fanW * 0.3)};`;
        head.insertAdjacentHTML('afterbegin', FAN[style]);
        head.firstElementChild.style.width = U(fanW);
        const tt = el('span', '', t);
        tt.style.fontSize = U(fs);
        head.append(tt);

        // the frame: B-I-N-G-O, then the squares
        const frame = el('div', 'bc-frame');
        const band = el('div', 'bc-band' + (sz === 5 ? '' : ' is-spread'));
        band.style.cssText = `height:${U(L.band)};font-size:${U(L.band * 0.78)};`;
        for (const l of LETTERS) band.append(el('span', '', l));
        const grid = el('div', 'bc-grid');
        grid.style.gridTemplateColumns = `repeat(${sz}, minmax(0, 1fr))`;
        const cell = L.grid / sz;
        const phrases = cells.flat().filter((x) => typeof x === 'string' && x !== 'FREE');
        const wfs = phrases.length ? fitSize(phrases, cell, wordW) : 0;
        cells.forEach((row) => row.forEach((x, col) => {
            const d = el('div', 'bc-cell' + (col % 2 ? ' is-alt' : ''));
            if (x === 'FREE') {
                d.classList.add('is-free');
                d.insertAdjacentHTML('afterbegin', FAN[style]);
                const f = el('b', '', 'FREE');
                f.style.fontSize = U(Math.max(cell * 0.15, 8 * PT));   // never under 8 pt (4 to a page)
                d.append(f);
            } else if (typeof x === 'number') {
                const b = el('b', 'bc-num', String(x));
                b.style.fontSize = U(cell * 0.55);
                d.append(b);
            } else if (x) {
                const s = el('span', 'bc-word', x);
                s.style.fontSize = U(wfs);
                d.append(s);
            }
            grid.append(d);
        }));
        frame.append(band, grid);
        c.append(meta, head, frame);
        slot.append(c);
        return slot;
    }

    // ---- the printed sheets (mm) ----
    const page = (L) => {
        const p = el('div', 'bc-page');
        p.style.cssText = `--u:1mm;width:${L.page[0]}mm;height:${L.page[1]}mm;`;
        return p;
    };
    const credit = (text = 'hatpakha.com') => {
        const c = el('div', 'bc-credit', text);
        c.style.height = `${FOOT - 1}mm`;
        return c;
    };

    function cardPages(onlyFirst = false) {
        const L = cardLayout(st.paper, st.per, size());
        const pages = [];
        const total = Math.ceil(set.cards.length / L.per);
        for (let p = 0; p < (onlyFirst ? 1 : total); p++) {
            const pg = page(L);
            const g = el('div', 'bc-sheet');
            g.style.cssText = `grid-template-columns:repeat(${L.cols},${L.slot[0]}mm);grid-template-rows:repeat(${L.rows},${L.slot[1]}mm);`;
            for (let k = 0; k < L.per; k++) {
                const i = p * L.per + k;
                g.append(i < set.cards.length ? card(set.cards[i], i + 1, L) : el('div'));
            }
            pg.append(g);
            // the cut lines: one dotted line between the cards, nothing round the edge
            if (L.cols > 1) { const v = el('i', 'bc-cut is-v'); v.style.cssText = `left:${L.slot[0]}mm;top:4mm;height:${L.slot[1] * L.rows - 8}mm;`; pg.append(v); }
            if (L.rows > 1) { const hz = el('i', 'bc-cut is-h'); hz.style.cssText = `top:${L.slot[1]}mm;left:4mm;width:${L.page[0] - 8}mm;`; pg.append(hz); }
            pg.append(credit());
            pages.push(pg);
        }
        return pages;
    }

    // the caller's sheet follows the cards on the same paper, so it turns sideways with them (2 to a sheet)
    const CALL_TOP = 17;
    const CALL_ROW = 12;
    const callerGrid = (land) => {
        const L = cardLayout(st.paper, land ? 2 : 1);
        const cols = land ? 4 : 3;
        return { L, cols, perPage: cols * Math.floor((L.page[1] - CALL_TOP - FOOT - 2) / CALL_ROW) };
    };
    const callerCount = (land) => (st.mode === 'classic' ? 1 : Math.max(1, Math.ceil(words.length / callerGrid(land).perPage)));

    /** The caller's sheet: tick each one as it is called, or cut the squares apart along the lines and draw them. */
    function callerPages() {
        const land = printWhat === 'cards' && orientation(st.per) === 'landscape';
        const { L, cols, perPage } = callerGrid(land);
        const [, H] = L.page;
        const head = (cont) => {
            const d = el('div', 'bc-call-h');
            const t = el('div', 'bc-call-t');
            t.insertAdjacentHTML('afterbegin', FAN.color);
            t.append(el('span', '', `${title()}: caller's sheet${cont ? ' (continued)' : ''}`));
            d.append(t, el('div', 'bc-call-sub', `Set ${st.seed} · ${set.cards.length} card${set.cards.length > 1 ? 's' : ''} · Tick each one as you call it, or cut along the lines and draw the slips from a bowl.`));
            return d;
        };
        const top = CALL_TOP;
        const pages = [];
        if (st.mode === 'classic') {
            const pg = page(L);
            const g = el('div', 'bc-call bc-call-n');
            const rowH = (H - top - FOOT - 9) / 15;
            g.style.cssText = `top:${top}mm;grid-template-columns:repeat(5,1fr);grid-template-rows:8mm repeat(15,${rowH.toFixed(2)}mm);font-size:${Math.min(rowH * 0.62, 6.5).toFixed(2)}mm;`;
            const cols = callerList('classic');
            for (const [l] of cols) g.append(el('b', 'bc-call-l', l));
            for (let r = 0; r < 15; r++) {
                for (const [l, nums] of cols) {
                    const c = el('div', 'bc-slip');
                    const t = el('span');
                    t.append(el('small', '', l), String(nums[r]));   // the letter quieter, so "O 61" never reads as "061"
                    c.append(el('i'), t);
                    g.append(c);
                }
            }
            pg.append(head(false), g, credit());
            pages.push(pg);
            return pages;
        }
        const list = callerList('words', words)[0][1];
        const rowH = CALL_ROW;
        for (let s = 0, p = 0; s < list.length; s += perPage, p++) {
            const pg = page(L);
            const g = el('div', 'bc-call bc-call-w');
            const chunk = list.slice(s, s + perPage);
            g.style.cssText = `top:${top}mm;grid-template-columns:repeat(${cols},1fr);grid-auto-rows:${rowH}mm;`;
            for (const x of chunk) {
                const c = el('div', 'bc-slip');
                c.append(el('i'), el('span', '', x));
                g.append(c);
            }
            pg.append(head(p > 0), g, credit());
            pages.push(pg);
        }
        return pages;
    }

    const printDoc = () => {
        const doc = el('div', 'bc-doc');
        if (!set?.cards.length) return doc;
        if (printWhat === 'caller') doc.append(...callerPages());
        else doc.append(...cardPages(), ...(st.caller ? callerPages() : []));
        return doc;
    };

    // ---- the screen ----
    /** a card for the preview while the list is still short: the words there are, the rest of the squares blank */
    const partial = () => {
        const n = size();
        const mid = free() ? Math.floor(n / 2) : -1;
        let k = 0;
        return Array.from({ length: n }, (_, r) => Array.from({ length: n }, (_, c) => (r === mid && c === mid ? 'FREE' : (words[k++] ?? ''))));
    };
    const plural = (n, one, many = one + 's') => `${n.toLocaleString('en-US')} ${n === 1 ? one : many}`;

    function draw() {
        clearTimeout(timer);
        const parsed = parseWords(input.value);
        words = parsed.words;
        const n = size();
        $('[data-bg-free-note]').hidden = !(st.mode === 'words' && st.size === 4);
        $('[data-bg-free]').disabled = st.mode === 'words' && st.size === 4;
        const L = cardLayout(st.paper, st.per, n);
        longMsg.textContent = '';
        if (st.mode === 'words') {
            const { need, more } = wordsNeeded(st.size, st.free, words.length);
            const extra = [];
            if (parsed.repeats) extra.push(`${plural(parsed.repeats, 'repeated word')} left out`);
            if (parsed.cut) extra.push(`${parsed.cut} cut to 40 characters`);
            countMsg.textContent = `${plural(words.length, 'word')}`
                + (more ? `: a ${n} × ${n} card needs ${need}, so add ${more} more.` : ` (a ${n} × ${n} card uses ${need}).`)
                + (extra.length ? ' ' + extra.join(', ') + '.' : '');
            countMsg.classList.toggle('text-red', more > 0);
            // a phrase too long for the squares even at 9 pt: say so here; the card never shrinks that one square
            const long = tooLong(words, L.cell, wordW);
            if (long.length) {
                const q = long.slice(0, 2).map((w) => `“${w}”`);
                const names = long.length > 2 ? `${q.join(', ')} and ${long.length - 2} more` : q.join(' and ');
                longMsg.textContent = `${names} ${long.length > 1 ? 'are' : 'is'} long for a ${n} × ${n} card at ${st.per} to a page: shorten ${long.length > 1 ? 'them' : 'it'}, or choose fewer cards per page.`;
            }
        }
        set = makeCards({ mode: st.mode, words, size: st.size, free: free(), count: st.count, seed: st.seed });
        const cards = set.error ? [partial()] : set.cards;
        const put = (box, cells, num, style = st.style) => box.replaceChildren(card(cells, num, L, style, true));
        put(front, cards[0], 1);
        put(behind, cards[1] ?? cards[0], cards[1] ? 2 : 1);
        front.firstElementChild.setAttribute('role', 'img');
        front.firstElementChild.setAttribute('aria-label', `Card 1: ${title()}, ${n} × ${n}`);
        $$('[data-bg-thumb]').forEach((b) => put(b, cards[0], 1, b.dataset.bgThumb));

        // the small real sheet: its shape and its cards
        sheetEl.className = 'tl-sheet' + (st.paper === 'a4' ? ' is-a4' : '') + (L.land ? ' is-land' : '');
        sheetEl.style.gridTemplateColumns = `repeat(${L.cols}, 1fr)`;
        sheetEl.style.gridTemplateRows = `repeat(${L.rows}, 1fr)`;
        sheetEl.replaceChildren(...Array.from({ length: L.per }, () => el('i', `bc-mini bc-${st.style}`)));

        const total = set.error ? 0 : set.cards.length;
        const sheets = Math.ceil(Math.max(total, 1) / L.per);
        const callerN = st.caller && total ? callerCount(L.land) : 0;
        const pname = PAPERS[st.paper];
        if (set.error) {
            msg.textContent = `Add ${set.error.more} more word${set.error.more > 1 ? 's' : ''} to make the cards (${set.error.have} of ${set.error.need}).`;
            $('[data-bg-count-line]').textContent = `Add ${set.error.more} more word${set.error.more > 1 ? 's' : ''}`;
            $('[data-bg-count-sub]').textContent = `A ${n} × ${n} card needs ${set.error.need} different words${free() ? ' with the FREE square' : ''}. Type them in the box, one per line.`;
            $('[data-bg-print-label]').textContent = 'Print cards';
            $('[data-bg-mini]').textContent = `${set.error.have} of ${set.error.need} words`;
            $('[data-bg-mini-sub]').textContent = 'add more';
        } else {
            msg.textContent = '';
            $('[data-bg-count-line]').textContent = total > 1 ? `${plural(total, 'card')}, all different` : '1 card';
            $('[data-bg-count-sub]').textContent = `${plural(sheets, 'sheet')} of ${pname}${L.land ? ' (printed sideways)' : ''}, ${L.per} to a sheet`
                + (callerN ? `, then ${callerN > 1 ? callerN + ' pages' : 'one page'} for the caller` : '') + '.';
            $('[data-bg-print-label]').textContent = `Print ${plural(total, 'card')}`;
            $('[data-bg-mini]').textContent = plural(total, 'card');
            $('[data-bg-mini-sub]').textContent = `${plural(sheets, 'sheet')}, ${pname}`;
        }
        save();
    }
    const redraw = () => { clearTimeout(timer); timer = setTimeout(draw, 160); };

    h.printOnly(printDoc, () => st.paper, () => (printWhat === 'cards' ? orientation(st.per) : 'portrait'));
    const go = async (what) => {
        draw();
        if (set.error) { if (st.mode === 'words') input.focus(); return; }
        printWhat = what;
        await h.fontsReady();   // the cards print in the site's own fonts
        window.print();
    };
    addEventListener('afterprint', () => { printWhat = 'cards'; });   // the browser's own Print prints the cards
    $$('[data-bg-print]').forEach((b) => b.addEventListener('click', () => go('cards')));
    $$('[data-bg-print-caller]').forEach((b) => b.addEventListener('click', () => go('caller')));

    // ---- the controls ----
    const wordsBox = $('[data-bg-words]');
    const showMode = () => { wordsBox.hidden = st.mode !== 'words'; };
    const radios = { 'bg-mode': ['mode', String], 'bg-size': ['size', Number], 'bg-per': ['per', Number], 'bg-paper': ['paper', String], 'bg-style': ['style', String] };
    for (const [name, [key, cast]] of Object.entries(radios)) {
        $$(`input[name="${name}"]`).forEach((r) => r.addEventListener('change', () => { if (r.checked) { st[key] = cast(r.value); showMode(); draw(); } }));
    }
    const titleIn = $('[data-bg-title]');
    $('[data-bg-use]').addEventListener('click', () => {
        const o = listSel.selectedOptions[0];
        if (!o) return;
        input.value = o.dataset.words.split('|').join('\n');
        // the list's own title, unless the reader wrote one of their own
        if (!st.title || [...listSel.options].some((x) => st.title === x.dataset.title)) {
            st.title = o.dataset.title;
            titleIn.value = st.title;
        }
        draw();
        countMsg.textContent = `${o.textContent.trim()} list added. ` + countMsg.textContent;
    });
    input.addEventListener('input', redraw);
    titleIn.addEventListener('input', () => { st.title = titleIn.value.slice(0, 40); redraw(); });
    const countIn = $('[data-bg-count-in]');
    countIn.addEventListener('input', () => {
        const v = Math.floor(+countIn.value);
        if (!v) return;
        st.count = Math.min(MAX_CARDS, Math.max(1, v));
        redraw();
    });
    countIn.addEventListener('change', () => { countIn.value = String(st.count); });
    const seedIn = $('[data-bg-seed]');
    seedIn.addEventListener('input', () => {
        const v = parseInt(seedIn.value.replace(/\D/g, ''), 10);
        if (v > 0) { st.seed = Math.min(999999, v); redraw(); }
    });
    seedIn.addEventListener('change', () => { seedIn.value = String(st.seed); });
    $('[data-bg-new]').addEventListener('click', () => { st.seed = newSeed(); seedIn.value = String(st.seed); draw(); });
    $('[data-bg-free]').addEventListener('change', (e) => { st.free = e.target.checked; draw(); });
    $('[data-bg-caller]').addEventListener('change', (e) => { st.caller = e.target.checked; draw(); });

    input.value = h.store.get(WORDS, '') || (start ? start.dataset.words.split('|').join('\n') : input.value);
    titleIn.value = st.title;
    countIn.value = String(st.count);
    seedIn.value = String(st.seed);
    $('[data-bg-free]').checked = st.free;
    $('[data-bg-caller]').checked = st.caller;
    for (const [name, [key]] of Object.entries(radios)) $$(`input[name="${name}"]`).forEach((r) => { r.checked = r.value === String(st[key]); });
    showMode();
    draw();
    h.fontsReady().then(() => { fontsChanged(); draw(); });
}
