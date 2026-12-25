/* D494: টাকা গোনো (Count the Money): make the amount with rupee coins and notes. Ten amounts a round; the right
   total earns 10, and doing it with the fewest pieces 5 more. Denominations are India's own in everyday use:
   coins of ₹1, ₹2, ₹5, ₹10 and notes of ₹10, ₹20, ₹50, ₹100, ₹200, ₹500 (a level uses some of them).
   make() picks the amount; fewest() works out by trying every amount below it (not by a greedy guess) how few
   pieces can do; fits() re-checks both (tests/Feature/ArcadeMathTest.php, 200 seeds a level).
   Drawn with plain shapes in the logo palette: not pictures of real notes. Keys: 1-8 add a piece, Backspace takes one back. */

/* the tray of a level: [value, coin?] */
const TRAY = {
    sohoj: [[1, 1], [2, 1], [5, 1], [10, 1]],
    majhari: [[1, 1], [2, 1], [5, 1], [10, 0], [20, 0], [50, 0], [100, 0]],
    kothin: [[1, 1], [2, 1], [5, 1], [10, 0], [20, 0], [50, 0], [100, 0], [200, 0]],
};
/* the fewest pieces of `values` that add up to `amount` (every smaller amount is worked out first) */
const fewest = (amount, values) => {
    const best = [0];
    for (let a = 1; a <= amount; a++) { best[a] = Infinity; for (const v of values) if (v <= a && best[a - v] + 1 < best[a]) best[a] = best[a - v] + 1; }
    return best[amount];
};
/* amount number i (0-9) of a level: { target, min, price?, paid? } */
const make = (rnd, level, i) => {
    const values = TRAY[level].map((x) => x[0]);
    let q;
    if (level === 'sohoj') q = { target: (i < 3 ? 3 : i < 7 ? 8 : 15) + rnd.int(i < 3 ? 7 : i < 7 ? 12 : 15) };                      // 3-9, 8-19, 15-29
    else if (level === 'majhari') q = { target: (i < 3 ? 11 : i < 7 ? 40 : 120) + rnd.int(i < 3 ? 39 : i < 7 ? 110 : 280) };         // 11-49, 40-149, 120-399
    else { const paid = i < 3 ? 50 : i < 6 ? 100 : i < 8 ? 200 : 500, price = Math.ceil(paid * .12) + rnd.int(Math.floor(paid * .85)); q = { paid, price, target: paid - price }; }
    q.min = fewest(q.target, values);
    return q;
};
const fits = (q, level) => { const values = TRAY[level].map((x) => x[0]); return q.target > 0 && Number.isInteger(q.target) && q.min === fewest(q.target, values) && q.min >= 1 && q.min <= 12 && (!q.paid || (q.price > 0 && q.price < q.paid && q.paid - q.price === q.target)); };

const play = (rounds) => (stage, ctx) => {
    const { t, el, digits } = ctx;
    const level = ctx.level || 'sohoj', tray = TRAY[level];
    ctx.css(`
        .tg { display: grid; gap: .55rem; max-width: 27rem; margin-inline: auto; }
        .tg-top { display: flex; align-items: center; justify-content: space-between; font-weight: 800; }
        .tg-ask { text-align: center; font-weight: 700; color: var(--color-peach-light); }
        .tg-goal { display: flex; align-items: baseline; justify-content: center; gap: .5rem; font-family: var(--font-display); }
        .tg-goal b { border: 2px solid #fff; border-radius: 1rem; background: var(--color-red); padding: .1rem 1rem; font-size: 2.3rem; line-height: 1.2; color: #fff; font-variant-numeric: tabular-nums; }
        .tg-plate { min-height: 7.4rem; display: flex; flex-wrap: wrap; align-content: center; align-items: center; justify-content: center; gap: .3rem; border: 2px dashed var(--color-peach); border-radius: 1rem; padding: .4rem; }
        .tg-plate > p { color: var(--color-peach-light); font-weight: 700; }
        .tg-now { text-align: center; font-weight: 800; min-height: 1.5rem; color: var(--color-peach); font-variant-numeric: tabular-nums; }
        .tg-now.is-over { color: var(--color-pink); }
        .tg-tray { display: grid; grid-template-columns: repeat(4, 1fr); gap: .45rem; justify-items: center; }
        .tg-p { display: grid; min-width: 0; place-items: center; border: 2px solid var(--color-navy); background: var(--bg); padding: 0; color: var(--color-navy); font-family: var(--font-display); font-size: 1.15rem; font-variant-numeric: tabular-nums; box-shadow: 0 3px 0 rgba(0,0,0,.45); }
        .tg-p.is-coin { width: 58px; height: 58px; border-radius: 50%; outline: 2px dashed var(--color-navy); outline-offset: -7px; }
        .tg-p.is-note { width: 100%; max-width: 86px; height: 58px; border-radius: .5rem; background-image: linear-gradient(90deg, rgba(19,33,44,.18) 0 7px, transparent 7px calc(100% - 7px), rgba(19,33,44,.18) calc(100% - 7px)); }
        .tg-plate .tg-p.is-coin { width: 46px; height: 46px; font-size: .95rem; outline-offset: -6px; }
        .tg-plate .tg-p.is-note { width: 66px; height: 46px; font-size: .95rem; }
        .tg-acts { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; }
        .tg-acts .hp-arc-k { font-size: .95rem; }
    `);
    const rnd = ctx.random();
    const BG = { 1: 'var(--color-peach)', 2: 'var(--color-peach-light)', 5: 'var(--color-peach-deep)', 10: level === 'sohoj' ? 'var(--color-paper)' : 'var(--color-peach-light)', 20: 'var(--color-sky-tint)', 50: 'var(--color-sky-light)', 100: 'var(--color-paper)', 200: 'var(--color-peach)', 500: 'var(--color-pink)' };
    const rs = (n) => '₹' + digits(n);
    let i = 0, q = null, plate = [], score = 0, neat = 0, over = false, busy = false, since = 0;
    const count = el('span'), tally = el('span');
    const ask = el('p', { class: 'tg-ask' });
    const goal = el('b');
    const plateEl = el('div', { class: 'tg-plate', role: 'group', 'aria-label': t('আপনার দেওয়া টাকা', 'What you have put down') });
    const now = el('p', { class: 'tg-now', 'aria-live': 'polite' });
    const trayEl = el('div', { class: 'tg-tray', role: 'group', 'aria-label': t('নোট আর কয়েন', 'Notes and coins') });
    const undo = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('একটা ফেরাও', 'Take one back'), onclick: () => back() });
    const clear = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('সব সরাও', 'Clear all'), onclick: () => { if (!busy && !over) { plate = []; draw(); } } });
    stage.append(el('div', { class: 'tg' }, [el('div', { class: 'tg-top' }, [count, tally]), ask, el('div', { class: 'tg-goal' }, [goal]), plateEl, now, trayEl, el('div', { class: 'tg-acts' }, [undo, clear])]));

    const piece = ([v, coin], attrs) => el('button', { type: 'button', class: 'tg-p ' + (coin ? 'is-coin' : 'is-note'), style: '--bg: ' + BG[v], 'aria-label': rs(v) + ' ' + (coin ? t('কয়েন', 'coin') : t('নোট', 'note')), text: rs(v), ...attrs });
    const total = () => plate.reduce((a, p) => a + p[0], 0);
    function draw() {
        count.textContent = t(digits(i + 1) + ' / ' + digits(rounds), (i + 1) + ' / ' + rounds);
        tally.textContent = t('কম টুকরোয়: ' + digits(neat), 'Fewest pieces: ' + neat);
        ask.textContent = q.paid ? t('দাম ' + rs(q.price) + ', ক্রেতা দিলেন ' + rs(q.paid) + '। ফেরত দিন:', 'It costs ' + rs(q.price) + ', the buyer gives ' + rs(q.paid) + '. Give the change:') : t('এই টাকাটা গুনে দিন:', 'Count out this amount:');
        goal.textContent = q.paid && level === 'kothin' ? '?' : rs(q.target);
        goal.setAttribute('aria-label', q.paid ? t('ফেরত', 'change') : rs(q.target));
        plateEl.replaceChildren(...(plate.length ? plate.map((p, k) => piece(p, { onclick: () => { if (busy || over) return; plate.splice(k, 1); ctx.sound('tap'); draw(); } })) : [el('p', { text: t('নিচের নোট বা কয়েনে টোকা দিন', 'Tap the notes and coins below') })]));
        trayEl.replaceChildren(...tray.map((p) => piece(p, { onclick: () => add(p) })));
        const sum = total(), gap = q.target - sum;
        now.className = 'tg-now' + (gap < 0 ? ' is-over' : '');
        // কঠিন keeps the change itself unsaid: the player does the subtraction
        now.textContent = !plate.length ? '' : level === 'kothin' ? t('দিয়েছেন ' + rs(sum), 'You have put down ' + rs(sum)) + (gap < 0 ? t(': বেশি হয়ে গেছে', ': too much') : '') : gap > 0 ? t('হল ' + rs(sum) + ' · আর ' + rs(gap) + ' চাই', rs(sum) + ' so far · ' + rs(gap) + ' to go') : gap < 0 ? t(rs(-gap) + ' বেশি হয়ে গেছে: কিছু সরান', rs(-gap) + ' too much: take some back') : '';
        undo.disabled = !plate.length; clear.disabled = !plate.length;
        ctx.score(score);
    }
    function add(p) {
        if (over || busy) return;
        if (!i && !plate.length && !score) since = performance.now();      // the first amount's seconds run from the first tap
        ctx.start();
        if (plate.length >= 14) { ctx.toast(t('অনেক টুকরো হয়ে গেল: বড় নোট নিন', 'That is a lot of pieces: use bigger ones')); return; }
        plate.push(p);
        ctx.sound('tap'); ctx.haptic(8);
        draw();
        plateEl.lastElementChild.classList.add('hp-arc-pop');
        const sum = total();
        if (sum > q.target) { ctx.sound('bad'); plateEl.classList.remove('hp-arc-shake'); void plateEl.offsetWidth; plateEl.classList.add('hp-arc-shake'); return; }
        if (sum !== q.target) return;
        busy = true;
        // D496: up to ten more for speed (one less a second), so that two careful players do not both stand at 150; never on the easy level, which has no clock
        const best = plate.length === q.min, quick = level === 'sohoj' ? 0 : Math.max(0, 10 - Math.floor((performance.now() - since) / 1000)), gain = 10 + (best ? 5 : 0) + quick;
        score += gain; if (best) neat++;
        goal.textContent = rs(q.target);
        ctx.sound('good'); ctx.haptic(best ? [15, 30, 15] : 12);
        now.className = 'tg-now';
        now.textContent = best ? t('ঠিক ' + rs(q.target) + ', সবচেয়ে কম ' + digits(q.min) + 'টা টুকরোয়! +' + digits(gain), 'Exactly ' + rs(q.target) + ' with the fewest pieces (' + q.min + ')! +' + gain) : t('ঠিক ' + rs(q.target) + ' · ' + digits(plate.length) + 'টা লাগল, ' + digits(q.min) + 'টায়ও হয়! +' + digits(gain), 'Exactly ' + rs(q.target) + ' · you used ' + plate.length + ', ' + q.min + ' would do! +' + gain);
        ctx.announce(now.textContent);
        ctx.score(score);
        tally.textContent = t('কম টুকরোয়: ' + digits(neat), 'Fewest pieces: ' + neat);
        i++;
        ctx.later(() => { busy = false; if (i >= rounds) return end(); next(); }, best ? 1100 : 1900);
    }
    function back() { if (over || busy || !plate.length) return; plate.pop(); ctx.sound('tap'); draw(); }
    function next() { q = make(rnd, level, Math.round(i * 10 / rounds)); plate = []; since = performance.now(); draw(); if (i === Math.ceil(rounds * .3) || i === Math.ceil(rounds * .7)) ctx.toast(t('এবার অঙ্ক বড়!', 'Bigger amounts now!')); }
    function end() {
        over = true;
        const stars = neat >= rounds ? 3 : neat >= Math.ceil(rounds * .6) ? 2 : 1;
        ctx.finish({
            score, won: true, stars, detail: { neat },
            title: neat >= rounds ? t('পাকা ক্যাশিয়ার!', 'A proper cashier!') : t('হিসেব মিলেছে', 'The till balances'),
            text: neat >= rounds ? t('প্রতিটাই সবচেয়ে কম টুকরোয়।', 'Every amount with the fewest pieces.') : t(digits(rounds) + 'টার মধ্যে ' + digits(neat) + 'টা সবচেয়ে কম টুকরোয়। সব ক\'টা পারলে তিনটে তারা।', neat + ' of ' + rounds + ' with the fewest pieces. All of them earns three stars.'),
            share: t(digits(rounds) + 'টা অঙ্কের টাকা গুনে দিলাম, ' + digits(neat) + 'টা সবচেয়ে কম নোট-কয়েনে ₹', 'Counted out ' + rounds + ' amounts, ' + neat + ' with the fewest notes and coins ₹'),
            card: t(digits(neat) + '/' + digits(rounds) + ' কম টুকরোয়', neat + '/' + rounds + ' with the fewest'),
        });
    }
    const map = { Backspace: back, Delete: back };
    tray.forEach((p, k) => { map[k + 1] = () => add(p); map['০১২৩৪৫৬৭৮৯'[k + 1]] = () => add(p); });
    ctx.keys(map);
    next();
    return { redraw: draw };
};

hpArcade.mount('taka-gono', { init: play(10), short: play(5), make, fits, fewest, TRAY });
