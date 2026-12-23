/**
 * D468 (owner, 2026-12-23: the bear coloring sheet printed Google's "Do Not Sell or Share My Personal Information" on
 * top and ran to a second page; "fix this for all print pages"). What Google writes into a page for US visitors
 * carries its own inline "display: … !important", which no style sheet can beat, and it may sit beside <body> as well
 * as inside it. So, on every page, while the print dialog is open: whatever was not in the page when it arrived, and
 * whatever looks like Google's (by tag, name or words), is switched off by an inline style of our own, and put back
 * after. Room that a script wrote on <html> or <body> (an ad bar's padding-top) is set aside the same way.
 */
const OWN = new WeakSet();
const KEEP = /^(SCRIPT|STYLE|LINK|TEMPLATE|NOSCRIPT|HEAD|BODY)$/;
const NAMES = /(^|[\s_-])(fc|google|goog|adsbygoogle|gpt|aswift)([\s_-]|$)|google_|googlefc|adsbygoogle/i;
const WORDS = /Do Not Sell or Share|Do Not Sell My|Your Privacy Choices|Privacy and cookie settings|Opt out of the sale/i;
const OFF = { display: 'none', visibility: 'hidden', position: 'absolute', height: '0', 'min-height': '0', 'max-height': '0', margin: '0', padding: '0', border: '0', overflow: 'hidden' };

const remember = () => { for (const box of [document.documentElement, document.body]) for (const el of box?.children ?? []) OWN.add(el); };
remember();

const googles = (el) => el.tagName === 'INS' || el.tagName === 'IFRAME' || NAMES.test(`${el.id} ${typeof el.className === 'string' ? el.className : ''}`);

/** The elements that must not reach the paper. */
export function strangers(doc = document) {
    const out = new Set();
    for (const box of [doc.documentElement, doc.body]) {
        for (const el of box?.children ?? []) {
            if (KEEP.test(el.tagName) || el.hasAttribute('data-print-copy')) continue;
            if (!OWN.has(el) || googles(el)) out.add(el);
        }
    }
    doc.querySelectorAll('ins.adsbygoogle, iframe[src*="google"], iframe[id^="google_ads_"], iframe[id^="aswift_"], [class^="fc-"], [class*=" fc-"], .google-revocation-link-placeholder, .google-auto-placed').forEach((el) => out.add(el));
    // the line itself, wherever it was put: the smallest box that holds nothing but those words
    const walk = doc.createTreeWalker(doc.body ?? doc.documentElement, NodeFilter.SHOW_TEXT);
    for (let node = walk.nextNode(); node; node = walk.nextNode()) {
        if (!WORDS.test(node.nodeValue ?? '')) continue;
        let el = node.parentElement;
        if (!el || el.closest('[data-print-copy], script, style')) continue;
        while (el.parentElement && el.parentElement !== doc.body && el.parentElement.textContent.trim() === el.textContent.trim()) el = el.parentElement;
        out.add(el);
    }

    return [...out];
}

let undo = [];
function before() {
    after();
    for (const el of strangers()) {
        for (const [prop, value] of Object.entries(OFF)) {
            undo.push([el, prop, el.style.getPropertyValue(prop), el.style.getPropertyPriority(prop)]);
            el.style.setProperty(prop, value, 'important');
        }
    }
    for (const box of [document.documentElement, document.body]) {
        for (const prop of ['padding-top', 'margin-top', 'padding-bottom', 'margin-bottom']) {
            if (box.style.getPropertyPriority(prop) !== 'important') continue;
            undo.push([box, prop, box.style.getPropertyValue(prop), 'important']);
            box.style.removeProperty(prop);
        }
    }
}
function after() {
    for (const [el, prop, value, priority] of undo.reverse()) {
        if (value) el.style.setProperty(prop, value, priority); else el.style.removeProperty(prop);
    }
    undo = [];
}
addEventListener('beforeprint', before);
addEventListener('afterprint', after);
// Safari on older iPhones fires no beforeprint for the share sheet's Print: the print media change is its sign
const mq = typeof matchMedia === 'function' ? matchMedia('print') : null;
mq?.addEventListener?.('change', (e) => (e.matches ? before() : after()));
