// The maths worksheets: the drawing (rules in ./learn-math.js, the page's controls in ./learn-page.js, the printed look in
// resources/css/tools/learn.css and packs.css). Every sheet is built in millimetres as one SVG inside the activity packs'
// sheet frame (pack-sheets.js), black on white, in the site's fonts. A builder gets the page's settings and a seed and
// returns { pages: [[what it is, a function that draws it], ...], info }; the answer key is the same sheet drawn again
// from the same seed with the answers written in.
import { FONT, INK, el, svg, mm, r2 } from './pack-sheets.js';
import { SIZE } from './learn-size.js';
import { rng, shuffle, chunk, numberName, makeNames, NAME_RANGES, makeArith, makeCounts, makeBonds, makeCompare, makeBeforeAfter, makeMissing,
    multiples, makeSkipLines, makeTimes, timeText, handAngles, TABLE_RANGES, makeTableBlanks, shapeSet, shapePath, shapeById, makeFind } from './learn-math.js';

export { SIZE };
const GRAY = '#4D5A63';
const KEYINK = '#3b4750';
const MINUS = '−';
const clamp = (n, lo, hi) => Math.min(hi, Math.max(lo, Math.round(+n) || lo));

/** A worksheet's frame: what it is, its title, a name line, the line that says what to do, and the room left (mm). */
export function frame(paper, kick, title, { name = true, say = null } = {}) {
    const [W, H] = SIZE[paper].portrait;
    const p = el('div', 'pkp-page lnp-page');
    p.style.width = mm(W);
    p.style.height = mm(H);
    const head = el('header', 'pkp-head');
    const left = el('div', 'pkp-head-l');
    left.append(el('span', 'pkp-kick', kick), el('div', 'pkp-title', title));
    head.append(left);
    p.append(head);
    if (name) {
        const line = el('div', 'pkp-name');
        line.append(el('span', '', 'Name'), el('span', '', 'Date'));
        p.append(line);
    }
    if (say) p.append(el('p', 'pkp-say', say));
    const body = el('div', 'pkp-body');
    p.append(body, el('footer', 'pkp-credit', 'hatpakha.com'));
    const room = H - 18 - (name ? 10 : 0) - (say ? 9 : 0) - 8;
    const s = svg('svg', { viewBox: `0 0 ${W} ${room}`, width: mm(W), height: mm(room), class: 'lnp-svg' });
    body.append(s);
    return { p, body, s, W, room };
}

// ---------- small drawing helpers (all in mm) ----------
const text = (s, x, y, t, { size = 6, weight = 600, anchor = 'middle', fill = INK, mid = true, spacing = null } = {}) => {
    const a = { x: r2(x), y: r2(y), 'font-size': size, 'font-weight': weight, 'text-anchor': anchor, 'font-family': FONT, fill };
    if (mid) a.dy = '0.35em';
    if (spacing) a['letter-spacing'] = spacing;
    const e = svg('text', a, String(t));
    s.append(e);
    return e;
};
const line = (s, x1, y1, x2, y2, { w = 0.35, stroke = INK, dash = null, cap = 'butt' } = {}) => {
    const a = { x1: r2(x1), y1: r2(y1), x2: r2(x2), y2: r2(y2), stroke, 'stroke-width': w, 'stroke-linecap': cap };
    if (dash) a['stroke-dasharray'] = dash;
    s.append(svg('line', a));
};
const rect = (s, x, y, w, h, { sw = 0.4, fill = 'none', rx = 0, stroke = INK, dash = null } = {}) => {
    const a = { x: r2(x), y: r2(y), width: r2(w), height: r2(h), fill, stroke, 'stroke-width': sw, rx };
    if (dash) a['stroke-dasharray'] = dash;
    s.append(svg('rect', a));
};
const circle = (s, cx, cy, r, { sw = 0.4, fill = 'none', stroke = INK } = {}) => s.append(svg('circle', { cx: r2(cx), cy: r2(cy), r: r2(r), fill, stroke, 'stroke-width': sw }));
/** a shape given as path data in a 100 x 100 box, drawn `size` mm across with its top left at x, y */
const mark = (s, d, x, y, size, { sw = 0.45, fill = '#fff', dash = null } = {}) => {
    const a = { d, transform: `translate(${r2(x)} ${r2(y)}) scale(${r2(size / 100)})`, fill, stroke: INK, 'stroke-width': r2(sw * 100 / size), 'stroke-linejoin': 'round' };
    if (dash) a['stroke-dasharray'] = dash.map((n) => r2(n * 100 / size)).join(' ');
    s.append(svg('path', a));
};
const num = (s, i, x, y) => text(s, x, y, `${i + 1}.`, { size: 3.2, weight: 600, anchor: 'start', fill: GRAY });

// the things a child counts: plain outlines to color, each in a 100 x 100 box
const COUNTERS = [
    'M96 50 A46 46 0 1 1 4 50 A46 46 0 1 1 96 50 Z',
    'M50 6 L61.2 36.6 L93.7 37.8 L68.1 57.9 L77 89.2 L50 71 L23 89.2 L31.9 57.9 L6.3 37.8 L38.8 36.6 Z',
    'M50 88 C20 64 8 47 8 31 C8 17 19 8 30 8 C39 8 46 13 50 22 C54 13 61 8 70 8 C81 8 92 17 92 31 C92 47 80 64 50 88 Z',
    'M10 10 H90 V90 H10 Z',
    'M50 8 L94 88 L6 88 Z',
    'M50 4 L90 50 L50 96 L10 50 Z',
];

/**
 * One or more different sheets and, when asked, their answer keys after them. make(rand) gives a sheet's numbers;
 * draw(f, data, key) draws them into the frame f.
 */
function series(st, ctx, { kick, title, say, sayKey = 'The answers are written in.', make, draw, key = true, label = 'Sheet' }) {
    const n = clamp(st.pages ?? 1, 1, 10);
    // D471: in a full pack the sheets of every kind are numbered in one run (ctx.from sheets came before these), so
    // "Answer key 7" is the key of sheet 7 whatever kind of sheet it is
    const from = Number.isInteger(ctx.from) ? ctx.from : null;
    const no = (i) => (from !== null ? ` ${from + i + 1}` : n > 1 ? ` ${i + 1}` : '');
    const one = (i, isKey) => () => {
        const f = frame(ctx.paper, isKey ? 'Answer key' : kick, title + no(i), { name: !isKey, say: isKey ? sayKey : say });
        draw(f, make(rng(ctx.seed + i * 7919)), isKey);
        return f.p;
    };
    const pages = [];
    for (let i = 0; i < n; i++) pages.push([`${label}${no(i)}`, one(i, false)]);
    const keys = key && st.answers !== false;
    if (keys) for (let i = 0; i < n; i++) pages.push([`Answer key${no(i)}`, one(i, true)]);
    return { pages, sheets: n, keys };
}
const tell = (r, what) => ({ ...r, info: `${r.sheets} ${r.sheets === 1 ? 'sheet' : 'different sheets'} of ${what}${r.keys ? `, and ${r.sheets === 1 ? 'its answer key' : 'their answer keys'}` : ''}. Black and white.` });

// ---------- addition and subtraction ----------
function drawArith(f, list, key, layout) {
    const { s, W, room } = f;
    if (layout === 'vertical') {
        const cols = 4;
        const rows = Math.ceil(list.length / cols);
        const cw = W / cols;
        const ch = Math.min(room / rows, 47);
        list.forEach((q, i) => {
            const x0 = (i % cols) * cw;
            const y0 = Math.floor(i / cols) * ch;
            const right = x0 + cw / 2 + 11;
            num(s, i, x0 + 3, y0 + 6);
            const o = { size: 9, weight: 700, anchor: 'end', spacing: 1.2 };
            text(s, right, y0 + 12, q.a, o);
            text(s, right, y0 + 24, q.b, o);
            text(s, right - 26, y0 + 24, q.op === 'add' ? '+' : MINUS, { size: 9, weight: 700 });
            line(s, right - 31, y0 + 30.5, right + 2, y0 + 30.5, { w: 0.6 });
            if (key) text(s, right, y0 + 38, q.answer, { ...o, fill: KEYINK });
        });
        return;
    }
    const rows = Math.ceil(list.length / 2);
    const cw = W / 2;
    const rh = Math.min(room / rows, 21);
    list.forEach((q, i) => {
        const x0 = Math.floor(i / rows) * cw + 4;
        const y = (i % rows + 0.5) * rh;
        num(s, i, x0, y);
        const o = { size: 8, weight: 700, anchor: 'end' };
        text(s, x0 + 26, y, q.a, o);
        text(s, x0 + 33, y, q.op === 'add' ? '+' : MINUS, { size: 8, weight: 700 });
        text(s, x0 + 50, y, q.b, o);
        text(s, x0 + 57, y, '=', { size: 8, weight: 700 });
        line(s, x0 + 63, y + 4, x0 + 85, y + 4, { w: 0.5 });
        if (key) text(s, x0 + 74, y - 0.5, q.answer, { size: 8, weight: 800, fill: KEYINK });
    });
}
const RANGE_WORDS = { 5: 'within 5', 10: 'within 10', 20: 'within 20', 100: 'within 100' };
function arith(st, ctx, op = ctx.cfg.op) {
    const range = [5, 10, 20, 100].includes(+st.range) ? +st.range : 10;
    const regroup = range === 100 ? (st.regroup ?? 'mixed') : 'mixed';
    const layout = st.layout === 'vertical' ? 'vertical' : 'horizontal';
    const word = op === 'add' ? 'Addition' : 'Subtraction';
    const how = range === 100 ? { no: op === 'add' ? ', no regrouping' : ', no borrowing', yes: op === 'add' ? ', with regrouping' : ', with borrowing', mixed: '' }[regroup] : '';
    return tell(series(st, ctx, {
        kick: `${word} ${RANGE_WORDS[range]}${how}`, title: word,
        say: op === 'add' ? 'Add. Write each answer on the line.' : 'Subtract. Write each answer on the line.',
        make: (rand) => makeArith({ op, range, regroup, count: 20 }, rand),
        draw: (f, list, key) => drawArith(f, list, key, layout),
    }), `20 ${op === 'add' ? 'addition' : 'subtraction'} problems ${RANGE_WORDS[range]}${how}`);
}

// ---------- counting ----------
function tenFrames(s, x, y, n, c, { dots = true, fill = KEYINK } = {}) {
    const frames = n > 10 ? 2 : 1;
    for (let k = 0; k < frames; k++) {
        const top = y + k * (2 * c + 3);
        rect(s, x, top, 5 * c, 2 * c, { sw: 0.7 });
        for (let i = 1; i < 5; i++) line(s, x + i * c, top, x + i * c, top + 2 * c);
        line(s, x, top + c, x + 5 * c, top + c);
        const here = Math.min(Math.max(n - k * 10, 0), 10);
        if (dots) for (let i = 0; i < here; i++) circle(s, x + (i % 5 + 0.5) * c, top + (Math.floor(i / 5) + 0.5) * c, c * 0.33, { fill, stroke: fill, sw: 0 });
    }
    return frames * 2 * c + (frames - 1) * 3;
}
function drawCount(f, nums, key, mode, max) {
    const { s, W, room } = f;
    const gap = 4;
    const rows = Math.ceil(nums.length / 2);
    const bw = (W - gap) / 2;
    const bh = Math.min((room - (rows - 1) * gap) / rows, 50);
    nums.forEach((n, i) => {
        const x0 = (i % 2) * (bw + gap);
        const y0 = Math.floor(i / 2) * (bh + gap);
        rect(s, x0, y0, bw, bh, { rx: 2, sw: 0.5 });
        const cy = y0 + bh / 2;
        const box = 17;
        if (mode === 'fill') {
            // the number, and empty frames to draw the dots in
            text(s, x0 + 16, cy, n, { size: 15, weight: 800 });
            const c = max > 10 ? 9 : 10;
            const h = (max > 10 ? 2 : 1) * 2 * c + (max > 10 ? 3 : 0);
            tenFrames(s, x0 + bw - 5 * c - 6, cy - h / 2, key ? n : (max > 10 ? 20 : 10), c, { dots: key });
            return;
        }
        rect(s, x0 + bw - box - 5, cy - box / 2, box, box, { rx: 1.5, sw: 0.7 });
        if (key) text(s, x0 + bw - box / 2 - 5, cy, n, { size: 9, weight: 800, fill: KEYINK });
        const area = bw - box - 14;
        if (mode === 'frames') {
            const c = max > 10 ? 9 : 10;
            const h = (n > 10 ? 2 : 1) * 2 * c + (n > 10 ? 3 : 0);
            tenFrames(s, x0 + 5 + (area - 5 * c) / 2, cy - h / 2, n, c);
            return;
        }
        const per = 5;
        const lines = Math.ceil(n / per);
        const pitch = Math.min(area / per, (bh - 6) / Math.max(lines, max > 10 ? 4 : 2));
        const size = pitch * 0.8;
        const top = cy - lines * pitch / 2;
        for (let k = 0; k < n; k++) {
            const inRow = Math.min(per, n - Math.floor(k / per) * per);
            const left = x0 + 5 + (area - inRow * pitch) / 2;
            mark(s, COUNTERS[i % COUNTERS.length], left + (k % per) * pitch + (pitch - size) / 2, top + Math.floor(k / per) * pitch + (pitch - size) / 2, size);
        }
    });
}
function counting(st, ctx) {
    const max = +st.range === 20 ? 20 : 10;
    const mode = ['shapes', 'frames', 'fill'].includes(st.type) ? st.type : 'shapes';
    const title = { shapes: 'Count and Write', frames: 'Ten Frames', fill: 'Fill the Ten Frame' }[mode];
    const say = { shapes: 'Count the shapes in each box. Write the number in the small square.', frames: 'How many dots? Write the number in the small square.', fill: 'Draw dots in the frame to show the number.' }[mode];
    return tell(series(st, ctx, {
        kick: `Counting 1 to ${max}`, title, say,
        make: (rand) => makeCounts({ min: 1, max, count: 8 }, rand),
        draw: (f, nums, key) => drawCount(f, nums, key, mode, max),
    }), `${{ shapes: 'shapes to count', frames: 'ten frames to read', fill: 'ten frames to fill' }[mode]}, numbers 1 to ${max}`);
}

// ---------- number bonds, more and less ----------
function drawBonds(f, list, key) {
    const { s, W, room } = f;
    const cols = 3;
    const rows = Math.ceil(list.length / cols);
    const cw = W / cols;
    const ch = Math.min(room / rows, 52);
    list.forEach((b, i) => {
        const cx = (i % cols + 0.5) * cw;
        const y0 = Math.floor(i / cols) * ch;
        const r = 8.5;
        const top = [cx, y0 + 12];
        const parts = [[cx - 16, y0 + 37], [cx + 16, y0 + 37]];
        for (const [px, py] of parts) line(s, top[0], top[1], px, py, { w: 0.5 });
        circle(s, top[0], top[1], r, { fill: '#fff', sw: 0.6 });
        text(s, top[0], top[1], b.whole, { size: 8, weight: 800 });
        parts.forEach(([px, py], k) => {
            circle(s, px, py, r, { fill: '#fff', sw: 0.6 });
            const hidden = (k === 0 ? 'a' : 'b') === b.hide;
            const v = k === 0 ? b.a : b.b;
            if (!hidden) text(s, px, py, v, { size: 8, weight: 800 });
            else if (key) text(s, px, py, v, { size: 8, weight: 800, fill: KEYINK });
        });
        if (key) line(s, parts[b.hide === 'a' ? 0 : 1][0] - 5, y0 + 47.5, parts[b.hide === 'a' ? 0 : 1][0] + 5, y0 + 47.5, { w: 0.5, stroke: KEYINK });
    });
}
function bonds(st, ctx, whole = +st.whole || 10) {
    const w = [5, 10, 20].includes(whole) ? whole : 10;
    return tell(series(st, ctx, {
        kick: `Number bonds to ${w}`, title: 'Number Bonds',
        say: `The two bottom numbers together make ${w}. Write the missing number.`,
        make: (rand) => makeBonds({ whole: w, count: 12 }, rand),
        draw: drawBonds,
    }), `12 number bonds to ${w}`);
}
function drawCompare(f, list, key, mode) {
    const { s, W, room } = f;
    if (mode === 'numbers') {
        const rows = Math.ceil(list.length / 2);
        const cw = W / 2;
        const rh = Math.min(room / rows, 25);
        list.forEach((q, i) => {
            const cx = (Math.floor(i / rows) + 0.5) * cw;
            const y = (i % rows + 0.5) * rh;
            num(s, i, cx - 42, y);
            text(s, cx - 20, y, q.a, { size: 10, weight: 800 });
            circle(s, cx, y, 7, { sw: 0.6 });
            text(s, cx + 20, y, q.b, { size: 10, weight: 800 });
            if (key) text(s, cx, y, q.sign, { size: 9, weight: 800, fill: KEYINK });
        });
        return;
    }
    const rh = Math.min(room / list.length, 41);
    const bw = (W - 22) / 2;
    list.forEach((q, i) => {
        const y0 = i * rh;
        num(s, i, 0, y0 + rh / 2);
        [q.a, q.b].forEach((n, k) => {
            const x0 = 8 + k * (bw + 14);
            const right = mode === 'more' ? n === Math.max(q.a, q.b) : n === Math.min(q.a, q.b);
            rect(s, x0, y0 + 2, bw, rh - 6, { rx: 2, sw: key && right ? 1.6 : 0.5 });
            const pitch = Math.min((bw - 8) / 5, (rh - 12) / 2);
            const lines = Math.ceil(n / 5);
            const top = y0 + 2 + (rh - 6 - lines * pitch) / 2;
            for (let d = 0; d < n; d++) {
                const inRow = Math.min(5, n - Math.floor(d / 5) * 5);
                const left = x0 + (bw - inRow * pitch) / 2;
                mark(s, COUNTERS[i % COUNTERS.length], left + (d % 5) * pitch + pitch * 0.12, top + Math.floor(d / 5) * pitch + pitch * 0.12, pitch * 0.76);
            }
        });
    });
}
function compare(st, ctx, mode = st.type) {
    const m = ['more', 'fewer', 'numbers'].includes(mode) ? mode : 'more';
    const max = +st.range === 20 && m === 'numbers' ? 20 : 10;
    return tell(series(st, ctx, {
        kick: m === 'numbers' ? `Comparing numbers to ${max}` : 'More and less', title: m === 'numbers' ? 'Greater, Less or Equal' : m === 'more' ? 'Which Has More?' : 'Which Has Fewer?',
        say: m === 'numbers' ? 'Write >, < or = in each circle.' : m === 'more' ? 'Count each group. Circle the box that has more.' : 'Count each group. Circle the box that has fewer.',
        sayKey: m === 'numbers' ? 'The signs are written in.' : 'The right box has the heavy border.',
        make: (rand) => makeCompare({ min: m === 'numbers' ? 0 : 1, max, count: m === 'numbers' ? 16 : 5, equal: m === 'numbers' }, rand),
        draw: (f, list, key) => drawCompare(f, list, key, m),
    }), m === 'numbers' ? `16 pairs of numbers to compare, up to ${max}` : '5 pairs of groups to compare');
}

// ---------- before, after, between ----------
function drawBefore(f, list, key) {
    const { s, W, room } = f;
    const rows = Math.ceil(list.length / 2);
    const cw = W / 2;
    const rh = Math.min(room / rows, 26);
    const b = 17;
    const gap = 3;
    list.forEach((q, i) => {
        const col = Math.floor(i / rows);
        const y = (i % rows + 0.5) * rh;
        num(s, i, col * cw + 6, y);
        const total = 3 * b + 2 * gap;
        const left = col * cw + (cw - total) / 2 + 4;
        // a two-number row sits where its numbers would be among three
        const shift = q.full.length === 2 ? (q.type === 'before' ? 0 : b + gap) : 0;
        q.full.forEach((n, k) => {
            const x = left + shift + k * (b + gap);
            rect(s, x, y - b / 2, b, b, { rx: 1.5, sw: q.blank[k] ? 0.8 : 0.4 });
            if (!q.blank[k]) text(s, x + b / 2, y, n, { size: 8, weight: 800 });
            else if (key) text(s, x + b / 2, y, n, { size: 8, weight: 800, fill: KEYINK });
        });
    });
}
function beforeAfter(st, ctx) {
    const type = ['before', 'after', 'between', 'both', 'mixed'].includes(st.type) ? st.type : 'mixed';
    const max = [10, 20, 50, 100].includes(+st.range) ? +st.range : 20;
    const title = { before: 'What Comes Before?', after: 'What Comes After?', between: 'What Comes Between?', both: 'Before and After', mixed: 'Before, After, Between' }[type];
    return tell(series(st, ctx, {
        kick: `Numbers 1 to ${max}`, title,
        say: 'The numbers are in counting order. Write the missing number in each empty box.',
        make: (rand) => makeBeforeAfter({ type, max, count: 16 }, rand),
        draw: drawBefore,
    }), `16 rows of ${{ before: '"what comes before"', after: '"what comes after"', between: '"what comes between"', both: 'before and after', mixed: 'before, after and between' }[type]}, numbers up to ${max}`);
}

// ---------- hundred chart ----------
function drawHundred(f, { to, hide = new Set(), shade = new Set(), empty = false }, key) {
    const { s, W, room } = f;
    const rows = to / 10;
    const c = Math.min(W / 10, (room - 2) / rows, 19);
    const ch = Math.min((room - 2) / rows, c * 1.3);   // a cell may be taller than wide, so the chart uses the page
    const x0 = (W - 10 * c) / 2;
    for (let n = 1; n <= to; n++) {
        const x = x0 + ((n - 1) % 10) * c;
        const y = 1 + Math.floor((n - 1) / 10) * ch;
        const gone = empty || hide.has(n);
        rect(s, x, y, c, ch, { sw: 0.4, fill: shade.has(n) ? '#d3d8db' : 'none' });
        if (!gone) text(s, x + c / 2, y + ch / 2, n, { size: c * (n > 99 ? 0.36 : 0.42), weight: 700 });
        else if (key) text(s, x + c / 2, y + ch / 2, n, { size: c * (n > 99 ? 0.36 : 0.42), weight: 800, fill: KEYINK });
    }
    rect(s, x0, 1, 10 * c, rows * ch, { sw: 0.9 });
}
function hundred(st, ctx) {
    const to = +st.to === 120 ? 120 : 100;
    const type = ['full', 'blank', 'missing', 'skip2', 'skip5', 'skip10'].includes(st.type) ? st.type : 'full';
    const name = to === 100 ? 'Hundred Chart' : '120 Chart';
    const one = (kick, title, say, data, opts = {}) => () => {
        const f = frame(ctx.paper, kick, title, { name: opts.name !== false, say });
        drawHundred(f, { to, ...data }, opts.key === true);
        return f.p;
    };
    if (type === 'full') return { pages: [[name, one(`Numbers 1 to ${to}`, name, null, {})]], info: `The numbers 1 to ${to} in rows of ten. Black and white.` };
    if (type === 'blank') return { pages: [[`Blank ${name.toLowerCase()}`, one(`Numbers 1 to ${to}`, `Blank ${name}`, `Write the numbers from 1 to ${to}, ten in each row.`, { empty: true })]], info: `${to} empty squares in rows of ten, to write the numbers in.` };
    if (type === 'missing') {
        return tell(series(st, ctx, {
            kick: `Numbers 1 to ${to}`, title: 'Missing Numbers', say: 'Some numbers are missing. Write them in the empty squares.',
            make: (rand) => new Set(makeMissing({ to, share: 0.3 }, rand)),
            draw: (f, hide, key) => drawHundred(f, { to, hide }, key),
        }), `a ${name.toLowerCase()} with ${Math.round(to * 0.3)} numbers missing`);
    }
    const by = +type.slice(4);
    const shade = new Set(multiples(by, to));
    const pages = [[`Count by ${by}s`, one(`Skip counting by ${by}s`, `Count by ${by}s`, `Start at ${by} and count by ${by}s. Color every number you land on.`, {})]];
    if (st.answers !== false) pages.push(['Answer key', one('Answer key', `Count by ${by}s`, `Every ${by === 2 ? 'second' : by === 5 ? 'fifth' : 'tenth'} number is shaded.`, { shade }, { name: false })]);
    return { pages, info: `A ${name.toLowerCase()} to color while counting by ${by}s${st.answers !== false ? ', and the shaded answer' : ''}.` };
}

// ---------- telling time ----------
function clockFace(s, cx, cy, R, time, hands) {
    circle(s, cx, cy, R, { sw: 0.9, fill: '#fff' });
    for (let i = 0; i < 60; i++) {
        const a = i * 6 * Math.PI / 180;
        const five = i % 5 === 0;
        const r1 = R * (five ? 0.88 : 0.93);
        line(s, cx + r1 * Math.sin(a), cy - r1 * Math.cos(a), cx + R * 0.985 * Math.sin(a), cy - R * 0.985 * Math.cos(a), { w: five ? 0.5 : 0.25 });
    }
    for (let h = 1; h <= 12; h++) {
        const a = h * 30 * Math.PI / 180;
        text(s, cx + R * 0.74 * Math.sin(a), cy - R * 0.74 * Math.cos(a), h, { size: R * 0.2, weight: 700 });
    }
    if (hands) {
        const { hour, minute } = handAngles(time);
        const hand = (deg, len, w) => {
            const a = deg * Math.PI / 180;
            line(s, cx, cy, cx + R * len * Math.sin(a), cy - R * len * Math.cos(a), { w, cap: 'round', stroke: hands === 'key' ? KEYINK : INK });
        };
        hand(minute, 0.57, 0.8);   // both hands stop short of the numbers, so no number is covered
        hand(hour, 0.38, 1.5);
    }
    circle(s, cx, cy, 1.1, { fill: INK, sw: 0 });
}
function drawClocks(f, times, key, type) {
    const { s, W, room } = f;
    const cols = 3;
    const rows = Math.ceil(times.length / cols);
    const cw = W / cols;
    const ch = Math.min(room / rows, 70);
    const R = Math.min(cw / 2 - 6, (ch - 19) / 2);
    times.forEach((t, i) => {
        const cx = (i % cols + 0.5) * cw;
        const y0 = Math.floor(i / cols) * ch;
        const cy = y0 + R + 2;
        const by = cy + R + 8.5;
        if (type === 'draw') {
            clockFace(s, cx, cy, R, t, key ? 'key' : null);
            rect(s, cx - 13, by - 5, 26, 10, { rx: 2, sw: 0.6 });
            text(s, cx, by, timeText(t), { size: 7, weight: 800 });
        } else {
            clockFace(s, cx, cy, R, t, 'ink');
            line(s, cx - 15, by + 4, cx - 2.5, by + 4, { w: 0.5 });
            text(s, cx, by, ':', { size: 7, weight: 800 });
            line(s, cx + 2.5, by + 4, cx + 15, by + 4, { w: 0.5 });
            if (key) {
                text(s, cx - 8.7, by - 0.4, t.h, { size: 7, weight: 800, fill: KEYINK });
                text(s, cx + 8.7, by - 0.4, String(t.m).padStart(2, '0'), { size: 7, weight: 800, fill: KEYINK });
            }
        }
    });
}
const TIME_WORDS = { hour: 'to the hour', half: 'to the half hour', quarter: 'to the quarter hour', five: 'to five minutes' };
function clock(st, ctx) {
    const level = st.level in TIME_WORDS ? st.level : 'hour';
    const type = st.type === 'draw' ? 'draw' : 'read';
    return tell(series(st, ctx, {
        kick: `Telling time ${TIME_WORDS[level]}`, title: type === 'draw' ? 'Draw the Hands' : 'What Time Is It?',
        say: type === 'draw' ? 'Draw the hour hand (short) and the minute hand (long) to show each time.' : 'Look at the short hand, then the long hand. Write the time under each clock.',
        sayKey: type === 'draw' ? 'The hands are drawn in.' : 'The times are written in.',
        make: (rand) => makeTimes({ level, count: 9 }, rand),
        draw: (f, times, key) => drawClocks(f, times, key, type),
    }), `9 clocks ${TIME_WORDS[level]}, ${type === 'draw' ? 'to draw the hands on' : 'to read'}`);
}

// ---------- skip counting on number lines ----------
function drawSkip(f, lines, key) {
    const { s, W, room } = f;
    const rh = Math.min(room / lines.length, 35);
    lines.forEach((ln, i) => {
        const y0 = i * rh;
        const n = ln.values.length;
        const left = 12;
        const step = (W - 2 * left) / (n - 1);
        const ly = y0 + 16;
        text(s, 0, y0 + 4, `Count by ${ln.by}s`, { size: 3.6, weight: 800, anchor: 'start', fill: GRAY });
        line(s, 2, ly, W - 2, ly, { w: 0.6 });
        ln.values.forEach((v, k) => {
            const x = left + k * step;
            line(s, x, ly - 2, x, ly + 2, { w: 0.6 });
            if (k < n - 1) {
                s.append(svg('path', { d: `M${r2(x)} ${r2(ly - 2.5)} Q${r2(x + step / 2)} ${r2(ly - 12)} ${r2(x + step)} ${r2(ly - 2.5)}`, fill: 'none', stroke: GRAY, 'stroke-width': 0.35, 'stroke-dasharray': '1.2 1' }));
                text(s, x + step / 2, ly - 10, `+${ln.by}`, { size: 3, weight: 700, fill: GRAY });
            }
            const bw = Math.min(step - 3, 17);
            rect(s, x - bw / 2, ly + 4, bw, 11, { rx: 1.5, sw: ln.hidden[k] ? 0.8 : 0.4 });
            if (!ln.hidden[k]) text(s, x, ly + 9.5, v, { size: 6.5, weight: 800 });
            else if (key) text(s, x, ly + 9.5, v, { size: 6.5, weight: 800, fill: KEYINK });
        });
    });
}
function skip(st, ctx) {
    const by = st.by === 'mixed' ? 'mixed' : ([2, 5, 10].includes(+st.by) ? +st.by : 2);
    const blanks = st.blanks === 'most' ? 'most' : 'some';
    const what = by === 'mixed' ? '2s, 5s and 10s' : `${by}s`;
    return tell(series(st, ctx, {
        kick: `Skip counting by ${what}`, title: 'Skip Counting',
        say: 'Each hop is the same size. Write the missing numbers in the empty boxes.',
        make: (rand) => makeSkipLines({ by, count: 6, length: 8, blanks }, rand),
        draw: drawSkip,
    }), `6 number lines, counting by ${what}`);
}

// ---------- number names ----------
function drawNames(f, nums, key, type) {
    const { s, W, room } = f;
    if (type === 'match') {
        const rh = Math.min(room / nums.length, 21);
        const order = f.order;
        nums.forEach((n, i) => {
            const y = (i + 0.5) * rh;
            text(s, 34, y, n, { size: 9, weight: 800, anchor: 'end' });
            circle(s, 42, y, 1.1, { fill: INK, sw: 0 });
            circle(s, W - 82, y, 1.1, { fill: INK, sw: 0 });
            text(s, W - 76, y, numberName(order[i]), { size: 6.2, weight: 700, anchor: 'start' });
            if (key) line(s, 42, y, W - 82, (order.indexOf(n) + 0.5) * rh, { w: 0.5, stroke: KEYINK });
        });
        return;
    }
    const rows = Math.ceil(nums.length / 2);
    const cw = W / 2;
    const rh = Math.min(room / rows, 29);
    nums.forEach((n, i) => {
        const x0 = Math.floor(i / rows) * cw + 3;
        const y = (i % rows + 0.5) * rh;
        if (type === 'numeral') {
            text(s, x0, y, numberName(n), { size: 6.2, weight: 700, anchor: 'start' });
            rect(s, x0 + cw - 30, y - 7.5, 19, 15, { rx: 1.5, sw: 0.7 });
            if (key) text(s, x0 + cw - 20.5, y, n, { size: 8, weight: 800, fill: KEYINK });
        } else {
            text(s, x0 + 17, y, n, { size: 10, weight: 800, anchor: 'end' });
            line(s, x0 + 22, y + 4.5, x0 + cw - 9, y + 4.5, { w: 0.5 });
            if (key) text(s, x0 + 24, y - 0.3, numberName(n), { size: 6, weight: 700, anchor: 'start', fill: KEYINK });
        }
    });
}
function names(st, ctx) {
    const range = st.range in NAME_RANGES ? st.range : '1-20';
    const type = ['write', 'numeral', 'match', 'chart'].includes(st.type) ? st.type : 'write';
    const [lo, hi] = NAME_RANGES[range];
    if (type === 'chart') {
        const all = [];
        for (let n = lo; n <= hi; n++) all.push(n);
        const parts = chunk(all, 50);
        const pages = parts.map((part, i) => [`Number names ${part[0]} to ${part.at(-1)}`, () => {
            const f = frame(ctx.paper, 'Number names chart', `Number Names ${part[0]} to ${part.at(-1)}`, { name: false });
            const perCol = Math.ceil(part.length / 2);
            const rh = Math.min((f.room - 2) / perCol, 13);
            const size = Math.min(rh * 0.62, 7);
            part.forEach((n, k) => {
                const x0 = Math.floor(k / perCol) * (f.W / 2) + 6;
                const y = 1 + (k % perCol + 0.5) * rh;
                text(f.s, x0 + size * 1.9, y, n, { size, weight: 800, anchor: 'end' });
                text(f.s, x0 + size * 1.9 + 6, y, numberName(n), { size, weight: 600, anchor: 'start' });
                line(f.s, x0 - 2, y + rh / 2, x0 + f.W / 2 - 14, y + rh / 2, { w: 0.2, stroke: '#9aa3a9' });
            });
            return f.p;
        }]);
        return { pages, info: `The number names from ${lo} to ${hi} as a chart to keep, ${parts.length === 1 ? 'on one page' : 'on two pages'}.` };
    }
    const count = type === 'match' ? 10 : 14;
    return tell(series(st, ctx, {
        kick: `Number names ${lo} to ${hi}`, title: { write: 'Write the Number Name', numeral: 'Write the Number', match: 'Match the Number Names' }[type],
        say: { write: 'Write each number in words on the line.', numeral: 'Read the number name. Write the number in the box.', match: 'Draw a line from each number to its name.' }[type],
        sayKey: type === 'match' ? 'The lines are drawn in.' : 'The answers are written in.',
        make: (rand) => { const list = makeNames({ range, count }, rand); return { list, order: shuffle(list, rand) }; },
        draw: (f, d, key) => { f.order = d.order; drawNames(f, d.list, key, type); },
    }), `${count} numbers from ${lo} to ${hi} ${{ write: 'to write in words', numeral: 'to write in figures', match: 'to match with their names' }[type]}`);
}

// ---------- multiplication tables ----------
function drawTableGrid(f, n, { blank = new Set(), empty = false }, key) {
    const { s, W, room } = f;
    const c = Math.min(W / (n + 1), (room - 2) / (n + 1), 15.5);
    const ch = Math.min((room - 2) / (n + 1), c * 1.3);   // a cell may be taller than wide, so the chart uses the page
    const x0 = (W - (n + 1) * c) / 2;
    const size = c * (n > 12 ? 0.4 : 0.38);
    for (let r = 0; r <= n; r++) {
        for (let q = 0; q <= n; q++) {
            const x = x0 + q * c;
            const y = 1 + r * ch;
            const headCell = r === 0 || q === 0;
            rect(s, x, y, c, ch, { sw: 0.35, fill: headCell ? '#d3d8db' : 'none' });
            if (r === 0 && q === 0) text(s, x + c / 2, y + ch / 2, '×', { size, weight: 800 });
            else if (headCell) text(s, x + c / 2, y + ch / 2, r + q, { size, weight: 800 });
            else if (!(empty || blank.has(`${r}×${q}`))) text(s, x + c / 2, y + ch / 2, r * q, { size, weight: 600 });
            else if (key) text(s, x + c / 2, y + ch / 2, r * q, { size, weight: 800, fill: KEYINK });
        }
    }
    rect(s, x0, 1, (n + 1) * c, (n + 1) * ch, { sw: 0.9 });
}
function drawTableLists(f, tables, upTo, { blank = new Set(), empty = false, perRow, blockRows }, key) {
    const { s, W, room } = f;
    const bw = W / perRow;
    const bh = room / blockRows;
    const lh = Math.min((bh - 12) / upTo, 9.5);
    const size = Math.min(lh * 0.66, 5.2, (bw - 4) / 7.6);   // "20 × 10 = 200" has to sit inside its box
    tables.forEach((n, i) => {
        const x0 = (i % perRow) * bw + 2;
        const y0 = Math.floor(i / perRow) * bh + 1;
        const w = bw - 4;
        rect(s, x0, y0, w, 7 + upTo * lh + 2, { rx: 1.5, sw: 0.5 });
        rect(s, x0, y0, w, 7, { rx: 1.5, sw: 0.5, fill: '#d3d8db' });
        text(s, x0 + w / 2, y0 + 3.6, `Table of ${n}`, { size: Math.min(size, 4), weight: 800 });
        const cx = x0 + w / 2 - size * 0.35;   // the line is longer after the × than before it
        for (let k = 1; k <= upTo; k++) {
            const y = y0 + 8 + (k - 0.5) * lh;
            const o = { size, weight: 600 };
            text(s, cx - size * 1.55, y, n, { ...o, anchor: 'end' });
            text(s, cx - size * 1.05, y, '×', o);
            text(s, cx + size * 0.6, y, k, { ...o, anchor: 'end' });
            text(s, cx + size * 1.15, y, '=', o);
            const gone = empty || blank.has(`${n}×${k}`);
            if (!gone) text(s, cx + size * 3.5, y, n * k, { ...o, weight: 800, anchor: 'end' });
            else {
                line(s, cx + size * 1.7, y + size * 0.48, cx + size * 3.6, y + size * 0.48, { w: 0.35 });
                if (key) text(s, cx + size * 3.5, y - 0.2, n * k, { ...o, weight: 800, anchor: 'end', fill: KEYINK });
            }
        }
    });
}
function tables(st, ctx) {
    // the page decides between the square chart and the written-out tables, or leaves the choice to a control
    const style = (ctx.cfg.style ?? st.style) === 'lists' ? 'lists' : 'grid';
    const size = [10, 12, 20].includes(+st.size) ? +st.size : 12;
    const range = st.range in TABLE_RANGES ? st.range : (style === 'lists' && !ctx.cfg.style ? '1-12' : '2-20');
    const [from, to, upTo] = style === 'grid' ? [1, size, size] : TABLE_RANGES[range];
    const version = ['filled', 'blank', 'half'].includes(st.version) ? st.version : 'filled';
    const word = `${from} to ${to}`;
    const kick = style === 'grid' ? `Times tables 1 to ${to}` : `Tables ${word}`;
    const title = { filled: style === 'grid' ? 'Multiplication Chart' : 'Multiplication Tables', blank: 'Fill In the Tables', half: 'Finish the Tables' }[version];
    const say = version === 'filled' ? null : style === 'grid' ? 'Multiply the number at the left of a row by the number at the top. Write the answer where they meet.' : 'Write the answer at the end of each line.';
    const all = [];
    for (let n = from; n <= to; n++) all.push(n);
    const wide = all.length !== 12;   // twelve tables sit four across in three rows; any other number five across, ten to a page
    const parts = style === 'grid' ? [all] : chunk(all, wide ? 10 : 12);
    const layout = { perRow: wide ? 5 : 4, blockRows: wide ? 2 : 3 };
    const blankSet = () => (version === 'half' ? makeTableBlanks({ from, to, upTo }, rng(ctx.seed)) : new Set());
    const one = (part, i, key) => () => {
        const f = frame(ctx.paper, key ? 'Answer key' : kick, title + (parts.length > 1 ? ` (${i + 1} of ${parts.length})` : ''), { name: version !== 'filled' && !key, say: key ? 'The answers are written in.' : say });
        const data = { blank: blankSet(), empty: version === 'blank' };
        if (style === 'grid') drawTableGrid(f, to, data, key);
        else drawTableLists(f, part, upTo, { ...data, ...layout }, key);
        return f.p;
    };
    const pages = parts.map((part, i) => [parts.length > 1 ? `Tables ${part[0]} to ${part.at(-1)}` : title, one(part, i, false)]);
    const keys = version !== 'filled' && st.answers !== false;
    if (keys) parts.forEach((part, i) => pages.push([parts.length > 1 ? `Answer key ${i + 1}` : 'Answer key', one(part, i, true)]));
    const shape = style === 'grid' ? `a ${to} by ${to} multiplication chart` : `the tables of ${word}, each up to ${upTo} times`;
    return { pages, info: `${{ filled: 'Filled in:', blank: 'Empty, to fill in:', half: 'Half filled in:' }[version]} ${shape}${keys ? ', with the answer key' : ''}.` };
}

// ---------- shapes ----------
function drawShapes(f, list, key, type, bank) {
    const { s, W, room } = f;
    // six or fewer sit two across and fill the page; the sides sheet stays three across, so its two boxes have room
    const cols = list.length <= 6 ? 2 : list.length <= 9 || type === 'sides' ? 3 : 4;
    const rows = Math.ceil(list.length / cols);
    const bankH = bank ? 20 : 0;
    const cw = W / cols;
    const ch = Math.min((room - bankH) / rows, 100);
    const under = type === 'sides' ? 22 : 16;
    const size = Math.min(cw - 16, ch - under - 6);
    list.forEach((sh, i) => {
        const cx = (i % cols + 0.5) * cw;
        const y0 = Math.floor(i / cols) * ch;
        mark(s, shapePath(sh), cx - size / 2, y0 + 2, size, { sw: type === 'trace' ? 0.7 : 0.8, dash: type === 'trace' ? [2.2, 1.8] : null });
        const by = y0 + size + 6;
        if (type === 'trace' || type === 'chart') {
            text(s, cx, by + 3, sh.name, { size: 6.5, weight: 800 });
            if (type === 'chart') text(s, cx, by + 10.5, sh.sides === null ? 'two curves, one point' : sh.sides ? `${sh.sides} sides, ${sh.corners} corners` : 'no straight sides, no corners', { size: 3.6, weight: 600, fill: GRAY });
        } else if (type === 'name') {
            line(s, cx - 24, by + 7, cx + 24, by + 7, { w: 0.5 });
            if (key) text(s, cx, by + 2.5, sh.name, { size: 6, weight: 800, fill: KEYINK });
        } else {
            const part = (x, label, v) => {
                text(s, x - 3, by + 4, label, { size: 4.2, weight: 700, anchor: 'end' });
                rect(s, x, by - 1.5, 11, 11, { rx: 1.2, sw: 0.6 });
                if (key) text(s, x + 5.5, by + 4, v, { size: 6, weight: 800, fill: KEYINK });
            };
            part(cx - 15.5, 'Sides', sh.sides);
            part(cx + 18.5, 'Corners', sh.corners);
        }
    });
    if (bank) {
        const y = rows * ch + 3;
        rect(s, 0.5, y, W - 1, 14, { rx: 2, sw: 0.5, dash: '1.6 1.2' });
        text(s, 5, y + 7, 'WORD BOX', { size: 2.8, weight: 800, anchor: 'start', fill: GRAY, spacing: 0.5 });
        const words = [...list].map((sh) => sh.name).sort();
        const step = (W - 34) / words.length;
        words.forEach((w, k) => text(s, 30 + (k + 0.5) * step, y + 7, w, { size: Math.min(4.6, step / (w.length * 0.52)), weight: 700 }));
    }
}
/** One shape's own sheet: trace it, find it among other shapes, count its sides and corners (or draw it). */
function drawOneShape(f, sh, field, key) {
    const { s, W, room } = f;
    const d = shapePath(sh);
    const a = /^[aeiou]/.test(sh.name) ? 'an' : 'a';
    const head = (y, n, t) => { circle(s, 4, y, 3.4, { sw: 0.6 }); text(s, 4, y, n, { size: 4, weight: 800 }); text(s, 11, y, t, { size: 4.6, weight: 700, anchor: 'start' }); };
    // 1: the shape itself and dashed copies to trace
    head(5, 1, `This is ${a} ${sh.name}. Trace the ${sh.name}s.`);
    const big = Math.min(58, room * 0.27);
    mark(s, d, 6, 12, big, { sw: 1 });
    text(s, 6 + big / 2, 12 + big + 6, sh.name, { size: 7, weight: 800 });
    const small = big * 0.62;
    const gap = (W - big - 22 - 3 * small) / 3;
    for (let i = 0; i < 3; i++) mark(s, d, big + 22 + i * (small + gap), 12 + (big - small) / 2, small, { sw: 0.8, dash: [2.2, 1.8] });
    // 2: find it among the others
    const top2 = 12 + big + 17;
    head(top2, 2, `Find the ${sh.name}s. Color every ${sh.name}.`);
    const cols = 5;
    const rows = Math.ceil(field.length / cols);
    const bottomH = 44;
    const ch = Math.min((room - top2 - 8 - bottomH) / rows, 34);
    const cw = W / cols;
    const size = Math.min(ch - 5, cw - 10);
    field.forEach((id, i) => {
        const x = (i % cols) * cw + (cw - size) / 2;
        const y = top2 + 7 + Math.floor(i / cols) * ch + (ch - size) / 2;
        mark(s, shapePath(shapeById(id)), x, y, size, { sw: 0.7, fill: key && id === sh.id ? '#c3cace' : '#fff' });
    });
    // 3: count its sides and corners, or draw it
    const top3 = top2 + 7 + rows * ch + 8;
    const counts = sh.sides !== null;
    head(top3, 3, counts ? `Count. Then draw ${a} ${sh.name} of your own in the box.` : `Draw ${a} ${sh.name} of your own in the box.`);
    rect(s, W - 78, top3 + 6, 78, bottomH - 16, { rx: 2, sw: 0.6, dash: '1.6 1.2' });
    if (counts) {
        const row = (y, label, v) => {
            text(s, 11, y, `${a === 'an' ? 'An' : 'A'} ${sh.name} has`, { size: 5, weight: 600, anchor: 'start' });
            rect(s, 50, y - 5.5, 12, 11, { rx: 1.2, sw: 0.6 });
            text(s, 66, y, label, { size: 5, weight: 600, anchor: 'start' });
            if (key) text(s, 56, y, v, { size: 6.5, weight: 800, fill: KEYINK });
        };
        row(top3 + 13, sh.sides === 0 ? 'straight sides.' : 'sides.', sh.sides);
        row(top3 + 27, 'corners.', sh.corners);
    }
}
function shapes(st, ctx) {
    const sh = st.shape && st.shape !== 'all' ? shapeById(st.shape) : null;
    if (sh) {
        const Name = sh.name[0].toUpperCase() + sh.name.slice(1);
        return tell(series(st, ctx, {
            kick: 'Shapes', title: `The ${Name}`, say: null,
            sayKey: `Every ${sh.name} is shaded${sh.sides !== null ? ' and the numbers are written in' : ''}.`,
            make: (rand) => makeFind({ target: sh.id, count: 15 }, rand),
            draw: (f, field, key) => drawOneShape(f, sh, field, key),
        }), `the ${sh.name}: trace it, find it among other shapes${sh.sides !== null ? ', count its sides and corners' : ', draw it'}`);
    }
    const set = ['first', 'more', 'pre', 'all'].includes(st.set) ? st.set : 'pre';
    const type = ['name', 'trace', 'sides', 'chart'].includes(st.type) ? st.type : 'name';
    const list = shapeSet(set).filter((x) => type !== 'sides' || x.sides !== null);
    if (type === 'trace' || type === 'chart') {
        const title = type === 'trace' ? 'Trace the Shapes' : 'Shapes Chart';
        return { pages: [[title, () => {
            const f = frame(ctx.paper, `${list.length} flat shapes`, title, { name: type === 'trace', say: type === 'trace' ? 'Trace each shape along the dashes. Then say its name.' : null });
            drawShapes(f, list, false, type, false);
            return f.p;
        }]], info: type === 'trace' ? `${list.length} shapes in dashed lines to trace, each with its name.` : `${list.length} shapes with their names, sides and corners, as a chart to keep.` };
    }
    return tell(series(st, ctx, {
        kick: `${list.length} flat shapes`, title: type === 'name' ? 'Name the Shapes' : 'Sides and Corners',
        say: type === 'name' ? 'Write the name of each shape on the line. The word box will help.' : 'Count the straight sides and the corners of each shape. Write the numbers in the boxes.',
        make: (rand) => shuffle(list, rand),
        draw: (f, order, key) => drawShapes(f, order, key, type, type === 'name'),
    }), `${list.length} shapes ${type === 'name' ? 'to name' : 'with sides and corners to count'}`);
}

// ---------- the kindergarten set: one page, seven kinds of sheet ----------
function kinder(st, ctx) {
    const pick = {
        count10: () => counting({ ...st, type: 'shapes', range: 10 }, ctx),
        count20: () => counting({ ...st, type: 'shapes', range: 20 }, ctx),
        frames: () => counting({ ...st, type: 'frames', range: 10 }, ctx),
        bonds: () => bonds(st, ctx, 10),
        more: () => compare(st, ctx, 'more'),
        fewer: () => compare(st, ctx, 'fewer'),
        add: () => arith({ ...st, range: 10, layout: 'horizontal' }, ctx, 'add'),
        sub: () => arith({ ...st, range: 10, layout: 'horizontal' }, ctx, 'sub'),
    };
    return (pick[st.type] ?? pick.count10)();
}

export const BUILDERS = { kinder, counting, arith, tables, names, beforeAfter, hundred, clock, skip, shapes, bonds, compare };
