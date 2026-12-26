/* D494: কে আগে? (Who's First): a counting duel whose rule changes from game to game, so the winning trick has to be
   found afresh each time. The count starts at nought; in turn each player adds one of the numbers on the keys.
   A game draws one rule card: which numbers may be added (1-2-3, 1-2, 1-3-4, 2-3 …), whether the one who reaches
   the target wins or LOSES, whether the other side's number is barred for the next move, or two rows at once
   (add to one row a turn; whoever fills the last place wins). Against the computer the target is always chosen so
   that the player CAN win with the right moves. The computer knows every position exactly (a small table worked
   out backwards from the target); at the lower levels it uses that knowledge only near the end, or part of the time. */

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


/* the rules of one card, apart from the page (a test plays them). S: the numbers that may be added; misere: reaching
   the target loses; ban: the number the other side just added may not be added. rem: what is left in each row. */
const keAgeRules = (S, misere, ban) => {
    const memo = new Map();
    const legal = (rem, last) => { const out = []; rem.forEach((r, i) => { for (const k of S) if (k <= r && !(ban && k === last)) out.push([i, k]); }); return out; };
    const after = (rem, [i, k]) => { const r = rem.slice(); r[i] -= k; return r; };
    const full = (rem) => rem.every((x) => x === 0);
    /* can the side to move win? A side with no number to add has lost. */
    const wins = (rem, last) => {
        const key = rem.join(',') + '|' + (ban ? last : 0);
        if (memo.has(key)) return memo.get(key);
        let w = false;
        for (const m of legal(rem, last)) { const r = after(rem, m); if (full(r) ? !misere : !wins(r, m[1])) { w = true; break; } }
        memo.set(key, w);
        return w;
    };
    const good = (rem, last) => legal(rem, last).filter((m) => { const r = after(rem, m); return full(r) ? !misere : !wins(r, m[1]); });
    return { S, misere, ban, legal, after, full, wins, good };
};
/* the rule cards of each level, and the range of the target (two rows: of each row) */
const KE_AGE_CARDS = {
    sohoj: { T: [10, 16], two: [5, 7], cards: [{ S: [1, 2, 3] }, { S: [1, 2] }, { S: [1, 2, 3], misere: 1 }, { S: [1, 2, 4] }] },
    majhari: { T: [16, 24], two: [6, 10], cards: [{ S: [1, 2, 3] }, { S: [1, 3, 4] }, { S: [1, 2], misere: 1 }, { S: [2, 3] }, { S: [1, 2, 3], misere: 1 }, { S: [1, 2, 3], two: 1 }] },
    kothin: { T: [22, 34], two: [9, 14], cards: [{ S: [1, 2, 3], ban: 1 }, { S: [1, 3, 4] }, { S: [1, 2, 3], two: 1 }, { S: [2, 3] }, { S: [1, 3, 4], misere: 1 }, { S: [1, 2, 3, 4], ban: 1 }, { S: [1, 2, 5] }] },
};

hpArcade.mount('ke-age', {
    lab: { rules: keAgeRules, cards: KE_AGE_CARDS },
    init(stage, ctx) {
        return versus(stage, ctx, {
            css: `
.ka-rule { border: 2px solid var(--color-peach); border-radius: .9rem; background: rgba(255,255,255,.08); padding: .35rem .6rem; text-align: center; line-height: 1.35; }
.ka-rule b { display: block; font-family: var(--font-display); font-size: 1.2rem; color: var(--color-peach); }
.ka-rule span { display: block; font-size: .95rem; font-weight: 700; color: #fff; }
.ka-rule.is-flip { border-color: #fff; background: var(--color-red); }
.ka-rule.is-flip b { color: #fff; }
.ka-row { display: grid; gap: .3rem; margin-top: .45rem; }
.ka-top { display: flex; align-items: baseline; justify-content: center; gap: .4rem; font-family: var(--font-display); font-weight: 800; }
.ka-top b { font-size: 2.2rem; line-height: 1; color: #fff; }
.ka-top span { font-size: 1.1rem; color: var(--color-peach); }
.ka-track { display: grid; grid-template-columns: repeat(8, 1fr); gap: 4px; }
.ka-track i { display: flex; aspect-ratio: 1; align-items: center; justify-content: center; border: 2px dashed rgba(255,255,255,.35); border-radius: 99px; font-family: var(--font-display); font-size: .92rem; font-style: normal; font-weight: 800; color: rgba(255,255,255,.75); }
.ka-track i.is-0 { border: 2px solid #fff; background: var(--color-red); color: #fff; }
.ka-track i.is-1 { border: 2px solid var(--color-navy); background: var(--color-peach); color: var(--color-navy); box-shadow: inset 0 0 0 3px var(--color-paper); }
.ka-track i.is-goal { border: 3px solid var(--color-peach); border-radius: .6rem; color: var(--color-peach); }
.ka-track i.is-goal.is-0 { border-radius: .6rem; color: #fff; }
.ka-track i.is-goal.is-1 { border-radius: .6rem; color: var(--color-navy); }
.ka-track i.is-at { transform: scale(1.12); }
.ka-keys { display: grid; grid-auto-flow: column; grid-auto-columns: 1fr; gap: .45rem; }
.ka-keys .hp-arc-k { min-height: 56px; font-family: var(--font-display); font-size: 1.7rem; }
.ka-two .ka-keys .hp-arc-k { min-height: 48px; font-size: 1.4rem; }
.ka-two .ka-top b { font-size: 1.6rem; }
/* D509: a small phone: every card of rules (two rows of keys, a long track) ends above the fold */
@media (max-width: 380px) and (max-height: 680px) { .ka-rule { padding: .2rem .5rem; line-height: 1.25; } .ka-rule b { font-size: 1.05rem; } .ka-rule span { font-size: .85rem; } .ka-row { gap: .2rem; margin-top: .3rem; } .ka-top b { font-size: 1.6rem; } .ka-two .ka-top b { font-size: 1.3rem; } .ka-track { grid-template-columns: repeat(10, 1fr); gap: 3px; } .ka-track i { border-width: 1.5px; font-size: .72rem; } .ka-keys .hp-arc-k { min-height: 46px; font-size: 1.45rem; } .ka-two .ka-keys .hp-arc-k { min-height: 42px; font-size: 1.3rem; } .ka-ban { margin-top: .15rem; font-size: .82rem; } }
.ka-ban { min-height: 1.3rem; margin-top: .3rem; text-align: center; font-size: .9rem; color: var(--color-peach); }
`,
            play(v) {
                const { el } = v, d = ctx.digits, rnd = ctx.random();
                const L = KE_AGE_CARDS[ctx.level], deal = ctx.bag('c' + ctx.level, L.cards.length);
                const card = L.cards[deal()], R = keAgeRules(card.S, card.misere, card.ban), rows = card.two ? 2 : 1;
                v.pair('লাল', 'dv-a', 'সোনালি', 'dv-b');
                let turn = v.first();
                /* the target(s): against the computer, one from which the player can win (moving first: a winning
                   start; moving second: a start the computer cannot win from) */
                const range = card.two ? L.two : L.T, draw = () => range[0] + rnd.int(range[1] - range[0] + 1);
                let T = [];
                for (let tries = 0; tries < 60; tries++) {
                    T = [...Array(rows)].map(draw);
                    if (!v.ai || R.wins(T, 0) === !v.bot(turn)) break;
                }
                const rem = T.slice(), by = T.map(() => []);
                let last = 0, busy = false, over = false;
                const list = (a) => a.map((k) => '+' + d(k)).join(', ').replace(/, ([^,]*)$/, ' বা $1');
                const goal = card.two ? 'দুটো সারি: এক চালে একটাতেই যোগ। শেষ ঘরটা যে ভরবে, সে জিতবে' : card.misere ? 'উল্টো নিয়ম: যে ' + d(T[0]) + ' ছোঁবে, সে হারবে!' : 'যে ' + d(T[0]) + ' ছোঁবে, সে জিতবে';
                const extra = (card.ban ? 'অন্য জন যে সংখ্যা দিল, পরের চালে সেটা চলবে না। ' : '') + (card.ban || card.S[0] > 1 ? 'চাল না থাকলে হার।' : '');
                const rule = el('div', { class: 'ka-rule' + (card.misere ? ' is-flip' : '') }, [el('b', { text: 'এ দানে: ' + list(card.S) }), el('span', { text: goal }), extra ? el('span', { text: extra }) : null]);
                const note = el('p', { class: 'ka-ban' });
                const ui = T.map((t, r) => {
                    const big = el('b'), of = el('span'), top = el('div', { class: 'ka-top', role: 'status' }, [big, of]);
                    const cells = [...Array(t).keys()].map((i) => el('i', { class: i === t - 1 ? 'is-goal' : '' }));
                    const keys = card.S.map((k) => el('button', { type: 'button', class: 'hp-arc-k', onclick: () => tap(r, k) }));
                    return { big, of, top, cells, keys, node: el('div', { class: 'ka-row' }, [top, el('div', { class: 'ka-track', 'aria-hidden': 'true' }, cells), el('div', { class: 'ka-keys', role: 'group', 'aria-label': rows > 1 ? 'সারি ' + d(r + 1) : 'যোগ' }, keys)]) };
                });
                const wrap = el('div', { class: rows > 1 ? 'ka-two' : '' }, [rule, ...ui.map((u) => u.node), note]);
                v.body.append(wrap);
                if (ctx.test) wrap.hp = { card, R, T, get rem() { return rem.slice(); }, get last() { return last; } };
                const paint = () => {
                    const ok = R.legal(rem, last);
                    ui.forEach((u, r) => {
                        const t = T[r], at = t - rem[r];
                        u.big.textContent = d(at); u.of.textContent = '/ ' + d(t);
                        u.top.setAttribute('aria-label', (rows > 1 ? 'সারি ' + d(r + 1) + ': ' : '') + 'গোনা ' + d(at) + ', লক্ষ্য ' + d(t));
                        u.cells.forEach((c, i) => { c.textContent = d(i + 1); c.classList.toggle('is-0', by[r][i] === 0); c.classList.toggle('is-1', by[r][i] === 1); c.classList.toggle('is-at', i === at - 1); });
                        u.keys.forEach((b, i) => { const k = card.S[i]; b.textContent = '+' + d(k); b.setAttribute('aria-label', (rows > 1 ? 'সারি ' + d(r + 1) + ': ' : '') + d(k) + ' যোগ'); b.disabled = over || busy || !ok.some((m) => m[0] === r && m[1] === k); });
                    });
                    note.textContent = card.ban && last && !over ? 'আগের চাল +' + d(last) + ': এবার +' + d(last) + ' চলবে না' : '';
                    [0, 1].forEach((i) => v.count(i, 'লক্ষ্য ' + T.map((t) => d(t)).join(' ও ')));
                };
                v.paint = paint;
                /* সহজ: after the game the sheet names the numbers to stop on under this card (one row, nothing barred) */
                const secret = () => {
                    if (ctx.level !== 'sohoj' || rows > 1 || card.ban) return '';
                    const safe = [];
                    for (let t = 1; t < T[0]; t++) if (!R.wins([T[0] - t], 0)) safe.push(d(t));
                    return safe.length ? ' এই নিয়মে জেতার ঘর: ' + safe.join(', ') + '। যে এই ঘরগুলোয় থামে, শেষে সে-ই জেতে।' : '';
                };
                const add = (r, k) => {
                    const side = turn, from = T[r] - rem[r];
                    for (let i = 0; i < k; i++) { by[r][from + i] = side; const c = ui[r].cells[from + i]; v.later(() => { c.classList.remove('dv-pop'); void c.offsetWidth; c.classList.add('dv-pop'); }, i * 90); }
                    rem[r] -= k; last = k; turn = 1 - turn;
                    ctx.sound('tap'); ctx.haptic(10);
                    ctx.announce(v.name(side) + ' +' + d(k) + ', গোনা ' + d(T[r] - rem[r]));
                    const me = v.ai && !v.bot(side), goalN = d(T[r]);
                    if (R.full(rem)) {
                        over = true; paint();
                        if (card.misere) return v.end(1 - side, (me ? 'আপনাকেই ' + goalN + ' ছুঁতে হল।' : v.name(side) + ' ' + goalN + ' ছুঁতে বাধ্য হল।') + secret());
                        return v.end(side, (rows > 1 ? (me ? 'শেষ ঘরটা আপনিই ভরলেন।' : v.name(side) + ' শেষ ঘরটা ভরে ফেলল।') : me ? 'আপনিই আগে ' + goalN + ' ছুঁলেন।' : v.name(side) + ' আগে ' + goalN + ' ছুঁয়ে ফেলল।') + secret());
                    }
                    if (!R.legal(rem, last).length) { over = true; paint(); return v.end(side, 'আর ' + rem.filter(Boolean).map((x) => d(x)).join(' ও ') + ' বাকি, কিন্তু দেওয়ার মতো সংখ্যা নেই: চাল নেই।' + secret()); }
                    next();
                };
                const choose = () => {
                    const ok = R.legal(rem, last), good = R.good(rem, last), left = rem.reduce((a, b) => a + b, 0), reach = card.S[card.S.length - 1];
                    // how far the computer sees: সহজ only the last step (and one move in six before that), মাঝারি the last eight and half the time before, কঠিন all of it
                    const sees = ctx.level === 'kothin' || (ctx.level === 'majhari' ? left <= 8 || Math.random() < .5 : left <= reach || Math.random() < .16);
                    const from = sees && good.length ? good : ok;
                    return from[Math.floor(Math.random() * from.length)];
                };
                const next = () => {
                    busy = v.bot(turn);
                    v.turn(turn);
                    paint();
                    if (busy) v.later(() => { busy = false; const m = choose(); add(m[0], m[1]); }, 750);
                };
                const tap = (r, k) => { if (!over && !busy && R.legal(rem, last).some((m) => m[0] === r && m[1] === k)) add(r, k); };
                const keymap = {};
                card.S.forEach((k) => { keymap[String(k)] = () => tap(rem[0] >= k || rows === 1 ? 0 : 1, k); keymap['০১২৩৪৫৬৭৮৯'[k]] = keymap[String(k)]; });
                ctx.keys(keymap);
                next();
                if (!v.bot(turn)) v.say((v.ai ? 'আপনি আগে: ' : v.name(turn) + ' আগে: ') + list(card.S) + ' যোগ করুন');
            },
        });
    },
});
