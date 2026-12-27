// D469: the full pack of a coloring category (/coloring-pages/{category}/all/, resources/views/coloring/pack.blade.php).
// "Print all" waits for every picture, then opens the print window; the print rules in resources/css/tools/coloring.css
// send one picture to a sheet. "Download all" makes a ZIP here in the browser: each line drawing as a full-page PNG
// (the same sheet as a single picture's Download), or the picture's own file when the browser cannot draw it.
// Nothing is uploaded.
import { sheetPng, labelledSvg } from './coloring-page.js';
import { writeZip, zipSupported } from './zip.js';
import { count } from './printables-list.js';

const bytesOf = async (blob) => new Uint8Array(await blob.arrayBuffer());

/** One picture's file for the ZIP: [name, bytes]. */
export async function fileOf(img, draw = sheetPng, get = fetch) {
    const url = img.dataset.clFile;
    const name = img.dataset.clName;
    if (img.dataset.clArt) {
        try { return [name + '.png', await bytesOf(await draw(url))]; } catch (e) { /* the SVG itself, below */ }
    }
    const r = await get(url);
    if (!r.ok) throw new Error('picture not loaded');
    // D522: the SVG itself goes into the ZIP with the same small hatpakha.com line as the PNG
    if (img.dataset.clArt) return [name + '.svg', new TextEncoder().encode(labelledSvg(await r.text()))];
    return [name + '.png', await bytesOf(await r.blob())];
}

export function init(root, h) {
    const imgs = [...root.querySelectorAll('[data-cl-sheet] img')];
    const msg = root.querySelector('[data-cl-pack-msg]');
    const say = (t) => { if (msg) msg.textContent = t; };

    // every picture in place before the paper: the full-size copy of a stored PNG, and nothing still loading
    let ready = null;
    const load = () => (ready ??= Promise.all(imgs.map((img) => new Promise((done) => {
        const full = img.dataset.clFull;
        const settle = () => (img.decode ? img.decode().catch(() => {}) : Promise.resolve()).then(done);
        if (full && img.src !== full) { img.addEventListener('load', settle, { once: true }); img.addEventListener('error', done, { once: true }); img.src = full; return; }
        if (img.complete) { settle(); return; }
        img.addEventListener('load', settle, { once: true });
        img.addEventListener('error', done, { once: true });
    }))));
    const printButton = root.querySelector('[data-cl-print-all]');
    printButton?.addEventListener('click', async () => {
        printButton.disabled = true;
        say('Getting the pictures ready…');
        await load();
        say('');
        printButton.disabled = false;
        h.used('print');
        window.print();
    });
    window.addEventListener('beforeprint', load);

    const zipButton = root.querySelector('[data-cl-zip]');
    if (!zipButton) return;
    if (!zipSupported()) {
        zipButton.disabled = true;
        say('This browser cannot make a ZIP file. Use Print all and choose "Save as PDF" to keep the whole set as one file.');
        return;
    }
    zipButton.addEventListener('click', async () => {
        zipButton.disabled = true;
        try {
            const files = new Map();
            for (let i = 0; i < imgs.length; i++) {
                say(`Preparing picture ${i + 1} of ${imgs.length}…`);
                const [name, bytes] = await fileOf(imgs[i]);
                files.set(name, bytes);
            }
            say('Packing the ZIP file…');
            const blob = await writeZip(files, 'application/zip');
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = root.dataset.plZip || 'coloring-pages.zip';
            document.body.append(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(a.href), 4000);
            count('zip');
            say(`Done: ${files.size} pictures in one ZIP file. Look in your Downloads folder.`);
        } catch (e) {
            say('The ZIP file could not be made. Try again, or use Print all and choose "Save as PDF".');
        }
        zipButton.disabled = false;
    });
}
