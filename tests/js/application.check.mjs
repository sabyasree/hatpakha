// D432 দরখাস্ত ও চিঠি: the letter filler (resources/js/tools/application.js), with plain node. Prints "ok".
// With a JSON file as the argument (written by tests/Feature/ApplicationLetterTest: every purpose's page data, the
// day, and the sample letters the server made) it also checks the browser fills every sample exactly as the server does.
import { readFileSync } from 'node:fs';
import { dateProblem, bnDigits, parseIso, isoPlus, longDate, dayCount, range, clean, values, sampleInput, startInput, fillLine, fill, toText, blanks, ownKeys, BLANK } from '../../resources/js/tools/application.js';

const bad = [];
const ok = (cond, what) => { if (!cond) bad.push(what); };
const eq = (a, b, what = '') => ok(JSON.stringify(a) === JSON.stringify(b), `${what} ${JSON.stringify(a)} ≠ ${JSON.stringify(b)}`);

// dates and days
eq(bnDigits(2026), '২০২৬');
eq(parseIso('2026-02-30'), null, 'not a real day');
eq(isoPlus(new Date(2026, 11, 30), 3), '2027-01-02', 'over the new year');
eq(longDate('2026-12-15'), '১৫ ডিসেম্বর ২০২৬');
eq(dayCount('2026-12-15', '2026-12-17'), 3);
eq(dayCount('2026-12-17', '2026-12-15'), 0, 'backwards');
eq(dayCount('2026-12-30', '2027-01-02'), 4);
eq(range('2026-12-15', '2026-12-17'), '১৫ থেকে ১৭ ডিসেম্বর ২০২৬ পর্যন্ত');
eq(range('2026-11-28', '2026-12-02'), '২৮ নভেম্বর থেকে ২ ডিসেম্বর ২০২৬ পর্যন্ত');
eq(range('2026-12-30', '2027-01-02'), '৩০ ডিসেম্বর ২০২৬ থেকে ২ জানুয়ারি ২০২৭ পর্যন্ত');
eq(range('2026-12-15', '2026-12-15'), '১৫ ডিসেম্বর ২০২৬ তারিখে', 'one day');
eq(range('2026-12-15', ''), '');

// what the reader types
eq(clean('  জ্বরে  '), 'জ্বরে');
eq(clean('বোনের বিয়ে।'), 'বোনের বিয়ে', 'the template puts its own দাঁড়ি');
eq(clean('লাইন এক\n\n  লাইন দুই  '), 'লাইন এক\nলাইন দুই');

// a small purpose
const fields = {
    name: { type: 'text', sample: 'ক খ গ' },
    gender: { type: 'gender', sample: 'm' },
    section: { type: 'text', sample: 'ক', optional: true },
    fee: { type: 'choice', sample: 'full', options: [['full', 'পুরো', 'বিনা বেতনে'], ['half', 'অর্ধেক', 'অর্ধেক বেতনে']] },
    from: { type: 'date', sample: 0 }, to: { type: 'date', sample: 2 },
    reason: { type: 'long', sample: 'জ্বর', prefill: true },
};
const words = ['', 'এক', 'দুই', 'তিন'];
const today = new Date(2026, 11, 15);
const v = values(fields, words, { name: 'রমা', gender: 'f', from: '2026-12-15', to: '2026-12-17' }, today);
eq([v.name, v.student, v.days, v.range, v.fee], ['রমা', 'ছাত্রী', '৩ (তিন)', '১৫ থেকে ১৭ ডিসেম্বর ২০২৬ পর্যন্ত', 'বিনা বেতনে']);
eq(values(fields, words, { from: '2026-12-15', to: '2026-12-25' }, today).days, '১১', 'no word known: digits only');
eq(values(fields, words, { from: '2026-12-17', to: '2026-12-15' }, today).days, '', 'backwards dates are not counted');
eq(startInput(fields, today), { name: '', gender: 'm', section: '', fee: 'full', from: '2026-12-15', to: '2026-12-17', reason: 'জ্বর' });
const s = values(fields, words, sampleInput(fields, today), today);

// an end before the start: a warning, and the preview leaves the dates blank (D432 review)
ok(dateProblem(fields, { from: '2026-12-17', to: '2026-12-15' }).startsWith('শেষের তারিখ শুরুর আগে'), 'backwards dates are named');
eq(dateProblem(fields, { from: '2026-12-15', to: '2026-12-15' }), '', 'one day is fine');
eq(dateProblem(fields, { from: '', to: '2026-12-15' }), '', 'an empty date is a blank, not a problem');
eq(dateProblem({ name: fields.name }, {}), '', 'no range, no problem');
{
    const bad = values(fields, words, { from: '2026-12-17', to: '2026-12-15' }, today);
    const sv = values(fields, words, sampleInput(fields, today), today);
    const shown = fill([{ t: 'p', lines: ['{range} মোট {days} দিন'] }], bad, { ...sv, days: '', range: '' }, true);
    eq(toText(shown), `${BLANK} মোট ${BLANK} দিন`, 'never the sample dates for a wrong range');
}

// optional parts and blanks
eq(fillLine('((শাখা: {section}))', v, s, true), null, 'an empty optional part is left out, even in the preview');
eq(fillLine('নাম: {name}', { name: '' }, s, true), [{ t: 'নাম: ' }, { t: 'ক খ গ', s: true, k: 'name' }], 'preview: the sample, marked');
eq(fillLine('নাম: {name}', { name: '' }, s, false), [{ t: 'নাম: ' }, { t: BLANK, b: true, k: 'name' }], 'print: a blank (a write-in line on the sheet)');
eq(fillLine('আমি {name}।', { name: 'রমা' }, s, false), [{ t: 'আমি ' }, { t: 'রমা', k: 'name' }, { t: '।' }], 'a value knows its field (the sheet marks what was just typed)');
eq(ownKeys(fields), ['name', 'section'], 'the reader\'s own details: text, not prefilled');
eq(fillLine('আমি {name}।(( শাখা {section}।))', { name: 'রমা', section: '' }, s, false).map((x) => x.t).join(''), 'আমি রমা।');
const blocks = [
    { t: 'left', lines: ['বরাবর', '{name}'] },
    { t: 'p', lines: ['এক {reason}।', 'দুই'] },
    { t: 'split', left: ['তারিখ: {from}'], right: ['বিনীত', '{name}', '((শাখা: {section}))'] },
    { t: 'box', need: 'section', left: ['প্রেরক'], right: ['প্রাপক'] },
];
const filled = fill(blocks, { ...v, name: '' }, s, false);
eq(toText(filled), `বরাবর\n${BLANK}\n\nএক ${BLANK}।\n\nদুই\n\nবিনীত\n${BLANK}\n\nতারিখ: ১৫ ডিসেম্বর ২০২৬`, 'text; a required field left empty is a blank; the box needs a field that is empty');
eq(blanks(filled), 3);

// the server's samples, filled here the same way
if (process.argv[2]) {
    const all = JSON.parse(readFileSync(process.argv[2], 'utf8'));
    const [y, m, d] = parseIso(all.today);
    const day = new Date(y, m - 1, d);
    for (const page of all.pages) {
        for (const style of ['bd', 'wb']) {
            const f = page.fields[style];
            const sv = values(f, page.words[style], sampleInput(f, day), day);
            const text = toText(fill(page.layout[style], sv, sv, false));
            eq(text, all.expected[page.slug][style], `${page.slug} ${style}`);
            ok(!text.includes(BLANK) && !/[{}]|\(\(|\[\[/.test(text), `${page.slug} ${style}: the sample has no gaps or template marks`);
            // D433: a letter started on the page is drawn as it prints: the prefilled wording and the dates are there, and
            // only the reader's own details (name, class, school…) are write-in lines, never a sample name
            const st = values(f, page.words[style], startInput(f, day), day);
            const own = ownKeys(f);
            const first = fill(page.layout[style], st, sv, false).flatMap((b) => ['lines', 'left', 'right'].flatMap((k) => (b[k] ?? []).flat()));
            for (const x of first.filter((y) => y.b)) ok(own.includes(x.k), `${page.slug} ${style}: ${x.k} is blank at the start`);
            ok(!first.some((x) => x.s), `${page.slug} ${style}: no sample shown on the sheet`);
        }
    }
}

console.log(bad.length ? bad.join('\n') : 'ok');
