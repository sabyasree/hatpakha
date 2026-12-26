/* D494: ধারা পূরণ (Next in Line): a row of numbers that follows a rule, one of them hidden; pick the hidden number
   from four. Three mistakes end the run. New kinds of rule join as the run goes on (said in play).
   make() builds a question from a rule; fits() is a separate check that the finished row really obeys that rule and
   that exactly one of the four choices is right (tests/Feature/ArcadeMathTest.php runs it over 200 seeds a level).
   Keys: 1-4 choose. */

const PRIMES = [2, 3, 5, 7, 11, 13, 17, 19, 23, 29, 31, 37, 41, 43, 47, 53, 59, 61];
/* kind → [make(rnd) → { seq, p }, fits(seq, p), rule(p, d) → [bn, en]] ; every row has six numbers */
const N = 6;
const row = (f) => Array.from({ length: N }, (_, i) => f(i));
const KINDS = {
    add: [(r, hard) => { const d = 1 + r.int(hard ? 12 : 5), a = 1 + r.int(hard ? 60 : 12); return { seq: row((i) => a + d * i), p: { d } }; },
        (s, p) => s.every((x, i) => !i || x - s[i - 1] === p.d), (p, d) => ['প্রতি ধাপে ' + d(p.d) + ' করে বাড়ে', 'Add ' + p.d + ' each step']],
    sub: [(r, hard) => { const d = 1 + r.int(hard ? 12 : 5), a = d * (N - 1) + 1 + r.int(hard ? 40 : 10); return { seq: row((i) => a - d * i), p: { d } }; },
        (s, p) => s.every((x, i) => !i || s[i - 1] - x === p.d), (p, d) => ['প্রতি ধাপে ' + d(p.d) + ' করে কমে', 'Take away ' + p.d + ' each step']],
    skip: [(r, hard) => { const k = r.pick(hard ? [3, 4, 6, 7, 8, 9, 11, 12] : [2, 5, 10]), a = 1 + r.int(hard ? 6 : 5); return { seq: row((i) => k * (a + i)), p: { k } }; },
        (s, p) => s.every((x, i) => x % p.k === 0 && (!i || x - s[i - 1] === p.k)), (p, d) => [d(p.k) + '-এর নামতা', 'The ' + p.k + ' times table']],
    mul: [(r, hard) => { const k = hard ? 2 + r.int(2) : 2, a = 1 + r.int(hard ? 4 : 3); return { seq: row((i) => a * k ** i), p: { k } }; },
        (s, p) => s.every((x, i) => !i || x === s[i - 1] * p.k), (p, d) => ['প্রতি ধাপে ' + d(p.k) + ' গুণ', 'Times ' + p.k + ' each step']],
    alt: [(r) => { const a = 1 + r.int(5), b = a + 1 + r.int(4), s0 = 1 + r.int(15); let x = s0; return { seq: row((i) => (i ? (x += i % 2 ? a : b) : x)), p: { a, b } }; },
        (s, p) => s.every((x, i) => !i || x - s[i - 1] === (i % 2 ? p.a : p.b)), (p, d) => ['একবার +' + d(p.a) + ', একবার +' + d(p.b), 'Add ' + p.a + ', then ' + p.b + ', in turn']],
    grow: [(r, hard) => { const c = hard ? 1 + r.int(3) : 1, f = 1 + r.int(3), s0 = 1 + r.int(9); let x = s0; return { seq: row((i) => (i ? (x += f + c * (i - 1)) : x)), p: { c, f } }; },
        (s, p) => s.every((x, i) => !i || x - s[i - 1] === p.f + p.c * (i - 1)), (p, d) => ['ফারাকটা প্রতি ধাপে ' + d(p.c) + ' করে বাড়ে (+' + d(p.f) + ', +' + d(p.f + p.c) + ', +' + d(p.f + 2 * p.c) + '…)', 'The gap grows by ' + p.c + ' each step (+' + p.f + ', +' + (p.f + p.c) + ', +' + (p.f + 2 * p.c) + '…)']],
    sq: [(r) => { const a = 1 + r.int(5); return { seq: row((i) => (a + i) ** 2), p: { a } }; },
        (s, p) => s.every((x, i) => x === (p.a + i) * (p.a + i)), () => ['পরপর সংখ্যার বর্গ (নিজেকে নিজে গুণ)', 'Squares of the numbers in turn']],
    fib: [(r) => { const a = 1 + r.int(5), b = 1 + r.int(6), s = [a, b]; while (s.length < N) s.push(s[s.length - 1] + s[s.length - 2]); return { seq: s, p: {} }; },
        (s) => s.every((x, i) => i < 2 || x === s[i - 1] + s[i - 2]), () => ['আগের দুটো সংখ্যার যোগফল', 'Each is the sum of the two before it']],
    cube: [(r) => { const a = 1 + r.int(4); return { seq: row((i) => (a + i) ** 3), p: { a } }; },
        (s, p) => s.every((x, i) => x === (p.a + i) ** 3), () => ['পরপর সংখ্যার ঘন (তিনবার গুণ)', 'Cubes of the numbers in turn']],
    prime: [(r) => { const a = r.int(PRIMES.length - N); return { seq: PRIMES.slice(a, a + N), p: {} }; },
        (s) => { const isP = (n) => { if (n < 2) return false; for (let k = 2; k * k <= n; k++) if (n % k === 0) return false; return true; }; return s.every((x, i) => isP(x) && (!i || !Array.from({ length: x - s[i - 1] - 1 }, (_, k) => s[i - 1] + 1 + k).some(isP))); },
        () => ['পরপর মৌলিক সংখ্যা', 'Prime numbers in turn']],
    two: [(r) => { const a = 1 + r.int(9), d = 1 + r.int(4), b = 20 + r.int(30), e = 2 + r.int(5); return { seq: row((i) => (i % 2 ? b - e * ((i - 1) / 2) : a + d * (i / 2))), p: { d, e } }; },
        (s, p) => s.every((x, i) => i < 2 || x - s[i - 2] === (i % 2 ? -p.e : p.d)), (p, d) => ['দুটো ধারা মিশে আছে: একটা ' + d(p.d) + ' করে বাড়ে, অন্যটা ' + d(p.e) + ' করে কমে', 'Two rows woven together: one adds ' + p.d + ', the other takes away ' + p.e]],
    dbl1: [(r) => { const a = 1 + r.int(4), c = r.pick([1, -1]); let x = a + 1; return { seq: row((i) => (i ? (x = x * 2 + c) : x)), p: { c } }; },
        (s, p) => s.every((x, i) => !i || x === s[i - 1] * 2 + p.c), (p, d) => ['দ্বিগুণ করে ' + (p.c > 0 ? '১ যোগ' : '১ বিয়োগ').replace('১', d(1)), 'Double it, then ' + (p.c > 0 ? 'add 1' : 'take away 1')]],
    half: [(r) => { const a = (1 + r.int(6)) * 32; return { seq: row((i) => a / 2 ** i), p: {} }; },
        (s) => s.every((x, i) => !i || x * 2 === s[i - 1]), () => ['প্রতি ধাপে অর্ধেক', 'Halve it each step']],
};
/* Does a finished row read as a rule of ANY family the game knows, whatever its numbers? Used on the three wrong
   choices: a choice that would make the row obey some other rule (a woven row whose strand could also be doubling,
   a row that is both "+2, +4, +6" and something else) is never offered, so only one of the four fits any rule. */
const PRIME = (n) => { if (n < 2) return false; for (let k = 2; k * k <= n; k++) if (n % k === 0) return false; return true; };
const arith = (s) => s.every((x, i) => i < 2 || x - s[i - 1] === s[1] - s[0]);
const geom = (s) => s.every((x) => x !== 0) && s.every((x, i) => i < 2 || x * s[0] === s[i - 1] * s[1]);
const diffs = (s) => s.slice(1).map((x, i) => x - s[i]);
const power = (s, e) => { const a = Math.round(s[0] ** (1 / e)); return s.every((x, i) => x === (a + i) ** e); };
const reads = (s) => {
    const d = diffs(s), even = s.filter((_, i) => i % 2 === 0), odd = s.filter((_, i) => i % 2 === 1);
    return arith(s) || geom(s)                                                    // add, sub, skip; mul, half
        || arith(d) || geom(d)                                                    // grow; double and one (the gaps double)
        || d.every((x, i) => i < 2 || x === d[i - 2])                             // two gaps in turn
        || s.every((x, i) => i < 2 || x === s[i - 1] + s[i - 2])                  // sum of the two before
        || power(s, 2) || power(s, 3)                                             // squares, cubes
        || (s.every(PRIME) && s.every((x, i) => !i || (x > s[i - 1] && !Array.from({ length: x - s[i - 1] - 1 }, (_, k) => s[i - 1] + 1 + k).some(PRIME))))
        || ((arith(even) || geom(even)) && (arith(odd) || geom(odd)));            // two rows woven together
};

/* the kinds of a level, in the order they join the run: [kind, from which question, harder numbers?] */
const PLAN = {
    sohoj: [['add', 0], ['skip', 0], ['sub', 3], ['mul', 9], ['alt', 13], ['grow', 17], ['half', 21]],
    majhari: [['add', 0, 1], ['sub', 0, 1], ['skip', 0, 1], ['mul', 3, 1], ['alt', 6], ['grow', 9], ['sq', 12], ['fib', 15]],
    kothin: [['grow', 0, 1], ['alt', 0], ['fib', 0], ['sq', 3], ['two', 6], ['dbl1', 9], ['prime', 12], ['cube', 15], ['half', 15]],
};
const NEW = { sub: ['কমতির ধারা', 'rows that go down'], mul: ['গুণের ধারা', 'rows that multiply'], alt: ['পালা করে দু\'রকম যোগ', 'two gaps in turn'], grow: ['ফারাক বাড়তে থাকা ধারা', 'gaps that grow'], sq: ['বর্গের ধারা', 'squares'], fib: ['আগের দুটোর যোগফল', 'sums of the two before'], two: ['দুটো ধারা একসঙ্গে', 'two rows woven together'], dbl1: ['দ্বিগুণ আর এক', 'double and one'], prime: ['মৌলিক সংখ্যা', 'prime numbers'], cube: ['ঘনের ধারা', 'cubes'], half: ['অর্ধেকের ধারা', 'halving'] };

/* question number i (0…) of a level: { kind, p, seq (complete), at (the hidden place), answer, choices }.
   `seen` (a Set of rows as text) keeps a row from coming twice in a run. */
const make = (rnd, level, i, seen) => {
    const plan = (PLAN[level] || PLAN.sohoj).filter((k) => k[1] <= i);
    // a kind that has just joined comes at once; otherwise any of those open
    const fresh = plan.find((k) => k[1] === i && i > 0);
    for (let guard = 0; guard < 200; guard++) {
        const [kind, , hard] = fresh || rnd.pick(plan);
        const { seq, p } = KINDS[kind][0](rnd, Boolean(hard));
        if (seq.some((x) => x < 0 || x > 9999 || !Number.isInteger(x))) continue;
        if (seen && seen.has(seq.join())) { if (guard > 150) seen.clear(); continue; }
        // সহজ hides the last number; the others may hide any but the first two
        const at = level === 'sohoj' || i < 3 ? N - 1 : 2 + rnd.int(N - 2);
        const answer = seq[at], gap = Math.abs(seq[at] - seq[at - 1]) || 1;
        const pool = rnd.shuffle([answer + 1, answer - 1, answer + 2, answer - 2, answer + gap, answer - gap, answer + 10, answer - 10, seq[at - 1] + (seq[at - 1] - seq[at - 2]), answer + gap + 1])
            .filter((x, k, all) => x >= 0 && x !== answer && all.indexOf(x) === k)
            .filter((x) => !reads(seq.map((y, k) => (k === at ? x : y))));          // no second answer under any rule
        if (pool.length < 3) continue;
        if (seen) seen.add(seq.join());
        return { kind, p, seq, at, answer, choices: rnd.shuffle([answer, ...pool.slice(0, 3)]) };
    }
    return null;
};
const fits = (q) => Boolean(q) && q.seq.length === N && KINDS[q.kind][1](q.seq, q.p) && q.seq[q.at] === q.answer && reads(q.seq)
    && q.choices.length === 4 && new Set(q.choices).size === 4 && q.choices.filter((x) => x === q.answer).length === 1
    && q.choices.filter((x) => reads(q.seq.map((y, k) => (k === q.at ? x : y)))).length === 1;

const play = (limit) => (stage, ctx) => {
    const { t, el, digits } = ctx;
    const level = ctx.level || 'sohoj';
    const secs = level === 'sohoj' ? 0 : level === 'majhari' ? 15 : 20;      // সহজ has no clock
    ctx.css(`
        .dp { display: grid; gap: .7rem; max-width: 27rem; margin-inline: auto; }
        .dp-top { display: flex; align-items: center; justify-content: space-between; font-weight: 800; }
        .dp-lives { letter-spacing: .2rem; color: var(--color-pink); font-size: 1.3rem; }
        .dp-bar { height: .6rem; overflow: hidden; border: 2px solid #fff; border-radius: 999px; }
        .dp-bar i { display: block; height: 100%; background: var(--color-red); transform-origin: left; }
        .dp-seq { display: grid; grid-template-columns: repeat(6, 1fr); gap: .3rem; min-height: 8.2rem; align-content: center; }
        .dp-seq.is-long { grid-template-columns: repeat(3, 1fr); gap: .5rem; }
        .dp-seq span { display: grid; min-width: 0; height: 3.4rem; place-items: center; border: 2px solid var(--color-navy); border-radius: .8rem; background: var(--color-peach); color: var(--color-navy); font-family: var(--font-display); font-size: clamp(1.15rem, 5.6vw, 1.55rem); font-variant-numeric: tabular-nums; }
        .dp-seq.is-long span { font-size: 1.55rem; }
        .dp-seq span.is-hole { border: 3px dashed #fff; background: var(--color-red); color: #fff; }
        .dp-seq span.is-shown { border-style: solid; background: var(--color-sky-tint); color: var(--color-navy); }
        .dp-msg { min-height: 3rem; text-align: center; font-weight: 700; color: var(--color-peach-light); }
        .dp-pick { display: grid; grid-template-columns: 1fr 1fr; gap: .55rem; }
        .dp-pick .hp-arc-k { min-height: 68px; font-family: var(--font-display); font-size: 1.9rem; font-variant-numeric: tabular-nums; }
        .dp-pick .hp-arc-k[disabled] { opacity: .62; }
        .dp-pick .hp-arc-k.is-good { opacity: 1; border-color: #fff; background: var(--color-sky-light); }
        .dp-pick .hp-arc-k.is-bad { opacity: 1; }
    `);
    const rnd = ctx.random();
    const hit = ctx.milestones([50, 100, 200, 400, 800]);
    let i = 0, q = null, lives = 3, score = 0, right = 0, over = false, locked = false, due = 0, t0 = 0;
    // rows already asked: this run's, and the last forty of earlier runs (kept in the browser), so a row does not come straight back
    const old = ctx.store.get('rows-' + level, []), seen = new Set(old), cracked = new Set();
    const livesEl = el('span', { class: 'dp-lives' });
    const count = el('span');
    const fill = el('i');
    const bar = el('div', { class: 'dp-bar', 'aria-hidden': 'true', hidden: !secs }, [fill]);
    const seq = el('div', { class: 'dp-seq' });
    const msg = el('p', { class: 'dp-msg', 'aria-live': 'polite' });
    const pick = el('div', { class: 'dp-pick', role: 'group', 'aria-label': t('উত্তর বাছুন', 'Choose the answer') });
    stage.append(el('div', { class: 'dp' }, [el('div', { class: 'dp-top' }, [count, livesEl]), bar, seq, msg, pick]));

    const rule = () => { const r = KINDS[q.kind][2](q.p, digits); return t(r[0], r[1]); };
    function draw(shown) {
        livesEl.textContent = '♥'.repeat(lives) + '♡'.repeat(3 - lives);
        livesEl.setAttribute('aria-label', t('বাকি সুযোগ ' + digits(lives), lives + ' lives left'));
        count.textContent = t('প্রশ্ন ' + digits(i + 1), 'Question ' + (i + 1)) + (limit ? ' / ' + digits(limit) : '');
        const kids = [];
        q.seq.forEach((x, k) => {
            kids.push(el('span', { class: k === q.at ? (shown ? 'is-hole is-shown hp-arc-pop' : 'is-hole') : '', text: k === q.at && !shown ? '?' : digits(x) }));
        });
        seq.replaceChildren(...kids);
        seq.classList.toggle('is-long', q.seq.some((x) => x > 99));
        seq.setAttribute('aria-label', q.seq.map((x, k) => (k === q.at ? t('ফাঁকা', 'blank') : digits(x))).join(', '));
        if (!shown) pick.replaceChildren(...q.choices.map((c, k) => el('button', { type: 'button', class: 'hp-arc-k', text: digits(c), 'data-v': c, onclick: () => answer(k) })));
        ctx.score(score);
    }
    function ask() {
        q = make(rnd, level, i, seen);
        locked = false;
        const fresh = (PLAN[level] || []).find((k) => k[1] === i && i > 0);
        msg.textContent = fresh ? t('নতুন ধরন: ' + NEW[fresh[0]][0] + '!', 'New kind: ' + NEW[fresh[0]][1] + '!') : i ? '' : t('ধারাটা কোন নিয়মে চলছে? ফাঁকা ঘরের সংখ্যাটা বাছুন।', 'What rule does the row follow? Choose the hidden number.');
        draw(false);
        if (secs && i > 0) startClock();
    }
    function startClock() {
        t0 = Date.now();
        fill.style.transition = 'none'; fill.style.transform = 'scaleX(1)'; void fill.offsetWidth;
        fill.style.transition = 'transform ' + secs + 's linear'; fill.style.transform = 'scaleX(0)';
        clearTimeout(due);
        due = ctx.later(() => answer(-1), secs * 1000);
    }
    function answer(k) {
        if (over || locked) return;
        ctx.start();
        locked = true;
        clearTimeout(due);
        const w = getComputedStyle(fill).transform; fill.style.transition = 'none'; fill.style.transform = w;
        const ok = k >= 0 && q.choices[k] === q.answer;
        [...pick.children].forEach((b, j) => { b.disabled = true; if (q.choices[j] === q.answer) b.classList.add('is-good'); else if (j === k) b.classList.add('is-bad'); });
        draw(true);
        if (ok) {
            const fast = secs && t0 ? Math.max(0, Math.round(5 * (1 - (Date.now() - t0) / (secs * 1000)))) : 0;
            score += 10 + fast; right++; cracked.add(q.kind);
            ctx.sound('good'); ctx.haptic(12);
            msg.textContent = t('ঠিক! ', 'Right! ') + rule() + (fast ? t(' · চটপট +' + digits(fast), ' · quick +' + fast) : '');
            hit(score);
        } else {
            lives--;
            ctx.sound('bad'); ctx.haptic(40);
            pick.classList.remove('hp-arc-shake'); void pick.offsetWidth; pick.classList.add('hp-arc-shake');
            msg.textContent = (k < 0 ? t('সময় শেষ। ', 'Out of time. ') : '') + t('উত্তর ' + digits(q.answer) + ': ' + rule(), 'It was ' + q.answer + ': ' + rule().toLowerCase());
        }
        ctx.announce(msg.textContent);
        ctx.score(score);
        livesEl.textContent = '♥'.repeat(lives) + '♡'.repeat(3 - lives);
        i++;
        if (lives <= 0 || (limit && i >= limit)) { over = true; ctx.later(end, ok ? 700 : 1900); return; }
        ctx.later(ask, ok ? 900 : 2200);
    }
    function end() {
        const marks = [50, 120, 250], stars = marks.filter((m) => score >= m).length, need = stars < 3 ? marks[stars] - score : 0;
        if (!limit) ctx.store.set('rows-' + level, [...seen].slice(-40));
        // the kinds of rule cracked at this level, ever (kept in the browser): a collection to fill
        const all = (PLAN[level] || PLAN.sohoj).length, got = new Set([...ctx.store.get('kinds-' + level, []), ...cracked]);
        ctx.store.set('kinds-' + level, [...got]);
        const kindsLine = got.size ? t(' ধারার ধরন চিনেছেন ' + digits(got.size) + '/' + digits(all) + (got.size < all ? ': দৌড় লম্বা হলে নতুন ধরন আসে।' : ': সব ক\'টা!'), ' Kinds of row cracked: ' + got.size + '/' + all + (got.size < all ? ': a longer run brings new kinds.' : ': all of them!')) : '';
        ctx.finish({
            score, won: right > 0, stars, detail: { right, asked: i },
            title: lives > 0 ? t('দারুণ দৌড়!', 'A fine run!') : right ? t(digits(right) + 'টা ধারা ধরেছেন', right + ' rows cracked') : t('এবার হল না', 'Not this time'),
            text: (need ? t('আর ' + digits(need) + ' পয়েন্টে ' + (stars ? 'পরের' : 'প্রথম') + ' তারা।', need + ' more points for ' + (stars ? 'the next' : 'the first') + ' star.') : t('তিন তারার দৌড়!', 'A three-star run!')) + kindsLine,
            share: t(digits(right) + 'টা ধারার নিয়ম ধরে ফেললাম', 'I cracked ' + right + ' number rows'),
            card: right ? t(digits(right) + 'টা ধারা', right + ' rows') : null,
        });
    }
    const key = (n) => () => answer(n - 1);
    ctx.keys({ 1: key(1), 2: key(2), 3: key(3), 4: key(4) });
    ask();
    return { redraw: () => draw(locked) };
};

hpArcade.mount('dhara-puron', { init: play(0), short: play(8), make, fits, reads, PLAN, kinds: Object.keys(KINDS) });
