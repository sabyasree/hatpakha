/* D494: রং চেনো (Know the Colours), for ages 3 to 6. Three kinds of question take turns: a colour is named and the
   child taps that paint (the picture is then painted with it and kept on a small shelf); a painted picture is shown
   and the child taps the colour's name; or the same picture stands in several colours and the child taps the one
   that was named. Seven colours, each called by the name a parent would say for that very swatch: লাল, নীল, সবুজ, হলুদ,
   সাদা, গোলাপি, কালো. Five are logo colours; সবুজ and হলুদ are a true green and a true yellow, allowed in THIS game only
   as a teaching exception to the logo palette (D502, docs/DESIGN.md; a test keeps them out of every other file).
   Every swatch carries a small everyday thing of that colour (leaf, sun, apple…), so colour is never the only cue.
   Three choices at first, then more. No clock, nothing to lose. The colour words are the site's own
   (database/arcade/rong-cheno.php). */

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
    ball: 'm:@50,50,38|x:M15 36Q50 54 85 36M17 68Q50 50 83 68',
    heart: 'm:M50 86C8 56 10 20 33 18 44 18 50 30 50 30S56 18 67 18C90 20 92 56 50 86Z',
    star: 'm:M50 8L61 38H93L67 56L77 88L50 69L23 88L33 56L7 38H39Z',
    umbrella: 'm:M8 54C8 28 28 12 50 12S92 28 92 54Q81 44 71 54Q60 44 50 54Q40 44 29 54Q19 44 8 54Z|x:M50 54V82Q50 91 42 91Q35 91 35 84M50 12V6',
    fish: 'm:M12 50C26 26 56 24 72 50 56 76 26 74 12 50Z|t:M70 50L92 30V70Z|n:@30,45,3.5|x:M46 36C52 44 52 56 46 64',
    flower: 'm:@50,24,14|m:@75,42,14|m:@66,70,14|m:@34,70,14|m:@25,42,14|t:@50,50,13',
    sock: 'm:M34 10H62V52L80 65C90 72 88 90 72 90H50C36 90 34 76 34 62Z|m:M34 10H62V26H34Z',
    bell: 't:@50,80,8|m:M50 14C30 14 26 36 26 56L14 74H86L74 56C74 36 70 14 50 14Z|x:M50 14V7',
    leaf: 'm:M50 8C82 24 86 62 50 92 14 62 18 24 50 8Z|x:M50 20V92M50 42L68 32M50 58L72 48M50 42L32 32M50 58L28 48',
    top: 't:M45 30V12H55V30Z|m:M50 92L20 46C20 26 80 26 80 46Z|x:M22 48Q50 62 78 48',
    butterfly: 'm:M50 50C40 18 8 12 10 40 11 55 34 57 50 50Z|m:M50 50C60 18 92 12 90 40 89 55 66 57 50 50Z|m:M50 52C36 56 18 66 27 81 36 92 48 72 50 52Z|m:M50 52C64 56 82 66 73 81 64 92 52 72 50 52Z|n:M50 28C55 40 55 68 50 80 45 68 45 40 50 28Z|x:M50 30L41 14M50 30L59 14',
    cloud: 'm:M26 74A18 18 0 0 1 24 38 22 22 0 0 1 64 30 20 20 0 0 1 78 74Z',
    mango: 'm:M50 24C74 20 90 44 80 66 71 86 42 90 26 76 12 64 16 40 34 29 40 25 44 24 50 24Z|t:M50 24C52 11 64 6 74 10 70 22 60 26 50 24Z|x:M50 24V15',
    moon: 'm:M60 10A41 41 0 1 0 90 62 34 34 0 1 1 60 10Z',
};

const rongCheno = (steps) => (stage, ctx) => {
    // D502: sobuj and holud are the two colours outside the logo palette, for this game alone
    const HEX = { lal: '#CB1B32', nil: '#1A86C2', sobuj: '#3FA34D', holud: '#F7D038', shada: '#FFFFFF', golapi: '#F08D90', kalo: '#13212C' };
    // the everyday thing drawn on each swatch: apple, water drop, leaf, sun, cloud, flower, umbrella
    const MARK = {
        lal: 'x:M50 32C30 16 10 36 16 60 22 84 40 90 50 82 60 90 78 84 84 60 90 36 70 16 50 32Z|x:M50 32Q52 16 64 10',
        nil: 'x:M50 10C30 40 22 54 22 66A28 28 0 0 0 78 66C78 54 70 40 50 10Z',
        sobuj: 'x:M50 8C82 24 86 62 50 92 14 62 18 24 50 8Z|x:M50 28V92',
        holud: 'x:@50,50,19|x:M50 6V16M50 84V94M6 50H16M84 50H94M19 19L26 26M74 74L81 81M81 19L74 26M26 74L19 81',
        shada: 'x:M26 74A18 18 0 0 1 24 38 22 22 0 0 1 64 30 20 20 0 0 1 78 74Z',
        golapi: 'x:@50,26,13|x:@73,43,13|x:@64,70,13|x:@36,70,13|x:@27,43,13',
        kalo: 'x:M10 54C10 28 28 14 50 14S90 28 90 54Z|x:M50 54V80Q50 90 40 90',
    };
    const C = ctx.data.colours.filter((c) => HEX[c[0]]), K = Object.keys(ART);
    const bag = ctx.bag('c', C.length), pic = ctx.bag('p', K.length);
    const KINDS = ['paint', 'name', 'find'];
    return kidsKit(stage, ctx, {
        n: steps, steps,
        more: ['পরের বার অন্য ছবি রাঙাবে।', 'Next time there are other pictures to paint.'],
        css: `
            .rc-show { background: var(--color-sky-tint); }
            .rc-show .m { fill: var(--m, transparent); transition: fill .3s; }
            .rc-show.is-blank .m { stroke-dasharray: 5 5; }
            .rc-show.is-kalo > .kd-art .x { stroke: #fff; }
            .rc-pots { display: flex; flex-wrap: wrap; justify-content: center; gap: .7rem; border-radius: 1.2rem; background: var(--color-paper); padding: .7rem .5rem; }
            .rc-pot { position: relative; width: 4.2rem; height: 4.2rem; border: 3px solid var(--color-navy); border-radius: 50% 50% 50% 50% / 60% 60% 40% 40%; box-shadow: 0 4px 0 var(--color-peach); cursor: pointer; transition: transform .12s; }
            .rc-pot:active { transform: scale(.9); }
            .rc-pot.is-no { opacity: .3; box-shadow: none; }
            .rc-pot.is-yes { outline: 4px solid var(--color-red); outline-offset: 3px; }
            /* D499: the colour word is written in navy ink on a paper card. It was printed in peach, a colour the game
               never names, which is a small trap for a child learning colour words. */
            .rc-word { justify-self: center; margin-inline: auto; width: fit-content; min-width: 7rem; border: 3px solid var(--color-navy); border-radius: 1rem; background: var(--color-paper); padding: .15rem 1.3rem .25rem; font-family: var(--font-serif); font-size: 2.3rem; font-weight: 700; line-height: 1.2; text-align: center; color: var(--color-navy); box-shadow: 0 4px 0 var(--color-sky-light); }
            .rc-word small { display: block; font-family: var(--font-sans); font-size: .9rem; font-weight: 600; color: var(--color-ink2); }
            .kd-o.rc-pic { background: var(--color-sky-tint); }
            .rc-mark { position: absolute; right: -.3rem; bottom: -.3rem; width: 1.75rem; height: 1.75rem; border: 2px solid var(--color-navy); border-radius: 99px; background: var(--color-paper); padding: .22rem; }
            .kd-tile > .rc-mark { right: .25rem; bottom: .25rem; }
            .rc-mark .kd-art * { stroke-width: 9; }
            .kd-shelf .rc-show { box-shadow: none; }
            @media (prefers-reduced-motion: reduce) { .rc-pot, .rc-show .m { transition: none; } }
        `,
        make(i, q) {
            const c = C[bag()], kind = KINDS[i % 3], n = i / steps < .5 ? 3 : kind === 'find' ? 4 : Math.min(5, C.length);
            const others = q.rnd.shuffle(C.filter((x) => x !== c)).slice(0, n - 1);
            return { c, key: K[pic()], kind, opts: q.rnd.shuffle([c, ...others]), no: [], done: false };
        },
        draw(d, q) {
            const [id, word, english, roman] = d.c, note = word + (q.en ? ' · ' + english : ''), paint = d.kind === 'paint', find = d.kind === 'find';
            const mark = (x) => q.el('span', { class: 'rc-mark' }, [q.art(MARK[x[0]])]);
            const painted = (c, cls) => q.el('div', { class: cls + ' rc-show' + (c ? ' is-' + c[0] : ' is-blank'), style: c ? '--m:' + HEX[c[0]] : null }, [q.art(ART[d.key]), c && cls ? mark(c) : null]);
            const show = find ? null : painted(paint && !d.done ? null : d.c, 'kd-tile kd-show');
            if (show) { show.setAttribute('role', 'img'); show.setAttribute('aria-label', q.tr('একটা ছবি', 'A picture')); }
            const tap = (x, i) => (e) => {
                if (q.busy) return;
                if (x !== d.c) { d.no.push(i); return q.wrong(e.currentTarget); }
                d.done = true;
                if (show) { show.classList.remove('is-blank'); show.classList.add('is-' + id); show.style.setProperty('--m', HEX[id]); if (paint) show.append(mark(d.c)); if (!ctx.reduced) show.classList.add('hp-arc-pop'); }
                if (paint) q.keep(painted(d.c, ''));                  // the painted picture goes on the shelf
                q.right(e.currentTarget, note);
            };
            const state = (x, i) => (d.no.includes(i) ? ' is-no' : d.done && x === d.c ? ' is-yes' : '');
            const buttons = d.opts.map((x, i) => (paint
                ? q.el('button', { type: 'button', class: 'rc-pot' + state(x, i), style: 'background:' + HEX[x[0]], disabled: d.no.includes(i), 'aria-label': q.tr('রং ' + q.num(i + 1), 'Paint ' + (i + 1)), onclick: tap(x, i) }, [mark(x)])
                : find
                    ? q.el('button', { type: 'button', class: 'kd-tile kd-o is-art rc-pic rc-show is-' + x[0] + state(x, i), style: '--m:' + HEX[x[0]], disabled: d.no.includes(i), 'aria-label': q.tr('ছবি ' + q.num(i + 1), 'Picture ' + (i + 1)), onclick: tap(x, i) }, [q.art(ART[d.key]), mark(x)])
                    : q.el('button', { type: 'button', class: 'kd-tile kd-o' + state(x, i), lang: 'bn', disabled: d.no.includes(i), onclick: tap(x, i) }, [q.el('span', { text: x[1] }), q.en && x[3] ? q.el('small', { text: x[3] }) : null])));
            q.keys(buttons);
            q.put(
                paint || find ? q.el('p', { class: 'rc-word', lang: 'bn' }, [q.el('span', { text: word }), q.en && roman ? q.el('small', { text: roman }) : null]) : null,
                show, paint || find ? q.speak(word) : null,
                q.el('div', { class: paint ? 'rc-pots' : 'kd-opts' + (d.opts.length === 3 ? ' is-3' : '') }, buttons),
            );
            return paint ? ['কোনটা ' + word + ' রং? টোকা দিয়ে ছবিটা রাঙাও', 'Which paint is this colour? Tap it to paint the picture']
                : find ? ['কোন ছবিটা ' + word + '? টোকা দাও', 'Which picture has this colour? Tap it']
                    : ['ছবিটা কী রঙের? নামে টোকা দাও', 'What colour is the picture? Tap its name'];
        },
    });
};
hpArcade.mount('rong-cheno', { init: rongCheno(9), short: rongCheno(6) });
