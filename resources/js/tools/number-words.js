// D376: a number in Bengali words (and in English, Indian system), the way it is written on a cheque or a form.
// The words 1–99 come from App\Support\BengaliBasics (checked by hand, D359), passed in by the page.

const BN_DIGITS = '০১২৩৪৫৬৭৮৯';
export const toAscii = (s) => s.replace(/[০-৯]/g, (d) => BN_DIGITS.indexOf(d));
export const toBengali = (s) => String(s).replace(/[0-9]/g, (d) => BN_DIGITS[d]);

/** "1234567" → "12,34,567" (lakh and crore grouping). */
export function indianGroups(digits) {
    const s = digits.replace(/^0+(?=\d)/, '');
    if (s.length <= 3) return s;
    const last = s.slice(-3);
    return s.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',') + ',' + last;
}

/**
 * Read what the reader typed: Bengali or English digits, commas, spaces, one decimal point.
 * @returns {{whole: bigint, fraction: string}|null}
 */
export function parse(input) {
    // as written on cheques and forms: "Rs. 500/-", "৫০০ টাকা", "500 taka only"
    const s = toAscii(String(input)).replace(/[,\s_']/g, '').replace(/^(৳|₹|Tk\.?|Rs\.?|টাকা)/i, '')
        .replace(/(মাত্র|only)$/i, '').replace(/(টাকা|taka|rupees|tk\.?|rs\.?)$/i, '').replace(/(\/-|\/=|\.-)$/, '');
    if (!/^\d{1,15}(\.\d+)?$/.test(s)) return null;
    const [w, f = ''] = s.split('.');
    return { whole: BigInt(w), fraction: f };
}

/** Bengali words for a whole number. style: { ones: string[0..99], lakh: 'লক্ষ' | 'লাখ' } */
export function bnWords(n, style) {
    n = BigInt(n);
    if (n === 0n) return style.ones[0];
    const out = [];
    const crore = n / 10000000n;
    if (crore) out.push(bnWords(crore, style), 'কোটি');
    let r = n % 10000000n;
    const parts = [[100000n, style.lakh], [1000n, 'হাজার'], [100n, 'শত']];
    for (const [size, name] of parts) {
        const q = r / size;
        if (q) out.push(style.ones[Number(q)], name);
        r %= size;
    }
    if (r) out.push(style.ones[Number(r)]);
    return out.join(' ');
}

const EN = ['zero', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'];
const TENS = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];
const en99 = (n) => (n < 20 ? EN[n] : TENS[Math.floor(n / 10)] + (n % 10 ? '-' + EN[n % 10] : ''));

/** English words, Indian system (lakh, crore), as on an Indian or Bangladeshi cheque. */
export function enWords(n) {
    n = BigInt(n);
    if (n === 0n) return 'zero';
    const out = [];
    const crore = n / 10000000n;
    if (crore) out.push(enWords(crore), 'crore');
    let r = n % 10000000n;
    for (const [size, name] of [[100000n, 'lakh'], [1000n, 'thousand'], [100n, 'hundred']]) {
        const q = r / size;
        if (q) out.push(en99(Number(q)), name);
        r %= size;
    }
    if (r) out.push(en99(Number(r)));
    return out.join(' ');
}

const cap = (s) => s.replace(/(^|[\s-])([a-z])/g, (m, a, b) => a + b.toUpperCase()).replace(/ And /g, ' and ');

/**
 * Everything the page shows for one input.
 * @param {string} input
 * @param {{ones: string[], lakh: string, currencyEn: string}} style
 */
export function describe(input, style) {
    const p = parse(input);
    if (!p) return null;
    const words = bnWords(p.whole, style);
    const paisa = p.fraction ? Number((p.fraction + '0').slice(0, 2)) : 0;
    const decimals = p.fraction ? ' দশমিক ' + [...p.fraction].map((d) => style.ones[+d]).join(' ') : '';
    const money = `${words} টাকা${paisa ? ' ' + style.ones[paisa] + ' পয়সা' : ''} মাত্র`;
    const moneyEn = cap(`${enWords(p.whole)} ${style.currencyEn}${paisa ? ' and ' + en99(paisa) + ' paisa' : ''} only`);
    const grouped = indianGroups(p.whole.toString()) + (p.fraction ? '.' + p.fraction : '');
    return { words: words + decimals, money, moneyEn, digitsBn: toBengali(grouped), digitsEn: grouped, roundedPaisa: p.fraction.length > 2 };
}
