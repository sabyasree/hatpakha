/* D494: সংখ্যার পিরামিড (Number Pyramid): every brick is the sum of the two under it. Some bricks are given; fill the rest.
   The pyramid comes from the server (database/arcade/songkhya-pyramid.php), proved there to have exactly one answer.
   The answer itself is never sent: the pyramid is right when every brick is filled and every three add up.
   Tap a brick, type the number. Keys: digits, Backspace, arrows. */

hpArcade.mount('songkhya-pyramid', {
    init(stage, ctx) {
        const { t, el, digits } = ctx;
        const given = (ctx.data && ctx.data.rows) || [[null], [1, 1]];
        const n = given.length;
        const par = { 3: 45, 4: 100, 5: 240 }[n] || 100;
        ctx.css(`
            .sp { display: grid; gap: .6rem; max-width: 27rem; margin-inline: auto; }
            .sp-tip { min-height: 1.5rem; text-align: center; font-weight: 700; color: var(--color-peach); }
            .sp-pyr { display: grid; gap: .3rem; justify-items: center; padding-block: .2rem; }
            .sp-row { display: flex; justify-content: center; gap: .3rem; width: 100%; }
            .sp-b { width: var(--w); min-width: 0; height: var(--h); border: 2px solid var(--color-navy); border-radius: .55rem; background: var(--color-peach); padding: 0; color: var(--color-navy); font-family: var(--font-display); font-size: 1.35rem; font-variant-numeric: tabular-nums; box-shadow: 0 3px 0 rgba(0,0,0,.4); }
            .sp-b.is-open { border-style: dashed; border-color: var(--color-peach); background: rgba(255,255,255,.08); color: #fff; box-shadow: none; }
            .sp-b.is-open.is-set { border-style: solid; border-color: var(--color-navy); background: var(--color-paper); color: var(--color-navy); }
            .sp-b { position: relative; }
            .sp-b.is-bad, .sp-b.is-open.is-bad { border-style: solid; border-color: var(--color-navy); background: var(--color-pink); color: var(--color-navy); }
            .sp-b.is-bad::after { content: '≠'; position: absolute; top: -9px; right: -7px; display: grid; width: 22px; height: 22px; place-items: center; border: 2px solid #fff; border-radius: 50%; background: var(--color-red); color: #fff; font-family: var(--font-sans); font-size: .95rem; font-weight: 800; line-height: 1; }
            .sp-b[aria-pressed="true"] { border: 3px solid #fff; outline: 3px solid var(--color-red); outline-offset: 2px; }
            .sp-par { text-align: center; font-size: .95rem; font-weight: 700; color: var(--color-peach-light); font-variant-numeric: tabular-nums; }
            .sp-keys { display: grid; grid-template-columns: repeat(5, 1fr); gap: .35rem; }
            .sp-keys .hp-arc-k { min-width: 0; min-height: 50px; padding: 0; font-family: var(--font-display); font-size: 1.5rem; }
            .sp-keys .hp-arc-k.is-soft { font-size: .9rem; }
        `);
        // vals: what is on each brick now; fixed: the given ones
        const vals = given.map((row) => row.map((v) => v));
        const fixed = given.map((row) => row.map((v) => v !== null));
        const open = [];
        given.forEach((row, r) => row.forEach((v, c) => { if (v === null) open.push([r, c]); }));
        let at = open.length ? open[open.length - 1] : [0, 0], over = false, fresh = true, secs = 0, clock = null;
        // start on a brick that can be worked out at once, if there is one
        const ready = open.find(([r, c]) => (r < n - 1 && vals[r + 1][c] !== null && vals[r + 1][c + 1] !== null));
        if (ready) at = ready;

        const tip = el('p', { class: 'sp-tip', 'aria-live': 'polite' });
        // the tip is kept as a function, so the digits switch can write it again
        let said = () => t('প্রতিটা ইট = নিচের দুটো ইটের যোগফল', 'Each brick = the two below it, added');
        const say = (f) => { said = f; tip.textContent = f(); };
        const mmss = (s) => digits(Math.floor(s / 60)) + ':' + digits(String(s % 60).padStart(2, '0'));
        const parEl = el('p', { class: 'sp-par' });
        const pyr = el('div', { class: 'sp-pyr', style: '--h: ' + (n > 4 ? 46 : n > 3 ? 52 : 58) + 'px; --w: min(' + (n > 4 ? 3.6 : n > 3 ? 4.6 : 5.4) + 'rem, calc((100% - ' + (n - 1) * 0.3 + 'rem) / ' + n + '))' });
        const keys = el('div', { class: 'sp-keys', role: 'group', 'aria-label': t('সংখ্যা', 'Digits') });
        stage.append(el('div', { class: 'sp' }, [tip, pyr, parEl, keys]));

        // a three (top, left, right) that is complete and does not add up
        const wrongAt = (r, c) => r < n - 1 && vals[r][c] !== null && vals[r + 1][c] !== null && vals[r + 1][c + 1] !== null && vals[r][c] !== vals[r + 1][c] + vals[r + 1][c + 1];
        const solved = () => vals.every((row, r) => row.every((v, c) => v !== null && (r === n - 1 || v === vals[r + 1][c] + vals[r + 1][c + 1])));
        const clockText = () => digits(Math.floor(secs / 60)) + ':' + digits(String(secs % 60).padStart(2, '0'));

        function draw() {
            pyr.replaceChildren(...vals.map((row, r) => el('div', { class: 'sp-row' }, row.map((v, c) => {
                const sel = !over && at[0] === r && at[1] === c;
                if (fixed[r][c]) return el('span', { class: 'sp-b' + (wrongAt(r, c) ? ' is-bad' : ''), style: 'display:grid;place-items:center', 'aria-label': digits(v) + (wrongAt(r, c) ? t(': নিচের দুটোর যোগফল মিলছে না', ': the two below do not add up to it') : ''), text: digits(v) });
                return el('button', {
                    type: 'button', class: 'sp-b is-open' + (v !== null ? ' is-set' : '') + (wrongAt(r, c) ? ' is-bad' : ''), 'aria-pressed': String(sel),
                    'aria-label': t('সারি ' + digits(r + 1) + ', ইট ' + digits(c + 1), 'Row ' + (r + 1) + ', brick ' + (c + 1)) + ': ' + (v === null ? t('ফাঁকা', 'empty') : digits(v)),
                    text: v === null ? (sel ? '?' : '') : digits(v), onclick: () => { at = [r, c]; fresh = true; ctx.sound('tap'); draw(); },
                });
            }))));
            keys.replaceChildren(
                ...[1, 2, 3, 4, 5, 6, 7, 8, 9, 0].map((d) => el('button', { type: 'button', class: 'hp-arc-k', text: digits(d), onclick: () => type(d) })),
                el('button', { type: 'button', class: 'hp-arc-k is-soft', style: 'grid-column: 1 / -1', text: t('মুছুন', 'Erase'), onclick: () => erase() }),
            );
            tip.textContent = said();
            parEl.textContent = t('★★★ ' + mmss(par) + '-এর মধ্যে · ★★ ' + mmss(par * 2), '★★★ inside ' + mmss(par) + ' · ★★ ' + mmss(par * 2));
            ctx.score(clock ? clockText() : open.length - vals.flat().filter((v) => v === null).length + '/' + open.length);
        }
        function begin() {
            if (clock) return;
            ctx.start();
            clock = ctx.timer(3600, (left) => { secs = 3600 - left; if (!over) ctx.score(clockText()); });
        }
        function type(d) {
            if (over || fixed[at[0]][at[1]]) return;
            begin();
            const [r, c] = at, now = vals[r][c];
            // a fresh tap on a brick starts its number again; otherwise the digit joins (three digits at most)
            const next = fresh || now === null || now > 99 ? d : now * 10 + d;
            fresh = false;
            vals[r][c] = next;
            ctx.sound('tap'); ctx.haptic(8);
            draw();
            if (solved()) return end();
            const bad = wrongAt(r, c) || (r > 0 && ((c <= r - 1 && wrongAt(r - 1, c)) || (c > 0 && wrongAt(r - 1, c - 1))));
            const left = vals.flat().filter((v) => v === null).length;
            // a brick that is not the sum of the two under it is pink and carries ≠, whether it was given or typed
            say(() => (bad ? t('এই তিনটের হিসেব মিলছে না: ≠ দাগের ইটটা নিচের দুটোর যোগফল নয়', 'These three do not add up: the brick marked ≠ is not the sum of the two under it') : left === 1 ? t('আর একটা ইট!', 'One brick to go!') : left ? t('বাকি ' + digits(left) + 'টা ইট', left + ' bricks to go') : t('কোথাও হিসেব মিলছে না: ≠ দাগ দেওয়া ইট দেখুন', 'Something does not add up: look for a brick marked ≠')));
        }
        function erase() {
            if (over || fixed[at[0]][at[1]]) return;
            vals[at[0]][at[1]] = null; fresh = true;
            say(() => t('প্রতিটা ইট = নিচের দুটো ইটের যোগফল', 'Each brick = the two below it, added'));
            draw();
        }
        function end() {
            over = true;
            draw();
            pyr.classList.add('hp-arc-pop');
            const time = Math.max(1, ctx.elapsed());
            const score = time <= par ? 100 : Math.max(40, 100 - Math.round((time - par) / par * 60));
            const stars = time <= par ? 3 : time <= par * 2 ? 2 : 1;
            ctx.later(() => ctx.finish({
                score, won: true, quality: score / 100, stars, detail: { secs: time },
                title: stars === 3 ? t('ঝটপট পিরামিড!', 'A quick pyramid!') : t('পিরামিড তৈরি', 'The pyramid stands'),
                text: t(digits(time) + ' সেকেন্ডে গড়েছেন', 'Built in ' + time + ' seconds') + (stars < 3 ? t(' · ' + digits(par) + ' সেকেন্ডে হলে তিনটে তারা', ' · three stars inside ' + par + ' seconds') : ''),
                share: t(digits(n) + ' সারির পিরামিড ' + digits(time) + ' সেকেন্ডে △', 'A ' + n + '-row pyramid in ' + time + ' seconds △'),
                card: t(digits(time) + ' সেকেন্ডে পিরামিড', 'Pyramid in ' + time + ' s'),
            }), ctx.reduced ? 100 : 500);
        }
        const move = (dr, dc) => () => {
            let [r, c] = at;
            for (let k = 0; k < n * 2; k++) {
                r = (r + dr + n) % n; c = Math.min(Math.max(c + dc, 0), r);
                if (!dr && c === at[1] && k) break;
                if (!fixed[r][c]) { at = [r, c]; fresh = true; draw(); return; }
                if (!dr && (c === 0 || c === r)) break;
            }
        };
        const map = { Backspace: erase, Delete: erase, ArrowUp: move(-1, 0), ArrowDown: move(1, 0), ArrowLeft: move(0, -1), ArrowRight: move(0, 1) };
        for (let d = 0; d <= 9; d++) { map[d] = () => type(d); map['০১২৩৪৫৬৭৮৯'[d]] = () => type(d); }
        ctx.keys(map);
        draw();
        const done = ctx.played();
        if (done) ctx.toast(t('আজকের এই খেলাটা হয়ে গেছে: ' + digits(done.score) + '। এটা অনুশীলন।', 'Today\'s puzzle is done: ' + done.score + '. This is practice.'));
        return { redraw: draw };
    },
    short(stage, ctx) { return this.init(stage, ctx); },
});
