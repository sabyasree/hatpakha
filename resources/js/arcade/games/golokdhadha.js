/* D494: গোলকধাঁধা (Maze): a new maze every day from the day's seed, the same for everyone.
   Reworked after the play-test (a bare maze was a ten-second walk): now every unlit lamp in the maze must be lit before
   the door opens, so the game is choosing the ROUND: which lamp first, and which way back. The middle level adds a
   locked gate across a passage and its key; the hard level is played in the dark, by the light of your own lantern
   and of the lamps you have lit. Swipe (or use the arrows): the marker runs along the passage and stops at the next
   fork, dead end, lamp or key, so every swipe is a choice.
   The maze is carved as a spanning tree, a few walls are opened to make loops, and the shortest full round is found
   by a breadth-first search over (square, what has been lit) before the maze is shown: that count is exact. */

const LV = { sohoj: [8, 10, 3, 2, 0, 0], majhari: [10, 13, 7, 3, 1, 0], kothin: [11, 14, 10, 4, 1, 1] };      // wide, high, loops, lamps, gate, dark
const DX = [0, 1, 0, -1], DY = [-1, 0, 1, 0];          // up, right, down, left

/* A maze from chance R: { W, H, open, lamps, key, gate, shortest }. gate = [square, direction] or null. */
const make = (R, W, H, loops, lampCount, gated) => {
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
    const START = 0, EXIT = N - 1;
    const shut = (gate, c, d) => gate && ((gate[0] === c && gate[1] === d) || (to(c, d) === gate[0] && (d + 2) % 4 === gate[1]));
    const reach = (from, gate) => { const out = new Int16Array(N).fill(-1), q = [from]; out[from] = 0; for (let i = 0; i < q.length; i++) for (let d = 0; d < 4; d++) if (open[q[i]] & (1 << d) && !shut(gate, q[i], d)) { const nx = to(q[i], d); if (out[nx] < 0) { out[nx] = out[q[i]] + 1; q.push(nx); } } return out; };
    // lamps: dead ends first, well apart, away from the start
    const fromStart = reach(START, null), lamps = [];
    const ends = R.shuffle([...Array(N).keys()].filter((c) => c !== START && c !== EXIT && fromStart[c] > 3));
    for (const pass of [1, 0]) for (const c of ends) {
        if (lamps.length === lampCount) break;
        if (pass && ![1, 2, 4, 8].includes(open[c])) continue;
        if (lamps.includes(c) || lamps.some((l) => Math.abs(l % W - c % W) + Math.abs(Math.floor(l / W) - Math.floor(c / W)) < 4)) continue;
        lamps.push(c);
    }
    // the gate: a passage that, shut, cuts off the door or a lamp; its key lies on the start's side
    let gate = null, key = -1;
    for (let tries = 0; gated && tries < 80 && !gate; tries++) {
        const c = R.int(N), d = R.int(2) + 1;          // right or down
        if (!(open[c] & (1 << d))) continue;
        const side = reach(START, [c, d]), mine = [...side].filter((v) => v >= 0).length;
        if (mine < N * .25 || mine > N * .8 || ![EXIT, ...lamps].some((p) => side[p] < 0)) continue;
        const spots = [...Array(N).keys()].filter((p) => side[p] > 4 && p !== EXIT && !lamps.includes(p) && [1, 2, 4, 8].includes(open[p]));
        if (!spots.length) continue;
        gate = [c, d]; key = R.pick(spots);
    }
    if (gated && !gate) { const spots = [...Array(N).keys()].filter((p) => fromStart[p] > 4 && p !== EXIT && !lamps.includes(p)); key = R.pick(spots); }      // no good passage: the key opens the door itself
    // the shortest full round: breadth-first over (square, what is lit or held)
    const things = [...lamps, ...(key >= 0 ? [key] : [])], full = (1 << things.length) - 1, bitOf = new Map(things.map((c, i) => [c, 1 << i])), keyBit = key >= 0 ? 1 << lamps.length : 0;
    const dist = new Int32Array(N * (full + 1)).fill(-1), q = [START * (full + 1)];
    let shortest = -1;
    dist[q[0]] = 0;
    for (let i = 0; i < q.length && shortest < 0; i++) {
        const c = Math.floor(q[i] / (full + 1)), m = q[i] % (full + 1);
        for (let d = 0; d < 4; d++) {
            if (!(open[c] & (1 << d)) || (!(m & keyBit) && shut(gate, c, d))) continue;
            const nx = to(c, d), nm = m | (bitOf.get(nx) || 0), s = nx * (full + 1) + nm;
            if (dist[s] >= 0) continue;
            dist[s] = dist[q[i]] + 1;
            if (nx === EXIT && nm === full) { shortest = dist[s]; break; }
            q.push(s);
        }
    }
    return { W, H, open, lamps, key, gate, shortest, to, shut };
};

const play = (stage, ctx, short) => {
    const { t, el, digits } = ctx;
    const level = short || !(ctx.level in LV) ? 'sohoj' : ctx.level, path = ctx.mode === 'path';
    let [W, H, loops, lampCount, gated, dark] = LV[level], glow = 2.6;
    if (path) {
        // the পথ: a lamp more after stage 20 and after 40; every tenth stage is played in the dark (on the hard level: a smaller lantern)
        lampCount += (ctx.stage > 20 ? 1 : 0) + (ctx.stage > 40 ? 1 : 0);
        if (ctx.stage % 10 === 0) { if (dark) glow = 1.8; dark = 1; }
    }
    if (short) { W = 7; H = 8; }
    const R = ctx.rng();
    const M = make(R, W, H, loops, lampCount, gated), { open, lamps, key: KEY, gate, shortest, to, shut } = M;
    const N = W * H, START = 0, EXIT = N - 1;
    const lim3 = dark ? Math.floor(shortest * 1.6) : shortest, lim2 = Math.floor(shortest * (dark ? 2.4 : 1.25));

    ctx.css(`
        .gd { display: grid; gap: .45rem; margin-inline: auto; width: min(100%, calc(58vh * var(--w) / var(--h)), 26rem); }
        .gd-top { display: flex; justify-content: space-between; gap: .5rem; font-weight: 700; }
        .gd-top b { font-family: var(--font-display); font-size: 1.3rem; font-variant-numeric: tabular-nums; color: var(--color-peach); }
        .gd-say { min-height: 1.5rem; text-align: center; color: var(--color-peach-light); }
        .gd svg { display: block; width: 100%; height: auto; border-radius: .6rem; background: rgba(255,255,255,.06); touch-action: none; }
        .gd-me { transition: transform .14s ease-out; }
        .gd-hit { animation: gd-hit .42s ease-out forwards; }
        @keyframes gd-hit { 0% { stroke-width: 4; opacity: 1; } 100% { stroke-width: 2; opacity: 0; } }
        .gd-fog { fill: var(--color-navy); transition: opacity .3s ease-out; }
        .gd-fog.is-off { opacity: 0; }
        .gd-keys { display: grid; grid-template-columns: repeat(4, 1fr); gap: .4rem; }
        .gd-keys .hp-arc-k { min-height: 52px; font-size: 1.5rem; }
        /* D509: a small phone: the arrows and the line under a tall maze stay in the first screen */
        @media (max-width: 380px) and (max-height: 680px) { .gd { gap: .3rem; } .gd-keys .hp-arc-k { min-height: 44px; } .gd-say { font-size: .8rem; line-height: 1.25; } }
        .gd-pulse { animation: hp-arc-pop .8s ease-in-out infinite alternate; transform-box: fill-box; transform-origin: center; }
        @media (prefers-reduced-motion: reduce) { .gd-me, .gd-fog { transition: none; } .gd-pulse, .gd-hit { animation: none; } }
    `);

    const S = 10, at = (c) => [(c % W) * S + S / 2, Math.floor(c / W) * S + S / 2];
    let walls = `M0 0H${W * S}M0 0V${H * S}`;
    for (let c = 0; c < N; c++) {
        const x = (c % W) * S, y = Math.floor(c / W) * S;
        if (!(open[c] & 2)) walls += `M${x + S} ${y}v${S}`;
        if (!(open[c] & 4)) walls += `M${x} ${y + S}h${S}`;
    }
    const sv = (tag, attrs, kids) => el(tag, { svg: true, ...attrs }, kids);
    const trail = sv('polyline', { fill: 'none', stroke: 'var(--color-peach)', 'stroke-width': 1.6, 'stroke-linecap': 'round', 'stroke-linejoin': 'round', opacity: .55 });
    const me = sv('g', { class: 'gd-me' }, [sv('circle', { r: 3.2, fill: 'var(--color-red)', stroke: '#fff', 'stroke-width': 1.2 })]);
    const [ex, ey] = at(EXIT);
    const doorBox = sv('rect', { x: -3.8, y: -3.8, width: 7.6, height: 7.6, rx: 1.4, fill: 'var(--color-navy)', stroke: 'var(--color-sky-light)', 'stroke-width': 1.2 });
    const door = sv('g', { transform: `translate(${ex} ${ey})` }, [doorBox, sv('path', { d: 'M-1.8-.4 0 1.6 2-1.9', fill: 'none', stroke: 'var(--color-sky-light)', 'stroke-width': 1.3, 'stroke-linecap': 'round' })]);
    // a lamp: a bowl, and a flame that shows once it is lit
    const lampEls = lamps.map((c) => {
        const flame = sv('path', { d: 'M0-.6C-1.7-2.2 0-3 0-4.6 1.5-3 1.7-2.2 0-.6Z', fill: 'var(--color-red)', stroke: 'var(--color-peach)', 'stroke-width': .5, opacity: 0 });
        return { c, flame, g: sv('g', { transform: `translate(${at(c)[0]} ${at(c)[1] + 1})` }, [sv('circle', { class: 'gd-pulse', r: 3.6, fill: 'none', stroke: 'var(--color-peach)', 'stroke-width': .7, 'stroke-dasharray': '1.5 1.5' }), sv('path', { d: 'M-3.2-.4H3.2C3.2 1.8 1.8 2.8 0 2.8S-3.2 1.8-3.2-.4Z', fill: 'var(--color-peach-deep)', stroke: 'var(--color-paper)', 'stroke-width': .6 }), flame]) };
    });
    const keyEl = KEY >= 0 ? sv('g', { transform: `translate(${at(KEY)[0]} ${at(KEY)[1]})` }, [sv('path', { class: 'gd-pulse', d: 'M-3.4 0a1.9 1.9 0 1 1 3.8 0 1.9 1.9 0 1 1-3.8 0M.4 0H3.6M2.4 0V1.6M3.6 0V1.2', fill: 'none', stroke: 'var(--color-sky-light)', 'stroke-width': 1.1, 'stroke-linecap': 'round' })]) : null;
    let gateEl = null;
    if (gate) { const [gx, gy] = at(gate[0]); gateEl = sv('path', { d: gate[1] === 1 ? `M${gx + S / 2} ${gy - S / 2 + 1}v${S - 2}` : `M${gx - S / 2 + 1} ${gy + S / 2}h${S - 2}`, stroke: 'var(--color-red)', 'stroke-width': 2.4, 'stroke-linecap': 'round' }); }
    const fog = dark ? [...Array(N).keys()].map((c) => sv('rect', { class: 'gd-fog', x: (c % W) * S - .2, y: Math.floor(c / W) * S - .2, width: S + .4, height: S + .4 })) : [];
    const svg = sv('svg', { viewBox: `-1 -1 ${W * S + 2} ${H * S + 2}`, role: 'img', tabindex: '0', 'aria-label': t('গোলকধাঁধা: তীর-চিহ্নের বোতামে চলুন। শুরু উপরে বাঁয়ে, দরজা নিচে ডাইনে।', 'A maze: move with the arrow keys. You start top-left; the door is bottom-right.') }, [
        trail, sv('path', { d: walls, fill: 'none', stroke: 'var(--color-paper)', 'stroke-width': 1.3, 'stroke-linecap': 'round' }), gateEl, ...fog, door, ...lampEls.map((l) => l.g), keyEl, me,
    ]);
    const stepsB = el('b'), litB = el('b');
    const NAME = [t('উপরে', 'Up'), t('ডাইনে', 'Right'), t('নিচে', 'Down'), t('বাঁয়ে', 'Left')];
    const pad = el('div', { class: 'gd-keys' }, [3, 0, 2, 1].map((d) => el('button', { type: 'button', class: 'hp-arc-k', 'aria-label': NAME[d], text: '↑→↓←'[d], onclick: () => go(d) })));
    const say = el('p', { class: 'gd-say', 'aria-live': 'polite', text: t('সব প্রদীপ জ্বালিয়ে তবে দরজায় যান।', 'Light every lamp, then go to the door.') + (gate ? t(' লাল ফটক খুলতে চাবি লাগবে।', ' The red gate needs the key.') : KEY >= 0 ? t(' দরজার চাবিটাও নিন।', ' Take the door key too.') : '') + (dark ? t(' চারদিক অন্ধকার: আলো শুধু আপনার লণ্ঠনের আর জ্বালানো প্রদীপের।', ' It is dark: only your lantern and the lit lamps give light.') : '') });
    stage.append(el('div', { class: 'gd', style: `--w: ${W}; --h: ${H}` }, [
        el('p', { class: 'gd-top' }, [el('span', {}, [t('ধাপ ', 'Steps '), stepsB]), el('span', {}, [t('প্রদীপ ', 'Lamps '), litB]), el('span', { text: t('সবচেয়ে কম: ' + digits(shortest), 'Fewest: ' + shortest) })]),
        svg, pad, say,
    ]));

    let pos = START, steps = 0, hasKey = KEY < 0, over = false, trailAt = [START];
    const lit = new Set(), done = ctx.played();
    const light = (c, r) => { for (let k = 0; k < N; k++) if (Math.hypot(k % W - c % W, Math.floor(k / W) - Math.floor(c / W)) <= r) fog[k]?.classList.add('is-off'); };
    const draw = () => {
        const [x, y] = at(pos);
        me.style.transform = `translate(${x}px, ${y}px)`;
        trail.setAttribute('points', trailAt.map((c) => at(c).join(',')).join(' '));
        stepsB.textContent = digits(steps);
        litB.textContent = digits(lit.size) + '/' + digits(lamps.length);
        if (dark) light(pos, glow);
        ctx.score(steps);
    };
    const can = (c, d) => open[c] & (1 << d) && !(!hasKey && shut(gate, c, d));
    const ready = () => lit.size === lamps.length && hasKey;

    function go(d) {
        if (over) return false;
        if (!can(pos, d)) {
            // a bump: the marker leans into the wall and comes back
            ctx.sound('bad'); ctx.haptic(20);
            const [x, y] = at(pos);
            me.style.transform = `translate(${x + DX[d] * 3.4}px, ${y + DY[d] * 3.4}px)`;
            ctx.later(() => { if (!over) me.style.transform = `translate(${x}px, ${y}px)`; }, 130);
            // D499: the wall that stopped the piece shows red for a moment, and a line says so (the lean alone was easy to miss)
            const wx = x + DX[d] * S / 2, wy = y + DY[d] * S / 2;
            const flash = sv('path', { class: 'gd-hit', d: DX[d] ? `M${wx} ${wy - S / 2}v${S}` : `M${wx - S / 2} ${wy}h${S}`, fill: 'none', stroke: 'var(--color-red)', 'stroke-width': 2.6, 'stroke-linecap': 'round' });
            svg.append(flash); ctx.later(() => flash.remove(), 420);
            say.textContent = open[pos] & (1 << d) ? t('ফটকে তালা: আগে চাবিটা আনুন।', 'The gate is locked: fetch the key first.') : t(NAME[d] + ' দেওয়াল: ওদিকে যাওয়া যায় না।', 'A wall ' + NAME[d].toLowerCase() + ': no way through.');
            return true;
        }
        ctx.start();
        let got = '';
        // run along the passage, round its bends, to the next fork, dead end, lamp, key or the door
        for (;;) {
            pos = to(pos, d); steps++;
            if (dark) light(pos, glow);          // the lantern lights everything it is carried past
            if (trailAt[trailAt.length - 2] === pos) trailAt.pop(); else trailAt.push(pos);
            const lamp = lampEls.find((l) => l.c === pos && !lit.has(pos));
            if (lamp) { lit.add(pos); lamp.flame.setAttribute('opacity', 1); lamp.g.firstChild.remove(); if (dark) light(pos, 1.6); got = 'lamp'; break; }
            if (pos === KEY && !hasKey) { hasKey = true; keyEl.remove(); gateEl?.remove(); got = 'key'; break; }
            if (pos === EXIT) break;
            const ways = [0, 1, 2, 3].filter((k) => can(pos, k) && k !== (d + 2) % 4);
            if (ways.length !== 1) break;
            d = ways[0];
        }
        if (ready()) { doorBox.setAttribute('fill', 'var(--color-sky-light)'); door.lastChild.setAttribute('stroke', 'var(--color-navy)'); }
        ctx.sound(got ? 'good' : 'tap'); ctx.haptic(got ? [15, 30, 15] : 8);
        draw();
        const rest = lamps.length - lit.size;
        if (got === 'lamp') { say.textContent = rest ? t('প্রদীপ জ্বলল! আর ' + digits(rest) + 'টা বাকি।', 'A lamp is lit! ' + rest + ' to go.') : t('সব প্রদীপ জ্বলছে!', 'Every lamp is lit!') + (hasKey ? t(' দরজা খুলে গেছে।', ' The door is open.') : t(' এবার চাবি।', ' Now the key.')); if (!rest) ctx.toast(t('সব প্রদীপ জ্বলছে!', 'Every lamp is lit!'), 'is-good'); }
        if (got === 'key') { say.textContent = gate ? t('চাবি পেয়েছেন: ফটক খুলে গেল!', 'You have the key: the gate is open!') : t('চাবি পেয়েছেন!', 'You have the key!'); ctx.toast(say.textContent, 'is-good'); }
        if (pos === EXIT) {
            if (!ready()) { say.textContent = rest ? t('দরজা বন্ধ: আর ' + digits(rest) + 'টা প্রদীপ জ্বালাতে হবে।', 'The door is shut: ' + rest + ' more lamps to light.') : t('দরজা বন্ধ: চাবিটা আনুন।', 'The door is shut: fetch the key.'); ctx.near(say.textContent); return true; }
            over = true;
            fog.forEach((f) => f.classList.add('is-off'));
            const extra = steps - shortest, score = Math.max(20, Math.min(100, Math.round(100 * shortest / steps)));
            ctx.later(() => ctx.finish({
                score, won: true, quality: score / 100, stars: steps <= lim3 ? 3 : steps <= lim2 ? 2 : 1,
                detail: { steps, shortest, lamps: lamps.length },
                title: extra <= 0 ? t('একটাও বাড়তি ধাপ নয়!', 'Not a step wasted!') : steps <= lim3 ? t('অন্ধকারেও পথ চিনলেন!', 'You found the way in the dark!') : t('বেরিয়ে এলেন!', 'You are out!'),
                text: extra <= 0 ? t(digits(lamps.length) + 'টা প্রদীপ জ্বালিয়ে সবচেয়ে ছোট পথেই বেরিয়েছেন: ' + digits(steps) + ' ধাপ।', 'All ' + lamps.length + ' lamps lit by the shortest round: ' + steps + ' steps.') : t(digits(steps) + ' ধাপে বেরিয়েছেন; সবচেয়ে ছোট পথ ' + digits(shortest) + ' ধাপের' + (steps > lim3 ? ': তিন তারা ' + digits(lim3) + ' ধাপের মধ্যে।' : '।'), 'Out in ' + steps + ' steps; the shortest round is ' + shortest + (steps > lim3 ? ': three stars within ' + lim3 + '.' : '.')),
                share: t('গোলকধাঁধায় ' + digits(lamps.length) + 'টা প্রদীপ জ্বালিয়ে ' + digits(steps) + ' ধাপে বেরোলাম (সবচেয়ে কম ' + digits(shortest) + ')', 'Lit ' + lamps.length + ' lamps and left the maze in ' + steps + ' steps (fewest ' + shortest + ')'),
            }), 450);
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
    if (ctx.test) stage.hp = { M, at: () => pos, lit: () => [...lit], hasKey: () => hasKey, can };
    if (done) ctx.toast(t('আজকের এই গোলকধাঁধা হয়ে গেছে: ' + digits(done.score) + '। এটা অনুশীলন।', 'Today\'s maze is done: ' + done.score + '. This is practice.'));
    return { redraw: draw };
};

hpArcade.mount('golokdhadha', { init: (stage, ctx) => play(stage, ctx, false), short: (stage, ctx) => play(stage, ctx, true), make, LV });
