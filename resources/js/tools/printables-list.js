// D469: the parents-and-teachers list for free printables, in the browser. Three small things:
// 1. count(): a print, a download or a pack is added to the page's total for the day (/printables/count). Only the
//    action and the page's address are sent: no cookie, nothing about the visitor. Staff and programs are not counted.
// 2. The key from a pack's or the library's link is kept in this browser's own storage (no cookie), so a coloring
//    category shows "Open the full pack" instead of the e-mail form on a later visit.
// 3. (D480, D511: a box asks for an e-mail BEFORE a print or download, and the press waits for it; see wireGate below.)
//    The small e-mail card stays hidden until the visitor has printed or downloaded; it is shown in its place in the
//    page after the print window closes, and one line beside the Print button says so. Never on paper.
const KEY = 'hp.pl.k';
const ACTIONS = ['print', 'download', 'zip', 'pack_ask', 'pack_open', 'join', 'gate'];

export const pathOk = (path) => path.length <= 120 && /^\/(?:[a-z0-9]+(?:-[a-z0-9]+)*\/){0,4}$/.test(path);

const sentAt = {};
export function count(action, path = location.pathname, win = window) {
    if (!ACTIONS.includes(action) || !pathOk(path) || win.hpBot || win.hpStaff || !win.navigator?.sendBeacon) return false;
    const now = Date.now();
    if (sentAt[action] && now - sentAt[action] < 3000) return false;   // one press, one count (a button and beforeprint both report a print)
    sentAt[action] = now;
    const data = new FormData();
    data.append('a', action);
    data.append('p', path);
    win.navigator.sendBeacon('/printables/count', data);
    return true;
}

export const savedKey = () => { try { const k = localStorage.getItem(KEY) || ''; return /^[A-Za-z0-9]{40}$/.test(k) ? k : ''; } catch (e) { return ''; } };
const keep = (k) => { try { localStorage.setItem(KEY, k); } catch (e) { /* private window */ } };
const forget = () => { try { localStorage.removeItem(KEY); } catch (e) { /* private window */ } };

/** The saved key was refused: the pack page sent the visitor straight back to the category's block (a redirect to
 *  #pack with no answer from the form in it). Without this the block would offer "Open the full pack" for ever. */
const refused = (box) => {
    try {
        return box.id === 'pack' && location.hash === '#pack' && performance.getEntriesByType('navigation')[0]?.redirectCount > 0;
    } catch (e) { return false; }
};

let card = null;
let packBox = null;   // D471: a tracing or worksheet page has the full-pack block in place of the card
let hinted = false;
/** Where the line goes: right after the row that holds the page's Print (or Download) button. Never inside the pack block or the card. */
const buttonRow = (doc) => {
    const button = [...doc.querySelectorAll('.tl-print, [data-cl-download]')].find((b) => !b.closest('[data-pl-pack], [data-pl-join]') && b.offsetParent !== null);
    if (!button) return null;
    return button.closest('.cl-actions, .tl-actions, .tl-print-bar') || button;   // a bar pinned to a phone's edge: the line sits where the bar is in the page
};
/** UX review: the card is far below the buttons, so one line beside them says it is there. A link, never a popup; the page does not move by itself. */
const hint = (doc = document) => {
    const to = card || packBox;
    if (hinted || !to || savedKey()) return;
    const row = buttonRow(doc);
    if (!row) return;
    hinted = true;
    const bn = to.lang === 'bn';
    const line = doc.createElement('p');
    line.className = 'pl-hint';
    line.lang = bn ? 'bn' : 'en';
    const a = doc.createElement('a');
    a.href = card ? '#pl-join' : '#pack';
    a.textContent = card ? (bn ? 'নতুন ছাপার পাতার খবর ই-মেলে চান? তালিকায় যোগ দিন ↓' : 'Want new free printables by e-mail? Join the list ↓') : packBox.dataset.plHint;
    a.addEventListener('click', (e) => {
        e.preventDefault();
        to.hidden = false;
        to.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
        to.querySelector('input[type="email"]')?.focus({ preventScroll: true });
    });
    line.append(a);
    row.insertAdjacentElement('afterend', line);
};
// D480: a visitor who was asked in the box before the print is not asked again by the card after it
const show = () => { if (card && gateAnswered()) return; if (card) card.hidden = false; if (card || packBox) hint(); };

/** What tools.js calls from used(): a download shows the card at once, a print after the print window has closed. */
export function after(action) {
    if (action === 'download') show();
}

// ---------- D480, D511: the box before a print or download ----------
// The press on a page's own Print or Download button is held and the box asks for an e-mail. D511 (owner, 2026-12-26:
// "right now email is optional, make those mandatory"): there is no way past the box but an address the server takes;
// then the same press goes on. Closing the box (× or Esc) cancels the press: nothing prints.
// Asked once: never again in a browser that gave an address (GATE, kept in localStorage) or holds a pack's key.
// Staff and programs are never asked. If the form cannot be sent through OUR fault (no network, a 5xx answer, our own
// limit of tries) the press goes on, for this page only: nothing is kept, so the next page asks again. The session mark of the old
// "No thanks" (the same name in sessionStorage) is no longer read: such a browser is asked again.
// The browser's own Print (Ctrl+P, the menu) cannot be held by a page, and is not.
const GATE = 'hp.pl.gate';
const flag = (box, set) => { try { if (set) box.setItem(GATE, '1'); return box.getItem(GATE) === '1'; } catch (e) { return false; } };
let passedNow = false;   // an address was taken, or the form failed through our fault: holds until the page is left (a private window keeps nothing)
export const gateAnswered = (win = window) => passedNow || !!savedKey() || flag(win.localStorage);

/** D491: the address of a saved বাংলা শিখি PDF (LearnController::pdf). A click on a link to one is held like a Download button;
 *  D521: the address opened from outside the site goes to its page first (see #pdf= below); a link on a page works without JavaScript. */
export const PDF_LINK = /^\/janun\/learn-bengali\/pdf\/[a-z0-9-]{3,60}\/?$/;

/** Is this the page's own Print or Download button? By its class or its data-…-print / data-…-download name; a label inside one is not. */
export const printish = (el) => {
    if (!el || el.closest('[data-pl-gate], [data-pl-pack], [data-pl-join]') || el.classList.contains('fl-guess-btn')) return null;
    if (el.tagName === 'A' && PDF_LINK.test(el.pathname || '')) return 'download';   // D491: a link to a বাংলা শিখি PDF
    for (const a of el.attributes) {
        const m = /^data-(?:[a-z]+-)?(print|download)(?:-[a-z]+)*$/.exec(a.name);
        if (m && !/-(?:label|copy)$/.test(a.name)) return m[1];
        if (a.name === 'data-inv-save') return 'download';   // the invitation card's own download button
    }
    // the class alone: a Print button drawn as the page's main button, never a Share button that borrows its look
    return el.classList.contains('tl-print') && ![...el.attributes].some((x) => /-share$/.test(x.name)) ? 'print' : null;
};

function wireGate(doc, win = window) {
    const box = doc.querySelector('dialog[data-pl-gate]');
    if (!box || typeof box.showModal !== 'function') return;
    const form = box.querySelector('form.pl-form');
    const send = form.querySelector('.pl-send');
    const error = box.querySelector('[data-pl-gate-error]');
    // D491: a print page too deep for the counter (/…/first-letters/1/print/) files the box under the page it belongs to
    const at = box.dataset.plPath || win.location.pathname;
    let words = {};
    try { words = JSON.parse(box.dataset.words); } catch (e) { /* the page's own wording stays */ }
    form.dataset.waited = '1';   // app.js would send the form again once the human check is ready: the wait is done here
    let held = null;
    let letThrough = false;
    const go = () => {
        const el = held;
        held = null;
        if (box.open) box.close();
        if (!el) return;
        letThrough = true;
        try { el.click(); } finally { letThrough = false; }   // a link is followed, a button does what it did
    };
    doc.addEventListener('click', (e) => {
        if (letThrough || win.hpBot || win.hpStaff || gateAnswered(win)) return;
        const el = e.target.closest?.('button, a, [role="button"]');
        const verb = printish(el);
        if (!verb) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        held = el;
        if (words.go) send.textContent = words.go[verb];
        if (words.h) box.querySelector('h2').textContent = words.h[verb];
        error.hidden = true;
        box.showModal();
        count('gate', at);
    }, true);
    box.addEventListener('close', () => { held = null; });
    // D521: a PDF's address opened from outside the site lands here with #pdf=<file> (LearnController::pdf). A browser that
    // has answered goes on to the PDF; another one sees the box, and the PDF follows the answer. ?ok=1 says "from the box".
    const want = /^#pdf=([a-z0-9-]{3,60})$/.exec(win.location.hash || '');
    if (want) {
        const link = doc.createElement('a');
        link.href = `/janun/learn-bengali/pdf/${want[1]}/?ok=1`;
        link.hidden = true;
        doc.body.appendChild(link);
        try { win.history.replaceState(null, '', win.location.pathname + win.location.search); } catch (e) { /* the mark stays in the address */ }
        if (win.hpBot || win.hpStaff || gateAnswered(win)) win.location.assign(link.href);
        else {
            held = link;
            if (words.go) send.textContent = words.go.download;
            if (words.h) box.querySelector('h2').textContent = words.h.download;
            box.showModal();
            count('gate', at);
        }
    }
    const fail = (text) => { error.textContent = text; error.hidden = false; try { win.turnstile?.reset(); } catch (e) { /* no check on this page */ } };
    /** The human check is often invisible and takes a second: wait for its answer when the widget is there. */
    const checked = async () => {
        if (!form.querySelector('.cf-turnstile-lazy')?.childElementCount) return;
        for (let i = 0; i < 40 && !form.querySelector('[name="cf-turnstile-response"]')?.value; i++) await new Promise((r) => setTimeout(r, 250));
    };
    let busy = false;
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (busy) return;
        busy = true;
        error.hidden = true;
        const label = send.textContent;
        send.disabled = true;
        if (words.wait) send.textContent = words.wait;
        let answer = null;
        try {
            await checked();
            const token = form.querySelector('[name="_token"]');
            const fresh = async () => { token.value = (await (await fetch('/csrf-token', { credentials: 'same-origin', headers: { Accept: 'application/json' } })).json()).token || ''; };
            const post = () => fetch(form.action, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token.value }, body: new FormData(form) });
            if (!token.value) await fresh();
            let r = await post();
            if (r.status === 419) { await fresh(); r = await post(); }   // the page's token grew old: one more try with a new one
            // 200: the address is taken. 422: the address or the human check is wrong, said in the box, which stays.
            // Anything else is on our side (a 5xx, our own limit of tries (429), a token that will not hold): the print goes on.
            answer = r.ok ? { ok: true } : (r.status === 422 ? await r.json() : { down: true });
        } catch (x) {
            answer = { down: true };   // our fault, not the visitor's (no network, an answer that cannot be read): the print goes on
        }
        busy = false;
        send.disabled = false;
        send.textContent = label;
        if (answer.error || !(answer.ok || answer.down)) { fail(answer.error || words.error || ''); form.querySelector('.pl-input').focus(); return; }
        passedNow = true;   // for this page; only an address the server took is remembered
        if (answer.ok) flag(win.localStorage, true);
        go();
    });
}

export function wire(doc = document) {
    wireGate(doc);
    const own = doc.querySelector('[data-pl-token]')?.dataset.plToken;
    if (own && /^[A-Za-z0-9]{40}$/.test(own)) keep(own);
    const key = savedKey();
    doc.querySelectorAll('[data-pl-pack], [data-pl-join]').forEach((box) => {
        const have = box.querySelector('[data-pl-have]');
        const ask = box.querySelector('[data-pl-ask]');
        const open = box.querySelector('[data-pl-open]');
        if (!key || !have || !ask || !open || ask.querySelector('[role="status"], [role="alert"]')) return;   // an answer or an error just came back: leave it showing
        if (refused(box)) {
            forget();
            const note = doc.createElement('p');
            note.className = 'pl-refused';
            note.setAttribute('role', 'status');
            note.textContent = box.lang === 'bn' ? 'ওই লিংকে প্যাকটি আর খোলে না। ই-মেল দিন, নতুন লিংক পাঠিয়ে দেব।' : 'That link no longer opens the pack. Enter your e-mail and we will send you a new one.';
            ask.prepend(note);
            return;
        }
        open.href = (box.dataset.plUrl || box.dataset.plLibrary || open.href).split('?')[0] + '?k=' + key;
        have.hidden = false;
        ask.hidden = true;
        box.querySelector('[data-pl-other]')?.addEventListener('click', () => {
            have.hidden = true;
            ask.hidden = false;
            ask.querySelector('input[type="email"]')?.focus();
        });
    });
    // An address that was refused: the cursor goes back into it, so the message is read out and the fix is one tap
    // away. After the page has loaded, because going to #pack takes the focus away again (and skips autofocus).
    const wrong = doc.querySelector('.pl-input[aria-invalid="true"]');
    if (wrong) {
        const back = () => setTimeout(() => wrong.focus({ preventScroll: true }), 50);
        if (doc.readyState === 'complete') back(); else addEventListener('load', back, { once: true });
    }
    // one picture's page: "get all N" goes straight to the pack when this browser holds a key
    // (D471: the line under a tracing or worksheet tool too, which then says what it opens.) Not when the key was just refused.
    if (savedKey()) doc.querySelectorAll('[data-pl-pack-link]').forEach((a) => {
        a.href = a.dataset.plUrl.split('?')[0] + '?k=' + key;
        if (a.dataset.plHaveText) a.textContent = a.dataset.plHaveText;
    });
    card = doc.querySelector('[data-pl-join]');
    packBox = card ? null : doc.querySelector('[data-pl-pack][data-pl-hint]');
    if (card || packBox) addEventListener('afterprint', show);
    // D471: the library's filter: type a word, the packs whose name holds it stay; a group with none left is hidden
    const filter = doc.querySelector('[data-pl-filter]');
    if (filter) {
        const none = doc.querySelector('[data-pl-filter-none]');
        filter.addEventListener('input', () => {
            const q = filter.value.trim().toLowerCase();
            let left = 0;
            doc.querySelectorAll('[data-pl-group]').forEach((group) => {
                let n = 0;
                group.querySelectorAll('[data-pl-name]').forEach((li) => { li.hidden = q !== '' && !li.dataset.plName.includes(q); if (!li.hidden) n++; });
                group.hidden = n === 0;
                left += n;
            });
            if (none) none.hidden = left > 0;
        });
    }
}
