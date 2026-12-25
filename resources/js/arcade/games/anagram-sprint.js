/* D494: Anagram Sprint: a minute to unscramble as many English words as you can.
   Tap the mixed letters in order (or type them): the word checks itself when the last letter lands. Any real word made
   of all the letters counts (the server sends each word with its anagram twins). The day's 150 words per level come
   from the server (database/arcade/anagram-sprint.php); the shell's bag deals them, none twice until all have come. */

const RUDE = /^(?:arse|crap|damn|dick|fart|hell|piss|slut|tits|turd|shit|fuck|cunt|cock|anus|rape|bitch|whore|penis|pussy|sperm|vagina|bastard)$/;

function play(stage, ctx, secs) {
    const { el } = ctx;
    const pool = [...atob(ctx.data.words)].reverse().join('').split(',').map((row) => row.split('|'));
    const next = ctx.bag('w' + ctx.level, pool.length);
    const chance = ctx.random();
    const hit = ctx.milestones([50, 100, 150, 200, 300]);
    // three stars took nine easy words at an unhurried pace: the marks at Easy and Medium are higher now; long words keep theirs
    const full = ctx.level === 'kothin' ? [30, 90, 160] : [40, 120, 220];
    const STARS = secs < 60 ? full.map((s) => Math.round(s * .7 / 5) * 5) : full;
    let dealtAt = 0, quick = null, longest = '';

    ctx.css(`
        .asp { display: grid; grid-template-columns: minmax(0, 1fr); gap: .8rem; min-height: 27rem; align-content: space-evenly; }
        .asp-top { display: grid; grid-template-columns: auto 1fr auto; align-items: center; gap: .6rem; font-weight: 800; }
        .asp-time { min-width: 2.6rem; font-family: var(--font-display); font-size: 1.6rem; font-variant-numeric: tabular-nums; }
        .asp-bar { height: 1rem; overflow: hidden; border: 2px solid #fff; border-radius: 999px; background: var(--color-navy); }
        .asp-bar i { display: block; height: 100%; background: var(--color-peach); transform-origin: 0 50%; transition: transform 1s linear; }
        .asp-bar.is-hot i { background: var(--color-red); }
        .asp-run { white-space: nowrap; border-radius: 999px; background: var(--color-peach-light); padding: .1rem .7rem; color: var(--color-navy); }
        .asp-run.is-on { background: var(--color-red); color: #fff; }
        .asp-msg { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach); }
        .asp-slots { display: flex; min-height: 3.4rem; align-items: center; justify-content: center; gap: .25rem; padding: 0; }
        .asp-slots span { display: grid; width: min(2.7rem, 10vw); height: 2.7rem; place-items: center; border-bottom: 4px solid var(--color-peach); font-family: var(--font-display); font-size: 1.9rem; font-weight: 800; text-transform: uppercase; color: #fff; }
        .asp-slots span.is-hint { color: var(--color-sky-light); }
        .asp-slots.is-good span { border-color: #fff; color: var(--color-peach); }
        .asp-tiles { display: flex; min-height: 8.6rem; flex-wrap: wrap; align-content: center; justify-content: center; gap: .5rem; border: 2px dashed var(--color-peach-deep); border-radius: 1.2rem; padding: .6rem .3rem; }
        .asp-tiles .hp-arc-k { width: 3.3rem; height: 3.3rem; min-width: 0; padding: 0; border-radius: 1rem; background: var(--color-peach-light); font-family: var(--font-display); font-size: 1.8rem; font-weight: 800; text-transform: uppercase; transform: rotate(var(--tilt, 0deg)); transition: transform .12s, opacity .12s; }
        .asp-tiles .hp-arc-k:nth-child(3n + 1) { --tilt: -3deg; }
        .asp-tiles .hp-arc-k:nth-child(3n) { --tilt: 2.5deg; background: var(--color-peach); }
        .asp-tiles .hp-arc-k:active { transform: scale(.9); }
        .asp-tiles .hp-arc-k.is-used { opacity: .18; transform: scale(.8); box-shadow: none; }
        .asp-acts { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: .5rem; }
        .asp-acts .hp-arc-k { min-height: 48px; }
        @media (prefers-reduced-motion: reduce) { .asp-bar i, .asp-tiles .hp-arc-k { transition: none; } }
    `);

    let score = 0, solved = 0, run = 0, bestRun = 0, left = secs, over = false, clock = null, hintAt = 0;
    let item = null, letters = [], picked = [], hinted = false, busy = false;

    const time = el('span', { class: 'asp-time', role: 'timer', 'aria-label': 'Seconds left' });
    const fill = el('i'), bar = el('div', { class: 'asp-bar' }, [fill]);
    const streak = el('span', { class: 'asp-run' });
    const msg = el('p', { class: 'asp-msg', 'aria-live': 'polite' });
    const slots = el('button', { type: 'button', class: 'asp-slots', 'aria-label': 'Your word. Tap to take back the last letter.', onclick: () => back() });
    const tiles = el('div', { class: 'asp-tiles', role: 'group', 'aria-label': 'Mixed letters' });
    const acts = el('div', { class: 'asp-acts' }, [
        el('button', { type: 'button', class: 'hp-arc-k is-soft', text: '⌫ Back', onclick: () => back() }),
        el('button', { type: 'button', class: 'hp-arc-k is-soft', text: 'Shuffle', onclick: () => { if (!over && item) { mixUp(); ctx.sound('tap'); draw(); } } }),
        el('button', { type: 'button', class: 'hp-arc-k is-soft', text: 'Skip', onclick: () => skip() }),
    ]);
    const board = el('div', { class: 'asp' }, [el('div', { class: 'asp-top' }, [time, bar, streak]), msg, slots, tiles, acts]);
    stage.append(board);

    function mixUp() {
        const word = item[0];
        for (let i = 0; i < 30; i++) {
            const mixed = chance.shuffle([...word]), s = mixed.join('');
            if (!item.includes(s) && !RUDE.test(s) && s !== letters.map((x) => x.c).join('')) { letters = mixed.map((c, id) => ({ c, id })); break; }
            if (i === 29) letters = [...word].reverse().map((c, id) => ({ c, id }));
        }
        picked = [];
    }
    function deal() {
        item = pool[next()];
        letters = []; hinted = false; busy = false;
        mixUp();
        hintAt = ctx.elapsed() + 8; dealtAt = ctx.elapsed();
        draw();
        ctx.announce('Letters: ' + letters.map((x) => x.c).join(' '));
    }
    function draw() {
        const word = item[0];
        slots.replaceChildren(...[...word].map((_, i) => el('span', { class: !picked[i] && i === 0 && hinted ? 'is-hint' : '', text: picked[i] ? picked[i].c : i === 0 && hinted ? word[0] : '' })));
        slots.classList.remove('is-good');
        tiles.replaceChildren(...letters.map((x) => el('button', { type: 'button', class: 'hp-arc-k' + (picked.includes(x) ? ' is-used' : ''), text: x.c, 'aria-label': x.c.toUpperCase(), disabled: picked.includes(x) || over, onclick: () => pick(x) })));
        streak.textContent = run > 1 ? run + ' in a row' : solved + (solved === 1 ? ' word' : ' words');
        streak.classList.toggle('is-on', run > 1);
    }
    function pick(x) {
        if (over || busy || picked.includes(x)) return;
        begin();
        picked.push(x);
        ctx.sound('tap'); ctx.haptic(6);
        draw();
        if (picked.length === letters.length) check();
    }
    function back() {
        if (over || busy || !picked.length) return;
        picked.pop();
        ctx.sound('tap');
        draw();
    }
    function check() {
        const made = picked.map((x) => x.c).join('');
        if (!item.includes(made)) {
            busy = true;
            ctx.sound('bad'); ctx.haptic(30);
            slots.classList.remove('hp-arc-shake'); void slots.offsetWidth; slots.classList.add('hp-arc-shake');
            msg.textContent = 'Not that one. Try another order.';
            // D507: no "ask for this word" here: every real word of these letters is accepted (the wide list), so a
            // refused order is a jumble, not a word the list lacks
            ctx.later(() => { busy = false; picked = []; if (!over) draw(); }, 320);
            return;
        }
        solved++;
        // a word whose first letter had to be shown scores its 10 points without the streak bonus, and the streak stands where it was
        if (!hinted) run++;
        bestRun = Math.max(bestRun, run);
        const took = clock ? ctx.elapsed() - dealtAt : 99;
        if (!hinted && clock && solved > 1 && (!quick || took < quick[1])) quick = [made, took];
        if (made.length > longest.length) longest = made;
        const double = left <= 15, gain = (10 + (hinted ? 0 : Math.min(10, (run - 1) * 2))) * (double ? 2 : 1);
        score += gain;
        ctx.score(score);
        busy = true;
        slots.classList.add('is-good', 'hp-arc-pop');
        ctx.sound('good'); ctx.haptic(15);
        msg.textContent = '+' + gain + (hinted ? ' · first letter shown: no streak bonus' : run > 2 ? ' · ' + run + ' in a row!' : double ? ' · double points' : '');
        hit(score);
        ctx.later(() => { slots.classList.remove('hp-arc-pop'); if (!over) deal(); }, 260);
    }
    function skip() {
        if (over || busy || !item) return;
        begin();
        busy = true; run = 0;
        picked = [...item[0]].map((c) => ({ c }));
        const word = item[0];
        slots.replaceChildren(...[...word].map((c) => el('span', { class: 'is-hint', text: c })));
        msg.textContent = 'It was ' + word.toUpperCase();
        ctx.sound('tap');
        ctx.later(() => { if (!over) deal(); }, 700);
    }
    function begin() {
        if (clock) return;
        ctx.start();
        hintAt = 8;
        clock = ctx.timer(secs, (now) => {
            left = now;
            time.textContent = now;
            fill.style.transform = 'scaleX(' + Math.max(0, (now - 1) / secs) + ')';
            if (now === 15) { bar.classList.add('is-hot'); ctx.toast('Last 15 seconds: double points!', 'is-good'); ctx.announce('Last 15 seconds: double points'); }
            if (item && !hinted && !busy && ctx.elapsed() >= hintAt && !picked.length) { hinted = true; msg.textContent = 'It starts with ' + item[0][0].toUpperCase(); draw(); }
        }, end);
    }
    function end() {
        if (over) return;
        over = true;
        const word = item ? item[0] : '';
        [...tiles.children, ...acts.children].forEach((b) => { b.disabled = true; });
        const stars = STARS.filter((s) => score >= s).length, to = STARS.find((s) => score < s);
        ctx.finish({
            score, won: score >= STARS[0], stars, quality: Math.min(1, score / STARS[2]), detail: { words: solved, run: bestRun },
            title: stars === 3 ? 'Lightning fingers!' : stars === 2 ? 'A fine sprint!' : stars === 1 ? 'Off the mark!' : 'Time is up',
            // the next star, said only as it is
            text: solved + (solved === 1 ? ' word' : ' words') + ' in ' + secs + ' seconds' + (bestRun > 1 ? ', best streak ' + bestRun : '') + '.' + (quick ? ' Quickest: ' + quick[0].toUpperCase() + ' in ' + (Math.round(quick[1] * 10) / 10) + ' seconds.' : '') + (word ? ' The last one was ' + word.toUpperCase() + '.' : '') + (to ? ' ' + (to - score) + (to - score === 1 ? ' more point' : ' more points') + ' for the next star.' : ''),
            share: solved + ' words unscrambled in ' + secs + ' seconds',
            card: solved + ' words in ' + secs + ' seconds',
        });
    }

    ctx.keys({
        Backspace: () => back(), Escape: () => { if (!busy) { picked = []; draw(); } }, ' ': () => { if (!over && item && !busy) { mixUp(); draw(); } },
        '*': (e) => {
            if (!item || !/^[a-zA-Z]$/.test(e.key)) return false;
            const x = letters.find((y) => y.c === e.key.toLowerCase() && !picked.includes(y));
            if (x) pick(x);
            return true;
        },
    });
    time.textContent = secs;
    ctx.score(0);
    deal();
    msg.textContent = 'The clock starts with your first letter.';
    return {};
}

hpArcade.mount('anagram-sprint', {
    init: (stage, ctx) => play(stage, ctx, 60),
    short: (stage, ctx) => play(stage, ctx, 45),
});
