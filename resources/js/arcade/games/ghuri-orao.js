/* D494: ঘুড়ি ওড়াও (Fly the Kite). Hold to let the kite climb, let go and it sinks; fly it through the gap between
   the storm cloud above and the rooftop or the wire-pole below. Endless; one snag ends the run ("ভোকাট্টা!").
   One canvas, shapes only, logo palette only. The curve is fixed and the same for everyone (said on the page):
   the gap narrows and the wind quickens with time (the first gates are wide, the first three seconds forgive a fall); gusts from 30 s, bobbing clouds from 60 s, crows from 90 s,
   twin gates from 120 s. Finger or mouse: hold anywhere on the stage. Keys: Space or ↑ held. */

hpArcade.mount('ghuri-orao', (() => {
    const play = (limit) => (stage, ctx) => {
        const { t, el, digits } = ctx;
        const C = { sky: '#DDF1FA', navy: '#13212C', red: '#CB1B32', gold: '#EFC08D', deep: '#E39A6A', peach: '#FBEBD8', pink: '#F08D90', paper: '#FFFBF4', blue: '#7CCBEE' };
        ctx.css(`
            .go { position: relative; margin-inline: auto; width: min(100%, calc(min(66vh, 36rem) * 360 / 500)); }
            .go canvas { display: block; width: 100%; height: auto; border-radius: 1rem; touch-action: none; cursor: pointer; }
            .go-hint { position: absolute; inset: auto 0 30%; margin: 0 auto; width: fit-content; max-width: 86%; border: 2px solid var(--color-navy); border-radius: 999px; background: var(--color-paper); padding: .4rem 1rem; text-align: center; font-weight: 700; color: var(--color-navy); pointer-events: none; }
        `);
        const W = 360, H = 500, KX = 96, R = 10, FLOOR = H - 30, GW = 54;
        const dpr = Math.min(2, window.devicePixelRatio || 1);
        const cv = el('canvas', { width: W * dpr, height: H * dpr, role: 'img', tabindex: '0', 'aria-label': t('ঘুড়ি ওড়ানোর খেলা: স্পেস বোতাম চেপে রাখলে ঘুড়ি ওঠে, ছাড়লে নামে', 'Kite game: hold Space to climb, let go to sink') });
        const g = cv.getContext('2d');
        g.scale(dpr, dpr);
        const hint = el('p', { class: 'go-hint', text: t('চেপে ধরলে ওঠে, ছাড়লে নামে', 'Hold to climb, let go to sink') });
        stage.append(el('div', { class: 'go' }, [cv, hint]));

        const rnd = ctx.random();
        const S = { y: 220, vy: 0, hold: false, score: 0, clock: 0, started: false, over: false, gates: [], stars: [], gusts: [], crows: [] };
        if (ctx.test) cv.hp = S;                 // a play-test bot reads the run's state here; never set for a player
        let puffs = [], sparks = [], scroll = 0, lastC = 240, fall = 0, said = 0, shake = 0, bestSaid = false;
        const best = ctx.best();
        const hit = ctx.milestones([10, 25, 50, 100, 200, 400]);
        const speed = () => Math.min(235, 130 + S.clock * .7);
        // the first gates are wide open: a first-timer gets the feel of the kite before it matters
        const gapH = () => Math.max(116, (S.clock < 7 ? 216 : 176) - S.clock * .4);
        const puff = (x, y, text, colour = C.red) => puffs.push({ x, y, text, colour, life: .9 });
        const burst = (x, y, colour) => { if (!ctx.reduced) for (let i = 0; i < 8; i++) sparks.push({ x, y, vx: Math.cos(i * .785) * 90, vy: Math.sin(i * .785) * 90, life: .4, colour }); };

        const begin = () => { if (!S.started && !S.over) { S.started = true; hint.remove(); ctx.start(); } };
        const press = (e) => { e?.preventDefault?.(); begin(); S.hold = true; };
        const lift = () => { S.hold = false; };
        ctx.on(cv, 'pointerdown', press);
        ['pointerup', 'pointercancel', 'blur'].forEach((ev) => ctx.on(window, ev, lift));
        ctx.keys({ ' ': press, ArrowUp: press, w: press });
        ctx.on(document, 'keyup', (e) => { if ([' ', 'ArrowUp', 'w', 'W'].includes(e.key)) lift(); });

        const add = (n, x, y, text) => {
            S.score += n; ctx.score(S.score); hit(S.score);
            if (text) puff(x, y, text);
            if (best && !bestSaid) {
                if (S.score > best) { bestSaid = true; ctx.toast(t('নিজের সেরা পেরোলেন!', 'Past your best!'), 'is-good'); }
                else if (best - S.score === 3 && said !== S.score) { said = S.score; ctx.near(t('আর ' + digits(3) + ' হলেই নিজের সেরা!', 'Just 3 more to your best!')); }
            }
        };
        const news = (at, text) => { if (S.clock >= at && S.clock - at < .1 && said !== -at) { said = -at; ctx.toast(text); ctx.announce(text); } };

        const gate = (x, shift) => {
            const gh = gapH();
            const lo = 36 + gh / 2, hi = FLOOR - 26 - gh / 2;
            // the next gap is never further up or down than the kite can travel on the way there
            const c = Math.min(hi, Math.max(lo, lastC + (rnd() * 2 - 1) * (shift ?? 150)));
            lastC = c;
            const gt = { x, c, gh, kind: rnd() < .35 ? 'pole' : 'roof', bob: S.clock > 60 && rnd() < .5 ? 10 + rnd() * 14 : 0, ph: rnd() * 6, passed: false, near: 99, tone: rnd() < .5 };
            S.gates.push(gt);
            if (rnd() < .55) S.stars.push({ x: x + GW / 2, y: c + (rnd() - .5) * (gh - 70), gate: gt, off: 0 });
            return gt;
        };
        const edges = (gt) => { const o = gt.bob ? Math.sin(S.clock * 1.6 + gt.ph) * gt.bob : 0; return [gt.c - gt.gh / 2 + o, gt.c + gt.gh / 2 + o]; };
        const spawn = () => {
            const last = S.gates[S.gates.length - 1];
            const x = last ? last.x + 218 : W + 60;
            if (x > W + 240) return;
            const gt = gate(x);
            if (S.clock > 120 && rnd() < .3) gate(x + 150, 46).twin = true;               // a twin gate close behind, nearly level
            else if (S.clock > 30 && rnd() < .45) S.gusts.push({ x: x + GW + 30, w: 96, up: lastC > H / 2 ? (rnd() < .7) : (rnd() < .3) });
            else if (S.clock > 90 && rnd() < .5) S.crows.push({ x: W + 320 + rnd() * 60, y: gt.c + (rnd() - .5) * 60, warn: 1 });
        };

        const end = () => {
            if (S.over) return;
            S.over = true; fall = .001; shake = .3;
            ctx.sound('bad'); ctx.haptic(70);
            ctx.later(() => ctx.finish({
                score: S.score, won: S.score > 0, detail: { secs: Math.round(S.clock) },
                stars: S.score >= 75 ? 3 : S.score >= 30 ? 2 : S.score >= 10 ? 1 : 0,
                title: limit && S.clock >= limit ? t('সময় শেষ!', 'Time!') : best !== null && S.score > best ? null : t('ভোকাট্টা!', 'Kite down!'),
                text: t(digits(Math.round(S.clock)) + ' সেকেন্ড উড়েছে আপনার ঘুড়ি', 'Your kite flew for ' + Math.round(S.clock) + ' seconds'),
                card: t('ঘুড়ি উড়িয়েছি', 'Kite flown'),
            }), limit && S.clock >= limit ? 50 : 650);
        };
        const touches = (rx, ry, rw, rh) => { const dx = KX - Math.max(rx, Math.min(KX, rx + rw)), dy = S.y - Math.max(ry, Math.min(S.y, ry + rh)); return dx * dx + dy * dy < R * R; };

        const cloud = (x, y, w, fill, line) => {
            g.beginPath();
            g.arc(x + w * .2, y, w * .2, 0, 7); g.arc(x + w * .5, y - w * .06, w * .26, 0, 7); g.arc(x + w * .8, y, w * .2, 0, 7);
            g.fillStyle = fill; g.fill();
            if (line) { g.strokeStyle = line; g.lineWidth = 2; g.stroke(); g.fill(); }
        };
        const drawGate = (gt) => {
            const [top, bot] = edges(gt), x = gt.x;
            // above: a storm cloud hanging down
            g.fillStyle = C.navy; g.fillRect(x + 4, 0, GW - 8, top - 12);
            cloud(x - 6, top - 12, GW + 12, C.navy, C.paper);
            g.fillStyle = C.gold; g.beginPath(); g.moveTo(x + 30, top - 40); g.lineTo(x + 20, top - 24); g.lineTo(x + 28, top - 24); g.lineTo(x + 22, top - 10); g.lineTo(x + 36, top - 30); g.lineTo(x + 28, top - 30); g.closePath(); g.fill();
            g.lineWidth = 2.5; g.strokeStyle = C.navy;
            if (gt.kind === 'pole') {
                // below: a light pole with its wires
                g.fillStyle = C.deep; g.fillRect(x + 20, bot + 6, 14, H); g.strokeRect(x + 20, bot + 6, 14, H);
                g.fillStyle = C.navy; g.fillRect(x, bot, GW, 7);
                g.lineWidth = 1.5; g.beginPath(); g.moveTo(x + 6, bot + 7); g.quadraticCurveTo(x + 12, bot + 20, x + 20, bot + 22); g.moveTo(x + GW - 6, bot + 7); g.quadraticCurveTo(x + GW - 12, bot + 20, x + GW - 20, bot + 22); g.stroke();
            } else {
                // below: a house with its roof-top room and water tank
                g.fillStyle = gt.tone ? C.peach : C.gold; g.fillRect(x, bot + 8, GW, H); g.strokeRect(x, bot + 8, GW, H);
                g.fillStyle = C.red; g.fillRect(x - 3, bot, GW + 6, 9); g.strokeRect(x - 3, bot, GW + 6, 9);
                g.fillStyle = C.navy; for (let wy = bot + 24; wy < FLOOR; wy += 30) { g.fillRect(x + 9, wy, 12, 14); g.fillRect(x + 33, wy, 12, 14); }
            }
        };
        const kite = () => {
            g.save(); g.translate(KX, S.y);
            // the string, down to the hand off the picture
            g.strokeStyle = C.navy; g.lineWidth = 1.2; g.beginPath(); g.moveTo(0, 4); g.quadraticCurveTo(-40, 60 + S.vy * .1, -KX - 10, H - S.y + 40); g.stroke();
            g.rotate(fall ? fall * 5 : Math.max(-.5, Math.min(.5, S.vy / 500)) + .2);
            // the tail: two ribbons that wave
            g.lineWidth = 3; g.strokeStyle = C.red; g.beginPath(); g.moveTo(-12, 12);
            for (let i = 1; i <= 4; i++) g.lineTo(-12 - i * 7, 12 + i * 6 + Math.sin(scroll / 14 + i) * 3);
            g.stroke();
            g.beginPath(); g.moveTo(0, -17); g.lineTo(15, 0); g.lineTo(0, 17); g.lineTo(-15, 0); g.closePath();
            g.fillStyle = C.red; g.fill();
            g.save(); g.clip(); g.fillStyle = C.gold; g.fillRect(-16, 0, 32, 18); g.fillStyle = C.paper; g.beginPath(); g.arc(0, 0, 5, 0, 7); g.fill(); g.restore();
            g.lineWidth = 2.2; g.strokeStyle = C.navy; g.stroke();
            g.lineWidth = 1.2; g.beginPath(); g.moveTo(0, -17); g.lineTo(0, 17); g.moveTo(-15, 0); g.quadraticCurveTo(0, -9, 15, 0); g.stroke();
            g.restore();
        };
        const draw = () => {
            g.save();
            if (shake > 0 && !ctx.reduced) g.translate((rnd() - .5) * 8, (rnd() - .5) * 6);
            g.fillStyle = C.sky; g.fillRect(-8, -8, W + 16, H + 16);
            g.fillStyle = C.gold; g.beginPath(); g.arc(300, 64, 26, 0, 7); g.fill();
            // what is only scenery is pale: far clouds and far roofs never look like something to dodge
            g.globalAlpha = .6; for (let i = 0; i < 4; i++) cloud(((i * 130 - scroll * .15) % 520 + 520) % 520 - 90, 60 + (i * 67) % 150, 70 + (i % 2) * 24, C.paper);
            // the far roofs
            g.globalAlpha = .35; g.fillStyle = C.blue;
            for (let i = 0; i < 9; i++) { const bx = ((i * 52 - scroll * .35) % 468 + 468) % 468 - 54; g.fillRect(bx, FLOOR - 34 - (i * 37) % 46, 46, 90); }
            g.globalAlpha = 1;
            S.gusts.forEach((u) => {
                g.strokeStyle = C.navy; g.globalAlpha = .55; g.lineWidth = 2.5;
                for (let i = 0; i < 9; i++) {
                    const gx = u.x + 10 + (i % 3) * 34, gy = ((i * 53 + (u.up ? -1 : 1) * S.clock * 150) % (FLOOR - 40) + (FLOOR - 40)) % (FLOOR - 40) + 20, d = u.up ? -1 : 1;
                    g.beginPath(); g.moveTo(gx, gy - 12 * d); g.lineTo(gx, gy + 12 * d); g.moveTo(gx - 6, gy + 5 * d); g.lineTo(gx, gy + 12 * d); g.lineTo(gx + 6, gy + 5 * d); g.stroke();
                }
                g.globalAlpha = 1;
            });
            S.gates.forEach(drawGate);
            // the gate that beats the player's own best carries a flag: something to fly past
            const flagged = best && !bestSaid && S.score >= best - 1 ? S.gates.find((q) => !q.passed) : null;
            if (flagged) { const fx = flagged.x + GW / 2, fy = edges(flagged)[1]; g.fillStyle = C.paper; g.strokeStyle = C.navy; g.lineWidth = 2; g.beginPath(); g.moveTo(fx - 34, fy + 14); g.lineTo(fx + 34, fy + 14); g.lineTo(fx + 34, fy + 36); g.lineTo(fx - 34, fy + 36); g.closePath(); g.fill(); g.stroke(); g.fillStyle = C.red; g.font = '800 13px "Anek Bangla", sans-serif'; g.textAlign = 'center'; g.fillText(t('সেরা ' + digits(best), 'Best ' + best), fx, fy + 30); }
            S.stars.forEach((s) => {
                g.save(); g.translate(s.x, s.y + Math.sin(S.clock * 3 + s.x) * 3); g.rotate(S.clock);
                g.beginPath(); for (let i = 0; i < 10; i++) { const r = i % 2 ? 5 : 11; g.lineTo(Math.sin(i * .628) * r, -Math.cos(i * .628) * r); } g.closePath();
                g.fillStyle = C.gold; g.fill(); g.lineWidth = 2; g.strokeStyle = C.navy; g.stroke(); g.restore();
            });
            S.crows.forEach((c) => {
                if (c.x > W + 8) { if (c.x < W + 190) { g.fillStyle = C.red; g.beginPath(); g.arc(W - 16, c.y, 11, 0, 7); g.fill(); g.fillStyle = '#fff'; g.font = '800 16px sans-serif'; g.textAlign = 'center'; g.fillText('!', W - 16, c.y + 6); } return; }
                const flap = Math.sin(S.clock * 16) * 7;
                g.fillStyle = C.navy; g.beginPath(); g.ellipse(c.x, c.y, 11, 6, 0, 0, 7); g.fill();
                g.beginPath(); g.moveTo(c.x - 2, c.y); g.lineTo(c.x + 8, c.y - 8 - flap); g.lineTo(c.x + 10, c.y); g.fill();
                g.fillStyle = C.gold; g.beginPath(); g.moveTo(c.x - 10, c.y - 2); g.lineTo(c.x - 17, c.y + 1); g.lineTo(c.x - 10, c.y + 3); g.fill();
            });
            // the ground: tree tops and a parapet where a kite gets caught
            g.fillStyle = C.navy; g.fillRect(-8, FLOOR, W + 16, 40);
            for (let i = 0; i < 12; i++) { g.beginPath(); g.arc(((i * 34 - scroll) % 408 + 408) % 408 - 20, FLOOR + 2, 14 + (i % 3) * 3, Math.PI, 0); g.fill(); }
            kite();
            sparks.forEach((p) => { g.globalAlpha = p.life / .4; g.fillStyle = p.colour; g.fillRect(p.x - 2, p.y - 2, 4, 4); });
            puffs.forEach((p) => { g.globalAlpha = Math.max(0, p.life / .9); g.fillStyle = p.colour; g.font = '800 19px "Anek Bangla", sans-serif'; g.textAlign = 'center'; g.fillText(p.text, p.x, p.y); });
            g.globalAlpha = 1;
            if (limit && S.started) { g.fillStyle = C.navy; g.fillRect(12, 10, W - 24, 6); g.fillStyle = C.red; g.fillRect(12, 10, (W - 24) * Math.max(0, 1 - S.clock / limit), 6); }
            g.restore();
        };

        ctx.loop((dt) => {
            shake = Math.max(0, shake - dt);
            puffs.forEach((p) => { p.life -= dt; p.y -= 30 * dt; }); puffs = puffs.filter((p) => p.life > 0);
            sparks.forEach((p) => { p.life -= dt; p.x += p.vx * dt; p.y += p.vy * dt; }); sparks = sparks.filter((p) => p.life > 0);
            if (S.over) { fall += dt; S.vy += 900 * dt; S.y = Math.min(FLOOR + 6, S.y + S.vy * dt); draw(); return; }
            if (!S.started) { S.y = 220 + Math.sin(performance.now() / 400) * 8; scroll += 40 * dt; draw(); return; }
            S.clock += dt;
            const v = speed(), dx = v * dt;
            scroll += dx;
            news(30, t('হাওয়ার ঝাপটা আসছে: তীর দেখে সামলান', 'Gusts ahead: watch the arrows'));
            news(60, t('মেঘ এবার ওঠানামা করবে', 'The clouds bob up and down now'));
            news(90, t('কাক আসছে! লাল চিহ্ন দেখুন', 'Crows! Watch for the red mark'));
            news(120, t('এবার জোড়া বাধা', 'Twin gates now'));
            let push = 0;
            S.gusts.forEach((u) => { u.x -= dx; if (KX > u.x && KX < u.x + u.w) push = u.up ? -520 : 420; });
            S.vy = Math.max(-270, Math.min(300, S.vy + ((S.hold ? -980 : 720) + push) * dt));
            // the first three seconds forgive: a kite let go too long is lifted off the tree tops by a breath of wind
            if (S.clock < 3 && S.y > FLOOR - 110 && S.vy > -80) S.vy = -80;
            S.y += S.vy * dt;
            if (S.y < R + 2) { S.y = R + 2; S.vy = Math.max(0, S.vy); }
            if (S.y > FLOOR - R + 2) { end(); }
            for (const gt of S.gates) {
                gt.x -= dx;
                const [top, bot] = edges(gt);
                if (gt.x < KX + R && gt.x + GW > KX - R) {
                    gt.near = Math.min(gt.near, S.y - R - top, bot - S.y - R);
                    const px = gt.kind === 'pole' ? gt.x + 20 : gt.x + 3, pw = gt.kind === 'pole' ? 14 : GW - 6;
                    if (touches(gt.x + 5, -40, GW - 10, top + 36) || touches(px, bot + 9, pw, H) || touches(gt.x + 2, bot + 2, GW - 4, 6)) end();
                }
                if (!gt.passed && gt.x + GW < KX - R && !S.over) {
                    gt.passed = true;
                    const brave = gt.near < 7;
                    add(brave ? 2 : 1, KX + 30, S.y - 22, brave ? t('একটুর জন্য! +' + digits(2), 'So close! +2') : '+' + digits(1));
                    ctx.sound(brave ? 'good' : 'tap'); ctx.haptic(brave ? 20 : 6);
                }
            }
            S.stars.forEach((s) => {
                s.x -= dx;
                if (!s.got && Math.hypot(s.x - KX, s.y - S.y) < 24) { s.got = true; add(2, s.x, s.y - 14, '+' + digits(2)); burst(s.x, s.y, C.gold); ctx.sound('pop'); ctx.haptic(10); }
            });
            S.crows.forEach((c) => { c.x -= dx + 95 * dt; if (Math.hypot(c.x - KX, c.y - S.y) < R + 8) end(); });
            S.gates = S.gates.filter((q) => q.x > -80); S.stars = S.stars.filter((s) => !s.got && s.x > -20);
            S.gusts = S.gusts.filter((u) => u.x > -120); S.crows = S.crows.filter((c) => c.x > -30);
            spawn();
            if (limit && S.clock >= limit) end();
            draw();
        });
        ctx.score(0); draw();
        return { redraw: () => { ctx.score(S.score); draw(); } };   // the digits switch: the bar and the picture in the other digits
    };
    return { init: play(0), short: play(50) };
})());
