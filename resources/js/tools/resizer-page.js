// D380 ছবি ও স্বাক্ষর রিসাইজ: the page. The photo is read into this tab only (an ImageBitmap), cropped under a fixed
// frame, drawn at exactly the asked size on white and saved as JPEG at the best quality under the limit. Nothing is sent.
import { PRESETS, customSize, maxBytes, minBytes, kb, fitCrop, containCrop, zoomCrop, moveCrop, drawRect, levels, whiten, histogram, findQuality, fileName } from './resize.js';

export function init(root, h) {
    const $ = (s) => root.querySelector(s);
    const msg = $('[data-rs-msg]');
    const view = $('[data-rs-view]');
    const out = $('[data-rs-out]');
    const info = $('[data-rs-info]');
    const cropBox = $('[data-rs-crop]');
    const result = $('[data-rs-result]');
    const custom = $('[data-rs-custom]');
    const whitenBox = $('[data-rs-whiten]');
    const st = { preset: 'photo', whiten: true, ...h.store.get('hp.resizer', {}) };
    const own = { w: '300', h: '300', maxKB: '100', minKB: '', ...h.store.get('hp.resizer.own', {}) };
    let img = null;      // the reader's photo (never stored)
    let crop = null;
    let blob = null;
    let size = PRESETS.photo;
    let busy = 0;
    let timer;
    const bnKB = (bytes) => h.bn(kb(bytes)) + ' KB';
    const say = (t) => { msg.textContent = t; };
    const px = (w, hh) => `${String(w).replace(/\d/g, (d) => '০১২৩৪৫৬৭৮৯'[d])}×${String(hh).replace(/\d/g, (d) => '০১২৩৪৫৬৭৮৯'[d])}`;   // no thousands comma in sizes

    const sizeNow = () => {
        if (st.preset !== 'custom') return PRESETS[st.preset];
        return customSize({ w: $('[data-rs-w]').value, h: $('[data-rs-h]').value, maxKB: $('[data-rs-max]').value, minKB: $('[data-rs-min]').value.trim() });
    };

    // ---- the crop view: the photo under a frame of the output's shape ----
    const paintView = () => {
        if (!img || !crop) return;
        const cssW = view.clientWidth || 320;
        const cssH = Math.max(40, Math.round(cssW * size.h / size.w));
        const dpr = Math.min(2, window.devicePixelRatio || 1);
        view.style.height = cssH + 'px';
        if (view.width !== Math.round(cssW * dpr)) view.width = Math.round(cssW * dpr);
        if (view.height !== Math.round(cssH * dpr)) view.height = Math.round(cssH * dpr);
        const g = view.getContext('2d');
        g.fillStyle = '#FFFFFF'; g.fillRect(0, 0, view.width, view.height);
        const r = drawRect(crop, img.width, img.height, view.width, view.height);
        g.imageSmoothingQuality = 'high';
        if (r.sw > 0 && r.sh > 0) g.drawImage(img, r.sx, r.sy, r.sw, r.sh, r.dx, r.dy, r.dw, r.dh);
        // thirds, faintly, to help place a face
        if (st.preset === 'photo') {
            g.strokeStyle = 'rgba(19,33,44,0.25)'; g.lineWidth = 1;
            for (const f of [1 / 3, 2 / 3]) {
                g.beginPath(); g.moveTo(view.width * f, 0); g.lineTo(view.width * f, view.height); g.stroke();
                g.beginPath(); g.moveTo(0, view.height * f); g.lineTo(view.width, view.height * f); g.stroke();
            }
        }
    };

    // ---- the output: exactly W×H, white behind, JPEG under the limit ----
    const render = async () => {
        if (!img || !crop) return;
        const s = size;
        const job = ++busy;
        const c = document.createElement('canvas');
        c.width = s.w; c.height = s.h;
        const g = c.getContext('2d');
        g.fillStyle = '#FFFFFF'; g.fillRect(0, 0, s.w, s.h);
        g.imageSmoothingEnabled = true; g.imageSmoothingQuality = 'high';
        const r = drawRect(crop, img.width, img.height, s.w, s.h);
        if (r.sw > 0 && r.sh > 0) g.drawImage(img, r.sx, r.sy, r.sw, r.sh, r.dx, r.dy, r.dw, r.dh);
        if (st.preset === 'sign' && st.whiten) {
            const d = g.getImageData(0, 0, s.w, s.h);
            whiten(d.data, levels(histogram(d.data)));
            g.putImageData(d, 0, 0);
        }
        const blobs = new Map();
        const encode = (q) => new Promise((ok) => c.toBlob((b) => { blobs.set(q, b); ok(b ? b.size : Infinity); }, 'image/jpeg', q));
        const best = await findQuality(encode, maxBytes(s.maxKB));
        if (job !== busy) return;   // the reader moved on while this was saving
        blob = blobs.get(best.q);
        const url = await new Promise((ok) => { const fr = new FileReader(); fr.onload = () => ok(fr.result); fr.readAsDataURL(blob); });
        if (job !== busy) return;
        out.src = url;
        out.width = s.w; out.height = s.h;
        out.style.width = Math.min(s.w, 300) + 'px';
        out.alt = `তৈরি ছবি, ${px(s.w, s.h)} পিক্সেল`;
        info.textContent = `${px(s.w, s.h)} পিক্সেল · ${bnKB(blob.size)}`;
        result.hidden = false;
        $('[data-rs-save]').disabled = !best.ok;
        if (!best.ok) {
            say(`সবচেয়ে কম মানেও ছবিটা ${bnKB(blob.size)} হচ্ছে, ${h.bn(s.maxKB)} KB-র মধ্যে আনা গেল না। আরও কাছে টেনে (জুম করে) বা সাদামাটা পেছনের ছবি দিয়ে দেখুন।`);
        } else if (s.minKB && blob.size < minBytes(s.minKB)) {
            say(`ছবিটা ${bnKB(blob.size)}: সবচেয়ে ভালো মানেও আপনার দেওয়া সবচেয়ে কম ${h.bn(s.minKB)} KB-র চেয়ে ছোট। এই মাপের সাদামাটা ছবিতে এমন হতে পারে; বিজ্ঞপ্তিতে এমন শর্ত সত্যিই আছে কি না দেখে নিন।`);
        } else {
            say(`তৈরি: ${px(s.w, s.h)} পিক্সেল, ${bnKB(blob.size)} (সীমা ${h.bn(s.maxKB)} KB)। ছবি আপনার যন্ত্রেই আছে, কোথাও পাঠানো হয়নি।`);
        }
    };
    const update = () => { paintView(); clearTimeout(timer); timer = setTimeout(render, 200); };

    const startCrop = () => {
        crop = fitCrop(img.width, img.height, size.w / size.h);
        cropBox.hidden = false;
        update();
    };
    const applySize = () => {
        const s = sizeNow();
        if (s.error) { say(s.error); return false; }
        size = s;
        if (img) startCrop();
        return true;
    };

    const press = () => root.querySelectorAll('[data-rs-preset]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.rsPreset === st.preset)));
    const showPreset = () => {
        press();
        custom.hidden = st.preset !== 'custom';
        $('[data-rs-whiten-row]').hidden = st.preset !== 'sign';
        $('[data-rs-pick]').textContent = st.preset === 'sign' ? 'স্বাক্ষরের ছবি বেছে নিন' : 'ছবি বেছে নিন';
        $('[data-rs-tip]').textContent = st.preset === 'sign'
            ? 'সাদা কাগজে কালো বা নীল কালিতে সই করুন, ভালো আলোয় সোজা ওপর থেকে ছবি তুলুন। তারপর ফ্রেমে শুধু সইটুকু রাখুন।'
            : 'পরিষ্কার আলোয়, সাদা বা হালকা রঙের দেওয়ালের সামনে তোলা ছবি সবচেয়ে ভালো হয়।';
    };

    // ---- inputs ----
    $('[data-rs-w]').value = own.w; $('[data-rs-h]').value = own.h; $('[data-rs-max]').value = own.maxKB; $('[data-rs-min]').value = own.minKB;
    whitenBox.checked = st.whiten;
    if (!['photo', 'sign', 'custom'].includes(st.preset)) st.preset = 'photo';
    showPreset();
    applySize();
    root.querySelectorAll('[data-rs-preset]').forEach((b) => b.addEventListener('click', () => {
        st.preset = b.dataset.rsPreset;
        h.store.set('hp.resizer', st);
        showPreset();
        if (applySize() && img) say(st.preset === 'custom' ? 'নিজের মাপ লিখুন; ছবি সঙ্গে সঙ্গে সেই মাপে হবে।' : 'মাপ বদলানো হয়েছে। ফ্রেমে ঠিক অংশটা আছে কি না দেখে নিন।');
    }));
    for (const k of ['w', 'h', 'max', 'min']) {
        $(`[data-rs-${k}]`).addEventListener('input', () => {
            Object.assign(own, { w: $('[data-rs-w]').value, h: $('[data-rs-h]').value, maxKB: $('[data-rs-max]').value, minKB: $('[data-rs-min]').value });
            h.store.set('hp.resizer.own', own);
            clearTimeout(timer);
            timer = setTimeout(() => { if (applySize() && !img) say('মাপ ঠিক আছে। এবার ছবি দিন।'); }, 400);
        });
    }
    whitenBox.addEventListener('change', () => { st.whiten = whitenBox.checked; h.store.set('hp.resizer', st); update(); });

    const open = async (f) => {
        if (!f) return;
        if (!f.type.startsWith('image/')) { say('এটা ছবির ফাইল নয়। JPG বা PNG ছবি দিন।'); return; }
        say('ছবি খোলা হচ্ছে…');
        try {
            img = typeof createImageBitmap === 'function' ? await createImageBitmap(f)
                : await new Promise((ok, no) => { const r = new FileReader(); r.onload = () => { const i = new Image(); i.onload = () => ok(i); i.onerror = no; i.src = r.result; }; r.onerror = no; r.readAsDataURL(f); });
        } catch (e) { img = null; say('ছবিটা খোলা গেল না। অন্য ছবি (JPG বা PNG) দিয়ে দেখুন। iPhone-এর HEIC ছবি হলে আগে স্ক্রিনশট নিয়ে সেটা দিন।'); return; }
        if (!applySize()) return;
        startCrop();
        say('ছবি বসানো হয়েছে। টেনে সরিয়ে বা কাছে এনে ঠিক অংশটা ফ্রেমে রাখুন।');
    };
    root.querySelectorAll('[data-rs-file]').forEach((inp) => inp.addEventListener('change', async () => { await open(inp.files[0]); inp.value = ''; }));

    // ---- drag (mouse, finger, pen), pinch, wheel, keys ----
    const pts = new Map();
    let pinch = 0;
    const perPx = () => (crop.w / (view.clientWidth || 1));
    view.addEventListener('pointerdown', (e) => {
        if (!img) return;
        view.setPointerCapture(e.pointerId);
        pts.set(e.pointerId, [e.clientX, e.clientY]);
        view.style.cursor = 'grabbing';
        if (pts.size === 2) { const [a, b] = [...pts.values()]; pinch = Math.hypot(a[0] - b[0], a[1] - b[1]); }
    });
    view.addEventListener('pointermove', (e) => {
        if (!img || !pts.has(e.pointerId)) return;
        const [px, py] = pts.get(e.pointerId);
        pts.set(e.pointerId, [e.clientX, e.clientY]);
        if (pts.size === 2) {
            const [a, b] = [...pts.values()];
            const d = Math.hypot(a[0] - b[0], a[1] - b[1]);
            if (pinch) crop = zoomCrop(crop, d / pinch, img.width, img.height, size.w / size.h);
            pinch = d;
        } else {
            crop = moveCrop(crop, -(e.clientX - px) * perPx(), -(e.clientY - py) * perPx(), img.width, img.height);
        }
        update();
    });
    const up = (e) => { pts.delete(e.pointerId); pinch = 0; view.style.cursor = ''; };
    view.addEventListener('pointerup', up);
    view.addEventListener('pointercancel', up);
    view.addEventListener('wheel', (e) => {
        if (!img) return;
        e.preventDefault();
        crop = zoomCrop(crop, e.deltaY < 0 ? 1.1 : 1 / 1.1, img.width, img.height, size.w / size.h);
        update();
    }, { passive: false });
    const zoom = (how) => {
        if (!img) return;
        const a = size.w / size.h;
        if (how === 'in') crop = zoomCrop(crop, 1.2, img.width, img.height, a);
        else if (how === 'out') crop = zoomCrop(crop, 1 / 1.2, img.width, img.height, a);
        else if (how === 'fit') crop = containCrop(img.width, img.height, a);
        else crop = fitCrop(img.width, img.height, a);
        update();
    };
    root.querySelectorAll('[data-rs-zoom]').forEach((b) => b.addEventListener('click', () => zoom(b.dataset.rsZoom)));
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
    addEventListener('resize', paintView);

    // ---- save, start again ----
    $('[data-rs-save]').addEventListener('click', () => {
        if (!blob) return;
        h.download(blob, fileName(size.name, size.w, size.h));   // download() reports 'download' itself
        say(`ছবিটি নামানো হয়েছে: ${fileName(size.name, size.w, size.h)} (${bnKB(blob.size)})। এবার আবেদনের ফরমে দিন।`);
    });
    $('[data-rs-again]').addEventListener('click', () => {
        img = null; crop = null; blob = null; busy++;
        cropBox.hidden = true; result.hidden = true; out.removeAttribute('src');
        say('আগের ছবি সরানো হয়েছে। নতুন ছবি দিন।');
        root.querySelector('[data-rs-file]').focus();
    });
}
