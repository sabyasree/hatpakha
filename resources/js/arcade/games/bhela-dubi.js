/* D501: ভেলাডুবি (Sinking Rafts), a game of our own making. A pond of rafts, six across and seven down; each side has
   one piece. A turn is one hop to a raft next to yours (any of the eight directions); the raft you leave sinks. A
   strong raft (marked ২) carries twice: it sinks the second time it is left. Whoever has no raft to hop to on their
   turn has lost, so a game cannot end level. Every game has a new pond: four rafts are missing and four are strong,
   placed by chance so that neither side begins better off. D507: a game is a match of ponds, three ponds won. Two players on one phone, or the computer at three
   strengths (minimax with alpha-beta cuts; at কঠিন it counts the water each side can still reach and, once the two are
   cut apart, each side's longest walk). Own look: night-blue water, pale rafts, red and gold pieces. */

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
        // D509: lv.safe (a number of the computer's own hops): in its first hops of a pond even a move made without looking
        // never lands where there is no hop onward while another raft is open (G.dead), unless the hop wins at once.
        if (lv.safe && G.dead && top < 9e5 && G.hops(s) < 2 * lv.safe) { const open = best.filter((x) => !G.dead(s, x.m)); if (open.length) { const ok = from.filter((x) => open.includes(x)); from = ok.length ? ok : open; } }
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
const bhelaDubiRules = (W = 6, H = 7, NH = 4, NS = 4) => {
    const N = W * H, A = (H - 1) * W + 1, Z = W - 2;      // the two starting rafts: bottom row for side 0, top row for side 1
    const NB = Array.from({ length: N }, (_, i) => { const r = Math.floor(i / W), c = i % W, out = []; for (let dr = -1; dr <= 1; dr++) for (let dc = -1; dc <= 1; dc++) { const rr = r + dr, cc = c + dc; if ((dr || dc) && rr >= 0 && rr < H && cc >= 0 && cc < W) out.push(rr * W + cc); } return out; });
    const dist = new Int8Array(N), dist2 = new Int8Array(N), q = new Int16Array(N);
    /* how many steps to each raft from `from` (the other piece's raft cannot be stepped on) */
    const flood = (b, from, block, d) => { d.fill(-1); d[from] = 0; let h = 0, t = 0; q[t++] = from; while (h < t) { const i = q[h++]; for (const j of NB[i]) if (b[j] && d[j] < 0 && j !== block) { d[j] = d[i] + 1; q[t++] = j; } } return t - 1; };
    /* the longest walk a piece alone can still make from `i` (counted out; null when the count gets too long) */
    let budget = 0;
    const walk = (b, i, block) => { if (--budget < 0) return 0; let best = 0; const keep = b[i]; b[i] = keep - 1; for (const j of NB[i]) if (b[j] && j !== block) { const x = 1 + walk(b, j, block); if (x > best) best = x; } b[i] = keep; return best; };
    const G = {
        N, W, H, NB, A, Z,
        moves: (s) => { const me = s.p[s.t], you = s.p[1 - s.t]; return NB[me].filter((j) => s.b[j] && j !== you); },
        play: (s, j) => { const b = s.b.slice(), p = s.p.slice(); b[p[s.t]]--; p[s.t] = j; return { b, p, t: 1 - s.t, deep: s.deep }; },
        /* the side that has to move and cannot has lost: there is no level game */
        end: (s) => { const me = s.p[s.t], you = s.p[1 - s.t]; for (const j of NB[me]) if (s.b[j] && j !== you) return null; return s.t ? 1e6 : -1e6; },
        reach: (s, side) => flood(s.b, s.p[side], s.p[1 - side], dist),
        /* how many hops this pond has seen (each hop takes one turn of carrying from a raft) */
        hops: (s) => { let left = 0; for (let i = 0; i < N; i++) left += s.b[i]; return N - NH + NS - left; },
        /* would the mover stand on a raft with no hop onward after hopping to j? (the raft left behind has sunk or lost a turn by then) */
        dead: (s, j) => { const n = G.play(s, j); return !NB[j].some((k) => n.b[k] && k !== n.p[n.t]); },
        val: (s) => {
            const a = flood(s.b, s.p[0], s.p[1], dist), z = flood(s.b, s.p[1], s.p[0], dist2);
            let mine = 0, yours = 0, both = 0;
            for (let i = 0; i < N; i++) { const x = dist[i], y = dist2[i]; if (x > 0 && y > 0) { both++; if (x < y || (x === y && !s.t)) mine++; else yours++; } else if (x > 0) mine++; else if (y > 0) yours++; }
            if (!both && s.deep) {
                // the two waters are apart: each side walks alone, and the longer walk wins (counted out when it is short enough)
                budget = 3000; const b = s.b.slice(), la = walk(b, s.p[0], s.p[1]), lz = budget >= 0 ? walk(b, s.p[1], s.p[0]) : 0;
                if (budget >= 0) return (la > lz || (la === lz && s.t) ? 8e5 : -8e5) + la - lz;
            }
            return (mine - yours) * (both ? 10 : 30) + (a - z);
        },
    };
    /* সহজ does not count the water: it only looks at how many rafts lie right around each piece */
    G.near = { ...G, val: (s) => G.moves({ ...s, t: 0 }).length - G.moves({ ...s, t: 1 }).length };
    /* a new water for each game: NH rafts are gone, NS are strong (they carry twice); every raft can be reached, and neither side begins better placed */
    G.start = (t, deep) => {
        for (let tries = 0; ; tries++) {
            const b = new Uint8Array(N).fill(1), free = [...Array(N).keys()].filter((i) => i !== A && i !== Z && !NB[A].includes(i) && !NB[Z].includes(i));
            for (let k = 0; k < NH + NS; k++) { const i = free.splice(Math.floor(Math.random() * free.length), 1)[0]; b[i] = k < NH ? 0 : 2; }
            const s = { b, p: [A, Z], t, deep };
            if (flood(b, A, -1, dist) !== N - NH - 1) continue;
            const v0 = G.val({ ...s, t: 0, deep: 0 }), v1 = G.val({ ...s, t: 1, deep: 0 });
            if (tries > 200 || (v0 >= 0 && v1 <= 0 && v0 - v1 <= 40)) return s;
        }
    };
    return G;
};
/* সহজ hardly looks: three hops in five go to any raft at all, but in its first six hops of a pond never to a raft with
   no way on (D509: it used to corner itself within seconds, and random tapping won). মাঝারি looks three hops ahead for
   a trap but does not count the water. কঠিন counts it six hops ahead and, once the two are cut apart, each side's
   longest walk; about one hop in sixteen it plays any hop that does not lose at once (D509: at fourteen hops ahead and
   no loose hop a careful player won no match in six). Set by play (tests/js/bhela-dubi.check.mjs). */
const BHELA_LV = { sohoj: { d: 1, near: 1, blind: .6, safe: 6 }, majhari: { d: 3, near: 1, blind: .47 }, kothin: { d: 6, ms: 900, deep: 1, slip: .06 } };
/* D507: a game (দান) is a match of ponds: whoever wins three ponds first has the game. One pond was over in twenty to
   thirty seconds; a match takes three to five minutes. The two strengths above were set again by play so that a
   beginner still wins about two MATCHES in three on সহজ and one in three on মাঝারি. */
const BHELA_PONDS = 3;

hpArcade.mount('bhela-dubi', {
    lab: { rules: bhelaDubiRules, levels: BHELA_LV, think, ponds: BHELA_PONDS },
    init(stage, ctx) {
        return versus(stage, ctx, {
            css: `
.bd { display: grid; grid-template-columns: repeat(6, 1fr); gap: 4px; border: 2px solid var(--color-sky-deep); border-radius: 1rem; background: var(--color-sky-night); padding: 6px; }
.bd button { position: relative; z-index: 0; aspect-ratio: 1; min-width: 0; border-radius: .7rem; font: 800 .8rem var(--font-sans); color: var(--color-navy); }
.bd button::before { content: ''; position: absolute; inset: 0; z-index: -1; border-radius: inherit; background: var(--color-peach-light); box-shadow: inset 0 -4px 0 var(--color-peach); }
.bd button.is-2::before { background: var(--color-peach); box-shadow: inset 0 0 0 3px var(--color-peach-deep), inset 0 -6px 0 var(--color-peach-deep); }
.bd button.is-2 span { position: absolute; right: 4px; top: 2px; line-height: 1; }
.bd button.is-0::before { background: none; box-shadow: none; }
.bd button.is-gone::before { background: none; box-shadow: none; border: 2px dashed rgba(255,255,255,.2); border-radius: 99px; inset: 30%; }
.bd button.is-sink::after { content: ''; position: absolute; inset: 0; border-radius: inherit; background: var(--color-peach-light); animation: bd-sink .45s ease-in both; }
.bd button.is-ok::before { box-shadow: inset 0 0 0 3px var(--color-sky-deep), inset 0 -4px 0 var(--color-peach); }
.bd button.is-2.is-ok::before { box-shadow: inset 0 0 0 3px var(--color-sky-deep), inset 0 -6px 0 var(--color-peach-deep); }
.bd button.is-ok::after { content: ''; position: absolute; left: 50%; top: 50%; width: 14px; height: 14px; margin: -7px; border-radius: 99px; background: var(--color-sky-deep); }
.bd button i { position: absolute; inset: 14%; border: 2px solid #fff; border-radius: 99px; box-shadow: 0 3px 0 rgba(0,0,0,.35); }
.bd button i.is-a { background: var(--color-red); }
.bd button i.is-b { background: radial-gradient(circle, var(--color-navy) 0 26%, var(--color-peach) 29%); }
.bd button i.is-turn { outline: 3px solid var(--color-sky-light); outline-offset: 2px; }
.bd button i.is-stuck { opacity: .55; }
.bd button:focus-visible { outline: 3px solid var(--color-sky-light); outline-offset: -3px; }
.bd-match { margin-bottom: .35rem; text-align: center; font-size: .88rem; line-height: 1.3; color: var(--color-peach-light); }
.bd-match b { color: var(--color-peach); }
.bd-match span { white-space: nowrap; }
.bd-match .bd-tally { display: block; font-size: .92em; opacity: .85; }
.is-bd .dv-chip em { display: none; }
.bd-pips { display: flex; flex: none; gap: 3px; }
.bd-pips i { width: 11px; height: 11px; border: 2px solid var(--color-peach); border-radius: 99px; }
@media (max-width: 420px) { .bd-pips { flex-direction: column-reverse; gap: 2px; } .bd-pips i { width: 9px; height: 9px; } }
.bd-pips i.is-on { background: var(--color-peach); }
@keyframes bd-sink { to { transform: scale(.2); opacity: 0; } }
@media (prefers-reduced-motion: reduce) { .bd button.is-sink::after { display: none; } }
@media (max-width: 359px) { .bd { gap: 3px; margin-inline: -.9rem; padding: 4px; } }
@media (max-width: 380px) and (max-height: 760px) { .bd-match { margin: -.25rem 0 .05rem; font-size: .8rem; line-height: 1.15; } .bd-match span:not(.bd-tally) { display: none; } .bd-match .bd-tally { display: inline; font-size: 1em; } .bd { gap: 3px; padding: 4px; } }
`,
            play(v) {
                const { el } = v, d = ctx.digits, G = bhelaDubiRules(), LV = BHELA_LV[ctx.level] || BHELA_LV.sohoj;
                v.pair('লাল', 'dv-a', 'সোনালি', 'dv-b');
                v.body.parentNode.classList.add('is-bd');
                /* D509: a match under way is kept in this browser (one for each level, one for two players), so a reload,
                   a look at another level or a way out of the page does not throw it away; "নতুন দান" asks first. */
                const KEY = 'run' + (v.ai ? ctx.level : '2p');
                const kept = (() => { const k = ctx.store.get(KEY, null); try { if (k && k.b.length === G.N && k.first.length === G.N && k.won.length === 2 && Math.max(...k.won) < BHELA_PONDS && k.p[0] !== k.p[1] && k.b[k.p[0]] && k.b[k.p[1]] && (k.t === 0 || k.t === 1)) return k; } catch (e) { /* not a match of ours */ } return null; })();
                const won = kept ? [kept.won[0] | 0, kept.won[1] | 0] : [0, 0], opener = kept ? kept.opener % 2 : v.first();
                let pond = kept ? kept.pond | 0 : 0, s = kept ? { b: Uint8Array.from(kept.b), p: kept.p.slice(0, 2), t: kept.t, deep: LV.deep } : G.start(opener, LV.deep), busy = false, over = false, sunk = -1, done = false;
                let first = kept ? Uint8Array.from(kept.first) : s.b.slice();                       // what the pond began with: a raft that sank is drawn apart from water that was always there
                if (kept && G.end(s) !== null) { pond++; s = G.start((opener + pond) % 2, LV.deep); first = s.b.slice(); }      // left between two ponds
                const running = () => !done && (won[0] + won[1] > 0 || G.hops(s) > 0);
                const keep = () => ctx.store.set(KEY, running() ? { won, pond, opener, b: Array.from(s.b), p: s.p, t: s.t, first: Array.from(first) } : null);
                v.guard = { on: running, clear: () => ctx.store.set(KEY, null) };
                /* the ponds won in this match stand as three pips beside each name; the matches won are named in the line above the pond */
                const pips = [0, 1].map((k) => { const p = el('div', { class: 'bd-pips', role: 'img' }); v.chip(k).append(p); return p; });
                const cells = [...Array(G.N).keys()].map((i) => el('button', { type: 'button', onclick: () => tap(i) }));
                const match = el('p', { class: 'bd-match' });
                v.body.append(match, el('div', { class: 'bd' }, cells));
                const NAME = ['লাল', 'সোনালি'];
                const paint = () => {
                    const tl = v.won();
                    match.replaceChildren(el('b', { text: 'পুকুর ' + d(pond + 1) }), ' · ', el('span', { text: 'আগে ' + d(BHELA_PONDS) + 'টে পুকুর জিতলে দান ' }), el('span', { class: 'bd-tally', text: 'এ পর্যন্ত জেতা দান: ' + v.name(0) + ' ' + d(tl[0] || 0) + ' · ' + v.name(1) + ' ' + d(tl[1] || 0) }));
                    pips.forEach((p, k) => { p.setAttribute('aria-label', 'এই দানে জেতা পুকুর ' + d(won[k])); p.replaceChildren(...[...Array(BHELA_PONDS).keys()].map((n) => el('i', { class: n < won[k] ? 'is-on' : '' }))); });
                    const ok = over || busy ? [] : G.moves(s);
                    cells.forEach((c, i) => {
                        const q = s.b[i], who = s.p.indexOf(i), can = ok.includes(i);
                        c.className = 'is-' + q + (!q && first[i] ? ' is-gone' : '') + (can ? ' is-ok' : '') + (i === sunk ? ' is-sink' : '');
                        c.disabled = !q;
                        c.replaceChildren(...(q === 2 ? [el('span', { 'aria-hidden': 'true', text: d(2) })] : []), ...(who < 0 ? [] : [el('i', { class: (who ? 'is-b' : 'is-a') + (who === s.t && !over ? ' is-turn' : '') + (over && who === s.t ? ' is-stuck' : '') })]));
                        c.setAttribute('aria-label', 'সারি ' + d(Math.floor(i / G.W) + 1) + ', ঘর ' + d(i % G.W + 1) + ': ' + (who >= 0 ? NAME[who] + ' ঘুঁটি' : !q ? 'জল' : (q === 2 ? 'শক্ত ভেলা' : 'ভেলা') + (can ? ', লাফ দেওয়া যায়' : '')));
                    });
                    [0, 1].forEach((k) => v.count(k, 'নাগালে ' + d(G.reach(s, k)) + 'টা'));
                };
                v.paint = paint;
                const hop = (j) => {
                    const side = s.t, from = s.p[side];
                    s = G.play(s, j);
                    sunk = s.b[from] ? -1 : from;
                    ctx.sound(sunk < 0 ? 'tap' : 'tick'); ctx.haptic(12);
                    ctx.announce(v.name(side) + ': সারি ' + d(Math.floor(j / G.W) + 1) + ', ঘর ' + d(j % G.W + 1) + (sunk < 0 ? '' : '; ছেড়ে আসা ভেলা ডুবল'));
                    if (G.end(s) !== null) {
                        over = true; won[side]++; done = won[side] >= BHELA_PONDS; keep(); paint();
                        cells[j].classList.add('dv-pop');
                        const why = (!v.ai ? NAME[s.t] + ' ঘুঁটির' : v.bot(s.t) ? 'কম্পিউটারের' : 'আপনার') + ' আর লাফ দেওয়ার ভেলা নেই।';
                        if (won[side] >= BHELA_PONDS) return v.end(side, why + ' পুকুরের হিসাব ' + d(won[side]) + '–' + d(won[1 - side]) + '।', 1100);
                        // the pond is won, the game goes on: a new pond after a breath, the other side hops first
                        const line = why + ' এই পুকুর ' + (!v.ai ? NAME[side] + ' ঘুঁটির' : v.bot(side) ? 'কম্পিউটারের' : 'আপনার') + '। নতুন পুকুর আসছে…';
                        v.say(line); ctx.announce(line); ctx.sound(v.ai && v.bot(side) ? 'bad' : 'good');
                        return v.later(() => { pond++; s = G.start((opener + pond) % 2, LV.deep); first = s.b.slice(); over = false; sunk = -1; keep(); next(); if (!v.bot(s.t)) v.say((v.ai ? 'আপনি আগে: ' : v.name(s.t) + ' আগে: ') + 'দাগ দেওয়া একটা ভেলায় লাফ দিন'); }, 2200);
                    }
                    keep();
                    next();
                    cells[j].classList.add('dv-pop');
                };
                const next = () => {
                    busy = v.bot(s.t);
                    v.turn(s.t);
                    paint();
                    if (busy) think(LV.near ? G.near : G, s, { ms: 400, ...LV }, v.later, (m) => { busy = false; hop(m); });
                };
                const tap = (i) => {
                    if (over || busy) return;
                    if (G.moves(s).includes(i)) return hop(i);
                    cells[i].classList.remove('dv-shake'); void cells[i].offsetWidth; cells[i].classList.add('dv-shake'); ctx.sound('bad');
                    v.say(i === s.p[s.t] ? 'পাশের একটা ভেলায় লাফ দিন' : i === s.p[1 - s.t] ? 'ওই ভেলায় অন্য ঘুঁটি আছে' : 'শুধু পাশের ভেলায় লাফ দেওয়া যায়: দাগ দেওয়া ভেলা বাছুন');
                };
                next();
                if (kept) { if (!v.bot(s.t)) v.say('চলতি দান ফিরে এল। ' + (v.ai ? 'আপনার চাল' : 'এবার চাল: ' + v.name(s.t)) + ': দাগ দেওয়া একটা ভেলায় লাফ দিন'); }
                else if (!v.bot(s.t)) v.say((v.ai ? 'আপনি আগে: ' : v.name(s.t) + ' আগে: ') + 'দাগ দেওয়া একটা ভেলায় লাফ দিন');
            },
        });
    },
});
