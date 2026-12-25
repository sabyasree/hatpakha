/* D494: ইট সাজাও (Brick Letters). A bat, a ball and a wall of bricks laid out as a Bengali letter: ই, then ট, then
   more. Clear the letter and the next one is laid. Three balls; endless. One canvas, shapes only, logo palette only.
   Each wall is drawn from the letter itself (the letter is painted small and every covered square becomes a brick),
   so the layouts are the alphabet's own. The curve is fixed and the same for everyone (said on the page): the ball
   quickens with each letter and with time; thick bricks (two hits) from the second letter; falling gifts from 30 s
   (a wider bat), 60 s (three balls) and a thing to dodge from 90 s (✕ makes the bat short).
   Finger or mouse: drag anywhere. Keys: ← → and Space. */

hpArcade.mount('it-sajao', (() => {
    const LETTERS = ['ই', 'ট', 'ক', 'ম', 'হ', 'অ', 'ব', 'ল', 'প', 'স', 'আ', 'র', 'ন', 'ত', 'গ', 'দ', 'জ', 'শ', 'উ', 'ফ'];
    const play = (limit) => (stage, ctx) => {
        const { t, el, digits } = ctx;
        const C = { sky: '#DDF1FA', navy: '#13212C', red: '#CB1B32', gold: '#EFC08D', deep: '#E39A6A', peach: '#FBEBD8', pink: '#F08D90', paper: '#FFFBF4', blue: '#7CCBEE' };
        ctx.css(`
            .is { position: relative; margin-inline: auto; width: min(100%, calc(min(66vh, 36rem) * 360 / 500)); }
            .is canvas { display: block; width: 100%; height: auto; border-radius: 1rem; touch-action: none; cursor: grab; }
            .is-hint { position: absolute; inset: auto 0 24%; margin: 0 auto; width: fit-content; max-width: 86%; border: 2px solid var(--color-navy); border-radius: 999px; background: var(--color-paper); padding: .4rem 1rem; text-align: center; font-weight: 700; color: var(--color-navy); pointer-events: none; }
        `);
        const W = 360, H = 500, COLS = 13, ROWS = 12, BW = 26, BH = 15, OX = 11, OY = 88, BY = H - 44, R = 6;
        const dpr = Math.min(2, window.devicePixelRatio || 1);
        const cv = el('canvas', { width: W * dpr, height: H * dpr, role: 'img', tabindex: '0', 'aria-label': t('ইট ভাঙার খেলা: তীর-চিহ্নের বোতামে ব্যাট সরান, স্পেসে বল ছাড়ুন', 'Brick game: move the bat with the arrow keys, Space to serve') });
        const g = cv.getContext('2d');
        g.scale(dpr, dpr);
        const hint = el('p', { class: 'is-hint', text: t('আঙুল টেনে ব্যাট সরান, বল ফেরান', 'Drag to move the bat and return the ball') });
        stage.append(el('div', { class: 'is' }, [cv, hint]));

        const rnd = ctx.random();
        const S = { x: W / 2, bw: 72, balls: [], bricks: [], caps: [], lives: 3, score: 0, clock: 0, level: 0, left: 0, started: false, over: false };
        if (ctx.test) cv.hp = S;                 // a play-test bot reads the run's state here; never set for a player
        let target = W / 2, dir = 0, combo = 0, puffs = [], sparks = [], wide = 0, narrow = 0, idle = 0, shake = 0, said = 0, bestSaid = false, nearSaid = false, serveIn = 0, flash = 0;
        const best = ctx.best();
        const hit = ctx.milestones([50, 100, 250, 500, 1000, 2000]);
        const letter = () => LETTERS[S.level % LETTERS.length];
        const pace = () => Math.min(500, 350 + S.level * 14 + Math.min(70, S.clock * .5));
        const puff = (x, y, text, colour = C.gold) => puffs.push({ x, y, text, colour, life: .9 });
        const burst = (x, y, colour) => { if (!ctx.reduced) for (let i = 0; i < 5; i++) sparks.push({ x, y, vx: (rnd() - .5) * 160, vy: (rnd() - .7) * 160, life: .45, colour }); };

        /* the wall for a letter: paint the letter small, one square of the picture to a brick */
        const lay = () => {
            const Q = 6, pic = document.createElement('canvas');
            pic.width = COLS * Q; pic.height = ROWS * Q;
            const p = pic.getContext('2d', { willReadFrequently: true });
            p.font = '900 60px "Anek Bangla", "Noto Sans Bengali", sans-serif';
            const m = p.measureText(letter());
            const gw = (m.actualBoundingBoxLeft + m.actualBoundingBoxRight) || 40, gh = (m.actualBoundingBoxAscent + m.actualBoundingBoxDescent) || 50;
            const k = Math.min((pic.width - 2) / gw, (pic.height - 2) / gh);
            p.setTransform(k, 0, 0, k, (pic.width - gw * k) / 2 + m.actualBoundingBoxLeft * k, (pic.height - gh * k) / 2 + m.actualBoundingBoxAscent * k);
            p.fillText(letter(), 0, 0);
            const px = p.getImageData(0, 0, pic.width, pic.height).data;
            let out = [];
            for (let y = 0; y < ROWS; y++) for (let x = 0; x < COLS; x++) {
                let n = 0;
                for (let j = 0; j < Q; j++) for (let i = 0; i < Q; i++) if (px[((y * Q + j) * pic.width + x * Q + i) * 4 + 3] > 110) n++;
                if (n >= 12) out.push({ x, y, hp: S.level > 0 && (x + y * 2) % 5 === 0 ? 2 : 1 });
            }
            // a phone that cannot paint the letter gets a kite-shaped wall instead
            if (out.length < 16 || out.length > COLS * ROWS * .9) { out = []; for (let y = 0; y < ROWS; y++) for (let x = 0; x < COLS; x++) if (Math.abs(x - 6) + Math.abs(y - 5.5) * 1.1 < 6.2) out.push({ x, y, hp: S.level > 0 && (x + y * 2) % 5 === 0 ? 2 : 1 }); }
            S.bricks = out; S.left = out.length;
        };
        const serve = () => { S.balls = [{ x: S.x, y: BY - R - 1, vx: 0, vy: 0, stuck: true }]; serveIn = 1.1; combo = 0; };
        const launch = () => S.balls.forEach((b) => { if (b.stuck) { b.stuck = false; const a = (rnd() - .5) * .9; b.vx = Math.sin(a) * pace(); b.vy = -Math.cos(a) * pace(); ctx.sound('tap'); } });

        const begin = () => { if (!S.started && !S.over) { S.started = true; hint.remove(); ctx.start(); } };
        ctx.drag(cv, (px) => { begin(); target = px * W; });
        ctx.on(cv, 'pointerup', () => { if (S.started) launch(); });
        const down = (d) => () => { begin(); dir = d; };
        ctx.keys({ ArrowLeft: down(-1), ArrowRight: down(1), a: down(-1), d: down(1), ' ': () => { begin(); launch(); }, ArrowUp: () => { begin(); launch(); } });
        ctx.on(document, 'keyup', (e) => { if (['ArrowLeft', 'ArrowRight', 'a', 'd', 'A', 'D'].includes(e.key)) dir = 0; });

        const add = (n) => {
            S.score += n; ctx.score(S.score); hit(S.score);
            if (best && !bestSaid) {
                if (S.score > best) { bestSaid = true; ctx.toast(t('নিজের সেরা পেরোলেন!', 'Past your best!'), 'is-good'); }
                else if (best - S.score <= 5 && !nearSaid) { nearSaid = true; ctx.near(t('আর ' + digits(best - S.score + 1) + ' হলেই নতুন সেরা!', (best - S.score + 1) + ' more for a new best!')); }
            }
        };
        const end = () => {
            if (S.over) return;
            S.over = true;
            const timeUp = limit && S.clock >= limit;
            ctx.later(() => ctx.finish({
                score: S.score, won: S.score > 0, detail: { letters: S.level, secs: Math.round(S.clock) },
                stars: S.score >= 500 ? 3 : S.score >= 200 ? 2 : S.score >= 60 ? 1 : 0,
                title: timeUp ? t('সময় শেষ!', 'Time!') : best !== null && S.score > best ? null : t('বল শেষ!', 'Out of balls!'),
                text: S.level ? t(digits(S.level) + 'টা অক্ষর ভেঙেছেন, “' + letter() + '”-এর ' + digits(S.left) + 'টা ইট বাকি ছিল', S.level + ' letters cleared; ' + S.left + ' bricks of “' + letter() + '” were left')
                    : t('“' + letter() + '”-এর আর ' + digits(S.left) + 'টা ইট বাকি ছিল', S.left + ' bricks of “' + letter() + '” were left'),
                card: t('ইট ভেঙেছি', 'Bricks broken'),
            }), timeUp ? 50 : 500);
        };
        const smash = (b) => {
            idle = 0;
            const bx = OX + b.x * BW + BW / 2, by = OY + b.y * BH + BH / 2;
            if (--b.hp > 0) { ctx.sound('tick'); burst(bx, by, C.paper); return; }
            S.bricks.splice(S.bricks.indexOf(b), 1); S.left--;
            combo = Math.min(5, combo + 1);
            add(combo);
            puff(bx, by, '+' + digits(combo), combo > 2 ? C.pink : C.gold); burst(bx, by, C.gold);
            ctx.sound(combo > 2 ? 'good' : 'pop'); ctx.haptic(6);
            // gifts: now and then one falls from a broken brick
            const kinds = S.clock > 90 ? ['wide', 'multi', 'narrow'] : S.clock > 60 ? ['wide', 'multi'] : S.clock > 30 ? ['wide'] : [];
            if (kinds.length && S.caps.length < 2 && rnd() < .13) S.caps.push({ x: bx, y: by, kind: kinds[Math.floor(rnd() * kinds.length)] });
            if (!S.left) cleared();
        };
        const cleared = () => {
            {
                add(25); S.level++;
                const text = t('“' + LETTERS[(S.level - 1) % LETTERS.length] + '” শেষ: +' + digits(25) + '! এবার “' + letter() + '”', '“' + LETTERS[(S.level - 1) % LETTERS.length] + '” cleared: +25! Now “' + letter() + '”');
                ctx.toast(text, 'is-good'); ctx.announce(text); ctx.sound('win'); flash = .5;
                if (S.level === 1) ctx.later(() => ctx.toast(t('মোটা দাগের ইটে দু বার লাগে', 'Thick-edged bricks take two hits')), 1700);
                S.caps = []; lay(); serve();
            }
        };
        const at = (x, y) => { const cx = Math.floor((x - OX) / BW), cy = Math.floor((y - OY) / BH); return cx < 0 || cy < 0 || cx >= COLS || cy >= ROWS ? null : S.bricks.find((b) => b.x === cx && b.y === cy); };
        const move = (b, dist) => {
            const v = Math.hypot(b.vx, b.vy) || 1, ux = b.vx / v, uy = b.vy / v;
            for (let left = dist; left > 0 && !b.dead; left -= 3) {
                const d = Math.min(3, left);
                b.x += ux * d;
                let br = at(b.x + Math.sign(ux) * R, b.y);
                if (br) { b.x -= ux * d; b.vx = -b.vx; smash(br); return; }
                if (b.x < R) { b.x = R; b.vx = Math.abs(b.vx); return; }
                if (b.x > W - R) { b.x = W - R; b.vx = -Math.abs(b.vx); return; }
                b.y += uy * d;
                br = at(b.x, b.y + Math.sign(uy) * R);
                if (br) { b.y -= uy * d; b.vy = -b.vy; smash(br); return; }
                if (b.y < R + 30) { b.y = R + 30; b.vy = Math.abs(b.vy); return; }
                if (uy > 0 && b.y + R >= BY && b.y + R <= BY + 14 && Math.abs(b.x - S.x) <= S.bw / 2 + R) {
                    // where the ball meets the bat decides where it goes: the middle sends it straight up, the ends sideways
                    const rel = Math.max(-1, Math.min(1, (b.x - S.x) / (S.bw / 2))), sp = pace();
                    let a = rel * 1.05;
                    // a helping hand, only after a dry spell: three seconds without a brick and the bat sends the ball at one
                    if (idle > 3 && S.bricks.length) { const q = S.bricks[Math.floor(rnd() * S.bricks.length)]; a = Math.atan2(OX + q.x * BW + BW / 2 - b.x, BY - R - (OY + q.y * BH + BH / 2)); }
                    b.vx = Math.sin(a) * sp; b.vy = -Math.cos(a) * sp; b.y = BY - R;
                    combo = 0; ctx.sound('tap'); ctx.haptic(5);
                    if (Math.abs(b.x - S.x) > S.bw / 2 - 3) puff(b.x, BY - 16, t('একটুর জন্য!', 'So close!'), C.pink);
                    return;
                }
                if (b.y > H + 10) b.dead = true;
            }
        };

        const rr = (x, y, w, h, r) => { g.beginPath(); g.moveTo(x + r, y); g.arcTo(x + w, y, x + w, y + h, r); g.arcTo(x + w, y + h, x, y + h, r); g.arcTo(x, y + h, x, y, r); g.arcTo(x, y, x + w, y, r); g.closePath(); };
        const draw = () => {
            g.save();
            if (shake > 0 && !ctx.reduced) g.translate((rnd() - .5) * 8, 0);
            g.fillStyle = '#0c161e'; g.fillRect(-8, -8, W + 16, H + 16);
            g.fillStyle = 'rgba(221,241,250,.05)'; for (let i = 0; i < 12; i++) g.fillRect(0, 30 + i * 40, W, 20);
            // the top line: balls left, the letter being broken
            g.fillStyle = C.navy; g.fillRect(0, 0, W, 30);
            for (let i = 0; i < 3; i++) { g.beginPath(); g.arc(18 + i * 18, 15, 6, 0, 7); g.fillStyle = i < S.lives ? C.paper : 'rgba(255,251,244,.2)'; g.fill(); }
            g.fillStyle = C.gold; g.font = '700 15px "Anek Bangla", sans-serif'; g.textAlign = 'right';
            g.fillText(t('অক্ষর “' + letter() + '” · বাকি ' + digits(S.left), 'Letter “' + letter() + '” · ' + S.left + ' left'), W - 12, 20);
            if (limit) { g.fillStyle = C.red; g.fillRect(0, 28, W * Math.max(0, 1 - S.clock / limit), 3); }
            const tone = [C.gold, C.pink, C.blue, C.peach, C.deep];
            S.bricks.forEach((b) => {
                const x = OX + b.x * BW, y = OY + b.y * BH;
                g.fillStyle = flash > 0 ? C.paper : tone[(b.y + S.level) % 5]; g.fillRect(x + 1, y + 1, BW - 2, BH - 2);
                if (b.hp > 1) { g.strokeStyle = C.paper; g.lineWidth = 2.5; g.strokeRect(x + 2.5, y + 2.5, BW - 5, BH - 5); g.fillStyle = C.navy; g.fillRect(x + BW / 2 - 4, y + BH / 2 - 1, 8, 2); }
            });
            S.caps.forEach((c) => {
                g.fillStyle = c.kind === 'narrow' ? C.red : C.paper; g.strokeStyle = c.kind === 'narrow' ? C.paper : C.gold; g.lineWidth = 2;
                rr(c.x - 17, c.y - 10, 34, 20, 10); g.fill(); g.stroke();
                g.fillStyle = c.kind === 'narrow' ? '#fff' : C.navy; g.font = '800 14px sans-serif'; g.textAlign = 'center';
                g.fillText(c.kind === 'wide' ? '↔' : c.kind === 'multi' ? '●●●' : '✕', c.x, c.y + 5);
            });
            // the bat: a cricket-bat brown with a red grip in the middle
            g.fillStyle = narrow > 0 ? C.pink : C.gold; rr(S.x - S.bw / 2, BY, S.bw, 12, 6); g.fill(); g.lineWidth = 2; g.strokeStyle = C.paper; g.stroke();
            g.fillStyle = C.red; g.fillRect(S.x - 9, BY + 2, 18, 8);
            S.balls.forEach((b) => { g.beginPath(); g.arc(b.x, b.y, R, 0, 7); g.fillStyle = C.paper; g.fill(); g.lineWidth = 2; g.strokeStyle = C.red; g.stroke(); });
            sparks.forEach((p) => { g.globalAlpha = p.life / .45; g.fillStyle = p.colour; g.fillRect(p.x - 2, p.y - 2, 4, 4); });
            puffs.forEach((p) => { g.globalAlpha = Math.max(0, p.life / .9); g.fillStyle = p.colour; g.font = '800 17px "Anek Bangla", sans-serif'; g.textAlign = 'center'; g.fillText(p.text, p.x, p.y); });
            g.globalAlpha = 1;
            g.restore();
        };

        lay(); serve();
        // the web font may arrive after the first wall was drawn: lay it again, only while nothing has been played
        document.fonts?.ready?.then(() => { if (!S.started && !S.over) lay(); });
        ctx.loop((dt) => {
            shake = Math.max(0, shake - dt); flash = Math.max(0, flash - dt);
            puffs.forEach((p) => { p.life -= dt; p.y -= 26 * dt; }); puffs = puffs.filter((p) => p.life > 0);
            sparks.forEach((p) => { p.life -= dt; p.x += p.vx * dt; p.y += p.vy * dt; p.vy += 300 * dt; }); sparks = sparks.filter((p) => p.life > 0);
            if (S.over) { draw(); return; }
            if (dir) target = Math.min(W, Math.max(0, S.x + dir * 70));
            wide = Math.max(0, wide - dt); narrow = Math.max(0, narrow - dt);
            S.bw += ((narrow > 0 ? 46 : wide > 0 ? 112 : 72) - S.bw) * Math.min(1, dt * 10);
            S.x += (Math.min(W - S.bw / 2, Math.max(S.bw / 2, target)) - S.x) * Math.min(1, dt * (dir ? 12 : 40));
            S.balls.forEach((b) => { if (b.stuck) b.x = S.x; });
            if (!S.started) { draw(); return; }
            S.clock += dt; idle += dt;
            if (S.clock >= 30 && said < 30) { said = 30; ctx.toast(t('উপহার পড়বে: ↔ ধরলে ব্যাট চওড়া', 'Gifts fall: catch ↔ for a wider bat')); }
            if (S.clock >= 60 && said < 60) { said = 60; ctx.toast(t('●●● ধরলে তিনটে বল', 'Catch ●●● for three balls')); }
            if (S.clock >= 90 && said < 90) { said = 90; ctx.toast(t('লাল ✕ এড়িয়ে যান: ব্যাট ছোট হয়', 'Dodge the red ✕: it shrinks the bat')); }
            if (S.balls.some((b) => b.stuck) && (serveIn -= dt) <= 0) launch();
            // the last three bricks of a letter do not make anyone wait: after three seconds without a hit they crumble
            if (S.left <= 3 && idle > 4) {
                S.bricks.forEach((b) => { const bx = OX + b.x * BW + BW / 2, by = OY + b.y * BH + BH / 2; add(1); puff(bx, by, '+' + digits(1)); burst(bx, by, C.gold); });
                S.bricks = []; S.left = 0; idle = 0; cleared();
            }
            for (const b of S.balls) {
                if (b.stuck) continue;
                // never a ball that only goes sideways; and after a long while without a brick, a small nudge
                const sp = pace();
                if (Math.abs(b.vy) < sp * .28) b.vy = (b.vy < 0 ? -1 : 1) * sp * .28;
                const v = Math.hypot(b.vx, b.vy); b.vx *= sp / v; b.vy *= sp / v;
                move(b, sp * dt);
            }
            S.balls = S.balls.filter((b) => !b.dead);
            if (!S.balls.length) {
                S.lives--; shake = .25; wide = narrow = 0;
                ctx.sound('bad'); ctx.haptic(60);
                ctx.announce(t('বল পড়ে গেল। আর ' + digits(S.lives) + 'টা বল', 'Ball lost. ' + S.lives + ' left'));
                if (S.lives <= 0) end(); else serve();
            }
            S.caps.forEach((c) => {
                c.y += 130 * dt;
                if (c.y > BY - 8 && c.y < BY + 20 && Math.abs(c.x - S.x) < S.bw / 2 + 14) {
                    c.got = true;
                    if (c.kind === 'wide') { wide = 12; narrow = 0; puff(c.x, BY - 14, t('চওড়া ব্যাট!', 'Wide bat!')); ctx.sound('good'); }
                    else if (c.kind === 'narrow') { narrow = 8; wide = 0; puff(c.x, BY - 14, t('ছোট ব্যাট!', 'Short bat!'), C.pink); ctx.sound('bad'); }
                    else {
                        const b = S.balls.find((q) => !q.stuck) || S.balls[0];
                        if (b && !b.stuck) [-.5, .5].forEach((a) => S.balls.push({ x: b.x, y: b.y, vx: b.vx * Math.cos(a) - b.vy * Math.sin(a), vy: b.vx * Math.sin(a) + b.vy * Math.cos(a) }));
                        puff(c.x, BY - 14, t('তিন বল!', 'Three balls!')); ctx.sound('good');
                    }
                    ctx.haptic(15);
                }
            });
            S.caps = S.caps.filter((c) => !c.got && c.y < H + 20);
            if (limit && S.clock >= limit) end();
            draw();
        });
        ctx.score(0); draw();
        return { redraw: () => { ctx.score(S.score); draw(); } };   // the digits switch: the bar and the picture in the other digits
    };
    return { init: play(0), short: play(55) };
})());
