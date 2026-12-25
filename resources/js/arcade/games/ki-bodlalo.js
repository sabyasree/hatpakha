/* D494: কী বদলাল (What Changed): a tray of drawn things is shown for a few seconds, a curtain falls, and when it lifts
   one thing has changed. Tap the one that changed. Three slips end the run.
   The run changes as it goes (said on the page): more things on the tray, less time to look, and new kinds of change:
   first a thing is swapped for another or taken away, then a colour flips between dark and light, then two things
   change places, then a thing is turned upside down. Shapes are drawn here; a colour change is always dark ↔ light. */

const INK = '#13212C';
const sk = `stroke="${INK}" stroke-width="1.3" stroke-linejoin="round" stroke-linecap="round"`;
const DARK = ['#CB1B32', '#1A86C2'], LIGHT = ['#EFC08D', '#F08D90', '#7CCBEE'];
// things with a clear "up": turning one upside down can be seen
const PICS = [
    ['পাখা', 'fan', (f) => `<path d="M0 3V11" stroke="${INK}" stroke-width="2.4" stroke-linecap="round"/><path d="M-10 3A10 10 0 0 1 10 3Z" fill="${f}" ${sk}/><path d="M0 3-6-4M0 3V-7M0 3 6-4" ${sk} fill="none"/>`],
    ['আম', 'mango', (f) => `<path d="M-1-7C6-9 10-2 7 4 4 10-5 10-7 4-9-1-6-6-1-7Z" fill="${f}" ${sk}/><path d="M-1-7C0-10 3-11 6-10 5-8 2-7-1-7Z" fill="#FFFBF4" ${sk}/>`],
    ['ঘুড়ি', 'kite', (f) => `<path d="M0-10 7-2 0 8-7-2Z" fill="${f}" ${sk}/><path d="M0-10V8M-7-2H7M0 8Q3 10 1 12" fill="none" ${sk}/>`],
    ['নৌকা', 'boat', (f) => `<path d="M0 3V-10L8 1H0" fill="#FFFBF4" ${sk}/><path d="M-10 3H10L6 9H-6Z" fill="${f}" ${sk}/>`],
    ['প্রদীপ', 'lamp', (f) => `<path d="M0 1C-4-3 0-6 0-11 3-6 4-3 0 1Z" fill="#FFFBF4" ${sk}/><path d="M-9 2H9C9 7 5 9 0 9S-9 7-9 2Z" fill="${f}" ${sk}/>`],
    ['মাছ', 'fish', (f) => `<path d="M6 0 11-5V5Z" fill="${f}" ${sk}/><path d="M-10 0C-5-7 3-7 7 0 3 7-5 7-10 0Z" fill="${f}" ${sk}/><circle cx="-5" cy="-2" r="1.2" fill="${INK}"/><path d="M-2 3Q1 5 4 3" fill="none" ${sk}/>`],
    ['চাঁদ', 'moon', (f) => `<path d="M3-10A10 10 0 1 0 10 4 8 8 0 0 1 3-10Z" fill="${f}" ${sk}/>`],
    ['পাতা', 'leaf', (f) => `<path d="M-8 9C-9-2 0-9 9-9 9 0 3 9-8 9Z" fill="${f}" ${sk}/><path d="M-8 9 4-4" ${sk}/>`],
    ['ছাতা', 'umbrella', (f) => `<path d="M-10 0A10 10 0 0 1 10 0Z" fill="${f}" ${sk}/><path d="M0-10V8A2 2 0 0 0 4 8" fill="none" ${sk}/>`],
    ['বাড়ি', 'house', (f) => `<path d="M-8-1 0-9 8-1V9H-8Z" fill="${f}" ${sk}/><rect x="-2" y="3" width="4" height="6" fill="${INK}"/>`],
    ['ঘণ্টা', 'bell', (f) => `<path d="M-8 6C-5 3-6-8 0-8S5 3 8 6Z" fill="${f}" ${sk}/><circle cy="8.5" r="1.8" fill="${INK}"/>`],
    ['কলসি', 'pot', (f) => `<path d="M-4-9H4L3-5C8-3 9 2 7 6 5 10-5 10-7 6-9 2-8-3-3-5Z" fill="${f}" ${sk}/>`],
    ['গাছ', 'tree', (f) => `<rect x="-1.6" y="2" width="3.2" height="9" fill="#E39A6A" ${sk}/><path d="M0-11 8 3H-8Z" fill="${f}" ${sk}/>`],
    ['পেয়ালা', 'cup', (f) => `<path d="M-8-5H6L4 8H-6Z" fill="${f}" ${sk}/><path d="M6-2H9.5V3H5" fill="none" ${sk}/>`],
];

const play = (stage, ctx, short) => {
    const { t, el, digits } = ctx;
    const level = short ? 'sohoj' : ctx.level || 'sohoj';
    const [cols, slots, first, look] = { sohoj: [3, 9, 4, 4], majhari: [3, 12, 6, 3.5], kothin: [4, 16, 8, 3] }[level];
    const R = ctx.random();
    ctx.css(`
        .kb { display: grid; gap: .6rem; margin-inline: auto; width: min(100%, 24rem); }
        .kb-top { display: flex; align-items: center; justify-content: space-between; font-weight: 700; }
        .kb-hearts { letter-spacing: .12rem; font-size: 1.3rem; color: var(--color-pink); }
        .kb-say { min-height: 3rem; text-align: center; font-size: 1.15rem; font-weight: 700; }
        .kb-bar { height: .6rem; overflow: hidden; border-radius: 999px; background: rgba(255,255,255,.15); }
        .kb-bar i { display: block; height: 100%; background: var(--color-peach); transform-origin: 0 50%; }
        .kb-tray { position: relative; display: grid; grid-template-columns: repeat(var(--cols), 1fr); gap: .4rem; border: 3px solid var(--color-peach-deep); border-radius: 1rem; background: var(--color-peach-light); padding: .5rem; }
        .kb-c { display: flex; min-width: 0; aspect-ratio: 1; align-items: center; justify-content: center; border: 2px dashed rgba(19,33,44,.18); border-radius: .7rem; }
        .kb-c.has { border: 2px solid var(--color-navy); background: var(--color-paper); box-shadow: 2px 2px 0 rgba(19,33,44,.3); }
        .kb-c svg { width: 74%; height: 74%; }
        .kb-c.is-right { outline: 4px solid var(--color-red); outline-offset: 1px; animation: hp-arc-pop .3s ease-out; }
        .kb-c.is-wrong { background: var(--color-pink); animation: hp-arc-shake .25s; }
        .kb-c:focus-visible { outline: 3px solid var(--color-sky-deep); outline-offset: 2px; }
        .kb-curtain { position: absolute; inset: -3px; z-index: 2; display: flex; align-items: center; justify-content: center; border-radius: 1rem; background: var(--color-red) repeating-linear-gradient(90deg, rgba(0,0,0,.14) 0 14px, transparent 14px 28px); font-family: var(--font-display); font-size: 1.6rem; font-weight: 800; color: #fff; transform: translateY(-104%); transition: transform .28s ease-in; }
        .kb-clip { position: relative; overflow: hidden; border-radius: 1rem; }
        .kb-curtain.is-down { transform: none; }
        .kb .hp-arc-go { justify-self: center; }
        /* a short phone (360 × 740): the start button under the tray stays whole on the first screen (it was cut by 5px on মাঝারি) */
        @media (max-height: 780px) { .kb { gap: .4rem; } .kb-say { min-height: 2.6rem; font-size: 1.05rem; } .kb .hp-arc-go { min-height: 48px; } }
        @media (prefers-reduced-motion: reduce) { .kb-curtain { transition: none; } .kb-c { animation: none !important; } }
    `);

    let cellsData = Array(slots).fill(null);        // { p: picture, c: colour, r: turned }
    let round = 0, score = 0, lives = 3, phase = 'wait', answer = [], kind = '', shownAt = 0, over = false, right = 0;
    const hit = ctx.milestones([50, 100, 200, 300, 500]);
    const hearts = el('span', { class: 'kb-hearts' }), roundB = el('span');
    const say = el('p', { class: 'kb-say', 'aria-live': 'polite', text: t('থালার জিনিসগুলো ভালো করে দেখে রাখুন। পর্দা উঠলে একটা জিনিস বদলে যাবে।', 'Look at the things on the tray. When the curtain lifts, one of them will have changed.') });
    const bar = el('i', { style: 'transform: scaleX(0)' });
    const tray = el('div', { class: 'kb-tray', style: `--cols: ${cols}`, role: 'group', 'aria-label': t('থালা', 'The tray') });
    const cells = cellsData.map((_, i) => el('button', { type: 'button', class: 'kb-c', onclick: () => tap(i) }));
    tray.append(...cells);
    const curtain = el('div', { class: 'kb-curtain', 'aria-hidden': 'true', text: '?' });
    const ready = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('দেখা হয়ে গেছে', 'I have seen it'), hidden: true, onclick: () => hide() });
    const go = el('button', { type: 'button', class: 'hp-arc-go', text: t('শুরু', 'Start'), onclick: () => { go.remove(); ctx.start(); next(); } });
    stage.append(el('div', { class: 'kb' }, [el('p', { class: 'kb-top' }, [roundB, hearts]), say, el('div', { class: 'kb-bar', 'aria-hidden': 'true' }, [bar]), el('div', { class: 'kb-clip' }, [tray, curtain]), ready, go]));

    const draw = () => {
        cells.forEach((b, i) => {
            const d = cellsData[i];
            b.className = 'kb-c' + (d ? ' has' : '');
            b.innerHTML = d ? `<svg viewBox="-13 -13 26 26" aria-hidden="true"><g${d.r ? ' transform="rotate(180)"' : ''}>${PICS[d.p][2](d.c)}</g></svg>` : '';
            b.setAttribute('aria-label', t('ঘর ' + digits(i + 1), 'Place ' + (i + 1)) + ': ' + (d ? t(PICS[d.p][0], PICS[d.p][1]) + ', ' + (DARK.includes(d.c) ? t('গাঢ়', 'dark') : t('হালকা', 'light')) + (d.r ? t(', উল্টো', ', upside down') : '') : t('ফাঁকা', 'empty')));
        });
        hearts.textContent = '♥'.repeat(lives) + '♡'.repeat(3 - lives);
        hearts.setAttribute('aria-label', t(digits(lives) + 'টা সুযোগ বাকি', lives + ' chances left'));
        roundB.textContent = t('দান ' + digits(Math.max(1, round)), 'Round ' + Math.max(1, round));
        ctx.score(score);
    };
    const colour = () => (R.int(2) ? R.pick(DARK) : R.pick(LIGHT));
    const count = () => Math.min(slots - 1, 12, first + Math.floor((round - 1) / 2));
    const lookFor = () => Math.max(1.5, look * .95 ** (round - 1));
    let timer = 0, secs = 1, t0 = 0;
    ctx.loop(() => { if (phase === 'look') bar.style.transform = `scaleX(${Math.max(0, 1 - (performance.now() - t0) / (secs * 1000))})`; });

    function next() {
        round++;
        // a new tray every round: the same number of things, new places
        const n = count(), pics = R.shuffle([...PICS.keys()]), spots = R.shuffle([...Array(slots).keys()]).slice(0, n);
        cellsData = Array(slots).fill(null);
        spots.forEach((s, j) => { cellsData[s] = { p: pics[j % pics.length], c: colour(), r: 0 }; });
        if (round === 4) ctx.toast(t('এবার রংও বদলাতে পারে!', 'Colours may change now!'));
        if (round === 7) ctx.toast(t('এবার দুটো জিনিস জায়গাও বদলাতে পারে!', 'Two things may swap places now!'));
        if (round === 10) ctx.toast(t('এবার কোনো জিনিস উল্টেও যেতে পারে!', 'A thing may turn upside down now!'));
        phase = 'look'; draw();
        say.textContent = t('দেখে রাখুন…', 'Take it in…');
        ready.hidden = false;
        secs = lookFor(); t0 = performance.now();
        bar.style.transform = 'scaleX(1)';
        clearTimeout(timer); timer = ctx.later(hide, secs * 1000);
    }

    function hide() {
        if (phase !== 'look' || over) return;
        clearTimeout(timer);
        phase = 'hidden'; ready.hidden = true; bar.style.transform = 'scaleX(0)';
        curtain.classList.add('is-down'); ctx.sound('tap');
        ctx.later(() => {
            // one change, of a kind this round allows
            const kinds = ['thing', 'thing', 'gone', ...(round >= 4 ? ['colour', 'colour'] : []), ...(round >= 7 ? ['swap', 'swap'] : []), ...(round >= 10 ? ['turn', 'turn'] : [])];
            kind = R.pick(kinds);
            const full = [...cellsData.keys()].filter((i) => cellsData[i]), a = R.pick(full);
            const used = new Set(full.map((i) => cellsData[i].p));
            answer = [a];
            if (kind === 'thing') cellsData[a] = { ...cellsData[a], p: R.pick([...PICS.keys()].filter((p) => !used.has(p))) };
            else if (kind === 'gone') cellsData[a] = null;
            else if (kind === 'colour') cellsData[a] = { ...cellsData[a], c: DARK.includes(cellsData[a].c) ? R.pick(LIGHT) : R.pick(DARK) };
            else if (kind === 'turn') cellsData[a] = { ...cellsData[a], r: 1 };
            else { const b = R.pick(full.filter((i) => i !== a)); [cellsData[a], cellsData[b]] = [cellsData[b], cellsData[a]]; answer = [a, b]; }
            draw();
            curtain.classList.remove('is-down');
            phase = 'guess'; shownAt = performance.now();
            say.textContent = t('কোনটা বদলাল? টোকা দিন।', 'What changed? Tap it.');
        }, 650);
    }

    function tap(i) {
        if (over || phase !== 'guess') return;
        phase = 'shown';
        const ok = answer.includes(i), quick = performance.now() - shownAt < 2500;
        const WHAT = { thing: t('জিনিসটাই বদলে গিয়েছিল', 'the thing itself was swapped'), gone: t('জিনিসটা সরিয়ে নেওয়া হয়েছিল', 'the thing was taken away'), colour: t('রং বদলেছিল', 'its colour changed'), swap: t('দুটো জিনিস জায়গা বদলেছিল', 'two things changed places'), turn: t('জিনিসটা উল্টে গিয়েছিল', 'it was turned upside down') }[kind];
        answer.forEach((a) => cells[a].classList.add('is-right'));
        if (ok) {
            right++; score += quick ? 15 : 10; hit(score);
            ctx.sound('good'); ctx.haptic(15);
            say.textContent = t('ঠিক ধরেছেন' + (quick ? ', তাও চটপট: +১৫' : ': +১০') + '!', 'Right' + (quick ? ', and quick: +15' : ': +10') + '!');
        } else {
            lives--; cells[i].classList.add('is-wrong');
            ctx.sound('bad'); ctx.haptic([40, 40, 40]);
            say.textContent = t('না, ' + WHAT + '।', 'No: ' + WHAT + '.');
        }
        draw(); answer.forEach((a) => cells[a].classList.add('is-right')); if (!ok) cells[i].classList.add('is-wrong');
        if (lives <= 0) return end();
        ctx.later(next, ok ? 550 : 1700);
    }

    function end() {
        over = true;
        const marks = [60, 150, 300], goal = marks.find((m) => m > score);
        ctx.later(() => ctx.finish({
            score, won: score >= 60, quality: Math.min(1, score / 300), stars: score >= 300 ? 3 : score >= 150 ? 2 : score >= 60 ? 1 : 0,
            detail: { rounds: round, right },
            title: score >= 300 ? t('আপনার চোখ এড়ায় না কিছুই!', 'Nothing escapes you!') : score >= 60 ? t('নজর আছে বটে!', 'A sharp eye!') : t('এ বার হল না', 'Not this time'),
            text: t(digits(round) + ' দানের মধ্যে ' + digits(right) + 'টা বদল ধরেছেন।', 'You caught ' + right + ' changes in ' + round + ' rounds.') + (goal ? t(' আর ' + digits(goal - score) + ' পয়েন্টে ' + (goal === 60 ? 'প্রথম' : goal === 150 ? 'দ্বিতীয়' : 'তৃতীয়') + ' তারা।', ' ' + (goal - score) + ' more points for the ' + (goal === 60 ? 'first' : goal === 150 ? 'second' : 'third') + ' star.') : ''),
            share: t('কী বদলাল: ' + digits(right) + 'টা বদল ধরেছি, ' + digits(score) + ' পয়েন্ট', 'What Changed: caught ' + right + ' changes, ' + score + ' points'),
        }), 1500);
    }

    const move = (dx, dy) => () => { const at = cells.indexOf(document.activeElement); if (at < 0) { cells[0].focus(); return; } const x = at % cols + dx, y = Math.floor(at / cols) + dy; if (x >= 0 && x < cols && y >= 0 && y * cols + x < slots) cells[y * cols + x].focus(); };
    ctx.keys({ ArrowLeft: move(-1, 0), ArrowRight: move(1, 0), ArrowUp: move(0, -1), ArrowDown: move(0, 1) });
    draw();
    return { redraw: draw };
};

hpArcade.mount('ki-bodlalo', { init: (stage, ctx) => play(stage, ctx, false), short: (stage, ctx) => play(stage, ctx, true) });
