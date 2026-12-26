/* D494: বেশি না কম? (More or Less): the first thing is shown with its figure; is the second one more or less?
   An endless run with three lives over the day's slice of checked pairs (database/arcade/beshi-na-kom.php).
   It gets harder as it goes: far-apart figures (8 pairs), closer ones (to the 18th), then the closest by turns with
   a second question ("more than double, or less?"); a clock from the 11th answer, 12 seconds shrinking to 6.
   No thing comes twice in a run (D500). Five right in a row gives a lost life back. The headline names what is measured; the lower card asks what the
   buttons answer. A row: [category, first thing, its figure, second thing, its figure, is the second more?, (double?)]. */

function play(stage, ctx, brief) {
    const { t, el, digits } = ctx;
    const d = ctx.data || { c: [], p: [[], [], [], []] };
    /* D500: no thing twice in a run. The list has many pairs but few things (156), so a bag of pairs still showed the
       Danube three times in 17 questions. A pair is taken only if both its things are new to this run; among those,
       pairs this browser has not shown come first, then things that were not in the last run, and a subject other
       than the one just asked. */
    const rnd = ctx.random();
    const seen = new Set(ctx.store.get('seen', [])), lastRun = new Set(ctx.store.get('last', []));
    const things = new Set();
    let cats = [], spent = false;
    const pick = (k) => {
        const rows = (d.p[k] || []).filter((r) => !things.has(r[1]) && !things.has(r[3]));
        if (!rows.length) return null;
        const cost = (r) => (seen.has(r[1] + '|' + r[3]) ? 8 : 0) + (r[0] === cats[0] ? 3 : r[0] === cats[1] ? 1 : 0) + (lastRun.has(r[1]) ? 1 : 0) + (lastRun.has(r[3]) ? 1 : 0);
        const least = Math.min(...rows.map(cost)), best = rows.filter((r) => cost(r) === least);
        return best[rnd.int(best.length)];
    };
    const keep = () => { ctx.store.set('seen', [...seen].slice(-260)); ctx.store.set('last', [...things]); };
    const hit = ctx.milestones([10, 30, 60, 100, 150]);
    const LIVES = 3, LIMIT = brief ? 12 : Infinity;
    let n = 0, score = 0, lives = LIVES, run = 0, best = 0, cur = null, locked = true, clock = 0, left = 0, stopClock = null, nextId = 0;

    ctx.css(`
        .bk { display: grid; gap: .55rem; max-width: 30rem; margin-inline: auto; }
        .bk-top { display: flex; align-items: center; justify-content: space-between; gap: .5rem; min-height: 1.8rem; font-weight: 700; }
        .bk-lives { letter-spacing: .15rem; color: var(--color-pink); font-size: 1.2rem; }
        .bk-lives i { font-style: normal; opacity: .25; }
        .bk-tier { border: 1.5px solid var(--color-peach); border-radius: 999px; padding: .05rem .7rem; font-size: .85rem; color: var(--color-peach); }
        .bk-q { text-align: center; font-family: var(--font-display); font-size: 1.2rem; font-weight: 800; line-height: 1.3; color: var(--color-peach); }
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
        .bk-acts .hp-arc-k.is-long { font-size: 1.02rem; }
        .bk-why { min-height: 2.8rem; text-align: center; line-height: 1.4; }
        .bk-why b { color: var(--color-peach); }
    `);

    const livesBox = el('span', { class: 'bk-lives', role: 'img' });
    const tier = el('span', { class: 'bk-tier' });
    const q = el('p', { class: 'bk-q' });
    const cardA = el('div', { class: 'bk-card' }), cardB = el('div', { class: 'bk-card is-ask', 'aria-live': 'polite' });
    const bar = el('i'), time = el('div', { class: 'bk-time', 'aria-hidden': 'true' }, [bar]);
    const more = el('button', { type: 'button', class: 'hp-arc-k', onclick: () => answer(true) });
    const less = el('button', { type: 'button', class: 'hp-arc-k', onclick: () => answer(false) });
    const why = el('p', { class: 'bk-why', 'aria-live': 'polite' });
    const vs = el('p', { class: 'bk-vs' });
    stage.append(el('div', { class: 'bk' }, [el('div', { class: 'bk-top' }, [livesBox, tier]), q, cardA, vs, cardB, time, el('div', { class: 'bk-acts' }, [more, less]), why]));

    const fig = (text) => String(text).replace(/[0-9]+/g, (m) => digits(m));
    const drawLives = () => { livesBox.replaceChildren(...Array.from({ length: LIVES }, (_, i) => (i < lives ? '♥' : el('i', { text: '♥' })))); livesBox.setAttribute('aria-label', t('সুযোগ বাকি ' + digits(lives), lives + ' lives left')); };
    const tierOf = (k) => (k < 8 ? 0 : k < 18 ? 1 : 2);
    const TIERS = [t('সহজ জোড়া', 'Easy pairs'), t('মাঝারি জোড়া', 'Medium pairs'), t('কঠিন জোড়া', 'Hard pairs')];      // never "close": measured pairs are 10% or more apart

    function ask() {
        let k = tierOf(n);
        // late in a run the closest pairs take turns with the other question: more than double, or less?
        if (k === 2 && n % 2 === 1) k = 3;
        if (!d.p.some((tier) => tier.length)) { q.textContent = t('আজকের জোড়াগুলো এখনও তৈরি হয়নি।', 'Today\'s pairs are not ready yet.'); more.disabled = less.disabled = true; return; }
        // the tier of this place in the run first, then the nearest tier that still has a pair of two new things
        let row = null;
        for (const tryK of [k, ...[2, 1, 3, 0].filter((x) => x !== k)]) { row = pick(tryK); if (row) { k = tryK; break; } }
        if (!row) { spent = true; end(); return; }
        const twice = k === 3;
        things.add(row[1]); things.add(row[3]); seen.add(row[1] + '|' + row[3]); cats = [row[0], cats[0]];
        // which of the two is shown with its figure is chance (for "double?" it is always the smaller one)
        const flip = !twice && rnd.int(2) === 1;
        cur = { cat: d.c[row[0]], a: flip ? row[3] : row[1], fa: fig(flip ? row[4] : row[2]), b: flip ? row[1] : row[3], fb: fig(flip ? row[2] : row[4]), isMore: twice ? row[6] === 1 : (row[5] === 1) !== flip, twice, points: Math.min(3, k + 1) };
        if (n === 8 || n === 18) ctx.toast(n === 8 ? t('এবার ফারাক কম!', 'A smaller gap now!') : t('এবার কঠিন জোড়া: ৩ পয়েন্ট করে', 'Hard pairs now: 3 points each'), 'is-good');
        if (n === 10) ctx.toast(t('ঘড়ি চালু!', 'The clock is on!'), 'is-near');
        if (n === 19 && twice) ctx.toast(t('নতুন প্রশ্ন: দ্বিগুণের বেশি, না কম?', 'New question: more than double, or less?'), 'is-near');
        tier.textContent = (twice ? t('দ্বিগুণ?', 'Double?') : TIERS[k]) + ' · +' + digits(cur.points);
        q.textContent = cur.cat[0];
        cardA.replaceChildren(el('b', { text: cur.a }), el('span', { text: cur.fa }));
        cardB.className = 'bk-card is-ask' + (ctx.reduced ? '' : ' hp-arc-pop');
        cardB.replaceChildren(el('b', { text: cur.b }), el('span', { text: twice ? t('উপরেরটার দ্বিগুণের বেশি, না কম?', 'more than double that, or less?') : t('এর ' + cur.cat[1] + ' বেশি, না কম?', 'more or less?') }));
        vs.textContent = twice ? t('এর দ্বিগুণের চেয়ে…', 'Compared with double that…') : t('এর চেয়ে…', 'Compared with that…');
        more.replaceChildren('▲ ', twice ? t('দ্বিগুণের বেশি', 'More than double') : t('বেশি', 'More'));
        less.replaceChildren('▼ ', twice ? t('দ্বিগুণের কম', 'Less than double') : t('কম', 'Less'));
        more.classList.toggle('is-long', Boolean(twice)); less.classList.toggle('is-long', Boolean(twice));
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
        const isMore = cur.isMore, ok = saidMore !== null && saidMore === isMore;
        more.disabled = less.disabled = true;
        cardB.className = 'bk-card ' + (ok ? 'is-good' : 'is-bad hp-arc-shake');
        cardB.replaceChildren(el('b', { text: (ok ? '✓ ' : '✗ ') + cur.b }), el('span', { class: ctx.reduced ? '' : 'hp-arc-pop', text: cur.fb }));
        const line = cur.b + (cur.twice ? (isMore ? t(' দ্বিগুণের বেশি: ', ' is more than double: ') : t(' দ্বিগুণের কম: ', ' is less than double: ')) : (isMore ? t(' বেশি: ', ' is more: ') : t(' কম: ', ' is less: '))) + cur.fb + t(', আর ', ' against ') + cur.a + ' ' + cur.fa + t('।', '.');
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
        skip = null; keep();
        more.disabled = less.disabled = true;
        const mine = ctx.best(), bestScore = typeof mine === 'number' ? mine : mine?.score ?? null;
        const short = bestScore !== null && score < bestScore && bestScore - score <= 3;
        const stars = score >= 60 ? 3 : score >= 30 ? 2 : score >= 10 ? 1 : 0;
        const toStar = score < 10 ? 10 - score : score < 30 ? 30 - score : score < 60 ? 60 - score : 0;
        ctx.finish({
            score, won: spent || score >= 10, quality: Math.min(1, score / 60), stars, detail: { answers: n, run: best },
            title: spent ? t('আজকের সব জোড়া শেষ!', 'Every pair of the day!') : score >= 60 ? t('মাপজোখের ওস্তাদ!', 'A master of measures!') : score >= 10 ? t('বেশ আন্দাজ!', 'A good eye!') : t('আর একবার?', 'One more go?'),
            text: (spent ? t('আজকের সব জিনিস একবার করে দেখা হয়ে গেল। ', 'You have seen every thing of the day once. ') : '') + t(digits(n) + 'টা জোড়া, টানা সবচেয়ে বেশি ' + digits(best) + 'টা ঠিক', n + ' pairs, best run ' + best)
                + (short ? t(' · নিজের সেরা থেকে মাত্র ' + digits(bestScore - score) + ' পয়েন্ট দূরে!', ' · only ' + (bestScore - score) + ' short of your best!') : toStar && toStar <= 5 ? t(' · আর ' + digits(toStar) + ' পয়েন্টে পরের তারা', ' · ' + toStar + ' more for the next star') : ''),
            share: t(digits(n) + 'টা জোড়ায় ' + digits(score) + ' পয়েন্ট', score + ' points over ' + n + ' pairs'),
            card: t(digits(score) + ' পয়েন্ট', score + ' points'),
        });
    }

    ctx.keys({ ArrowUp: () => answer(true), ArrowDown: () => answer(false), Enter: () => skip?.(), ' ': () => skip?.() });
    ctx.on(stage, 'click', (e) => { if (locked && skip && !e.target.closest('button')) skip(); });
    drawLives();
    ask();
    if (ctx.test) stage.hp = { jump: (to) => { n = to; ask(); } };
    return {};
}

hpArcade.mount('beshi-na-kom', {
    init: (stage, ctx) => play(stage, ctx, false),
    short: (stage, ctx) => play(stage, ctx, true),    // পাঁচমিশালি: twelve pairs at most
});
