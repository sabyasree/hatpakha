// D393/D433: printable calendar with US holidays (resources/views/printables/printable-calendar.blade.php). The page's JSON
// holds the year's marked days (App\Support\UsHolidays). This script draws the printed pages in millimetres, in the site's
// fonts (look: resources/css/tools/us-calendar.css): the year on one page and/or a landscape page per month. The preview
// on the mat and the layout thumbnails are the same pages, scaled. Only fixed words and the JSON's names reach the page,
// through .textContent.
import '../../css/tools/us-calendar.css';

const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
const WD = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
const KEY = 'hp.uscal';
const PX = 96 / 25.4;   // CSS pixels in a millimetre

/** The printable area inside printOnly's 11 mm margins (mm, portrait [w, h]); a little is kept back so nothing spills. */
export const AREA = { letter: [192, 254], a4: [186, 272] };
const PAPER_NAME = { letter: 'US Letter', a4: 'A4' };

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
const el = (tag, cls = '', text = null) => {
    const e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text !== null) e.textContent = text;
    return e;
};

// the hatpakha fan (the logo's hand-fan, as in resources/views/components/fan.blade.php): a fixed drawing, no user text
const FAN = (() => {
    let d = '';
    for (let k = 0; k < 16; k++) {
        const p = (a) => `${(100 + 98 * Math.cos(a)).toFixed(2)} ${(100 + 98 * Math.sin(a)).toFixed(2)}`;
        d += `<path d="M100 100 L${p(Math.PI + Math.PI * k / 16)} A98 98 0 0 1 ${p(Math.PI + Math.PI * (k + 1) / 16)} Z" fill="${k % 2 ? '#F08D90' : '#CB1B32'}"/>`;
    }
    return `<svg class="ucp-fan" viewBox="0 0 200 100" aria-hidden="true">${d}<path d="M62 100 A38 38 0 0 1 138 100 Z" fill="#EFC08D"/></svg>`;
})();

export function init(root, h) {
    const data = JSON.parse(root.querySelector('[data-uc-data]').textContent);
    const year = data.year;
    // D452: a month page (/january-2027-calendar/) draws and prints that month alone; its choices are kept apart from the layout
    const only = Number.isInteger(data.month) ? data.month - 1 : null;
    const saved = h.store.get(KEY, {}) || {};
    const st = {
        layout: only !== null ? 'months' : ['year', 'months', 'both'].includes(saved.layout) ? saved.layout : 'year',
        week: saved.week === 1 ? 1 : 0,
        marks: ['federal', 'all', 'none'].includes(saved.marks) ? saved.marks : 'federal',
        paper: saved.paper === 'a4' ? 'a4' : 'letter',
        ink: saved.ink === true,
    };
    const $ = (s) => root.querySelector(s);
    const $$ = (s) => [...root.querySelectorAll(s)];

    const marksOn = (m, d) => {
        if (st.marks === 'none') return [];
        return (data.days[ymd(year, m, d)] || []).filter((x) => st.marks === 'all' || x[1] !== 'other');
    };
    const kindOf = (marks) => (marks.some((x) => x[1] === 'federal') ? 'fed' : marks.some((x) => x[1] === 'observed') ? 'obs' : marks.length ? 'oth' : '');
    const weekdays = (len) => Array.from({ length: 7 }, (_, i) => WD[(i + st.week) % 7].slice(0, len));
    const isWeekend = (col) => [0, 6].includes((col + st.week) % 7);

    // ---- the pages (mm) ----
    const page = (land) => {
        const [w, hh] = AREA[st.paper];
        const p = el('div', 'ucp-page' + (land ? ' is-land' : '') + (st.paper === 'a4' ? ' is-a4' : '') + (st.ink ? ' is-ink' : ''));
        p.style.width = `${land ? hh : w}mm`;
        p.style.height = `${land ? w : hh}mm`;
        return p;
    };

    /** a small month: on the year page, and the previous / next month on a month page */
    function mini(y, m, marked) {
        const box = el('div', 'ucp-mm');
        box.append(el('div', 'ucp-mn', MONTHS[(m + 12) % 12]));
        const g = el('div', 'ucp-mg');
        weekdays(1).forEach((w, i) => g.append(el('span', 'ucp-wd' + (isWeekend(i) ? ' is-we' : ''), w)));
        monthCells(y, m, st.week).forEach((d, i) => {
            const s = el('span', isWeekend(i % 7) ? 'is-we' : '');
            if (d !== null) {
                const k = marked ? kindOf(marksOn(m, d)) : '';
                const n = el('i', k ? 'is-' + k : '', String(d));
                s.append(n);
            }
            g.append(s);
        });
        box.append(g);
        return box;
    }

    function credit() {
        return el('footer', 'ucp-credit', 'hatpakha.com');
    }

    function yearPage(land) {
        const p = page(land);
        p.classList.add('ucp-year-page');
        const head = el('header', 'ucp-head');
        const left = el('div', 'ucp-head-l');
        left.append(el('b', 'ucp-year', String(year)));
        const sub = el('div', 'ucp-sub');
        sub.append(el('span', 'ucp-kick', 'Calendar'), el('span', '', st.marks === 'none' ? `January to December ${year}` : 'With US federal holidays'));
        left.append(sub);
        head.append(left);
        head.insertAdjacentHTML('beforeend', FAN);   // a fixed drawing, no user text
        p.append(head);
        const grid = el('div', 'ucp-yg');
        MONTHS.forEach((_, m) => grid.append(mini(year, m, true)));
        p.append(grid);
        if (st.marks !== 'none') {
            const list = el('ul', 'ucp-hl');
            Object.keys(data.days).sort().forEach((day) => {
                data.days[day].filter((x) => st.marks === 'all' || x[1] !== 'other').forEach(([name, kind]) => {
                    const [, mm, dd] = day.split('-').map(Number);
                    const li = el('li', 'is-' + (kind === 'federal' ? 'fed' : kind === 'observed' ? 'obs' : 'oth'));
                    li.append(el('b', '', `${MONTHS[mm - 1].slice(0, 3)} ${dd}`), el('span', '', name));
                    list.append(li);
                });
            });
            p.append(list);
            const key = el('p', 'ucp-key');
            key.append(el('span', 'is-fed', 'Federal holiday'), el('span', 'is-obs', 'Day off when a holiday falls on a weekend'));
            if (st.marks === 'all') key.append(el('span', 'is-oth', 'Popular day, offices open'));
            p.append(key);
        }
        p.append(credit());
        return p;
    }

    function monthPage(m) {
        const p = page(true);
        p.classList.add('ucp-month-page');
        const head = el('header', 'ucp-head');
        const left = el('div', 'ucp-head-l');
        left.append(el('b', 'ucp-month', MONTHS[m]), el('b', 'ucp-year2', String(year)));
        const side = el('div', 'ucp-side');
        side.append(mini(m === 0 ? year - 1 : year, m === 0 ? 11 : m - 1, false), mini(m === 11 ? year + 1 : year, m === 11 ? 0 : m + 1, false));
        head.append(left, side);
        p.append(head);
        const cells = monthCells(year, m, st.week);
        const g = el('div', 'ucp-big');
        g.style.gridTemplateRows = `7mm repeat(${cells.length / 7}, minmax(0, 1fr))`;
        weekdays(9).forEach((w) => g.append(el('span', 'ucp-bwd', w)));
        cells.forEach((d, i) => {
            const c = el('div', 'ucp-cell' + (d === null ? ' is-out' : '') + (isWeekend(i % 7) ? ' is-we' : ''));
            if (d !== null) {
                const marks = marksOn(m, d);
                const k = kindOf(marks);
                c.append(el('b', 'ucp-num' + (k ? ' is-' + k : ''), String(d)));
                const names = el('div', 'ucp-names');
                marks.forEach(([name, kind]) => names.append(el('span', 'is-' + (kind === 'federal' ? 'fed' : kind === 'observed' ? 'obs' : 'oth'), name)));
                if (marks.length) c.append(names);
            }
            g.append(c);
        });
        p.append(g, credit());
        return p;
    }

    // one orientation for the whole print (Chromium shrinks every page when portrait and landscape are mixed): the year
    // alone prints portrait; with the months everything is landscape and the year is four months wide
    const land = () => st.layout !== 'year';
    const pagesFor = (layout = st.layout) => {
        const out = [];
        if (only !== null) return [() => monthPage(only)];
        if (layout !== 'months') out.push(() => yearPage(layout !== 'year'));
        if (layout !== 'year') MONTHS.forEach((_, m) => out.push(() => monthPage(m)));
        return out;
    };
    // each printed page sits in its own "ucp-sheet": in print the page takes its size from the room that sheet really has
    // on the paper (us-calendar.css), so a browser that prints on another paper, upright instead of sideways or with its
    // own margins (Safari, a phone) still gets one whole page per sheet
    const printDoc = () => {
        const doc = el('div', 'ucp');
        doc.append(...pagesFor().map((f) => {
            const sheet = el('div', 'ucp-sheet');
            sheet.append(f());
            return sheet;
        }));
        return doc;
    };

    // ---- the screen: the pages scaled onto the mat, and into the thumbnails ----
    /** put a page into a box, scaled to the box's width; the box takes the page's shape */
    function fitInto(box, pg) {
        const wrap = el('div', 'uc-fit');
        wrap.append(pg);
        box.replaceChildren(wrap);
        const scale = () => {
            const pw = parseFloat(pg.style.width) * PX;
            const ph = parseFloat(pg.style.height) * PX;
            const k = (box.clientWidth || 1) / pw;
            pg.style.transform = `scale(${k})`;
            wrap.style.height = `${ph * k}px`;
        };
        scale();
        return scale;
    }

    const stack = $('[data-uc-stack]');
    const front = $('[data-uc-front]');
    const behind = $('[data-uc-behind]');
    const sheetEl = $('[data-uc-mini]');
    let scalers = [];
    const rescale = () => scalers.forEach((f) => f());

    function draw() {
        const pages = pagesFor();
        const first = pages[0]();
        const isLand = land() || st.layout === 'months';
        const [w, hh] = AREA[st.paper];
        stack.style.aspectRatio = isLand ? `${hh} / ${w}` : `${w} / ${hh}`;
        stack.style.setProperty('--uc-ar', (isLand ? hh / w : w / hh).toFixed(4));
        stack.classList.toggle('is-land', isLand);
        scalers = [fitInto(front, first)];
        first.setAttribute('role', 'img');
        first.setAttribute('aria-label', only !== null ? `${MONTHS[only]} ${year} on one page` : st.layout === 'months' ? `January ${year}, the first of 12 monthly pages` : `The ${year} calendar on one page`);
        behind.hidden = pages.length < 2;
        if (pages.length > 1) scalers.push(fitInto(behind, pages[1]()));
        for (const b of $$('[data-uc-thumb]')) {
            const k = b.dataset.ucThumb;
            const pg = k === 'months' ? monthPage(0) : yearPage(k === 'both');
            b.classList.toggle('is-land', k !== 'year');
            scalers.push(fitInto(b, pg));
        }

        // the small real sheet under the preview, and the words
        const n = pages.length;
        sheetEl.className = 'tl-sheet uc-mini' + (st.paper === 'a4' ? ' is-a4' : '') + (isLand ? ' is-land' : '');
        const cells = st.layout === 'year' ? 12 : 35;
        sheetEl.style.gridTemplateColumns = `repeat(${st.layout === 'year' ? 3 : 7}, 1fr)`;
        sheetEl.replaceChildren(...Array.from({ length: cells }, (_, i) => el('i', st.marks !== 'none' && (st.layout === 'year' ? i % 5 === 0 : [0, 18, 30].includes(i)) ? 'is-red' : '')));
        const pname = PAPER_NAME[st.paper];
        const counts = { year: `1 page: all of ${year}`, months: `12 pages, January to December ${year}`, both: `13 pages: ${year} on one page, then each month` };
        $('[data-uc-count]').textContent = only !== null ? `1 page: ${MONTHS[only]} ${year}` : counts[st.layout];
        const marksLine = st.marks === 'none' ? 'A blank calendar, no days marked.'
            : st.ink ? 'Federal holidays are circled; a dotted ring marks the day off when a holiday falls on a weekend.'
                : 'Federal holidays are filled in red; a red ring marks the day off when a holiday falls on a weekend.';
        $('[data-uc-count-sub]').textContent = `${pname}, ${isLand ? 'printed sideways' : 'portrait'}${st.layout !== 'year' ? ', with room to write in every day' : ''}. ${marksLine}`;
        $('[data-uc-print-label]').textContent = only !== null ? `Print ${MONTHS[only]} ${year}` : { year: `Print the ${year} calendar`, months: 'Print 12 monthly pages', both: 'Print all 13 pages' }[st.layout];
        $('[data-uc-mini-sub]').textContent = `${n} page${n > 1 ? 's' : ''}, ${st.paper === 'a4' ? 'A4' : 'Letter'}`;
        h.store.set(KEY, only !== null ? { ...st, layout: saved.layout } : st);
    }

    h.printOnly(printDoc, () => st.paper, () => (land() ? 'landscape' : 'portrait'));
    $('[data-uc-print]').addEventListener('click', async () => {
        await h.fontsReady();   // the pages print in the site's own fonts
        window.print();
    });

    // ---- the controls ----
    const radios = { 'uc-layout': ['layout', String], 'uc-week': ['week', Number], 'uc-marks': ['marks', String], 'uc-paper': ['paper', String] };
    for (const [name, [key, cast]] of Object.entries(radios)) {
        $$(`input[name="${name}"]`).forEach((r) => {
            r.checked = r.value === String(st[key]);
            r.addEventListener('change', () => { if (r.checked) { st[key] = cast(r.value); draw(); } });
        });
    }
    const ink = $('[data-uc-ink]');
    ink.checked = st.ink;
    ink.addEventListener('change', () => { st.ink = ink.checked; draw(); });

    if (typeof ResizeObserver === 'function') new ResizeObserver(rescale).observe(stack);
    else addEventListener('resize', rescale);
    draw();
    h.fontsReady().then(rescale);
}
