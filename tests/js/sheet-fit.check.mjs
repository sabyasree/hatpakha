// The print rules of the children's sheets (tracing, charts, maths and teachers' forms, dot to dot, coloring), checked
// as text so that nobody takes one out by accident: node tests/js/sheet-fit.check.mjs. Prints "ok", or what is wrong.
// What they are for (found by printing every page on Letter, A4, sideways, and as a browser that ignores @page does):
// one sheet is one page whatever paper the dialog is on; sheets break exactly between each other; long typed words are
// made to fit and never cut; nothing that carries meaning is a background.
import { readFileSync } from 'node:fs';
import { parseList, CAPS } from '../../resources/js/tools/chart-rules.js';

const read = (p) => readFileSync(new URL(`../../resources/${p}`, import.meta.url), 'utf8');
const bad = [];
const ok = (cond, what) => { if (!cond) bad.push(what); };

// ---------- every sheet in a box that takes the smaller of its own size and the page the dialog gives ----------
const css = read('css/tools/sheet-fit.css');
ok(/\.pf \{[^}]*break-inside: avoid/.test(css), 'a sheet is never split over two pages');
ok(/\.pf \+ \.pf \{[^}]*break-before: page/.test(css), 'a new page starts between two sheets');
ok(/@media print \{[\s\S]*--pf-k:[^;]*100vw[^;]*vh/.test(css), 'in print the box is fitted to the page inside its margins (vw and vh)');
ok(/min\(1,/.test(css), 'a sheet is never made larger than it was drawn');
const vh = /tan\(atan2\(([\d.]+)vh/.exec(css);
ok(vh && +vh[1] < 100 && +vh[1] > 98, 'a hair under the full height, so no empty page follows');
ok(/@supports \(width: calc\(1mm \* tan\(atan2\(/.test(css), 'a browser without the ratio keeps the sheet at its own size');
ok(/\.pf-measure \{[^}]*visibility: hidden/.test(css), 'the copy that is measured is never seen');
for (const page of ['trace-page', 'chart-page', 'learn-page', 'dots-page']) {
    const js = read(`js/tools/${page}.js`);
    ok(/import \{[^}]*fitToPaper[^}]*\} from '\.\/sheet-fit\.js'/.test(js) && /return fitToPaper\(/.test(js), `${page}: the print copy is fitted to the paper`);
    ok(/h\.printOnly\(printDoc/.test(js), `${page}: the print is the sheets alone (no header, menu, footer or ads)`);
}
for (const page of ['chart-page', 'learn-page']) {
    const js = read(`js/tools/${page}.js`);
    ok(/settleCopy\(doc, TYPED/.test(js) && /settleText\(pg, TYPED/.test(js), `${page}: long typed words are measured and made to fit, in the preview and in the print`);
}
const fit = read('js/tools/sheet-fit.js');
ok(/scrollWidth > e\.clientWidth/.test(fit) && /whiteSpace = 'normal'/.test(fit), 'too-long words shrink, then take a second line');

// ---------- nothing with a meaning is a background: a print dialog may leave backgrounds out ----------
const chart = read('css/tools/chart.css');
const hello = /\.chp-hello \{([^}]*)\}/.exec(chart)?.[1] ?? '';
ok(/border-top: [\d.]+mm solid/.test(hello) && !/background/.test(hello), 'the HELLO band of a name tag is a border, so its white words always show');
// ---------- lines thick enough for a home printer ----------
for (const file of ['css/tools/chart.css', 'css/tools/learn.css', 'css/tools/dots.css', 'css/tools/trace.css']) {
    for (const m of read(file).matchAll(/border[a-z-]*:\s*(\.?\d*\.?\d+)pt/g)) ok(+m[1] >= 0.5, `${file}: a ${m[1]}pt line is too thin to print`);
}

// ---------- the coloring picture: alone on the page, one page, its credit where a printer can print ----------
const col = read('css/tools/coloring.css');
const print = col.slice(col.indexOf('@media print'));
ok(/\*:not\(:has\(\[data-cl-sheet\]\)\):not\(\[data-cl-sheet\]\):not\(\[data-cl-sheet\] \*\) \{ display: none !important/.test(print), 'coloring: everything but the picture is taken out (display: none, so it leaves no empty band)');
const h = /\[data-cl-sheet\] \{[^}]*height: ([\d.]+)vh/.exec(print);
ok(h && +h[1] < 100 && +h[1] > 98, 'coloring: the picture is a hair under one page tall');
ok(/break-inside: avoid/.test(print) && /object-fit: contain/.test(print), 'coloring: the picture is whole and on one page');
ok(/\.cl-foot \{[^}]*bottom: 4%/.test(print), 'coloring: the credit is more than 8 mm from the paper edge');

// ---------- typed lists: a name of 40 letters is kept whole, and a line that is cut is counted ----------
for (const [kind, field] of [['certificate', 'names'], ['nametags', 'names'], ['bookmarks', 'names'], ['labels', 'words'], ['reward', 'kids']]) ok(CAPS[kind][field][1] >= 40, `${kind}: a 40-letter line is kept whole`);
const long = parseList(`${'x'.repeat(41)}\nshort\n${'y'.repeat(90)}`, { max: 2, len: 40 });
ok(long.cut === 1 && long.left === 1 && long.items[0].length === 40, 'a shortened line is counted, so the page can say so');

console.log(bad.length ? bad.join('\n') : 'ok');
process.exit(bad.length ? 1 : 0);
