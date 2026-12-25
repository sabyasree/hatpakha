/* D494: কে আগে (Who's First): a counting race. The count starts at nought; in turn each player adds 1, 2 or 3.
   Whoever brings the count exactly to the target wins. The target changes from game to game, and at কঠিন a
   player may not add the number the other side has just added, which upsets the well-known "leave a multiple of
   four" trick. The computer knows every position exactly (a small table worked out backwards from the target);
   at the lower levels it only uses that knowledge near the end, or part of the time. */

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


hpArcade.mount('ke-age', {
    init(stage, ctx) {
        return versus(stage, ctx, {
            css: `
.ka-top { display: flex; align-items: baseline; justify-content: center; gap: .5rem; font-family: var(--font-display); font-weight: 800; }
.ka-top b { font-size: 3rem; line-height: 1; color: #fff; }
.ka-top span { font-size: 1.2rem; color: var(--color-peach); }
.ka-track { display: grid; grid-template-columns: repeat(6, 1fr); gap: 5px; margin: .5rem 0; }
.ka-track i { display: flex; aspect-ratio: 1; align-items: center; justify-content: center; border: 2px dashed rgba(255,255,255,.35); border-radius: 99px; font-family: var(--font-display); font-size: 1rem; font-style: normal; font-weight: 800; color: rgba(255,255,255,.75); }
.ka-track i.is-0 { border: 2px solid #fff; background: var(--color-red); color: #fff; }
.ka-track i.is-1 { border: 2px solid var(--color-navy); background: var(--color-peach); color: var(--color-navy); box-shadow: inset 0 0 0 3px var(--color-paper); }
.ka-track i.is-goal { border: 3px solid var(--color-peach); border-radius: .7rem; color: var(--color-peach); }
.ka-track i.is-goal.is-0 { border-radius: .7rem; color: #fff; }
.ka-track i.is-goal.is-1 { border-radius: .7rem; color: var(--color-navy); }
.ka-track i.is-at { transform: scale(1.12); }
.ka-keys { display: grid; grid-template-columns: repeat(3, 1fr); gap: .5rem; }
.ka-keys .hp-arc-k { min-height: 64px; font-family: var(--font-display); font-size: 1.9rem; }
.ka-ban { min-height: 1.3rem; text-align: center; font-size: .9rem; color: var(--color-peach); }
`,
            play(v) {
                const { el } = v, d = ctx.digits, rnd = ctx.random();
                const RANGE = { sohoj: [12, 18], majhari: [19, 27], kothin: [24, 36] }[ctx.level], ban = ctx.level === 'kothin';
                const T = RANGE[0] + rnd.int(RANGE[1] - RANGE[0] + 1);
                v.pair('লাল', 'dv-a', 'সোনালি', 'dv-b');
                /* can the side to move win, with `rem` left to the target and `last` just added by the other side?
                   Worked out exactly. A side with no number to add (the only one that fits is barred) has lost. */
                const memo = new Map();
                const wins = (rem, last) => {
                    const key = rem * 4 + last;
                    if (memo.has(key)) return memo.get(key);
                    let w = false;
                    for (let k = 1; k <= 3 && !w; k++) if (k <= rem && !(ban && k === last)) w = rem === k || !wins(rem - k, k);
                    memo.set(key, w);
                    return w;
                };
                const legal = (rem, last) => [1, 2, 3].filter((k) => k <= rem && !(ban && k === last));
                let total = 0, last = 0, turn = v.first(), busy = false, over = false;
                const by = [];                                    // who stepped on each number
                const big = el('b'), goal = el('span');
                const cells = [...Array(T).keys()].map((i) => el('i', { class: i === T - 1 ? 'is-goal' : '' }));
                const keys = [1, 2, 3].map((k) => el('button', { type: 'button', class: 'hp-arc-k', onclick: () => tap(k) }));
                const note = el('p', { class: 'ka-ban' });
                v.body.append(el('div', { class: 'ka-top', role: 'status' }, [big, goal]), el('div', { class: 'ka-track', 'aria-hidden': 'true' }, cells), note, el('div', { class: 'ka-keys' }, keys));
                const paint = () => {
                    big.textContent = d(total); goal.textContent = '/ ' + d(T);
                    big.parentNode.setAttribute('aria-label', 'গোনা ' + d(total) + ', লক্ষ্য ' + d(T));
                    cells.forEach((c, i) => { c.textContent = i === T - 1 && by[i] === undefined ? '★ ' + d(T) : d(i + 1); c.classList.toggle('is-0', by[i] === 0); c.classList.toggle('is-1', by[i] === 1); c.classList.toggle('is-at', i === total - 1); });
                    const ok = legal(T - total, last);
                    keys.forEach((b, i) => { b.textContent = '+' + d(i + 1); b.setAttribute('aria-label', d(i + 1) + ' যোগ'); b.disabled = over || busy || !ok.includes(i + 1); });
                    note.textContent = ban && last && !over ? 'আগের চাল +' + d(last) + ': এবার +' + d(last) + ' চলবে না' : '';
                    [0, 1].forEach((i) => v.count(i, 'লক্ষ্য ' + d(T)));
                };
                v.paint = paint;
                const add = (k) => {
                    const side = turn;
                    for (let i = 0; i < k; i++) { by[total + i] = side; const c = cells[total + i]; v.later(() => { c.classList.remove('dv-pop'); void c.offsetWidth; c.classList.add('dv-pop'); }, i * 90); }
                    total += k; last = k; turn = 1 - turn;
                    ctx.sound('tap'); ctx.haptic(10);
                    ctx.announce(v.name(side) + ' +' + d(k) + ', গোনা ' + d(total));
                    if (total === T) { over = true; paint(); return v.end(side, v.ai && !v.bot(side) ? 'আপনিই আগে ' + d(T) + ' ছুঁলেন।' : v.name(side) + ' আগে ' + d(T) + ' ছুঁয়ে ফেলল।'); }
                    if (!legal(T - total, last).length) { over = true; paint(); return v.end(side, 'আর ' + d(T - total) + ' বাকি, কিন্তু +' + d(last) + ' চলবে না: চাল নেই।'); }
                    next();
                };
                const choose = () => {
                    const rem = T - total, ok = legal(rem, last);
                    const good = ok.filter((k) => rem === k || !wins(rem - k, k));
                    // how far the computer sees: সহজ only the last step, মাঝারি the last ten or so and half the time before that, কঠিন all of it
                    const sees = ctx.level === 'kothin' || (ctx.level === 'majhari' ? rem <= 10 || Math.random() < .5 : rem <= 3 || Math.random() < .2);
                    const from = sees && good.length ? good : ok;
                    return from[Math.floor(Math.random() * from.length)];
                };
                const next = () => {
                    busy = v.bot(turn);
                    v.turn(turn);
                    paint();
                    if (busy) v.later(() => { busy = false; add(choose()); }, 750);
                };
                const tap = (k) => { if (!over && !busy && legal(T - total, last).includes(k)) add(k); };
                ctx.keys({ 1: () => tap(1), 2: () => tap(2), 3: () => tap(3), '১': () => tap(1), '২': () => tap(2), '৩': () => tap(3) });
                next();
                if (!v.bot(turn)) v.say((v.ai ? 'আপনি আগে: ' : v.name(turn) + ' আগে: ') + '১, ২ বা ৩ যোগ করুন। যে ' + d(T) + ' ছোঁবে, সে জিতবে');
            },
        });
    },
});
