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

/** Share a picture through the phone's share sheet, or download it. */
async function shareCanvas(canvas, name, text, msg) {
    const blob = await new Promise((ok) => canvas.toBlob(ok, 'image/png'));
    if (!blob) return;
    const file = new File([blob], name, { type: 'image/png' });
    if (navigator.canShare && navigator.canShare({ files: [file] })) {
        try { await navigator.share({ files: [file], text }); return; } catch (e) { if (e.name === 'AbortError') return; }
    }
    download(blob, name);
    if (msg) msg.textContent = 'ছবিটি নামানো হয়েছে। WhatsApp, ফেসবুক বা ইনস্টাগ্রামে দিন।';
}

/** Lines that fit a width, breaking at spaces (Bengali has no hyphenation). */
function wrapLines(g, text, width) {
    const lines = [];
    for (const para of text.split('\n')) {
        let line = '';
        for (const w of para.split(' ')) {
            const next = line ? line + ' ' + w : w;
            if (line && g.measureText(next).width > width) { lines.push(line); line = w; } else line = next;
        }
        lines.push(line);
    }
    return lines;
}

// ---------- টাইপিং স্পিড টেস্ট (D377) ----------
const ttRoot = document.querySelector('[data-tool="typing-test"]');
if (ttRoot) {
    const $ = (s) => ttRoot.querySelector(s);
    const passages = JSON.parse($('[data-passages]').textContent);
    const box = $('[data-text]');
    const input = $('[data-type]');
    const preview = $('[data-preview]');
    const msg = $('[data-msg]');
    const result = $('[data-result]');
    let mode = store.get('hp.tt.mode', 'own') === 'phonetic' ? 'phonetic' : 'own';
    let seconds = [60, 120, 300].includes(store.get('hp.tt.time', 60)) ? store.get('hp.tt.time', 60) : 60;
    let target = [];
    let spans = [];
    let started = 0;
    let timer = null;
    let over = false;
    let last = null;
    let lib = null;   // the scorer
    let ph = null;    // phonetic rules
    let ansi = null;  // unicode2ascii, for Bijoy typed in its ANSI mode

    const clock = (s) => { s = Math.max(0, Math.ceil(s)); return bn(Math.floor(s / 60)) + ':' + bn(s % 60).padStart(2, '০'); };
    const press = (attr, value) => ttRoot.querySelectorAll(`[${attr}]`).forEach((b) => b.setAttribute('aria-pressed', String(b.getAttribute(attr) === String(value))));

    const build = () => {
        // the chosen passage first, then the rest, so a fast typist never runs out
        const key = $('[data-passage]').value;
        const order = [...passages.filter((p) => p.key === key), ...passages.filter((p) => p.key !== key)];
        target = order.map((p) => p.text).join(' ').split(/\s+/);
        box.replaceChildren(...target.flatMap((w, i) => { const s = document.createElement('span'); s.textContent = w; s.className = 'rounded px-0.5'; return i ? [document.createTextNode(' '), s] : [s]; }));
        spans = [...box.querySelectorAll('span')];
        box.scrollTop = 0;
    };
    const reset = () => {
        clearInterval(timer); timer = null; started = 0; over = false; last = null;
        input.value = ''; input.disabled = false; preview.textContent = '';
        result.hidden = true; msg.textContent = '';
        $('[data-left]').textContent = clock(seconds); $('[data-wpm]').textContent = bn(0); $('[data-acc]').textContent = '–';
        build(); paint({ right: 0, wrong: [], current: 0, currentOk: true, done: 0 });
    };
    const setMode = (m) => {
        mode = m; store.set('hp.tt.mode', m); press('data-mode', m);
        input.lang = m === 'phonetic' ? 'en' : 'bn';
        input.classList.toggle('font-serif', m !== 'phonetic');
        preview.hidden = m !== 'phonetic';
        $('[data-phonetic-help]').hidden = m !== 'phonetic';
        $('[data-type-label]').textContent = m === 'phonetic' ? 'এখানে ইংরেজি অক্ষরে টাইপ করুন (ami → আমি): প্রথম অক্ষরেই ঘড়ি চালু হবে' : 'এখানে টাইপ করুন: প্রথম অক্ষরেই ঘড়ি চালু হবে';
        reset();
    };

    const bengali = async (raw) => {
        if (mode === 'phonetic') { ph ??= await import('./bangla-phonetic.js'); return ph.convert(raw); }
        if (lib.looksAnsi(raw)) {   // Bijoy in its old ANSI mode types Latin letters
            ansi ??= await import('unicode2ascii');
            return raw.split(/(\s+)/).map((p) => (/\s/.test(p) ? p : ansi.ConvertToUnicode('bijoy', p))).join('');
        }
        return raw;
    };
    const paint = (r) => {
        const wrong = new Set(r.wrong.map((w) => w.at));
        spans.forEach((s, i) => {
            s.classList.toggle('text-ink2', i < r.current && !wrong.has(i));
            s.classList.toggle('text-red', wrong.has(i) || (i === r.current && !r.currentOk));
            s.classList.toggle('line-through', wrong.has(i));
            s.classList.toggle('bg-sky-tint', i === r.current);
        });
        const cur = spans[r.current];
        if (cur) { const top = cur.offsetTop - box.offsetTop; if (top > box.scrollTop + box.clientHeight - 60 || top < box.scrollTop) box.scrollTop = top - 8; }
    };
    const update = async () => {
        lib ??= await import('./tools/typing-test.js');
        const text = await bengali(input.value);
        if (mode === 'phonetic') preview.textContent = text.split(/\s+/).slice(-6).join(' ');
        last = lib.score(target, text);
        paint(last);
        const used = started ? (Date.now() - started) / 1000 : 0;
        if (used >= 5) {   // too early a figure jumps about
            const s = lib.speed(last, used);
            $('[data-wpm]').textContent = bn(s.wpm); $('[data-acc]').textContent = bn(s.accuracy) + '%';
        }
        if (last.finished) finish();
    };
    const finish = () => {
        if (over) return;
        over = true; clearInterval(timer); input.disabled = true;
        const used = Math.min(seconds, (Date.now() - started) / 1000);
        const r = last || { right: 0, done: 0, wrong: [] };
        const s = lib.speed(r, used);
        $('[data-r-wpm]').textContent = bn(s.wpm);
        $('[data-r-line]').textContent = `নির্ভুল ${bn(s.accuracy)}% · ${bn(r.done)}টি শব্দের ${bn(r.right)}টি ঠিক · সময় ${clock(used)} মিনিট`;
        const list = $('[data-r-list]');
        list.replaceChildren(...r.wrong.slice(0, 12).map((w) => { const li = document.createElement('li'); li.className = 'rounded-xl border-2 border-rule px-3 py-1'; li.textContent = `${w.got} → ${w.want}`; return li; }));
        $('[data-r-wrong]').hidden = !r.wrong.length;
        result.hidden = false;
        result.dataset.say = `মিনিটে ${bn(s.wpm)} শব্দ, নির্ভুল ${bn(s.accuracy)}%`;
        msg.textContent = 'সময় শেষ। ' + result.dataset.say + '।';
        drawCard(s);
        result.focus();
        result.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };
    const drawCard = async (s) => {
        const c = $('[data-card]'); const g = c.getContext('2d'); const W = 1080;
        try { await Promise.all([document.fonts.load("800 200px 'Anek Bangla'", '০১২৩৪৫৬৭৮৯'), document.fonts.load("64px 'Galada'", 'হাতপাখা')]); } catch (e) { /* system font */ }
        g.fillStyle = '#FBEBD8'; g.fillRect(0, 0, W, W);
        g.fillStyle = '#CB1B32'; g.font = "64px 'Galada', 'Anek Bangla', sans-serif"; g.fillText('হাতপাখা', 80, 140);
        g.fillStyle = '#13212C'; g.font = "800 56px 'Anek Bangla', sans-serif"; g.fillText('আমার বাংলা টাইপিং গতি', 80, 300);
        g.fillStyle = '#CB1B32'; g.font = "800 260px 'Anek Bangla', sans-serif"; g.fillText(bn(s.wpm), 70, 580);
        g.fillStyle = '#13212C'; g.font = "700 52px 'Anek Bangla', sans-serif"; g.fillText('শব্দ প্রতি মিনিটে', 80, 680);
        g.fillText(`নির্ভুল ${bn(s.accuracy)}%`, 80, 770);
        g.fillStyle = '#CB1B32'; g.fillRect(80, 860, W - 160, 4);
        g.fillStyle = '#4D5A63'; g.font = "600 34px 'Anek Bangla', sans-serif"; g.fillText('আপনিও দেখুন: hatpakha.com/bangla-typing-test', 80, 950);
    };
    const tick = () => {
        const left = seconds - (Date.now() - started) / 1000;
        $('[data-left]').textContent = clock(left);
        if (left <= 0) { update().then(finish); }
    };

    input.addEventListener('input', () => {
        if (over) return;
        if (!started && input.value.trim()) { started = Date.now(); timer = setInterval(tick, 250); msg.textContent = 'ঘড়ি চলছে…'; }
        update();
    });
    input.addEventListener('paste', (e) => { e.preventDefault(); msg.textContent = 'টেস্টে পেস্ট চলবে না: টাইপ করুন।'; });
    ttRoot.querySelectorAll('[data-mode]').forEach((b) => b.addEventListener('click', () => setMode(b.dataset.mode)));
    ttRoot.querySelectorAll('[data-time]').forEach((b) => b.addEventListener('click', () => { seconds = +b.dataset.time; store.set('hp.tt.time', seconds); press('data-time', seconds); reset(); }));
    $('[data-passage]').addEventListener('change', reset);
    ttRoot.querySelectorAll('[data-restart]').forEach((b) => b.addEventListener('click', () => { reset(); input.focus(); }));
    $('[data-r-copy]').addEventListener('click', (e) => copy(`আমার বাংলা টাইপিং গতি: ${result.dataset.say}। আপনিও দেখুন: ${location.origin}/bangla-typing-test/`, $('[data-r-line]'), msg, e.currentTarget));
    $('[data-r-share]').addEventListener('click', () => shareCanvas($('[data-card]'), 'hatpakha-typing-speed.png', `আমার বাংলা টাইপিং গতি: ${result.dataset.say}। ${location.origin}/bangla-typing-test/`, msg));

    press('data-time', seconds);
    setMode(mode);
}

// ---------- ছবিতে বাংলা লেখা (D377) ----------
const phRoot = document.querySelector('[data-tool="photo"]');
if (phRoot) {
    const $ = (s) => phRoot.querySelector(s);
    const canvas = $('[data-canvas]');
    const input = $('[data-in]');
    const msg = $('[data-msg]');
    const SIZES = { square: [1080, 1080], story: [1080, 1920], cover: [1640, 624] };
    const FONTS = { serif: "'Noto Serif Bengali', serif", sans: "'Anek Bangla', sans-serif", hand: "'Galada', 'Anek Bangla', cursive" };
    const saved = store.get('hp.photo', {});
    const st = { size: 'square', theme: 'kagoj', font: 'serif', align: 'center', scale: 100, mark: true, phonetic: false, ...saved, by: saved.by ?? '' };
    let photo = null;   // an ImageBitmap or Image of the reader's own picture (never stored)
    let ph = null;
    let timer;

    const press = (attr, value) => phRoot.querySelectorAll(`[${attr}]`).forEach((b) => b.setAttribute('aria-pressed', String(b.getAttribute(attr) === value)));
    const text = async () => {
        const raw = input.value.trim();
        if (!st.phonetic) return raw;
        ph ??= await import('./bangla-phonetic.js');
        return ph.convert(raw);
    };
    const draw = async () => {
        const [W, H] = SIZES[st.size];
        canvas.width = W; canvas.height = H;
        const g = canvas.getContext('2d');
        const t = phRoot.querySelector(`[data-theme="${st.theme}"]`) || phRoot.querySelector('[data-theme]');
        const words = (await text()) || 'এখানে আপনার লেখা দেখাবে';
        const family = FONTS[st.font] || FONTS.serif;
        const weight = st.font === 'hand' ? '' : (st.font === 'sans' ? '700 ' : '600 ');
        try { await Promise.all([document.fonts.load(`${weight}60px ${family}`, words), document.fonts.load("700 30px 'Anek Bangla'", st.by || 'ক')]); } catch (e) { /* system font */ }
        let fg = t.dataset.fg;
        if (photo) {
            const s = Math.max(W / photo.width, H / photo.height);
            const w = photo.width * s; const h = photo.height * s;
            g.drawImage(photo, (W - w) / 2, (H - h) / 2, w, h);
            g.fillStyle = 'rgba(19,33,44,0.55)'; g.fillRect(0, 0, W, H);   // navy veil so white words read on any photo
            fg = '#FFFFFF';
        } else {
            g.fillStyle = t.dataset.bg; g.fillRect(0, 0, W, H);
        }
        const pad = Math.round(Math.min(W, H) * 0.09);
        const boxW = W - pad * 2;
        const boxH = H - pad * 2 - (st.by ? 90 : 0) - (st.mark ? 50 : 0);
        // the largest size that fits, then the reader's own scale
        let size = Math.round(Math.min(W, H) / 7);
        let lines = [];
        for (; size > 18; size -= 2) {
            g.font = `${weight}${size}px ${family}`;
            lines = wrapLines(g, words, boxW);
            if (lines.length * size * 1.55 <= boxH && lines.every((l) => g.measureText(l).width <= boxW)) break;
        }
        size = Math.max(18, Math.round(size * st.scale / 100));
        g.font = `${weight}${size}px ${family}`;
        lines = wrapLines(g, words, boxW);
        const lh = size * 1.55;
        let y = (H - lines.length * lh - (st.by ? 90 : 0)) / 2 + size;
        g.fillStyle = fg; g.textBaseline = 'alphabetic';
        if (photo) { g.shadowColor = 'rgba(19,33,44,0.9)'; g.shadowBlur = Math.round(size / 5); }
        g.textAlign = st.align === 'left' ? 'left' : 'center';
        const x = st.align === 'left' ? pad : W / 2;
        for (const l of lines) { g.fillText(l, x, y); y += lh; }
        if (st.by) {
            g.font = `700 ${Math.round(Math.min(W, H) / 26)}px 'Anek Bangla', sans-serif`;
            g.fillText('— ' + st.by, x, y + 30);
        }
        g.shadowBlur = 0;
        if (st.mark) {
            g.textAlign = 'right'; g.globalAlpha = 0.8;
            g.font = `600 ${Math.round(Math.min(W, H) / 40)}px 'Anek Bangla', sans-serif`;
            g.fillText('hatpakha.com', W - pad / 2, H - pad / 2);
            g.globalAlpha = 1;
        }
        g.textAlign = 'left';
        canvas.setAttribute('aria-label', 'আপনার ছবি: ' + words);
    };
    const save = () => { const { by, size, theme, font, align, scale, mark, phonetic } = st; store.set('hp.photo', { by, size, theme, font, align, scale, mark, phonetic }); store.set('hp.photo.text', input.value); };
    const redraw = () => { clearTimeout(timer); timer = setTimeout(() => { draw(); save(); }, 120); };

    input.value = store.get('hp.photo.text', '');
    $('[data-by]').value = st.by;
    $('[data-scale]').value = st.scale;
    $('[data-mark]').checked = st.mark;
    $('[data-phonetic]').checked = st.phonetic;
    const setLang = () => { input.lang = st.phonetic ? 'en' : 'bn'; input.classList.toggle('font-serif', !st.phonetic); };
    setLang();
    for (const [attr, key] of [['data-size', 'size'], ['data-theme', 'theme'], ['data-font', 'font'], ['data-align', 'align']]) {
        press(attr, st[key]);
        phRoot.querySelectorAll(`[${attr}]`).forEach((b) => b.addEventListener('click', () => { st[key] = b.getAttribute(attr); press(attr, st[key]); redraw(); }));
    }
    input.addEventListener('input', redraw);
    $('[data-by]').addEventListener('input', (e) => { st.by = e.target.value.trim(); redraw(); });
    $('[data-scale]').addEventListener('input', (e) => { st.scale = +e.target.value; redraw(); });
    $('[data-mark]').addEventListener('change', (e) => { st.mark = e.target.checked; redraw(); });
    $('[data-phonetic]').addEventListener('change', (e) => { st.phonetic = e.target.checked; setLang(); redraw(); });
    $('[data-photo]').addEventListener('change', async (e) => {
        const f = e.target.files[0];
        if (!f) return;
        if (!f.type.startsWith('image/')) { msg.textContent = 'এটা ছবির ফাইল নয়।'; return; }
        try {
            photo = typeof createImageBitmap === 'function' ? await createImageBitmap(f)
                : await new Promise((ok, no) => { const r = new FileReader(); r.onload = () => { const i = new Image(); i.onload = () => ok(i); i.onerror = no; i.src = r.result; }; r.onerror = no; r.readAsDataURL(f); });
            $('[data-photo-clear]').hidden = false;
            msg.textContent = 'ছবি বসানো হয়েছে। লেখা সাদা হয়ে ছবির ওপরে বসবে।';
            draw();
        } catch (err) { msg.textContent = 'ছবিটা খোলা গেল না। অন্য ছবি (JPG বা PNG) দিয়ে দেখুন।'; }
        e.target.value = '';
    });
    $('[data-photo-clear]').addEventListener('click', (e) => { photo = null; e.currentTarget.hidden = true; msg.textContent = 'ছবি সরানো হয়েছে।'; draw(); });
    const name = () => `hatpakha-${st.size}.png`;
    $('[data-save]').addEventListener('click', async () => { await draw(); canvas.toBlob((b) => { if (b) { download(b, name()); msg.textContent = 'ছবিটি নামানো হয়েছে।'; } }, 'image/png'); });
    $('[data-share]').addEventListener('click', async () => { await draw(); shareCanvas(canvas, name(), '', msg); });
    draw();
}
