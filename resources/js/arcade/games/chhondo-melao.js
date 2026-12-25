/* D494: ছন্দ মেলাও (Find the Rhyme). A word is shown; tap the word that rhymes with it. As the run goes on the
   question changes shape: four tiles, then "pick both", then "which one does not rhyme?", then a fuse and words
   that sound close. Endless: three mistakes end the run. Rhymes are by sound; the groups are the day's part of the
   checked list (database/arcade/chhondo-melao.php), where every word belongs to one sound only. */

const game = (short) => function (stage, ctx) {
    const { t, el, digits } = ctx;
    const groups = (ctx.data?.groups || []).map(([end, ...words]) => ({ end, words }));
    const cues = groups.flatMap((g, gi) => g.words.map((w) => ({ w, gi })));
    const nextCue = ctx.bag('cue', cues.length);
    const rnd = ctx.random();

    ctx.css(`
        .cm { display: grid; gap: .6rem; margin-inline: auto; max-width: 26rem; }
        .cm-hud { display: flex; min-height: 1.8rem; align-items: center; justify-content: space-between; font-weight: 800; }
        .cm-lives { letter-spacing: .15rem; color: var(--color-pink); }
        .cm-run { border-radius: 999px; background: var(--color-red); padding: .05rem .7rem; color: #fff; }
        .cm-clock { font-variant-numeric: tabular-nums; color: var(--color-peach); }
        .cm-card { border: 2px solid var(--color-pink); border-radius: 1.2rem; background: rgba(255,255,255,.06); padding: .6rem .4rem .7rem; text-align: center; }
        .cm-q { font-weight: 700; color: var(--color-peach); }
        .cm-word { font-family: var(--font-serif); font-size: 2.8rem; font-weight: 700; line-height: 1.5; }
        .cm-fuse { height: .45rem; overflow: hidden; border-radius: 999px; background: rgba(255,255,255,.18); }
        .cm-fuse i { display: block; height: 100%; background: var(--color-peach); transform-origin: left; }
        .cm-opts { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; }
        .cm-opts.is-3 { grid-template-columns: 1fr; }
        .cm-opts .hp-arc-k { min-height: 60px; padding: 0 .2rem; font-size: 1.6rem; }
        .cm-opts .hp-arc-k.is-good { background: var(--color-peach); }
        .cm-opts .hp-arc-k.is-good[disabled], .cm-opts .hp-arc-k.is-bad[disabled] { opacity: 1; }
        .cm-msg { min-height: 3.1rem; text-align: center; font-weight: 700; color: var(--color-peach-light); }
        .cm-msg b { font-family: var(--font-serif); font-size: 1.15rem; color: var(--color-peach); }
    `);

    let score = 0, lives = 3, streak = 0, top = 0, asked = 0, right = 0, lock = false, over = false, q = null, fuseId = 0, clock = null;
    const livesEl = el('span', { class: 'cm-lives' }), runEl = el('span', { class: 'cm-run', hidden: true }), clockEl = el('span', { class: 'cm-clock' });
    const ask = el('p', { class: 'cm-q' }), wordEl = el('p', { class: 'cm-word', lang: 'bn' });
    const fuse = el('i'), fuseBox = el('div', { class: 'cm-fuse', hidden: true, 'aria-hidden': 'true' }, [fuse]);
    const opts = el('div', { class: 'cm-opts' }), msg = el('p', { class: 'cm-msg', role: 'status' });
    stage.append(el('div', { class: 'cm' }, [el('div', { class: 'cm-hud' }, [livesEl, runEl, clockEl]), el('div', { class: 'cm-card' }, [ask, wordEl]), fuseBox, opts, msg]));
    const hit = ctx.milestones([100, 250, 500, 1000, 2000]);
    const mult = () => (streak >= 10 ? 3 : streak >= 5 ? 2 : 1);
    const hud = () => {
        livesEl.textContent = '●'.repeat(lives) + '○'.repeat(3 - lives);
        livesEl.setAttribute('aria-label', t('বাকি সুযোগ ' + digits(lives), lives + ' chances left'));
        runEl.hidden = streak < 2;
        runEl.textContent = t('টানা ' + digits(streak), streak + ' in a row') + (mult() > 1 ? ' ×' + digits(mult()) : '');
        ctx.score(score);
    };
    // words that do not rhyme with this group; `close`: from sounds that end on the same letter (জল / জাল / ফুল) first
    const outsiders = (gi, n, close) => {
        const last = groups[gi].end.slice(-1);
        const others = rnd.shuffle(groups.map((g, i) => i).filter((i) => i !== gi));
        const order = close ? [...others.filter((i) => groups[i].end.slice(-1) === last), ...others.filter((i) => groups[i].end.slice(-1) !== last)] : others;
        return order.slice(0, n).map((i) => rnd.pick(groups[i].words));
    };
    const verse = (gi, cue) => { const w = groups[gi].words; return [cue, ...rnd.shuffle(w.filter((x) => x !== cue)).slice(0, 3)].join(' · '); };

    function next() {
        if (over) return;
        const n = asked++;
        if (n === 5) ctx.toast(t('এবার চারটে শব্দ', 'Four words now'));
        if (n === 11) ctx.toast(t('নতুন: দুটোই বাছুন', 'New: pick both'));
        if (n === 17) ctx.toast(t('নতুন: কোনটা মেলে না?', 'New: which one does not rhyme?'));
        if (n === 23) ctx.toast(t('এবার সময় বাঁধা', 'Now against the clock'));
        const cue = cues[nextCue()], size = groups[cue.gi].words.length, mates = rnd.shuffle(groups[cue.gi].words.filter((w) => w !== cue.w));
        const roll = rnd();
        const type = n >= 17 && size >= 4 && roll < .3 ? 'odd' : n >= 11 && size >= 3 && roll < .65 ? 'all' : 'one';
        const close = n >= 23 || (n >= 11 && rnd() < .5);
        let good, bad;
        if (type === 'odd') { bad = mates.slice(0, 3); good = outsiders(cue.gi, 1, close); }
        else if (type === 'all') { good = mates.slice(0, 2); bad = outsiders(cue.gi, 4, close); }
        else { good = mates.slice(0, 1); bad = outsiders(cue.gi, n < 5 ? 2 : 3, close); }
        q = { cue, type, good: new Set(good), found: 0, done: false };
        lock = false;
        ask.textContent = type === 'odd' ? t('কোনটা এর সঙ্গে মেলে না?', 'Which one does NOT rhyme with it?') : type === 'all' ? t('যে দুটো ছন্দে মেলে, দুটোই বাছুন', 'Pick both words that rhyme with it') : t('কোনটা ছন্দে মেলে?', 'Which one rhymes with it?');
        wordEl.textContent = cue.w;
        if (!ctx.reduced) { wordEl.classList.remove('hp-arc-pop'); void wordEl.offsetWidth; wordEl.classList.add('hp-arc-pop'); }
        msg.textContent = '';
        const list = rnd.shuffle([...good, ...bad]);
        opts.className = 'cm-opts' + (list.length === 3 ? ' is-3' : '');
        opts.replaceChildren(...list.map((w) => el('button', { type: 'button', class: 'hp-arc-k', lang: 'bn', text: w, onclick: (e) => tap(w, e.currentTarget) })));
        ctx.announce(cue.w + '. ' + ask.textContent);
        clearTimeout(fuseId);
        fuseBox.hidden = n < 23;
        if (n >= 23) {
            const secs = Math.max(5, 9 - Math.floor((n - 23) / 6));
            fuse.style.transition = 'none'; fuse.style.transform = 'scaleX(1)'; void fuse.offsetWidth;
            fuse.style.transition = 'transform ' + secs + 's linear'; fuse.style.transform = 'scaleX(0)';
            fuseId = ctx.later(() => miss(null, t('সময় শেষ', 'Out of time')), secs * 1000);
        }
    }
    const reveal = () => [...opts.children].forEach((b) => { if (q.good.has(b.textContent)) b.classList.add('is-good'); b.disabled = true; });
    const say = (head) => msg.replaceChildren(head + ' ', el('br'), el('b', { lang: 'bn', text: verse(q.cue.gi, q.cue.w) }));
    function tap(w, btn) {
        if (lock || over || btn.disabled) return;
        ctx.start();
        if (short && !clock) clock = ctx.timer(50, (left) => { clockEl.textContent = digits(left); }, end);
        if (!q.good.has(w)) return miss(btn);
        btn.classList.add('is-good'); btn.disabled = true;
        if (q.type === 'all' && ++q.found < 2) { ctx.sound('tap'); ctx.haptic(8); msg.textContent = t('আর একটা', 'One more'); return; }
        lock = true; q.done = true; clearTimeout(fuseId);
        streak++; top = Math.max(top, streak); right++;
        const pts = (q.type === 'all' ? 20 : 10) * mult();
        score += pts;
        reveal();
        say('+' + digits(pts) + (q.type === 'odd' ? t(' · বাকিরা মেলে:', ' · the others rhyme:') : ''));
        ctx.sound('good'); ctx.haptic(15); hud(); hit(score);
        ctx.later(next, short ? 600 : 900);
    }
    function miss(btn, why) {
        if (lock || over) return;
        lock = true; q.done = true; clearTimeout(fuseId);
        lives--; streak = 0;
        if (btn) { btn.classList.add('is-bad'); if (!ctx.reduced) btn.classList.add('hp-arc-shake'); }
        reveal();
        say((why ? why + ' · ' : '') + t('ছন্দে মেলে:', 'These rhyme:'));
        ctx.sound('bad'); ctx.haptic(40); hud();
        ctx.announce(msg.textContent);
        ctx.later(lives > 0 ? next : end, 1900);
    }
    function end() {
        if (over) return;
        over = true; clearTimeout(fuseId);
        const marks = [100, 300, 800], stars = marks.filter((m) => score >= m).length, to = marks.find((m) => score < m);
        ctx.finish({
            score, won: score > 0, stars, quality: Math.min(1, score / 800), detail: { right, top },
            title: stars >= 3 ? t('ছন্দের জাদুকর!', 'A wizard of rhyme!') : right ? t(digits(right) + 'টা মিল ধরেছেন', right + ' rhymes found') : t('এ বার হল না', 'Not this time'),
            text: t('পরপর সবচেয়ে বেশি ' + digits(top) + 'টা ঠিক।', 'Best run: ' + top + ' in a row.') + (to && to - score <= 40 ? t(' আর ' + digits(to - score) + ' পয়েন্টে আরও একটা তারা!', ' ' + (to - score) + ' more points for another star!') : ''),
            share: t(digits(right) + 'টা ছন্দের মিল ধরেছি', right + ' rhymes found'),
            card: t(digits(right) + 'টা ছন্দের মিল', right + ' rhymes'),
        });
    }

    ctx.keys({ '*': (e) => { const b = /^[1-6]$/.test(e.key) && opts.children[e.key - 1]; if (!b) return false; b.click(); } });
    if (groups.length < 8) { msg.textContent = t('আজকের শব্দ পাওয়া গেল না।', 'Today\'s words did not arrive.'); return {}; }
    hud(); next();
    return {};
};

hpArcade.mount('chhondo-melao', { init: game(false), short: game(true) });
