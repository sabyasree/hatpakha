/* D494: গুণের ছক (Times Grid): a small multiplication table with its cells empty. A number is called; tap the cell
   where it belongs (row × column). Fill the grid, get a new one and five more seconds. A minute to start with; a
   wrong cell costs two seconds. Grids grow as the run goes on.
   make() calls exactly the products of the grid, shuffled, so a called number always has an empty cell waiting;
   fits() checks that (tests/Feature/ArcadeMathTest.php, 200 seeds a level). Keys: arrows move, Enter places. */

/* grid number i (0…) of a level: { rows, cols, queue } */
const make = (rnd, level, i) => {
    const size = level === 'sohoj' ? 3 : level === 'majhari' ? (i < 1 ? 3 : 4) : 4;
    const from = level === 'sohoj' ? 1 : level === 'majhari' ? 2 : 3, to = level === 'sohoj' ? (i < 2 ? 5 : 6) : level === 'majhari' ? 9 : (i < 1 ? 9 : 12);
    const nums = Array.from({ length: to - from + 1 }, (_, k) => from + k);
    const rows = rnd.shuffle(nums).slice(0, size), cols = rnd.shuffle(nums).slice(0, size);
    return { rows, cols, queue: rnd.shuffle(rows.flatMap((r) => cols.map((c) => r * c))) };
};
/* cells for one, two and three stars: what a person can reach at each level (bigger tables take longer a cell) */
const MARKS = { sohoj: [15, 30, 45], majhari: [10, 20, 30], kothin: [8, 15, 22] };
const fits = (g) => { const a = g.rows.flatMap((r) => g.cols.map((c) => r * c)).sort((x, y) => x - y), b = [...g.queue].sort((x, y) => x - y); return g.rows.length === g.cols.length && new Set(g.rows).size === g.rows.length && new Set(g.cols).size === g.cols.length && a.length === b.length && a.every((v, k) => v === b[k]); };

const play = (secs) => (stage, ctx) => {
    const { t, el, digits } = ctx;
    const level = ctx.level || 'sohoj';
    ctx.css(`
        .gc { display: grid; gap: .55rem; max-width: 25rem; margin-inline: auto; }
        .gc-top { display: flex; align-items: center; gap: .6rem; font-weight: 800; font-variant-numeric: tabular-nums; }
        .gc-bar { flex: 1; height: .7rem; overflow: hidden; border: 2px solid #fff; border-radius: 999px; }
        .gc-bar i { display: block; height: 100%; background: var(--color-red); transform-origin: left; transition: transform .4s linear; }
        .gc-call { display: flex; align-items: center; justify-content: center; gap: .7rem; min-height: 4.6rem; }
        .gc-call b { display: grid; min-width: 4.4rem; height: 4.4rem; place-items: center; border: 3px dashed var(--color-navy); border-radius: 50%; background: var(--color-peach); box-shadow: 0 0 0 3px var(--color-peach); padding: 0 .4rem; color: var(--color-navy); font-family: var(--font-display); font-size: 2.1rem; font-variant-numeric: tabular-nums; }
        .gc-call span { color: var(--color-peach-light); font-weight: 700; }
        .gc-call small { display: grid; min-width: 2.4rem; height: 2.4rem; place-items: center; border-radius: 50%; background: rgba(255,255,255,.14); font-family: var(--font-display); font-size: 1.05rem; color: var(--color-peach-light); }
        .gc-msg { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach); }
        .gc-grid { display: grid; gap: .35rem; margin-inline: auto; width: min(100%, var(--gw)); }
        .gc-h { display: grid; place-items: center; border-radius: .6rem; background: var(--color-sky); color: var(--color-navy); font-family: var(--font-display); font-size: 1.45rem; min-height: 46px; }
        .gc-h.is-x { background: transparent; color: var(--color-peach); font-size: 1.6rem; }
        .gc-c { min-width: 0; min-height: 52px; border: 2px dashed var(--color-peach); border-radius: .6rem; background: rgba(255,255,255,.08); padding: 0; color: var(--color-navy); font-family: var(--font-display); font-size: 1.45rem; font-variant-numeric: tabular-nums; }
        .gc-c.is-set { border: 2px solid var(--color-navy); background: var(--color-paper); }
        .gc-c:focus-visible { outline: 3px solid #fff; }
    `);
    const rnd = ctx.random();
    const hit = ctx.milestones([100, 250, 500, 1000]);
    let board = 0, g = null, filled = [], at = 0, left = secs, score = 0, cells = 0, chain = 0, wrong = 0, missed = [], over = false, clock = null, busy = false;
    const info = el('span');
    const fill = el('i', { style: 'transform: scaleX(1)' });
    const call = el('div', { class: 'gc-call', 'aria-live': 'polite' });
    const msg = el('p', { class: 'gc-msg', text: t('ডাকা সংখ্যাটা কোন ঘরে বসবে? সারি × কলাম', 'Where does the called number go? Row × column') });
    const grid = el('div', { class: 'gc-grid', role: 'group', 'aria-label': t('গুণের ছক', 'The times grid') });
    stage.append(el('div', { class: 'gc' }, [el('div', { class: 'gc-top' }, [el('div', { class: 'gc-bar', 'aria-hidden': 'true' }, [fill]), info]), call, msg, grid]));

    function deal() {
        g = make(rnd, level, board);
        filled = g.queue.map(() => false); at = 0;
        if (board && g.rows.length > make(rnd, level, board - 1).rows.length) ctx.toast(t('এবার বড় ছক!', 'A bigger grid now!'));
        draw(true);
    }
    const clockShow = () => { info.textContent = digits(Math.max(0, left)) + t(' সে.', ' s'); fill.style.transform = 'scaleX(' + Math.max(0, Math.min(1, left / secs)) + ')'; };
    function draw(fresh) {
        const n = g.rows.length, kids = [el('span', { class: 'gc-h is-x', 'aria-hidden': 'true', text: '×' })];
        g.cols.forEach((c) => kids.push(el('span', { class: 'gc-h', text: digits(c) })));
        g.rows.forEach((r, y) => {
            kids.push(el('span', { class: 'gc-h', text: digits(r) }));
            g.cols.forEach((c, x) => { const k = y * n + x; kids.push(el('button', { type: 'button', class: 'gc-c' + (filled[k] ? ' is-set' : ''), 'data-k': k, 'aria-label': digits(r) + ' × ' + digits(c) + (filled[k] ? ' = ' + digits(r * c) : ''), text: filled[k] ? digits(r * c) : '', onclick: () => tap(k) })); });
        });
        grid.style.gridTemplateColumns = 'repeat(' + (n + 1) + ', 1fr)';
        grid.style.setProperty('--gw', (n + 1) * 4.4 + 'rem');
        grid.replaceChildren(...kids);
        if (fresh) grid.classList.add('hp-arc-pop'); else grid.classList.remove('hp-arc-pop');
        const q = g.queue;
        call.replaceChildren(el('span', { text: t('বসান', 'Place') }), el('b', { class: 'hp-arc-pop', 'aria-label': t('ডাকা সংখ্যা ' + digits(q[at]), 'Called: ' + q[at]), text: digits(q[at]) }), ...[q[at + 1], q[at + 2]].filter((v) => v !== undefined).map((v) => el('small', { 'aria-hidden': 'true', text: digits(v) })));
        clockShow();
        ctx.score(score);
    }
    function begin() {
        if (clock || over) return;
        ctx.start();
        clock = ctx.timer(36000, () => { if (over || !clock) return; left--; clockShow(); if (left <= 5 && left > 0) ctx.sound('tick'); if (left <= 0) end(); });
    }
    function tap(k) {
        if (over || busy || filled[k]) return;
        begin();
        const n = g.rows.length, r = g.rows[Math.floor(k / n)], c = g.cols[k % n], want = g.queue[at];
        if (r * c !== want) {
            // the easy level takes no time for a mistake (it is where the tables are learnt); the others take two seconds
            const cut = level === 'sohoj' ? 0 : 2;
            chain = 0; wrong++; left -= cut;
            // the fact that was wanted, kept for the result sheet
            const home = g.queue.findIndex((_, j) => !filled[j] && g.rows[Math.floor(j / n)] * g.cols[j % n] === want);
            const fact = home < 0 ? '' : digits(g.rows[Math.floor(home / n)]) + ' × ' + digits(g.cols[home % n]) + ' = ' + digits(want);
            if (fact && !missed.includes(fact)) missed.push(fact);
            ctx.sound('bad'); ctx.haptic(40);
            msg.textContent = t(digits(r) + ' × ' + digits(c) + ' = ' + digits(r * c) + ', ' + digits(want) + ' নয়' + (cut ? ' · −' + digits(cut) + ' সে.' : ''), r + ' × ' + c + ' = ' + (r * c) + ', not ' + want + (cut ? ' · −' + cut + ' s' : ''));
            ctx.announce(msg.textContent);
            const node = grid.querySelector('[data-k="' + k + '"]');
            node.classList.remove('hp-arc-shake'); void node.offsetWidth; node.classList.add('hp-arc-shake');
            clockShow();
            if (left <= 0) end();
            return;
        }
        filled[k] = true; at++; cells++; chain++;
        const gain = 5 + Math.min(5, chain - 1);
        score += gain;
        ctx.sound('pop'); ctx.haptic(10);
        msg.textContent = t(digits(r) + ' × ' + digits(c) + ' = ' + digits(want) + ' · +' + digits(gain), r + ' × ' + c + ' = ' + want + ' · +' + gain);
        if (at < g.queue.length) { draw(); grid.querySelector('[data-k="' + k + '"]').classList.add('hp-arc-pop'); if (document.activeElement === document.body) grid.querySelector('[data-k="' + k + '"]')?.focus({ preventScroll: true }); hit(score); return; }
        // the grid is full: twenty points, five seconds, a new grid
        score += 20; left += 5; board++;
        busy = true;
        filled[k] = true;
        grid.querySelector('[data-k="' + k + '"]').textContent = digits(want);
        grid.querySelector('[data-k="' + k + '"]').classList.add('is-set');
        ctx.toast(t('ছক ভর্তি! +২০ · সময় +৫', 'Grid full! +20 · +5 s').replace('২০', digits(20)).replace('৫', digits(5)), 'is-good');
        ctx.sound('good'); ctx.haptic([15, 30, 15]);
        ctx.score(score); clockShow();
        ctx.later(() => { busy = false; deal(); hit(score); }, ctx.reduced ? 150 : 450);
    }
    function end() {
        if (over) return;
        over = true;
        const marks = MARKS[level] || MARKS.sohoj, stars = marks.filter((m) => cells >= m).length, need = stars < 3 ? marks[stars] - cells : 0, rest = g.queue.length - at;
        ctx.finish({
            score, won: cells > 0, stars, detail: { cells, wrong, boards: board },
            title: cells ? t(digits(cells) + 'টা ঘর ভরেছেন', cells + ' cells filled') : t('সময় শেষ', 'Time is up'),
            text: (rest <= 2 && cells ? t('ছকটা ভরতে আর ' + digits(rest) + 'টা ঘর বাকি ছিল! ', 'Only ' + rest + ' more to fill the grid! ') : '') + (need ? t('আর ' + digits(need) + 'টা ঘরে ' + (stars ? 'পরের' : 'প্রথম') + ' তারা।', need + ' more cells for ' + (stars ? 'the next' : 'the first') + ' star.') : t('তিন তারার দৌড়!', 'A three-star run!'))
                + (missed.length ? t(' ফসকেছিল: ', ' Missed: ') + missed.slice(-2).join(', ') + t('। পরের বার এগুলো ধরুন।', '. Catch these next time.') : wrong === 0 && cells ? t(' একটাও ভুল ঘর নয়!', ' Not one wrong cell!') : ''),
            share: t('গুণের ছকে ' + digits(cells) + 'টা ঘর ভরলাম, ' + digits(board) + 'টা ছক পুরো ×', cells + ' cells of the times grid filled, ' + board + ' grids complete ×'),
            card: cells ? t(digits(cells) + 'টা ঘর', cells + ' cells') : null,
        });
    }
    const step = (d) => () => {
        const n = g.rows.length, k = Number(document.activeElement?.dataset?.k ?? -1);
        if (k < 0) { grid.querySelector('.gc-c')?.focus(); return; }
        const to = k + d;
        if (to < 0 || to >= n * n || (Math.abs(d) === 1 && Math.floor(to / n) !== Math.floor(k / n))) return;
        grid.querySelector('[data-k="' + to + '"]')?.focus();
    };
    ctx.keys({ ArrowLeft: step(-1), ArrowRight: step(1), ArrowUp: () => step(-g.rows.length)(), ArrowDown: () => step(g.rows.length)() });
    deal();
    return { redraw: () => { const k = document.activeElement?.dataset?.k; draw(); if (k !== undefined) grid.querySelector('[data-k="' + k + '"]')?.focus(); } };
};

hpArcade.mount('guner-chhok', { init: play(60), short: play(45), make, fits, MARKS });
