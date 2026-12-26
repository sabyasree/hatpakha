/* D494: এক সারিতে চার (Four in a Row). Drop a কড়ি into one of seven columns; it falls to the lowest free place.
   Four of your own in a line, any way, win. Two players on one phone, or the computer at three strengths:
   it searches the game tree (minimax with alpha-beta cuts): one move ahead and often carelessly at সহজ, as deep
   as the clock allows at কঠিন. Own look: a navy rack with paper holes, red and peach কড়ি. */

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


/* the rules, apart from the page (a test plays them): seven columns, six rows, four in a line */
const charSariRules = () => {
    const C = 7, R = 6;
    const lines = [];
    for (let r = 0; r < R; r++) for (let c = 0; c < C; c++) for (const [dr, dc] of [[0, 1], [1, 0], [1, 1], [1, -1]]) {
        const er = r + dr * 3, ec = c + dc * 3;
        if (er < R && ec >= 0 && ec < C) lines.push([0, 1, 2, 3].map((k) => (r + dr * k) * C + c + dc * k));
    }
    const through = Array.from({ length: R * C }, (_, i) => lines.filter((l) => l.includes(i)));
    const W = [0, 1, 5, 30, 0], ORDER = [3, 2, 4, 1, 5, 0, 6];
    const G = {
        moves: (s) => ORDER.filter((c) => s.h[c] < R),
        play: (s, c) => { const b = s.b.slice(), h = s.h.slice(), i = (R - 1 - h[c]) * C + c; b[i] = s.t; h[c]++; return { b, h, t: 1 - s.t, n: s.n + 1, l: i }; },
        end: (s) => { if (s.l < 0) return null; const a = s.b[s.l]; for (const l of through[s.l]) if (s.b[l[0]] === a && s.b[l[1]] === a && s.b[l[2]] === a && s.b[l[3]] === a) return a ? -1e6 : 1e6; return s.n === R * C ? 0 : null; },
        val: (s) => { let x = 0; for (const l of lines) { let a = 0, b = 0; for (const i of l) { const q = s.b[i]; if (q === 0) a++; else if (q === 1) b++; } if (!b) x += W[a]; else if (!a) x -= W[b]; } for (let r = 0; r < R; r++) { const q = s.b[r * C + 3]; if (q === 0) x += 3; else if (q === 1) x -= 3; } return x; },
    };
    G.start = (t) => ({ b: new Int8Array(R * C).fill(-1), h: new Int8Array(C), t, n: 0, l: -1 });
    return { lines, through, G };
};
/* সহজ looks one move ahead and plays two moves in five without looking: it misses a block often enough for a beginner to win */
const CHAR_SARI_LV = { sohoj: { d: 1, blind: .6 }, majhari: { d: 3, slip: .12 }, kothin: { d: 9, ms: 800 } };

hpArcade.mount('char-sari', {
    lab: { rules: () => charSariRules().G, levels: CHAR_SARI_LV, think },
    init(stage, ctx) {
        return versus(stage, ctx, {
            css: `
.cs { position: relative; margin-inline: auto; width: min(100%, 22rem); }
.cs-arrow { display: grid; grid-template-columns: repeat(7, 1fr); height: 1.6rem; }
.cs-arrow i { display: flex; align-items: center; justify-content: center; }
.cs-arrow i::before { content: ''; width: 60%; aspect-ratio: 1; border-radius: 99px; opacity: 0; }
.cs-arrow i.is-0::before { opacity: 1; background: var(--color-red); border: 2px solid #fff; }
.cs-arrow i.is-1::before { opacity: 1; background: radial-gradient(circle, var(--color-navy) 0 26%, var(--color-peach) 29%); border: 2px solid #fff; }
.cs-rack { position: relative; display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px; border: 3px solid var(--color-peach); border-radius: 1rem; background: var(--color-sky-night); padding: 6px; }
.cs-rack i { aspect-ratio: 1; border-radius: 99px; background: rgba(255,255,255,.14); }
.cs-rack i.is-0 { background: var(--color-red); box-shadow: inset 0 0 0 2px #fff; }
.cs-rack i.is-1 { background: radial-gradient(circle, var(--color-navy) 0 26%, var(--color-peach) 29%); box-shadow: inset 0 0 0 2px #fff; }
.cs-rack i.is-drop { animation: cs-drop calc(var(--d) * 70ms + 90ms) cubic-bezier(.5, 0, 1, .6); }
.cs-rack i.is-win { box-shadow: inset 0 0 0 2px #fff, 0 0 0 4px var(--color-sky-light); animation: hp-arc-pop .4s ease-out; }
.cs-rack i.is-last { outline: 2px dashed #fff; outline-offset: 1px; }
.cs-cols { position: absolute; inset: 0; display: grid; grid-template-columns: repeat(7, 1fr); }
.cs-cols button { min-width: 0; border-radius: .6rem; }
.cs-cols button:focus-visible { outline: 3px solid var(--color-sky-light); outline-offset: -3px; }
.cs-cols button:active:not([disabled]) { background: rgba(255,255,255,.12); }
@keyframes cs-drop { from { transform: translateY(calc(var(--d) * -105%)); } }
`,
            play(v) {
                const { el } = v, C = 7, R = 6, d = ctx.digits;
                v.pair('লাল', 'dv-a', 'সোনালি', 'dv-b');
                const { lines, through, G } = charSariRules(), LV = CHAR_SARI_LV;
                let s = G.start(v.first()), busy = false, over = false;
                const arrows = [...Array(C).keys()].map(() => el('i'));
                const holes = [...Array(R * C).keys()].map(() => el('i'));
                const cols = [...Array(C).keys()].map((c) => el('button', { type: 'button', 'aria-label': 'খাড়া সারি ' + d(c + 1), onclick: () => tap(c) }));
                const rack = el('div', { class: 'cs-rack' }, [...holes, el('div', { class: 'cs-cols' }, cols)]);
                v.body.append(el('div', { class: 'cs' }, [el('div', { class: 'cs-arrow', 'aria-hidden': 'true' }, arrows), rack]));
                v.paint = () => cols.forEach((b, c) => b.setAttribute('aria-label', 'খাড়া সারি ' + d(c + 1) + ', ' + d(s.h[c]) + 'টা কড়ি'));
                const aim = (c) => arrows.forEach((a, i) => { a.className = i === c && !over && !busy ? 'is-' + s.t : ''; });
                cols.forEach((b, c) => { ctx.on(b, 'pointerenter', () => aim(c)); ctx.on(b, 'focus', () => aim(c)); });
                const drop = (c) => {
                    const side = s.t, row = R - 1 - s.h[c];
                    s = G.play(s, c);
                    holes.forEach((x) => x.classList.remove('is-last'));
                    const cell = holes[s.l];
                    cell.style.setProperty('--d', row + 1);
                    cell.classList.add('is-' + side, 'is-drop', 'is-last');
                    if (s.h[c] >= R) cols[c].disabled = true;
                    aim(-1); v.paint();
                    ctx.sound('tap'); ctx.haptic(12);
                    ctx.announce(v.name(side) + ': সারি ' + d(c + 1));
                    const e = G.end(s);
                    if (e !== null) {
                        over = true;
                        if (!e) return v.end(-1, 'খাঁচা ভরে গেল, কারও চারটে মিলল না।');
                        through[s.l].filter((l) => l.every((i) => s.b[i] === side)).forEach((l) => l.forEach((i) => holes[i].classList.add('is-win')));
                        return v.end(side, 'চারটে এক সারিতে!', 1200);
                    }
                    next();
                };
                const next = () => {
                    busy = v.bot(s.t);
                    v.turn(s.t);
                    if (busy) think(G, s, { ms: 400, ...LV[ctx.level] }, v.later, (m) => { busy = false; drop(m); });
                };
                const tap = (c) => { if (!over && !busy && s.h[c] < R) drop(c); };
                ctx.keys(Object.fromEntries([...Array(C).keys()].flatMap((c) => [[String(c + 1), () => tap(c)], ['১২৩৪৫৬৭'[c], () => tap(c)]])));
                next();
                if (!v.bot(s.t)) v.say((v.ai ? 'আপনি আগে: ' : v.name(s.t) + ' আগে: ') + 'যে সারিতে কড়ি ফেলবেন, সেখানে ছুঁয়ে দিন');
            },
        });
    },
});
