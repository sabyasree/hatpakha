/* D402: the printed monthly issue, laid out into A5 pages for the printer (resources/views/issue-magazine.blade.php).
   Title page, imprint and contents first; then the editorial and the pieces, which flow on one after another: a new
   piece starts on the same page when at least 40% of it is free, otherwise on the next page. Paragraphs split between
   pages; a piece's opening (section rule, picture, title, writer) is never split. Running heads, folios in the outer
   corners, a large first letter, an end mark. The inside is padded to a multiple of four with Hatpakha's notices and
   checked against the page limit; the colour cover is its own file. */
(function () {
    const out = document.querySelector('[data-out]');
    const src = document.querySelector('[data-src]');
    const status = document.querySelector('[data-status]');
    if (!out || !src) return;
    const max = Number(out.dataset.max) || 48;
    const issue = out.dataset.issue || '';
    const bn = new Intl.NumberFormat('bn-BD');
    const units = [...src.querySelectorAll(':scope > [data-unit]')];
    const ORN = (document.querySelector('template[data-orn]') || {}).innerHTML || '';
    const LINE = 22;   // one text line: 16.5pt at 96 px an inch
    let missing = [];
    try { missing = JSON.parse(out.dataset.missing || '[]'); } catch (e) { missing = []; }

    // ---- 1. Before layout: sharper pictures, a large first letter, an end mark --------------------------------------
    src.querySelectorAll('img').forEach((i) => {
        const a = i.getAttribute('src') || '';
        if (/\.w(480|960)\.webp$/.test(a)) { i.onerror = () => { i.onerror = null; i.src = a; }; i.src = a.replace(/\.w(480|960)\.webp$/, '.w1440.webp'); }
        i.removeAttribute('loading');
    });
    // Typographer's quotes, and anything in square brackets is a placeholder the printer must never see.
    const holes = [];
    units.forEach((u) => {
        if (u.dataset.unit !== 'flow') return;
        const w = document.createTreeWalker(u, NodeFilter.SHOW_TEXT);
        let n;
        while ((n = w.nextNode())) {
            const t = n.textContent;
            if (t.indexOf('"') >= 0) n.textContent = t.replace(/"([^"\n]*)"/g, '\u201C$1\u201D').replace(/(^|[\s(\u2014])"/g, '$1\u201C').replace(/"/g, '\u201D');
            (n.textContent.match(/\[[^\]\n]{1,80}\]/g) || []).forEach((m) => holes.push([m, (u.querySelector('.ttl') || {}).textContent || '']));
        }
    });

    // The first letter with its vowel signs and joined letters (দী, ক্ষ, স্ত্র), never a broken cluster.
    const firstCluster = (t) => {
        let k = 1;
        while (k < t.length) {
            const c = t.charCodeAt(k);
            if ((c >= 0x981 && c <= 0x983) || c === 0x9BC || (c >= 0x9BE && c <= 0x9CD) || c === 0x9D7 || c === 0x200D) k++;
            else if (t.charCodeAt(k - 1) === 0x9CD) k++;
            else break;
        }
        return k;
    };
    units.forEach((u) => {
        if (u.dataset.unit !== 'flow' || !u.dataset.anchor) return;
        const paras = [...u.querySelectorAll(':scope > p, :scope > .poem-in > p, :scope > blockquote, :scope > ul > li, :scope > ol > li')]
            .filter((p) => !p.closest('.op') && !p.classList.contains('serial-start') && !p.classList.contains('sign') && p.textContent.trim());
        // A first letter only for a real opening paragraph, and never a cluster of three joined letters (স্ট্র্যা):
        // the magazine designer's rule; such a piece opens with a plain first line.
        if (u.dataset.prose && paras[0] && paras[0].textContent.trim().length > 250) {
            const p = paras[0];
            p.classList.add('first');
            const w = document.createTreeWalker(p, NodeFilter.SHOW_TEXT);
            let n;
            while ((n = w.nextNode()) && !n.textContent.trim());
            if (n) {
                const t = n.textContent.replace(/^\s+/, '');
                const k = firstCluster(t);
                const joins = (t.slice(0, k).match(/\u09CD/g) || []).length;
                if (/[ঀ-৿A-Za-z]/.test(t[0]) && joins < 2) {
                    const dc = document.createElement('span');
                    dc.className = 'dc';
                    dc.textContent = t.slice(0, k);
                    n.textContent = t.slice(k);
                    n.parentNode.insertBefore(dc, n);
                }
            }
        }
        const last = paras[paras.length - 1];
        if (last && u.dataset.anchor.startsWith('piece-')) {
            const e = document.createElement('span');
            e.className = 'end';
            e.textContent = '■';
            last.appendChild(e);
        }
    });

    // ---- 2. Pages ---------------------------------------------------------------------------------------------------
    const stage = document.createElement('div');
    stage.className = 'pr-src';
    document.body.appendChild(stage);
    const pages = [];
    let cur = null;
    const newPage = (head, section) => {
        const pg = document.createElement('div');
        pg.className = 'pg';
        const box = document.createElement('div');
        box.className = 'box';
        pg.appendChild(box);
        stage.appendChild(pg);
        cur = { pg, box, head: head !== 'none', section: section || '', opens: false, anchors: [] };
        pages.push(cur);
        return cur;
    };
    const fits = () => cur.box.scrollHeight <= cur.box.clientHeight + 1;
    const used = () => {
        const last = cur.box.lastElementChild;
        return last ? last.getBoundingClientRect().bottom - cur.box.getBoundingClientRect().top : 0;
    };

    // Split a paragraph: as many words (or poem lines) as fit stay, the rest goes on.
    const split = (el) => {
        const tokens = [];
        el.childNodes.forEach((n) => {
            if (n.nodeType === 3) n.textContent.split(/(\s+)/).forEach((t) => { if (t) tokens.push(t); });
            else tokens.push(n.cloneNode(true));
        });
        const build = (k) => {
            const c = el.cloneNode(false);
            tokens.slice(0, k).forEach((t) => c.appendChild(typeof t === 'string' ? document.createTextNode(t) : t.cloneNode(true)));
            return c;
        };
        let lo = 0, hi = tokens.length;
        while (lo < hi) {
            const mid = Math.ceil((lo + hi) / 2);
            const c = build(mid);
            cur.box.appendChild(c);
            const ok = fits();
            cur.box.removeChild(c);
            if (ok) lo = mid; else hi = mid - 1;
        }
        // Never one line alone: at least two lines stay on this page and at least two go on (else the whole paragraph moves)
        const tall = (k, from) => {
            const c = el.cloneNode(false);
            tokens.slice(from || 0, k).forEach((t) => c.appendChild(typeof t === 'string' ? document.createTextNode(t) : t.cloneNode(true)));
            cur.box.appendChild(c);
            const h = c.getBoundingClientRect().height;
            cur.box.removeChild(c);
            return h;
        };
        if (lo > 0 && lo < tokens.length) {
            if (tall(tokens.length, lo) < LINE * 1.8) {   // one line would go on alone: a whole line goes with it
                const lines = Math.round(tall(lo) / LINE);
                if (lines - 1 < 2) lo = 0;
                else {
                    let a = 0, b = lo;
                    while (a < b) { const m = Math.ceil((a + b) / 2); if (tall(m) <= (lines - 1) * LINE + LINE * 0.5) a = m; else b = m - 1; }
                    lo = a;
                }
            }
            if (lo > 0 && tall(lo) < LINE * 1.8) lo = 0;
        }
        if (lo === 0) return [null, el];
        const rest = el.cloneNode(false);
        rest.classList.add('cont');
        rest.classList.remove('first');
        tokens.slice(lo).forEach((t) => rest.appendChild(typeof t === 'string' ? document.createTextNode(t) : t.cloneNode(true)));
        while (rest.firstChild && ((rest.firstChild.nodeType === 3 && !rest.firstChild.textContent.trim()) || rest.firstChild.nodeName === 'BR')) rest.removeChild(rest.firstChild);
        const kept = build(lo);
        kept.classList.add('brk');
        return [kept, rest];
    };
    // A box of several blocks (a poem, a list) goes in block by block, each in a copy of its box.
    const expand = (el) => [...el.children].map((ch) => { const w = el.cloneNode(false); w.appendChild(ch.cloneNode(true)); return w; });

    const flow = (u) => {
        const section = u.dataset.section || '';
        const head = u.dataset.head;
        const room = cur ? cur.box.clientHeight - used() : 0;
        let orn = null;
        const need = u.dataset.new === 'section' ? 0.6 : 0.4;   // a new section wants most of a page, a piece 40%
        if (!cur || (cur.box.children.length && (u.dataset.new === 'page' || room < cur.box.clientHeight * need))) newPage(head, section);
        else if (cur.box.children.length) {
            orn = document.createElement('div');
            orn.className = 'next';
            orn.innerHTML = ORN;
            cur.box.appendChild(orn);
        }
        const wrap = (el) => { if (!u.classList.contains('poem')) return el; const w = document.createElement('div'); w.className = 'poem'; w.appendChild(el); return w; };
        const queue = [...u.children].map((c) => c.cloneNode(true));
        let first = true;
        while (queue.length) {
            const el = queue.shift();
            const node = wrap(el);
            cur.box.appendChild(node);
            if (fits()) {
                if (first && u.dataset.anchor) { if (!orn && cur.box.children.length === 1) cur.opens = true; cur.anchors.push(u.dataset.anchor); if (!cur.section) cur.section = section; }
                first = false;
                continue;
            }
            cur.box.removeChild(node);
            if (first && orn && cur.box.lastElementChild === orn) { cur.box.removeChild(orn); orn = null; }
            if (cur.box.children.length === 0) {   // nothing fits even on an empty page: place it anyway
                cur.box.appendChild(node);
                if (first && u.dataset.anchor) { cur.opens = true; cur.anchors.push(u.dataset.anchor); }
                first = false;
                continue;
            }
            const container = /^(DIV|UL|OL|BLOCKQUOTE)$/.test(el.nodeName) && !el.classList.contains('op') && !el.classList.contains('serial-end') && el.children.length > 1
                && [...el.childNodes].every((n) => n.nodeType !== 3 || !n.textContent.trim());
            if (!first && container) { queue.unshift(...expand(el)); continue; }
            const splittable = !first && /^(P|LI|BLOCKQUOTE)$/.test(el.nodeName) && !el.querySelector('img') && el.textContent.trim().length > 0;
            if (splittable) {
                const [head2, rest] = split(el);
                if (head2) cur.box.appendChild(wrap(head2));
                if (rest) queue.unshift(rest);
            } else queue.unshift(el);
            newPage(head, section);
        }
    };

    const fixed = (u) => {
        newPage('none', '');
        cur.box.innerHTML = u.innerHTML;
        if (u.dataset.anchor) cur.anchors.push(u.dataset.anchor);   // D523: the house page has its line in the contents
    };

    const notes = (list) => {
        newPage('', '');
        const k = document.createElement('p');
        k.className = 'kick';
        k.style.marginBottom = '4mm';
        k.textContent = 'হাতপাখার খবর';
        cur.box.appendChild(k);
        list.forEach((n) => cur.box.appendChild(n.firstElementChild.cloneNode(true)));
        cur.section = 'হাতপাখার খবর';
    };

    const make = () => {
        const covers = units.filter((u) => u.dataset.unit === 'cover');
        const noteUnits = units.filter((u) => u.dataset.unit === 'note');
        units.forEach((u) => { if (u.dataset.unit === 'page') fixed(u); else if (u.dataset.unit === 'flow') flow(u); });
        const content = pages.length;
        const total = Math.ceil(content / 4) * 4;
        const pad = total - content;
        if (pad === 1) notes(noteUnits);
        if (pad === 2) { notes(noteUnits.slice(0, 1)); notes(noteUnits.slice(1)); }
        if (pad === 3) noteUnits.forEach((n) => notes([n]));
        if (pad === 0 && cur && cur.box.clientHeight - used() > cur.box.clientHeight * 0.35) {   // a mostly empty last page: Hatpakha's notices fill it
            for (const n of noteUnits) {
                const el = n.firstElementChild.cloneNode(true);
                cur.box.appendChild(el);
                if (!fits()) { cur.box.removeChild(el); break; }
            }
        }

        // Running heads, folios, contents numbers
        const at = {};
        pages.forEach((p, i) => {
            const n = i + 1;
            p.pg.classList.add(n % 2 ? 'R' : 'L');
            p.anchors.forEach((a) => { if (!(a in at)) at[a] = n; });
            if (!p.section && i > 0) p.section = pages[i - 1].section;
            if (p.head && !p.opens && (p.section || n % 2 === 0)) {
                const rh = document.createElement('div');
                rh.className = 'rh';
                rh.textContent = n % 2 === 0 ? 'হাতপাখা · ' + issue : p.section;
                p.pg.appendChild(rh);
            }
            if (n > 1) {
                const fo = document.createElement('div');
                fo.className = 'fo';
                fo.textContent = bn.format(n);
                p.pg.appendChild(fo);
            }
        });
        pages.forEach((p) => p.pg.querySelectorAll('[data-pn]').forEach((s) => { if (s.dataset.pn in at) s.textContent = bn.format(at[s.dataset.pn]); }));

        // On screen: the cover, then the inside as spreads (page 1 alone, as in the printed book)
        stage.remove();
        out.innerHTML = '';
        const label = (cls, text) => { const l = document.createElement('p'); l.className = 'pr-label ' + cls; l.textContent = text; out.appendChild(l); };
        const row = (cls, list) => { const r = document.createElement('div'); r.className = 'pr-spreads ' + cls; list.forEach((x) => r.appendChild(x)); out.appendChild(r); };
        // a picture's cut-out shape is found by its id, and one inside a hidden cover does not work: every copy gets its own
        const ownIds = (pg, end) => pg.querySelectorAll('[id]').forEach((e) => { const id = e.id; e.id = id + end; pg.querySelectorAll('*').forEach((n) => [...n.attributes].forEach((t) => { if (t.value.includes('#' + id)) n.setAttribute(t.name, t.value.replace(new RegExp('#' + id + '(?![\\w-])', 'g'), '#' + id + end)); })); });
        const spreads = (cls, end) => covers.map((c) => { const el = c.firstElementChild.cloneNode(true); if (cls) el.classList.add(cls); ownIds(el, end); return el; });
        label('pr-cover pr-s2p', 'প্রচ্ছদ (রঙিন, আলাদা PDF), Send2Print-এর মাপ: পেছন | সামনে, একটি পাতায়, চারদিকে ৩ মিমি বাড়তি (bleed) · ৩০২ × ২১৬ মিমি');
        row('pr-cover pr-s2p', spreads('s2p', '-s'));
        row('pr-cover pr-pothi', spreads('', '-p'));   // Pothi's measure, 12.06 × 8.67 in: only from its own button
        // the front's own colour runs on into the bleed
        out.querySelectorAll('[data-bleed]').forEach((f) => { const cv = f.querySelector('.hp-cv'); if (cv) f.style.background = getComputedStyle(cv).backgroundColor; });
        // D530: the cover as single A5 pages, for the file with everything together
        const single = (sel) => { const el = covers[0] && covers[0].querySelector(sel); if (!el) return; const pg = document.createElement('div'); pg.className = 'pg cv'; pg.appendChild(el.cloneNode(true)); ownIds(pg, '-w'); row('pr-whole', [pg]); };
        single('[data-bleed] .hp-cv');
        label('pr-inside', 'ভেতরের পাতা (সাদা-কালো): ' + bn.format(pages.length) + ' পাতা');
        row('pr-inside', [pages[0].pg]);
        for (let i = 1; i < pages.length; i += 2) row('pr-inside', pages.slice(i, i + 2).map((p) => p.pg));
        single('.back');

        // The panel
        const over = pages.length > max;
        status.innerHTML = '';
        const esc = (t) => String(t).replace(/[&<>"]/g, (ch) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ch]));
        const say = (html, cls) => { const p = document.createElement('p'); if (cls) p.className = cls; p.innerHTML = html; status.appendChild(p); };
        say('ভেতরের পাতা: <b>' + bn.format(pages.length) + '</b> (লেখা, সূচি ও "হাতপাখায় আরও যা আছে" পাতা ' + bn.format(content) + ', হাতপাখার খবর ' + bn.format(pad) + ')', 'pr-big');
        if (over) say('সীমা ' + bn.format(max) + ' পাতা। আরও ' + bn.format(pages.length - max) + ' পাতা কমাতে হবে: নিচের তালিকা দেখে একটি লেখা ডেস্কে সংখ্যা থেকে সরান, তারপর এই পাতা আবার খুলুন।', 'pr-over');
        else if (content < max - 3) say('এখন ' + bn.format(pages.length) + ' পাতা; লক্ষ্য ' + bn.format(max) + '। আরও প্রায় ' + bn.format(max - pages.length) + ' পাতার লেখা ধরবে: ডেস্কে এই সংখ্যার "লেখা বদলান" খুলুন, সেখানে এআই সম্পাদকের বাছাই করা ভালো লেখা বসানো থাকবে।', 'pr-warn');
        if (!over) say('ছাপার ফর্মে: Number of pages <b>' + pages.length + '</b> · A5 (148 × 210 mm) · Stapled / Saddle Stitched (Center Pin) · Natural Shade 75 GSM · B&amp;W interior, colour cover.', 'pr-ok');
        if (holes.length) say('<b>ছাপার আগে ঠিক করুন:</b> লেখায় বন্ধনীর ভেতরে জায়গা-রাখা কথা আছে, ছাপায় এমন যাবে না।<ul>' + holes.map(([m, t]) => '<li>' + esc(t.trim()) + ': ' + esc(m) + '</li>').join('') + '</ul>', 'pr-warn');
        if (missing.length) say('<b>ছাপার আগে দরকার</b> (ডেস্কে সংখ্যা → ছাপা → দাম ও ছাপার তথ্য):<ul>' + missing.map((m) => '<li>' + esc(m) + '</li>').join('') + '</ul>', 'pr-warn');
        say('ছাপাখানায় দিন ১ আর ২, দুটি আলাদা PDF; প্রচ্ছদ নিন সেই ছাপাখানার মাপে (Send2Print বা Pothi)। পুরো পত্রিকা এক ফাইলে চাইলে ৩ (সামনের প্রচ্ছদ, ভেতরের পাতা, পেছনের প্রচ্ছদ)। বোতাম চাপুন → গন্তব্য "Save as PDF" → Margins "None" → "Background graphics" চালু → Save।');
        const btns = document.createElement('p');
        [['pr-in', '১. ভেতরের পাতা (সাদা-কালো) PDF', 'pr-only-inside'], ['pr-cv', '২. প্রচ্ছদ (রঙিন) PDF · Send2Print', 'pr-only-cover'], ['pr-al', '৩. সব একসঙ্গে (প্রচ্ছদ ও ভেতর) PDF', 'pr-only-all'], ['pr-po', 'প্রচ্ছদ PDF · Pothi-র মাপ', 'pr-only-pothi']].forEach(([cls, text, only]) => {
            const b = document.createElement('button');
            b.type = 'button'; b.className = cls; b.textContent = text;
            b.addEventListener('click', () => { document.body.classList.add(only); window.print(); document.body.classList.remove(only); });
            btns.appendChild(b);
        });
        status.appendChild(btns);
        const rows = Object.entries(at).filter(([a]) => a.startsWith('piece-')).sort((a, b) => a[1] - b[1]);
        const d = document.createElement('details');
        if (over) d.open = true;
        d.innerHTML = '<summary>কোন লেখা কোন পাতায়</summary><table><tbody></tbody></table>';
        rows.forEach(([a, n], i) => {
            const u = units.find((x) => x.dataset.anchor === a);
            const t = u ? (u.querySelector('.ttl') || {}).textContent || '' : a;
            const next = rows[i + 1] ? rows[i + 1][1] : content + 1;
            const tr = document.createElement('tr');
            tr.innerHTML = '<td></td><td></td>';
            tr.children[0].textContent = t.trim();
            tr.children[1].textContent = 'পাতা ' + bn.format(n) + ' · প্রায় ' + bn.format(Math.max(1, next - n)) + ' পাতা';
            d.querySelector('tbody').appendChild(tr);
        });
        status.appendChild(d);
        out.dataset.pages = String(pages.length);
        out.dataset.over = over ? '1' : '0';
        out.dataset.holes = String(holes.length);
    };

    // Measure only with the real fonts and the pictures' real sizes.
    const faces = ['400 14px "Noto Serif Bengali"', '700 14px "Noto Serif Bengali"', '600 14px "Anek Bangla"', '700 14px "Anek Bangla"', '800 14px "Anek Bangla"', '400 14px "Galada"'];
    const fonts = document.fonts ? Promise.all(faces.map((f) => document.fonts.load(f, 'অক').catch(() => null))).then(() => document.fonts.ready) : Promise.resolve();
    const pics = Promise.all([...src.querySelectorAll('img')].map((i) => (i.complete && i.naturalWidth ? null : new Promise((r) => { i.addEventListener('load', r, { once: true }); i.addEventListener('error', () => setTimeout(r, 1500), { once: true }); }))));
    Promise.all([fonts, pics]).then(make);
})();
