// D432/D433: the seating chart rules (resources/js/tools/seating.js). Run: node tests/js/seating.check.mjs → prints "ok".
import { rng, shuffle, parseNames, sortNames, cleanLayout, fitLayout, layout, place, neighbours, conflicts, assign, reconcile, makeGroups, pickNext, cleanLocks, cleanApart, blocks, MAX_NAMES, DESK_H } from '../../resources/js/tools/seating.js';

const bad = [];
const ok = (cond, what) => { if (!cond) bad.push(what); };
const eq = (a, b, what = '') => ok(JSON.stringify(a) === JSON.stringify(b), `${what} ${JSON.stringify(a)} ≠ ${JSON.stringify(b)}`);
const names = (n) => Array.from({ length: n }, (_, i) => `Student ${i + 1}`);
const overlap = (a, b) => a.x < b.x + b.w - 1e-6 && b.x < a.x + a.w - 1e-6 && a.y < b.y + b.h - 1e-6 && b.y < a.y + a.h - 1e-6;
const noOverlaps = (room, what) => {
    const boxes = [...room.seats, ...(room.teacher ? [room.teacher] : [])];
    for (let i = 0; i < boxes.length; i++) for (let j = i + 1; j < boxes.length; j++) ok(!overlap(boxes[i], boxes[j]), `${what}: boxes ${i} and ${j} overlap`);
    for (const b of boxes) ok(b.x >= -1e-6 && b.y >= -1e-6 && b.x + b.w <= room.W + 1e-6 && b.y + b.h <= room.H + 1e-6, `${what}: a box outside the room`);
};

// seeded: the same seed gives the same run
eq(rng(7)(), rng(7)(), 'seeded');
eq(shuffle([1, 2, 3, 4, 5], rng(3)), shuffle([1, 2, 3, 4, 5], rng(3)), 'same shuffle');
eq(shuffle([1, 2, 3, 4, 5], rng(3)).slice().sort(), [1, 2, 3, 4, 5], 'a shuffle keeps everyone');

// the class list
eq(parseNames('  Ava  \n\n1. Ben\n2) Carlos Diaz\nava\nDiya\tPatel\n').names, ['Ava', 'Ben', 'Carlos Diaz', 'ava 2', 'Diya Patel'], 'parsed');
eq(parseNames('Ava, Ben,Carlos').names, ['Ava', 'Ben', 'Carlos'], 'one line with commas');
eq(parseNames('Smith, John\nLee, Ann').names, ['Smith, John', 'Lee, Ann'], 'commas inside lines are kept');
const many = parseNames(names(70).join('\n'));
eq(many.names.length, MAX_NAMES, 'at most 60');
eq(many.cut, 10, 'says how many were cut');
eq(parseNames('x'.repeat(80)).names[0].length, 40, 'a long name is cut');
eq(sortNames(['Ben Zed', 'Ava Young', 'Carlos Adams']), ['Ava Young', 'Ben Zed', 'Carlos Adams'], 'A to Z by first name');
eq(sortNames(['Ben Zed', 'Ava Young', 'Carlos Adams'], 'last'), ['Carlos Adams', 'Ava Young', 'Ben Zed'], 'A to Z by last name');

// layouts: the right number of seats, nothing overlapping, the teacher at the front
const rows = layout({ kind: 'rows', rows: 5, cols: 6 });
eq(rows.seats.length, 30, 'rows: 5 x 6');
noOverlaps(rows, 'rows');
ok(rows.teacher.y < Math.min(...rows.seats.map((s) => s.y)), 'teacher in front of the first row');
ok(Math.abs(rows.teacher.x + rows.teacher.w / 2 - rows.W / 2) < 1e-3, 'teacher in the middle');
ok(layout({ kind: 'rows', teacher: 'left' }).teacher.x === 0, 'teacher on the left');
eq(layout({ kind: 'rows', teacher: 'none' }).teacher, null, 'no teacher desk');
for (let i = 1; i < rows.seats.length; i++) {
    const a = rows.seats[i - 1];
    const b = rows.seats[i];
    ok(b.y > a.y || (b.y === a.y && b.x > a.x), 'rows: fill order is front to back, left to right');
}
for (const o of [{ pairs: true }, { aisle: true }, { pairs: true, aisle: true }]) noOverlaps(layout({ kind: 'rows', rows: 4, cols: 8, ...o }), JSON.stringify(o));
ok(layout({ kind: 'rows', cols: 6, pairs: true }).W > rows.W, 'pairs make the room wider');
const groups = layout({ kind: 'groups', tables: 6, size: 5 });
eq(groups.seats.length, 30, 'groups: 6 tables of 5');
eq(groups.tables.length, 6, 'six tables drawn');
noOverlaps(groups, 'groups');
for (let t = 0; t < 6; t++) eq(groups.seats.filter((s) => s.g === t).length, 5, `table ${t} has 5`);
for (const size of [4, 6]) noOverlaps(layout({ kind: 'groups', tables: 12, size }), 'groups ' + size);
for (const n of [4, 9, 16, 24, 31, 40, 60]) {
    for (const inner of [false, true]) {
        const u = layout({ kind: 'ushape', useats: n, inner });
        eq(u.seats.length, n, `U of ${n}${inner ? ' with inner' : ''}`);
        noOverlaps(u, `U ${n} ${inner}`);
    }
}
// a U has two sides of the same length
for (const n of [10, 15, 21, 30]) {
    const u = layout({ kind: 'ushape', useats: n, teacher: 'none' });
    const xs = u.seats.map((s) => s.x);
    const left = xs.filter((x) => x === Math.min(...xs)).length;
    const right = xs.filter((x) => x === Math.max(...xs)).length;
    eq(left, right, `U of ${n}: even sides`);
}
eq(cleanLayout({ kind: 'nope', rows: 99, cols: -3, size: 9 }).kind, 'rows', 'unknown layout');
eq([cleanLayout({ rows: 99 }).rows, cleanLayout({ cols: -3 }).cols, cleanLayout({ size: 9 }).size], [10, 1, 6], 'clamped');
for (const [kind, n] of [['rows', 37], ['groups', 29], ['ushape', 33], ['rows', 60]]) {
    const f = fitLayout({ kind }, n);
    ok(layout(f).seats.length >= n, `fit ${kind} ${n}`);
}

// D433: desks are 3:2, rows 0.6 of a desk apart, pairs touch (one table) and are one block; the door is kept
ok(Math.abs(rows.seats[0].w / rows.seats[0].h - 1.5) < 0.01, 'desks are 3:2');
ok(Math.abs(rows.seats[6].y - rows.seats[0].y - DESK_H * 1.6) < 0.01, 'the gap between rows is 0.6 of a desk');
const pr = layout({ kind: 'rows', rows: 2, cols: 6, pairs: true });
ok(Math.abs(pr.seats[1].x - (pr.seats[0].x + 1)) < 1e-6, 'a pair touches');
ok(pr.seats[2].x - (pr.seats[1].x + 1) > 0.5, 'a gap after a pair');
const pb = blocks(pr);
eq(pb.boxes.length, 6, 'six pairs, six blocks');
ok(pb.seatBlock[0] === pb.seatBlock[1] && pb.seatBlock[1] !== pb.seatBlock[2], 'partners share a block');
eq(blocks(rows).boxes.length, 30, 'single desks: a block each');
eq(blocks(groups).boxes.length, 6, 'a table is a block');
eq(blocks(groups).boxes[0].table, 1, 'the block knows its table');
const odd = layout({ kind: 'rows', rows: 1, cols: 6, pairs: true, aisle: true });
noOverlaps(odd, 'pairs with an aisle through a pair');
eq([cleanLayout({}).door, cleanLayout({ door: 'left' }).door, cleanLayout({ door: 'x' }).door], ['right', 'left', 'right'], 'the door');
eq(layout({ door: 'none' }).door, 'none', 'no door');
ok(rows.teacher.y > 0.3 && rows.seats[0].y > rows.teacher.y + rows.teacher.h, 'room for BOARD along the front wall');

// the views: the teacher's view is the room turned half a turn
const front = rows.seats[0];
const t = place(front, rows, 'teacher');
eq([t.x, t.y], [Math.round((rows.W - front.x - front.w) * 1000) / 1000, Math.round((rows.H - front.y - front.h) * 1000) / 1000], 'turned');
ok(place(rows.teacher, rows, 'teacher').y > place(front, rows, 'teacher').y, 'teacher view: the teacher desk at the bottom');
eq(place(front, rows, 'student'), { x: front.x, y: front.y, w: 1, h: front.h }, 'student view as laid out');

// neighbours
const near = neighbours(rows);
ok(near[0].has(1) && near[0].has(6) && near[0].has(7), 'beside, behind and diagonal');
ok(!near[0].has(2) && !near[0].has(12), 'two away is not near');
const paired = neighbours(layout({ kind: 'rows', rows: 1, cols: 4, pairs: true }));
ok(paired[0].has(1) && !paired[1].has(2), 'pairs: the partner is near, the next pair is not');
const gn = neighbours(groups);
ok(gn[0].has(4) && !gn[0].has(5), 'at a table everyone is near; another table is not');

// seating: everyone once, empty seats at the back, locks kept, the same seed the same chart
const class24 = names(24);
const a1 = assign({ names: class24, room: rows, seed: 99 });
eq(a1.seats.filter(Boolean).slice().sort(), class24.slice().sort(), 'everyone seated once');
eq(a1.seats.slice(24), [null, null, null, null, null, null], 'empties at the back');
eq(assign({ names: class24, room: rows, seed: 99 }).seats, a1.seats, 'reproducible');
ok(JSON.stringify(assign({ names: class24, room: rows, seed: 100 }).seats) !== JSON.stringify(a1.seats), 'another seed, another chart');
const scattered = assign({ names: class24, room: rows, seed: 5, back: false });
eq(scattered.seats.filter(Boolean).length, 24, 'empties anywhere: still everyone');
const locked = assign({ names: class24, room: rows, seed: 4, locks: { 0: 'Student 9', 3: 'Student 2', 40: 'Student 3', 5: 'Nobody' } });
eq([locked.seats[0], locked.seats[3]], ['Student 9', 'Student 2'], 'locked students stay');
eq(locked.seats.filter((n) => n === 'Student 9').length, 1, 'a locked student once');
const alpha = assign({ names: ['Cy', 'Ava', 'Ben'], room: layout({ rows: 1, cols: 3 }), order: 'alpha' });
eq(alpha.seats, ['Ava', 'Ben', 'Cy'], 'alphabetical from the front left');
const over = assign({ names: names(8), room: layout({ rows: 2, cols: 3 }), seed: 1 });
eq([over.seats.filter(Boolean).length, over.unseated.length], [6, 2], 'more students than seats');

// keep apart: respected when there is room, reported when there is not
const apart = [['Student 1', 'Student 2'], ['Student 3', 'Student 4'], ['Student 1', 'Student 5'], ['Student 6', 'Student 7'], ['Student 2', 'Student 8']];
for (let seed = 1; seed <= 30; seed++) {
    const r = assign({ names: class24, room: rows, seed, apart });
    eq(r.broken, [], `kept apart (seed ${seed})`);
    eq(r.seats.filter(Boolean).length, 24, `still everyone (seed ${seed})`);
}
const g = assign({ names: class24, room: layout({ kind: 'groups', tables: 6, size: 4 }), seed: 3, apart });
eq(g.broken, [], 'kept apart at tables');
const tiny = assign({ names: ['A', 'B'], room: layout({ rows: 1, cols: 2 }), seed: 1, apart: [['A', 'B']] });
eq(tiny.broken, [['A', 'B']], 'impossible: said so');
eq(conflicts(['A', 'B', null], [['A', 'B']], neighbours(layout({ rows: 1, cols: 3 }))), [['A', 'B']], 'conflict found');
eq(cleanApart([['A', 'B'], ['B', 'A'], ['A', 'A'], ['A', 'Z'], 'x'], ['A', 'B']), [['A', 'B']], 'clean pairs');
eq(cleanLocks({ 0: 'A', 1: 'A', 9: 'B', x: 'B' }, ['A', 'B'], 3), { 0: 'A' }, 'clean locks');

// a saved chart follows the list
const rc = reconcile(['Ava', null, 'Gone', 'Ben'], ['Ben', 'Ava', 'New'], 4);
eq(rc.seats, ['Ava', 'New', null, 'Ben'], 'who stays keeps the seat; a new name takes the first empty one');
eq(reconcile(['Ava', 'Ben', 'Cy'], ['Ava', 'Ben', 'Cy'], 2).unseated, ['Cy'], 'a seat that is gone');
eq(reconcile([null, 'Ava'], ['Ava', 'Ben'], 2, { 0: 'Ava' }).seats, ['Ava', 'Ben'], 'a lock wins');

// groups
const sizes = (r) => r.groups.map((x) => x.length);
eq(sizes(makeGroups({ names: names(26), by: 'size', n: 4, seed: 1 })), [4, 4, 4, 4, 4, 3, 3], '26 in groups of 4');
eq(sizes(makeGroups({ names: names(26), by: 'count', n: 4, seed: 1 })), [7, 7, 6, 6], '26 in 4 groups');
eq(sizes(makeGroups({ names: names(3), by: 'count', n: 9, seed: 1 })), [1, 1, 1], 'never more groups than students');
const mg = makeGroups({ names: class24, by: 'size', n: 4, seed: 11, apart });
eq(mg.groups.flat().sort(), class24.slice().sort(), 'groups hold everyone once');
eq(mg.broken, [], 'groups keep pairs apart');
eq(makeGroups({ names: class24, n: 4, seed: 11 }).groups, makeGroups({ names: class24, n: 4, seed: 11 }).groups, 'groups reproducible');
eq(makeGroups({ names: [], n: 4 }).groups, [], 'no names, no groups');

// the picker: no repeats until everyone has had a turn
const rand = rng(2024);
let picked = [];
const seen = [];
for (let i = 0; i < 24; i++) {
    const p = pickNext(class24, picked, rand);
    picked = p.picked;
    seen.push(p.name);
    eq(p.left, 23 - i, 'left counts down');
}
eq(new Set(seen).size, 24, 'everyone once in a round');
const next = pickNext(class24, picked, rand);
ok(next.newRound && next.name !== seen[23], 'a new round, not the last name again');
eq(next.picked.length, 1, 'the new round starts over');
eq(pickNext(['A', 'B'], ['A', 'Gone'], rng(1)).name, 'B', 'names off the list are forgotten');
eq(pickNext([], [], rng(1)).name, null, 'nobody to pick');

if (bad.length) { console.log(bad.slice(0, 20).join('\n')); process.exit(1); }
console.log('ok');
