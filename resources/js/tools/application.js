// D432 দরখাস্ত ও চিঠি: filling a letter. The layout and the fields come from App\Support\Dorkhasto (sent as JSON); this
// file only fills them, exactly as Dorkhasto::fill() does on the server (tests/Feature/ApplicationLetterTest checks that
// the two give the same sample letter). Pure functions, no DOM: tests/js/application.check.mjs.

const DIGITS = '০১২৩৪৫৬৭৮৯';
/** Latin digits → Bengali digits, nothing else changed. */
export const bnDigits = (s) => String(s).replace(/\d/g, (d) => DIGITS[d]);

const MONTHS = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];

/** A required field left empty: …… in copied text (the sheet and the print draw a write-in line instead, D433). */
export const BLANK = '……………';

/** "2026-12-15" → [2026, 12, 15], or null for anything that is not a real date. */
export function parseIso(iso) {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(iso || ''));
    if (!m) return null;
    const [y, mo, d] = [+m[1], +m[2], +m[3]];
    const t = new Date(Date.UTC(y, mo - 1, d));
    return t.getUTCFullYear() === y && t.getUTCMonth() === mo - 1 && t.getUTCDate() === d ? [y, mo, d] : null;
}

/** A Date (local day) plus n days → "YYYY-MM-DD". */
export function isoPlus(today, n) {
    const t = new Date(Date.UTC(today.getFullYear(), today.getMonth(), today.getDate() + n));
    return t.toISOString().slice(0, 10);
}

/** "2026-12-15" → "১৫ ডিসেম্বর ২০২৬"; '' when not a date. */
export function longDate(iso) {
    const p = parseIso(iso);
    return p ? `${bnDigits(p[2])} ${MONTHS[p[1] - 1]} ${bnDigits(p[0])}` : '';
}

const serial = (p) => Date.UTC(p[0], p[1] - 1, p[2]) / 86400000;

/** Days from a to b, both counted (15–17 → 3); 0 when either is missing or b is before a. */
export function dayCount(a, b) {
    const [pa, pb] = [parseIso(a), parseIso(b)];
    if (!pa || !pb) return 0;
    const n = serial(pb) - serial(pa) + 1;
    return n > 0 ? n : 0;
}

/** "১৫ থেকে ১৭ ডিসেম্বর ২০২৬ পর্যন্ত"; one day: "১৫ ডিসেম্বর ২০২৬ তারিখে" (Dorkhasto::range()). */
export function range(a, b) {
    const [pa, pb] = [parseIso(a), parseIso(b)];
    if (!pa || !pb || !dayCount(a, b)) return '';
    if (dayCount(a, b) === 1) return `${longDate(a)} তারিখে`;
    if (pa[0] === pb[0]) {
        const head = pa[1] === pb[1] ? bnDigits(pa[2]) : `${bnDigits(pa[2])} ${MONTHS[pa[1] - 1]}`;
        return `${head} থেকে ${longDate(b)} পর্যন্ত`;
    }
    return `${longDate(a)} থেকে ${longDate(b)} পর্যন্ত`;
}

/** What the reader typed, tidied: spaces, and no দাঁড়ি at the end (the template puts its own). */
export function clean(v) {
    return String(v ?? '')
        .replace(/[ \t ]+/g, ' ')
        .split('\n').map((l) => l.trim()).filter(Boolean).join('\n')
        .replace(/[\s।.]+$/u, '');
}

/**
 * The values for every {key}: field values and the worked-out ones (student, days, range). input: key → what the reader
 * entered (missing or '' = not entered); a gender or choice not entered takes its sample. today: a Date.
 */
export function values(fields, words, input, today) {
    const v = {};
    const date = {};
    for (const [key, f] of Object.entries(fields)) {
        const raw = input[key];
        if (f.type === 'date') {
            date[key] = parseIso(raw) ? raw : '';
            v[key] = longDate(date[key]);
        } else if (f.type === 'gender') {
            v.student = (raw || f.sample) === 'f' ? 'ছাত্রী' : 'ছাত্র';
        } else if (f.type === 'choice') {
            const o = f.options.find((x) => x[0] === raw) ?? f.options.find((x) => x[0] === f.sample);
            v[key] = o ? o[2] : '';
        } else {
            v[key] = clean(raw);
        }
    }
    if ('from' in fields && 'to' in fields) {
        const n = dayCount(date.from, date.to);
        v.days = n ? `${bnDigits(n)} (${words[n] ?? ''})`.replace(' ()', '') : '';
        v.range = range(date.from, date.to);
    }
    return v;
}

/** D432 review: a range whose end is before its start is never filled in (nor shown with the sample dates); this says why. */
export function dateProblem(fields, input) {
    if (!('from' in fields && 'to' in fields)) return '';
    const [a, b] = [input.from, input.to];
    return parseIso(a) && parseIso(b) && !dayCount(a, b) ? 'শেষের তারিখ শুরুর আগে হতে পারে না। “কবে পর্যন্ত” ঠিক করে নিন।' : '';
}

/** The sample values: each field's sample, the dates counted from today (Dorkhasto::sampleValues()). */
export function sampleInput(fields, today) {
    const input = {};
    for (const [key, f] of Object.entries(fields)) input[key] = f.type === 'date' ? isoPlus(today, +f.sample || 0) : f.sample;
    return input;
}

/** The input a page starts with: prefilled fields and dates, the rest empty (shown as samples). */
export function startInput(fields, today) {
    const input = {};
    for (const [key, f] of Object.entries(fields)) {
        if (f.type === 'date') input[key] = isoPlus(today, +f.sample || 0);
        else if (f.prefill || f.type === 'gender' || f.type === 'choice') input[key] = f.sample;
        else input[key] = '';
    }
    return input;
}

/**
 * One line filled, as segments [{t, k, s, b}] (k: the field a segment comes from; s: a sample shown in place of an empty
 * field; b: a blank, drawn as a write-in line on the sheet and as …… in copied text), or null when the line is left out.
 * ((…)) is dropped when a field inside it is empty. preview: empty fields show their sample; else they become BLANK.
 */
export function fillLine(line, v, sample, preview) {
    const empty = (k) => (v[k] ?? '') === '';
    line = line.replace(/\(\((.*?)\)\)/gu, (m, inner) => ([...inner.matchAll(/\{(\w+)\}/g)].some((x) => empty(x[1])) ? '' : inner));
    const segs = [];
    let at = 0;
    for (const m of line.matchAll(/\{(\w+)\}/g)) {
        if (m.index > at) segs.push({ t: line.slice(at, m.index) });
        const k = m[1];
        if (!empty(k)) segs.push({ t: v[k], k });
        else if (preview && (sample[k] ?? '') !== '') segs.push({ t: sample[k], s: true, k });
        else segs.push({ t: BLANK, b: true, k });
        at = m.index + m[0].length;
    }
    if (at < line.length) segs.push({ t: line.slice(at) });
    // trim like Dorkhasto::fillLine()
    if (segs.length) {
        segs[0] = { ...segs[0], t: segs[0].t.replace(/^\s+/u, '') };
        const l = segs.length - 1;
        segs[l] = { ...segs[l], t: segs[l].t.replace(/\s+$/u, '') };
    }
    const out = segs.filter((x) => x.t !== '');
    return out.length ? out : null;
}

/** The layout filled: blocks with their lines as segments; empty lines and blocks left out (Dorkhasto::fill()). */
export function fill(blocks, v, sample = {}, preview = false) {
    const out = [];
    for (const b of blocks) {
        if (b.need && (v[b.need] ?? '') === '') continue;
        const c = { ...b };
        for (const k of ['lines', 'left', 'right']) {
            if (b[k]) c[k] = b[k].map((l) => fillLine(l, v, sample, preview)).filter(Boolean);
        }
        out.push(c);
    }
    return out;
}

const plain = (segs) => segs.map((x) => x.t).join('');

/** The letter as plain text, for copying and WhatsApp (Dorkhasto::text()). */
export function toText(blocks) {
    return blocks.map((b) => {
        const j = (k, sep = '\n') => b[k].map(plain).join(sep);
        if (b.t === 'split') return `${j('right')}\n\n${j('left')}`;
        if (b.t === 'box') return `${j('left')}\n\n${j('right')}`;
        if (b.t === 'p') return j('lines', '\n\n');
        return j('lines');
    }).join('\n\n');
}

/** How many fields a printed copy leaves blank. */
export const blanks = (blocks) => blocks.flatMap((b) => ['lines', 'left', 'right'].flatMap((k) => (b[k] ?? []).flat())).filter((x) => x.b).length;

/** D433: the fields a reader fills in themselves (name, class, school…): empty, they are a write-in line on the sheet, and
 * their sample ("ক খ গ") is only ever shown as a marked example (resources/views/tools/partials/letter.blade.php). */
export const ownKeys = (fields) => Object.keys(fields).filter((k) => ['text', 'long'].includes(fields[k].type) && !fields[k].prefill);
