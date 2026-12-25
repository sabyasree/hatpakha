/* D494: Type Sprint: type the words shown, fast and clean, for a minute. The result is words a minute (five right
   letters = one word) and accuracy. A real text field takes the typing, so a phone's own keyboard and a physical
   keyboard both work; a wrong letter never counts as typed (it is counted as a mistake, the word shakes, and the player
   carries on), so there is nothing to delete. The day's 300 words come from the server (database/arcade/type-sprint.php). */

let rounds = 0;      // rounds begun on this page: from the second one the field takes the focus by itself

function play(stage, ctx, secs) {
    const { el } = ctx;
    const sets = ctx.data.sets.map((packed) => [...atob(packed)].reverse().join('').split(','));
    const bags = sets.map((set, i) => ctx.bag('w' + i, set.length));
    const hit = ctx.milestones([10, 20, 30, 40, 50, 60]);
    // the marks: a physical keyboard 15 / 30 / 50 words a minute; thumbs on a phone's keyboard 12 / 22 / 32.
    // Which one it was is decided by the run itself: a touch screen whose letters did not come from real keys.
    const KEYS = [15, 30, 50], THUMBS = [12, 22, 32];
    const coarse = Boolean(window.matchMedia?.('(pointer: coarse)').matches);
    let realKeys = 0;
    const marks = () => (coarse && realKeys < hits / 2 ? THUMBS : KEYS);
    // the best run so far on this phone, second by second (right letters typed by then): the run is shown against it
    const ghost = ctx.store.get('ghost' + secs, null), trail = [];
    const tier = (n) => (n < 8 ? 0 : n < 20 ? 1 : 2);
    const NEWS = { 8: 'Five-letter words now', 20: 'Long words now' };

    ctx.css(`
        .tsp { display: grid; grid-template-columns: minmax(0, 1fr); gap: .6rem; }
        .tsp-top { display: grid; grid-template-columns: auto 1fr auto; align-items: center; gap: .6rem; font-weight: 800; }
        .tsp-time { min-width: 2.6rem; font-family: var(--font-display); font-size: 1.6rem; font-variant-numeric: tabular-nums; }
        .tsp-bar { height: 1rem; overflow: hidden; border: 2px solid #fff; border-radius: 999px; background: var(--color-navy); }
        .tsp-bar i { display: block; height: 100%; background: var(--color-peach); transform-origin: 0 50%; transition: transform 1s linear; }
        .tsp-acc { white-space: nowrap; border-radius: 999px; background: var(--color-peach-light); padding: .1rem .7rem; color: var(--color-navy); }
        .tsp-lane { display: grid; gap: .3rem; justify-items: center; border: 3px dashed var(--color-peach-deep); border-radius: 1.2rem; padding: .9rem .4rem .6rem; }
        .tsp-word { display: flex; min-height: 3.4rem; align-items: center; font-family: var(--font-display); font-size: clamp(2rem, 11vw, 2.9rem); font-weight: 800; letter-spacing: .04em; line-height: 1; }
        .tsp-word span { border-bottom: 4px solid transparent; padding: 0 1px; color: #fff; }
        .tsp-word .is-done { color: var(--color-peach); }
        .tsp-word .is-next { border-color: var(--color-red); }
        .tsp-word .is-miss { border-radius: .3rem; background: var(--color-pink); color: var(--color-navy); }
        .tsp-after { min-height: 1.5rem; font-weight: 700; letter-spacing: .03em; color: var(--color-sky-light); }
        .tsp-msg { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach); }
        .tsp-lane { position: relative; }
        .tsp-lane:focus-within { border-style: solid; border-color: #fff; box-shadow: 0 0 0 3px var(--color-sky-light); }
        .tsp-in { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; border-radius: 1.2rem; background: none; opacity: 0; font-size: 1.2rem; -webkit-user-select: text; user-select: text; }
        .tsp-tap { border-radius: 999px; background: var(--color-red); padding: .15rem 1rem; font-weight: 800; color: #fff; }
        .tsp-lane:focus-within .tsp-tap { visibility: hidden; }
        .tsp-live { display: flex; justify-content: center; align-items: baseline; gap: .5rem; }
        .tsp-race { display: block; min-height: 1.3em; text-align: center; font-size: .85rem; opacity: .8; }
        .tsp-race.is-up { color: var(--color-peach); opacity: 1; }
        .tsp-live b { font-family: var(--font-display); font-size: 2.6rem; line-height: 1; font-variant-numeric: tabular-nums; color: var(--color-peach); }
        @media (prefers-reduced-motion: reduce) { .tsp-bar i { transition: none; } }
    `);

    let word = '', queue = [], typed = 0, done = 0, hits = 0, misses = 0, clean = 0, over = false, clock = null, left = secs, seen = 0, composing = false;

    const time = el('span', { class: 'tsp-time', role: 'timer', 'aria-label': 'Seconds left', text: secs });
    const fill = el('i');
    const acc = el('span', { class: 'tsp-acc', text: '100% right' });
    const wordEl = el('p', { class: 'tsp-word', 'aria-live': 'polite' });
    const after = el('p', { class: 'tsp-after', 'aria-hidden': 'true' });
    const msg = el('p', { class: 'tsp-msg' });
    const live = el('b', { text: '0' });
    const race = el('small', { class: 'tsp-race' });
    const input = el('input', { class: 'tsp-in', type: 'text', inputmode: 'text', enterkeyhint: 'done', autocomplete: 'off', autocorrect: 'off', autocapitalize: 'none', spellcheck: 'false', 'aria-label': 'Type the word here' });
    const tapHint = el('p', { class: 'tsp-tap', 'aria-hidden': 'true', text: 'Tap here and type' });
    stage.append(el('div', { class: 'tsp' }, [
        el('div', { class: 'tsp-top' }, [time, el('div', { class: 'tsp-bar' }, [fill]), acc]),
        el('div', { class: 'tsp-lane' }, [wordEl, after, tapHint, input]),
        msg,
        el('p', { class: 'tsp-live' }, [live, 'words a minute']),
        race,
    ]));

    const pull = () => { const t = tier(done + queue.length); return sets[t][bags[t]()]; };
    function draw(miss) {
        wordEl.replaceChildren(...[...word].map((c, i) => el('span', { class: i < typed ? 'is-done' : i === typed ? (miss ? 'is-miss' : 'is-next') : '', text: c })));
        wordEl.setAttribute('aria-label', word);
        after.textContent = queue.join('   ');
    }
    function nextWord() {
        while (queue.length < 3) queue.push(pull());
        word = queue.shift(); typed = 0;
        queue.push(pull());
        draw();
    }
    const wpm = () => { const t = Math.max(1, clock ? secs - left : 1); return Math.round(hits / 5 * 60 / t); };
    function begin() {
        if (clock) return;
        ctx.start();
        clock = ctx.timer(secs, (now) => {
            left = now;
            time.textContent = now;
            fill.style.transform = 'scaleX(' + Math.max(0, (now - 1) / secs) + ')';
            if (secs - now >= 3) { live.textContent = wpm(); ctx.score(wpm()); }
            trail[secs - now] = hits;
            const then = ghost?.[secs - now];
            if (then != null && secs - now >= 5) {
                const by = Math.round((hits - then) / 5);
                race.textContent = by > 0 ? by + (by === 1 ? ' word' : ' words') + ' ahead of your best run' : by < 0 ? -by + (by === -1 ? ' word' : ' words') + ' behind your best run' : 'Level with your best run';
                race.classList.toggle('is-up', by > 0);
            }
        }, end);
    }
    /* The field is read as a stream and never rewritten while a word is being typed: a phone keyboard that is still
       composing a word would put its letters back. Only what was added since the last look counts; a wrong letter is
       counted and skipped. The field's own text is not shown (the big word is the display); it is emptied between
       words once it has grown long. */
    function onInput() {
        if (over) return;
        const raw = input.value.toLowerCase();
        if (raw.length <= seen) { seen = raw.length; return; }
        const fresh = raw.slice(seen).replace(/[^a-z]/g, '');
        seen = raw.length;
        if (!fresh) return;
        begin();
        let miss = false, finished = false;
        for (const c of fresh) {
            if (c !== word[typed]) { misses++; miss = true; clean = -1; continue; }
            typed++; hits++; miss = false;
            if (typed < word.length) continue;
            done++; clean++; finished = true;
            msg.textContent = NEWS[done] || (clean >= 3 ? clean + ' clean words in a row' : '');
            if (NEWS[done]) ctx.announce(NEWS[done]);
            hit(done);
            nextWord();
        }
        acc.textContent = Math.round(hits / (hits + misses) * 100) + '% right';
        // emptied between words; while a phone keyboard is still composing, only once it has grown long
        if (finished && (!composing || input.value.length > 40)) { input.value = ''; seen = 0; }
        draw(miss);
        if (miss) {
            ctx.sound('bad'); ctx.haptic(25);
            if (!ctx.reduced) { wordEl.classList.remove('hp-arc-shake'); void wordEl.offsetWidth; wordEl.classList.add('hp-arc-shake'); }
        } else if (finished) {
            ctx.sound('good'); ctx.haptic(8);
            if (!ctx.reduced) { wordEl.classList.remove('hp-arc-pop'); void wordEl.offsetWidth; wordEl.classList.add('hp-arc-pop'); }
        } else ctx.sound('tap');
    }
    function end() {
        if (over) return;
        over = true;
        input.blur(); input.disabled = true;
        const score = Math.round(hits / 5 * 60 / secs), total = hits + misses, pct = total ? Math.round(hits / total * 100) : 0;
        const STARS = marks(), thumbs = STARS === THUMBS;
        const stars = STARS.filter((s) => score >= s).length, to = STARS.find((s) => score < s);
        live.textContent = score;
        trail[secs] = hits;
        if (!ghost || hits > (ghost[secs] ?? 0)) ctx.store.set('ghost' + secs, trail);
        ctx.finish({
            score, won: score >= STARS[0], stars, quality: Math.min(1, score / STARS[2]), detail: { words: done, accuracy: pct, thumbs },
            title: stars === 3 ? 'Flying fingers!' : stars === 2 ? 'Quick and steady!' : stars === 1 ? 'Nicely typed' : 'Time is up',
            text: pct + '% accuracy: ' + done + (done === 1 ? ' word' : ' words') + ' finished, ' + misses + (misses === 1 ? ' wrong key' : ' wrong keys') + '.' + (to ? ' ' + (to - score) + (to - score === 1 ? ' more word' : ' more words') + ' a minute for the next star' + (thumbs ? ' (phone keyboard marks: ' + THUMBS.join(', ') + ').' : '.') : ''),
            share: score + ' words a minute at ' + pct + '% accuracy',
            card: score + ' words a minute, ' + pct + '% accuracy',
        });
    }

    ctx.on(input, 'input', onInput);
    ctx.on(input, 'keydown', (e) => { if (e.key === 'Enter') e.preventDefault(); if (e.key.length === 1 && e.keyCode !== 229) realKeys++; });
    ctx.on(input, 'compositionstart', () => { composing = true; });
    ctx.on(input, 'compositionend', () => { composing = false; });
    // a tap can put the caret anywhere in the unseen text: the field starts empty again whenever it gets or loses the focus
    const reset = () => { input.value = ''; seen = 0; };
    ctx.on(input, 'blur', () => { reset(); if (clock && !over) { tapHint.textContent = 'Tap here to keep typing'; msg.textContent = 'The clock is running!'; } });
    ctx.on(input, 'focus', () => { reset(); if (clock && !over) msg.textContent = ''; });
    ctx.on(input, 'click', () => { try { input.setSelectionRange(input.value.length, input.value.length); } catch (e) { /* fine */ } });
    // a physical keyboard: any letter typed elsewhere on the page goes to the strip
    ctx.keys({ '*': (e) => { if (!over && /^[a-zA-Z]$/.test(e.key)) input.focus({ preventScroll: true }); return false; } });
    nextWord();
    msg.textContent = 'The minute starts with your first letter.';
    // a mouse-and-keyboard computer: ready to type at once. After "Play again" on any device: the field takes the
    // focus back in the same tap, so a phone's keyboard stays open
    if (rounds++ || window.matchMedia?.('(pointer: fine)').matches) { input.focus({ preventScroll: true }); ctx.later(() => { if (!over && document.activeElement !== input) input.focus({ preventScroll: true }); }, 80); }
    return { destroy() { input.blur(); } };
}

hpArcade.mount('type-sprint', {
    init: (stage, ctx) => play(stage, ctx, 60),
    short: (stage, ctx) => play(stage, ctx, 45),
});
