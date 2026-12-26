/* D494: the খেলাঘর shell. One small script for every new game; each game is one file in ./games/, fetched only when
   its page is opened (a code-split chunk), so the hub and the other pages carry no game code.

   A game file does one thing:
       hpArcade.mount('its-slug', { init(stage, ctx) { …build the game in `stage`…; return { destroy() {} } } });
   and uses `ctx` for everything it shares with the others: the day's seed and dealt data, the level, the score bar,
   start() and finish(), sound, haptics, digits, timers, keys, the result sheet, sharing. The contract is docs/ARCADE.md.

   Nothing here asks for a sign-in, shows an ad or opens a popup before the first round is over. Sound is off until
   the player turns it on. Motion is cut down for people who asked their device for less of it. */

const root = document.getElementById('hp-arcade');
const cfg = root ? JSON.parse(root.dataset.arcade) : null;
const chunks = import.meta.glob('./games/*.js');
const en = cfg && cfg.lang === 'en';
const $ = (sel) => root.querySelector(sel);

/* ---- small stores: all in this browser ------------------------------------------------------------------------ */
const read = (key, fallback) => { try { return JSON.parse(localStorage.getItem(key)) ?? fallback; } catch (e) { return fallback; } };
const write = (key, value) => { try { localStorage.setItem(key, JSON.stringify(value)); } catch (e) { /* a private window: play without keeping */ } };
const ALL = 'hp.arc';                                   // { sound, digits, recent: [slug…], plays, days: [date…] }
const all = read(ALL, {});
const mineKey = cfg ? 'hp.arc.' + cfg.slug : '';        // { level, best: {level: n}, day: {date, level: {score, won}}, run: {level: n}, bags: {} }
const mine = cfg ? read(mineKey, {}) : {};
const saveAll = () => write(ALL, all);
const saveMine = () => write(mineKey, mine);

/* ---- words and digits ------------------------------------------------------------------------------------------ */
/* a children's game has its own বাংলা/EN switch for the grown-up's instructions (kept as the game's note 'en'): the
   shell's lines on the result sheet follow it (kidEn is set when a sheet is drawn) */
let kidEn = false;
const t = (bn, english) => (en || kidEn ? english ?? bn : bn);
const BN = '০১২৩৪৫৬৭৮৯';
const bnDigits = () => (all.digits ? all.digits === 'bn' : !(en || kidEn));     // Bengali digits on a Bengali page unless switched
const digits = (n) => { const s = String(n); return bnDigits() ? s.replace(/\d/g, (d) => BN[d]) : s.replace(/[০-৯]/g, (d) => BN.indexOf(d)); };
/* English counts: plural(1, 'point') → "1 point", plural(2, 'point') → "2 points" (or the word given as the third). In
   Bengali the word does not change: plural(2, 'পয়েন্ট') → "২ পয়েন্ট". */
const many = (one) => (/[^aeiou]y$/.test(one) ? one.slice(0, -1) + 'ies' : /(s|x|ch|sh)$/.test(one) ? one + 'es' : one + 's');
const single1 = (word) => (/ies$/.test(word) ? word.slice(0, -3) + 'y' : /(ses|xes|ches|shes)$/.test(word) ? word.slice(0, -2) : /[^s]s$/.test(word) ? word.slice(0, -1) : word);
/* a unit of several words counts its first word when the last is not a plural: "pairs first time" → "pair first time" */
const single = (unit) => { const w = unit.split(' '); return w.length > 1 && !/[^s]s$/.test(w[w.length - 1]) ? [single1(w[0]), ...w.slice(1)].join(' ') : single1(unit); };
const plural = (n, one, more) => digits(Number(n).toLocaleString('en-IN')) + ' ' + (!/^[a-z]/i.test(one) || Number(n) === 1 ? one : more || many(one));
/* the digits switch was used: every digit the page shows is turned in place, but for a game's own drawing on the stage
   (the game draws its numbers itself: redraw() or ctx.onDigits) and names (the game's, the next games'): data-arc-keep */
const KEEP = '[data-arc-stage], [data-arc-digits], [data-arc-keep], script, style, noscript';
const redigit = (node) => {
    const walk = document.createTreeWalker(node, NodeFilter.SHOW_TEXT, { acceptNode: (n) => (n.parentElement?.closest(KEEP) ? NodeFilter.FILTER_REJECT : NodeFilter.FILTER_ACCEPT) });
    for (let n = walk.nextNode(); n; n = walk.nextNode()) { const to = digits(n.nodeValue); if (to !== n.nodeValue) n.nodeValue = to; }
    node.querySelectorAll?.('[aria-label]').forEach((x) => { if (x.closest(KEEP)) return; const a = x.getAttribute('aria-label'), to = digits(a); if (to !== a) x.setAttribute('aria-label', to); });
};
/* Bengali letters as people count them (অক্ষর): a consonant with its hasant-joined consonants, kar and signs is one. */
const clusters = (word) => String(word).normalize('NFC').match(/[\u0995-\u09B9\u09CE\u09DC-\u09DF]\u09BC?(?:\u09CD[\u0995-\u09B9\u09CE\u09DC-\u09DF]\u09BC?)*[\u09BE-\u09CC\u09D7]*[\u0981-\u0983]*|[\u0985-\u0994][\u0981-\u0983]*|[\s\S]/gu) || [];

/* ---- seeded chance: the same day's puzzle for everyone --------------------------------------------------------- */
const rng = (seed) => {
    let a = (seed >>> 0) || 1;
    const next = () => { a |= 0; a = (a + 0x6D2B79F5) | 0; let x = Math.imul(a ^ (a >>> 15), 1 | a); x = (x + Math.imul(x ^ (x >>> 7), 61 | x)) ^ x; return ((x ^ (x >>> 14)) >>> 0) / 4294967296; };
    next.int = (n) => Math.floor(next() * n);
    next.pick = (list) => list[next.int(list.length)];
    next.shuffle = (list) => { const out = [...list]; for (let i = out.length - 1; i > 0; i--) { const j = next.int(i + 1); [out[i], out[j]] = [out[j], out[i]]; } return out; };
    return next;
};

/* ---- sound (tiny WebAudio beeps, off by default) and haptics --------------------------------------------------- */
let audio = null;
const TONES = { tap: [[520, .05]], good: [[660, .07], [880, .1]], bad: [[200, .16]], win: [[523, .09], [659, .09], [784, .09], [1047, .2]], lose: [[330, .14], [247, .24]], tick: [[880, .03]], pop: [[740, .05], [990, .05]] };
const sound = (name) => {
    if (!all.sound) return;
    try {
        audio ??= new (window.AudioContext || window.webkitAudioContext)();
        if (audio.state === 'suspended') audio.resume();
        let at = audio.currentTime;
        (TONES[name] || TONES.tap).forEach(([hz, len]) => {
            const o = audio.createOscillator(), g = audio.createGain();
            o.type = name === 'bad' || name === 'lose' ? 'triangle' : 'sine';
            o.frequency.value = hz;
            g.gain.setValueAtTime(.0001, at); g.gain.exponentialRampToValueAtTime(.16, at + .01); g.gain.exponentialRampToValueAtTime(.0001, at + len);
            o.connect(g).connect(audio.destination); o.start(at); o.stop(at + len + .02);
            at += len;
        });
    } catch (e) { /* no sound on this device */ }
};
const reduced = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
const haptic = (ms = 12) => { try { navigator.vibrate?.(ms); } catch (e) { /* not on this device */ } };

/* ---- the shell ------------------------------------------------------------------------------------------------- */
const games = {};
/* one word, one drawing and one place for one helper, in every game (D505, D507): [Bengali, English, to a child] */
const WORDS = { undo: ['ফেরান', 'Undo', 'ফেরাও'], hint: ['ইশারা', 'Hint'], restart: ['গোড়া থেকে', 'Restart'], stop: ['থামুন', 'Stop', 'থামো'], start: ['শুরু', 'Start'] };
const word = (k) => (WORDS[k] ? (en ? WORDS[k][1] : (cfg.kids && WORDS[k][2]) || WORDS[k][0]) : k);
const TOOLS = ['undo', 'hint', 'restart', 'stop'];
const TOOL_ICON = { undo: 'M9 14 4 9l5-5M4 9h10a6 6 0 0 1 0 12h-3', hint: 'M9 18h6m-5 3h4M12 3a6 6 0 0 0-4 10.5c.7.7 1 1.5 1 2.5h6c0-1 .3-1.8 1-2.5A6 6 0 0 0 12 3z', restart: 'M4 12a8 8 0 1 0 2.6-5.9M4 4v5h5', stop: 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM9.5 9.5h5v5h-5z' };
let challenge = '';
/* the logo palette (docs/DESIGN.md), for a canvas: ctx.palette.night, ctx.palette.red … */
const PALETTE = Object.freeze({ navy: '#13212C', night: '#12304A', sky: '#2DAAE2', skyLight: '#7CCBEE', skyDeep: '#1A86C2', skyTint: '#DDF1FA', red: '#CB1B32', redDeep: '#B0162B', redDark: '#7A1022',
    pink: '#F08D90', peach: '#EFC08D', peachLight: '#FBEBD8', peachDeep: '#E39A6A', paper: '#FFFBF4', ink2: '#4D5A63', rule: '#E8DCCB', white: '#FFFFFF' });
let live = null;      // the round on the stage: { handle, started, token, done, timers, offs }
let level = '';
let mode = 'daily';     // 'daily' (the day's puzzle or an endless run) | 'path' (numbered stages with stars) | 'short' (a 45-60 s round for পাঁচমিশালি)
let stageNo = 0;
let shareMod = null;
let cheer = null;        // the confetti (./cheer.js): fetched while the first round is played, so it is there offline too
let mixAt = 0, mixSum = 0, mixTok = null;      // পাঁচমিশালি: which of the five rounds, the points so far, the run's token

let view = 'round';   // what the stage shows: a round, or the map of the পথ
let lastScore = null;  // what the bar's score shows, kept to be written again when the digits switch is used
/* The phone's bottom bar steps aside while a round is on the screen (it would lie over the controls) and comes back
   with the result, on the map of the পথ, and when the page is scrolled past the stage: the site is never out of reach. */
const navAside = () => {
    const box = live && !live.done ? $('[data-arc-stage]').getBoundingClientRect() : null;
    if (box && box.bottom > innerHeight * .45 && box.top < innerHeight) document.documentElement.dataset.playing = '1'; else delete document.documentElement.dataset.playing;
};
let navTick = 0;
if (root) addEventListener('scroll', () => { if (!navTick) navTick = requestAnimationFrame(() => { navTick = 0; navAside(); }); }, { passive: true });
/* the stage back at the top of the screen when a new round begins below or above it */
const toStage = () => { const stage = $('[data-arc-stage]'), box = stage.getBoundingClientRect(); if (box.top < 0 || box.top > innerHeight * .4) (cfg.mix ? stage : $('[data-arc-bar]')).scrollIntoView({ block: 'start', behavior: reduced ? 'auto' : 'smooth' }); };
const announce = (text) => { const el = $('[data-arc-live]'); if (el) { el.textContent = ''; setTimeout(() => { el.textContent = text; }, 30); } };
const el = (tag, attrs = {}, kids = []) => {
    const node = tag === 'svg' || attrs.svg ? document.createElementNS('http://www.w3.org/2000/svg', tag) : document.createElement(tag);
    for (const [k, v] of Object.entries(attrs)) {
        if (k === 'svg' || v === null || v === undefined || v === false) continue;
        if (k === 'text') node.textContent = v; else if (k === 'html') node.innerHTML = v; else if (k.startsWith('on')) node.addEventListener(k.slice(2), v); else node.setAttribute(k, v === true ? '' : v);
    }
    [].concat(kids).forEach((kid) => kid !== null && kid !== undefined && node.append(kid));
    return node;
};
const css = (id, text) => { if (!document.getElementById('hp-arc-css-' + id)) document.head.append(el('style', { id: 'hp-arc-css-' + id, text })); };
const better = (a, b) => (b === null || b === undefined ? true : cfg.dir === 'low' ? a < b : a > b);
const unit = (n) => digits(Number(n).toLocaleString('en-IN')) + ' ' + (en || kidEn ? (Number(n) === 1 ? single(cfg.unit[1]) : cfg.unit[1]) : cfg.unit[0]);
const beacon = (event) => {
    if (cfg.member && event !== 'share') return;            // a signed-in player's start and finish are counted with the score
    if (!navigator.sendBeacon || window.hpBot || window.hpStaff) return;
    const data = new FormData(); data.append('g', cfg.slug); data.append('e', event);
    navigator.sendBeacon(cfg.count, data);
};
const post = (url, body) => fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': cfg.csrf }, body: JSON.stringify(body) })
    .then((r) => r.json().catch(() => ({})).then((j) => ({ ...j, http: r.status }))).catch(() => ({ http: 0 }));      // http: the answer's status (0: no answer at all)

const bestOf = (lv = level) => {
    const local = mine.best?.[lv];
    const server = cfg.bests?.[lv];
    if (local === undefined || local === null) return server ?? null;
    if (server === undefined || server === null) return local;
    return better(local, server) ? local : server;
};
const showBest = () => {
    const out = $('[data-arc-best]'), b = bestOf();
    // the bar's chip: on a stage of the পথ, which stage this is; else the best at this level (the number alone: the bar is short on a phone)
    const onPath = mode === 'path' && view === 'round' && stageNo;
    if (out) {
        out.hidden = !onPath && b === null;
        out.textContent = onPath ? t('ধাপ ', 'Stage ') + digits(stageNo) + ' / ' + digits(stagesOf()) : b === null ? '' : t('সেরা ', 'Best ') + digits(Number(b).toLocaleString('en-IN'));
        if (!onPath && b !== null) out.title = t('আপনার সেরা: ', 'Your best: ') + unit(b); else out.removeAttribute('title');
    }
    // beside the stage (under it on a phone): this player's best at this level, stars and plays, from this browser
    const side = document.querySelector('[data-arc-mine]');
    if (side && (b !== null || mine.rounds)) {
        const cell = (big, small) => el('div', {}, [el('b', { text: big }), el('small', { text: small })]);
        const stars = cfg.levels.reduce((a, l) => a + pathStars(l.key), 0), lv = cfg.levels.length > 1 ? cfg.levels.find((l) => l.key === level)?.label : '';
        side.querySelector('[data-arc-mine-b]').replaceChildren(
            cell(b === null ? '–' : unit(b), lv ? t(lv + ' স্তরে সেরা', 'best at ' + lv) : t('সবচেয়ে ভালো ফল', 'your best result')),
            stagesOf() ? cell(digits(stars) + ' ★', t('পথে পাওয়া তারা', 'stars on the path')) : cell('★'.repeat(mine.top || 0) + '☆'.repeat(3 - (mine.top || 0)), t('সেরা তারা', 'best stars')),
            cell(digits(mine.rounds || 0), t('বার খেলেছেন', (mine.rounds || 0) === 1 ? 'round played' : 'rounds played')));
        side.hidden = false;
    }
};
/* ---- PLAN 3: stars, the পথ of stages, mastery, milestones, the break line, looks ------------------------------- */
const STAR = (n) => '★'.repeat(n) + '☆'.repeat(3 - n);
const stagesOf = (lv = level) => cfg.stages?.[lv]?.length || cfg.path || 0;
const starsAt = (lv = level) => ((mine.stars ??= {})[lv] ??= {});
const pathStars = (lv = level) => Object.values(starsAt(lv)).reduce((a, b) => a + b, 0);
/* mastery, 0-100: with a পথ, the share of its stars (all levels); without one, the best stars of a run and how much the game was played */
const mastery = () => {
    const keys = cfg.levels.map((l) => l.key), total = keys.reduce((a, k) => a + stagesOf(k) * 3, 0);
    if (total) return Math.round(keys.reduce((a, k) => a + pathStars(k), 0) / total * 100);
    return Math.min(100, Math.round((mine.top || 0) / 3 * 70 + Math.min(30, (mine.rounds || 0) * 3)));
};
/* the looks of the share card, earned with stars; free, palette only. The first is the dark one (the owner: share cards stay dark). */
const LOOKS = [{ key: 'raat', need: 0, bn: 'রাত', en: 'Night' }, { key: 'pakha', need: 15, bn: 'পাখা', en: 'Fan' }, { key: 'bhor', need: 45, bn: 'ভোর', en: 'Dawn' }, { key: 'utsob', need: 120, bn: 'উৎসব', en: 'Festival' }];
const seedOf = (text) => { let h = 2166136261; for (const c of text) { h ^= c.charCodeAt(0); h = Math.imul(h, 16777619); } return h >>> 0; };

/* ---- the focus keeper (D505). A game that draws its buttons again after a move (replaceChildren) destroys the button
   the keyboard was on, and focus falls to <body>. The shell remembers the focused control of the stage (its label and
   its place in each box around it) and, when that control is taken away or switched off, gives focus to the one that
   took its place: the same label nearest the same place, else the same place. Nothing moves while focus is elsewhere. */
const CAN_FOCUS = 'button, [tabindex="0"], input, select, a[href]';
let kept = null;
const keyOf = (n) => n.dataset.key || n.getAttribute('aria-label') || n.textContent;
const usable = (n) => !n.disabled && n.getAttribute('aria-disabled') !== 'true' && n.getClientRects().length > 0 && getComputedStyle(n).visibility !== 'hidden' && getComputedStyle(n).pointerEvents !== 'none';
const refocus = () => {
    const k = kept, at = document.activeElement;
    const stage = $('[data-arc-stage]');
    if (!k || !live || live.done || (at && at !== document.body && at !== k.n && at !== stage)) return;
    // still there and usable: nothing to do, unless it was moved to another box (a move takes focus away): then it gets focus back
    if (k.n.isConnected && usable(k.n)) { if (at !== k.n) k.n.focus({ preventScroll: true }); return; }
    for (const [box, i] of k.chain) {
        if (!box.isConnected) continue;
        const list = [...box.querySelectorAll(CAN_FOCUS)].filter((n) => n !== k.n), near = (pool) => pool.reduce((a, n) => (a === null || Math.abs(list.indexOf(n) - i) < Math.abs(list.indexOf(a) - i) ? n : a), null);
        const ok = list.filter(usable), to = near(ok.filter((n) => keyOf(n) === k.key)) || near(ok);
        if (to) { to.focus({ preventScroll: true }); return; }
    }
    // nothing can take it yet (every key is switched off while an answer is shown): focus waits on the stage, so Tab goes on from here
    if (at !== stage) { stage.tabIndex = -1; stage.focus({ preventScroll: true }); }
};
const keepFocus = (stage) => {
    stage.addEventListener('focusin', (e) => {
        const n = e.target, chain = [];
        if (n === stage || !n.matches?.(CAN_FOCUS)) return;
        for (let a = n.parentElement; a; a = a.parentElement) { chain.push([a, [...a.querySelectorAll(CAN_FOCUS)].indexOf(n)]); if (a === stage) break; }
        kept = { n, key: keyOf(n), chain };
    });
    // focus left by the player's own doing (a tap elsewhere, Tab): nothing to give back. A control that was removed is not "left".
    stage.addEventListener('focusout', (e) => {
        const k = kept;
        if (!k || e.target !== k.n) return;
        if (e.relatedTarget) { if (!stage.contains(e.relatedTarget)) kept = null; return; }
        // no new owner of focus: a tap on the bare page, or the control is being taken away (some browsers say so before it is gone)
        setTimeout(() => { if (kept === k && k.n.isConnected && usable(k.n) && document.activeElement !== k.n) kept = null; }, 0);
    });
    // the helpers' row (ctx.tools) stays the stage's last row whatever a game draws again
    new MutationObserver(() => { const row = live && !live.done ? live.tools : null; if (row && (row.parentNode !== stage || [...stage.children].slice([...stage.children].indexOf(row) + 1).some((n) => !n.classList.contains('hp-arc-toast')))) { const at = document.activeElement; stage.append(row); if (at && row.contains(at)) at.focus({ preventScroll: true }); } }).observe(stage, { childList: true });
    new MutationObserver(refocus).observe(stage, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled', 'aria-disabled', 'hidden'] });
};

/* ---- the stage fits the screen (D505). On a laptop a tall stage ran under the fold (controls out of sight). Where
   the screen is wide, the stage is first narrowed (a board sized by its width gets shorter with it), then, if it is
   still too tall, drawn smaller (CSS zoom, never under 70%); the page is moved so the game's bar is the top line. A
   phone held upright is left alone: there the page scrolls. */
let fitTick = 0;
const fit = () => {
    const stage = $('[data-arc-stage]');
    stage.style.maxWidth = stage.style.zoom = '';
    root.classList.remove('is-fit');
    if (innerWidth < 768 && innerHeight > 480) return;
    const head = document.querySelector('header[data-dnav]'), top = $('[data-arc-bar]').offsetHeight + ($('.hp-arc-ctl')?.offsetHeight || 0);
    const room = innerHeight - top - (head && getComputedStyle(head).display !== 'none' && innerHeight > 480 ? 64 : 8) - 28;
    const full = stage.offsetWidth;
    for (let i = 0; i < 3 && stage.offsetHeight > room; i++) {
        const w = Math.max(full * .62, 340, stage.offsetWidth * room / stage.offsetHeight - 4);
        if (w >= stage.offsetWidth - 2) break;
        stage.style.maxWidth = Math.floor(w) + 'px';
    }
    if (stage.offsetHeight > room + 2) stage.style.zoom = Math.max(.7, room / stage.offsetHeight).toFixed(3);
    if (stage.style.maxWidth || stage.style.zoom) root.classList.add('is-fit');
};
const fitSoon = () => { cancelAnimationFrame(fitTick); fitTick = requestAnimationFrame(() => { fitTick = requestAnimationFrame(fit); }); };
/* the game's bar to the top of the screen when the stage's foot is out of sight (a wide screen; a phone on its side) */
const fitView = () => {
    if (innerWidth < 768 && innerHeight > 480) return;
    const box = $('[data-arc-stage]').getBoundingClientRect();
    if (box.bottom > innerHeight - 4 && box.top > 80 && !location.hash) scrollTo({ top: scrollY + $('[data-arc-bar]').getBoundingClientRect().top - (innerHeight > 480 ? 62 : 4), behavior: 'auto' });
};

const drawPath = () => {
    const stage = $('[data-arc-stage]'), n = stagesOf(), got = starsAt();
    const open = Math.min(n, Object.keys(got).length + 1);          // every finished stage, and the next one
    stopRound();
    view = 'path';
    setScore('');
    $('[data-arc-sheet]').hidden = true;
    stage.hidden = false;
    stage.classList.remove('is-done');
    stage.replaceChildren(el('div', { class: 'hp-arc-path' }, [
        el('p', { class: 'hp-arc-path-h', text: t('পথ: ' + digits(n) + ' ধাপ · ' + digits(pathStars()) + ' / ' + digits(n * 3) + ' তারা', 'The path: ' + plural(n, 'stage') + ' · ' + pathStars() + ' / ' + plural(n * 3, 'star')) }),
        el('ol', { class: 'hp-arc-path-m' }, [...Array(n).keys()].map((i) => el('li', {}, [el('button', {
            type: 'button', class: 'hp-arc-k' + (i + 1 === open && !got[i + 1] ? ' is-red' : ''), disabled: i + 1 > open,
            'aria-label': t('ধাপ ' + digits(i + 1), 'Stage ' + (i + 1)) + (got[i + 1] ? ', ' + digits(got[i + 1]) + '★' : ''),
            onclick: () => { stageNo = i + 1; begin({ focus: true }); },
        }, [el('b', { text: digits(i + 1) }), el('small', { text: got[i + 1] ? STAR(got[i + 1]) : '' })])]))),
    ]));
    fit();
};
const setMode = (m) => {
    mode = m;
    root.querySelectorAll('[data-arc-modes] [data-mode]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.mode === m)));
    if (m === 'path') drawPath(); else begin();
};
/* a member's way to "আমার খেলা": in the game's bar (a wide screen) and beside "আপনার সেরা" */
const memberLinks = () => { if (cfg.member && !cfg.kids) root.closest('.hp-arc-page')?.querySelectorAll('[data-arc-minelink]').forEach((a) => { a.hidden = false; a.href = MINE_URL; }); };

const setScore = (n, label) => { lastScore = [n, label]; const bar = $('[data-arc-score]'); if (bar) bar.textContent = (label ? label + ' ' : '') + digits(n); };

/* a guest's days played, in this browser; one missed day in seven does not break the run (as for signed-in players) */
const today = () => cfg.day;
const dayGap = (a, b) => Math.round((Date.parse(b + 'T00:00:00Z') - Date.parse(a + 'T00:00:00Z')) / 864e5);
const markDay = () => {
    const days = (all.days || []).filter((d) => dayGap(d, today()) < 400);
    if (!days.includes(today())) days.push(today());
    all.days = days.sort().slice(-400);
    saveAll();
};
const streak = () => {
    const days = [...(all.days || [])].sort();
    // the older daily games kept their own run in this browser (hp-khela): it still counts
    const old = read('hp-khela', {})?.streak;
    let run = 0, prev = null, rest = null;
    for (const d of days) {
        const gap = prev ? dayGap(prev, d) : 0;
        if (gap === 1) run++; else if (gap === 2 && (!rest || dayGap(rest, d) >= 7)) { rest = d; run++; } else { run = 1; rest = null; }
        prev = d;
    }
    if (!prev || dayGap(prev, today()) > 2) run = 0;
    if (old && old.last && dayGap(old.last, today()) <= 1) run = Math.max(run, Number(old.n) || 0);
    return run;
};

const stopRound = () => {
    if (!live) return;
    live.offs.forEach((off) => { try { off(); } catch (e) { /* already gone */ } });
    try { live.handle?.destroy?.(); } catch (e) { /* the game's own clean-up failed: the stage is emptied anyway */ }
    live = null;
    navAside();
};

const makeCtx = (round) => {
    const cur = cfg.mix?.[mixAt];                             // পাঁচমিশালি: this round's game
    const seed = (cur ? cur.seed : cfg.seeds?.[level] ?? 1) >>> 0;
    const on = (target, type, fn, opts) => { target.addEventListener(type, fn, opts); round.offs.push(() => target.removeEventListener(type, fn, opts)); };
    const ctx = {
        slug: cur?.slug ?? cfg.slug, lang: cur?.lang ?? cfg.lang, kids: cfg.kids, kind: cfg.kind, level: cur?.level ?? level, day: cfg.day, dayLabel: cfg.dayLabel, reduced,
        /* 'daily' | 'path' | 'short'; in the পথ, `stage` is the stage's number (1…) and data/rng are that stage's, the same for everyone */
        mode, stage: mode === 'path' ? stageNo : 0,
        /* how often this stage of the পথ was lost in the last day (0: a first go). A game that says `variants: true` beside
           `init` gets another deal from ctx.rng() each time; without it a replay of a lost stage gives two stars at most. */
        retry: round.retry || 0,
        data: cur ? cur.data : mode === 'path' ? cfg.stages?.[level]?.[stageNo - 1] ?? null : cfg.data?.[level] ?? null,
        /* the day's data of every level ({ sohoj: …, majhari: … }), in every mode: for what a game shares between its levels
           and the stages of its পথ (a word list sent once). In পাঁচমিশালি: the one level the round is played at. */
        shared: cur ? { [cur.level]: cur.data } : cfg.data || {},
        /* true only in a play-test (the page was opened with window.hpArcadeTest set): a game may hang its state on the stage then, never otherwise */
        test: Boolean(window.hpArcadeTest),
        dailySeed: seed,
        rng: (s) => rng(s === undefined ? (mode === 'path' ? seedOf(cfg.slug + '|' + level + '|' + stageNo + (round.retry && round.variants ? '|' + round.retry : '')) : seed) : s),
        /* milestones of a run: const hit = ctx.milestones([50, 100, 250]); call hit(score) as the score grows */
        milestones: (marks) => { let i = 0; return (score) => { while (i < marks.length && score >= marks[i]) { ctx.toast(digits(marks[i]) + '!', 'is-good'); sound('win'); haptic([15, 30, 15]); announce(digits(marks[i])); i++; } }; },
        /* an honest near-miss, said in play. ctx.near('আর ২ পয়েন্ট!') says the game's own true line; ctx.near(2, { within: 5,
           unit: ['পয়েন্ট', 'point'] }) says "আর ২ পয়েন্ট!" only when 2 is within 5 of the goal, and nothing when it is far. */
        near: (what, opts = {}) => {
            if (typeof what !== 'number') return ctx.toast(what, 'is-near');
            if (what > 0 && what <= (opts.within ?? 3)) ctx.toast(t('আর ' + digits(what) + (opts.unit ? ' ' + opts.unit[0] : '') + '!', 'Just ' + what + ' more' + (opts.unit ? ' ' + (what === 1 ? opts.unit[1] : many(opts.unit[1])) : '') + '!'), 'is-near');
        },
        random: () => rng((Math.random() * 4294967296) >>> 0),          // an endless game's own chance
        t, digits, plural, clusters, el, css: (text) => css(cur?.slug ?? cfg.slug, text), announce, haptic, sound,
        /* a note of the game's own pitch: ctx.tone(440, .2) (hertz, seconds); silent while the player's sound switch is off */
        tone: (hz, len = .15) => { if (!all.sound) return; try { audio ??= new (window.AudioContext || window.webkitAudioContext)(); const o = audio.createOscillator(), g = audio.createGain(), at = audio.currentTime; o.frequency.value = hz; g.gain.setValueAtTime(.0001, at); g.gain.exponentialRampToValueAtTime(.16, at + .01); g.gain.exponentialRampToValueAtTime(.0001, at + len); o.connect(g).connect(audio.destination); o.start(at); o.stop(at + len + .02); } catch (e) { /* no sound here */ } },
        /* the logo palette for a canvas (docs/DESIGN.md): no other colour belongs on a stage. `night` and `navy` are the dark grounds. */
        palette: PALETTE,
        /* the digits switch was used: fn(bengali) is called so the game can draw its numbers again (a handle's redraw() does the same) */
        onDigits: (fn) => { round.digitFns.push(fn); },
        /* D509: a game hides the level tabs while they mean nothing (two players on one phone) and shows them again */
        levelRow: (on) => { const row = $('[data-arc-levels]'); if (row) row.hidden = !on; },
        best: () => bestOf(),
        store: { get: (k, fallback) => mine.kv?.[k] ?? fallback, set: (k, v) => { (mine.kv ??= {})[k] = v; saveMine(); } },
        /* today's result of a daily puzzle at this level, if it was already played here: { score, won, detail } */
        played: () => (mode === 'daily' && mine.day?.date === cfg.day ? mine.day.levels?.[level] ?? null : null),
        on,
        /* keys: ctx.keys({ ArrowLeft() {…}, ' '() {…}, Enter() {…} }); letters come as their own key */
        keys: (map) => on(document, 'keydown', (e) => {
            if (e.ctrlKey || e.metaKey || e.altKey || /^(INPUT|TEXTAREA|SELECT)$/.test(e.target.tagName)) return;
            const fn = map[e.key] || map[e.key.toLowerCase?.()] || map['*'];
            if (fn && fn(e) !== false) e.preventDefault();
        }),
        /* a finger or a mouse dragged over an element: move(x, y, e) with x and y from 0 to 1 across it */
        drag: (target, move, end) => {
            let down = false;
            const at = (e) => { const r = target.getBoundingClientRect(); move(Math.min(1, Math.max(0, (e.clientX - r.left) / r.width)), Math.min(1, Math.max(0, (e.clientY - r.top) / r.height)), e); };
            on(target, 'pointerdown', (e) => { down = true; try { target.setPointerCapture(e.pointerId); } catch (x) { /* fine */ } at(e); });
            on(target, 'pointermove', (e) => { if (down || e.pointerType === 'mouse') at(e); });
            const up = (e) => { if (down) { down = false; end?.(e); } };
            on(target, 'pointerup', up); on(target, 'pointercancel', up);
        },
        /* a frame loop: tick(dt in seconds, capped). Stops by itself when the round ends; waits while the page is hidden. */
        loop: (tick) => {
            let last = 0, id = 0, alive = true;
            const frame = (now) => { if (!alive) return; const dt = last ? Math.min(.05, (now - last) / 1000) : 0; last = now; if (!document.hidden) tick(dt); id = requestAnimationFrame(frame); };
            id = requestAnimationFrame(frame);
            const stop = () => { alive = false; cancelAnimationFrame(id); };
            round.offs.push(stop);
            return stop;
        },
        /* a countdown: ctx.timer(60, (left) => {…}, () => {…}) → { stop(), left() }. Stops with the round. */
        timer: (seconds, tick, end) => {
            let left = seconds;
            tick?.(left);
            const id = setInterval(() => { if (document.hidden) return; left -= 1; tick?.(left); if (left <= 5 && left > 0) sound('tick'); if (left <= 0) { clearInterval(id); end?.(); } }, 1000);
            round.offs.push(() => clearInterval(id));
            return { stop: () => clearInterval(id), left: () => left };
        },
        /* a clock that counts up: ctx.clock((secs) => {…}) → { stop(), secs() }. Starts at once; waits while the page is hidden. */
        clock: (tick) => {
            let secs = 0;
            tick?.(secs);
            const id = setInterval(() => { if (!document.hidden) tick?.(++secs); }, 1000);
            round.offs.push(() => clearInterval(id));
            return { stop: () => clearInterval(id), secs: () => secs };
        },
        /* seconds since start() */
        elapsed: () => (round.started ? Math.round((Date.now() - round.started) / 1000) : 0),
        later: (fn, ms) => { const id = setTimeout(fn, ms); round.offs.push(() => clearTimeout(id)); return id; },
        /* PLAN 2 (D2): a shuffled bag for an endless game: no item again until the bag is empty, and the last 20 of
           the old bag cannot open the new one. Kept in this browser. next() gives an index into `count` items. */
        bag: (name, count) => () => {
            const bags = (mine.bags ??= {});
            let b = bags[name];
            if (!b || b.n !== count || !b.left.length) {
                const tail = b && b.n === count ? b.tail || [] : [];
                let order = rng((Math.random() * 4294967296) >>> 0).shuffle([...Array(count).keys()]);
                if (count > 40) { const keep = new Set(tail.slice(-20)); order = [...order.filter((i) => !keep.has(i)), ...order.filter((i) => keep.has(i))]; }
                b = bags[name] = { n: count, left: order, tail: [] };
            }
            const i = b.left.shift();
            b.tail = [...(b.tail || []), i].slice(-20);
            saveMine();
            return i;
        },
        /* a free-entry word game refused a word (it is not on our list): a small link under the stage sends that word to
           the desk's শব্দের অভিযোগ, once, if the player asks. Only where the server offers it (cfg.ask); gone with the round. */
        refused: (word) => { if (cfg.ask && cfg.report && !round.done && typeof word === 'string' && word) askFor(word); },
        /* a short note over the stage; ctx.toast(text, kind, 'bottom') puts it at the foot (a game whose top row must stay readable) */
        toast: (text, kind = '', where = '') => {
            const stage = $('[data-arc-stage]');
            stage.querySelector('.hp-arc-toast')?.remove();
            /* a canvas game writes its own top line (score, word, chances) inside the canvas: the note then sits on the
               stage's upper edge, over the shell's own row, and covers nothing of the play */
            const cv = where ? null : stage.querySelector('canvas');
            const over = cv && cv.clientHeight > 200 && cv.getBoundingClientRect().top - stage.getBoundingClientRect().top < 60;
            const tip = el('p', { class: 'hp-arc-toast ' + kind + (where === 'bottom' ? ' is-low' : over ? ' is-over' : ''), text, role: 'status' });
            stage.append(tip);
            setTimeout(() => tip.remove(), 1600);
        },
        /* the round has begun (call at the player's first move): the clock starts, the page's bars step aside */
        start: () => {
            if (round.started || round.done) return;
            round.started = Date.now();
            navAside();
            if (cur) mixCap(round);
            if (cur && mixAt) round.token = mixTok;             // one run, one token: asked at the first of the five
            else if (cfg.member && !round.practice && !round.path) round.token = mixTok = post(cfg.start, { slug: cfg.slug, level }).then((j) => j.token || null);
            else beacon('start');
            all.recent = [cfg.slug, ...(all.recent || []).filter((s) => s !== cfg.slug)].slice(0, 8);
            saveAll();
        },
        score: setScore,
        /* draw again and keep the keyboard where it was: ctx.redraw(() => board.replaceChildren(…)). (The shell also
           watches the stage, so a plain replaceChildren keeps focus too; this says it out loud and works at once.) */
        redraw: (fn) => { const out = fn?.(); refocus(); return out; },
        /* the four helpers every puzzle shares, worded and placed the same everywhere: ctx.tools({ undo() {}, hint() {},
           restart() {}, stop() {} }) → { el, set(name, { disabled, hidden, label }) }. Append `el` at the foot of the play. */
        tools: (map, opts = {}) => {
            const btn = {}, keys = TOOLS.filter((k) => map[k]), sure = {};
            /* opts.confirm: ['stop'] → the first tap only asks ("আবার টিপুন" for four seconds), the second does it: for a stop that ends the day's one go */
            const run = (k) => { if (round.done || btn[k].disabled) return; if (!opts.confirm?.includes(k) || sure[k]) { sure[k] = 0; note(k, notes[k]); return map[k](); }
                sure[k] = 1; note(k, t('আবার টিপুন', 'Tap again')); announce(word(k) + ': ' + t('আবার টিপুন', 'Tap again')); const id = setTimeout(() => { sure[k] = 0; note(k, notes[k]); }, 4000); round.offs.push(() => clearTimeout(id)); };
            const notes = {}, note = (k, text) => { const n = btn[k].querySelector('small'); n.textContent = text || ''; n.hidden = !text; };
            const row = el('div', { class: 'hp-arc-toolrow', 'data-arc-tools': '', 'data-n': keys.length, role: 'group', 'aria-label': t('খেলার সাহায্য', 'Game helpers') }, keys.map((k) => (btn[k] = el('button', { type: 'button', class: 'hp-arc-k is-soft hp-arc-tool', 'data-key': 'tool-' + k, 'data-tool': k, onclick: () => run(k) }, [
                el('svg', { viewBox: '0 0 24 24', width: 20, height: 20, fill: 'none', stroke: 'currentColor', 'stroke-width': 2.2, 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'aria-hidden': 'true' }, [el('path', { svg: true, d: TOOL_ICON[k] })]),
                el('span', { text: word(k) }), el('small', { hidden: true })]))));
            round.tools?.remove();
            round.tools = row;
            $('[data-arc-stage]').append(row);                  // always the stage's last row: begin() and the stage's watcher keep it there
            /* set('hint', { disabled, hidden, note }): `note` is a short cost or count beside the word ("−৫ সে.", "২ বাকি"); the word itself is the shell's */
            /* `btn.undo` … are the row's own buttons (to switch off, to click from a key); a game never draws one of its own */
            return { el: row, btn, set: (k, o = {}) => { const b = btn[k]; if (!b) return; if ('disabled' in o) b.disabled = Boolean(o.disabled); if ('hidden' in o) b.hidden = Boolean(o.hidden);
                if ('note' in o) { notes[k] = o.note || ''; if (!sure[k]) note(k, notes[k]); } } };
        },
        /* the shell's word for a shared helper, for a line that names it: ctx.word('undo') → "ফেরান" */
        word,
        finish: (result) => (cur ? mixNext(round, result) : finish(round, result)),
        share: (result) => share(result ?? round.result ?? {}),
        /* an ad between rounds: nothing happens unless the site has it switched on (it is off). Always resolves. */
        adBreak: () => Promise.resolve(false),
        /* a rewarded hint or extra try: resolves true only when an ad was watched to the end. Off: always false. */
        reward: () => Promise.resolve(false),
        rewards: Boolean(cfg.ads?.rewarded),
    };
    if (ctx.test) window.hpArcadeLive = ctx;   // a play-test page only: the smoke run ends a round a bot cannot solve
    return ctx;
};

/* "এই শব্দটা যোগ করতে বলুন": one line under the stage for the last refused word (ctx.refused) */
const askFor = (word) => {
    const stage = $('[data-arc-stage]');
    root.querySelector('[data-arc-ask]')?.remove();
    const shown = en ? word.toUpperCase() : word;
    const link = el('button', { type: 'button', class: 'hp-arc-link', text: '“' + shown + '”: ' + t('এই শব্দটা যোগ করতে বলুন', 'Ask us to add this word') });
    const box = el('p', { class: 'hp-arc-ask', 'data-arc-ask': '', 'data-arc-keep': '', role: 'status' }, [link]);
    link.addEventListener('click', () => { link.disabled = true; import('./report.js').then((m) => m.ask({ cfg, t, word, shown, box })); });
    stage.after(box);
};

const begin = (opts = {}) => {
    root.querySelector('[data-arc-ask]')?.remove();
    stopRound();
    if (cfg.mix) { mode = 'short'; if (!opts.go) { mixAt = 0; mixSum = 0; mixTok = null; } }
    const def = cfg.mix ? games[cfg.mix[mixAt].slug] : games[cfg.slug];
    if (!def) return;
    const stage = $('[data-arc-stage]'), sheet = $('[data-arc-sheet]');
    if (remindKept) { remindKept.hidden = true; root.append(remindKept); }      // the reminder ask outlives the sheet it was shown in
    sheet.hidden = true; sheet.replaceChildren();
    delete sheet.dataset.tone;
    stage.hidden = false;
    stage.replaceChildren();
    stage.classList.remove('is-done');
    // a daily game finished today and opened again: the day's result again (with its share button), practice one tap away.
    // A game that keeps its finished board on the stage (replay: false) draws it itself and the result stands under it.
    const done = !opts.practice && mode !== 'path' ? dayDone() : null;
    // (D507) …unless this browser never held that board (the member finished it on another device): then the kept result stands alone
    const here = mine.day?.date === cfg.day && mine.day.levels?.[level];
    if (done && (def.replay !== false || !here)) { drawDone(done); return; }
    // a daily puzzle already finished today (in this browser, or on this account): another go is practice, never a second score
    const doneToday = cfg.kind === 'daily' && ((mine.day?.date === cfg.day && mine.day.levels?.[level]) || cfg.doneToday?.[level] !== undefined);
    // a stage of the পথ lost in the last day: the same deal would hand the answer back, so the game deals another (variants) or the stars are capped
    const lostAt = mode === 'path' ? mine.lost?.[level]?.[stageNo] : null;
    const retry = lostAt && Date.now() - lostAt.at < 864e5 ? lostAt.n : 0;
    const round = live = { started: 0, done: false, offs: [], digitFns: [], result: null, practice: Boolean(opts.practice || doneToday) && mode !== 'path', path: mode === 'path', retry, variants: def.variants === true };
    view = 'round';
    kept = null;
    setScore('');
    try { round.handle = (cfg.mix ? def.short : def.init).call(def, stage, makeCtx(round)) || {}; } catch (e) {
        stage.replaceChildren(el('p', { class: 'hp-arc-noscript', text: t('খেলাটা চালু করা গেল না। পাতাটা আবার খুলে দেখুন।', 'The game could not start. Please open the page again.') }));
        throw e;
    }
    if (done) { const d = done; const r = { score: d.score, won: d.won, text: d.text, share: d.share, card: d.card, stars: d.stars, record: d.record };
        drawSheet({ quiet: true, head: d.head || t('আজকের খেলা হয়ে গেছে', "Today's game is done"), tone: d.won && d.score > 0 ? 'kept' : 'calm', score: d.score, stars: d.stars || 0, coin: true, won: d.won, lines: d.text ? [[d.text, 'is-note']] : [], boxes: [],
            buttons: [stagesOf() && !cfg.kids && !cfg.mix ? act('button', 'is-again', 'next', t('পথে খেলুন', 'Play the path'), t(digits(stagesOf()) + 'টা ধাপ', plural(stagesOf(), 'stage')), { type: 'button', 'data-again': 'path', onclick: () => setMode('path') }) : null,
                cfg.kids ? null : act('button', 'is-share', 'share', t('শেয়ার করুন', 'Share'), '', { type: 'button', onclick: () => share(r) }), cfg.next?.[0] ? act('a', 'is-next', 'next', t('পরের খেলা', 'Next game'), cfg.next[0].name, { href: cfg.next[0].url }) : null] }); }
    if (round.tools && stage.lastElementChild !== round.tools) stage.append(round.tools);
    if (cfg.mix) {                                            // which of the five this is, said for a moment
        const tip = el('p', { class: 'hp-arc-toast is-low', role: 'status', text: digits(mixAt + 1) + ' / ' + digits(cfg.mix.length) + ' · ' + cfg.mix[mixAt].name });
        stage.append(tip);
        setTimeout(() => tip.remove(), 2200);
        mixSkip(round);
    }
    showBest();
    fit(); fitSoon();
    if (opts.focus) { stage.querySelector('button, [tabindex="0"]')?.focus({ preventScroll: true }); toStage(); }
    navAside();
};

/* পাঁচমিশালি never waits on one round: from the player's first move a round has MIX_CAP seconds (a game's own short round
   ends sooner), with a word ten seconds before; and "এই দানটা ছাড়ুন" under the stage gives the round up for no points. */
const MIX_CAP = 75;
const mixCap = (round) => {
    const warn = setTimeout(() => { if (!round.done) { const tip = el('p', { class: 'hp-arc-toast is-near', role: 'status', text: 'আর ১০ সেকেন্ড' }); $('[data-arc-stage]').append(tip); setTimeout(() => tip.remove(), 1600); } }, (MIX_CAP - 10) * 1000);
    const cap = setTimeout(() => mixNext(round, { score: 0 }), MIX_CAP * 1000);
    round.offs.push(() => { clearTimeout(warn); clearTimeout(cap); });
};
const mixSkip = (round) => {
    root.querySelector('.hp-arc-skip')?.remove();
    if (!round) return;
    $('[data-arc-stage]').after(el('p', { class: 'hp-arc-skip' }, [el('button', { type: 'button', class: 'hp-arc-link', text: mixAt >= cfg.mix.length - 1 ? 'এই দানটা ছাড়ুন: ফল দেখুন →' : 'এই দানটা ছাড়ুন →', onclick: () => mixNext(round, { score: 0 }) })]));
};
/* পাঁচমিশালি: a short round is over (0-100 points); a card names the next game, then it begins; after the fifth, the sum */
const mixNext = (round, result) => {
    if (round.done) return;
    mixSum += Math.max(0, Math.min(100, Math.round(Number(result?.score) || 0)));
    mixSkip(null);
    if (mixAt >= cfg.mix.length - 1) return finish(round, { score: mixSum, won: true, quality: mixSum / (100 * cfg.mix.length) });
    round.done = true;
    const practice = round.practice;
    stopRound();
    mixAt++;
    const stage = $('[data-arc-stage]');
    stage.replaceChildren(el('div', { class: 'hp-arc-start' }, [
        el('p', { class: 'hp-arc-start-how', text: digits(mixAt) + ' / ' + digits(cfg.mix.length) + ' · ' + digits(mixSum) + ' পয়েন্ট' }),
        el('p', { class: 'hp-arc-challenge', text: 'এবার: ' + cfg.mix[mixAt].name }),
        el('button', { type: 'button', class: 'hp-arc-go', text: 'চলুন', onclick: () => begin({ go: true, practice, focus: true }) }),
    ]));
    stage.querySelector('button').focus({ preventScroll: true });
};

const countUp = (node, to) => {
    const say = (n) => { node.textContent = digits(Number(n).toLocaleString('en-IN')); };
    if (reduced || to < 3) { say(to); return; }
    const t0 = performance.now(), ms = Math.min(1100, 300 + to * 4);
    const step = (now) => { const p = Math.min(1, (now - t0) / ms); say(Math.round(to * (1 - (1 - p) ** 3))); if (p < 1) requestAnimationFrame(step); };
    requestAnimationFrame(step);
};

/* PLAN 2 (C): three wins in a row at a level → "এবার মাঝারি?"; two fails → the easier one. Offered, never forced. */
const suggestLevel = (won) => {
    const keys = cfg.levels.map((l) => l.key);
    if (keys.length < 2 || cfg.kind === 'versus') return null;
    const run = (mine.run ??= {});
    run[level] = won ? Math.max(0, run[level] || 0) + 1 : Math.min(0, run[level] || 0) - 1;
    const i = keys.indexOf(level);
    if (run[level] >= 3 && i < keys.length - 1) { run[level] = 0; return cfg.levels[i + 1]; }
    if (run[level] <= -2 && i > 0) { run[level] = 0; return cfg.levels[i - 1]; }
    return null;
};

const finish = (round, result) => {
    if (round.done) return;
    round.done = true;
    round.result = result = { score: 0, won: true, ...result };
    const score = Math.max(0, Math.round(Number(result.score) || 0));
    const stage = $('[data-arc-stage]'), sheet = $('[data-arc-sheet]');
    round.offs.splice(0).forEach((off) => { try { off(); } catch (e) { /* gone */ } });
    stage.classList.add('is-done');

    const daily = cfg.kind === 'daily' && !round.path, versus = cfg.kind === 'versus';
    // stars: what the game says, or by how well it went: finished 1, well 2, perfectly 3
    const q = result.quality ?? (result.won ? 1 : 0);
    // nothing scored (where more is better) is not a win to cheer: no star, the calm sheet (a পথ stage keeps the game's own verdict)
    const zero = !versus && !cfg.kids && !round.path && cfg.dir !== 'low' && score === 0;
    let stars = versus || zero ? 0 : Math.max(0, Math.min(3, Math.round(result.stars ?? (result.won ? (q >= 1 ? 3 : q >= .75 ? 2 : 1) : 0))));
    // a stage of the পথ that was just lost and is played again with the same deal: two stars at most (the answer was seen)
    const capped = round.path && round.retry > 0 && !round.variants && stars > 2;
    if (capped) stars = 2;
    if (round.path) {
        const lost = ((mine.lost ??= {})[level] ??= {});
        if (!result.won) lost[stageNo] = { at: Date.now(), n: (round.retry || 0) + 1 };
        else if (round.variants || !round.retry) delete lost[stageNo];
    }
    let starGain = 0;
    if (round.path && stars) { const got = starsAt(); starGain = Math.max(0, stars - (got[stageNo] || 0)); got[stageNo] = Math.max(got[stageNo] || 0, stars); }
    else if (!round.practice && stars > (mine.top || 0)) { starGain = stars - (mine.top || 0); mine.top = stars; }
    mine.rounds = (mine.rounds || 0) + 1;
    const wasFull = (mine.mastery || 0) >= 100;
    mine.mastery = mastery();
    if (cfg.special && starGain) starGain *= 2;               // আজকের বিশেষ: today this game's stars count double
    all.stars = (all.stars || 0) + starGain;
    if (!cfg.kids) {
        // what was finished today (for the day's three tasks on the games home) and which shelves this player likes
        const log = all.log?.date === cfg.day ? all.log : (all.log = { date: cfg.day, games: {} });
        const mark = (log.games[cfg.slug] ??= { n: 0 });
        mark.n++;
        if (mine.rounds === 1) mark.first = 1;
        if (cfg.group) (all.taste ??= {})[cfg.group] = (all.taste[cfg.group] || 0) + 1;
    }
    // an honest stop: after twenty minutes of play without a five-minute pause, one quiet line (never a lock)
    const now = Date.now(), sess = (all.sess ??= { from: now, last: now, said: 0 });
    if (now - sess.last > 3e5) { sess.from = now; sess.said = 0; }
    sess.last = now;
    const pause = now - sess.from > 12e5 && now - sess.said > 12e5;
    if (pause) sess.said = now;
    if (round.path) round.practice = true;                    // a stage's score stays in this browser: no board, no league
    const before = round.path ? null : bestOf();
    // a first score (nothing kept before, or only a zero) is not "beating the old best": it gets its own line
    const first = before === null || (cfg.dir !== 'low' && before === 0);
    const record = !versus && !round.practice && !round.path && !first && better(score, before) && (cfg.dir === 'low' || score > 0);
    if (!versus && !round.practice && (before === null || better(score, before))) { (mine.best ??= {})[level] = score; }
    if (daily && !round.practice) {
        if (mine.day?.date !== cfg.day) mine.day = { date: cfg.day, levels: {} };
        mine.day.levels[level] = { score, won: Boolean(result.won), detail: result.detail ?? null };
    }
    const nextLevel = cfg.kids ? null : suggestLevel(Boolean(result.won));
    saveMine();
    all.plays = (all.plays || 0) + 1;
    if (!round.practice) markDay(); else saveAll();
    const run = streak();

    sound(result.won && !zero ? (record || stars === 3 ? 'win' : 'good') : 'lose');
    if (result.won && !zero) haptic(record || stars === 3 ? [20, 40, 30] : 18);

    kidEn = Boolean(cfg.kids && !en && mine.kv?.en);   // the grown-up chose English instructions in this children's game

    /* A lost round is "close" only with proof: the game gives `miss` (how far from the goal) and `close` (how near counts
       as close; the detail file's 'close' otherwise). A headline that claims closeness without it is replaced by the plain one. */
    const lostHead = t('এবার হল না', 'Not this time');
    const miss = Number.isFinite(result.miss) ? Math.abs(result.miss) : null, closeAt = result.close ?? cfg.close ?? null;
    const isClose = !result.won && miss !== null && closeAt !== null && miss > 0 && miss <= closeAt;
    const claims = /কাছে|কাছাকাছি|একটুর জন্য|so close|very close|nearly|almost/i.test(result.title || '');
    const head = (!result.won || zero) && !versus && (claims || !result.title) ? (isClose ? result.title || t('খুব কাছে গিয়েছিলেন!', 'So close!') : lostHead)
        : record ? (cfg.kids ? t('আরও ভালো হল!', 'Even better!') : t('নিজের সেরা!', 'A new best!')) : result.title || (versus ? t('খেলা শেষ', 'Game over') : t('দারুণ!', 'Well played!'));
    /* how big the moment is: a new best or three stars gets the most; a loss or a zero is calm (no ribbon, no confetti);
       a children's game is gentle; a two-player game has no score to strike */
    const tone = versus ? 'plain' : !result.won || zero ? 'calm' : cfg.kids ? 'kid' : record || stars === 3 ? 'big' : 'win';
    const lines = [];
    const line = (text, cls = '') => lines.push([text, cls]);
    if (record && result.title) line(result.title, 'is-streak');
    if (result.text) line(result.text, 'is-note');
    if (isClose) line(t('লক্ষ্য থেকে মাত্র ' + digits(miss) + ' দূরে থেমেছেন।', 'You stopped only ' + miss + ' away.'), 'is-streak');
    /* D507: the words follow what can really be done next. A daily game's counted go is used once it is finished, won
       or lost: "have another go" was untrue there. Then the sheet says when the next one comes and offers what is
       open now: the পথ where the game has one, else the same game again as practice. */
    const dayOver = daily && !round.practice, hasPath = Boolean(stagesOf()) && !cfg.kids && !cfg.mix;
    const fixed = daily && games[cfg.slug]?.replay === false;      // a daily game kept as it was left has no second go: its day is done
    if (tone === 'calm' && !cfg.kids && dayOver) line((cfg.tomorrow ? t(cfg.tomorrow[0], cfg.tomorrow[1]) : t('আজকের খেলা এখানেই শেষ। কাল নতুন খেলা।', "That is today's game. Come back tomorrow for a new one.")) + (hasPath ? t(' ততক্ষণ পথের ধাপগুলো খেলুন।', ' Until then, play the stages of the path.') : fixed ? '' : t(' ততক্ষণ অনুশীলন চলুক।', ' Until then you can practise.')), 'is-note');
    else if (tone === 'calm' && !isClose && !cfg.kids) line(t('আর একবার চেষ্টা করুন: পরের বার হবে।', 'Have another go: next time it will come.'), 'is-note');
    if (tone === 'calm' && cfg.kids) line(t('আর একবার খেলো, এবার হবে।', 'Play once more, you can do it.'), 'is-note');
    if (capped) line(t('এই ধাপটা একটু আগে হাতছাড়া হয়েছিল, তাই এবার দুটো তারা। তিন তারার জন্য কাল আবার আসুন।', 'You lost this stage a little while ago, so two stars this time. Come back tomorrow for the third.'), 'is-note');
    // near the best without beating it: said only when it is true
    if (!versus && !cfg.kids && !round.practice && before !== null && !record && cfg.dir !== 'low' && before > score && before - score <= Math.max(2, Math.round(before * .1))) line(t('নিজের সেরা থেকে মাত্র ' + digits(before - score) + ' কম!', 'Only ' + (before - score) + ' short of your best!'), 'is-streak');
    // the day's special doubles the stars that go to the player's own store (the looks of the share card); the পথ counts its own stars once
    if (cfg.special && starGain) line(t('আজকের বিশেষ: আপনার তারার ভাঁড়ারে দ্বিগুণ জমল (+' + digits(starGain) + ')', "Today's special: double stars for your collection (+" + starGain + ')'), 'is-ribbon');
    if (!wasFull && mine.mastery >= 100) line(cfg.kids ? t('এই খেলায় তুমি ওস্তাদ: ১০০%!', 'You have mastered this game: 100%!') : t('এই খেলায় আপনি ওস্তাদ: ১০০%!', 'You have mastered this game: 100%!'), 'is-ribbon');
    if (cfg.kids && first && result.won && score > 0) line(t('প্রথম বার খেললে: এটাই এখন তোমার সেরা।', 'Your first go: this is your best now.'), 'is-streak');
    if (round.practice && !round.path) line(t('অনুশীলন: আজকের প্রথম ফলটাই গোনা হয়েছে।', 'Practice: today\'s first result is the one that counts.'));
    // under the ribbon of a new best: what it was and by how much it was passed
    const sub = record && !cfg.kids ? t('আগের সেরা ', 'Your best before: ') + unit(before) + ' · ' + t('আজ ' + digits(Math.abs(score - before)) + (cfg.dir === 'low' ? ' কম' : ' বেশি'), Math.abs(score - before) + (cfg.dir === 'low' ? ' less today' : ' more today')) : '';

    /* the boxes: the run of days, the player's best (or the পথ), the place among this week's players. None in a
       children's or a two-player game: stars and praise are enough there. */
    const boxes = [];
    let rankBox = null;
    if (!cfg.kids && !versus) {
        if (run >= 1 && !round.path) boxes.push(box(t('টানা খেলা', 'Days in a row'), plural(run, t('দিন', 'day')), [weekDots(), el('i', { text: round.practice ? '' : run > 1 ? t('আজকের দাগ পড়ল', 'Today is marked') : t('কাল এলে ২ দিন হবে', 'Come tomorrow to make it 2') })], 'is-run'));
        if (round.path) boxes.push(box(t('এই পথে', 'On this path'), plural(pathStars(), t('তারা', 'star')), t('ধাপ ' + digits(stageNo) + ' / ' + digits(stagesOf()), 'Stage ' + stageNo + ' of ' + stagesOf())));
        else if (bestOf() !== null && !(cfg.dir !== 'low' && bestOf() === 0)) boxes.push(box(t('আপনার সেরা', 'Your best'), unit(bestOf()), record ? t('আজই হল ✓', 'Set just now ✓') : first && !round.practice ? t('প্রথম বার: এটাই এখন সেরা', 'Your first go: the best so far') : levelName()));
        if (!round.practice && cfg.place) {
            rankBox = cfg.member ? box(t('এ সপ্তাহে আপনি', 'You, this week'), '…', t('হিসেব হচ্ছে', 'Working it out'), 'is-rank')
                : box(t('সেরাদের তালিকা', 'The leaderboard'), t('নাম তুলুন', 'Add your name'), el('a', { href: '/login/?next=' + encodeURIComponent(new URL(cfg.url).pathname), text: t('সাইন ইন করুন (বিনামূল্যে) →', 'Sign in (free) →') }), 'is-rank is-guest');
            boxes.push(rankBox);
        }
    }

    const more = round.path && stars && stageNo < stagesOf();
    // the first action says what it does: the next stage; the পথ after the day's counted game; practice of today's game; a real new round
    const again = dayOver && hasPath ? act('button', 'is-again', 'next', t('পথে খেলুন', 'Play the path'), t(digits(stagesOf()) + 'টা ধাপ', plural(stagesOf(), 'stage')), { type: 'button', 'data-again': 'path', onclick: () => setMode('path') })
        : fixed ? null
        : dayOver ? act('button', 'is-again', 'again', t('অনুশীলন করুন', 'Practise'), t('পয়েন্ট ছাড়া', 'no points'), { type: 'button', 'data-again': 'practice', onclick: () => begin({ focus: true, practice: true }) })
        : act('button', 'is-again', more ? 'next' : 'again', more ? t('পরের ধাপ', 'Next stage') : cfg.kids ? t('আবার খেলো', 'Play again') : t('আবার খেলুন', 'Play again'), daily && !more && !round.path ? t('অনুশীলন', 'practice') : '',
            { type: 'button', 'data-again': more ? 'stage' : 'round', onclick: () => { if (more) stageNo++; begin({ focus: true, practice: daily }); } });
    const shareBtn = cfg.kids || versus ? null : act('button', 'is-share', 'share', t('শেয়ার করুন', 'Share'), '', { type: 'button', onclick: () => share(result) });
    // "এরপর এটা": by turns a game of this shelf and one of a shelf the player has liked or not yet tried; never one just played
    const fresh = (cfg.next || []).filter((o) => !(all.recent || []).includes(o.slug));
    const other = fresh.filter((o) => o.group !== cfg.group).sort((a, b) => (all.taste?.[b.group] || 0) - (all.taste?.[a.group] || 0));
    const pick = (mine.rounds % 2 === 0 && other[0]) || fresh[0] || cfg.next?.[0];
    const next = pick ? act('a', 'is-next', 'next', cfg.kids ? t('পরের খেলা', 'Next game') : t('পরের খেলা', 'Next game'), pick.name, { href: pick.url }) : null;
    const extra = el('div', { class: 'hp-arc-sheet-x' });
    if (nextLevel) extra.append(el('button', { type: 'button', class: 'hp-arc-link', text: t('এবার ' + nextLevel.label + '?', 'Try ' + nextLevel.label + '?'), onclick: () => setLevel(nextLevel.key, true) }));
    if (round.path) extra.append(el('button', { type: 'button', class: 'hp-arc-link', text: t('পথের মানচিত্র', 'The map of stages'), onclick: () => drawPath() }));
    else if (dayOver && hasPath) { if (!fixed) extra.append(el('button', { type: 'button', class: 'hp-arc-link', text: t('আজকেরটা আবার (অনুশীলন, পয়েন্ট ছাড়া)', "Today's game again (practice, no points)"), onclick: () => begin({ focus: true, practice: true }) })); }
    else if (stagesOf() && !cfg.kids) extra.append(el('button', { type: 'button', class: 'hp-arc-link', text: t('আরও চাই? পথে ' + digits(stagesOf()) + 'টা ধাপ আছে →', 'Want more? The path has ' + plural(stagesOf(), 'stage') + ' →'), onclick: () => setMode('path') }));
    if (cfg.member && !cfg.kids) extra.append(el('a', { href: MINE_URL, text: t('আমার খেলা →', 'My games →') }));
    if (en) extra.append(el('a', { href: cfg.hub + '#tak-english', text: 'All English games →' }));
    if (cfg.report) extra.append(el('button', { type: 'button', class: 'hp-arc-link', text: t('কোনো শব্দ বা প্রশ্নে ভুল দেখলেন? জানান', 'Seen a wrong word or question? Tell us'),
        onclick: (e) => { const button = e.currentTarget; import('./report.js').then((m) => m.open({ cfg, el, t, host: extra, button })); } }));
    if (pause) extra.append(el('p', { class: 'is-note', text: cfg.kids ? t('অনেকক্ষণ খেলছ। একটু বিরতি?', 'You have been playing a while. A short break?') : t('অনেকক্ষণ খেলছেন। একটু বিরতি?', 'You have been playing a while. A short break?') }));
    if (daily && !cfg.kids) extra.append(el('p', { class: 'is-note', text: t('নতুন খেলা আসে রোজ রাত বারোটায় (ভারতের সময়)।', 'A new game arrives every midnight, India time.') }));
    // the ask to be reminded: only now, after a finished game, and only where the browser can do it
    const remind = $('[data-arc-remind]') || remindKept;
    if (remind && !cfg.kids && remind.querySelector('[data-push-topic]:not([hidden])') && remind.querySelector('[data-push-topic]').getAttribute('aria-pressed') !== 'true') { remindKept = remind; remind.hidden = false; extra.append(remind); }
    // after the third game on this phone: a hint that the site can sit on the home screen (it has an app manifest, D127)
    if (!cfg.kids && all.plays === 3 && !window.matchMedia?.('(display-mode: standalone)').matches) {
        extra.append(el('p', { class: 'is-note' }, [t('খেলাঘর হাতের কাছে রাখতে চান? ', 'Want the games one tap away? '), el('a', { href: '/app/', text: t('ফোনের হোম স্ক্রিনে রাখুন', 'Add Hatpakha to your home screen') })]));
    }
    // a finished daily game: the day's result is kept in this browser, so the sheet (and its share button) is there on a later visit today
    if (daily && !round.practice) { Object.assign(mine.day.levels[level], { stars, head, text: result.text || '', share: result.share || '', card: result.card || '', record: record ? 1 : 0 }); saveMine(); }
    drawSheet({ head, sub, tone, score, stars, coin: !versus, lines, boxes, buttons: [again, shareBtn, next], extra, record, won: result.won });
    announce(head + (versus ? '' : '। ' + unit(score)));
    showBest();
    const ad = document.querySelector('[data-arc-ad]');      // the ad place under the result: never before the first round is over
    if (ad) ad.hidden = false;

    if (round.practice || versus) return;
    if (!cfg.member) { beacon('finish'); return; }
    /* a member's score goes to the server; the rank box says what came back. A score that could not be saved is said
       plainly (never a silent sheet that looks as if all went well). */
    const failed = () => { if (rankBox) { rankBox.classList.add('is-failed'); rankBox.replaceChildren(el('small', { text: t('সেরাদের তালিকা', 'The leaderboard') }), el('span', { role: 'alert', text: dayOver ? t('ফলটা জমা পড়ল না: নেট দেখে নিন। আজকের ফল এই ফোন বা কম্পিউটারে রইল।', 'This result could not be saved: check your connection. Today\'s result is kept on this device.') : t('ফলটা জমা পড়ল না: নেট দেখে আর একবার খেলে দেখুন। আপনার সেরা এই ফোন বা কম্পিউটারে রইল।', 'This result could not be saved: check your connection and play once more. Your best is kept on this device.') })); } };
    // D509: a round ended before its first move (a stop at once) never asked for a token: there is nothing to send, and nothing failed
    if (!round.token) { rankBox?.remove(); return; }
    Promise.resolve(round.token).then((token) => (token ? post(cfg.score, { token, score, won: Boolean(result.won), quality: result.quality ?? (result.won ? 1 : 0), detail: result.detail && typeof result.detail === 'object' ? result.detail : null }) : null))
        .then((j) => {
            /* D510: sent twice (409): the first one is saved, nothing to say. Refused (422): said in a line, never a silent sheet.
               A round left open too long is told so; any other refusal gets one neutral line that gives no limit away. */
            if (!j || !j.ok) {
                if (j && j.http === 409) rankBox?.remove();
                else if (j && j.http === 422) {
                    const late = j.message === 'expired';
                    const line = late
                        ? (dayOver ? t('এই খেলাটা অনেকক্ষণ খোলা ছিল, তাই পয়েন্ট ধরা হয়নি। আজকের ফল এই ফোন বা কম্পিউটারে রইল।', 'This round was open for too long, so its points were not counted. Today\'s result is kept on this device.')
                            : t('এই খেলাটা অনেকক্ষণ খোলা ছিল, তাই পয়েন্ট ধরা হয়নি। আর একবার খেলুন।', 'This round was open for too long, so its points were not counted. Play once more.'))
                        : t('এই পয়েন্ট তালিকায় ধরা হয়নি।', 'These points were not counted on the leaderboard.');
                    if (rankBox) { rankBox.classList.add('is-failed'); rankBox.replaceChildren(el('small', { text: t('সেরাদের তালিকা', 'The leaderboard') }), el('span', { role: 'status', 'data-arc-refused': late ? 'late' : 'kept-off', text: line })); }
                } else failed();
                return;
            }
            if (rankBox) {
                const foot = [j.count > 1 && j.rank ? t(digits(j.count) + ' জনের মধ্যে', 'of ' + j.count + ' players') : '', j.league ? t('সেরাদের তালিকায় +' + digits(j.league) + ' পয়েন্ট', '+' + j.league + ' league points') + (j.today ? t(' · আজ মোট ' + digits(j.today), ' · ' + j.today + ' today') : '') : ''].filter(Boolean).join(' · ');
                rankBox.replaceChildren(el('small', { text: t('এ সপ্তাহে আপনি', 'You, this week') }), el('b', { text: j.rank ? t(digits(j.rank) + ' নম্বরে', 'Number ' + j.rank) : t('তালিকার বাইরে', 'Off the board') }),
                    el('span', { text: foot || (j.rank ? t('এই খেলার সাপ্তাহিক তালিকায়', "On this game's weekly board") : t('আপনার নাম তালিকায় লুকোনো', 'Your name is hidden from the boards')) }));
                if (j.rank && j.rank <= 3) rankBox.classList.add('is-top');
            }
            if (j.streak > run) { const b = $('[data-arc-sheet] .is-run b'), f = $('[data-arc-sheet] .is-run span > i:last-child'); if (b) b.textContent = plural(j.streak, t('দিন', 'day')); if (f) f.textContent = t('আজকের দাগ পড়ল', 'Today is marked'); }
            const board = document.querySelector('[data-arc-board]');
            if (board && j.board) board.innerHTML = j.board;      // server-drawn rows (names escaped by Blade)
        });
};

/* ---- the result sheet's parts (D505): the ribbon, the struck coin with the score counting up, the stars, the boxes,
   three actions in thumb reach. A calm sheet (a loss, a zero) has no ribbon and no confetti; a win has both. ---------- */
const MINE_URL = cfg?.mine || '/account/profile/#songroho';
let remindKept = null;
const ICON = { again: 'M4 12a8 8 0 1 0 2.6-5.9M4 4v5h5', share: 'M8.6 13.5l6.8 4m0-11-6.8 4M21 5a3 3 0 1 1-6 0 3 3 0 0 1 6 0zM9 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0zm12 7a3 3 0 1 1-6 0 3 3 0 0 1 6 0z', next: 'M5 12h14m-6-6 6 6-6 6' };
const act = (tag, cls, icon, label, small, attrs) => el(tag, { class: 'hp-arc-act ' + cls, ...attrs }, [
    el('svg', { viewBox: '0 0 24 24', width: 22, height: 22, fill: 'none', stroke: 'currentColor', 'stroke-width': 2.4, 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'aria-hidden': 'true' }, [el('path', { svg: true, d: ICON[icon] })]),
    el('b', { text: label }), small ? el('small', { text: small, 'data-arc-keep': '' }) : null]);
const box = (label, value, foot, cls = '') => el('div', { class: 'hp-arc-box ' + cls }, [el('small', { text: label }), el('b', { text: value }), foot ? el('span', {}, foot) : null]);
const levelName = () => (cfg.levels.length > 1 ? cfg.levels.find((l) => l.key === level)?.label || '' : '');
/* the last seven days as dots: played, not played, today */
const weekDots = () => el('i', { class: 'hp-arc-dots', 'aria-hidden': 'true' }, [...Array(7).keys()].map((i) => {
    const d = new Date(Date.parse(today() + 'T00:00:00Z') - (6 - i) * 864e5).toISOString().slice(0, 10);
    return el('i', { class: (all.days || []).includes(d) ? (i === 6 ? 'is-now' : 'is-on') : '' });
}));
const unitWord = (n) => (en || kidEn ? (Number(n) === 1 ? single(cfg.unit[1]) : cfg.unit[1]) : cfg.unit[0]);
const drawSheet = (m) => {
    const sheet = $('[data-arc-sheet]'), n = el('b', { class: 'hp-arc-sheet-n', 'data-score': m.score });
    const shown = digits(Number(m.score).toLocaleString('en-IN'));
    sheet.replaceChildren(
        el('h2', { class: 'hp-arc-sheet-h', id: 'hp-arc-sheet-h' }, [el('span', { text: m.head })]),
        m.sub ? el('p', { class: 'hp-arc-sheet-s', text: m.sub }) : '',
        m.coin ? el('p', { class: 'hp-arc-coin' + (shown.length > 5 ? ' is-long' : shown.length > 3 ? ' is-mid' : '') }, [n, el('small', { text: unitWord(m.score) })]) : '',
        m.stars ? el('p', { class: 'hp-arc-stars' + (m.stars === 3 ? ' is-3' : ''), 'aria-label': t(digits(m.stars) + 'টি তারা', plural(m.stars, 'star')) }, [...'★★★'].map((c, i) => el('i', { class: i < m.stars ? 'is-on' : '', text: i < m.stars ? '★' : '☆', 'aria-hidden': 'true' }))) : '',
        el('div', { class: 'hp-arc-sheet-l' }, m.lines.map(([text, cls]) => el('p', { class: cls, text }))),
        m.boxes.length ? el('div', { class: 'hp-arc-boxes' + (m.boxes.length === 3 ? ' is-3' : '') }, m.boxes) : '',
        el('div', { class: 'hp-arc-acts' }, m.buttons), m.extra || '');
    sheet.dataset.won = m.won ? '1' : '0';
    sheet.dataset.tone = m.tone;
    sheet.classList.toggle('is-record', Boolean(m.record));
    sheet.hidden = false;
    if (m.coin) { if (m.quiet) n.textContent = shown; else countUp(n, m.score); }
    if (!m.quiet) {
        sheet.focus({ preventScroll: true });
        // a win is cheered: a short burst of confetti in the logo's colours (never under reduced motion, never on a calm sheet)
        if (!reduced && (m.tone === 'big' || m.tone === 'win' || m.tone === 'kid')) (cheer ??= import('./cheer.js').catch(() => null)).then((c) => c?.burst(sheet, m.tone === 'big' ? 90 : m.tone === 'win' ? 40 : 24, PALETTE));
        // the share part is fetched now, while the net is there: a tap on "শেয়ার করুন" later does not wait for it
        if (!cfg.kids && cfg.kind !== 'versus') shareMod ??= import('./share.js').catch(() => null);
    }
    const at = sheet.getBoundingClientRect();
    navAside();
    if (!m.quiet && (at.bottom > innerHeight - 90 || at.top < 0)) sheet.scrollIntoView({ block: at.height > innerHeight - 100 ? 'start' : 'nearest', behavior: reduced ? 'auto' : 'smooth' });
    // D507: a round that ends by its clock while keys are being pressed: a key press stops a smooth scroll and a late
    // redraw of the stage can take focus back, so the result is checked once more: in view, and holding the focus
    if (!m.quiet) setTimeout(() => {
        if (sheet.hidden || !sheet.isConnected) return;
        const box = sheet.getBoundingClientRect(), on = document.activeElement;
        if (box.top < 0 || box.top > innerHeight * .45) sheet.scrollIntoView({ block: box.height > innerHeight - 100 ? 'start' : 'center', behavior: 'auto' });
        if (!on || on === document.body || on.closest?.('[data-arc-stage]')) sheet.focus({ preventScroll: true });
    }, 650);
};

/* A daily game already finished today, opened again: the day's result is shown again in the stage (score, stars, share,
   practice, the next game), from what this browser kept (or, for a member on another device, the score the server has). */
const dayDone = () => {
    if (cfg.kind !== 'daily' || mode !== 'daily' || cfg.mix) return null;
    const kept = mine.day?.date === cfg.day ? mine.day.levels?.[level] : null;
    if (kept) return kept;
    const server = cfg.doneToday?.[level];
    return server === undefined || server === null ? null : { score: Number(server), won: true };
};
const drawDone = (d) => {
    const stage = $('[data-arc-stage]');
    stopRound();
    view = 'done';
    stage.replaceChildren();
    stage.hidden = true;                                      // the result stands where the stage was: the first thing on the screen
    const result = { score: d.score, won: d.won, text: d.text, share: d.share, card: d.card, stars: d.stars, record: d.record };
    const pick = (cfg.next || []).find((o) => !(all.recent || []).includes(o.slug)) || cfg.next?.[0];
    const run = streak(), hasPath = Boolean(stagesOf()) && !cfg.kids && !cfg.mix;
    drawSheet({
        quiet: true, head: t('আজকের খেলা হয়ে গেছে', "Today's game is done"), sub: d.head && d.head !== t('আজকের খেলা হয়ে গেছে', "Today's game is done") ? d.head : '', tone: d.won && d.score > 0 ? 'kept' : 'calm', score: d.score, stars: d.stars || 0, coin: true, won: d.won,
        // D509: the kept sheet offers what the first one offered: the পথ where the game has one, else practice
        lines: [...(d.text ? [[d.text, 'is-note']] : []), [t('নতুন খেলা আসে রাত বারোটায় (ভারতের সময়)।', 'A new game arrives at midnight, India time.') + (hasPath ? t(' ততক্ষণ পথের ধাপগুলো খেলুন।', ' Until then, play the stages of the path.') : t(' ততক্ষণ অনুশীলন চলুক।', ' Practise until then.')), 'is-note']],
        boxes: cfg.kids ? [] : [run >= 1 ? box(t('টানা খেলা', 'Days in a row'), plural(run, t('দিন', 'day')), [weekDots()], 'is-run') : null, bestOf() !== null && !(cfg.dir !== 'low' && bestOf() === 0) ? box(t('আপনার সেরা', 'Your best'), unit(bestOf()), levelName()) : null].filter(Boolean),
        buttons: [hasPath ? act('button', 'is-again', 'next', t('পথে খেলুন', 'Play the path'), t(digits(stagesOf()) + 'টা ধাপ', plural(stagesOf(), 'stage')), { type: 'button', 'data-again': 'path', onclick: () => setMode('path') })
            : act('button', 'is-again', 'again', t('অনুশীলন করুন', 'Practise'), t('পয়েন্ট ছাড়া', 'no points'), { type: 'button', 'data-again': 'practice', onclick: () => begin({ practice: true, focus: true, again: true }) }),
            cfg.kids ? null : act('button', 'is-share', 'share', t('শেয়ার করুন', 'Share'), '', { type: 'button', onclick: () => share(result) }),
            pick ? act('a', 'is-next', 'next', t('পরের খেলা', 'Next game'), pick.name, { href: pick.url }) : null],
        extra: cfg.member && !cfg.kids ? el('div', { class: 'hp-arc-sheet-x' }, [el('a', { href: MINE_URL, text: t('আমার খেলা →', 'My games →') })]) : null,
    });
    fit();
};

/* Sharing. The share part (./share.js) is fetched when the sheet opens; if it cannot be had (no net), the shell says
   so in words and offers the link to copy: never a button that does nothing. */
const share = async (result) => {
    beacon('share');
    const host = $('[data-arc-sheet]').hidden ? $('[data-arc-stage]') : $('[data-arc-sheet]');
    const mod = await (shareMod ??= import('./share.js').catch(() => null));
    if (!mod) {
        shareMod = null;                                        // asked for again at the next tap
        root.querySelector('.hp-arc-share')?.remove();
        const link = cfg.url + '?c=' + Math.max(0, Math.round(Number(result.score) || 0));
        const field = el('input', { class: 'hp-arc-share-name', readonly: true, value: link, 'aria-label': t('খেলার লিংক', 'Link to the game'), onfocus: (e) => e.target.select() });
        const msg = el('p', { class: 'hp-arc-share-msg', role: 'alert', text: t('নেট না থাকায় ছবি-কার্ডটা এখন বানানো গেল না। লিংকটা কপি করে রাখুন; নেট ফিরলে আবার "শেয়ার করুন" টিপুন।', 'There is no connection, so the picture card could not be made. Copy the link for now, and tap Share again when you are back online.') });
        host.append(el('div', { class: 'hp-arc-share', role: 'region', 'aria-label': t('শেয়ার করুন', 'Share') }, [msg, field,
            el('button', { type: 'button', class: 'hp-arc-btn', text: t('লিংক কপি করুন', 'Copy the link'), onclick: async () => { try { await navigator.clipboard.writeText(link); msg.textContent = t('লিংক কপি হয়েছে ✓', 'Link copied ✓'); } catch (e) { field.focus(); msg.textContent = t('লিংকটা বেছে নিয়ে কপি করুন।', 'Select the link and copy it.'); } } })]));
        host.lastChild.scrollIntoView({ block: 'nearest' });
        return;
    }
    const lv = cfg.kind === 'daily' && mine.day?.date === cfg.day ? mine.day.levels?.[level] : null;
    mod.open({ cfg, level, result, t, digits, unit, el, looks: LOOKS, earned: all.stars || 0, look: all.look || 'raat', setLook: (k) => { all.look = k; saveAll(); }, host,
        stars: result.stars ?? lv?.stars ?? Number($('[data-arc-sheet] .hp-arc-stars')?.querySelectorAll('.is-on').length || 0), record: Boolean(result.record ?? $('[data-arc-sheet]').classList.contains('is-record')),
        name: cfg.me || all.nm || '', setName: (v) => { all.nm = v; saveAll(); }, opener: document.activeElement });
};

const setLevel = (key, restart) => {
    level = key;
    mine.level = key;
    saveMine();
    root.querySelectorAll('[data-arc-levels] [data-level]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.level === key)));
    showBest();
    if (restart) { if (mode === 'path') drawPath(); else begin(); }
};

/* The digits switch (১২৩ / 123): everything on the page follows at once. The shell's own parts are written again (the
   best, the score, the map of the পথ); a round is asked to draw itself again (the handle's redraw(), ctx.onDigits(fn)),
   or begun afresh while nobody has moved; then every digit left in the page's text is turned in place (the how-to, the
   board, the result sheet, a tip a game wrote once). Games and other scripts can listen: document 'hp-arcade:digits'. */
const turnDigits = (quiet) => {
    const bn = bnDigits();
    root.dataset.digits = bn ? 'bn' : 'en';
    document.querySelector('.hp-arc-page')?.setAttribute('data-digits', bn ? 'bn' : 'en');
    if (!quiet) {
        showBest();
        if (lastScore) setScore(...lastScore);
        if (view === 'path') drawPath();
        else if (live && !live.done) {
            if (live.handle?.redraw || live.digitFns.length) { try { live.handle?.redraw?.(); live.digitFns.forEach((fn) => fn(bn)); } catch (e) { /* the walk below still turns the text */ } }
            else if (!live.started) begin();
        }
    }
    redigit(document.querySelector('.hp-arc-page') || root);
    if (!quiet) document.dispatchEvent(new CustomEvent('hp-arcade:digits', { detail: { bengali: bn } }));
};

const boot = async () => {
    const keys = cfg.levels.map((l) => l.key);
    level = keys.includes(mine.level) ? mine.level : keys[0];          // the first visit starts at the easiest
    setLevel(level, false);
    root.querySelectorAll('[data-arc-levels] [data-level]').forEach((b) => b.addEventListener('click', () => { sound('tap'); setLevel(b.dataset.level, true); }));

    const snd = $('[data-arc-sound]');
    if (snd) {
        // the switch says its state in words too (a screen reader hears "আওয়াজ: বন্ধ")
        const paint = () => { snd.setAttribute('aria-pressed', String(Boolean(all.sound))); snd.setAttribute('aria-label', all.sound ? t('আওয়াজ: চালু', 'Sound: on') : t('আওয়াজ: বন্ধ', 'Sound: off')); };
        paint();
        snd.addEventListener('click', () => { all.sound = all.sound ? 0 : 1; saveAll(); paint(); sound('good'); });
    }
    const dg = $('[data-arc-digits]');
    if (dg) {
        const paint = () => { dg.setAttribute('aria-pressed', String(bnDigits() === en)); dg.dataset.on = bnDigits() ? 'bn' : 'en'; dg.setAttribute('aria-label', bnDigits() ? t('সংখ্যা: বাংলা', 'Digits: Bengali') : t('সংখ্যা: ইংরেজি', 'Digits: English')); };
        paint();
        dg.addEventListener('click', () => { all.digits = bnDigits() ? 'en' : 'bn'; saveAll(); paint(); turnDigits(); });
        if (bnDigits() === en) turnDigits(true);                // the other digits were chosen on an earlier visit: the server's page follows
    }

    // a friend's challenge: ?c=<score>. Only a number travels in the link, never a name.
    const c = new URLSearchParams(location.search).get('c');
    if (c && /^\d{1,9}$/.test(c) && !cfg.kids) {
        // under the stage (the stage stays first on a phone), and said once over it when the game is ready
        $('[data-arc-stage]').after(el('p', { class: 'hp-arc-challenge', text: t('বন্ধুর ফল ' + unit(c) + '। হারাতে পারবেন?', 'A friend scored ' + unit(c) + '. Can you beat it?') }));
        challenge = t('বন্ধুর ফল ' + unit(c) + ': হারান!', 'A friend scored ' + unit(c) + ': beat it!');
    }

    // PLAN 5: a page from the shared cache carries nothing personal. A browser that has been signed in before asks once
    // for its own row (a guest's browser never asks); signed in, the page then works as a member's page.
    if (cfg.member) { if (!all.in) { all.in = 1; saveAll(); } } else if (all.in && cfg.place) {
        fetch(cfg.place, { credentials: 'same-origin', headers: { Accept: 'application/json' } }).then((r) => r.json()).then(async (j) => {
            if (!j.in) { delete all.in; saveAll(); return; }
            const tk = await fetch('/csrf-token', { credentials: 'same-origin', headers: { Accept: 'application/json' } }).then((r) => r.json());
            Object.assign(cfg, { member: true, csrf: tk.token, bests: j.best || {}, me: j.name || cfg.me || '', doneToday: j.done || {} });
            // D507: the day's game was finished on this account elsewhere: the kept result takes the stage unless a round is already being played
            if (cfg.kind === 'daily' && mode === 'daily' && view === 'round' && live && !live.started && !live.done && cfg.doneToday[level] !== undefined) begin();
            memberLinks();
            showBest();
            const board = document.querySelector('[data-arc-board]');
            if (board && j.place) board.append(el('p', { class: 'hp-arc-note', 'data-arc-yours': '', text: t('এ সপ্তাহে আপনি ' + digits(j.place.rank) + ' নম্বরে · ' + j.place.say, 'You are number ' + j.place.rank + ' this week · ' + j.place.say) }));
        }).catch(() => {});
    }
    if (cfg.mix) {
        await Promise.all(cfg.mix.map((m) => chunks['./games/' + m.slug + '.js']?.()));
        if (cfg.mix.some((m) => !games[m.slug]?.short)) return;
    } else {
        const load = chunks['./games/' + cfg.slug + '.js'];
        if (!load) return;
        await load();
        if (!games[cfg.slug]) return;
    }
    root.classList.add('is-ready');
    if (cfg.kids) root.classList.add('is-kids');
    keepFocus($('[data-arc-stage]'));
    addEventListener('resize', () => { if (view === 'round' || view === 'path' || view === 'done') fitSoon(); });
    if (!reduced) setTimeout(() => { cheer = import('./cheer.js').catch(() => null); }, 1200);       // the confetti, fetched while the first round is played
    memberLinks();
    // a game with a পথ has the switch (drawn by the server): today's puzzle (or the endless run) | the path of stages
    root.querySelectorAll('[data-arc-modes] [data-mode]').forEach((btn) => btn.addEventListener('click', () => setMode(btn.dataset.mode)));
    begin();
    fitView();
    if (challenge) { const tip = el('p', { class: 'hp-arc-toast is-near', role: 'status', text: challenge }); $('[data-arc-stage]').append(tip); setTimeout(() => tip.remove(), 4000); }
};

window.hpArcade = {
    /** A game file registers itself here. */
    mount: (slug, def) => { games[slug] = def; },
    rng, clusters,
};

if (cfg) boot();
