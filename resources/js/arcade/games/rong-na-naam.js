/* D494: রং না নাম? (Colour or Name): a colour's name is written in ink of another colour. Tap the colour of the INK,
   not the word you read. The clock is a bank of seconds: a right answer pays some in, a wrong one takes three out.
   Only colours of the logo palette, under the names people call them, and only ones nobody mixes up at a glance:
   লাল, নীল, কালো (the logo's dark navy) and, from medium on, গোলাপি. (Peach was dropped after the play-test: beside
   pink it could not be told apart.) "চিহ্ন দেখাও" adds a shape for each ink, for eyes that cannot tell the colours.
   The run changes as it goes (said on the page): word and ink mostly agree at first, then rarely; the answer
   buttons start to change places; then cards that ask for the WORD turn up among the rest. */

const play = (stage, ctx, short) => {
    const { t, el, digits } = ctx;
    const level = short ? 'majhari' : ctx.level || 'sohoj';
    const INKS = [['লাল', 'RED', '#CB1B32', '●'], ['নীল', 'BLUE', '#1A86C2', '▲'], ['কালো', 'BLACK', '#13212C', '■'], ['গোলাপি', 'PINK', '#F08D90', '◆']].slice(0, level === 'sohoj' ? 3 : 4);
    const k = INKS.length, pay = { sohoj: 1.7, majhari: 1.5, kothin: 1.3 }[level], flipFrom = level === 'kothin' ? 12 : 30, mixFrom = level === 'kothin' ? 0 : 18;
    const R = ctx.random();
    ctx.css(`
        .rn { display: grid; gap: .6rem; margin-inline: auto; width: min(100%, 24rem); }
        .rn-top { display: flex; align-items: center; gap: .6rem; font-weight: 700; }
        .rn-top b { min-width: 2.2rem; font-family: var(--font-display); font-size: 1.4rem; font-variant-numeric: tabular-nums; text-align: end; }
        .rn-bar { flex: 1; height: .9rem; overflow: hidden; border: 2px solid var(--color-paper); border-radius: 999px; }
        .rn-bar i { display: block; height: 100%; background: var(--color-peach); transform-origin: 0 50%; }
        .rn-bar.is-low i { background: var(--color-red); }
        .rn-streak { min-width: 3.4rem; font-family: var(--font-display); font-size: 1.5rem; color: var(--color-peach); }
        .rn-streak.is-up { animation: hp-arc-pop .2s ease-out; }
        .rn-mark { font-size: 1.5rem; line-height: 1; color: var(--color-navy); }
        .rn-opt { justify-self: center; min-height: 44px; border: 0; background: none; padding: 0 .8rem; font-weight: 700; color: var(--color-peach-light); text-decoration: underline; }
        .rn-card { display: grid; min-height: 11rem; align-content: center; justify-items: center; gap: .2rem; border: 3px solid var(--color-navy); border-radius: 1.2rem; background: var(--color-paper); box-shadow: 0 0 0 3px var(--color-paper); color: var(--color-navy); }
        .rn-card.is-word { border-style: dashed; background: var(--color-peach-light); }
        .rn-ask { border-radius: 999px; background: var(--color-navy); padding: .1rem .9rem; font-weight: 700; color: #fff; }
        .rn-card.is-word .rn-ask { background: var(--color-red); }
        .rn-word { font-family: var(--font-display); font-size: 4.2rem; font-weight: 800; line-height: 1.25; }
        .rn-card.is-new .rn-word { animation: hp-arc-pop .16s ease-out; }
        .rn-card.is-bad { animation: hp-arc-shake .25s; }
        .rn-keys { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; }
        .rn-keys.is-3 { grid-template-columns: repeat(3, 1fr); }
        .rn-keys .hp-arc-k { min-height: 64px; gap: .5rem; font-family: var(--font-display); font-size: 1.35rem; }
        .rn-keys.is-3 .hp-arc-k { min-width: 0; min-height: 76px; flex-direction: column; gap: .2rem; padding: .3rem .1rem; font-size: 1.2rem; }
        .rn-keys .hp-arc-k i { flex: none; width: 1.5rem; height: 1.5rem; border: 2px solid var(--color-navy); border-radius: 999px; }
        .rn-say { min-height: 1.5rem; text-align: center; color: var(--color-peach-light); }
        @media (prefers-reduced-motion: reduce) { .rn-card, .rn-word, .rn-streak { animation: none !important; } }
    `);

    const BANK = 20;
    let left = 15, score = 0, right = 0, streak = 0, best = 0, wrong = 0, started = false, over = false;
    let word = 0, ink = 0, askWord = false, order = [...Array(k).keys()];
    const hit = ctx.milestones([10, 25, 50, 100, 200, 400]);
    const bar = el('i'), barBox = el('div', { class: 'rn-bar', 'aria-hidden': 'true' }, [bar]), leftB = el('b'), streakB = el('span', { class: 'rn-streak' });
    const ask = el('span', { class: 'rn-ask' }), wordB = el('span', { class: 'rn-word' });
    const markB = el('span', { class: 'rn-mark', 'aria-hidden': 'true' });
    const card = el('div', { class: 'rn-card', 'aria-live': 'assertive' }, [ask, wordB, markB]);
    // shapes for the inks, for players who cannot tell the colours: the choice is kept
    let marks = Boolean(ctx.store.get('marks', 0));
    const optB = el('button', { type: 'button', class: 'rn-opt', onclick: () => { marks = !marks; ctx.store.set('marks', marks ? 1 : 0); show(); } });
    const keys = el('div', { class: 'rn-keys' + (k === 3 ? ' is-3' : ''), role: 'group', 'aria-label': t('উত্তর', 'Answers') });
    const say = el('p', { class: 'rn-say', text: t('লেখাটা নয়, কালির রংটা বলুন। প্রথম উত্তরেই ঘড়ি চলবে।', 'Say the colour of the ink, not the word. The clock starts with your first answer.') });
    stage.append(el('div', { class: 'rn' }, [el('p', { class: 'rn-top' }, [streakB, barBox, leftB]), card, keys, say, optB]));

    const paint = () => {
        bar.style.transform = `scaleX(${Math.max(0, Math.min(1, left / BANK))})`;
        barBox.classList.toggle('is-low', left <= 5);
        leftB.textContent = digits(Math.max(0, Math.ceil(left)));
        const was = streakB.textContent;
        streakB.textContent = streak >= 3 ? '×' + digits(streak) : '';
        if (streakB.textContent && streakB.textContent !== was) { streakB.classList.remove('is-up'); void streakB.offsetWidth; streakB.classList.add('is-up'); }
        ctx.score(score);
    };
    const deal = () => {
        const lastInk = ink, lastWord = word;
        // word and ink agree often at first (4 in 10 for the first eight), rarely later (1 in 6)
        do {
            ink = R.int(k);
            word = R() < (right < 8 ? .4 : .16) ? ink : (ink + 1 + R.int(k - 1)) % k;
        } while (ink === lastInk && word === lastWord);
        askWord = right >= flipFrom && word !== ink && R() < .28;
        if (right >= mixFrom && right > 0) order = R.shuffle(order);
        card.classList.toggle('is-word', askWord);
        card.classList.remove('is-new'); void card.offsetWidth; card.classList.add('is-new');
        show();
    };
    function show() {
        ask.textContent = askWord ? t('কী লেখা আছে?', 'What does it SAY?') : t('কালির রং কী?', 'What colour is the INK?');
        wordB.textContent = t(INKS[word][0], INKS[word][1]);
        wordB.style.color = INKS[ink][2];
        markB.textContent = marks ? INKS[ink][3] : '';
        optB.textContent = marks ? t('চিহ্ন লুকোন', 'Hide the shapes') : t('রং চিনতে অসুবিধা? চিহ্ন দেখাও', 'Hard to tell the colours? Show shapes');
        optB.setAttribute('aria-pressed', String(marks));
        keys.replaceChildren(...order.map((c) => el('button', { type: 'button', class: 'hp-arc-k', onclick: () => answer(c) }, [
            // easy: a swatch beside the name; from medium on, the name alone; with shapes on, the ink's shape too
            level === 'sohoj' ? el('i', { style: 'background:' + INKS[c][2], 'aria-hidden': 'true' }) : null, t(INKS[c][0], INKS[c][1]), marks ? el('span', { 'aria-hidden': 'true', text: ' ' + INKS[c][3] }) : null,
        ])));
    }

    function answer(c) {
        if (over) return false;
        if (!started) { started = true; ctx.start(); say.textContent = ''; }
        const ok = c === (askWord ? word : ink);
        if (ok) {
            right++; streak++; best = Math.max(best, streak);
            const gain = streak >= 25 ? 3 : streak >= 10 ? 2 : 1;
            score += gain; hit(score);
            left = Math.min(BANK, left + Math.max(.6, pay - right * .015));
            ctx.sound('tap'); ctx.haptic(8); say.textContent = '';
            if (streak === 10) ctx.toast(t('টানা ১০! এবার প্রতি উত্তরে ২ পয়েন্ট', '10 in a row! 2 points each now'), 'is-good');
            if (streak === 25) ctx.toast(t('টানা ২৫! এবার প্রতি উত্তরে ৩ পয়েন্ট', '25 in a row! 3 points each now'), 'is-good');
            if (right === 8) ctx.toast(t('এবার লেখা আর রং প্রায়ই আলাদা!', 'Word and ink rarely agree now!'));
            if (right === mixFrom && mixFrom) ctx.toast(t('এবার বোতামগুলো জায়গা বদলাবে!', 'The buttons change places now!'));
            if (right === flipFrom) ctx.toast(t('নজর রাখুন: কখনও কখনও "কী লেখা আছে?"', 'Watch out: sometimes it asks what it SAYS'));
        } else {
            wrong++; streak = 0; left -= 3;
            ctx.sound('bad'); ctx.haptic(35);
            card.classList.remove('is-bad'); void card.offsetWidth; card.classList.add('is-bad');
            say.textContent = askWord ? t('লেখা ছিল "' + INKS[word][0] + '": ৩ সেকেন্ড গেল।', 'It said "' + INKS[word][1] + '": 3 seconds lost.') : t('কালি ছিল ' + INKS[ink][0] + ': ৩ সেকেন্ড গেল।', 'The ink was ' + INKS[ink][1].toLowerCase() + ': 3 seconds lost.');
        }
        if (left <= 0) { paint(); end(); return true; }
        deal(); paint();
        return true;
    }

    function end() {
        if (over) return;
        over = true; left = 0; paint();
        const marks = [15, 40, 80], goal = marks.find((m) => m > score);
        ctx.finish({
            score, won: score >= 15, quality: Math.min(1, score / 80), stars: score >= 80 ? 3 : score >= 40 ? 2 : score >= 15 ? 1 : 0,
            detail: { right, wrong, streak: best },
            title: score >= 80 ? t('চোখকে ফাঁকি দেওয়া গেল না!', 'Nothing fools your eye!') : score >= 15 ? t('মাথা ঠান্ডা রেখেছেন!', 'A cool head!') : t('সময় ফুরিয়ে গেল', 'Time ran out'),
            text: t(digits(right) + 'টা ঠিক, ' + digits(wrong) + 'টা ভুল, টানা সবচেয়ে বেশি ' + digits(best) + 'টা।', right + ' right, ' + wrong + ' wrong, best run ' + best + '.') + (goal ? t(' আর ' + digits(goal - score) + ' পয়েন্টে ' + (goal === 15 ? 'প্রথম' : goal === 40 ? 'দ্বিতীয়' : 'তৃতীয়') + ' তারা।', ' ' + (goal - score) + ' more points for the ' + (goal === 15 ? 'first' : goal === 40 ? 'second' : 'third') + ' star.') : ''),
            share: t('রং না নাম? ' + digits(score) + ' পয়েন্ট, টানা ' + digits(best) + 'টা ঠিক', 'Colour or Name: ' + score + ' points, ' + best + ' right in a row'),
        });
    }

    ctx.loop((dt) => { if (!started || over) return; left -= dt; paint(); if (left <= 0) end(); });
    const map = {};
    for (let n = 0; n < k; n++) map[String(n + 1)] = () => answer(order[n]);
    ctx.keys(map);
    deal(); paint();
    return { redraw: paint };
};

hpArcade.mount('rong-na-naam', { init: (stage, ctx) => play(stage, ctx, false), short: (stage, ctx) => play(stage, ctx, true) });
