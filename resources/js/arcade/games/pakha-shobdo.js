/* D494: পাখা-শব্দ (Fan Words): the day's Bengali অক্ষর sit on the blades of a fan; tap them into words.
   The fan comes from the server (database/arcade/pakha-shobdo.php) with two lists: the words asked for (common
   dictionary words, packed) and checksums of every other real word the fan spells ("বাড়তি শব্দ", one point each):
   a real word is never refused because it was not "meant", and no verb ending is ever asked for.
   An অক্ষর is a whole cluster (প্র, জা, ক্ষ): the tiles are never cut into code points. The day's progress is kept in
   this browser, so a player can come back to it until midnight. */

const sum = (word) => {
    let h = 0x811c9dc5;
    for (const b of new TextEncoder().encode(word)) { h ^= b; h = Math.imul(h, 0x01000193) >>> 0; }
    return h.toString(16).padStart(8, '0').slice(0, 6);
};

hpArcade.mount('pakha-shobdo', {
    replay: false,                                    // the day's fan is kept as it was left: there is no second go
    init(stage, ctx) {
        const { t, el, digits } = ctx;
        const d = ctx.data;
        const decode = (b64) => JSON.parse(new TextDecoder().decode(Uint8Array.from(atob(b64), (c) => c.charCodeAt(0))));
        const answers = decode(d.words);                                  // each word as its list of অক্ষর
        const key = (tiles) => tiles.join('\u200b');
        const byKey = new Map(answers.map((tiles) => [key(tiles), tiles]));
        const fan = [...d.tiles, ...(d.centre ? [d.centre] : [])];
        const extras = new Set((d.extra || '').match(/.{6}/g) || []);            // every other real word of these অক্ষর
        const isRoot = (tiles) => sum(tiles.join('')) === d.root;                  // the word the fan grew from
        const points = (tiles) => ({ 2: 2, 3: 4, 4: 7 }[tiles.length] ?? (tiles.length >= 5 ? 10 : 0)) + (isRoot(tiles) ? 10 : 0);
        const RANKS = [[0, t('শুরু', 'Starting')], [.2, t('নবিশ', 'Learner')], [.45, t('পাকা', 'Steady')], [.7, t('ওস্তাদ', 'Expert')], [1, t('শব্দগুরু', 'Word master')]];

        ctx.css(`
            .ps { display: grid; gap: .55rem; }
            .ps-top { display: flex; align-items: center; gap: .6rem; }
            .ps-rank { flex: none; font-weight: 800; color: var(--color-peach); }
            .ps-meter { position: relative; flex: 1; height: .7rem; overflow: hidden; border: 2px solid #fff; border-radius: 999px; background: #fff; }
            .ps-meter i { position: absolute; inset: 0 auto 0 0; background: var(--color-red); transition: width .3s; }
            .ps-meter b { position: absolute; top: 0; bottom: 0; width: 2px; background: var(--color-navy); }
            .ps-count { flex: none; font-weight: 700; font-variant-numeric: tabular-nums; }
            .ps-word { display: flex; min-height: 3.1rem; align-items: center; justify-content: center; gap: .15rem; border-bottom: 3px solid var(--color-peach); font-family: var(--font-serif); font-size: 1.9rem; font-weight: 700; line-height: 1.2; }
            .ps-word:empty::before { content: attr(data-hint); font-family: var(--font-sans); font-size: 1rem; font-weight: 400; color: var(--color-peach-light); }
            .ps-word.is-good { color: var(--color-peach); }
            .ps-fan { position: relative; margin-inline: auto; width: min(100%, 21rem); aspect-ratio: 2 / 1.12; }
            .ps-fan svg { position: absolute; inset: 0; width: 100%; height: 100%; }
            .ps-fan .hp-arc-k { position: absolute; width: 3.1rem; height: 3.1rem; min-width: 0; padding: 0; transform: translate(-50%, -50%); border-radius: 999px; font-size: 1.35rem; background: #fff; }
            .ps-fan .hp-arc-k:active { transform: translate(-50%, -50%) scale(.94); }
            .ps-fan .hp-arc-k.is-centre { width: 3.5rem; height: 3.5rem; border-color: #fff; background: var(--color-red); color: #fff; }
            .ps-acts { display: grid; grid-template-columns: 1fr 1fr 1.4fr; gap: .5rem; }
            .ps-acts .hp-arc-k { min-height: 48px; font-size: 1rem; }
            .ps-found { display: flex; flex-wrap: wrap; gap: .3rem; min-height: 2rem; }
            .ps-found li { border-radius: 999px; color: var(--color-navy); background: var(--color-peach-light); padding: .1rem .6rem; font-family: var(--font-serif); font-weight: 700; }
            .ps-found li.is-new { background: var(--color-sky-tint); }
            .ps-found li.is-missed { background: #fff; border: 1.5px dashed var(--color-navy); font-weight: 400; }
            .ps-found li.is-extra { background: none; border: 1.5px solid var(--color-peach); color: #fff; font-weight: 400; }
            .ps-found li.is-root::before { content: '★ '; color: var(--color-red); }
            .ps-note { margin: 0; text-align: center; font-size: .9rem; color: var(--color-peach-light); }
            .ps-old { font-size: .9rem; color: var(--color-peach-light); }
            .ps-old summary { min-height: 44px; display: flex; align-items: center; justify-content: center; cursor: pointer; font-weight: 700; }
            .ps-old p { margin: .2rem 0 0; font-family: var(--font-serif); line-height: 1.7; color: #fff; }
            .ps-end { justify-self: center; }
            .ps-end.hp-arc-k { min-height: 48px; padding-inline: 1.6rem; font-size: 1rem; }
            /* D506: a note sits on the word line, never on the meter and the count above it */
            [data-arc-stage]:has(.ps) > .hp-arc-toast:not(.is-low) { top: var(--ps-note, 2.9rem); }
        `);

        // the day's progress at this level, kept in this browser
        const saved = ctx.store.get('day', null);
        const mine = saved && saved.date === ctx.day && saved.level === ctx.level ? saved : { date: ctx.day, level: ctx.level, found: [], more: [], done: false };
        const found = new Set(mine.found.filter((k) => byKey.has(k)));
        const more = new Set((mine.more || []).filter((w) => extras.has(sum(w))));         // বাড়তি শব্দ, as plain words
        let word = [], order = [...d.tiles], over = Boolean(ctx.played()) || mine.done, last = null, sure = false, full = false, idle = 0;
        const total = d.total;
        const asked = () => [...found].reduce((n, k) => n + points(byKey.get(k)), 0);     // points of the words asked for
        const lenPts = (n) => ({ 2: 2, 3: 4, 4: 7 }[n] ?? (n >= 5 ? 10 : 0));
        const morePts = () => [...more].reduce((n, w) => n + lenPts(ctx.clusters(w).length), 0);      // D500: a বাড়তি শব্দ scores by its length
        const score = () => asked() + morePts();
        const save = () => ctx.store.set('day', { date: ctx.day, level: ctx.level, found: [...found], more: [...more], done: over });

        const rank = el('span', { class: 'ps-rank' });
        const bar = el('i');
        const count = el('span', { class: 'ps-count' });
        const shown = el('p', { class: 'ps-word', 'aria-live': 'polite', 'data-hint': t('অক্ষরে টোকা দিয়ে শব্দ বানান', 'Tap the letters to make a word') });
        const fanBox = el('div', { class: 'ps-fan' });
        const list = el('ul', { class: 'ps-found', 'aria-label': t('পাওয়া শব্দ', 'Words found') });
        const del = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('মুছুন', 'Delete'), onclick: () => { word.pop(); ctx.sound('tap'); drawWord(); } });
        const mix = el('button', { type: 'button', class: 'hp-arc-k is-soft', text: t('ঘোরান', 'Shuffle'), onclick: () => { order = ctx.random().shuffle(order); ctx.sound('tap'); drawFan(true); } });
        const send = el('button', { type: 'button', class: 'hp-arc-k is-red', text: t('জমা দিন', 'Enter'), onclick: () => submit() });
        const endText = t('আজকের মতো শেষ', 'Finish for today');
        // the day's only go: a slip of the finger must not end it, so the link asks once more
        const endBtn = el('button', { type: 'button', class: 'hp-arc-link ps-end', text: endText, onclick: () => {
            if (over) return;
            if (!found.size && !more.size) { ctx.toast(t('অন্তত একটা শব্দ খুঁজে দেখুন', 'Find at least one word first')); return; }
            if (sure || full) return end();
            sure = true; endBtn.textContent = t('সত্যিই শেষ? আবার টিপুন', 'Really finish? Tap again');
            ctx.later(() => { sure = false; if (!over) endBtn.textContent = endText; }, 4000);
        } });
        const note = el('p', { class: 'ps-note' });
        const y = d.yesterday;
        const old = y && y.words && y.words.length ? el('details', { class: 'ps-old' }, [
            el('summary', { text: t('গতকালের শব্দ (' + y.tiles.join(' ') + ')', 'Yesterday\'s words (' + y.tiles.join(' ') + ')') }),
            el('p', { text: y.words.join(' · ') }),
        ]) : null;
        stage.append(el('div', { class: 'ps' }, [
            el('div', { class: 'ps-top' }, [rank, el('div', { class: 'ps-meter', role: 'img' }, [bar, el('b', { style: 'left:' + Math.round(d.full / total * 100) + '%' })]), count]),
            shown, fanBox, el('div', { class: 'ps-acts' }, [del, mix, send]), note, list, endBtn, old,
        ]));

        function drawFan(spin) {
            // the blades open over a half circle; the middle অক্ষর sits at the fan's handle
            const n = order.length, blades = [];
            for (let i = 0; i < n * 2; i++) {
                const a0 = Math.PI + (i / (n * 2)) * Math.PI, a1 = Math.PI + ((i + 1) / (n * 2)) * Math.PI;
                blades.push(`<path d="M100 104 L${100 + 98 * Math.cos(a0)} ${104 + 98 * Math.sin(a0)} A98 98 0 0 1 ${100 + 98 * Math.cos(a1)} ${104 + 98 * Math.sin(a1)} Z" fill="${i % 2 ? '#FBEBD8' : '#F08D90'}" stroke="#13212C" stroke-width=".6"/>`);
            }
            fanBox.replaceChildren(el('svg', { viewBox: '0 0 200 112', 'aria-hidden': 'true', html: blades.join('') + '<circle cx="100" cy="104" r="26" fill="#EFC08D" stroke="#13212C" stroke-width="1.2"/>' }));
            order.forEach((tile, i) => {
                const a = Math.PI + ((i + .5) / n) * Math.PI;
                fanBox.append(el('button', { type: 'button', class: 'hp-arc-k' + (spin && !ctx.reduced ? ' hp-arc-pop' : ''), style: `left:${50 + 37.5 * Math.cos(a)}%;top:${93 + 66 * Math.sin(a)}%`, text: tile, disabled: over, onclick: () => tap(tile) }));
            });
            if (d.centre) fanBox.append(el('button', { type: 'button', class: 'hp-arc-k is-centre', style: 'left:50%;top:86%', text: d.centre, disabled: over, 'aria-label': d.centre + t(' (প্রতিটা শব্দে চাই)', ' (needed in every word)'), onclick: () => tap(d.centre) }));
        }
        function drawWord() { shown.classList.remove('is-good'); shown.textContent = word.join(''); }
        function drawList(missed) {
            const rows = [...found].map((k) => el('li', { class: (k === last ? 'is-new hp-arc-pop' : '') + (isRoot(byKey.get(k)) ? ' is-root' : ''), text: byKey.get(k).join('') }));
            more.forEach((w) => rows.push(el('li', { class: 'is-extra' + (w === last ? ' hp-arc-pop' : ''), text: w, title: t('বাড়তি শব্দ', 'Extra word') })));
            if (missed) answers.filter((tiles) => !found.has(key(tiles))).forEach((tiles) => rows.push(el('li', { class: 'is-missed' + (isRoot(tiles) ? ' is-root' : ''), text: tiles.join('') })));
            list.replaceChildren(...rows);
            const gotRoot = [...found].some((k) => isRoot(byKey.get(k)));
            note.textContent = (gotRoot ? t('★ মূল শব্দ পেয়েছেন', '★ Root word found') : t('★ মূল শব্দ পেলে +' + digits(10), '★ Root word: +10'))
                + (more.size ? t(' · বাড়তি শব্দ ' + digits(more.size) + 'টা', ' · ' + more.size + ' extra') : '');
            const s = score(), share = total ? Math.min(1, s / total) : 0;
            ctx.score(s);
            bar.style.width = Math.min(100, share * 100) + '%';
            const hunt = total ? Math.min(1, asked() / total) : 0;      // the rank is for the words asked for; a বাড়তি শব্দ moves the bar only
            rank.textContent = [...RANKS].reverse().find(([from]) => hunt >= from)[1];
            count.textContent = digits(found.size) + ' / ' + digits(answers.length);
        }

        function tap(tile) {
            if (over) return;
            ctx.start();
            if (word.length >= 9) return;
            word.push(tile);
            ctx.sound('tap'); ctx.haptic(6);
            drawWord();
        }
        function nope(text) {
            ctx.sound('bad'); ctx.haptic(35); ctx.toast(text);
            shown.classList.remove('hp-arc-shake'); void shown.offsetWidth; shown.classList.add('hp-arc-shake');
            word = []; ctx.later(drawWord, 350);
        }
        function submit() {
            if (over || !word.length) return;
            const k = key(word);
            if (word.length < d.min) return nope(t('আর একটু লম্বা শব্দ চাই', 'Too short'));
            if (d.centre && !word.includes(d.centre)) return nope(t('লাল অক্ষরটা (' + d.centre + ') লাগবে', 'The red letter (' + d.centre + ') is needed'));
            const plain = word.join('');
            if (found.has(k) || more.has(plain)) return nope(t('এটা আগেই পেয়েছেন', 'Already found'));
            if (!byKey.has(k)) {
                // D500: a word the list does not have is not "wrong": no buzz, no shake, nothing lost; the player may ask for it
                if (!extras.has(sum(plain))) { ctx.refused(plain); ctx.sound('tap'); ctx.toast(t('"' + plain + '" আমাদের তালিকায় নেই · নিচে "যোগ করতে বলুন"', '"' + plain + '" is not in our list · ask us to add it below')); word = []; ctx.later(drawWord, 350); return; }
                // a real word that the day does not ask for (a verb form, a rare word): full points for its length, outside the count
                more.add(plain); last = plain;
                shown.classList.add('is-good');
                ctx.sound('good'); ctx.haptic(15);
                ctx.toast(t('বাড়তি শব্দ · +' + digits(lenPts(word.length)), 'Extra word · +' + lenPts(word.length)), 'is-good');
                if (full) allFound(true);
                ctx.announce(plain + t(', বাড়তি শব্দ', ', extra word'));
                word = []; ctx.later(drawWord, 450);
                save(); drawList();
                return;
            }
            found.add(k); last = k;
            const p = points(word), left = answers.length - found.size, root = isRoot(word);
            shown.classList.add('is-good');
            ctx.sound(p >= 10 ? 'win' : 'good'); ctx.haptic(p >= 10 ? [15, 30, 15] : 15);
            // honest near-miss: how many are left is said only when it is few
            ctx.toast((root ? t('★ মূল শব্দ! ', '★ Root word! ') : '') + '+' + digits(p) + (left && left <= 3 ? t(' · আর মাত্র ' + digits(left) + 'টা বাকি!', ' · only ' + left + ' to go!') : ''), 'is-good');
            ctx.announce(word.join('') + ', +' + digits(p));
            word = []; ctx.later(drawWord, 450);
            save(); drawList();
            if (!left) allFound();
        }
        /* D506 (re-test C): the last list word does not shut the fan: বাড়তি শব্দ can still be entered. The quiet link
           becomes a red "ফল দেখুন" button (one tap); a fan left alone for twenty seconds closes by itself. */
        function allFound(again) {
            full = true; const mine = ++idle;
            endBtn.className = 'hp-arc-k is-red ps-end'; endBtn.textContent = t('ফল দেখুন', 'See the result');
            if (!again) ctx.later(() => { if (!over) ctx.toast(t('সব শব্দ পেয়েছেন! বাড়তি শব্দ জানলে লিখুন', 'Every word found! Know an extra one? Enter it'), 'is-good'); }, 900);
            ctx.later(() => { if (mine === idle) end(); }, 20000);
        }
        function end() {
            if (over) return;
            over = true; save(); drawFan(); drawList(true);
            [del, mix, send, endBtn].forEach((b) => { b.disabled = true; });
            endBtn.className = 'hp-arc-link ps-end'; endBtn.textContent = endText;
            const s = score(), a = s, all = found.size === answers.length, short = Math.max(0, d.full - a);
            ctx.finish({
                score: s, won: a >= d.full, quality: Math.min(1, a / d.full), stars: all ? 3 : a >= d.full ? (found.size >= answers.length * .8 ? 2 : 1) : 0, detail: { words: found.size, of: answers.length, extra: more.size },
                title: all ? t('সব ক\'টা শব্দ!', 'Every word!') : s >= d.full ? t('দারুণ শব্দ-শিকার!', 'A fine haul of words!') : t('আজ এই পর্যন্ত', 'That is it for today'),
                text: t(digits(answers.length) + 'টার মধ্যে ' + digits(found.size) + 'টা শব্দ পেয়েছেন', 'You found ' + found.size + ' of ' + answers.length + ' words')
                    + (more.size ? t(', সঙ্গে ' + digits(more.size) + 'টা বাড়তি', ', and ' + more.size + ' extra') : '')
                    + (short ? t(' · লক্ষ্য থেকে ' + digits(short) + ' পয়েন্ট দূরে', ' · ' + short + ' points short of the target') : !all ? t(' · বাকিগুলো শব্দের তালিকায় দেখুন', ' · the rest are in the word list') : ''),
                share: t(digits(answers.length) + 'টার মধ্যে ' + digits(found.size) + 'টা শব্দ', found.size + ' of ' + answers.length + ' words'),
                card: t(digits(found.size) + 'টা শব্দ পেয়েছি', found.size + ' words found'),
            });
        }

        ctx.keys({ Enter: () => submit(), Backspace: () => { word.pop(); drawWord(); } });
        drawFan(); drawWord(); drawList(over);
        if (!over && answers.length && found.size === answers.length) allFound(true);   // came back to a fan with every list word found
        if (over) { [del, mix, send, endBtn].forEach((b) => { b.disabled = true; }); ctx.toast(t('আজকের এই ধাপ হয়ে গেছে। কাল নতুন পাখা।', 'Today\'s fan is done. A new one tomorrow.')); }
        return {};
    },
});
