/* D494: ছোট সুডোকু (Mini Sudoku): 4×4 (boxes of 2×2) or 6×6 (boxes of two rows by three columns).
   The day's board and the stages of the পথ come from the server, where each was proved to have exactly one solution
   (database/arcade/chhoto-sudoku.php). Here: the play, a small solver for the hint, and a 4×4 maker for a short round.
   Tap a cell, tap a number. Keys: arrows, the digits (Bengali ones too), Backspace. */

const peersOf = (n, bh, bw) => [...Array(n * n).keys()].map((i) => {
    const r = Math.floor(i / n), c = i % n;
    return [...Array(n * n).keys()].filter((j) => j !== i && (Math.floor(j / n) === r || j % n === c || (Math.floor(Math.floor(j / n) / bh) === Math.floor(r / bh) && Math.floor(j % n / bw) === Math.floor(c / bw))));
});
/* every solution, up to `limit`: [count, the first one found] */
const solve = (g, n, peers, limit = 2) => {
    let found = 0, first = null;
    const walk = (g) => {
        let best = -1, opts = null;
        for (let i = 0; i < g.length; i++) {
            if (g[i]) continue;
            const o = []; for (let v = 1; v <= n; v++) if (!peers[i].some((j) => g[j] === v)) o.push(v);
            if (best < 0 || o.length < opts.length) { best = i; opts = o; }
        }
        if (best < 0) { found++; first ??= [...g]; return; }
        for (const v of opts) { g[best] = v; walk(g); if (found >= limit) break; }
        g[best] = 0;
    };
    walk([...g]);
    return [found, first];
};
/* a short round's own 4×4 board: a shuffled full board, numbers taken away while exactly one solution is left */
const quick = (rnd) => {
    const n = 4, peers = peersOf(4, 2, 2), g = Array(16).fill(0);
    const fill = (i) => { if (i === 16) return true; for (const v of rnd.shuffle([1, 2, 3, 4])) { if (!peers[i].some((j) => g[j] === v)) { g[i] = v; if (fill(i + 1)) return true; } } g[i] = 0; return false; };
    fill(0);
    let left = 16;
    for (const i of rnd.shuffle([...Array(16).keys()])) {
        if (left <= 8) break;
        const was = g[i]; g[i] = 0;
        if (solve(g, n, peers)[0] === 1) left--; else g[i] = was;
    }
    return { n, bh: 2, bw: 2, g: g.join('') };
};

const play = (stage, ctx, puzzle) => {
    const { t, el, digits } = ctx;
    const { n, bh, bw } = puzzle;
    const peers = peersOf(n, bh, bw);
    const given = [...puzzle.g].map(Number);
    const answer = solve(given, n, peers, 1)[1];
    ctx.css(`
        .cs { display: grid; grid-template-columns: minmax(0, 1fr); gap: .7rem; justify-items: center; }
        .cs-top { display: flex; width: 100%; justify-content: space-between; gap: .5rem; font-weight: 700; color: var(--color-peach-light); }
        .cs-top b { color: var(--color-peach); }
        .cs-b { display: grid; width: min(100%, 23rem, 50vh); border: 3px solid var(--color-sky-light); border-radius: .9rem; background: var(--color-sky-light); padding: 3px; gap: 2px; }
        .cs-c { position: relative; aspect-ratio: 1; min-width: 0; border-radius: .45rem; background: var(--color-paper); font-family: var(--font-display); font-size: 1.55rem; font-weight: 800; line-height: 1; font-variant-numeric: tabular-nums; color: var(--color-sky-deep); }
        .cs-b.is-4 .cs-c { font-size: 2rem; }
        .cs-c.is-given { background: var(--color-peach); color: var(--color-navy); }
        .cs-c.is-same:not(.is-sel) { background: var(--color-sky-tint); }
        .cs-c.is-given.is-same { background: var(--color-peach-deep); }
        .cs-c.is-sel { z-index: 1; outline: 4px solid var(--color-red); outline-offset: -1px; }
        .cs-c.is-bad, .cs-c.is-given.is-bad { background: var(--color-red-dark); color: #fff; }
        .cs-c.is-bad::after { content: '!'; position: absolute; top: 1px; right: 4px; font-size: .75rem; }
        .cs-pad { display: grid; width: 100%; grid-auto-flow: column; grid-auto-columns: 1fr; gap: .4rem; }
        .cs-pad .hp-arc-k { position: relative; min-height: 54px; padding: 0; font-family: var(--font-display); font-size: 1.6rem; font-variant-numeric: tabular-nums; }
        .cs-pad .hp-arc-k small { position: absolute; right: 5px; bottom: 2px; font-family: var(--font-sans); font-size: .7rem; font-weight: 700; opacity: .7; }
        .cs-pad .hp-arc-k[disabled] { opacity: .62; }
        @media (max-width: 359px) { .cs-pad.is-6 { grid-auto-flow: row; grid-template-columns: repeat(3, 1fr); } .cs-pad.is-6 .hp-arc-k { min-height: 46px; } }
        .cs-b i { border-radius: 2px; background: var(--color-navy); }
        @media (max-width: 359px) { .cs-b.is-6 { width: calc(100% + 1.2rem); margin-inline: -.6rem; } }
        .cs-acts { display: grid; width: 100%; grid-template-columns: 1fr; gap: .5rem; }
        .cs-say { min-height: 1.4rem; text-align: center; font-weight: 700; color: var(--color-peach-light); }
        /* D507: 320 wide, 640 high: a smaller board and lower keys, so the tool row is in the first screen too */
        @media (max-width: 380px) and (max-height: 680px) { .cs { gap: .4rem; } .cs-b { width: min(100%, calc(100dvh - 392px)); margin-inline: 0; } .cs-c { font-size: 1.3rem; } .cs-pad .hp-arc-k, .cs-pad.is-6 .hp-arc-k { min-height: 42px; font-size: 1.35rem; } .cs-acts .hp-arc-k { min-height: 42px; }
            /* D509: six by six: the board keeps the full width (squares of 40px and more), the six keys stand in one row, the line is smaller */
            .cs-b.is-6 { width: calc(100% + .5rem); margin-inline: -.25rem; } .cs-pad.is-6 { grid-auto-flow: column; grid-template-columns: none; gap: .25rem; } .cs.is-6 { gap: .3rem; } .cs.is-6 .cs-say { font-size: .85rem; line-height: 1.3; } }
    `);
    let g = [...given], sel = g.indexOf(0), slips = 0, hints = 0, over = false;

    const colAt = (c) => c + Math.floor(c / bw) + 1, rowAt = (r) => r + Math.floor(r / bh) + 1;
    const track = (size, box) => [...Array(size).keys()].map((k) => (k && k % box === 0 ? '5px ' : '') + '1fr').join(' ');
    const cells = g.map((_, i) => el('button', { type: 'button', class: 'cs-c' + (given[i] ? ' is-given' : ''), style: 'grid-column:' + colAt(i % n) + ';grid-row:' + rowAt(Math.floor(i / n)), onclick: () => pick(i) }));
    const board = el('div', { class: 'cs-b is-' + n, style: 'grid-template-columns:' + track(n, bw) + ';grid-template-rows:' + track(n, bh), role: 'group', 'aria-label': t('সুডোকুর ছক', 'The sudoku board') }, [
        ...cells,
        // the thick lines round the boxes: a dark bar in every track between two boxes
        ...[...Array(n / bw - 1).keys()].map((k) => el('i', { 'aria-hidden': 'true', style: 'grid-row:1/-1;grid-column:' + ((k + 1) * (bw + 1)) })),
        ...[...Array(n / bh - 1).keys()].map((k) => el('i', { 'aria-hidden': 'true', style: 'grid-column:1/-1;grid-row:' + ((k + 1) * (bh + 1)) })),
    ]);
    const keys = [...Array(n).keys()].map((k) => el('button', { type: 'button', class: 'hp-arc-k', onclick: () => put(k + 1) }));
    const left = el('b'), slip = el('b');
    const say = el('p', { class: 'cs-say', 'aria-live': 'polite' });
    stage.append(el('div', { class: 'cs is-' + n }, [
        el('div', { class: 'cs-top' }, [el('span', {}, [t('ফাঁকা ', 'Empty '), left]), el('span', {}, [t('হোঁচট ', 'Slips '), slip])]),
        board, say,
        el('div', { class: 'cs-pad is-' + n, role: 'group', 'aria-label': t('সংখ্যা', 'Numbers') }, keys),
        el('div', { class: 'cs-acts' }, [
            el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('মুছুন', 'Erase'), onclick: () => put(0) }),
        ]),
    ]));
    ctx.tools({ hint: () => hint() });

    const clash = (i) => g[i] && peers[i].some((j) => g[j] === g[i]);
    function draw() {
        const empty = g.filter((v) => !v).length;
        left.textContent = digits(empty); slip.textContent = digits(slips);
        cells.forEach((b, i) => {
            b.textContent = g[i] ? digits(g[i]) : '';
            b.classList.toggle('is-sel', i === sel);
            b.classList.toggle('is-same', sel >= 0 && g[sel] > 0 && g[i] === g[sel]);
            b.classList.toggle('is-bad', Boolean(clash(i)));
            b.setAttribute('aria-label', t('সারি ' + digits(Math.floor(i / n) + 1) + ', স্তম্ভ ' + digits(i % n + 1) + ': ' + (g[i] ? digits(g[i]) + (given[i] ? ' (দেওয়া)' : '') + (clash(i) ? ', মিলছে না' : '') : 'ফাঁকা'),
                'Row ' + (Math.floor(i / n) + 1) + ', column ' + (i % n + 1) + ': ' + (g[i] ? g[i] + (given[i] ? ' (given)' : '') + (clash(i) ? ', clashes' : '') : 'empty')));
        });
        keys.forEach((b, k) => {
            const need = n - g.filter((v) => v === k + 1).length;
            b.replaceChildren(digits(k + 1), el('small', { text: need > 0 ? digits(need) : '', 'aria-hidden': 'true' }));
            b.disabled = need <= 0;
            b.setAttribute('aria-label', t(digits(k + 1) + ' বসান, আর ' + digits(Math.max(0, need)) + 'টা বাকি', 'Place ' + (k + 1) + ', ' + Math.max(0, need) + ' left'));
        });
        if (!over && empty && empty <= 3) say.textContent = t('আর মাত্র ' + digits(empty) + 'টা ঘর!', 'Only ' + empty + ' to go!');
        else if (!over && empty === g.length - given.filter(Boolean).length) say.textContent = t('লাল দাগের ঘরে কোন সংখ্যা বসবে? নিচে টোকা দিন।', 'Which number goes in the marked cell? Tap it below.');
    }
    function pick(i) { if (over) return; sel = i; ctx.sound('tap'); draw(); }
    /* the rows, columns and boxes through cell i that are now full and clean */
    const units = (i) => {
        const r = Math.floor(i / n), c = i % n, all = [...Array(n * n).keys()];
        return [all.filter((j) => Math.floor(j / n) === r), all.filter((j) => j % n === c), all.filter((j) => Math.floor(Math.floor(j / n) / bh) === Math.floor(r / bh) && Math.floor(j % n / bw) === Math.floor(c / bw))]
            .filter((u) => new Set(u.map((j) => g[j])).size === n && u.every((j) => g[j]));
    };
    function put(v, free) {
        if (over || sel < 0) return;
        if (given[sel]) { ctx.toast(t('এটা দেওয়া সংখ্যা, বদলায় না', 'That number is given')); return; }
        if (g[sel] === v) return;
        ctx.start();
        g[sel] = v;
        cells.forEach((b) => b.classList.remove('hp-arc-pop', 'hp-arc-shake'));
        void cells[sel].offsetWidth;
        if (v && clash(sel)) {
            if (!free) slips++;
            cells[sel].classList.add('hp-arc-shake');
            ctx.sound('bad'); ctx.haptic(40);
            say.textContent = t('এই সারি, স্তম্ভ বা খোপে ' + digits(v) + ' আগেই আছে।', 'There is already a ' + v + ' in this row, column or box.');
        } else if (v) {
            const full = units(sel);
            if (full.length) { full.flat().forEach((j) => cells[j].classList.add('hp-arc-pop')); ctx.sound('good'); ctx.haptic(15); say.textContent = t('একটা সারি বা খোপ ভরল!', 'A line or box is complete!'); } else { cells[sel].classList.add('hp-arc-pop'); ctx.sound('pop'); ctx.haptic(8); say.textContent = ''; }
        } else { ctx.sound('tap'); say.textContent = ''; }
        draw();
        if (!g.includes(0) && !g.some((_, i) => clash(i))) end();
    }
    function hint() {
        if (over) return;
        if (sel < 0 || given[sel] || g[sel] === answer[sel]) sel = g.findIndex((v, i) => !given[i] && v !== answer[i]);
        if (sel < 0) return;
        hints++;
        put(answer[sel], true);
        if (!over) say.textContent = t('ইশারা: এই ঘরে ' + digits(answer[sel]) + ' বসে।', 'Hint: this cell takes ' + answer[sel] + '.');
    }
    function end() {
        over = true; sel = -1;
        const secs = ctx.elapsed(), bad = slips + hints;
        const score = Math.max(30, 100 - slips * 10 - hints * 15);
        const clock = digits(Math.floor(secs / 60)) + ':' + digits(String(secs % 60).padStart(2, '0'));
        draw();
        ctx.later(() => ctx.finish({
            score, won: true, quality: score / 100, stars: bad === 0 ? 3 : bad <= 2 ? 2 : 1, detail: { slips, hints, secs },
            title: bad === 0 ? t('নিখুঁত! একটাও হোঁচট নয়', 'Flawless! Not one slip') : t('ছক মিলে গেল!', 'The board is solved!'),
            text: t('সময় ' + clock, 'Time ' + clock) + (slips ? t(' · হোঁচট ' + digits(slips), ' · ' + slips + ' slips') : '') + (hints ? t(' · ইশারা ' + digits(hints), ' · ' + hints + ' hints') : '') + (bad ? t(' · হোঁচট আর ইশারা ছাড়া মেলালে তিন তারা', ' · no slips and no hints earns three stars') : ''),
            share: t(digits(n) + '×' + digits(n) + ' সুডোকু মেলালাম ' + clock + ' সময়ে' + (bad ? '' : ', একটাও হোঁচট ছাড়া') + ' 🧩', 'Solved the ' + n + '×' + n + ' sudoku in ' + clock + (bad ? '' : ' without a slip') + ' 🧩'),
        }), ctx.reduced ? 0 : 400);
    }

    const move = (d) => () => {
        if (over) return false;
        const i = sel < 0 ? 0 : sel + d;
        if (i < 0 || i >= n * n || (Math.abs(d) === 1 && sel >= 0 && Math.floor(i / n) !== Math.floor(sel / n))) return true;
        sel = i; draw(); cells[i].focus({ preventScroll: true });
        return true;
    };
    const map = { ArrowLeft: move(-1), ArrowRight: move(1), ArrowUp: move(-n), ArrowDown: move(n), Backspace: () => put(0), Delete: () => put(0), 0: () => put(0), h: () => hint() };
    for (let v = 1; v <= n; v++) { map[v] = () => put(v); map['০১২৩৪৫৬৭৮৯'[v]] = () => put(v); }
    ctx.keys(map);

    draw();
    const done = ctx.played();
    if (done) ctx.toast(t('আজকের এই ছক হয়ে গেছে: ' + digits(done.score) + '। এটা অনুশীলন।', 'Today\'s board is done: ' + done.score + '. This is practice.'));
    return { redraw: draw };
};

hpArcade.mount('chhoto-sudoku', {
    init: (stage, ctx) => play(stage, ctx, ctx.data),
    /* পাঁচমিশালি: a 4×4 board of its own with eight numbers given */
    short: (stage, ctx) => play(stage, ctx, quick(ctx.rng())),
    solve, peersOf, quick,
});
