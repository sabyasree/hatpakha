/* D494: Odd Word Out: four words on four paper slips; three belong together. Tap the one that does not: it gets
   a stamp, and the reason is written out, right or wrong. Three lives; the time for a set shrinks as the run goes on.
   The day's 100 sets per level come from the server (database/arcade/odd-word-out.php); the shell's bag deals them. */

function play(stage, ctx, shortRound) {
    const { el } = ctx;
    // a set's kind: what its three have in common ("The other three are fruits"), whatever the odd one is
    const unpack = (packed) => JSON.parse([...atob(packed)].reverse().join('')).map(([words, odd, why]) => { const w = words.split('|'); return { words: w, odd, why, kind: why.split(';')[0] }; });
    const sets = unpack(ctx.data.sets), more = ctx.data.more ? unpack(ctx.data.more) : [];
    const bagA = ctx.bag('s' + ctx.level, sets.length), bagB = more.length ? ctx.bag('m' + ctx.level, more.length) : null;
    /* D500: no word is the odd one twice in a run, no kind twice in three sets, no word back within four sets (the sets
       are combinations of a few kinds). Easy takes two in three from the Medium list after its first three sets. */
    const odds = new Set(), recent = [];
    const next = () => {
        const fromMore = bagB && asked >= 3 && asked % 3 !== 0;
        let pick = null;
        for (let go = 0; go < 12; go++) {
            const c = fromMore ? more[bagB()] : sets[bagA()];
            pick = c;
            const near = recent.slice(-4), kinds = recent.slice(-2).map((r) => r.kind);
            if (go < 11 && (odds.has(c.words[c.odd]) || kinds.includes(c.kind) || near.some((r) => r.words.some((w) => c.words.includes(w))))) continue;
            break;
        }
        odds.add(pick.words[pick.odd]); recent.push(pick);
        return pick;
    };
    const hit = ctx.milestones([50, 100, 200, 300, 500, 1000]);
    const STARS = shortRound ? [40, 80, 115] : ctx.level === 'kothin' ? [50, 130, 260] : [60, 160, 320];
    const secsFor = (n) => (n < 5 ? 10 : n < 10 ? 8 : n < 15 ? 6.5 : 5);
    const NEWS = { 5: '8 seconds a set now', 10: 'Faster, and right answers count double', 15: '5 seconds a set from here' };

    ctx.css(`
        .owo { display: grid; grid-template-columns: minmax(0, 1fr); gap: .65rem; min-height: 27rem; align-content: space-between; }
        .owo-top { display: grid; grid-template-columns: auto 1fr auto; align-items: center; gap: .6rem; font-weight: 800; }
        .owo-n { border-radius: 999px; background: var(--color-peach-light); padding: .1rem .7rem; color: var(--color-navy); white-space: nowrap; }
        .owo-bar { height: 1rem; overflow: hidden; border: 2px solid #fff; border-radius: 999px; background: var(--color-navy); }
        .owo-bar i { display: block; height: 100%; background: var(--color-peach); transform-origin: 0 50%; }
        .owo-bar.is-low i { background: var(--color-red); }
        .owo-lives { display: flex; gap: .25rem; }
        .owo-lives i { width: .95rem; height: .95rem; border: 2px solid #fff; border-radius: 50%; background: var(--color-red); }
        .owo-lives i.is-gone { background: none; border-style: dashed; opacity: .6; }
        .owo-q { text-align: center; font-weight: 700; color: var(--color-peach-light); }
        .owo-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .8rem .7rem; padding: .2rem .1rem; }
        .owo-grid .hp-arc-k { position: relative; min-height: 5.2rem; border-radius: .5rem; background: var(--color-paper); padding: .3rem; font-family: var(--font-display); font-size: 1.35rem; overflow-wrap: anywhere; transform: rotate(var(--tilt)); box-shadow: 3px 4px 0 rgba(0,0,0,.45); transition: opacity .2s, transform .15s; }
        .owo-grid .hp-arc-k:nth-child(1) { --tilt: -1.6deg; } .owo-grid .hp-arc-k:nth-child(2) { --tilt: 1.2deg; background: var(--color-peach-light); }
        .owo-grid .hp-arc-k:nth-child(3) { --tilt: 1.4deg; background: var(--color-peach-light); } .owo-grid .hp-arc-k:nth-child(4) { --tilt: -1deg; }
        .owo-grid .hp-arc-k:active { transform: rotate(var(--tilt)) scale(.95); }
        .owo-grid .hp-arc-k[disabled] { opacity: 1; box-shadow: 3px 4px 0 rgba(0,0,0,.45); }
        .owo-grid .hp-arc-k.is-kin { opacity: .45; }
        .owo-grid .hp-arc-k.is-odd { border-color: var(--color-red); transform: rotate(var(--tilt)) scale(1.04); }
        .owo-grid .hp-arc-k.is-odd::after { content: 'ODD ONE'; position: absolute; right: -.3rem; top: -.7rem; border: 2px solid var(--color-red); border-radius: .3rem; background: var(--color-paper); padding: 0 .35rem; font-size: .7rem; letter-spacing: .08em; color: var(--color-red-dark); transform: rotate(8deg); }
        .owo-grid .hp-arc-k.is-miss { background: var(--color-pink); opacity: 1; }
        .owo-grid .hp-arc-k.is-miss::after { content: 'NOT THIS'; position: absolute; left: -.3rem; top: -.7rem; border: 2px dashed var(--color-navy); border-radius: .3rem; background: var(--color-paper); padding: 0 .35rem; font-size: .7rem; letter-spacing: .08em; transform: rotate(-7deg); }
        .owo-why { display: grid; min-height: 6.2rem; align-content: center; justify-items: center; gap: .4rem; border: 2px dashed var(--color-peach-deep); border-radius: 1rem; padding: .5rem .8rem; text-align: center; }
        .owo-why b { color: var(--color-peach); }
        .owo-why button { min-height: 44px; border: 2px solid #fff; border-radius: 999px; background: var(--color-red); padding: 0 1.6rem; font-weight: 800; color: #fff; }
        @media (prefers-reduced-motion: reduce) { .owo-grid .hp-arc-k { transition: none; } }
    `);

    let asked = 0, right = 0, run = 0, bestRun = 0, score = 0, lives = 3, over = false, begun = false;
    let set = null, left = 10, total = 10, open = false, waiting = null, shownAt = 0;

    const count = el('span', { class: 'owo-n' });
    const fill = el('i'), bar = el('div', { class: 'owo-bar', role: 'img', 'aria-label': 'Time for this set' }, [fill]);
    const livesBox = el('span', { class: 'owo-lives', role: 'img' });
    const grid = el('div', { class: 'owo-grid', role: 'group', 'aria-label': 'Four words' });
    const why = el('div', { class: 'owo-why', 'aria-live': 'polite', onclick: () => { if (!open && waiting) answer(0); } });
    stage.append(el('div', { class: 'owo' }, [el('div', { class: 'owo-top' }, [count, bar, livesBox]), el('p', { class: 'owo-q', text: 'Which one does not belong?' }), grid, why]));

    function top() {
        count.textContent = right + ' right';
        livesBox.replaceChildren(...[0, 1, 2].map((i) => el('i', { class: i < lives ? '' : 'is-gone' })));
        livesBox.setAttribute('aria-label', lives + (lives === 1 ? ' life left' : ' lives left'));
    }
    function deal() {
        set = next();
        total = left = secsFor(asked);
        open = true; waiting = null;
        grid.replaceChildren(...set.words.map((w, i) => el('button', { type: 'button', class: 'hp-arc-k' + (ctx.reduced ? '' : ' hp-arc-pop'), text: w, onclick: () => answer(i) })));
        why.replaceChildren(el('p', { text: NEWS[asked] || (asked ? '' : 'The clock starts with your first answer.') }));
        if (NEWS[asked]) ctx.announce(NEWS[asked]);
        top();
    }
    function answer(i) {
        if (over) return;
        // a tap while the reason of a right answer is up moves on at once
        if (!open) { if (waiting && i >= 0 && Date.now() - shownAt > 300) { const w = waiting; waiting = null; w(); } return; }
        if (!begun) { begun = true; ctx.start(); ctx.score(0); }
        open = false; asked++;
        const ok = i === set.odd, cards = [...grid.children];
        cards.forEach((b, j) => { b.disabled = !ok; b.classList.remove('hp-arc-pop'); b.classList.add(j === set.odd ? 'is-odd' : j === i ? 'is-miss' : 'is-kin'); });
        let head;
        if (ok) {
            right++; run++; bestRun = Math.max(bestRun, run);
            const gain = (10 + Math.ceil(5 * Math.max(0, left) / total)) * (asked > 10 ? 2 : 1);
            score += gain;
            ctx.score(score);
            ctx.sound('good'); ctx.haptic(12);
            head = 'Right! +' + gain;
        } else {
            lives--; run = 0;
            ctx.sound('bad'); ctx.haptic(40);
            head = i < 0 ? 'Out of time.' : 'Not ' + set.words[i] + '.';
            if (lives === 1) head += ' One life left!';
        }
        top();
        const go = () => { if (over) return; if (lives <= 0 || (shortRound && asked >= 8)) end(); else deal(); };
        // a right answer moves on by itself; after a wrong one the player reads the reason and taps on
        const btn = el('button', { type: 'button', text: lives <= 0 ? 'See my score' : 'Next', onclick: () => { ctx.sound('tap'); go(); } });
        why.replaceChildren(el('p', {}, [el('b', { text: head + ' ' }), set.why]), ...(ok ? [] : [btn]));
        ctx.announce(head + ' ' + set.why);
        if (ok) { hit(score); let gone = false; const on = () => { if (!gone) { gone = true; go(); } }; waiting = on; shownAt = Date.now(); ctx.later(on, 1500); } else btn.focus({ preventScroll: true });
    }
    function end() {
        if (over) return;
        over = true;
        const stars = STARS.filter((s) => score >= s).length, to = STARS.find((s) => score < s);
        ctx.finish({
            score, won: score >= STARS[0], stars, quality: Math.min(1, score / STARS[2]), detail: { right, asked, run: bestRun },
            title: stars === 3 ? 'Nothing gets past you!' : stars === 2 ? 'A sharp eye!' : stars === 1 ? 'Well spotted' : 'Out of lives',
            text: right + ' of ' + asked + (asked === 1 ? ' set' : ' sets') + ' right' + (bestRun > 2 ? ', best streak ' + bestRun : '') + '.' + (to ? ' ' + (to - score) + (to - score === 1 ? ' more point' : ' more points') + ' for the next star.' : ''),
            share: right + (right === 1 ? ' odd word spotted' : ' odd words spotted'),
            card: right + (right === 1 ? ' odd word spotted' : ' odd words spotted'),
        });
    }

    ctx.loop((dt) => {
        if (!begun || over || !open) return;
        left -= dt;
        fill.style.transform = 'scaleX(' + Math.max(0, left / total) + ')';
        bar.classList.toggle('is-low', left / total < .3);
        if (left <= 0) answer(-1);
    });
    ctx.keys({ ...Object.fromEntries([...'1234'].map((k, i) => [k, () => answer(i)])), Enter: () => { const b = why.querySelector('button'); if (!b) return false; b.click(); } });
    deal();
    return {};
}

hpArcade.mount('odd-word-out', {
    init: (stage, ctx) => play(stage, ctx, false),
    short: (stage, ctx) => play(stage, ctx, true),
});
