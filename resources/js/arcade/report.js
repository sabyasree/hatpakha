/* D495 (PLAN 2, D4): "this word or question is wrong", under the result of a word or quiz game. Loaded only when the
   player asks for it. The report goes to /desk → শব্দের অভিযোগ; nothing about the player is sent but what they write. */
export const open = ({ cfg, el, t, host, button }) => {
    if (host.querySelector('[data-arc-report]')) return;
    const what = el('input', { type: 'text', maxlength: 50, required: true, 'aria-label': t('কোন শব্দ বা প্রশ্ন', 'Which word or question'), placeholder: t('কোন শব্দ বা প্রশ্ন?', 'Which word or question?') });
    const reasons = [['spelling', t('বানান ভুল', 'Wrong spelling')], ['clue', t('প্রশ্ন, সূত্র বা উত্তর ঠিক নয়', 'The question, clue or answer is wrong')], ['hard', t('অচেনা বা খুব কঠিন', 'Unknown or too hard')], ['other', t('অন্য কিছু', 'Something else')]];
    const why = el('select', { 'aria-label': t('কী ভুল', 'What is wrong') }, reasons.map(([value, text]) => el('option', { value, text })));
    const note = el('input', { type: 'text', maxlength: 300, 'aria-label': t('ঠিকটা কী হবে', 'What should it be'), placeholder: t('ঠিকটা কী হবে? (ইচ্ছে হলে)', 'What should it be? (optional)') });
    const send = el('button', { type: 'submit', class: 'hp-arc-btn', text: t('জানান', 'Send') });
    const msg = el('p', { class: 'is-note', role: 'status' });
    const form = el('form', { class: 'hp-arc-report', 'data-arc-report': '' }, [what, why, note, send, msg]);
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        send.disabled = true;
        try {
            const tk = await fetch('/csrf-token', { credentials: 'same-origin', headers: { Accept: 'application/json' } }).then((r) => r.json());
            const res = await fetch(cfg.report, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': tk.token },
                body: JSON.stringify({ slug: cfg.slug, word: what.value, reason: why.value, note: note.value }) });
            msg.textContent = res.ok ? t('ধন্যবাদ! দেখে ঠিক করে নেওয়া হবে।', 'Thank you! We will look and put it right.') : res.status === 429 ? t('একটু পরে আবার চেষ্টা করুন।', 'Please try again in a little while.') : t('এটা নেওয়া গেল না।', 'That could not be taken.');
            if (res.ok) { what.value = ''; note.value = ''; }
        } catch (err) { msg.textContent = t('এখন নেওয়া গেল না। নেট আছে কি না দেখুন।', 'Could not send now. Please check your connection.'); }
        send.disabled = false;
    });
    button.after(form);
    what.focus();
};

/* "Ask us to add this word": the word a free-entry word game refused goes to the same desk list, marked as a request. */
export const ask = async ({ cfg, t, word, shown, box }) => {
    let line;
    try {
        const tk = await fetch('/csrf-token', { credentials: 'same-origin', headers: { Accept: 'application/json' } }).then((r) => r.json());
        const res = await fetch(cfg.report, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': tk.token },
            body: JSON.stringify({ slug: cfg.slug, word, reason: 'add' }) });
        line = res.ok ? t('ধন্যবাদ! “' + shown + '” শব্দটা আমরা দেখে নেব।', 'Thank you! We will look at “' + shown + '”.') : res.status === 429 ? t('একটু পরে আবার চেষ্টা করুন।', 'Please try again in a little while.') : t('এটা নেওয়া গেল না।', 'That could not be taken.');
    } catch (err) { line = t('এখন নেওয়া গেল না। নেট আছে কি না দেখুন।', 'Could not send now. Please check your connection.'); }
    box.textContent = line;
};
