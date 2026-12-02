// Desktop reading (owner-approved mock-up DRead1-4, 2026-12) on a piece:
//  - the side rail fades to 40% once the reader is in the text (CSS brings it back on hover or keyboard focus);
//  - "শুধু লেখা" (focus mode): header, compact bar, rail and breadcrumb step aside. The rail's button, the "অ অ" panel's
//    button and the F key switch it; Esc leaves. Kept in this browser (like the text size); the piece's first script puts
//    it back before the page draws. Computers only (768px and up): a phone never gets it.
const hpReadDesktop = () => {
    const article = document.querySelector('article[data-reading]');
    if (!article) return;
    const root = document.documentElement;
    const wide = window.matchMedia ? window.matchMedia('(min-width: 768px)') : { matches: true };
    const store = (v) => { try { localStorage.setItem('hp.focus', v); } catch (e) { /* private window */ } };

    // 1. The rail fades from the first paragraph on
    const rail = document.querySelector('[data-read-rail]');
    const body = article.querySelector('[data-read-body]');
    if (rail && body) {
        let busy = false;
        const fade = () => {
            busy = false;
            rail.toggleAttribute('data-faded', body.getBoundingClientRect().top < innerHeight * 0.5);
        };
        addEventListener('scroll', () => { if (!busy) { busy = true; requestAnimationFrame(fade); } }, { passive: true });
        fade();
    }

    // 2. Focus mode
    const sync = () => {
        const on = root.hasAttribute('data-read-focus');
        document.querySelectorAll('[data-read-focus-set="toggle"]').forEach((b) => b.setAttribute('aria-pressed', on ? 'true' : 'false'));
    };
    // Keep the reader's place: the paragraph at the top of the screen stays there when the header goes or comes back.
    const setFocus = (on) => {
        if (on && !wide.matches) return;
        const paras = [...article.querySelectorAll('[data-read-body] > *')];
        const at = paras.find((p) => p.getBoundingClientRect().bottom > 80);
        const before = at ? at.getBoundingClientRect().top : 0;
        root.toggleAttribute('data-read-focus', on);
        store(on ? '1' : '0');
        if (at && before > -innerHeight && before < innerHeight) scrollBy(0, at.getBoundingClientRect().top - before);
        sync();
        if (!on) {
            const back = document.querySelector('[data-read-rail] [data-read-focus-set="toggle"]');
            if (back && back.offsetParent && document.activeElement?.closest?.('[data-read-focus-exit]')) back.focus();
        }
    };
    document.addEventListener('click', (e) => {
        const b = e.target.closest?.('[data-read-focus-set]');
        if (!b) return;
        const want = b.dataset.readFocusSet;
        setFocus(want === 'toggle' ? !root.hasAttribute('data-read-focus') : want === '1');
        const panel = document.getElementById('read-panel');
        if (panel && !panel.hidden && b.closest('#read-panel')) {
            panel.hidden = true;
            document.querySelector('[data-read-open]')?.setAttribute('aria-expanded', 'false');
        }
    });
    document.addEventListener('keydown', (e) => {
        if (e.ctrlKey || e.metaKey || e.altKey || e.isComposing) return;
        const t = e.target;
        if (t && (t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName))) return;   // never while typing
        if ((e.key === 'f' || e.key === 'F') && wide.matches) {
            e.preventDefault();
            setFocus(!root.hasAttribute('data-read-focus'));
        } else if (e.key === 'Escape' && root.hasAttribute('data-read-focus')) {
            setFocus(false);
        }
    });
    // A window made narrow leaves focus mode (the CSS already shows everything below 768px).
    wide.addEventListener?.('change', () => { if (!wide.matches) root.removeAttribute('data-read-focus'); sync(); });
    sync();
};

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', hpReadDesktop);
else hpReadDesktop();
