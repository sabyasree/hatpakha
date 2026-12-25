// The list pages' find box (D485): resources/js/tools/find-words.js. Run: node tests/js/find-words.check.mjs → "ok".
// The promises: a word as typed still matches; a simple misspelling finds the page ("traceing" → tracing); a word that
// is nowhere on the card does not match; short words are never cut.
import { ALIASES, stem, holds } from '../../resources/js/tools/find-words.js';

const bad = [];
const ok = (cond, what) => { if (!cond) bad.push(what); };
const card = 'letter a tracing worksheet trace the letter ages 3-5 preschool';
ok(holds(card, 'tracing'), 'as typed');
ok(holds(card, 'traceing'), 'traceing finds tracing');
ok(holds(card, 'worksheets'), 'a plural finds the singular');
ok(holds(card, 'letters'), 'letters finds letter');
ok(!holds(card, 'bingo'), 'a word that is not there');
ok(!holds(card, 'maze'), 'maze is not there');
ok(holds('coloring pages animals', 'colouring'), 'colouring finds coloring');
ok(holds('printable calendar 2027', 'calender'), 'calender finds calendar');
ok(holds('anything', ''), 'an empty word matches');
ok(stem('kids') === 'kids' && stem('maze') === 'maze', 'short words stay whole');
ok(stem('traceing') === 'trac', 'the stem of traceing');
ok(!holds('math worksheets', 'cats'), 'a short plural does not match by accident');
for (const [from, to] of Object.entries(ALIASES)) ok(from !== to && to === to.toLowerCase(), `alias ${from}`);
console.log(bad.length ? bad.join('\n') : 'ok');
