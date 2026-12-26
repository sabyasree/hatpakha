/* D494: টাকা গোনো (Count the Money): a shop counter. Things are bought, money is counted out with rupee coins and
   notes. Reworked after the play-test (ten untimed sums, the same "largest first" motion, amounts coming twice):
   - সহজ: you buy ten things, no clock; from the sixth your purse holds only so many of each coin, so "largest
     first" no longer always works (on the 7th, 9th and 10th it never does) and the way has to be thought out;
   - মাঝারি: customers of a shop queue behind you: a clock on each payment; soon two things at once whose total you
     add up yourself (the total is hidden and the money is handed over with "দিলাম"); the run lasts until three misses;
   - কঠিন: you are the shopkeeper: price(s), the note the buyer gives, and you count out the change; a wrong change or
     a buyer who waited too long is a miss; later two things, bigger notes, and a denomination the till has run out of.
   No amount comes twice in a run. Ten points a customer, five for the fewest pieces, up to ten as a tip for speed.
   Denominations are India's own in everyday use: coins of ₹1, ₹2, ₹5, ₹10 and notes of ₹10, ₹20, ₹50, ₹100, ₹200,
   ₹500 (the buyer may pay with it). The things and their prices are the game's own shop, not a price list.
   make() builds a customer; fewest() works out by trying every amount below it (not by a greedy guess) how few
   pieces can do, also with a limited purse; fits() re-checks all of it (tests/Feature/ArcadeMathTest.php).
   Drawn with plain shapes in the logo palette: not pictures of real notes.
   Keys: 1-8 add a piece, Backspace takes one back, g hands the money over. */

/* the tray of a level: [value, coin?] */
const TRAY = {
    sohoj: [[1, 1], [2, 1], [5, 1], [10, 1]],
    majhari: [[1, 1], [2, 1], [5, 1], [10, 0], [20, 0], [50, 0], [100, 0]],
    kothin: [[1, 1], [2, 1], [5, 1], [10, 0], [20, 0], [50, 0], [100, 0], [200, 0]],
};
/* the shop: [name, English, lowest price, highest price] */
const SHOP = [
    ['লজেন্স', 'a sweet', 1, 5], ['বেলুন', 'a balloon', 2, 9], ['রবার', 'an eraser', 2, 8], ['পেনসিল', 'a pencil', 3, 10], ['ঘুড়ি', 'a kite', 5, 15], ['চা', 'tea', 5, 15],
    ['কলম', 'a pen', 5, 25], ['বিস্কুট', 'biscuits', 5, 30], ['মুড়ি', 'puffed rice', 10, 29], ['খাতা', 'a notebook', 15, 45], ['পাউরুটি', 'bread', 20, 45], ['সাবান', 'soap', 20, 48],
    ['দুধ', 'milk', 25, 35], ['চানাচুর', 'snack mix', 10, 50], ['কলা', 'bananas', 40, 70], ['রং-পেনসিল', 'colour pencils', 30, 90], ['চাল', 'rice', 45, 80], ['ডাল', 'lentils', 90, 160],
    ['টর্চ', 'a torch', 80, 200], ['গল্পের বই', 'a storybook', 60, 250], ['ছাতা', 'an umbrella', 150, 350], ['ব্যাগ', 'a bag', 250, 480],
];
/* the fewest pieces that add up to `amount`. A piece is a value, or [value, coin?, limit]: with a limit only so
   many of it may be used. Infinity when it cannot be made. */
const fewest = (amount, pieces) => {
    const best = Array(amount + 1).fill(Infinity);
    best[0] = 0;
    for (const x of pieces) {
        const [v, , lim] = Array.isArray(x) ? x : [x];
        if (lim === undefined) { for (let a = v; a <= amount; a++) if (best[a - v] + 1 < best[a]) best[a] = best[a - v] + 1; }
        else for (let k = 0; k < lim; k++) for (let a = amount; a >= v; a--) if (best[a - v] + 1 < best[a]) best[a] = best[a - v] + 1;
    }
    return best[amount];
};
/* how many pieces "largest first" uses when it takes each piece as often as the purse allows; Infinity when that way
   does not reach the amount */
const greedy = (amount, pieces) => {
    let rest = amount, n = 0;
    for (const [v, , lim] of [...pieces].sort((a, b) => b[0] - a[0])) { const k = Math.min(Math.floor(rest / v), lim ?? Infinity); rest -= k * v; n += k; }
    return rest ? Infinity : n;
};
/* what customer i (0…) of a level brings: [things, lowest total, highest total, notes the buyer may give] */
const plan = (level, i) => {
    if (level === 'sohoj') return i < 2 ? [1, 3, 9] : i < 5 ? [1, 8, 19] : [1, 6, 29];
    if (level === 'majhari') return i < 4 ? [1, 11, 99] : i < 9 ? [2, 30, 199] : [2 + (i % 2), 120, 399];
    return i < 4 ? [1, 8, 95, [50, 100]] : i < 9 ? [2, 30, 190, [100, 200]] : [2 + (i % 2), 110, 480, [200, 500]];
};
/* customer i of a level: { things: [[bn, en, price]…], total, paid?, target, hide, give, tray: [[value, coin?, limit?]…], out?, min, secs }.
   `prices` (a Map, name → price) keeps one price for a thing through a run;
   `used` (a Set of amounts) keeps an amount from coming twice in a run; `recent` (names) keeps the last few things
   from being bought again straight away. */
const make = (rnd, level, i, used, recent = [], prices = null) => {
    const [count, lo, hi, notes] = plan(level, i);
    for (let guard = 0; guard < 600; guard++) {
        const things = rnd.shuffle(SHOP.filter((x) => !recent.includes(x[0]))).slice(0, count).map(([bn, en, a, b]) => [bn, en, prices?.get(bn) ?? a + rnd.int(b - a + 1)]);
        const total = things.reduce((s, x) => s + x[2], 0);
        if (total < lo || total > hi) continue;
        const q = { things, total, target: total, hide: false, give: false, tray: TRAY[level].map((x) => [...x]), secs: 0 };
        if (level === 'sohoj' && i >= 5) {
            // the purse: only so many of each coin; on the 7th, 9th and 10th the largest-first way must not be the answer
            // (largest first, as far as the purse lets it, either gets stuck or uses more pieces than need be)
            let ok = false;
            for (let k = 0; k < 60 && !ok; k++) {
                q.tray = TRAY.sohoj.map(([v, c]) => [v, c, v >= 5 ? rnd.int(3) : rnd.int(5)]);
                const min = fewest(total, q.tray);
                ok = min <= 8 && ((i !== 6 && i < 8) || greedy(total, q.tray) !== min);
            }
            if (!ok) continue;
        }
        if (level === 'majhari') { q.hide = q.give = count > 1; q.secs = Math.max(14, 30 - i) + (count - 1) * 6; }
        if (level === 'kothin') {
            const fit = notes.filter((n) => n > total);
            if (!fit.length) continue;
            q.paid = fit.length > 1 && rnd.int(4) === 0 ? fit[1] : fit[0];
            q.target = q.paid - total; q.hide = q.give = true; q.secs = Math.max(16, 36 - i) + (count - 1) * 6;
            // from the fourteenth buyer the till has run out of one kind of note
            if (i >= 13) { q.out = rnd.pick([10, 20, 50]); q.tray = q.tray.filter((x) => x[0] !== q.out); }
        }
        if (used && used.has(q.target)) continue;
        q.min = fewest(q.target, q.tray);
        if (q.min > 10) continue;
        if (used) used.add(q.target);
        // D500: this shop has one price for a thing: what an eraser cost the first buyer of a run it costs the next
        if (prices) things.forEach((x) => prices.set(x[0], x[2]));
        return q;
    }
    return null;
};
const REAL = [1, 2, 5, 10, 20, 50, 100, 200, 500];
const fits = (q, level) => Boolean(q) && Number.isInteger(q.target) && q.target > 0 && q.things.length >= 1 && q.things.every((x) => SHOP.some((s) => s[0] === x[0] && x[2] >= s[2] && x[2] <= s[3]))
    && q.total === q.things.reduce((s, x) => s + x[2], 0) && q.tray.every((x) => REAL.includes(x[0]) && TRAY[level].some((y) => y[0] === x[0]))
    && q.min === fewest(q.target, q.tray) && q.min >= 1 && q.min <= 10
    && (q.paid ? REAL.includes(q.paid) && q.paid > q.total && q.target === q.paid - q.total && q.give && q.hide : q.target === q.total)
    && (!q.hide || q.give) && (level === 'sohoj' ? q.secs === 0 : q.secs >= 14);
/* customers served for one, two and three stars where the run is open-ended */
const MARKS = { majhari: [6, 12, 20], kothin: [5, 10, 16] };
const SET = 10;

const play = (short) => (stage, ctx) => {
    const prices = new Map();
    const { t, el, digits } = ctx;
    const level = ctx.level || 'sohoj';
    const limit = short || (level === 'sohoj' ? SET : 0);
    ctx.css(`
        .tg { display: grid; gap: .5rem; max-width: 27rem; margin-inline: auto; }
        .tg-top { display: flex; align-items: center; justify-content: space-between; gap: .5rem; font-weight: 800; }
        .tg-lives { letter-spacing: .2rem; color: var(--color-pink); font-size: 1.3rem; }
        .tg-bar { height: .6rem; overflow: hidden; border: 2px solid #fff; border-radius: 999px; }
        .tg-bar i { display: block; height: 100%; background: var(--color-red); transform-origin: left; }
        .tg-ask { display: grid; grid-template-columns: auto 1fr auto; align-items: center; gap: .6rem; border-radius: 1rem; background: rgba(255,255,255,.08); padding: .45rem .6rem; }
        .tg-queue { display: flex; align-items: flex-end; }
        .tg-queue i { display: block; width: 1.5rem; height: 1.5rem; margin-left: -.5rem; border: 2px solid var(--color-navy); border-radius: 50% 50% 45% 45%; background: var(--color-peach-light); opacity: .55; }
        .tg-queue i:first-child { width: 2.3rem; height: 2.3rem; margin-left: 0; background: var(--color-peach); opacity: 1; }
        @media (max-width: 360px) { .tg-queue { display: none; } .tg-ask { grid-template-columns: 1fr auto; } }
        /* D509: a small phone: a long request (three lines) still leaves the tool row in the first screen */
        @media (max-width: 380px) and (max-height: 680px) { .tg { gap: .3rem; } .tg-ask { padding: .3rem .5rem; } .tg-plate { min-height: 5.6rem; } }
        .tg-what { min-width: 0; font-weight: 700; line-height: 1.35; color: var(--color-peach-light); }
        .tg-what b { color: #fff; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .tg-goal { border: 2px solid #fff; border-radius: .9rem; background: var(--color-red); padding: .05rem .7rem; font-family: var(--font-display); font-size: 1.9rem; line-height: 1.25; color: #fff; font-variant-numeric: tabular-nums; }
        .tg-plate { min-height: 6.2rem; display: flex; flex-wrap: wrap; align-content: center; align-items: center; justify-content: center; gap: .3rem; border: 2px dashed var(--color-peach); border-radius: 1rem; padding: .35rem; }
        .tg-plate > p { color: var(--color-peach-light); font-weight: 700; }
        .tg-now { text-align: center; font-weight: 800; min-height: 1.5rem; color: var(--color-peach); font-variant-numeric: tabular-nums; }
        .tg-now.is-over { color: var(--color-pink); }
        .tg-tray { display: grid; grid-template-columns: repeat(4, 1fr); gap: .45rem; justify-items: center; }
        .tg-p { position: relative; display: grid; min-width: 0; place-items: center; border: 2px solid var(--color-navy); background: var(--bg); padding: 0; color: var(--color-navy); font-family: var(--font-display); font-size: 1.15rem; font-variant-numeric: tabular-nums; box-shadow: 0 3px 0 rgba(0,0,0,.45); }
        .tg-p.is-coin { width: 58px; height: 58px; border-radius: 50%; outline: 2px dashed var(--color-navy); outline-offset: -7px; }
        .tg-p.is-note { width: 100%; max-width: 86px; height: 58px; border-radius: .5rem; background-image: linear-gradient(90deg, rgba(19,33,44,.18) 0 7px, transparent 7px calc(100% - 7px), rgba(19,33,44,.18) calc(100% - 7px)); }
        .tg-p[disabled] { opacity: .62; box-shadow: none; }
        .tg-p small { position: absolute; top: -8px; right: -6px; min-width: 1.6rem; border: 2px solid var(--color-navy); border-radius: 999px; background: #fff; padding: 0 .2rem; font-family: var(--font-sans); font-size: .85rem; font-weight: 800; line-height: 1.3; color: var(--color-navy); }
        .tg-plate .tg-p.is-coin { width: 46px; height: 46px; font-size: .95rem; outline-offset: -6px; }
        .tg-plate .tg-p.is-note { width: 66px; height: 46px; font-size: .95rem; }
        .tg-acts { display: grid; grid-auto-flow: column; grid-auto-columns: 1fr; gap: .5rem; }
        .tg-acts .hp-arc-k { min-width: 0; font-size: .95rem; }
        .tg-acts .hp-arc-k.is-red { font-size: 1.1rem; }
    `);
    const rnd = ctx.random();
    const hit = ctx.milestones([100, 250, 500]);
    const BG = { 1: 'var(--color-peach)', 2: 'var(--color-peach-light)', 5: 'var(--color-peach-deep)', 10: level === 'sohoj' ? 'var(--color-paper)' : 'var(--color-peach-light)', 20: 'var(--color-sky-tint)', 50: 'var(--color-sky-light)', 100: 'var(--color-paper)', 200: 'var(--color-peach)', 500: 'var(--color-pink)' };
    const rs = (n) => '₹' + digits(n);
    const used = new Set(), recent = [];
    let i = 0, q = null, plate = [], score = 0, neat = 0, served = 0, till = 0, lives = 3, over = false, busy = false, t0 = 0, due = 0, shown = false;
    const count = el('span'), tally = el('span'), livesEl = el('span', { class: 'tg-lives' });
    const fill = el('i');
    const bar = el('div', { class: 'tg-bar', 'aria-hidden': 'true', hidden: level === 'sohoj' }, [fill]);
    const what = el('p', { class: 'tg-what' });
    const goal = el('b', { class: 'tg-goal' });
    // the queue of customers (on the easy level the player is the only buyer: one head)
    const queue = el('span', { class: 'tg-queue', 'aria-hidden': 'true' }, level === 'sohoj' ? [el('i')] : [el('i'), el('i'), el('i')]);
    const plateEl = el('div', { class: 'tg-plate', role: 'group', 'aria-label': t('আপনার দেওয়া টাকা', 'What you have put down') });
    const now = el('p', { class: 'tg-now', 'aria-live': 'polite' });
    const trayEl = el('div', { class: 'tg-tray', role: 'group', 'aria-label': t('নোট আর কয়েন', 'Notes and coins') });
    const { undo, restart: clear } = ctx.tools({ undo: () => back(), restart: () => { if (!busy && !over) { plate = []; draw(); } } }).btn;
    const giveBtn = el('button', { type: 'button', class: 'hp-arc-k is-red', text: t('দিলাম', 'Hand over'), onclick: () => give() });
    const acts = el('div', { class: 'tg-acts' });
    stage.append(el('div', { class: 'tg' }, [el('div', { class: 'tg-top' }, [count, tally, livesEl]), bar, el('div', { class: 'tg-ask' }, [queue, what, goal]), plateEl, now, trayEl, acts]));
    // the line under the plate is kept as a function, so the digits switch writes it again at once
    let said = () => '';
    const say = (f, cls) => { said = f; now.className = 'tg-now' + (cls || ''); now.textContent = f(); };

    const piece = ([v, coin], attrs, kids) => el('button', { type: 'button', class: 'tg-p ' + (coin ? 'is-coin' : 'is-note'), style: '--bg: ' + BG[v], 'aria-label': rs(v) + ' ' + (coin ? t('কয়েন', 'coin') : t('নোট', 'note')), ...attrs }, [rs(v), ...(kids || [])]);
    const total = () => plate.reduce((a, p) => a + p[0], 0);
    const leftOf = (p) => (p[2] === undefined ? Infinity : p[2] - plate.filter((x) => x[0] === p[0]).length);
    function draw() {
        const who = level === 'sohoj' ? t('কেনাকাটা ', 'Purchase ') : t('ক্রেতা ', 'Customer ');
        count.textContent = who + digits(limit ? Math.min(i + 1, limit) : i + 1) + (limit ? ' / ' + digits(limit) : '');
        tally.textContent = t('কম টুকরোয়: ' + digits(neat), 'Fewest pieces: ' + neat);
        livesEl.textContent = level === 'sohoj' ? '' : '♥'.repeat(lives) + '♡'.repeat(3 - lives);
        if (level !== 'sohoj') livesEl.setAttribute('aria-label', t('বাকি সুযোগ ' + digits(lives), lives + ' lives left'));
        // what is bought, and what is asked
        const list = [];
        q.things.forEach((x, k) => { if (k) list.push(' + '); list.push(t(x[0], x[1]) + ' ', el('b', { text: rs(x[2]) })); });
        const line2 = q.paid ? [t('ক্রেতা দিলেন ', 'The buyer gives '), el('b', { text: rs(q.paid) }), t(' · ফেরত দিন', ' · give the change')]
            : [q.tray.some((x) => x[2] !== undefined) ? t('থলিতে যা আছে, তা দিয়েই দাম মেটান', 'Pay with what the purse holds') : q.hide ? t('মোট দামটা গুনে দিন', 'Count out the total') : t('দামটা গুনে দিন', 'Count out the price')];
        what.replaceChildren(...list, el('br'), ...line2);
        goal.textContent = q.hide && !shown ? '?' : rs(q.target);
        goal.setAttribute('aria-label', q.hide && !shown ? t('নিজে হিসেব করুন', 'work it out') : rs(q.target));
        plateEl.replaceChildren(...(plate.length ? plate.map((p, k) => piece(p, { onclick: () => { if (busy || over) return; plate.splice(k, 1); ctx.sound('tap'); draw(); } })) : [el('p', { text: t('নিচের নোট বা কয়েনে টোকা দিন', 'Tap the notes and coins below') })]));
        trayEl.replaceChildren(...TRAY[level].map((base) => {
            const p = q.tray.find((x) => x[0] === base[0]);
            if (!p) return piece(base, { disabled: true, 'aria-label': rs(base[0]) + t(': ফুরিয়েছে', ': none left') }, [el('small', { text: t('নেই', 'out') })]);
            const left = leftOf(p);
            return piece(p, { disabled: left <= 0, onclick: () => add(p) }, left === Infinity ? [] : [el('small', { text: '×' + digits(Math.max(0, left)) })]);
        }));
        acts.replaceChildren(...(q.give ? [giveBtn] : []));
        undo.disabled = clear.disabled = !plate.length;
        giveBtn.disabled = !plate.length;
        if (!busy) {
            const sum = total(), gap = q.target - sum;
            // where the amount is hidden the player does the sum: only what was put down is said
            if (!plate.length) say(() => '');
            else if (q.hide) say(() => t('দিয়েছেন ' + rs(sum) + ' · ঠিক মনে হলে "দিলাম"', 'You have put down ' + rs(sum) + ' · press "Hand over" when it is right'));
            else if (gap > 0) say(() => t('হল ' + rs(sum) + ' · আর ' + rs(gap) + ' চাই', rs(sum) + ' so far · ' + rs(gap) + ' to go'));
            else if (gap < 0) say(() => t(rs(-gap) + ' বেশি হয়ে গেছে: কিছু সরান', rs(-gap) + ' too much: take some back'), ' is-over');
        } else now.textContent = said();
        ctx.score(score);
    }
    function clockOn() {
        clearTimeout(due);
        if (!q.secs) return;
        t0 = performance.now();
        fill.style.transition = 'none'; fill.style.transform = 'scaleX(1)'; void fill.offsetWidth;
        fill.style.transition = 'transform ' + q.secs + 's linear'; fill.style.transform = 'scaleX(0)';
        due = ctx.later(() => miss(true), q.secs * 1000);
    }
    function clockOff() {
        clearTimeout(due);
        const w = getComputedStyle(fill).transform; fill.style.transition = 'none'; fill.style.transform = w;
    }
    function add(p) {
        if (over || busy) return;
        // the first customer waits for the first tap: the clock starts there
        if (!i && !plate.length) { ctx.start(); clockOn(); }
        if (plate.length >= 14) { ctx.toast(t('অনেক টুকরো হয়ে গেল: বড় নোট নিন', 'That is a lot of pieces: use bigger ones')); return; }
        if (leftOf(p) <= 0) return;
        plate.push(p);
        ctx.sound('tap'); ctx.haptic(8);
        draw();
        plateEl.lastElementChild.classList.add('hp-arc-pop');
        if (q.give) return;
        const sum = total();
        if (sum > q.target) { ctx.sound('bad'); plateEl.classList.remove('hp-arc-shake'); void plateEl.offsetWidth; plateEl.classList.add('hp-arc-shake'); return; }
        if (sum === q.target) right();
    }
    function give() {
        if (over || busy || !q.give || !plate.length) return;
        ctx.start();
        if (total() === q.target) right(); else miss(false);
    }
    function right() {
        busy = true; shown = true;
        const waited = q.secs && t0 ? (performance.now() - t0) / 1000 : 0;
        clockOff();
        const best = plate.length === q.min, tip = q.secs ? Math.max(0, Math.min(10, Math.round((q.secs - waited) / q.secs * 10))) : 0, gain = 10 + (best ? 5 : 0) + tip;
        score += gain; served++; till += q.total; if (best) neat++;
        ctx.sound('good'); ctx.haptic(best ? [15, 30, 15] : 12);
        const used1 = plate.length, min = q.min, target = q.target;
        say(() => (best ? t('ঠিক ' + rs(target) + ', সবচেয়ে কম ' + digits(min) + 'টা টুকরোয়!', 'Exactly ' + rs(target) + ' with the fewest pieces (' + min + ')!') : t('ঠিক ' + rs(target) + ' · ' + digits(used1) + 'টা লাগল, ' + digits(min) + 'টায়ও হয়!', 'Exactly ' + rs(target) + ' · you used ' + used1 + ', ' + min + ' would do!')) + ' +' + digits(gain) + (tip ? t(' (বকশিশ ' + digits(tip) + ')', ' (tip ' + tip + ')') : ''));
        ctx.announce(now.textContent);
        draw();
        hit(score);
        i++;
        ctx.later(next, best ? 1000 : 1700);
    }
    function miss(late) {
        if (over || busy) return;
        busy = true; shown = true; lives--;
        clockOff();
        ctx.sound('bad'); ctx.haptic(40);
        const sum = total(), target = q.target, paid = q.paid, price = q.total;
        say(() => (late ? t('দেরি হয়ে গেল, ক্রেতা ফিরে গেলেন। ', 'Too slow: the customer left. ') : t('হিসেব মিলল না: দিয়েছিলেন ' + rs(sum) + '। ', 'That was not right: you gave ' + rs(sum) + '. '))
            + (paid ? t(rs(paid) + ' − ' + rs(price) + ' = ' + rs(target), rs(paid) + ' − ' + rs(price) + ' = ' + rs(target)) : t('মোট দাম ' + rs(target), 'The total was ' + rs(target))), ' is-over');
        ctx.announce(now.textContent);
        draw();
        plateEl.classList.remove('hp-arc-shake'); void plateEl.offsetWidth; plateEl.classList.add('hp-arc-shake');
        i++;
        ctx.later(next, 2400);
    }
    function back() { if (over || busy || !plate.length) return; plate.pop(); ctx.sound('tap'); draw(); }
    function next() {
        if (over) return;
        if (lives <= 0 || (limit && i >= limit)) return end();
        const before = q;
        q = make(rnd, level, short ? Math.round(i * SET / short) : i, used, recent, prices);
        if (!q) { used.clear(); q = make(rnd, level, i, used, [], prices); }
        if (!q) q = make(rnd, level, i, null);
        recent.push(...q.things.map((x) => x[0]));
        recent.splice(0, Math.max(0, recent.length - 6));
        plate = []; busy = false; shown = false;
        draw();
        queue.firstChild.classList.remove('hp-arc-pop'); void queue.offsetWidth; queue.firstChild.classList.add('hp-arc-pop');
        // each new thing is said as it comes
        if (before && !short) {
            const purse = (x) => x.tray.some((p) => p[2] !== undefined);
            if (purse(q) && !purse(before)) ctx.toast(t('এবার থলিতে গোনা-গুনতি কয়েন: যা আছে তাই দিয়ে মেটান!', 'Now the purse holds only so many coins: pay with what is there!'));
            else if (q.things.length > before.things.length && q.things.length === 2) ctx.toast(t('এবার দুটো জিনিস: দাম নিজে যোগ করুন!', 'Two things now: add the prices yourself!'));
            else if (q.out && !before.out) ctx.toast(t('খুচরো কমছে: এক রকম নোট ফুরিয়েছে!', 'The till is running low: one kind of note is out!'));
            else if (level !== 'sohoj' && i === 9) ctx.toast(t('এবার বড় অঙ্ক!', 'Bigger amounts now!'));
            else if (level === 'sohoj' && i === 2) ctx.toast(t('এবার দাম একটু বেশি!', 'A little dearer now!'));
        }
        if (i) clockOn();
    }
    function end() {
        if (over) return;
        over = true; clearTimeout(due);
        const marks = MARKS[level], stars = level === 'sohoj' || short ? (neat >= i ? 3 : neat >= Math.ceil(i * .6) ? 2 : 1) : marks.filter((m) => served >= m).length;
        const need = marks && !short && stars < 3 ? marks[stars] - served : 0;
        ctx.finish({
            score: short ? Math.min(100, score) : score, won: served > 0, stars, detail: { served, neat, till },
            title: level === 'sohoj' || short ? (neat >= i && served ? t('পাকা হিসেবি!', 'A proper reckoner!') : t('কেনাকাটা সারা', 'The shopping is done')) : served ? t(digits(served) + ' জন ক্রেতা সামলেছেন', served + ' customers served') : t('দোকান বন্ধ', 'The shop is shut'),
            text: (level === 'sohoj' || short ? (neat >= i ? t('প্রতিটাই সবচেয়ে কম টুকরোয়।', 'Every amount with the fewest pieces.') : t(digits(i) + 'টার মধ্যে ' + digits(neat) + 'টা সবচেয়ে কম টুকরোয়। সব ক\'টা পারলে তিনটে তারা।', neat + ' of ' + i + ' with the fewest pieces. All of them earns three stars.'))
                : (need ? t('আর ' + digits(need) + ' জন ক্রেতায় ' + (stars ? 'পরের' : 'প্রথম') + ' তারা।', need + ' more customers for ' + (stars ? 'the next' : 'the first') + ' star.') : t('তিন তারার দোকানদারি!', 'Three-star shopkeeping!')) + t(' কম টুকরোয় ' + digits(neat) + ' বার।', ' Fewest pieces ' + neat + ' times.'))
                + (till ? t(' মোট বিক্রি ' + rs(till) + '।', ' Sales in all: ' + rs(till) + '.') : ''),
            share: level === 'kothin' ? t('দোকানে ' + digits(served) + ' জন ক্রেতাকে ঠিক খুচরো ফেরত দিলাম ₹', 'Gave ' + served + ' customers the right change ₹') : t(digits(served) + ' বার ঠিক টাকা গুনে দিলাম, ' + digits(neat) + ' বার সবচেয়ে কম নোট-কয়েনে ₹', 'Counted out ' + served + ' amounts, ' + neat + ' with the fewest notes and coins ₹'),
            card: level === 'sohoj' || short ? t(digits(neat) + '/' + digits(i) + ' কম টুকরোয়', neat + '/' + i + ' with the fewest') : served ? t(digits(served) + ' জন ক্রেতা', served + ' customers') : null,
        });
    }
    const map = { Backspace: back, Delete: back, g: () => (q.give ? give() : false) };
    TRAY[level].forEach((base, k) => { const press = () => { const p = q.tray.find((x) => x[0] === base[0]); if (p) add(p); }; map[k + 1] = press; map['০১২৩৪৫৬৭৮৯'[k + 1]] = press; });
    ctx.keys(map);
    next();
    if (ctx.test) stage.hp = { q: () => q };
    return { redraw: draw };
};

hpArcade.mount('taka-gono', { init: play(0), short: play(5), make, fits, fewest, greedy, plan, TRAY, SHOP, MARKS });
