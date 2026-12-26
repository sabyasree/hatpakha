/* D494: আকার মেলাও (Match the Shapes), for ages 3 to 6. Coloured shapes on the left, their empty outlines on the right,
   in another order: tap a shape, then its outline (or the other way round). Three boards: three pairs, four pairs, then
   five pairs with the outlines turned and smaller. No clock, nothing to lose. The shape names shown are the site's own
   words (database/arcade/akar-melao.php). */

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

const akarMelao = (sizes) => (stage, ctx) => {
    const S = {
        circle: '@50,50,40', triangle: 'M50 12L92 86H8Z', square: 'M14 14H86V86H14Z', rectangle: 'M6 28H94V72H6Z',
        star: 'M50 8L61 38H93L67 56L77 88L50 69L23 88L33 56L7 38H39Z', egg: 'M50 8C70 8 84 38 84 58 84 78 70 92 50 92S16 78 16 58C16 38 30 8 50 8Z',
        moon: 'M60 10A41 41 0 1 0 90 62 34 34 0 1 1 60 10Z', half: 'M8 70A42 42 0 0 1 92 70Z', plus: 'M37 8H63V37H92V63H63V92H37V63H8V37H37Z', arrow: 'M6 38H54V16L94 50L54 84V62H6Z',
    };
    const NAMES = ctx.data.shapes, K = Object.keys(S), INK = 'rpgsko';
    const total = sizes.reduce((a, b) => a + b, 0);
    return kidsKit(stage, ctx, {
        n: total, steps: sizes.length,
        more: ['পরের বার অন্য আকার আসবে।', 'Next time there are other shapes.'],
        css: `
            .am { display: grid; grid-template-columns: 1fr 1fr; gap: .55rem 2.2rem; }
            .am-t { height: 4.7rem; padding: .35rem; cursor: pointer; transition: transform .12s; }
            .am-t .kd-art { width: 3.9rem; height: 3.9rem; }
            .am.is-5 .am-t { height: 4rem; }
            .am.is-5 .am-t .kd-art { width: 3.3rem; height: 3.3rem; }
            .am-t:active { transform: scale(.94); }
            .am-t.is-on { box-shadow: 0 0 0 4px var(--color-red), 0 0 0 7px #fff; transform: scale(1.04); }
            .am-t.is-done { background: var(--color-peach-light); box-shadow: none; opacity: .75; }
            .am-t.is-done::after { content: '✓'; position: absolute; top: .1rem; right: .45rem; font: 800 1.1rem var(--font-sans); }
            .am-hole .kd-art * { fill: var(--color-sky-tint); stroke-dasharray: 6 5; }
            .am-hole.is-done .kd-art * { stroke-dasharray: none; }
            @media (prefers-reduced-motion: reduce) { .am-t { transition: none; } }
        `,
        make(i, q) {
            const keys = q.rnd.shuffle(K).slice(0, sizes[i]);
            let right = q.rnd.shuffle(keys);
            if (right.every((k, j) => k === keys[j])) right = [...right.slice(1), right[0]];
            const turn = i >= 2;      // the third board: the outlines are turned and smaller
            return { left: keys, right, ink: q.rnd.int(6), spin: right.map(() => (turn ? 90 * (1 + q.rnd.int(3)) : 0)), turn, done: [], sel: null, slip: false };
        },
        draw(d, q) {
            const label = (k) => (NAMES[k] ? q.tr(NAMES[k][0], NAMES[k][1]) : '');
            const tiles = {};
            const pick = (side, j, node) => {
                if (q.busy) return;
                const k = d[side][j];
                if (d.done.includes(k)) return;
                ctx.start();
                if (!d.sel || d.sel[0] === side) {
                    Object.values(tiles).forEach((t) => t.classList.remove('is-on'));
                    d.sel = d.sel && d.sel[0] === side && d.sel[1] === j ? null : [side, j];
                    if (d.sel) { node.classList.add('is-on'); ctx.sound('tap'); ctx.haptic(8); }
                    return;
                }
                const other = tiles[d.sel[0] + d.sel[1]], k2 = d[d.sel[0]][d.sel[1]];
                other.classList.remove('is-on');
                d.sel = null;
                if (k2 !== k) {
                    d.slip = true; q.miss();
                    [node, other].forEach((t) => { t.classList.remove('hp-arc-shake'); void t.offsetWidth; t.classList.add('hp-arc-shake'); });
                    ctx.sound('tap'); ctx.haptic(25);
                    q.say(q.tr('এ দুটো আলাদা। আর একবার দেখো', 'These two differ. Have another look'));
                    return;
                }
                d.done.push(k);
                [node, other].forEach((t) => { t.classList.add('is-done', 'hp-arc-pop'); t.disabled = true; });
                const hole = side === 'right' ? node : other;
                hole.querySelector('svg').replaceWith(q.art(INK[(d.ink + d.left.indexOf(k)) % 6] + ':' + S[k]));
                q.point(!d.slip); d.slip = false;
                if (d.done.length === d.left.length) { q.cheer(label(k)); q.next(1500); } else { ctx.sound('pop'); ctx.haptic(12); q.say(label(k)); ctx.announce(label(k)); }
            };
            const tile = (side, j) => {
                const k = d[side][j], done = d.done.includes(k), hole = side === 'right';
                const svg = q.art((hole && !done ? 'x' : INK[(d.ink + d.left.indexOf(k)) % 6]) + ':' + S[k]);
                if (hole && d.spin[j]) svg.style.transform = 'rotate(' + d.spin[j] + 'deg) scale(.8)';
                const b = q.el('button', { type: 'button', class: 'kd-tile am-t' + (hole ? ' am-hole' : '') + (done ? ' is-done' : '') + (d.sel && d.sel[0] === side && d.sel[1] === j ? ' is-on' : ''), disabled: done,
                    'aria-label': (hole ? q.tr('ফাঁকা ঘর: ', 'Outline: ') : '') + (label(k) || q.tr('আকার', 'shape')), onclick: () => pick(side, j, b) }, [svg]);
                tiles[side + j] = b;
                return b;
            };
            const rows = d.left.flatMap((_, j) => [tile('left', j), tile('right', j)]);
            q.keys([...rows.filter((_, j) => j % 2 === 0), ...rows.filter((_, j) => j % 2 === 1)]);
            q.put(q.el('div', { class: 'am' + (d.left.length >= 5 ? ' is-5' : '') }, rows));
            return d.turn ? ['এবার ফাঁকা ঘরগুলো ঘোরানো। একই আকার খুঁজে জোড়া দাও', 'Now the outlines are turned. Tap a shape, then its outline'] : ['একটা আকারে টোকা দাও, তারপর তার ফাঁকা ঘরে', 'Tap a shape, then its outline'];
        },
    });
};
hpArcade.mount('akar-melao', { init: akarMelao([3, 4, 5]), short: akarMelao([3, 4]) });
