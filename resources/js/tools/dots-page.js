// The dot-to-dot page (/dot-to-dot-printables/) and the two national-day pages of India (/republic-day-drawing/,
// /independence-day-drawing/): App\Support\DotsAndDays, views in resources/views/dots. This file is the pages' controls;
// the sheets are drawn by ./dots-sheets.js by the rules of ./dots-rules.js. The page says which it is in data-dots.
// Everything happens in this browser: there is nothing to type, and nothing is sent anywhere.
import '../../css/tools/packs.css';
import '../../css/tools/dots.css';
import { PAPER, el, fitInto } from './pack-sheets.js';
import { MODES } from './dots-rules.js';
import { dotPage, answerPage, lessonSheet, DAY_SHEETS } from './dots-sheets.js';
import { fitToPaper } from './sheet-fit.js';

const plural = (n, one, many = one + 's') => `${n} ${n === 1 ? one : many}`;
const MAX_PICK = 24;

export function init(root, h) {
    const $ = (s) => root.querySelector(s);
    const $$ = (s) => [...root.querySelectorAll(s)];
    const kind = root.dataset.dots;
    const data = JSON.parse($('[data-dt-data]').textContent);
    const pack = data.pack === true;   // D471: the full pack (/printables/pack/dot-to-dot-printables/): every picture and the finished pictures; only the paper is chosen
    const KEY = pack ? 'hp.dots.pack' : `hp.dots.${data.slug}`;
    const saved = h.store.get(KEY, {});
    const stack = $('[data-dt-box]');
    const front = $('[data-dt-preview]');
    const msg = $('[data-dt-msg]');
    const st = { paper: ['letter', 'a4'].includes(saved.paper) ? saved.paper : data.paper, view: 0 };
    let scaler = null;
    let pages = () => [];
    let info = () => '';
    let keep = () => ({});
    let nothing = '';

    // ---------- dot to dot ----------
    if (kind === 'dots') {
        const byId = Object.fromEntries(data.pictures.map((p) => [p.id, p]));
        const boxes = $$('input[data-dt-pic]');
        const picked = Array.isArray(saved.picks) ? saved.picks.filter((id) => id in byId) : [];
        Object.assign(st, {
            picks: pack ? data.pictures.map((p) => p.id) : picked.length ? picked : [data.pictures[0].id],
            mode: !pack && saved.mode in MODES ? saved.mode : '1',
            guide: !pack && saved.guide === true,
            answers: pack || saved.answers === true,
            level: 'all',
        });
        nothing = 'Pick at least one picture.';
        const chosen = () => data.pictures.filter((p) => st.picks.includes(p.id));   // in the gallery's order
        pages = () => {
            const pics = chosen();
            const out = pics.map((pic, i) => [pic.title, () => dotPage(st.paper, pic, { mode: st.mode, guide: st.guide, number: pics.length > 1 ? i + 1 : 0 })]);
            if (st.answers && pics.length) {
                const parts = [];
                for (let i = 0; i < pics.length; i += 6) parts.push(pics.slice(i, i + 6));
                parts.forEach((part, i) => out.push([parts.length > 1 ? `Finished pictures ${i + 1}` : 'Finished pictures', () => answerPage(st.paper, part, i + 1, parts.length)]));
            }
            return out;
        };
        info = () => {
            const pics = chosen();
            const tooLong = st.mode === 'abc' ? pics.filter((p) => p.points.length > 26).length : 0;
            return `${pics.length === 1 ? `${pics[0].title}: ${pics[0].points.length} dots` : plural(pics.length, 'picture')}. ${MODES[st.mode]}${tooLong ? ` (${plural(tooLong, 'picture')} with more than 26 dots ${tooLong === 1 ? 'keeps' : 'keep'} numbers)` : ''}${st.guide ? ', with faint lines to trace' : ''}${st.answers ? ', and the finished pictures' : ''}.`;
        };
        keep = () => (pack ? {} : { picks: st.picks, mode: st.mode, guide: st.guide, answers: st.answers });
        if (!pack) {
        const count = $('[data-dt-count]');
        const tell = () => { count.textContent = st.picks.length ? `${plural(st.picks.length, 'picture')} picked: one to a page.` : nothing; };
        const sync = () => { boxes.forEach((b) => { b.checked = st.picks.includes(b.value); }); tell(); };
        boxes.forEach((b) => b.addEventListener('change', () => {
            st.picks = boxes.filter((x) => x.checked).map((x) => x.value).slice(0, MAX_PICK);
            // show the one just picked
            const at = chosen().findIndex((p) => p.id === b.value);
            if (b.checked && at >= 0) st.view = at;
            tell();
            draw();
        }));
        $$('input[name="dt-level"]').forEach((r) => r.addEventListener('change', () => {
            if (!r.checked) return;
            st.level = r.value;
            boxes.forEach((b) => { b.closest('label').hidden = st.level !== 'all' && byId[b.value].level !== st.level; });
        }));
        $('[data-dt-all]').addEventListener('click', () => {
            st.picks = data.pictures.filter((p) => st.level === 'all' || p.level === st.level).map((p) => p.id);
            st.view = 0;
            sync();
            draw();
            msg.textContent = `${plural(st.picks.length, 'picture')} picked.`;
        });
        $('[data-dt-none]').addEventListener('click', () => { st.picks = []; sync(); draw(); });
        $$('input[name="dt-mode"]').forEach((r) => {
            r.checked = r.value === st.mode;
            r.addEventListener('change', () => { if (r.checked) { st.mode = r.value; draw(); } });
        });
        for (const [sel, key] of [['[data-dt-guide]', 'guide'], ['[data-dt-answers]', 'answers']]) {
            const c = $(sel);
            c.checked = st[key];
            c.addEventListener('change', () => { st[key] = c.checked; draw(); });
        }
        sync();
        }
    }

    // ---------- a national day's sheets ----------
    if (kind === 'day') {
        const ids = data.sheets.map((s) => s.id);
        const names = Object.fromEntries(data.sheets.map((s) => [s.id, s.name]));
        const boxes = $$('input[data-dt-sheet]');
        const caption = $('[data-dt-caption]');
        Object.assign(st, {
            picks: Array.isArray(saved.picks) ? saved.picks.filter((id) => ids.includes(id)) : ids.filter((id) => !id.startsWith('draw-')),   // the drawing lessons are ticked by the reader (D525)
            caption: data.captions.includes(saved.caption) ? saved.caption : data.captions[0],
        });
        nothing = 'Tick at least one sheet.';
        pages = () => ids.filter((id) => st.picks.includes(id)).map((id) => [names[id], () => (id.startsWith('draw-') ? lessonSheet(st.paper, data, id.slice(5)) : DAY_SHEETS[id](st.paper, data, { caption: st.caption }))]);
        info = () => `${st.picks.length === ids.length ? 'Every sheet of the kit' : plural(st.picks.length, 'sheet')}. Black outlines to colour, one sheet to a page.`;
        keep = () => ({ picks: st.picks, caption: st.caption });
        boxes.forEach((b) => {
            b.checked = st.picks.includes(b.value);
            b.addEventListener('change', () => {
                st.picks = boxes.filter((x) => x.checked).map((x) => x.value);
                const at = ids.filter((id) => st.picks.includes(id)).indexOf(b.value);
                if (b.checked && at >= 0) st.view = at;
                draw();
            });
        });
        // "Print this lesson" under a drawing lesson: that one sheet, and back up to the print button
        $$('[data-dt-only]').forEach((b) => b.addEventListener('click', () => {
            st.picks = [b.dataset.dtOnly];
            st.view = 0;
            boxes.forEach((x) => { x.checked = st.picks.includes(x.value); });
            draw();
            msg.textContent = 'This lesson is ready to print. Tick more sheets to add them.';
            stack.scrollIntoView({ block: 'center' });
            $('[data-dt-print]').focus({ preventScroll: true });
        }));
        caption.value = st.caption;
        caption.addEventListener('change', () => {
            st.caption = caption.value;
            const at = ids.filter((id) => st.picks.includes(id)).indexOf('poster');
            if (at >= 0) st.view = at;
            draw();
        });
    }

    // ---------- the preview, the print button, the paper ----------
    function draw() {
        const list = pages();
        const [W, H] = PAPER[st.paper];
        stack.style.aspectRatio = `${W} / ${H}`;
        stack.style.setProperty('--pk-ar', (W / H).toFixed(4));
        st.view = Math.min(Math.max(st.view, 0), Math.max(list.length - 1, 0));
        const paper = st.paper === 'a4' ? 'A4' : 'US Letter';
        const n = list.length;
        $$('[data-dt-step]').forEach((b) => { b.disabled = n < 2; });
        if (!n) {
            const empty = el('div', 'pkp-page');
            empty.style.width = `${W}mm`;
            empty.style.height = `${H}mm`;
            empty.setAttribute('role', 'img');
            empty.setAttribute('aria-label', 'An empty sheet');
            scaler = fitInto(front, empty);
            $('[data-dt-info]').textContent = 'Nothing picked';
            $('[data-dt-info-sub]').textContent = nothing;
            $('[data-dt-where]').textContent = '';
        } else {
            const [label, build] = list[st.view];
            const pg = build();
            pg.setAttribute('role', 'img');
            pg.setAttribute('aria-label', `Preview of page ${st.view + 1}: ${label}`);
            scaler = fitInto(front, pg);
            $('[data-dt-info]').textContent = `${plural(n, 'page')}, ${paper}`;
            $('[data-dt-info-sub]').textContent = info();
            $('[data-dt-where]').textContent = n > 1 ? `Page ${st.view + 1} of ${n}: ${label}` : label;
        }
        $('[data-dt-print-label]').textContent = n ? (pack ? `Print all (${plural(n, 'sheet')})` : `Print ${plural(n, 'page')}`) : 'Print';
        $('[data-dt-mini-b]').textContent = n ? plural(n, 'page') : 'Nothing picked';
        $('[data-dt-mini-sub]').textContent = paper;
        h.store.set(KEY, { paper: st.paper, ...keep() });
    }

    const printDoc = () => {
        const doc = el('div', 'pkp');
        for (const [, build] of pages()) doc.append(build());
        return fitToPaper(doc);   // each sheet whole on one page, whatever paper the dialog is on
    };
    h.printOnly(printDoc, () => st.paper);
    $('[data-dt-print]').addEventListener('click', async () => {
        if (!pages().length) { msg.textContent = nothing; return; }
        await h.fontsReady();   // the sheets print in the site's own fonts
        window.print();
    });
    $$('[data-dt-step]').forEach((b) => b.addEventListener('click', () => {
        const n = pages().length;
        if (n) { st.view = (st.view + Number(b.dataset.dtStep) + n) % n; draw(); }
    }));
    $$('input[name="dt-paper"]').forEach((r) => {
        r.checked = r.value === st.paper;
        r.addEventListener('change', () => { if (r.checked) { st.paper = r.value; draw(); } });
    });
    const rescale = () => scaler?.();
    if (typeof ResizeObserver === 'function') new ResizeObserver(rescale).observe(stack);
    else addEventListener('resize', rescale);

    draw();
    h.fontsReady().catch(() => {}).then(draw);
}
