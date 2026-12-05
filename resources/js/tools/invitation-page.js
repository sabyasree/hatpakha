// D380 নিমন্ত্রণপত্র: the page. The card is drawn on a canvas with the site's own Bengali fonts, in the logo palette,
// frame and ornaments drawn as paths (no images). Nothing is sent; the draft stays in this browser (h.store).
import { OCCASIONS, fitFont, parts, switchOccasion } from './invitation.js';

const SIZES = { card: [1080, 1528], square: [1080, 1080] };
const FONT = { hand: "'Galada', 'Anek Bangla', cursive", serif: "'Noto Serif Bengali', serif", sans: "'Anek Bangla', sans-serif" };
// logo palette only (docs/DESIGN.md); light text only on red or navy
const DESIGNS = {
    kagoj: { bg: '#FFFBF4', frame: '#CB1B32', frame2: '#E39A6A', orn: '#CB1B32', orn2: '#EFC08D', heading: '#CB1B32', names: '#13212C', text: '#13212C', soft: '#4D5A63', rule: '#E39A6A' },
    lal: { bg: '#CB1B32', frame: '#FBEBD8', frame2: '#EFC08D', orn: '#FBEBD8', orn2: '#EFC08D', heading: '#FFFFFF', names: '#FFFFFF', text: '#FFFFFF', soft: '#FBEBD8', rule: '#EFC08D' },
    raat: { bg: '#13212C', frame: '#EFC08D', frame2: '#E39A6A', orn: '#EFC08D', orn2: '#F08D90', heading: '#EFC08D', names: '#FFFBF4', text: '#FFFBF4', soft: '#FBEBD8', rule: '#E39A6A' },
    akash: { bg: '#DDF1FA', frame: '#1A86C2', frame2: '#7CCBEE', orn: '#1A86C2', orn2: '#F08D90', heading: '#CB1B32', names: '#12304A', text: '#13212C', soft: '#4D5A63', rule: '#2DAAE2' },
};
// each part of the card: font, weight, size at full scale, line height, colour key, space after, at most lines, a small label
const STYLE = {
    heading: { f: 'hand', w: '', s: 124, lh: 1.35, c: 'heading', gap: 26, max: 2 },
    names: { f: 'serif', w: '700 ', s: 78, lh: 1.4, c: 'names', gap: 18, max: 3, divider: true },
    text: { f: 'serif', w: '', s: 42, lh: 1.65, c: 'text', gap: 40 },
    date: { f: 'sans', w: '700 ', s: 52, lh: 1.35, c: 'names', gap: 6, max: 2 },
    time: { f: 'sans', w: '600 ', s: 42, lh: 1.4, c: 'text', gap: 36, max: 2 },
    venue: { f: 'serif', w: '', s: 40, lh: 1.55, c: 'text', gap: 36, label: 'স্থান' },
    from: { f: 'serif', w: '', s: 38, lh: 1.55, c: 'text', gap: 22, label: 'নিবেদক' },
    phone: { f: 'sans', w: '600 ', s: 34, lh: 1.4, c: 'soft', gap: 0, max: 2 },
};

export function init(root, h) {
    const $ = (s) => root.querySelector(s);
    const canvas = $('[data-inv-canvas]');
    const msg = $('[data-inv-msg]');
    const saved = h.store.get('hp.invite', {});
    const st = { occasion: 'biye', design: 'kagoj', size: 'card', paper: 'a5', ...saved };
    if (!OCCASIONS[st.occasion]) st.occasion = 'biye';
    if (!DESIGNS[st.design]) st.design = 'kagoj';
    if (!SIZES[st.size]) st.size = 'card';
    let fields = { names: '', date: '', time: '', venue: '', from: '', phone: '', heading: OCCASIONS[st.occasion].heading, text: OCCASIONS[st.occasion].text, ...(saved.fields || {}) };
    let timer;
    const inputs = [...root.querySelectorAll('[data-inv-field]')];

    const save = () => h.store.set('hp.invite', { ...st, fields });
    const fill = () => { for (const i of inputs) i.value = fields[i.dataset.invField] ?? ''; };
    const press = (attr, v) => root.querySelectorAll(`[data-inv-${attr}]`).forEach((b) => b.setAttribute('aria-pressed', String(b.getAttribute(`data-inv-${attr}`) === v)));
    const labels = () => {
        const o = OCCASIONS[st.occasion];
        $('[data-inv-names-label]').textContent = o.names;
        $('#inv-names').placeholder = o.namesHint;
    };

    // ---- ornaments, as canvas paths ----
    const petal = (g, x, y, len, wid, angle, color) => {
        g.save(); g.translate(x, y); g.rotate(angle);
        g.beginPath(); g.moveTo(0, 0);
        g.quadraticCurveTo(len * 0.5, -wid, len, 0);
        g.quadraticCurveTo(len * 0.5, wid, 0, 0);
        g.fillStyle = color; g.fill(); g.restore();
    };
    // a corner: a quarter fan of petals from the corner inwards (the site's fan motif), a dot at its heart
    const corner = (g, x, y, sx, sy, r, d) => {
        for (let i = 0; i < 5; i++) {
            const a = (Math.PI / 2) * (i / 4);
            const angle = Math.atan2(Math.sin(a) * sy, Math.cos(a) * sx);
            petal(g, x, y, r, r * 0.2, angle, i % 2 ? d.orn2 : d.orn);
        }
        g.beginPath(); g.arc(x, y, r * 0.16, 0, Math.PI * 2); g.fillStyle = d.frame; g.fill();
        g.beginPath(); g.arc(x, y, r * 0.07, 0, Math.PI * 2); g.fillStyle = d.bg; g.fill();
    };
    const frame = (g, W, H, d) => {
        g.fillStyle = d.bg; g.fillRect(0, 0, W, H);
        const m = 34;
        g.strokeStyle = d.frame; g.lineWidth = 10; g.strokeRect(m, m, W - 2 * m, H - 2 * m);
        const n = m + 30;
        g.strokeStyle = d.frame2; g.lineWidth = 3; g.strokeRect(n, n, W - 2 * n, H - 2 * n);
        // a row of alpana dots in the band between the two lines
        const mid = m + 15; g.fillStyle = d.orn2;
        const dots = (len, at) => { const k = Math.floor((len - 2 * 90) / 34); const step = (len - 2 * 90) / k; for (let i = 0; i <= k; i++) at(90 + i * step); };
        dots(W, (x) => { for (const y of [mid, H - mid]) { g.beginPath(); g.arc(x, y, 4.5, 0, Math.PI * 2); g.fill(); } });
        dots(H, (y) => { for (const x of [mid, W - mid]) { g.beginPath(); g.arc(x, y, 4.5, 0, Math.PI * 2); g.fill(); } });
        const r = Math.round(Math.min(W, H) * 0.12);
        corner(g, n, n, 1, 1, r, d); corner(g, W - n, n, -1, 1, r, d);
        corner(g, n, H - n, 1, -1, r, d); corner(g, W - n, H - n, -1, -1, r, d);
        return n;
    };
    const divider = (g, cx, y, d, k) => {
        const w = 150 * k; const s = 11 * k;
        g.strokeStyle = d.rule; g.lineWidth = Math.max(2, 3 * k);
        g.beginPath(); g.moveTo(cx - w, y); g.lineTo(cx - s * 2, y); g.moveTo(cx + s * 2, y); g.lineTo(cx + w, y); g.stroke();
        g.save(); g.translate(cx, y); g.rotate(Math.PI / 4); g.fillStyle = d.orn; g.fillRect(-s, -s, 2 * s, 2 * s); g.restore();
    };

    // ---- the card ----
    const measureAt = (g, st0) => (size) => { g.font = `${st0.w}${size}px ${FONT[st0.f]}`; return (t) => g.measureText(t).width; };
    const layout = (g, list, boxW, boxH, k) => {
        let total = 0; let fits = true;
        const out = list.map(([key, value], i) => {
            const s = STYLE[key];
            const size = s.s * k;
            const f = fitFont(value, { width: boxW, start: size, min: size * 0.55, lineHeight: s.lh, maxLines: s.max ?? Infinity, measureAt: measureAt(g, s) });
            fits &&= f.fits;
            const label = s.label ? 30 * k : 0;
            const dividerH = s.divider && i < list.length - 1 ? 46 * k : 0;
            const gap = i < list.length - 1 ? s.gap * k : 0;
            const height = label * 1.5 + f.lines.length * f.size * s.lh + dividerH + gap;
            total += height;
            return { key, s, f, label, dividerH, height };
        });
        return { out, total, fits };
    };
    const draw = async () => {
        const [W, H] = SIZES[st.size];
        if (canvas.width !== W || canvas.height !== H) { canvas.width = W; canvas.height = H; }
        const g = canvas.getContext('2d');
        const list = parts(fields);
        try {
            const all = list.map(([, v]) => v).join(' ') || 'ক';
            await Promise.all([
                document.fonts.load(`124px ${FONT.hand}`, fields.heading || 'ক'),
                document.fonts.load(`700 60px ${FONT.serif}`, all), document.fonts.load(`400 60px ${FONT.serif}`, all),
                document.fonts.load(`700 40px ${FONT.sans}`, all),
            ]);
        } catch (e) { /* system font */ }
        const d = DESIGNS[st.design];
        const n = frame(g, W, H, d);
        const pad = Math.round(Math.min(W, H) * 0.12);
        const boxW = W - 2 * n - 2 * Math.round(pad * 0.55);
        const top = n + pad; const boxH = H - 2 * top;
        let k = st.size === 'square' ? 0.8 : 1;
        let L = layout(g, list, boxW, boxH, k);
        while (L.total > boxH && k > 0.35) { k *= 0.94; L = layout(g, list, boxW, boxH, k); }
        let y = top + Math.max(0, (boxH - L.total) / 2);
        g.textAlign = 'center'; g.textBaseline = 'middle';
        for (const b of L.out) {
            if (b.label) {
                g.font = `700 ${b.label}px ${FONT.sans}`; g.fillStyle = d.soft;
                g.fillText(b.s.label, W / 2, y + b.label * 0.75); y += b.label * 1.5;
            }
            g.font = `${b.s.w}${b.f.size}px ${FONT[b.s.f]}`; g.fillStyle = d[b.s.c];
            const lh = b.f.size * b.s.lh;
            for (const line of b.f.lines) { g.fillText(line, W / 2, y + lh / 2); y += lh; }
            if (b.dividerH) { divider(g, W / 2, y + b.dividerH / 2, d, k); y += b.dividerH; }
            y += b.height - (b.label * 1.5 + b.f.lines.length * lh + b.dividerH);
        }
        g.textAlign = 'left'; g.textBaseline = 'alphabetic';
        canvas.setAttribute('aria-label', 'আপনার নিমন্ত্রণপত্র: ' + list.map(([, v]) => v).join(', '));
        return L.fits && L.total <= boxH;
    };
    const redraw = () => { clearTimeout(timer); timer = setTimeout(async () => { const fits = await draw(); save(); if (!fits) msg.textContent = 'লেখা অনেক বেশি: কার্ডে ধরছে না বা অক্ষর খুব ছোট হয়ে যাচ্ছে। কথা একটু ছোট করুন।'; }, 120); };

    // ---- inputs ----
    fill(); labels();
    press('occasion', st.occasion); press('design', st.design); press('size', st.size); press('paper', st.paper);
    for (const i of inputs) i.addEventListener('input', () => { fields[i.dataset.invField] = i.value; redraw(); });
    root.querySelectorAll('[data-inv-occasion]').forEach((b) => b.addEventListener('click', () => {
        const to = b.dataset.invOccasion;
        fields = switchOccasion(fields, st.occasion, to);
        st.occasion = to;
        press('occasion', to); labels(); fill(); redraw();
        msg.textContent = `${OCCASIONS[to].label}: শিরোনাম আর আমন্ত্রণের কথা বসানো হয়েছে (আপনার নিজের লেখা থাকলে সেটাই আছে)। দরকারমতো বদলে নিন।`;
    }));
    for (const [attr, key] of [['design', 'design'], ['size', 'size'], ['paper', 'paper']]) {
        root.querySelectorAll(`[data-inv-${attr}]`).forEach((b) => b.addEventListener('click', () => { st[key] = b.getAttribute(`data-inv-${attr}`); press(attr, st[key]); redraw(); }));
    }
    $('[data-inv-reset]').addEventListener('click', () => {
        const o = OCCASIONS[st.occasion];
        fields = { names: '', date: '', time: '', venue: '', from: '', phone: '', heading: o.heading, text: o.text };
        fill(); redraw();
        msg.textContent = 'সব মুছে দেওয়া হয়েছে। নতুন করে লিখুন।';
    });

    // ---- share, save, print ----
    const fileName = () => `invitation-card-${st.size === 'square' ? '1080x1080' : '1080x1528'}.png`;
    $('[data-inv-share]').addEventListener('click', async () => { await draw(); h.shareCanvas(canvas, fileName(), '', msg); });
    $('[data-inv-save]').addEventListener('click', async () => {
        await draw();
        canvas.toBlob((b) => { if (b) { h.download(b, fileName()); msg.textContent = 'ছবিটি নামানো হয়েছে। WhatsApp-এ পাঠান বা দোকানে ছাপাতে দিন।'; } }, 'image/png');
    });
    // a printed <canvas> copy is blank, so the print shows a picture of it; A5 sets its own page (after printOnly's own style)
    h.printOnly(() => {
        const box = document.createElement('div');
        const img = document.createElement('img');
        img.src = canvas.toDataURL('image/png');
        img.alt = 'নিমন্ত্রণপত্র';
        img.style.cssText = `display:block;margin:0 auto;height:auto;width:${st.paper === 'a5' ? (st.size === 'square' ? 128 : 130) : 180}mm;`;
        box.append(img);
        return box;
    }, () => 'a4');
    const page = document.createElement('style');
    document.head.append(page);
    addEventListener('beforeprint', () => { page.textContent = st.paper === 'a5' ? '@page { size: A5; margin: 8mm; }' : ''; });
    $('[data-inv-print]').addEventListener('click', async () => {
        await draw();
        const warm = new Image(); warm.src = canvas.toDataURL('image/png');
        try { await warm.decode(); } catch (e) { /* print anyway */ }
        msg.textContent = st.paper === 'a5' ? 'ছাপার সময় কাগজ A5 বেছে নিন (না থাকলে A4-এ ছাপুন, পরে কেটে নিন)।' : 'A4 কাগজে ছাপা হবে।';
        print();
    });

    document.fonts.ready.then(draw);
    draw();
}
