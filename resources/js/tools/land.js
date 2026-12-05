// D380 জমির মাপ: pure functions (tested in tests/js/land.check.mjs). The unit sizes come from the page
// (App\Support\LandUnits); the বিঘা and the কানি can be set to the reader's own area.

const BN = '০১২৩৪৫৬৭৮৯';

/** "১,২৩৪.৫" or "1234.5" → 1234.5; anything else → NaN. */
export function parseNum(s) {
    const t = String(s ?? '').trim().replace(/[০-৯]/g, (d) => BN.indexOf(d)).replace(/[,\s]/g, '');
    return t === '' || !/^\d*\.?\d+$|^\d+\.$/.test(t) ? NaN : parseFloat(t);
}

/** Up to `places` decimals, trailing zeros dropped, Bengali digits, Indian grouping (১২,৩৪,৫৬৭). */
export function fmt(n, places = 4) {
    if (!Number.isFinite(n)) return '';
    const r = Math.round(n * 10 ** places) / 10 ** places;
    const [i, f] = r.toFixed(places).replace(/\.?0+$/, '').split('.');
    const g = i.length > 3 ? i.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',') + ',' + i.slice(-3) : i;
    return (g + (f ? '.' + f : '')).replace(/\d/g, (d) => BN[d]);
}

/**
 * Square feet per unit. settings.bighaShatak: the reader's বিঘা in শতক (then কাঠা = বিঘা ÷ ২০, ছটাক = কাঠা ÷ ১৬);
 * settings.kaniShatak: their কানি in শতক (গণ্ডা = কানি ÷ ২০, কড়া = গণ্ডা ÷ ৪). Without it the কানি has no size.
 */
export function factors(units, settings = {}) {
    const f = Object.fromEntries(Object.entries(units).map(([k, u]) => [k, u[2]]));
    const sh = f.shatak;
    if (settings.bighaShatak > 0) {
        f.bigha = settings.bighaShatak * sh;
        f.katha = f.bigha / 20;
        f.chhatak = f.katha / 16;
    }
    if (settings.kaniShatak > 0) {
        f.kani = settings.kaniShatak * sh;
        f.gonda = f.kani / 20;
        f.kora = f.gonda / 4;
    }
    return f;
}

/** The same area in every unit (null where a unit has no size). */
export function convert(value, from, f) {
    if (!Number.isFinite(value) || !f[from]) return null;
    const sqft = value * f[from];
    return Object.fromEntries(Object.entries(f).map(([k, x]) => [k, x ? sqft / x : null]));
}

/** Whole big units, then smaller: [[count, key], …], e.g. ২ বিঘা ১০ কাঠা ৫ ছটাক (the last one may have a fraction). */
export function breakdown(sqft, f, keys) {
    const out = [];
    let left = sqft;
    keys.forEach((k, i) => {
        if (!f[k]) return;
        const last = i === keys.length - 1;
        const n = last ? Math.round((left / f[k]) * 100) / 100 : Math.floor(left / f[k] + 1e-9);
        left -= n * f[k];
        if (n > 0 || (last && out.length === 0)) out.push([n, k]);
    });
    return out;
}
