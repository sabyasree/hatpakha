/* D496: রঙের ধারা (Pattern Line): a line (or a three-by-three table) of tiles that follows a rule, one tile hidden;
   pick the hidden tile from four. A tile is a shape (বৃত্ত, বর্গ, ত্রিভুজ, তারা) in a colour (লাল, নীল, সোনালি, সাদা),
   one to three of them, and a triangle may be turned. Every colour also carries its own mark (plain, a dot, a bar,
   a ring), so nothing is told by hue alone. Three mistakes end the run; new kinds of rule join as it goes on.
   make() builds a question from a rule; fits() is a separate check that tries EVERY possible tile in the hidden
   place and passes the question only when exactly one of them leaves the line regular, and that one is among the
   four choices once (tests/Feature/ArcadeNewTest.php, 200 seeds a level). No outside facts: all made here.
   Keys: 1-4 choose. */

const SHAPES = [['বৃত্ত', 'circle'], ['বর্গ', 'square'], ['ত্রিভুজ', 'triangle'], ['তারা', 'star']];
const COLOURS = [['লাল', 'red', 'var(--color-red)'], ['নীল', 'blue', 'var(--color-sky-light)'], ['সোনালি', 'gold', 'var(--color-peach)'], ['সাদা', 'white', 'var(--color-paper)']];
const TRI = 2;
const tile = (s, c, n = 1, r = 0) => ({ s, c, n, r: s === TRI ? ((r % 4) + 4) % 4 : 0 });
const key = (x) => '' + x.s + x.c + x.n + x.r;
const ATTRS = ['s', 'c', 'n', 'r'];
const EVERY = [];
for (let s = 0; s < 4; s++) for (let c = 0; c < 4; c++) for (let n = 1; n <= 3; n++) for (let r = 0; r < (s === TRI ? 4 : 1); r++) EVERY.push(tile(s, c, n, r));

/* ---- what "regular" means, for the check ------------------------------------------------------------------------ */
/* a line of values: it repeats with a unit seen at least twice, or (turns only) it moves by the same step every time */
const periodic = (v) => { for (let p = 1; p * 2 < v.length; p++) if (v.every((x, i) => i < p || x === v[i - p])) return true; return false; };
const stepping = (v) => { const d = (v[1] - v[0] + 4) % 4; return d !== 0 && v.every((x, i) => !i || (x - v[i - 1] + 4) % 4 === d); };
const lineOk = (seq) => ATTRS.every((a) => { const v = seq.map((x) => x[a]); return periodic(v) || (a === 'r' && seq.every((x) => x.s === TRI) && stepping(v)); });
/* a 3×3 table of values: the same along every row, or along every column, or the same three values once each in every row and column */
const tableOk = (seq) => ATTRS.every((a) => {
    const v = seq.map((x) => x[a]), row = (r) => [v[r * 3], v[r * 3 + 1], v[r * 3 + 2]], col = (c) => [v[c], v[c + 3], v[c + 6]];
    const same = (l) => l[0] === l[1] && l[1] === l[2], diff = (l) => new Set(l).size === 3;
    return [0, 1, 2].every((k) => same(row(k))) || [0, 1, 2].every((k) => same(col(k))) || (new Set(v).size === 3 && [0, 1, 2].every((k) => diff(row(k)) && diff(col(k))));
});
const fills = (q) => EVERY.filter((x) => { const seq = q.seq.map((y, i) => (i === q.hide ? x : y)); return q.table ? tableOk(seq) : lineOk(seq); });
const fits = (q) => {
    if (!q || !q.seq || q.choices.length !== 4 || new Set(q.choices.map(key)).size !== 4) return false;
    if (q.table ? q.seq.length !== 9 : q.seq.length < 6 || q.seq.length > 7) return false;
    const ok = fills(q);
    return ok.length === 1 && key(ok[0]) === key(q.seq[q.hide]) && q.choices.filter((c) => key(c) === key(ok[0])).length === 1;
};

/* ---- the rules -------------------------------------------------------------------------------------------------- */
const some = (rnd, n, k) => rnd.shuffle([...Array(n).keys()]).slice(0, k);
const cyc = (list, i) => list[i % list.length];
const RULES = {
    /* one unit of two or three tiles comes back again and again: AB, ABC, AAB, ABB */
    unit: (rnd, lv) => {
        const shape = rnd.pick(['AB', 'ABC', 'AAB', 'ABB'].slice(0, lv ? 4 : 1)), s = some(rnd, 4, 3), c = some(rnd, 4, 3);
        const t = { A: tile(s[0], c[0]), B: tile(s[1], c[1]), C: tile(s[2], c[2]) };
        return { n: shape.length * 2 + (shape.length === 2 ? 2 : 1), at: (i) => t[shape[i % shape.length]], say: ['একই ' + shape.length + 'টা টালি বারবার ফিরে আসে।', 'The same ' + shape.length + ' tiles come round again and again.'] };
    },
    /* shapes go round in twos, colours in threes (or the other way) */
    two: (rnd) => {
        const [ps, pc] = rnd.int(2) ? [2, 3] : [3, 2], s = some(rnd, 4, ps), c = some(rnd, 4, pc);
        return { n: 7, at: (i) => tile(cyc(s, i), cyc(c, i)), say: ['আকার ফেরে প্রতি ' + ps + ' ঘরে, রং প্রতি ' + pc + ' ঘরে।', 'The shape repeats every ' + ps + ' tiles, the colour every ' + pc + '.'] };
    },
    /* one, two, three of a thing, then one again; the colour goes its own way */
    grow: (rnd) => {
        const s = rnd.int(4), c = some(rnd, 4, 1 + rnd.int(2)), up = rnd.int(2) ? [1, 2, 3] : [3, 2, 1];
        return { n: 7, at: (i) => tile(s, cyc(c, i), cyc(up, i)), say: up[0] === 1 ? ['সংখ্যা বাড়ে: ১, ২, ৩, তারপর আবার ১।', 'The count grows: 1, 2, 3, then 1 again.'] : ['সংখ্যা কমে: ৩, ২, ১, তারপর আবার ৩।', 'The count falls: 3, 2, 1, then 3 again.'] };
    },
    /* a triangle that turns a quarter at every step */
    turn: (rnd, lv) => {
        const d = rnd.int(2) ? 1 : 3, r0 = rnd.int(4), c = some(rnd, 4, lv > 1 ? 2 + rnd.int(2) : 1 + rnd.int(2));
        return { n: c.length === 3 ? 7 : 6, at: (i) => tile(TRI, cyc(c, i), 1, r0 + d * i), say: ['ত্রিভুজটা প্রতি ঘরে সিকি পাক ঘোরে।', 'The triangle makes a quarter turn at every step.'] };
    },
    /* three things change at once, each at its own pace */
    three: (rnd) => {
        const s = some(rnd, 4, 2), c = some(rnd, 4, 3), n = rnd.shuffle([1, 2, 3]);
        const flip = rnd.int(2);
        return { n: 7, at: (i) => tile(cyc(flip ? c : s, i), cyc(flip ? s : c, i), cyc(n, i + 1)), say: ['আকার, রং আর সংখ্যা: তিনটেই নিজের তালে ফেরে।', 'Shape, colour and count each repeat at their own pace.'] };
    },
    /* a table: along a row, along a column, or "each once in every row and column" */
    table: (rnd) => {
        for (;;) {
            const modes = ATTRS.slice(0, 3).map(() => rnd.pick(['row', 'col', 'mix', 'mix', 'flat']));
            if (modes.filter((m) => m !== 'flat').length < 2 || !modes.includes('mix')) continue;
            const vals = [some(rnd, 4, 3), some(rnd, 4, 3), rnd.shuffle([1, 2, 3])], k = modes.map(() => 1 + rnd.int(2));
            const v = (a, r, c) => vals[a][modes[a] === 'row' ? r : modes[a] === 'col' ? c : modes[a] === 'mix' ? (r + k[a] * c) % 3 : 0];
            return { n: 9, table: true, at: (i) => tile(v(0, (i / 3) | 0, i % 3), v(1, (i / 3) | 0, i % 3), v(2, (i / 3) | 0, i % 3)), say: ['সারি ধরে আর কলাম ধরে দেখুন: যেটা বদলায়, তিন ঘরে তিন রকম।', 'Read along the rows and down the columns: what changes is different in all three places.'] };
        }
    },
};
/* which rules a level may ask at question i (0…), and where the hidden tile may be */
const MENU = {
    // D500: easy takes its kinds by turns (it was "the same tiles come round" seven times in twelve)
    sohoj: (i) => (i < 2 ? ['unit'] : i < 7 ? [['two'], ['unit'], ['grow']][(i - 2) % 3] : [['turn'], ['two'], ['grow'], ['unit']][(i - 7) % 4]),
    majhari: (i) => (i < 4 ? ['unit', 'two', 'grow'] : i < 8 ? ['two', 'grow', 'turn'] : ['two', 'turn', 'three', 'table']),
    kothin: (i) => (i < 5 ? ['two', 'turn', 'three', 'table'] : ['three', 'turn', 'table', 'table']),
};
const LV = { sohoj: 0, majhari: 1, kothin: 2 };
/* question number i (0…): { kind, table, seq: [tile…], hide, choices: [tile…], say: [bn, en] } */
const make = (rnd, level, i) => {
    const lv = LV[level] ?? 0;
    for (let guard = 0; guard < 400; guard++) {
        const kind = rnd.pick(MENU[level in MENU ? level : 'sohoj'](i));
        const rule = RULES[kind](rnd, lv === 0 && i < 3 ? 0 : lv || 1);
        const seq = [...Array(rule.n).keys()].map(rule.at);
        // easy: always the last tile; medium: the last, or (later) any; hard: anywhere
        const hide = lv === 0 || (lv === 1 && (i < 4 || rule.table)) ? rule.n - 1 : rnd.int(rule.n);
        const ans = seq[hide], seen = new Set([key(ans)]), wrong = [];
        // near misses first: one thing changed; then tiles of the line itself
        const near = rnd.shuffle([
            tile(ans.s, (ans.c + 1 + rnd.int(3)) % 4, ans.n, ans.r), tile((ans.s + 1 + rnd.int(3)) % 4, ans.c, ans.n, ans.r),
            ...(kind === 'grow' || kind === 'three' || rule.table ? [tile(ans.s, ans.c, (ans.n % 3) + 1, ans.r)] : []),
            ...(ans.s === TRI ? [tile(ans.s, ans.c, ans.n, ans.r + 1), tile(ans.s, ans.c, ans.n, ans.r + 2)] : []),
        ]);
        for (const x of [...near, ...rnd.shuffle(seq)]) if (wrong.length < 3 && !seen.has(key(x))) { seen.add(key(x)); wrong.push(x); }
        if (wrong.length < 3) continue;
        const q = { kind, table: Boolean(rule.table), seq, hide, choices: rnd.shuffle([ans, ...wrong]), say: rule.say };
        if (fits(q)) return q;
    }
    return null;
};

/* ---- drawing ---------------------------------------------------------------------------------------------------- */
const INK = 'var(--color-navy)';
const BODY = ['<circle r="8.6"/>', '<rect x="-7.8" y="-7.8" width="15.6" height="15.6" rx="1.6"/>', '<path d="M0-9.4 9.6 7.4H-9.6Z"/>', '<path d="M0-10 2.8-3.4 9.6-3 4.3 1.6 6 8.4 0 4.6-6 8.4-4.3 1.6-9.6-3-2.8-3.4Z"/>'];
const MARK = ['', '<circle r="2.3" fill="' + INK + '" stroke="none"/>', '<path d="M-4 0H4" stroke="' + INK + '" stroke-width="2.4" stroke-linecap="round"/>', '<circle r="3.3" fill="none" stroke="' + INK + '" stroke-width="1.5"/>'];
const SPOTS = [[[0, 0, 1.2]], [[-6.6, 0, .66], [6.6, 0, .66]], [[0, -6.2, .6], [-6.6, 5.6, .6], [6.6, 5.6, .6]]];
const art = (x) => '<svg viewBox="-14 -14 28 28" aria-hidden="true" focusable="false">' + SPOTS[x.n - 1].map(([dx, dy, k]) => '<g transform="translate(' + dx + ' ' + dy + ') scale(' + k + ') rotate(' + x.r * 90 + ')" fill="' + COLOURS[x.c][2] + '" stroke="#fff" stroke-width="1.1" stroke-linejoin="round">'
    + BODY[x.s] + '<g transform="translate(0 ' + (x.s === TRI ? 1.6 : 0) + ')">' + MARK[x.c] + '</g></g>').join('') + '</svg>';
const TURNS = [['', ''], [', ডাইনে ঘোরানো', ', turned right'], [', উল্টো', ', upside down'], [', বাঁয়ে ঘোরানো', ', turned left']];

const play = (limit) => (stage, ctx) => {
    const { t, el, digits } = ctx;
    const level = ctx.level || 'sohoj', path = ctx.mode === 'path', brief = ctx.mode === 'short';
    const many = path ? 5 : limit;
    const secs = level === 'sohoj' ? 0 : level === 'majhari' ? 20 : 30;
    ctx.css(`
        .rd { display: grid; gap: .6rem; max-width: 27rem; margin-inline: auto; }
        .rd-top { display: flex; align-items: center; justify-content: space-between; font-weight: 800; }
        .rd-lives { letter-spacing: .2rem; color: var(--color-pink); font-size: 1.3rem; }
        .rd-bar { height: .6rem; overflow: hidden; border: 2px solid #fff; border-radius: 999px; }
        .rd-bar i { display: block; height: 100%; background: var(--color-red); transform-origin: left; }
        .rd-line { display: grid; gap: .3rem; grid-template-columns: repeat(var(--rd-n), minmax(0, 1fr)); padding: .5rem; border-radius: 1rem; background: var(--color-sky-night); }
        .rd-line.is-table { grid-template-columns: repeat(3, minmax(0, 4.6rem)); justify-content: center; gap: .45rem; }
        .rd-t { display: grid; place-items: center; aspect-ratio: 1; border-radius: .6rem; background: var(--color-navy); border: 2px solid transparent; }
        .rd-t svg, .rd-pick svg { display: block; width: 100%; height: auto; }
        .rd-t.is-q { border: 2px dashed var(--color-peach); color: var(--color-peach); font: 800 1.5rem var(--font-display); }
        .rd-t.is-in { border-style: solid; border-color: #fff; }
        .rd-q { text-align: center; font-weight: 700; color: var(--color-peach-light); min-height: 3rem; }
        .rd-pick { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .5rem; }
        .rd-pick .hp-arc-k { min-width: 0; min-height: 64px; padding: .3rem; background: var(--color-navy); border-color: var(--color-peach-light); }
        .rd-pick .hp-arc-k svg { max-width: 3.6rem; margin-inline: auto; }
        .rd-pick .hp-arc-k[disabled] { opacity: .35; }
        .rd-pick .hp-arc-k.is-good { opacity: 1; border-color: #fff; background: var(--color-sky-night); box-shadow: 0 0 0 3px #fff; }
        .rd-pick .hp-arc-k.is-bad { opacity: 1; border-style: dashed; border-color: var(--color-pink); }
    `);
    // the daily-free run is the player's own chance; a stage of the পথ and the mix's round are the same for everyone
    const rnd = path || brief ? ctx.rng() : ctx.random();
    const from = path ? Math.min(12, Math.floor((ctx.stage - 1) / 4)) : 0;
    const hit = ctx.milestones([50, 100, 200, 400, 800]);
    let i = 0, q = null, lives = 3, score = 0, right = 0, over = false, locked = false, due = 0, t0 = 0;
    const livesEl = el('span', { class: 'rd-lives' });
    const count = el('span');
    const fill = el('i');
    const bar = el('div', { class: 'rd-bar', 'aria-hidden': 'true', hidden: !secs }, [fill]);
    const line = el('div', { class: 'rd-line' });
    const msg = el('p', { class: 'rd-q', 'aria-live': 'polite' });
    const pick = el('div', { class: 'rd-pick', role: 'group', 'aria-label': t('ফাঁকা ঘরের টালি বাছুন', 'Choose the tile for the empty place') });
    stage.append(el('div', { class: 'rd' }, [el('div', { class: 'rd-top' }, [count, livesEl]), bar, line, msg, pick]));

    const name = (x) => t((x.n > 1 ? digits(x.n) + 'টে ' : '') + COLOURS[x.c][0] + ' ' + SHAPES[x.s][0] + TURNS[x.r][0], (x.n > 1 ? x.n + ' ' : '') + COLOURS[x.c][1] + ' ' + SHAPES[x.s][1] + (x.n > 1 ? 's' : '') + TURNS[x.r][1]);
    const hearts = () => { livesEl.textContent = '♥'.repeat(lives) + '♡'.repeat(3 - lives); livesEl.setAttribute('aria-label', t('বাকি সুযোগ ' + digits(lives), lives + ' lives left')); };
    function draw(shown) {
        hearts();
        count.textContent = t('ধারা ' + digits(i + 1), 'Pattern ' + (i + 1)) + (many ? ' / ' + digits(many) : '');
        line.className = 'rd-line' + (q.table ? ' is-table' : '');
        line.style.setProperty('--rd-n', q.seq.length);
        line.setAttribute('role', 'list');
        line.replaceChildren(...q.seq.map((x, k) => (k === q.hide && !shown
            ? el('div', { class: 'rd-t is-q', role: 'listitem', 'aria-label': t('ফাঁকা ঘর', 'the empty place'), text: '?' })
            : el('div', { class: 'rd-t' + (k === q.hide ? ' is-in' : ''), role: 'listitem', 'aria-label': name(x), html: art(x) }))));
        ctx.score(score);
    }
    function ask() {
        q = make(rnd, level, from + i);
        locked = false;
        draw(false);
        msg.textContent = q.table ? t('ছকের ফাঁকা ঘরে কোনটা বসবে?', 'Which tile belongs in the empty place of the table?') : i ? t('ফাঁকা ঘরে কোনটা বসবে?', 'Which tile belongs in the empty place?') : t('টালিগুলো একটা নিয়মে সাজানো। ফাঁকা ঘরে কোনটা বসবে?', 'The tiles follow a rule. Which one belongs in the empty place?');
        if (!path && !brief) {
            if (from + i === 2 && level === 'sohoj') ctx.toast(t('এবার আকার আর রং আলাদা তালে!', 'Now shape and colour keep their own time!'));
            if (from + i === 4 && level === 'sohoj') ctx.toast(t('এবার গোনার ধারা!', 'A counting pattern now!'));
            if (from + i === 7 && level === 'sohoj') ctx.toast(t('এবার ঘুরন্ত ত্রিভুজও আসবে!', 'Turning triangles join in!'));
            if (from + i === 4 && level === 'majhari') ctx.toast(t('এবার ঘুরন্ত ত্রিভুজ, আর ফাঁকা ঘর যেখানে খুশি!', 'Turning triangles now, and the gap can be anywhere!'));
            if (from + i === 8 && level === 'majhari') ctx.toast(t('এবার ছকও আসবে!', 'Tables join in!'));
            if (from + i === 5 && level === 'kothin') ctx.toast(t('এবার ছক বেশি!', 'More tables now!'));
        }
        pick.replaceChildren(...q.choices.map((c, k) => el('button', { type: 'button', class: 'hp-arc-k', 'aria-label': name(c), html: art(c), onclick: () => answer(k) })));
        if (secs && i > 0) {
            t0 = Date.now();
            fill.style.transition = 'none'; fill.style.transform = 'scaleX(1)'; void fill.offsetWidth;
            fill.style.transition = 'transform ' + secs + 's linear'; fill.style.transform = 'scaleX(0)';
            clearTimeout(due); due = ctx.later(() => answer(-1), secs * 1000);
        }
    }
    function answer(k) {
        if (over || locked || !q) return;
        ctx.start();
        locked = true;
        clearTimeout(due);
        const w = getComputedStyle(fill).transform; fill.style.transition = 'none'; fill.style.transform = w;
        const want = key(q.seq[q.hide]), ok = k >= 0 && key(q.choices[k]) === want;
        [...pick.children].forEach((b, j) => { b.disabled = true; if (key(q.choices[j]) === want) b.classList.add('is-good'); else if (j === k) b.classList.add('is-bad'); });
        draw(true);
        // D500: the numbers in a Bengali line are Bengali digits (or Latin, as the player's switch says), never "2টা"
        const why = t(q.say[0].replace(/[০-৯]/g, (c) => '০১২৩৪৫৬৭৮৯'.indexOf(c)).replace(/\d+/g, (m) => digits(m)), q.say[1]);
        if (ok) {
            const fast = secs && t0 ? Math.max(0, Math.round(5 * (1 - (Date.now() - t0) / (secs * 1000)))) : 0;
            score += 10 + fast; right++;
            ctx.sound('good'); ctx.haptic(12);
            msg.textContent = t('ঠিক! ', 'Right! ') + why + (fast ? t(' · চটপট +' + digits(fast), ' · quick +' + fast) : '');
            if (!path && !brief) hit(score);
        } else {
            lives--;
            hearts();
            ctx.sound('bad'); ctx.haptic(40);
            msg.textContent = (k < 0 ? t('সময় শেষ। ', 'Out of time. ') : t('ওটা নয়। ', 'Not that one. ')) + t('ঠিক টালি: ' + name(q.seq[q.hide]) + '। ', 'The right tile: ' + name(q.seq[q.hide]) + '. ') + why;
        }
        ctx.announce(msg.textContent);
        ctx.score(score);
        i++;
        if (lives <= 0 || (many && i >= many)) { over = true; ctx.later(end, ok ? 900 : 2600); return; }
        ctx.later(ask, ok ? 1200 : 3000);
    }
    function end() {
        if (brief) return ctx.finish({ score: Math.round(right / many * 100), won: right > 0 });
        if (path) {
            const slips = 3 - lives, won = lives > 0;
            return ctx.finish({ score, won, stars: won ? 3 - slips : 0, detail: { right, asked: i },
                title: won ? (slips ? t('ধাপ পার!', 'Stage cleared!') : t('একটাও ভুল নয়!', 'Not one mistake!')) : t('এ বার হল না', 'Not this time'),
                text: won ? (slips ? t(digits(slips) + 'টা ভুল। ভুল ছাড়া পার হলে তিন তারা।', slips + ' wrong. Clear it without a mistake for three stars.') : t('পাঁচে পাঁচ: তিন তারা।', 'Five out of five: three stars.')) : t('তিনটে ভুল হয়ে গেল। আবার চেষ্টা করুন।', 'Three mistakes. Try the stage again.') });
        }
        const marks = [50, 120, 250], stars = marks.filter((m) => score >= m).length, need = stars < 3 ? marks[stars] - score : 0;
        ctx.finish({
            score, won: right > 0, stars, detail: { right, asked: i },
            title: right ? t(digits(right) + 'টা ধারা ধরেছেন', right + ' patterns found') : t('এ বার হল না', 'Not this time'),
            text: need ? t('আর ' + digits(need) + ' পয়েন্টে ' + (stars ? 'পরের' : 'প্রথম') + ' তারা।', need + ' more points for ' + (stars ? 'the next' : 'the first') + ' star.') : t('তিন তারার দৌড়!', 'A three-star run!'),
            share: t(digits(right) + 'টা রঙের ধারা ধরলাম ●▲', 'I found ' + right + ' patterns ●▲'),
            card: right ? t(digits(right) + 'টা ধারা', right + ' patterns') : null,
        });
    }
    const press = (n) => () => answer(n - 1);
    ctx.keys({ 1: press(1), 2: press(2), 3: press(3), 4: press(4), '১': press(1), '২': press(2), '৩': press(3), '৪': press(4) });
    ask();
    return { redraw: () => { draw(locked); pick.querySelectorAll('button').forEach((b, j) => b.setAttribute('aria-label', name(q.choices[j]))); } };
};

hpArcade.mount('ronger-dhara', { init: play(0), short: play(8), make, fits, fills, EVERY });
