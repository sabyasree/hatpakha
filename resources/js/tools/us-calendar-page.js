// D393: printable calendar with US holidays (resources/views/printables/printable-calendar.blade.php). The server draws the
// year (Sunday start, federal holidays); this script redraws it for the reader's choices and builds the printed sheets:
// the year on one portrait page and/or a landscape page per month. Holidays come from the page's JSON (App\Support\UsHolidays).
const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
const WD = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
const KEY = 'hp.uscal';

/** Inside the margins of each paper (mm): [portrait width, portrait height]; landscape swaps them. Margins are 10 mm. */
const PAPER = { letter: [195.9, 259.4], a4: [190, 277] };

/** The cells of a month: null for the blanks before the 1st, then 1..n, then blanks to fill the last week. */
export function monthCells(year, month, weekStart) {
    const first = new Date(Date.UTC(year, month, 1)).getUTCDay();
    const n = new Date(Date.UTC(year, month + 1, 0)).getUTCDate();
    const lead = (first - weekStart + 7) % 7;
    const cells = Array(lead).fill(null);
    for (let d = 1; d <= n; d++) cells.push(d);
    while (cells.length % 7) cells.push(null);
    return cells;
}

const ymd = (y, m, d) => `${y}-${String(m + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;

function el(tag, cls, text) {
    const e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text != null) e.textContent = text;
    return e;
}

export function init(root, h) {
    const data = JSON.parse(root.querySelector('[data-uc-data]').textContent);
    const year = data.year;
    const saved = h.store.get(KEY, {}) || {};
    const st = {
        layout: ['year', 'months', 'both'].includes(saved.layout) ? saved.layout : 'year',
        week: saved.week === 1 ? 1 : 0,
        marks: ['federal', 'all', 'none'].includes(saved.marks) ? saved.marks : 'federal',
        paper: saved.paper === 'a4' ? 'a4' : 'letter',
    };
    const controls = root.querySelector('[data-uc-controls]');
    const screen = root.querySelector('[data-uc-screen]');
    controls.hidden = false;

    const marksOn = (y, m, d) => {
        if (st.marks === 'none') return [];
        return (data.days[ymd(y, m, d)] || []).filter((x) => st.marks === 'all' || x[1] !== 'other');
    };
    const kindOf = (marks) => (marks.some((x) => x[1] === 'federal') ? 'fed' : marks.some((x) => x[1] === 'observed') ? 'obs' : marks.length ? 'oth' : '');
    const weekdays = (len) => Array.from({ length: 7 }, (_, i) => WD[(i + st.week) % 7].slice(0, len));

    /** the small month: on screen, and on the year page */
    function mini(m, { screenCard }) {
        const box = el('div', screenCard ? 'uc-m rounded-2xl border-2 border-rule bg-white p-2' : 'ucp-mm');
        box.append(el('h3', screenCard ? 'text-center font-display text-lg font-extrabold' : 'ucp-mn', MONTHS[m]));
        const g = el('div', screenCard ? 'uc-g mt-1 text-sm' : 'ucp-mg');
        weekdays(1).forEach((w) => { const s = el('span', screenCard ? 'uc-wd' : 'ucp-wd', w); s.setAttribute('aria-hidden', 'true'); g.append(s); });
        monthCells(year, m, st.week).forEach((d) => {
            if (d === null) { g.append(el('span')); return; }
            const marks = marksOn(year, m, d);
            const k = kindOf(marks);
            const s = el('span', k ? (screenCard ? 'uc-' : 'ucp-') + k : '', String(d));
            if (marks.length) s.title = marks.map((x) => x[0]).join(', ');
            g.append(s);
        });
        box.append(g);
        return box;
    }

    function drawScreen() {
        screen.replaceChildren(...MONTHS.map((_, m) => mini(m, { screenCard: true })));
    }

    function foot() {
        const f = el('footer', 'ucp-foot');
        const img = el('img', 'ucp-logo');
        img.src = data.logo || '/images/logo-wordmark.png';
        img.alt = 'Hatpakha';
        f.append(img, el('span', '', 'Free printable calendars at ' + data.site + '/printable-calendar/'));
        return f;
    }

    // one orientation for the whole print (Chromium shrinks every page when portrait and landscape are mixed):
    // the year alone prints portrait; with the months, everything is landscape and the year is four months wide
    const land = () => st.layout !== 'year';

    function yearPage() {
        const p = el('section', 'ucp-page ' + (land() ? 'ucp-land ucp-yland' : 'ucp-port'));
        const head = el('header', 'ucp-head');
        head.append(el('b', 'ucp-year', String(year)), el('span', 'ucp-sub', st.marks === 'none' ? 'Calendar' : 'Calendar · US holidays'));
        p.append(head);
        const grid = el('div', 'ucp-yg');
        MONTHS.forEach((_, m) => grid.append(mini(m, { screenCard: false })));
        p.append(grid);
        if (st.marks !== 'none') {
            const list = el('ul', 'ucp-hl');
            Object.keys(data.days).sort().forEach((day) => {
                data.days[day].filter((x) => st.marks === 'all' || x[1] !== 'other').forEach(([name, kind]) => {
                    const [, mm, dd] = day.split('-').map(Number);
                    const li = el('li', 'ucp-' + (kind === 'federal' ? 'fedt' : kind === 'observed' ? 'obst' : 'otht'));
                    li.append(el('b', '', MONTHS[mm - 1].slice(0, 3) + ' ' + dd), document.createTextNode(' ' + name));
                    list.append(li);
                });
            });
            p.append(list);
        }
        p.append(foot());
        return p;
    }

    function monthPage(m) {
        const p = el('section', 'ucp-page ucp-land');
        const head = el('header', 'ucp-head');
        head.append(el('b', 'ucp-month', MONTHS[m]), el('span', 'ucp-year2', String(year)));
        p.append(head);
        const cells = monthCells(year, m, st.week);
        const g = el('div', 'ucp-big');
        g.style.gridTemplateRows = `7mm repeat(${cells.length / 7}, 1fr)`;
        weekdays(9).forEach((w) => g.append(el('span', 'ucp-bwd', w)));
        cells.forEach((d) => {
            const c = el('div', 'ucp-cell' + (d === null ? ' ucp-empty' : ''));
            if (d !== null) {
                const marks = marksOn(year, m, d);
                const k = kindOf(marks);
                c.append(el('b', 'ucp-num' + (k === 'fed' || k === 'obs' ? ' ucp-red' : ''), String(d)));
                marks.forEach(([name, kind]) => c.append(el('span', 'ucp-hn ucp-' + kind, name)));
            }
            g.append(c);
        });
        p.append(g, foot());
        return p;
    }

    const sheet = el('div', 'ucp');
    const style = el('style');
    document.head.append(style);
    function buildPrint() {
        const [w, hgt] = PAPER[st.paper];
        const pages = [];
        if (st.layout !== 'months') pages.push(yearPage());
        if (st.layout !== 'year') MONTHS.forEach((_, m) => pages.push(monthPage(m)));
        sheet.replaceChildren(...pages);
        const size = st.paper === 'a4' ? 'A4' : 'letter';
        // printOnly (tools.js) hides the page and prints the sheet; this rule comes after its @page and sets the orientation
        style.textContent = `
            @page { size: ${size} ${land() ? 'landscape' : 'portrait'}; margin: 10mm; }
            .ucp { color: #13212C; font-family: var(--font-sans); }
            .ucp-page { box-sizing: border-box; display: flex; flex-direction: column; overflow: hidden; break-after: page; }
            .ucp-page:last-child { break-after: auto; }
            .ucp-port { width: ${w}mm; height: ${hgt - 1}mm; }
            .ucp-land { width: ${hgt}mm; height: ${w - 1}mm; }
            .ucp-yland .ucp-yg { grid-template-columns: repeat(4, 1fr); grid-template-rows: repeat(3, 1fr); gap: 2mm 7mm; }
            .ucp-yland .ucp-year { font-size: 30pt; } .ucp-yland .ucp-mg { font-size: 8.5pt; line-height: 1.4; }
            .ucp-yland .ucp-hl { columns: 4; font-size: 7pt; }
            .ucp-head { display: flex; align-items: baseline; justify-content: space-between; border-bottom: .8mm solid #CB1B32; padding-bottom: 1.5mm; }
            .ucp-year { font-family: var(--font-display); font-size: 40pt; font-weight: 800; line-height: 1; }
            .ucp-sub { font-size: 12pt; font-weight: 700; color: #4D5A63; }
            .ucp-month { font-family: var(--font-display); font-size: 30pt; font-weight: 800; line-height: 1; }
            .ucp-year2 { font-family: var(--font-display); font-size: 24pt; font-weight: 800; color: #CB1B32; line-height: 1; }
            .ucp-yg { flex: 1; min-height: 0; display: grid; grid-template-columns: repeat(3, 1fr); grid-template-rows: repeat(4, 1fr); gap: 3mm 6mm; margin-top: 3mm; }
            .ucp-mm { min-height: 0; }
            .ucp-mn { font-family: var(--font-display); font-size: 12pt; font-weight: 800; margin: 0 0 1mm; color: #12304A; }
            .ucp-mg { display: grid; grid-template-columns: repeat(7, 1fr); text-align: center; font-size: 9pt; line-height: 1.55; font-variant-numeric: tabular-nums; }
            .ucp-wd { font-size: 7pt; font-weight: 800; color: #4D5A63; border-bottom: .2mm solid #E8DCCB; }
            .ucp-fed { background: #CB1B32; color: #fff; border-radius: 9999px; font-weight: 800; }
            .ucp-obs { box-shadow: inset 0 0 0 .35mm #CB1B32; border-radius: 9999px; font-weight: 800; }
            .ucp-mg .ucp-fed, .ucp-mg .ucp-obs { justify-self: center; box-sizing: border-box; min-width: 1.75em; padding: 0 .2em; }
            .ucp-oth { text-decoration: underline; text-decoration-color: #1A86C2; text-underline-offset: .6mm; }
            .ucp-hl { columns: 3; column-gap: 6mm; margin: 2mm 0 0; padding: 2mm 0 0; list-style: none; font-size: 7.6pt; line-height: 1.45; border-top: .2mm solid #E8DCCB; }
            .ucp-hl li { break-inside: avoid; } .ucp-hl b { display: inline-block; min-width: 11mm; }
            .ucp-fedt b, .ucp-obst b { color: #CB1B32; } .ucp-otht { color: #4D5A63; }
            .ucp-big { flex: 1; min-height: 0; display: grid; grid-template-columns: repeat(7, 1fr); margin-top: 3mm; border-left: .3mm solid #4D5A63; border-top: .3mm solid #4D5A63; }
            .ucp-bwd { display: flex; align-items: center; justify-content: center; background: #13212C; color: #fff; font-size: 9pt; font-weight: 800; border-right: .3mm solid #4D5A63; }
            .ucp-cell { border-right: .3mm solid #4D5A63; border-bottom: .3mm solid #4D5A63; padding: 1.2mm 1.6mm; overflow: hidden; display: flex; flex-direction: column; gap: .4mm; }
            .ucp-empty { background: #FFFBF4; }
            .ucp-num { font-size: 13pt; font-weight: 800; line-height: 1; } .ucp-red { color: #CB1B32; }
            .ucp-hn { font-size: 7.5pt; line-height: 1.2; } .ucp-hn.ucp-federal, .ucp-hn.ucp-observed { color: #CB1B32; font-weight: 700; } .ucp-hn.ucp-other { color: #4D5A63; }
            .ucp-foot { display: flex; align-items: center; justify-content: space-between; gap: 4mm; margin-top: 2.5mm; font-size: 8pt; color: #4D5A63; }
            .ucp-logo { height: 6mm; width: auto; }
            @media screen { [data-print-copy].ucp { display: none !important; } }`;
    }

    function press() {
        root.querySelectorAll('[data-uc-layout]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.ucLayout === st.layout)));
        root.querySelectorAll('[data-uc-week]').forEach((b) => b.setAttribute('aria-pressed', String(Number(b.dataset.ucWeek) === st.week)));
        root.querySelectorAll('[data-uc-marks]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.ucMarks === st.marks)));
        root.querySelectorAll('[data-uc-paper]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.ucPaper === st.paper)));
    }
    function update() {
        h.store.set(KEY, st);
        press();
        drawScreen();
        buildPrint();
    }

    root.addEventListener('click', (e) => {
        const b = e.target.closest('button');
        if (!b || !root.contains(b)) return;
        if (b.dataset.ucLayout) st.layout = b.dataset.ucLayout;
        else if (b.dataset.ucWeek) st.week = Number(b.dataset.ucWeek);
        else if (b.dataset.ucMarks) st.marks = b.dataset.ucMarks;
        else if (b.dataset.ucPaper) st.paper = b.dataset.ucPaper;
        else if (b.hasAttribute('data-uc-print')) { buildPrint(); window.print(); return; }
        else return;
        update();
    });

    h.printOnly(() => sheet, () => st.paper);
    addEventListener('beforeprint', () => document.head.append(style));   // after printOnly's own @page rule
    update();
}
