// ষোলো গুটি (resources/js/arcade/games/sholo-guti.js), D499. Run: node tests/js/sholo-guti.check.mjs → "ok".
// The levels are set by play. A simple beginner (takes the most pieces a move can take, else moves anywhere) plays the
// computer on both boards, turn about for the first move: on সহজ the beginner wins most games but not nearly all
// (the blind re-test met 13-0), on মাঝারি about one game in three (it met 0-6). Chance is seeded, so the numbers
// printed with --say are the same on every run.
import { readFileSync } from 'node:fs';

let lab = null;
globalThis.hpArcade = { mount: (slug, def) => { lab = def.lab; } };
(0, eval)(readFileSync(new URL('../../resources/js/arcade/games/sholo-guti.js', import.meta.url), 'utf8'));
let seed = 20261225;
Math.random = () => { seed = (seed + 0x6D2B79F5) >>> 0; let x = Math.imul(seed ^ (seed >>> 15), 1 | seed); x = (x + Math.imul(x ^ (x >>> 7), 61 | x)) ^ x; return ((x ^ (x >>> 14)) >>> 0) / 4294967296; };

const any = (l) => l[Math.floor(Math.random() * l.length)];
const taker = (l) => { const x = Math.max(...l.map((m) => m.x.length)); return any(l.filter((m) => m.x.length === x)); };
const sign = (R, s, side) => { const e = R.end(s); return e === null ? null : e === 0 ? 0 : (e > 0) === (side === 0) ? 1 : -1; };
const bot = (R, s, lv) => { let m; lab.think(R, s, { ...lv, ms: 1e12, wait: 0 }, (fn) => fn(), (x) => { m = x; }); return m; };
const series = (R, lv, n) => {
    let won = 0;
    for (let g = 0; g < n; g++) {
        const me = g % 2; let s = R.start((g >> 1) % 2);
        while (R.end(s) === null) s = R.play(s, s.t === me ? taker(R.moves(s)) : bot(R, s, lv));
        if (sign(R, s, me) === 1) won++;
    }
    return Math.round(100 * won / n);
};
const bad = [], N = 200, got = {};
for (const [name, small] of [['16', false], ['12', true]]) {
    const R = lab.rules(small), easy = series(R, lab.levels.sohoj, N), mid = series(R, lab.levels.majhari, N);
    got[name] = [easy, mid];
    if (easy < 52 || easy > 78) bad.push(`${name} pieces, সহজ: a beginner wins ${easy} in 100 (wanted about 60-70)`);
    if (mid < 24 || mid > 46) bad.push(`${name} pieces, মাঝারি: a beginner wins ${mid} in 100 (wanted about 30-40)`);
    if (easy - mid < 15) bad.push(`${name} pieces: সহজ (${easy}) and মাঝারি (${mid}) are too close`);
}
if (process.argv.includes('--say')) console.log(JSON.stringify(got));
if (bad.length) { console.error(bad.join('\n')); process.exit(1); }
console.log('ok');
