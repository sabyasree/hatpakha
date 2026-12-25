/* D494: গোলকধাঁধা (Maze): a new maze every day from the day's seed, the same for everyone. Swipe (or use the arrows):
   the marker runs along the passage, round its bends, and stops at the next fork or dead end, so every swipe is a choice.
   The maze is carved as a spanning tree (every square can be reached), a few walls are then opened to make loops, and
   the shortest way out is measured by a breadth-first search before the maze is shown: that count is the target. */

const play = (stage, ctx, short) => {
    const { t, el, digits } = ctx;
    const LV = { sohoj: [7, 9, 0, false], majhari: [10, 13, 6, false], kothin: [13, 17, 12, true] };
    const [W, H, loops, locked] = short ? LV.sohoj : LV[ctx.level] || LV.sohoj;
    const R = ctx.rng();
    const DX = [0, 1, 0, -1], DY = [-1, 0, 1, 0];          // up, right, down, left
    const N = W * H, open = new Uint8Array(N);              // bit d set: the way in direction d is open
    const to = (c, d) => { const x = c % W + DX[d], y = Math.floor(c / W) + DY[d]; return x < 0 || y < 0 || x >= W || y >= H ? -1 : y * W + x; };
    const cut = (c, d) => { open[c] |= 1 << d; open[to(c, d)] |= 1 << ((d + 2) % 4); };

    // carve: a depth-first walk that reaches every square once
    const seen = new Uint8Array(N), stack = [0];
    seen[0] = 1;
    while (stack.length) {
        const c = stack[stack.length - 1];
        const ways = [0, 1, 2, 3].filter((d) => to(c, d) >= 0 && !seen[to(c, d)]);
        if (!ways.length) { stack.pop(); continue; }
        const d = R.pick(ways);
        cut(c, d); seen[to(c, d)] = 1; stack.push(to(c, d));
    }
    for (let i = 0; i < loops; i++) { const c = R.int(N), d = R.int(4); if (to(c, d) >= 0) cut(c, d); }
    const dist = (from) => { const out = new Int16Array(N).fill(-1), q = [from]; out[from] = 0; for (let i = 0; i < q.length; i++) for (let d = 0; d < 4; d++) if (open[q[i]] & (1 << d)) { const nx = to(q[i], d); if (out[nx] < 0) { out[nx] = out[q[i]] + 1; q.push(nx); } } return out; };
    const START = 0, EXIT = N - 1, fromStart = dist(START);
    // the key (hard level) lies in a dead end well away from the door and the start
    let KEY = -1;
    if (locked) {
        const fromExit = dist(EXIT);
        const ends = [...Array(N).keys()].filter((c) => c !== START && c !== EXIT && [1, 2, 4, 8].includes(open[c]) && fromStart[c] > (W + H) / 2 && fromExit[c] > (W + H) / 2);
        KEY = ends.length ? R.pick(ends) : W - 1;
    }
    const shortest = KEY >= 0 ? fromStart[KEY] + dist(KEY)[EXIT] : fromStart[EXIT];

    ctx.css(`
        .gd { display: grid; gap: .5rem; margin-inline: auto; width: min(100%, calc(62vh * var(--w) / var(--h)), 26rem); }
        .gd-top { display: flex; justify-content: space-between; gap: .5rem; font-weight: 700; }
        .gd-top b { font-family: var(--font-display); font-size: 1.3rem; font-variant-numeric: tabular-nums; color: var(--color-peach); }
        .gd svg { display: block; width: 100%; height: auto; border-radius: .6rem; background: rgba(255,255,255,.06); touch-action: none; }
        .gd-me { transition: transform .14s ease-out; }
        .gd-keys { display: grid; grid-template-columns: repeat(4, 1fr); gap: .4rem; }
        .gd-keys .hp-arc-k { min-height: 52px; font-size: 1.5rem; }
        .gd-pulse { animation: hp-arc-pop .8s ease-in-out infinite alternate; transform-box: fill-box; transform-origin: center; }
        @media (prefers-reduced-motion: reduce) { .gd-me { transition: none; } .gd-pulse { animation: none; } }
    `);

    const S = 10, at = (c) => [(c % W) * S + S / 2, Math.floor(c / W) * S + S / 2];
    let walls = `M0 0H${W * S}M0 0V${H * S}`;
    for (let c = 0; c < N; c++) {
        const x = (c % W) * S, y = Math.floor(c / W) * S;
        if (!(open[c] & 2)) walls += `M${x + S} ${y}v${S}`;
        if (!(open[c] & 4)) walls += `M${x} ${y + S}h${S}`;
    }
    const sv = (tag, attrs, kids) => el(tag, { svg: true, ...attrs }, kids);
    const trail = sv('polyline', { fill: 'none', stroke: 'var(--color-peach)', 'stroke-width': 2.2, 'stroke-linecap': 'round', 'stroke-linejoin': 'round', opacity: .9 });
    const me = sv('g', { class: 'gd-me' }, [sv('circle', { r: 3.4, fill: 'var(--color-red)', stroke: '#fff', 'stroke-width': 1.2 })]);
    const [ex, ey] = at(EXIT);
    const door = sv('g', { transform: `translate(${ex} ${ey})` }, [sv('rect', { x: -3.6, y: -3.6, width: 7.2, height: 7.2, rx: 1.4, fill: locked ? 'var(--color-navy)' : 'var(--color-sky-light)', stroke: 'var(--color-sky-light)', 'stroke-width': 1 }), sv('path', { d: 'M-1.6-.4 0 1.6 1.9-1.8', fill: 'none', stroke: 'var(--color-navy)', 'stroke-width': 1.3, 'stroke-linecap': 'round' })]);
    const key = KEY >= 0 ? sv('g', { transform: `translate(${at(KEY)[0]} ${at(KEY)[1]})` }, [sv('path', { class: 'gd-pulse', d: 'M0-3.4 1 -1 3.4 0 1 1 0 3.4-1 1-3.4 0-1-1Z', fill: 'var(--color-peach)' })]) : null;
    const svg = sv('svg', { viewBox: `-1 -1 ${W * S + 2} ${H * S + 2}`, role: 'img', tabindex: '0', 'aria-label': t('গোলকধাঁধা: তীর-চিহ্নের বোতামে চলুন। শুরু উপরে বাঁয়ে, দরজা নিচে ডাইনে।', 'A maze: move with the arrow keys. You start top-left; the door is bottom-right.') }, [
        trail, sv('path', { d: walls, fill: 'none', stroke: 'var(--color-paper)', 'stroke-width': 1.3, 'stroke-linecap': 'round' }), door, key, me,
    ]);
    const stepsB = el('b');
    const NAME = [t('উপরে', 'Up'), t('ডাইনে', 'Right'), t('নিচে', 'Down'), t('বাঁয়ে', 'Left')];
    const pad = el('div', { class: 'gd-keys' }, [3, 0, 2, 1].map((d) => el('button', { type: 'button', class: 'hp-arc-k', 'aria-label': NAME[d], text: '↑→↓←'[d], onclick: () => go(d) })));
    stage.append(el('div', { class: 'gd', style: `--w: ${W}; --h: ${H}` }, [
        el('p', { class: 'gd-top' }, [el('span', {}, [t('ধাপ ', 'Steps '), stepsB]), el('span', { text: t('সবচেয়ে ছোট পথ: ' + digits(shortest), 'Shortest way: ' + shortest) })]),
        svg, pad,
    ]));

    let pos = START, steps = 0, hasKey = !locked, over = false, path = [START];
    const done = ctx.played();
    const draw = () => {
        const [x, y] = at(pos);
        me.style.transform = `translate(${x}px, ${y}px)`;
        trail.setAttribute('points', path.map((c) => at(c).join(',')).join(' '));
        stepsB.textContent = digits(steps);
        ctx.score(steps);
    };

    function go(d) {
        if (over) return false;
        if (!(open[pos] & (1 << d))) { ctx.sound('bad'); ctx.haptic(20); svg.classList.remove('hp-arc-shake'); void svg.offsetWidth; svg.classList.add('hp-arc-shake'); return true; }
        ctx.start();
        // run along the passage, round its bends, to the next fork, dead end, the key or the door
        for (;;) {
            pos = to(pos, d); steps++;
            if (path[path.length - 2] === pos) path.pop(); else path.push(pos);
            if (pos === KEY && !hasKey) { hasKey = true; key.remove(); door.firstChild.setAttribute('fill', 'var(--color-sky-light)'); ctx.sound('good'); ctx.haptic([15, 30, 15]); ctx.toast(t('চাবি পেয়েছেন! এবার দরজায় চলুন', 'You have the key! Now for the door'), 'is-good'); break; }
            if (pos === EXIT) break;
            const ways = [0, 1, 2, 3].filter((k) => open[pos] & (1 << k) && k !== (d + 2) % 4);
            if (ways.length !== 1) break;
            d = ways[0];
        }
        ctx.sound('tap'); ctx.haptic(8);
        draw();
        if (pos === EXIT) {
            if (!hasKey) { ctx.near(t('দরজা বন্ধ! আগে চাবিটা আনুন', 'The door is locked! Fetch the key first')); return true; }
            over = true;
            const extra = steps - shortest, score = Math.max(20, Math.round(100 * shortest / steps));
            ctx.later(() => ctx.finish({
                score, won: true, quality: score / 100, stars: extra <= 0 ? 3 : steps <= shortest * 1.25 ? 2 : 1,
                detail: { steps, shortest },
                title: extra <= 0 ? t('একেবারে সোজা পথে!', 'Straight through!') : t('বেরিয়ে এলেন!', 'You are out!'),
                text: extra <= 0 ? t('সবচেয়ে ছোট পথেই বেরিয়েছেন: ' + digits(steps) + ' ধাপ।', 'You took the shortest way: ' + steps + ' steps.') : t(digits(steps) + ' ধাপে বেরিয়েছেন; সবচেয়ে ছোট পথ ' + digits(shortest) + ' ধাপের' + (extra <= 6 ? ': মাত্র ' + digits(extra) + ' ধাপ বেশি!' : '।'), 'Out in ' + steps + ' steps; the shortest way is ' + shortest + (extra <= 6 ? ': only ' + extra + ' more!' : '.')),
                share: t('গোলকধাঁধা থেকে ' + digits(steps) + ' ধাপে বেরোলাম (সবচেয়ে ছোট পথ ' + digits(shortest) + ')', 'Out of the maze in ' + steps + ' steps (shortest ' + shortest + ')'),
            }), 350);
        } else ctx.announce(t(digits(steps) + ' ধাপ', steps + ' steps'));
        return true;
    }

    let down = null;
    ctx.on(svg, 'pointerdown', (e) => { down = [e.clientX, e.clientY]; try { svg.setPointerCapture(e.pointerId); } catch (x) { /* fine */ } });
    ctx.on(svg, 'pointerup', (e) => {
        if (!down) return;
        let dx = e.clientX - down[0], dy = e.clientY - down[1];
        if (Math.hypot(dx, dy) < 14) {            // a tap: towards the tapped side of the marker
            const r = svg.getBoundingClientRect(), [mx, my] = at(pos);
            dx = e.clientX - (r.left + (mx + 1) / (W * S + 2) * r.width); dy = e.clientY - (r.top + (my + 1) / (H * S + 2) * r.height);
        }
        down = null;
        go(Math.abs(dx) > Math.abs(dy) ? (dx > 0 ? 1 : 3) : dy > 0 ? 2 : 0);
    });
    ctx.keys({ ArrowUp: () => go(0), ArrowRight: () => go(1), ArrowDown: () => go(2), ArrowLeft: () => go(3), w: () => go(0), d: () => go(1), s: () => go(2), a: () => go(3) });
    draw();
    if (done) ctx.toast(t('আজকের এই ধাঁধা হয়ে গেছে: ' + digits(done.score) + '। এটা অনুশীলন।', 'Today\'s maze is done: ' + done.score + '. This is practice.'));
    return { redraw: draw };
};

hpArcade.mount('golokdhadha', { init: (stage, ctx) => play(stage, ctx, false), short: (stage, ctx) => play(stage, ctx, true) });
