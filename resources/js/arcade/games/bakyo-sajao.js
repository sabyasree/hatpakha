/* D494: বাক্য সাজাও (Sentence Order). The words of a sentence lie shuffled; tap them in order to build the line. The
   line checks itself when it is full: right → points (double on the first try); wrong → the words in the right place
   stay, the rest go back, three seconds are lost. Endless, against the clock; sentences grow from four words to
   seven (said on the page). The sentences are the day's part of the checked list (database/arcade/bakyo-sajao.php);
   none returns until the day's part is used up.

   D496: a correct Bengali order is never marked wrong. A sentence comes as its parts ("আমি|রোজ|স্কুলে যাই"): the parts
   before the closing one may stand in any order, the closing part stays last (App\Arcade\SentenceOrder). */

// How far a line is right: `lead` words from the left that are whole parts, `tail` when the closing part closes it.
const read = (parts, said) => {
    const rest = parts.slice(0, -1).sort((a, b) => b.length - a.length), last = parts[parts.length - 1], body = said.length - last.length;
    let lead = 0;
    for (;;) {
        const i = rest.findIndex((c) => c && lead + c.length <= body && c.every((w, k) => said[lead + k] === w));
        if (i < 0) break;
        lead += rest[i].length; rest[i] = null;
    }
    const tail = last.every((w, k) => said[body + k] === w);
    return { lead, tail, ok: tail && lead === body };
};

const game = (short) => function (stage, ctx) {
    const { t, el, digits } = ctx;
    const lists = (ctx.data?.lists || []).map((rows) => rows.map((s) => s.split('|').map((c) => c.split(' '))));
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
        .bs-q { color: var(--color-peach-light); }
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
    let words = [], parts = [], line = [], tiles = [], tries = 0;
    const secsEl = el('span', { class: 'bs-secs' }), barI = el('i'), bar = el('div', { class: 'bs-bar', 'aria-hidden': 'true' }, [barI]), nEl = el('span', { class: 'bs-n' });
    const lineEl = el('div', { class: 'bs-line', 'aria-label': t('আপনার বাক্য', 'Your sentence') }), tray = el('div', { class: 'bs-tray' }), msg = el('p', { class: 'bs-msg', role: 'status' });
    stage.append(el('div', { class: 'bs' }, [el('div', { class: 'bs-top' }, [secsEl, bar, nEl]), el('p', { class: 'bs-q', text: t('শব্দগুলো পরপর টিপে বাক্য সাজান · ক্রিয়াপদ শেষে', 'Tap the words in order · the verb comes last') }), lineEl, msg, tray]));
    const hit = ctx.milestones([100, 250, 500, 1000, 2000]);

    const hud = () => {
        const s = Math.max(0, Math.ceil(left));
        if (s !== shownSecs) { shownSecs = s; secsEl.textContent = digits(s); bar.classList.toggle('is-low', s <= 10); if (started && s <= 5 && s > 0) ctx.sound('tick'); }
        barI.style.transform = 'scaleX(' + Math.max(0, Math.min(1, left / FULL)) + ')';
        nEl.textContent = t('বাক্য ' + digits(done + 1), 'Sentence ' + (done + 1));
        ctx.score(score);
    };
    const draw = (right) => {
        lineEl.classList.toggle('is-right', Boolean(right));
        lineEl.replaceChildren(...line.map((tile, i) => (tile
            ? el('button', { type: 'button', class: 'hp-arc-k' + (tile.fixed ? ' is-fixed' : ''), lang: 'bn', text: tile.w, disabled: tile.fixed || Boolean(right), 'aria-label': tile.w + (tile.fixed ? t(' (ঠিক জায়গায়)', ' (in place)') : t(' (ফেরত নিন)', ' (take back)')), onclick: () => back(i) })
            : el('span', { class: 'bs-slot', 'aria-hidden': 'true', text: digits(i + 1) }))), el('span', { class: 'bs-end', text: '।' }));
        tiles.forEach((tile) => tile.btn.classList.toggle('is-used', tile.used));
    };

    function next() {
        if (over) return;
        const tier = done < 4 ? 0 : done < 9 ? 1 : 2;
        if (done === 3) ctx.toast(t('এবার শেষ কথাটাও আপনার', 'Now the last part is yours too'));
        if (done === 4) ctx.toast(t('এবার পাঁচ শব্দের বাক্য', 'Five-word sentences now'));
        if (done === 9) ctx.toast(t('এবার আরও লম্বা বাক্য', 'Longer sentences now'));
        parts = (lists[tier]?.length ? lists[tier] : lists[0])[bags[lists[tier]?.length ? tier : 0]()];
        words = parts.flat();
        tries = 0; lock = false;
        let order = rnd.shuffle(words.map((w, i) => i));
        if (read(parts, order.map((i) => words[i])).ok) order = [...order.slice(1), order[0]];      // never dealt already in order
        tiles = order.map((i) => ({ w: words[i], used: false, fixed: false, btn: null }));
        tiles.forEach((tile) => { tile.btn = el('button', { type: 'button', class: 'hp-arc-k' + (ctx.reduced ? '' : ' hp-arc-pop'), lang: 'bn', text: tile.w, onclick: () => place(tile) }); });
        line = words.map(() => null);
        if (done < 3) parts[parts.length - 1].forEach((w, k) => {      // the closing part is laid for the first three: it shows the rule
            const tile = tiles.find((x) => x.w === w && !x.used);
            tile.used = true; tile.fixed = true; line[words.length - parts[parts.length - 1].length + k] = tile;
        });
        tray.replaceChildren(...tiles.filter((tile) => !tile.fixed).map((tile) => tile.btn));
        msg.textContent = '';
        draw(); hud();
        ctx.announce(tiles.map((tile) => tile.w).join(', '));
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
        const got = read(parts, line.map((tile) => tile.w));
        if (got.ok) {
            words = line.map((tile) => tile.w);
            lock = true;
            const first = tries === 1, pts = words.length * 5 * (first ? 2 : 1);
            score += pts; done++; if (first) firsts++;
            if (!short) left = Math.min(FULL, left + (done > 30 ? 0 : (first ? 4 : 2) / (done > 14 ? 2 : 1)));
            draw(true);
            msg.textContent = '+' + digits(pts) + (first ? t(' · প্রথম চেষ্টাতেই!', ' · first try!') : '');
            ctx.sound('good'); ctx.haptic(15); ctx.announce(words.join(' ') + '। ' + msg.textContent); hud(); hit(score);
            ctx.later(next, short ? 650 : 900);
            return;
        }
        left -= 3;
        let kept = 0;
        const body = words.length - parts[parts.length - 1].length;
        line.forEach((tile, i) => { if (i < got.lead || (got.tail && i >= body)) { tile.fixed = true; kept++; } else if (!tile.fixed) { tile.used = false; line[i] = null; } });
        draw();
        if (!ctx.reduced) { lineEl.classList.remove('hp-arc-shake'); void lineEl.offsetWidth; lineEl.classList.add('hp-arc-shake'); }
        msg.textContent = t(digits(kept) + 'টা শব্দ ঠিক জায়গায় · −' + digits(3) + ' সেকেন্ড', kept + ' words in place · −3 seconds');
        ctx.sound('bad'); ctx.haptic(40); ctx.announce(msg.textContent); hud();
    }
    function end() {
        if (over) return;
        over = true;
        const marks = [150, 450, 1000], stars = marks.filter((m) => score >= m).length, to = marks.find((m) => score < m);
        ctx.finish({
            score, won: score > 0, stars, quality: Math.min(1, score / 1000), detail: { done, firsts },
            title: stars >= 3 ? t('বাক্যের কারিগর!', 'A builder of sentences!') : done ? t(digits(done) + 'টা বাক্য সাজালেন', done + ' sentences built') : t('এ বার হল না', 'Not this time'),
            // the sentence the clock cut off is shown too: nobody leaves wondering what it was
            text: (done ? t(digits(firsts) + 'টা প্রথম চেষ্টাতেই। ', firsts + ' on the first try. ') : '') + (lock ? '' : t('শেষ বাক্যটা ছিল: ' + words.join(' ') + '।', 'The last sentence was: ' + words.join(' ') + '.')) + (to && to - score <= 50 && score ? t(' আর ' + digits(to - score) + ' পয়েন্টে আরও একটা তারা!', ' ' + (to - score) + ' more points for another star!') : ''),
            share: t(digits(done) + 'টা বাক্য সাজিয়েছি', done + ' sentences built'),
            card: t(digits(done) + 'টা বাক্য', done + ' sentences'),
        });
    }

    ctx.keys({
        Backspace: () => { for (let i = line.length - 1; i >= 0; i--) if (line[i] && !line[i].fixed) { back(i); break; } },
        '*': (e) => { const b = /^[1-7]$/.test(e.key) && tray.children[e.key - 1]; if (!b) return false; b.click(); },
    });
    ctx.loop((dt) => { if (!started || over) return; left -= dt; hud(); if (left <= 0) end(); });
    if (!lists.length || !lists[0].length) { msg.textContent = t('আজকের বাক্য পাওয়া গেল না।', 'Today\'s sentences did not arrive.'); return {}; }
    next();
    return {};
};

hpArcade.mount('bakyo-sajao', { init: game(false), short: game(true), read });
