/* D494: আম কুড়োও (Mango Catch): mangoes fall from the tree; move the basket under them. Endless: three mangoes on
   the ground end the run. Drawn on one canvas with shapes only (no pictures to download), logo palette only.
   The run gets harder on a fixed curve, the same for everyone (said on the page): every ten mangoes the fall is 8%
   faster (up to 2.5 times) and the gap between mangoes 6% shorter (down to 0.45 s). From the 10th mango a parrot
   flies across now and then and lets a red mango go (worth five); ten catches in a row and the basket glows.
   Finger: drag anywhere on the stage. Keys: ← → or A D. */

hpArcade.mount('aam-kuro', (() => {
    const play = (limit) => (stage, ctx) => {
        const { t, el, digits } = ctx;
        const C = { sky: '#DDF1FA', navy: '#13212C', red: '#CB1B32', gold: '#EFC08D', deep: '#E39A6A', peach: '#FBEBD8', pink: '#F08D90', paper: '#FFFBF4', leaf: '#1A86C2' };
        ctx.css(`
            .ak { position: relative; margin-inline: auto; width: min(100%, calc(min(64vh, 34rem) * 360 / 440)); }
            .ak canvas { display: block; width: 100%; height: auto; border-radius: 1rem; touch-action: none; cursor: grab; }
            .ak-hud { position: absolute; inset: .5rem .6rem auto; display: flex; justify-content: space-between; font-weight: 800; pointer-events: none; }
            .ak-lives { letter-spacing: .15rem; color: var(--color-red); }
            .ak-combo { color: var(--color-red-dark); }
            .ak-hint { position: absolute; inset: auto 0 22%; text-align: center; font-weight: 700; color: var(--color-navy); pointer-events: none; }
            .ak-keys { margin-top: .5rem; display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; }
            .ak-keys .hp-arc-k { min-height: 52px; font-size: 1.5rem; }
            @media (hover: hover) and (pointer: fine) { .ak-keys { display: none; } }
        `);
        const W = 360, H = 440, GROUND = H - 26, BASKET_W = 78, BASKET_Y = GROUND - 30;
        const dpr = Math.min(2, window.devicePixelRatio || 1);
        const cv = el('canvas', { width: W * dpr, height: H * dpr, role: 'img', 'aria-label': t('আম কুড়োনোর খেলা: তীর-চিহ্নের বোতামে ঝুড়ি সরান', 'Mango catching game: move the basket with the arrow keys'), tabindex: '0' });
        const g = cv.getContext('2d');
        g.scale(dpr, dpr);
        const lives = el('span', { class: 'ak-lives', 'aria-hidden': 'true' });
        const combo = el('span', { class: 'ak-combo', 'aria-hidden': 'true' });
        const hint = el('p', { class: 'ak-hint', text: t('ঝুড়িটা টেনে আমের নিচে আনুন', 'Drag the basket under the mangoes') });
        const left = el('button', { type: 'button', class: 'hp-arc-k', 'aria-label': t('বাঁয়ে', 'Left'), text: '←' });
        const right = el('button', { type: 'button', class: 'hp-arc-k', 'aria-label': t('ডাইনে', 'Right'), text: '→' });
        stage.append(el('div', { class: 'ak' }, [cv, el('div', { class: 'ak-hud' }, [lives, combo]), hint]), el('div', { class: 'ak-keys' }, [left, right]));

        const rnd = ctx.random();
        let x = W / 2, target = W / 2, dir = 0, score = 0, streak = 0, missed = 0, dropped = 0, over = false, started = false;
        let gap = 0, since = 0, shake = 0, items = [], puffs = [], clock = 0, bird = null, birdIn = 0, top = 0;
        if (ctx.test) cv.hp = { get items() { return items; }, get x() { return x; }, get over() { return over; }, get score() { return score; }, get clock() { return clock; }, get bird() { return bird; } };   // a play-test bot reads the run here; never set for a player
        const speedAt = () => Math.min(2.5, 1.08 ** Math.floor(dropped / 10));
        const gapAt = () => Math.max(.45, 1.05 * .94 ** Math.floor(dropped / 10));
        const mult = () => (streak >= 10 ? 3 : streak >= 5 ? 2 : 1);

        const hit = ctx.milestones([25, 50, 100, 250, 500, 1000]);
        const begin = () => { if (!started) { started = true; hint.remove(); ctx.start(); } };
        ctx.drag(cv, (px) => { begin(); target = px * W; });
        const hold = (btn, d) => { ctx.on(btn, 'pointerdown', (e) => { e.preventDefault(); begin(); dir = d; }); ['pointerup', 'pointerleave', 'pointercancel'].forEach((ev) => ctx.on(btn, ev, () => { if (dir === d) dir = 0; })); };
        hold(left, -1); hold(right, 1);
        const down = (d) => () => { begin(); dir = d; };
        ctx.keys({ ArrowLeft: down(-1), ArrowRight: down(1), a: down(-1), d: down(1) });
        ctx.on(document, 'keyup', (e) => { if (['ArrowLeft', 'ArrowRight', 'a', 'd', 'A', 'D'].includes(e.key)) dir = 0; });

        const spawn = () => {
            dropped++;
            const roll = rnd();
            // one in nine is a rotten one to dodge (never among the first six); one in twelve a red one worth five
            const kind = dropped > 6 && roll < .11 ? 'bad' : roll > .92 ? 'red' : 'ripe';
            // something new as the run goes on: rotten ones from the 7th mango, wind that pushes mangoes sideways from the 40th,
            // two at once now and then from the 80th
            const wind = dropped > 40 ? (rnd() - .5) * 70 : 0;
            if (dropped === 41) ctx.toast(t('হাওয়া উঠেছে! আম এবার বেঁকে পড়বে', 'The wind is up! Mangoes drift now'));
            if (dropped === 81) ctx.toast(t('এবার জোড়ায় জোড়ায়!', 'Two at a time now!'));
            // the parrot: first with the 10th mango (about ten seconds in), then every 8 to 13 seconds
            if (dropped === 10) { birdIn = .1; ctx.toast(t('টিয়া লাল আম ফেলে: ধরলে ৫', 'The parrot drops a red mango: 5 if caught')); }
            items.push({ x: 24 + rnd() * (W - 48), y: 46, v: (120 + rnd() * 30) * speedAt(), kind, spin: rnd() * 6, wind });
            if (dropped > 80 && rnd() < .25) items.push({ x: 24 + rnd() * (W - 48), y: 30, v: (110 + rnd() * 30) * speedAt(), kind: 'ripe', spin: rnd() * 6, wind: -wind });
        };
        const puff = (px, py, text, colour) => puffs.push({ x: px, y: py, text, colour, life: .8 });
        const hud = () => {
            lives.textContent = '●'.repeat(3 - missed) + '○'.repeat(missed);
            combo.textContent = (streak >= 3 ? t('টানা ' + digits(streak), streak + ' in a row') : '') + (mult() > 1 ? ' · ×' + digits(mult()) : '');
            ctx.score(score);
        };
        const lose = (why) => {
            missed++; streak = 0; shake = .25;
            ctx.sound('bad'); ctx.haptic(60);
            ctx.announce(why + ' ' + t('আর ' + digits(3 - missed) + 'টা সুযোগ', (3 - missed) + ' chances left'));
            hud();
            if (missed >= 3) end();
        };
        const end = () => {
            if (over) return;
            over = true;
            const best = ctx.best(), timeUp = limit && clock >= limit;
            ctx.finish({
                score, won: score > 0, detail: { dropped, streak: top },
                // the headline says what happened: a full basket only when it is one (60 points: two stars)
                title: timeUp ? t('সময় শেষ!', 'Time!') : best !== null && score > best ? null
                    : score >= 60 ? t('ঝুড়ি ভরল!', 'Basket full!') : score >= 20 ? t('আধ ঝুড়ি আম', 'Half a basket') : score > 0 ? t('ঝুড়ির তলায় ক’টা আম', 'A few mangoes in the basket') : t('ঝুড়ি খালি রইল', 'The basket stayed empty'),
                stars: score >= 150 ? 3 : score >= 60 ? 2 : score >= 20 ? 1 : 0,           // a basket, a full basket, a cartload
                text: t(digits(dropped) + 'টা আম পড়েছিল · সেরা টানা ধরা ' + digits(top), dropped + ' mangoes fell · best run of catches ' + top),
                card: t('আম কুড়িয়েছি', 'Mangoes caught'),
            });
        };

        const mango = (m) => {
            g.save(); g.translate(m.x, m.y); g.rotate(Math.sin(m.spin + m.y / 40) * .3);
            g.beginPath(); g.ellipse(0, 0, 11, 14, .35, 0, Math.PI * 2);
            g.fillStyle = m.kind === 'bad' ? C.navy : m.kind === 'red' ? C.red : C.gold; g.fill();
            g.lineWidth = 2; g.strokeStyle = C.navy; g.stroke();
            if (m.kind === 'ripe') { g.beginPath(); g.ellipse(3, 3, 5, 7, .35, 0, Math.PI * 2); g.fillStyle = C.deep; g.fill(); }
            if (m.kind === 'bad') { g.fillStyle = C.paper; g.fillRect(-5, -3, 3, 3); g.fillRect(2, -3, 3, 3); }
            g.beginPath(); g.moveTo(0, -14); g.quadraticCurveTo(8, -24, 14, -16); g.quadraticCurveTo(6, -14, 0, -14); g.fillStyle = m.kind === 'bad' ? C.navy : C.leaf; g.fill(); g.stroke();
            g.restore();
        };
        const draw = () => {
            g.save();
            if (shake > 0 && !ctx.reduced) g.translate((rnd() - .5) * 8, 0);
            g.fillStyle = C.sky; g.fillRect(0, 0, W, H);
            // the branch and its leaves along the top: a fan of blades, as the logo's
            g.fillStyle = C.navy; g.fillRect(0, 18, W, 8);
            for (let i = 0; i < 9; i++) { g.beginPath(); g.ellipse(20 + i * 40, 28 + (i % 2) * 6, 26, 12, (i % 2 ? .3 : -.3), 0, Math.PI * 2); g.fillStyle = i % 2 ? C.leaf : '#7CCBEE'; g.fill(); g.lineWidth = 1.5; g.strokeStyle = C.navy; g.stroke(); }
            g.fillStyle = C.peach; g.fillRect(0, GROUND, W, H - GROUND); g.fillStyle = C.navy; g.fillRect(0, GROUND, W, 3);
            items.forEach(mango);
            if (bird) {
                // the parrot: sky-blue body, red beak, a red mango in its claws until it lets go
                const f = Math.sin(clock * 16) * 7;
                g.save(); g.translate(bird.x, 62); g.scale(bird.v > 0 ? 1 : -1, 1);
                g.lineWidth = 2; g.strokeStyle = C.navy; g.fillStyle = C.leaf;
                g.beginPath(); g.moveTo(-4, -2); g.lineTo(-16, -8 - f); g.lineTo(6, -2); g.closePath(); g.fill(); g.stroke();
                g.beginPath(); g.ellipse(0, 0, 13, 7, 0, 0, Math.PI * 2); g.fill(); g.stroke();
                g.beginPath(); g.moveTo(-12, 0); g.lineTo(-24, 4); g.lineTo(-11, 4); g.closePath(); g.fill(); g.stroke();
                g.fillStyle = C.red; g.beginPath(); g.moveTo(12, -3); g.lineTo(19, 1); g.lineTo(12, 3); g.closePath(); g.fill(); g.stroke();
                g.fillStyle = C.paper; g.beginPath(); g.arc(7, -2, 2, 0, 7); g.fill();
                g.restore();
                if (!bird.let) mango({ x: bird.x, y: 78, kind: 'red', spin: 0 });
            }
            // the basket
            g.save(); g.translate(x, BASKET_Y);
            // ten in a row: the basket glows
            if (streak >= 10) { g.beginPath(); g.ellipse(0, 14, BASKET_W / 2 + 12, 28, 0, 0, Math.PI * 2); g.fillStyle = 'rgba(203,27,50,' + (ctx.reduced ? .22 : .16 + Math.sin(clock * 8) * .08) + ')'; g.fill(); }
            g.beginPath(); g.moveTo(-BASKET_W / 2, 0); g.lineTo(BASKET_W / 2, 0); g.lineTo(BASKET_W / 2 - 10, 30); g.lineTo(-BASKET_W / 2 + 10, 30); g.closePath();
            g.fillStyle = C.deep; g.fill(); g.lineWidth = 2.5; g.strokeStyle = C.navy; g.stroke();
            g.lineWidth = 1.5; for (let i = -2; i <= 2; i++) { g.beginPath(); g.moveTo(i * 13, 2); g.lineTo(i * 11, 28); g.stroke(); }
            g.beginPath(); g.moveTo(-BASKET_W / 2 + 4, 14); g.lineTo(BASKET_W / 2 - 4, 14); g.stroke();
            g.fillStyle = C.navy; g.fillRect(-BASKET_W / 2 - 3, -4, BASKET_W + 6, 6);
            g.restore();
            puffs.forEach((p) => { g.globalAlpha = Math.max(0, p.life / .8); g.fillStyle = p.colour; g.font = '800 20px "Anek Bangla", sans-serif'; g.textAlign = 'center'; g.fillText(p.text, p.x, p.y); });
            g.globalAlpha = 1;
            if (limit) { g.fillStyle = C.red; g.fillRect(0, 0, W * Math.max(0, 1 - clock / limit), 4); }
            g.restore();
        };

        ctx.loop((dt) => {
            if (over) return;
            if (dir) target = Math.min(W, Math.max(0, x + dir * 60));
            // the basket follows the finger at once, a key press quickly
            x += (Math.min(W - BASKET_W / 2, Math.max(BASKET_W / 2, target)) - x) * Math.min(1, dt * (dir ? 9 : 30));
            shake = Math.max(0, shake - dt);
            if (started) {
                since += dt; clock += dt;
                if (birdIn > 0 && !bird && (birdIn -= dt) <= 0) { const v = rnd() < .5 ? 110 : -110; bird = { x: v > 0 ? -30 : W + 30, v, at: 50 + rnd() * (W - 100), let: false }; }
                if (bird) {
                    bird.x += bird.v * dt;
                    if (!bird.let && (bird.v > 0 ? bird.x >= bird.at : bird.x <= bird.at)) { bird.let = true; items.push({ x: bird.x, y: 78, v: 150 * Math.min(1.6, speedAt()), kind: 'red', spin: rnd() * 6, wind: 0 }); }
                    if (bird.x < -40 || bird.x > W + 40) { bird = null; birdIn = 8 + rnd() * 5; }
                }
                if (limit && clock >= limit) { end(); return; }
                if (since >= gap) { since = 0; gap = gapAt() * (.8 + rnd() * .4); spawn(); }
                for (const m of items) {
                    m.y += m.v * dt;
                    if (m.wind) m.x = Math.min(W - 16, Math.max(16, m.x + m.wind * dt));
                    if (!m.hit && m.y >= BASKET_Y - 4 && m.y <= BASKET_Y + 22 && Math.abs(m.x - x) <= BASKET_W / 2 + 4) {
                        m.hit = true;
                        if (m.kind === 'bad') { puff(m.x, BASKET_Y - 12, t('পচা!', 'Rotten!'), C.navy); lose(t('পচা আম!', 'A rotten mango!')); } else {
                            streak++; top = Math.max(top, streak);
                            if (streak === 10) ctx.haptic(25);
                            const got = (m.kind === 'red' ? 5 : 1) * mult();
                            score += got;
                            puff(m.x, BASKET_Y - 12, '+' + digits(got), C.red);
                            hit(score);
                            ctx.sound(m.kind === 'red' ? 'good' : 'pop'); ctx.haptic(8);
                            if (streak === 5 || streak === 10) { ctx.toast(t('পরপর ' + digits(streak) + 'টা! এবার ×' + digits(mult()), streak + ' in a row! Now ×' + mult()), 'is-good'); }
                            hud();
                        }
                    } else if (!m.hit && m.y > GROUND - 8) {
                        m.hit = true;
                        if (m.kind !== 'bad') {
                            // near-miss, said only when it truly was: the mango landed within a finger's width of the basket
                            const off = Math.abs(m.x - x) - BASKET_W / 2;
                            puff(m.x, GROUND - 14, off < 16 ? t('একটুর জন্য!', 'So close!') : t('পড়ে গেল', 'Missed'), C.navy);
                            lose(t('একটা আম পড়ে গেল।', 'A mango fell.'));
                        }
                    }
                }
                items = items.filter((m) => !m.hit);
                puffs.forEach((p) => { p.life -= dt; p.y -= 30 * dt; });
                puffs = puffs.filter((p) => p.life > 0);
            }
            draw();
        });
        hud(); draw();
        return { redraw: () => { hud(); draw(); } };
    };
    return { init: play(0), short: play(50) };
})());
