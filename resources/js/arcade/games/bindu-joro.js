/* D494: বিন্দু জোড়ো (Join the Dots), for ages 4 to 8. Large numbered dots on a sheet: touch them in order (or run a
   finger through them) and a line follows. When the last dot is joined the child taps the drawing and it is painted
   in; the finished picture goes on a shelf under the sheet. Five pictures a round, each longer than the one before:
   from five or six dots up to ten, or the fourteen of the butterfly. After a wrong touch the next dot shows a ring.
   No clock, nothing to lose. Bengali digits, or 1 2 3 with the switch above the game. Keyboard: Tab to a dot, Enter.
   The names shown are the site's own words. */

/* The children's kit (copied into each of the eight ছোটদের games; a game file must stand alone): a round of a few
   small questions, a row of stars, gentle praise, no clock, no way to lose. A wrong tap only dims that choice.
   The small EN/বাংলা button switches the instructions for a parent who reads English. */
const kidsKit = (stage, ctx, o) => {
    const { el } = ctx;
    let en = ctx.lang === 'en' || Boolean(ctx.store.get('en', false));
    const tr = (bn, english) => (en ? english : ctx.t(bn, bn));
    const rnd = ctx.random();
    let step = 0, got = 0, pts = 0, tries = 0, busy = false, data = null, keys = [];
    ctx.css(`
        .kd { display: grid; gap: .55rem; max-width: 26rem; margin-inline: auto; }
        .kd-top { display: flex; align-items: center; gap: .5rem; }
        .kd-dots { display: flex; flex: 1; flex-wrap: wrap; gap: .12rem; font-size: 1.2rem; line-height: 1; color: rgba(255,255,255,.28); }
        .kd-dots .is-full { color: var(--color-peach); }
        .kd-dots .is-half { color: var(--color-sky-light); }
        .kd-lang { min-width: 56px; min-height: 44px; border: 2px solid #fff; border-radius: 999px; background: transparent; padding: 0 .7rem; font-size: .9rem; font-weight: 700; color: #fff; cursor: pointer; }
        .kd-ask { display: grid; min-height: 3.3rem; place-items: center; text-align: center; font-size: 1.25rem; font-weight: 800; line-height: 1.3; text-wrap: balance; }
        .kd-say { min-height: 1.9rem; text-align: center; font-size: 1.15rem; font-weight: 800; color: var(--color-peach); }
        .kd-body { display: grid; gap: .7rem; }
        .kd-tile { position: relative; display: grid; place-items: center; border: 3px solid var(--color-navy); border-radius: 1.2rem; background: var(--color-paper); color: var(--color-navy); box-shadow: 0 4px 0 var(--color-peach); }
        .kd-show { margin-inline: auto; width: min(10.5rem, 44vw); aspect-ratio: 1; padding: .5rem; font-family: var(--font-serif); font-size: 3rem; font-weight: 700; line-height: 1.2; text-align: center; }
        .kd-show small, .kd-o small { display: block; font-family: var(--font-sans); font-size: .85rem; font-weight: 600; color: var(--color-ink2); }
        .kd-opts { display: grid; grid-template-columns: repeat(2, 1fr); gap: .6rem; }
        .kd-opts.is-3 { grid-template-columns: repeat(3, 1fr); }
        .kd-o { min-height: 72px; padding: .3rem; font-family: var(--font-serif); font-size: 1.7rem; font-weight: 700; line-height: 1.2; cursor: pointer; transition: transform .12s; }
        .kd-o:active { transform: scale(.94); }
        .kd-o.is-no { opacity: .4; box-shadow: none; }
        .kd-o.is-yes { background: var(--color-peach); box-shadow: 0 0 0 3px #fff; }
        .kd-o.is-yes::after { content: '✓'; position: absolute; top: .1rem; right: .45rem; font: 800 1.1rem var(--font-sans); }
        .kd-o.is-art { aspect-ratio: 1; min-height: 0; padding: .45rem; }
        .kd-snd { justify-self: center; min-height: 44px; border: 2px solid #fff; border-radius: 999px; background: transparent; padding: 0 1rem; font-weight: 700; color: #fff; cursor: pointer; }
        .kd-art { display: block; width: 100%; height: 100%; overflow: visible; }
        .kd-art * { fill: #fff; stroke: #13212C; stroke-width: 3; stroke-linejoin: round; stroke-linecap: round; }
        .kd-art .r { fill: #CB1B32; } .kd-art .p { fill: #F08D90; } .kd-art .g { fill: #EFC08D; } .kd-art .l { fill: #FBEBD8; } .kd-art .o { fill: #E39A6A; }
        .kd-art .s { fill: #2DAAE2; } .kd-art .k { fill: #7CCBEE; } .kd-art .t { fill: #DDF1FA; } .kd-art .n { fill: #13212C; } .kd-art .x { fill: none; }
        .kd-art .z { fill: none; stroke-width: 17; } .kd-art .y { fill: none; stroke: #F08D90; stroke-width: 11; } .kd-art .v { fill: none; stroke: #E39A6A; stroke-width: 11; }
        .kd-art.is-sh * { fill: #13212C; stroke: #13212C; }
        .kd-art.is-sh .x, .kd-art.is-sh .z, .kd-art.is-sh .y, .kd-art.is-sh .v { fill: none; }
        .kd-shelf { display: flex; flex-wrap: wrap; justify-content: center; gap: .35rem; }
        .kd-shelf:empty { display: none; }
        .kd-shelf > * { width: 2.7rem; height: 2.7rem; border: 2px solid var(--color-peach); border-radius: .7rem; background: var(--color-paper); padding: .2rem; }
        @media (prefers-reduced-motion: reduce) { .kd-o { transition: none; } }
    ` + (o.css || ''));
    const PRAISE = [['বাহ্!', 'Yes!'], ['খুব ভালো!', 'Well done!'], ['ঠিক!', 'That is right!'], ['দারুণ!', 'Lovely!'], ['সাবাশ!', 'Bravo!']];
    const dots = el('ol', { class: 'kd-dots', 'aria-hidden': 'true' }, [...Array(o.n)].map(() => el('li', { text: '★' })));
    const lang = el('button', { type: 'button', class: 'kd-lang', onclick: () => { en = !en; ctx.store.set('en', en); ctx.sound('tap'); draw(); } });
    const ask = el('p', { class: 'kd-ask' }), body = el('div', { class: 'kd-body' }), say = el('p', { class: 'kd-say', role: 'status' });
    const shelf = el('div', { class: 'kd-shelf', 'aria-hidden': 'true' });        // what the child has made this round stays here
    stage.append(el('div', { class: 'kd' }, [el('div', { class: 'kd-top' }, [dots, ctx.lang === 'en' ? null : lang]), ask, body, say, shelf]));

    const q = {
        el, rnd, tr, body, shelf, num: (n) => ctx.digits(n),
        get en() { return en; }, get busy() { return busy; },
        /* a drawing by its name, as an <svg>; cls 'is-sh' makes it a shadow */
        art: (shapes, cls = '') => el('svg', { viewBox: '0 0 100 100', class: 'kd-art ' + cls, 'aria-hidden': 'true', html: shapes.split('|').map((part) => {
            const at = part.indexOf(':'), c = part.slice(0, at), d = part.slice(at + 1);
            if (d[0] !== '@') return `<path class="${c}" d="${d}"/>`;
            const [x, y, r] = d.slice(1).split(',');
            return `<circle class="${c}" cx="${x}" cy="${y}" r="${r}"/>`;
        }).join('') }),
        put: (...nodes) => body.append(...nodes.filter(Boolean)),
        /* new children for a node; an empty place in the list (null) is left out, never printed as the word "null" */
        fill: (node, kids) => node.replaceChildren(...kids.filter((k) => k !== null && k !== undefined && k !== false)),
        keep: (node) => shelf.append(node),
        say: (text) => { say.textContent = text; },
        keys: (list) => { keys = list; },
        miss: () => { tries++; },
        /* a wrong choice: it steps back, nothing is lost */
        wrong(node, text) {
            ctx.start(); tries++;
            ctx.sound('tap'); ctx.haptic(25);
            if (node) { node.classList.remove('hp-arc-shake'); void node.offsetWidth; node.classList.add('hp-arc-shake', 'is-no'); node.disabled = true; }
            say.textContent = text || tr('আর একবার দেখো', 'Have another look');
            ctx.announce(say.textContent);
        },
        /* one star of the row: gold when it was right the first time */
        point(first) { if (pts >= o.n) return; dots.children[pts].className = first ? 'is-full hp-arc-pop' : 'is-half'; pts++; if (first) got++; ctx.score(got); },
        cheer(text) { const p = rnd.pick(PRAISE); say.textContent = tr(p[0], p[1]) + (text ? ' ' + text : ''); ctx.sound('good'); ctx.haptic(15); ctx.announce(say.textContent); },
        right(node, text) {
            if (busy) return;
            ctx.start();
            q.point(!tries); q.cheer(text);
            if (node) node.classList.add('is-yes', 'hp-arc-pop');
            q.next();
        },
        next(ms = 1400) {
            busy = true;
            ctx.later(() => { step++; if (step >= o.steps) return end(); data = o.make(step, q); tries = 0; busy = false; draw(true); }, ms);
        },
        /* a "listen" button where this device can read Bengali aloud; null elsewhere */
        speak(text) {
            const s = window.speechSynthesis, v = s && s.getVoices().find((x) => /^bn/i.test(x.lang));
            if (!v) return null;
            return el('button', { type: 'button', class: 'kd-snd', text: tr('♪ শোনো', '♪ Listen'), onclick: () => { const u = new SpeechSynthesisUtterance(text); u.voice = v; u.lang = v.lang; u.rate = .8; s.cancel(); s.speak(u); } });
        },
    };
    const draw = (fresh) => {
        lang.textContent = en ? 'বাংলা' : 'EN';
        lang.setAttribute('aria-label', en ? 'নির্দেশ বাংলায়' : 'Instructions in English');
        keys = [];
        body.replaceChildren();
        if (fresh) say.textContent = '';
        const a = o.draw(data, q);
        ask.textContent = tr(a[0], a[1]);
        if (fresh) ctx.announce(ask.textContent);
    };
    const end = () => {
        const all = got === o.n;
        ctx.finish({
            score: got, won: true, quality: got / o.n, stars: all ? 3 : got >= o.n * .7 ? 2 : 1,
            title: tr(all ? 'সব ঠিক! সাবাশ!' : 'খুব ভালো খেলেছ!', all ? 'All right! Bravo!' : 'Well played!'),
            text: tr(ctx.digits(o.n) + 'টার মধ্যে ' + ctx.digits(got) + 'টা প্রথম বারেই ঠিক। ' + o.more[0], got + ' of ' + o.n + ' right the first time. ' + o.more[1]),
        });
    };
    // number keys choose the first, second… choice
    ctx.keys({ '*': (e) => { let i = '123456789'.indexOf(e.key); if (i < 0) i = '১২৩৪৫৬৭৮৯'.indexOf(e.key); const b = i >= 0 && keys[i]; if (!b || b.disabled || busy) return false; b.click(); } });
    data = o.make(0, q);
    draw(true);
    return { redraw: () => draw() };
};

const ART = {
    hills: 'k:M4 86L34 28L52 60L66 40L96 86Z|w:M34 28L25 46L34 41L43 46Z',
    leaf: 'o:M50 8C82 24 86 62 50 92 14 62 18 24 50 8Z|x:M50 20V92M50 42L68 32M50 58L72 48M50 42L32 32M50 58L28 48',
    top: 'g:M45 30V12H55V30Z|r:M50 92L20 46C20 26 80 26 80 46Z|x:M22 48Q50 62 78 48',
    house: 'l:M18 46H82V88H18Z|r:M8 48L50 12L92 48Z|o:M42 60H58V88H42Z|k:M64 58H76V70H64Z',
    bell: 'r:@50,80,8|g:M50 14C30 14 26 36 26 56L14 74H86L74 56C74 36 70 14 50 14Z|x:M50 14V7',
    cloud: 'k:M26 74A18 18 0 0 1 24 38 22 22 0 0 1 64 30 20 20 0 0 1 78 74Z',
    banana: 'g:M16 30C16 64 44 86 82 76 88 74 88 66 82 66 56 68 36 52 30 28 28 20 16 22 16 30Z|n:M16 30C16 22 28 20 30 28Z|x:M24 44C32 62 52 74 76 72',
    boat: 'r:M8 62H92L78 82H22Z|x:M50 62V14|l:M54 18L82 54H54Z|k:M46 26L24 54H46Z',
    umbrella: 'r:M8 54C8 28 28 12 50 12S92 28 92 54Q81 44 71 54Q60 44 50 54Q40 44 29 54Q19 44 8 54Z|x:M50 54V82Q50 91 42 91Q35 91 35 84M50 12V6',
    mango: 'g:M50 24C74 20 90 44 80 66 71 86 42 90 26 76 12 64 16 40 34 29 40 25 44 24 50 24Z|o:M50 24C52 11 64 6 74 10 70 22 60 26 50 24Z|x:M50 24V15',
    ship: 's:M6 60H94L82 84H18Z|w:M28 42H72V60H28Z|r:M42 22H58V42H42Z|n:@38,51,3|n:@50,51,3|n:@62,51,3|x:M62 14Q68 8 74 14',
    sun: 'x:M50 6V18M50 82V94M6 50H18M82 50H94M19 19L27 27M73 73L81 81M19 81L27 73M73 27L81 19|g:@50,50,24',
    fish: 's:M12 50C26 26 56 24 72 50 56 76 26 74 12 50Z|r:M70 50L92 30V70Z|n:@30,45,3.5|x:M46 36C52 44 52 56 46 64',
    sock: 'p:M34 10H62V52L80 65C90 72 88 90 72 90H50C36 90 34 76 34 62Z|r:M34 10H62V26H34Z',
    star: 'g:M50 8L61 38H93L67 56L77 88L50 69L23 88L33 56L7 38H39Z',
    moon: 'l:M60 10A41 41 0 1 0 90 62 34 34 0 1 1 60 10Z',
    butterfly: 'p:M50 50C40 18 8 12 10 40 11 55 34 57 50 50Z|p:M50 50C60 18 92 12 90 40 89 55 66 57 50 50Z|g:M50 52C36 56 18 66 27 81 36 92 48 72 50 52Z|g:M50 52C64 56 82 66 73 81 64 92 52 72 50 52Z|n:M50 28C55 40 55 68 50 80 45 68 45 40 50 28Z|x:M50 30L41 14M50 30L59 14',
};

/* each drawing's dots, in order, on the drawing's own 100 × 100 sheet; "o" = the line stays open at the end */
const BINDU_DOTS = {
    hills: [[4, 86], [34, 28], [52, 60], [66, 40], [96, 86]],
    leaf: [[50, 8], [77, 30], [79, 58], [50, 92], [21, 58], [23, 30]],
    top: [[50, 92], [20, 46], [30, 30], [50, 12], [70, 30], [80, 46]],
    house: [[8, 48], [50, 12], [92, 48], [82, 66], [82, 88], [18, 88], [18, 66]],
    bell: [[50, 14], [29, 28], [26, 56], [14, 74], [86, 74], [74, 56], [71, 28]],
    cloud: [[26, 74], [7, 56], [24, 38], [42, 20], [64, 30], [93, 45], [78, 74]],
    banana: [[20, 22], [18, 44], [30, 64], [50, 80], [84, 72], [58, 64], [40, 46]],
    boat: [[8, 62], [22, 82], [78, 82], [92, 62], [54, 60], [54, 18], [80, 48], 'o'],
    umbrella: [[8, 54], [22, 26], [50, 12], [78, 26], [92, 54], [50, 54], [50, 76], [36, 88], 'o'],
    mango: [[50, 24], [73, 28], [84, 50], [74, 76], [50, 86], [27, 78], [16, 56], [28, 34]],
    ship: [[18, 84], [6, 60], [28, 42], [42, 22], [58, 22], [72, 42], [94, 60], [82, 84]],
    sun: [[50, 20], [71, 29], [80, 50], [71, 71], [50, 80], [29, 71], [20, 50], [29, 29]],
    fish: [[12, 50], [28, 33], [50, 31], [67, 42], [92, 30], [92, 70], [67, 58], [50, 69], [28, 67]],
    sock: [[34, 10], [62, 10], [62, 52], [80, 65], [87, 80], [72, 90], [50, 90], [36, 78], [34, 44]],
    star: [[50, 8], [61, 38], [93, 38], [67, 56], [77, 88], [50, 69], [23, 88], [33, 56], [7, 38], [39, 38]],
    moon: [[60, 10], [33, 18], [18, 42], [22, 68], [44, 87], [70, 86], [90, 62], [64, 68], [46, 52], [46, 28]],
    butterfly: [[50, 32], [68, 18], [88, 26], [88, 46], [70, 55], [80, 70], [68, 88], [50, 70], [32, 88], [20, 70], [30, 55], [12, 46], [12, 26], [32, 18]],
};
/* a round takes one drawing from each band, in this order: every picture has more dots than the one before */
const BINDU_BANDS = [['hills', 'leaf', 'top'], ['house', 'bell', 'cloud', 'banana', 'boat'], ['umbrella', 'mango', 'ship', 'sun'], ['fish', 'sock'], ['star', 'moon', 'butterfly']];

const binduJoro = (steps) => (stage, ctx) => {
    const W = ctx.data.pics;
    const use = steps >= BINDU_BANDS.length ? BINDU_BANDS : [BINDU_BANDS[0], BINDU_BANDS[2]].slice(0, steps);      // the short round: a small one and a middling one
    const bags = use.map((band) => ctx.bag('d' + band[0], band.length));
    return kidsKit(stage, ctx, {
        n: steps, steps,
        more: ['পরের বার অন্য ছবি ফুটবে।', 'Next time other pictures appear.'],
        css: `
            .bj { position: relative; margin-inline: auto; width: min(100%, 22rem, 54vh); aspect-ratio: 1; touch-action: none; }
            .bj svg { position: absolute; inset: 9%; width: 82%; height: 82%; overflow: visible; }
            .bj .kd-art { opacity: 0; transition: opacity .6s; }
            .bj .kd-art * { stroke-width: 2.2; }
            .bj.is-done .kd-art { opacity: 1; }
            .bj-line { fill: none; stroke: #13212C; stroke-width: 3.2; stroke-linejoin: round; stroke-linecap: round; transition: opacity .6s; }
            .bj.is-done .bj-line { opacity: 0; }
            .bj-d { position: absolute; display: grid; width: 56px; height: 56px; place-items: center; margin: -28px 0 0 -28px; border: 0; background: none; padding: 0; cursor: pointer; transition: opacity .4s; }
            .bj-d i { display: grid; width: min(38px, 10.5vw); height: min(38px, 10.5vw); place-items: center; border: 3px solid var(--color-navy); border-radius: 999px; background: #fff; font: 800 1.2rem var(--font-sans); font-style: normal; line-height: 1; color: var(--color-navy); transition: width .2s, height .2s; }
            .bj-d.is-two i { font-size: 1.05rem; letter-spacing: -.03em; }
            .bj-d.is-in i { width: 16px; height: 16px; border-width: 2px; background: var(--color-red); font-size: 0; }
            .bj-d.is-next i { box-shadow: 0 0 0 4px var(--color-peach), 0 0 0 7px var(--color-red); animation: bj-ring 1s ease-in-out infinite alternate; }
            .bj.is-joined .bj-d, .bj.is-done .bj-d { opacity: 0; pointer-events: none; }
            .bj.is-joined { cursor: pointer; animation: bj-ring 1s ease-in-out infinite alternate; }
            .bj.is-joined .bj-line { stroke-width: 3.6; }
            .kd-shelf .kd-art * { stroke-width: 5; }
            @keyframes bj-ring { to { transform: scale(1.04); } }
            @media (prefers-reduced-motion: reduce) { .bj-d.is-next i, .bj.is-joined { animation: none; } .bj .kd-art, .bj-line, .bj-d, .bj-d i { transition: none; } }
        `,
        make(i) {
            const key = use[i][bags[i]()];
            const pts = BINDU_DOTS[key].filter((p) => p !== 'o');
            return { key, pts, open: BINDU_DOTS[key].includes('o'), at: 0, slip: false, hint: false, joined: false, done: false };
        },
        draw(d, q) {
            const [word, english] = W[d.key];
            const line = q.el('path', { svg: true, class: 'bj-line' });
            const dots = d.pts.map(([x, y], i) => q.el('button', { type: 'button', class: 'bj-d' + (i >= 9 ? ' is-two' : ''), style: 'left:' + (9 + x * .82) + '%;top:' + (9 + y * .82) + '%', 'aria-label': q.tr('বিন্দু ' + q.num(i + 1), 'Dot ' + (i + 1)),
                onclick: (e) => { if (e.detail === 0) touch(i, true); } }, [q.el('i', { text: q.num(i + 1) })]));
            const sheet = q.el('div', { class: 'kd-tile bj' }, [q.art(ART[d.key]), q.el('svg', { viewBox: '0 0 100 100', 'aria-hidden': 'true' }, [line]), ...dots]);
            const paint = () => {
                const joined = d.pts.slice(0, d.at);
                line.setAttribute('d', joined.length ? 'M' + joined.map((p) => p.join(' ')).join('L') + (d.joined && !d.open ? 'Z' : '') : '');
                dots.forEach((b, i) => { b.classList.toggle('is-in', i < d.at); b.classList.toggle('is-next', i === d.at && (d.hint || d.at === 0)); });
                sheet.classList.toggle('is-joined', d.joined && !d.done);
                sheet.classList.toggle('is-done', d.done);
                if (d.joined && !d.done) { sheet.setAttribute('role', 'button'); sheet.setAttribute('tabindex', '0'); sheet.setAttribute('aria-label', q.tr('ছবিতে টোকা দাও, রং লাগবে', 'Tap the drawing to paint it')); }
                else { sheet.removeAttribute('role'); sheet.removeAttribute('tabindex'); sheet.removeAttribute('aria-label'); }
            };
            /* all dots joined: one tap on the drawing paints it and puts it on the shelf */
            const colour = () => {
                if (q.busy || !d.joined || d.done) return;
                d.done = true; paint();
                q.keep(q.art(ART[d.key]));
                q.point(!d.slip); q.cheer(word + (q.en ? ' · ' + english : ''));
                q.next(2200);
            };
            const touch = (i, firm) => {
                if (q.busy || d.joined || i < d.at) return;
                ctx.start();
                if (i !== d.at) {
                    if (!firm) return;                     // a finger passing over another dot is not a mistake
                    d.slip = true; d.hint = true;
                    dots[i].classList.remove('hp-arc-shake'); void dots[i].offsetWidth; dots[i].classList.add('hp-arc-shake');
                    ctx.sound('tap'); ctx.haptic(25);
                    q.say(q.tr('এবার ' + q.num(d.at + 1) + ' খোঁজো', 'Look for ' + q.num(d.at + 1)));
                    return paint();
                }
                d.at++; d.hint = false;
                ctx.sound('tick'); ctx.haptic(8);
                if (d.at === d.pts.length) {
                    d.joined = true; paint();
                    ctx.sound('good');
                    q.say(q.tr('এবার ছবিতে টোকা দাও, রং লাগবে', 'Now tap the drawing to paint it'));
                    ctx.announce(q.tr('সব বিন্দু জোড়া হল। ছবিতে টোকা দাও, রং লাগবে', 'All dots joined. Tap the drawing to paint it'));
                    if (firm && sheet.focus) sheet.focus({ preventScroll: true });
                    return;
                }
                q.say('');
                paint();
            };
            // a finger or the mouse: the dot nearest to it, within about a dot and a half
            let down = false, fresh = false;
            const near = (e) => {
                const r = sheet.getBoundingClientRect(), x = ((e.clientX - r.left) / r.width * 100 - 9) / .82, y = ((e.clientY - r.top) / r.height * 100 - 9) / .82;
                let best = -1, bd = 11 * 11;
                d.pts.forEach(([px, py], i) => { const dd = (px - x) ** 2 + (py - y) ** 2; if (dd < bd && i >= d.at) { bd = dd; best = i; } });
                return best;
            };
            ctx.on(sheet, 'pointerdown', (e) => {
                if (d.joined) { if (!fresh) colour(); return; }
                down = true; const i = near(e); if (i >= 0) touch(i, true);
                fresh = d.joined;                                   // the touch that joined the last dot does not also paint
            });
            ctx.on(sheet, 'pointermove', (e) => { if (!down || d.joined) return; const i = near(e); if (i === d.at) { touch(i, false); fresh = d.joined; } });
            ['pointerup', 'pointercancel', 'pointerleave'].forEach((type) => ctx.on(sheet, type, () => { down = false; fresh = false; }));
            ctx.on(sheet, 'keydown', (e) => { if ((e.key === 'Enter' || e.key === ' ') && e.target === sheet) { e.preventDefault(); colour(); } });
            q.keys(dots);
            q.put(sheet);
            paint();
            if (d.joined && !d.done) q.say(q.tr('এবার ছবিতে টোকা দাও, রং লাগবে', 'Now tap the drawing to paint it'));
            return [q.num(1) + ' থেকে পরপর বিন্দুগুলো ছুঁয়ে যাও। কী ফুটে ওঠে দেখো', 'Touch the dots in order, starting at ' + q.num(1) + '. See what appears'];
        },
    });
};
hpArcade.mount('bindu-joro', { dots: BINDU_DOTS, bands: BINDU_BANDS, init: binduJoro(5), short: binduJoro(2) });
