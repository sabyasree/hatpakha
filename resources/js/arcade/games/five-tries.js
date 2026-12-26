/* D494: Five Tries: find the day's five-letter English word in five tries.
   Its own look: every guess is a string of five beads; a bead's SHAPE is the mark (a red circle: right place; a peach
   diamond: in the word, elsewhere; a dashed square: not in the word), so the marks never rest on colour alone.
   The keys are in A-to-Z order, seven to a row, so each is a full-size target on a small phone; a real keyboard works too.
   The answer and the packed guess list come from the server (database/arcade/five-tries.php). The day's guesses are
   kept in this browser, so a player can leave and come back until midnight. */

let book = null;      // the accepted guesses as numbers, unpacked once and kept for the পথ's stages too

const num = (word) => [...word].reduce((n, c) => n * 26 + c.charCodeAt(0) - 97, 0);
const unpack = (packed, count) => {
    const bin = atob(packed), set = new Set();
    let pos = 0, v = -1;
    const bit = () => (bin.charCodeAt(pos >> 3) >> (7 - (pos++ & 7))) & 1;
    for (let i = 0; i < count; i++) {
        let q = 0, r = 0;
        while (bit()) q++;
        for (let j = 0; j < 10; j++) r = r * 2 + bit();
        v += q * 1024 + r + 1;
        set.add(v);
    }
    return set;
};
/* 2: right place · 1: in the word, elsewhere · 0: not in the word (a repeated letter is marked only as often as the word has it) */
const marks = (guess, answer) => {
    const out = [0, 0, 0, 0, 0], left = {};
    for (let i = 0; i < 5; i++) { if (guess[i] === answer[i]) out[i] = 2; else left[answer[i]] = (left[answer[i]] || 0) + 1; }
    for (let i = 0; i < 5; i++) { if (!out[i] && left[guess[i]]) { out[i] = 1; left[guess[i]]--; } }
    return out;
};

hpArcade.mount('five-tries', {
    replay: false,                     // the day's word is played once; more words wait on the path
    init(stage, ctx) {
        const { el } = ctx;
        const d = ctx.data || {};
        const lists = d.g ? d : Object.values(ctx.shared || {}).find((x) => x && x.g);
        if (lists && !book) book = unpack(lists.g, lists.n);
        const open = (w) => [...atob(w)].reverse().join('');
        // on the path a stage that was lost has shown its word: the next go asks the stage's next spare word
        const lostKey = 'l' + ctx.level + ctx.stage, lost = ctx.mode === 'path' ? ctx.store.get(lostKey, 0) : 0;
        const answer = open([d.w, ...(d.x || [])][lost % (1 + (d.x || []).length)]);
        const usWord = Array.isArray(d.us) ? d.us.map(open).includes(answer) : Boolean(d.us);
        const TRIES = 5, POINTS = [100, 90, 75, 60, 45];
        const daily = ctx.mode === 'daily';
        const NAME = ['not in the word', 'in the word, another place', 'right place'];
        const SIGN = ['·', '◆', '●'];

        ctx.css(`
            .ft { display: grid; gap: .6rem; justify-items: center; }
            .ft-key { display: flex; flex-wrap: wrap; justify-content: center; gap: .2rem .8rem; font-size: .82rem; color: var(--color-peach-light); }
            .ft-key span { display: inline-flex; align-items: center; gap: .3rem; }
            .ft-key i { display: inline-block; width: .8rem; height: .8rem; }
            .ft-key .m2 { border-radius: 50%; background: var(--color-red); border: 1.5px solid #fff; }
            .ft-key .m1 { background: var(--color-peach); transform: rotate(45deg) scale(.8); }
            .ft-key .m0 { border: 1.5px dashed var(--color-sky-light); }
            .ft-rows { display: grid; gap: .4rem; }
            .ft-row { position: relative; display: grid; grid-template-columns: 1.3rem repeat(5, var(--b)); gap: .4rem; align-items: center; --b: min(3rem, 13.5vw); }
            .ft-row::before { content: ''; position: absolute; left: 1.7rem; right: 0; top: 50%; border-top: 2px solid var(--color-peach-deep); opacity: .55; }
            .ft-row > small { font-weight: 800; color: var(--color-peach); text-align: center; }
            .ft-row.is-now > small { color: #fff; }
            .ft-b { position: relative; z-index: 0; display: grid; width: var(--b); height: var(--b); place-items: center; font-family: var(--font-display); font-size: 1.55rem; font-weight: 800; text-transform: uppercase; color: var(--color-navy); }
            .ft-b::before { content: ''; position: absolute; inset: 0; z-index: -1; border: 2px solid var(--color-sky-light); border-radius: .7rem; background: var(--color-navy); }
            .ft-b.is-in::before { border-color: #fff; background: var(--color-paper); }
            .ft-b.is-ghost { color: var(--color-sky-light); }
            .ft-b.m2 { color: #fff; }
            .ft-b.m2::before { border-color: #fff; border-radius: 50%; background: var(--color-red); }
            .ft-b.m1::before { inset: 15%; border-color: var(--color-navy); border-radius: .35rem; background: var(--color-peach); transform: rotate(45deg); box-shadow: 0 0 0 2px var(--color-peach); }
            .ft-b.m0 { color: var(--color-sky-light); }
            .ft-b.m0::before { border: 2px dashed var(--color-sky-light); border-radius: .2rem; background: none; }
            .ft-b.is-new { animation: hp-arc-pop .3s ease-out backwards; }
            .ft-msg { min-height: 1.5rem; font-weight: 700; color: var(--color-peach); text-align: center; }
            .ft-keys { display: grid; width: 100%; max-width: 24rem; grid-template-columns: repeat(7, 1fr); gap: .25rem .2rem; }
            .ft-keys .hp-arc-k { position: relative; min-width: 0; min-height: 46px; padding: 0; border-radius: 999px; font-family: var(--font-display); font-size: 1.15rem; text-transform: uppercase; }
            .ft-keys .hp-arc-k:active { transform: scale(.92); }
            .ft-keys .k2 { border-color: #fff; background: var(--color-red); color: #fff; }
            .ft-keys .k1 { border-radius: .5rem; background: var(--color-peach); }
            .ft-keys .k1::after { content: '◆'; position: absolute; top: 1px; right: 4px; font-size: .55rem; }
            .ft-keys .k0 { border: 2px dashed var(--color-sky-light); background: none; color: var(--color-sky-light); box-shadow: none; }
            .ft-keys .ft-go { grid-column: span 1; font-size: .95rem; text-transform: none; }
            .ft-keys .ft-del { font-size: 1.2rem; }
            @media (prefers-reduced-motion: reduce) { .ft-b.is-new { animation: none; } }
            /* D503: a small phone (320 wide, 640 high): the whole keyboard, Enter and Delete with it, stays above the fold:
               a tighter board, one line of legend, and keys that are taller and reach the stage's edges */
            /* D507: on a phone the word "Enter" was wider than its key (47px on a 37px key at 320): the return sign there */
            .ft-go-i { display: none; font-size: 1.35rem; line-height: 1; }
            @media (max-width: 479px) { .ft-go-w { display: none; } .ft-go-i { display: inline; } }
            @media (max-width: 420px) { .ft-keys { width: calc(100% + .9rem); max-width: none; margin-inline: -.45rem; gap: .3rem .22rem; } .ft-keys .hp-arc-k { min-height: 48px; font-size: 1.2rem; } }
            @media (max-width: 420px) and (max-height: 700px) { .ft { gap: .35rem; } .ft-key { gap: 0 .6rem; font-size: .76rem; } .ft-rows { gap: .25rem; } .ft-row { --b: 2.3rem; gap: .3rem; } .ft-b { font-size: 1.3rem; } .ft-msg { min-height: 2.4rem; font-size: .88rem; line-height: 1.35; } }
        `);

        // the day's guesses at this level, kept in this browser
        const kept = daily ? ctx.store.get('d' + ctx.level, null) : null;
        const guesses = kept && kept.date === ctx.day ? kept.g.filter((g) => /^[a-z]{5}$/.test(g)).slice(0, TRIES) : [];
        const solved = () => guesses[guesses.length - 1] === answer;
        let cur = '', fresh = -1;
        let over = daily && (Boolean(ctx.played()) || solved() || guesses.length >= TRIES);
        const save = () => { if (daily) ctx.store.set('d' + ctx.level, { date: ctx.day, g: guesses }); };

        const rows = el('div', { class: 'ft-rows', role: 'group', 'aria-label': 'Your tries' });
        const msg = el('p', { class: 'ft-msg', 'aria-live': 'polite' });
        const keys = el('div', { class: 'ft-keys', role: 'group', 'aria-label': 'Letters' });
        stage.append(el('div', { class: 'ft' }, [
            el('p', { class: 'ft-key', 'aria-hidden': 'true' }, [[2, 'right place'], [1, 'elsewhere'], [0, 'not in word']].map(([m, text]) => el('span', {}, [el('i', { class: 'm' + m }), text]))),
            rows, msg, keys,
        ]));

        /* what is known so far: letters fixed in place, letters that must be somewhere, the best mark of each key */
        const known = () => {
            const place = [null, null, null, null, null], need = new Set(), key = {};
            guesses.forEach((g) => marks(g, answer).forEach((m, i) => {
                if (m === 2) place[i] = g[i];
                if (m === 1) need.add(g[i]);
                key[g[i]] = Math.max(key[g[i]] ?? 0, m);
            }));
            return { place, need, key };
        };

        function draw() {
            const k = known();
            const ghost = ctx.level === 'sohoj' ? k.place.map((c, i) => c || (i === 0 ? answer[0] : null)) : [];
            rows.replaceChildren(...[...Array(TRIES).keys()].map((r) => {
                const g = guesses[r], now = r === guesses.length && !over;
                const m = g ? marks(g, answer) : null;
                const beads = [...Array(5).keys()].map((i) => {
                    const c = g ? g[i] : now ? cur[i] || ghost[i] || '' : '';
                    const cls = g ? ' m' + m[i] + (r === fresh ? ' is-new' : '') : now && cur[i] ? ' is-in' : now && c ? ' is-ghost' : '';
                    return el('span', { class: 'ft-b' + cls, style: r === fresh ? 'animation-delay:' + i * 90 + 'ms' : null, text: c });
                });
                return el('div', { class: 'ft-row' + (now ? ' is-now' : ''), role: 'img', 'aria-label': 'Try ' + (r + 1) + ': ' + (g ? [...g].map((c, i) => c.toUpperCase() + ' ' + NAME[m[i]]).join(', ') : now ? (cur.toUpperCase() || 'empty') : 'empty') }, [el('small', { text: r + 1 }), ...beads]);
            }));
            keys.replaceChildren(
                ...[...'abcdefghijklmnopqrstuvwxyz'].map((c) => el('button', { type: 'button', class: 'hp-arc-k' + (c in k.key ? ' k' + k.key[c] : ''), text: c, disabled: over, 'aria-label': c.toUpperCase() + (c in k.key ? ', ' + NAME[k.key[c]] : ''), onclick: () => type(c) })),
                el('button', { type: 'button', class: 'hp-arc-k is-soft ft-del', text: '⌫', disabled: over, 'aria-label': 'Delete', onclick: () => erase() }),
                el('button', { type: 'button', class: 'hp-arc-k is-red ft-go', disabled: over, 'aria-label': 'Enter the guess', onclick: () => enter() }, [el('span', { class: 'ft-go-w', text: 'Enter' }), el('span', { class: 'ft-go-i', 'aria-hidden': 'true', text: '↵' })]),
            );
            fresh = -1;
        }
        const say = (text) => { msg.textContent = text; };
        const hint = () => {
            if (over) return;
            const left = TRIES - guesses.length;
            say(!guesses.length ? (ctx.level === 'sohoj' ? 'The word starts with ' + answer[0].toUpperCase() + '. Type your first guess.' : 'Type a five-letter word, then Enter.') + (usWord ? ' This word is in US spelling.' : '')
                : left === 1 ? 'Last try: make it count!' : left + ' tries left');
        };

        function type(c) {
            if (over || cur.length >= 5) return;
            ctx.start();
            cur += c;
            ctx.sound('tap'); ctx.haptic(6);
            if (cur.length === 1) hint();
            draw();
        }
        function erase() {
            if (over || !cur) return;
            cur = cur.slice(0, -1);
            ctx.sound('tap');
            draw();
        }
        function nope(text) {
            ctx.sound('bad'); ctx.haptic(35); say(text); ctx.announce(text);
            const row = rows.children[guesses.length];
            if (row) { row.classList.remove('hp-arc-shake'); void row.offsetWidth; row.classList.add('hp-arc-shake'); }
        }
        /* a guess that is refused is cleared by itself after a moment (it was five taps on Delete), unless the player has already changed it */
        function refuse(text) {
            const was = cur;
            nope(text);
            ctx.later(() => { if (!over && cur === was) { cur = ''; draw(); } }, 900);
        }
        function enter() {
            if (over) return;
            if (cur.length < 5) return nope('Five letters, please');
            if (book && !book.has(num(cur))) return ctx.refused(cur), refuse('"' + cur.toUpperCase() + '" is not in our word list');
            if (guesses.includes(cur)) return refuse('You have tried that word already');
            if (ctx.level === 'kothin') {
                const k = known(), at = k.place.findIndex((c, i) => c && cur[i] !== c), lost = [...k.need].find((c) => !cur.includes(c));
                if (at >= 0) return nope('Strict rule: keep ' + k.place[at].toUpperCase() + ' in place ' + (at + 1));
                if (lost) return nope('Strict rule: use the letter ' + lost.toUpperCase());
            }
            ctx.start();
            const m = marks(cur, answer), hit = m.filter((x) => x === 2).length;
            guesses.push(cur);
            fresh = guesses.length - 1;
            cur = '';
            save();
            const won = hit === 5, lost = !won && guesses.length >= TRIES;
            if (won || lost) over = true;
            draw();
            ctx.announce(guesses[guesses.length - 1].toUpperCase() + ': ' + m.map((x) => NAME[x]).join(', '));
            if (won) { ctx.sound('win'); ctx.haptic([15, 30, 15]); say('That is the word!'); ctx.later(() => end(true), 900); return; }
            if (lost) { ctx.sound('bad'); say('The word was ' + answer.toUpperCase()); ctx.later(() => end(false), 900); return; }
            ctx.sound(hit ? 'good' : 'tap'); ctx.haptic(12);
            // an honest near-miss: said only when four of the five are in place
            if (hit === 4) { ctx.near('One letter away!'); say('One letter away!'); } else hint();
        }
        function end(won) {
            const n = guesses.length, score = won ? POINTS[n - 1] : 0;
            if (!won && ctx.mode === 'path') ctx.store.set(lostKey, lost + 1);
            const grid = guesses.map((g) => marks(g, answer).map((x) => SIGN[x]).join('')).join(' ');
            const best = Math.max(0, ...guesses.map((g) => marks(g, answer).filter((x) => x === 2).length));
            ctx.finish({
                score, won, quality: score / 100, stars: won ? (n <= 3 ? 3 : n === 4 ? 2 : 1) : 0, detail: { tries: n },
                title: won ? ['First try!', 'In two. Brilliant!', 'Solved in three!', 'Solved in four', 'Phew, on the last try!'][n - 1] : 'Not this time',
                text: won ? (n === 1 ? 'A perfect first guess.' : n < TRIES ? 'You found the word with ' + (TRIES - n) + (TRIES - n === 1 ? ' try' : ' tries') + ' to spare.' : 'You found the word on your fifth and last try.')
                    : 'The word was ' + answer.toUpperCase() + '. Your closest guess had ' + best + ' of 5 letters in place.' + (ctx.mode === 'path' ? ' Play the stage again for a new word.' : ''),
                share: (won ? n + ' of 5 tries' : 'not solved') + '  ' + grid,
                card: won ? 'Found the word in ' + n + (n === 1 ? ' try' : ' tries') : null,
            });
        }

        ctx.keys({
            Enter: () => enter(), Backspace: () => erase(),
            '*': (e) => { if (!/^[a-zA-Z]$/.test(e.key)) return false; type(e.key.toLowerCase()); return true; },
        });
        draw();
        if (over) say(solved() ? 'Today\'s word is done: ' + answer.toUpperCase() + '. A new word arrives at midnight.' : guesses.length >= TRIES ? 'Today\'s word was ' + answer.toUpperCase() + '. A new word arrives at midnight.' : 'Today\'s word is done on this account. A new word arrives at midnight.');
        else hint();
        return {};
    },
});
