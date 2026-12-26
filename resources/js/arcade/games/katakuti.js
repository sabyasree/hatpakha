/* D494: কাটাকুটি (noughts and crosses). Two players on one phone, or against the computer at three strengths.
   Three boards: the classic three by three (three in a row); "তিন গুটি", the same board where each side keeps only
   three marks (placing a fourth takes your oldest one off), so a game is never level; and five by five where
   FOUR in a row win. The computer searches the game tree (minimax): at কঠিন it never loses the classic board;
   at সহজ it makes about half its moves without looking, so its slips can be seen and used. */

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


/* the rules, apart from the page (a test plays them): n × n, k in a row; `three` = only three marks a side */
const katakutiRules = (N, K, three) => {
    const lines = [];
    for (let r = 0; r < N; r++) for (let c = 0; c < N; c++) for (const [dr, dc] of [[0, 1], [1, 0], [1, 1], [1, -1]]) {
        const er = r + dr * (K - 1), ec = c + dc * (K - 1);
        if (er < N && ec >= 0 && ec < N) lines.push([...Array(K).keys()].map((k) => (r + dr * k) * N + c + dc * k));
    }
    const W = [0, 1, 7, 45, 0], CAP = 40;
    const wonBy = (b) => { for (const l of lines) { const a = b[l[0]]; if (a >= 0 && l.every((i) => b[i] === a)) return l; } return null; };
    return {
        N, K, three, lines, wonBy, CAP,
        start: (t) => ({ b: Array(N * N).fill(-1), t, n: 0, q: [[], []] }),
        moves: (s) => {
            const out = [];
            for (let i = 0; i < N * N; i++) {
                if (s.b[i] >= 0) continue;
                if (N === 3) { out.push(i); continue; }
                // on the big board: only cells beside a mark are worth a thought
                const r = (i / N) | 0, c = i % N;
                let near = false;
                for (let dr = -1; dr <= 1 && !near; dr++) for (let dc = -1; dc <= 1; dc++) { const rr = r + dr, cc = c + dc; if (rr >= 0 && rr < N && cc >= 0 && cc < N && s.b[rr * N + cc] >= 0) { near = true; break; } }
                if (near) out.push(i);
            }
            return out.length ? out : [(N * N) >> 1];
        },
        /* the mark that leaves the board when the side to move places its next one (-1: none) */
        goes: (s) => (three && s.q[s.t].length === 3 ? s.q[s.t][0] : -1),
        play: (s, m) => {
            const b = s.b.slice(), q = [s.q[0], s.q[1]];
            if (three) { const mine = q[s.t].slice(); if (mine.length === 3) b[mine.shift()] = -1; mine.push(m); q[s.t] = mine; }
            b[m] = s.t;
            return { b, t: 1 - s.t, n: s.n + 1, q };
        },
        end: (s) => { const l = wonBy(s.b); return l ? (s.b[l[0]] ? -1e6 : 1e6) : s.n === (three ? CAP : N * N) ? 0 : null; },
        val: (s) => { let x = 0; for (const l of lines) { let a = 0, b = 0; for (const i of l) { if (s.b[i] === 0) a++; else if (s.b[i] === 1) b++; } if (!b) x += W[a]; else if (!a) x -= W[b]; } return x; },
    };
};
const KATAKUTI_LV = {
    3: { sohoj: { d: 1, blind: .65 }, majhari: { d: 2, slip: .3, blind: .15 }, kothin: { d: 9 } },
    m: { sohoj: { d: 1, blind: .45 }, majhari: { d: 2, slip: .25 }, kothin: { d: 8, ms: 600 } },
    5: { sohoj: { d: 1, blind: .7 }, majhari: { d: 2, slip: .2 }, kothin: { d: 7, ms: 700 } },
};

hpArcade.mount('katakuti', {
    lab: { rules: katakutiRules, levels: KATAKUTI_LV, think },
    init(stage, ctx) {
        return versus(stage, ctx, {
            css: `
.kk { display: grid; gap: 6px; margin-inline: auto; width: min(100%, 21rem); aspect-ratio: 1; border-radius: 1rem; background: var(--color-peach); padding: 6px; }
.kk button { position: relative; min-width: 0; min-height: 0; overflow: hidden; border-radius: .6rem; background: var(--color-paper); color: var(--color-navy); }
.kk button:focus-visible { outline: 3px solid var(--color-sky-light); outline-offset: -3px; }
.kk svg { position: absolute; inset: 16%; width: 68%; height: 68%; fill: none; stroke-width: 13; stroke-linecap: round; }
.kk .is-x svg, .kk-x svg { stroke: var(--color-red); }
.kk .is-o svg, .kk-o svg { stroke: var(--color-sky-deep); }
.kk .is-win { background: var(--color-navy); box-shadow: inset 0 0 0 3px var(--color-peach); }
.kk .is-win svg { stroke: #fff; }
.kk .is-old svg { opacity: .35; stroke-dasharray: 9 20; }
.kk .is-old::before { content: ''; position: absolute; inset: 5px; border: 2px dashed var(--color-navy); border-radius: .45rem; opacity: .5; }
.kk .is-last::after { content: ''; position: absolute; right: 9%; top: 9%; width: 7px; height: 7px; border-radius: 9px; background: var(--color-navy); }
.dv-pc.kk-x, .dv-pc.kk-o { background: var(--color-paper); border-color: var(--color-peach); }
.dv-pc svg { width: 70%; height: 70%; fill: none; stroke-width: 16; stroke-linecap: round; }
.kk-x svg, .kk-o svg { position: static; }
`,
            play(v) {
                const { el } = v, d = ctx.digits;
                const size = v.opt('s', [[3, d('3×3')], ['m', 'তিন গুটি'], [5, d('5×5')]], 3, 'ছকের মাপ');
                const three = size === 'm', N = size === 5 ? 5 : 3, K = N === 3 ? 3 : 4;
                const G = katakutiRules(N, K, three);
                const mark = (side) => { const s = el('svg', { viewBox: '0 0 100 100', 'aria-hidden': 'true' }); s.append(side ? el('circle', { svg: 1, cx: 50, cy: 50, r: 36 }) : el('path', { svg: 1, d: 'M16 16 84 84M84 16 16 84' })); return s; };
                v.pair('কাটা', 'kk-x', 'গোল্লা', 'kk-o');
                v.body.parentNode.querySelectorAll('.dv-pc').forEach((n, i) => n.append(mark(i)));
                let s = G.start(v.first()), busy = false, over = false;
                const where = (i) => 'ঘর ' + d(((i / N) | 0) + 1) + ', ' + d(i % N + 1) + ': ';
                const cells = s.b.map((_, i) => el('button', { type: 'button', 'aria-label': where(i) + 'ফাঁকা', onclick: () => tap(i) }));
                const board = el('div', { class: 'kk', style: 'grid-template-columns: repeat(' + N + ', 1fr); grid-template-rows: repeat(' + N + ', 1fr)' }, cells);
                v.body.append(board);
                if (ctx.test) board.hp = { G, get s() { return s; } };
                /* in তিন গুটি the mark that will leave next is drawn faint, so nobody is surprised */
                const old = () => { const g = over ? -1 : G.goes(s); cells.forEach((c, i) => c.classList.toggle('is-old', i === g)); };
                const put = (i) => {
                    const side = s.t, gone = G.goes(s);
                    s = G.play(s, i);
                    cells.forEach((c) => c.classList.remove('is-last'));
                    if (gone >= 0) { cells[gone].replaceChildren(); cells[gone].classList.remove('is-x', 'is-o', 'dv-pop'); cells[gone].setAttribute('aria-label', where(gone) + 'ফাঁকা'); }
                    cells[i].append(mark(side));
                    cells[i].classList.add(side ? 'is-o' : 'is-x', 'dv-pop', 'is-last');
                    cells[i].setAttribute('aria-label', where(i) + (side ? 'গোল্লা' : 'কাটা'));
                    ctx.sound(side ? 'tick' : 'tap'); ctx.haptic(10);
                    const l = G.wonBy(s.b);
                    if (l) { over = true; old(); l.forEach((k) => cells[k].classList.add('is-win')); return v.end(side, (K === 3 ? 'তিনটে' : 'চারটে') + ' এক সারিতে!'); }
                    if (G.end(s) === 0) { over = true; old(); return v.end(-1, three ? d(G.CAP) + ' চালেও কেউ সারি পেল না।' : 'ছক ভরে গেল, কেউ সারি পেল না।' + (N === 3 ? ' "তিন গুটি" ছকে দান সমান হয় না: একবার খেলে দেখুন।' : '')); }
                    next();
                };
                const next = () => {
                    v.turn(s.t);
                    old();
                    busy = v.bot(s.t);
                    if (busy) think(G, s, { ms: 400, ...KATAKUTI_LV[size][ctx.level] }, v.later, (m) => { busy = false; put(m); });
                    else if (G.goes(s) >= 0) v.say((v.ai ? 'আপনার চাল' : 'এবার চাল: ' + v.name(s.t)) + ' · ফিকে দাগটা উঠে যাবে');
                };
                const tap = (i) => {
                    if (over || busy) return;
                    if (s.b[i] >= 0) { cells[i].classList.remove('dv-shake'); void cells[i].offsetWidth; cells[i].classList.add('dv-shake'); ctx.sound('bad'); return; }
                    put(i);
                };
                next();
                if (!s.n && !v.bot(s.t)) v.say((v.ai ? 'আপনি আগে: ' : v.name(s.t) + ' আগে: ') + (K === 3 ? 'তিনটে' : 'চারটে') + ' এক সারিতে করুন');
            },
        });
    },
});
