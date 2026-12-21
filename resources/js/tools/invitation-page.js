// D380 নিমন্ত্রণপত্র: the page. The card is drawn on a canvas with the site's own Bengali fonts, in the logo palette,
// every design drawn as paths (D387, invitation-designs.js; no images). Nothing is sent; the draft stays in this browser (h.store).
import { OCCASIONS, bnDate, fitFont, parts, switchOccasion, designAfter, OLD_DESIGNS, firstLetter, designOrder, SUGGEST } from './invitation.js';
import DESIGNS, { drawCard } from './invitation-designs.js';
import '../../css/tools/invitation.css';

const SIZES = { card: [1080, 1528], square: [1080, 1080] };
const FONT = { hand: "'Galada', 'Anek Bangla', cursive", serif: "'Noto Serif Bengali', serif", sans: "'Anek Bangla', sans-serif" };

export function init(root, h) {
    const $ = (s) => root.querySelector(s);
    const canvas = $('[data-inv-canvas]');
    const msg = $('[data-inv-msg]');
    const saved = h.store.get('hp.invite', {});
    const st = { occasion: 'biye', design: 'topor', picked: false, size: 'card', paper: 'a5', ...saved };
    if (!OCCASIONS[st.occasion]) st.occasion = 'biye';
    if (OLD_DESIGNS[st.design]) st.design = OLD_DESIGNS[st.design];
    if (!DESIGNS[st.design]) { st.design = designAfter({ picked: false }, st.occasion); st.picked = false; }
    if (!SIZES[st.size]) st.size = 'card';
    let fields = { names: '', date: '', time: '', venue: '', from: '', phone: '', heading: OCCASIONS[st.occasion].heading, text: OCCASIONS[st.occasion].text, ...(saved.fields || {}) };
    let timer;
    const inputs = [...root.querySelectorAll('[data-inv-field]')];

    const save = () => h.store.set('hp.invite', { ...st, fields });
    // the date picker shows the browser's own format (mm/dd/yyyy): the chosen day is repeated under it in Bengali, as the card writes it
    const dateBn = $('[data-inv-date-bn]');
    const sayDate = () => { if (dateBn) dateBn.textContent = bnDate(fields.date || ''); };
    const fill = () => { for (const i of inputs) i.value = fields[i.dataset.invField] ?? ''; sayDate(); };
    // D433: the choices are real radios (design picker, size, paper) and a select (occasion); the script only marks the chosen one
    const press = (attr, v) => {
        if (attr === 'occasion') { $('[data-inv-occasion-select]').value = v; return; }
        const r = root.querySelector(`input[name="inv-${attr}"][value="${v}"]`);
        if (r) r.checked = true;
    };
    const labels = () => {
        const o = OCCASIONS[st.occasion];
        $('[data-inv-names-field] .tl-label').textContent = o.names;
        $('#inv-names').placeholder = o.namesHint;
    };
    // the words on the mat and in the phone's print bar: which design, what size, what paper
    const behind = $('[data-inv-behind]');
    const sayCard = () => {
        const d = `নকশা: ${DESIGNS[st.design].label}`;
        const [W, H] = SIZES[st.size];
        const paper = st.paper === 'a5' ? 'A5' : 'A4';
        $('[data-inv-count]').textContent = d;
        $('[data-inv-count-sub]').textContent = `ছবি ${h.bn(W).replace(/,/g, '')}×${h.bn(H).replace(/,/g, '')} পিক্সেল, WhatsApp-এ পাঠানোর মাপ। ছাপা হবে ${paper} কাগজে।`;
        $('[data-inv-mini]').textContent = d;
        $('[data-inv-mini-sub]').textContent = `${st.size === 'square' ? 'চৌকো' : 'লম্বা'} কার্ড · ${paper}`;
        root.classList.toggle('inv-is-square', st.size === 'square');
        $('[data-inv-sheet]').classList.toggle('is-a5', st.paper === 'a5');
    };

    // ---- the card, and a small picture of it in every design ----
    const thumbs = [...root.querySelectorAll('[data-inv-thumb]')];
    const loadFonts = async (list) => {
        try {
            const all = list.map(([, v]) => v).join(' ') || 'ক';
            await Promise.all([
                document.fonts.load(`124px ${FONT.hand}`, (fields.heading || 'ক') + firstLetter(fields.names)),
                document.fonts.load(`700 60px ${FONT.serif}`, all), document.fonts.load(`400 60px ${FONT.serif}`, all),
                document.fonts.load(`600 40px ${FONT.sans}`, all + 'hatpakha.com'), document.fonts.load(`700 40px ${FONT.sans}`, all),
            ]);
        } catch (e) { /* system font */ }
    };
    const opts = () => ({ fitFont, font: FONT, initial: firstLetter(fields.names) || firstLetter(fields.heading) });
    const draw = async () => {
        const [W, H] = SIZES[st.size];
        if (canvas.width !== W || canvas.height !== H) { canvas.width = W; canvas.height = H; }
        const g = canvas.getContext('2d');
        const list = parts(fields);
        await loadFonts(list);
        g.setTransform(1, 0, 0, 1, 0, 0);
        const fits = drawCard(g, W, H, st.design, list, opts());
        canvas.setAttribute('aria-label', `আপনার নিমন্ত্রণপত্র (নকশা: ${DESIGNS[st.design].label}): ` + list.map(([, v]) => v).join(', '));
        // the second card behind it on the mat: the same card, small
        const bw = 270; const bh = Math.round(bw * H / W);
        if (behind.width !== bw || behind.height !== bh) { behind.width = bw; behind.height = bh; }
        behind.getContext('2d').drawImage(canvas, 0, 0, bw, bh);
        sayCard();
        return fits;
    };
    // the small pictures: drawn a little after the big card, so typing stays quick
    let thumbTimer;
    const drawThumbs = () => {
        clearTimeout(thumbTimer);
        thumbTimer = setTimeout(async () => {
            const [W, H] = SIZES[st.size];
            const list = parts(fields);
            await loadFonts(list);
            for (const c of thumbs) {
                const w = 240; const h = Math.round(w * H / W);
                if (c.width !== w || c.height !== h) { c.width = w; c.height = h; }
                const g = c.getContext('2d');
                g.setTransform(w / W, 0, 0, w / W, 0, 0);
                drawCard(g, W, H, c.dataset.invThumb, list, opts());
                await new Promise((r) => requestAnimationFrame(r));
            }
        }, 450);
    };
    const redraw = () => { clearTimeout(timer); timer = setTimeout(async () => { const fits = await draw(); save(); drawThumbs(); if (!fits) msg.textContent = 'লেখা অনেক বেশি: কার্ডে ধরছে না বা অক্ষর খুব ছোট হয়ে যাচ্ছে। কথা একটু ছোট করুন।'; }, 120); };

    // the occasion's own designs first in the row (D390), marked so a reader sees which suit it
    const arrange = () => {
        const order = designOrder(st.occasion); const own = SUGGEST[st.occasion] ?? [];
        root.querySelectorAll('input[data-inv-design]').forEach((b) => {
            const k = b.dataset.invDesign;
            const card = b.closest('.tl-pick');
            card.style.order = String(order.indexOf(k));
            card.querySelector('[data-inv-suits]')?.toggleAttribute('hidden', !own.includes(k));
        });
    };

    // ---- inputs ----
    fill(); labels();
    press('occasion', st.occasion); press('design', st.design); press('size', st.size); press('paper', st.paper);
    for (const i of inputs) i.addEventListener('input', () => { fields[i.dataset.invField] = i.value; if (i.dataset.invField === 'date') sayDate(); redraw(); });
    // D445: a greetings page sends the reader here with the occasion already chosen (?o=annaprashan)
    const want = new URLSearchParams(location.search).get('o') || root.dataset.invPreset;   // D455: or the page is for one occasion
    if (want && OCCASIONS[want] && want !== st.occasion) setTimeout(() => { const sel = $('[data-inv-occasion-select]'); sel.value = want; sel.dispatchEvent(new Event('change')); }, 0);
    $('[data-inv-occasion-select]').addEventListener('change', (e) => {
        const to = OCCASIONS[e.target.value] ? e.target.value : 'biye';
        fields = switchOccasion(fields, st.occasion, to);
        st.occasion = to;
        const was = st.design; st.design = designAfter(st, to);
        press('design', st.design); arrange(); labels(); fill(); redraw();
        msg.textContent = `${OCCASIONS[to].label}: শিরোনাম আর আমন্ত্রণের কথা বসানো হয়েছে (আপনার নিজের লেখা থাকলে সেটাই আছে)` + (was !== st.design ? `, নকশা “${DESIGNS[st.design].label}”` : '') + '। দরকারমতো বদলে নিন।';
    });
    for (const key of ['design', 'size', 'paper']) {
        root.querySelectorAll(`input[name="inv-${key}"]`).forEach((b) => b.addEventListener('change', () => {
            if (!b.checked) return;
            st[key] = b.value; if (key === 'design') st.picked = true;
            sayCard(); redraw();
        }));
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
    root.querySelectorAll('[data-inv-save]').forEach((b) => b.addEventListener('click', async () => {
        await draw();
        canvas.toBlob((blob) => { if (blob) { h.download(blob, fileName()); msg.textContent = 'ছবিটি নামানো হয়েছে। WhatsApp-এ পাঠান বা দোকানে ছাপাতে দিন।'; } }, 'image/png');
    }));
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
    root.querySelectorAll('[data-inv-print]').forEach((b) => b.addEventListener('click', async () => {
        await h.fontsReady();
        await draw();
        const warm = new Image(); warm.src = canvas.toDataURL('image/png');
        try { await warm.decode(); } catch (e) { /* print anyway */ }
        msg.textContent = st.paper === 'a5' ? 'ছাপার সময় কাগজ A5 বেছে নিন (না থাকলে A4-এ ছাপুন, পরে কেটে নিন)।' : 'A4 কাগজে ছাপা হবে।';
        print();
    }));

    document.fonts.ready.then(() => { draw(); drawThumbs(); });
    arrange(); sayCard();
    draw(); drawThumbs();
}
