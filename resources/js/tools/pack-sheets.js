// The printed sheets that the activity packs (./pack-page.js) and the stand-alone puzzle pages (./puzzle-page.js: mazes,
// color by number, word scramble) share: a sheet's frame, the maze, the color-by-number grid and the scramble list, each
// drawn in millimetres, black on white (look: resources/css/tools/packs.css). The rules are in ./pack.js; nothing here is random.
import { mazeWalls } from './pack.js';

// the printable area inside the 11 mm margins that h.printOnly sets, less a little so a sheet never spills onto a blank page
export const PAPER = { letter: [192, 254], a4: [186, 272] };
export const PX = 96 / 25.4;
export const FONT = "'Anek Bangla', system-ui, sans-serif";
export const INK = '#13212C';
const SVG = 'http://www.w3.org/2000/svg';

export const el = (tag, cls = '', text = null) => {
    const e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text !== null) e.textContent = text;
    return e;
};
export const svg = (tag, attrs = {}, text = null) => {
    const e = document.createElementNS(SVG, tag);
    for (const [k, v] of Object.entries(attrs)) e.setAttribute(k, String(v));
    if (text !== null) e.textContent = text;
    return e;
};
export const mm = (n) => `${n}mm`;
export const r2 = (n) => Math.round(n * 100) / 100;

/** a small shape (path data in a 100 x 100 box), `s` mm across, as an outline to color */
export const shapeAt = (d, x, y, s, w = 0.5) => svg('path', { d, transform: `translate(${r2(x)} ${r2(y)}) scale(${r2(s / 100)})`, fill: '#fff', stroke: INK,
    'stroke-width': r2(w * 100 / s), 'stroke-linejoin': 'round', 'stroke-linecap': 'round' });

/**
 * A sheet's frame: what it is, its title, a name line, and the room left for its body (in mm). `shape` (path data) is
 * the small mark at the top right; a sheet without one has none.
 */
export function sheetFrame(paper, kick, title, { name = true, shape = null } = {}) {
    const [W, H] = PAPER[paper];
    const p = el('div', 'pkp-page');
    p.style.width = mm(W);
    p.style.height = mm(H);
    const head = el('header', 'pkp-head');
    const left = el('div', 'pkp-head-l');
    left.append(el('span', 'pkp-kick', kick), el('div', 'pkp-title', title));
    head.append(left);
    if (shape) {
        const g = svg('svg', { viewBox: '0 0 13 13', width: mm(13), height: mm(13), class: 'pkp-mark', 'aria-hidden': 'true' });
        g.append(shapeAt(shape, 0, 0, 13));
        head.append(g);
    }
    p.append(head);
    if (name) {
        const line = el('div', 'pkp-name');
        line.append(el('span', '', 'Name'), el('span', '', 'Date'));
        p.append(line);
    }
    const body = el('div', 'pkp-body');
    p.append(body, el('footer', 'pkp-credit', 'hatpakha.com'));
    return { p, body, W, bh: H - 18 - (name ? 10 : 0) - 8 };
}
/** the line that says what to do; returns the room it takes (mm) */
export const say = (body, text) => { body.append(el('p', 'pkp-say', text)); return 9; };

/** The maze, with the shape at its way in and its way out; `path` (the way through) is drawn in grey when given. */
export function mazeBody(body, W, room, { maze, path = null, stroke = 0.8, shape }) {
    const mark = 13;   // room above and below the maze for the start and finish shapes
    const U = Math.min((W - 2) / maze.cols, (room - 2 * mark - 4) / maze.rows);
    const w = maze.cols * U + 2;
    const hgt = maze.rows * U + 2 * mark;
    const s = svg('svg', { viewBox: `0 0 ${r2(w)} ${r2(hgt)}`, width: mm(r2(w)), height: mm(r2(hgt)), class: 'pkp-center' });
    const X = (c) => r2(1 + c * U);
    const Y = (r) => r2(mark + r * U);
    if (path) {
        const pts = [[X(maze.entry[1] + 0.5), Y(0) - 2], ...path.map(([r, c]) => [X(c + 0.5), Y(r + 0.5)]), [X(maze.exit[1] + 0.5), Y(maze.rows) + 2]];
        s.append(svg('polyline', { points: pts.map((q) => q.join(',')).join(' '), fill: 'none', stroke: '#8a9299', 'stroke-width': r2(Math.max(U * 0.3, 1.2)), 'stroke-linejoin': 'round', 'stroke-linecap': 'round' }));
    }
    s.append(svg('path', { d: mazeWalls(maze).map(([x1, y1, x2, y2]) => `M${X(x1)} ${Y(y1)}L${X(x2)} ${Y(y2)}`).join(''), fill: 'none', stroke: INK, 'stroke-width': stroke, 'stroke-linecap': 'square' }));
    const size = mark - 3;
    const text = (x, y, anchor, t) => svg('text', { x: r2(x), y: r2(y), 'text-anchor': anchor, 'font-size': 4.2, 'font-weight': 800, 'font-family': FONT, 'letter-spacing': 0.3, fill: INK }, t);
    const sx = X(maze.entry[1] + 0.5);
    const fx = X(maze.exit[1] + 0.5);
    const half = size / 2;
    // the shapes stay inside the drawing, whatever the size of a square
    const inX = (x) => Math.min(Math.max(x - half, 0.5), w - size - 0.5);
    s.append(shapeAt(shape, inX(sx), 1, size), text(inX(sx) + size + 2.5, 1 + half + 1.5, 'start', 'START'));
    s.append(shapeAt(shape, inX(fx), hgt - size - 1, size), text(inX(fx) - 2.5, hgt - half + 0.5, 'end', 'FINISH'));
    body.append(s);
}

/**
 * A color-by-number picture (a key and rows of digits) with its key under it. numbers: false gives the same grid with
 * no numbers and no outlines, and the key as lines to write on, for a child's own picture.
 */
export function colorBody(body, W, room, pic, { numbers = true } = {}) {
    const rows = pic.rows;
    const n = rows.length;
    const cols = rows[0].length;
    const white = Object.keys(pic.key).filter((k) => pic.key[k] === 'white');
    const keyH = 24;
    const U = Math.min((W - 2) / cols, (room - keyH - 6) / n, 9.6);
    const s = svg('svg', { viewBox: `-1 -1 ${cols * 10 + 2} ${n * 10 + 2}`, width: mm(r2(cols * U + 0.2 * U)), height: mm(r2(n * U + 0.2 * U)), class: 'pkp-center' });
    let thin = '';
    let thick = '';
    for (let r = 0; r < n; r++) {
        for (let c = 0; c < cols; c++) {
            const d = rows[r][c];
            if (numbers && !white.includes(d)) s.append(svg('text', { x: c * 10 + 5, y: r * 10 + 5, dy: '0.36em', 'text-anchor': 'middle', 'font-size': 5.2, 'font-family': FONT, 'font-weight': 600, fill: '#3b4750' }, d));
            // a heavier line where two colors meet, so the picture's parts are easy to follow with a crayon
            if (c < cols - 1) { if (numbers && rows[r][c + 1] !== d) thick += `M${c * 10 + 10} ${r * 10}v10`; else thin += `M${c * 10 + 10} ${r * 10}v10`; }
            if (r < n - 1) { if (numbers && rows[r + 1][c] !== d) thick += `M${c * 10} ${r * 10 + 10}h10`; else thin += `M${c * 10} ${r * 10 + 10}h10`; }
        }
    }
    s.prepend(svg('path', { d: thin, fill: 'none', stroke: numbers ? '#9aa3a9' : '#6b7379', 'stroke-width': numbers ? 0.3 : 0.4 }));
    if (thick) s.append(svg('path', { d: thick, fill: 'none', stroke: INK, 'stroke-width': 0.8, 'stroke-linecap': 'square' }));
    s.append(svg('rect', { x: 0, y: 0, width: cols * 10, height: n * 10, fill: 'none', stroke: INK, 'stroke-width': 1.1 }));
    const key = el('ul', numbers ? 'pkp-key' : 'pkp-key pkp-key-blank');
    for (const [d, name] of Object.entries(pic.key)) {
        if (numbers && name === 'white') continue;
        const li = el('li');
        li.append(el('b', '', d), el('span', '', numbers ? name : ''));
        key.append(li);
    }
    body.append(s, key);
    if (numbers && white.length) body.append(el('p', 'pkp-small', 'Leave the empty squares white.'));
}

/** The scramble list: [[word, mixed], ...], each with a line to write on; `bank` adds the word box under it. */
export function scrambleBody(body, room, mixed, bank) {
    const rowH = Math.min(21, (room - (bank ? 30 : 4)) / mixed.length);
    const list = el('ol', 'pkp-mix');
    list.style.setProperty('--row', mm(r2(rowH)));
    if (rowH < 13) list.classList.add('is-tight');
    for (const [, s] of mixed) {
        const li = el('li');
        li.append(el('b', '', [...s].join(' ')), el('i'));
        list.append(li);
    }
    body.append(list);
    if (bank) {
        const b = el('div', 'pkp-box');
        b.append(el('p', 'pkp-h', 'Word box'), el('p', 'pkp-boxwords', mixed.map(([w]) => w).sort().join('   ')));
        body.append(b);
    }
}

/** The scramble's answers: each mixed word beside the word it was. */
export function scrambleAnswers(body, mixed) {
    const list = el('ol', 'pkp-answers');
    for (const [w, s] of mixed) {
        const li = el('li');
        li.append(el('span', '', [...s].join(' ')), el('b', '', w));
        list.append(li);
    }
    body.append(list);
}

/** Put a sheet into a box on the screen, scaled to the box's width; returns the function that scales it again. */
export function fitInto(box, pg) {
    const wrap = el('div', 'pk-fit');
    wrap.append(pg);
    box.replaceChildren(wrap);
    const scale = () => {
        const k = (box.clientWidth || 1) / (parseFloat(pg.style.width) * PX);
        pg.style.transform = `scale(${k})`;
        wrap.style.height = `${parseFloat(pg.style.height) * PX * k}px`;
    };
    scale();
    return scale;
}
