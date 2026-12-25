/* D494: Bangla–English Match: pair each Bengali word with its English meaning, wave after wave.
   Two columns of cards; tap one on each side. A wave is cleared against a draining bar; the waves grow (3, 4, 5 pairs),
   harder words join, the bar shortens. Three lives. The day's pairs come from the server
   (database/arcade/bangla-english-match.php); the shell's bags deal them, none twice until all have come. */

function play(stage, ctx, shortRound) {
    const { el } = ctx;
    const tiers = ctx.data.tiers;
    const bags = tiers.map((list, i) => ctx.bag('t' + i, list.length));
    const chance = ctx.random();
    const hit = ctx.milestones([100, 250, 500, 1000, 2000]);
    const STARS = shortRound ? [60, 150, 300] : [150, 400, 900];
    /* the curve, wave by wave: pairs on the board, which word steps are in, seconds on the bar for each pair */
    const plan = (w) => ({
        pairs: w < 2 ? 3 : w < 4 ? 4 : 5,
        mix: w < 3 ? [0] : w < 5 ? [0, 0, 1] : [0, 1, 1, 2],
        secs: Math.max(2.2, 4.5 - Math.max(0, w - 5) * .3),
        extra: w >= 7 && !shortRound,                          // one English card with no partner
        news: { 2: 'Four pairs now', 3: 'New: everyday ideas', 4: 'Five pairs now', 5: 'New: bookish words', 6: 'The bar gets shorter', 7: 'New: one English card has no partner' }[w],
    });

    ctx.css(`
        .bem { display: grid; grid-template-columns: minmax(0, 1fr); gap: .6rem; }
        .bem-top { display: grid; grid-template-columns: auto 1fr auto; align-items: center; gap: .6rem; font-weight: 800; }
        .bem-wave { border-radius: 999px; background: var(--color-peach-light); padding: .1rem .7rem; color: var(--color-navy); white-space: nowrap; }
        .bem-bar { height: 1rem; overflow: hidden; border: 2px solid #fff; border-radius: 999px; background: var(--color-navy); }
        .bem-bar i { display: block; height: 100%; background: var(--color-peach); transform-origin: 0 50%; }
        .bem-bar.is-low i { background: var(--color-red); }
        .bem-lives { display: flex; gap: .25rem; }
        .bem-lives i { width: .95rem; height: .95rem; border: 2px solid #fff; border-radius: 50%; background: var(--color-red); }
        .bem-lives i.is-gone { background: none; border-style: dashed; opacity: .6; }
        .bem-msg { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach); }
        .bem-cols { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem .7rem; min-height: 19rem; align-content: start; }
        .bem-col { display: grid; gap: .5rem; align-content: start; }
        .bem-col > small { text-align: center; font-size: .8rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--color-sky-light); }
        .bem-col .hp-arc-k { width: 100%; min-height: 54px; padding: .2rem .4rem; font-size: 1.2rem; overflow-wrap: anywhere; transition: opacity .2s, transform .2s; }
        .bem-col.is-bn .hp-arc-k { background: var(--color-peach-light); font-family: var(--font-serif); font-size: 1.35rem; line-height: 1.5; }
        .bem-col.is-en .hp-arc-k { background: #fff; font-family: var(--font-sans); border-radius: 999px; }
        .bem-col .hp-arc-k[aria-pressed="true"] { border-color: #fff; background: var(--color-red); color: #fff; transform: scale(1.04); }
        .bem-col .hp-arc-k.is-done { opacity: .12; transform: scale(.9); box-shadow: none; }
        .bem-miss { display: grid; gap: .2rem; border: 2px dashed var(--color-peach); border-radius: 1rem; padding: .5rem .8rem; }
        .bem-miss li { display: flex; flex-wrap: wrap; gap: .1rem .5rem; align-items: baseline; }
        .bem-miss b { font-family: var(--font-serif); font-size: 1.2rem; color: var(--color-peach); }
        @media (prefers-reduced-motion: reduce) { .bem-col .hp-arc-k { transition: none; } }
    `);

    let wave = 0, score = 0, lives = 3, run = 0, bestRun = 0, matched = 0, over = false, begun = false;
    let cards = [], pickBn = null, pickEn = null, left = 0, total = 1, lock = false;
    const missed = [];

    const waveTag = el('span', { class: 'bem-wave' });
    const fill = el('i'), bar = el('div', { class: 'bem-bar', role: 'img', 'aria-label': 'Time for this wave' }, [fill]);
    const livesBox = el('span', { class: 'bem-lives', role: 'img' });
    const msg = el('p', { class: 'bem-msg', 'aria-live': 'polite' });
    const colBn = el('div', { class: 'bem-col is-bn', role: 'group', 'aria-label': 'Bengali words' });
    const colEn = el('div', { class: 'bem-col is-en', role: 'group', 'aria-label': 'English meanings' });
    const box = el('div', { class: 'bem' }, [el('div', { class: 'bem-top' }, [waveTag, bar, livesBox]), msg, el('div', { class: 'bem-cols' }, [colBn, colEn])]);
    stage.append(box);

    function deal() {
        const p = plan(wave), seen = new Set(), groups = new Set();
        cards = [];
        let decoy = null;
        // two words whose meanings overlap (the row names their groups) never share a board
        for (let guard = 0; (cards.length < p.pairs || (p.extra && !decoy)) && guard < 80; guard++) {
            const tier = chance.pick(p.mix), row = tiers[tier][bags[tier]()];
            if (seen.has(row[1]) || seen.has(row[0]) || (row[2] || []).some((g) => groups.has(g))) continue;
            seen.add(row[1]); seen.add(row[0]);
            (row[2] || []).forEach((g) => groups.add(g));
            if (cards.length < p.pairs) cards.push({ bn: row[0], en: row[1], done: false }); else decoy = { bn: row[0], en: row[1], done: false, decoy: true };
        }
        total = left = p.pairs * p.secs + 2;
        pickBn = pickEn = null; lock = false;
        const order = (side) => chance.shuffle(side === 'en' && decoy ? [...cards, decoy] : cards).map((c) => {
            const b = el('button', { type: 'button', class: 'hp-arc-k' + (ctx.reduced ? '' : ' hp-arc-pop'), text: c[side], lang: side === 'bn' ? 'bn' : null, 'aria-pressed': 'false', onclick: () => tap(side, c, b) });
            c[side + 'El'] = b;
            return b;
        });
        colBn.replaceChildren(el('small', { text: 'Bengali' }), ...order('bn'));
        colEn.replaceChildren(el('small', { text: 'English' }), ...order('en'));
        waveTag.textContent = 'Wave ' + (wave + 1);
        if (p.news) { msg.textContent = p.news; ctx.announce(p.news); }
        drawTop();
    }
    function drawTop() {
        livesBox.replaceChildren(...[0, 1, 2].map((i) => el('i', { class: i < lives ? '' : 'is-gone' })));
        livesBox.setAttribute('aria-label', lives + (lives === 1 ? ' life left' : ' lives left'));
        fill.style.transform = 'scaleX(' + Math.max(0, left / total) + ')';
        bar.classList.toggle('is-low', left / total < .3);
    }
    function loseLife(why) {
        lives--; run = 0;
        ctx.sound('bad'); ctx.haptic(40);
        msg.textContent = why + (lives === 1 ? ' One life left!' : '');
        drawTop();
        if (lives <= 0) end();
    }
    function tap(side, c, b) {
        if (over || lock || c.done) return;
        if (!begun) { begun = true; ctx.start(); ctx.score(0); }
        const same = side === 'bn' ? pickBn : pickEn;
        if (same) same[side + 'El'].setAttribute('aria-pressed', 'false');
        if (same === c) { if (side === 'bn') pickBn = null; else pickEn = null; return; }
        if (side === 'bn') pickBn = c; else pickEn = c;
        b.setAttribute('aria-pressed', 'true');
        ctx.sound('tap'); ctx.haptic(6);
        if (!pickBn || !pickEn) return;
        const a = pickBn, e = pickEn;
        pickBn = pickEn = null;
        a.bnEl.setAttribute('aria-pressed', 'false'); e.enEl.setAttribute('aria-pressed', 'false');
        if (a === e) {
            a.done = true; matched++; run++; bestRun = Math.max(bestRun, run);
            const gain = 10 * (run >= 10 ? 3 : run >= 5 ? 2 : 1);
            score += gain;
            [a.bnEl, a.enEl].forEach((x) => { x.classList.add('is-done'); x.disabled = true; });
            ctx.sound('good'); ctx.haptic(12);
            msg.textContent = '+' + gain + (run === 5 ? ' · five in a row: double points!' : run === 10 ? ' · ten in a row: triple points!' : '');
            ctx.announce(a.bn + ' is ' + a.en);
            if (cards.every((x) => x.done)) {
                const bonus = Math.floor(left);
                score += bonus;
                lock = true;
                msg.textContent = 'Wave ' + (wave + 1) + ' cleared' + (bonus ? ': +' + bonus + ' for time left' : '');
                ctx.sound('win');
                wave++;
                ctx.later(() => { if (!over) { if (shortRound && wave >= 4) end(); else deal(); } }, 650);
            }
            ctx.score(score); hit(score);
        } else {
            if (!missed.some((m) => m[0] === a.bn)) missed.push([a.bn, a.en]);
            [a.bnEl, e.enEl].forEach((x) => { x.classList.remove('hp-arc-shake'); void x.offsetWidth; x.classList.add('hp-arc-shake'); });
            loseLife(a.bn + ' is not "' + e.en + '".' + (e.decoy ? ' That card has no partner here.' : ''));
        }
    }
    function end() {
        if (over) return;
        over = true;
        cards.forEach((c) => { if (!c.done && !missed.some((m) => m[0] === c.bn) && missed.length < 6) missed.push([c.bn, c.en]); c.bnEl.disabled = c.enEl.disabled = true; });
        if (missed.length) box.append(el('p', { class: 'bem-msg', text: 'Worth another look' }));
        if (missed.length) box.append(el('ul', { class: 'bem-miss', 'aria-label': 'Worth another look' }, missed.slice(0, 6).map(([bn, en]) => el('li', {}, [el('b', { lang: 'bn', text: bn }), en]))));
        const stars = STARS.filter((s) => score >= s).length, to = STARS.find((s) => score < s);
        ctx.finish({
            score, won: score >= STARS[0], stars, quality: Math.min(1, score / STARS[2]), detail: { pairs: matched, waves: wave, run: bestRun },
            title: stars === 3 ? 'A true bilingual!' : stars === 2 ? 'Well matched!' : stars === 1 ? 'A good start' : 'Out of lives',
            text: matched + (matched === 1 ? ' pair' : ' pairs') + ' matched, ' + wave + (wave === 1 ? ' wave' : ' waves') + ' cleared.' + (to ? ' ' + (to - score) + (to - score === 1 ? ' more point' : ' more points') + ' for the next star.' : ''),
            share: matched + ' Bengali words matched to their English meanings',
            card: matched + ' pairs matched',
        });
    }

    ctx.loop((dt) => {
        if (!begun || over || lock) return;
        left -= dt;
        if (left <= 0) { left = total; loseLife('Time ran out.'); }
        if (!over) drawTop();
    });
    // a keyboard: 1-5 pick a Bengali card, Q W E R T an English one (top to bottom)
    const byKey = (col, i) => () => { const b = col.querySelectorAll('button')[i]; if (!b) return false; b.click(); return true; };
    ctx.keys({ ...Object.fromEntries([...'12345'].map((k, i) => [k, byKey(colBn, i)])), ...Object.fromEntries([...'qwert'].map((k, i) => [k, byKey(colEn, i)])) });
    deal();
    msg.textContent = 'Tap a Bengali word, then its English meaning.';
    return {};
}

hpArcade.mount('bangla-english-match', {
    init: (stage, ctx) => play(stage, ctx, false),
    short: (stage, ctx) => play(stage, ctx, true),
});
