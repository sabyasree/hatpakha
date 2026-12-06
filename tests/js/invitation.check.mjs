// D380: the invitation card's wording and text arithmetic (resources/js/tools/invitation.js), with plain node. Prints "ok".
import { readFileSync } from 'node:fs';
import { OCCASIONS, bnDigits, bnDate, wrapLines, fitFont, parts, switchOccasion, DESIGN_FOR, OLD_DESIGNS, designAfter, firstLetter, SUGGEST, POPULAR, designOrder } from '../../resources/js/tools/invitation.js';
import DESIGNS, { C, DESIGN_KEYS, drawCard } from '../../resources/js/tools/invitation-designs.js';

const bad = [];
const ok = (cond, what) => { if (!cond) bad.push(what); };
const eq = (a, b, what = '') => ok(JSON.stringify(a) === JSON.stringify(b), `${what} ${JSON.stringify(a)} ≠ ${JSON.stringify(b)}`);

eq(Object.values(OCCASIONS).map((o) => o.label).join(','), 'বিয়ে,বৌভাত,অন্নপ্রাশন,উপনয়ন,সাধভক্ষণ,জন্মদিন,পুজো,গৃহপ্রবেশ,আকিকা,অন্য অনুষ্ঠান');
eq(OCCASIONS.upanayan.heading, 'শুভ উপনয়ন'); eq(OCCASIONS.sadh.heading, 'শুভ সাধভক্ষণ');
eq(OCCASIONS.biye.heading, 'শুভ বিবাহ'); eq(OCCASIONS.annaprashan.heading, 'শুভ অন্নপ্রাশন');
eq(OCCASIONS.jonmodin.heading, 'শুভ জন্মদিন'); eq(OCCASIONS.grihoprobesh.heading, 'শুভ গৃহপ্রবেশ');
for (const [k, o] of Object.entries(OCCASIONS)) {
    ok(o.heading && o.names && o.text.endsWith('।'), k + ': heading, names label, a full sentence');
    ok(!/[…\[\]{}]|\.\.\./.test(o.text + o.heading), k + ': no gaps to fill in');
}

// dates as a card writes them
eq(bnDigits('2027'), '২০২৭');
eq(bnDate('2027-02-14'), 'রবিবার, ১৪ ফেব্রুয়ারি ২০২৭');
eq(bnDate('2026-12-05'), 'শনিবার, ৫ ডিসেম্বর ২০২৬');
eq(bnDate('2028-02-29'), 'মঙ্গলবার, ২৯ ফেব্রুয়ারি ২০২৮');
eq(bnDate('2027-01-07'), 'বৃহস্পতিবার, ৭ জানুয়ারি ২০২৭');
eq(bnDate('2027-02-30'), ''); eq(bnDate(''), ''); eq(bnDate('14/02/2027'), '');

// wrapping with a fake measure: every letter is 10 units at size 20, 5 at size 10
const at = (size) => (s) => [...s].length * size / 2;
eq(wrapLines('ab cd ef', 50, at(20)), ['ab cd', 'ef']);
eq(wrapLines('ab\n\ncd', 500, at(20)), ['ab', '', 'cd'], 'the reader\'s own line breaks stay');
eq(wrapLines('abcdefghij', 50, at(20)), ['abcdefghij'], 'a long word stays whole');
eq(wrapLines('ab  cd ', 500, at(20)), ['ab cd'], 'extra spaces');
const f = fitFont('abcdefghij', { width: 50, start: 20, min: 6, measureAt: at });
ok(f.fits && f.size === 10 && f.lines.length === 1, 'shrinks until a long word fits: ' + JSON.stringify(f));
const g = fitFont('ab cd ef gh', { width: 50, height: 40, start: 20, min: 6, lineHeight: 1, measureAt: at });
ok(g.fits && g.lines.length * g.size <= 40, 'fits the height too: ' + JSON.stringify(g));
const two = fitFont('ab cd ef gh', { width: 50, start: 20, min: 6, maxLines: 1, measureAt: at });
ok(two.lines.length === 1 && two.size <= 9, 'at most one line: ' + JSON.stringify(two));
ok(!fitFont('abcdefghij', { width: 5, start: 20, min: 6, measureAt: at }).fits, 'says when nothing fits');

// empty parts are left off; the date is written out
eq(parts({ heading: 'শুভ বিবাহ', names: ' ', text: 'ক', date: '2027-02-14', time: '', venue: 'খ', from: '', phone: '017' }).map(([k]) => k).join(','), 'heading,text,date,venue,phone');
eq(parts({ date: '2027-02-14' })[0][1], 'রবিবার, ১৪ ফেব্রুয়ারি ২০২৭');
eq(parts({ phone: '০১৭১১' })[0][1], 'যোগাযোগ: ০১৭১১');

// switching occasion: untouched wording follows, the reader's own stays
const fresh = { heading: OCCASIONS.biye.heading, text: OCCASIONS.biye.text, names: 'অমিত ও শ্রেয়া' };
eq(switchOccasion(fresh, 'biye', 'bouvat'), { heading: 'শুভ বৌভাত', text: OCCASIONS.bouvat.text, names: 'অমিত ও শ্রেয়া' });
eq(switchOccasion({ ...fresh, text: 'আমার নিজের কথা।' }, 'biye', 'bouvat').text, 'আমার নিজের কথা।');
eq(switchOccasion({ heading: '', text: '' }, 'biye', 'akika').heading, 'আকিকার দাওয়াত');

// D387: every occasion starts with one of the designs; a design the reader picked stays
eq(Object.keys(DESIGN_FOR).sort(), Object.keys(OCCASIONS).sort(), 'a design for each occasion');
ok(Object.values(DESIGN_FOR).every((k) => DESIGNS[k]) && Object.values(OLD_DESIGNS).every((k) => DESIGNS[k]), 'designs exist');
eq([...POPULAR].sort(), [...DESIGN_KEYS].sort(), 'the row holds every design once');
for (const [k, list] of Object.entries(SUGGEST)) ok(list.every((d) => DESIGNS[d]) && new Set(list).size === list.length, k + ': suggestions are real designs');
ok(DESIGN_KEYS.every((d) => Object.values(SUGGEST).some((l) => l.includes(d))), 'every design suits some occasion');
eq(designOrder('akika').slice(0, 3), ['mihrab', 'jolrong', 'saral']); eq(designOrder('akika').length, DESIGN_KEYS.length);
eq(designAfter({ design: 'topor', picked: false }, 'akika'), 'mihrab');
eq(designAfter({ design: 'utsav', picked: true }, 'akika'), 'utsav');
eq(firstLetter('  অমিত ও শ্রেয়া'), 'অ'); eq(firstLetter('শ্রেয়া'), 'শ্রে'); eq(firstLetter(''), '');

// the logo palette only (docs/DESIGN.md), in the drawing code and in every colour a card actually uses
const PALETTE = new Set(Object.values(C));
for (const f of ['invitation-designs.js', 'invitation-page.js', 'invitation.js']) {
    const src = readFileSync(new URL('../../resources/js/tools/' + f, import.meta.url), 'utf8');
    for (const [hex] of src.matchAll(/#[0-9a-fA-F]{6}\b|#[0-9a-fA-F]{3}\b/g)) ok(PALETTE.has(hex.toUpperCase()), `${f}: ${hex} is not a logo colour`);
}
const toHex = (c) => {
    if (typeof c !== 'string') return null;
    const m = /^rgba\((\d+),(\d+),(\d+),[\d.]+\)$/.exec(c);
    return m ? '#' + [m[1], m[2], m[3]].map((n) => (+n).toString(16).padStart(2, '0')).join('').toUpperCase() : c.toUpperCase();
};
// a canvas that only remembers: colours used, words written and with which colour; letters are half as wide as tall
const fake = () => {
    const rec = { colours: new Set(), text: [] };
    const t = { font: '10px x' };
    const ctx = new Proxy(t, {
        get(o, k) {
            if (k === 'rec') return rec;
            if (k in o) return o[k];
            if (k === 'measureText') return (s) => ({ width: [...s].length * parseFloat(/([\d.]+)px/.exec(o.font)[1]) * 0.5 });
            if (k === 'createRadialGradient' || k === 'createLinearGradient') return () => ({ addColorStop: (_, c) => rec.colours.add(c) });
            if (k === 'fillText') return (s, x, y) => rec.text.push([s, o.fillStyle, x, y]);
            return () => {};
        },
        set(o, k, v) { o[k] = v; if (['fillStyle', 'strokeStyle', 'shadowColor'].includes(k) && typeof v === 'string') rec.colours.add(v); return true; },
    });
    return ctx;
};
const FONT = { hand: 'h', serif: 's', sans: 'a' };
const full = parts({ heading: 'শুভ বিবাহ', names: 'অমিত ও শ্রেয়া', text: OCCASIONS.biye.text, date: '2027-02-14', time: 'সন্ধ্যা ৭টা',
    venue: 'মিলন উৎসব ভবন, ১২ লেক রোড, কলকাতা ৭০০০২৯', from: 'শ্রী অশোক দত্ত ও শ্রীমতী মীনা দত্ত', phone: '৯৮৩০০ ১২৩৪৫' });
const LIGHT = new Set([C.white, C.peach, C.peachLight, C.paper, C.pink, C.skyLight, C.skyTint, C.rule]);
for (const key of DESIGN_KEYS) {
    for (const [W, H] of [[1080, 1528], [1080, 1080]]) {
        const g = fake();
        const fits = drawCard(g, W, H, key, full, { fitFont, font: FONT, initial: 'অ' });
        ok(fits, `${key} ${W}×${H}: a full card fits`);
        ok(g.rec.colours.size > 5, `${key}: colours are seen`);
        for (const c of g.rec.colours) ok(PALETTE.has(toHex(c)), `${key}: colour ${c} is not a logo colour`);
        const words = g.rec.text.filter(([s]) => s !== 'hatpakha.com' && s !== 'অ');
        ok(words.length >= full.length, `${key}: every part is written`);
        for (const [s, col] of words) {
            const light = LIGHT.has(toHex(col));
            ok(DESIGNS[key].dark ? light : !light, `${key}: "${s}" in ${col} (light words only on red or navy)`);
        }
        const box = DESIGNS[key].box(W, H);
        ok(words.every(([, , , y]) => y >= box.y && y <= box.y + box.h), `${key} ${W}×${H}: words stay in their box`);
        ok(g.rec.text.some(([s]) => s === 'hatpakha.com'), `${key}: the small credit`);
    }
}

console.log(bad.length ? bad.join('\n') : 'ok');
