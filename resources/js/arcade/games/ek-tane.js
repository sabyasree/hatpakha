/* D494: এক টানে (One Stroke): from the marked cell, pass through every open cell once (up, down, left, right),
   without lifting the finger. The boards come from the server, each made by walking a path first, so a way through
   always exists (database/arcade/ek-tane.php). Here: the play, and a small 4×4 maker for a short round.
   Drag over the cells, or tap the cell beside the head of the line. Dragging back, "এক ধাপ পিছোন", or a tap on an
   earlier cell of the line rolls it back. Keys: arrows, Backspace. */

const beside = (i, w, h) => [i >= w ? i - w : -1, i < w * (h - 1) ? i + w : -1, i % w ? i - 1 : -1, i % w < w - 1 ? i + 1 : -1].filter((j) => j >= 0);
/* a short round's own board: a walk over all sixteen cells of a 4×4 grid, found by stepping back when boxed in */
const quick = (rnd) => {
    const w = 4, h = 4, path = [rnd.int(16)], seen = new Set(path);
    const go = () => {
        if (path.length === 16) return true;
        for (const j of rnd.shuffle(beside(path[path.length - 1], w, h).filter((j) => !seen.has(j)))) {
            path.push(j); seen.add(j);
            if (go()) return true;
            path.pop(); seen.delete(j);
        }
        return false;
    };
    return go() ? { w, h, walls: [], start: path[0], way: path } : quick(rnd);
};

const play = (stage, ctx, puzzle) => {
    const { t, el, digits } = ctx;
    const { w, h, start } = puzzle;
    const wall = new Set(puzzle.walls), open = w * h - wall.size;
    ctx.css(`
        .et { display: grid; grid-template-columns: minmax(0, 1fr); gap: .7rem; justify-items: center; }
        .et-top { display: flex; width: 100%; justify-content: space-between; gap: .5rem; font-weight: 700; color: var(--color-peach-light); }
        .et-top b { font-family: var(--font-display); font-size: 1.4rem; color: var(--color-peach); }
        .et-b { position: relative; display: grid; width: min(100%, 23rem, 52vh); gap: 4px; touch-action: none; }
        .et-c { position: relative; aspect-ratio: 1; min-width: 0; border-radius: .7rem; background: var(--color-paper); padding: 0; transition: background-color .12s; }
        .et-c.is-wall { background: repeating-linear-gradient(45deg, var(--color-sky-night) 0 6px, var(--color-navy) 6px 12px); box-shadow: inset 0 0 0 2px var(--color-sky-night); }
        .et-c.is-on { background: var(--color-red); }
        .et-c.is-head { box-shadow: 0 0 0 3px #fff; z-index: 1; }
        .et-c.is-next { box-shadow: inset 0 0 0 3px var(--color-peach); }
        .et-c.is-start::after { content: ''; position: absolute; inset: 32%; border-radius: 999px; background: var(--color-red); box-shadow: 0 0 0 3px #fff; }
        .et-c.is-start.is-on::after { background: #fff; box-shadow: none; }
        .et-c:focus-visible { outline: 3px solid var(--color-pink); outline-offset: 2px; }
        .et-l { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; z-index: 2; }
        .et-l polyline { fill: none; stroke: #fff; stroke-width: .16; stroke-linecap: round; stroke-linejoin: round; }
        .et-l circle { fill: var(--color-peach); stroke: #fff; stroke-width: .05; }
        .et-say { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach-light); }
        .et-acts { display: grid; width: 100%; grid-template-columns: 1fr 1fr; gap: .5rem; }
        @media (prefers-reduced-motion: reduce) { .et-c { transition: none; } }
    `);
    let path = [start], backs = 0, grew = false, over = false, drawing = false;

    const cells = [...Array(w * h).keys()].map((i) => el('button', { type: 'button', class: 'et-c' + (wall.has(i) ? ' is-wall' : '') + (i === start ? ' is-start' : ''), disabled: wall.has(i) }));
    const line = el('polyline', { svg: true });
    const dot = el('circle', { svg: true, r: '.2' });
    const board = el('div', { class: 'et-b', style: 'grid-template-columns: repeat(' + w + ', 1fr)', role: 'group', 'aria-label': t('ঘরের ছক', 'The cells') },
        [...cells, el('svg', { class: 'et-l', viewBox: '0 0 ' + w + ' ' + h, preserveAspectRatio: 'none', 'aria-hidden': 'true' }, [line, dot])]);
    const left = el('b'), back = el('b');
    const say = el('p', { class: 'et-say', 'aria-live': 'polite' });
    stage.append(el('div', { class: 'et' }, [
        el('div', { class: 'et-top' }, [el('span', {}, [t('বাকি ঘর ', 'Cells left '), left]), el('span', {}, [t('ফেরা ', 'Turn-backs '), back])]),
        board, say,
        el('div', { class: 'et-acts' }, [
            el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('এক ধাপ পিছোন', 'Step back'), onclick: () => cut(path.length - 1) }),
            el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('গোড়া থেকে', 'Start over'), onclick: () => cut(1) }),
        ]),
    ]));

    const head = () => path[path.length - 1];
    const ways = () => beside(head(), w, h).filter((j) => !wall.has(j) && !path.includes(j));
    const xy = (i) => (i % w + .5) + ',' + (Math.floor(i / w) + .5);
    /* open cells the line can no longer reach all of: a cell walled off from the head, or two dead ends at once (the line can end in only one) */
    const lost = () => {
        const free = (j) => !wall.has(j) && !path.includes(j), seen = new Set(), queue = [head()];
        for (const c of queue) for (const j of beside(c, w, h)) if (free(j) && !seen.has(j)) { seen.add(j); queue.push(j); }
        if (seen.size < open - path.length) return 1;
        return [...seen].filter((j) => beside(j, w, h).filter((k) => free(k) || k === head()).length < 2).length > 1 ? 2 : 0;
    };
    function draw() {
        const next = over ? [] : ways();
        left.textContent = digits(open - path.length); back.textContent = digits(backs);
        cells.forEach((b, i) => {
            const at = path.indexOf(i);
            b.classList.toggle('is-on', at >= 0);
            b.classList.toggle('is-head', i === head() && !over);
            b.classList.toggle('is-next', next.includes(i));
            if (!wall.has(i)) b.setAttribute('aria-label', t('সারি ' + digits(Math.floor(i / w) + 1) + ', ঘর ' + digits(i % w + 1) + ': ' + (i === head() ? 'দাগের মাথা' : at >= 0 ? 'পেরোনো' : next.includes(i) ? 'এখানে যাওয়া যায়' : 'খোলা'),
                'Row ' + (Math.floor(i / w) + 1) + ', cell ' + (i % w + 1) + ': ' + (i === head() ? 'head of the line' : at >= 0 ? 'passed' : next.includes(i) ? 'you can go here' : 'open')));
        });
        line.setAttribute('points', path.map(xy).join(' '));
        const [x, y] = xy(head()).split(',');
        dot.setAttribute('cx', x); dot.setAttribute('cy', y);
        const rest = open - path.length;
        if (over) return;
        // only what is true of the board
        say.textContent = path.length === 1 ? t('লাল ফোঁটা থেকে আঙুল টেনে সব ঘর ছুঁয়ে যান।', 'Drag from the red dot through every cell.')
            : !next.length && rest ? t('আটকে গেছেন, ' + digits(rest) + 'টা ঘর বাকি। পিছিয়ে অন্য পথ ধরুন।', 'Stuck with ' + rest + ' cells left. Step back and try another way.')
                : next.length && lost() === 1 ? t('একটা ঘর আলাদা হয়ে পড়েছে: এ পথে আর সব ঘর ছোঁয়া যাবে না। পিছিয়ে দেখুন।', 'A cell has been cut off: this way cannot reach them all. Step back.')
                    : next.length && lost() === 2 ? t('দুটো কানাগলি তৈরি হয়েছে, দাগ শেষ হতে পারে একটাতেই: পিছিয়ে দেখুন।', 'Two dead ends are left and the line can end in only one: step back.')
                        : rest <= 3 ? t('আর মাত্র ' + digits(rest) + 'টা ঘর!', 'Only ' + rest + ' to go!') : '';
    }
    function step(i) {
        if (over || wall.has(i)) return false;
        if (path.length > 1 && i === path[path.length - 2]) return cut(path.length - 1);
        if (!ways().includes(i)) return false;
        ctx.start();
        path.push(i); grew = true;
        ctx.sound('tap'); ctx.haptic(6);
        cells[i].classList.remove('hp-arc-pop'); void cells[i].offsetWidth; cells[i].classList.add('hp-arc-pop');
        draw();
        if (path.length === open) end();
        else if (!ways().length) { ctx.sound('bad'); ctx.haptic(30); if (open - path.length <= 3) ctx.near(t('ইশ! আর ' + digits(open - path.length) + 'টা ঘর বাকি ছিল', 'So close: ' + (open - path.length) + ' cells were left')); }
        return true;
    }
    /* roll the line back so that it is `keep` cells long; one "turn-back" for each time the player retreats after going forward */
    function cut(keep) {
        if (over || keep < 1 || keep >= path.length) return false;
        path = path.slice(0, keep);
        if (grew) { backs++; grew = false; }
        ctx.sound('tap');
        draw();
        return true;
    }
    function tap(i) {
        const at = path.indexOf(i);
        if (at >= 0 && at < path.length - 1) cut(at + 1);
        else if (!step(i) && i !== head() && !wall.has(i)) { cells[i].classList.remove('hp-arc-shake'); void cells[i].offsetWidth; cells[i].classList.add('hp-arc-shake'); }
    }
    const cellAt = (e) => { const b = document.elementFromPoint(e.clientX, e.clientY); return b ? cells.indexOf(b) : -1; };
    ctx.on(board, 'pointerdown', (e) => { const i = cellAt(e); if (i < 0) return; e.preventDefault(); drawing = true; tap(i); });
    ctx.on(board, 'pointermove', (e) => { if (!drawing) return; const i = cellAt(e); if (i >= 0 && i !== head()) step(i); });
    ['pointerup', 'pointercancel'].forEach((type) => ctx.on(document, type, () => { drawing = false; }));
    cells.forEach((b, i) => ctx.on(b, 'click', (e) => { if (e.detail === 0) tap(i); }));

    function end() {
        over = true;
        const score = Math.max(40, 100 - backs * 8), stars = backs <= 1 ? 3 : backs <= 4 ? 2 : 1;
        draw();
        path.forEach((i, k) => ctx.later(() => cells[i].classList.add('hp-arc-pop'), ctx.reduced ? 0 : k * 22));
        say.textContent = t('সব ঘর ছোঁয়া হল!', 'Every cell is passed!');
        ctx.later(() => ctx.finish({
            score, won: true, quality: score / 100, stars, detail: { backs, cells: open },
            title: !backs ? t('এক টানেই! একবারও ফিরতে হয়নি', 'In one stroke, never turning back!') : t('সব ঘর এক দাগে!', 'Every cell in one line!'),
            text: t(digits(open) + 'টা ঘর, ফিরেছেন ' + digits(backs) + ' বার', open + ' cells, ' + backs + ' turn-backs') + (stars < 3 ? t(' · একবারের বেশি না ফিরলে তিন তারা', ' · one turn-back at most earns three stars') : ''),
            share: t(digits(w) + '×' + digits(h) + ' ছকের সব ঘর এক টানে ছুঁলাম' + (backs ? '' : ', একবারও না ফিরে') + ' ✍', 'Passed every cell of the ' + w + '×' + h + ' board in one stroke' + (backs ? '' : ', never turning back') + ' ✍'),
        }), ctx.reduced ? 100 : Math.min(1100, 300 + open * 22));
    }

    const key = (d) => () => { const i = head() + d; if (i < 0 || i >= w * h || (Math.abs(d) === 1 && Math.floor(i / w) !== Math.floor(head() / w))) return true; step(i); return true; };
    ctx.keys({ ArrowLeft: key(-1), ArrowRight: key(1), ArrowUp: key(-w), ArrowDown: key(w), Backspace: () => cut(path.length - 1) });
    draw();
    const done = ctx.played();
    if (done) ctx.toast(t('আজকের এই ছক হয়ে গেছে: ' + digits(done.score) + '। এটা অনুশীলন।', 'Today\'s board is done: ' + done.score + '. This is practice.'));
    return { redraw: draw };
};

hpArcade.mount('ek-tane', {
    init: (stage, ctx) => play(stage, ctx, ctx.data),
    /* পাঁচমিশালি: a 4×4 board of its own, no walls */
    short: (stage, ctx) => play(stage, ctx, quick(ctx.rng())),
    quick, beside,
});
