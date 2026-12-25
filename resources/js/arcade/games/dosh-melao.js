/* D494: দশ মেলাও (Make Ten): a table of twenty numbers. Tap two that add up to 10 (small numbers) or 100 (big ones):
   they pop and two new numbers drop in. A minute on the clock; quick pairs build a chain; the last fifteen seconds
   count double; a starred tile is worth ten more.
   deal() and refill() always leave at least THREE pairs on the table (pairsIn() counts them); the test plays 200
   seeded runs of 60 refills a level and checks it after every one. */

const SIZE = 20;
const match = (a, b) => a + b === 10 || a + b === 100;
const partner = (v) => (v < 10 ? 10 - v : 100 - v);
/* a number of the level: সহজ 1-9; মাঝারি 1-9 and the round tens; কঠিন any number from 11 to 89 */
const one = (rnd, level) => (level === 'sohoj' ? 1 + rnd.int(9) : level === 'majhari' ? (rnd.int(2) ? 1 + rnd.int(9) : 10 * (1 + rnd.int(9))) : 11 + rnd.int(79));
/* how many separate pairs the table holds (each tile used once) */
const pairsIn = (board) => { const used = new Set(); let n = 0; board.forEach((a, i) => { if (used.has(i)) return; const j = board.findIndex((b, k) => k > i && !used.has(k) && match(a, b)); if (j > -1) { used.add(i); used.add(j); n++; } }); return n; };
const deal = (rnd, level) => { const half = Array.from({ length: SIZE / 2 }, () => one(rnd, level)); return rnd.shuffle([...half, ...half.map(partner)]); };
/* new numbers for the two emptied places: often the partner of a tile that has none, and always enough to keep three pairs */
const refill = (rnd, board, slots, level) => {
    const next = [...board];
    for (const s of slots) next[s] = null;
    for (const s of slots) {
        const rest = next.filter((v) => v !== null);
        const lonely = rest.filter((v, i) => !rest.some((w, k) => k !== i && match(v, w)));
        next[s] = lonely.length && rnd.int(3) ? partner(rnd.pick(lonely)) : one(rnd, level);
    }
    for (let guard = 0; pairsIn(next) < 3 && guard < 10; guard++) {
        const others = next.map((v, i) => i).filter((i) => !slots.includes(i));
        const base = next[rnd.pick(others)];
        next[slots[guard % slots.length]] = partner(base);
    }
    return next;
};

const play = (secs) => (stage, ctx) => {
    const { t, el, digits } = ctx;
    const level = ctx.level || 'sohoj';
    ctx.css(`
        .dm { display: grid; gap: .55rem; max-width: 27rem; margin-inline: auto; }
        .dm-top { display: flex; align-items: center; gap: .6rem; font-weight: 800; }
        .dm-goal { display: flex; gap: .3rem; }
        .dm-goal b { border-radius: 999px; background: var(--color-peach); padding: .05rem .7rem; color: var(--color-navy); font-family: var(--font-display); font-size: 1.3rem; }
        .dm-goal b.is-big { background: var(--color-sky-light); }
        .dm-bar { flex: 1; height: .7rem; overflow: hidden; border: 2px solid #fff; border-radius: 999px; }
        .dm-bar i { display: block; height: 100%; background: var(--color-red); transform-origin: left; transition: transform 1s linear; }
        .dm-msg { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach); }
        .dm-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: .4rem; }
        .dm-t { position: relative; min-width: 0; height: 58px; border: 2px solid var(--color-navy); border-radius: .8rem; background: var(--color-peach); padding: 0; color: var(--color-navy); font-family: var(--font-display); font-size: 1.7rem; font-variant-numeric: tabular-nums; box-shadow: 0 4px 0 rgba(0,0,0,.45); }
        .dm-t.is-big { background: var(--color-sky-light); }
        .dm-t[aria-pressed="true"] { border: 3px solid #fff; background: var(--color-red); color: #fff; transform: translateY(-3px); }
        .dm-t.is-star::after { content: '★'; position: absolute; top: 1px; right: 5px; font-size: .8rem; color: var(--color-red); }
        .dm-t.is-star[aria-pressed="true"]::after { color: #fff; }
        .dm-t.is-hint { animation: dm-nudge .5s ease-in-out 2; }
        .dm.is-double .dm-bar i { background: #fff; }
        @keyframes dm-nudge { 50% { transform: translateY(-5px); } }
        @media (prefers-reduced-motion: reduce) { .dm-t.is-hint { animation: none; outline: 3px dashed #fff; } }
    `);
    const rnd = ctx.random();
    const hit = ctx.milestones([100, 250, 500, 1000]);
    let board = deal(rnd, level), fresh = new Set(board.map((_, i) => i)), star = -1, first = -1, score = 0, pairs = 0, chain = 0, lastAt = 0, over = false, clock = null, left = secs, idle = 0;
    const info = el('span');
    const fill = el('i', { style: 'transform: scaleX(1)' });
    const msg = el('p', { class: 'dm-msg', 'aria-live': 'polite' });
    const grid = el('div', { class: 'dm-grid', role: 'group', 'aria-label': t('সংখ্যার টেবিল', 'The table of numbers') });
    const goals = el('span', { class: 'dm-goal', 'aria-hidden': 'true' }, [level !== 'kothin' ? el('b', { 'data-g': 10 }) : null, level !== 'sohoj' ? el('b', { class: 'is-big', 'data-g': 100 }) : null]);
    const wrap = el('div', { class: 'dm' }, [el('div', { class: 'dm-top' }, [goals, el('div', { class: 'dm-bar', 'aria-hidden': 'true' }, [fill]), info]), msg, grid]);
    stage.append(wrap);
    msg.textContent = level === 'sohoj' ? t('যে দুটো মিলে ১০ হয়, সে দুটোয় টোকা দিন', 'Tap two numbers that make 10') : level === 'majhari' ? t('ছোট দুটোয় ১০, বড় দুটোয় ১০০', 'Small ones make 10, big ones make 100') : t('যে দুটো মিলে ১০০ হয়, সে দুটোয় টোকা দিন', 'Tap two numbers that make 100');
    msg.textContent = digits(msg.textContent);

    function draw() {
        goals.querySelectorAll('b').forEach((b) => { b.textContent = digits(b.dataset.g); });
        grid.replaceChildren(...board.map((v, i) => el('button', {
            type: 'button', class: 'dm-t' + (v >= 10 ? ' is-big' : '') + (i === star ? ' is-star' : '') + (fresh.has(i) ? ' hp-arc-pop' : ''), 'aria-pressed': String(first === i), 'data-i': i,
            'aria-label': digits(v) + (i === star ? t(', তারা', ', starred') : ''), text: digits(v), onclick: () => tap(i),
        })));
        fresh = new Set();
        info.textContent = digits(left) + t(' সে.', ' s');
        ctx.score(score);
    }
    function nudge() {
        clearTimeout(idle);
        idle = ctx.later(() => {
            if (over) return;
            const i = board.findIndex((a, k) => board.some((b, j) => j !== k && match(a, b)));
            const j = board.findIndex((b, k) => k !== i && match(board[i], b));
            [i, j].forEach((k) => { const n = grid.children[k]; if (n) { n.classList.remove('is-hint'); void n.offsetWidth; n.classList.add('is-hint'); } });
            nudge();
        }, 6000);
    }
    function begin() {
        if (clock || over) return;
        ctx.start();
        clock = ctx.timer(secs, (s) => {
            left = s; fill.style.transform = 'scaleX(' + Math.max(0, (s - 1) / secs) + ')'; info.textContent = digits(s) + t(' সে.', ' s');
            if (s === 15 && !over) { wrap.classList.add('is-double'); ctx.toast(t('শেষ ১৫ সেকেন্ড: পয়েন্ট দ্বিগুণ!', 'Last 15 seconds: double points!').replace('১৫', digits(15)), 'is-good'); }
        }, end);
    }
    function tap(i) {
        if (over) return;
        begin(); nudge();
        if (first < 0 || first === i) { first = first === i ? -1 : i; ctx.sound('tap'); ctx.haptic(8); draw(); return; }
        const j = first, a = board[j], b = board[i];
        first = -1;
        if (!match(a, b)) {
            chain = 0;
            ctx.sound('bad'); ctx.haptic(40);
            const want = a < 10 && b < 10 ? 10 : 100;
            msg.textContent = t(digits(a) + ' + ' + digits(b) + ' = ' + digits(a + b) + (a + b === want - 1 || a + b === want + 1 ? ': এক-এর জন্য হল না!' : ', ' + digits(want) + ' নয়'), a + ' + ' + b + ' = ' + (a + b) + (Math.abs(a + b - want) === 1 ? ': one off!' : ', not ' + want));
            ctx.announce(msg.textContent);
            draw();
            [j, i].forEach((k) => grid.children[k].classList.add('hp-arc-shake'));
            return;
        }
        const now = Date.now();
        chain = lastAt && now - lastAt < 2500 ? chain + 1 : 1;
        lastAt = now;
        pairs++;
        let gain = (5 + Math.min(5, chain - 1)) * (left <= 15 ? 2 : 1);
        if (j === star || i === star) { gain += 10; star = -1; ctx.toast(t('তারা! +১০', 'Star! +10').replace('১০', digits(10)), 'is-good'); }
        score += gain;
        ctx.sound('pop'); ctx.haptic(12);
        msg.textContent = t(digits(a) + ' + ' + digits(b) + ' = ' + digits(a + b) + ' · +' + digits(gain) + (chain >= 3 ? ' · টানা ' + digits(chain) : ''), a + ' + ' + b + ' = ' + (a + b) + ' · +' + gain + (chain >= 3 ? ' · chain of ' + chain : ''));
        ctx.announce(msg.textContent);
        board = refill(rnd, board, [j, i], level);
        fresh = new Set([j, i]);
        if (pairs % 8 === 0 && star < 0) star = rnd.pick([j, i]);            // every eighth pair brings a starred tile
        draw();
        hit(score);
    }
    function end() {
        if (over) return;
        over = true; clearTimeout(idle);
        const marks = [12, 24, 36], stars = marks.filter((m) => pairs >= m).length, need = stars < 3 ? marks[stars] - pairs : 0;
        ctx.finish({
            score, won: pairs > 0, stars, detail: { pairs },
            title: pairs ? t(digits(pairs) + ' জোড়া সাফ!', pairs + ' pairs cleared!') : t('সময় শেষ', 'Time is up'),
            text: need ? t('আর ' + digits(need) + ' জোড়ায় ' + (stars ? 'পরের' : 'প্রথম') + ' তারা।', need + ' more pairs for ' + (stars ? 'the next' : 'the first') + ' star.') : t('তিন তারার দৌড়!', 'A three-star run!'),
            share: t(digits(secs) + ' সেকেন্ডে ' + digits(pairs) + ' জোড়া মিলিয়ে ' + (level === 'kothin' ? '১০০' : '১০') + ' বানালাম', pairs + ' pairs made in ' + secs + ' seconds').replace(/১০০?/, (m) => digits(m === '১০০' ? 100 : 10)),
            card: pairs ? t(digits(pairs) + ' জোড়া', pairs + ' pairs') : null,
        });
    }
    const step = (d) => (e) => { const i = Number(document.activeElement?.dataset?.i ?? -1); if (i < 0) { grid.children[0]?.focus(); return; } const k = i + d; if (k >= 0 && k < SIZE && !(Math.abs(d) === 1 && Math.floor(k / 4) !== Math.floor(i / 4))) grid.children[k].focus(); };
    ctx.keys({ ArrowLeft: step(-1), ArrowRight: step(1), ArrowUp: step(-4), ArrowDown: step(4) });
    draw();
    return { redraw: () => { const f = Number(document.activeElement?.dataset?.i ?? -1); draw(); if (f >= 0) grid.children[f]?.focus(); } };
};

hpArcade.mount('dosh-melao', { init: play(60), short: play(45), deal, refill, pairsIn, match });
