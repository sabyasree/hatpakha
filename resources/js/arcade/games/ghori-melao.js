/* D496: ঘড়ি মেলাও (Set the Clock): a drawn clock with two hands. Two kinds of question take turns: READ (the clock
   shows a time: pick how it is said, from four) and SET (a time is said: turn the hands to it and press মেলান).
   সহজ: full hours, then half hours, no timer. মাঝারি: quarters and halves (সওয়া, সাড়ে, পৌনে), then every five
   minutes. কঠিন: any minute, and the 24-hour clock. Three mistakes end the run.
   A time is minutes round the dial, 0 to 719 (0 = twelve o'clock). say() is the one place a time is put into words;
   make() builds a question; fits() checks separately that the time suits the level's step, that the four choices
   read differently and that exactly one of them is the clock's time (tests/Feature/ArcadeNewTest.php, 200 seeds a
   level). No outside facts: all made here.
   Finger: drag a hand, or use the − + buttons. Keys: ↑ ↓ the hour, ← → the minutes, Enter checks, 1-4 choose. */

const HOURS = ['বারোটা', 'একটা', 'দুটো', 'তিনটে', 'চারটে', 'পাঁচটা', 'ছ\'টা', 'সাতটা', 'আটটা', 'ন\'টা', 'দশটা', 'এগারোটা'];
const two = (n) => String(n).padStart(2, '0');
/* a time in words or figures. form: 'words' | 'clock' (3:40) | 'am' / 'pm' (the 24-hour clock: 03:40 / 15:40). → [bn, en] */
const say = (m, form = 'words') => {
    const h = Math.floor(m / 60) % 12, mm = m % 60, h12 = h || 12, next = (h + 1) % 12;
    if (form === 'am' || form === 'pm') { const s = two(form === 'pm' ? h + 12 : h) + ':' + two(mm); return [s, s]; }
    if (form === 'clock') return [h12 + ':' + two(mm), h12 + ':' + two(mm)];
    if (mm === 0) return [HOURS[h], h12 + ' o\'clock'];
    if (mm === 30) return [h === 1 ? 'দেড়টা' : h === 2 ? 'আড়াইটে' : 'সাড়ে ' + HOURS[h], 'half past ' + h12];
    if (mm === 15) return ['সওয়া ' + HOURS[h], 'quarter past ' + h12];
    if (mm === 45) return ['পৌনে ' + HOURS[next], 'quarter to ' + (next || 12)];
    if (mm % 5) return [h12 + ':' + two(mm), h12 + ':' + two(mm)];
    return mm < 30 ? [HOURS[h] + ' বেজে ' + mm + ' মিনিট', mm + ' past ' + h12] : [HOURS[next] + ' বাজতে ' + (60 - mm) + ' মিনিট', (60 - mm) + ' to ' + (next || 12)];
};
/* the smallest step of minutes a level asks for at question i (0…) */
const stepOf = (level, i) => (level === 'kothin' ? (i < 4 ? 5 : 1) : level === 'majhari' ? (i < 8 ? 15 : 5) : i < 6 ? 60 : 30);
const wrap = (m) => ((m % 720) + 720) % 720;
/* the hands read the wrong way round: 3:00 taken for 12:15 */
const swapped = (m) => { const h = Math.floor(m / 60), mm = m % 60; return mm % 5 ? null : wrap((mm / 5) * 60 + h * 5); };
/* question number i: { type: 'read' | 'set', m, form, step, choices: [m…] (read only) } */
const make = (rnd, level, i, avoid = []) => {
    const step = stepOf(level, i);
    for (let guard = 0; guard < 200; guard++) {
        const m = rnd.int(720 / step) * step;
        if (guard < 150 && avoid.includes(m)) continue;      // D500: the same time is not asked again within six questions
        const type = i % 2 ? 'set' : 'read';                  // D500: reading and setting take turns, as the page says
        const form = level === 'kothin' && (i >= 4 || rnd.int(2)) ? rnd.pick(['clock', 'am', 'pm']) : 'words';
        if (type === 'set') return { type, m, form, step };
        const sw = swapped(m);
        const near = rnd.shuffle([m + 60, m - 60, m + step, m - step, m + 120, ...(step <= 30 ? [m + 30, m - 30] : [m - 120, m + 180]), ...(step < 15 ? [m + 5, m - 5, m + 10] : [])]).map(wrap);
        const pool = [...(sw !== null && sw % step === 0 ? [sw] : []), ...near].filter((v, k, all) => v !== m && v % step === 0 && all.indexOf(v) === k);
        const q = { type, m, form, step, choices: rnd.shuffle([m, ...pool.slice(0, 3)]) };
        if (fits(q, level)) return q;
    }
    return null;
};
const fits = (q, level) => {
    if (!q || !Number.isInteger(q.m) || q.m < 0 || q.m > 719 || q.m % q.step) return false;
    if (level && ![60, 30, 15, 5, 1].includes(q.step)) return false;
    if (level === 'sohoj' && q.step < 30) return false;
    if (level !== 'kothin' && q.form !== 'words') return false;
    if (q.type === 'set') return true;
    const said = q.choices.map((c) => say(c, q.form));
    return q.choices.length === 4 && new Set(q.choices).size === 4 && new Set(said.map((s) => s[0])).size === 4 && new Set(said.map((s) => s[1])).size === 4
        && q.choices.filter((c) => c === q.m).length === 1 && q.choices.every((c) => c >= 0 && c < 720 && c % q.step === 0);
};

const play = (limit) => (stage, ctx) => {
    const { t, el, digits } = ctx;
    const level = ctx.level || 'sohoj', path = ctx.mode === 'path', brief = ctx.mode === 'short';
    const many = path ? 5 : limit;
    const secs = level === 'sohoj' ? 0 : level === 'majhari' ? 25 : 35;
    ctx.css(`
        .gm { display: grid; gap: .55rem; max-width: 24rem; margin-inline: auto; }
        .gm-top { display: flex; align-items: center; justify-content: space-between; font-weight: 800; }
        .gm-lives { letter-spacing: .2rem; color: var(--color-pink); font-size: 1.3rem; }
        .gm-bar { height: .6rem; overflow: hidden; border: 2px solid #fff; border-radius: 999px; }
        .gm-bar i { display: block; height: 100%; background: var(--color-red); transform-origin: left; }
        .gm-ask { text-align: center; font-weight: 700; color: var(--color-peach-light); min-height: 2.6rem; }
        .gm-ask b { display: block; font: 800 1.9rem/1.25 var(--font-display); color: #fff; }
        .gm-dial { display: block; width: min(100%, 13.5rem, 36vh); height: auto; margin-inline: auto; touch-action: none; user-select: none; -webkit-user-select: none; }
        .gm-dial text { font: 800 17px var(--font-display); text-anchor: middle; dominant-baseline: central; fill: var(--color-navy); }
        .gm-dial.is-set { cursor: grab; }
        .gm-hand { transition: transform .25s; transform-box: view-box; transform-origin: 0 0; }
        .gm-dial.is-drag .gm-hand { transition: none; }
        .gm-pick { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; }
        .gm-pick .hp-arc-k { min-width: 0; min-height: 58px; font-weight: 800; font-size: 1.1rem; line-height: 1.25; }
        .gm-pick .hp-arc-k[disabled] { opacity: .4; }
        .gm-pick .hp-arc-k.is-good { opacity: 1; border-color: #fff; background: var(--color-sky-light); }
        .gm-pick .hp-arc-k.is-bad { opacity: 1; }
        .gm-set { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .4rem; }
        .gm-set .hp-arc-k { min-width: 0; min-height: 48px; padding: .2rem; font-weight: 800; font-size: .95rem; }
        .gm-set .hp-arc-k[hidden], .gm-pick[hidden], .gm-set[hidden] { display: none; }
        .gm-set.is-hours .hp-arc-k { grid-column: span 2; }
        .gm-set .gm-ok, .gm-set.is-hours .gm-ok { grid-column: 1 / -1; min-height: 52px; font-size: 1.15rem; }
        @media (prefers-reduced-motion: reduce) { .gm-hand { transition: none; } }
    `);
    const rnd = path || brief ? ctx.rng() : ctx.random();
    const from = path ? Math.min(12, Math.floor((ctx.stage - 1) / 4)) : 0;
    const hit = ctx.milestones([50, 100, 200, 400, 800]);
    let i = 0, q = null, lives = 3, score = 0, right = 0, over = false, locked = true, due = 0, t0 = 0;
    const asked = [];
    let H = 0, M = 0, grab = null;                   // the hands in a SET question: hour 0-11, minute 0-59
    const s = (tag, attrs, kids) => el(tag, { svg: true, ...attrs }, kids);
    const livesEl = el('span', { class: 'gm-lives' });
    const count = el('span');
    const fill = el('i');
    const bar = el('div', { class: 'gm-bar', 'aria-hidden': 'true', hidden: !secs }, [fill]);
    const ask = el('p', { class: 'gm-ask', 'aria-live': 'polite' });
    const hourHand = s('path', { class: 'gm-hand', d: 'M0 10V-42', stroke: 'var(--color-navy)', 'stroke-width': 8, 'stroke-linecap': 'round' });
    const minHand = s('path', { class: 'gm-hand', d: 'M0 14V-64', stroke: 'var(--color-red)', 'stroke-width': 4.5, 'stroke-linecap': 'round' });
    const nums = s('g', {});
    const dial = s('svg', { class: 'gm-dial', viewBox: '-104 -104 208 208', role: 'img' }, [
        s('circle', { r: 100, fill: 'var(--color-paper)', stroke: 'var(--color-peach)', 'stroke-width': 7 }),
        s('g', {}, [...Array(60).keys()].map((k) => s('path', { d: 'M0 -' + (k % 5 ? 92 : 89) + 'V-96', stroke: 'var(--color-navy)', 'stroke-width': k % 5 ? 1 : 2.6, transform: 'rotate(' + k * 6 + ')' }))),
        nums, hourHand, minHand, s('circle', { r: 6, fill: 'var(--color-red)', stroke: '#fff', 'stroke-width': 2 }),
    ]);
    const pick = el('div', { class: 'gm-pick', role: 'group', 'aria-label': t('ঘড়িতে ক\'টা বাজে, বাছুন', 'Choose the time the clock shows') });
    const btn = (text, label, fn, cls = '') => el('button', { type: 'button', class: 'hp-arc-k ' + cls, text, 'aria-label': label, onclick: fn });
    const mMinus = btn(t('মিনিট −', 'min −'), t('মিনিটের কাঁটা পিছোন', 'Minute hand back'), () => nudge(0, -1));
    const mPlus = btn(t('মিনিট +', 'min +'), t('মিনিটের কাঁটা এগোন', 'Minute hand forward'), () => nudge(0, 1));
    const setRow = el('div', { class: 'gm-set', role: 'group', 'aria-label': t('কাঁটা ঘোরান', 'Turn the hands') }, [
        btn(t('ঘণ্টা −', 'hour −'), t('ঘণ্টার কাঁটা পিছোন', 'Hour hand back'), () => nudge(-1, 0)), btn(t('ঘণ্টা +', 'hour +'), t('ঘণ্টার কাঁটা এগোন', 'Hour hand forward'), () => nudge(1, 0)), mMinus, mPlus,
        btn(t('মেলান', 'Check'), t('সময় মিলিয়ে দেখুন', 'Check the time'), () => check(), 'is-red gm-ok'),
    ]);
    stage.append(el('div', { class: 'gm' }, [el('div', { class: 'gm-top' }, [count, livesEl]), bar, ask, dial, pick, setRow]));

    const label = (m, form) => { const [bn, english] = say(m, form); return digits(t(bn, english)); };
    const hearts = () => { livesEl.textContent = '♥'.repeat(lives) + '♡'.repeat(3 - lives); livesEl.setAttribute('aria-label', t('বাকি সুযোগ ' + digits(lives), lives + ' lives left')); };
    /* the hands at hour h (0-11) and minute m: the hour hand moves on with the minutes, as on a real clock */
    const hands = (h, m) => { hourHand.style.transform = 'rotate(' + (h + m / 60) * 30 + 'deg)'; minHand.style.transform = 'rotate(' + m * 6 + 'deg)'; };
    const noon = (form) => (form === 'am' ? t(' (দুপুর ১২টার আগে)', ' (before noon)') : form === 'pm' ? t(' (দুপুর ১২টার পরে)', ' (after noon)') : '');
    function face() {
        nums.replaceChildren(...[...Array(12).keys()].map((k) => s('text', { x: Math.sin((k + 1) * Math.PI / 6) * 77, y: -Math.cos((k + 1) * Math.PI / 6) * 77, text: digits(k + 1) })));
        hearts();
        count.textContent = t('ঘড়ি ' + digits(i + 1), 'Clock ' + (i + 1)) + (many ? ' / ' + digits(many) : '');
        ctx.score(score);
        if (!q) return;
        const set = q.type === 'set';
        dial.classList.toggle('is-set', set && !locked);
        dial.setAttribute('aria-label', set ? t('ঘড়ি: এখন ', 'The clock: now ') + label(H * 60 + M, 'clock') : t('ঘড়ি: কাঁটা দেখে সময় বলুন', 'The clock: read the hands'));
        if (set && !locked) ask.replaceChildren(t('কাঁটা ঘুরিয়ে এই সময়টা মেলান:', 'Turn the hands to this time:'), el('b', { text: label(q.m, q.form) }));
        else if (!locked) ask.textContent = t('ঘড়িতে ক\'টা বাজে?', 'What time does the clock show?') + digits(noon(q.form));
        [...pick.children].forEach((b, k) => { b.textContent = label(q.choices[k], q.form); });
    }
    function next() {
        q = make(rnd, level, from + i, asked);
        asked.push(q.m); if (asked.length > 5) asked.shift();
        locked = false;
        const set = q.type === 'set';
        pick.hidden = set; setRow.hidden = !set;
        mMinus.hidden = mPlus.hidden = q.step === 60;
        setRow.classList.toggle('is-hours', q.step === 60);
        pick.replaceChildren(...(set ? [] : q.choices.map((c, k) => el('button', { type: 'button', class: 'hp-arc-k', onclick: () => answer(k) }))));
        if (set) { do { H = rnd.int(12); } while (H === Math.floor(q.m / 60)); M = 0; hands(H, M); } else hands(Math.floor(q.m / 60), q.m % 60);
        face();
        if (!path && !brief) {
            const at = from + i;
            if (level === 'sohoj' && at === 6) ctx.toast(t('এবার আধ ঘণ্টাও: সাড়ে!', 'Half hours now!'));
            if (level === 'majhari' && at === 8) ctx.toast(t('এবার পাঁচ মিনিট অন্তর!', 'Every five minutes now!'));
            if (level === 'kothin' && at === 4) ctx.toast(t('এবার প্রতিটা মিনিট, আর ২৪ ঘণ্টার ঘড়ি!', 'Every minute now, and the 24-hour clock!'));
        }
        if (secs && i > 0) {
            t0 = Date.now();
            fill.style.transition = 'none'; fill.style.transform = 'scaleX(1)'; void fill.offsetWidth;
            fill.style.transition = 'transform ' + secs + 's linear'; fill.style.transform = 'scaleX(0)';
            clearTimeout(due); due = ctx.later(() => settle(false, true), secs * 1000);
        }
    }
    function nudge(dh, dm) {
        if (over || locked || !q || q.type !== 'set') return;
        ctx.start();
        const st = q.step === 60 ? 0 : q.step;
        // D500: the minute hand carries the hour, as on a real clock: one step back from 7:00 is 6:45, not 7:45
        const now = ((H + dh) * 60 + M + dm * st + 720) % 720;
        H = Math.floor(now / 60); M = now % 60;
        hands(H, M); ctx.sound('tap'); face();
    }
    const answer = (k) => { if (!over && !locked && q && q.type === 'read') settle(q.choices[k] === q.m, false, k); };
    const check = () => { if (!over && !locked && q && q.type === 'set') settle(H * 60 + M === q.m, false); };
    function settle(ok, late, k = -1) {
        if (over || locked) return;
        ctx.start();
        locked = true;
        clearTimeout(due);
        const w = getComputedStyle(fill).transform; fill.style.transition = 'none'; fill.style.transform = w;
        [...pick.children].forEach((b, j) => { b.disabled = true; if (q.choices[j] === q.m) b.classList.add('is-good'); else if (j === k) b.classList.add('is-bad'); });
        dial.classList.remove('is-set');
        const truth = label(q.m, q.form === 'words' ? 'words' : 'clock') + (q.form === 'am' || q.form === 'pm' ? ' = ' + label(q.m, q.form) : '');
        if (ok) {
            const fast = secs && t0 ? Math.max(0, Math.round(5 * (1 - (Date.now() - t0) / (secs * 1000)))) : 0;
            score += 10 + fast; right++;
            ctx.sound('good'); ctx.haptic(12);
            ask.textContent = t('ঠিক! ', 'Right! ') + truth + (fast ? t(' · চটপট +' + digits(fast), ' · quick +' + fast) : '');
            if (!path && !brief) hit(score);
        } else {
            lives--;
            ctx.sound('bad'); ctx.haptic(40);
            const mine = q.type === 'set' && !late ? t('আপনার ঘড়িতে ' + label(H * 60 + M, 'clock') + '। ', 'Your clock said ' + label(H * 60 + M, 'clock') + '. ') : '';
            ask.textContent = (late ? t('সময় শেষ। ', 'Out of time. ') : mine || t('ওটা নয়। ', 'Not that one. ')) + t('ঠিক সময়: ', 'The right time: ') + truth;
            H = Math.floor(q.m / 60); M = q.m % 60; hands(H, M);          // the clock shows what was asked
        }
        hearts();
        ctx.announce(ask.textContent);
        ctx.score(score);
        i++;
        if (lives <= 0 || (many && i >= many)) { over = true; ctx.later(end, ok ? 900 : 2600); return; }
        ctx.later(next, ok ? 1200 : 2900);
    }
    function end() {
        if (brief) return ctx.finish({ score: Math.round(right / many * 100), won: right > 0 });
        if (path) {
            const slips = 3 - lives, won = lives > 0;
            return ctx.finish({ score, won, stars: won ? 3 - slips : 0, detail: { right, asked: i },
                title: won ? (slips ? t('ধাপ পার!', 'Stage cleared!') : t('একটাও ভুল নয়!', 'Not one mistake!')) : t('এ বার হল না', 'Not this time'),
                text: won ? (slips ? t(digits(slips) + 'টা ভুল। ভুল ছাড়া পার হলে তিন তারা।', slips + ' wrong. Clear it without a mistake for three stars.') : t('পাঁচে পাঁচ: তিন তারা।', 'Five out of five: three stars.')) : t('তিনটে ভুল হয়ে গেল। আবার চেষ্টা করুন।', 'Three mistakes. Try the stage again.') });
        }
        const marks = [50, 120, 250], stars = marks.filter((m) => score >= m).length, need = stars < 3 ? marks[stars] - score : 0;
        ctx.finish({
            score, won: right > 0, stars, detail: { right, asked: i },
            title: right ? t(digits(right) + 'টা ঘড়ি মিলিয়েছেন', right + ' clocks right') : t('এ বার হল না', 'Not this time'),
            text: need ? t('আর ' + digits(need) + ' পয়েন্টে ' + (stars ? 'পরের' : 'প্রথম') + ' তারা।', need + ' more points for ' + (stars ? 'the next' : 'the first') + ' star.') : t('তিন তারার দৌড়!', 'A three-star run!'),
            share: t(digits(right) + 'টা ঘড়ির সময় মেলালাম ◷', 'I got ' + right + ' clocks right ◷'),
            card: right ? t(digits(right) + 'টা ঘড়ি', right + ' clocks') : null,
        });
    }
    /* a finger on the dial: the nearer hand is taken and follows the finger, snapping to the level's step */
    const angle = (e) => { const r = dial.getBoundingClientRect(); return (Math.atan2(e.clientX - r.left - r.width / 2, r.top + r.height / 2 - e.clientY) * 180 / Math.PI + 360) % 360; };
    const far = (a, b) => Math.min((a - b + 360) % 360, (b - a + 360) % 360);
    const follow = (e) => {
        const a = angle(e), st = q.step === 60 ? 0 : q.step;
        if (grab === 'm') {
            const to = (Math.round(a / 6 / st) * st) % 60;
            // dragged past the twelve: the hour goes with it (forward from :45 and later to before :15, or back)
            if (M >= 45 && to < 15) H = (H + 1) % 12; else if (M < 15 && to >= 45) H = (H + 11) % 12;
            M = to;
        } else H = Math.round((a - M / 2) / 30 + 12) % 12;
        hands(H, M);
    };
    ctx.on(dial, 'pointerdown', (e) => {
        if (over || locked || !q || q.type !== 'set') return;
        ctx.start();
        const a = angle(e);
        grab = q.step !== 60 && far(a, M * 6) <= far(a, (H + M / 60) * 30) ? 'm' : 'h';
        try { dial.setPointerCapture(e.pointerId); } catch (x) { /* fine */ }
        dial.classList.add('is-drag');
        follow(e); e.preventDefault();
    });
    ctx.on(dial, 'pointermove', (e) => { if (grab && !locked) follow(e); });
    const drop = () => { if (grab) { grab = null; dial.classList.remove('is-drag'); face(); } };
    ctx.on(dial, 'pointerup', drop); ctx.on(dial, 'pointercancel', drop);
    const press = (n) => () => answer(n - 1);
    ctx.keys({ 1: press(1), 2: press(2), 3: press(3), 4: press(4), '১': press(1), '২': press(2), '৩': press(3), '৪': press(4),
        ArrowUp: () => nudge(1, 0), ArrowDown: () => nudge(-1, 0), ArrowRight: () => nudge(0, 1), ArrowLeft: () => nudge(0, -1), Enter: (e) => (e.target.tagName === 'BUTTON' ? false : check()) });
    next();
    return { redraw: face };
};

hpArcade.mount('ghori-melao', { init: play(0), short: play(6), make, fits, say, stepOf });
