// D376: number words and the word counter (resources/js/tools), run by tests/Feature/ToolsTest.php with node.
// The words 1–99 are passed in as the page passes them (from App\Support\BengaliBasics), as JSON on argv[2].
import { describe, bnWords, enWords, indianGroups, parse } from '../../resources/js/tools/number-words.js';
import { count, frequent } from '../../resources/js/tools/counter.js';
import { score, speed, looksAnsi, norm } from '../../resources/js/tools/typing-test.js';
import { fix } from '../../resources/js/tools/fixer.js';
import { filled, bnDate, TEMPLATES, toBlocks } from '../../resources/js/tools/biodata.js';
import { makeDocxBlocks } from '../../resources/js/tools/docx.js';
import { readZip } from '../../resources/js/tools/zip.js';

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

// D377 typing test
const T = ['আমি', 'বাংলায়', 'গান', 'গাই।'];
let r = score(T, 'আমি বাংলায় গা');
eq(r.right, 2); eq(r.current, 2); ok(r.currentOk, 'a word half typed is fine'); ok(!r.finished, 'not finished');
r = score(T, 'আমি বাংলায় গন ');
eq(r.right, 2); eq(r.wrong.length, 1); eq(r.wrong[0].want, 'গান');
r = score(T, 'আমি বাংলায় গান গাই|');   // | for the দাঁড়ি, last word needs no space
ok(r.finished && r.right === 4 && r.done === 4, 'finished: ' + JSON.stringify(r));
r = score(['বাংলায়'], 'বাংলায়'.normalize('NFD') + ' ');   // decomposed য় from a phone keyboard
eq(r.right, 1);
eq(score(T, '').current, 0);
eq(score(T, 'আমি বান').currentOk, false);
eq(JSON.stringify(speed({ right: 30, done: 32 }, 60)), JSON.stringify({ wpm: 30, accuracy: 94 }));
eq(speed({ right: 30, done: 30 }, 120).wpm, 15);
ok(looksAnsi('Avwg evsjvq') && !looksAnsi('আমি') && !looksAnsi('১২'), 'Bijoy ANSI is recognised');
eq(norm('ক\u200Dষ'), 'কষ');

// D378 text fixer: drawn-order copies from PDFs
eq(fix('আিম েতামােক ভােলাবািস').text, 'আমি তোমাকে ভালোবাসি');
eq(fix('আজ িবেকেল আমরা মােঠ েখলেত যাব। তুিম িক আসেব?').text, 'আজ বিকেলে আমরা মাঠে খেলতে যাব। তুমি কি আসবে?');
eq(fix('পৃিথবী').text, 'পৃথিবী');
eq(fix('স্িত্র').text, 'স্ত্রি');   // the sign goes after the whole conjunct
eq(fix('বিকেল আমি কি করি').text, 'বিকেল আমি কি করি');   // right text is left alone
eq(fix('আম ার বাড়ি ফির ে এলাম').text, 'আমার বাড়ি ফিরে এলাম');
eq(fix('কি সু').text, 'কি সু');   // a space between words is never taken out
eq(fix('ক্\u200Cষ ত্\u200C').text, 'ক্ষ ত্\u200C');   // খণ্ড-ত keeps its joiner
eq(fix('শেষ |').text, 'শেষ।');
eq(fix('এক লাইন\nআর এক লাইন।\nনতুন বাক্য।').text, 'এক লাইন আর এক লাইন।\nনতুন বাক্য।');
eq(fix('এক লাইন\nআর এক', { lines: false }).text, 'এক লাইন\nআর এক');
eq(fix('কা\uE001ল').unknown, 1);
eq(fix('আিম েতামােক').fixed.order, 3);

// D378 biodata: empty parts stay off the page
const f = filled('job', { objective: '  ', education: [{ exam: 'এসএসসি', year: '২০১০' }, {}], personal: { father: 'ক', dob: '' }, references: [{}] });
eq(f.map((s) => s.key).join(','), 'education,personal,declaration');
eq(f[0].cols.map(([k]) => k).join(','), 'exam,year');
eq(filled('job', { declaration: false }).length, 0);
eq(bnDate('1995-06-10', '2026-12-05'), '১০ জুন ১৯৯৫ (বয়স ৩১ বছর)');
eq(bnDate('1995-12-06', '2026-12-05'), '৬ ডিসেম্বর ১৯৯৫ (বয়স ৩০ বছর)');
eq(bnDate('2000-01-01'), '১ জানুয়ারি ২০০০');
ok(Object.keys(TEMPLATES).join() === 'job,marriage', 'two templates');
// D379 biodata as a Word file: the same parts, a real .docx that opens (zip with document.xml)
const blocks = toBlocks('job', { head: { name: 'রহিম', mobile: '০১৭' }, education: [{ exam: 'এসএসসি', year: '২০১০' }] }, '2026-12-05');
eq(blocks.map((b) => b.t).join(','), 'small,title,kv,h,table,h,p,sign');
eq(blocks[4].head.join('|'), 'পরীক্ষা / ডিগ্রি|পাসের সাল');
const docx = await makeDocxBlocks(blocks);
const parts = await readZip(await docx.arrayBuffer());
const xml = new TextDecoder().decode(parts.get('word/document.xml'));
ok(xml.includes('রহিম') && xml.includes('<w:tbl>') && xml.includes('এসএসসি'), 'docx has the name and the table');
console.log(bad.length ? bad.join('\n') : 'ok');
