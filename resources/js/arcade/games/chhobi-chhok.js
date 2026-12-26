/* D494: ছবির ছক (Picture Grid): the counts beside each row and above each column say how long the runs of filled
   cells are; fill the grid and a picture shows. The grids come from the server, where each was solved by line logic
   alone (one answer, no guessing): database/arcade/chhobi-chhok.php. Here: only the play.
   "ভরো" fills (a finger dragged fills a run), "কাটো" puts the player's own ✕ on a cell they know is empty.
   A fill on a cell that must stay empty is marked and counted. Keys: arrows, Space to fill, X to cross.
   After the play-test: where the cells would be under a finger's width (the 7×7 and 9×9 grids on a phone), "বড় ছক"
   shows the grid with 46px cells in a box that scrolls under the finger, the counts staying in sight; the choice is
   remembered, and on a grid whose cells would be under 36px it is on from the start. */

const runs = (line) => { const out = []; let n = 0; line.forEach((v) => { if (v) n++; else if (n) { out.push(n); n = 0; } }); if (n) out.push(n); return out.length ? out : [0]; };
/* a short round with nothing from the server: a small heart */
const HEART = { n: 5, rows: ['01010', '11111', '11111', '01110', '00100'], name: ['হৃদয়', 'Heart'] };

const play = (stage, ctx, puzzle) => {
    const { t, el, digits } = ctx;
    const n = puzzle.n;
    const want = puzzle.rows.flatMap((row) => [...row].map(Number));
    const rowClue = [...Array(n).keys()].map((r) => runs(want.slice(r * n, r * n + n)));
    const colClue = [...Array(n).keys()].map((c) => runs([...Array(n).keys()].map((r) => want[r * n + c])));
    ctx.css(`
        .cc { display: grid; grid-template-columns: minmax(0, 1fr); gap: .6rem; justify-items: center; }
        .cc-top { display: flex; width: 100%; justify-content: space-between; gap: .5rem; font-weight: 700; color: var(--color-peach-light); }
        .cc-top b { color: var(--color-peach); }
        .cc-g { display: grid; width: min(100%, 24rem, 56vh); gap: 2px; touch-action: none; }
        .cc-h { display: flex; gap: .25rem; font-family: var(--font-display); font-size: .95rem; font-weight: 800; line-height: 1.05; font-variant-numeric: tabular-nums; color: var(--color-peach); }
        .cc-h.is-col { flex-direction: column; align-items: center; justify-content: flex-end; gap: 0; padding-bottom: .2rem; }
        .cc-h.is-row { align-items: center; justify-content: flex-end; padding-inline-end: .35rem; }
        .cc-h.is-done { color: var(--color-sky-light); opacity: .55; }
        .cc-g.is-9 .cc-h { font-size: .82rem; }
        @media (max-width: 430px) { .cc-w:not(.is-zoom) .cc-g.is-7 { width: calc(100% + 1.2rem); margin-inline: -.6rem; } }
        .cc-c { position: relative; aspect-ratio: 1; min-width: 0; border-radius: .3rem; background: var(--color-paper); padding: 0; }
        .cc-c[data-s="1"] { background: var(--color-red); }
        .cc-c[data-s="2"]::after, .cc-c[data-s="3"]::after { content: '✕'; position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-size: .9rem; font-weight: 800; color: var(--color-sky-deep); }
        .cc-c[data-s="2"], .cc-c[data-s="3"] { background: var(--color-sky-tint); }
        .cc-c[data-s="3"] { background: var(--color-pink); }
        .cc-c[data-s="3"]::after { color: var(--color-red-dark); }
        .cc-c:focus-visible { z-index: 1; outline: 3px solid var(--color-red); outline-offset: 1px; }
        .cc-g.is-won .cc-c { border-radius: 0; }
        .cc-g.is-won .cc-c[data-s="1"] { background: var(--color-peach); }
        .cc-g.is-won .cc-c:not([data-s="1"]) { background: var(--color-sky-night); }
        .cc-g.is-won .cc-c::after { content: none; }
        .cc-w { display: grid; width: 100%; justify-items: center; }
        .cc-w.is-zoom { display: block; max-height: min(31rem, 62vh); overflow: auto; overscroll-behavior: contain; border: 2px solid var(--color-sky-light); border-radius: .6rem; }
        .cc-w.is-zoom .cc-g { width: max-content; touch-action: pan-x pan-y; }
        .cc-w.is-zoom .cc-h, .cc-w.is-zoom .cc-x { position: sticky; z-index: 2; background: var(--color-navy); }
        .cc-w.is-zoom .cc-h.is-row { left: 0; } .cc-w.is-zoom .cc-h.is-col { top: 0; }
        .cc-w.is-zoom .cc-x { top: 0; left: 0; z-index: 3; }
        .cc-w.is-zoom .cc-h { font-size: 1rem; }
        .cc-mode { display: grid; width: 100%; grid-auto-flow: column; grid-auto-columns: 1fr; gap: .5rem; }
        .cc-mode .hp-arc-k { min-height: 50px; }
        .cc-say { min-height: 1.4rem; text-align: center; font-weight: 700; color: var(--color-peach-light); }
        /* D509: a small phone: the window on a big board ends where the two buttons can still stand under it */
        @media (max-width: 380px) and (max-height: 760px) { .cc { gap: .35rem; } .cc-w.is-zoom { max-height: min(31rem, 62vh, calc(100dvh - 268px)); } .cc-say { font-size: .85rem; line-height: 1.3; } .cc-mode .hp-arc-k { min-height: 44px; } }
    `);
    // a cell: 0 untouched, 1 filled (always right), 2 the player's ✕, 3 a wrong fill (marked, counted)
    let s = Array(n * n).fill(0), cross = false, slips = 0, over = false, paint = null;

    const cells = s.map((_, i) => el('button', { type: 'button', class: 'cc-c' }));
    const heads = { r: rowClue.map(() => el('div', { class: 'cc-h is-row', 'aria-hidden': 'true' })), c: colClue.map(() => el('div', { class: 'cc-h is-col', 'aria-hidden': 'true' })) };
    const grid = el('div', { class: 'cc-g is-' + n, style: 'grid-template-columns: minmax(2.6rem, auto) repeat(' + n + ', minmax(0, 1fr))', role: 'group', 'aria-label': t('ছবির ছক', 'The picture grid') },
        [el('span', { class: 'cc-x' }), ...heads.c, ...[...Array(n).keys()].flatMap((r) => [heads.r[r], ...cells.slice(r * n, r * n + n)])]);
    const left = el('b'), bad = el('b');
    const fillBtn = el('button', { type: 'button', class: 'hp-arc-k', text: '■ ' + t('ভরো', 'Fill'), onclick: () => setMode(false) });
    const crossBtn = el('button', { type: 'button', class: 'hp-arc-k', text: '✕ ' + t('কাটো', 'Cross'), onclick: () => setMode(true) });
    const say = el('p', { class: 'cc-say', 'aria-live': 'polite' });
    const wrap = el('div', { class: 'cc-w' }, [grid]);
    const zoomBtn = el('button', { type: 'button', class: 'hp-arc-k', 'aria-pressed': 'false', text: '⊕ ' + t('বড় ছক', 'Big cells'), onclick: () => { zoom(!zoomed); ctx.store.set('zoom', zoomed ? 1 : 0); ctx.sound('tap'); } });
    const tools = el('div', { class: 'cc-mode', role: 'group', 'aria-label': t('কী করবেন', 'Tool') }, [fillBtn, crossBtn]);
    stage.append(el('div', { class: 'cc' }, [
        el('div', { class: 'cc-top' }, [el('span', {}, [t('বাকি ভরা ঘর ', 'Cells to fill '), left]), el('span', {}, [t('ভুল ', 'Slips '), bad])]),
        wrap, say, tools,
    ]));
    // big cells: the grid at 46px a cell inside a box that scrolls; a tap fills, a drag moves the grid
    let zoomed = false;
    const small = cells[0].getBoundingClientRect().width;
    function zoom(on) {
        zoomed = on;
        wrap.classList.toggle('is-zoom', on);
        grid.style.gridTemplateColumns = on ? '3.2rem repeat(' + n + ', 46px)' : 'minmax(2.6rem, auto) repeat(' + n + ', minmax(0, 1fr))';
        zoomBtn.setAttribute('aria-pressed', String(on));
        if (on) say.textContent = t('বড় ছক: আঙুল টেনে ছক সরান, ঘরে টোকা দিলে ভরে।', 'Big cells: drag to move the grid, tap a cell to fill it.');
    }
    if (small && small < 41.5) { tools.append(zoomBtn); if (ctx.store.get('zoom', small < 36 ? 1 : 0)) zoom(true); }

    const total = want.filter(Boolean).length;
    const got = () => s.filter((v) => v === 1).length;
    const lineOf = (i, col) => [...Array(n).keys()].map((k) => (col ? k * n + i : i * n + k));
    const lineDone = (cellsOf) => cellsOf.every((j) => !want[j] || s[j] === 1);
    function setMode(x) { cross = x; fillBtn.setAttribute('aria-pressed', String(!x)); crossBtn.setAttribute('aria-pressed', String(x)); ctx.sound('tap'); }
    function draw() {
        left.textContent = digits(total - got()); bad.textContent = digits(slips);
        cells.forEach((b, i) => {
            b.dataset.s = s[i];
            const r = Math.floor(i / n), c = i % n;
            b.setAttribute('aria-label', t('সারি ' + digits(r + 1) + ' (' + rowClue[r].map(digits).join(' ') + '), স্তম্ভ ' + digits(c + 1) + ' (' + colClue[c].map(digits).join(' ') + '): ' + ['ফাঁকা', 'ভরা', 'কাটা', 'ভুল, কাটা'][s[i]],
                'Row ' + (r + 1) + ' (' + rowClue[r].join(' ') + '), column ' + (c + 1) + ' (' + colClue[c].join(' ') + '): ' + ['blank', 'filled', 'crossed', 'wrong, crossed'][s[i]]));
        });
        heads.r.forEach((h, r) => { h.replaceChildren(...rowClue[r].map((v) => el('span', { text: digits(v) }))); h.classList.toggle('is-done', lineDone(lineOf(r, false))); });
        heads.c.forEach((h, c) => { h.replaceChildren(...colClue[c].map((v) => el('span', { text: digits(v) }))); h.classList.toggle('is-done', lineDone(lineOf(c, true))); });
    }
    /* one cell, by the tool in hand. Returns false when a drag should stop (a wrong fill). */
    function act(i, how) {
        if (over) return false;
        if (how === 'fill') {
            if (s[i] !== 0 && s[i] !== 2) return true;
            ctx.start();
            if (!want[i]) {
                s[i] = 3; slips++;
                ctx.sound('bad'); ctx.haptic(40);
                cells[i].classList.remove('hp-arc-shake'); void cells[i].offsetWidth; cells[i].classList.add('hp-arc-shake');
                say.textContent = t('এই ঘরটা ফাঁকা থাকবে। সারি আর স্তম্ভের সংখ্যা মিলিয়ে দেখুন।', 'This cell stays empty. Check the row and the column counts.');
                draw();
                return false;
            }
            s[i] = 1;
            cells[i].classList.remove('hp-arc-pop'); void cells[i].offsetWidth; cells[i].classList.add('hp-arc-pop');
            // a row or a column whose filled cells are all found: its other cells get their ✕ by themselves
            let closed = 0;
            [lineOf(Math.floor(i / n), false), lineOf(i % n, true)].forEach((l) => { if (lineDone(l)) { closed++; l.forEach((j) => { if (s[j] === 0) s[j] = 2; }); } });
            ctx.sound(closed ? 'good' : 'pop'); ctx.haptic(closed ? 15 : 6);
            const rest = total - got();
            say.textContent = rest && rest <= 3 ? t('আর মাত্র ' + digits(rest) + 'টা ঘর!', 'Only ' + rest + ' to go!') : closed ? t('একটা লাইন মিলে গেল!', 'A line is complete!') : '';
            draw();
            if (!rest) end();
            return true;
        }
        if (how === 'cross' && s[i] === 0) { ctx.start(); s[i] = 2; ctx.sound('tap'); draw(); } else if (how === 'clear' && s[i] === 2) { s[i] = 0; ctx.sound('tap'); draw(); }
        return true;
    }
    const toolAt = (i) => (cross ? (s[i] === 2 ? 'clear' : 'cross') : 'fill');
    const cellAt = (e) => { const b = document.elementFromPoint(e.clientX, e.clientY); return b ? cells.indexOf(b) : -1; };
    ctx.on(grid, 'pointerdown', (e) => { if (zoomed) return; const i = cellAt(e); if (i < 0 || over) return; e.preventDefault(); paint = toolAt(i); if (!act(i, paint)) paint = null; });
    ctx.on(grid, 'pointermove', (e) => { if (!paint || zoomed) return; const i = cellAt(e); if (i >= 0 && !act(i, paint)) paint = null; });
    ['pointerup', 'pointercancel'].forEach((type) => ctx.on(document, type, () => { paint = null; }));
    // a click that did not come from a pointer (Enter or Space on a focused cell, a screen reader's tap)
    cells.forEach((b, i) => ctx.on(b, 'click', (e) => { if (e.detail === 0 || zoomed) act(i, toolAt(i)); }));

    function end() {
        over = true;
        const score = Math.max(40, 100 - slips * 10);
        const name = puzzle.name ? t(puzzle.name[0], puzzle.name[1]) : '';
        grid.classList.add('is-won');
        cells.forEach((b, i) => { if (s[i] === 1) ctx.later(() => b.classList.add('hp-arc-pop'), ctx.reduced ? 0 : (i % n + Math.floor(i / n)) * 30); });
        say.textContent = name ? t('ফুটে উঠল: ' + name + '!', 'It is a ' + name.toLowerCase() + '!') : t('নকশা ফুটে উঠল!', 'The pattern is out!');
        ctx.later(() => ctx.finish({
            score, won: true, quality: score / 100, stars: slips === 0 ? 3 : slips <= 2 ? 2 : 1, detail: { slips, n },
            title: name ? t('ফুটে উঠল: ' + name + '!', 'It is a ' + name.toLowerCase() + '!') : slips ? t('নকশা ফুটল!', 'The pattern is out!') : t('নিখুঁত নকশা!', 'A flawless pattern!'),
            text: slips ? t(digits(slips) + 'টা ভুল ঘর · একটাও ভুল না হলে তিন তারা', slips + ' wrong cells · none earns three stars') : t('একটাও ভুল ঘর নয়', 'Not one wrong cell'),
            share: t(digits(n) + '×' + digits(n) + ' ছবির ছক মেলালাম' + (slips ? '' : ', একটাও ভুল ছাড়া') + ' 🖼', 'Solved the ' + n + '×' + n + ' picture grid' + (slips ? '' : ' without a slip') + ' 🖼'),
        }), ctx.reduced ? 100 : 1100);
    }

    const move = (d) => () => {
        const i = cells.indexOf(document.activeElement);
        if (i < 0) { cells[0].focus(); return; }
        const j = i + d;
        if (j < 0 || j >= n * n || (Math.abs(d) === 1 && Math.floor(j / n) !== Math.floor(i / n))) return;
        cells[j].focus();
    };
    const onCell = (how) => () => { const i = cells.indexOf(document.activeElement); if (i < 0) return false; act(i, how === 'cross' && s[i] === 2 ? 'clear' : how); return true; };
    ctx.keys({ ArrowLeft: move(-1), ArrowRight: move(1), ArrowUp: move(-n), ArrowDown: move(n), x: onCell('cross'), f: onCell('fill') });

    setMode(false);
    draw();
    if (!zoomed) say.textContent = t('বড় সংখ্যার লাইন থেকে শুরু করুন। ঘরে টোকা দিলে ভরে।', 'Start with the biggest counts. Tap a cell to fill it.');
    const done = ctx.played();
    if (done) ctx.toast(t('আজকের এই ছক হয়ে গেছে: ' + digits(done.score) + '। এটা অনুশীলন।', 'Today\'s grid is done: ' + done.score + '. This is practice.'));
    return { redraw: draw };
};

hpArcade.mount('chhobi-chhok', {
    init: (stage, ctx) => play(stage, ctx, ctx.data),
    /* পাঁচমিশালি: the day's easy grid when the page has one, else a small heart */
    short: (stage, ctx) => play(stage, ctx, ctx.data && ctx.data.n === 5 ? ctx.data : HEART),
});
