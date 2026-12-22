// First Lines (/first-lines/): the rules of the daily game, with no page in them, so that node can check them
// (tests/js/first-lines.check.mjs). The page script is first-lines-page.js; the puzzles and the sealing are in
// App\Support\FirstLines.

export const TZ = 'America/New_York';
export const MAX = 5;

/** A title as it is compared: lower case, no accents, "&" as "and", no punctuation, no leading "The", "A" or "An". */
export function norm(s) {
    return String(s ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/&/g, ' and ')
        .replace(/[\u2018\u2019'`]/g, '').replace(/[^a-z0-9]+/g, ' ').trim().replace(/^(the|a|an) (?=\S)/, '');
}

/** Is this guess the answer (its title or one of its other names)? */
export function isAnswer(guess, answer) {
    const g = norm(guess);
    return g !== '' && [answer.title, ...(answer.also ?? [])].some((t) => norm(t) === g);
}

/**
 * The reverse of FirstLines::seal(): base64 → bytes, each moved back by an offset that changes with the puzzle number
 * and the byte's place → JSON. Light obfuscation so the answer is not readable in the page source; not a secret.
 */
export function unseal(sealed, no) {
    const bin = atob(sealed);
    const bytes = new Uint8Array(bin.length);
    for (let i = 0; i < bin.length; i++) bytes[i] = (bin.charCodeAt(i) - ((no * 7 + i * 13 + 41) % 256) + 256) % 256;
    return JSON.parse(new TextDecoder('utf-8').decode(bytes));
}

/** The calendar day in New York at this moment: "2026-12-24". */
export function nyDay(now = new Date()) {
    const p = Object.fromEntries(new Intl.DateTimeFormat('en-US', { timeZone: TZ, year: 'numeric', month: '2-digit', day: '2-digit' }).formatToParts(now).map((x) => [x.type, x.value]));
    return `${p.year}-${p.month}-${p.day}`;
}

/** The puzzle number of a New York day: 1 on the epoch day, one more each day; never below 1. */
export function numberOn(day, epoch) {
    const days = Math.round((Date.parse(day + 'T00:00:00Z') - Date.parse(epoch + 'T00:00:00Z')) / 86400000);
    return Math.max(1, days + 1);
}

export const todayNo = (epoch, now = new Date()) => numberOn(nyDay(now), epoch);

/** Seconds until the next midnight in New York. */
export function secondsToNext(now = new Date()) {
    const p = Object.fromEntries(new Intl.DateTimeFormat('en-US', { timeZone: TZ, hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' }).formatToParts(now).map((x) => [x.type, Number(x.value)]));
    return Math.max(0, 86400 - (p.hour * 3600 + p.minute * 60 + p.second));
}

export const clock = (s) => [Math.floor(s / 3600), Math.floor((s % 3600) / 60), s % 60].map((n) => String(n).padStart(2, '0')).join(':');

/** Where a game stands. guesses: the titles tried, in order ('' = a skip). */
export function standing(guesses, answer, max = MAX) {
    const marks = guesses.slice(0, max).map((g) => (g === '' ? 'skip' : isAnswer(g, answer) ? 'hit' : 'miss'));
    const at = marks.indexOf('hit');
    const used = at >= 0 ? at + 1 : marks.length;
    return { marks: marks.slice(0, used), won: at >= 0, done: at >= 0 || marks.length >= max, used, clues: Math.min(at >= 0 ? at : marks.length, 4) };
}

/** The result as a row of squares: a red one for each miss, a white one for a skip, a green one for the hit. Never the answer. */
export const squares = (marks) => marks.map((m) => (m === 'hit' ? '🟩' : m === 'skip' ? '⬜' : '🟥')).join('');

export const shareText = (no, marks, url) => `First Lines #${no} ${squares(marks)}\n${url}`;

/** The titles to offer for what has been typed: those that start with it first, then those that contain it. */
export function suggest(query, titles, limit = 8) {
    const q = norm(query);
    if (!q) return [];
    const starts = [], has = [];
    for (const t of titles) {
        const n = norm(t);
        if (n.startsWith(q) || n.split(' ').some((w) => w.startsWith(q))) starts.push(t);
        else if (n.includes(q)) has.push(t);
    }
    return [...starts, ...has].slice(0, limit);
}

/** The title on the list that a typed guess means, or null (a guess must be a title the list knows). */
export function known(guess, titles, answer) {
    const g = norm(guess);
    if (!g) return null;
    const t = titles.find((x) => norm(x) === g);
    return t ?? (answer && isAnswer(guess, answer) ? answer.title : null);
}

export const emptyStats = () => ({ played: 0, won: 0, streak: 0, best: 0, last: 0, dist: [0, 0, 0, 0, 0, 0] });

/**
 * The statistics after one more day's puzzle. A streak grows when yesterday's puzzle was solved too, starts again at 1
 * after a gap, and ends with a puzzle that was not solved. used: guesses taken (1–5).
 */
export function addResult(stats, no, won, used) {
    const s = { ...emptyStats(), ...stats, dist: [...(stats?.dist ?? emptyStats().dist)] };
    while (s.dist.length < 6) s.dist.push(0);
    s.played += 1;
    if (won) {
        s.won += 1;
        s.streak = s.last === no - 1 && s.streak > 0 ? s.streak + 1 : 1;
        s.best = Math.max(s.best, s.streak);
        s.last = no;
        s.dist[Math.min(Math.max(used, 1), 5) - 1] += 1;
    } else {
        s.streak = 0;
        s.dist[5] += 1;
    }
    return s;
}

/** A streak shown today is still alive only if the last solved puzzle is today's or yesterday's. */
export const liveStreak = (stats, todayNumber) => (stats.last >= todayNumber - 1 ? stats.streak : 0);

/** "62% of players got it in 3 or fewer", from the totals [n1..n5, missed]; null below the threshold or without totals. */
export function crowdLine(counts, total, won, used) {
    if (!Array.isArray(counts) || !total) return null;
    const pct = (n) => Math.round((n / total) * 100);
    if (!won) return `${pct(counts.slice(0, 5).reduce((a, b) => a + b, 0))}% of players solved this one.`;
    const upTo = counts.slice(0, used).reduce((a, b) => a + b, 0);
    return used === 1 ? `${pct(upTo)}% of players got it on the first guess.` : `${pct(upTo)}% of players got it in ${used} or fewer.`;
}
