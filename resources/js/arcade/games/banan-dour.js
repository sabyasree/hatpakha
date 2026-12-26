/* D494: বানানের দৌড় (Spelling Sprint): sixty seconds; a word in two to four spellings, tap the right one.
   Right: 10 points and 2 more for each right answer in a row (up to 30); wrong: the right spelling is shown, three
   seconds go (five on the hard level) and the run starts again. Half-way one more spelling joins; the last fifteen
   seconds count double. A runner moves along the track with every right answer. The words are the day's slice of the
   checked বানান যাচাই list (database/arcade/banan-dour.php): right spelling, real common mistakes, the reason. */

const play = (stage, ctx, short) => {
    const { t, el, digits } = ctx;
    const rows = ctx.data?.words || [];
    const rnd = ctx.random();
    const next = ctx.bag('w-' + ctx.level, rows.length);
    // the spellings missed in the last run come back once, early in this one (D496: a reason to run again)
    const owed = (ctx.store.get('miss-' + ctx.level, []) || []).map((w) => rows.find((r) => r[0] === w)).filter(Boolean).slice(0, 3);
    const MARKS = [8, 16, 24];                          // right answers for one, two, three stars: a quick reader can reach the third
    const hit = ctx.milestones([100, 250, 500, 1000, 1500]);
    const FULL = short ? 45 : 60, HARD = ctx.level === 'kothin';
    const base = ctx.level === 'sohoj' ? 2 : ctx.level === 'majhari' ? 3 : 4;

    ctx.css(`
        .bd { display: grid; gap: .6rem; }
        .bd-top { display: flex; align-items: center; gap: .6rem; font-weight: 800; }
        .bd-clock { position: relative; flex: 1; height: .9rem; overflow: hidden; border: 2px solid #fff; border-radius: 999px; background: var(--color-navy); }
        .bd-clock i { position: absolute; inset: 0; transform-origin: left; background: var(--color-peach); }
        .bd-clock.is-last i { background: var(--color-red); }
        .bd-secs { min-width: 2rem; text-align: end; font-variant-numeric: tabular-nums; }
        .bd-run { min-width: 3.4rem; color: var(--color-peach); }
        .bd-track { position: relative; height: 2.1rem; border-bottom: 3px dashed var(--color-peach); }
        .bd-track b { position: absolute; bottom: -3px; width: 2px; height: 1.5rem; background: var(--color-peach); }
        .bd-track b::after { content: attr(data-n); position: absolute; top: -.2rem; left: 3px; border-radius: 0 .4rem .4rem 0; background: var(--color-peach); padding: 0 .3rem; font-size: .7rem; line-height: 1.3; color: var(--color-navy); }
        .bd-track i { position: absolute; bottom: 0; left: 0; width: 1.5rem; height: 1.5rem; margin-left: -.75rem; border: 2px solid #fff; border-radius: 999px; background: var(--color-red); transition: transform .25s ease-out; }
        .bd-track i::after { content: ''; position: absolute; inset: 20% 20% 20% 34%; background: #fff; clip-path: polygon(0 0, 100% 50%, 0 100%); }
        .bd-ask { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach-light); }
        .bd-ask.is-last { color: var(--color-pink); }
        .bd-opts { display: grid; gap: .55rem; }
        .bd-opts.is-4 { grid-template-columns: 1fr 1fr; }
        .bd-opts .hp-arc-k { min-height: 4.2rem; padding: .2rem .4rem; font-size: 1.75rem; overflow-wrap: anywhere; transition: transform .1s; }
        .bd-opts.is-4 .hp-arc-k { min-height: 5rem; font-size: 1.45rem; }
        .bd-opts .hp-arc-k.is-wide { font-size: 1.25rem; }
        .bd-opts .hp-arc-k:active { transform: scale(.96); }
        .bd-opts .hp-arc-k.is-right { border-color: #fff; background: var(--color-sky-light); }
        .bd-opts .hp-arc-k.is-right::after { content: ' ✓'; }
        .bd-opts .hp-arc-k.is-wrong { border-color: #fff; background: var(--color-pink); text-decoration: line-through; }
        .bd-note { min-height: 2.8rem; text-align: center; line-height: 1.35; color: var(--color-peach-light); }
        .bd-note b { font-family: var(--font-serif); color: #fff; }
        .bd-miss { display: grid; gap: .3rem; text-align: start; }
        .bd-miss li { border-inline-start: 3px solid var(--color-peach); padding-inline-start: .5rem; line-height: 1.35; }
        .bd-miss li b { font-family: var(--font-serif); font-size: 1.1rem; }
        @media (max-width: 350px) { .bd-opts .hp-arc-k { font-size: 1.5rem; } .bd-opts.is-4 .hp-arc-k { font-size: 1.2rem; } .bd-opts .hp-arc-k.is-wide { font-size: 1.02rem; } }
    `);

    let left = FULL, score = 0, right = 0, wrong = 0, run = 0, bestRun = 0, over = false, started = false, busy = false, row = null, opts = [], missed = [];
    const bar = el('i');
    const clock = el('div', { class: 'bd-clock', role: 'img' }, [bar]);
    const secs = el('span', { class: 'bd-secs' });
    const runBox = el('span', { class: 'bd-run' });
    const runner = el('i');
    const track = el('div', { class: 'bd-track', 'aria-hidden': 'true' }, MARKS.map((n, k) => el('b', { style: 'left:' + (n / 30 * 100) + '%', 'data-n': '★'.repeat(k + 1) })).concat(runner));
    const ask = el('p', { class: 'bd-ask' });
    const box = el('div', { class: 'bd-opts', role: 'group', 'aria-label': t('বানান', 'Spellings') });
    const note = el('div', { class: 'bd-note', 'aria-live': 'polite' });
    stage.append(el('div', { class: 'bd' }, [el('div', { class: 'bd-top' }, [runBox, clock, secs]), track, ask, box, note]));

    const many = () => Math.min(4, base + (!short && FULL - left >= FULL / 2 ? 1 : 0));
    const last = () => left <= 15;
    const hud = () => {
        bar.style.transform = 'scaleX(' + Math.max(0, Math.min(1, left / FULL)) + ')';
        clock.classList.toggle('is-last', last());
        secs.textContent = digits(Math.max(0, Math.ceil(left)));
        runBox.textContent = run > 1 ? t('টানা ', '×') + digits(run) : '';
        runner.style.transform = 'translateX(' + (Math.min(30, right) / 30 * track.clientWidth) + 'px)';
        ask.classList.toggle('is-last', started && last());
        ask.textContent = !started ? t('কোন বানানটা ঠিক? টোকা দিলেই ঘড়ি চলবে', 'Which spelling is right? The clock starts on your tap') : last() ? t('শেষ দৌড়: দ্বিগুণ পয়েন্ট!', 'Last dash: double points!') : t('কোন বানানটা ঠিক?', 'Which spelling is right?');
    };
    function deal() {
        const back = owed.length && (right + wrong) >= 2 && (right + wrong) % 2 === 0 ? owed.shift() : null;
        row = back || rows[next()] || rows[0];
        busy = false;
        if (back) ctx.toast(t('গত বারের ভুলটা আবার', 'One you missed last time'));
        // the list gives the commonest mistake first: with two spellings it is always that one, never a silly one
        opts = rnd.shuffle([row[0], ...row[1].slice(0, many() - 1)]);
        draw();
    }
    function draw(chosen) {
        box.className = 'bd-opts' + (opts.length === 4 ? ' is-4' : '');
        box.replaceChildren(...opts.map((w, i) => el('button', {
            type: 'button', disabled: over || busy, text: w, onclick: () => choose(i),
            class: 'hp-arc-k' + (ctx.clusters(w).length > (opts.length === 4 ? 4 : 6) ? ' is-wide' : '') + (chosen === undefined ? (ctx.reduced ? '' : ' hp-arc-pop') : w === row[0] ? ' is-right' : i === chosen ? ' is-wrong' : ''),
        })));
    }
    function choose(i) {
        if (over || busy || !opts[i]) return;
        if (!started) { started = true; ctx.start(); }
        if (opts[i] === row[0]) {
            run++; bestRun = Math.max(bestRun, run); right++;
            const gain = (10 + Math.min(20, (run - 1) * 2)) * (last() ? 2 : 1);
            score += gain;
            ctx.score(score); hit(score);
            ctx.sound('good'); ctx.haptic(10);
            if (MARKS.includes(right)) { ctx.toast('★'.repeat(MARKS.indexOf(right) + 1) + ' ' + t(digits(right) + 'টা ঠিক!', right + ' right!'), 'is-good'); ctx.sound('win'); }
            note.replaceChildren('✓ ', el('b', { text: row[0] }), ' · +' + digits(gain));
            hud();
            return deal();
        }
        wrong++; run = 0; busy = true;
        left -= HARD ? 5 : 3;
        missed.push(row);
        ctx.sound('bad'); ctx.haptic(40);
        note.replaceChildren(t('ঠিক বানান: ', 'Right: '), el('b', { text: row[0] }), el('br'), row[2] || '');
        ctx.announce(t('ভুল। ঠিক বানান ', 'Wrong. It is ') + row[0]);
        draw(i); hud();
        ctx.later(() => { if (!over) deal(); }, 1100);
    }
    function end() {
        if (over) return;
        over = true; left = 0; hud(); draw(-1);
        ask.textContent = t('সময় শেষ', 'Time is up');
        // what went wrong, with the reason: something to take away, and a reason to run again
        note.replaceChildren(missed.length ? el('ul', { class: 'bd-miss', 'aria-label': t('যে বানানগুলো ভুল হয়েছিল', 'The spellings you missed') }, [...new Set(missed)].slice(0, 6).map((r) => el('li', {}, [el('b', { text: r[0] }), r[2] ? ' · ' + r[2] : '']))) : t('একটাও ভুল হয়নি!', 'Not one mistake!'));
        const stars = MARKS.filter((m) => right >= m).length, to = stars < 3 ? MARKS[stars] - right : 0;
        ctx.store.set('miss-' + ctx.level, [...new Set(missed.map((r) => r[0]))].slice(0, 3));
        ctx.finish({
            score, won: right >= MARKS[0], stars, detail: { right, wrong, run: bestRun },
            title: stars >= 3 ? t('বানানে পাকা হাত!', 'A sure hand at spelling!') : stars ? t('ভালো দৌড়!', 'A good run!') : t('সময় শেষ', 'Time is up'),
            text: t(digits(right) + 'টা ঠিক, ' + digits(wrong) + 'টা ভুল · টানা সবচেয়ে বেশি ' + digits(bestRun) + 'টা', right + ' right, ' + wrong + ' wrong · best run ' + bestRun)
                + (to ? t(' · আর ' + digits(to) + 'টা ঠিক হলে ' + (stars ? 'আর একটা' : 'প্রথম') + ' তারা', ' · ' + to + ' more for the next star') : '')
                + (missed.length ? t(' · ভুল হওয়া বানান পরের দৌড়ে একবার ফিরে আসবে', ' · the ones you missed come back once next run') : ''),
            share: t('এক মিনিটে ' + digits(right) + 'টা বানান ঠিক', right + ' spellings right in a minute'),
            card: t(digits(right) + 'টা বানান ঠিক', right + ' spellings right'),
        });
    }

    ctx.loop((dt) => {
        if (!started || over) return;
        if (!busy) left -= dt;                              // the clock waits while a mistake is being shown
        if (left <= 0) return end();
        hud();
    });
    ctx.keys({ 1: () => choose(0), 2: () => choose(1), 3: () => choose(2), 4: () => choose(3) });
    ctx.score(0);
    if (!rows.length) { ask.textContent = t('আজ শব্দ আনা গেল না। পাতাটা আবার খুলুন।', 'No words today. Please reload.'); return {}; }
    deal(); hud();
    return { redraw: () => { hud(); ctx.score(score); } };
};

hpArcade.mount('banan-dour', {
    init: (stage, ctx) => play(stage, ctx, false),
    short: (stage, ctx) => play(stage, ctx, true),
});
