/* D494: অক্ষর বৃষ্টি (Letter Rain). Letters fall like rain; one letter is called at the top: tap that one before it
   reaches the ground. Three slips end the run (a wrong tap, or the called letter landing). Endless.
   Drawn with buttons (each drop is a real button with its letter as its name), logo palette only.
   Only real letters: the alphabet, a consonant with a vowel sign, and standard conjuncts. The curve is fixed and the
   same for everyone (said on the page): the rain quickens with every catch; look-alike letters fall beside the
   called one from 30 s, letters with vowel signs from 60 s, wind from 90 s, conjuncts from 120 s.
   Finger or mouse: tap the drop. Keys: 1-5 pops the lowest drop of that column; a Bengali keyboard can type the letter. */

hpArcade.mount('okkhor-brishti', (() => {
    const BASE = 'অআইঈউঊঋএঐওঔকখগঘঙচছজঝঞটঠডঢণতথদধনপফবভমযরলশষসহড়ঢ়য়';
    const ALIKE = ['বরকধঝ', 'ডড়উঊঙ', 'যয়ষঘ', 'নণমস', 'অআত', 'এঐ', 'ওঔ', 'চছঢঢ়', 'ইঈহ', 'খথ', 'পগশ', 'টঠঢ', 'ভত', 'দফ', 'লণ', 'জঙ'];
    const KARS = ['া', 'ি', 'ী', 'ু', 'ূ', 'ে', 'ো'], HEADS = 'কগতদনপবমরলসহ';
    const JOINED = 'ক্ষ ক্ত ক্র ঙ্ক ঙ্গ চ্ছ জ্ঞ ঞ্চ ঞ্জ ট্ট ণ্ড ত্ত ত্র দ্ধ দ্ব ন্ত ন্দ ন্ধ প্র ব্দ ম্প ম্ব ল্প শ্চ ষ্ট ষ্ণ স্ত স্থ স্ব হ্ম'.split(' ');
    const play = (limit) => (stage, ctx) => {
        const { t, el, digits } = ctx;
        ctx.css(`
            .ob { position: relative; margin-inline: auto; max-width: 26rem; }
            .ob-top { display: flex; align-items: center; gap: .6rem; margin-bottom: .5rem; }
            .ob-call { display: flex; align-items: center; gap: .6rem; flex: 1; font-weight: 700; color: var(--color-sky); }
            .ob-coin { display: grid; place-items: center; width: 4rem; height: 4rem; border: 3px solid #fff; border-radius: 50%; background: var(--color-peach); font-family: var(--font-serif); font-size: 2.3rem; font-weight: 700; line-height: 1; color: var(--color-navy); box-shadow: 0 0 0 3px var(--color-red); }
            .ob-coin.is-new { animation: hp-arc-pop .3s ease-out; }
            .ob-side { text-align: end; font-weight: 800; line-height: 1.3; }
            .ob-lives { letter-spacing: .15rem; color: var(--color-pink); }
            .ob-mult { min-height: 1.3em; color: var(--color-peach); }
            .ob-sky { position: relative; overflow: hidden; height: min(58vh, 27rem); border-radius: 1rem; background: #0c161e repeating-linear-gradient(100deg, transparent 0 22px, rgba(124,203,238,.09) 22px 23px); touch-action: manipulation; }
            .ob-sky.is-hit { animation: hp-arc-shake .25s; }
            .ob-ground { position: absolute; inset: auto 0 0; height: 14px; background: var(--color-sky-light); border-top: 3px solid var(--color-sky); }
            .ob-d { position: absolute; left: 0; top: 0; display: grid; place-items: center; width: 54px; height: 58px; border: 2px solid var(--color-navy); border-radius: 50% 50% 50% 50% / 38% 38% 62% 62%; background: var(--color-sky); padding: 6px 0 0; font-family: var(--font-serif); font-size: 1.55rem; font-weight: 700; line-height: 1; color: var(--color-navy); will-change: transform; cursor: pointer; box-shadow: inset -4px -5px 0 rgba(124,203,238,.8); }
            .ob-d::before { content: ""; position: absolute; left: 50%; top: -9px; margin-left: -8px; border: 8px solid transparent; border-bottom: 11px solid var(--color-sky); border-top: 0; }
            .ob-d.is-gone { transition: opacity .25s, transform .25s; opacity: 0; pointer-events: none; }
            .ob-d.is-wrong { background: var(--color-pink); }
            .ob-d.is-wrong::before { border-bottom-color: var(--color-pink); }
            .ob-d.is-splash { transition: opacity .3s, transform .3s; opacity: 0; transform-origin: bottom; pointer-events: none; }
            .ob-hint { position: absolute; inset: 40% 0 auto; margin: 0 auto; width: fit-content; max-width: 86%; border-radius: 999px; background: var(--color-paper); padding: .4rem 1rem; text-align: center; font-weight: 700; color: var(--color-navy); pointer-events: none; }
            .ob-plus { position: absolute; font-weight: 800; color: var(--color-peach); pointer-events: none; animation: hp-arc-rise .6s ease-out forwards; }
            .ob-bar { position: absolute; inset: 0 0 auto; height: 4px; background: var(--color-red); transform-origin: left; }
            @media (prefers-reduced-motion: reduce) { .ob-d.is-gone, .ob-d.is-splash { transition: none; } .ob-sky.is-hit { animation: none; } }
        `);
        const rnd = ctx.random();
        const pick = (list) => list[Math.floor(rnd() * list.length)];
        const letters = ctx.clusters(BASE), alike = ALIKE.map((s) => ctx.clusters(s));
        const coin = el('span', { class: 'ob-coin', 'aria-hidden': 'true' });
        const lives = el('div', { class: 'ob-lives', 'aria-hidden': 'true' }), mult = el('div', { class: 'ob-mult', 'aria-hidden': 'true' });
        const sky = el('div', { class: 'ob-sky' }, [el('div', { class: 'ob-ground' })]);
        const hint = el('p', { class: 'ob-hint', text: t('যে অক্ষর ডাকা হল, সেই ফোঁটায় টোকা দিন', 'Tap the drop with the called letter') });
        const bar = limit ? el('div', { class: 'ob-bar' }) : null;
        sky.append(hint, bar || '');
        stage.append(el('div', { class: 'ob' }, [el('div', { class: 'ob-top' }, [el('div', { class: 'ob-call' }, [el('span', { text: t('ধরুন', 'Catch') }), coin]), el('div', { class: 'ob-side' }, [lives, mult])]), sky]));

        const S = { drops: [], target: '', score: 0, clock: 0, slips: 0, streak: 0, caught: 0, started: false, over: false };
        if (ctx.test) sky.hp = S;                 // a play-test bot reads the run's state here; never set for a player
        let size = [sky.clientWidth || 330, sky.clientHeight || 430], wait = .2, recent = [], said = 0, bestSaid = false, nearSaid = false;
        ctx.on(window, 'resize', () => { size = [sky.clientWidth, sky.clientHeight]; });
        const best = ctx.best();
        const hit = ctx.milestones([25, 50, 100, 200, 400, 800]);
        const fallSecs = () => Math.max(2.1, 4.4 - S.caught * .045);
        const gap = () => Math.max(.5, 1.05 - S.caught * .012);
        const times = () => (S.streak >= 10 ? 3 : S.streak >= 5 ? 2 : 1);
        const hud = () => { lives.textContent = '●'.repeat(3 - S.slips) + '○'.repeat(S.slips); mult.textContent = times() > 1 ? '×' + digits(times()) : ''; ctx.score(S.score); };

        /* what kind of letter is called now: plain, with a vowel sign (from 60 s), a conjunct (from 120 s) */
        const kindNow = () => { const r = rnd(); return S.clock > 120 && r < .35 ? 'joined' : S.clock > 60 && r < .7 ? 'kar' : 'plain'; };
        const call = () => {
            const kind = kindNow(), busy = new Set([...S.drops.map((d) => d.text), ...recent]);
            let text = '';
            for (let i = 0; i < 40 && (!text || busy.has(text)); i++) text = kind === 'joined' ? pick(JOINED) : kind === 'kar' ? pick([...HEADS]) + pick(KARS) : pick(letters);
            recent = [...recent, text].slice(-12);
            S.target = text; S.kind = kind; S.need = true;
            coin.textContent = text; coin.classList.remove('is-new'); void coin.offsetWidth; coin.classList.add('is-new');
            ctx.announce(t('ধরুন: ' + text, 'Catch: ' + text));
            wait = Math.min(wait, .3);
        };
        const other = () => {
            const T = S.target, busy = new Set(S.drops.map((d) => d.text));
            let pool = letters;
            if (S.kind === 'joined') pool = JOINED;
            else if (S.kind === 'kar') pool = [...KARS.map((k) => T[0] + k), T[0], ...[...HEADS].map((h) => h + T.slice(1))];       // the same consonant with another sign, or another consonant with the same sign
            else if (S.clock > 30 && rnd() < .7) pool = alike.find((g) => g.includes(T)) || letters;
            for (let i = 0; i < 20; i++) { const x = pick(pool); if (x !== T && !busy.has(x)) return x; }
            for (let i = 0; i < 20; i++) { const x = pick(letters); if (x !== T && !busy.has(x)) return x; }
            return null;
        };
        const spawn = () => {
            const open = [0, 1, 2, 3, 4].filter((c) => !S.drops.some((d) => d.col === c && d.p < .24));
            if (!open.length || S.drops.length >= 7) return;
            const text = S.need ? S.target : other();
            if (!text) return;
            const d = { text, col: pick(open), p: 0, ph: rnd() * 6, target: S.need, el: el('button', { type: 'button', class: 'ob-d', text, 'aria-label': text }) };
            S.need = false;
            ctx.on(d.el, 'pointerdown', (e) => { e.preventDefault(); tap(d); });
            ctx.on(d.el, 'click', (e) => { if (!e.detail) tap(d); });          // a keyboard's Enter on the focused drop
            S.drops.push(d); place(d); sky.append(d.el);
        };
        const xy = (d) => {
            const sway = S.clock > 90 ? Math.sin(S.clock * 1.7 + d.ph) * Math.min(18, size[0] / 5 / 2 - 27 + 10) : 0;
            return [(d.col + .5) / 5 * size[0] - 27 + sway, -70 + d.p * (size[1] - 14 - 58 + 70)];
        };
        const place = (d) => { const [x, y] = xy(d); d.el.style.transform = 'translate(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px)'; };
        const drop = (d, cls) => { S.drops.splice(S.drops.indexOf(d), 1); d.el.classList.add(cls); d.el.style.transform += cls === 'is-splash' ? ' scale(1.4,.3)' : ' scale(1.5)'; d.el.disabled = true; ctx.later(() => d.el.remove(), 320); };
        const plus = (d, text) => { const [x, y] = xy(d); const n = el('span', { class: 'ob-plus', text, style: 'left:' + (x + 14) + 'px;top:' + (y - 6) + 'px' }); sky.append(n); ctx.later(() => n.remove(), 620); };

        const begin = () => { if (!S.started && !S.over) { S.started = true; hint.remove(); ctx.start(); } };
        const slip = (text) => {
            S.slips++; S.streak = 0;
            ctx.sound('bad'); ctx.haptic(60);
            sky.classList.remove('is-hit'); void sky.offsetWidth; sky.classList.add('is-hit');
            ctx.toast(text); ctx.announce(text + ' ' + t('আর ' + digits(3 - S.slips) + 'টা সুযোগ', (3 - S.slips) + ' chances left'));
            hud();
            if (S.slips >= 3) end(); else call();
        };
        const tap = (d) => {
            if (S.over || !S.drops.includes(d)) return;
            begin();
            if (d.text !== S.target) { d.el.classList.add('is-wrong'); drop(d, 'is-gone'); slip(t('ওটা “' + d.text + '”, ডাকা হয়েছিল “' + S.target + '”', 'That was “' + d.text + '”; the call was “' + S.target + '”')); return; }
            S.streak++; S.caught++;
            const quick = d.p < .5, got = (quick ? 2 : 1) * times();
            S.score += got;
            plus(d, '+' + digits(got)); drop(d, 'is-gone');
            ctx.sound(quick ? 'good' : 'pop'); ctx.haptic(8);
            if (S.streak === 5 || S.streak === 10) ctx.toast(t('পরপর ' + digits(S.streak) + 'টা! এবার ×' + digits(times()), S.streak + ' in a row! Now ×' + times()), 'is-good');
            hit(S.score);
            if (best && !bestSaid) {
                if (S.score > best) { bestSaid = true; ctx.toast(t('নিজের সেরা পেরোলেন!', 'Past your best!'), 'is-good'); }
                else if (best - S.score <= 4 && !nearSaid) { nearSaid = true; ctx.near(t('আর ' + digits(best - S.score + 1) + ' হলেই নতুন সেরা!', (best - S.score + 1) + ' more for a new best!')); }
            }
            hud(); call();
        };
        const end = () => {
            if (S.over) return;
            S.over = true;
            const timeUp = limit && S.clock >= limit;
            ctx.later(() => ctx.finish({
                score: S.score, won: S.score > 0, detail: { caught: S.caught, secs: Math.round(S.clock) },
                stars: S.score >= 200 ? 3 : S.score >= 80 ? 2 : S.score >= 25 ? 1 : 0,
                title: timeUp ? t('সময় শেষ!', 'Time!') : best !== null && S.score > best ? null : t('বৃষ্টি থামল', 'The rain is over'),
                text: t(digits(S.caught) + 'টা অক্ষর ধরেছেন', S.caught + ' letters caught'),
                card: t('অক্ষর ধরেছি', 'Letters caught'),
            }), timeUp ? 50 : 450);
        };
        const lowest = (col) => S.drops.filter((d) => d.col === col).sort((a, b) => b.p - a.p)[0];
        ctx.keys({ '*': (e) => {
            const n = '12345'.indexOf(e.key) + 1 || '১২৩৪৫'.indexOf(e.key) + 1;
            const d = n ? lowest(n - 1) : S.drops.filter((q) => q.text === e.key).sort((a, b) => b.p - a.p)[0];
            if (!d) return false;
            tap(d);
        } });

        hud(); call();
        ctx.loop((dt) => {
            if (S.over) return;
            if (S.started) S.clock += dt;
            if (S.clock >= 30 && said < 30) { said = 30; ctx.toast(t('এবার দেখতে কাছাকাছি অক্ষরও পড়বে', 'Look-alike letters fall now')); }
            if (S.clock >= 60 && said < 60) { said = 60; ctx.toast(t('এবার কার-চিহ্ন সহ: কি, কী, কু…', 'Now with vowel signs: কি, কী, কু…')); }
            if (S.clock >= 90 && said < 90) { said = 90; ctx.toast(t('হাওয়া উঠেছে: ফোঁটা দুলবে', 'The wind is up: drops sway')); }
            if (S.clock >= 120 && said < 120) { said = 120; ctx.toast(t('এবার যুক্তাক্ষরও', 'Conjuncts too now')); }
            if (bar) bar.style.transform = 'scaleX(' + Math.max(0, 1 - S.clock / limit) + ')';
            if ((wait -= dt) <= 0) { spawn(); wait = S.started ? gap() * (.8 + rnd() * .4) : 1.1; }
            // before the first tap the rain is slow and the called letter waits near the middle: nobody loses before they begin
            const v = dt / fallSecs() * (S.started ? 1 : .55);
            for (const d of [...S.drops]) {
                d.p += S.started || d.p < .5 || !d.target ? v : 0;
                if (d.p >= 1) {
                    drop(d, 'is-splash');
                    if (d.target && S.started) slip(t('“' + d.text + '” মাটিতে পড়ে গেল', '“' + d.text + '” reached the ground'));
                    else if (d.target) S.need = true;
                } else place(d);
            }
            if (limit && S.clock >= limit) end();
        });
        return { redraw: hud };
    };
    return { init: play(0), short: play(50) };
})());
