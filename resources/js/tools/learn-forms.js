// The teachers', daycare and preschool forms (App\Support\KidsLearning; pages such as /daycare-daily-report-template/
// and /attendance-sheet-printable/): plain black-and-white forms built in millimetres (look: resources/css/tools/learn.css).
// A builder gets the page's settings (headings, rows and names typed by the adult; they stay in this browser) and
// returns { orient, pages: [[what it is, a function that draws it], ...], info }. Everything typed is put on the sheet
// as text (textContent), never as HTML.
import { el, svg, mm, r2, INK } from './pack-sheets.js';
import { SIZE } from './learn-size.js';

const clamp = (n, lo, hi) => Math.min(hi, Math.max(lo, Math.round(+n) || lo));
/** the lines of a text box: trimmed, empty ones dropped, at most `max` of at most `len` letters */
export const rowsOf = (textValue, max = 40, len = 60) => String(textValue ?? '').split(/\r?\n/).map((s) => s.trim().slice(0, len)).filter(Boolean).slice(0, max);
const clean = (v, len = 60) => String(v ?? '').trim().slice(0, len);
const chunk = (list, n) => { const out = []; for (let i = 0; i < list.length; i += n) out.push(list.slice(i, i + n)); return out; };
const plural = (n, one, many = one + 's') => `${n} ${n === 1 ? one : many}`;

// ---------- the parts of a form ----------
const field = (label, value = '', grow = 1) => {
    const f = el('span', 'lnf-field');
    f.style.flex = String(grow);
    f.append(el('b', '', label), el('i', '', value));
    return f;
};
/**
 * A form's page: its title, the school or center (typed, or a line to write on), rows of fields to fill in, and the
 * room left for the body in mm. meta: [[field, ...], ...], each row 9 mm. bare: no head at all (the body is the page).
 */
function formPage(ctx, orient, { title = '', org = '', orgLabel = 'School / center', meta = [], bare = false } = {}) {
    const [W, H] = SIZE[ctx.paper][orient];
    const p = el('div', 'pkp-page lnf-page');
    p.style.width = mm(W);
    p.style.height = mm(H);
    let room = H - 8;
    if (!bare) {
        const head = el('header', 'lnf-head');
        const o = el('div', org ? 'lnf-org' : 'lnf-org is-blank', org || orgLabel);
        head.append(el('div', 'lnf-title', title), o);
        p.append(head);
        room -= 15;
        for (const row of meta) {
            const m = el('div', 'lnf-meta');
            m.append(...row);
            p.append(m);
            room -= 9;
        }
    }
    const body = el('div', 'lnf-body');
    p.append(body, el('footer', 'pkp-credit', 'hatpakha.com'));
    return { p, body, W, room: room - 3 };
}
const heading = (t) => el('h4', 'lnf-h', t);
/**
 * A table. heads: [[label, width in mm or null for the rest, 'c' to center], ...]; rows: a number of empty rows or
 * [[cell, ...], ...]; rowH and headH in mm. A cell may be a string or a node.
 */
function table(heads, rows, rowH, { headH = 6.5, cls = '' } = {}) {
    const t = el('table', 'lnf-t ' + cls);
    const cg = el('colgroup');
    for (const [, w] of heads) { const c = el('col'); if (w) c.style.width = mm(w); cg.append(c); }
    t.append(cg);
    if (headH) {
        const tr = el('tr');
        tr.style.height = mm(headH);
        for (const [label] of heads) tr.append(el('th', '', label));
        const th = el('thead');
        th.append(tr);
        t.append(th);
    }
    const tb = el('tbody');
    const list = typeof rows === 'number' ? Array.from({ length: rows }, () => []) : rows;
    for (const cells of list) {
        const tr = el('tr');
        tr.style.height = mm(r2(rowH));
        heads.forEach(([, , align], i) => {
            const td = el('td', align === 'c' ? 'c' : '');
            const v = cells[i];
            if (v instanceof Node) td.append(v); else if (v !== undefined && v !== null) td.textContent = String(v);
            tr.append(td);
        });
        tb.append(tr);
    }
    t.append(tb);
    return t;
}
const lines = (n, h = 9) => {
    const d = el('div', 'lnf-lines');
    for (let i = 0; i < n; i++) { const l = el('i'); l.style.height = mm(h); d.append(l); }
    return d;
};
const checks = (items, cls = '') => {
    const ul = el('ul', 'lnf-checks ' + cls);
    for (const it of items) ul.append(el('li', '', it));
    return ul;
};
const box = (...children) => { const d = el('div', 'lnf-sec'); d.append(...children); return d; };
const cols = (...children) => { const d = el('div', 'lnf-cols'); d.append(...children); return d; };
const signs = (...labels) => {
    const d = el('div', 'lnf-signs');
    for (const l of labels) d.append(field(l));
    return d;
};
const one = (label, build) => [[label, build]];

// ---------- daycare daily report ----------
const AGE = { infant: 'Infant', toddler: 'Toddler', preschool: 'Preschool' };
function dailyReport(st, ctx) {
    const age = st.age in AGE ? st.age : 'infant';
    const meals = rowsOf(st.meals, 6, 40);
    const acts = rowsOf(st.activities, 10, 40);
    const items = rowsOf(st.items, 10, 40);
    const moods = rowsOf(st.moods, 6, 24);
    const build = () => {
        const { p, body, room } = formPage(ctx, 'portrait', { title: `${AGE[age]} Daily Report`, org: clean(st.org), meta: [[field("Child's name", '', 2), field('Date', '', 1)]] });
        const rh = 8;
        let used = 0;
        const left = [];
        const right = [];
        const mealRows = meals.length ? meals : ['', '', '', ''];
        if (age === 'infant') {
            left.push(box(heading('Bottles and food'), table([['Time', 22], ['What', null], ['How much', 26]], 5, rh)));
            left.push(box(heading('Naps'), table([['Fell asleep', null], ['Woke up', null]], 3, rh)));
            right.push(box(heading('Diapers'), table([['Time', 24], ['Wet', 15, 'c'], ['BM', 15, 'c'], ['Dry', 15, 'c'], ['Notes', null]], 10, rh)));
            used = 6 + 6.5 + 10 * rh + 2;
        } else {
            const ate = () => checks(['All', 'Most', 'Some', 'None'], 'is-small');
            left.push(box(heading('Meals'), table([['Meal', 30], ['Ate', null]], mealRows.map((m) => [m, ate()]), rh)));
            left.push(box(heading(age === 'toddler' ? 'Naps' : 'Rest time'), table([['Fell asleep', null], ['Woke up', null]], 2, rh)));
            const leftH = 6 + 6.5 + mealRows.length * rh + 3.5 + 6 + 6.5 + 2 * rh;
            if (age === 'toddler') {
                const n = Math.max(5, Math.floor((leftH - 12.5) / rh));
                right.push(box(heading('Diaper and toilet'), table([['Time', 22], ['Wet', 13, 'c'], ['BM', 13, 'c'], ['Dry', 13, 'c'], ['Potty', null, 'c']], n, rh)));
            } else {
                right.push(box(heading('Today I did'), checks(acts.length ? acts : ['', '', '', '', '', ''], 'is-list')));
                right.push(box(heading('Bathroom'), checks(['On my own', 'With help', 'Needed a change of clothes'], 'is-list')));
            }
            used = Math.max(leftH, age === 'toddler' ? 0 : 6 + Math.max(acts.length, 6) * 6.5 + 3.5 + 6 + 3 * 6.5) + 2;
        }
        const l = el('div', 'lnf-stack');
        l.append(...left);
        const r = el('div', 'lnf-stack');
        r.append(...right);
        body.append(cols(l, r));
        body.append(box(heading('Mood today'), checks([...(moods.length ? moods : ['Happy', 'Calm', 'Fussy', 'Sleepy']), 'Other: ____________'])));
        used += 3.5 + 6 + 7;
        if (age !== 'preschool') {
            body.append(box(heading(age === 'infant' ? 'What we did today' : 'Activities'), acts.length ? checks(acts) : lines(2)));
            used += 3.5 + 6 + (acts.length ? Math.ceil(acts.length / 4) * 8 : 18);
        }
        const bringH = items.length ? 3.5 + 6 + Math.ceil((items.length + 1) / 4) * 8 : 0;
        const noteLines = clamp(Math.floor((room - used - bringH - 3.5 - 6 - 2) / 9), 2, 9);
        body.append(box(heading('Notes to parent'), lines(noteLines)));
        if (items.length) body.append(box(heading('Please bring'), checks([...items, 'Other: ____________'])));
        return p;
    };
    return { orient: 'portrait', pages: one(`${AGE[age]} daily report`, build), info: `One ${AGE[age].toLowerCase()} daily report to a page: copy it once for each child.` };
}

// ---------- incident report (D488) ----------
/** One child, one incident: what happened, what was done, who was told, the signatures. Describes; decides nothing. */
function incident(st, ctx) {
    const kinds = rowsOf(st.kinds, 10, 30);
    const care = rowsOf(st.care, 10, 30);
    const build = () => {
        const { p, body, room } = formPage(ctx, 'portrait', { title: 'Incident Report', org: clean(st.org),
            meta: [[field("Child's name", '', 2), field('Age', '', 0.6), field('Room / class', clean(st.room, 30), 1)], [field('Date of incident', '', 1), field('Time', '', 0.7), field('Where it happened', '', 1.6)]] });
        const kindList = [...(kinds.length ? kinds : ['Fall', 'Bump or bruise', 'Cut or scrape', 'Bite', 'Illness', 'Behaviour']), 'Other: ____________'];
        const careList = [...(care.length ? care : ['Comforted', 'Cleaned with soap and water', 'Ice or cold pack', 'Bandage', 'Rest']), 'Other: ____________'];
        const told = ['Phone call', 'Message', 'In person at pickup'];
        const rowsFor = (n) => Math.ceil(n / 4) * 8;
        const fixed = (3.5 + 6 + rowsFor(kindList.length)) + (3.5 + 6 + rowsFor(careList.length)) + (3.5 + 6 + 9 + 8) + 3 * (3.5 + 6) + 2 * 12 - 23;   // measured on the drawn page: the boxes sit closer than their sum
        const each = clamp(Math.floor((room - fixed) / 9 / 3), 2, 3);
        body.append(box(heading('Type of incident'), checks(kindList)));
        body.append(box(heading('What happened'), lines(each + 1)));
        body.append(box(heading('Injury or symptoms seen, and where on the body'), lines(each - 1)));
        body.append(box(heading('What staff did'), checks(careList)));
        const tell = box(heading('Parent or guardian told'));
        const row = el('div', 'lnf-meta');
        row.append(field('Name', '', 1.6), field('Time', '', 0.7), field('By', '', 1));
        tell.append(row, checks(told));
        body.append(tell);
        body.append(box(heading('Follow-up or notes'), lines(each)));
        body.append(signs('Staff member', 'Witness, if any'), signs('Parent or guardian', 'Date'));
        return p;
    };
    return { orient: 'portrait', pages: one('Incident report', build), info: 'One incident report to a page, for one child: print a few and keep them where staff can reach them.' };
}

// ---------- sign-in sheet ----------
function signIn(st, ctx) {
    const week = st.layout === 'week';
    const per = [10, 15, 20].includes(+st.rows) ? +st.rows : 20;
    const names = rowsOf(st.names, 60, 40);
    const parts = names.length ? chunk(names, per) : [[]];
    const orient = week ? 'landscape' : 'portrait';
    const page = (part, i) => () => {
        const { p, body, room } = formPage(ctx, orient, { title: week ? 'Weekly Sign-In Sheet' : 'Sign-In and Sign-Out Sheet', org: clean(st.org),
            meta: [[field('Room / class', clean(st.room, 30), 2), field(week ? 'Week of' : 'Date', '', 1)]] });
        const rows = Array.from({ length: per }, (_, k) => [i * per + k + 1, part[k] ?? '']);
        if (week) {
            const t = el('table', 'lnf-t');
            const days = rowsOf(st.days, 6, 12);
            const d = days.length ? days : ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
            const cg = el('colgroup');
            for (const w of [8, null]) { const c = el('col'); if (w) c.style.width = mm(w); cg.append(c); }
            const dw = Math.min(40, (SIZE[ctx.paper].landscape[0] - 62) / d.length) / 3;
            for (let k = 0; k < d.length * 3; k++) { const c = el('col'); c.style.width = mm(r2(dw)); cg.append(c); }
            t.append(cg);
            const h1 = el('tr');
            h1.style.height = mm(6.5);
            const no = el('th', '', '#'); no.rowSpan = 2;
            const nm = el('th', '', "Child's name"); nm.rowSpan = 2;
            h1.append(no, nm);
            for (const day of d) { const th = el('th', '', day); th.colSpan = 3; h1.append(th); }
            const h2 = el('tr');
            h2.style.height = mm(5.5);
            for (let k = 0; k < d.length; k++) h2.append(el('th', 'is-sub', 'In'), el('th', 'is-sub', 'Out'), el('th', 'is-sub', 'Initials'));
            const th = el('thead');
            th.append(h1, h2);
            const tb = el('tbody');
            const rh = Math.min((room - 13) / per, 13);
            for (const [n, name] of rows) {
                const tr = el('tr');
                tr.style.height = mm(r2(rh));
                tr.append(el('td', 'c', String(n)), el('td', '', name));
                for (let k = 0; k < d.length * 3; k++) tr.append(el('td'));
                tb.append(tr);
            }
            t.append(th, tb);
            body.append(t);
        } else {
            const rh = Math.min((room - 8) / per, 14);
            body.append(table([['#', 8, 'c'], ["Child's name", null], ['Time in', 20], ['Signature', 38], ['Time out', 20], ['Signature', 38]], rows, rh));
        }
        return p;
    };
    return { orient, pages: parts.map((part, i) => [parts.length > 1 ? `Sign-in sheet, page ${i + 1}` : 'Sign-in sheet', page(part, i)]),
        info: `${plural(per, 'row')} to a page${names.length ? `, ${plural(names.length, 'name')} filled in` : ''}; ${week ? 'one page for the week, sideways' : 'one page for a day'}.` };
}

// ---------- monthly attendance ----------
function attendance(st, ctx) {
    const days = [28, 29, 30, 31].includes(+st.days) ? +st.days : 31;
    const per = +st.rows === 20 ? 20 : 25;
    const names = rowsOf(st.names, 75, 40);
    const parts = names.length ? chunk(names, per) : [[]];
    const [W] = SIZE[ctx.paper].landscape;
    const page = (part, i) => () => {
        const { p, body, room } = formPage(ctx, 'landscape', { title: 'Attendance Sheet', org: clean(st.org),
            meta: [[field('Class', clean(st.room, 30), 1), field('Month', clean(st.month, 24), 1), field('Teacher', clean(st.teacher, 30), 1)]] });
        const t = el('table', 'lnf-t lnf-att');
        const cg = el('colgroup');
        const dw = r2((W - 8 - 52 - 13) / days);
        for (const w of [8, 52, ...Array(days).fill(dw), 13]) { const c = el('col'); c.style.width = mm(w); cg.append(c); }
        const h1 = el('tr');
        h1.style.height = mm(6);
        const no = el('th', '', '#'); no.rowSpan = 2;
        const nm = el('th', '', 'Name'); nm.rowSpan = 2;
        h1.append(no, nm);
        for (let d = 1; d <= days; d++) h1.append(el('th', '', String(d)));
        const tot = el('th', '', 'Total'); tot.rowSpan = 2;
        h1.append(tot);
        const h2 = el('tr');
        h2.style.height = mm(5);
        for (let d = 1; d <= days; d++) h2.append(el('th', 'is-sub'));
        const th = el('thead');
        th.append(h1, h2);
        const tb = el('tbody');
        const rh = Math.min((room - 11 - 7) / per, 7.5);
        for (let k = 0; k < per; k++) {
            const tr = el('tr');
            tr.style.height = mm(r2(rh));
            tr.append(el('td', 'c', String(i * per + k + 1)), el('td', '', part[k] ?? ''));
            for (let d = 0; d <= days; d++) tr.append(el('td'));
            tb.append(tr);
        }
        t.append(cg, th, tb);
        body.append(t, el('p', 'lnf-note', clean(st.key, 90) || 'Second row of the heading: the day of the week (M, T, W…).'));
        return p;
    };
    return { orient: 'landscape', pages: parts.map((part, i) => [parts.length > 1 ? `Attendance, page ${i + 1}` : 'Attendance sheet', page(part, i)]),
        info: `A month of ${days} days, ${per} rows to a page${names.length ? `, ${plural(names.length, 'name')} filled in` : ''}. Prints sideways.` };
}

// ---------- lesson plans ----------
function lessonPlan(st, ctx) {
    const month = st.version === 'month';
    const areas = rowsOf(st.areas, 8, 40);
    const colsM = rowsOf(st.columns, 6, 40);
    const days = st.days === '6' ? ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'] : ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
    const build = () => {
        if (month) {
            const { p, body, room } = formPage(ctx, 'landscape', { title: 'Monthly Theme Planner', org: clean(st.org),
                meta: [[field('Month', '', 1), field('Class', clean(st.room, 30), 1), field('Teacher', clean(st.teacher, 30), 1)]] });
            const c = colsM.length ? colsM : ['Theme', '', '', ''];
            const weeks = +st.weeks === 4 ? 4 : 5;
            body.append(table([['', 22], ...c.map((h) => [h, null])], Array.from({ length: weeks }, (_, i) => [`Week ${i + 1}`]), (room - 8) / weeks, { cls: 'lnf-plan' }));
            return p;
        }
        const { p, body, room } = formPage(ctx, 'landscape', { title: 'Weekly Lesson Plan', org: clean(st.org),
            meta: [[field('Week of', '', 1), field('Theme', '', 2), field('Class', clean(st.room, 30), 1), field('Teacher', clean(st.teacher, 30), 1)]] });
        const a = areas.length ? areas : ['', '', '', '', ''];
        const notes = 6 + 2 * 8 + 3.5;
        body.append(table([['', 36], ...days.map((d) => [d, null])], a.map((x) => [x]), (room - 8 - notes) / a.length, { cls: 'lnf-plan' }));
        body.append(box(heading('Materials to prepare and notes'), lines(2, 8)));
        return p;
    };
    return { orient: 'landscape', pages: one(month ? 'Monthly theme planner' : 'Weekly lesson plan', build),
        info: month ? 'A month on one page: a row for each week and a column for each heading. Prints sideways.' : `A week on one page: ${plural(areas.length || 5, 'row')} of learning areas across ${days.length} days. Prints sideways.` };
}

// ---------- circle time: calendar, days, weather, labels ----------
// weather signs in a 100 x 100 box, as plain outlines a child can color
const CLOUD = 'M24 70 C10 70 6 54 18 48 C16 34 32 26 42 36 C48 22 72 24 74 42 C90 40 94 62 80 70 Z';
const WEATHER = {
    Sunny: [['M70 50 A20 20 0 1 1 30 50 A20 20 0 1 1 70 50 Z', true], ['M50 20 V6 M50 80 V94 M20 50 H6 M80 50 H94 M28.8 28.8 L18.9 18.9 M71.2 71.2 L81.1 81.1 M28.8 71.2 L18.9 81.1 M71.2 28.8 L81.1 18.9', false]],
    Cloudy: [[CLOUD.replace(/(\d+) (\d+)/g, (m, x, y) => `${x} ${+y + 6}`), true]],
    Rainy: [[CLOUD.replace(/(\d+) (\d+)/g, (m, x, y) => `${x} ${+y - 10}`), true], ['M30 70 L24 86 M46 70 L40 86 M62 70 L56 86 M78 70 L72 86', false]],
    Snowy: [[CLOUD.replace(/(\d+) (\d+)/g, (m, x, y) => `${x} ${+y - 10}`), true], ['M28 70 V86 M21 74 L35 82 M35 74 L21 82 M50 74 V90 M43 78 L57 86 M57 78 L43 86 M72 70 V86 M65 74 L79 82 M79 74 L65 82', false]],
    Windy: [['M8 34 H58 C74 34 74 12 58 14 C50 15 48 22 52 26 M8 52 H76 C94 52 94 30 78 32 C72 33 70 38 73 42 M8 70 H50 C66 70 66 90 52 88 C46 87 44 82 47 78', false]],
};
function weatherSign(name, size) {
    const s = svg('svg', { viewBox: '0 0 100 100', width: mm(size), height: mm(size), 'aria-hidden': 'true' });
    for (const [d, closed] of WEATHER[name]) s.append(svg('path', { d, fill: closed ? '#fff' : 'none', stroke: INK, 'stroke-width': 3.2, 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }));
    return s;
}
const WEEK = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
function circleTime(st, ctx) {
    const want = Array.isArray(st.pages) ? st.pages : ['grid', 'today', 'weather', 'labels'];
    const week = st.start === 'mon' ? [...WEEK.slice(1), WEEK[0]] : WEEK;
    const seasons = rowsOf(st.seasons, 6, 24);
    const sea = seasons.length ? seasons : ['Spring', 'Summer', 'Fall', 'Winter'];
    const org = clean(st.org);
    const pages = [];
    if (want.includes('grid')) {
        pages.push(['Month grid', () => {
            const { p, body, room } = formPage(ctx, 'landscape', { title: 'Our Calendar', org, meta: [[field('Month', '', 2), field('Year', '', 1)]] });
            body.append(table(week.map((d) => [d, null]), 6, (room - 9) / 6, { headH: 8, cls: 'lnf-cal' }));
            return p;
        }]);
    }
    if (want.includes('today')) {
        pages.push(['Today, yesterday, tomorrow', () => {
            const { p, body, room } = formPage(ctx, 'landscape', { title: 'Days of the Week', org });
            const strip = el('div', 'lnf-strip');
            for (const d of week) strip.append(el('span', '', d));
            const three = el('div', 'lnf-three');
            for (const [label, big] of [['Yesterday was', false], ['Today is', true], ['Tomorrow will be', false]]) {
                const b = el('div', big ? 'is-big' : '');
                b.append(el('b', '', label), el('i'));
                three.append(b);
            }
            three.style.height = mm(r2(room - 16 - 3.5 * 2 - 30));
            const more = el('div', 'lnf-facts');
            for (const l of ['The month is', 'The date is', 'The year is', 'The season is']) more.append(field(l));
            body.append(strip, three, more);
            return p;
        }]);
    }
    if (want.includes('weather')) {
        pages.push(['Weather chart', () => {
            const { p, body, room, W } = formPage(ctx, 'landscape', { title: "Today's Weather", org });
            const names = Object.keys(WEATHER);
            const row = el('div', 'lnf-weather');
            for (const n of names) {
                const c = el('div');
                c.append(weatherSign(n, 34), el('b', '', n));
                row.append(c);
            }
            const boxes = 16;
            const rh = Math.min((room - 52 - 6 - 3.5 * 2) / names.length, 17);
            const graph = table([['', 34], ...Array.from({ length: boxes }, (_, i) => [String(i + 1), r2((W - 34) / boxes), 'c'])], names.map((n) => [n]), rh, { cls: 'lnf-graph' });
            body.append(row, box(heading('How many days? Color one box for each day.'), graph));
            return p;
        }]);
    }
    if (want.includes('labels')) {
        const words = [...WEEK, ...MONTHS, ...sea, ...Object.keys(WEATHER)];
        chunk(words, 32).forEach((part, i, all) => {
            pages.push([all.length > 1 ? `Labels to cut out, page ${i + 1}` : 'Labels to cut out', () => {
                const { p, body, room } = formPage(ctx, 'landscape', { bare: true });
                const g = el('div', 'lnf-cards');
                g.style.gridTemplateColumns = 'repeat(4, 1fr)';
                g.style.gridAutoRows = mm(r2(room / 8));
                for (const w of part) g.append(el('div', '', w));
                body.append(g);
                return p;
            }]);
        });
    }
    return { orient: 'landscape', pages, info: pages.length ? `${plural(pages.length, 'page')} for the circle time board, all sideways.` : '' };
}

// ---------- classroom job chart ----------
function jobChart(st, ctx) {
    const jobs = rowsOf(st.jobs, 14, 40);
    const names = rowsOf(st.names, 60, 40);
    const week = st.style === 'week';
    const list = jobs.length ? jobs : ['', '', '', '', '', '', '', ''];
    const pages = [['Job chart', () => {
        const { p, body, room } = formPage(ctx, 'portrait', { title: clean(st.title, 34) || 'Classroom Jobs', org: clean(st.org), meta: [[field('Class', clean(st.room, 30), 1), field('Week of', '', 1)]] });
        const rh = Math.min((room - 8) / list.length, 24);
        body.append(week
            ? table([['Job', 52], ...['Mon', 'Tue', 'Wed', 'Thu', 'Fri'].map((d) => [d, null])], list.map((j) => [j]), rh, { cls: 'lnf-big is-week' })
            : table([['Job', null], ['Helper', null]], list.map((j) => [j]), rh, { cls: 'lnf-big' }));
        return p;
    }]];
    chunk(names, 30).forEach((part, i, all) => {
        pages.push([all.length > 1 ? `Name cards, page ${i + 1}` : 'Name cards to cut out', () => {
            const { p, body, room } = formPage(ctx, 'portrait', { bare: true });
            const g = el('div', 'lnf-cards');
            g.style.gridTemplateColumns = 'repeat(3, 1fr)';
            g.style.gridAutoRows = mm(r2(room / 10));
            for (const w of part) g.append(el('div', '', w));
            body.append(g);
            return p;
        }]);
    });
    return { orient: 'portrait', pages, info: `${plural(list.length, 'job')}${week ? ', a column for each day' : ', one helper each'}${names.length ? `, and ${plural(names.length, 'name card')} to cut out` : ''}.` };
}

// ---------- visual schedule cards ----------
function scheduleCards(st, ctx) {
    const words = rowsOf(st.words, 36, 40);
    const per = [6, 8, 12].includes(+st.per) ? +st.per : 8;
    const colsN = per === 12 ? 3 : 2;
    const rowsN = per / colsN;
    const [W] = SIZE[ctx.paper].portrait;
    const pages = chunk(words, per).map((part, i, all) => [all.length > 1 ? `Cards, page ${i + 1}` : 'Schedule cards', () => {
        const { p, body, room } = formPage(ctx, 'portrait', { bare: true });
        const g = el('div', 'lnf-cards lnf-sched');
        g.style.gridTemplateColumns = `repeat(${colsN}, 1fr)`;
        const ch = room / rowsN;
        g.style.gridAutoRows = mm(r2(ch));
        const cw = W / colsN;
        part.forEach((w, k) => {
            const c = el('div');
            const longest = Math.max(...w.split(' ').map((x) => x.length), 4);
            // the word as large as the card allows: by the longest word across, and by the number of lines down
            const size = Math.min((cw - 14) / (longest * 0.6), (ch - (st.time !== false ? 22 : 12)) / (w.split(' ').length * 1.15), 26);
            const b = el('b', '', w);
            b.style.fontSize = mm(r2(size));
            if (st.numbers !== false) c.append(el('small', '', String(i * per + k + 1)));
            c.append(b);
            if (st.time !== false) c.append(el('span', '', 'Time'));
            g.append(c);
        });
        body.append(g);
        return p;
    }]);
    if (st.firstThen === true) {
        pages.push(['First / Then board', () => {
            const { p, body, room } = formPage(ctx, 'portrait', { bare: true });
            const b = el('div', 'lnf-first');
            b.style.height = mm(r2(room));
            for (const t of ['First', 'Then']) { const d = el('div'); d.append(el('b', '', t), el('i')); b.append(d); }
            body.append(b);
            return p;
        }]);
    }
    return { orient: 'portrait', pages, info: words.length ? `${plural(words.length, 'card')}, ${per} to a page, with dashed lines to cut along${st.firstThen === true ? ', and a First / Then board' : ''}.` : '' };
}

// ---------- parent-teacher meeting ----------
function ptm(st, ctx) {
    const subjects = rowsOf(st.subjects, 8, 40);
    const org = clean(st.org);
    if (st.version === 'register') {
        const per = 20;
        return { orient: 'portrait', pages: one('PTM attendance register', () => {
            const { p, body, room } = formPage(ctx, 'portrait', { title: 'PTM Attendance Register', org, orgLabel: 'School', meta: [[field('Class / section', clean(st.room, 30), 1), field('Teacher', clean(st.teacher, 30), 1), field('Date', '', 1)]] });
            body.append(table([['No.', 10, 'c'], ["Student's name", null], ['Parent / guardian', 44], ['Time', 16], ['Signature', 32], ['Remarks', 30]], Array.from({ length: per }, (_, i) => [i + 1]), Math.min((room - 8) / per, 12)));
            return p;
        }), info: 'A register of the parents who came: 20 rows, with time, signature and remarks.' };
    }
    return { orient: 'portrait', pages: one('PTM record sheet', () => {
        const { p, body, room } = formPage(ctx, 'portrait', { title: 'Parent-Teacher Meeting Record', org, orgLabel: 'School',
            meta: [[field('Student', '', 2), field('Class / section', clean(st.room, 30), 1), field('Roll no.', '', 0.7)], [field('Parent / guardian', '', 2), field('Teacher', clean(st.teacher, 30), 1.2), field('Date', '', 0.8)]] });
        const sub = subjects.length ? subjects : ['', '', '', '', ''];
        const rh = 12;
        const fixed = 6 + 6.5 + sub.length * rh + 3 * (3.5 + 6) + 3.5 + 12 + 3.5 + 9;
        const each = clamp(Math.floor((room - fixed) / 9 / 3), 2, 5);
        body.append(box(heading('Progress by subject'), table([['Subject', 38], ['Doing well', null], ['Needs more practice', null]], sub.map((x) => [x]), rh)));
        body.append(box(heading('Attendance, habits and behaviour'), lines(each)));
        body.append(box(heading("Parent's points and questions"), lines(each)));
        body.append(box(heading('What we agreed to do'), lines(each)));
        body.append(signs("Teacher's signature", "Parent's signature"), signs('Next meeting on'));
        return p;
    }), info: `One record sheet for one student: ${plural(subjects.length || 5, 'subject row')}, notes, what was agreed, and two signatures.` };
}

// ---------- school daily diary ----------
function diary(st, ctx) {
    const subjects = rowsOf(st.subjects, 8, 40);
    const org = clean(st.org);
    const sub = subjects.length ? subjects : ['', '', '', '', '', ''];
    if (st.version === 'week') {
        return { orient: 'portrait', pages: one('Weekly homework diary', () => {
            const { p, body, room } = formPage(ctx, 'portrait', { title: 'Homework Diary', org, orgLabel: 'School', meta: [[field('Name', '', 2), field('Class', clean(st.room, 20), 1), field('Week of', '', 1)]] });
            const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
            body.append(table([['Day and date', 30], ['Homework', null], ["Parent's signature", 34]], days.map((d) => [d]), (room - 8) / days.length, { cls: 'lnf-plan lnf-ruled' }));
            return p;
        }), info: 'A week on one page, Monday to Saturday, with room for each day\'s homework and a signature.' };
    }
    const two = st.two === true;
    const block = (h) => {
        const d = el('div', 'lnf-diary');
        d.style.height = mm(r2(h));
        const head = el('header', 'lnf-head');
        head.append(el('div', 'lnf-title', 'Daily Diary'), el('div', org ? 'lnf-org' : 'lnf-org is-blank', org || 'School'));
        const meta = el('div', 'lnf-meta');
        meta.append(field('Name', '', 2), field('Class', clean(st.room, 20), 1), field('Date', '', 1), field('Day', '', 1));
        const fixed = 15 + 9 + 3 + 7 + 6 + 3.5 + 11 + (two ? 6 : 2);
        const noteLines = two ? 2 : 3;
        const rh = Math.min((h - fixed - noteLines * 8 - 3.5) / sub.length, 22);
        const b = el('div', 'lnf-body');
        b.append(table([['Subject', 32], ['Classwork', null], ['Homework', null]], sub.map((x) => [x]), rh, { cls: 'lnf-plan' }),
            box(heading('Note for parents'), lines(noteLines, 8)), signs("Teacher's signature", "Parent's signature"));
        d.append(head, meta, b);
        return d;
    };
    return { orient: 'portrait', pages: one('Daily diary page', () => {
        const { p, body, room } = formPage(ctx, 'portrait', { bare: true });
        body.classList.add('lnf-halves');
        if (two) body.append(block((room - 8) / 2), el('div', 'lnf-cut'), block((room - 8) / 2));
        else body.append(block(room));
        return p;
    }), info: two ? 'Two diary pages on one sheet, with a dashed line to cut along.' : `One day to a page: ${plural(sub.length, 'subject row')}, a note for parents and two signatures.` };
}

// ---------- report card comments ----------
function comments(st, ctx) {
    // the bank from the page: [{ band, area, list: [sentence, ...] }, ...]; the adult picks the class bands and the areas
    const bands = Array.isArray(st.bands) ? st.bands : null;
    const areas = Array.isArray(st.areas) ? st.areas : null;
    const chosen = ctx.data.bank.filter((g) => (!bands || bands.includes(g.band)) && (!areas || areas.includes(g.area))).map((g) => [`${g.band}: ${g.area}`, g.list]);
    const [W, H] = SIZE[ctx.paper].portrait;
    // what fits a page, by the length of each sentence: about 92 letters to a line at this size
    const perLine = Math.floor(W / 2.05);
    const room = H - 15 - 9 - 8 - 6;
    const sheets = [[]];
    let used = 0;
    for (const [area, list] of chosen) {
        if (used + 12 + 14 > room) { sheets.push([]); used = 0; }
        let part = { area, list: [], more: false };
        sheets.at(-1).push(part);
        used += 12;
        for (const s of list) {
            const h = Math.ceil((s.length + 4) / perLine) * 5 + 1.5;
            if (used + h > room) {
                sheets.push([]);
                part = { area, list: [], more: true };
                sheets.at(-1).push(part);
                used = 12;
            }
            part.list.push(s);
            used += h;
        }
        used += 3;
    }
    const pages = chosen.length ? sheets.map((parts, i) => [`Remarks, page ${i + 1}`, () => {
        const { p, body } = formPage(ctx, 'portrait', { title: 'Report Card Remarks', org: clean(st.org), orgLabel: 'School', meta: [[field('Class', '', 1), field('Term', '', 1), field('Teacher', '', 1)]] });
        for (const part of parts) {
            const ul = el('ul', 'lnf-bank');
            for (const s of part.list) ul.append(el('li', '', s));
            body.append(box(heading(part.area + (part.more ? ' (continued)' : '')), ul));
        }
        return p;
    }]) : [];
    const n = chosen.reduce((sum, [, l]) => sum + l.length, 0);
    return { orient: 'portrait', pages, info: n ? `${n} general remarks in ${plural(chosen.length, 'group')}, each with a box to tick and a blank for the name.` : '' };
}

// ---------- class newsletter ----------
function newsletter(st, ctx) {
    const parts = rowsOf(st.sections, 8, 600).map((row) => {
        const at = row.indexOf(':');
        return at > 0 ? [row.slice(0, at).trim().slice(0, 40), row.slice(at + 1).trim()] : [row.slice(0, 40), ''];
    });
    return { orient: 'portrait', pages: parts.length ? one('Class newsletter', () => {
        const { p, body, room } = formPage(ctx, 'portrait', { title: clean(st.title, 30) || 'Classroom News', org: clean(st.org),
            meta: [[field('Class', clean(st.room, 30), 1), field('Teacher', clean(st.teacher, 30), 1), field('Date', clean(st.date, 24), 1)]] });
        const rest = parts.slice(1);
        const gridRows = Math.ceil(rest.length / 2);
        const gap = 4;
        const unit = (room - gap * gridRows - 1) / (gridRows + (rest.length ? 1.1 : 1));
        const card = ([h, t], height) => {
            const c = el('section', 'lnf-news');
            c.style.height = mm(r2(height));
            c.append(el('h4', '', h));
            if (t) c.append(el('p', '', t));
            else c.append(lines(Math.max(1, Math.floor((height - 13) / 8.5)), 8.5));
            return c;
        };
        body.style.gap = mm(gap);
        body.append(card(parts[0], rest.length ? unit * 1.1 : unit));
        if (rest.length) {
            const g = el('div', 'lnf-newsgrid');
            g.style.gap = mm(gap);
            rest.forEach((part, i) => {
                const c = card(part, unit);
                if (rest.length % 2 === 1 && i === rest.length - 1) c.style.gridColumn = '1 / -1';
                g.append(c);
            });
            body.append(g);
        }
        return p;
    }) : [], info: parts.length ? `${plural(parts.length, 'section')} on one page; a section with no text gets lines to write on.` : '' };
}

export const BUILDERS = { dailyReport, signIn, incident, attendance, lessonPlan, circleTime, jobChart, scheduleCards, ptm, diary, comments, newsletter };
