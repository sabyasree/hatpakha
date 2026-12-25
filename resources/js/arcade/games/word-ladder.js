/* D494: Word Ladder: change one letter at a time to climb from the top word to the bottom word.
   The ladder is drawn as a ladder: two rails, the first word on the top rung, the goal on the bottom rung, and a new
   rung for every step. Tap a letter of the live rung, then a key. The ladders are searched on the server before they
   are kept (database/arcade/word-ladder.php); the word lists for checking a step arrive packed with the day's ladder. */

const books = {};      // word length → Set of words; unpacked once, used by the পথ's stages too

/* a shortest way from one word to another: breadth-first, one letter at a time */
const route = (from, to, words) => {
    const prev = new Map([[from, null]]), queue = [from];
    for (let i = 0; i < queue.length; i++) {
        const w = queue[i];
        if (w === to) { const out = []; for (let x = to; x !== null; x = prev.get(x)) out.unshift(x); return out; }
        for (let p = 0; p < w.length; p++) for (let c = 97; c < 123; c++) {
            const v = w.slice(0, p) + String.fromCharCode(c) + w.slice(p + 1);
            if (!prev.has(v) && words.has(v)) { prev.set(v, w); queue.push(v); }
        }
    }
    return null;
};

/* A new ladder with the same number of steps, for a stage of the পথ whose way has been shown: a first word picked by
   the seeded dice, and a last word exactly `steps` away (by the same search) that shares at most one letter in place. */
const fresh = (words, steps, rng) => {
    const all = [...words].sort();
    for (let t = 0; t < 60; t++) {
        const from = all[rng.int(all.length)], dist = new Map([[from, 0]]), queue = [from], ends = [];
        for (let i = 0; i < queue.length; i++) {
            const w = queue[i], n = dist.get(w);
            if (n === steps) { if ([...w].filter((c, k) => c === from[k]).length <= 1) ends.push(w); continue; }
            for (let p = 0; p < w.length; p++) for (let c = 97; c < 123; c++) {
                const v = w.slice(0, p) + String.fromCharCode(c) + w.slice(p + 1);
                if (!dist.has(v) && words.has(v)) { dist.set(v, n + 1); queue.push(v); }
            }
        }
        if (ends.length) return [from, ends[rng.int(ends.length)]];
    }
    return null;
};

hpArcade.mount('word-ladder', {
    init(stage, ctx) {
        const { el } = ctx;
        const d = ctx.data;
        for (const len of [3, 4]) {
            if (d['w' + len] && !books[len]) { const s = [...atob(d['w' + len])].reverse().join(''); books[len] = new Set(s.match(new RegExp('.{' + len + '}', 'g'))); }
        }
        const easy = ctx.level === 'sohoj', daily = ctx.mode === 'daily';
        if (!books[3] || !books[4]) {
            const lists = Object.values(ctx.shared || {}).find((x) => x && x.w3);
            for (const len of [3, 4]) if (lists && !books[len]) { const s = [...atob(lists['w' + len])].reverse().join(''); books[len] = new Set(s.match(new RegExp('.{' + len + '}', 'g'))); }
        }
        // a stage of the পথ whose way was shown comes back as another ladder of the same length (the shown one would be copied)
        const shownKey = 'g' + ctx.level + ctx.stage, shownTimes = daily ? 0 : ctx.store.get(shownKey, 0);
        const other = shownTimes ? fresh(books[d.a.length], d.n, ctx.rng((ctx.stage * 7919 + shownTimes * 104729 + ctx.level.length * 1000003) >>> 0)) : null;
        const from = other ? other[0] : d.a, goal = other ? other[1] : d.b, best = d.n, len = from.length, words = books[len];

        ctx.css(`
            .wld { display: grid; grid-template-columns: minmax(0, 1fr); gap: .55rem; justify-items: center; }
            .wld-ladder { position: relative; display: grid; gap: .3rem; justify-items: center; width: min(100%, 17rem); padding: .3rem 0; }
            .wld-ladder::before, .wld-ladder::after { content: ''; position: absolute; top: 0; bottom: 0; width: 5px; border-radius: 3px; background: var(--color-peach-deep); }
            .wld-ladder::before { left: .2rem; } .wld-ladder::after { right: .2rem; }
            .wld-rung { position: relative; display: flex; justify-content: center; gap: .3rem; width: 100%; }
            .wld-rung::before { content: ''; position: absolute; left: .3rem; right: .3rem; top: 50%; height: 4px; margin-top: -2px; background: var(--color-peach-deep); }
            .wld-rung span, .wld-rung button { position: relative; display: grid; width: 2.1rem; height: 2.1rem; place-items: center; border: 2px solid var(--color-navy); border-radius: .5rem; background: var(--color-peach-light); font-family: var(--font-display); font-size: 1.25rem; font-weight: 800; text-transform: uppercase; color: var(--color-navy); }
            .wld-rung.is-from span { background: var(--color-peach); }
            .wld-rung.is-goal span { border-color: #fff; border-radius: 50%; background: var(--color-red); color: #fff; }
            .wld-rung.is-now { margin: .25rem 0; }
            .wld-rung.is-now button { width: 3rem; height: 3rem; border-radius: .8rem; background: var(--color-paper); font-size: 1.7rem; box-shadow: 2px 2px 0 rgba(0,0,0,.45); }
            .wld-rung.is-now button[aria-pressed="true"] { border-color: #fff; background: var(--color-sky-light); transform: translateY(-3px); }
            .wld-rung .is-set::after { content: ''; position: absolute; left: 50%; bottom: 2px; width: 6px; height: 6px; margin-left: -3px; border-radius: 50%; background: var(--color-red); }
            .wld-rung.is-goal .is-set::after { display: none; }
            .wld-gap { position: relative; font-size: .85rem; font-weight: 700; color: var(--color-peach-light); background: var(--color-navy); padding: 0 .5rem; border-radius: 999px; }
            .wld-msg { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach); }
            .wld-keys { display: grid; width: 100%; max-width: 24rem; grid-template-columns: repeat(7, 1fr); gap: .25rem .2rem; }
            .wld-keys .hp-arc-k { min-width: 0; min-height: 46px; padding: 0; font-family: var(--font-display); font-size: 1.15rem; text-transform: uppercase; }
            .wld-keys .hp-arc-k:active { transform: scale(.92); }
            .wld-keys .hp-arc-k.is-lit { border-color: #fff; background: var(--color-peach); }
            .wld-keys .hp-arc-k.is-dim { background: none; border: 2px dashed var(--color-sky-light); color: var(--color-sky-light); box-shadow: none; }
            .wld-keys .is-soft { grid-column: span 1; font-size: .78rem; text-transform: none; }
            .wld-acts { display: flex; flex-wrap: wrap; justify-content: center; gap: .2rem 1.4rem; }
            /* D503: a small phone: taller keys that reach the stage's edges */
            @media (max-width: 420px) { .wld-keys { width: calc(100% + .9rem); max-width: none; margin-inline: -.45rem; gap: .3rem .22rem; } .wld-keys .hp-arc-k { min-height: 48px; } }
        `);

        const kept = daily ? ctx.store.get('d' + ctx.level, null) : null;
        let rungs = kept && kept.date === ctx.day && kept.a === from && kept.b === goal && !ctx.played() ? kept.r.filter((w) => words.has(w)) : [];
        let hints = kept && rungs.length ? kept.h || 0 : 0, sel = 0, over = false;
        const now = () => rungs[rungs.length - 1] || from;
        const save = () => { if (daily) ctx.store.set('d' + ctx.level, { date: ctx.day, a: from, b: goal, r: rungs, h: hints }); };

        const ladder = el('div', { class: 'wld-ladder' });
        const msg = el('p', { class: 'wld-msg', 'aria-live': 'polite' });
        const keys = el('div', { class: 'wld-keys', role: 'group', 'aria-label': 'Letters' });
        const quit = el('button', { type: 'button', class: 'hp-arc-link', text: 'Show me a way', onclick: () => giveUp() });
        stage.append(el('div', { class: 'wld' }, [ladder, msg, keys, el('div', { class: 'wld-acts' }, [quit])]));

        const fits = (c) => { const w = now(), v = w.slice(0, sel) + c + w.slice(sel + 1); return v !== w && words.has(v); };
        const rung = (word, cls, tag = 'span') => el('div', { class: 'wld-rung ' + cls, role: tag === 'span' ? 'img' : 'group', 'aria-label': tag === 'span' ? word.toUpperCase() : 'Your word: ' + word.toUpperCase() },
            [...word].map((c, i) => (tag === 'span' ? el('span', { class: c === goal[i] ? 'is-set' : '', text: c })
                : el('button', { type: 'button', class: c === goal[i] ? 'is-set' : '', text: c, 'aria-pressed': String(i === sel), 'aria-label': 'Letter ' + (i + 1) + ', ' + c.toUpperCase() + (c === goal[i] ? ', matches the last word' : ''), disabled: over, onclick: () => { sel = i; ctx.sound('tap'); draw(); } }))));

        function draw(fresh) {
            const past = rungs.slice(0, -1), shown = past.slice(-3), w = now();
            const parts = [rung(from, 'is-from')];
            if (!rungs.length) parts.pop();
            if (past.length > shown.length) parts.push(el('p', { class: 'wld-gap', text: (past.length - shown.length) + (past.length - shown.length === 1 ? ' more rung' : ' more rungs') }));
            shown.forEach((x) => parts.push(rung(x, '')));
            const live = rung(w, 'is-now' + (fresh && !ctx.reduced ? ' hp-arc-pop' : ''), over ? 'span' : 'button');
            parts.push(live);
            if (w !== goal) {
                // how far it still is: always at Easy; above Easy only once a hint has been taken (it would say at
                // once that a step went the wrong way, and the climb would be "follow the number down")
                const left = route(w, goal, words).length - 1;
                if (easy || hints) parts.push(el('p', { class: 'wld-gap', text: left === 1 ? 'one step away!' : 'at least ' + left + ' steps to go' }));
                else parts.push(el('p', { class: 'wld-gap', text: rungs.length ? rungs.length + (rungs.length === 1 ? ' step taken' : ' steps taken') : '· · ·' }));
                parts.push(rung(goal, 'is-goal'));
            }
            ladder.replaceChildren(...parts);
            keys.replaceChildren(
                ...[...'abcdefghijklmnopqrstuvwxyz'].map((c) => el('button', { type: 'button', class: 'hp-arc-k' + (easy && !over ? (fits(c) ? ' is-lit' : ' is-dim') : ''), text: c, 'aria-label': c.toUpperCase() + (easy && fits(c) ? ', makes a word' : ''), disabled: over, onclick: () => put(c) })),
                el('button', { type: 'button', class: 'hp-arc-k is-soft', text: 'Undo', disabled: over || !rungs.length, onclick: () => undo() }),
                el('button', { type: 'button', class: 'hp-arc-k is-soft', text: 'Hint', disabled: over, onclick: () => hint() }),
            );
        }
        const say = (text) => { msg.textContent = text; };
        const status = () => say(rungs.length ? rungs.length + (rungs.length === 1 ? ' step' : ' steps') + ' so far · the shortest way is ' + best : 'Reach ' + goal.toUpperCase() + ' in ' + best + ' steps. Tap a letter, then a key.');

        function step(v, viaHint) {
            ctx.start();
            // back on a word of the ladder: the loop is cut out, as if undone
            if (v === from || rungs.includes(v)) {
                rungs.length = v === from ? 0 : rungs.indexOf(v) + 1;
                save(); ctx.sound('tap'); draw();
                say('Back on ' + v.toUpperCase() + ': the loop is cut out.');
                return;
            }
            rungs.push(v);
            save();
            ctx.sound(v === goal ? 'win' : 'pop'); ctx.haptic(v === goal ? [15, 30, 15] : 10);
            ctx.announce(v.toUpperCase());
            if (v === goal) { over = true; draw(true); say('You reached ' + goal.toUpperCase() + '!'); ctx.later(() => end(true), 700); return; }
            draw(true);
            const left = route(v, goal, words).length - 1;
            // an honest near-miss: said only when it is one step
            if (left === 1 && !viaHint && (easy || hints || ctx.level === 'majhari')) ctx.near('One step away!');
            if (viaHint) say('Hint: ' + v.toUpperCase() + ' (10 points off)'); else status();
        }
        function put(c) {
            if (over) return;
            const w = now(), v = w.slice(0, sel) + c + w.slice(sel + 1);
            if (v === w) return;
            if (!words.has(v)) {
                ctx.sound('bad'); ctx.haptic(30);
                say('"' + v.toUpperCase() + '" is not in our word list');
                const live = ladder.querySelector('.is-now');
                live.classList.remove('hp-arc-shake', 'hp-arc-pop'); void live.offsetWidth; live.classList.add('hp-arc-shake');
                return;
            }
            step(v);
        }
        function undo() {
            if (over || !rungs.length) return;
            rungs.pop(); save();
            ctx.sound('tap');
            draw(); status();
        }
        function hint() {
            if (over) return;
            const way = route(now(), goal, words);
            hints++;
            sel = [...way[1]].findIndex((c, i) => c !== now()[i]);
            step(way[1], true);
        }
        function giveUp() {
            if (over) return;
            over = true;
            const way = route(from, goal, words);
            rungs = way.slice(1, -1); draw();
            ladder.replaceChildren(...way.map((w, i) => rung(w, i === 0 ? 'is-from' : i === way.length - 1 ? 'is-goal' : '')));
            say('One shortest way, in ' + best + ' steps');
            if (daily) ctx.store.set('d' + ctx.level, null); else ctx.store.set(shownKey, shownTimes + 1);
            ctx.later(() => end(false), 600);
        }
        function end(won) {
            const steps = rungs.length, extra = steps - best;
            const score = won ? Math.max(hints ? 30 : 40, 100 - extra * 15 - hints * 10) : 0;
            quit.disabled = true;
            if (daily) ctx.store.set('d' + ctx.level, null);
            ctx.finish({
                score, won, quality: score / 100, stars: won ? (extra === 0 && !hints ? 3 : extra <= 2 && hints <= 1 ? 2 : 1) : 0, detail: { steps, best, hints },
                title: !won ? 'Not this time' : extra === 0 && !hints ? 'The shortest climb!' : extra <= 2 ? 'Up the ladder!' : 'You made it',
                text: won ? from.toUpperCase() + ' to ' + goal.toUpperCase() + ' in ' + steps + (steps === 1 ? ' step' : ' steps') + (extra > 0 ? '; it can be done in ' + best + '.' : ', the fewest there are.') + (hints ? ' Hints used: ' + hints + '.' : '')
                    : 'The ladder above shows one way from ' + from.toUpperCase() + ' to ' + goal.toUpperCase() + ' in ' + best + ' steps.' + (daily ? '' : ' Play the stage again for a new ladder.'),
                share: won ? 'climbed in ' + steps + ' steps (shortest: ' + best + ')' : 'not climbed today',
                card: won ? 'Climbed in ' + steps + ' steps' : null,
            });
        }

        ctx.keys({
            ArrowLeft: () => { sel = (sel + len - 1) % len; draw(); }, ArrowRight: () => { sel = (sel + 1) % len; draw(); },
            Backspace: () => undo(),
            '*': (e) => { if (!/^[a-zA-Z]$/.test(e.key)) return false; put(e.key.toLowerCase()); return true; },
        });
        if (now() === goal) rungs = [];
        draw(); status();
        const done = ctx.played();
        if (done) ctx.toast('Today\'s ladder is done: ' + done.score + ' points. This is practice.');
        return {};
    },
});
