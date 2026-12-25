/* D494: দাঁড়িপাল্লা (Balance the Scale): the scale is level. Red boxes all weigh the same unknown amount; round
   weights carry their number. Work out what one box weighs and pick it from four. Three mistakes end the run.
   make() builds a scale from the answer backwards, so it always balances; fits() checks separately that both pans
   weigh the same with that answer, that no other whole number would do, and that one choice only is right
   (tests/Feature/ArcadeMathTest.php, 200 seeds a level). Drawn as SVG, logo palette. Keys: 1-4 choose. */

const sum = (list) => list.reduce((a, b) => a + b, 0);
/* split a weight into one or two round weights (so the pans are not always one lump) */
const parts = (rnd, n) => { if (n < 4 || rnd.int(2)) return [n]; const a = 1 + rnd.int(n - 1); return [a, n - a]; };
/* question number i (0…): { L: { boxes, w: [] }, R: { boxes, w: [] }, x, choices } */
const make = (rnd, level, i) => {
    for (let guard = 0; guard < 300; guard++) {
        // every fifth scale is a heavy one (worth double): bigger weights than its place in the run would give
        const grow = Math.min(i, 12) + (heavy(i) ? 6 : 0);
        let lb = 1, rb = 0, x, a;
        if (level === 'sohoj') { x = 1 + rnd.int(6 + grow); a = 1 + rnd.int(6 + grow); if (i >= 12) lb = 2 + rnd.int(2); else if (i >= 6 && rnd.int(2)) lb = 2; }
        else if (level === 'majhari') { lb = 2 + rnd.int(i >= 6 ? 3 : 2); x = 2 + rnd.int(8 + grow); a = rnd.int(4) ? 1 + rnd.int(12 + grow) : 0; }
        else { rb = 1 + rnd.int(i >= 6 ? 2 : 1); lb = rb + 1 + rnd.int(2); x = 2 + rnd.int(10 + grow); a = 1 + rnd.int(15 + grow); }
        // left: lb boxes + a; right: rb boxes + b, with b chosen so the scale is level
        const b = (lb - rb) * x + a;
        if (b > 99) continue;
        const L = { boxes: lb, w: a ? parts(rnd, a) : [] }, R = { boxes: rb, w: parts(rnd, b) };
        if (rnd.int(2)) [L.w, R.w, L.boxes, R.boxes] = [R.w, L.w, R.boxes, L.boxes];           // either pan may hold the boxes
        const pool = rnd.shuffle([x + 1, x - 1, x + 2, x - 2, x + 3, b, a || x + 5, x * 2, Math.abs(b - a) || x + 4]).filter((v, k, all) => v > 0 && v !== x && all.indexOf(v) === k);
        if (pool.length < 3) continue;
        return { L, R, x, choices: rnd.shuffle([x, ...pool.slice(0, 3)]) };
    }
    return null;
};
const heavy = (i) => i % 5 === 4;
/* the easy level is a set of twenty scales with an end; the others run until three mistakes */
const SET = 20;
/* points for one, two and three stars: the easy set tops out at 240 (16 scales of 10, 4 heavy ones of 20) */
const MARKS = { sohoj: [60, 140, 210], majhari: [50, 120, 250], kothin: [50, 120, 250] };
const weigh = (pan, x) => pan.boxes * x + sum(pan.w);
const fits = (q) => Boolean(q) && q.L.boxes !== q.R.boxes && weigh(q.L, q.x) === weigh(q.R, q.x) && Number.isInteger(q.x) && q.x > 0
    && q.choices.length === 4 && new Set(q.choices).size === 4 && q.choices.filter((c) => weigh(q.L, c) === weigh(q.R, c)).length === 1
    && q.L.boxes + q.L.w.length <= 6 && q.R.boxes + q.R.w.length <= 6;

const play = (short) => (stage, ctx) => {
    const { t, el, digits } = ctx;
    const level = ctx.level || 'sohoj';
    const limit = short || (level === 'sohoj' ? SET : 0);
    const secs = level === 'sohoj' ? 0 : level === 'majhari' ? 20 : 30;
    ctx.css(`
        .dl { display: grid; gap: .55rem; max-width: 27rem; margin-inline: auto; }
        .dl-top { display: flex; align-items: center; justify-content: space-between; font-weight: 800; }
        .dl-lives { letter-spacing: .2rem; color: var(--color-pink); font-size: 1.3rem; }
        .dl-bar { height: .6rem; overflow: hidden; border: 2px solid #fff; border-radius: 999px; }
        .dl-bar i { display: block; height: 100%; background: var(--color-red); transform-origin: left; }
        .dl svg { display: block; width: 100%; height: auto; }
        .dl svg text { font-family: var(--font-display); font-weight: 800; text-anchor: middle; dominant-baseline: central; }
        .dl-beam, .dl-pan { transition: transform .45s cubic-bezier(.3, 1.6, .5, 1); }
        .dl-beam { transform-origin: 160px 52px; transform-box: view-box; }
        .dl-q { text-align: center; font-weight: 700; color: var(--color-peach-light); min-height: 3rem; }
        .dl-pick { display: grid; grid-template-columns: 1fr 1fr; gap: .55rem; }
        .dl-pick .hp-arc-k { min-height: 64px; font-family: var(--font-display); font-size: 1.9rem; font-variant-numeric: tabular-nums; }
        .dl-pick .hp-arc-k[disabled] { opacity: .62; }
        .dl-pick .hp-arc-k.is-good { opacity: 1; border-color: #fff; background: var(--color-sky-light); }
        .dl-pick .hp-arc-k.is-bad { opacity: 1; }
        @media (prefers-reduced-motion: reduce) { .dl-beam, .dl-pan { transition: none; } }
    `);
    const rnd = ctx.random();
    const hit = ctx.milestones([50, 100, 200, 400, 800]);
    let i = 0, q = null, lives = 3, score = 0, right = 0, over = false, locked = false, due = 0, t0 = 0, shown = false;
    const livesEl = el('span', { class: 'dl-lives' });
    const count = el('span');
    const fill = el('i');
    const bar = el('div', { class: 'dl-bar', 'aria-hidden': 'true', hidden: !secs }, [fill]);
    const art = el('div');
    const msg = el('p', { class: 'dl-q', 'aria-live': 'polite' });
    const pick = el('div', { class: 'dl-pick', role: 'group', 'aria-label': t('একটা বাক্সের ওজন বাছুন', 'Choose what one box weighs') });
    stage.append(el('div', { class: 'dl' }, [el('div', { class: 'dl-top' }, [count, livesEl]), bar, art, msg, pick]));
    const s = (tag, attrs, kids) => el(tag, { svg: true, ...attrs }, kids);

    /* one pan's load as text: "? + ? + ৪" */
    const side = (pan, show) => [...Array(pan.boxes).fill(show ? digits(q.x) : '?'), ...pan.w.map((w) => digits(w))].join(' + ');
    const equation = (show) => side(q.L, show) + ' = ' + side(q.R, show);
    function pan(p, cx) {
        const items = [...Array(p.boxes).fill(null), ...p.w], kids = [];
        // the pan: two strings and a dish; items sit on the dish in rows of three, from the bottom
        kids.push(s('path', { d: 'M' + cx + ' 52 L' + (cx - 52) + ' 150 M' + cx + ' 52 L' + (cx + 52) + ' 150', stroke: 'var(--color-peach-light)', 'stroke-width': 2, fill: 'none' }));
        kids.push(s('path', { d: 'M' + (cx - 60) + ' 150 h120 a60 20 0 0 1 -120 0z', fill: 'var(--color-peach)', stroke: 'var(--color-navy)', 'stroke-width': 2 }));
        items.forEach((w, k) => {
            const rowN = Math.min(3, items.length - Math.floor(k / 3) * 3), x = cx + ((k % 3) - (rowN - 1) / 2) * 37, y = 131 - Math.floor(k / 3) * 37;
            if (w === null) kids.push(s('rect', { x: x - 16, y: y - 16, width: 32, height: 32, rx: 5, fill: 'var(--color-red)', stroke: '#fff', 'stroke-width': 2 }), s('text', { x, y: y + 1, fill: '#fff', 'font-size': 19, text: shown ? digits(q.x) : '?' }));
            else kids.push(s('rect', { x: x - 5, y: y - 21, width: 10, height: 7, rx: 2, fill: 'var(--color-peach-deep)', stroke: 'var(--color-navy)', 'stroke-width': 1.5 }), s('circle', { cx: x, cy: y + 1, r: 16, fill: 'var(--color-paper)', stroke: 'var(--color-navy)', 'stroke-width': 2 }), s('text', { x, y: y + 2, fill: 'var(--color-navy)', 'font-size': w > 9 ? 15 : 18, text: digits(w) }));
        });
        return s('g', { class: 'dl-pan' }, kids);
    }
    function draw() {
        livesEl.textContent = '♥'.repeat(lives) + '♡'.repeat(3 - lives);
        livesEl.setAttribute('aria-label', t('বাকি সুযোগ ' + digits(lives), lives + ' lives left'));
        count.textContent = (heavy(i) ? '★ ' + t('ভারী পাল্লা ', 'Heavy scale ') : t('পাল্লা ', 'Scale ')) + digits(i + 1) + (limit ? ' / ' + digits(limit) : '') + (heavy(i + 1) && (!limit || i + 1 < limit) ? t(' · পরেরটা ভারী ★', ' · a heavy one next ★') : '');
        art.replaceChildren(s('svg', { viewBox: '0 0 320 196', role: 'img', 'aria-label': t('পাল্লা সমান: ', 'The scale is level: ') + equation(false) }, [
            s('path', { d: 'M160 52 L138 188 h44z', fill: 'var(--color-sky)', stroke: 'var(--color-navy)', 'stroke-width': 2 }),
            s('rect', { x: 112, y: 184, width: 96, height: 9, rx: 4, fill: 'var(--color-sky)', stroke: 'var(--color-navy)', 'stroke-width': 2 }),
            pan(q.L, 62), pan(q.R, 258),
            s('g', { class: 'dl-beam' }, [s('rect', { x: 56, y: 47, width: 208, height: 10, rx: 5, fill: 'var(--color-peach-light)', stroke: 'var(--color-navy)', 'stroke-width': 2 }), s('circle', { cx: 160, cy: 52, r: 9, fill: 'var(--color-red)', stroke: '#fff', 'stroke-width': 2 })]),
        ]));
        ctx.score(score);
    }
    /* the scale as it would hang with `v` in the boxes: level, or down on the heavier side */
    function tilt(v) {
        const d = Math.sign(weigh(q.L, v) - weigh(q.R, v)), pans = art.querySelectorAll('.dl-pan');
        art.querySelector('.dl-beam').style.transform = 'rotate(' + -d * 7 + 'deg)';
        pans[0].style.transform = 'translateY(' + d * 12 + 'px)'; pans[1].style.transform = 'translateY(' + -d * 12 + 'px)';
    }
    function ask() {
        q = make(rnd, level, i);
        locked = false; shown = false;
        draw();
        msg.textContent = heavy(i) ? t('ভারী পাল্লা: পয়েন্ট দ্বিগুণ! একটা লাল বাক্সের ওজন কত?', 'A heavy scale: double points! What does one red box weigh?') : i ? t('একটা লাল বাক্সের ওজন কত?', 'What does one red box weigh?') : t('পাল্লা সমান। সব লাল বাক্সের ওজন একই। একটা বাক্সের ওজন কত?', 'The scale is level. Every red box weighs the same. What does one weigh?');
        // each new thing is said as it comes
        if (i === 6) ctx.toast(level === 'kothin' ? t('এবার দু\'দিকেই বেশি বাক্স!', 'More boxes on both pans now!') : level === 'sohoj' ? t('এবার দুটো বাক্সও আসবে!', 'Two boxes can come now!') : t('এবার বাক্স বেশি!', 'More boxes now!'));
        else if (i === 12) ctx.toast(level === 'sohoj' ? t('এবার দুটো-তিনটে বাক্স, ওজনও বড়!', 'Two or three boxes now, and bigger weights!') : t('ওজন এবার সবচেয়ে বড়!', 'The biggest weights now!'));
        else if (i === 3 && !short) ctx.toast(t('ওজন বাড়ছে!', 'The weights are growing!'));
        pick.replaceChildren(...q.choices.map((c, k) => el('button', { type: 'button', class: 'hp-arc-k', text: digits(c), onclick: () => answer(k) })));
        if (secs && i > 0) {
            t0 = Date.now();
            fill.style.transition = 'none'; fill.style.transform = 'scaleX(1)'; void fill.offsetWidth;
            fill.style.transition = 'transform ' + secs + 's linear'; fill.style.transform = 'scaleX(0)';
            clearTimeout(due); due = ctx.later(() => answer(-1), secs * 1000);
        }
    }
    function answer(k) {
        if (over || locked) return;
        ctx.start();
        locked = true;
        clearTimeout(due);
        const w = getComputedStyle(fill).transform; fill.style.transition = 'none'; fill.style.transform = w;
        const ok = k >= 0 && q.choices[k] === q.x;
        [...pick.children].forEach((b, j) => { b.disabled = true; if (q.choices[j] === q.x) b.classList.add('is-good'); else if (j === k) b.classList.add('is-bad'); });
        if (ok) {
            const fast = secs && t0 ? Math.max(0, Math.round(5 * (1 - (Date.now() - t0) / (secs * 1000)))) : 0;
            const gain = (10 + fast) * (heavy(i) ? 2 : 1);
            score += gain; right++;
            shown = true; draw();
            ctx.sound('good'); ctx.haptic(12);
            msg.textContent = t('ঠিক! ', 'Right! ') + equation(true) + (heavy(i) ? t(' · ভারী পাল্লা +' + digits(gain), ' · heavy scale +' + gain) : fast ? t(' · চটপট +' + digits(fast), ' · quick +' + fast) : '');
            hit(score);
        } else {
            lives--;
            if (k >= 0) tilt(q.choices[k]);                              // the scale shows why: it tips to the heavier pan
            ctx.sound('bad'); ctx.haptic(40);
            msg.textContent = (k < 0 ? t('সময় শেষ। ', 'Out of time. ') : t(digits(q.choices[k]) + ' হলে পাল্লা হেলে যায়। ', 'With ' + q.choices[k] + ' the scale tips. ')) + t('বাক্স = ' + digits(q.x) + ': ', 'Box = ' + q.x + ': ') + equation(true);
            livesEl.textContent = '♥'.repeat(lives) + '♡'.repeat(3 - lives);
        }
        ctx.announce(msg.textContent);
        ctx.score(score);
        i++;
        if (lives <= 0 || (limit && i >= limit)) { over = true; ctx.later(end, ok ? 800 : 2300); return; }
        ctx.later(ask, ok ? 1100 : 2600);
    }
    function end() {
        const marks = MARKS[level] || MARKS.majhari, stars = marks.filter((m) => score >= m).length, need = stars < 3 ? marks[stars] - score : 0;
        ctx.finish({
            score, won: right > 0, stars, detail: { right, asked: i },
            title: lives > 0 && !short && right === i ? t(digits(i) + 'টাই ঠিক!', 'All ' + i + ' right!') : lives > 0 ? t('পাল্লা আপনার হাতে!', 'You have the knack!') : right ? t(digits(right) + 'টা পাল্লা মিলিয়েছেন', right + ' scales balanced') : t('এবার হল না', 'Not this time'),
            text: need ? t('আর ' + digits(need) + ' পয়েন্টে ' + (stars ? 'পরের' : 'প্রথম') + ' তারা।', need + ' more points for ' + (stars ? 'the next' : 'the first') + ' star.') : t('তিন তারার দৌড়!', 'A three-star run!'),
            share: t(digits(right) + 'টা পাল্লার অজানা ওজন বার করলাম ⚖', 'I found the unknown weight on ' + right + ' scales ⚖'),
            card: right ? t(digits(right) + 'টা পাল্লা', right + ' scales') : null,
        });
    }
    const key = (n) => () => answer(n - 1);
    ctx.keys({ 1: key(1), 2: key(2), 3: key(3), 4: key(4) });
    ask();
    return { redraw: () => { draw(); [...pick.children].forEach((b, j) => { b.textContent = digits(q.choices[j]); }); } };
};

hpArcade.mount('daripalla', { init: play(0), short: play(8), make, fits, heavy, SET, MARKS });
