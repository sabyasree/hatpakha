/* D494: এলোমেলো (Jumble Rush): the অক্ষর of a real word lie mixed up; tap them into order before the clock runs out.
   Endless: sixty seconds, and every right word gives a little time back (3 s, then 2, then 1), so a run lasts a
   minute or three. New things on the way: golden words from the 6th, a spare অক্ষর from the 11th, tiles that swap
   places by themselves from the 21st. The words are the day's slice from the server (database/arcade/elomelo.php):
   real words only, each with the other words its অক্ষর spell (all accepted) and a spare অক্ষর that opens none.
   An অক্ষর is a whole cluster (ctx.clusters, the splitter of WordGame::letters()): never cut. */

const play = (stage, ctx, short) => {
    const { t, el, digits } = ctx;
    const rows = ctx.data?.words || [];
    const rnd = ctx.random();
    const next = ctx.bag('w-' + ctx.level, rows.length);
    const hit = ctx.milestones([100, 250, 500, 1000, 2000]);
    const FULL = short ? 45 : 60;

    ctx.css(`
        .el { display: grid; gap: .7rem; }
        .el-top { display: flex; align-items: center; gap: .6rem; font-weight: 800; }
        .el-clock { position: relative; flex: 1; height: .9rem; overflow: hidden; border: 2px solid #fff; border-radius: 999px; background: var(--color-navy); }
        .el-clock i { position: absolute; inset: 0; transform-origin: left; background: var(--color-peach); }
        .el-clock.is-low i { background: var(--color-red); }
        .el-secs { min-width: 2.2rem; text-align: end; font-variant-numeric: tabular-nums; }
        .el-run { min-width: 3.2rem; color: var(--color-peach); }
        .el-tag { min-height: 1.6rem; text-align: center; font-weight: 700; color: var(--color-peach); }
        .el-slots, .el-tiles { display: flex; flex-wrap: wrap; justify-content: center; gap: .45rem; }
        .el-slots { min-height: 4.2rem; align-items: center; }
        .el-slot { display: flex; width: 3.6rem; height: 3.9rem; align-items: center; justify-content: center; border: 2px dashed var(--color-peach); border-radius: .9rem; background: none; font-family: var(--font-serif); font-size: 1.7rem; font-weight: 700; color: #fff; }
        .el-slot.is-full { border-style: solid; border-color: #fff; background: var(--color-sky-tint); color: var(--color-navy); }
        .el-slot.is-fixed { background: var(--color-peach); }
        .el-slots.is-gold .el-slot { border-color: var(--color-peach-deep); }
        .el-slots.is-gold .el-slot.is-full { background: var(--color-peach-deep); }
        .el-slots.is-right .el-slot { border-color: #fff; background: var(--color-red); color: #fff; }
        .el-tiles { min-height: 8.6rem; align-content: center; }
        .el-tiles .hp-arc-k { width: 3.9rem; height: 3.9rem; padding: 0; font-size: 1.7rem; transition: transform .12s; }
        .el-tiles .hp-arc-k:active { transform: scale(.92); }
        .el-tiles .hp-arc-k.is-used { visibility: hidden; }
        .el-acts { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; }
        .el-acts .hp-arc-k { min-height: 48px; }
        .el-last { min-height: 1.5rem; text-align: center; color: var(--color-peach-light); }
        .el-last b { font-family: var(--font-serif); color: #fff; }
        @media (max-width: 350px) { .el-slot { width: 3rem; height: 3.4rem; font-size: 1.45rem; } .el-tiles .hp-arc-k { width: 3.4rem; height: 3.4rem; font-size: 1.45rem; } }
    `);

    let left = FULL, score = 0, solved = 0, run = 0, bestRun = 0, over = false, started = false;
    let word = '', alts = [], want = [], tiles = [], slots = [], fixed = 0, gold = false, spare = false, stir = 0, busy = false;

    const bar = el('i');
    const clock = el('div', { class: 'el-clock', role: 'img' }, [bar]);
    const secs = el('span', { class: 'el-secs' });
    const runBox = el('span', { class: 'el-run' });
    const tag = el('p', { class: 'el-tag', 'aria-live': 'polite' });
    const slotBox = el('div', { class: 'el-slots', role: 'group', 'aria-label': t('আপনার শব্দ', 'Your word') });
    const tileBox = el('div', { class: 'el-tiles', role: 'group', 'aria-label': t('এলোমেলো অক্ষর', 'Mixed-up letters') });
    const hintBtn = el('button', { type: 'button', class: 'hp-arc-k is-soft', onclick: () => hint() });
    const skipBtn = el('button', { type: 'button', class: 'hp-arc-k is-soft', onclick: () => skip() });
    const last = el('p', { class: 'el-last' });
    stage.append(el('div', { class: 'el' }, [el('div', { class: 'el-top' }, [runBox, clock, secs]), tag, slotBox, tileBox, el('div', { class: 'el-acts' }, [hintBtn, skipBtn]), last]));

    const bonus = () => (short ? 0 : solved < 5 ? 3 : solved < 15 ? 2 : 1);      // the clock bites from the sixth word (D496: a quick reader felt none for two minutes)
    const bestKey = 'best-' + ctx.level, best = Number(ctx.store.get(bestKey, 0)) || 0;
    const labels = () => {
        hintBtn.textContent = t('ইঙ্গিত (−' + digits(5) + ' সে.)', 'Hint (−5 s)');
        skipBtn.textContent = t('বাদ দিন (−' + digits(3) + ' সে.)', 'Skip (−3 s)');
    };
    const drawClock = () => {
        bar.style.transform = 'scaleX(' + Math.max(0, Math.min(1, left / FULL)) + ')';
        clock.classList.toggle('is-low', left <= 10);
        secs.textContent = digits(Math.max(0, Math.ceil(left)));
        runBox.textContent = run > 1 ? t('টানা ', '×') + digits(run) : '';
    };

    function deal() {
        const row = rows[next()] || rows[0];
        word = row[0]; alts = row[2] || [];
        want = ctx.clusters(word);
        gold = solved >= 5 && (solved + 1) % 5 === 0;
        spare = solved >= 10 && Boolean(row[1]);
        fixed = 0; slots = []; stir = 0; busy = false;
        const answers = [word, ...alts];
        let mix = [...want, ...(spare ? [row[1]] : [])];
        for (let i = 0; i < 12; i++) {                      // never deal the answer itself (when the অক্ষর allow it)
            mix = rnd.shuffle(mix);
            if (!answers.includes(mix.slice(0, want.length).join(''))) break;
        }
        tiles = mix.map((c) => ({ c, used: false }));
        tag.textContent = gold ? t('★ সোনালি শব্দ: দ্বিগুণ পয়েন্ট', '★ Golden word: double points') : spare && solved === 10 ? t('একটা অক্ষর বাড়তি: ওটা লাগবে না', 'One letter is spare: leave it out') : solved === 20 ? t('অক্ষরগুলো এবার নিজেরাই নড়বে', 'The letters now move by themselves') : '';
        draw(true);
    }

    function draw(fresh) {
        slotBox.classList.toggle('is-gold', gold);
        slotBox.classList.remove('is-right');
        slotBox.replaceChildren(...want.map((_, i) => {
            const s = slots[i];
            return el('button', { type: 'button', class: 'el-slot' + (s ? ' is-full' : '') + (i < fixed ? ' is-fixed' : ''), disabled: !s || i < fixed, text: s ? s.c : '', 'aria-label': s ? s.c + t(' (ফেরত নিন)', ' (take back)') : t('ফাঁকা ঘর', 'Empty'), onclick: () => takeBack(i) });
        }));
        tileBox.replaceChildren(...tiles.map((x, i) => el('button', { type: 'button', class: 'hp-arc-k' + (x.used ? ' is-used' : '') + (fresh && !ctx.reduced ? ' hp-arc-pop' : ''), text: x.c, disabled: x.used || over, onclick: () => tap(i) })));
    }

    function tap(i) {
        const x = tiles[i];
        if (over || busy || !x || x.used) return;
        if (!started) { started = true; ctx.start(); }
        const at = want.findIndex((_, k) => !slots[k]);
        if (at < 0) return;
        x.used = true; slots[at] = x;
        ctx.sound('tap'); ctx.haptic(6);
        draw();
        if (want.every((_, k) => slots[k])) check();
    }
    function takeBack(i) {
        if (over || busy || !slots[i] || i < fixed) return;
        slots[i].used = false; slots[i] = null;
        ctx.sound('tap');
        draw();
    }
    function clear() { slots.forEach((s, i) => { if (s && i >= fixed) { s.used = false; slots[i] = null; } }); }

    function check() {
        const made = slots.map((s) => s.c).join('');
        if (made === word || alts.includes(made)) return right(made);
        run = 0; busy = true;
        ctx.sound('bad'); ctx.haptic(35);
        slotBox.classList.remove('hp-arc-shake'); void slotBox.offsetWidth; slotBox.classList.add('hp-arc-shake');
        // said in words too: a beginner must know the word was read and refused, not mis-tapped
        last.replaceChildren(t('“' + made + '” নয়: অক্ষরগুলো অন্য ক্রমে বসান', '“' + made + '” is not it: try another order'));
        ctx.announce(last.textContent);
        ctx.later(() => { busy = false; clear(); draw(); drawClock(); }, 380);
    }
    function right(made) {
        run++; bestRun = Math.max(bestRun, run); solved++;
        const gain = (want.length * 10 + Math.min(25, (run - 1) * 5) + (spare ? 10 : 0)) * (gold ? 2 : 1);
        score += gain; left = Math.min(FULL, left + bonus());
        busy = true;
        slotBox.classList.add('is-right');
        if (!ctx.reduced) slotBox.querySelectorAll('.el-slot').forEach((s) => s.classList.add('hp-arc-pop'));
        ctx.score(score); hit(score);
        ctx.sound(gold ? 'win' : 'good'); ctx.haptic(gold ? [15, 30, 15] : 15);
        ctx.announce(made + ', +' + digits(gain));
        last.replaceChildren('✓ ', el('b', { text: made }), ' · +' + digits(gain), best > 0 && !short ? (solved > best ? t(' · নতুন সেরা: ' + digits(solved) + 'টা!', ' · new best: ' + solved + '!') : t(' · সেরা ' + digits(best) + 'টা, এখন ' + digits(solved), ' · best ' + best + ', now ' + solved)) : '');
        drawClock();
        ctx.later(deal, 420);
    }
    function hint() {
        if (over || busy || fixed >= want.length - 1) { if (!over && !busy) ctx.toast(t('আর ইঙ্গিত নেই: শেষ অক্ষরটা আপনার', 'No more hints: the last letter is yours')); return; }
        if (!started) { started = true; ctx.start(); }
        slots.forEach((s, i) => { if (s) { s.used = false; slots[i] = null; } });
        fixed++;
        // the first `fixed` অক্ষর of the word, each from a tile that holds it
        for (let i = 0; i < fixed; i++) { const x = tiles.find((y) => !y.used && y.c === want[i]); x.used = true; slots[i] = x; }
        alts = [];                                           // from here the word shown is the one being spelt
        left -= 5; run = 0;
        ctx.sound('tick');
        draw(); drawClock();
    }
    function skip() {
        if (over || busy) return;
        if (!started) { started = true; ctx.start(); }
        left -= 3; run = 0;
        last.replaceChildren(t('ছিল: ', 'It was: '), el('b', { text: word }));
        ctx.announce(t('শব্দটা ছিল ', 'The word was ') + word);
        ctx.sound('tap');
        drawClock();
        deal();
    }
    function end() {
        if (over) return;
        over = true; left = 0; drawClock(); draw();
        if (!short && solved > best) ctx.store.set(bestKey, solved);
        last.replaceChildren(t('শব্দটা ছিল: ', 'The word was: '), el('b', { text: word }));
        ctx.finish({
            score, won: solved >= 5, stars: solved >= 20 ? 3 : solved >= 12 ? 2 : solved >= 5 ? 1 : 0, detail: { words: solved, run: bestRun },
            title: solved >= 20 ? t('শব্দের জাদুকর!', 'Word wizard!') : solved >= 5 ? t('বেশ সাজালেন!', 'Nicely sorted!') : t('সময় শেষ', 'Time is up'),
            text: t(digits(solved) + 'টা শব্দ সাজিয়েছেন · টানা সবচেয়ে বেশি ' + digits(bestRun) + 'টা · শেষ শব্দটা ছিল "' + word + '"', solved + ' words · best run ' + bestRun + ' · the last word was "' + word + '"')
                + (solved < 5 ? t(' · আর ' + digits(5 - solved) + 'টা শব্দে প্রথম তারা', '') : solved < 12 ? t(' · আর ' + digits(12 - solved) + 'টায় দুটো তারা', '') : solved < 20 ? t(' · আর ' + digits(20 - solved) + 'টায় তিনটে তারা', '') : ''),
            share: t(digits(solved) + 'টা এলোমেলো শব্দ সাজিয়েছি', solved + ' jumbled words sorted'),
            card: t(digits(solved) + 'টা শব্দ সাজিয়েছি', solved + ' words sorted'),
        });
    }

    ctx.loop((dt) => {
        if (!started || over) return;
        left -= dt;
        if (solved >= 20 && !busy && !ctx.reduced) {       // from the 21st word: every four seconds two loose tiles swap places
            stir += dt;
            if (stir >= 4) {
                stir = 0;
                const loose = tiles.map((x, i) => (x.used ? -1 : i)).filter((i) => i >= 0);
                if (loose.length >= 2) { const [a, b] = rnd.shuffle(loose); [tiles[a], tiles[b]] = [tiles[b], tiles[a]]; draw(); }
            }
        }
        if (left <= 0) return end();
        drawClock();
    });
    ctx.keys({
        Backspace: () => { for (let i = want.length - 1; i >= fixed; i--) if (slots[i]) return takeBack(i); },
        '*': (e) => { if (/^[1-9]$/.test(e.key)) { const loose = tiles.map((x, i) => (x.used ? -1 : i)).filter((i) => i >= 0); tap(loose[Number(e.key) - 1]); return true; } return false; },
    });

    labels(); ctx.score(0);
    if (!rows.length) { tag.textContent = t('আজ শব্দ আনা গেল না। পাতাটা আবার খুলুন।', 'No words today. Please reload.'); return {}; }
    deal(); drawClock();
    if (!tag.textContent) tag.textContent = short ? t('৪৫ সেকেন্ডে যত শব্দ পারেন', 'As many words as you can in 45 seconds') : t('অক্ষরে টোকা দিয়ে শব্দটা সাজান', 'Tap the letters into a word');
    return { redraw: () => { labels(); drawClock(); ctx.score(score); } };
};

hpArcade.mount('elomelo', {
    init: (stage, ctx) => play(stage, ctx, false),
    short: (stage, ctx) => play(stage, ctx, true),
});
