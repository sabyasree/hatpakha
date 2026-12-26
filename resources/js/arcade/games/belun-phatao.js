/* D494: বেলুন ফাটাও (Pop the Balloons). Balloons float up; a rule at the top says which ones to pop: odd numbers,
   vowels, the red ones… and the rule changes every twenty seconds (every fifteen after the first two). Three slips end the run (a wrong balloon popped,
   or a right one that got away). Endless. Each balloon is a real button; logo palette only; a colour is never the
   only sign (in the colour round each colour carries its own shape).
   The curve is fixed and the same for everyone (said on the page): the rules come in a set order and the balloons
   rise faster with time (gently for 40 s, then twice as steeply, down to a floor nobody outlasts). Finger or mouse: tap. Keys: 1-5 pops the highest balloon of that column. */

hpArcade.mount('belun-phatao', (() => {
    const VOWELS = 'অআইঈউঊঋএঐওঔ', CONS = 'কখগঘচছজঝটঠডঢতথদধনপফবভমযরলশসহ';
    const TONES = [['red', '★', 'লাল', 'red'], ['gold', '▲', 'সোনালি', 'gold'], ['blue', '■', 'নীল', 'blue'], ['pink', '◆', 'গোলাপি', 'pink'], ['paper', '●', 'সাদা', 'white']];
    const play = (limit) => (stage, ctx) => {
        const { t, el, digits } = ctx, en = ctx.lang === 'en';
        ctx.css(`
            .bp { position: relative; margin-inline: auto; max-width: 26rem; }
            .bp-rule { display: flex; align-items: center; gap: .6rem; margin-bottom: .5rem; min-height: 3.4rem; border: 2px solid #fff; border-radius: 1rem; background: var(--color-red); padding: .35rem .8rem; color: #fff; }
            .bp-rule b { flex: 1; font-family: var(--font-display); font-size: 1.35rem; line-height: 1.2; }
            .bp-rule.is-new { animation: hp-arc-pop .35s ease-out; }
            .bp-side { text-align: end; font-weight: 800; line-height: 1.25; white-space: nowrap; }
            .bp-sky { position: relative; overflow: hidden; height: min(56vh, 26rem); border-radius: 1rem; background: var(--color-navy) radial-gradient(rgba(221,241,250,.12) 1.2px, transparent 1.6px) 0 0 / 26px 26px; touch-action: manipulation; }
            .bp-sky.is-hit { animation: hp-arc-shake .25s; }
            /* D507: a laptop 768 high: the sky a little lower, so the whole stage is in the first screen (it ran 9-11px under) */
            @media (min-width: 1024px) and (max-height: 800px) { .bp-sky { height: min(52vh, 26rem); } }
            .bp-d { position: absolute; left: 0; top: 0; display: grid; place-items: center; width: 58px; height: 68px; border: 2px solid var(--color-navy); border-radius: 50% 50% 50% 50% / 45% 45% 55% 55%; padding: 0 0 4px; font-family: var(--font-serif); font-size: 1.5rem; font-weight: 700; line-height: 1; color: var(--color-navy); will-change: transform; cursor: pointer; box-shadow: inset -6px -7px 0 rgba(19,33,44,.14), inset 5px 6px 0 rgba(255,255,255,.3); }
            .bp-d::after { content: ""; position: absolute; left: 50%; top: 100%; width: 2px; height: 22px; margin-left: -1px; background: rgba(221,241,250,.6); }
            .bp-d.is-red { background: var(--color-red); color: #fff; } .bp-d.is-gold { background: var(--color-peach); } .bp-d.is-blue { background: var(--color-sky-light); } .bp-d.is-pink { background: var(--color-pink); } .bp-d.is-paper { background: var(--color-paper); }
            .bp-d.is-gone { transition: opacity .2s, transform .2s; opacity: 0; pointer-events: none; }
            .bp-d.is-away { transition: opacity .5s; opacity: 0; pointer-events: none; }
            .bp-hint { position: absolute; inset: 42% 0 auto; z-index: 2; margin: 0 auto; width: fit-content; max-width: 86%; border-radius: 999px; background: var(--color-paper); padding: .4rem 1rem; text-align: center; font-weight: 700; color: var(--color-navy); pointer-events: none; }
            .bp-plus { position: absolute; font-weight: 800; color: var(--color-peach); pointer-events: none; animation: hp-arc-rise .6s ease-out forwards; }
            .bp-bar { position: absolute; inset: 0 0 auto; height: 4px; background: var(--color-red); transform-origin: left; }
            @media (prefers-reduced-motion: reduce) { .bp-d.is-gone, .bp-d.is-away { transition: none; } .bp-sky.is-hit { animation: none; } }
        `);
        const rnd = ctx.random();
        const pick = (list) => list[Math.floor(rnd() * list.length)];
        const num = (lo, hi) => lo + Math.floor(rnd() * (hi - lo + 1));
        const letters = (set) => (en ? set : ctx.clusters(set));
        const V = letters(en ? [...'AEIOU'] : VOWELS), K = letters(en ? [...'BCDFGHJKLMNPRSTVWY'] : CONS);
        /* the rules, in the order they come: [the line at the top, a balloon of the right kind, one of the wrong kind] */
        const numRule = (bn, english, ok, lo, hi) => ({ text: () => t(bn, english), make: (good) => { for (;;) { const n = num(lo, hi); if (ok(n) === good) return { n }; } } });
        const RULES = [
            numRule('বিজোড় সংখ্যা ফাটান', 'Pop the odd numbers', (n) => n % 2 === 1, 1, 20),
            { text: () => t('স্বরবর্ণ ফাটান', 'Pop the vowels'), make: (good) => ({ text: pick(good ? V : K) }) },
            { text: () => t('লাল ★ বেলুন ফাটান', 'Pop the red ★ balloons'), make: (good) => ({ tone: good ? 0 : num(1, 4), shape: true }) },
            numRule('জোড় সংখ্যা ফাটান', 'Pop the even numbers', (n) => n % 2 === 0, 11, 99),
            numRule('৫ দিয়ে ভাগ যায়, এমন সংখ্যা ফাটান', 'Pop the numbers 5 divides', (n) => n % 5 === 0, 1, 60),
            { text: () => t('ব্যঞ্জনবর্ণ ফাটান', 'Pop the consonants'), make: (good) => ({ text: pick(good ? K : V) }) },
            numRule('৫০-এর চেয়ে বড় সংখ্যা ফাটান', 'Pop the numbers above 50', (n) => n > 50, 20, 80),
            { text: () => t('নীল ■ বেলুন ফাটান', 'Pop the blue ■ balloons'), make: (good) => ({ tone: good ? 2 : pick([0, 1, 3, 4]), shape: true }) },
            numRule('৩ দিয়ে ভাগ যায়, এমন সংখ্যা ফাটান', 'Pop the numbers 3 divides', (n) => n % 3 === 0, 1, 40),
        ];
        const ruleText = el('b'), rule = el('div', { class: 'bp-rule', role: 'status' }, [ruleText]);
        const lives = el('div', { 'aria-hidden': 'true' }), mult = el('div', { 'aria-hidden': 'true' });
        rule.append(el('div', { class: 'bp-side' }, [lives, mult]));
        const sky = el('div', { class: 'bp-sky' });
        const hint = el('p', { class: 'bp-hint', text: t('উপরের নিয়ম মেনে বেলুনে টোকা দিন', 'Tap the balloons the rule asks for') });
        const bar = limit ? el('div', { class: 'bp-bar' }) : null;
        sky.append(hint, bar || '');
        stage.append(el('div', { class: 'bp' }, [rule, sky]));

        const S = { drops: [], rule: 0, score: 0, clock: 0, slips: 0, streak: 0, popped: 0, started: false, over: false, good: (d) => d.good };
        if (ctx.test) sky.hp = S;                 // a play-test bot reads the run's state here; never set for a player
        let size = [sky.clientWidth || 330, sky.clientHeight || 410], wait = .3, bestSaid = false, nearSaid = false, ruleAt = 0, rights = 0;
        ctx.on(window, 'resize', () => { size = [sky.clientWidth, sky.clientHeight]; });
        const best = ctx.best();
        const hit = ctx.milestones([20, 50, 100, 200, 400]);
        // the ramp is steep after the first two rules and has a floor nobody outlasts for long
        const riseSecs = () => Math.max(1.9, 5 - Math.min(40, S.clock) * .012 - Math.max(0, S.clock - 40) * .024);
        const gap = () => Math.max(.36, .78 - S.clock * .003);
        const times = () => (S.streak >= 10 ? 3 : S.streak >= 5 ? 2 : 1);
        const label = (d) => (d.text ?? (d.n !== undefined ? digits(d.n) : TONES[d.tone][1]));
        const hud = () => {
            lives.textContent = '●'.repeat(3 - S.slips) + '○'.repeat(S.slips); mult.textContent = times() > 1 ? '×' + digits(times()) : '';
            ruleText.textContent = digits(RULES[S.rule % RULES.length].text());
            S.drops.forEach((d) => { d.el.firstChild.textContent = label(d); });
            ctx.score(S.score);
        };
        const xy = (d) => [(d.col + .5) / 5 * size[0] - 29 + Math.sin(S.clock * 1.3 + d.ph) * 5, size[1] + 10 - d.p * (size[1] + 100)];
        const place = (d) => { const [x, y] = xy(d); d.el.style.transform = 'translate(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px)'; };
        const drop = (d, cls) => { S.drops.splice(S.drops.indexOf(d), 1); d.el.classList.add(cls); if (cls === 'is-gone') d.el.style.transform += ' scale(1.6)'; d.el.disabled = true; ctx.later(() => d.el.remove(), 520); };
        const plus = (d, text) => { const [x, y] = xy(d); const n = el('span', { class: 'bp-plus', text, style: 'left:' + (x + 16) + 'px;top:' + y + 'px' }); sky.append(n); ctx.later(() => n.remove(), 620); };
        const spawn = () => {
            const open = [0, 1, 2, 3, 4].filter((c) => !S.drops.some((d) => d.col === c && d.p < .22));
            if (!open.length || S.drops.length >= 9) return;
            // about two in five are the right kind; never three wrong ones in a row without a right one coming
            const good = rnd() < .4 || rights >= 3;
            rights = good ? 0 : rights + 1;
            const d = { ...RULES[S.rule % RULES.length].make(good), good, col: pick(open), p: 0, ph: rnd() * 6 };
            d.tone ??= num(0, 4);
            const name = (d.shape ? t(TONES[d.tone][2] + ' বেলুন', TONES[d.tone][3] + ' balloon') : label(d));
            d.el = el('button', { type: 'button', class: 'bp-d is-' + TONES[d.tone][0], 'aria-label': name }, [el('span', { text: label(d) })]);
            ctx.on(d.el, 'pointerdown', (e) => { e.preventDefault(); tap(d); });
            ctx.on(d.el, 'click', (e) => { if (!e.detail) tap(d); });
            S.drops.push(d); place(d); sky.append(d.el);
        };
        const begin = () => { if (!S.started && !S.over) { S.started = true; hint.remove(); ctx.start(); } };
        const slip = (text) => {
            S.slips++; S.streak = 0;
            ctx.sound('bad'); ctx.haptic(60);
            sky.classList.remove('is-hit'); void sky.offsetWidth; sky.classList.add('is-hit');
            ctx.toast(text); ctx.announce(text + ' ' + t('আর ' + digits(3 - S.slips) + 'টা সুযোগ', (3 - S.slips) + ' chances left'));
            hud();
            if (S.slips >= 3) end();
        };
        const tap = (d) => {
            if (S.over || !S.drops.includes(d)) return;
            begin();
            drop(d, 'is-gone');
            if (!d.good) { slip(t('ওটা নয়! ' + digits(RULES[S.rule % RULES.length].text()), 'Not that one! ' + RULES[S.rule % RULES.length].text())); return; }
            S.streak++; S.popped++;
            const got = times();
            S.score += got;
            plus(d, '+' + digits(got));
            ctx.sound('pop'); ctx.haptic(8);
            if (S.streak === 5 || S.streak === 10) ctx.toast(t('পরপর ' + digits(S.streak) + 'টা! এবার ×' + digits(times()), S.streak + ' in a row! Now ×' + times()), 'is-good');
            hit(S.score);
            if (best && !bestSaid) {
                if (S.score > best) { bestSaid = true; ctx.toast(t('নিজের সেরা পেরোলেন!', 'Past your best!'), 'is-good'); }
                else if (best - S.score <= 3 && !nearSaid) { nearSaid = true; ctx.near(t('আর ' + digits(best - S.score + 1) + ' হলেই নতুন সেরা!', (best - S.score + 1) + ' more for a new best!')); }
            }
            hud();
        };
        const end = () => {
            if (S.over) return;
            S.over = true;
            const timeUp = limit && S.clock >= limit;
            ctx.later(() => ctx.finish({
                score: S.score, won: S.score > 0, detail: { popped: S.popped, rules: S.rule + 1, secs: Math.round(S.clock) },
                stars: S.score >= 150 ? 3 : S.score >= 60 ? 2 : S.score >= 20 ? 1 : 0,
                title: timeUp ? t('সময় শেষ!', 'Time!') : best !== null && S.score > best ? null : t('খেলা শেষ!', 'Game over!'),
                text: t(digits(S.popped) + 'টা ঠিক বেলুন, ' + digits(S.rule + 1) + 'টা নিয়ম', S.popped + ' right balloons through ' + (S.rule + 1) + ' rules'),
                card: t('বেলুন ফাটিয়েছি', 'Balloons popped'),
            }), timeUp ? 50 : 450);
        };
        ctx.keys({ '*': (e) => {
            const n = '12345'.indexOf(e.key) + 1 || '১২৩৪৫'.indexOf(e.key) + 1;
            const d = n && S.drops.filter((q) => q.col === n - 1).sort((a, b) => b.p - a.p)[0];
            if (!d) return false;
            tap(d);
        } });

        hud();
        ctx.loop((dt) => {
            if (S.over) return;
            if (S.started) S.clock += dt;
            if (bar) bar.style.transform = 'scaleX(' + Math.max(0, 1 - S.clock / limit) + ')';
            // a new rule every twenty seconds: the balloons in the air drift off unharmed, and there is a breath before the next ones
            if (S.clock - ruleAt >= (S.rule < 2 ? 20 : 15)) {
                ruleAt = S.clock; S.rule++; rights = 3;
                [...S.drops].forEach((d) => drop(d, 'is-away'));
                hud();
                rule.classList.remove('is-new'); void rule.offsetWidth; rule.classList.add('is-new');
                ctx.sound('good'); ctx.haptic(25);
                ctx.toast(t('নিয়ম বদল!', 'New rule!'), 'is-good');
                ctx.announce(t('নিয়ম বদল: ', 'New rule: ') + ruleText.textContent);
                wait = 1;
            }
            if ((wait -= dt) <= 0) { spawn(); wait = S.started ? gap() * (.8 + rnd() * .4) : 1.2; }
            // before the first tap the balloons rise slowly and the right ones wait in the middle: nobody loses before they begin
            const v = dt / riseSecs() * (S.started ? 1 : .6);
            for (const d of [...S.drops]) {
                d.p += S.started || d.p < .5 || !d.good ? v : 0;
                if (d.p >= 1) {
                    drop(d, 'is-away');
                    if (d.good && S.started) slip(t('একটা ঠিক বেলুন উড়ে গেল', 'A right balloon got away'));
                } else place(d);
            }
            if (limit && S.clock >= limit) end();
        });
        return { redraw: hud };
    };
    return { init: play(0), short: play(50) };
})());
