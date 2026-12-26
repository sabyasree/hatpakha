// ভেলাডুবি (resources/js/arcade/games/bhela-dubi.js), D501. Run: node tests/js/bhela-dubi.check.mjs → "ok".
// 1. The rules, checked against a second, plain writing of them over whole games: no hop is allowed that the rules
//    forbid, none is refused that they allow; a raft sinks when it is left (a strong one the second time); the game
//    ends exactly when the side to move has no hop, that side has lost, and no game ends level or runs on.
// 2. Every pond the game deals: 4 rafts missing, 4 strong, both pieces on a raft with all rafts within reach.
// 3. The levels are set by play. A beginner (takes a win that is there, else steps where the most rafts lie around,
//    and looks no further) plays the computer, turn about for the first move: on সহজ the beginner wins about two
//    games in three, on মাঝারি about one in three. D509 (the independent play-test): সহজ never hops into a raft with
//    no way on in its first six hops of a pond while another raft is open (it cornered itself in seconds and random
//    tapping won); on কঠিন a careful player (counts the water, two hops ahead) wins about one MATCH in four or five
//    (it was none in six), and a beginner still almost none.
// Chance is seeded, so the numbers printed with --say are the same on every run.
import { readFileSync } from 'node:fs';

let lab = null;
globalThis.hpArcade = { mount: (slug, def) => { lab = def.lab; } };
(0, eval)(readFileSync(new URL('../../resources/js/arcade/games/bhela-dubi.js', import.meta.url), 'utf8'));
let seed = 20261227;
Math.random = () => { seed = (seed + 0x6D2B79F5) >>> 0; let x = Math.imul(seed ^ (seed >>> 15), 1 | seed); x = (x + Math.imul(x ^ (x >>> 7), 61 | x)) ^ x; return ((x ^ (x >>> 14)) >>> 0) / 4294967296; };

const bad = [], fail = (...a) => { if (bad.length < 20) bad.push(a.join(' ')); };
const any = (l) => l[Math.floor(Math.random() * l.length)];
const R = lab.rules(), { W, H, N } = R;

// the rules written a second time, the slow and plain way
const plain = (s) => { const out = [], me = s.p[s.t], r = Math.floor(me / W), c = me % W; for (let j = 0; j < N; j++) { const rr = Math.floor(j / W), cc = j % W; if (j !== me && Math.abs(rr - r) <= 1 && Math.abs(cc - c) <= 1 && s.b[j] > 0 && j !== s.p[1 - s.t]) out.push(j); } return out; };
const same = (a, b) => a.length === b.length && [...a].sort((x, y) => x - y).join() === [...b].sort((x, y) => x - y).join();
let longest = 0, firsts = 0;
const GAMES = 600;
for (let g = 0; g < GAMES; g++) {
    let s = R.start(g % 2, 0), plies = 0;
    const b0 = s.b.slice(), holes = b0.filter((q) => q === 0).length, strong = b0.filter((q) => q === 2).length;
    if (holes !== 4 || strong !== 4) fail('pond', g, 'has', holes, 'missing and', strong, 'strong rafts');
    if (s.p[0] === s.p[1] || !b0[s.p[0]] || !b0[s.p[1]]) fail('pond', g, 'a piece does not stand on a raft of its own');
    if (R.reach({ ...s, p: [s.p[0], -1] }, 0) !== N - 4 - 1) fail('pond', g, 'a raft cannot be reached');
    const left = new Array(N).fill(0);
    while (true) {
        const want = plain(s), got = R.moves(s), e = R.end(s);
        if (!same(want, got)) fail('game', g, 'ply', plies, 'hops', got.join(), 'should be', want.join());
        if ((e === null) !== (want.length > 0)) fail('game', g, 'ply', plies, 'ended', e, 'with', want.length, 'hops left');
        if (e !== null) { if (e !== (s.t ? 1e6 : -1e6)) fail('game', g, 'the side that cannot move must be the loser', e, s.t); if (((e > 0 ? 0 : 1) === g % 2)) firsts++; break; }
        const j = any(got), from = s.p[s.t], n = R.play(s, j);
        left[from]++;
        if (n.p[s.t] !== j || n.p[1 - s.t] !== s.p[1 - s.t] || n.t !== 1 - s.t) fail('game', g, 'a hop moved the wrong thing');
        for (let i = 0; i < N; i++) if (n.b[i] !== Math.max(0, b0[i] - left[i])) fail('game', g, 'raft', i, 'is', n.b[i], 'after being left', left[i], 'times, began', b0[i]);
        if (s.b[from] !== Math.max(0, b0[from] - left[from] + 1)) fail('game', g, 'play changed the position it was given');
        s = n; plies++;
        if (plies > 2 * N) { fail('game', g, 'does not end'); break; }
    }
    longest = Math.max(longest, plies);
}
// a game can never be longer than the rafts allow: each hop takes one unit of raft away for good
if (longest > N - 4 + 4) fail('a game of', longest, 'hops');

// the levels
const bot = (s, lv) => { let m; lab.think(lv.near ? R.near : R, s, { ...lv, ms: 1e12, wait: 0 }, (fn) => fn(), (x) => { m = x; }); return m; };
const around = (s, m) => { const n = R.play(s, m); return R.NB[m].filter((j) => n.b[j] && j !== n.p[n.t]).length; };
const beginner = (s) => { const ms = R.moves(s), win = ms.find((m) => R.end(R.play(s, m)) !== null); if (win !== undefined) return win; let top = -1, best = []; for (const m of ms) { const e = around(s, m); if (e > top) { top = e; best = [m]; } else if (e === top) best.push(m); } return any(best); };
const thinker = (s) => bot(s, { d: 2 });      // counts the water two hops ahead: a practised player, not a beginner
// D507: a game is a match: the first to win lab.ponds ponds (3) has it; the first hop goes turn about from pond to pond
const series = (lv, human, n, ponds = lab.ponds) => {
    let won = 0;
    for (let g = 0; g < n; g++) {
        const me = g % 2, tally = [0, 0]; let k = 0;
        while (tally[0] < ponds && tally[1] < ponds) {
            let s = R.start(((g >> 1) + k++) % 2, lv.deep);
            while (R.end(s) === null) { const m = s.t === me ? human(s) : bot(s, lv); if (!R.moves(s).includes(m)) fail('the computer made a hop that is not allowed'); s = R.play(s, m); }
            tally[(R.end(s) > 0 ? 0 : 1) === me ? 0 : 1]++;
        }
        if (tally[0] === ponds) won++;
    }
    return Math.round(100 * won / n);
};
const L = lab.levels, got = { first: Math.round(100 * firsts / GAMES), longest };
got.easy = series(L.sohoj, beginner, 300); got.mid = series(L.majhari, beginner, 300);
got.hard = series(L.kothin, beginner, 30, 1);      // by single ponds
got.hardThinker = series(L.kothin, thinker, 60);     // by matches
got.easyRandom = series(L.sohoj, (s) => any(R.moves(s)), 300);
// D509: সহজ in its first six hops of a pond: never onto a raft with no hop onward while another raft is open
let silly = 0, early = 0;
for (let g = 0; g < 300; g++) {
    let s = R.start(g % 2, 0), mine = 0;
    while (R.end(s) === null) {
        if (s.t === 0) { s = R.play(s, any(R.moves(s))); continue; }
        const ms = R.moves(s), m = bot(s, L.sohoj);
        if (mine < L.sohoj.safe) { early++; if (R.dead(s, m) && R.end(R.play(s, m)) === null && ms.some((x) => !R.dead(s, x))) silly++; }
        mine++; s = R.play(s, m);
    }
}
got.silly = silly; got.early = early;
if (L.sohoj.safe !== 6 || early < 1000) fail('সহজ keeps out of dead ends for its first six hops', L.sohoj.safe, early);
if (silly) fail(`সহজ hopped into a dead end ${silly} times in its first hops with another raft open`);
if (got.easyRandom > 45) fail(`সহজ: tapping any raft wins ${got.easyRandom} matches in 100`);
if (lab.ponds !== 3) fail('a game is three ponds won');
if (got.easy < 57 || got.easy > 70) fail(`সহজ: a beginner wins ${got.easy} in 100 (wanted 60-65)`);
if (got.mid < 25 || got.mid > 45) fail(`মাঝারি: a beginner wins ${got.mid} in 100 (wanted about 35)`);
if (got.easy - got.mid < 15) fail(`সহজ (${got.easy}) and মাঝারি (${got.mid}) are too close`);
if (got.hard > 10) fail(`কঠিন: a beginner wins ${got.hard} in 100`);
if (got.hardThinker < 12 || got.hardThinker > 35) fail(`কঠিন: a careful player wins ${got.hardThinker} matches in 100 (wanted 20-25)`);
if (got.first < 40 || got.first > 60) fail(`the side that hops first wins ${got.first} in 100 of games played by chance`);
if (process.argv.includes('--say')) console.log(JSON.stringify(got));
if (bad.length) { console.error(bad.join('\n')); process.exit(1); }
console.log('ok');
