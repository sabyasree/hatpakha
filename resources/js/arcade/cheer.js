/* D505: the cheer of a won round: one short burst of confetti over the result sheet, in the logo's colours.
   Fetched by the shell while the first round is played (so it is there offline too); never run under reduced motion,
   never on a lost or a modest round. A small canvas that removes itself: nothing stays on the page. */

export const burst = (host, count, P) => {
    const box = host.getBoundingClientRect();
    if (!box.width || host.querySelector('.hp-arc-confetti')) return;
    const dpr = Math.min(2, window.devicePixelRatio || 1), W = box.width, H = Math.min(box.height, 560);
    const cv = document.createElement('canvas');
    cv.className = 'hp-arc-confetti';
    cv.setAttribute('aria-hidden', 'true');
    cv.width = W * dpr; cv.height = H * dpr;
    cv.style.height = H + 'px';
    host.prepend(cv);
    const g = cv.getContext('2d'), colours = [P.red, P.sky, P.peach, P.pink, P.skyLight, P.paper];
    const bits = [...Array(count).keys()].map((i) => {
        const a = -Math.PI / 2 + (Math.random() - .5) * 2.4, v = 260 + Math.random() * 420;
        return { x: W / 2 + (Math.random() - .5) * 60, y: Math.min(H * .42, 210), vx: Math.cos(a) * v, vy: Math.sin(a) * v, w: 6 + Math.random() * 7, h: 4 + Math.random() * 5, r: Math.random() * 6, vr: (Math.random() - .5) * 12, c: colours[i % colours.length], k: i % 3 };
    });
    let last = 0, t = 0;
    const frame = (now) => {
        const dt = last ? Math.min(.04, (now - last) / 1000) : 0;
        last = now; t += dt;
        g.setTransform(dpr, 0, 0, dpr, 0, 0);
        g.clearRect(0, 0, W, H);
        g.globalAlpha = Math.max(0, Math.min(1, (1.9 - t) / .5));
        for (const b of bits) {
            b.vy += 900 * dt; b.vx *= 1 - 1.2 * dt; b.x += b.vx * dt; b.y += b.vy * dt; b.r += b.vr * dt;
            g.save(); g.translate(b.x, b.y); g.rotate(b.r); g.fillStyle = b.c;
            if (b.k === 0) g.fillRect(-b.w / 2, -b.h / 2, b.w, b.h);
            else if (b.k === 1) { g.beginPath(); g.arc(0, 0, b.h / 1.6, 0, 7); g.fill(); }
            else { g.beginPath(); g.moveTo(0, -b.w / 2); g.lineTo(b.w / 2, b.w / 2); g.lineTo(-b.w / 2, b.w / 2); g.fill(); }
            g.restore();
        }
        if (t < 1.9 && cv.isConnected) requestAnimationFrame(frame); else cv.remove();
    };
    requestAnimationFrame(frame);
};
