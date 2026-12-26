// D376 হাতপাখার টুলস: each tool page's behaviour. Nothing the reader types or opens is sent anywhere.
import { wire as wireBench, fontsReady } from './tools/bench.js';   // D433: the shared tool-page controls and the hubs' filter
import { count as plCount, after as plAfter, wire as wirePrintablesList } from './tools/printables-list.js';   // D469
const bn = (n) => new Intl.NumberFormat('bn-BD').format(n);
const store = {
    get: (k, d) => { try { return JSON.parse(localStorage.getItem(k)) ?? d; } catch (e) { return d; } },
    set: (k, v) => { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) { /* private window */ } },
};
/** D379: which tool was used, and how (copy, download, print, share, finish, answer), for the owner's reports. Never the text. */
const tg = (t) => (window.hpTag ? window.hpTag(t) : t);   // D520: the page's hashtags on the last line (partials/share-tags decides them)
const used = (action) => {
    try { window.gtag?.('event', 'tool_use', { tool: location.pathname.replace(/\//g, '') || 'tools', action }); } catch (e) { /* no analytics */ }
    // D469: prints and downloads are also added to the page's own daily total (no cookie, nothing about the visitor),
    // and a download brings out the small e-mail card of the printables list
    try { if (action === 'print' || action === 'download') { plCount(action); plAfter(action); } } catch (e) { /* never in the way of the tool */ }
};
const words = (s) => (s.trim() ? s.trim().split(/\s+/).length : 0);

/** Copy, or (old browsers) select the text so the reader can copy it. */
async function copy(text, el, msg, button) {
    if (!text.trim()) return;
    try {
        await navigator.clipboard.writeText(text);
        used('copy');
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
    used('download');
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
    // D380: /unicode-to-bijoy/ always opens the other way round (its own search); /bijoy-converter/ remembers the last choice
    let dir = bijoyRoot.dataset.startDir === 'unicode' ? 'unicode' : (store.get('hp.bijoy.dir', 'bijoy') === 'unicode' ? 'unicode' : 'bijoy');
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
        bijoyRoot.querySelectorAll('[data-copy],[data-save]').forEach((b) => { if (!b.closest('[data-tool-share]')) b.disabled = !r.trim(); });   // not the page's own share bar (UX review)
        // a short spoken note once typing pauses, instead of reading the whole result aloud (UX review)
        clearTimeout(say);
        if (n) say = setTimeout(() => { msg.textContent = `রূপান্তর হয়েছে: ${bn(n)}টি শব্দ।`; }, 700);
    };
    const later = () => { clearTimeout(timer); timer = setTimeout(render, input.value.length > 20000 ? 250 : 0); };
    // UX review: on a phone the answer lies under the box, below the fold; after the first paste, bring it into view once
    // (smoothly unless the reader asked for less motion; the focus stays in the box). Typing a letter at a time never scrolls.
    let shown = false;
    const showResult = async () => {
        if (shown || !matchMedia('(max-width: 1023px)').matches) return;
        await render();
        if (!out.textContent.trim()) return;
        shown = true;
        const sheet = out.closest('.tx-sheet') ?? out;
        const r = sheet.getBoundingClientRect();
        const nav = parseFloat(getComputedStyle(sheet).scrollMarginBottom) || 0;
        if (r.top >= 0 && r.bottom <= innerHeight - nav) return;
        sheet.scrollIntoView({ block: 'nearest', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    };
    input.addEventListener('input', (e) => { if (e.inputType === 'insertFromPaste' || e.inputType === 'insertFromDrop') showResult(); });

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
                bijoyRoot.querySelectorAll('[data-copy]').forEach((b) => { if (!b.closest('[data-tool-share]')) b.disabled = !r.text.trim(); });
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
    numRoot.querySelectorAll('[data-example]').forEach((b) => b.addEventListener('click', () => { input.value = b.dataset.example; render(); if (matchMedia('(pointer: fine)').matches) input.focus(); }));   // a phone keyboard would cover the answer (UX review)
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
    used('share_image');
    const blob = await new Promise((ok) => canvas.toBlob(ok, 'image/png'));
    if (!blob) return;
    const file = new File([blob], name, { type: 'image/png' });
    if (navigator.canShare && navigator.canShare({ files: [file] })) {
        try { await navigator.share({ files: [file], text: text ? tg(text) : text }); return; } catch (e) { if (e.name === 'AbortError') return; }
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

/** The print rules of printOnly: the copy alone, at the very top of the first sheet. PrintablesTest reads them. */
const PRINT_ALONE = `html.hp-printing body > *:not([data-print-copy]) { display: none !important; visibility: hidden !important; position: absolute !important;
        height: 0 !important; min-height: 0 !important; max-height: 0 !important; margin: 0 !important; padding: 0 !important; border: 0 !important; overflow: hidden !important; }
    html.hp-printing, html.hp-printing body { background: #fff !important; margin: 0 !important; padding: 0 !important; height: auto !important; min-height: 0 !important; }
    [data-print-copy] { -webkit-print-color-adjust: exact; print-color-adjust: exact; }`;

/**
 * Print one part of the page alone (a worksheet, a CV): a copy of it becomes the only thing in <body> while the
 * print dialog is open, on the paper asked for. Works for the browser's own Print too (beforeprint).
 */
function printOnly(getEl, getPaper, getOrient = () => 'portrait') {
    const style = document.createElement('style');
    document.head.append(style);
    let copyNode = null;
    let undo = [];
    addEventListener('beforeprint', () => {
        used('print');
        // D433: a sheet may print sideways (raffle tickets 8 to a sheet): getOrient() returns 'landscape' or 'portrait'
        // Owner, 2026-12-22 (the year calendar from an iPhone: an empty band above the sheet, so it ran to a second page):
        // the copy is the FIRST thing in <body>, so nothing can stand above it; the rest of the page is hidden, and what
        // refuses to hide (an ad that wrote "display: block !important" on itself) is also given no height and taken out
        // of the flow; <html> and <body> lose their own margins, padding and screen-high minimum (PRINT_ALONE).
        style.textContent = `@page { size: ${getPaper() === 'letter' ? 'letter' : 'A4'}${getOrient() === 'landscape' ? ' landscape' : ''}; margin: 11mm; }
            @media print { ${PRINT_ALONE} }`;
        copyNode?.remove();   // never two copies, whatever fires the event
        copyNode = getEl().cloneNode(true);
        copyNode.setAttribute('data-print-copy', '');
        copyNode.removeAttribute('role');
        document.body.prepend(copyNode);
        document.documentElement.classList.add('hp-printing');
        // room that a script wrote on <html> or <body> themselves (an ad bar's "padding-top") with !important: no style
        // sheet can undo that, so it is set aside for the print and put back after it
        undo = [];
        for (const box of [document.documentElement, document.body]) {
            for (const prop of ['padding-top', 'margin-top']) {
                if (box.style.getPropertyPriority(prop) !== 'important') continue;
                undo.push([box, prop, box.style.getPropertyValue(prop)]);
                box.style.removeProperty(prop);
            }
        }
    });
    addEventListener('afterprint', () => {
        copyNode?.remove(); copyNode = null; document.documentElement.classList.remove('hp-printing');
        undo.forEach(([box, prop, value]) => box.style.setProperty(prop, value, 'important'));
        undo = [];
    });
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
    let seconds = [60, 120, 300, 600].includes(store.get('hp.tt.time', 60)) ? store.get('hp.tt.time', 60) : 60;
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
    const goalOf = () => { const v = parseInt(($('[data-goal]').value || '').replace(/[০-৯]/g, (d) => '০১২৩৪৫৬৭৮৯'.indexOf(d)), 10); return v > 0 && v < 300 ? v : 0; };
    $('[data-goal]').value = store.get('hp.tt.goal', '');
    $('[data-goal]').addEventListener('input', (e) => store.set('hp.tt.goal', e.target.value));
    const finish = () => {
        if (over) return;
        over = true; clearInterval(timer); input.disabled = true;
        const took = Math.min(seconds, (Date.now() - started) / 1000);   // not "used": that name is the analytics call
        const r = last || { right: 0, done: 0, wrong: [] };
        const s = lib.speed(r, took);
        $('[data-r-wpm]').textContent = bn(s.wpm);
        $('[data-r-line]').textContent = `নির্ভুল ${bn(s.accuracy)}% · ${bn(r.done)}টি শব্দের ${bn(r.right)}টি ঠিক · সময় ${clock(took)} মিনিট`;
        const list = $('[data-r-list]');
        list.replaceChildren(...r.wrong.slice(0, 12).map((w) => { const li = document.createElement('li'); li.className = 'rounded-xl border-2 border-rule px-3 py-1'; li.textContent = `${w.got} → ${w.want}`; return li; }));
        $('[data-r-wrong]').hidden = !r.wrong.length;
        result.hidden = false;
        used('finish');
        result.dataset.say = `মিনিটে ${bn(s.wpm)} শব্দ, নির্ভুল ${bn(s.accuracy)}%`;
        // D379: against the reader's own target, and their last tries on this device (a reason to come back)
        const goal = goalOf();
        const g = $('[data-r-goal]');
        g.hidden = !goal;
        if (goal) g.textContent = s.wpm >= goal ? `✓ লক্ষ্য ${bn(goal)} শব্দ পেরিয়েছেন।` : `লক্ষ্য ${bn(goal)} শব্দ: আর ${bn(goal - s.wpm)} শব্দ বাড়াতে হবে।`;
        if (took >= 20) {
            const tries = [{ w: s.wpm, a: s.accuracy }, ...store.get('hp.tt.tries', [])].slice(0, 8);
            store.set('hp.tt.tries', tries);
            $('[data-r-best]').textContent = bn(Math.max(...tries.map((t) => t.w)));
            $('[data-r-tries]').replaceChildren(...tries.map((t, i) => { const li = document.createElement('li'); li.className = 'rounded-xl border-2 border-rule bg-white px-3 py-1' + (i ? '' : ' border-navy font-extrabold'); li.textContent = `${bn(t.w)} (${bn(t.a)}%)`; return li; }));
            $('[data-r-history]').hidden = tries.length < 2;
        }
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
    $('[data-photo-share]').addEventListener('click', async () => { await draw(); shareCanvas(canvas, name(), '', msg); });
    draw();
}

// ---------- ভাঙা বাংলা লেখা ঠিক করা (D378) ----------
const fxRoot = document.querySelector('[data-tool="fixer"]');
if (fxRoot) {
    const $ = (s) => fxRoot.querySelector(s);
    const input = $('[data-in]');
    const out = $('[data-out]');
    const msg = $('[data-msg]');
    const opts = [...fxRoot.querySelectorAll('[data-opt]')];
    const NAMES = { order: 'ি/ে/ৈ-কার জায়গামতো', joined: 'ো/ৌ-কার জোড়া', spaces: 'বাড়তি ফাঁকা', lines: 'লাইন জোড়া', invisible: 'অদৃশ্য চিহ্ন', dari: 'দাঁড়ি' };
    let lib = null;
    let timer;
    const saved = store.get('hp.fixer.opts', {});
    opts.forEach((o) => { if (saved[o.dataset.opt] === false) o.checked = false; });
    input.value = store.get('hp.fixer.draft', '');
    const run = async () => {
        lib ??= await import('./tools/fixer.js');
        const choice = Object.fromEntries(opts.map((o) => [o.dataset.opt, o.checked]));
        const r = lib.fix(input.value, choice);
        out.textContent = r.text;
        for (const o of opts) {
            const k = o.dataset.opt;
            const n = k === 'order' ? r.fixed.order + r.fixed.joined : r.fixed[k];
            fxRoot.querySelector(`[data-n="${k}"]`).textContent = input.value && o.checked ? `(${bn(n)})` : '';
        }
        const total = Object.values(r.fixed).reduce((a, b) => a + b, 0);
        const parts = Object.entries(r.fixed).filter(([, n]) => n).map(([k, n]) => `${NAMES[k]} ${bn(n)}`);
        clearTimeout(timer);
        timer = setTimeout(() => { if (input.value.trim()) msg.textContent = total ? `ঠিক করা হল: ${parts.join(', ')}।` : 'ঠিক করার মতো কিছু পাওয়া গেল না।'; }, 600);
        $('[data-ansi]').hidden = !(/[A-Za-z]{3}/.test(input.value) && !/[ঀ-৿]/.test(input.value));
        const u = $('[data-unknown]');
        u.hidden = !r.unknown;
        u.textContent = r.unknown ? `${bn(r.unknown)}টি অক্ষর PDF আসল লেখা হিসেবে দেয়নি, তাই চেনা গেল না (□ বা অদ্ভুত চিহ্ন)। সেগুলো নিজে ঠিক করে নিন।` : '';
        store.set('hp.fixer.draft', input.value);
        store.set('hp.fixer.opts', choice);
    };
    input.addEventListener('input', run);
    opts.forEach((o) => o.addEventListener('change', run));
    $('[data-copy-out]').addEventListener('click', (e) => copy(out.textContent, out, msg, e.currentTarget));
    $('[data-save]').addEventListener('click', () => { if (out.textContent) download(new Blob(['﻿' + out.textContent], { type: 'text/plain;charset=utf-8' }), 'hatpakha-thik-kora.txt'); });
    $('[data-clear]').addEventListener('click', () => { input.value = ''; run(); input.focus(); msg.textContent = 'মুছে দেওয়া হয়েছে।'; });
    run();
}

// ---------- হাতের লেখার পাতা (D378) ----------
const shRoot = document.querySelector('[data-tool="sheet"]');
if (shRoot) {
    const $ = (s) => shRoot.querySelector(s);
    const input = $('[data-in]');
    const sheet = $('[data-hw-sheet]');
    const scaleBox = $('[data-hw-scale]');
    const box = $('[data-hw-box]');
    // row height and letter size in mm; widths of the printable area
    const SIZES = { big: [22, 15], mid: [16, 11], small: [12, 8] };
    const WIDTH = { a4: 188, letter: 194 };
    const FONTS = { sans: "'Anek Bangla', sans-serif", serif: "'Noto Serif Bengali', serif" };
    const st = { size: 'big', style: 'grey', font: 'sans', paper: 'a4', trace: 2, blank: 1, title: '', namebox: true, phonetic: false, ...store.get('hp.sheet', {}) };
    let ph = null;
    let timer;
    const press = (attr, value) => shRoot.querySelectorAll(`[${attr}]`).forEach((b) => b.setAttribute('aria-pressed', String(b.getAttribute(attr) === value)));
    const el = (tag, css, text) => { const e = document.createElement(tag); if (css) e.style.cssText = css; if (text !== undefined) e.textContent = text; return e; };

    const items = async () => {
        let raw = input.value;
        if (st.phonetic) { ph ??= await import('./bangla-phonetic.js'); raw = ph.convert(raw); }
        return raw.split('\n').map((l) => l.trim()).filter(Boolean).slice(0, 80);
    };
    // where the মাত্রা and the base line fall for this font, measured once (ratios of the font size)
    const metrics = () => {
        const g = document.createElement('canvas').getContext('2d');
        g.font = `${st.font === 'sans' ? 500 : 400} 100px ${FONTS[st.font]}`;
        const m = g.measureText('কখগ');
        return { asc: (m.fontBoundingBoxAscent ?? 90) / 100, desc: (m.fontBoundingBoxDescent ?? 40) / 100, matra: (m.actualBoundingBoxAscent ?? 70) / 100 };
    };
    let M = null;
    // a row: the text's base line at 72% of the row; lines on the মাত্রা, the base, and a light one for ু ূ ৃ
    const row = (h, fs) => {
        const base = h * 0.72;
        const top = base - (M.matra - 0.035) * fs;
        const low = base + 0.3 * fs;
        const line = (y, c, w) => `linear-gradient(${c},${c}) 0 ${y.toFixed(2)}mm/100% ${w}mm no-repeat`;
        const r = el('div', `position:relative;height:${h}mm;margin-top:2.5mm;display:flex;align-items:flex-start;gap:6mm;overflow:hidden;white-space:nowrap;`
            + `background:${line(top, '#E39A6A', 0.3)},${line(base, '#E39A6A', 0.4)},${line(low, '#F08D90', 0.25)};`);
        r.dataset.y = String(base - M.asc * fs);
        return r;
    };
    const word = (text, kind, fs, y) => {
        const s = el('span', `font-family:${FONTS[st.font]};font-size:${fs}mm;line-height:${(M.asc + M.desc).toFixed(3)};margin-top:${y}mm;font-weight:${st.font === 'sans' ? 500 : 400};`, text);
        if (kind === 'trace') s.style.cssText += st.style === 'outline' ? 'color:transparent;-webkit-text-stroke:0.25mm rgba(19,33,44,.55);' : 'color:rgba(19,33,44,.22);';
        return s;
    };
    // as many copies as fit, never a cut letter
    const fill = (r, text, first, fs) => {
        const y = r.dataset.y;
        r.append(word(text, first ? 'model' : 'trace', fs, y));
        for (let i = 0; i < 40; i++) {
            const s = word(text, 'trace', fs, y);
            r.append(s);
            if (r.scrollWidth > r.clientWidth + 1) { s.remove(); break; }
        }
    };
    const draw = async () => {
        const [h, fs] = SIZES[st.size];
        const list = await items();
        try { await document.fonts.load(`500 40px ${FONTS[st.font]}`, 'কখগ'); } catch (e) { /* system font */ }
        M = metrics();
        sheet.style.cssText = `width:${WIDTH[st.paper]}mm;padding:0;font-family:'Anek Bangla',sans-serif;`;
        sheet.replaceChildren();
        const head = el('div', 'display:flex;justify-content:space-between;align-items:flex-end;gap:6mm;border-bottom:0.4mm solid #13212C;padding-bottom:2mm;');
        head.append(el('div', "font-size:7mm;font-weight:800;", st.title || 'হাতের লেখা অনুশীলন'), el('div', 'font-size:3.2mm;color:#4D5A63;', 'হাতপাখা · hatpakha.com'));
        sheet.append(head);
        if (st.namebox) sheet.append(el('div', 'display:flex;gap:8mm;margin-top:4mm;font-size:4.2mm;', 'নাম: ______________________________   তারিখ: ______________'));
        if (!list.length) { sheet.append(el('p', 'margin-top:8mm;font-size:5mm;color:#4D5A63;', 'লেখার ঘরে অক্ষর, শব্দ বা নাম লিখুন, বা তৈরি তালিকা বেছে নিন: এখানে পাতাটা দেখা যাবে।')); }
        for (const text of list) {
            const g = el('div', 'break-inside:avoid;page-break-inside:avoid;margin-top:4mm;');
            sheet.append(g);
            for (let i = 0; i < 1 + st.trace; i++) { const r = row(h, fs); g.append(r); fill(r, text, i === 0, fs); }
            for (let i = 0; i < st.blank; i++) g.append(row(h, fs));
        }
        fit();
        store.set('hp.sheet', st);
        store.set('hp.sheet.text', input.value);
    };
    // the preview shows the real sheet, scaled down to the box
    const fit = () => {
        const s = Math.min(1, (box.clientWidth - 16) / sheet.offsetWidth);
        scaleBox.style.transform = `scale(${s})`;
        scaleBox.style.height = sheet.offsetHeight * s + 'px';
        scaleBox.style.width = sheet.offsetWidth * s + 'px';
    };
    const redraw = () => { clearTimeout(timer); timer = setTimeout(draw, 150); };

    printOnly(() => sheet, () => st.paper);
    $('[data-print]').addEventListener('click', async () => {
        // D379 (UX review): an empty box printed a blank sheet; the grey hint in the box is not real text
        if (!(await items()).length) { input.focus(); $('[data-msg]').textContent = 'আগে লেখার ঘরে কিছু লিখুন, বা তৈরি তালিকা (স্বরবর্ণ, ব্যঞ্জনবর্ণ…) বেছে নিন।'; return; }
        await draw(); await document.fonts.ready; print();
    });

    input.value = store.get('hp.sheet.text', '');
    $('[data-title]').value = st.title;
    $('[data-namebox]').checked = st.namebox;
    $('[data-phonetic]').checked = st.phonetic;
    $('[data-trace]').value = String(st.trace);
    $('[data-blank]').value = String(st.blank);
    for (const [attr, key] of [['data-size', 'size'], ['data-style', 'style'], ['data-font', 'font'], ['data-paper', 'paper']]) {
        press(attr, st[key]);
        shRoot.querySelectorAll(`[${attr}]`).forEach((b) => b.addEventListener('click', () => { st[key] = b.getAttribute(attr); press(attr, st[key]); redraw(); }));
    }
    shRoot.querySelectorAll('[data-preset]').forEach((b) => b.addEventListener('click', () => {
        st.phonetic = false; $('[data-phonetic]').checked = false;
        input.value = b.dataset.preset.split(' ').join('\n');
        draw();
        $('[data-msg]').textContent = `${b.textContent} বসানো হয়েছে। চাইলে বদলে নিন।`;
    }));
    input.addEventListener('input', redraw);
    $('[data-title]').addEventListener('input', (e) => { st.title = e.target.value.trim(); redraw(); });
    $('[data-namebox]').addEventListener('change', (e) => { st.namebox = e.target.checked; redraw(); });
    $('[data-phonetic]').addEventListener('change', (e) => { st.phonetic = e.target.checked; input.lang = st.phonetic ? 'en' : 'bn'; redraw(); });
    $('[data-trace]').addEventListener('change', (e) => { st.trace = +e.target.value; redraw(); });
    $('[data-blank]').addEventListener('change', (e) => { st.blank = +e.target.value; redraw(); });
    addEventListener('resize', fit);
    document.fonts.ready.then(draw);
    draw();
}

// D380: the newer tools keep their code in their own file, fetched only on their own page; they get the shared helpers
const ownTools = {
    resizer: () => import('./tools/resizer-page.js'),
    gpa: () => import('./tools/gpa-page.js'),
    invitation: () => import('./tools/invitation-page.js'),
    land: () => import('./tools/land-page.js'),
    // D393: the English printables, for the USA
    'us-calendar': () => import('./tools/us-calendar-page.js'),
    'us-gpa': () => import('./tools/us-gpa-page.js'),
    'name-tracing': () => import('./tools/name-tracing-page.js'),
    passport: () => import('./tools/passport-page.js'),
    bingo: () => import('./tools/bingo-page.js'),
    'word-search': () => import('./tools/word-search-page.js'),
    pack: () => import('./tools/pack-page.js'),   // the activity packs (/valentines-day-activities/ and the rest)
    chart: () => import('./tools/chart-page.js'),   // the printable makers (/reward-chart-printable/, /certificate-maker-for-kids/ and the rest)
    'learn-sheet': () => import('./tools/learn-page.js'),   // the maths worksheets and teachers' forms (App\Support\KidsLearning)
    puzzle: () => import('./tools/puzzle-page.js'),   // the puzzle pages (/printable-mazes/, /color-by-number/, /word-scramble-maker/)
    dots: () => import('./tools/dots-page.js'),   // dot to dot and India's national-day drawing kits (/dot-to-dot-printables/, /republic-day-drawing/, /independence-day-drawing/)
    trace: () => import('./tools/trace-page.js'),   // tracing sheets: alphabet, letters, numbers, pre-writing, cutting, Hindi, Bengali (App\Support\TracingSheets)
    'classic-quiz': () => import('./tools/classic-quiz.js'),
    'first-lines': () => import('./tools/first-lines-page.js'),   // the English daily game /first-lines/
    coloring: () => import('./tools/coloring-page.js'),   // one illustrated coloring picture (/coloring-pages/{category}/{slug}/): its Print button
    'coloring-pack': () => import('./tools/coloring-pack-page.js'),   // D469: a whole category for a subscriber (/coloring-pages/{category}/all/)
    // D432
    raffle: () => import('./tools/raffle-page.js'),
    seating: () => import('./tools/seating-page.js'),
    application: () => import('./tools/application-page.js'),
};
const ownRoot = document.querySelector('[data-tool]');
if (ownRoot && ownTools[ownRoot.dataset.tool]) {
    ownTools[ownRoot.dataset.tool]().then((m) => m.init(ownRoot, { bn, store, used, copy, download, shareCanvas, printOnly, fontsReady }));
}
wireBench();
wirePrintablesList();   // D469

// D380 বাংলা ক্যালেন্ডার PDF: the layout and paper choice, and printing only the year's sheet
const calRoot = document.querySelector('[data-tool="calendar-pdf"]');
// D389: the page opens on West Bengal; with no calendar in the address, a reader whose last choice was Bangladesh, or
// whose device is on Bangladesh time, is moved to it once. A choice made in the form is remembered.
const calWhere = (() => {
    if (!calRoot) return false;
    const q = new URLSearchParams(location.search);
    calRoot.querySelector('form')?.addEventListener('submit', (e) => store.set('hp.calpdf.cal', e.target.cal.value));
    if (q.has('cal')) return false;
    let zone = '';
    try { zone = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) { /* old browser */ }
    const want = store.get('hp.calpdf.cal', '') || (['Asia/Dhaka', 'Asia/Dacca'].includes(zone) ? 'bd' : 'wb');
    if (want !== 'bd') return false;
    q.set('cal', 'bd');
    location.replace(location.pathname + '?' + q.toString());
    return true;
})();
if (calRoot && !calWhere) {
    const sheet = calRoot.querySelector('[data-cal-sheet]');
    const st = { layout: store.get('hp.calpdf.layout', 'one') === 'six' ? 'six' : 'one', paper: store.get('hp.calpdf.paper', 'a4') === 'letter' ? 'letter' : 'a4' };
    const press = () => {
        calRoot.querySelectorAll('[data-cal-layout]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.calLayout === st.layout)));
        calRoot.querySelectorAll('[data-cal-paper]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.calPaper === st.paper)));
        sheet.dataset.layout = st.layout;
    };
    calRoot.querySelectorAll('[data-cal-layout]').forEach((b) => b.addEventListener('click', () => { st.layout = b.dataset.calLayout; store.set('hp.calpdf.layout', st.layout); press(); }));
    calRoot.querySelectorAll('[data-cal-paper]').forEach((b) => b.addEventListener('click', () => { st.paper = b.dataset.calPaper; store.set('hp.calpdf.paper', st.paper); press(); }));
    calRoot.querySelector('[data-cal-go]').addEventListener('click', async () => { await document.fonts.ready; print(); });
    calRoot.querySelector('[data-cal-tools]').hidden = !!calRoot.querySelector('[data-cal-none]');   // nothing checked yet: nothing to print (UX review)
    // D388: the designed sheets (a cover and a page per month, or six months to a page) come from the page's own
    // <template>; the logo and the display font are fetched now, so the print never waits for them
    const printCopy = () => {
        const out = calRoot.querySelector(`[data-cal-print="${st.layout}"]`).content.firstElementChild.cloneNode(true);
        out.dataset.paper = st.paper;
        // each page in its own "pc-sheet": on paper the page takes its height from the room that sheet really has, so
        // a browser that prints on another paper or with its own margins still gets one page per sheet (the view's styles)
        [...out.children].forEach((pg) => {
            const sheet = document.createElement('div');
            sheet.className = 'pc-sheet';
            pg.replaceWith(sheet);
            sheet.append(pg);
        });
        return out;
    };
    document.fonts?.load?.('400 1em Galada', 'বৈশাখ').catch(() => {});
    calRoot.querySelectorAll('template[data-cal-print]').forEach((t) => t.content.querySelectorAll('img').forEach((i) => { const im = new Image(); im.src = i.src; }));
    printOnly(printCopy, () => st.paper);
    press();
}

// D455: when the address holds the reader's own result (a date, a number, a birthday), "লিংক কপি" copies that address,
// so the friend opens the same answer. Runs before app.js reads data-copy (capture phase). Nothing is sent anywhere.
document.addEventListener('click', (e) => {
    const b = e.target.closest?.('[data-tool-share] [data-copy]');
    if (!b) return;
    const q = new URLSearchParams(location.search);
    if (['date', 'n', 'dob', 'sal', 'on'].some((k) => q.get(k))) {
        ['utm_source', 'utm_medium', 'utm_campaign', 'fbclid'].forEach((k) => q.delete(k));
        b.dataset.copy = location.origin + location.pathname + '?' + q.toString();
    }
}, true);
