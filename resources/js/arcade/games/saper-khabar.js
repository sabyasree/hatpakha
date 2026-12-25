/* D494: সাপের খাবার (Snake Supper). The snake eats and grows; the wall and its own body end the run. Endless.
   One canvas, shapes only, logo palette only. The curve is fixed and the same for everyone (said on the page): each
   bite makes the snake a little faster (6.5 → 11 squares a second); a sweet worth 5 that does not wait from 12 s,
   stone blocks from 60 s (more at 90 s and 150 s, each blinks before it turns solid), a hopping frog worth 3 from 120 s.
   A kind rule: on the square before a crash the snake waits one beat, so a last-moment turn still saves it.
   Finger: swipe anywhere on the board. Keys: arrows or W A S D. */

hpArcade.mount('saper-khabar', (() => {
    const play = (limit) => (stage, ctx) => {
        const { t, el, digits } = ctx;
        const C = { sky: '#DDF1FA', navy: '#13212C', night: '#12304A', red: '#CB1B32', gold: '#EFC08D', deep: '#E39A6A', peach: '#FBEBD8', pink: '#F08D90', paper: '#FFFBF4', blue: '#7CCBEE' };
        ctx.css(`
            .sk { position: relative; margin-inline: auto; width: min(100%, calc(min(66vh, 36rem) * 360 / 484)); }
            .sk canvas { display: block; width: 100%; height: auto; border-radius: 1rem; touch-action: none; }
            .sk-hint { position: absolute; inset: auto 0 22%; margin: 0 auto; width: fit-content; max-width: 86%; border: 2px solid var(--color-navy); border-radius: 999px; background: var(--color-paper); padding: .4rem 1rem; text-align: center; font-weight: 700; color: var(--color-navy); pointer-events: none; }
        `);
        const COLS = 14, ROWS = 18, CELL = 24, OX = 12, OY = 40, W = 360, H = 484;
        const dpr = Math.min(2, window.devicePixelRatio || 1);
        const cv = el('canvas', { width: W * dpr, height: H * dpr, role: 'img', tabindex: '0', 'aria-label': t('সাপের খেলা: তীর-চিহ্নের বোতামে সাপ ঘোরান', 'Snake game: turn the snake with the arrow keys') });
        const g = cv.getContext('2d');
        g.scale(dpr, dpr);
        const hint = el('p', { class: 'sk-hint', text: t('যেদিকে যাবেন, সেদিকে আঙুল টানুন', 'Swipe the way you want to go') });
        stage.append(el('div', { class: 'sk' }, [cv, hint]));

        const rnd = ctx.random();
        const S = { cells: [{ x: 6, y: 9 }, { x: 5, y: 9 }, { x: 4, y: 9 }], dir: [1, 0], queue: [], food: null, sweet: null, frog: null, walls: [], score: 0, clock: 0, eaten: 0, started: false, over: false };
        if (ctx.test) cv.hp = S;                 // a play-test bot reads the run's state here; never set for a player
        let acc = 0, tail = { x: 3, y: 9 }, grew = false, grace = false, flash = 0, puffs = [], sweetAt = 12, sweetSaid = false, frogHop = 0, wallsAt = [60, 90, 150], said = 0, bestSaid = false, shake = 0;
        const best = ctx.best();
        const hit = ctx.milestones([10, 25, 50, 100, 150, 200]);
        const rate = () => Math.min(11, 6.5 + S.eaten * .11);
        const same = (a, b) => a.x === b.x && a.y === b.y;
        const taken = (c) => S.cells.some((s) => same(s, c)) || S.walls.some((w) => same(w, c)) || [S.food, S.sweet, S.frog].some((f) => f && same(f, c));
        const free = (far = 0) => {
            for (let i = 0; i < 400; i++) {
                const c = { x: Math.floor(rnd() * COLS), y: Math.floor(rnd() * ROWS) };
                if (!taken(c) && Math.abs(c.x - S.cells[0].x) + Math.abs(c.y - S.cells[0].y) >= far) return c;
            }
            return null;
        };
        const px = (c) => [OX + c.x * CELL + CELL / 2, OY + c.y * CELL + CELL / 2];
        const puff = (c, text, colour = C.gold) => { const [x, y] = px(c); puffs.push({ x, y: y - 10, text, colour, life: .9 }); };

        const begin = () => { if (!S.started && !S.over) { S.started = true; hint.remove(); ctx.start(); } };
        const turn = (dx, dy) => {
            begin();
            const last = S.queue[S.queue.length - 1] || S.dir;
            if ((last[0] === dx && last[1] === dy) || (last[0] === -dx && last[1] === -dy) || S.queue.length >= 2) return;
            S.queue.push([dx, dy]);
        };
        let from = null;
        ctx.on(cv, 'pointerdown', (e) => { e.preventDefault(); from = [e.clientX, e.clientY]; begin(); try { cv.setPointerCapture(e.pointerId); } catch (x) { /* fine */ } });
        ctx.on(cv, 'pointermove', (e) => {
            if (!from) return;
            const dx = e.clientX - from[0], dy = e.clientY - from[1];
            if (Math.max(Math.abs(dx), Math.abs(dy)) < 16) return;
            from = [e.clientX, e.clientY];                    // one long swipe can turn twice
            if (Math.abs(dx) > Math.abs(dy)) turn(Math.sign(dx), 0); else turn(0, Math.sign(dy));
        });
        ['pointerup', 'pointercancel'].forEach((ev) => ctx.on(cv, ev, () => { from = null; }));
        const k = (dx, dy) => () => turn(dx, dy);
        ctx.keys({ ArrowLeft: k(-1, 0), ArrowRight: k(1, 0), ArrowUp: k(0, -1), ArrowDown: k(0, 1), a: k(-1, 0), d: k(1, 0), w: k(0, -1), s: k(0, 1) });

        const add = (n, c) => {
            S.score += n; S.eaten++; ctx.score(S.score); hit(S.score);
            puff(c, '+' + digits(n));
            if (best && !bestSaid) {
                if (S.score > best) { bestSaid = true; ctx.toast(t('নিজের সেরা পেরোলেন!', 'Past your best!'), 'is-good'); }
                else if (best - S.score <= 3 && said !== S.score) { said = S.score; ctx.near(t('আর ' + digits(best - S.score + 1) + ' হলেই নতুন সেরা!', (best - S.score + 1) + ' more for a new best!')); }
            }
        };
        const end = () => {
            if (S.over) return;
            S.over = true; shake = .3;
            const timeUp = limit && S.clock >= limit;
            if (!timeUp) { ctx.sound('bad'); ctx.haptic(70); }
            ctx.later(() => ctx.finish({
                score: S.score, won: S.score > 0, detail: { len: S.cells.length, secs: Math.round(S.clock) },
                stars: S.score >= 70 ? 3 : S.score >= 30 ? 2 : S.score >= 10 ? 1 : 0,
                title: timeUp ? t('সময় শেষ!', 'Time!') : best !== null && S.score > best ? null : t('ধাক্কা!', 'Bump!'),
                text: t('সাপ ' + digits(S.cells.length) + ' ঘর লম্বা হয়েছিল', 'The snake grew ' + S.cells.length + ' squares long'),
                card: t('সাপ বড় করেছি', 'Snake grown'),
            }), timeUp ? 50 : 600);
        };
        const blocked = (c) => c.x < 0 || c.y < 0 || c.x >= COLS || c.y >= ROWS || S.walls.some((w) => w.solid && same(w, c)) || S.cells.some((s, i) => i < S.cells.length - 1 && same(s, c));
        const step = () => {
            if (S.queue.length) S.dir = S.queue.shift();
            const head = S.cells[0], next = { x: head.x + S.dir[0], y: head.y + S.dir[1] };
            if (blocked(next)) {
                if (grace) { end(); return; }
                grace = true; flash = .25; grew = true;                 // one beat of waiting: a turn now still saves the snake
                return;
            }
            if (grace) { grace = false; ctx.near(t('একটুর জন্য!', 'So close!')); ctx.haptic(20); }
            S.cells.unshift(next);
            grew = false;
            let ate = 0;
            if (S.food && same(S.food, next)) { ate = 1; S.food = null; }
            else if (S.sweet && same(S.sweet, next)) { ate = 5; S.sweet = null; }
            else if (S.frog && same(S.frog, next)) { ate = 3; S.frog = null; }
            if (ate) { grew = true; add(ate, next); ctx.sound(ate > 1 ? 'good' : 'pop'); ctx.haptic(ate > 1 ? 18 : 8); } else tail = S.cells.pop();
            if (!S.food) S.food = free(3) || free();
        };
        const news = (text) => { ctx.toast(text); ctx.announce(text); };

        const draw = () => {
            g.save();
            if (shake > 0 && !ctx.reduced) g.translate((rnd() - .5) * 8, (rnd() - .5) * 6);
            g.fillStyle = C.navy; g.fillRect(-8, -8, W + 16, H + 16);
            // the yard: a wall of gold bricks round a dark floor
            g.fillStyle = C.gold; g.fillRect(OX - 8, OY - 8, COLS * CELL + 16, ROWS * CELL + 16);
            g.fillStyle = C.night; g.fillRect(OX, OY, COLS * CELL, ROWS * CELL);
            g.fillStyle = 'rgba(221,241,250,.06)';
            for (let y = 0; y < ROWS; y++) for (let x = y % 2; x < COLS; x += 2) g.fillRect(OX + x * CELL, OY + y * CELL, CELL, CELL);
            S.walls.forEach((w) => {
                const [x, y] = px(w);
                g.globalAlpha = w.solid ? 1 : .35 + .35 * Math.sin(S.clock * 14);
                g.fillStyle = C.deep; g.fillRect(x - 11, y - 11, 22, 22); g.strokeStyle = C.paper; g.lineWidth = 1.5; g.strokeRect(x - 11, y - 11, 22, 22);
                g.beginPath(); g.moveTo(x - 11, y); g.lineTo(x + 11, y); g.moveTo(x, y - 11); g.lineTo(x, y); g.moveTo(x - 6, y); g.lineTo(x - 6, y + 11); g.stroke();
                g.globalAlpha = 1;
            });
            if (S.food) { const [x, y] = px(S.food); g.beginPath(); g.ellipse(x, y, 7, 9, 0, 0, 7); g.fillStyle = C.paper; g.fill(); g.lineWidth = 2; g.strokeStyle = C.gold; g.stroke(); }
            if (S.sweet) {
                const [x, y] = px(S.sweet), left = S.sweet.life / 7;
                g.beginPath(); g.arc(x, y, 8, 0, 7); g.fillStyle = C.red; g.fill();
                g.fillStyle = C.gold; for (let i = 0; i < 5; i++) { g.beginPath(); g.arc(x + Math.cos(i * 1.26) * 4, y + Math.sin(i * 1.26) * 4, 1.6, 0, 7); g.fill(); }
                g.beginPath(); g.arc(x, y, 11.5, -1.57, -1.57 + left * 6.283); g.strokeStyle = C.gold; g.lineWidth = 2.5; g.stroke();
            }
            if (S.frog) {
                const [x, y] = px(S.frog), hop = Math.max(0, Math.sin(frogHop * 9)) * (frogHop < .35 ? 5 : 0);
                g.fillStyle = C.pink; g.beginPath(); g.ellipse(x, y + 2 - hop, 9, 7, 0, 0, 7); g.fill();
                g.beginPath(); g.arc(x - 5, y - 5 - hop, 3.5, 0, 7); g.arc(x + 5, y - 5 - hop, 3.5, 0, 7); g.fill();
                g.fillStyle = C.navy; g.beginPath(); g.arc(x - 5, y - 5 - hop, 1.5, 0, 7); g.arc(x + 5, y - 5 - hop, 1.5, 0, 7); g.fill();
            }
            // the snake: one thick line through its squares; the head and the tail tip slide between squares
            const f = S.started && !S.over && !grace ? Math.min(1, acc) : 1, n = S.cells.length;
            const lerp = (a, b) => { const [ax, ay] = px(a), [bx, by] = px(b); return [ax + (bx - ax) * f, ay + (by - ay) * f]; };
            const pts = [lerp(S.cells[1], S.cells[0]), ...S.cells.slice(1).map(px), grew ? px(S.cells[n - 1]) : lerp(tail, S.cells[n - 1])];
            const line = (width, colour, dash) => { g.beginPath(); pts.forEach(([x, y], i) => (i ? g.lineTo(x, y) : g.moveTo(x, y))); g.lineWidth = width; g.strokeStyle = colour; g.lineJoin = g.lineCap = 'round'; g.setLineDash(dash || []); g.stroke(); g.setLineDash([]); };
            line(20, C.paper); line(16, flash > 0 ? C.pink : C.blue); line(5, C.navy, [1, 14]);
            const [hx, hy] = pts[0], [dx, dy] = S.dir;
            g.beginPath(); g.arc(hx, hy, 11, 0, 7); g.fillStyle = flash > 0 ? C.pink : C.blue; g.fill(); g.lineWidth = 2; g.strokeStyle = C.paper; g.stroke();
            g.fillStyle = C.navy; g.beginPath(); g.arc(hx + dx * 4 - dy * 4.5, hy + dy * 4 - dx * 4.5, 2.4, 0, 7); g.arc(hx + dx * 4 + dy * 4.5, hy + dy * 4 + dx * 4.5, 2.4, 0, 7); g.fill();
            if (S.started && !S.over && Math.sin(S.clock * 5) > .6) { g.strokeStyle = C.red; g.lineWidth = 2; g.beginPath(); g.moveTo(hx + dx * 11, hy + dy * 11); g.lineTo(hx + dx * 17, hy + dy * 17); g.stroke(); }
            puffs.forEach((p) => { g.globalAlpha = Math.max(0, p.life / .9); g.fillStyle = p.colour; g.font = '800 18px "Anek Bangla", sans-serif'; g.textAlign = 'center'; g.fillText(p.text, p.x, p.y); });
            g.globalAlpha = 1;
            // the top line: how long the snake is, and the time left of a short round
            g.fillStyle = C.sky; g.font = '700 15px "Anek Bangla", sans-serif'; g.textAlign = 'left'; g.fillText(t('লম্বা: ' + digits(n) + ' ঘর', 'Length: ' + n), OX - 6, 22);
            if (limit) { g.fillStyle = C.red; g.fillRect(150, 13, 198 * Math.max(0, 1 - S.clock / limit), 6); }
            g.restore();
        };

        S.food = { x: 10, y: 9 };
        ctx.loop((dt) => {
            shake = Math.max(0, shake - dt); flash = Math.max(0, flash - dt);
            puffs.forEach((p) => { p.life -= dt; p.y -= 26 * dt; }); puffs = puffs.filter((p) => p.life > 0);
            if (S.over || !S.started) { draw(); return; }
            S.clock += dt;
            if (S.clock >= sweetAt && !S.sweet) {
                if (!sweetSaid) news(t('মিষ্টি এসেছে: ' + digits(5) + ' পয়েন্ট, কিন্তু বেশিক্ষণ থাকে না', 'A sweet: 5 points, but it will not wait'));
                const c = free(5); if (c) S.sweet = { ...c, life: 7 };
                sweetSaid = true; sweetAt = S.clock + 11 + rnd() * 5;
            }
            if (S.sweet && (S.sweet.life -= dt) <= 0) S.sweet = null;
            if (wallsAt.length && S.clock >= wallsAt[0]) {
                wallsAt.shift();
                news(t('পাথর বসছে! মিটমিট থামলে ওটা শক্ত', 'Stones! Solid once they stop blinking'));
                for (let i = 0; i < 3; i++) {
                    // a stone stands alone and away from the edge, so it can never close a corner
                    for (let tries = 0; tries < 60; tries++) {
                        const c = free(5);
                        if (c && c.x > 1 && c.y > 1 && c.x < COLS - 2 && c.y < ROWS - 2 && !S.walls.some((w) => Math.abs(w.x - c.x) < 3 && Math.abs(w.y - c.y) < 3)) { S.walls.push({ ...c, solid: false, wait: 2.2 }); break; }
                    }
                }
            }
            S.walls.forEach((w) => { if (!w.solid && (w.wait -= dt) <= 0 && !S.cells.some((s) => same(s, w))) w.solid = true; });
            if (S.clock >= 120) {
                if (!S.frog && frogHop >= 0) { if (said !== -120) { said = -120; news(t('ব্যাঙ! লাফিয়ে পালায়, ধরলে ' + digits(3), 'A frog! It hops away; 3 if you catch it')); } const c = free(4); if (c) S.frog = c; frogHop = 0; }
                frogHop += dt;
                if (S.frog && frogHop > 2.4) {
                    const o = [[1, 0], [-1, 0], [0, 1], [0, -1]].map(([x, y]) => ({ x: S.frog.x + x, y: S.frog.y + y })).filter((c) => c.x >= 0 && c.y >= 0 && c.x < COLS && c.y < ROWS && !taken(c));
                    if (o.length) S.frog = o[Math.floor(rnd() * o.length)];
                    frogHop = 0;
                }
            }
            acc += dt * rate();
            while (acc >= 1 && !S.over) { acc -= 1; step(); }
            if (limit && S.clock >= limit) end();
            draw();
        });
        ctx.score(0); draw();
        return { redraw: () => { ctx.score(S.score); draw(); } };   // the digits switch: the bar and the picture in the other digits
    };
    return { init: play(0), short: play(50) };
})());
