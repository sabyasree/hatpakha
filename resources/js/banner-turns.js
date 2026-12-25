// D487: the rules of the home page's banner, kept apart from the page so they can be checked (tests/js/banner.check.mjs).
// The banner has five turns. It moves on by itself every PERIOD and stops for good the first time the reader does
// anything with it (pause, a dot, a swipe, focus coming in), when the tab is hidden, or when it has shown every turn
// once and is back at the first. It never starts again by itself; only the pause button starts it again.
export const TURNS = 5;
export const PERIOD = 7000;

// reduced: the reader asked for less motion, so it never moves by itself (the dots still turn it)
export const start = (reduced = false, turns = TURNS) => ({ turn: 0, turns, running: !reduced, shown: 0, reduced });

const wrap = (n, turns) => ((n % turns) + turns) % turns;

export function step(state, event) {
    const s = { ...state };
    switch (event.type) {
        case 'tick':   // the clock: only while running
            if (!s.running) return s;
            s.turn = wrap(s.turn + 1, s.turns);
            s.shown += 1;
            if (s.shown >= s.turns) s.running = false;   // one full round, back at the first turn
            return s;
        case 'go':   // a dot
            if (Number.isInteger(event.to) && event.to >= 0 && event.to < s.turns) s.turn = event.to;
            s.running = false;
            return s;
        case 'next':   // a swipe to the left
        case 'prev':   // a swipe to the right
            s.turn = wrap(s.turn + (event.type === 'next' ? 1 : -1), s.turns);
            s.running = false;
            return s;
        case 'pause':   // the pause button: stops it, or (the reader's own choice) starts a new round
            s.running = !s.running && !s.reduced;
            s.shown = 0;
            return s;
        case 'focus':   // focus came into the banner: a focused button never changes its words
        case 'hidden':  // the tab went out of sight
            s.running = false;
            return s;
        default:
            return s;
    }
}

// A touch that ended: a swipe only when it went sideways, far enough, and more sideways than up or down
// (so a scroll down the page never turns the banner).
export function swipe(dx, dy, min = 40) {
    if (Math.abs(dx) < min || Math.abs(dx) < Math.abs(dy) * 1.5) return null;
    return dx < 0 ? 'next' : 'prev';
}
