// D485: the list pages' find box forgives a simple misspelling ("traceing", "colouring", "calender"). A word matches a
// card when the card's words hold it as typed; else when they hold its usual spelling (ALIASES); else when they hold
// its stem (the word without a plural or "-ing" ending and a silent "e": traceing → trac, which is in "tracing").
// Kept apart from list-filter.js so it can be checked without a browser (tests/js/find-words.check.mjs).
export const ALIASES = {
    colour: 'color', colouring: 'coloring', colours: 'color', calender: 'calendar', calenders: 'calendar', alfabet: 'alphabet', alphabets: 'alphabet',
    maths: 'math', mathematics: 'math', kindergarden: 'kindergarten', xmas: 'christmas', chrismas: 'christmas', haloween: 'halloween', bday: 'birthday',
    multiplcation: 'multiplication', timetable: 'times table',
};

/** The stem of an English word: lower case, no plural or -ing/-ed ending, no silent "e". Short words are left whole. */
export function stem(word) {
    let w = String(word).toLowerCase();
    if (w.length < 5) return w;
    w = w.replace(/(?:ing|ed|es|s)$/, '');
    w = w.replace(/e$/, '');
    return w.length >= 4 ? w : String(word).toLowerCase();
}

/** Does the card's text (lower case) hold this word, as typed, in its usual spelling, or by its stem? */
export function holds(hay, word) {
    const w = String(word).toLowerCase();
    if (w === '' || hay.includes(w)) return true;
    if (ALIASES[w] && hay.includes(ALIASES[w])) return true;
    const s = stem(w);
    return s !== w && hay.includes(s);
}
