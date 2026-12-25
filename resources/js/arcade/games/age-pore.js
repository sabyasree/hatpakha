/* D494: আগে-পরে (Before or After): six "which came first?" pairs and one "put these four in order", the same for
   everyone each day. The round is made and proved on the server (database/arcade/age-pore.php) from the checked list
   of dated events; years are shown only after an answer, with how far apart the two were. */

const unpack = (b64) => JSON.parse(new TextDecoder().decode(Uint8Array.from(atob(b64), (c) => c.charCodeAt(0))));

function play(stage, ctx, brief) {
    const { t, el, digits } = ctx;
    const d = unpack(ctx.data?.q || 'W10=');
    const pairs = brief ? (d.pairs || []).slice(0, 4) : d.pairs || [];
    const four = brief ? [] : d.order || [];
    const steps = pairs.length + (four.length === 4 ? 1 : 0);
    const PAIR = brief ? 25 : 12, SPOT = 7;
    let at = 0, score = 0, right = 0, run = 0, locked = false, picks = [];
    const marks = [];

    ctx.css(`
        .ap { display: grid; gap: .6rem; max-width: 30rem; margin-inline: auto; }
        .ap-body { display: grid; gap: .45rem; }
        .ap-body.is-four .ap-card { min-height: 3.6rem; padding-block: .4rem; font-size: 1.05rem; }
        .ap-dots { display: flex; justify-content: center; gap: .35rem; }
        .ap-dots i { width: 1.5rem; height: .45rem; border-radius: 999px; background: rgba(255,255,255,.25); }
        .ap-dots i.is-now { background: #fff; }
        .ap-dots i.is-good { background: var(--color-sky-light); }
        .ap-dots i.is-bad { background: var(--color-pink); }
        .ap-q { text-align: center; font-family: var(--font-display); font-size: 1.35rem; font-weight: 800; }
        .ap-q small { display: block; font-family: var(--font-sans); font-size: .85rem; font-weight: 400; color: var(--color-peach-light); }
        .ap-card { position: relative; display: grid; width: 100%; min-height: 5.2rem; align-content: center; gap: .15rem; border: 2px solid #fff; border-radius: 1.1rem; background: #fff; color: var(--color-navy); padding: .7rem 1rem .7rem 3rem; text-align: start; font-family: var(--font-serif); font-size: 1.15rem; font-weight: 700; line-height: 1.35; cursor: pointer; transition: transform .12s; }
        .ap-card:active { transform: scale(.98); }
        .ap-card:focus-visible { outline: 3px solid var(--color-peach); outline-offset: 2px; }
        .ap-card > b { position: absolute; inset-inline-start: .7rem; top: 50%; display: grid; width: 1.8rem; height: 1.8rem; place-items: center; transform: translateY(-50%); border: 2px solid var(--color-navy); border-radius: 999px; font-family: var(--font-display); font-size: 1rem; }
        .ap-card > span { font-family: var(--font-display); font-size: 1.05rem; font-weight: 800; color: var(--color-red); }
        .ap-card[disabled] { cursor: default; }
        .ap-card.is-first { background: var(--color-sky-tint); }
        .ap-card.is-miss { background: var(--color-peach-light); }
        .ap-card.is-first > b, .ap-card.is-on > b { border-color: var(--color-red); background: var(--color-red); color: #fff; }
        .ap-or { text-align: center; font-size: .85rem; color: var(--color-peach-light); }
        .ap-why { min-height: 2.9rem; text-align: center; font-size: 1rem; line-height: 1.45; }
        .ap-why b { color: var(--color-peach); }
        .ap-acts { display: flex; justify-content: center; gap: .5rem; min-height: 48px; }
        .ap-acts .hp-arc-k { min-height: 48px; padding-inline: 1.4rem; font-size: 1.05rem; }
        .ap-list { display: grid; gap: .3rem; }
        .ap-list li { display: flex; gap: .6rem; border-radius: .7rem; background: rgba(255,255,255,.1); padding: .35rem .7rem; font-size: .95rem; }
        .ap-list b { flex: none; color: var(--color-peach); font-variant-numeric: tabular-nums; }
    `);

    const dots = el('div', { class: 'ap-dots', 'aria-hidden': 'true' });
    const head = el('p', { class: 'ap-q' });
    const body = el('div', { class: 'ap-body' });
    const why = el('p', { class: 'ap-why', 'aria-live': 'polite' });
    const acts = el('div', { class: 'ap-acts' });
    stage.append(el('div', { class: 'ap' }, [dots, head, body, why, acts]));

    const drawDots = () => dots.replaceChildren(...Array.from({ length: steps }, (_, i) => el('i', { class: marks[i] === true ? 'is-good' : marks[i] === false ? 'is-bad' : i === at ? 'is-now' : '' })));
    const gap = (a, b) => digits(Math.abs(a - b));
    const nextBtn = () => {
        const last = at >= steps - 1;
        const b = el('button', { type: 'button', class: 'hp-arc-k is-red hp-arc-pop', text: last ? t('ফল দেখুন', 'See the result') : t('পরের প্রশ্ন', 'Next'), onclick: () => { at++; show(); } });
        acts.replaceChildren(b);
        b.focus({ preventScroll: true });
    };
    const card = (text, n, onclick) => el('button', { type: 'button', class: 'ap-card', onclick }, [el('b', { text: digits(n) }), text]);

    function showPair() {
        const [ta, ya, tb, yb] = pairs[at];
        head.replaceChildren(t('কোনটা আগে ঘটেছিল?', 'Which came first?'), el('small', { text: t('আগের ঘটনাটায় টোকা দিন', 'Tap the earlier one') }));
        const cards = [card(ta, 1, () => answer(0)), card(tb, 2, () => answer(1))];
        body.className = 'ap-body';
        body.replaceChildren(cards[0], el('p', { class: 'ap-or', text: t('না', 'or') }), cards[1]);
        function answer(i) {
            if (locked) return;
            locked = true; ctx.start();
            const first = ya < yb ? 0 : 1, ok = i === first;
            cards.forEach((c, k) => {
                c.disabled = true;
                c.classList.add(k === first ? 'is-first' : 'is-miss');
                c.append(el('span', { class: ctx.reduced ? '' : 'hp-arc-pop', text: digits(k === 0 ? ya : yb) + (k === first ? t(' · আগে', ' · first') : '') }));
            });
            cards[first].querySelector('b').textContent = '✓';
            if (!ok) { cards[i].querySelector('b').textContent = '✗'; cards[i].classList.add('hp-arc-shake'); }
            mark(ok, PAIR);
            why.replaceChildren(el('b', { text: ok ? t('ঠিক! ', 'Right! ') : t('না। ', 'No. ') }), t('দুটো ঘটনার মাঝে ' + gap(ya, yb) + ' বছরের ফারাক।', gap(ya, yb) + ' years apart.'));
            ctx.announce((ok ? t('ঠিক। ', 'Right. ') : t('ভুল। ', 'Wrong. ')) + (first ? tb : ta) + ' ' + digits(Math.min(ya, yb)) + t(' সালে, অন্যটা ', '; the other in ') + digits(Math.max(ya, yb)));
            nextBtn();
        }
        return answer;
    }

    function showOrder() {
        head.replaceChildren(t('পুরোনো থেকে নতুন সাজান', 'Oldest to newest'), el('small', { text: t('যেটা সবচেয়ে আগে, সেটা থেকে শুরু করে একটা একটা করে টোকা দিন', 'Tap them one by one, earliest first') }));
        const cards = four.map(([text], i) => card(text, '', () => pick(i)));
        const undo = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('শেষটা ফেরান', 'Undo'), disabled: true, onclick: () => { if (locked || !picks.length) return; const i = picks.pop(); cards[i].classList.remove('is-on'); cards[i].querySelector('b').textContent = ''; cards[i].setAttribute('aria-pressed', 'false'); undo.disabled = !picks.length; ctx.sound('tap'); } });
        body.className = 'ap-body is-four';
        body.replaceChildren(...cards);
        acts.replaceChildren(undo);
        cards.forEach((c) => { c.querySelector('b').textContent = ''; c.setAttribute('aria-pressed', 'false'); });
        function pick(i) {
            if (locked || picks.includes(i)) return;
            ctx.start(); ctx.sound('tap'); ctx.haptic(6);
            picks.push(i);
            cards[i].classList.add('is-on'); cards[i].setAttribute('aria-pressed', 'true');
            cards[i].querySelector('b').textContent = digits(picks.length);
            undo.disabled = false;
            if (picks.length === 4) ctx.later(check, 350);
        }
        function check() {
            if (locked) return;
            locked = true;
            const sorted = four.map((e, i) => i).sort((a, b) => four[a][1] - four[b][1]);
            let spots = 0;
            picks.forEach((i, pos) => {
                const ok = sorted[pos] === i;
                if (ok) spots++;
                cards[i].disabled = true;
                cards[i].classList.remove('is-on');
                cards[i].classList.add(ok ? 'is-first' : 'is-miss');
                cards[i].querySelector('b').textContent = ok ? '✓' : '✗';
                cards[i].append(el('span', { class: ctx.reduced ? '' : 'hp-arc-pop', text: digits(four[i][1]) }));
            });
            sorted.forEach((i) => body.append(cards[i]));               // the cards settle into the true order
            const all = spots === 4;
            score += spots * SPOT; if (all) right++;
            marks[at] = all; run = all ? run + 1 : 0;
            ctx.score(score); drawDots();
            ctx.sound(all ? 'win' : spots ? 'good' : 'bad'); ctx.haptic(all ? [15, 30, 15] : 30);
            why.replaceChildren(el('b', { text: all ? t('চারটেই ঠিক জায়গায়! ', 'All four in place! ') : t(digits(spots) + 'টা ঠিক জায়গায়। ', spots + ' in place. ') }), t('উপরে ঠিক ক্রমটা দেখুন।', 'The true order is shown above.'));
            ctx.announce(sorted.map((i) => four[i][0] + ' ' + digits(four[i][1])).join(', '));
            nextBtn();
        }
        return pick;
    }

    function mark(ok, points) {
        marks[at] = ok;
        if (ok) { score += points; right++; run++; ctx.sound(run >= 3 ? 'win' : 'good'); ctx.haptic(15); if (run === 3 || run === 5) ctx.toast(t('পরপর ' + digits(run) + 'টা ঠিক!', run + ' in a row!'), 'is-good'); } else { run = 0; ctx.sound('bad'); ctx.haptic(35); }
        ctx.score(score); drawDots();
    }

    let act = null;
    function show() {
        locked = false; why.textContent = ''; acts.replaceChildren();
        if (at >= steps) return end();
        drawDots();
        act = at < pairs.length ? showPair() : showOrder();
    }
    function end() {
        const full = pairs.length * PAIR + (four.length === 4 ? 4 * SPOT : 0), perfect = score === full;
        // an honest near-miss: said only when one answer was the difference
        const near = !perfect && full - score <= Math.max(PAIR, 2 * SPOT);
        ctx.finish({
            score, won: score >= full * .6, quality: full ? score / full : 0, detail: { right, of: steps },
            title: perfect ? t('সব ক\'টা ঠিক!', 'A perfect round!') : score >= full * .6 ? t('সময়ের হিসেব পাকা!', 'You know your dates!') : t('আজ একটু গুলিয়ে গেল', 'A muddle of dates today'),
            text: t(digits(steps) + 'টা প্রশ্নের ' + digits(right) + 'টা ঠিক' + (near ? ' · আর একটা ঠিক হলেই পুরো নম্বর ছিল!' : ''), right + ' of ' + steps + ' right' + (near ? ' · one more and it was a full score!' : '')),
            share: t(digits(steps) + 'টার মধ্যে ' + digits(right) + 'টা ঠিক', right + ' of ' + steps + ' right'),
            card: t(digits(score) + ' পয়েন্ট', score + ' points'),
        });
    }

    ctx.keys({ 1: () => act?.(0), 2: () => act?.(1), 3: () => at >= pairs.length && act?.(2), 4: () => at >= pairs.length && act?.(3), ArrowUp: () => at < pairs.length && act?.(0), ArrowDown: () => at < pairs.length && act?.(1) });

    if (!steps) { head.textContent = t('আজকের প্রশ্নমালা এখনও তৈরি হয়নি। একটু পরে আসুন।', 'Today\'s round is not ready yet.'); return {}; }
    if (!brief && ctx.played()) {
        // the day's round is done at this level: the answers stay to be read
        head.replaceChildren(t('আজকের প্রশ্নমালা হয়ে গেছে', 'Today\'s round is done'), el('small', { text: t('কাল নতুন প্রশ্ন। আজকের ঘটনাগুলো, সাল ধরে:', 'New questions tomorrow. Today\'s events by year:') }));
        const rows = [...pairs.flatMap(([a, ya, b, yb]) => [[a, ya], [b, yb]]), ...four].sort((x, y) => x[1] - y[1]);
        body.replaceChildren(el('ul', { class: 'ap-list' }, rows.map(([text, year]) => el('li', {}, [el('b', { text: digits(year) }), text]))));
        return {};
    }
    show();
    return {};
}

hpArcade.mount('age-pore', {
    replay: false,                                    // one round a day for each level: the answers have been seen
    init: (stage, ctx) => play(stage, ctx, false),
    short: (stage, ctx) => play(stage, ctx, true),    // পাঁচমিশালি: four pairs, 25 points each
});
