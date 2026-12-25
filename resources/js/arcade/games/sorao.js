/* D494: সরাও (Slide): numbered tiles and one gap; slide the tiles until they stand in order.
   Everything is made here. A free game is a chance shuffle that `solvable` has passed (half of all shuffles can
   never be put in order: those are never dealt; a failing one has two tiles swapped, which always mends it).
   A stage of the পথ is the finished board walked `k` slides away, so it certainly comes back in k.
   Tap a tile in the gap's row or column: it slides (with the tiles between). Keys: the arrows. */

const SIZE = { sohoj: 3, majhari: 4, kothin: 5 };
const goal = (n) => [...Array(n * n).keys()].map((i) => (i + 1) % (n * n));
/* Can this board be put in order? Count the pairs that stand the wrong way round; on an even board the gap's row counts too. */
const solvable = (a, n) => {
    const flat = a.filter(Boolean);
    let inv = 0;
    for (let i = 0; i < flat.length; i++) for (let j = i + 1; j < flat.length; j++) if (flat[i] > flat[j]) inv++;
    return n % 2 ? inv % 2 === 0 : (inv + n - Math.floor(a.indexOf(0) / n)) % 2 === 1;
};
/* how far the tiles are from home, in single slides: nobody can finish in fewer */
const far = (a, n) => a.reduce((sum, v, i) => (v ? sum + Math.abs(Math.floor(i / n) - Math.floor((v - 1) / n)) + Math.abs(i % n - (v - 1) % n) : sum), 0);
const shuffle = (rnd, n) => {
    for (;;) {
        const a = rnd.shuffle(goal(n));
        if (!solvable(a, n)) { const [i, j] = a.map((v, k) => (v ? k : -1)).filter((k) => k >= 0); [a[i], a[j]] = [a[j], a[i]]; }
        if (far(a, n) >= n * n) return a;
    }
};
/* the finished board walked k slides away, never straight back */
const walk = (rnd, n, k) => {
    for (;;) {
        const a = goal(n);
        let gap = n * n - 1, last = -1;
        for (let s = 0; s < k; s++) {
            const opts = [gap - n, gap + n, gap % n ? gap - 1 : -1, gap % n < n - 1 ? gap + 1 : -1].filter((p) => p >= 0 && p < n * n && p !== last);
            const p = rnd.pick(opts);
            a[gap] = a[p]; a[p] = 0; last = gap; gap = p;
        }
        if (far(a, n) >= Math.min(k, 4)) return a;      // a walk can come round to where it began: not that one
    }
};

const play = (stage, ctx, n, start, sure) => {
    const { t, el, digits } = ctx;
    // three stars: a path stage inside the slides it was walked away by; a free game inside 3 (small board) or 4 times the distance
    const m = far(start, n), par3 = sure || m * (n === 3 ? 3 : 4), par2 = sure ? sure * 2 : m * (n === 3 ? 5 : 7);
    ctx.css(`
        .so { display: grid; grid-template-columns: minmax(0, 1fr); gap: .7rem; justify-items: center; }
        .so-top { display: flex; width: 100%; align-items: center; justify-content: space-between; gap: .5rem; font-weight: 700; }
        .so-top b { font-family: var(--font-display); font-size: 1.5rem; font-variant-numeric: tabular-nums; color: var(--color-peach); }
        .so-goal { border-radius: 999px; background: var(--color-red); padding: .2rem .9rem; color: #fff; }
        .so-b { position: relative; width: min(100%, 23rem, 52vh); aspect-ratio: 1; border: 3px solid var(--color-sky-light); border-radius: 1rem; background: var(--color-sky-night); touch-action: none; }
        .so-t { position: absolute; top: 0; left: 0; padding: 3px; background: none; transition: transform .12s ease-out; }
        .so-t span { position: relative; display: flex; width: 100%; height: 100%; align-items: center; justify-content: center; border-radius: .7rem; background: var(--color-peach-light); font-family: var(--font-display); font-size: 1.9rem; font-weight: 800; font-variant-numeric: tabular-nums; color: var(--color-navy); box-shadow: inset 0 -4px 0 rgba(19,33,44,.18); }
        .so-b.is-5 .so-t span { font-size: 1.4rem; border-radius: .5rem; }
        .so-t.is-home span { background: var(--color-peach); }
        .so-t.is-home span::after { content: ''; position: absolute; top: 5px; right: 5px; width: 7px; height: 7px; border-radius: 999px; background: var(--color-red); }
        .so-t:focus-visible span { outline: 3px solid #fff; outline-offset: -3px; }
        .so-say { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach-light); }
        .so-acts { display: grid; width: 100%; gap: .5rem; }
        @media (prefers-reduced-motion: reduce) { .so-t { transition: none; } }
    `);
    let a = [...start], moves = 0, over = false, rowsDone = 0;

    const count = el('b');
    const say = el('p', { class: 'so-say', 'aria-live': 'polite' });
    const tiles = {};
    for (let v = 1; v < n * n; v++) tiles[v] = el('button', { type: 'button', class: 'so-t', style: 'width:' + 100 / n + '%;height:' + 100 / n + '%', onclick: () => tap(a.indexOf(v)) }, [el('span', { text: '' })]);
    const board = el('div', { class: 'so-b is-' + n, role: 'group', 'aria-label': t('টালির ছক', 'The tiles') }, Object.values(tiles));
    stage.append(el('div', { class: 'so' }, [
        el('div', { class: 'so-top' }, [el('span', {}, [t('চাল ', 'Slides '), count]), el('span', { class: 'so-goal', text: '★★★ ' + t(digits(par3) + ' চালের মধ্যে', 'within ' + par3) })]),
        board, say,
        el('div', { class: 'so-acts' }, [el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('গোড়া থেকে', 'Start over'), onclick: () => { if (over || !moves) return; a = [...start]; moves = 0; rowsDone = 0; ctx.sound('tap'); draw(); } })]),
    ]));

    const home = () => a.filter((v, i) => v && v === i + 1).length;
    const rows = () => { let r = 0; while (r < n - 1 && a.slice(r * n, r * n + n).every((v, c) => v === r * n + c + 1)) r++; return r; };
    function draw() {
        count.textContent = digits(moves);
        a.forEach((v, i) => {
            if (!v) return;
            const b = tiles[v];
            b.style.transform = 'translate(' + (i % n) * 100 + '%,' + Math.floor(i / n) * 100 + '%)';
            b.firstChild.textContent = digits(v);
            b.classList.toggle('is-home', v === i + 1);
            b.setAttribute('aria-label', t(digits(v) + ', সারি ' + digits(Math.floor(i / n) + 1) + ', ঘর ' + digits(i % n + 1) + (v === i + 1 ? ', ঠিক জায়গায়' : ''), v + ', row ' + (Math.floor(i / n) + 1) + ', place ' + (i % n + 1) + (v === i + 1 ? ', in place' : '')));
        });
        const h = home(), all = n * n - 1;
        if (!over) say.textContent = !moves ? t('ফাঁকা ঘরের পাশের টালিতে টোকা দিন। ১ থেকে পরপর সাজাতে হবে।', 'Tap a tile beside the gap. Put them in order from 1.') : all - h <= 3 && all - h > 0 ? t('আর মাত্র ' + digits(all - h) + 'টা টালি!', 'Only ' + (all - h) + ' tiles to go!') : t('ঠিক জায়গায় ' + digits(h) + ' / ' + digits(all), h + ' of ' + all + ' in place');
    }
    function tap(p) {
        if (over || p < 0) return;
        const gap = a.indexOf(0);
        const sameRow = Math.floor(p / n) === Math.floor(gap / n), sameCol = p % n === gap % n;
        if (p === gap || (!sameRow && !sameCol)) { ctx.sound('bad'); const b = tiles[a[p]]; if (b) { b.firstChild.classList.remove('hp-arc-shake'); void b.offsetWidth; b.firstChild.classList.add('hp-arc-shake'); } return; }
        ctx.start();
        const step = sameRow ? (p < gap ? -1 : 1) : (p < gap ? -n : n);
        for (let q = gap; q !== p; q += step) { a[q] = a[q + step]; moves++; }
        a[p] = 0;
        ctx.sound('tap'); ctx.haptic(8);
        const r = rows();
        if (r > rowsDone && home() < n * n - 1) { rowsDone = r; ctx.toast(t(digits(r) + ' নম্বর সারি তৈরি!', 'Row ' + r + ' is done!'), 'is-good'); ctx.sound('good'); }
        draw();
        if (home() === n * n - 1) end();
    }
    function end() {
        over = true;
        const stars = moves <= par3 ? 3 : moves <= par2 ? 2 : 1;
        Object.values(tiles).forEach((b, i) => ctx.later(() => b.firstChild.classList.add('hp-arc-pop'), ctx.reduced ? 0 : i * 25));
        say.textContent = t('সব টালি জায়গামতো!', 'Every tile is home!');
        ctx.later(() => ctx.finish({
            score: moves, won: true, quality: stars / 3, stars, detail: { n, par: par3 },
            title: stars === 3 ? t('ঝকঝকে! ' + digits(moves) + ' চালে', 'Neat! In ' + moves + ' slides') : t('সাজানো হল!', 'All in order!'),
            // true to the count: how far the three stars were
            text: stars === 3 ? t('তিন তারার সীমা ছিল ' + digits(par3) + ' চাল', 'Three stars needed ' + par3 + ' or fewer') : t('তিন তারা পেতে আর ' + digits(moves - par3) + ' চাল কমাতে হবে। আর একবার?', 'Three stars are ' + (moves - par3) + ' slides away. Once more?'),
            share: t(digits(n) + '×' + digits(n) + ' টালির ছক ' + digits(moves) + ' চালে সাজালাম', 'Put the ' + n + '×' + n + ' tiles in order in ' + moves + ' slides'),
        }), ctx.reduced ? 0 : 500);
    }
    /* an arrow slides the tile that can go that way into the gap */
    const key = (d) => () => { const gap = a.indexOf(0), p = gap - d; if (p < 0 || p >= n * n || (Math.abs(d) === 1 && Math.floor(p / n) !== Math.floor(gap / n))) return true; tap(p); return true; };
    ctx.keys({ ArrowLeft: key(-1), ArrowRight: key(1), ArrowUp: key(-n), ArrowDown: key(n) });
    draw();
    return { redraw: draw };
};

/* how many slides a stage of the পথ is walked away: a few at first, more with every stage */
const depth = (n, s) => Math.round((n === 3 ? 4 : n === 4 ? 6 : 8) + s * (n - 2) * .9);

hpArcade.mount('sorao', {
    init(stage, ctx) {
        const n = SIZE[ctx.level] || 3;
        if (ctx.mode !== 'path') return play(stage, ctx, n, shuffle(ctx.random(), n), 0);
        const k = depth(n, ctx.stage);
        return play(stage, ctx, n, walk(ctx.rng(), n, k), k);
    },
    /* পাঁচমিশালি: a 3×3 board twelve slides from home */
    short: (stage, ctx) => play(stage, ctx, 3, walk(ctx.rng(), 3, 12), 12),
    goal, solvable, far, shuffle, walk, depth, SIZE,
});
