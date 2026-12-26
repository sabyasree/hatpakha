/* "আমার লেখা হাতপাখায়" (2026-11-12): a piece's picture card, drawn on a canvas in the browser so Bengali letters are
   joined correctly. Logo palette only. Nothing leaves the phone until the writer shares it.
   D374: four sizes (post 4:5, square, tall 9:16 with the piece's cover, wide 1.91:1), for the dialog on "আমার পাঠক"
   and for the share-kit page /chhobi/{post}/. */
(function () {
    const tg = (t) => (window.hpTag ? window.hpTag(t) : t);   // D520: the page's hashtags on the last line (partials/share-tags)
    const SIZES = { post: [1080, 1350], square: [1080, 1080], tall: [1080, 1920], wide: [1200, 630] };
    const logo = new Image();
    logo.src = '/images/app/icon-192.png';
    const covers = {};
    const loadCover = (src) => covers[src] ??= new Promise((res) => {
        if (!src) return res(null);
        const im = new Image();
        im.onload = () => res(im); im.onerror = () => res(null); im.src = src;
    });

    const wrap = (ctx, text, font, maxW, maxLines) => {
        ctx.font = font;
        const words = String(text).split(/\s+/), lines = [];
        let line = '';
        for (const w of words) {
            const t = line ? line + ' ' + w : w;
            if (ctx.measureText(t).width > maxW && line) { lines.push(line); line = w; } else line = t;
        }
        if (line) lines.push(line);
        if (lines.length > maxLines) { lines.length = maxLines; lines[maxLines - 1] = lines[maxLines - 1].replace(/\s*\S*$/, '') + '…'; }
        return lines;
    };

    // object-fit: cover, with rounded corners and a navy edge
    const photo = (ctx, im, x, y, w, h, r) => {
        const s = Math.max(w / im.naturalWidth, h / im.naturalHeight), sw = w / s, sh = h / s;
        ctx.save(); ctx.beginPath(); ctx.roundRect(x, y, w, h, r); ctx.clip();
        ctx.drawImage(im, (im.naturalWidth - sw) / 2, (im.naturalHeight - sh) / 2, sw, sh, x, y, w, h);
        ctx.restore();
        ctx.lineWidth = 6; ctx.strokeStyle = '#13212C'; ctx.beginPath(); ctx.roundRect(x, y, w, h, r); ctx.stroke();
    };

    const draw = async (cv, d, kind = 'post') => {
        const [W, H] = SIZES[kind] || SIZES.post;
        cv.width = W; cv.height = H;
        const ctx = cv.getContext('2d');
        // the Bengali and the Latin parts of the font (writers' names, hatpakha.com) are separate files
        await Promise.all(['800 90px "Anek Bangla"', '700 44px "Anek Bangla"'].map((f) => document.fonts?.load(f, 'বাংলা hatpakha.com')));
        const cover = (kind === 'tall' || kind === 'wide') ? await loadCover(d.cover) : null;
        const wide = kind === 'wide';
        ctx.fillStyle = '#FFFBF4'; ctx.fillRect(0, 0, W, H);
        // the fan in the corner
        const r = Math.min(W, H) * (wide ? 0.5 : 0.52), cx = W + 40, cy = H + 40;
        for (let i = 0; i < 26; i++) {
            ctx.beginPath(); ctx.moveTo(cx, cy);
            ctx.arc(cx, cy, r, Math.PI + i * (Math.PI / 2 / 26), Math.PI + (i + 1) * (Math.PI / 2 / 26));
            ctx.closePath(); ctx.fillStyle = i % 2 ? '#F08D90' : '#CB1B32'; ctx.fill();
        }
        ctx.beginPath(); ctx.arc(cx, cy, r * 0.3, 0, Math.PI * 2); ctx.fillStyle = '#EFC08D'; ctx.fill();
        // band
        const bh = wide ? 120 : kind === 'square' ? 170 : 190, px = wide ? 64 : 80;
        ctx.fillStyle = '#13212C'; ctx.fillRect(0, 0, W, bh);
        ctx.fillStyle = '#FFFBF4'; ctx.font = `700 ${Math.round(bh * 0.3)}px "Anek Bangla"`; ctx.textBaseline = 'middle';
        ctx.fillText('আমার লেখা হাতপাখায়', px, bh / 2 + 4);
        const lg = Math.round(bh * 0.63);
        if (logo.complete && logo.naturalWidth) ctx.drawImage(logo, W - px - lg, (bh - lg) / 2, lg, lg);
        // the cover sits to the right on the wide card
        let textW = W - 2 * px;
        if (wide && cover) { const cw = Math.round(W * 0.36); photo(ctx, cover, W - px - cw, bh + 40, cw, H - bh - 80, 24); textW = W - 3 * px - cw; }
        // section, title, writer
        let y = bh + (wide ? 80 : 140);
        if (kind === 'tall' && !cover) y = Math.round(H * 0.3);   // no cover: the words sit lower, not under the band
        if (d.section) {
            const fs = wide ? 32 : 40;
            ctx.font = `700 ${fs}px "Anek Bangla"`;
            const sw = ctx.measureText(d.section).width + fs * 1.4;
            ctx.fillStyle = '#CB1B32'; ctx.beginPath(); ctx.roundRect(px, y - fs, sw, fs * 1.9, fs * 0.95); ctx.fill();
            ctx.fillStyle = '#FFFFFF'; ctx.fillText(d.section, px + fs * 0.7, y);
            y += wide ? 70 : 110;
        }
        let size = { post: 104, square: 92, tall: 112, wide: 72 }[kind] || 104;
        const maxLines = kind === 'square' || wide ? 3 : 4;
        let lines = wrap(ctx, d.title, `800 ${size}px "Anek Bangla"`, textW, maxLines);
        while (lines.length > maxLines - 1 && size > (wide ? 52 : 72)) { size -= 8; lines = wrap(ctx, d.title, `800 ${size}px "Anek Bangla"`, textW, maxLines); }
        ctx.fillStyle = '#13212C'; ctx.font = `800 ${size}px "Anek Bangla"`; ctx.textBaseline = 'alphabetic';
        lines.forEach((l) => { y += size * 1.25; ctx.fillText(l, px, y); });
        y += wide ? 64 : 90;
        if (d.by) {
            ctx.fillStyle = '#4D5A63'; ctx.font = `700 ${wide ? 40 : 50}px "Anek Bangla"`;
            ctx.fillText('— ' + d.by, px, y);
        }
        // the tall card (status, story) carries the cover under the words (owner OK, D374)
        if (kind === 'tall' && cover) {
            const top = y + 70, h = Math.min(820, H - top - 300);
            if (h > 240) photo(ctx, cover, px, top, W - 2 * px, h, 32);
        }
        // footer: tell a reader how to find the piece, not just the site (UX review)
        ctx.fillStyle = '#4D5A63'; ctx.font = `700 ${wide ? 28 : 36}px "Anek Bangla"`;
        ctx.fillText('পুরো লেখাটি পড়ুন', px, H - (wide ? 84 : 150));
        ctx.fillStyle = '#13212C'; ctx.font = `800 ${wide ? 40 : 50}px "Anek Bangla"`;
        ctx.fillText('hatpakha.com', px, H - (wide ? 36 : 88));
    };

    const blob = (cv) => new Promise((res) => cv.toBlob(res, 'image/png'));
    const fileName = (d, kind) => 'hatpakha-' + (d.title || 'lekha').slice(0, 30) + (kind && kind !== 'post' ? '-' + kind : '') + '.png';
    const download = async (cv, d, kind) => {
        const a = document.createElement('a');
        a.href = URL.createObjectURL(await blob(cv)); a.download = fileName(d, kind);
        document.body.append(a); a.click(); a.remove(); setTimeout(() => URL.revokeObjectURL(a.href), 2000);
    };
    const canShareFile = async (cv) => {
        try { return !!(navigator.canShare && navigator.canShare({ files: [new File([await blob(cv)], 'hatpakha.png', { type: 'image/png' })] })); } catch (e) { return false; }
    };
    const shareFile = async (cv, d, kind, text) => {
        try { await navigator.share({ files: [new File([await blob(cv)], fileName(d, kind), { type: 'image/png' })], text }); return true; } catch (e) { return false; }
    };
    const copy = async (text, msg, done) => {
        try { await navigator.clipboard.writeText(text); msg.textContent = done; } catch (e) { msg.textContent = text; }
    };

    // 1 · the dialog on "আমার পাঠক" (one size, as before)
    const dlg = document.querySelector('[data-card-dialog]');
    if (dlg) {
        const cv = dlg.querySelector('[data-card-canvas]'), msg = dlg.querySelector('[data-card-msg]');
        let current = null;
        document.querySelectorAll('[data-share-card]').forEach((b) => b.addEventListener('click', async () => {
            current = b.dataset; msg.textContent = '';
            dlg.showModal();
            await draw(cv, current, 'post');
            dlg.querySelector('[data-card-share]').hidden = !(await canShareFile(cv));
        }));
        dlg.querySelector('[data-card-close]').addEventListener('click', () => dlg.close());
        dlg.querySelector('[data-card-download]').addEventListener('click', async () => {
            await download(cv, current, 'post');
            msg.textContent = 'ছবিটি ফোনের গ্যালারি বা ডাউনলোড ফোল্ডারে রাখা হয়েছে।';
        });
        dlg.querySelector('[data-card-copy]').addEventListener('click', () => copy(current.url, msg, 'লিংক কপি হয়েছে।'));
        dlg.querySelector('[data-card-share]').addEventListener('click', () => shareFile(cv, current, 'post', tg(current.title + ' — ' + current.by + '\n' + current.url)));
    }

    // 2 · the share-kit page /chhobi/{post}/ (D374): pick a size, then share, download or copy
    const kit = document.querySelector('[data-kit]');
    if (kit) {
        const d = kit.dataset, cv = kit.querySelector('[data-kit-canvas]'), msg = kit.querySelector('[data-kit-msg]');
        const shareBtn = kit.querySelector('[data-kit-share]');
        let kind = SIZES[d.size] ? d.size : 'post';
        const pick = async (k) => {
            kind = k;
            kit.querySelectorAll('[data-kit-size]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.kitSize === k)));
            cv.setAttribute('aria-label', 'লেখার ছবি: ' + kit.querySelector(`[data-kit-size="${k}"]`).dataset.label);
            await draw(cv, d, k);
            msg.textContent = '';
        };
        kit.querySelectorAll('[data-kit-size]').forEach((b) => b.addEventListener('click', () => pick(b.dataset.kitSize)));
        pick(kind).then(async () => { shareBtn.hidden = !(await canShareFile(cv)); });
        shareBtn.addEventListener('click', async () => {
            // Instagram: the picture goes alone (links in Instagram posts do not open); the link is copied for the bio or a story's link sticker
            const ig = d.to === 'ig';
            if (ig) { try { await navigator.clipboard.writeText(d.igLink); } catch (e) {} }
            const ok = await shareFile(cv, d, kind, ig ? undefined : tg(d.text));
            if (ok && ig) msg.textContent = 'লিংকটি কপি করা আছে: ইনস্টাগ্রামের স্টোরিতে লিংক-স্টিকারে বা বায়োতে বসিয়ে দিন।';
        });
        kit.querySelector('[data-kit-download]').addEventListener('click', async () => {
            await download(cv, d, kind);
            msg.textContent = 'ছবিটি ফোনের গ্যালারি বা ডাউনলোড ফোল্ডারে রাখা হয়েছে।';
        });
        kit.querySelectorAll('[data-kit-copy]').forEach((b) => b.addEventListener('click', () => copy(b.dataset.kitCopy, msg, b.dataset.done)));
    }
})();
