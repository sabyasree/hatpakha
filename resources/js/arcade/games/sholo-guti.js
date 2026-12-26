/* D494: ষোলো গুটি (Sixteen Pieces), the old capture game of Bengal's courtyards. The board is the five-by-five
   lined square with a triangle on two opposite sides: 37 points. Each side has sixteen pieces and the middle row
   starts empty. Rules used (the commonly recorded ones): a piece moves one step along a line, in any direction, to
   an empty point; it captures by jumping over a neighbouring enemy piece along a line to the empty point behind;
   one piece may go on jumping in the same turn and may stop when it likes; capturing is not compulsory. The side
   that loses every piece, or cannot move, has lost. Our own addition, said on the page: each side has a fixed
   number of moves (40; 25 on the small board); when they are used up the side with MORE pieces left wins, and
   only an equal count is level. A second, quicker board: the five-by-five square alone with twelve pieces a side.
   The computer searches the game tree (minimax, alpha-beta). */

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
/* 360 wide: the three buttons under the board stay on one row, so the last one is not pushed under the screen's edge */
@media (max-width: 380px) { .dv-foot { gap: .4rem; flex-wrap: nowrap; } .dv-foot .hp-arc-row { gap: .3rem; flex-wrap: nowrap; } .dv-foot .hp-arc-k { padding: 0 .45rem; font-size: .9rem; white-space: nowrap; } }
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

/* ---- moving and jumping pieces by touch (the same lines in the two capture games): touch a piece, then where it
   goes; a chain of jumps is played hop by hop. G.moves gives every legal move as { f: from, p: [each landing] };
   G.mid(a, b) the place jumped over between two landings (or -1); G.E the mark of an empty place.
   `stop` = a chain may be ended early (then each shorter chain is itself a legal move). ---- */
const hopper = (v, ctx, G, s, LV, cells, paint, stop) => {
    let legal = [], sel = -1, path = [], tb = s.b.slice(), busy = false, over = false;
    const stopBtn = v.el('button', { type: 'button', class: 'hp-arc-k is-red', text: 'চাল শেষ', hidden: true, onclick: () => commit() });
    const pre = () => legal.filter((m) => m.f === sel && path.every((p, k) => m.p[k] === p));
    const at = () => (path.length ? path[path.length - 1] : sel);
    const marks = () => {
        const ms = sel >= 0 && !busy ? pre() : [], tos = new Set(ms.filter((m) => m.p.length > path.length).map((m) => m.p[path.length])), can = new Set(legal.map((m) => m.f));
        cells.forEach((c, i) => { if (!c) return; c.classList.toggle('is-sel', i === at()); c.classList.toggle('is-to', tos.has(i)); c.classList.toggle('is-can', sel < 0 && !busy && !over && can.has(i)); });
        stopBtn.hidden = !(stop && path.length && tos.size);
    };
    const hop = (to) => {
        const from = at(), mid = G.mid(from, to);
        tb[to] = tb[from]; tb[from] = G.E;
        if (mid >= 0) { tb[mid] = G.E; ctx.sound('pop'); ctx.haptic(25); } else { ctx.sound('tap'); ctx.haptic(8); }
        path.push(to);
        paint(tb, { f: sel, p: path });
        cells[to].classList.remove('dv-pop'); void cells[to].offsetWidth; cells[to].classList.add('dv-pop');
    };
    const done = (m) => {
        s = G.play(s, m); sel = -1; path = []; tb = s.b.slice();
        paint(s.b, m);
        G.count(s);
        const e = G.end(s);
        if (e !== null) { over = true; marks(); return v.end(e > 0 ? 0 : e < 0 ? 1 : -1, G.note(s, e)); }
        next();
    };
    const commit = () => done(legal.find((m) => m.f === sel && m.p.length === path.length && m.p.every((p, k) => p === path[k])));
    const next = () => {
        legal = G.moves(s);
        busy = v.bot(s.t);
        v.turn(s.t, G.say ? G.say(s, legal, busy) : '');
        G.count(s);
        marks();
        if (busy) think(G, s, { ms: 500, ...LV[ctx.level] }, v.later, (m) => { sel = m.f; marks(); const go = (k) => { if (k < m.p.length) { hop(m.p[k]); v.later(() => go(k + 1), 330); } else { busy = false; done(m); } }; v.later(() => go(0), 200); });
    };
    const tap = (i) => {
        if (over || busy) return;
        const go = sel >= 0 ? pre().filter((m) => m.p[path.length] === i) : [];
        if (go.length) {
            hop(i);
            if (!go.some((m) => m.p.length > path.length)) return commit();
            marks();
            return v.say(stop ? 'আরও কাটা যায়: পরের ঘর ছুঁন, না চাইলে "চাল শেষ"' : 'আরও কাটতে হবে: পরের ঘর ছুঁন');
        }
        if (path.length) { if (stop && i === at()) commit(); return; }
        if (legal.some((m) => m.f === i)) { sel = i; ctx.sound('tick'); return marks(); }
        if (G.mine(s, i)) { cells[i].classList.remove('dv-shake'); void cells[i].offsetWidth; cells[i].classList.add('dv-shake'); ctx.sound('bad'); v.say(G.why ? G.why(s, legal) : 'এই গুটির চাল নেই'); }
        sel = -1; marks();
    };
    paint(s.b, null);
    next();
    return { tap, stopBtn };
};


/* the rules, apart from the page (a test plays them). small = the 5 × 5 square alone, twelve pieces a side */
const sholoGutiRules = (small) => {
    const pts = [], id = {}, H = small ? 5 : 9, Y0 = small ? 0 : 2, MID = Y0 + 2;
    const add = (x, y) => { id[x + ',' + y] = pts.length; pts.push([x, y]); };
    if (!small) { [0, 2, 4].forEach((x) => add(x, 0)); [1, 2, 3].forEach((x) => add(x, 1)); }
    for (let y = Y0; y <= Y0 + 4; y++) for (let x = 0; x <= 4; x++) add(x, y);
    if (!small) { [1, 2, 3].forEach((x) => add(x, 7)); [0, 2, 4].forEach((x) => add(x, 8)); }
    const N = pts.length, adj = pts.map(() => []), lines = [];
    const link = (x1, y1, x2, y2) => { const a = id[x1 + ',' + y1], b = id[x2 + ',' + y2]; if (a === undefined || b === undefined || adj[a].includes(b)) return; adj[a].push(b); adj[b].push(a); lines.push([x1, y1, x2, y2]); };
    for (let y = Y0; y <= Y0 + 4; y++) for (let x = 0; x <= 4; x++) {
        if (x < 4) link(x, y, x + 1, y);
        if (y < Y0 + 4) link(x, y, x, y + 1);
        if ((x + y) % 2 === 0 && y < Y0 + 4) { if (x < 4) link(x, y, x + 1, y + 1); if (x > 0) link(x, y, x - 1, y + 1); }
    }
    if (!small) for (const f of [(y) => y, (y) => 8 - y]) {
        link(0, f(0), 2, f(0)); link(2, f(0), 4, f(0)); link(1, f(1), 2, f(1)); link(2, f(1), 3, f(1));
        link(0, f(0), 1, f(1)); link(1, f(1), 2, f(2)); link(2, f(0), 2, f(1)); link(2, f(1), 2, f(2)); link(4, f(0), 3, f(1)); link(3, f(1), 2, f(2));
    }
    // a jump: over a neighbour to the next point straight on along the same line
    const jumps = pts.map(([x, y], a) => adj[a].map((o) => [o, id[(2 * pts[o][0] - x) + ',' + (2 * pts[o][1] - y)]]).filter(([o, l]) => l !== undefined && adj[o].includes(l)));
    const midOf = {};
    jumps.forEach((js, a) => js.forEach(([o, l]) => { midOf[a * 64 + l] = o; }));
    const CAP = small ? 50 : 80;                        // moves of both sides together
    const G = {
        E: -1, pts, lines, H, N, CAP, each: CAP / 2,
        start(t) {
            const b = new Int8Array(N).fill(-1);
            pts.forEach(([x, y], i) => { if (y < MID) b[i] = 1; else if (y > MID) b[i] = 0; else if (small && x !== 2) b[i] = x < 2 ? 1 : 0; });
            const n = small ? 12 : 16;
            return { b, c: [n, n], t, n: 0, hot: false };
        },
        mid: (a, b) => (adj[a].includes(b) ? -1 : midOf[a * 64 + b] ?? -1),
        mine: (s, i) => s.b[i] === s.t,
        moves(s) {
            if (s.m) return s.m;
            const b = s.b, me = s.t, caps = [], steps = [];
            const chain = (f, cur, path, taken) => {
                if (path.length > 7) return;
                for (const [o, l] of jumps[cur]) {
                    if (b[o] !== 1 - me || taken.includes(o) || (b[l] !== -1 && l !== f)) continue;
                    const p = [...path, l], x = [...taken, o];
                    caps.push({ f, p, x });
                    chain(f, l, p, x);
                }
            };
            for (let i = 0; i < N; i++) if (b[i] === me) { chain(i, i, [], []); for (const n of adj[i]) if (b[n] === -1) steps.push({ f: i, p: [n], x: [] }); }
            caps.sort((m, n) => n.x.length - m.x.length);
            return (s.m = [...caps, ...steps]);
        },
        play(s, m) {
            const b = s.b.slice(), c = s.c.slice();
            b[m.f] = -1; for (const o of m.x) { b[o] = -1; c[1 - s.t]--; } b[m.p[m.p.length - 1]] = s.t;
            return { b, c, t: 1 - s.t, n: s.n + 1, hot: m.x.length > 0 };
        },
        /* null while the game goes on; else > 0 the first side has won, < 0 the second, 0 level.
           No pieces or no move: lost. The moves used up: the side with more pieces wins; only equal counts are level. */
        end(s) {
            if (!s.c[s.t] || !G.moves(s).length) return s.t ? 1e6 : -1e6;
            if (s.n < CAP) return null;
            return s.c[0] > s.c[1] ? 1e6 : s.c[0] < s.c[1] ? -1e6 : 0;
        },
        hot: (s) => s.hot,
        val(s) { let x = (s.c[0] - s.c[1]) * 100; for (let i = 0; i < N; i++) { const q = s.b[i]; if (q < 0) continue; const w = 4 - Math.abs(pts[i][0] - 2) - Math.abs(pts[i][1] - MID) / 2; x += q ? -w : w; } return x; },
    };
    return G;
};
/* সহজ looks one move ahead and makes about one move in seven without looking (it leaves pieces to be taken); মাঝারি
   looks two ahead and makes about one move in three without looking. D499, set by play (tests/js/sholo-guti.check.mjs,
   600 games a level on each board): a beginner who only takes what can be taken wins about 61-66 games in a hundred on
   সহজ (it was 80-92: "13-0") and about 32-37 on মাঝারি (it was 2-12: "0-6"). */
const SHOLO_LV = { sohoj: { d: 1, blind: .15 }, majhari: { d: 2, blind: .3 }, kothin: { d: 6, ms: 900 } };

hpArcade.mount('sholo-guti', {
    lab: { rules: sholoGutiRules, levels: SHOLO_LV, think },
    init(stage, ctx) {
        return versus(stage, ctx, {
            css: `
.sg-wrap { display: grid; grid-template-columns: minmax(0, 1fr) 4.6rem; align-items: center; gap: .4rem; }
.sg { position: relative; margin-inline: auto; width: min(100%, 15rem, calc((100dvh - 264px) * 5 / 9)); aspect-ratio: 5 / 9; }
.sg.is-small { width: min(100%, 15.5rem); aspect-ratio: 1; }
.sg svg { position: absolute; inset: 0; width: 100%; height: 100%; }
.sg line { stroke: var(--color-peach); stroke-width: .05; stroke-linecap: round; }
.sg button { position: absolute; width: 20%; aspect-ratio: 1; transform: translate(-50%, -50%); border-radius: 99px; }
.sg button::before { content: ''; position: absolute; inset: 36%; border-radius: 99px; background: var(--color-peach); }
.sg button.is-0::before, .sg button.is-1::before { inset: 11%; border: 2px solid #fff; }
.sg button.is-0::before { background: var(--color-red); }
.sg button.is-1::before { background: radial-gradient(circle, var(--color-navy) 0 26%, var(--color-peach) 29%); }
.sg button.is-can::before { box-shadow: 0 0 0 2px var(--color-navy), 0 0 0 4px rgba(255,255,255,.55); }
.sg button.is-sel::before { box-shadow: 0 0 0 3px var(--color-navy), 0 0 0 6px var(--color-sky-light); transform: scale(1.08); }
.sg button.is-to::before { inset: 24%; border: 3px dashed #fff; background: var(--color-sky-deep); }
.sg button.is-from::after { content: ''; position: absolute; inset: 18%; border: 2px dashed rgba(255,255,255,.6); border-radius: 99px; }
.sg button:focus-visible { outline: 3px solid var(--color-sky-light); outline-offset: -2px; }
.sg-side { display: grid; gap: .5rem; justify-items: stretch; text-align: center; }
.sg-left { border: 2px solid rgba(255,255,255,.28); border-radius: .8rem; padding: .3rem .2rem; font-size: .78rem; line-height: 1.25; color: var(--color-peach-light); }
.sg-left b { display: block; font-family: var(--font-display); font-size: 1.5rem; line-height: 1.1; color: #fff; }
.sg-left.is-low { border-color: var(--color-peach); }
.sg-left.is-low b { color: var(--color-peach); }
.sg-side .hp-arc-k { min-height: 46px; padding: 0 .2rem; font-family: var(--font-sans); font-size: .9rem; }
.sg-side .hp-arc-row { display: grid; gap: .35rem; }
/* a small phone (320 × 640): the board is as tall as the screen lets it be and the choices stay beside it, so the
   line under the board and the three buttons are on the first screen (they were 126px under it) */
@media (max-width: 359px) { .sg-wrap { grid-template-columns: minmax(0, 1fr) 4.2rem; gap: .3rem; } .sg-side .hp-arc-k { font-size: .8rem; } }
`,
            play(v) {
                const { el } = v, d = ctx.digits;
                const size = v.opt('b', [['f', d(16) + ' গুটি'], ['s', d(12) + ' গুটি']], 'f', 'কোন ছক: ষোলো গুটি, না ছোট ছকে বারো গুটি');
                const sizes = v.body.parentNode.querySelector('.dv-opts').lastChild;           // the choice sits beside the board, to save a row
                const G = sholoGutiRules(size === 's'), { pts, lines, H } = G;
                v.pair('লাল', 'dv-a', 'সোনালি', 'dv-b');
                const left = el('p', { class: 'sg-left', role: 'status' }, [el('b'), el('span')]);
                const mine = (s) => Math.ceil((G.CAP - s.n) / 2);       // moves the side about to play still has
                Object.assign(G, {
                    note(s, e) {
                        const cnt = ' গুটি বাকি ' + d(s.c[0]) + '–' + d(s.c[1]) + '।';
                        if (s.c[s.t] && G.moves(s).length) return d(G.each) + ' চাল ফুরোল। ' + (e ? 'যার গুটি বেশি, জিত তার।' : 'দু\'পক্ষের গুটি সমান।') + cnt;
                        return (!s.c[s.t] ? 'সব গুটি কাটা পড়ল।' : 'আর চাল নেই।') + cnt;
                    },
                    count(s) {
                        [0, 1].forEach((i) => v.count(i, d(s.c[i]) + 'টা গুটি'));
                        const n = Math.max(0, mine(s));
                        left.firstChild.textContent = d(n); left.lastChild.textContent = 'চাল বাকি';
                        left.classList.toggle('is-low', n <= 5);
                        left.setAttribute('aria-label', 'চাল বাকি ' + d(n));
                    },
                });
                const s = G.start(v.first());
                const svg = el('svg', { viewBox: '0 0 5 ' + H, 'aria-hidden': 'true' });
                lines.forEach(([x1, y1, x2, y2]) => svg.append(el('line', { svg: 1, x1: x1 + .5, y1: y1 + .5, x2: x2 + .5, y2: y2 + .5 })));
                let ui = null;
                const cells = pts.map(([x, y], i) => el('button', { type: 'button', style: `left:${(x + .5) * 20}%;top:${(y + .5) / H * 100}%`, onclick: () => ui.tap(i) }));
                const NAME = ['লাল গুটি', 'সোনালি গুটি'];
                const paint = (b, m) => cells.forEach((c, i) => {
                    c.classList.toggle('is-0', b[i] === 0); c.classList.toggle('is-1', b[i] === 1);
                    c.classList.toggle('is-from', Boolean(m) && i === m.f && b[i] < 0);
                    c.setAttribute('aria-label', 'সারি ' + d(pts[i][1] + 1) + ', ঘর ' + d(pts[i][0] + 1) + ': ' + (b[i] < 0 ? 'ফাঁকা' : NAME[b[i]]));
                });
                const side = el('div', { class: 'sg-side' }, [sizes, left]);
                const board = el('div', { class: 'sg' + (size === 's' ? ' is-small' : '') }, [svg, ...cells]);
                v.body.append(el('div', { class: 'sg-wrap' }, [board, side]));
                if (ctx.test) board.hp = { G };
                ui = hopper(v, ctx, G, s, SHOLO_LV, cells, paint, true);
                side.append(ui.stopBtn);
                if (!v.bot(s.t)) v.say((v.ai ? 'আপনি আগে: ' : v.name(s.t) + ' আগে: ') + 'নিজের গুটি ছুঁয়ে পাশের ফাঁকা ঘর ছুঁন');
            },
        });
    },
});
