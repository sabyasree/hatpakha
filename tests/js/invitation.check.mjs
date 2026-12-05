// D380: the invitation card's wording and text arithmetic (resources/js/tools/invitation.js), with plain node. Prints "ok".
import { OCCASIONS, bnDigits, bnDate, wrapLines, fitFont, parts, switchOccasion } from '../../resources/js/tools/invitation.js';

const bad = [];
const ok = (cond, what) => { if (!cond) bad.push(what); };
const eq = (a, b, what = '') => ok(JSON.stringify(a) === JSON.stringify(b), `${what} ${JSON.stringify(a)} ≠ ${JSON.stringify(b)}`);

eq(Object.values(OCCASIONS).map((o) => o.label).join(','), 'বিয়ে,বৌভাত,অন্নপ্রাশন,জন্মদিন,পুজো,গৃহপ্রবেশ,আকিকা,অন্য অনুষ্ঠান');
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

console.log(bad.length ? bad.join('\n') : 'ok');
