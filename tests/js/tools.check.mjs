// D376: number words and the word counter (resources/js/tools), run by tests/Feature/ToolsTest.php with node.
// The words 1–99 are passed in as the page passes them (from App\Support\BengaliBasics), as JSON on argv[2].
import { describe, bnWords, enWords, indianGroups, parse } from '../../resources/js/tools/number-words.js';
import { count, frequent } from '../../resources/js/tools/counter.js';

const [wb, bd] = JSON.parse(process.argv[2]);
const bad = [];
const ok = (cond, what) => { if (!cond) bad.push(what); };
const W = { ones: wb, lakh: 'লক্ষ', currencyEn: 'rupees' };
const B = { ones: bd, lakh: 'লাখ', currencyEn: 'taka' };
const eq = (a, b) => ok(a === b, `${JSON.stringify(a)} ≠ ${JSON.stringify(b)}`);

eq(bnWords(0n, W), 'শূন্য');
eq(bnWords(14n, W), 'চোদ্দো');
eq(bnWords(14n, B), 'চৌদ্দ');
eq(bnWords(100n, W), 'এক শত');
eq(bnWords(125312n, W), 'এক লক্ষ পঁচিশ হাজার তিন শত বারো');
eq(bnWords(125312n, B), 'এক লাখ পঁচিশ হাজার তিন শত বারো');
eq(bnWords(20000020n, B), 'দুই কোটি বিশ');
eq(bnWords(1234567890123n, W), 'এক লক্ষ তেইশ হাজার চার শত ছাপ্পান্ন কোটি আটাত্তর লক্ষ নব্বই হাজার এক শত তেইশ');
eq(enWords(125312n), 'one lakh twenty-five thousand three hundred twelve');
eq(indianGroups('1234567'), '12,34,567');
eq(indianGroups('999'), '999');
ok(parse('১,২৫,৩১২.৫০').whole === 125312n, 'Bengali digits with commas');
for (const x of ['৫০০/-', '৫০০ টাকা', 'Rs. 500/-', '500 taka only', '৳৫০০', '৫০০ টাকা মাত্র']) ok(parse(x)?.whole === 500n, 'cheque form: ' + x);
ok(parse('12a') === null && parse('') === null && parse('1234567890123456') === null, 'refuses non-numbers and more than 15 digits');
const d = describe('১২৫৩১২.৫', W);
eq(d.money, 'এক লক্ষ পঁচিশ হাজার তিন শত বারো টাকা পঞ্চাশ পয়সা মাত্র');
eq(d.moneyEn, 'One Lakh Twenty-Five Thousand Three Hundred Twelve Rupees and Fifty Paisa Only');
eq(d.digitsBn, '১,২৫,৩১২.৫');
eq(describe('2.05', W).words, 'দুই দশমিক শূন্য পাঁচ');
eq(describe('1', B).moneyEn, 'One Taka Only');

const c = count('আমি বাংলায় গান গাই। তুমি কি শুনছ?\n\nক্ষমা — নতুন লাইন\nHello world.');
eq(c.words, 12);   // the dash is not a word
eq(c.sentences, 3);   // a new line without । is not a new sentence
eq(c.lines, 3);
eq(c.paragraphs, 2);
eq(count('ক্ষ').graphemes, 1);
eq(count('').words, 0);
eq(JSON.stringify(frequent('আকাশ নীল, আকাশ মেঘলা। আকাশে মেঘ; নীল নীল')), JSON.stringify([['নীল', 3], ['আকাশ', 2]]));
console.log(bad.length ? bad.join('\n') : 'ok');
