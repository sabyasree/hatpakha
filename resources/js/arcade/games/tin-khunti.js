/* D494: তিন খুঁটি (Three Pegs): rings on pegs, one ring at a time, never a larger ring on a smaller one.
   Reworked after the play-test: no round is the textbook tower. The rings start scattered, and a round has one of
   several rules: all to the ★ peg; two colours, each to its own peg; no two rings of one colour touching; a fourth,
   short peg that holds one ring. Every start is found by a breadth-first search over ALL positions of that rule set
   (at most 4^7), walked out from the finished position: so the "fewest moves" on the screen is exact, the puzzle can
   always be finished, and "একটা চাল দেখাও" shows a move that is truly on a shortest way. */

const RINGS = { sohoj: 4, majhari: 5, kothin: 6 };
// the rules a round may have, by level. two: two colours, two home pegs; alt: like colours never touch; short: a 4th peg for one ring
const KINDS = {
    sohoj: [{}, { two: 1 }],
    majhari: [{}, { two: 1 }, { alt: 1 }],
    kothin: [{ short: 1 }, { short: 1, two: 1 }, { short: 1, alt: 1 }],
};
const RANGE = { sohoj: [6, 12], majhari: [10, 18], kothin: [12, 22] };      // fewest moves a round may need

/* A puzzle from chance `R`: { n, P, cap, col, home, where, par, dist, kind }. where[r] = the peg of ring r+1 (ring 1 the smallest). */
const deal = (R, n, kind, lo, hi) => {
    const P = kind.short ? 4 : 3, size = P ** n;
    const cap = Array.from({ length: P }, (_, p) => (kind.short && p === 3 ? 1 : n));
    for (;;) {
        // colours: by size turn about (alt), or dealt (two) with two or more of each
        let col = Array.from({ length: n }, (_, r) => (kind.alt ? r % 2 : 0));
        if (kind.two) { do col = col.map(() => R.int(2)); while (Math.min(col.filter(Boolean).length, n - col.filter(Boolean).length) < Math.min(2, n >> 1)); }
        const pegs = R.shuffle([0, 1, 2]);
        const home = col.map((c) => (kind.two ? pegs[c] : pegs[0]));
        // every position this rule set allows, and its distance from the finished one
        const dist = new Int16Array(size).fill(-1);
        const start = home.reduce((s, p, r) => s + p * P ** r, 0);
        const queue = [start];
        dist[start] = 0;
        for (let q = 0; q < queue.length; q++) for (const nx of moves(queue[q], n, P, cap, col, kind.alt)) if (dist[nx[0]] < 0) { dist[nx[0]] = dist[queue[q]] + 1; queue.push(nx[0]); }
        const far = dist[queue[queue.length - 1]], a = Math.min(lo, far), b = Math.min(hi, far);
        const fit = queue.filter((s) => dist[s] >= a && dist[s] <= b);
        if (!fit.length) continue;
        const s = R.pick(fit);
        return { n, P, cap, col, home, kind, dist, par: dist[s], where: Array.from({ length: n }, (_, r) => Math.floor(s / P ** r) % P) };
    }
};
/* the legal moves from position s: [next position, ring, from, to] */
function moves(s, n, P, cap, col, alt) {
    const top = Array(P).fill(-1), count = Array(P).fill(0), out = [];
    for (let r = n - 1; r >= 0; r--) { const p = Math.floor(s / P ** r) % P; top[p] = r; count[p]++; }
    for (let p = 0; p < P; p++) {
        const r = top[p];
        if (r < 0) continue;
        for (let q = 0; q < P; q++) {
            if (q === p || count[q] >= cap[q] || (top[q] >= 0 && (top[q] < r || (alt && col[top[q]] === col[r])))) continue;
            out.push([s + (q - p) * P ** r, r, p, q]);
        }
    }
    return out;
}

const play = (stage, ctx, short) => {
    const { t, el, digits } = ctx;
    const path = ctx.mode === 'path', level = short ? 'sohoj' : ctx.level in RINGS ? ctx.level : 'sohoj';
    const R = path || short ? ctx.rng() : ctx.random();
    let n = RINGS[level], [lo, hi] = RANGE[level], kind;
    if (path) {
        // the পথ: ten stages to a theme, each theme climbing; every tenth stage has one ring more
        const s = ctx.stage - 1, block = Math.floor(s / 10) % 6, step = s % 10, list = KINDS[level];
        kind = block < list.length ? list[block] : list[(block + step) % list.length];
        if (level !== 'kothin' && block >= 3) kind = { ...kind, short: block === 3 || step % 2 ? 1 : 0 };      // the short peg arrives in the fourth theme
        if (step === 9) n++;
        const span = hi - lo, from = lo + Math.round(span * step / 12) + (block > 3 ? 2 : 0);
        lo = from; hi = from + 2 + (step === 9 ? 3 : 0);
    } else if (short) { kind = R.pick(KINDS.sohoj); lo = 5; hi = 8; } else kind = R.pick(KINDS[level]);
    const Z = deal(R, n, kind, lo, hi), { P, cap, col, home, par } = Z;
    const key = (w) => w.reduce((s, p, r) => s + p * P ** r, 0);
    const first = Z.where.slice();
    const tinted = kind.two || kind.alt, MARK = ['●', '◆'];

    ctx.css(`
        .tk { display: grid; gap: .6rem; }
        .tk-top { display: flex; justify-content: space-between; gap: .5rem; font-weight: 700; }
        .tk-top b { font-family: var(--font-display); font-size: 1.5rem; font-variant-numeric: tabular-nums; }
        .tk-top span:last-child { color: var(--color-peach); }
        .tk-rule { border-radius: .7rem; background: rgba(255,255,255,.08); padding: .35rem .7rem; text-align: center; font-weight: 700; color: var(--color-peach-light); }
        .tk-pegs { display: grid; grid-template-columns: repeat(var(--p), 1fr); gap: .25rem; }
        .tk-peg { position: relative; display: flex; flex-direction: column-reverse; align-items: center; gap: 3px; height: calc(var(--n) * 2rem + 4.6rem); border-radius: .8rem; padding-bottom: .55rem; }
        .tk-peg::before { content: ''; position: absolute; bottom: .3rem; left: 50%; width: .5rem; height: calc(100% - 3.2rem); margin-left: -.25rem; border-radius: .3rem .3rem 0 0; background: var(--color-peach-deep); }
        .tk-peg.is-short::before { height: 3.4rem; }
        .tk-peg::after { content: ''; position: absolute; bottom: 0; left: 4%; right: 4%; height: .5rem; border-radius: .3rem; background: var(--color-peach-deep); }
        .tk-peg.is-goal { background: rgba(239,192,141,.14); }
        .tk-peg.is-hint { outline: 3px dashed var(--color-peach); outline-offset: -3px; }
        .tk-peg i { position: absolute; top: .1rem; font-style: normal; font-size: 1.3rem; line-height: 1.4; color: var(--color-peach); }
        .tk-peg i.is-a { color: var(--color-pink); } .tk-peg i.is-b { color: var(--color-sky-light); }
        .tk-peg i.is-s { top: auto; bottom: 4.2rem; font-size: .8rem; font-weight: 700; color: var(--color-peach-light); }
        .tk-peg:focus-visible { outline: 3px solid var(--color-sky-light); }
        .tk-ring { position: relative; z-index: 1; display: flex; flex: none; height: 1.8rem; align-items: center; justify-content: center; border: 2px solid var(--color-navy); border-radius: 999px; font-family: var(--font-display); font-size: .95rem; font-weight: 800; line-height: 1; white-space: nowrap; color: var(--color-navy); }
        .tk-ring.is-up { position: absolute; top: 1.7rem; bottom: auto; }
        .tk-ring.is-in { animation: hp-arc-pop .22s ease-out; }
        .tk-r0 { background: var(--color-red); color: #fff; } .tk-r1 { background: var(--color-peach); } .tk-r2 { background: var(--color-sky-light); } .tk-r3 { background: var(--color-pink); }
        .tk-r4 { background: var(--color-paper); } .tk-r5 { background: var(--color-sky-deep); } .tk-r6 { background: var(--color-peach-deep); }
        .tk-ca { background: var(--color-red); color: #fff; } .tk-cb { background: var(--color-sky-light); border-style: double; border-width: 4px; }
        .tk-acts { display: grid; grid-template-columns: repeat(2, 1fr); gap: .5rem; }
        .tk-acts .hp-arc-k { font-size: .95rem; }
        .tk-say { min-height: 1.5rem; text-align: center; color: var(--color-peach-light); }
        @media (prefers-reduced-motion: reduce) { .tk-ring.is-in { animation: none; } }
    `);

    let where = first.slice(), pick = -1, count = 0, over = false, history = [], fresh = -1, hints = 0, hint = null;
    const stacks = () => { const p = Array.from({ length: P }, () => []); for (let r = n - 1; r >= 0; r--) p[where[r]].push(r); return p; };
    const movesB = el('b');
    const rack = el('div', { class: 'tk-pegs', style: `--n: ${n}; --p: ${P}` });
    const say = el('p', { class: 'tk-say', 'aria-live': 'polite', text: t('খুঁটিতে টোকা দিলে উপরের চাকতি ওঠে, আর এক খুঁটিতে টোকা দিলে বসে।', 'Tap a peg to lift its top ring, tap another to set it down.') });
    const undo = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('এক চাল পিছোন', 'Undo'), onclick: () => back() });
    const reset = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('গোড়া থেকে', 'Start over'), onclick: () => { if (over || !history.length) return; where = first.slice(); history = []; count = 0; pick = -1; hint = null; draw(); } });
    const show = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('একটা চাল দেখাও', 'Show a move'), onclick: () => help() });
    const quit = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('হাল ছাড়ি', 'Give up'), onclick: () => end(false) });
    const rule = kind.two ? t('দু\'রঙা: ● চাকতি ● খুঁটিতে, ◆ চাকতি ◆ খুঁটিতে।', 'Two colours: ● rings to the ● peg, ◆ rings to the ◆ peg.')
        : kind.alt ? t('সব চাকতি ★ খুঁটিতে। একই চিহ্নের দুটো চাকতি গায়ে গায়ে বসে না।', 'All rings to the ★ peg. Two rings with the same mark never touch.')
            : t('ছড়ানো চাকতি সব ★ খুঁটিতে আনুন।', 'Bring the scattered rings to the ★ peg.');
    stage.append(el('div', { class: 'tk' }, [
        el('p', { class: 'tk-top' }, [el('span', {}, [t('চাল ', 'Moves '), movesB]), el('span', { text: t('সবচেয়ে কম: ' + digits(par), 'Fewest: ' + par) })]),
        el('p', { class: 'tk-rule', text: rule + (kind.short ? t(' ছোট খুঁটিতে একটাই চাকতি ধরে।', ' The short peg holds one ring.') : '') }),
        rack, el('div', { class: 'tk-acts' }, [undo, show, reset, quit]), say,
    ]));
    const name = (p) => t('খুঁটি ' + digits(p + 1), 'peg ' + (p + 1));

    function draw() {
        const held = [...rack.children].indexOf(document.activeElement), pegs = stacks();
        movesB.textContent = digits(count);
        rack.replaceChildren(...pegs.map((p, i) => {
            const goalA = kind.two ? home.some((h, r) => h === i && col[r] === 0) : home[0] === i, goalB = kind.two && home.some((h, r) => h === i && col[r] === 1);
            return el('button', {
                type: 'button', class: 'tk-peg' + (goalA || goalB ? ' is-goal' : '') + (cap[i] < n ? ' is-short' : '') + (hint && (hint[2] === i || hint[3] === i) ? ' is-hint' : ''), 'aria-pressed': String(pick === i),
                'aria-label': name(i) + (goalA || goalB ? t(' (লক্ষ্য' + (kind.two ? ' ' + MARK[goalB ? 1 : 0] : '') + ')', ' (a goal' + (kind.two ? ' ' + MARK[goalB ? 1 : 0] : '') + ')') : '') + (cap[i] < n ? t(' (ছোট)', ' (short)') : '') + ': ' + (p.length ? t('উপরে চাকতি ', 'top ring ') + digits(p[p.length - 1] + 1) + (tinted ? ' ' + MARK[col[p[p.length - 1]]] : '') + t(', মোট ' + digits(p.length), ', ' + p.length + ' in all') : t('ফাঁকা', 'empty')),
                onclick: () => tap(i),
            }, [
                ...p.map((r, j) => el('span', { class: 'tk-ring ' + (tinted ? (col[r] ? 'tk-cb' : 'tk-ca') : 'tk-r' + (r % 7)) + (pick === i && j === p.length - 1 ? ' is-up' : '') + (fresh === i && j === p.length - 1 ? ' is-in' : ''), style: `width: ${32 + (r + 1) * (64 / n)}%`, text: (tinted ? MARK[col[r]] : '') + digits(r + 1), 'aria-hidden': 'true' })),
                goalA || goalB ? el('i', { class: kind.two ? (goalB ? 'is-b' : 'is-a') : '', text: kind.two ? MARK[goalB ? 1 : 0] : '★', 'aria-hidden': 'true' }) : null,
                cap[i] < n ? el('i', { class: 'is-s', text: t('ছোট', 'short'), 'aria-hidden': 'true' }) : null,
            ]);
        }));
        if (held >= 0) rack.children[held].focus({ preventScroll: true });
        fresh = -1;
        undo.disabled = !history.length;
        ctx.score(count);
    }

    function tap(i) {
        if (over) return;
        const pegs = stacks(), p = pegs[i];
        if (pick === -1) { if (!p.length) return; pick = i; ctx.sound('tap'); ctx.haptic(8); draw(); return; }
        if (pick === i) { pick = -1; draw(); return; }
        const ring = pegs[pick][pegs[pick].length - 1], on = p.length ? p[p.length - 1] : -1;
        const why = p.length >= cap[i] ? t('ছোট খুঁটিতে একটাই চাকতি ধরে', 'The short peg holds one ring only')
            : on >= 0 && on < ring ? t('বড় চাকতি ছোটর উপরে বসে না', 'A larger ring cannot sit on a smaller one')
                : on >= 0 && kind.alt && col[on] === col[ring] ? t('একই চিহ্নের দুটো চাকতি গায়ে গায়ে বসে না', 'Two rings with the same mark cannot touch') : '';
        if (why) {
            ctx.sound('bad'); ctx.haptic(30); say.textContent = why + '।';
            const node = rack.children[i]; node.classList.remove('hp-arc-shake'); void node.offsetWidth; node.classList.add('hp-arc-shake');
            return;
        }
        ctx.start();
        history.push(where.slice());
        where[ring] = i; count++; pick = -1; fresh = i; hint = null;
        ctx.sound('pop'); ctx.haptic(10);
        draw();
        const left = Z.dist[key(where)];
        if (!left) { end(true); return; }
        say.textContent = left === 1 ? t('আর একটা চাল!', 'One move to go!') : count === par ? t('সবচেয়ে কম চালের হিসেব ফুরোল; তবু শেষ করুন, বা পিছিয়ে অন্য পথ দেখুন।', 'The fewest-moves count is used up; finish anyway, or step back and try another way.') : t('এখান থেকে অন্তত ' + digits(left) + ' চাল লাগবে।', 'At least ' + left + ' more moves from here.');
        if (left === 1) ctx.near(t('আর একটা চাল!', 'One move to go!'));
    }

    function back() {
        if (over || !history.length) return;
        where = history.pop(); pick = -1; count--; hint = null;          // stepping back is free: this is a thinking game
        ctx.sound('tap'); draw();
        say.textContent = t('এক চাল পিছোলেন।', 'One move taken back.');
    }

    function help() {
        if (over) return;
        const here = key(where), best = moves(here, n, P, cap, col, kind.alt).find((m) => Z.dist[m[0]] === Z.dist[here] - 1);
        if (!best) return;
        hints++; hint = best; pick = -1;
        ctx.sound('tap'); draw();
        say.textContent = t(digits(best[1] + 1) + ' নম্বর চাকতিটা ' + name(best[2]) + ' থেকে ' + name(best[3]) + '-তে নিন। (চাল দেখলে তিন তারা হয় না)', 'Take ring ' + (best[1] + 1) + ' from ' + name(best[2]) + ' to ' + name(best[3]) + '. (A shown move rules out three stars)');
    }

    function end(won) {
        if (over) return;
        if (!won && !count) { ctx.toast(t('আগে একটা চাল দিয়ে দেখুন', 'Try a move first')); return; }
        over = true;
        const extra = count - par, score = won ? Math.max(20, Math.round(100 * par / count) - hints * 5) : 0, homeNow = where.filter((p, r) => p === home[r]).length;
        const stars = won ? (extra <= 0 && !hints ? 3 : count <= par + Math.max(2, par >> 2) ? 2 : 1) : 0;
        ctx.later(() => ctx.finish({
            score, won, quality: score / 100, stars,
            detail: { moves: count, par, rings: n, hints },
            title: won ? (stars === 3 ? t('একটাও বাড়তি চাল নয়!', 'Not one move wasted!') : t('চাকতি সব জায়গামতো!', 'Every ring is home!')) : t('এ বার হল না', 'Not this time'),
            text: won ? (extra <= 0 ? t(digits(n) + 'টা চাকতি ঠিক ' + digits(par) + ' চালে: এর কমে হয়ই না।', n + ' rings in exactly ' + par + ' moves: it cannot be done in fewer.') + (hints ? t(' চাল না দেখে পারলে তিন তারা!', ' Without a shown move it is three stars!') : '') : t(digits(count) + ' চাল লেগেছে; ' + digits(par) + ' চালেই হয়। আর ' + digits(extra) + ' চাল কমাতে পারবেন?', count + ' moves; ' + par + ' is enough. Can you save ' + extra + '?'))
                : t(digits(n) + 'টার মধ্যে ' + digits(homeNow) + 'টা চাকতি নিজের খুঁটিতে ছিল; সবচেয়ে কম ' + digits(par) + ' চালে হত।', homeNow + ' of ' + n + ' rings were on their peg; ' + par + ' moves would have done it.'),
            share: won ? t(digits(n) + ' চাকতির ধাঁধা ' + digits(count) + ' চালে মেলালাম (সবচেয়ে কম ' + digits(par) + ')', 'Solved a ' + n + '-ring peg puzzle in ' + count + ' moves (fewest ' + par + ')') : t('তিন খুঁটিতে হাত পাকাচ্ছি', 'Practising Three Pegs'),
        }), won ? 450 : 0);
    }

    ctx.keys({ 1: () => tap(0), 2: () => tap(1), 3: () => tap(2), 4: () => { if (P > 3) tap(3); }, Backspace: () => back(), h: () => help(), Escape: () => { pick = -1; draw(); } });
    draw();
    if (ctx.test) stage.hp = { Z, state: () => where.slice(), moves: () => moves(key(where), n, P, cap, col, kind.alt) };
    return { redraw: draw };
};

hpArcade.mount('tin-khunti', { init: (stage, ctx) => play(stage, ctx, false), short: (stage, ctx) => play(stage, ctx, true), deal, moves, RINGS, KINDS, RANGE });
