// D377: the typing speed test's arithmetic, kept apart from the page so node can test it (tests/js/tools.check.mjs).
// A word counts as right only when it matches the passage letter for letter (punctuation too); a keyboard's
// ZWJ/ZWNJ, decomposed য়/ড়/ঢ় and a | typed for the দাঁড়ি do not count against the reader.

export const norm = (w) => w.normalize('NFC').replace(/[‌‍]/g, '').replace(/\|/g, '।');

/** Does text written in Bijoy (ANSI) look like what we have: Latin letters and no Bengali at all? */
export const looksAnsi = (s) => /[A-Za-z]/.test(s) && !/[ঀ-৿]/.test(s);

/**
 * Compare what was typed (already Bengali) with the passage.
 * @param {string[]} target passage words
 * @param {string} typed
 * @returns {{done: number, right: number, wrong: {at: number, want: string, got: string}[], current: number, currentOk: boolean, finished: boolean}}
 */
export function score(target, typed) {
    const open = typed !== '' && !/\s$/.test(typed);   // the last word is still being typed
    const words = typed.split(/\s+/).filter((w) => w !== '');
    const doneWords = open ? words.slice(0, -1) : words;
    const current = open ? (words[words.length - 1] ?? '') : '';
    const wrong = [];
    let right = 0;
    doneWords.forEach((w, i) => {
        if (i < target.length && norm(w) === norm(target[i])) right++;
        else wrong.push({ at: i, want: target[i] ?? '', got: w });
    });
    const at = doneWords.length;
    const want = norm(target[at] ?? '');
    const currentOk = norm(current) === '' || want.startsWith(norm(current));
    // the last word of the passage needs no space after it
    const finished = at >= target.length || (at === target.length - 1 && norm(current) === want);
    if (finished && at === target.length - 1) right++;
    return { done: finished && at === target.length - 1 ? at + 1 : at, right, wrong, current: at, currentOk, finished };
}

/** Words a minute (right words only) and accuracy in per cent. */
export function speed(result, seconds) {
    const minutes = Math.max(seconds, 1) / 60;
    return { wpm: Math.round(result.right / minutes), accuracy: result.done ? Math.round((result.right / result.done) * 100) : 100 };
}
