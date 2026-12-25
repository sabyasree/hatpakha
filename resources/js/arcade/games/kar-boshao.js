/* D494: কার বসাও (Add the Signs): a real word with a vowel sign (কার) taken off one অক্ষর; tap the অক্ষর that wears
   the right sign. Endless on three chances: a wrong choice or a word's clock running out takes one. The clock for a
   word starts at nine seconds and loses one every five words (down to four); from the 11th word one more choice;
   ten right in a row give a lost chance back. On the hard level a word may have two signs off.
   The words and, for each, the wrong signs that may be offered come from the server (database/arcade/kar-boshao.php):
   a sign that would spell another real word, or a second accepted form, is never offered.
   The অক্ষর are whole clusters; a sign is put on or taken off inside its cluster, never shown alone. */

const KAR = /[\u09BE-\u09CC]/;

const play = (stage, ctx, short) => {
    const { t, el, digits } = ctx;
    const rows = ctx.data?.words || [];
    const rnd = ctx.random();
    const next = ctx.bag('w-' + ctx.level, rows.length);
    const hit = ctx.milestones([100, 250, 500, 1000, 2000]);
    const HARD = ctx.level === 'kothin', base = ctx.level === 'sohoj' ? 3 : 4;

    ctx.css(`
        .kb { display: grid; gap: .7rem; }
        .kb-top { display: flex; align-items: center; gap: .6rem; font-weight: 800; }
        .kb-lives { letter-spacing: .12rem; color: var(--color-pink); white-space: nowrap; }
        .kb-clock { position: relative; flex: 1; height: .9rem; overflow: hidden; border: 2px solid #fff; border-radius: 999px; background: var(--color-navy); }
        .kb-clock i { position: absolute; inset: 0; transform-origin: left; background: var(--color-peach); }
        .kb-clock.is-low i { background: var(--color-red); }
        .kb-n { min-width: 3rem; text-align: end; color: var(--color-peach); font-variant-numeric: tabular-nums; }
        .kb-msg { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach-light); }
        .kb-word { display: flex; flex-wrap: wrap; min-height: 5rem; align-items: center; justify-content: center; gap: .3rem; }
        .kb-word span { display: flex; min-width: 3rem; height: 4rem; align-items: center; justify-content: center; border-radius: .8rem; padding: 0 .35rem; font-family: var(--font-serif); font-size: 2.1rem; font-weight: 700; line-height: 1; }
        .kb-word span.is-gap { position: relative; border: 3px dashed var(--color-peach); color: var(--color-peach); }
        .kb-word span.is-gap.is-now { border-color: #fff; background: var(--color-red); color: #fff; }
        .kb-word span.is-gap.is-now::after { content: '?'; position: absolute; top: -.55rem; right: -.45rem; display: flex; width: 1.4rem; height: 1.4rem; align-items: center; justify-content: center; border-radius: 999px; background: var(--color-peach); font-family: var(--font-sans); font-size: .9rem; color: var(--color-navy); }
        .kb-word span.is-set { border: 3px solid #fff; background: var(--color-sky-light); color: var(--color-navy); }
        .kb-word span.is-told { border: 3px solid #fff; background: var(--color-pink); color: var(--color-navy); }
        .kb-opts { display: grid; grid-template-columns: repeat(auto-fit, minmax(4.4rem, 1fr)); gap: .5rem; }
        .kb-opts .hp-arc-k { min-height: 4.4rem; font-size: 2rem; transition: transform .1s; }
        .kb-opts .hp-arc-k:active { transform: scale(.94); }
        .kb-opts .hp-arc-k.is-wrong { border-color: #fff; background: var(--color-pink); }
        .kb-last { min-height: 1.5rem; text-align: center; color: var(--color-peach-light); }
        .kb-last b { font-family: var(--font-serif); color: #fff; }
        @media (max-width: 350px) { .kb-word span { min-width: 2.5rem; height: 3.4rem; font-size: 1.7rem; } }
    `);

    let lives = 3, score = 0, done = 0, run = 0, bestRun = 0, over = false, started = false, busy = false, left = 0, full = 9;
    const MARKS = [10, 22, 36];      // words for one, two, three stars: the third asks for a long clean run, not a perfect one
    let word = '', tiles = [], gaps = [], now = 0, opts = [], lastMiss = '';

    const livesBox = el('span', { class: 'kb-lives' });
    const bar = el('i');
    const clock = el('div', { class: 'kb-clock', role: 'img' }, [bar]);
    const nBox = el('span', { class: 'kb-n' });
    const msg = el('p', { class: 'kb-msg', 'aria-live': 'polite' });
    const wordBox = el('div', { class: 'kb-word' });
    const optBox = el('div', { class: 'kb-opts', role: 'group', 'aria-label': t('কোন অক্ষরটা বসবে', 'Which one fits') });
    const last = el('p', { class: 'kb-last' });
    stage.append(el('div', { class: 'kb' }, [el('div', { class: 'kb-top' }, [livesBox, clock, nBox]), msg, wordBox, optBox, last]));

    const secsFor = () => (short ? 7 : Math.max(4, 9 - Math.floor(done / 5)));
    const hud = () => {
        livesBox.textContent = '●'.repeat(lives) + '○'.repeat(3 - lives);
        livesBox.setAttribute('aria-label', t('সুযোগ বাকি ' + digits(lives), lives + ' chances left'));
        bar.style.transform = 'scaleX(' + Math.max(0, Math.min(1, left / full)) + ')';
        clock.classList.toggle('is-low', started && left <= 2);
        nBox.textContent = short ? digits(Math.max(0, Math.ceil(shortLeft))) : t(digits(done) + 'টা', done + ' done');      // words done, said as such: a bare number read as a second score
    };
    let shortLeft = 50;
    function deal() {
        const row = rows[next()] || rows[0];
        word = row[0]; tiles = ctx.clusters(word);
        // which signs are off: one; on the hard level two where the word has them
        const spots = rnd.shuffle(row[1]).slice(0, HARD ? 2 : 1).sort((a, b) => a[0] - b[0]);
        gaps = spots.map(([at, wrong]) => ({ at, wrong: [...wrong], set: false, told: false }));
        now = 0; busy = false;
        full = left = secsFor() * (gaps.length > 1 ? 1.5 : 1);
        ask();
    }
    function ask() {
        const g = gaps[now], right = tiles[g.at], has = right.match(KAR)[0];
        const many = base + (done >= 10 && !short ? 1 : 0);
        // the wrong choices: from the likeliest signs first, a little mixed, so the same four do not always stand together
        const wrong = rnd.shuffle(g.wrong.slice(0, many + 1)).slice(0, many - 1);
        opts = rnd.shuffle([right, ...wrong.map((k) => right.replace(has, k))]);
        draw();
    }
    function draw(chosen) {
        wordBox.replaceChildren(...tiles.map((c, i) => {
            const gi = gaps.findIndex((g) => g.at === i), g = gaps[gi];
            if (!g) return el('span', { text: c });
            if (g.set || g.told) return el('span', { class: (g.told ? 'is-told' : 'is-set') + (g.fresh && !ctx.reduced ? ' hp-arc-pop' : ''), text: c });
            return el('span', { class: 'is-gap' + (gi === now ? ' is-now' : ''), text: c.replace(KAR, '') });
        }));
        gaps.forEach((g) => { g.fresh = false; });
        wordBox.setAttribute('aria-label', tiles.map((c, i) => (gaps.some((g) => g.at === i && !g.set && !g.told) ? c.replace(KAR, '') + t(' (কার নেই)', ' (sign missing)') : c)).join(' '));
        optBox.replaceChildren(...opts.map((o, i) => el('button', { type: 'button', class: 'hp-arc-k' + (chosen === i ? ' is-wrong' : chosen === undefined && !ctx.reduced ? ' hp-arc-pop' : ''), text: o, disabled: over || busy, onclick: () => choose(i) })));
    }
    function choose(i) {
        if (over || busy || opts[i] === undefined) return;
        if (!started) { started = true; ctx.start(); }
        const g = gaps[now];
        if (opts[i] === tiles[g.at]) {
            g.set = true; g.fresh = true;
            ctx.sound('good'); ctx.haptic(10);
            if (now < gaps.length - 1) { now++; return ask(); }
            run++; bestRun = Math.max(bestRun, run); done++;
            const gain = 10 * gaps.length + Math.max(0, Math.floor(left));
            score += gain;
            ctx.score(score); hit(score);
            let note = '';
            if (run % 10 === 0) {
                if (lives < 3) { lives++; note = t(' · একটা সুযোগ ফেরত!', ' · a chance back!'); }
                ctx.toast(t('নিখুঁত দশ!', 'A perfect ten!') + (note ? t(' একটা সুযোগ ফেরত', ' A chance back') : ''), 'is-good'); ctx.sound('win');
            }
            if (MARKS.includes(done)) ctx.toast('★'.repeat(MARKS.indexOf(done) + 1) + ' ' + t(digits(done) + 'টা শব্দ!', done + ' words!'), 'is-good');
            last.replaceChildren('✓ ', el('b', { text: word }), ' · +' + digits(gain) + note);
            ctx.announce(word);
            msg.textContent = done === 10 && !short ? t('এবার বাছাই একটা বেশি', 'One more choice from now') : done % 5 === 0 && secsFor() < 9 && secsFor() >= 4 && !short && done <= 25 ? t('এবার প্রতি শব্দে ' + digits(secsFor()) + ' সেকেন্ড', digits(secsFor()) + ' seconds a word now') : '';
            busy = true; draw(); hud();
            return ctx.later(deal, 380);
        }
        miss(i);
    }
    function miss(i) {
        lives--; run = 0; busy = true; lastMiss = word;
        gaps.forEach((g) => { if (!g.set) g.told = true; });
        ctx.sound('bad'); ctx.haptic(40);
        last.replaceChildren(i === undefined ? t('সময় শেষ। ', 'Out of time. ') : '', t('শব্দটা: ', 'The word: '), el('b', { text: word }));
        ctx.announce(t('শব্দটা ', 'The word is ') + word);
        wordBox.classList.remove('hp-arc-shake'); void wordBox.offsetWidth; wordBox.classList.add('hp-arc-shake');
        if (lives === 1) ctx.near(t('আর একটাই সুযোগ!', 'One chance left!'));
        draw(i); hud();
        if (lives <= 0) return ctx.later(end, 900);
        ctx.later(deal, 1100);
    }
    function end() {
        if (over) return;
        over = true; draw(); hud();
        msg.textContent = t('খেলা শেষ', 'Game over');
        const stars = MARKS.filter((m) => done >= m).length, to = stars < 3 ? MARKS[stars] - done : 0;
        ctx.finish({
            score, won: done >= 10, stars, detail: { words: done, run: bestRun },
            title: stars >= 3 ? t('কারের কারিগর!', 'Master of the signs!') : done >= 10 ? t('বেশ বসালেন!', 'Well placed!') : t('এ বার এই পর্যন্ত', 'That is it this time'),
            text: t(digits(done) + 'টা শব্দ পুরো করেছেন · টানা সবচেয়ে বেশি ' + digits(bestRun) + 'টা', done + ' words completed · best run ' + bestRun)
                + (lastMiss ? t(' · শেষ শব্দটা ছিল "' + lastMiss + '"', ' · the last word was "' + lastMiss + '"') : '')
                + (to ? t(' · আর ' + digits(to) + 'টায় ' + (stars ? 'আর একটা' : 'প্রথম') + ' তারা', ' · ' + to + ' more for the next star') : ''),
            share: t(digits(done) + 'টা শব্দে ঠিক কার বসিয়েছি', done + ' words given their right signs'),
            card: t(digits(done) + 'টা শব্দ পুরো করেছি', done + ' words completed'),
        });
    }

    ctx.loop((dt) => {
        if (!started || over || busy) return;
        left -= dt;
        if (short) { shortLeft -= dt; if (shortLeft <= 0) return end(); }
        if (left <= 0) return miss();
        hud();
    });
    ctx.keys({ '*': (e) => { if (/^[1-5]$/.test(e.key)) { choose(Number(e.key) - 1); return true; } return false; } });
    ctx.score(0);
    if (!rows.length) { msg.textContent = t('আজ শব্দ আনা গেল না। পাতাটা আবার খুলুন।', 'No words today. Please reload.'); return {}; }
    deal(); hud();
    msg.textContent = HARD ? t('লাল ঘরে কোন অক্ষর বসবে? দুটো ঘরও থাকতে পারে', 'Which one fits the red box? There may be two') : t('লাল ঘরে কোন অক্ষরটা বসবে?', 'Which one fits the red box?');
    return { redraw: () => { hud(); ctx.score(score); } };
};

hpArcade.mount('kar-boshao', {
    init: (stage, ctx) => play(stage, ctx, false),
    short: (stage, ctx) => play(stage, ctx, true),
});
