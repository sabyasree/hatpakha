// D433: the shared behaviour of the tool pages' building blocks (resources/views/components/tool/*, resources/css/tools.css).
// The page scripts only listen to "input"/"change" on their own fields; this file makes the shared controls fire them.

const fire = (el) => {
    el.dispatchEvent(new Event('input', { bubbles: true }));
    el.dispatchEvent(new Event('change', { bubbles: true }));
};

/** [−|value|+]: the buttons move the number by their step, inside the field's min and max, and fire input/change. */
function steppers(root) {
    root.querySelectorAll('[data-tl-step]').forEach((b) => b.addEventListener('click', () => {
        const input = document.getElementById(b.getAttribute('aria-controls'));
        if (!input) return;
        const by = Number(b.dataset.tlStep) || 0;
        const min = input.min === '' ? -Infinity : Number(input.min);
        const max = input.max === '' ? Infinity : Number(input.max);
        const now = Number.parseInt(input.value, 10);
        // a jump of ten lands on a round number (95 + 10 → 100, not 105), as people expect from "ten more"
        const base = Number.isFinite(now) ? now : (by > 0 ? min : max);
        let next = Math.abs(by) >= 10 ? (by > 0 ? Math.floor(base / by) * by + by : Math.ceil(base / -by) * -by + by) : base + by;
        next = Math.min(max, Math.max(min, next));
        if (String(next) !== input.value) { input.value = String(next); fire(input); }
    }));
}

/** "Use: …" links put their words in the field and fire input. */
function suggestions(root) {
    root.querySelectorAll('[data-tl-suggest]').forEach((b) => b.addEventListener('click', () => {
        const input = document.getElementById(b.dataset.tlSuggest);
        if (!input) return;
        input.value = b.dataset.value ?? b.textContent;
        fire(input);
        input.focus();
    }));
}

/**
 * The print bar on a phone or tablet (CSS: fixed above the site's bottom menu below 1024px) shows only while the bench is
 * on screen, and steps aside while the keyboard is up. So it never floats over the reading part or an ad below the tool
 * (AdSense: nothing over an ad), and never covers the field being typed in.
 */
function printBar(bench) {
    const bar = bench.querySelector('[data-tl-bar]');
    if (!bar) return;
    const small = matchMedia('(max-width: 1023px)');
    let typing = false;
    let onScreen = true;
    const set = () => {
        const off = small.matches && (typing || !onScreen);
        bar.toggleAttribute('data-off', off);
        bar.inert = off;
    };
    const check = () => {
        const r = bench.getBoundingClientRect();
        const line = innerHeight - 150;   // the band where the bar sits
        onScreen = r.top < line && r.bottom > line;
        set();
    };
    addEventListener('scroll', check, { passive: true });
    addEventListener('resize', check);
    small.addEventListener?.('change', check);
    const isText = (t) => t?.matches?.('textarea, select, input:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="file"]):not([type="button"])');
    bench.addEventListener('focusin', (e) => { if (isText(e.target) && matchMedia('(pointer: coarse)').matches) { typing = true; set(); } });
    bench.addEventListener('focusout', () => { typing = false; set(); });
    check();
}

/** The hubs' filter box: hides the tools whose words do not match, and the groups left empty. */
function hubFilter(hub) {
    const box = hub.querySelector('[data-tl-filter]');
    if (!box) return;
    const note = hub.querySelector('[data-tl-filter-note]');
    const empty = hub.querySelector('[data-tl-filter-empty]');
    const items = [...hub.querySelectorAll('[data-tl-item]')];
    const groups = [...hub.querySelectorAll('[data-tl-group]')];
    const bn = document.documentElement.lang === 'bn';
    const run = () => {
        const words = box.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
        let shown = 0;
        for (const it of items) {
            const hay = it.dataset.words ?? it.textContent.toLowerCase();
            const hit = words.every((w) => hay.includes(w));
            it.toggleAttribute('data-tl-hide', !hit);
            if (hit && !it.closest('.tl-mat')) shown++;
        }
        for (const g of groups) g.toggleAttribute('data-tl-hide', !g.querySelector('[data-tl-item]:not([data-tl-hide])'));
        if (empty) empty.hidden = !words.length || shown > 0;
        if (note) note.textContent = words.length ? (bn ? `${new Intl.NumberFormat('bn-BD').format(shown)}টি মিলেছে` : `${shown} found`) : '';
    };
    box.addEventListener('input', run);
}

export function wire(doc = document) {
    doc.querySelectorAll('[data-tl-bench]').forEach((b) => { steppers(b); suggestions(b); printBar(b); });
    doc.querySelectorAll('[data-tl-hub]').forEach(hubFilter);
}

/** Wait for the site fonts before measuring or printing (the printed products use them; D433). */
export const fontsReady = () => (document.fonts?.ready ?? Promise.resolve()).catch(() => {});
