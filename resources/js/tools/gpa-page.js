// D380 জিপিএ ক্যালকুলেটর: the page (resources/views/tools/gpa-calculator.blade.php). The rules are in ./gpa.js.
// Entries are kept in this browser only (h.store), one set per mode. User text is only ever set as .value or .textContent.
import { sscGpa, cgpa, resolve, num, SSC, UGC } from './gpa.js';
import '../../css/tools/gpa.css';

const KEY = { ssc: 'hp.gpa.ssc', uni: 'hp.gpa.uni', mode: 'hp.gpa.mode' };
const sscBlank = () => ({ rows: Array.from({ length: 9 }, () => ({ name: '', marks: '', grade: '' })), fourth: { on: true, name: '', marks: '', grade: '' } });
const uniBlank = () => ({ rows: Array.from({ length: 5 }, () => ({ name: '', credit: '', marks: '', grade: '' })), prev: { cgpa: '', credits: '' } });

export function init(root, h) {
    const $ = (s) => root.querySelector(s);
    const digits = (x) => String(x).replace(/[0-9]/g, (d) => '০১২৩৪৫৬৭৮৯'[d]);
    const two = (x) => digits(x.toFixed(2));   // h.bn rounds to three places and drops ".00"; a GPA is always shown as ৪.৭২
    const msg = $('[data-gpa-msg]');
    let uid = 0;
    let finished = false;

    const load = (k, blank) => {
        const v = h.store.get(k, null);
        return v && Array.isArray(v.rows) ? { ...blank(), ...v } : blank();
    };
    const data = { ssc: load(KEY.ssc, sscBlank), uni: load(KEY.uni, uniBlank) };
    // D455: the SSC, HSC or CGPA page says which kind it opens on; the tool's own page keeps the last one used
    let mode = (root.dataset.gpaPreset || h.store.get(KEY.mode, 'ssc')) === 'uni' ? 'uni' : 'ssc';
    const save = () => h.store.set(KEY[mode], data[mode]);

    /** one row from its template; `row` is the live object in data, so typing writes straight into it */
    function makeRow(kind, row, label, { removable = true } = {}) {
        const li = $(`[data-gpa-tpl="${kind}"]`).content.firstElementChild.cloneNode(true);
        const scale = kind === 'uni' ? UGC : SSC;
        const n = ++uid;
        li.querySelectorAll('[data-gpa-f]').forEach((el) => {
            const f = el.dataset.gpaF;
            el.id = `gpa-${n}-${f}`;
            const l = li.querySelector(`[data-gpa-l="${f}"]`);
            l.htmlFor = el.id;
            if (f === 'name') {
                el.placeholder = label;
                // the visible label says which row this is, so a screen reader hears "বিষয় ৩", not nine "বিষয়ের নাম"
                if (kind === 'ssc') l.textContent = label;
            }
            el.value = row[f] ?? '';
        });
        const marks = li.querySelector('[data-gpa-f="marks"]');
        const grade = li.querySelector('[data-gpa-f="grade"]');
        li.addEventListener('input', (e) => {
            const f = e.target.dataset.gpaF;
            if (!f) return;
            row[f] = e.target.value;
            if (f === 'marks') {
                const r = resolve({ marks: row.marks }, scale);
                const bad = Boolean(r?.error);
                marks.setAttribute('aria-invalid', String(bad));
                // marks decide the grade; with the marks cleared, the picked grade goes too
                grade.value = r && !r.error ? r.grade : '';
                row.grade = grade.value;
            }
            if (f === 'grade') { row.marks = ''; marks.value = ''; marks.setAttribute('aria-invalid', 'false'); }
            if (f === 'credit') {
                const c = num(row.credit);
                e.target.setAttribute('aria-invalid', String(c !== null && !(c > 0 && c <= 30)));
            }
            save(); show();
        });
        const del = li.querySelector('[data-gpa-del]');
        if (!removable) {
            del.remove();
            // no × button: the name takes its room
            li.classList.add('gp-fixed');
        }
        else del.addEventListener('click', () => {
            const list = data[kind].rows;
            if (list.length <= 1) { msg.textContent = 'অন্তত একটি সারি থাকে। মুছতে চাইলে নম্বরটা মুছে দিন।'; return; }
            list.splice(list.indexOf(row), 1);
            save(); build(kind); show();
            msg.textContent = kind === 'ssc' ? 'বিষয়টি বাদ দেওয়া হয়েছে।' : 'কোর্সটি বাদ দেওয়া হয়েছে।';
        });
        // a select's change is the one event every browser fires for it
        grade.addEventListener('change', () => {
            row.grade = grade.value; row.marks = ''; marks.value = ''; marks.setAttribute('aria-invalid', 'false');
            save(); show();
        });
        return li;
    }

    function build(kind) {
        const ol = $(`[data-gpa-rows="${kind}"]`);
        ol.replaceChildren(...data[kind].rows.map((row, i) => makeRow(kind, row, (kind === 'ssc' ? 'বিষয় ' : 'কোর্স ') + digits(i + 1))));
        if (kind === 'ssc') {
            const f = data.ssc.fourth;
            const box = $('[data-gpa-fourth]');
            box.replaceChildren(makeRow('ssc', f, 'চতুর্থ বিষয়', { removable: false }));
            box.hidden = !f.on;
            $('[data-gpa-fourth-on]').checked = f.on;
        } else {
            root.querySelectorAll('[data-gpa-prev]').forEach((el) => { el.value = data.uni.prev[el.dataset.gpaPrev] ?? ''; });
        }
    }

    const item = (text) => { const x = document.createElement('li'); x.textContent = text; return x; };
    let summary = '';

    function show() {
        const out = $('[data-gpa-value]');
        const grade = $('[data-gpa-grade]');
        const work = $('[data-gpa-work]');
        const mini = $('[data-gpa-mini-value]');
        const lines = [];
        let value = '–';
        let line = 'নম্বর বা গ্রেড দিলে এখানে ফল দেখাবে।';
        let done = false;
        $('[data-gpa-label]').textContent = mode === 'ssc' ? 'আপনার জিপিএ' : 'আপনার সিজিপিএ';
        $('[data-gpa-mini-label]').textContent = mode === 'ssc' ? 'জিপিএ' : 'সিজিপিএ';
        $('[data-gpa-note]').textContent = mode === 'ssc'
            ? 'নিয়ম ঠিক করে শিক্ষা বোর্ড। সরকারি ফল আপনার বোর্ডের ফলাফলেই মিলিয়ে নিন।'
            : 'এটি ইউজিসির অভিন্ন গ্রেডে সাধারণ নিয়মের হিসাব। কিছু বেসরকারি বিশ্ববিদ্যালয়ের নিজস্ব গ্রেড আছে; নিজের বিশ্ববিদ্যালয়ের নিয়ম মিলিয়ে নিন।';

        if (mode === 'ssc') {
            const r = sscGpa(data.ssc.rows, data.ssc.fourth);
            if (r.status === 'error') line = 'কোনো নম্বর ০ থেকে ১০০-র মধ্যে নেই। লাল দাগ দেওয়া ঘরটা ঠিক করুন।';
            if (r.status === 'fail') {
                value = two(0);
                line = `অকৃতকার্য: ${r.failed.join(', ')}-এ F`;
                lines.push(`কোনো আবশ্যিক বিষয়ে F (৩৩-এর কম) পেলে পুরো ফল অকৃতকার্য, জিপিএ ${two(0)}।`);
                done = true;
                summary = `জিপিএ হিসাব: অকৃতকার্য (${r.failed.join(', ')}-এ F)।`;
            }
            if (r.status === 'pass') {
                value = two(r.gpa);
                line = `গ্রেড ${r.letter}`;
                lines.push(`${digits(r.count)}টি আবশ্যিক বিষয়ের মোট পয়েন্ট: ${two(r.total)}`);
                if (data.ssc.fourth.on) lines.push(r.fourthGrade ? `চতুর্থ বিষয় (${r.fourthGrade}) থেকে বাড়তি: ${two(r.bonus)}` : 'চতুর্থ বিষয়ের নম্বর বা গ্রেড দেওয়া হয়নি');
                lines.push(`(${two(r.total)} + ${two(r.bonus)}) ÷ ${digits(r.count)} = ${two(r.raw)}`);
                if (r.raw > 5) lines.push(`জিপিএ ${two(5)}-এর বেশি হয় না, তাই ${two(5)}।`);
                done = true;
                summary = `আমার জিপিএ ${two(r.gpa)} (গ্রেড ${r.letter}): ${digits(r.count)}টি বিষয়ে মোট পয়েন্ট ${two(r.total)}, চতুর্থ বিষয়ের বাড়তি ${two(r.bonus)}।`;
            }
        } else {
            const r = cgpa(data.uni.rows, data.uni.prev);
            root.querySelectorAll('[data-gpa-prev]').forEach((el) => el.setAttribute('aria-invalid', String(r.prevError)));
            if (r.status === 'error') {
                const e = r.errors[0];
                line = r.prevError && !e ? 'আগের সিজিপিএ (০–৪) আর আগের মোট ক্রেডিট, দুটোই দিন।'
                    : `কোর্স ${digits(e.i + 1)}: ` + (e.what === 'credit' ? 'ক্রেডিট দিন (০-এর বেশি, ৩০ পর্যন্ত)।' : e.what === 'grade' ? 'নম্বর বা গ্রেড দিন।' : 'নম্বর ০ থেকে ১০০-র মধ্যে দিন।');
            }
            if (r.status === 'ok') {
                value = two(r.cgpa);
                line = r.prev ? 'আগের সেমিস্টার মিলিয়ে' : `মোট ক্রেডিট ${digits(r.credits)}`;
                if (r.termCredits) lines.push(`এই সেমিস্টার: ক্রেডিট × পয়েন্টের যোগফল ${two(r.termPoints)} ÷ ক্রেডিট ${digits(r.termCredits)} = ${two(r.termGpa)}`);
                if (r.prev) {
                    lines.push(`আগের: ${two(r.prev.cgpa)} × ${digits(r.prev.credits)} ক্রেডিট = ${two(r.prev.cgpa * r.prev.credits)}`);
                    lines.push(`মোট: ${two(r.points)} ÷ ${digits(r.credits)} ক্রেডিট = ${two(r.cgpa)}`);
                }
                done = true;
                summary = `আমার সিজিপিএ ${two(r.cgpa)}, মোট ${digits(r.credits)} ক্রেডিট` + (r.termGpa !== null && r.prev ? ` (এই সেমিস্টারে ${two(r.termGpa)})` : '') + '।';
            }
        }
        out.textContent = value;
        mini.textContent = value;
        $('[data-gpa-mini-sub]').textContent = done ? line : 'নম্বর দিন';
        out.classList.toggle('gp-empty', value === '–');
        grade.textContent = line;
        work.replaceChildren(...lines.map(item));
        if (!done) summary = '';
        if (done && !finished) { finished = true; h.used('finish'); }
    }

    function setMode(m) {
        mode = m;
        h.store.set(KEY.mode, m);
        const r = root.querySelector(`input[name="gpa-mode"][value="${m}"]`);
        if (r) r.checked = true;
        root.querySelectorAll('[data-gpa-panel]').forEach((p) => { p.hidden = p.dataset.gpaPanel !== m; });
        msg.textContent = '';
        show();
    }

    root.querySelectorAll('input[name="gpa-mode"]').forEach((b) => b.addEventListener('change', () => { if (b.checked) setMode(b.value); }));
    root.querySelectorAll('[data-gpa-add]').forEach((b) => b.addEventListener('click', () => {
        const kind = b.dataset.gpaAdd;
        const list = data[kind].rows;
        if (list.length >= 20) { msg.textContent = 'বিশটির বেশি সারি রাখা যায় না।'; return; }
        list.push(kind === 'ssc' ? { name: '', marks: '', grade: '' } : { name: '', credit: '', marks: '', grade: '' });
        save(); build(kind); show();
        $(`[data-gpa-rows="${kind}"]`).lastElementChild?.querySelector(kind === 'ssc' ? '[data-gpa-f="marks"]' : '[data-gpa-f="credit"]')?.focus();
    }));
    $('[data-gpa-fourth-on]').addEventListener('change', (e) => {
        data.ssc.fourth.on = e.target.checked;
        $('[data-gpa-fourth]').hidden = !e.target.checked;
        save(); show();
    });
    root.querySelectorAll('[data-gpa-prev]').forEach((el) => el.addEventListener('input', () => {
        data.uni.prev[el.dataset.gpaPrev] = el.value;
        save(); show();
    }));
    $('[data-gpa-copy]').addEventListener('click', (e) => {
        if (!summary) { msg.textContent = 'আগে নম্বর বা গ্রেড দিন, তারপর কপি করুন।'; return; }
        h.copy(`${summary}\nহিসাব: হাতপাখা জিপিএ ক্যালকুলেটর ${location.origin}${location.pathname}`, $('[data-gpa-grade]'), msg, e.currentTarget.querySelector('span') ?? e.currentTarget);
    });
    root.querySelectorAll('[data-gpa-reset]').forEach((b) => b.addEventListener('click', () => {
        if (!confirm(mode === 'ssc' ? 'এসএসসি/এইচএসসির সব নম্বর মুছে যাবে। মুছবেন?' : 'সিজিপিএর সব কোর্স আর নম্বর মুছে যাবে। মুছবেন?')) return;
        data[mode] = mode === 'ssc' ? sscBlank() : uniBlank();
        save(); build(mode); show();
        msg.textContent = 'সব মুছে দেওয়া হয়েছে।';
    }));

    build('ssc'); build('uni');
    setMode(mode);
}
