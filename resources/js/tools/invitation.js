// D380 নিমন্ত্রণপত্র: the occasions' plain wording and the text arithmetic of the card, with no browser in it
// (tested by tests/js/invitation.check.mjs). Standard, everyday phrasing only: no poems, quotations or verses.

export const OCCASIONS = {
    biye: {
        label: 'বিয়ে', heading: 'শুভ বিবাহ', names: 'পাত্র ও পাত্রীর নাম', namesHint: 'দুজনের নাম, যেভাবে কার্ডে চান',
        text: 'এই শুভ বিবাহ উপলক্ষে আপনাকে সপরিবারে সাদর আমন্ত্রণ জানাই। আপনাদের উপস্থিতি ও আশীর্বাদ একান্ত কাম্য।',
    },
    bouvat: {
        label: 'বৌভাত', heading: 'শুভ বৌভাত', names: 'নবদম্পতির নাম', namesHint: 'দুজনের নাম, যেভাবে কার্ডে চান',
        text: 'এই বৌভাত উপলক্ষে প্রীতিভোজে আপনাকে সপরিবারে সাদর আমন্ত্রণ জানাই। নবদম্পতিকে আশীর্বাদ করতে আপনার উপস্থিতি একান্ত কাম্য।',
    },
    annaprashan: {
        label: 'অন্নপ্রাশন', heading: 'শুভ অন্নপ্রাশন', names: 'শিশুর নাম', namesHint: 'শিশুর নাম বা ডাকনাম',
        text: 'আমাদের সন্তানের শুভ অন্নপ্রাশন উপলক্ষে আপনাকে সপরিবারে সাদর আমন্ত্রণ জানাই। শিশুকে আশীর্বাদ করতে আপনার উপস্থিতি একান্ত কাম্য।',
    },
    upanayan: {
        label: 'উপনয়ন', heading: 'শুভ উপনয়ন', names: 'বটুর নাম', namesHint: 'বটুর নাম, যেভাবে কার্ডে চান',
        text: 'আমাদের পুত্রের শুভ উপনয়ন উপলক্ষে আপনাকে সপরিবারে সাদর আমন্ত্রণ জানাই। বটুকে আশীর্বাদ করতে আপনার উপস্থিতি একান্ত কাম্য।',
    },
    sadh: {
        label: 'সাধভক্ষণ', heading: 'শুভ সাধভক্ষণ', names: 'হবু মায়ের নাম', namesHint: 'হবু মায়ের নাম',
        text: 'আমাদের পরিবারের সাধভক্ষণ উপলক্ষে আপনাকে সপরিবারে সাদর আমন্ত্রণ জানাই। আপনার উপস্থিতি ও আশীর্বাদ একান্ত কাম্য।',
    },
    jonmodin: {
        label: 'জন্মদিন', heading: 'শুভ জন্মদিন', names: 'যার জন্মদিন', namesHint: 'নাম, চাইলে বয়সও',
        text: 'জন্মদিনের আনন্দে আমাদের সঙ্গে যোগ দিতে আপনাকে সপরিবারে সাদর আমন্ত্রণ জানাই।',
    },
    pujo: {
        label: 'পুজো', heading: 'পূজার নিমন্ত্রণ', names: 'কোন পূজা', namesHint: 'পুজোর নাম, যেমন কার্ডে থাকবে',
        text: 'আমাদের বাড়ির এই পূজা উপলক্ষে আপনাকে সপরিবারে সাদর আমন্ত্রণ জানাই। আপনার উপস্থিতি একান্ত কাম্য।',
    },
    grihoprobesh: {
        label: 'গৃহপ্রবেশ', heading: 'শুভ গৃহপ্রবেশ', names: 'পরিবারের নাম', namesHint: 'পরিবারের নাম বা পদবি',
        text: 'আমাদের নতুন বাড়ির গৃহপ্রবেশ উপলক্ষে আপনাকে সপরিবারে সাদর আমন্ত্রণ জানাই। আপনার উপস্থিতি একান্ত কাম্য।',
    },
    akika: {
        label: 'আকিকা', heading: 'আকিকার দাওয়াত', names: 'শিশুর নাম', namesHint: 'শিশুর নাম',
        text: 'আমাদের সন্তানের আকিকা উপলক্ষে আপনাকে সপরিবারে দাওয়াত জানাই। শিশুর জন্য দোয়া করতে আপনার উপস্থিতি একান্ত কাম্য।',
    },
    onno: {
        label: 'অন্য অনুষ্ঠান', heading: 'সাদর আমন্ত্রণ', names: 'অনুষ্ঠানের নাম', namesHint: 'অনুষ্ঠানের নাম',
        text: 'এই অনুষ্ঠানে আপনাকে সপরিবারে সাদর আমন্ত্রণ জানাই। আপনার উপস্থিতি একান্ত কাম্য।',
    },
};

const DIGITS = '০১২৩৪৫৬৭৮৯';
/** Latin digits → Bengali digits, nothing else changed (no thousands commas: years stay "২০২৭"). */
export const bnDigits = (s) => String(s).replace(/\d/g, (d) => DIGITS[d]);

const MONTHS = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
const DAYS = ['রবিবার', 'সোমবার', 'মঙ্গলবার', 'বুধবার', 'বৃহস্পতিবার', 'শুক্রবার', 'শনিবার'];

/** "2027-02-14" → "রবিবার, ১৪ ফেব্রুয়ারি ২০২৭"; '' for anything that is not a real date. */
export function bnDate(iso) {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(iso || ''));
    if (!m) return '';
    const [y, mo, d] = [+m[1], +m[2], +m[3]];
    const t = new Date(Date.UTC(y, mo - 1, d));
    if (t.getUTCFullYear() !== y || t.getUTCMonth() !== mo - 1 || t.getUTCDate() !== d) return '';
    return `${DAYS[t.getUTCDay()]}, ${bnDigits(d)} ${MONTHS[mo - 1]} ${bnDigits(y)}`;
}

/**
 * Lines that fit a width, breaking at spaces (Bengali has no hyphenation); the reader's own line breaks are kept.
 * measure(text) → width. A single word wider than the line stays whole on its own line (fitFont then shrinks it).
 */
export function wrapLines(text, width, measure) {
    const lines = [];
    for (const para of String(text).split('\n')) {
        let line = '';
        for (const w of para.split(/[ \t]+/).filter(Boolean)) {
            const next = line ? line + ' ' + w : w;
            if (line && measure(next) > width) { lines.push(line); line = w; } else line = next;
        }
        lines.push(line);
    }
    while (lines.length > 1 && lines[lines.length - 1] === '') lines.pop();
    return lines;
}

/**
 * The largest font size (from start down to min) at which the text fits the box: every line no wider than width,
 * at most maxLines lines, and the lines (× lineHeight) no taller than height. measureAt(size) → measure(text).
 * Returns { size, lines, fits }.
 */
export function fitFont(text, { width, height = Infinity, start, min = 12, lineHeight = 1.5, maxLines = Infinity, measureAt }) {
    let last = null;
    for (let size = start; size >= min; size -= Math.max(1, Math.round(size / 40))) {
        const m = measureAt(size);
        const lines = wrapLines(text, width, m);
        last = { size, lines, fits: false };
        if (lines.length <= maxLines && lines.length * size * lineHeight <= height && lines.every((l) => m(l) <= width)) return { ...last, fits: true };
    }
    return last ?? { size: min, lines: wrapLines(text, width, measureAt(min)), fits: false };
}

/** The card's parts in order, empty ones left off. */
export function parts(f) {
    const t = (v) => String(v ?? '').trim();
    return [
        ['heading', t(f.heading)],
        ['names', t(f.names)],
        ['text', t(f.text)],
        ['date', bnDate(f.date)],
        ['time', t(f.time)],
        ['venue', t(f.venue)],
        ['from', t(f.from)],
        ['phone', t(f.phone) ? 'যোগাযোগ: ' + t(f.phone) : ''],
    ].filter(([, v]) => v);
}

/** When the occasion changes, a field the reader never changed follows the new occasion; their own words stay. */
export function switchOccasion(fields, from, to) {
    const a = OCCASIONS[from]; const b = OCCASIONS[to];
    if (!b) return fields;
    const next = { ...fields };
    for (const k of ['heading', 'text']) {
        if (!String(fields[k] ?? '').trim() || (a && fields[k] === a[k])) next[k] = b[k];
    }
    return next;
}

// D387/D390: the design each occasion starts with (the first of its list), and the designs that suit it, shown first
// in the row of small pictures; the reader's own choice of design is kept once they pick one
export const SUGGEST = {
    biye: ['topor', 'jora', 'shankha', 'benarasi', 'pot', 'shubho', 'alpana', 'kolkata'],
    bouvat: ['shubho', 'benarasi', 'shankha', 'jora', 'kolkata', 'topor'],
    annaprashan: ['jolrong', 'kantha', 'pot', 'alpana', 'jora'],
    upanayan: ['ghot', 'terracotta', 'alpana', 'toran', 'pot'],
    sadh: ['kantha', 'jolrong', 'jora', 'alpana', 'ghot'],
    jonmodin: ['utsav', 'jolrong', 'kolkata', 'saral'],
    pujo: ['toran', 'terracotta', 'ghot', 'alpana', 'pot'],
    grihoprobesh: ['alpana', 'ghot', 'terracotta', 'toran', 'kolkata'],
    akika: ['mihrab', 'jolrong', 'saral'],
    onno: ['saral', 'kolkata', 'kantha', 'terracotta', 'pot'],
};
export const DESIGN_FOR = Object.fromEntries(Object.entries(SUGGEST).map(([k, v]) => [k, v[0]]));
/** every design key, in the order the row shows them for an occasion: its own first, then the rest by popularity */
export const POPULAR = ['topor', 'shubho', 'jora', 'shankha', 'benarasi', 'alpana', 'pot', 'kantha', 'terracotta', 'toran', 'ghot', 'jolrong', 'utsav', 'mihrab', 'kolkata', 'saral'];
export const designOrder = (occasion) => [...new Set([...(SUGGEST[occasion] ?? []), ...POPULAR])];
// the first drafts (D380) had four plain designs; a saved draft with one of them gets the nearest new one
export const OLD_DESIGNS = { kagoj: 'alpana', lal: 'shubho', raat: 'mihrab', akash: 'utsav' };

/** The design to show after the occasion changes: the occasion's own, unless the reader chose one. */
export function designAfter(st, to) {
    return st.picked ? st.design : (DESIGN_FOR[to] ?? st.design);
}

/** The first letter as a reader sees it (a whole conjunct, with its vowel sign), for the modern design's big initial. */
export function firstLetter(text) {
    const s = String(text ?? '').trim();
    if (!s) return '';
    if (typeof Intl !== 'undefined' && Intl.Segmenter) {
        // browsers count a conjunct (শ্রে, ক্ষ) as one letter
        for (const { segment } of new Intl.Segmenter('bn', { granularity: 'grapheme' }).segment(s)) return segment;
    }
    return /^[ঀ-৿][ঁ-ঃ়া-্ৗ‌‍]*/.exec(s)?.[0] ?? [...s][0];
}
