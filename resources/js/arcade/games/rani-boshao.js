/* D494: রানি বসাও (Place the Queens): put one queen in every row so that no two share a row, a column or a diagonal
   (the chess queen's move), and every coloured মহল (quarter) of the board holds exactly one.
   The day's board comes from the day's seed, the same for everyone. The file lists every queen arrangement of the
   board size, draws the quarters around one of them and keeps the board only when exactly ONE arrangement fits the
   quarters and the queens already placed: so there is always one answer and no guessing. */

const play = (stage, ctx, short) => {
    const { t, el, digits } = ctx;
    const LV = { sohoj: [5, 1, true], majhari: [6, 1, false], kothin: [7, 0, false] };
    const [n, given, sight] = short ? LV.sohoj : LV[ctx.level] || LV.sohoj;
    const R = ctx.rng();

    ctx.css(`
        .rb { display: grid; gap: .6rem; margin-inline: auto; width: min(100%, 56vh, 28rem); }
        .rb-top { display: flex; align-items: center; justify-content: space-between; gap: .5rem; font-weight: 700; }
        .rb-top b { font-family: var(--font-display); font-size: 1.4rem; color: var(--color-peach); }
        .rb-board { display: grid; aspect-ratio: 1; overflow: hidden; border: 3px solid var(--color-paper); border-radius: .9rem; background: var(--color-navy); }
        .rb-c { position: relative; display: flex; min-width: 0; min-height: 0; overflow: hidden; padding: 0; align-items: center; justify-content: center; border: 1px solid rgba(19,33,44,.3); font-size: calc(min(100vw, 28rem) / var(--n) * .5); line-height: 1; color: var(--color-navy); }
        .rb-c:focus-visible { outline: 3px solid var(--color-red); outline-offset: -3px; z-index: 1; }
        .rb-r0 { background: var(--color-peach-light); } .rb-r1 { background: var(--color-sky-light); } .rb-r2 { background: var(--color-pink); } .rb-r3 { background: var(--color-peach); }
        .rb-r4 { background: var(--color-sky-tint); } .rb-r5 { background: var(--color-paper); } .rb-r6 { background: var(--color-peach-deep); }
        .rb-c.is-q span { animation: hp-arc-pop .22s ease-out; }
        .rb-c.is-x { color: rgba(19,33,44,.55); font-size: calc(min(100vw, 28rem) / var(--n) * .3); }
        .rb-c.is-seen::after { content: ''; position: absolute; width: 22%; height: 22%; border-radius: 999px; background: rgba(19,33,44,.28); }
        .rb-c.is-fix::before { content: ''; position: absolute; inset: 12%; border: 2px dashed var(--color-navy); border-radius: 999px; }
        .rb-c.is-bad { background: var(--color-red); color: #fff; }
        .rb-c.is-bad span { animation: hp-arc-shake .3s; }
        .rb-modes { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: .5rem; }
        .rb-modes .hp-arc-k { min-height: 50px; font-size: 1rem; }
        .rb-hint { min-height: 2.6rem; text-align: center; color: var(--color-peach-light); }
        @media (prefers-reduced-motion: reduce) { .rb-c span { animation: none !important; } }
    `);

    /* every way to stand n queens that do not attack one another: a list of column-per-row */
    const all = [];
    (function place(cols) {
        const r = cols.length;
        if (r === n) { all.push(cols.slice()); return; }
        for (let c = 0; c < n; c++) if (cols.every((d, q) => d !== c && Math.abs(d - c) !== r - q)) { cols.push(c); place(cols); cols.pop(); }
    })([]);
    let sol, reg, fixed, tries = 0;
    for (;;) {
        sol = R.pick(all);
        reg = new Int8Array(n * n).fill(-1);
        sol.forEach((c, r) => { reg[r * n + c] = r; });
        let open = n * n - n;
        while (open) {
            const id = R.int(n), mine = [];
            for (let i = 0; i < n * n; i++) if (reg[i] === id) { const x = i % n; for (const d of [x > 0 ? i - 1 : -1, x < n - 1 ? i + 1 : -1, i - n, i + n]) if (d >= 0 && d < n * n && reg[d] === -1) mine.push(d); }
            if (mine.length) { reg[R.pick(mine)] = id; open--; }
        }
        // the queens that stand from the start; after many failed tries one more is given, so a board always comes
        fixed = R.shuffle([...Array(n).keys()]).slice(0, given + Math.floor(++tries / 150));
        const fits = all.filter((s) => fixed.every((r) => s[r] === sol[r]) && new Set(s.map((c, r) => reg[r * n + c])).size === n);
        if (fits.length === 1) break;
    }
    // number the quarters in reading order so the colours do not give the queens away
    const order = []; reg.forEach((id) => { if (!order.includes(id)) order.push(id); });
    reg = reg.map((id) => order.indexOf(id));

    const Q = 1, X = 2;
    const cell = new Uint8Array(n * n);
    fixed.forEach((r) => { cell[r * n + sol[r]] = Q; });
    const isFixed = (i) => fixed.includes(Math.floor(i / n)) && sol[Math.floor(i / n)] === i % n;
    let mode = Q, hints = 0, slips = 0, over = false;
    const done = ctx.played();

    const countB = el('b');
    const board = el('div', { class: 'rb-board', style: `grid-template-columns: repeat(${n}, minmax(0, 1fr)); grid-template-rows: repeat(${n}, minmax(0, 1fr)); --n: ${n}`, role: 'grid', 'aria-label': t('রানির ছক', 'The queens\' board') });
    const cells = [...cell].map((_, i) => {
        const x = i % n, y = Math.floor(i / n), edge = (j) => (j < 0 || reg[j] !== reg[i] ? '4px solid var(--color-navy)' : '');
        const b = el('button', { type: 'button', class: 'rb-c rb-r' + reg[i], onclick: () => tap(i) }, [el('span', { 'aria-hidden': 'true' })]);
        if (x > 0 && edge(i - 1)) b.style.borderLeft = edge(i - 1);
        if (y > 0 && edge(i - n)) b.style.borderTop = edge(i - n);
        return b;
    });
    board.append(...cells);
    const say = el('p', { class: 'rb-hint', 'aria-live': 'polite' });
    const bQ = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('♛ রানি', '♛ Queen'), onclick: () => { mode = Q; draw(); } });
    const bX = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('× হবে না', '× Not here'), onclick: () => { mode = X; draw(); } });
    const bH = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('একটা দেখাও', 'Show one'), onclick: () => hint() });
    stage.append(el('div', { class: 'rb' }, [
        el('p', { class: 'rb-top' }, [el('span', { text: t('রানি বসেছে', 'Queens placed') }), countB]),
        board, el('div', { class: 'rb-modes' }, [bQ, bX, bH]), say,
    ]));

    const attacks = (a, b) => { const ax = a % n, ay = Math.floor(a / n), bx = b % n, by = Math.floor(b / n); return ax === bx ? 'col' : ay === by ? 'row' : Math.abs(ax - bx) === Math.abs(ay - by) ? 'diag' : reg[a] === reg[b] ? 'reg' : ''; };
    const WHY = { row: t('একই সারিতে দুই রানি!', 'Two queens in one row!'), col: t('একই স্তম্ভে দুই রানি!', 'Two queens in one column!'), diag: t('কোনাকুনি দুই রানি মুখোমুখি!', 'Two queens on one diagonal!'), reg: t('এক মহলে দুই রানি!', 'Two queens in one quarter!') };
    const queens = () => [...cell.keys()].filter((i) => cell[i] === Q);

    function draw() {
        const qs = queens(), bad = new Set();
        qs.forEach((a) => qs.forEach((b) => { if (a < b && attacks(a, b)) { bad.add(a); bad.add(b); } }));
        cells.forEach((b, i) => {
            const seen = sight && !cell[i] && qs.some((q) => attacks(q, i));
            b.className = 'rb-c rb-r' + reg[i] + (cell[i] === Q ? ' is-q' : cell[i] === X ? ' is-x' : '') + (bad.has(i) ? ' is-bad' : '') + (isFixed(i) ? ' is-fix' : '') + (seen ? ' is-seen' : '');
            const mark = cell[i] === Q ? '♛' : cell[i] === X ? '✕' : '';
            if (b.firstChild.textContent !== mark) b.firstChild.textContent = mark;
            b.setAttribute('aria-label', t('সারি ' + digits(Math.floor(i / n) + 1) + ', ঘর ' + digits(i % n + 1) + ', মহল ' + digits(reg[i] + 1), 'Row ' + (Math.floor(i / n) + 1) + ', square ' + (i % n + 1) + ', quarter ' + (reg[i] + 1))
                + (cell[i] === Q ? t(': রানি', ': queen') + (isFixed(i) ? t(' (বাঁধা)', ' (fixed)') : '') + (bad.has(i) ? t(', ধরা পড়ছে', ', attacked') : '') : cell[i] === X ? t(': কাটা', ': crossed out') : ''));
        });
        countB.textContent = digits(qs.length) + ' / ' + digits(n);
        bQ.setAttribute('aria-pressed', String(mode === Q)); bX.setAttribute('aria-pressed', String(mode === X));
        ctx.score(Math.max(20, 100 - hints * 20 - slips * 5));
        return bad;
    }

    function tap(i) {
        if (over) return;
        if (isFixed(i)) { ctx.toast(t('এই রানি গোড়া থেকেই বসানো', 'This queen was placed for you')); return; }
        ctx.start();
        const was = cell[i];
        cell[i] = mode === X ? (was === X ? 0 : X) : was === Q ? 0 : Q;
        if (cell[i] === Q) {
            const hit = queens().map((q) => (q !== i ? attacks(q, i) : '')).find(Boolean);
            if (hit) { slips++; ctx.sound('bad'); ctx.haptic(35); say.textContent = WHY[hit]; }
            else { ctx.sound('pop'); ctx.haptic(10); say.textContent = ''; ctx.announce(t('রানি বসল', 'Queen placed')); }
        } else ctx.sound('tap');
        const bad = draw();
        const qs = queens();
        if (qs.length === n && !bad.size) end();
        else if (qs.length === n - 1 && !bad.size && cell[i] === Q) ctx.near(t('আর একটা রানি!', 'One more queen!'));
    }

    function hint() {
        if (over) return;
        ctx.start();
        // the first row whose queen is missing or wrong gets its true queen
        const r = [...Array(n).keys()].find((y) => cell[y * n + sol[y]] !== Q);
        if (r === undefined) return;
        for (let x = 0; x < n; x++) if (cell[r * n + x] === Q) cell[r * n + x] = 0;
        cell[r * n + sol[r]] = Q; hints++;
        ctx.sound('tap');
        say.textContent = t('সারি ' + digits(r + 1) + '-এর রানি দেখানো হল (২০ পয়েন্ট কমল)।', 'Row ' + (r + 1) + '\'s queen is shown (20 points less).');
        const bad = draw();
        if (queens().length === n && !bad.size) end();
    }

    function end() {
        over = true;
        const score = Math.max(20, 100 - hints * 20 - slips * 5);
        ctx.later(() => ctx.finish({
            score, won: true, quality: score / 100, stars: !hints && !slips ? 3 : score >= 70 ? 2 : 1,
            detail: { hints, slips, size: n },
            title: !hints && !slips ? t('নিখুঁত দরবার!', 'A flawless court!') : t('সব রানি নিরাপদ!', 'Every queen is safe!'),
            text: !hints && !slips ? t('একটাও ভুল চাল নয়, একটাও সাহায্য নয়।', 'Not one slip, not one hint.') : t(digits(slips) + ' বার রানি ধরা পড়েছে, ' + digits(hints) + ' বার সাহায্য নিয়েছেন। নিখুঁত হলে তিন তারা!', slips + ' slips, ' + hints + ' hints. A clean board earns three stars!'),
            share: t(digits(n) + '×' + digits(n) + ' ছকে ' + digits(n) + ' রানি বসালাম ♛', n + ' queens placed on a ' + n + '×' + n + ' board ♛'),
        }), 500);
    }

    const move = (d) => () => { const at = cells.indexOf(document.activeElement); if (at < 0) { cells[0].focus(); return; } const x = at % n + d[0], y = Math.floor(at / n) + d[1]; if (x >= 0 && x < n && y >= 0 && y < n) cells[y * n + x].focus(); };
    ctx.keys({
        ArrowLeft: move([-1, 0]), ArrowRight: move([1, 0]), ArrowUp: move([0, -1]), ArrowDown: move([0, 1]),
        x: () => { const at = cells.indexOf(document.activeElement); if (at < 0) return false; const m = mode; mode = X; tap(at); mode = m; draw(); },
        h: () => hint(),
    });
    draw();
    say.textContent = sight ? t('ঘরে টোকা দিয়ে রানি বসান। ছোট ফোঁটা মানে: ওখানে কোনো রানির নজর পড়ছে।', 'Tap a square to place a queen. A small dot means a queen already watches that square.') : t('ঘরে টোকা দিয়ে রানি বসান; যেখানে হবে না, "× হবে না" বেছে সেখানে দাগ দিন।', 'Tap a square to place a queen; mark the impossible ones with "× Not here".');
    if (done) ctx.toast(t('আজকের এই ধাপ হয়ে গেছে: ' + digits(done.score) + '। এটা অনুশীলন।', 'Today\'s board is done: ' + done.score + '. This is practice.'));
    return { redraw: draw };
};

hpArcade.mount('rani-boshao', { init: (stage, ctx) => play(stage, ctx, false), short: (stage, ctx) => play(stage, ctx, true) });
