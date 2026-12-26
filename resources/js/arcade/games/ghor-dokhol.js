/* D494: ঘর দখল (dots and boxes). Draw a line between two dots; whoever draws a box's fourth side keeps the box and
   moves again. Two players on one phone, or the computer at three strengths. The computer plays by the game's
   known ideas, not by luck: take what is free, never give a box while a safe line is left, open the shortest
   chain when it must, and at কঠিন leave the last two boxes of a chain to keep the upper hand.
   A tap picks the nearest free line, so the thin lines are easy to hit, but a tap on a line already drawn does
   nothing; the keyboard walks line to line. */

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


hpArcade.mount('ghor-dokhol', {
    init(stage, ctx) {
        return versus(stage, ctx, {
            css: `
.gd { position: relative; margin-inline: auto; width: min(100%, 21rem); aspect-ratio: 1; border-radius: 1rem; background: var(--color-paper); touch-action: manipulation; cursor: pointer; }
.gd i { position: absolute; width: 12px; height: 12px; margin: -6px; border-radius: 99px; background: var(--color-navy); z-index: 2; pointer-events: none; }
.gd button { position: absolute; border-radius: 9px; background: var(--color-rule); pointer-events: none; }
.gd button.h { height: 8px; margin-top: -4px; }
.gd button.v { width: 8px; margin-left: -4px; }
.gd button.is-0 { background: var(--color-red); }
.gd button.is-1 { background: var(--color-sky-deep); }
.gd button.is-new { background: var(--color-navy); }
.gd button:focus-visible { outline: 3px solid var(--color-sky-deep); outline-offset: 3px; z-index: 3; }
.gd b { position: absolute; display: flex; align-items: center; justify-content: center; border-radius: .4rem; font-family: var(--font-display); font-size: 1.3rem; pointer-events: none; }
.gd b.is-0 { background: var(--color-red); color: #fff; }
.gd b.is-1 { background: var(--color-sky-tint); color: var(--color-navy); box-shadow: inset 0 0 0 3px var(--color-sky-deep); }
.dv-pc.gd-0 { background: var(--color-red); color: #fff; font-size: .8rem; }
.dv-pc.gd-1 { background: var(--color-sky-tint); border-color: var(--color-sky-deep); color: var(--color-navy); font-size: .8rem; }
/* D507: 320 wide, 640 high: the paper is as large as the screen's height leaves room for */
@media (max-width: 380px) and (max-height: 680px) { .gd { width: min(100%, calc(100dvh - 390px)); } }
`,
            play(v) {
                const { el } = v;
                const n = v.opt('s', [[3, ctx.digits('3×3')], [4, ctx.digits('4×4')], [5, ctx.digits('5×5')]], 3, 'ক\'টা ঘর');
                const MARK = ['ক', 'খ'];
                v.pair('লাল', 'gd-0', 'নীল', 'gd-1');
                v.body.parentNode.querySelectorAll('.dv-pc').forEach((x, i) => { x.textContent = MARK[i]; });
                // lines: n*(n+1) lying ones first, then the standing ones
                const HN = n * (n + 1), E = 2 * HN;
                const H = (r, c) => r * n + c, V = (r, c) => HN + r * (n + 1) + c;
                const boxLines = [], lineBoxes = Array.from({ length: E }, () => []);
                for (let r = 0; r < n; r++) for (let c = 0; c < n; c++) { const ls = [H(r, c), H(r + 1, c), V(r, c), V(r, c + 1)]; boxLines.push(ls); ls.forEach((l) => lineBoxes[l].push(r * n + c)); }
                const on = new Uint8Array(E), cnt = new Uint8Array(n * n), own = new Int8Array(n * n).fill(-1);
                let turn = v.first(), left = n * n, busy = false, over = false, last = -1;
                const score = [0, 0];

                const pad = 9, step = (100 - 2 * pad) / n, at = (k) => pad + k * step + '%';
                const board = el('div', { class: 'gd', role: 'group', 'aria-label': 'ছক' });
                const lineEls = [], boxEls = [], mid = [];
                for (let r = 0; r <= n; r++) for (let c = 0; c < n; c++) { mid[H(r, c)] = [c + .5, r]; lineEls[H(r, c)] = el('button', { type: 'button', class: 'h', style: `left:${at(c)};top:${at(r)};width:${step}%`, 'aria-label': 'শোয়ানো দাগ, সারি ' + ctx.digits(r + 1) + ', ' + ctx.digits(c + 1) }); }
                for (let r = 0; r < n; r++) for (let c = 0; c <= n; c++) { mid[V(r, c)] = [c, r + .5]; lineEls[V(r, c)] = el('button', { type: 'button', class: 'v', style: `left:${at(c)};top:${at(r)};height:${step}%`, 'aria-label': 'খাড়া দাগ, সারি ' + ctx.digits(r + 1) + ', ' + ctx.digits(c + 1) }); }
                for (let r = 0; r < n; r++) for (let c = 0; c < n; c++) boxEls.push(el('b', { style: `left:calc(${at(c)} + 5px);top:calc(${at(r)} + 5px);width:calc(${step}% - 10px);height:calc(${step}% - 10px)`, hidden: true }));
                board.append(...boxEls, ...lineEls);
                for (let r = 0; r <= n; r++) for (let c = 0; c <= n; c++) board.append(el('i', { style: `left:${at(c)};top:${at(r)}` }));
                v.body.append(board);

                const counts = () => { [0, 1].forEach((i) => v.count(i, ctx.digits(score[i]) + 'টা ঘর')); };
                v.paint = counts;
                // --- the computer's reading of the board (on the live arrays, every change undone) ---
                const free = () => { const out = []; for (let l = 0; l < E; l++) if (!on[l]) out.push(l); return out; };
                const set = (l, x) => { on[l] = x; for (const b of lineBoxes[l]) cnt[b] += x ? 1 : -1; };
                const closes = (l) => lineBoxes[l].some((b) => cnt[b] === 3);
                const safe = (l) => lineBoxes[l].every((b) => cnt[b] < 2);
                /* draw every line that closes a box, again and again: how many boxes that gives; the lines are returned to be undone */
                const eat = () => { const done = []; let k = 0, again = true; while (again) { again = false; for (let l = 0; l < E; l++) if (!on[l] && closes(l)) { k += lineBoxes[l].filter((b) => cnt[b] === 3).length; set(l, 1); done.push(l); again = true; } } return [k, done]; };
                const undo = (ls) => ls.forEach((l) => set(l, 0));
                const gift = (l) => { set(l, 1); const [k, done] = eat(); undo(done); set(l, 0); return k; };
                const any = (list) => list[Math.floor(Math.random() * list.length)];
                const choose = () => {
                    const lv = ctx.level, fr = free(), takes = fr.filter(closes), safes = fr.filter(safe);
                    if (lv === 'sohoj') {
                        if (takes.length && Math.random() < .75) return any(takes);
                        if (safes.length && Math.random() < .8) return any(safes);
                        return any(fr);
                    }
                    if (takes.length) {
                        if (lv === 'kothin') {
                            // two boxes of a chain left, no safe line after them, and the next chain to open is long:
                            // leave the two (one line at the far end) and let the other side open that chain instead
                            const [k, done] = eat();
                            const rest = free(), end = !rest.length, noSafe = !rest.some(safe);
                            const g = end ? 0 : Math.min(...rest.map(gift));
                            undo(done);
                            if (k === 2 && takes.length === 1 && !end && noSafe && g >= 3) {
                                const a = lineBoxes[takes[0]].find((b) => cnt[b] === 3), b2 = lineBoxes[takes[0]].find((b) => b !== a);
                                if (b2 !== undefined && cnt[b2] === 2) { const far = boxLines[b2].find((l) => !on[l] && l !== takes[0]); if (far !== undefined) return far; }
                            }
                        }
                        return takes[0];
                    }
                    if (safes.length) return any(safes);
                    const gifts = fr.map((l) => [gift(l), l]), least = Math.min(...gifts.map((x) => x[0]));
                    if (lv === 'majhari' && Math.random() < .3) return any(fr);
                    return any(gifts.filter((x) => x[0] === least))[1];
                };

                const draw = (l) => {
                    const side = turn;
                    if (last >= 0) lineEls[last].classList.remove('is-new');
                    set(l, 1); last = l;
                    lineEls[l].classList.add('is-' + side, 'is-new');
                    lineEls[l].disabled = true;
                    lineEls[l].setAttribute('aria-label', lineEls[l].getAttribute('aria-label') + ': টানা');
                    let got = 0;
                    for (const b of lineBoxes[l]) if (cnt[b] === 4 && own[b] < 0) {
                        own[b] = side; got++; left--; score[side]++;
                        boxEls[b].hidden = false; boxEls[b].textContent = MARK[side]; boxEls[b].className = 'is-' + side + ' dv-pop';
                    }
                    counts();
                    if (got) { ctx.sound('good'); ctx.haptic(25); } else { ctx.sound('tap'); ctx.haptic(8); turn = 1 - turn; }
                    if (!left) {
                        over = true;
                        const w = score[0] === score[1] ? -1 : score[0] > score[1] ? 0 : 1;
                        return v.end(w, ctx.digits(Math.max(...score)) + '–' + ctx.digits(Math.min(...score)) + ' ঘরে।');
                    }
                    next(got);
                };
                const next = (got) => {
                    v.turn(turn, got ? (v.bot(turn) ? v.name(turn) + ' ঘর পেল, আবার চালছে…' : 'ঘর পেলেন! আরেকটা দাগ টানুন') : '');
                    busy = v.bot(turn);
                    if (busy) v.later(() => { busy = false; draw(choose()); }, got ? 450 : 650);
                };
                /* a tap draws the free line it is nearest to (the whole line, not only its middle). A tap ON a line that
                   is already drawn does nothing: it must never draw the neighbour instead. */
                const dist = (l, x, y) => { const [mx, my] = mid[l], flat = l < HN; const along = Math.max(0, Math.abs((flat ? x : y) - (flat ? mx : my)) - .5), off = Math.abs((flat ? y : x) - (flat ? my : mx)); return Math.hypot(along, off); };
                const lineAt = (x, y, u) => {
                    let best = -1, bd = 9, taken = 9;
                    for (let l = 0; l < E; l++) {
                        const q = dist(l, x, y);
                        if (on[l]) { if (q < taken) taken = q; continue; }
                        const q2 = q + Math.hypot(mid[l][0] - x, mid[l][1] - y) / 1000;      // equal distance at a dot: the nearer middle
                        if (q2 < bd) { bd = q2; best = l; }
                    }
                    if (taken * u <= 14 && taken <= bd) return -2;                             // the finger is on a drawn line
                    return bd <= .5 ? best : -1;
                };
                if (ctx.test) board.hp = { lineAt, on, mid };
                ctx.on(board, 'click', (e) => {
                    if (over || busy) return;
                    const btn = e.target.closest('button');
                    if (btn) { const l = lineEls.indexOf(btn); if (l >= 0 && !on[l]) draw(l); return; }       // the keyboard
                    const r = board.getBoundingClientRect(), u = r.width * step / 100;
                    const x = (e.clientX - r.left - r.width * pad / 100) / u, y = (e.clientY - r.top - r.height * pad / 100) / u;
                    const l = lineAt(x, y, u);
                    if (l === -2) { ctx.sound('bad'); return v.say('এই দাগটা টানা হয়ে গেছে: ফাঁকা দাগ ছুঁন'); }
                    if (l >= 0) draw(l);
                });
                counts();
                next(0);
                if (!v.bot(turn)) v.say((v.ai ? 'আপনি আগে: ' : v.name(turn) + ' আগে: ') + 'দুটো বিন্দুর মাঝে ছুঁয়ে দাগ টানুন');
            },
        });
    },
});
