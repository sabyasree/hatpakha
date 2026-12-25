/* D494: সুর মনে রাখো (Remember the Tune): the blades of a hand fan light up one after another, each with its own note
   (সা রে গা মা পা ধা). Repeat the tune by tapping the blades in the same order; every round it grows by a note.
   Each blade has its colour, its place, its letters and its note, so the tune can be followed by eye or by ear.
   The run changes as it goes: faster from round 4, faster again from 8, and two new notes a round from round 10. */

const HZ = [261.63, 293.66, 329.63, 349.23, 392, 440];
const play = (stage, ctx, short) => {
    const { t, el, digits } = ctx;
    const level = short ? 'sohoj' : ctx.level || 'sohoj';
    const k = { sohoj: 4, majhari: 5, kothin: 6 }[level];
    const pace = { sohoj: 620, majhari: 540, kothin: 460 }[level];
    const R = ctx.random();
    const SA = ['সা', 'রে', 'গা', 'মা', 'পা', 'ধা'], FILL = ['var(--color-red)', 'var(--color-peach)', 'var(--color-sky-light)', 'var(--color-pink)', 'var(--color-paper)', 'var(--color-sky-deep)'];
    ctx.css(`
        .sm { display: grid; gap: .5rem; margin-inline: auto; width: min(100%, 26rem); text-align: center; }
        .sm-say { min-height: 3.2rem; font-size: 1.15rem; font-weight: 700; }
        .sm svg { display: block; width: 100%; height: auto; overflow: visible; touch-action: manipulation; }
        .sm-blade { cursor: pointer; opacity: .5; transition: opacity .08s; outline: none; }
        .sm-blade path { stroke: var(--color-navy); stroke-width: 2; }
        .sm-blade text { font: 800 15px var(--font-display); fill: var(--color-navy); pointer-events: none; }
        .sm-blade.is-red text { fill: #fff; }
        .sm-blade.is-lit { opacity: 1; }
        .sm-blade.is-lit path { stroke: #fff; stroke-width: 3.5; }
        .sm-blade:focus-visible path { stroke: #fff; stroke-dasharray: 5 4; }
        .sm.is-you .sm-blade { opacity: .78; } .sm.is-you .sm-blade.is-lit { opacity: 1; }
        .sm-hub { fill: var(--color-navy); stroke: var(--color-peach); stroke-width: 3; }
        .sm-hub-n { font: 800 26px var(--font-display); fill: var(--color-peach); }
        .sm-dots { min-height: 1.4rem; letter-spacing: .12rem; color: var(--color-peach); overflow-wrap: anywhere; }
        .sm .hp-arc-go { justify-self: center; }
        @media (prefers-reduced-motion: reduce) { .sm-blade { transition: none; } }
    `);

    // the shell's sound switch decides; the notes are this game's own (the shell has no tuned tones)
    let audio = null;
    const note = (i, ms) => {
        if (document.querySelector('[data-arc-sound]')?.getAttribute('aria-pressed') !== 'true') return;
        try {
            audio ??= new (window.AudioContext || window.webkitAudioContext)();
            if (audio.state === 'suspended') audio.resume();
            const o = audio.createOscillator(), g = audio.createGain(), at = audio.currentTime, len = ms / 1000;
            o.type = 'triangle'; o.frequency.value = HZ[i];
            g.gain.setValueAtTime(.0001, at); g.gain.exponentialRampToValueAtTime(.2, at + .02); g.gain.exponentialRampToValueAtTime(.0001, at + len);
            o.connect(g).connect(audio.destination); o.start(at); o.stop(at + len + .03);
        } catch (e) { /* no sound on this device */ }
    };

    const sv = (tag, attrs, kids) => el(tag, { svg: true, ...attrs }, kids);
    const CX = 110, CY = 118, RO = 104, RI = 30, pt = (r, a) => [CX + r * Math.cos(a), CY + r * Math.sin(a)].map((v) => v.toFixed(1)).join(' ');
    const blades = [...Array(k).keys()].map((i) => {
        const a0 = Math.PI + (Math.PI / k) * i + .02, a1 = Math.PI + (Math.PI / k) * (i + 1) - .02, mid = (a0 + a1) / 2;
        const [tx, ty] = pt(72, mid).split(' ');
        return sv('g', { class: 'sm-blade' + (i === 0 ? ' is-red' : ''), role: 'button', tabindex: '0', 'aria-label': SA[i] + ' (' + digits(i + 1) + ')', 'data-i': i }, [
            sv('path', { d: `M${pt(RI, a0)}L${pt(RO, a0)}A${RO} ${RO} 0 0 1 ${pt(RO, a1)}L${pt(RI, a1)}A${RI} ${RI} 0 0 0 ${pt(RI, a0)}Z`, fill: FILL[i] }),
            sv('text', { x: tx, y: +ty + 5, 'text-anchor': 'middle', text: SA[i] }),
        ]);
    });
    const hubN = sv('text', { class: 'sm-hub-n', x: CX, y: CY + 2, 'text-anchor': 'middle' });
    const svg = sv('svg', { viewBox: '0 0 220 150' }, [...blades, sv('circle', { class: 'sm-hub', cx: CX, cy: CY, r: 24 }), hubN]);
    const say = el('p', { class: 'sm-say', 'aria-live': 'polite', text: t('পাখার পাতাগুলো যে ক্রমে জ্বলবে, সেই ক্রমে টোকা দিন।', 'Tap the blades in the order they light up.') });
    const dots = el('p', { class: 'sm-dots', 'aria-hidden': 'true' });
    const go = el('button', { type: 'button', class: 'hp-arc-go', text: t('সুর শোনাও', 'Play the tune'), onclick: () => { go.remove(); ctx.start(); next(); } });
    const box = el('div', { class: 'sm' }, [say, svg, dots, go]);
    stage.append(box);

    let seq = [], at = 0, round = 0, listening = false, over = false, spare = level === 'sohoj' ? 1 : 0;
    const hit = ctx.milestones([5, 10, 15, 20, 30]);
    const speed = () => Math.max(260, pace - (round >= 3 ? 90 : 0) - (round >= 7 ? 90 : 0));
    const light = (i, ms) => { blades[i].classList.add('is-lit'); note(i, ms); ctx.later(() => blades[i].classList.remove('is-lit'), ms * .8); };
    const show = () => { hubN.textContent = digits(round); dots.textContent = listening ? '●'.repeat(at) + '○'.repeat(seq.length - at) : ''; ctx.score(round); };

    function replay() {
        listening = false; at = 0; box.classList.remove('is-you');
        say.textContent = t('দেখুন আর শুনুন… ' + digits(seq.length) + 'টা সুর', 'Watch and listen… ' + seq.length + ' notes');
        show();
        const gap = speed();
        seq.forEach((i, n) => ctx.later(() => light(i, gap * .8), 500 + n * gap));
        ctx.later(() => { listening = true; box.classList.add('is-you'); say.textContent = t('এবার আপনি!', 'Your turn!'); show(); }, 500 + seq.length * gap);
    }
    function next() {
        // one new note a round; from round 10 two (said on the page)
        const add = round >= 9 ? 2 : 1;
        if (round === 3 || round === 7) ctx.toast(t('এবার আরও জোরে!', 'Faster now!'));
        if (round === 9) ctx.toast(t('এবার দুটো করে নতুন সুর!', 'Two new notes a round now!'));
        for (let n = 0; n < add; n++) { let i; do { i = R.int(k); } while (seq.length > 1 && i === seq[seq.length - 1] && i === seq[seq.length - 2]); seq.push(i); }
        replay();
    }

    function tap(i) {
        if (over || !listening) return;
        light(i, 260); ctx.haptic(8);
        if (i !== seq[at]) {
            listening = false; ctx.sound('bad'); ctx.haptic([40, 40, 40]);
            if (spare) { spare--; say.textContent = t('ভুল হল! এক বার মাফ: আবার শুনুন।', 'A slip! One is forgiven: listen again.'); ctx.later(replay, 900); return; }
            return end(seq[at]);
        }
        at++; show();
        if (at < seq.length) return;
        listening = false; round++; show(); hit(round);
        ctx.sound('good');
        say.textContent = t('ঠিক! ' + digits(round) + ' ধাপ হল।', 'Right! That is ' + round + '.');
        ctx.later(next, 800);
    }

    function end(wanted) {
        over = true;
        blades[wanted].classList.add('is-lit');
        say.textContent = t('পরের সুর ছিল "' + SA[wanted] + '"।', 'The next note was "' + SA[wanted] + '".');
        const marks = [5, 9, 13], goal = marks.find((m) => m > round);
        ctx.later(() => ctx.finish({
            score: round, won: round >= 5, quality: Math.min(1, round / 13), stars: round >= 13 ? 3 : round >= 9 ? 2 : round >= 5 ? 1 : 0,
            detail: { round, notes: seq.length },
            title: round >= 13 ? t('কান তো নয়, সেতার!', 'What an ear!') : round >= 5 ? t('সুর ধরে রেখেছেন!', 'You held the tune!') : t('সুর কেটে গেল', 'The tune slipped'),
            text: t(digits(seq.length) + 'টা সুরের মাথায় ভুল হল; পুরো মনে রেখেছেন ' + digits(round) + ' ধাপ।', 'The slip came in a tune of ' + seq.length + ' notes; you held ' + round + ' rounds.') + (goal ? t(' আর ' + digits(goal - round) + ' ধাপে ' + (goal === 5 ? 'প্রথম' : goal === 9 ? 'দ্বিতীয়' : 'তৃতীয়') + ' তারা।', ' ' + (goal - round) + ' more for the ' + (goal === 5 ? 'first' : goal === 9 ? 'second' : 'third') + ' star.') : ''),
            share: t('সুর মনে রেখেছি ' + digits(round) + ' ধাপ ♪', 'Held the tune for ' + round + ' rounds ♪'),
        }), 1100);
    }

    blades.forEach((b, i) => { ctx.on(b, 'click', () => tap(i)); ctx.on(b, 'keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); tap(i); } }); });
    const map = {};
    for (let i = 0; i < k; i++) map[String(i + 1)] = () => tap(i);
    ctx.keys(map);
    show();
    return { redraw: () => { show(); blades.forEach((b, i) => b.setAttribute('aria-label', SA[i] + ' (' + digits(i + 1) + ')')); } };
};

hpArcade.mount('sur-mone-rakho', { init: (stage, ctx) => play(stage, ctx, false), short: (stage, ctx) => play(stage, ctx, true) });
