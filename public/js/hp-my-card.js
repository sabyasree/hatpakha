/* Part D: "আমার বছর" and "আমার সপ্তাহ": a person's own card, drawn on a canvas in the browser so Bengali letters are
   joined correctly (like hp-share-card.js). Logo palette only. Nothing leaves the phone until its owner shares it. */
(function () {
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
    const draw = async () => {
        const W = 1080, H = 1080, px = 80, ctx = cv.getContext('2d');
        await Promise.all(['800 90px "Anek Bangla"', '700 44px "Anek Bangla"'].map((f) => document.fonts?.load(f, 'বাংলা hatpakha.com')));
        if (!logo.complete) await new Promise((r) => { logo.onload = logo.onerror = r; setTimeout(r, 1500); });
        ctx.fillStyle = '#FFFBF4'; ctx.fillRect(0, 0, W, H);
        const r = 520, cx = W + 40, cy = H + 40;   // the fan in the corner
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
        (d.lines || []).slice(0, 5).forEach((l) => { y += 96; fit(ctx, l, 700, 54, W - 2 * px - 200, 34); ctx.fillText(l, px, y); });
        ctx.fillStyle = '#4D5A63'; ctx.font = '700 38px "Anek Bangla"'; ctx.fillText(d.foot || '', px, H - 140);
        ctx.fillStyle = '#13212C'; ctx.font = '800 54px "Anek Bangla"'; ctx.fillText('hatpakha.com', px, H - 76);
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
        try { await navigator.share({ files: [await file()], text: box.dataset.text }); } catch (e) { /* closed */ }
    });
})();
