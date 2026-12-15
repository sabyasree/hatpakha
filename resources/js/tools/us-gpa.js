// D393 US school calculators (high school GPA, college GPA, final grade): pure functions, no DOM.
// Tested by tests/js/us-gpa.check.mjs. The page is ./us-gpa-page.js.
//
// Sources for the rules (every school sets its own; the pages say "most schools" and "check with your school"):
// - Letter grade ↔ percent ↔ points: the common College Board-style 4.0 conversion (A+ 97–100 and A 93–96 both 4.0,
//   A- 90–92 3.7, B+ 87–89 3.3 … D 65–66 1.0, F below 65 0.0), the plus/minus table College Board long published on
//   its "How to Convert Your GPA to a 4.0 Scale" page. Its current BigFuture page ("How to Calculate Your GPA on a 4.0
//   Scale", checked 2026-12-06) gives the whole-letter version (A 90–100 4.0, B 80–89 3.0 … F below 65 0.0) and says
//   some schools use no pluses and minuses and others other cutoffs, which is what the page tells the reader.
// - Weighting: the most common US practice adds 0.5 for honors and 1.0 for AP / IB / dual-enrollment classes on a 4.0 base
//   (weighted max 5.0); many schools add nothing to an F. Some schools use other amounts, so the reader can change them.
// - A+: most high schools and colleges count A+ as 4.0; some count it 4.3 (high schools) or 4.33 (colleges).
// - College D-: 0.7 on the usual plus/minus scale. P/NP and W carry credit or none but never count in the GPA.

/** [letter, lowest percent, points], highest first (high school; the reference table on the page is built from this) */
export const SCALE = [
    ['A+', 97, 4.0], ['A', 93, 4.0], ['A-', 90, 3.7],
    ['B+', 87, 3.3], ['B', 83, 3.0], ['B-', 80, 2.7],
    ['C+', 77, 2.3], ['C', 73, 2.0], ['C-', 70, 1.7],
    ['D+', 67, 1.3], ['D', 65, 1.0], ['F', 0, 0.0],
];

/** College letters and points (A+ 4.0 unless the reader says otherwise); P, NP and W are not in the GPA */
export const COLLEGE = [
    ['A+', 4.0], ['A', 4.0], ['A-', 3.7], ['B+', 3.3], ['B', 3.0], ['B-', 2.7], ['C+', 2.3], ['C', 2.0], ['C-', 1.7],
    ['D+', 1.3], ['D', 1.0], ['D-', 0.7], ['F', 0.0],
];
export const NOT_COUNTED = { P: 'Pass', NP: 'No pass', W: 'Withdrawn' };

export const TYPES = { regular: 'Regular', honors: 'Honors', ap: 'AP', ib: 'IB', dual: 'Dual enrollment' };
export const DEFAULT_BONUS = { honors: 0.5, ap: 1.0, ib: 1.0, dual: 1.0 };

/** '3.5', ' 92 ', '3,5' → number; '' → null; anything else → NaN */
export function num(s) {
    const t = String(s ?? '').trim().replace(',', '.').replace(/%$/, '').trim();
    if (t === '') return null;
    return /^\d+(\.\d+)?$|^\.\d+$/.test(t) ? Number(t) : NaN;
}

const round = (x, p = 2) => Math.round((x + (x >= 0 ? 1e-9 : -1e-9)) * 10 ** p) / 10 ** p;
export const fmt = (x, p = 2) => round(x, p).toFixed(p);
/** 92.5 → '92.5', 90 → '90' */
export const pct = (x) => String(round(x, 1));

/** 'a-', 'B +', 'b−' → 'A-', 'B+'; null if it is not a letter grade */
export function letterOf(s, allowed = SCALE.map(([l]) => l)) {
    const t = String(s ?? '').trim().toUpperCase().replace(/\s+/g, '').replace(/[−–—]/g, '-');
    return allowed.includes(t) ? t : null;
}

/** percent → letter on the high-school scale (above 100, extra credit, is still an A+) */
export function letterFromPercent(p) {
    if (typeof p !== 'number' || !(p >= 0)) return null;
    return SCALE.find(([, min]) => p >= min)[0];
}

/**
 * Points for a letter. opts.aPlus: 4.0 (default) or 4.3 / 4.33; opts.plusMinus false: A- and A+ count as A, B+ as B …
 * (some schools use whole letters only).
 */
export function pointsOf(letter, opts = {}, table = SCALE.map(([l, , p]) => [l, p])) {
    const { aPlus = 4.0, plusMinus = true } = opts;
    let l = letter;
    if (!plusMinus) l = l[0] === 'F' ? 'F' : l[0];
    if (l === 'A+') return aPlus;
    const row = table.find(([x]) => x === l);
    return row ? row[1] : null;
}

/**
 * A high-school grade as typed: a letter ('B+') or a percent ('88', '88%').
 * → null (empty) | { letter, from: 'letter'|'percent', percent? } | { error: 'grade' }
 */
export function readGrade(s) {
    const t = String(s ?? '').trim();
    if (t === '') return null;
    const l = letterOf(t);
    if (l) return { letter: l, from: 'letter' };
    const p = num(t);
    if (p !== null && !Number.isNaN(p) && p <= 150) return { letter: letterFromPercent(p), from: 'percent', percent: p };
    return { error: 'grade' };
}

/** credits as typed; '' counts as the default */
function credits(s, fallback) {
    const c = num(s);
    if (c === null) return fallback;
    return !Number.isNaN(c) && c > 0 && c <= 30 ? c : NaN;
}

/** previous cumulative GPA and credits: both or neither. → null | { gpa, credits } | { error } */
function previous(prev, maxGpa) {
    const g = num(prev?.gpa);
    const c = num(prev?.credits);
    if (g === null && c === null) return null;
    if (g === null || c === null || Number.isNaN(g) || Number.isNaN(c) || g < 0 || g > maxGpa || c <= 0 || c > 1000) return { error: 'prev' };
    return { gpa: g, credits: c };
}

/**
 * High-school GPA.
 * rows: [{ name, grade, type, credits }]; opts: { bonus: {honors, ap, ib, dual}, aPlus, plusMinus, weightF }
 * prev: { gpa, credits, kind: 'weighted'|'unweighted' }
 * → { status: 'empty'|'error'|'ok' (ok with errors: those rows are left out), errors: [{ i, what }], unweighted, weighted, credits, count, max, rows: [...],
 *     cumulative: { kind, gpa, credits } | null, prevError }
 */
export function highSchool(rows, opts = {}, prev = null) {
    const bonus = { ...DEFAULT_BONUS, ...(opts.bonus || {}) };
    const errors = [];
    const used = [];
    let pts = 0, wpts = 0, cr = 0, maxBonus = 0;
    rows.forEach((row, i) => {
        const g = readGrade(row.grade);
        if (g === null) return;
        if (g.error) { errors.push({ i, what: 'grade' }); return; }
        const c = credits(row.credits, 1);
        if (Number.isNaN(c)) { errors.push({ i, what: 'credits' }); return; }
        const p = pointsOf(g.letter, opts);
        const type = TYPES[row.type] ? row.type : 'regular';
        // most schools add no weight to a failing grade (opts.weightF lets a school's own rule in)
        const b = type === 'regular' || (g.letter === 'F' && !opts.weightF) ? 0 : Number(bonus[type]) || 0;
        pts += p * c; wpts += (p + b) * c; cr += c;
        maxBonus = Math.max(maxBonus, Number(bonus[type]) || 0);
        used.push({ i, letter: g.letter, percent: g.percent ?? null, points: p, weighted: p + b, credits: c, type });
    });
    const aTop = opts.aPlus ?? 4.0;
    const maxGpa = Math.max(aTop, 4) + Math.max(0, ...Object.values(bonus).map(Number).filter((x) => x >= 0));
    const pv = previous(prev, maxGpa);
    const out = { status: 'empty', errors, rows: used, credits: cr, count: used.length, unweighted: null, weighted: null, cumulative: null, prevError: Boolean(pv?.error) };
    // a row that cannot be read is left out (it shows its own hint) and the GPA comes from the rows that can; only when
    // no row can be read is the result an error
    if (!cr) { if (errors.length) out.status = 'error'; return out; }
    out.status = 'ok';
    out.unweighted = pts / cr;
    out.weighted = wpts / cr;
    if (pv && !pv.error) {
        const kind = prev.kind === 'weighted' ? 'weighted' : 'unweighted';
        const now = kind === 'weighted' ? wpts : pts;
        out.cumulative = { kind, gpa: (pv.gpa * pv.credits + now) / (pv.credits + cr), credits: pv.credits + cr, prev: pv };
    }
    return out;
}

/**
 * College GPA. rows: [{ name, grade, credits }] (grade: a COLLEGE letter, or P / NP / W); opts: { aPlus }
 * prev: { gpa, credits } → { status, errors, gpa, credits (counted), points, skipped (P/NP/W credits),
 *   cumulative: { gpa, credits, prev } | null, prevError }
 */
export function college(rows, opts = {}, prev = null) {
    const errors = [];
    let pts = 0, cr = 0, skipped = 0, count = 0;
    const table = COLLEGE;
    rows.forEach((row, i) => {
        const g = String(row.grade ?? '').trim().toUpperCase();
        if (!g) return;
        const c = credits(row.credits, 3);
        if (Number.isNaN(c)) { errors.push({ i, what: 'credits' }); return; }
        if (NOT_COUNTED[g]) { skipped += c; return; }
        const p = pointsOf(g, { aPlus: opts.aPlus ?? 4.0 }, table);
        if (p === null) { errors.push({ i, what: 'grade' }); return; }
        pts += p * c; cr += c; count++;
    });
    const pv = previous(prev, opts.aPlus ?? 4.0);
    const out = { status: 'empty', errors, gpa: null, credits: cr, points: pts, skipped, count, cumulative: null, prevError: Boolean(pv?.error) };
    if (errors.length && !cr) { out.status = 'error'; return out; }   // as above: unreadable rows are left out
    if (pv && !pv.error) out.cumulative = { gpa: (pv.gpa * pv.credits + pts) / (pv.credits + cr), credits: pv.credits + cr, prev: pv };
    if (!cr && !out.cumulative) return out;
    out.status = 'ok';
    out.gpa = cr ? pts / cr : null;
    return out;
}

/**
 * The average needed over `more` credits to bring a cumulative GPA of `now` over `done` credits to `target`.
 * → { needed, status: 'ok' | 'impossible' (needs more than the top grade) | 'already' (any grades, even all F, keep it) }
 */
export function targetGpa(now, done, target, more, top = 4.0) {
    if (![now, done, target, more].every((x) => typeof x === 'number' && Number.isFinite(x)) || done < 0 || more <= 0 || target < 0 || target > top) return null;
    const needed = (target * (done + more) - now * done) / more;
    const best = (now * done + top * more) / (done + more);
    if (needed > top + 1e-9) return { needed, status: 'impossible', best };
    if (needed <= 0) return { needed, status: 'already', best };
    return { needed, status: 'ok', best };
}

/** Grade letter on the plain 90/80/70/60 scale used for the final-grade table */
export const FINAL_CUTS = [['A', 90], ['B', 80], ['C', 70], ['D', 60]];
export const finalLetter = (p) => (FINAL_CUTS.find(([, min]) => p >= min) || ['F'])[0];

/**
 * Score needed on the final: needed = (desired − current × (1 − w)) / w, with w the final's weight as a fraction.
 * All in percent. → { needed, status: 'ok' | 'over' (more than 100%) | 'safe' (0% or less: you have it already) } | null
 */
export function neededOnFinal(current, weight, desired) {
    if (![current, weight, desired].every((x) => typeof x === 'number' && Number.isFinite(x))) return null;
    if (!(weight > 0 && weight <= 100) || current < 0 || desired < 0) return null;
    const w = weight / 100;
    const needed = (desired - current * (1 - w)) / w;
    return { needed, status: needed > 100 + 1e-9 ? 'over' : needed <= 0 ? 'safe' : 'ok' };
}

/** The reverse: the course grade with `score` on the final */
export function gradeWithFinal(current, weight, score) {
    if (![current, weight, score].every((x) => typeof x === 'number' && Number.isFinite(x))) return null;
    if (!(weight > 0 && weight <= 100) || current < 0 || score < 0) return null;
    const w = weight / 100;
    return current * (1 - w) + score * w;
}
