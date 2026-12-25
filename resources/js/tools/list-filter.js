// The list pages' find box and filter chips (D484; markup: printables/partials/filter-bar and card; the words and kinds
// come from App\Support\PrintableCards). Everything is done in the browser on the cards' data- attributes: every card
// and link is in the page as the server sent it, a card that does not match gets `hidden` (so the keyboard skips it),
// and the choice is kept in the address after "#" (#q=tracing&age=4-5&type=tracing), so a filtered list can be shared
// and no new address is made for a search engine. A page's own places (#ages, #g-kids) are left alone.
// A hub: [data-tl-hub]. In it: [data-tl-filter] the box, [data-lf-chip] the chips (buttons with aria-pressed, one value a
// facet), [data-tl-filter-note] the count (role="status"), [data-lf-clear], [data-tl-filter-empty] the empty state,
// [data-tl-group] a group that hides when nothing in it shows, [data-lf-shelf] a strip of repeats (hidden while a
// filter is on), [data-lf-limit] a long list a phone starts short, details[data-lf-fold] a list folded on a phone.
import { holds } from './find-words';   // D485: a simple misspelling still finds the page

const phone = matchMedia('(max-width: 699px)');

export function listFilter(hub) {
    const box = hub.querySelector('[data-tl-filter]');
    const chips = [...hub.querySelectorAll('[data-lf-chip]')];
    if (!box && !chips.length) return;
    const note = hub.querySelector('[data-tl-filter-note]');
    const empty = hub.querySelector('[data-tl-filter-empty]');
    const clears = [...hub.querySelectorAll('[data-lf-clear]')];
    const items = [...hub.querySelectorAll('[data-tl-item]')];
    const groups = [...hub.querySelectorAll('[data-tl-group]')];
    const shelves = [...hub.querySelectorAll('[data-lf-shelf]')];
    const folds = [...hub.querySelectorAll('details[data-lf-fold]')];
    const limited = [...hub.querySelectorAll('[data-lf-limit]')];
    const opener = hub.querySelector('[data-lf-open]');
    const panel = hub.querySelector('[data-lf-panel]');
    const bn = document.documentElement.lang === 'bn' || hub.hasAttribute('data-lf-bn');
    const one = hub.dataset.lfOne || 'printable';
    const many = hub.dataset.lfMany || 'printables';
    const total = note ? note.textContent : '';
    const facets = [...new Set(chips.map((c) => c.dataset.lfFacet))];
    const state = { q: '' };
    const expanded = new Set();   // the long lists a reader asked to see whole
    items.forEach((it, i) => { it.dataset.lfI = String(i); });

    const active = () => state.q.trim() !== '' || facets.some((f) => state[f]);
    const say = (n) => (bn ? `${new Intl.NumberFormat('bn-BD').format(n)}টি মিলেছে` : `${n} ${n === 1 ? one : many}`);
    const overlaps = (range, want) => {
        const [a, b] = String(range || '').split('-').map(Number);
        const [c, d] = want.split('-').map(Number);
        return Number.isFinite(a) && a <= d && b >= c;
    };
    const fits = (it, words) => {
        const hay = it.dataset.words ?? it.textContent.toLowerCase();
        if (!words.every((w) => holds(hay, w))) return false;
        for (const f of facets) {
            const want = state[f];
            if (!want) continue;
            if (f === 'age') { if (!overlaps(it.dataset.age, want)) return false; } else if (!(it.dataset[f] || '').split(' ').includes(want)) return false;
        }
        return true;
    };
    const show = (el, on) => { el.hidden = !on; el.toggleAttribute('data-tl-hide', !on); };

    const run = () => {
        const on = active();
        const words = state.q.trim().toLowerCase().split(/\s+/).filter(Boolean);
        const seen = new Set();
        for (const it of items) {
            const hit = fits(it, words);
            show(it, hit);
            if (hit && !it.closest('.tl-mat')) seen.add(it.querySelector('a[href]')?.getAttribute('href') ?? it.dataset.lfI);
        }
        // with an age chosen, the pages made for the narrowest range around it come first; otherwise the page's own order
        for (const list of new Set(items.map((it) => it.parentElement))) {
            const mine = [...list.children].filter((el) => el.dataset.lfI !== undefined);
            if (mine.length < 2 || !mine.some((el) => el.dataset.age)) continue;
            const span = (el) => { const [a, b] = String(el.dataset.age || '0-99').split('-').map(Number); return b - a; };
            const order = [...mine].sort((x, y) => (state.age ? span(x) - span(y) : 0) || Number(x.dataset.lfI) - Number(y.dataset.lfI));
            if (order.some((el, i) => el !== mine[i])) order.forEach((el) => list.appendChild(el));
        }
        // a long list starts short on a phone until "Show all" (never while a filter is on)
        for (const list of limited) {
            const max = Number(list.dataset.lfLimit);
            const more = hub.querySelector(`[data-lf-more="${list.id}"]`);
            const cut = !on && phone.matches && !expanded.has(list) && list.children.length > max + 2;
            if (cut) [...list.children].forEach((el, i) => { if (i >= max) show(el, false); });
            if (more) more.hidden = !cut;
        }
        for (const s of shelves) show(s, !on);
        for (const g of groups) g.toggleAttribute('data-tl-hide', !g.querySelector('[data-tl-item]:not([data-tl-hide])'));
        for (const d of folds) {
            const has = !!d.querySelector('[data-tl-item]:not([data-tl-hide])');
            d.toggleAttribute('data-tl-hide', on && !has);   // a folded list with nothing that matches steps aside
            d.open = on ? has : (!phone.matches || d.id === location.hash.slice(1));
        }
        if (empty) {
            empty.hidden = !on || seen.size > 0;
            const q = empty.querySelector('[data-lf-q]');
            if (q) { q.textContent = state.q.trim(); q.parentElement.hidden = state.q.trim() === ''; }
            const search = empty.querySelector('[data-lf-search]');
            if (search) search.href = search.dataset.lfSearch + encodeURIComponent(state.q.trim());
        }
        if (note) note.textContent = on ? say(seen.size) : total;
        clears.forEach((b) => { b.hidden = !on; });
        chips.forEach((c) => c.setAttribute('aria-pressed', String(state[c.dataset.lfFacet] === c.dataset.lfV)));
        const n = facets.filter((f) => state[f]).length;
        hub.querySelectorAll('[data-lf-on]').forEach((el) => { el.textContent = n ? String(n) : ''; el.hidden = !n; });
        hub.querySelectorAll('[data-lf-count]').forEach((el) => { el.textContent = say(on ? seen.size : new Set(items.map((it) => it.querySelector('a[href]')?.getAttribute('href') ?? it.dataset.lfI)).size); });
    };

    // the address after "#": read it, and write it back without adding a step to the browser's history
    const isOurs = (hash) => /^#(?:[a-z]+=[^&]*)(?:&[a-z]+=[^&]*)*$/.test(hash);
    const read = () => {
        const hash = location.hash;
        if (!isOurs(hash)) return false;
        const p = new URLSearchParams(hash.slice(1));
        state.q = p.get('q') || '';
        for (const f of facets) state[f] = chips.some((c) => c.dataset.lfFacet === f && c.dataset.lfV === p.get(f)) ? p.get(f) : '';
        if (box) box.value = state.q;
        return true;
    };
    const write = () => {
        const p = new URLSearchParams();
        if (state.q.trim()) p.set('q', state.q.trim());
        for (const f of facets) if (state[f]) p.set(f, state[f]);
        const hash = p.toString();
        if (hash) history.replaceState(null, '', '#' + hash);
        else if (isOurs(location.hash)) history.replaceState(null, '', location.pathname + location.search);
    };

    box?.addEventListener('input', () => { state.q = box.value; write(); run(); });
    box?.addEventListener('search', () => { state.q = box.value; write(); run(); });
    chips.forEach((c) => c.addEventListener('click', () => {
        const f = c.dataset.lfFacet;
        state[f] = state[f] === c.dataset.lfV ? '' : c.dataset.lfV;
        write(); run();
    }));
    clears.forEach((b) => b.addEventListener('click', () => {
        state.q = ''; facets.forEach((f) => { state[f] = ''; });
        if (box) box.value = '';
        write(); run();
        (box ?? chips[0])?.focus();
    }));
    hub.querySelectorAll('[data-lf-more]').forEach((b) => b.addEventListener('click', () => {
        const list = document.getElementById(b.dataset.lfMore);
        if (!list) return;
        const first = list.children[Number(list.dataset.lfLimit)];
        expanded.add(list); run();
        first?.querySelector('a[href]')?.focus();
    }));

    // a phone: the chips are in a sheet that "Filter" opens; Esc or "Show" closes it and gives the focus back
    if (opener && panel) {
        const set = (open, back) => {
            panel.toggleAttribute('data-open', open);
            opener.setAttribute('aria-expanded', String(open));
            if (open) panel.querySelector('[data-lf-chip], button')?.focus(); else if (back) opener.focus();
        };
        opener.addEventListener('click', () => set(!panel.hasAttribute('data-open'), false));
        panel.querySelectorAll('[data-lf-close]').forEach((b) => b.addEventListener('click', () => set(false, true)));
        hub.addEventListener('keydown', (e) => { if (e.key === 'Escape' && panel.hasAttribute('data-open')) { e.preventDefault(); set(false, true); } });
        document.addEventListener('click', (e) => { if (panel.hasAttribute('data-open') && !panel.contains(e.target) && !opener.contains(e.target)) set(false, false); });
    }

    const first = read();
    run();
    // opened with a filter in the address (a menu's "All charts and makers"): bring the list into view
    if (first && active()) (hub.querySelector('[data-lf]') ?? box)?.scrollIntoView({ block: 'start' });
    addEventListener('hashchange', () => { if (read()) { run(); (hub.querySelector('[data-lf]') ?? box)?.scrollIntoView({ block: 'start' }); } else run(); });
    phone.addEventListener?.('change', run);
}
