// D360 Bangla typing: English letters → Bengali, by the phonetic rules most Bengali typists already know
// (small t = ত, capital T = ট, sh = শ, Sh = ষ, R = ড়, ng = ং …). Our own code, no outside table. Two consonants
// written together join (kSh → ক্ষ, ndr → ন্দ্র); an "o" or a ` between them keeps them apart.

const VOWELS = [
    // [typed, standing alone, after a consonant]
    ['rri', 'ঋ', 'ৃ'], ['OI', 'ঐ', 'ৈ'], ['OU', 'ঔ', 'ৌ'], ['ee', 'ঈ', 'ী'], ['oo', 'উ', 'ু'],
    ['a', 'আ', 'া'], ['A', 'আ', 'া'], ['i', 'ই', 'ি'], ['I', 'ঈ', 'ী'], ['u', 'উ', 'ু'], ['U', 'ঊ', 'ূ'], ['e', 'এ', 'ে'], ['E', 'এ', 'ে'],
    ['O', 'ও', 'ো'], ['o', 'অ', ''],
];

const CONSONANTS = [
    ['kh', 'খ'], ['gh', 'ঘ'], ['Ng', 'ঙ'], ['ch', 'ছ'], ['jh', 'ঝ'], ['NG', 'ঞ'], ['Th', 'ঠ'], ['Dh', 'ঢ'], ['Rh', 'ঢ়'], ['th', 'থ'],
    ['dh', 'ধ'], ['ph', 'ফ'], ['bh', 'ভ'], ['sh', 'শ'], ['Sh', 'ষ'], ['k', 'ক'], ['g', 'গ'], ['c', 'চ'], ['j', 'জ'], ['J', 'জ'], ['T', 'ট'],
    ['D', 'ড'], ['R', 'ড়'], ['N', 'ণ'], ['t', 'ত'], ['d', 'দ'], ['n', 'ন'], ['p', 'প'], ['f', 'ফ'], ['F', 'ফ'], ['b', 'ব'], ['B', 'ব'],
    ['v', 'ভ'], ['V', 'ভ'], ['m', 'ম'], ['M', 'ম'], ['z', 'য'], ['r', 'র'], ['l', 'ল'], ['L', 'ল'], ['S', 'শ'], ['s', 'স'], ['h', 'হ'],
    ['H', 'হ'], ['q', 'ক'], ['Q', 'ক'], ['K', 'ক'], ['G', 'গ'], ['P', 'প'], ['C', 'চ'], ['x', 'ক্স'],
];
// signs that stand on their own (never join): ং ঃ ঁ ৎ
const SIGNS = [['t``', 'ৎ'], ['ng', 'ং'], [':', 'ঃ'], ['^', 'ঁ']];
const DIGITS = { 0: '০', 1: '১', 2: '২', 3: '৩', 4: '৪', 5: '৫', 6: '৬', 7: '৭', 8: '৮', 9: '৯' };

const longestFirst = (list) => [...list].sort((a, b) => b[0].length - a[0].length);
const V = longestFirst(VOWELS);
const C = longestFirst(CONSONANTS);
const S = longestFirst(SIGNS);

/** One English-letter word (no spaces) → Bengali. */
export function word(w) {
    let out = '';
    let prev = null; // 'c' after a consonant waiting for its vowel, 'v' after a vowel or sign, null at the start
    let i = 0;
    const at = (s) => w.startsWith(s, i);
    while (i < w.length) {
        if (w[i] === '`' && !at('t``')) { prev = prev === 'c' ? 'cb' : prev; i++; continue; } // ` keeps two consonants apart
        const sign = S.find(([s]) => at(s));
        if (sign) { out += sign[1]; prev = 'v'; i += sign[0].length; continue; }
        if (at('y') || at('Y')) {
            out += prev === 'c' ? '্য' : 'য়'; // jo-fola after a consonant
            prev = prev === 'c' ? 'c' : 'cy';
            i++;
            continue;
        }
        if (at('w') || at('W')) {
            if (prev === 'c') { out += '্ব'; prev = 'c'; i++; continue; } // bo-fola
            out += 'ও'; prev = 'v'; i++; continue;
        }
        const v = V.find(([s]) => at(s));
        if (v) {
            const [typed, alone, kar] = v;
            if (prev === 'c' || prev === 'cb' || prev === 'cy') out += kar;
            else out += alone;   // boi → বই, bou → বউ: a vowel after a vowel stands alone
            prev = 'v';
            i += typed.length;
            continue;
        }
        const c = C.find(([s]) => at(s));
        if (c) {
            if (prev === 'c') out += '্'; // two consonants together join
            out += c[1];
            prev = 'c';
            i += c[0].length;
            continue;
        }
        const ch = w[i];
        if (DIGITS[ch] !== undefined) out += DIGITS[ch];
        else if (ch === '.' && w[i + 1] === '.') { out += '.'; i++; }
        else if (ch === '.') out += '।';
        else if (ch === '$') out += '৳';
        else out += ch;
        prev = null;
        i++;
    }
    return out;
}

/** A whole text: words are converted one by one, everything else (spaces, line breaks) kept; `choices` maps a typed word to the spelling the writer picked. */
export function convert(text, choices = {}) {
    return text.replace(/[A-Za-z0-9`^:$.]+/g, (w) => {
        const bare = w.replace(/\.+$/, '');
        const tail = w.slice(bare.length);
        const bn = choices[bare] ?? word(bare);
        return bn + (tail ? word(tail) : '');
    });
}

/** Other common spellings of a Bengali word, for the writer to pick (long/short i and u, the three s, the two n). */
export function alternatives(bn) {
    const swaps = [['ি', 'ী'], ['ী', 'ি'], ['ু', 'ূ'], ['ূ', 'ু'], ['শ', 'ষ'], ['শ', 'স'], ['স', 'শ'], ['ন', 'ণ'], ['জ', 'য'], ['ত', 'ৎ']];
    const seen = new Set([bn]);
    const out = [];
    for (const [a, b] of swaps) {
        const k = bn.lastIndexOf(a);
        if (k < 0) continue;
        if (a === 'ত' && k !== bn.length - 1) continue; // ৎ only at a word's end
        const alt = bn.slice(0, k) + b + bn.slice(k + 1);
        if (!seen.has(alt)) { seen.add(alt); out.push(alt); }
        if (out.length >= 3) break;
    }
    return out;
}
