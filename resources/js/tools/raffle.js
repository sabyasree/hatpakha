// D432 Raffle ticket generator: the rules, with no page in sight (tested by tests/js/raffle.check.mjs).
// Numbers, the order they go on the sheets, the sizes of the tickets on Letter and A4, and how the draw date reads.
// D433: 8 to a sheet prints sideways (landscape), so the tickets keep the standard ticket shape (about 4.8 × 1.75 in);
// tickets meet edge to edge (one cut per line) and crop marks in a band round the grid show where to cut.

export const MAX_TICKETS = 1000;
export const MAX_START = 99999;
export const PER_PAGE = [8, 10, 12];
export const PADS = [0, 3, 4, 5];

// the printable area inside the 11 mm page margins (as the bingo sheets), portrait, less a little so a sheet never spills onto
// a blank page; the room kept at the foot of each page for the small credit line; the band round the grid for the crop marks
export const PAPER = { letter: [192, 254], a4: [186, 272] };
export const FOOT = 5;
export const MARK = 4.5;
/** the longest a ticket may be for its height (a standard raffle ticket is 5.5 × 2 in, 2.75:1) */
export const MAX_RATIO = 2.8;
/** the part of a ticket's width that is the stub */
export const STUB = 0.27;

const int = (v, d) => { const n = Math.floor(Number(v)); return Number.isFinite(n) ? n : d; };
export const clamp = (v, lo, hi, d = lo) => Math.min(hi, Math.max(lo, int(v, d)));

/** a ticket's number as printed: prefix + the number with leading zeros up to `pad` digits (never cut short) */
export function formatNumber(n, pad = 0, prefix = '') {
    return String(prefix ?? '') + String(Math.max(0, int(n, 0))).padStart(PADS.includes(pad) ? pad : 0, '0');
}

/** the settings a reader typed, made safe: start 1..99999, 1..1000 tickets, a known layout */
export function normalise(o = {}) {
    return {
        start: clamp(o.start, 0, MAX_START, 1),
        count: clamp(o.count, 1, MAX_TICKETS, 1),
        pad: PADS.includes(int(o.pad, -1)) ? int(o.pad, 0) : 4,
        prefix: String(o.prefix ?? '').replace(/\s+/g, ' ').slice(0, 6),
        per: PER_PAGE.includes(int(o.per, 0)) ? int(o.per, 0) : 8,
        paper: o.paper === 'a4' ? 'a4' : 'letter',
        stack: o.stack === true,
    };
}

/** every ticket number, in order */
export function ticketNumbers(o) {
    const s = normalise(o);
    return Array.from({ length: s.count }, (_, i) => formatNumber(s.start + i, s.pad, s.prefix));
}

/** two columns of tickets; the rows a page holds for 8, 10 or 12 */
export function grid(per) {
    const p = PER_PAGE.includes(per) ? per : 8;
    return { cols: 2, rows: p / 2 };
}

/** 8 to a sheet prints sideways; 10 and 12 upright */
export function orientation(per) {
    return per === 8 ? 'landscape' : 'portrait';
}

/** the printable area [width, height] in mm for the paper, turned for a landscape sheet */
export function area(paper, per) {
    const [w, h] = PAPER[paper === 'a4' ? 'a4' : 'letter'];
    return orientation(per) === 'landscape' ? [h, w] : [w, h];
}

/**
 * The size of one ticket in millimetres (tickets meet edge to edge), where the stub ends, and where the grid sits on the
 * page: centred across, below the crop-mark band, above the credit line.
 */
export function ticketSize(paper, per) {
    const [W, H] = area(paper, per);
    const { cols, rows } = grid(per);
    const h = (H - FOOT - 2 * MARK) / rows;
    const w = Math.min((W - 2 * MARK) / cols, h * MAX_RATIO);
    const r = (x) => Math.round(x * 100) / 100;
    return { w: r(w), h: r(h), stub: r(w * STUB), left: r((W - w * cols) / 2), top: MARK, page: [W, H] };
}

/**
 * The sheets: an array of pages, each an array of `per` slots holding a ticket's index (0-based) or null.
 * In stack order, the numbers run down the pile instead of across a page: cut the whole printed pile at once
 * and every stack of tickets is already in order (page 1 holds 1, 1+P, 1+2P… where P is the number of pages).
 */
export function sheets(count, per, stack = false) {
    const n = Math.max(0, int(count, 0));
    const p = PER_PAGE.includes(per) ? per : 8;
    const pages = Math.ceil(n / p);
    const out = [];
    for (let pg = 0; pg < pages; pg++) {
        const slots = [];
        for (let s = 0; s < p; s++) {
            const i = stack ? s * pages + pg : pg * p + s;
            slots.push(i < n ? i : null);
        }
        out.push(slots);
    }
    return out;
}

/**
 * The back of a sheet, for double-sided printing flipped on the long edge: the columns swap sides, so the back of each
 * ticket lands behind its own front. Returns the front slot that each back slot belongs to.
 */
export function backSlots(per) {
    const { cols, rows } = grid(per);
    const out = [];
    for (let r = 0; r < rows; r++) for (let c = 0; c < cols; c++) out.push(r * cols + (cols - 1 - c));
    return out;
}

/** the draw slips (number only, to fold into the drum): 3 × 8 upright, 4 × 6 on a sideways sheet */
export function slipLayout(paper, land = false) {
    const p = paper === 'a4' ? 'a4' : 'letter';
    const [W, H] = land ? [PAPER[p][1], PAPER[p][0]] : PAPER[p];
    const cols = land ? 4 : 3;
    const rows = land ? 6 : 8;
    return { cols, rows, w: W / cols, h: (H - FOOT - 12) / rows, per: cols * rows, page: [W, H] };
}

/** how many pages the draw slips take */
export function slipPages(count, paper, land = false) {
    return Math.ceil(Math.max(0, int(count, 0)) / slipLayout(paper, land).per);
}

const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

/** "2027-03-14" → "Sunday, March 14, 2027" (worked out from the numbers, so no time zone can move the day); '' when not a date */
export function formatDate(iso) {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(iso ?? ''));
    if (!m) return '';
    const [y, mo, d] = [+m[1], +m[2], +m[3]];
    const t = new Date(Date.UTC(y, mo - 1, d));
    if (t.getUTCMonth() !== mo - 1 || t.getUTCDate() !== d) return '';
    return `${DAYS[t.getUTCDay()]}, ${MONTHS[mo - 1]} ${d}, ${y}`;
}

/** "19:30" → "7:30 PM", "00:05" → "12:05 AM"; '' when not a time */
export function formatTime(hm) {
    const m = /^(\d{1,2}):(\d{2})/.exec(String(hm ?? ''));
    if (!m || +m[1] > 23 || +m[2] > 59) return '';
    const h = +m[1];
    return `${h % 12 || 12}:${m[2]} ${h < 12 ? 'AM' : 'PM'}`;
}

/** the draw line on a ticket: "Sunday, March 14, 2027 at 7:30 PM", or the date or time alone */
export function drawWhen(date, time) {
    const d = formatDate(date);
    const t = formatTime(time);
    return d && t ? `${d} at ${t}` : d || t;
}

/** "$" + "5" → "$5"; "$" + "5.5" → "$5.50"; anything that is not a plain amount ("5 for $20") stays as typed */
export function formatPrice(currency, price) {
    const p = String(price ?? '').trim();
    if (!p) return '';
    if (!/^\d+(\.\d{1,2})?$/.test(p)) return p;
    const amount = p.includes('.') ? Number(p).toFixed(2) : p;
    const c = String(currency ?? '').trim();
    // a currency written as letters (USD, Rs) gets a space; a sign ($, £, €) sits on the number
    return c ? (/[A-Za-z]$/.test(c) ? `${c} ${amount}` : c + amount) : amount;
}
