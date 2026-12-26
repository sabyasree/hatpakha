/* D494: বর্ণ চেনো (Know the Letters), for ages 3 to 6. A Bengali letter is shown large; find the same letter among
   the choices. The round grows: three plain choices, then four that look alike (ব র ক ধ), then "find all three" in a
   grid of nine. No clock, nothing to lose: a wrong tap only dims that choice. The letters, their picture words and the
   sounds come from the site's own alphabet and বাংলা শিখি lists (database/arcade/borno-cheno.php). */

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

const bornoCheno = (steps) => (stage, ctx) => {
    const nfc = (s) => s.normalize('NFC');
    const L = ctx.data.letters.map((row) => [nfc(row[0]), row[1], row[2], row[3]]);
    const all = L.map((row) => row[0]);
    const bag = ctx.bag('l', L.length);
    // letters a child mixes up: the shapes are close
    const LIKE = {};
    nfc('ক:ফ ব ধ|খ:থ ঘ|গ:প ণ|ঘ:য খ|ঙ:ভ জ|চ:ছ ঢ|ছ:চ হ|জ:ঙ ড|ঝ:ধ ব|ঞ:এ ঐ|ট:ঢ চ|ঠ:চ ঢ|ড:উ ঙ|ঢ:ট চ|ণ:ন গ|ত:অ ভ|থ:খ য|দ:ঘ ভ|ধ:ব ঝ|ন:ণ ল|প:গ য|ফ:ক ঝ|ব:র ধ|ভ:ত ঙ|ম:স য|য:ষ ঘ|র:ব ক|ল:ন শ|শ:ল ণ|ষ:য ম|স:ম ষ|হ:ই ছ|ড়:ড উ|ঢ়:ঢ ট|য়:য ষ|ৎ:ঙ ত|অ:আ ত|আ:অ ত|ই:ঈ হ|ঈ:ই হ|উ:ঊ ড|ঊ:উ ড|ঋ:ঝ খ|এ:ঐ ঞ|ঐ:এ ঞ|ও:ঔ ত|ঔ:ও ঐ')
        .split('|').forEach((row) => { const [k, v] = row.split(':'); LIKE[k] = v.split(' '); });
    return kidsKit(stage, ctx, {
        n: steps, steps,
        more: ['পরের বার অন্য বর্ণ আসবে।', 'Next time there are other letters.'],
        css: `
            .bc-grid { grid-template-columns: repeat(3, 1fr); }
            .bc-grid .kd-o { min-height: 64px; font-size: 1.9rem; }
            .kd-o.bc-l { font-size: 2.3rem; }
        `,
        make(i, q) {
            const t = L[bag()], f = i / steps, kind = f >= .625 ? 'all' : 'one';
            const hard = f >= .375;
            const near = q.rnd.shuffle((LIKE[t[0]] || []).filter((x) => all.includes(x)));
            const far = q.rnd.shuffle(all.filter((x) => x !== t[0] && !near.includes(x)));
            const others = [...(hard ? near : []), ...far].slice(0, kind === 'all' ? 3 : hard ? 3 : 2);
            const opts = q.rnd.shuffle(kind === 'all' ? [t[0], t[0], t[0], ...others, ...others] : [t[0], ...others]);
            return { t, kind, opts, yes: [], no: [] };
        },
        draw(d, q) {
            const [letter, word, , sound] = d.t, need = d.kind === 'all' ? 3 : 1;
            const note = letter + ' · ' + word;
            const buttons = d.opts.map((x, i) => q.el('button', {
                type: 'button', class: 'kd-tile kd-o bc-l' + (d.yes.includes(i) ? ' is-yes' : d.no.includes(i) ? ' is-no' : ''), text: x, lang: 'bn',
                disabled: d.yes.includes(i) || d.no.includes(i),
                onclick: (e) => {
                    if (q.busy) return;
                    if (x !== letter) { d.no.push(i); return q.wrong(e.currentTarget); }
                    d.yes.push(i);
                    if (d.yes.length >= need) return q.right(e.currentTarget, note);
                    ctx.start(); ctx.sound('pop'); ctx.haptic(10);
                    e.currentTarget.classList.add('is-yes', 'hp-arc-pop'); e.currentTarget.disabled = true;
                    q.say(q.tr('আর ' + q.num(need - d.yes.length) + 'টা বাকি', (need - d.yes.length) + ' more to find'));
                },
            }));
            q.keys(buttons);
            q.put(
                q.el('div', { class: 'kd-tile kd-show', lang: 'bn' }, [q.el('span', { text: letter }), q.el('small', { text: q.en ? '"' + sound + '"' : word })]),
                q.speak(letter),
                q.el('div', { class: 'kd-opts ' + (d.kind === 'all' ? 'bc-grid' : d.opts.length === 3 ? 'is-3' : '') }, buttons),
            );
            return d.kind === 'all'
                ? ['এখানে ' + q.num(3) + 'টা ' + letter + ' আছে। সব ক\'টা খুঁজে টোকা দাও', 'There are 3 of this letter. Tap every one']
                : ['এই বর্ণটা নিচে কোথায়? টোকা দাও', 'Find this letter below and tap it'];
        },
    });
};
hpArcade.mount('borno-cheno', { init: bornoCheno(8), short: bornoCheno(5) });
