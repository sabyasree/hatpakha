/* D494: এক অক্ষর বদল (One Letter Change). Turn the start word into the target, one অক্ষর (a whole letter with its
   signs and conjuncts) at a time, every step a word of the checked list. Tap a letter of the word: the letters that
   make a real word in its place come up; pick one. Every puzzle was found by a search over the word graph on the
   server (database/arcade/ek-okkhor-bodol.php), so a way exists and its fewest steps are known; the same graph is
   built here from the words that have a neighbour, which is all a player can ever reach.
   "খেলা": a run of five ladders for points. "পথ": sixty numbered ladders a level, with stars. */

let graph = null;      // built once a page: { set, buckets, letters }
const build = (clusters, shared) => {
    if (graph) return graph;
    // the words travel once, with the first level's data: ctx.shared holds the day's data of every level in every mode
    const words = Object.values(shared || {}).map((d) => d && d.words).find(Boolean) || '';
    const letters = new Map(), buckets = new Map();
    words.split(' ').filter(Boolean).forEach((w) => {
        const cl = clusters(w);
        letters.set(w, cl);
        cl.forEach((c, i) => { const k = cl.map((x, j) => (j === i ? '*' : x)).join('|'); if (!buckets.has(k)) buckets.set(k, []); buckets.get(k).push(w); });
    });
    return (graph = { letters, buckets });
};

const game = (short) => function (stage, ctx) {
    const { t, el, digits } = ctx;
    const g = build(ctx.clusters, ctx.shared);
    const path = ctx.mode === 'path';
    const list = path ? [ctx.data] : ctx.data?.puzzles || [];
    const bag = path ? null : ctx.bag('p', list.length);
    const RUN = path ? 1 : 5;
    const at = (w, i) => (g.buckets.get(g.letters.get(w).map((x, j) => (j === i ? '*' : x)).join('|')) || []).filter((x) => x !== w);
    const near = (w) => g.letters.get(w).flatMap((c, i) => at(w, i));
    const far = (from) => { const d = new Map([[from, 0]]), q = [from]; for (let i = 0; i < q.length; i++) near(q[i]).forEach((n) => { if (!d.has(n)) { d.set(n, d.get(q[i]) + 1); q.push(n); } }); return d; };

    ctx.css(`
        .eo { display: grid; gap: .5rem; margin-inline: auto; max-width: 26rem; }
        .eo-top { display: flex; min-height: 1.7rem; align-items: center; justify-content: space-between; font-weight: 800; color: var(--color-peach); }
        .eo-clock { font-variant-numeric: tabular-nums; }
        .eo-goal { display: flex; align-items: center; justify-content: center; gap: .6rem; border: 2px solid var(--color-peach); border-radius: 1.2rem; background: rgba(255,255,255,.06); padding: .45rem; }
        .eo-goal small { font-size: 1rem; font-weight: 700; color: var(--color-peach-light); }
        .eo-t { display: flex; justify-content: center; gap: .3rem; }
        .eo-goal .eo-t span { display: inline-flex; min-width: 2.6rem; height: 2.6rem; align-items: center; justify-content: center; border-radius: .7rem; background: var(--color-peach); padding: 0 .2rem; font-family: var(--font-serif); font-size: 1.5rem; font-weight: 700; color: var(--color-navy); }
        .eo-rungs { display: flex; min-height: 2rem; flex-wrap: wrap; align-items: center; justify-content: center; gap: .15rem .35rem; font-family: var(--font-serif); font-size: 1.15rem; font-weight: 700; color: var(--color-peach-light); }
        .eo-rungs i { font-style: normal; color: var(--color-peach); }
        .eo-now .hp-arc-k { flex: 1 1 0; min-width: 44px; max-width: 4.4rem; min-height: 64px; padding: 0 .1rem; font-size: 1.9rem; }
        .eo-now .hp-arc-k.is-ok { border-color: var(--color-peach); box-shadow: inset 0 -6px 0 var(--color-peach), 2px 2px 0 rgba(0,0,0,.45); }
        .eo-now .hp-arc-k[disabled] { opacity: .55; }
        .eo-ask { min-height: 1.5rem; text-align: center; color: var(--color-peach-light); }
        .eo-tray { display: grid; min-height: 7.4rem; max-height: 13.2rem; grid-template-columns: repeat(5, 1fr); align-content: start; gap: .4rem; overflow-y: auto; padding: 2px 2px .3rem; overscroll-behavior: contain; }
        .eo-tray.is-long { border-bottom: 2px dashed var(--color-peach); }
        .eo-tray .hp-arc-k { min-height: 48px; padding: 0 .1rem; font-size: 1.45rem; background: var(--color-sky-tint); }
        @media (max-width: 350px) { .eo-tray { grid-template-columns: repeat(4, 1fr); } }
        .eo-acts { display: flex; justify-content: center; }
        .eo-msg { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach); }
    `);

    let no = 0, score = 0, solved = 0, best = 0, over = false, lock = false, started = false, clock = null;
    let p = null, word = '', moves = 0, rungs = [], pick = -1, dist = null, since = 0;
    const noEl = el('span'), movesEl = el('span'), clockEl = el('span', { class: 'eo-clock' });
    const goal = el('div', { class: 'eo-t', lang: 'bn' }), rungsEl = el('p', { class: 'eo-rungs', lang: 'bn' }), now = el('div', { class: 'eo-t eo-now', lang: 'bn' });
    const ask = el('p', { class: 'eo-ask' }), tray = el('div', { class: 'eo-tray' }), msg = el('p', { class: 'eo-msg', role: 'status' });
    const reset = el('button', { type: 'button', class: 'hp-arc-link', text: t('↺ গোড়া থেকে', '↺ Start over'), onclick: () => restart() });
    stage.append(el('div', { class: 'eo' }, [el('div', { class: 'eo-top' }, [noEl, clockEl, movesEl]), el('div', { class: 'eo-goal' }, [el('small', { text: t('লক্ষ্য', 'Target') }), goal]), rungsEl, now, ask, tray, el('div', { class: 'eo-acts' }, [reset]), msg]));

    const budget = () => p[2] + 2;
    const draw = () => {
        const cl = g.letters.get(word), want = g.letters.get(p[1]);
        noEl.textContent = path ? t('ধাপ ' + digits(ctx.stage), 'Stage ' + ctx.stage) : t('সিঁড়ি ' + digits(no) + ' / ' + digits(RUN), 'Ladder ' + no + ' / ' + RUN);
        movesEl.textContent = t('বদল ' + digits(moves) + ' / ' + digits(budget()), 'Changes ' + moves + ' / ' + budget());
        goal.replaceChildren(...want.map((c) => el('span', { text: c })));
        goal.setAttribute('aria-label', t('লক্ষ্য শব্দ ', 'Target word ') + p[1]);
        rungsEl.replaceChildren(...rungs.flatMap((w, i) => (i ? [el('i', { text: '→' }), w] : [w])));
        now.replaceChildren(...cl.map((c, i) => el('button', {
            type: 'button', class: 'hp-arc-k' + (c === want[i] ? ' is-ok' : ''), text: c, 'aria-pressed': String(i === pick), disabled: lock || !at(word, i).length,
            'aria-label': c + (c === want[i] ? t(' (লক্ষ্যের সঙ্গে মিলেছে)', ' (matches the target)') : ''), onclick: () => choose(i),
        })));
        if (pick < 0) { tray.replaceChildren(); ask.textContent = lock ? '' : t('যে অক্ষরটা বদলাবেন, তাতে টোকা দিন', 'Tap the letter you want to change'); return; }
        // every letter that makes a word here, in alphabet order: none is left out and none stands out (D496: the cut at
        // twelve hid real moves, and the one kept out of order gave the answer away). A long list scrolls in its box.
        const words = at(word, pick).sort((a, b) => (g.letters.get(a)[pick] < g.letters.get(b)[pick] ? -1 : 1));
        tray.scrollTop = 0;
        tray.classList.toggle('is-long', words.length > 15);
        ask.textContent = t('"' + cl[pick] + '"-এর জায়গায় কী বসবে?', 'What goes in place of "' + cl[pick] + '"?');
        tray.replaceChildren(...words.map((w) => el('button', { type: 'button', class: 'hp-arc-k' + (ctx.reduced ? '' : ' hp-arc-pop'), text: g.letters.get(w)[pick], 'aria-label': g.letters.get(w)[pick] + ': ' + w, onclick: () => change(w) })));
    };
    // a shortest way from the start to the target
    function way() {
        const out = [p[0]];
        while (out[out.length - 1] !== p[1]) out.push(near(out[out.length - 1]).find((n) => dist.get(n) === dist.get(out[out.length - 1]) - 1));
        return out;
    }
    function next() {
        if (over) return;
        if (no >= RUN) return end();
        no++;
        p = path ? list[0] : list[bag()];
        dist = far(p[1]);
        since = Date.now();
        lock = false;
        msg.textContent = '';
        restart(true);
        ctx.announce(p[0] + t(' থেকে ', ' to ') + p[1]);
    }
    function restart(quiet) {
        if (over || lock) return;
        word = p[0]; moves = 0; rungs = [p[0]]; pick = -1;
        if (!quiet) { ctx.sound('tap'); msg.textContent = ''; }
        draw();
    }
    function choose(i) {
        if (lock || over) return;
        pick = pick === i ? -1 : i;
        ctx.sound('tap'); ctx.haptic(6);
        draw();
    }
    function change(w) {
        if (lock || over) return;
        if (!started) { started = true; ctx.start(); since = Date.now(); if (short) clock = ctx.timer(55, (left) => { clockEl.textContent = digits(left); }, end); }
        word = w; moves++; rungs.push(w); pick = -1;
        ctx.haptic(10);
        if (w === p[1]) {
            lock = true; solved++;
            const extra = moves - p[2], stars = extra <= 0 ? 3 : extra === 1 ? 2 : 1;
            const pts = [10, 15, 20][stars - 1] + Math.max(0, 10 - Math.floor((Date.now() - since) / 4000));
            score += pts; best += stars === 3 ? 1 : 0;
            ctx.score(score);
            msg.textContent = '+' + digits(pts) + (stars === 3 ? t(' · সবচেয়ে কম ধাপে!', ' · in the fewest steps!') : t(' · সবচেয়ে ছোট পথ: ', ' · the shortest way: ') + way().join(' → '));
            ctx.sound('good'); ctx.announce(w + '. ' + msg.textContent);
            draw();
            if (path) return ctx.later(() => end(stars), 700);
            return ctx.later(next, stars === 3 ? 1100 : 2600);
        }
        if (moves >= budget()) {
            lock = true;
            ctx.sound('bad'); ctx.haptic(40);
            draw();
            if (path) return ctx.later(() => end(0), 600);
            // a way that was there, shown before the next ladder
            msg.textContent = t('বদল ফুরোল। একটা পথ ছিল: ', 'Out of changes. One way was: ') + way().join(' → ');
            ctx.announce(msg.textContent);
            return ctx.later(next, 3200);
        }
        ctx.sound('tap');
        draw();
    }
    function end(stars) {
        if (over) return;
        over = true;
        if (path) {
            return ctx.finish({
                score, won: stars > 0, stars, quality: stars / 3, detail: { moves, least: p[2] },
                title: stars === 3 ? t('সবচেয়ে কম ধাপে!', 'In the fewest steps!') : stars ? t('পৌঁছে গেছেন!', 'You got there!') : t('বদল ফুরিয়ে গেল', 'Out of changes'),
                text: stars === 3 ? t(digits(moves) + ' বদলে পৌঁছলেন: এর কমে হয় না।', moves + ' changes: it cannot be done in fewer.') : stars ? t(digits(moves) + ' বদলে পৌঁছলেন। সবচেয়ে ছোট পথ (' + digits(p[2]) + ' বদল): ' + way().join(' → '), moves + ' changes. The shortest way (' + p[2] + '): ' + way().join(' → ')) : t('পথ আছেই: ' + digits(p[2]) + ' বদলে হয়। আবার চেষ্টা করুন।', 'There is a way: ' + p[2] + ' changes do it. Try again.'),
                share: t('এক অক্ষর বদল, ধাপ ' + digits(ctx.stage), 'One Letter Change, stage ' + ctx.stage),
            });
        }
        const marks = [50, 90, 125], got = marks.filter((m) => score >= m).length, to = marks.find((m) => score < m);
        ctx.finish({
            score, won: solved >= Math.min(4, RUN), stars: got, quality: Math.min(1, score / 125), detail: { solved, best },
            title: got >= 3 ? t('শব্দ-সিঁড়ির ওস্তাদ!', 'A master of word ladders!') : solved ? t(digits(RUN) + 'টার মধ্যে ' + digits(solved) + 'টা সিঁড়ি', solved + ' of ' + RUN + ' ladders') : t('এ বার হল না', 'Not this time'),
            text: t(digits(best) + 'টা সবচেয়ে কম ধাপে।', best + ' in the fewest steps.') + (to && to - score <= 12 && score ? t(' আর ' + digits(to - score) + ' পয়েন্টে আরও একটা তারা!', ' ' + (to - score) + ' more points for another star!') : ''),
            share: t(digits(RUN) + 'টার মধ্যে ' + digits(solved) + 'টা শব্দ-সিঁড়ি', solved + ' of ' + RUN + ' word ladders'),
            card: t(digits(solved) + 'টা শব্দ-সিঁড়ি', solved + ' word ladders'),
        });
    }

    ctx.keys({ '*': (e) => { const b = /^[1-9]$/.test(e.key) && tray.children[e.key - 1]; if (!b) return false; b.click(); } });
    if (!g.letters.size || !list.length || !list[0]) { msg.textContent = t('আজকের ধাঁধা পাওয়া গেল না।', 'Today\'s puzzles did not arrive.'); return {}; }
    ctx.score(0);
    next();
    return {};
};

hpArcade.mount('ek-okkhor-bodol', { init: game(false), short: game(true) });
