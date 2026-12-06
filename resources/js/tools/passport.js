// D393 US passport photo 2x2: the arithmetic of the tool, with no browser in it (tested by tests/js/passport.check.mjs).
// A crop is a square {x, y, w} in the photo's own pixels (its height is w too).
//
// The rules below were checked on 2026-12-06. travel.state.gov answers this server with 403, so the official wording
// was read through search-engine copies of its pages and through pages that quote it:
// - Photo 2 x 2 in (51 x 51 mm); head from the bottom of the chin to the top of the head (hair included) 1 to 1 3/8 in
//   (25-35 mm), which is 50%-69% of the photo's height: travel.state.gov passport photo page and the visa "Photo
//   Composition Template" (travel.state.gov/content/travel/en/us-visas/visa-information-resources/photos/
//   photo-composition-template.html); also the Swiss FDFA page quoting the US rules (schweiz-iran.eda.admin.ch/en/
//   us-passport-photo-requirements, 2026-04-27).
// - Eyes: a line through both eyes between 56% and 69% of the photo's height from the bottom (1 1/8 to 1 3/8 in): the
//   State Department's composition template (archived copy, webarchive.library.unt.edu, 2012) and its Spanish page
//   (adoption.state.gov/.../plantilla-de-composicion-de-foto.html). Shown as a guide only.
// - Digital photo: square, at least 600 x 600 and at most 1200 x 1200 pixels, JPEG: the visa "Digital Image
//   Requirements" page (travel.state.gov/.../photos/digital-image-requirements.html). The passport online renewal page
//   asks for a JPEG and lets you crop in the application.
// 22 CFR 51.26 (law.cornell.edu/cfr/text/22/51.26) only says photos are "as prescribed by the Department".

export const RULES = {
    inches: 2,
    headMin: 0.5,     // 1 in of 2
    headMax: 0.69,    // 1 3/8 in of 2 (0.6875, rounded as the Department does)
    eyeMin: 0.56,     // from the bottom: 1 1/8 in of 2
    eyeMax: 0.69,     // from the bottom: 1 3/8 in of 2
};

/** Sizes of the single digital photo: the smallest and the largest the rules accept. */
export const DIGITAL = [600, 1200];

/** The guide over the crop, as fractions of the frame (0 = top, 1 = bottom), for a head of each allowed size. */
export function guide() {
    const eyeY = 1 - (RULES.eyeMin + RULES.eyeMax) / 2;   // the middle of the eye band, from the top
    const EYE_IN_HEAD = 0.45;   // a line through the eyes sits a little under halfway down from the top of the hair to the chin
    const oval = (head) => {
        const top = eyeY - EYE_IN_HEAD * head;
        return { top, chin: top + head, cy: top + head / 2, ry: head / 2, rx: head * 0.37 };
    };
    return { cx: 0.5, eyeY, eyeTop: 1 - RULES.eyeMax, eyeBottom: 1 - RULES.eyeMin, small: oval(RULES.headMin), large: oval(RULES.headMax) };
}

/** A head this tall (as a fraction of the photo) in inches, and whether it is inside the rule. */
export function headSize(frac) {
    const inches = Math.round(frac * RULES.inches * 1000) / 1000;
    return { inches, ok: frac >= RULES.headMin - 1e-9 && frac <= RULES.headMax + 1e-9 };
}

/** The largest square inside the photo, centred ("cover"). */
export function coverCrop(imgW, imgH) {
    const w = Math.min(imgW, imgH);
    return { x: (imgW - w) / 2, y: (imgH - w) / 2, w };
}

/** The smallest square that shows the whole photo (the rest white): the furthest one can zoom out. */
export const mostW = (imgW, imgH) => Math.max(imgW, imgH);
/** The closest one can zoom in: a tenth of the cover square. */
export const leastW = (imgW, imgH) => Math.min(imgW, imgH) / 10;

/**
 * Keep the crop on the photo: where the square is smaller than the photo it stays inside it; where it is wider (or
 * taller) the photo stays inside the square. So white only ever shows when the reader zooms out past the photo.
 */
export function clampCrop(c, imgW, imgH) {
    const w = Math.min(mostW(imgW, imgH), Math.max(leastW(imgW, imgH), c.w));
    const between = (v, a, b) => Math.min(Math.max(v, Math.min(a, b)), Math.max(a, b));
    return { x: between(c.x, 0, imgW - w), y: between(c.y, 0, imgH - w), w };
}

/** Zoom by f (2 = twice as close) around a point of the frame (fx, fy as fractions; the centre by default). */
export function zoomCrop(c, f, imgW, imgH, fx = 0.5, fy = 0.5) {
    const w = Math.min(mostW(imgW, imgH), Math.max(leastW(imgW, imgH), c.w / f));
    const px = c.x + c.w * fx; const py = c.y + c.w * fy;
    return clampCrop({ x: px - w * fx, y: py - w * fy, w }, imgW, imgH);
}

/** Move by dx, dy photo pixels. */
export const moveCrop = (c, dx, dy, imgW, imgH) => clampCrop({ x: c.x + dx, y: c.y + dy, w: c.w }, imgW, imgH);

/** The zoom slider (0-100) on a log scale: 0 = the whole photo, 100 = closest. */
export function sliderToW(v, imgW, imgH) {
    const a = mostW(imgW, imgH); const b = leastW(imgW, imgH);
    return a * Math.pow(b / a, Math.min(100, Math.max(0, v)) / 100);
}
export function wToSlider(w, imgW, imgH) {
    const a = mostW(imgW, imgH); const b = leastW(imgW, imgH);
    return Math.round((Math.log(w / a) / Math.log(b / a)) * 1000) / 10;
}

/** Where the photo lands on an output square of `out` pixels: the part of the crop that is on the photo. */
export function drawRect(c, imgW, imgH, out) {
    const sx = Math.max(0, c.x); const sy = Math.max(0, c.y);
    const ex = Math.min(imgW, c.x + c.w); const ey = Math.min(imgH, c.y + c.w);
    const k = out / c.w;
    const dx = Math.round((sx - c.x) * k); const dy = Math.round((sy - c.y) * k);
    return { sx, sy, sw: ex - sx, sh: ey - sy, dx, dy, dw: Math.min(Math.round((ex - sx) * k), out - dx), dh: Math.min(Math.round((ey - sy) * k), out - dy) };
}

/**
 * A 4 x 6 inch print (landscape, 300 dots an inch = 1800 x 1200). 'six': three by two photos edge to edge, so the
 * whole print is photos; 'two': two photos with white around them, easier to cut, with room for a credit line.
 * Each cell is {x, y, s} in pixels.
 */
export function sheet4x6(layout = 'six', dpi = 300) {
    const W = 6 * dpi; const H = 4 * dpi; const s = 2 * dpi;
    if (layout === 'two') {
        const gap = Math.round(dpi / 2);
        const x0 = Math.round((W - 2 * s - gap) / 2); const y0 = Math.round((H - s) / 2);
        return { w: W, h: H, s, cells: [{ x: x0, y: y0, s }, { x: x0 + s + gap, y: y0, s }] };
    }
    const cells = [];
    for (let r = 0; r < 2; r++) for (let col = 0; col < 3; col++) cells.push({ x: col * s, y: r * s, s });
    return { w: W, h: H, s, cells };
}

/** ASCII file names. */
export const fileName = (what, w, h) => `passport-photo-${what}-${w}x${h}.jpg`;
