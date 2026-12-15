// D432/D433 Seating chart maker: the page (resources/views/printables/seating-chart-maker.blade.php). The rules are in
// ./seating.js; the chart's look in resources/css/tools/seating.css. One drawing serves the screen (on the mat, the desks are
// buttons to swap and lock), the room thumbnails and the printed sheet (direction.md §7.3): it is laid out in millimetres of
// the printed page and multiplied by k (pixels per millimetre) on screen. Site fonts on paper; the print waits for them.
// Classes (list, room, chart, locks, keep-apart pairs, picker round, groups) are kept in this browser only (h.store).
// Empty state (D433): no sample names. With no class list the chart is a room of numbered blank desks with a line to write on.
// User text only ever goes in through .textContent / .value.
import '../../css/tools/seating.css';
import { layout, place, blocks, parseNames, cleanLayout, fitLayout, assign, reconcile, cleanApart, makeGroups, pickNext, rng, newSeed, DESK_H } from './seating.js';

const KEY = 'hp.seating';
const MAX_CLASSES = 20;
// the page and its printable area: tools.js printOnly prints with an 11 mm margin; the chart prints sideways
export const PAPER = { letter: { name: 'US Letter', w: 279.4, h: 215.9 }, a4: { name: 'A4', w: 297, h: 210 } };
const MARGIN = 11;
const PT = 25.4 / 72;   // one point in mm
const M = 0.35;         // room units between the outer desks and the side walls
const VIEW_NOTE = {
    teacher: 'Teacher\'s view: the front of the room is at the bottom.',
    student: 'Students\' view: the front of the room is at the top.',
};
const LOCK = 'M6 10V7a6 6 0 0 1 12 0v3h1a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V11a1 1 0 0 1 1-1h1Zm2 0h8V7a4 4 0 0 0-8 0v3Z';
const SVG = 'http://www.w3.org/2000/svg';
// left and right in the form mean as the teacher sees the room, facing the class (the teacher's view as drawn);
// the layout keeps them as the students see it, so the form turns them round
const FLIP = { left: 'right', right: 'left' };
const flip = (v) => FLIP[v] ?? v;

const el = (tag, cls = '', text = null) => {
    const e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text !== null) e.textContent = text;
    return e;
};
const svgEl = (tag, attrs) => {
    const e = document.createElementNS(SVG, tag);
    for (const [k, v] of Object.entries(attrs)) e.setAttribute(k, String(v));
    return e;
};

// ---------- names: one size for the whole chart (direction.md §7.3) ----------
let measureCtx = null;
/** The width of text in Anek Bangla 600 at 1 unit of font size. */
function textWidth(t) {
    if (!measureCtx) {
        try { measureCtx = document.createElement('canvas').getContext('2d'); } catch (e) { measureCtx = null; }
    }
    if (!measureCtx) return t.length * 0.55;
    measureCtx.font = '600 100px "Anek Bangla", system-ui, sans-serif';
    return measureCtx.measureText(t).width / 100;
}
/** A name on one line, or on two at the space that makes the longer line shortest. */
function splits(name) {
    const out = [[name]];
    let best = null;
    for (let i = 1; i < name.length; i++) {
        if (name[i] !== ' ' && name[i - 1] !== '-') continue;
        const two = [name.slice(0, i).trim(), name.slice(i).trim()];
        if (!two[0] || !two[1]) continue;
        const w = Math.max(...two.map(textWidth));
        if (!best || w < best.w) best = { two, w };
    }
    if (best) out.push(best.two);
    return out;
}
/** The largest font size (in the units of w and h) at which every name fits a desk w wide and h high, and each name's lines at it. */
export function nameSize(names, w, h) {
    let size = Infinity;
    for (const n of names) {
        let best = 0;
        for (const lines of splits(n)) {
            const f = Math.min((w * 0.92) / Math.max(...lines.map(textWidth)), h / (lines.length * 1.12 + 0.1));
            best = Math.max(best, f);
        }
        size = Math.min(size, best);
    }
    return Number.isFinite(size) ? size : h / 2.4;
}
const linesAt = (name, size, w) => {
    const all = splits(name);
    return textWidth(name) * size <= w * 0.92 || all.length < 2 ? [name] : all[1];
};

/**
 * The chart's geometry in millimetres for a printable area aw x ah: the header band, the room box, the size of a desk unit
 * (s, so desks keep their 3:2 shape) and the spread of the furniture blocks (sx, sy) so the room uses all the width.
 */
export function geometry(room, aw, ah) {
    const top = 17;          // header band (13 mm) + the rule + a gap
    const foot = 6;          // the footnote and the credit
    const roomW = room.W + 2 * M;
    const roomH = room.H;
    const h = ah - top - foot;
    const s = Math.min(aw / roomW, h / roomH, 46);
    const sx = Math.min(aw / roomW, s * 1.9);
    const sy = Math.min(h / roomH, s * 1.5);
    const RW = roomW * sx;
    const RH = roomH * sy;
    return { s, sx, sy, x0: (aw - RW) / 2, y0: top + (h - RH) / 2, RW, RH, top, foot };
}

/**
 * Draw the chart.
 *  o.mode: 'paper' (millimetres), 'screen' (pixels, k per mm, desks are buttons) or 'thumb' (pixels, no words)
 *  o.c: the class; o.room: layout(); o.names: the class list ([] = no list yet); o.paper: 'letter' | 'a4'
 *  o.sel: the selected seat (screen)
 * Returns the printable area (the screen wraps it in a page with margins).
 */
export function drawChart(o) {
    const { c, room, mode } = o;
    const P = PAPER[o.paper] ?? PAPER.letter;
    // a little less than the printable area, so rounding never spills the chart onto a second page
    const aw = P.w - 2 * MARGIN - 1;
    const ah = P.h - 2 * MARGIN - 2;
    const k = mode === 'paper' ? 1 : o.k;
    const unit = mode === 'paper' ? 'mm' : 'px';
    const L = (mm) => `${+(mm * k).toFixed(3)}${unit}`;
    // on screen small words get a floor so they stay readable; on paper they keep their printed size
    const F = (mm, minPx) => (mode === 'screen' ? `${Math.max(minPx, mm * k).toFixed(2)}px` : L(mm));
    const line = (pt, minPx = 1) => (mode === 'paper' ? `${(pt * PT).toFixed(3)}mm` : `${Math.max(minPx, pt * PT * k).toFixed(2)}px`);
    const view = c.view === 'student' ? 'student' : 'teacher';
    const ink = !!c.ink;
    const blank = !o.names.length;
    const g = geometry(room, aw, ah);
    const { seatBlock, boxes } = blocks(room);

    const area = el('div', `sc-area sc-${mode}${ink ? ' sc-ink' : ''}`);
    area.style.cssText = `width:${L(aw)};height:${L(ah)};`;

    // the header band: the class name and period, and lines to write the date and the teacher's name
    if (mode !== 'thumb') {
        const head = el('div', 'sc-head');
        head.style.cssText = `height:${L(13)};border-bottom:${line(0.75)} solid #13212C;gap:${L(6)};`;
        const t = el('div', 'sc-title');
        const name = el('span', 'sc-name', c.name.trim() || 'Seating Chart');
        name.style.fontSize = F(20 * PT, 16);
        t.append(name);
        if (c.period.trim()) {
            const p = el('span', 'sc-period', c.period.trim());
            p.style.cssText = `font-size:${F(12 * PT, 12)};margin-left:${L(4)};`;
            t.append(p);
        }
        head.append(t);
        const fill = el('div', 'sc-fill');
        fill.style.cssText = `font-size:${F(9 * PT, 11)};gap:${L(6)};`;
        for (const [label, value, len] of [['Date', o.date ?? '', 38], ['Teacher', c.teacher.trim(), 46]]) {
            const f = el('span', 'sc-write');
            f.append(el('span', '', label));
            const v = el('span', 'sc-line' + (value ? ' is-set' : ''), value || null);
            v.style.cssText = `min-width:${L(value ? 0 : len)};border-bottom-width:${value ? 0 : line(0.5)};margin-left:${L(2)};`;
            f.append(v);
            fill.append(f);
        }
        head.append(fill);
        area.append(head);
    } else {
        const bar = el('div', 'sc-thumb-head');
        bar.style.cssText = `left:0;top:${L(3)};width:${L(70)};height:${L(6)};`;
        const rule = el('div', 'sc-thumb-rule');
        rule.style.cssText = `left:0;right:0;top:${L(13)};height:${Math.max(1, 0.75 * PT * k)}px;`;
        area.append(bar, rule);
    }

    // where a box of the room lands, in mm of the area: blocks are spread by (sx, sy), their insides keep the desk scale s
    const placeBox = (b) => place(b, room, view);
    const placedBlocks = boxes.map(placeBox);
    const at = (b, blockBox) => {
        const p = placeBox(b);
        const B = blockBox ?? p;
        const cx = g.x0 + (B.x + B.w / 2 + M) * g.sx;
        const cy = g.y0 + (B.y + B.h / 2) * g.sy;
        const left = cx - (B.w * g.s) / 2 + (p.x - B.x) * g.s;
        const top = cy - (B.h * g.s) / 2 + (p.y - B.y) * g.s;
        return { x: left, y: top, w: p.w * g.s, h: p.h * g.s };
    };
    const pos = (e, q) => { e.style.left = L(q.x); e.style.top = L(q.y); e.style.width = L(q.w); e.style.height = L(q.h); return e; };

    // the room: thin walls, the front wall thick, the door as an arc in it, "BOARD" along it
    const svg = svgEl('svg', { class: 'sc-walls', viewBox: `0 0 ${aw} ${ah}`, width: L(aw), height: L(ah), 'aria-hidden': 'true' });
    const X0 = g.x0;
    const X1 = g.x0 + g.RW;
    const Y0 = g.y0;
    const Y1 = g.y0 + g.RH;
    const frontY = view === 'teacher' ? Y1 : Y0;
    const backY = view === 'teacher' ? Y0 : Y1;
    const thin = mode === 'paper' ? 0.5 * PT : Math.max(0.5 * PT, 1 / k);
    const thick = mode === 'paper' ? 3 * PT : Math.max(3 * PT, 2.5 / k);
    svg.append(svgEl('path', { d: `M${X0} ${frontY}V${backY}H${X1}V${frontY}`, fill: 'none', stroke: '#4D5A63', 'stroke-width': thin }));
    const doorW = Math.min(0.85 * g.s, g.RW * 0.25);
    let wall = `M${X0} ${frontY}H${X1}`;
    let doorGap = null;
    if (room.door !== 'none') {
        // the door's side as drawn: the layout's left is on the left in the students' view and on the right in the teacher's
        const onLeft = (room.door === 'left') === (view === 'student');
        const a = onLeft ? X0 + 0.12 * g.s : X1 - 0.12 * g.s - doorW;
        const b = a + doorW;
        const hinge = onLeft ? a : b;
        const free = onLeft ? b : a;
        const dir = view === 'teacher' ? -1 : 1;   // into the room
        wall = `M${X0} ${frontY}H${a}M${b} ${frontY}H${X1}`;
        doorGap = { a, b, onLeft };
        svg.append(svgEl('path', { d: `M${hinge} ${frontY}V${frontY + dir * doorW}`, stroke: '#13212C', 'stroke-width': thin * 1.4, fill: 'none' }));
        const sweep = (onLeft ? 1 : 0) ^ (dir > 0 ? 1 : 0) ? 1 : 0;
        svg.append(svgEl('path', { d: `M${hinge} ${frontY + dir * doorW}A${doorW} ${doorW} 0 0 ${sweep} ${free} ${frontY}`, stroke: '#4D5A63', 'stroke-width': thin, 'stroke-dasharray': `${doorW / 14} ${doorW / 18}`, fill: 'none' }));
    }
    svg.append(svgEl('path', { d: wall, fill: 'none', stroke: '#13212C', 'stroke-width': thick, 'stroke-linecap': 'butt' }));
    area.append(svg);
    if (mode !== 'thumb') {
        const board = el('div', 'sc-board', 'BOARD');
        const bh = 8 * PT;
        board.style.cssText = `left:${L(X0)};width:${L(g.RW)};top:${L(view === 'teacher' ? frontY - bh * 1.5 - 0.6 : frontY + 0.9)};font-size:${F(bh, 10)};letter-spacing:${F(bh * 0.28, 2.6)};`;
        area.append(board);
    }

    // tables (round them, the seats)
    for (const t of room.tables) {
        const k2 = boxes.findIndex((b) => b.table === t.n);
        const q = at(t, placedBlocks[k2]);
        const d = pos(el('div', 'sc-table'), q);
        d.style.borderWidth = line(0.5);
        d.style.borderRadius = L(2.2);
        if (mode !== 'thumb') {
            const tl = el('span', 'sc-table-n', `Table ${t.n}`);
            tl.style.cssText = `font-size:${F(7 * PT, 10)};bottom:100%;margin-bottom:${L(0.6)};`;
            d.append(tl);
        }
        area.append(d);
    }

    // the teacher's desk
    if (room.teacher) {
        const q = at(room.teacher);
        // the door swings in where the desk would stand: the desk moves along the wall, clear of the door
        if (doorGap && q.x < doorGap.b + 0.2 * g.s && q.x + q.w > doorGap.a - 0.2 * g.s) {
            q.x = doorGap.onLeft ? doorGap.b + 0.25 * g.s : doorGap.a - 0.25 * g.s - q.w;
        }
        const d = pos(el('div', 'sc-tdesk', mode === 'thumb' ? null : 'Teacher\'s desk'), q);
        d.style.borderWidth = line(0.75);
        d.style.borderRadius = L(1.5);
        if (mode !== 'thumb') d.style.fontSize = F(Math.min(9 * PT, q.h * 0.3), 11);
        area.append(d);
    }

    // pairs: one rectangle split by a hairline
    const pairOf = new Map();
    if (room.kind === 'rows') {
        boxes.forEach((b, i) => {
            if (b.n !== 2) return;
            const q = at(b, placedBlocks[i]);
            const d = pos(el('div', 'sc-pair'), q);
            d.style.borderWidth = line(0.75);
            d.style.borderRadius = L(1.5);
            area.append(d);
            pairOf.set(i, true);
        });
    }

    // the desks
    const dW = g.s - 2;
    const numH = 7 * PT * 1.25;
    const dH = g.s * DESK_H - numH - 1.2;
    let size = 0;
    let screenSize = 0;
    if (!blank && mode !== 'thumb') {
        const seated = o.seats.filter(Boolean);
        const fit = nameSize(seated.length ? seated : ['M'], dW, dH);
        // paper: the size that fits the longest name, at most 16pt (12–16pt on a usual class; a very long name goes smaller)
        size = Math.min(fit, 16 * PT);
        screenSize = Math.max(10, Math.min(fit * k, 16 * PT * k * 1.25, 20));
    }
    const centres = [];
    room.seats.forEach((seat, i) => {
        const b = seatBlock[i];
        const q = at(seat, placedBlocks[b]);
        centres[i] = [q.x + q.w / 2, q.y + q.h / 2];
        const name = blank ? null : o.seats[i];
        const inPair = pairOf.has(b);
        const kind = blank ? 'is-blank' : name ? 'is-taken' : 'is-free';
        const d = pos(el(mode === 'screen' ? 'button' : 'div', `sc-desk ${kind}${inPair ? ' in-pair' : ''}`), q);
        if (!inPair) {
            d.style.borderWidth = kind === 'is-free' ? line(0.5) : line(0.75);
            d.style.borderRadius = L(1.5);
        }
        if (inPair) {
            // the hairline between the two desks of a pair: on the right edge of the desk that is drawn on the left
            const partner = room.seats.findIndex((s2, j) => j !== i && seatBlock[j] === b);
            const other = at(room.seats[partner], placedBlocks[b]);
            if (other.x > q.x) d.style.borderRightWidth = line(0.35);
            if (kind === 'is-free') d.classList.add('pair-free');
        }
        if (mode !== 'thumb') {
            const n = el('span', 'sc-no', String(i + 1));
            n.style.cssText = `font-size:${F(7 * PT, 9)};left:${L(1)};top:${L(0.6)};`;
            d.append(n);
        }
        if (name && mode !== 'thumb') {
            const nm = el('span', 'sc-nm');
            const fs = mode === 'paper' ? size : screenSize / k;
            for (const l of linesAt(name, fs, dW)) nm.append(el('span', '', l));
            nm.style.cssText = `font-size:${mode === 'paper' ? L(size) : `${screenSize.toFixed(2)}px`};padding:${L(numH * 0.55)} ${L(0.8)} 0;`;
            d.append(nm);
        } else if (blank && mode !== 'thumb') {
            // nothing typed yet: a line to write the name on
            const w = el('span', 'sc-wline');
            w.style.cssText = `left:12%;right:12%;bottom:24%;border-bottom-width:${line(0.5)};`;
            d.append(w);
        }
        if (mode === 'screen') {
            d.type = 'button';
            d.dataset.seat = String(i);
            const locked = c.locks[i] !== undefined;
            d.setAttribute('aria-pressed', String(o.sel === i));
            d.setAttribute('aria-label', `Seat ${i + 1}: ${name ?? (blank ? 'no class list yet' : 'empty')}${locked ? ', locked' : ''}`);
            if (o.sel === i) d.classList.add('is-sel');
            if (locked && name) {
                d.classList.add('is-locked');
                const ic = svgEl('svg', { viewBox: '0 0 24 24', 'aria-hidden': 'true', class: 'sc-lock' });
                ic.style.cssText = `width:${Math.max(11, 2.6 * k)}px;height:${Math.max(11, 2.6 * k)}px;top:${L(0.6)};right:${L(0.8)};`;
                ic.append(svgEl('path', { d: LOCK }));
                d.append(ic);
            }
        }
        area.append(d);
    });

    // keep-apart pairs who are seated: a dashed sky line between them (screen only)
    if (mode === 'screen' && !blank && c.apart.length) {
        const at2 = new Map();
        o.seats.forEach((n, i) => { if (n) at2.set(n, i); });
        const over = svgEl('svg', { class: 'sc-apart', viewBox: `0 0 ${aw} ${ah}`, width: (aw * k).toFixed(2), height: (ah * k).toFixed(2), 'aria-hidden': 'true' });
        for (const [a, b] of c.apart) {
            if (!at2.has(a) || !at2.has(b)) continue;
            const [x1, y1] = centres[at2.get(a)];
            const [x2, y2] = centres[at2.get(b)];
            over.append(svgEl('line', { x1, y1, x2, y2, stroke: '#2DAAE2', 'stroke-width': 2 / k, 'stroke-dasharray': `${5 / k} ${4 / k}`, 'stroke-linecap': 'round' }));
        }
        area.append(over);
    }

    if (mode !== 'thumb') {
        const note = el('div', 'sc-foot', VIEW_NOTE[view]);
        note.style.cssText = `font-size:${F(7 * PT, 10)};`;
        area.append(note);
    }
    if (mode === 'paper') area.append(el('div', 'tl-credit sc-credit', 'hatpakha.com'));
    return area;
}

const blankClass = (id) => ({
    id, name: '', period: '', teacher: '', list: '', ink: false,
    layout: cleanLayout({}), view: 'teacher', back: true, sort: 'first', date: '',
    seats: null, locks: {}, apart: [], picked: [], gby: 'size', gn: 4, gapart: true, groups: null,
});

function loadData(h) {
    const raw = h.store.get(KEY, null);
    const data = { paper: 'letter', current: '', classes: [] };
    if (raw && typeof raw === 'object') {
        data.paper = raw.paper === 'a4' ? 'a4' : 'letter';
        for (const c of Array.isArray(raw.classes) ? raw.classes.slice(0, MAX_CLASSES) : []) {
            if (!c || typeof c.id !== 'string') continue;
            const b = blankClass(c.id);
            data.classes.push({
                ...b,
                name: typeof c.name === 'string' ? c.name.slice(0, 50) : '',
                period: typeof c.period === 'string' ? c.period.slice(0, 30) : '',
                teacher: typeof c.teacher === 'string' ? c.teacher.slice(0, 40) : '',
                list: typeof c.list === 'string' ? c.list.slice(0, 3000) : '',
                ink: c.ink === true,
                layout: cleanLayout(c.layout ?? {}),
                view: c.view === 'student' ? 'student' : 'teacher',
                back: c.back !== false,
                sort: c.sort === 'last' ? 'last' : 'first',
                date: typeof c.date === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(c.date) ? c.date : '',
                seats: Array.isArray(c.seats) ? c.seats.map((n) => (typeof n === 'string' ? n : null)) : null,
                locks: c.locks && typeof c.locks === 'object' ? c.locks : {},
                apart: Array.isArray(c.apart) ? c.apart : [],
                picked: Array.isArray(c.picked) ? c.picked.filter((n) => typeof n === 'string') : [],
                gby: c.gby === 'count' ? 'count' : 'size',
                gn: Number.isInteger(c.gn) && c.gn >= 2 && c.gn <= 15 ? c.gn : 4,
                gapart: c.gapart !== false,
                groups: Array.isArray(c.groups) ? c.groups.filter(Array.isArray).map((g) => g.filter((n) => typeof n === 'string')) : null,
            });
        }
        data.current = typeof raw.current === 'string' ? raw.current : '';
    }
    if (!data.classes.length) data.classes.push(blankClass('c1'));
    if (!data.classes.some((c) => c.id === data.current)) data.current = data.classes[0].id;
    return data;
}

const longDate = (iso) => {
    if (!iso) return '';
    const [y, m, d] = iso.split('-').map(Number);
    return new Intl.DateTimeFormat('en-US', { month: 'long', day: 'numeric', year: 'numeric', timeZone: 'UTC' }).format(new Date(Date.UTC(y, m - 1, d)));
};
const plural = (n, one, many = one + 's') => `${n} ${n === 1 ? one : many}`;

export function init(root, h) {
    const $ = (s) => root.querySelector(s);
    const $$ = (s) => [...root.querySelectorAll(s)];
    const data = loadData(h);
    const stage = $('[data-st-stage]');
    const front = $('[data-st-chart]');
    const behind = $('[data-st-behind]');
    const msg = $('[data-st-msg]');
    const listIn = $('[data-st-list]');
    const selText = $('[data-st-sel-text]');
    let sel = null;          // the selected seat index
    let focusSeat = null;    // the seat to focus again after a redraw
    let unseated = [];
    let printWhat = 'chart';
    let resizeTimer = null;

    const cls = () => data.classes.find((c) => c.id === data.current);
    const parsed = () => parseNames(cls().list);
    const names = () => parsed().names;
    const room = () => layout(cls().layout);
    const save = () => h.store.set(KEY, data);
    const radio = (name, value) => $$(`input[name="${name}"]`).forEach((r) => { r.checked = r.value === String(value); });
    const label = (c, i) => c.name.trim() || `Class ${i + 1}`;
    const title = () => cls().name.trim() || 'Seating Chart';
    const needList = () => {
        msg.textContent = 'Type or paste your class list first (one name per line). Until then the chart prints with numbered blank desks to write names on.';
        listIn.focus();
    };

    /** keep the saved chart in step with the list and the room */
    function sync() {
        const c = cls();
        const list = names();
        const r = room();
        if (!c.seats) {
            // a first chart of a typed list starts alphabetical (easiest for learning names)
            c.seats = assign({ names: list, room: r, order: 'alpha', sortBy: c.sort, seed: 7, locks: {}, back: true }).seats;
        }
        const rc = reconcile(c.seats, list, r.seats.length, c.locks);
        c.seats = rc.seats;
        c.locks = rc.locks;
        c.apart = cleanApart(c.apart, list);
        unseated = rc.unseated;
        return r;
    }

    // ---------- the chart on the mat ----------
    function sheetK(r) {
        const P = PAPER[data.paper];
        const cs = getComputedStyle(stage);
        const avail = Math.max(240, stage.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight));
        const wide = matchMedia('(min-width: 1024px)').matches;
        // a phone keeps desks at least 54px wide, so names stay readable and easy to tap; the stage scrolls sideways then
        const g = geometry(r, P.w - 2 * MARGIN, P.h - 2 * MARGIN);
        const kFit = avail / P.w;
        const kMin = wide ? 0 : Math.min(54 / g.s, 1150 / P.w);
        return Math.max(kFit, kMin);
    }
    function drawScreen() {
        const c = cls();
        const r = sync();
        const P = PAPER[data.paper];
        const k = sheetK(r);
        const area = drawChart({ mode: 'screen', c, room: r, names: names(), seats: c.seats, paper: data.paper, k, sel, date: longDate(c.date) });
        front.style.width = `${(P.w * k).toFixed(2)}px`;
        front.style.height = `${(P.h * k).toFixed(2)}px`;
        front.style.padding = `${(MARGIN * k).toFixed(2)}px`;
        front.replaceChildren(area);
        behind.style.width = front.style.width;
        behind.style.height = front.style.height;
        const hint = $('[data-st-scroll]');
        hint.hidden = P.w * k <= stage.clientWidth + 1;
        if (focusSeat !== null) { front.querySelector(`[data-seat="${focusSeat}"]`)?.focus({ preventScroll: true }); focusSeat = null; }
        drawSelection();
    }

    function drawThumbs() {
        const kinds = { rows: { kind: 'rows', rows: 5, cols: 6, door: 'right' }, groups: { kind: 'groups', tables: 6, size: 4, door: 'right' }, ushape: { kind: 'ushape', useats: 22, door: 'right' } };
        $$('[data-st-thumb]').forEach((b) => {
            const r = layout(kinds[b.dataset.stThumb]);
            const k = Math.max(0.3, b.clientWidth / PAPER.letter.w);
            const page = el('div', 'sc-thumbpage');
            page.style.cssText = `padding:${MARGIN * k}px;`;
            page.append(drawChart({ mode: 'thumb', c: { ...blankClass('t'), view: 'teacher' }, room: r, names: [], seats: [], paper: 'letter', k }));
            b.replaceChildren(page);
        });
    }

    function drawSelection() {
        const c = cls();
        const lockBtn = $('[data-st-lock]');
        const cancel = $('[data-st-cancel]');
        if (sel === null || !c.seats[sel]) {
            sel = null;
            selText.textContent = names().length
                ? 'Tap a student, then another seat, to swap them.'
                : 'Numbered blank desks: type your class list to fill them.';
            lockBtn.hidden = true;
            cancel.hidden = true;
            return;
        }
        const n = c.seats[sel];
        const locked = c.locks[sel] !== undefined;
        selText.textContent = locked ? `${n} is locked in this seat.` : `${n}: tap another seat to swap or move.`;
        lockBtn.textContent = locked ? 'Unlock' : 'Lock in this seat';
        lockBtn.hidden = false;
        cancel.hidden = false;
    }

    function tapSeat(i) {
        const c = cls();
        msg.textContent = '';
        if (!names().length) { needList(); return; }
        let done = null;
        if (sel === null) {
            if (!c.seats[i]) { selText.textContent = 'That seat is empty. Tap a student first, then this seat to move them here.'; return; }
            sel = i;
        } else if (sel === i) {
            sel = null;
        } else {
            const lockedName = c.locks[sel] !== undefined ? c.seats[sel] : c.locks[i] !== undefined ? c.seats[i] : null;
            if (lockedName) {
                msg.textContent = `${lockedName} is locked in that seat. Unlock them first to move them.`;
            } else {
                const a = c.seats[sel];
                const b = c.seats[i];
                [c.seats[sel], c.seats[i]] = [b, a];
                done = b ? `Swapped ${a} and ${b}.` : `Moved ${a}.`;
                sel = null;
                save();
            }
        }
        focusSeat = i;
        drawScreen();
        if (done) selText.textContent = done;
    }

    front.addEventListener('click', (e) => {
        const b = e.target.closest('[data-seat]');
        if (b) tapSeat(Number(b.dataset.seat));
    });
    front.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && sel !== null) { focusSeat = sel; sel = null; drawScreen(); }
    });
    $('[data-st-cancel]').addEventListener('click', () => { focusSeat = sel; sel = null; drawScreen(); });
    $('[data-st-lock]').addEventListener('click', () => {
        const c = cls();
        if (sel === null) return;
        const n = c.seats[sel];
        let said;
        if (c.locks[sel] !== undefined) { delete c.locks[sel]; msg.textContent = ''; said = `${n} is unlocked.`; } else { c.locks[sel] = n; said = `${n} is locked: Mix seats leaves them here.`; }
        focusSeat = sel;
        sel = null;
        save();
        drawScreen();
        selText.textContent = said;
    });

    // ---------- mix and sort ----------
    function seatAll(order) {
        const c = cls();
        if (!names().length) { needList(); return; }
        const r = room();
        const a = assign({ names: names(), room: r, locks: c.locks, apart: c.apart, seed: newSeed(), order, sortBy: c.sort, back: c.back });
        c.seats = a.seats;
        sel = null;
        let note = '';
        if (a.broken.length) {
            note = order === 'alpha'
                ? `In A to Z order these sit together: ${a.broken.map((p) => p.join(' and ')).join('; ')}. Press Mix seats to keep them apart.`
                : `Could not keep apart ${a.broken.map((p) => p.join(' and ')).join('; ')}: the room has too few seats away from each other. Try Mix seats again, add seats, or choose another layout.`;
        }
        h.used(order === 'alpha' ? 'sort' : 'mix');
        save();
        render();
        msg.textContent = note || msg.textContent;
        if (!note) {
            const kept = c.apart.length && order !== 'alpha' ? ' Every keep-apart pair is apart.' : '';
            selText.textContent = (order === 'alpha' ? 'Seated A to Z from the front.' : 'Seats mixed.') + kept;
        }
    }
    $('[data-st-mix]').addEventListener('click', () => seatAll('random'));
    $('[data-st-alpha]').addEventListener('click', () => seatAll('alpha'));
    $('[data-st-sort]').addEventListener('change', (e) => { cls().sort = e.target.value === 'last' ? 'last' : 'first'; save(); });
    $('[data-st-back]').addEventListener('change', (e) => { cls().back = e.target.checked; save(); });

    // ---------- the room ----------
    function setLayout(patch) {
        const c = cls();
        c.layout = cleanLayout({ ...c.layout, ...patch });
        sel = null;
        save();
        render();
    }
    $$('input[name="st-kind"]').forEach((b) => b.addEventListener('change', () => {
        if (!b.checked) return;
        const kind = b.value;
        const n = names().length || 30;
        // a new kind starts with room for the class (30 seats while there is no list yet)
        setLayout(fitLayout({ ...cls().layout, kind, tables: Math.ceil(n / cls().layout.size), useats: n, inner: n > 22 }, n));
    }));
    $$('[data-st-num]').forEach((s) => s.addEventListener('input', () => {
        if (s.value.trim() === '' || !Number.isFinite(Number(s.value))) return;
        setLayout({ [s.dataset.stNum]: Number(s.value) });
    }));
    $$('[data-st-num]').forEach((s) => s.addEventListener('change', () => { s.value = String(cls().layout[s.dataset.stNum]); }));
    $$('input[name="st-size"]').forEach((r) => r.addEventListener('change', () => { if (r.checked) setLayout({ size: Number(r.value) }); }));
    $$('[data-st-check]').forEach((s) => s.addEventListener('change', () => setLayout({ [s.dataset.stCheck]: s.checked })));
    $$('input[name="st-teacher"]').forEach((r) => r.addEventListener('change', () => { if (r.checked) setLayout({ teacher: flip(r.value) }); }));
    $$('input[name="st-door"]').forEach((r) => r.addEventListener('change', () => { if (r.checked) setLayout({ door: flip(r.value) }); }));
    $('[data-st-fit]').addEventListener('click', () => setLayout(fitLayout(cls().layout, names().length)));
    $$('input[name="st-view"]').forEach((r) => r.addEventListener('change', () => { if (r.checked) { cls().view = r.value === 'student' ? 'student' : 'teacher'; save(); render(); } }));
    $$('input[name="st-paper"]').forEach((r) => r.addEventListener('change', () => { if (r.checked) { data.paper = r.value === 'a4' ? 'a4' : 'letter'; save(); render(); } }));
    $('[data-st-date]').addEventListener('change', (e) => { cls().date = /^\d{4}-\d{2}-\d{2}$/.test(e.target.value) ? e.target.value : ''; save(); drawScreen(); });
    $('[data-st-ink]').addEventListener('change', (e) => { cls().ink = e.target.checked; save(); drawScreen(); });

    // ---------- the class ----------
    let listTimer = null;
    listIn.addEventListener('input', () => {
        clearTimeout(listTimer);
        listTimer = setTimeout(() => {
            const c = cls();
            const had = parseNames(c.list).names.length;
            c.list = listIn.value.slice(0, 3000);
            if (!had && names().length) c.seats = null;   // the first list: seat it A to Z
            msg.textContent = '';
            save();
            render();
        }, 300);
    });
    $('[data-st-name]').addEventListener('input', (e) => { cls().name = e.target.value.slice(0, 50); save(); drawClassMenu(); redrawSoon(); });
    $('[data-st-period]').addEventListener('input', (e) => { cls().period = e.target.value.slice(0, 30); save(); redrawSoon(); });
    $('[data-st-teacher-name]').addEventListener('input', (e) => { cls().teacher = e.target.value.slice(0, 40); save(); redrawSoon(); });
    $('[data-st-class]').addEventListener('change', (e) => { data.current = e.target.value; sel = null; msg.textContent = ''; save(); render(); });
    $('[data-st-add]').addEventListener('click', () => {
        if (data.classes.length >= MAX_CLASSES) { msg.textContent = `You can keep up to ${MAX_CLASSES} classes. Delete one to start another.`; return; }
        const c = blankClass('c' + Date.now().toString(36));
        c.layout = cleanLayout(cls().layout);
        c.view = cls().view;
        c.teacher = cls().teacher;
        data.classes.push(c);
        data.current = c.id;
        sel = null;
        msg.textContent = '';
        save();
        render();
        listIn.focus();
    });
    $('[data-st-del]').addEventListener('click', () => {
        const i = data.classes.findIndex((c) => c.id === data.current);
        // eslint-disable-next-line no-alert
        if (!window.confirm(`Delete "${label(cls(), i)}"? Its class list and chart will be removed from this browser.`)) return;
        data.classes.splice(i, 1);
        if (!data.classes.length) data.classes.push(blankClass('c' + Date.now().toString(36)));
        data.current = data.classes[Math.max(0, i - 1)].id;
        sel = null;
        msg.textContent = '';
        save();
        render();
    });

    // ---------- keep apart ----------
    const aSel = $('[data-st-apart-a]');
    const bSel = $('[data-st-apart-b]');
    $('[data-st-apart-add]').addEventListener('click', () => {
        const c = cls();
        const a = aSel.value;
        const b = bSel.value;
        if (!names().length) { needList(); return; }
        if (!a || !b || a === b) { msg.textContent = 'Choose two different students to keep apart.'; return; }
        const before = c.apart.length;
        c.apart = cleanApart([...c.apart, [a, b]], names());
        msg.textContent = c.apart.length === before ? `${a} and ${b} are already on the list.` : '';
        save();
        render();
        if (c.apart.length > before) selText.textContent = `${a} and ${b} will be kept apart the next time you press Mix seats.`;
    });
    $('[data-st-apart-list]').addEventListener('click', (e) => {
        const b = e.target.closest('[data-apart]');
        if (!b) return;
        cls().apart.splice(Number(b.dataset.apart), 1);
        save();
        render();
        $('[data-st-apart-a]').focus();
    });

    function drawApart() {
        const c = cls();
        const list = names();
        for (const [s, first] of [[aSel, 'First student'], [bSel, 'Second student']]) {
            const keep = s.value;
            s.replaceChildren(el('option', '', list.length ? first : 'No class list yet'));
            s.firstChild.value = '';
            for (const n of list) { const o = el('option', '', n); o.value = n; s.append(o); }
            if (list.includes(keep)) s.value = keep;
        }
        const ul = $('[data-st-apart-list]');
        ul.replaceChildren(...c.apart.map(([a, b], i) => {
            const li = el('li', 'sc-apart-row');
            li.append(el('span', '', `${a} and ${b}`));
            const btn = el('button', 'tl-textbtn', 'Remove');
            btn.type = 'button';
            btn.dataset.apart = String(i);
            btn.setAttribute('aria-label', `Stop keeping ${a} and ${b} apart`);
            li.append(btn);
            return li;
        }));
    }

    function drawClassMenu() {
        const s = $('[data-st-class]');
        s.replaceChildren(...data.classes.map((c, i) => { const o = el('option', '', label(c, i)); o.value = c.id; return o; }));
        s.value = data.current;
    }

    // ---------- everything from the current class ----------
    function render() {
        const c = cls();
        const p = parsed();
        drawClassMenu();
        if (listIn.value !== c.list) listIn.value = c.list;
        $('[data-st-name]').value = c.name;
        $('[data-st-period]').value = c.period;
        $('[data-st-teacher-name]').value = c.teacher;
        $('[data-st-date]').value = c.date;
        $('[data-st-sort]').value = c.sort;
        $('[data-st-back]').checked = c.back;
        $('[data-st-ink]').checked = c.ink;
        $('[data-st-count]').textContent = p.names.length
            ? plural(p.names.length, 'student') + '.' + (p.cut ? ` Only the first 60 are used (${p.cut} left out).` : '')
            : 'No list yet: the chart prints with numbered blank desks.';
        const L = c.layout;
        radio('st-kind', L.kind);
        radio('st-teacher', flip(L.teacher));
        radio('st-door', flip(L.door));
        radio('st-view', c.view);
        radio('st-paper', data.paper);
        radio('st-size', L.size);
        $$('[data-st-for]').forEach((d) => { d.hidden = d.dataset.stFor !== L.kind; });
        $$('[data-st-num]').forEach((s) => { if (document.activeElement !== s) s.value = String(L[s.dataset.stNum]); });
        $$('[data-st-check]').forEach((s) => { s.checked = !!L[s.dataset.stCheck]; });
        drawScreen();
        const count = room().seats.length;
        const n = names().length;
        const seatsLine = n ? `${plural(count, 'seat')} for ${plural(n, 'student')}` + (count > n ? ` (${count - n} empty).` : '.') : `${plural(count, 'seat')}, numbered.`;
        $('[data-st-seats]').textContent = seatsLine;
        $('[data-st-fit]').hidden = !unseated.length;
        if (unseated.length) msg.textContent = `No seat for ${unseated.length}: ${unseated.join(', ')}. Add rows or tables, or press Add seats for everyone.`;
        else if (/^No seat for/.test(msg.textContent)) msg.textContent = '';
        $('[data-st-mini]').textContent = n ? plural(n, 'student') : plural(count, 'desk');
        $('[data-st-mini-sub]').textContent = `1 sheet, ${PAPER[data.paper].name}`;
        drawApart();
        drawPicker();
        drawGroups();
    }
    const redrawSoon = () => { clearTimeout(resizeTimer); resizeTimer = setTimeout(drawScreen, 120); };

    // ---------- printing ----------
    function chartPage() {
        const c = cls();
        const r = sync();
        const page = el('div', 'tl-sheet-page sc-page');
        page.append(drawChart({ mode: 'paper', c, room: r, names: names(), seats: c.seats, paper: data.paper, date: longDate(c.date) }));
        return page;
    }

    function groupsPage() {
        const c = cls();
        const P = PAPER[data.paper];
        const page = el('div', 'tl-sheet-page sc-page sc-gpage');
        page.style.cssText = `width:${P.h - 2 * MARGIN - 1}mm;height:${P.w - 2 * MARGIN - 2}mm;`;
        const head = el('div', 'sc-head sc-ghead');
        const t = el('div', 'sc-title');
        t.append(el('span', 'sc-name', `Groups: ${title()}`));
        if (c.period.trim()) t.append(el('span', 'sc-period', c.period.trim()));
        head.append(t);
        const d = el('div', 'sc-fill');
        const w = el('span', 'sc-write');
        w.append(el('span', '', 'Date'), el('span', 'sc-line' + (c.date ? ' is-set' : ''), c.date ? longDate(c.date) : null));
        d.append(w);
        head.append(d);
        page.append(head);
        const groups = c.groups ?? [];
        const most = Math.max(1, ...groups.map((g) => g.length));
        const cols = groups.length > 6 || most < 4 ? 3 : 2;
        const grid = el('div', 'sc-ggrid');
        grid.style.gridTemplateColumns = `repeat(${cols}, minmax(0, 1fr))`;
        groups.forEach((g, i) => {
            const b = el('div', 'sc-gbox' + (cols === 3 ? ' is-small' : ''));
            const hd = el('div', 'sc-gh');
            hd.append(el('b', '', String(i + 1)), el('span', '', `Group ${i + 1}`), el('small', '', plural(g.length, 'student')));
            b.append(hd);
            for (const n of g) b.append(el('div', 'sc-gname', n));
            grid.append(b);
        });
        page.append(grid, el('div', 'tl-credit sc-credit', 'hatpakha.com'));
        return page;
    }

    h.printOnly(() => (printWhat === 'groups' ? groupsPage() : chartPage()), () => data.paper, () => (printWhat === 'groups' ? 'portrait' : 'landscape'));
    addEventListener('afterprint', () => { printWhat = 'chart'; });   // the browser's own Print prints the chart
    const go = async (what) => {
        printWhat = what;
        await h.fontsReady();   // the chart prints in the site's own fonts, and names are measured in them
        window.print();
    };
    $$('[data-st-print]').forEach((b) => b.addEventListener('click', () => go('chart')));

    // ---------- the name picker ----------
    const pkName = $('[data-pk-name]');
    const reduce = () => { try { return matchMedia('(prefers-reduced-motion: reduce)').matches; } catch (e) { return true; } };
    let spinning = false;
    function drawPicker(said = null) {
        const c = cls();
        const list = names();
        const done = c.picked.filter((n) => list.includes(n));
        $('[data-pk-info]').textContent = said ?? (list.length ? `${done.length} of ${list.length} picked, ${list.length - done.length} left in this round.` : 'Type your class list above to pick from it.');
        $('[data-pk-list]').replaceChildren(...done.map((n) => el('li', '', n)));
        $('[data-pk-none]').hidden = done.length > 0;
        if (!done.length && !spinning) pkName.textContent = '?';
    }
    $('[data-pk-go]').addEventListener('click', () => {
        if (spinning) return;
        const c = cls();
        const list = names();
        if (!list.length) { drawPicker('Type or paste your class list in the chart maker above first.'); listIn.focus(); return; }
        const r = pickNext(list, c.picked, rng(newSeed()));
        c.picked = r.picked;
        save();
        h.used('pick');
        const finish = () => {
            spinning = false;
            pkName.textContent = r.name;
            drawPicker(r.newRound ? `Everyone had a turn, so a new round started. ${r.left} left.` : null);
        };
        if (reduce() || list.length < 2) { finish(); return; }
        spinning = true;
        pkName.setAttribute('aria-busy', 'true');
        let k = 0;
        const roll = setInterval(() => {
            pkName.textContent = list[Math.floor(Math.random() * list.length)];
            if (++k >= 9) { clearInterval(roll); pkName.removeAttribute('aria-busy'); finish(); }
        }, 70);
    });
    $('[data-pk-reset]').addEventListener('click', () => { cls().picked = []; save(); pkName.textContent = '?'; drawPicker(); });

    // ---------- the group maker ----------
    const grOut = $('[data-gr-out]');
    function drawGroups() {
        const c = cls();
        radio('gr-by', c.gby);
        const gn = $('[data-gr-n]');
        if (document.activeElement !== gn) gn.value = String(c.gn);
        $('label[for="st-gn"]').textContent = c.gby === 'count' ? 'Number of groups' : 'Students per group';
        $('[data-gr-apart]').checked = c.gapart;
        const list = new Set(names());
        // a saved set of groups is shown only while it still matches the list
        const groups = c.groups && c.groups.flat().length === list.size && list.size && c.groups.flat().every((n) => list.has(n)) ? c.groups : null;
        grOut.replaceChildren(...(groups ?? []).map((g, i) => {
            const b = el('div', 'sc-card tl-paper');
            const hd = el('h3', 'sc-card-h');
            hd.append(el('b', '', String(i + 1)), document.createTextNode(` Group ${i + 1}`));
            const ul = el('ul', 'sc-card-list');
            g.forEach((n) => ul.append(el('li', '', n)));
            b.append(hd, ul);
            return b;
        }));
        $('[data-gr-empty]').hidden = !!groups;
        $('[data-gr-copy]').disabled = !groups;
        $('[data-gr-print]').disabled = !groups;
    }
    $$('input[name="gr-by"]').forEach((r) => r.addEventListener('change', () => { if (r.checked) { cls().gby = r.value === 'count' ? 'count' : 'size'; save(); drawGroups(); } }));
    $('[data-gr-n]').addEventListener('input', (e) => { const v = Number(e.target.value); if (Number.isFinite(v) && e.target.value !== '') { cls().gn = Math.min(15, Math.max(2, Math.round(v))); save(); } });
    $('[data-gr-n]').addEventListener('change', (e) => { e.target.value = String(cls().gn); });
    $('[data-gr-apart]').addEventListener('change', (e) => { cls().gapart = e.target.checked; save(); });
    $('[data-gr-go]').addEventListener('click', () => {
        const c = cls();
        if (!names().length) { $('[data-gr-msg]').textContent = 'Type or paste your class list in the chart maker above first.'; listIn.focus(); return; }
        const r = makeGroups({ names: names(), by: c.gby, n: c.gn, seed: newSeed(), apart: c.gapart ? c.apart : [] });
        c.groups = r.groups;
        $('[data-gr-msg]').textContent = r.broken.length ? `Could not keep apart ${r.broken.map((x) => x.join(' and ')).join('; ')}: there are too few groups. Try fewer students per group.` : '';
        h.used('groups');
        save();
        drawGroups();
    });
    $('[data-gr-copy]').addEventListener('click', async (e) => {
        const text = (cls().groups ?? []).map((g, i) => `Group ${i + 1}: ${g.join(', ')}`).join('\n');
        const b = e.currentTarget;
        try {
            await navigator.clipboard.writeText(text);
            h.used('copy');
            b.textContent = '✓ Copied';
        } catch (err) {
            const range = document.createRange();
            range.selectNodeContents(grOut);
            const s = getSelection();
            s.removeAllRanges();
            s.addRange(range);
            b.textContent = 'Selected: press Ctrl+C';
        }
        setTimeout(() => { b.textContent = 'Copy groups'; }, 2000);
    });
    $('[data-gr-print]').addEventListener('click', () => go('groups'));

    // ---------- the tabs ----------
    const tabs = $$('[data-st-tab]');
    const showTab = (t, focus) => {
        tabs.forEach((b) => {
            const on = b === t;
            b.setAttribute('aria-selected', String(on));
            b.tabIndex = on ? 0 : -1;
            root.querySelector('#' + b.getAttribute('aria-controls')).hidden = !on;
        });
        if (focus) t.focus();
    };
    tabs.forEach((t, i) => {
        t.addEventListener('click', () => showTab(t));
        t.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') { e.preventDefault(); showTab(tabs[(i + (e.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length], true); }
        });
    });

    addEventListener('resize', () => { clearTimeout(resizeTimer); resizeTimer = setTimeout(() => { drawScreen(); drawThumbs(); }, 150); });
    render();
    drawThumbs();
    h.fontsReady().then(() => { drawScreen(); drawThumbs(); });   // names are measured in the site font
}
