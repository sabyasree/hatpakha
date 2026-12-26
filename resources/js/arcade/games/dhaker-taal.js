/* D494: ঢাকের তাল (Drum Beat). Beats come down two lanes, one for each stick; strike the drum as a beat reaches its
   ring. In time fills the drum's strength, a miss or a stray stroke drains it; at empty the run ends. Endless.
   The beat is always shown (falling beats, beat lines, rings that pulse), so it plays the same with the sound off;
   with the sound on (the shell's switch) each stroke sounds through the shell's helper.
   One canvas and two big buttons, logo palette only; the lanes differ by side and by the syllable written on the beat
   (ধা left, না right), never by colour alone. The curve is fixed and the same for everyone (said on the page):
   a count of four, then eight easy beats as a rehearsal (a slip there costs nothing), then quarter beats; off-beats from 30 s, both sticks together from 60 s, a faster tempo from 90 s, quick
   rolls from 120 s, faster again from 150 s.
   Finger: the two buttons, or the left and right half of the picture. Keys: F and J, or ← and →. */

hpArcade.mount('dhaker-taal', (() => {
    /* bars of sixteen steps: L left stick, R right stick, B both, . rest. Each stage of the run draws from its own list. */
    const BARS = [
        ['L...R...L...R...', 'L...L...R...R...', 'L...R...L.......', 'R...L...R...L...'],
        ['L...R.R.L...R...', 'L.L.R...L.L.R...', 'L...R...L.R.L...', 'R.R.L...R.R.L...'],
        ['B...L.R.B...L.R.', 'L.R.B...L.R.B...', 'B...R...B...L...', 'L.L.R.R.B...B...'],
        ['L.R.L.R.B...R...', 'B.L.R...B.L.R...', 'L.R.R.L.B...B...'],
        ['L...R...LRL.R...', 'LRL.R...LRL.R...', 'B...LRL.B...RLR.', 'L.R.LRLRB...B...'],
    ];
    const play = (limit) => (stage, ctx) => {
        const { t, el, digits } = ctx;
        const C = { sky: '#DDF1FA', navy: '#13212C', night: '#12304A', red: '#CB1B32', gold: '#EFC08D', deep: '#E39A6A', peach: '#FBEBD8', pink: '#F08D90', paper: '#FFFBF4', blue: '#7CCBEE' };
        ctx.css(`
            .dt { margin-inline: auto; width: min(100%, calc(min(50vh, 27rem) * 360 / 380)); }
            .dt canvas { display: block; width: 100%; height: auto; border-radius: 1rem; touch-action: none; }
            .dt-pads { display: grid; grid-template-columns: 1fr 1fr; gap: .6rem; margin-top: .6rem; }
            .dt-pads .hp-arc-k { min-height: 76px; flex-direction: column; gap: .1rem; border-radius: 1.2rem; font-size: 1.9rem; touch-action: none; }
            .dt-pads .hp-arc-k small { font-family: var(--font-sans); font-size: .8rem; font-weight: 700; }
            .dt-pads .hp-arc-k:nth-child(1) { background: var(--color-peach); }
            .dt-pads .hp-arc-k:nth-child(2) { background: var(--color-pink); }
            .dt-pads .hp-arc-k.is-down { transform: translateY(3px) scale(.97); box-shadow: none; }
            .dt-pads kbd { display: none; }
            @media (hover: hover) and (pointer: fine) { .dt-pads kbd { display: inline; font: inherit; } }
        `);
        const W = 360, H = 380, HIT = 300, LX = [108, 252], LEAD = 1.7, T0 = 3, WARM = 8;
        const dpr = Math.min(2, window.devicePixelRatio || 1);
        const cv = el('canvas', { width: W * dpr, height: H * dpr, role: 'img', 'aria-label': t('ঢাকের তাল: তাল নেমে এসে গোল দাগে পৌঁছলে F বা J টিপুন', 'Drum beat: press F or J as a beat reaches its ring') });
        const g = cv.getContext('2d');
        g.scale(dpr, dpr);
        const pad = (i) => el('button', { type: 'button', class: 'hp-arc-k', 'aria-label': i ? t('ডান কাঠি', 'Right stick') : t('বাঁ কাঠি', 'Left stick') }, [el('span', { text: i ? 'না' : 'ধা' }), el('small', {}, [i ? t('ডান কাঠি', 'Right stick') : t('বাঁ কাঠি', 'Left stick'), el('kbd', { text: i ? ' · J' : ' · F' })])]);
        const pads = [pad(0), pad(1)];
        stage.append(el('div', { class: 'dt' }, [cv, el('div', { class: 'dt-pads' }, pads)]));

        const rnd = ctx.random();
        const S = { notes: [], time: 0, score: 0, power: 70, run: 0, top: 0, hits: 0, exact: 0, started: false, over: false, HIT, LEAD };
        if (ctx.test) cv.hp = S;                 // a play-test bot reads the run's state here; never set for a player
        let barAt = T0, barNo = 0, noteNo = 0, warmEnd = 1e9, counted = 0, frameAt = performance.now(), marks = [[], []], glow = [0, 0], said = 0, bestSaid = false, nearSaid = false, lastBar = '', beats = [];
        const best = ctx.best();
        const hit = ctx.milestones([50, 100, 250, 500, 1000, 2000, 4000]);
        const stageAt = (s) => (s < 30 ? 0 : s < 60 ? 1 : s < 90 ? 2 : s < 120 ? 3 : 4);
        const bpmAt = (s) => (s < 90 ? 96 : s < 150 ? 112 : Math.min(150, 126 + Math.floor((s - 150) / 30) * 6));
        const times = () => (S.run >= 30 ? 3 : S.run >= 10 ? 2 : 1);
        const now = () => S.time + (S.started && !S.over && !document.hidden ? Math.min(.05, (performance.now() - frameAt) / 1000) : 0);

        /* the next bar, written a bar ahead of where it is heard */
        const write = () => {
            const beat = 60 / bpmAt(barAt), list = BARS[stageAt(barAt)];
            let bar = list[Math.floor(rnd() * list.length)];
            if (bar === lastBar) bar = list[(list.indexOf(bar) + 1) % list.length];
            if (barNo < 2) bar = BARS[0][0];                 // the rehearsal: left, right, left, right, twice
            lastBar = bar;
            [...bar].forEach((c, i) => {
                const at = barAt + i * beat / 4;
                const warm = noteNo < WARM;
                if (c !== '.') { noteNo++; if (noteNo === WARM) warmEnd = at + .2; }
                if (c === 'L' || c === 'B') S.notes.push({ at, lane: 0, both: c === 'B', warm });
                if (c === 'R' || c === 'B') S.notes.push({ at, lane: 1, both: c === 'B', warm });
                if (i % 4 === 0) beats.push({ at, first: i === 0 });
            });
            barAt += beat * 4; barNo++;
        };
        const mark = (lane, text, colour) => marks[lane].unshift({ text, colour, life: .7 });
        const add = (n) => {
            S.score += n; ctx.score(S.score); hit(S.score);
            if (best && !bestSaid) {
                if (S.score > best) { bestSaid = true; ctx.toast(t('নিজের সেরা পেরোলেন!', 'Past your best!'), 'is-good'); }
                else if (best - S.score <= 6 && !nearSaid) { nearSaid = true; ctx.near(t('আর ' + digits(best - S.score + 1) + ' হলেই নতুন সেরা!', (best - S.score + 1) + ' more for a new best!')); }
            }
        };
        const drain = (n) => { S.power = Math.max(0, S.power - (S.time < 33 ? n * .5 : n)); if (S.run >= 10) ctx.announce(t('তাল কাটল', 'The run broke')); S.run = 0; if (S.power <= 0) end(); };
        const end = () => {
            if (S.over) return;
            S.over = true;
            const timeUp = limit && S.time >= limit + T0;
            if (!timeUp) { ctx.sound('bad'); ctx.haptic(70); }
            ctx.later(() => ctx.finish({
                score: S.score, won: S.score > 0, detail: { hits: S.hits, exact: S.exact, run: S.top, secs: Math.round(S.time) },
                stars: S.score >= 800 ? 3 : S.score >= 300 ? 2 : S.score >= 80 ? 1 : 0,
                title: timeUp ? t('সময় শেষ!', 'Time!') : best !== null && S.score > best ? null : t('তাল কেটে গেল', 'The beat got away'),
                text: t(digits(S.hits) + 'টা ঘা তালে, তার ' + digits(S.exact) + 'টা একদম ঠিক · সেরা টানা ' + digits(S.top), S.hits + ' strokes in time, ' + S.exact + ' of them exact · best run ' + S.top)
                    + ' · ' + t('পৌঁছেছিলেন: ', 'Reached: ') + [t('সোজা তাল', 'straight beats'), t('ফাঁকের তাল', 'off-beats'), t('জোড়া তাল', 'tied beats'), t('বাড়তি লয়', 'the faster tempo'), t('দ্রুত বোল', 'quick rolls')][stageAt(S.time)],
                card: t('ঢাক বাজিয়েছি', 'Drum played'),
            }), timeUp ? 50 : 450);
        };
        const strike = (lane) => {
            if (S.over) return;
            if (!S.started) { S.started = true; ctx.start(); frameAt = performance.now(); }
            glow[lane] = .18;
            pads[lane].classList.add('is-down'); ctx.later(() => pads[lane].classList.remove('is-down'), 90);
            const at = now(), note = S.notes.find((n) => n.lane === lane && !n.done && Math.abs(n.at - at) <= .17);
            ctx.haptic(6);
            if (!note) {
                // a stroke with no beat near it: only counted against the player once the beats have begun to arrive
                // ...and never in the rehearsal
                if (S.notes.some((n) => n.at - at < LEAD * .6)) { mark(lane, t('বেতাল', 'Stray'), C.pink); if (at > warmEnd) { drain(8); ctx.sound('bad'); } else ctx.sound(lane ? 'pop' : 'tap'); }
                else ctx.sound(lane ? 'pop' : 'tap');
                return;
            }
            note.done = true;
            const off = at - note.at, exact = Math.abs(off) <= .06;
            S.hits++; S.run++; S.top = Math.max(S.top, S.run);
            if (exact) S.exact++;
            S.power = Math.min(100, S.power + (exact ? 3 : 2));
            add((exact ? 2 : 1) * times());
            // an honest word on every stroke: exact, or which side of the beat it fell
            mark(lane, exact ? t('একদম!', 'Exact!') : off < 0 ? t('একটু আগে', 'A bit early') : t('একটু পরে', 'A bit late'), exact ? C.gold : C.sky);
            note.pop = .25;
            ctx.sound(lane ? 'pop' : 'tap');
            if (S.run === 10 || S.run === 30) ctx.toast(t('টানা ' + digits(S.run) + '! এবার ×' + digits(times()), S.run + ' in a row! Now ×' + times()), 'is-good');
        };
        pads.forEach((b, i) => { ctx.on(b, 'pointerdown', (e) => { e.preventDefault(); strike(i); }); ctx.on(b, 'click', (e) => { if (!e.detail) strike(i); }); });
        ctx.on(cv, 'pointerdown', (e) => { e.preventDefault(); const r = cv.getBoundingClientRect(); strike(e.clientX - r.left < r.width / 2 ? 0 : 1); });
        const key = (i) => (e) => { if (!e.repeat) strike(i); };
        ctx.keys({ f: key(0), j: key(1), ArrowLeft: key(0), ArrowRight: key(1), d: key(0), k: key(1) });

        const yOf = (at) => HIT - (at - S.time) / LEAD * (HIT - 10);
        const draw = () => {
            g.fillStyle = C.navy; g.fillRect(0, 0, W, H);
            // the two lanes
            LX.forEach((x, i) => { g.fillStyle = i ? 'rgba(240,141,144,.07)' : 'rgba(239,192,141,.07)'; g.fillRect(x - 56, 0, 112, H); });
            // beat lines: the tempo can be read without hearing it
            beats.forEach((b) => { const y = yOf(b.at); if (y < -4 || y > HIT + 4) return; g.fillStyle = b.first ? 'rgba(221,241,250,.4)' : 'rgba(221,241,250,.14)'; g.fillRect(40, y - 1, W - 80, b.first ? 2 : 1); });
            // the rings: they swell on every beat
            const beat = 60 / bpmAt(S.time), ph = S.started ? ((S.time - T0) / beat % 1 + 1) % 1 : (performance.now() / 625) % 1, swell = ctx.reduced ? 0 : Math.max(0, 1 - ph * 3) * 5;
            LX.forEach((x, i) => {
                g.beginPath(); g.arc(x, HIT, 27 + swell, 0, 7); g.fillStyle = glow[i] > 0 ? (i ? C.pink : C.gold) : C.night; g.fill();
                g.lineWidth = 4; g.strokeStyle = C.paper; g.stroke();
                g.beginPath(); g.arc(x, HIT, 17, 0, 7); g.lineWidth = 1.5; g.strokeStyle = i ? C.pink : C.gold; g.stroke();
            });
            // the beats themselves; two that belong together are tied with a bar
            g.font = '700 19px "Noto Serif Bengali", serif'; g.textAlign = 'center'; g.textBaseline = 'middle';
            S.notes.forEach((n) => {
                const y = n.done ? HIT : yOf(n.at);
                if (y < -30) return;
                if (n.both && n.lane === 0 && !n.done) { g.fillStyle = C.paper; g.fillRect(LX[0], y - 3, LX[1] - LX[0], 6); }
                const r = n.done ? 21 + (.25 - n.pop) * 60 : 21;
                g.globalAlpha = n.done ? Math.max(0, n.pop / .25) : n.missed ? .3 : 1;
                g.beginPath(); g.arc(LX[n.lane], y, r, 0, 7); g.fillStyle = n.lane ? C.pink : C.gold; g.fill(); g.lineWidth = 2.5; g.strokeStyle = C.paper; g.stroke();
                if (!n.done) { g.fillStyle = C.navy; g.fillText(n.lane ? 'না' : 'ধা', LX[n.lane], y + 1); }
                g.globalAlpha = 1;
            });
            g.textBaseline = 'alphabetic';
            marks.forEach((list, i) => list.forEach((m) => { g.globalAlpha = Math.max(0, m.life / .7); g.fillStyle = m.colour; g.font = '800 17px "Anek Bangla", sans-serif'; g.fillText(m.text, LX[i], HIT + 52 - (.7 - m.life) * 14); }));
            g.globalAlpha = 1;
            // the top: the drum's strength, and the run
            g.fillStyle = C.night; g.fillRect(0, 0, W, 34);
            g.fillStyle = 'rgba(255,251,244,.18)'; g.fillRect(12, 13, 150, 9);
            g.fillStyle = S.power > 30 ? C.gold : C.red; g.fillRect(12, 13, 150 * S.power / 100, 9);
            g.fillStyle = C.paper; g.font = '700 14px "Anek Bangla", sans-serif'; g.textAlign = 'left'; g.fillText(t('জোর', 'Strength'), 170, 23);
            g.textAlign = 'right'; g.fillStyle = times() > 1 ? C.gold : C.sky;
            // in the rehearsal the top line says so (a slip costs nothing there); after it, the run
            g.fillText(S.started && S.time < warmEnd ? t('মহড়া: ভুলে জোর কমে না', 'Rehearsal: slips are free') : S.run > 1 ? t('টানা ' + digits(S.run), 'Run ' + S.run) + (times() > 1 ? ' · ×' + digits(times()) : '') : '', W - 12, 23);
            if (limit) { g.fillStyle = C.red; g.fillRect(0, 31, W * Math.max(0, 1 - Math.max(0, S.time - T0) / limit), 3); }
            if (!S.started) {
                g.fillStyle = C.paper; g.beginPath(); g.ellipse(W / 2, 150, 150, 26, 0, 0, 7); g.fill();
                g.fillStyle = C.navy; g.font = '700 16px "Anek Bangla", sans-serif'; g.textAlign = 'center'; g.fillText(t('তাল গোল দাগে এলে ঢাকে ঘা দিন', 'Strike as a beat reaches its ring'), W / 2, 156);
            }
            g.textAlign = 'center';
            // the count-in: one, two, three, four on the beat, then the first beats arrive
            if (S.started && counted > 0 && S.time < T0) {
                g.fillStyle = C.paper; g.beginPath(); g.arc(W / 2, 150, 44, 0, 7); g.fill(); g.lineWidth = 4; g.strokeStyle = C.red; g.stroke();
                g.fillStyle = C.navy; g.font = '800 50px "Anek Bangla", sans-serif'; g.fillText(digits(counted), W / 2, 168);
            }
        };

        ctx.loop((dt) => {
            frameAt = performance.now();
            glow = glow.map((v) => Math.max(0, v - dt));
            marks = marks.map((list) => list.filter((m) => (m.life -= dt) > 0).slice(0, 1));
            S.notes.forEach((n) => { if (n.done) n.pop -= dt; });
            if (S.over || !S.started) { draw(); return; }
            S.time += dt;
            const s = S.time;
            // four counts before the first bar, one to a beat
            const count = Math.floor((s - (T0 - 2.5)) / .625) + 1;
            if (count >= 1 && count <= 4 && count !== counted) { counted = count; ctx.sound('tick'); ctx.announce(digits(count)); }
            if (warmEnd < 1e9 && s > warmEnd && !said) { said = 1; ctx.toast(t('মহড়া শেষ: এবার আসল বাজনা!', 'Rehearsal over: now for real!'), 'is-good'); }
            if (s >= 30 && said < 30) { said = 30; ctx.toast(t('এবার ফাঁকের তালও', 'Off-beats too now')); }
            if (s >= 60 && said < 60) { said = 60; ctx.toast(t('জোড়া তাল: দু কাঠি একসঙ্গে', 'Tied beats: both sticks together')); }
            if (s >= 90 && said < 90) { said = 90; ctx.toast(t('লয় বাড়ল!', 'The tempo is up!')); }
            if (s >= 120 && said < 120) { said = 120; ctx.toast(t('এবার দ্রুত বোল', 'Quick rolls now')); }
            if (s >= 150 && said < 150) { said = 150; ctx.toast(t('আরও দ্রুত লয়!', 'Faster still!')); }
            while (barAt < s + LEAD + .5 && !(limit && barAt >= limit + T0)) write();
            for (const n of S.notes) {
                if (!n.done && !n.missed && s - n.at > .17) { n.missed = true; mark(n.lane, t('ফসকাল', 'Missed'), C.pink); if (n.warm) S.run = 0; else drain(12); }
            }
            S.notes = S.notes.filter((n) => (n.done ? n.pop > 0 : s - n.at < .6));
            beats = beats.filter((b) => s - b.at < .2);
            if (limit && s >= limit + T0 + .4) end();
            draw();
        });
        ctx.score(0); draw();
        return { redraw: () => { ctx.score(S.score); draw(); } };   // the digits switch: the bar and the picture in the other digits
    };
    return { init: play(0), short: play(50) };
})());
