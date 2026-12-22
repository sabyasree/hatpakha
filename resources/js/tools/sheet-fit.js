// The printed copy of the children's sheets (tracing, charts, maths and teachers' forms, dot to dot): every sheet sits in
// a box of its own size, and the print rules in resources/css/tools/sheet-fit.css shrink that box to the paper the print
// dialog really uses. A sheet drawn for Letter then still prints whole on A4 (and the reverse), a sideways sheet still
// prints whole when the dialog stays upright, and each sheet stays one page. On the paper it was drawn for nothing changes.
import '../../css/tools/sheet-fit.css';

/** `doc` holds the sheets (each with its width and height in mm in its style); returns `doc` with each sheet boxed. */
export function fitToPaper(doc) {
    for (const sheet of [...doc.children]) {
        const box = sheet.ownerDocument.createElement('div');
        box.className = 'pf';
        box.style.setProperty('--pf-w', sheet.style.width);
        box.style.setProperty('--pf-h', sheet.style.height);
        sheet.replaceWith(box);
        box.append(sheet);
    }
    return doc;
}

const PT = 96 / 72;
/**
 * Typed words that are too long for their box on a form (a table cell, a line to fill in, a card): made smaller until
 * they fit, down to `minPt`; a cell that still does not fit takes a second line when its row has the room. Then, if the
 * form's body is taller than its room (many long check-list words wrap onto more rows), the body is scaled down to fit.
 * The sheet must be in the document (the preview is; the print copy is put in for the measuring). Nothing is cut off.
 */
export function settleText(sheet, selector, { minPt = 5.5, body = null } = {}) {
    for (const e of sheet.querySelectorAll(selector)) {
        if (e.children.length || !e.textContent.trim() || !e.clientWidth) continue;
        const over = () => e.scrollWidth > e.clientWidth + 0.5;
        if (!over()) continue;
        let size = parseFloat(getComputedStyle(e).fontSize);
        const set = (px) => { size = px; e.style.fontSize = `${Math.round(px * 100) / 100}px`; };
        for (let i = 0; i < 12 && over() && size > 7 * PT; i++) set(Math.max(7 * PT, size * 0.94));
        if (!over()) continue;
        // two lines, if the box does not grow for them
        const tall = e.offsetHeight;
        e.style.whiteSpace = 'normal';
        e.style.overflowWrap = 'anywhere';
        e.style.lineHeight = '1.05';
        for (let i = 0; i < 12 && (e.offsetHeight > tall + 0.5 || over()) && size > minPt * PT; i++) set(Math.max(minPt * PT, size * 0.94));
        if (e.offsetHeight > tall + 0.5) { e.style.whiteSpace = ''; for (let i = 0; i < 24 && over() && size > 4 * PT; i++) set(size * 0.94); }
    }
    const box = body ? sheet.querySelector(body) : null;
    if (box) {
        for (let i = 0; i < 3 && box.scrollHeight > box.clientHeight + 1; i++) {
            const now = parseFloat(box.style.zoom) || 1;
            box.style.zoom = String(Math.max(0.5, Math.floor(now * (box.clientHeight / box.scrollHeight) * 1000) / 1000 - 0.005));
        }
    }
    return sheet;
}
/** the same for a print copy that is not in the document yet: put in, out of sight, measured, and taken out again */
export function settleCopy(doc, selector, opts) {
    const holder = document.createElement('div');
    holder.className = 'pf-measure';
    holder.append(doc);
    document.body.append(holder);
    for (const sheet of doc.querySelectorAll('.pkp-page')) settleText(sheet, selector, opts);
    holder.remove();
    return doc;
}
