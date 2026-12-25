/* D494: পথ মনে রাখো (Remember the Path): a path lights up across the courtyard, stone by stone, then goes dark.
   Walk it from memory: tap the stones in the same order. Each path walked makes the next one a stone longer.
   The run changes as it goes (said on the page): the path is shown faster, the starting stone stops being marked,
   and now and then the path must be walked BACKWARDS, from its last stone to its first. Three slips end the run. */

const play = (stage, ctx, short) => {
    const { t, el, digits } = ctx;
    const level = short ? 'sohoj' : ctx.level || 'sohoj';
    const [G, first, pace] = { sohoj: [4, 3, 520], majhari: [5, 4, 460], kothin: [6, 5, 400] }[level];
    const R = ctx.random();
    ctx.css(`
        .pm { display: grid; gap: .6rem; margin-inline: auto; width: min(100%, 56vh, 24rem); }
        .pm-top { display: flex; align-items: center; justify-content: space-between; font-weight: 700; }
        .pm-hearts { letter-spacing: .12rem; font-size: 1.3rem; color: var(--color-pink); }
        .pm-say { min-height: 3rem; text-align: center; font-size: 1.15rem; font-weight: 700; }
        .pm-say.is-back { color: var(--color-peach); }
        .pm-grid { display: grid; grid-template-columns: repeat(var(--g), 1fr); gap: .35rem; touch-action: none; }
        .pm-c { position: relative; min-width: 0; aspect-ratio: 1; border: 2px solid rgba(255,255,255,.28); border-radius: .7rem; background: rgba(255,255,255,.08); font-family: var(--font-display); font-size: 1.2rem; font-weight: 800; color: var(--color-navy); }
        .pm-c:focus-visible { outline: 3px solid var(--color-sky-light); outline-offset: 1px; }
        .pm-c.is-lit { border-color: #fff; background: var(--color-peach); animation: hp-arc-pop .2s ease-out; }
        .pm-c.is-walked { border-color: #fff; background: var(--color-sky-light); }
        .pm-c.is-start::after { content: ''; position: absolute; inset: 28%; border: 3px solid var(--color-peach); border-radius: 999px; }
        .pm-c.is-lit.is-start::after, .pm-c.is-walked.is-start::after { border-color: var(--color-navy); }
        .pm-c.is-wrong { border-color: #fff; background: var(--color-red); animation: hp-arc-shake .25s; }
        .pm-dots { min-height: 1.4rem; text-align: center; letter-spacing: .12rem; color: var(--color-peach); overflow-wrap: anywhere; }
        .pm .hp-arc-go { justify-self: center; }
        @media (prefers-reduced-motion: reduce) { .pm-c { animation: none !important; } }
    `);

    let len = first, round = 0, score = 0, lives = 3, path = [], want = [], at = 0, phase = 'wait', back = false, over = false, longest = 0;
    const hit = ctx.milestones([25, 50, 100, 200, 400]);
    const hearts = el('span', { class: 'pm-hearts' }), lenB = el('span');
    const say = el('p', { class: 'pm-say', 'aria-live': 'polite', text: t('উঠোনের পাথরে একটা পথ জ্বলে উঠবে। দেখে মনে রাখুন, তারপর সেই পথেই হাঁটুন।', 'A path will light up on the stones. Remember it, then walk the same way.') });
    const grid = el('div', { class: 'pm-grid', style: `--g: ${G}`, role: 'group', 'aria-label': t('উঠোন', 'The courtyard') });
    const cells = [...Array(G * G).keys()].map((i) => el('button', { type: 'button', class: 'pm-c', 'data-i': i, 'aria-label': t('সারি ' + digits(Math.floor(i / G) + 1) + ', পাথর ' + digits(i % G + 1), 'Row ' + (Math.floor(i / G) + 1) + ', stone ' + (i % G + 1)) }));
    grid.append(...cells);
    const dots = el('p', { class: 'pm-dots', 'aria-hidden': 'true' });
    const go = el('button', { type: 'button', class: 'hp-arc-go', text: t('পথ দেখাও', 'Show the path'), onclick: () => { go.remove(); ctx.start(); next(); } });
    stage.append(el('div', { class: 'pm' }, [el('p', { class: 'pm-top' }, [lenB, hearts]), say, grid, dots, go]));

    const show = () => {
        hearts.textContent = '♥'.repeat(lives) + '♡'.repeat(3 - lives);
        hearts.setAttribute('aria-label', t(digits(lives) + 'টা সুযোগ বাকি', lives + ' chances left'));
        lenB.textContent = t('পথ: ' + digits(len) + ' পাথর', 'Path: ' + len + ' stones');
        dots.textContent = phase === 'walk' ? '●'.repeat(at) + '○'.repeat(want.length - at) : '';
        ctx.score(score);
    };
    const clear = () => cells.forEach((c) => { c.className = 'pm-c'; c.textContent = ''; });
    // a walk over neighbouring stones that never steps on a stone twice
    const walk = (n) => {
        for (;;) {
            const p = [R.int(G * G)];
            while (p.length < n) {
                const c = p[p.length - 1], x = c % G;
                const ways = [x > 0 ? c - 1 : -1, x < G - 1 ? c + 1 : -1, c - G, c + G].filter((d) => d >= 0 && d < G * G && !p.includes(d));
                if (!ways.length) break;
                p.push(R.pick(ways));
            }
            if (p.length === n) return p;
        }
    };

    function next() {
        round++;
        path = walk(len);
        // from the sixth round, about one path in three is to be walked backwards
        back = round >= 6 && R() < .34;
        if (round === 3) ctx.toast(t('এবার পথ আরও তাড়াতাড়ি জ্বলবে!', 'The path lights up faster now!'));
        if (round === 5 && level !== 'sohoj') ctx.toast(t('এবার শুরুর পাথরে আর দাগ থাকবে না!', 'No more mark on the first stone!'));
        if (round === 6) ctx.toast(t('নজর রাখুন: কখনও উল্টো পথে ফিরতে হবে!', 'Watch out: sometimes you walk it backwards!'));
        want = back ? [...path].reverse() : path;
        phase = 'show'; at = 0; clear(); show();
        say.classList.remove('is-back');
        say.textContent = t('দেখুন…', 'Watch…');
        const gap = Math.max(240, pace - (round >= 3 ? 80 : 0) - (round >= 9 ? 60 : 0));
        path.forEach((c, n) => ctx.later(() => { cells[c].classList.add('is-lit'); if (n === 0) cells[c].classList.add('is-start'); ctx.sound('tick'); }, 400 + n * gap));
        ctx.later(() => {
            clear();
            // easy: the stone to start from stays marked; medium and hard: only for the first four rounds
            if (level === 'sohoj' || round < 5) cells[want[0]].classList.add('is-start');
            phase = 'walk'; show();
            say.classList.toggle('is-back', back);
            say.textContent = back ? t('উল্টো পথে ফিরুন: শেষ পাথর থেকে প্রথমে!', 'Walk it BACKWARDS: from the last stone to the first!') : t('এবার হাঁটুন: প্রথম পাথর থেকে।', 'Now walk it: from the first stone.');
        }, 400 + path.length * gap + 500);
    }

    function tap(i) {
        if (over || phase !== 'walk' || cells[i].classList.contains('is-walked')) return;
        if (i === want[at]) {
            cells[i].classList.add('is-walked'); cells[i].textContent = digits(at + 1);
            at++; ctx.sound('tap'); ctx.haptic(8); show();
            if (at < want.length) { if (want.length - at === 1) say.textContent = t('আর একটা পাথর!', 'One more stone!'); return; }
            phase = 'done'; score += len; longest = Math.max(longest, len); hit(score); len++;
            ctx.sound('good'); ctx.haptic([12, 30, 12]);
            say.classList.remove('is-back');
            say.textContent = t('পুরো পথ ঠিক! +' + digits(len - 1), 'The whole path! +' + (len - 1));
            show();
            ctx.later(next, 900);
            return;
        }
        phase = 'done'; lives--;
        cells[i].classList.add('is-wrong');
        ctx.sound('bad'); ctx.haptic([40, 40, 40]);
        // show the true path, numbered in the order it was to be walked
        want.forEach((c, n) => { if (n >= at) { cells[c].classList.add('is-lit'); cells[c].textContent = digits(n + 1); } });
        say.classList.remove('is-back');
        say.textContent = want.length - at === 1 ? t('ইস, শেষ পাথরে এসে ভুল!', 'Oh, a slip on the very last stone!') : t('পথটা এ রকম ছিল। আবার ' + digits(len) + ' পাথরের নতুন পথ।', 'This was the path. A new one of ' + len + ' stones is coming.');
        show();
        if (lives <= 0) return end();
        ctx.later(next, 2000);
    }

    function end() {
        over = true;
        const marks = [20, 60, 120], goal = marks.find((m) => m > score);
        ctx.later(() => ctx.finish({
            score, won: score >= 20, quality: Math.min(1, score / 120), stars: score >= 120 ? 3 : score >= 60 ? 2 : score >= 20 ? 1 : 0,
            detail: { rounds: round, longest },
            title: score >= 120 ? t('চোখ বুজেও পথ চেনেন!', 'You know the way blindfolded!') : score >= 20 ? t('পথ ভোলেননি!', 'You kept the way!') : t('পথ হারিয়ে গেল', 'The way was lost'),
            text: (longest ? t('সবচেয়ে লম্বা পথ: ' + digits(longest) + ' পাথর।', 'Longest path walked: ' + longest + ' stones.') : t('একটা পথও পুরো হাঁটা হয়নি।', 'No path was walked to its end.')) + (goal ? t(' আর ' + digits(goal - score) + ' পয়েন্টে ' + (goal === 20 ? 'প্রথম' : goal === 60 ? 'দ্বিতীয়' : 'তৃতীয়') + ' তারা।', ' ' + (goal - score) + ' more points for the ' + (goal === 20 ? 'first' : goal === 60 ? 'second' : 'third') + ' star.') : ''),
            share: t('পথ মনে রাখো: ' + digits(longest) + ' পাথরের পথ মনে রেখেছি, ' + digits(score) + ' পয়েন্ট', 'Remember the Path: walked a path of ' + longest + ' stones, ' + score + ' points'),
        }), 1800);
    }

    // a tap, or one finger drawn across the stones
    let drawing = false;
    const stoneAt = (e) => { const b = document.elementFromPoint(e.clientX, e.clientY)?.closest?.('.pm-c'); return b ? +b.dataset.i : -1; };
    ctx.on(grid, 'pointerdown', (e) => { drawing = true; const i = stoneAt(e); if (i >= 0) tap(i); });
    ctx.on(grid, 'pointermove', (e) => { if (!drawing || phase !== 'walk') return; const i = stoneAt(e); if (i >= 0 && i === want[at]) tap(i); });
    ['pointerup', 'pointercancel', 'pointerleave'].forEach((ev) => ctx.on(grid, ev, () => { drawing = false; }));
    ctx.on(grid, 'keydown', (e) => { if ((e.key === 'Enter' || e.key === ' ') && e.target.dataset?.i !== undefined) { e.preventDefault(); tap(+e.target.dataset.i); } });
    const move = (dx, dy) => () => { const i = cells.indexOf(document.activeElement); if (i < 0) { cells[0].focus(); return; } const x = i % G + dx, y = Math.floor(i / G) + dy; if (x >= 0 && x < G && y >= 0 && y < G) cells[y * G + x].focus(); };
    ctx.keys({ ArrowLeft: move(-1, 0), ArrowRight: move(1, 0), ArrowUp: move(0, -1), ArrowDown: move(0, 1) });
    show();
    return { redraw: show };
};

hpArcade.mount('poth-mone-rakho', { init: (stage, ctx) => play(stage, ctx, false), short: (stage, ctx) => play(stage, ctx, true) });
