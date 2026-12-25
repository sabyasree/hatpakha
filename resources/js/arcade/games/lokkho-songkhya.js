/* D494: লক্ষ্য সংখ্যা (Target Number): reach the day's target with the given numbers and + − × ÷.
   The puzzle comes from the server, already solved there (App\Arcade\TargetNumber); this file is only the play.
   Tap a number, a sign, another number: the two become one. Undo and reset cost nothing. */

hpArcade.mount('lokkho-songkhya', {
    init(stage, ctx) {
        const { t, el, digits } = ctx;
        const puzzle = ctx.data;
        const SIGN = { '+': '+', '-': '−', '*': '×', '/': '÷' };
        const NAME = { '+': t('যোগ', 'plus'), '-': t('বিয়োগ', 'minus'), '*': t('গুণ', 'times'), '/': t('ভাগ', 'divided by') };
        ctx.css(`
            .ls { display: grid; gap: .7rem; }
            .ls-goal { display: flex; align-items: center; justify-content: center; gap: .8rem; border: 2px solid #fff; border-radius: 1.1rem; background: var(--color-red); padding: .5rem 1rem; color: #fff; }
            .ls-goal small { font-size: .95rem; font-weight: 700; opacity: .85; }
            .ls-goal b { font-family: var(--font-display); font-size: 2.6rem; line-height: 1; font-variant-numeric: tabular-nums; }
            .ls-near { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach); }
            .ls-nums { display: grid; grid-template-columns: repeat(3, 1fr); gap: .5rem; }
            .ls-nums .hp-arc-k { min-height: 56px; font-family: var(--font-display); font-size: 1.6rem; font-variant-numeric: tabular-nums; }
            .ls-nums .hp-arc-k.is-made:not([aria-pressed="true"]) { background: var(--color-peach-light); }
            .ls-nums .hp-arc-k.is-hit { border-color: #fff; background: var(--color-red); color: #fff; }
            .ls-ops { display: grid; grid-auto-flow: column; grid-auto-columns: 1fr; gap: .5rem; }
            .ls-ops .hp-arc-k { min-height: 52px; background: var(--color-sky-tint); font-family: var(--font-display); font-size: 1.7rem; }
            .ls-ops .hp-arc-k[aria-pressed="true"] { background: var(--color-red); }
            .ls-work { min-height: 3.2rem; border: 2px dashed var(--color-peach); border-radius: 1rem; padding: .4rem .7rem; font-variant-numeric: tabular-nums; }
            .ls-work li { font-weight: 700; }
            .ls-work li span { color: var(--color-peach-light); font-weight: 400; }
            .ls-acts { display: grid; grid-template-columns: repeat(3, 1fr); gap: .5rem; }
            .ls-acts .hp-arc-k { font-size: .95rem; }
        `);

        const done = ctx.played();
        // tiles: { id, v, made }
        let tiles = puzzle.numbers.map((v, i) => ({ id: i, v, made: false }));
        let nextId = tiles.length, first = null, op = null, history = [], lines = [], over = false;

        const goal = el('b');
        const near = el('p', { class: 'ls-near', 'aria-live': 'polite' });
        const nums = el('div', { class: 'ls-nums', role: 'group', 'aria-label': t('সংখ্যা', 'Numbers') });
        const ops = el('div', { class: 'ls-ops', role: 'group', 'aria-label': t('চিহ্ন', 'Signs') });
        const work = el('ol', { class: 'ls-work', 'aria-label': t('আপনার হিসেব', 'Your working') });
        const undo = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('এক ধাপ পিছোন', 'Undo'), onclick: () => back() });
        const reset = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('গোড়া থেকে', 'Start over'), onclick: () => { if (!history.length && first === null) return; while (history.length) back(true); first = op = null; draw(); } });
        const stop = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('এখানেই থামি', 'Stop here'), onclick: () => end(false) });
        stage.append(el('div', { class: 'ls' }, [
            el('div', { class: 'ls-goal' }, [el('small', { text: t('লক্ষ্য', 'Target') }), goal]),
            near, nums, ops, work, el('div', { class: 'ls-acts' }, [undo, reset, stop]),
        ]));

        const apply = (a, b, o) => {
            const hi = Math.max(a, b), lo = Math.min(a, b);
            if (o === '+') return hi + lo;
            if (o === '*') return hi * lo;
            if (o === '-') return hi - lo > 0 ? hi - lo : null;
            return lo > 0 && hi % lo === 0 ? hi / lo : null;
        };
        const closest = () => tiles.reduce((best, x) => (Math.abs(x.v - puzzle.target) < Math.abs(best - puzzle.target) ? x.v : best), tiles[0].v);

        function draw() {
            goal.textContent = digits(puzzle.target);
            nums.replaceChildren(...tiles.map((x) => el('button', {
                type: 'button', class: 'hp-arc-k' + (x.made ? ' is-made' : '') + (x.v === puzzle.target ? ' is-hit' : '') + (x.fresh ? ' hp-arc-pop' : ''),
                'aria-pressed': String(first === x.id), text: digits(x.v), onclick: () => tapNumber(x),
            })));
            tiles.forEach((x) => { x.fresh = false; });
            ops.replaceChildren(...puzzle.ops.map((o) => el('button', { type: 'button', class: 'hp-arc-k', 'aria-pressed': String(op === o), 'aria-label': NAME[o], text: SIGN[o], disabled: first === null, onclick: () => { op = op === o ? null : o; ctx.sound('tap'); draw(); } })));
            work.replaceChildren(...lines.map((l) => el('li', {}, [digits(l[0]) + ' ' + SIGN[l[1]] + ' ' + digits(l[2]) + ' = ', el('b', { text: digits(l[3]) })])));
            if (!lines.length) work.append(el('li', {}, [el('span', { text: t('একটা সংখ্যা, একটা চিহ্ন, আর একটা সংখ্যা: এই ক্রমে টোকা দিন।', 'Tap a number, a sign, then another number.') })]));
            undo.disabled = !history.length && first === null;
            const gap = Math.abs(closest() - puzzle.target);
            // honest near-miss: only what is true of the tiles on the table
            near.textContent = over || !lines.length ? '' : gap === 0 ? '' : gap <= 5 ? t('আর মাত্র ' + digits(gap) + ' দূরে!', 'Only ' + gap + ' away!') : t('সবচেয়ে কাছে: ' + digits(closest()), 'Closest so far: ' + closest());
        }

        function tapNumber(x) {
            if (over) return;
            ctx.start();
            if (first === null || op === null) { first = first === x.id ? null : x.id; ctx.sound('tap'); draw(); return; }
            if (first === x.id) { first = null; op = null; draw(); return; }
            const a = tiles.find((y) => y.id === first);
            const v = apply(a.v, x.v, op);
            if (v === null) {
                ctx.sound('bad'); ctx.haptic(40);
                ctx.toast(op === '/' ? t('ভাগটা মেলে না: ভগ্নাংশ চলবে না', 'That does not divide evenly') : t('শূন্য বা তার কম হয়ে যাচ্ছে', 'That gives zero or less'));
                nums.classList.remove('hp-arc-shake'); void nums.offsetWidth; nums.classList.add('hp-arc-shake');
                return;
            }
            history.push({ tiles: tiles.map((y) => ({ ...y })) });
            lines.push([Math.max(a.v, x.v), op, Math.min(a.v, x.v), v]);
            const at = tiles.indexOf(x);
            tiles = tiles.filter((y) => y !== a && y !== x);
            const made = { id: nextId++, v, made: true, fresh: true };
            tiles.splice(Math.min(at, tiles.length), 0, made);
            first = made.id; op = null;                       // the new number is ready for the next step
            ctx.sound('pop'); ctx.haptic(10);
            ctx.announce(digits(v));
            draw();
            if (v === puzzle.target) end(true);
        }

        function back(quiet) {
            if (over) return;
            if (first !== null && !history.length) { first = op = null; draw(); return; }
            const h = history.pop();
            if (!h) return;
            tiles = h.tiles; lines.pop(); first = op = null;
            if (!quiet) { ctx.sound('tap'); draw(); }
        }

        function end(exact) {
            if (over) return;
            const gap = Math.abs(closest() - puzzle.target);
            if (!exact && !lines.length) { ctx.toast(t('আগে একটা হিসেব করে দেখুন', 'Try one step first')); return; }
            over = true;
            // exact: 100. Otherwise the nearer the better: 1 away 60, then 5 less for each step further, never below 5.
            const score = exact ? 100 : Math.max(5, 65 - gap * 5);
            draw();
            ctx.finish({
                score, won: exact, quality: score / 100, detail: { steps: lines.length, gap },
                // the proof the shell asks for before its sheet may say "খুব কাছে": how far, and how near counts
                miss: exact ? 0 : gap, close: 10,
                // stars: on target 1; within one step of the shortest way 2; by the shortest way 3
                stars: exact ? (lines.length <= puzzle.steps ? 3 : lines.length <= puzzle.steps + 1 ? 2 : 1) : 0,
                // "so close" only when it was: within ten of the target
                title: exact ? t('ঠিক লক্ষ্যে!', 'Exactly on target!') : gap <= 10 ? t('খুব কাছে গিয়েছিলেন', 'So close') : t('এবার হল না', 'Not this time'),
                text: exact ? t(digits(lines.length) + ' ধাপে মিলিয়েছেন', 'Solved in ' + lines.length + ' steps') + (lines.length > puzzle.steps ? t(' · ' + digits(puzzle.steps) + ' ধাপেও হয়!', ' · it can be done in ' + puzzle.steps + '!') : '') : t('লক্ষ্য থেকে ' + digits(gap) + ' দূরে থেমেছেন।', 'You stopped ' + gap + ' away.'),
                share: exact ? t(digits(lines.length) + ' ধাপে লক্ষ্যে 🎯', 'On target in ' + lines.length + ' steps 🎯') : t('লক্ষ্য থেকে ' + digits(gap) + ' দূরে', gap + ' away from the target'),
                card: exact ? t(digits(lines.length) + ' ধাপে লক্ষ্যে', 'On target in ' + lines.length + ' steps') : null,
            });
        }

        ctx.keys({
            Backspace: () => back(), Escape: () => { first = op = null; draw(); },
            '+': () => setOp('+'), '-': () => setOp('-'), '*': (e) => e.key === '*' && setOp('*'), x: () => setOp('*'), '/': () => setOp('/'),
        });
        function setOp(o) { if (first === null || !puzzle.ops.includes(o)) return false; op = o; draw(); return true; }

        draw();
        if (done) ctx.toast(t('আজকের এই ধাপ হয়ে গেছে: ' + digits(done.score) + '। এটা অনুশীলন।', 'Today\'s puzzle is done: ' + done.score + '. This is practice.'));
        return { redraw: draw };
    },
});
