// The home page's banner (D487): the rules in resources/js/banner-turns.js.
// Run: node tests/js/banner.check.mjs → prints "ok".
// The promises: it starts at turn 1; it shows every turn once and stops back at the first; pause, a dot, a swipe,
// focus coming in and a hidden tab each stop it for good (no later tick moves it); with "reduce motion" it never moves
// by itself and the pause button cannot start it, but the dots and a swipe still turn it; a scroll is not a swipe.
import { TURNS, PERIOD, start, step, swipe } from '../../resources/js/banner-turns.js';

const bad = [];
const ok = (cond, what) => { if (!cond) bad.push(what); };
const run = (state, ...events) => events.reduce((s, e) => step(s, typeof e === 'string' ? { type: e } : e), state);
const ticks = (n) => Array(n).fill('tick');

ok(TURNS === 5 && PERIOD === 7000, 'five turns, seven seconds each');
let s = start();
ok(s.turn === 0 && s.running, 'starts at turn 1, moving');

// one full round: 1 → 2 → 3 → 4 → 5 → 1, then it rests
const seenTurns = [];
for (let i = 0; i < 12; i++) { s = step(s, { type: 'tick' }); seenTurns.push(s.turn); }
ok(seenTurns.slice(0, 5).join() === '1,2,3,4,0', `one round ${seenTurns}`);
ok(seenTurns.slice(5).every((t) => t === 0) && !s.running, 'after one round it stays at the first turn');

// each of these stops it for good
for (const e of ['pause', { type: 'go', to: 3 }, 'next', 'prev', 'focus', 'hidden']) {
    const stopped = run(start(), 'tick', e);
    const later = run(stopped, ...ticks(9));
    ok(!stopped.running && later.turn === stopped.turn && !later.running, `stops for good: ${JSON.stringify(e)}`);
}
ok(run(start(), { type: 'go', to: 3 }).turn === 3, 'a dot goes to its turn');
ok(run(start(), { type: 'go', to: 9 }).turn === 0 && run(start(), { type: 'go', to: -1 }).turn === 0, 'no such turn: stays');
ok(run(start(), 'prev').turn === 4 && run(start(), 'next').turn === 1, 'a swipe goes one turn, round the end');

// the pause button is the only way to start it again, and then it gives one more round
s = run(start(), 'tick', 'tick', 'pause');
ok(!s.running && s.turn === 2, 'paused at turn 3');
s = run(s, 'pause');
ok(s.running, 'the button starts it again');
s = run(s, ...ticks(9));
ok(!s.running && s.turn === 2, `a new round ends where it began (${s.turn})`);

// reduce motion: still, but turned by hand
s = start(true);
ok(!s.running && run(s, ...ticks(3)).turn === 0, 'reduced motion: never moves by itself');
ok(!run(s, 'pause').running, 'reduced motion: the pause button does not start it');
ok(run(s, { type: 'go', to: 4 }).turn === 4 && run(s, 'next').turn === 1, 'reduced motion: dots and swipes still turn it');

// a swipe is sideways and long enough
ok(swipe(-80, 5) === 'next' && swipe(90, -10) === 'prev', 'left is next, right is back');
ok(swipe(-30, 0) === null, 'too short');
ok(swipe(-80, 70) === null && swipe(10, 200) === null, 'a scroll is not a swipe');

if (bad.length) { console.log(bad.join('\n')); process.exit(1); }
console.log('ok');
