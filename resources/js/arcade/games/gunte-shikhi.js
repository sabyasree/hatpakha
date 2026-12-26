/* D494: গুনতে শিখি (Learn to Count), for ages 3 to 6. A few drawn things on a mat: tap each one to count it (a number
   lands on it), then tap how many there are. The round grows from 1-5 to 6-10 and from three numbers to four.
   No clock, nothing to lose. Bengali digits, or 1 2 3 with the switch above the game. The number words are the ones
   the বাংলা শিখি pages teach (database/arcade/gunte-shikhi.php). */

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
    fish: 's:M12 50C26 26 56 24 72 50 56 76 26 74 12 50Z|r:M70 50L92 30V70Z|n:@30,45,3.5|x:M46 36C52 44 52 56 46 64',
    mango: 'g:M50 24C74 20 90 44 80 66 71 86 42 90 26 76 12 64 16 40 34 29 40 25 44 24 50 24Z|o:M50 24C52 11 64 6 74 10 70 22 60 26 50 24Z|x:M50 24V15',
    star: 'g:M50 8L61 38H93L67 56L77 88L50 69L23 88L33 56L7 38H39Z',
    flower: 'p:@50,24,14|p:@75,42,14|p:@66,70,14|p:@34,70,14|p:@25,42,14|g:@50,50,13',
    ball: 'r:@50,50,38|x:M15 36Q50 54 85 36M17 68Q50 50 83 68',
    bird: 's:M24 56L5 44L9 68Z|s:M22 58C22 42 36 34 52 36 70 38 78 52 72 64 66 76 46 78 34 74 26 70 22 66 22 58Z|s:@70,36,14|g:M83 31L96 36L83 42Z|n:@73,33,3|k:M34 54C42 45 58 47 62 58 54 67 40 65 34 54Z|x:M44 77V90M56 76V90',
    leaf: 'o:M50 8C82 24 86 62 50 92 14 62 18 24 50 8Z|x:M50 20V92M50 42L68 32M50 58L72 48M50 42L32 32M50 58L28 48',
    bell: 'r:@50,80,8|g:M50 14C30 14 26 36 26 56L14 74H86L74 56C74 36 70 14 50 14Z|x:M50 14V7',
    boat: 'r:M8 62H92L78 82H22Z|x:M50 62V14|l:M54 18L82 54H54Z|k:M46 26L24 54H46Z',
    butterfly: 'p:M50 50C40 18 8 12 10 40 11 55 34 57 50 50Z|p:M50 50C60 18 92 12 90 40 89 55 66 57 50 50Z|g:M50 52C36 56 18 66 27 81 36 92 48 72 50 52Z|g:M50 52C64 56 82 66 73 81 64 92 52 72 50 52Z|n:M50 28C55 40 55 68 50 80 45 68 45 40 50 28Z|x:M50 30L41 14M50 30L59 14',
};

const gunteShikhi = (steps) => (stage, ctx) => {
    const N = ctx.data.numbers, W = ctx.data.pics, K = Object.keys(ART);
    const bag = ctx.bag('p', K.length);
    let last = 0;
    return kidsKit(stage, ctx, {
        n: steps, steps,
        more: ['পরের বার অন্য জিনিস গুনবে।', 'Next time there are other things to count.'],
        css: `
            .gs-mat { grid-template-columns: repeat(4, 1fr); gap: .2rem; padding: .4rem; place-items: stretch; }
            .gs-mat > * { aspect-ratio: 1; min-width: 0; }
            .gs-it { position: relative; border: 0; border-radius: 1rem; background: none; padding: .25rem; cursor: pointer; transition: transform .12s; }
            .gs-it:active { transform: scale(.9); }
            .gs-it.is-on { background: var(--color-sky-tint); }
            .gs-it b { position: absolute; top: -.1rem; right: -.1rem; display: grid; min-width: 1.6rem; height: 1.6rem; place-items: center; border: 2px solid #fff; border-radius: 999px; background: var(--color-red); padding: 0 .2rem; font: 800 .95rem var(--font-sans); color: #fff; }
            .gs-n { font-family: var(--font-display); font-size: 2.2rem; }
            @media (prefers-reduced-motion: reduce) { .gs-it { transition: none; } }
        `,
        make(i, q) {
            const f = i / steps, [lo, hi] = f < .375 ? [1, 5] : f < .75 ? [3, 8] : [6, 10];
            let n;
            do { n = lo + q.rnd.int(hi - lo + 1); } while (n === last);
            last = n;
            const many = f < .5 ? 3 : 4;
            // the other numbers are the neighbours: counting, not guessing, tells them apart
            const from = Math.max(1, Math.min(10 - many + 1, n - 1 - q.rnd.int(many - 1)));
            return { n, key: K[bag()], slots: q.rnd.shuffle([...Array(12).keys()]).slice(0, n), opts: [...Array(many).keys()].map((k) => from + k), counted: [], no: [], done: false };
        },
        draw(d, q) {
            const name = (n) => q.tr(N[n - 1][0], N[n - 1][1] + ' · ' + N[n - 1][0]);
            const cells = [...Array(12).keys()].map((slot) => {
                if (!d.slots.includes(slot)) return q.el('span');
                const at = d.counted.indexOf(slot);
                const b = q.el('button', { type: 'button', class: 'gs-it' + (at >= 0 ? ' is-on' : ''), 'aria-label': q.tr(W[d.key][0], W[d.key][1]) + (at >= 0 ? ', ' + q.num(at + 1) : ''),
                    onclick: () => {
                        if (q.busy || d.counted.includes(slot)) return;
                        ctx.start(); d.counted.push(slot);
                        ctx.sound('tick'); ctx.haptic(8);
                        b.classList.add('is-on', 'hp-arc-pop'); b.append(q.el('b', { text: q.num(d.counted.length) }));
                        q.say(name(d.counted.length));
                    } }, [q.art(ART[d.key]), at >= 0 ? q.el('b', { text: q.num(at + 1) }) : null]);
                return b;
            });
            const buttons = d.opts.map((x, i) => q.el('button', {
                type: 'button', class: 'kd-tile kd-o gs-n' + (d.no.includes(i) ? ' is-no' : d.done && x === d.n ? ' is-yes' : ''), text: q.num(x), disabled: d.no.includes(i), 'data-n': x,
                onclick: (e) => {
                    if (q.busy) return;
                    if (x !== d.n) { d.no.push(i); return q.wrong(e.currentTarget, q.tr('একটা একটা করে ছুঁয়ে গোনো', 'Touch them one by one and count')); }
                    d.done = true;
                    q.right(e.currentTarget, q.num(d.n) + ' = ' + name(d.n));
                },
            }));
            q.keys(buttons);
            q.put(q.el('div', { class: 'kd-tile gs-mat' }, cells), q.el('div', { class: 'kd-opts ' + (d.opts.length === 3 ? 'is-3' : '') }, buttons));
            return ['ক\'টা ' + W[d.key][0] + '? ছুঁয়ে ছুঁয়ে গোনো, তারপর সংখ্যায় টোকা দাও', 'How many? Tap each one to count, then tap the number'];
        },
    });
};
hpArcade.mount('gunte-shikhi', { init: gunteShikhi(8), short: gunteShikhi(5) });
