/* D494: ধাপে ধাপে (Number Path): one unbroken path from 1 to the last number, through every cell once, meeting
   the numbers in order. The grid comes from the server (database/arcade/dhape-dhape.php), kept only when a search
   over all paths finds exactly one. The path itself is never sent: it is right when every cell is walked, the
   numbers came in order and the last number is the last cell.
   Drag a finger along the cells, or tap the next cell (a far cell in the same line runs straight to it); tap a
   walked cell to roll back to it. Keys: arrows walk, Backspace steps back. */

hpArcade.mount('dhape-dhape', {
    init(stage, ctx) {
        const { t, el, digits } = ctx;
        const p = ctx.data || { n: 2, marks: [0, 2] };
        const n = p.n, N = n * n, marks = p.marks, last = marks.length - 1;
        const markAt = {};
        marks.forEach((c, k) => { markAt[c] = k; });
        const par = { 4: 30, 5: 75, 6: 150 }[n] || 75;
        ctx.css(`
            .dd { display: grid; gap: .6rem; max-width: 25rem; margin-inline: auto; }
            .dd-tip { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach); }
            .dd-wrap { position: relative; margin-inline: auto; width: min(100%, var(--gw)); touch-action: none; }
            .dd-grid { display: grid; gap: 4px; }
            .dd-c { position: relative; aspect-ratio: 1; min-width: 0; border: 0; border-radius: .55rem; background: rgba(255,255,255,.1); padding: 0; }
            .dd-c.is-on { background: var(--color-peach); }
            .dd-c.is-head { background: var(--color-peach-light); box-shadow: inset 0 0 0 3px #fff; }
            .dd-c b { position: absolute; inset: 14%; z-index: 2; display: grid; place-items: center; border: 2px solid #fff; border-radius: 50%; background: var(--color-navy); color: #fff; font-family: var(--font-display); font-size: clamp(1rem, 5vw, 1.35rem); font-variant-numeric: tabular-nums; }
            .dd-c.is-on b { border-color: var(--color-navy); background: var(--color-red); }
            .dd-wrap svg { position: absolute; inset: 0; z-index: 1; width: 100%; height: 100%; pointer-events: none; }
            @media (max-width: 360px) { .dd-wrap.is-6 { width: calc(100% + 14px); margin-inline: -7px; } .dd-wrap.is-6 .dd-grid { gap: 2px; } }
            .dd-acts { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; }
            .dd-acts .hp-arc-k { font-size: .95rem; }
        `);
        let path = [marks[0]], over = false, secs = 0, clock = null, down = false, backs = 0;
        // the tip is kept as a function, so the digits switch writes it again at once
        let said = () => t(digits(1) + ' থেকে ' + digits(last + 1) + ' পর্যন্ত একটানা পথ, সব ঘর ছুঁয়ে', 'One path from 1 to ' + (last + 1) + ', through every cell');
        const tip = el('p', { class: 'dd-tip', 'aria-live': 'polite', text: said() });
        const grid = el('div', { class: 'dd-grid', role: 'group', 'aria-label': t('ছক', 'The grid'), style: 'grid-template-columns: repeat(' + n + ', 1fr)' });
        const line = el('polyline', { svg: true, fill: 'none', stroke: 'var(--color-red)', 'stroke-width': .26, 'stroke-linecap': 'round', 'stroke-linejoin': 'round' });
        const wrap = el('div', { class: 'dd-wrap' + (n > 5 ? ' is-6' : ''), style: '--gw: ' + n * 4.3 + 'rem' }, [grid, el('svg', { viewBox: '0 0 ' + n + ' ' + n, 'aria-hidden': 'true' }, [line])]);
        const undo = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('এক ধাপ পিছোন', 'Step back'), onclick: () => { if (!over && path.length > 1) { path.pop(); backs++; ctx.sound('tap'); draw(); } } });
        const reset = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('গোড়া থেকে', 'Start over'), onclick: () => { if (!over) { if (path.length > 1) backs++; path = [marks[0]]; draw(); } } });
        stage.append(el('div', { class: 'dd' }, [tip, wrap, el('div', { class: 'dd-acts' }, [undo, reset])]));
        const cells = [...Array(N).keys()].map((i) => el('button', { type: 'button', class: 'dd-c', 'data-i': i }, markAt[i] !== undefined ? [el('b')] : []));
        grid.append(...cells);

        const head = () => path[path.length - 1];
        const nextMark = () => path.reduce((k, c) => (markAt[c] === k ? k + 1 : k), 0);
        const beside = (a, b) => (Math.abs(a - b) === n) || (Math.abs(a - b) === 1 && Math.floor(a / n) === Math.floor(b / n));
        const clockText = () => digits(Math.floor(secs / 60)) + ':' + digits(String(secs % 60).padStart(2, '0'));
        function draw() {
            const on = new Set(path), h = head();
            cells.forEach((c, i) => {
                c.className = 'dd-c' + (on.has(i) ? ' is-on' : '') + (i === h && !over ? ' is-head' : '');
                const k = markAt[i];
                if (k !== undefined) c.firstChild.textContent = digits(k + 1);
                c.setAttribute('aria-label', t('সারি ' + digits(Math.floor(i / n) + 1) + ', কলাম ' + digits((i % n) + 1), 'Row ' + (Math.floor(i / n) + 1) + ', column ' + ((i % n) + 1)) + (k !== undefined ? t(', সংখ্যা ' + digits(k + 1), ', number ' + (k + 1)) : '') + (on.has(i) ? t(', পথে আছে', ', on the path') : ''));
            });
            line.setAttribute('points', path.map((c) => ((c % n) + .5) + ',' + (Math.floor(c / n) + .5)).join(' '));
            undo.disabled = reset.disabled = path.length < 2;
            ctx.score(clock ? clockText() : digits(path.length) + '/' + digits(N));
        }
        function begin() {
            if (clock) return;
            ctx.start();
            clock = ctx.timer(3600, (left) => { secs = 3600 - left; if (!over) ctx.score(clockText()); });
        }
        const say = (f) => { const text = f(); said = f; if (tip.textContent !== text) { tip.textContent = text; ctx.announce(text); } };
        /* one step onto cell c, if the rules allow it; true when the path grew */
        function step(c, quiet) {
            if (over || !beside(head(), c) || path.includes(c)) return false;
            const k = markAt[c];
            if (k !== undefined && k !== nextMark()) { if (!quiet) { const need = nextMark() + 1; say(() => t('আগে ' + digits(need) + ' ছুঁতে হবে', 'Reach ' + need + ' first')); ctx.sound('bad'); } return false; }
            if (k === last && path.length !== N - 1) { if (!quiet) { say(() => t('শেষ সংখ্যায় ঢোকার আগে সব ঘর ঘুরে আসুন', 'Walk every cell before the last number')); ctx.sound('bad'); } return false; }
            begin();
            path.push(c);
            ctx.sound(k !== undefined ? 'good' : 'tap'); ctx.haptic(k !== undefined ? 15 : 6);
            const left = N - path.length;
            say(() => left === 0 ? '' : k !== undefined ? t(digits(k + 1) + ' ছোঁয়া হল! বাকি ' + digits(left) + ' ঘর', 'Reached ' + (k + 1) + '! ' + left + ' cells to go') : left <= 3 ? t('আর ' + digits(left) + ' ঘর!', left + ' to go!') : t('বাকি ' + digits(left) + ' ঘর', left + ' cells to go'));
            return true;
        }
        /* a tap or the finger arriving on cell c */
        function visit(c, dragging) {
            if (over || c === head()) return;
            const at = path.indexOf(c);
            if (at > -1) {
                // back along the path: a drag undoes one step at a time, a tap rolls back to the cell
                if (dragging && at !== path.length - 2) return;
                path.length = at + 1; backs++; ctx.sound('tap'); draw(); return;
            }
            if (beside(head(), c)) { if (step(c)) { draw(); if (path.length === N) end(); } return; }
            if (dragging) return;
            // a far cell in the same row or column: run straight to it while the way is clear
            const h = head(), sameRow = Math.floor(h / n) === Math.floor(c / n), sameCol = h % n === c % n;
            if (!sameRow && !sameCol) { say(() => t('পথ শুধু পাশের ঘরে যায়', 'The path only moves to a neighbouring cell')); return; }
            const d = sameRow ? Math.sign(c - h) : Math.sign(c - h) * n;
            let moved = false;
            for (let x = h + d; ; x += d) { if (!step(x, x !== h + d)) break; moved = true; if (x === c) break; }
            if (moved) { draw(); if (path.length === N) end(); }
        }
        function end() {
            over = true; draw();
            say(() => t('পুরো পথ তৈরি!', 'The whole path is drawn!'));
            wrap.classList.add('hp-arc-pop');
            const time = Math.max(1, ctx.elapsed());
            const score = time <= par ? 100 : Math.max(40, 100 - Math.round((time - par) / par * 60));
            const stars = time <= par ? 3 : time <= par * 2 ? 2 : 1;
            ctx.later(() => ctx.finish({
                score, won: true, quality: score / 100, stars, detail: { secs: time, backs },
                // "one sweep" is said only when it was: not one step taken back
                title: backs === 0 ? t('এক টানে পথ!', 'One sweep, all the way!') : stars === 3 ? t('ঝটপট পথ!', 'A quick path!') : t('পথ মিলেছে', 'The path is complete'),
                text: t(digits(time) + ' সেকেন্ডে ' + digits(N) + 'টা ঘর ঘুরেছেন', N + ' cells walked in ' + time + ' seconds') + (stars < 3 ? t(' · ' + digits(par) + ' সেকেন্ডে হলে তিনটে তারা', ' · three stars inside ' + par + ' seconds') : '') + (backs === 0 ? t(' · একবারও পিছোননি!', ' · never a step back!') : t(' · ' + digits(backs) + ' বার পিছিয়েছেন: এক টানে পারবেন?', ' · ' + backs + ' steps back: can you do it in one sweep?')),
                share: t(digits(n) + '×' + digits(n) + ' ছকের পথ ' + digits(time) + ' সেকেন্ডে', 'A ' + n + '×' + n + ' number path in ' + time + ' seconds'),
                card: t(digits(time) + ' সেকেন্ডে পথ', 'Path in ' + time + ' s'),
            }), ctx.reduced ? 100 : 500);
        }
        const cellAt = (e) => { const r = grid.getBoundingClientRect(), x = Math.floor((e.clientX - r.left) / r.width * n), y = Math.floor((e.clientY - r.top) / r.height * n); return x < 0 || y < 0 || x >= n || y >= n ? -1 : y * n + x; };
        ctx.on(wrap, 'pointerdown', (e) => { const c = cellAt(e); if (c < 0) return; e.preventDefault(); down = true; try { wrap.setPointerCapture(e.pointerId); } catch (x) { /* fine */ } visit(c, false); });
        ctx.on(wrap, 'pointermove', (e) => { if (!down) return; const c = cellAt(e); if (c >= 0) visit(c, true); });
        ['pointerup', 'pointercancel'].forEach((type) => ctx.on(wrap, type, () => { down = false; }));
        // a keyboard's Enter or Space on a focused cell
        ctx.on(grid, 'click', (e) => { if (e.detail === 0 && e.target.dataset?.i !== undefined) visit(Number(e.target.dataset.i), false); });
        const walk = (d) => () => {
            const h = head(), c = h + d;
            if (c < 0 || c >= N || (Math.abs(d) === 1 && Math.floor(c / n) !== Math.floor(h / n))) return;
            if (path[path.length - 2] === c) { path.pop(); backs++; draw(); return; }
            if (step(c)) { draw(); if (path.length === N) end(); }
        };
        ctx.keys({ ArrowLeft: walk(-1), ArrowRight: walk(1), ArrowUp: walk(-n), ArrowDown: walk(n), Backspace: () => undo.click() });
        draw();
        const done = ctx.played();
        if (done) ctx.toast(t('আজকের এই ধাপ হয়ে গেছে: ' + digits(done.score) + '। এটা অনুশীলন।', 'Today\'s puzzle is done: ' + done.score + '. This is practice.'));
        return { redraw: () => { tip.textContent = said(); draw(); } };
    },
    short(stage, ctx) { return this.init(stage, ctx); },
});
