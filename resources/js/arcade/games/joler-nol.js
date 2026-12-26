/* D494: জলের নল (Water Pipes): every cell holds a piece of pipe; a tap turns it a quarter round. Turn the pieces
   until water from the tank reaches every cell.
   Everything is made here. `make` first lays a network that certainly works: it grows pipes from the tank cell by
   cell until every cell is joined (a tree: no loops, nothing left out), and only then turns the pieces away. So the
   way back always exists, and `turns` knows how many taps undo the turning. `flow` follows the water. The test
   (tests/Feature/ArcadeLogicATest.php) runs these for hundreds of seeds.
   Keys: arrows to move, Enter or Space to turn. */

const SIZE = { sohoj: [4, 4], majhari: [5, 5], kothin: [7, 7] };
const UP = 1, RIGHT = 2, DOWN = 4, LEFT = 8;
const SIDES = [[UP, 0, -1, DOWN], [RIGHT, 1, 0, LEFT], [DOWN, 0, 1, UP], [LEFT, -1, 0, RIGHT]];
/* a piece turned k quarter-turns clockwise */
const spin = (mask, k) => { let m = mask; for (let i = 0; i < (k & 3); i++) m = ((m << 1) | (m >> 3)) & 15; return m; };
/* after how many quarter-turns a piece looks the same again: a straight pipe 2, a four-way 1, the others 4 */
const period = (mask) => (mask === 15 ? 1 : mask === 5 || mask === 10 ? 2 : 4);

const make = (rnd, w, h) => {
    for (;;) {
        const n = w * h, pipes = Array(n).fill(0), src = Math.floor(h / 2) * w + Math.floor(w / 2);
        const inTree = new Set([src]);
        let edge = [];
        const reach = (i) => SIDES.forEach(([bit, dx, dy, back]) => { const x = i % w + dx, y = Math.floor(i / w) + dy; if (x >= 0 && y >= 0 && x < w && y < h) edge.push([i, y * w + x, bit, back]); });
        reach(src);
        while (inTree.size < n && edge.length) {
            // mostly the newest ways out (long winding pipes), sometimes any (branches)
            const k = rnd() < .65 ? edge.length - 1 - rnd.int(Math.min(3, edge.length)) : rnd.int(edge.length);
            const [a, b, bit, back] = edge.splice(k, 1)[0];
            if (inTree.has(b) || pipes[a] === 15 - bit) continue;      // never a four-way piece: it has nothing to turn
            pipes[a] |= bit; pipes[b] |= back; inTree.add(b); reach(b);
        }
        if (inTree.size < n) continue;      // a cell was left with no way in (its neighbours were full): lay the network again
        // the pieces turned by chance (a few stay as laid)
        const turn = pipes.map((m) => rnd.int(period(m)));
        const p = { w, h, src, pipes, turn };
        if (flow(p, turn).wet < n * .6) return p;
    }
};
/* where the water gets to: { wet: how many cells, on: which, far: how many joints from the tank, leaks: open ends that meet nothing } */
const flow = (p, turn) => {
    const { w, h, src } = p, n = w * h, now = p.pipes.map((m, i) => spin(m, turn[i]));
    const far = Array(n).fill(-1), line = [src];
    far[src] = 0;
    let leaks = 0;
    for (let i = 0; i < n; i++) SIDES.forEach(([bit, dx, dy, back]) => { if (!(now[i] & bit)) return; const x = i % w + dx, y = Math.floor(i / w) + dy; if (x < 0 || y < 0 || x >= w || y >= h || !(now[y * w + x] & back)) leaks++; });
    for (let k = 0; k < line.length; k++) {
        const i = line[k];
        SIDES.forEach(([bit, dx, dy, back]) => {
            if (!(now[i] & bit)) return;
            const x = i % w + dx, y = Math.floor(i / w) + dy, j = y * w + x;
            if (x >= 0 && y >= 0 && x < w && y < h && now[j] & back && far[j] < 0) { far[j] = far[i] + 1; line.push(j); }
        });
    }
    return { wet: line.length, far, leaks };
};
/* the taps that bring every piece back to where it was laid, each by its shortest way round */
const turns = (p, turn) => p.pipes.reduce((sum, m, i) => sum + (period(m) - turn[i] % period(m)) % period(m), 0);

const play = (stage, ctx, p) => {
    const { t, el, digits } = ctx;
    const { w, h, src } = p, n = w * h;
    // the fewest taps, now that a piece can be turned either way round: each piece by its shorter way
    const need = (i, turn) => { const q = period(p.pipes[i]), c = (q - turn[i] % q) % q; return Math.min(c, q - c); };
    const par = p.pipes.reduce((sum, m, i) => sum + need(i, p.turn), 0), slack = Math.max(2, Math.round(par * .15)), par2 = Math.round(par * 1.5);
    ctx.css(`
        .jn { display: grid; grid-template-columns: minmax(0, 1fr); gap: .6rem; justify-items: center; }
        .jn-top { display: flex; width: 100%; align-items: center; justify-content: space-between; gap: .5rem; font-weight: 700; color: var(--color-peach-light); }
        .jn-top b { font-family: var(--font-display); font-size: 1.3rem; font-variant-numeric: tabular-nums; color: var(--color-peach); }
        .jn-goal { border-radius: 999px; background: var(--color-red); padding: .15rem .8rem; color: #fff; white-space: nowrap; }
        .jn-b { display: grid; width: min(100%, 23rem, 54vh); gap: 3px; }
        @media (max-width: 359px) { .jn-b.is-7 { width: calc(100% + 1.5rem); margin-inline: -.75rem; gap: 2px; } }
        /* D509: a small phone: a smaller line under the board */
        @media (max-width: 380px) and (max-height: 680px) { .jn { gap: .35rem; } .jn-say { font-size: .85rem; line-height: 1.3; } }
        .jn-c.is-hint { outline: 4px solid var(--color-peach); outline-offset: -3px; animation: hp-arc-pop .5s ease-out 2; }
        .jn-acts .hp-arc-k { font-size: .95rem; }
        .jn-c { position: relative; aspect-ratio: 1; min-width: 0; border-radius: .5rem; background: var(--color-sky-night); padding: 0; color: var(--color-rule); }
        .jn-c svg { display: block; width: 100%; height: 100%; transition: transform .14s ease-out; }
        .jn-c .jn-p { fill: none; stroke: currentColor; stroke-width: 9; stroke-linecap: round; }
        .jn-c .jn-s { fill: none; stroke: #fff; stroke-width: 2.500; stroke-linecap: round; stroke-dasharray: 3 5; opacity: 0; }
        .jn-c .jn-e { fill: var(--color-sky-night); stroke: currentColor; stroke-width: 4; }
        .jn-c.is-wet { color: var(--color-sky-light); background: var(--color-sky-deep); }
        .jn-c.is-wet .jn-s { opacity: 1; }
        .jn-c.is-wet .jn-e { fill: var(--color-sky-light); }
        .jn-c .jn-t { fill: var(--color-red); stroke: #fff; stroke-width: 3; }
        .jn-c:focus-visible { z-index: 1; outline: 3px solid var(--color-pink); outline-offset: 1px; }
        .jn-say { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach-light); }
        .jn-acts { display: grid; width: 100%; grid-template-columns: 1fr; gap: .5rem; }
        @media (prefers-reduced-motion: reduce) { .jn-c svg { transition: none; } .jn-c.is-hint { animation: none; } }
    `);
    let turn = [...p.turn], taps = 0, over = false, wetBefore = new Set(), back = false, hints = 0;
    const angle = turn.map((k) => k * 90);

    const piece = (i) => {
        const m = p.pipes[i], arms = SIDES.filter(([bit]) => m & bit).map(([, dx, dy]) => 'M20 20L' + (20 + dx * 20) + ' ' + (20 + dy * 20)).join('');
        const one = [1, 2, 4, 8].includes(m);
        return '<svg viewBox="0 0 40 40" aria-hidden="true"><path class="jn-p" d="' + arms + '"/><path class="jn-s" d="' + arms + '"/>'
            + (i === src ? '<circle class="jn-t" cx="20" cy="20" r="9"/>' : one ? '<circle class="jn-e" cx="20" cy="20" r="8"/>' : '') + '</svg>';
    };
    const cells = [...Array(n).keys()].map((i) => el('button', { type: 'button', class: 'jn-c', html: piece(i), onclick: () => tap(i) }));
    const board = el('div', { class: 'jn-b is-' + w, style: 'grid-template-columns: repeat(' + w + ', 1fr)', role: 'group', 'aria-label': t('নলের ছক', 'The pipes') }, cells);
    const wetN = el('b'), tapN = el('b'), goal = el('span', { class: 'jn-goal' });
    const say = el('p', { class: 'jn-say', 'aria-live': 'polite' });
    // which way a tap turns a pipe: to the right, or (switched) to the left
    const dirBtn = el('button', { type: 'button', class: 'hp-arc-k is-soft', 'aria-pressed': 'false', onclick: () => { back = !back; dirName(); ctx.sound('tap'); } });
    const dirName = () => { dirBtn.textContent = back ? t('↺ বাঁ দিকে ঘোরে', '↺ Turns left') : t('↻ ডান দিকে ঘোরে', '↻ Turns right'); dirBtn.setAttribute('aria-pressed', String(back)); };
    dirName();
    ctx.tools({ hint: () => help() });
    stage.append(el('div', { class: 'jn' }, [
        el('div', { class: 'jn-top' }, [el('span', {}, [t('জল ', 'Water '), wetN]), el('span', {}, [t('টোকা ', 'Taps '), tapN]), goal]),
        board, say,
        el('div', { class: 'jn-acts' }, [dirBtn]),
    ]));

    const NAMES = { 1: ['উপরে', 'up'], 2: ['ডাইনে', 'right'], 4: ['নিচে', 'down'], 8: ['বাঁয়ে', 'left'] };
    function draw(spread) {
        const f = flow(p, turn);
        wetN.textContent = digits(f.wet) + '/' + digits(n); tapN.textContent = digits(taps);
        goal.textContent = '★★★ ' + t(digits(par + slack) + ' টোকায়', 'in ' + (par + slack));
        cells.forEach((b, i) => {
            const wet = f.far[i] >= 0, m = spin(p.pipes[i], turn[i]);
            b.firstChild.style.transform = 'rotate(' + angle[i] + 'deg)';
            b.classList.toggle('is-wet', wet);
            if (spread && wet && !wetBefore.has(i)) ctx.later(() => { b.classList.remove('hp-arc-pop'); void b.offsetWidth; b.classList.add('hp-arc-pop'); }, ctx.reduced ? 0 : Math.min(600, f.far[i] * 45));
            b.setAttribute('aria-label', t('সারি ' + digits(Math.floor(i / w) + 1) + ', ঘর ' + digits(i % w + 1) + (i === src ? ', জলের ট্যাঙ্ক' : '') + ': নলের মুখ ' + [1, 2, 4, 8].filter((bit) => m & bit).map((bit) => NAMES[bit][0]).join(', ') + (wet ? '; জল এসেছে' : '; শুকনো'),
                'Row ' + (Math.floor(i / w) + 1) + ', cell ' + (i % w + 1) + (i === src ? ', the tank' : '') + ': pipe opens ' + [1, 2, 4, 8].filter((bit) => m & bit).map((bit) => NAMES[bit][1]).join(', ') + (wet ? '; has water' : '; dry')));
        });
        const gained = f.far.filter((d, i) => d >= 0 && !wetBefore.has(i)).length;
        wetBefore = new Set(f.far.map((d, i) => (d >= 0 ? i : -1)).filter((i) => i >= 0));
        const dry = n - f.wet;
        if (!over) say.textContent = !taps ? t('নলে টোকা দিলে ঘোরে। লাল ট্যাঙ্কের জল সব ঘরে পৌঁছে দিন।', 'A tap turns a pipe. Take the water from the red tank to every cell.') : dry && dry <= 3 ? t('আর মাত্র ' + digits(dry) + 'টা ঘর শুকনো!', 'Only ' + dry + ' cells still dry!') : spread && gained > 1 ? t('জল আরও ' + digits(gained) + 'টা ঘরে ছুটল!', 'Water rushed into ' + gained + ' more cells!') : '';
        return { f, gained };
    }
    function tap(i) {
        if (over) return;
        if (period(p.pipes[i]) === 1) return;
        ctx.start();
        taps++;
        turn[i] = (turn[i] + (back ? 3 : 1)) & 3; angle[i] += back ? -90 : 90;
        cells[i].classList.remove('is-hint');
        const { f, gained } = draw(true);
        ctx.sound(gained > 0 ? 'pop' : 'tap'); ctx.haptic(gained > 0 ? 12 : 6);
        if (f.wet === n) end();
    }
    /* "show a pipe": a dry (or, failing that, any) piece that does not yet lie as it was laid */
    function help() {
        if (over) return;
        const f = flow(p, turn), off = [...Array(n).keys()].filter((i) => need(i, turn));
        if (!off.length) return;
        // nearest to the water first: the piece the player can use at once
        const i = off.sort((a, b) => (f.far[a] < 0) - (f.far[b] < 0) || a - b).find((j) => SIDES.some(([, dx, dy]) => { const x = j % w + dx, y = Math.floor(j / w) + dy; return x >= 0 && y >= 0 && x < w && y < h && f.far[y * w + x] >= 0; })) ?? off[0];
        hints++; ctx.start(); ctx.sound('tap');
        cells.forEach((b) => b.classList.remove('is-hint')); void cells[i].offsetWidth; cells[i].classList.add('is-hint');
        const q = period(p.pipes[i]), c = (q - turn[i] % q) % q;
        say.textContent = t('দাগ দেওয়া নলটা ' + (c <= q - c ? 'ডান দিকে ' + digits(c) : 'বাঁ দিকে ' + digits(q - c)) + ' বার ঘোরান। (নল দেখলে তিন তারা হয় না)', 'Turn the marked pipe ' + (c <= q - c ? c + ' to the right' : (q - c) + ' to the left') + '. (A shown pipe rules out three stars)');
    }
    function end() {
        over = true;
        const extra = Math.max(0, taps - par), stars = taps <= par + slack && !hints ? 3 : taps <= par2 ? 2 : 1;
        const score = Math.max(40, 100 - Math.max(0, extra - slack) * 3);
        say.textContent = t('সব ঘরে জল পৌঁছে গেছে!', 'Water has reached every cell!');
        ctx.later(() => ctx.finish({
            score, won: true, quality: score / 100, stars, detail: { taps, par, n },
            title: stars === 3 ? t('এক ফোঁটাও নষ্ট নয়!', 'Not a drop wasted!') : t('সব ঘরে জল!', 'Water everywhere!'),
            text: t(digits(taps) + ' টোকায় হল', 'Done in ' + taps + ' taps') + (hints && taps <= par + slack ? t(' · নল না দেখে পারলে তিন তারা', ' · without a shown pipe it is three stars') : stars < 3 ? t(' · ' + digits(par + slack) + ' টোকার মধ্যে পারলে তিন তারা, আর ' + digits(taps - par - slack) + 'টা কমাতে হবে', ' · ' + (par + slack) + ' or fewer earns three stars: ' + (taps - par - slack) + ' to shave off') : t(' · তিন তারার সীমা ছিল ' + digits(par + slack), ' · three stars needed ' + (par + slack) + ' or fewer')),
            share: t(digits(w) + '×' + digits(h) + ' ছকের সব নলে জল পৌঁছে দিলাম ' + digits(taps) + ' টোকায় 💧', 'Got water through the whole ' + w + '×' + h + ' board in ' + taps + ' taps 💧'),
        }), ctx.reduced ? 100 : 900);
    }
    const move = (d) => () => {
        const i = cells.indexOf(document.activeElement);
        if (i < 0) { cells[src].focus(); return; }
        const j = i + d;
        if (j < 0 || j >= n || (Math.abs(d) === 1 && Math.floor(j / w) !== Math.floor(i / w))) return;
        cells[j].focus();
    };
    ctx.keys({ ArrowLeft: move(-1), ArrowRight: move(1), ArrowUp: move(-w), ArrowDown: move(w) });
    draw(false);
    return { redraw: () => draw(false) };
};

hpArcade.mount('joler-nol', {
    /* a free game: a new chance board every time; a stage of the পথ: its own seeded board, the same for everyone */
    init(stage, ctx) { const [w, h] = SIZE[ctx.level] || SIZE.sohoj; return play(stage, ctx, make(ctx.mode === 'path' ? ctx.rng() : ctx.random(), w, h)); },
    /* পাঁচমিশালি: a 4×4 board */
    short: (stage, ctx) => play(stage, ctx, make(ctx.rng(), 4, 4)),
    SIZE, make, flow, turns, spin, period,
});
