/* D494: Word Chain: every word starts with the last letter of the one before. Tap the next link before the fuse
   burns down. The chain is drawn as a chain: the links made so far trail off behind the live word, whose last letter
   wears a red ring. Three lives; the board grows from four to eight words, lures appear, the fuse shortens.
   The day's 400 words come from the server (database/arcade/word-chain.php). */

function play(stage, ctx, shortRound) {
    const { el } = ctx;
    const all = [...atob(ctx.data.words)].reverse().join('').split(',');
    const starts = {};
    all.forEach((w) => (starts[w[0]] ??= []).push(w));
    // a word may be a link only if enough words start with its last letter (no dead ends: x, z and the like stay out)
    const usable = all.filter((w) => (starts[w[w.length - 1]] || []).length >= 8);
    const ends = {};
    usable.forEach((w) => (ends[w[w.length - 1]] ??= []).push(w));
    const bag = ctx.bag('w', usable.length);
    const chance = ctx.random();
    const hit = ctx.milestones([50, 100, 200, 300, 500, 1000]);
    const STARS = shortRound ? [30, 70, 120] : [50, 130, 260];
    const plan = (n) => ({ tiles: n < 6 ? 4 : n < 15 ? 6 : 8, lures: n >= 15, secs: n < 25 ? 6 : Math.max(2.8, 6 - (n - 24) * .2) });
    const NEWS = { 6: 'Six words to choose from now', 15: 'Eight words, and some END with your letter', 25: 'The fuse gets shorter from here' };

    ctx.css(`
        .wch { display: grid; grid-template-columns: minmax(0, 1fr); gap: .6rem; }
        .wch-top { display: flex; align-items: center; justify-content: space-between; gap: .6rem; font-weight: 800; }
        .wch-n { border-radius: 999px; background: var(--color-peach-light); padding: .1rem .7rem; color: var(--color-navy); }
        .wch-lives { display: flex; gap: .25rem; }
        .wch-lives i { width: .95rem; height: .95rem; border: 2px solid #fff; border-radius: 50%; background: var(--color-red); }
        .wch-lives i.is-gone { background: none; border-style: dashed; opacity: .6; }
        .wch-trail { display: flex; min-height: 2rem; align-items: center; justify-content: flex-end; overflow: hidden; white-space: nowrap; }
        .wch-trail span { flex: none; margin-left: -.35rem; border: 2px solid var(--color-peach-deep); border-radius: 999px; padding: 0 .7rem; font-size: .9rem; font-weight: 700; color: var(--color-peach-light); opacity: .55; }
        .wch-trail span:last-child { opacity: .9; }
        .wch-now { display: flex; justify-content: center; align-items: center; gap: .1rem; min-height: 4.2rem; border: 3px solid var(--color-peach); border-radius: 999px; background: var(--color-peach-light); font-family: var(--font-display); font-size: 2.3rem; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; color: var(--color-navy); }
        .wch-now b { display: grid; width: 3rem; height: 3rem; place-items: center; margin-left: .15rem; border: 3px solid #fff; border-radius: 50%; background: var(--color-red); color: #fff; box-shadow: 0 0 0 2px var(--color-navy); }
        .wch-fuse { height: .8rem; overflow: hidden; border: 2px solid #fff; border-radius: 999px; background: var(--color-navy); }
        .wch-fuse i { display: block; height: 100%; background: var(--color-peach); transform-origin: 0 50%; }
        .wch-fuse.is-low i { background: var(--color-red); }
        .wch-msg { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach); }
        .wch-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; align-content: start; min-height: 14.5rem; }
        .wch-grid .hp-arc-k { min-height: 52px; border-radius: 999px; background: #fff; font-family: var(--font-display); font-size: 1.35rem; letter-spacing: .03em; text-transform: uppercase; }
        .wch-grid .hp-arc-k:nth-child(4n + 2), .wch-grid .hp-arc-k:nth-child(4n + 3) { background: var(--color-peach-light); }
        .wch-grid .hp-arc-k:active { transform: scale(.94); }
        .wch-grid .hp-arc-k.is-bad { background: var(--color-pink); }
    `);

    let chain = [], used = new Set(), tiles = [], score = 0, lives = 3, over = false, begun = false;
    let left = 6, total = 6, longest = '', quick = 0;

    const count = el('span', { class: 'wch-n' });
    const livesBox = el('span', { class: 'wch-lives', role: 'img' });
    const trail = el('p', { class: 'wch-trail', 'aria-hidden': 'true' });
    const nowEl = el('p', { class: 'wch-now', 'aria-live': 'polite' });
    const fill = el('i'), fuse = el('div', { class: 'wch-fuse', role: 'img', 'aria-label': 'Time for this link' }, [fill]);
    const msg = el('p', { class: 'wch-msg' });
    const grid = el('div', { class: 'wch-grid', role: 'group', 'aria-label': 'Words to choose from' });
    stage.append(el('div', { class: 'wch' }, [el('div', { class: 'wch-top' }, [count, livesBox]), trail, nowEl, fuse, msg, grid]));

    const need = () => { const w = chain[chain.length - 1]; return w[w.length - 1]; };
    const free = (w) => !used.has(w) && !tiles.includes(w);
    const fresh = (list) => { const ok = list.filter(free); return ok.length ? chance.pick(ok) : null; };
    const starter = (c) => fresh((starts[c] || []).filter((w) => usable.includes(w))) || fresh(starts[c] || []) || chance.pick(starts[c]);
    function filler(c, lures) {
        // now and then a lure: a word that ENDS with the letter (and does not start with it)
        if (lures && chance() < .35) { const w = fresh((ends[c] || []).filter((x) => x[0] !== c)); if (w) return w; }
        for (let i = 0; i < 20; i++) { const w = usable[bag()]; if (free(w)) return w; }
        return fresh(usable) || usable[0];
    }
    function fillBoard(at = -1) {
        const p = plan(chain.length - 1), c = need();
        const added = [];
        while (tiles.length < p.tiles) {
            const fits = tiles.filter((w) => w[0] === c).length, w = fits < (p.tiles > 4 ? 2 : 1) ? starter(c) : filler(c, p.lures);
            // the first new word takes the place of the one just used; any others (a bigger board) land anywhere
            tiles.splice(added.length || at < 0 ? chance.int(tiles.length + 1) : Math.min(at, tiles.length), 0, w);
            added.push(w);
        }
        total = left = p.secs;
        return added;
    }
    function draw(added = []) {
        const w = chain[chain.length - 1];
        count.textContent = (chain.length - 1) + (chain.length === 2 ? ' link' : ' links');
        livesBox.replaceChildren(...[0, 1, 2].map((i) => el('i', { class: i < lives ? '' : 'is-gone' })));
        livesBox.setAttribute('aria-label', lives + (lives === 1 ? ' life left' : ' lives left'));
        trail.replaceChildren(...chain.slice(-5, -1).map((x) => el('span', { text: x })));
        nowEl.replaceChildren(w.slice(0, -1), el('b', { text: w[w.length - 1] }));
        nowEl.setAttribute('aria-label', w + '. Next word starts with ' + need().toUpperCase());
        grid.replaceChildren(...tiles.map((x) => el('button', { type: 'button', class: 'hp-arc-k' + (added.includes(x) && !ctx.reduced ? ' hp-arc-pop' : ''), text: x, disabled: over, onclick: (e) => tap(x, e.currentTarget) })));
    }
    function loseLife(text) {
        lives--;
        ctx.sound('bad'); ctx.haptic(40);
        msg.textContent = text + (lives === 1 ? ' One life left!' : '');
        if (lives <= 0) return end();
        left = total;
        draw();
    }
    function tap(w, btn) {
        if (over) return;
        if (!begun) { begun = true; ctx.start(); ctx.score(0); }
        const c = need();
        if (w[0] !== c) {
            btn.classList.remove('hp-arc-shake'); void btn.offsetWidth; btn.classList.add('hp-arc-shake', 'is-bad');
            return loseLife(w[w.length - 1] === c ? w.toUpperCase() + ' ends with ' + c.toUpperCase() + '; it must start with it.' : w.toUpperCase() + ' does not start with ' + c.toUpperCase() + '.');
        }
        const fast = left > total / 2, gain = w.length + (fast ? 2 : 0), at = tiles.indexOf(w);
        if (fast) quick++;
        score += gain;
        if (w.length > longest.length) longest = w;
        chain.push(w); used.add(w);
        tiles.splice(at, 1);
        ctx.sound('good'); ctx.haptic(10);
        const n = chain.length - 1;
        msg.textContent = NEWS[n] || '+' + gain + (fast ? ' · quick!' : '');
        if (NEWS[n]) ctx.announce(NEWS[n]);
        draw(fillBoard(at));
        if (!ctx.reduced) { nowEl.classList.remove('hp-arc-pop'); void nowEl.offsetWidth; nowEl.classList.add('hp-arc-pop'); }
        ctx.score(score); hit(score);
        if (shortRound && n >= 20) end();
    }
    function end() {
        if (over) return;
        over = true;
        draw();
        const n = chain.length - 1, stars = STARS.filter((s) => score >= s).length, to = STARS.find((s) => score < s);
        ctx.finish({
            score, won: score >= STARS[0], stars, quality: Math.min(1, score / STARS[2]), detail: { links: n, quick },
            title: stars === 3 ? 'An unbreakable chain!' : stars === 2 ? 'A strong chain!' : stars === 1 ? 'A good chain' : 'The chain broke',
            text: 'A chain of ' + n + (n === 1 ? ' link' : ' links') + (longest ? ', longest word ' + longest.toUpperCase() : '') + '.' + (to ? ' ' + (to - score) + ' more points for the next star.' : ''),
            share: 'a word chain of ' + n + ' links',
            card: 'A chain of ' + n + ' links',
        });
    }

    ctx.loop((dt) => {
        if (!begun || over) return;
        left -= dt;
        if (left <= 0) loseLife('Too slow: the fuse ran out.');
        fill.style.transform = 'scaleX(' + Math.max(0, left / total) + ')';
        fuse.classList.toggle('is-low', left / total < .3);
    });
    ctx.keys(Object.fromEntries([...'12345678'].map((k, i) => [k, () => { const b = grid.children[i]; if (!b) return false; b.click(); return true; }])));

    const first = usable[bag()];
    chain = [first]; used.add(first);
    fillBoard(); draw();
    msg.textContent = 'Tap a word that starts with ' + need().toUpperCase() + '.';
    return {};
}

hpArcade.mount('word-chain', {
    init: (stage, ctx) => play(stage, ctx, false),
    short: (stage, ctx) => play(stage, ctx, true),
});
