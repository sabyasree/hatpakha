// D432/D433 দরখাস্ত ও চিঠি: the page. The fields and the letter's layout come from the page's JSON (App\Support\Dorkhasto);
// application.js fills them. The letter is one drawing (resources/css/tools/application.css, sized in --u, "a millimetre of
// A4"): an A4 sheet on the mat, and the same sheet on paper, 13pt Noto Serif Bengali, with a write-in line where a field
// is empty (D433: no dotted runs, no marked sample names). Nothing is sent: only the reader's own details (name, class,
// school…), the style and the paper choice are remembered in this browser (h.store). Text goes in through textContent only.
import { values, startInput, fill, toText, blanks, dateProblem } from './application.js';

/** How long a write-in line is, in mm of A4 (direction.md §7.4: name 45, class 20, roll 15, school 70). */
const WIDTH = {
    name: 45, honoree: 45, deceased: 45, friend: 45, chair: 45, wrong: 45, post: 45, class: 20, roll: 15, section: 12, ward: 12, years: 12, age: 12,
    school: 70, org: 60, bank: 55, address: 75, qual: 55, place: 35, myplace: 35, orgplace: 40, branch: 30, area: 40, phone: 40, exam: 25, year: 18,
};
const STYLE_NAME = { bd: 'বাংলাদেশ', wb: 'পশ্চিমবঙ্গ' };
const PX_PER_MM = 96 / 25.4;

const el = (tag, cls = '', text = null) => {
    const e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text !== null) e.textContent = text;
    return e;
};

/** The letter as an A4 sheet. opts: long (a letter longer than a page: no push-down), ruled, changed (a key just typed). */
export function sheet(blocks, { long = false, ruled = false, changed = null, credit = false } = {}) {
    const s = el('div', 'dk-sheet' + (long ? ' is-long' : '') + (ruled ? ' is-ruled' : ''));
    s.lang = 'bn';
    const seg = (x) => {
        if (x.b) {
            const b = el('span', 'dk-blank');
            b.style.setProperty('--w', String(WIDTH[x.k] ?? 40));
            b.append(el('span', 'tl-sr', '(ফাঁকা)'));
            return b;
        }
        if (x.k && x.k === changed) return el('span', 'dk-new', x.t);
        return document.createTextNode(x.t);
    };
    const line = (segs, subject = false) => {
        const p = el('p');
        if (subject && segs[0] && !segs[0].k && segs[0].t.startsWith('বিষয়:')) {
            // "বিষয়:" stays plain; the subject itself is underlined
            const rest = segs[0].t.slice('বিষয়:'.length).replace(/^\s+/u, '');
            p.append('বিষয়: ');
            const u = el('span', 'dk-u');
            if (rest) u.append(rest);
            segs.slice(1).forEach((x) => u.append(seg(x)));
            p.append(u);
        } else segs.forEach((x) => p.append(seg(x)));
        return p;
    };
    const lastP = blocks.map((b) => b.t).lastIndexOf('p');
    const close = blocks.findIndex((b, i) => i > lastP && (b.t === 'split' || b.t === 'right'));
    blocks.forEach((b, i) => {
        const d = el('div', `dk-b dk-${b.t}` + (b.strong ? ' dk-strong' : '') + (i === close ? ' dk-close' : ''));
        if (b.t === 'split' || b.t === 'box') {
            for (const side of ['left', 'right']) {
                const c = el('div');
                b[side].forEach((l) => c.append(line(l)));
                d.append(c);
            }
        } else b.lines.forEach((l) => d.append(line(l, b.t === 'subject')));
        s.append(d);
    });
    s.append(el('div', 'dk-tail'));
    if (credit) s.append(el('div', 'dk-credit', 'hatpakha.com'));
    return s;
}

export function init(root, h) {
    const $ = (q) => root.querySelector(q);
    const $$ = (q) => [...root.querySelectorAll(q)];
    const data = JSON.parse($('[data-dk-data]').textContent);
    const paper = $('[data-dk-paper]');
    const msgs = $$('[data-dk-msg]');
    const msg = { set textContent(t) { msgs.forEach((m) => { m.textContent = t; }); }, get textContent() { return msgs[0]?.textContent ?? ''; } };
    const today = new Date();
    const slug = data.slug;

    // style: remembered, else guessed from the reader's time zone (Dhaka → Bangladesh, Kolkata → West Bengal)
    let style = h.store.get('hp.dorkhasto.style', null);
    if (style !== 'bd' && style !== 'wb') {
        let tz = '';
        try { tz = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) { /* old browser */ }
        style = tz === 'Asia/Kolkata' || tz === 'Asia/Calcutta' ? 'wb' : 'bd';
    }
    let ruled = h.store.get('hp.dorkhasto.ruled', false) === true;
    const fieldsOf = () => data.fields[style];

    // what the reader entered: this purpose's own fields, plus the details shared by every purpose (common)
    const savedCommon = h.store.get('hp.dorkhasto.common', {});
    const savedOwn = h.store.get('hp.dorkhasto.' + slug, {});
    let input = startInput(fieldsOf(), today);
    for (const [k, f] of Object.entries(fieldsOf())) {
        if (f.type === 'date') continue;   // dates start from today, never from an old visit
        const v = f.common ? savedCommon[k] : savedOwn[k];
        if (typeof v === 'string') input[k] = v;
    }
    const save = () => {
        const common = { ...h.store.get('hp.dorkhasto.common', {}) };
        const own = {};
        for (const [k, f] of Object.entries(fieldsOf())) {
            if (f.type === 'date') continue;
            if (f.common) common[k] = input[k]; else own[k] = input[k];
        }
        h.store.set('hp.dorkhasto.common', common);
        h.store.set('hp.dorkhasto.' + slug, own);
        h.store.set('hp.dorkhasto.style', style);
        h.store.set('hp.dorkhasto.ruled', ruled);
    };

    /** the letter as it will print: an empty field is a blank (a write-in line), never a sample */
    const filled = () => fill(data.layout[style], values(fieldsOf(), data.words[style], input, today), {}, false);

    // how long the letter is on A4 (measured at the printed size, in the site's fonts)
    const measurer = el('div', 'dk-w');
    measurer.style.cssText = 'position:absolute;left:-10000px;top:0;width:210mm;visibility:hidden;pointer-events:none;contain:layout';
    measurer.setAttribute('aria-hidden', 'true');
    document.body.append(measurer);
    const measure = (blocks) => {
        const s = sheet(blocks, { long: true, credit: false });
        s.style.minHeight = '0';   // its natural height
        measurer.replaceChildren(s);
        const mm = measurer.firstChild.getBoundingClientRect().height / PX_PER_MM;
        // one page if the letter plus its push-down (closing 60mm from the foot) fits; else it runs on
        const long = mm + 44 > 297;
        return { long, pages: long ? Math.max(1, Math.ceil((mm - 45) / 252)) : 1 };
    };

    // ---- the screen ----
    const warn = $('[data-dk-warn]');
    const clip = $('[data-dk-clip]');
    const nouns = { bd: $('[data-dk-print]').dataset.dkNounBd, wb: $('[data-dk-print]').dataset.dkNounWb };
    let changed = null;
    let size = { long: false, pages: 1 };
    const render = () => {
        // the end date cannot be before the start: the picker says so (min) and a warning is read out
        const from = $('[data-dk-field="from"]');
        const to = $('[data-dk-field="to"]');
        if (from && to) to.min = from.value || '';
        if (warn) {
            const problem = dateProblem(fieldsOf(), input);
            warn.textContent = problem;
            warn.hidden = !problem;
            to?.setAttribute('aria-invalid', problem ? 'true' : 'false');
        }
        const blocks = filled();
        size = measure(blocks);
        paper.replaceChildren(sheet(blocks, { long: size.long, ruled, changed }));
        changed = null;
        // the window on the mat follows what was just typed (the signature is near the foot of the sheet)
        const typed = paper.querySelector('.dk-new');
        if (typed && clip.scrollHeight > clip.clientHeight + 4 && !clip.hasAttribute('data-open')) {
            const r = typed.getBoundingClientRect();
            const c = clip.getBoundingClientRect();
            if (r.top < c.top + 24 || r.bottom > c.bottom - 48) clip.scrollTop += r.top - c.top - c.height / 2;
        }
        const n = blanks(blocks);
        const pages = size.pages > 1 ? `${h.bn(size.pages)} পাতা` : 'এক পাতা';
        $('[data-dk-count-sub]').textContent = `${STYLE_NAME[style]}ের নিয়মে, A4 কাগজে ${pages}।`
            + (n ? ` ${h.bn(n)}টি ঘর ফাঁকা: ছাপা কাগজে সেখানে লেখার লাইন থাকবে।` : ' সব ঘর পূরণ হয়েছে।');
        $('[data-dk-mini]').textContent = `A4, ${pages}`;
        $('[data-dk-mini-sub]').textContent = n ? `${h.bn(n)}টি ঘর ফাঁকা` : 'সব ঘর পূরণ';
        $('[data-dk-print-label]').textContent = `${nouns[style]} ছাপুন`;
    };

    // ---- the form ----
    const showForm = () => {
        for (const [k, f] of Object.entries(fieldsOf())) {
            const label = $(`[data-dk-label="${k}"]`) ?? root.querySelector(`#dk-c-${k}-l`);
            if (label && label.firstChild?.nodeType === 3) label.firstChild.textContent = f.label;
            const hint = $(`[data-dk-hint="${k}"]`);
            if (hint) hint.textContent = f.hint ?? '';
            const field = $(`[data-dk-field="${k}"]`);
            if (field) field.value = input[k] ?? '';
            if (f.type === 'gender' || f.type === 'choice') {
                $$(`input[name="dk-c-${k}"]`).forEach((r) => { r.checked = r.value === (input[k] || f.sample); });
            }
        }
        $$('input[name="dk-style"]').forEach((r) => { r.checked = r.value === style; });
        const sw = $('[data-dk-ruled]');
        if (sw) sw.checked = ruled;
    };

    let timer;
    $$('[data-dk-field]').forEach((f) => f.addEventListener('input', () => {
        input[f.dataset.dkField] = f.value;
        changed = f.dataset.dkField;
        clearTimeout(timer);
        timer = setTimeout(() => { render(); save(); }, 120);
    }));
    $$('input[data-dk-choice]').forEach((r) => r.addEventListener('change', () => {
        if (!r.checked) return;
        input[r.dataset.dkChoice] = r.value;
        changed = r.dataset.dkChoice === 'gender' ? 'student' : r.dataset.dkChoice;
        render(); save();
    }));
    $$('input[name="dk-style"]').forEach((r) => r.addEventListener('change', () => {
        if (!r.checked) return;
        const before = fieldsOf();
        style = r.value === 'wb' ? 'wb' : 'bd';
        // a prefilled wording the reader did not change follows the style (প্রধান শিক্ষক stays, শাখা প্রবন্ধক ↔ ব্যবস্থাপক)
        for (const [k, f] of Object.entries(fieldsOf())) {
            if (f.type !== 'date' && input[k] === before[k]?.sample) input[k] = f.sample;
        }
        showForm(); render(); save();
    }));
    $('[data-dk-ruled]')?.addEventListener('change', (e) => { ruled = e.target.checked; render(); save(); });
    $('[data-dk-purpose]').addEventListener('change', (e) => { save(); location.href = e.target.value; });
    $$('[data-dk-reset]').forEach((b) => b.addEventListener('click', () => {
        input = startInput(fieldsOf(), today);
        save(); showForm(); render();
        msg.textContent = 'সব ঘর খালি হলো: নাম আর অন্য তথ্যের জায়গায় আবার লেখার লাইন।';
    }));
    // a phone shows the top of the letter; this opens the whole sheet
    $('[data-dk-open]')?.addEventListener('click', (e) => {
        const open = !clip.hasAttribute('data-open');
        clip.toggleAttribute('data-open', open);
        clip.scrollTop = 0;
        e.currentTarget.setAttribute('aria-expanded', String(open));
        e.currentTarget.textContent = open ? 'ছোট করে দেখুন ↑' : 'পুরো চিঠিটা দেখুন ↓';
    });

    // ---- print, copy, WhatsApp: the letter as it is (blanks: a line on paper, …… in text) ----
    const printDoc = () => {
        const wrap = el('div', 'dk-print dk-w');
        wrap.append(sheet(filled(), { long: size.long, ruled, credit: true }));   // D522: the printed letter carries hatpakha.com at its foot
        return wrap;
    };
    h.printOnly(printDoc, () => 'a4');
    const page = document.createElement('style');   // A4, no page margin: the sheet carries the letter's own margins
    document.head.append(page);
    addEventListener('beforeprint', () => { page.textContent = '@page { size: A4; margin: 0; }'; });
    $('[data-dk-print]').addEventListener('click', async () => {
        await h.fontsReady();   // the letter prints in the site's own fonts
        render();
        const n = blanks(filled());
        msg.textContent = 'ছাপার জানলা খুলছে: প্রিন্টার বা “Save as PDF” বেছে নিন।' + (n ? ` ${h.bn(n)}টি ঘর ফাঁকা, সেখানে লেখার লাইন থাকবে।` : '');
        print();
    });
    const copyNote = (blocks) => {
        const n = blanks(blocks);
        return n ? ` ${h.bn(n)}টি ঘর ফাঁকা, সেখানে দাগ (……) থাকল: পরে লিখে নিন।` : '';
    };
    $$('[data-dk-copy]').forEach((b) => b.addEventListener('click', (e) => {
        const blocks = filled();
        h.copy(toText(blocks), paper, msg, e.currentTarget).then(() => { if (copyNote(blocks)) msg.textContent += copyNote(blocks); });
    }));
    $$('[data-dk-whatsapp]').forEach((b) => b.addEventListener('click', () => {
        h.used('share');
        window.open('https://wa.me/?text=' + encodeURIComponent(toText(filled())), '_blank', 'noopener');
    }));

    showForm();
    render();
    h.fontsReady().then(render);
}
