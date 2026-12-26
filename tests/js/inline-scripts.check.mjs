// node inline-scripts.check.mjs page.html …: every inline script of each page must parse (D506: a merged template once
// printed an object where a list was meant, and the games home lost its "আপনার খেলা" row without any test noticing).
// Prints a JSON list of what does not parse: [{ file, line, error, start }].
import fs from 'node:fs';
import vm from 'node:vm';

const bad = [];
for (const file of process.argv.slice(2)) {
    const html = fs.readFileSync(file, 'utf8');
    for (const m of html.matchAll(/<script([^>]*)>([\s\S]*?)<\/script>/g)) {
        if (/\bsrc=|type="(?!module|text\/javascript)[^"]*"/.test(m[1])) continue;   // a file, or data (JSON-LD, import maps)
        try {
            new vm.Script(m[2]);
        } catch (e) {
            bad.push({ file: file.split('/').pop(), line: html.slice(0, m.index).split('\n').length, error: String(e), start: m[2].trim().slice(0, 120) });
        }
    }
}
console.log(JSON.stringify(bad));
