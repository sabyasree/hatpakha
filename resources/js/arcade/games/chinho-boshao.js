/* D494: চিহ্ন বসাও (Place the Signs): the sums are there, the signs are not. Put + − × ÷ back so each line is true.
   The lines come from the server (database/arcade/chinho-boshao.php), each kept only when exactly one choice of
   signs works. This file is the play: pick a gap (the first is picked for you), tap a sign; a full line is checked
   at once. Keys: + - * / fill, Backspace empties, arrows move. */

const play = (lines) => (stage, ctx) => {
    const { t, el, digits } = ctx;
    const SIGN = { '+': '+', '-': '−', '*': '×', '/': '÷' };
    const NAME = { '+': t('যোগ', 'plus'), '-': t('বিয়োগ', 'minus'), '*': t('গুণ', 'times'), '/': t('ভাগ', 'divided by') };
    const puzzle = ctx.data || { rows: [], ops: ['+', '-'] };
    ctx.css(`
        .cb { display: grid; gap: .55rem; max-width: 27rem; margin-inline: auto; }
        .cb-tip { text-align: center; font-weight: 700; color: var(--color-peach); min-height: 1.5rem; }
        .cb-rows { display: grid; gap: .5rem; min-width: 0; }
        .cb > * { min-width: 0; }
        .cb-row { display: flex; align-items: center; justify-content: center; gap: clamp(.15rem, 1.4vw, .45rem); border: 2px solid transparent; border-radius: 1rem; background: rgba(255,255,255,.07); padding: .35rem .3rem; font-family: var(--font-display); font-size: clamp(1.25rem, 6vw, 1.7rem); font-variant-numeric: tabular-nums; }
        .cb-row.is-now { border-color: var(--color-peach); }
        .cb-row.is-ok { background: var(--color-sky-tint); color: var(--color-navy); }
        .cb-row b { min-width: 1.1em; text-align: center; }
        .cb-row.is-4 { gap: clamp(1px, .8vw, .4rem); padding-inline: 0; font-size: clamp(1.1rem, 5.5vw, 1.6rem); }
        .cb-row.is-4 .cb-gap { width: 44px; }
        .cb-row.is-4 b { min-width: 0; }
        .cb-row.is-4 .cb-r { padding-inline: .3rem; }
        .cb-row .cb-eq { opacity: .7; }
        .cb-row .cb-r { border-radius: 999px; background: var(--color-peach); padding: .1rem .6rem; color: var(--color-navy); }
        .cb-row.is-ok .cb-r { background: var(--color-navy); color: #fff; }
        .cb-gap { width: clamp(44px, 12vw, 48px); min-width: 0; height: 46px; flex: none; border: 2px dashed var(--color-peach); border-radius: .7rem; background: transparent; padding: 0; font: inherit; color: #fff; }
        .cb-gap.is-full { border-style: solid; border-color: var(--color-navy); background: var(--color-paper); color: var(--color-navy); }
        .cb-gap[aria-pressed="true"] { border: 3px solid #fff; background: var(--color-red); color: #fff; }
        .cb-row.is-ok .cb-gap { display: inline-flex; align-items: center; justify-content: center; height: 46px; border: 0; background: transparent; color: var(--color-red-deep); width: 1.2em; }
        .cb-keys { display: grid; grid-auto-flow: column; grid-auto-columns: 1fr; gap: .5rem; margin-top: .3rem; }
        .cb-keys .hp-arc-k { min-height: 60px; background: var(--color-peach); font-family: var(--font-display); font-size: 2rem; }
        .cb-keys .hp-arc-k.is-soft { background: #fff; font-size: 1rem; }
    `);
    const rows = puzzle.rows.slice(0, lines).map((r) => ({ n: r.n, r: r.r, o: r.n.slice(1).map(() => null), ok: false }));
    let at = [0, 0], wrong = 0, over = false, busy = false, clearNow = null;

    const value = (n, o) => {
        const terms = [n[0]], signs = [];
        for (let i = 0; i < o.length; i++) {
            const last = terms.length - 1, next = n[i + 1];
            if (o[i] === '*') terms[last] *= next;
            else if (o[i] === '/') { if (!next || terms[last] % next) return null; terms[last] /= next; }
            else { signs.push(o[i]); terms.push(next); }
        }
        return terms.reduce((a, x, i) => (i ? (signs[i - 1] === '+' ? a + x : a - x) : x), 0);
    };

    const tip = el('p', { class: 'cb-tip', 'aria-live': 'polite' });
    const list = el('div', { class: 'cb-rows' });
    const keys = el('div', { class: 'cb-keys', role: 'group', 'aria-label': t('চিহ্ন', 'Signs') });
    stage.append(el('div', { class: 'cb' }, [tip, list, keys]));
    const left = () => rows.filter((r) => !r.ok).length;

    function draw() {
        list.replaceChildren(...rows.map((row, i) => {
            const kids = [];
            row.n.forEach((n, j) => {
                kids.push(el('b', { text: digits(n) }));
                if (j < row.o.length) {
                    kids.push(row.ok ? el('span', { class: 'cb-gap', text: SIGN[row.o[j]] }) : el('button', {
                        type: 'button', class: 'cb-gap' + (row.o[j] ? ' is-full' : ''), 'aria-pressed': String(!over && at[0] === i && at[1] === j),
                        'aria-label': t('লাইন ' + digits(i + 1) + ', ঘর ' + digits(j + 1), 'Line ' + (i + 1) + ', gap ' + (j + 1)) + (row.o[j] ? ': ' + NAME[row.o[j]] : ''),
                        text: row.o[j] ? SIGN[row.o[j]] : '', onclick: () => { if (busy && clearNow) clearNow(); if (busy) return; at = [i, j]; ctx.sound('tap'); draw(); },
                    }));
                }
            });
            kids.push(el('span', { class: 'cb-eq', text: '=' }), el('span', { class: 'cb-r', text: digits(row.r) }));
            return el('div', { class: 'cb-row' + (row.ok ? ' is-ok' : at[0] === i ? ' is-now' : '') + (row.n.length > 3 ? ' is-4' : ''), 'data-row': i }, kids);
        }));
        keys.replaceChildren(
            ...puzzle.ops.map((o) => el('button', { type: 'button', class: 'hp-arc-k', 'aria-label': NAME[o], text: SIGN[o], onclick: () => put(o) })),
            el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('মুছুন', 'Clear'), onclick: () => wipe() }),
        );
        ctx.score(rows.length - left() + '/' + rows.length);
    }

    function seek() {
        // the next empty gap of this line, else the first empty gap of the first open line
        const row = rows[at[0]];
        let j = row && !row.ok ? row.o.indexOf(null) : -1;
        if (j < 0) { const i = rows.findIndex((r) => !r.ok); if (i < 0) return; at = [i, Math.max(0, rows[i].o.indexOf(null))]; } else at = [at[0], j];
    }

    function put(o) {
        // a sign tapped while a wrong line is still being shown: the line clears at once and the sign goes in (it used to be dropped)
        if (busy && clearNow) clearNow();
        if (over || busy) return;
        ctx.start();
        const row = rows[at[0]];
        if (!row || row.ok) return;
        row.o[at[1]] = o;
        ctx.sound('tap'); ctx.haptic(8);
        if (row.o.includes(null)) { seek(); draw(); return; }
        const got = value(row.n, row.o), i = at[0];
        if (got === row.r) {
            row.ok = true;
            ctx.sound('good'); ctx.haptic(15);
            tip.textContent = left() === 1 ? t('আর একটা লাইন!', 'One more line!') : left() ? t('মিলেছে! আরও ' + digits(left()) + 'টা', 'Right! ' + left() + ' to go') : '';
            ctx.announce(t('লাইন ' + digits(i + 1) + ' মিলেছে', 'Line ' + (i + 1) + ' is right'));
            seek(); draw();
            list.children[i].classList.add('hp-arc-pop');
            if (!left()) end();
            return;
        }
        wrong++;
        busy = true;
        draw();
        const node = list.children[i];
        node.classList.add('hp-arc-shake');
        ctx.sound('bad'); ctx.haptic(40);
        const said = got === null ? t('ভাগটা মেলে না: ভাগশেষ থাকছে', 'That division leaves a remainder') : t('এই চিহ্নে হয় ' + digits(got) + ', চাই ' + digits(row.r), 'That makes ' + got + ', not ' + row.r);
        tip.textContent = said; ctx.announce(said);
        clearNow = () => { if (!clearNow) return; clearNow = null; busy = false; row.o = row.o.map(() => null); at = [i, 0]; draw(); };
        ctx.later(() => clearNow && clearNow(), ctx.reduced ? 500 : 800);
    }

    function wipe() {
        if (over || busy) return;
        const row = rows[at[0]];
        if (!row || row.ok) return;
        if (row.o[at[1]]) row.o[at[1]] = null;
        else { row.o = row.o.map(() => null); at = [at[0], 0]; }
        draw();
    }

    function end() {
        over = true;
        const score = Math.max(20, 100 - wrong * 8);
        // on the পথ: how many stages in a row were done without one wrong try (kept in the browser)
        let clean = 0;
        if (ctx.mode === 'path') { clean = wrong === 0 ? (Number(ctx.store.get('clean')) || 0) + 1 : 0; ctx.store.set('clean', clean); }
        const cleanLine = clean >= 2 ? t(' টানা ' + digits(clean) + ' ধাপ নির্ভুল!', ' ' + clean + ' stages in a row without a mistake!') : '';
        ctx.later(() => ctx.finish({
            score, won: true, quality: score / 100, stars: wrong === 0 ? 3 : wrong <= 2 ? 2 : 1, detail: { wrong },
            title: wrong === 0 ? t('একটাও ভুল নয়!', 'Not one mistake!') : t('সব লাইন মিলেছে', 'Every line is true'),
            text: wrong === 0 ? t('প্রথম চেষ্টাতেই প্রতিটা লাইন মিলেছে।', 'Every line right the first time.') + cleanLine : t(digits(wrong) + ' বার ভুল চিহ্ন বসেছিল। ভুল ছাড়া মেলালে তিনটে তারা।', wrong + ' wrong tries. A clean run earns three stars.'),
            share: t(digits(rows.length) + 'টা অঙ্কে চিহ্ন বসালাম, ভুল ' + digits(wrong) + ' বার ➕➖', rows.length + ' sums signed, ' + wrong + ' wrong tries ➕➖'),
            card: wrong === 0 ? t('একটাও ভুল নয়', 'No mistakes') : null,
        }), ctx.reduced ? 100 : 500);
    }

    const move = (d) => () => {
        const open = [];
        rows.forEach((r, i) => { if (!r.ok) r.o.forEach((_, j) => open.push([i, j])); });
        const k = open.findIndex((x) => x[0] === at[0] && x[1] === at[1]);
        if (open.length) { at = open[(k + d + open.length) % open.length]; draw(); }
    };
    ctx.keys({
        '+': () => put('+'), '-': () => put('-'), '*': (e) => (e.key === '*' && puzzle.ops.includes('*') ? put('*') : false), x: () => (puzzle.ops.includes('*') ? put('*') : false),
        '/': () => (puzzle.ops.includes('/') ? put('/') : false), Backspace: wipe, Delete: wipe,
        ArrowRight: move(1), ArrowDown: move(1), ArrowLeft: move(-1), ArrowUp: move(-1),
    });

    tip.textContent = puzzle.ops.includes('*') ? t('আগে গুণ-ভাগ, তারপর যোগ-বিয়োগ', 'Multiply and divide first, then add and subtract') : t('ফাঁকা ঘরে ঠিক চিহ্নটা বসান', 'Put the right sign in each gap');
    draw();
    const done = ctx.played();
    if (done) ctx.toast(t('আজকের এই খেলাটা হয়ে গেছে: ' + digits(done.score) + '। এটা অনুশীলন।', 'Today\'s puzzle is done: ' + done.score + '. This is practice.'));
    return { redraw: draw };
};

hpArcade.mount('chinho-boshao', { init: play(9), short: play(3) });
