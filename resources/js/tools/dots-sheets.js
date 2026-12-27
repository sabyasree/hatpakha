// The printed sheets of the dot-to-dot page and of the two national-day pages of India (App\Support\DotsAndDays), drawn in
// millimetres, black on white, inside the activity packs' own sheet frame (./pack-sheets.js; look: packs.css and
// dots.css). The rules (where a number goes, the flag's measures, the wheel's 24 spokes) are in ./dots-rules.js.
// On the flag nothing is written or drawn: the colour names stand beside it.
import { PAPER, INK, FONT, el, svg, mm, r2, sheetFrame, say } from './pack-sheets.js';
import { place, layout, labelsFor, DOT_R, FONT_MM, ROOM, FLAG, flagBox, spokes, flagPicture } from './dots-rules.js';

const GREY = '#9aa3a9';
const line = (pts, w = 0.5, more = {}) => svg('polyline', { points: pts.map((q) => `${r2(q[0])},${r2(q[1])}`).join(' '), fill: 'none', stroke: INK, 'stroke-width': w, 'stroke-linejoin': 'round', 'stroke-linecap': 'round', ...more });
const shape = (pts, w = 0.5, more = {}) => svg('polygon', { points: pts.map((q) => `${r2(q[0])},${r2(q[1])}`).join(' '), fill: '#fff', stroke: INK, 'stroke-width': w, 'stroke-linejoin': 'round', ...more });
const circle = (x, y, r, w = 0.5, more = {}) => svg('circle', { cx: r2(x), cy: r2(y), r: r2(r), fill: 'none', stroke: INK, 'stroke-width': w, ...more });
const text = (x, y, t, size, more = {}) => svg('text', { x: r2(x), y: r2(y), 'font-size': size, 'font-family': FONT, 'font-weight': 700, fill: INK, ...more }, t);
const canvas = (w, h) => svg('svg', { viewBox: `0 0 ${r2(w)} ${r2(h)}`, width: mm(r2(w)), height: mm(r2(h)), class: 'pkp-center' });
/** words in hollow letters, to colour in: set to a fixed width so that the line fits whatever font is at hand */
function hollow(g, x, y, words, size, maxW) {
    const want = Math.min(maxW, words.length * size * 0.66);
    g.append(text(x, y, words, size, { 'text-anchor': 'middle', 'font-weight': 800, fill: '#fff', stroke: INK, 'stroke-width': r2(Math.max(size * 0.022, 0.35)), 'stroke-linejoin': 'round',
        textLength: r2(want), lengthAdjust: 'spacingAndGlyphs', 'paint-order': 'stroke' }));
    return want;
}

// ---------- dot to dot ----------
/**
 * A picture's drawing: the details that are already there, then either the dots with their numbers (and, with `guide`,
 * the finished lines in faint grey for the youngest) or, with `solved`, the finished picture. Returns an <svg> in mm.
 */
export function pictureSvg(pic, { mode = '1', guide = false, solved = false, fit, thin = 1 } = {}) {
    const p = place(pic, fit);
    const pad = solved ? 2 : ROOM;
    const s = svg('svg', { viewBox: `${-pad} ${-pad} ${r2(p.w + 2 * pad)} ${r2(p.h + 2 * pad)}`, width: mm(r2(p.w + 2 * pad)), height: mm(r2(p.h + 2 * pad)), class: 'pkp-center' });
    const d = `M${p.pts.map((q) => `${r2(q[0])} ${r2(q[1])}`).join('L')}${p.closed ? 'Z' : ''}`;
    if (guide && !solved) s.append(svg('path', { d, fill: 'none', stroke: '#c5cbcf', 'stroke-width': 0.7, 'stroke-linejoin': 'round' }));
    for (const l of p.extra) s.append(line(l, 0.55 * thin));
    for (const [x, y, r] of p.rings) s.append(circle(x, y, r, 0.55 * thin));
    if (solved) {
        s.append(svg('path', { d, fill: 'none', stroke: INK, 'stroke-width': 0.9 * thin, 'stroke-linejoin': 'round' }));
        return s;
    }
    const labels = labelsFor(p.pts.length, mode) ?? labelsFor(p.pts.length, '1');
    p.pts.forEach(([x, y], i) => s.append(svg('circle', { cx: r2(x), cy: r2(y), r: i ? DOT_R : DOT_R + 0.35, fill: INK })));
    for (const l of layout(p, labels)) s.append(text(l.x, l.y, l.text, FONT_MM, { 'text-anchor': 'middle', dy: '0.35em' }));
    return s;
}

const COUNT_SAY = {
    1: (n) => `Start at 1. Join the dots in order up to ${n}`,
    2: (n) => `Count by 2s: start at 2 and join the dots up to ${n * 2}`,
    5: (n) => `Count by 5s: start at 5 and join the dots up to ${n * 5}`,
    10: (n) => `Count by 10s: start at 10 and join the dots up to ${n * 10}`,
    abc: (n) => `Start at A. Join the dots in ABC order up to ${String.fromCharCode(64 + n)}`,
};

/** One dot-to-dot sheet. `number`: its place among several (0: the only one). */
export function dotPage(paper, pic, { mode, guide, number = 0 }) {
    const n = pic.points.length;
    const used = mode === 'abc' && n > 26 ? '1' : mode;
    const { p, body } = sheetFrame(paper, `${pic.level} dot to dot · ${n} dots`, `Dot to Dot${number ? ` ${number}` : ''}`);
    const row = el('div', 'dtp-say');
    row.append(el('p', '', `${COUNT_SAY[used](n)}${pic.closed === false ? '' : ', then back to the start'}. Color your picture.`), el('p', 'dtp-drew', 'I drew'));
    body.append(row, pictureSvg(pic, { mode: used, guide }));
    return p;
}

/** The finished pictures, six to a page, each with its name. */
export function answerPage(paper, pics, part, of) {
    const { p, body, W } = sheetFrame(paper, 'For the grown-up', `Finished Pictures${of > 1 ? ` (${part} of ${of})` : ''}`, { name: false });
    const grid = el('div', 'dtp-answers');
    for (const pic of pics) {
        const cell = el('figure');
        cell.append(pictureSvg(pic, { solved: true, fit: [W / 2 - 16, 46] }), el('figcaption', '', `${pic.title}, ${pic.points.length} dots`));
        grid.append(cell);
    }
    body.append(grid);
    return p;
}

// ---------- the flag of India and the Ashoka Chakra ----------
/** The flag as an outline: the box, the two lines between the bands, the wheel in the middle of the white band. */
function flagInto(g, x, y, w, { wheel = true, lines = true, stroke = 0.6 } = {}) {
    const f = flagBox(x, y, w);
    g.append(svg('rect', { x: r2(x), y: r2(y), width: r2(w), height: r2(f.h), fill: '#fff', stroke: INK, 'stroke-width': stroke }));
    if (lines) for (const ly of f.lines) g.append(line([[x, ly], [x + w, ly]], stroke * 0.8));
    if (wheel) wheelInto(g, f.cx, f.cy, f.r, { stroke: Math.min(stroke * 0.7, f.r * 0.05) });
    return f;
}

/**
 * The Ashoka Chakra: a rim, a hub and 24 spokes, 15 degrees apart. A small one has its spokes as lines; a large one
 * (`full`) has them as slim shapes to colour, with the 24 small half-rounds between them on the inside of the rim.
 */
function wheelInto(g, cx, cy, r, { stroke = 0.4, full = false, upTo = FLAG.spokes, colour = INK } = {}) {
    const more = { stroke: colour };
    g.append(circle(cx, cy, r, stroke, more));
    if (!full) {
        g.append(circle(cx, cy, r * 0.16, stroke, more));
        const every = FLAG.spokes / upTo;
        spokes(cx, cy, r, 0.16, 1).forEach(([a, b, c, d], i) => { if (i % every === 0) g.append(line([[a, b], [c, d]], stroke, more)); });
        return;
    }
    const rim = r * 0.88;
    g.append(circle(cx, cy, rim, stroke, more), circle(cx, cy, r * 0.13, stroke, more), circle(cx, cy, r * 0.05, stroke, more));
    for (let i = 0; i < FLAG.spokes; i++) {
        const a = -Math.PI / 2 + i * 2 * Math.PI / FLAG.spokes;
        const at = (rad, side) => [cx + Math.cos(a) * rad - Math.sin(a) * side, cy + Math.sin(a) * rad + Math.cos(a) * side];
        const wide = r * 0.024;
        g.append(shape([at(r * 0.13, 0), at(r * 0.42, wide), at(rim, 0), at(r * 0.42, -wide)], stroke, more));
        // the half-round between this spoke and the next, on the inside of the rim
        const mid = a + Math.PI / FLAG.spokes;
        const half = r * 0.035 / rim;
        const p1 = [cx + Math.cos(mid - half) * rim, cy + Math.sin(mid - half) * rim];
        const p2 = [cx + Math.cos(mid + half) * rim, cy + Math.sin(mid + half) * rim];
        g.append(svg('path', { d: `M${r2(p1[0])} ${r2(p1[1])}A${r2(r * 0.035)} ${r2(r * 0.035)} 0 0 0 ${r2(p2[0])} ${r2(p2[1])}`, fill: 'none', stroke: colour, 'stroke-width': stroke }));
    }
}

const keyList = (rows) => {
    const ul = el('ul', rows.length === 3 ? 'dyp-key is-three' : 'dyp-key');
    for (const [n, name, where] of rows) {
        const li = el('li');
        li.append(el('b', '', n), el('span', '', name), el('small', '', where));
        ul.append(li);
    }
    return ul;
};
const FLAG_KEY = [['1', 'Saffron', 'the top band'], ['2', 'White', 'the middle band: leave the paper white'], ['3', 'Green', 'the bottom band'], ['4', 'Navy blue', 'the wheel, called the Ashoka Chakra']];

/** The flag to colour, with the colour names beside it (never on it). */
function flagSheet(paper, day) {
    const { p, body, W } = sheetFrame(paper, day.kick, 'Colour the National Flag');
    const top = say(body, 'Colour the flag of India. The numbers beside it tell you the colour of each part.');
    const fw = W - 18;
    const s = canvas(W, fw * 2 / 3 + 12);
    const f = flagInto(s, 14, 6, fw, { stroke: 0.8 });
    // the numbers stand outside the flag, one beside each band; the wheel's colour is named in the list under it
    [0, 1, 2].forEach((i) => {
        const y = f.y + f.band * (i + 0.5);
        s.append(circle(7, y, 4, 0.5), text(7, y, String(i + 1), 4.6, { 'text-anchor': 'middle', dy: '0.35em' }), line([[11, y], [14, y]], 0.4));
    });
    body.append(s, keyList(FLAG_KEY));
    body.append(el('p', 'dyp-note', `The flag is three parts wide and two parts high. Its three bands are equal, and the wheel has ${FLAG.spokes} spokes.`));
    const write = el('div', 'dyp-write');
    write.append(el('p', '', 'One line about my flag:'), el('i'), el('i'));
    body.append(write);
    return top && p;
}

/** The wheel, large, to colour; under it a ring with 24 marks to draw one's own. */
function chakraSheet(paper, day) {
    const { p, body, W } = sheetFrame(paper, day.kick, 'The Ashoka Chakra');
    say(body, `The wheel in the middle of the flag has ${FLAG.spokes} spokes. Colour it navy blue, then draw your own.`);
    const R = 55;
    const r = 36;
    const s = canvas(W, 2 * R + 2 * r + 16);
    wheelInto(s, W / 2, R + 2, R, { stroke: 0.55, full: true });
    const cy = 2 * R + 12 + r;
    s.append(circle(W / 2, cy, r, 0.5, { stroke: GREY, 'stroke-dasharray': '1.6 1.6' }), circle(W / 2, cy, 0.9, 0.4, { fill: GREY, stroke: GREY }));
    spokes(W / 2, cy, r, 0.94, 1.06).forEach(([a, b, c, d]) => s.append(line([[a, b], [c, d]], 0.45, { stroke: GREY })));
    s.append(text(W / 2 + r + 8, cy - 4, 'Draw your own:', 4, { 'font-weight': 600 }), text(W / 2 + r + 8, cy + 2, 'a spoke from the', 3.6, { 'font-weight': 500 }), text(W / 2 + r + 8, cy + 7, 'middle to each mark.', 3.6, { 'font-weight': 500 }));
    body.append(s);
    return p;
}

const STEPS = [
    ['Draw a box 3 parts wide and 2 parts high.', 'box'],
    ['Draw two lines across to make three equal bands.', 'bands'],
    ['Draw a circle in the middle of the middle band.', 'circle'],
    ['Wheel, close up: a dot in the middle, 4 spokes like a plus, then 4 between them. That makes 8.', 'eight'],
    ['Add 2 more spokes in every gap: 8 and 16 make 24 spokes.', 'all'],
    ['Colour: saffron on top, green below, the wheel navy blue. The middle stays white.', 'done'],
];

/** How to draw the flag, in six small pictures. */
function stepsSheet(paper, day) {
    const { p, body, W, bh } = sheetFrame(paper, day.kick, 'How to Draw the Flag of India');
    const top = say(body, 'Follow the six steps with a pencil and a ruler on a clean sheet. Then colour your flag.');
    const grid = el('div', 'dyp-steps');
    const cw = (W - 8) / 2 - 5;   // a cell's own room, inside its frame
    const ch = Math.min((bh - top - 12) / 3 - 20, 50);
    STEPS.forEach(([words, kind], i) => {
        const cell = el('figure');
        const s = canvas(cw, ch);
        const fw = Math.min(cw - 30, (ch - 6) * 1.5);
        const fx = kind === 'done' ? 4 : (cw - fw) / 2;
        if (kind === 'eight' || kind === 'all') {
            const r = ch / 2 - 2;
            wheelInto(s, cw / 2, ch / 2, r, { stroke: 0.45, upTo: kind === 'eight' ? 8 : 24 });
        } else {
            const f = flagInto(s, fx, 3, fw, { wheel: kind === 'done', lines: kind !== 'box', stroke: 0.6 });
            if (kind === 'box') {
                // the three parts across and the two down, as small marks outside the box
                for (let k = 0; k <= 3; k++) s.append(line([[fx + fw * k / 3, 0.8], [fx + fw * k / 3, 2.6]], 0.4));
                for (let k = 0; k <= 2; k++) s.append(line([[fx - 2.4, 3 + f.h * k / 2], [fx - 0.6, 3 + f.h * k / 2]], 0.4));
            }
            if (kind === 'circle') s.append(circle(f.cx, f.cy, f.r, 0.5));
            if (kind === 'done') ['saffron', 'white', 'green'].forEach((name, k) => s.append(text(fx + fw + 2, f.y + f.band * (k + 0.5), name, 3.2, { dy: '0.35em', 'font-weight': 600 })));
        }
        const cap = el('figcaption');
        cap.append(el('b', '', String(i + 1)), el('span', '', words));
        cell.append(s, cap);
        grid.append(cell);
    });
    body.append(grid);
    return p;
}

/** a string of pennants between two points, hanging a little: returns the pennants' middles */
function bunting(g, x0, x1, y, n, size, { sag = 5, numbers = false } = {}) {
    const at = (t) => [x0 + (x1 - x0) * t, y + sag * 4 * t * (1 - t)];
    g.append(line(Array.from({ length: 25 }, (_, i) => at(i / 24)), 0.5));
    const step = 1 / n;
    for (let i = 0; i < n; i++) {
        const a = at(i * step + step * 0.12);
        const b = at((i + 1) * step - step * 0.12);
        const tip = [(a[0] + b[0]) / 2, (a[1] + b[1]) / 2 + size];
        g.append(shape([a, b, tip], 0.5));
        if (numbers) g.append(text(tip[0], (a[1] + b[1]) / 2 + size * 0.36, String(i % 3 + 1), Math.min(size * 0.3, 7), { 'text-anchor': 'middle', 'font-weight': 600, fill: '#5b666e' }));
    }
}

/** A poster: a border, a string of pennants, the day's greeting in hollow letters, room to draw, and a line under it. */
function posterSheet(paper, day, opts) {
    const [W, H] = PAPER[paper];
    const p = el('div', 'pkp-page');
    p.style.width = mm(W);
    p.style.height = mm(H);
    const s = svg('svg', { viewBox: `0 0 ${W} ${H - 5}`, width: mm(W), height: mm(H - 5) });
    s.append(svg('rect', { x: 1, y: 1, width: W - 2, height: H - 7, fill: 'none', stroke: INK, 'stroke-width': 1 }), svg('rect', { x: 5, y: 5, width: W - 10, height: H - 15, fill: 'none', stroke: INK, 'stroke-width': 0.5 }));
    bunting(s, 12, W - 12, 12, 9, 17, { sag: 4 });
    let y = 62;
    for (const words of day.poster) {
        const size = Math.min(40, (W - 30) / (words.length * 0.66));
        hollow(s, W / 2, y + size * 0.36, words.toUpperCase(), size, W - 30);
        y += size * 0.86 + 8;
    }
    const boxTop = y - 2;
    const boxH = H - 15 - boxTop - 38;
    s.append(svg('rect', { x: 16, y: r2(boxTop), width: W - 32, height: r2(boxH), rx: 3, fill: 'none', stroke: INK, 'stroke-width': 0.6, 'stroke-dasharray': '2.4 2' }),
        text(W / 2, boxTop + 7, 'Draw your picture here', 3.8, { 'text-anchor': 'middle', 'font-weight': 500, fill: '#5b666e' }));
    const caption = opts.caption || day.captions[0];
    const cs = Math.min(17, (W - 40) / (caption.length * 0.66));
    hollow(s, W / 2, boxTop + boxH + 17 + cs * 0.36, caption.toUpperCase(), cs, W - 40);
    p.append(s, el('footer', 'pkp-credit', 'hatpakha.com'));
    return p;
}

const TURN_KEY = [['1', 'Saffron', ''], ['2', 'White', 'leave the paper white'], ['3', 'Green', '']];

/** Three strings of pennants to colour in turn, cut out and hang. */
function buntingSheet(paper, day) {
    const { p, body, W, bh } = sheetFrame(paper, day.kick, 'Tricolour Bunting');
    const top = say(body, 'Colour the pennants in turn: 1 saffron, 2 white, 3 green. Cut out each strip and hang it up.');
    const rowH = (bh - top - 22) / 3;
    const s = canvas(W, rowH * 3);
    for (let i = 0; i < 3; i++) {
        bunting(s, 3, W - 3, i * rowH + 5, 6, rowH - 22, { sag: 3, numbers: true });
        if (i) s.append(line([[0, i * rowH - 2], [W, i * rowH - 2]], 0.35, { 'stroke-dasharray': '2 2', stroke: GREY }));
    }
    body.append(s, keyList(TURN_KEY));
    return p;
}

/** The flag on its pole as a dot-to-dot. */
function dotFlagSheet(paper, day) {
    const pic = flagPicture();
    const { p, body } = sheetFrame(paper, day.kick, 'Dot to Dot: the Flag');
    say(body, `Join the dots from 1 to ${pic.points.length}, then back to 1, to draw the flag on its pole. Then colour it.`);
    body.append(pictureSvg(pic, { fit: [156, 156] }), el('p', 'dyp-note', 'The top band is saffron, the middle band stays white, the bottom band is green, and the wheel is navy blue.'));
    return p;
}

/** India Gate, from the front, as an outline to colour. */
function gateSheet(paper, day) {
    const { p, body, W } = sheetFrame(paper, day.kick, 'India Gate');
    say(body, 'Colour India Gate in New Delhi. Draw the sky, the lawns and the people who have come to see it.');
    const k = (W - 24) / 100;
    const s = canvas(W, 112 * k);
    const g = svg('g', { transform: `translate(12 ${r2(4 * k)}) scale(${r2(k)})` });
    const w = 0.55 / k;
    const arch = (cx, base, half, spring) => [[cx - half, base], [cx - half, spring], ...Array.from({ length: 17 }, (_, i) => [cx - half * Math.cos(Math.PI * i / 16), spring - half * Math.sin(Math.PI * i / 16)]), [cx + half, spring], [cx + half, base]];
    g.append(
        shape([[40, 9], [42, 5.5], [58, 5.5], [60, 9]], w),                                   // the shallow bowl on top
        shape([[31, 16], [31, 9], [69, 9], [69, 16]], w), shape([[22, 24], [22, 16], [78, 16], [78, 24]], w), shape([[15, 33], [15, 24], [85, 24], [85, 33]], w),   // the stepped top
        shape([[9, 38], [9, 33], [91, 33], [91, 38]], w),                                     // the cornice
        shape([[12, 96], [12, 38], [88, 38], [88, 96]], w),                                   // the body
        shape(arch(50, 96, 15, 60), w),                                                       // the great arch
        shape(arch(23.5, 96, 4.5, 80), w), shape(arch(76.5, 96, 4.5, 80), w),                 // the small doorways
        shape([[4, 103], [4, 96], [96, 96], [96, 103]], w),                                   // the base
        line([[12, 45], [88, 45]], w * 0.8), line([[12, 70], [35, 70]], w * 0.8), line([[65, 70], [88, 70]], w * 0.8),
        line([[-8, 103], [108, 103]], w),
    );
    s.append(g);
    body.append(s, el('p', 'dyp-note', 'India Gate stands at one end of Kartavya Path in New Delhi. The Republic Day parade on 26 January passes along this road.'));
    return p;
}

/** An open book for the Constitution: its first words in hollow letters, and lines to write on. */
function bookSheet(paper, day) {
    const { p, body, W } = sheetFrame(paper, day.kick, 'Our Constitution');
    say(body, 'The Constitution of India came into effect on 26 January 1950. Colour its first words.');
    const s = canvas(W, 150);
    hollow(s, W / 2, 20, 'WE, THE PEOPLE', 21, W - 16);
    hollow(s, W / 2, 43, 'OF INDIA', 21, W - 16);
    // the open book: two pages that rise a little toward the middle
    const mid = W / 2;
    const page = (dir) => {
        const x = (t) => mid + dir * t * (W / 2 - 8);
        const top = Array.from({ length: 13 }, (_, i) => [x(i / 12), 62 - 6 * Math.sin(Math.PI * (i / 12) * 0.9)]);
        s.append(shape([...top, [x(1), 142], ...Array.from({ length: 13 }, (_, i) => [x(1 - i / 12), 142 - 6 * Math.sin(Math.PI * (1 - i / 12) * 0.9) + 5])], 0.7));
        for (let r = 0; r < 6; r++) s.append(line(Array.from({ length: 11 }, (_, i) => { const t = 0.1 + 0.8 * i / 10; return [x(t), 80 + r * 10 - 6 * Math.sin(Math.PI * t * 0.9) + 4]; }), 0.35, { stroke: GREY }));
    };
    page(-1);
    page(1);
    s.append(line([[mid, 62], [mid, 147]], 0.7));
    body.append(s, el('p', 'dyp-note', 'On the lines of the book, write one rule that is fair to everyone in your class.'));
    return p;
}

/** a kite: a diamond with its two sticks, a tail and bows */
function kiteInto(g, cx, cy, s, n, lean = 0) {
    const k = svg('g', { transform: `translate(${r2(cx)} ${r2(cy)}) rotate(${lean})` });
    k.append(shape([[0, -s], [s * 0.72, -s * 0.18], [0, s], [-s * 0.72, -s * 0.18]], 0.6), line([[0, -s], [0, s]], 0.4), line([[-s * 0.72, -s * 0.18], [s * 0.72, -s * 0.18]], 0.4));
    const tail = Array.from({ length: 21 }, (_, i) => [Math.sin(i / 20 * Math.PI * 2.5) * s * 0.18, s + i / 20 * s * 1.1]);
    k.append(line(tail, 0.45));
    for (const i of [6, 12, 18]) {
        const [x, y] = tail[i];
        const b = s * 0.11;
        k.append(shape([[x, y], [x - b * 1.5, y - b], [x - b * 1.5, y + b]], 0.45), shape([[x, y], [x + b * 1.5, y - b], [x + b * 1.5, y + b]], 0.45));
    }
    // the kite's four parts, numbered for the three colours in turn
    [[-0.26, -0.42], [0.26, -0.42], [-0.2, 0.2], [0.2, 0.2]].forEach(([dx, dy], i) => k.append(text(dx * s, dy * s, String((i + n) % 3 + 1), s * 0.17, { 'text-anchor': 'middle', dy: '0.35em', 'font-weight': 600, fill: '#5b666e' })));
    g.append(k);
}
const cloud = (g, x, y, s) => g.append(svg('path', { d: `M${x} ${y}a${s * 0.5} ${s * 0.5} 0 0 1 ${s * 0.75} ${-s * 0.42}a${s * 0.65} ${s * 0.65} 0 0 1 ${s * 1.2} ${-s * 0.1}a${s * 0.48} ${s * 0.48} 0 0 1 ${s * 0.7} ${s * 0.52}z`, fill: '#fff', stroke: INK, 'stroke-width': 0.5, 'stroke-linejoin': 'round' }));

/** Kites in the sky, for 15 August. */
function kitesSheet(paper, day) {
    const { p, body, W, bh } = sheetFrame(paper, day.kick, 'Kites in the Sky');
    const top = say(body, 'Colour the parts of each kite: 1 saffron, 2 white, 3 green. Then draw the strings down to the ground.');
    const h = bh - top - 22;
    const s = canvas(W, h);
    cloud(s, 6, 34, 16);
    cloud(s, W - 52, h * 0.5, 18);
    cloud(s, 20, h * 0.78, 14);
    kiteInto(s, W * 0.3, h * 0.33, 34, 0, -14);
    kiteInto(s, W * 0.72, h * 0.2, 24, 1, 16);
    kiteInto(s, W * 0.62, h * 0.66, 28, 2, 8);
    body.append(s, keyList(TURN_KEY));
    return p;
}

/** Two round badges with ribbons, to colour, cut out and pin on. */
function badgeSheet(paper, day) {
    const { p, body, W, bh } = sheetFrame(paper, day.kick, 'Tricolour Badges');
    const top = say(body, 'Colour the rings: 1 saffron, 2 white, 3 green. Write in the middle, cut out the badge and pin it on.');
    const h = bh - top - 22;
    const s = canvas(W, h);
    const badge = (cx, cy, R) => {
        const tail = (dir) => shape([[cx + dir * R * 0.1, cy + R * 0.7], [cx + dir * R * 0.75, cy + R * 2.05], [cx + dir * R * 0.38, cy + R * 1.82], [cx + dir * R * 0.1, cy + R * 2.15], [cx - dir * R * 0.2, cy + R * 0.7]], 0.6);
        s.append(tail(-1), tail(1));
        s.append(shape(Array.from({ length: 48 }, (_, i) => { const a = i * Math.PI / 24; const r = R * (i % 2 ? 0.93 : 1); return [cx + r * Math.cos(a), cy + r * Math.sin(a)]; }), 0.6));
        for (const k of [0.8, 0.62, 0.44]) s.append(circle(cx, cy, R * k, 0.5, { fill: '#fff' }));
        [[0.9, '1'], [0.71, '2'], [0.53, '3']].forEach(([k, n]) => s.append(text(cx, cy - R * k, n, R * 0.11, { 'text-anchor': 'middle', dy: '0.35em', 'font-weight': 600, fill: '#5b666e' })));
    };
    const R = Math.min(W / 4 - 6, h / 3.3);
    badge(W * 0.27, R + 4, R);
    badge(W * 0.73, R + 4 + (h - R * 3.25 - 8) , R);
    body.append(s, keyList(TURN_KEY));
    return p;
}

/** One drawing lesson (App\Support\DrawingLessons): six small pictures, the new lines of a step in black, the earlier ones in grey. */
export function lessonSheet(paper, day, id) {
    const lesson = day.lessons[id];
    const { p, body, W, bh } = sheetFrame(paper, day.kick, `Draw: ${lesson.title}`);
    const top = say(body, 'Follow the six steps in pencil on a clean sheet. The dark lines are the new ones. Then colour your picture.');
    const grid = el('div', 'dyp-steps');
    const cw = (W - 8) / 2 - 5;
    const w = Math.min(cw, ((bh - top - 12) / 3 - 22) * 1.2);
    lesson.steps.forEach(([words], i) => {
        const pieces = lesson.steps.slice(0, i + 1).flatMap(([, parts], k) => parts.map(([layer, markup]) => [layer, `<g color="${k === i || i === 5 ? INK : GREY}" stroke="currentColor">${markup}</g>`]));
        pieces.sort((a, b) => a[0] - b[0]);
        // the page's own data (resources/dots/lessons.php), read as SVG, never as HTML
        const doc = new DOMParser().parseFromString(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 100" stroke-linejoin="round" stroke-linecap="round">${pieces.map((q) => q[1]).join('')}</svg>`, 'image/svg+xml');
        const s = document.importNode(doc.documentElement, true);
        s.setAttribute('class', 'is-lesson');
        s.setAttribute('width', mm(r2(w)));
        s.setAttribute('height', mm(r2(w / 1.2)));
        const cell = el('figure');
        const cap = el('figcaption');
        cap.append(el('b', '', String(i + 1)), el('span', '', words));
        cell.append(s, cap);
        grid.append(cell);
    });
    body.append(grid);
    return p;
}

/** The sheets of a national-day page: id => the function that draws it (paper, the day's words, the reader's choices). */
export const DAY_SHEETS = {
    flag: flagSheet, chakra: chakraSheet, steps: stepsSheet, poster: posterSheet, bunting: buntingSheet, dotflag: dotFlagSheet,
    gate: gateSheet, book: bookSheet, kites: kitesSheet, badge: badgeSheet,
};
