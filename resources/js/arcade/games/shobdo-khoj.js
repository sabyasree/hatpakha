/* D494: শব্দ-খোঁজ (Word Search): the day's listed words hide in a grid of Bengali অক্ষর, each in one straight line.
   Drag from a word's first অক্ষর to its last (either way round), or tap the two ends.
   The server gives the words (database/arcade/shobdo-khoj.php: checked lists only); the grid is laid out here from the
   day's seed (or the stage's), so it is the same for everyone, and it is PROVED before it is shown: every listed word
   must stand in the grid exactly once, counting all eight directions. A layout that fails is thrown away.
   A cell holds one whole অক্ষর (a cluster: ক্ষ, স্ত্রী, র্ভা), never a piece of one. */

const DIRS = [[0, 1], [1, 0], [1, 1], [-1, 1], [0, -1], [-1, 0], [-1, -1], [1, -1]];      // → ↓ ↘ ↗ ← ↑ ↖ ↙
const PLAIN = 'কখগঘচছজটডতদনপবমরলশসহ';
const INK = ['#7CCBEE', '#EFC08D', '#F08D90', '#E39A6A', '#2DAAE2'];   // the logo palette, for the found words

/* how often a word stands in the grid, over all eight directions */
const count = (grid, S, tiles) => {
    let n = 0;
    for (let r = 0; r < S; r++) for (let c = 0; c < S; c++) for (const [dr, dc] of DIRS) {
        const er = r + dr * (tiles.length - 1), ec = c + dc * (tiles.length - 1);
        if (er < 0 || ec < 0 || er >= S || ec >= S) continue;
        if (tiles.every((x, i) => grid[(r + dr * i) * S + c + dc * i] === x)) n++;
    }
    return n;
};

/* a proved layout: { grid, placed: [{ word, cells }] }; a word that cannot be placed uniquely is left out (said to the player) */
const layout = (words, S, dirs, rnd, decoys, clusters) => {
    let list = words.map((w) => ({ word: w, tiles: clusters(w) })).filter((w) => w.tiles.length <= S).sort((a, b) => b.tiles.length - a.tiles.length);
    while (list.length) {
        for (let attempt = 0; attempt < 150; attempt++) {
            const grid = Array(S * S).fill(null), placed = [];
            let ok = true;
            for (const w of list) {
                let done = false;
                for (let go = 0; go < 150 && !done; go++) {
                    const [dr, dc] = dirs[rnd.int(dirs.length)], r = rnd.int(S), c = rnd.int(S), n = w.tiles.length;
                    const er = r + dr * (n - 1), ec = c + dc * (n - 1);
                    if (er < 0 || ec < 0 || er >= S || ec >= S) continue;
                    const cells = w.tiles.map((_, i) => (r + dr * i) * S + c + dc * i);
                    if (!cells.every((cell, i) => grid[cell] === null || grid[cell] === w.tiles[i])) continue;
                    cells.forEach((cell, i) => { grid[cell] = w.tiles[i]; });
                    placed.push({ word: w.word, cells });
                    done = true;
                }
                if (!done) { ok = false; break; }
            }
            if (!ok) continue;
            // the empty cells: plain letters, and on the hard level mostly অক্ষর of the words themselves (false trails)
            const own = list.flatMap((w) => w.tiles);
            for (let i = 0; i < grid.length; i++) {
                if (grid[i] !== null) continue;
                grid[i] = decoys && rnd() < decoys ? own[rnd.int(own.length)] : PLAIN[rnd.int(PLAIN.length)] + ['', '', 'া', 'ি', 'ু', 'ে', 'ো'][rnd.int(7)];
            }
            if (list.every((w) => count(grid, S, w.tiles) === 1)) return { grid, placed };
        }
        list = list.slice(0, -1);                              // cannot be proved with this word: go on without the shortest
    }
    return null;
};

hpArcade.mount('shobdo-khoj', {
    init(stage, ctx) {
        const { t, el, digits } = ctx;
        const d = ctx.data;
        const RULE = { sohoj: { dirs: DIRS.slice(0, 2), par: 60, decoys: .5 }, majhari: { dirs: DIRS.slice(0, 4), par: 120, decoys: .25 }, kothin: { dirs: DIRS, par: 180, decoys: .6 } }[ctx.level] || { dirs: DIRS.slice(0, 2), par: 60, decoys: .5 };
        const made = d && d.words ? layout(d.words, d.side, RULE.dirs, ctx.rng(), RULE.decoys, ctx.clusters) : null;
        if (!made) { stage.append(el('p', { class: 'hp-arc-msg', text: t('আজকের ছক সাজানো গেল না। পাতাটা আবার খুলুন।', 'Today\'s grid could not be made.') })); return {}; }
        const S = d.side, grid = made.grid, words = made.placed.map((p, i) => ({ ...p, i, found: false }));

        ctx.css(`
            .sk { display: grid; gap: .6rem; }
            .sk-top { display: flex; align-items: center; justify-content: space-between; gap: .6rem; font-weight: 800; font-variant-numeric: tabular-nums; }
            .sk-top span:last-child { color: var(--color-peach); }
            .sk-top .is-late { color: var(--color-pink); }
            .sk-grid { position: relative; margin-inline: auto; display: grid; width: min(100%, 23rem, 52vh); aspect-ratio: 1; overflow: hidden; border: 2px solid #fff; border-radius: 1rem; background: var(--color-paper); touch-action: none; }
            .sk-grid svg { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; }
            .sk-cell { position: relative; z-index: 1; display: flex; align-items: center; justify-content: center; font-family: var(--font-serif); font-weight: 700; line-height: 1; color: var(--color-navy); }
            .sk-cell.is-at { outline: 3px solid var(--color-red); outline-offset: -3px; border-radius: 30%; }
            .sk-cell.is-hint { animation: hp-arc-pop .5s ease-out 3; border-radius: 30%; background: var(--color-red); color: #fff; }
            .sk-list { display: flex; flex-wrap: wrap; justify-content: center; gap: .35rem; }
            .sk-list li { display: flex; align-items: center; gap: .3rem; border: 2px solid var(--color-peach); border-radius: 999px; padding: .1rem .7rem; font-family: var(--font-serif); font-size: 1.15rem; font-weight: 700; }
            .sk-list li.is-found { border-color: #fff; color: var(--color-navy); text-decoration: line-through; }
            .sk-list li.is-missed { border-style: dashed; color: var(--color-peach-light); }
            .sk-acts { display: flex; flex-wrap: wrap; justify-content: center; gap: .2rem 1.4rem; }
            @media (prefers-reduced-motion: reduce) { .sk-cell.is-hint { animation: none; } }
        `);

        let over = false, from = -1, to = -1, drag = false, moved = false, at = 0, keyboard = false, penalty = 0, hints = 0, secs = 0;
        const foundBox = el('span');
        const timeBox = el('span');
        const lines = el('svg', { viewBox: `0 0 ${S} ${S}`, 'aria-hidden': 'true' });
        const box = el('div', { class: 'sk-grid', style: `grid-template-columns:repeat(${S},1fr);font-size:${S <= 5 ? 1.7 : S === 6 ? 1.45 : 1.22}rem`, role: 'group', 'aria-label': t('অক্ষরের ছক', 'Letter grid') }, [lines]);
        const cells = grid.map((c, i) => el('button', { type: 'button', class: 'sk-cell', text: c, tabindex: i ? -1 : 0, 'aria-label': c }));
        box.append(...cells);
        const list = el('ul', { class: 'sk-list', 'aria-label': t('খোঁজার শব্দ', 'Words to find') });
        const hintBtn = el('button', { type: 'button', class: 'hp-arc-link', text: t('ইঙ্গিত (+' + digits(15) + ' সে.)', 'Hint (+15 s)'), onclick: () => hint() });
        const quitBtn = el('button', { type: 'button', class: 'hp-arc-link', text: t('এখানেই থামি', 'Stop here'), onclick: () => end(false) });
        stage.append(el('div', { class: 'sk' }, [el('div', { class: 'sk-top' }, [foundBox, timeBox]), box, list, el('div', { class: 'sk-acts' }, [hintBtn, quitBtn])]));

        const xy = (i) => [(i % S) + .5, Math.floor(i / S) + .5];
        const seg = (a, b, colour, opacity) => { const [x1, y1] = xy(a), [x2, y2] = xy(b); return `<line x1="${x1}" y1="${y1}" x2="${x2}" y2="${y2}" stroke="${colour}" stroke-opacity="${opacity}" stroke-width=".74" stroke-linecap="round"/>`; };
        /* the straight run from one cell towards another, snapped to the nearest of the eight directions */
        const run = (a, b) => {
            const r0 = Math.floor(a / S), c0 = a % S, dr = Math.floor(b / S) - r0, dc = b % S - c0;
            if (!dr && !dc) return [a];
            const ang = Math.round(Math.atan2(dr, dc) / (Math.PI / 4)), sr = Math.round(Math.sin(ang * Math.PI / 4)), sc = Math.round(Math.cos(ang * Math.PI / 4));
            const out = [];
            for (let i = 0, n = Math.max(Math.abs(dr), Math.abs(dc)); i <= n; i++) { const r = r0 + sr * i, c = c0 + sc * i; if (r < 0 || c < 0 || r >= S || c >= S) break; out.push(r * S + c); }
            return out;
        };
        const clock = () => { secs = ctx.elapsed() + penalty; return secs; };
        function draw() {
            const got = words.filter((w) => w.found).length;
            foundBox.textContent = digits(got) + ' / ' + digits(words.length) + t(' শব্দ', ' words');
            timeBox.textContent = digits(Math.floor(clock() / 60)) + ':' + digits(String(secs % 60).padStart(2, '0')) + (over ? '' : t(' · লক্ষ্য ', ' · par ') + digits(RULE.par / 60) + t(' মি.', ' min'));
            timeBox.classList.toggle('is-late', secs > RULE.par);
            ctx.score(got * 10);
            lines.innerHTML = words.filter((w) => w.found || w.shown).map((w) => seg(w.cells[0], w.cells[w.cells.length - 1], w.found ? INK[w.i % INK.length] : '#CB1B32', w.found ? .8 : .28)).join('')
                + (from >= 0 && to >= 0 ? (() => { const r = run(from, to); return seg(r[0], r[r.length - 1], '#CB1B32', .5); })() : '');
            cells.forEach((b, i) => b.classList.toggle('is-at', (keyboard && i === at) || (i === from && !drag)));
            list.replaceChildren(...words.map((w) => el('li', { class: w.found ? 'is-found' : w.shown ? 'is-missed' : '', style: w.found ? 'background:' + INK[w.i % INK.length] : null, text: w.word })));
            hintBtn.disabled = over;
        }
        function tryRun(a, b) {
            const r = run(a, b), key = r.join(','), back = [...r].reverse().join(',');
            const w = words.find((x) => !x.found && (x.cells.join(',') === key || x.cells.join(',') === back));
            from = to = -1;
            if (!w) {
                if (r.length > 1) {
                    // a line that is no word of the list says so (D496: it used to pass without a word)
                    ctx.sound('bad'); ctx.haptic(25); box.classList.remove('hp-arc-shake'); void box.offsetWidth; if (!ctx.reduced) box.classList.add('hp-arc-shake');
                    const said = r.map((i) => grid[i]).join('');
                    ctx.toast(t('“' + said + '” তালিকার শব্দ নয়', '“' + said + '” is not on the list'));
                }
                return draw();
            }
            w.found = true;
            const rest = words.filter((x) => !x.found).length;
            ctx.sound(rest ? 'good' : 'win'); ctx.haptic([15, 30, 15]);
            if (!ctx.reduced) w.cells.forEach((i) => { cells[i].classList.remove('hp-arc-pop'); void cells[i].offsetWidth; cells[i].classList.add('hp-arc-pop'); });
            if (rest === 1) ctx.near(t('আর একটাই শব্দ বাকি!', 'One word to go!')); else ctx.toast(w.word + ' ✓', 'is-good');
            ctx.announce(w.word);
            draw();
            if (!rest) ctx.later(() => end(true), 600);
        }
        function hint() {
            const w = words.find((x) => !x.found);
            if (over || !w) return;
            ctx.start();
            penalty += 15; hints++;
            const b = cells[w.cells[0]];
            b.classList.remove('is-hint'); void b.offsetWidth; b.classList.add('is-hint');
            ctx.later(() => b.classList.remove('is-hint'), 1700);
            ctx.sound('tick');
            ctx.announce(t(w.word + ' শব্দের প্রথম অক্ষর দেখানো হল', 'The first letter of ' + w.word + ' is shown'));
            draw();
        }
        function end(all) {
            if (over) return;
            const got = words.filter((w) => w.found).length;
            if (!all && !got && !hints) { ctx.toast(t('আগে একটা শব্দ খুঁজে দেখুন', 'Find one word first')); return; }
            clock(); over = true; from = to = -1;
            words.forEach((w) => { if (!w.found) w.shown = true; });
            draw();
            const bonus = all ? Math.max(0, RULE.par - secs) : 0, score = got * 10 + bonus;
            ctx.score(score);
            const stars = all ? (secs <= RULE.par / 2 ? 3 : secs <= RULE.par ? 2 : 1) : 0;
            const time = digits(Math.floor(secs / 60)) + ':' + digits(String(secs % 60).padStart(2, '0'));
            ctx.finish({
                score, won: all, quality: all ? (stars === 3 ? 1 : stars === 2 ? .85 : .7) : got / words.length * .6, stars, detail: { found: got, of: words.length, secs, hints },
                title: all ? (stars === 3 ? t('চোখের পলকে!', 'In the blink of an eye!') : t('সব ক\'টা শব্দ!', 'Every word!')) : t('এই পর্যন্ত', 'That is it for now'),
                text: all ? t('সময় লেগেছে ' + time + (stars === 3 ? '' : stars === 2 ? ' · ' + digits(RULE.par / 2) + ' সেকেন্ডের মধ্যে পেলে তিন তারা' : ' · ' + digits(RULE.par / 60) + ' মিনিটের মধ্যে পেলে দুই তারা'), 'Time ' + time)
                    : t(digits(words.length) + 'টার মধ্যে ' + digits(got) + 'টা শব্দ পেয়েছেন', got + ' of ' + words.length + ' words'),
                share: all ? t(digits(words.length) + 'টা শব্দ ' + time + ' সময়ে', words.length + ' words in ' + time) : t(digits(words.length) + 'টার মধ্যে ' + digits(got) + 'টা শব্দ', got + ' of ' + words.length + ' words'),
                card: all ? t(time + ' সময়ে সব শব্দ', 'All words in ' + time) : null,
            });
        }

        const cellAt = (e) => {
            const r = box.getBoundingClientRect(), x = Math.floor((e.clientX - r.left) / r.width * S), y = Math.floor((e.clientY - r.top) / r.height * S);
            return x < 0 || y < 0 || x >= S || y >= S ? -1 : y * S + x;
        };
        ctx.on(box, 'pointerdown', (e) => {
            if (over) return;
            const i = cellAt(e);
            if (i < 0) return;
            e.preventDefault();
            ctx.start(); keyboard = false;
            try { box.setPointerCapture(e.pointerId); } catch (x) { /* fine */ }
            if (from >= 0 && !drag && from !== i) { drag = false; return tryRun(from, i); }       // the second tap: the other end
            from = i; to = i; drag = true; moved = false;
            ctx.sound('tap'); ctx.haptic(6);
            draw();
        });
        ctx.on(box, 'pointermove', (e) => {
            if (!drag || over) return;
            const i = cellAt(e);
            if (i < 0 || i === to) return;
            to = i; moved = moved || i !== from;
            draw();
        });
        ctx.on(box, 'pointerup', () => {
            if (!drag) return;
            drag = false;
            if (over) return;
            if (moved && to !== from) return tryRun(from, to);
            to = -1;                                            // a tap: this cell is one end; the next tap is the other
            draw();
        });
        ctx.on(box, 'pointercancel', () => { drag = false; from = to = -1; draw(); });
        ctx.on(box, 'click', (e) => e.preventDefault());
        const move = (dx, dy) => { keyboard = true; at = Math.min(S - 1, Math.max(0, Math.floor(at / S) + dy)) * S + Math.min(S - 1, Math.max(0, at % S + dx)); cells[at].focus({ preventScroll: true }); if (from >= 0) to = at; draw(); };
        ctx.keys({
            ArrowLeft: () => move(-1, 0), ArrowRight: () => move(1, 0), ArrowUp: () => move(0, -1), ArrowDown: () => move(0, 1),
            ' ': () => { if (over) return; keyboard = true; ctx.start(); if (from >= 0 && from !== at) return tryRun(from, at); from = at; to = at; draw(); },
            Escape: () => { from = to = -1; draw(); },
        });
        ctx.timer(3600, () => { if (!over) draw(); });       // the clock on the page, once a second
        draw();
        if (made.placed.length < d.words.length) ctx.toast(t('আজ ' + digits(made.placed.length) + 'টা শব্দ', made.placed.length + ' words today'));
        else if (ctx.played()) ctx.toast(t('আজকের ছক হয়ে গেছে। এটা অনুশীলন।', 'Today\'s grid is done. This is practice.'));
        return { redraw: draw };
    },
    layout,      // for the test: the layout a seed gives
});
