/* D494: জোড়া মেলাও (Match the Pairs): cards lie face down; turn two at a time and find the pairs. The pictures are
   drawn here (a hand fan, a mango, a kite, a boat…), each with its own shape, so no pair is told apart by colour alone.
   The fewer turns, the better: 200 points when every turn is a pair, 100 at two turns a pair. */

const INK = '#13212C';
const sk = `stroke="${INK}" stroke-width="1.3" stroke-linejoin="round" stroke-linecap="round"`;
// [name bn, name en, colour, drawing]
const PICS = [
    ['পাখা', 'fan', '#CB1B32', (f) => `<path d="M0 3V11" stroke="${INK}" stroke-width="2.4" stroke-linecap="round"/><path d="M-10 3A10 10 0 0 1 10 3Z" fill="${f}" ${sk}/><path d="M0 3-6-4M0 3V-7M0 3 6-4" ${sk} fill="none"/>`],
    ['আম', 'mango', '#EFC08D', (f) => `<path d="M-1-7C6-9 10-2 7 4 4 10-5 10-7 4-9-1-6-6-1-7Z" fill="${f}" ${sk}/><path d="M-1-7C0-10 3-11 6-10 5-8 2-7-1-7Z" fill="#1A86C2" ${sk}/>`],
    ['ঘুড়ি', 'kite', '#F08D90', (f) => `<path d="M0-10 7-2 0 8-7-2Z" fill="${f}" ${sk}/><path d="M0-10V8M-7-2H7M0 8Q3 10 1 12" fill="none" ${sk}/>`],
    ['নৌকা', 'boat', '#1A86C2', (f) => `<path d="M0 3V-10L8 1H0" fill="#FFFBF4" ${sk}/><path d="M-10 3H10L6 9H-6Z" fill="${f}" ${sk}/>`],
    ['প্রদীপ', 'lamp', '#E39A6A', (f) => `<path d="M0 1C-4-3 0-6 0-11 3-6 4-3 0 1Z" fill="#CB1B32" ${sk}/><path d="M-9 2H9C9 7 5 9 0 9S-9 7-9 2Z" fill="${f}" ${sk}/>`],
    ['মাছ', 'fish', '#7CCBEE', (f) => `<path d="M6 0 11-5V5Z" fill="${f}" ${sk}/><path d="M-10 0C-5-7 3-7 7 0 3 7-5 7-10 0Z" fill="${f}" ${sk}/><circle cx="-5" cy="-1" r="1.2" fill="${INK}"/>`],
    ['সূর্য', 'sun', '#EFC08D', (f) => `<path d="M0-11V-9M0 11V9M-11 0H-9M11 0H9M-7.8-7.8-6.4-6.4M7.8-7.8 6.4-6.4M-7.8 7.8-6.4 6.4M7.8 7.8 6.4 6.4" stroke="${INK}" stroke-width="1.8" stroke-linecap="round"/><circle r="6" fill="${f}" ${sk}/>`],
    ['চাঁদ', 'moon', '#FFFBF4', (f) => `<path d="M3-10A10 10 0 1 0 10 4 8 8 0 0 1 3-10Z" fill="${f}" ${sk}/>`],
    ['ফুল', 'flower', '#F08D90', (f) => [0, 72, 144, 216, 288].map((a) => `<ellipse cy="-6" rx="3.6" ry="5" fill="${f}" ${sk} transform="rotate(${a})"/>`).join('') + `<circle r="3" fill="#CB1B32" ${sk}/>`],
    ['পাতা', 'leaf', '#7CCBEE', (f) => `<path d="M-8 9C-9-2 0-9 9-9 9 0 3 9-8 9Z" fill="${f}" ${sk}/><path d="M-8 9 4-4" ${sk}/>`],
    ['ছাতা', 'umbrella', '#CB1B32', (f) => `<path d="M-10 0A10 10 0 0 1 10 0Z" fill="${f}" ${sk}/><path d="M0-10V8A2 2 0 0 0 4 8" fill="none" ${sk}/>`],
    ['বাড়ি', 'house', '#EFC08D', (f) => `<path d="M-8-1 0-9 8-1V9H-8Z" fill="${f}" ${sk}/><rect x="-2" y="3" width="4" height="6" fill="${INK}"/>`],
    ['তারা', 'star', '#1A86C2', (f) => `<path d="M0-10 2.9-3.1 10-3.1 4.3 1.2 6.2 8.1 0 4-6.2 8.1-4.3 1.2-10-3.1-2.9-3.1Z" fill="${f}" ${sk}/>`],
];

const play = (stage, ctx, short) => {
    const { t, el, digits } = ctx;
    const [pairs, cols, peek] = short ? [6, 4, 1500] : { sohoj: [6, 4, 2000], majhari: [8, 4, 1000], kothin: [10, 4, 0] }[ctx.level] || [6, 4, 2000];
    const R = ctx.random();
    ctx.css(`
        .jm { display: grid; gap: .6rem; margin-inline: auto; width: min(100%, 24rem); }
        .jm-top { display: flex; justify-content: space-between; font-weight: 700; }
        .jm-top b { font-family: var(--font-display); font-size: 1.4rem; font-variant-numeric: tabular-nums; }
        .jm-top span:last-child b { color: var(--color-peach); }
        .jm-grid { display: grid; grid-template-columns: repeat(var(--cols), 1fr); gap: .45rem; perspective: 600px; }
        .jm-card { position: relative; aspect-ratio: 1; border-radius: .8rem; transform-style: preserve-3d; transition: transform .22s ease-out; }
        .jm-card:focus-visible { outline: 3px solid var(--color-sky-light); outline-offset: 2px; }
        .jm-card i { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; border: 2px solid var(--color-paper); border-radius: .8rem; backface-visibility: hidden; -webkit-backface-visibility: hidden; }
        .jm-card .jm-back { background: var(--color-red) repeating-conic-gradient(from 0deg at 50% 100%, rgba(255,255,255,.16) 0 10deg, transparent 10deg 20deg); }
        .jm-card .jm-face { background: var(--color-paper); transform: rotateY(180deg); }
        .jm-card.is-up { transform: rotateY(180deg); }
        .jm-card.is-pair .jm-face { background: var(--color-sky-tint); border-color: var(--color-peach); }
        .jm-card.is-pair { animation: jm-ok .35s ease-out; }
        .jm-card svg { width: 70%; height: 70%; }
        @keyframes jm-ok { 50% { transform: rotateY(180deg) scale(1.1); } }
        .jm-say { min-height: 1.5rem; text-align: center; color: var(--color-peach-light); }
        @media (prefers-reduced-motion: reduce) { .jm-card { transition: none; } .jm-card.is-pair { animation: none; } }
    `);

    const deck = R.shuffle(R.shuffle([...PICS.keys()]).slice(0, pairs).flatMap((p) => [p, p]));
    const up = new Set(), gone = new Set();
    let open = [], turns = 0, streak = 0, bestStreak = 0, lock = peek > 0, over = false;
    const turnsB = el('b'), pairsB = el('b');
    const grid = el('div', { class: 'jm-grid', style: `--cols: ${cols}`, role: 'group', 'aria-label': t('তাস', 'Cards') });
    const cards = deck.map((p, i) => el('button', { type: 'button', class: 'jm-card', onclick: () => tap(i) }, [
        el('i', { class: 'jm-back', 'aria-hidden': 'true' }),
        el('i', { class: 'jm-face', 'aria-hidden': 'true', html: `<svg viewBox="-13 -13 26 26">${PICS[p][3](PICS[p][2])}</svg>` }),
    ]));
    grid.append(...cards);
    const say = el('p', { class: 'jm-say', 'aria-live': 'polite', text: peek ? t('ভালো করে দেখে নিন…', 'Take a good look…') : t('দুটো করে তাস উল্টে জোড়া খুঁজুন।', 'Turn two cards at a time and find the pairs.') });
    stage.append(el('div', { class: 'jm' }, [
        el('p', { class: 'jm-top' }, [el('span', {}, [t('দান ', 'Turns '), turnsB]), el('span', {}, [t('জোড়া ', 'Pairs '), pairsB])]), grid, say,
    ]));

    const draw = () => {
        cards.forEach((c, i) => {
            const shown = up.has(i) || gone.has(i) || (lock && !turns && peek);
            c.classList.toggle('is-up', Boolean(shown)); c.classList.toggle('is-pair', gone.has(i));
            c.setAttribute('aria-label', t('তাস ' + digits(i + 1), 'Card ' + (i + 1)) + ': ' + (shown ? t(PICS[deck[i]][0], PICS[deck[i]][1]) + (gone.has(i) ? t(' (জোড়া মিলেছে)', ' (paired)') : '') : t('উল্টো', 'face down')));
        });
        turnsB.textContent = digits(turns); pairsB.textContent = digits(gone.size / 2) + '/' + digits(pairs);
        ctx.score(digits(gone.size / 2) + '/' + digits(pairs));
    };
    if (peek) ctx.later(() => { lock = false; draw(); say.textContent = t('এবার দুটো করে উল্টে জোড়া খুঁজুন।', 'Now turn two at a time and find the pairs.'); }, peek);

    function tap(i) {
        if (over || lock || up.has(i) || gone.has(i)) return;
        ctx.start();
        up.add(i); open.push(i);
        ctx.sound('tap'); ctx.haptic(8);
        draw();
        if (open.length < 2) return;
        turns++;
        const [a, b] = open; open = [];
        if (deck[a] === deck[b]) {
            gone.add(a); gone.add(b); up.clear(); streak++; bestStreak = Math.max(bestStreak, streak);
            ctx.sound('good'); ctx.haptic([12, 30, 12]);
            const rest = pairs - gone.size / 2;
            say.textContent = streak > 1 ? t('পরপর ' + digits(streak) + ' জোড়া!', streak + ' pairs in a row!') : t(PICS[deck[a]][0] + '-এর জোড়া মিলল।', 'The ' + PICS[deck[a]][1] + ' pair is found.');
            draw();
            if (!rest) end(); else if (rest === 1) ctx.near(t('আর একটা জোড়া!', 'One pair to go!'));
            return;
        }
        streak = 0; lock = true;
        say.textContent = t('মিলল না: জায়গাটা মনে রাখুন।', 'No match: remember where they are.');
        draw();
        ctx.later(() => { up.clear(); lock = false; draw(); }, ctx.reduced ? 1100 : 850);
    }

    function end() {
        over = true;
        const score = Math.round(200 * pairs / turns), spare = Math.ceil(pairs * 1.5) - turns;
        ctx.later(() => ctx.finish({
            score, won: true, quality: Math.min(1, pairs * 1.5 / turns), stars: turns <= pairs * 1.5 ? 3 : turns <= pairs * 2 ? 2 : 1,
            detail: { turns, pairs, streak: bestStreak },
            title: turns <= pairs * 1.5 ? t('স্মৃতি তো নয়, সিন্দুক!', 'A memory like a vault!') : t('সব জোড়া মিলল!', 'Every pair found!'),
            text: t(digits(pairs) + ' জোড়া, ' + digits(turns) + ' দানে', pairs + ' pairs in ' + turns + ' turns') + (bestStreak > 1 ? t(' · পরপর ' + digits(bestStreak) + ' জোড়া', ' · ' + bestStreak + ' in a row') : '')
                + (spare < 0 ? t(' · আর ' + digits(-spare) + ' দান কমালে তিন তারা!', ' · ' + -spare + ' fewer turns and it is three stars!') : ''),
            share: t(digits(pairs) + ' জোড়া তাস মেলালাম ' + digits(turns) + ' দানে', 'Matched ' + pairs + ' pairs in ' + turns + ' turns'),
        }), 600);
    }

    const move = (dx, dy) => () => { const at = cards.indexOf(document.activeElement); if (at < 0) { cards[0].focus(); return; } const x = at % cols + dx, y = Math.floor(at / cols) + dy; if (x >= 0 && x < cols && y * cols + x < cards.length && y >= 0) cards[y * cols + x].focus(); };
    ctx.keys({ ArrowLeft: move(-1, 0), ArrowRight: move(1, 0), ArrowUp: move(0, -1), ArrowDown: move(0, 1) });
    draw();
    return { redraw: draw };
};

hpArcade.mount('jora-melao', { init: (stage, ctx) => play(stage, ctx, false), short: (stage, ctx) => play(stage, ctx, true) });
