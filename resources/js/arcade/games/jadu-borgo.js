/* D494: জাদুবর্গ (Magic Square): every row, every column and both diagonals add up to the same number. Some cells
   are given; the numbers that are missing lie in a tray under the square, and each goes into one empty cell.
   Reworked after the play-test (it was "sum minus the others" with a keypad, the same motion every time):
   - the tray: a line with two holes is now a real question (which two of the tray make what is left?), and the
     hard level is built so that single subtractions run out before the square is full: lines have to be weighed together;
   - জাদু দৌড়: three minutes, square after square, each a little fuller of holes; a square finished without one pink
     line is "নির্ভুল": it pays more, builds a chain and gives seconds back; an ইশারা fills one cell and breaks the chain;
   - the পথ: one square a stage against its own time, growing over the sixty stages.
   A square is made from a known magic square (turned, flipped, its rows and columns swapped in the ways that keep it
   magic, shifted, scaled), cells are blanked, and count() then tries every way of laying the tray out: the square
   is kept only when exactly one way works. stepwise() says whether single subtractions are enough.
   Tap an empty cell, tap a number in the tray; tap a filled cell to take its number back.
   Keys: arrows move, digits type a tray number, Backspace takes back, h = hint. */

const BASE3 = [8, 1, 6, 3, 5, 7, 4, 9, 2];
const BASE4 = [[16, 3, 2, 13, 5, 10, 11, 8, 9, 6, 7, 12, 4, 15, 14, 1], [1, 15, 14, 4, 12, 6, 7, 9, 8, 10, 11, 5, 13, 3, 2, 16], [7, 12, 1, 14, 2, 13, 8, 11, 16, 3, 10, 5, 9, 6, 15, 4]];
/* swaps of rows and columns together that leave both diagonals of a 4×4 square as diagonals */
const SWAPS4 = [[0, 1, 2, 3], [3, 1, 2, 0], [0, 2, 1, 3], [3, 2, 1, 0], [1, 0, 3, 2], [2, 0, 3, 1], [1, 3, 0, 2], [2, 3, 0, 1]];
/* the lines of an n×n square as lists of cell numbers: rows, columns, the two diagonals */
const lines = (n) => {
    const out = [], ix = [...Array(n).keys()];
    ix.forEach((r) => out.push(ix.map((c) => r * n + c)));
    ix.forEach((c) => out.push(ix.map((r) => r * n + c)));
    out.push(ix.map((i) => i * n + i), ix.map((i) => i * n + n - 1 - i));
    return out;
};
const isMagic = (n, cells, sum) => cells.every((v) => Number.isInteger(v)) && lines(n).every((l) => l.reduce((a, i) => a + cells[i], 0) === sum);
/* in how many ways the tray can be laid into the holes so that every line adds up (counted up to `stop`); with
   `keep` the first full square found is written into it */
const count = (p, stop = 2, keep = null) => {
    const ls = lines(p.n), cells = [...p.cells], holes = cells.map((v, i) => (v === null ? i : -1)).filter((i) => i >= 0), used = p.tray.map(() => false);
    const of = holes.map((h) => ls.filter((l) => l.includes(h)));
    let found = 0;
    const go = (k) => {
        if (found >= stop) return;
        if (k === holes.length) { found++; if (keep && found === 1) keep.push(...cells); return; }
        for (let j = 0; j < p.tray.length; j++) {
            if (used[j]) continue;
            cells[holes[k]] = p.tray[j];
            // every line through this cell: full and right, or still open and under the sum
            const ok = of[k].every((l) => { let s = 0, open = 0; for (const i of l) { if (cells[i] === null) open++; else s += cells[i]; } return open ? s < p.sum : s === p.sum; });
            if (ok) { used[j] = true; go(k + 1); used[j] = false; }
            cells[holes[k]] = null;
        }
    };
    go(0);
    return found;
};
/* the one filling, or null when there is none or more than one */
const solve = (p) => { const full = []; return count(p, 2, full) === 1 ? full : null; };
/* can it be finished one line at a time (a line with a single hole gives that hole)? */
const stepwise = (p) => {
    const cells = [...p.cells], ls = lines(p.n);
    for (let moved = true; moved;) {
        moved = false;
        for (const l of ls) { const open = l.filter((i) => cells[i] === null); if (open.length === 1) { cells[open[0]] = p.sum - l.reduce((a, i) => a + (cells[i] ?? 0), 0); moved = true; } }
    }
    return cells.every((v) => v !== null);
};
/* square number i (0…) of a level's run: [size, holes, must single steps be enough? (true / false / either), scale] */
const plan = (level, i) => {
    if (level === 'sohoj') return [3, i < 2 ? 3 : i < 5 ? 4 : 5, true, i >= 7 ? 2 : 1];
    if (level === 'majhari') return i < 3 ? [3, i < 1 ? 5 : 6, false, 1 + (i % 3)] : [4, i < 5 ? 6 : i < 8 ? 7 : 8, true, 1];
    return [4, i < 1 ? 7 : i < 2 ? 8 : i < 4 ? 9 : 10, false, 1];
};
/* { n, sum, cells (null = hole), tray (the missing numbers, smallest first) } */
const make = (rnd, level, i = 0) => {
    const [n, holes, single, scale] = plan(level, i);
    for (let guard = 0; guard < 3000; guard++) {
        let sq = n === 3 ? [...BASE3] : [...rnd.pick(BASE4)];
        // turn and flip: all eight ways
        const turn = (s) => s.map((_, k) => s[(n - 1 - (k % n)) * n + Math.floor(k / n)]);
        for (let k = rnd.int(4); k > 0; k--) sq = turn(sq);
        if (rnd.int(2)) sq = sq.map((_, k) => sq[Math.floor(k / n) * n + n - 1 - (k % n)]);
        if (n === 4) { const w = rnd.pick(SWAPS4), from = sq; sq = from.map((_, k) => from[w[Math.floor(k / n)] * n + w[k % n]]); }
        // shift and scale: still magic, different numbers
        const add = rnd.int(level === 'sohoj' ? 6 : 12);
        sq = sq.map((v) => (v - 1) * scale + 1 + add);
        const sum = sq.slice(0, n).reduce((a, b) => a + b, 0);
        const hide = new Set(rnd.shuffle([...Array(n * n).keys()]).slice(0, holes));
        const p = { n, sum, cells: sq.map((v, k) => (hide.has(k) ? null : v)), tray: sq.filter((_, k) => hide.has(k)).sort((a, b) => a - b) };
        if (stepwise(p) !== single) continue;
        if (count(p) !== 1) continue;
        return p;
    }
    return null;
};
/* squares for one, two and three stars in a three-minute run: what a person can reach at each level */
const MARKS = { sohoj: [5, 10, 15], majhari: [3, 5, 7], kothin: [1, 2, 3] };
/* seconds a hole on the পথ: three stars inside holes × this */
const PACE = { sohoj: 6, majhari: 10, kothin: 18 };

const play = (runSecs) => (stage, ctx) => {
    const { t, el, digits } = ctx;
    const level = ctx.level || 'sohoj';
    const path = ctx.mode === 'path', short = ctx.mode === 'short';
    const rnd = path ? ctx.rng() : ctx.random();
    ctx.css(`
        .jb { display: grid; gap: .5rem; max-width: 25rem; margin-inline: auto; }
        .jb-top { display: flex; align-items: center; justify-content: space-between; gap: .5rem; font-weight: 800; font-variant-numeric: tabular-nums; }
        .jb-goal { display: flex; align-items: center; gap: .45rem; color: var(--color-peach-light); }
        .jb-goal b { border-radius: 999px; background: var(--color-peach); padding: .05rem .8rem; color: var(--color-navy); font-family: var(--font-display); font-size: 1.6rem; line-height: 1.25; }
        .jb-bar { flex: 1; height: .6rem; overflow: hidden; border: 2px solid #fff; border-radius: 999px; }
        .jb-bar i { display: block; height: 100%; background: var(--color-red); transform-origin: left; transition: transform .4s linear; }
        .jb-tip { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach); }
        .jb-grid { display: grid; gap: .3rem; margin-inline: auto; width: min(100%, var(--gw)); }
        .jb-c { aspect-ratio: 1; min-width: 0; border: 2px solid var(--color-navy); border-radius: .6rem; background: var(--color-peach); padding: 0; color: var(--color-navy); font-family: var(--font-display); font-size: 1.5rem; font-variant-numeric: tabular-nums; display: grid; place-items: center; }
        .jb-c.is-open { border-style: dashed; border-color: var(--color-peach); background: rgba(255,255,255,.08); color: #fff; }
        .jb-c.is-open.is-set { border-style: solid; border-color: var(--color-navy); background: var(--color-paper); color: var(--color-navy); }
        .jb-c[aria-pressed="true"] { outline: 3px solid var(--color-red); outline-offset: 1px; border: 3px solid #fff; }
        .jb-s { display: grid; min-height: 30px; place-items: center; white-space: nowrap; font-weight: 800; font-size: 1rem; color: var(--color-sky-light); font-variant-numeric: tabular-nums; opacity: .55; }
        .jb-s.is-ok { opacity: 1; color: #fff; }
        .jb-s.is-bad { opacity: 1; border-radius: .5rem; background: var(--color-pink); color: var(--color-navy); }
        .jb-tray { display: grid; grid-template-columns: repeat(auto-fit, minmax(50px, 1fr)); gap: .35rem; }
        .jb-tray .hp-arc-k { min-width: 0; min-height: 48px; padding: 0; font-family: var(--font-display); font-size: 1.45rem; font-variant-numeric: tabular-nums; }
        .jb-tray .hp-arc-k[disabled] { visibility: hidden; }
        .jb-tray .hp-arc-k.is-soft { font-family: var(--font-sans); font-size: .9rem; }
        /* D509: a small phone: lower keys and a smaller line, so the hint button is in the first screen on every level */
        @media (max-width: 380px) and (max-height: 680px) { .jb { gap: .3rem; } .jb-s { min-height: 24px; } .jb-tip { font-size: .85rem; line-height: 1.3; } .jb-tray .hp-arc-k { min-height: 42px; } }
    `);
    const hit = ctx.milestones([100, 250, 500]);
    let p = null, n = 0, LS = [], vals = [], answer = [], at = -1, over = false, busy = false;
    let board = 0, done = 0, score = 0, chain = 0, top = 0, cleanSquares = 0, hints = 0, slips = 0, pinkSeen = false, hinted = false;
    let left = runSecs, clock = null, buf = '', bufDue = 0;
    const seen = new Set();
    const goal = el('b');
    const info = el('span');
    const fill = el('i', { style: 'transform: scaleX(1)' });
    const tip = el('p', { class: 'jb-tip', 'aria-live': 'polite' });
    // the tip is kept as a function, so the digits switch writes it again at once
    let said = () => '';
    const say = (f, loud) => { said = f; tip.textContent = f(); if (loud) ctx.announce(tip.textContent); };
    const grid = el('div', { class: 'jb-grid' });
    const tray = el('div', { class: 'jb-tray', role: 'group', 'aria-label': t('বাকি সংখ্যা', 'The numbers left') });
    ctx.tools({ hint: () => hint() });
    stage.append(el('div', { class: 'jb' }, [
        el('div', { class: 'jb-top' }, [el('span', { class: 'jb-goal' }, [t('প্রতি লাইনে', 'Every line'), goal]), path ? null : el('div', { class: 'jb-bar', 'aria-hidden': 'true' }, [fill]), info]),
        grid, tip, tray,
    ]));

    const mmss = (s) => digits(Math.floor(s / 60)) + ':' + digits(String(Math.max(0, s) % 60).padStart(2, '0'));
    const holesOf = () => p.cells.map((v, i) => (v === null ? i : -1)).filter((i) => i >= 0);
    const sumOf = (l) => (l.some((i) => vals[i] === null) ? null : l.reduce((a, i) => a + vals[i], 0));
    const pink = () => LS.filter((l) => { const s = sumOf(l); return s !== null && s !== p.sum; }).length;
    const par = () => holesOf().length * PACE[level];
    const opening = () => (level === 'kothin' ? t('দুটো ফাঁকা ঘরের লাইন: নিচের কোন দুটোয় বাকিটা হয়?', 'A line with two holes: which two below make what is left?')
        : level === 'majhari' && n === 3 ? t('মনে রাখুন: মাঝের ঘর = যোগফলের তিন ভাগের এক ভাগ', 'Remember: the centre is a third of the sum')
            : t('নিচের সংখ্যা ফাঁকা ঘরে বসান: সব লাইন সমান', 'Put the numbers below into the holes: every line the same'));

    function deal() {
        for (let k = 0; k < 20; k++) { p = make(rnd, level, path ? Math.floor((Math.max(1, ctx.stage) - 1) / 6) : board); if (!seen.has(p.cells.join())) break; }
        seen.add(p.cells.join());
        n = p.n; LS = lines(n); vals = [...p.cells]; answer = solve(p);
        pinkSeen = false; hinted = false; buf = '';
        // start on a hole whose line has no other hole, when there is one
        const easy = LS.map((l) => l.filter((i) => vals[i] === null)).find((o) => o.length === 1);
        at = easy ? easy[0] : vals.indexOf(null);
        grid.style.gridTemplateColumns = 'repeat(' + n + ', 1fr) 3.3rem';
        grid.style.setProperty('--gw', (n === 3 ? 16.5 : 19.5) + 'rem');
        say(opening);
        draw(true);
    }
    const chip = (l, name, arrow) => {
        const s = sumOf(l), state = s === null ? '' : s === p.sum ? ' is-ok' : ' is-bad';
        // an open line shows what it must make; a full one its ✓, or what it makes with ✗
        return el('span', { class: 'jb-s' + state, 'aria-label': name + ': ' + (s === null ? t('বাকি', 'open') : digits(s) + (s === p.sum ? t(', মিলেছে', ', right') : t(', মেলেনি', ', wrong'))), text: (arrow || '') + (s === null ? digits(p.sum) : s === p.sum ? '✓' : digits(s) + '✗') });
    };
    function draw(fresh) {
        goal.textContent = digits(p.sum);
        const kids = [];
        // the top row holds only the mark of the diagonal that climbs to the right; the other diagonal's mark is bottom right
        for (let c = 0; c < n; c++) kids.push(el('span'));
        kids.push(chip(LS[2 * n + 1], t('ডান দিকে ওঠা কোনাকুনি', 'The diagonal rising to the right'), '↗'));
        for (let r = 0; r < n; r++) {
            for (let c = 0; c < n; c++) {
                const i = r * n + c, v = vals[i], sel = !over && at === i;
                kids.push(p.cells[i] !== null ? el('span', { class: 'jb-c', text: digits(v) }) : el('button', {
                    type: 'button', class: 'jb-c is-open' + (v !== null ? ' is-set' : ''), 'aria-pressed': String(sel), 'data-i': i,
                    'aria-label': t('সারি ' + digits(r + 1) + ', ঘর ' + digits(c + 1), 'Row ' + (r + 1) + ', cell ' + (c + 1)) + ': ' + (v === null ? t('ফাঁকা', 'empty') : digits(v)),
                    text: v === null ? (sel ? '?' : '') : digits(v), onclick: () => tapCell(i),
                }));
            }
            kids.push(chip(LS[r], t('সারি ' + digits(r + 1), 'Row ' + (r + 1))));
        }
        for (let c = 0; c < n; c++) kids.push(chip(LS[n + c], t('কলাম ' + digits(c + 1), 'Column ' + (c + 1))));
        kids.push(chip(LS[2 * n], t('ডান দিকে নামা কোনাকুনি', 'The diagonal falling to the right'), '↘'));
        grid.replaceChildren(...kids);
        if (fresh) { grid.classList.remove('hp-arc-pop'); void grid.offsetWidth; grid.classList.add('hp-arc-pop'); }
        const onBoard = holesOf().map((i) => vals[i]).filter((v) => v !== null);
        tray.replaceChildren(
            ...p.tray.map((v) => el('button', { type: 'button', class: 'hp-arc-k', text: digits(v), 'data-v': v, disabled: onBoard.includes(v), 'aria-label': digits(v), onclick: () => place(v) })),
        );
        tip.textContent = said();
        if (path) { info.textContent = clock ? mmss(ctx.elapsed()) : '★★★ ' + mmss(par()); ctx.score(clock ? mmss(ctx.elapsed()) : digits(onBoard.length) + '/' + digits(p.tray.length)); }
        else { info.textContent = mmss(left); fill.style.transform = 'scaleX(' + Math.max(0, Math.min(1, left / runSecs)) + ')'; ctx.score(score); }
    }
    function begin() {
        if (clock || over) return;
        ctx.start();
        clock = ctx.timer(36000, () => {
            if (over) return;
            if (path) { info.textContent = mmss(ctx.elapsed()); ctx.score(mmss(ctx.elapsed())); return; }
            left--;
            info.textContent = mmss(left); fill.style.transform = 'scaleX(' + Math.max(0, Math.min(1, left / runSecs)) + ')';
            if (left <= 5 && left > 0) ctx.sound('tick');
            if (left <= 0) end();
        });
    }
    function tapCell(i) {
        if (over || busy) return;
        // a tap on a filled cell takes its number back to the tray
        if (vals[i] !== null) { vals[i] = null; ctx.sound('tap'); say(() => t('সংখ্যাটা ফেরত গেল', 'The number went back to the tray')); }
        else ctx.sound('tap');
        at = i; buf = '';
        draw();
    }
    const nextHole = () => { const open = holesOf().filter((i) => vals[i] === null); return open.length ? (open.find((i) => i > at) ?? open[0]) : at; };
    function place(v, byHint) {
        if (over || busy || at < 0 || p.cells[at] !== null) return;
        begin();
        const was = pink();
        const from = vals.indexOf(v);
        if (from > -1 && p.cells[from] === null) vals[from] = null;       // typed while it sat elsewhere: it moves
        vals[at] = v;
        ctx.sound('tap'); ctx.haptic(8);
        const here = at, bad = pink();
        if (isMagic(n, vals.map((x) => x ?? NaN), p.sum)) { draw(); return solved(); }
        const rest = vals.filter((x) => x === null).length;
        if (bad > was) { pinkSeen = true; slips++; ctx.sound('bad'); ctx.haptic(40); }
        const okLine = LS.some((l) => l.includes(here) && sumOf(l) === p.sum);
        // what is said is what the square shows: lines that do not add up are counted before anything is cheered
        if (bad) say(() => t((bad === 1 ? 'একটা' : digits(bad) + 'টা') + ' লাইন মিলছে না: ঘরে টোকা দিলে সংখ্যা ফেরে', (bad === 1 ? 'One line does' : bad + ' lines do') + ' not add up: tap a cell to take its number back'), true);
        else if (okLine && !byHint) { ctx.sound('good'); say(() => t('একটা লাইন মিলল!', 'A line adds up!') + (rest ? t(' বাকি ' + digits(rest) + 'টা ঘর', ' ' + rest + ' to go') : ''), true); }
        else if (!byHint) say(() => (rest === 1 ? t('আর একটা ঘর!', 'One cell to go!') : t('বাকি ' + digits(rest) + 'টা ঘর', rest + ' cells to go')));
        if (rest) at = nextHole();
        draw();
    }
    function hint() {
        if (over || busy) return;
        // a wrong number on the square is lifted first; otherwise the chosen hole (or the first) is filled
        const wrong = holesOf().find((i) => vals[i] !== null && vals[i] !== answer[i]);
        if (wrong !== undefined) {
            begin(); hinted = true; hints++;
            vals[wrong] = null; at = wrong;
            say(() => t('এই ঘরের সংখ্যাটা ঠিক ছিল না: তুলে দেওয়া হল', 'The number in this cell was not right: it has been lifted'), true);
            ctx.sound('tap'); draw(); return;
        }
        const open = holesOf().filter((i) => vals[i] === null);
        if (!open.length) return;
        if (!open.includes(at)) at = open[0];
        hinted = true; hints++;
        const v = answer[at];
        say(() => t('ইশারা: এখানে ' + digits(v) + ' বসে', 'Hint: ' + v + ' goes here'), true);
        place(v, true);
    }
    function solved() {
        const clean = !pinkSeen && !hinted, holes = p.tray.length;
        ctx.sound('good'); ctx.haptic([15, 30, 15]);
        if (path) return end(true);
        done++; board++;
        chain = clean ? chain + 1 : 0; top = Math.max(top, chain);
        if (clean) cleanSquares++;
        // only the hard level gives seconds back (its squares are slow); the others are a plain three minutes
        const back = clean && level === 'kothin' ? 10 : 0;
        const gain = holes * 5 + (clean ? 10 + Math.min(25, (chain - 1) * 5) : 0);
        score += gain; left += back;
        ctx.score(score);
        ctx.toast(clean ? t('নির্ভুল বর্গ! +' + digits(gain) + (back ? ' · সময় +' + digits(back) : '') + (chain >= 2 ? ' · টানা ' + digits(chain) : ''), 'A clean square! +' + gain + (back ? ' · +' + back + ' s' : '') + (chain >= 2 ? ' · chain of ' + chain : '')) : t('বর্গ মিলেছে! +' + digits(gain), 'The square adds up! +' + gain), 'is-good');
        hit(score);
        busy = true;
        const size = n;
        ctx.later(() => {
            busy = false;
            if (over) return;
            deal();
            if (n > size) ctx.toast(t('এবার ৪×৪ বর্গ!', 'A 4×4 square now!').replace('৪×৪', digits(4) + '×' + digits(4)));
            else if (p.tray.length > holes) ctx.toast(t('এবার ' + digits(p.tray.length) + 'টা ঘর ফাঁকা!', p.tray.length + ' holes now!'));
        }, ctx.reduced ? 200 : 650);
    }
    function end(won) {
        if (over) return;
        over = true; clearTimeout(bufDue);
        draw();
        if (path) {
            const time = Math.max(1, ctx.elapsed()), goalSecs = par();
            const score1 = Math.max(40, (time <= goalSecs ? 100 : 100 - Math.round((time - goalSecs) / goalSecs * 60)) - hints * 10);
            const stars = time <= goalSecs && !hints ? 3 : time <= goalSecs * 2 ? 2 : 1;
            grid.classList.add('hp-arc-pop');
            ctx.later(() => ctx.finish({
                score: score1, won: true, stars, detail: { secs: time, hints, slips },
                title: stars === 3 ? t('জাদু মিলে গেল!', 'The magic works!') : t('বর্গ মিলেছে', 'The square adds up'),
                text: t(digits(time) + ' সেকেন্ডে মিলিয়েছেন', 'Done in ' + time + ' seconds') + (hints ? t(' · ইশারা ' + digits(hints) + ' বার', ' · ' + hints + ' hints') : '') + (stars < 3 ? t(' · ইশারা ছাড়া ' + digits(goalSecs) + ' সেকেন্ডে হলে তিনটে তারা', ' · three stars inside ' + goalSecs + ' seconds without a hint') : slips ? '' : t(' · একটা লাইনও ভুল হয়নি!', ' · not one line wrong!')),
                share: t(digits(n) + '×' + digits(n) + ' জাদুবর্গ ' + digits(time) + ' সেকেন্ডে ▦', 'A ' + n + '×' + n + ' magic square in ' + time + ' seconds ▦'),
                card: t(digits(time) + ' সেকেন্ডে জাদুবর্গ', 'Magic square in ' + time + ' s'),
            }), ctx.reduced ? 100 : 500);
            return;
        }
        const marks = MARKS[level] || MARKS.sohoj, stars = marks.filter((m) => done >= m).length, need = stars < 3 ? marks[stars] - done : 0;
        const rest = vals.filter((x) => x === null).length;
        const was = Number(ctx.store.get('chain-' + level)) || 0;
        if (!short && top > was) ctx.store.set('chain-' + level, top);
        ctx.finish({
            score: short ? Math.min(100, score) : score, won: done > 0, stars, detail: { squares: done, clean: cleanSquares, hints },
            title: done ? t(digits(done) + 'টা জাদুবর্গ!', done + ' magic squares!') : t('সময় শেষ', 'Time is up'),
            text: (rest && rest <= 2 && !won ? t('শেষ বর্গে আর ' + digits(rest) + 'টা ঘর বাকি ছিল! ', 'The last square was ' + rest + ' short! ') : '')
                + (need ? t('আর ' + digits(need) + 'টা বর্গে ' + (stars ? 'পরের' : 'প্রথম') + ' তারা।', need + ' more for ' + (stars ? 'the next' : 'the first') + ' star.') : t('তিন তারার দৌড়!', 'A three-star run!'))
                + (done ? t(' নির্ভুল ' + digits(cleanSquares) + '/' + digits(done) + (top >= 2 ? ', সেরা টানা ' + digits(top) + (was > top ? ' (আপনার সেরা ' + digits(was) + ')' : '') : '') + '।', ' Clean ' + cleanSquares + '/' + done + (top >= 2 ? ', best chain ' + top + (was > top ? ' (your best ' + was + ')' : '') : '') + '.') : ''),
            share: t('জাদু দৌড়ে ' + digits(done) + 'টা জাদুবর্গ মেলালাম, ' + digits(cleanSquares) + 'টা নির্ভুল ▦', done + ' magic squares in a run, ' + cleanSquares + ' clean ▦'),
            card: done ? t(digits(done) + 'টা জাদুবর্গ', done + ' magic squares') : null,
        });
    }
    // typing a tray number digit by digit: it goes in as soon as no other tray number could still be meant
    function typeDigit(d) {
        if (over || busy) return;
        clearTimeout(bufDue);
        const free = p.tray.filter((v) => !holesOf().some((i) => vals[i] === v && i !== at)).map(String);
        buf = free.some((s) => s.startsWith(buf + d)) ? buf + d : String(d);
        const exact = free.includes(buf), longer = free.some((s) => s !== buf && s.startsWith(buf));
        if (exact && !longer) { const v = Number(buf); buf = ''; place(v); } else if (exact) bufDue = ctx.later(() => { const v = Number(buf); buf = ''; if (v) place(v); }, 700);
    }
    const move = (d) => () => { const open = holesOf(); const k = open.indexOf(at); at = open[(k + d + open.length) % open.length]; buf = ''; draw(); };
    const back = () => { if (!over && !busy && at >= 0 && p.cells[at] === null && vals[at] !== null) { vals[at] = null; draw(); } };
    const map = { Backspace: back, Delete: back, ArrowRight: move(1), ArrowDown: move(1), ArrowLeft: move(-1), ArrowUp: move(-1), h: hint };
    for (let d = 0; d <= 9; d++) { map[d] = () => typeDigit(d); map['০১২৩৪৫৬৭৮৯'[d]] = () => typeDigit(d); }
    ctx.keys(map);
    deal();
    if (ctx.test) stage.hp = { answer: () => answer, p: () => p };
    return { redraw: () => draw() };
};

hpArcade.mount('jadu-borgo', { init: play(180), short: play(50), make, solve, count, stepwise, isMagic, plan, MARKS });
