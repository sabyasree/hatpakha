// D376: count Bengali (and English) writing the way a writer needs it: words, letters as they look (ক্ষ is one),
// characters with and without spaces, sentences (। ? !), lines and paragraphs, and the words used most.

const graphemes = (s) => {
    if (typeof Intl !== 'undefined' && Intl.Segmenter) return [...new Intl.Segmenter('bn', { granularity: 'grapheme' }).segment(s)].length;
    return Array.from(s).length;
};

/** Words: anything between spaces that has a letter or a digit in it (a lone – or । is not a word). */
export const wordList = (s) => s.split(/[\s​]+/).filter((w) => /[\p{L}\p{N}\p{M}]/u.test(w));

export function count(text) {
    const s = text.normalize('NFC');
    const words = wordList(s);
    const letters = s.replace(/\s+/g, '');
    const sentences = s.split(/[।?!]+|\.(?=\s|$)/).filter((x) => /[\p{L}\p{N}]/u.test(x)).length;
    const lines = s.split(/\n/).filter((l) => l.trim()).length;
    const paragraphs = s.split(/\n\s*\n/).filter((p) => p.trim()).length;
    return {
        words: words.length,
        graphemes: graphemes(letters),
        chars: Array.from(s).length,
        charsNoSpace: Array.from(letters).length,
        sentences,
        lines,
        paragraphs,
    };
}

/** The words used most (two letters or more, used at least twice), so a writer can spot a repeated word. */
export function frequent(text, limit = 10) {
    const tally = new Map();
    for (const raw of wordList(text.normalize('NFC'))) {
        const w = raw.replace(/^[^\p{L}\p{N}]+|[^\p{L}\p{N}\p{M}]+$/gu, '').toLowerCase();
        if (graphemes(w) < 2) continue;
        tally.set(w, (tally.get(w) || 0) + 1);
    }
    return [...tally].filter(([, n]) => n > 1).sort((a, b) => b[1] - a[1] || a[0].localeCompare(b[0], 'bn')).slice(0, limit);
}
