// D494 (PLAN 5, point 2): the খেলাঘর's size budget, checked after `npm run build` (CI runs it). Gzipped bytes.
// Fails the build when a file is over its budget and prints the table. Budgets: docs/ARCADE.md, "Speed".
import { readFileSync } from 'node:fs';
import { gzipSync } from 'node:zlib';

const KB = 1024;
const BOARD = new Set(['bhela-dubi', 'sholo-guti', 'guti-katakati', 'ulte-dokhol', 'char-sari', 'katakuti', 'ghor-dokhol', 'pashar-dour', 'ke-age']);   // a computer opponent: 25 KB
const manifest = JSON.parse(readFileSync('public/build/manifest.json', 'utf8'));
const size = (file) => gzipSync(readFileSync('public/build/' + file)).length;
const rows = [];
let bad = 0;
for (const [src, entry] of Object.entries(manifest)) {
    let budget = null;
    const game = src.match(/^resources\/js\/arcade\/games\/([a-z0-9-]+)\.js$/);
    if (game) budget = (BOARD.has(game[1]) ? 25 : 15) * KB;
    else if (src === 'resources/js/arcade/shell.js') budget = 20 * KB;
    else if (src === 'resources/css/arcade.css') budget = 20 * KB;
    else if (src.startsWith('resources/js/arcade/')) budget = 10 * KB;          // share.js and other lazy parts of the shell
    if (budget === null) continue;
    const n = size(entry.file);
    if (n > budget) bad++;
    rows.push([src.replace('resources/', ''), n, budget, n > budget ? 'OVER' : 'ok']);
}
if (!rows.length) { console.error('arcade-size: no arcade files in the build manifest'); process.exit(1); }
rows.sort((a, b) => a[0].localeCompare(b[0]));
for (const [name, n, budget, state] of rows) console.log(name.padEnd(44), (n / KB).toFixed(2).padStart(7) + ' KB', ' / ' + (budget / KB) + ' KB', state);
if (bad) { console.error('arcade-size: ' + bad + ' file(s) over budget'); process.exit(1); }
