/* D494: ১ থেকে ২৫ (One to 25): twenty-five numbers lie scattered on a 5×5 board; tap them in order, 1 to 25, as fast
   as you can. The clock starts when the board is uncovered, so nobody can study it first. A wrong tap costs two seconds.
   The score is the time in whole seconds (lower is better); the exact time, to a tenth, is kept in this browser. */

const play = (stage, ctx) => {
    const { t, el, digits } = ctx;
    const level = ctx.level || 'sohoj';
    const [gold, silver] = { sohoj: [25, 40], majhari: [30, 45], kothin: [40, 60] }[level] || [25, 40];
    const R = ctx.random();
    ctx.css(`
        .ep { display: grid; gap: .6rem; margin-inline: auto; width: min(100%, 56vh, 26rem); }
        .ep-top { display: flex; align-items: center; justify-content: space-between; font-weight: 700; }
        .ep-next { display: flex; align-items: center; gap: .5rem; }
        .ep-next b { display: inline-flex; min-width: 2.6rem; height: 2.6rem; align-items: center; justify-content: center; border: 2px solid #fff; border-radius: 999px; background: var(--color-red); font-family: var(--font-display); font-size: 1.5rem; color: #fff; }
        .ep-next b.is-new { animation: hp-arc-pop .2s ease-out; }
        .ep-time { font-family: var(--font-display); font-size: 1.9rem; font-variant-numeric: tabular-nums; color: var(--color-peach); }
        .ep-bar { height: .5rem; overflow: hidden; border-radius: 999px; background: rgba(255,255,255,.15); }
        .ep-bar i { display: block; height: 100%; background: var(--color-peach); transform-origin: 0 50%; transition: transform .15s; }
        .ep-box { position: relative; }
        .ep-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: .35rem; }
        .ep-grid .hp-arc-k { min-width: 0; aspect-ratio: 1; padding: 0; font-family: var(--font-display); font-size: 1.55rem; font-variant-numeric: tabular-nums; }
        .ep-grid .hp-arc-k.is-done { background: var(--color-navy); border-color: rgba(255,255,255,.25); box-shadow: none; color: rgba(255,255,255,.35); }
        .ep-grid .hp-arc-k.is-hit { animation: hp-arc-pop .2s ease-out; }
        .ep-grid .hp-arc-k.is-miss { background: var(--color-pink); animation: hp-arc-shake .25s; }
        .ep-box.is-wait .ep-grid { visibility: hidden; }
        .ep-box.is-wait { border: 3px dashed var(--color-peach); border-radius: 1rem; }
        .ep-box .hp-arc-go { position: absolute; inset: 50% auto auto 50%; transform: translate(-50%, -50%); white-space: nowrap; }
        .ep-say { min-height: 1.5rem; text-align: center; color: var(--color-peach-light); }
        @media (prefers-reduced-motion: reduce) { .ep-grid .hp-arc-k, .ep-next b { animation: none !important; } .ep-bar i { transition: none; } }
    `);

    let order = R.shuffle([...Array(25).keys()].map((i) => i + 1));       // order[cell] = the number on it
    let next = 1, penalty = 0, t0 = 0, over = false, slips = 0;
    const nextB = el('b'), timeB = el('span', { class: 'ep-time', text: digits('0.0') }), bar = el('i', { style: 'transform: scaleX(0)' });
    const grid = el('div', { class: 'ep-grid', role: 'group', 'aria-label': t('সংখ্যার ছক', 'The board of numbers') });
    const cells = order.map((_, i) => el('button', { type: 'button', class: 'hp-arc-k', onclick: () => tap(i) }));
    grid.append(...cells);
    const go = el('button', { type: 'button', class: 'hp-arc-go', text: t('শুরু!', 'Go!'), onclick: () => begin() });
    const box = el('div', { class: 'ep-box is-wait' }, [grid, go]);
    const say = el('p', { class: 'ep-say', 'aria-live': 'polite', text: t('"শুরু" টিপলেই ছক খুলবে আর ঘড়ি চলবে। ১ থেকে ২৫ পরপর টিপুন।', 'Press "Go": the board opens and the clock runs. Tap 1 to 25 in order.') });
    stage.append(el('div', { class: 'ep' }, [
        el('p', { class: 'ep-top' }, [el('span', { class: 'ep-next' }, [t('এবার', 'Next'), nextB]), timeB]),
        el('div', { class: 'ep-bar', 'aria-hidden': 'true' }, [bar]), box, say,
    ]));

    const now = () => (t0 ? (performance.now() - t0) / 1000 + penalty : 0);
    const fmt = (s) => digits(s.toFixed(1));
    const draw = () => {
        cells.forEach((b, i) => { b.textContent = digits(order[i]); b.classList.toggle('is-done', level === 'sohoj' && order[i] < next); b.setAttribute('aria-label', digits(order[i]) + (order[i] < next ? t(' (হয়ে গেছে)', ' (done)') : '')); });
        nextB.textContent = level === 'kothin' && next > 1 ? '?' : digits(Math.min(25, next));
        bar.style.transform = `scaleX(${(next - 1) / 25})`;
        timeB.textContent = fmt(now());
    };

    function begin() {
        if (t0) return;
        box.classList.remove('is-wait'); go.remove();
        ctx.start(); t0 = performance.now(); ctx.sound('tap');
        say.textContent = level === 'kothin' ? t('পরের সংখ্যা নিজেই মনে রাখুন; প্রতি পাঁচটার পর বাকিগুলো জায়গা বদলাবে।', 'Keep count yourself; after every five the rest change places.') : '';
        ctx.loop(() => { if (!over) { timeB.textContent = fmt(now()); if (now() > 599) end(); } });
        cells[0].focus({ preventScroll: true });
    }

    function tap(i) {
        if (over || !t0) return;
        const b = cells[i];
        if (order[i] !== next) {
            if (order[i] < next) return;                    // an old one: nothing happens
            penalty += 2; slips++;
            ctx.sound('bad'); ctx.haptic(30);
            b.classList.remove('is-miss'); void b.offsetWidth; b.classList.add('is-miss'); ctx.later(() => b.classList.remove('is-miss'), 300);
            // hard keeps the next number to itself: naming it here would give it away
            say.textContent = t('ভুল ঘর: ২ সেকেন্ড যোগ হল।', 'Wrong tile: 2 seconds added.') + (level === 'kothin' ? '' : t(' খুঁজুন ' + digits(next) + '।', ' Look for ' + next + '.'));
            return;
        }
        next++;
        ctx.sound(next % 5 === 1 ? 'good' : 'tap'); ctx.haptic(8);
        b.classList.remove('is-hit'); void b.offsetWidth; b.classList.add('is-hit');
        nextB.classList.remove('is-new'); void nextB.offsetWidth; nextB.classList.add('is-new');
        if (next > 25) { draw(); end(); return; }
        // hard: after every five, the numbers still to come change places among themselves
        if (level === 'kothin' && (next - 1) % 5 === 0) {
            const open = [...order.keys()].filter((c) => order[c] >= next), mixed = R.shuffle(open.map((c) => order[c]));
            open.forEach((c, j) => { order[c] = mixed[j]; });
            ctx.toast(t('বাকিগুলো জায়গা বদলাল!', 'The rest have moved!'));
        }
        draw();
        if (next === 25) ctx.near(t('আর একটা!', 'One more!'));
        else say.textContent = next !== 14 ? '' : t('অর্ধেক পার: ' + fmt(now()) + ' সেকেন্ড', 'Halfway: ' + now().toFixed(1) + ' seconds');
    }

    function end() {
        if (over) return;
        over = true;
        const done = next > 25, secs = Math.min(600, now()), score = Math.min(600, Math.max(1, Math.round(secs)));      // to the nearest second, as every timed game counts (6.1 s was shown as 7 on the coin and the share card)
        const key = 'best-' + level, before = ctx.store.get(key, null);
        if (done && (before === null || secs < before)) ctx.store.set(key, Math.round(secs * 10) / 10);
        const gap = before === null ? null : secs - before;
        ctx.later(() => ctx.finish({
            score, won: done, quality: done ? Math.min(1, gold / secs) : 0, stars: done ? (secs <= gold ? 3 : secs <= silver ? 2 : 1) : 0,
            detail: { tenths: Math.round(secs * 10), slips },
            title: !done ? t('সময় পেরিয়ে গেল', 'Out of time') : gap !== null && gap < 0 ? t('নিজের সেরা ভাঙলেন!', 'You beat your best!') : secs <= gold ? t('বিদ্যুৎ-গতি!', 'Lightning!') : t('পঁচিশটাই হল!', 'All twenty-five!'),
            text: !done ? t('দশ মিনিটেও শেষ হয়নি; আর এক বার চেষ্টা করুন।', 'Not finished in ten minutes; try once more.')
                : t('ঠিক সময়: ' + fmt(secs) + ' সেকেন্ড', 'Exact time: ' + secs.toFixed(1) + ' seconds') + (slips ? t(' (ভুল টোকায় ' + digits(slips * 2) + ' সেকেন্ড গেছে)', ' (' + slips * 2 + ' lost to wrong taps)') : '')
                    + (gap === null ? '' : gap < 0 ? t(' · আগের সেরার চেয়ে ' + fmt(-gap) + ' কম!', ' · ' + (-gap).toFixed(1) + ' under your best!') : gap < .05 ? t(' · ঠিক নিজের সেরার সমান!', ' · exactly your best!') : gap < 3 ? t(' · সেরার চেয়ে মাত্র ' + fmt(gap) + ' বেশি!', ' · only ' + gap.toFixed(1) + ' over your best!') : '')
                    + (secs > gold ? t(' · তিন তারা: ' + digits(gold) + ' সেকেন্ডে।', ' · three stars at ' + gold + ' seconds.') : ''),
            share: t('১ থেকে ২৫ টিপলাম ' + fmt(secs) + ' সেকেন্ডে ⏱', 'Tapped 1 to 25 in ' + secs.toFixed(1) + ' seconds ⏱'),
        }), 250);
    }

    const move = (dx, dy) => () => { const at = cells.indexOf(document.activeElement); if (at < 0) return false; const x = at % 5 + dx, y = Math.floor(at / 5) + dy; if (x >= 0 && x < 5 && y >= 0 && y < 5) cells[y * 5 + x].focus(); };
    ctx.keys({ ArrowLeft: move(-1, 0), ArrowRight: move(1, 0), ArrowUp: move(0, -1), ArrowDown: move(0, 1) });
    draw();
    return { redraw: draw };
};

hpArcade.mount('ek-theke-pochish', { init: play, short: play });
