/* D494: যুক্তাক্ষর গড়ো (Build the Conjunct). A real word is shown with one conjunct lit; the player taps, in order,
   the letters that join into it (রক্ত: ক + ত). Now and then the question is turned round: the letters are given and
   the conjunct is picked from four. Endless: three mistakes end the run; it gets harder on a fixed curve (said on the
   page). The conjuncts and words are the day's part of the checked list (database/arcade/juktakkhor-goro.php). */

const HASANT = '\u09CD';
// letters that are easy to mistake for one another: the wrong tiles of the later questions
const LOOK = { ন: 'ণঞঙ', ণ: 'নঞঙ', ঞ: 'ণনঙ', ঙ: 'ঞণন', শ: 'ষস', ষ: 'শস', স: 'শষ', য: 'জষ', জ: 'যঝ', ব: 'রভ', র: 'বড', ত: 'থদ', থ: 'তধ', দ: 'ধত', ধ: 'দথ', ক: 'খগ', গ: 'ঘক', চ: 'ছজ', ট: 'ঠড', ড: 'টঢ', প: 'ফব', ম: 'সন', ল: 'নণ', হ: 'ঙথ', ভ: 'বত', ফ: 'পক' };

const game = (short) => function (stage, ctx) {
    const { t, el, digits } = ctx;
    const items = [];
    (ctx.data?.items || []).forEach(([c, ...words]) => words.forEach((word) => items.push({ c, parts: c.split(HASANT), word })));
    const two = items.filter((i) => i.parts.length === 2), three = items.filter((i) => i.parts.length > 2);
    const conjuncts = [...new Set(items.map((i) => i.c))];
    const letters = [...new Set(items.flatMap((i) => i.parts))];
    const nextTwo = ctx.bag('two', two.length), nextThree = three.length ? ctx.bag('three', three.length) : null;
    const rnd = ctx.random();

    ctx.css(`
        .jg { display: grid; gap: .6rem; margin-inline: auto; max-width: 26rem; }
        .jg-hud { display: flex; min-height: 1.8rem; align-items: center; justify-content: space-between; font-weight: 800; }
        .jg-lives { letter-spacing: .15rem; color: var(--color-pink); }
        .jg-run { border-radius: 999px; background: var(--color-red); padding: .05rem .7rem; color: #fff; }
        .jg-clock { font-variant-numeric: tabular-nums; color: var(--color-peach); }
        .jg-card { border: 2px solid var(--color-peach); border-radius: 1.2rem; background: rgba(255,255,255,.06); padding: .6rem .4rem .8rem; text-align: center; }
        .jg-q { font-size: .95rem; color: var(--color-peach-light); }
        .jg-word { font-family: var(--font-serif); font-size: 2.7rem; font-weight: 700; line-height: 1.6; }
        .jg-word b { color: var(--color-peach); }
        .jg-eq { display: flex; min-height: 4rem; flex-wrap: wrap; align-items: center; justify-content: center; gap: .4rem; font-size: 1.5rem; font-weight: 800; }
        .jg-slot { display: inline-flex; min-width: 3.4rem; height: 3.4rem; align-items: center; justify-content: center; border: 2px dashed var(--color-peach); border-radius: .8rem; padding: 0 .3rem; font-family: var(--font-serif); font-size: 1.9rem; line-height: 1; }
        .jg-slot.is-set { border-style: solid; background: var(--color-paper); color: var(--color-navy); }
        .jg-slot.is-c { min-width: 4.2rem; border: 2px solid #fff; background: var(--color-red); color: #fff; }
        .jg-slot.is-bad { border-style: solid; background: var(--color-pink); color: var(--color-navy); }
        .jg-fuse { height: .45rem; overflow: hidden; border-radius: 999px; background: rgba(255,255,255,.18); }
        .jg-fuse i { display: block; height: 100%; background: var(--color-peach); transform-origin: left; }
        .jg-tray { display: grid; grid-template-columns: repeat(3, 1fr); gap: .5rem; }
        .jg-tray.is-4 { grid-template-columns: 1fr 1fr; }
        .jg-tray .hp-arc-k { min-height: 64px; font-size: 2.1rem; }
        .jg-msg { min-height: 1.6rem; text-align: center; font-weight: 700; color: var(--color-peach); }
    `);

    let since = 0, quick = 0;
    let score = 0, lives = 3, streak = 0, top = 0, asked = 0, right = 0, lock = false, over = false, q = null, fuseId = 0, clock = null;
    const livesEl = el('span', { class: 'jg-lives' }), runEl = el('span', { class: 'jg-run', hidden: true }), clockEl = el('span', { class: 'jg-clock' });
    const ask = el('p', { class: 'jg-q' }), wordEl = el('p', { class: 'jg-word', lang: 'bn' }), eq = el('div', { class: 'jg-eq', 'aria-live': 'polite' });
    const fuse = el('i'), fuseBox = el('div', { class: 'jg-fuse', hidden: true, 'aria-hidden': 'true' }, [fuse]);
    const tray = el('div', { class: 'jg-tray' }), msg = el('p', { class: 'jg-msg', role: 'status' });
    stage.append(el('div', { class: 'jg' }, [el('div', { class: 'jg-hud' }, [livesEl, runEl, clockEl]), el('div', { class: 'jg-card' }, [ask, wordEl, eq]), fuseBox, tray, msg]));
    const hit = ctx.milestones([100, 250, 500, 1000, 2000]);
    const mult = () => (streak >= 10 ? 3 : streak >= 5 ? 2 : 1);
    const hud = () => {
        livesEl.textContent = '●'.repeat(lives) + '○'.repeat(3 - lives);
        livesEl.setAttribute('aria-label', t('বাকি সুযোগ ' + digits(lives), lives + ' chances left'));
        runEl.hidden = streak < 2;
        runEl.textContent = t('টানা ' + digits(streak), streak + ' in a row') + (mult() > 1 ? ' ×' + digits(mult()) : '');
        ctx.score(score);
    };
    const slot = (text, cls = '') => el('span', { class: 'jg-slot ' + cls, text });
    const drawEq = (filled, bad) => {
        const kids = [];
        q.it.parts.forEach((p, i) => { if (i) kids.push('+'); kids.push(slot(i < filled || q.reverse ? p : '', (i < filled || q.reverse ? 'is-set' : '') + (bad && !q.reverse ? ' is-bad' : ''))); });
        kids.push('=', slot(q.reverse && !q.done ? '?' : q.it.c, q.reverse && !q.done ? '' : 'is-c' + (q.done && !bad && !ctx.reduced ? ' hp-arc-pop' : '')));
        eq.replaceChildren(...kids);
    };
    const wrongLetters = (parts, n, close) => {
        const out = [];
        const add = (ch) => { if (ch && !parts.includes(ch) && !out.includes(ch) && out.length < n) out.push(ch); };
        if (close) rnd.shuffle(parts.flatMap((p) => [...(LOOK[p] || '')])).forEach(add);
        rnd.shuffle(letters).forEach(add);
        return out;
    };

    function next() {
        if (over) return;
        const stageNow = asked;
        asked++;
        since = Date.now();
        if (stageNow === 6) ctx.toast(t('এবার উল্টো প্রশ্নও আসবে', 'Now the question is sometimes turned round'));
        if (stageNow === 12) ctx.toast(t('কাছাকাছি চেহারার অক্ষর মিশছে', 'Look-alike letters join in'));
        if (stageNow === 18 && nextThree) ctx.toast(t('এবার তিন অক্ষরের যুক্তাক্ষর!', 'Now conjuncts of three letters!'));
        if (stageNow === 24) ctx.toast(t('এবার সময় বাঁধা', 'Now against the clock'));
        const it = nextThree && stageNow >= 18 && stageNow % 3 === 0 ? three[nextThree()] : two[nextTwo()];
        q = { it, reverse: stageNow >= 6 && rnd() < .35, pos: 0, done: false };
        lock = false;
        // the word, with the whole letter that holds the conjunct lit (never cut inside a letter)
        const cl = ctx.clusters(it.word), at = cl.findIndex((c) => c.includes(it.c));
        wordEl.replaceChildren(...cl.map((c, i) => (i === at && !q.reverse ? el('b', { text: c }) : c)));
        wordEl.hidden = q.reverse;
        ask.textContent = q.reverse ? t('এই অক্ষরগুলো জুড়লে কোন যুক্তাক্ষর?', 'Which conjunct do these letters make?') : t('রঙিন যুক্তাক্ষরে কোন কোন অক্ষর? পরপর টিপুন', 'Which letters join into the lit conjunct? Tap them in order');
        msg.textContent = '';
        drawEq(0);
        let opts;
        if (q.reverse) {
            const near = rnd.shuffle(conjuncts.filter((c) => c !== it.c && c.split(HASANT).some((p) => it.parts.includes(p))));
            opts = rnd.shuffle([it.c, ...[...near, ...rnd.shuffle(conjuncts.filter((c) => c !== it.c && !near.includes(c)))].slice(0, 3)]);
        } else {
            const size = stageNow < 12 ? 4 : 6, uniq = [...new Set(it.parts)];
            opts = rnd.shuffle([...uniq, ...wrongLetters(it.parts, size - uniq.length, stageNow >= 12)]);
        }
        tray.className = 'jg-tray' + (opts.length <= 4 ? ' is-4' : '');
        tray.replaceChildren(...opts.map((o) => el('button', { type: 'button', class: 'hp-arc-k', lang: 'bn', text: o, onclick: (e) => tap(o, e.currentTarget) })));
        ctx.announce(q.reverse ? it.parts.join(' + ') : it.word + ': ' + it.c);
        // from the 25th question each one has a fuse: 10 seconds, down to 6
        clearTimeout(fuseId);
        fuseBox.hidden = stageNow < 24;
        if (stageNow >= 24) {
            const secs = Math.max(6, 10 - Math.floor((stageNow - 24) / 6));
            fuse.style.transition = 'none'; fuse.style.transform = 'scaleX(1)'; void fuse.offsetWidth;
            fuse.style.transition = 'transform ' + secs + 's linear'; fuse.style.transform = 'scaleX(0)';
            fuseId = ctx.later(() => miss(null, t('সময় শেষ', 'Out of time')), secs * 1000);
        }
    }
    function tap(o, btn) {
        if (lock || over) return;
        ctx.start();
        if (short && !clock) clock = ctx.timer(50, (left) => { clockEl.textContent = digits(left); }, end);
        if (q.reverse ? o === q.it.c : o === q.it.parts[q.pos]) {
            if (!q.reverse && ++q.pos < q.it.parts.length) { ctx.sound('tap'); ctx.haptic(8); drawEq(q.pos); return; }
            lock = true; q.done = true; clearTimeout(fuseId);
            streak++; top = Math.max(top, streak); right++;
            // answered inside three seconds: five more (D496: an adult reader had nothing to hurry for until question 25)
            const fast = asked > 1 && Date.now() - since <= 3000;
            const pts = 10 * mult() + (fast ? 5 : 0);
            if (fast) quick++;
            score += pts;
            btn.classList.add('is-good');
            drawEq(q.it.parts.length);
            wordEl.hidden = false;
            msg.textContent = '+' + digits(pts) + (fast ? t(' · চটপট!', ' · quick!') : '') + (q.reverse ? ' · ' + t('যেমন: ', 'as in ') + q.it.word : '');
            ctx.sound('good'); ctx.haptic(15); hud(); hit(score);
            ctx.later(next, short ? 550 : 750);
        } else miss(btn);
    }
    function miss(btn, why) {
        if (lock || over) return;
        lock = true; q.done = true; clearTimeout(fuseId);
        lives--; streak = 0;
        if (btn) { btn.classList.add('is-bad'); if (!ctx.reduced) btn.classList.add('hp-arc-shake'); }
        drawEq(q.it.parts.length, true);
        wordEl.hidden = false;
        // the right answer is always shown: this is how the conjunct is learnt
        msg.textContent = (why ? why + ' · ' : '') + q.it.c + ' = ' + q.it.parts.join(' + ') + ' (' + q.it.word + ')';
        ctx.sound('bad'); ctx.haptic(40); hud();
        ctx.announce(msg.textContent);
        ctx.later(lives > 0 ? next : end, 1700);
    }
    function end() {
        if (over) return;
        over = true; clearTimeout(fuseId);
        const marks = [80, 250, 600], stars = marks.filter((m) => score >= m).length, to = marks.find((m) => score < m);
        ctx.finish({
            score, won: score > 0, stars, quality: Math.min(1, score / 600), detail: { right, top },
            title: stars >= 3 ? t('যুক্তাক্ষরের ওস্তাদ!', 'A master of conjuncts!') : right ? t(digits(right) + 'টা যুক্তাক্ষর গড়লেন', right + ' conjuncts built') : t('এ বার হল না', 'Not this time'),
            text: t('পরপর সবচেয়ে বেশি ' + digits(top) + 'টা ঠিক' + (quick ? ', ' + digits(quick) + 'টা চটপট' : '') + '।', 'Best run: ' + top + ' in a row' + (quick ? ', ' + quick + ' quick' : '') + '.') + (to && score ? t(' আর ' + digits(to - score) + ' পয়েন্টে আরও একটা তারা!', ' ' + (to - score) + ' more points for another star!') : ''),
            share: t(digits(right) + 'টা যুক্তাক্ষর গড়েছি', right + ' conjuncts built'),
            card: t(digits(right) + 'টা যুক্তাক্ষর', right + ' conjuncts'),
        });
    }

    ctx.keys({ '*': (e) => { const b = /^[1-6]$/.test(e.key) && tray.children[e.key - 1]; if (!b) return false; b.click(); } });
    if (!two.length) { msg.textContent = t('আজকের তালিকা পাওয়া গেল না।', 'Today\'s list did not arrive.'); return {}; }
    hud(); next();
    return {};
};

hpArcade.mount('juktakkhor-goro', { init: game(false), short: game(true) });
