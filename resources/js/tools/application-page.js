// D432 দরখাস্ত ও চিঠি: the page. The fields and the letter's layout come from the page's JSON (App\Support\Dorkhasto);
// application.js fills them. Nothing is sent: the letter is made here, and only the reader's own details (name, class,
// school…) and the chosen style are remembered in this browser (h.store).
import { values, sampleInput, startInput, fill, toText, blanks, dateProblem } from './application.js';

// the same look as resources/views/tools/partials/letter.blade.php (the server's sample)
const CLASSES = {
    title: 'text-center font-display text-3xl font-extrabold tracking-wide', center: 'text-center', left: '', right: 'ml-auto w-fit max-w-full',
    subject: 'font-bold', greet: '', p: '', list: '',
};

export function init(root, h) {
    const $ = (s) => root.querySelector(s);
    const data = JSON.parse($('[data-dk-data]').textContent);
    const paper = $('[data-dk-paper]');
    const msg = $('[data-dk-msg]');
    const today = new Date();
    const slug = data.slug;

    // style: remembered, else guessed from the reader's time zone (Dhaka → Bangladesh, Kolkata → West Bengal)
    let style = h.store.get('hp.dorkhasto.style', null);
    if (style !== 'bd' && style !== 'wb') {
        let tz = '';
        try { tz = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) { /* old browser */ }
        style = tz === 'Asia/Kolkata' || tz === 'Asia/Calcutta' ? 'wb' : 'bd';
    }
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
    };

    const filled = (preview) => {
        const f = fieldsOf();
        const v = values(f, data.words[style], input, today);
        const s = values(f, data.words[style], sampleInput(f, today), today);
        if (dateProblem(f, input)) { s.days = ''; s.range = ''; }   // wrong dates show as blanks, never as the sample's dates
        return fill(data.layout[style], v, s, preview);
    };

    // ---- the letter, drawn with DOM nodes (textContent only: what the reader types is never HTML) ----
    const line = (segs, cls) => {
        const p = document.createElement('p');
        p.className = ['whitespace-pre-line', cls].filter(Boolean).join(' ');
        for (const s of segs) {
            if (s.s) {
                const m = document.createElement('mark');
                m.className = 'rounded bg-peach-light px-0.5 text-navy print:bg-transparent';
                m.textContent = s.t;
                p.append(m);
            } else p.append(s.t);
        }
        return p;
    };
    const draw = (into, blocks) => {
        const wrap = document.createElement('div');
        wrap.className = 'space-y-4';
        for (const b of blocks) {
            const d = document.createElement('div');
            if (b.t === 'split' || b.t === 'box') {
                d.className = b.t === 'box' ? 'mt-8 grid grid-cols-2 gap-4 rounded-lg border-2 border-dashed border-rule p-3' : 'flex flex-wrap-reverse items-end justify-between gap-x-8 gap-y-4';
                for (const side of ['left', 'right']) {
                    const c = document.createElement('div');
                    if (b.t === 'split' && side === 'right') c.className = 'ml-auto';
                    b[side].forEach((l, i) => c.append(line(l, b.t === 'box' && i === 0 ? 'font-bold' : '')));
                    d.append(c);
                }
            } else {
                d.className = [CLASSES[b.t], b.strong ? 'font-bold' : ''].filter(Boolean).join(' ');
                b.lines.forEach((l, i) => d.append(line(l, b.t === 'p' ? 'indent-8 sm:text-justify print:text-justify' + (i ? ' mt-3' : '') : '')));
            }
            wrap.append(d);
        }
        into.replaceChildren(wrap);
    };
    const warn = $('[data-dk-warn]');
    const render = () => {
        // the end date cannot be before the start: the picker says so (min) and a warning is read out
        const from = root.querySelector('[data-dk-field="from"]');
        const to = root.querySelector('[data-dk-field="to"]');
        if (from && to) to.min = from.value || '';
        if (warn) {
            const problem = dateProblem(fieldsOf(), input);
            warn.textContent = problem;
            warn.hidden = !problem;
            to?.setAttribute('aria-invalid', problem ? 'true' : 'false');
        }
        draw(paper, filled(true));
    };

    // ---- the form ----
    const press = (key, v) => root.querySelectorAll(`[data-dk-choice="${key}"]`).forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.value === v)));
    const showForm = () => {
        for (const [k, f] of Object.entries(fieldsOf())) {
            const label = root.querySelector(`[data-dk-label="${k}"]`);
            if (label && label.firstChild?.nodeType === 3) label.firstChild.textContent = f.label;
            const hint = root.querySelector(`[data-dk-hint="${k}"]`);
            if (hint) hint.textContent = f.hint ?? '';
            const el = root.querySelector(`[data-dk-field="${k}"]`);
            if (el) {
                el.value = input[k] ?? '';
                if (f.type !== 'date') el.placeholder = f.sample ? `যেমন: ${f.sample}` : '';
            }
            if (f.type === 'gender' || f.type === 'choice') press(k, input[k] || f.sample);
        }
        root.querySelectorAll('[data-dk-style]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.dkStyle === style)));
    };

    let timer;
    root.querySelectorAll('[data-dk-field]').forEach((el) => el.addEventListener('input', () => {
        input[el.dataset.dkField] = el.value;
        render();
        clearTimeout(timer);
        timer = setTimeout(save, 400);
    }));
    root.querySelectorAll('[data-dk-choice]').forEach((b) => b.addEventListener('click', () => {
        input[b.dataset.dkChoice] = b.dataset.value;
        press(b.dataset.dkChoice, b.dataset.value);
        render(); save();
    }));
    root.querySelectorAll('[data-dk-style]').forEach((b) => b.addEventListener('click', () => {
        const before = fieldsOf();
        style = b.dataset.dkStyle;
        // a prefilled wording the reader did not change follows the style (প্রধান শিক্ষক stays, শাখা প্রবন্ধক ↔ ব্যবস্থাপক)
        for (const [k, f] of Object.entries(fieldsOf())) {
            if (f.type !== 'date' && input[k] === before[k]?.sample) input[k] = f.sample;
        }
        showForm(); render(); save();
    }));
    $('[data-dk-purpose]').addEventListener('change', (e) => { save(); location.href = e.target.value; });
    $('[data-dk-reset]').addEventListener('click', () => {
        input = startInput(fieldsOf(), today);
        for (const [k, f] of Object.entries(fieldsOf())) if (f.type !== 'date' && !f.prefill && f.type !== 'gender' && f.type !== 'choice') input[k] = '';
        save(); showForm(); render();
        msg.textContent = 'সব ঘর খালি হলো; চিঠিতে আবার নমুনা দেখাচ্ছে।';
    });

    // ---- print, copy, WhatsApp: the letter as it is, blanks as dotted lines (never the marked samples) ----
    const blankNote = (blocks) => {
        const n = blanks(blocks);
        return n ? ` ${h.bn(n)}টি ঘর ফাঁকা, সেখানে দাগ (……) থাকল: হাতে লিখে নিতে পারবেন।` : '';
    };
    const sheet = document.createElement('div');
    sheet.className = 'mx-auto max-w-[170mm] bg-white font-serif text-[13pt] leading-[1.9] text-navy';
    sheet.setAttribute('lang', 'bn');
    h.printOnly(() => { draw(sheet, filled(false)); return sheet; }, () => 'a4');
    const page = document.createElement('style');   // A4 with a letter's margins (after printOnly's own style)
    document.head.append(page);
    addEventListener('beforeprint', () => { page.textContent = '@page { size: A4; margin: 22mm 20mm; }'; });
    $('[data-dk-print]').addEventListener('click', async () => {
        msg.textContent = 'ছাপার জানলা খুলছে: প্রিন্টার বা “Save as PDF” বেছে নিন।' + blankNote(filled(false));
        try { await document.fonts.ready; } catch (e) { /* print anyway */ }
        print();
    });
    $('[data-dk-copy]').addEventListener('click', (e) => {
        const blocks = filled(false);
        h.copy(toText(blocks), paper, msg, e.currentTarget).then(() => { if (blankNote(blocks)) msg.textContent += blankNote(blocks); });
    });
    $('[data-dk-whatsapp]').addEventListener('click', () => {
        h.used('share');
        const text = toText(filled(false));
        window.open('https://wa.me/?text=' + encodeURIComponent(text), '_blank', 'noopener');
    });

    showForm();
    render();
}
