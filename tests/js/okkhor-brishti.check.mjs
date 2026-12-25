// অক্ষর বৃষ্টি (resources/js/arcade/games/okkhor-brishti.js), D499. Run: node tests/js/okkhor-brishti.check.mjs → "ok".
// The promise: the called letter never falls alone, so a player who does not read cannot score. Three blind players
// (tap the newest drop; tap the newest after waiting; tap any drop) play 30 seconds at every level with many seeds and
// several reaction times: none of them reaches the level's first star, in any run. A player who reads the letters
// (finds the called drop about half a second after it can be seen) still gets the first star on the easy level inside
// 45 seconds, so the game has not been made unfair to make it blind-proof. The game runs here on a small stand-in for
// the shell (no browser): the same file the page loads, its own loop stepped 60 times a second.
import { readFileSync } from 'node:fs';

const src = readFileSync(new URL('../../resources/js/arcade/games/okkhor-brishti.js', import.meta.url), 'utf8');
const clusters = (word) => String(word).normalize('NFC').match(/[\u0995-\u09B9\u09CE\u09DC-\u09DF]\u09BC?(?:\u09CD[\u0995-\u09B9\u09CE\u09DC-\u09DF]\u09BC?)*[\u09BE-\u09CC\u09D7]*[\u0981-\u0983]*|[\u0985-\u0994][\u0981-\u0983]*|[\s\S]/gu) || [];
const rng = (seed) => { let a = seed >>> 0; return () => { a = (a + 0x6D2B79F5) >>> 0; let x = Math.imul(a ^ (a >>> 15), 1 | a); x = (x + Math.imul(x ^ (x >>> 7), 61 | x)) ^ x; return ((x ^ (x >>> 14)) >>> 0) / 4294967296; }; };

let game = null;
globalThis.window = {};
globalThis.hpArcade = { mount: (slug, def) => { game = def; } };
new Function(src)();

const node = (tag, attrs = {}, kids = []) => {
    const e = { tag, kids: [...kids], handlers: {}, style: {}, hidden: false, disabled: false, textContent: attrs.text || '', className: attrs.class || '', clientWidth: 330, clientHeight: 430,
        classList: { add() {}, remove() {}, toggle() {}, contains: () => false }, append(...k) { e.kids.push(...k); }, remove() {}, getBoundingClientRect: () => ({ left: 0, top: 0 }) };
    Object.defineProperty(e, 'offsetWidth', { get: () => 0 });
    return e;
};
const STARS = Object.fromEntries([...src.matchAll(/(sohoj|majhari|kothin): \{[^}]*stars: \[(\d+)/g)].map((m) => [m[1], Number(m[2])]));

/** One run. `player(S, now, tap)` is called every frame; returns the score after `secs` seconds (or at the run's end). */
const run = (level, seed, secs, player) => {
    let tick = null, now = 0, result = null; const timers = [], stage = node('div');
    const ctx = { t: (bn) => bn, el: node, digits: String, css() {}, random: () => rng(seed), clusters, best: () => null, milestones: () => () => {}, level, test: true,
        on(target, type, fn) { if (target && target.handlers) target.handlers[type] = fn; }, later(fn, ms) { timers.push([now + ms / 1000, fn]); }, loop(fn) { tick = fn; },
        keys() {}, start() {}, finish(r) { result = r; }, score() {}, sound() {}, haptic() {}, announce() {}, near() {} };
    game.init(stage, ctx);
    const sky = stage.kids[0].kids[1], S = sky.hp;
    const tap = (d) => d.el.handlers.click({ detail: 0 });
    const seen = new Map();          // drop → the moment it appeared
    let alone = 0;
    while (now < secs && !S.over) {
        tick(1 / 60); now += 1 / 60;
        for (const d of S.drops) if (!seen.has(d)) { seen.set(d, now); if (d.target && S.drops.length < 3) alone++; }
        for (let i = timers.length - 1; i >= 0; i--) if (timers[i][0] <= now) timers.splice(i, 1)[0][1]();
        if (!S.over) player(S, now, tap, seen);
    }
    return { score: S.score, caught: S.caught, slips: S.slips, alone, secs: now };
};

/* the blind players: none of them looks at a letter */
const newest = (react) => { let last = null, at = -9; return (S, now, tap, seen) => { const d = S.drops[S.drops.length - 1]; if (d && d !== last && now - seen.get(d) >= react && now - at >= react) { last = d; at = now; tap(d); } }; };
const patient = (pause) => { let at = 0; return (S, now, tap) => { const d = S.drops[S.drops.length - 1]; if (d && now - at >= pause) { at = now; tap(d); } }; };
const any = (pause, seed) => { const r = rng(seed); let at = 0; return (S, now, tap) => { if (S.drops.length && now - at >= pause) { at = now; tap(S.drops[Math.floor(r() * S.drops.length)]); } }; };
/* the reading player: taps a called drop once it has been in sight for `react` seconds (and, at the start, at once) */
const reader = (react) => { let at = -9; return (S, now, tap, seen) => { if (now - at < react) return; const d = S.drops.find((q) => S.calls.some((c) => c.text === q.text) && now - seen.get(q) >= react); if (d) { at = now; tap(d); } }; };

const bad = [];
const SEEDS = Array.from({ length: 40 }, (_, i) => 11 + i * 7919);
for (const level of ['sohoj', 'majhari', 'kothin']) {
    const star = STARS[level];
    if (!star) { bad.push(`${level}: no star mark found in the game file`); continue; }
    const blind = { 'newest at once': () => newest(.05), 'newest, quarter second': () => newest(.25), 'newest, half second': () => newest(.5), 'newest, one second': () => newest(1),
        'last drop every 0.4 s': () => patient(.4), 'last drop every 0.8 s': () => patient(.8), 'last drop every 1.5 s': () => patient(1.5), 'any drop every 0.5 s': null };
    for (const [name, make] of Object.entries(blind)) {
        let top = 0, sum = 0, alone = 0;
        for (const seed of SEEDS) {
            const r = run(level, seed, 30, make ? make() : any(.5, seed));
            top = Math.max(top, r.score); sum += r.score; alone += r.alone;
        }
        if (top >= star) bad.push(`${level}: the blind player "${name}" scored ${top} in 30 s (first star ${star})`);
        if (sum / SEEDS.length >= star / 5) bad.push(`${level}: the blind player "${name}" averages ${(sum / SEEDS.length).toFixed(1)} (a fifth of the first star is ${star / 5})`);
        if (alone) bad.push(`${level}: the called drop appeared with fewer than two others ${alone} times`);
    }
}
// a player who reads is not hurt: the first star on easy inside 45 seconds, and most runs still alive at 30
let got = 0, alive = 0;
for (const seed of SEEDS) { const r = run('sohoj', seed, 45, reader(.55)); if (r.score >= STARS.sohoj) got++; if (r.secs >= 30) alive++; }
if (got < SEEDS.length * .9) bad.push(`a reading player reached the easy first star in only ${got} of ${SEEDS.length} runs of 45 s`);
if (alive < SEEDS.length) bad.push(`a reading player lost before 30 s in ${SEEDS.length - alive} runs`);
// the same seed gives the same run
const a = run('majhari', 77, 20, reader(.6)), b = run('majhari', 77, 20, reader(.6));
if (a.score !== b.score || a.caught !== b.caught) bad.push('the same seed gave two different runs');

if (bad.length) { console.error(bad.join('\n')); process.exit(1); }
console.log('ok');
