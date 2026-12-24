// The stand-alone puzzle pages (App\Support\PuzzlePages; views in resources/views/puzzles): /printable-mazes/,
// /color-by-number/ and /word-scramble-maker/. Each is one sheet of the activity packs as a tool of its own, so the rules
// (./pack.js) and the drawing (./pack-sheets.js) are the packs' own; this file is the three pages' controls. The page says
// which it is in data-pz. Everything happens in this browser: the words typed on the scramble page are never sent anywhere.
import '../../css/tools/packs.css';
import { parseWords, rng, newSeed } from './word-search.js';
import { MAZE_SIZES, makeMazes, solveMaze, scramble } from './pack.js';
import { PAPER, INK, el, svg, sheetFrame, say, mazeBody, colorBody, scrambleBody, scrambleAnswers, fitInto } from './pack-sheets.js';
import { fitToPaper } from './sheet-fit.js';

const LEVEL_NOTE = {
    easy: 'Easy: 8 by 10 squares with wide paths, for ages 4 to 6.',
    medium: 'Medium: 14 by 18 squares, for ages 6 to 9.',
    hard: 'Hard: 22 by 28 squares with narrow paths, for ages 9 and up.',
};
const MAX_WORDS = 30;      // on a scramble: 15 to a page
const PER_PAGE = 15;
const LONGEST = 14;        // letters in one scrambled word, so that the writing line beside it stays long enough
const plural = (n, one, many = one + 's') => `${n} ${n === 1 ? one : many}`;

export function init(root, h) {
    const $ = (s) => root.querySelector(s);
    const $$ = (s) => [...root.querySelectorAll(s)];
    const mode = root.dataset.pz;
    const pack = mode.endsWith('-pack');   // D471: a full pack (/printables/pack/printable-mazes/, …/color-by-number/): only the paper is chosen
    const KEY = `hp.puzzle.${mode}`;
    const saved = h.store.get(KEY, {});
    const stack = $('[data-pz-box]');
    const front = $('[data-pz-preview]');
    const msg = $('[data-pz-msg]');
    const st = { paper: saved.paper === 'a4' ? 'a4' : 'letter', seed: newSeed(), view: 0 };
    let scaler = null;
    let made = null;     // what is random about the print, made once per seed
    let pages = () => [];   // [[what it is, a function that draws it], ...] in the order they print
    let info = () => '';
    let keep = () => ({});
    let nothing = 'Nothing to print yet.';

    const sheet = (kick, title, opts) => sheetFrame(st.paper, kick, title, opts);

    // ---------- mazes ----------
    if (mode === 'maze') {
        const shapes = JSON.parse($('[data-pz-data]').textContent);   // name => path data
        Object.assign(st, {
            level: saved.level in MAZE_SIZES ? saved.level : 'medium',
            shape: saved.shape in shapes ? saved.shape : 'star',
            count: Math.min(6, Math.max(1, Math.round(+saved.count) || 2)),
            answers: saved.answers !== false,
        });
        const stroke = { easy: 1.1, medium: 0.8, hard: 0.6 };
        const make = () => {
            const [cols, rows] = MAZE_SIZES[st.level];
            return makeMazes(st.count, cols, rows, st.seed, rng).map((m) => [m, solveMaze(m)]);
        };
        const page = (i, solution) => {
            const [maze, path] = made[i];
            const many = made.length > 1;
            const { p, body, W, bh } = sheet(solution ? 'Solution' : `${st.level} maze`, `Maze${many ? ` ${i + 1}` : ''}${solution ? ' Solution' : ''}`, { name: !solution, shape: shapes[st.shape] });
            const top = say(body, solution ? 'The way through is marked in gray.' : `Start at the ${st.shape} at the top. Find the way to the ${st.shape} at the bottom without crossing a line.`);
            mazeBody(body, W, bh - top, { maze, path: solution ? path : null, stroke: stroke[st.level], shape: shapes[st.shape] });
            return p;
        };
        pages = () => {
            made ??= make();
            const many = made.length > 1;
            const out = made.map((_, i) => [`Maze${many ? ` ${i + 1}` : ''}`, () => page(i, false)]);
            if (st.answers) made.forEach((_, i) => out.push([`Solution${many ? ` ${i + 1}` : ''}`, () => page(i, true)]));
            return out;
        };
        info = () => `${plural(st.count, `${st.level} maze`)}${st.count > 1 ? ', each one different' : ''}${st.answers ? `, and ${st.count > 1 ? 'their solutions' : 'its solution'}` : ''}. Black and white, one maze to a page.`;
        keep = () => ({ level: st.level, shape: st.shape, count: st.count, answers: st.answers });
        const note = $('[data-pz-level-note]');
        const showNote = () => { note.textContent = LEVEL_NOTE[st.level]; };
        for (const [name, key] of [['pz-level', 'level'], ['pz-shape', 'shape']]) {
            $$(`input[name="${name}"]`).forEach((r) => {
                r.checked = r.value === st[key];
                r.addEventListener('change', () => { if (r.checked) { st[key] = r.value; if (key === 'level') { made = null; showNote(); } draw(); } });
            });
        }
        const count = $('[data-pz-count]');
        count.value = st.count;
        count.addEventListener('input', () => {
            const n = Math.min(6, Math.max(1, Math.round(+count.value) || 1));
            if (n !== st.count) { st.count = n; made = null; draw(); }
        });
        count.addEventListener('change', () => { count.value = st.count; });
        const answers = $('[data-pz-answers]');
        answers.checked = st.answers;
        answers.addEventListener('change', () => { st.answers = answers.checked; draw(); });
        $$('[data-pz-new]').forEach((b) => b.addEventListener('click', () => {
            st.seed = newSeed();
            made = null;
            draw();
            msg.textContent = st.count > 1 ? `${st.count} new mazes made.` : 'A new maze made.';
        }));
        showNote();
    }

    // ---------- D471, the mazes pack: some mazes of each size, easiest first, then every solution; the day's seed from the page ----------
    if (mode === 'maze-pack') {
        const data = JSON.parse($('[data-pz-data]').textContent);   // { shapes, seed, levels: { easy: 4, … } }
        const shape = 'star';
        const stroke = { easy: 1.1, medium: 0.8, hard: 0.6 };
        if (Number.isInteger(data.seed)) st.seed = data.seed;
        const make = () => Object.entries(data.levels).flatMap(([level, n], k) => {
            const [cols, rows] = MAZE_SIZES[level];
            return makeMazes(n, cols, rows, st.seed + k * 104729, rng).map((m) => [level, m, solveMaze(m)]);
        });
        const page = (i, solution) => {
            const [level, maze, path] = made[i];
            const { p, body, W, bh } = sheet(solution ? 'Solution' : `${level} maze`, `Maze ${i + 1}${solution ? ' Solution' : ''}`, { name: !solution, shape: data.shapes[shape] });
            const top = say(body, solution ? 'The way through is marked in gray.' : `Start at the ${shape} at the top. Find the way to the ${shape} at the bottom without crossing a line.`);
            mazeBody(body, W, bh - top, { maze, path: solution ? path : null, stroke: stroke[level], shape: data.shapes[shape] });
            return p;
        };
        pages = () => {
            made ??= make();
            return [...made.map((_, i) => [`Maze ${i + 1}`, () => page(i, false)]), ...made.map((_, i) => [`Solution ${i + 1}`, () => page(i, true)])];
        };
        info = () => `${plural(made.length, 'maze')}, easy to hard, then their solutions. Black and white, one maze to a page.`;
        $$('[data-pz-new]').forEach((b) => b.addEventListener('click', () => {
            st.seed = newSeed();
            made = null;
            draw();
            msg.textContent = 'A new pack of mazes made.';
        }));
    }

    // ---------- D471, the color-by-number pack: every picture, one to a sheet ----------
    if (mode === 'color-pack') {
        const pics = JSON.parse($('[data-pz-data]').textContent);
        pages = () => pics.map((pic) => [pic.title, () => {
            const { p, body, W, bh } = sheet('Color by number', 'Color by Number');
            const top = say(body, 'Color each square with the color of its number. What do you see?');
            colorBody(body, W, bh - top, pic);
            return p;
        }]);
        info = () => `${plural(pics.length, 'picture')}, one to a sheet. Black and white, with the colors named beside the numbers.`;
    }

    // ---------- color by number ----------
    if (mode === 'color') {
        const pics = JSON.parse($('[data-pz-data]').textContent);   // [{ id, title, name, key, rows }, ...]
        const byId = Object.fromEntries(pics.map((p) => [p.id, p]));
        Object.assign(st, { pic: saved.pic in byId ? saved.pic : pics[0].id, blank: saved.blank === true });
        // each picture's outline (the lines where two colors meet), as the small drawing on its button
        $$('[data-pz-thumb]').forEach((box) => {
            const { rows } = byId[box.dataset.pzThumb];
            const n = rows.length;
            const cols = rows[0].length;
            let d = '';
            for (let r = 0; r < n; r++) {
                for (let c = 0; c < cols; c++) {
                    if (c < cols - 1 && rows[r][c + 1] !== rows[r][c]) d += `M${c + 1} ${r}v1`;
                    if (r < n - 1 && rows[r + 1][c] !== rows[r][c]) d += `M${c} ${r + 1}h1`;
                }
            }
            const s = svg('svg', { viewBox: `-0.5 -0.5 ${cols + 1} ${n + 1}`, 'aria-hidden': 'true' });
            s.append(svg('rect', { x: 0, y: 0, width: cols, height: n, fill: '#fff', stroke: INK, 'stroke-width': 0.2 }),
                svg('path', { d, fill: 'none', stroke: INK, 'stroke-width': 0.42, 'stroke-linecap': 'square' }));
            box.replaceChildren(s);
        });
        const page = () => {
            const pic = byId[st.pic];
            if (st.blank) {
                const { p, body, W, bh } = sheet('Blank grid', 'My Color by Number');
                const top = say(body, 'Color the squares to make your own picture. Then write your colors beside the numbers.');
                colorBody(body, W, bh - top, { rows: pic.rows, key: { 1: '', 2: '', 3: '', 4: '', 5: '', 6: '' } }, { numbers: false });
                return p;
            }
            const { p, body, W, bh } = sheet('Color by number', 'Color by Number');
            const top = say(body, 'Color each square with the color of its number. What do you see?');
            colorBody(body, W, bh - top, pic);
            return p;
        };
        pages = () => [[st.blank ? 'Blank grid' : byId[st.pic].title, page]];
        info = () => {
            const pic = byId[st.pic];
            const size = `${pic.rows[0].length} by ${pic.rows.length} squares`;
            const colors = Object.values(pic.key).filter((c) => c !== 'white');
            return st.blank ? `An empty grid of ${size}, with six lines for a child's own colors.` : `${pic.title}: ${size}, ${plural(colors.length, 'color')} (${colors.join(', ')}).`;
        };
        keep = () => ({ pic: st.pic, blank: st.blank });
        $$('input[name="pz-pic"]').forEach((r) => {
            r.checked = r.value === st.pic;
            r.addEventListener('change', () => { if (r.checked) { st.pic = r.value; draw(); } });
        });
        $$('input[name="pz-kind"]').forEach((r) => {
            r.checked = (r.value === 'blank') === st.blank;
            r.addEventListener('change', () => { if (r.checked) { st.blank = r.value === 'blank'; draw(); } });
        });
    }

    // ---------- word scramble ----------
    if (mode === 'scramble') {
        const input = $('[data-pz-in]');
        const title = $('[data-pz-title]');
        const count = $('[data-pz-words-n]');
        const warn = $('[data-pz-warn]');
        Object.assign(st, { box: saved.box === true, answers: saved.answers !== false });
        input.value = typeof saved.text === 'string' ? saved.text.slice(0, 3000) : '';
        title.value = typeof saved.title === 'string' ? saved.title.slice(0, 40) : '';
        nothing = 'Type at least one word to make a scramble.';
        const read = () => {
            const parsed = parseWords(input.value, LONGEST);
            const { words } = parsed;
            // parseWords speaks of a word search's grid: say the same things in this page's words
            const rejected = parsed.rejected.map((r) => ({ show: r.show, reason: r.reason.startsWith('longer than') ? `longer than ${LONGEST} letters` : r.reason.replace(/ \(.*\)$/, '') }));
            const rand = rng(st.seed + 23);
            const mixed = [];
            for (const { word, show } of words) {
                if (mixed.length >= MAX_WORDS) { rejected.push({ show, reason: `more than ${MAX_WORDS} words` }); continue; }
                const s = scramble(word, rand);
                if (s) mixed.push([show, s]);
                else rejected.push({ show, reason: 'one letter repeated, so it cannot be mixed up' });
            }
            return { mixed, rejected };
        };
        const name = () => title.value.trim() || 'Word Scramble';
        const page = (part, i, of) => {
            const { p, body, bh } = sheet('Word scramble', name() + (of > 1 ? ` (${i + 1} of ${of})` : ''));
            const top = say(body, 'The letters of each word are mixed up. Write the word on the line.');
            scrambleBody(body, bh - top, part, st.box);
            // the numbers run on from the page before
            if (i) body.querySelector('.pkp-mix').style.counterReset = `mix ${i * PER_PAGE}`;
            return p;
        };
        const answersPage = () => {
            const { p, body } = sheet('Answer key', name(), { name: false });
            body.append(el('p', 'pkp-h', 'Word scramble'));
            scrambleAnswers(body, made.mixed);
            return p;
        };
        pages = () => {
            made ??= read();
            const { mixed } = made;
            if (!mixed.length) return [];
            const parts = [];
            for (let i = 0; i < mixed.length; i += PER_PAGE) parts.push(mixed.slice(i, i + PER_PAGE));
            const out = parts.map((part, i) => [parts.length > 1 ? `Scramble, page ${i + 1}` : 'Word scramble', () => page(part, i, parts.length)]);
            if (st.answers) out.push(['Answer key', answersPage]);
            return out;
        };
        info = () => `${plural(made.mixed.length, 'word')}${st.box ? ', with a word box' : ''}${st.answers ? ', and the answer key' : ''}. Black and white.`;
        keep = () => ({ text: input.value.length < 3000 ? input.value : '', title: title.value, box: st.box, answers: st.answers });
        const tell = () => {
            const { mixed, rejected } = made;
            count.textContent = mixed.length ? `${plural(mixed.length, 'word')} on the sheet${mixed.length > PER_PAGE ? `, ${PER_PAGE} to a page` : ''}.` : 'One word or short phrase on each line, or with commas between them.';
            warn.hidden = !rejected.length;
            warn.textContent = rejected.length ? `Left out: ${rejected.map((r) => `${r.show}: ${r.reason}`).join('; ')}.` : '';
        };
        let timer = null;
        const changed = () => { made = null; draw(); tell(); };
        input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(changed, 150); });
        title.addEventListener('input', () => draw());
        $('[data-pz-use]').addEventListener('click', () => {
            const o = $('[data-pz-lists]').selectedOptions[0];
            if (!o) return;
            input.value = o.dataset.words.split('|').join('\n');
            title.value = o.dataset.title;
            st.view = 0;
            changed();
            msg.textContent = `${o.dataset.title}: ${o.dataset.words.split('|').length} words put in the box. Change them as you like.`;
        });
        for (const [sel, key] of [['[data-pz-wordbox]', 'box'], ['[data-pz-answers]', 'answers']]) {
            const c = $(sel);
            c.checked = st[key];
            c.addEventListener('change', () => { st[key] = c.checked; draw(); });
        }
        $$('[data-pz-new]').forEach((b) => b.addEventListener('click', () => {
            st.seed = newSeed();
            changed();
            msg.textContent = made.mixed.length ? 'The letters are mixed again.' : nothing;
        }));
        $('[data-pz-clear]').addEventListener('click', () => { input.value = ''; title.value = ''; changed(); input.focus(); });
        pages();
        tell();
    }

    // ---------- the preview, the print button, the paper ----------
    function draw() {
        const list = pages();
        const [W, H] = PAPER[st.paper];
        stack.style.aspectRatio = `${W} / ${H}`;
        stack.style.setProperty('--pk-ar', (W / H).toFixed(4));
        st.view = Math.min(Math.max(st.view, 0), Math.max(list.length - 1, 0));
        const paper = st.paper === 'a4' ? 'A4' : 'US Letter';
        const n = list.length;
        $$('[data-pz-step]').forEach((b) => { b.disabled = n < 2; });
        if (!n) {
            // an empty sheet, never invented words
            const { p } = sheet('Word scramble', 'Word Scramble');
            p.setAttribute('role', 'img');
            p.setAttribute('aria-label', 'An empty sheet');
            scaler = fitInto(front, p);
            $('[data-pz-info]').textContent = 'No words yet';
            $('[data-pz-info-sub]').textContent = nothing;
            $('[data-pz-where]').textContent = '';
        } else {
            const [label, build] = list[st.view];
            const pg = build();
            pg.setAttribute('role', 'img');
            pg.setAttribute('aria-label', `Preview of page ${st.view + 1}: ${label}`);
            scaler = fitInto(front, pg);
            $('[data-pz-info]').textContent = `${plural(n, 'page')}, ${paper}`;
            $('[data-pz-info-sub]').textContent = info();
            $('[data-pz-where]').textContent = n > 1 ? `Page ${st.view + 1} of ${n}: ${label}` : label;
        }
        $('[data-pz-print-label]').textContent = n ? (pack ? `Print all (${plural(n, 'sheet')})` : `Print ${plural(n, 'page')}`) : 'Print';
        $('[data-pz-mini-b]').textContent = n ? plural(n, 'page') : 'No words yet';
        $('[data-pz-mini-sub]').textContent = paper;
        h.store.set(KEY, { paper: st.paper, ...keep() });
    }

    const printDoc = () => {
        const doc = el('div', 'pkp');
        for (const [, build] of pages()) doc.append(build());
        return pack ? fitToPaper(doc) : doc;   // a pack: each sheet whole on one page, whatever paper the dialog is on
    };
    h.printOnly(printDoc, () => st.paper);
    $('[data-pz-print]').addEventListener('click', async () => {
        if (!pages().length) { msg.textContent = nothing; $('[data-pz-in]')?.focus(); return; }
        await h.fontsReady();   // the sheets print in the site's own fonts
        window.print();
    });
    $$('[data-pz-step]').forEach((b) => b.addEventListener('click', () => {
        const n = pages().length;
        if (n) { st.view = (st.view + Number(b.dataset.pzStep) + n) % n; draw(); }
    }));
    $$('input[name="pz-paper"]').forEach((r) => {
        r.checked = r.value === st.paper;
        r.addEventListener('change', () => { if (r.checked) { st.paper = r.value; draw(); } });
    });
    const rescale = () => scaler?.();
    if (typeof ResizeObserver === 'function') new ResizeObserver(rescale).observe(stack);
    else addEventListener('resize', rescale);

    draw();
    h.fontsReady().catch(() => {}).then(draw);
}
