/* D494: মিল খোঁজো (Spot the Difference): two pictures of one village scene, drawn from parts (sun, clouds, birds, a
   kite, a house, trees, a boat on a pond, a fence, flowers, stones). The second picture differs in a few places:
   a thing gone, a colour swapped between dark and light, a size, a count, a place. Tap each difference on either picture.
   Every scene is put together by this file from chance (on the পথ: from the stage's seed, the same for everyone); the
   differences are chosen well apart, so a tap can never mean two of them. Logo palette only. */

const INK = '#13212C', C = ['#CB1B32', '#1A86C2', '#FFFBF4', '#F08D90', '#7CCBEE', '#EFC08D'];      // 0-1 dark, 2-5 light
const st = `stroke="${INK}" stroke-width="1.2" stroke-linejoin="round"`;
const DRAW = {
    sun: (i) => `<circle r="8" fill="${C[i.c]}" ${st}/>` + (i.n ? `<path d="M0-11v-3M0 11v3M-11 0h-3M11 0h3M-8-8l-2-2M8-8l2-2M-8 8l-2 2M8 8l2 2" stroke="${C[i.c]}" stroke-width="1.6" stroke-linecap="round"/>` : ''),
    cloud: () => `<path d="M-10 4a5 5 0 0 1 2-9a6 6 0 0 1 11-1a5 5 0 0 1 5 10z" fill="${C[2]}" ${st}/>`,
    bird: (i) => `<path d="M-5 1q2.5-4 5 0q2.5-4 5 0" fill="none" stroke="${i.c ? C[2] : INK}" stroke-width="1.5" stroke-linecap="round"/>`,
    kite: (i) => `<path d="M0 8q3 4 0 8t0 6" fill="none" stroke="${C[5]}" stroke-width="1"/><path d="M0-8 6 0 0 8-6 0Z" fill="${C[i.c]}" ${st}/><path d="M0-8v16M-6 0h12" stroke="${INK}" stroke-width=".7"/>`,
    house: (i) => `<rect x="-12" y="-6" width="24" height="16" fill="${C[2]}" ${st}/><path d="M-15-6 0-18 15-6Z" fill="${C[i.c]}" ${st}/><rect x="-3" y="2" width="6" height="8" fill="${INK}"/><rect x="5" y="-3" width="5" height="5" fill="${C[4]}" ${st}/>` + (i.n > 1 ? `<rect x="-10" y="-3" width="5" height="5" fill="${C[4]}" ${st}/>` : ''),
    tree: (i) => `<rect x="-2" y="2" width="4" height="12" fill="#E39A6A" ${st}/><circle cy="-5" r="10" fill="${C[i.c]}" ${st}/>` + [[-4, -8], [4, -4], [-2, -1]].slice(0, i.n).map(([x, y]) => `<circle cx="${x}" cy="${y}" r="2" fill="${i.c < 2 ? C[5] : C[0]}" stroke="${INK}" stroke-width=".7"/>`).join(''),
    boat: (i) => `<path d="M0-12v13" stroke="${INK}" stroke-width="1.2"/><path d="M0-12v11h${i.n ? 9 : -9}z" fill="${C[i.c]}" ${st}/><path d="M-10 1h20l-4 6h-12z" fill="${INK}" stroke="${C[2]}" stroke-width=".8"/>`,
    flower: (i) => `<path d="M0 1v7" stroke="${INK}" stroke-width="1.3"/><circle cy="-1" r="3.4" fill="${C[i.c]}" ${st}/><circle cy="-1" r="1" fill="${INK}"/>`,
    picket: () => `<path d="M-2.6 6v-10l2.6-3 2.6 3v10z" fill="${C[2]}" ${st}/>`,
    stone: () => `<ellipse rx="5.5" ry="3.2" fill="#E39A6A" ${st}/>`,
};
const SIZE = { sun: 12, cloud: 11, bird: 7, kite: 10, house: 16, tree: 13, boat: 12, flower: 7, picket: 7, stone: 7 };
// what may change about a part: o gone, c colour (dark ↔ light), s size, n count or shape, x place
const CHANGE = { sun: 'csn', cloud: 'osx', bird: 'ox', kite: 'cox', house: 'cns', tree: 'cns', boat: 'cno', flower: 'co', picket: 'o', stone: 'os' };

const play = (stage, ctx, short) => {
    const { t, el, digits } = ctx;
    const LV = { sohoj: [3, 75, 'oocs', 1.45, 12], majhari: [5, 90, 'occsnx', 1.38, 10], kothin: [7, 100, 'ocsnnxx', 1.28, 8] };
    const [K, time, kinds, grow, shift] = short ? [3, 45, 'oocs', 1.45, 12] : LV[ctx.level] || LV.sohoj;
    const R = ctx.mode === 'path' ? ctx.rng() : ctx.random();
    const NAME = { sun: t('সূর্য বা চাঁদ', 'sun or moon'), cloud: t('মেঘ', 'cloud'), bird: t('পাখি', 'bird'), kite: t('ঘুড়ি', 'kite'), house: t('বাড়ি', 'house'), tree: t('গাছ', 'tree'), boat: t('নৌকা', 'boat'), flower: t('ফুল', 'flower'), picket: t('বেড়া', 'fence'), stone: t('পাথর', 'stone') };

    /* the scene */
    const theme = R.int(3), flip = R.int(2), items = [];
    const fx = (x) => (flip ? 200 - x : x);
    const add = (k, x, y, c = 0, n = 0, s = 1) => items.push({ k, x: fx(x), y, c, n, s, o: 1 });
    const dark = () => R.int(2), light = () => 2 + R.int(4), any = () => R.int(6);
    add('sun', 42 + R.int(8), 17 + R.int(6), theme === 2 ? 2 : R.pick([0, 5]), theme === 2 ? 0 : 1);
    R.shuffle([78, 112, 146]).slice(0, 2 + R.int(2)).forEach((x) => add('cloud', x + R.int(10), 14 + R.int(12)));
    R.shuffle([42, 72, 102, 130]).slice(0, 2 + R.int(2)).forEach((x) => add('bird', x + R.int(6), 36 + R.int(10), theme === 2 ? 1 : 0));
    if (R.int(4)) add('kite', 150 + R.int(20), 44 + R.int(8), any());
    const slots = R.shuffle([24, 60, 96, 132, 170]);
    add('house', slots[0], 74, any(), 1 + R.int(2));
    slots.slice(1, 3 + R.int(2)).forEach((x) => add('tree', x + R.int(6) - 3, 70 + R.int(5), any(), R.int(4)));
    add('boat', 146 + R.int(16), 100, any(), R.int(2));
    for (let i = 0; i < 5; i++) add('picket', 12 + i * 9, 96);
    R.shuffle([16, 36, 56, 76, 96]).slice(0, 3 + R.int(2)).forEach((x) => add('flower', x + R.int(6), 113 + R.int(8), any()));
    add('stone', 104 + R.int(8), 122); add('stone', 180 + R.int(8), 120 + R.int(4));

    /* the differences: parts well apart, each changed in one way the part allows */
    const picked = [], changed = new Map();
    for (const i of R.shuffle([...items.keys()])) {
        if (picked.length === K) break;
        const it = items[i];
        if (picked.some((j) => Math.hypot(items[j].x - it.x, items[j].y - it.y) < 26)) continue;
        const ways = [...CHANGE[it.k]].filter((w) => kinds.includes(w));
        if (!ways.length) continue;
        const w = R.pick(ways), b = { ...it };
        if (w === 'o') b.o = 0;
        else if (w === 'c') b.c = it.c < 2 ? light() : dark();
        else if (w === 's') b.s = R.int(2) ? grow : 1 / grow;
        else if (w === 'x') b.x = it.x + (it.x > 100 ? -shift : shift);
        else b.n = it.k === 'tree' ? (it.n ? it.n - 1 : 2) : it.k === 'house' ? 3 - it.n : 1 - it.n;
        picked.push(i); changed.set(i, b);
    }
    const SKY = [C[4], C[3], '#12304A'][theme], HILL = [C[1], C[0], C[1]][theme];
    const back = `<rect width="200" height="130" fill="${SKY}"/><path d="M0 84Q${fx(40)} 44 ${fx(90)} 80T200 70V130H0Z" fill="${HILL}" opacity=".55"/><path d="M0 86Q100 74 200 86V130H0Z" fill="${C[5]}" ${st}/><ellipse cx="${fx(152)}" cy="108" rx="40" ry="11" fill="${C[4]}" ${st}/>`;
    const paint = (second) => back + items.map((a, i) => { const it = second && changed.get(i) || a; return it.o ? `<g transform="translate(${it.x} ${it.y}) scale(${it.s})">${DRAW[it.k](it)}</g>` : ''; }).join('');

    ctx.css(`
        .mk { display: grid; gap: .45rem; margin-inline: auto; width: min(100%, 26rem); }
        .mk-top { display: flex; align-items: center; gap: .6rem; font-weight: 700; }
        .mk-top b { font-family: var(--font-display); font-size: 1.4rem; font-variant-numeric: tabular-nums; }
        .mk-dots { letter-spacing: .15rem; color: var(--color-peach); }
        .mk-bar { flex: 1; height: .8rem; overflow: hidden; border: 2px solid var(--color-paper); border-radius: 999px; }
        .mk-bar i { display: block; height: 100%; background: var(--color-peach); transform-origin: 0 50%; transition: transform 1s linear; }
        .mk-bar.is-low i { background: var(--color-red); }
        .mk svg { display: block; width: 100%; height: auto; border: 3px solid var(--color-paper); border-radius: .8rem; touch-action: manipulation; cursor: pointer; }
        .mk-pics { position: relative; display: grid; gap: .45rem; }
        .mk-pics.is-wait svg { visibility: hidden; }
        .mk-pics.is-wait .mk-pic { border: 3px dashed var(--color-peach); border-radius: .8rem; }
        .mk-pics .hp-arc-go { position: absolute; inset: 50% auto auto 50%; transform: translate(-50%, -50%); white-space: nowrap; }
        .mk-pic { position: relative; }
        .mk-pic span { position: absolute; top: .3rem; left: .3rem; border-radius: 999px; background: var(--color-navy); padding: 0 .55rem; font-size: .8rem; font-weight: 700; pointer-events: none; }
        .mk-ring { fill: none; stroke: var(--color-red); stroke-width: 2.4; animation: hp-arc-pop .3s ease-out; transform-box: fill-box; transform-origin: center; }
        .mk-ring.is-in { stroke: #fff; stroke-width: 1; animation: none; }
        .mk-ring.is-late { stroke-dasharray: 4 3; }
        .mk-miss { fill: none; stroke: var(--color-navy); stroke-width: 2; opacity: .8; }
        .mk-hit { fill: transparent; outline: none; }
        .mk-hit:focus-visible { stroke: var(--color-red); stroke-width: 1.5; stroke-dasharray: 2 2; }
        .mk-say { min-height: 1.5rem; text-align: center; color: var(--color-peach-light); }
        @media (prefers-reduced-motion: reduce) { .mk-ring { animation: none; } .mk-bar i { transition: none; } }
    `);

    const sv = (tag, attrs) => el(tag, { svg: true, ...attrs });
    const pics = [0, 1].map((second) => {
        const svg = sv('svg', { viewBox: '0 0 200 130', role: 'group', 'aria-label': t('ছবি ' + digits(second + 1), 'Picture ' + (second + 1)), html: paint(second) });
        // for the keyboard: every part of the second picture can be reached and "tapped"
        if (second) items.forEach((it, i) => svg.append(sv('circle', { class: 'mk-hit', cx: it.x, cy: it.y, r: SIZE[it.k], tabindex: '0', role: 'button', 'aria-label': NAME[it.k] + ' ' + digits(i + 1), 'data-i': i })));
        return svg;
    });
    const dots = el('span', { class: 'mk-dots' }), bar = el('i'), barBox = el('div', { class: 'mk-bar', 'aria-hidden': 'true' }, [bar]), leftB = el('b');
    const box = el('div', { class: 'mk-pics is-wait' }, pics.map((svg, i) => el('div', { class: 'mk-pic' }, [svg, el('span', { text: t('ছবি ' + digits(i + 1), 'Picture ' + (i + 1)), 'aria-hidden': 'true' })])));
    const say = el('p', { class: 'mk-say', 'aria-live': 'polite', text: t('দুটো ছবিতে ' + digits(K) + 'টা অমিল, সময় ' + digits(time) + ' সেকেন্ড। যেখানে অমিল, সেখানে টোকা দিন।', 'The pictures differ in ' + K + ' places; you have ' + time + ' seconds. Tap where they differ.') });
    stage.append(el('div', { class: 'mk' }, [
        el('p', { class: 'mk-top' }, [dots, barBox, leftB]),
        box, say,
    ]));

    const found = new Set();
    let wrong = 0, over = false, left = time, clock = null;
    const show = () => {
        dots.textContent = '●'.repeat(found.size) + '○'.repeat(K - found.size);
        dots.setAttribute('aria-label', t(digits(K) + 'টার মধ্যে ' + digits(found.size) + 'টা পেয়েছেন', found.size + ' of ' + K + ' found'));
        leftB.textContent = digits(Math.max(0, left));
        bar.style.transform = `scaleX(${Math.max(0, left) / time})`;
        barBox.classList.toggle('is-low', left <= 10);
        ctx.score(found.size + '/' + K);
    };
    const ring = (i, late) => pics.forEach((svg) => {
        const a = items[i], b = changed.get(i), r = SIZE[a.k] * Math.max(a.s, b.s) + 3, x = (a.x + b.x) / 2;
        svg.append(sv('circle', { class: 'mk-ring' + (late ? ' is-late' : ''), cx: x, cy: a.y, r }), sv('circle', { class: 'mk-ring is-in', cx: x, cy: a.y, r: r - 1.7 }));
    });
    const tick = (n) => { left = n; show(); };
    const go = el('button', { type: 'button', class: 'hp-arc-go', text: t('ছবি দেখান', 'Show the pictures'), onclick: () => { if (clock || over) return; box.classList.remove('is-wait'); go.remove(); ctx.start(); ctx.sound('tap'); clock = ctx.timer(time, tick, () => end(false)); pics[1].querySelector('.mk-hit')?.focus({ preventScroll: true }); } });
    box.append(go);

    function hit(x, y, svg, only) {
        if (over || !clock || (only !== undefined && found.has(only))) return;
        const i = picked.find((j) => !found.has(j) && (only === undefined ? [items[j], changed.get(j)].some((it) => Math.hypot(it.x - x, it.y - y) <= SIZE[it.k] * Math.max(1, it.s) + 5) : j === only));
        if (i === undefined) {
            if (only === undefined && picked.some((j) => found.has(j) && Math.hypot(items[j].x - x, items[j].y - y) <= SIZE[items[j].k] + 5)) return;      // a second tap on a found one costs nothing
            wrong++; ctx.sound('bad'); ctx.haptic(30);
            const miss = sv('path', { class: 'mk-miss', d: `M${x - 4} ${y - 4}l8 8M${x + 4} ${y - 4}l-8 8` });
            svg.append(miss); ctx.later(() => miss.remove(), 600);
            // a wrong tap costs three seconds
            if (clock) { const now = clock.left() - 3; clock.stop(); clock = null; if (now <= 0) { tick(0); end(false); return; } clock = ctx.timer(now, tick, () => end(false)); }
            say.textContent = t('ওখানে অমিল নেই: ৩ সেকেন্ড গেল।', 'No difference there: 3 seconds lost.');
            return;
        }
        found.add(i); ring(i);
        ctx.sound('good'); ctx.haptic(15);
        const rest = K - found.size;
        say.textContent = rest ? t('ঠিক! আর ' + digits(rest) + 'টা।', 'Yes! ' + rest + ' to go.') : '';
        ctx.announce(t(NAME[items[i].k] + ': অমিল পেয়েছেন', NAME[items[i].k] + ': a difference found'));
        show();
        if (!rest) end(true); else if (rest === 1) ctx.near(t('আর একটা অমিল!', 'One more difference!'));
    }

    function end(won) {
        if (over) return;
        over = true;
        const spare = clock ? clock.left() : 0;
        clock?.stop();
        picked.filter((i) => !found.has(i)).forEach((i) => ring(i, true));
        const score = won ? Math.max(60, 100 + spare - wrong * 5) : Math.round(60 * found.size / K);
        ctx.later(() => ctx.finish({
            score, won, quality: won ? Math.max(.5, 1 - wrong * .1) : .4 * found.size / K,
            stars: won ? (!wrong && spare >= time / 2 ? 3 : wrong <= 1 ? 2 : 1) : 0,
            detail: { found: found.size, wrong, spare },
            title: won ? (!wrong ? t('চোখ তো নয়, দূরবিন!', 'Eyes like a hawk!') : t('সব অমিল ধরা পড়ল!', 'Every difference found!')) : t('সময় ফুরিয়ে গেল', 'Time is up'),
            text: won ? t(digits(K) + 'টা অমিল, হাতে ছিল ' + digits(spare) + ' সেকেন্ড, ভুল টোকা ' + digits(wrong) + 'টা।', K + ' differences, ' + spare + ' seconds to spare, ' + wrong + ' wrong taps.') + (!wrong && spare < time / 2 ? t(' অর্ধেক সময়ে পারলে তিন তারা!', ' In half the time it is three stars!') : '')
                : t(digits(K) + 'টার মধ্যে ' + digits(found.size) + 'টা পেয়েছিলেন' + (K - found.size === 1 ? ': মাত্র একটা বাকি ছিল!' : '।') + ' বাকিগুলো ছবিতে দাগ দেওয়া আছে।', 'You found ' + found.size + ' of ' + K + (K - found.size === 1 ? ': just one was left!' : '.') + ' The rest are ringed on the pictures.'),
            share: won ? t(digits(K) + 'টা অমিল খুঁজে পেলাম, হাতে ' + digits(spare) + ' সেকেন্ড রেখে 🔍', 'Found all ' + K + ' differences with ' + spare + ' seconds to spare 🔍') : t(digits(K) + 'টার মধ্যে ' + digits(found.size) + 'টা অমিল পেয়েছি', found.size + ' of ' + K + ' differences found'),
        }), won ? 700 : 1600);
    }

    pics.forEach((svg) => {
        ctx.on(svg, 'click', (e) => { const r = svg.getBoundingClientRect(); hit((e.clientX - r.left) / r.width * 200, (e.clientY - r.top) / r.height * 130, svg); });
        ctx.on(svg, 'keydown', (e) => { const i = e.target.dataset?.i; if (i !== undefined && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); e.stopPropagation(); hit(items[i].x, items[i].y, svg, picked.includes(+i) ? +i : -1); } });
    });
    show();
    return { redraw: show };
};

hpArcade.mount('mil-khojo', { init: (stage, ctx) => play(stage, ctx, false), short: (stage, ctx) => play(stage, ctx, true) });
