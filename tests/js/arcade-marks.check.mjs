// 2026-12-25: the script of resources/views/arcade/marks.blade.php (given as a file: the script's text as a page
// printed it) run against made-up browsers: who is a returning player, who played before the opening, what was
// finished today. Also the search folding of App\Support\Arcade (FOLD_JS) on a list of words (argv[3], JSON).
// Prints one JSON object; ArcadeUxFixTest reads it.
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

const code = readFileSync(process.argv[2], 'utf8');
const words = JSON.parse(readFileSync(process.argv[3], 'utf8'));
const store = (items) => {
    const m = new Map(Object.entries(items).map(([k, v]) => [k, typeof v === 'string' ? v : JSON.stringify(v)]));
    return { getItem: (k) => (m.has(k) ? m.get(k) : null), setItem: (k, v) => { m.set(k, String(v)); }, key: (i) => [...m.keys()][i] ?? null, get length() { return m.size; }, dump: () => Object.fromEntries(m) };
};
const run = (items) => {
    const localStorage = store(items), window = { localStorage };
    vm.runInNewContext(code, { window, localStorage, Date, JSON, Object });
    return { ...window.hpArc, log: JSON.parse(localStorage.getItem('hp.arc') || '{}').log || null, sticky: localStorage.getItem('hp.arc.before') };
};
const today = words.today, before = words.before, ms = (d) => Date.parse(d + 'T10:00:00+05:30');
const out = {
    // a first visit to অক্ষর সাজাও after the opening: the page wrote its store, nothing was played
    newcomer: run({ 'hp-khela': { day: { date: today, i: 0, results: [], hinted: false, start: ms(today), end: null } } }),
    nothing: run({}),
    // first played after the opening: a player, not a returning one
    newPlayer: run({ 'hp-khela': { day: { date: today, i: 2, results: ['g', 'g'], start: ms(today), end: null } } }),
    // played only ধাঁধা before the opening (a streak whose last day is older)
    riddleOnly: run({ 'hp-dhadha': { day: { date: before, i: 1, results: ['g'], start: ms(before), end: ms(before) }, streak: { n: 3, last: before, best: 3 } } }),
    // played only বানান যাচাই before the opening (a choice game: no date in the store when the day was the id's)
    choiceOnly: run({ 'hp-c-banan': { day: { id: before, i: 4, results: ['g', 'r', 'g', 'g'], picked: [], start: ms(before), end: ms(before), sent: false } } }),
    // an older store whose day was already replaced by today's, but the mark from an earlier page is kept
    remembered: run({ 'hp.arc.before': '1', 'hp-jobdo': { date: today, fill: {}, hints: 0, start: ms(today), end: null } }),
    // a crossword opened before the opening and never touched: not a player
    openedOnly: run({ 'hp-jobdo': { date: before, fill: {}, hints: 0, start: ms(before), end: null, gaveUp: false, sent: false } }),
    // today's older games finished by a guest
    doneToday: run({
        'hp-khela': { day: { date: today, i: 5, results: ['g', 'g', 'g', 'r', 'g'], start: ms(today), end: ms(today) }, streak: { n: 1, last: today, best: 1 } },
        'hp-dhadha2': { day: { date: today, i: 1, results: ['g'], start: ms(today), end: ms(today) } },
        'hp-jobdo-easy': { date: today, fill: { '0,0': 'ক' }, hints: 0, start: ms(today), end: ms(today) },
        'hp-jal': { date: today, start: ms(today), found: ['কল'], ended: true, used: 1000 },
        'hp-c-ekshobde': { day: { id: today, i: 5, results: ['g'], start: ms(today), end: ms(today) } },
        'hp-probad': { day: { date: today, i: 2, results: ['g', 'g'], start: ms(today), end: null } },          // begun, not finished
        'hp-c-banan-practice': { day: { id: 'p1', i: 4, results: ['g'], start: ms(today), end: ms(today) } },   // practice does not count
        'hp.arc': { sound: 1, log: { date: today, games: { 'aam-kuro': { n: 2 } } } },
    }),
    firstLines: run({ 'hp.firstlines': { games: { 3: { g: ['x'] } }, stats: { played: 1, won: 1, streak: 1, best: 1, last: 3 } } }),
    broken: run({ 'hp-khela': '{not json', 'hp-jal': 'null', 'hp-dhadha': '7' }),
};
const fold = vm.runInNewContext('(' + words.foldJs + ')');
out.folded = words.list.map((w) => fold(w));
process.stdout.write(JSON.stringify(out));
