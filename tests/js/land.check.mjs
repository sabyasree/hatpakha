// D380 land converter; the unit table is passed in as the page gets it (App\Support\LandUnits::UNITS, JSON on argv[2]).
import { parseNum, fmt, factors, convert, breakdown } from '../../resources/js/tools/land.js';

const units = JSON.parse(process.argv[2]);
const bad = [];
const ok = (c, w) => { if (!c) bad.push(w); };
const near = (a, b, w) => ok(Math.abs(a - b) < 1e-6 * Math.max(1, Math.abs(b)), `${w}: ${a} ≠ ${b}`);
const eq = (a, b) => ok(a === b, `${JSON.stringify(a)} ≠ ${JSON.stringify(b)}`);

eq(parseNum('১,২৩৪.৫'), 1234.5); eq(parseNum('33'), 33); ok(Number.isNaN(parseNum('abc')), 'abc'); ok(Number.isNaN(parseNum('')), 'empty');
eq(fmt(1234567.25), '১২,৩৪,৫৬৭.২৫'); eq(fmt(33.0578512397), '৩৩.০৫৭৯'); eq(fmt(0.5), '০.৫');
const f = factors(units);
const one = convert(1, 'acre', f);
near(one.shatak, 100, 'acre→shatak'); near(one.sqft, 43560, 'acre→sqft'); near(one.sqm, 4046.8564224, 'acre→m²');
near(convert(1, 'bigha', f).katha, 20, 'bigha→katha'); near(convert(1, 'katha', f).chhatak, 16, 'katha→chhatak');
near(convert(1, 'shatak', f).ojutangsho, 100, 'shatak→ojutangsho'); near(convert(1, 'shatak', f).sqlink, 1000, 'shatak→sqlink');
near(convert(1, 'hectare', f).acre, 2.4710538147, 'hectare→acre');
eq(convert(1, 'acre', f).kani, null);                    // no কানি until the reader says how big theirs is
eq(convert(1, 'kani', f), null);
const local = factors(units, { bighaShatak: 48, kaniShatak: 40 });
near(convert(1, 'bigha', local).shatak, 48, 'local bigha'); near(convert(1, 'katha', local).shatak, 2.4, 'local katha');
near(convert(1, 'kani', local).gonda, 20, 'kani→gonda'); near(convert(1, 'gonda', local).kora, 4, 'gonda→kora'); near(convert(1, 'kani', local).shatak, 40, 'kani→shatak');
eq(JSON.stringify(breakdown(2.5 * 14400 + 45 * 3, f, ['bigha', 'katha', 'chhatak'])), JSON.stringify([[2, 'bigha'], [10, 'katha'], [3, 'chhatak']]));
eq(JSON.stringify(breakdown(43560 * 1.5, f, ['acre', 'shatak'])), JSON.stringify([[1, 'acre'], [50, 'shatak']]));
eq(JSON.stringify(breakdown(100, f, ['bigha', 'katha', 'chhatak'])), JSON.stringify([[2.22, 'chhatak']]));
console.log(bad.length ? bad.join('\n') : 'ok');
