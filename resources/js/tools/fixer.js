// D378: Bengali text broken by copying from a PDF, put right. Pure functions (tests/js/tools.check.mjs).
// Many PDFs keep letters in the order they are drawn, not the order they are written, so a copy gives
// "িক" for কি, "েকা" for কো. A pre-base sign (ি ে ৈ) can never follow a space, a vowel letter or another
// vowel sign in real text, so a word with one in such a place is in drawn order; when a paragraph has
// several such words, all its pre-base signs are moved after their consonant cluster. Nothing else is guessed.
// Characters are written as \u codes: several are invisible.

const C = '[ক-হৎড়ঢ়য়]';   // consonants, ৎ, ড় ঢ় য়
const CLUSTER = new RegExp(`^${C}়?(?:্[‌‍]?${C}়?)*`);
const PRE = /[িেৈ]/;
const AFTER_OK = new RegExp(`${C}|়`);
// signs that hang on the letter before; not ি ে ৈ, which start a word in drawn order
const MARK = '[ঁ-ঃ়াী-ৄো-্ৗ]';
const ODD_SPACE = /[  -   　]/g;
const WORD = /[^\s।॥,;:!?"“”‘’'()[\]{}—–-]+/g;

/** Is this word in drawn order (a pre-base sign where it cannot be)? */
export function drawnOrder(word) {
    for (let i = 0; i < word.length; i++) {
        if (PRE.test(word[i]) && (i === 0 || !AFTER_OK.test(word[i - 1]))) return true;
    }
    return false;
}

/** Move each pre-base sign after the consonant cluster that follows it. */
export function reorder(word) {
    let out = '';
    let moved = 0;
    for (let i = 0; i < word.length; i++) {
        const ch = word[i];
        if (PRE.test(ch)) {
            const m = word.slice(i + 1).match(CLUSTER);
            if (m) { out += m[0] + ch; i += m[0].length; moved++; continue; }
        }
        out += ch;
    }
    return { word: out, moved };
}

const count = (s, re) => (s.match(re) || []).length;

/**
 * @param {string} text
 * @param {{order?: boolean, spaces?: boolean, lines?: boolean, invisible?: boolean, dari?: boolean}} opt
 * @returns {{text: string, fixed: Record<string, number>, unknown: number}}
 */
export function fix(text, opt = {}) {
    const o = { order: true, spaces: true, lines: true, invisible: true, dari: true, ...opt };
    const fixed = { order: 0, joined: 0, spaces: 0, lines: 0, invisible: 0, dari: 0 };
    let s = text.replace(/\r\n?/g, '\n');
    if (o.invisible) {
        // soft hyphen, zero-width space, word joiner, BOM; odd spaces; ZWNJ/ZWJ after a হসন্ত (not খণ্ড-ত: ত্‌)
        fixed.invisible = count(s, /[­​⁠﻿]/g) + count(s, ODD_SPACE) + count(s, /[^ত]্[‌‍]/g);
        s = s.replace(/[­​⁠﻿]/g, '').replace(ODD_SPACE, ' ').replace(/([^ত]্)[‌‍]/g, '$1');
    }
    if (o.spaces) {
        const re = new RegExp(`([ঀ-৿]) +(${MARK})`, 'g');
        // a ি ে ৈ cut off after its letter: not followed by a consonant, so it cannot start the next word
        const re2 = new RegExp(`(${C}\u09BC?) +([\u09BF\u09C7\u09C8])(?!\u09BC?${C})`, 'g');
        fixed.spaces = count(s, re) + count(s, re2);
        s = s.replace(re, '$1$2').replace(re2, '$1$2');
    }
    if (o.order) {
        // in drawn order "করি" comes as "কির", which looks like a real word on its own: decide per paragraph
        s = s.split(/(\n[ \t]*\n)/).map((para) => {
            const words = para.match(WORD) || [];
            const withPre = words.filter((w) => PRE.test(w)).length;
            const drawn = words.filter(drawnOrder).length;
            const all = drawn >= 2 && drawn / Math.max(withPre, 1) >= 0.3;
            return para.replace(WORD, (w) => {
                if (!(drawnOrder(w) || (all && PRE.test(w)))) return w;
                const r = reorder(w);
                fixed.order += r.moved;
                return r.word;
            });
        }).join('');
    }
    // ে + া = ো, ে + ৗ = ৌ (two pieces from drawn-order PDFs and some old keyboards)
    fixed.joined = count(s, /ে[াৗ]/g);
    s = s.replace(/ো/g, 'ো').replace(/ৌ/g, 'ৌ');
    if (o.dari) {
        // "শেষ |" or "শেষ ।" → "শেষ।"
        const re = /([ঀ-৿]) *[|।](?=\s|$)/g;
        fixed.dari = count(s, /[ঀ-৿](?: +[|।]|\|)(?=\s|$)/g);
        s = s.replace(re, '$1।');
    }
    if (o.lines) {
        // a line that does not end a sentence runs on into the next (a PDF ends every printed line)
        s = s.split(/\n[ \t]*\n/).map((p) => p.replace(/([^।?!:"”’\n])[ \t]*\n[ \t]*(?=\S)/g, (m, a) => { fixed.lines++; return a + ' '; })).join('\n\n');
    }
    s = s.split('\n').map((l) => l.replace(/[ \t]{2,}/g, ' ').trim()).join('\n').replace(/\n{3,}/g, '\n\n');
    // private-use characters: letters the PDF never gave as text
    return { text: s, fixed, unknown: count(s, /[-]/g) };
}
