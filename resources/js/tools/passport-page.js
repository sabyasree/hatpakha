// D393 US passport photo 2x2: the page. The photo is opened in this tab only (an ImageBitmap, turned the way the camera
// held it), cropped under a square frame with a head-size guide and drawn on white as a 2 x 2 photo, a 4 x 6 print and a
// Letter sheet. Nothing is fetched or sent: no network call is made with the photo, and it is never stored.
// D433: the tool pages' look (resources/css/tools/passport.css): the crop square on the navy mat, one primary action (the
// 4 x 6 print; before a photo it opens the picker), site fonts on the 4 x 6 and the Letter sheet, crop marks to cut by.
import '../../css/tools/passport.css';
import { DIGITAL, guide, coverCrop, clampCrop, zoomCrop, moveCrop, sliderToW, wToSlider, drawRect, sheet4x6, fileName } from './passport.js';

const NAVY = '#13212C'; const RED = '#CB1B32'; const SKY_DEEP = '#1A86C2'; const INK2 = '#4D5A63';
const FONT = '"Anek Bangla", system-ui, sans-serif';

export function init(root, h) {
    const $ = (s) => root.querySelector(s);
    const view = $('[data-pp-view]');
    const slider = $('[data-pp-slider]');
    const out = $('[data-pp-out]');
    const sheetOut = $('[data-pp-sheet-out]');
    const msg = $('[data-pp-msg]');
    const saved = h.store.get('hp.passport', {});
    const st = { px: DIGITAL.includes(saved.px) ? saved.px : 600, layout: saved.layout === 'two' ? 'two' : 'six' };
    let img = null;     // the reader's photo (never stored)
    let crop = null;
    let one = null;     // the 2 x 2 photo: { blob, url }
    let sheet = null;   // the 4 x 6 print: { blob, url }
    let busy = 0;
    let timer;
    const say = (t) => { msg.textContent = t; };
    const kb = (b) => Math.max(1, Math.round(b / 1024)) + ' KB';
    const G = guide();

    // ---- the crop view: the photo under the square frame, and the guide over it ----
    const paint = () => {
        if (!img || !crop) return;
        const css = view.clientWidth || 320;
        const n = Math.round(css * Math.min(2, window.devicePixelRatio || 1));
        if (view.width !== n) { view.width = n; view.height = n; }
        const g = view.getContext('2d');
        g.fillStyle = '#FFFFFF'; g.fillRect(0, 0, n, n);
        const r = drawRect(crop, img.width, img.height, n);
        g.imageSmoothingQuality = 'high';
        if (r.sw > 0 && r.sh > 0) g.drawImage(img, r.sx, r.sy, r.sw, r.sh, r.dx, r.dy, r.dw, r.dh);
        const lw = Math.max(2, n / 200);
        // the eye band, at both edges, and a faint centre line
        g.fillStyle = 'rgba(221,241,250,0.55)';
        g.fillRect(0, G.eyeTop * n, n * 0.12, (G.eyeBottom - G.eyeTop) * n);
        g.fillRect(n * 0.88, G.eyeTop * n, n * 0.12, (G.eyeBottom - G.eyeTop) * n);
        g.strokeStyle = NAVY; g.lineWidth = lw / 1.5;
        for (const y of [G.eyeTop, G.eyeBottom]) {
            g.beginPath(); g.moveTo(0, y * n); g.lineTo(n * 0.12, y * n); g.moveTo(n * 0.88, y * n); g.lineTo(n, y * n); g.stroke();
        }
        g.setLineDash([n / 60, n / 80]);
        g.strokeStyle = 'rgba(19,33,44,0.35)'; g.lineWidth = 1;
        g.beginPath(); g.moveTo(n / 2, 0); g.lineTo(n / 2, n); g.stroke();
        // the smallest head (dashed sky) and the largest (solid red)
        const oval = (o, colour, dash) => {
            g.setLineDash(dash); g.strokeStyle = colour; g.lineWidth = lw;
            g.beginPath(); g.ellipse(G.cx * n, o.cy * n, o.rx * n, o.ry * n, 0, 0, Math.PI * 2); g.stroke();
        };
        oval(G.small, SKY_DEEP, [n / 50, n / 70]);
        oval(G.large, RED, []);
        g.setLineDash([]);
    };

    // ---- the outputs, drawn on white ----
    const square = (size) => {
        const c = document.createElement('canvas');
        c.width = size; c.height = size;
        const g = c.getContext('2d');
        g.fillStyle = '#FFFFFF'; g.fillRect(0, 0, size, size);
        g.imageSmoothingEnabled = true; g.imageSmoothingQuality = 'high';
        const r = drawRect(crop, img.width, img.height, size);
        if (r.sw > 0 && r.sh > 0) g.drawImage(img, r.sx, r.sy, r.sw, r.sh, r.dx, r.dy, r.dw, r.dh);
        return c;
    };
    const jpeg = (c) => new Promise((ok) => c.toBlob(ok, 'image/jpeg', 0.95));
    // the page's Content-Security-Policy allows data: pictures, not blob: ones, so the previews are data URLs (still local)
    const dataUrl = (blob) => new Promise((ok, no) => { const r = new FileReader(); r.onload = () => ok(r.result); r.onerror = no; r.readAsDataURL(blob); });
    const keep = async (blob) => ({ blob, url: await dataUrl(blob) });

    const drawSheet = (photo) => {
        const L = sheet4x6(st.layout);
        const c = document.createElement('canvas');
        c.width = L.w; c.height = L.h;
        const g = c.getContext('2d');
        g.fillStyle = '#FFFFFF'; g.fillRect(0, 0, L.w, L.h);
        for (const cell of L.cells) g.drawImage(photo, cell.x, cell.y, cell.s, cell.s);
        g.strokeStyle = '#9AA3A9'; g.lineWidth = 2;
        if (st.layout === 'six') {
            // cut lines on the joins (a hairline: 1/300 inch on each photo)
            g.beginPath();
            for (const x of [L.s, 2 * L.s]) { g.moveTo(x, 0); g.lineTo(x, L.h); }
            g.moveTo(0, L.s); g.lineTo(L.w, L.s);
            g.stroke();
        } else {
            // crop marks (3 mm long, set 1 mm off each corner) instead of a dashed box
            const mm = 300 / 25.4; const len = Math.round(3 * mm); const off = Math.round(mm);
            g.strokeStyle = NAVY; g.lineWidth = 2;
            g.beginPath();
            for (const c of L.cells) {
                for (const [x, sx] of [[c.x, -1], [c.x + c.s, 1]]) {
                    for (const [y, sy] of [[c.y, -1], [c.y + c.s, 1]]) {
                        g.moveTo(x, y + sy * off); g.lineTo(x, y + sy * (off + len));
                        g.moveTo(x + sx * off, y); g.lineTo(x + sx * (off + len), y);
                    }
                }
            }
            g.stroke();
            g.fillStyle = INK2; g.font = `30px ${FONT}`; g.textAlign = 'center';
            g.fillText('Cut along the crop marks. Each photo is 2 x 2 inches.', L.w / 2, L.h - 110);
            g.font = `21px ${FONT}`;
            g.fillText('hatpakha.com', L.w / 2, L.h - 50);
        }
        return c;
    };

    const render = async () => {
        if (!img || !crop) return;
        const job = ++busy;
        const c = square(st.px);
        const b1 = await jpeg(c);
        const print = st.px === 600 ? c : square(600);
        const b2 = await jpeg(drawSheet(print));
        if (job !== busy || !b1 || !b2) return;   // the reader moved on while this was saving
        const [k1, k2] = await Promise.all([keep(b1), keep(b2)]);
        if (job !== busy) return;
        one = k1;
        sheet = k2;
        out.src = one.url;
        sheetOut.src = sheet.url;
        $('[data-pp-info]').textContent = `2 x 2 in · ${st.px} x ${st.px} pixels, JPEG, ${kb(b1.size)}`;
        $('[data-pp-result]').hidden = false;
        $('[data-pp-wait]').hidden = true;
        $('[data-pp-main-label]').textContent = 'Save the 4 x 6 print';
        $('[data-pp-mini]').textContent = st.layout === 'six' ? '6 photos' : '2 photos';
        $('[data-pp-mini-sub]').textContent = 'on a 4 x 6 print';
    };
    const update = () => { paint(); slider.value = String(wToSlider(crop.w, img.width, img.height)); clearTimeout(timer); timer = setTimeout(render, 250); };

    // ---- opening the photo, turned the way it was taken ----
    const decode = async (f) => {
        if (typeof createImageBitmap === 'function') {
            try { return await createImageBitmap(f, { imageOrientation: 'from-image' }); } catch (e) { /* older browsers: no options */ }
            try { return await createImageBitmap(f); } catch (e) { /* fall back to an <img>, which also follows the camera's turn */ }
        }
        const i = new Image();
        i.src = await dataUrl(f);
        await i.decode();
        return i;
    };
    // the photo, a little smaller when it is huge (a 48 MP phone photo is far more than a 2 x 2 inch print needs)
    const shrink = (src, turn = false) => {
        const k = Math.min(1, 3200 / Math.max(src.width, src.height));
        const w = Math.round(src.width * k); const hh = Math.round(src.height * k);
        if (k === 1 && !turn) return src;
        const c = document.createElement('canvas');
        c.width = turn ? hh : w; c.height = turn ? w : hh;
        const g = c.getContext('2d');
        if (turn) { g.translate(hh, 0); g.rotate(Math.PI / 2); }
        g.drawImage(src, 0, 0, w, hh);
        return c;
    };
    const start = () => {
        const c = coverCrop(img.width, img.height);
        crop = clampCrop(img.height > img.width ? { ...c, y: Math.max(0, (img.height - c.w) * 0.25) } : c, img.width, img.height);   // a portrait: faces are usually in the upper part
        $('[data-pp-crop]').hidden = false;
        update();
    };
    // Save and Print on Letter paper wait for a photo (a reason is shown next to them); the main button opens the picker
    const needs = (have) => {
        root.querySelectorAll('[data-pp-needs]').forEach((b) => { b.disabled = !have; });
        root.querySelectorAll('[data-pp-need]').forEach((x) => { x.hidden = have; });
    };
    needs(false);
    const open = async (f) => {
        if (!f) return;
        if (f.type && !f.type.startsWith('image/')) { say('That file is not a photo. Choose a JPG or PNG photo.'); return; }
        say('Opening your photo…');
        try {
            img = shrink(await decode(f));
        } catch (e) {
            img = null;
            say('This photo could not be opened. Try a JPG or PNG. On an iPhone, a HEIC photo opens in most browsers; if not, take a screenshot of it and choose that.');
            return;
        }
        $('[data-pp-empty]').hidden = true;
        needs(true);
        start();
        say('Now drag and zoom until your face fits the guide. Your photo stays on your device.');
        view.focus({ preventScroll: true });
    };
    root.querySelectorAll('[data-pp-file]').forEach((inp) => inp.addEventListener('change', async () => { await open(inp.files[0]); inp.value = ''; }));

    // ---- drag (mouse, finger, pen), pinch, wheel, keys, slider ----
    const pts = new Map();
    let pinch = 0;
    const perPx = () => crop.w / (view.clientWidth || 1);
    view.addEventListener('pointerdown', (e) => {
        if (!img) return;
        view.setPointerCapture(e.pointerId);
        pts.set(e.pointerId, [e.clientX, e.clientY]);
        view.style.cursor = 'grabbing';
        if (pts.size === 2) { const [a, b] = [...pts.values()]; pinch = Math.hypot(a[0] - b[0], a[1] - b[1]); }
    });
    view.addEventListener('pointermove', (e) => {
        if (!img || !pts.has(e.pointerId)) return;
        const [x0, y0] = pts.get(e.pointerId);
        pts.set(e.pointerId, [e.clientX, e.clientY]);
        if (pts.size === 2) {
            const [a, b] = [...pts.values()];
            const d = Math.hypot(a[0] - b[0], a[1] - b[1]);
            const box = view.getBoundingClientRect();
            if (pinch) crop = zoomCrop(crop, d / pinch, img.width, img.height, ((a[0] + b[0]) / 2 - box.left) / box.width, ((a[1] + b[1]) / 2 - box.top) / box.height);
            pinch = d;
        } else {
            crop = moveCrop(crop, -(e.clientX - x0) * perPx(), -(e.clientY - y0) * perPx(), img.width, img.height);
        }
        update();
    });
    const up = (e) => { pts.delete(e.pointerId); pinch = 0; view.style.cursor = ''; };
    view.addEventListener('pointerup', up);
    view.addEventListener('pointercancel', up);
    view.addEventListener('wheel', (e) => {
        if (!img) return;
        e.preventDefault();
        const box = view.getBoundingClientRect();
        crop = zoomCrop(crop, e.deltaY < 0 ? 1.08 : 1 / 1.08, img.width, img.height, (e.clientX - box.left) / box.width, (e.clientY - box.top) / box.height);
        update();
    }, { passive: false });
    const zoom = (how) => {
        if (!img) return;
        if (how === 'in') crop = zoomCrop(crop, 1.1, img.width, img.height);
        else if (how === 'out') crop = zoomCrop(crop, 1 / 1.1, img.width, img.height);
        else { start(); return; }
        update();
    };
    root.querySelectorAll('[data-pp-zoom]').forEach((b) => b.addEventListener('click', () => zoom(b.dataset.ppZoom)));
    slider.addEventListener('input', () => {
        if (!img) return;
        crop = zoomCrop(crop, crop.w / sliderToW(Number(slider.value), img.width, img.height), img.width, img.height);
        paint(); clearTimeout(timer); timer = setTimeout(render, 250);
    });
    view.addEventListener('keydown', (e) => {
        if (!img) return;
        const step = crop.w * (e.shiftKey ? 0.1 : 0.02);
        const moves = { ArrowLeft: [-step, 0], ArrowRight: [step, 0], ArrowUp: [0, -step], ArrowDown: [0, step] };
        if (moves[e.key]) { crop = moveCrop(crop, ...moves[e.key], img.width, img.height); update(); }
        else if (e.key === '+' || e.key === '=') zoom('in');
        else if (e.key === '-' || e.key === '_') zoom('out');
        else return;
        e.preventDefault();
    });
    $('[data-pp-rotate]').addEventListener('click', () => {
        if (!img) return;
        img = shrink(img, true);
        start();
        say('Turned a quarter turn to the right.');
    });
    addEventListener('resize', paint);

    // ---- choices ----
    for (const [name, key, cast] of [['pp-px', 'px', Number], ['pp-layout', 'layout', String]]) {
        root.querySelectorAll(`input[name="${name}"]`).forEach((r) => {
            r.checked = r.value === String(st[key]);
            r.addEventListener('change', () => { if (r.checked) { st[key] = cast(r.value); h.store.set('hp.passport', st); render(); } });
        });
    }

    // ---- save, print ----
    const ready = async () => { clearTimeout(timer); await render(); return one && sheet; };
    const pick = () => root.querySelector('[data-pp-file]').click();
    root.querySelectorAll('[data-pp-save]').forEach((b) => b.addEventListener('click', async () => {
        if (!img) { pick(); return; }
        if (!(await ready())) return;
        const name = fileName('2x2', st.px, st.px);
        h.download(one.blob, name);
        say(`Saved: ${name} (${kb(one.blob.size)}).`);
    }));
    $('[data-pp-sheet]').addEventListener('click', async () => {
        if (!img) { pick(); return; }
        if (!(await ready())) return;
        const name = fileName('4x6-print', 1800, 1200);
        h.download(sheet.blob, name);
        say(`Saved: ${name}. Order it as a regular 4 x 6 photo print, then cut along the lines.`);
    });

    // the Letter sheet: six photos at exactly 2 x 2 inches with crop marks, and a 1 inch line to check the printer's scale
    const letter = () => {
        const el = (tag, cls, text) => { const e = document.createElement(tag); if (cls) e.className = cls; if (text) e.textContent = text; return e; };
        const page = el('div', 'pp-letter');
        if (!one) {
            // printed from the browser's menu before a photo was chosen: say so plainly, in type that can be read
            const head = el('div', 'pp-l-head');
            head.append(el('b', '', 'US passport photos'), el('span', 'pp-l-sub', '2 x 2 inches (51 x 51 mm) each'));
            const box = el('div', 'pp-l-none');
            box.append(el('b', '', 'No photo chosen yet'),
                el('p', '', 'Open hatpakha.com/passport-photo-2x2/, choose or take a photo, line up your face with the guide, then press “Print on Letter paper”. Six 2 x 2 inch photos print on this sheet, with crop marks to cut by.'));
            page.append(head, box, el('div', 'pp-l-credit', 'hatpakha.com'));
            return page;
        }
        const head = el('div', 'pp-l-head');
        head.append(el('b', '', 'US passport photos'), el('span', 'pp-l-sub', '2 x 2 inches (51 x 51 mm) each. Cut along the crop marks.'));
        const grid = el('div', 'pp-l-grid');
        for (let i = 0; i < 6; i++) {
            const cell = el('div', 'pp-l-cell');
            const im = el('img');
            im.src = one.url;
            im.alt = '';
            cell.append(im);
            for (const k of ['tl', 'tr', 'bl', 'br']) cell.append(el('i', 'pp-l-mark is-' + k));
            grid.append(cell);
        }
        const check = el('div', 'pp-l-check');
        check.append(el('span', 'pp-l-inch'), el('span', '', 'This line should measure exactly 1 inch. If it does not, print again at 100% (Actual size).'));
        page.append(head, grid, check, el('p', 'pp-l-sub', 'Use photo paper. The U.S. Department of State decides whether a photo is accepted.'), el('div', 'pp-l-credit', 'hatpakha.com'));
        return page;
    };
    h.printOnly(letter, () => 'letter');
    root.querySelectorAll('[data-pp-letter]').forEach((b) => b.addEventListener('click', async () => {
        if (!img) { pick(); return; }
        if (!(await ready())) return;
        try { const i = new Image(); i.src = one.url; await i.decode(); } catch (e) { /* printed anyway */ }
        await h.fontsReady();
        window.print();
    }));

    $('[data-pp-again]').addEventListener('click', () => {
        img = null; crop = null; busy++;
        one = null; sheet = null;
        needs(false);
        $('[data-pp-crop]').hidden = true; $('[data-pp-result]').hidden = true; $('[data-pp-empty]').hidden = false; $('[data-pp-wait]').hidden = false;
        $('[data-pp-main-label]').textContent = 'Choose a photo';
        $('[data-pp-mini]').textContent = '2 x 2 in'; $('[data-pp-mini-sub]').textContent = 'No photo yet';
        out.removeAttribute('src'); sheetOut.removeAttribute('src');
        say('The photo has been removed from this page. Choose another one.');
        root.querySelector('[data-pp-file]').focus();
    });
}
