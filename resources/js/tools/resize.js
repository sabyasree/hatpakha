// D380 ছবি ও স্বাক্ষর রিসাইজ: the arithmetic of the tool, with no browser in it (tested by tests/js/resizer.check.mjs).
// A crop is a rectangle {x, y, w, h} in the photo's own pixels, always with the output's shape (w / h = aspect).

/**
 * D386: a few common sizes to start from, plain pixels and KB (no claim about who asks for them). Picking one only fills
 * the size boxes; the reader can change any number. kind 'sign' turns on the paper whitening; 'photo' the face guides.
 * 413×531 is 3.5×4.5 cm and 600×600 is 2×2 inches, both at 300 dots an inch.
 */
export const PRESETS = {
    sq300: { w: 300, h: 300, maxKB: 100, minKB: 0, kind: 'photo' },
    pass: { w: 413, h: 531, maxKB: 200, minKB: 0, kind: 'photo' },
    sq600: { w: 600, h: 600, maxKB: 200, minKB: 0, kind: 'photo' },
    sign: { w: 300, h: 80, maxKB: 60, minKB: 0, kind: 'sign' },
    sign2: { w: 140, h: 60, maxKB: 20, minKB: 0, kind: 'sign' },
};

/** The preset that has exactly these numbers, or null (the size is the reader's own). */
export function matchPreset({ w, h, maxKB, minKB }) {
    for (const [k, p] of Object.entries(PRESETS)) if (p.w === w && p.h === h && p.maxKB === maxKB && (p.minKB || 0) === (minKB || 0)) return k;
    return null;
}

/** Bengali or Latin digits, with or without "KB" / "px" → a number, or null. */
export function parseNum(s) {
    if (s === null || s === undefined) return null;
    const t = String(s).replace(/[০-৯]/g, (d) => String('০১২৩৪৫৬৭৮৯'.indexOf(d))).replace(/(kb|px|pixel|পিক্সেল|কেবি)/gi, '').replace(/,/g, '').trim();
    if (!/^\d+(\.\d+)?$/.test(t)) return null;
    return Number(t);
}

/** The size in the boxes, checked (maxKB 0 = no limit); null with a Bengali reason when something is off. */
export function customSize({ w, h, maxKB, minKB }) {
    const W = parseNum(w); const H = parseNum(h); const max = parseNum(maxKB); const min = minKB === '' || minKB === undefined ? 0 : parseNum(minKB);
    if (!W || !H || W < 10 || H < 10 || W > 4000 || H > 4000 || W % 1 || H % 1) return { error: 'চওড়া আর উচ্চতা ১০ থেকে ৪০০০ পিক্সেলের মধ্যে পুরো সংখ্যায় লিখুন।' };
    const noMax = maxKB === '' || maxKB === undefined || maxKB === null;   // no upper limit: the best quality
    if (!noMax && (!max || max < 1 || max > 10000)) return { error: 'সবচেয়ে বেশি কত KB, সেটা ১ থেকে ১০০০০-এর মধ্যে লিখুন, বা খালি রাখুন।' };
    if (min === null || min < 0 || (!noMax && min >= max)) return { error: 'সবচেয়ে কম KB খালি রাখুন, বা সবচেয়ে বেশির চেয়ে কম লিখুন।' };
    return { w: W, h: H, maxKB: noMax ? 0 : max, minKB: min };
}

/**
 * Bytes allowed. A "KB" on a portal may mean 1000 or 1024 bytes, so the upper limit uses 1000 (never too big for
 * either) and the lower one 1024 (never too small for either).
 */
export const maxBytes = (kb) => Math.floor(kb * 1000);
export const minBytes = (kb) => Math.ceil(kb * 1024);
/** Size as a computer shows it (1 KB = 1024 bytes), one decimal, never rounded below the truth. */
export const kb = (bytes) => Math.ceil(bytes / 102.4) / 10;

/** The largest crop of the output's shape that fits inside the photo, centred ("cover"). */
export function fitCrop(imgW, imgH, aspect) {
    let w = imgW; let h = w / aspect;
    if (h > imgH) { h = imgH; w = h * aspect; }
    return { x: (imgW - w) / 2, y: (imgH - h) / 2, w, h };
}

/** The smallest crop that shows the whole photo (the rest is white): the furthest one can zoom out. */
export function containCrop(imgW, imgH, aspect) {
    const w = Math.max(imgW, imgH * aspect);
    return { x: (imgW - w) / 2, y: (imgH - w / aspect) / 2, w, h: w / aspect };
}

/** Keep a crop on the photo: inside it where it is smaller, centred on it where it is wider or taller. */
export function clampCrop(c, imgW, imgH) {
    const x = c.w >= imgW ? (imgW - c.w) / 2 : Math.min(Math.max(c.x, 0), imgW - c.w);
    const y = c.h >= imgH ? (imgH - c.h) / 2 : Math.min(Math.max(c.y, 0), imgH - c.h);
    return { x, y, w: c.w, h: c.h };
}

/** Zoom by f (2 = twice as close) around the crop's centre, between "whole photo" and 8× closer than "cover". */
export function zoomCrop(c, f, imgW, imgH, aspect) {
    const most = containCrop(imgW, imgH, aspect).w;
    const least = fitCrop(imgW, imgH, aspect).w / 8;
    const w = Math.min(most, Math.max(least, c.w / f));
    const h = w / aspect;
    const cx = c.x + c.w / 2; const cy = c.y + c.h / 2;
    return clampCrop({ x: cx - w / 2, y: cy - h / 2, w, h }, imgW, imgH);
}

/** Move by dx, dy photo pixels. */
export const moveCrop = (c, dx, dy, imgW, imgH) => clampCrop({ ...c, x: c.x + dx, y: c.y + dy }, imgW, imgH);

/**
 * Where the photo lands on the output: the part of the crop that is on the photo, and where that goes (the rest of
 * the output stays white). Rounded to whole output pixels.
 */
export function drawRect(c, imgW, imgH, outW, outH) {
    const sx = Math.max(0, c.x); const sy = Math.max(0, c.y);
    const ex = Math.min(imgW, c.x + c.w); const ey = Math.min(imgH, c.y + c.h);
    const k = outW / c.w;
    const dx = Math.round((sx - c.x) * k); const dy = Math.round((sy - c.y) * (outH / c.h));
    const dw = Math.round((ex - sx) * k); const dh = Math.round((ey - sy) * (outH / c.h));
    return { sx, sy, sw: ex - sx, sh: ey - sy, dx, dy, dw: Math.min(dw, outW - dx), dh: Math.min(dh, outH - dy) };
}

/**
 * "সাদা কাগজ আরও সাদা": from the pixels (RGBA), the dark end (ink) and the paper's brightness; stretching between them
 * makes the paper white and the ink dark. lum is a 256-bin histogram of brightness.
 */
export function levels(lum) {
    const total = lum.reduce((a, b) => a + b, 0) || 1;
    const at = (p) => { let s = 0; for (let i = 0; i < 256; i++) { s += lum[i]; if (s >= total * p) return i; } return 255; };
    const lo = at(0.01);
    // most of a signature photo is paper: its brightness is around the 60th percentile; a little under it becomes white
    const hi = Math.max(lo + 40, Math.min(255, at(0.6) - 12));
    return { lo: Math.min(lo, hi - 40), hi };
}

/** Apply levels to RGBA data in place. */
export function whiten(data, { lo, hi }) {
    const k = 255 / (hi - lo);
    for (let i = 0; i < data.length; i += 4) {
        for (let j = 0; j < 3; j++) {
            const v = (data[i + j] - lo) * k;
            data[i + j] = v < 0 ? 0 : v > 255 ? 255 : v;
        }
    }
    return data;
}

/** Brightness histogram of RGBA data. */
export function histogram(data) {
    const h = new Array(256).fill(0);
    for (let i = 0; i < data.length; i += 4) h[Math.round(0.299 * data[i] + 0.587 * data[i + 1] + 0.114 * data[i + 2])]++;
    return h;
}

/**
 * The best JPEG quality whose file fits: tries the highest first, then halves the gap (binary search).
 * encode(q) resolves to the size in bytes (or to anything with .size). Returns { q, bytes, ok }; ok false when even
 * the lowest quality is too big (q and bytes are then the lowest quality's).
 */
export async function findQuality(encode, limit, { lo = 0.1, hi = 0.95, steps = 7 } = {}) {
    const size = async (q) => { const r = await encode(q); return typeof r === 'number' ? r : r.size; };
    const top = await size(hi);
    if (top <= limit) return { q: hi, bytes: top, ok: true };
    const bottom = await size(lo);
    if (bottom > limit) return { q: lo, bytes: bottom, ok: false };
    let best = { q: lo, bytes: bottom, ok: true };
    let a = lo; let b = hi;
    for (let i = 0; i < steps; i++) {
        const m = Math.round(((a + b) / 2) * 1000) / 1000;
        const s = await size(m);
        if (s <= limit) { best = { q: m, bytes: s, ok: true }; a = m; } else b = m;
    }
    return best;
}

/** An ASCII file name, e.g. hatpakha-photo-300x300.jpg */
export const fileName = (name, w, h) => `hatpakha-${name}-${w}x${h}.jpg`;
