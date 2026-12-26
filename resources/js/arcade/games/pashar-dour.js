/* D494: পাশার দৌড় (Dice Race) for two to four: a short race along thirty-six squares. Three small twists:
   two dice are thrown and the player CHOOSES which one to move by (a pair moves both); some squares carry a
   tail wind (three on) or mud (three back); and landing on another player's square pushes that player five
   back. The first one home wins. The computer players differ by level in how they choose a die: by chance,
   by the farthest square, or by weighing the push and the danger of being pushed. No league, no score. */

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


hpArcade.mount('pashar-dour', {
    init(stage, ctx) {
        return versus(stage, ctx, {
            many: true,
            css: `
.pd-track { display: grid; grid-template-columns: repeat(6, 1fr); gap: 3px; }
.pd-track div { position: relative; display: flex; height: 2.15rem; min-width: 0; flex-wrap: wrap; align-content: center; align-items: center; justify-content: center; gap: 1px; border-radius: .5rem; background: rgba(255,255,255,.12); }
.pd-track small { position: absolute; left: 4px; top: 1px; font-size: .68rem; font-weight: 700; color: rgba(255,255,255,.8); }
.pd-track u { position: absolute; right: 3px; bottom: 0; font-size: .68rem; font-weight: 800; text-decoration: none; }
.pd-track .is-w { background: var(--color-sky-light); } .pd-track .is-w small, .pd-track .is-w u { color: var(--color-navy); }
.pd-track .is-m { background: var(--color-peach-deep); } .pd-track .is-m small, .pd-track .is-m u { color: var(--color-navy); }
.pd-track .is-home { background: var(--color-red); box-shadow: inset 0 0 0 2px #fff; } .pd-track .is-home small { position: static; font-size: .95rem; color: #fff; }
.pd-track .is-aim { box-shadow: inset 0 0 0 3px #fff; }
.pd-t { width: 1.1rem; height: 1.1rem; border-width: 2px; }
.pd-t.is-me { animation: hp-arc-pop .25s ease-out; }
.pd-start { display: flex; min-height: 1.4rem; align-items: center; justify-content: center; gap: .3rem; margin-top: .2rem; font-size: .85rem; color: var(--color-peach-light); }
.pd-dice { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; margin-top: .25rem; }
.pd-die { display: flex; min-height: 62px; align-items: center; justify-content: center; gap: .5rem; border: 2px solid var(--color-navy); border-radius: 1rem; background: var(--color-paper); padding: .25rem .4rem; color: var(--color-navy); box-shadow: 2px 2px 0 rgba(0,0,0,.45); text-align: start; }
.pd-die[disabled] { opacity: .62; box-shadow: none; }
.pd-die:active:not([disabled]) { transform: translateY(1px); }
.pd-die i { display: grid; flex: none; width: 2.6rem; height: 2.6rem; grid-template: repeat(3, 1fr) / repeat(3, 1fr); border: 2px solid var(--color-navy); border-radius: .5rem; background: #fff; padding: 3px; }
.pd-die i b { margin: auto; width: 7px; height: 7px; border-radius: 9px; }
.pd-die i b.on { background: var(--color-red); }
.pd-die span { font-size: .85rem; font-weight: 700; line-height: 1.25; }
.pd-die.is-roll i { animation: hp-arc-shake .2s linear infinite; }
.pd-roll { width: 100%; min-height: 52px; margin-top: .35rem; font-family: var(--font-sans); font-size: 1.15rem; }
/* D507: 320 wide, 640 high: lower squares, dice and button: the whole race is in the first screen */
@media (max-width: 380px) and (max-height: 760px) { .pd-track div { height: 1.8rem; } .pd-start { min-height: 1.2rem; margin-top: 0; font-size: .8rem; } .pd-dice { margin-top: .1rem; } .pd-die { min-height: 48px; } .pd-die i { width: 2.1rem; height: 2.1rem; } .pd-die i b { width: 6px; height: 6px; } .pd-roll { min-height: 44px; margin-top: .25rem; font-size: 1.05rem; } }
`,
            play(v) {
                const { el } = v, d = ctx.digits, rnd = ctx.random();
                const n = v.opt('p', [[2, d(2) + ' জন'], [3, d(3) + ' জন'], [4, d(4) + ' জন']], 2, 'ক\'জন খেলবেন');
                const CLS = ['dv-a', 'dv-b', 'dv-c', 'dv-d'], NAMES = ['লাল', 'সোনালি', 'নীল', 'গোলাপি'];
                v.sides([...Array(n).keys()].map((i) => (v.ai ? (i ? ['কম্পিউটার' + (n > 2 ? '-' + 'কখগ'[i - 1] : ''), CLS[i], 1] : ['আপনি', CLS[0]]) : [NAMES[i], CLS[i]])));
                const HOME = 36, WIND = 3, MUD = 3, PUSH = 5;
                // the wind and mud squares of this game: five of each, never two together, none near the ends
                const fx = {};
                for (const k of rnd.shuffle([...Array(28).keys()].map((i) => i + 5))) {
                    const w = Object.values(fx).filter((x) => x === 'w').length, m = Object.values(fx).filter((x) => x === 'm').length;
                    if (w + m >= 10) break;
                    if (fx[k - 1] || fx[k + 1] || fx[k - 3] || fx[k + 3]) continue;
                    fx[k] = w <= m ? 'w' : 'm';
                }
                const pos = Array(n).fill(0);
                let turn = v.first(n), dice = [0, 0], phase = 'roll', over = false;
                /* where a move of `steps` ends for `side`: the square, what the square did, who is pushed back */
                const land = (side, steps) => {
                    let to = pos[side] + steps, what = '';
                    if (to < HOME && fx[to]) { what = fx[to]; to += what === 'w' ? WIND : -MUD; }
                    to = Math.min(HOME, to);
                    return { to, what, hit: to < HOME ? pos.map((p, i) => (i !== side && p === to ? i : -1)).filter((i) => i >= 0) : [] };
                };
                const cellOf = (k) => { const row = ((k - 1) / 6) | 0, col = row % 2 ? 5 - (k - 1) % 6 : (k - 1) % 6; return (5 - row) * 6 + col; };
                const cells = [];
                for (let k = 1; k <= HOME; k++) cells[cellOf(k)] = el('div', { class: k === HOME ? 'is-home' : fx[k] ? 'is-' + fx[k] : '', 'data-k': k });
                const startRow = el('p', { class: 'pd-start' });
                const dieEls = [0, 1].map((i) => el('button', { type: 'button', class: 'pd-die', disabled: true, onclick: () => pick(i) }, [el('i', { 'aria-hidden': 'true' }, [...Array(9).keys()].map(() => el('b'))), el('span')]));
                const rollBtn = el('button', { type: 'button', class: 'hp-arc-k is-red pd-roll', text: 'পাশা ফেলুন', onclick: () => roll() });
                v.body.append(el('div', { class: 'pd-track', role: 'img', 'aria-label': 'দৌড়ের পথ, ' + d(HOME) + ' ঘর' }, cells), startRow, el('div', { class: 'pd-dice' }, dieEls), rollBtn);
                const PIPS = [[], [4], [0, 8], [0, 4, 8], [0, 2, 6, 8], [0, 2, 4, 6, 8], [0, 2, 3, 5, 6, 8]];
                const face = (i, val) => dieEls[i].querySelectorAll('b').forEach((b, k) => b.classList.toggle('on', PIPS[val].includes(k)));
                const token = (i, me) => el('i', { class: 'dv-pc pd-t ' + CLS[i] + (me ? ' is-me' : '') });
                const paint = (moved = -1) => {
                    for (let k = 1; k <= HOME; k++) {
                        const c = cells[cellOf(k)];
                        c.replaceChildren(el('small', { text: k === HOME ? 'ঘর' : d(k) }), fx[k] ? el('u', { text: fx[k] === 'w' ? '+' + d(WIND) : '−' + d(MUD) }) : '', ...pos.map((p, i) => (p === k ? token(i, i === moved) : '')));
                    }
                    const waiting = pos.map((p, i) => (p === 0 ? token(i, false) : '')).filter(Boolean);
                    startRow.replaceChildren(...(waiting.length ? [el('span', { text: 'শুরুর দাগে:' }), ...waiting] : []));
                    pos.forEach((p, i) => v.count(i, p >= HOME ? 'ঘরে!' : p ? d(p) + ' নম্বরে' : 'শুরুতে'));
                };
                const hint = (side, steps) => { const r = land(side, steps); return (r.to >= HOME ? 'ঘরে পৌঁছবেন!' : d(r.to) + ' নম্বরে') + (r.what === 'w' ? ' · হাওয়া' : r.what === 'm' ? ' · কাদা' : '') + (r.hit.length ? ' · ধাক্কা!' : ''); };
                const labels = (show) => dieEls.forEach((b, i) => {
                    b.querySelector('span').textContent = dice[i] ? d(dice[i]) + ' ঘর' + (show ? ': ' + hint(turn, dice[i]) : '') : '';
                    b.setAttribute('aria-label', dice[i] ? 'পাশা ' + d(dice[i]) + (show ? ', ' + hint(turn, dice[i]) : '') : 'পাশা');
                });
                v.paint = () => { paint(); labels(phase === 'pick' && !v.bot(turn)); };
                const aim = (ks) => cells.forEach((c) => c.classList.toggle('is-aim', ks.includes(+c.dataset.k)));
                const walk = (side, to, then) => {
                    const dir = to > pos[side] ? 1 : -1;
                    const stepOn = () => {
                        if (pos[side] === to) return then();
                        pos[side] += dir; paint(side); ctx.sound('tick');
                        v.later(stepOn, ctx.reduced ? 0 : 110);
                    };
                    stepOn();
                };
                const move = (steps) => {
                    phase = 'move'; aim([]);
                    dieEls.forEach((b) => { b.disabled = true; });
                    const side = turn, r = land(side, steps), first = Math.min(HOME, pos[side] + steps);
                    walk(side, first, () => {
                        const after = () => {
                            if (pos[side] >= HOME) { over = true; rollBtn.disabled = true; return v.end(side, pos.map((p, i) => v.name(i) + ': ' + (p >= HOME ? 'ঘরে' : d(HOME - p) + ' ঘর দূরে')).filter((_, i) => i !== side).join(', ') + '।'); }
                            if (r.hit.length) {
                                ctx.sound('bad'); ctx.haptic(40);
                                ctx.toast(r.hit.map((i) => v.name(i)).join(', ') + ': ধাক্কা! ' + d(PUSH) + ' ঘর পিছনে', 'is-near');
                                r.hit.forEach((i) => { pos[i] = Math.max(0, pos[i] - PUSH); });
                                paint();
                            }
                            turn = (turn + 1) % n;
                            v.later(next, 500);
                        };
                        if (!r.what) return after();
                        ctx.sound(r.what === 'w' ? 'good' : 'bad');
                        v.say(r.what === 'w' ? 'পালে হাওয়া! আরও ' + d(WIND) + ' ঘর' : 'কাদায় পা! ' + d(MUD) + ' ঘর পিছনে');
                        v.later(() => walk(side, r.to, after), 350);
                    });
                };
                const choose = () => {
                    if (ctx.level === 'sohoj' && Math.random() < .65) return Math.floor(Math.random() * 2);
                    const worth = dice.map((k) => {
                        const r = land(turn, k);
                        if (r.to >= HOME) return 1000;
                        if (ctx.level !== 'kothin') return r.to + r.hit.length * 2;
                        const behind = pos.filter((p, i) => i !== turn && !r.hit.includes(i) && p < r.to && r.to - p <= 6).length;
                        return r.to + r.hit.length * 6 - behind * 2;
                    });
                    return worth[1] > worth[0] ? 1 : 0;
                };
                const pick = (i) => { if (phase !== 'pick' || over) return; ctx.sound('tap'); ctx.haptic(10); move(dice[i]); };
                const roll = () => {
                    if (phase !== 'roll' || over) return;
                    phase = 'rolling'; rollBtn.disabled = true;
                    ctx.sound('tap'); ctx.haptic(15);
                    dieEls.forEach((b) => b.classList.add('is-roll'));
                    let spins = ctx.reduced ? 1 : 6;
                    const spin = () => {
                        dice = [1 + rnd.int(6), 1 + rnd.int(6)];
                        face(0, dice[0]); face(1, dice[1]);
                        if (--spins > 0) return v.later(spin, 70);
                        dieEls.forEach((b) => b.classList.remove('is-roll'));
                        const bot = v.bot(turn), pair = dice[0] === dice[1];
                        ctx.announce(v.name(turn) + ': পাশা ' + d(dice[0]) + ' আর ' + d(dice[1]));
                        if (pair) { labels(false); v.say('জোড়া ' + d(dice[0]) + '! দুটোই চলবে: ' + d(dice[0] * 2) + ' ঘর'); return v.later(() => move(dice[0] * 2), 800); }
                        phase = 'pick';
                        labels(!bot);
                        aim(dice.map((k) => land(turn, k).to));
                        if (bot) { v.say(v.name(turn) + ' বাছছে…'); return v.later(() => { const i = choose(); dieEls[i].classList.add('dv-pop'); v.later(() => { dieEls[i].classList.remove('dv-pop'); move(dice[i]); }, 350); }, 700); }
                        dieEls.forEach((b) => { b.disabled = false; });
                        v.say((v.ai ? '' : v.name(turn) + ': ') + 'কোন পাশাটা নেবেন? একটা বেছে নিন');
                        dieEls[0].focus({ preventScroll: true });
                    };
                    spin();
                };
                const next = () => {
                    phase = 'roll';
                    const bot = v.bot(turn);
                    v.turn(turn, bot ? v.name(turn) + ' পাশা ফেলছে…' : (v.ai ? 'আপনার দান: ' : v.name(turn) + ': ') + 'পাশা ফেলুন');
                    rollBtn.disabled = bot;
                    rollBtn.textContent = bot ? 'দান: ' + v.name(turn) : 'পাশা ফেলুন';
                    dice = [0, 0]; labels(false);
                    if (bot) v.later(roll, 600);
                };
                face(0, 5); face(1, 2);
                paint();
                next();
            },
        });
    },
});
