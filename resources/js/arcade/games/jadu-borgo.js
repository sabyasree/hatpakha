/* D494: জাদু-বর্গ (Magic Square): every row, every column and both diagonals add up to the same number. Some cells
   are given; fill the rest. A square is made from a known magic square (turned, flipped, shifted, scaled), cells are
   blanked, and solve() then proves by elimination that the blanks have exactly one filling; for সহজ and কঠিন,
   stepwise() also proves it can be done one line at a time. The answer is not kept: the square is right when every
   line adds up. Tap a cell, type. Keys: digits, Backspace, arrows. */

const BASE3 = [8, 1, 6, 3, 5, 7, 4, 9, 2];
const BASE4 = [[16, 3, 2, 13, 5, 10, 11, 8, 9, 6, 7, 12, 4, 15, 14, 1], [1, 15, 14, 4, 12, 6, 7, 9, 8, 10, 11, 5, 13, 3, 2, 16], [7, 12, 1, 14, 2, 13, 8, 11, 16, 3, 10, 5, 9, 6, 15, 4]];
/* the lines of an n×n square as lists of cell numbers: rows, columns, the two diagonals */
const lines = (n) => {
    const out = [], ix = [...Array(n).keys()];
    ix.forEach((r) => out.push(ix.map((c) => r * n + c)));
    ix.forEach((c) => out.push(ix.map((r) => r * n + c)));
    out.push(ix.map((i) => i * n + i), ix.map((i) => i * n + n - 1 - i));
    return out;
};
const isMagic = (n, cells, sum) => cells.every((v) => Number.isInteger(v)) && lines(n).every((l) => l.reduce((a, i) => a + cells[i], 0) === sum);
/* the one filling of the blanks (null cells), or null when there is none or more than one: Gaussian elimination over the blanks */
const solve = (p) => {
    const blanks = p.cells.map((v, i) => (v === null ? i : -1)).filter((i) => i >= 0), u = blanks.length;
    const rows = lines(p.n).map((l) => [...blanks.map((b) => (l.includes(b) ? 1 : 0)), p.sum - l.reduce((a, i) => a + (p.cells[i] ?? 0), 0)]);
    let rank = 0;
    for (let col = 0; col < u; col++) {
        let piv = -1;
        for (let i = rank; i < rows.length; i++) if (Math.abs(rows[i][col]) > 1e-9) { piv = i; break; }
        if (piv < 0) return null;                                   // a blank that the lines leave free: not one answer
        [rows[rank], rows[piv]] = [rows[piv], rows[rank]];
        const d = rows[rank][col];
        rows[rank] = rows[rank].map((x) => x / d);
        rows.forEach((row, i) => { if (i !== rank && Math.abs(row[col]) > 1e-9) { const f = row[col]; rows[i] = row.map((x, j) => x - f * rows[rank][j]); } });
        rank++;
    }
    if (rows.slice(rank).some((row) => Math.abs(row[u]) > 1e-6)) return null;   // the lines contradict each other
    const full = [...p.cells];
    blanks.forEach((b, k) => { full[b] = Math.round(rows[k][u]); });
    return isMagic(p.n, full, p.sum) ? full : null;
};
/* can it be finished one line at a time (a line with a single blank gives that blank)? */
const stepwise = (p) => {
    const cells = [...p.cells], ls = lines(p.n);
    for (let moved = true; moved;) {
        moved = false;
        for (const l of ls) { const open = l.filter((i) => cells[i] === null); if (open.length === 1) { cells[open[0]] = p.sum - l.reduce((a, i) => a + (cells[i] ?? 0), 0); moved = true; } }
    }
    return cells.every((v) => v !== null);
};
const make = (rnd, level) => {
    const n = level === 'kothin' ? 4 : 3;
    for (let guard = 0; guard < 500; guard++) {
        let sq = n === 3 ? [...BASE3] : [...rnd.pick(BASE4)];
        // turn and flip: all eight ways
        const turn = (s) => s.map((_, i) => s[(n - 1 - (i % n)) * n + Math.floor(i / n)]);
        for (let k = rnd.int(4); k > 0; k--) sq = turn(sq);
        if (rnd.int(2)) sq = sq.map((_, i) => sq[Math.floor(i / n) * n + n - 1 - (i % n)]);
        // shift and scale: still magic, different numbers
        const add = level === 'sohoj' ? rnd.int(6) : rnd.int(12), mul = level === 'majhari' ? 1 + rnd.int(3) : 1;
        sq = sq.map((v) => (v - 1) * mul + 1 + add);
        const sum = sq.slice(0, n).reduce((a, b) => a + b, 0);
        const blank = level === 'sohoj' ? 4 : level === 'majhari' ? 6 : 8;
        const hide = new Set(rnd.shuffle([...Array(n * n).keys()]).slice(0, blank));
        const p = { n, sum, cells: sq.map((v, i) => (hide.has(i) ? null : v)) };
        const full = solve(p);
        if (!full || full.some((v, i) => v !== sq[i])) continue;
        if (level !== 'majhari' && !stepwise(p)) continue;
        if (level === 'majhari' && stepwise(p)) continue;            // মাঝারি needs the centre rule, not only single steps
        return p;
    }
    return null;
};

hpArcade.mount('jadu-borgo', {
    make, solve, stepwise, isMagic,
    init(stage, ctx) {
        const { t, el, digits } = ctx;
        const level = ctx.level || 'sohoj';
        const p = make(ctx.mode === 'path' ? ctx.rng() : ctx.random(), level);
        const n = p.n, par = { sohoj: 40, majhari: 120, kothin: 180 }[level];
        const LS = lines(n);
        ctx.css(`
            .jb { display: grid; gap: .6rem; max-width: 25rem; margin-inline: auto; }
            .jb-goal { display: flex; align-items: center; justify-content: center; gap: .6rem; font-weight: 700; color: var(--color-peach-light); }
            .jb-goal b { border-radius: 999px; background: var(--color-peach); padding: .1rem .9rem; color: var(--color-navy); font-family: var(--font-display); font-size: 1.7rem; }
            .jb-tip { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach); }
            .jb-grid { display: grid; gap: .3rem; margin-inline: auto; width: min(100%, var(--gw)); }
            .jb-c { aspect-ratio: 1; min-width: 0; border: 2px solid var(--color-navy); border-radius: .6rem; background: var(--color-peach); padding: 0; color: var(--color-navy); font-family: var(--font-display); font-size: 1.5rem; font-variant-numeric: tabular-nums; display: grid; place-items: center; }
            .jb-c.is-open { border-style: dashed; border-color: var(--color-peach); background: rgba(255,255,255,.08); color: #fff; }
            .jb-c.is-open.is-set { border-style: solid; border-color: var(--color-navy); background: var(--color-paper); color: var(--color-navy); }
            .jb-c[aria-pressed="true"], .jb-c.is-open.is-set[aria-pressed="true"] { border: 3px solid #fff; background: var(--color-red); color: #fff; }
            .jb-s { display: grid; place-items: center; white-space: nowrap; font-weight: 800; font-size: .95rem; color: var(--color-sky-light); font-variant-numeric: tabular-nums; }
            .jb-s.is-ok { color: #fff; }
            .jb-s.is-ok::before { content: '✓'; color: var(--color-sky-light); line-height: 1; }
            .jb-s.is-bad { color: var(--color-pink); }
            .jb-keys { display: grid; grid-template-columns: repeat(5, 1fr); gap: .35rem; }
            .jb-keys .hp-arc-k { min-width: 0; min-height: 50px; padding: 0; font-family: var(--font-display); font-size: 1.5rem; }
            .jb-keys .hp-arc-k.is-soft { font-size: .9rem; }
        `);
        const vals = [...p.cells];
        let at = vals.indexOf(null), over = false, fresh = true, secs = 0, clock = null;
        // start on a blank whose line has no other blank, when there is one
        const easy = LS.map((l) => l.filter((i) => vals[i] === null)).find((o) => o.length === 1);
        if (easy) at = easy[0];
        const tip = el('p', { class: 'jb-tip', 'aria-live': 'polite', text: level === 'majhari' ? t('মনে রাখুন: মাঝের ঘর = যোগফলের তিন ভাগের এক ভাগ', 'Remember: the centre is a third of the sum') : t('প্রতিটা সারি, কলাম আর দুই কোনাকুনি: সব সমান', 'Every row, column and both diagonals: all the same') });
        const goal = el('b');
        const grid = el('div', { class: 'jb-grid', style: 'grid-template-columns: repeat(' + (n + 1) + ', 1fr); --gw: ' + (n + 1) * 4.2 + 'rem' });
        const keys = el('div', { class: 'jb-keys', role: 'group', 'aria-label': t('সংখ্যা', 'Digits') });
        stage.append(el('div', { class: 'jb' }, [el('p', { class: 'jb-goal' }, [t('প্রতিটা লাইনের যোগফল', 'Every line adds up to'), goal]), grid, tip, keys]));

        const sumOf = (l) => (l.some((i) => vals[i] === null) ? null : l.reduce((a, i) => a + vals[i], 0));
        const chip = (l, name) => { const s = sumOf(l); return el('span', { class: 'jb-s' + (s === null ? '' : s === p.sum ? ' is-ok' : ' is-bad'), 'aria-label': name + ': ' + (s === null ? t('বাকি', 'open') : digits(s)), text: s === null ? '·' : digits(s) }); };
        const clockText = () => digits(Math.floor(secs / 60)) + ':' + digits(String(secs % 60).padStart(2, '0'));
        function draw() {
            goal.textContent = digits(p.sum);
            const kids = [];
            for (let r = 0; r < n; r++) {
                for (let c = 0; c < n; c++) {
                    const i = r * n + c, v = vals[i], sel = !over && at === i;
                    kids.push(p.cells[i] !== null ? el('span', { class: 'jb-c', text: digits(v) }) : el('button', {
                        type: 'button', class: 'jb-c is-open' + (v !== null ? ' is-set' : ''), 'aria-pressed': String(sel), 'data-i': i,
                        'aria-label': t('সারি ' + digits(r + 1) + ', ঘর ' + digits(c + 1), 'Row ' + (r + 1) + ', cell ' + (c + 1)) + ': ' + (v === null ? t('ফাঁকা', 'empty') : digits(v)),
                        text: v === null ? (sel ? '?' : '') : digits(v), onclick: () => { at = i; fresh = true; ctx.sound('tap'); draw(); },
                    }));
                }
                kids.push(chip(LS[r], t('সারি ' + digits(r + 1), 'Row ' + (r + 1))));
            }
            for (let c = 0; c < n; c++) kids.push(chip(LS[n + c], t('কলাম ' + digits(c + 1), 'Column ' + (c + 1))));
            const d1 = sumOf(LS[2 * n]), d2 = sumOf(LS[2 * n + 1]);
            kids.push(el('span', { class: 'jb-s' + (d1 === null || d2 === null ? '' : d1 === p.sum && d2 === p.sum ? ' is-ok' : ' is-bad'), 'aria-label': t('কোনাকুনি', 'Diagonals'), text: d1 === null || d2 === null ? '⤡' : d1 === p.sum && d2 === p.sum ? '⤡' : '⤡✗' }));
            grid.replaceChildren(...kids);
            keys.replaceChildren(
                ...[1, 2, 3, 4, 5, 6, 7, 8, 9, 0].map((d) => el('button', { type: 'button', class: 'hp-arc-k', text: digits(d), onclick: () => type(d) })),
                el('button', { type: 'button', class: 'hp-arc-k is-soft', style: 'grid-column: 1 / -1', text: t('মুছুন', 'Erase'), onclick: () => erase() }),
            );
            if (clock) ctx.score(clockText());
        }
        function begin() {
            if (clock) return;
            ctx.start();
            clock = ctx.timer(3600, (left) => { secs = 3600 - left; if (!over) ctx.score(clockText()); });
        }
        function type(d) {
            if (over || at < 0 || p.cells[at] !== null) return;
            begin();
            const now = vals[at];
            vals[at] = fresh || now === null || now > 9 ? d : now * 10 + d;
            fresh = false;
            ctx.sound('tap'); ctx.haptic(8);
            const before = grid.querySelectorAll('.jb-s.is-ok').length;
            draw();
            if (isMagic(n, vals.map((v) => v ?? NaN), p.sum)) return end();
            const okNow = grid.querySelectorAll('.jb-s.is-ok').length;
            if (okNow > before) { ctx.sound('good'); tip.textContent = t('একটা লাইন মিলল!', 'A line adds up!'); }
            else if (grid.querySelector('.jb-s.is-bad')) tip.textContent = t('গোলাপি লাইনটার যোগফল ' + digits(p.sum) + ' হচ্ছে না', 'The pink line does not make ' + p.sum);
            else { const left = vals.filter((v) => v === null).length; tip.textContent = left === 1 ? t('আর একটা ঘর!', 'One cell to go!') : left ? t('বাকি ' + digits(left) + 'টা ঘর', left + ' cells to go') : ''; }
        }
        function erase() { if (over || at < 0 || p.cells[at] !== null) return; vals[at] = null; fresh = true; draw(); }
        function end() {
            over = true; draw();
            tip.textContent = t('সব লাইন মিলেছে!', 'Every line adds up!');
            grid.classList.add('hp-arc-pop');
            const time = Math.max(1, ctx.elapsed());
            const score = time <= par ? 100 : Math.max(40, 100 - Math.round((time - par) / par * 60));
            const stars = time <= par ? 3 : time <= par * 2 ? 2 : 1;
            ctx.later(() => ctx.finish({
                score, won: true, stars, detail: { secs: time },
                title: stars === 3 ? t('জাদু মিলে গেল!', 'The magic works!') : t('বর্গ মিলেছে', 'The square adds up'),
                text: t(digits(time) + ' সেকেন্ডে মিলিয়েছেন', 'Done in ' + time + ' seconds') + (stars < 3 ? t(' · ' + digits(par) + ' সেকেন্ডে হলে তিনটে তারা', ' · three stars inside ' + par + ' seconds') : ''),
                share: t(digits(n) + '×' + digits(n) + ' জাদু-বর্গ ' + digits(time) + ' সেকেন্ডে ▦', 'A ' + n + '×' + n + ' magic square in ' + time + ' seconds ▦'),
                card: t(digits(time) + ' সেকেন্ডে জাদু-বর্গ', 'Magic square in ' + time + ' s'),
            }), ctx.reduced ? 100 : 500);
        }
        const move = (d) => () => { const open = p.cells.map((v, i) => (v === null ? i : -1)).filter((i) => i >= 0); const k = open.indexOf(at); at = open[(k + d + open.length) % open.length]; fresh = true; draw(); };
        const map = { Backspace: erase, Delete: erase, ArrowRight: move(1), ArrowDown: move(1), ArrowLeft: move(-1), ArrowUp: move(-1) };
        for (let d = 0; d <= 9; d++) { map[d] = () => type(d); map['০১২৩৪৫৬৭৮৯'[d]] = () => type(d); }
        ctx.keys(map);
        draw();
        return { redraw: draw };
    },
    short(stage, ctx) { return this.init(stage, ctx); },
});
