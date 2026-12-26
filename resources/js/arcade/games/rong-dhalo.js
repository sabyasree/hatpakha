/* D494: রং ঢালো (Flood the Board): the colour poured in the top-left corner spreads through every square of the same
   colour that touches it. Fill the whole board before the moves run out.
   Every board is played to the end by the file itself first (a greedy pourer): the move limit is its count plus a
   small allowance, so every board shown can be won. Colours carry a mark each, so nobody has to tell them by hue. */

const play = (stage, ctx, short) => {
    const { t, el, digits } = ctx;
    const LV = { sohoj: [8, 4, 4], majhari: [10, 5, 3], kothin: [12, 6, 2] };
    let [n, k, slack] = LV[ctx.level] || LV.sohoj;
    if (short) [n, k, slack] = [8, 4, 3];
    // on the path the allowance shrinks: stages 1-20 one move more, 21-40 the level's own, 41-60 one less (never under 0)
    if (ctx.mode === 'path') slack = Math.max(0, slack + (ctx.stage <= 20 ? 1 : ctx.stage <= 40 ? 0 : -1));
    const R = ctx.mode === 'path' ? ctx.rng() : ctx.random();
    const NAMES = [t('লাল', 'red'), t('আকাশি', 'sky'), t('পিচ', 'peach'), t('গোলাপি', 'pink'), t('সাদা', 'white'), t('নীল', 'blue')];
    const MARK = ['●', '▲', '■', '◆', '★', '✚'];

    ctx.css(`
        .rd { display: grid; gap: .6rem; margin-inline: auto; width: min(100%, 58vh, 30rem); }
        .rd-top { display: flex; align-items: center; justify-content: space-between; gap: .5rem; }
        .rd-left { display: flex; align-items: baseline; gap: .4rem; border: 2px solid #fff; border-radius: 999px; background: var(--color-red); padding: .15rem .9rem; font-weight: 700; color: #fff; }
        .rd-left b { font-family: var(--font-display); font-size: 1.8rem; line-height: 1.1; font-variant-numeric: tabular-nums; }
        .rd-left.is-low { animation: hp-arc-pop .3s; }
        .rd-pct { flex: 1; height: 1rem; overflow: hidden; border: 2px solid var(--color-paper); border-radius: 999px; }
        .rd-pct i { display: block; height: 100%; background: var(--color-peach); transform-origin: 0 50%; transition: transform .25s; }
        .rd-board { display: grid; aspect-ratio: 1; overflow: hidden; border: 3px solid var(--color-paper); border-radius: .8rem; background: var(--color-paper); touch-action: manipulation; }
        .rd > * { min-width: 0; }
        .rd-c { min-width: 0; overflow: hidden; display: flex; align-items: center; justify-content: center; font-size: calc(min(100vw, 30rem) / var(--n) * .42); line-height: 1; color: var(--color-navy); }
        .rd-c.is-new { animation: hp-arc-pop .28s ease-out both; }
        .rd-0 { background: var(--color-red); color: #fff; } .rd-1 { background: var(--color-sky-light); } .rd-2 { background: var(--color-peach); }
        .rd-3 { background: var(--color-pink); } .rd-4 { background: var(--color-paper); } .rd-5 { background: var(--color-sky-deep); }
        .rd-keys { display: grid; grid-auto-flow: column; grid-auto-columns: 1fr; gap: .4rem; }
        .rd-keys .hp-arc-k { min-width: 0; min-height: 54px; padding: 0; font-size: 1.5rem; border-color: var(--color-paper); }
        .rd-keys .hp-arc-k.rd-0 { background: var(--color-red); color: #fff; }
        .rd-keys .hp-arc-k[aria-disabled="true"] { opacity: .62; }
        @media (max-width: 359px) { .rd-keys.is-many { grid-auto-flow: row; grid-template-columns: repeat(3, 1fr); } }
        .rd-hint { text-align: center; color: var(--color-peach-light); }
        /* D509: a small phone: lower colour keys and a smaller line */
        @media (max-width: 380px) and (max-height: 680px) { .rd { gap: .4rem; } .rd-keys .hp-arc-k { min-height: 46px; } .rd-hint { font-size: .82rem; line-height: 1.3; } }
        @media (prefers-reduced-motion: reduce) { .rd-c.is-new, .rd-left.is-low { animation: none; } .rd-pct i { transition: none; } }
    `);

    /* the board and the pourer */
    const region = (g) => { const seen = new Uint8Array(n * n), out = [0]; seen[0] = 1; for (let i = 0; i < out.length; i++) { const c = out[i], x = c % n; for (const d of [x > 0 ? c - 1 : -1, x < n - 1 ? c + 1 : -1, c - n, c + n]) if (d >= 0 && d < n * n && !seen[d] && g[d] === g[0]) { seen[d] = 1; out.push(d); } } return out; };
    const pour = (g, colour) => { for (const c of region(g)) g[c] = colour; };
    /* the computer's own game. After the play-test (a player looking three moves ahead beat the old one-move pourer on
       most boards) it looks ahead too: each move is the first of the best run of `deep` moves, and the count shown is
       the best of looking one, two and three moves ahead. */
    const ahead = (g, deep) => {
        let top = -1, first = -1;
        for (let c = 0; c < k; c++) {
            if (c === g[0]) continue;
            const h = g.slice(); pour(h, c);
            const size = region(h).length, score = size === n * n ? n * n * (deep + 1) : deep > 1 ? ahead(h, deep - 1)[0] : size;
            if (score > top) { top = score; first = c; }
        }
        return [top, first];
    };
    const solve = (g0, deep = 1) => {
        const g = g0.slice(); let moves = 0;
        while (region(g).length < n * n && moves < 99) { pour(g, ahead(g, deep)[1]); moves++; }
        return moves;
    };
    let grid, par;
    do { grid = Array.from({ length: n * n }, () => R.int(k)); par = Math.min(solve(grid), solve(grid, 2), solve(grid, 3)); } while (par < 4);
    const limit = par + slack;
    let moves = 0, over = false, mine = region(grid);

    const leftB = el('b');
    const left = el('p', { class: 'rd-left' }, [el('span', { text: t('চাল বাকি', 'Moves left') }), leftB]);
    const bar = el('i');
    const board = el('div', { class: 'rd-board', style: `grid-template-columns: repeat(${n}, 1fr); --n: ${n}`, role: 'img' });
    const cells = grid.map((c, i) => { const d = el('div', { class: 'rd-c' }); d.dataset.i = i; return d; });
    board.append(...cells);
    const keys = el('div', { class: 'rd-keys' + (k > 4 ? ' is-many' : ''), role: 'group', 'aria-label': t('কোন রং ঢালবেন', 'Colour to pour') });
    const btns = [...Array(k).keys()].map((c) => el('button', { type: 'button', class: 'hp-arc-k rd-' + c, 'aria-label': NAMES[c], text: MARK[c], onclick: () => go(c) }));
    keys.append(...btns);
    stage.append(el('div', { class: 'rd' }, [
        el('div', { class: 'rd-top' }, [left, el('div', { class: 'rd-pct', 'aria-hidden': 'true' }, [bar])]),
        board, keys,
        el('p', { class: 'rd-hint', text: t('বাঁ দিকের উপরের কোণ থেকে রং ছড়ায়। নিচের রঙে বা ছকের যে কোনো ঘরে টোকা দিন।', 'The colour spreads from the top-left corner. Tap a colour below, or any square.') }),
    ]));

    const draw = (fresh) => {
        const own = new Set(mine);
        cells.forEach((d, i) => {
            d.className = 'rd-c rd-' + grid[i] + (own.has(i) ? ' is-mine' : '') + (fresh && fresh.has(i) ? ' is-new' : '');
            d.textContent = MARK[grid[i]];
            if (fresh && fresh.has(i)) d.style.animationDelay = Math.min(240, ((i % n) + Math.floor(i / n)) * 12) + 'ms';
        });
        leftB.textContent = digits(limit - moves);
        bar.style.transform = `scaleX(${mine.length / (n * n)})`;
        btns.forEach((b, c) => b.setAttribute('aria-disabled', String(c === grid[0])));
        board.setAttribute('aria-label', t('ছকের ' + digits(Math.round(mine.length / (n * n) * 100)) + ' ভাগ এক রঙে', Math.round(mine.length / (n * n) * 100) + '% of the board is one colour'));
        ctx.score(Math.round(mine.length / (n * n) * 100) + '%');
    };

    function go(colour) {
        if (over || colour === grid[0] || colour >= k) return false;
        ctx.start();
        const before = new Set(mine);
        pour(grid, colour); moves++;
        mine = region(grid);
        const gained = mine.length - before.size;
        ctx.sound(gained > 5 ? 'pop' : 'tap'); ctx.haptic(gained > 5 ? 18 : 8);
        draw(new Set(mine.filter((c) => !before.has(c))));
        const all = mine.length === n * n, rest = n * n - mine.length;
        if (!all && limit - moves === 1) { left.classList.remove('is-low'); void left.offsetWidth; left.classList.add('is-low'); ctx.near(t('শেষ চাল! বাকি ' + digits(rest) + ' ঘর', 'Last move! ' + rest + ' squares to go')); }
        ctx.announce(t(digits(gained) + ' ঘর এল, ' + digits(limit - moves) + ' চাল বাকি', gained + ' squares gained, ' + (limit - moves) + ' moves left'));
        if (!all && moves < limit) return true;
        over = true;
        const spare = limit - moves;
        ctx.later(() => ctx.finish({
            score: all ? 100 + spare * 20 : Math.round(mine.length / (n * n) * 60),
            won: all, quality: all ? Math.min(1, .7 + spare * .1) : mine.length / (n * n) * .5,
            stars: all ? (moves <= par ? 3 : moves <= par + 2 ? 2 : 1) : 0,
            detail: { moves, limit, size: n },
            title: all ? (moves < par ? t('কম্পিউটারকেও হারালেন!', 'You beat the computer!') : t('গোটা ছক এক রঙে!', 'One colour, edge to edge!')) : rest <= 6 ? t('ইস, একটুর জন্য!', 'So close!') : t('চাল ফুরিয়ে গেল', 'Out of moves'),
            text: all ? t(digits(moves) + ' চালে ভরেছেন; কম্পিউটার ভরেছিল ' + digits(par) + ' চালে।', 'Filled in ' + moves + ' moves; the computer needed ' + par + '.')
                : rest <= 6 ? t('আর মাত্র ' + digits(rest) + ' ঘর বাকি ছিল। আর এক বার?', 'Only ' + rest + ' squares were left. One more go?') : t('বাকি ছিল ' + digits(rest) + ' ঘর। বড় দলগুলো আগে টানুন।', rest + ' squares were left. Pull the big groups in first.'),
            share: all ? t(digits(n) + '×' + digits(n) + ' ছক ' + digits(moves) + ' চালে এক রঙে 🎨', n + '×' + n + ' board flooded in ' + moves + ' moves 🎨') : t('ছকের ' + digits(Math.round(mine.length / (n * n) * 100)) + ' ভাগ ভরেছি', Math.round(mine.length / (n * n) * 100) + '% flooded'),
        }), all ? 450 : 250);
        return true;
    }

    ctx.on(board, 'click', (e) => { const i = e.target.dataset?.i; if (i !== undefined) go(grid[i]); });
    const map = {};
    for (let c = 0; c < k; c++) map[String(c + 1)] = () => go(c);
    ctx.keys(map);
    draw();
    return { redraw: () => draw() };
};

hpArcade.mount('rong-dhalo', { init: (stage, ctx) => play(stage, ctx, false), short: (stage, ctx) => play(stage, ctx, true) });
