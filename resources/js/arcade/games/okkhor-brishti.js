/* D494: অক্ষর বৃষ্টি (Letter Rain). Letters fall like rain; a letter is called at the top: tap that one before it
   reaches the ground. Three slips end the run (a wrong tap, or a called letter landing). Endless, three levels.
   Drawn with buttons (each drop is a real button with its letter as its name), logo palette only.
   Only real letters: the alphabet, a consonant with a vowel sign, and standard conjuncts.
   The curve is fixed and the same for everyone (said on the page) and it is steep: the rain falls faster every second
   and never stops quickening; and something new arrives every half minute that changes what the player must do:
   look-alike letters, TWO letters called at once (60 s), a cloud that hides the top of the sky (90 s), vowel signs,
   wind, conjuncts: in an order and from a second that depends on the level (LEVELS below). Ten in a row starts a
   five-second storm of double points; fifteen in a row gives a lost chance back.
   D499 (the blind re-test): the called letter never falls alone. Half the time the next call is a letter that is
   ALREADY falling among the others; otherwise one or two other drops come first and the called one enters together
   with another drop. Before the first tap three drops wait in three columns (the called one among them). So tapping
   whatever appeared last, unread, loses the three chances at once (tests/js/okkhor-brishti.check.mjs plays that).
   A tap goes to the drop whose middle is nearest the finger, and the wind sways all drops together, so a neighbour
   cannot take a tap.
   Finger or mouse: tap the drop. Keys: 1-5 pops the lowest drop of that column; a Bengali keyboard can type the letter. */

hpArcade.mount('okkhor-brishti', (() => {
    const BASE = 'অআইঈউঊঋএঐওঔকখগঘঙচছজঝঞটঠডঢণতথদধনপফবভমযরলশষসহড়ঢ়য়';
    const ALIKE = ['বরকধঝ', 'ডড়উঊঙ', 'যয়ষঘ', 'নণমস', 'অআত', 'এঐ', 'ওঔ', 'চছঢঢ়', 'ইঈহ', 'খথ', 'পগশ', 'টঠঢ', 'ভত', 'দফ', 'লণ', 'জঙ'];
    const KARS = ['া', 'ি', 'ী', 'ু', 'ূ', 'ে', 'ো'], HEADS = 'কগতদনপবমরলসহ';
    /* D506 (re-test C): a letter with a sign is a letter and then one of KARS. "ড়" (ড and a dot below) is one plain
       letter: read as a letter with a sign it gave drops that are no letter at all ("ব" with a dot). */
    const isKar = (text) => text.length > 1 && KARS.includes(text.slice(-1));
    const JOINED = 'ক্ষ ক্ত ক্র ঙ্ক ঙ্গ চ্ছ জ্ঞ ঞ্চ ঞ্জ ট্ট ণ্ড ত্ত ত্র দ্ধ দ্ব ন্ত ন্দ ন্ধ প্র ব্দ ম্প ম্ব ল্প শ্চ ষ্ট ষ্ণ স্ত স্থ স্ব হ্ম'.split(' ');
    /* a level: seconds a drop takes to fall at the start, how much of that is lost each second, the second from which
       each new thing comes (X = never), and the scores for one, two and three stars. D506 (re-test C): easy's third
       star was the furthest of the three (1,500) and medium's is a little nearer, so a practised player, not only a
       flawless one, can reach them. D507: one rule for all three: the third star stands at about 1.2 times what the
       good (not flawless) player of the play-test made (947, 817, 588), so hard's is 700 (800 was the furthest). */
    const X = 1e9;
    const LEVELS = {
        sohoj: { fall: 4.4, lose: .016, gap: 1.1, alike: 30, pair: 60, cloud: 90, kar: 120, wind: 150, joined: X, stars: [150, 600, 1100] },
        majhari: { fall: 3.7, lose: .016, gap: .95, alike: 0, kar: 30, pair: 60, cloud: 90, wind: 90, joined: 120, stars: [150, 500, 1000] },
        kothin: { fall: 3, lose: .015, gap: .8, alike: 0, kar: 0, joined: 30, pair: 60, wind: 60, cloud: 90, stars: [100, 400, 700] },
    };
    const play = (limit) => (stage, ctx) => {
        const { t, el, digits } = ctx;
        const L = LEVELS[ctx.level] || LEVELS.sohoj;
        ctx.css(`
            .ob { position: relative; margin-inline: auto; max-width: 26rem; }
            .ob-top { display: flex; align-items: center; gap: .6rem; margin-bottom: .5rem; }
            .ob-call { display: flex; align-items: center; gap: .5rem; flex: 1; font-weight: 700; color: var(--color-sky); }
            .ob-coin[hidden] { display: none; }
            .ob-coin { display: grid; place-items: center; width: 4rem; height: 4rem; border: 3px solid #fff; border-radius: 50%; background: var(--color-peach); font-family: var(--font-serif); font-size: 2.3rem; font-weight: 700; line-height: 1; color: var(--color-navy); box-shadow: 0 0 0 3px var(--color-red); }
            .ob-coin.is-new { animation: hp-arc-pop .3s ease-out; }
            .ob-side { text-align: end; font-weight: 800; line-height: 1.3; }
            .ob-lives { letter-spacing: .15rem; color: var(--color-pink); }
            .ob-mult { min-height: 1.3em; color: var(--color-peach); }
            .ob-sky { position: relative; overflow: hidden; height: min(58vh, 27rem); border-radius: 1rem; background: var(--color-navy) repeating-linear-gradient(100deg, transparent 0 22px, rgba(124,203,238,.09) 22px 23px); touch-action: manipulation; }
            .ob-sky.is-hit { animation: hp-arc-shake .25s; }
            .ob-ground { position: absolute; inset: auto 0 0; height: 14px; background: var(--color-sky-light); border-top: 3px solid var(--color-sky); }
            .ob-d { position: absolute; left: 0; top: 0; display: grid; place-items: center; width: 54px; height: 58px; border: 2px solid var(--color-navy); border-radius: 50% 50% 50% 50% / 38% 38% 62% 62%; background: var(--color-sky); padding: 6px 0 0; font-family: var(--font-serif); font-size: 1.55rem; font-weight: 700; line-height: 1; color: var(--color-navy); will-change: transform; cursor: pointer; box-shadow: inset -4px -5px 0 rgba(124,203,238,.8); }
            .ob-d::before { content: ""; position: absolute; left: 50%; top: -9px; margin-left: -8px; border: 8px solid transparent; border-bottom: 11px solid var(--color-sky); border-top: 0; }
            .ob-d.is-gone { transition: opacity .25s, transform .25s; opacity: 0; pointer-events: none; }
            .ob-d.is-wrong { background: var(--color-pink); }
            .ob-d.is-wrong::before { border-bottom-color: var(--color-pink); }
            .ob-d.is-splash { transition: opacity .3s, transform .3s; opacity: 0; transform-origin: bottom; pointer-events: none; }
            .ob-hint { position: absolute; inset: 66% 0 auto; margin: 0 auto; width: fit-content; max-width: 86%; border-radius: 999px; background: var(--color-paper); padding: .4rem 1rem; text-align: center; font-weight: 700; color: var(--color-navy); pointer-events: none; }
            .ob-plus { position: absolute; font-weight: 800; color: var(--color-peach); pointer-events: none; animation: hp-arc-rise .6s ease-out forwards; }
            .ob-sky.is-storm { box-shadow: inset 0 0 0 4px var(--color-peach); }
            .ob-say { position: absolute; inset: auto 0 22px; z-index: 3; margin: 0 auto; width: fit-content; max-width: 92%; border: 2px solid var(--color-navy); border-radius: 999px; background: var(--color-paper); padding: .3rem .9rem; text-align: center; font-weight: 700; color: var(--color-navy); pointer-events: none; animation: hp-arc-rise .25s ease-out; }
            .ob-say.is-good { background: var(--color-peach); }
            .ob-say:empty { display: none; }
            .ob-cloud { position: absolute; inset: 0 0 auto; z-index: 2; height: 32%; pointer-events: none; background: radial-gradient(ellipse 22% 38% at 18% 62%, var(--color-sky-tint) 98%, transparent), radial-gradient(ellipse 20% 38% at 50% 62%, var(--color-sky-tint) 98%, transparent), radial-gradient(ellipse 22% 38% at 84% 62%, var(--color-sky-tint) 98%, transparent), linear-gradient(var(--color-sky-tint) 62%, transparent 62%); animation: hp-arc-rise .5s ease-out; }
            .ob-bar { position: absolute; inset: 0 0 auto; height: 4px; background: var(--color-red); transform-origin: left; }
            @media (prefers-reduced-motion: reduce) { .ob-d.is-gone, .ob-d.is-splash { transition: none; } .ob-sky.is-hit, .ob-cloud { animation: none; } }
        `);
        const rnd = ctx.random();
        const pick = (list) => list[Math.floor(rnd() * list.length)];
        const letters = ctx.clusters(BASE), alike = ALIKE.map((s) => ctx.clusters(s));
        const coins = [0, 1].map(() => el('span', { class: 'ob-coin', 'aria-hidden': 'true' }));
        coins[1].hidden = true;
        const lives = el('div', { class: 'ob-lives', 'aria-hidden': 'true' }), mult = el('div', { class: 'ob-mult', 'aria-hidden': 'true' });
        const sky = el('div', { class: 'ob-sky' }, [el('div', { class: 'ob-ground' })]);
        const hint = el('p', { class: 'ob-hint', text: t('যে অক্ষর ডাকা হল, সেই ফোঁটায় টোকা দিন', 'Tap the drop with the called letter') });
        const bar = limit ? el('div', { class: 'ob-bar' }) : null;
        // this game's own notes show at the foot of the sky: the shell's note would sit on the called letters
        const note = el('div', { class: 'ob-say', 'aria-hidden': 'true' });
        sky.append(hint, note, bar || '');
        stage.append(el('div', { class: 'ob' }, [el('div', { class: 'ob-top' }, [el('div', { class: 'ob-call' }, [el('span', { text: t('ধরুন', 'Catch') }), ...coins]), el('div', { class: 'ob-side' }, [lives, mult])]), sky]));

        const S = { drops: [], calls: [], score: 0, clock: ctx.test && window.hpArcadeFrom ? Number(window.hpArcadeFrom) : 0, slips: 0, streak: 0, caught: 0, storm: 0, started: false, over: false };
        if (ctx.test) sky.hp = S;                 // a play-test bot reads the run's state here; never set for a player
        let size = [sky.clientWidth || 330, sky.clientHeight || 430], wait = .2, recent = [], said = {}, bestSaid = false, nearSaid = false, cloud = null;
        ctx.on(window, 'resize', () => { size = [sky.clientWidth, sky.clientHeight]; });
        const best = ctx.best();
        const hit = ctx.milestones([25, 50, 100, 200, 400, 800, 1600]);
        // the ramp: every second the fall is a little shorter, and it never stops (the floor is a rain nobody outlasts for long)
        const fallSecs = () => Math.max(1.15, L.fall - S.clock * L.lose);
        const gap = () => Math.max(.42, L.gap - S.clock * .0045);
        const on = (what) => S.clock >= L[what];
        const times = () => (S.streak >= 10 ? 3 : S.streak >= 5 ? 2 : 1) * (S.storm > 0 ? 2 : 1);
        const hud = () => { lives.textContent = '●'.repeat(3 - S.slips) + '○'.repeat(S.slips); mult.textContent = (S.storm > 0 ? t('ঝড় ', 'Storm ') + digits(Math.ceil(S.storm)) + ' · ' : '') + (times() > 1 ? '×' + digits(times()) : ''); ctx.score(S.score); };
        let noteFor = 0;
        const say = (text, kind = '') => { note.textContent = text; note.className = 'ob-say ' + kind; noteFor = 2.4; ctx.announce(text); };

        /* what kind of letter is called now: plain, with a vowel sign, a conjunct */
        const kindNow = () => { const r = rnd(); return on('joined') && r < .3 ? 'joined' : on('kar') && r < .65 ? 'kar' : 'plain'; };
        const call = (i) => {
            const kind = kindNow(), busy = new Set([...S.drops.map((d) => d.text), ...S.calls.map((c) => c.text), ...recent]);
            let text = '';
            for (let k = 0; k < 40 && (!text || busy.has(text)); k++) text = kind === 'joined' ? pick(JOINED) : kind === 'kar' ? pick([...HEADS]) + pick(KARS) : pick(letters);
            // half the time the call is for a letter that is already falling, high up among the others: it has to be found
            const up = S.started ? S.drops.filter((d) => !d.target && d.p < .3 && !recent.includes(d.text)) : [];
            const old = up.length && S.drops.length >= 3 && rnd() < .5 ? pick(up) : null;
            if (old) { text = old.text; old.target = true; }
            recent = [...recent, text].slice(-12);
            S.calls[i] = { text, kind: old ? (JOINED.includes(text) ? 'joined' : isKar(text) ? 'kar' : 'plain') : kind, need: !old, hold: 1 + Math.floor(rnd() * 2) };
            coins[i].hidden = false; coins[i].textContent = text; coins[i].classList.remove('is-new'); void coins[i].offsetWidth; coins[i].classList.add('is-new');
            ctx.announce(t('ধরুন: ' + S.calls.map((c) => c.text).join(', '), 'Catch: ' + S.calls.map((c) => c.text).join(', ')));
            wait = Math.min(wait, .3);
        };
        const other = () => {
            const c = pick(S.calls), T = c.text, busy = new Set([...S.drops.map((d) => d.text), ...S.calls.map((q) => q.text)]);
            let pool = letters;
            if (c.kind === 'joined') pool = JOINED;
            else if (c.kind === 'kar') pool = [...KARS.map((k) => T.slice(0, -1) + k), T.slice(0, -1), ...[...HEADS].map((h) => h + T.slice(-1))];       // the same consonant with another sign, or another consonant with the same sign
            else if (on('alike') && rnd() < .7) pool = alike.find((g) => g.includes(T)) || letters;
            for (let i = 0; i < 20; i++) { const x = pick(pool); if (!busy.has(x)) return x; }
            for (let i = 0; i < 20; i++) { const x = pick(letters); if (!busy.has(x)) return x; }
            return null;
        };
        const add = (text, col, target, stop = 1) => {
            const d = { text, col, p: 0, stop, target, el: el('button', { type: 'button', class: 'ob-d', text, 'aria-label': text }) };
            ctx.on(d.el, 'click', (e) => { if (!e.detail) tap(d); });          // a keyboard's Enter on the focused drop
            S.drops.push(d); place(d); sky.append(d.el);
        };
        const openCols = () => [0, 1, 2, 3, 4].filter((c) => !S.drops.some((d) => d.col === c && d.p < .24));
        /* the called letter never comes alone: one or two others fall first (c.hold), at least two others are in the
           sky when it enters, and another drop enters with it, so "the newest drop" is not the answer */
        const spawn = () => {
            const open = openCols();
            if (!open.length || S.drops.length >= 8) return;
            const others = S.drops.filter((d) => !d.target).length;
            const need = S.calls.find((c) => c.need && c.hold <= 0);
            if (need && others >= 2 && open.length >= 2) {
                const a = pick(open), b = pick(open.filter((c) => c !== a)), mate = other();
                need.need = false;
                if (mate && rnd() < .5) add(mate, b, false);
                add(need.text, a, true);
                if (mate && S.drops[S.drops.length - 1].target) add(mate, b, false);
                return;
            }
            const text = other();
            if (!text) return;
            S.calls.forEach((c) => { if (c.need) c.hold--; });
            add(text, pick(open), false);
        };
        /* before the first tap: three drops in three columns, the called one among them, each waiting at its own height */
        const opening = () => {
            const cols = [0, 1, 2, 3, 4].sort(() => rnd() - .5).slice(0, 3), stops = [.3, .4, .5].sort(() => rnd() - .5), at = Math.floor(rnd() * 3);
            cols.forEach((col, k) => { const text = k === at ? S.calls[0].text : other(); if (text) add(text, col, k === at, stops[k]); });
            S.calls[0].need = false;
        };
        // a tap goes to the drop whose middle is nearest the finger (a little beyond its edge still counts)
        ctx.on(sky, 'pointerdown', (e) => {
            const r = sky.getBoundingClientRect(), x = e.clientX - r.left, y = e.clientY - r.top;
            let near = null, far = 1e9;
            for (const d of S.drops) {
                const [dx, dy] = xy(d), q = (x - dx - 27) ** 2 + (y - dy - 29) ** 2;
                if (Math.abs(x - dx - 27) <= 33 && Math.abs(y - dy - 29) <= 37 && q < far) { far = q; near = d; }
            }
            if (near) { e.preventDefault(); tap(near); }
        });
        // a drop is whole from the moment it shows (never a sliver at the top edge to hit)
        const xy = (d) => {
            const sway = on('wind') ? Math.sin(S.clock * 1.7) * Math.min(18, size[0] / 5 / 2 - 27 + 10) : 0;      // all together: neighbours never cross
            return [(d.col + .5) / 5 * size[0] - 27 + sway, 10 + d.p * (size[1] - 14 - 58 - 10)];
        };
        const place = (d) => { const [x, y] = xy(d); d.el.style.transform = 'translate(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px)'; };
        const drop = (d, cls) => { S.drops.splice(S.drops.indexOf(d), 1); d.el.classList.add(cls); d.el.style.transform += cls === 'is-splash' ? ' scale(1.4,.3)' : ' scale(1.5)'; d.el.disabled = true; ctx.later(() => d.el.remove(), 320); };
        const plus = (d, text) => { const [x, y] = xy(d); const n = el('span', { class: 'ob-plus', text, style: 'left:' + (x + 14) + 'px;top:' + (y - 6) + 'px' }); sky.append(n); ctx.later(() => n.remove(), 620); };

        const begin = () => { if (!S.started && !S.over) { S.started = true; hint.remove(); ctx.start(); } };
        const slip = (text) => {
            S.slips++; S.streak = 0; S.storm = 0;
            ctx.sound('bad'); ctx.haptic(60);
            sky.classList.remove('is-hit'); void sky.offsetWidth; sky.classList.add('is-hit');
            say(text + ' · ' + t('আর ' + digits(3 - S.slips) + 'টা সুযোগ', (3 - S.slips) + ' chances left'));
            hud();
            if (S.slips >= 3) end();
        };
        const tap = (d) => {
            if (S.over || !S.drops.includes(d)) return;
            begin();
            const i = S.calls.findIndex((c) => c.text === d.text);
            if (i < 0) {
                const called = S.calls.map((c) => '“' + c.text + '”');
                d.el.classList.add('is-wrong'); drop(d, 'is-gone');
                slip(t('ওটা “' + d.text + '”, ডাকা হয়েছিল ' + called.join(' আর '), 'That was “' + d.text + '”; the call was ' + called.join(' and ')));
                return;
            }
            S.streak++; S.caught++;
            const quick = d.p < .5, got = (quick ? 2 : 1) * times();
            S.score += got;
            plus(d, '+' + digits(got)); drop(d, 'is-gone');
            ctx.sound(quick ? 'good' : 'pop'); ctx.haptic(8);
            if (S.streak === 5) say(t('পরপর ' + digits(5) + 'টা! এবার ×' + digits(2), '5 in a row! Now ×2'), 'is-good');
            // ten in a row (and every ten after): a storm, five seconds of double points
            if (S.streak % 10 === 0) { S.storm = 5; say(t('পরপর ' + digits(S.streak) + 'টা: ঝড়! ' + digits(5) + ' সেকেন্ড দ্বিগুণ পয়েন্ট', S.streak + ' in a row: a storm! Double points for 5 seconds'), 'is-good'); ctx.sound('win'); }
            // fifteen in a row gives a lost chance back
            if (S.streak % 15 === 0 && S.slips > 0) { S.slips--; say(t('পরপর ' + digits(S.streak) + 'টা: একটা সুযোগ ফেরত!', S.streak + ' in a row: a chance back!'), 'is-good'); }
            hit(S.score);
            if (best && !bestSaid) {
                if (S.score > best) { bestSaid = true; say(t('নিজের সেরা পেরোলেন!', 'Past your best!'), 'is-good'); }
                else if (best - S.score <= 4 && !nearSaid) { nearSaid = true; ctx.near(t('আর ' + digits(best - S.score + 1) + ' হলেই নতুন সেরা!', (best - S.score + 1) + ' more for a new best!')); }
            }
            call(i); hud();
        };
        const end = () => {
            if (S.over) return;
            S.over = true;
            const timeUp = limit && S.clock >= limit;
            const marks = limit ? [60, 150, 300] : L.stars, stars = marks.filter((m) => S.score >= m).length;
            ctx.later(() => ctx.finish({
                score: S.score, won: S.score > 0, detail: { caught: S.caught, secs: Math.round(S.clock) }, stars,
                title: timeUp ? t('সময় শেষ!', 'Time!') : best !== null && S.score > best ? null : t('বৃষ্টি থামল', 'The rain is over'),
                text: t(digits(S.caught) + 'টা অক্ষর ধরেছেন, ' + digits(Math.round(S.clock)) + ' সেকেন্ডে', S.caught + ' letters caught in ' + Math.round(S.clock) + ' seconds')
                    + (stars < 3 && !limit ? t(' · পরের তারা ' + digits(marks[stars]) + ' পয়েন্টে', ' · next star at ' + marks[stars]) : ''),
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

        hud(); call(0);
        const NEWS = {
            alike: t('এবার দেখতে কাছাকাছি অক্ষরও পড়বে', 'Look-alike letters fall now'), kar: t('এবার কার-চিহ্ন সহ: কি, কী, কু…', 'Now with vowel signs: কি, কী, কু…'),
            pair: t('জোড়া ডাক: দুটো অক্ষরই ধরতে হবে', 'Two calls at once: catch both'), cloud: t('মেঘ নেমেছে: ফোঁটা দেরিতে দেখা যাবে', 'A cloud: drops show late now'),
            wind: t('হাওয়া উঠেছে: ফোঁটা দুলবে', 'The wind is up: drops sway'), joined: t('এবার যুক্তাক্ষরও', 'Conjuncts too now'),
        };
        ctx.loop((dt) => {
            if (S.over) return;
            if (S.started) S.clock += dt;
            for (const k in NEWS) if (L[k] > 0 && on(k) && !said[k]) { said[k] = 1; say(NEWS[k]); }
            if (on('pair') && S.started && S.calls.length < 2) call(1);
            if (on('cloud') && !cloud) { cloud = el('div', { class: 'ob-cloud', 'aria-hidden': 'true' }); sky.append(cloud); }
            if (S.storm > 0 || sky.classList.contains('is-storm')) {
                S.storm = Math.max(0, S.storm - dt);
                sky.classList.toggle('is-storm', S.storm > 0);
                hud();
            }
            if (noteFor > 0 && (noteFor -= dt) <= 0) note.textContent = '';
            if (bar) bar.style.transform = 'scaleX(' + Math.max(0, 1 - S.clock / limit) + ')';
            // while a called letter is still to come, the others ahead of it come quickly: the wait for it stays short
            if (!S.started) { if (!S.drops.length) opening(); }
            else if ((wait -= dt) <= 0) { spawn(); wait = S.calls.some((c) => c.need) ? .32 : gap() * (.8 + rnd() * .4); }
            // before the first tap the rain is slow and the called letter waits near the middle: nobody loses before they begin
            const v = dt / fallSecs() * (S.started ? 1 : .55);
            for (const d of [...S.drops]) {
                d.p += S.started || d.p < d.stop ? v : 0;
                if (d.p >= 1) {
                    drop(d, 'is-splash');
                    const c = S.calls.find((q) => q.text === d.text);
                    if (c) { c.need = true; c.hold = 1; }                 // it is still called: it falls again, among others
                    if (c && S.started) slip(t('“' + d.text + '” মাটিতে পড়ে গেল', '“' + d.text + '” reached the ground'));
                } else place(d);
            }
            if (limit && S.clock >= limit) end();
        });
        return { redraw: hud };
    };
    return { init: play(0), short: play(50) };
})());
