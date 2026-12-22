// The printable makers for parents and teachers (App\Support\ChartMakers; view resources/views/chart/show.blade.php):
// reward, potty, routine, chore and behavior charts, a weekly planner, a study time table, certificates, first-day signs,
// name tags, labels and bookmarks. One script for all of them: the page says which kind it is and lists its fields in a
// JSON block; the sheets are drawn by ./chart-sheets.js with the rules of ./chart-rules.js. Everything happens in this
// browser: there is no form, and a typed name, task or word is never sent anywhere. What is typed is kept on this
// device (localStorage, through the shared store that fails quietly) so the next visit starts where this one ended.
import '../../css/tools/packs.css';
import '../../css/tools/chart.css';
import { el, fitInto } from './pack-sheets.js';
import { sheetSize } from './chart-rules.js';
import { makeSheets } from './chart-sheets.js';
import { fitToPaper, settleText, settleCopy } from './sheet-fit.js';

// typed words on one line that are measured in the page and made smaller when they are still too long for their place
const TYPED = '.chp-fill em, .chp-line:not(.chp-two-lines), .chp-sign em, .chp-sign b, .chp-sign-row em, .chp-time';

const plural = (n, one, many = one + 's') => `${n} ${n === 1 ? one : many}`;

export function init(root, h) {
    const $ = (s) => root.querySelector(s);
    const $$ = (s) => [...root.querySelectorAll(s)];
    const cfg = JSON.parse($('[data-chart-data]').textContent);   // { slug, kind, fields: { id: default }, noun }
    const KEY = `hp.chart.${cfg.slug}`;
    const stack = $('[data-chart-box]');
    const front = $('[data-chart-preview]');
    const msg = $('[data-chart-msg]');
    const warn = $('[data-chart-warn]');
    let view = 0;
    let scaler = null;
    let made = null;

    // ---------- the fields: a text box, a list, a select, a switch, or a group of radios ----------
    const inputs = Object.fromEntries($$('[data-chart-field]').map((e) => [e.dataset.chartField, e]));
    const radios = (id) => $$(`input[name="ch-${id}"]`);
    const ids = Object.keys(cfg.fields);
    const get = (id) => {
        const e = inputs[id];
        if (e) return e.type === 'checkbox' ? e.checked : e.value;
        return radios(id).find((r) => r.checked)?.value ?? cfg.fields[id];
    };
    const set = (id, value) => {
        const e = inputs[id];
        if (e) {
            if (e.type === 'checkbox') e.checked = value === true;
            else if (e.tagName === 'SELECT') e.value = [...e.options].some((o) => o.value === value) ? value : cfg.fields[id];
            else e.value = typeof value === 'string' ? value.slice(0, e.maxLength > 0 ? e.maxLength : 4000) : '';
            return;
        }
        const list = radios(id);
        const want = list.some((r) => r.value === value) ? value : cfg.fields[id];
        list.forEach((r) => { r.checked = r.value === want; });
    };
    const state = () => Object.fromEntries(ids.map((id) => [id, get(id)]));
    // a field that only matters for one choice ("goals" on the weekly layout) is shown only then
    const showHide = () => {
        const st = state();
        $$('[data-chart-show]').forEach((box) => {
            const [id, values] = box.dataset.chartShow.split('=');
            box.hidden = !values.split('|').includes(String(st[id]));
        });
    };

    function build() {
        const st = state();
        made = makeSheets(cfg.kind, st, st.paper);
        return made;
    }

    function draw() {
        showHide();
        const { pages, landscape, notes, count } = build();
        const st = state();
        const [W, H] = sheetSize(st.paper, landscape);
        stack.style.aspectRatio = `${W} / ${H}`;
        stack.style.setProperty('--pk-ar', (W / H).toFixed(4));
        const n = pages.length;
        view = Math.min(Math.max(view, 0), n - 1);
        const [label, make] = pages[view];
        const pg = make();
        pg.setAttribute('role', 'img');
        pg.setAttribute('aria-label', `Preview of sheet ${view + 1}: ${label}`);
        scaler = fitInto(front, pg);
        settleText(pg, TYPED);
        const paper = `${st.paper === 'a4' ? 'A4' : 'US Letter'}${landscape ? ', sideways' : ''}`;
        $$('[data-chart-step]').forEach((b) => { b.disabled = n < 2; });
        $('[data-chart-nav]').hidden = n < 2;
        $('[data-chart-info]').textContent = `${plural(n, 'sheet')}, ${paper}`;
        $('[data-chart-info-sub]').textContent = `${count}.`;
        $('[data-chart-where]').textContent = n > 1 ? `Sheet ${view + 1} of ${n}: ${label}` : label;
        $('[data-chart-print-label]').textContent = n > 1 ? `Print ${plural(n, 'sheet')}` : cfg.print;
        $('[data-chart-mini-b]').textContent = n > 1 ? plural(n, 'sheet') : cfg.noun;
        $('[data-chart-mini-sub]').textContent = paper;
        warn.hidden = !notes.length;
        warn.textContent = notes.join(' ');
        h.store.set(KEY, st);
    }

    // ---------- start: what was kept on this device, else the page's own starting values ----------
    const saved = h.store.get(KEY, {});
    for (const id of ids) set(id, saved && typeof saved === 'object' && id in saved ? saved[id] : cfg.fields[id]);

    let timer = null;
    const soon = () => { clearTimeout(timer); timer = setTimeout(draw, 120); };
    root.addEventListener('input', (e) => { if (e.target.closest('[data-tl-bench]')) soon(); });
    root.addEventListener('change', (e) => { if (e.target.closest('[data-tl-bench]')) { view = e.target.matches('textarea, input[type="text"]') ? view : 0; draw(); } });

    // a ready list: puts its words in the fields it names, to be changed as the reader likes
    $$('[data-chart-preset]').forEach((b) => b.addEventListener('click', () => {
        let values = {};
        try { values = JSON.parse(b.dataset.chartPreset); } catch (e) { return; }
        for (const [id, value] of Object.entries(values)) if (ids.includes(id)) set(id, value);
        view = 0;
        draw();
        msg.textContent = `“${b.textContent.trim()}” put in. Change the words as you like.`;
    }));
    $$('[data-chart-clear]').forEach((b) => b.addEventListener('click', () => {
        for (const id of ids) if (id !== 'paper') set(id, cfg.fields[id]);
        view = 0;
        draw();
        msg.textContent = 'Cleared. Nothing typed is kept on this device now.';
    }));

    // ---------- print: every sheet on its own page, on the paper and the way round the sheet asks for ----------
    const printDoc = () => {
        const doc = el('div', 'pkp');
        for (const [, make] of build().pages) doc.append(make());
        return fitToPaper(settleCopy(doc, TYPED));   // long typed words made to fit; each sheet whole on one page, whatever paper the dialog is on
    };
    h.printOnly(printDoc, () => state().paper, () => (made?.landscape ? 'landscape' : 'portrait'));
    $('[data-chart-print]').addEventListener('click', async () => {
        await h.fontsReady();   // the sheets print in the site's own fonts
        window.print();
    });
    $$('[data-chart-step]').forEach((b) => b.addEventListener('click', () => {
        const n = made?.pages.length ?? 1;
        view = (view + Number(b.dataset.chartStep) + n) % n;
        draw();
    }));
    const rescale = () => scaler?.();
    if (typeof ResizeObserver === 'function') new ResizeObserver(rescale).observe(stack);
    else addEventListener('resize', rescale);

    draw();
    h.fontsReady().catch(() => {}).then(draw);
}
