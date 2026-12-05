// D378: the CV and biodata templates. A section is fields (label: value), free text, or rows (a table or a list).
// Empty answers are left off the page. Pure data and helpers, tested in tests/js/tools.check.mjs.

export const TEMPLATES = {
    job: {
        title: 'জীবনবৃত্তান্ত',
        head: [['name', 'পুরো নাম'], ['mobile', 'মোবাইল', 'tel'], ['email', 'ই-মেল', 'email'], ['address', 'বর্তমান ঠিকানা', 'textarea']],
        sections: [
            { key: 'objective', title: 'ক্যারিয়ারের লক্ষ্য', type: 'text' },
            { key: 'education', title: 'শিক্ষাগত যোগ্যতা', type: 'table', add: 'আরও একটা পরীক্ষা',
                cols: [['exam', 'পরীক্ষা / ডিগ্রি'], ['subject', 'বিষয় / বিভাগ'], ['school', 'প্রতিষ্ঠান'], ['board', 'বোর্ড / বিশ্ববিদ্যালয়'], ['year', 'পাসের সাল'], ['result', 'ফল']] },
            { key: 'experience', title: 'কাজের অভিজ্ঞতা', type: 'list', add: 'আরও একটা কাজ',
                cols: [['post', 'পদ'], ['org', 'প্রতিষ্ঠান'], ['period', 'সময় (যেমন জানুয়ারি ২০২২ – এখন)'], ['work', 'কী কাজ করেছেন', 'textarea']] },
            { key: 'training', title: 'প্রশিক্ষণ', type: 'table', add: 'আরও একটা প্রশিক্ষণ', cols: [['topic', 'বিষয়'], ['org', 'প্রতিষ্ঠান'], ['period', 'সময়']] },
            { key: 'skills', title: 'কম্পিউটার ও অন্যান্য দক্ষতা', type: 'text' },
            { key: 'languages', title: 'ভাষা', type: 'text' },
            { key: 'personal', title: 'ব্যক্তিগত তথ্য', type: 'fields',
                fields: [['father', 'পিতার নাম'], ['mother', 'মাতার নাম'], ['dob', 'জন্মতারিখ', 'date'], ['nationality', 'জাতীয়তা'], ['religion', 'ধর্ম'], ['marital', 'বৈবাহিক অবস্থা'],
                    ['blood', 'রক্তের গ্রুপ'], ['nid', 'জাতীয় পরিচয়পত্র নম্বর'], ['permanent', 'স্থায়ী ঠিকানা', 'textarea']] },
            { key: 'references', title: 'রেফারেন্স', type: 'list', add: 'আরও একজন', cols: [['name', 'নাম'], ['post', 'পদবি ও প্রতিষ্ঠান'], ['contact', 'মোবাইল / ই-মেল']] },
            { key: 'declaration', title: 'ঘোষণা', type: 'declare', text: 'আমি এই মর্মে ঘোষণা করছি যে, ওপরে দেওয়া সব তথ্য আমার জানামতে সত্য ও সঠিক।' },
        ],
    },
    marriage: {
        title: 'বায়োডাটা',
        head: [['name', 'পুরো নাম']],
        sections: [
            { key: 'self', title: 'নিজের পরিচয়', type: 'fields',
                fields: [['dob', 'জন্মতারিখ', 'date'], ['birthplace', 'জন্মস্থান'], ['height', 'উচ্চতা'], ['blood', 'রক্তের গ্রুপ'], ['religion', 'ধর্ম'], ['marital', 'বৈবাহিক অবস্থা']] },
            { key: 'work', title: 'শিক্ষা ও পেশা', type: 'fields',
                fields: [['education', 'শিক্ষা'], ['institution', 'প্রতিষ্ঠান'], ['profession', 'পেশা'], ['workplace', 'কর্মস্থল'], ['income', 'আয় (ঐচ্ছিক)']] },
            { key: 'family', title: 'পরিবার', type: 'fields',
                fields: [['father', 'বাবার নাম ও পেশা'], ['mother', 'মায়ের নাম ও পেশা'], ['siblings', 'ভাই-বোন'], ['more', 'পরিবারের আরও কথা', 'textarea']] },
            { key: 'contact', title: 'ঠিকানা ও যোগাযোগ', type: 'fields',
                fields: [['present', 'বর্তমান ঠিকানা', 'textarea'], ['permanent', 'স্থায়ী ঠিকানা', 'textarea'], ['phone', 'যোগাযোগের নম্বর', 'tel'], ['email', 'ই-মেল', 'email']] },
            { key: 'about', title: 'নিজের কথা ও শখ', type: 'text' },
            { key: 'expect', title: 'জীবনসঙ্গীর কাছে প্রত্যাশা', type: 'text' },
            { key: 'extra', title: 'আরও তথ্য', type: 'pairs', add: 'নিজের মতো একটা ঘর', cols: [['label', 'কী (যেমন: শিক্ষার বিষয়)'], ['value', 'তথ্য']] },
        ],
    },
};

const DIGITS = '০১২৩৪৫৬৭৮৯';
const bn = (s) => String(s).replace(/[0-9]/g, (d) => DIGITS[d]);
const MONTHS = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];

/** "1995-06-10" → "১০ জুন ১৯৯৫"; with today given, the age in whole years too. */
export function bnDate(iso, today) {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || '');
    if (!m) return iso || '';
    const [y, mo, d] = [+m[1], +m[2], +m[3]];
    let out = `${bn(d)} ${MONTHS[mo - 1]} ${bn(y)}`;
    if (today) {
        const t = /^(\d{4})-(\d{2})-(\d{2})$/.exec(today);
        if (t) {
            const age = +t[1] - y - ((+t[2] < mo || (+t[2] === mo && +t[3] < d)) ? 1 : 0);
            if (age >= 0 && age < 130) out += ` (বয়স ${bn(age)} বছর)`;
        }
    }
    return out;
}

const blank = (v) => v === undefined || v === null || String(v).trim() === '';

/** The sections that will show, with only their filled parts. */
export function filled(tpl, data) {
    const t = TEMPLATES[tpl];
    const out = [];
    for (const s of t.sections) {
        const v = data[s.key];
        if (s.type === 'text' && !blank(v)) out.push({ ...s, value: String(v).trim() });
        if (s.type === 'fields') {
            const f = s.fields.filter(([k]) => !blank(v?.[k])).map(([k, label, type]) => [label, String(v[k]).trim(), type]);
            if (f.length) out.push({ ...s, value: f });
        }
        if (['table', 'list', 'pairs'].includes(s.type)) {
            const rows = (Array.isArray(v) ? v : []).filter((r) => s.cols.some(([k]) => !blank(r?.[k])));
            if (rows.length) out.push({ ...s, value: rows, cols: s.type === 'table' ? s.cols.filter(([k]) => rows.some((r) => !blank(r[k]))) : s.cols });
        }
        if (s.type === 'declare' && v !== false) out.push(s);
    }
    return out;
}

/** D379: the same page as blocks for the Word download (resources/js/tools/docx.js makeDocxBlocks). */
export function toBlocks(tpl, data, today) {
    const t = TEMPLATES[tpl];
    const h = data.head || {};
    const out = [{ t: 'small', text: t.title }, { t: 'title', text: h.name || 'আপনার নাম' }];
    const head = t.head.slice(1).filter(([k]) => !blank(h[k])).map(([k, label]) => [label, String(h[k]).trim()]);
    if (head.length) out.push({ t: 'kv', rows: head });
    for (const s of filled(tpl, data)) {
        out.push({ t: 'h', text: s.title });
        if (s.type === 'text') out.push({ t: 'p', text: s.value });
        if (s.type === 'fields') out.push({ t: 'kv', rows: s.value.map(([label, value, type]) => [label, type === 'date' ? bnDate(value, tpl === 'marriage' ? today : null) : value]) });
        if (s.type === 'table') out.push({ t: 'table', head: s.cols.map(([, l]) => l), rows: s.value.map((r) => s.cols.map(([k]) => String(r[k] || '').trim())) });
        if (s.type === 'list') for (const r of s.value) out.push({ t: 'p', text: s.cols.filter(([k]) => !blank(r[k])).map(([k]) => String(r[k]).trim()).join('\n') });
        if (s.type === 'pairs') out.push({ t: 'kv', rows: s.value.map((r) => [String(r.label || '').trim(), String(r.value || '').trim()]) });
        if (s.type === 'declare') out.push({ t: 'p', text: s.text }, { t: 'sign', left: 'তারিখ: ____________', right: '____________________\nস্বাক্ষর' });
    }
    return out;
}
