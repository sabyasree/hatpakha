// D393: the three US school calculators (resources/views/printables/{high-school-gpa,college-gpa,final-grade}-calculator.blade.php).
// The root's data-gpa-kind says which: hs | college | final. The rules are in ./us-gpa.js.
// Entries are kept in this browser only (h.store), one set per calculator. User text is only ever set as .value or .textContent.
import { highSchool, college, targetGpa, neededOnFinal, gradeWithFinal, finalLetter, readGrade, num, fmt, pct, DEFAULT_BONUS, TYPES } from './us-gpa.js';

const KEY = { hs: 'hp.usgpa.hs', college: 'hp.usgpa.college', final: 'hp.usgpa.final' };

export function init(root, h) {
    const kind = ['hs', 'college', 'final'].includes(root.dataset.gpaKind) ? root.dataset.gpaKind : 'hs';
    const $ = (s) => root.querySelector(s);
    const msg = $('[data-gpa-msg]');
    let summary = '';
    let finished = false;
    const item = (text) => { const x = document.createElement('li'); x.textContent = text; return x; };
    const done = () => { if (!finished) { finished = true; h.used('finish'); } };

    // English messages: the shared h.copy speaks Bengali
    $('[data-gpa-copy]').addEventListener('click', async (e) => {
        const b = e.currentTarget;
        if (!summary) { msg.textContent = 'Fill in your grades first, then copy.'; return; }
        const text = `${summary}\nWorked out with the free calculator at ${location.origin}${location.pathname}`;
        try {
            await navigator.clipboard.writeText(text);
            h.used('copy');
            msg.textContent = 'Copied. Paste it wherever you like.';
            if (!b.dataset.label) {
                b.dataset.label = b.textContent;
                b.textContent = '✓ Copied';
                setTimeout(() => { b.textContent = b.dataset.label; delete b.dataset.label; }, 2000);
            }
        } catch (err) {
            const el = $('[data-gpa-line]');
            const r = document.createRange(); r.selectNodeContents(el);
            const s = getSelection(); s.removeAllRanges(); s.addRange(r);
            msg.textContent = 'Your browser blocked copying: the result is selected, so copy it with Ctrl+C or a long press.';
        }
    });

    if (kind === 'final') return finalGrade();
    return gpa();

    // ---------------------------------------------------------------- high school and college
    function gpa() {
        const hs = kind === 'hs';
        const blankRow = () => (hs ? { name: '', grade: '', type: 'regular', credits: '1' } : { name: '', grade: '', credits: '3' });
        const blank = () => ({
            rows: Array.from({ length: hs ? 6 : 5 }, blankRow),
            prev: { gpa: '', credits: '', kind: 'unweighted' },
            opts: hs ? { aPlus: '4', plusMinus: true, bonus: { honors: '0.5', ap: '1', dual: '1' } } : { aPlus: '4' },
            target: { gpa: '', more: '' },
        });
        const load = () => {
            const v = h.store.get(KEY[kind], null);
            if (!v || !Array.isArray(v.rows) || !v.rows.length) return blank();
            const b = blank();
            return { ...b, ...v, prev: { ...b.prev, ...v.prev }, opts: { ...b.opts, ...v.opts, bonus: { ...b.opts.bonus, ...(v.opts?.bonus || {}) } }, target: { ...b.target, ...v.target } };
        };
        let data = load();
        const save = () => h.store.set(KEY[kind], data);
        let uid = 0;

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
            li.querySelectorAll('[data-gpa-f]').forEach((el) => {
                const f = el.dataset.gpaF;
                el.id = `gpa-${id}-${f}`;
                const l = li.querySelector(`[data-gpa-l="${f}"]`);
                l.htmlFor = el.id;
                if (f === 'name') { el.placeholder = (hs ? 'Class ' : 'Course ') + n; l.textContent = (hs ? 'Class ' : 'Course ') + n; }
                if (f === 'credits') el.placeholder = hs ? '1' : '3';
                el.value = row[f] ?? '';
            });
            const hint = li.querySelector('[data-gpa-hint]');
            const grade = li.querySelector('[data-gpa-f="grade"]');
            const credit = li.querySelector('[data-gpa-f="credits"]');
            const mark = () => {
                if (hs) {
                    const g = readGrade(row.grade);
                    grade.setAttribute('aria-invalid', String(Boolean(g?.error)));
                    hint.textContent = !g ? '' : g.error ? 'Type a letter (A, B+, C-) or a percent (0–100).'
                        : g.from === 'percent' ? `${pct(g.percent)}% is ${data.opts.plusMinus === false && g.letter !== 'F' ? g.letter[0] : g.letter}` + (g.percent > 100 ? ' (over 100% counts as A+)' : '') : '';
                }
                const c = num(row.credits);
                credit.setAttribute('aria-invalid', String(c !== null && !(c > 0 && c <= 30)));
            };
            const onChange = (e) => {
                const f = e.target.dataset.gpaF;
                if (!f) return;
                row[f] = e.target.value;
                mark(); save(); show();
            };
            li.addEventListener('input', onChange);
            li.addEventListener('change', onChange);
            li.querySelector('[data-gpa-del]').addEventListener('click', () => {
                if (data.rows.length <= 1) { msg.textContent = 'At least one row stays. To empty it, clear its grade.'; return; }
                data.rows.splice(data.rows.indexOf(row), 1);
                save(); build(); show();
                msg.textContent = hs ? 'Class removed.' : 'Course removed.';
            });
            mark();
            return li;
        }

        function build() {
            $('[data-gpa-rows]').replaceChildren(...data.rows.map((row, i) => makeRow(row, i + 1)));
            root.querySelectorAll('[data-gpa-prev]').forEach((el) => { el.value = data.prev[el.dataset.gpaPrev] ?? ''; });
            root.querySelectorAll('[data-gpa-target]').forEach((el) => { el.value = data.target[el.dataset.gpaTarget] ?? ''; });
            root.querySelectorAll('[data-gpa-bonus]').forEach((el) => { el.value = data.opts.bonus[el.dataset.gpaBonus] ?? ''; });
            root.querySelectorAll('[data-gpa-opt]').forEach((el) => {
                if (el.type === 'checkbox') el.checked = data.opts[el.dataset.gpaOpt] !== false;
                else el.value = String(data.opts[el.dataset.gpaOpt]);
            });
        }

        function show() {
            const o = options();
            const lines = [];
            let line = hs ? 'Type a grade to see your GPA.' : 'Pick a grade to see your GPA.';
            let a = '–';
            let b = '–';
            summary = '';
            const badBonus = hs && Object.values(o.bonus).some(Number.isNaN);
            root.querySelectorAll('[data-gpa-bonus]').forEach((el) => {
                const x = num(el.value);
                el.setAttribute('aria-invalid', String(x !== null && (Number.isNaN(x) || x > 2)));
            });
            const r = hs ? highSchool(data.rows, badBonus ? { ...o, bonus: DEFAULT_BONUS } : o, data.prev) : college(data.rows, o, data.prev);
            root.querySelectorAll('[data-gpa-prev]').forEach((el) => { if (el.tagName === 'INPUT') el.setAttribute('aria-invalid', String(r.prevError)); });
            const name = (i) => data.rows[i].name.trim() || (hs ? 'Class ' : 'Course ') + (i + 1);

            if (r.status === 'error') {
                const e = r.errors[0];
                line = `${name(e.i)}: ` + (e.what === 'credits' ? 'credits must be more than 0 (up to 30).' : 'type a letter grade (A, B+, C-) or a percent.');
            } else if (badBonus) {
                line = 'A bonus must be a number from 0 to 2 (for example 0.5 or 1).';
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
                    lines.push(`New cumulative (${c.kind}): (${fmt(c.prev.gpa)} × ${pct(c.prev.credits)} + ${fmt((c.kind === 'weighted' ? r.weighted : r.unweighted) * r.credits)}) ÷ ${pct(c.credits)} = ${fmt(c.gpa)}`);
                    line = `New cumulative ${c.kind} GPA: ${fmt(c.gpa)}`;
                    summary += ` New cumulative ${c.kind} GPA: ${fmt(c.gpa)} over ${pct(c.credits)} credits.`;
                }
                done();
            } else if (r.status === 'ok') {
                a = r.gpa === null ? '–' : fmt(r.gpa);
                b = r.cumulative ? fmt(r.cumulative.gpa) : a;
                if (r.gpa !== null) {
                    lines.push(`Quality points: ${fmt(r.points)} ÷ ${pct(r.credits)} credits = ${a}`);
                    line = `Semester GPA ${a} over ${pct(r.credits)} credits`;
                    summary = `My semester GPA: ${a} (${pct(r.credits)} credits).`;
                } else line = 'No graded courses this semester yet.';
                if (r.skipped) lines.push(`${pct(r.skipped)} credits of P, NP or W are not in the GPA.`);
                if (r.cumulative) {
                    const c = r.cumulative;
                    lines.push(`Cumulative: (${fmt(c.prev.gpa)} × ${pct(c.prev.credits)} + ${fmt(r.points)}) ÷ ${pct(c.credits)} credits = ${b}`);
                    line = `New cumulative GPA ${b} over ${pct(c.credits)} credits`;
                    summary += ` My new cumulative GPA: ${b} (${pct(c.credits)} credits).`;
                }
                summary = summary.trim();
                done();
            } else if (r.prevError) {
                line = 'Give both your earlier GPA and its credits.';
            }
            if (r.prevError && r.status === 'ok') lines.push('Earlier GPA: give both the GPA and its credits (GPA no higher than the scale allows).');

            $(`[data-gpa-value="${hs ? 'unweighted' : 'term'}"]`).textContent = a;
            $(`[data-gpa-value="${hs ? 'weighted' : 'cumulative'}"]`).textContent = b;
            $('[data-gpa-mini-value]').textContent = hs ? (a === '–' ? '–' : `${a} / ${b}`) : (r.cumulative ? b : a);
            $('[data-gpa-line]').textContent = line;
            $('[data-gpa-work]').replaceChildren(...lines.map(item));
            if (hs) {
                const top = Math.max(o.aPlus, 4) + Math.max(0, ...Object.values(o.bonus).filter((x) => !Number.isNaN(x)));
                $('[data-gpa-max]').textContent = `out of ${fmt(top, 1)}`;
            } else target(r);
        }

        /** college only: the average needed to reach a target cumulative GPA */
        function target(r) {
            const out = $('[data-gpa-target-out]');
            const t = num(data.target.gpa);
            const more = num(data.target.more);
            const top = Number(data.opts.aPlus) || 4;
            const now = r.status === 'ok' ? (r.cumulative ?? (r.gpa !== null ? { gpa: r.gpa, credits: r.credits } : null)) : null;
            root.querySelector('[data-gpa-target="gpa"]').setAttribute('aria-invalid', String(t !== null && (Number.isNaN(t) || t > top)));
            root.querySelector('[data-gpa-target="more"]').setAttribute('aria-invalid', String(more !== null && (Number.isNaN(more) || more <= 0)));
            if (!now) { out.textContent = 'Fill in this semester or your earlier GPA, then a target.'; return; }
            if (t === null || more === null) { out.textContent = `Your GPA now: ${fmt(now.gpa)} over ${pct(now.credits)} credits. Type a target and the credits still to take.`; return; }
            const x = targetGpa(now.gpa, now.credits, t, more, top);
            if (!x) { out.textContent = `Type a target from 0 to ${fmt(top)} and credits more than 0.`; return; }
            if (x.status === 'impossible') out.textContent = `Not possible in ${pct(more)} credits: you would need a ${fmt(x.needed)} average, above the top grade. Straight A's would bring you to ${fmt(x.best)}.`;
            else if (x.status === 'already') out.textContent = `You stay at ${fmt(t)} or above whatever your grades: even all F's over ${pct(more)} credits would leave ${fmt((now.gpa * now.credits) / (now.credits + more))}.`;
            else out.textContent = `You need an average of ${fmt(x.needed)} over the next ${pct(more)} credits to reach ${fmt(t)}.`;
        }

        $('[data-gpa-add]').addEventListener('click', () => {
            if (data.rows.length >= 20) { msg.textContent = 'Up to 20 rows. For more, work it out in two parts using the earlier GPA box.'; return; }
            data.rows.push(blankRow());
            save(); build(); show();
            $('[data-gpa-rows]').lastElementChild?.querySelector('[data-gpa-f="name"]')?.focus();
        });
        root.querySelectorAll('[data-gpa-prev]').forEach((el) => el.addEventListener(el.tagName === 'SELECT' ? 'change' : 'input', () => {
            data.prev[el.dataset.gpaPrev] = el.value; save(); show();
        }));
        root.querySelectorAll('[data-gpa-target]').forEach((el) => el.addEventListener('input', () => {
            data.target[el.dataset.gpaTarget] = el.value; save(); show();
        }));
        root.querySelectorAll('[data-gpa-bonus]').forEach((el) => el.addEventListener('input', () => {
            data.opts.bonus[el.dataset.gpaBonus] = el.value; save(); show();
        }));
        root.querySelectorAll('[data-gpa-opt]').forEach((el) => el.addEventListener('change', () => {
            data.opts[el.dataset.gpaOpt] = el.type === 'checkbox' ? el.checked : el.value; save(); build(); show();
        }));
        $('[data-gpa-reset]').addEventListener('click', () => {
            if (!confirm(hs ? 'Clear every class, grade and setting?' : 'Clear every course, grade and setting?')) return;
            data = blank();
            save(); build(); show();
            msg.textContent = 'Cleared.';
        });

        build();
        show();
    }

    // ---------------------------------------------------------------- final exam
    function finalGrade() {
        const blank = () => ({ current: '', weight: '', desired: '', score: '' });
        let data = { ...blank(), ...(h.store.get(KEY.final, null) || {}) };
        const inputs = root.querySelectorAll('[data-gpa-in]');
        const save = () => h.store.set(KEY.final, data);
        const say = (x) => `${pct(x)}%`;

        function show() {
            const v = {};
            inputs.forEach((el) => {
                const f = el.dataset.gpaIn;
                const x = num(data[f]);
                const bad = x !== null && (Number.isNaN(x) || (f === 'weight' ? !(x > 0 && x <= 100) : x > 200));
                el.setAttribute('aria-invalid', String(bad));
                v[f] = bad ? NaN : x;
            });
            const lines = [];
            let big = '–';
            let line = 'Fill in the three boxes to see the score you need.';
            summary = '';
            const base = [v.current, v.weight].every((x) => typeof x === 'number' && !Number.isNaN(x));
            if ([v.current, v.weight, v.desired].some(Number.isNaN)) line = 'Check the box marked in red: numbers only (the final\'s weight from 1 to 100).';
            else if (base && typeof v.desired === 'number') {
                const r = neededOnFinal(v.current, v.weight, v.desired);
                const w = v.weight / 100;
                big = say(r.needed);
                lines.push(`Before the final, your ${say(v.current)} counts ${pct(100 - v.weight)}%: ${say(v.current)} × ${pct(1 - w)} = ${pct(v.current * (1 - w))} points.`);
                lines.push(`(${pct(v.desired)} − ${pct(v.current * (1 - w))}) ÷ ${pct(w)} = ${say(r.needed)}`);
                if (r.status === 'over') {
                    line = `You'd need ${say(r.needed)}, more than 100%. Only extra credit could get you to ${say(v.desired)}.`;
                    lines.push(`With 100% on the final you would finish with ${say(gradeWithFinal(v.current, v.weight, 100))}.`);
                } else if (r.status === 'safe') {
                    big = '0%';
                    line = `You'll finish with at least ${say(v.desired)} even with a 0 on the final (${say(v.current * (1 - w))}).`;
                } else line = `Score ${say(r.needed)} or more on the final to finish with ${say(v.desired)}.`;
                summary = `Current grade ${say(v.current)}, final worth ${say(v.weight)}: to finish with ${say(v.desired)} I need ${r.status === 'safe' ? '0% (I have it already)' : say(r.needed)} on the final.`;
                done();
            } else if (base) line = 'Now type the grade you want (for example 90).';

            root.querySelectorAll('[data-gpa-cut]').forEach((td) => {
                if (!base || Number.isNaN(v.current) || Number.isNaN(v.weight)) { td.textContent = '–'; return; }
                const r = neededOnFinal(v.current, v.weight, Number(td.dataset.gpaCut));
                td.textContent = r.status === 'safe' ? 'You have it already (any score)' : r.status === 'over' ? `${say(r.needed)}: not possible without extra credit` : say(r.needed);
            });
            const rev = $('[data-gpa-reverse]');
            if (base && typeof v.score === 'number' && !Number.isNaN(v.score)) {
                const g = gradeWithFinal(v.current, v.weight, v.score);
                rev.textContent = `With ${say(v.score)} on the final, your grade will be ${say(g)} (${finalLetter(g)} on a 90/80/70/60 scale).`;
                summary = summary || `Current grade ${say(v.current)}, final worth ${say(v.weight)}.`;
                summary += ` With ${say(v.score)} on the final my grade will be ${say(g)}.`;
            } else rev.textContent = base ? 'Type a score to see your grade with it.' : 'Fill in your current grade and the final\'s weight first.';

            $('[data-gpa-value="needed"]').textContent = big;
            $('[data-gpa-mini-value]').textContent = big;
            $('[data-gpa-line]').textContent = line;
            $('[data-gpa-work]').replaceChildren(...lines.map(item));
        }

        const fill = () => inputs.forEach((el) => { el.value = data[el.dataset.gpaIn] ?? ''; });
        inputs.forEach((el) => el.addEventListener('input', () => { data[el.dataset.gpaIn] = el.value; save(); show(); }));
        $('[data-gpa-reset]').addEventListener('click', () => {
            if (!confirm('Clear all four boxes?')) return;
            data = blank(); save(); fill(); show();
            msg.textContent = 'Cleared.';
        });
        fill();
        show();
    }
}
