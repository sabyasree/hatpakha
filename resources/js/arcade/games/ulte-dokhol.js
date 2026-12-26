/* D494: উল্টে দখল (Flip and Capture) on an eight-by-eight board. Put a কড়ি down so that one or more straight
   rows of the other side's কড়ি lie caught between the new one and another of your own: every caught কড়ি turns
   over and becomes yours. A move must turn at least one over; a side with no such move loses its turn; when
   neither can move, the side with more কড়ি wins. Two players on one phone, or the computer at three strengths
   (minimax with alpha-beta cuts; at কঠিন it counts the last moves out to the end). Own look: a night-blue
   board, red and peach কড়ি. */

/* ---- the two-player kit. A game file may not share a module with another (each is its own small chunk), so these
   lines are the same in every game of the দু'জনে shelf: the two name chips with the running tally, the choice
   "with the computer / two players", a new-game button, arrow keys over the board, and the end of a game. ---- */
const KIT_CSS = `
.dv { display: grid; gap: .5rem; max-width: 26rem; margin-inline: auto; }
.dv-who { display: grid; grid-auto-flow: column; grid-auto-columns: 1fr; gap: .4rem; }
.dv-chip { display: flex; align-items: center; gap: .4rem; min-width: 0; border: 2px solid rgba(255,255,255,.28); border-radius: .9rem; padding: .3rem .5rem; line-height: 1.2; transition: transform .15s; }
.dv-who.is-many { grid-auto-flow: row; grid-template-columns: 1fr 1fr; }
.dv-chip.is-on { border-color: var(--color-peach); background: rgba(255,255,255,.12); transform: translateY(-2px); box-shadow: 0 3px 0 var(--color-peach); }
.dv-chip span { min-width: 0; flex: 1; }
.dv-chip b { display: block; overflow: hidden; font-size: .95rem; text-overflow: ellipsis; white-space: nowrap; }
.dv-chip small { display: block; min-height: 1rem; font-size: .8rem; color: var(--color-peach-light); white-space: nowrap; }
.dv-chip em { font-family: var(--font-display); font-size: 1.35rem; font-style: normal; font-weight: 800; color: var(--color-peach); }
.dv-pc { display: inline-flex; flex: none; width: 1.5rem; height: 1.5rem; align-items: center; justify-content: center; border: 2px solid #fff; border-radius: 999px; font-style: normal; font-weight: 800; line-height: 1; }
.dv-a { background: var(--color-red); }
.dv-b { background: radial-gradient(circle, var(--color-navy) 0 26%, var(--color-peach) 29%); }
.dv-c { background: radial-gradient(circle, #fff 0 26%, var(--color-sky-deep) 29%); }
.dv-d { background: conic-gradient(var(--color-pink) 0 25%, #fff 0 50%, var(--color-pink) 0 75%, #fff 0); }
.dv-msg { min-height: 1.6rem; text-align: center; font-weight: 700; color: var(--color-peach-light); }
.dv-opts, .dv-foot { display: flex; flex-wrap: wrap; justify-content: center; gap: .4rem .8rem; }
.dv-opts:empty { display: none; }
.dv .hp-arc-row { gap: .3rem; }
.dv-opts .hp-arc-k, .dv-foot .hp-arc-k { min-height: 44px; padding: 0 .75rem; font-family: var(--font-sans); font-size: .95rem; }
.dv-body { position: relative; }
.dv-body button { -webkit-tap-highlight-color: transparent; }
.dv-pop { animation: hp-arc-pop .28s ease-out; }
.dv-shake { animation: hp-arc-shake .25s; }
@media (max-width: 359px) { .dv-chip { gap: .25rem; padding: .25rem .3rem; } .dv-chip b { font-size: .8rem; } .dv-chip small { font-size: .72rem; } .dv-chip em { font-size: 1.1rem; } .dv-pc { width: 1.15rem; height: 1.15rem; } .dv-opts .hp-arc-k, .dv-foot .hp-arc-k { padding: 0 .55rem; font-size: .88rem; } }
@media (prefers-reduced-motion: reduce) { .dv * { animation: none !important; transition: none !important; } }
`;
const versus = (stage, ctx, o) => {
    const { el } = ctx, S = ctx.store;
    ctx.css(KIT_CSS + (o.css || ''));
    let gen = 0, sides = [], chips = [];
    const who = el('div', { class: 'dv-who' }), opts = el('div', { class: 'dv-opts' }), body = el('div', { class: 'dv-body' }), msg = el('p', { class: 'dv-msg' }), foot = el('div', { class: 'dv-foot' });
    stage.append(el('div', { class: 'dv' }, [who, opts, body, msg, foot]));
    // D507: the tally beside each name follows the digits switch at once (it waited for the next game)
    ctx.onDigits?.(() => { const w = tally().w; chips.forEach((c, j) => { const em = c.querySelector('em'); if (em) em.textContent = ctx.digits(w[j] || 0); }); });
    const mode = () => S.get('m', 'ai');
    const tkey = () => 'w' + mode() + (mode() === 'ai' ? ctx.level : '') + sides.length;
    const tally = () => ({ w: [], d: 0, ...S.get(tkey(), {}) });
    const api = {
        el, body, paint: null,
        get ai() { return mode() === 'ai'; },
        /* who begins: it changes from game to game, so neither side keeps the first move */
        first: (n = 2) => S.get('n', 0) % n,
        /* a choice above the board, remembered in this browser; changing it starts a new game */
        opt(key, list, def, name) {
            let v = S.get(key, def);
            if (!list.some(([k]) => k === v)) v = def;
            opts.append(el('div', { class: 'hp-arc-row', role: 'group', 'aria-label': name }, list.map(([k, label]) => el('button', { type: 'button', class: 'hp-arc-k is-soft', 'aria-pressed': String(k === v), text: label, onclick: () => { ctx.sound('tap'); S.set(key, k); fresh(); } }))));
            return v;
        },
        /* the players: [name, piece class, is it the computer] */
        sides(list) {
            sides = list;
            const w = tally().w;
            chips = list.map(([name, cls], i) => el('div', { class: 'dv-chip' }, [el('i', { class: 'dv-pc ' + cls, 'aria-hidden': 'true' }), el('span', {}, [el('b', { text: name }), el('small')]), el('em', { text: ctx.digits(w[i] || 0), 'aria-label': (api.ai ? 'এই স্তরে জেতা দান ' : 'জেতা দান ') + ctx.digits(w[i] || 0) })]));
            who.replaceChildren(...chips);
            who.classList.toggle('is-many', list.length > 2);
        },
        pair(a, ca, b, cb) { api.sides(api.ai ? [['আপনি', ca], ['কম্পিউটার', cb, 1]] : [[a, ca], [b, cb]]); },
        bot: (i) => Boolean(sides[i] && sides[i][2]),
        chip: (i) => chips[i],
        won: () => tally().w,
        name: (i) => sides[i][0],
        count(i, text) { chips[i].querySelector('small').textContent = text; },
        turn(i, text) {
            chips.forEach((c, j) => c.classList.toggle('is-on', j === i));
            api.say(text || (api.bot(i) ? sides[i][0] + ' ভাবছে…' : api.ai ? 'আপনার চাল' : 'এবার চাল: ' + sides[i][0]));
        },
        say(text) { msg.textContent = text; },
        later(fn, ms) { const g = gen; ctx.later(() => { if (g === gen) fn(); }, ms); },
        /* the game is over: winner is a side's number, or -1 when nobody won */
        end(winner, note, pause = 900) {
            gen++;
            const draw = winner < 0, tl = tally();
            if (draw) tl.d++; else tl.w[winner] = (tl.w[winner] || 0) + 1;
            S.set(tkey(), tl);
            S.set('n', S.get('n', 0) + 1);
            chips.forEach((c, j) => { c.classList.toggle('is-on', j === winner); c.querySelector('em').textContent = ctx.digits(tl.w[j] || 0); });
            if (!draw) chips[winner].classList.add('dv-pop');
            const title = draw ? 'সমান সমান!' : api.bot(winner) ? sides[winner][0] + ' জিতল' : api.ai ? 'আপনি জিতেছেন!' : sides[winner][0] + ' জিতেছে!';
            // the tally is kept apart for each level (and for two players): the line says whose tally this is
            const line = (api.ai && { sohoj: 'সহজ', majhari: 'মাঝারি', kothin: 'কঠিন' }[ctx.level] ? { sohoj: 'সহজ', majhari: 'মাঝারি', kothin: 'কঠিন' }[ctx.level] + ' স্তরে এ পর্যন্ত: ' : 'এ পর্যন্ত: ') + sides.map(([n], i) => n + ' ' + ctx.digits(tl.w[i] || 0)).join(' · ') + (tl.d ? ' · সমান ' + ctx.digits(tl.d) : '') + '।';
            const opener = sides[S.get('n', 0) % sides.length][0];
            const more = ' পরের দানে আগে ' + (opener === 'আপনি' ? 'চালবেন আপনি।' : 'চালবে ' + opener + '।');
            api.say(title);
            ctx.announce(title);
            ctx.later(() => ctx.finish({ won: api.ai ? !draw && !api.bot(winner) : !draw, title, text: (note ? note + ' ' : '') + line + more }), pause);
        },
    };
    const fresh = () => {
        gen++;
        [opts, body, foot].forEach((n) => n.replaceChildren());
        api.guard = null;
        ctx.levelRow?.(mode() === 'ai');          // D509: the level tabs mean nothing with two players: they step aside
        msg.textContent = '';
        api.paint = null;
        o.play(api);
        foot.append(
            el('div', { class: 'hp-arc-row', role: 'group', 'aria-label': 'কার সঙ্গে খেলবেন' }, [['ai', 'কম্পিউটারের সঙ্গে'], ['2p', 'দু\'জনে']].map(([k, label]) => el('button', { type: 'button', class: 'hp-arc-k is-soft', 'aria-pressed': String(mode() === k), text: o.many && k === '2p' ? 'বন্ধুরা মিলে' : label, onclick: () => { ctx.sound('tap'); S.set('m', k); fresh(); } }))),
            /* D509: a game that would be lost by it (api.guard, set by the game) is asked for once: the first tap only asks */
            el('button', { type: 'button', class: 'hp-arc-k is-soft', 'data-dv-new': '', text: 'নতুন দান', onclick: (e) => {
                const b = e.currentTarget; ctx.sound('tap');
                if (api.guard?.on() && !b.dataset.sure) { b.dataset.sure = '1'; b.textContent = 'আবার টিপুন'; api.say('চলতি দান মুছে যাবে। নতুন দান চাইলে আবার টিপুন।'); ctx.announce('চলতি দান মুছে যাবে। নতুন দান চাইলে আবার টিপুন।'); ctx.later(() => { if (b.dataset.sure) { delete b.dataset.sure; b.textContent = 'নতুন দান'; } }, 4000); return; }
                api.guard?.clear(); fresh();
            } }),
        );
    };
    ctx.on(body, 'pointerdown', () => ctx.start());
    ctx.on(body, 'keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') ctx.start(); });
    /* arrow keys walk over the board's buttons: to the nearest one in that direction */
    ctx.keys({ '*': (e) => {
        const d = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] }[e.key];
        if (!d) return false;
        const all = [...body.querySelectorAll('button:not([disabled])')], cur = document.activeElement;
        if (!all.length) return false;
        if (!body.contains(cur)) { all[0].focus(); return true; }
        const c = cur.getBoundingClientRect(), cx = c.x + c.width / 2, cy = c.y + c.height / 2;
        let best = null, bd = 1e9;
        for (const b of all) {
            if (b === cur) continue;
            const r = b.getBoundingClientRect(), dx = r.x + r.width / 2 - cx, dy = r.y + r.height / 2 - cy;
            const along = dx * d[0] + dy * d[1], off = Math.abs(dx * d[1]) + Math.abs(dy * d[0]);
            if (along > 1 && off <= along && along + off * 2 < bd) { bd = along + off * 2; best = b; }
        }
        if (best) best.focus();
        return true;
    } });
    fresh();
    return { redraw() { if (api.paint) api.paint(); } };
};

/* ---- the computer's thinking: minimax with alpha-beta cuts, deepened one ply at a time and stopped by the clock.
   The first moves are searched a few milliseconds at a time between frames, so the page never hangs.
   G.moves(s) → the legal moves of the side to move (s.t: 0 or 1; never empty while the game goes on),
   G.play(s, m) → the next position, G.end(s) → null while it goes on, else the result for side 0 (±1e6, 0 a draw),
   G.val(s) → how good the position looks for side 0. lv: { d: plies, ms: time allowed, slip: chance of a loose move, blind: chance of a move made without looking }. ---- */
const think = (G, s, lv, later, done) => {
    const moves = G.moves(s), sign = s.t ? -1 : 1, t0 = performance.now(), stop = t0 + (lv.ms || 400);
    let n = 0;
    const ab = (p, d, a, b) => {
        if (!(++n & 63) && performance.now() > stop) throw 0;
        const e = G.end(p);
        if (e !== null) return e > 0 ? e + d : e < 0 ? e - d : 0;
        if (d <= 0 && !(G.hot && d > -4 && G.hot(p))) return G.val(p);
        const ms = G.moves(p);
        if (!p.t) { let v = -1e9; for (const m of ms) { const x = ab(G.play(p, m), d - 1, a, b); if (x > v) v = x; if (v > a) a = v; if (a >= b) break; } return v; }
        let v = 1e9; for (const m of ms) { const x = ab(G.play(p, m), d - 1, a, b); if (x < v) v = x; if (v < b) b = v; if (a >= b) break; } return v;
    };
    let order = moves.map((m) => ({ m, v: 0 })), best = null, cur = [], d = 1, i = 0;
    const pick = () => {
        best = best || order;
        const top = best[0].v;
        let from = best.filter((x) => x.v === top);
        // সহজ plays some moves without looking at all (lv.blind): it may miss its own win or leave yours open, so a
        // beginner can see the slip and use it. A loose move (lv.slip) is milder: never when a win is in hand, never
        // one that loses at once.
        if (lv.blind && Math.random() < lv.blind) from = best;
        else if (lv.slip && top < 9e5 && Math.random() < lv.slip) { const ok = best.filter((x) => x.v > -9e5); if (ok.length) from = ok; }
        const m = from[Math.floor(Math.random() * from.length)].m;
        later(() => done(m), Math.max(0, (lv.wait ?? 450) - (performance.now() - t0)));
    };
    const step = () => {
        const t1 = performance.now();
        try {
            while (performance.now() - t1 < 14) {
                if (i >= order.length) {
                    best = order = cur.sort((x, y) => y.v - x.v); cur = []; i = 0; d++;
                    if (d > lv.d || Math.abs(best[0].v) > 9e5 || order.length < 2) return pick();
                }
                const x = order[i++];
                cur.push({ m: x.m, v: sign * ab(G.play(s, x.m), d - 1, -1e9, 1e9) });
            }
        } catch (e) { if (e !== 0) throw e; return pick(); }
        later(step, 0);
    };
    if (moves.length < 2) return later(() => done(moves[0]), lv.wait ?? 450);
    later(step, 0);
};


/* the rules, apart from the page (a test plays them) */
const ulteDokholRules = () => {
    const DIRS = [[-1, -1], [-1, 0], [-1, 1], [0, -1], [0, 1], [1, -1], [1, 0], [1, 1]];
    const flips = (b, i, me) => {
        if (b[i] >= 0) return [];
        const out = [], r = i >> 3, c = i & 7;
        for (const [dr, dc] of DIRS) {
            let rr = r + dr, cc = c + dc, n = 0;
            while (rr >= 0 && rr < 8 && cc >= 0 && cc < 8 && b[rr * 8 + cc] === 1 - me) { rr += dr; cc += dc; n++; }
            if (n && rr >= 0 && rr < 8 && cc >= 0 && cc < 8 && b[rr * 8 + cc] === me) for (let k = 1; k <= n; k++) out.push((r + dr * k) * 8 + c + dc * k);
        }
        return out;
    };
    const can = (b, me) => { const out = []; for (let i = 0; i < 64; i++) if (b[i] < 0 && flips(b, i, me).length) out.push(i); return out; };
    const Q = [120, -20, 20, 5], Q2 = [-20, -40, -5, -5], Q3 = [20, -5, 15, 3], Q4 = [5, -5, 3, 3];
    const WT = [...Array(64).keys()].map((i) => { const r = Math.min(i >> 3, 7 - (i >> 3)), c = Math.min(i & 7, 7 - (i & 7)); return [Q, Q2, Q3, Q4][r][c]; });
    const tally = (b) => { let a = 0, z = 0; for (let i = 0; i < 64; i++) { if (b[i] === 0) a++; else if (b[i] === 1) z++; } return [a, z]; };
    const G = {
        moves: (s) => { if (s.m) return s.m; const m = can(s.b, s.t).sort((x, y) => WT[y] - WT[x]); return (s.m = m.length ? m : [-1]); },
        play: (s, i) => { if (i < 0) return { b: s.b, t: 1 - s.t, p: s.p + 1 }; const b = s.b.slice(); for (const k of flips(b, i, s.t)) b[k] = s.t; b[i] = s.t; return { b, t: 1 - s.t, p: 0 }; },
        end: (s) => { if (s.p < 2) return null; const [a, z] = tally(s.b); return a > z ? 1e6 + a - z : a < z ? -1e6 + a - z : 0; },
        val: (s) => { let x = 0, n = 0; for (let i = 0; i < 64; i++) { const q = s.b[i]; if (q < 0) continue; n++; x += q ? -WT[i] : WT[i]; } if (n > 54) { const [a, z] = tally(s.b); x += (a - z) * 12; } return x + (can(s.b, 0).length - can(s.b, 1).length) * 6; },
    };
    G.greedy = { ...G, val: (s) => { const [a, z] = tally(s.b); return a - z; } };
    G.start = (t) => { const b = new Int8Array(64).fill(-1); b[27] = 1; b[36] = 1; b[28] = 0; b[35] = 0; return { b, t, p: 0 }; };
    return { flips, can, tally, G };
};
/* সহজ does not look ahead: most of its moves are any legal square, the rest the square that turns the most over
   (no thought for corners or edges), so a beginner who takes the corners wins. */
const ULTE_LV = { sohoj: { d: 1, blind: .7, greedy: 1 }, majhari: { d: 2, slip: .12 }, kothin: { d: 5, ms: 900 } };

hpArcade.mount('ulte-dokhol', {
    lab: { rules: () => ulteDokholRules().G, levels: ULTE_LV, think },
    init(stage, ctx) {
        return versus(stage, ctx, {
            css: `
.ud { display: grid; grid-template-columns: repeat(8, 1fr); gap: 1px; margin-inline: -1.05rem; border: 2px solid var(--color-peach); border-radius: .8rem; background: var(--color-peach); overflow: hidden; }
.ud button { position: relative; aspect-ratio: 1; min-width: 0; background: var(--color-sky-night); }
.ud button::before { content: ''; position: absolute; inset: 10%; border-radius: 99px; }
.ud button.is-0::before { background: var(--color-red); border: 2px solid #fff; }
.ud button.is-1::before { background: radial-gradient(circle, var(--color-navy) 0 26%, var(--color-peach) 29%); border: 2px solid #fff; }
.ud button { font: 800 .8rem var(--font-sans); color: #fff; }
.ud button.is-ok::before { inset: 22%; border: 2px dashed var(--color-peach); background: rgba(255,255,255,.12); z-index: -1; }
.ud button { z-index: 0; }
.ud button.is-flip::before { animation: ud-flip .36s ease-in-out both; animation-delay: var(--w, 0ms); }
.ud button.is-last::after { content: ''; position: absolute; left: 50%; top: 50%; width: 7px; height: 7px; margin: -3.5px; border-radius: 9px; background: #fff; }
.ud button.is-1.is-last::after { background: var(--color-red); }
.ud button:focus-visible { outline: 3px solid var(--color-sky-light); outline-offset: -3px; }
@keyframes ud-flip { 0% { transform: scaleX(1); filter: brightness(.6); } 50% { transform: scaleX(0); } 100% { transform: scaleX(1); } }
`,
            play(v) {
                const { el } = v, d = ctx.digits;
                v.pair('লাল', 'dv-a', 'সোনালি', 'dv-b');
                const { flips, can, tally, G } = ulteDokholRules();
                let s = G.start(v.first()), busy = false, over = false, last = -1;
                const cells = [...Array(64).keys()].map((i) => el('button', { type: 'button', onclick: () => tap(i) }));
                v.body.append(el('div', { class: 'ud' }, cells));
                const NAME = ['লাল', 'সোনালি'], tips = ctx.level === 'sohoj';      // সহজ: each marked square says how many it would turn over
                const paint = () => {
                    const ok = over || busy ? [] : can(s.b, s.t), [a, z] = tally(s.b);
                    cells.forEach((c, i) => {
                        c.classList.toggle('is-0', s.b[i] === 0); c.classList.toggle('is-1', s.b[i] === 1); c.classList.toggle('is-ok', ok.includes(i)); c.classList.toggle('is-last', i === last);
                        c.textContent = tips && ok.includes(i) ? d(flips(s.b, i, s.t).length) : '';
                        c.setAttribute('aria-label', 'সারি ' + d((i >> 3) + 1) + ', ঘর ' + d((i & 7) + 1) + ': ' + (s.b[i] < 0 ? (ok.includes(i) ? 'ফাঁকা, বসানো যায়' : 'ফাঁকা') : NAME[s.b[i]]));
                    });
                    v.count(0, d(a) + 'টা কড়ি'); v.count(1, d(z) + 'টা কড়ি');
                };
                v.paint = paint;
                const put = (i) => {
                    const side = s.t, fl = flips(s.b, i, side), r = i >> 3, c = i & 7;
                    s = G.play(s, i); last = i;
                    cells.forEach((x) => x.classList.remove('is-flip', 'dv-pop'));
                    void cells[i].offsetWidth;
                    fl.forEach((k) => { cells[k].style.setProperty('--w', (Math.max(Math.abs((k >> 3) - r), Math.abs((k & 7) - c)) - 1) * 70 + 'ms'); cells[k].classList.add('is-flip'); });
                    cells[i].classList.add('dv-pop');
                    ctx.sound(fl.length > 3 ? 'good' : 'tap'); ctx.haptic(fl.length > 3 ? 25 : 10);
                    ctx.announce(v.name(side) + ': ' + d(fl.length) + 'টা উল্টাল');
                    next();
                };
                const next = () => {
                    let ms = G.moves(s);
                    if (ms[0] < 0) {
                        const stuck = s.t;
                        s = G.play(s, -1);
                        if (G.moves(s)[0] < 0) {
                            over = true; paint();
                            const [a, z] = tally(s.b);
                            return v.end(a === z ? -1 : a > z ? 0 : 1, 'কড়ি ' + d(Math.max(a, z)) + '–' + d(Math.min(a, z)) + '।', 1100);
                        }
                        ctx.toast(v.name(stuck) + (v.ai && !v.bot(stuck) ? 'র বসানোর জায়গা নেই: পালা গেল' : ': বসানোর জায়গা নেই, পালা গেল'));
                    }
                    busy = v.bot(s.t);
                    v.turn(s.t);
                    paint();
                    if (busy) {
                        const empty = 64 - tally(s.b)[0] - tally(s.b)[1];
                        const lv = ctx.level === 'kothin' && empty <= 10 ? { d: empty + 2, ms: 1200 } : ULTE_LV[ctx.level];
                        think(lv.greedy ? G.greedy : G, s, { ms: 400, ...lv }, v.later, (m) => { busy = false; put(m); });
                    }
                };
                const tap = (i) => {
                    if (over || busy) return;
                    if (!flips(s.b, i, s.t).length) { cells[i].classList.remove('dv-shake'); void cells[i].offsetWidth; cells[i].classList.add('dv-shake'); ctx.sound('bad'); return v.say(s.b[i] >= 0 ? 'ফাঁকা ঘরে বসান' : 'এখানে বসালে কিছু উল্টায় না: দাগ দেওয়া ঘর বাছুন'); }
                    put(i);
                };
                next();
                if (!v.bot(s.t)) v.say((v.ai ? 'আপনি আগে: ' : v.name(s.t) + ' আগে: ') + 'দাগ দেওয়া ঘরে কড়ি বসান');
            },
        });
    },
});
