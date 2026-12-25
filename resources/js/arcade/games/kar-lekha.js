/* D494: কার লেখা? (Who Wrote It?): a title or an opening line of a piece published in the magazine; name its writer.
   The day's five questions are read from the magazine's own published pieces on the server
   (database/arcade/kar-lekha.php): nothing is invented. After each answer the piece is named and linked. */

const unpack = (b64) => JSON.parse(new TextDecoder().decode(Uint8Array.from(atob(b64), (c) => c.charCodeAt(0))));

function play(stage, ctx, brief) {
    const { t, el, digits } = ctx;
    const all = unpack(ctx.data?.q || 'W10=');
    const qs = brief ? all.slice(0, 3) : all;
    const EACH = qs.length ? Math.floor(100 / qs.length) : 0;
    let at = 0, score = 0, right = 0, run = 0, locked = false, pick = null;
    const marks = [];

    ctx.css(`
        .kl { display: grid; gap: .6rem; max-width: 30rem; margin-inline: auto; }
        .kl-dots { display: flex; justify-content: center; gap: .35rem; }
        .kl-dots i { width: 1.6rem; height: .45rem; border-radius: 999px; background: rgba(255,255,255,.25); }
        .kl-dots i.is-now { background: #fff; }
        .kl-dots i.is-good { background: var(--color-sky-light); }
        .kl-dots i.is-bad { background: var(--color-pink); }
        .kl-ask { text-align: center; font-size: .95rem; color: var(--color-peach-light); }
        .kl-clue { position: relative; margin: 0; border-radius: 1.1rem; background: var(--color-peach-light); color: var(--color-navy); padding: 1.1rem 1rem 1rem 2.6rem; font-family: var(--font-serif); font-size: 1.3rem; font-weight: 700; line-height: 1.5; }
        .kl-clue::before { content: '“'; position: absolute; inset-inline-start: .7rem; top: .2rem; font-size: 2.6rem; line-height: 1; color: var(--color-red); }
        .kl-clue.is-title { text-align: center; padding-inline: 1rem; font-size: 1.55rem; }
        .kl-clue.is-title::before { content: none; }
        .kl-opts { display: grid; gap: .45rem; }
        .kl-opts.is-six { grid-template-columns: 1fr 1fr; }
        .kl-opts .hp-arc-k { width: 100%; min-height: 50px; justify-content: flex-start; gap: .5rem; padding: .3rem .8rem; text-align: start; font-size: 1.05rem; line-height: 1.25; background: #fff; }
        .kl-opts .hp-arc-k[disabled] { opacity: 1; }
        .kl-opts .hp-arc-k.is-right { background: var(--color-sky-tint); }
        .kl-opts .hp-arc-k.is-wrong { background: var(--color-pink); }
        .kl-opts .hp-arc-k.is-rest { opacity: .45; }
        .kl-opts .hp-arc-k b { flex: none; width: 1.2rem; }
        .kl-why { min-height: 3.2rem; text-align: center; line-height: 1.45; }
        .kl-why b { color: var(--color-peach); }
        .kl-why a { display: inline-flex; min-height: 44px; align-items: center; font-weight: 700; color: var(--color-sky-light); text-decoration: underline; }
        .kl-acts { display: flex; justify-content: center; min-height: 48px; }
        .kl-acts .hp-arc-k { min-height: 48px; padding-inline: 1.4rem; font-size: 1.05rem; }
        .kl-list { display: grid; gap: .35rem; }
        .kl-list li { border-radius: .7rem; background: rgba(255,255,255,.1); padding: .4rem .7rem; }
        .kl-list a { color: var(--color-sky-light); font-weight: 700; text-decoration: underline; }
    `);

    const dots = el('div', { class: 'kl-dots', 'aria-hidden': 'true' });
    const ask = el('p', { class: 'kl-ask' });
    const clue = el('blockquote', { class: 'kl-clue' });
    const opts = el('div', { class: 'kl-opts' });
    const why = el('p', { class: 'kl-why', 'aria-live': 'polite' });
    const acts = el('div', { class: 'kl-acts' });
    stage.append(el('div', { class: 'kl' }, [dots, ask, clue, opts, why, acts]));

    const drawDots = () => dots.replaceChildren(...qs.map((_, i) => el('i', { class: marks[i] === true ? 'is-good' : marks[i] === false ? 'is-bad' : i === at ? 'is-now' : '' })));
    const about = (q) => '‘' + q.title + '’ (' + q.kind + (q.year ? ', ' + digits(q.year) : '') + ')';

    function show() {
        locked = false; why.textContent = ''; acts.replaceChildren();
        if (at >= qs.length) return end();
        const q = qs[at];
        drawDots();
        ask.textContent = q.line ? t('এই লাইন দিয়ে শুরু হওয়া লেখাটা কার?', 'Whose piece opens with this line?') : t('এই লেখাটা কার?', 'Who wrote this piece?');
        clue.className = 'kl-clue' + (q.line ? '' : ' is-title') + (ctx.reduced ? '' : ' hp-arc-pop');
        clue.textContent = q.clue;
        opts.className = 'kl-opts' + (q.options.length > 4 ? ' is-six' : '');
        const buttons = q.options.map((name, i) => el('button', { type: 'button', class: 'hp-arc-k', onclick: () => answer(i) }, [el('b', { text: digits(i + 1) }), name]));
        opts.replaceChildren(...buttons);
        pick = answer;
        function answer(i) {
            if (locked || i >= buttons.length) return;
            locked = true; ctx.start();
            const ok = i === q.right;
            buttons.forEach((b, k) => {
                b.disabled = true;
                b.classList.add(k === q.right ? 'is-right' : k === i ? 'is-wrong' : 'is-rest');
                if (k === q.right) b.querySelector('b').textContent = '✓';
                else if (k === i) { b.querySelector('b').textContent = '✗'; b.classList.add('hp-arc-shake'); }
            });
            marks[at] = ok;
            if (ok) { score += EACH; right++; run++; ctx.sound(run >= 3 ? 'win' : 'good'); ctx.haptic(15); if (run === 3) ctx.toast(t('পরপর তিনটে ঠিক!', 'Three in a row!'), 'is-good'); } else { run = 0; ctx.sound('bad'); ctx.haptic(35); }
            ctx.score(score); drawDots();
            // the answer and its piece, with the way to read it (a new tab: the round stays where it is)
            why.replaceChildren(el('b', { text: (ok ? t('ঠিক! ', 'Right! ') : t('না। ', 'No. ')) + q.options[q.right] }), t(': ', ': ') + about(q) + ' ',
                el('a', { href: q.url, target: '_blank', rel: 'noopener', text: t('লেখাটা পড়ুন ↗', 'Read it ↗') }));
            ctx.announce((ok ? t('ঠিক। ', 'Right. ') : t('ভুল। ', 'Wrong. ')) + t('লেখক ', 'By ') + q.options[q.right] + ', ' + q.title);
            const last = at >= qs.length - 1;
            const next = el('button', { type: 'button', class: 'hp-arc-k is-red hp-arc-pop', text: last ? t('ফল দেখুন', 'See the result') : t('পরের প্রশ্ন', 'Next'), onclick: () => { at++; show(); } });
            acts.replaceChildren(next);
            next.focus({ preventScroll: true });
        }
    }

    function end() {
        const full = EACH * qs.length;
        ctx.finish({
            score, won: right * 2 > qs.length, quality: full ? score / full : 0, stars: right === qs.length ? 3 : right >= qs.length - 1 ? 2 : 1, detail: { right, of: qs.length },
            title: right === qs.length ? t('সব লেখককে চিনেছেন!', 'You knew every writer!') : right * 2 > qs.length ? t('হাতপাখার পাকা পাঠক!', 'A true reader of the magazine!') : t('নতুন লেখকদের সঙ্গে আলাপ হল', 'You met some new writers'),
            text: t(digits(qs.length) + 'টা লেখার ' + digits(right) + 'টার লেখককে চিনেছেন' + (right === qs.length - 1 ? ' · আর একটা হলেই সব ক\'টা!' : ''), right + ' of ' + qs.length + ' writers named' + (right === qs.length - 1 ? ' · one more for a full round!' : '')),
            share: t(digits(qs.length) + 'টার মধ্যে ' + digits(right) + 'জন লেখককে চিনেছি', right + ' of ' + qs.length + ' writers named'),
            card: t(digits(score) + ' পয়েন্ট', score + ' points'),
        });
    }

    ctx.keys(Object.fromEntries([1, 2, 3, 4, 5, 6].map((k) => [k, () => pick?.(k - 1)])));

    if (!qs.length) { ask.textContent = t('আজকের প্রশ্নগুলো এখনও তৈরি হয়নি। একটু পরে আসুন।', 'Today\'s questions are not ready yet.'); clue.remove(); return {}; }
    if (!brief && ctx.played()) {
        // done for today at this level: the five pieces stay, to be read
        ask.textContent = t('আজকের প্রশ্নগুলো হয়ে গেছে। কাল নতুন লেখা। আজ যে লেখাগুলো এসেছিল:', 'Done for today. The pieces that were asked:');
        clue.remove();
        opts.replaceChildren(el('ul', { class: 'kl-list' }, qs.map((q) => el('li', {}, [el('a', { href: q.url, text: q.title }), ' · ' + q.options[q.right]]))));
        return {};
    }
    show();
    return {};
}

hpArcade.mount('kar-lekha', {
    replay: false,                                    // one round a day for each level: the answers have been seen
    init: (stage, ctx) => play(stage, ctx, false),
    short: (stage, ctx) => play(stage, ctx, true),    // পাঁচমিশালি: three questions
});
