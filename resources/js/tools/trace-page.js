// Tracing sheets (App\Support\TracingSheets; views in resources/views/trace): alphabet and letter pages, numbers,
// pre-writing lines, Hindi varnamala, Bengali alphabet. The sizes and places are worked out in ./trace.js (pure, checked
// by tests/js/trace.check.mjs); this file draws them as SVG inside the activity packs' sheet frame (./pack-sheets.js,
// look: resources/css/tools/packs.css and trace.css) and wires the controls. The JSON block on the page holds the letters
// and the words printed on the sheet; nothing is typed by the reader and nothing is sent anywhere.
import '../../css/tools/packs.css';
import '../../css/tools/trace.css';
import { PAPER, FONT, INK, el, svg, sheetFrame, say, fitInto, r2 } from './pack-sheets.js';
import { shape, singlePage, rowPages, patternPages, countDots, pen, findGrid, writeRows, tenFrame, NUMBER_WORDS, LINES, BANDS } from './trace.js';
import { fitToPaper } from './sheet-fit.js';

const SOFT = '#4D5A63';
const DOT = '#3f4850';
// a pair of scissors in a 10 x 10 box, the blades pointing right: two round handles and two crossed blades
const SCISSORS = 'M0.6 7.6a1.6 1.6 0 1 0 3.2 0a1.6 1.6 0 1 0 -3.2 0M0.6 2.4a1.6 1.6 0 1 0 3.2 0a1.6 1.6 0 1 0 -3.2 0M3.5 6.7L10 2.8M3.5 3.3L10 7.2';
const LINE = '#8a9299';

// the words on the sheet and under the preview: English, and Bengali for the Bengali-language page
const T = {
    en: {
        name: 'Name', date: 'Date', page: (i, n) => `Page ${i} of ${n}`, pages: (n) => `${n} ${n === '1' ? 'page' : 'pages'}`, print: (n) => `Print ${n} ${n === '1' ? 'page' : 'pages'}`,
        paper: { letter: 'US Letter', a4: 'A4' }, none: 'Choose at least one to print.', nothing: 'Nothing chosen',
        printAll: (n) => `Print all (${n} ${n === '1' ? 'sheet' : 'sheets'})`, infoPack: 'The whole set, one sheet each. Black and white.',
        preview: (i, label) => `Preview of page ${i}: ${label}`,
        sayLatin: 'Start at the big dot. Trace the dotted letters, then write your own on the empty lines.',
        sayLatinRows: 'Look at the dark letter, trace the dotted ones, then write it yourself to the end of the line.',
        sayNumber: 'Count the dots. Trace the number and its name, then write your own.',
        sayNumberRows: 'Count the dots, trace the number, then trace its name.',
        sayFont: 'Look at the dark letter. Trace over the dotted letters, then write your own on the empty lines.',
        sayFontRows: 'Look at the dark letter, trace the dotted ones, then write it yourself to the end of the line.',
        sayTable: 'Read each line aloud, then trace over the dotted letters.',
        sayMixed: 'Start at each dot and follow the dotted line the way the arrow points.',
        sayCut: 'Cut along each dashed line, from the scissors to the dot.',
        letter: (x) => `Letter ${x}`, number: (x) => `Number ${x}`, of: (a, b) => `${a} (${b})`,
        infoSingle: (what, lines, blank) => `One ${what} to a page: a large model, ${lines - blank} ${lines - blank === 1 ? 'line' : 'lines'} to trace${blank ? ` and ${blank} to write alone` : ''}. Black and white.`,
        infoRows: (what, n, lines) => `${n} ${what}, ${lines} to a page: a dark model, dotted copies, then room to write. Black and white.`,
        infoTable: (n, lines) => `${n} rows, ${lines} to a page, every letter dotted. Black and white.`,
        infoPattern: (n, lines) => `${n} ${n === 1 ? 'pattern' : 'patterns'}, ${lines} rows to a page, each with a start dot and an arrow. Black and white.`,
        infoCut: (n, lines) => `${n} ${n === 1 ? 'kind' : 'kinds'} of line, ${lines} strips to a page. An adult cuts the strips apart first.`,
        infoOne: (list) => `${list.join(', ')}. Black and white.`,
        what: { latin: ['letter', 'letters'], numbers: ['number', 'numbers'], font: ['letter', 'letters'] },
    },
    bn: {
        name: 'নাম', date: 'তারিখ', page: (i, n) => `পাতা ${i} / ${n}`, pages: (n) => `${n}টি পাতা`, print: (n) => `${n}টি পাতা ছাপুন`,
        paper: { letter: 'US Letter', a4: 'A4' }, none: 'ছাপার জন্য অন্তত একটা বেছে নিন।', nothing: 'কিছু বাছা হয়নি',
        printAll: (n) => `সব ছাপুন (${n}টি পাতা)`, infoPack: 'পুরো সেট, প্রতিটির একটি করে পাতা। সাদা-কালো।',
        preview: (i, label) => `${i} নম্বর পাতার নমুনা: ${label}`,
        sayFont: 'গাঢ় অক্ষরটা দেখো। ফুটকি-অক্ষরের ওপর পেনসিল বোলাও, তারপর ফাঁকা লাইনে নিজে লেখো।',
        sayFontRows: 'গাঢ় অক্ষরটা দেখো, ফুটকি-অক্ষরে পেনসিল বোলাও, তারপর লাইনের শেষ পর্যন্ত নিজে লেখো।',
        sayTable: 'প্রতিটা লাইন জোরে পড়ো, তারপর ফুটকি-অক্ষরে পেনসিল বোলাও।',
        letter: (x) => x, number: (x) => x, of: (a, b) => `${a} (${b})`,
        infoSingle: (what, lines, blank, num) => `এক পাতায় একটা ${what}: বড় নমুনা, বোলানোর ${num(lines - blank)}টি লাইন${blank ? `, নিজে লেখার ${num(blank)}টি` : ''}। সাদা-কালো।`,
        infoRows: (what, n, lines) => `${n}টি ${what}, পাতায় ${lines}টি করে: গাঢ় নমুনা, ফুটকি-অক্ষর, তারপর নিজে লেখার জায়গা। সাদা-কালো।`,
        infoTable: (n, lines) => `${n}টি লাইন, পাতায় ${lines}টি করে। সাদা-কালো।`,
        what: { font: ['অক্ষর', 'অক্ষর'] },
    },
};

export function init(root, h) {
    const $ = (s) => root.querySelector(s);
    const $$ = (s) => [...root.querySelectorAll(s)];
    const data = JSON.parse($('[data-tr-data]').textContent);
    const t = T[data.lang] ?? T.en;
    const num = (n) => (data.lang === 'bn' ? h.bn(n) : String(n));
    // D471: the full pack (/printables/pack/…): every item of every set once, with the page's starting options; only
    // the paper is chosen there, and only the paper is remembered
    const pack = data.pack === true;
    const KEY = pack ? 'hp.trace.pack' : `hp.trace.${data.key}`;
    const saved = pack ? { paper: (h.store.get(KEY, {}) || {}).paper } : (h.store.get(KEY, {}) || {});
    const kind = data.kind;
    const band = kind === 'numbers' ? 'latin' : kind;       // how a row is built (trace.js BANDS)
    const sets = data.sets ?? [];
    const radio = (name) => $$(`input[name="${name}"]`);
    const pick = (name, value, fallback) => (radio(name).some((r) => r.value === value) ? value : fallback);
    const first = (name) => radio(name).find((r) => r.defaultChecked)?.value ?? radio(name)[0]?.value ?? null;

    const st = {
        paper: saved.paper === 'a4' || saved.paper === 'letter' ? saved.paper : (first('tr-paper') ?? 'letter'),
        set: sets.some((s) => s.key === saved.set) ? saved.set : (first('tr-set') ?? sets[0]?.key ?? null),
        off: saved.off && typeof saved.off === 'object' ? saved.off : {},   // set key => the items left out
        cas: pick('tr-case', saved.cas, first('tr-case') ?? 'both'),
        layout: pick('tr-layout', saved.layout, first('tr-layout') ?? 'single'),
        lines: Math.min(LINES.max, Math.max(LINES.min, Math.round(+saved.lines) || +($('[data-tr-lines]')?.value ?? data.packLines ?? 6))),
        blank: [0, 1, 2, 3].includes(saved.blank) ? saved.blank : +(first('tr-blank') ?? (pack && kind === 'pattern' ? 0 : 2)),
        guide: pick('tr-guide', saved.guide, first('tr-guide') ?? 'lines'),
        style: pick('tr-style', saved.style, first('tr-style') ?? 'outline'),
        words: saved.words !== false,
        sheets: saved.sheets && typeof saved.sheets === 'object' ? saved.sheets : {},   // on a one-letter or one-number page: sheet key => false when unticked
        view: 0,
    };
    const stack = $('[data-tr-box]');
    const front = $('[data-tr-preview]');
    const msg = $('[data-tr-msg]');
    let scaler = null;

    // ---------- measuring a font (Devanagari, Bengali) ----------
    // The letters hang from their headline, so the writing space is headline-to-baseline: measured once from the sample
    // letter (क, ক), whose top is the headline. Works with whatever font the reader's device gives for the script.
    const ctx = kind === 'font' ? document.createElement('canvas').getContext('2d') : null;
    let head = 0.66;
    const widths = new Map();
    const fontCss = () => `${data.weight} 100px ${data.font}`;
    function measureFont() {
        widths.clear();
        ctx.font = fontCss();
        const m = ctx.measureText(data.sample);
        const a = (m.actualBoundingBoxAscent || 0) / 100;
        head = a > 0.4 && a < 1 ? a : 0.66;
    }
    const fontWidth = (text, S) => {
        if (!widths.has(text)) { ctx.font = fontCss(); widths.set(text, ctx.measureText(text).width / 100); }
        return (widths.get(text) * S) / head;
    };
    const latinWidth = (text, S) => (shape(text).width * S) / 100;
    const width = kind === 'font' ? fontWidth : latinWidth;

    // ---------- drawing ----------
    const paths = new Map();   // a word's strokes as path data at a size, made once
    function latinPath(text, S) {
        const key = `${text}|${r2(S)}`;
        if (!paths.has(key)) {
            const sh = shape(text);
            const k = S / 100;
            const P = ([x, y]) => `${r2(x * k)} ${r2(y * k)}`;
            const circle = ([x, y], r) => `M${r2(x * k - r)} ${r2(y * k)}a${r} ${r} 0 1 0 ${r2(2 * r)} 0a${r} ${r} 0 1 0 ${r2(-2 * r)} 0`;
            const p = pen(S);
            paths.set(key, {
                line: sh.strokes.map((s) => 'M' + s.map(P).join('L')).join(''),
                dots: sh.dots.map((d) => circle(d, r2(S * 0.045))).join(''),
                starts: sh.starts.map((d) => circle(d, r2(p.start))).join(''),
            });
        }
        return paths.get(key);
    }
    /** a word in the stroke letters at (x, base): 'solid', or 'trace' (dots along each stroke and a big dot where each letter starts) */
    function latin(g, text, x, base, S, mode, starts = true) {
        const d = latinPath(text, S);
        const p = pen(S);
        const at = svg('g', { transform: `translate(${r2(x)} ${r2(base)})` });
        if (mode === 'solid') {
            at.append(svg('path', { d: d.line, fill: 'none', stroke: INK, 'stroke-width': r2(p.stroke), 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }));
            if (d.dots) at.append(svg('path', { d: d.dots, fill: INK }));
        } else {
            at.append(svg('path', { d: d.line, fill: 'none', stroke: DOT, 'stroke-width': r2(p.dot * 2), 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'stroke-dasharray': `0.01 ${r2(p.step)}` }));
            if (d.dots) at.append(svg('path', { d: d.dots, fill: DOT }));
        }
        if (starts && d.starts) at.append(svg('path', { d: d.starts, fill: INK, stroke: '#fff', 'stroke-width': mode === 'solid' ? r2(p.start * 0.5) : 0 }));
        g.append(at);
    }
    /** a letter or word of the script's font at (x, base): solid, a dotted outline, or light gray to write over */
    function font(g, text, x, base, S, mode) {
        const attrs = { x: r2(x), y: r2(base), 'font-family': data.font, 'font-size': r2(S / head), 'font-weight': data.weight, lang: data.script };
        if (mode === 'solid') Object.assign(attrs, { fill: INK });
        else if (st.style === 'gray') Object.assign(attrs, { fill: '#c4c8cc' });
        // the outline is painted first and the white inside over it, so where two parts of a letter overlap (a matra on
        // its consonant, the halves of a conjunct) no line shows inside the shape
        else Object.assign(attrs, { fill: '#fff', stroke: '#2b3238', 'stroke-width': r2(Math.max(0.6, S * 0.055)), 'stroke-dasharray': `${r2(Math.max(0.7, S * 0.07))} ${r2(Math.max(0.6, S * 0.055))}`, 'stroke-linejoin': 'round', 'paint-order': 'stroke' });
        g.append(svg('text', attrs, text));
    }
    const draw1 = kind === 'font' ? font : latin;
    const label = (g, x, y, text, size = 3.6, extra = {}) => g.append(svg('text', { x: r2(x), y: r2(y), 'font-family': FONT, 'font-size': size, fill: SOFT, ...extra }, text));

    /** the handwriting lines of one row */
    function guides(g, W, row, kindOf = band) {
        if (st.guide === 'none') return;
        const b = BANDS[kindOf];
        const ln = (y, extra = {}) => g.append(svg('line', { x1: 0, y1: r2(y), x2: W, y2: r2(y), stroke: LINE, 'stroke-width': 0.3, ...extra }));
        const dash = { 'stroke-dasharray': '2 1.6' };
        if (kindOf === 'latin') {
            if (st.guide !== 'base') { ln(row.top); ln((row.top + row.base) / 2, dash); }
            ln(row.base, { stroke: INK, 'stroke-width': 0.4 });
        } else if (kindOf === 'font') {
            if (st.guide === 'four') { ln(row.top - b.above * row.S * 0.82, { 'stroke-width': 0.2 }); ln(row.base + b.below * row.S * 0.82, { 'stroke-width': 0.2 }); }
            ln(row.top, { stroke: INK, 'stroke-width': 0.35 });
            ln(row.base, dash);
        } else {
            ln(row.top - 1, { 'stroke-width': 0.25 });
            ln(row.base + 1, { 'stroke-width': 0.25 });
        }
    }
    const body = (W, H) => svg('svg', { viewBox: `0 0 ${W} ${H}`, width: `${W}mm`, height: `${H}mm`, class: 'trp-body' });
    function frame(title, sayText) {
        const fr = sheetFrame(st.paper, data.kick, title);
        const [nameEl, dateEl] = fr.p.querySelectorAll('.pkp-name span');
        nameEl.textContent = t.name;
        dateEl.textContent = t.date;
        if (data.lang === 'bn') fr.p.lang = 'bn';
        say(fr.body, sayText);
        return fr;
    }
    const dotsAt = (g, block, x, y) => block.pts.forEach(([dx, dy]) => g.append(svg('circle', { cx: r2(x + dx), cy: r2(y + dy), r: r2(block.r), fill: INK })));
    const dotR = (S) => Math.min(1.5, S * 0.11);

    // ---------- what is chosen ----------
    const currentSet = () => sets.find((s) => s.key === st.set) ?? sets[0];
    const offKey = () => (kind === 'pattern' ? 'p' : currentSet().key);
    const chosen = (seen = null) => {
        const s = currentSet();
        const off = new Set(st.off[s.key] ?? []);
        return s.items.filter((it) => !off.has(it.t) && !(seen && !s.table && (seen.has(it.t) || !seen.add(it.t))));   // in a pack an item met in an earlier set is not drawn twice
    };
    const isTable = () => Boolean(currentSet()?.table);
    const layout = () => (data.only ? 'single' : isTable() ? 'rows' : st.layout);

    /** an item as the layouts want it: what the rows repeat, the model, the word line */
    function shaped(it) {
        if (kind === 'latin') {
            const U = it.t, l = it.t.toLowerCase();
            const units = st.cas === 'cap' ? [U] : st.cas === 'small' ? [l] : [U, l, U + l];
            const model = st.cas === 'cap' ? U : st.cas === 'small' ? l : U + l;
            return { ...it, units, model, word: it.word ?? null, title: t.letter(model) };
        }
        if (kind === 'numbers') {
            const w = NUMBER_WORDS[+it.t];
            return { ...it, units: [it.t], model: it.t, word: [w, w, w, w], dots: +it.t, name: w, title: t.of(t.number(it.t), w) };
        }
        return { ...it, units: [it.t], model: it.t, word: it.word ? [it.word, it.word, it.word, it.word] : null, title: it.roman ? t.of(it.t, it.roman) : it.t };
    }

    function singleSheet(it) {
        const lay = singlePage({ kind: band, item: it, width, paper: st.paper, lines: st.lines, blank: st.blank, words: st.words });
        const { p, body: box } = frame(it.title, kind === 'numbers' ? t.sayNumber : kind === 'font' ? t.sayFont : t.sayLatin);
        const s = body(lay.W, lay.H);
        const m = lay.model;
        // the model: its own lines, as wide as the letter and a little more, then what goes with it
        const mw = m.w + 8;
        const lines = svg('g', { transform: `translate(${r2(m.x - 4)} 0)` });
        guides(lines, r2(mw), m);
        s.append(lines);
        draw1(s, m.text, m.x, m.base, m.S, 'solid');
        let x = m.x + mw + 6;
        if (kind === 'numbers') {
            const block = countDots(it.dots, 2.3, 5);
            dotsAt(s, block, x, m.base - block.h);
            x += block.w + 10;
            const ws = Math.min(11, ((lay.W - x - 4) / shape(it.name).width) * 100);
            latin(s, it.name, x, m.base, ws, 'solid', false);
        } else if (kind === 'latin' && it.word && st.words) {
            let wx = x + 2;
            it.word.forEach((w) => { latin(s, w, wx, m.base, 8, 'solid', false); wx += (shape(w).width * 8) / 100 + 9; });
        } else if (kind === 'font') {
            // one line of small notes (how it is read, the sign's name, what a conjunct is made of), the word under it
            let nx = x;
            if (it.roman) { label(s, nx, m.top + 4, it.roman, 5.2, { 'font-weight': 700 }); nx += it.roman.length * 3 + 6; }
            for (const small of [it.name, it.made]) if (small) { font(s, small, nx, m.top + 4, 3.4, 'solid'); nx += fontWidth(small, 3.4) + 6; }
            if (it.word) font(s, it.word[0], x, m.base, 7.5, 'solid');
        }
        for (const row of lay.rows) {
            guides(s, lay.W, row);
            for (const c of row.cells) draw1(s, c.text, c.x, row.base, row.S, 'trace', row.kind !== 'word');
        }
        box.append(s);
        return p;
    }

    const heading = (s, y, text) => s.append(svg('text', { x: 0, y: r2(y), 'font-family': FONT, 'font-size': 4.6, 'font-weight': 700, fill: INK }, text));
    const seedOf = (text) => [...text].reduce((a, ch) => a * 31 + ch.codePointAt(0), 7);

    /** a letter page's second sheet: the letter hidden among others, to find and circle */
    function findSheet(it) {
        const U = it.t, l = U.toLowerCase();
        const targets = st.cas === 'cap' ? [U] : st.cas === 'small' ? [l] : [U, l];
        const abc = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        const pool = [...(st.cas === 'small' ? '' : abc), ...(st.cas === 'cap' ? '' : abc.toLowerCase())];
        const { p, body: box, W, bh } = sheetOf(`Find the Letter ${U}`, `Circle every ${targets.join(' and every ')}. Then count how many you found.`);
        const H = bh - 9;
        const s = body(W, H);
        const rows = 6, cols = 6;
        const grid = findGrid({ targets, pool, rows, cols, seed: seedOf(U + st.cas) });
        const gh = H - 22;
        const S = Math.min(16, (gh / rows) * 0.5);
        grid.cells.forEach((line, r) => line.forEach((ch, c) => {
            const w = latinWidth(ch, S);
            latin(s, ch, (W / cols) * (c + 0.5) - w / 2, (gh / rows) * (r + 0.5) + S * 0.4, S, 'solid', false);
        }));
        heading(s, H - 6, 'How many did you find?');
        s.append(svg('rect', { x: 58, y: r2(H - 15), width: 22, height: 13, rx: 1.5, fill: 'none', stroke: INK, 'stroke-width': 0.5 }));
        box.append(s);
        return p;
    }

    /** a letter page's third sheet: one model at the start of each line, the rest for the child */
    function writeSheet(it) {
        const lay = writeRows({ kind: 'latin', units: it.units, paper: st.paper, lines: st.lines });
        const { p, body: box } = frame(`Write the Letter ${it.t}`, 'Write the letter along every line. The first one on each line shows you how.');
        const s = body(lay.W, lay.H);
        for (const row of lay.rows) {
            guides(s, lay.W, row);
            latin(s, row.text, lay.x, row.base, row.S, 'solid');
        }
        box.append(s);
        return p;
    }

    /** a number page's second sheet: find the numeral, circle that many shapes, fill a ten frame */
    function countSheet(it) {
        const n = +it.t;
        const { p, body: box, W, bh } = sheetOf(`Count to ${n}`, `Find the number ${n}, count ${n} shapes, then show ${n} in the ten frame.`);
        const H = bh - 9;
        const s = body(W, H);
        const u = (H - 12) / 100;   // the sheet's three parts share the height: 30, 40 and 30 parts
        // 1. the numeral among others
        heading(s, 5, `Circle every ${n}.`);
        const grid = findGrid({ targets: [String(n)], pool: ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10'], rows: 2, cols: 8, seed: seedOf(`n${n}`) });
        const S1 = Math.min(13, u * 9);
        grid.cells.forEach((line, r) => line.forEach((ch, c) => {
            const w = latinWidth(ch, S1);
            latin(s, ch, (W / 8) * (c + 0.5) - w / 2, 9 + u * 13 * (r + 1) - u * 2, S1, 'solid', false);
        }));
        // 2. rows of twelve shapes
        const y2 = 12 + u * 30;
        heading(s, y2, `Circle ${n} ${n === 1 ? 'shape' : 'shapes'} in each row.`);
        const size = Math.min(11, u * 8.5);
        const shapes = [
            (cx, cy, r) => svg('circle', { cx: r2(cx), cy: r2(cy), r: r2(r) }),
            (cx, cy, r) => svg('path', { d: `M${r2(cx)} ${r2(cy - r)}L${r2(cx + r)} ${r2(cy + r * 0.8)}L${r2(cx - r)} ${r2(cy + r * 0.8)}Z` }),
            (cx, cy, r) => svg('rect', { x: r2(cx - r * 0.88), y: r2(cy - r * 0.88), width: r2(r * 1.76), height: r2(r * 1.76) }),
        ];
        const g2 = svg('g', { fill: 'none', stroke: INK, 'stroke-width': 0.5, 'stroke-linejoin': 'round' });
        for (let r = 0; r < 3; r++) for (let c = 0; c < 12; c++) g2.append(shapes[r]((W / 12) * (c + 0.5), y2 + 4 + u * 11.5 * (r + 0.5), size / 2));
        s.append(g2);
        // 3. the ten frames: one filled, one to fill
        const y3 = 12 + u * 72;
        heading(s, y3, `Draw ${n} ${n === 1 ? 'dot' : 'dots'} in the empty ten frame.`);
        const cell = Math.min(15, (u * 22) / 2, (W - 20) / 10.6);
        [0, 1].forEach((k) => {
            const x0 = k === 0 ? 2 : W - 2 - cell * 5;
            const g3 = svg('g', { fill: 'none', stroke: INK, 'stroke-width': 0.6 });
            for (const [c, r, on] of tenFrame(n)) {
                g3.append(svg('rect', { x: r2(x0 + c * cell), y: r2(y3 + 4 + r * cell), width: r2(cell), height: r2(cell) }));
                if (on && k === 0) g3.append(svg('circle', { cx: r2(x0 + (c + 0.5) * cell), cy: r2(y3 + 4 + (r + 0.5) * cell), r: r2(cell * 0.3), fill: INK, stroke: 'none' }));
            }
            s.append(g3);
        });
        box.append(s);
        return p;
    }
    /** a sheet with its instruction line; the body's room is what trace.js BODY says */
    function sheetOf(title, sayText) {
        const fr = frame(title, sayText);
        return { ...fr, bh: fr.bh };
    }

    function rowsSheet(title, pageRows, W, H, sayText) {
        const { p, body: box } = frame(title, sayText);
        const s = body(W, H);
        for (const row of pageRows) {
            guides(s, W, row);
            for (const c of row.cells) draw1(s, c.text, c.x, row.base, row.S, c.solid ? 'solid' : 'trace', !c.solid);
            if (row.dots) { const block = countDots(row.dots.n, dotR(row.S), 10); dotsAt(s, block, row.dots.x, (row.top + row.base) / 2 - block.h / 2); }
            if (row.word) latin(s, row.word.text, row.word.x, row.base, row.S, 'trace', false);
        }
        box.append(s);
        return p;
    }

    function patternSheet(pg, W, H, title) {
        const one = pg.pattern ? data.patterns[pg.pattern] : null;
        const { p, body: box } = frame(title, one ? one[2] : data.cut ? t.sayCut : t.sayMixed);
        const s = body(W, H);
        const P = (q) => `${r2(q[0])} ${r2(q[1])}`;
        for (const row of pg.rows) {
            if (!data.cut) guides(s, W, row, 'pattern');
            const at = svg('g', { transform: `translate(0 ${r2(row.base)})` });
            const w = Math.max(0.8, row.S * 0.04);
            if (data.cut) {
                // a strip to cut: a thin solid line where the adult cuts the strips apart, the dashed line for the child,
                // a pair of scissors where the cut begins and a dot where it ends
                if (row.top > 1) s.append(svg('line', { x1: 0, y1: r2(row.top), x2: W, y2: r2(row.top), stroke: LINE, 'stroke-width': 0.25 }));
                at.append(svg('path', { d: row.strokes.map((one2) => 'M' + one2.map(P).join('L')).join(''), fill: 'none', stroke: INK, 'stroke-width': 0.6, 'stroke-linejoin': 'round', 'stroke-dasharray': '2.6 1.8' }));
                const snips = row.pattern === 'snips';
                const k = Math.min(1, row.S / 30);
                const first = row.strokes[0][0];
                at.append(svg('path', { d: SCISSORS, transform: `translate(${r2(snips ? 1 : Math.max(0.5, first[0] - 10.5 * k))} ${r2(snips ? -row.S + 2 : first[1] - 5 * k)}) scale(${r2(k)})`, fill: 'none', stroke: INK, 'stroke-width': r2(0.55 / k), 'stroke-linecap': 'round' }));
                for (const stroke of row.strokes) at.append(svg('circle', { cx: r2(stroke.at(-1)[0]), cy: r2(stroke.at(-1)[1]), r: 1, fill: INK }));
                s.append(at);
                continue;
            }
            if (!row.faint) at.append(svg('path', { d: row.strokes.map((one2) => 'M' + one2.map(P).join('L')).join(''), fill: 'none', stroke: DOT, 'stroke-width': r2(w), 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'stroke-dasharray': `0.01 ${r2(w * 2.4)}` }));
            for (const stroke of row.strokes) {
                at.append(svg('circle', { cx: r2(stroke[0][0]), cy: r2(stroke[0][1]), r: r2(Math.max(1.1, row.S * 0.05)), fill: INK }));
                if (row.faint) continue;
                // the arrow: at the end of an open stroke; a little after the start of a closed one (a circle)
                const closed = Math.hypot(stroke[0][0] - stroke.at(-1)[0], stroke[0][1] - stroke.at(-1)[1]) < 1;
                const k = closed ? Math.max(2, Math.round(stroke.length * 0.14)) : stroke.length - 1;
                const [a, b] = [stroke[k - 1], stroke[k]];
                const ang = Math.atan2(b[1] - a[1], b[0] - a[0]);
                const len = Math.max(1.8, row.S * 0.09);
                const wing = (da) => [b[0] - len * Math.cos(ang + da), b[1] - len * Math.sin(ang + da)];
                at.append(svg('path', { d: `M${P(wing(0.5))}L${P(b)}L${P(wing(-0.5))}`, fill: 'none', stroke: INK, 'stroke-width': 0.5, 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }));
            }
            s.append(at);
        }
        box.append(s);
        return p;
    }

    // ---------- the pages, in the order they print: [[what it is, a function that draws it], ...] ----------
    function pages() {
        if (kind === 'pattern') {
            const list = Object.keys(data.patterns).filter((k) => !(st.off.p ?? []).includes(k));
            const lay = patternPages({ patterns: list, single: st.layout === 'single', paper: st.paper, lines: st.lines, blank: st.layout === 'single' && !data.cut ? st.blank : 0, band: data.cut ? 'cut' : 'pattern' });
            return lay.pages.map((pg, i) => {
                const title = pg.pattern ? data.patterns[pg.pattern][0] : `${data.cut ? 'Lines to Cut' : 'Lines and Patterns'}${lay.pages.length > 1 ? ` (${i + 1})` : ''}`;
                return [title, () => patternSheet(pg, lay.W, lay.H, title)];
            });
        }
        if (!pack) return setPages();
        // the pack: every set in turn (numbers 1 to 10 and 11 to 20 are in "1 to 20" too: each number once)
        const keep = st.set;
        const seen = new Set();
        const all = [];
        for (const s of sets) { st.set = s.key; all.push(...setPages(seen)); }
        st.set = keep;
        return all;
    }
    function setPages(seen = null) {
        const items = chosen(seen).map(shaped);
        if (!items.length) return [];
        if (data.only) {
            const it = items[0];
            const all = kind === 'latin'
                ? [['trace', it.title, () => singleSheet(it)], ['find', `Find the Letter ${it.t}`, () => findSheet(it)], ['write', `Write the Letter ${it.t}`, () => writeSheet(it)]]
                : [['trace', it.title, () => singleSheet(it)], ['count', `Count to ${it.t}`, () => countSheet(it)]];
            return all.filter(([k]) => st.sheets[k] !== false).map(([, name, build]) => [name, build]);
        }
        if (layout() === 'single') return items.map((it) => [it.title, () => singleSheet(it)]);
        const set = currentSet();
        const table = isTable();
        const lay = rowPages({
            kind: band, paper: st.paper, lines: st.lines, width,
            items: items.map((it) => (table ? { model: it.t, cells: it.cells } : { model: it.model, dots: it.dots ?? null, word: kind === 'numbers' ? it.name : null })),
            dotW: (n, S) => countDots(n, dotR(S), 10).w,
        });
        const name = set.title ?? set.label;
        const sayText = table ? t.sayTable : kind === 'numbers' ? t.sayNumberRows : kind === 'font' ? t.sayFontRows : t.sayLatinRows;
        return lay.pages.map((pg, i) => {
            const title = lay.pages.length > 1 ? `${name} (${num(i + 1)})` : name;
            return [title, () => rowsSheet(title, pg.rows, lay.W, lay.H, sayText)];
        });
    }

    function info(list0 = []) {
        if (pack) return t.infoPack;
        if (data.only) return t.infoOne(list0.map(([name]) => name));
        if (data.cut) return t.infoCut(Object.keys(data.patterns).length - (st.off.p ?? []).length, st.lines);
        if (kind === 'pattern') return t.infoPattern(Object.keys(data.patterns).length - (st.off.p ?? []).length, st.lines);
        const list = chosen();
        const what = t.what[kind];
        if (isTable()) return t.infoTable(num(list.length), num(st.lines));
        if (layout() === 'single') {
            const wordLine = st.words && list.some((it) => shaped(it).word) ? 1 : 0;
            const blank = Math.max(0, Math.min(st.blank, st.lines - 1 - wordLine));
            return t.infoSingle(what[0], st.lines, blank, num);
        }
        return t.infoRows(what[1], num(list.length), num(st.lines));
    }

    // ---------- the preview, the print button ----------
    function draw() {
        const list = pages();
        const [W, H] = PAPER[st.paper];
        stack.style.aspectRatio = `${W} / ${H}`;
        stack.style.setProperty('--pk-ar', (W / H).toFixed(4));
        st.view = Math.min(Math.max(st.view, 0), Math.max(list.length - 1, 0));
        const n = list.length;
        $$('[data-tr-step]').forEach((b) => { b.disabled = n < 2; });
        if (!n) {
            const { p } = frame('', '');
            p.setAttribute('role', 'img');
            p.setAttribute('aria-label', t.nothing);
            scaler = fitInto(front, p);
            $('[data-tr-info]').textContent = t.nothing;
            $('[data-tr-info-sub]').textContent = t.none;
            $('[data-tr-where]').textContent = '';
        } else {
            const [name, build] = list[st.view];
            const pg = build();
            pg.setAttribute('role', 'img');
            pg.setAttribute('aria-label', t.preview(num(st.view + 1), name));
            scaler = fitInto(front, pg);
            $('[data-tr-info]').textContent = `${t.pages(num(n))}, ${t.paper[st.paper]}`;
            $('[data-tr-info-sub]').textContent = info(list);
            $('[data-tr-where]').textContent = n > 1 ? `${t.page(num(st.view + 1), num(n))}: ${name}` : name;
        }
        $('[data-tr-print-label]').textContent = pack ? t.printAll(num(n)) : t.print(num(n));
        $('[data-tr-mini-b]').textContent = n ? t.pages(num(n)) : t.nothing;
        $('[data-tr-mini-sub]').textContent = t.paper[st.paper];
        const { view, ...keep } = st;
        h.store.set(KEY, pack ? { paper: st.paper } : keep);
    }

    // the script's font must be there before a letter is measured or drawn
    let loaded = null;
    const ready = () => (loaded ??= Promise.all([
        h.fontsReady().catch(() => {}),
        kind === 'font' && document.fonts?.load ? document.fonts.load(`${data.weight} 40px ${data.font}`, data.sample + (sets[0]?.items[0]?.t ?? '')).catch(() => {}) : null,
    ]).then(() => { if (kind === 'font') measureFont(); }));

    const printDoc = () => {
        const doc = el('div', 'pkp trp');
        for (const [, build] of pages()) doc.append(build());
        return fitToPaper(doc);   // each sheet whole on one page, whatever paper the dialog is on
    };
    h.printOnly(printDoc, () => st.paper);
    $('[data-tr-print]').addEventListener('click', async () => {
        if (!pages().length) { msg.textContent = t.none; return; }
        msg.textContent = '';
        await ready();
        window.print();
    });
    $$('[data-tr-step]').forEach((b) => b.addEventListener('click', () => {
        const n = pages().length;
        if (n) { st.view = (st.view + Number(b.dataset.trStep) + n) % n; draw(); }
    }));

    // ---------- the controls ----------
    const itemsBox = $('[data-tr-items]');
    function chips() {
        if (!itemsBox) return;
        const list = kind === 'pattern' ? Object.entries(data.patterns).map(([k, v]) => ({ t: k, show: v[0] })) : currentSet().items.map((it) => ({ t: it.t, show: kind === 'latin' ? `${it.t}${it.t.toLowerCase()}` : it.t }));
        const key = offKey();
        const off = new Set(st.off[key] ?? []);
        itemsBox.replaceChildren(...list.map((it) => {
            const b = el('button', 'tr-chip', it.show);
            b.type = 'button';
            if (kind === 'font') { b.lang = data.script; b.style.fontFamily = data.font; }
            b.setAttribute('aria-pressed', String(!off.has(it.t)));
            b.addEventListener('click', () => {
                const now = new Set(st.off[key] ?? []);
                if (now.has(it.t)) now.delete(it.t); else now.add(it.t);
                st.off[key] = [...now];
                b.setAttribute('aria-pressed', String(!now.has(it.t)));
                st.view = 0;
                msg.textContent = '';
                draw();
            });
            return b;
        }));
        itemsBox.classList.toggle('is-wide', kind === 'pattern');
    }
    $('[data-tr-all]')?.addEventListener('click', () => { st.off[offKey()] = []; st.view = 0; chips(); draw(); });
    $('[data-tr-none]')?.addEventListener('click', () => {
        st.off[offKey()] = kind === 'pattern' ? Object.keys(data.patterns) : currentSet().items.map((it) => it.t);
        chips();
        draw();
    });
    const tableNote = $('[data-tr-table-note]');
    const sync = () => {
        // a table (barakhadi) prints as rows only; the blank lines and the word line belong to one-to-a-page sheets
        const table = isTable();
        radio('tr-layout').forEach((r) => { r.disabled = table; });
        if (tableNote) tableNote.hidden = !table;
        const single = layout() === 'single';
        radio('tr-blank').forEach((r) => { r.disabled = !single; });
        const w = $('[data-tr-words]');
        if (w) w.disabled = !single;
    };
    for (const [name, key, cast] of [['tr-set', 'set', String], ['tr-case', 'cas', String], ['tr-layout', 'layout', String], ['tr-blank', 'blank', Number], ['tr-guide', 'guide', String], ['tr-style', 'style', String], ['tr-paper', 'paper', String]]) {
        radio(name).forEach((r) => {
            r.checked = r.value === String(st[key]);
            r.addEventListener('change', () => {
                if (!r.checked) return;
                st[key] = cast(r.value);
                if (key === 'set') chips();
                if (key === 'layout' || key === 'set') { st.view = 0; sync(); }
                msg.textContent = '';
                draw();
            });
        });
    }
    // a link on the page that opens one set ("Matra worksheets" → the Matra set), without a new address
    $$('[data-tr-open]').forEach((a) => a.addEventListener('click', (e) => {
        const r = radio('tr-set').find((x) => x.value === a.dataset.trOpen);
        if (!r) return;
        e.preventDefault();
        r.checked = true;
        r.dispatchEvent(new Event('change', { bubbles: true }));
        root.querySelector('.tl-bench')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }));
    const lines = $('[data-tr-lines]');
    if (lines) {
        lines.value = st.lines;
        lines.addEventListener('input', () => {
            const n = Math.min(LINES.max, Math.max(LINES.min, Math.round(+lines.value) || LINES.min));
            if (n !== st.lines) { st.lines = n; draw(); }
        });
        lines.addEventListener('change', () => { lines.value = st.lines; });
    }
    $$('[data-tr-sheet]').forEach((c) => {
        c.checked = st.sheets[c.dataset.trSheet] !== false;
        c.addEventListener('change', () => { st.sheets[c.dataset.trSheet] = c.checked; st.view = 0; msg.textContent = ''; draw(); });
    });
    const words = $('[data-tr-words]');
    if (words) {
        words.checked = st.words;
        words.addEventListener('change', () => { st.words = words.checked; draw(); });
    }

    const rescale = () => scaler?.();
    if (typeof ResizeObserver === 'function') new ResizeObserver(rescale).observe(stack);
    else addEventListener('resize', rescale);

    chips();
    sync();
    if (kind === 'font') measureFont();
    draw();
    ready().then(draw);
}
