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

    // ---- 1. Before layout: sharper pictures, a large first letter, an end mark --------------------------------------
    src.querySelectorAll('img').forEach((i) => {
        const a = i.getAttribute('src') || '';
        if (/\.w(480|960)\.webp$/.test(a)) { i.onerror = () => { i.onerror = null; i.src = a; }; i.src = a.replace(/\.w(480|960)\.webp$/, '.w1440.webp'); }
        i.removeAttribute('loading');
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
            .filter((p) => !p.closest('.op') && !p.classList.contains('serial-start') && p.textContent.trim());
        if (u.dataset.prose && paras[0] && paras[0].textContent.trim().length > 120) {
            const p = paras[0];
            p.classList.add('first');
            const w = document.createTreeWalker(p, NodeFilter.SHOW_TEXT);
            let n;
            while ((n = w.nextNode()) && !n.textContent.trim());
            if (n) {
                const t = n.textContent.replace(/^\s+/, '');
                const k = firstCluster(t);
                if (/[ঀ-৿A-Za-z]/.test(t[0])) {
                    const dc = document.createElement('span');
                    dc.className = 'dc';
                    dc.textContent = t.slice(0, k);
                    n.textContent = t.slice(k);
                    n.parentNode.insertBefore(dc, n);
                }
            }
        }
        const last = u.querySelector('[data-end]') || paras[paras.length - 1];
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
        if (lo === 0) return [null, el];
        const rest = el.cloneNode(false);
        rest.classList.add('cont');
        rest.classList.remove('first');
        tokens.slice(lo).forEach((t) => rest.appendChild(typeof t === 'string' ? document.createTextNode(t) : t.cloneNode(true)));
        while (rest.firstChild && ((rest.firstChild.nodeType === 3 && !rest.firstChild.textContent.trim()) || rest.firstChild.nodeName === 'BR')) rest.removeChild(rest.firstChild);
        return [build(lo), rest];
    };
    // A box of several blocks (a poem, a list) goes in block by block, each in a copy of its box.
    const expand = (el) => [...el.children].map((ch) => { const w = el.cloneNode(false); w.appendChild(ch.cloneNode(true)); return w; });

    const flow = (u) => {
        const section = u.dataset.section || '';
        const head = u.dataset.head;
        const room = cur ? cur.box.clientHeight - used() : 0;
        let orn = null;
        if (!cur || (cur.box.children.length && (u.dataset.new === 'page' || room < cur.box.clientHeight * 0.4))) newPage(head, section);
        else if (cur.box.children.length) {
            orn = document.createElement('div');
            orn.className = 'next';
            orn.innerHTML = '<svg class="orn" viewBox="0 0 40 22" aria-hidden="true"><path d="M20 21 L2 9 A20 20 0 0 1 38 9 Z" fill="none" stroke="#000000" stroke-width="1.6"/><path d="M20 21 L10 3 M20 21 L20 1 M20 21 L30 3" stroke="#000000" stroke-width="1.4"/></svg>';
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
        label('pr-cover', 'প্রচ্ছদ (রঙিন, আলাদা PDF): সামনে আর পেছনে');
        row('pr-cover', covers.map((c) => { const pg = document.createElement('div'); pg.className = 'pg cv'; pg.innerHTML = c.innerHTML; return pg; }));
        label('pr-inside', 'ভেতরের পাতা (সাদা-কালো): ' + bn.format(pages.length) + ' পাতা');
        row('pr-inside', [pages[0].pg]);
        for (let i = 1; i < pages.length; i += 2) row('pr-inside', pages.slice(i, i + 2).map((p) => p.pg));

        // The panel
        const over = pages.length > max;
        status.innerHTML = '';
        const say = (html, cls) => { const p = document.createElement('p'); if (cls) p.className = cls; p.innerHTML = html; status.appendChild(p); };
        say('ভেতরের পাতা: <b>' + bn.format(pages.length) + '</b> (লেখা ও সূচি ' + bn.format(content) + ', হাতপাখার খবর ' + bn.format(pad) + ')', 'pr-big');
        if (over) say('সীমা ' + bn.format(max) + ' পাতা। আরও ' + bn.format(pages.length - max) + ' পাতা কমাতে হবে: নিচের তালিকা দেখে একটি লেখা ডেস্কে সংখ্যা থেকে সরান, তারপর এই পাতা আবার খুলুন।', 'pr-over');
        else say('ছাপার ফর্মে: Number of pages <b>' + pages.length + '</b> · A5 · Saddle Stitched · Plain Natural Shade · B&amp;W interior (colored cover).', 'pr-ok');
        say('দুটি PDF লাগবে। বোতাম চাপুন → গন্তব্য "Save as PDF" → Margins "None" → "Background graphics" চালু → Save।');
        const btns = document.createElement('p');
        [['pr-in', '১. ভেতরের পাতা (সাদা-কালো) PDF', 'pr-only-inside'], ['pr-cv', '২. প্রচ্ছদ (রঙিন) PDF', 'pr-only-cover']].forEach(([cls, text, only]) => {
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
    };

    // Measure only with the real fonts and the pictures' real sizes.
    const faces = ['400 14px "Noto Serif Bengali"', '700 14px "Noto Serif Bengali"', '600 14px "Anek Bangla"', '700 14px "Anek Bangla"', '800 14px "Anek Bangla"', '400 14px "Galada"'];
    const fonts = document.fonts ? Promise.all(faces.map((f) => document.fonts.load(f, 'অক').catch(() => null))).then(() => document.fonts.ready) : Promise.resolve();
    const pics = Promise.all([...src.querySelectorAll('img')].map((i) => (i.complete && i.naturalWidth ? null : new Promise((r) => { i.addEventListener('load', r, { once: true }); i.addEventListener('error', () => setTimeout(r, 1500), { once: true }); }))));
    Promise.all([fonts, pics]).then(make);
})();
