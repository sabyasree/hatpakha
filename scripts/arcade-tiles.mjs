// The খেলাঘর's tile pictures: one small original drawing for every ready game (docs/ARCADE.md, "Tiles").
//   node scripts/arcade-tiles.mjs            writes public/images/arcade/tiles/{slug}.svg and resources/arcade/tiles.php
//   node scripts/arcade-tiles.mjs --sheet    also prints one HTML contact sheet to stdout (for looking at them)
// A picture is 180 x 120 (the middle 120 x 120 holds the drawing, so a square tile crops the sides and loses nothing).
// Four layers, back to front: the shelf's ground colour, a faint pattern, the drawing (tilted a little, by hand),
// and, in the page, the words. Logo palette only. Letters in a picture are single letters or the game's own
// language; nothing in a picture needs translating. tests/Feature/ArcadeTilesTest.php checks every ready game has
// its own picture, that no two are the same and that each stays small.
import { mkdirSync, writeFileSync, readdirSync, unlinkSync } from 'node:fs';
import { createHash } from 'node:crypto';

const C = { sky: '#2DAAE2', skyL: '#7CCBEE', skyD: '#1A86C2', night: '#12304A', red: '#CB1B32', redD: '#B0162B', redK: '#7A1022', pink: '#F08D90', peach: '#EFC08D', peachL: '#FBEBD8', peachD: '#E39A6A', navy: '#13212C', paper: '#FFFBF4', tint: '#DDF1FA', white: '#FFFFFF' };
const N = C.navy, W = C.white, RED = C.red;

// the shelves' colours: ground, second ground (every third tile), pattern shade, light fill, accent fill, text on the accent
const G = {
    word: { bg: C.peach, bgB: C.peachL, sh: C.peachD, f1: C.paper, f2: C.red, t2: W },
    english: { bg: C.tint, bgB: C.paper, sh: C.skyL, f1: W, f2: C.sky, t2: N },
    math: { bg: C.navy, bgB: C.night, sh: C.skyD, f1: C.peach, f2: C.pink, t2: N },
    logic: { bg: C.sky, bgB: C.skyL, sh: C.skyD, f1: C.paper, f2: C.peach, t2: N },
    memory: { bg: C.pink, bgB: C.peachL, sh: C.peachD, f1: C.paper, f2: C.navy, t2: W },
    quiz: { bg: C.peachL, bgB: C.peach, sh: C.peachD, f1: W, f2: C.red, t2: W },
    reflex: { bg: C.red, bgB: C.redD, sh: C.redK, f1: C.peachL, f2: C.peach, t2: N },
    kids: { bg: C.skyL, bgB: C.tint, sh: W, f1: C.paper, f2: C.pink, t2: N },
    duo: { bg: C.sky, bgB: C.sky, sh: C.pink, f1: C.paper, f2: C.navy, t2: W, split: true },
};

// ---- small helpers: the drawing's group already carries a navy 4px round stroke and a navy fill
const n = (v) => String(Math.round(v * 10) / 10);
const sw = (v) => ` stroke-width="${v}"`;
const st = (c) => ` stroke="${c}"`;
const ns = ' stroke="none"';
const dash = ' stroke-dasharray="5 4"';
const R = (x, y, w, h, r = 0, f = '', e = '') => `<rect x="${n(x)}" y="${n(y)}" width="${n(w)}" height="${n(h)}"${r ? ` rx="${r}"` : ''}${f ? ` fill="${f}"` : ''}${e}/>`;
const O = (x, y, r, f = '', e = '') => `<circle cx="${n(x)}" cy="${n(y)}" r="${n(r)}"${f ? ` fill="${f}"` : ''}${e}/>`;
const P = (d, f = '', e = '') => `<path d="${d}"${f ? ` fill="${f}"` : ''}${e}/>`;
const L = (d, e = '') => `<path d="${d}" fill="none"${e}/>`;                       // a line
const T = (x, y, size, txt, f = '', e = '') => `<text x="${n(x)}" y="${n(y)}" font-size="${size}"${f ? ` fill="${f}"` : ''}${ns}${e}>${txt}</text>`;
const g = (attrs, inner) => `<g ${attrs}>${inner}</g>`;
const rot = (deg, x, y, inner) => deg ? g(`transform="rotate(${deg} ${n(x)} ${n(y)})"`, inner) : inner;
// a letter tile: a hard shadow, the tile, its letter
const chip = (x, y, w, h, txt, f, tc = '', deg = 0, fs = 22) => rot(deg, x + w / 2, y + h / 2, R(x + 3, y + 3, w, h, 6) + R(x, y, w, h, 6, f, sw(3)) + (txt === '' ? '' : T(x + w / 2, y + h / 2 + fs * 0.34, fs, txt, tc)));
const chip0 = (x, y, w, h, txt, f, tc = '', deg = 0, fs = 22) => rot(deg, x + w / 2, y + h / 2, R(x + 3, y + 3, w, h, 6) + R(x, y, w, h, 6, f) + T(x + w / 2, y + h / 2 + fs * 0.34, fs, txt, tc));   // inside a group that sets the 3px stroke
const g3 = (inner) => g('stroke-width="3"', inner);
// the open hand-fan as three paths: the half disc, every second blade, the ribs
const fan3 = (cx, cy, r, k, c1, c2) => { const q = (j) => `${n(cx + r * Math.cos(Math.PI + Math.PI * j / k))} ${n(cy + r * Math.sin(Math.PI + Math.PI * j / k))}`; let a = '', b = ''; for (let i = 1; i < k; i += 2) a += `M${cx} ${cy}L${q(i)}A${r} ${r} 0 0 1 ${q(i + 1)}Z`; for (let i = 1; i < k; i++) b += `M${cx} ${cy}L${q(i)}`; return g3(P(`M${cx - r} ${cy}A${r} ${r} 0 0 1 ${cx + r} ${cy}Z`, c1) + P(a, c2, ns) + L(b)); };
const grid = (x, y, rows, cols, cell, gap, fn) => { let o = ''; for (let r = 0; r < rows; r++) for (let c = 0; c < cols; c++) o += fn(x + c * (cell + gap), y + r * (cell + gap), r, c); return o; };
// the hand-fan, opened upward from (cx, cy)
const fan = (cx, cy, r, k, c1, c2, e = '') => {
    let o = '';
    for (let i = 0; i < k; i++) {
        const a1 = Math.PI + Math.PI * i / k, a2 = Math.PI + Math.PI * (i + 1) / k, p = (a) => `${n(cx + r * Math.cos(a))} ${n(cy + r * Math.sin(a))}`;
        o += `<path d="M${cx} ${cy}L${p(a1)}A${r} ${r} 0 0 1 ${p(a2)}Z" fill="${i % 2 ? c2 : c1}"/>`;
    }
    return e ? g(e.trim(), o) : o;
};
// a ruled board: one rounded square and its inner lines (k x k cells)
const board = (x, y, size, k, f, w = 2) => { let d = ''; for (let i = 1; i < k; i++) d += `M${n(x + size * i / k)} ${y}v${size}M${x} ${n(y + size * i / k)}h${size}`; return R(x, y, size, size, 6, f) + L(d, sw(w)); };
// a checker pattern over a board: the dark squares as dashed strokes
const checker = (x, y, size, k, f, e = '') => { const c = size / k; let a = '', b = ''; for (let i = 0; i < k; i++) (i % 2 ? (b += `M${x} ${n(y + c * (i + .5))}h${size}`) : (a += `M${n(x + c)} ${n(y + c * (i + .5))}h${n(size - c)}`)); return g(`fill="none" stroke="${f}" stroke-width="${n(c)}" stroke-linecap="butt" stroke-dasharray="${n(c)}"${e}`, `<path d="${a}"/><path d="${b}"/>`); };
const star = (x, y, f, e = '') => P(`M${x} ${y - 13}l4 9 10 1-7.500000 7 2 10-8.500000-5-8.500000 5 2-10-7.500000-7 10-1z`.replace(/\.500000/g, '.5'), f, e);
const tick = (x, y, e = '') => L(`M${x - 6} ${y}l5 5 8-10`, e);

// ---- the drawings: slug => [shelf, (p) => svg]. p: bg, sh, f1, f2, t2, s (a line on the ground), t (text on the ground)
const I = {
    // ---- শব্দের খেলা
    'shobdo': ['word', (p) => g3(chip0(10, 42, 32, 38, 'খে', p.f1, '', -7) + chip0(45, 39, 32, 38, 'লা', p.f1, '', 3) + chip0(80, 43, 30, 38, '?', p.f2, p.t2, 8, 24))],
    'dhadha': ['word', (p) => P('M22 30h76a8 8 0 0 1 8 8v38a8 8 0 0 1-8 8H58L42 100V84H22a8 8 0 0 1-8-8V38a8 8 0 0 1 8-8z', p.f1) + T(60, 76, 50, '?', RED)],
    'shobdojobdo': ['word', (p) => g('stroke-width="3"', grid(24, 24, 3, 3, 22, 3, (x, y, r, c) => R(x, y, 22, 22, 3, (r === 0 && c === 2) || (r === 2 && c === 0) ? N : p.f1))) + T(35, 42, 16, 'ক') + T(60, 67, 16, 'থা') + T(85, 92, 16, 'ন')],
    'probad': ['word', (p) => T(34, 80, 84, '“') + L('M57 49h40M57 67h12', sw(10)) + R(78, 58, 26, 18, 5, p.f1, sw(3) + dash)],
    'banan': ['word', (p) => chip(14, 30, 40, 46, 'ণ', p.f1, '', -5, 28) + chip(64, 30, 40, 46, 'ন', p.f2, p.t2, 5, 28) + O(34, 94, 11, p.f1, sw(3)) + L('M29 89l10 10m0-10L29 99', sw(3.5)) + O(84, 94, 11) + tick(84, 95, st(W) + sw(3.5))],
    'ek-shobde': ['word', (p) => R(18, 20, 60, 9, 4, '', ns) + R(18, 36, 78, 9, 4, '', ns) + R(18, 52, 48, 9, 4, '', ns) + L('M88 54v14m-7-7 7 8 7-8') + chip(34, 74, 54, 30, 'এক', p.f2, p.t2, -3, 19)],
    'akshorjal': ['word', (p) => L('M30 34H60V62H90V90', st(RED) + sw(9)) + g('stroke-width="3"', grid(30, 34, 3, 3, 0, 28, (x, y) => O(x, y, 9, p.f1)))],
    'elomelo': ['word', (p) => g3(chip0(14, 22, 30, 34, 'লো', p.f1, '', -18, 19) + chip0(64, 18, 30, 34, 'এ', p.f2, p.t2, 14, 20) + chip0(28, 66, 30, 34, 'মে', p.f1, '', 10, 19) + chip0(74, 62, 30, 34, 'লো', p.f1, '', -9, 19))],
    'shobdo-chhok': ['word', (p) => board(18, 18, 84, 3, p.f1, 3) + P('M24 18h50v56H46V46H18V24a6 6 0 0 1 6-6z', RED, sw(3)) + L('M46 18v28h28', st(W) + sw(2) + ' opacity=".7"') + T(32, 38, 17, 'ক', W) + T(60, 38, 17, 'ল', W) + T(60, 66, 17, 'ম', W) + T(88, 38, 17, 'প') + T(32, 66, 17, 'ত') + T(88, 66, 17, 'ন') + T(32, 94, 17, 'র') + T(60, 94, 17, 'ব') + T(88, 94, 17, 'স')],   // D507: letters in every cell and the found word filled in (a bare bent line read as a pipe puzzle)
    'char-ghor': ['word', (p) => { const f = [p.f2, N, p.f1, p.sh]; return g('stroke-width="3"', grid(22, 22, 2, 2, 35, 6, (x, y, r, c) => R(x, y, 35, 35, 6, f[r * 2 + c]))) + L('M31 34h17M31 44h10M72 34h17M72 44h10', st(W) + sw(5)) + L('M31 75h17M31 85h10M72 75h17M72 85h10', sw(5)); }],
    'pakha-shobdo': ['word', (p) => fan3(60, 96, 52, 6, p.f1, C.pink) + O(60, 96, 15) + T(60, 103, 18, 'ক', W) + [['ম', 23, 91], ['ল', 33, 75], ['ন', 50, 65], ['র', 70, 65], ['বি', 87, 75], ['তা', 97, 91]].map((d) => T(d[1], d[2], 12, d[0])).join('')],
    'banan-dour': ['word', (p) => L('M10 46h22M6 62h20M12 78h18', sw(5)) + chip(40, 36, 44, 50, 'ঙ', p.f1, '', -6, 32) + O(94, 34, 14, p.f2, sw(3)) + L('M94 34v-8m0 8 6 3', st(W) + sw(3))],
    'somarthok-jor': ['word', (p) => chip(8, 40, 42, 40, 'জল', p.f1, '', -5, 19) + chip(70, 40, 42, 40, 'নীর', p.f2, p.t2, 5, 17) + R(53, 53, 14, 5, 2, '', ns) + R(53, 63, 14, 5, 2, '', ns)],
    'kar-boshao': ['word', (p) => chip(18, 34, 46, 52, 'ক', p.f1, '', -4, 34) + R(72, 30, 30, 26, 6, 'none', sw(3) + dash) + T(87, 51, 20, 'া') + R(72, 64, 30, 26, 6, p.f2, sw(3)) + T(87, 85, 20, 'ি', p.t2)],
    'shobdo-khoj': ['word', (p) => board(18, 18, 84, 4, p.f1) + L('M28.5 28.5 91.5 91.5', st(RED) + sw(15)) + T(28.5, 34, 12, 'ন', W) + T(49.5, 55, 12, 'দী', W) + T(70.5, 76, 12, 'তী', W) + T(91.5, 97, 12, 'র', W)],
    'juktakkhor-goro': ['word', (p) => g3(chip0(8, 20, 30, 34, 'ক', p.f1, '', -5, 20) + chip0(66, 20, 30, 34, 'ষ', p.f1, '', 5, 20) + chip0(28, 64, 62, 40, 'ক্ষ', p.f2, p.t2, -2, 26)) + T(53, 46, 24, '+')],
    'biporit-jor': ['word', (p) => chip(10, 22, 46, 36, 'দিন', p.f1, '', -5, 19) + chip(64, 62, 46, 36, 'রাত', N, W, 5, 19) + L('M70 30h26v20m-8-8 8 9 8-9M50 90H24V70m-8 8 8-9 8 9', sw(4.5))],
    'chhondo-melao': ['word', (p) => chip(12, 22, 58, 32, 'খেলা', p.f1, '', -4, 19) + chip(34, 66, 58, 32, 'মেলা', p.f2, p.t2, 3, 19) + L('M98 44V20l12-3v20', sw(3.5)) + O(94, 45, 5) + O(106, 38, 5)],
    'bakyo-sajao': ['word', (p) => chip(10, 20, 44, 22, '', p.f1, '', -6) + chip(62, 26, 34, 22, '', p.f2, '', 7) + L('M60 54v12m-7-6 7 8 7-8') + g('stroke-width="3"', R(12, 78, 30, 22, 6, p.f1) + R(46, 78, 22, 22, 6, p.f2) + R(72, 78, 36, 22, 6, p.f1)) + L('M19 89h16M79 89h22', sw(3))],
    'ek-okkhor-bodol': ['word', (p) => g('stroke-width="3"', [0, 1, 2].map((c) => R(20 + c * 28, 20, 24, 30, 5, p.f1) + R(20 + c * 28, 72, 24, 30, 5, c === 1 ? p.f2 : p.f1)).join('')) + T(32, 42, 18, 'ক') + T(60, 42, 18, 'ল') + T(88, 42, 18, 'ম') + T(32, 94, 18, 'ক') + T(60, 94, 18, 'দ', p.t2) + T(88, 94, 18, 'ম') + L('M60 55v11m-6-5 6 7 6-7')],
    'banan-goyenda': ['word', (p) => g('stroke-width="3"', R(10, 24, 28, 32, 5, p.f1) + R(42, 24, 28, 32, 5, p.f1) + R(74, 24, 28, 32, 5, p.f1)) + T(24, 47, 18, 'বা') + T(56, 47, 18, 'ণা') + T(88, 47, 18, 'ন') + O(58, 44, 24, 'none', st(RED) + sw(6)) + L('M75 62 100 96', st(RED) + sw(10))],

    // ---- English
    'first-lines': ['english', (p) => P('M60 34q-22-12-44-4v56q22-8 44 4 22-12 44-4V30q-22-8-44 4z', p.f1) + L('M60 34v56', sw(3)) + T(38, 84, 46, '“', RED) + R(68, 46, 26, 5, 2, '', ns) + R(68, 58, 26, 5, 2, '', ns) + R(68, 70, 16, 5, 2, '', ns)],
    'five-tries': ['english', (p) => L('M12 47h96M12 75h96', sw(27) + ' stroke-linecap="butt"') + g('fill="none" stroke-width="22" stroke-linecap="butt" stroke-dasharray="16 3.5"', `<path d="M13 47h94" stroke="${p.f1}"/><path d="M13 75h94" stroke="${p.f2}"/>`) + R(32.5, 36, 16, 22, 0, N, ns) + R(71.5, 64, 16, 22, 0, p.f1, ns) + T(21, 81, 15, 'F') + T(40.5, 81, 15, 'I') + T(60, 81, 15, 'V') + T(99, 81, 15, 'E')],
    'letter-fan': ['english', (p) => fan3(60, 96, 52, 6, p.f1, p.f2) + O(60, 96, 15) + T(60, 102, 17, 'A', W) + [['T', 23, 91], ['R', 33, 75], ['E', 50, 65], ['L', 70, 65], ['S', 87, 75], ['N', 97, 91]].map((d) => T(d[1], d[2], 12, d[0])).join('')],
    'anagram-sprint': ['english', (p) => g3(chip0(12, 22, 28, 32, 'T', p.f1, '', -8, 20) + chip0(46, 22, 28, 32, 'E', p.f2, p.t2, 4, 20) + chip0(80, 22, 28, 32, 'A', p.f1, '', 9, 20)) + L('M30 74h60m-10-9 10 9-10 9M90 94H30m10-9-10 9 10 9', sw(5))],
    'bangla-english-match': ['english', (p) => chip(10, 24, 46, 36, 'বই', p.f1, '', -5, 22) + chip(58, 60, 52, 36, 'book', p.f2, p.t2, 4, 18) + L('M38 70q4 14 16 10M82 50q-4-14-16-10')],
    'word-ladder': ['english', (p) => L('M26 14v92M94 14v92', sw(6)) + g('stroke-width="3"', [['CAT', p.f1], ['COT', p.f1], ['DOT', p.f1], ['DOG', p.f2]].map((w, i) => R(26, 20 + i * 22, 68, 17, 4, w[1]) + T(60, 33.5 + i * 22, 13, w[0], '', ' letter-spacing="3"')).join(''))],
    'missing-vowels': ['english', (p) => g3(R(10, 62, 22, 30, 5, p.f1) + R(88, 62, 22, 30, 5, p.f1) + L('M36 62h22v30H36zM62 62h22v30H62z', dash) + O(42, 30, 14, p.f2) + O(80, 26, 14, p.f2)) + T(21, 84, 18, 'B') + T(99, 84, 18, 'K') + T(42, 37, 19, 'O') + T(80, 33, 19, 'O') + L('M45 48l1 8M76 44l-2 12', sw(3))],
    'word-chain': ['english', (p) => chip(8, 26, 60, 28, 'CAT', p.f1, '', -4, 17) + chip(50, 66, 60, 28, 'TEN', p.f1, '', 4, 17) + O(58, 60, 15, 'none', st(RED) + sw(5)) + L('M20 78q0 22 22 18M100 40q0-20-20-18', sw(3.5))],
    'odd-word-out': ['english', (p) => g('stroke-width="3"', R(15, 21, 36, 36, 6) + R(12, 18, 36, 36, 6, p.f1) + R(69, 21, 36, 36, 6) + R(66, 18, 36, 36, 6, p.f1) + R(15, 71, 36, 36, 6) + R(12, 68, 36, 36, 6, p.f1)) + T(30, 44, 24, 'a') + T(84, 44, 24, 'e') + T(30, 94, 24, 'i') + chip(70, 70, 36, 36, 'x', p.f2, p.t2, 14, 24)],
    'type-sprint': ['english', (p) => R(10, 40, 100, 54, 8, p.f1) + R(18, 48, 84, 26, 3, W, sw(2)) + R(46, 48, 14, 13, 0, p.f2, ns) + L('M32 48v26M46 48v26M60 48v26M74 48v26M88 48v26M18 61h84', sw(2)) + L('M38 84h44', sw(7)) + L('M24 14h40M36 26h50', sw(5)) + L('M95 8v24', st(RED) + sw(6) + ' stroke-linecap="butt"')],

    // ---- অঙ্কের খেলা (a navy ground: lines on the ground are paper)
    'lokkho-songkhya': ['math', (p) => O(56, 64, 40, p.f1) + O(56, 64, 26, p.f2, sw(3)) + O(56, 64, 12, N, sw(3)) + L('M56 64 98 22m0 0-2 16m2-16-16 2', st(p.s) + sw(5))],
    'chinho-boshao': ['math', (p) => chip(6, 30, 28, 36, '৩', p.f1, '', -4, 22) + R(40, 32, 24, 32, 6, 'none', st(p.s) + sw(3) + dash) + T(52, 56, 22, '×', p.t) + chip(70, 30, 28, 36, '৪', p.f1, '', 4, 22) + T(60, 102, 24, '= ১২', p.t)],
    'chobbish-banao': ['math', (p) => O(60, 60, 40, p.f1, st(p.s)) + T(60, 78, 48, '২৪') + T(18, 30, 22, '+', p.t) + T(102, 30, 22, '×', p.t) + T(18, 108, 22, '−', p.t) + T(102, 108, 22, '÷', p.t)],
    'dhara-puron': ['math', (p) => g3(chip0(6, 18, 26, 30, '২', p.f1, '', 0, 18) + chip0(32, 40, 26, 30, '৪', p.f1, '', 0, 18) + chip0(58, 62, 26, 30, '৮', p.f1, '', 0, 18) + chip0(86, 76, 28, 32, '?', p.f2, p.t2, 6, 20))],
    'songkhya-pyramid': ['math', (p) => g('stroke-width="3"', R(46, 20, 28, 24, 5, p.f2) + R(31, 48, 28, 24, 5, p.f1) + R(61, 48, 28, 24, 5, p.f1) + R(16, 76, 28, 24, 5, p.f1) + R(46, 76, 28, 24, 5, 'none', st(p.s) + dash) + R(76, 76, 28, 24, 5, p.f1)) + T(60, 39, 17, '৮') + T(45, 67, 17, '৩') + T(75, 67, 17, '৫') + T(30, 95, 17, '১') + T(60, 95, 17, '?', p.t) + T(90, 95, 17, '৩')],
    'jadu-borgo': ['math', (p) => rot(45, 60, 60, board(30, 30, 60, 3, p.f1, 3) + R(50, 50, 20, 20, 0, p.f2, sw(3))) + T(60, 65, 15, '৫') + T(60, 36.5, 13, '৯') + T(88.3, 65, 13, '৭') + T(31.7, 65, 13, '৩') + T(60, 93.5, 13, '১') + P('M104 4l3 8 8 3-8 3-3 8-3-8-8-3 8-3zM14 92l2 5 5 2-5 2-2 5-2-5-5-2 5-2z', p.f1, ns)],   // D507: the square stands on its corner with two sparks (upright it read as গুণের ছক)
    'khoper-onko': ['math', (p) => R(20, 20, 80, 80, 6, p.f1, st(p.s)) + L('M40 20v80M60 20v80M80 20v80M20 40h80M20 60h80M20 80h80', sw(1.2)) + L('M20 60h40V20M60 60v40M60 60h40M80 60V20', sw(5)) + T(31, 34, 11, '৬×') + T(71, 34, 11, '৩−') + T(31, 74, 11, '৭+')],
    'daripalla': ['math', (p) => L('M60 22v70M36 100h48M18 40l84-12', st(p.s) + sw(6)) + L('M20 40 8 66M20 40l12 26M100 28 88 54M100 28l12 26', st(p.s) + sw(2.5)) + P('M6 66a14 14 0 0 0 28 0z', p.f1, st(p.s) + sw(3)) + P('M86 54a14 14 0 0 0 28 0z', p.f2, st(p.s) + sw(3)) + O(60, 24, 6, p.f1, st(p.s) + sw(3)) + T(20, 62, 13, 'ক', p.t) + T(100, 50, 13, '৭', p.t)],
    'bhognangsho-melao': ['math', (p) => O(32, 60, 24, p.f1, st(p.s)) + P('M32 60V36A24 24 0 0 1 32 84Z', p.f2, sw(3)) + R(56, 54, 10, 4, 2, p.s, ns) + R(56, 63, 10, 4, 2, p.s, ns) + O(90, 60, 24, p.f1, st(p.s)) + P('M90 60V36A24 24 0 0 1 114 60Z', p.f2, sw(3)) + P('M90 60H114A24 24 0 0 1 90 84Z', p.f2, sw(3))],
    'dosh-melao': ['math', (p) => O(28, 34, 18, p.f1, st(p.s) + sw(3)) + T(28, 42, 24, '৩') + O(92, 34, 18, p.f1, st(p.s) + sw(3)) + T(92, 42, 24, '৭') + L('M34 54 50 70M86 54 70 70', st(p.s) + sw(4)) + chip(34, 68, 52, 40, '১০', p.f2, p.t2, -3, 30)],
    'taka-gono': ['math', (p) => rot(-6, 50, 44, R(10, 26, 80, 40, 6, p.f1, st(p.s) + sw(3)) + O(50, 46, 11, 'none', sw(3)) + R(18, 33, 8, 5, 1, '', ns) + R(74, 54, 8, 5, 1, '', ns)) + g(`stroke="${p.s}" stroke-width="3"`, [0, 1, 2].map((i) => `<ellipse cx="84" cy="${100 - i * 9}" rx="22" ry="8" fill="${i === 2 ? p.f2 : p.f1}"/>`).join('') + `<ellipse cx="34" cy="98" rx="18" ry="7" fill="${p.f2}"/>`)],
    'dhape-dhape': ['math', (p) => P('M12 104V80H40V58H68V36H96V104Z', p.f1, sw(3.5)) + L('M40 80V104M68 58V104', sw(3)) + T(26, 98, 16, '১') + T(54, 87, 16, '২') + T(82, 76, 16, '৩') + O(100, 18, 11, p.f2, sw(3)) + T(100, 23, 14, '৯') + L('M20 66l10-10M48 44l10-10', st(p.f2) + sw(4))],   // D507: steps going up to the last number (the zigzag of joined dots read as এক টানে)
    'guner-chhok': ['math', (p) => board(18, 18, 84, 3, p.f1, 3) + P('M24 18h78v28H46v56H18V24a6 6 0 0 1 6-6z', p.f2, sw(3)) + L('M46 18v28H18M74 18v28M18 74h28', sw(3)) + T(32, 39, 22, '×') + T(60, 38, 16, '৩') + T(88, 38, 16, '৪') + T(32, 66, 16, '২') + T(32, 94, 16, '৩') + T(60, 66, 16, '৬') + T(88, 94, 16, '?', RED)],
    'ghori-melao': ['math', (p) => O(60, 62, 40, p.f1, st(p.s) + sw(5)) + [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11].map((k) => { const a = k * Math.PI / 6; return O(60 + 31 * Math.sin(a), 62 - 31 * Math.cos(a), k % 3 ? 1.8 : 3.2, '', ns); }).join('') + L('M60 62V38M60 62l18 10', sw(6)) + O(60, 62, 5, p.f2, sw(3))],

    // ---- বুদ্ধির খেলা
    'prodip-jalo': ['logic', (p) => P('M60 14q16 20 0 38-16-18 0-38z', RED) + O(60, 40, 5, C.paper, ns) + P('M14 62h92q-6 34-46 34T14 62z', p.f1) + L('M14 62q46 16 92 0', sw(3)) + R(40, 96, 40, 9, 4, '', ns)],
    'chhoto-sudoku': ['logic', (p) => R(18, 18, 84, 84, 6, p.f1) + R(62.5, 83.5, 16, 16, 2, p.f2, ns) + L('M39 18v84M81 18v84M18 39h84M18 81h84', sw(1.4)) + L('M60 18v84M18 60h84', sw(4.5)) + T(28.5, 34, 14, '১') + T(70.5, 34, 14, '৩') + T(49.5, 55, 14, '৪') + T(91.5, 76, 14, '২') + T(70.5, 97, 14, '?')],
    'gupto-songket': ['logic', (p) => g('stroke-width="3"', [0, 1, 2, 3].map((k) => O(24 + k * 24, 36, 10, [p.f2, N, p.f1, RED][k])).join('')) + R(22, 58, 76, 44, 8, p.f1) + O(60, 76, 7) + L('M60 78v12', sw(6))],
    'sorao': ['logic', (p) => R(14, 14, 92, 92, 8) + g3(grid(18, 18, 3, 3, 26, 3, (x, y, r, c) => (r === 2 && c === 2) ? '' : (r === 1 && c === 2) ? R(x, y + 12, 26, 26, 5, p.f2) : R(x, y, 26, 26, 5, p.f1))) + T(31, 37.5, 15, '১') + T(60, 37.5, 15, '২') + T(89, 37.5, 15, '৩') + L('M89 76v14m-6-6 6 7 6-7', st(W) + sw(3))],
    'chhobi-chhok': ['logic', (p) => R(14, 14, 92, 92, 8, p.f1) + g('fill="none" stroke-width="14" stroke-linecap="butt" stroke-dasharray="14 1.5"', `<path d="M22 29h76M22 44.5h76M22 60h76M22 75.5h76M22 91h76" stroke="${C.tint}"/><path d="M37.5 29h14m17 0h14M22 44.5h76M22 60h76M37.5 75.5h45M53 91h14" stroke="${RED}"/>`)],
    'ek-tane': ['logic', (p) => L('M26 30H94V60H26V90H94', sw(9)) + L('M26 30H94V60H26V90H94', st(p.f1)) + g('stroke-width="3"', [[26, 30], [60, 30], [94, 30], [94, 60], [60, 60], [26, 60], [26, 90], [60, 90]].map((d) => O(d[0], d[1], 7, p.f1)).join('') + O(94, 90, 10, RED))],
    'setu-bandho': ['logic', (p) => L('M32 26H88M32 34H88M30 32V90M88 32V88M30 92H88', sw(3)) + g('stroke-width="3"', O(30, 30, 15, p.f1) + O(90, 30, 15, p.f2) + O(30, 90, 15, p.f2) + O(90, 90, 15, p.f1)) + T(30, 37, 18, '৩') + T(90, 37, 18, '৩') + T(30, 97, 18, '২') + T(90, 97, 18, '২')],
    'joler-nol': ['logic', (p) => L('M10 34H46a14 14 0 0 1 14 14V72a14 14 0 0 0 14 14h20', sw(22)) + L('M10 34H46a14 14 0 0 1 14 14V72a14 14 0 0 0 14 14h20', st(p.f1) + sw(13)) + L('M10 34H46a14 14 0 0 1 14 14v10', st(C.skyD) + sw(13)) + P('M96 18q10 13 10 19a10 10 0 0 1-20 0q0-6 10-19z', p.f1, sw(3)) + R(92, 72, 12, 28, 3, p.f2, sw(3))],
    'rong-dhalo': ['logic', (p) => R(14, 36, 88, 66, 6, p.f1) + P('M14 42a6 6 0 0 1 6-6h60v22H58v22H36v22H20a6 6 0 0 1-6-6z', RED, sw(3)) + R(58, 80, 22, 22, 0, p.f2, sw(3)) + L('M36 36v66M58 36v66M80 36v66M14 58h88M14 80h88', sw(2.5)) + P('M84 4l22 16-12 14-22-16z', p.f1, sw(3)) + P('M100 34q8 10 8 15a8 8 0 0 1-16 0q0-5 8-15z', RED, sw(3))],
    'bol-sajao': ['logic', (p) => g('stroke-width="3"', [0, 1, 2].map((i) => P(`M${18 + i * 32} 18v70a10 10 0 0 0 20 0V18`, p.f1) + [0, 1, 2].map((k) => (i === 2 && k === 2) ? '' : O(28 + i * 32, 86 - k * 20, 8.5, [[RED, RED, N], [N, p.f2, p.f2], [p.f2, N]][i][k])).join('')).join('')) + L('M12 18h32M44 18h32M76 18h32', sw(4))],
    'rani-boshao': ['logic', (p) => R(14, 14, 92, 92, 8, p.f1, ns) + checker(14, 14, 92, 4, p.sh, ' opacity=".7"') + R(14, 14, 92, 92, 8, 'none') + P('M34 82h52l6-38-18 16-14-26-14 26-18-16z', RED, sw(3)) + R(32, 82, 56, 10, 3, '', ns) + O(60, 30, 5, RED, sw(2.5))],
    'phul-khojo': ['logic', (p) => board(16, 16, 88, 3, p.f1, 3) + R(45.3, 45.3, 29.3, 29.3, 0, p.f2, sw(3)) + T(30, 38, 18, '১') + T(90, 38, 18, '২') + T(30, 67, 18, '১') + T(90, 97, 18, '১') + T(60, 97, 18, '২') + O(60, 60, 8, 'none', st(RED) + sw(11) + ' stroke-dasharray="0 10.05"') + O(60, 60, 4.5, W, sw(2))],
    'tin-khunti': ['logic', (p) => L('M24 26v70M60 26v70M96 26v70', sw(6)) + R(8, 94, 104, 10, 4, '', ns) + g('stroke-width="3"', R(8, 80, 32, 14, 6, RED) + R(12, 66, 24, 14, 6, p.f1) + R(15, 52, 18, 14, 6, p.f2) + R(46, 80, 28, 14, 6, p.f2) + R(86, 80, 20, 14, 6, p.f1))],
    'golokdhadha': ['logic', (p) => R(14, 14, 92, 92, 8, p.f1) + L('M14 37h46M83 14v46M37 60h46M37 60v23M60 83h46M60 83v23', sw(5)) + L('M26 26v60h22', st(RED) + sw(4) + ' stroke-dasharray="1 8"') + O(26, 26, 6, RED, ns) + R(88, 90, 12, 16, 2, p.f2, sw(3))],
    'mil-khojo': ['logic', (p) => g('stroke-width="3"', R(8, 24, 48, 64, 6, p.f1) + R(64, 24, 48, 64, 6, p.f1) + O(22, 42, 8, p.f2) + O(78, 42, 8, p.f2) + P('M30 78l10-18 10 18z', N) + R(88, 62, 16, 16, 2, N)) + O(96, 70, 17, 'none', st(RED) + sw(4))],
    'ronger-dhara': ['logic', (p) => g('stroke-width="3"', O(22, 44, 13, RED) + P('M48 57l14-26 14 26z', p.f1) + O(100, 44, 13, RED) + P('M8 100l14-26 14 26z', p.f1) + O(62, 87, 13, RED)) + chip(84, 70, 30, 34, '?', p.f2, '', 6, 22)],

    // ---- স্মৃতি
    'ek-theke-pochish': ['memory', (p) => [[26, 30, '১', p.f1, 15], [70, 24, '৭', p.f1, 12], [98, 52, '৩', p.f2, 13], [46, 64, '২', p.f1, 17], [84, 90, '৫', p.f1, 14], [26, 94, '৪', p.f1, 13]].map((d) => O(d[0], d[1], d[4], d[3], sw(3)) + T(d[0], d[1] + d[4] * 0.42, n(d[4] * 1.15), d[2], d[3] === N ? W : '')).join('')],
    'jora-melao': ['memory', (p) => rot(-8, 36, 60, R(15, 31, 44, 60, 8) + R(12, 28, 44, 60, 8, p.f1, sw(3)) + star(34, 60, RED, sw(2))) + rot(8, 84, 60, R(67, 31, 44, 60, 8) + R(64, 28, 44, 60, 8, p.f1, sw(3)) + star(86, 60, RED, sw(2)))],
    'sur-mone-rakho': ['memory', (p) => g('stroke-width="3"', P('M56 56V20A36 36 0 0 0 20 56z', RED) + P('M64 56V20a36 36 0 0 1 36 36z', p.f1) + P('M56 64v36A36 36 0 0 1 20 64z', N) + P('M64 64v36a36 36 0 0 0 36-36z', C.peach)) + L('M100 96V78l12-3v18', sw(3)) + O(96, 97, 4.5) + O(108, 94, 4.5)],
    'rong-na-naam': ['memory', (p) => chip(14, 34, 92, 54, 'নীল', p.f1, RED, -4, 40)],
    'ki-bodlalo': ['memory', (p) => P('M14 34q46-40 92 0-46 40-92 0z', p.f1) + O(60, 34, 12, N, ns) + O(64, 30, 4, W, ns) + g('stroke-width="3"', O(26, 90, 13, p.f1) + R(47, 77, 26, 26, 5, p.f1) + P('M82 103l14-26 14 26z', RED, dash))],
    'poth-mone-rakho': ['memory', (p) => board(16, 16, 88, 3, p.f1, 3) + L('M30 90V60H90V30', st(p.f2) + sw(26) + ' stroke-linecap="square"') + L('M30 90V60H90V30', st(W) + sw(3) + ' stroke-dasharray="1 9"') + O(90, 30, 7, RED, st(W) + sw(3))],

    // ---- কুইজ
    'quiz': ['quiz', (p) => R(27, 19, 62, 82, 6) + R(22, 14, 62, 82, 6, p.f1, sw(3)) + R(22, 14, 62, 20, 6, RED, sw(3)) + T(53, 80, 44, 'Q') + O(92, 88, 14) + tick(92, 89, st(W) + sw(4))],
    'age-pore': ['quiz', (p) => R(14, 57, 92, 6, 3, '', ns) + g('stroke-width="3"', O(26, 60, 10, p.f1) + O(60, 60, 10, RED) + O(94, 60, 10, p.f1)) + L('M14 30h34m-9-8 9 8-9 8M106 90H72m9-8-9 8 9 8', sw(5))],
    'beshi-na-kom': ['quiz', (p) => L('M36 96V34M18 52 36 30 54 52', sw(9)) + L('M84 24V86M66 68 84 90 102 68', st(RED) + sw(9))],

    // ---- ঝটপট (a red ground)
    'aam-kuro': ['reflex', (p) => P('M62 8q24 3 24 28 0 24-24 25-18 0-27-14-8-15 4-28 9-10 23-11z', p.f2, sw(3.5)) + L('M61 8q-1-5 3-8', sw(4)) + P('M22 78h76l-8 30H30z', p.f1) + L('M22 78h76M42 80l4 26M60 80v26M78 80l-4 26', sw(2.5)) + L('M36 30v10M92 44v10', st(W) + sw(3))],
    'ghuri-orao': ['reflex', (p) => P('M60 8 94 48 60 88 26 48Z', p.f1) + P('M60 8 94 48H60Z', p.f2, sw(3)) + P('M26 48H60V88Z', p.f2, sw(3)) + L('M60 88q-12 8 0 14t-2 12', st(W) + sw(3.5)) + P('M50 98l-8-4v8zM68 106l8-4v8z', W, ns)],
    'saper-khabar': ['reflex', (p) => L('M24 92H76a16 16 0 0 0 0-32H44a16 16 0 0 1 0-32H86', sw(20)) + L('M24 92H76a16 16 0 0 0 0-32H44a16 16 0 0 1 0-32H86', st(p.f1) + sw(12)) + O(88, 28, 11, p.f1) + O(91, 25, 2.5, '', ns) + O(104, 88, 7, p.f2, sw(3))],
    'it-sajao': ['reflex', (p) => g('stroke-width="3"', grid(12, 14, 2, 3, 30, 3, (x, y, r, c) => (r === 1 && c === 1) ? '' : R(x, y, 30, 16, 4, (r + c) % 2 ? p.f2 : p.f1)) + R(34, 98, 46, 10, 5, W) + O(66, 70, 8, W)) + L('M60 46l-3 6 6 0-3 6M72 82l8 10', st(W) + sw(2.5))],
    'okkhor-brishti': ['reflex', (p) => L('M26 10v16M60 6v14M94 12v16M44 58v12M80 48v12', st(W)) + chip(12, 32, 30, 32, 'অ', p.f1, '', -8, 20) + chip(46, 62, 30, 32, 'ক', p.f2, '', 6, 20) + chip(80, 70, 30, 32, 'ম', p.f1, '', -4, 20)],
    'belun-phatao': ['reflex', (p) => g('stroke-width="3"', `<ellipse cx="34" cy="44" rx="20" ry="25" fill="${p.f1}"/><ellipse cx="74" cy="60" rx="18" ry="22" fill="${p.f2}"/>` + P('M30 69h8l-4 7zM70 82h8l-4 7z', N)) + L('M34 76q-6 12 2 28M74 89q6 8 0 18', st(W) + sw(2.5)) + L('M98 14v12M86 20l6 8M110 20l-6 8M84 36h9M112 36h-9', st(W))],
    'laphao': ['reflex', (p) => L('M8 100h104', st(W) + sw(5)) + R(64, 70, 16, 30, 3, p.f2, sw(3)) + L('M18 92q30-76 68-26', st(W) + sw(3.5) + ' stroke-dasharray="2 8"') + O(52, 34, 14, p.f1) + O(57, 31, 2.5, '', ns) + L('M12 60h14M8 72h10', st(W))],
    'dhaker-taal': ['reflex', (p) => rot(-14, 58, 66, P('M26 48v38a32 12 0 0 0 64 0V48', p.f2) + `<ellipse cx="58" cy="48" rx="32" ry="12" fill="${p.f1}"/>` + L('M26 60l16 34 16-30 16 30 16-34', sw(2.5))) + L('M92 12 70 44M112 30 82 52', st(W) + sw(5))],
    'thik-somoye': ['reflex', (p) => O(60, 62, 44, p.f1) + P('M60 62 78.500000 22.500000A44 44 0 0 1 100 44Z'.replace(/\.500000/g, '.5'), p.f2, sw(3)) + L('M60 62 86 36', st(RED) + sw(6)) + O(60, 62, 7) + L('M60 22v8M20 62h8M100 62h-8M60 102v-8', sw(3))],
    'nouka-bao': ['reflex', (p) => L('M8 102q9-8 18 0t18 0 18 0 18 0 18 0 14-3', st(W) + sw(3.5)) + P('M14 70h92q-8 22-46 22T14 70z', p.f2) + L('M56 70V12') + P('M62 16q30 18 34 44H62z', p.f1, sw(3)) + P('M50 26 26 60h24z', W, sw(3))],

    // ---- ছোটদের
    'borno-cheno': ['kids', (p) => O(60, 60, 44, p.f1, sw(5)) + T(60, 84, 66, 'ক') + O(98, 24, 9, RED, sw(3))],
    'chhobi-shobdo': ['kids', (p) => P('M14 46q26-30 56 0l18-16v32L70 46q-30 30-56 0z', p.f2) + O(32, 42, 4, '', ns) + chip(32, 74, 58, 30, 'মাছ', p.f1, '', -3, 19)],
    'gunte-shikhi': ['kids', (p) => g('stroke-width="3"', O(26, 34, 12, p.f2) + O(56, 30, 12, p.f2) + O(40, 62, 12, p.f2)) + chip(62, 54, 46, 50, '৩', p.f1, '', 5, 34)],
    'ki-diye-shuru': ['kids', (p) => chip(12, 26, 48, 54, 'ক', p.f1, '', -6, 36) + P('M66 62h30a10 10 0 0 0 10-10V30a10 10 0 0 0-10-10H78a10 10 0 0 0-10 10v38z', p.f2, sw(3)) + T(87, 52, 26, '?') + L('M40 98h50', sw(5))],
    'rong-cheno': ['kids', (p) => P('M60 16c28 0 48 18 48 40 0 16-14 18-24 16-8-2-12 4-8 10 6 10-4 22-18 22-26 0-46-20-46-44s20-44 48-44z', p.f1) + g('stroke-width="3"', O(40, 44, 9, RED) + O(66, 36, 9, C.sky) + O(88, 50, 9, C.peach) + O(34, 70, 9, N)) + L('M70 112 104 80', sw(7)) + L('M70 112 104 80', st(p.f2) + sw(3))],
    'akar-melao': ['kids', (p) => g('stroke-width="3"', O(30, 34, 16, RED) + P('M74 50l16-30 16 30z', p.f1) + R(14, 68, 30, 30, 5, 'none', dash) + O(60, 84, 16, 'none', dash) + R(78, 68, 30, 30, 5, p.f2)) + L('M30 54v8', sw(3))],
    'chhaya-melao': ['kids', (p) => P('M48 104V68L30 50l30-28 30 28-18 18v36z', N, ns + ' opacity=".35" transform="translate(16 4)"') + P('M40 100V62H26l32-34 32 34H76v38z', p.f1) + R(52, 76, 14, 24, 2, p.f2, sw(3))],
    'bindu-joro': ['kids', (p) => L('M60 16 72 46H104L78 66', sw(4)) + L('M78 66 88 98 60 78 32 98 42 66 16 46H48L60 16', sw(3) + ' stroke-dasharray="1 7"') + g('stroke-width="2.5"', [[60, 16], [72, 46], [104, 46], [78, 66], [88, 98], [60, 78], [32, 98], [42, 66], [16, 46], [48, 46]].map((d, i) => O(d[0], d[1], 5, i < 4 ? RED : p.f1)).join(''))],

    // ---- দু'জনে (a ground split in two)
    'lorai': ['duo', (p) => chip(10, 34, 44, 52, '১০', p.f1, '', -8, 26) + chip(66, 34, 44, 52, '?', RED, W, 8, 30) + O(60, 60, 13, '', ns) + T(60, 65, 12, 'VS', W)],
    'katakuti': ['duo', (p) => L('M46 18v84M74 18v84M18 46h84M18 74h84', sw(5)) + L('M24 24l14 14m0-14L24 38M80 80l16 16m0-16L80 96', st(RED) + sw(6)) + O(60, 60, 9, 'none', sw(5)) + O(88, 32, 9, 'none', sw(5))],
    'ghor-dokhol': ['duo', (p) => R(30, 30, 30, 30, 0, RED, ns) + L('M30 30h60M30 30v60M60 30v30M30 60h30', sw(5)) + g('stroke-width="3"', grid(30, 30, 3, 3, 0, 30, (x, y) => O(x, y, 6.5, p.f1)))],
    'ke-age': ['duo', (p) => L('M14 96H86', sw(5) + ' stroke-dasharray="1 12"') + L('M96 100V30', sw(5)) + P('M96 30h20l-6 9 6 9H96z', RED, sw(3)) + O(34, 80, 11, p.f1, sw(3)) + O(62, 80, 11, N, st(W) + sw(3)) + chip(14, 20, 44, 32, '+৩', p.f1, '', -6, 20)],
    'char-sari': ['duo', (p) => R(14, 22, 92, 80, 10, p.f1) + g('stroke-width="2"', grid(29, 37, 4, 4, 0, 16.6, (x, y, r, c) => O(x + c * 4, y, 7, (r === 3 - c) ? RED : (r === 3 && c > 0) || (r === 2 && c > 1) ? N : C.tint)))],
    'sholo-guti': ['duo', (p) => R(20, 20, 80, 80, 4, p.f1) + L('M20 20l80 80M100 20 20 100M60 20v80M20 60h80', sw(2.5)) + g('stroke-width="2.5"', [[20, 20], [60, 20], [100, 20], [40, 40]].map((d) => O(d[0], d[1], 8, RED)).join('') + [[20, 100], [60, 100], [100, 100], [80, 80]].map((d) => O(d[0], d[1], 8, N, st(W))).join(''))],
    'guti-katakati': ['duo', (p) => R(16, 16, 88, 88, 6, p.f1, ns) + checker(16, 16, 88, 4, N, ' opacity=".8"') + R(16, 16, 88, 88, 6, 'none') + g('stroke-width="2.5"', O(49, 71, 8, RED, st(W)) + O(71, 49, 8, p.f1) + O(27, 93, 8, RED, st(W))) + L('M52 60q14-34 36-26m-9-4 9 4-5 8', st(RED) + sw(3.5))],
    'ulte-dokhol': ['duo', (p) => O(36, 66, 24) + O(84, 66, 24, p.f1) + L('M40 30q22-16 42 0m-2-12 2 12-12 2', sw(4.5)) + O(36, 66, 9, 'none', st(W) + sw(2))],
    'pashar-dour': ['duo', (p) => rot(-10, 44, 52, R(19, 27, 56, 56, 12) + R(14, 22, 56, 56, 12, p.f1) + [[28, 36], [56, 36], [42, 50], [28, 64], [56, 64]].map((d) => O(d[0], d[1], 5, '', ns)).join('')) + g('stroke-width="3"', [0, 1, 2, 3].map((i) => O(22 + i * 22, 102, 7, i === 3 ? RED : p.f1)).join('')) + P('M98 92V52l16 8-16 8', RED, sw(3))],
    // ভেলাডুবি (D501): a pond of rafts, the middle one gone under, one about to go, a piece of each side
    'bhela-dubi': ['duo', (p) => g('stroke-width="3"', grid(14, 14, 3, 3, 26, 7, (x, y, r, c) => (r === 1 && c === 1) ? L(`M${x + 3} ${y + 10}q5-5 10 0t10 0M${x + 3} ${y + 20}q5-5 10 0t10 0`, st(W)) : R(x, y, 26, 26, 6, (r === 2 && c === 0) ? C.peach : p.f1, (r === 0 && c === 2) ? dash : ''))) + g('stroke-width="2.5"', O(27, 27, 8, RED, st(W)) + O(93, 93, 8, N, st(W)))],
};

// ---- the pattern under a drawing, varied so neighbours on a shelf differ (180 wide)
const pattern = (p, k) => {
    switch (k % 5) {
        case 0: return L('M118 7h60M129 18h50M140 29h40M151 40h30M162 51h20', st(p.sh) + sw(5) + ' stroke-linecap="round" stroke-dasharray="0 11"');   // halftone dots in a corner
        case 1: { let d = ''; for (let i = 0; i < 9; i += 2) { const q = (j) => `${n(90 + 112 * Math.cos(Math.PI + Math.PI * j / 9))} ${n(126 + 112 * Math.sin(Math.PI + Math.PI * j / 9))}`; d += `M90 126L${q(i)}L${q(i + 1)}Z`; } return P(d, p.sh, ' opacity=".5"'); }   // fan rays
        case 2: return P('M-10 96 96-10h24L-10 120zM90 130 190 30v16l-84 84z', p.sh, ' opacity=".5"');
        case 3: return L('M0 21h180M0 41h180M0 61h180M0 81h180M0 101h180', st(p.sh) + sw(2) + ' opacity=".55"');
        default: return O(166, 112, 46, 'none', st(p.sh) + sw(14) + ' opacity=".5"');
    }
};
const TILT = [-3, 2, 0, -2, 3, -1.5, 1.5];

// a game held back for a release keeps its drawing here and its turn in the order (so its neighbours' patterns and
// tilts do not change), but no file is written for it: a picture exists only for a game that has a page
const HELD = ['odd-word-out'];

const build = () => {
    const seen = {}, out = {};
    let k = 0;
    for (const [slug, [shelf, draw]] of Object.entries(I)) {
        const base = G[shelf], idx = seen[shelf] = (seen[shelf] ?? -1) + 1;
        const bg = idx % 3 === 1 && !base.split ? base.bgB : base.bg;
        const dark = [C.navy, C.night, C.red, C.redD].includes(bg);
        const p = { ...base, bg, s: [C.navy, C.night].includes(bg) ? C.paper : N, t: dark ? W : N };
        const ground = base.split ? `<path d="M0 0h180v120H0z" fill="${C.sky}"/><path d="M180 0v120H0z" fill="${C.pink}"/>` : `<path d="M0 0h180v120H0z" fill="${bg}"/>${pattern(p, idx)}`;
        const tilt = TILT[k++ % TILT.length];
        const drawn = draw(p), FONT = drawn.includes('<text') ? ' font-family="Anek Bangla,sans-serif" font-weight="800" text-anchor="middle"' : '';
        const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 180 120"><g id="t"${FONT}>${ground}`
            + `<g transform="translate(30)${tilt ? ` rotate(${tilt} 60 60)` : ''}" fill="${N}" stroke="${N}" stroke-width="4" stroke-linejoin="round" stroke-linecap="round">${drawn}</g></g></svg>`;
        if (!HELD.includes(slug)) out[slug] = { svg, bg: base.split ? C.sky : bg };
    }
    return out;
};

const tiles = build();
const dir = 'public/images/arcade/tiles';
mkdirSync(dir, { recursive: true });
mkdirSync('resources/arcade', { recursive: true });
for (const f of readdirSync(dir)) if (f.endsWith('.svg') && !tiles[f.slice(0, -4)]) unlinkSync(`${dir}/${f}`);
const hash = createHash('md5');
let big = 0;
for (const [slug, t] of Object.entries(tiles)) { writeFileSync(`${dir}/${slug}.svg`, t.svg + '\n'); hash.update(slug + t.svg); big = Math.max(big, t.svg.length); }
const v = hash.digest('hex').slice(0, 8);
writeFileSync('resources/arcade/tiles.php', `<?php\n\n// Written by scripts/arcade-tiles.mjs: do not edit by hand. The version (for the pictures' addresses) and each\n// picture's ground colour (shown while the picture loads).\nreturn ['v' => '${v}', 'ground' => [\n${Object.entries(tiles).map(([s, t]) => `    '${s}' => '${t.bg}',`).join('\n')}\n]];\n`);
if (process.argv.includes('--sheet')) {
    const size = process.argv[process.argv.indexOf('--sheet') + 1] || '120';
    console.log(`<!doctype html><meta charset="utf-8"><style>@font-face{font-family:"Anek Bangla";font-weight:100 900;src:url(file://${process.cwd()}/public/fonts/anek-bangla-bengali.woff2)}body{margin:8px;font:11px sans-serif;display:flex;flex-wrap:wrap;gap:8px;background:#FFFBF4}figure{margin:0;width:${Math.max(64, +size)}px}svg{display:block;width:${size}px;height:${size}px;border:2px solid #13212C;border-radius:${Math.round(size * 0.18)}px}</style>`
        + Object.entries(tiles).map(([s, t]) => `<figure>${t.svg.replace('viewBox="0 0 180 120"', 'viewBox="0 0 180 120" preserveAspectRatio="xMidYMid slice"')}<figcaption>${s} ${t.svg.length}</figcaption></figure>`).join(''));
} else console.error(`${Object.keys(tiles).length} tiles, version ${v}, largest ${big} bytes`);
