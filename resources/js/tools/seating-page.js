// D432 Seating chart maker: the page (resources/views/printables/seating-chart-maker.blade.php). The rules are in ./seating.js.
// Classes (list, room, chart, locks, keep-apart pairs, picker round) are kept in this browser only (h.store); nothing is sent.
// The printed chart is built here with inline styles in millimetres, landscape, so it prints the same on any printer.
// User text only ever goes in through .textContent / .value.
import { layout, place, parseNames, cleanLayout, fitLayout, assign, reconcile, cleanApart, makeGroups, pickNext, rng, newSeed } from './seating.js';

const KEY = 'hp.seating';
const MAX_CLASSES = 20;
// generic first names, shown only until the teacher types a list
const SAMPLE = ['Ava', 'Ben', 'Carlos', 'Diya', 'Ethan', 'Fatima', 'Grace', 'Hiro', 'Isla', 'Jamal', 'Kai', 'Lena',
    'Mateo', 'Nora', 'Omar', 'Priya', 'Quinn', 'Rosa', 'Sam', 'Tara', 'Uma', 'Victor', 'Wren', 'Zoe'];
// the printable area inside the 10 mm margins, landscape (the groups sheet is portrait), less a little so nothing spills
const PAPER = { letter: [256, 190], a4: [273, 185] };
const FONT = 'Arial, Helvetica, sans-serif';
const BAND = 0.6;   // the "Front of room" strip, in desk units
const VIEW_NOTE = {
    teacher: 'The front of the room is at the bottom, as you see the class from your desk.',
    student: 'The front of the room is at the top, as the students see it.',
};
const LOCK = 'M6 10V7a6 6 0 0 1 12 0v3h1a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V11a1 1 0 0 1 1-1h1Zm2 0h8V7a4 4 0 0 0-8 0v3Z';

const el = (tag, style = '', text = null) => {
    const e = document.createElement(tag);
    if (style) e.style.cssText = style;
    if (text !== null) e.textContent = text;
    return e;
};

/** A name split over one or two lines and the font size (in the units of w and h) that fits it in a w x h desk. */
export function fitName(name, w, h) {
    const sizeOf = (lines) => Math.min(h * [0.46, 0.34, 0.27][lines.length - 1], (w * 0.9) / (Math.max(...lines.map((l) => l.length), 3) * 0.6));
    let best = [name];
    // two or three lines when that lets the name be bigger, broken only at a space or after a hyphen (never inside a word)
    const cuts = [];
    for (let i = 1; i < name.length; i++) if (name[i] === ' ' || name[i - 1] === '-') cuts.push(i);
    const parts = (at) => [0, ...at, name.length].slice(1).map((e, k, a) => name.slice(k ? a[k - 1] : 0, e).trim());
    for (const i of cuts) {
        const two = parts([i]);
        if (two.every(Boolean) && sizeOf(two) > sizeOf(best)) best = two;
        for (const j of cuts.filter((c) => c > i)) {
            const three = parts([i, j]);
            if (three.every(Boolean) && sizeOf(three) > sizeOf(best)) best = three;
        }
    }
    return { lines: best, size: sizeOf(best) };
}

const blankClass = (id) => ({
    id, name: '', period: '', list: '',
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
                list: typeof c.list === 'string' ? c.list.slice(0, 3000) : '',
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

export function init(root, h) {
    const $ = (s) => root.querySelector(s);
    const $$ = (s) => [...root.querySelectorAll(s)];
    const data = loadData(h);
    const chart = $('[data-st-chart]');
    const chartBox = $('[data-st-chart-box]');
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
    const isSample = () => parsed().names.length === 0;
    const names = () => (isSample() ? SAMPLE : parsed().names);
    const room = () => layout(cls().layout);
    const save = () => h.store.set(KEY, data);
    const press = (attr, value) => $$(`[${attr}]`).forEach((b) => b.setAttribute('aria-pressed', String(b.getAttribute(attr) === String(value))));
    const label = (c, i) => c.name.trim() || `Class ${i + 1}`;
    const title = () => cls().name.trim() || 'Seating Chart';

    /** keep the saved chart in step with the list and the room */
    function sync() {
        const c = cls();
        const list = names();
        const r = room();
        if (!c.seats) {
            // a first chart: the sample is mixed, a typed list starts alphabetical (easiest for learning names)
            const a = assign({ names: list, room: r, order: isSample() ? 'random' : 'alpha', sortBy: c.sort, seed: 7, locks: {}, back: true });
            c.seats = a.seats;
        }
        const rc = reconcile(c.seats, list, r.seats.length, c.locks);
        c.seats = rc.seats;
        c.locks = rc.locks;
        c.apart = cleanApart(c.apart, list);
        unseated = rc.unseated;
        return r;
    }

    // ---------- the chart on screen ----------
    function drawChart() {
        const c = cls();
        const r = sync();
        const avail = Math.max(200, chartBox.clientWidth - 20);
        // review (D432): the room is scaled to the width of the box, so a phone shows every column; only a room too big to
        // read at 40px a desk scrolls, and then the page says so
        const unit = Math.max(40, Math.min(120, avail / r.W));
        const hint = $('[data-st-scroll]');
        if (hint) hint.hidden = r.W * unit <= avail + 1;
        const W = r.W * unit;
        const totalH = (r.H + BAND) * unit;
        const shift = c.view === 'student' ? BAND : 0;
        chart.style.width = `${W}px`;
        chart.style.height = `${totalH}px`;
        chart.replaceChildren();
        const pos = (b) => { const p = place(b, r, c.view); return { left: p.x * unit, top: (p.y + shift) * unit, width: p.w * unit, height: p.h * unit }; };
        const css = (p) => `left:${p.left}px;top:${p.top}px;width:${p.width}px;height:${p.height}px;`;
        const front = el('div', `position:absolute;left:0;right:0;${c.view === 'student' ? 'top:0' : 'bottom:0'};height:${BAND * unit * 0.8}px;`
            + 'display:flex;align-items:center;justify-content:center;', 'Front of room');
        front.className = 'rounded-lg bg-navy text-xs font-extrabold uppercase tracking-widest text-white';
        chart.append(front);
        for (const t of r.tables) {
            const p = pos(t);
            const d = el('div', `position:absolute;${css(p)}`);
            d.className = 'rounded-xl border-2 border-dashed border-peach-deep bg-peach-light';
            const tl = el('span', `position:absolute;left:0;top:${-unit * 0.3}px;font-size:${Math.max(10, unit * 0.17)}px;`, `Table ${t.n}`);
            tl.className = 'font-bold text-ink2';
            d.append(tl);
            chart.append(d);
        }
        if (r.teacher) {
            const p = pos(r.teacher);
            const d = el('div', `position:absolute;${css(p)};display:flex;align-items:center;justify-content:center;font-size:${Math.max(11, unit * 0.2)}px;`, 'Teacher');
            d.className = 'rounded-lg border-2 border-navy bg-sky-tint font-extrabold text-sky-night';
            chart.append(d);
        }
        r.seats.forEach((s, i) => {
            const p = pos(s);
            const name = c.seats[i];
            const b = el('button', `position:absolute;${css(p)};padding:1px 2px;line-height:1.1;overflow:hidden;`);
            b.type = 'button';
            b.dataset.seat = String(i);
            b.setAttribute('aria-pressed', String(sel === i));
            const locked = c.locks[i] !== undefined;
            b.setAttribute('aria-label', `Seat ${i + 1}: ${name ?? 'empty'}${locked ? ', locked' : ''}`);
            b.className = 'flex flex-col items-center justify-center rounded-lg border-2 text-center font-bold focus-visible:z-10 '
                + (sel === i ? 'border-red bg-red text-white' : name ? `border-navy bg-white hover:bg-paper ${isSample() ? 'text-ink2' : 'text-navy'}` : 'border-dashed border-rule bg-white/60 text-ink2 hover:border-navy');
            if (name) {
                const f = fitName(name, p.width - 8, p.height - 6);
                f.lines.forEach((l) => b.append(el('span', `display:block;font-size:${Math.max(6, f.size)}px;max-width:100%;white-space:nowrap;overflow-wrap:normal;word-break:normal;`, l)));
            } else {
                b.append(el('span', `font-size:${Math.max(10, unit * 0.15)}px;font-weight:600;`, 'empty'));
            }
            if (locked) {
                const ns = 'http://www.w3.org/2000/svg';
                const ic = document.createElementNS(ns, 'svg');
                ic.setAttribute('viewBox', '0 0 24 24');
                ic.setAttribute('aria-hidden', 'true');
                ic.style.cssText = `position:absolute;top:2px;right:2px;width:${Math.max(11, unit * 0.16)}px;height:${Math.max(11, unit * 0.16)}px;fill:currentColor;`;
                const pth = document.createElementNS(ns, 'path');
                pth.setAttribute('d', LOCK);
                ic.append(pth);
                b.append(ic);
            }
            chart.append(b);
        });
        if (focusSeat !== null) { chart.querySelector(`[data-seat="${focusSeat}"]`)?.focus(); focusSeat = null; }
        drawSelection();
    }

    function drawSelection() {
        const c = cls();
        const lockBtn = $('[data-st-lock]');
        const cancel = $('[data-st-cancel]');
        if (sel === null || !c.seats[sel]) {
            sel = null;
            selText.textContent = 'Tap a student, then another seat, to swap them. Lock a student to keep them in place when you mix.';
            lockBtn.hidden = true;
            cancel.hidden = true;
            return;
        }
        const n = c.seats[sel];
        const locked = c.locks[sel] !== undefined;
        selText.textContent = locked ? `${n} is locked in this seat.` : `${n} selected: tap another seat to swap or move.`;
        lockBtn.textContent = locked ? 'Unlock' : 'Lock in this seat';
        lockBtn.hidden = false;
        cancel.hidden = false;
    }

    function tapSeat(i) {
        const c = cls();
        msg.textContent = '';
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
                msg.textContent = '';
                selText.dataset.done = b ? `Swapped ${a} and ${b}.` : `Moved ${a}.`;
                sel = null;
                save();
            }
        }
        focusSeat = i;
        drawChart();
        if (selText.dataset.done) { selText.textContent = selText.dataset.done; delete selText.dataset.done; }
    }

    chart.addEventListener('click', (e) => {
        const b = e.target.closest('[data-seat]');
        if (b) tapSeat(Number(b.dataset.seat));
    });
    chart.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && sel !== null) { focusSeat = sel; sel = null; drawChart(); }
    });
    $('[data-st-cancel]').addEventListener('click', () => { focusSeat = sel; sel = null; drawChart(); });
    $('[data-st-lock]').addEventListener('click', () => {
        const c = cls();
        if (sel === null) return;
        const n = c.seats[sel];
        if (c.locks[sel] !== undefined) { delete c.locks[sel]; msg.textContent = ''; selText.dataset.done = `${n} is unlocked.`; } else { c.locks[sel] = n; selText.dataset.done = `${n} is locked: Mix seats leaves them here.`; }
        focusSeat = sel;
        sel = null;
        save();
        drawChart();
        selText.textContent = selText.dataset.done;
        delete selText.dataset.done;
    });

    // ---------- mix and sort ----------
    function seatAll(order) {
        const c = cls();
        const r = room();
        const a = assign({ names: names(), room: r, locks: c.locks, apart: c.apart, seed: newSeed(), order, sortBy: c.sort, back: c.back });
        c.seats = a.seats;
        sel = null;
        const notes = [];
        if (a.broken.length) {
            notes.push(order === 'alpha'
                ? `In A to Z order these sit together: ${a.broken.map((p) => p.join(' and ')).join('; ')}. Press Mix seats to keep them apart.`
                : `Could not keep apart ${a.broken.map((p) => p.join(' and ')).join('; ')}: the room has too few seats away from each other. Try Mix seats again, add seats, or choose another layout.`);
        }
        msg.textContent = notes.join(' ');
        h.used(order === 'alpha' ? 'sort' : 'mix');
        save();
        render();
        if (!notes.length) {
            const kept = c.apart.length && order !== 'alpha' ? ` Every keep-apart pair is apart.` : '';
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
    $$('[data-st-kind]').forEach((b) => b.addEventListener('click', () => {
        const kind = b.dataset.stKind;
        const n = names().length;
        // a new kind starts with room for the class
        setLayout(fitLayout({ ...cls().layout, kind, tables: Math.ceil(n / cls().layout.size), useats: n, inner: n > 22 }, n));
    }));
    $$('[data-st-num]').forEach((s) => s.addEventListener('change', () => setLayout({ [s.dataset.stNum]: Number(s.value) })));
    $$('[data-st-check]').forEach((s) => s.addEventListener('change', () => setLayout({ [s.dataset.stCheck]: s.checked })));
    $$('[data-st-teacher]').forEach((b) => b.addEventListener('click', () => setLayout({ teacher: b.dataset.stTeacher })));
    $('[data-st-fit]').addEventListener('click', () => setLayout(fitLayout(cls().layout, names().length)));
    $$('[data-st-view]').forEach((b) => b.addEventListener('click', () => { cls().view = b.dataset.stView; save(); render(); }));
    $$('[data-st-paper]').forEach((b) => b.addEventListener('click', () => { data.paper = b.dataset.stPaper; press('data-st-paper', data.paper); save(); }));
    $('[data-st-date]').addEventListener('change', (e) => { cls().date = /^\d{4}-\d{2}-\d{2}$/.test(e.target.value) ? e.target.value : ''; save(); });

    // ---------- the class ----------
    let listTimer = null;
    listIn.addEventListener('input', () => {
        clearTimeout(listTimer);
        listTimer = setTimeout(() => {
            const c = cls();
            const wasSample = c.seats && c.seats.some((n) => SAMPLE.includes(n)) && !parseNames(c.list).names.length;
            c.list = listIn.value.slice(0, 3000);
            if (wasSample && !isSample()) { c.seats = null; c.locks = {}; c.apart = []; c.picked = []; c.groups = null; }   // the sample makes way for the real class
            save();
            render();
        }, 300);
    });
    $('[data-st-name]').addEventListener('input', (e) => { cls().name = e.target.value.slice(0, 50); save(); drawClassMenu(); });
    $('[data-st-period]').addEventListener('input', (e) => { cls().period = e.target.value.slice(0, 30); save(); });
    $('[data-st-class]').addEventListener('change', (e) => { data.current = e.target.value; sel = null; msg.textContent = ''; save(); render(); });
    $('[data-st-add]').addEventListener('click', () => {
        if (data.classes.length >= MAX_CLASSES) { msg.textContent = `You can keep up to ${MAX_CLASSES} classes. Delete one to start another.`; return; }
        const c = blankClass('c' + Date.now().toString(36));
        c.layout = cleanLayout(cls().layout);
        c.view = cls().view;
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
    });

    function drawApart() {
        const c = cls();
        const list = names();
        for (const [s, first] of [[aSel, 'First student'], [bSel, 'Second student']]) {
            const keep = s.value;
            s.replaceChildren(el('option', '', first));
            s.firstChild.value = '';
            for (const n of list) { const o = el('option', '', n); o.value = n; s.append(o); }
            if (list.includes(keep)) s.value = keep;
        }
        const ul = $('[data-st-apart-list]');
        ul.replaceChildren(...c.apart.map(([a, b], i) => {
            const li = el('li');
            const btn = el('button');
            btn.type = 'button';
            btn.dataset.apart = String(i);
            btn.className = 'flex min-h-11 items-center gap-2 rounded-full border-2 border-rule bg-white px-3 text-sm font-bold hover:border-red';
            btn.setAttribute('aria-label', `Stop keeping ${a} and ${b} apart`);
            btn.append(el('span', '', `${a} ↔ ${b}`), el('span', 'font-size:1.2em;line-height:1;', '×'));
            btn.lastChild.className = 'text-red';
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
        $('[data-st-date]').value = c.date;
        $('[data-st-sort]').value = c.sort;
        $('[data-st-back]').checked = c.back;
        $('[data-st-count]').textContent = isSample()
            ? 'The chart shows sample names. Type or paste your class list to replace them.'
            : `${p.names.length} student${p.names.length === 1 ? '' : 's'}.` + (p.cut ? ` Only the first 60 are used (${p.cut} left out).` : '');
        const L = c.layout;
        press('data-st-kind', L.kind);
        press('data-st-teacher', L.teacher);
        press('data-st-view', c.view);
        press('data-st-paper', data.paper);
        $$('[data-st-for]').forEach((d) => { d.hidden = d.dataset.stFor !== L.kind; });
        $$('[data-st-num]').forEach((s) => { s.value = String(L[s.dataset.stNum]); });
        $$('[data-st-check]').forEach((s) => { s.checked = !!L[s.dataset.stCheck]; });
        $('[data-st-view-note]').textContent = VIEW_NOTE[c.view];
        drawChart();
        const count = room().seats.length;
        const n = names().length;
        $('[data-st-seats]').textContent = `${count} seats for ${n} students` + (count > n ? ` (${count - n} empty).` : count === n ? '.' : '.');
        $('[data-st-fit]').hidden = !unseated.length;
        if (unseated.length) msg.textContent = `No seat for ${unseated.length}: ${unseated.join(', ')}. Add rows or tables, or press Add seats for everyone.`;
        drawApart();
        drawPicker();
        drawGroups();
    }

    // ---------- printing ----------
    function chartPage() {
        const c = cls();
        const r = sync();
        const [W, H] = PAPER[data.paper];
        const p = el('div', `width:${W}mm;height:${H}mm;position:relative;box-sizing:border-box;overflow:hidden;background:#fff;color:#000;font-family:${FONT};`);
        const head = el('div', 'display:flex;align-items:flex-end;gap:6mm;height:13mm;padding-bottom:2mm;box-sizing:border-box;border-bottom:0.6mm solid #000;');
        const t = el('div', 'flex:1;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;');
        t.append(el('span', 'font-size:7.5mm;font-weight:800;', title()));
        if (c.period.trim()) t.append(el('span', 'font-size:5mm;font-weight:600;margin-left:4mm;', c.period.trim()));
        head.append(t);
        const date = el('div', 'font-size:4mm;white-space:nowrap;display:flex;align-items:flex-end;gap:2mm;', 'Date:');
        date.append(el('span', `display:inline-block;min-width:${c.date ? 0 : 45}mm;border-bottom:${c.date ? 0 : 0.3}mm solid #000;font-weight:700;`, longDate(c.date)));
        head.append(date);
        p.append(head);
        // the room, scaled to fill the space under the title
        const top = 16;
        const areaW = W;
        const areaH = H - top - 6;
        const pad = 4;
        const totalH = r.H + BAND;
        // desks may be drawn up to 1.6 times wider than deep, so a short room still fills a landscape page and names grow
        const sy = Math.min((areaW - 2 * pad) / r.W, (areaH - 2 * pad) / totalH, 44);
        const sx = Math.min((areaW - 2 * pad) / r.W, sy * 1.6);
        const rw = r.W * sx + 2 * pad;
        const rh = totalH * sy + 2 * pad;
        const box = el('div', `position:absolute;left:${(areaW - rw) / 2}mm;top:${top + (areaH - rh) / 2}mm;width:${rw}mm;height:${rh}mm;border:0.4mm solid #000;border-radius:3mm;box-sizing:border-box;`);
        const shift = c.view === 'student' ? BAND : 0;
        const s = sy;
        const at = (b) => { const q = place(b, r, c.view); return { x: pad + q.x * sx, y: pad + (q.y + shift) * sy, w: q.w * sx, h: q.h * sy }; };
        const front = el('div', `position:absolute;left:${pad}mm;right:${pad}mm;${c.view === 'student' ? `top:${pad}mm` : `bottom:${pad}mm`};height:${BAND * s * 0.75}mm;`
            + `background:#e9e9e9;border-radius:1.5mm;display:flex;align-items:center;justify-content:center;font-size:${Math.min(4, BAND * s * 0.4)}mm;font-weight:800;letter-spacing:1.2mm;`, 'FRONT OF ROOM');
        box.append(front);
        for (const tb of r.tables) {
            const q = at(tb);
            const d = el('div', `position:absolute;left:${q.x}mm;top:${q.y}mm;width:${q.w}mm;height:${q.h}mm;border:0.3mm dashed #777;border-radius:2mm;box-sizing:border-box;`);
            d.append(el('div', `position:absolute;left:0;top:${-Math.min(4.5, s * 0.28)}mm;font-size:${Math.min(3.4, s * 0.17)}mm;color:#444;font-weight:700;white-space:nowrap;`, `Table ${tb.n}`));
            box.append(d);
        }
        if (r.teacher) {
            const q = at(r.teacher);
            box.append(el('div', `position:absolute;left:${q.x}mm;top:${q.y}mm;width:${q.w}mm;height:${q.h}mm;border:0.5mm solid #000;border-radius:1.5mm;box-sizing:border-box;`
                + `background:#f2f2f2;display:flex;align-items:center;justify-content:center;font-size:${Math.min(5, q.h * 0.36)}mm;font-weight:800;`, 'Teacher'));
        }
        r.seats.forEach((seat, i) => {
            const q = at(seat);
            const name = c.seats[i];
            const d = el('div', `position:absolute;left:${q.x}mm;top:${q.y}mm;width:${q.w}mm;height:${q.h}mm;box-sizing:border-box;border-radius:1.5mm;`
                + `border:${name ? '0.45mm solid #000' : '0.3mm dashed #999'};display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;overflow:hidden;line-height:1.08;`);
            if (name) {
                const f = fitName(name, q.w - 1.5, q.h - 1);
                f.lines.forEach((l) => d.append(el('span', `display:block;font-size:${Math.min(9, f.size)}mm;font-weight:800;white-space:nowrap;`, l)));
            }
            box.append(d);
        });
        p.append(box);
        p.append(el('div', 'position:absolute;left:0;right:0;bottom:0;text-align:center;font-size:2.6mm;color:#555;', 'Free seating chart maker at hatpakha.com'));
        return p;
    }

    function groupsPage() {
        const c = cls();
        const [H, W] = PAPER[data.paper];   // portrait: the landscape sizes turned
        const p = el('div', `width:${W}mm;min-height:${H - 10}mm;position:relative;box-sizing:border-box;background:#fff;color:#000;font-family:${FONT};`);
        const head = el('div', 'display:flex;align-items:flex-end;gap:6mm;padding-bottom:2mm;border-bottom:0.6mm solid #000;');
        head.append(el('div', 'flex:1;font-size:7mm;font-weight:800;', `Groups: ${title()}${c.period.trim() ? ', ' + c.period.trim() : ''}`));
        if (c.date) head.append(el('div', 'font-size:4mm;', longDate(c.date)));
        p.append(head);
        const groups = c.groups ?? [];
        const most = Math.max(1, ...groups.map((g) => g.length));
        const cols = groups.length > 6 || most < 4 ? 3 : 2;
        const grid = el('div', `margin-top:5mm;display:grid;grid-template-columns:repeat(${cols},1fr);gap:4mm;`);
        groups.forEach((g, i) => {
            const b = el('div', 'border:0.45mm solid #000;border-radius:2mm;padding:2.5mm 3.5mm;break-inside:avoid;');
            b.append(el('div', 'font-size:4.6mm;font-weight:800;border-bottom:0.3mm solid #999;padding-bottom:1mm;margin-bottom:1.5mm;', `Group ${i + 1}`));
            for (const n of g) b.append(el('div', `font-size:${cols === 3 ? 4.6 : 5.4}mm;line-height:1.45;`, n));
            grid.append(b);
        });
        p.append(grid);
        p.append(el('div', 'margin-top:6mm;text-align:center;font-size:2.6mm;color:#555;', 'Free random group maker at hatpakha.com'));
        return p;
    }

    h.printOnly(() => (printWhat === 'groups' ? groupsPage() : chartPage()), () => data.paper);
    // printOnly sets a portrait page; this later rule turns the chart landscape (same rule, later in the page, wins)
    const pageStyle = document.createElement('style');
    document.head.append(pageStyle);
    addEventListener('beforeprint', () => {
        pageStyle.textContent = `@page { size: ${data.paper === 'letter' ? 'letter' : 'A4'} ${printWhat === 'groups' ? 'portrait' : 'landscape'}; margin: 10mm; }`;
    });
    addEventListener('afterprint', () => { printWhat = 'chart'; });
    $('[data-st-print]').addEventListener('click', () => { printWhat = 'chart'; window.print(); });

    // ---------- the name picker ----------
    const pkName = $('[data-pk-name]');
    const reduce = () => { try { return matchMedia('(prefers-reduced-motion: reduce)').matches; } catch (e) { return true; } };
    let spinning = false;
    function drawPicker(said = null) {
        const c = cls();
        const list = names();
        const done = c.picked.filter((n) => list.includes(n));
        $('[data-pk-info]').textContent = said ?? `${done.length} of ${list.length} picked, ${list.length - done.length} left.`;
        $('[data-pk-list]').replaceChildren(...done.map((n) => { const li = el('li', '', n); li.className = 'rounded-full bg-paper px-3 py-1 font-bold'; return li; }));
        if (!done.length && !spinning) pkName.textContent = '?';
    }
    $('[data-pk-go]').addEventListener('click', () => {
        if (spinning) return;
        const c = cls();
        const list = names();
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
        press('data-gr-by', c.gby);
        $('[data-gr-n]').value = String(c.gn);
        $('[data-gr-n-label]').textContent = c.gby === 'count' ? 'Number of groups' : 'Students per group';
        $('[data-gr-apart]').checked = c.gapart;
        const list = new Set(names());
        // a saved set of groups is shown only while it still matches the list
        const groups = c.groups && c.groups.flat().length === list.size && c.groups.flat().every((n) => list.has(n)) ? c.groups : null;
        grOut.replaceChildren(...(groups ?? []).map((g, i) => {
            const b = el('div');
            b.className = 'rounded-2xl border-2 border-navy bg-white p-3';
            const hd = el('h3', '', `Group ${i + 1}`);
            hd.className = 'font-display text-lg font-extrabold text-red';
            const ul = el('ul');
            ul.className = 'mt-1 space-y-0.5 text-lg font-bold';
            g.forEach((n) => ul.append(el('li', '', n)));
            b.append(hd, ul);
            return b;
        }));
        $('[data-gr-copy]').disabled = !groups;
        $('[data-gr-print]').disabled = !groups;
    }
    $$('[data-gr-by]').forEach((b) => b.addEventListener('click', () => { cls().gby = b.dataset.grBy; save(); drawGroups(); }));
    $('[data-gr-n]').addEventListener('change', (e) => { cls().gn = Math.min(15, Math.max(2, Number(e.target.value) || 4)); save(); });
    $('[data-gr-apart]').addEventListener('change', (e) => { cls().gapart = e.target.checked; save(); });
    $('[data-gr-go]').addEventListener('click', () => {
        const c = cls();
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
    $('[data-gr-print]').addEventListener('click', () => { printWhat = 'groups'; window.print(); });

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

    addEventListener('resize', () => { clearTimeout(resizeTimer); resizeTimer = setTimeout(drawChart, 150); });
    render();
}
