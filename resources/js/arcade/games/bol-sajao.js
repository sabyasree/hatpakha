/* D494: বল সাজাও (Sort the Balls): balls of several colours are mixed up in glass tubes; move them, top ball first,
   until every tube holds one colour. A ball goes into an empty tube or onto a ball of its own colour.
   Every deal is solved by the file itself before it is shown (a depth-first search, the best of twelve tries gives the
   computer's count), so no deal is a dead end from the start. Each colour carries its own mark. */

const CAP = 4;
const play = (stage, ctx, short) => {
    const { t, el, digits } = ctx;
    const LV = { sohoj: [4, 2], majhari: [6, 2], kothin: [7, 2] };
    const [k, spare] = short ? [4, 2] : LV[ctx.level] || LV.sohoj;
    const R = ctx.mode === 'path' ? ctx.rng() : ctx.random();
    const NAMES = [t('লাল', 'red'), t('আকাশি', 'sky'), t('পিচ', 'peach'), t('গোলাপি', 'pink'), t('সাদা', 'white'), t('নীল', 'blue'), t('গাঢ় নীল', 'dark')];
    const MARK = ['●', '▲', '■', '◆', '★', '✚', '♥'];

    ctx.css(`
        .bs { display: grid; gap: .7rem; }
        .bs-top { display: flex; align-items: center; justify-content: space-between; font-weight: 700; }
        .bs-top b { font-family: var(--font-display); font-size: 1.5rem; font-variant-numeric: tabular-nums; }
        .bs-top span:last-child { color: var(--color-peach); }
        .bs-rack { display: grid; grid-template-columns: repeat(var(--cols), minmax(0, 3.25rem)); justify-content: center; gap: 1.8rem .4rem; padding-top: 1.4rem; }
        .bs-tube { position: relative; display: flex; flex-direction: column-reverse; align-items: center; gap: 3px; width: 100%; height: calc(4 * 2.6rem + 1.3rem); border: 3px solid var(--color-paper); border-top: 0; border-radius: 0 0 1.7rem 1.7rem; background: rgba(255,255,255,.07); padding: 0 0 5px; }
        .bs-tube::before { content: ''; position: absolute; top: -3px; left: -7px; right: -7px; height: 3px; border-radius: 3px; background: var(--color-paper); }
        .bs-tube.is-full { border-color: var(--color-peach); background: rgba(239,192,141,.22); }
        .bs-tube.is-full::before { background: var(--color-peach); }
        .bs-tube.is-full::after { content: '✓'; position: absolute; top: -1.5rem; font-weight: 800; color: var(--color-peach); }
        .bs-tube:focus-visible { outline: 3px solid var(--color-sky-light); outline-offset: 6px; }
        .bs-ball { display: flex; flex: none; width: min(2.45rem, 100% - 8px); aspect-ratio: 1; align-items: center; justify-content: center; border: 2px solid var(--color-navy); border-radius: 999px; font-size: 1.1rem; line-height: 1; color: var(--color-navy); transition: transform .12s ease-out; }
        .bs-ball.is-up { transform: translateY(-1.5rem); }
        .bs-ball.is-in { animation: hp-arc-pop .22s ease-out; }
        .bs-b0 { background: var(--color-red); color: #fff; } .bs-b1 { background: var(--color-sky-light); } .bs-b2 { background: var(--color-peach); }
        .bs-b3 { background: var(--color-pink); } .bs-b4 { background: var(--color-paper); } .bs-b5 { background: var(--color-sky-deep); }
        .bs-b6 { border-color: var(--color-paper); background: var(--color-navy); color: #fff; }
        .bs-acts { display: grid; grid-template-columns: repeat(3, 1fr); gap: .5rem; }
        .bs-acts .hp-arc-k { font-size: .95rem; }
        /* D509: a small phone: lower tubes, so two rows of them and the tool row stay in the first screen */
        @media (max-width: 380px) and (max-height: 680px) { .bs { gap: .4rem; } .bs-rack { gap: 1.5rem .4rem; padding-top: 1.2rem; } .bs-tube { height: calc(4 * 2.4rem + 1rem); } .bs-ball { width: min(2.25rem, 100% - 8px); font-size: 1rem; } }
        @media (prefers-reduced-motion: reduce) { .bs-ball { transition: none; } .bs-ball.is-in { animation: none; } }
    `);

    const full = (tb) => tb.length === CAP && tb.every((b) => b === tb[0]);
    const same = (tb) => tb.every((b) => b === tb[0]);
    /* the computer's own go: how many moves (a run of equal balls moved together counts once), or null */
    const solve = (start) => {
        const seen = new Set(), path = [];
        let nodes = 0;
        const dfs = (ts) => {
            if (ts.every((x) => !x.length || full(x))) return true;
            if (++nodes > 20000) return false;
            const key = ts.map((x) => x.join('')).sort().join('|');
            if (seen.has(key)) return false;
            seen.add(key);
            const empty = ts.findIndex((x) => !x.length), moves = [];
            ts.forEach((A, a) => {
                if (!A.length || full(A)) return;
                const ball = A[A.length - 1];
                ts.forEach((B, b) => {
                    if (a === b || B.length === CAP) return;
                    if (!B.length) { if (b === empty && !same(A)) moves.push([a, b, 1, R()]); } else if (B[B.length - 1] === ball) moves.push([a, b, same(B) ? -B.length : 0, R()]);
                });
            });
            moves.sort((x, y) => x[2] - y[2] || x[3] - y[3]);
            for (const [a, b] of moves) {
                ts[b].push(ts[a].pop()); path.push(a * 16 + b);
                if (dfs(ts)) return true;
                ts[a].push(ts[b].pop()); path.pop();
            }
            return false;
        };
        return dfs(start.map((x) => x.slice())) ? path.filter((m, i) => !i || m !== path[i - 1]).length : null;
    };
    let tubes, par = null;
    while (par === null) {
        const balls = R.shuffle([...Array(k * CAP).keys()].map((i) => i % k));
        tubes = [...Array(k + spare).keys()].map((i) => (i < k ? balls.slice(i * CAP, i * CAP + CAP) : []));
        if (tubes.some(full)) continue;
        for (let i = 0; i < 12; i++) { const p = solve(tubes); if (p !== null && (par === null || p < par)) par = p; }
    }
    const first = tubes.map((x) => x.slice());
    let pick = -1, moves = 0, over = false, history = [], fresh = -1;

    const movesB = el('b');
    const rack = el('div', { class: 'bs-rack', style: `--cols: ${k + spare <= 6 ? k + spare : Math.ceil((k + spare) / 2)}` });
    const { undo, restart: reset, stop: quit } = ctx.tools({ undo: () => back(), restart: () => { if (over || !history.length) return; tubes = first.map((x) => x.slice()); history = []; moves = 0; pick = -1; draw(); }, stop: () => end(false) }).btn;
    stage.append(el('div', { class: 'bs' }, [
        el('p', { class: 'bs-top' }, [el('span', {}, [t('চাল ', 'Moves '), movesB]), el('span', { text: t('কম্পিউটার: ' + digits(par) + ' চাল', 'Computer: ' + par + ' moves') })]),
        rack,
    ]));

    function draw() {
        movesB.textContent = digits(moves);
        const held = [...rack.children].indexOf(document.activeElement);
        rack.replaceChildren(...tubes.map((tb, i) => el('button', {
            type: 'button', class: 'bs-tube' + (full(tb) ? ' is-full' : ''), 'aria-pressed': String(pick === i),
            'aria-label': t('নল ' + digits(i + 1) + ': ', 'Tube ' + (i + 1) + ': ') + (tb.length ? [...tb].reverse().map((b) => NAMES[b]).join(', ') : t('ফাঁকা', 'empty')),
            onclick: () => tap(i),
        }, tb.map((b, j) => el('span', { class: 'bs-ball bs-b' + b + (pick === i && j === tb.length - 1 ? ' is-up' : '') + (fresh === i && j === tb.length - 1 ? ' is-in' : ''), text: MARK[b], 'aria-hidden': 'true' })))));
        if (held >= 0) rack.children[held].focus({ preventScroll: true });
        fresh = -1;
        undo.disabled = !history.length;
        ctx.score(tubes.filter(full).length + '/' + k);
    }

    function tap(i) {
        if (over) return;
        const tb = tubes[i];
        if (pick === -1) {
            if (!tb.length || full(tb)) { if (tb.length) ctx.toast(t('এই নল সাজানো হয়ে গেছে', 'This tube is done')); return; }
            pick = i; ctx.sound('tap'); ctx.haptic(8); draw(); return;
        }
        if (pick === i) { pick = -1; draw(); return; }
        const from = tubes[pick], ball = from[from.length - 1];
        if (tb.length === CAP || (tb.length && tb[tb.length - 1] !== ball)) {
            ctx.sound('bad'); ctx.haptic(30);
            ctx.toast(tb.length === CAP ? t('ওই নল ভরা: আর বল ধরে না', 'That tube is full') : t('উপরের বলের রং মেলেনি: ওখানে বসবে না', 'The top ball is another colour: it cannot go there'));
            // a tap on another tube with balls: take that one up instead
            if (tb.length && !full(tb)) { pick = i; draw(); } else { const node = rack.children[i]; node.classList.remove('hp-arc-shake'); void node.offsetWidth; node.classList.add('hp-arc-shake'); }
            return;
        }
        ctx.start();
        history.push(tubes.map((x) => x.slice()));
        // the whole run of equal balls on top moves together, as far as there is room: one move
        while (from.length && from[from.length - 1] === ball && tb.length < CAP) tb.push(from.pop());
        moves++; pick = -1; fresh = i;
        const made = full(tb);
        ctx.sound(made ? 'good' : 'pop'); ctx.haptic(made ? [15, 30, 15] : 10);
        if (made) ctx.announce(t(NAMES[ball] + ' নল সাজানো হল', 'The ' + NAMES[ball] + ' tube is sorted'));
        draw();
        if (tubes.every((x) => !x.length || full(x))) { end(true); return; }
        const stuck = !tubes.some((A, a) => A.length && !full(A) && tubes.some((B, b) => a !== b && B.length < CAP && (!B.length || B[B.length - 1] === A[A.length - 1])));
        if (stuck) ctx.near(t('আর চাল নেই! এক চাল পিছোন', 'No move left! Take one back'));
        else if (made && tubes.filter(full).length === k - 1) ctx.near(t('আর একটা নল!', 'One tube to go!'));
    }

    function back() {
        if (over || !history.length) return;
        tubes = history.pop(); pick = -1; moves++;          // a move taken back still counts: think first
        ctx.sound('tap'); draw();
    }

    function end(won) {
        if (over) return;
        const sorted = tubes.filter(full).length;
        if (!won && !moves) { ctx.toast(t('আগে একটা চাল দিয়ে দেখুন', 'Try a move first')); return; }
        over = true;
        const extra = Math.max(0, moves - par);
        ctx.later(() => ctx.finish({
            score: won ? Math.max(60, 200 - extra * 5) : sorted * 10,
            won, quality: won ? Math.max(.4, 1 - extra * .03) : 0,
            stars: won ? (extra <= 0 ? 3 : extra <= 5 ? 2 : 1) : 0,
            detail: { moves, par, colours: k },
            title: won ? (moves < par ? t('কম্পিউটারকেও হারালেন!', 'You beat the computer!') : t('সব রং নিজের নলে!', 'Every colour in its tube!')) : t('এবার হল না', 'Not this time'),
            text: won ? t(digits(moves) + ' চালে সাজিয়েছেন; কম্পিউটারের লেগেছিল ' + digits(par) + '।', 'Sorted in ' + moves + ' moves; the computer needed ' + par + '.') + (extra > 0 && extra <= 8 ? t(' আর ' + digits(extra) + ' চাল কমালেই তিন তারা!', ' ' + extra + ' fewer and it is three stars!') : '')
                : t(digits(k) + 'টার মধ্যে ' + digits(sorted) + 'টা নল সাজিয়েছিলেন।', 'You had sorted ' + sorted + ' of ' + k + ' tubes.'),
            share: won ? t(digits(k) + ' রঙের বল ' + digits(moves) + ' চালে সাজালাম', k + ' colours sorted in ' + moves + ' moves') : t(digits(sorted) + 'টা নল সাজিয়েছি', sorted + ' tubes sorted'),
        }), won ? 500 : 0);
    }

    const map = { Backspace: () => back(), Escape: () => { pick = -1; draw(); } };
    tubes.forEach((_, i) => { map[String(i + 1)] = () => tap(i); });
    ctx.keys(map);
    draw();
    return { redraw: draw };
};

hpArcade.mount('bol-sajao', { init: (stage, ctx) => play(stage, ctx, false), short: (stage, ctx) => play(stage, ctx, true) });
