/* D494: গুপ্ত সংকেত (Secret Code): a hidden code of four signs; after each try the game says how many signs sit in
   the right place and how many belong to the code but sit elsewhere. Signs differ by SHAPE as well as colour.
   Everything is made here: `code` draws the secret, `mark` gives the feedback. Any code is a fair one; the test
   (tests/Feature/ArcadeLogicATest.php) shows that plain reasoning cracks every code inside the tries of each level.
   Tap a sign to place it, tap a placed sign to take it back, then "যাচাই". Keys: 1-8, Backspace, Enter. */

const RULES = { sohoj: { signs: 5, repeats: false, tries: 8 }, majhari: { signs: 6, repeats: true, tries: 8 }, kothin: { signs: 8, repeats: true, tries: 9 } };
const PLACES = 4;
const code = (rnd, rule) => (rule.repeats ? [...Array(PLACES)].map(() => rnd.int(rule.signs)) : rnd.shuffle([...Array(rule.signs).keys()]).slice(0, PLACES));
/* [in the right place, in the code but elsewhere] */
const mark = (secret, guess) => {
    let exact = 0, near = 0;
    const a = {}, b = {};
    secret.forEach((v, i) => { if (guess[i] === v) exact++; else { a[v] = (a[v] || 0) + 1; b[guess[i]] = (b[guess[i]] || 0) + 1; } });
    Object.keys(a).forEach((v) => { near += Math.min(a[v], b[v] || 0); });
    return [exact, near];
};

/* the eight signs: a shape and a palette colour each, drawn on a paper disc */
const SIGNS = [
    ['#CB1B32', '<circle cx="12" cy="12" r="8"/>', 'গোল', 'circle'],
    ['#1A86C2', '<path d="M12 3 21.500 20h-19z"/>', 'তিনকোনা', 'triangle'],
    ['#13212C', '<rect x="4.500" y="4.500" width="15" height="15" rx="2"/>', 'চৌকো', 'square'],
    ['#E39A6A', '<path d="M12 2 22 12 12 22 2 12z"/>', 'রুইতন', 'diamond'],
    ['#7A1022', '<path d="m12 2 3 6.500 7 .800-5.200 4.800 1.500 7L12 17.500 5.700 21.100l1.500-7L2 9.300l7-.800z"/>', 'তারা', 'star'],
    ['#2DAAE2', '<path d="M9 3h6v6h6v6h-6v6H9v-6H3V9h6z"/>', 'যোগচিহ্ন', 'plus'],
    ['#F08D90', '<path d="M12 2c5 6 7 9 7 13a7 7 0 0 1-14 0c0-4 2-7 7-13z"/>', 'ফোঁটা', 'drop'],
    ['#12304A', '<path d="M15 3a9 9 0 1 0 6 13A7.500 7.500 0 0 1 15 3z"/>', 'চাঁদ', 'moon'],
];
const svg = (i) => '<svg viewBox="0 0 24 24" aria-hidden="true" fill="' + SIGNS[i][0] + '">' + SIGNS[i][1] + '</svg>';

const play = (stage, ctx, rule, rnd) => {
    const { t, el, digits } = ctx;
    const secret = code(rnd, rule);
    const name = (i) => t(SIGNS[i][2], SIGNS[i][3]);
    ctx.css(`
        .gs { display: grid; grid-template-columns: minmax(0, 1fr); gap: .55rem; }
        .gs-top { display: flex; justify-content: space-between; gap: .5rem; font-weight: 700; color: var(--color-peach-light); }
        .gs-top b { color: var(--color-peach); }
        .gs-key { font-size: .85rem; color: var(--color-sky-light); text-align: center; }
        .gs-rows { display: grid; gap: .25rem; }
        .gs-rows li { display: grid; grid-template-columns: 1.4rem repeat(4, 2.1rem) 1fr; align-items: center; gap: .3rem; border-radius: .8rem; background: rgba(255,255,255,.08); padding: .15rem .5rem; }
        .gs-rows li > small { font-weight: 700; color: var(--color-sky-light); }
        .gs-d { display: block; aspect-ratio: 1; border-radius: 999px; background: var(--color-paper); }
        .gs-d svg { display: block; width: 100%; height: 100%; padding: 16%; }
        .gs-fb { display: flex; justify-content: flex-end; gap: .7rem; font-family: var(--font-display); font-size: 1.15rem; font-weight: 800; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .gs-fb i { font-style: normal; }
        .gs-fb .is-x { color: var(--color-peach); }
        .gs-fb .is-n { color: var(--color-sky-light); }
        .gs-now { display: grid; grid-template-columns: repeat(4, minmax(0, 3.6rem)); justify-content: center; gap: .5rem; border: 2px dashed var(--color-peach); border-radius: 1rem; padding: .5rem; }
        .gs-s { aspect-ratio: 1; min-width: 44px; border: 2px dashed var(--color-sky-light); border-radius: 999px; background: none; padding: 0; }
        .gs-s.is-full { border: 2px solid #fff; background: var(--color-paper); }
        .gs-s.is-next { border-style: solid; border-color: var(--color-peach); }
        .gs-s svg { display: block; width: 100%; height: 100%; padding: 16%; }
        .gs-pal { display: grid; grid-template-columns: repeat(var(--gs-n), minmax(0, 3.4rem)); justify-content: center; gap: .45rem; }
        .gs-p { position: relative; aspect-ratio: 1; min-width: 44px; border: 2px solid #fff; border-radius: 999px; background: var(--color-paper); padding: 0; box-shadow: 0 3px 0 var(--color-sky-light); }
        .gs-p:active { transform: translateY(2px); box-shadow: none; }
        .gs-p[disabled] { opacity: .62; }
        .gs-p svg { display: block; width: 100%; height: 100%; padding: 16%; }
        .gs-s:focus-visible, .gs-p:focus-visible { outline: 3px solid var(--color-pink); outline-offset: 2px; }
        .gs-acts { display: grid; grid-template-columns: 1fr 2fr; gap: .5rem; }
        .gs-acts .hp-arc-k[disabled] { opacity: .62; }
        .gs-pal[hidden], .gs-acts[hidden] { display: none; }
        .gs-code { display: grid; grid-template-columns: repeat(4, 2.6rem); justify-content: center; gap: .4rem; }
        .gs-say { min-height: 1.4rem; text-align: center; font-weight: 700; color: var(--color-peach-light); }
    `);
    let rows = [], now = Array(PLACES).fill(null), over = false, bestExact = 0;

    const left = el('b');
    const list = el('ol', { class: 'gs-rows', 'aria-label': t('আগের চেষ্টা', 'Earlier tries') });
    const slots = now.map((_, i) => el('button', { type: 'button', class: 'gs-s', onclick: () => take(i) }));
    const pal = [...Array(rule.signs).keys()].map((i) => el('button', { type: 'button', class: 'gs-p', html: svg(i), 'aria-label': name(i), onclick: () => place(i) }));
    const check = el('button', { type: 'button', class: 'hp-arc-k is-red', text: t('যাচাই', 'Check'), onclick: () => submit() });
    const wipe = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('মুছুন', 'Clear'), onclick: () => { if (over) return; now.fill(null); ctx.sound('tap'); draw(); } });
    const say = el('p', { class: 'gs-say', 'aria-live': 'polite' });
    const nowRow = el('div', { class: 'gs-now', role: 'group', 'aria-label': t('এবারের চেষ্টা', 'This try') }, slots);
    const palBox = el('div', { class: 'gs-pal', style: '--gs-n:' + (rule.signs > 6 ? 4 : rule.signs), role: 'group', 'aria-label': t('চিহ্ন', 'Signs') }, pal);
    const acts = el('div', { class: 'gs-acts' }, [wipe, check]);
    stage.append(el('div', { class: 'gs' }, [
        el('div', { class: 'gs-top' }, [el('span', { text: rule.repeats ? t('একই চিহ্ন দু\'বার থাকতে পারে', 'A sign may come twice') : t('চারটে চিহ্নই আলাদা', 'All four signs differ') }), el('span', {}, [t('বাকি চেষ্টা ', 'Tries left '), left])]),
        el('p', { class: 'gs-key' }, [el('b', { text: '● ' }), t('ঠিক ঘরে', 'right place'), ' · ', el('b', { text: '○ ' }), t('আছে, তবে অন্য ঘরে', 'in the code, another place')]),
        list, nowRow, say,
        palBox, acts,
    ]));

    function draw() {
        left.textContent = digits(rule.tries - rows.length);
        const next = now.indexOf(null);
        slots.forEach((b, i) => {
            b.className = 'gs-s' + (now[i] !== null ? ' is-full' : '') + (i === next ? ' is-next' : '');
            b.innerHTML = now[i] !== null ? svg(now[i]) : '';
            b.setAttribute('aria-label', t('ঘর ' + digits(i + 1) + ': ' + (now[i] !== null ? name(now[i]) + ' (টোকা দিলে সরে)' : 'ফাঁকা'), 'Place ' + (i + 1) + ': ' + (now[i] !== null ? name(now[i]) + ' (tap to take back)' : 'empty')));
        });
        pal.forEach((b, i) => { b.disabled = over || next < 0 || (!rule.repeats && now.includes(i)); });
        check.disabled = over || next >= 0;
        list.replaceChildren(...rows.map(([g, [x, n]], k) => el('li', { class: k === rows.length - 1 ? 'hp-arc-pop' : '', 'aria-label': t('চেষ্টা ' + digits(k + 1) + ': ' + g.map(name).join(', ') + '। ঠিক ঘরে ' + digits(x) + ', অন্য ঘরে ' + digits(n), 'Try ' + (k + 1) + ': ' + g.map(name).join(', ') + '. Right place ' + x + ', elsewhere ' + n) }, [
            el('small', { text: digits(k + 1), 'aria-hidden': 'true' }), ...g.map((v) => el('span', { class: 'gs-d', html: svg(v) })),
            el('span', { class: 'gs-fb', 'aria-hidden': 'true' }, [el('i', { class: 'is-x', text: '● ' + digits(x) }), el('i', { class: 'is-n', text: '○ ' + digits(n) })]),
        ])));
        if (!rows.length && !over) say.textContent = t('নিচের চিহ্ন থেকে চারটে বেছে প্রথম আন্দাজটা করুন।', 'Pick four signs below for a first guess.');
    }
    function place(i) {
        if (over) return;
        const at = now.indexOf(null);
        if (at < 0 || (!rule.repeats && now.includes(i))) return;
        ctx.start();
        now[at] = i;
        ctx.sound('tap'); ctx.haptic(8);
        draw();
        void slots[at].offsetWidth; slots[at].classList.add('hp-arc-pop');
    }
    function take(i) { if (over || now[i] === null) return; now[i] = null; ctx.sound('tap'); draw(); }
    function submit() {
        if (over || now.includes(null)) return;
        const guess = [...now], fb = mark(secret, guess);
        rows.push([guess, fb]);
        bestExact = Math.max(bestExact, fb[0]);
        now.fill(null);
        const leftNow = rule.tries - rows.length;
        ctx.announce(t('ঠিক ঘরে ' + digits(fb[0]) + ', অন্য ঘরে ' + digits(fb[1]), 'Right place ' + fb[0] + ', elsewhere ' + fb[1]));
        if (fb[0] === PLACES) return end(true);
        if (!leftNow) return end(false);
        ctx.sound(fb[0] + fb[1] ? 'pop' : 'bad'); ctx.haptic(12);
        // only what the last try truly showed
        say.textContent = fb[0] === PLACES - 1 ? t('আর একটা ঘর মিললেই হল!', 'One more place and it is cracked!') : fb[0] + fb[1] === PLACES ? t('চারটে চিহ্নই ঠিক, শুধু জায়গা বদলান!', 'All four signs are right: just reorder them!') : !(fb[0] + fb[1]) ? t('এই চারটের কোনোটাই সংকেতে নেই: সেটাও কাজের খবর।', 'None of these four is in the code: useful to know.') : leftNow === 1 ? t('শেষ চেষ্টা! ভেবে বসান।', 'Last try! Think it through.') : '';
        if (fb[0] === PLACES - 1) ctx.near(t('আর একটা ঘর!', 'One place to go!'));
        draw();
    }
    function end(won) {
        over = true;
        const k = rows.length, score = won ? 100 - (k - 1) * 10 : 0;
        const run = won ? ctx.store.get('run.' + ctx.level, 0) + 1 : 0;
        if (ctx.mode !== 'path') ctx.store.set('run.' + ctx.level, run);
        draw();
        nowRow.replaceWith(el('div', { class: 'gs-code hp-arc-pop', role: 'img', 'aria-label': t('সংকেত ছিল: ', 'The code was: ') + secret.map(name).join(', ') }, secret.map((v) => el('span', { class: 'gs-d', html: svg(v) }))));
        palBox.hidden = acts.hidden = true;
        say.textContent = won ? t('সংকেত ভেঙেছেন!', 'You cracked the code!') : t('সংকেতটা এই ছিল।', 'This was the code.');
        ctx.later(() => ctx.finish({
            score, won, quality: score / 100, stars: won ? (k <= 4 ? 3 : k <= 6 ? 2 : 1) : 0, detail: { tries: k },
            title: won ? (k <= 4 ? t('পাকা গোয়েন্দা! ' + digits(k) + ' চেষ্টায়', 'Sharp work! In ' + k + ' tries') : t('সংকেত ভাঙল!', 'Code cracked!')) : t('সংকেত অধরা রইল', 'The code held out'),
            text: won ? t(digits(k) + ' চেষ্টায় ভেঙেছেন', 'Cracked in ' + k + ' tries') + (run > 1 && ctx.mode !== 'path' ? t(' · টানা ' + digits(run) + 'টা সংকেত ভাঙলেন, পরেরটাও?', ' · ' + run + ' codes in a row. One more?') : k > 4 ? t(' · চার চেষ্টার মধ্যে পারলে তিন তারা', ' · four tries or fewer earns three stars') : '')
                : t('সবচেয়ে কাছে গিয়েছিলেন যখন ' + digits(bestExact) + 'টা চিহ্ন ঠিক ঘরে ছিল। আর একবার?', 'Your closest try had ' + bestExact + ' in the right place. Once more?'),
            share: won ? t('চার ঘরের গুপ্ত সংকেত ' + digits(k) + ' চেষ্টায় ভাঙলাম 🔐', 'Cracked the four-place secret code in ' + k + ' tries 🔐') : t('গুপ্ত সংকেত আজ ধরা দিল না', 'The secret code got away today'),
        }), ctx.reduced ? 0 : 350);
    }

    const map = { Backspace: () => { const i = now.map((v) => v !== null).lastIndexOf(true); if (i >= 0) take(i); }, Enter: (e) => { if (e.target.tagName === 'BUTTON') return false; submit(); return true; } };
    pal.forEach((_, i) => { map[i + 1] = () => place(i); map['০১২৩৪৫৬৭৮৯'[i + 1]] = () => place(i); });
    ctx.keys(map);
    draw();
    return { redraw: draw };   // the digits switch: the tries left and the counts beside each try are written again
};

hpArcade.mount('gupto-songket', {
    /* a free game: a new chance code every time; a stage of the পথ: its own seeded code, the same for everyone */
    init: (stage, ctx) => play(stage, ctx, RULES[ctx.level] || RULES.sohoj, ctx.mode === 'path' ? ctx.rng() : ctx.random()),
    /* পাঁচমিশালি: the easy rules with six tries */
    short: (stage, ctx) => play(stage, ctx, { ...RULES.sohoj, tries: 6 }, ctx.rng()),
    RULES, code, mark,
});
