/* D494: সরাও (Slide): a picture cut into tiles with one gap; slide the tiles until the picture stands whole.
   Reworked after the play-test: the tiles carry a picture (and a small number), there is a free step back and a
   "show a move", some boards have a stone that never moves, and no board is a slog: the hard level is a 4×4 board a
   known number of slides from home, not a bigger board.
   Every board is the finished one walked away by legal slides (so it can always be put back) and then SOLVED here by
   a shortest-way search (IDA*) before it is shown: the "computer" count on the screen is the true fewest slides.
   Tap a tile in the gap's row or column: it slides (with the tiles between). Keys: the arrows. */

const N = { sohoj: 3, majhari: 3, kothin: 4 };
const goal = (n) => [...Array(n * n).keys()].map((i) => (i + 1) % (n * n));
/* how far the tiles are from home, in single slides: nobody can finish in fewer */
const far = (a, n) => a.reduce((sum, v, i) => (v ? sum + Math.abs(Math.floor(i / n) - Math.floor((v - 1) / n)) + Math.abs(i % n - (v - 1) % n) : sum), 0);
const steps = (gap, n, stone) => [gap - n, gap + n, gap % n ? gap - 1 : -1, gap % n < n - 1 ? gap + 1 : -1].filter((p) => p >= 0 && p < n * n && p !== stone);
/* The fewest slides home from board `a` (a stone never moves): { len, move } with `move` the cell of the first tile to
   slide, or null when the search gives up after `cap` boards. */
const solve = (a, n, stone = -1, cap = 250000) => {
    const b = [...a];
    let seen = 0, first = -1;
    const dive = (gap, g, h, bound, from) => {
        if (g + h > bound) return g + h;
        if (!h) return -1;
        if (++seen > cap) return Infinity;
        let least = Infinity;
        for (const p of steps(gap, n, stone)) {
            if (p === from) continue;
            const v = b[p], home = v - 1;
            const dh = Math.abs(Math.floor(gap / n) - Math.floor(home / n)) + Math.abs(gap % n - home % n) - Math.abs(Math.floor(p / n) - Math.floor(home / n)) - Math.abs(p % n - home % n);
            b[gap] = v; b[p] = 0;
            const r = dive(p, g + 1, h + dh, bound, gap);
            b[p] = v; b[gap] = 0;
            if (r === -1) { if (!g) first = p; return -1; }
            if (r < least) least = r;
        }
        return least;
    };
    let bound = far(a, n);
    if (!bound) return { len: 0, move: -1 };
    for (;;) {
        const r = dive(a.indexOf(0), 0, far(a, n), bound, -1);
        if (r === -1) return { len: bound, move: first };
        if (r === Infinity) return null;
        bound = r;
    }
};
/* A board whose fewest slides lie between lo and hi: { a, opt, stone }. The finished board is walked away, never straight back. */
const deal = (rnd, n, lo, hi, stony) => {
    for (let tries = 0; ; tries++) {
        const a = goal(n), stone = stony ? rnd.pick(n === 3 ? [0, 2, 6] : [0, 3, 5, 6, 9, 10, 12]) : -1;
        let gap = n * n - 1, last = -1;
        const want = lo + rnd.int(hi - lo + 1), len = want <= 10 ? want + 2 * rnd.int(2) : Math.round(want * (n === 3 ? 1.7 : 1.35)) + rnd.int(4);
        for (let s = 0; s < len; s++) {
            const opts = steps(gap, n, stone).filter((p) => p !== last);
            const p = rnd.pick(opts.length ? opts : steps(gap, n, stone));
            a[gap] = a[p]; a[p] = 0; last = gap; gap = p;
        }
        const s = solve(a, n, stone, 150000);
        if (s && s.len >= lo - Math.floor(tries / 150) && s.len <= hi + Math.floor(tries / 150)) return { a, opt: s.len, stone };
    }
};
/* what a level or a stage of the পথ asks for: [n, lo, hi, stone?] */
const plan = (level, stageNo) => {
    const n = N[level] || 3;
    if (!stageNo) return { sohoj: [3, 12, 18, 0], majhari: [3, 14, 20, 1], kothin: [4, 22, 30, 0] }[level] || [3, 12, 18, 0];
    const twist = stageNo % 10 === 0 ? 1 : 0;          // every tenth stage: a stone (on the middle level, where a stone is the rule: none, and deeper)
    const from = n === 4 ? 10 + Math.round(stageNo * .33) : level === 'majhari' ? 8 + Math.round(stageNo * .2) : 6 + Math.round(stageNo * .28);
    const stone = level === 'majhari' ? 1 - twist : twist;
    return [n, from + (level === 'majhari' && twist ? 4 : 0), from + 2 + (level === 'majhari' && twist ? 4 : 0), stone];
};

const K = { r: '#CB1B32', n: '#13212C', w: '#FFFBF4', p: '#F08D90', s: '#7CCBEE', e: '#EFC08D', b: '#1A86C2', d: '#E39A6A', t: '#12304A', i: '#DDF1FA', l: '#FBEBD8' };
const ln = `stroke="${K.n}" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"`;
// the pictures, each drawn on a 90×90 sheet: [name bn, name en, drawing]
const PICS = [
    ['হাতপাখা', 'a hand fan', `<rect width="90" height="90" fill="${K.l}"/><circle cx="12" cy="12" r="7" fill="${K.e}" ${ln}/><path d="M66 6l3 6 6 1-5 4 2 6-6-3-5 3 1-6-4-4 6-1z" fill="${K.p}" ${ln}/><path d="M45 58 8 44A40 40 0 0 1 82 44Z" fill="${K.r}" ${ln}/><path d="M45 58 22 26M45 58 45 18M45 58 68 26M45 58 12 36M45 58 78 36" ${ln} fill="none"/><path d="M14 40A34 34 0 0 1 76 40" fill="none" stroke="${K.e}" stroke-width="3"/><rect x="42" y="56" width="6" height="30" rx="3" fill="${K.n}"/><path d="M6 80h24M60 84h24" stroke="${K.b}" stroke-width="3" stroke-linecap="round"/>`],
    ['পালতোলা নৌকা', 'a sailing boat', `<rect width="90" height="90" fill="${K.s}"/><circle cx="16" cy="15" r="9" fill="${K.e}" ${ln}/><path d="M56 12q4-5 8 0q4-5 8 0M70 26q3-4 6 0q3-4 6 0" fill="none" ${ln}/><path d="M0 62H90V90H0Z" fill="${K.b}"/><path d="M4 72q5-5 10 0t10 0M52 82q5-5 10 0t10 0M66 68q4-4 8 0t8 0" fill="none" stroke="${K.i}" stroke-width="2" stroke-linecap="round"/><path d="M44 16V60" ${ln}/><path d="M44 18 70 54H44Z" fill="${K.w}" ${ln}/><path d="M40 24 22 54H40Z" fill="${K.p}" ${ln}/><path d="M44 16l10 3-10 4z" fill="${K.r}" ${ln}/><path d="M14 58H76L66 72H24Z" fill="${K.n}" stroke="${K.w}" stroke-width="1.4"/>`],
    ['ঘুড়ি', 'a kite', `<rect width="90" height="90" fill="${K.i}"/><path d="M6 22a7 7 0 0 1 4-13 9 9 0 0 1 16-1 7 7 0 0 1 6 14z" fill="${K.w}" ${ln}/><path d="M56 80a6 6 0 0 1 3-11 8 8 0 0 1 14-1 6 6 0 0 1 6 12z" fill="${K.w}" ${ln}/><path d="M58 10 82 34 50 58 30 30Z" fill="${K.r}" ${ln}/><path d="M58 10 50 58M30 30 82 34" ${ln}/><path d="M50 58q-10 4-8 12t-10 8-8 10" fill="none" stroke="${K.b}" stroke-width="2.4" stroke-linecap="round"/><path d="M40 68l-6-2M36 78l-6 2" stroke="${K.p}" stroke-width="3" stroke-linecap="round"/><path d="M8 50 18 44 22 56 12 62Z" fill="${K.e}" ${ln}/>`],
    ['প্রদীপ', 'a lamp', `<rect width="90" height="90" fill="${K.t}"/><circle cx="45" cy="36" r="26" fill="${K.b}" opacity=".35"/><path d="M12 8l2 4 4 1-3 3 1 4-4-2-4 2 1-4-3-3 4-1zM74 16l2 4 4 1-3 3 1 4-4-2-4 2 1-4-3-3 4-1z" fill="${K.e}"/><circle cx="80" cy="60" r="2" fill="${K.w}"/><circle cx="8" cy="46" r="2" fill="${K.w}"/><path d="M45 52C33 40 45 30 45 12 55 30 57 40 45 52Z" fill="${K.r}" stroke="${K.e}" stroke-width="2"/><path d="M45 50C40 44 45 38 45 30 49 38 50 44 45 50Z" fill="${K.e}"/><path d="M14 54H76C76 72 62 80 45 80S14 72 14 54Z" fill="${K.d}" ${ln}/><path d="M22 62h46" stroke="${K.n}" stroke-width="1.6" stroke-dasharray="3 4"/><path d="M30 84h30" stroke="${K.e}" stroke-width="3" stroke-linecap="round"/>`],
    ['গাছতলার বাড়ি', 'a house by a tree', `<rect width="90" height="90" fill="${K.s}"/><circle cx="74" cy="14" r="8" fill="${K.r}" ${ln}/><path d="M0 60Q45 48 90 60V90H0Z" fill="${K.e}" ${ln}/><rect x="16" y="40" width="34" height="26" fill="${K.w}" ${ln}/><path d="M10 40 33 20 56 40Z" fill="${K.r}" ${ln}/><rect x="28" y="50" width="9" height="16" fill="${K.n}"/><rect x="40" y="46" width="7" height="7" fill="${K.b}" ${ln}/><rect x="66" y="44" width="6" height="24" fill="${K.d}" ${ln}/><circle cx="69" cy="38" r="14" fill="${K.b}" ${ln}/><circle cx="63" cy="34" r="2.5" fill="${K.e}"/><circle cx="74" cy="42" r="2.5" fill="${K.e}"/><path d="M33 66q4 12-6 24" fill="none" stroke="${K.d}" stroke-width="5" stroke-linecap="round"/><path d="M6 78h10M74 82h10" stroke="${K.b}" stroke-width="3" stroke-linecap="round"/>`],
];

const play = (stage, ctx, n, Z, pic) => {
    const { t, el, digits } = ctx;
    const { a: start, opt, stone } = Z, lim3 = opt * 2, lim2 = opt * 3;
    ctx.css(`
        .so { display: grid; grid-template-columns: minmax(0, 1fr); gap: .6rem; justify-items: center; }
        .so-top { display: flex; width: 100%; align-items: center; justify-content: space-between; gap: .5rem; font-weight: 700; }
        .so-top b { font-family: var(--font-display); font-size: 1.5rem; font-variant-numeric: tabular-nums; color: var(--color-peach); }
        .so-goal { border-radius: 999px; background: var(--color-red); padding: .2rem .7rem; font-size: .92rem; white-space: nowrap; color: #fff; }
        .so-b { position: relative; width: min(100%, 22rem, 50vh); aspect-ratio: 1; border: 3px solid var(--color-sky-light); border-radius: .8rem; background: var(--color-sky-night); touch-action: none; }
        .so-t { position: absolute; top: 0; left: 0; padding: 2px; background: none; transition: transform .12s ease-out; }
        .so-t span { position: relative; display: block; width: 100%; height: 100%; overflow: hidden; border-radius: .5rem; }
        .so-t span::before { content: ''; position: absolute; inset: 0; z-index: 1; border-radius: .5rem; box-shadow: inset 0 0 0 2px var(--color-navy); pointer-events: none; }
        .so-t svg { display: block; width: 100%; height: 100%; }
        .so-t b { position: absolute; z-index: 2; left: 3px; top: 3px; min-width: 1.5rem; border-radius: 999px; background: var(--color-navy); padding: 0 .3rem; text-align: center; font-family: var(--font-display); font-size: .95rem; font-variant-numeric: tabular-nums; line-height: 1.5; color: #fff; }
        .so-b.no-num .so-t b { display: none; }
        .so-t.is-home span::after { content: ''; position: absolute; z-index: 2; top: 5px; right: 5px; width: 9px; height: 9px; border: 2px solid #fff; border-radius: 999px; background: var(--color-red); }
        .so-t.is-stone span::before { box-shadow: inset 0 0 0 4px var(--color-peach-deep), inset 0 0 0 6px var(--color-navy); }
        .so-t.is-stone span::after { content: '⚓'; position: absolute; z-index: 2; left: 5px; top: 5px; width: 1.7rem; height: 1.7rem; border-radius: 999px; background: var(--color-navy); font-size: 1rem; line-height: 1.7rem; text-align: center; color: #fff; }
        .so-t.is-hint span::before { box-shadow: inset 0 0 0 5px var(--color-red), inset 0 0 0 8px #fff; }
        .so-t.is-hint span { animation: hp-arc-pop .5s ease-out 2; }
        .so-t.is-last { opacity: 0; transition: opacity .5s ease-out; pointer-events: none; }
        .so-t.is-last.is-in { opacity: 1; }
        .so-t:focus-visible span { outline: 3px solid #fff; outline-offset: -3px; }
        .so-say { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach-light); }
        .so-acts { display: grid; width: 100%; grid-template-columns: repeat(2, 1fr); gap: .5rem; }
        .so-acts .hp-arc-k { font-size: .95rem; }
        @media (prefers-reduced-motion: reduce) { .so-t, .so-t.is-last { transition: none; } .so-t.is-hint span { animation: none; } }
    `);
    let a = [...start], moves = 0, over = false, rowsDone = 0, hints = 0, history = [];
    const [nameBn, nameEn, art] = PICS[pic], cell = 90 / n;

    const count = el('b');
    const say = el('p', { class: 'so-say', 'aria-live': 'polite' });
    const tiles = {};
    for (let v = 1; v <= n * n; v++) {
        const h = v - 1;
        tiles[v] = el('button', { type: 'button', class: 'so-t' + (v === n * n ? ' is-last' : h === stone ? ' is-stone' : ''), style: 'width:' + 100 / n + '%;height:' + 100 / n + '%', onclick: () => tap(a.indexOf(v)) }, [
            el('span', { html: `<svg viewBox="${(h % n) * cell} ${Math.floor(h / n) * cell} ${cell} ${cell}" preserveAspectRatio="none" aria-hidden="true">${art}</svg>` + (v < n * n && h !== stone ? '<b></b>' : '') }),
        ]);
    }
    tiles[n * n].tabIndex = -1; tiles[n * n].setAttribute('aria-hidden', 'true');
    tiles[n * n].style.transform = 'translate(' + (n - 1) * 100 + '%,' + (n - 1) * 100 + '%)';
    const board = el('div', { class: 'so-b' + (ctx.store.get('num', 1) ? '' : ' no-num'), role: 'group', 'aria-label': t('টালির ছক', 'The tiles') }, Object.values(tiles));
    const undo = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('এক চাল পিছোন', 'Undo'), onclick: () => back() });
    const nums = el('button', { type: 'button', class: 'hp-arc-k is-soft', onclick: () => { const on = board.classList.toggle('no-num'); ctx.store.set('num', on ? 0 : 1); label(); } });
    const label = () => { nums.textContent = board.classList.contains('no-num') ? t('সংখ্যা দেখান', 'Show numbers') : t('সংখ্যা লুকোন', 'Hide numbers'); };
    stage.append(el('div', { class: 'so' }, [
        el('div', { class: 'so-top' }, [el('span', {}, [t('চাল ', 'Slides '), count]), el('span', { class: 'so-goal', text: t('কম্পিউটার ' + digits(opt) + ' · ★★★ ' + digits(lim3), 'Computer ' + opt + ' · ★★★ ' + lim3) })]),
        board, say,
        el('div', { class: 'so-acts' }, [undo, el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('একটা চাল দেখাও', 'Show a move'), onclick: () => help() }),
            el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('গোড়া থেকে', 'Start over'), onclick: () => { if (over || !moves) return; a = [...start]; moves = 0; rowsDone = 0; history = []; ctx.sound('tap'); draw(); } }), nums]),
    ]));
    label();

    const done = () => a.every((v, i) => v === (i + 1) % (n * n));
    const home = () => a.filter((v, i) => v && v === i + 1 && i !== stone).length, all = n * n - 1 - (stone >= 0 ? 1 : 0);
    const rows = () => { let r = 0; while (r < n - 1 && a.slice(r * n, r * n + n).every((v, c) => v === r * n + c + 1)) r++; return r; };
    function draw() {
        count.textContent = digits(moves);
        undo.disabled = !history.length;
        a.forEach((v, i) => {
            if (!v) return;
            const b = tiles[v];
            b.style.transform = 'translate(' + (i % n) * 100 + '%,' + Math.floor(i / n) * 100 + '%)';
            if (b.querySelector('b')) b.querySelector('b').textContent = digits(v);
            b.classList.toggle('is-home', v === i + 1 && i !== stone);
            b.classList.remove('is-hint');
            b.setAttribute('aria-label', i === stone ? t('নোঙর-টালি: নড়ে না', 'The anchored tile: it never moves') : t(digits(v) + ', সারি ' + digits(Math.floor(i / n) + 1) + ', ঘর ' + digits(i % n + 1) + (v === i + 1 ? ', ঠিক জায়গায়' : ''), v + ', row ' + (Math.floor(i / n) + 1) + ', place ' + (i % n + 1) + (v === i + 1 ? ', in place' : '')));
        });
        const h = home();
        ctx.score(moves);
        if (!over) say.textContent = !moves ? t('ছবিটা জুড়ুন: ফাঁকা ঘরের সারি বা স্তম্ভের টালিতে টোকা দিন।', 'Put the picture together: tap a tile in the gap\'s row or column.') + (stone >= 0 ? t(' ⚓ টালিটা নড়ে না।', ' The ⚓ tile never moves.') : '') : all - h <= 3 && all - h > 0 ? t('আর মাত্র ' + digits(all - h) + 'টা টালি!', 'Only ' + (all - h) + ' tiles to go!') : t('ঠিক জায়গায় ' + digits(h) + ' / ' + digits(all), h + ' of ' + all + ' in place');
    }
    function tap(p) {
        if (over || p < 0) return;
        const gap = a.indexOf(0);
        const sameRow = Math.floor(p / n) === Math.floor(gap / n), sameCol = p % n === gap % n;
        const step = sameRow ? (p < gap ? -1 : 1) : (p < gap ? -n : n);
        let blocked = p === stone || p === gap || (!sameRow && !sameCol);
        if (!blocked) for (let q = gap; q !== p; q += step) if (q + step === stone) blocked = true;
        if (blocked) {
            ctx.sound('bad'); ctx.haptic(20);
            const b = tiles[a[p]]; if (b) { b.firstChild.classList.remove('hp-arc-shake'); void b.offsetWidth; b.firstChild.classList.add('hp-arc-shake'); }
            say.textContent = p === stone ? t('⚓ টালিটা নোঙর করা: ওটা নড়ে না।', 'The ⚓ tile is anchored: it never moves.') : !sameRow && !sameCol ? t('ওই টালিটা ফাঁকা ঘরের সারিতে বা স্তম্ভে নেই।', 'That tile is not in the gap\'s row or column.') : t('মাঝে নোঙর-টালি: ও দিক দিয়ে সরবে না।', 'The anchored tile is in the way.');
            return;
        }
        ctx.start();
        history.push([...a]);
        for (let q = gap; q !== p; q += step) { a[q] = a[q + step]; moves++; }
        a[p] = 0;
        ctx.sound('tap'); ctx.haptic(8);
        const r = rows();
        if (r > rowsDone && !done()) { rowsDone = r; ctx.toast(t(digits(r) + ' নম্বর সারি তৈরি!', 'Row ' + r + ' is done!'), 'is-good'); ctx.sound('good'); }
        draw();
        if (done()) end();
    }
    function back() {
        if (over || !history.length) return;
        const was = history.pop();
        moves -= Math.abs(Math.floor(was.indexOf(0) / n) - Math.floor(a.indexOf(0) / n)) + Math.abs(was.indexOf(0) % n - a.indexOf(0) % n);          // stepping back is free
        a = was; rowsDone = Math.min(rowsDone, rows());
        ctx.sound('tap'); draw();
    }
    /* the next slide on a shortest way home; far from home on the big board the search may give up: then the way back is the advice */
    function help() {
        if (over) return;
        const s = solve(a, n, stone, 120000);
        if (!s && !history.length) return;
        hints++;
        if (!s) { say.textContent = t('এখান থেকে পথটা লম্বা: এক চাল পিছিয়ে দেখুন।', 'It is a long way from here: step back a move.'); undo.classList.remove('hp-arc-pop'); void undo.offsetWidth; undo.classList.add('hp-arc-pop'); return; }
        draw();
        tiles[a[s.move]].classList.add('is-hint');
        say.textContent = t('দাগ দেওয়া টালিটা সরান: তারপর আর ' + digits(s.len - 1) + ' চালে হয়। (চাল দেখলে তিন তারা হয় না)', 'Slide the marked tile: ' + (s.len - 1) + ' more will do it after that. (A shown move rules out three stars)');
        ctx.sound('tap');
    }
    function end() {
        over = true;
        const stars = moves <= lim3 && !hints ? 3 : moves <= lim2 ? 2 : 1, score = Math.max(10, Math.min(100, Math.round(100 * opt / moves)) - hints * 5);
        tiles[n * n].classList.add('is-in');
        Object.values(tiles).forEach((b, i) => ctx.later(() => b.firstChild.classList.add('hp-arc-pop'), ctx.reduced ? 0 : i * 25));
        say.textContent = t('ফুটে উঠল: ' + nameBn + '!', 'There it is: ' + nameEn + '!');
        ctx.later(() => ctx.finish({
            score, won: true, quality: score / 100, stars, detail: { n, moves, opt, hints },
            title: moves <= opt ? t('কম্পিউটারের সমান: ' + digits(moves) + ' চালে!', 'As good as the computer: ' + moves + ' slides!') : stars === 3 ? t('ঝকঝকে! ' + digits(moves) + ' চালে', 'Neat! In ' + moves + ' slides') : t('ছবি জোড়া লাগল!', 'The picture is whole!'),
            // true to the count: how far the three stars and the computer were
            text: t('ফুটে উঠল: ' + nameBn + '। ', 'It was ' + nameEn + '. ') + (stars === 3 ? (moves <= opt ? t('এর কম চালে হয়ই না।', 'It cannot be done in fewer.') : t('কম্পিউটারের লেগেছে ' + digits(opt) + ' চাল: আর ' + digits(moves - opt) + ' চাল কমাতে পারবেন?', 'The computer needed ' + opt + ': can you save ' + (moves - opt) + ' more?')) : hints && moves <= lim3 ? t('চাল না দেখে পারলে তিন তারা!', 'Without a shown move it is three stars!') : t('তিন তারা পেতে আর ' + digits(moves - lim3) + ' চাল কমাতে হবে। আর একবার?', 'Three stars are ' + (moves - lim3) + ' slides away. Once more?')),
            share: t(digits(n) + '×' + digits(n) + ' ছবির টালি ' + digits(moves) + ' চালে জুড়লাম (কম্পিউটার ' + digits(opt) + ')', 'Put the ' + n + '×' + n + ' picture together in ' + moves + ' slides (computer ' + opt + ')'),
        }), ctx.reduced ? 0 : 900);
    }
    /* an arrow slides the tile that can go that way into the gap */
    const key = (d) => () => { const gap = a.indexOf(0), p = gap - d; if (p < 0 || p >= n * n || (Math.abs(d) === 1 && Math.floor(p / n) !== Math.floor(gap / n))) return true; tap(p); return true; };
    ctx.keys({ ArrowLeft: key(-1), ArrowRight: key(1), ArrowUp: key(-n), ArrowDown: key(n), Backspace: () => back(), h: () => help() });
    draw();
    if (ctx.test) stage.hp = { Z, state: () => [...a], solve: () => solve(a, n, stone) };
    return { redraw: draw };
};

hpArcade.mount('sorao', {
    init(stage, ctx) {
        const path = ctx.mode === 'path', R = path ? ctx.rng() : ctx.random();
        const [n, lo, hi, stony] = plan(ctx.level, path ? ctx.stage : 0);
        // the পথ: five pictures in turn, ten stages each way round; a free game: any picture
        return play(stage, ctx, n, deal(R, n, lo, hi, stony), path ? (ctx.stage - 1) % PICS.length : R.int(PICS.length));
    },
    /* পাঁচমিশালি: a 3×3 picture eight to ten slides from home */
    short(stage, ctx) { const R = ctx.rng(); return play(stage, ctx, 3, deal(R, 3, 8, 10, 0), R.int(PICS.length)); },
    goal, far, solve, deal, plan, N,
});
