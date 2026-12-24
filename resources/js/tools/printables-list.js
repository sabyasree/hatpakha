// D469: the parents-and-teachers list for free printables, in the browser. Three small things:
// 1. count(): a print, a download or a pack is added to the page's total for the day (/printables/count). Only the
//    action and the page's address are sent: no cookie, nothing about the visitor. Staff and programs are not counted.
// 2. The key from a pack's or the library's link is kept in this browser's own storage (no cookie), so a coloring
//    category shows "Open the full pack" instead of the e-mail form on a later visit.
// 3. The small e-mail card on printable pages stays hidden until the visitor has printed or downloaded; it is shown in
//    its place in the page after the print window closes, and one line beside the Print button says so. Never a popup,
//    never before the print, never on paper.
const KEY = 'hp.pl.k';
const ACTIONS = ['print', 'download', 'zip', 'pack_ask', 'pack_open', 'join'];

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
const show = () => { if (card) card.hidden = false; if (card || packBox) hint(); };

/** What tools.js calls from used(): a download shows the card at once, a print after the print window has closed. */
export function after(action) {
    if (action === 'download') show();
}

export function wire(doc = document) {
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
