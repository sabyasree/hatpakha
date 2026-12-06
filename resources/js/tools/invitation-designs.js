// D387 নিমন্ত্রণপত্র: the eight designs, each drawn entirely with canvas paths and gradients (no image files, no
// borrowed artwork). Logo palette only (docs/DESIGN.md; tests/js/invitation.check.mjs reads this file for hex values):
// peach and peach-deep stand in for gold; light text only on red or navy.
// A design: bg(g, W, H, t) draws everything behind the words; box(W, H) is where the words go; ink holds their colours.

export const C = {
    red: '#CB1B32', redDeep: '#B0162B', redDark: '#7A1022', navy: '#13212C',
    sky: '#2DAAE2', skyLight: '#7CCBEE', skyDeep: '#1A86C2', skyNight: '#12304A', skyTint: '#DDF1FA',
    pink: '#F08D90', peach: '#EFC08D', peachLight: '#FBEBD8', peachDeep: '#E39A6A',
    paper: '#FFFBF4', ink2: '#4D5A63', rule: '#E8DCCB', white: '#FFFFFF',
};
const TAU = Math.PI * 2;
/** a palette colour, see-through */
export const rgba = (hex, a) => { const n = parseInt(hex.slice(1), 16); return `rgba(${n >> 16},${(n >> 8) & 255},${n & 255},${a})`; };
/** the same "random" every time, so a card looks the same when it is drawn again */
const rng = (seed) => () => { seed |= 0; seed = (seed + 0x6D2B79F5) | 0; let t = Math.imul(seed ^ (seed >>> 15), 1 | seed); t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t; return ((t ^ (t >>> 14)) >>> 0) / 4294967296; };

// ---------- small drawing parts ----------
/** a pointed petal from (x, y) outwards at angle a; adds to the current path */
const petalPath = (g, x, y, len, wid, a) => {
    const c = Math.cos(a); const s = Math.sin(a);
    const mx = x + c * len / 2; const my = y + s * len / 2; const px = -s * wid; const py = c * wid;
    g.moveTo(x, y); g.quadraticCurveTo(mx + px, my + py, x + c * len, y + s * len); g.quadraticCurveTo(mx - px, my - py, x, y);
};
const fillPath = (g, color, build) => { g.beginPath(); build(); g.fillStyle = color; g.fill(); };
const strokePath = (g, color, lw, build) => { g.beginPath(); build(); g.strokeStyle = color; g.lineWidth = lw; g.stroke(); };
const dot = (g, x, y, r) => { g.moveTo(x + r, y); g.arc(x, y, r, 0, TAU); };
/** n petals round a centre, starting at angle rot */
const ring = (g, cx, cy, r, n, len, wid, color, rot = 0, stroke = 0) => {
    const build = () => { for (let i = 0; i < n; i++) { const a = rot + i * TAU / n; petalPath(g, cx + Math.cos(a) * r, cy + Math.sin(a) * r, len, wid, a); } };
    if (stroke) strokePath(g, color, stroke, build); else fillPath(g, color, build);
};
const dotRing = (g, cx, cy, r, n, size, color, rot = 0) => fillPath(g, color, () => { for (let i = 0; i < n; i++) { const a = rot + i * TAU / n; dot(g, cx + Math.cos(a) * r, cy + Math.sin(a) * r, size); } });
const circle = (g, cx, cy, r, color, lw) => strokePath(g, color, lw, () => g.arc(cx, cy, r, 0, TAU));
const disc = (g, cx, cy, r, color) => fillPath(g, color, () => g.arc(cx, cy, r, 0, TAU));

/** kolka (paisley), tip curling, about 3.3 units tall at s = 1 */
const paisleyPath = (g) => {
    g.moveTo(0.55, -2.3);
    g.bezierCurveTo(1.75, -1.45, 1.4, 1.0, 0, 1.0);
    g.bezierCurveTo(-1.25, 1.0, -1.3, -0.7, -0.35, -1.0);
    g.bezierCurveTo(0.4, -1.25, 0.1, -1.95, 0.55, -2.3);
};
const paisley = (g, x, y, s, angle, fill, inner, mid) => {
    g.save(); g.translate(x, y); g.rotate(angle); g.scale(s, s);
    g.beginPath(); paisleyPath(g); g.fillStyle = fill; g.fill();
    if (inner) { g.save(); g.translate(0.08, 0.12); g.scale(0.66, 0.66); g.beginPath(); paisleyPath(g); g.fillStyle = inner; g.fill(); g.restore(); }
    if (mid) { g.save(); g.translate(0.1, 0.2); g.scale(0.34, 0.34); g.beginPath(); paisleyPath(g); g.fillStyle = mid; g.fill(); g.restore(); }
    g.restore();
};
const star = (g, cx, cy, r, points, inner, rot = -Math.PI / 2) => {
    for (let i = 0; i <= points * 2; i++) {
        const a = rot + i * Math.PI / points; const rr = i % 2 ? r * inner : r;
        const x = cx + Math.cos(a) * rr; const y = cy + Math.sin(a) * rr;
        if (i) g.lineTo(x, y); else g.moveTo(x, y);
    }
    g.closePath();
};

/** a fan of petals opening upwards (the site's fan motif) */
const fan = (g, cx, cy, len, n, a, b, from = -Math.PI, to = 0) => {
    for (let i = 0; i < n; i++) { const ang = from + (to - from) * (i + 0.5) / n; fillPath(g, i % 2 ? b : a, () => petalPath(g, cx, cy, len, len * 0.2, ang)); }
    for (let i = 0; i < n; i++) { const ang = from + (to - from) * (i + 0.5) / n; fillPath(g, C.peach, () => dot(g, cx + Math.cos(ang) * len * 1.06, cy + Math.sin(ang) * len * 1.06, len * 0.06)); }
};
/** a small five-petal flower (shola or alpana) */
const flower = (g, x, y, r, petal, heart, rot = 0) => { ring(g, x, y, r * 0.15, 5, r, r * 0.42, petal, rot); disc(g, x, y, r * 0.3, heart); };

/** paper grain: fine specks and short fibres in palette colours */
const grain = (g, W, H, colors, n, seed, alpha = 0.08) => {
    const r = rng(seed);
    for (let i = 0; i < n; i++) {
        g.fillStyle = rgba(colors[i % colors.length], alpha * (0.3 + r()));
        const s = 0.8 + r() * 1.8;
        g.fillRect(r() * W, r() * H, s, s);
    }
    g.lineWidth = 1;
    for (let i = 0; i < n / 25; i++) {
        const x = r() * W; const y = r() * H; const a = r() * TAU; const l = 4 + r() * 10;
        g.strokeStyle = rgba(colors[i % colors.length], alpha * 0.7);
        g.beginPath(); g.moveTo(x, y); g.lineTo(x + Math.cos(a) * l, y + Math.sin(a) * l); g.stroke();
    }
};
/** soft light in the middle, deeper at the edges */
const glow = (g, W, H, inner, outer, cy = 0.42) => {
    const gr = g.createRadialGradient(W / 2, H * cy, 0, W / 2, H * cy, Math.hypot(W, H) * 0.62);
    gr.addColorStop(0, inner); gr.addColorStop(1, outer);
    g.fillStyle = gr; g.fillRect(0, 0, W, H);
};
/** calls at(x, y, angle) evenly along a rectangle's four sides, leaving `skip` free at each corner */
const along = (x0, y0, x1, y1, step, skip, at) => {
    const side = (ax, ay, bx, by) => {
        const len = Math.hypot(bx - ax, by - ay) - 2 * skip; if (len <= 0) return;
        const n = Math.max(1, Math.round(len / step)); const a = Math.atan2(by - ay, bx - ax);
        for (let i = 0; i <= n; i++) { const d = skip + len * i / n; at(ax + Math.cos(a) * d, ay + Math.sin(a) * d, a); }
    };
    side(x0, y0, x1, y0); side(x1, y0, x1, y1); side(x1, y1, x0, y1); side(x0, y1, x0, y0);
};

/** a mandala medallion: rings of petals, dots and lines */
const mandala = (g, cx, cy, R, col, col2) => {
    circle(g, cx, cy, R, col, R * 0.012); circle(g, cx, cy, R * 0.955, col, R * 0.005);
    ring(g, cx, cy, R * 0.80, 36, R * 0.15, R * 0.045, col2, 0);
    ring(g, cx, cy, R * 0.80, 36, R * 0.11, R * 0.03, col, Math.PI / 36, R * 0.006);
    dotRing(g, cx, cy, R * 0.76, 72, R * 0.009, col);
    circle(g, cx, cy, R * 0.72, col, R * 0.008);
    ring(g, cx, cy, R * 0.44, 16, R * 0.27, R * 0.11, col, 0, R * 0.008);
    ring(g, cx, cy, R * 0.44, 16, R * 0.2, R * 0.06, col2, Math.PI / 16);
    circle(g, cx, cy, R * 0.44, col, R * 0.008); circle(g, cx, cy, R * 0.40, col, R * 0.004);
    dotRing(g, cx, cy, R * 0.36, 32, R * 0.012, col);
    ring(g, cx, cy, R * 0.08, 8, R * 0.24, R * 0.09, col2, -Math.PI / 2);
    ring(g, cx, cy, R * 0.08, 8, R * 0.16, R * 0.05, col, -Math.PI / 2 + Math.PI / 8);
    disc(g, cx, cy, R * 0.07, col);
};
/** a side-view lotus, its base at (cx, by), opening upwards */
const lotus = (g, cx, by, s, back, front, heart) => {
    for (const [k, col, n, len, wid] of [[1, back, 7, 1.0, 0.2], [0.78, front, 5, 0.86, 0.17]]) {
        fillPath(g, col, () => { for (let i = 0; i < n; i++) { const a = -Math.PI + (Math.PI * (i + 0.5)) / n; petalPath(g, cx, by, len * s * (i === (n - 1) / 2 ? 1.08 : 1) * (0.86 + 0.14 * Math.sin(Math.PI * (i + 0.5) / n)), wid * s * k + 0.0, a); } });
    }
    fillPath(g, heart, () => { g.ellipse(cx, by, s * 0.32, s * 0.1, 0, 0, TAU); });
};

/** the default ornate divider: tapering lines, a small four-petal flower, diamonds and dots */
const ornateDivider = (g, cx, y, k, line, orn, orn2) => {
    const w = 190 * k; const s = 14 * k;
    for (const dir of [-1, 1]) {
        fillPath(g, line, () => { g.moveTo(cx + dir * s * 2.2, y - 1.6 * k); g.lineTo(cx + dir * w, y); g.lineTo(cx + dir * s * 2.2, y + 1.6 * k); });
        fillPath(g, orn2, () => { dot(g, cx + dir * (w + 9 * k), y, 4 * k); });
        fillPath(g, orn, () => { const x = cx + dir * w * 0.55; g.moveTo(x, y - 6 * k); g.lineTo(x + 6 * k, y); g.lineTo(x, y + 6 * k); g.lineTo(x - 6 * k, y); });
    }
    ring(g, cx, y, 2 * k, 4, s * 1.15, s * 0.42, orn, -Math.PI / 4);
    ring(g, cx, y, 2 * k, 4, s * 0.8, s * 0.3, orn2, 0);
    disc(g, cx, y, 3.2 * k, orn2);
};

// ---------- the motifs ----------
/** the groom's shola topor */
const topor = (g, cx, by, h, ink) => {
    const bw = h * 0.74;
    const body = () => { g.moveTo(cx - bw / 2, by); g.quadraticCurveTo(cx - bw * 0.40, by - h * 0.62, cx, by - h); g.quadraticCurveTo(cx + bw * 0.40, by - h * 0.62, cx + bw / 2, by); g.quadraticCurveTo(cx, by + h * 0.08, cx - bw / 2, by); };
    fillPath(g, C.white, body);
    g.save(); g.beginPath(); body(); g.clip();
    for (const [t, r] of [[0.16, 0.05], [0.4, 0.04], [0.62, 0.032]]) {
        const y = by - h * t; const half = bw * 0.5 * (1 - t * 0.9);
        strokePath(g, C.peachDeep, h * 0.009, () => { for (let x = cx - half - r * h; x < cx + half + r * h; x += r * h * 2) g.arc(x + r * h, y, r * h, Math.PI, 0); });
        fillPath(g, C.red, () => { for (let x = cx - half; x <= cx + half; x += r * h * 2) dot(g, x + r * h, y - r * h * 1.7, h * 0.008); });
    }
    // a lattice band near the tip
    strokePath(g, C.peachDeep, h * 0.006, () => { for (let i = -6; i <= 6; i++) { g.moveTo(cx + i * h * 0.04, by - h * 0.7); g.lineTo(cx + i * h * 0.04 + h * 0.12, by - h * 0.86); g.moveTo(cx + i * h * 0.04, by - h * 0.7); g.lineTo(cx + i * h * 0.04 - h * 0.12, by - h * 0.86); } });
    g.restore();
    strokePath(g, C.redDark, h * 0.014, body);
    // the base band and a red tassel line
    strokePath(g, C.red, h * 0.045, () => { g.moveTo(cx - bw / 2 + h * 0.02, by - h * 0.005); g.quadraticCurveTo(cx, by + h * 0.07, cx + bw / 2 - h * 0.02, by - h * 0.005); });
    fillPath(g, C.peach, () => { for (let i = 0; i <= 8; i++) { const t = i / 8; const x = cx - bw / 2 + h * 0.04 + (bw - h * 0.08) * t; dot(g, x, by + h * 0.035 * Math.sin(Math.PI * t), h * 0.01); } });
    // the crest: a small fan and a bud on the tip
    fan(g, cx, by - h * 0.97, h * 0.17, 9, C.red, C.peachDeep);
    disc(g, cx, by - h * 0.98, h * 0.03, C.redDark);
    // side kolka
    paisley(g, cx - bw * 0.62, by - h * 0.12, h * 0.05, -0.5, C.red, C.peach, C.redDark);
    paisley(g, cx + bw * 0.62, by - h * 0.12, h * 0.05, 0.5, C.red, C.peach, C.redDark);
};
/** the bride's shola mukut */
const mukut = (g, cx, by, h) => {
    const bw = h * 1.05;
    const body = () => {
        g.moveTo(cx - bw / 2, by);
        const pts = 7;
        for (let i = 0; i <= pts * 2; i++) {
            const t = i / (pts * 2); const x = cx - bw / 2 + bw * t;
            const arch = Math.sin(Math.PI * t);
            const y = by - h * (0.42 + 0.33 * arch) - (i % 2 ? 0 : h * 0.22 * (0.6 + 0.4 * arch));
            if (i === 0) g.lineTo(x, by - h * 0.42); else g.lineTo(x, y);
        }
        g.lineTo(cx + bw / 2, by); g.quadraticCurveTo(cx, by + h * 0.1, cx - bw / 2, by);
    };
    fillPath(g, C.white, body);
    g.save(); g.beginPath(); body(); g.clip();
    strokePath(g, C.peachDeep, h * 0.012, () => { for (let x = cx - bw / 2; x < cx + bw / 2; x += h * 0.12) g.arc(x + h * 0.06, by - h * 0.25, h * 0.06, Math.PI, 0); });
    fillPath(g, C.red, () => { for (let x = cx - bw / 2 + h * 0.06; x < cx + bw / 2; x += h * 0.12) dot(g, x, by - h * 0.38, h * 0.014); });
    g.restore();
    strokePath(g, C.redDark, h * 0.02, body);
    strokePath(g, C.red, h * 0.06, () => { g.moveTo(cx - bw / 2 + h * 0.03, by); g.quadraticCurveTo(cx, by + h * 0.1, cx + bw / 2 - h * 0.03, by); });
    // the tips of the crown
    for (let i = 0; i <= 7; i++) {
        const t = i / 7; const x = cx - bw / 2 + bw * t; const arch = Math.sin(Math.PI * t);
        disc(g, x, by - h * (0.42 + 0.33 * arch) - h * 0.22 * (0.6 + 0.4 * arch) - h * 0.03, h * 0.03, i % 2 ? C.peachDeep : C.red);
    }
    ring(g, cx, by - h * 0.55, 0, 8, h * 0.13, h * 0.05, C.red, 0);
    disc(g, cx, by - h * 0.55, h * 0.04, C.peach);
};
/** a hanging mango leaf, its stalk at (x, y) */
const leaf = (g, x, y, len, a, col, vein) => {
    fillPath(g, col, () => petalPath(g, x, y, len, len * 0.3, a));
    strokePath(g, vein, Math.max(1, len * 0.03), () => { g.moveTo(x, y); g.lineTo(x + Math.cos(a) * len * 0.85, y + Math.sin(a) * len * 0.85); });
};
const marigold = (g, x, y, r) => {
    dotRing(g, x, y, r * 0.62, 12, r * 0.42, C.peachDeep);
    dotRing(g, x, y, r * 0.45, 9, r * 0.36, C.peach, 0.3);
    disc(g, x, y, r * 0.3, C.peachDeep); disc(g, x, y, r * 0.12, C.redDark);
};
/** an oil lamp with its flame */
const diya = (g, x, y, s) => {
    const gl = g.createRadialGradient(x, y - s * 0.9, 0, x, y - s * 0.9, s * 1.6);
    gl.addColorStop(0, rgba(C.peach, 0.75)); gl.addColorStop(1, rgba(C.peach, 0));
    g.fillStyle = gl; g.fillRect(x - s * 1.8, y - s * 2.6, s * 3.6, s * 3.4);
    fillPath(g, C.peachDeep, () => { g.moveTo(x - s, y - s * 0.25); g.quadraticCurveTo(x, y + s * 0.85, x + s * 1.15, y - s * 0.35); g.lineTo(x + s * 0.7, y - s * 0.2); g.quadraticCurveTo(x, y - s * 0.05, x - s, y - s * 0.25); });
    strokePath(g, C.redDark, s * 0.07, () => { g.moveTo(x - s, y - s * 0.25); g.quadraticCurveTo(x, y + s * 0.85, x + s * 1.15, y - s * 0.35); });
    fillPath(g, C.red, () => petalPath(g, x, y - s * 0.3, s * 0.95, s * 0.32, -Math.PI / 2));
    fillPath(g, C.peach, () => petalPath(g, x, y - s * 0.32, s * 0.6, s * 0.18, -Math.PI / 2));
};
/** a hanging lantern (for the akika arch) */
const lantern = (g, x, top, len, s) => {
    strokePath(g, rgba(C.peach, 0.8), 2, () => { g.moveTo(x, top); g.lineTo(x, top + len); });
    const y = top + len;
    const gl = g.createRadialGradient(x, y + s * 1.2, 0, x, y + s * 1.2, s * 3);
    gl.addColorStop(0, rgba(C.peach, 0.45)); gl.addColorStop(1, rgba(C.peach, 0));
    g.fillStyle = gl; g.fillRect(x - s * 3, y - s * 2, s * 6, s * 6.5);
    fillPath(g, C.peach, () => { g.moveTo(x, y); g.lineTo(x + s * 0.9, y + s * 0.5); g.lineTo(x - s * 0.9, y + s * 0.5); });
    fillPath(g, C.peachDeep, () => { g.moveTo(x - s * 0.75, y + s * 0.5); g.lineTo(x + s * 0.75, y + s * 0.5); g.lineTo(x + s * 0.6, y + s * 2.1); g.lineTo(x - s * 0.6, y + s * 2.1); g.closePath(); });
    fillPath(g, C.peachLight, () => { g.moveTo(x - s * 0.35, y + s * 1.9); g.lineTo(x - s * 0.35, y + s * 1.1); g.quadraticCurveTo(x, y + s * 0.6, x + s * 0.35, y + s * 1.1); g.lineTo(x + s * 0.35, y + s * 1.9); g.closePath(); });
    fillPath(g, C.peach, () => { g.moveTo(x - s * 0.7, y + s * 2.1); g.lineTo(x + s * 0.7, y + s * 2.1); g.lineTo(x, y + s * 2.6); });
    disc(g, x, y + s * 2.75, s * 0.12, C.peach);
};
/** an ogee (pointed) arch outline */
const ogee = (g, L, R, bottom, spring, apex) => {
    const cx = (L + R) / 2; const rise = spring - apex; const w = R - L;
    g.moveTo(L, bottom); g.lineTo(L, spring);
    g.bezierCurveTo(L, spring - rise * 0.62, cx - w * 0.06, apex + rise * 0.3, cx, apex);
    g.bezierCurveTo(cx + w * 0.06, apex + rise * 0.3, R, spring - rise * 0.62, R, spring);
    g.lineTo(R, bottom); g.closePath();
};
const balloon = (g, x, y, rx, col, tilt, stringLen) => {
    const ry = rx * 1.22;
    strokePath(g, rgba(C.ink2, 0.55), 2, () => { g.moveTo(x, y + ry); g.bezierCurveTo(x - rx * 0.4, y + ry + stringLen * 0.35, x + rx * 0.4, y + ry + stringLen * 0.65, x - rx * 0.1, y + ry + stringLen); });
    const gr = g.createRadialGradient(x - rx * 0.35, y - ry * 0.4, rx * 0.05, x, y, ry * 1.1);
    gr.addColorStop(0, rgba(C.white, 0.85)); gr.addColorStop(0.28, col); gr.addColorStop(1, col);
    fillPath(g, gr, () => g.ellipse(x, y, rx, ry, tilt, 0, TAU));
    fillPath(g, col, () => { g.moveTo(x, y + ry - 2); g.lineTo(x - rx * 0.14, y + ry + rx * 0.16); g.lineTo(x + rx * 0.14, y + ry + rx * 0.16); });
    fillPath(g, rgba(C.white, 0.5), () => g.ellipse(x - rx * 0.42, y - ry * 0.38, rx * 0.12, ry * 0.2, 0.5, 0, TAU));
};
/** a watercolour wash: many see-through, slightly different blobs */
const wash = (g, cx, cy, r, col, r0, layers = 9, a = 0.06) => {
    for (let l = 0; l < layers; l++) {
        const n = 18; const pts = [];
        for (let i = 0; i < n; i++) { const ang = i * TAU / n; const rr = r * (0.7 + r0() * 0.42); pts.push([cx + Math.cos(ang) * rr, cy + Math.sin(ang) * rr * 0.85]); }
        g.beginPath();
        for (let i = 0; i <= n; i++) { const p = pts[i % n]; const q = pts[(i + 1) % n]; const m = [(p[0] + q[0]) / 2, (p[1] + q[1]) / 2]; if (i) g.quadraticCurveTo(p[0], p[1], m[0], m[1]); else g.moveTo(m[0], m[1]); }
        g.fillStyle = rgba(col, a); g.fill();
    }
};
/** a soft painted flower */
const bloom = (g, x, y, r, col, deep, r0, rot = 0) => {
    for (let layer = 0; layer < 2; layer++) {
        const n = 5 + layer; const rr = r * (layer ? 0.62 : 1);
        for (let i = 0; i < n; i++) {
            const a = rot + i * TAU / n + layer * 0.5;
            g.beginPath(); g.ellipse(x + Math.cos(a) * rr * 0.55, y + Math.sin(a) * rr * 0.55, rr * 0.55, rr * 0.38, a, 0, TAU);
            g.fillStyle = rgba(layer ? deep : col, 0.42 + r0() * 0.15); g.fill();
            g.strokeStyle = rgba(deep, 0.35); g.lineWidth = Math.max(1, r * 0.025); g.stroke();
        }
    }
    dotRing(g, x, y, r * 0.16, 7, r * 0.05, C.peachDeep, rot);
    disc(g, x, y, r * 0.12, C.peach);
};
const sprig = (g, x, y, len, a, col) => {
    strokePath(g, rgba(col, 0.7), Math.max(1.5, len * 0.02), () => { g.moveTo(x, y); g.quadraticCurveTo(x + Math.cos(a + 0.3) * len * 0.5, y + Math.sin(a + 0.3) * len * 0.5, x + Math.cos(a) * len, y + Math.sin(a) * len); });
    for (let i = 1; i <= 4; i++) {
        const t = i / 5; const px = x + Math.cos(a) * len * t; const py = y + Math.sin(a) * len * t;
        for (const side of [-1, 1]) fillPath(g, rgba(col, 0.55), () => petalPath(g, px, py, len * 0.26 * (1.1 - t * 0.4), len * 0.07, a + side * 0.75));
    }
    fillPath(g, rgba(col, 0.6), () => petalPath(g, x + Math.cos(a) * len, y + Math.sin(a) * len, len * 0.2, len * 0.06, a));
};
// ---------- West Bengal motifs (D390), our own simplified drawings ----------
/** running stitch, as in kantha */
const stitch = (g, color, lw, build, dash = [12, 9]) => { g.save(); g.setLineDash(dash); g.lineCap = 'round'; strokePath(g, color, lw, build); g.restore(); };
/** a Bengali fish (rui), head towards angle ang; scales, gill and a round eye */
const fish = (g, x, y, L, ang, body, mark, line = null) => {
    g.save(); g.translate(x, y); g.rotate(ang);
    const shape = () => {
        g.moveTo(L * 0.5, 0); g.bezierCurveTo(L * 0.42, -L * 0.2, L * 0.0, -L * 0.25, -L * 0.3, -L * 0.05);
        g.lineTo(-L * 0.53, -L * 0.21); g.quadraticCurveTo(-L * 0.43, 0, -L * 0.53, L * 0.21); g.lineTo(-L * 0.3, L * 0.05);
        g.bezierCurveTo(L * 0.0, L * 0.25, L * 0.42, L * 0.2, L * 0.5, 0);
    };
    fillPath(g, mark, () => { petalPath(g, -L * 0.02, -L * 0.15, L * 0.24, L * 0.07, -Math.PI * 0.86); petalPath(g, -L * 0.02, L * 0.15, L * 0.2, L * 0.06, Math.PI * 0.86); });
    fillPath(g, body, shape);
    g.save(); g.beginPath(); shape(); g.clip();
    const r = L * 0.045;
    strokePath(g, mark, Math.max(1, L * 0.012), () => { for (let i = 0; i < 6; i++) for (let j = -3; j <= 3; j++) { const cx = -L * 0.26 + i * L * 0.075; const cy = j * r * 1.6 + (i % 2 ? r * 0.8 : 0); g.moveTo(cx, cy - r); g.arc(cx, cy, r, -Math.PI / 2, Math.PI / 2); } });
    g.restore();
    strokePath(g, mark, Math.max(1, L * 0.016), () => { g.arc(L * 0.24, 0, L * 0.14, Math.PI * 0.68, Math.PI * 1.32); for (const t of [-0.12, 0, 0.12]) { g.moveTo(-L * 0.4, L * t * 0.3); g.lineTo(-L * 0.5, L * t * 1.3); } });
    if (line) strokePath(g, line, Math.max(1, L * 0.018), shape);
    disc(g, L * 0.33, -L * 0.05, L * 0.05, C.paper); disc(g, L * 0.34, -L * 0.05, L * 0.026, C.navy);
    g.restore();
};
/** a betel leaf (paan pata), tip towards +y before rotating */
const paan = (g, x, y, h, ang, fill, vein) => {
    g.save(); g.translate(x, y); g.rotate(ang); const w = h * 0.62;
    const shape = () => { g.moveTo(0, -h * 0.32); g.bezierCurveTo(-w * 0.55, -h * 0.64, -w * 1.04, -h * 0.05, 0, h * 0.55); g.bezierCurveTo(w * 1.04, -h * 0.05, w * 0.55, -h * 0.64, 0, -h * 0.32); };
    fillPath(g, fill, shape);
    strokePath(g, vein, Math.max(1, h * 0.022), () => { g.moveTo(0, -h * 0.48); g.lineTo(0, h * 0.5); for (const s of [-1, 1]) for (const t of [-0.14, 0.06, 0.24]) { g.moveTo(0, h * t); g.quadraticCurveTo(s * w * 0.3, h * (t - 0.02), s * w * 0.44, h * (t - 0.17)); } });
    g.restore();
};
/** a conch (shankha), spire up */
const conch = (g, x, y, s, ang) => {
    g.save(); g.translate(x, y); g.rotate(ang); g.scale(s, s);
    const body = () => { g.moveTo(0, -1.5); g.bezierCurveTo(0.5, -1.1, 1.05, -0.4, 0.95, 0.35); g.bezierCurveTo(0.85, 1.0, 0.35, 1.45, 0, 1.5); g.bezierCurveTo(-0.3, 1.2, -0.75, 0.9, -0.85, 0.3); g.bezierCurveTo(-0.95, -0.4, -0.45, -1.1, 0, -1.5); };
    fillPath(g, C.white, body);
    fillPath(g, C.pink, () => { g.moveTo(0.22, -0.2); g.bezierCurveTo(0.72, 0.1, 0.72, 0.9, 0.1, 1.32); g.bezierCurveTo(0.32, 0.8, 0.27, 0.3, 0.22, -0.2); });
    strokePath(g, C.peachDeep, 0.07, body);
    strokePath(g, C.peachDeep, 0.05, () => { for (const [t, w] of [[-1.1, 0.38], [-0.8, 0.58], [-0.48, 0.76]]) { g.moveTo(-w, t); g.quadraticCurveTo(0, t + 0.2, w, t); } g.moveTo(-0.1, -0.3); g.quadraticCurveTo(-0.35, 0.5, -0.12, 1.25); });
    g.restore();
};
/** a bangle seen flat: white shankha with carving, or red pola with gold rims */
const bangle = (g, cx, cy, r, kind) => {
    const band = r * 0.22;
    const ann = () => { g.arc(cx, cy, r, 0, TAU); g.moveTo(cx + r - band, cy); g.arc(cx, cy, r - band, 0, TAU, true); };
    if (kind === 'shankha') {
        fillPath(g, C.white, ann);
        strokePath(g, C.peachDeep, Math.max(1, r * 0.012), () => { for (let i = 0; i < 48; i++) { const a = i * TAU / 48; g.moveTo(cx + Math.cos(a) * (r - band * 0.2), cy + Math.sin(a) * (r - band * 0.2)); g.lineTo(cx + Math.cos(a) * (r - band * 0.42), cy + Math.sin(a) * (r - band * 0.42)); } });
        dotRing(g, cx, cy, r - band * 0.68, 36, band * 0.08, C.redDark);
        circle(g, cx, cy, r, C.peachDeep, Math.max(1, r * 0.018)); circle(g, cx, cy, r - band, C.peachDeep, Math.max(1, r * 0.018));
    } else {
        const gr = g.createRadialGradient(cx - r * 0.3, cy - r * 0.3, r * 0.2, cx, cy, r * 1.1);
        gr.addColorStop(0, C.red); gr.addColorStop(1, C.redDark);
        fillPath(g, gr, ann);
        circle(g, cx, cy, r - band / 2, C.peach, Math.max(1, r * 0.014));
        dotRing(g, cx, cy, r - band / 2, 28, band * 0.09, C.peach);
        circle(g, cx, cy, r, C.peach, Math.max(1.5, r * 0.03)); circle(g, cx, cy, r - band, C.peach, Math.max(1.5, r * 0.03));
    }
};
/** two bangles linked: shankha left, pola right, the shankha passing over at the top */
const bangles = (g, cx, cy, r) => {
    const d = r * 0.55;
    bangle(g, cx - d, cy, r, 'shankha'); bangle(g, cx + d, cy, r, 'pola');
    const yc = cy - Math.sqrt(r * r - d * d);
    g.save(); g.beginPath(); g.rect(cx - r * 0.35, yc - r * 0.3, r * 0.7, r * 0.6); g.clip(); bangle(g, cx - d, cy, r, 'shankha'); g.restore();
};
/** a folk bird in the patachitra way: flat colour, bold outline, a big eye */
const folkBird = (g, x, y, s, flip, body, wing) => {
    g.save(); g.translate(x, y); g.scale(flip * s, s);
    const ol = C.navy; const lw = 0.06;
    for (const [a, len, col] of [[-2.55, 1.55, C.sky], [-2.8, 1.75, C.peach], [-3.05, 1.45, C.skyDeep]]) {
        fillPath(g, col, () => petalPath(g, -0.55, 0, len, 0.28, a)); strokePath(g, ol, lw, () => petalPath(g, -0.55, 0, len, 0.28, a));
        fillPath(g, C.paper, () => dot(g, -0.55 + Math.cos(a) * len * 0.72, Math.sin(a) * len * 0.72, 0.06));
    }
    strokePath(g, ol, lw * 1.2, () => { g.moveTo(0.05, 0.55); g.lineTo(0, 1.0); g.moveTo(0.3, 0.55); g.lineTo(0.32, 1.0); });
    fillPath(g, body, () => g.ellipse(0, 0.1, 0.85, 0.55, -0.15, 0, TAU)); strokePath(g, ol, lw, () => g.ellipse(0, 0.1, 0.85, 0.55, -0.15, 0, TAU));
    fillPath(g, wing, () => petalPath(g, 0.35, -0.05, 1.05, 0.3, Math.PI + 0.18)); strokePath(g, ol, lw, () => petalPath(g, 0.35, -0.05, 1.05, 0.3, Math.PI + 0.18));
    fillPath(g, body, () => g.arc(0.78, -0.55, 0.3, 0, TAU)); strokePath(g, ol, lw, () => g.arc(0.78, -0.55, 0.3, 0, TAU));
    fillPath(g, C.peachDeep, () => { g.moveTo(1.04, -0.62); g.lineTo(1.34, -0.5); g.lineTo(1.04, -0.44); }); strokePath(g, ol, lw * 0.8, () => { g.moveTo(1.04, -0.62); g.lineTo(1.34, -0.5); g.lineTo(1.04, -0.44); });
    fillPath(g, C.paper, () => g.ellipse(0.85, -0.58, 0.13, 0.075, 0, 0, TAU)); strokePath(g, ol, 0.04, () => g.ellipse(0.85, -0.58, 0.13, 0.075, 0, 0, TAU));
    disc(g, 0.88, -0.58, 0.045, ol);
    fillPath(g, C.red, () => { for (const a of [-1.95, -1.6, -1.25]) petalPath(g, 0.72, -0.82, 0.32, 0.07, a); });
    fillPath(g, C.peach, () => { for (const [dx, dy] of [[-0.35, 0.25], [-0.05, 0.35], [0.25, 0.3], [-0.2, 0.45]]) dot(g, dx, dy, 0.05); });
    g.restore();
};
/** a flat folk flower with a bold outline */
const folkFlower = (g, x, y, r, fill, heart) => {
    ring(g, x, y, r * 0.2, 8, r * 0.8, r * 0.3, fill); ring(g, x, y, r * 0.2, 8, r * 0.8, r * 0.3, C.navy, 0, Math.max(1.2, r * 0.07));
    disc(g, x, y, r * 0.3, heart); circle(g, x, y, r * 0.3, C.navy, Math.max(1.2, r * 0.06)); disc(g, x, y, r * 0.1, C.paper);
};
/** one fired-clay tile with a raised motif, light from the top left */
const tile = (g, x, y, s, kind, shade) => {
    fillPath(g, C.peachDeep, () => g.rect(x, y, s, s));
    fillPath(g, rgba(C.redDark, shade), () => g.rect(x, y, s, s));
    strokePath(g, rgba(C.peach, 0.9), 3, () => { g.moveTo(x + 1.5, y + s); g.lineTo(x + 1.5, y + 1.5); g.lineTo(x + s, y + 1.5); });
    strokePath(g, rgba(C.redDark, 0.8), 3, () => { g.moveTo(x + s - 1.5, y); g.lineTo(x + s - 1.5, y + s - 1.5); g.lineTo(x, y + s - 1.5); });
    const cx = x + s / 2; const cy = y + s / 2;
    const motif = (dx, dy, col) => {
        if (kind === 0) { ring(g, cx + dx, cy + dy, s * 0.06, 8, s * 0.3, s * 0.1, col); disc(g, cx + dx, cy + dy, s * 0.08, col); }
        else if (kind === 1) { ring(g, cx + dx, cy + dy, s * 0.04, 4, s * 0.34, s * 0.14, col, Math.PI / 4); dotRing(g, cx + dx, cy + dy, s * 0.3, 4, s * 0.04, col); }
        else if (kind === 2) { circle(g, cx + dx, cy + dy, s * 0.3, col, s * 0.05); circle(g, cx + dx, cy + dy, s * 0.17, col, s * 0.04); disc(g, cx + dx, cy + dy, s * 0.06, col); }
        else { fillPath(g, col, () => { g.moveTo(cx + dx, cy + dy - s * 0.34); g.lineTo(cx + dx + s * 0.34, cy + dy); g.lineTo(cx + dx, cy + dy + s * 0.34); g.lineTo(cx + dx - s * 0.34, cy + dy); g.closePath(); g.moveTo(cx + dx + s * 0.16, cy + dy); g.arc(cx + dx, cy + dy, s * 0.16, 0, TAU, true); }); }
    };
    motif(2, 2, rgba(C.redDark, 0.6)); motif(0, 0, rgba(C.peach, 0.85));
};
/** a Banarasi zari band: gold ground, woven kalka and diamonds in maroon, a temple edge into the field */
const zari = (g, x0, x1, y, h, edge) => {
    const gr = g.createLinearGradient(0, y, 0, y + h); gr.addColorStop(0, C.peach); gr.addColorStop(0.5, C.peachDeep); gr.addColorStop(1, C.peach);
    fillPath(g, gr, () => g.rect(x0, y, x1 - x0, h));
    fillPath(g, rgba(C.peachLight, 0.25), () => { for (let x = x0; x < x1; x += 6) g.rect(x, y, 2, h); });
    for (const [yy, lw] of [[y + 5, 3], [y + 12, 1.2], [y + h - 5, 3], [y + h - 12, 1.2]]) strokePath(g, C.redDark, lw, () => { g.moveTo(x0, yy); g.lineTo(x1, yy); });
    const n = Math.max(2, Math.round((x1 - x0) / (h > 150 ? 150 : 64)));
    for (let i = 0; i < n; i++) {
        const x = x0 + (x1 - x0) * (i + 0.5) / n; const cy = y + h / 2;
        if (h > 150) {
            paisley(g, x - 22, cy, h * 0.085, -0.5, C.redDark, C.peach, C.red); paisley(g, x + 22, cy, h * 0.085, 0.5 + Math.PI, C.redDark, C.peach, C.red);
            disc(g, x + (x1 - x0) / n / 2, cy, 6, C.redDark);
        } else paisley(g, x, cy + h * 0.06, h * 0.12, i % 2 ? 0.4 : -0.4, C.redDark, C.peach, C.red);
    }
    if (h > 150) for (const yy of [y + 30, y + h - 30]) fillPath(g, C.redDark, () => { for (let x = x0 + 12; x < x1; x += 24) { g.moveTo(x, yy - 7); g.lineTo(x + 7, yy); g.lineTo(x, yy + 7); g.lineTo(x - 7, yy); } });
    if (edge) {
        const ey = edge > 0 ? y + h : y;
        fillPath(g, C.peach, () => { for (let x = x0; x < x1 - 1; x += 36) { g.moveTo(x, ey); g.lineTo(x + 18, ey + edge * 30); g.lineTo(x + 36, ey); } });
        fillPath(g, C.redDark, () => { for (let x = x0; x < x1 - 1; x += 36) dot(g, x + 18, ey + edge * 12, 3.2); });
    }
};
/** the mangal ghot: a round pot with alpana, mango leaves and a coconut, its foot at (cx, by) */
const ghot = (g, cx, by, s) => {
    for (const [a, l, col] of [[-Math.PI / 2 - 0.95, 0.5, C.redDark], [-Math.PI / 2 + 0.95, 0.5, C.redDark], [-Math.PI / 2 - 0.5, 0.58, C.red], [-Math.PI / 2 + 0.5, 0.58, C.red], [-Math.PI / 2 - 0.2, 0.55, C.redDark], [-Math.PI / 2 + 0.2, 0.55, C.redDark]]) leaf(g, cx, by - s * 0.86, s * l, a, col, C.peach);
    disc(g, cx, by - s * 1.0, s * 0.17, C.peachDeep); circle(g, cx, by - s * 1.0, s * 0.17, C.redDark, Math.max(1.5, s * 0.015));
    fillPath(g, C.peachDeep, () => g.rect(cx - s * 0.17, by - s * 0.88, s * 0.34, s * 0.12));
    fillPath(g, C.peach, () => g.ellipse(cx, by - s * 0.88, s * 0.24, s * 0.05, 0, 0, TAU));
    const gr = g.createRadialGradient(cx - s * 0.14, by - s * 0.5, s * 0.05, cx, by - s * 0.4, s * 0.5);
    gr.addColorStop(0, C.red); gr.addColorStop(1, C.redDark);
    fillPath(g, gr, () => g.ellipse(cx, by - s * 0.42, s * 0.42, s * 0.38, 0, 0, TAU));
    strokePath(g, C.peach, Math.max(2, s * 0.025), () => g.ellipse(cx, by - s * 0.42, s * 0.42, s * 0.12, 0, 0, Math.PI));
    dotRing(g, cx, by - s * 0.44, s * 0.13, 8, s * 0.022, C.peachLight); disc(g, cx, by - s * 0.44, s * 0.05, C.peach);
    fillPath(g, C.peachLight, () => { for (let i = -3; i <= 3; i++) dot(g, cx + i * s * 0.1, by - s * 0.2 - Math.abs(i) * s * 0.012, s * 0.018); });
    fillPath(g, C.peachDeep, () => g.ellipse(cx, by - s * 0.03, s * 0.2, s * 0.05, 0, 0, TAU));
};
/** a string of marigolds hanging down from (x, y) */
const genda = (g, x, y, n, r) => {
    strokePath(g, C.redDark, 2, () => { g.moveTo(x, y); g.lineTo(x, y + n * r * 1.7); });
    for (let i = 0; i < n; i++) marigold(g, x, y + r + i * r * 1.7, r);
    leaf(g, x, y + n * r * 1.7, r * 2.2, Math.PI / 2, C.redDark, C.peach);
};
/** Kolkata in line: the Victoria dome, the Howrah bridge over the river, a tram in front; street at y0 */
const kolkata = (g, W, y0, k) => {
    const ink = C.navy; const lw = 3 * k;
    // the sun and the river
    disc(g, W * 0.66, y0 - 300 * k, 70 * k, rgba(C.peach, 0.6));
    fillPath(g, rgba(C.skyLight, 0.45), () => g.rect(0, y0 - 92 * k, W, 52 * k));
    strokePath(g, rgba(C.skyDeep, 0.5), 2 * k, () => { for (let x = 30; x < W; x += 70 * k) { g.moveTo(x, y0 - 70 * k); g.lineTo(x + 34 * k, y0 - 70 * k); } });
    // Howrah bridge: two towers, cantilever arms, a hung middle span
    const yd = y0 - 92 * k; const t1 = W * 0.47; const t2 = W * 0.86; const th = 240 * k; const mid = (t1 + t2) / 2;
    const chord = (x) => { // the top chord's height above the deck at x
        if (x < t1) return th * Math.max(0, (x - (t1 - 150 * k)) / (150 * k));
        if (x > t2) return th * Math.max(0, ((t2 + 150 * k) - x) / (150 * k));
        const u = Math.abs(x - mid) / ((t2 - t1) / 2); return 60 * k + (th - 60 * k) * u * u;
    };
    strokePath(g, ink, lw, () => { for (let x = t1 - 150 * k; x <= t2 + 150 * k; x += 4) { const y = yd - chord(x); if (x === t1 - 150 * k) g.moveTo(x, y); else g.lineTo(x, y); } g.moveTo(t1 - 170 * k, yd); g.lineTo(t2 + 170 * k, yd); });
    strokePath(g, ink, lw * 0.55, () => { let up = true; for (let x = t1 - 140 * k; x <= t2 + 140 * k; x += 26 * k) { const h = chord(x); g.moveTo(x, yd); g.lineTo(x, yd - h); const nx = x + 26 * k; if (up) { g.moveTo(x, yd); g.lineTo(nx, yd - chord(nx)); } else { g.moveTo(x, yd - h); g.lineTo(nx, yd); } up = !up; } });
    for (const t of [t1, t2]) {
        fillPath(g, C.paper, () => { g.moveTo(t - 16 * k, yd + 10 * k); g.lineTo(t - 9 * k, yd - th - 20 * k); g.lineTo(t + 9 * k, yd - th - 20 * k); g.lineTo(t + 16 * k, yd + 10 * k); g.closePath(); });
        strokePath(g, ink, lw, () => { g.moveTo(t - 16 * k, yd + 10 * k); g.lineTo(t - 9 * k, yd - th - 20 * k); g.lineTo(t + 9 * k, yd - th - 20 * k); g.lineTo(t + 16 * k, yd + 10 * k); for (let j = 0; j < 4; j++) { const a = yd - j * th / 4; const b = yd - (j + 1) * th / 4; g.moveTo(t - 14 * k, a); g.lineTo(t + 12 * k, b); g.moveTo(t + 14 * k, a); g.lineTo(t - 12 * k, b); } });
    }
    // the Victoria Memorial dome, small domes and a figure on top
    const vx = W * 0.2; const vb = y0 - 92 * k;
    const vic = () => { g.rect(vx - 125 * k, vb - 52 * k, 250 * k, 52 * k); g.rect(vx - 48 * k, vb - 92 * k, 96 * k, 40 * k); };
    fillPath(g, C.paper, vic); strokePath(g, ink, lw, vic);
    for (const [dx, r] of [[-100, 18], [100, 18], [0, 60]]) {
        const by = dx ? vb - 52 * k : vb - 92 * k;
        fillPath(g, C.paper, () => g.ellipse(vx + dx * k, by, r * k, r * 1.15 * k, 0, Math.PI, 0)); strokePath(g, ink, lw, () => g.ellipse(vx + dx * k, by, r * k, r * 1.15 * k, 0, Math.PI, 0));
    }
    strokePath(g, ink, lw * 0.6, () => { g.moveTo(vx, vb - 161 * k); g.lineTo(vx, vb - 185 * k); for (let i = -4; i <= 4; i++) { g.moveTo(vx + i * 24 * k, vb - 40 * k); g.lineTo(vx + i * 24 * k, vb - 14 * k); } });
    disc(g, vx, vb - 190 * k, 6 * k, C.red);
    // the street, the overhead wire and the tram
    strokePath(g, ink, lw, () => { g.moveTo(0, y0); g.lineTo(W, y0); });
    strokePath(g, ink, lw * 0.4, () => { g.moveTo(0, y0 - 150 * k); g.lineTo(W, y0 - 150 * k); });
    const tx = W * 0.07; const tw = 330 * k; const tt = y0 - 96 * k;
    strokePath(g, ink, lw * 0.7, () => { g.moveTo(tx + tw * 0.6, tt); g.lineTo(tx + tw * 0.78, y0 - 150 * k); });
    fillPath(g, C.paper, () => g.roundRect(tx, tt, tw, 84 * k, 10 * k)); fillPath(g, C.skyDeep, () => g.rect(tx, tt + 50 * k, tw, 16 * k));
    fillPath(g, C.skyTint, () => { for (let i = 0; i < 6; i++) g.rect(tx + 14 * k + i * 52 * k, tt + 12 * k, 38 * k, 30 * k); });
    strokePath(g, ink, lw, () => g.roundRect(tx, tt, tw, 84 * k, 10 * k));
    strokePath(g, ink, lw * 0.5, () => { for (let i = 0; i < 6; i++) g.rect(tx + 14 * k + i * 52 * k, tt + 12 * k, 38 * k, 30 * k); });
    for (const wx of [tx + 60 * k, tx + tw - 60 * k]) { disc(g, wx, y0 - 6 * k, 12 * k, ink); disc(g, wx, y0 - 6 * k, 5 * k, C.paper); }
    fillPath(g, C.red, () => g.rect(tx + tw - 26 * k, tt + 52 * k, 14 * k, 12 * k));
    // a gas lamp and two birds
    strokePath(g, ink, lw * 0.8, () => { const lx = W * 0.39; g.moveTo(lx, y0); g.lineTo(lx, y0 - 120 * k); g.moveTo(lx - 12 * k, y0 - 120 * k); g.lineTo(lx + 12 * k, y0 - 120 * k); });
    fillPath(g, C.peach, () => g.rect(W * 0.39 - 9 * k, y0 - 142 * k, 18 * k, 22 * k));
    strokePath(g, ink, lw * 0.6, () => { for (const [bx, by] of [[W * 0.56, y0 - 330 * k], [W * 0.6, y0 - 352 * k], [W * 0.3, y0 - 290 * k]]) { g.moveTo(bx - 14 * k, by - 6 * k); g.quadraticCurveTo(bx - 6 * k, by - 10 * k, bx, by); g.quadraticCurveTo(bx + 6 * k, by - 10 * k, bx + 14 * k, by - 6 * k); } });
};

// ---------- the designs ----------
const m = (W, H) => Math.min(W, H) / 1080;   // 1 at full card width
const square = (W, H) => H / W < 1.2;

const DESIGNS = {
    // the groom's topor and the bride's mukut over a lace edge; for weddings
    topor: {
        label: 'টোপর',
        ink: { heading: C.red, names: C.redDark, text: C.navy, soft: C.ink2, line: C.peachDeep, orn: C.red, orn2: C.peachDeep, credit: C.redDark },
        box: (W, H) => { const sq = square(W, H); const top = sq ? 255 : 410; return { x: 140, y: top, w: W - 280, h: H - top - (sq ? 140 : 170) }; },
        bg(g, W, H) {
            glow(g, W, H, C.paper, C.peachLight);
            grain(g, W, H, [C.peachDeep, C.redDark, C.rule], Math.round(W * H / 220), 7, 0.10);
            const o = 26;
            // a deep red band, a gold line, shola lace scallops inside
            g.fillStyle = C.red; g.fillRect(o, o, W - 2 * o, 20); g.fillRect(o, H - o - 20, W - 2 * o, 20); g.fillRect(o, o, 20, H - 2 * o); g.fillRect(W - o - 20, o, 20, H - 2 * o);
            strokePath(g, C.peach, 3, () => g.rect(o + 8, o + 8, W - 2 * o - 16, H - 2 * o - 16));
            const i = o + 34;
            strokePath(g, C.peachDeep, 3, () => g.rect(i, i, W - 2 * i, H - 2 * i));
            strokePath(g, C.red, 1.5, () => g.rect(i + 7, i + 7, W - 2 * i - 14, H - 2 * i - 14));
            const r = 9;
            fillPath(g, rgba(C.red, 0.85), () => along(i + 7, i + 7, W - i - 7, H - i - 7, 2 * r + 4, 70, (x, y, a) => { g.moveTo(x, y); g.arc(x, y, r, a, a + Math.PI); }));
            fillPath(g, C.peach, () => along(i + 7, i + 7, W - i - 7, H - i - 7, 2 * r + 4, 70, (x, y, a) => dot(g, x + Math.cos(a + Math.PI / 2) * 4, y + Math.sin(a + Math.PI / 2) * 4, 2.4)));
            // kolka pairs in the corners
            for (const [x, y, sx, sy] of [[i, i, 1, 1], [W - i, i, -1, 1], [i, H - i, 1, -1], [W - i, H - i, -1, -1]]) {
                const ang = Math.atan2(sy, sx);
                disc(g, x + sx * 40, y + sy * 40, 62, rgba(C.peachLight, 0.95));
                fan(g, x + sx * 8, y + sy * 8, 92, 7, C.red, C.peachDeep, ang - Math.PI / 4 - 0.55, ang + Math.PI / 4 + 0.55);
                paisley(g, x + sx * 62, y + sy * 62, 14, ang + Math.PI / 2 + 0.75, C.redDark, C.peach, C.red);
                disc(g, x + sx * 8, y + sy * 8, 14, C.redDark); disc(g, x + sx * 8, y + sy * 8, 6, C.peach);
            }
            // topor and mukut at the top
            const k = square(W, H) ? 0.6 : 1; const by = (square(W, H) ? 205 : 335);
            // a soft halo, the pair, and a garland of shola flowers swinging under them
            const halo = g.createRadialGradient(W / 2, by - 110 * k, 10, W / 2, by - 110 * k, 300 * k);
            halo.addColorStop(0, rgba(C.peach, 0.55)); halo.addColorStop(1, rgba(C.peach, 0));
            g.fillStyle = halo; g.fillRect(W / 2 - 320 * k, by - 420 * k, 640 * k, 460 * k);
            g.save(); g.globalAlpha = 0.35; mandala(g, W / 2, by - 110 * k, 210 * k, C.peachDeep, C.peach); g.restore();
            topor(g, W / 2 - 90 * k, by, 238 * k);
            mukut(g, W / 2 + 100 * k, by, 152 * k);
            const swing = (q) => [W / 2 + (q - 0.5) * 640 * k, by + 22 * k + Math.sin(Math.PI * q) * 40 * k];
            strokePath(g, C.peachDeep, 2, () => { for (let q = 0; q <= 1.0001; q += 0.02) { const [x, y] = swing(q); if (q) g.lineTo(x, y); else g.moveTo(x, y); } });
            for (let j = 0; j <= 16; j++) { const [x, y] = swing(j / 16); flower(g, x, y, (j % 2 ? 9 : 13) * k, C.white, j % 2 ? C.peachDeep : C.red, j * 0.4); strokePath(g, rgba(C.redDark, 0.25), 1, () => g.arc(x, y, (j % 2 ? 10 : 14) * k, 0, TAU)); }
            for (const s of [-1, 1]) { const [x, y] = swing(s < 0 ? 0 : 1); g.save(); g.translate(x, y); paisley(g, 0, 26 * k, 10 * k, Math.PI, C.red, C.peach, C.redDark); g.restore(); }
        },
        credit: (W, H) => H - 92,
    },

    // deep red with gold: a mandala behind the heading, a triple border, kolka corners; for bouvat and big days
    shubho: {
        label: 'লাল-সোনা', dark: true,
        ink: { heading: C.peach, names: C.white, text: C.peachLight, soft: C.peach, line: C.peach, orn: C.peach, orn2: C.peachLight, credit: C.peach },
        box: (W, H) => { const sq = square(W, H); return { x: 150, y: sq ? 170 : 220, w: W - 300, h: H - (sq ? 170 : 220) - (sq ? 150 : 190) }; },
        bg(g, W, H) {
            glow(g, W, H, C.red, C.redDark, 0.3);
            grain(g, W, H, [C.peach, C.redDark], Math.round(W * H / 260), 11, 0.09);
            // a mandala, faint, behind the heading
            g.save(); g.globalAlpha = 0.22;
            mandala(g, W / 2, square(W, H) ? 300 : 420, square(W, H) ? 330 : 420, C.peach, C.peachLight);
            g.restore();
            // triple border: thin, thick gold, thin
            const a = 30; const b = 46; const c = 66;
            strokePath(g, C.peach, 2, () => g.rect(a, a, W - 2 * a, H - 2 * a));
            strokePath(g, C.peach, 9, () => g.rect(b, b, W - 2 * b, H - 2 * b));
            strokePath(g, C.peachDeep, 2, () => g.rect(b, b, W - 2 * b, H - 2 * b));
            strokePath(g, rgba(C.peachLight, 0.8), 1.5, () => g.rect(c, c, W - 2 * c, H - 2 * c));
            // little diamonds between the thin and the thick line
            fillPath(g, C.peachLight, () => along(a + 8, a + 8, W - a - 8, H - a - 8, 28, 40, (x, y) => { g.moveTo(x, y - 3.5); g.lineTo(x + 3.5, y); g.lineTo(x, y + 3.5); g.lineTo(x - 3.5, y); }));
            // a band of hanging paisleys along the inner edge, top and bottom
            for (const [y, flip] of [[c + 6, 1], [H - c - 6, -1]]) {
                const n = 15; const L = c + 120; const R = W - c - 120;
                for (let i = 0; i <= n; i++) {
                    const x = L + (R - L) * i / n;
                    if (Math.abs(x - W / 2) < 100) continue;
                    paisley(g, x, y + flip * 22, 8, flip > 0 ? Math.PI : 0, rgba(C.peach, 0.9), C.redDeep, C.peach);
                }
            }
            // corners: a rosette and kolka
            for (const [x, y, sx, sy] of [[c, c, 1, 1], [W - c, c, -1, 1], [c, H - c, 1, -1], [W - c, H - c, -1, -1]]) {
                const ang = Math.atan2(sy, sx);
                for (const t of [-0.55, 0.55]) paisley(g, x + sx * 70 + Math.cos(ang + t * 1.6) * 30, y + sy * 70 + Math.sin(ang + t * 1.6) * 30, 16, ang + Math.PI / 2 + t * 2.2, C.peach, C.redDeep, C.peachLight);
                ring(g, x + sx * 32, y + sy * 32, 6, 8, 30, 9, C.peach, 0);
                disc(g, x + sx * 32, y + sy * 32, 9, C.peachLight); disc(g, x + sx * 32, y + sy * 32, 4, C.red);
            }
            // a lotus on the top edge, a smaller one at the foot
            lotus(g, W / 2, b + 4, 74, C.peach, C.peachLight, C.peachDeep);
            g.save(); g.translate(W / 2, H - b - 4); g.scale(1, -1); lotus(g, 0, 0, 50, C.peach, C.peachLight, C.peachDeep); g.restore();
        },
        credit: (W, H) => H - 104,
    },

    // alpana in red on paper: a vine border, a lotus medallion, a fan at the foot; for griha probesh, puja, annaprashan
    alpana: {
        label: 'আলপনা',
        ink: { heading: C.red, names: C.redDark, text: C.navy, soft: C.ink2, line: C.red, orn: C.red, orn2: C.peachDeep, credit: C.redDark },
        box: (W, H) => { const sq = square(W, H); const top = sq ? 268 : 330; return { x: 150, y: top, w: W - 300, h: H - top - (sq ? 205 : 245) }; },
        bg(g, W, H) {
            glow(g, W, H, C.paper, C.peachLight, 0.45);
            grain(g, W, H, [C.peachDeep, C.rule, C.redDark], Math.round(W * H / 200), 3, 0.09);
            const o = 36; const i = 110;
            g.lineCap = 'round';
            strokePath(g, C.red, 6, () => g.rect(o, o, W - 2 * o, H - 2 * o));
            strokePath(g, C.red, 3, () => g.rect(i, i, W - 2 * i, H - 2 * i));
            strokePath(g, C.red, 1.5, () => g.rect(i + 10, i + 10, W - 2 * i - 20, H - 2 * i - 20));
            // the vine: a wave between the two lines, a leaf on each crest, dots in each hollow
            const mid = (o + i) / 2; const amp = 15; const wl = 64;
            const vine = (x0, y0, x1, y1) => {
                const len = Math.hypot(x1 - x0, y1 - y0); const a = Math.atan2(y1 - y0, x1 - x0); const n = Math.round(len / wl); const step = len / n;
                const pt = (d, off) => [x0 + Math.cos(a) * d - Math.sin(a) * off, y0 + Math.sin(a) * d + Math.cos(a) * off];
                strokePath(g, C.redDark, 3.5, () => { for (let d = 0; d <= len; d += 4) { const [x, y] = pt(d, Math.sin(d / step * Math.PI) * amp); if (d) g.lineTo(x, y); else g.moveTo(x, y); } });
                for (let j = 0; j < n; j++) {
                    const d = step * (j + 0.5); const side = j % 2 ? -1 : 1;
                    const [x, y] = pt(d, side * amp);
                    fillPath(g, C.red, () => petalPath(g, x, y, 30, 10, a + side * Math.PI / 2 + (side > 0 ? -0.5 : 0.5)));
                    fillPath(g, C.peachDeep, () => petalPath(g, x, y, 18, 4, a + side * Math.PI / 2 + (side > 0 ? 0.45 : -0.45)));
                    const [dx, dy] = pt(d, -side * amp * 1.25);
                    fillPath(g, C.peachDeep, () => dot(g, dx, dy, 4));
                }
            };
            vine(i - 6, mid, W - i + 6, mid); vine(i - 6, H - mid, W - i + 6, H - mid);
            vine(mid, i - 6, mid, H - i + 6); vine(W - mid, i - 6, W - mid, H - i + 6);
            // corner rosettes over the vine's ends
            for (const [x, y] of [[mid, mid], [W - mid, mid], [mid, H - mid], [W - mid, H - mid]]) {
                disc(g, x, y, 34, C.paper);
                ring(g, x, y, 6, 8, 30, 10, C.red, 0, 3); ring(g, x, y, 6, 8, 20, 6, C.peachDeep, Math.PI / 8);
                disc(g, x, y, 7, C.redDark);
            }
            // a clear label in the middle of the bottom vine for the small credit
            fillPath(g, C.paper, () => g.roundRect(W / 2 - 112, H - mid - 22, 224, 44, 22));
            strokePath(g, C.red, 2, () => g.roundRect(W / 2 - 112, H - mid - 22, 224, 44, 22));
            for (const sg of [-1, 1]) disc(g, W / 2 + sg * 124, H - mid, 5, C.red);
            // a scalloped edge inside the inner line
            strokePath(g, rgba(C.red, 0.7), 2, () => along(i + 10, i + 10, W - i - 10, H - i - 10, 26, 30, (x, y, a) => { g.moveTo(x + Math.cos(a) * 13, y + Math.sin(a) * 13); g.arc(x, y, 13, a, a + Math.PI, false); }));
            // the lotus medallion, half over the top border
            const sq = square(W, H); const cy = sq ? 150 : 205; const R = sq ? 96 : 128;
            disc(g, W / 2, cy, R * 1.12, C.paper);
            ring(g, W / 2, cy, R * 0.32, 12, R * 0.72, R * 0.2, C.red, -Math.PI / 2, 3.5);
            ring(g, W / 2, cy, R * 0.32, 12, R * 0.48, R * 0.1, C.peachDeep, -Math.PI / 2);
            ring(g, W / 2, cy, R * 0.32, 12, R * 0.52, R * 0.14, C.red, -Math.PI / 2 + Math.PI / 12, 2);
            dotRing(g, W / 2, cy, R * 1.08, 30, 3.5, C.red);
            circle(g, W / 2, cy, R * 0.3, C.red, 3); dotRing(g, W / 2, cy, R * 0.2, 8, 4, C.redDark); disc(g, W / 2, cy, R * 0.09, C.red);
            // a small fan of petals at the foot
            const fy = H - (sq ? 150 : 185); const fs = sq ? 15 : 22;
            fan(g, W / 2, fy + 18, fs * 3.2, 9, C.red, C.peachDeep);
            disc(g, W / 2, fy + 18, fs * 0.5, C.redDark);
            for (const sg of [-1, 1]) { fillPath(g, C.peachDeep, () => { for (let j = 0; j < 3; j++) dot(g, W / 2 + sg * (110 + j * 26), fy + 10, 5 - j); }); }
            g.lineCap = 'butt';
        },
        credit: (W, H) => H - 73,
    },

    // a temple arch hung with a toran of mango leaves and marigolds, two lamps; for puja and griha probesh
    toran: {
        label: 'তোরণ',
        ink: { heading: C.red, names: C.redDark, text: C.navy, soft: C.ink2, line: C.peachDeep, orn: C.red, orn2: C.peachDeep, credit: C.peach },
        box: (W, H) => { const sq = square(W, H); const top = sq ? 255 : 365; return { x: 190, y: top, w: W - 380, h: H - top - (sq ? 180 : 220) }; },
        bg(g, W, H) {
            const sq = square(W, H);
            glow(g, W, H, C.redDeep, C.redDark, 0.5);
            grain(g, W, H, [C.peach, C.redDark], Math.round(W * H / 260), 5, 0.1);
            // faint mandalas on the outer ground
            g.save(); g.globalAlpha = 0.22; for (const [x, y] of [[0, H * 0.45], [W, H * 0.45], [0, H], [W, H]]) mandala(g, x, y, 200, C.peach, C.peachLight); g.restore();
            const L = 120; const R = W - 120; const bottom = H - 80; const rad = (R - L) / 2;
            const spring = sq ? 450 : 600; const rv = sq ? 255 : 400;
            const arch = () => { g.moveTo(L, bottom); g.lineTo(L, spring); g.ellipse(W / 2, spring, rad, rv, 0, Math.PI, 0); g.lineTo(R, bottom); g.closePath(); };
            // the panel, with a soft shadow
            g.save(); g.shadowColor = rgba(C.navy, 0.5); g.shadowBlur = 40; g.shadowOffsetY = 10; fillPath(g, C.paper, arch); g.restore();
            g.save(); g.beginPath(); arch(); g.clip(); grain(g, W, H, [C.peachDeep, C.rule], Math.round(W * H / 300), 6, 0.08);
            const gr = g.createRadialGradient(W / 2, spring - rv * 0.4, 0, W / 2, spring - rv * 0.4, rad * 1.1); gr.addColorStop(0, rgba(C.peachLight, 0.95)); gr.addColorStop(1, rgba(C.peachLight, 0));
            g.fillStyle = gr; g.fillRect(0, 0, W, H);
            g.save(); g.globalAlpha = 0.16; mandala(g, W / 2, spring - rv * 0.15, rad * 0.8, C.red, C.peachDeep); g.restore();
            g.restore();
            strokePath(g, C.peach, 16, arch);
            strokePath(g, C.peachDeep, 4, arch);
            g.save(); g.setLineDash([2, 12]); g.lineCap = 'round'; strokePath(g, C.peachLight, 5, arch); g.restore();
            // a lobed (cusped) inner edge, as on a temple arch
            const inner = 24; const n = 11;
            const on = (a, off) => [W / 2 + Math.cos(a) * (rad - off), spring + Math.sin(a) * (rv - off)];
            strokePath(g, C.redDark, 3, () => { for (let j = 0; j < n; j++) { const a0 = Math.PI + j * Math.PI / n; const a1 = a0 + Math.PI / n; const [x0, y0] = on(a0, inner); const [xm, ym] = on((a0 + a1) / 2, inner + 30); const [x1, y1] = on(a1, inner); if (!j) g.moveTo(x0, y0); g.quadraticCurveTo(xm, ym, x1, y1); } });
            fillPath(g, C.red, () => { for (let j = 0; j <= n; j++) { const [x, y] = on(Math.PI + j * Math.PI / n, inner - 2); dot(g, x, y, 6); } });
            // pillars down each side
            for (const x of [L + 28, R - 28]) {
                strokePath(g, C.redDark, 2, () => { g.moveTo(x, spring + 30); g.lineTo(x, bottom - 26); });
                fillPath(g, C.red, () => { g.rect(x - 18, spring + 6, 36, 12); g.rect(x - 18, bottom - 30, 36, 12); });
                fillPath(g, C.peachDeep, () => { for (let y = spring + 60; y < bottom - 50; y += 40) { g.moveTo(x, y - 7); g.lineTo(x + 7, y); g.lineTo(x, y + 7); g.lineTo(x - 7, y); } });
            }
            // the toran over the top of the card: a rope with mango leaves and marigolds
            const y0 = 46; const sag = sq ? 36 : 44;
            const at = (t) => [-20 + (W + 40) * t, y0 + 4 * sag * t * (1 - t)];
            strokePath(g, C.peachDeep, 5, () => { for (let t = 0; t <= 1.0001; t += 0.02) { const [x, y] = at(t); if (t) g.lineTo(x, y); else g.moveTo(x, y); } });
            const m2 = 17;
            for (let j = 0; j <= m2; j++) {
                const [x, y] = at(j / m2);
                if (j % 2) { leaf(g, x, y, sq ? 72 : 88, Math.PI / 2 - 0.1, C.peach, C.peachDeep); leaf(g, x, y, sq ? 58 : 70, Math.PI / 2 + 0.4, C.peachDeep, C.peachLight); }
                else { strokePath(g, C.peach, 2, () => { g.moveTo(x, y); g.lineTo(x, y + 40); }); marigold(g, x, y + 4, 20); marigold(g, x, y + 46, 15); }
            }
            // two lamps at the foot
            for (const x of [L + 100, R - 100]) diya(g, x, bottom - 52, 40);
        },
        credit: (W, H) => H - 40,
    },

    // a mihrab arch on a night-blue tiled ground, crescent and lanterns; for akika
    mihrab: {
        label: 'মেহরাব',
        ink: { heading: C.skyDeep, names: C.skyNight, text: C.navy, soft: C.ink2, line: C.peachDeep, orn: C.skyDeep, orn2: C.peachDeep, credit: C.peach },
        box: (W, H) => { const sq = square(W, H); const top = sq ? 330 : 470; return { x: 200, y: top, w: W - 400, h: H - top - (sq ? 175 : 205) }; },
        bg(g, W, H) {
            const sq = square(W, H);
            glow(g, W, H, C.skyNight, C.navy, 0.4);
            // eight-pointed stars, tiled
            const d = 90;
            strokePath(g, rgba(C.skyLight, 0.16), 1.5, () => { for (let y = 0; y <= H + d; y += d) for (let x = (y / d) % 2 ? d / 2 : 0; x <= W + d; x += d) star(g, x, y, d * 0.36, 8, 0.72, 0); });
            fillPath(g, rgba(C.peach, 0.18), () => { for (let y = 0; y <= H + d; y += d) for (let x = (y / d) % 2 ? d / 2 : 0; x <= W + d; x += d) dot(g, x, y, 3); });
            grain(g, W, H, [C.skyLight, C.peach], Math.round(W * H / 400), 9, 0.08);
            // frame
            strokePath(g, C.peach, 3, () => g.rect(28, 28, W - 56, H - 56));
            strokePath(g, rgba(C.peach, 0.6), 1.5, () => g.rect(40, 40, W - 80, H - 80));
            const L = 140; const R = W - 140; const bottom = H - 120; const spring = sq ? 380 : 520; const apex = sq ? 150 : 200;
            const arch = () => ogee(g, L, R, bottom, spring, apex);
            const arch2 = () => ogee(g, L - 26, R + 26, bottom + 26, spring, apex - 46);
            // the outer arch band in gold, with a pattern
            g.save(); g.shadowColor = rgba(C.navy, 0.7); g.shadowBlur = 40; fillPath(g, C.peach, arch2); g.restore();
            g.save(); g.beginPath(); arch2(); g.clip();
            const bg2 = g.createLinearGradient(0, apex - 46, 0, bottom); bg2.addColorStop(0, C.peach); bg2.addColorStop(1, C.peachDeep);
            g.fillStyle = bg2; g.fillRect(0, 0, W, H);
            strokePath(g, rgba(C.redDark, 0.25), 1.2, () => { for (let y = 0; y <= H; y += 26) for (let x = (y / 26) % 2 ? 13 : 0; x <= W; x += 26) star(g, x, y, 9, 8, 0.6, 0); });
            g.restore();
            // the paper panel
            fillPath(g, C.paper, arch);
            g.save(); g.beginPath(); arch(); g.clip();
            const pg = g.createLinearGradient(0, apex, 0, spring + 200); pg.addColorStop(0, C.skyTint); pg.addColorStop(1, C.paper);
            g.fillStyle = pg; g.fillRect(0, 0, W, H);
            grain(g, W, H, [C.skyDeep, C.peachDeep], Math.round(W * H / 350), 10, 0.06);
            // a faint star rosette inside the arch top
            g.save(); g.globalAlpha = 0.5;
            const rc = spring - (spring - apex) * 0.2;
            strokePath(g, C.skyLight, 2, () => { star(g, W / 2, rc, 110, 8, 0.72, 0); star(g, W / 2, rc, 76, 8, 0.72, Math.PI / 8); });
            dotRing(g, W / 2, rc, 130, 32, 3, C.peachDeep);
            g.restore();
            g.restore();
            strokePath(g, C.skyNight, 3, arch);
            strokePath(g, C.peachDeep, 1.5, () => ogee(g, L + 14, R - 14, bottom - 14, spring, apex + 22));
            // crescent and star over the apex
            const cy = apex - 92;
            fillPath(g, C.peach, () => { g.arc(W / 2, cy, 34, 0, TAU); g.arc(W / 2 + 15, cy - 8, 29, 0, TAU, true); });
            fillPath(g, C.peachLight, () => star(g, W / 2 + 16, cy - 4, 11, 5, 0.45));
            // two lanterns hanging beside the arch
            if (!sq) { for (const x of [84, W - 84]) lantern(g, x, 40, 170, 30); for (const x of [84, W - 84]) lantern(g, x, 40, 470, 20); }
            else for (const x of [84, W - 84]) lantern(g, x, 40, 100, 24);
            // a band of small arches at the foot of the panel
            fillPath(g, rgba(C.skyLight, 0.35), () => { const n = 12; const w = (R - L - 40) / n; for (let j = 0; j < n; j++) { const x = L + 20 + j * w; g.moveTo(x, bottom - 14); g.lineTo(x, bottom - 30); g.quadraticCurveTo(x + w / 2, bottom - 62, x + w, bottom - 30); g.lineTo(x + w, bottom - 14); g.closePath(); } });
        },
        credit: (W, H) => H - 64,
    },

    // watercolour flowers in pink and peach; for annaprashan and birthdays
    jolrong: {
        label: 'জলরঙা ফুল',
        ink: { heading: C.red, names: C.redDark, text: C.navy, soft: C.ink2, line: C.pink, orn: C.red, orn2: C.peachDeep, credit: C.redDark },
        box: (W, H) => { const sq = square(W, H); return { x: 150, y: sq ? 205 : 290, w: W - 300, h: H - (sq ? 205 : 290) - (sq ? 200 : 300) }; },
        bg(g, W, H) {
            g.fillStyle = C.paper; g.fillRect(0, 0, W, H);
            grain(g, W, H, [C.peachDeep, C.rule, C.skyDeep], Math.round(W * H / 180), 13, 0.08);
            const r0 = rng(21); const sq = square(W, H);
            // washes behind the flowers
            wash(g, 120, 120, 300, C.pink, r0); wash(g, 260, 60, 180, C.peach, r0);
            wash(g, W - 120, H - 140, 320, C.pink, r0); wash(g, W - 300, H - 60, 200, C.peach, r0); wash(g, W - 60, H - 330, 160, C.skyLight, r0, 7, 0.05);
            wash(g, 60, 330, 140, C.skyLight, r0, 7, 0.05);
            // leaves, then flowers, top left and bottom right
            const cluster = (x, y, dir) => {
                for (const [a, l] of [[0.1, 230], [0.75, 210], [1.4, 240], [-0.45, 150], [1.95, 150]]) sprig(g, x, y, l, a * dir + (dir < 0 ? Math.PI : 0), r0() > 0.5 ? C.skyDeep : C.sky);
                bloom(g, x + 20 * dir, y + 20 * dir, 92, C.pink, C.red, r0, 0.2);
                bloom(g, x + 160 * dir, y - 10 * dir, 60, C.peach, C.peachDeep, r0, 0.6);
                bloom(g, x - 20 * dir, y + 165 * dir, 58, C.pink, C.redDeep, r0, 1.1);
                bloom(g, x + 120 * dir, y + 130 * dir, 34, C.peachLight, C.peachDeep, r0, 0.9);
                for (const [dx, dy] of [[250, 70], [70, 250], [215, -40]]) { disc(g, x + dx * dir, y + dy * dir, 9, rgba(C.red, 0.6)); disc(g, x + dx * dir, y + dy * dir, 4, rgba(C.peach, 0.9)); }
            };
            const k = sq ? 0.95 : 1.3;
            g.save(); g.scale(k, k); cluster(70, 70, 1); g.restore();
            g.save(); g.translate(W, H); g.scale(k, k); cluster(-70, -70, -1); g.restore();
            // a thin gold frame with round corners
            strokePath(g, C.peachDeep, 2.5, () => g.roundRect(54, 54, W - 108, H - 108, 34));
            strokePath(g, rgba(C.peachDeep, 0.5), 1, () => g.roundRect(66, 66, W - 132, H - 132, 26));
            // a small sprig above the heading
            const sy = sq ? 150 : 215;
            for (const s of [-1, 1]) fillPath(g, rgba(C.sky, 0.6), () => petalPath(g, W / 2 + s * 12, sy + 4, 50, 11, s > 0 ? 0.25 : Math.PI - 0.25));
            bloom(g, W / 2, sy, 24, C.pink, C.red, r0, 0.3);
        },
        credit: (W, H) => H - 92,
    },

    // balloons, bunting and confetti; for birthdays
    utsav: {
        label: 'বেলুন',
        ink: { heading: C.red, names: C.skyNight, text: C.navy, soft: C.ink2, line: C.sky, orn: C.red, orn2: C.sky, credit: C.skyNight },
        box: (W, H) => { const sq = square(W, H); return { x: 165, y: sq ? 230 : 330, w: W - 330, h: H - (sq ? 230 : 330) - (sq ? 140 : 190) }; },
        bg(g, W, H, t) {
            const sq = square(W, H);
            const gr = g.createLinearGradient(0, 0, 0, H); gr.addColorStop(0, C.skyTint); gr.addColorStop(0.55, C.paper); gr.addColorStop(1, C.peachLight);
            g.fillStyle = gr; g.fillRect(0, 0, W, H);
            grain(g, W, H, [C.skyDeep, C.peachDeep], Math.round(W * H / 260), 17, 0.08);
            // a few soft rays from the top centre
            g.save(); g.globalAlpha = 0.25;
            for (let j = 0; j < 16; j++) { const a = Math.PI * (0.08 + 0.84 * j / 15); fillPath(g, j % 2 ? C.white : C.skyTint, () => { g.moveTo(W / 2, -60); g.arc(W / 2, -60, H * 1.2, a - 0.035, a + 0.035); }); }
            g.restore();
            // confetti outside the words
            const r0 = rng(5); const box = t.box; const cols = [C.red, C.sky, C.peachDeep, C.pink, C.skyDeep, C.peach];
            for (let j = 0; j < 140; j++) {
                const x = r0() * W; const y = r0() * H;
                if (x > box.x - 20 && x < box.x + box.w + 20 && y > box.y - 10 && y < box.y + box.h + 10) continue;
                if (Math.abs(x - W / 2) < 130 && y > H - 110) continue;
                const col = cols[j % cols.length]; const s = 5 + r0() * 9;
                if (j % 3 === 0) fillPath(g, col, () => star(g, x, y, s * 1.3, 5, 0.45, r0()));
                else if (j % 3 === 1) { g.save(); g.translate(x, y); g.rotate(r0() * 3); g.fillStyle = col; g.fillRect(-s, -s * 0.35, s * 2, s * 0.7); g.restore(); }
                else fillPath(g, col, () => dot(g, x, y, s * 0.55));
            }
            // bunting: two swags across the top
            const flags = (x0, y0, x1, y1, sag, n, off) => {
                const at = (q) => [x0 + (x1 - x0) * q, y0 + (y1 - y0) * q + 4 * sag * q * (1 - q)];
                strokePath(g, C.skyNight, 2.5, () => { for (let q = 0; q <= 1.0001; q += 0.02) { const [x, y] = at(q); if (q) g.lineTo(x, y); else g.moveTo(x, y); } });
                for (let j = 0; j < n; j++) {
                    const q0 = (j + 0.15) / n; const q1 = (j + 0.85) / n; const [ax, ay] = at(q0); const [bx, by] = at(q1);
                    const nx = (ax + bx) / 2; const ny = (ay + by) / 2 + 58;
                    fillPath(g, cols[(j + off) % cols.length], () => { g.moveTo(ax, ay); g.lineTo(bx, by); g.lineTo(nx, ny); });
                    fillPath(g, rgba(C.white, 0.7), () => dot(g, nx * 0.4 + (ax + bx) * 0.3, ny * 0.4 + (ay + by) * 0.3 - 2, 4));
                }
            };
            flags(-10, 40, W / 2, 70, 60, 7, 0); flags(W / 2, 70, W + 10, 40, 60, 7, 3);
            // balloon bunches in two corners
            const bunch = (x, y, k, colsB) => {
                const list = [[-60, 20, colsB[0]], [55, 0, colsB[1]], [0, -60, colsB[2]], [-10, 70, colsB[3]]];
                for (const [dx, dy, col] of list) balloon(g, x + dx * k, y + dy * k, 52 * k, col, (dx / 400), 200 * k);
            };
            if (sq) { bunch(115, 180, 0.75, [C.red, C.sky, C.peach, C.pink]); bunch(W - 115, H - 280, 0.7, [C.skyDeep, C.pink, C.red, C.peach]); }
            else { bunch(135, 330, 0.95, [C.red, C.sky, C.peach, C.pink]); bunch(W - 135, H - 420, 0.9, [C.skyDeep, C.pink, C.red, C.peach]); }
            // a gift box near the foot on the left
            const gx = sq ? 100 : 120; const gy = H - (sq ? 150 : 175); const gs = sq ? 54 : 66;
            fillPath(g, C.red, () => g.rect(gx - gs / 2, gy - gs / 2, gs, gs));
            fillPath(g, C.peach, () => { g.rect(gx - 7, gy - gs / 2, 14, gs); g.rect(gx - gs / 2 - 6, gy - gs / 2 - 14, gs + 12, 16); });
            fillPath(g, C.peachDeep, () => { petalPath(g, gx, gy - gs / 2 - 14, 30, 12, -2.3); petalPath(g, gx, gy - gs / 2 - 14, 30, 12, -0.84); });
            // a dashed frame
            g.setLineDash([16, 10]);
            strokePath(g, rgba(C.skyDeep, 0.7), 3, () => g.roundRect(40, 40, W - 80, H - 80, 40));
            g.setLineDash([]);
        },
        credit: (W, H) => H - 66,
    },

    // quiet and modern: a large first letter, hairlines, the fan; for anything
    saral: {
        label: 'সরল আধুনিক',
        ink: { heading: C.red, names: C.navy, text: C.ink2, soft: C.ink2, line: C.red, orn: C.red, orn2: C.peachDeep, credit: C.ink2 },
        headingFont: 'serif', headingWeight: '700 ', headingScale: 0.62,
        box: (W, H) => { const sq = square(W, H); return { x: 150, y: sq ? 320 : 430, w: W - 300, h: H - (sq ? 320 : 430) - (sq ? 130 : 170) }; },
        divider: (g, cx, y, k, ink) => { fillPath(g, ink.line, () => g.rect(cx - 50 * k, y - 2 * k, 100 * k, 4 * k)); disc(g, cx + 70 * k, y, 5 * k, ink.orn2); disc(g, cx - 70 * k, y, 5 * k, ink.orn2); },
        bg(g, W, H, t) {
            const sq = square(W, H);
            glow(g, W, H, C.white, C.paper, 0.35);
            grain(g, W, H, [C.ink2, C.peachDeep], Math.round(W * H / 220), 19, 0.07);
            // a monogram: the first letter of the names in a ring, at the top
            const my = sq ? 190 : 250; const mr = sq ? 88 : 118;
            const halo = g.createRadialGradient(W / 2, my, 0, W / 2, my, mr * 1.9);
            halo.addColorStop(0, rgba(C.peachLight, 1)); halo.addColorStop(1, rgba(C.peachLight, 0));
            g.fillStyle = halo; g.fillRect(W / 2 - mr * 2, my - mr * 2, mr * 4, mr * 4);
            circle(g, W / 2, my, mr, C.navy, 1.5);
            dotRing(g, W / 2, my, mr + 16, 48, 2.6, C.peachDeep);
            for (let j = 0; j < 7; j++) { const a = -Math.PI + (j + 0.5) * Math.PI / 7; fillPath(g, j % 2 ? C.peachDeep : C.red, () => petalPath(g, W / 2, my - mr - 26, 42, 10, a)); }
            disc(g, W / 2, my - mr - 26, 7, C.navy);
            if (t.initial) {
                let size = mr * 1.25;
                g.save(); g.font = `${size}px ${t.font.hand}`;
                const wide = g.measureText(t.initial).width; if (wide > mr * 1.4) { size = size * mr * 1.4 / wide; g.font = `${size}px ${t.font.hand}`; }
                g.textAlign = 'center'; g.textBaseline = 'middle'; g.fillStyle = C.red;
                g.fillText(t.initial, W / 2, my + size * 0.08); g.restore();
            }
            // hairline frame with red corner marks
            strokePath(g, C.navy, 1.5, () => g.rect(70, 70, W - 140, H - 140));
            fillPath(g, C.red, () => { for (const [x, y, sx, sy] of [[70, 70, 1, 1], [W - 70, 70, -1, 1], [70, H - 70, 1, -1], [W - 70, H - 70, -1, -1]]) { g.rect(x - (sx < 0 ? 6 : 0), y - (sy < 0 ? 46 : 0), 6, 46); g.rect(x - (sx < 0 ? 46 : 0), y - (sy < 0 ? 6 : 0), 46, 6); } });
            // thin sky lines either side of the monogram
            for (const sgn of [-1, 1]) fillPath(g, C.sky, () => g.rect(W / 2 + sgn * (mr + 40) - (sgn < 0 ? 200 : 0), my - 1, 200, 2));
            // a strip of the sky colour at the foot
            g.fillStyle = C.skyTint; g.fillRect(71, H - 71 - 12, W - 142, 12);
        },
        credit: (W, H) => H - 108,
    },

    // D390, West Bengal now: the fish pair, betel leaves and conches on turmeric; for biye and gaye holud
    jora: {
        label: 'জোড়া মাছ',
        ink: { heading: C.red, names: C.redDark, text: C.navy, soft: C.ink2, line: C.red, orn: C.red, orn2: C.peachDeep, credit: C.redDark },
        box: (W, H) => { const sq = square(W, H); const top = sq ? 300 : 430; return { x: 150, y: top, w: W - 300, h: H - top - (sq ? 160 : 200) }; },
        bg(g, W, H) {
            const sq = square(W, H);
            glow(g, W, H, C.peachLight, C.peach, 0.4);
            grain(g, W, H, [C.peachDeep, C.redDark], Math.round(W * H / 220), 23, 0.1);
            // red frame with a band of fish scales
            const o = 30; const i = 74;
            strokePath(g, C.red, 8, () => g.rect(o, o, W - 2 * o, H - 2 * o));
            strokePath(g, C.red, 3, () => g.rect(i, i, W - 2 * i, H - 2 * i));
            g.save(); g.beginPath(); g.rect(o + 4, o + 4, W - 2 * o - 8, H - 2 * o - 8); g.rect(i, i, W - 2 * i, H - 2 * i); g.clip('evenodd');
            strokePath(g, rgba(C.red, 0.6), 2, () => { const r = 11; for (let y = o; y < H; y += r * 1.3) for (let x = o + ((y / (r * 1.3)) % 2 ? r : 0); x < W; x += r * 2) { g.moveTo(x - r, y); g.arc(x, y, r, Math.PI, 0, true); } });
            g.restore();
            // betel leaves in the corners
            for (const [x, y, sx, sy] of [[i, i, 1, 1], [W - i, i, -1, 1], [i, H - i, 1, -1], [W - i, H - i, -1, -1]]) {
                const ang = Math.atan2(sy, sx);
                paan(g, x + sx * 40, y + sy * 40, 74, ang - Math.PI / 2, C.redDark, C.peach);
                disc(g, x + sx * 8, y + sy * 8, 10, C.peachDeep);
            }
            // the medallion: two fish round a circle, betel leaves either side, a conch under it
            const cy = sq ? 165 : 245; const R = sq ? 105 : 140;
            for (const s of [-1, 1]) { paan(g, W / 2 + s * R * 1.35, cy + R * 0.1, R * 0.72, s * 1.1 + Math.PI, C.redDark, C.peach); paan(g, W / 2 + s * R * 1.2, cy - R * 0.45, R * 0.48, s * 0.55 + Math.PI, C.red, C.peachLight); }
            disc(g, W / 2, cy, R * 1.04, C.paper);
            circle(g, W / 2, cy, R * 1.04, C.red, 5); dotRing(g, W / 2, cy, R * 0.94, 36, 3, C.peachDeep);
            fish(g, W / 2 - R * 0.05, cy - R * 0.33, R * 1.25, -0.12, C.red, C.peach, C.redDark);
            fish(g, W / 2 + R * 0.05, cy + R * 0.33, R * 1.25, Math.PI - 0.12, C.red, C.peach, C.redDark);
            // a conch at the foot, over the credit
            const fy = H - (sq ? 112 : 130);
            conch(g, W / 2, fy, sq ? 16 : 20, Math.PI / 2);
            for (const s of [-1, 1]) fillPath(g, C.red, () => { for (let j = 0; j < 3; j++) dot(g, W / 2 + s * (52 + j * 20), fy, 5 - j * 1.3); });
        },
        credit: (W, H) => H - 52,
    },

    // the white conch and red coral bangles, linked, on night blue with gold; for biye and bouvat
    shankha: {
        label: 'শাঁখা-পলা', dark: true,
        ink: { heading: C.peach, names: C.white, text: C.peachLight, soft: C.peach, line: C.peach, orn: C.peach, orn2: C.pink, credit: C.peach },
        box: (W, H) => { const sq = square(W, H); const top = sq ? 305 : 440; return { x: 150, y: top, w: W - 300, h: H - top - (sq ? 165 : 205) }; },
        bg(g, W, H) {
            const sq = square(W, H);
            glow(g, W, H, C.skyNight, C.navy, 0.3);
            grain(g, W, H, [C.peach, C.skyLight], Math.round(W * H / 320), 29, 0.08);
            g.save(); g.globalAlpha = 0.1; mandala(g, W / 2, H * 0.55, W * 0.48, C.peach, C.peachLight); g.restore();
            const a = 32; const b = 50;
            strokePath(g, C.peach, 2, () => g.rect(a, a, W - 2 * a, H - 2 * a));
            strokePath(g, C.peach, 6, () => g.rect(b, b, W - 2 * b, H - 2 * b));
            strokePath(g, C.peachDeep, 1.5, () => g.rect(b + 10, b + 10, W - 2 * b - 20, H - 2 * b - 20));
            // corners: a small linked pair
            for (const [x, y] of [[b + 52, b + 52], [W - b - 52, b + 52], [b + 52, H - b - 52], [W - b - 52, H - b - 52]]) bangles(g, x, y, 22);
            // a gold swag and the big pair at the top
            const cy = sq ? 150 : 245; const R = sq ? 86 : 128;
            const halo = g.createRadialGradient(W / 2, cy, 0, W / 2, cy, R * 2.4); halo.addColorStop(0, rgba(C.peach, 0.3)); halo.addColorStop(1, rgba(C.peach, 0));
            g.fillStyle = halo; g.fillRect(W / 2 - R * 2.4, cy - R * 2.4, R * 4.8, R * 4.8);
            bangles(g, W / 2, cy, R);
            disc(g, W / 2, cy - R * 1.22, R * 0.09, C.red); disc(g, W / 2, cy - R * 1.22, R * 0.04, C.pink);
            const sw = (q) => [W / 2 + (q - 0.5) * 2 * R * 2.6, cy + R * 1.25 + Math.sin(Math.PI * q) * R * 0.25];
            fillPath(g, C.peach, () => { for (let q = 0; q <= 1.0001; q += 1 / 40) { const [x, y] = sw(q); dot(g, x, y, q * 40 % 2 ? 2.4 : 4); } });
            // a row of small bangles along the foot
            const n = 13; const fy = H - (sq ? 112 : 128);
            for (let j = 0; j < n; j++) bangle(g, W / 2 + (j - (n - 1) / 2) * 34, fy, 15, j % 2 ? 'pola' : 'shankha');
        },
        credit: (W, H) => H - 82,
    },

    // a Banarasi sari: maroon field with gold buti, a zari border, a wide pallu at the foot; for biye and bouvat
    benarasi: {
        label: 'বেনারসি', dark: true,
        ink: { heading: C.peach, names: C.white, text: C.peachLight, soft: C.peach, line: C.peach, orn: C.peach, orn2: C.peachLight, credit: C.peach },
        box: (W, H) => { const sq = square(W, H); const top = sq ? 185 : 240; return { x: 160, y: top, w: W - 320, h: H - top - (sq ? 280 : 400) }; },
        bg(g, W, H) {
            const sq = square(W, H);
            glow(g, W, H, C.red, C.redDark, 0.38);
            // the weave's sheen and gold buti on a diamond grid
            fillPath(g, rgba(C.redDark, 0.12), () => { for (let x = 0; x < W; x += 4) g.rect(x, 0, 1.5, H); });
            const d = 74;
            for (let y = 150; y < H - 120; y += d) for (let x = ((y - 150) / d) % 2 ? d / 2 : 0; x < W; x += d) { ring(g, x, y, 1.5, 4, 11, 4.5, rgba(C.peach, 0.5), Math.PI / 4); disc(g, x, y, 2.5, rgba(C.peach, 0.6)); }
            // side borders: thin zari lines
            for (const x of [44, W - 44]) { fillPath(g, C.peach, () => g.rect(x - 10, 0, 20, H)); strokePath(g, C.redDark, 2, () => { g.moveTo(x, 0); g.lineTo(x, H); }); fillPath(g, C.redDark, () => { for (let y = 10; y < H; y += 22) { g.moveTo(x, y - 5); g.lineTo(x + 5, y); g.lineTo(x, y + 5); g.lineTo(x - 5, y); } }); }
            for (const x of [64, W - 64]) strokePath(g, C.peach, 1.5, () => { g.moveTo(x, 0); g.lineTo(x, H); });
            // top border and the pallu
            zari(g, 0, W, 34, sq ? 70 : 86, 1);
            const ph = sq ? 200 : 290; zari(g, 0, W, H - ph - 50, ph, -1);
            // a lotus at the top centre of the field
            lotus(g, W / 2, (sq ? 34 + 70 : 34 + 86) + 30, 44, C.peach, C.peachLight, C.peachDeep);
        },
        credit: (W, H) => H - 25,
    },

    // patachitra: bold outlined bands, folk flowers, two birds round a flowering tree; for biye and annaprashan
    pot: {
        label: 'পটচিত্র',
        ink: { heading: C.red, names: C.navy, text: C.navy, soft: C.ink2, line: C.navy, orn: C.red, orn2: C.sky, credit: C.navy },
        box: (W, H) => { const sq = square(W, H); const top = sq ? 330 : 470; return { x: 175, y: top, w: W - 350, h: H - top - (sq ? 165 : 200) }; },
        bg(g, W, H) {
            const sq = square(W, H);
            glow(g, W, H, C.paper, C.peachLight, 0.45);
            grain(g, W, H, [C.peachDeep, C.navy], Math.round(W * H / 220), 31, 0.07);
            // bands: maroon with dots, then folk flowers between bold lines
            const o = 26; const w1 = 30; const w2 = 64;
            fillPath(g, C.redDark, () => { g.rect(o, o, W - 2 * o, w1); g.rect(o, H - o - w1, W - 2 * o, w1); g.rect(o, o, w1, H - 2 * o); g.rect(W - o - w1, o, w1, H - 2 * o); });
            fillPath(g, C.peachLight, () => along(o + w1 / 2, o + w1 / 2, W - o - w1 / 2, H - o - w1 / 2, 26, 10, (x, y) => dot(g, x, y, 4)));
            const p = o + w1; const q = p + w2;
            fillPath(g, C.peach, () => { g.rect(p, p, W - 2 * p, w2); g.rect(p, H - q, W - 2 * p, w2); g.rect(p, p, w2, H - 2 * p); g.rect(W - q, p, w2, H - 2 * p); });
            strokePath(g, C.navy, 4, () => { g.rect(p, p, W - 2 * p, H - 2 * p); g.rect(q, q, W - 2 * q, H - 2 * q); });
            let n = 0;
            along(p + w2 / 2, p + w2 / 2, W - p - w2 / 2, H - p - w2 / 2, 76, 76, (x, y) => folkFlower(g, x, y, 24, n++ % 2 ? C.red : C.sky, C.peachDeep));
            for (const [x, y] of [[p + w2 / 2, p + w2 / 2], [W - p - w2 / 2, p + w2 / 2], [p + w2 / 2, H - p - w2 / 2], [W - p - w2 / 2, H - p - w2 / 2]]) {
                fillPath(g, C.navy, () => g.rect(x - w2 / 2, y - w2 / 2, w2, w2)); folkFlower(g, x, y, 22, C.peach, C.red);
            }
            strokePath(g, C.navy, 1.5, () => g.rect(q + 12, q + 12, W - 2 * q - 24, H - 2 * q - 24));
            // the tree of life with two birds
            const k = sq ? 0.72 : 1; const ty = sq ? 290 : 400; const cx = W / 2;
            strokePath(g, C.navy, 5 * k, () => { g.moveTo(cx, ty); g.bezierCurveTo(cx - 20 * k, ty - 80 * k, cx + 20 * k, ty - 140 * k, cx, ty - 210 * k); });
            for (const [dy, s] of [[-60, -1], [-100, 1], [-140, -1], [-170, 1]]) { const lx = cx + (dy === -100 || dy === -170 ? 6 : -6) * k; fillPath(g, C.peachDeep, () => petalPath(g, lx, ty + dy * k, 62 * k, 16 * k, s > 0 ? -0.5 : Math.PI + 0.5)); strokePath(g, C.navy, 2.5 * k, () => petalPath(g, lx, ty + dy * k, 62 * k, 16 * k, s > 0 ? -0.5 : Math.PI + 0.5)); }
            folkFlower(g, cx, ty - 225 * k, 44 * k, C.red, C.peach);
            folkBird(g, cx - 150 * k, ty - 95 * k, 70 * k, 1, C.red, C.peach);
            folkBird(g, cx + 150 * k, ty - 95 * k, 70 * k, -1, C.skyDeep, C.peach);
            strokePath(g, C.navy, 3 * k, () => { g.moveTo(cx - 260 * k, ty); g.lineTo(cx + 260 * k, ty); });
            fillPath(g, C.red, () => { for (let j = -6; j <= 6; j++) if (j) dot(g, cx + j * 40 * k, ty + 14 * k, 4 * k); });
        },
        credit: (W, H) => H - 150,
    },

    // Bishnupur terracotta: a border of fired-clay tiles, a temple cornice and three arches; for puja, upanayan, griha probesh
    terracotta: {
        label: 'টেরাকোটা',
        ink: { heading: C.redDark, names: C.redDark, text: C.navy, soft: C.ink2, line: C.peachDeep, orn: C.redDark, orn2: C.peachDeep, credit: C.redDark },
        box: (W, H) => { const sq = square(W, H); const top = sq ? 325 : 440; return { x: 175, y: top, w: W - 350, h: H - top - (sq ? 200 : 230) }; },
        bg(g, W, H) {
            const sq = square(W, H);
            glow(g, W, H, C.peachDeep, C.redDark, 0.5);
            // tiles round the edge
            const s = 84; const r0 = rng(37); let k2 = 0;
            const cols = Math.floor((W - 40) / s); const ox = (W - cols * s) / 2;
            const rows = Math.floor((H - 40) / s); const oy = (H - rows * s) / 2;
            for (let c = 0; c < cols; c++) for (const r of [0, rows - 1]) tile(g, ox + c * s, oy + r * s, s, (c + r) % 4, 0.1 + r0() * 0.25);
            for (let r = 1; r < rows - 1; r++) for (const c of [0, cols - 1]) tile(g, ox + c * s, oy + r * s, s, (k2++ + r) % 4, 0.1 + r0() * 0.25);
            // the panel, plastered and warm
            const L = ox + s + 14; const R = ox + (cols - 1) * s - 14; const T = oy + s + 14; const B = oy + (rows - 1) * s - 14;
            g.save(); g.shadowColor = rgba(C.redDark, 0.6); g.shadowBlur = 24; fillPath(g, C.paper, () => g.rect(L, T, R - L, B - T)); g.restore();
            g.save(); g.beginPath(); g.rect(L, T, R - L, B - T); g.clip();
            const gr = g.createRadialGradient(W / 2, T + 200, 0, W / 2, T + 200, W * 0.8); gr.addColorStop(0, C.paper); gr.addColorStop(1, C.peachLight);
            g.fillStyle = gr; g.fillRect(L, T, R - L, B - T);
            grain(g, W, H, [C.peachDeep, C.redDark], Math.round(W * H / 260), 41, 0.07);
            // a curved Bengal cornice and three arches under it
            const ck = sq ? 0.75 : 1; const cy = T + 70 * ck;
            const curve = (y) => { g.moveTo(L, y + 30 * ck); g.quadraticCurveTo(W / 2, y - 40 * ck, R, y + 30 * ck); };
            strokePath(g, C.peachDeep, 14 * ck, () => curve(cy)); strokePath(g, C.redDark, 3 * ck, () => curve(cy - 9 * ck)); strokePath(g, C.redDark, 3 * ck, () => curve(cy + 9 * ck));
            fillPath(g, C.peachDeep, () => { for (let x = L + 30; x < R; x += 34) { const t = (x - L) / (R - L); const y = cy + 30 * ck - 4 * 35 * ck * t * (1 - t) + 16 * ck; dot(g, x, y, 4.5 * ck); } });
            const aw = (R - L - 120) / 3; const ab = cy + (sq ? 150 : 210) * ck; const ah = (sq ? 80 : 120) * ck;
            for (let j = 0; j < 3; j++) {
                const x0 = L + 60 + j * aw + 14; const x1 = x0 + aw - 28; const xm = (x0 + x1) / 2;
                const arch = () => { g.moveTo(x0, ab); g.lineTo(x0, ab - ah * 0.45); g.quadraticCurveTo(x0, ab - ah, xm, ab - ah * 1.05); g.quadraticCurveTo(x1, ab - ah, x1, ab - ah * 0.45); g.lineTo(x1, ab); };
                fillPath(g, rgba(C.peachDeep, 0.16), arch); strokePath(g, C.peachDeep, 6 * ck, arch); strokePath(g, C.redDark, 2 * ck, arch);
                ring(g, xm, ab - ah * 0.5, 3, 8, 22 * ck, 7 * ck, rgba(C.redDark, 0.5)); disc(g, xm, ab - ah * 0.5, 5 * ck, C.peachDeep);
            }
            strokePath(g, C.peachDeep, 3, () => { g.moveTo(L + 40, ab + 8); g.lineTo(R - 40, ab + 8); });
            g.restore();
            strokePath(g, C.redDark, 3, () => g.rect(L, T, R - L, B - T));
        },
        // inside the panel, just above its foot (the tiles' rows decide where that is)
        credit: (W, H) => { const rows = Math.floor((H - 40) / 84); return (H - rows * 84) / 2 + (rows - 1) * 84 - 14 - 26; },
    },

    // kantha: running stitches round the edge, a stitched lotus, paisleys and fish; for annaprashan and sadh
    kantha: {
        label: 'কাঁথা',
        ink: { heading: C.red, names: C.navy, text: C.navy, soft: C.ink2, line: C.skyDeep, orn: C.red, orn2: C.skyDeep, credit: C.navy },
        box: (W, H) => { const sq = square(W, H); const top = sq ? 290 : 400; return { x: 160, y: top, w: W - 320, h: H - top - (sq ? 210 : 230) }; },
        bg(g, W, H) {
            const sq = square(W, H);
            g.fillStyle = C.paper; g.fillRect(0, 0, W, H);
            // the cloth: a fine weave
            strokePath(g, rgba(C.rule, 0.7), 1, () => { for (let y = 0; y < H; y += 5) { g.moveTo(0, y); g.lineTo(W, y); } });
            strokePath(g, rgba(C.rule, 0.4), 1, () => { for (let x = 0; x < W; x += 5) { g.moveTo(x, 0); g.lineTo(x, H); } });
            grain(g, W, H, [C.peachDeep, C.skyDeep], Math.round(W * H / 300), 43, 0.06);
            // rows of running stitch in different threads
            for (const [inset, col, lw] of [[34, C.red, 4], [48, C.skyDeep, 3], [62, C.peachDeep, 3], [104, C.navy, 2.5], [118, C.red, 3]]) stitch(g, col, lw, () => g.rect(inset, inset, W - 2 * inset, H - 2 * inset));
            stitch(g, C.red, 2.5, () => { const a = 76; const b = 92; const step = 18; const zig = (x0, y0, x1, y1, n0) => { const len = Math.hypot(x1 - x0, y1 - y0); const n = Math.round(len / step); for (let j = 0; j <= n; j++) { const t = j / n; const x = x0 + (x1 - x0) * t; const y = y0 + (y1 - y0) * t; const o2 = (j % 2 ? b - a : 0); if (x0 === x1) { if (j) g.lineTo(x + (n0 * o2), y); else g.moveTo(x + n0 * o2, y); } else { if (j) g.lineTo(x, y + n0 * o2); else g.moveTo(x, y + n0 * o2); } } }; zig(a, a, W - a, a, 1); zig(W - a, a, W - a, H - a, -1); zig(W - a, H - a, a, H - a, -1); zig(a, H - a, a, a, 1); }, [7, 6]);
            // corners: a stitched flower with a filled heart
            for (const [x, y] of [[165, 165], [W - 165, 165], [165, H - 165], [W - 165, H - 165]]) {
                const r = square(W, H) ? 34 : 42;
                stitch(g, C.red, 2.5, () => { for (let j = 0; j < 8; j++) petalPath(g, x, y, r, r * 0.34, j * TAU / 8); }, [6, 5]);
                stitch(g, C.skyDeep, 2, () => { for (let j = 0; j < 8; j++) petalPath(g, x, y, r * 0.55, r * 0.16, (j + 0.5) * TAU / 8); }, [5, 4]);
                disc(g, x, y, r * 0.16, C.peachDeep);
            }
            // a stitched lotus at the top
            const cy = sq ? 165 : 215; const R = sq ? 80 : 100;
            stitch(g, C.red, 3, () => { for (let j = 0; j < 12; j++) petalPath(g, W / 2 + Math.cos(-Math.PI / 2 + j * TAU / 12) * R * 0.3, cy + Math.sin(-Math.PI / 2 + j * TAU / 12) * R * 0.3, R * 0.7, R * 0.2, -Math.PI / 2 + j * TAU / 12); }, [8, 6]);
            stitch(g, C.skyDeep, 2.5, () => { for (let j = 0; j < 12; j++) petalPath(g, W / 2 + Math.cos(-Math.PI / 2 + (j + 0.5) * TAU / 12) * R * 0.3, cy + Math.sin(-Math.PI / 2 + (j + 0.5) * TAU / 12) * R * 0.3, R * 0.45, R * 0.12, -Math.PI / 2 + (j + 0.5) * TAU / 12); }, [6, 5]);
            for (const [r2, col] of [[R * 0.28, C.peachDeep], [R * 0.18, C.red], [R * 0.08, C.skyDeep]]) stitch(g, col, 3, () => g.arc(W / 2, cy, r2, 0, TAU), [5, 4]);
            stitch(g, C.peachDeep, 2.5, () => g.arc(W / 2, cy, R * 1.08, 0, TAU), [8, 7]);
            // little stitched fish at the foot
            const fy = H - (sq ? 172 : 175);
            for (const sg of [-1, 1]) {
                g.save(); g.translate(W / 2 + sg * 70, fy); g.scale(sg, 1);
                stitch(g, C.skyDeep, 2.5, () => { g.moveTo(40, 0); g.bezierCurveTo(30, -18, 0, -20, -24, -4); g.lineTo(-40, -16); g.lineTo(-36, 0); g.lineTo(-40, 16); g.lineTo(-24, 4); g.bezierCurveTo(0, 20, 30, 18, 40, 0); }, [6, 5]);
                disc(g, 26, -4, 3, C.navy); g.restore();
            }
            disc(g, W / 2, fy, 5, C.red);
        },
        credit: (W, H) => H - (square(W, H) ? 128 : 140),
    },

    // the mangal ghot under marigold strings on turmeric; for upanayan, puja and griha probesh
    ghot: {
        label: 'মঙ্গলঘট',
        ink: { heading: C.red, names: C.redDark, text: C.navy, soft: C.ink2, line: C.peachDeep, orn: C.red, orn2: C.peachDeep, credit: C.redDark },
        box: (W, H) => { const sq = square(W, H); const top = sq ? 330 : 475; return { x: 190, y: top, w: W - 380, h: H - top - (sq ? 140 : 175) }; },
        bg(g, W, H) {
            const sq = square(W, H);
            glow(g, W, H, C.peachLight, C.peach, 0.35);
            grain(g, W, H, [C.peachDeep, C.redDark], Math.round(W * H / 220), 47, 0.1);
            // the paper panel with a scalloped red edge
            const L = 120; const R = W - 120; const T = sq ? 205 : 285; const B = H - 70;
            g.save(); g.shadowColor = rgba(C.redDark, 0.3); g.shadowBlur = 24; g.shadowOffsetY = 6; fillPath(g, C.paper, () => g.roundRect(L, T, R - L, B - T, 26)); g.restore();
            strokePath(g, C.red, 4, () => g.roundRect(L + 12, T + 12, R - L - 24, B - T - 24, 18));
            strokePath(g, rgba(C.red, 0.55), 2, () => along(L + 26, T + 26, R - 26, B - 26, 24, 30, (x, y, a) => { g.moveTo(x + Math.cos(a) * 10, y + Math.sin(a) * 10); g.arc(x, y, 10, a, a + Math.PI, false); }));
            // a band of red and gold at the very top, with marigold strings hanging from it
            fillPath(g, C.red, () => g.rect(0, 0, W, 28)); fillPath(g, C.peach, () => { for (let x = 0; x < W; x += 30) { g.moveTo(x, 28); g.lineTo(x + 15, 44); g.lineTo(x + 30, 28); } });
            const strings = sq ? [[48, 5], [W - 48, 5], [96, 3], [W - 96, 3]] : [[50, 9], [W - 50, 9], [100, 6], [W - 100, 6]];
            for (const [x, n] of strings) genda(g, x, 40, n, sq ? 17 : 21);
            // the ghot, with a soft light behind
            const s = sq ? 190 : 250; const by = T + (sq ? 95 : 125);
            const halo = g.createRadialGradient(W / 2, by - s * 0.6, 0, W / 2, by - s * 0.6, s * 1.2); halo.addColorStop(0, rgba(C.peachLight, 0.95)); halo.addColorStop(1, rgba(C.peachLight, 0));
            g.fillStyle = halo; g.fillRect(W / 2 - s * 1.2, by - s * 1.8, s * 2.4, s * 2.4);
            ghot(g, W / 2, by, s);
            for (const sg of [-1, 1]) fillPath(g, C.peachDeep, () => { for (let j = 0; j < 4; j++) dot(g, W / 2 + sg * (s * 0.55 + j * 24), by - 4, 5 - j); });
        },
        credit: (W, H) => H - 98,
    },

    // Kolkata in line: the Victoria dome, the Howrah bridge, a tram; for city weddings and any party
    kolkata: {
        label: 'কলকাতা',
        ink: { heading: C.red, names: C.navy, text: C.navy, soft: C.ink2, line: C.skyDeep, orn: C.red, orn2: C.skyDeep, credit: C.navy },
        box: (W, H) => { const sq = square(W, H); return { x: 150, y: sq ? 120 : 160, w: W - 300, h: H - (sq ? 120 : 160) - (sq ? 395 : 520) }; },
        bg(g, W, H) {
            const sq = square(W, H);
            const gr = g.createLinearGradient(0, 0, 0, H); gr.addColorStop(0, C.paper); gr.addColorStop(0.55, C.paper); gr.addColorStop(1, C.peachLight);
            g.fillStyle = gr; g.fillRect(0, 0, W, H);
            grain(g, W, H, [C.ink2, C.peachDeep], Math.round(W * H / 220), 53, 0.07);
            strokePath(g, C.navy, 1.5, () => g.rect(46, 46, W - 92, H - 92));
            strokePath(g, C.red, 4, () => { g.moveTo(46, 46); g.lineTo(W - 46, 46); });
            kolkata(g, W, H - (sq ? 95 : 110), sq ? 0.78 : 1);
        },
        credit: (W, H) => H - 72,
    },
};
export default DESIGNS;
export const DESIGN_KEYS = Object.keys(DESIGNS);

// ---------- the card ----------
// each part of the card: font, weight, size at full scale, line height, colour key, space after, at most lines, a small label
export const STYLE = {
    heading: { f: 'hand', w: '', s: 124, lh: 1.35, c: 'heading', gap: 26, max: 2 },
    names: { f: 'serif', w: '700 ', s: 80, lh: 1.4, c: 'names', gap: 18, max: 3, divider: true },
    text: { f: 'serif', w: '', s: 40, lh: 1.65, c: 'text', gap: 40 },
    date: { f: 'sans', w: '700 ', s: 50, lh: 1.35, c: 'names', gap: 6, max: 2 },
    time: { f: 'sans', w: '600 ', s: 40, lh: 1.4, c: 'text', gap: 36, max: 2 },
    venue: { f: 'serif', w: '', s: 38, lh: 1.55, c: 'text', gap: 34, label: 'স্থান' },
    from: { f: 'serif', w: '', s: 36, lh: 1.55, c: 'text', gap: 22, label: 'নিবেদক' },
    phone: { f: 'sans', w: '600 ', s: 32, lh: 1.4, c: 'soft', gap: 0, max: 2 },
};

/**
 * Draws a whole card on g at W×H (logical size; the caller may have scaled g for a small preview).
 * list: parts() of the fields; fitFont: the text arithmetic; font: the font stacks; initial: for the modern design.
 * Returns true when every word fits at a readable size.
 */
export function drawCard(g, W, H, key, list, { fitFont, font, initial = '' }) {
    const d = DESIGNS[key] || DESIGNS.topor;
    const box = d.box(W, H);
    d.bg(g, W, H, { box, initial, font });
    const fam = (s, k) => (k === 'heading' && d.headingFont ? font[d.headingFont] : font[s.f]);
    const weight = (s, k) => (k === 'heading' && d.headingWeight ? d.headingWeight : s.w);
    const layout = (k) => {
        let total = 0; let fits = true;
        const out = list.map(([key2, value], i) => {
            const s = STYLE[key2];
            const size = s.s * k * (key2 === 'heading' && d.headingScale ? d.headingScale : 1);
            const measureAt = (sz) => { g.font = `${weight(s, key2)}${sz}px ${fam(s, key2)}`; return (t) => g.measureText(t).width; };
            const f = fitFont(value, { width: box.w, start: size, min: size * 0.55, lineHeight: s.lh, maxLines: s.max ?? Infinity, measureAt });
            fits &&= f.fits;
            const label = s.label ? 28 * k : 0;
            const dividerH = s.divider && i < list.length - 1 ? 50 * k : 0;
            const gap = i < list.length - 1 ? s.gap * k : 0;
            const height = label * 1.5 + f.lines.length * f.size * s.lh + dividerH + gap;
            total += height;
            return { key: key2, s, f, label, dividerH, height };
        });
        return { out, total, fits };
    };
    let k = square(W, H) ? 0.82 : 1;
    let L = layout(k);
    while (L.total > box.h && k > 0.35) { k *= 0.94; L = layout(k); }
    let y = box.y + Math.max(0, (box.h - L.total) / 2);
    const cx = box.x + box.w / 2;
    g.textAlign = 'center'; g.textBaseline = 'middle';
    for (const b of L.out) {
        if (b.label) {
            g.font = `700 ${b.label}px ${font.sans}`; g.fillStyle = d.ink.soft;
            g.fillText(b.s.label, cx, y + b.label * 0.75); y += b.label * 1.5;
        }
        g.font = `${weight(b.s, b.key)}${b.f.size}px ${fam(b.s, b.key)}`; g.fillStyle = d.ink[b.s.c];
        const lh = b.f.size * b.s.lh;
        for (const line of b.f.lines) { g.fillText(line, cx, y + lh / 2); y += lh; }
        if (b.dividerH) {
            if (d.divider) d.divider(g, cx, y + b.dividerH / 2, k, d.ink); else ornateDivider(g, cx, y + b.dividerH / 2, k, d.ink.line, d.ink.orn, d.ink.orn2);
            y += b.dividerH;
        }
        y += b.height - (b.label * 1.5 + b.f.lines.length * lh + b.dividerH);
    }
    // the small credit, inside the design
    g.font = `600 22px ${font.sans}`; g.fillStyle = rgba(d.ink.credit, 0.85);
    g.fillText('hatpakha.com', W / 2, d.credit(W, H));
    g.textAlign = 'left'; g.textBaseline = 'alphabetic';
    return L.fits && L.total <= box.h;
}
