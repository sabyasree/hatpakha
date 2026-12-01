// D360: the Bijoy ↔ Unicode converter (MIT package unicode2ascii 1.1.0), run by tests/Feature/BanglaTypingTest.php.
import { ConvertToASCII, ConvertToUnicode } from 'unicode2ascii';

const words = ['আমি বাংলায় গান গাই', 'বাংলা প্রিন্ট টেস্ট', 'রবীন্দ্রনাথ ঠাকুর', 'কৃষ্ণচূড়া', 'ক্ষমা', 'স্বপ্ন', 'বৈশাখ', 'কৌতূহল', 'শ্রাবণ', 'উজ্জ্বল',
    'বিজ্ঞান', 'ঐতিহ্য', 'অর্থ', 'রাষ্ট্র', '১২৩৪', 'হাতপাখা', 'পশ্চিমবঙ্গ', 'বাংলাদেশ', 'চাঁদ', 'সত্যজিৎ', 'দুঃখ', 'আকাশ', 'শিক্ষক', 'মৃত্যু', 'স্মৃতি'];
const bad = [];
for (const s of words) {
    const a = ConvertToASCII('bijoy', s);
    const back = ConvertToUnicode('bijoy', a);
    if (back.normalize('NFC') !== s.normalize('NFC')) bad.push(`${s} → ${a} → ${back}`);
}
const known = ConvertToUnicode('bijoy', 'Avwg evsjvq Mvb MvB');
if (known.normalize('NFC') !== 'আমি বাংলায় গান গাই'.normalize('NFC')) bad.push('known example: ' + known);
console.log(bad.length ? bad.join('\n') : 'ok');
