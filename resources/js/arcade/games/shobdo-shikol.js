/* D494: শব্দ-শিকল (Word Chain), reworked after the play-test (D496): it was "find the tile that starts with X".
   Now it is the real parlour game: hand your partner a letter they cannot answer.
   The partner says a word; the player picks a word that begins with its last letter. Every tile shows the letter it
   hands over and how many words the partner still has for that letter in this chain (dots). The partner's bag is
   small (two words a letter in the first chain, then three, then four): hand over the same letter once more than
   the dots and the partner is stuck: a big bonus, seconds back, and a new, harder chain. A word that ends in a letter
   no word begins with (ড়, য়, ঙ, ণ, ং, ৎ) sticks the partner at once. So each turn is a choice: the long word for its
   points, or the short one that drains a letter. From the second chain some tiles do not fit at all (five seconds);
   from the third the dots are hidden and must be remembered.
   The words are the day's part of the checked chain list (database/arcade/shobdo-shikol.php). No word comes twice in
   a run; words seen in earlier runs come last. */

const LOOK = { ক: 'ফখ', খ: 'ক', ব: 'র', র: 'ব', ন: 'ণ', ণ: 'ন', শ: 'ষস', ষ: 'শস', স: 'শষ', দ: 'ধ', ধ: 'দ', ত: 'থ', থ: 'ত', জ: 'য', য: 'জ', প: 'ফ', ফ: 'প', চ: 'ছ', ছ: 'চ', ট: 'ঠ', ঠ: 'ট', ম: 'স', গ: 'ঘ', ঘ: 'গ', ই: 'ঈ', উ: 'ঊ', অ: 'আ', আ: 'অ' };

const game = (short) => function (stage, ctx) {
    const { t, el, digits } = ctx;
    const by = new Map(), all = [];
    const read = (src, dead) => Object.entries(src || {}).forEach(([first, list]) => {
        if (!by.has(first)) by.set(first, []);
        list.forEach((s) => { const [w, last, x] = s.split('|'); const rec = { w, first, last, plain: !x && !dead, dead: Boolean(dead), n: ctx.clusters(w).length }; all.push(rec); by.get(first).push(rec); });
    });
    read(ctx.data?.by, false); read(ctx.data?.dead, true);      // dead: ends in a letter no word begins with (the player's trump)
    const rnd = ctx.random();
    const seen = new Set(ctx.store.get('seen', []));
    const used = new Set();
    const FULL = short ? 50 : 60;

    ctx.css(`
        .ss { display: grid; gap: .5rem; margin-inline: auto; max-width: 26rem; }
        .ss-top { display: flex; align-items: center; gap: .6rem; font-weight: 800; }
        .ss-secs { min-width: 2.2ch; font-variant-numeric: tabular-nums; color: var(--color-peach); }
        .ss-bar { flex: 1; height: .6rem; overflow: hidden; border-radius: 999px; background: rgba(255,255,255,.18); }
        .ss-bar i { display: block; height: 100%; background: var(--color-peach); transform-origin: left; }
        .ss-bar.is-low i { background: var(--color-pink); }
        .ss-run { border-radius: 999px; background: var(--color-red); padding: .05rem .7rem; color: #fff; white-space: nowrap; }
        .ss-chain { display: flex; min-height: 2.1rem; align-items: center; justify-content: flex-end; gap: .2rem; overflow: hidden; white-space: nowrap; }
        .ss-chain span { flex: none; border: 1.5px solid var(--color-peach); border-radius: 999px; padding: 0 .6rem; font-family: var(--font-serif); font-weight: 700; color: var(--color-peach-light); }
        .ss-chain span.is-me { border-color: #fff; background: var(--color-red); color: #fff; }
        .ss-chain i { flex: none; width: .5rem; height: 2px; background: var(--color-peach); }
        .ss-now { border: 2px solid var(--color-peach); border-radius: 1.2rem; background: rgba(255,255,255,.06); padding: .4rem .4rem .6rem; text-align: center; }
        .ss-now.is-me { border-color: #fff; }
        .ss-now.is-stuck { border-color: #fff; background: var(--color-red); }
        .ss-who { font-size: .95rem; color: var(--color-peach-light); }
        .ss-now.is-stuck .ss-who { color: #fff; }
        .ss-word { font-family: var(--font-serif); font-size: 2.4rem; font-weight: 700; line-height: 1.45; }
        .ss-word b { color: var(--color-peach); }
        .ss-need { min-height: 1.5rem; font-weight: 700; }
        .ss-need b { display: inline-block; min-width: 1.8rem; border-radius: .5rem; background: var(--color-peach); padding: 0 .35rem; font-family: var(--font-serif); color: var(--color-navy); }
        .ss-opts { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; }
        .ss-opts .hp-arc-k { display: grid; min-height: 68px; align-content: center; gap: .1rem; padding: .2rem; font-size: 1.35rem; line-height: 1.25; }
        .ss-opts small { font-family: var(--font-sans); font-size: .82rem; font-weight: 700; letter-spacing: .08em; opacity: .85; }
        .ss-opts small b { font-family: var(--font-serif); font-size: 1rem; }
        .ss-opts small.is-lock { border-radius: 999px; background: var(--color-red); padding: 0 .5rem; color: #fff; opacity: 1; letter-spacing: 0; justify-self: center; }
        .ss-msg { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach); }
    `);

    let left = FULL, shownSecs = -1, score = 0, links = 0, now = null, lock = false, over = false, started = false, chain = [];
    let round = 1, corners = 0, inChain = 0, best = 0, longest = '', spent = {};          // spent: what the partner has used of each letter in this chain
    const secsEl = el('span', { class: 'ss-secs' }), barI = el('i'), bar = el('div', { class: 'ss-bar', 'aria-hidden': 'true' }, [barI]), runEl = el('span', { class: 'ss-run' });
    const chainEl = el('div', { class: 'ss-chain', 'aria-hidden': 'true' }), who = el('p', { class: 'ss-who' }), wordEl = el('p', { class: 'ss-word', lang: 'bn' }), need = el('p', { class: 'ss-need' });
    const nowEl = el('div', { class: 'ss-now' }, [who, wordEl, need]), opts = el('div', { class: 'ss-opts' }), msg = el('p', { class: 'ss-msg', role: 'status' });
    stage.append(el('div', { class: 'ss' }, [el('div', { class: 'ss-top' }, [secsEl, bar, runEl]), chainEl, nowEl, opts, msg]));
    const hit = ctx.milestones([100, 200, 400, 800]);
    const free = (list) => (list || []).filter((r) => !used.has(r.w));
    const fresh = (list) => { const a = rnd.shuffle(list); return [...a.filter((r) => !seen.has(r.w)), ...a.filter((r) => seen.has(r.w))]; };
    const bag = () => Math.min(4, round + 1);                                            // the partner's words a letter, this chain
    // a word the partner may say: unused, ends in a plain letter that still starts unused words for the player
    const sayable = (r) => r.plain && free(by.get(r.last)).filter((x) => !x.dead).length > 1;
    // how many more times the partner can answer this letter in this chain
    const stock = (letter) => Math.max(0, Math.min(bag(), free(by.get(letter)).filter(sayable).length) - (spent[letter] || 0));
    const showDots = () => round < 3;

    const hud = () => {
        const s = Math.max(0, Math.ceil(left));
        if (s !== shownSecs) { shownSecs = s; secsEl.textContent = digits(s); bar.classList.toggle('is-low', s <= 10); if (started && s <= 5 && s > 0) ctx.sound('tick'); }
        barI.style.transform = 'scaleX(' + Math.max(0, Math.min(1, left / FULL)) + ')';
        runEl.textContent = t('শিকল ' + digits(round), 'Chain ' + round) + (corners ? t(' · আটক ' + digits(corners), ' · stuck ' + corners) : '');
        ctx.score(score);
    };
    const drawChain = () => {
        const kids = [];
        chain.slice(-5, -1).forEach((c) => { kids.push(el('span', { class: c.me ? 'is-me' : '', text: c.w }), el('i')); });
        chainEl.replaceChildren(...kids);
    };
    const show = (rec, me) => {
        const cl = ctx.clusters(rec.w);
        nowEl.classList.remove('is-stuck');
        nowEl.classList.toggle('is-me', me);
        who.textContent = me ? t('আপনি বললেন', 'You said') : t('সঙ্গী বলল', 'Your partner said');
        wordEl.replaceChildren(...cl.map((c, i) => (i === cl.length - 1 ? el('b', { text: c }) : c)));
        if (!ctx.reduced) { wordEl.classList.remove('hp-arc-pop'); void wordEl.offsetWidth; wordEl.classList.add('hp-arc-pop'); }
    };
    const badge = (r) => {
        const n = stock(r.last);
        if (!showDots()) return el('small', {}, ['→ ', el('b', { text: r.last })]);
        if (!n) return el('small', { class: 'is-lock' }, ['→ ', el('b', { text: r.last }), t(' · আটকাবে!', ' · stuck!')]);
        return el('small', { 'aria-label': r.last + t(': সঙ্গীর আর ' + digits(n) + 'টা শব্দ', ': ' + n + ' words left') }, ['→ ', el('b', { text: r.last }), ' ' + '●'.repeat(n)]);
    };

    // the partner's word; `letter` null opens a new chain
    function partner(letter) {
        let list = letter ? free(by.get(letter)).filter(sayable) : [];
        if (!letter) list = free(all).filter(sayable);
        if (!list.length) { end(); return; }
        now = fresh(list)[0];
        if (letter) spent[letter] = (spent[letter] || 0) + 1;
        used.add(now.w); chain.push({ w: now.w, me: false });
        show(now, false); drawChain();
        need.replaceChildren(el('b', { text: now.last }), t(' দিয়ে শুরু, এমন শব্দ বাছুন', ' starts your word: pick one'));
        // the tiles: up to three words that fit, ending in different letters (one that goes on draining a letter already
        // begun, when there is one; now and then one that ends in a dead letter); from chain 2 on, one or two that do not fit
        const size = round < 3 ? 4 : 6, wrongN = round < 2 ? 0 : round < 3 ? 1 : 2;
        const right = fresh(free(by.get(now.last)));
        const picks = [];
        const take = (r) => { if (r && !picks.includes(r) && !picks.some((x) => x.last === r.last)) picks.push(r); };
        take(right.find((r) => !r.dead && (spent[r.last] || 0) > 0));
        if (rnd() < (round < 2 ? .22 : .3)) take(right.find((r) => r.dead));
        take([...right].filter((r) => !r.dead).sort((x, y) => y.n - x.n)[0]);
        right.filter((r) => !r.dead).forEach((r) => { if (picks.length < size - wrongN) take(r); });
        right.filter((r) => !r.dead).forEach((r) => { if (picks.length < 2 && !picks.includes(r)) picks.push(r); });
        const others = free(all).filter((r) => r.first !== now.last && !r.dead);
        const sly = round >= 3 ? rnd.shuffle(others.filter((r) => (LOOK[now.last] || '').includes(r.first) || r.first === now.first)) : [];
        const wrong = [...sly.slice(0, 2), ...rnd.shuffle(others)].filter((r, i, a) => a.indexOf(r) === i).slice(0, size - picks.length);
        opts.replaceChildren(...rnd.shuffle([...picks, ...wrong]).map((r) => el('button', { type: 'button', class: 'hp-arc-k', lang: 'bn', onclick: (e) => tap(r, e.currentTarget) }, [el('span', { text: r.w }), badge(r)])));
        ctx.announce(now.w + '. ' + now.last + t(' দিয়ে শুরু', ' starts the next'));
        lock = false;
    }
    function tap(rec, btn) {
        if (lock || over || btn.disabled) return;
        if (!started) { started = true; ctx.start(); }
        if (rec.first !== now.last) {
            left -= 5;
            btn.disabled = true; btn.classList.add('is-bad'); if (!ctx.reduced) btn.classList.add('hp-arc-shake');
            msg.textContent = t('"' + rec.w + '" শুরু ' + rec.first + ' দিয়ে; চাই ' + now.last + ' · −' + digits(5) + ' সেকেন্ড', '"' + rec.w + '" starts with ' + rec.first + '; ' + now.last + ' is needed · −5 seconds');
            ctx.sound('bad'); ctx.haptic(40); ctx.announce(msg.textContent); hud();
            return;
        }
        lock = true;
        const stuck = stock(rec.last) === 0;                 // read before the word is used up
        used.add(rec.w); chain.push({ w: rec.w, me: true });
        links++; inChain++; best = Math.max(best, inChain);
        if (rec.n > ctx.clusters(longest).length) longest = rec.w;
        score += rec.n;
        if (!short) left = Math.min(FULL, left + (round > 4 ? 0 : round > 2 ? 1 : 2));
        btn.classList.add('is-good');
        show(rec, true); drawChain();
        need.textContent = '';
        if (!stuck) {
            msg.textContent = '+' + digits(rec.n);
            ctx.sound('good'); ctx.haptic(12); hud(); hit(score);
            ctx.later(() => partner(rec.last), 420);
            return;
        }
        // the partner has no word for this letter: the chain is won
        const bonus = 10 + 5 * round;
        score += bonus; corners++;
        if (!short) left = Math.min(FULL, left + 6);
        nowEl.classList.add('is-stuck');
        who.textContent = t('সঙ্গী আটকে গেল!', 'Your partner is stuck!');
        need.replaceChildren(el('b', { text: rec.last }), rec.dead ? t(' দিয়ে কোনো শব্দ শুরু হয় না', ' begins no word') : t(' দিয়ে সঙ্গীর আর শব্দ নেই', ': no words left'));
        msg.textContent = '+' + digits(rec.n) + t(' · আটকানোর বোনাস +', ' · bonus +') + digits(bonus);
        ctx.sound('win'); ctx.haptic([15, 30, 15]); ctx.announce(who.textContent + ' ' + msg.textContent);
        round++; inChain = 0; spent = {};
        hud(); hit(score);
        ctx.later(() => {
            if (over) return;
            if (round === 2) ctx.toast(t('শিকল ২: সঙ্গীর ঝুলি বড় হল, আর বেমানান শব্দও মিশে আছে', 'Chain 2: a bigger bag, and some tiles do not fit'));
            else if (round === 3) ctx.toast(t('শিকল ৩: ফোঁটা আর দেখা যাবে না, মনে রাখুন', 'Chain 3: the dots are hidden now, remember them'));
            else ctx.toast(t('শিকল ' + digits(round), 'Chain ' + round));
            partner(null);
        }, 1300);
    }
    function end() {
        if (over) return;
        over = true;
        ctx.store.set('seen', [...new Set([...chain.map((c) => c.w), ...seen])].slice(0, 260));
        const marks = [40, 110, 220], stars = marks.filter((m) => score >= m).length, to = marks.find((m) => score < m);
        ctx.finish({
            score: short ? Math.min(100, score) : score, won: score > 0, stars, quality: Math.min(1, score / 220), detail: { links, corners, best },
            title: stars >= 3 ? t('শিকল-ওস্তাদ!', 'Chain master!') : corners ? t('সঙ্গীকে ' + digits(corners) + ' বার আটকালেন', 'You stuck your partner ' + corners + ' times') : links ? t(digits(links) + 'টা শব্দ জুড়লেন', links + ' words linked') : t('শিকল গড়া হল না', 'No chain this time'),
            text: (corners ? t('সবচেয়ে লম্বা টানা শিকল: আপনার ' + digits(best) + 'টা শব্দ।', 'Longest chain: ' + best + ' of your words.') : links ? t('সঙ্গীকে আটকাতে একই অক্ষর বারবার ধরিয়ে দিন: ফোঁটা ফুরোলেই সে আটকাবে।', 'To stick your partner, hand over the same letter until the dots run out.') : t('সঙ্গীর শব্দের শেষ অক্ষর দিয়ে শুরু, এমন শব্দ বাছুন।', 'Pick a word that starts with the last letter of your partner\'s.'))
                + (to && to - score <= 25 && score ? t(' আর ' + digits(to - score) + ' পয়েন্টে আরও একটা তারা!', ' ' + (to - score) + ' more points for another star!') : ''),
            share: t('শব্দ-শিকলে সঙ্গীকে ' + digits(corners) + ' বার আটকেছি', 'I stuck my partner ' + corners + ' times'),
            card: t(digits(corners) + ' বার আটক', corners + ' times stuck'),
        });
    }

    ctx.keys({ '*': (e) => { const b = /^[1-6]$/.test(e.key) && opts.children[e.key - 1]; if (!b) return false; b.click(); } });
    ctx.loop((dt) => { if (!started || over) return; left -= dt; hud(); if (left <= 0) end(); });
    if (!all.length) { msg.textContent = t('আজকের শব্দের ঝুলি পাওয়া গেল না।', 'Today\'s words did not arrive.'); return {}; }
    hud(); partner(null);
    return {};
};

hpArcade.mount('shobdo-shikol', { init: game(false), short: game(true) });
