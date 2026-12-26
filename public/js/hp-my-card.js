/* Part D: "আমার বছর" and "আমার সপ্তাহ": a person's own card, drawn on a canvas in the browser so Bengali letters are
   joined correctly (like hp-share-card.js). Logo palette only. Nothing leaves the phone until its owner shares it. */
(function () {
    const tg = (t) => (window.hpTag ? window.hpTag(t) : t);   // D520: the page's hashtags on the last line (partials/share-tags)
    const box = document.querySelector('[data-my-card]');
    if (!box) return;
    let d;
    try { d = JSON.parse(box.dataset.myCard); } catch (e) { return; }
    const cv = box.querySelector('[data-my-canvas]'), msg = box.querySelector('[data-my-msg]');
    const logo = new Image();
    logo.src = '/images/app/icon-192.png';
    const fit = (ctx, text, weight, size, maxW, min) => {
        do { ctx.font = `${weight} ${size}px "Anek Bangla"`; size -= 4; } while (ctx.measureText(text).width > maxW && size > min);
    };
    // D490: a line never runs over the fan. The room a line has is worked out from the fan's edge at the line's own
    // height (roomAt); a line still too long at its smallest size is cut at a word and ends in "…".
    const W = 1080, H = 1080, px = 80, FAN = { r: 380, cx: W + 40, cy: H + 40 }, GAP = 28;
    const roomAt = (y) => {   // y: the line's baseline; letters hang about 20px under it
        const dy = FAN.cy - (y + 20);
        const edge = dy < FAN.r ? FAN.cx - Math.sqrt(FAN.r * FAN.r - dy * dy) : W - px + GAP;
        return Math.min(W - 2 * px, edge - GAP - px);
    };
    const put = (ctx, text, weight, size, min, y) => {
        const room = roomAt(y);
        fit(ctx, text, weight, size, room, min);
        let t = String(text);
        if (ctx.measureText(t).width > room) {
            const words = t.split(' ');
            while (words.length > 1 && ctx.measureText(words.join(' ') + '…').width > room) words.pop();
            t = words.join(' ') + '…';
            while ([...t].length > 2 && ctx.measureText(t).width > room) t = [...t].slice(0, -2).join('') + '…';
        }
        ctx.fillText(t, px, y);
    };
    const draw = async () => {
        const ctx = cv.getContext('2d');
        await Promise.all(['800 90px "Anek Bangla"', '700 44px "Anek Bangla"'].map((f) => document.fonts?.load(f, 'বাংলা hatpakha.com')));
        if (!logo.complete) await new Promise((r) => { logo.onload = logo.onerror = r; setTimeout(r, 1500); });
        ctx.fillStyle = '#FFFBF4'; ctx.fillRect(0, 0, W, H);
        const { r, cx, cy } = FAN;   // the fan in the corner
        for (let i = 0; i < 26; i++) {
            ctx.beginPath(); ctx.moveTo(cx, cy);
            ctx.arc(cx, cy, r, Math.PI + i * (Math.PI / 2 / 26), Math.PI + (i + 1) * (Math.PI / 2 / 26));
            ctx.closePath(); ctx.fillStyle = i % 2 ? '#F08D90' : '#CB1B32'; ctx.fill();
        }
        ctx.beginPath(); ctx.arc(cx, cy, r * 0.3, 0, Math.PI * 2); ctx.fillStyle = '#EFC08D'; ctx.fill();
        ctx.fillStyle = '#13212C'; ctx.fillRect(0, 0, W, 170);
        ctx.fillStyle = '#FFFBF4'; ctx.textBaseline = 'middle';
        fit(ctx, d.title, 800, 60, W - 2 * px - 130, 36); ctx.fillText(d.title, px, 88);
        if (logo.naturalWidth) ctx.drawImage(logo, W - px - 106, 32, 106, 106);
        ctx.textBaseline = 'alphabetic';
        let y = 290;
        ctx.fillStyle = '#CB1B32'; fit(ctx, d.name, 800, 64, W - 2 * px, 40); ctx.fillText(d.name, px, y);
        y += 40;
        ctx.fillStyle = '#13212C';
        (d.lines || []).slice(0, 5).forEach((l) => { y += 96; put(ctx, l, 700, 54, 34, y); });
        ctx.fillStyle = '#4D5A63'; put(ctx, d.foot || '', 700, 38, 28, H - 140);
        ctx.fillStyle = '#13212C'; put(ctx, 'hatpakha.com', 800, 54, 40, H - 76);
    };
    const blob = () => new Promise((res) => cv.toBlob(res, 'image/png'));
    const file = async () => new File([await blob()], (d.file || 'hatpakha') + '.png', { type: 'image/png' });
    draw().then(async () => {
        try { box.querySelector('[data-my-share]').hidden = !(navigator.canShare && navigator.canShare({ files: [await file()] })); } catch (e) { /* no sharing here */ }
    });
    box.querySelector('[data-my-download]').addEventListener('click', async () => {
        const a = document.createElement('a');
        a.href = URL.createObjectURL(await blob()); a.download = (d.file || 'hatpakha') + '.png';
        document.body.append(a); a.click(); a.remove(); setTimeout(() => URL.revokeObjectURL(a.href), 2000);
        msg.textContent = 'ছবিটি ফোনের গ্যালারি বা ডাউনলোড ফোল্ডারে রাখা হয়েছে।';
    });
    box.querySelector('[data-my-share]').addEventListener('click', async () => {
        try { await navigator.share({ files: [await file()], text: tg(box.dataset.text) }); } catch (e) { /* closed */ }
    });
})();
