// D487 (owner: "an ad place that gets no ad must close up, not leave a hole"). The layout already hides a place that
// AdSense answers as "unfilled" (D361). Left over were the places AdSense never answers for: its script blocked or
// failed, or a request that stays without an answer. Those kept their label and 250px of nothing.
// A place closes only while it is off the screen (above it, the browser's scroll anchoring keeps the text still; below
// it, nothing the reader sees moves), so the page never jumps under the reader (CLS). The decision itself is
// adEmpty(), checked in tests/js/ad-collapse.check.mjs. Which pages may carry ads is not touched here.
export const WAIT = 6000;   // how long a request may stay without an answer

export const NO_LIBRARY = 10000;   // AdSense's script is started after the page has drawn (D246): this long after that, it is not coming

// asked: the place was requested (the layout's script turned it into an AdSense unit); status: AdSense's own
// data-ad-status; framed: an ad frame is in it; library: AdSense's script is running on the page; waited: ms since
// asked; drawn: ms since the page finished loading (0 before that)
export function adEmpty({ asked, status, framed, library, waited, drawn }) {
    if (status === 'filled' || framed) return false;
    if (status === 'unfilled') return true;
    if (!library) return drawn >= NO_LIBRARY; // no AdSense on the page to answer (blocked, or it failed): no place will fill
    if (!asked) return false;                 // not requested yet: it keeps its room until the reader comes near
    return waited >= WAIT;
}

if (typeof document !== 'undefined') {
    const boxes = [...document.querySelectorAll('.hp-ad')];
    if (boxes.length && 'IntersectionObserver' in window && !window.hpBot) {
        const askedAt = new WeakMap();
        let drawnAt = document.readyState === 'complete' ? Date.now() : 0;
        if (!drawnAt) addEventListener('load', () => { drawnAt = Date.now(); }, { once: true });
        const onScreen = new WeakMap();
        const io = new IntersectionObserver((es) => es.forEach((e) => { onScreen.set(e.target, e.isIntersecting); check(e.target); }));
        const check = (box) => {
            if (box.hasAttribute('data-ad-empty')) return;
            const ins = box.querySelector('ins');
            if (!ins) return;
            const asked = ins.classList.contains('adsbygoogle');
            if (asked && !askedAt.has(box)) askedAt.set(box, Date.now());
            const empty = adEmpty({
                asked, status: ins.getAttribute('data-ad-status'), framed: !!ins.querySelector('iframe'),
                library: !!(window.adsbygoogle && window.adsbygoogle.loaded), waited: asked ? Date.now() - askedAt.get(box) : 0,
                drawn: drawnAt ? Date.now() - drawnAt : 0,
            });
            if (empty && onScreen.get(box) === false) { box.setAttribute('data-ad-empty', ''); io.unobserve(box); }
        };
        boxes.forEach((b) => io.observe(b));
        const timer = setInterval(() => {
            const open = boxes.filter((b) => !b.hasAttribute('data-ad-empty'));
            if (!open.length) { clearInterval(timer); return; }
            open.forEach(check);
        }, 1500);
    }
}
