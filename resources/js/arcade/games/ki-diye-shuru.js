/* D494: প্রথম বর্ণ কোনটি? (Starts With), for ages 5 to 8. A picture and its word with the first letter hidden: which letter
   does the word begin with? Three letters to choose from, then four. After a wrong tap the choice dims; when the right
   one is found the whole word is shown with its first letter marked. No clock, nothing to lose. The words are the
   site's own (database/content/arcade/kids-pictures.php); the drawings are ours, in the logo's colours. */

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
    mango: 'g:M50 24C74 20 90 44 80 66 71 86 42 90 26 76 12 64 16 40 34 29 40 25 44 24 50 24Z|o:M50 24C52 11 64 6 74 10 70 22 60 26 50 24Z|x:M50 24V15',
    banana: 'g:M16 30C16 64 44 86 82 76 88 74 88 66 82 66 56 68 36 52 30 28 28 20 16 22 16 30Z|n:M16 30C16 22 28 20 30 28Z|x:M24 44C32 62 52 74 76 72',
    fish: 's:M12 50C26 26 56 24 72 50 56 76 26 74 12 50Z|r:M70 50L92 30V70Z|n:@30,45,3.5|x:M46 36C52 44 52 56 46 64',
    boat: 'r:M8 62H92L78 82H22Z|x:M50 62V14|l:M54 18L82 54H54Z|k:M46 26L24 54H46Z',
    flower: 'p:@50,24,14|p:@75,42,14|p:@66,70,14|p:@34,70,14|p:@25,42,14|g:@50,50,13',
    sun: 'x:M50 6V18M50 82V94M6 50H18M82 50H94M19 19L27 27M73 73L81 81M19 81L27 73M73 27L81 19|g:@50,50,24',
    umbrella: 'r:M8 54C8 28 28 12 50 12S92 28 92 54Q81 44 71 54Q60 44 50 54Q40 44 29 54Q19 44 8 54Z|x:M50 54V82Q50 91 42 91Q35 91 35 84M50 12V6',
    moon: 'l:M60 10A41 41 0 1 0 90 62 34 34 0 1 1 60 10Z',
    star: 'g:M50 8L61 38H93L67 56L77 88L50 69L23 88L33 56L7 38H39Z',
    clock: 'r:@50,50,41|w:@50,50,31|x:M50 50V28M50 50L66 59M50 23V25M50 75V77M23 50H25M75 50H77',
    book: 'l:M50 26C38 18 22 18 8 22V78C22 74 38 74 50 82Z|k:M50 26C62 18 78 18 92 22V78C78 74 62 74 50 82Z|x:M18 36C26 34 34 35 40 38M18 50C26 48 34 49 40 52M60 38C66 35 74 34 82 36M60 52C66 49 74 48 82 50',
    bird: 's:M24 56L5 44L9 68Z|s:M22 58C22 42 36 34 52 36 70 38 78 52 72 64 66 76 46 78 34 74 26 70 22 66 22 58Z|s:@70,36,14|g:M83 31L96 36L83 42Z|n:@73,33,3|k:M34 54C42 45 58 47 62 58 54 67 40 65 34 54Z|x:M44 77V90M56 76V90',
    ball: 'r:@50,50,38|x:M15 36Q50 54 85 36M17 68Q50 50 83 68',
    leaf: 'o:M50 8C82 24 86 62 50 92 14 62 18 24 50 8Z|x:M50 20V92M50 42L68 32M50 58L72 48M50 42L32 32M50 58L28 48',
    house: 'l:M18 46H82V88H18Z|r:M8 48L50 12L92 48Z|o:M42 60H58V88H42Z|k:M64 58H76V70H64Z',
    cloud: 'k:M26 74A18 18 0 0 1 24 38 22 22 0 0 1 64 30 20 20 0 0 1 78 74Z',
    snake: 'r:M80 22L95 16L90 24L96 31L80 28Z|z:M14 84C14 62 40 62 42 78S72 94 72 72 50 62 54 36|v:M14 84C14 62 40 62 42 78S72 94 72 72 50 62 54 36|o:M44 24C44 10 78 8 82 22 84 33 68 40 54 38 47 37 44 31 44 24Z|n:@67,20,2.8|n:@24,68,2|n:@43,80,2|n:@70,82,2|n:@60,56,2',
    drum: 'o:M26 32H74V72H26Z|l:M26 32A9 20 0 0 0 26 72A9 20 0 0 0 26 32Z|l:M74 32A9 20 0 0 1 74 72A9 20 0 0 1 74 32Z|x:M28 34L39 70L50 34L61 70L72 34',
    door: 'o:M24 8H76V92H24Z|g:M33 18H67V46H33Z|g:M33 56H67V82H33Z|n:@69,51,3',
    top: 'g:M45 30V12H55V30Z|r:M50 92L20 46C20 26 80 26 80 46Z|x:M22 48Q50 62 78 48',
    ship: 's:M6 60H94L82 84H18Z|w:M28 42H72V60H28Z|r:M42 22H58V42H42Z|n:@38,51,3|n:@50,51,3|n:@62,51,3|x:M62 14Q68 8 74 14',
    basket: 'x:M26 44C26 12 74 12 74 44|g:M12 44H88L77 86H23Z|x:M18 58H82M21 72H79M36 44L40 86M50 44V86M64 44L60 86',
    hills: 'k:M4 86L34 28L52 60L66 40L96 86Z|w:M34 28L25 46L34 41L43 46Z',
    butterfly: 'p:M50 50C40 18 8 12 10 40 11 55 34 57 50 50Z|p:M50 50C60 18 92 12 90 40 89 55 66 57 50 50Z|g:M50 52C36 56 18 66 27 81 36 92 48 72 50 52Z|g:M50 52C64 56 82 66 73 81 64 92 52 72 50 52Z|n:M50 28C55 40 55 68 50 80 45 68 45 40 50 28Z|x:M50 30L41 14M50 30L59 14',
    wheel: 'n:@50,50,40|l:@50,50,29|x:M50 21V79M21 50H79M30 30L70 70M30 70L70 30|r:@50,50,8',
    lamp: 'g:M50 52C38 42 46 30 50 12 54 30 62 42 50 52Z|o:M10 54H90C86 78 68 88 50 88S14 78 10 54Z',
    glass: 't:M26 12H74L65 90H35Z|s:M30 44H70L65 90H35Z',
    pen: 's:M33 55L65 23L77 35L45 67Z|r:M65 23L72 16C78 10 90 22 84 28L77 35Z|n:M33 55L45 67L39 73L27 61Z|l:M27 61L39 73L11 89Z|x:M25 75L11 89|n:@28,72,2|x:M70 26L83 39',
    sock: 'p:M34 10H62V52L80 65C90 72 88 90 72 90H50C36 90 34 76 34 62Z|r:M34 10H62V26H34Z',
    bell: 'r:@50,80,8|g:M50 14C30 14 26 36 26 56L14 74H86L74 56C74 36 70 14 50 14Z|x:M50 14V7',
    eye: 'w:M6 50C24 22 76 22 94 50 76 78 24 78 6 50Z|s:@50,50,18|n:@50,50,8|x:M28 29L23 18M50 24V12M72 29L77 18',
    tea: 'x:M34 28Q29 20 36 12M52 28Q47 20 54 12|w:M16 40H72V62C72 78 60 86 44 86S16 78 16 62Z|o:M22 46H66V52H22Z|x:M72 46H80C92 46 92 68 80 68H72',
};

const kiDiyeShuru = (steps) => (stage, ctx) => {
    const W = ctx.data.pics, K = Object.keys(ART).filter((k) => W[k]);
    const first = (k) => [...W[k][0]][0];
    const letters = [...new Set(K.map(first))];
    const bag = ctx.bag('p', K.length);
    return kidsKit(stage, ctx, {
        n: steps, steps,
        more: ['পরের বার অন্য ছবি আসবে।', 'Next time there are other pictures.'],
        css: `
            .ks-word { display: flex; min-height: 3.4rem; align-items: center; justify-content: center; gap: .15rem; font-family: var(--font-serif); font-size: 2.3rem; font-weight: 700; line-height: 1.3; }
            .ks-word b { display: inline-grid; min-width: 2.8rem; min-height: 2.8rem; place-items: center; border: 3px dashed var(--color-peach); border-radius: .7rem; color: var(--color-peach); }
            .ks-word b.is-in { border-style: solid; background: var(--color-peach); color: var(--color-navy); padding: 0 .3rem; }
            .ks-word small { margin-inline-start: .6rem; font-family: var(--font-sans); font-size: .95rem; font-weight: 600; color: var(--color-peach-light); }
            .ks-pic { width: min(8.5rem, 38vw); }
            .kd-o.ks-l { font-size: 2.2rem; }
        `,
        make(i, q) {
            const key = K[bag()], n = i / steps < .5 ? 3 : 4;
            const others = q.rnd.shuffle(letters.filter((x) => x !== first(key))).slice(0, n - 1);
            return { key, opts: q.rnd.shuffle([first(key), ...others]), no: [], done: false };
        },
        draw(d, q) {
            const [word, english, roman] = W[d.key], parts = ctx.clusters(word), answer = first(d.key);
            const buttons = d.opts.map((x, i) => q.el('button', {
                type: 'button', class: 'kd-tile kd-o ks-l' + (d.no.includes(i) ? ' is-no' : d.done && x === answer ? ' is-yes' : ''), text: x, lang: 'bn', disabled: d.no.includes(i),
                onclick: (e) => {
                    if (q.busy) return;
                    if (x !== answer) { d.no.push(i); return q.wrong(e.currentTarget); }
                    d.done = true;
                    q.fill(shown, line());
                    q.right(e.currentTarget, q.tr(answer + ' দিয়ে ' + word, word + ' begins with ' + answer));
                },
            }));
            const line = () => [
                q.el('b', { class: d.done ? 'is-in hp-arc-pop' : '', text: d.done ? parts[0] : '?' }), q.el('span', { text: parts.slice(1).join('') }),
                q.en ? q.el('small', { text: (d.done && roman ? roman + ' · ' : '') + english }) : null,
            ];
            const shown = q.el('p', { class: 'ks-word', lang: 'bn', 'aria-label': q.tr('শব্দের প্রথম বর্ণটা ঢাকা', 'The first letter of the word is hidden') }, line());
            q.keys(buttons);
            q.put(
                q.el('div', { class: 'kd-tile kd-show ks-pic', role: 'img', 'aria-label': english }, [q.art(ART[d.key])]),
                shown, q.speak(word),
                q.el('div', { class: 'kd-opts' + (d.opts.length === 3 ? ' is-3' : '') }, buttons),
            );
            return ['ছবির নামটা কোন বর্ণ দিয়ে শুরু?', 'Which letter does this word begin with?'];
        },
    });
};
hpArcade.mount('ki-diye-shuru', { init: kiDiyeShuru(8), short: kiDiyeShuru(5) });
