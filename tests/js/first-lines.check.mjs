// First Lines (/first-lines/): the game's rules (resources/js/tools/first-lines.js). Run: node tests/js/first-lines.check.mjs → prints "ok".
// With a file as argument (JSON written by tests/Feature/FirstLinesTest.php: what PHP sealed and worked out), it also
// checks that the page script reads the server's sealing and agrees with the server on each day's puzzle number.
import { readFileSync } from 'node:fs';
import * as R from '../../resources/js/tools/first-lines.js';

const bad = [];
const ok = (cond, what) => { if (!cond) bad.push(what); };
const eq = (a, b, what = '') => ok(JSON.stringify(a) === JSON.stringify(b), `${what} ${JSON.stringify(a)} ≠ ${JSON.stringify(b)}`);

// ---------- a guess matches whatever the case, the punctuation or a leading "The" ----------
eq(R.norm('The Great Gatsby'), 'great gatsby');
eq(R.norm('  the GREAT gatsby!! '), 'great gatsby');
eq(R.norm("Alice's Adventures in Wonderland"), 'alices adventures in wonderland');
eq(R.norm('Alice’s Adventures in Wonderland'), 'alices adventures in wonderland', 'curly apostrophe');
eq(R.norm('Les Misérables'), 'les miserables', 'accents');
eq(R.norm('Moby-Dick'), R.norm('moby dick'));
eq(R.norm('Winnie-the-Pooh'), 'winnie the pooh', 'a "the" inside stays');
eq(R.norm('A Tale of Two Cities'), 'tale of two cities');
eq(R.norm('Emma'), 'emma');
eq(R.norm('The'), 'the', 'a bare article is not emptied');
const gatsby = { title: 'The Great Gatsby', also: [] };
ok(R.isAnswer('great gatsby', gatsby), 'no The, lower case');
ok(R.isAnswer('THE GREAT GATSBY.', gatsby), 'capitals and a full stop');
ok(!R.isAnswer('The Great Gatsb', gatsby), 'a part of the title is not the title');
ok(!R.isAnswer('', gatsby) && !R.isAnswer('   ', gatsby), 'nothing typed is never right');
const jekyll = { title: 'Strange Case of Dr Jekyll and Mr Hyde', also: ['Dr. Jekyll and Mr. Hyde', 'Jekyll and Hyde'] };
ok(R.isAnswer('the strange case of dr. jekyll and mr. hyde', jekyll) && R.isAnswer('Jekyll & Hyde', jekyll), 'other names, & for and');
ok(!R.isAnswer('The Prince', { title: 'The Prince and the Pauper' }), 'The Prince is another book');

// ---------- the day and its number (New York time) ----------
eq(R.nyDay(new Date('2026-12-25T04:59:59Z')), '2026-12-24', 'one second before midnight in New York (EST)');
eq(R.nyDay(new Date('2026-12-25T05:00:00Z')), '2026-12-25', 'midnight in New York');
eq(R.nyDay(new Date('2027-07-04T03:59:59Z')), '2027-07-03', 'summer time: midnight is 04:00 UTC');
eq(R.nyDay(new Date('2027-07-04T04:00:00Z')), '2027-07-04');
eq(R.numberOn('2026-12-22', '2026-12-22'), 1);
eq(R.numberOn('2026-12-25', '2026-12-22'), 4);
eq(R.numberOn('2027-03-14', '2026-12-22'), 83, 'across the change to summer time: still one a day');
eq(R.numberOn('2027-03-15', '2026-12-22'), 84);
eq(R.numberOn('2026-12-01', '2026-12-22'), 1, 'never below 1');
eq(R.todayNo('2026-12-22', new Date('2026-12-25T04:59:59Z')), 3);
eq(R.todayNo('2026-12-22', new Date('2026-12-25T05:00:00Z')), 4);
eq(R.secondsToNext(new Date('2026-12-25T04:59:30Z')), 30);
eq(R.secondsToNext(new Date('2026-12-25T05:00:00Z')), 86400);
eq(R.clock(3661), '01:01:01'); eq(R.clock(0), '00:00:00');

// ---------- a game ----------
const s0 = R.standing([], gatsby);
eq([s0.done, s0.won, s0.used, s0.clues], [false, false, 0, 0], 'nothing yet');
const s3 = R.standing(['Emma', '', 'the great gatsby'], gatsby);
eq(s3.marks, ['miss', 'skip', 'hit']); eq([s3.done, s3.won, s3.used], [true, true, 3], 'won on the third');
eq(R.standing(['Emma', 'Ulysses'], gatsby).clues, 2, 'a clue for each miss');
eq(R.standing(['a', 'b', 'c', 'd'], gatsby).clues, 4); eq(R.standing(['a', 'b', 'c', 'd'], gatsby).done, false);
const lost = R.standing(['a', 'b', 'c', 'd', 'e'], gatsby);
eq([lost.done, lost.won, lost.used, lost.clues], [true, false, 5, 4], 'lost after five');
eq(R.standing(['The Great Gatsby', 'Emma'], gatsby).marks, ['hit'], 'nothing counts after the hit');
eq(R.standing(['a', 'b', 'c', 'd', 'e', 'The Great Gatsby'], gatsby).won, false, 'a sixth guess does not exist');

// ---------- the result to share: squares and the address, never the answer ----------
eq(R.squares(['miss', 'miss', 'hit']), '🟥🟥🟩');
eq(R.shareText(12, ['miss', 'miss', 'hit'], 'https://hatpakha.com/first-lines/'), 'First Lines #12 🟥🟥🟩\nhttps://hatpakha.com/first-lines/');
eq(R.shareText(3, lost.marks, 'https://x/first-lines/'), 'First Lines #3 🟥🟥🟥🟥🟥\nhttps://x/first-lines/');
eq(R.squares(['skip', 'hit']), '⬜🟩');
ok(!R.shareText(12, s3.marks, 'u').toLowerCase().includes('gatsby'), 'no title in the share text');

// ---------- suggestions ----------
const titles = ['Emma', 'The Great Gatsby', 'Great Expectations', 'The Secret Garden', 'A Tale of Two Cities', 'The Tale of Peter Rabbit', "Alice's Adventures in Wonderland"];
eq(R.suggest('gre', titles), ['The Great Gatsby', 'Great Expectations'], 'the leading The is ignored');
eq(R.suggest('tale', titles), ['A Tale of Two Cities', 'The Tale of Peter Rabbit']);
eq(R.suggest('rabbit', titles), ['The Tale of Peter Rabbit'], 'a later word');
eq(R.suggest('', titles), []); eq(R.suggest('zzz', titles), []);
eq(R.suggest('e', titles, 2).length, 2, 'never more than asked');
eq(R.known('the great gatsby', titles, null), 'The Great Gatsby', 'typed in full without picking');
eq(R.known('alices adventures in wonderland', titles, null), "Alice's Adventures in Wonderland");
eq(R.known('Some Other Book', titles, null), null, 'a guess must be a title on the list');
eq(R.known('Jekyll and Hyde', titles, jekyll), jekyll.title, "the answer's other names count too");

// ---------- streak and statistics ----------
let st = R.emptyStats();
st = R.addResult(st, 10, true, 3);
eq([st.played, st.won, st.streak, st.best, st.last, st.dist], [1, 1, 1, 1, 10, [0, 0, 1, 0, 0, 0]], 'first win');
st = R.addResult(st, 11, true, 1);
eq([st.streak, st.best, st.dist], [2, 2, [1, 0, 1, 0, 0, 0]], 'the next day: the streak grows');
st = R.addResult(st, 13, true, 5);
eq([st.streak, st.best], [1, 2], 'a day missed: the streak starts again, the best stays');
st = R.addResult(st, 14, false, 5);
eq([st.played, st.won, st.streak, st.best, st.dist], [4, 3, 0, 2, [1, 0, 1, 0, 1, 1]], 'a loss ends the streak');
st = R.addResult(st, 15, true, 2);
eq(st.streak, 1, 'after a loss a win starts at 1');
eq(R.liveStreak(st, 15), 1); eq(R.liveStreak(st, 16), 1, 'still alive the next day, before playing'); eq(R.liveStreak(st, 17), 0, 'a day skipped: shown as 0');
eq(R.addResult(undefined, 1, true, 1).won, 1, 'no saved statistics');

// ---------- how other players did ----------
eq(R.crowdLine([2, 5, 8, 3, 1, 1], 20, true, 3), '75% of players got it in 3 or fewer.');
eq(R.crowdLine([2, 5, 8, 3, 1, 1], 20, true, 1), '10% of players got it on the first guess.');
eq(R.crowdLine([2, 5, 8, 3, 1, 1], 20, false, 5), '95% of players solved this one.');
eq(R.crowdLine(undefined, 0, true, 3), null, 'nothing below the threshold');

// ---------- the sealing: what PHP wrote, the page reads; and the two agree on the day's number ----------
if (process.argv[2]) {
    const f = JSON.parse(readFileSync(process.argv[2], 'utf8'));
    for (const s of f.sealed) eq(R.unseal(s.seal, s.no), s.answer, `unseal No. ${s.no}`);
    for (const d of f.days) eq(R.todayNo(f.epoch, new Date(d.at)), d.no, `the number at ${d.at}`);
    ok(f.sealed.length > 0 && f.days.length > 0, 'the file had something to check');
}

if (bad.length) { console.error(bad.join('\n')); process.exit(1); }
console.log('ok');
