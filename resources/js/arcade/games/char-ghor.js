/* D494: চার ঘর (Four Rooms): sixteen words, four hidden groups of four. Pick four words that live in one room and
   lift them in; a right four moves up into its room and the room's name lights up. A wrong four costs 8 points
   (of 100), a room's name shown on request costs 10. The board is made and checked on the server
   (database/arcade/char-ghor.php): one answer only. On the easy level the four rooms carry their names from the start.
   The house is drawn as four rooms side by side in two rows, each with its own ground from the logo palette and
   its name written: never colour alone. */

hpArcade.mount('char-ghor', {
    init(stage, ctx) {
        const { t, el, digits } = ctx;
        const d = ctx.data;
        if (!d) { stage.append(el('p', { class: 'hp-arc-msg', text: t('আজকের ছক আনা গেল না। পাতাটা আবার খুলুন।', 'Today\'s board could not be loaded.') })); return {}; }
        const rooms = (d.rooms || JSON.parse(new TextDecoder().decode(Uint8Array.from(atob(d.pack), (c) => c.charCodeAt(0))))).map(([name, words], i) => ({ i, name, words, open: false, told: Boolean(d.named) }));
        const roomOf = new Map(rooms.flatMap((r) => r.words.map((w) => [w, r.i])));
        const rnd = ctx.rng();
        let loose = rnd.shuffle(rooms.flatMap((r) => r.words));
        let picked = [], wrong = 0, hints = 0, over = false, tried = new Set(), shownOrder = 0;

        ctx.css(`
            .cg { display: grid; gap: .6rem; }
            .cg-top { display: flex; align-items: center; justify-content: space-between; gap: .5rem; font-weight: 800; }
            .cg-top span:last-child { color: var(--color-peach); }
            .cg-house { display: grid; grid-template-columns: 1fr 1fr; gap: .4rem; }
            .cg-room { position: relative; min-height: 4.6rem; border: 2px dashed var(--color-peach); border-radius: .9rem .9rem .3rem .3rem; padding: .5rem .45rem .4rem; text-align: center; line-height: 1.25; }
            .cg-room::before { content: ''; position: absolute; inset: -2px 22% auto; height: 5px; border-radius: 0 0 4px 4px; background: var(--color-peach); }
            .cg-room h3 { font-size: .92rem; font-weight: 800; color: var(--color-peach); }
            .cg-room p { margin-top: .1rem; font-family: var(--font-serif); font-size: .98rem; font-weight: 700; }
            .cg-room.is-open { border-style: solid; border-color: #fff; color: var(--color-navy); }
            .cg-room.is-open h3 { color: var(--color-navy); }
            .cg-room.is-open::before { background: #fff; }
            .cg-room.is-open.r0 { background: var(--color-sky-light); } .cg-room.is-open.r1 { background: var(--color-peach); }
            .cg-room.is-open.r2 { background: var(--color-pink); } .cg-room.is-open.r3 { background: var(--color-peach-light); }
            .cg-room.is-late { opacity: .8; }
            .cg-words { display: grid; grid-template-columns: repeat(4, 1fr); gap: .35rem; }
            .cg-words .hp-arc-k { min-width: 0; min-height: 3.5rem; padding: 0 .1rem; border-radius: .7rem; font-size: 1.02rem; line-height: 1.15; overflow-wrap: anywhere; transition: transform .1s; }
            .cg-words .hp-arc-k.is-long { font-size: .85rem; }
            .cg-words .hp-arc-k[aria-pressed="true"] { transform: translateY(-3px); }
            .cg-acts { display: grid; grid-template-columns: 1fr 1.5fr; gap: .5rem; }
            .cg-acts .hp-arc-k { min-height: 48px; font-size: 1rem; }
            .cg-more { display: flex; flex-wrap: wrap; justify-content: center; gap: .2rem 1.2rem; }
            /* D507: 320 wide, 640 high: lower rooms and word keys, so the whole stage is in the first screen */
            @media (max-width: 380px) and (max-height: 680px) { .cg { gap: .4rem; } .cg-room { min-height: 3.5rem; padding-top: .4rem; } .cg-words .hp-arc-k { min-height: 3rem; } .cg-acts .hp-arc-k { min-height: 44px; } }
            @media (max-width: 350px) { .cg-words .hp-arc-k { font-size: .9rem; } .cg-words .hp-arc-k.is-long { font-size: .82rem; letter-spacing: -.01em; } .cg-room p { font-size: .88rem; } }
        `);

        const scoreNow = () => Math.max(20, 100 - wrong * 8 - hints * 10);
        const left = el('span');
        const lost = el('span');
        const house = el('div', { class: 'cg-house', role: 'list', 'aria-label': t('চারটে ঘর', 'The four rooms') });
        const board = el('div', { class: 'cg-words', role: 'group', 'aria-label': t('শব্দ', 'Words') });
        const clearBtn = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('বাছাই মুছুন', 'Clear'), onclick: () => { picked = []; draw(); } });
        const goBtn = el('button', { type: 'button', class: 'hp-arc-k is-red', onclick: () => lift() });
        const tools = ctx.tools(d.named ? { stop: () => end(false) } : { hint: () => hint(), stop: () => end(false) }), hintBtn = tools.btn.hint || {};
        tools.set('hint', { note: '−' + digits(10) });
        stage.append(el('div', { class: 'cg' }, [el('div', { class: 'cg-top' }, [left, lost]), house, board, el('div', { class: 'cg-acts' }, [clearBtn, goBtn])]));

        function draw(fresh) {
            const open = rooms.filter((r) => r.open).length;
            left.textContent = t('ঘর ভরেছে ' + digits(open) + ' / ' + digits(4), 'Rooms filled ' + open + ' / 4');
            lost.textContent = wrong ? t('ভুল ' + digits(wrong), 'Wrong ' + wrong) : '';
            ctx.score(scoreNow());
            house.replaceChildren(...rooms.map((r) => el('div', { class: 'cg-room r' + r.i + (r.open ? ' is-open' : '') + (r.late ? ' is-late' : '') + (r.fresh && !ctx.reduced ? ' hp-arc-pop' : ''), role: 'listitem' }, [
                el('h3', { text: r.open || r.told ? r.name : t('ঘর ' + digits(r.i + 1) + ' · ?', 'Room ' + (r.i + 1) + ' · ?') }),
                el('p', { text: r.open ? r.words.join(' · ') : '' }),
            ])));
            rooms.forEach((r) => { r.fresh = false; });
            board.replaceChildren(...loose.map((w) => el('button', { type: 'button', class: 'hp-arc-k' + (ctx.clusters(w).length >= 5 ? ' is-long' : '') + (fresh && !ctx.reduced ? ' hp-arc-pop' : ''), 'aria-pressed': String(picked.includes(w)), text: w, disabled: over, onclick: () => pick(w) })));
            goBtn.textContent = picked.length === 4 ? t('ঘরে তুলুন', 'Lift into a room') : t('চারটে শব্দ বাছুন (' + digits(picked.length) + '/' + digits(4) + ')', 'Pick four words (' + picked.length + '/4)');
            goBtn.disabled = over || picked.length !== 4;
            clearBtn.disabled = over || !picked.length;
            hintBtn.disabled = over || rooms.every((r) => r.open || r.told);
        }
        function pick(w) {
            if (over) return;
            ctx.start();
            if (picked.includes(w)) picked = picked.filter((x) => x !== w);
            else if (picked.length < 4) picked.push(w);
            else { ctx.toast(t('চারটের বেশি নয়: একটা ছেড়ে দিন', 'Four at most: let one go')); return; }
            ctx.sound('tap'); ctx.haptic(6);
            draw();
        }
        function lift() {
            if (over || picked.length !== 4) return;
            const by = [0, 0, 0, 0];
            picked.forEach((w) => { by[roomOf.get(w)]++; });
            const most = Math.max(...by);
            if (most === 4) {
                const r = rooms[by.indexOf(4)];
                r.open = true; r.fresh = true; r.order = ++shownOrder;
                loose = loose.filter((w) => !picked.includes(w));
                picked = [];
                const open = rooms.filter((x) => x.open).length;
                ctx.sound(open === 4 ? 'win' : 'good'); ctx.haptic([15, 30, 15]);
                ctx.toast(r.name + ' ✓', 'is-good');
                ctx.announce(r.name + ': ' + r.words.join(', '));
                if (open === 3) {                               // the last four can only be the last room
                    const lastRoom = rooms.find((x) => !x.open);
                    draw();
                    ctx.later(() => { lastRoom.open = true; lastRoom.fresh = true; loose = []; draw(); ctx.announce(lastRoom.name + ': ' + lastRoom.words.join(', ')); ctx.later(() => end(true), 650); }, 550);
                    return;
                }
                draw();
                return;
            }
            const key = [...picked].sort().join('|');
            if (tried.has(key)) { ctx.toast(t('এই চারটে আগেই দেখেছেন: মেলেনি', 'You tried these four already')); return; }
            tried.add(key); wrong++;
            ctx.sound('bad'); ctx.haptic(40);
            // an honest near-miss: said only when exactly three of the four share a room
            if (most === 3) ctx.near(t('তিনটে এক ঘরের, একটা বেমানান!', 'Three belong together, one does not!')); else ctx.toast(t('এই চারটে এক ঘরের নয় (−' + digits(8) + ')', 'These four are not one room (−8)'));
            board.classList.remove('hp-arc-shake'); void board.offsetWidth; board.classList.add('hp-arc-shake');
            draw();
        }
        function hint() {
            const r = rooms.find((x) => !x.open && !x.told);
            if (over || !r) return;
            ctx.start();
            r.told = true; r.fresh = true; hints++;
            ctx.sound('tick');
            ctx.announce(r.name);
            draw();
        }
        function end(done) {
            if (over) return;
            const mine = rooms.filter((r) => r.open).length;
            if (!done && !mine && !wrong && !picked.length) { ctx.toast(t('আগে একবার চেষ্টা করে দেখুন', 'Have a try first')); return; }
            over = true; picked = [];
            if (!done) { rooms.forEach((r) => { if (!r.open) { r.open = true; r.late = true; } }); loose = []; }
            draw();
            const score = done ? scoreNow() : mine * 15;
            ctx.score(score);
            const clean = !wrong && !hints;
            ctx.finish({
                score, won: done, quality: score / 100, stars: done ? (clean ? 3 : wrong <= 2 && !hints ? 2 : 1) : 0, detail: { wrong, hints, rooms: mine },
                title: done ? (clean ? t('চার ঘরই এক বারে!', 'All four rooms, no slip!') : t('চার ঘরই ভরল!', 'All four rooms filled!')) : t('উত্তরটা দেখে নিন', 'Here is the answer'),
                text: done ? (clean ? t('একটাও ভুল হয়নি।', 'Not one wrong guess.') : t(digits(wrong) + ' বার ভুল' + (hints ? ', ' + digits(hints) + 'টা ঘরের নাম দেখেছেন' : '') + (hints ? ' · নাম না দেখে ভরলে আরও তারা' : wrong <= 2 ? ' · একটাও ভুল না হলে তিন তারা' : ' · দুটোর বেশি ভুল না করলে দুই তারা'), wrong + ' wrong' + (hints ? ', ' + hints + ' names shown' : '')))
                    : t('নিজে ' + digits(mine) + 'টা ঘর ভরেছিলেন।', 'You filled ' + mine + ' rooms yourself.'),
                share: done ? t('চার ঘর ভরেছি, ' + (wrong ? digits(wrong) + ' বার ভুল করে' : 'একটাও ভুল না করে'), 'Four rooms filled, ' + (wrong ? wrong + ' wrong' : 'no wrong guess')) : t(digits(mine) + 'টা ঘর ভরেছি', mine + ' rooms filled'),
                card: done ? t('চার ঘরই ভরেছি', 'All four rooms filled') : null,
            });
        }

        ctx.keys({ Enter: (e) => { if (e.target.closest?.('button')) return false; lift(); }, Escape: () => { picked = []; draw(); } });
        draw(true);
        if (ctx.played()) ctx.toast(t('আজকের ছক হয়ে গেছে: ' + digits(ctx.played().score) + '। এটা অনুশীলন।', 'Today\'s board is done. This is practice.'));
        return { redraw: () => draw() };
    },
});
