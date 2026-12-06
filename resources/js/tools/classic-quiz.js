// D393 Classics study pages (resources/views/printables/classic.blade.php): the quiz and the printable worksheet.
// The questions, choices and answers are in the page (server-rendered); this only checks a choice, keeps the score, and
// prints the worksheet. Without JavaScript the answers are in a <details> under the quiz. Nothing is stored or sent.

export function init(root, h) {
    const quiz = root.querySelector('[data-quiz]');
    const sheet = root.querySelector('[data-worksheet]');
    const paperSel = root.querySelector('[data-paper]');
    const PAPER = 'hp.classics.paper';

    // ---------- the worksheet: printed alone, on the paper chosen ----------
    if (sheet) {
        if (paperSel) {
            paperSel.value = h.store.get(PAPER, 'letter') === 'a4' ? 'a4' : 'letter';
            paperSel.addEventListener('change', () => h.store.set(PAPER, paperSel.value));
        }
        h.printOnly(() => sheet, () => (paperSel?.value === 'a4' ? 'a4' : 'letter'));
        root.querySelectorAll('[data-print]').forEach((b) => b.addEventListener('click', () => window.print()));
    }
    if (!quiz) return;

    // ---------- the quiz ----------
    const items = [...quiz.querySelectorAll('[data-q]')];
    const score = root.querySelector('[data-score]');
    const done = root.querySelector('[data-done]');
    const doneText = root.querySelector('[data-done-text]');
    const again = root.querySelector('[data-again]');
    const key = root.querySelector('[data-key]');
    const LETTERS = 'ABCD';
    let started = false;

    if (key) key.hidden = true;   // the reader finds the answers by choosing; the printed key still has them
    quiz.querySelectorAll('[data-choice]').forEach((b) => { b.disabled = false; });

    const state = () => {
        const answered = items.filter((li) => li.dataset.picked !== undefined);
        const right = answered.filter((li) => li.dataset.picked === li.dataset.answer).length;
        return { answered: answered.length, right };
    };

    function show() {
        const { answered, right } = state();
        if (score) score.textContent = answered ? `Score: ${right} of ${answered} right · ${items.length - answered} to go` : `${items.length} questions. Choose an answer for each.`;
        if (done) {
            const finished = answered === items.length;
            done.hidden = !finished;
            if (finished && doneText) {
                const pct = right / items.length;
                const word = pct === 1 ? 'Perfect!' : pct >= 0.8 ? 'Well done!' : pct >= 0.5 ? 'Good try.' : 'Keep reading.';
                doneText.textContent = `${word} You got ${right} out of ${items.length}.`;
            }
        }
    }

    function pick(li, i) {
        if (li.dataset.picked !== undefined) return;
        if (!started) { started = true; h.used('answer'); }
        li.dataset.picked = String(i);
        const answer = Number(li.dataset.answer);
        li.querySelectorAll('[data-choice]').forEach((b) => {
            const n = Number(b.dataset.choice);
            b.disabled = true;
            b.setAttribute('aria-pressed', n === i ? 'true' : 'false');
            if (n === answer) b.dataset.state = 'right';
            else if (n === i) b.dataset.state = 'wrong';
            else b.dataset.state = 'off';
        });
        const fb = li.querySelector('[data-feedback]');
        const verdict = li.querySelector('[data-verdict]');
        if (verdict) verdict.textContent = i === answer ? '✓ Right. ' : `✗ Not quite: the answer is ${LETTERS[answer]}. `;
        if (fb) { fb.hidden = false; fb.dataset.state = i === answer ? 'right' : 'wrong'; }
        show();
        if (state().answered === items.length) {
            h.used('finish');
            done?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    items.forEach((li) => {
        li.querySelectorAll('[data-choice]').forEach((b) => b.addEventListener('click', () => pick(li, Number(b.dataset.choice))));
    });

    again?.addEventListener('click', () => {
        items.forEach((li) => {
            delete li.dataset.picked;
            li.querySelectorAll('[data-choice]').forEach((b) => { b.disabled = false; b.removeAttribute('aria-pressed'); delete b.dataset.state; });
            const fb = li.querySelector('[data-feedback]');
            if (fb) fb.hidden = true;
        });
        started = false;
        show();
        quiz.querySelector('[data-choice]')?.focus();
    });

    show();
}
