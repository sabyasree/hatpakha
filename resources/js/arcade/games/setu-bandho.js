/* D494: সেতু বাঁধো (Build Bridges): islands with numbers; join them with straight bridges (one or two between a
   pair, never crossing) so that each island has its number of bridges and all islands hang together.
   The boards come from the server, where each was proved to have exactly one answer (database/arcade/setu-bandho.php).
   Here: only the play. Tap the dotted line between two islands: one bridge, two, none. Or tap an island, then its
   neighbour. Every line and island is a button, so Tab and Enter work too. */

/* the pairs of islands that see each other with no island between, and which pairs cross */
const sight = (isles) => {
    const at = new Map(isles.map(([x, y], i) => [x + ',' + y, i]));
    const edges = [];
    isles.forEach(([x, y], i) => [[1, 0], [0, 1]].forEach(([dx, dy]) => {
        for (let k = 1; k < 12; k++) { const j = at.get((x + dx * k) + ',' + (y + dy * k)); if (j !== undefined) { edges.push({ a: i, b: j, x, y, dx, len: k, cross: [] }); break; } }
    }));
    edges.forEach((p, i) => edges.forEach((q, j) => { if (p.dx && !q.dx && q.x > p.x && q.x < p.x + p.len && p.y > q.y && p.y < q.y + q.len) { p.cross.push(j); q.cross.push(i); } }));
    return edges;
};
const LIMIT = { 5: 90, 7: 180, 9: 300 };      // the three-star time, by the board's height: long enough for a first-timer who reads the rules
/* The one answer, found here for "একটা সেতু দেখাও": bridges 0-2 on every line so that each island has its number, none
   cross and all hang together. A plain search line by line; the boards are small. Null when there is none. */
const answer = (isles, edges) => {
    const val = edges.map(() => 0), need = isles.map((p) => p[2]);
    const lastOf = isles.map((_, i) => edges.reduce((at, e, k) => (e.a === i || e.b === i ? k : at), -1));
    const whole = () => { const seen = new Set([0]), stack = [0]; while (stack.length) { const i = stack.pop(); edges.forEach((e, k) => { if (!val[k] || (e.a !== i && e.b !== i)) return; const j = e.a === i ? e.b : e.a; if (!seen.has(j)) { seen.add(j); stack.push(j); } }); } return seen.size === isles.length; };
    const go = (k) => {
        if (k === edges.length) return need.every((n) => !n) && whole();
        const e = edges[k];
        for (let v = Math.min(2, need[e.a], need[e.b]); v >= 0; v--) {
            if (v && e.cross.some((c) => c < k && val[c])) continue;
            // an island whose last line this is must be full now
            if ((lastOf[e.a] === k && need[e.a] !== v) || (lastOf[e.b] === k && need[e.b] !== v)) continue;
            val[k] = v; need[e.a] -= v; need[e.b] -= v;
            if (go(k + 1)) return true;
            need[e.a] += v; need[e.b] += v; val[k] = 0;
        }
        return false;
    };
    return go(0) ? val : null;
};
/* a short round with nothing from the server: a small board with one answer */
const SMALL = { w: 5, h: 5, isles: [[1, 0, 1], [4, 0, 3], [0, 2, 2], [2, 2, 6], [4, 2, 4], [2, 4, 2]] };

const play = (stage, ctx, puzzle) => {
    const { t, el, digits } = ctx;
    const { w, h, isles } = puzzle;
    const edges = sight(isles), limit = LIMIT[h] || 120;
    ctx.css(`
        .sb { display: grid; grid-template-columns: minmax(0, 1fr); gap: .6rem; justify-items: center; }
        .sb-top { display: flex; width: 100%; align-items: center; justify-content: space-between; gap: .5rem; font-weight: 700; color: var(--color-peach-light); }
        .sb-top b { font-family: var(--font-display); font-size: 1.3rem; font-variant-numeric: tabular-nums; color: var(--color-peach); }
        .sb-goal { border-radius: 999px; background: var(--color-red); padding: .15rem .8rem; color: #fff; }
        .sb-b { position: relative; width: min(100%, 23rem, calc(60vh * var(--sb-w) / var(--sb-h))); border-radius: 1rem; background: var(--color-sky-night); }
        .sb-e { position: absolute; background: none; padding: 0; }
        .sb-e::before { content: ''; position: absolute; inset: 0; margin: auto; border: 0 dotted rgba(124,203,238,.45); }
        .sb-e.is-h::before { height: 0; border-top-width: 3px; }
        .sb-e.is-v::before { width: 0; border-left-width: 3px; }
        .sb-e[data-v="1"]::before, .sb-e[data-v="2"]::before { border-style: solid; border-color: var(--color-peach); }
        .sb-e.is-h[data-v="1"]::before { border-top-width: 5px; }
        .sb-e.is-v[data-v="1"]::before { border-left-width: 5px; }
        .sb-e.is-h[data-v="2"]::before { height: 14px; border-top-width: 5px; border-bottom: 5px solid var(--color-peach); }
        .sb-e.is-v[data-v="2"]::before { width: 14px; border-left-width: 5px; border-right: 5px solid var(--color-peach); }
        .sb-e.is-off::before { border-color: transparent; }
        .sb-e:focus-visible { outline: 3px solid var(--color-pink); outline-offset: -4px; border-radius: .6rem; }
        .sb-i { position: absolute; z-index: 2; display: flex; align-items: center; justify-content: center; border: 3px solid var(--color-sky-light); border-radius: 999px; background: var(--color-paper); padding: 0; font-family: var(--font-display); font-size: 1.35rem; font-weight: 800; line-height: 1; color: var(--color-navy); width: var(--sb-s); aspect-ratio: 1; margin: calc(var(--sb-s) / -2) 0 0 calc(var(--sb-s) / -2); }
        .sb-i.is-ok { border-color: #fff; background: var(--color-peach); box-shadow: 0 0 0 3px var(--color-peach-deep); }
        .sb-i.is-over { border-color: #fff; background: var(--color-red); color: #fff; }
        .sb-i.is-sel { box-shadow: 0 0 0 4px var(--color-pink); }
        .sb-i:focus-visible { outline: 3px solid var(--color-pink); outline-offset: 2px; }
        .sb-say { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach-light); }
        .sb-acts { display: grid; width: 100%; grid-template-columns: 1fr 1fr; gap: .5rem; }
        .sb-acts .hp-arc-k { font-size: .95rem; }
        .sb-e.is-hint { border-radius: .6rem; background: rgba(239,192,141,.3); animation: hp-arc-pop .5s ease-out 2; }
        @media (prefers-reduced-motion: reduce) { .sb-e.is-hint { animation: none; } }
    `);
    const val = edges.map(() => 0);
    let sel = -1, over = false, hints = 0, right = null;

    const cw = 100 / w, ch = 100 / h;
    const isleSize = 'min(46px, ' + (cw * .96) + '%)';
    const strips = edges.map((e, k) => el('button', {
        type: 'button', class: 'sb-e ' + (e.dx ? 'is-h' : 'is-v'), onclick: (ev) => tapLine(k, ev),
        // from the middle of one island to the middle of the other, one cell thick
        style: e.dx ? 'left:' + (e.x + .5) * cw + '%;top:' + e.y * ch + '%;width:' + e.len * cw + '%;height:' + ch + '%' : 'left:' + e.x * cw + '%;top:' + (e.y + .5) * ch + '%;width:' + cw + '%;height:' + e.len * ch + '%',
    }));
    const knobs = isles.map(([x, y], i) => el('button', { type: 'button', class: 'sb-i', style: 'left:' + (x + .5) * cw + '%;top:' + (y + .5) * ch + '%', onclick: () => pick(i) }));
    const board = el('div', { class: 'sb-b', style: '--sb-s:' + isleSize + ';--sb-w:' + w + ';--sb-h:' + h + ';aspect-ratio:' + w + '/' + h, role: 'group', 'aria-label': t('দ্বীপের ছক', 'The islands') }, [...strips, ...knobs]);
    const clock = el('b', { text: '0:00' });
    const say = el('p', { class: 'sb-say', 'aria-live': 'polite' });
    const goal = el('span', { class: 'sb-goal' });
    const mmss = (s) => digits(Math.floor(s / 60)) + ':' + digits(String(s % 60).padStart(2, '0'));
    stage.append(el('div', { class: 'sb' }, [
        el('div', { class: 'sb-top' }, [el('span', {}, [t('সময় ', 'Time '), clock]), goal]),
        board, say,
        el('div', { class: 'sb-acts' }, [el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('একটা সেতু দেখাও', 'Show a bridge'), onclick: () => help() }), el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('সব সেতু তুলে ফেলুন', 'Remove every bridge'), onclick: () => { if (over || !val.some(Boolean)) return; val.fill(0); sel = -1; ctx.sound('tap'); draw(); } })]),
    ]));

    const have = (i) => edges.reduce((sum, e, k) => (e.a === i || e.b === i ? sum + val[k] : sum), 0);
    const blocked = (k) => edges[k].cross.some((c) => val[c]);
    const joined = () => {
        const seen = new Set([0]), stack = [0];
        while (stack.length) { const i = stack.pop(); edges.forEach((e, k) => { if (!val[k] || (e.a !== i && e.b !== i)) return; const j = e.a === i ? e.b : e.a; if (!seen.has(j)) { seen.add(j); stack.push(j); } }); }
        return seen.size === isles.length;
    };
    function draw() {
        goal.textContent = '★★★ ' + t(mmss(limit) + '-এর মধ্যে', 'within ' + mmss(limit));
        strips.forEach((b, k) => {
            const e = edges[k];
            b.dataset.v = val[k];
            b.classList.toggle('is-off', !val[k] && blocked(k));
            b.setAttribute('aria-label', t(digits(isles[e.a][2]) + ' আর ' + digits(isles[e.b][2]) + ' লেখা দ্বীপের মাঝে ' + (val[k] ? digits(val[k]) + 'টা সেতু' : 'সেতু নেই'), 'Between the islands marked ' + isles[e.a][2] + ' and ' + isles[e.b][2] + ': ' + (val[k] || 'no') + ' bridge' + (val[k] === 1 ? '' : 's')));
        });
        knobs.forEach((b, i) => {
            const n = isles[i][2], got = have(i);
            b.textContent = digits(n);
            b.classList.toggle('is-ok', got === n);
            b.classList.toggle('is-over', got > n);
            b.classList.toggle('is-sel', i === sel);
            b.setAttribute('aria-label', t('দ্বীপ, চাই ' + digits(n) + 'টা সেতু, আছে ' + digits(got) + 'টা' + (got > n ? ' (বেশি)' : ''), 'Island, needs ' + n + ' bridges, has ' + got + (got > n ? ' (too many)' : '')));
        });
    }
    /* a tap on a line. Where two lines cross, the tap is on both: the one that has a bridge takes it; with none,
       the line the finger is nearer to (left or right of the crossing: the level one; above or below: the upright one). */
    function tapLine(k, ev) {
        const box = board.getBoundingClientRect();
        if (ev.detail && box.width && !val[k]) {
            const fx = (ev.clientX - box.left) / box.width * w, fy = (ev.clientY - box.top) / box.height * h;
            const other = edges[k].cross.find((c) => { const p = edges[k].dx ? edges[k] : edges[c], q = edges[k].dx ? edges[c] : edges[k]; return q.x === Math.floor(fx) && p.y === Math.floor(fy); });
            if (other !== undefined) {
                if (val[other]) return bump(other);
                const ax = Math.abs(fx % 1 - .5), ay = Math.abs(fy % 1 - .5);
                if (Math.max(ax, ay) < .1) { say.textContent = t('এখানে দুটো পথ কাটাকুটি করে। যে দিকে সেতু চান, মাঝখান থেকে একটু সেই দিকে সরে টোকা দিন।', 'Two ways cross here. Tap a little to the side, along the bridge you want.'); return; }
                return bump((ax > ay) === Boolean(edges[k].dx) ? k : other);
            }
        }
        bump(k);
    }
    function bump(k) {
        if (over) return;
        if (!val[k] && blocked(k)) {
            ctx.sound('bad'); ctx.haptic(30);
            say.textContent = t('এখান দিয়ে আর একটা সেতু গেছে: সেতু সেতুকে ডিঙোতে পারে না।', 'Another bridge runs across here: bridges cannot cross.');
            board.classList.remove('hp-arc-shake'); void board.offsetWidth; board.classList.add('hp-arc-shake');
            return;
        }
        ctx.start();
        val[k] = (val[k] + 1) % 3;
        strips[k].classList.remove('is-hint');
        const e = edges[k], ends = [e.a, e.b];
        ctx.sound(val[k] ? 'pop' : 'tap'); ctx.haptic(8);
        draw();
        ends.forEach((i) => { const b = knobs[i]; b.classList.remove('hp-arc-pop'); void b.offsetWidth; if (have(i) === isles[i][2]) b.classList.add('hp-arc-pop'); });
        const off = isles.filter((p, i) => have(i) !== p[2]).length;
        if (ends.some((i) => have(i) > isles[i][2])) say.textContent = t('লাল দ্বীপে সেতু বেশি হয়ে গেছে।', 'The red island has too many bridges.');
        else if (!off && !joined()) say.textContent = t('সংখ্যা সব মিলেছে, কিন্তু দ্বীপগুলো আলাদা দলে ভাগ হয়ে আছে। সবাইকে এক সঙ্গে জুড়তে হবে।', 'Every number fits, but the islands are in separate groups. Join them all together.');
        else say.textContent = off && off <= 2 ? t('আর মাত্র ' + digits(off) + 'টা দ্বীপ বাকি!', 'Only ' + off + ' islands to go!') : '';
        if (!off && joined()) end();
    }
    /* "show a bridge": first a line that has more bridges than the answer (that is what blocks a player), else one that has too few */
    function help() {
        if (over) return;
        right ??= answer(isles, edges);
        if (!right) return;
        let k = val.findIndex((v, i) => v > right[i]);
        const less = k >= 0;
        if (!less) k = val.findIndex((v, i) => v < right[i]);
        if (k < 0) return;
        hints++; ctx.start(); ctx.sound('tap');
        strips.forEach((b) => b.classList.remove('is-hint')); void strips[k].offsetWidth; strips[k].classList.add('is-hint');
        const e = edges[k];
        say.textContent = t(digits(isles[e.a][2]) + ' আর ' + digits(isles[e.b][2]) + ' লেখা দ্বীপের মাঝের দাগটা দেখুন: ', 'Look at the line between the islands marked ' + isles[e.a][2] + ' and ' + isles[e.b][2] + ': ')
            + (less ? (right[k] ? t('এখানে একটাই সেতু হবে।', 'one bridge belongs here.') : t('এখানে কোনো সেতু হবে না।', 'no bridge belongs here.')) : t('এখানে ' + digits(right[k]) + 'টা সেতু হবে।', (right[k] === 2 ? 'two bridges belong' : 'one bridge belongs') + ' here.'))
            + t(' (দেখালে তিন তারা হয় না)', ' (a shown bridge rules out three stars)');
    }
    /* tap an island, then a neighbour it can see: the same as a tap on the line between them */
    function pick(i) {
        if (over) return;
        const k = sel < 0 ? -1 : edges.findIndex((e) => (e.a === sel && e.b === i) || (e.b === sel && e.a === i));
        if (k >= 0) { sel = -1; bump(k); draw(); return; }
        sel = sel === i ? -1 : i;
        ctx.sound('tap');
        draw();
    }
    function end() {
        over = true;
        const secs = ctx.elapsed(), stars = secs <= limit && !hints ? 3 : secs <= limit * 2 ? 2 : 1, score = [0, 60, 80, 100][stars];
        knobs.forEach((b, i) => ctx.later(() => { b.classList.remove('hp-arc-pop'); void b.offsetWidth; b.classList.add('hp-arc-pop'); }, ctx.reduced ? 0 : i * 40));
        say.textContent = t('সব দ্বীপ জুড়ে গেল!', 'Every island is joined!');
        ctx.later(() => ctx.finish({
            score, won: true, quality: score / 100, stars, detail: { secs, isles: isles.length },
            title: stars === 3 ? t('চটপট সেতুবন্ধন!', 'Bridged in good time!') : t('সব দ্বীপ জুড়ে গেল!', 'Every island is joined!'),
            text: t('সময় ' + mmss(secs), 'Time ' + mmss(secs)) + (hints && secs <= limit ? t(' · সেতু না দেখে পারলে তিন তারা', ' · without a shown bridge it is three stars') : stars < 3 ? t(' · তিন তারার সময় ' + mmss(limit), ' · three stars need ' + mmss(limit)) : t(' · ' + digits(isles.length) + 'টা দ্বীপ', ' · ' + isles.length + ' islands')),
            share: t(digits(isles.length) + 'টা দ্বীপ সেতু দিয়ে জুড়লাম ' + mmss(secs) + ' সময়ে 🌉', 'Joined ' + isles.length + ' islands with bridges in ' + mmss(secs) + ' 🌉'),
        }), ctx.reduced ? 100 : 400 + isles.length * 40);
    }
    // the clock: only shown, never ends the game
    ctx.timer(86400, () => { if (!over) clock.textContent = mmss(ctx.elapsed()); });
    draw();
    say.textContent = t('দুটো দ্বীপের মাঝের ফুটকি-দাগে টোকা দিন: সেতু হবে।', 'Tap the dotted line between two islands to lay a bridge.');
    const done = ctx.played();
    if (done) ctx.toast(t('আজকের এই ছক হয়ে গেছে: ' + digits(done.score) + '। এটা অনুশীলন।', 'Today\'s board is done: ' + done.score + '. This is practice.'));
    return { redraw: () => { draw(); clock.textContent = mmss(ctx.elapsed()); } };
};

hpArcade.mount('setu-bandho', {
    init: (stage, ctx) => play(stage, ctx, ctx.data),
    /* পাঁচমিশালি: the day's easy board when the page has one, else a small one kept here */
    short: (stage, ctx) => play(stage, ctx, ctx.data && ctx.data.h === 5 ? ctx.data : SMALL),
    sight, answer,
});
