/* D494: বানান গোয়েন্দা (Spelling Detective). Three cases a day: a line of words, exactly one of them misspelt; tap it.
   Found at the first tap: the case's full points; at the second: half; two wrong taps: the answer is shown, no points.
   After every case the right spelling and its reason are shown (from the checked বানান যাচাই lists). The day's lines
   are dealt on the server through the ledger (database/arcade/banan-goyenda.php): the same for everyone. "পথ": sixty
   numbered stages of three cases, with stars. A day's first result is the one that counts; again is practice. */

hpArcade.mount('banan-goyenda', {
    init(stage, ctx) {
        const { t, el, digits } = ctx;
        const decode = (b64) => JSON.parse(new TextDecoder().decode(Uint8Array.from(atob(b64), (c) => c.charCodeAt(0))));
        const cases = (ctx.data?.cases || []).map((c) => (c.k ? { w: c.w, ...decode(c.k) } : c));
        const share = Math.floor(100 / Math.max(1, cases.length));
        const worth = (i) => (i === cases.length - 1 ? 100 - share * (cases.length - 1) : share);

        ctx.css(`
            .bg { display: grid; gap: .6rem; margin-inline: auto; max-width: 26rem; }
            .bg-top { display: flex; min-height: 1.8rem; align-items: center; justify-content: space-between; font-weight: 800; color: var(--color-peach); }
            .bg-dots { display: flex; gap: .3rem; }
            .bg-dots i { width: .85rem; height: .85rem; border: 2px solid var(--color-peach); border-radius: 50%; }
            .bg-dots i.is-2 { background: var(--color-peach); }
            .bg-dots i.is-1 { background: linear-gradient(90deg, var(--color-peach) 50%, transparent 50%); }
            .bg-dots i.is-0 { border-color: var(--color-pink); background: var(--color-pink); }
            .bg-q { color: var(--color-peach-light); }
            .bg-line { display: flex; flex-wrap: wrap; justify-content: center; gap: .5rem; border: 2px solid var(--color-peach); border-radius: 1.2rem; background: rgba(255,255,255,.06); padding: .7rem .5rem; }
            .bg-line .hp-arc-k { min-height: 52px; padding: 0 .7rem; font-size: 1.45rem; }
            .bg-line .hp-arc-k[disabled] { opacity: 1; box-shadow: none; }
            .bg-line .hp-arc-k.is-clear { border-style: dashed; background: none; color: var(--color-peach-light); }
            .bg-line .hp-arc-k.is-found { border-color: #fff; background: var(--color-red); color: #fff; text-decoration: line-through; text-decoration-thickness: 2px; }
            .bg-note { min-height: 6.2rem; text-align: center; }
            .bg-note b s { font-weight: 400; color: var(--color-peach-light); }
            .bg-note b { display: block; font-family: var(--font-serif); font-size: 1.9rem; line-height: 1.5; color: var(--color-peach); }
            .bg-note small { display: block; font-size: 1rem; color: var(--color-peach-light); }
            .bg-note p { font-weight: 700; }
            .bg-next { justify-self: center; min-width: 12rem; min-height: 52px; font-family: var(--font-sans); font-size: 1.1rem; }
        `);

        let no = 0, score = 0, firsts = 0, found = 0, tries = 0, open = false, over = false;
        const marks = [];
        const noEl = el('span'), dots = el('span', { class: 'bg-dots', 'aria-hidden': 'true' });
        const line = el('div', { class: 'bg-line', lang: 'bn' }), note = el('div', { class: 'bg-note', role: 'status' });
        const nextBtn = el('button', { type: 'button', class: 'hp-arc-k is-red bg-next', hidden: true, onclick: () => next() });
        stage.append(el('div', { class: 'bg' }, [el('div', { class: 'bg-top' }, [noEl, dots]), el('p', { class: 'bg-q', text: t('একটা শব্দের বানান ভুল। কোনটা?', 'One word is misspelt. Which?') }), line, note, nextBtn]));

        const hud = () => {
            noEl.textContent = t('কেস ' + digits(no + 1) + ' / ' + digits(cases.length), 'Case ' + (no + 1) + ' / ' + cases.length);
            dots.replaceChildren(...cases.map((c, i) => el('i', { class: marks[i] === undefined ? '' : 'is-' + marks[i] })));
            ctx.score(score);
        };
        function show() {
            const c = cases[no];
            tries = 0; open = true;
            note.replaceChildren();
            nextBtn.hidden = true;
            line.replaceChildren(...c.w.map((w, i) => el('button', { type: 'button', class: 'hp-arc-k' + (ctx.reduced ? '' : ' hp-arc-pop'), text: w, onclick: (e) => tap(i, e.currentTarget) })));
            hud();
            ctx.announce(c.w.join(', '));
        }
        function close(points, head) {
            const c = cases[no];
            open = false;
            score += points;
            marks[no] = points === worth(no) ? 2 : points ? 1 : 0;
            [...line.children].forEach((b, i) => { b.disabled = true; b.classList.remove('hp-arc-pop'); b.classList.add(i === c.i ? 'is-found' : 'is-clear'); });
            note.replaceChildren(el('p', { text: head }), el('b', { lang: 'bn' }, [el('s', { text: c.w[c.i] }), ' → ' + c.r]), el('small', { text: c.n || '' }));      // the mistake beside the right form: the reason is read against both
            nextBtn.textContent = no === cases.length - 1 ? t('ফল দেখুন', 'See the result') : t('পরের কেস →', 'Next case →');
            nextBtn.hidden = false;
            hud();
            ctx.announce(head + ' ' + c.r + '. ' + (c.n || ''));
            nextBtn.focus({ preventScroll: true });
        }
        function tap(i, btn) {
            if (!open || over || btn.disabled) return;
            ctx.start();
            const c = cases[no];
            tries++;
            if (i === c.i) {
                const points = tries === 1 ? worth(no) : Math.round(worth(no) / 2);
                found++; if (tries === 1) firsts++;
                ctx.sound('good'); ctx.haptic(15);
                return close(points, t('ধরা পড়েছে! +' + digits(points) + ' · ঠিক বানান:', 'Caught! +' + points + ' · the right spelling:'));
            }
            btn.disabled = true; btn.classList.remove('hp-arc-pop'); btn.classList.add('is-clear');
            if (!ctx.reduced) btn.classList.add('hp-arc-shake');
            ctx.sound('bad'); ctx.haptic(40);
            if (tries >= 2) return close(0, t('এ যাত্রা পালাল। ভুলটা ছিল "' + c.w[c.i] + '"; ঠিক বানান:', 'It got away. The wrong one was "' + c.w[c.i] + '"; the right spelling:'));
            note.replaceChildren(el('p', { text: t('"' + c.w[i] + '" ঠিকই আছে। আর একবার দেখুন (এবার অর্ধেক পয়েন্ট)।', '"' + c.w[i] + '" is right. Look again (half the points now).') }));
            ctx.announce(note.textContent);
        }
        function next() {
            if (open || over) return;
            if (++no < cases.length) return show();
            over = true;
            const n = cases.length;
            ctx.finish({
                score, won: score >= 50, quality: score / 100, stars: score >= 100 ? 3 : score >= 65 ? 2 : found ? 1 : 0, detail: { found, firsts },
                title: firsts === n ? t('পাকা গোয়েন্দা!', 'A sharp detective!') : found === n ? t('সব ক\'টা ধরা পড়েছে', 'Every one caught') : found ? t(digits(n) + 'টার মধ্যে ' + digits(found) + 'টা ধরেছেন', found + ' of ' + n + ' caught') : t('আজ সব পালাল', 'They all got away today'),
                text: firsts === n ? t('তিনটেই প্রথম টোকায়।', 'All at the first tap.') : t(digits(firsts) + 'টা প্রথম টোকায়' + (firsts === n - 1 && found === n ? '; আর একটা হলেই তিন তারা ছিল!' : '।'), firsts + ' at the first tap' + (firsts === n - 1 && found === n ? '; one more and it was three stars!' : '.')),
                share: t(digits(n) + 'টা ভুল বানানের ' + digits(found) + 'টা ধরেছি, ' + digits(firsts) + 'টা প্রথম টোকায়', found + ' of ' + n + ' misspellings caught, ' + firsts + ' at the first tap'),
                card: t(digits(found) + 'টা ভুল বানান ধরেছি', found + ' misspellings caught'),
            });
        }

        ctx.keys({ Enter: () => { if (nextBtn.hidden || document.activeElement === nextBtn) return false; next(); }, '*': (e) => { const b = /^[1-9]$/.test(e.key) && line.children[e.key - 1]; if (!b) return false; b.click(); } });
        if (!cases.length) { note.textContent = t('আজকের কেস পাওয়া গেল না।', 'Today\'s cases did not arrive.'); return {}; }
        show();
        return {};
    },
});
