// One coloring picture (/coloring-pages/{category}/{slug}/, resources/views/coloring/show.blade.php). Print opens the
// print window; the print rules in resources/css/tools/coloring.css send the picture alone, filling the page. Our line
// art is an SVG, sharp at any size: Download turns it into a full-page PNG here in the browser (US Letter at 300 dots an
// inch, white paper, a small hatpakha.com line), and falls back to the SVG file itself when the browser cannot. A
// picture stored as a PNG (the image-model path) is shown as a smaller copy and swapped for the full one before printing.
// Nothing is typed here and nothing is sent anywhere.
export const SHEET = { w: 2550, h: 3300 };

/** The SVG at `url` as a PNG blob of a whole sheet. Rejects when the browser cannot draw or export it. */
export function sheetPng(url, doc = document) {
    return new Promise((done, fail) => {
        const pic = new Image();
        pic.onload = () => {
            try {
                const c = doc.createElement('canvas');
                c.width = SHEET.w; c.height = SHEET.h;
                const g = c.getContext('2d');
                g.fillStyle = '#fff';
                g.fillRect(0, 0, c.width, c.height);
                g.drawImage(pic, 0, 0, c.width, c.height);
                g.fillStyle = '#000';
                g.font = '400 30px "Anek Bangla", Arial, sans-serif';   // about 7pt on the printed page
                g.textAlign = 'center';
                g.fillText('hatpakha.com', c.width / 2, c.height - 58);
                c.toBlob((blob) => (blob ? done(blob) : fail(new Error('no image'))), 'image/png');
            } catch (e) { fail(e); }
        };
        pic.onerror = () => fail(new Error('picture not loaded'));
        pic.src = url;
    });
}

/**
 * D522: our line art's SVG text with the small hatpakha.com line at its foot, for the download of the SVG file itself
 * (a browser that could not make the PNG). Same place and size as on the PNG; the drawing is not touched. An SVG that
 * is not one of our 850 x 1100 sheets comes back as it is.
 */
export function labelledSvg(text) {
    const at = text.lastIndexOf('</svg>');
    if (at < 0 || !/viewBox="0 0 850 1100"/.test(text) || text.includes('hatpakha.com')) return text;
    return text.slice(0, at) + '<text x="425" y="1081" font-family="Arial, sans-serif" font-size="10" text-anchor="middle" fill="#000">hatpakha.com</text>' + text.slice(at);
}

/** The SVG file at `url` with the line, as a blob to download. */
export async function svgFile(url, get = fetch) {
    const r = await get(url);
    if (!r.ok) throw new Error('picture not loaded');
    return new Blob([labelledSvg(await r.text())], { type: 'image/svg+xml' });
}

export function init(root, h) {
    const img = root.querySelector('[data-cl-sheet] img');
    const button = root.querySelector('[data-cl-print]');
    if (!img || !button) return;
    const full = img.dataset.clFull;   // only a stored PNG has a bigger copy to fetch
    let ready = null;
    const load = () => {
        ready ??= new Promise((done) => {
            if (!full || img.src === full) { done(); return; }
            const big = new Image();
            big.onload = () => { img.src = full; (img.decode ? img.decode().catch(() => {}) : Promise.resolve()).then(done); };
            big.onerror = () => done();   // the screen copy still prints
            big.src = full;
        });
        return ready;
    };
    button.addEventListener('click', async () => {
        button.disabled = true;
        await load();
        button.disabled = false;
        h.used('print');
        window.print();
    });
    window.addEventListener('beforeprint', load);
    button.addEventListener('pointerenter', load, { once: true });

    const link = root.querySelector('[data-cl-download]');
    if (!link) return;
    const name = link.dataset.clPng;
    if (!name) { link.addEventListener('click', () => h.used('download')); return; }
    let busy = false;
    link.addEventListener('click', async (e) => {
        if (link.dataset.clPlain) return;   // the canvas failed before: the link's own SVG download
        e.preventDefault();
        if (busy) return;
        busy = true;
        try {
            h.download(await sheetPng(link.href), name);   // h.download counts the use
        } catch (err) {
            // the SVG file itself, with the same small line (D522); the link's own plain download only if that fails too
            try { h.download(await svgFile(link.href), link.getAttribute('download') || name.replace(/\.png$/, '.svg')); } catch (e2) {
                link.dataset.clPlain = '1';
                link.click();
            }
        }
        busy = false;
    });
}
