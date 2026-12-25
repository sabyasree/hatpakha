// D491: what the e-mail box holds on a বাংলা শিখি page, and the PDF maker's print rules, checked without a browser:
// node tests/js/pdf-gate.check.mjs. Prints "ok", or what is wrong.
import { readFileSync, readdirSync } from 'node:fs';
import { PDF_LINK, printish } from '../../resources/js/tools/printables-list.js';

const bad = [];
const ok = (cond, what) => { if (!cond) bad.push(what); };

// ---------- which presses the box holds ----------
const el = (tag, attrs = {}, pathname = '', classes = []) => ({
    tagName: tag, pathname, attributes: Object.keys(attrs).map((name) => ({ name })), classList: { contains: (c) => classes.includes(c) }, closest: () => null,
});
for (const p of ['/janun/learn-bengali/pdf/first-letters-teacher-a4/', '/janun/learn-bengali/pdf/chart-alphabet-english-bw-letter/', '/janun/learn-bengali/pdf/kar-1-3-a4']) {
    ok(PDF_LINK.test(p) && printish(el('A', { href: 1, rel: 1 }, p)) === 'download', `a link to ${p} is held as a download`);
}
for (const p of ['/janun/learn-bengali/worksheets/', '/janun/learn-bengali/first-letters/1/print/', '/janun/learn-bengali/charts/alphabet/print/', '/janun/learn-bengali/pdf/', '/x/janun/learn-bengali/pdf/a-b-c/', '/janun/learn-bengali/pdf/a/b/']) {
    ok(printish(el('A', { href: 1 }, p)) === null, `a link to ${p} is an ordinary link`);
}
ok(printish(el('BUTTON', { 'data-print': 1 })) === 'print', 'the Print button of a print page is held');
ok(printish(el('MAIN', { 'data-print-area': 1 })) === 'print', 'printish goes by the attribute; wireGate asks it only about a button or a link');
ok(printish(el('BUTTON', { type: 1 })) === null && printish(null) === null, 'any other button is left alone');
const inBox = { ...el('A', {}, '/janun/learn-bengali/pdf/chart-kar-a4/'), closest: () => ({}) };
ok(printish(inBox) === null, 'nothing inside the box itself is held');

// ---------- the PDF maker: print media for every job, whatever the order; a toolbar on paper stops it ----------
const scripts = new URL('../../scripts/', import.meta.url);
for (const f of readdirSync(scripts)) {
    const src = readFileSync(new URL(f, scripts), 'utf8');
    ok(!/emulateMedia\(\s*\{[^}]*media:\s*['"]screen['"]/.test(src), `${f}: never forces screen media (it stays for every later page; reset with media: null)`);
}
const maker = readFileSync(new URL('learn-pdfs.mjs', scripts), 'utf8');
const loop = maker.slice(maker.indexOf('for (const [file, path]'));
const at = (s) => loop.indexOf(s);
ok(at("emulateMedia({ media: 'print' })") > 0 && at("emulateMedia({ media: 'print' })") < at('page.pdf('), 'print media is set in the loop before each page.pdf');
ok(loop.lastIndexOf('emulateMedia({ media: null })') > at('page.pdf('), 'the media is given back with null after each job');
ok(/querySelectorAll\('\.no-print'\)/.test(loop) && at('.no-print') < at('page.pdf('), 'a visible .no-print element is looked for before the PDF is made');
ok(/if \(shown\) \{.*process\.exitCode = 1;.*continue;/.test(loop), 'a toolbar that would be printed fails the job (exit code 1) and saves no PDF');

console.log(bad.length ? bad.join('\n') : 'ok');
if (bad.length) process.exit(1);
