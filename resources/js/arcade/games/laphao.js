/* D494: লাফিয়ে চলো (Jump). A rabbit runs along a village path at night; one tap makes it jump, a longer press a higher
   jump. Stones, pots and puddles are jumped over; a low-flying owl is run under. One bump ends the run. Endless.
   One canvas, shapes only, logo palette only. The curve is fixed and the same for everyone (said on the page): the
   rabbit runs faster with time (210 → 400); puddles from 30 s, owls from 60 s, pairs of things from 90 s, rolling
   pumpkins from 120 s. Finger or mouse: tap or hold anywhere. Keys: Space or ↑. */

hpArcade.mount('laphao', (() => {
    const play = (limit) => (stage, ctx) => {
        const { t, el, digits } = ctx;
        const C = { sky: '#DDF1FA', navy: '#13212C', night: '#12304A', red: '#CB1B32', gold: '#EFC08D', deep: '#E39A6A', peach: '#FBEBD8', pink: '#F08D90', paper: '#FFFBF4', blue: '#7CCBEE' };
        ctx.css(`
            .lf { position: relative; margin-inline: auto; width: min(100%, calc(min(64vh, 34rem) * 360 / 440)); }
            .lf canvas { display: block; width: 100%; height: auto; border-radius: 1rem; touch-action: none; cursor: pointer; }
            .lf-hint { position: absolute; inset: 34% 0 auto; margin: 0 auto; width: fit-content; max-width: 86%; border-radius: 999px; background: var(--color-paper); padding: .4rem 1rem; text-align: center; font-weight: 700; color: var(--color-navy); pointer-events: none; }
        `);
        const W = 360, H = 440, GROUND = 350, RX = 74;
        const dpr = Math.min(2, window.devicePixelRatio || 1);
        const cv = el('canvas', { width: W * dpr, height: H * dpr, role: 'img', tabindex: '0', 'aria-label': t('লাফানোর খেলা: স্পেস টিপলে খরগোশ লাফায়, চেপে রাখলে উঁচু লাফ', 'Jumping game: Space makes the rabbit jump; hold for a higher jump') });
        const g = cv.getContext('2d');
        g.scale(dpr, dpr);
        const hint = el('p', { class: 'lf-hint', text: t('টোকায় লাফ, চেপে রাখলে উঁচু লাফ', 'Tap to jump, hold for a higher jump') });
        stage.append(el('div', { class: 'lf' }, [cv, hint]));

        const rnd = ctx.random();
        const S = { y: 0, vy: 0, air: false, hold: false, score: 0, clock: 0, things: [], carrots: [], started: false, over: false };
        if (ctx.test) cv.hp = S;                 // a play-test bot reads the run's state here; never set for a player
        let held = 0, buffer = 0, scroll = 0, nextAt = 300, puffs = [], dust = [], squash = 0, shake = 0, said = 0, bestSaid = false, nearSaid = false, tumble = 0;
        const best = ctx.best();
        const hit = ctx.milestones([10, 25, 50, 100, 200, 400]);
        const speed = () => Math.min(400, 210 + S.clock * 1.6);
        const puff = (x, y, text, colour = C.gold) => puffs.push({ x, y, text, colour, life: .9 });

        const begin = () => { if (!S.started && !S.over) { S.started = true; hint.remove(); ctx.start(); } };
        const press = (e) => { if (e?.repeat) return; e?.preventDefault?.(); begin(); S.hold = true; buffer = .18; };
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
                else if (best - S.score <= 3 && !nearSaid) { nearSaid = true; ctx.near(t('আর ' + digits(best - S.score + 1) + ' হলেই নতুন সেরা!', (best - S.score + 1) + ' more for a new best!')); }
            }
        };
        /* what stands in the way: [width, height, how high its foot is above the path] */
        const KIND = { stone: [28, 24, 0], pot: [30, 44, 0], puddle: [64, 6, 0], owl: [34, 22, 50], pumpkin: [28, 28, 0] };
        const thing = (kind, x) => { const [w, h, up] = KIND[kind]; S.things.push({ kind, x, w, h, up, near: 99, vx: kind === 'pumpkin' ? 90 : kind === 'owl' ? 40 : 0 }); return w; };
        const spawn = () => {
            const kinds = ['stone', 'stone', 'pot'];
            if (S.clock > 30) kinds.push('puddle', 'puddle');
            if (S.clock > 60) kinds.push('owl', 'owl');
            if (S.clock > 120) kinds.push('pumpkin', 'pumpkin');
            const kind = kinds[Math.floor(rnd() * kinds.length)];
            let x = W + 40;
            x += thing(kind, x);
            // a pair: a second thing one clean hop further on (never after an owl, a puddle or a pumpkin: those need their own room)
            const pair = S.clock > 90 && rnd() < .35 && (kind === 'stone' || kind === 'pot');
            if (pair) thing('stone', x + speed() * .62);
            else if (kind !== 'owl' && rnd() < .5) S.carrots.push({ x: W + 40 + KIND[kind][0] / 2, y: GROUND - 84 - rnd() * 20 });
            nextAt = speed() * (1.05 + rnd() * .7) + (kind === 'puddle' ? 40 : 0) + (pair ? speed() * .62 + 30 : 0);
        };
        const end = () => {
            if (S.over) return;
            S.over = true; shake = .3; tumble = .001;
            const timeUp = limit && S.clock >= limit;
            if (!timeUp) { ctx.sound('bad'); ctx.haptic(70); S.vy = -380; }
            ctx.later(() => ctx.finish({
                score: S.score, won: S.score > 0, detail: { secs: Math.round(S.clock) },
                stars: S.score >= 100 ? 3 : S.score >= 40 ? 2 : S.score >= 15 ? 1 : 0,
                title: timeUp ? t('সময় শেষ!', 'Time!') : best !== null && S.score > best ? null : t('হোঁচট!', 'Tripped!'),
                text: t(digits(Math.round(S.clock)) + ' সেকেন্ড দৌড়েছে আপনার খরগোশ', 'Your rabbit ran for ' + Math.round(S.clock) + ' seconds'),
                card: t('লাফিয়ে পেরিয়েছি', 'Jumped clear'),
            }), timeUp ? 50 : 650);
        };

        const rabbit = () => {
            const run = S.air ? 0 : Math.sin(scroll / 9), sq = squash > 0 ? squash * 2 : 0;
            g.save(); g.translate(RX, GROUND - S.y);
            if (tumble) g.rotate(-tumble * 7);
            g.scale(1 + sq * .25, 1 - sq * .25);
            g.lineWidth = 2; g.strokeStyle = C.navy; g.fillStyle = C.paper;
            // the legs
            g.beginPath(); g.ellipse(-8 + run * 5, -4, 7, 4, S.air ? -.6 : 0, 0, 7); g.fill(); g.stroke();
            g.beginPath(); g.ellipse(8 - run * 5, -4, 6, 4, S.air ? .5 : 0, 0, 7); g.fill(); g.stroke();
            // the tail, the body, the head, the ears
            g.beginPath(); g.arc(-15, -16, 5, 0, 7); g.fill(); g.stroke();
            g.beginPath(); g.ellipse(0, -15, 14, 11, 0, 0, 7); g.fill(); g.stroke();
            const tilt = Math.max(-.5, Math.min(.5, -S.vy / 1200));
            g.save(); g.translate(8, -30); g.rotate(-.5 + tilt);
            g.beginPath(); g.ellipse(-3, -11, 3.5, 11, 0, 0, 7); g.fill(); g.stroke();
            g.beginPath(); g.ellipse(4, -10, 3.5, 11, .25, 0, 7); g.fill(); g.stroke();
            g.fillStyle = C.pink; g.beginPath(); g.ellipse(4, -10, 1.5, 7, .25, 0, 7); g.fill();
            g.restore();
            g.fillStyle = C.paper; g.beginPath(); g.arc(10, -27, 9, 0, 7); g.fill(); g.stroke();
            g.fillStyle = C.navy; g.beginPath(); g.arc(13, -29, 1.8, 0, 7); g.fill();
            g.fillStyle = C.pink; g.beginPath(); g.arc(19, -25, 1.8, 0, 7); g.fill();
            g.restore();
        };
        const drawThing = (o) => {
            const x = o.x, y = GROUND - o.up;
            g.lineWidth = 2; g.strokeStyle = C.paper;
            if (o.kind === 'stone') { g.fillStyle = C.blue; g.beginPath(); g.moveTo(x, y); g.quadraticCurveTo(x + 2, y - 26, x + 14, y - 24); g.quadraticCurveTo(x + 28, y - 22, x + 28, y); g.closePath(); g.fill(); g.stroke(); }
            else if (o.kind === 'pot') {
                g.fillStyle = C.deep; g.beginPath(); g.ellipse(x + 15, y - 13, 15, 13, 0, 0, 7); g.fill(); g.stroke();
                g.fillStyle = C.gold; g.beginPath(); g.ellipse(x + 15, y - 33, 11, 10, 0, 0, 7); g.fill(); g.stroke();
                g.fillStyle = C.red; g.fillRect(x + 8, y - 46, 14, 4);
            } else if (o.kind === 'puddle') { g.fillStyle = C.blue; g.beginPath(); g.ellipse(x + 32, y + 3, 32, 7, 0, 0, 7); g.fill(); g.stroke(); g.strokeStyle = C.sky; g.beginPath(); g.moveTo(x + 14, y + 2); g.lineTo(x + 30, y + 2); g.moveTo(x + 36, y + 5); g.lineTo(x + 48, y + 5); g.stroke(); }
            else if (o.kind === 'owl') {
                const flap = Math.sin(S.clock * 14) * 9;
                g.fillStyle = C.gold; g.beginPath(); g.moveTo(x + 6, y - 12); g.lineTo(x - 8, y - 16 - flap); g.lineTo(x + 12, y - 4); g.moveTo(x + 28, y - 12); g.lineTo(x + 42, y - 16 - flap); g.lineTo(x + 22, y - 4); g.fill(); g.stroke();
                g.beginPath(); g.ellipse(x + 17, y - 11, 12, 11, 0, 0, 7); g.fill(); g.stroke();
                g.fillStyle = C.paper; g.beginPath(); g.arc(x + 12, y - 13, 4, 0, 7); g.arc(x + 22, y - 13, 4, 0, 7); g.fill();
                g.fillStyle = C.navy; g.beginPath(); g.arc(x + 12, y - 13, 1.8, 0, 7); g.arc(x + 22, y - 13, 1.8, 0, 7); g.fill();
                g.fillStyle = C.red; g.beginPath(); g.moveTo(x + 15, y - 9); g.lineTo(x + 19, y - 9); g.lineTo(x + 17, y - 5); g.fill();
            } else {
                g.save(); g.translate(x + 14, y - 14); g.rotate(-scroll / 22);
                g.fillStyle = C.deep; g.beginPath(); g.arc(0, 0, 14, 0, 7); g.fill(); g.stroke();
                g.strokeStyle = C.navy; g.lineWidth = 1.5; g.beginPath(); g.ellipse(0, 0, 6, 14, 0, 0, 7); g.moveTo(0, -14); g.lineTo(0, 14); g.stroke();
                g.restore();
            }
        };
        const draw = () => {
            g.save();
            if (shake > 0 && !ctx.reduced) g.translate((rnd() - .5) * 8, (rnd() - .5) * 5);
            g.fillStyle = C.night; g.fillRect(-8, -8, W + 16, H + 16);
            // the moon and a few stars
            g.fillStyle = C.gold; g.beginPath(); g.arc(292, 70, 24, 0, 7); g.fill(); g.fillStyle = C.night; g.beginPath(); g.arc(283, 63, 20, 0, 7); g.fill();
            g.fillStyle = C.sky; for (let i = 0; i < 14; i++) g.fillRect((i * 137) % 350 + 4, (i * 71 + i * i * 13) % 190 + 14, 2, 2);
            // far hills, then the huts and palms along the path
            g.fillStyle = C.navy;
            for (let i = 0; i < 4; i++) { const hx = ((i * 190 - scroll * .12) % 760 + 760) % 760 - 200; g.beginPath(); g.ellipse(hx + 100, GROUND, 150, 90 + (i % 2) * 30, 0, Math.PI, 0); g.fill(); }
            g.fillStyle = C.night; g.strokeStyle = 'rgba(124,203,238,.3)'; g.lineWidth = 2;
            for (let i = 0; i < 5; i++) {
                const bx = ((i * 150 - scroll * .4) % 750 + 750) % 750 - 120;
                if (i % 2) { g.fillRect(bx, GROUND - 40, 50, 40); g.beginPath(); g.moveTo(bx - 10, GROUND - 38); g.lineTo(bx + 25, GROUND - 66); g.lineTo(bx + 60, GROUND - 38); g.closePath(); g.fill(); g.stroke(); g.fillStyle = C.gold; g.fillRect(bx + 20, GROUND - 24, 10, 12); g.fillStyle = C.night; }
                else { g.fillRect(bx + 20, GROUND - 80, 5, 80); for (let k = 0; k < 5; k++) { g.beginPath(); g.ellipse(bx + 22 + Math.cos(k * 1.2 + .4) * 16, GROUND - 82 + Math.sin(k * 1.2 + .4) * -8, 18, 5, k * 1.2 + .4, 0, 7); g.fill(); } }
            }
            // the path
            g.fillStyle = C.deep; g.fillRect(-8, GROUND, W + 16, H); g.fillStyle = C.gold; g.fillRect(-8, GROUND, W + 16, 5);
            g.fillStyle = C.navy; for (let i = 0; i < 10; i++) { const px = ((i * 47 - scroll) % 470 + 470) % 470 - 20; g.globalAlpha = .35; g.fillRect(px, GROUND + 18 + (i * 29) % 56, 10, 3); } g.globalAlpha = 1;
            S.carrots.forEach((c) => {
                g.save(); g.translate(c.x, c.y + Math.sin(S.clock * 4 + c.x) * 3); g.rotate(.5);
                g.fillStyle = C.red; g.beginPath(); g.moveTo(-6, -8); g.lineTo(6, -8); g.lineTo(0, 12); g.closePath(); g.fill(); g.lineWidth = 1.5; g.strokeStyle = C.paper; g.stroke();
                g.strokeStyle = C.blue; g.lineWidth = 2.5; g.beginPath(); g.moveTo(-3, -8); g.lineTo(-5, -15); g.moveTo(0, -8); g.lineTo(0, -17); g.moveTo(3, -8); g.lineTo(5, -15); g.stroke();
                g.restore();
            });
            S.things.forEach(drawThing);
            dust.forEach((p) => { g.globalAlpha = p.life / .35; g.fillStyle = C.peach; g.beginPath(); g.arc(p.x, p.y, 3, 0, 7); g.fill(); });
            g.globalAlpha = 1;
            rabbit();
            puffs.forEach((p) => { g.globalAlpha = Math.max(0, p.life / .9); g.fillStyle = p.colour; g.font = '800 19px "Anek Bangla", sans-serif'; g.textAlign = 'center'; g.fillText(p.text, p.x, p.y); });
            g.globalAlpha = 1;
            if (limit && S.started) { g.fillStyle = C.red; g.fillRect(12, 10, (W - 24) * Math.max(0, 1 - S.clock / limit), 5); }
            g.restore();
        };

        ctx.loop((dt) => {
            shake = Math.max(0, shake - dt); squash = Math.max(0, squash - dt);
            puffs.forEach((p) => { p.life -= dt; p.y -= 30 * dt; }); puffs = puffs.filter((p) => p.life > 0);
            dust.forEach((p) => { p.life -= dt; p.x -= 40 * dt; p.y -= 14 * dt; }); dust = dust.filter((p) => p.life > 0);
            if (S.over) { if (tumble) { tumble += dt; S.vy -= 1500 * dt; S.y = Math.max(0, S.y + S.vy * dt); } draw(); return; }
            if (!S.started) { scroll += 60 * dt; draw(); return; }
            S.clock += dt;
            const v = speed(), dx = v * dt;
            scroll += dx;
            if (S.clock >= 30 && said < 30) { said = 30; ctx.toast(t('জলকাদা আসছে: লম্বা লাফ দিন', 'Puddles ahead: jump long')); }
            if (S.clock >= 60 && said < 60) { said = 60; ctx.toast(t('প্যাঁচা নিচু দিয়ে ওড়ে: তখন লাফাবেন না', 'Owls fly low: do not jump under them')); }
            if (S.clock >= 90 && said < 90) { said = 90; ctx.toast(t('এবার জোড়ায় জোড়ায় বাধা', 'Things come in pairs now')); }
            if (S.clock >= 120 && said < 120) { said = 120; ctx.toast(t('কুমড়ো গড়িয়ে আসছে!', 'Rolling pumpkins!')); }
            // the jump: a press just before landing still counts; holding on while rising makes it higher
            buffer = Math.max(0, buffer - dt);
            if (!S.air && buffer > 0) { S.air = true; S.vy = 590; held = 0; buffer = 0; ctx.sound('tap'); ctx.haptic(5); for (let i = 0; i < 3; i++) dust.push({ x: RX - 10 + i * 6, y: GROUND - 2, life: .35 }); }
            if (S.air) {
                held += dt;
                const lift2 = S.hold && S.vy > 0 && held < .3;
                if (!S.hold && held > .13 && S.vy > 300) S.vy = 300;                       // let go early: a short hop, but always high enough for a stone
                S.vy -= (lift2 ? 1000 : 2100) * dt;
                S.y += S.vy * dt;
                if (S.y <= 0) { S.y = 0; S.vy = 0; S.air = false; squash = .12; }
            }
            const top = GROUND - S.y - 30, foot = GROUND - S.y;
            for (const o of S.things) {
                o.x -= dx + o.vx * dt;
                const oy = GROUND - o.up;
                if (o.x < RX + 11 && o.x + o.w > RX - 11) {
                    // fair boxes: a few pixels smaller than the drawing on every side
                    // how near it was: under an owl the room above the ears, otherwise the room under the feet
                    o.near = Math.min(o.near, o.up ? Math.max(top - oy, oy - o.h - foot) : oy - o.h - foot);
                    if (o.x + 4 < RX + 9 && o.x + o.w - 9 > RX - 9 && (o.up ? top + 6 < oy - 3 && foot > oy - o.h + 3 : foot > oy - o.h + 4)) end();
                }
                if (!o.passed && o.x + o.w < RX - 11 && !S.over) {
                    o.passed = true;
                    const close = o.near < 9;
                    add(1, RX + 26, GROUND - S.y - 44, close ? t('একটুর জন্য!', 'So close!') : '+' + digits(1));
                    if (close) ctx.haptic(20);
                }
            }
            S.carrots.forEach((c) => { c.x -= dx; if (!c.got && Math.abs(c.x - RX) < 20 && Math.abs(c.y - (foot - 18)) < 28) { c.got = true; add(2, c.x + 22, c.y - 30, '+' + digits(2)); ctx.sound('pop'); ctx.haptic(10); } });
            S.things = S.things.filter((o) => o.x > -90); S.carrots = S.carrots.filter((c) => !c.got && c.x > -20);
            if ((nextAt -= dx) <= 0) spawn();
            if (limit && S.clock >= limit) end();
            draw();
        });
        ctx.score(0); draw();
        return { redraw: () => { ctx.score(S.score); draw(); } };   // the digits switch: the bar and the picture in the other digits
    };
    return { init: play(0), short: play(50) };
})());
