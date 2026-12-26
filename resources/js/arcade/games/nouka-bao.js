/* D494: নৌকা বাও (Row the Boat). A country boat goes up a winding river; steer it between the two banks and past
   what floats in the way. Three knocks sink it. Endless. One canvas, shapes only, logo palette only.
   The curve is fixed and the same for everyone (said on the page): the river narrows and the boat quickens with the
   distance; something new every twenty seconds: drifting logs from 20 s, whirlpools that pull from 40 s, boats coming
   the other way from 60 s, side currents from 80 s. Every ten lotuses a heron lands on the bow: it takes the next knock and flies off.
   A play-test page (ctx.test only) may start the run later on the curve with window.hpArcadeFrom = seconds.
   Finger or mouse: drag anywhere, the boat follows. Keys: ← → or A D. */

hpArcade.mount('nouka-bao', (() => {
    const play = (limit) => (stage, ctx) => {
        const { t, el, digits } = ctx;
        const C = { sky: '#DDF1FA', navy: '#13212C', night: '#12304A', red: '#CB1B32', gold: '#EFC08D', deep: '#E39A6A', peach: '#FBEBD8', pink: '#F08D90', paper: '#FFFBF4', blue: '#7CCBEE', water: '#2DAAE2', reed: '#1A86C2' };
        ctx.css(`
            .nb { position: relative; margin-inline: auto; width: min(100%, calc(min(66vh, 36rem) * 360 / 500)); }
            .nb canvas { display: block; width: 100%; height: auto; border-radius: 1rem; touch-action: none; cursor: grab; }
            .nb-hint { position: absolute; inset: 30% 0 auto; margin: 0 auto; width: fit-content; max-width: 86%; border: 2px solid var(--color-navy); border-radius: 999px; background: var(--color-paper); padding: .4rem 1rem; text-align: center; font-weight: 700; color: var(--color-navy); pointer-events: none; }
        `);
        const W = 360, H = 500, BY = 392, HALF = 10;
        const dpr = Math.min(2, window.devicePixelRatio || 1);
        const cv = el('canvas', { width: W * dpr, height: H * dpr, role: 'img', tabindex: '0', 'aria-label': t('নৌকা বাওয়ার খেলা: তীর-চিহ্নের বোতামে নৌকা ডাইনে-বাঁয়ে সরান', 'Boat game: steer left and right with the arrow keys') });
        const g = cv.getContext('2d');
        g.scale(dpr, dpr);
        const hint = el('p', { class: 'nb-hint', text: t('আঙুল টানুন: নৌকা সেদিকে যাবে', 'Drag: the boat follows your finger') });
        stage.append(el('div', { class: 'nb' }, [cv, hint]));

        const rnd = ctx.random();
        const S = { x: 180, d: 0, score: 0, clock: 0, lives: 3, items: [], heron: false, started: false, over: false };
        if (ctx.test) cv.hp = S;                 // a play-test bot reads the run's state here; never set for a player
        let target = 180, dir = 0, lean = 0, safe = 0, shake = 0, nextAt = 420, lotus = 0, herons = 0, puffs = [], rings = [], bankSaid = 0, said = 0, bestSaid = false, nearSaid = false, sink = 0, bonus = 0;
        const best = ctx.best();
        const hit = ctx.milestones([25, 50, 100, 200, 400, 800]);
        const speed = () => Math.min(270, 140 + S.clock * .9);
        // a play-test only: begin at a later second of the curve (the distance that goes with it), to see what comes then
        const from = ctx.test && window.hpArcadeFrom ? Number(window.hpArcadeFrom) : 0, d0 = 140 * from + .45 * from * from;
        if (from) { S.clock = from; S.d = d0; }
        /* the river at distance d: how wide (half), and where its middle lies; the same river for everyone */
        const half = (d) => Math.max(70, 108 - d / 700);
        const mid = (d) => 180 + Math.min(180 - half(d) - 14, 22 + d / 200) * (.75 * Math.sin(d / 240) + .25 * Math.sin(d / 90 + 1));
        S.half = half; S.mid = mid;
        if (from) target = S.x = mid(S.d);
        const sy = (d) => BY - (d - S.d);
        const puff = (x, y, text, colour = C.navy) => puffs.push({ x, y, text, colour, life: .9 });

        const begin = () => { if (!S.started && !S.over) { S.started = true; hint.remove(); ctx.start(); } };
        ctx.drag(cv, (px) => { begin(); target = px * W; });
        const down = (k) => () => { begin(); dir = k; };
        ctx.keys({ ArrowLeft: down(-1), ArrowRight: down(1), a: down(-1), d: down(1) });
        ctx.on(document, 'keyup', (e) => { if (['ArrowLeft', 'ArrowRight', 'a', 'd', 'A', 'D'].includes(e.key)) dir = 0; });

        const total = () => Math.floor((S.d - d0) / 150) + bonus;
        const tally = () => {
            const n = total();
            if (n === S.score) return;
            S.score = n; ctx.score(n); hit(n);
            if (best && !bestSaid) {
                if (n > best) { bestSaid = true; ctx.toast(t('নিজের সেরা পেরোলেন!', 'Past your best!'), 'is-good'); }
                else if (best - n <= 3 && !nearSaid) { nearSaid = true; ctx.near(t('আর ' + digits(best - n + 1) + ' হলেই নতুন সেরা!', (best - n + 1) + ' more for a new best!')); }
            }
        };
        const end = () => {
            if (S.over) return;
            S.over = true;
            const timeUp = limit && S.clock >= limit;
            if (!timeUp) sink = .001;
            ctx.later(() => ctx.finish({
                score: S.score, won: S.score > 0, detail: { lotus, secs: Math.round(S.clock) },
                stars: limit ? (S.score >= 75 ? 3 : S.score >= 45 ? 2 : S.score >= 15 ? 1 : 0) : S.score >= 130 ? 3 : S.score >= 50 ? 2 : S.score >= 15 ? 1 : 0,
                title: timeUp ? t('সময় শেষ!', 'Time!') : best !== null && S.score > best ? null : t('নৌকা ডুবল!', 'The boat went down!'),
                text: t(digits(Math.round(S.clock)) + ' সেকেন্ড বেয়েছেন, ' + digits(lotus) + 'টা পদ্ম তুলেছেন', Math.round(S.clock) + ' seconds on the river, ' + lotus + ' lotuses picked'),
                card: t('নৌকা বেয়েছি', 'Boat rowed'),
            }), timeUp ? 50 : 750);
        };
        const knock = (text) => {
            if (safe > 0 || S.over) return;
            if (S.heron) {
                // the heron takes this knock: it flies off and the boat is spared
                S.heron = false; safe = 1.5; shake = .15; herons = 0;
                const saved = t('বক উড়ে গেল: এ যাত্রা নৌকা বাঁচল', 'The heron flew off: the boat is spared this once');
                ctx.sound('tick'); ctx.haptic(25); ctx.toast(saved, 'is-good'); ctx.announce(saved);
                target = mid(S.d);
                return;
            }
            S.lives--; safe = 1.5; shake = .3;
            ctx.sound('bad'); ctx.haptic(60);
            ctx.toast(text); ctx.announce(text + ' ' + t('আর ' + digits(S.lives) + 'টা সুযোগ', S.lives + ' chances left'));
            target = mid(S.d);                                  // the boat is set back in mid-stream
            if (S.lives <= 0) end();
        };
        const spawn = () => {
            const d = S.d + BY + 60, hw = half(d), c = mid(d);
            const kinds = ['weed', 'weed', 'weed', 'lotus', 'lotus'];
            if (S.clock > 20) kinds.push('log', 'log');
            if (S.clock > 40) kinds.push('whirl');
            if (S.clock > 60) kinds.push('boat', 'boat');
            if (S.clock > 80) kinds.push('flow', 'flow');
            const kind = kinds[Math.floor(rnd() * kinds.length)];
            const o = { kind, d, x: c + (rnd() * 2 - 1) * (hw - 26), near: 99, vx: kind === 'log' ? (rnd() < .5 ? -26 : 26) : 0, vd: kind === 'boat' ? -110 : 0, r: { weed: 14, lotus: 16, log: 9, whirl: 12, boat: 10, flow: 0 }[kind], w: kind === 'log' ? 24 : 0, push: rnd() < .5 ? -1 : 1 };
            if (kind === 'whirl') o.x = c + (rnd() < .5 ? -1 : 1) * (hw - 40) * rnd();
            S.items.push(o);
            nextAt = Math.max(140, 230 - S.clock * .5) * (.8 + rnd() * .5) + (kind === 'whirl' || kind === 'flow' ? 90 : 0);
        };

        const boat = (x, y, hull, tilt, scale = 1) => {
            g.save(); g.translate(x, y); g.rotate(tilt); g.scale(scale, scale);
            g.beginPath(); g.moveTo(0, -24); g.quadraticCurveTo(13, -8, 11, 6); g.quadraticCurveTo(8, 20, 0, 24); g.quadraticCurveTo(-8, 20, -11, 6); g.quadraticCurveTo(-13, -8, 0, -24); g.closePath();
            g.fillStyle = hull; g.fill(); g.lineWidth = 2; g.strokeStyle = C.navy; g.stroke();
            // the thatched cabin amidships
            g.fillStyle = C.gold; g.beginPath(); g.moveTo(-8, -6); g.quadraticCurveTo(0, -12, 8, -6); g.lineTo(8, 8); g.quadraticCurveTo(0, 13, -8, 8); g.closePath(); g.fill(); g.stroke();
            g.lineWidth = 1; g.beginPath(); g.moveTo(-4, -8); g.lineTo(-4, 10); g.moveTo(0, -9); g.lineTo(0, 11); g.moveTo(4, -8); g.lineTo(4, 10); g.stroke();
            g.restore();
        };
        const draw = () => {
            g.save();
            if (shake > 0 && !ctx.reduced) g.translate((rnd() - .5) * 8, (rnd() - .5) * 4);
            // the land, then the river cut through it
            g.fillStyle = C.peach; g.fillRect(-8, -8, W + 16, H + 16);
            const lo = S.d - (H - BY) - 20, hi = S.d + BY + 20;
            g.beginPath();
            for (let d = lo; d <= hi; d += 16) g.lineTo(mid(d) - half(d), sy(d));
            for (let d = hi; d >= lo; d -= 16) g.lineTo(mid(d) + half(d), sy(d));
            g.closePath(); g.fillStyle = C.water; g.fill(); g.lineWidth = 5; g.strokeStyle = C.deep; g.stroke(); g.lineWidth = 2; g.strokeStyle = C.navy; g.stroke();
            // palms and huts on the banks, ripples on the water: all fixed to the river, so they show how fast it goes
            const first = Math.floor(lo / 70);
            for (let i = first; i * 70 < hi; i++) {
                const d = i * 70, y = sy(d), side = i % 2 ? 1 : -1, bx = mid(d) + side * (half(d) + 26 + (i * 37 % 30));
                if (i % 3 === 0) { g.fillStyle = C.red; g.beginPath(); g.moveTo(bx - 13, y); g.lineTo(bx, y - 12); g.lineTo(bx + 13, y); g.closePath(); g.fill(); g.fillStyle = C.gold; g.fillRect(bx - 10, y, 20, 12); g.strokeStyle = C.navy; g.lineWidth = 1.5; g.strokeRect(bx - 10, y, 20, 12); }
                else { g.fillStyle = C.reed; for (let k = 0; k < 5; k++) { g.beginPath(); g.ellipse(bx + Math.cos(k * 1.26) * 8, y + Math.sin(k * 1.26) * 8, 9, 3.5, k * 1.26, 0, 7); g.fill(); } g.fillStyle = C.navy; g.beginPath(); g.arc(bx, y, 3, 0, 7); g.fill(); }
                g.strokeStyle = C.sky; g.lineWidth = 2; g.globalAlpha = .7;
                const rx = mid(d + 35) + ((i * 53) % 100 - 50) / 50 * (half(d + 35) - 26), ry = sy(d + 35);
                g.beginPath(); g.moveTo(rx - 9, ry); g.quadraticCurveTo(rx - 4, ry - 4, rx, ry); g.quadraticCurveTo(rx + 4, ry + 4, rx + 9, ry); g.stroke(); g.globalAlpha = 1;
            }
            S.items.forEach((o) => {
                const y = sy(o.d);
                if (y < -40 || y > H + 40) return;
                g.lineWidth = 2; g.strokeStyle = C.navy;
                if (o.kind === 'weed') {
                    g.fillStyle = C.reed; for (let k = 0; k < 6; k++) { g.beginPath(); g.ellipse(o.x + Math.cos(k * 1.05) * 8, y + Math.sin(k * 1.05) * 8, 8, 5, k * 1.05, 0, 7); g.fill(); g.stroke(); }
                    g.fillStyle = C.paper; g.beginPath(); g.arc(o.x, y, 4, 0, 7); g.fill(); g.stroke();
                } else if (o.kind === 'lotus') {
                    g.fillStyle = C.pink; for (let k = 0; k < 6; k++) { g.beginPath(); g.ellipse(o.x + Math.cos(k * 1.05 + S.clock) * 7, y + Math.sin(k * 1.05 + S.clock) * 7, 7, 3.5, k * 1.05 + S.clock, 0, 7); g.fill(); g.stroke(); }
                    g.fillStyle = C.gold; g.beginPath(); g.arc(o.x, y, 4, 0, 7); g.fill(); g.stroke();
                } else if (o.kind === 'log') {
                    g.fillStyle = C.deep; g.beginPath(); g.ellipse(o.x, y, 33, 9, 0, 0, 7); g.fill(); g.stroke();
                    g.beginPath(); g.ellipse(o.x + 26, y, 4, 6, 0, 0, 7); g.fillStyle = C.gold; g.fill(); g.stroke();
                    g.lineWidth = 1; g.beginPath(); g.moveTo(o.x - 22, y - 3); g.lineTo(o.x + 10, y - 3); g.moveTo(o.x - 16, y + 3); g.lineTo(o.x + 16, y + 3); g.stroke();
                } else if (o.kind === 'whirl') {
                    g.strokeStyle = C.paper; g.lineWidth = 2.5; g.beginPath();
                    for (let a = 0; a < 15; a += .3) { const r = 3 + a * 2.6, q = a + S.clock * 5; g.lineTo(o.x + Math.cos(q) * r, y + Math.sin(q) * r * .8); }
                    g.stroke();
                    g.fillStyle = C.night; g.beginPath(); g.arc(o.x, y, 6, 0, 7); g.fill();
                } else if (o.kind === 'boat') boat(o.x, y, C.red, Math.PI, 1);
                else {
                    // a side current: arrows on the water that show which way it carries
                    g.strokeStyle = C.paper; g.lineWidth = 3; g.globalAlpha = .85;
                    for (let k = -1; k <= 1; k++) {
                        const ax = mid(o.d) + k * 44 + ((S.clock * 60 * o.push) % 30), ay = y + (k ? 14 : -10);
                        g.beginPath(); g.moveTo(ax - 12 * o.push, ay); g.lineTo(ax + 12 * o.push, ay); g.moveTo(ax + 5 * o.push, ay - 6); g.lineTo(ax + 12 * o.push, ay); g.lineTo(ax + 5 * o.push, ay + 6); g.stroke();
                    }
                    g.globalAlpha = 1;
                }
            });
            rings.forEach((r) => { g.globalAlpha = r.life / .5; g.strokeStyle = C.paper; g.lineWidth = 2; g.beginPath(); g.arc(r.x, sy(r.d), (1 - r.life / .5) * 26 + 6, 0, 7); g.stroke(); });
            g.globalAlpha = 1;
            // the wake, and the boat (it blinks while it cannot be hurt)
            if (S.started && !sink) { g.strokeStyle = C.sky; g.lineWidth = 2; g.beginPath(); g.moveTo(S.x - 7, BY + 22); g.lineTo(S.x - 16, BY + 50); g.moveTo(S.x + 7, BY + 22); g.lineTo(S.x + 16, BY + 50); g.stroke(); }
            if (!(safe > 0 && Math.sin(safe * 24) > 0) || ctx.reduced) { g.globalAlpha = sink ? Math.max(0, 1 - sink * 1.6) : 1; boat(S.x, BY, C.deep, lean * .35 + (sink ? sink * 2 : 0), sink ? 1 - sink * .5 : 1); g.globalAlpha = 1; }
            if (S.heron && !sink) {
                // the heron on the bow: white, long neck, red beak
                g.lineWidth = 2; g.strokeStyle = C.navy; g.fillStyle = C.paper;
                g.beginPath(); g.ellipse(S.x, BY - 30, 6, 8, 0, 0, 7); g.fill(); g.stroke();
                g.beginPath(); g.moveTo(S.x + 2, BY - 36); g.quadraticCurveTo(S.x + 8, BY - 44, S.x + 3, BY - 49); g.lineWidth = 4; g.strokeStyle = C.navy; g.stroke(); g.lineWidth = 2; g.strokeStyle = C.paper; g.stroke();
                g.beginPath(); g.arc(S.x + 3, BY - 50, 3.5, 0, 7); g.fillStyle = C.paper; g.fill(); g.strokeStyle = C.navy; g.stroke();
                g.beginPath(); g.moveTo(S.x + 6, BY - 51); g.lineTo(S.x + 14, BY - 49); g.lineTo(S.x + 6, BY - 48); g.closePath(); g.fillStyle = C.red; g.fill();
            }
            // lotuses towards the heron: ten small petals at the top
            if (!S.heron && herons) { for (let i = 0; i < 10; i++) { g.beginPath(); g.arc(92 + i * 11, 20, 4, 0, 7); g.fillStyle = i < herons ? C.pink : 'rgba(19,33,44,.18)'; g.fill(); g.lineWidth = 1; g.strokeStyle = C.navy; g.stroke(); } }
            puffs.forEach((p) => { g.globalAlpha = Math.max(0, p.life / .9); g.font = '800 18px "Anek Bangla", sans-serif'; g.textAlign = 'center'; g.lineWidth = 4; g.strokeStyle = C.paper; g.strokeText(p.text, p.x, p.y); g.fillStyle = p.colour; g.fillText(p.text, p.x, p.y); });
            g.globalAlpha = 1;
            // the top: knocks left
            g.fillStyle = C.navy; g.beginPath(); g.arc(20, 20, 13, Math.PI / 2, Math.PI * 1.5); g.arc(60, 20, 13, -Math.PI / 2, Math.PI / 2); g.closePath(); g.fill();
            for (let i = 0; i < 3; i++) { g.beginPath(); g.arc(20 + i * 20, 20, 7, 0, 7); g.fillStyle = i < S.lives ? C.red : 'rgba(19,33,44,.2)'; g.fill(); g.lineWidth = 2; g.strokeStyle = C.paper; g.stroke(); }
            if (limit) { g.fillStyle = C.red; g.fillRect(0, 0, W * Math.max(0, 1 - S.clock / limit), 4); }
            g.restore();
        };

        ctx.loop((dt) => {
            shake = Math.max(0, shake - dt); safe = Math.max(0, safe - dt);
            puffs.forEach((p) => { p.life -= dt; p.y -= 26 * dt; }); puffs = puffs.filter((p) => p.life > 0);
            rings.forEach((r) => { r.life -= dt; }); rings = rings.filter((r) => r.life > 0);
            if (S.over) { if (sink) sink += dt; draw(); return; }
            if (!S.started) { draw(); return; }
            S.clock += dt;
            const s = S.clock, v = speed();
            S.d += v * dt;
            if (s >= 20 && said < 20) { said = 20; ctx.toast(t('গাছের গুঁড়ি ভেসে আসছে', 'Logs drift across now')); }
            if (s >= 40 && said < 40) { said = 40; ctx.toast(t('ঘূর্ণি! কাছে গেলে টেনে নেয়', 'Whirlpools! They pull you in')); }
            if (s >= 60 && said < 60) { said = 60; ctx.toast(t('উল্টো দিক থেকে নৌকা আসছে', 'Boats are coming the other way')); }
            if (s >= 80 && said < 80) { said = 80; ctx.toast(t('আড়াআড়ি স্রোত: তীর যেদিকে, ঠেলা সেদিকে', 'Side currents: they push the way the arrows point')); }
            // steering: the boat makes for the finger, but only as fast as a boat turns
            if (dir) target = S.x + dir * 80;
            let push = 0;
            for (const o of S.items) {
                o.d += o.vd * dt;
                if (o.vx) { o.x += o.vx * dt; const c = mid(o.d), hw = half(o.d) - 30; if (o.x < c - hw) { o.x = c - hw; o.vx = Math.abs(o.vx); } if (o.x > c + hw) { o.x = c + hw; o.vx = -Math.abs(o.vx); } }
                const dy = o.d - S.d, dx = o.x - S.x;
                if (o.kind === 'flow') { if (Math.abs(dy) < 34) push += o.push * 95; continue; }
                if (o.kind === 'whirl') { const far = Math.hypot(dx, dy); if (far < 78 && far > 1) push += (dx / far) * (78 - far) * 2.6; }
                // fair boxes: the boat is a slim shape (10 wide each side, 20 long each way), the things a little smaller than drawn
                const gapX = Math.abs(dx) - HALF - o.r - o.w, gapY = Math.abs(dy) - 20 - (o.kind === 'boat' ? 20 : o.r);
                if (gapY < 0) o.near = Math.min(o.near, gapX);
                if (o.kind === 'lotus') {
                    if (!o.got && gapX < 6 && gapY < 6) { o.got = true; lotus++; bonus += 2;
                        if (!S.heron && ++herons >= 10) { S.heron = true; const came = t(digits(10) + 'টা পদ্ম: একটা বক এসে বসল। পরের ধাক্কাটা ও নেবে', '10 lotuses: a heron has landed. It takes the next knock'); ctx.toast(came, 'is-good'); ctx.announce(came); ctx.sound('win'); } puff(o.x, BY - 30, '+' + digits(2), C.red); rings.push({ x: o.x, d: o.d, life: .5 }); ctx.sound('pop'); ctx.haptic(10); }
                } else if (!o.hit && gapX < 0 && gapY < 0) {
                    o.hit = true;
                    knock({ weed: t('কচুরিপানায় আটকাল!', 'Caught in the water weed!'), log: t('গুঁড়িতে ধাক্কা!', 'Hit a log!'), whirl: t('ঘূর্ণিতে পড়ল!', 'Into the whirlpool!'), boat: t('নৌকায় নৌকায় ধাক্কা!', 'Boats bumped!') }[o.kind]);
                } else if (!o.passed && dy < -44) {
                    o.passed = true;
                    if (!o.hit && o.near < 9) { puff(S.x, BY - 34, t('একটুর জন্য!', 'So close!')); ctx.haptic(20); }
                }
            }
            S.items = S.items.filter((o) => !o.got && o.d - S.d > -(H - BY) - 60);
            const want = Math.min(W - 12, Math.max(12, target)), step = Math.max(-340 * dt, Math.min(340 * dt, (want - S.x) * Math.min(1, dt * 14)));
            S.x += step + push * dt;
            lean += (Math.max(-1, Math.min(1, (dt ? step / dt : 0) / 200)) - lean) * Math.min(1, dt * 8);
            // the banks
            const c = mid(S.d + 6), room = half(S.d + 6) - HALF - Math.abs(S.x - c);
            if (room < 0) { S.x = c + Math.sign(S.x - c) * (half(S.d + 6) - HALF - 2); knock(t('পাড়ে ধাক্কা!', 'Hit the bank!')); }
            else if (room < 6 && safe <= 0 && s - bankSaid > 3) { bankSaid = s; puff(S.x, BY - 34, t('পাড় ঘেঁষে!', 'Scraping the bank!')); }
            if ((nextAt -= v * dt) <= 0) spawn();
            tally();
            if (limit && s >= limit) end();
            draw();
        });
        ctx.score(0); draw();
        return { redraw: () => { ctx.score(S.score); draw(); } };   // the digits switch: the bar and the picture in the other digits
    };
    return { init: play(0), short: play(50) };
})());
