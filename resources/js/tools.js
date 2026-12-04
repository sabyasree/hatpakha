// D376 হাতপাখার টুলস: each tool page's behaviour. Nothing the reader types or opens is sent anywhere.
const bn = (n) => new Intl.NumberFormat('bn-BD').format(n);
const store = {
    get: (k, d) => { try { return JSON.parse(localStorage.getItem(k)) ?? d; } catch (e) { return d; } },
    set: (k, v) => { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) { /* private window */ } },
};
const words = (s) => (s.trim() ? s.trim().split(/\s+/).length : 0);

/** Copy, or (old browsers) select the text so the reader can copy it. */
async function copy(text, el, msg, button) {
    if (!text.trim()) return;
    try {
        await navigator.clipboard.writeText(text);
        msg.textContent = 'কপি হয়েছে। এবার যেখানে চান পেস্ট করুন।';
        // UX review: the status line can be off-screen on a phone, so the tapped button says it too
        if (button && !button.dataset.label) {
            button.dataset.label = button.textContent;
            button.textContent = '✓ কপি হয়েছে';
            setTimeout(() => { button.textContent = button.dataset.label; delete button.dataset.label; }, 2000);
        }
    } catch (e) {
        const r = document.createRange(); r.selectNodeContents(el);
        const s = getSelection(); s.removeAllRanges(); s.addRange(r);
        msg.textContent = 'লেখাটা বেছে রাখা হয়েছে: এবার কপি করুন (Ctrl+C বা আঙুল চেপে ধরে)।';
    }
}

function download(blob, name) {
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = name;
    document.body.append(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(a.href), 4000);
}

/** A text file as the reader saved it: UTF-8, or (old Bijoy files) Windows-1252. */
function readText(buffer) {
    try { return new TextDecoder('utf-8', { fatal: true }).decode(buffer).replace(/^﻿/, ''); } catch (e) { return new TextDecoder('windows-1252').decode(buffer); }
}

// ---------- বিজয় ⇄ ইউনিকোড ----------
const bijoyRoot = document.querySelector('[data-tool="bijoy"]');
if (bijoyRoot) {
    const $ = (s) => bijoyRoot.querySelector(s);
    const input = $('[data-in]');
    const out = $('[data-out]');
    const msg = $('[data-msg]');
    const result = $('[data-file-result]');
    const MAX = 20 * 1024 * 1024;
    const LABELS = {
        bijoy: { in: 'বিজয়ের লেখা এখানে পেস্ট করুন', out: 'ইউনিকোড বাংলা', placeholder: 'Avwg evsjvq Mvb MvB', inLang: 'en', outLang: 'bn', outFont: 'font-serif text-xl' },
        unicode: { in: 'ইউনিকোড বাংলা এখানে দিন', out: 'বিজয় (Word-এ ফন্ট SutonnyMJ করলে বাংলা দেখাবে)', placeholder: 'আমি বাংলায় গান গাই', inLang: 'bn', outLang: 'en', outFont: 'font-mono text-lg' },
    };
    let dir = store.get('hp.bijoy.dir', 'bijoy') === 'unicode' ? 'unicode' : 'bijoy';
    let lib = null;
    let docx = null;
    let lastFile = null;   // {buffer, name} of the Word file, to convert again with "সব লেখা"
    let fileBlob = null;
    const load = async () => { lib ??= await import('unicode2ascii'); docx ??= await import('./tools/docx.js'); };
    const convertFn = () => (dir === 'bijoy' ? (s) => lib.ConvertToUnicode('bijoy', s) : (s) => lib.ConvertToASCII('bijoy', s));
    let timer = null;
    let say = null;
    const saves = () => bijoyRoot.querySelectorAll('[data-save]');

    const render = async () => {
        await load();
        saves().forEach((b) => { b.hidden = false; });
        const text = input.value;
        store.set('hp.bijoy.draft.' + dir, text.length < 200000 ? text : '');
        let r = '';
        try { r = docx.chunked(convertFn(), dir === 'unicode' ? docx.joinNukta(text) : text); } catch (e) { r = ''; }
        out.textContent = r;
        const n = words(r);
        $('[data-count]').textContent = n ? `${bn(n)}টি শব্দ` : '';
        bijoyRoot.querySelectorAll('[data-copy],[data-save]').forEach((b) => { b.disabled = !r.trim(); });
        // a short spoken note once typing pauses, instead of reading the whole result aloud (UX review)
        clearTimeout(say);
        if (n) say = setTimeout(() => { msg.textContent = `রূপান্তর হয়েছে: ${bn(n)}টি শব্দ।`; }, 700);
    };
    const later = () => { clearTimeout(timer); timer = setTimeout(render, input.value.length > 20000 ? 250 : 0); };

    const setDir = (d, text) => {
        dir = d;
        store.set('hp.bijoy.dir', d);
        const c = LABELS[d];
        $('[data-in-label]').textContent = c.in;
        $('[data-out-label]').textContent = c.out;
        input.placeholder = c.placeholder;
        input.lang = c.inLang;
        out.lang = c.outLang;
        out.className = out.className.replace(/\b(font-serif|font-mono|text-xl|text-lg)\b/g, '').replace(/\s+/g, ' ').trim() + ' ' + c.outFont;
        bijoyRoot.querySelectorAll('[data-dir]').forEach((b) => b.setAttribute('aria-pressed', b.dataset.dir === d ? 'true' : 'false'));
        input.value = text ?? store.get('hp.bijoy.draft.' + d, '');
        result.hidden = true;
        render();
        return text === undefined && input.value.trim();
    };

    bijoyRoot.querySelectorAll('[data-dir]').forEach((b) => b.addEventListener('click', () => { if (b.dataset.dir !== dir) setDir(b.dataset.dir); input.focus(); }));
    $('[data-swap]').addEventListener('click', () => { setDir(dir === 'bijoy' ? 'unicode' : 'bijoy', out.textContent); input.focus(); });
    input.addEventListener('input', later);
    $('[data-clear]').addEventListener('click', () => { input.value = ''; result.hidden = true; render(); input.focus(); });
    $('[data-copy]').addEventListener('click', (e) => copy(out.textContent, out, msg, e.currentTarget));
    bijoyRoot.querySelectorAll('[data-save]').forEach((b) => b.addEventListener('click', async () => {
        const text = out.textContent;
        if (!text.trim()) return;
        const base = dir === 'bijoy' ? 'unicode' : 'bijoy';
        if (b.dataset.save === 'txt') download(new Blob(['﻿' + text], { type: 'text/plain;charset=utf-8' }), `hatpakha-${base}.txt`);
        else download(await docx.makeDocx(text, dir === 'unicode'), `hatpakha-${base}.docx`);
        msg.textContent = dir === 'unicode' && b.dataset.save === 'txt' ? 'ফাইল নামানো হয়েছে। খোলার পর পুরো লেখা বেছে ফন্ট SutonnyMJ করুন।' : 'ফাইল নামানো হয়েছে।';
    }));

    // a Word or text file
    const doFile = async (file, all = false) => {
        result.hidden = true;
        if (!file) return;
        if (file.size > MAX) { msg.textContent = 'ফাইলটা ২০ MB-এর বেশি বড়। ছোট ভাগে ভাগ করে দিন।'; return; }
        const name = file.name || 'file';
        const ext = (name.match(/\.([a-z0-9]+)$/i) || [, ''])[1].toLowerCase();
        if (ext === 'doc') { msg.textContent = 'পুরোনো .doc ফাইল খোলা যায় না। Word-এ খুলে “Save As” থেকে .docx করে নিন, তারপর দিন।'; return; }
        if (ext === 'pdf') { msg.textContent = 'PDF সরাসরি খোলা যায় না। PDF থেকে লেখা কপি করে ঘরে পেস্ট করুন, বা মূল Word ফাইলটা দিন।'; return; }
        msg.textContent = 'ফাইলটা পড়ছি…';
        await load();
        const buffer = await file.arrayBuffer();
        if (ext === 'docx') {
            const { zipSupported } = await import('./tools/zip.js');
            if (!zipSupported()) { msg.textContent = 'এই ব্রাউজারে Word ফাইল খোলা যাচ্ছে না। Chrome, Edge, Firefox বা Safari-র নতুন সংস্করণে চেষ্টা করুন।'; return; }
            try {
                const r = await docx.convertDocx(buffer, dir, convertFn(), { all });
                lastFile = { buffer, name };
                fileBlob = r.blob;
                input.value = '';
                out.textContent = r.text;
                $('[data-count]').textContent = words(r.text) ? `${bn(words(r.text))}টি শব্দ` : '';
                bijoyRoot.querySelectorAll('[data-copy]').forEach((b) => { b.disabled = !r.text.trim(); });
                // only the converted file keeps the layout; a new plain file from the text would lose it (UX review)
                saves().forEach((b) => { b.hidden = true; });
                const none = r.count === 0;
                $('[data-file-msg]').textContent = none
                    ? (dir === 'bijoy' ? `“${name}”-এ বিজয় ফন্টে (SutonnyMJ বা নামের শেষে MJ) কোনো লেখা পাওয়া যায়নি। লেখাটা বিজয়ে হলেও অন্য ফন্টে সাজানো থাকতে পারে: তাহলে “সব লেখা বদলান” টিপুন।` : `“${name}”-এ কোনো ইউনিকোড বাংলা লেখা পাওয়া যায়নি।`)
                    : `“${name}” রূপান্তর হয়েছে (${bn(r.count)} জায়গায় লেখা বদলেছে)। ওপরে লেখাটা দেখে নিন, তারপর ফাইলটা নামান: ছবি, টেবিল আর সাজসজ্জা আগের মতোই আছে।`
                        + (all ? ' সব লেখা বিজয় ধরে বদলানো হয়েছে, তাই কোনো ইংরেজি লেখা থাকলে সেটাও বদলে গেছে: দেখে ঠিক করে নিন।' : '');
                $('[data-file-all]').hidden = !(none && dir === 'bijoy' && !all);
                $('[data-file-save]').hidden = none;
                result.hidden = false;
                msg.textContent = '';
                result.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            } catch (e) {
                msg.textContent = 'ফাইলটা খোলা গেল না। ঠিক .docx ফাইল তো? Word-এ খুলে আবার সেভ করে দেখুন।';
            }
            return;
        }
        // a text file goes into the box, and converts as if pasted
        lastFile = { name };
        input.value = readText(buffer);
        await render();
        msg.textContent = `“${name}” খোলা হয়েছে। ফল ফলের ঘরে; “টেক্সট ফাইল নামান” টিপে নামাতে পারেন।`;
    };
    const fileInput = $('[data-file]');
    fileInput.addEventListener('change', () => { doFile(fileInput.files[0]); fileInput.value = ''; });
    $('[data-file-all]').addEventListener('click', async () => { if (lastFile?.buffer) doFile(new File([lastFile.buffer], lastFile.name), true); });
    $('[data-file-save]').addEventListener('click', () => {
        if (!fileBlob || !lastFile) return;
        const stem = lastFile.name.replace(/\.docx$/i, '');
        download(fileBlob, `${stem}-${dir === 'bijoy' ? 'unicode' : 'bijoy'}.docx`);
    });
    const drop = $('[data-drop]');
    ['dragenter', 'dragover'].forEach((ev) => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.add('bg-sky-tint'); }));
    ['dragleave', 'drop'].forEach((ev) => drop.addEventListener(ev, () => drop.classList.remove('bg-sky-tint')));
    drop.addEventListener('drop', (e) => { e.preventDefault(); doFile(e.dataTransfer.files[0]); });
    if (setDir(dir)) msg.textContent = 'আগের বার লেখা লেখাটা ফিরিয়ে আনা হয়েছে। নতুন করে শুরু করতে “মুছে দিন” টিপুন।';
}

// ---------- সংখ্যা কথায় ----------
const numRoot = document.querySelector('[data-tool="number"]');
if (numRoot) {
    const $ = (s) => numRoot.querySelector(s);
    const lists = JSON.parse($('[data-ones]').textContent);
    const input = $('[data-in]');
    const msg = $('[data-msg]');
    let where = store.get('hp.number.where', 'wb') === 'bd' ? 'bd' : 'wb';
    let lib = null;
    const style = () => (where === 'bd' ? { ones: lists.bd, lakh: 'লাখ', currencyEn: 'taka' } : { ones: lists.wb, lakh: 'লক্ষ', currencyEn: 'rupees' });
    const render = async () => {
        lib ??= await import('./tools/number-words.js');
        const v = input.value.trim();
        const r = v ? lib.describe(v, style()) : null;
        $('[data-result]').hidden = !r;
        $('[data-bad]').hidden = !v || !!r;
        if (!r) return;
        for (const k of ['words', 'money', 'moneyEn', 'digitsBn', 'digitsEn']) $(`[data-r="${k}"]`).textContent = r[k];
        $('[data-cut]').hidden = !r.roundedPaisa;
        const url = new URL(location.href);
        url.searchParams.set('n', v);
        history.replaceState(null, '', url);
    };
    const setWhere = (w) => {
        where = w;
        store.set('hp.number.where', w);
        numRoot.querySelectorAll('[data-where]').forEach((b) => b.setAttribute('aria-pressed', b.dataset.where === w ? 'true' : 'false'));
        render();
    };
    numRoot.querySelectorAll('[data-where]').forEach((b) => b.addEventListener('click', () => setWhere(b.dataset.where)));
    numRoot.querySelectorAll('[data-example]').forEach((b) => b.addEventListener('click', () => { input.value = b.dataset.example; render(); input.focus(); }));
    numRoot.querySelectorAll('[data-copy-r]').forEach((b) => b.addEventListener('click', () => {
        const el = $(`[data-r="${b.dataset.copyR}"]`);
        copy(el.textContent, el, msg, b);
    }));
    input.addEventListener('input', render);
    const asked = new URL(location.href).searchParams.get('n');
    if (asked && !input.value) input.value = asked.slice(0, 40);
    setWhere(where);
}

// ---------- শব্দ গণনা ----------
const countRoot = document.querySelector('[data-tool="counter"]');
if (countRoot) {
    const $ = (s) => countRoot.querySelector(s);
    const input = $('[data-in]');
    let lib = null;
    let timer = null;
    let say = null;
    const render = async () => {
        lib ??= await import('./tools/counter.js');
        const text = input.value;
        store.set('hp.counter.draft', text.length < 200000 ? text : '');
        const c = lib.count(text);
        for (const [k, v] of Object.entries(c)) { countRoot.querySelectorAll(`[data-c="${k}"]`).forEach((el) => { el.textContent = bn(v); }); }
        clearTimeout(say);
        say = setTimeout(() => { $('[data-say]').textContent = `${bn(c.words)}টি শব্দ, ${bn(c.graphemes)}টি অক্ষর`; }, 800);
        const top = lib.frequent(text);
        const box = $('[data-frequent]');
        box.replaceChildren();
        for (const [w, n] of top) {
            const li = document.createElement('li');
            li.className = 'flex min-h-11 items-center gap-2 rounded-full border-2 border-rule bg-white px-3';
            const b = document.createElement('b'); b.className = 'font-serif text-lg'; b.lang = 'bn'; b.textContent = w;
            const s = document.createElement('span'); s.className = 'text-sm text-ink2'; s.textContent = `${bn(n)} বার`;
            li.append(b, s);
            box.append(li);
        }
        $('[data-frequent-none]').hidden = top.length > 0 || !text.trim();
    };
    input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(render, input.value.length > 50000 ? 300 : 0); });
    $('[data-clear]').addEventListener('click', () => { input.value = ''; render(); input.focus(); });
    input.value = store.get('hp.counter.draft', '');
    if (input.value.trim()) $('[data-status]').textContent = 'আগের বার লেখা লেখাটা ফিরিয়ে আনা হয়েছে। নতুন করে শুরু করতে “মুছে দিন” টিপুন।';
    render();
}
