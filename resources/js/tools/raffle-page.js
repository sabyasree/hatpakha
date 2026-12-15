// D432 Raffle ticket generator: the page (resources/views/printables/raffle-ticket-generator.blade.php). The rules are in ./raffle.js.
// Tickets are drawn with inline styles in millimetres, so the screen preview and the printed sheet are the same drawing.
// Colours are the logo palette only (docs/DESIGN.md); white text only on navy or red. User text goes in through .textContent only.
import {
    normalise, ticketNumbers, grid, ticketSize, sheets, backSlots, slipLayout, drawWhen, formatPrice, PAPER, FOOT, MAX_TICKETS,
} from './raffle.js';

const KEY = 'hp.raffle';
const C = { navy: '#13212C', red: '#CB1B32', redDark: '#7A1022', peach: '#EFC08D', peachLight: '#FBEBD8', sky: '#2DAAE2', skyTint: '#DDF1FA', paper: '#FFFBF4', ink2: '#4D5A63', rule: '#E8DCCB', white: '#fff' };
const SANS = 'Arial, Helvetica, sans-serif';
const SERIF = 'Georgia, "Times New Roman", serif';
const EXACT = '-webkit-print-color-adjust:exact;print-color-adjust:exact;';
const SAMPLE = {
    event: 'Spring Fundraiser Raffle', prize: 'Grand prize: Gift basket', date: '', time: '', place: '', currency: '$', price: '5',
    org: '', small: 'Need not be present to win', prefix: '', back: '',
    start: 1, count: 100, pad: 4, lines: ['name', 'phone'], style: 'classic', per: 8, paper: 'letter', slips: false, stack: false, backside: false,
};
const LINES = { name: 'Name', phone: 'Phone', email: 'Email', address: 'Address' };

/**
 * The four designs. Each says how the stub and the ticket are filled and coloured, and which face the event name is set in.
 * The kicker is the small line above the event name.
 */
const STYLES = {
    classic: { font: SERIF, weight: 700, italic: false, main: C.peachLight, stub: C.paper, text: C.navy, accent: C.red, num: C.red, line: C.navy, border: C.navy, frame: true, notches: true, kicker: 'RAFFLE TICKET' },
    bold: { font: SANS, weight: 900, italic: false, main: C.navy, stub: C.white, text: C.white, accent: C.peach, num: C.peach, line: C.navy, border: C.navy, band: true, kicker: 'RAFFLE' },
    festive: { font: SERIF, weight: 700, italic: true, main: C.skyTint, stub: C.peachLight, text: C.navy, accent: C.red, num: C.red, line: C.navy, border: C.sky, confetti: true, kicker: '★ RAFFLE TICKET' },
    minimal: { font: SANS, weight: 700, italic: false, main: C.white, stub: C.white, text: C.navy, accent: C.navy, num: C.navy, line: C.navy, border: C.navy, kicker: 'RAFFLE TICKET' },
};

const el = (tag, style = '', text = null) => {
    const e = document.createElement(tag);
    if (style) e.style.cssText = style;
    if (text !== null) e.textContent = text;
    return e;
};
const one = 'white-space:nowrap;overflow:hidden;text-overflow:ellipsis;';
const clamp2 = 'display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;';

// text is measured in the face it prints in, so the event name fills its line without spilling
let ctx = null;
const em = (t, font, weight, italic) => {
    ctx ??= document.createElement('canvas').getContext('2d');
    ctx.font = `${italic ? 'italic ' : ''}${weight} 100px ${font}`;
    return ctx.measureText(t).width / 100;
};
// a little short of the room: the browser's own text drawing runs about 1% wider than the canvas measure
const fit = (t, room, max, s) => Math.max(2.2, Math.min(max, (room * 0.96) / Math.max(em(t, s.font, s.weight, s.italic), 0.5)));

/** a few confetti dots and stars for the festive design, drawn as SVG in the palette */
function confetti(w, h) {
    const ns = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('viewBox', `0 0 ${w} ${h}`);
    svg.setAttribute('aria-hidden', 'true');
    svg.style.cssText = `position:absolute;inset:0;width:${w}mm;height:${h}mm;pointer-events:none;`;
    // only along the edges, clear of the number and the price
    const dots = [[0.025, 0.1, C.red], [0.06, 0.035, C.peach], [0.975, 0.42, C.sky], [0.985, 0.55, C.red], [0.97, 0.68, C.peach],
        [0.02, 0.6, C.sky], [0.03, 0.93, C.red], [0.45, 0.97, C.peach], [0.55, 0.035, C.sky]];
    for (const [x, y, c] of dots) {
        const d = document.createElementNS(ns, 'circle');
        d.setAttribute('cx', String(x * w)); d.setAttribute('cy', String(y * h)); d.setAttribute('r', String(Math.max(0.6, h * 0.018))); d.setAttribute('fill', c);
        svg.append(d);
    }
    for (const [x, y, c] of [[0.025, 0.4, C.peach], [0.975, 0.28, C.sky]]) {
        const r = h * 0.035;
        const pts = Array.from({ length: 10 }, (_, i) => {
            const a = -Math.PI / 2 + i * Math.PI / 5;
            const rr = i % 2 ? r * 0.45 : r;
            return `${(x * w + rr * Math.cos(a)).toFixed(2)},${(y * h + rr * Math.sin(a)).toFixed(2)}`;
        });
        const p = document.createElementNS(ns, 'polygon');
        p.setAttribute('points', pts.join(' ')); p.setAttribute('fill', c);
        svg.append(p);
    }
    return svg;
}

export function init(root, h) {
    const $ = (s) => root.querySelector(s);
    const loaded = h.store.get(KEY, null);
    const st = { ...SAMPLE };
    if (loaded && typeof loaded === 'object') {
        for (const k of ['event', 'prize', 'date', 'time', 'place', 'currency', 'price', 'org', 'small', 'prefix', 'back']) if (typeof loaded[k] === 'string') st[k] = loaded[k];
        for (const k of ['slips', 'stack', 'backside']) if (typeof loaded[k] === 'boolean') st[k] = loaded[k];
        if (Array.isArray(loaded.lines)) st.lines = Object.keys(LINES).filter((k) => loaded.lines.includes(k));
        if (STYLES[loaded.style]) st.style = loaded.style;
        Object.assign(st, (({ start, count, pad, per, paper }) => ({ start, count, pad, per, paper }))(normalise({ ...st, ...loaded })));
    }
    const msg = $('[data-rf-msg]');
    const info = $('[data-rf-info]');
    const preview = $('[data-rf-preview]');
    const box = $('[data-rf-box]');
    const scaleBox = $('[data-rf-scale]');
    const pageEl = $('[data-rf-page]');
    const pageBoxEl = $('[data-rf-pagebox]');
    const pageScale = $('[data-rf-pagescale]');
    let printWhat = 'tickets';
    let timer = null;

    // the preview says it is the sample until the reader changes something (or comes back with saved settings)
    const label = $('[data-rf-label]');
    let sample = !(loaded && typeof loaded === 'object');
    const showLabel = () => { label.textContent = sample ? 'Sample — type your details below' : 'Your ticket (changes as you type)'; };
    const edited = () => { if (sample) { sample = false; showLabel(); } };
    const save = () => { if (!sample) h.store.set(KEY, st); };
    const press = (attr, value) => root.querySelectorAll(`[${attr}]`).forEach((b) => b.setAttribute('aria-pressed', String(b.getAttribute(attr) === String(value))));
    const opts = () => normalise(st);
    const numbers = () => ticketNumbers(opts());

    // ---- one ticket ----
    /** the ticket for `num`, filling a slot of w × h mm (the dashed cut line is the slot's edge); `back` draws its back */
    function ticket(num, w, hh, back = false) {
        const s = STYLES[st.style] ?? STYLES.classic;
        const g = 1.6;   // clear space between the cut line and the ticket
        const tw = w - 2 * g;
        const th = hh - 2 * g;
        const stubW = ticketSize(st.paper, st.per).stub - g;
        const u = th;    // most sizes follow the ticket's height
        const slot = el('div', `position:relative;width:${w}mm;height:${hh}mm;box-sizing:border-box;border:0.2mm dashed ${C.ink2};${EXACT}`);
        const t = el('div', `position:absolute;left:${g}mm;top:${g}mm;width:${tw}mm;height:${th}mm;box-sizing:border-box;display:flex;${back ? 'flex-direction:row-reverse;' : ''}`
            + `border:${s === STYLES.minimal ? 0.3 : 0.45}mm solid ${s.border};border-radius:1.8mm;overflow:hidden;color:${C.navy};font-family:${SANS};background:${C.white};${EXACT}`);
        const stub = el('div', `position:relative;width:${stubW}mm;flex:none;box-sizing:border-box;padding:${u * 0.05}mm ${2}mm ${u * 0.04}mm;display:flex;flex-direction:column;background:${back ? C.white : s.stub};${EXACT}`);
        const mainW = tw - stubW;
        const main = el('div', `position:relative;flex:1;min-width:0;box-sizing:border-box;padding:${u * 0.06}mm ${u * 0.07}mm ${u * 0.05}mm;display:flex;flex-direction:column;`
            + `background:${back ? C.white : s.main};color:${back ? C.navy : s.text};border-${back ? 'right' : 'left'}:0.4mm dashed ${s.line};${EXACT}`);
        t.append(stub, main);
        slot.append(t);

        if (back) {
            main.style.justifyContent = 'center';
            main.style.textAlign = 'center';
            const text = st.back.trim() || 'Thank you for your support!';
            const fs = Math.min(u * 0.075, 3.6, Math.sqrt((mainW * th * 0.55) / Math.max(20, text.length) / 0.5));
            main.append(el('div', `font-size:${fs}mm;line-height:1.3;white-space:pre-line;overflow:hidden;max-height:${th * 0.72}mm;`, text));
            main.append(el('div', `margin-top:${u * 0.05}mm;font-size:${Math.min(2.8, u * 0.06)}mm;font-weight:700;color:${C.ink2};`, `Ticket No. ${num}`));
            return slot;
        }

        // the stub: the number, the event in small type, and lines for the buyer
        stub.append(el('div', `font-size:${Math.min(2.3, u * 0.05)}mm;font-weight:700;letter-spacing:0.2mm;color:${C.ink2};`, 'KEEP THIS STUB'));
        stub.append(el('div', `font-size:${Math.min(5.2, u * 0.11, fit(`No. ${num}`, stubW - 4.5, 9, { font: SANS, weight: 900 }))}mm;font-weight:900;line-height:1.15;color:${s.num === C.peach ? C.red : s.num};${one}`, `No. ${num}`));
        if (st.event.trim()) stub.append(el('div', `font-size:${Math.min(2.4, u * 0.05)}mm;line-height:1.25;color:${C.ink2};${clamp2}`, st.event.trim()));
        const lines = el('div', 'flex:1;display:flex;flex-direction:column;justify-content:space-evenly;min-height:0;');
        for (const k of st.lines) {
            const row = el('div', `display:flex;align-items:flex-end;gap:0.8mm;font-size:${Math.min(2.5, u * 0.052)}mm;font-weight:700;`);
            row.append(el('span', '', LINES[k]), el('span', `flex:1;border-bottom:0.25mm solid ${C.navy};height:${Math.min(2.5, u * 0.05)}mm;`));
            lines.append(row);
        }
        if (!st.lines.length) lines.append(el('div', `font-size:${Math.min(2.4, u * 0.05)}mm;color:${C.ink2};`, 'Tear off and keep with the drum'));
        stub.append(lines);

        // the ticket
        if (s.confetti) main.append(confetti(mainW, th));
        if (s.frame) main.append(el('div', `position:absolute;inset:${u * 0.035}mm;border:0.3mm solid ${C.red};outline:0.3mm solid ${C.red};outline-offset:0.5mm;border-radius:1mm;pointer-events:none;`));
        const inner = el('div', `position:relative;flex:1;min-height:0;display:flex;flex-direction:column;${s.frame ? `padding:${u * 0.02}mm ${u * 0.03}mm;` : ''}`);
        main.append(inner);
        const roomW = mainW - u * 0.14 - (s.frame ? u * 0.06 : 0);
        const top = el('div', 'display:flex;justify-content:space-between;align-items:baseline;gap:2mm;');
        top.append(el('span', `min-width:0;font-size:${Math.min(2.4, u * 0.05)}mm;font-weight:800;letter-spacing:0.35mm;color:${s.accent};${one}`, s.kicker));
        const numTag = el('span', `font-size:${Math.min(4.2, u * 0.085)}mm;font-weight:900;color:${s.num};white-space:nowrap;`, `No. ${num}`);
        top.append(numTag);
        inner.append(top);
        const ev = st.event.trim() || 'Raffle';
        // one line when the name is short enough to read well; a long name takes two lines in a larger size
        let evSize = fit(ev, roomW, u * 0.16, s);
        let evWrap = one;
        if (evSize < u * 0.1 && ev.includes(' ')) {
            // the largest size at which the words, wrapped as the browser wraps them, take two lines at most
            const room = roomW * 0.9;   // wrapping in the browser breaks a little earlier than the canvas sum, so keep some slack
            const words = ev.split(/\s+/);
            let fs = u * 0.115;
            for (let i = 0; i < 40 && fs > evSize; i++) {
                let lines = 1;
                let line = 0;
                for (const w of words) {
                    const add = em(line ? ' ' + w : w, s.font, s.weight, s.italic) * fs;
                    if (line && line + add > room) { lines++; line = em(w, s.font, s.weight, s.italic) * fs; } else line += add;
                }
                if (lines <= 2 && Math.max(...words.map((w) => em(w, s.font, s.weight, s.italic))) * fs <= room) break;
                fs *= 0.95;
            }
            evSize = Math.max(evSize, fs);
            evWrap = clamp2;
        }
        inner.append(el('div', `margin-top:${u * 0.015}mm;font-family:${s.font};font-weight:${s.weight};${s.italic ? 'font-style:italic;' : ''}font-size:${evSize}mm;line-height:1.1;${evWrap}`, ev));
        if (st.prize.trim()) {
            inner.append(el('div', `margin-top:${u * 0.015}mm;font-size:${Math.min(3.6, u * 0.07)}mm;font-weight:700;line-height:1.2;color:${s.band ? C.white : C.navy};`
                + clamp2, st.prize.trim()));
        }
        const when = drawWhen(st.date, st.time).replace(/ at /, ' at\u00a0').replace(/ (AM|PM)$/, '\u00a0$1');
        const detail = el('div', `margin-top:auto;padding-top:${u * 0.02}mm;font-size:${Math.min(2.9, u * 0.058)}mm;line-height:1.35;`);
        const row = (label, value, blank = false) => {
            const d = el('div', 'display:flex;gap:1mm;align-items:baseline;');
            d.append(el('b', `color:${s.accent};flex:none;`, label));
            d.append(blank ? el('span', `flex:1;align-self:flex-end;border-bottom:0.25mm solid ${s.band ? C.white : C.navy};margin-bottom:0.6mm;`) : el('span', `min-width:0;${clamp2}`, value));
            return d;
        };
        detail.append(row('Draw:', when, !when));
        if (st.place.trim()) detail.append(row('Place:', st.place.trim()));
        inner.append(detail);
        const foot = el('div', `display:flex;align-items:flex-end;justify-content:space-between;gap:2mm;margin-top:${u * 0.02}mm;`);
        const fine = el('div', `min-width:0;font-size:${Math.min(2.3, u * 0.046)}mm;line-height:1.3;color:${s.band ? C.peachLight : C.ink2};`);
        if (st.org.trim()) fine.append(el('div', clamp2, st.org.trim()));
        if (st.small.trim()) fine.append(el('div', `${one}font-style:italic;`, st.small.trim()));
        foot.append(fine);
        const price = formatPrice(st.currency, st.price);
        if (price) {
            const red = s !== STYLES.minimal;
            foot.append(el('div', `flex:none;max-width:45%;${one}padding:${u * 0.012}mm ${u * 0.04}mm;border-radius:${u * 0.06}mm;font-size:${Math.min(3.6, u * 0.072)}mm;font-weight:900;`
                + (red ? `background:${C.red};color:${C.white};` : `border:0.3mm solid ${C.navy};`) + EXACT, price));
        }
        inner.append(foot);

        // half-moon notches where the stub tears off
        if (s.notches) {
            const r = Math.min(2.2, u * 0.045);
            for (const y of [-r, th - r]) slot.append(el('div', `position:absolute;left:${g + stubW - r}mm;top:${g + y}mm;width:${2 * r}mm;height:${2 * r}mm;border-radius:50%;background:${C.white};border:0.45mm solid ${s.border};box-sizing:border-box;clip-path:inset(${y < 0 ? '50% 0 0 0' : '0 0 50% 0'});${EXACT}`));
        }
        return slot;
    }

    // ---- the printed sheets ----
    const pageBox = (last) => {
        const [w, hh] = PAPER[st.paper];
        return el('div', `width:${w}mm;height:${hh}mm;position:relative;box-sizing:border-box;overflow:hidden;background:#fff;color:${C.navy};font-family:${SANS};`
            + (last ? '' : 'break-after:page;page-break-after:always;'));
    };
    const credit = (text) => el('div', `position:absolute;left:0;right:0;bottom:0;height:${FOOT - 1}mm;line-height:${FOOT - 1}mm;text-align:center;font-size:2.4mm;color:${C.ink2};`, text);

    function ticketPages(nums, onlyFirst = false) {
        const { cols, rows } = grid(st.per);
        const { w, h: th } = ticketSize(st.paper, st.per);
        const list = sheets(nums.length, st.per, st.stack);
        const out = [];
        const make = (slots, back) => {
            const page = pageBox(false);
            const g = el('div', `display:grid;grid-template-columns:repeat(${cols},${w}mm);grid-template-rows:repeat(${rows},${th}mm);`);
            const order = back ? backSlots(st.per).map((i) => slots[i]) : slots;
            for (const i of order) g.append(i === null ? el('div') : ticket(nums[i], w, th, back));
            page.append(g, credit(back ? 'Back of the tickets: print on the other side, flipped on the long edge' : 'Free raffle tickets from hatpakha.com'));
            return page;
        };
        for (const slots of (onlyFirst ? list.slice(0, 1) : list)) {
            out.push(make(slots, false));
            if (st.backside && !onlyFirst) out.push(make(slots, true));
        }
        return out;
    }

    function slipPagesFor(nums) {
        const L = slipLayout(st.paper);
        const [W] = PAPER[st.paper];
        const out = [];
        const ev = st.event.trim();
        for (let s = 0, p = 0; s < nums.length; s += L.per, p++) {
            const page = pageBox(false);
            page.append(el('div', `height:10mm;font-size:4.2mm;font-weight:800;text-align:center;line-height:5mm;`, `${ev || 'Raffle'}: draw slips${p ? ' (continued)' : ''}`));
            page.firstChild.append(el('div', `font-size:2.8mm;font-weight:400;color:${C.ink2};`, 'Cut apart, fold each slip the same way, and put in only the numbers that were sold.'));
            const g = el('div', `margin-top:2mm;display:grid;grid-template-columns:repeat(${L.cols},${W / L.cols}mm);grid-auto-rows:${L.h}mm;`);
            for (const n of nums.slice(s, s + L.per)) {
                const c = el('div', `box-sizing:border-box;border:0.2mm dashed ${C.ink2};display:flex;flex-direction:column;align-items:center;justify-content:center;`);
                c.append(el('div', `font-size:${Math.min(7, fit(n, L.w - 6, 7, { font: SANS, weight: 900 }))}mm;font-weight:900;line-height:1.1;`, n));
                if (ev) c.append(el('div', `max-width:${L.w - 4}mm;font-size:2.2mm;color:${C.ink2};${one}`, ev));
                g.append(c);
            }
            page.append(g, credit('Free raffle tickets from hatpakha.com'));
            out.push(page);
        }
        return out;
    }

    const printDoc = () => {
        const doc = el('div', 'background:#fff;');
        const nums = numbers();
        const pages = printWhat === 'slips' ? slipPagesFor(nums) : [...ticketPages(nums), ...(st.slips ? slipPagesFor(nums) : [])];
        pages.at(-1)?.style.removeProperty('break-after');
        pages.at(-1)?.style.removeProperty('page-break-after');
        doc.append(...pages);
        return doc;
    };

    // ---- the screen ----
    const fitBox = (outer, inner, node, pad) => {
        if (!node) return;
        const s = Math.min(pad === 16 ? 2.2 : 1, (outer.clientWidth - pad) / node.offsetWidth);
        inner.style.transform = `scale(${s})`;
        inner.style.width = node.offsetWidth * s + 'px';
        inner.style.height = node.offsetHeight * s + 'px';
    };
    const fitAll = () => { fitBox(box, scaleBox, preview.firstElementChild, 16); fitBox(pageBoxEl, pageScale, pageEl.firstElementChild, 4); };

    function draw() {
        clearTimeout(timer);
        const o = opts();
        const nums = numbers();
        const { w, h: th } = ticketSize(st.paper, st.per);
        preview.replaceChildren(ticket(nums[0], w, th));
        pageEl.replaceChildren(ticketPages(nums, true)[0]);
        const pages = Math.ceil(nums.length / o.per);
        const sheetsTotal = pages * (st.backside ? 2 : 1) + (st.slips ? Math.ceil(nums.length / slipLayout(st.paper).per) : 0);
        info.textContent = `${nums.length} ticket${nums.length > 1 ? 's' : ''}, numbered ${nums[0]} to ${nums.at(-1)}. `
            + `${pages} page${pages > 1 ? 's' : ''} of ${o.per}` + (st.backside ? ' with their backs' : '') + (st.slips ? ', then the draw slips' : '')
            + (sheetsTotal !== pages ? ` (${sheetsTotal} sheets in all).` : '.');
        fitAll();
        save();
    }
    const redraw = () => { clearTimeout(timer); timer = setTimeout(draw, 150); };

    h.printOnly(printDoc, () => st.paper);
    const go = (what) => {
        draw();
        printWhat = what;
        msg.textContent = '';
        window.print();
    };
    addEventListener('afterprint', () => { printWhat = 'tickets'; });   // the browser's own Print prints the tickets
    root.querySelectorAll('[data-rf-print]').forEach((b) => b.addEventListener('click', () => go('tickets')));
    root.querySelectorAll('[data-rf-print-slips]').forEach((b) => b.addEventListener('click', () => go('slips')));

    // ---- the controls ----
    const texts = root.querySelectorAll('[data-rf]');
    texts.forEach((i) => i.addEventListener('input', () => { st[i.dataset.rf] = i.value; redraw(); }));
    root.querySelectorAll('[data-rf-small]').forEach((b) => b.addEventListener('click', () => {
        st.small = b.dataset.rfSmall; $('[data-rf="small"]').value = st.small; draw();
    }));
    const startIn = $('[data-rf-start]');
    const countIn = $('[data-rf-count]');
    startIn.addEventListener('input', () => { if (startIn.value.trim() !== '') { st.start = normalise({ start: startIn.value }).start; redraw(); } });
    startIn.addEventListener('change', () => { startIn.value = String(st.start); });
    countIn.addEventListener('input', () => {
        const n = Math.floor(+countIn.value);
        if (!n) return;
        st.count = Math.min(MAX_TICKETS, Math.max(1, n));
        msg.textContent = n > MAX_TICKETS ? `At most ${MAX_TICKETS} tickets in one go: print a second run starting at ${st.start + MAX_TICKETS}.` : '';
        redraw();
    });
    countIn.addEventListener('change', () => { countIn.value = String(st.count); });
    const chips = [['data-rf-pad', 'pad', Number], ['data-rf-style', 'style', String], ['data-rf-per', 'per', Number], ['data-rf-paper', 'paper', String]];
    for (const [attr, key, cast] of chips) {
        root.querySelectorAll(`[${attr}]`).forEach((b) => b.addEventListener('click', () => { st[key] = cast(b.getAttribute(attr)); press(attr, st[key]); draw(); }));
    }
    root.querySelectorAll('[data-rf-line]').forEach((c) => c.addEventListener('change', () => {
        st.lines = Object.keys(LINES).filter((k) => root.querySelector(`[data-rf-line="${k}"]`).checked);
        draw();
    }));
    const backBox = $('[data-rf-backbox]');
    $('[data-rf-slips]').addEventListener('change', (e) => { st.slips = e.target.checked; draw(); });
    $('[data-rf-stack]').addEventListener('change', (e) => { st.stack = e.target.checked; draw(); });
    $('[data-rf-back]').addEventListener('change', (e) => { st.backside = e.target.checked; backBox.hidden = !st.backside; draw(); });
    addEventListener('resize', fitAll);

    const fill = () => {
        texts.forEach((i) => { i.value = st[i.dataset.rf] ?? ''; });
        startIn.value = String(st.start);
        countIn.value = String(st.count);
        root.querySelectorAll('[data-rf-line]').forEach((c) => { c.checked = st.lines.includes(c.dataset.rfLine); });
        $('[data-rf-slips]').checked = st.slips;
        $('[data-rf-stack]').checked = st.stack;
        $('[data-rf-back]').checked = st.backside;
        backBox.hidden = !st.backside;
        for (const [attr, key] of chips) press(attr, st[key]);
    };
    // any edit in the form (typing, a choice, a tick) makes it the reader's own ticket; reset makes it the sample again
    for (const ev of ['input', 'change']) root.addEventListener(ev, edited);
    root.addEventListener('click', (e) => { if (e.target.closest('[data-rf-small],[data-rf-pad],[data-rf-style],[data-rf-per],[data-rf-paper]')) edited(); }, true);
    $('[data-rf-reset]').addEventListener('click', () => {
        Object.assign(st, SAMPLE, { lines: [...SAMPLE.lines] });
        sample = true;
        showLabel();
        try { localStorage.removeItem(KEY); } catch (e) { /* private window */ }
        fill();
        draw();
        msg.textContent = '';
        info.textContent = 'Back to the sample ticket. ' + info.textContent;
    });

    fill();
    showLabel();
    draw();
}
