/* D494: জোড়া মেলাও (Match the Pairs): cards lie face down; turn them and find the ones that match.
   Reworked after the play-test (it was plain Concentration): a round is now an "আসর", a run of boards, played on a
   purse of mistakes. Each board cleared gives some mistakes back and brings something new: more cards, the fan's
   wind (after a mistake two face-down cards change places before your eyes), sets of three. Finds in a row are worth
   more and more. The run ends when the purse is empty: how far can you get?
   The pictures are drawn here (a hand fan, a mango, a kite, a boat…), each with its own shape, so no card is told
   apart by colour alone. */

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
// the boards of a run, in order: [cards, of a kind, columns, wind]; the last one repeats
const BOARDS = [[8, 2, 4, 0], [12, 2, 4, 0], [12, 2, 4, 1], [12, 3, 4, 0], [16, 2, 4, 1], [15, 3, 5, 1], [20, 2, 4, 1]];
// by level: the purse of mistakes, mistakes given back per board, the first board, the look beforehand (ms), a wind after every n-th mistake, boards for 1-2-3 stars
const LEVELS = { sohoj: [8, 3, 0, 2400, 2, [2, 4, 6]], majhari: [6, 2, 1, 1400, 2, [2, 3, 5]], kothin: [6, 2, 2, 800, 1, [1, 2, 3]] };
const LAST = 10;          // a run is ten boards at most: clear them all and the run is won

const play = (stage, ctx, short) => {
    const { t, el, digits } = ctx;
    const [purse, back, firstBoard, peek, windEvery, marks] = short ? [99, 0, 1, 1500, 0, [1, 1, 1]] : LEVELS[ctx.level] || LEVELS.sohoj;
    const R = ctx.random();
    ctx.css(`
        .jm { display: grid; gap: .55rem; margin-inline: auto; width: min(100%, 24rem); }
        .jm-top { display: flex; justify-content: space-between; gap: .4rem; font-weight: 700; }
        .jm-top b { font-family: var(--font-display); font-size: 1.3rem; font-variant-numeric: tabular-nums; }
        .jm-top span:last-child b { color: var(--color-pink); }
        .jm-chain { color: var(--color-peach); }
        .jm-grid { position: relative; display: grid; grid-template-columns: repeat(var(--cols), 1fr); gap: .4rem; perspective: 600px; }
        .jm-go { position: absolute; inset: 50% auto auto 50%; z-index: 3; transform: translate(-50%, -50%); white-space: nowrap; }
        .jm-card { position: relative; aspect-ratio: 1; border-radius: .8rem; transition: transform .4s ease-in-out; }
        .jm-card.is-wind { z-index: 2; }
        .jm-card.is-wind .jm-back { border-color: var(--color-peach); box-shadow: 0 0 0 3px var(--color-peach); }
        .jm-card.no-move { transition: none; }
        .jm-card:focus-visible { outline: 3px solid var(--color-sky-light); outline-offset: 2px; }
        .jm-in { position: absolute; inset: 0; transform-style: preserve-3d; transition: transform .22s ease-out; }
        .jm-in i { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; border: 2px solid var(--color-paper); border-radius: .8rem; backface-visibility: hidden; -webkit-backface-visibility: hidden; }
        .jm-back { background: var(--color-red) repeating-conic-gradient(from 0deg at 50% 100%, rgba(255,255,255,.16) 0 10deg, transparent 10deg 20deg); }
        .jm-in .jm-face { background: var(--color-paper); transform: rotateY(180deg); }
        .jm-card.is-up .jm-in { transform: rotateY(180deg); }
        .jm-card.is-pair .jm-face { background: var(--color-sky-tint); border-color: var(--color-peach); }
        .jm-card.is-pair .jm-in { animation: jm-ok .35s ease-out; }
        .jm-card svg { width: 70%; height: 70%; }
        @keyframes jm-ok { 50% { transform: rotateY(180deg) scale(1.1); } }
        .jm-say { min-height: 3rem; text-align: center; color: var(--color-peach-light); }
        @media (prefers-reduced-motion: reduce) { .jm-card, .jm-in { transition: none; } .jm-card.is-pair .jm-in { animation: none; } }
    `);

    let boardNo = 0, lives = purse, score = 0, chain = 0, bestChain = 0, sets = 0, cleared = 0, turns = 0, misses = 0, over = false;
    let deck = [], cards = [], up = new Set(), gone = new Set(), open = [], lock = true, of = 2, cols = 4, wind = 0, peeking = false;
    const boardB = el('b'), scoreB = el('b'), livesB = el('b'), chainB = el('span', { class: 'jm-chain' });
    const grid = el('div', { class: 'jm-grid', role: 'group', 'aria-label': t('তাস', 'Cards') });
    const say = el('p', { class: 'jm-say', 'aria-live': 'polite' });
    stage.append(el('div', { class: 'jm' }, [
        el('p', { class: 'jm-top' }, [el('span', {}, [t('আসর ', 'Board '), boardB]), el('span', {}, [scoreB, ' ', chainB]), el('span', { 'aria-label': t('ভুল করা যাবে আর', 'Mistakes left') }, ['♥ ', livesB])]), grid, say,
    ]));
    const face = (p) => `<svg viewBox="-13 -13 26 26">${PICS[p][3](PICS[p][2])}</svg>`;

    const draw = () => {
        cards.forEach((c, i) => {
            const shown = up.has(i) || gone.has(i) || peeking;
            c.classList.toggle('is-up', shown); c.classList.toggle('is-pair', gone.has(i));
            c.setAttribute('aria-label', t('তাস ' + digits(i + 1), 'Card ' + (i + 1)) + ': ' + (shown ? t(PICS[deck[i]][0], PICS[deck[i]][1]) + (gone.has(i) ? t(' (মিলেছে)', ' (matched)') : '') : t('উল্টো', 'face down')));
        });
        boardB.textContent = digits(boardNo + 1); scoreB.textContent = digits(score); livesB.textContent = short ? '∞' : digits(lives);
        chainB.textContent = chain > 1 ? '×' + digits(Math.min(chain, 5)) : '';
        ctx.score(score);
    };

    function dealBoard() {
        const spec = BOARDS[Math.min(firstBoard + boardNo, BOARDS.length - 1)];
        let n; [n, of, cols, wind] = spec;
        if (!windEvery) wind = 0;
        deck = R.shuffle(R.shuffle([...PICS.keys()]).slice(0, n / of).flatMap((p) => Array(of).fill(p)));
        up = new Set(); gone = new Set(); open = []; lock = true; peeking = true;
        cards = deck.map((p, i) => el('button', { type: 'button', class: 'jm-card is-up', onclick: () => tap(i) }, [el('span', { class: 'jm-in' }, [
            el('i', { class: 'jm-back', 'aria-hidden': 'true' }), el('i', { class: 'jm-face', 'aria-hidden': 'true', html: face(p) }),
        ])]));
        grid.style.setProperty('--cols', cols);
        grid.replaceChildren(...cards);
        const news = of === 3 ? t('এ বার তিনটে করে: একই ছবির তিনটে তাস খুঁজুন।', 'Threes now: find three cards with the same picture.') : wind ? t('হাওয়া উঠেছে: ভুল হলে দুটো উল্টো তাস জায়গা বদলাবে, চোখ রাখুন।', 'The wind is up: after a mistake two face-down cards change places. Watch them.') : t('দুটো করে তাস উল্টে জোড়া খুঁজুন।', 'Turn two cards at a time and find the pairs.');
        const look = () => {
            peeking = true; say.textContent = t('ভালো করে দেখে নিন… ', 'Take a good look… ') + news;
            draw();
            ctx.later(() => { peeking = false; lock = false; draw(); say.textContent = news; }, peek + (boardNo ? 0 : 400) + deck.length * 40);
        };
        // D499: the first look waits for the player (it used to begin as the page opened, or the moment a level was
        // tapped, and a newcomer reading the name missed it). Later boards follow at once: the player is in the game.
        if (boardNo || short) { look(); return; }
        peeking = false; draw();
        say.textContent = t('তৈরি হলে "তাস দেখান" টিপুন। তাসগুলো কয়েক সেকেন্ড খোলা থাকবে, তারপর উল্টে যাবে: কোনটা কোথায়, মনে রাখুন।', 'Tap "Show the cards" when you are ready. They stay open for a few seconds, then turn over: remember where each one is.');
        const go = el('button', { type: 'button', class: 'hp-arc-go jm-go', text: t('তাস দেখান', 'Show the cards'), onclick: () => { go.remove(); ctx.sound('tap'); look(); } });
        grid.append(go);
    }

    /* the fan's wind: two face-down cards change places, in plain sight */
    function blow(then) {
        const down = [...deck.keys()].filter((i) => !gone.has(i));
        if (down.length < 4) { then(); return; }
        const [a, b] = R.shuffle(down), A = cards[a], B = cards[b];
        const ra = A.getBoundingClientRect(), rb = B.getBoundingClientRect();
        A.classList.add('is-wind'); B.classList.add('is-wind');
        if (!ctx.reduced) { A.style.transform = `translate(${rb.left - ra.left}px, ${rb.top - ra.top}px)`; B.style.transform = `translate(${ra.left - rb.left}px, ${ra.top - rb.top}px)`; }
        say.textContent = t('হাওয়ায় দুটো তাস জায়গা বদলাল!', 'The wind swapped two cards!');
        ctx.announce(t('তাস ' + digits(a + 1) + ' আর তাস ' + digits(b + 1) + ' জায়গা বদলাল', 'Card ' + (a + 1) + ' and card ' + (b + 1) + ' changed places'));
        ctx.sound('tick');
        ctx.later(() => {
            [deck[a], deck[b]] = [deck[b], deck[a]];
            for (const [c, i] of [[A, a], [B, b]]) { c.classList.add('no-move'); c.style.transform = ''; c.querySelector('.jm-face').innerHTML = face(deck[i]); void c.offsetWidth; c.classList.remove('no-move'); }
            ctx.later(() => { A.classList.remove('is-wind'); B.classList.remove('is-wind'); then(); }, 250);
        }, ctx.reduced ? 700 : 480);
    }

    function tap(i) {
        if (over || lock || up.has(i) || gone.has(i)) return;
        ctx.start();
        up.add(i); open.push(i);
        ctx.sound('tap'); ctx.haptic(8);
        draw();
        const same = open.every((j) => deck[j] === deck[open[0]]);
        if (same && open.length < of) return;
        turns++;
        if (same) {
            open.forEach((j) => gone.add(j)); up.clear(); chain++; sets++; bestChain = Math.max(bestChain, chain);
            const gain = 10 * Math.min(chain, 5);
            score += gain;
            ctx.sound('good'); ctx.haptic([12, 30, 12]);
            const rest = (deck.length - gone.size) / of, what = PICS[deck[open[0]]];
            open = [];
            say.textContent = chain > 1 ? t('পরপর ' + digits(chain) + ' বার! +' + digits(gain), chain + ' in a row! +' + gain) : t(what[0] + ' মিলল। +' + digits(gain), 'The ' + what[1] + ' is found. +' + gain);
            if (!rest) {
                cleared++;
                if (short) { draw(); end(); return; }
                score += 25; lives = Math.min(purse, lives + back); lock = true;
                draw();
                ctx.toast(t('আসর ' + digits(boardNo + 1) + ' পার! +' + digits(25), 'Board ' + (boardNo + 1) + ' cleared! +25'), 'is-good'); ctx.sound('win');
                boardNo++;
                if (cleared === LAST) { end(); return; }
                ctx.later(dealBoard, ctx.reduced ? 900 : 1100);
                return;
            }
            draw();
            if (rest === 1) ctx.near(of === 3 ? t('আর একটা তিন-তাস!', 'One set to go!') : t('আর একটা জোড়া!', 'One pair to go!'));
            return;
        }
        chain = 0; misses++; lock = true;
        if (!short) lives--;
        open = [];
        say.textContent = lives > 0 ? t('মিলল না: জায়গাটা মনে রাখুন।', 'No match: remember where they are.') : t('ভুলের ঝুলি ফুরোল।', 'The purse of mistakes is empty.');
        ctx.sound('bad');
        draw();
        if (lives <= 0) { end(); return; }
        ctx.later(() => {
            up.clear(); draw();
            const free = () => { lock = false; };
            if (wind && misses % windEvery === 0) ctx.later(() => blow(free), 260); else free();
        }, ctx.reduced ? 1100 : 850);
    }

    function end() {
        over = true;
        const left = (deck.length - gone.size) / of, stars = short ? 0 : cleared >= marks[2] ? 3 : cleared >= marks[1] ? 2 : cleared >= marks[0] ? 1 : 0;
        if (!short) { peeking = true; draw(); }          // show where everything was
        const next = marks.find((m) => m > cleared);
        ctx.later(() => ctx.finish(short ? {
            score: Math.min(100, Math.round(100 * sets / Math.max(sets, turns))), won: true, quality: Math.min(1, sets * 1.5 / turns),
            title: t('সব জোড়া মিলল!', 'Every pair found!'), text: t(digits(sets) + ' জোড়া, ' + digits(turns) + ' দানে', sets + ' pairs in ' + turns + ' turns'),
        } : {
            score, won: cleared > 0, quality: Math.min(1, cleared / marks[2]), stars,
            detail: { boards: cleared, sets, turns, chain: bestChain },
            title: cleared === LAST ? t('দশ আসরই পার: অবিশ্বাস্য!', 'All ten boards: unbelievable!') : stars === 3 ? t('স্মৃতি তো নয়, সিন্দুক!', 'A memory like a vault!') : cleared ? t(digits(cleared) + 'টা আসর পার!', cleared + ' boards cleared!') : t('প্রথম আসরেই ঝুলি ফুরোল', 'The purse ran out on the first board'),
            text: t(digits(sets) + ' বার মিলিয়েছেন, ' + digits(turns) + ' দানে', sets + ' finds in ' + turns + ' turns') + (bestChain > 1 ? t(' · পরপর ' + digits(bestChain) + ' বার', ' · ' + bestChain + ' in a row') : '')
                + (left && left <= 2 ? t(' · এই আসরে আর মাত্র ' + digits(left) + 'টা বাকি ছিল!', ' · only ' + left + ' left on this board!') : '') + (next ? t(' · ' + digits(next) + 'টা আসর পেরোলে ' + '★'.repeat(marks.indexOf(next) + 1), ' · clear ' + next + ' boards for ' + '★'.repeat(marks.indexOf(next) + 1)) : ''),
            share: t('জোড়া মেলাও-এ ' + digits(cleared) + 'টা আসর পার, ' + digits(score) + ' পয়েন্ট', 'Cleared ' + cleared + ' boards of Match the Pairs: ' + score + ' points'),
        }), short ? 600 : 1500);
    }

    const move = (dx, dy) => () => { const at = cards.indexOf(document.activeElement); if (at < 0) { cards[0]?.focus(); return; } const x = at % cols + dx, y = Math.floor(at / cols) + dy; if (x >= 0 && x < cols && y * cols + x < cards.length && y >= 0) cards[y * cols + x].focus(); };
    ctx.keys({ ArrowLeft: move(-1, 0), ArrowRight: move(1, 0), ArrowUp: move(0, -1), ArrowDown: move(0, 1) });
    dealBoard();
    if (ctx.test) stage.hp = { deck: () => [...deck], gone: () => [...gone], of: () => of, locked: () => lock || peeking, lives: () => lives };
    return { redraw: draw };
};

hpArcade.mount('jora-melao', { init: (stage, ctx) => play(stage, ctx, false), short: (stage, ctx) => play(stage, ctx, true), BOARDS, LEVELS, LAST });
