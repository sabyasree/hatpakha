// D432/D433 Raffle ticket generator: the page (resources/views/printables/raffle-ticket-generator.blade.php). The rules are in
// ./raffle.js; the ticket's look in resources/css/tools/raffle.css (sized in cqw, so the preview, the design thumbnails and the
// printed sheet are one drawing). Site fonts on paper; the print waits for them. User text goes in through .textContent only.
// Empty state (D433): nothing is pre-filled; an empty ticket is still a usable generic ticket ("Raffle", write-in lines).
import '../../css/tools/raffle.css';
import {
    normalise, ticketNumbers, grid, ticketSize, sheets, backSlots, slipLayout, slipPages, drawWhen, formatPrice, orientation,
    MAX_TICKETS, FOOT, MARK,
} from './raffle.js';

const KEY = 'hp.raffle';
const DEFAULTS = {
    event: '', prize: '', date: '', time: '', place: '', currency: '$', price: '', org: '', small: '', prefix: '', back: '',
    start: 1, count: 100, pad: 4, lines: ['name', 'phone'], style: 'classic', per: 8, paper: 'letter', slips: false, stack: false, backside: false,
};
const LINES = { name: 'Name', phone: 'Phone', email: 'Email', address: 'Address' };
const STYLES = ['classic', 'bold', 'festive', 'minimal'];
const PAPERS = { letter: 'US Letter', a4: 'A4' };
const TEXTS = ['event', 'prize', 'date', 'time', 'place', 'currency', 'price', 'org', 'small', 'prefix', 'back'];

// the hatpakha fan (the logo's hand-fan; the same geometry as resources/views/components/fan.blade.php), as a watermark
const FAN = (() => {
    let d = '';
    for (let k = 0; k < 16; k++) {
        const p = (a) => `${(100 + 98 * Math.cos(a)).toFixed(2)} ${(100 + 98 * Math.sin(a)).toFixed(2)}`;
        d += `<path d="M100 100 L${p(Math.PI + Math.PI * k / 16)} A98 98 0 0 1 ${p(Math.PI + Math.PI * (k + 1) / 16)} Z" fill="${k % 2 ? '#F08D90' : '#CB1B32'}"/>`;
    }
    return `<svg class="rt-fan" viewBox="0 0 200 100" aria-hidden="true">${d}<path d="M62 100 A38 38 0 0 1 138 100 Z" fill="#EFC08D"/></svg>`;
})();

const el = (tag, cls = '', text = null) => {
    const e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text !== null) e.textContent = text;
    return e;
};
const no = (num, cls = 'rt-no') => {
    const d = el('div', cls + (num.length > 6 ? ' is-long' : ''));
    d.append(el('small', '', 'No.'), document.createTextNode(num));
    return d;
};
/** "Prize ___" when empty, "Prize Gift basket" when filled */
const labelled = (cls, label, value) => {
    const d = el('div', cls + (value ? '' : ' rt-blank'));
    d.append(el('span', 'rt-lbl', label));
    if (value) d.append(el('span', '', value));
    return d;
};

export function init(root, h) {
    const $ = (s) => root.querySelector(s);
    const $$ = (s) => [...root.querySelectorAll(s)];
    const st = { ...DEFAULTS, lines: [...DEFAULTS.lines] };
    const loaded = h.store.get(KEY, null);
    if (loaded && typeof loaded === 'object') {
        for (const k of TEXTS) if (typeof loaded[k] === 'string') st[k] = loaded[k];
        for (const k of ['slips', 'stack', 'backside']) if (typeof loaded[k] === 'boolean') st[k] = loaded[k];
        if (Array.isArray(loaded.lines)) st.lines = Object.keys(LINES).filter((k) => loaded.lines.includes(k));
        if (STYLES.includes(loaded.style)) st.style = loaded.style;
        Object.assign(st, (({ start, count, pad, per, paper }) => ({ start, count, pad, per, paper }))(normalise({ ...st, ...loaded })));
    }
    const msg = $('[data-rf-msg]');
    let printWhat = 'tickets';
    let timer = null;
    const opts = () => normalise(st);
    const numbers = () => ticketNumbers(opts());

    // ---- one ticket ----
    function ticket(num, style = st.style) {
        const t = el('div', `rt rt-${style}`);
        const stub = el('div', 'rt-stub');
        stub.append(el('div', 'rt-kick', 'Keep this stub'), no(num));
        if (st.event.trim()) stub.append(el('div', 'rt-ev', st.event.trim()));
        const lines = el('div', 'rt-lines');
        for (const k of st.lines) lines.append(el('div', 'rt-line', LINES[k]));
        if (!st.lines.length) lines.append(el('div', 'rt-keep', 'Tear off and keep for the draw'));
        stub.append(lines);

        const face = el('div', 'rt-face');
        if (style !== 'minimal') face.insertAdjacentHTML('afterbegin', FAN);   // a fixed drawing, no user text
        const top = el('div', 'rt-top');
        top.append(el('span', 'rt-kick', 'Raffle ticket'), no(num));
        const title = st.event.trim() || 'Raffle';
        face.append(top, el('div', 'rt-title' + (title.length > 40 ? ' is-longer' : title.length > 22 ? ' is-long' : ''), title));
        face.append(labelled('rt-prize', 'Prize', st.prize.trim()));
        const foot = el('div', 'rt-foot');
        const left = el('div', 'rt-foot-l');
        const when = drawWhen(st.date, st.time).replace(/ at /, ' at ').replace(/ (AM|PM)$/, ' $1');
        left.append(labelled('rt-draw', 'Draw', [when, st.place.trim()].filter(Boolean).join(' · ')));
        const fine = [st.org.trim(), st.small.trim()].filter(Boolean).join(' · ');
        if (fine) left.append(el('div', 'rt-fine', fine));
        foot.append(left);
        const price = formatPrice(st.currency, st.price);
        if (price) foot.append(el('span', 'rt-price', price));
        face.append(foot);
        const main = el('div', 'rt-main');
        main.append(face);
        t.append(stub, main);
        return t;
    }

    /** the back of a ticket: the text (or a thank-you) behind the ticket, the number behind the stub */
    function backTicket(num) {
        const t = el('div', 'rt rt-back');
        const main = el('div', 'rt-main');
        main.append(el('div', 'rt-back-text', st.back.trim() || 'Thank you for your support!'), el('div', 'rt-back-no', `Ticket No. ${num}`));
        const stub = el('div', 'rt-stub');
        stub.append(no(num));
        t.append(main, stub);
        return t;
    }

    // ---- the printed sheets (mm) ----
    const page = (W, H) => {
        const p = el('div', 'rt-page');
        p.style.cssText = `width:${W}mm;height:${H}mm;`;
        return p;
    };
    const credit = (text) => {
        const c = el('div', 'rt-credit', text);
        c.style.height = `${FOOT - 1}mm`;
        return c;
    };
    const mark = (x, y, w, hh) => {
        const m = el('div', 'rt-mark');
        m.style.cssText = `left:${x}mm;top:${y}mm;width:${w}mm;height:${hh}mm;`;
        return m;
    };
    /** crop marks (0.25 pt, 3 mm) at the ends of every cut line, in the band round the grid */
    function cropMarks(p, sz, cols, rows) {
        const line = 0.09;
        const len = 3;
        const gw = sz.w * cols;
        const gh = sz.h * rows;
        for (let c = 0; c <= cols; c++) {
            const x = sz.left + c * sz.w - line / 2;
            p.append(mark(x, sz.top - MARK + 0.5, line, len), mark(x, sz.top + gh + MARK - 0.5 - len, line, len));
        }
        for (let r = 0; r <= rows; r++) {
            const y = sz.top + r * sz.h - line / 2;
            p.append(mark(sz.left - MARK + 0.5, y, len, line), mark(sz.left + gw + MARK - 0.5 - len, y, len, line));
        }
    }

    function ticketPages(nums, onlyFirst = false) {
        const { cols, rows } = grid(st.per);
        const sz = ticketSize(st.paper, st.per);
        const [W, H] = sz.page;
        const land = orientation(st.per) === 'landscape';
        const out = [];
        const make = (slots, back) => {
            const p = page(W, H);
            const g = el('div', 'rt-grid');
            g.style.cssText = `left:${sz.left}mm;top:${sz.top}mm;grid-template-columns:repeat(${cols},${sz.w}mm);grid-template-rows:repeat(${rows},${sz.h}mm);`;
            const order = back ? backSlots(st.per).map((i) => slots[i]) : slots;
            for (const i of order) {
                const cell = el('div', 'rt-cell rt-w rt-fill');
                if (i !== null) cell.append(back ? backTicket(nums[i]) : ticket(nums[i]));
                g.append(cell);
            }
            p.append(g);
            cropMarks(p, sz, cols, rows);
            p.append(credit(back ? `Back of the tickets: print on the other side, flipped on the ${land ? 'short' : 'long'} edge · hatpakha.com` : 'hatpakha.com'));
            return p;
        };
        for (const slots of (onlyFirst ? [sheets(nums.length, st.per, st.stack)[0]] : sheets(nums.length, st.per, st.stack))) {
            out.push(make(slots, false));
            if (st.backside && !onlyFirst) out.push(make(slots, true));
        }
        return out;
    }

    function slipPagesFor(nums, land) {
        const L = slipLayout(st.paper, land);
        const [W, H] = L.page;
        const ev = st.event.trim();
        const out = [];
        for (let s = 0, n = 0; s < nums.length; s += L.per, n++) {
            const p = page(W, H);
            const head = el('div', 'rt-slips-h', `${ev || 'Raffle'}: draw slips${n ? ' (continued)' : ''}`);
            head.append(el('span', '', 'Cut apart, fold each slip on its line, and put in only the numbers that were sold.'));
            const g = el('div', 'rt-grid');
            g.style.cssText = `left:0;top:12mm;grid-template-columns:repeat(${L.cols},${L.w}mm);grid-auto-rows:${L.h}mm;`;
            for (const num of nums.slice(s, s + L.per)) {
                const c = el('div', 'rt-slip');
                c.append(el('b', num.length > 6 ? 'is-long' : '', num));
                if (ev) c.append(el('span', '', ev));
                g.append(c);
            }
            p.append(head, g, credit('hatpakha.com'));
            out.push(p);
        }
        return out;
    }

    const land = () => printWhat !== 'slips' && orientation(st.per) === 'landscape';
    const printDoc = () => {
        const doc = el('div');
        const nums = numbers();
        const pages = printWhat === 'slips' ? slipPagesFor(nums, false) : [...ticketPages(nums), ...(st.slips ? slipPagesFor(nums, land()) : [])];
        doc.append(...pages);
        return doc;
    };

    // ---- the screen ----
    const front = $('[data-rf-front]');
    const behind = $('[data-rf-behind]');
    const sheetEl = $('[data-rf-sheet]');
    function draw() {
        clearTimeout(timer);
        const o = opts();
        const nums = numbers();
        const sz = ticketSize(st.paper, st.per);
        const ar = (sz.w / sz.h).toFixed(3);
        const put = (box, num) => { const t = ticket(num); t.style.setProperty('--ar', ar); box.replaceChildren(t); };
        put(front, nums[0]);
        put(behind, nums[1] ?? nums[0]);
        $$('[data-rf-thumb]').forEach((b) => { const t = ticket(nums[0], b.dataset.rfThumb); t.style.setProperty('--ar', '2.65'); b.replaceChildren(t); });
        front.querySelector('.rt').setAttribute('role', 'img');
        front.querySelector('.rt').setAttribute('aria-label', `Ticket number ${nums[0]}${st.event.trim() ? ', ' + st.event.trim() : ''}`);

        // the small real sheet: its shape, its number of tickets
        const { cols, rows } = grid(o.per);
        const isLand = orientation(o.per) === 'landscape';
        sheetEl.className = 'tl-sheet' + (o.paper === 'a4' ? ' is-a4' : '') + (isLand ? ' is-land' : '');
        sheetEl.style.gridTemplateColumns = `repeat(${cols}, 1fr)`;
        sheetEl.style.gridTemplateRows = `repeat(${rows}, 1fr)`;
        sheetEl.replaceChildren(...Array.from({ length: o.per }, () => el('i', `rt-mini rt-${st.style}`)));

        const n = nums.length;
        const pages = Math.ceil(n / o.per);
        const slipN = st.slips ? slipPages(n, o.paper, isLand) : 0;
        const sheetsAll = pages * (st.backside ? 2 : 1) + slipN;
        const many = n.toLocaleString('en-US');
        const tickets = `${many} ticket${n > 1 ? 's' : ''}`;
        const pname = PAPERS[o.paper];
        $('[data-rf-count]').textContent = n > 1 ? `${tickets}, ${nums[0]} to ${nums.at(-1)}` : `1 ticket, ${nums[0]}`;
        $('[data-rf-count-sub]').textContent = `${sheetsAll} sheet${sheetsAll > 1 ? 's' : ''} of ${pname}${isLand ? ' (printed sideways)' : ''}, ${o.per} to a sheet`
            + (st.backside ? ', each followed by its back' : '') + (slipN ? `, then ${slipN} of draw slips` : '')
            + '. Cut along the crop marks; fold the dotted line to tear the stub.';
        $('[data-rf-range]').textContent = n > 1 ? `${nums[0]} – ${nums.at(-1)}` : nums[0];
        $('[data-rf-print-label]').textContent = `Print ${tickets}`;
        $('[data-rf-mini]').textContent = n > 1 ? `${nums[0]}–${nums.at(-1)}` : nums[0];
        $('[data-rf-mini-sub]').textContent = `${sheetsAll} sheet${sheetsAll > 1 ? 's' : ''}, ${pname}`;
        h.store.set(KEY, st);
    }
    const redraw = () => { clearTimeout(timer); timer = setTimeout(draw, 120); };

    h.printOnly(printDoc, () => st.paper, () => (land() ? 'landscape' : 'portrait'));
    const go = async (what) => {
        printWhat = what;
        draw();
        msg.textContent = '';
        await h.fontsReady();   // the tickets print in the site's own fonts
        window.print();
    };
    addEventListener('afterprint', () => { printWhat = 'tickets'; });   // the browser's own Print prints the tickets
    $$('[data-rf-print]').forEach((b) => b.addEventListener('click', () => go('tickets')));
    $$('[data-rf-print-slips]').forEach((b) => b.addEventListener('click', () => go('slips')));

    // ---- the controls ----
    const texts = $$('[data-rf]');
    texts.forEach((i) => i.addEventListener('input', () => { st[i.dataset.rf] = i.value; redraw(); }));
    const startIn = $('[data-rf-start]');
    const countIn = $('[data-rf-count-in]');
    startIn.addEventListener('input', () => { if (startIn.value.trim() !== '') { st.start = normalise({ start: startIn.value }).start; redraw(); } });
    startIn.addEventListener('change', () => { startIn.value = String(st.start); });
    countIn.addEventListener('input', () => {
        const n = Math.floor(+countIn.value);
        if (!n) return;
        st.count = Math.min(MAX_TICKETS, Math.max(1, n));
        msg.textContent = n > MAX_TICKETS ? `At most ${MAX_TICKETS.toLocaleString('en-US')} tickets in one go: print a second run starting at ${st.start + MAX_TICKETS}.` : '';
        redraw();
    });
    countIn.addEventListener('change', () => { countIn.value = String(st.count); });
    const radios = { 'rf-pad': ['pad', Number], 'rf-style': ['style', String], 'rf-per': ['per', Number], 'rf-paper': ['paper', String] };
    for (const [name, [key, cast]] of Object.entries(radios)) {
        $$(`input[name="${name}"]`).forEach((r) => r.addEventListener('change', () => { if (r.checked) { st[key] = cast(r.value); draw(); } }));
    }
    $$('[data-rf-line]').forEach((c) => c.addEventListener('change', () => {
        st.lines = Object.keys(LINES).filter((k) => root.querySelector(`[data-rf-line="${k}"]`).checked);
        draw();
    }));
    const backBox = $('[data-rf-backbox]');
    $('[data-rf-slips]').addEventListener('change', (e) => { st.slips = e.target.checked; draw(); });
    $('[data-rf-stack]').addEventListener('change', (e) => { st.stack = e.target.checked; draw(); });
    $('[data-rf-back]').addEventListener('change', (e) => { st.backside = e.target.checked; backBox.hidden = !st.backside; draw(); });

    const fill = () => {
        texts.forEach((i) => { i.value = st[i.dataset.rf] ?? ''; });
        startIn.value = String(st.start);
        countIn.value = String(st.count);
        $$('[data-rf-line]').forEach((c) => { c.checked = st.lines.includes(c.dataset.rfLine); });
        $('[data-rf-slips]').checked = st.slips;
        $('[data-rf-stack]').checked = st.stack;
        $('[data-rf-back]').checked = st.backside;
        backBox.hidden = !st.backside;
        for (const [name, [key]] of Object.entries(radios)) $$(`input[name="${name}"]`).forEach((r) => { r.checked = r.value === String(st[key]); });
    };
    $$('[data-rf-reset]').forEach((b) => b.addEventListener('click', () => {
        Object.assign(st, DEFAULTS, { lines: [...DEFAULTS.lines] });
        try { localStorage.removeItem(KEY); } catch (e) { /* private window */ }
        fill();
        draw();
        msg.textContent = 'Cleared: a blank ticket again.';
    }));

    fill();
    draw();
    h.fontsReady().then(draw);
}
