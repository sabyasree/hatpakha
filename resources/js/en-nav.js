// The English side's menu under the header and its footer (markup: resources/views/printables/partials/bar.blade.php and
// footer.blade.php; look: resources/css/english.css). Disclosure buttons (aria-expanded + aria-controls), not role=menu:
// opened by a click, Enter or Space, never by hovering. ←/→ move along the top items, ↓ opens a menu and goes to its first
// link, Esc closes and gives the focus back. A click outside, following a link, or the focus leaving closes it.
// The row scrolls sideways on a phone: a fade with an arrow shows on the side that has more, and the reader's own item is
// brought into view. The footer's groups fold on a phone, as the main footer's do.
(() => {
    const nav = document.querySelector('[data-en-nav]');
    if (nav) {
        const row = nav.querySelector('[data-en-nav-scroll]');
        const more = nav.querySelector('[data-en-nav-more]');
        const back = nav.querySelector('[data-en-nav-back]');
        const wide = matchMedia('(min-width: 768px)');
        const items = () => [...nav.querySelectorAll('[data-en-nav-item]')].filter((el) => el.offsetParent !== null);
        const links = (panel) => [...panel.querySelectorAll('a[href]')];
        let open = null;   // { panel, trigger }

        const place = () => {
            if (!open) return;
            const { panel, trigger } = open;
            if (!wide.matches) { panel.style.removeProperty('--en-nav-x'); return; }
            const box = nav.getBoundingClientRect();
            const r = trigger.getBoundingClientRect();
            const x = Math.max(12, Math.min(r.left - box.left, box.width - panel.offsetWidth - 12));
            panel.style.setProperty('--en-nav-x', `${Math.round(x)}px`);
        };
        const close = (returnFocus) => {
            if (!open) return;
            const { panel, trigger } = open;
            open = null;
            panel.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
            if (returnFocus) trigger.focus();
        };
        const show = (trigger, focusFirst) => {
            const panel = document.getElementById(trigger.getAttribute('aria-controls'));
            if (!panel) return;
            if (!open || open.trigger !== trigger) {
                close(false);
                panel.hidden = false;
                trigger.setAttribute('aria-expanded', 'true');
                open = { panel, trigger };
                place();
            }
            if (focusFirst) links(panel)[0]?.focus();
        };

        nav.addEventListener('click', (e) => {
            const t = e.target.closest('[data-en-nav-trigger]');
            if (t) {
                if (open && open.trigger === t) close(false); else show(t, false);
                return;
            }
            if (e.target.closest('[data-en-nav-back]')) { row.scrollBy({ left: -row.clientWidth * 0.7, behavior: 'smooth' }); return; }
            if (e.target.closest('[data-en-nav-more]')) { row.scrollBy({ left: row.clientWidth * 0.7, behavior: 'smooth' }); return; }
            if (open && e.target.closest('a[href]')) close(false);   // following a link (a link to a place on the same page too)
        });
        document.addEventListener('click', (e) => { if (open && !nav.contains(e.target)) close(false); });
        nav.addEventListener('keydown', (e) => {
            const item = e.target.closest('[data-en-nav-item]');
            if (item && (e.key === 'ArrowLeft' || e.key === 'ArrowRight')) {
                const all = items();
                const next = all[(all.indexOf(item) + (e.key === 'ArrowRight' ? 1 : -1) + all.length) % all.length];
                if (next) { e.preventDefault(); close(false); next.focus(); }
                return;
            }
            if (item?.matches('[data-en-nav-trigger]') && e.key === 'ArrowDown') { e.preventDefault(); show(item, true); return; }
            if (!open) return;
            const list = links(open.panel);
            const i = list.indexOf(e.target);
            if (i < 0) {
                // the menu sits after the whole row in the page: Tab from its button goes into it
                if (e.key === 'Tab' && !e.shiftKey && e.target === open.trigger && list[0]) { e.preventDefault(); list[0].focus(); }
                return;
            }
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                if (e.key === 'ArrowUp' && i === 0) open.trigger.focus(); else list[Math.min(list.length - 1, i + (e.key === 'ArrowDown' ? 1 : -1))].focus();
            } else if (e.key === 'Tab' && e.shiftKey && i === 0) {
                e.preventDefault(); open.trigger.focus();
            } else if (e.key === 'Tab' && !e.shiftKey && i === list.length - 1) {
                // and out again to the item after its button
                const all = items();
                const next = all[all.indexOf(open.trigger) + 1];
                close(false);
                if (next) { e.preventDefault(); next.focus(); }
            }
        });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && open) { e.preventDefault(); close(true); } });
        nav.addEventListener('focusout', (e) => {
            if (!open || !e.relatedTarget) return;
            if (open.panel.contains(e.relatedTarget) || e.relatedTarget === open.trigger) return;
            close(false);
        });
        addEventListener('resize', place);
        wide.addEventListener?.('change', () => close(false));

        // the sideways row: is there more to the right?
        const hint = () => {
            more.hidden = row.scrollWidth - row.clientWidth - row.scrollLeft < 8;
            if (back) back.hidden = row.scrollLeft < 8;   // and is there more to the left?
        };
        row.addEventListener('scroll', () => { hint(); if (open && !wide.matches) place(); }, { passive: true });
        addEventListener('resize', hint);
        const here = row.querySelector('[aria-current]:not(.en-nav-nojs)');
        if (here && row.scrollWidth > row.clientWidth) {
            const r = here.getBoundingClientRect();
            const box = row.getBoundingClientRect();
            if (r.right > box.right - 56 || r.left < box.left) row.scrollLeft += r.left - box.left - 60;   // clear of the left cue
        }
        hint();
        document.fonts?.ready?.then(hint).catch(() => {});
    }

    // The English footer: on a phone its groups start folded (all but Kids and classroom); on a computer they are always open (the heading is not a button there).
    const secs = document.querySelectorAll('[data-en-foot-sec]');
    if (secs.length) {
        const wideFoot = matchMedia('(min-width: 768px)');
        const set = () => secs.forEach((d) => {
            d.open = wideFoot.matches || d.hasAttribute('data-en-foot-keep');   // D484: Kids and classroom stays open on a phone
            const s = d.querySelector('summary');
            if (wideFoot.matches) s.setAttribute('tabindex', '-1'); else s.removeAttribute('tabindex');
        });
        secs.forEach((d) => d.querySelector('summary').addEventListener('click', (e) => { if (wideFoot.matches) e.preventDefault(); }));
        set();
        wideFoot.addEventListener?.('change', set);
    }
})();
