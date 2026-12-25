/* D494: শব্দ-ছক (Word Grid): a square of Bengali অক্ষর; trace words through touching cells (sideways, up and down,
   cornerwise), no cell twice in a word. Drag a finger and lift it, or tap cell after cell and press "জমা দিন".
   The grid comes from the server already solved (database/arcade/shobdo-chhok.php): the common dictionary words in it
   are the ones to find (`sums`); every other real word that can be traced counts as a "বাড়তি শব্দ" worth one point
   (`extra`), so a real word is never refused for not being "meant". The browser holds six-letter checksums; the words
   to find also come packed, to show the missed ones at the end. A cell is one whole অক্ষর (a cluster). */

const sum = (word) => {
    let h = 0x811c9dc5;
    for (const b of new TextEncoder().encode(word)) { h ^= b; h = Math.imul(h, 0x01000193) >>> 0; }
    return h.toString(16).padStart(8, '0').slice(0, 6);
};

const play = (stage, ctx, short) => {
    const { t, el, digits } = ctx;
    const d = ctx.data;
    if (!d) { stage.append(el('p', { class: 'hp-arc-msg', text: t('আজকের ছক আনা গেল না। পাতাটা আবার খুলুন।', 'Today\'s grid could not be loaded.') })); return {}; }
    const N = d.side, cells = d.cells;
    const sums = new Set(d.sums.match(/.{6}/g));
    const extras = new Set((d.extra || '').match(/.{6}/g) || []);
    const points = (n) => ({ 2: 2, 3: 4, 4: 7 }[n] ?? 10);
    const near = (a, b) => a !== b && Math.abs(Math.floor(a / N) - Math.floor(b / N)) <= 1 && Math.abs(a % N - b % N) <= 1;
    const keep = ctx.mode === 'daily' && !short && !ctx.played();          // the day's own go is kept in this browser until it is finished

    ctx.css(`
        .sc { display: grid; gap: .55rem; }
        .sc-top { display: flex; align-items: center; gap: .6rem; font-weight: 800; }
        .sc-meter { position: relative; flex: 1; height: .8rem; overflow: hidden; border: 2px solid #fff; border-radius: 999px; background: var(--color-navy); }
        .sc-meter i { position: absolute; inset: 0; transform-origin: left; transform: scaleX(0); background: var(--color-peach); transition: transform .3s; }
        .sc-meter b { position: absolute; top: 0; bottom: 0; width: 3px; background: var(--color-red); }
        .sc-count { font-variant-numeric: tabular-nums; }
        .sc-word { display: flex; min-height: 3rem; align-items: center; justify-content: center; border-bottom: 3px solid var(--color-peach); font-family: var(--font-serif); font-size: 1.9rem; font-weight: 700; line-height: 1.2; }
        .sc-word:empty::before { content: attr(data-hint); font-family: var(--font-sans); font-size: 1rem; font-weight: 400; color: var(--color-peach-light); }
        .sc-word.is-good { color: var(--color-peach); }
        .sc-grid { position: relative; margin-inline: auto; display: grid; width: min(100%, 21rem, 46vh); aspect-ratio: 1; gap: 6%; padding: 3%; touch-action: none; }
        .sc-grid svg { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; }
        .sc-cell { z-index: 1; display: flex; align-items: center; justify-content: center; border: 2px solid var(--color-navy); border-radius: 26%; background: var(--color-paper); font-family: var(--font-serif); font-weight: 700; line-height: 1; color: var(--color-navy); box-shadow: 2px 3px 0 rgba(0,0,0,.45); transition: transform .1s; }
        .sc-cell.is-on { transform: scale(1.06); border-color: #fff; background: var(--color-red); color: #fff; }
        .sc-cell.is-good { border-color: #fff; background: var(--color-peach); }
        .sc-cell.is-at { outline: 3px solid var(--color-sky-light); outline-offset: 2px; }
        .sc-acts { display: grid; grid-template-columns: 1fr 1.3fr; gap: .5rem; }
        .sc-acts .hp-arc-k { min-height: 48px; font-size: 1rem; }
        .sc-found { display: flex; flex-wrap: wrap; gap: .3rem; min-height: 2rem; }
        .sc-found li { border-radius: 999px; background: var(--color-peach-light); padding: .1rem .6rem; font-family: var(--font-serif); font-weight: 700; color: var(--color-navy); }
        .sc-found li.is-new { background: var(--color-sky-tint); }
        .sc-found li.is-extra { border: 1.5px solid var(--color-peach); background: none; font-weight: 400; color: #fff; }
        .sc-found li.is-missed { border: 1.5px dashed var(--color-peach); background: none; font-weight: 400; color: #fff; }
        .sc-end { justify-self: center; }
        .sc-end.hp-arc-k { min-height: 48px; padding-inline: 1.6rem; font-size: 1rem; }
        /* D506: a note sits on the word line, never on the meter and the count above it */
        [data-arc-stage]:has(.sc) > .hp-arc-toast:not(.is-low) { top: var(--sc-note, 2.9rem); }
    `);

    const saved = keep ? ctx.store.get('day', null) : null;
    const found = new Map();                                   // word → its points
    const more = new Set();                                    // বাড়তি শব্দ: real words the grid does not ask for
    if (saved && saved.date === ctx.day && saved.level === ctx.level) {
        saved.found.forEach((w) => { if (sums.has(sum(w))) found.set(w, points(ctx.clusters(w).length)); });
        (saved.more || []).forEach((w) => { if (extras.has(sum(w))) more.add(w); });
    }
    let path = [], over = false, drag = null, at = 0, last = '', left = short ? 60 : 0, saidNear = false, sure = false, full = false, idle = 0;
    const asked = () => [...found.values()].reduce((a, b) => a + b, 0);
    const morePts = () => [...more].reduce((n, w) => n + points(ctx.clusters(w).length), 0);      // D500: a বাড়তি শব্দ scores by its length, like any word
    const score = () => asked() + morePts();
    const save = () => { if (keep) ctx.store.set('day', { date: ctx.day, level: ctx.level, found: [...found.keys()], more: [...more] }); };

    const bar = el('i');
    const count = el('span', { class: 'sc-count' });
    const shown = el('p', { class: 'sc-word', 'aria-live': 'polite', 'data-hint': t('অক্ষরের উপর দিয়ে আঙুল টানুন', 'Drag across the letters') });
    const lines = el('svg', { viewBox: `0 0 ${N} ${N}`, 'aria-hidden': 'true' });
    const grid = el('div', { class: 'sc-grid', style: `grid-template-columns:repeat(${N},1fr);font-size:${N === 3 ? 2.3 : 1.75}rem`, role: 'group', 'aria-label': t('অক্ষরের ছক', 'Letter grid') }, [lines]);
    const boxes = cells.map((c, i) => el('button', { type: 'button', class: 'sc-cell', text: c, tabindex: i ? -1 : 0, 'aria-label': c }));
    grid.append(...boxes);
    const list = el('ul', { class: 'sc-found', 'aria-label': t('পাওয়া শব্দ', 'Words found') });
    const clearBtn = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('মুছুন', 'Clear'), onclick: () => { path = []; draw(); } });
    const sendBtn = el('button', { type: 'button', class: 'hp-arc-k is-red', text: t('জমা দিন', 'Enter'), onclick: () => submit() });
    const endText = t('এখানেই শেষ', 'Finish here');
    // a slip of the finger must not end the day's grid: the link asks once more
    const endBtn = el('button', { type: 'button', class: 'hp-arc-link sc-end', text: endText, onclick: () => {
        if (over) return;
        if (!found.size && !more.size) { ctx.toast(t('অন্তত একটা শব্দ খুঁজে দেখুন', 'Find at least one word first')); return; }
        if (sure || full) return end();
        sure = true; endBtn.textContent = t('সত্যিই শেষ? আবার টিপুন', 'Really finish? Tap again');
        ctx.later(() => { sure = false; if (!over) endBtn.textContent = endText; }, 4000);
    } });
    stage.append(el('div', { class: 'sc' }, [
        el('div', { class: 'sc-top' }, [el('div', { class: 'sc-meter', role: 'img', 'aria-label': t('লক্ষ্য ' + digits(d.full) + ' পয়েন্ট', 'Target ' + d.full + ' points') }, [bar, el('b', { style: 'left:' + Math.round(d.full / d.total * 100) + '%' })]), count]),
        shown, grid, el('div', { class: 'sc-acts' }, [clearBtn, sendBtn]), list, short ? null : endBtn,
    ]));

    function draw() {
        boxes.forEach((b, i) => { b.classList.toggle('is-on', path.includes(i)); b.classList.toggle('is-at', keyboard && i === at); });
        const pts = path.map((i) => (i % N + .5) + ',' + (Math.floor(i / N) + .5)).join(' ');
        lines.innerHTML = path.length > 1 ? `<polyline points="${pts}" fill="none" stroke="#F08D90" stroke-width=".16" stroke-linecap="round" stroke-linejoin="round"/>` : '';
        shown.classList.remove('is-good');
        shown.textContent = path.map((i) => cells[i]).join('');
        clearBtn.disabled = sendBtn.disabled = over || !path.length;
    }
    function drawList(missed) {
        const rows = [...found.keys()].map((w) => el('li', { class: w === last ? 'is-new hp-arc-pop' : '', text: w }));
        more.forEach((w) => rows.push(el('li', { class: 'is-extra' + (w === last ? ' hp-arc-pop' : ''), text: w, title: t('বাড়তি শব্দ', 'Extra word') })));
        if (missed) missed.filter((w) => !found.has(w)).forEach((w) => rows.push(el('li', { class: 'is-missed', text: w })));
        list.replaceChildren(...rows);
        ctx.score(score());
        bar.style.transform = 'scaleX(' + Math.min(1, score() / d.total) + ')';
        count.textContent = (short ? digits(Math.max(0, left)) + t(' সে. · ', ' s · ') : '') + digits(found.size) + ' / ' + digits(d.count) + t(' শব্দ', ' words') + (more.size ? t(' · বাড়তি ', ' · extra ') + digits(more.size) : '');
    }
    function push(i) {
        if (path.includes(i)) { if (path.length > 1 && path[path.length - 2] === i) { path.pop(); ctx.sound('tap'); draw(); } return; }
        if (path.length && !near(path[path.length - 1], i)) return;
        path.push(i);
        ctx.sound('tap'); ctx.haptic(6);
        draw();
    }
    function nope(text) {
        ctx.sound('bad'); ctx.haptic(35); ctx.toast(text);
        grid.classList.remove('hp-arc-shake'); void grid.offsetWidth; grid.classList.add('hp-arc-shake');
        path = []; ctx.later(draw, 300);
    }
    function submit() {
        if (over || !path.length) return;
        const word = path.map((i) => cells[i]).join('');
        if (path.length < d.min) return nope(t('অন্তত ' + digits(d.min) + ' অক্ষরের শব্দ চাই', 'At least ' + d.min + ' letters'));
        if (found.has(word) || more.has(word)) return nope(t('এটা আগেই পেয়েছেন', 'Already found'));
        if (!sums.has(sum(word))) {
            // D500: a word the list does not have is not "wrong": no buzz, no shake, nothing lost; the player may ask for it
            if (!extras.has(sum(word))) { ctx.refused(word); ctx.sound('tap'); ctx.toast(t('"' + word + '" আমাদের তালিকায় নেই · নিচে "যোগ করতে বলুন"', '"' + word + '" is not in our list · ask us to add it below')); path = []; ctx.later(draw, 300); return; }
            // a real word the grid does not ask for (a verb form, a rare word): full points for its length, outside the count
            const before = score();
            more.add(word); last = word;
            shown.classList.add('is-good');
            ctx.sound('good'); ctx.haptic(15);
            if (before < d.full && score() >= d.full) ctx.toast(t('লক্ষ্য পূরণ! আরও শব্দ আছে', 'Target reached! There are more'), 'is-good');
            else ctx.toast(t('বাড়তি শব্দ · +' + digits(points(path.length)), 'Extra word · +' + points(path.length)), 'is-good');
            if (full) allFound(true);
            ctx.announce(word + t(', বাড়তি শব্দ', ', extra word'));
            path = [];
            ctx.later(draw, 420);
            save(); drawList();
            return;
        }
        const p = points(path.length), before = score();
        found.set(word, p); last = word;
        const rest = d.count - found.size, s = before + p;
        path.forEach((i) => { boxes[i].classList.add('is-good'); if (!ctx.reduced) { boxes[i].classList.remove('hp-arc-pop'); void boxes[i].offsetWidth; boxes[i].classList.add('hp-arc-pop'); } });
        ctx.later(() => boxes.forEach((b) => b.classList.remove('is-good')), 450);
        shown.classList.add('is-good');
        ctx.sound(p >= 7 ? 'win' : 'good'); ctx.haptic(p >= 7 ? [15, 30, 15] : 15);
        // only what is true: the target just reached, or how little is left
        if (before < d.full && s >= d.full) ctx.toast(t('লক্ষ্য পূরণ! আরও শব্দ আছে', 'Target reached! There are more'), 'is-good');
        else if (rest && rest <= 2) ctx.near(t('আর মাত্র ' + digits(rest) + 'টা শব্দ বাকি!', 'Only ' + rest + ' to go!'));
        else if (!saidNear && s < d.full && d.full - s <= 4) { saidNear = true; ctx.near(t('লক্ষ্য থেকে আর ' + digits(d.full - s) + ' পয়েন্ট!', 'Only ' + (d.full - s) + ' points from the target!')); }
        else ctx.toast('+' + digits(p), 'is-good');
        ctx.announce(word + ', +' + digits(p));
        path = [];
        ctx.later(draw, 420);
        save(); drawList();
        if (!rest) allFound();
    }
    /* D506 (re-test C): the last list word does not shut the grid: the player may still know a বাড়তি শব্দ. The quiet
       link becomes a red "ফল দেখুন" button (one tap), and a grid left alone for twenty seconds closes by itself. */
    function allFound(again) {
        full = true; const mine = ++idle;
        endBtn.className = 'hp-arc-k is-red sc-end'; endBtn.textContent = t('ফল দেখুন', 'See the result');
        if (!again) ctx.later(() => { if (!over) ctx.toast(t('সব শব্দ পেয়েছেন! বাড়তি শব্দ জানলে টানুন', 'Every word found! Know an extra one? Drag it'), 'is-good'); }, 900);
        ctx.later(() => { if (mine === idle) end(); }, short ? 700 : 20000);
    }
    function end() {
        if (over) return;
        over = true; path = []; draw();
        endBtn.disabled = true;
        let missed = null;
        try { missed = d.words ? JSON.parse(new TextDecoder().decode(Uint8Array.from(atob(d.words), (c) => c.charCodeAt(0)))) : null; } catch (e) { missed = null; }
        drawList(missed);
        if (keep) ctx.store.set('day', null);
        const s = score(), all = found.size === d.count, won = s >= d.full, rest = d.count - found.size;
        endBtn.className = 'hp-arc-link sc-end'; endBtn.textContent = endText;
        ctx.finish({
            score: score(), won, quality: Math.min(1, s / d.full), stars: all ? 3 : won && found.size >= d.count * .8 ? 2 : won ? 1 : 0, detail: { words: found.size, of: d.count, extra: more.size },
            title: all ? t('সব ক\'টা শব্দ!', 'Every word!') : won ? t('লক্ষ্য পূরণ!', 'Target reached!') : ctx.mode === 'path' ? t('এই ছক এই পর্যন্ত', 'That is it for this grid') : t('আজ এই পর্যন্ত', 'That is it for now'),
            text: t(digits(d.count) + 'টার মধ্যে ' + digits(found.size) + 'টা শব্দ পেয়েছেন', 'You found ' + found.size + ' of ' + d.count + ' words')
                + (more.size ? t(', সঙ্গে ' + digits(more.size) + 'টা বাড়তি', ', and ' + more.size + ' extra') : '')
                + (won ? (rest ? t(' · আর ' + digits(rest) + 'টা পেলে তিন তারা', ' · ' + rest + ' more for three stars') : '') : t(' · লক্ষ্য থেকে ' + digits(d.full - s) + ' পয়েন্ট দূরে', ' · ' + (d.full - s) + ' points short of the target')),
            share: t(digits(d.count) + 'টার মধ্যে ' + digits(found.size) + 'টা শব্দ', found.size + ' of ' + d.count + ' words'),
            card: t(digits(found.size) + 'টা শব্দ পেয়েছি', found.size + ' words found'),
        });
    }

    // finger or mouse: a drag through cells is a word, lifted to send; a tap adds one cell
    let keyboard = false;
    const cellAt = (e, strict) => {
        const r = grid.getBoundingClientRect(), x = (e.clientX - r.left) / r.width * N, y = (e.clientY - r.top) / r.height * N;
        if (x < 0 || y < 0 || x >= N || y >= N) return -1;
        // while dragging, a cell counts only near its middle: a cornerwise move does not catch the cells beside it
        if (strict && Math.hypot(x % 1 - .5, y % 1 - .5) > .36) return -1;
        return Math.floor(y) * N + Math.floor(x);
    };
    ctx.on(grid, 'pointerdown', (e) => {
        if (over) return;
        const i = cellAt(e, false);
        if (i < 0) return;
        e.preventDefault();
        ctx.start(); keyboard = false;
        try { grid.setPointerCapture(e.pointerId); } catch (x) { /* fine */ }
        drag = { from: i, moved: false };
    });
    ctx.on(grid, 'pointermove', (e) => {
        if (!drag || over) return;
        const i = cellAt(e, true);
        if (i < 0 || (!drag.moved && i === drag.from)) return;
        if (!drag.moved) { drag.moved = true; if (path[path.length - 1] !== drag.from) { path = []; push(drag.from); } }
        if (i !== path[path.length - 1]) push(i);
    });
    const up = () => {
        if (!drag) return;
        const { from, moved } = drag;
        drag = null;
        if (over) return;
        if (moved) { if (path.length > 1) submit(); else { path = []; draw(); } return; }
        if (path.length && path[path.length - 1] === from) { path.pop(); draw(); return; }      // a tap on the last cell takes it back
        if (path.length && !path.includes(from) && !near(path[path.length - 1], from)) path = [];     // a tap far away starts again
        push(from);
    };
    ctx.on(grid, 'pointerup', up);
    ctx.on(grid, 'pointercancel', () => { drag = null; path = []; draw(); });
    ctx.on(grid, 'click', (e) => e.preventDefault());
    const move = (dx, dy) => { keyboard = true; const x = Math.min(N - 1, Math.max(0, at % N + dx)), y = Math.min(N - 1, Math.max(0, Math.floor(at / N) + dy)); at = y * N + x; boxes[at].focus({ preventScroll: true }); draw(); };
    ctx.keys({
        ArrowLeft: () => move(-1, 0), ArrowRight: () => move(1, 0), ArrowUp: () => move(0, -1), ArrowDown: () => move(0, 1),
        ' ': () => { if (over) return; keyboard = true; ctx.start(); push(at); },
        Enter: () => submit(), Backspace: () => { path.pop(); draw(); }, Escape: () => { path = []; draw(); },
    });

    if (short) ctx.timer(60, (s) => { left = s; drawList(); }, () => end());
    draw(); drawList();
    if (ctx.played() && !short) ctx.toast(t('আজকের ছক হয়ে গেছে। এটা অনুশীলন।', 'Today\'s grid is done. This is practice.'));
    return { redraw: () => drawList() };
};

hpArcade.mount('shobdo-chhok', {
    init: (stage, ctx) => play(stage, ctx, false),
    short: (stage, ctx) => play(stage, ctx, true),
});
