// D380 জমির মাপ: the page. Type in any unit, the others follow; the reader's own বিঘা/কানি are remembered on this device.
import { parseNum, fmt, factors, convert, breakdown } from './land.js';
import '../../css/tools/land.css';

export function init(root, h) {
    const units = JSON.parse(root.querySelector('[data-land-units]').textContent);
    const inputs = [...root.querySelectorAll('[data-land]')];
    const sets = [...root.querySelectorAll('[data-land-set]')];
    const out = root.querySelector('[data-land-break]');
    const msg = root.querySelector('[data-msg]');
    const name = (k) => units[k][0].replace(/ \(.*\)$/, '');
    let last = h.store.get('hp.land', { from: 'shatak', value: '' });
    const want = { from: root.dataset.landFrom, to: root.dataset.landTo, value: root.dataset.landValue || '1' };
    let shown = false;
    let summary = '';   // the answer as one line, for copying
    const rules = root.querySelector('[data-land-rules]');
    const mini = root.querySelector('[data-land-mini]');
    const miniSub = root.querySelector('[data-land-mini-sub]');
    // D433: the answer on the slip, a line each ("৩৩ শতক", "= ১ বিঘা …"); text only, never markup
    const write = (head, lines, quiet = false) => {
        const p = (text, cls) => { const x = document.createElement('p'); x.className = cls; x.textContent = text; return x; };
        out.replaceChildren(p(head, quiet ? 'ld-head ld-quiet' : 'ld-head'), ...lines.map((l) => p('= ' + l, 'ld-line')));
        rules.hidden = !quiet;
        summary = quiet ? '' : [head, ...lines].join(' = ');
        mini.textContent = quiet ? 'জমির মাপ' : head;
        miniSub.textContent = quiet ? 'যেকোনো ঘরে লিখুন' : (lines[0] ? '= ' + lines[0] : '');
    };

    const settings = () => Object.fromEntries(sets.map((i) => [i.dataset.landSet, parseNum(i.value) || 0]));
    const render = (from) => {
        const f = factors(units, settings());
        root.querySelectorAll('[data-land-row]').forEach((r) => { r.hidden = !f[r.dataset.landRow]; });
        const src = inputs.find((i) => i.dataset.land === from);
        const value = parseNum(src?.value);
        const all = Number.isFinite(value) ? convert(value, from, f) : null;
        inputs.forEach((i) => { if (i !== src) i.value = all && all[i.dataset.land] !== null ? fmt(all[i.dataset.land]) : ''; });
        if (!all) { write(src?.value.trim() ? 'সংখ্যাটা বোঝা গেল না। যেমন ৩৩ বা 2.5 লিখুন।' : 'যেমন ৩৩ শতক লিখলে দেখবেন কত কাঠা, কত বিঘা।', [], true); return; }
        const sqft = value * f[from];
        const say = (parts) => parts.map(([n, k]) => `${fmt(n, 2)} ${name(k)}`).join(' ');
        const lines = [say(breakdown(sqft, f, ['bigha', 'katha', 'chhatak'])), say(breakdown(sqft, f, ['acre', 'shatak']))];
        if (f.kani) lines.push(say(breakdown(sqft, f, ['kani', 'gonda', 'kora'])));
        // D433: on the slip, also the plain sizes people compare with (বর্গফুট, বর্গমিটার), once each
        for (const k of ['sqft', 'sqm']) if (from !== k && all[k] !== null) lines.push(`${fmt(all[k], 2)} ${name(k)}`);
        // D455: on a page for one pair of units, the unit asked for comes first on the slip
        if (want.to && want.to !== from && all[want.to] !== null) lines.unshift(`${fmt(all[want.to])} ${name(want.to)}`);
        const head = `${fmt(value)} ${name(from)}`;
        write(head, [...new Set(lines.filter((l) => l && l !== head))]);
        if (!shown) { shown = true; h.used('finish'); }
    };
    const save = (from) => { last = { from, value: inputs.find((i) => i.dataset.land === from)?.value || '' }; h.store.set('hp.land', last); };

    inputs.forEach((i) => i.addEventListener('input', () => { render(i.dataset.land); save(i.dataset.land); }));
    sets.forEach((i) => {
        i.value = h.store.get('hp.land.' + i.dataset.landSet, '');
        i.addEventListener('input', () => { h.store.set('hp.land.' + i.dataset.landSet, i.value); render(last.from); });
    });
    root.querySelector('[data-land-copy]').addEventListener('click', (e) => {
        if (!summary) { msg.textContent = 'আগে যেকোনো ঘরে একটা মাপ লিখুন, তারপর কপি করুন।'; inputs[0].focus(); return; }
        h.copy(summary, out, msg, e.currentTarget.querySelector('span') ?? e.currentTarget);
    });
    root.querySelectorAll('[data-land-clear]').forEach((b) => b.addEventListener('click', () => { inputs.forEach((i) => { i.value = ''; }); save(last.from); render(last.from); inputs[0].focus(); }));

    // D455: a page for one pair opens with its sum done (১ কাঠা → বিঘা); nothing is saved until the reader types
    const preset = inputs.find((i) => i.dataset.land === want.from);
    const start = preset || inputs.find((i) => i.dataset.land === last.from) || inputs[0];
    start.value = preset ? want.value : last.value;
    render(start.dataset.land);
}
