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
        credit: (W, H) => H - 72,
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
