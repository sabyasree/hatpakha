/* D494: বিপরীত জোড় (Opposites). A board of shuffled words: tap a word, then its opposite; the pair lifts off. Clear the
   board for a new one. Endless, against the clock: 60 seconds, 4 back for a cleared board, 3 lost on a wrong pair.
   The boards climb from three everyday pairs to six literary ones (said on the page). The pairs are the day's part
   of the checked list (database/arcade/biporit-jor.php); a pair does not return until the day's part is used up. */

// board number (from 1) → how many pairs of each list: [everyday, school, literary]
const plan = (b) => (b < 3 ? [3, 0, 0] : b < 5 ? [4, 0, 0] : b < 7 ? [2, 2, 0] : b < 9 ? [1, 4, 0] : b < 11 ? [0, 3, 2] : [0, 3, 3]);

// A pair that is one word with অ-, বি-, নি- or the like in front (পরিচিত–অপরিচিত, সক্রিয়–নিষ্ক্রিয়) is matched by eye, not
// by meaning (D496, the play-test): told by a long shared ending. A board holds one such pair at most, two when it has
// five pairs or more.
const twin = (p) => {
    const a = [...p[0]], b = [...p[1]];
    let n = 0;
    while (n < a.length && n < b.length && a[a.length - 1 - n] === b[b.length - 1 - n]) n++;
    return n >= 3 && n >= Math.min(a.length, b.length) - 2;
};

const game = (short) => function (stage, ctx) {
    const { t, el, digits } = ctx;
    const lists = ctx.data?.pairs || [];
    const bags = lists.map((list, i) => ctx.bag('t' + i, list.length));
    const rnd = ctx.random();
    const FULL = short ? 50 : 60;

    ctx.css(`
        .bj { display: grid; gap: .55rem; margin-inline: auto; max-width: 26rem; }
        .bj-top { display: flex; align-items: center; gap: .6rem; font-weight: 800; }
        .bj-secs { min-width: 2.2ch; font-variant-numeric: tabular-nums; color: var(--color-peach); }
        .bj-bar { flex: 1; height: .6rem; overflow: hidden; border-radius: 999px; background: rgba(255,255,255,.18); }
        .bj-bar i { display: block; height: 100%; background: var(--color-peach); transform-origin: left; }
        .bj-bar.is-low i { background: var(--color-pink); }
        .bj-run { border-radius: 999px; background: var(--color-red); padding: .05rem .7rem; color: #fff; }
        .bj-info { display: flex; justify-content: space-between; color: var(--color-peach-light); }
        .bj-info b { color: var(--color-peach); }
        .bj-board { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; }
        .bj-board .hp-arc-k { min-height: 58px; padding: 0 .2rem; font-size: 1.4rem; transition: opacity .25s, transform .25s; }
        .bj-board .hp-arc-k.is-gone { opacity: 0; transform: scale(.6); pointer-events: none; box-shadow: none; }
        .bj-msg { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach); }
    `);

    let left = FULL, shownSecs = -1, score = 0, pairs = 0, boards = 0, streak = 0, top = 0, picked = null, remaining = 0, lock = false, over = false, started = false, onBoard = [];
    const secsEl = el('span', { class: 'bj-secs' }), barI = el('i'), bar = el('div', { class: 'bj-bar', 'aria-hidden': 'true' }, [barI]), runEl = el('span', { class: 'bj-run', hidden: true });
    const info = el('p', { class: 'bj-info' }), board = el('div', { class: 'bj-board' }), msg = el('p', { class: 'bj-msg', role: 'status' });
    stage.append(el('div', { class: 'bj' }, [el('div', { class: 'bj-top' }, [secsEl, bar, runEl]), info, board, msg]));
    const hit = ctx.milestones([100, 250, 500, 1000, 2000]);
    const mult = () => (streak >= 10 ? 3 : streak >= 5 ? 2 : 1);

    const hud = () => {
        const s = Math.max(0, Math.ceil(left));
        if (s !== shownSecs) { shownSecs = s; secsEl.textContent = digits(s); bar.classList.toggle('is-low', s <= 10); if (started && s <= 5 && s > 0) ctx.sound('tick'); }
        barI.style.transform = 'scaleX(' + Math.max(0, Math.min(1, left / FULL)) + ')';
        runEl.hidden = streak < 2;
        runEl.textContent = t('টানা ' + digits(streak), streak + ' in a row') + (mult() > 1 ? ' ×' + digits(mult()) : '');
        info.replaceChildren(el('span', { text: t('উল্টো মানের শব্দ দুটোয় টোকা দিন', 'Tap a word, then its opposite') }), el('b', { text: t('ছক ' + digits(boards + 1), 'Board ' + (boards + 1)) }));
        ctx.score(score);
    };

    function deal() {
        const want = plan(boards + 1);
        onBoard = [];
        let twins = 0;
        const most = want.reduce((x, y) => x + y, 0) > 4 ? 2 : 1;
        want.forEach((n, tier) => {
            for (let i = 0; i < n && lists[tier]?.length; i++) {
                let p = lists[tier][bags[tier]()];
                for (let k = 0; k < 10 && twin(p) && twins >= most; k++) p = lists[tier][bags[tier]()];
                if (twin(p)) twins++;
                onBoard.push(p);
            }
        });
        remaining = onBoard.length; picked = null; lock = false;
        const tiles = rnd.shuffle(onBoard.flatMap((p, i) => [{ w: p[0], pair: i }, { w: p[1], pair: i }]));
        board.replaceChildren(...tiles.map((tile) => el('button', { type: 'button', class: 'hp-arc-k' + (ctx.reduced ? '' : ' hp-arc-pop'), lang: 'bn', text: tile.w, 'aria-pressed': 'false', onclick: (e) => tap(tile, e.currentTarget) })));
        if (boards === 2) ctx.toast(t('এবার চার জোড়া', 'Four pairs now'));
        if (boards === 4) ctx.toast(t('স্কুলের বইয়ের শব্দ আসছে', 'School-book words are coming'));
        if (boards === 6) ctx.toast(t('এবার পাঁচ জোড়া', 'Five pairs now'));
        if (boards === 8) ctx.toast(t('সাহিত্যের শব্দ আসছে', 'Literary words are coming'));
        if (boards === 10) ctx.toast(t('এবার ছ\'জোড়া!', 'Six pairs now!'));
        hud();
    }
    function tap(tile, btn) {
        if (lock || over || btn.classList.contains('is-gone')) return;
        if (!started) { started = true; ctx.start(); }
        if (!picked) { picked = { tile, btn }; btn.setAttribute('aria-pressed', 'true'); ctx.sound('tap'); ctx.haptic(8); return; }
        if (picked.btn === btn) { picked = null; btn.setAttribute('aria-pressed', 'false'); return; }
        const a = picked; picked = null;
        a.btn.setAttribute('aria-pressed', 'false');
        if (a.tile.pair === tile.pair) {
            streak++; top = Math.max(top, streak); pairs++; remaining--;
            const pts = 10 * mult();
            score += pts;
            onBoard[tile.pair] = null;
            [a.btn, btn].forEach((b) => { b.classList.remove('hp-arc-pop'); b.classList.add('is-good', 'is-gone'); b.disabled = true; });
            msg.textContent = a.tile.w + ' ↔ ' + tile.w + ' · +' + digits(pts);
            ctx.sound('good'); ctx.haptic(15); ctx.announce(msg.textContent); hit(score);
            if (!remaining) {
                boards++; lock = true;
                if (!short) left = Math.min(FULL, left + 4);
                ctx.later(deal, 380);
            }
        } else {
            left -= 3; streak = 0;
            [a.btn, btn].forEach((b) => { b.classList.remove('hp-arc-pop', 'hp-arc-shake'); void b.offsetWidth; if (!ctx.reduced) b.classList.add('hp-arc-shake'); });
            msg.textContent = t('এ দুটো জোড় নয় · −' + digits(3) + ' সেকেন্ড', 'Not a pair · −3 seconds');
            ctx.sound('bad'); ctx.haptic(40); ctx.announce(msg.textContent);
        }
        hud();
    }
    function end() {
        if (over) return;
        over = true;
        const marks = [150, 400, 800], stars = marks.filter((m) => score >= m).length, to = marks.find((m) => score < m);
        const missed = onBoard.filter(Boolean);
        ctx.finish({
            score, won: score > 0, stars, quality: Math.min(1, score / 800), detail: { pairs, boards, top },
            title: stars >= 3 ? t('বিপরীতের ওস্তাদ!', 'A master of opposites!') : pairs ? t(digits(pairs) + ' জোড়া মিলেছে', pairs + ' pairs matched') : t('এ বার হল না', 'Not this time'),
            text: (missed.length ? t('ছকে বাকি ছিল: ' + missed.map((p) => p[0] + ' ↔ ' + p[1]).join(', ') + '।', 'Left on the board: ' + missed.map((p) => p[0] + ' ↔ ' + p[1]).join(', ') + '.') : '')
                + (to && score ? t(' আর ' + digits(to - score) + ' পয়েন্টে ' + (stars === 2 ? 'তিন তারা' : stars === 1 ? 'দুই তারা' : 'প্রথম তারা') + '!', ' ' + (to - score) + ' more points for ' + (stars + 1) + ' star' + (stars ? 's' : '') + '!') : ''),
            share: t(digits(pairs) + ' জোড়া বিপরীত শব্দ মিলিয়েছি', pairs + ' pairs of opposites matched'),
            card: t(digits(pairs) + ' জোড়া বিপরীত শব্দ', pairs + ' pairs of opposites'),
        });
    }

    ctx.loop((dt) => { if (!started || over) return; left -= dt; hud(); if (left <= 0) end(); });
    if (!lists.length || !lists[0].length) { msg.textContent = t('আজকের শব্দ পাওয়া গেল না।', 'Today\'s words did not arrive.'); return {}; }
    deal();
    return {};
};

hpArcade.mount('biporit-jor', { init: game(false), short: game(true), twin });
