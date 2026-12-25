/* D494: প্রদীপ জ্বালো (Light the Lamps): a tap flips a lamp and the lamps beside it; light them all.
   The day's board and the stages of the পথ come from the server, already solved there (database/arcade/prodip-jalo.php),
   with `par`, the fewest taps. The same "chase the lights" solver lives here for the hint. Lamps are drawn with SVG. */

const flip = (n, i) => {
    const r = Math.floor(i / n), c = i % n, out = [i];
    if (r > 0) out.push(i - n);
    if (r < n - 1) out.push(i + n);
    if (c > 0) out.push(i - 1);
    if (c < n - 1) out.push(i + 1);
    return out;
};
/* every way of tapping the top row, the rest chased down: the shortest list of taps that lights everything, or null */
const solve = (n, lit) => {
    let best = null;
    for (let mask = 0; mask < 1 << n; mask++) {
        const s = [...lit], taps = [];
        for (let i = 0; i < n * n; i++) {
            if (i < n ? (mask >> i) & 1 : !s[i - n]) { taps.push(i); flip(n, i).forEach((j) => { s[j] ^= 1; }); }
        }
        if (s.every(Boolean) && (!best || taps.length < best.length)) best = taps;
    }
    return best;
};
/* a short round's own board: a lit board and `k` taps on it; solvable because it was made by tapping */
const quick = (rnd, n, k) => {
    for (;;) {
        const s = Array(n * n).fill(1);
        rnd.shuffle([...Array(n * n).keys()]).slice(0, k).forEach((i) => flip(n, i).forEach((j) => { s[j] ^= 1; }));
        const par = solve(n, s).length;
        if (par >= 2) return { n, lit: s.join(''), par };
    }
};

const play = (stage, ctx, puzzle) => {
    const { t, el, digits } = ctx;
    const n = puzzle.n, par = puzzle.par;
    ctx.css(`
        .pj { display: grid; grid-template-columns: minmax(0, 1fr); gap: .7rem; justify-items: center; }
        .pj-top { display: flex; width: 100%; align-items: center; justify-content: space-between; gap: .5rem; font-weight: 700; }
        .pj-top b { font-family: var(--font-display); font-size: 1.5rem; font-variant-numeric: tabular-nums; color: var(--color-peach); }
        .pj-goal { border-radius: 999px; background: var(--color-red); padding: .2rem .9rem; color: #fff; }
        .pj-b { display: grid; gap: .45rem; width: min(100%, 23rem, 52vh); }
        .pj-l { position: relative; aspect-ratio: 1; min-width: 44px; border: 2px solid var(--color-sky-light); border-radius: 1rem; background: var(--color-sky-night); color: var(--color-sky-light); transition: background-color .15s; }
        .pj-l svg { display: block; width: 100%; height: 100%; }
        .pj-l .pj-f { opacity: 0; transform: scale(.3); transform-origin: 50% 62%; transition: opacity .15s, transform .2s; }
        .pj-l[aria-pressed="true"] { border-color: #fff; background: var(--color-peach); color: var(--color-navy); box-shadow: 0 0 0 3px rgba(239,192,141,.35); }
        .pj-l[aria-pressed="true"] .pj-f { opacity: 1; transform: none; }
        .pj-l:focus-visible { outline: 3px solid #fff; outline-offset: 2px; }
        .pj-l.is-hint { outline: 4px dashed var(--color-pink); outline-offset: 1px; }
        .pj-say { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach-light); }
        .pj-acts { display: grid; width: 100%; grid-template-columns: 1fr 1fr; gap: .5rem; }
        @media (prefers-reduced-motion: reduce) { .pj-l, .pj-l .pj-f { transition: none; } }
    `);
    const start = [...puzzle.lit].map(Number);
    let s = [...start], taps = 0, hints = 0, over = false;

    const LAMP = '<svg viewBox="0 0 40 40" aria-hidden="true"><path class="pj-f" d="M20 6c4 5 6 8 6 12a6 6 0 0 1-12 0c0-4 2-7 6-12z" fill="#CB1B32"/><path class="pj-f" d="M20 13c2 2.6 3 4.3 3 6a3 3 0 0 1-6 0c0-1.700 1-3.400 3-6z" fill="#FFFBF4"/><path d="M7 24h26c0 6-5 10-13 10S7 30 7 24z" fill="currentColor"/><path d="M4 24h32" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>';
    const count = el('b');
    const say = el('p', { class: 'pj-say', 'aria-live': 'polite' });
    const cells = start.map((_, i) => el('button', { type: 'button', class: 'pj-l', html: LAMP, onclick: () => tap(i) }));
    const board = el('div', { class: 'pj-b', style: 'grid-template-columns: repeat(' + n + ', 1fr)', role: 'group', 'aria-label': t('প্রদীপের ছক', 'The lamps') }, cells);
    const hintBtn = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('ইশারা', 'Hint'), onclick: () => hint() });
    const resetBtn = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('গোড়া থেকে', 'Start over'), onclick: () => reset() });
    const goal = el('span', { class: 'pj-goal' });
    stage.append(el('div', { class: 'pj' }, [
        el('div', { class: 'pj-top' }, [el('span', {}, [t('টোকা ', 'Taps '), count]), goal]),
        board, say, el('div', { class: 'pj-acts' }, [hintBtn, resetBtn]),
    ]));

    const dark = () => s.filter((v) => !v).length;
    function draw() {
        count.textContent = digits(taps);
        goal.textContent = t(digits(par) + ' টোকায় হয়', 'Can be done in ' + par);
        cells.forEach((b, i) => {
            b.setAttribute('aria-pressed', String(Boolean(s[i])));
            b.setAttribute('aria-label', t('সারি ' + digits(Math.floor(i / n) + 1) + ', ঘর ' + digits(i % n + 1) + ': ' + (s[i] ? 'জ্বলছে' : 'নেভা'), 'Row ' + (Math.floor(i / n) + 1) + ', lamp ' + (i % n + 1) + ': ' + (s[i] ? 'lit' : 'dark')));
        });
        const d = dark();
        // only what is true of the board
        say.textContent = over ? '' : !taps ? t('সব প্রদীপ জ্বালান। টোকা দিলে পাশেরগুলোও উল্টে যায়।', 'Light every lamp. A tap flips the neighbours too.') : d <= 2 ? t('আর মাত্র ' + digits(d) + 'টা নেভা!', 'Only ' + d + ' still dark!') : t(digits(d) + 'টা প্রদীপ নেভা', d + ' lamps are dark');
    }
    function tap(i) {
        if (over) return;
        ctx.start();
        taps++;
        cells.forEach((b) => b.classList.remove('is-hint', 'hp-arc-pop'));
        flip(n, i).forEach((j) => { s[j] ^= 1; void cells[j].offsetWidth; cells[j].classList.add('hp-arc-pop'); });
        ctx.sound(s[i] ? 'pop' : 'tap'); ctx.haptic(10);
        draw();
        if (!dark()) end();
    }
    function hint() {
        if (over) return;
        const way = solve(n, s);
        if (!way || !way.length) return;
        ctx.start();
        hints++;
        cells.forEach((b) => b.classList.remove('is-hint'));
        cells[way[0]].classList.add('is-hint');
        cells[way[0]].focus({ preventScroll: true });
        ctx.announce(t('সারি ' + digits(Math.floor(way[0] / n) + 1) + ', ঘর ' + digits(way[0] % n + 1) + '-এ টোকা দিন', 'Tap row ' + (Math.floor(way[0] / n) + 1) + ', lamp ' + (way[0] % n + 1)));
        say.textContent = t('দাগ দেওয়া প্রদীপে টোকা দিন। এখান থেকে আর ' + digits(way.length) + ' টোকায় হয়।', 'Tap the marked lamp. From here it takes ' + way.length + ' more.');
    }
    function reset() {
        if (over || !taps) return;
        s = [...start]; taps = 0;
        cells.forEach((b) => b.classList.remove('is-hint'));
        ctx.sound('tap');
        draw();
    }
    function end() {
        over = true;
        const extra = Math.max(0, taps - par);
        const score = Math.max(40, 100 - extra * 5 - hints * 10);
        const stars = hints || extra > 2 ? (extra > 2 ? 1 : 2) : extra ? 2 : 3;
        draw();
        ctx.later(() => ctx.finish({
            score, won: true, quality: score / 100, stars, detail: { taps, par, hints },
            title: stars === 3 ? t('সব আলো, একটাও বাড়তি টোকা নয়!', 'All lit, not one tap wasted!') : t('সব প্রদীপ জ্বলল!', 'Every lamp is lit!'),
            text: t(digits(taps) + ' টোকায় মিলল', 'Done in ' + taps + ' taps') + (extra ? t(' · ' + digits(par) + ' টোকাতেও হয়, আবার দেখবেন?', ' · it can be done in ' + par + '. Try again?') : '') + (hints ? t(' · ইশারা ' + digits(hints) + 'টা', ' · ' + hints + ' hints') : ''),
            share: t(digits(n) + '×' + digits(n) + ' ছকের সব প্রদীপ ' + digits(taps) + ' টোকায় জ্বালালাম 🪔', 'Lit the whole ' + n + '×' + n + ' board in ' + taps + ' taps 🪔'),
        }), ctx.reduced ? 0 : 450);
    }

    const move = (d) => () => {
        const i = cells.indexOf(document.activeElement);
        if (i < 0) { cells[0].focus(); return; }
        const j = i + d;
        if (j < 0 || j >= n * n || (Math.abs(d) === 1 && Math.floor(j / n) !== Math.floor(i / n))) return;
        cells[j].focus();
    };
    ctx.keys({ ArrowLeft: move(-1), ArrowRight: move(1), ArrowUp: move(-n), ArrowDown: move(n), h: () => hint(), r: () => reset() });

    draw();
    const done = ctx.played();
    if (done) ctx.toast(t('আজকের এই ছক হয়ে গেছে: ' + digits(done.score) + '। এটা অনুশীলন।', 'Today\'s board is done: ' + done.score + '. This is practice.'));
    return { redraw: draw };
};

hpArcade.mount('prodip-jalo', {
    init: (stage, ctx) => play(stage, ctx, ctx.data),
    /* পাঁচমিশালি: a quick 3×3 board of its own, three taps deep at most */
    short: (stage, ctx) => play(stage, ctx, quick(ctx.rng(), 3, 3)),
    solve, quick,
});
