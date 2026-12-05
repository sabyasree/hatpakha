// D380 জমির মাপ: the page. Type in any unit, the others follow; the reader's own বিঘা/কানি are remembered on this device.
import { parseNum, fmt, factors, convert, breakdown } from './land.js';

export function init(root, h) {
    const units = JSON.parse(root.querySelector('[data-land-units]').textContent);
    const inputs = [...root.querySelectorAll('[data-land]')];
    const sets = [...root.querySelectorAll('[data-land-set]')];
    const out = root.querySelector('[data-land-break]');
    const msg = root.querySelector('[data-msg]');
    const name = (k) => units[k][0].replace(/ \(.*\)$/, '');
    let last = h.store.get('hp.land', { from: 'shatak', value: '' });
    let shown = false;

    const settings = () => Object.fromEntries(sets.map((i) => [i.dataset.landSet, parseNum(i.value) || 0]));
    const render = (from) => {
        const f = factors(units, settings());
        root.querySelectorAll('[data-land-row]').forEach((r) => { r.hidden = !f[r.dataset.landRow]; });
        const src = inputs.find((i) => i.dataset.land === from);
        const value = parseNum(src?.value);
        const all = Number.isFinite(value) ? convert(value, from, f) : null;
        inputs.forEach((i) => { if (i !== src) i.value = all && all[i.dataset.land] !== null ? fmt(all[i.dataset.land]) : ''; });
        if (!all) { out.textContent = src?.value.trim() ? 'সংখ্যাটা বোঝা গেল না। যেমন ৩৩ বা 2.5 লিখুন।' : 'যেমন ৩৩ শতক লিখলে দেখবেন কত কাঠা, কত বিঘা।'; return; }
        const sqft = value * f[from];
        const say = (parts) => parts.map(([n, k]) => `${fmt(n, 2)} ${name(k)}`).join(' ');
        const lines = [say(breakdown(sqft, f, ['bigha', 'katha', 'chhatak'])), say(breakdown(sqft, f, ['acre', 'shatak']))];
        if (f.kani) lines.push(say(breakdown(sqft, f, ['kani', 'gonda', 'kora'])));
        const head = `${fmt(value)} ${name(from)}`;
        out.textContent = [head, ...lines.filter((l) => l && l !== head)].join(' = ');
        if (!shown) { shown = true; h.used('finish'); }
    };
    const save = (from) => { last = { from, value: inputs.find((i) => i.dataset.land === from)?.value || '' }; h.store.set('hp.land', last); };

    inputs.forEach((i) => i.addEventListener('input', () => { render(i.dataset.land); save(i.dataset.land); }));
    sets.forEach((i) => {
        i.value = h.store.get('hp.land.' + i.dataset.landSet, '');
        i.addEventListener('input', () => { h.store.set('hp.land.' + i.dataset.landSet, i.value); render(last.from); });
    });
    if (sets.some((i) => i.value)) root.querySelector('[data-land-local]').open = true;
    root.querySelector('[data-land-copy]').addEventListener('click', (e) => h.copy(out.textContent, out, msg, e.currentTarget));
    root.querySelector('[data-land-clear]').addEventListener('click', () => { inputs.forEach((i) => { i.value = ''; }); save(last.from); render(last.from); inputs[0].focus(); });

    const start = inputs.find((i) => i.dataset.land === last.from) || inputs[0];
    start.value = last.value;
    render(start.dataset.land);
}
