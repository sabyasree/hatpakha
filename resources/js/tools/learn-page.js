// The maths worksheets and the teachers' forms (App\Support\KidsLearning; view resources/views/learn-sheets/show.blade.php):
// the page. One script for every page of the two families: the page says which builder it wants (data-ln-kind) and
// carries its controls as plain fields marked data-ln-k="name"; this file reads them into one settings object, hands it
// to the builder (./learn-sheets.js for maths, ./learn-forms.js for forms), shows the pages on the mat and prints them.
// Everything happens in this browser: names and headings typed here are kept in this browser's own storage, never sent.
import '../../css/tools/packs.css';
import '../../css/tools/learn.css';
import { newSeed } from './word-search.js';
import { el, fitInto } from './pack-sheets.js';
import { SIZE } from './learn-size.js';
import { fitToPaper, settleText, settleCopy } from './sheet-fit.js';

// the typed words on a form that are made smaller when they are too long for their box (resources/js/tools/sheet-fit.js)
const TYPED = '.lnf-t td, .lnf-t th, .lnf-field i, .lnf-org:not(.is-blank), .lnf-title, .lnf-news h4, .lnf-note, .lnf-cards > div, .lnf-cards b, .lnf-strip span, .lnf-three b, .lnf-first b';
const FIT = { body: '.lnf-body' };

const plural = (n, one, many = one + 's') => `${n} ${n === 1 ? one : many}`;

export async function init(root, h) {
    const $ = (s) => root.querySelector(s);
    const $$ = (s) => [...root.querySelectorAll(s)];
    const kind = root.dataset.lnKind;
    const family = root.dataset.lnFamily;
    const KEY = `hp.learn.${root.dataset.lnSlug}`;
    const cfg = JSON.parse($('[data-ln-data]').textContent);
    // D471: the full pack (/printables/pack/…): the JSON block lists the sheets, each with its page's builder and
    // settings; only the paper is chosen there
    const pack = Array.isArray(cfg.pack) ? cfg.pack : null;
    const needs = (f) => (pack ? pack.some((e) => e.family === f) : family === f);
    const mods = { math: needs('math') ? await import('./learn-sheets.js') : null, forms: needs('forms') ? await import('./learn-forms.js') : null,
        play: needs('play') ? await import('./kids-play-sheets.js') : null };   // the print-and-play pages (App\Support\KidsPlay)
    const build = pack ? packBuild : mods[family].BUILDERS[kind];
    const saved = h.store.get(KEY, {});
    const stack = $('[data-ln-box]');
    const front = $('[data-ln-preview]');
    const msg = $('[data-ln-msg]');
    const st = {};
    const startPaper = root.dataset.lnPaper === 'a4' ? 'a4' : 'letter';   // the pages written for India start on A4
    const ui = { paper: ['a4', 'letter'].includes(saved.paper) ? saved.paper : startPaper, seed: pack && Number.isInteger(cfg.seed) ? cfg.seed : newSeed(), view: 0 };
    let scaler = null;
    let made = null;
    const quiz = $('[data-tq]');   // D525: the ten-question test (/tables-2-to-20/)
    if (quiz) import('./tables-quiz.js').then((m) => m.init(quiz));

    // ---------- the controls: every field marked data-ln-k is one setting ----------
    const fields = {};   // name => [element, ...]
    for (const f of $$('[data-ln-k]')) (fields[f.dataset.lnK] ??= []).push(f);
    const read = (name) => {
        const list = fields[name];
        const f = list[0];
        if (f.type === 'radio') return list.find((r) => r.checked)?.value ?? list[0].value;
        if (f.type === 'checkbox' && f.hasAttribute('value')) return list.filter((c) => c.checked).map((c) => c.value);
        if (f.type === 'checkbox') return f.checked;
        if (f.type === 'number') return Math.min(+f.max, Math.max(+f.min, Math.round(+f.value) || +f.min));
        return f.value;
    };
    const write = (name, v) => {
        const list = fields[name];
        const f = list[0];
        if (f.type === 'radio') { if (list.some((r) => r.value === String(v))) list.forEach((r) => { r.checked = r.value === String(v); }); }
        else if (f.type === 'checkbox' && f.hasAttribute('value')) { if (Array.isArray(v)) list.forEach((c) => { c.checked = v.includes(c.value); }); }
        else if (f.type === 'checkbox') { if (typeof v === 'boolean') f.checked = v; }
        else if (f.tagName === 'SELECT') { if ([...f.options].some((o) => o.value === String(v))) f.value = String(v); }
        else if (typeof v === 'string' || typeof v === 'number') f.value = String(v).slice(0, f.maxLength > 0 ? f.maxLength : 4000);
    };
    for (const name of Object.keys(fields)) {
        if (name in (saved.st ?? {})) write(name, saved.st[name]);
        st[name] = read(name);
    }
    // a control that belongs to one choice of another is shown only with it: data-ln-when="type=missing|skip2"
    const showWhen = () => {
        for (const w of $$('[data-ln-when]')) {
            const [name, values] = w.dataset.lnWhen.split('=');
            w.hidden = !values.split('|').includes(String(st[name]));
        }
    };

    /** The pack: every listed sheet from its own builder, the sheets first, then the answer keys in the same order. Each page keeps its own direction. */
    function packBuild(_, ctx) {
        const sheets = [];
        const keys = [];
        let from = 0;
        pack.forEach((e, j) => {
            const r = mods[e.family].BUILDERS[e.kind]({ ...e.st, answers: true }, { paper: ctx.paper, seed: ctx.seed + j * 104729, cfg: e.cfg, data: e.cfg, from });
            from += r.sheets ?? 0;
            for (const [label, make] of r.pages) (label.startsWith('Answer key') ? keys : sheets).push([label, make, r.orient ?? 'portrait']);
        });
        return { pages: [...sheets, ...keys], sheets: sheets.length, keys: keys.length,
            info: keys.length ? `${plural(sheets.length, 'sheet')}, then ${plural(keys.length, 'answer key')}. Black and white.` : `${plural(sheets.length, 'sheet')}. Black and white.` };
    }

    const result = () => (made ??= build(st, { paper: ui.paper, seed: ui.seed, cfg, data: cfg }));
    const nothing = cfg.nothing ?? 'Nothing to print yet.';

    function draw() {
        made = null;
        const { pages, info, orient: all = 'portrait' } = result();
        ui.view = Math.min(Math.max(ui.view, 0), Math.max(pages.length - 1, 0));
        const orient = pages[ui.view]?.[2] ?? all;   // a pack's pages each have their own direction
        const [W, H] = SIZE[ui.paper][orient];
        stack.style.aspectRatio = `${W} / ${H}`;
        stack.style.setProperty('--pk-ar', (W / H).toFixed(4));
        stack.classList.toggle('is-wide', orient === 'landscape');
        const n = pages.length;
        ui.view = Math.min(Math.max(ui.view, 0), Math.max(n - 1, 0));
        const paper = (ui.paper === 'a4' ? 'A4' : 'US Letter') + (orient === 'landscape' ? ', sideways' : '');
        $$('[data-ln-step]').forEach((b) => { b.disabled = n < 2; });
        if (!n) {
            const blank = el('div', 'pkp-page');
            blank.style.width = `${W}mm`;
            blank.style.height = `${H}mm`;
            blank.setAttribute('role', 'img');
            blank.setAttribute('aria-label', 'An empty sheet');
            scaler = fitInto(front, blank);
            $('[data-ln-info]').textContent = 'Nothing yet';
            $('[data-ln-info-sub]').textContent = nothing;
            $('[data-ln-where]').textContent = '';
        } else {
            const [label, make] = pages[ui.view];
            const pg = make();
            pg.setAttribute('role', 'img');
            pg.setAttribute('aria-label', `Preview of page ${ui.view + 1}: ${label}`);
            scaler = fitInto(front, pg);
            settleText(pg, TYPED, FIT);
            $('[data-ln-info]').textContent = `${plural(n, 'page')}, ${paper}`;
            $('[data-ln-info-sub]').textContent = info ?? '';
            $('[data-ln-where]').textContent = n > 1 ? `Page ${ui.view + 1} of ${n}: ${label}` : label;
        }
        $('[data-ln-print-label]').textContent = n ? (pack ? `Print all (${plural(n, 'sheet')})` : `Print ${plural(n, 'page')}`) : 'Print';
        $('[data-ln-mini-b]').textContent = n ? plural(n, 'page') : 'Nothing yet';
        $('[data-ln-mini-sub]').textContent = paper;
        h.store.set(KEY, pack ? { paper: ui.paper } : { paper: ui.paper, st });
    }

    let timer = null;
    const changed = (name, now) => {
        st[name] = read(name);
        showWhen();
        clearTimeout(timer);
        if (now) draw(); else timer = setTimeout(draw, 200);
    };
    for (const [name, list] of Object.entries(fields)) {
        for (const f of list) {
            const typing = f.tagName === 'TEXTAREA' || f.type === 'text';
            f.addEventListener(typing || f.type === 'number' ? 'input' : 'change', () => { if (f.type !== 'radio' || f.checked) { ui.view = typing ? ui.view : 0; changed(name, !typing); } });
            if (f.type === 'number') f.addEventListener('change', () => { f.value = st[name]; });
        }
    }
    // "Put the usual list back" beside a list the adult may change
    $$('[data-ln-reset]').forEach((b) => b.addEventListener('click', () => {
        const name = b.dataset.lnReset;
        fields[name][0].value = fields[name][0].defaultValue;
        changed(name, true);
        msg.textContent = 'The usual list is back.';
    }));
    // a link in the reading part that sets the tool ("Make the square sheet"): data-ln-set="shape=square"
    const applySet = (pairs) => {
        for (const pair of pairs.split('&')) {
            const [name, v] = pair.split('=');
            if (!fields[name]) continue;
            write(name, v);
            st[name] = read(name);
        }
        ui.view = 0;
    };
    document.querySelectorAll('[data-ln-set]').forEach((a) => a.addEventListener('click', () => {
        applySet(a.dataset.lnSet);
        showWhen();
        draw();
    }));
    // D488: a visitor who arrives at a named part of the page (/count-and-clip-cards/#heart-count-and-clip-cards, from the
    // kids page's seasons or a search result) finds the tool already set to it
    const arrived = /^#[a-z0-9-]+$/.test(location.hash) ? document.getElementById(location.hash.slice(1))?.querySelector('[data-ln-set]') : null;
    if (arrived) applySet(arrived.dataset.lnSet);
    $$('[data-ln-new]').forEach((b) => b.addEventListener('click', () => {
        ui.seed = newSeed();
        draw();
        msg.textContent = pack ? 'A new pack with new numbers is ready.' : family === 'play' ? 'A new sheet is ready.' : 'A new sheet with new numbers is ready.';
    }));

    const printDoc = () => {
        const doc = el('div', 'pkp');
        for (const [, make] of result().pages) doc.append(make());
        return fitToPaper(settleCopy(doc, TYPED, FIT));   // long typed words made to fit; each sheet whole on one page, whatever paper the dialog is on
    };
    h.printOnly(printDoc, () => ui.paper, () => result().orient ?? 'portrait');
    $('[data-ln-print]').addEventListener('click', async () => {
        if (!result().pages.length) { msg.textContent = nothing; return; }
        await h.fontsReady();   // the sheets print in the site's own fonts
        window.print();
    });
    $$('[data-ln-step]').forEach((b) => b.addEventListener('click', () => {
        const n = result().pages.length;
        if (n) { ui.view = (ui.view + Number(b.dataset.lnStep) + n) % n; draw(); }
    }));
    $$('input[name="ln-paper"]').forEach((r) => {
        r.checked = r.value === ui.paper;
        r.addEventListener('change', () => { if (r.checked) { ui.paper = r.value; draw(); } });
    });
    const rescale = () => scaler?.();
    if (typeof ResizeObserver === 'function') new ResizeObserver(rescale).observe(stack);
    else addEventListener('resize', rescale);

    showWhen();
    draw();
    h.fontsReady().catch(() => {}).then(draw);
}
