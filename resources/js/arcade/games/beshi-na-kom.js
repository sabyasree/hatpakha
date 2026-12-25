/* D494: বেশি না কম (More or Less): the first thing is shown with its figure; is the second one more or less?
   An endless run with three lives over the day's slice of checked pairs (database/arcade/beshi-na-kom.php).
   It gets harder as it goes: far-apart figures (8 pairs), closer ones (to the 18th), then the closest; a clock from
   the 11th answer, 12 seconds shrinking to 6. Five right in a row gives a lost life back. */

function play(stage, ctx, brief) {
    const { t, el, digits } = ctx;
    const d = ctx.data || { c: [], p: [[], [], []] };
    const bags = d.p.map((tier, i) => (tier.length ? ctx.bag('t' + i, tier.length) : null));
    const hit = ctx.milestones([10, 30, 60, 100, 150]);
    const LIVES = 3, LIMIT = brief ? 12 : Infinity;
    let n = 0, score = 0, lives = LIVES, run = 0, best = 0, cur = null, locked = true, clock = 0, left = 0, stopClock = null, nextId = 0;

    ctx.css(`
        .bk { display: grid; gap: .55rem; max-width: 30rem; margin-inline: auto; }
        .bk-top { display: flex; align-items: center; justify-content: space-between; gap: .5rem; min-height: 1.8rem; font-weight: 700; }
        .bk-lives { letter-spacing: .15rem; color: var(--color-pink); font-size: 1.2rem; }
        .bk-lives i { font-style: normal; opacity: .25; }
        .bk-tier { border: 1.5px solid var(--color-peach); border-radius: 999px; padding: .05rem .7rem; font-size: .85rem; color: var(--color-peach); }
        .bk-q { text-align: center; font-family: var(--font-display); font-size: 1.25rem; font-weight: 800; }
        .bk-card { display: grid; min-height: 5.6rem; place-content: center; gap: .1rem; border: 2px solid #fff; border-radius: 1.1rem; background: #fff; color: var(--color-navy); padding: .6rem .9rem; text-align: center; }
        .bk-card b { font-family: var(--font-serif); font-size: 1.5rem; line-height: 1.25; }
        .bk-card span { font-family: var(--font-display); font-size: 1.15rem; font-weight: 800; font-variant-numeric: tabular-nums; color: var(--color-red); }
        .bk-card.is-ask { background: var(--color-peach-light); }
        .bk-card.is-good { background: var(--color-sky-tint); }
        .bk-card.is-bad { background: var(--color-pink); }
        .bk-card.is-bad span { color: var(--color-navy); }
        .bk-vs { text-align: center; font-size: .9rem; color: var(--color-peach-light); }
        .bk-time { height: .45rem; overflow: hidden; border-radius: 999px; background: rgba(255,255,255,.2); visibility: hidden; }
        .bk-time.is-on { visibility: visible; }
        .bk-time i { display: block; height: 100%; width: 100%; transform-origin: left; background: var(--color-peach); }
        .bk-acts { display: grid; grid-template-columns: 1fr 1fr; gap: .6rem; }
        .bk-acts .hp-arc-k { min-height: 60px; font-size: 1.3rem; gap: .4rem; }
        .bk-why { min-height: 2.8rem; text-align: center; line-height: 1.4; }
        .bk-why b { color: var(--color-peach); }
    `);

    const livesBox = el('span', { class: 'bk-lives', role: 'img' });
    const tier = el('span', { class: 'bk-tier' });
    const q = el('p', { class: 'bk-q' });
    const cardA = el('div', { class: 'bk-card' }), cardB = el('div', { class: 'bk-card is-ask', 'aria-live': 'polite' });
    const bar = el('i'), time = el('div', { class: 'bk-time', 'aria-hidden': 'true' }, [bar]);
    const more = el('button', { type: 'button', class: 'hp-arc-k', onclick: () => answer(true) }, ['▲ ', t('বেশি', 'More')]);
    const less = el('button', { type: 'button', class: 'hp-arc-k', onclick: () => answer(false) }, ['▼ ', t('কম', 'Less')]);
    const why = el('p', { class: 'bk-why', 'aria-live': 'polite' });
    stage.append(el('div', { class: 'bk' }, [el('div', { class: 'bk-top' }, [livesBox, tier]), q, cardA, el('p', { class: 'bk-vs', text: t('এর চেয়ে…', 'Compared with that…') }), cardB, time, el('div', { class: 'bk-acts' }, [more, less]), why]));

    const fig = (cat, v) => (cat[2] ? t('প্রায় ', 'about ') : '') + digits(v.toLocaleString('en-IN')) + ' ' + cat[1];
    const drawLives = () => { livesBox.replaceChildren(...Array.from({ length: LIVES }, (_, i) => (i < lives ? '♥' : el('i', { text: '♥' })))); livesBox.setAttribute('aria-label', t('সুযোগ বাকি ' + digits(lives), lives + ' lives left')); };
    const tierOf = (k) => (k < 8 ? 0 : k < 18 ? 1 : 2);
    const TIERS = [t('সহজ জোড়া', 'Easy pairs'), t('কাছাকাছি', 'Closer'), t('খুব কাছাকাছি', 'Very close')];

    function ask() {
        let k = tierOf(n);
        while (k > 0 && !bags[k]) k--;
        if (!bags[k]) { q.textContent = t('আজকের জোড়াগুলো এখনও তৈরি হয়নি।', 'Today\'s pairs are not ready yet.'); more.disabled = less.disabled = true; return; }
        const row = d.p[k][bags[k]()];
        // which of the two is shown with its figure is chance
        const flip = ctx.random().int(2) === 1;
        cur = { cat: d.c[row[0]], a: flip ? row[3] : row[1], va: flip ? row[4] : row[2], b: flip ? row[1] : row[3], vb: flip ? row[2] : row[4], points: k + 1 };
        if (n === 8 || n === 18) ctx.toast(n === 8 ? t('এবার ফারাক কম!', 'Closer now!') : t('এবার খুব কাছাকাছি: ৩ পয়েন্ট করে', 'Very close now: 3 points each'), 'is-good');
        if (n === 10) ctx.toast(t('ঘড়ি চালু!', 'The clock is on!'), 'is-near');
        tier.textContent = TIERS[k] + ' · +' + digits(k + 1);
        q.textContent = cur.cat[0];
        cardA.replaceChildren(el('b', { text: cur.a }), el('span', { text: fig(cur.cat, cur.va) }));
        cardB.className = 'bk-card is-ask' + (ctx.reduced ? '' : ' hp-arc-pop');
        cardB.replaceChildren(el('b', { text: cur.b }), el('span', { text: t('বেশি, না কম?', 'more or less?') }));
        why.textContent = '';
        more.disabled = less.disabled = false;
        locked = false;
        // the clock: from the 11th answer, 12 seconds, a little less every five answers, never under 6
        stopClock?.(); stopClock = null;
        clock = n >= 10 ? Math.max(6, 12 - Math.floor((n - 10) / 5)) : 0;
        time.classList.toggle('is-on', clock > 0);
        if (clock) {
            left = clock; bar.style.transform = 'scaleX(1)';
            stopClock = ctx.loop((dt) => {
                if (locked) return;
                left -= dt; bar.style.transform = 'scaleX(' + Math.max(0, left / clock) + ')';
                if (left <= 0) answer(null);
            });
        }
    }

    function answer(saidMore) {
        if (locked || !cur) return;
        locked = true; ctx.start();
        stopClock?.(); stopClock = null;
        const isMore = cur.vb > cur.va, ok = saidMore !== null && saidMore === isMore;
        more.disabled = less.disabled = true;
        cardB.className = 'bk-card ' + (ok ? 'is-good' : 'is-bad hp-arc-shake');
        cardB.replaceChildren(el('b', { text: (ok ? '✓ ' : '✗ ') + cur.b }), el('span', { class: ctx.reduced ? '' : 'hp-arc-pop', text: fig(cur.cat, cur.vb) }));
        const line = cur.b + (isMore ? t(' বেশি: ', ' is more: ') : t(' কম: ', ' is less: ')) + fig(cur.cat, cur.vb) + t(', আর ', ' against ') + cur.a + ' ' + fig(cur.cat, cur.va) + t('।', '.');
        why.replaceChildren(el('b', { text: ok ? t('ঠিক! ', 'Right! ') : saidMore === null ? t('সময় শেষ। ', 'Out of time. ') : t('না। ', 'No. ') }), line);
        ctx.announce((ok ? t('ঠিক। ', 'Right. ') : t('ভুল। ', 'Wrong. ')) + line);
        n++;
        if (ok) {
            score += cur.points; run++; best = Math.max(best, run);
            ctx.score(score); hit(score);
            ctx.sound(run % 5 === 0 ? 'win' : 'good'); ctx.haptic(15);
            if (run % 5 === 0 && lives < LIVES) { lives++; drawLives(); ctx.toast(t('পরপর ' + digits(run) + 'টা ঠিক: একটা সুযোগ ফিরল ♥', run + ' in a row: a life back ♥'), 'is-good'); }
        } else {
            run = 0; lives--; drawLives();
            ctx.sound('bad'); ctx.haptic(40);
        }
        const over = lives <= 0 || n >= LIMIT;
        const go = () => { clearTimeout(nextId); if (over) end(); else ask(); };
        // a moment to read the figure; a tap or Enter moves on sooner
        nextId = ctx.later(go, ok ? 1500 : 2600);
        skip = go;
    }
    let skip = null;

    function end() {
        skip = null;
        const mine = ctx.best(), bestScore = typeof mine === 'number' ? mine : mine?.score ?? null;
        const short = bestScore !== null && score < bestScore && bestScore - score <= 3;
        const stars = score >= 60 ? 3 : score >= 30 ? 2 : score >= 10 ? 1 : 0;
        const toStar = score < 10 ? 10 - score : score < 30 ? 30 - score : score < 60 ? 60 - score : 0;
        ctx.finish({
            score, won: score >= 10, quality: Math.min(1, score / 60), stars, detail: { answers: n, run: best },
            title: score >= 60 ? t('মাপজোখের ওস্তাদ!', 'A master of measures!') : score >= 10 ? t('বেশ আন্দাজ!', 'A good eye!') : t('আর একবার?', 'One more go?'),
            text: t(digits(n) + 'টা জোড়া, টানা সবচেয়ে বেশি ' + digits(best) + 'টা ঠিক', n + ' pairs, best run ' + best)
                + (short ? t(' · নিজের সেরা থেকে মাত্র ' + digits(bestScore - score) + ' পয়েন্ট দূরে!', ' · only ' + (bestScore - score) + ' short of your best!') : toStar && toStar <= 5 ? t(' · আর ' + digits(toStar) + ' পয়েন্টে পরের তারা', ' · ' + toStar + ' more for the next star') : ''),
            share: t(digits(n) + 'টা জোড়ায় ' + digits(score) + ' পয়েন্ট', score + ' points over ' + n + ' pairs'),
            card: t(digits(score) + ' পয়েন্ট', score + ' points'),
        });
    }

    ctx.keys({ ArrowUp: () => answer(true), ArrowDown: () => answer(false), Enter: () => skip?.(), ' ': () => skip?.() });
    ctx.on(stage, 'click', (e) => { if (locked && skip && !e.target.closest('button')) skip(); });
    drawLives();
    ask();
    return {};
}

hpArcade.mount('beshi-na-kom', {
    init: (stage, ctx) => play(stage, ctx, false),
    short: (stage, ctx) => play(stage, ctx, true),    // পাঁচমিশালি: twelve pairs at most
});
