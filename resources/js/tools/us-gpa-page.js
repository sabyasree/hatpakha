// D393/D433: the three US school calculators (resources/views/printables/{high-school-gpa,college-gpa,final-grade}-calculator.blade.php).
// The root's data-gpa-kind says which: hs | college | final. The rules are in ./us-gpa.js (tests/js/us-gpa.check.mjs).
// D433: the result is a sheet of paper on the mat (a GPA report, or a final exam plan), drawn in the page and filled here as
// the reader types; Print puts a copy of that sheet alone on a Letter or A4 page (h.printOnly), with the scale it used.
// Its look is resources/css/tools/us-gpa.css (sized in cqw, so preview and paper are one drawing). Site fonts on paper.
// Entries are kept in this browser only (h.store), one set per calculator. User text is only ever set as .value or .textContent.
import '../../css/tools/us-gpa.css';
import {
    highSchool, college, targetGpa, neededOnFinal, gradeWithFinal, finalLetter, readGrade, num, fmt, pct, pointsOf,
    COLLEGE, NOT_COUNTED, DEFAULT_BONUS, TYPES, SCALE,
} from './us-gpa.js';

const KEY = { hs: 'hp.usgpa.hs', college: 'hp.usgpa.college', final: 'hp.usgpa.final' };
/** the printable area inside 11 mm margins (tools.js printOnly), portrait */
const AREA = { letter: [192, 254], a4: [186, 272] };
const PAPERS = { letter: 'US Letter', a4: 'A4' };
const blankMeta = () => ({ name: '', term: '', class: '', paper: 'letter', ink: false });

const el = (tag, cls = '', text = null) => {
    const e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text !== null) e.textContent = text;
    return e;
};
/** 3.7 → '3.7', 4 → '4.0', 4.33 → '4.33', 12.99 → '12.99' (grade points as people write them) */
const gp = (x) => { const r = Math.round(x * 100) / 100; return r.toFixed(Math.abs(r * 10 - Math.round(r * 10)) > 1e-9 ? 2 : 1); };
/** a big number on the sheet, with "/ 4.0" after it; empty = a line to write it on */
function big(node, value, small = '') {
    node.classList.toggle('is-empty', value === null);
    node.replaceChildren();
    if (value === null) return;
    node.append(document.createTextNode(value));
    if (small) node.append(el('small', '', small));
}

export function init(root, h) {
    const kind = ['hs', 'college', 'final'].includes(root.dataset.gpaKind) ? root.dataset.gpaKind : 'hs';
    const $ = (s) => root.querySelector(s);
    const $$ = (s) => [...root.querySelectorAll(s)];
    const msg = $('[data-gpa-msg]');
    const paper = $('[data-gpa-paper]');
    const sayEl = $('[data-gpa-say]');
    let summary = '';
    let finished = false;
    let sayTimer = null;
    const tell = (t) => { if (msg) msg.textContent = t; };
    const say = (t) => { clearTimeout(sayTimer); sayTimer = setTimeout(() => { if (sayEl) sayEl.textContent = t; }, 700); };
    const item = (text) => el('li', '', text);
    const done = () => { if (!finished) { finished = true; h.used('finish'); } };
    /** a sheet longer than the mat runs off its lower edge (faded); the print has it all */
    const fit = () => {
        const stage = paper.closest('.tl-stage');
        if (stage) requestAnimationFrame(() => stage.classList.toggle('is-cut', stage.scrollHeight > stage.clientHeight + 12));
    };

    // ---------------------------------------------------------------- shared: the sheet's own settings (name, paper, ink)
    let data = null;   // the calculator's entries, set below
    let blankSheet = true;   // a GPA with no result yet: it prints as a clean blank worksheet, without the screen's hints
    const meta = () => data.meta;
    function fillMeta() {
        $$('[data-gpa-meta]').forEach((i) => {
            const k = i.dataset.gpaMeta;
            if (i.type === 'radio') i.checked = i.value === String(meta()[k]);
            else if (i.type === 'checkbox') i.checked = Boolean(meta()[k]);
            else i.value = meta()[k] ?? '';
        });
    }
    function showMeta() {
        const m = meta();
        const who = $('[data-gpa-who]');
        if (who) who.textContent = m.name.trim();
        const term = who?.closest('.gr-who')?.querySelectorAll('.gr-wl span')[1];
        if (term && kind === 'college') term.textContent = m.term.trim();
        const title = $('[data-gpa-title]');
        if (title) title.textContent = m.class.trim() ? `${m.class.trim()}: what I need on the final` : 'What I need on the final';
        $('[data-gpa-print]')?.setAttribute('aria-label', `Print on ${PAPERS[m.paper]}`);
    }
    function wireMeta(save) {
        $$('[data-gpa-meta]').forEach((i) => i.addEventListener(i.type === 'text' ? 'input' : 'change', () => {
            const k = i.dataset.gpaMeta;
            if (i.type === 'radio') { if (i.checked) meta()[k] = i.value === 'a4' ? 'a4' : 'letter'; } else if (i.type === 'checkbox') meta()[k] = i.checked;
            else meta()[k] = i.value;
            save();
            showMeta();
        }));
    }

    // ---------------------------------------------------------------- shared: copy, print
    const copyText = () => `${summary}\nWorked out with the free calculator at ${location.origin}${location.pathname}`;
    $$('[data-gpa-copy]').forEach((b) => b.addEventListener('click', async () => {
        if (!summary) { tell('Fill in your grades first, then copy.'); say('Fill in your grades first, then copy.'); return; }
        try {
            await navigator.clipboard.writeText(copyText());
            h.used('copy');
            tell('Copied. Paste it wherever you like.');
            say('Copied.');
            $$('[data-gpa-copy]').forEach((x) => {
                if (x.dataset.label) return;
                x.dataset.label = x.textContent;
                x.textContent = '✓ Copied';
                setTimeout(() => { x.textContent = x.dataset.label; delete x.dataset.label; }, 2000);
            });
        } catch (err) {
            const line = $('[data-gpa-line]');
            const r = document.createRange(); r.selectNodeContents(line);
            const s = getSelection(); s.removeAllRanges(); s.addRange(r);
            tell('Your browser blocked copying: the result is selected, so copy it with Ctrl+C or a long press.');
        }
    }));

    /** the printed page: the sheet itself (a copy, full width), then for a GPA the scale it used, and the credit */
    function printDoc() {
        const m = meta();
        const [W, H] = AREA[m.paper];
        const page = el('div', 'gr-page tl-sheet-page' + (m.ink ? ' is-ink' : ''));
        page.style.cssText = `width:${W}mm;min-height:${H}mm;padding-bottom:6mm;`;
        const wrap = el('div', 'gr-w');
        const copy = paper.cloneNode(true);
        if (blankSheet) worksheet(copy);
        wrap.append(copy);
        page.append(wrap);
        const ref = kind === 'final' ? planBlock() : refBlock();
        if (ref) page.append(ref);
        page.append(el('div', 'gr-credit', 'hatpakha.com'));
        return page;
    }
    /** a sheet with nothing worked out yet prints as a worksheet: the screen's hint ("Type a grade…") becomes the
     *  sum to do by hand, and the empty rows get lines in every column (Points and Weighted too) */
    function worksheet(copy) {
        const line = copy.querySelector('[data-gpa-line]');
        if (kind === 'final') {
            if (line) line.textContent = 'Needed = (goal − now × (1 − w)) ÷ w, where w is the final\'s weight as a decimal (20% = 0.2).';
            const rev = copy.querySelector('[data-gpa-reverse]');
            if (rev) rev.textContent = 'Final grade = now × (1 − w) + score × w';
            copy.querySelectorAll('[data-gpa-work]').forEach((x) => x.replaceChildren());
            return;
        }
        if (line) line.textContent = kind === 'hs'
            ? 'GPA = (points × credits for each class, added up) ÷ all the credits. Weighted: use the points with the bonus.'
            : 'Quality points = points × credits. Semester GPA = all the quality points ÷ the graded credits.';
        copy.querySelectorAll('[data-gpa-work], [data-gpa-goal]').forEach((x) => x.replaceChildren());
        const body = copy.querySelector('[data-gpa-tbody]');
        if (!body) return;
        for (const tr of body.rows) {
            if (!tr.querySelector('td.c.gap')) continue;
            tr.querySelectorAll('td.p, td.w').forEach((td) => { td.textContent = ''; td.classList.add('gap'); });
        }
    }
    /** under a printed exam plan: the grade with each score on the final (when the boxes are filled), and lines for a study plan */
    function planBlock() {
        const box = el('div', 'gr-ref-print');
        const cols = el('div', 'cols');
        const left = el('div');
        const c = num(data.current);
        const w = num(data.weight);
        left.append(el('h3', '', 'Your grade with each score'));
        const t = el('table');
        const head = el('tr');
        ['Score on the final', 'Your grade'].forEach((x) => head.append(el('th', '', x)));
        const thead = el('thead'); thead.append(head);
        const tb = el('tbody');
        const ok = c !== null && w !== null && !Number.isNaN(c) && !Number.isNaN(w) && w > 0 && w <= 100;
        for (const score of [100, 95, 90, 85, 80, 75, 70, 65, 60, 50, 0]) {
            const g = ok ? gradeWithFinal(c, w, score) : null;
            const tr = el('tr');
            tr.append(el('td', '', `${score}%`), el('td', '', g === null ? '' : `${pct(g)}% (${finalLetter(g)})`));
            tb.append(tr);
        }
        t.append(thead, tb);
        left.append(t);
        const right = el('div');
        right.append(el('h3', '', 'My study plan'), el('p', '', 'Topics to review, and when:'));
        for (let i = 0; i < 9; i++) right.append(el('div', 'gr-wline'));
        cols.append(left, right);
        box.append(cols);
        return box;
    }
    /** the scale under a printed GPA report (left out when the class list is long, so the page stays one sheet) */
    function refBlock() {
        if (data.rows.length > 12) return null;
        const box = el('div', 'gr-ref-print');
        const cols = el('div', 'cols');
        const table = (head, rows) => {
            const t = el('table');
            const tr = el('tr');
            head.forEach((x) => tr.append(el('th', '', x)));
            const thead = el('thead'); thead.append(tr);
            const tb = el('tbody');
            rows.forEach((r) => { const x = el('tr'); r.forEach((c) => x.append(el('td', '', c))); tb.append(x); });
            t.append(thead, tb);
            return t;
        };
        const left = el('div');
        const right = el('div');
        if (kind === 'hs') {
            const aPlus = data.opts.aPlus === '4.3' ? '4.3' : '4.0';
            left.append(el('h3', '', 'The scale used'), table(['Letter', 'Percent', 'Points'],
                SCALE.map(([l, min], i) => [l, i === 0 ? '97–100' : l === 'F' ? 'Below 65' : `${min}–${SCALE[i - 1][1] - 1}`, l === 'A+' ? aPlus : gp(pointsOf(l))])));
            right.append(el('h3', '', 'How it is worked out'),
                el('p', '', 'Unweighted: each class\'s points times its credits, added up, divided by all the credits. Every class counts the same, up to 4.0.'),
                el('p', '', `Weighted: the same, with a bonus for harder classes (here honors +${bonusText('honors')}, AP and IB +${bonusText('ap')}, dual enrollment +${bonusText('dual')}). Most schools add no bonus to an F.`),
                el('p', '', 'Every school sets its own rules. Your official GPA is the one on your transcript.'));
        } else {
            const aPlus = data.opts.aPlus === '4.33' ? '4.33' : '4.0';
            left.append(el('h3', '', 'The scale used'), table(['Grade', 'Points'],
                [...COLLEGE.map(([l, p]) => [l, l === 'A+' ? aPlus : gp(p)]), ['P, NP, W', 'Not counted']]));
            right.append(el('h3', '', 'How it is worked out'),
                el('p', '', 'Quality points: each course\'s grade points times its credit hours. Semester GPA: all quality points divided by the credit hours that carry a grade.'),
                el('p', '', 'Cumulative GPA: earlier GPA times its credits, plus this semester\'s quality points, divided by all the credits together.'),
                el('p', '', 'Colleges differ on A+, repeated courses and transfer credit. Your official GPA is the one on your transcript.'));
        }
        cols.append(left, right);
        box.append(cols);
        return box;
    }
    const bonusText = (k) => { const x = num(data.opts.bonus?.[k]); return gp(x === null || Number.isNaN(x) ? DEFAULT_BONUS[k] : x); };

    h.printOnly(printDoc, () => meta().paper);
    $$('[data-gpa-print]').forEach((b) => b.addEventListener('click', async () => {
        await h.fontsReady();   // the sheet prints in the site's own fonts
        window.print();
    }));

    if (kind === 'final') return finalGrade();
    return gpa();

    // ---------------------------------------------------------------- high school and college
    function gpa() {
        const hs = kind === 'hs';
        const word = hs ? 'Class' : 'Course';
        const defCredits = hs ? '1' : '3';
        const blankRow = () => (hs ? { name: '', grade: '', type: 'regular', credits: '1' } : { name: '', grade: '', credits: '3' });
        const blank = () => ({
            rows: Array.from({ length: hs ? 6 : 5 }, blankRow),
            prev: { gpa: '', credits: '', kind: 'unweighted' },
            opts: hs ? { aPlus: '4', plusMinus: true, bonus: { honors: '0.5', ap: '1', dual: '1' } } : { aPlus: '4' },
            target: { gpa: '', more: '' },
            meta: blankMeta(),
        });
        const load = () => {
            const v = h.store.get(KEY[kind], null);
            if (!v || !Array.isArray(v.rows) || !v.rows.length) return blank();
            const b = blank();
            const rows = v.rows.slice(0, 20).map((r) => ({ ...blankRow(), ...(r && typeof r === 'object' ? r : {}) }));
            return { ...b, ...v, rows, prev: { ...b.prev, ...v.prev }, opts: { ...b.opts, ...v.opts, bonus: { ...b.opts.bonus, ...(v.opts?.bonus || {}) } },
                target: { ...b.target, ...v.target }, meta: { ...b.meta, ...(v.meta || {}) } };
        };
        data = load();
        const save = () => h.store.set(KEY[kind], data);
        let uid = 0;
        const normal = (v) => { const x = num(v); return x === null || Number.isNaN(x) ? String(v ?? '') : String(x); };

        const options = () => {
            const o = { aPlus: Number(data.opts.aPlus) || 4 };
            if (hs) {
                o.plusMinus = data.opts.plusMinus !== false;
                const b = (k) => { const x = num(data.opts.bonus[k]); return x === null ? DEFAULT_BONUS[k] : (Number.isNaN(x) || x > 2 ? NaN : x); };
                o.bonus = { honors: b('honors'), ap: b('ap'), ib: b('ap'), dual: b('dual') };
            }
            return o;
        };

        function makeRow(row, n) {
            const li = $('[data-gpa-tpl]').content.firstElementChild.cloneNode(true);
            const id = ++uid;
            li.querySelector('[data-gpa-n]').textContent = String(n);
            li.querySelectorAll('[data-gpa-f]').forEach((f) => {
                const k = f.dataset.gpaF;
                f.id = `gpa-${id}-${k}`;
                const l = li.querySelector(`[data-gpa-l="${k}"]`);
                l.htmlFor = f.id;
                if (k === 'name') { f.placeholder = `${word} ${n}: name (optional)`; l.textContent = `${word} ${n} name`; }
                if (k === 'grade' && hs) f.placeholder = 'A or 92';
                if (k === 'credits') f.placeholder = defCredits;
                f.value = row[k] ?? '';
            });
            const hint = li.querySelector('[data-gpa-hint]');
            hint.id = `gpa-${id}-hint`;
            const grade = li.querySelector('[data-gpa-f="grade"]');
            const credit = li.querySelector('[data-gpa-f="credits"]');
            grade.setAttribute('aria-describedby', hint.id);
            li.querySelector('[data-gpa-del]').setAttribute('aria-label', `Remove ${word.toLowerCase()} ${n}`);
            const mark = () => {
                let text = '';
                let bad = false;
                if (hs) {
                    const g = readGrade(row.grade);
                    grade.setAttribute('aria-invalid', String(Boolean(g?.error)));
                    if (g?.error) { text = 'Type a letter (A, B+, C-) or a percent (0–100).'; bad = true; } else if (g?.from === 'percent') {
                        text = `${pct(g.percent)}% is ${data.opts.plusMinus === false && g.letter !== 'F' ? g.letter[0] : g.letter}` + (g.percent > 100 ? ' (over 100% counts as A+)' : '');
                    }
                }
                const c = num(row.credits);
                const badC = c !== null && !(c > 0 && c <= 30);
                credit.setAttribute('aria-invalid', String(badC));
                if (badC) { text = 'Credits: a number more than 0, up to 30.'; bad = true; }
                hint.textContent = text;
                hint.classList.toggle('is-bad', bad);
            };
            const onChange = (e) => {
                const f = e.target.dataset.gpaF;
                if (!f) return;
                row[f] = e.target.value;
                mark(); save(); show();
            };
            li.addEventListener('input', onChange);
            li.addEventListener('change', onChange);
            // credits stepper: half a credit (high school) or one (college), never below the step
            li.querySelectorAll('[data-gpa-step]').forEach((b) => b.addEventListener('click', () => {
                const by = Number(b.dataset.gpaStep);
                const step = Math.abs(by);
                const now = num(credit.value);
                const base = now === null || Number.isNaN(now) ? Number(defCredits) : now;
                const next = Math.min(30, Math.max(step, Math.round((base + by) / step) * step));
                credit.value = pct(next);
                credit.dispatchEvent(new Event('input', { bubbles: true }));
            }));
            li.querySelector('[data-gpa-del]').addEventListener('click', () => {
                if (data.rows.length <= 1) { tell('At least one row stays. To empty it, clear its grade.'); return; }
                const at = data.rows.indexOf(row);
                data.rows.splice(at, 1);
                save(); build(); show();
                tell(`${word} removed.`);
                const rows = $$('[data-gpa-rows] > li');
                (rows[Math.min(at, rows.length - 1)]?.querySelector('[data-gpa-del]') ?? $('[data-gpa-add]')).focus();
            });
            mark();
            return li;
        }

        function build() {
            $('[data-gpa-rows]').replaceChildren(...data.rows.map((row, i) => makeRow(row, i + 1)));
            $$('[data-gpa-prev]').forEach((i) => {
                const k = i.dataset.gpaPrev;
                if (i.type === 'radio') i.checked = i.value === (data.prev.kind === 'weighted' ? 'weighted' : 'unweighted');
                else i.value = data.prev[k] ?? '';
            });
            $$('[data-gpa-target]').forEach((i) => { i.value = data.target[i.dataset.gpaTarget] ?? ''; });
            $$('[data-gpa-bonus]').forEach((i) => { i.checked = i.value === normal(data.opts.bonus[i.dataset.gpaBonus]); });
            $$('[data-gpa-opt]').forEach((i) => {
                const k = i.dataset.gpaOpt;
                if (i.type === 'checkbox') i.checked = data.opts[k] !== false;
                else i.checked = i.value === normal(data.opts[k]);
            });
            fillMeta();
            showMeta();
        }

        /** the sheet's table: one line per row of the form; a row with nothing typed is lines to write on */
        function sheetRows(r, o) {
            const used = new Map((hs ? r.rows : []).map((x) => [x.i, x]));
            const bad = new Set(r.errors.map((e) => e.i));
            return data.rows.map((row, i) => {
                const tr = el('tr');
                const name = String(row.name ?? '').trim();
                const g = String(row.grade ?? '').trim();
                const empty = !name && !g;
                if (bad.has(i)) tr.className = 'is-bad';
                const td = (cls, text = '', gap = false) => { const c = el('td', cls + (gap ? ' gap' : ''), text); tr.append(c); return c; };
                td('n', String(i + 1));
                td('c' + (name ? '' : ' off'), name || (g ? `${word} ${i + 1}` : ''), empty);
                const c = num(row.credits);
                const cr = c === null ? Number(defCredits) : c;
                const crText = Number.isNaN(cr) ? String(row.credits) : pct(cr);
                if (hs) {
                    const u = used.get(i);
                    td('t', g ? TYPES[row.type] ?? 'Regular' : '', !g);
                    const letter = u ? (o.plusMinus === false && u.letter !== 'F' ? u.letter[0] : u.letter) : g.toUpperCase();
                    td('g', letter, !g);
                    td('k', empty ? '' : crText, empty);
                    td('p', u ? gp(u.points) : '');
                    td('w', u ? gp(u.weighted) : '');
                } else {
                    const up = g.toUpperCase();
                    const skip = Boolean(NOT_COUNTED[up]);
                    const p = !g || skip ? null : pointsOf(up, { aPlus: o.aPlus }, COLLEGE);
                    td('g', up, !g);
                    td('k', empty ? '' : crText, empty);
                    td('p' + (skip ? ' off' : ''), skip ? '—' : p === null ? '' : gp(p));
                    td('w' + (skip ? ' off' : ''), skip ? '—' : p === null || Number.isNaN(cr) ? '' : gp(p * cr));
                }
                return tr;
            });
        }

        function show() {
            const o = options();
            const lines = [];
            let line = hs ? 'Type a grade to see your GPA.' : 'Pick a grade to see your GPA.';
            let a = null;
            let b = null;
            summary = '';
            const badBonus = hs && Object.values(o.bonus).some(Number.isNaN);
            const r = hs ? highSchool(data.rows, badBonus ? { ...o, bonus: DEFAULT_BONUS } : o, data.prev) : college(data.rows, o, data.prev);
            $$('[data-gpa-prev]').forEach((i) => { if (i.type !== 'radio') i.setAttribute('aria-invalid', String(r.prevError)); });
            const name = (i) => String(data.rows[i].name ?? '').trim() || `${word} ${i + 1}`;

            if (r.status === 'error') {
                const e = r.errors[0];
                line = `${name(e.i)}: ` + (e.what === 'credits' ? 'credits must be more than 0 (up to 30).' : 'type a letter grade (A, B+, C-) or a percent.');
            } else if (r.status === 'ok' && hs) {
                a = fmt(r.unweighted); b = fmt(r.weighted);
                const cr = pct(r.credits);
                line = `${r.count} ${r.count === 1 ? 'class' : 'classes'}, ${cr} ${r.credits === 1 ? 'credit' : 'credits'}`;
                const weightedRows = r.rows.filter((x) => x.weighted !== x.points);
                lines.push(`Grade points × credits: ${fmt(r.unweighted * r.credits)} ÷ ${cr} credits = ${a} unweighted`);
                if (weightedRows.length) lines.push(`With the bonus for ${weightedRows.length} ${weightedRows.length === 1 ? 'class' : 'classes'} (${[...new Set(weightedRows.map((x) => TYPES[x.type]))].join(', ')}): ${fmt(r.weighted * r.credits)} ÷ ${cr} = ${b} weighted`);
                else lines.push('No honors, AP, IB or dual enrollment grades, so weighted = unweighted.');
                summary = `My high school GPA: ${a} unweighted, ${b} weighted (${line}).`;
                if (r.cumulative) {
                    const c = r.cumulative;
                    lines.push(`New cumulative ${c.kind}: (${fmt(c.prev.gpa)} × ${pct(c.prev.credits)} + ${fmt((c.kind === 'weighted' ? r.weighted : r.unweighted) * r.credits)}) ÷ ${pct(c.credits)} = ${fmt(c.gpa)}`);
                    line += ` · new cumulative ${c.kind} GPA ${fmt(c.gpa)}`;
                    summary += ` New cumulative ${c.kind} GPA: ${fmt(c.gpa)} over ${pct(c.credits)} credits.`;
                }
                if (badBonus) lines.push('A bonus is not a number from 0 to 2, so the usual amounts are used.');
                done();
            } else if (r.status === 'ok') {
                a = r.gpa === null ? null : fmt(r.gpa);
                b = r.cumulative ? fmt(r.cumulative.gpa) : a;
                if (r.gpa !== null) {
                    lines.push(`Quality points: ${fmt(r.points)} ÷ ${pct(r.credits)} credits = ${a}`);
                    line = `${r.count} ${r.count === 1 ? 'course' : 'courses'}, ${pct(r.credits)} graded credits`;
                    summary = `My semester GPA: ${a} (${pct(r.credits)} credits).`;
                } else line = 'No graded courses this semester yet.';
                if (r.skipped) lines.push(`${pct(r.skipped)} credits of P, NP or W are not in the GPA.`);
                if (r.cumulative) {
                    const c = r.cumulative;
                    lines.push(`Cumulative: (${fmt(c.prev.gpa)} × ${pct(c.prev.credits)} + ${fmt(r.points)}) ÷ ${pct(c.credits)} credits = ${b}`);
                    line += ` · cumulative over ${pct(c.credits)} credits`;
                    summary += ` My new cumulative GPA: ${b} (${pct(c.credits)} credits).`;
                }
                summary = summary.trim();
                done();
            } else if (r.prevError) {
                line = 'Give both your earlier GPA and its credits.';
            }
            blankSheet = r.status !== 'ok';
            if (r.status === 'ok' && r.errors.length) {
                const left = r.errors.map((e) => name(e.i));
                line += ` · ${left.length} left out`;
                lines.unshift(`Not counted until fixed: ${left.join(', ')} (see the red note on ${left.length === 1 ? 'that row' : 'those rows'}).`);
            }
            if (r.prevError && r.status === 'ok') lines.push('Earlier GPA: give both the GPA and its credits (GPA no higher than the scale allows).');

            // the sheet
            $('[data-gpa-tbody]').replaceChildren(...sheetRows(r, o));
            if (hs) {
                const top = Math.max(o.aPlus, 4) + Math.max(0, ...Object.values(o.bonus).filter((x) => !Number.isNaN(x)));
                big($('[data-gpa-value="unweighted"]'), a, `/ ${fmt(Math.max(o.aPlus, 4), 1)}`);
                big($('[data-gpa-value="weighted"]'), b, `/ ${fmt(top, 1)}`);
                $('[data-gpa-rules]').textContent = `Weighting: Honors +${bonusText('honors')} · AP and IB +${bonusText('ap')} · Dual enrollment +${bonusText('dual')} · A+ counts ${gp(o.aPlus)}`
                    + (o.plusMinus ? '' : ' · whole letters only (no + or −)') + '. Your official GPA is the one on your transcript.';
                $('[data-gpa-mini-value]').textContent = a === null ? 'GPA –' : `${a} · ${b}`;
            } else {
                big($('[data-gpa-value="term"]'), a, '/ 4.0');
                big($('[data-gpa-value="cumulative"]'), r.cumulative ? b : null, '/ 4.0');
                $('[data-gpa-rules]').textContent = `Plus/minus 4.0 scale, A+ counts ${gp(o.aPlus)}. P, NP and W are not in the GPA. Your official GPA is the one on your transcript.`;
                $('[data-gpa-mini-value]').textContent = a === null && !r.cumulative ? 'GPA –' : `${a ?? '–'} · ${r.cumulative ? b : '–'}`;
            }
            $('[data-gpa-line]').textContent = line;
            $('[data-gpa-work]').replaceChildren(...lines.map(item));
            if (!hs) target(r);
            say(summary || line);
            fit();
        }

        /** college only: the average needed to reach a target cumulative GPA (in the form and on the sheet) */
        function target(r) {
            const out = $('[data-gpa-target-out]');
            const goal = $('[data-gpa-goal]');
            const t = num(data.target.gpa);
            const more = num(data.target.more);
            const top = Number(data.opts.aPlus) || 4;
            const now = r.status === 'ok' ? (r.cumulative ?? (r.gpa !== null ? { gpa: r.gpa, credits: r.credits } : null)) : null;
            root.querySelector('[data-gpa-target="gpa"]').setAttribute('aria-invalid', String(t !== null && (Number.isNaN(t) || t > top)));
            root.querySelector('[data-gpa-target="more"]').setAttribute('aria-invalid', String(more !== null && (Number.isNaN(more) || more <= 0)));
            goal.textContent = '';
            if (!now) { out.textContent = 'Fill in this semester or your earlier GPA, then a target.'; return; }
            if (t === null || more === null) { out.textContent = `Your GPA now: ${fmt(now.gpa)} over ${pct(now.credits)} credits. Type a target and the credits still to take.`; return; }
            const x = targetGpa(now.gpa, now.credits, t, more, top);
            if (!x) { out.textContent = `Type a target from 0 to ${fmt(top)} and credits more than 0.`; return; }
            if (x.status === 'impossible') out.textContent = `Not possible in ${pct(more)} credits: you would need a ${fmt(x.needed)} average, above the top grade. Straight A's would bring you to ${fmt(x.best)}.`;
            else if (x.status === 'already') out.textContent = `You stay at ${fmt(t)} or above whatever your grades: even all F's over ${pct(more)} credits would leave ${fmt((now.gpa * now.credits) / (now.credits + more))}.`;
            else out.textContent = `You need an average of ${fmt(x.needed)} over the next ${pct(more)} credits to reach ${fmt(t)}.`;
            goal.textContent = `Target ${fmt(t)}: ${out.textContent}`;
            summary += summary ? ` ${out.textContent}` : '';
        }

        $('[data-gpa-add]').addEventListener('click', () => {
            if (data.rows.length >= 20) { tell('Up to 20 rows. For more, work it out in two parts using the earlier GPA box.'); return; }
            data.rows.push(blankRow());
            save(); build(); show();
            tell('');
            $('[data-gpa-rows]').lastElementChild?.querySelector('[data-gpa-f="name"]')?.focus();
        });
        $$('[data-gpa-prev]').forEach((i) => i.addEventListener(i.type === 'radio' ? 'change' : 'input', () => {
            if (i.type === 'radio' && !i.checked) return;
            data.prev[i.dataset.gpaPrev] = i.value; save(); show();
        }));
        $$('[data-gpa-target]').forEach((i) => i.addEventListener('input', () => {
            data.target[i.dataset.gpaTarget] = i.value; save(); show();
        }));
        $$('[data-gpa-bonus]').forEach((i) => i.addEventListener('change', () => {
            if (!i.checked) return;
            data.opts.bonus[i.dataset.gpaBonus] = i.value; save(); show();
        }));
        $$('[data-gpa-opt]').forEach((i) => i.addEventListener('change', () => {
            if (i.type === 'radio' && !i.checked) return;
            data.opts[i.dataset.gpaOpt] = i.type === 'checkbox' ? i.checked : i.value; save(); build(); show();
        }));
        wireMeta(save);
        $$('[data-gpa-reset]').forEach((b) => b.addEventListener('click', () => {
            if (!confirm(hs ? 'Clear every class, grade and setting?' : 'Clear every course, grade and setting?')) return;
            data = blank();
            save(); build(); show();
            tell('Cleared.');
            say('Cleared.');
        }));

        build();
        show();
    }

    // ---------------------------------------------------------------- final exam
    function finalGrade() {
        const blank = () => ({ current: '', weight: '', desired: '', score: '', meta: blankMeta() });
        const v0 = h.store.get(KEY.final, null) || {};
        data = { ...blank(), ...v0, meta: { ...blankMeta(), ...(v0.meta || {}) } };
        const inputs = $$('[data-gpa-in]');
        const save = () => h.store.set(KEY.final, data);
        const per = (x) => `${pct(x)}%`;
        const gap = () => el('span', 'gr-blank');
        const bar = $('[data-gpa-bar]');
        const part = (s) => bar.querySelector(s);

        function drawBar(v, r) {
            const ok = r !== null;
            bar.classList.toggle('is-empty', !ok);
            bar.querySelectorAll('.lab').forEach((x) => x.remove());
            if (!ok) return;
            const clamp = (x) => Math.max(0, Math.min(100, x));
            const have = clamp(v.current * (1 - v.weight / 100));
            const can = clamp(v.weight);
            part('.have').style.width = `${have}%`;
            part('.can').style.cssText = `left:${have}%;width:${Math.min(can, 100 - have)}%`;
            const goal = part('.goal');
            goal.classList.toggle('is-off', !(v.desired >= 0 && v.desired <= 100));
            goal.style.left = `${clamp(v.desired)}%`;
            goal.firstElementChild.textContent = `Goal ${per(v.desired)}`;
            const sc = part('.score');
            const g = typeof v.score === 'number' && !Number.isNaN(v.score) ? gradeWithFinal(v.current, v.weight, v.score) : null;
            sc.classList.toggle('is-off', g === null);
            if (g !== null) { sc.style.left = `${clamp(g)}%`; sc.firstElementChild.textContent = `With ${per(v.score)}: ${per(g)}`; }
            if (have >= 22) { const l = el('span', 'lab on-ink', `Earned: ${pct(have)} points`); l.style.left = '0'; bar.append(l); }
            if (can >= 18) { const l = el('span', 'lab', `The final: up to ${pct(can)}`); l.style.left = `${have}%`; bar.append(l); }
        }

        function show() {
            const v = {};
            inputs.forEach((i) => {
                const f = i.dataset.gpaIn;
                const x = num(data[f]);
                const bad = x !== null && (Number.isNaN(x) || (f === 'weight' ? !(x > 0 && x <= 100) : x > 200));
                i.setAttribute('aria-invalid', String(bad));
                v[f] = bad ? NaN : x;
            });
            const lines = [];
            let need = null;
            let line = 'Fill in the three boxes to see the score you need.';
            let sub = '';
            summary = '';
            const base = [v.current, v.weight].every((x) => typeof x === 'number' && !Number.isNaN(x));
            let r = null;
            if ([v.current, v.weight, v.desired].some(Number.isNaN)) line = 'Check the box marked in red: numbers only (the final\'s weight from 1 to 100).';
            else if (base && typeof v.desired === 'number') {
                r = neededOnFinal(v.current, v.weight, v.desired);
                const w = v.weight / 100;
                need = pct(r.needed);
                lines.push(`Before the final, your ${per(v.current)} counts ${pct(100 - v.weight)}%: ${per(v.current)} × ${pct(1 - w)} = ${pct(v.current * (1 - w))} points.`);
                lines.push(`(${pct(v.desired)} − ${pct(v.current * (1 - w))}) ÷ ${pct(w)} = ${per(r.needed)}`);
                if (r.status === 'over') {
                    line = `You'd need ${per(r.needed)}, more than 100%.`;
                    sub = `Only extra credit could get you to ${per(v.desired)}. With 100% on the final you would finish with ${per(gradeWithFinal(v.current, v.weight, 100))}.`;
                } else if (r.status === 'safe') {
                    need = '0';
                    line = `You'll finish with at least ${per(v.desired)} even with a 0 on the final.`;
                    sub = `A 0 would leave you at ${per(v.current * (1 - w))}.`;
                } else {
                    line = `Score ${per(r.needed)} or more on the final to finish with ${per(v.desired)}.`;
                    sub = `That's ${finalLetter(v.desired) === 'F' ? 'below a D' : `a${finalLetter(v.desired) === 'A' ? 'n' : ''} ${finalLetter(v.desired)}`} on a 90/80/70/60 scale.`;
                }
                summary = `Current grade ${per(v.current)}, final worth ${per(v.weight)}: to finish with ${per(v.desired)} I need ${r.status === 'safe' ? '0% (I have it already)' : per(r.needed)} on the final.`;
                done();
            } else if (base) line = 'Now type the grade you want (for example 90).';

            $$('[data-gpa-cut]').forEach((td) => {
                td.className = '';
                if (!base || Number.isNaN(v.current) || Number.isNaN(v.weight)) { td.replaceChildren(gap()); return; }
                const x = neededOnFinal(v.current, v.weight, Number(td.dataset.gpaCut));
                td.className = x.status === 'over' ? 'is-over' : x.status === 'safe' ? 'is-safe' : '';
                td.textContent = x.status === 'safe' ? 'You have it already' : x.status === 'over' ? `${per(x.needed)}: not possible` : per(x.needed);
            });
            const rev = $('[data-gpa-reverse]');
            const revForm = $('[data-gpa-reverse-form]');
            let revText;
            if (base && typeof v.score === 'number' && !Number.isNaN(v.score)) {
                const g = gradeWithFinal(v.current, v.weight, v.score);
                revText = `With ${per(v.score)} on the final, your grade will be ${per(g)} (${finalLetter(g)} on a 90/80/70/60 scale).`;
                summary = summary || `Current grade ${per(v.current)}, final worth ${per(v.weight)}.`;
                summary += ` With ${per(v.score)} on the final my grade will be ${per(g)}.`;
            } else revText = base ? 'Type a score to see your grade with it.' : 'Fill in your current grade and the final\'s weight first.';
            rev.textContent = revText;
            revForm.textContent = revText;

            const facts = $('[data-gpa-facts]');
            const fact = (label, x) => [document.createTextNode(`${label} `), typeof x === 'number' && !Number.isNaN(x) ? el('b', '', per(x)) : gap()];
            facts.replaceChildren(...fact('Grade now', v.current), document.createTextNode(' · '), ...fact('Final counts', v.weight), document.createTextNode(' · '), ...fact('Goal', v.desired));

            big($('[data-gpa-value="needed"]'), need, need === null ? '' : '%');
            const lineEl = $('[data-gpa-line]');
            lineEl.replaceChildren(document.createTextNode(line));
            blankSheet = !summary;   // nothing worked out yet: the printed plan shows the sums, not the screen's prompts
            if (sub) lineEl.append(el('small', '', sub));
            $('[data-gpa-mini-value]').textContent = need === null ? 'You need –' : `You need ${need}%`;
            $('[data-gpa-work]').replaceChildren(...lines.map(item));
            drawBar(v, r && base ? v : null);
            say(summary || line);
            fit();
        }

        const fill = () => { inputs.forEach((i) => { i.value = data[i.dataset.gpaIn] ?? ''; }); fillMeta(); showMeta(); };
        inputs.forEach((i) => i.addEventListener('input', () => { data[i.dataset.gpaIn] = i.value; save(); show(); }));
        wireMeta(save);
        $$('[data-gpa-reset]').forEach((b) => b.addEventListener('click', () => {
            if (!confirm('Clear every box?')) return;
            data = blank(); save(); fill(); show();
            tell('Cleared.');
            say('Cleared.');
        }));
        fill();
        show();
    }
}
