// The printable makers for parents and teachers (App\Support\ChartMakers): the sheets themselves, drawn in millimetres,
// black on white with one optional accent (look: resources/css/tools/chart.css). The rules and the measurements come
// from ./chart-rules.js. Whatever a reader typed is put on the sheet as text nodes only (textContent), never as markup.
import { el, svg, mm, r2, INK, PX } from './pack-sheets.js';
import { sheetSize, clean, parseList, parseRoutine, days, DAY_NAMES, titled, roughWidth, fitPt, gridPlan, starsPlan, cardPlan, sheetsOf,
    timetableCells, accentOf, starPath, borderMarks, pathPlan, CAPS } from './chart-rules.js';

const SANS = "'Anek Bangla', 'Noto Sans Bengali', system-ui, sans-serif";
const SERIF = "'Noto Serif Bengali', 'Noto Serif', Georgia, serif";
const GRAY = '#4D5A63';

let ctx = null;
/** the width of a line of text in mm, measured in the browser; a rough count where there is no canvas */
const measure = (family, weight) => (text, pt) => {
    try {
        ctx ??= document.createElement('canvas').getContext('2d');
        ctx.font = `${weight} ${pt}pt ${family}`;
        return ctx.measureText(text).width / PX;
    } catch (e) {
        return roughWidth(text, pt, weight >= 600);
    }
};
/** one line of text, as large as fits in `maxMm` (between minPt and maxPt) */
function line(text, cls, maxMm, maxPt, minPt, { serif = false, weight = 800 } = {}) {
    const e = el('div', `chp-line ${cls}`, text);
    e.style.fontSize = `${fitPt(text, maxMm, maxPt, minPt, measure(serif ? SERIF : SANS, weight))}pt`;
    return e;
}
/**
 * A name or a label word that may be long: on one line while it stays at `onePt` or larger there, otherwise on two lines
 * at the size that lets the longest word and the whole text fit (a word with no space in it may break). Never cut off.
 */
function lineOrTwo(text, cls, maxMm, maxPt, minPt, onePt, { serif = false, weight = 800 } = {}) {
    const m = measure(serif ? SERIF : SANS, weight);
    if (fitPt(text, maxMm, maxPt, minPt, m) >= onePt && m(text, onePt) <= maxMm) return line(text, cls, maxMm, maxPt, minPt, { serif, weight });
    const e = el('div', `chp-line chp-two-lines ${cls}`, text);
    const widest = text.split(' ').reduce((a, w) => (m(w, 10) > m(a, 10) ? w : a), '');
    const pt = Math.min(fitPt(text, maxMm * 1.7, maxPt, minPt, m), text.includes(' ') ? Math.max(minPt, fitPt(widest, maxMm, maxPt, minPt, m)) : maxPt);
    e.style.fontSize = `${Math.min(pt, onePt)}pt`;
    return e;
}

// ---------- small drawings: basic shapes only ----------
const ICON = {
    sun: (g) => g.append(svg('circle', { cx: 12, cy: 12, r: 4.6 }), svg('path', { d: 'M12 2.5v3M12 18.5v3M2.5 12h3M18.5 12h3M5.3 5.3l2.1 2.1M16.6 16.6l2.1 2.1M5.3 18.7l2.1-2.1M16.6 7.4l2.1-2.1' })),
    moon: (g) => g.append(svg('path', { d: 'M20 13.6A8.5 8.5 0 1 1 10.4 4a6.6 6.6 0 0 0 9.6 9.6z' })),
    star: (g) => g.append(svg('path', { d: starPath(12, 12.6, 9.5) })),
    book: (g) => g.append(svg('path', { d: 'M12 6.5C10 5 6.5 4.6 3 5v13.5c3.5-.4 7 0 9 1.5 2-1.5 5.5-1.9 9-1.5V5c-3.5-.4-7 0-9 1.5zM12 6.5V20' })),
    bed: (g) => g.append(svg('path', { d: 'M3 5.5V19M3 15.5h18V19M21 15.5v-2.8a2.7 2.7 0 0 0-2.7-2.7H10.5v5.5' }), svg('circle', { cx: 6.8, cy: 12, r: 1.9 })),
    clock: (g) => g.append(svg('circle', { cx: 12, cy: 12, r: 9 }), svg('path', { d: 'M12 6.8V12l3.6 2.2' })),
};
function icon(name, size, color = INK) {
    const s = svg('svg', { viewBox: '0 0 24 24', width: mm(size), height: mm(size), class: 'chp-icon', fill: 'none', stroke: color, 'stroke-width': 1.5, 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'aria-hidden': 'true' });
    ICON[name]?.(s);
    return s;
}
/** the thing a child marks: a box, a circle or a star, `s` mm across */
function mark(kind, s, color = INK) {
    const g = svg('svg', { viewBox: '0 0 20 20', width: mm(r2(s)), height: mm(r2(s)), class: 'chp-mark', 'aria-hidden': 'true' });
    const a = { fill: '#fff', stroke: color, 'stroke-width': r2(Math.min(1.6, Math.max(0.7, 12 / s))), 'stroke-linejoin': 'round' };
    if (kind === 'star') g.append(svg('path', { d: starPath(10, 10.6, 9), ...a }));
    else if (kind === 'circle') g.append(svg('circle', { cx: 10, cy: 10, r: 8, ...a }));
    else g.append(svg('rect', { x: 2.5, y: 2.5, width: 15, height: 15, rx: 1.6, ...a }));
    return g;
}

/** the border of a certificate or a sign, w x h mm, in one of four styles; all rules, stars, dots and triangles */
function frame(style, w, h, acc) {
    const s = svg('svg', { viewBox: `0 0 ${r2(w)} ${r2(h)}`, width: mm(r2(w)), height: mm(r2(h)), class: 'chp-frame', 'aria-hidden': 'true' });
    const rect = (inset, sw, color = INK) => svg('rect', { x: inset, y: inset, width: r2(w - 2 * inset), height: r2(h - 2 * inset), fill: 'none', stroke: color, 'stroke-width': sw });
    if (style === 'stars') {
        s.append(rect(9.5, 0.6));
        for (const [x, y] of borderMarks(w, h, 4.6, 11)) s.append(svg('path', { d: starPath(x, y + 0.2, 2.9), fill: acc }));
    } else if (style === 'dots') {
        s.append(rect(1.2, 0.6), rect(8.4, 0.6));
        borderMarks(w, h, 4.8, 5.4).forEach(([x, y], i) => s.append(svg('circle', { cx: r2(x), cy: r2(y), r: 1.25, fill: (i >> 1) % 2 ? acc : '#fff', stroke: acc, 'stroke-width': 0.45 })));
    } else if (style === 'ribbons') {
        // a string of pennants along the top and the bottom, a double rule down the sides
        const n = Math.round((w - 8) / 11);
        const step = (w - 8) / n;
        for (let i = 0; i < n; i++) {
            const x = 4 + i * step;
            const fill = i % 2 ? '#fff' : acc;
            s.append(svg('path', { d: `M${r2(x)} 3.4h${r2(step)}l${r2(-step / 2)} 7.6z`, fill, stroke: acc, 'stroke-width': 0.5, 'stroke-linejoin': 'round' }),
                svg('path', { d: `M${r2(x)} ${r2(h - 3.4)}h${r2(step)}l${r2(-step / 2)} -7.6z`, fill, stroke: acc, 'stroke-width': 0.5, 'stroke-linejoin': 'round' }));
        }
        s.append(svg('path', { d: `M4 3.4V${r2(h - 3.4)}M${r2(w - 4)} 3.4V${r2(h - 3.4)}`, stroke: acc, 'stroke-width': 1.2 }),
            svg('path', { d: `M6.4 11V${r2(h - 11)}M${r2(w - 6.4)} 11V${r2(h - 11)}`, stroke: INK, 'stroke-width': 0.45 }));
    } else {
        s.append(rect(2.4, 1.8, acc), rect(5.6, 0.5), rect(9, 0.5));
        for (const [x, y] of [[7.3, 7.3], [w - 7.3, 7.3], [7.3, h - 7.3], [w - 7.3, h - 7.3]]) {
            s.append(svg('rect', { x: r2(x - 2.4), y: r2(y - 2.4), width: 4.8, height: 4.8, fill: acc, transform: `rotate(45 ${r2(x)} ${r2(y)})` }));
        }
    }
    return s;
}
/** a short band of the same four styles, for a bookmark: w x h mm */
function band(style, w, h, acc) {
    const s = svg('svg', { viewBox: `0 0 ${r2(w)} ${r2(h)}`, width: mm(r2(w)), height: mm(r2(h)), class: 'chp-band', 'aria-hidden': 'true' });
    if (style === 'stars') {
        for (let i = 0; i < 3; i++) s.append(svg('path', { d: starPath(w * (i + 1) / 4, h / 2 + 0.3, Math.min(h / 2 - 0.8, w / 9)), fill: i === 1 ? acc : '#fff', stroke: acc, 'stroke-width': 0.5, 'stroke-linejoin': 'round' }));
    } else if (style === 'dots') {
        const n = 7;
        for (let j = 0; j < 2; j++) for (let i = 0; i < n - j; i++) s.append(svg('circle', { cx: r2(w * (i + 0.5 + j / 2) / n), cy: r2(h * (j ? 0.7 : 0.3)), r: 1.3, fill: (i + j) % 2 ? '#fff' : acc, stroke: acc, 'stroke-width': 0.45 }));
    } else if (style === 'ribbons') {
        const n = 5;
        for (let i = 0; i < n; i++) s.append(svg('path', { d: `M${r2(w * i / n)} 1h${r2(w / n)}l${r2(-w / n / 2)} ${r2(h - 2)}z`, fill: i % 2 ? '#fff' : acc, stroke: acc, 'stroke-width': 0.5, 'stroke-linejoin': 'round' }));
    } else {
        for (let i = 0; i < 4; i++) s.append(svg('path', { d: `M1 ${r2(1 + (h - 2) * i / 3)}H${r2(w - 1)}`, stroke: i % 3 ? INK : acc, 'stroke-width': i % 3 ? 0.45 : 1.3 }));
    }
    return s;
}
/** a certificate's seal: a scalloped circle with a star and two ribbon tails */
function seal(size, acc) {
    const s = svg('svg', { viewBox: '0 0 40 48', width: mm(size), height: mm(r2(size * 1.2)), class: 'chp-seal', 'aria-hidden': 'true' });
    s.append(svg('path', { d: 'M13 28l-5 18 6.5-3.5L18 47l3-14zM27 28l5 18-6.5-3.5L22 47l-3-14z', fill: '#fff', stroke: acc, 'stroke-width': 0.9, 'stroke-linejoin': 'round' }));
    let d = '';
    for (let i = 0; i < 16; i++) {
        const a = i * Math.PI / 8;
        const b = a + Math.PI / 16;
        const c = a + Math.PI / 8;
        d += `${i ? '' : `M${r2(20 + 15 * Math.cos(a))} ${r2(18 + 15 * Math.sin(a))}`}Q${r2(20 + 18.6 * Math.cos(b))} ${r2(18 + 18.6 * Math.sin(b))} ${r2(20 + 15 * Math.cos(c))} ${r2(18 + 15 * Math.sin(c))}`;
    }
    s.append(svg('path', { d: d + 'Z', fill: '#fff', stroke: acc, 'stroke-width': 0.9, 'stroke-linejoin': 'round' }),
        svg('circle', { cx: 20, cy: 18, r: 11.4, fill: 'none', stroke: acc, 'stroke-width': 0.5 }),
        svg('path', { d: starPath(20, 18.5, 7.2), fill: acc }));
    return s;
}

// ---------- the parts of a sheet ----------
function sheet(paper, landscape, acc) {
    const [W, H] = sheetSize(paper, landscape);
    const p = el('div', 'pkp-page chp');
    p.style.width = mm(W);
    p.style.height = mm(H);
    p.style.setProperty('--acc', acc);
    return { p, W, H };
}
const credit = (p) => { p.append(el('footer', 'pkp-credit', 'hatpakha.com')); return p; };

/** a chart's head: an optional small picture, the title as large as fits, a rule in the accent; 19 mm tall */
function head(p, W, title, { pic = null, acc = INK, max = 27 } = {}) {
    const hd = el('header', 'chp-head');
    if (pic) hd.append(icon(pic, 12, acc));
    hd.append(line(title, 'chp-title', W - (pic ? 34 : 4), max, 13, { serif: true, weight: 700 }));
    if (pic) hd.append(icon(pic, 12, acc));
    p.append(hd);
    return 19;
}
/** a row's label in `room` mm across and a row `rowH` mm tall: [size in pt, lines], from `maxPt` down to 6pt */
function labelFit(text, room, rowH, maxPt, m) {
    const widest = text.split(' ').reduce((a, w) => (m(w, 10) > m(a, 10) ? w : a), '');
    for (let pt = maxPt; pt > 6; pt -= 0.5) {
        const lines = Math.max(1, Math.floor((rowH - 1) / (pt * 0.3528 * 1.12)));
        const fits = lines === 1 ? m(text, pt) <= room : m(text, pt) <= room * lines * 0.8 && m(widest, pt) <= room;
        if (fits) return [pt, lines];
    }
    return [6, Math.max(1, Math.floor((rowH - 1) / (6 * 0.3528 * 1.12)))];
}
/** "Name ______  Week of ______": a label and what was typed, or a line to write on; 11 mm tall */
function fills(p, list) {
    const row = el('div', 'chp-fills');
    for (const [label, value, grow = 1] of list) {
        const s = el('span', 'chp-fill');
        s.style.flexGrow = String(grow);
        if (label) s.append(el('b', '', label));
        if (label && value !== null) s.append(value ? el('em', '', value) : el('i'));   // null: the words alone, with no line after them
        row.append(s);
    }
    p.append(row);
    return 11;
}

/**
 * A table: `cols` across (strings), `rows` down ({ label, time, pic } or a string), and in every square a mark to fill
 * in (box, circle, star), nothing (room to write), or the typed word of `texts[row][col]`.
 */
function table(p, W, room, { corner = '', cols, rows, cell = 'box', texts = null, headW = null, maxRow = 30, times = false, acc = INK, tallHead = false }) {
    W -= 0.6;   // the outer rule's own width
    const sans = measure(SANS, 800);
    // a heading that does not fit on one line at a readable size is set on two, in a taller heading row
    const colW = gridPlan({ W, room, cols: cols.length, rows: rows.length, headW, maxRow }).colW - 3;
    const wraps = cols.map((c) => c.includes(' ') && sans(c, 9.5) > colW);
    const plan = gridPlan({ W, room, cols: cols.length, rows: rows.length, headW, maxRow, headH: tallHead || wraps.some(Boolean) ? 17 : 11 });
    const g = el('div', 'chp-grid');
    g.style.gridTemplateColumns = `${r2(plan.headW)}mm repeat(${cols.length}, ${r2(plan.colW)}mm)`;
    g.style.gridTemplateRows = `${plan.headH}mm repeat(${rows.length}, ${r2(plan.rowH)}mm)`;
    g.style.setProperty('--pt', `${plan.pt}pt`);
    const cornerCell = el('div', 'chp-th chp-corner', corner);
    g.append(cornerCell);
    cols.forEach((c, i) => {
        const th = el('div', 'chp-th', c);
        const max = plan.colW > 24 ? 12 : 10.5;
        if (wraps[i]) {
            // two lines: small enough for the longest word, and for the whole heading in a little under two widths
            const widest = c.split(' ').reduce((a, w) => (sans(w, 10) > sans(a, 10) ? w : a), '');
            th.style.fontSize = `${Math.max(6, Math.min(fitPt(widest, colW, max, 6, sans), fitPt(c, colW * 1.7, max, 6, sans)))}pt`;
        } else th.style.fontSize = `${fitPt(c, colW, max, 6, sans)}pt`;
        g.append(th);
    });
    rows.forEach((row, r) => {
        const data = typeof row === 'string' ? { label: row } : row;
        const rh = el('div', 'chp-rh');
        if (times) rh.append(el('span', 'chp-time', data.time || ''));
        if (data.pic) rh.append(icon(data.pic, Math.min(8.5, plan.rowH - 3), INK));
        const lab = el('span', 'chp-rl', data.label || '');
        const room2 = plan.headW - (times ? 21 : 0) - (data.pic ? 11 : 0) - 5;
        // one line if it fits; otherwise as many lines as the row is tall, at the largest size where every word and the
        // whole label fit (lines break at spaces, so a little of each line is lost); nothing typed is cut off
        if (data.label) {
            const [pt, lines] = labelFit(data.label, room2, plan.rowH, plan.pt, sans);
            lab.style.fontSize = `${pt}pt`;
            lab.style.webkitLineClamp = String(lines);
        }
        rh.append(lab);
        g.append(rh);
        cols.forEach((_, c) => {
            const td = el('div', 'chp-td');
            const word = texts?.[r]?.[c];
            if (word) {
                const t = el('span', 'chp-word', word);
                t.style.fontSize = `${fitPt(word, (plan.colW - 2.5) * (plan.rowH >= 12 ? 1.9 : 1), 12, 6, measure(SANS, 600))}pt`;
                td.append(t);
            } else if (!texts && cell !== 'blank') td.append(mark(cell, plan.mark, cell === 'box' ? INK : acc));
            g.append(td);
        });
    });
    p.append(g);
    return plan.height;
}
/** a box with a label and room to write, or the typed words: "My reward" */
function noteBox(p, label, value, h = 17) {
    const b = el('div', 'chp-note');
    b.style.height = mm(h);
    b.append(el('b', '', label));
    if (value) b.append(el('em', '', value));
    p.append(b);
    return h + 4;
}
const blanks = (n) => Array(n).fill('');
let cuts = 0;   // the typed lines of this print that were too long and lost their end (makeSheets says so on the page)
const list = (text, max, len) => { const l = parseList(text, { max, len }); cuts += l.cut; return l; };
const left = (n, what) => (n > 0 ? [`${n} more ${n === 1 ? 'line' : 'lines'} left out: ${what}.`] : []);

// ---------- the sheets, one function for each kind of page ----------
// Each takes the page's fields as typed (st), the paper and the accent, and returns
// { landscape, pages: [[what it is, a function that draws it], ...], notes: [what was left out], count: "7 days, 4 tasks" }.
const KINDS = {
    reward(st, paper, acc) {
        const name = clean(st.name, 22);
        const goal = clean(st.goal, 64);
        const reward = clean(st.reward, 64);
        const kind = ['stars', 'sticker', 'week', 'reading', 'class'].includes(st.chart) ? st.chart : 'stars';
        const one = (label, count, draw, notes = []) => ({ landscape: false, notes, count, pages: [[label, () => {
            const { p, W, H } = sheet(paper, false, acc);
            const used = head(p, W, titled(name, kind === 'reading' ? 'Reading Chart' : kind === 'class' ? 'Class Reward Chart' : kind === 'sticker' ? 'Sticker Chart' : kind === 'week' ? 'Reward Chart' : 'Star Chart'), { pic: 'star', acc });
            draw(p, W, H, used);
            noteBox(p, kind === 'class' ? 'When we reach our goal' : 'When my chart is full', reward);
            return credit(p);
        }]] });
        if (kind === 'week') {
            const shape = ['star', 'circle', 'box'].includes(st.mark) ? st.mark : 'star';
            const tasks = list(st.tasks, ...CAPS.reward.tasks);
            const rows = tasks.items.length ? tasks.items : blanks(4);
            const cols = days(st.days);
            return one('Weekly reward chart', `${cols.length} days, ${rows.length} ${tasks.items.length ? 'goals' : 'empty rows'}`, (p, W, H, used) => {
                used += fills(p, [['I am working on', goal, 3], ['Week of', '', 2]]);
                table(p, W, H - used - 34, { corner: 'My goals', cols, rows, cell: shape, acc });
            }, left(tasks.left, 'six goals fit on a weekly chart'));
        }
        if (kind === 'reading') {
            return one('Reading reward chart, 20 books', '20 books to write down, a star for each', (p, W, H, used) => {
                used += fills(p, [['My reading goal', goal]]);
                const rowH = Math.min(19, (H - used - 36) / 10);
                const box = el('div', 'chp-read');
                box.style.gridAutoRows = mm(r2(rowH));
                for (let i = 0; i < 20; i++) {
                    const n = i % 2 ? 10 + (i + 1) / 2 : i / 2 + 1;   // 1 to 10 down the left, 11 to 20 down the right
                    const row = el('div', 'chp-read-row');
                    row.append(el('b', '', String(n)), el('i'), mark('star', Math.min(11, rowH - 4), acc));
                    box.append(row);
                }
                p.append(box);
            });
        }
        if (kind === 'class') {
            const kids = list(st.kids, ...CAPS.reward.kids);
            const rows = kids.items.length ? kids.items : blanks(20);
            return one('Classroom reward chart', `${rows.length} ${kids.items.length ? 'names' : 'empty rows'}, 10 boxes each`, (p, W, H, used) => {
                used += fills(p, [['Our goal', goal]]);
                table(p, W, H - used - 34, { corner: 'Name', cols: Array.from({ length: 10 }, (_, i) => String(i + 1)), rows, cell: 'box', headW: 58, maxRow: 13, acc });
            }, left(kids.left, 'thirty names fit on a page'));
        }
        const n = [10, 20, 30].includes(+st.count) ? +st.count : 20;
        const shape = kind === 'sticker' ? 'box' : 'star';
        return one(kind === 'sticker' ? `Sticker chart, ${n} boxes` : `Star chart, ${n} stars`, `${n} ${shape === 'box' ? 'boxes for stickers' : 'stars to color'}`, (p, W, H, used) => {
            used += fills(p, [['I am working on', goal]]);
            const plan = starsPlan(n, W, H - used - 40);
            const box = el('div', 'chp-stars');
            box.style.width = mm(r2(plan.width));
            box.style.gridTemplateColumns = `repeat(${plan.perRow}, ${r2(plan.cell)}mm)`;
            box.style.gridAutoRows = mm(r2(plan.cell));
            for (let i = 1; i <= n; i++) {
                const c = el('div', 'chp-star');
                c.append(mark(shape, plan.size, shape === 'box' ? INK : acc), el('span', '', String(i)));
                c.style.fontSize = `${plan.cell > 30 ? 12 : 10}pt`;
                box.append(c);
            }
            const mid = el('div', 'chp-mid');
            mid.append(box);
            p.append(mid);
        });
    },

    potty(st, paper, acc) {
        const name = clean(st.name, 22);
        const reward = clean(st.reward, 64);
        const cols7 = days(st.days);
        const shape = ['star', 'circle', 'box'].includes(st.mark) ? st.mark : 'box';
        const steps = list(st.steps, ...CAPS.potty.steps);
        const tries = st.layout === 'tries';
        if (st.layout === 'path') {
            return { landscape: false, notes: [], count: '20 circles for stickers, and a star at the end',
                pages: [['Sticker path, 20 steps', () => {
                    const { p, W, H } = sheet(paper, false, acc);
                    let used = head(p, W, titled(name, 'Potty Chart'), { acc });
                    used += fills(p, [['A sticker in a circle each time. Follow the path to the star!', null]]);
                    const plan = pathPlan(20, W, H - used - 34);
                    const s = svg('svg', { viewBox: `0 0 ${r2(W)} ${r2(plan.height)}`, width: mm(W), height: mm(r2(plan.height)), class: 'chp-path', 'aria-hidden': 'true' });
                    // the road: straight along a row, a half circle round to the next one, then down to the star
                    const pitch = plan.pts[5][1] - plan.pts[0][1];
                    let d = `M${r2(plan.pts[0][0])} ${r2(plan.pts[0][1])}`;
                    for (let row = 0; row < plan.rows; row++) {
                        const end = plan.pts[row * 5 + 4];
                        d += `L${r2(end[0])} ${r2(end[1])}`;
                        if (row < plan.rows - 1) d += `A${r2(W / 10 - 5)} ${r2(pitch / 2)} 0 0 ${row % 2 ? 0 : 1} ${r2(end[0])} ${r2(end[1] + pitch)}`;
                    }
                    d += `Q${r2(plan.last[0])} ${r2(plan.star[1])} ${r2(plan.star[0])} ${r2(plan.star[1])}`;
                    s.append(svg('path', { d, fill: 'none', stroke: '#D5D9DC', 'stroke-width': 6, 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }));
                    plan.pts.forEach(([x, y], i) => s.append(
                        svg('circle', { cx: r2(x), cy: r2(y), r: r2(plan.r), fill: '#fff', stroke: INK, 'stroke-width': 0.8 }),
                        svg('text', { x: r2(x), y: r2(y + 2.6), 'text-anchor': 'middle', 'font-size': 7.5, 'font-weight': 800, 'font-family': SANS, fill: '#A9B0B5' }, String(i + 1))));
                    s.append(svg('path', { d: starPath(plan.star[0], plan.star[1] + 1, plan.starR), fill: '#fff', stroke: acc, 'stroke-width': 1.1, 'stroke-linejoin': 'round' }));
                    p.append(s);
                    noteBox(p, 'At the star', reward);
                    return credit(p);
                }]] };
        }
        const n = [4, 6, 8].includes(+st.tries) ? +st.tries : 6;
        const cols = tries ? Array.from({ length: n }, (_, i) => String(i + 1)) : (steps.items.length ? steps.items : blanks(4));
        return { landscape: false, notes: tries ? [] : left(steps.left, 'six steps fit across the page'),
            count: tries ? `7 days, ${n} boxes a day` : `7 days, ${cols.length} ${steps.items.length ? 'steps' : 'empty columns'}`,
            pages: [['Potty chart for one week', () => {
                const { p, W, H } = sheet(paper, false, acc);
                let used = head(p, W, titled(name, 'Potty Chart'), { acc });
                used += fills(p, [['Week of', '', 2], [tries ? 'Mark a box each time' : 'Mark each step as it is done', null, 3]]);
                table(p, W, H - used - 34, { corner: 'Day', cols, rows: cols7.map((d) => DAY_NAMES[d]), cell: shape, acc, headW: tries ? 40 : 38, maxRow: 26 });
                noteBox(p, 'Something to look forward to', reward);
                return credit(p);
            }]] };
    },

    routine(st, paper, acc) {
        const name = clean(st.name, 22);
        const parts = [['morning', 'Morning Routine', 'sun'], ['after', 'After-School Routine', 'book'], ['bed', 'Bedtime Routine', 'moon']];
        const tick = st.ticks === 'week5' ? days('mon5') : st.ticks === 'week7' ? days('mon7') : ['Done'];
        const pics = st.pics !== false;
        const notes = [];
        const typed = parts.map(([key, title, pic]) => {
            const r = parseRoutine(st[key], 10);
            cuts += r.cut;
            notes.push(...left(r.left, `ten rows fit in the ${title.toLowerCase()}`));
            return { key, title, pic, rows: r.rows };
        });
        // a routine with rows prints; with nothing typed anywhere, the one chosen prints with empty rows to write on
        const any = typed.some((t) => t.rows.length);
        const want = typed.filter((t) => (st.which === 'all' ? (any ? t.rows.length : true) : t.key === (st.which || 'morning')));
        return { landscape: false, notes, count: want.map((t) => `${t.title.replace(' Routine', '').toLowerCase()}: ${t.rows.length || 'empty'} ${t.rows.length === 1 ? 'row' : 'rows'}`).join('; '),
            pages: want.map((t) => [t.title, () => {
                const { p, W, H } = sheet(paper, false, acc);
                let used = head(p, W, titled(name, t.title), { pic: pics ? t.pic : null, acc });
                const rows = t.rows.length ? t.rows.map((r) => ({ label: r.task, time: r.time, pic: pics ? r.icon : null })) : Array.from({ length: 8 }, () => ({ label: '' }));
                const times = !t.rows.length || t.rows.some((r) => r.time);   // an empty chart keeps the column, to write the times in
                if (tick.length > 1) used += fills(p, [['Week of', '', 1], ['', null, 2]]);
                else used += 4;
                const w = tick.length === 1 ? 26 : tick.length === 5 ? 15 : 12.5;
                table(p, W, H - used - 12, { corner: 'What I do', cols: tick, rows, cell: 'box', headW: W - w * tick.length, times, maxRow: 22, acc });
                return credit(p);
            }]) };
    },

    chore(st, paper, acc) {
        const name = clean(st.name, 22);
        const chores = list(st.chores, ...CAPS.chore.chores);
        const kids = list(st.kids, ...CAPS.chore.kids);
        const byKid = st.mode === 'kids';
        const rows = chores.items.length ? chores.items : blanks(8);
        const cols = byKid ? (kids.items.length ? kids.items : blanks(3)) : days(st.days);
        const note = clean(st.note, 64);
        return { landscape: false, notes: [...left(chores.left, 'ten chores fit on a page'), ...(byKid ? left(kids.left, 'six names fit across the page') : [])],
            count: `${rows.length} ${chores.items.length ? 'chores' : 'empty rows'}, ${byKid ? `${cols.length} ${kids.items.length ? 'children' : 'empty columns'}` : `${cols.length} days`}`,
            pages: [[byKid ? 'Chore chart by child' : 'Chore chart by day', () => {
                const { p, W, H } = sheet(paper, false, acc);
                let used = head(p, W, titled(name, 'Chore Chart'), { acc });
                used += fills(p, [['Week of', '', 1], ['', null, 2]]);
                table(p, W, H - used - 34, { corner: 'Chore', cols, rows, cell: 'box', acc, maxRow: 22 });
                noteBox(p, 'When the week is done', note);
                return credit(p);
            }]] };
    },

    behavior(st, paper, acc) {
        const name = clean(st.name, 22);
        const goals = list(st.goals, ...CAPS.behavior.goals);
        const periods = list(st.periods, ...CAPS.behavior.periods);
        const school = st.version === 'class';
        const shape = ['star', 'circle', 'box'].includes(st.mark) ? st.mark : 'box';
        const g = goals.items.length ? goals.items : blanks(school ? 3 : 5);
        const per = periods.items.length ? periods.items : blanks(6);
        const cols = school ? g.slice(0, 4) : days(st.days);
        const rows = school ? per : g;
        return { landscape: false, notes: [...left(goals.left, 'six goals fit on a page'), ...(school && goals.items.length > 4 ? ['The class version shows the first four goals across the page.'] : []), ...(school ? left(periods.left, 'nine periods fit on a page') : [])],
            count: school ? `${rows.length} periods, ${cols.length} goals` : `${cols.length} days, ${rows.length} ${goals.items.length ? 'goals' : 'empty rows'}`,
            pages: [[school ? 'Behavior chart for one school day' : 'Behavior chart for one week', () => {
                const { p, W, H } = sheet(paper, false, acc);
                let used = head(p, W, school ? 'My Day at School' : titled(name, 'Behavior Chart'), { acc });
                used += fills(p, school ? [['Name', name, 3], ['Date', '', 2]] : [['Week of', '', 1], ['', null, 2]]);
                table(p, W, H - used - 36, { corner: school ? 'Period' : 'My goals', cols, rows, cell: shape, acc, maxRow: 21, tallHead: school });
                noteBox(p, school ? 'A good thing I saw today' : 'What went well this week', '', 19);
                return credit(p);
            }]] };
    },

    planner(st, paper, acc) {
        const name = clean(st.name, 22);
        const parts = list(st.parts, ...CAPS.planner.parts);
        const rows = parts.items.length ? parts.items : blanks(3);
        const cols = days(st.days).map((d) => DAY_NAMES[d]);
        const extras = st.extras !== false;
        return { landscape: true, notes: left(parts.left, 'six rows fit on the planner'), count: `${cols.length} days, ${rows.length} ${parts.items.length ? 'rows' : 'empty rows'}${extras ? ', with a list and notes' : ''}`,
            pages: [['Weekly planner', () => {
                const { p, W, H } = sheet(paper, true, acc);
                let used = head(p, W, titled(name, 'Week'), { acc, max: 24 });
                used += fills(p, [['Week of', '', 1], ['This week I want to', '', 3]]);
                table(p, W, H - used - (extras ? 44 : 10), { corner: '', cols, rows, cell: 'blank', headW: 27, maxRow: 60, acc });
                if (extras) {
                    const two = el('div', 'chp-two');
                    for (const [label, boxes] of [['To do', true], ['Don’t forget', false]]) {
                        const b = el('div', 'chp-lines');
                        b.append(el('b', '', label));
                        for (let i = 0; i < 3; i++) { const l = el('i'); if (boxes) l.className = 'is-box'; b.append(l); }
                        two.append(b);
                    }
                    p.append(two);
                }
                return credit(p);
            }]] };
    },

    timetable(st, paper, acc) {
        const name = clean(st.name, 22);
        const cls = clean(st.cls, 18);
        const title = clean(st.title, 36) || 'Study Time Table';
        const periods = list(st.periods, ...CAPS.timetable.periods);
        const cols = periods.items.length ? periods.items : blanks(8);
        const d = days(st.days || 'mon6');
        const texts = timetableCells(st.subjects, d.length, cols.length);
        const any = texts.some((row) => row.some(Boolean));
        return { landscape: true, notes: left(periods.left, 'nine periods fit across the page'), count: `${d.length} days, ${cols.length} ${periods.items.length ? 'periods' : 'empty periods'}${any ? '' : ', boxes to write in'}`,
            pages: [['Time table', () => {
                const { p, W, H } = sheet(paper, true, acc);
                let used = head(p, W, title, { acc, max: 24 });
                used += fills(p, [['Name', name, 3], ['Class', cls, 2]]);
                table(p, W, H - used - 12, { corner: 'Day', cols, rows: d.map((x) => DAY_NAMES[x]), cell: 'blank', texts: any ? texts : null, headW: 30, maxRow: 30, acc, tallHead: true });
                return credit(p);
            }]] };
    },

    certificate(st, paper, acc) {
        const award = clean(st.award === 'own' ? st.own : st.award, 48) || 'Certificate of Achievement';
        const names = list(st.names, ...CAPS.certificate.names);
        const reason = clean(st.reason, 96);
        const date = clean(st.date, 28);
        const signer = clean(st.signer, 30) || 'Signature';
        const school = clean(st.school, 48);
        const style = st.border;
        const who = names.items.length ? names.items : [''];
        return { landscape: true, notes: left(names.left, 'forty certificates in one print'), count: names.items.length > 1 ? `${who.length} certificates, one for each name` : 'One certificate',
            pages: who.map((name) => [name ? `Certificate for ${name}` : 'Certificate with a line for the name', () => {
                const { p, W, H } = sheet(paper, true, acc);
                p.classList.add('chp-cert');
                p.append(frame(style, W, H - 6, acc));
                const b = el('div', 'chp-cert-in');
                b.style.height = mm(H - 6);
                const inner = W - 44;
                if (school) b.append(line(school, 'chp-school', inner, 12, 8, { weight: 700 }));
                b.append(line(award, 'chp-award', inner, 42, 14, { serif: true, weight: 700 }), el('div', 'chp-kick', 'is presented to'));
                b.append(name ? line(name, 'chp-who', inner - 20, 40, 16, { serif: true, weight: 700 }) : el('div', 'chp-who is-blank'));
                const why = el('div', 'chp-why');
                if (reason) why.textContent = reason;
                else why.append(el('span', '', 'for'), el('i'));
                b.append(why);
                const foot = el('div', 'chp-cert-foot');
                const cell = (value, label) => { const c = el('div', 'chp-sign'); c.append(el('em', '', value || ' '), el('b', '', label)); return c; };
                foot.append(cell(date, 'Date'), seal(24, acc), cell('', signer));
                b.append(foot);
                p.append(b);
                return credit(p);
            }]) };
    },

    sign(st, paper, acc) {
        const which = ['first', 'last', 'both'].includes(st.which) ? st.which : 'first';
        const grade = clean(st.grade === 'own' ? st.own : st.grade, 26);
        const name = clean(st.name, 26);
        const date = clean(st.date, 28);
        const year = clean(st.year, 24);
        const age = clean(st.age, 3);
        const grow = clean(st.grow, 36);
        const teacher = clean(st.teacher, 30);
        // one sign, w x h mm: the border, whose day it is, the grade as large as fits, then the lines to fill in
        const one = (last, w, h, small) => {
            const box = el('div', 'chp-signbox');
            box.style.width = mm(w);
            box.style.height = mm(h);
            box.append(frame(st.border, w, h, acc));
            const b = el('div', `chp-sign-in${small ? ' is-small' : ''}`);
            const inner = w - 40;
            const top = el('div', 'chp-sign-top');
            top.append(line(name ? titled(name, '').trim() : 'My', 'chp-my', inner, small ? 20 : name ? 30 : 26, 12, { serif: true, weight: 700 }),
                line(last ? 'LAST DAY OF' : 'FIRST DAY OF', 'chp-first', inner, small ? 34 : 50, 20, { weight: 800 }));
            b.append(top);
            b.append(grade ? line(grade, 'chp-grade', inner, small ? 54 : grade.length <= 6 ? 96 : 78, 22, { serif: true, weight: 700 }) : el('div', 'chp-grade is-blank'));
            if (year) b.append(line(year, 'chp-year', inner, small ? 15 : 20, 10, { weight: 700 }));
            const more = el('div', 'chp-sign-more');
            const row = (label, value, after = '') => {
                const r = el('div', 'chp-sign-row');
                const typed = value ? el('em', '', value) : el('i');
                if (value) {
                    // what was typed is as large as the room left beside the row's own words allows, so it never runs past the border
                    const words = measure(SANS, 600);
                    const pt = small ? 13 : 17;
                    const room = inner - words(label, pt) - (after ? words(after, pt) + 3 : 0) - 3 - 7;
                    typed.style.fontSize = `${fitPt(value, room, 21, 8, measure(SANS, 800))}pt`;
                }
                r.append(el('span', '', label), typed);
                if (after) r.append(el('span', '', after));
                more.append(r);
            };
            if (!small) {
                if (st.showAge !== false) row('I am', age, 'years old');
                if (st.showTeacher === true) row('My teacher is', teacher);
                if (st.showGrow !== false) row('When I grow up, I want to be', grow);
            }
            row('Date', which === 'both' ? '' : date);
            b.append(more);
            box.append(b);
            return box;
        };
        const what = which === 'both' ? 'First and last day signs' : `${which === 'last' ? 'Last' : 'First'} day sign`;
        return { landscape: false, notes: [], count: which === 'both' ? `First and last day of ${grade || 'school'}, two signs to cut apart` : `${which === 'last' ? 'Last' : 'First'} day of ${grade || 'school'}`,
            pages: [[what, () => {
                const { p, W, H } = sheet(paper, false, acc);
                p.classList.add('chp-signp');
                if (which === 'both') {
                    const h = (H - 8) / 2;
                    p.append(one(false, W, h, true), el('div', 'chp-cut'), one(true, W, h, true));
                } else p.append(one(which === 'last', W, H - 6, false));
                return credit(p);
            }]] };
    },

    nametags(st, paper, acc) {
        const names = list(st.names, ...CAPS.nametags.names);
        const second = clean(st.second, 34);
        const key = st.per === '10' ? 'tags-10' : 'tags-8';
        const hello = st.style === 'hello';
        const sheets = sheetsOf(names.items, key === 'tags-10' ? 10 : 8);
        return { landscape: false, notes: left(names.left, '120 names in one print'), count: names.items.length ? `${names.items.length} name ${names.items.length === 1 ? 'tag' : 'tags'}, ${key === 'tags-10' ? 10 : 8} to a page` : `A page of ${key === 'tags-10' ? 10 : 8} blank tags`,
            pages: sheets.map((items, i) => [`Name tags${sheets.length > 1 ? `, sheet ${i + 1}` : ''}`, () => cards(paper, acc, key, items, (c, name, plan) => {
                c.classList.add('chp-tag', `is-${hello ? 'hello' : st.style === 'lines' ? 'lines' : 'plain'}`);
                if (hello) { const top = el('div', 'chp-hello'); top.append(el('b', '', 'HELLO'), el('span', '', 'my name is')); c.append(top); }
                const mid = el('div', 'chp-tag-mid');
                mid.append(name ? lineOrTwo(name, 'chp-tag-name', plan.w - 16, hello ? 30 : 34, 9, 16, { weight: 800 }) : el('div', 'chp-tag-name is-blank'));
                if (second) mid.append(line(second, 'chp-tag-second', plan.w - 14, 11, 7, { weight: 600 }));
                c.append(mid);
            })]) };
    },

    labels(st, paper, acc) {
        const words = list(st.words, ...CAPS.labels.words);
        const size = ['large', 'medium', 'small'].includes(st.size) ? st.size : 'medium';
        const key = `labels-${size}`;
        const per = { large: 5, medium: 12, small: 24 }[size];
        const sheets = sheetsOf(words.items, per);
        const caps = st.caps === true;
        return { landscape: false, notes: left(words.left, '120 labels in one print'), count: words.items.length ? `${words.items.length} ${words.items.length === 1 ? 'label' : 'labels'}, ${per} to a page` : `A page of ${per} blank labels`,
            pages: sheets.map((items, i) => [`Labels${sheets.length > 1 ? `, sheet ${i + 1}` : ''}`, () => cards(paper, acc, key, items, (c, word, plan) => {
                c.classList.add('chp-label', `is-${['plain', 'double', 'dashed', 'round'].includes(st.frame) ? st.frame : 'plain'}`);
                const text = word && caps ? word.toUpperCase() : word;
                const box = el('div', 'chp-label-in');
                if (text) box.append(lineOrTwo(text, 'chp-label-word', plan.w - 16, Math.min({ large: 60, medium: 30, small: 20 }[size], (plan.h - 10) * 1.9), 7.5, size === 'small' ? 11 : 14, { weight: 800 }));
                c.append(box);
            })]) };
    },

    booklabels(st, paper, acc) {
        const subjects = list(st.subjects, ...CAPS.booklabels.subjects);
        const key = st.per === '10' ? 'book-10' : 'book-8';
        const per = key === 'book-10' ? 10 : 8;
        const f = { name: clean(st.name, 30), cls: clean(st.cls, 10), section: clean(st.section, 8), roll: clean(st.roll, 8), school: clean(st.school, 44) };
        const sheets = sheetsOf(subjects.items, per, { fill: st.fill === true });
        return { landscape: false, notes: left(subjects.left, 'forty labels in one print'), count: subjects.items.length ? `${sheets.flat().length} labels, ${per} to a page` : `A page of ${per} labels with the subject left to write`,
            pages: sheets.map((items, i) => [`Book labels${sheets.length > 1 ? `, sheet ${i + 1}` : ''}`, () => cards(paper, acc, key, items, (c, subject, plan) => {
                c.classList.add('chp-book', `is-${['plain', 'double', 'dashed', 'round'].includes(st.frame) ? st.frame : 'double'}`);
                const box = el('div', 'chp-book-in');
                box.style.setProperty('--pt', plan.h < 56 ? '9.5pt' : '10.5pt');
                const row = (...pairs) => {
                    const r = el('div', 'chp-book-row');
                    for (const [label, value, grow] of pairs) {
                        const s = el('span', 'chp-fill');
                        s.style.flexGrow = String(grow ?? 1);
                        s.append(el('b', '', label), value ? el('em', '', value) : el('i'));
                        r.append(s);
                    }
                    box.append(r);
                };
                if (f.school) box.append(line(f.school, 'chp-book-school', plan.w - 16, 11, 7, { weight: 800 }));
                row(['Name', f.name]);
                row(['Subject', subject || '']);
                row(['Class', f.cls, 3], ['Section', f.section, 2], ['Roll No.', f.roll, 2]);
                if (!f.school) row(['School', '']);
                c.append(box);
            })]) };
    },

    bookmarks(st, paper, acc) {
        const names = list(st.names, ...CAPS.bookmarks.names);
        const text = clean(st.line, 70);
        const style = st.border;
        const sheets = sheetsOf(names.items, 4, { fill: true });
        return { landscape: false, notes: left(names.left, 'forty bookmarks in one print'), count: names.items.length ? `${sheets.flat().length} bookmarks, four to a page` : 'Four bookmarks with a line for the name',
            pages: sheets.map((items, i) => [`Bookmarks${sheets.length > 1 ? `, sheet ${i + 1}` : ''}`, () => cards(paper, acc, 'bookmarks', items, (c, name, plan) => {
                c.classList.add('chp-bm');
                const hole = el('div', 'chp-bm-hole');
                c.append(hole, band(style, plan.w - 10, 13, acc), el('div', 'chp-bm-kick', 'This book belongs to'));
                const mid = el('div', 'chp-bm-mid');
                if (name) {
                    const n = el('div', 'chp-bm-name', name);
                    n.style.fontSize = `${fitPt(name, plan.h - 122, 40, 8, measure(SERIF, 700))}pt`;   // down to 8pt, so a 40-letter name is whole
                    mid.append(n);
                } else mid.append(el('div', 'chp-bm-name is-blank'));
                c.append(mid);
                if (text) c.append(el('div', 'chp-bm-line', text));
                else { const lines = el('div', 'chp-bm-read'); lines.append(el('b', '', 'Books I have read')); for (let k = 0; k < 5; k++) lines.append(el('i')); c.append(lines); }
                c.append(band(style, plan.w - 10, 13, acc));
            }, { maxH: 196 })]) };
    },
};

/** a sheet of cards to cut out: light dashed cut lines, `draw(card, item, plan)` fills each one (item is null on a blank) */
function cards(paper, acc, key, items, draw, { maxH = null } = {}) {
    const { p, W, H } = sheet(paper, false, acc);
    const plan = cardPlan(key, W, H, { maxH });
    const g = el('div', 'chp-cards');
    g.style.gridTemplateColumns = `repeat(${plan.cols}, ${r2(plan.w)}mm)`;
    g.style.gridAutoRows = mm(r2(plan.h));
    for (const item of items) {
        const c = el('div', 'chp-card');
        draw(c, item, plan);
        g.append(c);
    }
    p.append(g);
    return credit(p);
}

/** What to print for a page of this kind with these fields: see KINDS. An unknown accent or paper falls back to plain. */
export function makeSheets(kind, st, paper) {
    cuts = 0;
    const made = KINDS[kind](st, paper === 'a4' ? 'a4' : 'letter', accentOf(st.accent));
    if (cuts) made.notes = [...made.notes, `${cuts} long ${cuts === 1 ? 'line was' : 'lines were'} shortened to fit: look at the preview.`];
    return made;
}
export const KIND_NAMES = Object.keys(KINDS);
