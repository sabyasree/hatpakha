/* D494: খোপের অঙ্ক (Cage Sums): each row and column holds every number once; the numbers in a cage make the cage's
   number with its sign. The puzzle comes from the server (database/arcade/khoper-onko.php), kept only when a full
   search finds exactly one filling. The answer is never sent: the grid is right when rows, columns and cages all hold.
   Own look: every cage is one slab: its cells sit flush (a thin dotted line between them), a thick navy line runs
   round the whole cage, and the dark stage shows between cages. The cage is told by its outline, not by colour alone.
   Tap a cell, tap a number. Keys: digits, arrows, Backspace. */

hpArcade.mount('khoper-onko', {
    init(stage, ctx) {
        const { t, el, digits } = ctx;
        const p = ctx.data || { n: 2, cages: [{ cells: [0, 1], op: '+', v: 3 }, { cells: [2, 3], op: '+', v: 3 }] };
        const n = p.n, N = n * n, par = { 3: 60, 4: 180, 5: 420 }[n] || 180;
        const SIGN = { '+': '+', '-': '−', '*': '×', '/': '÷', '=': '' };
        const WORD = { '+': t('যোগফল', 'sum'), '-': t('বিয়োগফল', 'difference'), '*': t('গুণফল', 'product'), '/': t('ভাগফল', 'quotient'), '=': '' };
        ctx.css(`
            .ko { display: grid; gap: .6rem; max-width: 25rem; margin-inline: auto; }
            .ko-tip { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach); }
            .ko-grid { display: grid; grid-auto-rows: 1fr; aspect-ratio: 1; margin-inline: auto; width: min(100%, var(--gw)); }
            /* a cell is a square of the grid, always the same size; the slab is drawn inside it (i), so nothing shifts.
               On a cage's edge the cell keeps 3px of dark stage (padding) and the slab a 3px navy line; inside the cage
               the slabs touch, with a dotted hairline between the cells. */
            .ko-c { position: relative; min-width: 0; min-height: 0; border: 0; background: none; padding: 0; color: var(--color-navy); font-family: var(--font-display); font-size: clamp(1.4rem, 7vw, 1.9rem); font-variant-numeric: tabular-nums; }
            .ko-c.t { padding-top: 3px; } .ko-c.b { padding-bottom: 3px; } .ko-c.l { padding-left: 3px; } .ko-c.r { padding-right: 3px; }
            .ko-c i { display: grid; width: 100%; height: 100%; place-items: center; box-sizing: border-box; border: 1px dotted rgba(19,33,44,.45); background: var(--bg); padding-top: .9rem; font-style: normal; }
            .ko-c.t i { border-top: 3px solid var(--color-navy); } .ko-c.b i { border-bottom: 3px solid var(--color-navy); }
            .ko-c.l i { border-left: 3px solid var(--color-navy); } .ko-c.r i { border-right: 3px solid var(--color-navy); }
            .ko-c.t.l i { border-top-left-radius: .7rem; } .ko-c.t.r i { border-top-right-radius: .7rem; }
            .ko-c.b.l i { border-bottom-left-radius: .7rem; } .ko-c.b.r i { border-bottom-right-radius: .7rem; }
            .ko-c small { position: absolute; top: 7px; left: 8px; z-index: 1; font-family: var(--font-sans); font-size: 1rem; font-weight: 800; line-height: 1; white-space: nowrap; }
            .ko-c small.is-ok::after { content: ' ✓'; }
            .ko-c small.is-bad { border-radius: .3rem; background: var(--color-red); padding: 1px 3px; color: #fff; }
            .ko-c.is-given { font-weight: 800; }
            .ko-c.is-given i::after { content: ''; position: absolute; inset: auto 34% 11%; height: 3px; border-radius: 3px; background: var(--color-navy); opacity: .5; }
            .ko-c.is-clash { color: var(--color-red); text-decoration: underline wavy; }
            .ko-c[aria-pressed="true"]::before { content: ''; position: absolute; inset: 1px; z-index: 2; border: 4px solid var(--color-red); border-radius: .5rem; box-shadow: inset 0 0 0 2px #fff; pointer-events: none; }
            .ko-notes { text-align: center; font-size: .95rem; font-weight: 700; color: var(--color-peach-light); }
            .ko-keys { display: grid; gap: .4rem; }
            .ko-keys .hp-arc-k { min-width: 0; min-height: 56px; padding: 0; font-family: var(--font-display); font-size: 1.7rem; }
            .ko-keys .hp-arc-k.is-soft { grid-column: 1 / -1; min-height: 46px; font-size: .95rem; }
        `);
        const cageOf = Array(N).fill(0);
        p.cages.forEach((cage, k) => cage.cells.forEach((i) => { cageOf[i] = k; }));
        // a tint for each cage, different from the cages it touches (logo palette, all light enough for navy text)
        const TINTS = ['var(--color-paper)', 'var(--color-peach)', 'var(--color-sky-tint)', 'var(--color-peach-light)', 'var(--color-sky-light)', 'var(--color-pink)'];
        const touch = (i) => [i - n, i + n, i % n ? i - 1 : -1, i % n < n - 1 ? i + 1 : -1].filter((j) => j >= 0 && j < N);
        const tint = [];
        p.cages.forEach((cage, k) => {
            const used = new Set(cage.cells.flatMap(touch).map((j) => cageOf[j]).filter((c) => c < k).map((c) => tint[c]));
            tint[k] = [0, 1, 2, 3, 4, 5].find((c) => !used.has(c)) ?? 0;
        });
        const vals = Array(N).fill(0), given = Array(N).fill(false);
        p.cages.forEach((cage) => { if (cage.op === '=') { vals[cage.cells[0]] = cage.v; given[cage.cells[0]] = true; } });
        let at = given.indexOf(false), over = false, secs = 0, clock = null, clashes = 0;

        const holds = (cage) => {
            const v = cage.cells.map((i) => vals[i]);
            if (v.includes(0)) return null;
            const hi = Math.max(...v), lo = Math.min(...v);
            return cage.op === '=' ? v[0] === cage.v : cage.op === '+' ? v.reduce((a, b) => a + b, 0) === cage.v : cage.op === '*' ? v.reduce((a, b) => a * b, 1) === cage.v : cage.op === '-' ? hi - lo === cage.v : hi === lo * cage.v;
        };
        const clash = (i) => vals[i] && [...Array(n).keys()].some((k) => { const a = Math.floor(i / n) * n + k, b = k * n + (i % n); return (a !== i && vals[a] === vals[i]) || (b !== i && vals[b] === vals[i]); });
        const solved = () => vals.every((v, i) => v && !clash(i)) && p.cages.every((c) => holds(c));

        // the tip is kept as a function, so the digits switch writes it again at once
        let said = () => t('প্রতি সারি আর কলামে ' + digits(1) + ' থেকে ' + digits(n) + ' একবার করে', 'Each row and column: 1 to ' + n + ', once each');
        const say = (f) => { said = f; tip.textContent = f(); };
        const tip = el('p', { class: 'ko-tip', 'aria-live': 'polite', text: said() });
        const mmss = (s) => digits(Math.floor(s / 60)) + ':' + digits(String(s % 60).padStart(2, '0'));
        const notes = el('p', { class: 'ko-notes' });
        const grid = el('div', { class: 'ko-grid', role: 'grid', style: 'grid-template-columns: repeat(' + n + ', 1fr); --gw: ' + n * 4.6 + 'rem' });
        const keys = el('div', { class: 'ko-keys', style: 'grid-template-columns: repeat(' + n + ', 1fr)', role: 'group', 'aria-label': t('সংখ্যা', 'Numbers') });
        stage.append(el('div', { class: 'ko' }, [tip, grid, notes, keys]));
        const clockText = () => digits(Math.floor(secs / 60)) + ':' + digits(String(secs % 60).padStart(2, '0'));

        function draw() {
            grid.replaceChildren(...vals.map((v, i) => {
                const k = cageOf[i], cage = p.cages[k], r = Math.floor(i / n), c = i % n;
                const edge = (j, ok) => !ok || cageOf[j] !== k;
                const cls = ['ko-c', edge(i - n, r > 0) && 't', edge(i + n, r < n - 1) && 'b', edge(i - 1, c > 0) && 'l', edge(i + 1, c < n - 1) && 'r', given[i] && 'is-given', clash(i) && 'is-clash'].filter(Boolean).join(' ');
                const state = holds(cage);
                const label = cage.cells[0] === i && cage.op !== '=' ? el('small', { class: state === null ? '' : state ? 'is-ok' : 'is-bad', text: digits(cage.v) + SIGN[cage.op] }) : null;
                const name = t('সারি ' + digits(r + 1) + ', কলাম ' + digits(c + 1), 'Row ' + (r + 1) + ', column ' + (c + 1)) + (cage.op === '=' ? '' : t(', খোপের ' + WORD[cage.op] + ' ' + digits(cage.v), ', cage ' + WORD[cage.op] + ' ' + cage.v)) + ': ' + (v ? digits(v) : t('ফাঁকা', 'empty'));
                return el('button', { type: 'button', class: cls, style: '--bg: ' + TINTS[tint[k]], 'aria-pressed': String(!over && at === i), 'aria-label': name, 'data-i': i, onclick: () => { at = i; ctx.sound('tap'); draw(); } }, [label, el('i', { text: v ? digits(v) : '' })]);
            }));
            keys.replaceChildren(
                ...[...Array(n).keys()].map((d) => el('button', { type: 'button', class: 'hp-arc-k', text: digits(d + 1), onclick: () => type(d + 1) })),
                el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('মুছুন', 'Erase'), onclick: () => type(0) }),
            );
            tip.textContent = said();
            notes.textContent = t('★★★ ' + mmss(par) + '-এর মধ্যে · লাল দাগ ছাড়া = নিখুঁত', '★★★ inside ' + mmss(par) + ' · no red mark = spotless');
            if (clock) ctx.score(clockText());
        }
        function begin() {
            if (clock) return;
            ctx.start();
            clock = ctx.timer(3600, (left) => { secs = 3600 - left; if (!over) ctx.score(clockText()); });
        }
        function type(d) {
            if (over || at < 0) return;
            if (given[at]) { ctx.toast(t('এটা আগে থেকে বসানো', 'This one is given')); return; }
            if (d > n) return false;
            begin();
            const cage = p.cages[cageOf[at]], was = holds(cage);
            vals[at] = vals[at] === d ? 0 : d;
            ctx.sound('tap'); ctx.haptic(8);
            draw();
            if (solved()) return end();
            const now = holds(cage), left = vals.filter((v) => !v).length;
            if (vals[at] && clash(at)) { clashes++; say(() => t('এই সারি বা কলামে ' + digits(d) + ' আগেই আছে', 'There is already a ' + d + ' in this row or column')); ctx.sound('bad'); }
            else if (now === true && was !== true) { say(() => t('খোপটা মিলেছে!', 'That cage is right!')); ctx.sound('good'); }
            else if (now === false) { clashes++; say(() => t('খোপের ' + WORD[cage.op] + ' ' + digits(cage.v) + ' হচ্ছে না', 'This cage does not make ' + cage.v)); }
            else say(() => (left === 1 ? t('আর একটা ঘর!', 'One cell to go!') : left ? t('বাকি ' + digits(left) + 'টা ঘর', left + ' cells to go') : t('কোথাও মিলছে না: লাল দাগ দেখুন', 'Something is off: look for the red marks')));
            ctx.announce(tip.textContent);
        }
        function end() {
            over = true; draw();
            say(() => t('পুরো ছক মিলেছে!', 'The whole grid is right!'));
            grid.classList.add('hp-arc-pop');
            const time = Math.max(1, ctx.elapsed());
            const score = time <= par ? 100 : Math.max(40, 100 - Math.round((time - par) / par * 60));
            const stars = time <= par ? 3 : time <= par * 2 ? 2 : 1;
            const clockOf = (s) => digits(Math.floor(s / 60)) + ':' + digits(String(s % 60).padStart(2, '0'));
            ctx.later(() => ctx.finish({
                score, won: true, quality: score / 100, stars, detail: { secs: time, clashes },
                // "spotless": not one red mark (a repeated number, a cage that did not add up) on the way
                title: !clashes ? t('নিখুঁত ছক!', 'A spotless grid!') : stars === 3 ? t('খোপে খোপে মিল!', 'Cage by cage, all right!') : t('ছক মিলেছে', 'The grid is solved'),
                text: t(clockOf(time) + ' সময়ে মিলিয়েছেন', 'Solved in ' + clockOf(time)) + (stars < 3 ? t(' · ' + clockOf(par) + '-এর মধ্যে হলে তিনটে তারা', ' · three stars inside ' + clockOf(par)) : '') + (!clashes ? t(' · একটাও লাল দাগ পড়েনি!', ' · not one red mark!') : t(' · লাল দাগ পড়েছে ' + digits(clashes) + ' বার: নিখুঁত পারবেন?', ' · ' + clashes + ' red marks: can you do it spotless?')),
                share: t(digits(n) + '×' + digits(n) + ' খোপের অঙ্ক ' + clockOf(time) + ' সময়ে ⊞', 'A ' + n + '×' + n + ' cage puzzle in ' + clockOf(time) + ' ⊞'),
                card: t(clockOf(time) + ' সময়ে ছক', 'Grid in ' + clockOf(time)),
            }), ctx.reduced ? 100 : 500);
        }
        const move = (dr, dc) => () => { const r = (Math.floor(at / n) + dr + n) % n, c = ((at % n) + dc + n) % n; at = r * n + c; draw(); };
        const map = { Backspace: () => type(0), Delete: () => type(0), ArrowUp: move(-1, 0), ArrowDown: move(1, 0), ArrowLeft: move(0, -1), ArrowRight: move(0, 1) };
        for (let d = 1; d <= 9; d++) { map[d] = () => type(d); map['০১২৩৪৫৬৭৮৯'[d]] = () => type(d); }
        ctx.keys(map);
        draw();
        const done = ctx.played();
        if (done) ctx.toast(t('আজকের এই খেলাটা হয়ে গেছে: ' + digits(done.score) + '। এটা অনুশীলন।', 'Today\'s puzzle is done: ' + done.score + '. This is practice.'));
        return { redraw: draw };
    },
    short(stage, ctx) { return this.init(stage, ctx); },
});
