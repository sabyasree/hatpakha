/* D494: শব্দ-শিকল (Word Chain). The computer partner says a word; the player picks, from the tiles, a word that begins
   with its last letter; the partner answers that word, and so on: a chain against the clock. A longer word is worth
   more, so two right tiles are a choice. Endless: 60 seconds, 2 back for every link, 5 lost on a wrong one.
   The words are the day's part of the checked chain list, closed on the server so that the chain can always go on
   (database/arcade/shobdo-shikol.php). No word comes twice in a run; words seen in earlier runs come last. */

const LOOK = { ক: 'ফখ', খ: 'ক', ব: 'র', র: 'ব', ন: 'ণ', ণ: 'ন', শ: 'ষস', ষ: 'শস', স: 'শষ', দ: 'ধ', ধ: 'দ', ত: 'থ', থ: 'ত', জ: 'য', য: 'জ', প: 'ফ', ফ: 'প', চ: 'ছ', ছ: 'চ', ট: 'ঠ', ঠ: 'ট', ম: 'স', গ: 'ঘ', ঘ: 'গ', ই: 'ঈ', উ: 'ঊ', অ: 'আ', আ: 'অ' };

const game = (short) => function (stage, ctx) {
    const { t, el, digits } = ctx;
    const by = new Map(), all = [];
    Object.entries(ctx.data?.by || {}).forEach(([first, list]) => by.set(first, list.map((s) => { const [w, last, x] = s.split('|'); const rec = { w, first, last, plain: !x, n: ctx.clusters(w).length }; all.push(rec); return rec; })));
    const rnd = ctx.random();
    const seen = new Set(ctx.store.get('seen', []));
    const used = new Set();
    const FULL = short ? 50 : 60;

    ctx.css(`
        .ss { display: grid; gap: .55rem; margin-inline: auto; max-width: 26rem; }
        .ss-top { display: flex; align-items: center; gap: .6rem; font-weight: 800; }
        .ss-secs { min-width: 2.2ch; font-variant-numeric: tabular-nums; color: var(--color-peach); }
        .ss-bar { flex: 1; height: .6rem; overflow: hidden; border-radius: 999px; background: rgba(255,255,255,.18); }
        .ss-bar i { display: block; height: 100%; background: var(--color-peach); transform-origin: left; }
        .ss-bar.is-low i { background: var(--color-pink); }
        .ss-run { border-radius: 999px; background: var(--color-red); padding: .05rem .7rem; color: #fff; }
        .ss-chain { display: flex; min-height: 2.1rem; align-items: center; justify-content: flex-end; gap: .2rem; overflow: hidden; white-space: nowrap; }
        .ss-chain span { flex: none; border: 1.5px solid var(--color-peach); border-radius: 999px; padding: 0 .6rem; font-family: var(--font-serif); font-weight: 700; color: var(--color-peach-light); }
        .ss-chain span.is-me { border-color: #fff; background: var(--color-red); color: #fff; }
        .ss-chain i { flex: none; width: .5rem; height: 2px; background: var(--color-peach); }
        .ss-now { border: 2px solid var(--color-peach); border-radius: 1.2rem; background: rgba(255,255,255,.06); padding: .5rem .4rem .7rem; text-align: center; }
        .ss-now.is-me { border-color: #fff; }
        .ss-who { font-size: .95rem; color: var(--color-peach-light); }
        .ss-word { font-family: var(--font-serif); font-size: 2.6rem; font-weight: 700; line-height: 1.5; }
        .ss-word b { color: var(--color-peach); }
        .ss-need { min-height: 1.5rem; font-weight: 700; }
        .ss-need b { display: inline-block; min-width: 1.8rem; border-radius: .5rem; background: var(--color-peach); padding: 0 .35rem; font-family: var(--font-serif); color: var(--color-navy); }
        .ss-opts { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; }
        .ss-opts .hp-arc-k { min-height: 60px; padding: 0 .2rem; font-size: 1.4rem; }
        .ss-msg { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach); }
    `);

    let left = FULL, shownSecs = -1, score = 0, links = 0, streak = 0, top = 0, longest = '', now = null, lock = false, over = false, started = false, chain = [];
    const secsEl = el('span', { class: 'ss-secs' }), barI = el('i'), bar = el('div', { class: 'ss-bar', 'aria-hidden': 'true' }, [barI]), runEl = el('span', { class: 'ss-run', hidden: true });
    const chainEl = el('div', { class: 'ss-chain', 'aria-hidden': 'true' }), who = el('p', { class: 'ss-who' }), wordEl = el('p', { class: 'ss-word', lang: 'bn' }), need = el('p', { class: 'ss-need' });
    const nowEl = el('div', { class: 'ss-now' }, [who, wordEl, need]), opts = el('div', { class: 'ss-opts' }), msg = el('p', { class: 'ss-msg', role: 'status' });
    stage.append(el('div', { class: 'ss' }, [el('div', { class: 'ss-top' }, [secsEl, bar, runEl]), chainEl, nowEl, opts, msg]));
    const hit = ctx.milestones([100, 200, 400, 800]);
    const mult = () => (streak >= 10 ? 3 : streak >= 5 ? 2 : 1);
    const free = (list) => (list || []).filter((r) => !used.has(r.w));
    const fresh = (list) => { const a = rnd.shuffle(list); return [...a.filter((r) => !seen.has(r.w)), ...a.filter((r) => seen.has(r.w))]; };

    const hud = () => {
        const s = Math.max(0, Math.ceil(left));
        if (s !== shownSecs) { shownSecs = s; secsEl.textContent = digits(s); bar.classList.toggle('is-low', s <= 10); if (started && s <= 5 && s > 0) ctx.sound('tick'); }
        barI.style.transform = 'scaleX(' + Math.max(0, Math.min(1, left / FULL)) + ')';
        runEl.hidden = streak < 2;
        runEl.textContent = t('টানা ' + digits(streak), streak + ' in a row') + (mult() > 1 ? ' ×' + digits(mult()) : '');
        ctx.score(score);
    };
    const drawChain = () => {
        const kids = [];
        chain.slice(-5, -1).forEach((c) => { kids.push(el('span', { class: c.me ? 'is-me' : '', text: c.w }), el('i')); });
        chainEl.replaceChildren(...kids);
    };
    const show = (rec, me) => {
        const cl = ctx.clusters(rec.w);
        nowEl.classList.toggle('is-me', me);
        who.textContent = me ? t('আপনি বললেন', 'You said') : t('সঙ্গী বলল', 'Your partner said');
        wordEl.replaceChildren(...cl.map((c, i) => (i === cl.length - 1 && !me ? el('b', { text: c }) : c)));
        if (!ctx.reduced) { wordEl.classList.remove('hp-arc-pop'); void wordEl.offsetWidth; wordEl.classList.add('hp-arc-pop'); }
    };

    // the partner's word: unused, ending in a plain letter that still starts unused words
    function partner(letter) {
        const good = (r) => r.plain && free(by.get(r.last)).length > 1;
        let list = letter ? free(by.get(letter)).filter(good) : [];
        if (!list.length) { list = free(all).filter(good); if (letter && list.length) ctx.toast(t('নতুন শিকল শুরু', 'A new chain begins')); }
        if (!list.length) { end(); return; }
        now = fresh(list)[0];
        used.add(now.w); chain.push({ w: now.w, me: false });
        show(now, false); drawChain();
        need.replaceChildren(...(links < 12 ? [el('b', { text: now.last }), t(' দিয়ে শুরু, এমন শব্দ বাছুন', ' starts the next word: pick one')] : [t('শেষ অক্ষর দিয়ে শুরু, এমন শব্দ বাছুন', 'Pick a word that starts with its last letter')]));
        // the tiles: one or two right words (of different lengths when there are), the rest wrong
        const size = links < 6 ? 4 : 6, right = fresh(free(by.get(now.last)));
        const picks = right.slice(0, 1);
        const second = right.find((r) => r.n !== picks[0].n) || right[1];
        if (second && rnd() < .8) picks.push(second);
        const others = free(all).filter((r) => r.first !== now.last);
        const sly = links >= 18 ? rnd.shuffle(others.filter((r) => r.last === now.last || (LOOK[now.last] || '').includes(r.first) || r.first === now.first)) : [];
        const wrong = [...sly.slice(0, 3), ...rnd.shuffle(others)].filter((r, i, a) => a.indexOf(r) === i).slice(0, size - picks.length);
        opts.replaceChildren(...rnd.shuffle([...picks, ...wrong]).map((r) => el('button', { type: 'button', class: 'hp-arc-k', lang: 'bn', text: r.w, onclick: (e) => tap(r, e.currentTarget) })));
        ctx.announce(now.w + '. ' + (links < 12 ? now.last + t(' দিয়ে শুরু', ' starts the next') : ''));
        lock = false;
    }
    function tap(rec, btn) {
        if (lock || over || btn.disabled) return;
        if (!started) { started = true; ctx.start(); }
        if (rec.first !== now.last) {
            left -= 5; streak = 0;
            btn.disabled = true; btn.classList.add('is-bad'); if (!ctx.reduced) btn.classList.add('hp-arc-shake');
            msg.textContent = t('"' + rec.w + '" শুরু ' + rec.first + ' দিয়ে; চাই ' + now.last + ' · −' + digits(5) + ' সেকেন্ড', '"' + rec.w + '" starts with ' + rec.first + '; ' + now.last + ' is needed · −5 seconds');
            ctx.sound('bad'); ctx.haptic(40); ctx.announce(msg.textContent); hud();
            return;
        }
        lock = true;
        used.add(rec.w); chain.push({ w: rec.w, me: true });
        links++; streak++; top = Math.max(top, streak);
        if (rec.n > ctx.clusters(longest).length) longest = rec.w;
        const pts = rec.n * mult();
        score += pts;
        if (!short) left = Math.min(FULL, left + (links > 50 ? 0 : links > 30 ? 1 : 2));
        btn.classList.add('is-good');
        msg.textContent = '+' + digits(pts);
        show(rec, true); drawChain();
        need.textContent = '';
        ctx.sound('good'); ctx.haptic(12); hud(); hit(score);
        if (links === 6) ctx.toast(t('এবার ছ\'টা শব্দ থেকে বাছুন', 'Six words to pick from now'));
        if (links === 12) ctx.toast(t('শুরুর অক্ষর আর লেখা থাকবে না', 'The starting letter is no longer written out'));
        if (links === 18) ctx.toast(t('সাবধান: ধোঁকার শব্দ আসছে', 'Careful: tricky words are coming'));
        ctx.later(() => partner(rec.last), 420);
    }
    function end() {
        if (over) return;
        over = true;
        ctx.store.set('seen', [...new Set([...chain.map((c) => c.w), ...seen])].slice(0, 260));
        const marks = [60, 160, 320], stars = marks.filter((m) => score >= m).length, to = marks.find((m) => score < m);
        ctx.finish({
            score, won: score > 0, stars, quality: Math.min(1, score / 320), detail: { links, top },
            title: stars >= 3 ? t('শিকল-ওস্তাদ!', 'Chain master!') : links ? t(digits(links * 2 + 1) + ' শব্দের শিকল', 'A chain of ' + (links * 2 + 1) + ' words') : t('শিকল গড়া হল না', 'No chain this time'),
            text: (longest ? t('আপনার সবচেয়ে লম্বা শব্দ: ' + longest + '।', 'Your longest word: ' + longest + '.') : t('সঙ্গীর শব্দের শেষ অক্ষর দিয়ে শুরু, এমন শব্দ বাছুন।', 'Pick a word that starts with the last letter of your partner\'s.')) + (to && to - score <= 25 && score ? t(' আর ' + digits(to - score) + ' পয়েন্টে আরও একটা তারা!', ' ' + (to - score) + ' more points for another star!') : ''),
            share: t(digits(links * 2 + 1) + ' শব্দের শিকল গড়েছি', 'I built a chain of ' + (links * 2 + 1) + ' words'),
            card: t(digits(links * 2 + 1) + ' শব্দের শিকল', links * 2 + 1 + '-word chain'),
        });
    }

    ctx.keys({ '*': (e) => { const b = /^[1-6]$/.test(e.key) && opts.children[e.key - 1]; if (!b) return false; b.click(); } });
    ctx.loop((dt) => { if (!started || over) return; left -= dt; hud(); if (left <= 0) end(); });
    if (!all.length) { msg.textContent = t('আজকের শব্দের ঝুলি পাওয়া গেল না।', 'Today\'s words did not arrive.'); return {}; }
    hud(); partner(null);
    return {};
};

hpArcade.mount('shobdo-shikol', { init: game(false), short: game(true) });
