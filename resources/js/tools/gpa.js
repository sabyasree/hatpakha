// D380 জিপিএ ক্যালকুলেটর: pure functions (no DOM), tested by tests/js/gpa.check.mjs.
// SSC/HSC scale: The Daily Star, 4 Jan 2003 ("HSC goes under new grade system").
// University scale: the UGC uniform grading (from 2006-07), as given by the University of Rajshahi (ru.ac.bd/oia/?p=917).

/** [lowest marks, grade, point], highest first */
export const SSC = [[80, 'A+', 5], [70, 'A', 4], [60, 'A-', 3.5], [50, 'B', 3], [40, 'C', 2], [33, 'D', 1], [0, 'F', 0]];
export const UGC = [[80, 'A+', 4], [75, 'A', 3.75], [70, 'A-', 3.5], [65, 'B+', 3.25], [60, 'B', 3], [55, 'B-', 2.75],
    [50, 'C+', 2.5], [45, 'C', 2.25], [40, 'D', 2], [0, 'F', 0]];

/** Bengali or Latin digits → a number; '' → null; anything else → NaN */
export function num(s) {
    const t = String(s ?? '').trim().replace(/[০-৯]/g, (d) => '০১২৩৪৫৬৭৮৯'.indexOf(d)).replace(/[٫,]/g, '.');
    if (t === '') return null;
    return /^\d+(\.\d+)?$|^\.\d+$/.test(t) ? Number(t) : NaN;
}

/** 12 → '১২' */
export const bnDigits = (x) => String(x).replace(/[0-9]/g, (d) => '০১২৩৪৫৬৭৮৯'[d]);

/** marks (0–100) → { grade, point } on a scale; null when the marks are not 0–100 */
export function fromMarks(marks, scale = SSC) {
    if (typeof marks !== 'number' || !(marks >= 0 && marks <= 100)) return null;
    const [, grade, point] = scale.find(([min]) => marks >= min);
    return { grade, point };
}

export const pointOf = (grade, scale = SSC) => scale.find(([, g]) => g === grade)?.[2] ?? null;

/** One row as typed: marks win over a picked grade. → { grade, point } | null (empty) | { error } */
export function resolve(row, scale = SSC) {
    const m = num(row?.marks);
    if (m !== null) return fromMarks(m, scale) ?? { error: 'marks' };
    const p = pointOf(row?.grade, scale);
    return p === null ? null : { grade: row.grade, point: p };
}

const round2 = (x) => Math.round((x + 1e-9) * 100) / 100;

/** The letter grade of an SSC/HSC GPA */
export function sscLetter(gpa) {
    return gpa >= 5 ? 'A+' : gpa >= 4 ? 'A' : gpa >= 3.5 ? 'A-' : gpa >= 3 ? 'B' : gpa >= 2 ? 'C' : gpa >= 1 ? 'D' : 'F';
}

/** The 4th subject's extra: its point above 2.00 (A+ 3, A 2, A- 1.5, B 1, otherwise 0) */
export const bonusOf = (point) => Math.max(0, point - 2);

/**
 * SSC/HSC GPA. rows: [{ name, marks, grade }] compulsory subjects; fourth: { on, name, marks, grade } or null.
 * → { status: 'empty' | 'error' | 'fail' | 'pass', gpa, letter, total, bonus, count, raw, failed: [names], errors: [index] }
 * Empty rows are left out. An F in a compulsory subject fails; an F in the 4th subject only gives no extra.
 */
export function sscGpa(rows, fourth = null) {
    const errors = [];
    const failed = [];
    let total = 0;
    let count = 0;
    rows.forEach((row, i) => {
        const r = resolve(row, SSC);
        if (!r) return;
        if (r.error) { errors.push(i); return; }
        count++;
        total += r.point;
        if (r.point === 0) failed.push(row.name?.trim() || 'বিষয় ' + bnDigits(i + 1));
    });
    const f = fourth?.on ? resolve(fourth, SSC) : null;
    const fourthError = Boolean(f?.error);
    const bonus = f && !f.error ? bonusOf(f.point) : 0;
    const base = { total: round2(total), bonus: round2(bonus), count, failed, errors, fourthError, fourthGrade: f && !f.error ? f.grade : null };
    if (errors.length || fourthError) return { ...base, status: 'error', gpa: null, letter: null, raw: null };
    if (!count) return { ...base, status: 'empty', gpa: null, letter: null, raw: null };
    if (failed.length) return { ...base, status: 'fail', gpa: 0, letter: 'F', raw: null };
    const raw = (total + bonus) / count;
    const gpa = Math.min(5, round2(raw));
    return { ...base, status: 'pass', gpa, letter: sscLetter(gpa), raw: round2(raw) };
}

/**
 * University CGPA: Σ(credit × point) ÷ Σ credit. rows: [{ name, credit, marks, grade }];
 * previous: { cgpa, credits } (strings or numbers, optional) to add earlier semesters.
 * → { status: 'empty' | 'error' | 'ok', cgpa, credits, points, termGpa, termCredits, errors: [{ i, what }], prevError }
 */
export function cgpa(rows, previous = null) {
    const errors = [];
    let credits = 0;
    let points = 0;
    rows.forEach((row, i) => {
        const c = num(row?.credit);
        const r = resolve(row, UGC);
        if (c === null && !r) return;
        if (r?.error) { errors.push({ i, what: 'marks' }); return; }
        if (c === null || Number.isNaN(c) || c <= 0 || c > 30) { errors.push({ i, what: 'credit' }); return; }
        if (!r) { errors.push({ i, what: 'grade' }); return; }
        credits += c;
        points += c * r.point;
    });
    const pg = num(previous?.cgpa);
    const pc = num(previous?.credits);
    let prevError = false;
    let prev = null;
    if (pg !== null || pc !== null) {
        if (pg === null || pc === null || Number.isNaN(pg) || Number.isNaN(pc) || pg > 4 || pc <= 0 || pc > 500) prevError = true;
        else prev = { cgpa: pg, credits: pc };
    }
    const termCredits = round2(credits);
    const termGpa = credits ? round2(points / credits) : null;
    const allCredits = credits + (prev?.credits ?? 0);
    const allPoints = points + (prev ? prev.cgpa * prev.credits : 0);
    const status = errors.length || prevError ? 'error' : allCredits ? 'ok' : 'empty';
    return {
        status, errors, prevError, termGpa, termCredits, termPoints: round2(points),
        cgpa: status === 'ok' ? round2(allPoints / allCredits) : null,
        credits: round2(allCredits), points: round2(allPoints), prev,
    };
}
