// D380: the GPA calculator's rules (resources/js/tools/gpa.js). Run: node tests/js/gpa.check.mjs → prints "ok".
import { num, fromMarks, resolve, sscGpa, sscLetter, cgpa, SSC, UGC } from '../../resources/js/tools/gpa.js';

const bad = [];
const ok = (cond, what) => { if (!cond) bad.push(what); };
const eq = (a, b, what = '') => ok(a === b, `${what} ${JSON.stringify(a)} ≠ ${JSON.stringify(b)}`);
const g = (grade) => ({ grade });
const m = (marks) => ({ marks });

// numbers
eq(num('৮৫'), 85, 'Bengali digits');
eq(num(' 72.5 '), 72.5, 'decimal');
eq(num('৩.৭৫'), 3.75, 'Bengali decimal');
eq(num(''), null, 'empty');
ok(Number.isNaN(num('8o')), 'letters are not a number');

// SSC/HSC scale, at every edge
for (const [marks, grade] of [[100, 'A+'], [80, 'A+'], [79, 'A'], [79.5, 'A'], [70, 'A'], [69, 'A-'], [60, 'A-'], [59, 'B'], [50, 'B'],
    [49, 'C'], [40, 'C'], [39, 'D'], [33, 'D'], [32, 'F'], [0, 'F']]) eq(fromMarks(marks, SSC)?.grade, grade, `SSC ${marks}`);
eq(fromMarks(101, SSC), null, 'over 100');
eq(fromMarks(-1, SSC), null, 'below 0');
// UGC scale
for (const [marks, grade, point] of [[80, 'A+', 4], [79.9, 'A', 3.75], [75, 'A', 3.75], [74, 'A-', 3.5], [65, 'B+', 3.25], [64, 'B', 3],
    [55, 'B-', 2.75], [50, 'C+', 2.5], [45, 'C', 2.25], [40, 'D', 2], [39.9, 'F', 0]]) {
    eq(fromMarks(marks, UGC)?.grade, grade, `UGC ${marks}`);
    eq(fromMarks(marks, UGC)?.point, point, `UGC point ${marks}`);
}
eq(resolve({ marks: '৮২', grade: 'B' }, SSC).grade, 'A+', 'marks win over the picked grade');
ok(resolve({ marks: '120' }, SSC).error, 'marks over 100 are an error');
eq(resolve({ marks: '', grade: '' }, SSC), null, 'an empty row');

// all A+ → 5.00
let r = sscGpa(Array(9).fill(g('A+')));
eq(r.status, 'pass'); eq(r.gpa, 5); eq(r.letter, 'A+');
// 4th subject A+ on top of all A+: capped at 5.00
r = sscGpa(Array(9).fill(g('A+')), { on: true, grade: 'A+' });
eq(r.gpa, 5, 'capped'); eq(r.bonus, 3, 'A+ extra is 3'); eq(r.raw, 5.33, 'before the cap');
// points 40.5 over 9 subjects + 4th subject A (extra 2) → 42.5 / 9 = 4.72
const rows = [...Array(5).fill(g('A+')), g('A'), g('A'), g('A-'), g('A')];   // 25 + 12 + 3.5 = 40.5
r = sscGpa(rows, { on: true, marks: '৭৫' });
eq(r.total, 40.5, 'total'); eq(r.bonus, 2, 'A extra'); eq(r.gpa, 4.72, '42.5/9'); eq(r.letter, 'A');
// without the 4th subject: 40.5 / 9 = 4.5
eq(sscGpa(rows, { on: false, grade: 'A+' }).gpa, 4.5, '4th subject off');
// 4th subject below A gives less, F gives nothing and does not fail
eq(sscGpa(rows, { on: true, grade: 'B' }).bonus, 1, 'B extra 1');
eq(sscGpa(rows, { on: true, grade: 'A-' }).bonus, 1.5, 'A- extra 1.5');
eq(sscGpa(rows, { on: true, grade: 'C' }).bonus, 0, 'C extra 0');
r = sscGpa(rows, { on: true, marks: '20' });
eq(r.status, 'pass', 'F in the 4th subject is not a fail'); eq(r.bonus, 0); eq(r.gpa, 4.5);
// a compulsory F → fail, with the subject named
r = sscGpa([{ name: 'গণিত', marks: '30' }, ...Array(8).fill(g('A+'))], { on: true, grade: 'A+' });
eq(r.status, 'fail'); eq(r.gpa, 0); eq(r.failed[0], 'গণিত', 'the failed subject');
eq(sscGpa([{ name: '', grade: 'F' }, g('A')]).failed[0], 'বিষয় ১', 'unnamed subject');
// empty rows are left out; a wrong mark stops the result
eq(sscGpa([g('A'), {}, { marks: '' }]).count, 1, 'empty rows left out');
eq(sscGpa([g('A'), m('150')]).status, 'error', 'a wrong mark');
eq(sscGpa([]).status, 'empty');
for (const [x, l] of [[5, 'A+'], [4.99, 'A'], [4, 'A'], [3.5, 'A-'], [3.49, 'B'], [3, 'B'], [2, 'C'], [1, 'D'], [0.5, 'F']]) eq(sscLetter(x), l, `letter ${x}`);

// CGPA: (3×4 + 3×3.5 + 1.5×3 + 2×2.75) / 9.5 = 32.5 / 9.5 = 3.42
r = cgpa([{ credit: '3', grade: 'A+' }, { credit: '৩', marks: '72' }, { credit: '1.5', marks: '60' }, { credit: '2', grade: 'B-' }, {}]);
eq(r.status, 'ok'); eq(r.credits, 9.5); eq(r.points, 32.5); eq(r.cgpa, 3.42, 'mixed credits');
// with earlier semesters: (3.42-term 32.5 + 3.5 × 30) / 39.5 = 137.5 / 39.5 = 3.48
const r2 = cgpa([{ credit: '3', grade: 'A+' }, { credit: '3', marks: '72' }, { credit: '1.5', marks: '60' }, { credit: '2', grade: 'B-' }], { cgpa: '৩.৫', credits: '30' });
eq(r2.cgpa, 3.48, 'with previous'); eq(r2.termGpa, 3.42, 'this term');
// an F counts its credits with 0 points
eq(cgpa([{ credit: '3', grade: 'A+' }, { credit: '3', marks: '30' }]).cgpa, 2, 'F counts');
eq(cgpa([{ credit: '3' }]).status, 'error', 'credit without a grade');
eq(cgpa([{ grade: 'A' }]).status, 'error', 'grade without a credit');
eq(cgpa([{ credit: '3', grade: 'A' }], { cgpa: '4.5', credits: '30' }).prevError, true, 'CGPA over 4');
eq(cgpa([{ credit: '3', grade: 'A' }], { cgpa: '3.5' }).status, 'error', 'previous needs both');
eq(cgpa([], { cgpa: '3.5', credits: '20' }).cgpa, 3.5, 'only previous');
eq(cgpa([]).status, 'empty');

console.log(bad.length ? bad.join('\n') : 'ok');
