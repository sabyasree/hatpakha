/* D494, rebuilt after the play-test: Word Chain: every word starts with the last letter of the one before, and the
   player builds it from seven letter tiles (the first is that letter, already placed). Longer words pay more, a word
   that ends on the gold tile pays double, and whatever letter it ends on is the next first letter: so every word is
   a choice. The fuse burns; three lives. The chain is drawn as a chain: the links made so far trail off behind the
   live word, whose last letter wears a red ring.
   The day's racks, each with every word it accepts, come from the server (database/arcade/word-chain.php). */

const PAY = { 3: 3, 4: 5, 5: 8, 6: 12, 7: 17 };

function play(stage, ctx, shortRound) {
    const { el } = ctx;
    const open = (s) => [...atob(s)].reverse().join('');
    const racks = JSON.parse(open(ctx.data.r)), firsts = open(ctx.data.first).split(',');
    const chance = ctx.random();
    const hit = ctx.milestones(shortRound ? [50] : [40, 120, 240, 400, 600]);
    const STARS = shortRound ? [15, 30, 50] : [40, 120, 240];
    // the curve: gold from the 5th link, four letters from the 10th, a shorter fuse from the 16th
    const plan = (n) => ({ gold: n >= 4, min: n >= 9 ? 4 : 3, secs: shortRound ? 60 : n < 15 ? 24 : Math.max(10, 24 - (n - 14)) });
    const NEWS = { 4: 'New: a gold tile. End your word on it for double points', 9: 'From now on: four letters or more', 15: 'The fuse gets shorter with every link now' };
    const queue = {};
    const nextRack = (c) => {
        if (!queue[c] || !queue[c].length) queue[c] = chance.shuffle([...racks[c]]);
        const [l, g, common, other] = queue[c].pop().split('|');
        return { tiles: chance.shuffle([...l]).map((ch, id) => ({ c: ch, id })), gold: g, common: common ? common.split(',') : [], ok: new Set((common + ',' + other).split(',')) };
    };

    ctx.css(`
        .wch { display: grid; grid-template-columns: minmax(0, 1fr); gap: .5rem; }
        .wch-top { display: flex; align-items: center; justify-content: space-between; gap: .6rem; font-weight: 800; }
        .wch-n { border-radius: 999px; background: var(--color-peach-light); padding: .1rem .7rem; color: var(--color-navy); }
        .wch-lives { display: flex; gap: .25rem; }
        .wch-lives i { width: .95rem; height: .95rem; border: 2px solid #fff; border-radius: 50%; background: var(--color-red); }
        .wch-lives i.is-gone { background: none; border-style: dashed; opacity: .6; }
        .wch-trail { display: flex; min-height: 1.8rem; align-items: center; justify-content: flex-end; overflow: hidden; white-space: nowrap; }
        .wch-trail span { flex: none; margin-left: -.35rem; border: 2px solid var(--color-peach-deep); border-radius: 999px; padding: 0 .7rem; font-size: .9rem; font-weight: 700; color: var(--color-peach-light); opacity: .55; }
        .wch-trail span:last-child { opacity: .9; }
        .wch-now { display: flex; justify-content: center; align-items: center; gap: .1rem; min-height: 3.4rem; border: 3px solid var(--color-peach); border-radius: 999px; background: var(--color-peach-light); font-family: var(--font-display); font-size: 1.9rem; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; color: var(--color-navy); }
        .wch-now b { display: grid; width: 2.6rem; height: 2.6rem; place-items: center; margin-left: .15rem; border: 3px solid #fff; border-radius: 50%; background: var(--color-red); color: #fff; box-shadow: 0 0 0 2px var(--color-navy); }
        .wch-fuse { height: .8rem; overflow: hidden; border: 2px solid #fff; border-radius: 999px; background: var(--color-navy); }
        .wch-fuse i { display: block; height: 100%; background: var(--color-peach); transform-origin: 0 50%; }
        .wch-fuse.is-low i { background: var(--color-red); }
        .wch-msg { min-height: 2.9rem; display: grid; place-items: center; text-align: center; font-weight: 700; line-height: 1.3; color: var(--color-peach); }
        .wch-word { display: flex; min-height: 3.3rem; width: 100%; align-items: center; justify-content: center; gap: .2rem; padding: 0; border-bottom: 3px solid var(--color-peach); font-family: var(--font-display); font-size: 2rem; font-weight: 800; text-transform: uppercase; color: #fff; }
        .wch-word b { display: grid; width: 2.5rem; height: 2.5rem; place-items: center; border: 2px solid #fff; border-radius: 50%; background: var(--color-red); color: #fff; }
        .wch-word span { min-width: 1.5rem; text-align: center; }
        .wch-word i { font-family: var(--font-sans); font-size: .95rem; font-style: normal; font-weight: 400; text-transform: none; color: var(--color-peach-light); }
        .wch-word.is-good { color: var(--color-peach); }
        .wch-rack { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: .35rem; }
        .wch-rack .hp-arc-k { position: relative; min-width: 0; height: 3.4rem; padding: 0; border-radius: .9rem; background: var(--color-peach-light); font-family: var(--font-display); font-size: 1.7rem; font-weight: 800; text-transform: uppercase; transition: transform .12s, opacity .12s; }
        .wch-rack .hp-arc-k:active { transform: scale(.9); }
        .wch-rack .hp-arc-k.is-used { opacity: .18; transform: scale(.82); box-shadow: none; }
        .wch-rack .hp-arc-k.is-gold { border: 3px double var(--color-navy); background: var(--color-peach); box-shadow: 0 0 0 2px #fff; }
        .wch-rack .hp-arc-k.is-gold::after { content: '×2'; position: absolute; top: -.55rem; right: -.2rem; border-radius: 999px; background: #fff; padding: 0 .3rem; font-family: var(--font-sans); font-size: .7rem; font-weight: 800; color: var(--color-navy); }
        .wch-acts { display: grid; grid-template-columns: 1fr 1fr 1.4fr; gap: .5rem; }
        .wch-acts .hp-arc-k { min-height: 50px; font-size: 1rem; }
        @media (max-width: 359px) { .wch-rack { grid-template-columns: repeat(3, minmax(0, 1fr)); } .wch-rack .hp-arc-k { height: 3rem; } .wch-msg { min-height: 2.6rem; font-size: .92rem; } }
        @media (prefers-reduced-motion: reduce) { .wch-rack .hp-arc-k { transition: none; } }
    `);

    let chain = [], used = new Set(), rack = null, picked = [], score = 0, lives = 3, over = false, begun = false, busy = false;
    let left = 24, total = 24, longest = '', bestGain = 0, golds = 0, clock = shortRound ? 60 : 0;

    const count = el('span', { class: 'wch-n' });
    const livesBox = el('span', { class: 'wch-lives', role: 'img' });
    const trail = el('p', { class: 'wch-trail', 'aria-hidden': 'true' });
    const nowEl = el('p', { class: 'wch-now', 'aria-live': 'polite' });
    const fill = el('i'), fuse = el('div', { class: 'wch-fuse', role: 'img', 'aria-label': 'Time for this link' }, [fill]);
    const msg = el('p', { class: 'wch-msg', 'aria-live': 'polite' });
    const wordEl = el('button', { type: 'button', class: 'wch-word', onclick: () => back() });
    const rackEl = el('div', { class: 'wch-rack', role: 'group', 'aria-label': 'Letter tiles' });
    const delBtn = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: '⌫ Back', onclick: () => back() });
    const mixBtn = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: 'Shuffle', onclick: () => { if (over || busy) return; rack.tiles = chance.shuffle(rack.tiles); ctx.sound('tap'); draw(); } });
    const goBtn = el('button', { type: 'button', class: 'hp-arc-k is-red', text: 'Enter', onclick: () => enter() });
    stage.append(el('div', { class: 'wch' }, [el('div', { class: 'wch-top' }, [count, livesBox]), trail, nowEl, fuse, msg, wordEl, rackEl, el('div', { class: 'wch-acts' }, [delBtn, mixBtn, goBtn])]));

    const need = () => { const w = chain[chain.length - 1]; return w[w.length - 1]; };
    const links = () => chain.length - 1;
    const made = () => need() + picked.map((x) => x.c).join('');
    const say = (text) => { msg.textContent = text; };

    function deal() {
        const p = plan(links());
        // a letter nothing starts with (X): the chain jumps to a new word
        if (!racks[need()]) {
            const w = chance.pick(firsts.filter((x) => !used.has(x)).length ? firsts.filter((x) => !used.has(x)) : firsts);
            say('Hardly anything starts with ' + need().toUpperCase() + ': the chain jumps to ' + w.toUpperCase() + '.');
            chain.push(w); used.add(w);
        }
        rack = nextRack(need());
        picked = []; busy = false;
        if (!shortRound) total = left = p.secs;
        draw();
    }
    function draw() {
        const w = chain[chain.length - 1], p = plan(links()), n = links();
        count.textContent = n + (n === 1 ? ' link' : ' links');
        livesBox.replaceChildren(...[0, 1, 2].map((i) => el('i', { class: i < lives ? '' : 'is-gone' })));
        livesBox.setAttribute('aria-label', lives + (lives === 1 ? ' life left' : ' lives left'));
        trail.replaceChildren(...chain.slice(-5, -1).map((x) => el('span', { text: x })));
        nowEl.replaceChildren(w.slice(0, -1), el('b', { text: w[w.length - 1] }));
        nowEl.setAttribute('aria-label', w + '. Your word starts with ' + need().toUpperCase());
        wordEl.classList.remove('is-good');
        wordEl.replaceChildren(el('b', { text: need() }), ...(picked.length ? picked.map((x) => el('span', { text: x.c })) : [el('i', { text: p.min === 3 ? 'three letters or more' : 'four letters or more' })]));
        wordEl.setAttribute('aria-label', 'Your word: ' + made().toUpperCase() + '. Tap to take back the last letter.');
        rackEl.replaceChildren(...rack.tiles.map((x) => {
            const gold = p.gold && x.c === rack.gold;
            return el('button', { type: 'button', class: 'hp-arc-k' + (gold ? ' is-gold' : '') + (picked.includes(x) ? ' is-used' : ''), text: x.c, 'aria-label': x.c.toUpperCase() + (gold ? ', gold: a word ending here scores double' : ''), disabled: over || picked.includes(x), onclick: () => pick(x) });
        }));
        [delBtn, mixBtn, goBtn].forEach((b) => { b.disabled = over; });
    }
    function pick(x) {
        if (over || busy || picked.includes(x)) return;
        start();
        picked.push(x);
        ctx.sound('tap'); ctx.haptic(6);
        draw();
    }
    function back() {
        if (over || busy || !picked.length) return;
        picked.pop();
        ctx.sound('tap');
        draw();
    }
    function start() {
        if (begun) return;
        begun = true; ctx.start(); ctx.score(0);
    }
    function nope(text) {
        ctx.sound('bad'); ctx.haptic(30); say(text); ctx.announce(text);
        wordEl.classList.remove('hp-arc-shake'); void wordEl.offsetWidth; wordEl.classList.add('hp-arc-shake');
        busy = true;
        ctx.later(() => { busy = false; picked = []; if (!over) draw(); }, 380);
    }
    function enter() {
        if (over || busy) return;
        start();
        const w = made(), p = plan(links());
        if (w.length < p.min) return nope(p.min === 3 ? 'Three letters or more, please.' : 'Four letters or more now.');
        if (used.has(w)) return nope(w.toUpperCase() + ' is already a link of this chain.');
        if (!rack.ok.has(w)) return ctx.refused(w), nope('"' + w.toUpperCase() + '" is not on our word list.');
        const gold = p.gold && w[w.length - 1] === rack.gold, fast = left > total / 2;
        const gain = PAY[Math.min(7, w.length)] * (gold ? 2 : 1) + (fast && !shortRound ? 2 : 0);
        score += gain;
        if (gold) golds++;
        if (gain > bestGain) bestGain = gain;
        if (w.length > longest.length) longest = w;
        chain.push(w); used.add(w);
        ctx.sound(gold || w.length >= 6 ? 'win' : 'good'); ctx.haptic(gold ? [15, 30, 15] : 12);
        wordEl.classList.add('is-good');
        const n = links();
        // a longer everyday word the tiles held: said only when there was one
        const more = rack.common.filter((x) => x.length > w.length && !used.has(x)).sort((a, b) => b.length - a.length)[0];
        const line = '+' + gain + (gold ? ' · gold: double!' : '') + (fast && !shortRound ? ' · quick' : '') + (w.length >= 6 ? ' · a long one!' : '');
        deal();
        say(NEWS[n] && !shortRound ? NEWS[n] : line + (more && w.length < 5 ? ' (' + more.toUpperCase() + ' was there too)' : ''));
        if (NEWS[n] && !shortRound) ctx.announce(NEWS[n]); else ctx.announce(w + ', plus ' + gain);
        if (!ctx.reduced) { nowEl.classList.remove('hp-arc-pop'); void nowEl.offsetWidth; nowEl.classList.add('hp-arc-pop'); }
        ctx.score(score); hit(score);
    }
    function timeout() {
        const fit = rack.common.filter((x) => x.length >= plan(links()).min && !used.has(x)).sort((a, b) => b.length - a.length)[0];
        lives--;
        ctx.sound('bad'); ctx.haptic(40);
        if (lives <= 0) { say('The fuse ran out.' + (fit ? ' ' + fit.toUpperCase() + ' would have fitted.' : '')); return end(); }
        deal();
        say('The fuse ran out' + (fit ? ': ' + fit.toUpperCase() + ' would have fitted' : '') + '. New tiles.' + (lives === 1 ? ' One life left!' : ''));
    }
    function end() {
        if (over) return;
        over = true;
        draw();
        const n = links(), stars = STARS.filter((s) => score >= s).length, to = STARS.find((s) => score < s);
        ctx.finish({
            score: shortRound ? Math.min(100, score * 2) : score, won: score >= STARS[0], stars, quality: Math.min(1, score / STARS[2]), detail: { links: n, golds },
            title: stars === 3 ? 'An unbreakable chain!' : stars === 2 ? 'A strong chain!' : stars === 1 ? 'A good chain' : 'The chain broke',
            text: 'A chain of ' + n + (n === 1 ? ' link' : ' links') + (longest ? ', longest word ' + longest.toUpperCase() + ', best link +' + bestGain : '') + '.' + (to ? ' ' + (to - score) + (to - score === 1 ? ' more point' : ' more points') + ' for the next star.' : ''),
            share: 'a word chain of ' + n + (n === 1 ? ' link' : ' links'),
            card: 'A chain of ' + n + (n === 1 ? ' link' : ' links'),
        });
    }

    ctx.loop((dt) => {
        if (!begun || over) return;
        if (shortRound) {
            clock -= dt;
            fill.style.transform = 'scaleX(' + Math.max(0, clock / 60) + ')';
            fuse.classList.toggle('is-low', clock < 10);
            if (clock <= 0) end();
            return;
        }
        left -= dt;
        fill.style.transform = 'scaleX(' + Math.max(0, left / total) + ')';
        fuse.classList.toggle('is-low', left / total < .3);
        if (left <= 0) timeout();
    });
    ctx.keys({
        Enter: () => enter(), Backspace: () => back(), Escape: () => { if (!busy) { picked = []; draw(); } },
        '*': (e) => {
            if (!/^[a-zA-Z]$/.test(e.key)) return false;
            const x = rack.tiles.find((y) => y.c === e.key.toLowerCase() && !picked.includes(y));
            if (x) pick(x);
            return true;
        },
    });

    const first = chance.pick(firsts);
    chain = [first]; used.add(first);
    deal();
    say('Build a word that starts with ' + need().toUpperCase() + ', then press Enter.');
    if (ctx.test) stage.hp = { rack: () => rack, need, links, plan };
    return {};
}

hpArcade.mount('word-chain', {
    init: (stage, ctx) => play(stage, ctx, false),
    short: (stage, ctx) => play(stage, ctx, true),
});
