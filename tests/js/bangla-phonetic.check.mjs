// D360: the phonetic typing rules, run by tests/Feature/BanglaTypingTest.php with node. Prints "ok" or the failures.
import { convert, alternatives } from '../../resources/js/bangla-phonetic.js';

const cases = {
    'ami banglay gan gai.': 'আমি বাংলায় গান গাই।', 'amar nam rupa': 'আমার নাম রুপা', 'ami kolokatay thaki': 'আমি কলকাতায় থাকি',
    boi: 'বই', bou: 'বউ', kShoma: 'ক্ষমা', swopno: 'স্বপ্ন', 'robindronath Thakur': 'রবিন্দ্রনাথ ঠাকুর', bidyaloy: 'বিদ্যালয়',
    krriShNo: 'কৃষ্ণ', brriShTi: 'বৃষ্টি', baRi: 'বাড়ি', bangladesh: 'বাংলাদেশ', OIshworjo: 'ঐশ্বর্জ', chobi: 'ছবি', ca: 'চা',
    'ut``pol': 'উৎপল', 'ha^s': 'হাঁস', 'dukh:': 'দুখঃ', onek: 'অনেক', jIbon: 'জীবন', '2026 sal': '২০২৬ সাল', 'take 50$': 'তাকে ৫০৳', 'eTa..': 'এটা.',
    'kol`kata': 'কলকাতা',
};
const bad = [];
for (const [typed, want] of Object.entries(cases)) {
    const got = convert(typed);
    if (got.normalize('NFC') !== want.normalize('NFC')) bad.push(`${typed} → ${got} (want ${want})`);
}
if (convert('amar nam rupa', { rupa: 'রূপা' }) !== 'আমার নাম রূপা') bad.push('a chosen spelling is not used');
if (!alternatives('রুপা').includes('রূপা')) bad.push('no long-u alternative');
console.log(bad.length ? bad.join('\n') : 'ok');
