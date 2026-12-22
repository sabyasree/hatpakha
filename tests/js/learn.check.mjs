// The maths worksheets: the rules in resources/js/tools/learn-math.js. Run: node tests/js/learn.check.mjs → prints "ok".
// The promises: every answer on a key is right (worked out again here, another way), number names are spelled
// correctly, a sheet never repeats a question while its pool lasts, the clock hands point where the time says, and the
// same seed always gives the same sheet (so the answer key belongs to the sheet before it).
import { rng, shuffle, take, numberName, NAME_RANGES, makeNames, ARITH_RANGES, arithPool, makeArith, answer, makeCounts, makeBonds, makeCompare,
    makeBeforeAfter, makeMissing, multiples, makeSkipLines, TIME_LEVELS, makeTimes, timeText, handAngles, TABLE_RANGES, tableRows, makeTableBlanks,
    SHAPES, SHAPE_SETS, shapeSet, shapeById, shapePath, makeFind, chunk } from '../../resources/js/tools/learn-math.js';

const bad = [];
const ok = (cond, what) => { if (!cond) bad.push(what); };
const eq = (a, b, what = '') => ok(JSON.stringify(a) === JSON.stringify(b), `${what} ${JSON.stringify(a)} ≠ ${JSON.stringify(b)}`);
const seeds = Array.from({ length: 40 }, (_, i) => 1 + i * 7919);

// ---------- number names: every one of 0 to 100 against a list written out by hand ----------
const WRITTEN = `zero one two three four five six seven eight nine ten eleven twelve thirteen fourteen fifteen sixteen seventeen eighteen nineteen
twenty twenty-one twenty-two twenty-three twenty-four twenty-five twenty-six twenty-seven twenty-eight twenty-nine
thirty thirty-one thirty-two thirty-three thirty-four thirty-five thirty-six thirty-seven thirty-eight thirty-nine
forty forty-one forty-two forty-three forty-four forty-five forty-six forty-seven forty-eight forty-nine
fifty fifty-one fifty-two fifty-three fifty-four fifty-five fifty-six fifty-seven fifty-eight fifty-nine
sixty sixty-one sixty-two sixty-three sixty-four sixty-five sixty-six sixty-seven sixty-eight sixty-nine
seventy seventy-one seventy-two seventy-three seventy-four seventy-five seventy-six seventy-seven seventy-eight seventy-nine
eighty eighty-one eighty-two eighty-three eighty-four eighty-five eighty-six eighty-seven eighty-eight eighty-nine
ninety ninety-one ninety-two ninety-three ninety-four ninety-five ninety-six ninety-seven ninety-eight ninety-nine`.split(/\s+/);
eq(WRITTEN.length, 100, 'the hand-written list');
WRITTEN.forEach((w, n) => eq(numberName(n), w, `name of ${n}`));
eq(numberName(100), 'one hundred', '100');
eq([numberName(101), numberName(250), numberName(999)], ['one hundred one', 'two hundred fifty', 'nine hundred ninety-nine'], 'hundreds');
eq([numberName(-1), numberName(1000), numberName(2.5)], ['', '', ''], 'outside the range');
ok(!WRITTEN.some((w) => /fourty|ninty|fiveteen|eightteen|twelth/.test(w)), 'a common misspelling');
for (const [range, [lo, hi]] of Object.entries(NAME_RANGES)) {
    for (const seed of seeds) {
        const list = makeNames({ range, count: 14 }, rng(seed));
        eq(list.length, 14, `names ${range} count`);
        ok(list.every((n) => Number.isInteger(n) && n >= lo && n <= hi), `names ${range} in range`);
        ok(new Set(list).size === Math.min(14, hi - lo + 1), `names ${range} repeats before the range is used up`);
    }
}

// ---------- addition and subtraction ----------
eq(ARITH_RANGES, [5, 10, 20, 100], 'ranges');
eq(arithPool('add', 5).length, 20, 'every addition within 5');
eq(arithPool('sub', 5).length, 20, 'every subtraction within 5');
for (const op of ['add', 'sub']) {
    for (const range of ARITH_RANGES) {
        for (const regroup of ['no', 'yes', 'mixed']) {
            const pool = arithPool(op, range, regroup);
            ok(pool.length >= 20, `${op} ${range} ${regroup}: a pool of ${pool.length}`);
            ok(new Set(pool.map((p) => p.join())).size === pool.length, `${op} ${range} ${regroup}: a pair twice in the pool`);
            for (const seed of seeds) {
                const list = makeArith({ op, range, regroup, count: 20 }, rng(seed));
                eq(list.length, 20, `${op} ${range} count`);
                ok(new Set(list.map((q) => `${q.a},${q.b}`)).size === 20, `${op} ${range} ${regroup} seed ${seed}: a sum twice on a sheet`);
                for (const q of list) {
                    const label = `${op} ${range} ${regroup}: ${q.a} and ${q.b}`;
                    ok(Number.isInteger(q.a) && Number.isInteger(q.b) && q.a >= 0 && q.b >= 0, label + ' whole numbers');
                    if (op === 'add') {
                        // the answer, counted up one at a time
                        let sum = q.a;
                        for (let i = 0; i < q.b; i++) sum++;
                        eq(q.answer, sum, label + ' answer');
                        ok(q.answer <= range, label + ' within the range');
                        if (range === 20) ok(q.answer >= 11, label + ' above 10');
                    } else {
                        ok(q.answer + q.b === q.a, label + ' answer');
                        ok(q.answer >= 0 && q.a <= range, label + ' never below zero, within the range');
                    }
                    if (range === 100 && regroup !== 'mixed') {
                        const carries = op === 'add' ? (q.a % 10) + (q.b % 10) > 9 : (q.a % 10) < (q.b % 10);
                        eq(carries, regroup === 'yes', label + ' regrouping');
                    }
                    eq(q.answer, answer(op, q.a, q.b), label + ' answer()');
                }
            }
        }
    }
}
eq(makeArith({ op: 'add', range: 100, regroup: 'yes', count: 20 }, rng(5)), makeArith({ op: 'add', range: 100, regroup: 'yes', count: 20 }, rng(5)), 'same seed, same sheet');
ok(JSON.stringify(makeArith({ op: 'add', range: 100, count: 20 }, rng(5))) !== JSON.stringify(makeArith({ op: 'add', range: 100, count: 20 }, rng(6))), 'another seed, another sheet');

// ---------- counting, bonds, comparing ----------
for (const max of [10, 20]) {
    for (const seed of seeds) {
        const list = makeCounts({ min: 1, max, count: 8 }, rng(seed));
        eq(list.length, 8, 'counts');
        ok(list.every((n) => n >= 1 && n <= max) && new Set(list).size === 8, `counts to ${max}: in range, none twice`);
    }
}
for (const whole of [5, 10, 20]) {
    for (const seed of seeds) {
        const list = makeBonds({ whole, count: 12 }, rng(seed));
        eq(list.length, 12, 'bonds');
        for (const b of list) ok(b.whole === whole && b.a + b.b === whole && b.a >= 0 && b.b >= 0 && ['a', 'b'].includes(b.hide), `bond ${JSON.stringify(b)}`);
    }
}
for (const seed of seeds) {
    const groups = makeCompare({ min: 1, max: 10, count: 5, equal: false }, rng(seed));
    eq(groups.length, 5, 'groups to compare');
    ok(groups.every((q) => q.a !== q.b && q.a >= 1 && q.b <= 10), 'two groups are never the same size');
    const nums = makeCompare({ min: 0, max: 20, count: 16, equal: true }, rng(seed));
    eq(nums.length, 16, 'numbers to compare');
    for (const q of nums) eq(q.sign, q.a > q.b ? '>' : q.a < q.b ? '<' : '=', `sign of ${q.a} and ${q.b}`);
    ok(nums.filter((q) => q.sign === '=').length <= 2, 'few equal pairs');
}

// ---------- before, after, between ----------
for (const type of ['before', 'after', 'between', 'both', 'mixed']) {
    for (const max of [10, 20, 50, 100]) {
        for (const seed of seeds.slice(0, 15)) {
            const list = makeBeforeAfter({ type, max, count: 16 }, rng(seed));
            eq(list.length, 16, `${type} ${max} count`);
            for (const q of list) {
                const label = `${type} to ${max}: ${JSON.stringify(q)}`;
                ok(q.full.every((n, i) => i === 0 || n === q.full[i - 1] + 1), label + ' in counting order');
                ok(q.full[0] >= 1 && q.full.at(-1) <= max, label + ' in range');
                ok(q.blank.length === q.full.length && q.blank.some(Boolean) && !q.blank.every(Boolean), label + ' some shown, some blank');
                if (type !== 'mixed') eq(q.type, type, label);
            }
            eq(q0(list), q0(makeBeforeAfter({ type, max, count: 16 }, rng(seed))), 'same seed');
        }
    }
}
function q0(list) { return list.map((q) => q.full.join()); }

// ---------- hundred chart, skip counting ----------
for (const to of [100, 120]) {
    for (const seed of seeds) {
        const gone = makeMissing({ to, share: 0.3 }, rng(seed));
        eq(gone.length, Math.round(to * 0.3), 'missing count');
        ok(gone.every((n, i) => n >= 1 && n <= to && (i === 0 || n > gone[i - 1])), 'missing: in range, sorted, none twice');
    }
}
eq(multiples(5, 30), [5, 10, 15, 20, 25, 30], 'multiples');
eq(multiples(10, 120).length, 12, 'tens to 120');
for (const by of [2, 5, 10, 'mixed']) {
    for (const blanks of ['some', 'most']) {
        for (const seed of seeds) {
            const lines = makeSkipLines({ by, count: 6, length: 8, blanks }, rng(seed));
            eq(lines.length, 6, 'lines');
            lines.forEach((ln, i) => {
                const label = `skip by ${by}, ${blanks}: ${ln.values.join()}`;
                ok([2, 5, 10].includes(ln.by) && (by === 'mixed' || ln.by === by), label + ' step');
                ok(ln.values.length === 8 && ln.values.every((v, k) => k === 0 || v - ln.values[k - 1] === ln.by), label + ' equal steps');
                ok(ln.values[0] % ln.by === 0 && ln.values[0] > 0, label + ' starts on a multiple');
                ok(ln.hidden[0] === false, label + ' the first number shows');
                eq(ln.hidden.filter(Boolean).length, blanks === 'most' ? 6 : 4, label + ' blanks');
                if (blanks === 'most') ok(ln.hidden[1] === false, label + ' two numbers show the step');
                if (by !== 'mixed' && i === 0) eq(ln.values[0], by, label + ' the first line starts at the step');
            });
            if (by === 'mixed') eq(lines.map((l) => l.by), [2, 5, 10, 2, 5, 10], 'mixed lines');
        }
    }
}

// ---------- telling time ----------
eq(handAngles({ h: 3, m: 0 }), { hour: 90, minute: 0 }, '3:00');
eq(handAngles({ h: 12, m: 0 }), { hour: 0, minute: 0 }, '12:00');
eq(handAngles({ h: 6, m: 30 }), { hour: 195, minute: 180 }, '6:30');
eq(handAngles({ h: 9, m: 45 }), { hour: 292.5, minute: 270 }, '9:45');
eq(handAngles({ h: 12, m: 55 }), { hour: 27.5, minute: 330 }, '12:55');
eq([timeText({ h: 7, m: 5 }), timeText({ h: 12, m: 0 }), timeText({ h: 1, m: 45 })], ['7:05', '12:00', '1:45'], 'time as text');
for (const [level, minutes] of Object.entries(TIME_LEVELS)) {
    for (const seed of seeds) {
        const list = makeTimes({ level, count: 9 }, rng(seed));
        eq(list.length, 9, `${level} clocks`);
        ok(list.every((t) => t.h >= 1 && t.h <= 12 && minutes.includes(t.m)), `${level}: a time outside the level`);
        ok(new Set(list.map(timeText)).size === 9, `${level}: a time twice on a sheet`);
    }
}
ok(makeTimes({ level: 'hour', count: 9 }, rng(3)).every((t) => t.m === 0), 'to the hour means o\'clock');

// ---------- multiplication tables ----------
eq(tableRows(7, 10).at(-1), [7, 10, 70], '7 x 10');
eq(tableRows(12, 12).map((r) => r[2]), [12, 24, 36, 48, 60, 72, 84, 96, 108, 120, 132, 144], 'the table of 12');
for (const [name, [from, to, upTo]] of Object.entries(TABLE_RANGES)) {
    ok(from <= to && upTo >= 10, `tables ${name}`);
    for (let n = from; n <= to; n++) {
        const rows = tableRows(n, upTo);
        // each line is the one before plus n: the table worked out by adding
        rows.forEach(([a, b, c], i) => ok(a === n && b === i + 1 && c === (i ? rows[i - 1][2] : 0) + n, `${n} × ${b} = ${c}`));
    }
    const blanks = makeTableBlanks({ from, to, upTo, share: 0.5 }, rng(11));
    eq(blanks.size, Math.round((to - from + 1) * upTo * 0.5), `half of tables ${name} blank`);
}
eq(Object.keys(TABLE_RANGES), ['1-10', '1-12', '2-10', '11-20', '2-20', '21-30'], 'the ranges the pages offer');

// ---------- shapes ----------
eq(SHAPES.map((s) => s.id), ['circle', 'square', 'triangle', 'rectangle', 'oval', 'diamond', 'star', 'heart', 'pentagon', 'hexagon', 'octagon'], 'shapes');
const SIDES = { circle: 0, square: 4, triangle: 3, rectangle: 4, oval: 0, diamond: 4, star: 10, heart: null, pentagon: 5, hexagon: 6, octagon: 8 };
for (const s of SHAPES) {
    eq(s.sides, SIDES[s.id], `${s.id} sides`);
    eq(s.corners, SIDES[s.id], `${s.id} corners`);
    if (s.points) {
        eq(s.points.length, s.sides, `${s.id}: as many corner points as sides`);
        ok(s.points.every(([x, y]) => x >= 0 && x <= 100 && y >= 0 && y <= 100), `${s.id}: inside its box`);
    }
    ok(/^M[\d. ]+/.test(shapePath(s)) && shapePath(s).endsWith('Z'), `${s.id}: a closed path`);
    eq(shapeById(s.id), s, 'by id');
}
// a square's sides are equal and a rectangle's are not; the diamond's four sides are equal
const len = ([x1, y1], [x2, y2]) => Math.round(Math.hypot(x2 - x1, y2 - y1) * 10) / 10;
const sides = (id) => { const p = shapeById(id).points; return p.map((q, i) => len(q, p[(i + 1) % p.length])); };
ok(new Set(sides('square')).size === 1, 'square: equal sides');
ok(new Set(sides('diamond')).size === 1, 'diamond: equal sides');
ok(new Set(sides('rectangle')).size === 2, 'rectangle: two lengths');
for (const id of ['pentagon', 'hexagon', 'octagon']) ok(Math.max(...sides(id)) - Math.min(...sides(id)) < 0.5, `${id}: regular`);
eq(Object.entries(SHAPE_SETS), [['first', 4], ['more', 6], ['pre', 8], ['all', 11]], 'sets');
eq(shapeSet('pre').map((s) => s.id).slice(-2), ['star', 'heart'], 'the preschool eight end with star and heart');
for (const s of shapeSet('pre')) {
    for (const seed of seeds) {
        const field = makeFind({ target: s.id, count: 15 }, rng(seed));
        eq(field.length, 15, 'shapes to look through');
        const hits = field.filter((id) => id === s.id).length;
        ok(hits >= 4 && hits <= 7, `find the ${s.id}: ${hits} of them`);
        ok(field.every((id) => shapeById(id)), 'only known shapes');
        if (s.id === 'square') ok(field.filter((id) => id === 'rectangle').length >= 2, 'rectangles among the squares');
        if (s.id === 'circle') ok(field.filter((id) => id === 'oval').length >= 2, 'ovals among the circles');
    }
}

// ---------- helpers ----------
eq(chunk([1, 2, 3, 4, 5], 2), [[1, 2], [3, 4], [5]], 'chunk');
eq(shuffle([1, 2, 3, 4, 5, 6], rng(9)).sort(), [1, 2, 3, 4, 5, 6], 'shuffle keeps every item');
eq(take([1, 2, 3], 7, rng(4)).length, 7, 'take past the pool');
eq(take([], 3, rng(4)), [], 'take from nothing');

if (bad.length) { console.error(bad.slice(0, 40).join('\n')); console.error(`${bad.length} failed`); process.exit(1); }
console.log('ok');
