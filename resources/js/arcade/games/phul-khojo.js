/* D494: ফুল খোঁজো (Find the Flowers): flowers hide under the garden's tiles. A dug tile shows how many of the tiles
   around it hide a flower; from those numbers work out where the flowers are, and dig everything else.
   The flowers are planted at the first tap, never under it or beside it, and the file then plays the garden itself
   with plain reasoning (one number, two numbers compared, the count of flowers left): a garden is kept only when it
   can be finished that way, so no garden ever needs a guess. */

const play = (stage, ctx, short) => {
    const { t, el, digits } = ctx;
    const LV = { sohoj: [6, 7, 6, 3, 90], majhari: [7, 8, 10, 2, 150], kothin: [7, 10, 16, 2, 240] };      // hard: one slip forgiven (a 7-wide bed on a phone has fingertip-sized cells)
    const [W, H, want, hearts, target] = short ? [6, 6, 5, 3, 60] : LV[ctx.level] || LV.sohoj;
    const N = W * H, R = ctx.mode === 'path' ? ctx.rng() : ctx.random();
    const around = [...Array(N).keys()].map((c) => { const x = c % W, y = Math.floor(c / W), out = []; for (let dy = -1; dy <= 1; dy++) for (let dx = -1; dx <= 1; dx++) if ((dx || dy) && x + dx >= 0 && x + dx < W && y + dy >= 0 && y + dy < H) out.push((y + dy) * W + x + dx); return out; });

    ctx.css(`
        .pk { display: grid; gap: .6rem; margin-inline: auto; width: min(100%, calc(60vh * var(--w) / var(--h)), 26rem); }
        .pk-top { display: flex; align-items: center; justify-content: space-between; gap: .4rem; font-weight: 700; font-variant-numeric: tabular-nums; }
        .pk-top b { font-family: var(--font-display); font-size: 1.3rem; }
        .pk-hearts { letter-spacing: .1rem; color: var(--color-pink); }
        .pk-bed { display: grid; grid-template-columns: repeat(var(--w), 1fr); gap: 3px; border: 3px solid var(--color-peach-deep); border-radius: .9rem; background: var(--color-peach-deep); padding: 3px; touch-action: manipulation; }
        @media (max-width: 430px) { .pk-bed.is-7 { margin-inline: -.55rem; gap: 2px; padding: 2px; border-width: 2px; } }
        .pk-c { position: relative; display: flex; min-width: 0; aspect-ratio: 1; align-items: center; justify-content: center; border-radius: .45rem; background: var(--color-peach); box-shadow: inset 0 -4px 0 rgba(19,33,44,.18), inset 0 2px 0 rgba(255,255,255,.4); font-family: var(--font-display); font-size: 1.35rem; font-weight: 800; line-height: 1; color: var(--color-navy); }
        .pk-c:focus-visible { outline: 3px solid #fff; outline-offset: -3px; z-index: 1; }
        .pk-c.is-open { background: var(--color-navy); box-shadow: none; color: var(--color-paper); animation: hp-arc-pop .18s ease-out; }
        .pk-c.is-n1 { color: var(--color-sky-light); } .pk-c.is-n2 { color: var(--color-peach); } .pk-c.is-n3 { color: var(--color-pink); }
        .pk-c.is-mark { background: var(--color-peach-light); }
        .pk-c.is-mark::after { content: ''; position: absolute; left: 44%; top: 20%; width: 9%; height: 62%; border-radius: 2px; background: var(--color-navy); }
        .pk-c.is-mark::before { content: ''; position: absolute; z-index: 1; left: 50%; top: 18%; border: solid transparent; border-width: .42em 0 .42em .62em; border-left-color: var(--color-red); font-size: .9rem; }
        .pk-c svg { width: 78%; height: 78%; }
        .pk-c.is-flower { background: var(--color-sky-tint); box-shadow: none; }
        .pk-c.is-flower svg { animation: hp-arc-pop .35s ease-out both; }
        .pk-c.is-hurt { background: var(--color-red); box-shadow: none; }
        .pk-modes { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; }
        .pk-modes .hp-arc-k { min-height: 50px; font-size: 1rem; }
        .pk-say { min-height: 2.6rem; text-align: center; color: var(--color-peach-light); }
        /* D509: a small phone. The bed of ten rows runs to the stage's edges (tiles of 40px), the two buttons are lower,
           and on the shortest screens its line is kept for screen readers only (the tiles and the hearts say the same). */
        @media (max-width: 380px) and (max-height: 760px) { .pk { gap: .3rem; } .pk-modes .hp-arc-k { min-height: 44px; } .pk-say { min-height: 1.3rem; font-size: .85rem; line-height: 1.3; } }
        @media (max-width: 380px) and (max-height: 680px) { .pk-bed.is-7 { margin-inline: -.75rem; border-width: 0; padding: 0; border-radius: .5rem; } .pk.is-tall .pk-say { position: absolute; width: 1px; height: 1px; min-height: 0; overflow: hidden; clip-path: inset(50%); white-space: nowrap; } .pk-modes .hp-arc-k { min-height: 42px; } }
        @media (prefers-reduced-motion: reduce) { .pk-c.is-open, .pk-c.is-flower svg { animation: none; } }
    `);

    let flower = null, count = 0, num = null;
    const open = new Uint8Array(N), mark = new Uint8Array(N), hurt = new Uint8Array(N);
    let lives = hearts, mode = 0, over = false, secs = 0, flowers = want;

    /* can plain reasoning finish this garden from the first dug tile? */
    const solvable = (fl, nm, start) => {
        const known = new Int8Array(N);                       // 0 unknown, 1 dug, 2 known flower
        const dig = (c) => { const q = [c]; while (q.length) { const x = q.pop(); if (known[x]) continue; known[x] = 1; if (!nm[x]) q.push(...around[x]); } };
        dig(start);
        for (let again = true; again;) {
            again = false;
            const facts = [];
            for (let c = 0; c < N; c++) if (known[c] === 1 && nm[c]) {
                const un = around[c].filter((x) => !known[x]);
                if (!un.length) continue;
                const need = nm[c] - around[c].filter((x) => known[x] === 2).length;
                if (need === 0) { un.forEach(dig); again = true; } else if (need === un.length) { un.forEach((x) => { known[x] = 2; }); again = true; } else facts.push([un, need]);
            }
            if (again) continue;
            for (const [a, na] of facts) for (const [b, nb] of facts) {
                if (a.length >= b.length || !a.every((x) => b.includes(x))) continue;
                const rest = b.filter((x) => !a.includes(x) && !known[x]);
                if (!rest.length) continue;
                if (nb - na === 0) { rest.forEach(dig); again = true; } else if (nb - na === rest.length) { rest.forEach((x) => { known[x] = 2; }); again = true; }
            }
            if (again) continue;
            const un = [...Array(N).keys()].filter((x) => !known[x]), left = fl.reduce((s, f, x) => s + (f && known[x] !== 2 ? 1 : 0), 0);
            if (un.length && left === 0) { un.forEach(dig); again = true; } else if (un.length && left === un.length) { un.forEach((x) => { known[x] = 2; }); again = true; }
        }
        return known.every((k, x) => k === (fl[x] ? 2 : 1) || (fl[x] && !k));
    };
    const plant = (start) => {
        const keep = new Set([start, ...around[start]]), spots = [...Array(N).keys()].filter((c) => !keep.has(c));
        for (let tries = 0; ; tries++) {
            // after many failed tries plant one flower fewer: a garden always comes, and always one that needs no guess
            if (tries && tries % 300 === 0) flowers--;
            const fl = new Uint8Array(N);
            R.shuffle(spots).slice(0, flowers).forEach((c) => { fl[c] = 1; });
            const nm = Uint8Array.from(around, (list) => list.reduce((s, x) => s + fl[x], 0));
            if (solvable(fl, nm, start)) { flower = fl; num = nm; count = flowers; return; }
        }
    };

    const SV = (tag, attrs, kids) => el(tag, { svg: true, ...attrs }, kids);
    const bloom = () => SV('svg', { viewBox: '-12 -12 24 24', 'aria-hidden': 'true' }, [...[0, 72, 144, 216, 288].map((a) => SV('ellipse', { cx: 0, cy: -6, rx: 4, ry: 5.4, fill: 'var(--color-pink)', stroke: 'var(--color-navy)', 'stroke-width': 1, transform: `rotate(${a})` })), SV('circle', { r: 3.3, fill: 'var(--color-red)', stroke: 'var(--color-navy)', 'stroke-width': 1 })]);

    const heartsB = el('b', { class: 'pk-hearts' }), leftB = el('b'), timeB = el('b');
    const bed = el('div', { class: 'pk-bed is-' + W, role: 'grid', 'aria-label': t('বাগান', 'The garden') });
    const cells = [...Array(N).keys()].map((c) => { const b = el('button', { type: 'button', class: 'pk-c' }); b.dataset.c = c; return b; });
    bed.append(...cells);
    const bDig = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('⛏ খুঁড়ি', '⛏ Dig'), onclick: () => { mode = 0; draw(); } });
    const bMark = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('⚑ ফুল আছে', '⚑ A flower here'), onclick: () => { mode = 1; draw(); } });
    const say = el('p', { class: 'pk-say', 'aria-live': 'polite', text: t('যে কোনো ঘরে টোকা দিন: প্রথম টোকায় কখনও ফুল পড়ে না।', 'Tap any tile: the first tap never lands on a flower.') });
    stage.append(el('div', { class: 'pk' + (H > 8 ? ' is-tall' : ''), style: `--w: ${W}; --h: ${H}` }, [
        el('p', { class: 'pk-top' }, [el('span', {}, [t('ফুল বাকি ', 'Flowers left '), leftB]), heartsB, el('span', {}, [timeB])]),
        bed, el('div', { class: 'pk-modes' }, [bDig, bMark]), say,
    ]));

    const safeLeft = () => { let n = 0; for (let c = 0; c < N; c++) if (!open[c] && !(flower && flower[c])) n++; return flower ? n : N; };
    function draw() {
        cells.forEach((b, c) => {
            const f = flower && flower[c], shown = hurt[c] || (over && f);
            b.className = 'pk-c' + (open[c] ? ' is-open' + (num[c] && num[c] < 4 ? ' is-n' + num[c] : '') : shown ? (hurt[c] ? ' is-flower is-hurt' : ' is-flower') : mark[c] ? ' is-mark' : '');
            const text = open[c] && num[c] ? digits(num[c]) : '';
            if (shown) { if (!b.firstChild || b.firstChild.nodeType !== 1) b.replaceChildren(bloom()); } else if (b.textContent !== text || b.firstElementChild) b.textContent = text;
            const where = t('সারি ' + digits(Math.floor(c / W) + 1) + ', ঘর ' + digits(c % W + 1), 'Row ' + (Math.floor(c / W) + 1) + ', tile ' + (c % W + 1));
            b.setAttribute('aria-label', where + ': ' + (open[c] ? (num[c] ? t('পাশে ' + digits(num[c]) + 'টা ফুল', num[c] + ' flowers around') : t('খোঁড়া, পাশে ফুল নেই', 'dug, no flowers around')) : shown ? t('ফুল', 'a flower') : mark[c] ? t('ফুলের নিশান', 'marked as a flower') : t('ঢাকা', 'covered')));
        });
        heartsB.textContent = '♥'.repeat(lives) + '♡'.repeat(hearts - lives);
        heartsB.setAttribute('aria-label', t(digits(lives) + ' বার ভুল মাফ', lives + ' slips allowed'));
        leftB.textContent = digits((flower ? count : want) - mark.reduce((s, m) => s + m, 0) - hurt.reduce((s, m) => s + m, 0));
        timeB.textContent = digits(Math.floor(secs / 60) + ':' + String(secs % 60).padStart(2, '0'));
        bDig.setAttribute('aria-pressed', String(mode === 0)); bMark.setAttribute('aria-pressed', String(mode === 1));
    }

    const digAt = (c) => { const q = [c]; let n = 0; while (q.length) { const x = q.pop(); if (open[x] || flower[x]) continue; open[x] = 1; mark[x] = 0; n++; if (!num[x]) q.push(...around[x]); } return n; };
    function step(c) {                                         // dig one tile: true when it was safe
        if (flower[c]) {
            hurt[c] = 1; mark[c] = 0; lives--;
            ctx.sound('bad'); ctx.haptic([40, 40, 40]);
            say.textContent = lives > 0 ? t('ইস, একটা ফুল মাড়িয়ে ফেললেন! আর ' + digits(lives) + ' বার ভুল মাফ।', 'Oh no, you stepped on a flower! ' + lives + ' more slips allowed.') : t('ফুলটা মাড়িয়ে গেল…', 'The flower is trampled…');
            return false;
        }
        const n = digAt(c);
        if (n > 3) { ctx.sound('pop'); ctx.haptic(15); } else ctx.sound('tap');
        return true;
    }

    function tap(c, alt) {
        if (over) return;
        const firstTap = !flower;
        if (firstTap) { plant(c); ctx.start(); say.textContent = t('সংখ্যা বলে দেয়, পাশের আট ঘরে ক\'টা ফুল লুকিয়ে। নিশ্চিত হলে "ফুল আছে" বেছে নিশান দিন।', 'A number tells how many of the eight tiles around it hide a flower. When you are sure, choose "A flower here" and mark it.'); }
        if (hurt[c]) return;
        if (open[c]) {
            // a dug number whose flowers are all marked: dig the rest around it in one tap
            const un = around[c].filter((x) => !open[x] && !mark[x] && !hurt[x]);
            if (!num[c] || !un.length || around[c].filter((x) => mark[x] || hurt[x]).length !== num[c]) return;
            for (const x of un) if (!step(x) && lives <= 0) break;
        } else if ((alt || mode === 1) && !firstTap) { mark[c] ^= 1; ctx.sound('tap'); ctx.haptic(8); } else if (mark[c]) { ctx.toast(t('এখানে নিশান দেওয়া: আগে নিশান তুলুন', 'This tile is marked: unmark it first')); return; } else step(c);
        const left = safeLeft();
        ctx.score(digits(N - count - left) + '/' + digits(N - count));
        if (lives <= 0) return end(false);
        if (left === 0) return end(true);
        draw();
        if (left <= 3 && !alt && mode === 0 && !flower[c]) ctx.near(t('আর ' + digits(left) + 'টা ঘর!', left + ' tiles to go!'));
    }

    function end(won) {
        over = true;
        draw();
        const clean = lives === hearts, total = N - count, dug = total - safeLeft();
        const score = won ? 100 + lives * 30 + Math.max(0, target - secs) : Math.round(60 * dug / total);
        ctx.later(() => ctx.finish({
            score, won, quality: won ? (clean ? 1 : .7) : .3 * dug / total, stars: won ? (clean ? (secs <= target ? 3 : 2) : 1) : 0,
            detail: { secs, flowers: count, slips: hearts - lives },
            title: won ? (clean ? t('সব ফুল অক্ষত!', 'Every flower unharmed!') : t('বাগান সাফ!', 'The garden is cleared!')) : t('ফুল মাড়িয়ে গেল', 'The flowers got trampled'),
            text: won ? t(digits(count) + 'টা ফুল খুঁজে পেয়েছেন ' + digits(secs) + ' সেকেন্ডে' + (clean ? (secs <= target ? '।' : '; ' + digits(target) + ' সেকেন্ডের মধ্যে পারলে তিন তারা।') : '; একটাও না মাড়ালে আরও তারা।'), 'You found ' + count + ' flowers in ' + secs + ' seconds' + (clean ? (secs <= target ? '.' : '; under ' + target + ' seconds earns three stars.') : '; step on none for more stars.'))
                : t('বাকি ছিল ' + digits(total - dug) + 'টা ঘর। সংখ্যাগুলো মিলিয়ে আর এক বার?', 'There were ' + (total - dug) + ' tiles left. Check the numbers and try once more?'),
            share: won ? t(digits(count) + 'টা লুকোনো ফুল খুঁজে পেলাম ' + digits(secs) + ' সেকেন্ডে ✿', 'Found ' + count + ' hidden flowers in ' + secs + ' seconds ✿') : t('ফুল খুঁজছি ✿', 'Looking for flowers ✿'),
        }), won ? 900 : 700);
    }

    // a long press marks, whatever the mode
    let press = 0, pressed = false;
    ctx.on(bed, 'pointerdown', (e) => { const c = e.target.closest('.pk-c')?.dataset.c; pressed = false; clearTimeout(press); if (c !== undefined) press = ctx.later(() => { pressed = true; if (flower && !open[c]) tap(+c, true); else pressed = false; }, 450); });
    ['pointerup', 'pointerleave', 'pointercancel'].forEach((ev) => ctx.on(bed, ev, () => clearTimeout(press)));
    ctx.on(bed, 'contextmenu', (e) => e.preventDefault());
    ctx.on(bed, 'click', (e) => { const c = e.target.closest('.pk-c')?.dataset.c; if (c !== undefined && !pressed) tap(+c, false); pressed = false; });
    ctx.loop(() => { if (over || !flower) return; const s = ctx.elapsed(); if (s !== secs) { secs = s; timeB.textContent = digits(Math.floor(secs / 60) + ':' + String(secs % 60).padStart(2, '0')); } });
    const move = (dx, dy) => () => { const at = cells.indexOf(document.activeElement); if (at < 0) { cells[0].focus(); return; } const x = at % W + dx, y = Math.floor(at / W) + dy; if (x >= 0 && x < W && y >= 0 && y < H) cells[y * W + x].focus(); };
    ctx.keys({ ArrowLeft: move(-1, 0), ArrowRight: move(1, 0), ArrowUp: move(0, -1), ArrowDown: move(0, 1), f: () => { const at = cells.indexOf(document.activeElement); if (at < 0 || open[at]) return false; tap(at, true); } });
    draw();
    return { redraw: draw };
};

hpArcade.mount('phul-khojo', { init: (stage, ctx) => play(stage, ctx, false), short: (stage, ctx) => play(stage, ctx, true) });
