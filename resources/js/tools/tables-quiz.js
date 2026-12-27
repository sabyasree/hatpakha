// D525: the ten-question test on /tables-2-to-20/ (view learn-sheets/show.blade.php). Made in this browser; nothing is kept
// or sent. `questions` and `choices` take the random function, so the check can give its own (tests/js/tables-quiz.check.mjs).

export const RANGES = { '2-10': [2, 10], '11-20': [11, 20], '2-20': [2, 20] };

/** `count` different questions [table, times] from a range; "times 1" is left out, it asks nothing. */
export function questions(range, count = 10, rnd = Math.random) {
    const [from, to] = RANGES[range];
    const all = [];
    for (let t = from; t <= to; t++) for (let i = 2; i <= 10; i++) all.push([t, i]);
    for (let i = all.length - 1; i > 0; i--) {
        const j = Math.floor(rnd() * (i + 1));
        [all[i], all[j]] = [all[j], all[i]];
    }
    return all.slice(0, count);
}

/** Four different answers, the right one among them; the wrong ones are the near misses a child makes. */
export function choices(t, i, rnd = Math.random) {
    const right = t * i;
    const near = [...new Set([t * (i + 1), t * (i - 1), (t + 1) * i, (t - 1) * i, right + 10, right - 10, right + 2])].filter((n) => n > 0 && n !== right);
    const out = [right];
    while (out.length < 4) out.push(near.splice(Math.floor(rnd() * near.length), 1)[0]);
    return out.sort((a, b) => a - b);
}

export function init(root) {
    const $ = (s) => root.querySelector(s);
    const picks = [...root.querySelectorAll('[data-tq-range]')];
    const [where, q, answers, say, next] = ['where', 'q', 'a', 'say', 'next'].map((k) => $(`[data-tq-${k}]`));
    let range = '2-10';
    let list = [];
    let at = 0;
    let right = 0;

    function ask() {
        const [t, i] = list[at];
        where.textContent = `Question ${at + 1} of ${list.length}`;
        q.textContent = `${t} × ${i} = ?`;
        say.textContent = '';
        next.hidden = true;
        answers.replaceChildren(...choices(t, i).map((n) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.textContent = n;
            b.addEventListener('click', () => answer(b, n));
            return b;
        }));
    }
    function answer(b, n) {
        const [t, i] = list[at];
        const ok = n === t * i;
        if (ok) right++;
        for (const x of answers.children) {
            x.disabled = true;
            if (Number(x.textContent) === t * i) x.classList.add('is-right');
        }
        if (!ok) b.classList.add('is-wrong');
        q.textContent = `${t} × ${i} = ${t * i}`;
        const last = at === list.length - 1;
        say.textContent = (ok ? 'Right.' : `Not this time: ${t} × ${i} is ${t * i}.`) + (last ? ` You got ${right} of ${list.length} right.` : '');
        next.textContent = last ? 'Ten new questions' : 'Next question';
        next.hidden = false;
        next.focus({ preventScroll: true });
    }
    function start() { list = questions(range); at = 0; right = 0; ask(); }

    next.addEventListener('click', () => {
        if (at < list.length - 1) { at++; ask(); } else start();
        q.focus({ preventScroll: true });
    });
    picks.forEach((b) => b.addEventListener('click', () => {
        range = b.dataset.tqRange;
        picks.forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
        start();
    }));
    start();
    root.hidden = false;
}
