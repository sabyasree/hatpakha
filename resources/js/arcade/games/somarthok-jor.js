/* D494: সমার্থক-জোড় (Synonym Pairs): a board of words; tap the two that mean the same and the pair goes.
   Endless, against a clock that a cleared board winds back a little. No levels: the run itself climbs from everyday
   pairs through school-book words to literary ones, the board grows from three pairs to six, and from the fifth
   board one word stands alone with no partner. Pairs: the day's slice of the checked synonym list
   (database/arcade/somarthok-jor.php), each with its family number; two pairs of one family never share a board. */

const play = (stage, ctx, short) => {
    const { t, el, digits } = ctx;
    const d = ctx.data || {};
    const rnd = ctx.random();
    const bags = { s: ctx.bag('s', (d.s || []).length), m: ctx.bag('m', (d.m || []).length), k: ctx.bag('k', (d.k || []).length) };
    const hit = ctx.milestones([100, 250, 500, 1000, 2000]);
    const FULL = short ? 45 : 60;
    // board by board: which groups its pairs come from (everyday, school-book, literary), and whether a lone word stands by
    const PLAN = [['s', 's', 's'], ['s', 's', 'm', 'm'], ['s', 'm', 'm', 'm', 'm'], ['m', 'm', 'm', 'k', 'k'], ['m', 'm', 'm', 'k', 'k', 'k'], ['m', 'm', 'k', 'k', 'k', 'k']];

    ctx.css(`
        .sj { display: grid; gap: .6rem; }
        .sj-top { display: flex; align-items: center; gap: .6rem; font-weight: 800; }
        .sj-clock { position: relative; flex: 1; height: .9rem; overflow: hidden; border: 2px solid #fff; border-radius: 999px; background: var(--color-navy); }
        .sj-clock i { position: absolute; inset: 0; transform-origin: left; background: var(--color-peach); }
        .sj-clock.is-low i { background: var(--color-red); }
        .sj-secs { min-width: 2rem; text-align: end; font-variant-numeric: tabular-nums; }
        .sj-no { color: var(--color-peach); white-space: nowrap; }
        .sj-msg { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach-light); }
        .sj-board { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; }
        .sj-board .hp-arc-k { min-width: 0; min-height: 3.5rem; padding: .1rem .3rem; font-size: 1.3rem; overflow-wrap: anywhere; transition: transform .12s, opacity .25s; }
        .sj-board .hp-arc-k.is-wide { font-size: 1.05rem; }
        .sj-board .hp-arc-k[aria-pressed="true"] { transform: scale(1.04); }
        .sj-board .hp-arc-k.is-gone { opacity: 0; transform: scale(.6); pointer-events: none; }
        .sj-board .hp-arc-k.is-pair { border-color: #fff; background: var(--color-sky-light); }
        .sj-board .hp-arc-k.is-alone { border-style: dashed; background: var(--color-peach); }
        .sj-last { min-height: 1.5rem; text-align: center; color: var(--color-peach-light); }
        .sj-last b { font-family: var(--font-serif); color: #fff; }
        .sj-rest { display: grid; gap: .2rem; text-align: center; }
        .sj-rest li b { font-family: var(--font-serif); font-size: 1.1rem; }
    `);

    let left = FULL, score = 0, pairs = 0, boards = 0, run = 0, bestRun = 0, slips = 0, over = false, started = false, busy = false;
    let tiles = [], first = null;
    const met = new Set(), MARKS = [10, 22, 36];

    const bar = el('i');
    const clock = el('div', { class: 'sj-clock', role: 'img' }, [bar]);
    const secs = el('span', { class: 'sj-secs' });
    const no = el('span', { class: 'sj-no' });
    const msg = el('p', { class: 'sj-msg', 'aria-live': 'polite' });
    const board = el('div', { class: 'sj-board', role: 'group', 'aria-label': t('শব্দ', 'Words') });
    const last = el('div', { class: 'sj-last' });
    stage.append(el('div', { class: 'sj' }, [el('div', { class: 'sj-top' }, [no, clock, secs]), msg, board, last]));

    const hud = () => {
        bar.style.transform = 'scaleX(' + Math.max(0, Math.min(1, left / FULL)) + ')';
        clock.classList.toggle('is-low', left <= 10);
        secs.textContent = digits(Math.max(0, Math.ceil(left)));
        no.textContent = t('ছক ' + digits(boards + 1), 'Board ' + (boards + 1));
    };
    function deal() {
        const plan = PLAN[Math.min(boards, PLAN.length - 1)], seen = new Set(), chosen = [];
        // a family of words comes once in a run (D496: পায়রা came back in another pair two boards later); only when the
        // day's part runs dry may one return
        const draw1 = (g) => {
            const list = d[g] && d[g].length ? d[g] : d.m || d.s;
            const bag = d[g] && d[g].length ? bags[g] : bags.m;
            let spare = null;
            for (let i = 0; i < 24; i++) { const p = list[bag()]; if (!p || seen.has(p[2])) continue; if (!met.has(p[2])) { seen.add(p[2]); met.add(p[2]); return p; } spare = spare || p; }
            if (spare) { seen.add(spare[2]); return spare; }
            return null;
        };
        plan.forEach((g) => { const p = draw1(g); if (p) chosen.push(p); });
        const lone = boards >= 4 ? draw1('m') : null;         // from the fifth board: a word whose partner is not here
        tiles = rnd.shuffle([...chosen.flatMap((p, i) => [{ w: p[0], pair: i }, { w: p[1], pair: i }]), ...(lone ? [{ w: lone[rnd.int(2)], pair: -1 }] : [])]);
        first = null; slips = 0; busy = false;
        msg.textContent = boards === 0 ? t('একই মানের দুটো শব্দে পরপর টোকা দিন', 'Tap two words that mean the same') : boards === 1 ? t('এবার বইয়ের ভাষার শব্দও আছে', 'School-book words join in') : boards === 3 ? t('এবার কবিতার ভাষার শব্দ', 'Now literary words') : boards === 4 ? t('একটা শব্দ একা: তার জোড়া নেই', 'One word stands alone: it has no partner') : '';
        draw(true);
        hud();
    }
    function draw(fresh) {
        board.replaceChildren(...tiles.map((x, i) => el('button', {
            type: 'button', text: x.w, disabled: over || x.gone, 'aria-pressed': String(first === i), onclick: () => tap(i),
            class: 'hp-arc-k' + (ctx.clusters(x.w).length > 5 ? ' is-wide' : '') + (x.gone ? ' is-gone' : '') + (x.show ? ' ' + x.show : '') + (fresh && !ctx.reduced ? ' hp-arc-pop' : ''),
        })));
    }
    function tap(i) {
        const x = tiles[i];
        if (over || busy || !x || x.gone) return;
        if (!started) { started = true; ctx.start(); }
        if (first === null) { first = i; ctx.sound('tap'); ctx.haptic(6); return draw(); }
        if (first === i) { first = null; return draw(); }
        const a = tiles[first];
        if (a.pair === x.pair && x.pair >= 0) {
            run++; bestRun = Math.max(bestRun, run); pairs++;
            let gain = 10 + Math.min(10, (run - 1) * 2);
            a.gone = x.gone = true; first = null;
            const restPairs = tiles.some((y) => !y.gone && y.pair >= 0);
            if (!restPairs) { gain += slips ? 20 : 40; }
            score += gain;
            ctx.score(score); hit(score);
            ctx.sound(restPairs ? 'good' : 'win'); ctx.haptic(restPairs ? 12 : [15, 30, 15]);
            ctx.announce(a.w + ' = ' + x.w);
            last.replaceChildren('✓ ', el('b', { text: a.w + ' = ' + x.w }), ' · +' + digits(gain));
            if (MARKS.includes(pairs)) ctx.toast('★'.repeat(MARKS.indexOf(pairs) + 1) + ' ' + t(digits(pairs) + ' জোড়া!', pairs + ' pairs!'), 'is-good');
            draw();
            if (!restPairs) {
                const add = short ? 0 : boards < 2 ? 5 : boards < 5 ? 4 : 3;      // the clock bites from the third board, not the sixth
                left = Math.min(FULL, left + add); boards++; busy = true;
                if (add) msg.textContent = t((slips ? 'ছক মিলেছে' : 'নিখুঁত ছক') + ': +' + digits(add) + ' সেকেন্ড', (slips ? 'Board cleared' : 'A clean board') + ': +' + add + ' s');
                hud();
                ctx.later(deal, 520);
            }
            return;
        }
        run = 0; slips++; left -= 2; first = null;
        ctx.sound('bad'); ctx.haptic(35);
        msg.textContent = a.pair === -1 || x.pair === -1 ? t('ওই শব্দটা একা: −' + digits(2) + ' সেকেন্ড', 'That word stands alone: −2 s') : t('এ দুটোর মানে এক নয়: −' + digits(2) + ' সেকেন্ড', 'Not the same meaning: −2 s');
        board.classList.remove('hp-arc-shake'); void board.offsetWidth; board.classList.add('hp-arc-shake');
        draw(); hud();
    }
    function end() {
        if (over) return;
        over = true; left = 0; hud();
        // the pairs still on the board, shown together: what the last board held
        const rest = new Map();
        tiles.forEach((x) => { if (!x.gone) { x.show = x.pair < 0 ? 'is-alone' : 'is-pair'; if (x.pair >= 0) rest.set(x.pair, [...(rest.get(x.pair) || []), x.w]); } });
        draw();
        msg.textContent = t('সময় শেষ', 'Time is up');
        last.replaceChildren(rest.size ? el('ul', { class: 'sj-rest', 'aria-label': t('বাকি জোড়া', 'The pairs left') }, [...rest.values()].map((p) => el('li', {}, [el('b', { text: p.join(' = ') })]))) : '');
        const stars = MARKS.filter((m) => pairs >= m).length, to = stars < 3 ? MARKS[stars] - pairs : 0;
        ctx.finish({
            score, won: pairs >= 10, stars, detail: { pairs, boards, run: bestRun },
            title: stars >= 3 ? t('শব্দের ভাণ্ডারী!', 'A treasury of words!') : pairs >= 10 ? t('বেশ মেলালেন!', 'Nicely matched!') : t('সময় শেষ', 'Time is up'),
            text: t(digits(pairs) + ' জোড়া মিলিয়েছেন, ' + digits(boards) + 'টা ছক · টানা সবচেয়ে বেশি ' + digits(bestRun), pairs + ' pairs, ' + boards + ' boards · best run ' + bestRun)
                + (to ? t(' · আর ' + digits(to) + ' জোড়ায় ' + (stars ? 'আর একটা' : 'প্রথম') + ' তারা', ' · ' + to + ' more pairs for the next star') : ''),
            share: t(digits(pairs) + ' জোড়া সমার্থক শব্দ মিলিয়েছি', pairs + ' synonym pairs matched'),
            card: t(digits(pairs) + ' জোড়া মিলিয়েছি', pairs + ' pairs matched'),
        });
    }

    ctx.loop((dt) => {
        if (!started || over) return;
        if (!busy) left -= dt;
        if (left <= 0) return end();
        hud();
    });
    ctx.keys({ Escape: () => { first = null; draw(); } });
    ctx.score(0);
    if (!(d.s || d.m || []).length) { msg.textContent = t('আজ শব্দ আনা গেল না। পাতাটা আবার খুলুন।', 'No words today. Please reload.'); return {}; }
    deal();
    return { redraw: () => { hud(); ctx.score(score); } };
};

hpArcade.mount('somarthok-jor', {
    init: (stage, ctx) => play(stage, ctx, false),
    short: (stage, ctx) => play(stage, ctx, true),
});
