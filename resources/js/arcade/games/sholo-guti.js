/* D494: ষোলো গুটি (Sixteen Pieces), the old capture game of Bengal's courtyards. The board is the five-by-five
   lined square with a triangle on two opposite sides: 37 points. Each side has sixteen pieces and the middle row
   starts empty. Rules used (the commonly recorded ones): a piece moves one step along a line, in any direction, to
   an empty point; it captures by jumping over a neighbouring enemy piece along a line to the empty point behind;
   one piece may go on jumping in the same turn and may stop when it likes; capturing is not compulsory. The side
   that loses every piece, or cannot move, has lost. Our own addition, said on the page: sixty moves in a row
   without a capture end the game level. The computer searches the game tree (minimax, alpha-beta). */

/* ---- the two-player kit. A game file may not share a module with another (each is its own small chunk), so these
   lines are the same in every game of the দু'জনে shelf: the two name chips with the running tally, the choice
   "with the computer / two players", a new-game button, arrow keys over the board, and the end of a game. ---- */
const KIT_CSS = `
.dv { display: grid; gap: .55rem; max-width: 26rem; margin-inline: auto; }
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
@media (prefers-reduced-motion: reduce) { .dv * { animation: none !important; transition: none !important; } }
`;
const versus = (stage, ctx, o) => {
    const { el } = ctx, S = ctx.store;
    ctx.css(KIT_CSS + (o.css || ''));
    let gen = 0, sides = [], chips = [];
    const who = el('div', { class: 'dv-who' }), opts = el('div', { class: 'dv-opts' }), body = el('div', { class: 'dv-body' }), msg = el('p', { class: 'dv-msg' }), foot = el('div', { class: 'dv-foot' });
    stage.append(el('div', { class: 'dv' }, [who, opts, body, msg, foot]));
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
            chips = list.map(([name, cls], i) => el('div', { class: 'dv-chip' }, [el('i', { class: 'dv-pc ' + cls, 'aria-hidden': 'true' }), el('span', {}, [el('b', { text: name }), el('small')]), el('em', { text: ctx.digits(w[i] || 0), 'aria-label': 'জেতা দান ' + ctx.digits(w[i] || 0) })]));
            who.replaceChildren(...chips);
            who.classList.toggle('is-many', list.length > 2);
        },
        pair(a, ca, b, cb) { api.sides(api.ai ? [['আপনি', ca], ['কম্পিউটার', cb, 1]] : [[a, ca], [b, cb]]); },
        bot: (i) => Boolean(sides[i] && sides[i][2]),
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
            const line = 'এ পর্যন্ত: ' + sides.map(([n], i) => n + ' ' + ctx.digits(tl.w[i] || 0)).join(' · ') + (tl.d ? ' · সমান ' + ctx.digits(tl.d) : '') + '।';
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
        msg.textContent = '';
        api.paint = null;
        o.play(api);
        foot.append(
            el('div', { class: 'hp-arc-row', role: 'group', 'aria-label': 'কার সঙ্গে খেলবেন' }, [['ai', 'কম্পিউটারের সঙ্গে'], ['2p', 'দু\'জনে']].map(([k, label]) => el('button', { type: 'button', class: 'hp-arc-k is-soft', 'aria-pressed': String(mode() === k), text: o.many && k === '2p' ? 'বন্ধুরা মিলে' : label, onclick: () => { ctx.sound('tap'); S.set('m', k); fresh(); } }))),
            el('button', { type: 'button', class: 'hp-arc-k is-soft', 'aria-label': 'নতুন দান', text: 'নতুন দান', onclick: () => { ctx.sound('tap'); fresh(); } }),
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
   G.val(s) → how good the position looks for side 0. lv: { d: plies, ms: time allowed, slip: chance of a loose move }. ---- */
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
        // a loose move now and then at the lower levels: never when a win is in hand, never one that loses at once
        if (lv.slip && top < 9e5 && Math.random() < lv.slip) { const ok = best.filter((x) => x.v > -9e5); if (ok.length) from = ok; }
        const m = from[Math.floor(Math.random() * from.length)].m;
        later(() => done(m), Math.max(0, 450 - (performance.now() - t0)));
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
    if (moves.length < 2) return later(() => done(moves[0]), 450);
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


hpArcade.mount('sholo-guti', {
    init(stage, ctx) {
        return versus(stage, ctx, {
            css: `
.sg { position: relative; margin-inline: auto; width: min(100%, 16.2rem); aspect-ratio: 5 / 9; }
.sg svg { position: absolute; inset: 0; width: 100%; height: 100%; }
.sg line { stroke: var(--color-peach); stroke-width: .05; stroke-linecap: round; }
.sg button { position: absolute; width: 17.5%; aspect-ratio: 1; transform: translate(-50%, -50%); border-radius: 99px; }
.sg button::before { content: ''; position: absolute; inset: 34%; border-radius: 99px; background: var(--color-peach); }
.sg button.is-0::before, .sg button.is-1::before { inset: 7%; border: 2px solid #fff; }
.sg button.is-0::before { background: var(--color-red); }
.sg button.is-1::before { background: radial-gradient(circle, var(--color-navy) 0 26%, var(--color-peach) 29%); }
.sg button.is-can::before { box-shadow: 0 0 0 2px var(--color-navy), 0 0 0 4px rgba(255,255,255,.55); }
.sg button.is-sel::before { box-shadow: 0 0 0 3px var(--color-navy), 0 0 0 6px var(--color-sky-light); transform: scale(1.08); }
.sg button.is-to::before { inset: 22%; border: 3px dashed #fff; background: var(--color-sky-deep); }
.sg button.is-from::after { content: ''; position: absolute; inset: 14%; border: 2px dashed rgba(255,255,255,.6); border-radius: 99px; }
.sg button:focus-visible { outline: 3px solid var(--color-sky-light); outline-offset: -2px; }
.sg-bar { display: flex; min-height: 44px; justify-content: center; margin-top: .3rem; }
`,
            play(v) {
                const { el } = v, d = ctx.digits;
                v.pair('লাল', 'dv-a', 'সোনালি', 'dv-b');
                // the 37 points and the lines between them
                const pts = [], id = {};
                const add = (x, y) => { id[x + ',' + y] = pts.length; pts.push([x, y]); };
                [0, 2, 4].forEach((x) => add(x, 0)); [1, 2, 3].forEach((x) => add(x, 1));
                for (let y = 2; y <= 6; y++) for (let x = 0; x <= 4; x++) add(x, y);
                [1, 2, 3].forEach((x) => add(x, 7)); [0, 2, 4].forEach((x) => add(x, 8));
                const N = pts.length, adj = pts.map(() => []), lines = [];
                const link = (x1, y1, x2, y2) => { const a = id[x1 + ',' + y1], b = id[x2 + ',' + y2]; if (a === undefined || b === undefined || adj[a].includes(b)) return; adj[a].push(b); adj[b].push(a); lines.push([x1, y1, x2, y2]); };
                for (let y = 2; y <= 6; y++) for (let x = 0; x <= 4; x++) {
                    if (x < 4) link(x, y, x + 1, y);
                    if (y < 6) link(x, y, x, y + 1);
                    if ((x + y) % 2 === 0 && y < 6) { if (x < 4) link(x, y, x + 1, y + 1); if (x > 0) link(x, y, x - 1, y + 1); }
                }
                for (const f of [(y) => y, (y) => 8 - y]) {
                    link(0, f(0), 2, f(0)); link(2, f(0), 4, f(0)); link(1, f(1), 2, f(1)); link(2, f(1), 3, f(1));
                    link(0, f(0), 1, f(1)); link(1, f(1), 2, f(2)); link(2, f(0), 2, f(1)); link(2, f(1), 2, f(2)); link(4, f(0), 3, f(1)); link(3, f(1), 2, f(2));
                }
                // a jump: over a neighbour to the next point straight on along the same line
                const jumps = pts.map(([x, y], a) => adj[a].map((o) => [o, id[(2 * pts[o][0] - x) + ',' + (2 * pts[o][1] - y)]]).filter(([o, l]) => l !== undefined && adj[o].includes(l)));
                const midOf = {};
                jumps.forEach((js, a) => js.forEach(([o, l]) => { midOf[a * 64 + l] = o; }));
                const G = {
                    E: -1,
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
                        return { b, c, t: 1 - s.t, q: m.x.length ? 0 : s.q + 1, hot: m.x.length > 0 };
                    },
                    end(s) { if (!s.c[s.t] || !G.moves(s).length) return s.t ? 1e6 : -1e6; return s.q >= 120 ? 0 : null; },
                    hot: (s) => s.hot,
                    val(s) { let x = (s.c[0] - s.c[1]) * 100; for (let i = 0; i < N; i++) { const q = s.b[i]; if (q < 0) continue; const w = 4 - Math.abs(pts[i][0] - 2) - Math.abs(pts[i][1] - 4) / 2; x += q ? -w : w; } return x; },
                    note: (s, e) => (!e ? d(60) + ' চালে কেউ কাটতে পারল না।' : !s.c[s.t] ? 'সব গুটি কাটা পড়ল।' : 'আর চাল নেই।') + ' গুটি বাকি ' + d(s.c[0]) + '–' + d(s.c[1]) + '।',
                    count: (s) => [0, 1].forEach((i) => v.count(i, d(s.c[i]) + 'টা গুটি')),
                };
                const b0 = new Int8Array(N).fill(-1);
                pts.forEach(([, y], i) => { if (y < 4) b0[i] = 1; else if (y > 4) b0[i] = 0; });
                const s = { b: b0, c: [16, 16], t: v.first(), q: 0, hot: false };
                const svg = el('svg', { viewBox: '0 0 5 9', 'aria-hidden': 'true' });
                lines.forEach(([x1, y1, x2, y2]) => svg.append(el('line', { svg: 1, x1: x1 + .5, y1: y1 + .5, x2: x2 + .5, y2: y2 + .5 })));
                let ui = null;
                const cells = pts.map(([x, y], i) => el('button', { type: 'button', style: `left:${(x + .5) * 20}%;top:${(y + .5) / 9 * 100}%`, onclick: () => ui.tap(i) }));
                const NAME = ['লাল গুটি', 'সোনালি গুটি'];
                const paint = (b, m) => cells.forEach((c, i) => {
                    c.classList.toggle('is-0', b[i] === 0); c.classList.toggle('is-1', b[i] === 1);
                    c.classList.toggle('is-from', Boolean(m) && i === m.f && b[i] < 0);
                    c.setAttribute('aria-label', 'সারি ' + d(pts[i][1] + 1) + ', ঘর ' + d(pts[i][0] + 1) + ': ' + (b[i] < 0 ? 'ফাঁকা' : NAME[b[i]]));
                });
                const bar = el('div', { class: 'sg-bar' });
                v.body.append(el('div', { class: 'sg' }, [svg, ...cells]), bar);
                const LV = { sohoj: { d: 1, slip: .3 }, majhari: { d: 3, slip: .05 }, kothin: { d: 6, ms: 900 } };
                ui = hopper(v, ctx, G, s, LV, cells, paint, true);
                bar.append(ui.stopBtn);
                if (!v.bot(s.t)) v.say((v.ai ? 'আপনি আগে: ' : v.name(s.t) + ' আগে: ') + 'নিজের গুটি ছুঁয়ে, তারপর পাশের ফাঁকা ঘর ছুঁন');
            },
        });
    },
});
