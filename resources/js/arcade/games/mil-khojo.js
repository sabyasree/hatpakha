/* D494: অমিল খোঁজো (Spot the Difference): two pictures of one scene, drawn from parts. The second differs in a few
   places: a thing gone, a colour swapped between dark and light, a size, a count, a place. Tap each difference on
   either picture.
   Reworked after the play-test: four scene families (a village, a river ghat, a fair, a night of lamps) instead of
   one; every part is drawn half as large again and a tap counts anywhere within a thumb's width of a difference
   (never under 44px on a phone); a tap on empty ground costs nothing, only a tap on a thing that has NOT changed
   costs time; and the changes are big at every level (the hard level has more of them and less time, not smaller
   ones). On the পথ every tenth stage shows the second picture in a mirror.
   Every scene is put together here from chance (on the পথ: from the stage's seed, the same for everyone); the
   differences are chosen well apart, so a tap can never mean two of them. Logo palette only. */

const INK = '#13212C', C = ['#CB1B32', '#1A86C2', '#FFFBF4', '#F08D90', '#7CCBEE', '#EFC08D'];      // 0-1 dark, 2-5 light
const st = `stroke="${INK}" stroke-width="1" stroke-linejoin="round"`;
const DRAW = {
    sun: (i) => `<circle r="8" fill="${C[i.c]}" ${st}/>` + (i.n ? `<path d="M0-11v-3M0 11v3M-11 0h-3M11 0h3M-8-8l-2-2M8-8l2-2M-8 8l-2 2M8 8l2 2" stroke="${C[i.c]}" stroke-width="1.6" stroke-linecap="round"/>` : ''),
    cloud: () => `<path d="M-10 4a5 5 0 0 1 2-9a6 6 0 0 1 11-1a5 5 0 0 1 5 10z" fill="${C[2]}" ${st}/>`,
    bird: (i) => `<path d="M-6 1q3-5 6 0q3-5 6 0" fill="none" stroke="${i.c ? C[2] : INK}" stroke-width="1.8" stroke-linecap="round"/>`,
    kite: (i) => `<path d="M0 8q3 4 0 8" fill="none" stroke="${C[5]}" stroke-width="1"/><path d="M0-8 6 0 0 8-6 0Z" fill="${C[i.c]}" ${st}/><path d="M0-8v16M-6 0h12" stroke="${INK}" stroke-width=".7"/>`,
    house: (i) => `<rect x="-11" y="-5" width="22" height="14" fill="${C[2]}" ${st}/><path d="M-14-5 0-15 14-5Z" fill="${C[i.c]}" ${st}/><rect x="-3" y="1" width="6" height="8" fill="${INK}"/><rect x="5" y="-3" width="4" height="4" fill="${C[4]}" ${st}/>` + (i.n > 1 ? `<rect x="-9" y="-3" width="4" height="4" fill="${C[4]}" ${st}/>` : ''),
    tree: (i) => `<rect x="-2" y="2" width="4" height="10" fill="#E39A6A" ${st}/><circle cy="-4" r="9" fill="${C[i.c]}" ${st}/>` + [[-4, -7], [4, -4], [-2, 0]].slice(0, i.n).map(([x, y]) => `<circle cx="${x}" cy="${y}" r="2" fill="${i.c < 2 ? C[5] : C[0]}" stroke="${INK}" stroke-width=".6"/>`).join(''),
    boat: (i) => `<path d="M0-11v12" stroke="${INK}" stroke-width="1.2"/><path d="M0-11v10h${i.n ? 9 : -9}z" fill="${C[i.c]}" ${st}/><path d="M-10 1h20l-4 6h-12z" fill="${INK}" stroke="${C[2]}" stroke-width=".8"/>`,
    flower: (i) => `<path d="M0 1v7" stroke="${INK}" stroke-width="1.3"/><circle cy="-1" r="3.6" fill="${C[i.c]}" ${st}/><circle cy="-1" r="1.1" fill="${INK}"/>`,
    picket: () => `<path d="M-2.6 6v-10l2.6-3 2.6 3v10z" fill="${C[2]}" ${st}/>`,
    stone: () => `<ellipse rx="5.5" ry="3.2" fill="#E39A6A" ${st}/>`,
    balloon: (i) => `<path d="M0 6q2 3 0 7" fill="none" stroke="${C[2]}" stroke-width=".8"/><ellipse cy="-1" rx="5.5" ry="7" fill="${C[i.c]}" ${st}/><path d="M-1.5 6h3l-1.5-2z" fill="${C[i.c]}" ${st}/>`,
    flag: (i) => `<path d="M${i.n ? 5 : -5}-8v16" stroke="${C[2]}" stroke-width="1.4" stroke-linecap="round"/><path d="M${i.n ? 5 : -5}-8v8l${i.n ? -10 : 10}-4z" fill="${C[i.c]}" ${st}/>`,
    tent: (i) => `<path d="M-13 9 0-11 13 9Z" fill="${C[i.c]}" ${st}/><path d="M-4 9 0 0 4 9Z" fill="${INK}"/><path d="M0-11v-4" stroke="${INK}" stroke-width="1.2"/><circle cy="-15" r="1.6" fill="${C[5]}" ${st}/>`,
    star: (i) => `<path d="M0-6 1.7-1.9 6-1.9 2.6.7 3.7 5 0 2.4-3.7 5-2.6.7-6-1.9-1.7-1.9Z" fill="${C[i.c]}" stroke="${INK}" stroke-width=".6"/>`,
    diya: (i) => (i.n ? `<path d="M0-1C-3-4 0-6 0-10 2.5-6 3-4 0-1Z" fill="${C[0]}" stroke="${C[5]}" stroke-width=".8"/>` : '') + `<path d="M-7 0H7C7 4 4 6 0 6S-7 4-7 0Z" fill="#E39A6A" stroke="${C[2]}" stroke-width=".8"/>`,
    fish: (i) => `<g transform="scale(${i.n ? -1 : 1} 1)"><path d="M4 0 9-4V4Z" fill="${C[i.c]}" ${st}/><path d="M-8 0C-4-5 2-5 5 0 2 5-4 5-8 0Z" fill="${C[i.c]}" ${st}/><circle cx="-4" cy="-1" r="1" fill="${INK}"/></g>`,
    palm: (i) => `<path d="M-1 12Q-3 2 0-6" fill="none" stroke="#E39A6A" stroke-width="3" stroke-linecap="round"/><path d="M0-6Q-8-12-13-6M0-6Q-6-2-10 3M0-6Q8-12 13-6M0-6Q6-2 10 3M0-6Q0-13 3-15" fill="none" stroke="${C[1]}" stroke-width="2.2" stroke-linecap="round"/>` + [[-2, -3], [2.5, -3]].slice(0, i.n).map(([x, y]) => `<circle cx="${x}" cy="${y}" r="2" fill="${C[5]}" stroke="${INK}" stroke-width=".6"/>`).join(''),
    pot: (i) => `<path d="M-3-6h6v2.5C7-2 8 6 0 7-8 6-7-2-3-3.5Z" fill="${C[i.c]}" ${st}/><path d="M-4-6h8" stroke="${INK}" stroke-width="1.6" stroke-linecap="round"/>`,
};
const SIZE = { sun: 12, cloud: 11, bird: 7, kite: 9, house: 15, tree: 12, boat: 12, flower: 6, picket: 6, stone: 6, balloon: 8, flag: 9, tent: 14, star: 6, diya: 8, fish: 8, palm: 13, pot: 8 };
// what may change about a part: o gone, c colour (dark ↔ light), s size, n count or shape, x place
const CHANGE = { sun: 'csn', cloud: 'osx', bird: 'ox', kite: 'cox', house: 'cns', tree: 'cns', boat: 'cno', flower: 'co', picket: 'o', stone: 'os', balloon: 'cosx', flag: 'con', tent: 'cs', star: 'osx', diya: 'on', fish: 'con', palm: 'ns', pot: 'co' };
const BIG = 1.5, HIT = 18;          // every part is drawn this much larger; a tap counts this far from a difference (of 200 across)

/* The scenes. Each gives its ground and puts its parts down through add(kind, x, y, colour, count). R is chance. */
const SCENES = [
    // a village: house, trees, a pond with a boat, a fence, flowers
    (R, add, fx, pick) => {
        const theme = R.int(2);
        add('sun', 28, 20, R.pick([0, 5]), 1);
        pick([[78, 16], [122, 22], [164, 14]], 2).forEach(([x, y]) => add('cloud', x, y));
        pick([[56, 44], [100, 46], [142, 42]], 2).forEach(([x, y]) => add('bird', x, y, 0));
        if (R.int(3)) add('kite', 182, 44, R.int(6));
        const slots = R.shuffle([24, 64, 104]);
        add('house', slots[0], 76, R.int(6), 1 + R.int(2));
        slots.slice(1).forEach((x) => add('tree', x, 74, R.int(6), R.int(4)));
        add('boat', 158, 100, R.int(6), R.int(2));
        [12, 30, 48].forEach((x) => add('picket', x, 104));
        pick([[72, 116], [96, 112], [120, 118]], 2 + R.int(2)).forEach(([x, y]) => add('flower', x, y, R.int(6)));
        add('stone', 16, 122); add('stone', 188, 122);
        return `<rect width="200" height="130" fill="${[C[4], C[3]][theme]}"/><path d="M0 88Q${fx(40)} 50 ${fx(90)} 84T200 74V130H0Z" fill="${[C[1], C[0]][theme]}" opacity=".5"/><path d="M0 90Q100 80 200 90V130H0Z" fill="${C[5]}" ${st}/><ellipse cx="${fx(158)}" cy="108" rx="34" ry="10" fill="${C[4]}" ${st}/>`;
    },
    // a river ghat: boats, fish, palms, pots on the steps
    (R, add, fx, pick) => {
        add('sun', 164, 20, R.pick([0, 5, 3]), 1);
        pick([[40, 16], [88, 22], [126, 12]], 2).forEach(([x, y]) => add('cloud', x, y));
        pick([[62, 42], [112, 40]], 1 + R.int(2)).forEach(([x, y]) => add('bird', x, y, 0));
        add('palm', 20, 52, 0, R.int(3)); add('palm', 184, 54, 0, R.int(3));
        add('boat', 78, 82, R.int(6), R.int(2)); add('boat', 142, 98, R.int(6), R.int(2));
        pick([[84, 116], [120, 122], [172, 118]], 2 + R.int(2)).forEach(([x, y]) => add('fish', x, y, 2 + R.int(4), R.int(2)));
        add('pot', 16, 98, R.int(6)); add('pot', 40, 114, R.int(6));
        return `<rect width="200" height="130" fill="${C[4]}"/><path d="M0 68H200V130H0Z" fill="${C[1]}"/><path d="M0 62Q50 56 100 62T200 60V70H0Z" fill="${C[5]}" ${st}/><path d="M${fx(0)} 84H${fx(30)}V98H${fx(56)}V130H${fx(0)}Z" fill="${C[5]}" ${st}/><path d="M${fx(70)} 92h14M${fx(110)} 108h16M${fx(150)} 84h12M${fx(96)} 74h10" stroke="${C[4]}" stroke-width="1.6" stroke-linecap="round"/>`;
    },
    // a fair: tents, balloons, a line of flags
    (R, add, fx, pick) => {
        pick([[28, 18], [68, 22], [110, 22], [152, 18]], 3).forEach(([x, y]) => add('flag', x, y, R.int(6), R.int(2)));
        add('sun', 186, 24, R.pick([0, 5]), 1);
        pick([[46, 52], [98, 48], [150, 54]], 2 + R.int(2)).forEach(([x, y]) => add('balloon', x, y, R.int(6)));
        [[34, 84], [100, 82], [166, 84]].forEach(([x, y]) => add('tent', x, y, R.int(6)));
        add('pot', 66, 116, R.int(6)); add('pot', 134, 116, R.int(6));
        add('flower', 18, 116, R.int(6)); add('flower', 184, 116, R.int(6));
        if (R.int(2)) add('stone', 100, 122);
        return `<rect width="200" height="130" fill="${C[3]}"/><path d="M0 8Q100 22 200 8" fill="none" stroke="${INK}" stroke-width="1"/><path d="M0 96Q100 88 200 96V130H0Z" fill="${C[5]}" ${st}/><path d="M${fx(20)} 104h160" stroke="#E39A6A" stroke-width="2" stroke-dasharray="6 8" stroke-linecap="round"/>`;
    },
    // a night of lamps: a moon, stars, a house, a row of lamps
    (R, add, fx, pick) => {
        add('sun', 30, 22, R.pick([2, 5]), 0);
        pick([[74, 14], [108, 30], [144, 12], [182, 28], [66, 46]], 4).forEach(([x, y]) => add('star', x, y, R.pick([2, 5, 4])));
        const left = R.int(2);
        add('house', left ? 56 : 142, 76, R.int(6), 1 + R.int(2));
        add('tree', left ? 138 : 60, 74, R.pick([1, 4, 3]), R.int(4));
        if (R.int(2)) add('kite', left ? 182 : 100, 56, 2 + R.int(4));
        pick([[22, 112], [58, 114], [94, 112], [130, 114], [166, 112]], 4).forEach(([x, y]) => add('diya', x, y, 0, 1));
        add('pot', 190, 100, 2 + R.int(4));
        return `<rect width="200" height="130" fill="#12304A"/><path d="M0 92Q100 84 200 92V130H0Z" fill="${C[1]}" stroke="${C[4]}" stroke-width="1"/>`;
    },
];
const scene = (R, which) => {
    const flip = R.int(2), items = [], fx = (x) => (flip ? 200 - x : x);
    const add = (k, x, y, c = 0, n = 0) => items.push({ k, x: fx(x + R.int(5) - 2), y: y + R.int(5) - 2, c, n, s: 1, o: 1 });
    const pick = (list, n) => R.shuffle(list).slice(0, n);
    return { items, back: SCENES[which](R, add, fx, pick) };
};
/* the differences: `count` parts at least 2 × HIT + 4 apart, each changed in one way the part and the level allow. Returns [[index, changed part]…]. */
const differ = (R, items, count, kinds, grow, shift) => {
    let best = [];
    for (let tries = 0; tries < 80 && best.length < count; tries++) {
        const out = [];
        for (const i of R.shuffle([...items.keys()])) {
            if (out.length === count) break;
            const it = items[i];
            if (out.some(([j, b]) => [items[j], b].some((o) => Math.hypot(o.x - it.x, o.y - it.y) < HIT * 2 + 4))) continue;
            for (const w of R.shuffle([...CHANGE[it.k]].filter((x) => kinds.includes(x)))) {
                const b = { ...it };
                if (w === 'o') b.o = 0;
                else if (w === 'c') b.c = it.c < 2 ? 2 + R.int(4) : R.int(2);
                else if (w === 's') b.s = R.int(2) ? grow : 1 / grow;
                else if (w === 'x') { b.x = it.x + (it.x > 100 ? -shift : shift); if (items.some((o, j) => j !== i && Math.hypot(o.x - b.x, o.y - b.y) < Math.max((SIZE[o.k] + SIZE[it.k]) * BIG * .8, out.some(([k]) => k === j) ? HIT * 2 + 4 : 0))) continue; }
                else b.n = it.k === 'tree' ? (it.n ? it.n - 1 : 2) : it.k === 'house' ? 3 - it.n : it.k === 'palm' ? (it.n ? 0 : 2) : 1 - it.n;
                out.push([i, b]);
                break;
            }
        }
        if (out.length > best.length) best = out;
    }
    return best;
};
/* a level: how many differences, the seconds, the kinds of change it draws from, how much a changed size differs and how
   far a moved thing moves (of 200 across). D499 (the blind re-test: "hard is not hard, five of six in twenty seconds"):
   the hard level has seven differences in a minute, mostly the quiet kinds (a count, a facing, a place, a size), a
   changed size differs by a third and a moved thing moves 12: still far more than the 8-16px of the first build. */
const LV = { sohoj: [3, 75, 'ooccs', 1.5, 16], majhari: [5, 90, 'occsnx', 1.5, 16], kothin: [7, 60, 'ocssnnxx', 1.35, 12] };

const play = (stage, ctx, short) => {
    const { t, el, digits } = ctx;
    const [K0, time, kinds, grow, shift] = short ? [3, 45, 'ooccs', 1.5, 16] : LV[ctx.level] || LV.sohoj;
    const path = ctx.mode === 'path', R = path ? ctx.rng() : ctx.random();
    // the পথ: ten stages to a scene, and every tenth with the second picture in a mirror
    const which = path ? Math.floor((ctx.stage - 1) / 10) % SCENES.length : R.int(SCENES.length), mirror = path && ctx.stage % 10 === 0;
    const NAME = { sun: t('সূর্য বা চাঁদ', 'sun or moon'), cloud: t('মেঘ', 'cloud'), bird: t('পাখি', 'bird'), kite: t('ঘুড়ি', 'kite'), house: t('বাড়ি', 'house'), tree: t('গাছ', 'tree'), boat: t('নৌকা', 'boat'), flower: t('ফুল', 'flower'), picket: t('বেড়া', 'fence'), stone: t('পাথর', 'stone'), balloon: t('বেলুন', 'balloon'), flag: t('পতাকা', 'flag'), tent: t('তাঁবু', 'tent'), star: t('তারা', 'star'), diya: t('প্রদীপ', 'lamp'), fish: t('মাছ', 'fish'), palm: t('নারকেল গাছ', 'palm'), pot: t('কলসি', 'pot') };
    const PLACE = [t('গ্রাম', 'A village'), t('নদীর ঘাট', 'A river ghat'), t('মেলা', 'A fair'), t('প্রদীপের রাত', 'A night of lamps')][which];
    const { items, back } = scene(R, which);
    const pairs = differ(R, items, K0, kinds, grow, shift), K = pairs.length, picked = pairs.map(([i]) => i), changed = new Map(pairs);
    const paint = (second) => back + items.map((a, i) => { const it = second && changed.get(i) || a; return it.o ? `<g transform="translate(${it.x} ${it.y}) scale(${it.s * BIG})">${DRAW[it.k](it)}</g>` : ''; }).join('');

    ctx.css(`
        .mk { display: grid; gap: .4rem; margin-inline: auto; width: min(100%, 26rem); }
        .mk-top { display: flex; align-items: center; gap: .6rem; font-weight: 700; }
        .mk-top b { font-family: var(--font-display); font-size: 1.4rem; font-variant-numeric: tabular-nums; }
        .mk-dots { letter-spacing: .15rem; color: var(--color-peach); }
        .mk-bar { flex: 1; height: .8rem; overflow: hidden; border: 2px solid var(--color-paper); border-radius: 999px; }
        .mk-bar i { display: block; height: 100%; background: var(--color-peach); transform-origin: 0 50%; transition: transform 1s linear; }
        .mk-bar.is-low i { background: var(--color-red); }
        .mk svg { display: block; width: 100%; height: auto; border: 3px solid var(--color-paper); border-radius: .8rem; touch-action: manipulation; cursor: pointer; }
        .mk-pics { position: relative; display: grid; gap: .7rem; padding-top: .45rem; }
        .mk-pics.is-wait svg { visibility: hidden; }
        .mk-pics.is-wait .mk-pic { border: 3px dashed var(--color-peach); border-radius: .8rem; }
        .mk-pics .hp-arc-go { position: absolute; inset: 50% auto auto 50%; transform: translate(-50%, -50%); white-space: nowrap; }
        .mk-pic { position: relative; }
        .mk-pic span { position: absolute; top: -.55rem; left: .6rem; border: 2px solid var(--color-paper); border-radius: 999px; background: var(--color-navy); padding: 0 .5rem; font-size: .72rem; font-weight: 700; line-height: 1.35; pointer-events: none; }
        .mk-ring { fill: none; stroke: var(--color-red); stroke-width: 2.4; animation: hp-arc-pop .3s ease-out; transform-box: fill-box; transform-origin: center; }
        .mk-ring.is-in { stroke: #fff; stroke-width: 1; animation: none; }
        .mk-ring.is-late { stroke-dasharray: 4 3; }
        .mk-miss { fill: none; stroke: var(--color-navy); stroke-width: 2; opacity: .8; }
        .mk-hit { fill: transparent; outline: none; }
        .mk-hit:focus-visible { stroke: var(--color-red); stroke-width: 1.5; stroke-dasharray: 2 2; }
        .mk-say { min-height: 1.5rem; text-align: center; color: var(--color-peach-light); }
        /* a wide screen: the two pictures side by side, so the second is never under the fold while the clock runs */
        @media (min-width: 768px) { .mk { width: 100%; } .mk-pics { grid-template-columns: 1fr 1fr; gap: .6rem; } }
        @media (prefers-reduced-motion: reduce) { .mk-ring { animation: none; } .mk-bar i { transition: none; } }
    `);

    const sv = (tag, attrs) => el(tag, { svg: true, ...attrs });
    const pics = [0, 1].map((second) => {
        const flipped = second && mirror;
        const svg = sv('svg', { viewBox: '0 0 200 130', role: 'group', 'aria-label': t('ছবি ' + digits(second + 1), 'Picture ' + (second + 1)) + (flipped ? t(' (আয়নায়)', ' (in a mirror)') : '') });
        const wrap = sv('g', { html: paint(second), transform: flipped ? 'translate(200 0) scale(-1 1)' : null });
        svg.append(wrap);
        // for the keyboard: every part of the second picture can be reached and "tapped"
        if (second) items.forEach((it, i) => wrap.append(sv('circle', { class: 'mk-hit', cx: it.x, cy: it.y, r: SIZE[it.k] * BIG, tabindex: '0', role: 'button', 'aria-label': NAME[it.k] + ' ' + digits(i + 1), 'data-i': i })));
        return { svg, wrap, flipped };
    });
    const dots = el('span', { class: 'mk-dots' }), bar = el('i'), barBox = el('div', { class: 'mk-bar', 'aria-hidden': 'true' }, [bar]), leftB = el('b');
    const box = el('div', { class: 'mk-pics is-wait' }, pics.map((p, i) => el('div', { class: 'mk-pic' }, [p.svg, el('span', { text: t('ছবি ' + digits(i + 1), 'Picture ' + (i + 1)) + (p.flipped ? t(' · আয়নায়', ' · in a mirror') : ''), 'aria-hidden': 'true' })])));
    const say = el('p', { class: 'mk-say', 'aria-live': 'polite', text: t(PLACE + ': দুটো ছবিতে ' + digits(K) + 'টা অমিল, সময় ' + digits(time) + ' সেকেন্ড।', PLACE + ': the pictures differ in ' + K + ' places; you have ' + time + ' seconds.') + (mirror ? t(' দ্বিতীয় ছবিটা আয়নায় উল্টো!', ' The second picture is in a mirror!') : '') });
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
    const spot = (i) => { const a = items[i], b = changed.get(i); return [(a.x + b.x) / 2, a.y, Math.max(HIT, SIZE[a.k] * BIG * Math.max(a.s, b.s) + 3 + Math.abs(a.x - b.x) / 2)]; };
    const ring = (i, late) => pics.forEach((p) => {
        const [x, y, r] = spot(i);
        p.wrap.append(sv('circle', { class: 'mk-ring' + (late ? ' is-late' : ''), cx: x, cy: y, r }), sv('circle', { class: 'mk-ring is-in', cx: x, cy: y, r: r - 1.7 }));
    });
    const tick = (n) => { left = n; show(); };
    const go = el('button', { type: 'button', class: 'hp-arc-go', text: t('ছবি দেখান', 'Show the pictures'), onclick: () => { if (clock || over) return; box.classList.remove('is-wait'); go.remove(); ctx.start(); ctx.sound('tap'); clock = ctx.timer(time, tick, () => end(false)); pics[1].svg.querySelector('.mk-hit')?.focus({ preventScroll: true }); } });
    box.append(go);

    /* a tap at (x, y) of the scene: which difference is it, if any? The nearest one within a thumb's reach. */
    const near = (x, y) => picked.filter((j) => !found.has(j)).map((j) => { const [sx, sy, r] = spot(j); return [Math.hypot(sx - x, sy - y) - r, j]; }).filter(([d]) => d <= 0).sort((a, b) => a[0] - b[0])[0]?.[1];
    function hit(x, y, p, only) {
        if (over || !clock || (only !== undefined && found.has(only))) return;
        const i = only === undefined ? near(x, y) : picked.includes(only) ? only : undefined;
        if (i === undefined) {
            // on a thing that has not changed: three seconds. On a found one, or on empty ground: nothing.
            const onThing = only !== undefined || items.some((it, j) => !picked.includes(j) && Math.hypot(it.x - x, it.y - y) <= SIZE[it.k] * BIG);
            if (!onThing) { if (!picked.some((j) => found.has(j) && Math.hypot(spot(j)[0] - x, spot(j)[1] - y) <= spot(j)[2])) say.textContent = t('ওখানে কিছু বদলায়নি; ফাঁকা জায়গায় টোকার দাম লাগে না।', 'Nothing changed there; a tap on empty ground costs nothing.'); return; }
            wrong++; ctx.sound('bad'); ctx.haptic(30);
            const miss = sv('path', { class: 'mk-miss', d: `M${x - 4} ${y - 4}l8 8M${x + 4} ${y - 4}l-8 8` });
            p.wrap.append(miss); ctx.later(() => miss.remove(), 600);
            if (clock) { const now = clock.left() - 3; clock.stop(); clock = null; if (now <= 0) { tick(0); end(false); return; } clock = ctx.timer(now, tick, () => end(false)); }
            say.textContent = t('ওই জিনিসটা দুই ছবিতে একই: ৩ সেকেন্ড গেল।', 'That thing is the same in both: 3 seconds lost.');
            return;
        }
        found.add(i); ring(i);
        ctx.sound('good'); ctx.haptic(15);
        const rest = K - found.size;
        say.textContent = rest ? t('ঠিক! ' + NAME[items[i].k] + '। আর ' + digits(rest) + 'টা।', 'Yes! The ' + NAME[items[i].k] + '. ' + rest + ' to go.') : '';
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
            text: won ? t(PLACE + ': ' + digits(K) + 'টা অমিল, হাতে ছিল ' + digits(spare) + ' সেকেন্ড, ভুল টোকা ' + digits(wrong) + 'টা।', PLACE + ': ' + K + ' differences, ' + spare + ' seconds to spare, ' + wrong + ' wrong taps.') + (!wrong && spare < time / 2 ? t(' অর্ধেক সময়ে পারলে তিন তারা!', ' In half the time it is three stars!') : '')
                : t(digits(K) + 'টার মধ্যে ' + digits(found.size) + 'টা পেয়েছিলেন' + (K - found.size === 1 ? ': মাত্র একটা বাকি ছিল!' : '।') + ' বাকিগুলো ছবিতে দাগ দেওয়া আছে।', 'You found ' + found.size + ' of ' + K + (K - found.size === 1 ? ': just one was left!' : '.') + ' The rest are ringed on the pictures.'),
            share: won ? t(digits(K) + 'টা অমিল খুঁজে পেলাম, হাতে ' + digits(spare) + ' সেকেন্ড রেখে 🔍', 'Found all ' + K + ' differences with ' + spare + ' seconds to spare 🔍') : t(digits(K) + 'টার মধ্যে ' + digits(found.size) + 'টা অমিল পেয়েছি', found.size + ' of ' + K + ' differences found'),
        }), won ? 700 : 1600);
    }

    pics.forEach((p) => {
        ctx.on(p.svg, 'click', (e) => { const r = p.svg.getBoundingClientRect(), x = (e.clientX - r.left) / r.width * 200; hit(p.flipped ? 200 - x : x, (e.clientY - r.top) / r.height * 130, p); });
        ctx.on(p.svg, 'keydown', (e) => { const i = e.target.dataset?.i; if (i !== undefined && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); e.stopPropagation(); hit(items[i].x, items[i].y, p, +i); } });
    });
    show();
    if (ctx.test) stage.hp = { items, picked, spot, found: () => [...found], mirror };
    return { redraw: show };
};

hpArcade.mount('mil-khojo', { init: (stage, ctx) => play(stage, ctx, false), short: (stage, ctx) => play(stage, ctx, true), SCENES, scene, differ, LV, SIZE, BIG, HIT });
