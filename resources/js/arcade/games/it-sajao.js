/* D494: ইট সাজাও (Brick Letters). A bat, a ball and a wall of bricks laid out as a Bengali letter. The walls spell
   real words, letter by letter (জল, কলম, ঘর…): clear a letter and the next one of the word is laid. Three balls; endless.
   One canvas, shapes only, logo palette only.
   Each wall is drawn from the letter itself (the letter is painted small, in its true proportions, and every covered
   square becomes a brick); the letter is also written faintly behind its bricks and named in the top line, so the wall
   reads as the letter. Much happens from the first second (said on the page): gifts fall from broken bricks (three
   balls, a wide bat), a fire ball from 30 s, a red ✕ to dodge from 60 s; from the second letter a row of bricks slides
   under the wall; the ball quickens as a wall thins; a wall cleared inside 40 seconds pays a bonus, a whole word more.
   Finger or mouse: drag anywhere. Keys: ← → and Space. */

hpArcade.mount('it-sajao', (() => {
    // real words written with plain letters only (no vowel signs, no conjuncts), so each wall is one whole letter
    const WORDS = ['জল', 'কলম', 'ঘর', 'ফসল', 'খবর', 'শহর', 'গরম', 'নগর', 'বছর', 'কদম', 'হরফ', 'সকল'];
    const WALLS = WORDS.flatMap((w, wi) => [...w].map((ch, li) => ({ ch, wi, li })));
    const play = (limit) => (stage, ctx) => {
        const { t, el, digits } = ctx;
        const C = { sky: '#DDF1FA', navy: '#13212C', night: '#12304A', red: '#CB1B32', gold: '#EFC08D', deep: '#E39A6A', peach: '#FBEBD8', pink: '#F08D90', paper: '#FFFBF4', blue: '#7CCBEE' };
        ctx.css(`
            .is { position: relative; margin-inline: auto; width: min(100%, calc(min(66vh, 36rem) * 360 / 500)); }
            .is canvas { display: block; width: 100%; height: auto; border-radius: 1rem; touch-action: none; cursor: grab; }
            .is-hint { position: absolute; inset: auto 0 24%; margin: 0 auto; width: fit-content; max-width: 86%; border: 2px solid var(--color-navy); border-radius: 999px; background: var(--color-paper); padding: .4rem 1rem; text-align: center; font-weight: 700; color: var(--color-navy); pointer-events: none; }
        `);
        const W = 360, H = 500, COLS = 11, ROWS = 11, BW = 26, BH = 16, OX = (W - COLS * BW) / 2, OY = 60, RY = OY + ROWS * BH + 20, BY = H - 64, R = 6, QUICK = 40;
        const dpr = Math.min(2, window.devicePixelRatio || 1);
        const cv = el('canvas', { width: W * dpr, height: H * dpr, role: 'img', tabindex: '0', 'aria-label': t('ইট ভাঙার খেলা: তীর-চিহ্নের বোতামে ব্যাট সরান, স্পেসে বল ছাড়ুন', 'Brick game: move the bat with the arrow keys, Space to serve') });
        const g = cv.getContext('2d');
        g.scale(dpr, dpr);
        // how the ball leaves is said before the first ball: on a phone it goes when the finger lifts (or by itself after a moment)
        const hint = el('p', { class: 'is-hint', text: t('আঙুল টেনে ব্যাট সরান। আঙুল তুললেই বল ছোটে (কি-বোর্ডে স্পেস)।', 'Drag to move the bat. Lift your finger and the ball goes (Space on a keyboard).') });
        stage.append(el('div', { class: 'is' }, [cv, hint]));

        const rnd = ctx.random();
        const S = { x: W / 2, bw: 76, balls: [], bricks: [], row: [], caps: [], lives: 3, score: 0, clock: 0, level: 0, left: 0, total: 1, wallSecs: 0, walls: [], started: false, over: false };
        if (ctx.test) cv.hp = S;                 // a play-test bot reads the run's state here; never set for a player
        let target = W / 2, dir = 0, combo = 0, puffs = [], sparks = [], wide = 0, narrow = 0, fire = 0, idle = 0, shake = 0, said = 0, bestSaid = false, nearSaid = false, serveIn = 0, flash = 0, intro = 0, rowV = 46, ghost = null, words = 0;
        const best = ctx.best();
        const hit = ctx.milestones([50, 100, 250, 500, 1000, 2000]);
        const wall = () => WALLS[S.level % WALLS.length];
        const letter = () => wall().ch;
        const word = () => WORDS[wall().wi];
        // quicker with each letter, and quicker as the wall thins: the last bricks never drag
        // D499 (the blind re-test: "fast for a first-timer"): the first letter of a run is a gentler wall, the ball a fifth slower
        const pace = () => Math.min(580, (S.level ? 410 : 330) + Math.min(8, S.level) * 12 + (1 - S.left / S.total) * 70);
        const puff = (x, y, text, colour = C.gold) => puffs.push({ x, y, text, colour, life: .9 });
        const burst = (x, y, colour, n = 6) => { if (!ctx.reduced) for (let i = 0; i < n; i++) sparks.push({ x, y, vx: (rnd() - .5) * 200, vy: (rnd() - .7) * 200, life: .45, colour }); };

        /* the wall for a letter: paint the letter small, in the wall's own proportions, one square of the picture to a brick */
        const lay = () => {
            const QX = 13, QY = 8, pic = document.createElement('canvas');
            pic.width = COLS * QX; pic.height = ROWS * QY;
            const paint = (p, sx, sy) => {
                p.font = '800 60px "Anek Bangla", "Noto Sans Bengali", sans-serif';
                const m = p.measureText(letter());
                const gw = (m.actualBoundingBoxLeft + m.actualBoundingBoxRight) || 40, gh = (m.actualBoundingBoxAscent + m.actualBoundingBoxDescent) || 50;
                // fit the height; widen by a fifth at most so the letter fills its wall
                const ky = (pic.height - 2) / gh, kx = Math.min(ky * 1.15, (pic.width - 2) / gw);
                p.setTransform(kx * sx, 0, 0, ky * sy, ((pic.width - gw * kx) / 2 + m.actualBoundingBoxLeft * kx) * sx, ((pic.height - gh * ky) / 2 + m.actualBoundingBoxAscent * ky) * sy);
                p.fillText(letter(), 0, 0);
            };
            const p = pic.getContext('2d', { willReadFrequently: true });
            paint(p, 1, 1);
            const px = p.getImageData(0, 0, pic.width, pic.height).data;
            const thick = (x, y) => S.level > 1 && (x * 3 + y * 5 + S.level) % 7 === 0;
            let out = [];
            for (let y = 0; y < ROWS; y++) for (let x = 0; x < COLS; x++) {
                let n = 0;
                for (let j = 0; j < QY; j++) for (let i = 0; i < QX; i++) if (px[((y * QY + j) * pic.width + x * QX + i) * 4 + 3] > 110) n++;
                if (n >= QX * QY * .38) out.push({ x, y, hp: thick(x, y) ? 2 : 1 });
            }
            ghost = document.createElement('canvas');
            ghost.width = COLS * BW * dpr; ghost.height = ROWS * BH * dpr;
            const q = ghost.getContext('2d');
            q.fillStyle = '#DDF1FA';
            paint(q, BW / QX * dpr, BH / QY * dpr);
            // a phone that cannot paint the letter gets a kite-shaped wall instead (and no letter behind it)
            if (out.length < 16 || out.length > COLS * ROWS * .9) { ghost = null; out = []; for (let y = 0; y < ROWS; y++) for (let x = 0; x < COLS; x++) if (Math.abs(x - 6) + Math.abs(y - 5.5) * 1.1 < 6.2) out.push({ x, y, hp: thick(x, y) ? 2 : 1 }); }
            // four bricks of every wall are crackers: one hit and the bricks around go with it
            const every = Math.ceil(out.length / 4);
            out.forEach((b, i) => { if (i % every === every >> 1) { b.bomb = true; b.hp = 1; } });
            S.bricks = out; S.left = S.total = out.length; S.wallSecs = 0;
            // from the second letter: a row of bricks slides to and fro under the wall (worth 3 each; not needed to clear the letter)
            S.row = S.level > 0 ? [0, 1, 2].map((i) => ({ x: 40 + i * 100, w: 44, hp: S.level > 3 ? 2 : 1 })) : [];
            intro = S.level ? 1.1 : 0;
        };
        const serve = () => { S.balls = [{ x: S.x, y: BY - R - 1, vx: 0, vy: 0, stuck: true }]; serveIn = .9; combo = 0; fire = 0; };
        const launch = () => S.balls.forEach((b) => { if (b.stuck) { hint.remove(); b.stuck = false; const a = (rnd() - .5) * .9; b.vx = Math.sin(a) * pace(); b.vy = -Math.cos(a) * pace(); ctx.sound('tap'); } });

        const begin = () => { if (!S.started && !S.over) { S.started = true; serveIn = 2.2; ctx.start(); } };        // the first ball waits a little longer: time to read the line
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
                score: S.score, won: S.score > 0, detail: { letters: S.level, words, secs: Math.round(S.clock) },
                stars: limit ? (S.score >= 400 ? 3 : S.score >= 200 ? 2 : S.score >= 60 ? 1 : 0) : S.score >= 1300 ? 3 : S.score >= 600 ? 2 : S.score >= 150 ? 1 : 0,
                title: timeUp ? t('সময় শেষ!', 'Time!') : best !== null && S.score > best ? null : t('বল শেষ!', 'Out of balls!'),
                text: (S.level ? t(digits(S.level) + 'টা অক্ষর ভেঙেছেন · ', S.level + ' letters cleared · ') : '')
                    + t('“' + word() + '” শব্দের “' + letter() + '”-এর আর ' + digits(S.left) + 'টা ইট বাকি ছিল', S.left + ' bricks of “' + letter() + '” (in “' + word() + '”) were left'),
                card: t('ইট ভেঙেছি', 'Bricks broken'),
            }), timeUp ? 50 : 500);
        };
        const gift = (bx, by, sure) => {
            // gifts: often, from the very first wall; the fire ball from 30 s, the ✕ to dodge from 60 s
            const kinds = ['multi', 'multi', 'wide'];
            if (S.clock > 30) kinds.push('fire', 'fire');
            if (S.clock > 60) kinds.push('narrow', 'narrow');
            if (S.caps.length < 3 && (sure || rnd() < .13)) S.caps.push({ x: bx, y: by, kind: sure ? 'multi' : kinds[Math.floor(rnd() * kinds.length)] });
        };
        const kill = (b) => {
            const bx = OX + b.x * BW + BW / 2, by = OY + b.y * BH + BH / 2, at = S.bricks.indexOf(b);
            if (at < 0) return;                 // a cracker's chain may already have taken it
            S.bricks.splice(at, 1); S.left = S.bricks.length;
            combo = Math.min(5, combo + 1);
            add(combo);
            puff(bx, by, '+' + digits(combo), combo > 2 ? C.pink : C.gold); burst(bx, by, fire > 0 || b.bomb ? C.red : C.gold, b.bomb ? 14 : 6);
            if (b.bomb) {
                shake = .2; ctx.haptic(25);
                S.bricks.filter((q) => Math.abs(q.x - b.x) <= 1 && Math.abs(q.y - b.y) <= 1).forEach((q) => { if (S.bricks.includes(q)) kill(q); });
            }
        };
        const smash = (b) => {
            idle = 0;
            const bx = OX + b.x * BW + BW / 2, by = OY + b.y * BH + BH / 2;
            if (--b.hp > 0 && fire <= 0) { ctx.sound('tick'); burst(bx, by, C.paper, 3); return; }
            kill(b);
            ctx.sound(combo > 2 || b.bomb ? 'good' : 'pop'); ctx.haptic(6);
            // the first gift of a run comes early and is always three balls: the game shows its hand at once
            const first = S.level === 0 && !S.gifted && S.total - S.left >= 4;
            if (first) S.gifted = true;
            gift(bx, by, first);
            // the last three bricks of a letter never make anyone wait: they fall with the fourth-last
            if (S.left && S.left <= 3) [...S.bricks].forEach((q) => { combo = 0; kill(q); });
            if (S.left <= 0) cleared();
        };
        const cleared = () => {
            const was = wall(), quick = S.wallSecs <= QUICK, wholeWord = was.li === [...WORDS[was.wi]].length - 1;
            add(25 + (quick ? 20 : 0) + (wholeWord ? 50 : 0));
            S.walls.push(Math.round(S.wallSecs));
            S.level++;
            let text = wholeWord
                ? t('“' + WORDS[was.wi] + '” শব্দটা পুরো হল: +' + digits(75 + (quick ? 20 : 0)) + '! এবার “' + word() + '”', '“' + WORDS[was.wi] + '” is spelt: +' + (75 + (quick ? 20 : 0)) + '! Next word “' + word() + '”')
                : t('“' + was.ch + '” শেষ: +' + digits(25 + (quick ? 20 : 0)) + '! এবার “' + letter() + '”', '“' + was.ch + '” cleared: +' + (25 + (quick ? 20 : 0)) + '! Now “' + letter() + '”');
            if (quick) text = t('ঝটপট! ', 'Quick! ') + text;
            if (wholeWord) { words++; if (S.lives < 3) { S.lives++; text += t(' · একটা বল ফেরত', ' · a ball back'); } }
            ctx.toast(text, 'is-good'); ctx.announce(text); ctx.sound('win'); flash = .5;
            if (S.level === 1) ctx.later(() => ctx.toast(t('নিচের চলন্ত সারি: প্রতিটা ইটে ৩', 'The sliding row below: 3 a brick')), 1900);
            if (S.level === 2) ctx.later(() => ctx.toast(t('মোটা দাগের ইটে দু বার লাগে', 'Thick-edged bricks take two hits')), 1900);
            S.caps = []; lay(); serve();
        };
        const at = (x, y) => { const cx = Math.floor((x - OX) / BW), cy = Math.floor((y - OY) / BH); return cx < 0 || cy < 0 || cx >= COLS || cy >= ROWS ? null : S.bricks.find((b) => b.x === cx && b.y === cy); };
        const rowAt = (x, y) => (y > RY - R && y < RY + BH + R ? S.row.find((q) => x > q.x - R && x < q.x + q.w + R) : null);
        const rowHit = (q) => {
            idle = 0;
            if (--q.hp > 0) { ctx.sound('tick'); burst(q.x + q.w / 2, RY + BH / 2, C.paper, 3); return; }
            S.row.splice(S.row.indexOf(q), 1);
            add(3); puff(q.x + q.w / 2, RY, '+' + digits(3), C.pink); burst(q.x + q.w / 2, RY + BH / 2, C.pink, 9);
            ctx.sound('good'); ctx.haptic(8);
            gift(q.x + q.w / 2, RY + BH, false);
        };
        const move = (b, dist) => {
            const v = Math.hypot(b.vx, b.vy) || 1, ux = b.vx / v, uy = b.vy / v;
            for (let left = dist; left > 0 && !b.dead; left -= 3) {
                const d = Math.min(3, left);
                b.x += ux * d;
                let br = at(b.x + Math.sign(ux) * R, b.y);
                if (br) { smash(br); if (fire <= 0) { b.x -= ux * d; b.vx = -b.vx; return; } }
                if (rowAt(b.x, b.y)) { const q = rowAt(b.x, b.y); b.x -= ux * d; b.vx = -b.vx; rowHit(q); return; }
                if (b.x < R) { b.x = R; b.vx = Math.abs(b.vx); return; }
                if (b.x > W - R) { b.x = W - R; b.vx = -Math.abs(b.vx); return; }
                b.y += uy * d;
                br = at(b.x, b.y + Math.sign(uy) * R);
                if (br) { smash(br); if (fire <= 0) { b.y -= uy * d; b.vy = -b.vy; return; } }
                if (rowAt(b.x, b.y)) { const q = rowAt(b.x, b.y); b.y -= uy * d; b.vy = -b.vy; rowHit(q); return; }
                if (b.y < R + 30) { b.y = R + 30; b.vy = Math.abs(b.vy); return; }
                if (uy > 0 && b.y + R >= BY && b.y + R <= BY + 14 && Math.abs(b.x - S.x) <= S.bw / 2 + R) {
                    // where the ball meets the bat decides where it goes: the middle sends it straight up, the ends sideways
                    const rel = Math.max(-1, Math.min(1, (b.x - S.x) / (S.bw / 2))), sp = pace();
                    let a = rel * 1.05;
                    // a helping hand, only after a dry spell: two seconds without a brick and the bat sends the ball at one
                    if (idle > 2 && S.bricks.length) { const q = S.bricks[Math.floor(rnd() * S.bricks.length)]; a = Math.atan2(OX + q.x * BW + BW / 2 - b.x, BY - R - (OY + q.y * BH + BH / 2)); }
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
            g.fillStyle = C.navy; g.fillRect(-8, -8, W + 16, H + 16);
            g.fillStyle = 'rgba(221,241,250,.04)'; for (let i = 0; i < 12; i++) g.fillRect(0, 30 + i * 40, W, 20);
            // the letter itself, written faintly behind its bricks: what the wall is, and what shows as it breaks
            if (ghost) { g.globalAlpha = .26; g.drawImage(ghost, OX, OY, COLS * BW, ROWS * BH); g.globalAlpha = 1; }
            // the top line: balls left, the word being spelt (done letters gold, this one ringed), bricks left
            g.fillStyle = C.night; g.fillRect(0, 0, W, 34);
            for (let i = 0; i < 3; i++) { g.beginPath(); g.arc(18 + i * 18, 17, 6, 0, 7); g.fillStyle = i < S.lives ? C.paper : 'rgba(255,251,244,.2)'; g.fill(); }
            g.font = '700 20px "Noto Serif Bengali", "Anek Bangla", serif'; g.textAlign = 'center';
            const ls = [...word()], x0 = W / 2 - (ls.length - 1) * 15;
            ls.forEach((ch, i) => {
                const x = x0 + i * 30, now = i === wall().li;
                if (now) { g.fillStyle = C.red; rr(x - 14, 3, 28, 28, 8); g.fill(); }
                g.fillStyle = now ? '#fff' : i < wall().li ? C.gold : 'rgba(221,241,250,.45)'; g.fillText(ch, x, 24);
            });
            g.fillStyle = C.sky; g.font = '700 14px "Anek Bangla", sans-serif'; g.textAlign = 'right';
            g.fillText(t('বাকি ' + digits(S.left), S.left + ' left'), W - 12, 22);
            // the quick-wall clock: a wall cleared before this line runs out pays 20 more
            if (!limit && S.started && S.wallSecs < QUICK) { g.fillStyle = C.gold; g.fillRect(0, 34, W * (1 - S.wallSecs / QUICK), 3); }
            if (limit) { g.fillStyle = C.red; g.fillRect(0, 34, W * Math.max(0, 1 - S.clock / limit), 3); }
            const tone = [C.gold, C.pink, C.blue, C.peach, C.deep];
            S.bricks.forEach((b) => {
                const x = OX + b.x * BW, y = OY + b.y * BH;
                g.fillStyle = flash > 0 ? C.paper : tone[(b.y + S.level) % 5]; g.fillRect(x + 1, y + 1, BW - 2, BH - 2);
                if (b.bomb && flash <= 0) { g.fillStyle = C.red; g.fillRect(x + 1, y + 1, BW - 2, BH - 2); g.fillStyle = '#fff'; g.font = '800 13px sans-serif'; g.textAlign = 'center'; g.fillText('✦', x + BW / 2, y + BH - 3); }
                if (b.hp > 1) { g.strokeStyle = C.paper; g.lineWidth = 2.5; g.strokeRect(x + 2.5, y + 2.5, BW - 5, BH - 5); g.fillStyle = C.navy; g.fillRect(x + BW / 2 - 4, y + BH / 2 - 1, 8, 2); }
            });
            S.row.forEach((q) => {
                g.fillStyle = C.paper; rr(q.x, RY, q.w, BH, 4); g.fill(); g.lineWidth = 2; g.strokeStyle = q.hp > 1 ? C.red : C.gold; g.stroke();
                g.fillStyle = C.navy; g.font = '800 11px sans-serif'; g.textAlign = 'center'; g.fillText('+' + digits(3), q.x + q.w / 2, RY + 11);
            });
            S.caps.forEach((c) => {
                const bad = c.kind === 'narrow';
                g.fillStyle = bad ? C.red : C.paper; g.strokeStyle = bad ? C.paper : C.gold; g.lineWidth = 2;
                rr(c.x - 19, c.y - 11, 38, 22, 11); g.fill(); g.stroke();
                g.fillStyle = bad ? '#fff' : c.kind === 'fire' ? C.red : C.navy; g.font = '800 14px sans-serif'; g.textAlign = 'center';
                g.fillText(c.kind === 'wide' ? '↔' : c.kind === 'multi' ? '●●●' : c.kind === 'fire' ? '▲▲' : '✕', c.x, c.y + 5);
            });
            // the bat: a cricket-bat brown with a red grip in the middle
            g.fillStyle = narrow > 0 ? C.pink : C.gold; rr(S.x - S.bw / 2, BY, S.bw, 12, 6); g.fill(); g.lineWidth = 2; g.strokeStyle = C.paper; g.stroke();
            g.fillStyle = C.red; g.fillRect(S.x - 9, BY + 2, 18, 8);
            S.balls.forEach((b) => {
                if (!b.stuck && !ctx.reduced) { const v = Math.hypot(b.vx, b.vy) || 1; g.globalAlpha = .3; g.beginPath(); g.arc(b.x - b.vx / v * 9, b.y - b.vy / v * 9, R - 1.5, 0, 7); g.fillStyle = fire > 0 ? C.red : C.paper; g.fill(); g.globalAlpha = 1; }
                g.beginPath(); g.arc(b.x, b.y, R, 0, 7); g.fillStyle = fire > 0 ? C.gold : C.paper; g.fill(); g.lineWidth = fire > 0 ? 3 : 2; g.strokeStyle = C.red; g.stroke();
            });
            sparks.forEach((p) => { g.globalAlpha = p.life / .45; g.fillStyle = p.colour; g.fillRect(p.x - 2, p.y - 2, 4, 4); });
            puffs.forEach((p) => { g.globalAlpha = Math.max(0, p.life / .9); g.fillStyle = p.colour; g.font = '800 17px "Anek Bangla", sans-serif'; g.textAlign = 'center'; g.fillText(p.text, p.x, p.y); });
            g.globalAlpha = 1;
            // a new wall is named large for a moment: "এবার: ল"
            if (intro > 0) {
                g.globalAlpha = Math.min(1, intro * 2.5);
                g.fillStyle = C.paper; g.beginPath(); g.arc(W / 2, 350, 54, 0, 7); g.fill(); g.lineWidth = 4; g.strokeStyle = C.red; g.stroke();
                g.fillStyle = C.navy; g.textAlign = 'center'; g.font = '700 13px "Anek Bangla", sans-serif'; g.fillText(t('এবার', 'Now'), W / 2, 322);
                g.font = '700 50px "Noto Serif Bengali", "Anek Bangla", serif'; g.fillText(letter(), W / 2, 376);
                g.globalAlpha = 1;
            }
            g.restore();
        };

        lay(); serve();
        // the web font may arrive after the first wall was drawn: lay it again, only while nothing has been played
        document.fonts?.ready?.then(() => { if (!S.started && !S.over) lay(); });
        ctx.loop((dt) => {
            shake = Math.max(0, shake - dt); flash = Math.max(0, flash - dt); intro = Math.max(0, intro - dt);
            puffs.forEach((p) => { p.life -= dt; p.y -= 26 * dt; }); puffs = puffs.filter((p) => p.life > 0);
            sparks.forEach((p) => { p.life -= dt; p.x += p.vx * dt; p.y += p.vy * dt; p.vy += 300 * dt; }); sparks = sparks.filter((p) => p.life > 0);
            if (S.over) { draw(); return; }
            if (dir) target = Math.min(W, Math.max(0, S.x + dir * 70));
            wide = Math.max(0, wide - dt); narrow = Math.max(0, narrow - dt); fire = Math.max(0, fire - dt);
            S.bw += ((narrow > 0 ? 48 : wide > 0 ? 116 : 76) - S.bw) * Math.min(1, dt * 10);
            S.x += (Math.min(W - S.bw / 2, Math.max(S.bw / 2, target)) - S.x) * Math.min(1, dt * (dir ? 12 : 40));
            S.balls.forEach((b) => { if (b.stuck) b.x = S.x; });
            if (!S.started) { draw(); return; }
            S.clock += dt; idle += dt; S.wallSecs += dt;
            if (S.clock >= 30 && said < 30) { said = 30; ctx.toast(t('নতুন উপহার ▲▲: আগুনে বল ইট ফুঁড়ে যায়', 'New gift ▲▲: a fire ball goes through bricks')); }
            if (S.clock >= 60 && said < 60) { said = 60; ctx.toast(t('লাল ✕ এড়িয়ে যান: ব্যাট ছোট হয়', 'Dodge the red ✕: it shrinks the bat')); }
            if (S.balls.some((b) => b.stuck) && (serveIn -= dt) <= 0) launch();
            // the sliding row
            if (S.row.length) {
                const lo = Math.min(...S.row.map((q) => q.x)), hi = Math.max(...S.row.map((q) => q.x + q.w));
                if (lo + rowV * dt < 8) rowV = Math.abs(rowV); if (hi + rowV * dt > W - 8) rowV = -Math.abs(rowV);
                S.row.forEach((q) => { q.x += rowV * dt; });
            }
            for (const b of S.balls) {
                if (b.stuck) continue;
                // never a ball that only goes sideways
                const sp = pace();
                if (Math.abs(b.vy) < sp * .3) b.vy = (b.vy < 0 ? -1 : 1) * sp * .3;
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
                c.y += 150 * dt;
                if (c.y > BY - 8 && c.y < BY + 20 && Math.abs(c.x - S.x) < S.bw / 2 + 16) {
                    c.got = true;
                    if (c.kind === 'wide') { wide = 12; narrow = 0; puff(c.x, BY - 14, t('চওড়া ব্যাট!', 'Wide bat!')); ctx.sound('good'); }
                    else if (c.kind === 'narrow') { narrow = 7; wide = 0; puff(c.x, BY - 14, t('ছোট ব্যাট!', 'Short bat!'), C.pink); ctx.sound('bad'); shake = .15; }
                    else if (c.kind === 'fire') { fire = 6; puff(c.x, BY - 14, t('আগুনে বল!', 'Fire ball!'), C.pink); ctx.sound('win'); }
                    else {
                        const b = S.balls.find((q) => !q.stuck) || S.balls[0];
                        if (b && !b.stuck && S.balls.length < 6) [-.5, .5].forEach((a) => S.balls.push({ x: b.x, y: b.y, vx: b.vx * Math.cos(a) - b.vy * Math.sin(a), vy: b.vx * Math.sin(a) + b.vy * Math.cos(a) }));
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
