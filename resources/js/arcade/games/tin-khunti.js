/* D494: তিন খুঁটি (Three Pegs): the old tower puzzle. Move the pile of rings to the starred peg, one ring at a time,
   never a larger ring on a smaller one. "খেলা" is the classic tower; on the পথ the rings start scattered over the
   pegs. The fewest moves are worked out for every start before it is shown (the classic count for a tower, and the
   same rule ring by ring for a scattered start), so the target on the screen is exact. */

const play = (stage, ctx, short) => {
    const { t, el, digits } = ctx;
    const base = short ? 3 : { sohoj: 4, majhari: 5, kothin: 6 }[ctx.level] || 4;
    const path = ctx.mode === 'path';
    const n = path ? base + (ctx.stage > 30 ? 1 : 0) : base;
    const R = path ? ctx.rng() : null;
    // fewest moves to bring rings 1..k (1 the smallest) to `goal` from where they stand
    const least = (where, k, goal) => (k === 0 ? 0 : where[k] === goal ? least(where, k - 1, goal) : least(where, k - 1, 3 - where[k] - goal) + 2 ** (k - 1));
    let pegs, goal, par;
    if (path) {
        do {
            const where = [0, ...Array.from({ length: n }, () => R.int(3))];
            goal = R.int(3);
            pegs = [[], [], []];
            for (let k = n; k >= 1; k--) pegs[where[k]].push(k);
            par = least(where, n, goal);
        } while (par < 2 ** (n - 1));
    } else { pegs = [Array.from({ length: n }, (_, i) => n - i), [], []]; goal = 2; par = 2 ** n - 1; }
    const first = pegs.map((p) => p.slice());

    ctx.css(`
        .tk { display: grid; gap: .7rem; }
        .tk-top { display: flex; justify-content: space-between; gap: .5rem; font-weight: 700; }
        .tk-top b { font-family: var(--font-display); font-size: 1.5rem; font-variant-numeric: tabular-nums; }
        .tk-top span:last-child { color: var(--color-peach); }
        .tk-pegs { display: grid; grid-template-columns: repeat(3, 1fr); gap: .3rem; }
        .tk-peg { position: relative; display: flex; flex-direction: column-reverse; align-items: center; gap: 3px; height: calc(var(--n) * 2rem + 5.4rem); border-radius: .8rem; padding-bottom: .55rem; }
        .tk-peg::before { content: ''; position: absolute; bottom: .3rem; left: 50%; width: .5rem; height: calc(100% - 3.2rem); margin-left: -.25rem; border-radius: .3rem .3rem 0 0; background: var(--color-peach-deep); }
        .tk-peg::after { content: ''; position: absolute; bottom: 0; left: 4%; right: 4%; height: .5rem; border-radius: .3rem; background: var(--color-peach-deep); }
        .tk-peg.is-goal { background: rgba(239,192,141,.14); }
        .tk-peg.is-goal i { position: absolute; top: .1rem; font-style: normal; font-size: 1.4rem; color: var(--color-peach); }
        .tk-peg:focus-visible { outline: 3px solid var(--color-sky-light); }
        .tk-ring { position: relative; z-index: 1; display: flex; flex: none; height: 1.8rem; align-items: center; justify-content: center; border: 2px solid var(--color-navy); border-radius: 999px; font-family: var(--font-display); font-weight: 800; line-height: 1; color: var(--color-navy); transition: transform .12s ease-out; }
        .tk-ring.is-up { position: absolute; top: 1.5rem; bottom: auto; }
        .tk-ring.is-in { animation: hp-arc-pop .22s ease-out; }
        .tk-r0 { background: var(--color-red); color: #fff; } .tk-r1 { background: var(--color-peach); } .tk-r2 { background: var(--color-sky-light); } .tk-r3 { background: var(--color-pink); }
        .tk-r4 { background: var(--color-paper); } .tk-r5 { background: var(--color-sky-deep); } .tk-r6 { background: var(--color-peach-deep); }
        .tk-acts { display: grid; grid-template-columns: repeat(3, 1fr); gap: .5rem; }
        .tk-acts .hp-arc-k { font-size: .95rem; }
        .tk-say { text-align: center; color: var(--color-peach-light); }
        @media (prefers-reduced-motion: reduce) { .tk-ring { transition: none; } .tk-ring.is-in { animation: none; } }
    `);

    let pick = -1, moves = 0, over = false, history = [], fresh = -1;
    const movesB = el('b');
    const rack = el('div', { class: 'tk-pegs', style: `--n: ${n}` });
    const undo = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('এক চাল পিছোন', 'Undo'), onclick: () => back() });
    const reset = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('গোড়া থেকে', 'Start over'), onclick: () => { if (over || !history.length) return; pegs = first.map((p) => p.slice()); history = []; moves = 0; pick = -1; draw(); } });
    const quit = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('হাল ছাড়ি', 'Give up'), onclick: () => end(false) });
    stage.append(el('div', { class: 'tk' }, [
        el('p', { class: 'tk-top' }, [el('span', {}, [t('চাল ', 'Moves '), movesB]), el('span', { text: t('সবচেয়ে কম: ' + digits(par), 'Fewest: ' + par) })]),
        rack, el('div', { class: 'tk-acts' }, [undo, reset, quit]),
        el('p', { class: 'tk-say', text: t('সব চাকতি ★ দেওয়া খুঁটিতে আনুন। খুঁটিতে টোকা দিলে উপরের চাকতি ওঠে, আর এক খুঁটিতে টোকা দিলে বসে।', 'Bring every ring to the ★ peg. Tap a peg to lift its top ring, tap another to set it down.') }),
    ]));

    function draw() {
        const held = [...rack.children].indexOf(document.activeElement);
        movesB.textContent = digits(moves);
        rack.replaceChildren(...pegs.map((p, i) => el('button', {
            type: 'button', class: 'tk-peg' + (i === goal ? ' is-goal' : ''), 'aria-pressed': String(pick === i),
            'aria-label': t('খুঁটি ' + digits(i + 1), 'Peg ' + (i + 1)) + (i === goal ? t(' (লক্ষ্য)', ' (the goal)') : '') + ': ' + (p.length ? t('উপরে চাকতি ', 'top ring ') + digits(p[p.length - 1]) + t(', মোট ' + digits(p.length), ', ' + p.length + ' in all') : t('ফাঁকা', 'empty')),
            onclick: () => tap(i),
        }, [...p.map((r, j) => el('span', { class: 'tk-ring tk-r' + ((r - 1) % 7) + (pick === i && j === p.length - 1 ? ' is-up' : '') + (fresh === i && j === p.length - 1 ? ' is-in' : ''), style: `width: ${30 + r * (66 / n)}%`, text: digits(r), 'aria-hidden': 'true' })), i === goal ? el('i', { text: '★', 'aria-hidden': 'true' }) : null])));
        if (held >= 0) rack.children[held].focus({ preventScroll: true });
        fresh = -1;
        undo.disabled = !history.length;
        ctx.score(moves);
    }

    function tap(i) {
        if (over) return;
        const p = pegs[i];
        if (pick === -1) { if (!p.length) return; pick = i; ctx.sound('tap'); ctx.haptic(8); draw(); return; }
        if (pick === i) { pick = -1; draw(); return; }
        const ring = pegs[pick][pegs[pick].length - 1];
        if (p.length && p[p.length - 1] < ring) {
            ctx.sound('bad'); ctx.haptic(30); ctx.toast(t('বড় চাকতি ছোটর উপরে বসে না', 'A larger ring cannot sit on a smaller one'));
            const node = rack.children[i]; node.classList.remove('hp-arc-shake'); void node.offsetWidth; node.classList.add('hp-arc-shake');
            return;
        }
        ctx.start();
        history.push(pegs.map((x) => x.slice()));
        p.push(pegs[pick].pop()); moves++; pick = -1; fresh = i;
        ctx.sound('pop'); ctx.haptic(10);
        draw();
        if (pegs[goal].length === n) { end(true); return; }
        if (pegs[goal].length === n - 1 && i === goal) ctx.near(t('আর একটা চাকতি!', 'One ring to go!'));
        else if (moves === par) ctx.toast(t('কম্পিউটারের হিসেব ফুরোল; তবু শেষ করুন', 'The fewest-moves count is used up; finish anyway'));
    }

    function back() {
        if (over || !history.length) return;
        pegs = history.pop(); pick = -1; moves++;          // a move taken back still counts
        ctx.sound('tap'); draw();
    }

    function end(won) {
        if (over) return;
        if (!won && !moves) { ctx.toast(t('আগে একটা চাল দিয়ে দেখুন', 'Try a move first')); return; }
        over = true;
        const extra = moves - par, score = won ? Math.max(20, Math.round(100 * par / moves)) : 0;
        ctx.later(() => ctx.finish({
            score, won, quality: score / 100, stars: won ? (extra <= 0 ? 3 : moves <= par * 1.25 ? 2 : 1) : 0,
            detail: { moves, par, rings: n },
            title: won ? (extra <= 0 ? t('একটাও বাড়তি চাল নয়!', 'Not one move wasted!') : t('চাকতি সব জায়গামতো!', 'The tower has moved!')) : t('এ বার হল না', 'Not this time'),
            text: won ? (extra <= 0 ? t(digits(n) + 'টা চাকতি ঠিক ' + digits(par) + ' চালে: এর কমে হয়ই না।', n + ' rings in exactly ' + par + ' moves: it cannot be done in fewer.') : t(digits(moves) + ' চাল লেগেছে; ' + digits(par) + ' চালেই হয়। আর ' + digits(extra) + ' চাল কমাতে পারবেন?', moves + ' moves; ' + par + ' is enough. Can you save ' + extra + '?'))
                : t(digits(n) + 'টার মধ্যে ' + digits(pegs[goal].length) + 'টা চাকতি লক্ষ্যের খুঁটিতে ছিল।', pegs[goal].length + ' of ' + n + ' rings were on the goal peg.'),
            share: won ? t(digits(n) + ' চাকতির খুঁটি ' + digits(moves) + ' চালে পার', n + '-ring tower moved in ' + moves + ' moves') : t('তিন খুঁটিতে হাত পাকাচ্ছি', 'Practising Three Pegs'),
        }), won ? 450 : 0);
    }

    ctx.keys({ 1: () => tap(0), 2: () => tap(1), 3: () => tap(2), Backspace: () => back(), Escape: () => { pick = -1; draw(); } });
    draw();
    return { redraw: draw };
};

hpArcade.mount('tin-khunti', { init: (stage, ctx) => play(stage, ctx, false), short: (stage, ctx) => play(stage, ctx, true) });
