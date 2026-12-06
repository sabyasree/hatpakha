// D393: name tracing worksheet maker (resources/views/printables/name-tracing-worksheet.blade.php). The letters and the page
// layout are in ./name-tracing.js; this draws one SVG page per name, the same drawing for the preview and the print.
// The names stay in this browser (h.store). User text only ever reaches the page as .value or .textContent.
import { caseName, parseNames, layoutPage, place, pen, dotsAlong, CASES, SIZES, PAPER } from './name-tracing.js';

const KEY = 'hp.nametrace';
const NS = 'http://www.w3.org/2000/svg';
const FULL = { letter: [215.9, 279.4], a4: [210, 297] };   // the whole sheet, for the preview
const MARGIN = 11;                                          // printOnly's @page margin
const INK = '#222222', DOT = '#4a4a4a', LINE = '#8f8f8f', MID = '#b0b0b0';
const ROWS = ['fill', '4', '5', '6', '7', '8'];
const SAMPLE = 'Emma';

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
    const p = pen(page.S);
    const g = svg('g', { 'font-family': "'Anek Bangla', Arial, sans-serif" });
    const { w } = page;

    if (page.header !== null) {
        const y = page.header;
        g.append(svg('text', { x: 0, y, 'font-size': 4.6, fill: INK, 'font-weight': 600 }, 'Name:'));
        g.append(svg('line', { x1: 15, y1: y + 0.8, x2: f(w * 0.62), y2: y + 0.8, stroke: INK, 'stroke-width': 0.3 }));
        g.append(svg('text', { x: f(w * 0.66), y, 'font-size': 4.6, fill: INK, 'font-weight': 600 }, 'Date:'));
        g.append(svg('line', { x1: f(w * 0.66 + 13), y1: y + 0.8, x2: w, y2: y + 0.8, stroke: INK, 'stroke-width': 0.3 }));
    }

    // the letters once, in mm on a baseline at y = 0; each row moves them down to its own baseline
    const strokes = page.shape.strokes.map((s) => s.map((pt) => place(page, 0, pt)));
    const dots = page.shape.dots.map((pt) => place(page, 0, pt));
    const solid = strokes.map((s) => 'M' + s.map(([x, y]) => `${f(x)} ${f(y)}`).join('L')).join('');
    const circle = (x, y, r) => `M${f(x - r)} ${f(y)}a${r} ${r} 0 1 0 ${f(2 * r)} 0a${r} ${r} 0 1 0 ${f(-2 * r)} 0`;
    const traced = strokes.flatMap((s) => dotsAlong(s, p.step)).map(([x, y]) => circle(x, y, f(p.dot))).join('');
    const bigDots = dots.map(([x, y]) => circle(x, y, f(p.bigDot))).join('');
    const fontSize = f(page.S / 0.7);   // a capital in the site's font about as tall as our capitals

    for (const row of page.rows) {
        const lines = svg('g', { 'stroke-width': 0.3, fill: 'none' });
        lines.append(svg('line', { x1: 0, y1: f(row.top), x2: w, y2: f(row.top), stroke: LINE }));
        lines.append(svg('line', { x1: 0, y1: f(row.mid), x2: w, y2: f(row.mid), stroke: MID, 'stroke-dasharray': '2 1.6' }));
        lines.append(svg('line', { x1: 0, y1: f(row.base), x2: w, y2: f(row.base), stroke: LINE }));
        g.append(lines);
        if (row.kind === 'blank') continue;
        const at = svg('g', { transform: `translate(0 ${f(row.base)})` });
        if (row.kind === 'model') {
            if (solid) at.append(svg('path', { d: solid, fill: 'none', stroke: INK, 'stroke-width': f(p.stroke), 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }));
            if (bigDots) at.append(svg('path', { d: bigDots, fill: INK }));
        } else {
            if (traced) at.append(svg('path', { d: traced, fill: DOT }));
            if (bigDots) at.append(svg('path', { d: bigDots, fill: DOT }));
        }
        for (const t of page.shape.texts) {
            const [x] = place(page, 0, [t.x, 0]);
            const attrs = { x: f(x), y: t.wide ? f(-page.S * 0.12) : 0, 'font-size': t.wide ? f(page.S) : fontSize, 'text-anchor': 'middle' };
            Object.assign(attrs, row.kind === 'model' ? { fill: INK } : { fill: 'none', stroke: DOT, 'stroke-width': 0.3, 'stroke-dasharray': '0.6 0.8' });
            at.append(svg('text', attrs, t.ch));
        }
        g.append(at);
    }
    g.append(svg('text', { x: w, y: f(page.credit), 'font-size': 2.8, fill: '#6b6b6b', 'text-anchor': 'end' }, 'hatpakha.com'));
    return { g, page };
}

export function init(root, h) {
    const $ = (s) => root.querySelector(s);
    const saved = h.store.get(KEY, {}) || {};
    const st = {
        names: typeof saved.names === 'string' ? saved.names : '',
        case: CASES.includes(saved.case) ? saved.case : 'cap',
        size: saved.size in SIZES ? saved.size : 'large',
        rows: ROWS.includes(String(saved.rows)) ? String(saved.rows) : 'fill',
        blank: [0, 1, 2].includes(saved.blank) ? saved.blank : 1,
        header: saved.header !== false,
        paper: saved.paper in PAPER ? saved.paper : 'letter',
    };
    const input = $('[data-nt-names]');
    const pages = $('[data-nt-pages]');
    const msg = $('[data-nt-msg]');
    const note = $('[data-nt-note]');
    const count = $('[data-nt-count]');
    let timer;

    const names = () => parseNames(input.value).map((n) => caseName(n, st.case));
    const press = () => {
        for (const [attr, key] of [['data-nt-case', 'case'], ['data-nt-size', 'size'], ['data-nt-paper', 'paper']]) {
            root.querySelectorAll(`[${attr}]`).forEach((b) => b.setAttribute('aria-pressed', String(b.getAttribute(attr) === st[key])));
        }
    };

    function draw() {
        const list = names();
        const real = list.length > 0;
        const [W, H] = FULL[st.paper];
        const out = [];
        const notes = new Set();
        const missing = new Set();
        (real ? list : [SAMPLE]).forEach((name, i, all) => {
            const { g, page } = drawPage(name, st);
            if (page.shrunk) notes.add('Long names are drawn a little smaller, so they fit on the line.');
            if (st.rows !== 'fill' && Number(st.rows) > page.fit) notes.add(`${page.fit} rows of ${st.size} letters fit on a page, so the sheet has ${page.fit}.`);
            page.shape.missing.forEach((c) => missing.add(c));
            const fig = document.createElement('figure');
            fig.className = 'm-0';
            const s = svg('svg', { viewBox: `0 0 ${W} ${H}`, role: 'img', class: 'block h-auto w-full bg-white' });
            s.setAttribute('aria-label', real ? `Worksheet page for ${name}` : 'Sample worksheet page');
            s.append(svg('rect', { width: W, height: H, fill: '#fff' }));
            g.setAttribute('transform', `translate(${MARGIN} ${MARGIN})`);
            s.append(g);
            const cap = document.createElement('figcaption');
            cap.className = 'mt-1 text-center text-sm text-ink2';
            cap.textContent = real ? (all.length > 1 ? `Page ${i + 1} of ${all.length}: ${name}` : name) : 'Sample: type a name to make your own';
            const sheet = document.createElement('div');
            sheet.className = 'border-2 border-rule shadow-[4px_4px_0_#13212C]';
            sheet.append(s);
            fig.append(sheet, cap);
            out.push(fig);
        });
        if (missing.size) notes.add(`We have no tracing letters for ${[...missing].join(' ')}, so ${missing.size > 1 ? 'they are' : 'it is'} printed in a plain font.`);
        pages.replaceChildren(...out);
        note.textContent = [...notes].join(' ');
        count.textContent = real ? (list.length === 1 ? '1 page' : `${list.length} pages, one per name`) : '';
        h.store.set(KEY, { ...st, names: input.value });
    }
    const redraw = () => { clearTimeout(timer); timer = setTimeout(draw, 120); };

    /** what is printed: the same drawing, each page inside the print margins, one name to a page */
    function printCopy() {
        const box = document.createElement('div');
        const typed = names();
        const list = typed.length ? typed : [SAMPLE];   // Ctrl+P before typing prints the sample the preview shows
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

    input.value = st.names;
    $('[data-nt-rows]').value = st.rows;
    $('[data-nt-blank]').value = String(st.blank);
    $('[data-nt-header]').checked = st.header;
    press();
    for (const [attr, key] of [['data-nt-case', 'case'], ['data-nt-size', 'size'], ['data-nt-paper', 'paper']]) {
        root.querySelectorAll(`[${attr}]`).forEach((b) => b.addEventListener('click', () => { st[key] = b.getAttribute(attr); press(); draw(); }));
    }
    input.addEventListener('input', () => { msg.textContent = ''; redraw(); });
    $('[data-nt-rows]').addEventListener('change', (e) => { st.rows = e.target.value; draw(); });
    $('[data-nt-blank]').addEventListener('change', (e) => { st.blank = Number(e.target.value); draw(); });
    $('[data-nt-header]').addEventListener('change', (e) => { st.header = e.target.checked; draw(); });
    $('[data-nt-print]').addEventListener('click', async () => {
        if (!names().length) { input.focus(); msg.textContent = 'Type a name first (one name per line for a whole class).'; return; }
        msg.textContent = '';
        draw();
        await document.fonts.ready;
        window.print();
    });
    $('[data-nt-tools]').hidden = false;
    draw();
    document.fonts?.ready?.then(draw);
}
