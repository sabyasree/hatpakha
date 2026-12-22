// Activity packs: the rules in resources/js/tools/pack.js. Run: node tests/js/pack.check.mjs <packs.json> <pictures.json> → prints "ok".
// The promises: every maze has one way in, one way out and a way through, at every size; a scrambled word is the same
// letters in another order; the code reads back to the message; every color-by-number picture is a sound grid.
// <packs.json> (optional) is the packs' own data as the server sends it: [{ slug, words, scramble, messages, picture }, ...].
import fs from 'node:fs';
import { MAZE_SIZES, makeMaze, makeMazes, solveMaze, mazeWalls, open, scramble, makeKey, encode, decode, pictureFaults, SIGNS } from '../../resources/js/tools/pack.js';
import { rng, makePuzzle, parseWords } from '../../resources/js/tools/word-search.js';

const bad = [];
const ok = (cond, what) => { if (!cond) bad.push(what); };
const eq = (a, b, what = '') => ok(JSON.stringify(a) === JSON.stringify(b), `${what} ${JSON.stringify(a)} ≠ ${JSON.stringify(b)}`);

// ---------- the maze ----------
eq(MAZE_SIZES, { easy: [8, 10], medium: [14, 18], hard: [22, 28] }, 'sizes');
for (const [level, [cols, rows]] of Object.entries(MAZE_SIZES)) {
    for (let seed = 1; seed <= 60; seed++) {
        const m = makeMaze(cols, rows, rng(seed * 7919));
        const label = `${level} maze, seed ${seed}:`;
        eq([m.cols, m.rows], [cols, rows], label + ' size');
        // exactly one way between any two squares: squares - 1 openings, and every square reached
        const openings = m.east.flat().filter(Boolean).length + m.south.flat().filter(Boolean).length;
        eq(openings, cols * rows - 1, label + ' openings');
        ok(m.east.every((r) => r[cols - 1] === false) && m.south[rows - 1].every((v) => v === false), label + ' no opening through the right or bottom wall');
        const seen = new Set(['0,0']);
        const todo = [[0, 0]];
        while (todo.length) {
            const at = todo.pop();
            for (const n of [[at[0] - 1, at[1]], [at[0] + 1, at[1]], [at[0], at[1] - 1], [at[0], at[1] + 1]]) {
                if (open(m, at, n) && !seen.has(n.join())) { seen.add(n.join()); todo.push(n); }
            }
        }
        eq(seen.size, cols * rows, label + ' every square can be reached');
        // the way through: from the entry to the exit, each step through an opening, no square twice
        const path = solveMaze(m);
        ok(path.length >= cols + rows - 1, label + ' has a way through');
        eq(path[0], m.entry, label + ' starts at the entry');
        eq(path[path.length - 1], m.exit, label + ' ends at the exit');
        ok(path.every((p, i) => i === 0 || open(m, path[i - 1], p)), label + ' every step goes through an opening');
        eq(new Set(path.map((p) => p.join())).size, path.length, label + ' no square twice');
        // the outside wall: whole, but for one square at the top (the way in) and one at the bottom (the way out)
        const walls = mazeWalls(m);
        const top = walls.filter(([, y1, , y2]) => y1 === 0 && y2 === 0).length;
        const bottom = walls.filter(([, y1, , y2]) => y1 === rows && y2 === rows).length;
        const left = walls.filter(([x1, , x2]) => x1 === 0 && x2 === 0).length;
        const right = walls.filter(([x1, , x2]) => x1 === cols && x2 === cols).length;
        eq([top, bottom, left, right], [cols - 1, cols - 1, rows, rows], label + ' one way in and one way out');
        eq([m.entry, m.exit], [[0, 0], [rows - 1, cols - 1]], label + ' the way in is top left, the way out bottom right');
        // inside walls + openings = every inside edge
        eq(walls.length - top - bottom - left - right + openings, (cols - 1) * rows + (rows - 1) * cols, label + ' every inside edge is a wall or an opening');
        ok(walls.every(([x1, y1, x2, y2]) => Math.abs(x2 - x1) + Math.abs(y2 - y1) === 1), label + ' walls are one square long');
    }
}
// the same seed gives the same maze; another seed another one
eq(makeMaze(8, 10, rng(5)), makeMaze(8, 10, rng(5)), 'same seed');
ok(JSON.stringify(makeMaze(8, 10, rng(5))) !== JSON.stringify(makeMaze(8, 10, rng(6))), 'another seed, another maze');

// ---------- several mazes in one print (/printable-mazes/): N mazes are all different, each sound ----------
for (const [level, [cols, rows]] of Object.entries(MAZE_SIZES)) {
    for (let seed = 1; seed <= 40; seed++) {
        for (let n = 1; n <= 6; n++) {
            const list = makeMazes(n, cols, rows, seed * 104729, rng);
            const label = `${n} ${level} mazes, seed ${seed}:`;
            eq(list.length, n, label + ' as many as asked for');
            eq(new Set(list.map((m) => JSON.stringify([m.east, m.south]))).size, n, label + ' no two alike');
            ok(list.every((m) => m.cols === cols && m.rows === rows && solveMaze(m).length >= cols + rows - 1), label + ' each has its size and a way through');
            // and their ways through differ too, so two children cannot share an answer
            if (level !== 'easy') eq(new Set(list.map((m) => JSON.stringify(solveMaze(m)))).size, n, label + ' no two ways through alike');
        }
    }
}
eq(makeMazes(3, 8, 10, 77, rng), makeMazes(3, 8, 10, 77, rng), 'the same seed gives the same mazes');
// even from a generator that repeats itself, no maze comes twice
{
    let calls = 0;
    const stuck = (seed) => rng(calls++ < 3 ? 1 : seed);
    eq(new Set(makeMazes(4, 8, 10, 5, stuck).map((m) => JSON.stringify([m.east, m.south]))).size, 4, 'a repeated maze is made again');
}

// ---------- the scramble ----------
const sorted = (w) => [...w].sort().join('');
for (const w of ['HEART', 'PIE', 'ON', 'BOOKKEEPER', 'SHAMROCK', 'EGG', 'MOM', 'NOON']) {
    for (let seed = 1; seed <= 200; seed++) {
        const s = scramble(w, rng(seed));
        ok(s !== w, `${w} came back unmixed (seed ${seed})`);
        eq(sorted(s), sorted(w), `${w} → ${s}: the same letters`);
    }
}
eq(scramble('AA', rng(1)), null, 'a word of one letter repeated cannot be mixed');
eq(scramble('A', rng(1)), null, 'nor a single letter');

// ---------- the code ----------
eq(SIGNS, 26, 'one sign for each letter');
for (let seed = 1; seed <= 100; seed++) {
    const key = makeKey(rng(seed));
    eq(key.slice().sort((a, b) => a - b), [...Array(26).keys()], 'the key uses each sign once');
    for (const msg of ['KIND WORDS MAKE A FRIEND SMILE', 'THE QUICK BROWN FOX JUMPS OVER THE LAZY DOG', 'WE DID IT!', "DON'T STOP"]) {
        const coded = encode(msg, key);
        eq(decode(coded, key), msg, 'reads back');
        ok(coded.flat().filter((t) => typeof t === 'number').length === msg.replace(/[^A-Z]/g, '').length, 'every letter became a sign');
    }
}
eq(encode('ab  c', [...Array(26).keys()]), [[0, 1], [2]], 'small letters and extra spaces');

// ---------- the pictures ----------
eq(pictureFaults(['112', '221'], { 1: 'red', 2: 'pink' }), [], 'a sound picture');
ok(pictureFaults(['112', '22'], { 1: 'red', 2: 'pink' }).length === 1, 'a short row is found');
ok(pictureFaults(['113'], { 1: 'red' }).some((f) => f.includes('3')), 'a digit the key does not name is found');
ok(pictureFaults(['11'], { 1: 'red', 2: 'pink' }).some((f) => f.includes('never')), 'a color never used is found');
ok(pictureFaults(['1a'], { 1: 'red' }).length > 0, 'a letter is found');

// ---------- every pack's own data ----------
if (process.argv[2]) {
    const packs = JSON.parse(fs.readFileSync(process.argv[2], 'utf8'));
    ok(packs.length >= 16, 'all the packs were sent');
    for (const p of packs) {
        if (p.picture) {
            eq(pictureFaults(p.picture.rows, p.picture.key), [], `${p.slug} picture`);
            ok(p.picture.rows.length >= 12 && p.picture.rows.length <= 26 && p.picture.rows[0].length >= 16 && p.picture.rows[0].length <= 26, `${p.slug} picture size`);
        }
        for (const w of p.scramble) {
            const s = scramble(w, rng(99));
            ok(s && s !== w && sorted(s) === sorted(w), `${p.slug} scramble ${w}`);
        }
        for (const msg of p.messages) eq(decode(encode(msg, makeKey(rng(3))), makeKey(rng(3))), msg, `${p.slug} message`);
        // the word search: at each level the page's own choice of words fits the grid (the levels of resources/js/tools/pack-page.js)
        for (const [level, size, count, longest] of [['easy', 11, 8, 8], ['medium', 13, 12, 11], ['hard', 15, 16, 15]]) {
            const list = p.words.filter((w) => w.length <= longest).slice(0, count);
            eq(list.length, count, `${p.slug} ${level}: enough words short enough`);
            for (let seed = 1; seed <= 12; seed++) {
                const puz = makePuzzle({ words: parseWords(list.join('\n'), size).words, size, level, seed });
                eq(puz.missing.length, 0, `${p.slug} ${level} seed ${seed}: every word placed`);
            }
        }
    }
}

// ---------- every color-by-number picture of /color-by-number/ (the packs' and the page's own) ----------
// <pictures.json> (optional, after <packs.json>): [{ id, title, key, rows }, ...]
if (process.argv[3]) {
    const pics = JSON.parse(fs.readFileSync(process.argv[3], 'utf8'));
    ok(pics.length >= 24, 'all the pictures were sent');
    eq(new Set(pics.map((p) => p.id)).size, pics.length, 'every picture has its own id');
    for (const p of pics) {
        eq(pictureFaults(p.rows, p.key), [], `${p.id} picture`);
        ok(p.rows.length >= 12 && p.rows.length <= 26 && p.rows[0].length >= 16 && p.rows[0].length <= 26, `${p.id} picture size`);
        ok(Object.keys(p.key).length >= 2 && Object.keys(p.key).length <= 8, `${p.id}: 2 to 8 colors`);
        ok(Object.values(p.key).filter((c) => c === 'white').length <= 1, `${p.id}: white at most once`);
        // a picture, not a blank page: no single color fills more than nine squares in ten
        const all = p.rows.join('');
        ok(Object.keys(p.key).every((d) => all.split(d).length - 1 <= all.length * 0.9), `${p.id}: one color fills the sheet`);
    }
}

console.log(bad.length ? bad.slice(0, 30).join('\n') : 'ok');
process.exit(bad.length ? 1 : 0);
