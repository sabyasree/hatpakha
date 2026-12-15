// D393/D433: name tracing worksheet maker (resources/views/printables/name-tracing-worksheet.blade.php). The letters and the
// page layout are in ./name-tracing.js; this draws one SVG page per name, the same drawing for the preview on the mat and
// the print (look: resources/css/tools/name-tracing.css). The names stay in this browser (h.store). User text only ever
// reaches the page as .value or .textContent. Nothing is pre-filled: with no name the sheet is plain practice paper.
import '../../css/tools/name-tracing.css';
import { caseName, parseNames, layoutPage, place, pen, dotsAlong, CASES, SIZES, PAPER } from './name-tracing.js';

const KEY = 'hp.nametrace';
const NS = 'http://www.w3.org/2000/svg';
const FULL = { letter: [215.9, 279.4], a4: [210, 297] };   // the whole sheet, for the preview
const MARGIN = 11;                                          // printOnly's @page margin
const ROWS = ['fill', '4', '5', '6', '7', '8'];
const FONT = "'Anek Bangla', system-ui, sans-serif";
/** the colours of the sheet: navy letters, a sky top line, a dashed midline and a red baseline; or all grey (ink saver) */
const LOOK = {
    color: { ink: '#13212C', dot: '#4D5A63', top: '#1A86C2', mid: '#7CCBEE', base: '#CB1B32', start: '#CB1B32', soft: '#4D5A63' },
    ink: { ink: '#222222', dot: '#555555', top: '#8f8f8f', mid: '#b0b0b0', base: '#8f8f8f', start: '#222222', soft: '#6b6b6b' },
};

const f = (n) => Number(n.toFixed(2));
function svg(tag, attrs = {}, text) {
    const e = document.createElementNS(NS, tag);
    for (const [k, v] of Object.entries(attrs)) e.setAttribute(k, String(v));
    if (text != null) e.textContent = text;
    return e;
}

/** One page's drawing, inside the print margins, in mm. */
function drawPage(name, st) {
    const page = layoutPage({ name, paper: st.paper, size: st.size, rows: st.rows, blank: st.blank, header: st.header });
    const c = LOOK[st.ink ? 'ink' : 'color'];
    const p = pen(page.S);
    const g = svg('g', { 'font-family': FONT });
    const { w } = page;

    if (page.header !== null) {
        const y = page.header;
        g.append(svg('text', { x: 0, y, 'font-size': 4.6, fill: c.ink, 'font-weight': 700 }, 'Name'));
        g.append(svg('line', { x1: 14, y1: y + 0.8, x2: f(w * 0.62), y2: y + 0.8, stroke: c.ink, 'stroke-width': 0.3 }));
        g.append(svg('text', { x: f(w * 0.66), y, 'font-size': 4.6, fill: c.ink, 'font-weight': 700 }, 'Date'));
        g.append(svg('line', { x1: f(w * 0.66 + 12), y1: y + 0.8, x2: w, y2: y + 0.8, stroke: c.ink, 'stroke-width': 0.3 }));
    }

    // the letters once, in mm on a baseline at y = 0; each row moves them down to its own baseline
    const strokes = page.shape.strokes.map((s) => s.map((pt) => place(page, 0, pt)));
    const dots = page.shape.dots.map((pt) => place(page, 0, pt));
    const solid = strokes.map((s) => 'M' + s.map(([x, y]) => `${f(x)} ${f(y)}`).join('L')).join('');
    const circle = (x, y, r) => `M${f(x - r)} ${f(y)}a${r} ${r} 0 1 0 ${f(2 * r)} 0a${r} ${r} 0 1 0 ${f(-2 * r)} 0`;
    const traced = strokes.flatMap((s) => dotsAlong(s, p.step)).map(([x, y]) => circle(x, y, f(p.dot))).join('');
    const bigDots = dots.map(([x, y]) => circle(x, y, f(p.bigDot))).join('');
    const starts = strokes.filter((s) => s.length).map((s) => circle(s[0][0], s[0][1], f(Math.max(0.7, p.dot * 2.1)))).join('');
    const fontSize = f(page.S / 0.7);   // a capital in the site's font about as tall as our capitals

    for (const row of page.rows) {
        const lines = svg('g', { 'stroke-width': 0.3, fill: 'none' });
        lines.append(svg('line', { x1: 0, y1: f(row.top), x2: w, y2: f(row.top), stroke: c.top }));
        lines.append(svg('line', { x1: 0, y1: f(row.mid), x2: w, y2: f(row.mid), stroke: c.mid, 'stroke-dasharray': '2 1.6' }));
        lines.append(svg('line', { x1: 0, y1: f(row.base), x2: w, y2: f(row.base), stroke: c.base, 'stroke-width': 0.4 }));
        g.append(lines);
        if (row.kind === 'blank') continue;
        const at = svg('g', { transform: `translate(0 ${f(row.base)})` });
        if (row.kind === 'model') {
            if (solid) at.append(svg('path', { d: solid, fill: 'none', stroke: c.ink, 'stroke-width': f(p.stroke), 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }));
            if (bigDots) at.append(svg('path', { d: bigDots, fill: c.ink }));
        } else {
            if (traced) at.append(svg('path', { d: traced, fill: c.dot }));
            if (bigDots) at.append(svg('path', { d: bigDots, fill: c.dot }));
            if (st.start && starts) at.append(svg('path', { d: starts, fill: c.start }));
        }
        for (const t of page.shape.texts) {
            const [x] = place(page, 0, [t.x, 0]);
            const attrs = { x: f(x), y: t.wide ? f(-page.S * 0.12) : 0, 'font-size': t.wide ? f(page.S) : fontSize, 'text-anchor': 'middle' };
            Object.assign(attrs, row.kind === 'model' ? { fill: c.ink } : { fill: 'none', stroke: c.dot, 'stroke-width': 0.3, 'stroke-dasharray': '0.6 0.8' });
            at.append(svg('text', attrs, t.ch));
        }
        g.append(at);
    }
    // the 7pt credit, bottom centre
    g.append(svg('text', { x: f(w / 2), y: f(page.credit), 'font-size': 2.47, fill: c.soft, 'text-anchor': 'middle' }, 'hatpakha.com'));
    return { g, page };
}

export function init(root, h) {
    const $ = (s) => root.querySelector(s);
    const $$ = (s) => [...root.querySelectorAll(s)];
    const saved = h.store.get(KEY, {}) || {};
    const st = {
        names: typeof saved.names === 'string' ? saved.names : '',
        case: CASES.includes(saved.case) ? saved.case : 'cap',
        size: saved.size in SIZES ? saved.size : 'large',
        rows: ROWS.includes(String(saved.rows)) ? String(saved.rows) : 'fill',
        blank: [0, 1, 2].includes(saved.blank) ? saved.blank : 1,
        header: saved.header !== false,
        paper: saved.paper in PAPER ? saved.paper : 'letter',
        start: saved.start !== false,
        ink: saved.ink === true,
    };
    const input = $('[data-nt-names]');
    const front = $('[data-nt-pages]');
    const behind = $('[data-nt-behind]');
    const stack = $('[data-nt-stack]');
    const msg = $('[data-nt-msg]');
    const note = $('[data-nt-note]');
    let timer;

    const names = () => parseNames(input.value).map((n) => caseName(n, st.case));

    /** a whole sheet (with its margins) as an SVG picture, for the mat */
    function sheet(name, label) {
        const [W, H] = FULL[st.paper];
        const { g, page } = drawPage(name, st);
        const s = svg('svg', { viewBox: `0 0 ${W} ${H}`, role: 'img', class: 'nt-svg' });
        s.setAttribute('aria-label', label);
        s.append(svg('rect', { width: W, height: H, fill: '#fff' }));
        g.setAttribute('transform', `translate(${MARGIN} ${MARGIN})`);
        s.append(g);
        return { s, page };
    }

    function draw() {
        const list = names();
        const real = list.length > 0;
        const notes = new Set();
        const missing = new Set();
        const [W, H] = FULL[st.paper];
        stack.style.setProperty('--nt-ar', (W / H).toFixed(4));
        front.style.aspectRatio = `${W} / ${H}`;
        let fit = 0;
        let rowsShown = 0;
        (real ? list : ['']).forEach((name) => {
            const page = layoutPage({ name, paper: st.paper, size: st.size, rows: st.rows, blank: st.blank, header: st.header });
            fit = page.fit;
            rowsShown = page.rows.length;
            if (page.shrunk) notes.add('Long names are drawn a little smaller, so they fit on the line.');
            page.shape.missing.forEach((ch) => missing.add(ch));
        });
        if (st.rows !== 'fill' && Number(st.rows) > fit) notes.add(`${fit} rows of ${st.size} letters fit on a page, so the sheet has ${fit}.`);
        if (missing.size) notes.add(`We have no tracing letters for ${[...missing].join(' ')}, so ${missing.size > 1 ? 'they are' : 'it is'} printed in a plain font.`);

        const one = sheet(real ? list[0] : '', real ? `Worksheet page for ${list[0]}` : 'Handwriting practice paper, ready to print');
        front.replaceChildren(one.s);
        behind.hidden = list.length < 2;
        if (list.length > 1) behind.replaceChildren(sheet(list[1], '').s);
        note.textContent = [...notes].join(' ');

        // the small real sheet: its rows; the words beside it
        const mini = $('[data-nt-mini]');
        mini.className = 'tl-sheet nt-mini' + (st.paper === 'a4' ? ' is-a4' : '');
        mini.style.gridTemplateRows = `repeat(${rowsShown}, 1fr)`;
        mini.replaceChildren(...Array.from({ length: rowsShown }, (_, i) => document.createElement('i')).map((i, k) => { if (real && k === 0) i.className = 'is-model'; return i; }));
        const n = real ? list.length : 1;
        const pname = st.paper === 'a4' ? 'A4' : 'US Letter';
        const blanks = Math.min(st.blank, Math.max(0, rowsShown - 1));
        $('[data-nt-count]').textContent = !real ? 'Handwriting practice paper' : n === 1 ? `1 page for ${list[0]}` : `${n} pages, one for each name`;
        $('[data-nt-count-sub]').textContent = !real
            ? `${pname}, ${rowsShown} rows. Type a name to add letters to trace.`
            : `${pname}, ${rowsShown} rows: the name in solid letters, then dotted letters to trace${blanks ? `, then ${blanks} blank row${blanks > 1 ? 's' : ''} to write alone` : ''}.`;
        $('[data-nt-print-label]').textContent = !real ? 'Print practice paper' : n === 1 ? 'Print the worksheet' : `Print ${n} worksheets`;
        $('[data-nt-mini-b]').textContent = `${n} page${n > 1 ? 's' : ''}`;
        $('[data-nt-mini-sub]').textContent = pname;
        h.store.set(KEY, { ...st, names: input.value });
    }
    const redraw = () => { clearTimeout(timer); timer = setTimeout(draw, 120); };

    /** what is printed: the same drawing, each page inside the print margins, one name to a page */
    function printCopy() {
        const box = document.createElement('div');
        const typed = names();
        const list = typed.length ? typed : [''];   // no name: one page of practice paper, as the preview shows
        list.forEach((name, i) => {
            const { g, page } = drawPage(name, st);
            const s = svg('svg', { viewBox: `0 0 ${f(page.w)} ${f(page.h)}`, width: `${f(page.w)}mm`, height: `${f(page.h)}mm` });
            s.style.cssText = `display:block;width:${f(page.w)}mm;height:${f(page.h)}mm;${i < list.length - 1 ? 'break-after:page;page-break-after:always;' : ''}`;
            s.append(g);
            box.append(s);
        });
        return box;
    }
    h.printOnly(printCopy, () => st.paper);

    // ---- the controls ----
    input.value = st.names;
    const radios = { 'nt-case': ['case', String], 'nt-size': ['size', String], 'nt-blank': ['blank', Number], 'nt-paper': ['paper', String] };
    for (const [name, [key, cast]] of Object.entries(radios)) {
        $$(`input[name="${name}"]`).forEach((r) => {
            r.checked = r.value === String(st[key]);
            r.addEventListener('change', () => { if (r.checked) { st[key] = cast(r.value); draw(); } });
        });
    }
    const rowsIn = $('[data-nt-rows]');
    rowsIn.value = st.rows;
    rowsIn.addEventListener('change', () => { st.rows = rowsIn.value; draw(); });
    for (const [attr, key] of [['data-nt-header', 'header'], ['data-nt-start', 'start'], ['data-nt-ink', 'ink']]) {
        const c = $(`[${attr}]`);
        c.checked = st[key];
        c.addEventListener('change', () => { st[key] = c.checked; draw(); });
    }
    input.addEventListener('input', () => { msg.textContent = ''; redraw(); });
    $('[data-nt-print]').addEventListener('click', async () => {
        msg.textContent = '';
        draw();
        await h.fontsReady();
        window.print();
    });
    draw();
    h.fontsReady().then(draw);
}
