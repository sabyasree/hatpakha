// D522: the address on a coloring picture's SVG file (resources/js/tools/coloring-page.js labelledSvg), with plain
// node. Prints "ok".
import { labelledSvg } from '../../resources/js/tools/coloring-page.js';

const bad = [];
const ok = (cond, what) => { if (!cond) bad.push(what); };

const art = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 850 1100"><title>Elephant</title><g stroke="#000"><circle cx="690" cy="170" r="65"/></g></svg>';
const out = labelledSvg(art);
ok(out.includes('>hatpakha.com</text></svg>'), 'the line is the last thing in the picture');
ok(out.startsWith(art.slice(0, -6)), 'the drawing itself is not touched');
ok(/<text x="425" y="1081"[^>]*font-size="10"[^>]*text-anchor="middle"[^>]*fill="#000">/.test(out), 'small, centred, in the bottom margin (as on the PNG)');
ok(labelledSvg(out) === out, 'never twice');
const other = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle r="5"/></svg>';
ok(labelledSvg(other) === other, 'a picture of another size is left as it is');
ok(labelledSvg('not a picture') === 'not a picture', 'what is not an SVG is left as it is');

console.log(bad.length ? bad.join('\n') : 'ok');
