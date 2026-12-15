// D432/D433 Seating chart maker: the rules, kept apart from the page (resources/js/tools/seating-page.js) so they can be checked
// in node (tests/js/seating.check.mjs). Everything random takes a seed, so the same list, layout and seed give the same chart.
//
// A layout is drawn in "desk units": one desk is 1 wide and DESK_H deep. y = 0 is the FRONT of the room as the students see
// it (the board at the top); the teacher's view is the same room turned half a turn (see place()).

export const MAX_NAMES = 60;
export const MAX_NAME_LEN = 40;
// D433 (direction.md §7.3): desks are 3:2, and the gap between rows is 0.6 of a desk's depth
export const DESK_H = 2 / 3;
const PITCH_X = 1.12;     // desk to desk, side by side
const PITCH_Y = DESK_H * 1.6;     // row to row
const PAIR_GAP = 0.55;    // the extra space between pairs of desks
const AISLE_GAP = 0.9;    // the extra space of a middle aisle
const TEACHER = { w: 1.9, h: 0.8 };

/** mulberry32: a small seeded random number generator. */
export function rng(seed) {
    let a = seed >>> 0;
    return () => {
        a = (a + 0x6D2B79F5) >>> 0;
        let t = a;
        t = Math.imul(t ^ (t >>> 15), t | 1);
        t ^= t + Math.imul(t ^ (t >>> 7), t | 61);
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}

export const newSeed = () => 1 + Math.floor(Math.random() * 2147483646);

/** Fisher-Yates with the given random function; returns a new array. */
export function shuffle(list, rand) {
    const a = list.slice();
    for (let i = a.length - 1; i > 0; i--) {
        const j = Math.floor(rand() * (i + 1));
        [a[i], a[j]] = [a[j], a[i]];
    }
    return a;
}

const clampInt = (v, lo, hi, d) => {
    const n = Number.parseInt(v, 10);
    return Number.isFinite(n) ? Math.min(hi, Math.max(lo, n)) : d;
};

/**
 * The class list from what was typed or pasted: one name per line (a single line with commas is split on the commas; cells
 * pasted from a spreadsheet are joined with a space). "1. Ava" and "1) Ava" lose their numbers. Two students with the same
 * name get "2", "3" after the name so each one can be told apart on the chart.
 * Returns { names, cut } where cut is how many names were over the limit.
 */
export function parseNames(text) {
    let lines = String(text ?? '').split(/\r?\n/);
    if (lines.filter((l) => l.trim()).length === 1 && lines.join('').includes(',')) lines = lines.join('').split(',');
    const names = [];
    const seen = new Map();
    let cut = 0;
    for (const raw of lines) {
        let n = raw.replace(/\t+/g, ' ').replace(/^\s*\d{1,3}\s*[.):-]\s+/, '').replace(/\s+/g, ' ').trim().slice(0, MAX_NAME_LEN).trim();
        if (!n) continue;
        if (names.length >= MAX_NAMES) { cut++; continue; }
        const k = n.toLocaleLowerCase('en');
        const times = (seen.get(k) ?? 0) + 1;
        seen.set(k, times);
        if (times > 1) n = `${n} ${times}`;
        names.push(n);
    }
    return { names, cut };
}

/** A to Z by first name, or by the last word of the name (the surname, as most US class lists sort). */
export function sortNames(names, by = 'first') {
    const key = (n) => (by === 'last' ? n.split(' ').slice(-1)[0] + ' ' + n : n).toLocaleLowerCase('en');
    return names.slice().sort((a, b) => key(a).localeCompare(key(b), 'en'));
}

/** The settings a layout needs, made safe. */
export function cleanLayout(o = {}) {
    return {
        kind: ['rows', 'groups', 'ushape'].includes(o.kind) ? o.kind : 'rows',
        rows: clampInt(o.rows, 1, 10, 5),
        cols: clampInt(o.cols, 1, 10, 6),
        pairs: !!o.pairs,
        aisle: !!o.aisle,
        tables: clampInt(o.tables, 1, 12, 6),
        size: clampInt(o.size, 4, 6, 4),
        useats: clampInt(o.useats, 4, MAX_NAMES, 24),
        inner: !!o.inner,
        teacher: ['left', 'center', 'right', 'none'].includes(o.teacher) ? o.teacher : 'center',
        door: ['left', 'right', 'none'].includes(o.door) ? o.door : 'right',   // D433: the door in the front wall
    };
}

/** Settings that seat a class of n with a little room to spare, keeping the layout kind. */
export function fitLayout(o, n) {
    const L = cleanLayout(o);
    n = Math.max(1, Math.min(MAX_NAMES, n));
    if (L.kind === 'rows') {
        if (L.rows * L.cols < n) {
            L.cols = Math.min(10, Math.max(L.cols, Math.ceil(Math.sqrt(n * 1.3))));
            L.rows = Math.min(10, Math.ceil(n / L.cols));
            while (L.rows * L.cols < n && L.cols < 10) L.cols++;
        }
    } else if (L.kind === 'groups') {
        L.tables = Math.min(12, Math.max(L.tables, Math.ceil(n / L.size)));
        if (L.tables * L.size < n) L.size = Math.min(6, Math.ceil(n / L.tables));
    } else {
        L.useats = Math.max(L.useats, n);
        if (n > 22) L.inner = true;
    }
    return L;
}

const seatCount = (L) => (L.kind === 'rows' ? L.rows * L.cols : L.kind === 'groups' ? L.tables * L.size : L.useats);

/** One side-by-side run of b desks starting at x. */
const run = (b, x0, y) => Array.from({ length: b }, (_, i) => ({ x: x0 + i * PITCH_X, y }));

/** One U: left side (front to back), back row, right side. inset = x of the left side. Returns desks and its width. */
function ring(left, back, right, x0, y0) {
    const out = [];
    const sideLen = Math.max(left, right);
    const backY = y0 + Math.max(0, sideLen) * (DESK_H + 0.06) + (sideLen ? 0.12 : 0);
    for (let k = 0; k < left; k++) out.push({ x: x0, y: y0 + k * (DESK_H + 0.06), side: 'left' });
    const bx = x0 + (left ? 1.15 : 0);
    for (const d of run(back, bx, backY)) out.push({ ...d, side: 'back' });
    const rx = bx + back * PITCH_X + (back ? 0.03 : 0);
    for (let k = 0; k < right; k++) out.push({ x: rx, y: y0 + k * (DESK_H + 0.06), side: 'right' });
    return { desks: out, right: rx + (right ? 1 : 0), backY };
}

/** [left, back, right] for a U of m desks: about a third across the back, the two sides the same length (the back takes the odd one). */
const splitRing = (m) => {
    let back = Math.max(1, Math.round(m * 0.38));
    if ((m - back) % 2) back += back < m ? 1 : -1;
    const sides = m - back;
    return [Math.ceil(sides / 2), back, Math.floor(sides / 2)];
};

/**
 * The room: { seats: [{x, y, w, h, g}], tables: [{x, y, w, h, n}], teacher: {x, y, w, h} | null, W, H }.
 * Seats are in fill order: front to back, left to right as the students see it (for groups: table by table).
 */
export function layout(opts) {
    const L = cleanLayout(opts);
    // the front wall is y = 0; "BOARD" is written along it, then the teacher's desk, then the first row
    const y0 = L.teacher === 'none' ? 0.55 : TEACHER.h + 0.95;
    let seats = [];
    const tables = [];
    if (L.kind === 'rows') {
        const mid = Math.floor(L.cols / 2);
        for (let r = 0; r < L.rows; r++) {
            let x = 0;
            for (let c = 0; c < L.cols; c++) {
                // pairs: two desks touch (one table, drawn split by a hairline) and a gap follows; aisle: a wider gap in the
                // middle (the wider of the two where both fall; an aisle through a pair parts it)
                const aisle = L.aisle && c === mid && L.cols > 1;
                if (c > 0) x += L.pairs && c % 2 === 1 && !aisle ? 1 : PITCH_X + Math.max(L.pairs && c % 2 === 0 ? PAIR_GAP : 0, aisle ? AISLE_GAP : 0);
                seats.push({ x, y: y0 + r * PITCH_Y, g: -1 });
            }
        }
    } else if (L.kind === 'groups') {
        const per = Math.ceil(L.size / 2);
        const tw = per * 1.06 - 0.06;
        const th = 2 * (DESK_H + 0.06) - 0.06;
        const cols = L.tables <= 3 ? L.tables : L.tables === 4 ? 2 : L.tables <= 9 ? 3 : 4;
        for (let t = 0; t < L.tables; t++) {
            const tx = (t % cols) * (tw + 1.1);
            const ty = y0 + 0.35 + Math.floor(t / cols) * (th + 1.0);
            tables.push({ x: tx - 0.12, y: ty - 0.12, w: tw + 0.24, h: th + 0.24, n: t + 1 });
            const top = per;
            const bottom = L.size - per;
            for (let i = 0; i < top; i++) seats.push({ x: tx + i * 1.06, y: ty, g: t });
            const off = (top - bottom) * 0.53;
            for (let i = 0; i < bottom; i++) seats.push({ x: tx + off + i * 1.06, y: ty + DESK_H + 0.06, g: t });
        }
    } else {
        // U-shape (horseshoe), the open end toward the front; with "inner", a smaller U inside it
        const n = L.useats;
        let outerM = L.inner ? Math.ceil(n * 0.55) : n;
        let o;
        let inner = [0, 0, 0];
        for (;;) {
            o = splitRing(outerM);
            if (!L.inner || outerM >= n) break;
            const cap = Math.max(0, o[1] - 3) + 2 * Math.max(0, Math.max(o[0], o[2]) - 2);
            if (n - outerM <= cap) {
                const m = n - outerM;
                const sideCap = Math.max(0, Math.max(o[0], o[2]) - 2);
                const backCap = Math.max(0, o[1] - 3);
                let back = Math.min(backCap, Math.max(1, Math.round(m * 0.38)));
                if (m - back > 2 * sideCap) back = m - 2 * sideCap;
                if ((m - back) % 2 && back < backCap) back++;   // even sides where the back row has room
                const sides = m - back;
                inner = [Math.ceil(sides / 2), back, Math.floor(sides / 2)];
                break;
            }
            outerM++;
        }
        const out = ring(o[0], o[1], o[2], 0, y0);
        seats = out.desks.map((d) => ({ ...d, g: -1 }));
        if (inner[0] + inner[1] + inner[2] > 0) {
            const innerW = (inner[0] ? 1.15 : 0) + inner[1] * PITCH_X + (inner[2] ? 1.03 : 0);
            const ix = Math.max(1.4, (out.right - innerW) / 2);
            seats.push(...ring(inner[0], inner[1], inner[2], ix, y0).desks.map((d) => ({ ...d, g: -2 })));
        }
    }
    seats = seats.map((s) => ({ x: s.x, y: s.y, w: 1, h: DESK_H, g: s.g }));
    if (L.kind === 'ushape') seats.sort((a, b) => a.y - b.y || a.x - b.x);
    let W = Math.max(...seats.map((s) => s.x + s.w), L.teacher === 'none' ? 1 : TEACHER.w);
    const minX = Math.min(...seats.map((s) => s.x), ...tables.map((t) => t.x));
    if (minX < 0) {   // tables are drawn a little wider than their desks
        seats.forEach((s) => { s.x -= minX; });
        tables.forEach((t) => { t.x -= minX; });
        W -= minX;
    }
    W = Math.max(W, ...tables.map((t) => t.x + t.w));
    const H = Math.max(...seats.map((s) => s.y + s.h), ...tables.map((t) => t.y + t.h)) + 0.3;
    let teacher = null;
    if (L.teacher !== 'none') {
        const x = L.teacher === 'left' ? 0 : L.teacher === 'right' ? W - TEACHER.w : (W - TEACHER.w) / 2;
        teacher = { x, y: 0.35, w: TEACHER.w, h: TEACHER.h };
    }
    const round = (v) => Math.round(v * 1000) / 1000;
    const r = (o) => ({ ...o, x: round(o.x), y: round(o.y), w: round(o.w), h: round(o.h) });
    return { kind: L.kind, seats: seats.map(r), tables: tables.map(r), teacher: teacher && r(teacher), W: round(W), H: round(H), count: seatCount(L), door: L.door };
}

/**
 * D433: the desks that are drawn as one piece of furniture: a pair of desks that touch (one rectangle split by a hairline),
 * the seats round one table, or a desk on its own. Returns, for each seat, its block number; and the blocks' boxes.
 * The printed chart spreads the blocks to use the whole sheet while each desk keeps its 3:2 shape.
 */
export function blocks(room) {
    const of = room.seats.map((_, i) => i);
    const find = (i) => (of[i] === i ? i : (of[i] = find(of[i])));
    room.seats.forEach((a, i) => room.seats.forEach((b, j) => {
        if (j <= i) return;
        const same = room.kind === 'groups' ? a.g === b.g
            : room.kind === 'rows' && Math.abs(a.y - b.y) < 1e-6 && Math.abs(b.x - (a.x + a.w)) < 1e-6;
        if (same) of[find(j)] = find(i);
    }));
    const ids = [...new Set(room.seats.map((_, i) => find(i)))];
    const seatBlock = room.seats.map((_, i) => ids.indexOf(find(i)));
    const boxes = ids.map((_, k) => {
        const s = room.seats.filter((_, i) => seatBlock[i] === k);
        const t = room.kind === 'groups' ? room.tables[s[0].g] : null;
        const x = t ? t.x : Math.min(...s.map((d) => d.x));
        const y = t ? t.y : Math.min(...s.map((d) => d.y));
        const w = t ? t.w : Math.max(...s.map((d) => d.x + d.w)) - x;
        const h = t ? t.h : Math.max(...s.map((d) => d.y + d.h)) - y;
        return { x, y, w, h, n: s.length, table: t ? t.n : 0 };
    });
    return { seatBlock, boxes };
}

/** Where a box goes in the chosen view: the student view as laid out, the teacher view turned half a turn. */
export function place(box, room, view) {
    if (view === 'student') return { x: box.x, y: box.y, w: box.w, h: box.h };
    return { x: room.W - box.x - box.w, y: room.H - box.y - box.h, w: box.w, h: box.h };
}

/** For each seat, the seats right beside it, in front, behind or diagonal; at a table, everyone at the same table. */
export function neighbours(room) {
    const s = room.seats;
    return s.map((a, i) => {
        const set = new Set();
        s.forEach((b, j) => {
            if (i === j) return;
            if (room.kind === 'groups' ? a.g === b.g : Math.abs(a.x - b.x) <= 1.3 && Math.abs(a.y - b.y) <= 1.1) set.add(j);
        });
        return set;
    });
}

/** The keep-apart pairs that both sit next to each other in this seating (seats: array of name | null). */
export function conflicts(seats, apart, near) {
    const at = new Map();
    seats.forEach((n, i) => { if (n) at.set(n, i); });
    return apart.filter(([a, b]) => at.has(a) && at.has(b) && near[at.get(a)].has(at.get(b)));
}

/** Keep-apart pairs whose names are both on the list, once each. */
export function cleanApart(apart, names) {
    const on = new Set(names);
    const seen = new Set();
    const out = [];
    for (const p of Array.isArray(apart) ? apart : []) {
        if (!Array.isArray(p) || p.length !== 2) continue;
        const [a, b] = p.map(String);
        const k = [a, b].sort().join('\u0000');
        if (a === b || !on.has(a) || !on.has(b) || seen.has(k)) continue;
        seen.add(k);
        out.push([a, b]);
    }
    return out;
}

/** Locked seats ({seat index: name}) that still make sense: the seat exists, the name is on the list and locked once. */
export function cleanLocks(locks, names, count) {
    const on = new Set(names);
    const used = new Set();
    const out = {};
    for (const [k, n] of Object.entries(locks && typeof locks === 'object' ? locks : {})) {
        const i = Number(k);
        if (!Number.isInteger(i) || i < 0 || i >= count || !on.has(n) || used.has(n)) continue;
        used.add(n);
        out[i] = n;
    }
    return out;
}

/**
 * Seat the class. opts: { names, room, locks, apart, seed, order: 'random'|'alpha', sortBy, back }
 *  - locked students stay where they are locked;
 *  - with back (the default) the empty seats are the last ones in fill order, i.e. at the back;
 *  - a random mix moves students until no keep-apart pair sits together, as far as the room allows.
 * Returns { seats: [name | null per seat], unseated: [names with no seat], broken: [keep-apart pairs still together] }.
 */
export function assign(opts) {
    const room = opts.room;
    const count = room.seats.length;
    const names = opts.names.slice();
    const locks = cleanLocks(opts.locks, names, count);
    const apart = cleanApart(opts.apart, names);
    const near = neighbours(room);
    const rand = rng(opts.seed ?? 1);
    const seats = new Array(count).fill(null);
    const lockedNames = new Set(Object.values(locks));
    for (const [i, n] of Object.entries(locks)) seats[i] = n;
    const free = [];
    for (let i = 0; i < count; i++) if (seats[i] === null) free.push(i);
    let people = names.filter((n) => !lockedNames.has(n));
    people = opts.order === 'alpha' ? sortNames(people, opts.sortBy) : shuffle(people, rand);
    const unseated = people.slice(free.length);
    people = people.slice(0, free.length);
    // the seats to fill: the first ones in fill order (empties at the back), or any of them
    const use = opts.back === false && opts.order !== 'alpha' ? shuffle(free, rand).slice(0, people.length).sort((a, b) => a - b) : free.slice(0, people.length);
    const pool = opts.back === false && opts.order !== 'alpha' ? free : use;   // where students may move to
    use.forEach((s, k) => { seats[s] = people[k]; });
    if (opts.order !== 'alpha' && apart.length) separate(seats, pool, apart, near, rand);
    return { seats, unseated, broken: conflicts(seats, apart, near) };
}

/** A small local search: swap a student who sits beside someone they must not with whoever lowers the count most. */
function separate(seats, pool, apart, near, rand) {
    const score = () => conflicts(seats, apart, near).length;
    let now = score();
    let best = now;
    let bestSeats = seats.slice();
    for (let step = 0; step < 4000 && now > 0; step++) {
        const bad = conflicts(seats, apart, near);
        const [a, b] = bad[Math.floor(rand() * bad.length)];
        const who = rand() < 0.5 ? a : b;
        const from = seats.indexOf(who);
        if (!pool.includes(from)) continue;
        let pick = [];
        let low = Infinity;
        for (const to of pool) {
            if (to === from) continue;
            [seats[from], seats[to]] = [seats[to], seats[from]];
            const s = score();
            [seats[from], seats[to]] = [seats[to], seats[from]];
            if (s < low) { low = s; pick = [to]; } else if (s === low) pick.push(to);
        }
        if (!pick.length) break;
        // take the best move; when no move helps, sometimes take a random one to get out of a dead end
        const to = low < now || rand() < 0.3 ? pick[Math.floor(rand() * pick.length)] : pool[Math.floor(rand() * pool.length)];
        if (to === from) continue;
        [seats[from], seats[to]] = [seats[to], seats[from]];
        now = score();
        if (now < best) { best = now; bestSeats = seats.slice(); }
    }
    if (now > best) bestSeats.forEach((n, i) => { seats[i] = n; });
}

/**
 * Bring a saved seating up to date with the list and the room: students who left are taken off, students who stay keep
 * their seat (when it still exists), new students and those whose seat is gone take the first empty seats.
 */
export function reconcile(saved, names, count, locks = {}) {
    const on = new Set(names);
    const seats = new Array(count).fill(null);
    const placed = new Set();
    const L = cleanLocks(locks, names, count);
    for (const [i, n] of Object.entries(L)) { seats[i] = n; placed.add(n); }
    (Array.isArray(saved) ? saved : []).forEach((n, i) => {
        if (i < count && typeof n === 'string' && on.has(n) && !placed.has(n) && seats[i] === null) { seats[i] = n; placed.add(n); }
    });
    const unseated = [];
    for (const n of names) {
        if (placed.has(n)) continue;
        const i = seats.indexOf(null);
        if (i < 0) unseated.push(n); else { seats[i] = n; placed.add(n); }
    }
    return { seats, unseated, locks: L };
}

/**
 * Random groups: by 'size' (groups of n; the group count is rounded up and the sizes kept within one of each other, so 26
 * in groups of 4 make 5 fours and 2 threes) or by 'count' (n groups). Keep-apart pairs end up in different groups when possible.
 * Returns { groups: [[names]], broken }.
 */
export function makeGroups({ names, by = 'size', n = 4, seed = 1, apart = [] }) {
    const list = names.slice();
    if (!list.length) return { groups: [], broken: [] };
    n = clampInt(n, 1, MAX_NAMES, 4);
    const k = Math.max(1, Math.min(list.length, by === 'count' ? n : Math.ceil(list.length / n)));
    const rand = rng(seed);
    const order = shuffle(list, rand);
    const sizes = Array.from({ length: k }, (_, i) => Math.floor(list.length / k) + (i < list.length % k ? 1 : 0));
    // as seats: group g owns a block of seats, and "near" means the same group, so the seating search does the work
    const groupOf = [];
    sizes.forEach((s, g) => { for (let i = 0; i < s; i++) groupOf.push(g); });
    const near = groupOf.map((g, i) => new Set(groupOf.map((h, j) => (h === g && j !== i ? j : -1)).filter((j) => j >= 0)));
    const pairs = cleanApart(apart, list);
    const seats = order.slice();
    if (pairs.length) separate(seats, seats.map((_, i) => i), pairs, near, rand);
    const groups = sizes.map(() => []);
    seats.forEach((name, i) => groups[groupOf[i]].push(name));
    return { groups, broken: conflicts(seats, pairs, near) };
}

/**
 * The name picker: a name not picked yet in this round. When everyone has been picked, a new round starts (and its first
 * name is not the last one picked, when there is a choice). Returns { name, picked, left, newRound }.
 */
export function pickNext(names, picked, rand) {
    if (!names.length) return { name: null, picked: [], left: 0, newRound: false };
    const on = new Set(names);
    let done = (Array.isArray(picked) ? picked : []).filter((n, i, a) => on.has(n) && a.indexOf(n) === i);
    let left = names.filter((n) => !done.includes(n));
    let newRound = false;
    if (!left.length) {
        const last = done[done.length - 1];
        left = names.length > 1 ? names.filter((n) => n !== last) : names.slice();
        done = [];
        newRound = true;
    }
    const name = left[Math.floor(rand() * left.length)];
    done = [...done, name];
    return { name, picked: done, left: names.length - done.length, newRound };
}
