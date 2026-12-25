// An ad place that got no ad closes up (D487): the decision in resources/js/ad-collapse.js.
// Run: node tests/js/ad-collapse.check.mjs → prints "ok".
import { adEmpty, WAIT, NO_LIBRARY } from '../../resources/js/ad-collapse.js';

const bad = [];
const ok = (cond, what) => { if (!cond) bad.push(what); };
const base = { asked: true, status: null, framed: false, library: true, waited: 0, drawn: 60000 };

ok(!adEmpty({ ...base, status: 'filled', waited: 60000 }), 'a filled place stays');
ok(!adEmpty({ ...base, framed: true, waited: 60000 }), 'a place with an ad frame stays');
ok(adEmpty({ ...base, status: 'unfilled' }), 'AdSense said no ad: it closes');
ok(!adEmpty({ ...base, asked: false, waited: 60000 }), 'not requested yet: it keeps its room');
ok(adEmpty({ ...base, asked: false, library: false }), 'not requested, and AdSense is not on the page: it will never fill');
ok(!adEmpty({ ...base, waited: WAIT - 1 }) && adEmpty({ ...base, waited: WAIT }), 'no answer: it closes after the wait, not before');
ok(!adEmpty({ ...base, library: false, waited: 60000, drawn: NO_LIBRARY - 1 }) && adEmpty({ ...base, library: false, drawn: NO_LIBRARY }), 'no AdSense on the page: it closes once the script has had its time, never while it may still come');
ok(!adEmpty({ ...base, library: false, waited: 60000, drawn: 0 }), 'the page has not finished loading: nothing closes');

if (bad.length) { console.log(bad.join('\n')); process.exit(1); }
console.log('ok');
