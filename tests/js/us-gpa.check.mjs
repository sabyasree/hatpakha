// D393: the US school calculators' rules (resources/js/tools/us-gpa.js). Run: node tests/js/us-gpa.check.mjs → prints "ok".
import { num, letterOf, letterFromPercent, pointsOf, readGrade, highSchool, college, targetGpa, neededOnFinal, gradeWithFinal, finalLetter, fmt, SCALE } from '../../resources/js/tools/us-gpa.js';

const bad = [];
const ok = (cond, what) => { if (!cond) bad.push(what); };
const eq = (a, b, what = '') => ok(a === b, `${what} ${JSON.stringify(a)} ≠ ${JSON.stringify(b)}`);
const near = (a, b, what = '') => ok(typeof a === 'number' && Math.abs(a - b) < 1e-6, `${what} ${a} ≠ ${b}`);

// numbers
eq(num(' 92 '), 92); eq(num('88%'), 88); eq(num('3,5'), 3.5); eq(num(''), null); ok(Number.isNaN(num('abc')), 'letters');

// letters
eq(letterOf('a-'), 'A-'); eq(letterOf('b +'), 'B+'); eq(letterOf('C−'), 'C-'); eq(letterOf('E'), null); eq(letterOf('D-'), null, 'no D- in high school');

// percent → letter at every edge of the scale
for (const [p, l] of [[100, 'A+'], [97, 'A+'], [96.9, 'A'], [93, 'A'], [92, 'A-'], [90, 'A-'], [89.9, 'B+'], [87, 'B+'], [86, 'B'], [83, 'B'],
    [82, 'B-'], [80, 'B-'], [79, 'C+'], [77, 'C+'], [76, 'C'], [73, 'C'], [72, 'C-'], [70, 'C-'], [69, 'D+'], [67, 'D+'], [66, 'D'], [65, 'D'], [64.9, 'F'], [0, 'F'], [104, 'A+']]) {
    eq(letterFromPercent(p), l, `${p}%`);
}
eq(SCALE.length, 12);

// points
eq(pointsOf('A+'), 4); eq(pointsOf('A+', { aPlus: 4.3 }), 4.3); eq(pointsOf('B-'), 2.7); eq(pointsOf('D'), 1); eq(pointsOf('F'), 0);
eq(pointsOf('A-', { plusMinus: false }), 4, 'whole letters'); eq(pointsOf('B+', { plusMinus: false }), 3); eq(pointsOf('A+', { plusMinus: false, aPlus: 4.3 }), 4, 'A+ is A without plus/minus');

// a typed grade
eq(readGrade(''), null); eq(readGrade('b+').letter, 'B+'); eq(readGrade('91').letter, 'A-'); eq(readGrade('91').percent, 91);
ok(readGrade('Q').error, 'Q is an error'); ok(readGrade('200').error, '200% is an error');

// high school: A (AP), B+ (honors), A- (regular), B (regular, half year)
let r = highSchool([
    { grade: 'A', type: 'ap', credits: '1' },
    { grade: 'B+', type: 'honors', credits: '' },
    { grade: '91', type: 'regular', credits: '1' },
    { grade: 'B', type: 'regular', credits: '0.5' },
    { grade: '', type: 'ap', credits: '1' },   // an empty row is skipped
]);
eq(r.status, 'ok'); eq(r.credits, 3.5); eq(r.count, 4);
near(r.unweighted, (4 + 3.3 + 3.7 + 1.5) / 3.5, 'unweighted');   // 12.5 / 3.5 = 3.571
near(r.weighted, (5 + 3.8 + 3.7 + 1.5) / 3.5, 'weighted');         // 14 / 3.5 = 4.0
eq(fmt(r.unweighted), '3.57'); eq(fmt(r.weighted), '4.00');
// all AP A's → 5.0 weighted, 4.0 unweighted
r = highSchool(Array(6).fill({ grade: 'A', type: 'ap' }));
near(r.unweighted, 4); near(r.weighted, 5);
// honors +1 at some schools
near(highSchool([{ grade: 'B', type: 'honors' }], { bonus: { honors: 1 } }).weighted, 4, 'honors +1');
// IB and dual enrollment count like AP by default
near(highSchool([{ grade: 'C', type: 'ib' }, { grade: 'C', type: 'dual' }]).weighted, 3);
// an F in AP gets no bonus, unless the school says so
near(highSchool([{ grade: 'F', type: 'ap' }]).weighted, 0, 'F unweighted');
near(highSchool([{ grade: 'F', type: 'ap' }], { weightF: true }).weighted, 1, 'F weighted when asked');
// A+ 4.3
near(highSchool([{ grade: 'A+', type: 'regular' }, { grade: 'B', type: 'regular' }], { aPlus: 4.3 }).unweighted, 3.65);
// errors name the row
r = highSchool([{ grade: 'A' }, { grade: 'X' }]);
eq(r.status, 'ok', 'an unreadable row is left out'); near(r.unweighted, 4, 'the GPA of the rows that can be read'); eq(r.errors[0].i, 1); eq(r.errors[0].what, 'grade');
eq(highSchool([{ grade: 'zz' }]).status, 'error', 'no row can be read');
r = college([{ grade: 'B', credits: '3' }, { grade: 'zz', credits: '3' }]);
eq(r.status, 'ok'); near(r.gpa, 3, 'college: unreadable row left out'); eq(r.errors[0].i, 1);
eq(college([{ grade: 'zz', credits: '3' }]).status, 'error');
r = highSchool([{ grade: 'A', credits: '0' }]);
eq(r.errors[0].what, 'credits', 'zero credits');
eq(highSchool([{ grade: '' }]).status, 'empty');
// cumulative: 3.4 over 12 credits + this year (unweighted 3.571 over 3.5)
r = highSchool([{ grade: 'A', type: 'ap' }, { grade: 'B+', type: 'honors' }, { grade: '91' }, { grade: 'B', credits: '0.5' }], {}, { gpa: '3.4', credits: '12', kind: 'unweighted' });
near(r.cumulative.gpa, (3.4 * 12 + 12.5) / 15.5, 'cumulative unweighted'); eq(r.cumulative.credits, 15.5);
r = highSchool([{ grade: 'A', type: 'ap' }], {}, { gpa: '4.2', credits: '6', kind: 'weighted' });
near(r.cumulative.gpa, (4.2 * 6 + 5) / 7, 'cumulative weighted');
ok(highSchool([{ grade: 'A' }], {}, { gpa: '3.5', credits: '' }).prevError, 'previous GPA without credits');
ok(highSchool([{ grade: 'A' }], {}, { gpa: '7', credits: '10' }).prevError, 'previous GPA over the top');

// college: B+ 3cr, A- 4cr, C 3cr, P 1cr, W 3cr → (9.9 + 14.8 + 6) / 10 = 3.07
r = college([{ grade: 'B+', credits: '3' }, { grade: 'A-', credits: '4' }, { grade: 'C', credits: '' }, { grade: 'P', credits: '1' }, { grade: 'W', credits: '3' }, { grade: '' }]);
eq(r.status, 'ok'); eq(r.credits, 10); eq(r.skipped, 4); near(r.gpa, 3.07); eq(fmt(r.gpa), '3.07');
near(college([{ grade: 'D-', credits: '3' }]).gpa, 0.7, 'D-');
near(college([{ grade: 'A+', credits: '3' }], { aPlus: 4.33 }).gpa, 4.33, 'A+ 4.33');
// NP only: nothing counted, no GPA
eq(college([{ grade: 'NP', credits: '3' }]).status, 'empty');
// cumulative: 3.2 over 45 credits + 3.07 over 10
r = college([{ grade: 'B+', credits: '3' }, { grade: 'A-', credits: '4' }, { grade: 'C', credits: '3' }], {}, { gpa: '3.2', credits: '45' });
near(r.cumulative.gpa, (3.2 * 45 + 30.7) / 55); eq(fmt(r.cumulative.gpa), '3.18');
eq(college([{ grade: 'A', credits: '50' }]).errors[0].what, 'credits', 'over 30 credits in one course');

// target GPA
let t = targetGpa(3.0, 60, 3.5, 30);
near(t.needed, 4.5); eq(t.status, 'impossible'); near(t.best, (180 + 120) / 90, 'best you can reach');
t = targetGpa(3.0, 60, 3.2, 30);
near(t.needed, 3.6); eq(t.status, 'ok');
eq(targetGpa(3.9, 100, 1.5, 15).status, 'already');
eq(targetGpa(3, 60, 3.5, 0), null, 'zero credits left');

// final exam: current 85, final 20%, want 90 → (90 − 85 × 0.8) / 0.2 = 110
let f = neededOnFinal(85, 20, 90);
near(f.needed, 110); eq(f.status, 'over');
f = neededOnFinal(85, 20, 80);   // (80 − 68) / 0.2 = 60
near(f.needed, 60); eq(f.status, 'ok');
eq(neededOnFinal(95, 10, 80).status, 'safe');
near(neededOnFinal(70, 100, 85).needed, 85, 'final is the whole grade');
eq(neededOnFinal(85, 0, 90), null, 'a final worth 0%');
near(gradeWithFinal(85, 20, 75), 83, 'reverse');
eq(finalLetter(89.99), 'B'); eq(finalLetter(90), 'A'); eq(finalLetter(59), 'F');

if (bad.length) { console.error(bad.join('\n')); process.exit(1); }
console.log('ok');
