// The computer's header menus (owner, 2026-12-02; boards DNav1–DNav4; markup in resources/views/partials/desk-nav/).
// Disclosure buttons (aria-expanded + aria-controls), not role=menu. Opened by a click, Enter or Space, never by hovering;
// while one is open, resting the pointer on another top item switches to it. ←/→ move along the top items, ↓ opens and
// goes to the first link, Esc closes and gives the focus back. A click outside, following a link or scrolling far closes.
// "/" goes to search. Once the header has scrolled away, a small bar slides in on the way up and whenever the scrolling stops (D373).
(() => {
    const root = document.querySelector('[data-dnav]');
    if (!root) return;
    const wide = matchMedia('(min-width: 768px)');
    const compactBar = root.querySelector('[data-dnav-compact]');
    const full = root.querySelector('[data-dnav-full]');
    const COMPACT_H = 56;
    const focusables = (el) => [...el.querySelectorAll('a[href], button:not([disabled]), input:not([type="hidden"]), [tabindex]:not([tabindex="-1"])')]
        .filter((x) => x.offsetParent !== null || x === document.activeElement);
    const visible = (el) => !!el && el.offsetParent !== null;
    let open = null;   // { panel, trigger }
    let openY = 0;
    let hoverTimer = 0;

    const place = (panel, trigger) => {
        const compact = !!trigger.closest('[data-dnav-compact]');
        panel.style.position = compact ? 'fixed' : '';
        const W = document.documentElement.clientWidth;
        const r = trigger.getBoundingClientRect();
        // D493: a small panel that hangs from its own button (the account menu) opens right under that button, over the
        // door row; the full-width panels open under the whole header (their CSS: top-full)
        const hung = !!panel.dataset.dnavAnchor && panel.offsetParent;
        panel.style.top = compact ? `${COMPACT_H}px` : hung ? `${Math.round(r.bottom - panel.offsetParent.getBoundingClientRect().top)}px` : '';
        if (panel.dataset.dnavAnchor === 'left') panel.style.left = `${Math.max(20, Math.min(r.left, W - panel.offsetWidth - 20))}px`;
        if (panel.dataset.dnavAnchor === 'right') panel.style.right = `${Math.max(12, W - r.right)}px`;
        panel.style.maxHeight = `${Math.max(200, innerHeight - panel.getBoundingClientRect().top - 12)}px`;
    };
    const close = (returnFocus) => {
        if (!open) return;
        const { panel, trigger } = open;
        open = null;
        panel.hidden = true;
        ['position', 'top', 'left', 'right', 'maxHeight'].forEach((k) => { panel.style[k] = ''; });
        trigger.setAttribute('aria-expanded', 'false');
        // the button may have gone with a change of width (six doors ⇄ "আরও"): the focus then goes to the first item that shows
        if (returnFocus) (visible(trigger) ? trigger : [...root.querySelectorAll('[data-dnav-item]')].find(visible))?.focus();
    };
    const show = (trigger, focusFirst) => {
        // D487: a door's button may name a part of a shared panel (জানুন ও শিখুন, টুলস ও ছাপার পাতা, ছোটদের জন্য sit together in the
        // "আরও" panel): the panel opens with that part alone; "আরও" itself opens it with all three
        const target = document.getElementById(trigger.getAttribute('aria-controls'));
        const panel = target?.closest('[data-dnav-panel]');
        if (!panel) return;
        if (open && open.trigger === trigger) { if (focusFirst) focusables(panel)[0]?.focus(); return; }
        close(false);
        panel.querySelectorAll('[data-dnav-sub]').forEach((part) => { part.hidden = target !== panel && part !== target; });
        panel.toggleAttribute('data-dnav-one', target !== panel);
        panel.hidden = false;
        place(panel, trigger);
        trigger.setAttribute('aria-expanded', 'true');
        open = { panel, trigger };
        openY = scrollY;
        if (focusFirst) (panel.querySelector('input[type="search"]') || focusables(panel)[0])?.focus();
    };
    const triggers = () => [...root.querySelectorAll('[data-dnav-trigger]')];

    root.addEventListener('click', (e) => {
        const t = e.target.closest('[data-dnav-trigger]');
        if (t) {
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.button > 0) return;   // a new tab still opens the search page
            e.preventDefault();
            if (open && open.trigger === t) close(false);
            else show(t, t.getAttribute('aria-controls') === 'dnav-search');   // the search row takes the cursor at once
            return;
        }
        if (open && e.target.closest('a[href]') && open.panel.contains(e.target)) close(false);   // following a link
    });
    document.addEventListener('click', (e) => {
        if (!open || open.panel.contains(e.target) || e.target.closest('[data-dnav-trigger]')) return;
        close(false);
    });
    // resting the pointer on another top item while a menu is open switches to it (never opens one by itself)
    root.addEventListener('pointerover', (e) => {
        const t = e.target.closest('[data-dnav-trigger]');
        if (!t || !open || open.trigger === t || e.pointerType !== 'mouse') return;
        if (t.closest('[data-dnav-bar]') !== open.trigger.closest('[data-dnav-bar]')) return;
        clearTimeout(hoverTimer);
        hoverTimer = setTimeout(() => { if (open && t.matches(':hover')) show(t, false); }, 150);
    });
    root.addEventListener('pointerout', (e) => { if (e.target.closest('[data-dnav-trigger]')) clearTimeout(hoverTimer); });

    root.addEventListener('keydown', (e) => {
        const item = e.target.closest('[data-dnav-item]');
        const bar = item?.closest('[data-dnav-bar]');
        if (item && bar && (e.key === 'ArrowLeft' || e.key === 'ArrowRight')) {
            const items = [...bar.querySelectorAll('[data-dnav-item]')].filter(visible);
            const i = items.indexOf(item);
            const next = items[(i + (e.key === 'ArrowRight' ? 1 : -1) + items.length) % items.length];
            if (next) { e.preventDefault(); next.focus(); }
            return;
        }
        if (item?.matches('[data-dnav-trigger]') && e.key === 'ArrowDown') { e.preventDefault(); show(item, true); return; }
        if (!open) return;
        // a menu opened from the small bar sits elsewhere in the page: Tab goes into it, and out again to the next item
        const fromCompact = !!open.trigger.closest('[data-dnav-compact]');
        if (e.key === 'Tab' && !e.shiftKey && e.target === open.trigger && fromCompact) {
            const first = focusables(open.panel)[0];
            if (first) { e.preventDefault(); first.focus(); }
        } else if (e.key === 'Tab' && open.panel.contains(e.target) && fromCompact) {
            const list = focusables(open.panel);
            if (!e.shiftKey && e.target === list[list.length - 1]) {
                e.preventDefault();
                const all = focusables(compactBar);
                const t = open.trigger;
                close(false);
                (all[all.indexOf(t) + 1] || t).focus();
            } else if (e.shiftKey && e.target === list[0]) { e.preventDefault(); open.trigger.focus(); }
        }
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && open) { e.preventDefault(); close(true); return; }
        // "/" goes to search, unless the reader is typing somewhere
        if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey || !wide.matches) return;
        const el = document.activeElement;
        if (el && (el.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName))) return;
        e.preventDefault();
        const field = root.querySelector('[data-dnav-q]');
        const headerInView = full && full.getBoundingClientRect().bottom > 0;
        if (headerInView && visible(field)) { close(false); field.focus(); return; }
        const t = [...root.querySelectorAll('[data-dnav-trigger][aria-controls="dnav-search"]')].find(visible);
        if (t) show(t, true);
    });
    // focus moving out of a menu (and its button) closes it
    root.addEventListener('focusout', (e) => {
        if (!open || !e.relatedTarget) return;
        if (open.panel.contains(e.relatedTarget) || e.relatedTarget === open.trigger) return;
        if (e.relatedTarget.closest('[data-dnav-trigger]')) return;
        if (open.panel.contains(e.target) || e.target === open.trigger) close(false);
    });
    wide.addEventListener?.('change', () => close(false));
    matchMedia('(min-width: 1024px)').addEventListener?.('change', () => close(false));   // D487, D492: six doors ⇄ three and "আরও"
    addEventListener('resize', () => { if (open) place(open.panel, open.trigger); });

    // the small bar
    const reading = !!document.querySelector('[data-reading]');
    let shown = false;
    let lastY = scrollY;
    let acc = 0;
    const setShown = (v) => {
        if (!compactBar || v === shown) return;
        shown = v;
        compactBar.toggleAttribute('data-shown', v);
        compactBar.inert = !v;
        compactBar.setAttribute('aria-hidden', v ? 'false' : 'true');
        if (!v && open && open.trigger.closest('[data-dnav-compact]')) close(false);
    };
    const tick = () => {
        const y = scrollY;
        const d = y - lastY;
        lastY = y;
        if (open && Math.abs(y - openY) > 200) close(false);
        if (!wide.matches || !full) { setShown(false); return; }
        if (full.getBoundingClientRect().bottom > 0) { acc = 0; setShown(false); return; }
        if (y < 0 || y + innerHeight > document.documentElement.scrollHeight) return;   // the bounce at either end
        acc = (d > 0) === (acc > 0) ? acc + d : d;
        if (acc > 12 && !(open && open.trigger.closest('[data-dnav-compact]'))) setShown(false);
        if (acc < (reading ? -48 : -12)) setShown(true);   // on a piece, only a deliberate scroll up
    };
    // D373 (owner: "if I scroll and stop, there is no menu"): when the scrolling stops, the small bar comes back
    let idle = 0;
    const rest = () => {
        if (!wide.matches || !full || full.getBoundingClientRect().bottom > 0) return;
        acc = 0;
        setShown(true);
    };
    let raf = 0;
    addEventListener('scroll', () => {
        if (!raf) raf = requestAnimationFrame(() => { raf = 0; tick(); });
        clearTimeout(idle);
        idle = setTimeout(rest, 450);
    }, { passive: true });

    // a guest's "পড়া চালিয়ে যান", from this device only (the piece's reading toolbar keeps it: resources/js/app.js)
    const slot = root.querySelector('[data-dnav-resume]');
    if (slot) {
        let last = null;
        try { last = JSON.parse(localStorage.getItem('hp.lastRead') || 'null'); } catch (e) { /* none */ }
        if (last && last.u && last.u !== location.pathname && /^\/[^/]/.test(last.u) && Date.now() - (last.at || 0) <= 30 * 864e5) {
            const p = Math.max(0, Math.min(100, Number(last.p) || 0));
            slot.href = `${last.u}#resume-${p}`;
            slot.querySelector('[data-dnav-resume-title]').textContent = String(last.t || '').slice(0, 120);
            slot.querySelector('[data-dnav-resume-pct]').textContent = new Intl.NumberFormat('bn-BD').format(p);
            slot.querySelector('[data-dnav-resume-bar]').style.width = `${p}%`;
            slot.hidden = false;
        }
    }
})();
