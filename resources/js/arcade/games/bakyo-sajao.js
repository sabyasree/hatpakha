/* D494: প্রবাদ সাজাও (Sentence Order). The words of a line lie shuffled; tap them in order to build it. The line checks
   itself when it is full: right → points (double on the first try); wrong → the words in the right place stay, the
   rest go back, three seconds are lost. Endless, against the clock.

   D500: the lines are well-known SAYINGS now (the checked list of প্রবাদ পূরণ; database/arcade/bakyo-sajao.php), with
   the meaning as the clue. A saying has one order because it is known by heart, so nobody is fined for a natural
   order of a free sentence any more. The run climbs from three words to seven and more; from the ninth saying one
   tile does not belong (a word of another saying) and is left over. A row: "the saying|its meaning". */

// How far a line is right: which places hold the right word, and whether all do.
const read = (words, said) => {
    const at = words.map((w, i) => said[i] === w);
    return { at, ok: at.every(Boolean) && said.length === words.length };
};

const game = (short) => function (stage, ctx) {
    const { t, el, digits } = ctx;
    const lists = (ctx.data?.lists || []).map((rows) => rows.map((s) => { const [line, meaning] = s.split('|'); return { words: line.split(' '), meaning: meaning || '' }; }));
    const bags = lists.map((list, i) => ctx.bag('s' + i, list.length));
    const rnd = ctx.random();
    const FULL = short ? 50 : 60;

    ctx.css(`
        .bs { display: grid; gap: .55rem; margin-inline: auto; max-width: 26rem; }
        .bs-top { display: flex; align-items: center; gap: .6rem; font-weight: 800; }
        .bs-secs { min-width: 2.2ch; font-variant-numeric: tabular-nums; color: var(--color-peach); }
        .bs-bar { flex: 1; height: .6rem; overflow: hidden; border-radius: 999px; background: rgba(255,255,255,.18); }
        .bs-bar i { display: block; height: 100%; background: var(--color-peach); transform-origin: left; }
        .bs-bar.is-low i { background: var(--color-pink); }
        .bs-n { color: var(--color-peach); }
        .bs-q { min-height: 3.1rem; font-size: 1.05rem; line-height: 1.45; color: var(--color-peach-light); }
        .bs-q b { color: var(--color-peach); }
        .bs-line { display: flex; min-height: 7.6rem; flex-wrap: wrap; align-content: flex-start; align-items: center; gap: .4rem; border: 2px solid var(--color-peach); border-radius: 1.2rem; background: rgba(255,255,255,.06); padding: .6rem; }
        .bs-line.is-right { border-color: #fff; background: var(--color-red); }
        .bs-slot { display: inline-flex; min-width: 3.2rem; height: 48px; align-items: center; justify-content: center; border: 2px dashed var(--color-peach); border-radius: .8rem; color: var(--color-peach); }
        .bs-line .hp-arc-k, .bs-tray .hp-arc-k { min-height: 48px; padding: 0 .7rem; font-size: 1.3rem; }
        .bs-line .hp-arc-k.is-fixed { background: var(--color-peach); box-shadow: none; }
        .bs-line.is-right .hp-arc-k { border-color: transparent; background: none; padding: 0 .1rem; color: #fff; box-shadow: none; }
        .bs-line .hp-arc-k[disabled] { opacity: 1; }
        .bs-end { font-family: var(--font-serif); font-size: 1.6rem; font-weight: 700; }
        .bs-tray { display: flex; min-height: 7.2rem; flex-wrap: wrap; align-content: flex-start; justify-content: center; gap: .5rem; }
        .bs-tray .hp-arc-k.is-used { visibility: hidden; }
        .bs-msg { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach); }
    `);

    let left = FULL, shownSecs = -1, score = 0, done = 0, firsts = 0, lock = false, over = false, started = false;
    let words = [], meaning = '', line = [], tiles = [], tries = 0, lastTier = -1;
    const secsEl = el('span', { class: 'bs-secs' }), barI = el('i'), bar = el('div', { class: 'bs-bar', 'aria-hidden': 'true' }, [barI]), nEl = el('span', { class: 'bs-n' });
    const clue = el('p', { class: 'bs-q' });
    const lineEl = el('div', { class: 'bs-line', 'aria-label': t('আপনার সাজানো প্রবাদ', 'Your line') }), tray = el('div', { class: 'bs-tray' }), msg = el('p', { class: 'bs-msg', role: 'status' });
    stage.append(el('div', { class: 'bs' }, [el('div', { class: 'bs-top' }, [secsEl, bar, nEl]), clue, lineEl, msg, tray]));
    const hit = ctx.milestones([100, 250, 500, 1000, 2000]);

    const hud = () => {
        const s = Math.max(0, Math.ceil(left));
        if (s !== shownSecs) { shownSecs = s; secsEl.textContent = digits(s); bar.classList.toggle('is-low', s <= 10); if (started && s <= 5 && s > 0) ctx.sound('tick'); }
        barI.style.transform = 'scaleX(' + Math.max(0, Math.min(1, left / FULL)) + ')';
        nEl.textContent = t('প্রবাদ ' + digits(done + 1), 'Saying ' + (done + 1));
        ctx.score(score);
    };
    const draw = (right) => {
        lineEl.classList.toggle('is-right', Boolean(right));
        lineEl.replaceChildren(...line.map((tile, i) => (tile
            ? el('button', { type: 'button', class: 'hp-arc-k' + (tile.fixed ? ' is-fixed' : ''), lang: 'bn', text: tile.w, disabled: tile.fixed || Boolean(right), 'aria-label': tile.w + (tile.fixed ? t(' (ঠিক জায়গায়)', ' (in place)') : t(' (ফেরত নিন)', ' (take back)')), onclick: () => back(i) })
            : el('span', { class: 'bs-slot', 'aria-hidden': 'true', text: digits(i + 1) }))), el('span', { class: 'bs-end', text: '।' }));
        tiles.forEach((tile) => tile.btn.classList.toggle('is-used', tile.used));
    };

    // which list the next saying comes from: three words, four, five or six; long ones join after the twelfth
    const tierOf = (n) => (n < 2 ? 0 : n < 6 ? 1 : n < 12 ? 2 : (n % 3 === 0 && lists[3]?.length ? 3 : 2));
    function next() {
        if (over) return;
        let tier = tierOf(done);
        if (!lists[tier]?.length) tier = lists.findIndex((l) => l.length);
        if (tier !== lastTier && lastTier >= 0 && done < 13) ctx.toast([0, t('এবার চার শব্দের প্রবাদ', 'Four words now'), t('এবার আরও লম্বা প্রবাদ', 'Longer sayings now'), t('এবার সবচেয়ে লম্বাগুলো', 'The longest ones now')][tier] || '');
        if (done === 8) ctx.toast(t('এবার একটা বাড়তি শব্দ মিশে আছে: সেটা বসাবেন না', 'One tile does not belong now: leave it out'));
        lastTier = tier;
        const row = lists[tier][bags[tier]()];
        words = row.words; meaning = row.meaning;
        tries = 0; lock = false;
        const all = words.slice();
        if (done >= 8) {      // a word of another saying, one this saying does not hold
            const pool = lists.flat().flatMap((r) => r.words).filter((w) => !words.includes(w));
            if (pool.length) all.push(pool[rnd.int(pool.length)]);
        }
        let order = rnd.shuffle(all.map((w, i) => i));
        if (read(words, order.slice(0, words.length).map((i) => all[i])).ok) order = [...order.slice(1), order[0]];      // never dealt already in order
        tiles = order.map((i) => ({ w: all[i], used: false, fixed: false, btn: null }));
        tiles.forEach((tile) => { tile.btn = el('button', { type: 'button', class: 'hp-arc-k' + (ctx.reduced ? '' : ' hp-arc-pop'), lang: 'bn', text: tile.w, onclick: () => place(tile) }); });
        line = words.map(() => null);
        tray.replaceChildren(...tiles.map((tile) => tile.btn));
        clue.replaceChildren(el('b', { text: t('মানে: ', 'Meaning: ') }), el('span', { lang: 'bn', text: meaning }));
        msg.textContent = all.length > words.length ? t('একটা শব্দ বাড়তি', 'One word is extra') : '';
        draw(); hud();
        ctx.announce(meaning + '. ' + tiles.map((tile) => tile.w).join(', '));
    }
    function place(tile) {
        if (lock || over || tile.used) return;
        if (!started) { started = true; ctx.start(); }
        const at = line.indexOf(null);
        if (at < 0) return;
        tile.used = true; line[at] = tile;
        ctx.sound('tap'); ctx.haptic(8);
        draw();
        if (!line.includes(null)) check();
    }
    function back(i) {
        const tile = line[i];
        if (lock || over || !tile || tile.fixed) return;
        tile.used = false; line[i] = null;
        ctx.sound('tap');
        draw();
    }
    function check() {
        tries++;
        const got = read(words, line.map((tile) => tile.w));
        if (got.ok) {
            lock = true;
            const first = tries === 1, pts = words.length * 5 * (first ? 2 : 1);
            score += pts; done++; if (first) firsts++;
            if (!short) left = Math.min(FULL, left + (done > 30 ? 0 : (first ? 4 : 2) / (done > 14 ? 2 : 1)));
            draw(true);
            msg.textContent = '+' + digits(pts) + (first ? t(' · প্রথম চেষ্টাতেই!', ' · first try!') : '');
            ctx.sound('good'); ctx.haptic(15); ctx.announce(words.join(' ') + '। ' + msg.textContent); hud(); hit(score);
            ctx.later(next, short ? 700 : 1000);
            return;
        }
        left -= 3;
        let kept = 0;
        line.forEach((tile, i) => { if (got.at[i]) { tile.fixed = true; kept++; } else { tile.used = false; line[i] = null; } });
        draw();
        if (!ctx.reduced) { lineEl.classList.remove('hp-arc-shake'); void lineEl.offsetWidth; lineEl.classList.add('hp-arc-shake'); }
        msg.textContent = t('প্রবাদটা এভাবে চলে না · ' + digits(kept) + 'টা শব্দ ঠিক জায়গায় · −' + digits(3) + ' সেকেন্ড', 'Not how the saying goes · ' + kept + ' in place · −3 seconds');
        ctx.sound('bad'); ctx.haptic(40); ctx.announce(msg.textContent); hud();
    }
    function end() {
        if (over) return;
        over = true;
        const marks = [150, 400, 900],   // D506: 700 fell on a fluent reader's first run
        stars = marks.filter((m) => score >= m).length, to = marks.find((m) => score < m);
        ctx.finish({
            score, won: score > 0, stars, quality: Math.min(1, score / 900), detail: { done, firsts },
            title: stars >= 3 ? t('প্রবাদের ভাণ্ডারি!', 'A keeper of sayings!') : done ? t(digits(done) + 'টা প্রবাদ সাজালেন', done + ' sayings built') : t('এবার হল না', 'Not this time'),
            // the sentence the clock cut off is shown too: nobody leaves wondering what it was
            text: (done ? t(digits(firsts) + 'টা প্রথম চেষ্টাতেই। ', firsts + ' on the first try. ') : '') + (lock ? '' : t('শেষ প্রবাদটা ছিল: ' + words.join(' ') + '।', 'The last saying was: ' + words.join(' ') + '.')) + (to && to - score <= 50 && score ? t(' আর ' + digits(to - score) + ' পয়েন্টে আরও একটা তারা!', ' ' + (to - score) + ' more points for another star!') : ''),
            share: t(digits(done) + 'টা প্রবাদ সাজিয়েছি', done + ' sayings built'),
            card: t(digits(done) + 'টা প্রবাদ', done + ' sayings'),
        });
    }

    ctx.keys({
        Backspace: () => { for (let i = line.length - 1; i >= 0; i--) if (line[i] && !line[i].fixed) { back(i); break; } },
        '*': (e) => { const b = /^[1-9]$/.test(e.key) && tray.children[e.key - 1]; if (!b) return false; b.click(); },
    });
    ctx.loop((dt) => { if (!started || over) return; left -= dt; hud(); if (left <= 0) end(); });
    if (!lists.length || !lists[0].length) { msg.textContent = t('আজকের প্রবাদ পাওয়া গেল না।', 'Today\'s sayings did not arrive.'); return {}; }
    next();
    return {};
};

hpArcade.mount('bakyo-sajao', { init: game(false), short: game(true), read });
