// The print-and-play pages (App\Support\KidsPlay): the drawing. Rules in ./kids-play.js (checked by
// tests/js/kids-play.check.mjs), the page's controls in ./learn-page.js, the printed look in resources/css/tools/learn.css
// (.kp-*) and packs.css (the sheet's frame). Every sheet is built in millimetres, black on white: dashed lines are cut,
// dotted lines are folded. A builder gets the page's settings and a seed and returns
// { pages: [[what it is, a function that draws it], ...], info, orient }.
import { FONT, INK, el, svg, mm, r2 } from './pack-sheets.js';
import { SIZE } from './learn-size.js';
import { handAngles, shapeById, shapePath } from './learn-math.js';
import { dotsAlong } from './name-tracing.js';
import { tenFrame } from './trace.js';
import { rng, makeRollMat, ROLL_COLS, MINI_PANELS, MINI_CUT, miniFolds, miniPages, MINI_BOOKS, makeClipCards, CLIP_KINDS, dotPage, glyphStrokes, DOT_SHAPES, outline,
    REPORTS, makeSpy, SPY_SETS, SPY_GRID, TELLER_FLAPS, TELLER_TOPICS, makeTeller, tellerLayout, tellerLines, colorKey,
    boardPath, boardSpaces, CARD_TOPICS, makeCards, DIE_NET, PIPS } from './kids-play.js';

const GRAY = '#4D5A63';
const KEYINK = '#3b4750';
const SOFT = '#9aa3a9';
const SHADE = '#d3d8db';
const CUT = '2.2 1.6';    // a line to cut along
const FOLD = '0.2 1.5';   // a line to fold along (round dots)
const clamp = (n, lo, hi) => Math.min(hi, Math.max(lo, Math.round(+n) || lo));
const cap = (s) => s.charAt(0).toUpperCase() + s.slice(1);
const plural = (n, one, many = one + 's') => `${n} ${n === 1 ? one : many}`;

/** A sheet's frame, upright or sideways: what it is, its title, a name line, the line that says what to do, and the room left (mm). */
function sheet(paper, orient, kick, title, { name = false, say = null } = {}) {
    const [W, H] = SIZE[paper][orient];
    const p = el('div', 'pkp-page lnp-page');
    p.style.width = mm(W);
    p.style.height = mm(H);
    const head = el('header', 'pkp-head');
    const left = el('div', 'pkp-head-l');
    left.append(el('span', 'pkp-kick', kick), el('div', 'pkp-title', title));
    head.append(left);
    p.append(head);
    if (name) {
        const line = el('div', 'pkp-name');
        line.append(el('span', '', 'Name'), el('span', '', 'Date'));
        p.append(line);
    }
    if (say) p.append(el('p', 'pkp-say', say));
    const body = el('div', 'pkp-body');
    p.append(body, el('footer', 'pkp-credit', 'hatpakha.com'));
    return { p, body, W, H, room: H - 18 - (name ? 10 : 0) - (say ? 9 : 0) - 8 };
}
const canvas = (w, h) => svg('svg', { viewBox: `0 0 ${r2(w)} ${r2(h)}`, width: mm(r2(w)), height: mm(r2(h)), class: 'lnp-svg' });

// ---------- small drawing helpers (all in mm) ----------
const text = (s, x, y, t, { size = 6, weight = 600, anchor = 'middle', fill = INK, mid = true, spacing = null } = {}) => {
    const a = { x: r2(x), y: r2(y), 'font-size': size, 'font-weight': weight, 'text-anchor': anchor, 'font-family': FONT, fill };
    if (mid) a.dy = '0.35em';
    if (spacing) a['letter-spacing'] = spacing;
    const e = svg('text', a, String(t));
    s.append(e);
    return e;
};
const line = (s, x1, y1, x2, y2, { w = 0.35, stroke = INK, dash = null, cap: lc = 'butt' } = {}) => {
    const a = { x1: r2(x1), y1: r2(y1), x2: r2(x2), y2: r2(y2), stroke, 'stroke-width': w, 'stroke-linecap': lc };
    if (dash) a['stroke-dasharray'] = dash;
    s.append(svg('line', a));
};
const foldLine = (s, x1, y1, x2, y2) => line(s, x1, y1, x2, y2, { w: 0.5, stroke: GRAY, dash: FOLD, cap: 'round' });
const cutLine = (s, x1, y1, x2, y2) => line(s, x1, y1, x2, y2, { w: 0.4, dash: CUT });
const rect = (s, x, y, w, h, { sw = 0.4, fill = 'none', rx = 0, stroke = INK, dash = null } = {}) => {
    const a = { x: r2(x), y: r2(y), width: r2(w), height: r2(h), fill, stroke, 'stroke-width': sw, rx };
    if (dash) a['stroke-dasharray'] = dash;
    s.append(svg('rect', a));
};
const circle = (s, cx, cy, r, { sw = 0.4, fill = 'none', stroke = INK } = {}) => s.append(svg('circle', { cx: r2(cx), cy: r2(cy), r: r2(r), fill, stroke, 'stroke-width': sw }));
const pathAt = (s, d, { sw = 0.45, fill = 'none', stroke = INK, cap: lc = 'round' } = {}) => s.append(svg('path', { d, fill, stroke, 'stroke-width': sw, 'stroke-linejoin': 'round', 'stroke-linecap': lc }));
const poly = (s, pts, o = {}) => pathAt(s, 'M' + pts.map((p) => `${r2(p[0])} ${r2(p[1])}`).join('L') + 'Z', o);
/** a shape given as path data in a 100 x 100 box, drawn `size` mm across with its middle at cx, cy, turned by `turn` degrees */
const mark = (s, d, cx, cy, size, { sw = 0.45, fill = '#fff', turn = 0 } = {}) => {
    s.append(svg('path', { d, transform: `translate(${r2(cx)} ${r2(cy)}) rotate(${turn}) scale(${r2(size / 100)}) translate(-50 -50)`, fill, stroke: INK,
        'stroke-width': r2(sw * 100 / size), 'stroke-linejoin': 'round', 'stroke-linecap': 'round' }));
};
const group = (s, transform) => { const g = svg('g', { transform }); s.append(g); return g; };
/** words broken into lines of at most `max` letters */
const wrap = (words, max) => {
    const lines = [];
    for (const w of String(words).split(/\s+/).filter(Boolean)) {
        if (lines.length && (lines.at(-1) + ' ' + w).length <= max) lines[lines.length - 1] += ' ' + w;
        else lines.push(w);
    }
    return lines;
};
/** the path of a named shape: one of the packs' thirteen (cfg.shapes) or a plain one ("plain:circle") */
const shapeOf = (cfg, name) => (name.startsWith('plain:') ? shapePath(shapeById(name.slice(6))) : cfg.shapes?.[name] ?? shapePath(shapeById(name) ?? shapeById('circle')));
const shapeWord = (name) => name.replace('plain:', '');
const pips = (s, x, y, a, n, { r = a * 0.085 } = {}) => { for (const [px, py] of PIPS[n]) circle(s, x + px * a, y + py * a, r, { fill: INK, sw: 0 }); };
const dieFace = (s, x, y, a, n) => { rect(s, x, y, a, a, { rx: a * 0.16, sw: 0.5, fill: '#fff' }); if (n) pips(s, x, y, a, n); };

// ---------- 1. roll and cover ----------
const ROLL_SHAPES = ['apple', 'pumpkin', 'snowflake', 'heart', 'egg', 'shamrock', 'star', 'leaf', 'sun', 'flower'];
function roll(st, ctx) {
    const dice = st.dice === 'two' ? 'two' : 'one';
    const color = st.game === 'color';
    const shape = ROLL_SHAPES.includes(st.shape) ? st.shape : 'apple';
    const things = shape === 'leaf' ? 'leaves' : shape + (shape.endsWith('s') ? 'es' : 's');
    const title = color ? 'Roll and Color' : 'Roll and Cover';
    const say = dice === 'two'
        ? `Roll two dice and add them. ${color ? 'Color' : 'Cover'} one ${shape} with that number.`
        : `Roll the die. ${color ? 'Color' : 'Cover'} one ${shape} with that number.`;
    const make = () => {
        const f = sheet(ctx.paper, 'portrait', dice === 'two' ? 'Dice game: two dice' : 'Dice game: one die', title, { say });
        const s = canvas(f.W, f.room);
        f.body.append(s);
        const strip = 22;
        if (dice === 'one') {
            // the six faces with their numbers, for a child who still counts the dots
            const a = 13, step = f.W / 6;
            for (let n = 1; n <= 6; n++) {
                const x = (n - 0.5) * step;
                dieFace(s, x - a - 1, 3, a, n);
                text(s, x + 1.5, 3 + a / 2, '=', { size: 6, weight: 700, anchor: 'start', fill: GRAY });
                text(s, x + 10, 3 + a / 2, n, { size: 9, weight: 800 });
            }
        } else {
            const a = 13, x = f.W / 2 - 48;
            dieFace(s, x, 3, a, 0);
            text(s, x + a + 6, 3 + a / 2, '+', { size: 9, weight: 700 });
            dieFace(s, x + a + 12, 3, a, 0);
            text(s, x + 2 * a + 18, 3 + a / 2, '=', { size: 9, weight: 700 });
            rect(s, x + 2 * a + 24, 3, 18, a, { rx: 2, sw: 0.5 });
            text(s, x + 2 * a + 48, 3 + a / 2, 'Find the sum on the mat.', { size: 4.2, weight: 600, anchor: 'start', fill: GRAY });
        }
        const list = makeRollMat({ dice }, rng(ctx.seed));
        const rows = list.length / ROLL_COLS;
        const foot = color ? 12 : 9;
        const cw = f.W / ROLL_COLS, ch = (f.room - strip - foot) / rows;
        const size = Math.min(cw, ch) - 3;
        list.forEach((n, i) => {
            const cx = (i % ROLL_COLS + 0.5) * cw, cy = strip + (Math.floor(i / ROLL_COLS) + 0.5) * ch;
            mark(s, shapeOf(ctx.cfg, shape), cx, cy, size, { sw: 0.5 });
            circle(s, cx, cy + size * 0.04, size * 0.2, { fill: '#fff', sw: 0 });
            text(s, cx, cy + size * 0.04, n, { size: size * 0.3, weight: 800 });
        });
        const y = f.room - foot / 2;
        if (color) {
            text(s, 0, y, 'Player 1 color:', { size: 4.2, anchor: 'start' });
            line(s, 31, y + 2.5, 78, y + 2.5, { w: 0.4 });
            text(s, f.W / 2 + 4, y, 'Player 2 color:', { size: 4.2, anchor: 'start' });
            line(s, f.W / 2 + 35, y + 2.5, f.W / 2 + 82, y + 2.5, { w: 0.4 });
        } else text(s, f.W / 2, y, `Cover all the ${things} to finish. With a friend: take turns, each with your own color of counter.`, { size: 3.6, fill: GRAY });
        return f.p;
    };
    return { pages: [[`${title}: ${things}`, make]], info: `One mat of 24 ${things} for ${dice === 'two' ? 'two dice (sums 2 to 12)' : 'one die (1 to 6)'}. Black and white.` };
}

// ---------- 3. the one-sheet mini-book ----------
const CLOUD = 'M25 72 C8 72 6 50 24 48 C22 28 48 22 55 38 C64 28 84 36 79 52 C96 54 94 72 78 72 Z';
function face(g, cx, cy, d, mood) {
    const r = d / 2;
    circle(g, cx, cy, r, { sw: 0.6, fill: '#fff' });
    if (mood === 'blank') return;
    const ex = r * 0.36, ey = cy - r * 0.2;
    if (mood === 'sleepy') for (const k of [-1, 1]) pathAt(g, `M${r2(cx + k * ex - r * 0.14)} ${r2(ey)} q${r2(r * 0.14)} ${r2(r * 0.14)} ${r2(r * 0.28)} 0`, { sw: 0.6 });
    else for (const k of [-1, 1]) circle(g, cx + k * ex, ey, r * (mood === 'surprised' ? 0.11 : 0.08), { fill: INK, sw: 0 });
    if (mood === 'mad') for (const k of [-1, 1]) line(g, cx + k * (ex + r * 0.2), ey - r * 0.3, cx + k * (ex - r * 0.16), ey - r * 0.14, { w: 0.6, cap: 'round' });
    const my = cy + r * 0.38;
    if (mood === 'happy') pathAt(g, `M${r2(cx - r * 0.42)} ${r2(my - r * 0.1)} Q${r2(cx)} ${r2(my + r * 0.34)} ${r2(cx + r * 0.42)} ${r2(my - r * 0.1)}`, { sw: 0.6 });
    else if (mood === 'sad' || mood === 'mad') pathAt(g, `M${r2(cx - r * 0.38)} ${r2(my + r * 0.12)} Q${r2(cx)} ${r2(my - r * 0.26)} ${r2(cx + r * 0.38)} ${r2(my + r * 0.12)}`, { sw: 0.6 });
    else if (mood === 'surprised') circle(g, cx, my + r * 0.04, r * 0.16, { sw: 0.6 });
    else line(g, cx - r * 0.2, my, cx + r * 0.2, my, { w: 0.6, cap: 'round' });
}
function weather(g, cfg, cx, cy, d, kind) {
    if (kind === 'sunny') return mark(g, cfg.shapes.sun, cx, cy, d);
    if (kind === 'windy') {
        for (const [i, w] of [[-1, 0.8], [0, 1], [1, 0.7]]) {
            const y = cy + i * d * 0.22, x = cx - d * 0.45;
            pathAt(g, `M${r2(x)} ${r2(y)} h${r2(d * 0.62 * w)} q${r2(d * 0.16)} 0 ${r2(d * 0.16)} ${r2(-d * 0.09)} q0 ${r2(-d * 0.08)} ${r2(-d * 0.1)} ${r2(-d * 0.06)}`, { sw: 0.6 });
        }
        return null;
    }
    const top = kind === 'cloudy' ? cy : cy - d * 0.12;
    mark(g, CLOUD, cx, top, d * 0.95);
    if (kind === 'rainy') for (const k of [-1, 0, 1]) line(g, cx + k * d * 0.22 + d * 0.04, top + d * 0.3, cx + k * d * 0.22 - d * 0.04, top + d * 0.48, { w: 0.6, cap: 'round' });
    if (kind === 'snowy') for (const k of [-1, 0, 1]) mark(g, cfg.shapes.snowflake, cx + k * d * 0.24, top + d * 0.42, d * 0.17, { sw: 0.35, fill: 'none' });
    return null;
}
/** the picture of a little book's page, in a box w x h whose middle is cx, cy */
function picture(g, cfg, pic, cx, cy, w, h) {
    const [kind, a, b, c] = pic ?? ['draw'];
    const d = Math.min(w, h);
    const many = (names, size) => {
        const gap = size * 0.18, total = names.length * size + (names.length - 1) * gap;
        names.forEach((n, i) => mark(g, shapeOf(cfg, n), cx - total / 2 + size / 2 + i * (size + gap), cy, size));
    };
    if (kind === 'shape') mark(g, shapeOf(cfg, a), cx, cy, d * 0.92);
    else if (kind === 'sized') mark(g, shapeOf(cfg, a), cx, cy + (d * 0.92 * (1 - b)) / 2, d * 0.92 * b);
    else if (kind === 'pair') { mark(g, shapeOf(cfg, a), cx - w * 0.16, cy, d * 0.62 * b); mark(g, shapeOf(cfg, a), cx + w * 0.3, cy + d * 0.62 * (b - c) / 2, d * 0.62 * c); }
    else if (kind === 'shapes') many(a, Math.min(h, (w - 2) / (a.length * 1.18)));
    else if (kind === 'plain') many(a.map((n) => `plain:${n}`), Math.min(h * 0.9, (w - 2) / (a.length * 1.18)));
    else if (kind === 'count') {
        const per = b <= 3 ? b : Math.ceil(b / 2), rows = Math.ceil(b / per);
        const size = Math.min((w - 2) / (per * 1.15), h / (rows * 1.12));
        for (let i = 0; i < b; i++) {
            const row = Math.floor(i / per), inRow = row === rows - 1 ? b - per * (rows - 1) : per;
            mark(g, shapeOf(cfg, a), cx + (i % per - (inRow - 1) / 2) * size * 1.15, cy + (row - (rows - 1) / 2) * size * 1.12, size);
        }
    } else if (kind === 'digits') text(g, cx, cy, a, { size: Math.min(h * 0.5, (w * 1.5) / a.length), weight: 800, spacing: 0.5 });
    else if (kind === 'face') face(g, cx, cy, d * 0.9, a);
    else if (kind === 'weather') weather(g, cfg, cx, cy, d * 0.95, a);
    else rect(g, cx - w / 2, cy - h / 2, w, h, { rx: 2.5, sw: 0.4, stroke: SOFT });
}
function mini(st, ctx) {
    const id = st.book in MINI_BOOKS ? st.book : 'blank';
    const pages = miniPages(id, st.title);
    const make = () => {
        const [W, H] = SIZE[ctx.paper].landscape;
        const p = el('div', 'pkp-page lnp-page');
        p.style.width = mm(W);
        p.style.height = mm(H);
        const s = canvas(W, H);
        p.append(s);
        const { xs, y } = miniFolds(ctx.paper);
        const X = [0, ...xs, W], Y = [0, y, H];
        for (const panel of MINI_PANELS) {
            const page = pages[panel.page - 1];
            // the room of a panel: 5 mm clear of a fold, 1 mm clear of the edge of the print (the paper's own margin lies beyond it)
            const x0 = X[panel.col] + (panel.col === 0 ? 1 : 5), x1 = X[panel.col + 1] - (panel.col === 3 ? 1 : 5);
            const y0 = Y[panel.row] + (panel.row === 0 ? 1 : 6), y1 = Y[panel.row + 1] - (panel.row === 1 ? 1 : 6);
            const w = x1 - x0, h = y1 - y0;
            const g = group(s, panel.turned ? `translate(${r2(x1)} ${r2(y1)}) rotate(180)` : `translate(${r2(x0)} ${r2(y0)})`);
            const chars = Math.floor(w / 2.55);
            if (page.kind === 'cover') {
                const lines = page.say ? wrap(page.say, Math.floor(w / 3.6)) : [];
                lines.forEach((t, i) => text(g, w / 2, 9 + i * 8.5, t, { size: 7, weight: 800 }));
                if (!lines.length) { line(g, 4, 12, w - 4, 12, { w: 0.4 }); line(g, 4, 23, w - 4, 23, { w: 0.4 }); }
                const top = Math.max(27, 6 + lines.length * 8.5 + 4);
                picture(g, ctx.cfg, page.pic, w / 2, (top + h - 16) / 2, w - 6, h - 16 - top - 2);
                text(g, 2, h - 6, 'by', { size: 4.6, weight: 600, anchor: 'start' });
                line(g, 9, h - 4, w - 2, h - 4, { w: 0.4 });
            } else if (page.kind === 'end') {
                text(g, w / 2, 14, page.say, { size: 8, weight: 800 });
                if (page.words.length) {
                    text(g, w / 2, 28, 'Words I can read', { size: 3.6, weight: 700, fill: GRAY, spacing: 0.3 });
                    const rows = Math.ceil(page.words.length / 2);
                    page.words.forEach((t, i) => text(g, w / 2 + (i < rows ? -1 : 1) * w * 0.22, 36 + (i % rows) * 7.2, t, { size: 5, weight: 600 }));
                } else {
                    text(g, w / 2, 28, 'About the author', { size: 3.6, weight: 700, fill: GRAY, spacing: 0.3 });
                    for (let i = 0; i < 4; i++) line(g, 3, 40 + i * 10, w - 3, 40 + i * 10, { w: 0.4 });
                }
                text(g, w / 2, h - 3, 'hatpakha.com', { size: 2.5, weight: 400, fill: GRAY });
            } else {
                const lines = page.say ? wrap(page.say, chars) : [];
                const textH = page.say ? lines.length * 7 + 3 : 21;
                picture(g, ctx.cfg, page.pic, w / 2, (h - 7 - textH) / 2 + 1, w - 4, h - 7 - textH - 4);
                if (page.say) lines.forEach((t, i) => text(g, w / 2, h - 7 - textH + 5 + i * 7, t, { size: 5.4, weight: 700 }));
                else { line(g, 3, h - 19, w - 3, h - 19, { w: 0.4 }); line(g, 3, h - 9, w - 3, h - 9, { w: 0.4 }); }
                text(g, w / 2, h - 2.5, page.page, { size: 3, weight: 600, fill: GRAY });
            }
        }
        // the folds (dotted) and the one cut (dashed, along the middle fold under the two middle panels)
        for (const x of xs) foldLine(s, x, 0, x, H);
        foldLine(s, 0, y, X[MINI_CUT.fromCol], y);
        foldLine(s, X[MINI_CUT.toCol], y, W, y);
        line(s, X[MINI_CUT.fromCol], y, X[MINI_CUT.toCol], y, { w: 0.5, dash: CUT });
        const tag = (x, yy, t) => { rect(s, x - 6.5, yy - 1.9, 13, 3.8, { fill: '#fff', sw: 0 }); text(s, x, yy, t, { size: 2.6, weight: 700, fill: GRAY, spacing: 0.2 }); };
        tag(X[1] / 2, y, 'FOLD');
        tag((X[3] + W) / 2, y, 'FOLD');
        tag(X[2], y, 'CUT');
        return p;
    };
    const name = pages[0].say || 'a book of your own';
    return { orient: 'landscape', pages: [[id === 'blank' ? 'Blank mini-book' : `Mini-book: ${name}`, make]],
        info: 'One sheet, printed on one side: eight small pages. Fold on the dotted lines, cut the dashed line in the middle.' };
}

// ---------- 4. count and clip cards ----------
const CLIP_TITLES = { count10: 'Count to 10', count20: 'Count 11 to 20', frames10: 'Ten Frames to 10', frames20: 'Ten Frames to 20', add10: 'Addition to 10',
    sub10: 'Subtraction within 10', biggest: 'The Biggest Number', shapes: 'Shapes', time: 'Telling Time', skip: 'Skip Counting' };
const THINGS = ['star', 'heart', 'apple', 'leaf', 'sun', 'flower'];
// D488: one picture for a whole set of counting cards (a season or a holiday): the name on the sheet's title
const CLIP_PICS = { apple: 'Apples', heart: 'Hearts', shamrock: 'Shamrocks', egg: 'Eggs', pumpkin: 'Pumpkins', snowflake: 'Snowflakes', leaf: 'Leaves' };
function clockSmall(s, cx, cy, R, time) {
    circle(s, cx, cy, R, { sw: 0.6, fill: '#fff' });
    for (let h = 1; h <= 12; h++) {
        const a = h * 30 * Math.PI / 180;
        text(s, cx + R * 0.76 * Math.sin(a), cy - R * 0.76 * Math.cos(a), h, { size: R * 0.24, weight: 700 });
    }
    const { hour, minute } = handAngles(time);
    const hand = (deg, len, w) => { const a = deg * Math.PI / 180; line(s, cx, cy, cx + R * len * Math.sin(a), cy - R * len * Math.cos(a), { w, cap: 'round' }); };
    hand(minute, 0.56, 0.5);
    hand(hour, 0.36, 0.9);
    circle(s, cx, cy, 0.7, { fill: INK, sw: 0 });
}
function frames(s, cx, cy, n, u) {
    const boxes = n > 10 ? [10, n - 10] : [n];
    const total = boxes.length * 5 * u + (boxes.length - 1) * u * 0.8;
    boxes.forEach((k, b) => {
        const x0 = cx - total / 2 + b * (5 * u + u * 0.8), y0 = cy - u;
        for (const [c, r, on] of tenFrame(k)) {
            rect(s, x0 + c * u, y0 + r * u, u, u, { sw: 0.4 });
            if (on) circle(s, x0 + (c + 0.5) * u, y0 + (r + 0.5) * u, u * 0.32, { fill: KEYINK, sw: 0 });
        }
        rect(s, x0, y0, 5 * u, 2 * u, { sw: 0.7 });
    });
}
function clipCard(s, cfg, card, i, x, y, w, h, key, pic = null) {
    text(s, x + 3, y + 4, i + 1, { size: 2.8, weight: 600, anchor: 'start', fill: GRAY });
    const bh = 13, by = y + h - bh - 2.5, top = y + 2, mid = (top + by) / 2, cx = x + w / 2;
    const [kind, a, b] = card.show;
    if (kind === 'things') {
        const per = a > 10 ? 10 : 5, rows = Math.ceil(a / per), size = Math.min((w - 12) / per, (by - top - 3) / rows) * 0.92;
        const d = shapeOf(cfg, pic ?? THINGS[b % THINGS.length]);
        for (let k = 0; k < a; k++) {
            const row = Math.floor(k / per), inRow = row === rows - 1 ? a - per * (rows - 1) : per;
            mark(s, d, cx + (k % per - (inRow - 1) / 2) * size * 1.08, mid + (row - (rows - 1) / 2) * size * 1.08, size, { sw: 0.4 });
        }
    } else if (kind === 'frames') frames(s, cx, mid, a, a > 10 ? 7.4 : 9);
    else if (kind === 'sum') text(s, cx, mid, a, { size: 13, weight: 800, spacing: 0.6 });
    else if (kind === 'words') text(s, cx, mid, a, { size: 6, weight: 700 });
    else if (kind === 'shape') mark(s, shapeOf(cfg, `plain:${a}`), cx, mid, Math.min(by - top - 5, 30), { sw: 0.6 });
    else if (kind === 'clock') clockSmall(s, cx, mid, (by - top - 3) / 2, { h: a, m: b });
    else if (kind === 'row') a.forEach((v, k) => { rect(s, cx - 38 + k * 19.5, mid - 8, 17.5, 16, { rx: 1.5, sw: 0.5, dash: v === '?' ? '1.2 1' : null }); text(s, cx - 38 + k * 19.5 + 8.75, mid, v, { size: 8, weight: 800 }); });
    // the three answers along the bottom edge, where a clothespin can grip
    const bw = (w - 16) / 3;
    card.options.forEach((o, k) => {
        const bx = x + 4 + k * (bw + 4);
        const right = o === card.answer;
        rect(s, bx, by, bw, bh, { rx: 2, sw: key && right ? 1 : 0.5, fill: key && right ? SHADE : '#fff' });
        const t = String(o);
        text(s, bx + bw / 2, by + bh / 2, t, { size: t.length > 6 ? 4.2 : t.length > 4 ? 5.4 : 7.5, weight: 800 });
    });
}
function clip(st, ctx) {
    const kind = CLIP_KINDS.includes(st.kind) ? st.kind : 'count10';
    const n = clamp(st.pages ?? 1, 1, 6);
    const no = (i) => (n > 1 ? ` ${i + 1}` : '');
    const pic = (kind === 'count10' || kind === 'count20') && st.picture in CLIP_PICS ? st.picture : null;   // the counting cards only
    const one = (i, key) => () => {
        const f = sheet(ctx.paper, 'portrait', key ? 'Answer key' : 'Clip cards', CLIP_TITLES[kind] + (pic ? `: ${CLIP_PICS[pic]}` : '') + no(i),
            { say: key ? 'The right answer on each card is shaded.' : 'Cut out the cards. Clip a clothespin on the right answer.' });
        const s = canvas(f.W, f.room);
        f.body.append(s);
        const cards = makeClipCards({ kind, count: 8 }, rng(ctx.seed + i * 7919));
        const w = f.W / 2, h = (f.room - 1) / 4;
        cards.forEach((card, k) => clipCard(s, ctx.cfg, card, k, (k % 2) * w, 0.5 + Math.floor(k / 2) * h, w, h, key, pic));
        rect(s, 0.3, 0.5, f.W - 0.6, 4 * h, { sw: 0.4, dash: CUT });
        cutLine(s, w, 0.5, w, 0.5 + 4 * h);
        for (let r = 1; r < 4; r++) cutLine(s, 0, 0.5 + r * h, f.W, 0.5 + r * h);
        return f.p;
    };
    const pages = [];
    for (let i = 0; i < n; i++) pages.push([`Cards${no(i)}`, one(i, false)]);
    if (st.answers !== false) for (let i = 0; i < n; i++) pages.push([`Answer key${no(i)}`, one(i, true)]);
    return { pages, sheets: n, keys: st.answers !== false, info: `${plural(n * 8, 'card')} on ${plural(n, 'sheet')}${st.answers !== false ? `, and ${n === 1 ? 'the answer key' : 'the answer keys'}` : ''}. Black and white.` };
}

// ---------- 5. dot marker pages ----------
const DOT_NAMES = { circle: 'Circle', square: 'Square', triangle: 'Triangle', diamond: 'Diamond', star: 'Star', heart: 'Heart', apple: 'Apple', pumpkin: 'Pumpkin', egg: 'Egg', tree: 'Tree', leaf: 'Leaf' };
function dots(st, ctx) {
    const kind = ['letter', 'number', 'shape'].includes(st.kind) ? st.kind : 'letter';
    const letter = /^[A-Z]$/.test(st.letter ?? '') ? st.letter : 'A';
    const number = String(clamp(st.number ?? 1, 0, 10));
    const shape = st.shape in DOT_NAMES ? st.shape : 'star';
    const item = kind === 'letter' ? letter : kind === 'number' ? number : shape;
    const title = kind === 'letter' ? `Letter ${letter}` : kind === 'number' ? `Number ${number}` : DOT_NAMES[shape];
    const made = { n: 0 };
    const make = () => {
        const f = sheet(ctx.paper, 'portrait', 'Dot marker page', title, { name: true, say: 'Press one dot into every circle.' });
        const s = canvas(f.W, f.room);
        f.body.append(s);
        const rowH = 34, bh = f.room - rowH - 4;
        const page = dotPage({ kind, item }, f.W - 6, bh, ctx.cfg.shapes);
        made.n = page.dots.length;
        for (const [x, y] of page.dots) circle(s, x + 3, y, page.r, { sw: 0.6 });
        // under it, the same thing small, as dots to trace with a pencil
        const y0 = f.room - rowH;
        line(s, 0, y0, f.W, y0, { w: 0.3, stroke: SOFT });
        text(s, 0, y0 + 7, kind === 'shape' ? 'Trace with a pencil' : 'Trace it with a pencil', { size: 3.6, weight: 700, anchor: 'start', fill: GRAY });
        const S = 20, baseY = y0 + 10;
        const small = (strokes, x, k, top) => {
            for (const st2 of strokes) for (const [px, py] of dotsAlong(st2.map((p) => [x + p[0] * k, baseY + (p[1] - top) * k]), 1.9)) circle(s, px, py, 0.42, { fill: INK, sw: 0 });
        };
        if (kind === 'shape') {
            const pts = DOT_SHAPES[shape] ?? outline(ctx.cfg.shapes[shape]);
            const ys = pts.map((p) => p[1]), top = Math.min(...ys), k = S / (Math.max(...ys) - top);
            for (let i = 0; i < 4; i++) small([pts], f.W / 2 - 78 + i * 42 + 8, k, top);
        } else {
            const units = kind === 'letter' ? [letter, letter.toLowerCase(), letter, letter.toLowerCase(), letter, letter.toLowerCase()] : Array(5).fill(number);
            const step = (f.W - 50) / units.length;
            units.forEach((u, i) => {
                let x = 46 + i * step;
                for (const ch of u) {
                    const g = glyphStrokes(ch);
                    if (!g) continue;
                    small(g.strokes, x, S / 150, -100);
                    x += (g.w + 14) * (S / 150);
                }
            });
        }
        return f.p;
    };
    return { pages: [[`Dot marker page: ${title.toLowerCase()}`, make]], info: 'One page of circles 18 mm across, the size of a dot marker\'s tip, and a row to trace. Black and white.' };
}

// ---------- 6. the report sheets ----------
const CHARTED = ['animal', 'pet', 'bird', 'insect', 'ocean', 'dinosaur', 'plant'];
function report(st, ctx) {
    const topic = st.topic in REPORTS ? st.topic : 'animal';
    const R = REPORTS[topic];
    const older = st.level === 'older';
    const first = () => {
        const f = sheet(ctx.paper, 'portrait', older ? 'Research report' : 'My first report', R.title, { name: true });
        const s = canvas(f.W, f.room);
        f.body.append(s);
        const W = f.W;
        const label = (x, y, t, size = 4.6) => text(s, x, y, t, { size, weight: 700, anchor: 'start' });
        const rule = (x1, y, x2 = W) => line(s, x1, y, x2, y, { w: 0.4 });
        label(0, 8, `${R.nameLine}:`, 5.4);
        rule(R.nameLine.length * 2.9 + 6, 10.5);
        if (!older) {
            const lines = R.young.length * 2 + 2;
            const pitch = Math.min(13, (f.room - 16 - 74 - 12) / (lines + 1));
            const boxH = f.room - 16 - (lines + 1) * pitch - 6;
            rect(s, 0, 16, W, boxH, { rx: 3, sw: 0.6 });
            text(s, 4, 22, R.draw, { size: 3.6, weight: 700, anchor: 'start', fill: GRAY });
            let y = 16 + boxH + pitch;
            for (const start of R.young) {
                label(0, y - 2.6, start, 5.6);
                rule(start.length * 3 + 5, y);
                rule(0, y + pitch);
                y += 2 * pitch;
            }
            label(0, y - 2.6, 'One more thing I learned:', 5.6);
            rule(75, y);
            rule(0, y + pitch);
        } else {
            const lines = R.older.reduce((n, [, k]) => n + k, 0);
            const top = 64;
            rect(s, 0, 16, W * 0.46, top, { rx: 3, sw: 0.6 });
            text(s, 4, 22, R.draw, { size: 3.6, weight: 700, anchor: 'start', fill: GRAY });
            const fx = W * 0.5;
            label(fx, 20, 'Three facts I found', 4.6);
            for (let i = 0; i < 3; i++) {
                const y = 32 + i * 18;
                text(s, fx, y - 2.4, `${i + 1}.`, { size: 4.6, weight: 700, anchor: 'start' });
                rule(fx + 7, y);
                rule(fx + 7, y + 9);
            }
            const from = 16 + top + 5, left = f.room - from - 12;
            const pitch = Math.min(10.5, (left - R.older.length * 7) / lines);
            let y = from;
            for (const [h, k] of R.older) {
                label(0, y + 3.5, h, 4.6);
                y += 7;
                for (let i = 0; i < k; i++) { y += pitch; rule(0, y - 1.5); }
            }
            label(0, f.room - 4, 'Where I found this:', 4.2);
            rule(42, f.room - 1.5);
        }
        return f.p;
    };
    const pages = [[`${R.title}${older ? ', grades 3 and 4' : ', grades 1 and 2'}`, first]];
    if (st.chart === true && CHARTED.includes(topic)) {
        pages.push(['Can, have, are chart', () => {
            const f = sheet(ctx.paper, 'portrait', 'Sort what you know', 'Can, Have, Are', { name: true });
            const s = canvas(f.W, f.room);
            f.body.append(s);
            text(s, 0, 8, `${R.nameLine}:`, { size: 5.4, weight: 700, anchor: 'start' });
            line(s, R.nameLine.length * 2.9 + 6, 10.5, f.W, 10.5, { w: 0.4 });
            const cw = f.W / 3, top = 18, bottom = f.room - 30;
            ['can', 'have', 'are'].forEach((h, i) => {
                rect(s, i * cw, top, cw, bottom - top, { sw: 0.6 });
                rect(s, i * cw, top, cw, 13, { sw: 0.6, fill: '#e6e9eb' });
                text(s, (i + 0.5) * cw, top + 6.5, h, { size: 7, weight: 800 });
                const rows = Math.floor((bottom - top - 13) / 13);
                for (let r = 1; r <= rows; r++) line(s, i * cw + 4, top + 13 + r * ((bottom - top - 13) / (rows + 0.4)), (i + 1) * cw - 4, top + 13 + r * ((bottom - top - 13) / (rows + 0.4)), { w: 0.3, stroke: GRAY });
            });
            text(s, 0, bottom + 9, 'Now write one whole sentence:', { size: 4.6, weight: 700, anchor: 'start' });
            line(s, 0, bottom + 19, f.W, bottom + 19, { w: 0.4 });
            line(s, 0, bottom + 28, f.W, bottom + 28, { w: 0.4 });
            return f.p;
        }]);
    }
    return { pages, info: `${older ? 'Headings and lines for grades 3 and 4' : 'A big drawing box and sentence starters for grades 1 and 2'}. The child finds and writes every fact.` };
}

// ---------- 8. I spy, count and graph ----------
const SPY_NAMES = { fall: 'Fall', halloween: 'Halloween', winter: 'Winter', christmas: 'Christmas', valentines: 'Valentine\'s Day', stpatricks: 'St. Patrick\'s Day', spring: 'Spring', easter: 'Easter', summer: 'Summer', shapes: 'Shapes' };
function spy(st, ctx) {
    const set = st.set in SPY_SETS ? st.set : 'fall';
    const level = st.level === 'easy' ? 'easy' : 'more';
    const graph = st.graph !== false;
    const hi = level === 'easy' ? 6 : 9;
    const one = (key) => () => {
        const f = sheet(ctx.paper, 'portrait', key ? 'Answer key' : graph ? 'I spy: count and graph' : 'I spy: count', `I Spy ${SPY_NAMES[set]}`,
            { name: !key, say: key ? 'How many of each there are.' : graph ? 'Count each picture and write how many. Then color one box for each.' : 'Count each picture. Write how many in its box.' });
        const s = canvas(f.W, f.room);
        f.body.append(s);
        const data = makeSpy({ set, level }, rng(ctx.seed));
        const gh = graph ? hi * 6.4 + 22 : 0;
        const fh = f.room - 26 - gh - 1;
        rect(s, 0.4, 0.4, f.W - 0.8, fh, { rx: 3, sw: 0.7 });
        const cw = (f.W - 6) / SPY_GRID.cols, ch = (fh - 6) / SPY_GRID.rows;
        const size = Math.min(cw, ch) * 0.74;
        for (const it of data.items) {
            const cx = 3 + (it.col + 0.5) * cw + it.dx * (cw - size) * 0.42, cy = 3.4 + (it.row + 0.5) * ch + it.dy * (ch - size) * 0.42;
            mark(s, shapeOf(ctx.cfg, data.kinds[it.kind]), cx, cy, size, { sw: 0.45, turn: it.turn });
        }
        // how many of each
        const n = data.kinds.length, step = f.W / n, y = fh + 6;
        data.kinds.forEach((k, i) => {
            const cx = (i + 0.5) * step;
            mark(s, shapeOf(ctx.cfg, k), cx - 11, y + 8, 13, { sw: 0.45 });
            rect(s, cx - 1, y + 1, 17, 14, { rx: 2, sw: 0.6 });
            if (key) text(s, cx + 7.5, y + 8, data.counts[i], { size: 8, weight: 800, fill: KEYINK });
        });
        if (graph) {
            const gy = fh + 26, u = 6.4, bw = Math.min(22, (f.W - 40) / n), x0 = (f.W - n * bw) / 2;
            for (let r = 0; r < hi; r++) {
                text(s, x0 - 4, gy + (hi - r - 0.5) * u, r + 1, { size: 3.4, weight: 600, anchor: 'end', fill: GRAY });
                for (let c = 0; c < n; c++) rect(s, x0 + c * bw, gy + (hi - r - 1) * u, bw, u, { sw: 0.35, fill: key && r < data.counts[c] ? SHADE : 'none' });
            }
            rect(s, x0, gy, n * bw, hi * u, { sw: 0.7 });
            data.kinds.forEach((k, i) => mark(s, shapeOf(ctx.cfg, k), x0 + (i + 0.5) * bw, gy + hi * u + 7, 10, { sw: 0.4 }));
        }
        return f.p;
    };
    const pages = [[`I spy: ${SPY_NAMES[set].toLowerCase()}`, one(false)]];
    if (st.answers !== false) pages.push(['Answer key', one(true)]);
    return { pages, info: `${level === 'easy' ? 'Four' : 'Five'} kinds of picture to find and count${graph ? ', and a graph to color' : ''}${st.answers !== false ? ', with the answer key' : ''}. Black and white.` };
}

// ---------- 10. the paper fortune teller ----------
const TELLER_TITLES = { times: 'Times Tables', add: 'Addition Facts', sub: 'Subtraction Facts', moves: 'Move Your Body', find: 'Find It', rather: 'Would You Rather', talk: 'Talk About It', kind: 'Kind Words', words: 'Sight Words', blank: 'Write Your Own' };
const TELLER_STEPS = [
    'Cut out the square along the dashed line.',
    'Lay it with the print facing down. Fold each corner to the middle.',
    'Turn it over. Fold each new corner to the middle.',
    'Fold it in half one way, open it, then in half the other way.',
    'Slide a thumb and a finger of each hand under the four picture flaps and push them together.',
    'To play: spell a picture\'s name, then count a number, opening and closing each time. Lift the last flap.',
];
function teller(st, ctx) {
    const topic = TELLER_TOPICS.includes(st.topic) ? st.topic : 'times';
    const table = clamp(st.table ?? 2, 2, 12);
    const flaps = TELLER_FLAPS[st.flaps] ?? TELLER_FLAPS.classic;
    const title = topic === 'times' ? `Times Tables: ${table}` : TELLER_TITLES[topic];
    const list = () => makeTeller({ topic, table }, rng(ctx.seed));
    const make = () => {
        const f = sheet(ctx.paper, 'portrait', 'Paper fortune teller', title);
        const S = Math.min(f.W - 6, 180);
        const s = canvas(f.W, S + 4);
        s.classList.add('pkp-center');
        f.body.append(s);
        const x0 = (f.W - S) / 2, y0 = 2;
        const P = ([x, y]) => [x0 + x * S, y0 + y * S];
        const L = tellerLayout();
        const seg = (a, b, fn) => fn(s, ...P(a), ...P(b));
        const thin = (s2, x1, y1, x2, y2) => line(s2, x1, y1, x2, y2, { w: 0.3, stroke: SOFT });
        // the lines that only part one space from the next
        for (const [a, b] of [[[0.25, 0], [0.25, 0.25]], [[0, 0.25], [0.25, 0.25]], [[0.75, 0], [0.75, 0.25]], [[1, 0.25], [0.75, 0.25]], [[0.25, 1], [0.25, 0.75]], [[0, 0.75], [0.25, 0.75]], [[0.75, 1], [0.75, 0.75]], [[1, 0.75], [0.75, 0.75]],
            [[0.25, 0.25], [0.75, 0.75]], [[0.75, 0.25], [0.25, 0.75]]]) seg(a, b, thin);
        // the folds: corners to the middle (the diamond), the new corners to the middle (the inner square), and the two halves
        for (const [a, b] of [[[0.5, 0], [1, 0.5]], [[1, 0.5], [0.5, 1]], [[0.5, 1], [0, 0.5]], [[0, 0.5], [0.5, 0]], [[0.25, 0.25], [0.75, 0.25]], [[0.75, 0.25], [0.75, 0.75]], [[0.75, 0.75], [0.25, 0.75]], [[0.25, 0.75], [0.25, 0.25]],
            [[0.5, 0], [0.5, 1]], [[0, 0.5], [1, 0.5]]]) seg(a, b, foldLine);
        rect(s, x0, y0, S, S, { sw: 0.5, dash: CUT });
        L.flaps.forEach((fl, i) => {
            const [cx, cy] = P(fl.at);
            const g = group(s, `translate(${r2(cx)} ${r2(cy)}) rotate(${fl.turn})`);
            mark(g, shapeOf(ctx.cfg, flaps[i]), 0, -2.5, S * 0.125, { sw: 0.5 });
            text(g, 0, S * 0.085, flaps[i], { size: 4.2, weight: 800, spacing: 0.3 });
        });
        L.numbers.forEach((nb, i) => {
            const [cx, cy] = P(nb.at);
            text(group(s, `translate(${r2(cx)} ${r2(cy)}) rotate(${nb.turn})`), 0, 0, i + 1, { size: 9, weight: 800 });
        });
        const items = list();
        L.answers.forEach((an, i) => {
            // the corner with the right angle is where the words start; they read from outside, the longest line on the wide side
            const [hx, hy] = P(an.pts[i % 2 === 0 ? 2 : 1]);
            const g = group(s, `translate(${r2(hx)} ${r2(hy)}) rotate(${an.turn})`);
            const dir = i % 2 === 0 ? 1 : -1;   // the left half's words run to the right of the corner, the right half's to the left
            const q = items[i].q;
            if (!q) return;
            const lines = tellerLines(q) ?? [q];
            if (lines.length === 1 && q.length <= 12) text(g, dir * S * 0.105, -S * 0.07, q, { size: 4.6, weight: 800 });
            else lines.forEach((t, k) => text(g, dir * 3, -4.2 - (lines.length - 1 - k) * 4.5, t, { size: 3.3, weight: 700, anchor: dir === 1 ? 'start' : 'end' }));
        });
        const steps = el('ol', 'kp-steps');
        for (const t of TELLER_STEPS) steps.append(el('li', '', t));
        f.body.append(steps);
        return f.p;
    };
    const pages = [[`Fortune teller: ${title.toLowerCase()}`, make]];
    const sums = ['times', 'add', 'sub'].includes(topic);
    if (sums && st.answers !== false) {
        pages.push(['Answer key', () => {
            const f = sheet(ctx.paper, 'portrait', 'Answer key', title, { say: 'The eight questions under the flaps, with their answers.' });
            const ul = el('ol', 'kp-answers');
            for (const { q, a } of list()) ul.append(el('li', '', q.replace('?', String(a))));
            f.body.append(ul);
            return f.p;
        }]);
    }
    return { pages, info: `One square to cut and fold, with the folding steps under it${sums && st.answers !== false ? ', and the answers on a second page' : ''}. Black and white.` };
}

// ---------- 11. mystery pictures on a hundred chart ----------
function mystery(st, ctx) {
    const pics = ctx.cfg.pictures ?? {};
    const id = st.picture in pics ? st.picture : Object.keys(pics)[0];
    const pic = pics[id];
    const empty = st.chart === 'empty';
    const key = colorKey(pic.rows);
    const total = key.reduce((n, [, list]) => n + list.length, 0);
    const one = (answer) => () => {
        const f = sheet(ctx.paper, 'portrait', answer ? 'Answer key' : 'Hundred chart', 'Mystery Picture',
            { name: !answer, say: answer ? `The picture is ${pic.name}.` : 'Color each number in the color its list says. What do you see?' });
        // the lists are set larger when there are few numbers; their room is worked out from how many fit on a line
        const pt = total <= 50 ? 12 : total <= 75 ? 11 : 10;
        const perLine = Math.floor((f.W - 22) / (pt * 0.74));
        const keyH = answer ? 14 : 16 + key.reduce((n, [, list]) => n + Math.ceil((list.length + 2) / perLine), 0) * pt * 0.3528 * 1.48;
        const c = Math.min((f.W - 1) / 10, (f.room - keyH - 2) / 10);
        const code = (ch) => ({ k: 'Bk', b: 'Bl', n: 'Br' }[ch] ?? ch.toUpperCase());   // black, blue and brown all begin with B
        const s = canvas(10 * c + 1, 10 * c + 1);
        s.classList.add('pkp-center');
        f.body.append(s);
        for (let n = 1; n <= 100; n++) {
            const x = 0.5 + ((n - 1) % 10) * c, y = 0.5 + Math.floor((n - 1) / 10) * c;
            const ch = pic.rows[Math.floor((n - 1) / 10)][(n - 1) % 10];
            rect(s, x, y, c, c, { sw: 0.35, fill: answer && ch !== '.' ? (ch === 'k' ? '#6b7379' : ch === 'y' ? '#eceeef' : SHADE) : 'none' });
            if (answer) { if (ch !== '.') text(s, x + c / 2, y + c / 2, code(ch), { size: c * 0.32, weight: 800, fill: ch === 'k' ? '#fff' : KEYINK }); }
            else if (!empty || n % 10 === 1) text(s, x + c / 2, y + c / 2, n, { size: c * (n > 99 ? 0.36 : 0.42), weight: 700 });
        }
        rect(s, 0.5, 0.5, 10 * c, 10 * c, { sw: 0.9 });
        const box = el('div', 'kp-key');
        if (!answer) box.style.setProperty('--kp-key', `${pt}pt`);
        if (answer) box.append(el('p', 'kp-codes', key.map(([name, , ch]) => `${code(ch)} = ${name}`).join(' \u00a0 \u00b7 \u00a0 ')));
        else {
            for (const [name, list] of key) {
                const p = el('p');
                p.append(el('b', '', `${cap(name)}: `), list.join(', '));
                box.append(p);
            }
            const see = el('p', 'kp-see');
            see.append('I see ', el('i'));
            box.append(see);
        }
        f.body.append(box);
        return f.p;
    };
    const pages = [['Mystery picture', one(false)]];
    if (st.answers !== false) pages.push(['Answer key', one(true)]);
    return { pages, info: `A hundred chart${empty ? ' with only the first number of each row printed' : ''} and ${plural(key.length, 'color list')}: ${total} squares to color${st.answers !== false ? '. The answer page shows the picture' : ''}.` };
}

// ---------- 12. the board game ----------
const CARD_TITLES = { add: 'Addition Race', sub: 'Subtraction Race', times: 'Times Tables Race', moves: 'Move It', talk: 'Talk About It', shapes: 'Shape Race', letters: 'Alphabet Race', words: 'Sight Word Race', count: 'Counting Race', blank: 'Make Your Own Game' };
const BOARD_SHAPES = ['star', 'heart', 'pumpkin', 'snowflake', 'tree', 'sun', 'egg', 'shamrock', 'leaf', 'apple'];
function board(st, ctx) {
    const topic = CARD_TOPICS.includes(st.topic) ? st.topic : 'add';
    const shape = BOARD_SHAPES.includes(st.shape) ? st.shape : 'star';
    const d = shapeOf(ctx.cfg, shape);
    const title = CARD_TITLES[topic];
    const cards = () => makeCards({ topic }, rng(ctx.seed + 31));
    const theBoard = () => {
        const f = sheet(ctx.paper, 'landscape', 'Board game', title);
        const wrapBox = el('div', 'kp-board');
        f.body.append(wrapBox);
        const cw = f.W / 10, ch = Math.min(f.room / 5, cw * 1.25);
        const s = canvas(f.W, 5 * ch);
        wrapBox.append(s);
        const kinds = boardSpaces(rng(ctx.seed));
        const path = boardPath();
        for (const sp of path) {
            const x = sp.col * cw, y = sp.row * ch, kind = kinds[sp.n], cx = x + cw / 2, cy = y + ch / 2;
            rect(s, x + 0.6, y + 0.6, cw - 1.2, ch - 1.2, { rx: 3, sw: kind === 'start' || kind === 'finish' ? 1 : 0.6, fill: kind === 'start' || kind === 'finish' ? '#e6e9eb' : '#fff' });
            if (kind === 'start' || kind === 'finish') text(s, cx, cy, kind.toUpperCase(), { size: kind === 'finish' ? 4.6 : 5.2, weight: 800, spacing: 0.3 });
            else {
                text(s, x + 3.2, y + 4.6, sp.n, { size: 3.2, weight: 700, anchor: 'start', fill: GRAY });
                if (kind === 'card') { mark(s, d, cx, cy - 1, Math.min(cw, ch) * 0.52, { sw: 0.5 }); text(s, cx, y + ch - 4.6, 'CARD', { size: 2.9, weight: 800, spacing: 0.4 }); }
                else if (kind !== 'plain') {
                    text(s, cx, cy - 4.2, kind === 'back' ? 'Go back' : 'Go ahead', { size: 3.9, weight: 800 });
                    text(s, cx, cy + 3.4, '2', { size: 8, weight: 800 });
                    // an arrow under the words, pointing the way the counter goes along the path
                    const next = path[sp.n + (kind === 'back' ? -1 : 1)];
                    const dx = Math.sign(next.col - sp.col), dy = Math.sign(next.row - sp.row);
                    const ax = cx, ay = y + ch - 5.2, l = 4.5;
                    pathAt(s, `M${r2(ax - dx * l - dy * 0)} ${r2(ay - dy * 1.6)} L${r2(ax + dx * l)} ${r2(ay + dy * 1.6)} M${r2(ax + dx * l - (dx * 2 - dy * 1.6))} ${r2(ay + dy * 1.6 - (dy * 2 + dx * 1.6))} L${r2(ax + dx * l)} ${r2(ay + dy * 1.6)} L${r2(ax + dx * l - (dx * 2 + dy * 1.6))} ${r2(ay + dy * 1.6 - (dy * 2 - dx * 1.6))}`, { sw: 0.6 });
                }
            }
        }
        // the rules of the game, in the two open strips between the rows
        const note = (row, left, title2, words) => {
            const p = el('div', 'kp-note');
            p.style.cssText = `left:${mm(r2(left ? 4 : cw + 4))};top:${mm(r2(row * ch + 2))};width:${mm(r2(f.W - cw - 8))};height:${mm(r2(ch - 4))}`;
            p.append(el('b', '', title2), el('span', '', words));
            wrapBox.append(p);
        };
        note(1, true, 'How to play', `Put a counter for each player on START. Take turns: roll the die and move that many spaces. Land on a ${shape}? Take a card and do what it says.`);
        note(3, false, 'You need', '“Go back 2” and “Go ahead 2” move your counter two spaces. The first player to reach FINISH wins. A die, the cards and the counters are on the next sheet.');
        return f.p;
    };
    const thePieces = () => {
        const f = sheet(ctx.paper, 'landscape', 'Cards, counters and a die', title, { say: 'Cut along the dashed lines. Fold the die on the dotted lines and glue the tabs.' });
        const row = el('div', 'kp-pieces');
        f.body.append(row);
        const grid = el('div', 'kp-cards');
        const h = (f.room - 1) / 4;
        grid.style.gridTemplateRows = `repeat(4, ${mm(r2(h))})`;
        for (const { q } of cards()) {
            const c = el('div', q ? (/^\d/.test(q) ? 'is-sum' : '') : 'is-blank');
            const m = svg('svg', { viewBox: '0 0 100 100', class: 'kp-cardmark', 'aria-hidden': 'true' });
            m.append(svg('path', { d, fill: '#fff', stroke: INK, 'stroke-width': 6, 'stroke-linejoin': 'round' }));
            c.append(m, el('span', '', q));
            grid.append(c);
        }
        const a = 21, tab = 5, sw = 3 * a + 2 * tab + 2;
        const s = canvas(sw, f.room);
        const ox = tab + 1, oy = 1;
        for (const t of DIE_NET.tabs) {
            const x = ox + t.col * a, y = oy + t.row * a, k = 3.5;
            const pts = t.side === 'top' ? [[x, y], [x + k, y - tab], [x + a - k, y - tab], [x + a, y]] : t.side === 'bottom' ? [[x, y + a], [x + k, y + a + tab], [x + a - k, y + a + tab], [x + a, y + a]]
                : t.side === 'left' ? [[x, y], [x - tab, y + k], [x - tab, y + a - k], [x, y + a]] : [[x + a, y], [x + a + tab, y + k], [x + a + tab, y + a - k], [x + a, y + a]];
            s.append(svg('path', { d: 'M' + pts.map((p) => p.map(r2).join(' ')).join('L'), fill: 'none', stroke: INK, 'stroke-width': 0.4, 'stroke-dasharray': CUT, 'stroke-linejoin': 'round' }));
            foldLine(s, ...pts[0], ...pts[3]);
        }
        const has = (c, r) => DIE_NET.faces.some((fc) => fc.col === c && fc.row === r);
        const tabbed = (c, r, side) => DIE_NET.tabs.some((t) => t.col === c && t.row === r && t.side === side);
        for (const fc of DIE_NET.faces) {
            const x = ox + fc.col * a, y = oy + fc.row * a;
            pips(s, x, y, a, fc.pips, { r: 1.7 });
            // an edge shared with another face is a fold; an outer edge without a tab is a cut
            for (const [side, x1, y1, x2, y2, c2, r2b] of [['top', x, y, x + a, y, fc.col, fc.row - 1], ['bottom', x, y + a, x + a, y + a, fc.col, fc.row + 1], ['left', x, y, x, y + a, fc.col - 1, fc.row], ['right', x + a, y, x + a, y + a, fc.col + 1, fc.row]]) {
                if (has(c2, r2b)) { if (side === 'top' || side === 'left') foldLine(s, x1, y1, x2, y2); }
                else if (!tabbed(fc.col, fc.row, side)) cutLine(s, x1, y1, x2, y2);
            }
        }
        text(s, sw / 2, oy + 4 * a + tab + 7, 'Paper die', { size: 3.4, weight: 800, fill: GRAY, spacing: 0.3 });
        // four counters to cut out, each with its own mark
        const cy0 = oy + 4 * a + tab + 13, cs = Math.min(19, (f.room - cy0 - 6) / 2), cx0 = (sw - 2 * cs) / 2;
        ['plain:circle', 'plain:triangle', 'plain:square', 'plain:diamond'].forEach((n, i) => {
            const x = cx0 + (i % 2) * cs, y = cy0 + Math.floor(i / 2) * cs;
            rect(s, x, y, cs, cs, { sw: 0.4, dash: CUT });
            mark(s, shapeOf(ctx.cfg, n), x + cs / 2, y + cs / 2, cs * 0.6, { sw: 0.5 });
        });
        text(s, sw / 2, cy0 + 2 * cs + 4, 'Counters', { size: 3.4, weight: 800, fill: GRAY, spacing: 0.3 });
        row.append(grid, s);
        return f.p;
    };
    const pages = [['The board', theBoard], ['Cards, counters and die', thePieces]];
    const sums = ['add', 'sub', 'times'].includes(topic);
    if (sums && st.answers !== false) {
        pages.push(['Answer key', () => {
            const f = sheet(ctx.paper, 'landscape', 'Answer key', title, { say: 'The twelve cards with their answers.' });
            const ul = el('ol', 'kp-answers is-wide');
            for (const { q, a } of cards()) ul.append(el('li', '', q.replace('?', String(a))));
            f.body.append(ul);
            return f.p;
        }]);
    }
    return { orient: 'landscape', pages, info: `A path of 30 numbered spaces, twelve cards, four counters and a paper die${sums && st.answers !== false ? ', then the answers' : ''}. Sideways sheets, black and white.` };
}

export const BUILDERS = { roll, mini, clip, dots, report, spy, teller, mystery, board };
