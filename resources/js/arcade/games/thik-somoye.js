/* D494: কাঁটা থামাও (Right on Time). A needle sweeps to and fro over an open hand-fan; stop it on the red mark. Each
   hit makes the mark narrower and the needle quicker. Three misses end the run. Endless.
   One canvas and one big button, logo palette only; the mark is known by its place and its white edges, the bonus
   mark by its star, never by colour alone. The curve is fixed and the same for everyone (said on the page): the mark
   narrows and the needle quickens with every hit; the mark drifts from 30 s, a small star mark worth 5 appears from
   60 s, the needle runs fast in the middle and slow at the ends from 90 s, the mark blinks from 120 s.
   Finger or mouse: tap the picture or the button. Keys: Space or Enter. */

hpArcade.mount('thik-somoye', (() => {
    const play = (limit) => (stage, ctx) => {
        const { t, el, digits } = ctx;
        const C = { sky: '#DDF1FA', navy: '#13212C', night: '#12304A', red: '#CB1B32', gold: '#EFC08D', deep: '#E39A6A', peach: '#FBEBD8', pink: '#F08D90', paper: '#FFFBF4', blue: '#7CCBEE' };
        ctx.css(`
            .ts { margin-inline: auto; width: min(100%, calc(min(46vh, 24rem) * 360 / 330)); }
            .ts canvas { display: block; width: 100%; height: auto; border-radius: 1rem; touch-action: none; cursor: pointer; }
            .ts-stop { margin-top: .6rem; width: 100%; min-height: 84px; border-radius: 1.2rem; font-family: var(--font-display); font-size: 1.7rem; touch-action: none; }
            .ts-stop.is-down { transform: translateY(3px) scale(.98); box-shadow: none; }
        `);
        const W = 360, H = 330, CX = 180, CY = 270, R = 158;
        const dpr = Math.min(2, window.devicePixelRatio || 1);
        const cv = el('canvas', { width: W * dpr, height: H * dpr, role: 'img', 'aria-label': t('কাঁটা থামানোর খেলা: কাঁটা লাল দাগে এলে স্পেস টিপুন', 'Stop-the-needle game: press Space when the needle is on the red mark') });
        const g = cv.getContext('2d');
        g.scale(dpr, dpr);
        const stop = el('button', { type: 'button', class: 'hp-arc-k is-red ts-stop', text: t('থামান', 'Stop') });
        stage.append(el('div', { class: 'ts' }, [cv, stop]));

        const rnd = ctx.random();
        const S = { a: 0, m: .5, hw: .11, star: null, score: 0, clock: 0, hits: 0, misses: 0, run: 0, exact: 0, frozen: 0, started: false, over: false };
        if (ctx.test) cv.hp = S;                 // a play-test bot reads the run's state here; never set for a player
        let phase = 0, base = .5, sweeps = 0, centres = 0, word = null, flash = 0, shake = 0, said = 0, bestSaid = false, nearSaid = false, lastA = 0;
        const best = ctx.best();
        const hit = ctx.milestones([25, 50, 100, 200, 400, 800]);
        const rate = () => Math.min(1.3, .5 + S.hits * .02);                 // sweeps a second
        const times = () => (S.run >= 10 ? 3 : S.run >= 5 ? 2 : 1);
        const tri = (x) => { const f = ((x % 2) + 2) % 2; return f < 1 ? f : 2 - f; };
        const place = () => {
            S.hw = Math.max(.03, .11 - S.hits * .004);
            // the new mark is never where the needle stands, so a second tap at once cannot score
            do { base = .12 + rnd() * .76; } while (Math.abs(base - S.a) < .2);
            S.m = base;
            S.star = null;
            if (S.clock > 60 && rnd() < .5) { let s; do { s = .08 + rnd() * .84; } while (Math.abs(s - base) < S.hw * 2 + .12 || Math.abs(s - S.a) < .15); S.star = { m: s, hw: Math.max(.016, S.hw * .45) }; }
            sweeps = 0;
        };
        const say = (text, colour) => { word = { text, colour, life: 1 }; };
        const add = (n) => {
            S.score += n; ctx.score(S.score); hit(S.score);
            if (best && !bestSaid) {
                if (S.score > best) { bestSaid = true; ctx.toast(t('নিজের সেরা পেরোলেন!', 'Past your best!'), 'is-good'); }
                else if (best - S.score <= 4 && !nearSaid) { nearSaid = true; ctx.near(t('আর ' + digits(best - S.score + 1) + ' হলেই নতুন সেরা!', (best - S.score + 1) + ' more for a new best!')); }
            }
        };
        const end = () => {
            if (S.over) return;
            S.over = true;
            const timeUp = limit && S.clock >= limit;
            ctx.later(() => ctx.finish({
                score: S.score, won: S.score > 0, detail: { hits: S.hits, exact: S.exact, secs: Math.round(S.clock) },
                stars: S.score >= 120 ? 3 : S.score >= 45 ? 2 : S.score >= 12 ? 1 : 0,
                title: timeUp ? t('সময় শেষ!', 'Time!') : best !== null && S.score > best ? null : t('ফসকে গেল!', 'Missed!'),
                text: t(digits(S.hits) + ' বার দাগে থামিয়েছেন, তার ' + digits(S.exact) + ' বার একদম মাঝে', S.hits + ' stops on the mark, ' + S.exact + ' of them dead centre'),
                card: t('ঠিক সময়ে থামিয়েছি', 'Stopped right on time'),
            }), timeUp ? 50 : 700);
        };
        const miss = (text) => {
            S.misses++; S.run = 0; shake = .3; centres = 0;
            say(text, C.pink);
            ctx.sound('bad'); ctx.haptic(60);
            ctx.announce(text + ' ' + t('আর ' + digits(3 - S.misses) + 'টা সুযোগ', (3 - S.misses) + ' chances left'));
            if (S.misses >= 3) end();
        };
        const press = (e) => {
            e?.preventDefault?.();
            if (S.over || e?.repeat) return;
            if (!S.started) { S.started = true; ctx.start(); return; }       // the first tap only sets the needle going
            if (S.frozen > 0) return;
            stop.classList.add('is-down'); ctx.later(() => stop.classList.remove('is-down'), 100);
            S.frozen = .5;
            const d = Math.abs(S.a - S.m), ds = S.star ? Math.abs(S.a - S.star.m) : 9;
            if (S.star && ds <= S.star.hw) {
                S.hits++; S.run++; S.exact++; add(5 * times()); flash = .3;
                say(t('তারা! +' + digits(5 * times()), 'Star! +' + 5 * times()), C.gold); ctx.sound('win'); ctx.haptic([10, 20, 10]);
            } else if (d <= S.hw) {
                const exact = d <= S.hw / 3, got = (exact ? 3 : 1) * times();
                S.hits++; S.run++; if (exact) S.exact++;
                add(got); flash = .3;
                centres = exact ? centres + 1 : 0;
                // three dead-centre stops in a row give a lost chance back
                const back = exact && centres % 3 === 0 && S.misses > 0;
                if (back) { S.misses--; ctx.toast(t('পরপর তিন বার একদম মাঝে: একটা সুযোগ ফেরত!', 'Three dead-centre stops in a row: a chance back!'), 'is-good'); }
                say(exact ? t('একদম মাঝে! +' + digits(got), 'Dead centre! +' + got) : '+' + digits(got), exact ? C.gold : C.sky);
                ctx.sound(exact ? 'good' : 'pop'); ctx.haptic(exact ? 18 : 8);
                if (S.run === 5 || S.run === 10) ctx.toast(t('পরপর ' + digits(S.run) + ' বার! এবার ×' + digits(times()), S.run + ' in a row! Now ×' + times()), 'is-good');
            } else {
                // how far off, in degrees of the fan (it opens 180°): said as it was
                const off = Math.max(1, Math.round((Math.min(d - S.hw, S.star ? ds - S.star.hw : 9)) * 180));
                miss(off <= 4 ? t('একচুলের জন্য! মাত্র ' + digits(off) + '° দূরে', 'By a hair! Only ' + off + '° off') : t(digits(off) + '° দূরে থামল', 'Stopped ' + off + '° off'));
            }
        };
        ctx.on(cv, 'pointerdown', press);
        ctx.on(stop, 'pointerdown', press);
        ctx.on(stop, 'click', (e) => { if (!e.detail) press(e); });
        ctx.keys({ ' ': press, Enter: press });

        const pt = (a, r) => [CX + Math.cos(Math.PI + a * Math.PI) * r, CY + Math.sin(Math.PI + a * Math.PI) * r];
        const wedge = (m, hw, r0, r1, fill) => { g.beginPath(); g.arc(CX, CY, r1, Math.PI + (m - hw) * Math.PI, Math.PI + (m + hw) * Math.PI); g.arc(CX, CY, r0, Math.PI + (m + hw) * Math.PI, Math.PI + (m - hw) * Math.PI, true); g.closePath(); g.fillStyle = fill; g.fill(); };
        const draw = () => {
            g.save();
            g.fillStyle = C.navy; g.fillRect(0, 0, W, H);
            if (shake > 0 && !ctx.reduced) g.translate((rnd() - .5) * 8, 0);
            // the fan: eighteen blades, a rim, a handle
            for (let i = 0; i < 18; i++) wedge((i + .5) / 18, .5 / 18, 34, R, i % 2 ? C.night : 'rgba(18,48,74,.45)');
            g.beginPath(); g.arc(CX, CY, R, Math.PI, 0); g.lineWidth = 5; g.strokeStyle = flash > 0 ? C.gold : C.paper; g.stroke();
            g.beginPath(); g.arc(CX, CY, R - 30, Math.PI, 0); g.lineWidth = 1.5; g.strokeStyle = 'rgba(221,241,250,.35)'; g.stroke();
            g.fillStyle = C.deep; g.fillRect(CX - 7, CY, 14, 52); g.strokeStyle = C.paper; g.lineWidth = 2; g.strokeRect(CX - 7, CY, 14, 52);
            // the mark: red, white at its two edges, gold at its heart; from 120 s it blinks but stays where it is
            const dim = S.clock > 120 && !S.frozen && Math.sin(S.clock * 5) < -.2 ? .18 : 1;
            g.globalAlpha = dim;
            wedge(S.m, S.hw, R - 30, R, C.red); wedge(S.m, S.hw / 3, R - 30, R, C.gold);
            [S.m - S.hw, S.m + S.hw].forEach((a) => { const [x0, y0] = pt(a, R - 34), [x1, y1] = pt(a, R + 6); g.beginPath(); g.moveTo(x0, y0); g.lineTo(x1, y1); g.lineWidth = 3; g.strokeStyle = C.paper; g.stroke(); });
            g.globalAlpha = 1;
            if (S.star) {
                wedge(S.star.m, S.star.hw, R - 30, R, C.gold);
                const [sx, sy] = pt(S.star.m, R + 16);
                g.fillStyle = C.gold; g.font = '800 18px sans-serif'; g.textAlign = 'center'; g.fillText('★', sx, sy + 6);
            }
            // the needle
            const [nx, ny] = pt(S.a, R + 2), [bx, by] = pt(S.a, 20);
            g.beginPath(); g.moveTo(bx, by); g.lineTo(nx, ny); g.lineWidth = 6; g.lineCap = 'round'; g.strokeStyle = C.navy; g.stroke();
            g.lineWidth = 3; g.strokeStyle = C.paper; g.stroke();
            g.beginPath(); g.arc(nx, ny, 7, 0, 7); g.fillStyle = C.paper; g.fill(); g.lineWidth = 2.5; g.strokeStyle = C.red; g.stroke();
            g.beginPath(); g.arc(CX, CY, 26, 0, 7); g.fillStyle = C.gold; g.fill(); g.lineWidth = 3; g.strokeStyle = C.paper; g.stroke();
            // the time for this stop: a red ring round the hub that runs out over four sweeps of the needle
            if (S.started && !S.over && !S.frozen) {
                const left = Math.max(0, 1 - (sweeps + ((phase % 1) + 1) % 1) / 4);
                g.beginPath(); g.arc(CX, CY, 20, -Math.PI / 2, -Math.PI / 2 + left * Math.PI * 2); g.lineWidth = 6; g.strokeStyle = left < .3 ? C.red : C.navy; g.stroke();
            }
            // the top: chances left, the run; under the fan: the word for the last stop
            for (let i = 0; i < 3; i++) { g.beginPath(); g.arc(20 + i * 20, 22, 7, 0, 7); g.fillStyle = i < 3 - S.misses ? C.pink : 'rgba(255,251,244,.18)'; g.fill(); }
            g.font = '700 15px "Anek Bangla", sans-serif'; g.textAlign = 'right'; g.fillStyle = times() > 1 ? C.gold : C.sky;
            g.fillText(S.run > 1 ? t('পরপর ' + digits(S.run), 'Run ' + S.run) + (times() > 1 ? ' · ×' + digits(times()) : '') : '', W - 14, 27);
            if (limit) { g.fillStyle = C.red; g.fillRect(0, 0, W * Math.max(0, 1 - S.clock / limit), 4); }
            g.textAlign = 'center';
            if (!S.started) { g.fillStyle = C.paper; g.font = '700 16px "Anek Bangla", sans-serif'; g.fillText(t('কাঁটা লাল দাগে এলে থামান', 'Stop the needle on the red mark'), CX, 78); }
            else if (word) { g.globalAlpha = Math.min(1, word.life * 2); g.fillStyle = word.colour; g.font = '800 21px "Anek Bangla", sans-serif'; g.fillText(word.text, CX, 78 - (1 - word.life) * 8); g.globalAlpha = 1; }
            g.restore();
        };

        place();
        ctx.loop((dt) => {
            flash = Math.max(0, flash - dt); shake = Math.max(0, shake - dt);
            if (word && (word.life -= dt * .8) <= 0) word = null;
            if (S.over) { draw(); return; }
            if (!S.started) { phase += dt * .5; S.a = tri(phase); draw(); return; }
            S.clock += dt;
            const s = S.clock;
            if (s >= 30 && said < 30) { said = 30; ctx.toast(t('দাগ এবার সরে সরে যাবে', 'The mark drifts now')); }
            if (s >= 60 && said < 60) { said = 60; ctx.toast(t('তারা-দাগ: ছোট, কিন্তু ' + digits(5) + ' পয়েন্ট', 'The star mark: small, but worth 5')); }
            if (s >= 90 && said < 90) { said = 90; ctx.toast(t('কাঁটা এবার মাঝখানে জোরে ছোটে', 'The needle now runs fast in the middle')); }
            if (s >= 120 && said < 120) { said = 120; ctx.toast(t('দাগ এবার মিটমিট করবে', 'The mark blinks now')); }
            if (S.frozen > 0) {
                if ((S.frozen -= dt) <= 0) { S.frozen = 0; place(); }
            } else {
                phase += dt * rate();
                const x = tri(phase);
                S.a = s > 90 ? (1 - Math.cos(Math.PI * x)) / 2 : x;
                if (s > 30) S.m = Math.min(.96 - S.hw, Math.max(.04 + S.hw, base + Math.sin(s * 1.6) * .07));
                // no waiting about: four sweeps without a stop count as a miss
                if ((S.a - lastA) * (lastA - (S.prev ?? lastA)) < 0) sweeps++;
                S.prev = lastA; lastA = S.a;
                if (sweeps >= 4) { S.frozen = .5; miss(t('সময় ফুরোল: থামানো হল না', 'Out of time: no stop made')); }
            }
            if (limit && s >= limit) end();
            draw();
        });
        ctx.score(0); draw();
        return { redraw: () => { ctx.score(S.score); draw(); } };   // the digits switch: the bar and the picture in the other digits
    };
    return { init: play(0), short: play(45) };
})());
