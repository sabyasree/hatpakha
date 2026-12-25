/* D494: ২৪ বানাও (Make 24): four numbers on the table; join them two at a time with + − × ÷ until one number is
   left, and that number must be 24. All four are used. A run is two minutes: as many tables as you can.
   Every table is solved here before it is shown (solve() below): none without an answer ever reaches the player,
   and a player's own bag of tables (ctx.bag) gives none twice until all have come.
   Tap a number, a sign, another number. Keys: 1-4 pick a tile, + - * / the sign, Backspace undoes, S skips. */

const GOAL = 24;
const apply = (a, b, o) => {
    const hi = Math.max(a, b), lo = Math.min(a, b);
    if (o === '+') return hi + lo;
    if (o === '*') return hi * lo;
    if (o === '-') return hi - lo > 0 ? hi - lo : null;                 // never zero or less
    return lo > 0 && hi % lo === 0 ? hi / lo : null;                    // never a fraction
};
/* the steps that turn `nums` into 24 using every number, or null */
const solve = (nums, ops) => {
    if (nums.length === 1) return nums[0] === GOAL ? [] : null;
    for (let i = 0; i < nums.length; i++) for (let j = i + 1; j < nums.length; j++) for (const o of ops) {
        const v = apply(nums[i], nums[j], o);
        if (v === null) continue;
        const rest = solve([...nums.filter((_, k) => k !== i && k !== j), v], ops);
        if (rest) return [[Math.max(nums[i], nums[j]), o, Math.min(nums[i], nums[j]), v], ...rest];
    }
    return null;
};
const ALL = ['+', '-', '*', '/'];
/* the tables of a level, in a fixed order: সহজ 1-6, done without dividing; মাঝারি 1-9; কঠিন 1-13 with at least one number over 9,
   and no way through without dividing or without a subtraction */
const tables = (level) => {
    const top = level === 'sohoj' ? 6 : level === 'majhari' ? 9 : 13, out = [];
    for (let a = 1; a <= top; a++) for (let b = a; b <= top; b++) for (let c = b; c <= top; c++) for (let d = c; d <= top; d++) {
        const n = [a, b, c, d];
        if (level === 'sohoj') { if (solve(n, ['+', '-', '*'])) out.push(n); }
        else if (level === 'majhari') { if (d > 6 && solve(n, ALL)) out.push(n); }
        else if (d > 9 && solve(n, ALL) && !solve(n, ['+', '*'])) out.push(n);
    }
    return out;
};

const play = (secs) => (stage, ctx) => {
    const { t, el, digits } = ctx;
    const SIGN = { '+': '+', '-': '−', '*': '×', '/': '÷' };
    const NAME = { '+': t('যোগ', 'plus'), '-': t('বিয়োগ', 'minus'), '*': t('গুণ', 'times'), '/': t('ভাগ', 'divided by') };
    const level = ctx.level || 'sohoj';
    const ops = level === 'sohoj' ? ['+', '-', '*'] : ALL;
    ctx.css(`
        .c24 { display: grid; gap: .6rem; max-width: 27rem; margin-inline: auto; }
        .c24-top { display: flex; align-items: center; gap: .7rem; }
        .c24-coin { display: grid; width: 4.6rem; height: 4.6rem; flex: none; place-items: center; border: 3px dashed var(--color-navy); border-radius: 50%; background: var(--color-peach); box-shadow: 0 0 0 3px var(--color-peach); color: var(--color-navy); font-family: var(--font-display); font-size: 2.1rem; line-height: 1; }
        .c24-side { flex: 1; min-width: 0; }
        .c24-side p { font-weight: 700; color: var(--color-peach-light); }
        .c24-bar { margin-top: .35rem; height: .7rem; overflow: hidden; border: 2px solid #fff; border-radius: 999px; }
        .c24-bar i { display: block; height: 100%; background: var(--color-red); transform-origin: left; transition: transform 1s linear; }
        .c24-nums { display: grid; grid-template-columns: 1fr 1fr; gap: .55rem; }
        .c24-nums .hp-arc-k { min-height: 76px; background: var(--color-peach); font-family: var(--font-display); font-size: 2.2rem; font-variant-numeric: tabular-nums; }
        .c24-nums .hp-arc-k.is-made:not([aria-pressed="true"]) { background: var(--color-peach-light); }
        .c24-nums .c24-gone { min-height: 76px; border: 2px dashed rgba(255,255,255,.3); border-radius: .8rem; }
        .c24-ops { display: grid; grid-auto-flow: column; grid-auto-columns: 1fr; gap: .5rem; }
        .c24-ops .hp-arc-k { min-height: 56px; border-radius: 999px; background: var(--color-sky); font-family: var(--font-display); font-size: 1.8rem; }
        .c24-ops .hp-arc-k[aria-pressed="true"] { background: var(--color-red); }
        .c24-work { min-height: 1.6rem; text-align: center; font-weight: 700; font-variant-numeric: tabular-nums; color: var(--color-peach-light); }
        .c24-acts { display: grid; grid-template-columns: repeat(3, 1fr); gap: .5rem; }
        .c24-acts .hp-arc-k { font-size: .95rem; }
    `);
    const list = tables(level);
    const next = ctx.bag('t-' + level, list.length);
    const rnd = ctx.random();
    let slots, first, op, history, lines, hinted, solved = 0, score = 0, run = 0, over = false, clock = null, left = secs;
    const hit = ctx.milestones([50, 100, 200, 400]);

    const info = el('p', { 'aria-live': 'polite' });
    const fill = el('i');
    const nums = el('div', { class: 'c24-nums', role: 'group', 'aria-label': t('সংখ্যা', 'Numbers') });
    const opsRow = el('div', { class: 'c24-ops', role: 'group', 'aria-label': t('চিহ্ন', 'Signs') });
    const work = el('p', { class: 'c24-work' });
    const undo = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('ফেরাও', 'Undo'), onclick: () => back() });
    const hint = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('ইশারা', 'Hint'), onclick: () => showHint() });
    const skip = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('অন্যটা দাও', 'Skip'), onclick: () => pass() });
    stage.append(el('div', { class: 'c24' }, [
        el('div', { class: 'c24-top' }, [el('div', { class: 'c24-coin', 'aria-label': t('লক্ষ্য ২৪', 'Target 24') }, [el('span')]), el('div', { class: 'c24-side' }, [info, el('div', { class: 'c24-bar', 'aria-hidden': 'true' }, [fill])])]),
        nums, opsRow, work, el('div', { class: 'c24-acts' }, [undo, hint, skip]),
    ]));
    const coin = stage.querySelector('.c24-coin span');

    function deal() {
        slots = rnd.shuffle(list[next()]).map((v) => ({ v, made: false }));
        first = op = null; history = []; lines = []; hinted = false;
        draw(true);
    }
    const live = () => slots.filter(Boolean);
    function draw(fresh) {
        coin.textContent = digits(GOAL);
        coin.parentNode.setAttribute('aria-label', t('লক্ষ্য ' + digits(GOAL), 'Target ' + GOAL));
        nums.replaceChildren(...slots.map((x, i) => (x ? el('button', {
            type: 'button', class: 'hp-arc-k' + (x.made ? ' is-made' : '') + (fresh || x.fresh ? ' hp-arc-pop' : ''), 'aria-pressed': String(first === i), text: digits(x.v), onclick: () => tap(i),
        }) : el('span', { class: 'c24-gone' }))));
        slots.forEach((x) => { if (x) x.fresh = false; });
        opsRow.replaceChildren(...ops.map((o) => el('button', { type: 'button', class: 'hp-arc-k', 'aria-pressed': String(op === o), 'aria-label': NAME[o], text: SIGN[o], disabled: first === null, onclick: () => setOp(o) })));
        work.textContent = lines.length ? lines.map((l) => digits(l[0]) + ' ' + SIGN[l[1]] + ' ' + digits(l[2]) + ' = ' + digits(l[3])).join('  ·  ') : t('সংখ্যা → চিহ্ন → সংখ্যা। চারটেই লাগবে।', 'Number → sign → number. Use all four.');
        undo.disabled = !history.length;
        info.textContent = clock ? t(digits(solved) + 'টা মিলেছে · ' + digits(left) + ' সে.', solved + ' made · ' + left + ' s') : t('চারটে সংখ্যা দিয়ে ঠিক ' + digits(GOAL), 'Make exactly ' + GOAL + ' with all four');
        ctx.score(score);
    }
    function begin() {
        if (clock || over) return;
        ctx.start();
        clock = ctx.timer(secs, (s) => { left = s; fill.style.transform = 'scaleX(' + Math.max(0, (s - 1) / secs) + ')'; if (!over) info.textContent = t(digits(solved) + 'টা মিলেছে · ' + digits(s) + ' সে.', solved + ' made · ' + s + ' s'); }, end);
    }
    function setOp(o) { if (over || first === null || !ops.includes(o)) return false; op = op === o ? null : o; ctx.sound('tap'); draw(); return true; }
    function tap(i) {
        if (over || !slots[i]) return;
        begin();
        if (first === null || op === null || first === i) { first = first === i ? null : i; if (first === null) op = null; ctx.sound('tap'); draw(); return; }
        const a = slots[first], b = slots[i], v = apply(a.v, b.v, op);
        if (v === null) {
            ctx.sound('bad'); ctx.haptic(40);
            ctx.toast(op === '/' ? t('ভাগটা মেলে না: ভগ্নাংশ চলবে না', 'That does not divide evenly') : t('শূন্য বা তার কম হয়ে যাচ্ছে', 'That gives zero or less'));
            nums.classList.remove('hp-arc-shake'); void nums.offsetWidth; nums.classList.add('hp-arc-shake');
            return;
        }
        history.push(slots.map((x) => x && { ...x }));
        lines.push([Math.max(a.v, b.v), op, Math.min(a.v, b.v), v]);
        slots[first] = null; slots[i] = { v, made: true, fresh: true };
        first = i; op = null;
        ctx.sound('pop'); ctx.haptic(10); ctx.announce(digits(v));
        if (live().length > 1) { draw(); return; }
        if (v === GOAL) {
            solved++; run++;
            const gain = (hinted ? 5 : 10) + Math.min(10, (run - 1) * 2);
            score += gain;
            ctx.sound('good'); ctx.haptic([15, 30, 15]);
            ctx.toast(t('২৪! +' + digits(gain), '24! +' + gain).replace('২৪', digits(GOAL)), 'is-good');
            hit(score);
            deal();
        } else {
            draw();
            ctx.sound('bad');
            ctx.toast(t('হল ' + digits(v) + ', চাই ' + digits(GOAL) + '। আবার সাজান।', 'That is ' + v + ', not ' + GOAL + '. Try again.'));
            ctx.later(() => { if (!over && live().length === 1 && history.length) { slots = history[0]; history = []; lines = []; first = op = null; draw(); } }, 700);
        }
    }
    function back() {
        if (over) return;
        if (!history.length) { first = op = null; draw(); return; }
        slots = history.pop(); lines.pop(); first = op = null; ctx.sound('tap'); draw();
    }
    function showHint() {
        if (over) return;
        begin();
        const steps = solve(live().map((x) => x.v), ops);
        if (!steps) { ctx.toast(t('এই পথে আর ২৪ হয় না: এক ধাপ ফেরান', 'No way to 24 from here: undo a step')); return; }
        hinted = true;
        const s = steps[0];
        work.textContent = t('ইশারা: আগে ', 'Hint: first ') + digits(s[0]) + ' ' + SIGN[s[1]] + ' ' + digits(s[2]);
        ctx.announce(work.textContent);
    }
    function pass() {
        if (over) return;
        begin();
        run = 0;
        ctx.sound('tap');
        deal();
    }
    function end() {
        if (over) return;
        over = true;
        // an honest near-miss: one more step would have made 24
        const rest = live().map((x) => x.v);
        const close = rest.length === 2 && ops.some((o) => apply(rest[0], rest[1], o) === GOAL);
        draw();
        // the easy tables fall faster, so its stars ask for more
        const marks = level === 'sohoj' ? [4, 8, 14] : [3, 6, 10];
        const stars = marks.filter((m) => solved >= m).length;
        const toNext = stars < 3 ? marks[stars] - solved : 0;
        ctx.finish({
            score, won: solved > 0, stars, detail: { solved },
            title: solved ? t(digits(solved) + ' বার ২৪!', GOAL + ', ' + solved + ' times!').replace('২৪', digits(GOAL)) : t('সময় শেষ', 'Time is up'),
            text: (close ? t('শেষেরটায় আর এক ধাপ বাকি ছিল! ', 'The last one was a single step away! ') : '') + (toNext ? t('আর ' + digits(toNext) + 'টা মেলালেই ' + (stars ? 'আর একটা' : 'প্রথম') + ' তারা।', toNext + ' more for ' + (stars ? 'another' : 'the first') + ' star.') : t('তিন তারার দৌড়।', 'A three-star run.')),
            share: t(digits(secs) + ' সেকেন্ডে ' + digits(solved) + ' বার ২৪ বানালাম', GOAL + ' made ' + solved + ' times in ' + secs + ' seconds'),
            card: solved ? t(digits(solved) + ' বার ২৪', solved + ' × 24') : null,
        });
    }
    const pick = (n) => () => { const i = n - 1; if (slots[i]) tap(i); };
    ctx.keys({ 1: pick(1), 2: pick(2), 3: pick(3), 4: pick(4), '+': () => setOp('+'), '-': () => setOp('-'), '*': (e) => e.key === '*' && setOp('*'), x: () => setOp('*'), '/': () => setOp('/'), Backspace: back, s: pass, h: showHint });
    fill.style.transform = 'scaleX(1)';
    deal();
    return { redraw: () => draw() };
};

hpArcade.mount('chobbish-banao', { init: play(120), short: play(50), tables, solve, apply });
