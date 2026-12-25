/* D494: Missing Vowels: a well-known English saying has lost its vowels; put them back, gap by gap, in 75 seconds.
   Five big vowel keys, one thumb. The lit gap is the one being filled; a wrong vowel shakes and ends the streak
   (and, above Easy, takes seconds). The day's phrases come from the server in three lengths
   (database/arcade/missing-vowels.php); the shell's bags deal them, none twice until all have come. */

function play(stage, ctx, secs) {
    const { el } = ctx;
    const sets = ctx.data.sets.map((packed) => [...atob(packed)].reverse().join('').split(','));
    const bags = sets.map((set, i) => ctx.bag('p' + i, set.length));
    const hit = ctx.milestones([50, 100, 200, 300, 500]);
    const STARS = secs < 75 ? [30, 80, 140] : [50, 130, 230];
    const fine = { sohoj: 0, majhari: 2, kothin: 3 }[ctx.level] ?? 0;
    const joined = ctx.level === 'kothin';
    const VOWELS = 'aeiou';

    ctx.css(`
        .mvw { display: grid; grid-template-columns: minmax(0, 1fr); gap: .7rem; min-height: 27rem; align-content: space-between; }
        .mvw-top { display: grid; grid-template-columns: auto 1fr auto; align-items: center; gap: .6rem; font-weight: 800; }
        .mvw-time { min-width: 2.6rem; font-family: var(--font-display); font-size: 1.6rem; font-variant-numeric: tabular-nums; }
        .mvw-time.is-hit { color: var(--color-pink); }
        .mvw-bar { height: 1rem; overflow: hidden; border: 2px solid #fff; border-radius: 999px; background: var(--color-navy); }
        .mvw-bar i { display: block; height: 100%; background: var(--color-peach); transform-origin: 0 50%; transition: transform 1s linear; }
        .mvw-run { white-space: nowrap; border-radius: 999px; background: var(--color-peach-light); padding: .1rem .7rem; color: var(--color-navy); }
        .mvw-run.is-on { background: var(--color-red); color: #fff; }
        .mvw-card { display: grid; min-height: 11.5rem; align-content: center; gap: .5rem; border: 2px dashed var(--color-peach-deep); border-radius: 1.2rem; padding: .8rem .5rem; }
        .mvw-text { display: flex; flex-wrap: wrap; justify-content: center; gap: .55rem .9rem; }
        .mvw-text.is-run { gap: .55rem 0; }
        .mvw-word { display: flex; gap: 2px; }
        .mvw-text.is-run .mvw-word { display: contents; }
        .mvw-text span { display: grid; width: 1.35rem; height: 2.1rem; place-items: center; font-family: var(--font-display); font-size: 1.55rem; font-weight: 800; text-transform: uppercase; }
        .mvw-text.is-run span { margin: 0 1px; }
        .mvw-text .is-gap { border-bottom: 3px solid var(--color-sky-light); color: var(--color-peach); }
        .mvw-text .is-now { border-radius: .4rem .4rem 0 0; border-color: #fff; background: var(--color-red); }
        .mvw-text .is-in { border-color: var(--color-peach); }
        .mvw-msg { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach); }
        .mvw-keys { display: grid; grid-template-columns: repeat(5, 1fr); gap: .45rem; }
        .mvw-keys .hp-arc-k { min-width: 0; height: 4rem; border-radius: 50%; aspect-ratio: 1; height: auto; max-height: 4.6rem; justify-self: center; width: 100%; max-width: 4.6rem; background: var(--color-peach-light); font-family: var(--font-display); font-size: 1.9rem; font-weight: 800; }
        .mvw-keys .hp-arc-k:nth-child(even) { background: var(--color-peach); }
        .mvw-keys .hp-arc-k:active { transform: scale(.9); }
        .mvw-acts { display: flex; justify-content: center; }
        @media (prefers-reduced-motion: reduce) { .mvw-bar i { transition: none; } }
    `);

    let score = 0, done = 0, run = 0, bestRun = 0, wrong = 0, over = false, clock = null, lost = 0;
    let phrase = '', cells = [], at = 0, busy = false;

    const time = el('span', { class: 'mvw-time', role: 'timer', 'aria-label': 'Seconds left', text: secs });
    const fill = el('i');
    const streak = el('span', { class: 'mvw-run' });
    const text = el('p', { class: 'mvw-text' + (joined ? ' is-run' : ''), 'aria-live': 'polite' });
    const msg = el('p', { class: 'mvw-msg' });
    const keys = el('div', { class: 'mvw-keys', role: 'group', 'aria-label': 'Vowels' }, [...VOWELS].map((v) => el('button', { type: 'button', class: 'hp-arc-k', text: v.toUpperCase(), onclick: () => put(v) })));
    const show = el('button', { type: 'button', class: 'hp-arc-link', text: 'Show it', onclick: () => reveal() });
    stage.append(el('div', { class: 'mvw' }, [
        el('div', { class: 'mvw-top' }, [time, el('div', { class: 'mvw-bar' }, [fill]), streak]),
        el('div', { class: 'mvw-card' }, [text, msg]), keys, el('div', { class: 'mvw-acts' }, [show]),
    ]));

    function deal() {
        const set = done < 3 ? 0 : done < 8 ? 1 : done % 2 ? 1 : 2;      // short sayings first, then longer ones, then the longest among them
        phrase = sets[set][bags[set]()];
        at = 0; busy = false;
        cells = [];
        text.replaceChildren(...phrase.split(' ').map((word) => el('b', { class: 'mvw-word' }, [...word].map((c) => {
            const gap = VOWELS.includes(c), cell = el('span', { class: gap ? 'is-gap' : '', text: gap ? '' : c });
            if (gap) cells.push({ c, cell });
            return cell;
        }))));
        text.setAttribute('aria-label', phrase.replace(/[aeiou]/g, '-'));
        mark();
        if (done === 3) note('Longer sayings now'); else if (done === 8) note('The longest sayings now');
    }
    const note = (t) => { msg.textContent = t; };
    function mark() {
        cells.forEach((x, i) => x.cell.classList.toggle('is-now', i === at && !busy));
        streak.textContent = run > 1 ? run + ' in a row' : done + (done === 1 ? ' phrase' : ' phrases');
        streak.classList.toggle('is-on', run > 1);
    }
    function begin() {
        if (clock) return;
        ctx.start(); ctx.score(0);
        clock = ctx.timer(secs + 600, (now) => {
            const left = Math.max(0, now - 600 - lost);
            time.textContent = left;
            time.classList.remove('is-hit');
            fill.style.transform = 'scaleX(' + Math.max(0, (left - 1) / secs) + ')';
            if (left <= 0) end();
        }, end);
    }
    function put(v) {
        if (over || busy) return;
        begin();
        const x = cells[at];
        if (x.c !== v) {
            wrong++; run = 0;
            if (fine) { lost += fine; time.classList.add('is-hit'); time.textContent = Math.max(0, +time.textContent - fine); }
            ctx.sound('bad'); ctx.haptic(30);
            note(fine ? 'Not ' + v.toUpperCase() + ': ' + fine + ' seconds off' : 'Not ' + v.toUpperCase() + '. Try another vowel.');
            text.classList.remove('hp-arc-shake'); void text.offsetWidth; text.classList.add('hp-arc-shake');
            mark();
            if (+time.textContent <= 0) end();
            return;
        }
        x.cell.textContent = v;
        x.cell.classList.add('is-in');
        if (!ctx.reduced) { x.cell.classList.remove('hp-arc-pop'); void x.cell.offsetWidth; x.cell.classList.add('hp-arc-pop'); }
        at++; score++;
        ctx.sound('tap'); ctx.haptic(6);
        if (at < cells.length) { mark(); ctx.score(score); return; }
        done++; run++; bestRun = Math.max(bestRun, run);
        const gain = 5 + Math.min(10, (run - 1) * 2);
        score += gain;
        ctx.score(score);
        busy = true;
        mark();
        ctx.sound('good'); ctx.haptic(15);
        note('+' + gain + (run > 1 ? ' · ' + run + ' in a row!' : ''));
        ctx.announce(phrase);
        hit(score);
        ctx.later(() => { if (!over) deal(); }, 420);
    }
    function reveal() {
        if (over || busy) return;
        begin();
        busy = true; run = 0;
        cells.forEach((x) => { x.cell.textContent = x.c; });
        mark();
        note('No points for this one');
        ctx.announce(phrase);
        ctx.later(() => { if (!over) deal(); }, 900);
    }
    function end() {
        if (over) return;
        over = true;
        clock?.stop();
        cells.forEach((x) => { x.cell.textContent = x.c; });
        [...keys.children, show].forEach((b) => { b.disabled = true; });
        const stars = STARS.filter((s) => score >= s).length, to = STARS.find((s) => score < s);
        ctx.finish({
            score, won: score >= STARS[0], stars, quality: Math.min(1, score / STARS[2]), detail: { phrases: done, wrong, run: bestRun },
            title: stars === 3 ? 'Every vowel in its place!' : stars === 2 ? 'Well read!' : stars === 1 ? 'A good start' : 'Time is up',
            text: done + (done === 1 ? ' phrase' : ' phrases') + ' restored, ' + wrong + (wrong === 1 ? ' wrong vowel' : ' wrong vowels') + '.' + (to ? ' ' + (to - score) + ' more points for the next star.' : ''),
            share: done + ' sayings restored in ' + secs + ' seconds',
            card: done + ' sayings restored',
        });
    }

    ctx.keys(Object.fromEntries([...VOWELS].map((v) => [v, () => put(v)])));
    deal();
    note('The clock starts with your first vowel.');
    return {};
}

hpArcade.mount('missing-vowels', {
    init: (stage, ctx) => play(stage, ctx, 75),
    short: (stage, ctx) => play(stage, ctx, 50),
});
