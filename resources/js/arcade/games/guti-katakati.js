/* D494: গুটি কাটাকাটি (draughts) on the eight-by-eight board, twelve pieces a side on the dark squares.
   Rules used (the standard English game): a piece moves one square diagonally forward; it captures by jumping an
   enemy piece on the next square to the empty square behind it. Capturing is compulsory: if a capture can be
   made, one must be, and a piece that can jump again must go on; with several captures to choose from, any may
   be taken. A piece reaching the far row becomes a রাজা (king), which moves and captures one square backwards
   too; a piece crowned in the middle of a capture stops there. A side with no piece or no move has lost.
   Our own addition, said on the page: after twenty-five moves each without a capture or a plain piece moving the
   side with more pieces wins (equal counts are level).
   The computer searches the game tree (minimax, alpha-beta), deeper at each level. */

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


/* the rules, apart from the page (a test plays them) */
const gutiKatakatiRules = () => {
    const ok = (r, c) => r >= 0 && r < 8 && c >= 0 && c < 8;
    const DIRS = [[-1, -1], [-1, 1], [1, -1], [1, 1]];          // side 0 sits at the bottom and moves up the board
    const sideOf = (q) => (q > 0 ? 0 : q < 0 ? 1 : -1);
    const QUIET = 50;
    const G = {
        E: 0, QUIET,
        mid: (a, b) => (Math.abs((a >> 3) - (b >> 3)) === 2 ? (a + b) >> 1 : -1),
        mine: (s, i) => sideOf(s.b[i]) === s.t,
        moves(s) {
            if (s.m) return s.m;
            const b = s.b, me = s.t, caps = [], steps = [];
            const dirs = (q) => (Math.abs(q) === 2 ? DIRS : me ? DIRS.slice(2) : DIRS.slice(0, 2));
            const chain = (f, q, cur, path, taken) => {
                let more = false;
                const r = cur >> 3, c = cur & 7;
                for (const [dr, dc] of dirs(q)) {
                    const r2 = r + 2 * dr, c2 = c + 2 * dc;
                    if (!ok(r2, c2)) continue;
                    const o = (r + dr) * 8 + c + dc, l = r2 * 8 + c2;
                    if (sideOf(b[o]) !== 1 - me || taken.includes(o) || (b[l] !== 0 && l !== f)) continue;
                    more = true;
                    const p = [...path, l], x = [...taken, o];
                    // a plain piece that reaches the far row is crowned and stops
                    if (Math.abs(q) === 1 && r2 === (me ? 7 : 0)) caps.push({ f, p, x }); else chain(f, q, l, p, x);
                }
                if (!more && path.length) caps.push({ f, p: path, x: taken });
            };
            for (let i = 0; i < 64; i++) if (sideOf(b[i]) === me) chain(i, b[i], i, [], []);
            if (caps.length) return (s.m = caps.sort((m, n) => n.x.length - m.x.length));
            for (let i = 0; i < 64; i++) if (sideOf(b[i]) === me) { const r = i >> 3, c = i & 7; for (const [dr, dc] of dirs(b[i])) if (ok(r + dr, c + dc) && !b[(r + dr) * 8 + c + dc]) steps.push({ f: i, p: [(r + dr) * 8 + c + dc], x: [] }); }
            return (s.m = steps);
        },
        play(s, m) {
            const b = s.b.slice(), to = m.p[m.p.length - 1];
            let q = b[m.f];
            const man = Math.abs(q) === 1;
            b[m.f] = 0; for (const o of m.x) b[o] = 0;
            if (man && (to >> 3) === (s.t ? 7 : 0)) q *= 2;
            b[to] = q;
            return { b, t: 1 - s.t, q: m.x.length || man ? 0 : s.q + 1, hot: m.x.length > 0 };
        },
        left: (s) => [0, 1].map((k) => s.b.reduce((a, q) => a + (sideOf(q) === k ? 1 : 0), 0)),
        /* null while the game goes on; > 0 the first side has won, < 0 the second, 0 level. No move: lost. Twenty-five
           moves each with no capture and no plain piece moving: the side with more pieces wins; only equal counts are level. */
        end(s) {
            if (!G.moves(s).length) return s.t ? 1e6 : -1e6;
            if (s.q < QUIET) return null;
            const n = G.left(s);
            return n[0] > n[1] ? 1e6 : n[0] < n[1] ? -1e6 : 0;
        },
        hot: (s) => s.hot,
        val(s) {
            let x = 0;
            for (let i = 0; i < 64; i++) {
                const q = s.b[i]; if (!q) continue;
                const r = i >> 3, c = i & 7, mid = (c > 1 && c < 6 ? 3 : 0);
                if (q === 1) x += 100 + (7 - r) * 4 + mid + (r === 7 ? 8 : 0);
                else if (q === -1) x -= 100 + r * 4 + mid + (r === 0 ? 8 : 0);
                else x += (q > 0 ? 1 : -1) * (165 + mid * 2);
            }
            return x;
        },
    };
    G.start = (t) => { const b = new Int8Array(64); for (let i = 0; i < 64; i++) { const r = i >> 3; if (((r + (i & 7)) & 1) && r !== 3 && r !== 4) b[i] = r < 3 ? -1 : 1; } return { b, t, q: 0, hot: false }; };
    return G;
};
/* সহজ looks one move ahead and makes two moves in five without looking */
const GUTI_LV = { sohoj: { d: 1, blind: .55 }, majhari: { d: 3, slip: .1 }, kothin: { d: 9, ms: 900 } };

hpArcade.mount('guti-katakati', {
    lab: { rules: gutiKatakatiRules, levels: GUTI_LV, think },
    init(stage, ctx) {
        return versus(stage, ctx, {
            css: `
.gk { display: grid; grid-template-columns: repeat(8, 1fr); margin-inline: -.9rem; overflow: hidden; border: 3px solid var(--color-peach); border-radius: .8rem; }
.gk i { aspect-ratio: 1; background: var(--color-peach-light); }
.gk button { position: relative; aspect-ratio: 1; min-width: 0; background: var(--color-sky-night); }
.gk button::before { content: ''; position: absolute; inset: 36%; border-radius: 99px; }
.gk button.is-0::before, .gk button.is-1::before { inset: 9%; border: 2px solid #fff; }
.gk button.is-0::before { background: var(--color-red); }
.gk button.is-1::before { background: radial-gradient(circle, var(--color-navy) 0 26%, var(--color-peach) 29%); }
.gk button.is-k::after { content: '★'; position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; line-height: 1; color: #fff; }
.gk button.is-1.is-k::before { background: var(--color-peach); }
.gk button.is-1.is-k::after { color: var(--color-navy); }
.gk button.is-can::before { box-shadow: 0 0 0 2px var(--color-sky-night), 0 0 0 4px rgba(255,255,255,.6); }
.gk button.is-sel::before { box-shadow: 0 0 0 3px var(--color-sky-night), 0 0 0 6px var(--color-sky-light); }
.gk button.is-to::before { inset: 26%; border: 3px dashed #fff; background: var(--color-sky-deep); }
.gk button.is-from { box-shadow: inset 0 0 0 3px rgba(255,255,255,.35); }
.gk button:focus-visible { outline: 3px solid var(--color-sky-light); outline-offset: -3px; }
`,
            play(v) {
                const { el } = v, d = ctx.digits;
                v.pair('লাল', 'dv-a', 'সোনালি', 'dv-b');
                const G = gutiKatakatiRules();
                Object.assign(G, {
                    note(s, e) { const n = G.left(s); return (s.q >= G.QUIET && G.moves(s).length ? d(25) + ' চাল ধরে কেউ কাটেনি, সাধারণ গুটিও নড়েনি। ' + (e ? 'যার গুটি বেশি, জিত তার।' : 'দু\'পক্ষের গুটি সমান।') : n[s.t] ? 'আর চাল নেই।' : 'সব গুটি কাটা পড়ল।') + ' গুটি বাকি ' + d(n[0]) + '–' + d(n[1]) + '।'; },
                    count(s) { const n = G.left(s); [0, 1].forEach((i) => v.count(i, d(n[i]) + 'টা গুটি')); },
                    say: (s, legal, bot) => (!bot && legal[0].x.length ? (v.ai ? 'আপনার চাল: ' : v.name(s.t) + ': ') + 'কাটার সুযোগ আছে, কাটতেই হবে' : ''),
                    why: (s, legal) => (legal[0].x.length ? 'কাটার সুযোগ থাকলে কাটতেই হবে: দাগ দেওয়া গুটি ধরুন' : 'এই গুটির চাল নেই'),
                });
                const s = G.start(v.first());
                let ui = null;
                const cells = [...Array(64).keys()].map((i) => (((i >> 3) + (i & 7)) & 1 ? el('button', { type: 'button', onclick: () => ui.tap(i) }) : null));
                const NAME = { 1: 'লাল গুটি', 2: 'লাল রাজা', '-1': 'সোনালি গুটি', '-2': 'সোনালি রাজা', 0: 'ফাঁকা' };
                const paint = (b, m) => cells.forEach((c, i) => {
                    if (!c) return;
                    c.classList.toggle('is-0', b[i] > 0); c.classList.toggle('is-1', b[i] < 0); c.classList.toggle('is-k', Math.abs(b[i]) === 2);
                    c.classList.toggle('is-from', Boolean(m) && i === m.f && !b[i]);
                    c.setAttribute('aria-label', 'সারি ' + d((i >> 3) + 1) + ', ঘর ' + d((i & 7) + 1) + ': ' + NAME[b[i]]);
                });
                v.body.append(el('div', { class: 'gk' }, cells.map((c) => c || el('i'))));
                ui = hopper(v, ctx, G, s, GUTI_LV, cells, paint, false);
                if (!v.bot(s.t)) v.say((v.ai ? 'আপনি আগে: ' : v.name(s.t) + ' আগে: ') + 'নিজের গুটি ছুঁয়ে, তারপর কোনাকুনি ফাঁকা ঘর ছুঁন');
            },
        });
    },
});
