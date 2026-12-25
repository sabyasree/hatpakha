/* D494: Letter Fan: seven letters on an open hand-fan; make English words that use the letter on the rivet.
   The fan itself is the keyboard: each blade is a key (a wedge), the rivet is the letter every word needs.
   The day's fan and its word list are made and counted on the server (database/arcade/letter-fan.php).
   The day's words are kept in this browser, so a player can come back to the fan until midnight. */

hpArcade.mount('letter-fan', {
    replay: false,                                   // the day's fan is kept as it was left
    init(stage, ctx) {
        const { el } = ctx;
        const d = ctx.data;
        const list = (packed) => { const s = [...atob(packed)].reverse().join(''); return s ? s.split(',') : []; };
        const answers = list(d.words), extra = new Set(list(d.extra)), isAnswer = new Set(answers);
        const points = (w) => ({ 3: 1, 4: 2, 5: 4, 6: 6 }[w.length] ?? 9) + (new Set(w).size === 7 ? 7 : 0);
        const RANKS = [[0, 'Closed fan'], [.15, 'First fold'], [.4, 'Half open'], [.7, 'Wide open'], [1, 'Full fan']];
        const hints = ctx.level === 'sohoj';

        ctx.css(`
            .lfan { display: grid; gap: .5rem; }
            .lfan-top { display: flex; align-items: center; gap: .6rem; }
            .lfan-rank { flex: none; font-weight: 800; color: var(--color-peach); }
            .lfan-meter { position: relative; flex: 1; height: .7rem; overflow: hidden; border: 2px solid #fff; border-radius: 999px; background: #fff; }
            .lfan-meter i { position: absolute; inset: 0 auto 0 0; background: var(--color-red); transition: width .3s; }
            .lfan-meter b { position: absolute; top: 0; bottom: 0; width: 3px; background: var(--color-navy); }
            .lfan-count { flex: none; font-weight: 700; font-variant-numeric: tabular-nums; }
            .lfan-note { font-size: .85rem; text-align: center; color: var(--color-peach-light); }
            .lfan-word { display: flex; min-height: 2.9rem; align-items: center; justify-content: center; border-bottom: 3px solid var(--color-peach); font-family: var(--font-display); font-size: 1.9rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; }
            .lfan-word:empty::before { content: attr(data-hint); font-family: var(--font-sans); font-size: 1rem; font-weight: 400; letter-spacing: 0; text-transform: none; color: var(--color-peach-light); }
            .lfan-word b { color: var(--color-pink); }
            .lfan-word.is-good { color: var(--color-peach); }
            .lfan-fan { position: relative; margin: .2rem auto 0; width: calc(var(--r) * 2); height: calc(var(--r) + 2.1rem); --r: min(9.6rem, 41vw); }
            .lfan-blade { position: absolute; left: calc(50% - var(--r) * .27); bottom: 2.1rem; width: calc(var(--r) * .54); height: var(--r); padding: 0; transform-origin: 50% 100%; transform: rotate(var(--a)); clip-path: polygon(50% 100%, 1% 6%, 12% 0, 88% 0, 99% 6%); background: var(--color-peach-light); color: var(--color-navy); font-family: var(--font-display); font-size: 1.7rem; font-weight: 800; text-transform: uppercase; transition: transform .12s; }
            .lfan-blade:nth-of-type(even) { background: var(--color-peach); }
            .lfan-blade span { position: absolute; left: 0; right: 0; top: 12%; transform: rotate(calc(var(--a) * -1)); }
            .lfan-blade::after { content: ''; position: absolute; left: 50%; top: 46%; bottom: 0; border-left: 2px solid var(--color-peach-deep); }
            .lfan-blade:active, .lfan-blade.is-hit { transform: rotate(var(--a)) scale(1.06); background: var(--color-pink); }
            .lfan-blade:focus-visible { background: var(--color-sky-light); }
            .lfan-blade[disabled] { opacity: .62; }
            .lfan-rivet { position: absolute; left: 50%; bottom: 0; width: 4.2rem; height: 4.2rem; margin-left: -2.1rem; border: 3px solid #fff; border-radius: 50%; background: var(--color-red); color: #fff; font-family: var(--font-display); font-size: 1.8rem; font-weight: 800; text-transform: uppercase; box-shadow: 0 0 0 3px var(--color-navy); }
            .lfan-rivet:active { transform: scale(.93); }
            .lfan-acts { display: grid; grid-template-columns: 1fr 1fr 1.4fr; gap: .5rem; }
            .lfan-acts .hp-arc-k { min-height: 48px; font-size: 1rem; }
            .lfan-found { display: flex; flex-wrap: wrap; gap: .3rem; min-height: 2rem; }
            .lfan-found li { border-radius: 999px; background: var(--color-peach-light); padding: .05rem .6rem; font-weight: 700; color: var(--color-navy); }
            .lfan-found li.is-new { background: var(--color-sky-tint); }
            .lfan-found li.is-all { background: var(--color-pink); }
            .lfan-found li.is-bonus { background: none; border: 1.5px solid var(--color-peach-light); color: var(--color-peach-light); font-weight: 400; }
            .lfan-found li.is-missed { background: #fff; border: 1.5px dashed var(--color-navy); font-weight: 400; }
            .lfan-more { display: flex; flex-wrap: wrap; justify-content: center; gap: .3rem 1.2rem; }
            .lfan-more .hp-arc-link { min-width: 48px; justify-content: center; }
            @media (prefers-reduced-motion: reduce) { .lfan-blade { transition: none; } }
        `);

        const saved = ctx.store.get('d' + ctx.level, null);
        const mine = saved && saved.date === ctx.day ? saved : { date: ctx.day, found: [], bonus: [], hints: 0, done: false };
        const found = mine.found.filter((w) => isAnswer.has(w)), bonus = (mine.bonus || []).filter((w) => extra.has(w));
        let word = '', order = [...d.letters], over = Boolean(ctx.played()) || mine.done, last = null, hinted = mine.hints || 0;
        // a bonus word (a real word that is not on the day's list of everyday words): 1 point, 2 for six letters, 3 for seven or more
        const extraPoints = (w) => (w.length >= 7 ? 3 : w.length === 6 ? 2 : 1);
        const main = () => found.reduce((sum, w) => sum + points(w), 0);
        const score = () => main() + bonus.reduce((sum, w) => sum + extraPoints(w), 0);
        // one letter away from a word of the day that is still missing: a letter changed, one too many or one too few
        const oneOff = (a, b) => {
            if (Math.abs(a.length - b.length) > 1 || a === b) return false;
            let i = 0;
            while (i < a.length && a[i] === b[i]) i++;
            return a.length === b.length ? a.slice(i + 1) === b.slice(i + 1) : a.length > b.length ? a.slice(i + 1) === b.slice(i) : a.slice(i) === b.slice(i + 1);
        };
        const save = () => ctx.store.set('d' + ctx.level, { date: ctx.day, found, bonus, hints: hinted, done: over });

        const rank = el('span', { class: 'lfan-rank' }), bar = el('i'), count = el('span', { class: 'lfan-count' });
        const shown = el('p', { class: 'lfan-word', 'aria-live': 'polite', 'data-hint': 'Tap the blades to spell a word' });
        const fan = el('div', { class: 'lfan-fan' });
        const listEl = el('ul', { class: 'lfan-found', 'aria-label': 'Words found' });
        const del = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: 'Delete', onclick: () => { word = word.slice(0, -1); ctx.sound('tap'); drawWord(); } });
        const mix = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: 'Shuffle', onclick: () => { order = ctx.random().shuffle(order); ctx.sound('tap'); drawFan(true); } });
        const send = el('button', { type: 'button', class: 'hp-arc-k is-red', text: 'Enter', onclick: () => submit() });
        const hintBtn = hints ? el('button', { type: 'button', class: 'hp-arc-link', text: 'Hint', onclick: () => hint() }) : null;
        // the day's only go at this level: a slip of the finger must not end it, so the link asks once more (D500)
        let sure = false;
        const endBtn = el('button', { type: 'button', class: 'hp-arc-link', text: 'Finish for today', onclick: () => {
            if (over) return;
            if (sure) return end();
            sure = true; endBtn.textContent = 'Really finish? Tap again';
            ctx.later(() => { sure = false; if (!over) endBtn.textContent = 'Finish for today'; }, 4000);
        } });
        stage.append(el('div', { class: 'lfan' }, [
            el('div', { class: 'lfan-top' }, [rank, el('div', { class: 'lfan-meter', role: 'img', 'aria-label': 'Progress to the goal' }, [bar, el('b', { style: 'left:' + Math.round(d.full / d.total * 100) + '%' })]), count]),
            el('p', { class: 'lfan-note', text: ({ 3: 'Three', 4: 'Four', 5: 'Five' }[d.min] || d.min) + ' letters or more' + ' · ' + (d.all ? (d.all === 1 ? 'one word uses' : d.all + ' words use') + ' all seven letters' : 'no word uses all seven today') }),
            shown, fan, el('div', { class: 'lfan-acts' }, [del, mix, send]), listEl, el('div', { class: 'lfan-more' }, [hintBtn, endBtn]),
        ]));

        function drawFan(spin) {
            const n = order.length, spread = 150;
            fan.replaceChildren(
                ...order.map((c, i) => el('button', { type: 'button', class: 'lfan-blade' + (spin && !ctx.reduced ? ' hp-arc-pop' : ''), style: '--a:' + (-spread / 2 + (i + .5) * spread / n) + 'deg', disabled: over, 'aria-label': c.toUpperCase(), 'data-c': c, onclick: () => tap(c) }, [el('span', { text: c })])),
                el('button', { type: 'button', class: 'lfan-rivet', text: d.centre, disabled: over, 'aria-label': d.centre.toUpperCase() + ' (needed in every word)', 'data-c': d.centre, onclick: () => tap(d.centre) }),
            );
        }
        function drawWord() {
            shown.classList.remove('is-good');
            shown.replaceChildren(...[...word].map((c) => (c === d.centre ? el('b', { text: c }) : c)));
        }
        function drawList(missed) {
            const rows = found.map((w) => el('li', { class: (w === last ? 'is-new hp-arc-pop' : '') + (new Set(w).size === 7 ? ' is-all' : ''), text: w }));
            bonus.forEach((w) => rows.push(el('li', { class: 'is-bonus', text: w })));
            if (missed) answers.filter((w) => !found.includes(w)).forEach((w) => rows.push(el('li', { class: 'is-missed', text: w })));
            listEl.replaceChildren(...rows);
            const s = score(), share = main() / d.total;
            ctx.score(s);
            bar.style.width = Math.min(100, share * 100) + '%';
            rank.textContent = [...RANKS].reverse().find(([from]) => share >= from)[1];
            count.textContent = found.length + ' / ' + answers.length + ' words';
        }

        function tap(c) {
            if (over) return;
            ctx.start();
            if (word.length >= 14) return;
            word += c;
            ctx.sound('tap'); ctx.haptic(6);
            const key = fan.querySelector('[data-c="' + c + '"]');
            if (key) { key.classList.add('is-hit'); ctx.later(() => key.classList.remove('is-hit'), 130); }
            drawWord();
        }
        function nope(text) {
            ctx.sound('bad'); ctx.haptic(35); ctx.toast(text);
            shown.classList.remove('hp-arc-shake'); void shown.offsetWidth; shown.classList.add('hp-arc-shake');
            word = ''; ctx.later(drawWord, 350);
        }
        function submit() {
            if (over || !word) return;
            if (word.length < d.min) return nope('At least ' + ({ 3: 'three', 4: 'four', 5: 'five' }[d.min] || d.min) + ' letters');
            if (!word.includes(d.centre)) return nope('Use the red letter ' + d.centre.toUpperCase());
            if (found.includes(word) || bonus.includes(word)) return nope('Already found');
            if (extra.has(word)) {
                bonus.push(word);
                const gain = extraPoints(word);
                ctx.sound('good'); ctx.haptic(12); ctx.toast('Bonus word: +' + gain, 'is-good'); ctx.announce(word + ', bonus word, plus ' + gain);
                word = ''; ctx.later(drawWord, 350); save(); drawList();
                return;
            }
            if (!isAnswer.has(word)) return ctx.refused(word), nope(answers.some((w) => !found.includes(w) && oneOff(w, word)) ? 'Not a word we know, but close: one letter away from a word you have not found' : 'Not in our word list');
            found.push(word); last = word;
            const p = points(word), left = answers.length - found.length, all = new Set(word).size === 7, before = main() - p;
            shown.classList.add('is-good');
            ctx.sound(p >= 6 ? 'win' : 'good'); ctx.haptic(p >= 6 ? [15, 30, 15] : 15);
            // true lines only: the goal just reached, all seven letters used, or how few words are left
            ctx.toast(before < d.full && before + p >= d.full ? 'Goal reached! +' + p : all ? 'All seven letters! +' + p : '+' + p + (left && left <= 3 ? ' · only ' + left + ' to go!' : ''), 'is-good');
            ctx.announce(word + ', plus ' + p);
            word = ''; ctx.later(drawWord, 450);
            save(); drawList();
            if (!left) ctx.later(() => end(), 800);
        }
        function hint() {
            if (over) return;
            const left = answers.filter((w) => !found.includes(w));
            if (!left.length) return;
            const w = left[hinted % left.length];
            const first = !hinted;
            hinted++; save();
            ctx.toast('A ' + w.length + '-letter word starts with ' + w.slice(0, 2).toUpperCase() + (first ? ' (a hint costs the third star today)' : ''));
            ctx.announce('A ' + w.length + '-letter word starts with ' + w.slice(0, 2));
        }
        function end() {
            endBtn.textContent = 'Finish for today';
            if (over) return;
            if (!found.length) { ctx.toast('Find at least one word first'); return; }
            over = true; save(); drawFan(); drawList(true);
            [del, mix, send, endBtn, hintBtn].forEach((b) => { if (b) b.disabled = true; });
            const s = score(), m = main(), all = found.length === answers.length, gap = d.full - m;
            ctx.finish({
                score: s, won: m >= d.full, quality: Math.min(1, m / d.full), stars: all ? (hinted ? 2 : 3) : m >= d.full ? 2 : m >= d.full / 2 ? 1 : 0, detail: { words: found.length, of: answers.length },
                title: all ? 'Every word. A full fan!' : m >= d.full ? 'Goal reached!' : 'That is it for today',
                text: 'You found ' + found.length + ' of ' + answers.length + ' words' + (bonus.length ? ' and ' + bonus.length + ' bonus' : '') + (gap > 0 ? ', ' + gap + (gap === 1 ? ' point' : ' points') + ' short of the goal.' : all && hinted ? '. Every word without a hint earns the third star.' : '.'),
                share: found.length + ' of ' + answers.length + ' words',
                card: found.length + ' words found',
            });
        }

        ctx.keys({
            Enter: () => submit(), Backspace: () => { word = word.slice(0, -1); drawWord(); },
            '*': (e) => { const c = e.key.toLowerCase(); if (c !== d.centre && !d.letters.includes(c)) return false; tap(c); return true; },
        });
        drawFan(); drawWord(); drawList(over);
        if (over) { [del, mix, send, endBtn, hintBtn].forEach((b) => { if (b) b.disabled = true; }); ctx.toast('Today\'s fan is done. A new one tomorrow.'); }
        return {};
    },
});
