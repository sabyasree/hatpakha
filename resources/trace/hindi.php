<?php

// The Hindi varnamala for /hindi-varnamala-worksheets/ (App\Support\TracingSheets::hindi()).
// Order and grouping as taught in Indian schools and as listed on Hindi Wikipedia, "हिन्दी वर्णमाला"
// (https://hi.wikipedia.org/wiki/हिन्दी_वर्णमाला), checked against the vowel and consonant tables of English Wikipedia,
// "Devanagari" (https://en.wikipedia.org/wiki/Devanagari), on 2026-12-22:
//   swar      11 vowels अ आ इ ई उ ऊ ऋ ए ऐ ओ औ, then अं (anusvar) and अः (visarg), which charts print with the vowels
//   vyanjan   33 consonants in their vargs (क-varg, च-varg, ट-varg, त-varg, प-varg, antastha य र ल व, ushm श ष स ह),
//             then the four joined letters क्ष त्र ज्ञ श्र, then ड़ ढ़
//   matra     the sign of each vowel on क, in the order of the vowels
//   barakhadi the twelve forms of a consonant: क का कि की कु कू के कै को कौ कं कः
// Each letter: [letter, how it is read in English letters, a common word that starts with it or null]. ङ, ञ, ण, ड़ and ढ़
// begin no everyday word, and अः none a child knows, so they have none (charts leave them "खाली").

return [
    'swar' => [
        ['अ', 'a', 'अनार'], ['आ', 'aa', 'आम'], ['इ', 'i', 'इमली'], ['ई', 'ee', 'ईख'], ['उ', 'u', 'उल्लू'], ['ऊ', 'oo', 'ऊन'], ['ऋ', 'ri', 'ऋषि'],
        ['ए', 'e', 'एड़ी'], ['ऐ', 'ai', 'ऐनक'], ['ओ', 'o', 'ओखली'], ['औ', 'au', 'औरत'], ['अं', 'an', 'अंगूर'], ['अः', 'ah', null],
    ],
    'vyanjan' => [
        ['क', 'ka', 'कबूतर'], ['ख', 'kha', 'खरगोश'], ['ग', 'ga', 'गमला'], ['घ', 'gha', 'घर'], ['ङ', 'nga', null],
        ['च', 'cha', 'चरखा'], ['छ', 'chha', 'छाता'], ['ज', 'ja', 'जहाज'], ['झ', 'jha', 'झंडा'], ['ञ', 'nya', null],
        ['ट', 'ta', 'टमाटर'], ['ठ', 'tha', 'ठेला'], ['ड', 'da', 'डमरू'], ['ढ', 'dha', 'ढोल'], ['ण', 'na', null],
        ['त', 'ta', 'तरबूज'], ['थ', 'tha', 'थाली'], ['द', 'da', 'दवात'], ['ध', 'dha', 'धनुष'], ['न', 'na', 'नल'],
        ['प', 'pa', 'पतंग'], ['फ', 'pha', 'फल'], ['ब', 'ba', 'बतख'], ['भ', 'bha', 'भालू'], ['म', 'ma', 'मछली'],
        ['य', 'ya', 'यज्ञ'], ['र', 'ra', 'रथ'], ['ल', 'la', 'लट्टू'], ['व', 'va', 'वन'],
        ['श', 'sha', 'शलगम'], ['ष', 'sha', 'षट्कोण'], ['स', 'sa', 'सेब'], ['ह', 'ha', 'हाथी'],
        ['क्ष', 'ksha', 'क्षत्रिय'], ['त्र', 'tra', 'त्रिशूल'], ['ज्ञ', 'gya', 'ज्ञानी'], ['श्र', 'shra', 'श्रमिक'],
        ['ड़', 'ra', null], ['ढ़', 'rha', null],
    ],
    // [sign, reading of क with it, the sign's name, a short word that uses it]
    'matra' => [
        ['ा', 'kaa', 'आ की मात्रा', 'नाम'], ['ि', 'ki', 'इ की मात्रा', 'दिन'], ['ी', 'kee', 'ई की मात्रा', 'नदी'], ['ु', 'ku', 'उ की मात्रा', 'पुल'],
        ['ू', 'koo', 'ऊ की मात्रा', 'फूल'], ['ृ', 'kri', 'ऋ की मात्रा', 'कृपा'], ['े', 'ke', 'ए की मात्रा', 'सेब'], ['ै', 'kai', 'ऐ की मात्रा', 'पैसा'],
        ['ो', 'ko', 'ओ की मात्रा', 'मोर'], ['ौ', 'kau', 'औ की मात्रा', 'कौआ'], ['ं', 'kan', 'अनुस्वार', 'रंग'], ['ः', 'kah', 'विसर्ग', 'अतः'],
    ],
    'barakhadi' => ['', 'ा', 'ि', 'ी', 'ु', 'ू', 'े', 'ै', 'ो', 'ौ', 'ं', 'ः'],
];
