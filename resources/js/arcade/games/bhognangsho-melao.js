/* D494: ভগ্নাংশ মেলাও (Match the Fractions): cards on the table, two by two the same amount written or drawn in
   different ways (a picture, a fraction, an equal fraction, a decimal, a per cent). Tap the two that are equal.
   A run is against the clock; boards keep coming and widen as they go.
   make() deals a board of distinct amounts, two different faces each; fits() checks that every card has exactly
   one partner of the same value (by cross-multiplying, not by how it was built) and that a decimal or per cent is
   exact (tests/Feature/ArcadeMathTest.php, 200 seeds a level). */

/* amounts in lowest terms, easiest first */
const PLAIN = [[1, 2], [1, 3], [1, 4], [2, 3], [3, 4], [1, 5], [2, 5], [3, 5], [4, 5], [1, 6], [5, 6], [1, 8], [3, 8], [5, 8], [7, 8], [1, 10], [3, 10], [7, 10], [9, 10]];
/* those whose decimal ends (halves, quarters, fifths, eighths, tenths, twentieths) */
const ENDING = [[1, 2], [1, 4], [3, 4], [1, 5], [2, 5], [3, 5], [4, 5], [1, 8], [3, 8], [5, 8], [7, 8], [1, 10], [3, 10], [7, 10], [9, 10], [1, 20], [3, 20], [7, 20], [9, 20], [11, 20]];
const same = (x, y) => x.a * y.b === y.a * x.b;
/* a face's exact text for a decimal or per cent, or null when it does not end */
const decimal = (a, b, pct) => { const n = a * (pct ? 1000 : 1000) / b; if (!Number.isInteger(n)) return null; const s = pct ? String(n / 10) : (n / 1000).toFixed(3).replace(/0+$/, ''); return s; };
/* board number i (0…) of a level: a shuffled list of faces { k: pie|frac|dec|pct, a, b } */
const make = (rnd, level, i) => {
    const pairs = level === 'sohoj' ? 3 : 6;
    const pool = level === 'kothin' ? ENDING : PLAIN.slice(0, level === 'sohoj' ? Math.min(PLAIN.length, 7 + i * 2) : Math.min(PLAIN.length, 11 + i * 2));
    const picked = rnd.shuffle(pool).slice(0, pairs), cards = [];
    for (const [a, b] of picked) {
        const mult = () => { const m = 2 + rnd.int(level === 'kothin' ? 5 : 3); return { k: 'frac', a: a * m, b: b * m }; };
        let two;
        // সহজ: a picture and its fraction; from the fifth board one pair (from the ninth, two) is a picture with an EQUAL
        // fraction in other numbers (a half-shaded circle with 2/4), so the eye has to judge, not only read
        if (level === 'sohoj') two = [{ k: 'pie', a, b }, i >= 4 && cards.length < (i >= 8 ? 4 : 2) && b <= 6 ? { k: 'frac', a: a * 2, b: b * 2 } : { k: 'frac', a, b }];
        else if (level === 'majhari') two = [rnd.int(3) ? { k: 'frac', a, b } : { k: 'pie', a, b }, mult()];            // an equal fraction with bigger numbers
        else two = [rnd.int(2) ? { k: 'dec', a, b } : { k: 'pct', a, b }, rnd.int(3) ? mult() : { k: 'frac', a, b }];   // a decimal or per cent
        cards.push(...two);
    }
    return rnd.shuffle(cards);
};
const fits = (cards) => Array.isArray(cards) && cards.length % 2 === 0 && cards.every((c, i) => c.a > 0 && c.b > c.a
    && cards.filter((d, j) => j !== i && same(c, d)).length === 1
    && cards.filter((d, j) => j !== i && same(c, d))[0].k + cards.filter((d, j) => j !== i && same(c, d))[0].a !== c.k + c.a
    && (c.k !== 'dec' && c.k !== 'pct' || decimal(c.a, c.b, c.k === 'pct') !== null)
    && (c.k !== 'pie' || c.b <= 12));

const play = (secs0) => (stage, ctx) => {
    const { t, el, digits } = ctx;
    const level = ctx.level || 'sohoj';
    const secs = secs0 || (level === 'sohoj' ? 120 : 90);
    ctx.css(`
        .bm { display: grid; gap: .6rem; max-width: 27rem; margin-inline: auto; }
        .bm-top { display: flex; align-items: center; justify-content: space-between; gap: .6rem; font-weight: 800; }
        .bm-bar { flex: 1; height: .7rem; overflow: hidden; border: 2px solid #fff; border-radius: 999px; }
        .bm-bar i { display: block; height: 100%; background: var(--color-red); transform-origin: left; transition: transform 1s linear; }
        .bm-msg { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach); }
        .bm-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: .5rem; }
        .bm-card { display: grid; min-width: 0; height: 84px; place-items: center; border: 2px solid var(--color-navy); border-radius: .9rem; background: var(--color-paper); padding: 0; color: var(--color-navy); font-family: var(--font-display); font-size: 1.6rem; font-variant-numeric: tabular-nums; box-shadow: 0 4px 0 rgba(0,0,0,.45); transition: transform .12s; }
        .bm-card.is-2 { background: var(--color-peach-light); }
        .bm-card[aria-pressed="true"] { border: 3px solid #fff; background: var(--color-red); color: #fff; transform: translateY(-4px); }
        .bm-card.is-gone { visibility: hidden; }
        .bm-card.is-out { transform: scale(.2); opacity: 0; transition: transform .25s, opacity .25s; }
        .bm-frac { display: grid; justify-items: center; line-height: 1; }
        .bm-frac i { display: block; width: 2.2rem; height: 3px; margin: .22rem 0; border-radius: 3px; background: currentColor; }
        .bm-card svg { width: 62px; height: 62px; }
        .bm-card.is-long { font-size: 1.3rem; }
        .bm-grid.is-big .bm-card { height: 118px; font-size: 2.1rem; }
        .bm-grid.is-big .bm-card svg { width: 86px; height: 86px; }
        @media (prefers-reduced-motion: reduce) { .bm-card, .bm-card.is-out { transition: none; } }
    `);
    const rnd = ctx.random();
    const hit = ctx.milestones([100, 200, 400, 800]);
    let board = 0, cards = [], first = -1, score = 0, pairs = 0, run = 0, over = false, busy = false, clock = null, left = secs, misses = 0, slips = 0, clean = 0;
    const info = el('span');
    const fill = el('i', { style: 'transform: scaleX(1)' });
    const msg = el('p', { class: 'bm-msg', 'aria-live': 'polite', text: t('যে দুটো তাসে একই পরিমাণ, সে দুটোয় টোকা দিন', 'Tap the two cards that show the same amount') });
    const grid = el('div', { class: 'bm-grid' + (level === 'sohoj' ? ' is-big' : '') });
    stage.append(el('div', { class: 'bm' }, [el('div', { class: 'bm-top' }, [info, el('div', { class: 'bm-bar', 'aria-hidden': 'true' }, [fill])]), msg, grid]));
    const s = (tag, attrs, kids) => el(tag, { svg: true, ...attrs }, kids);

    const pie = (a, b, lit) => {
        const kids = [s('circle', { cx: 32, cy: 32, r: 28, fill: lit ? 'var(--color-red-dark)' : '#fff', stroke: 'currentColor', 'stroke-width': 2.5 })];
        const at = (k) => [32 + 28 * Math.sin(k / b * 2 * Math.PI), 32 - 28 * Math.cos(k / b * 2 * Math.PI)];
        const [x, y] = at(a);
        kids.push(s('path', { d: 'M32 32 L32 4 A28 28 0 ' + (a / b > .5 ? 1 : 0) + ' 1 ' + x + ' ' + y + 'z', fill: lit ? '#fff' : 'var(--color-sky)' }));
        for (let k = 0; k < b; k++) { const [px, py] = at(k); kids.push(s('path', { d: 'M32 32 L' + px + ' ' + py, stroke: 'currentColor', 'stroke-width': 2 })); }
        kids.push(s('circle', { cx: 32, cy: 32, r: 28, fill: 'none', stroke: 'currentColor', 'stroke-width': 2.5 }));
        return s('svg', { viewBox: '0 0 64 64', 'aria-hidden': 'true' }, kids);
    };
    const face = (c, lit) => (c.k === 'pie' ? pie(c.a, c.b, lit) : c.k === 'frac' ? el('span', { class: 'bm-frac' }, [el('b', { text: digits(c.a) }), el('i'), el('b', { text: digits(c.b) })]) : el('b', { text: digits(decimal(c.a, c.b, c.k === 'pct')) + (c.k === 'pct' ? '%' : '') }));
    const name = (c) => (c.k === 'pie' ? t('ছবি: ' + digits(c.b) + ' ভাগের ' + digits(c.a) + ' ভাগ রং করা', 'Picture: ' + c.a + ' of ' + c.b + ' parts shaded') : c.k === 'frac' ? t(digits(c.b) + ' ভাগের ' + digits(c.a), c.a + ' over ' + c.b) : c.k === 'pct' ? t(digits(decimal(c.a, c.b, true)) + ' শতাংশ', decimal(c.a, c.b, true) + ' per cent') : digits(decimal(c.a, c.b)));

    function deal() {
        cards = make(rnd, level, board).map((c) => ({ ...c, gone: false }));
        first = -1; slips = 0;
        if (level === 'sohoj' && board === 4 && !secs0) ctx.toast(t('এবার সমান, কিন্তু অন্য সংখ্যায় লেখা!', 'Now equal, but written in other numbers!'));
        draw(true);
    }
    function draw(fresh) {
        grid.replaceChildren(...cards.map((c, i) => el('button', {
            type: 'button', class: 'bm-card' + (c.k === 'pie' || c.k === 'dec' || c.k === 'pct' ? ' is-2' : '') + (c.gone ? ' is-gone' : '') + (fresh ? ' hp-arc-pop' : '') + ((c.k === 'dec' || c.k === 'pct') && decimal(c.a, c.b, c.k === 'pct').length + (c.k === 'pct' ? 1 : 0) >= 5 ? ' is-long' : ''), 'aria-pressed': String(first === i), 'aria-label': name(c), disabled: c.gone, 'data-i': i, onclick: () => tap(i),
        }, [face(c, first === i)])));
        info.textContent = clock ? t(digits(pairs) + ' জোড়া · ' + digits(left) + ' সে.', pairs + ' pairs · ' + left + ' s') : t(digits(secs) + ' সেকেন্ড', secs + ' seconds');
        ctx.score(score);
    }
    function begin() {
        if (clock || over) return;
        ctx.start();
        clock = ctx.timer(secs, (sLeft) => { left = sLeft; fill.style.transform = 'scaleX(' + Math.max(0, (sLeft - 1) / secs) + ')'; if (!over) info.textContent = t(digits(pairs) + ' জোড়া · ' + digits(sLeft) + ' সে.', pairs + ' pairs · ' + sLeft + ' s'); }, end);
    }
    function tap(i) {
        if (over || busy || cards[i].gone) return;
        begin();
        if (first < 0 || first === i) { first = first === i ? -1 : i; ctx.sound('tap'); ctx.haptic(8); draw(); return; }
        const a = cards[first], b = cards[i], j = first;
        first = -1;
        if (same(a, b)) {
            a.gone = b.gone = true; pairs++; run++;
            const gain = 10 + Math.min(5, run - 1);
            score += gain;
            ctx.sound('pop'); ctx.haptic(12);
            [j, i].forEach((k) => grid.children[k].classList.add('is-out'));
            const rest = cards.filter((c) => !c.gone).length;
            msg.textContent = rest === 2 ? t('আর এক জোড়া!', 'One pair left!') : run >= 3 ? t('টানা ' + digits(run) + ' জোড়া! +' + digits(gain), run + ' in a row! +' + gain) : t('মিলেছে! +' + digits(gain), 'A match! +' + gain);
            ctx.announce(msg.textContent);
            busy = true;
            ctx.later(() => {
                busy = false;
                if (rest) { draw(); return; }
                score += 20; board++;
                if (!slips) clean++;
                ctx.toast(t('টেবিল সাফ! +২০', 'Board cleared! +20').replace('২০', digits(20)), 'is-good');
                ctx.sound('good');
                deal();
                hit(score);
            }, ctx.reduced ? 60 : 260);
            hit(score);
        } else {
            run = 0; misses++; slips++;
            ctx.sound('bad'); ctx.haptic(40);
            msg.textContent = t('এ দুটো সমান নয়', 'Those two are not equal');
            ctx.announce(msg.textContent);
            draw();
            [j, i].forEach((k) => grid.children[k].classList.add('hp-arc-shake'));
            busy = true;
            ctx.later(() => { busy = false; }, 350);
        }
    }
    function end() {
        if (over) return;
        over = true;
        const rest = cards.filter((c) => !c.gone).length;
        const marks = [6, 12, 20], stars = marks.filter((m) => pairs >= m).length, need = stars < 3 ? marks[stars] - pairs : 0;
        ctx.finish({
            score, won: pairs > 0, stars, detail: { pairs, misses, clean },
            title: pairs ? t(digits(pairs) + ' জোড়া মিলিয়েছেন', pairs + ' pairs matched') : t('সময় শেষ', 'Time is up'),
            text: (rest === 2 ? t('টেবিলে আর এক জোড়াই বাকি ছিল! ', 'Only one pair was left on the board! ') : '') + (need ? t('আর ' + digits(need) + ' জোড়ায় ' + (stars ? 'পরের' : 'প্রথম') + ' তারা।', need + ' more pairs for ' + (stars ? 'the next' : 'the first') + ' star.') : t('তিন তারার দৌড়!', 'A three-star run!')) + (board ? t(' নির্ভুল টেবিল: ' + digits(clean) + '/' + digits(board) + '।', ' Boards without a slip: ' + clean + '/' + board + '.') : ''),
            share: t(digits(secs) + ' সেকেন্ডে ' + digits(pairs) + ' জোড়া সমান ভগ্নাংশ মেলালাম ½', pairs + ' pairs of equal fractions in ' + secs + ' seconds ½'),
            card: pairs ? t(digits(pairs) + ' জোড়া ভগ্নাংশ', pairs + ' fraction pairs') : null,
        });
    }
    deal();
    return { redraw: () => draw() };
};

hpArcade.mount('bhognangsho-melao', { init: play(0), short: play(50), make, fits, same, decimal });
