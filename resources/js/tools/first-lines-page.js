// First Lines (/first-lines/): the page of the daily game (resources/views/printables/first-lines.blade.php). The rules are
// in first-lines.js. What is kept, in this browser only: the guesses of each puzzle played, the streak and statistics, and
// whether Project view is on. What is sent: when a game ends, the puzzle number and the number of guesses (1–5, or 6 for
// "not solved"), to POST /first-lines/tally: no cookie, no name. Nothing else.
import '../../css/tools/first-lines.css';
import * as R from './first-lines.js';

const KEY = 'hp.firstlines';

export function init(root, h) {
    const box = root.querySelector('[data-fl]');
    if (!box) return;
    const $ = (name) => box.querySelector(`[data-fl-${name}]`);
    const el = (tag, text, cls) => { const n = document.createElement(tag); if (text != null) n.textContent = text; if (cls) n.className = cls; return n; };
    const titles = JSON.parse(box.dataset.titles || '[]');
    const max = Number(box.dataset.max) || R.MAX;
    const daily = box.dataset.daily === '1';
    const epoch = box.dataset.epoch;
    const home = box.dataset.home;
    let no = Number(box.dataset.no);
    let answer = null;

    const load = () => { const s = h.store.get(KEY, null); return s && typeof s === 'object' ? { games: {}, ...s, stats: { ...R.emptyStats(), ...(s.stats ?? {}) } } : { games: {}, stats: R.emptyStats() }; };
    const save = (s) => {
        const keys = Object.keys(s.games).map(Number).sort((a, b) => a - b);
        keys.slice(0, Math.max(0, keys.length - 500)).forEach((k) => delete s.games[k]);   // the oldest go first; the statistics stay
        h.store.set(KEY, s);
    };
    let state = load();
    const game = () => (state.games[no] ??= { g: [] });

    // ---------- Project view: the line large, for a classroom screen ----------
    const project = $('project');
    const setProject = (on) => { box.classList.toggle('fl-big', on); project.setAttribute('aria-pressed', on ? 'true' : 'false'); };
    setProject(h.store.get(KEY + '.project', false) === true);
    project.addEventListener('click', () => { const on = !box.classList.contains('fl-big'); setProject(on); h.store.set(KEY + '.project', on); });

    // ---------- the board ----------
    const input = $('input'), list = $('list'), msg = $('msg'), form = $('form');
    const say = (text) => { msg.textContent = text; };
    const clueRows = (a) => [['First published', a.when], ['Kind and country', `${a.kind} · ${a.country}`], ["Author's initials", a.initials], ['Author', a.author]];

    function draw(focusResult = false) {
        const g = game();
        const st = R.standing(g.g, answer, max);
        const clues = $('clues');
        clues.replaceChildren(...clueRows(answer).slice(0, st.done ? 0 : st.clues).map(([k, v]) => { const li = el('li'); li.append(el('span', k), el('b', v)); return li; }));
        clues.hidden = st.done || st.clues === 0;
        const tried = $('guesses');
        tried.replaceChildren(...g.g.slice(0, st.used).map((t, i) => {
            const li = el('li', null, 'fl-' + st.marks[i]);
            li.append(el('i', st.marks[i] === 'hit' ? '✓' : st.marks[i] === 'skip' ? '–' : '✕'), el('span', t === '' ? 'Skipped' : t));
            li.querySelector('i').setAttribute('aria-hidden', 'true');
            li.querySelector('span').prepend(el('span', st.marks[i] === 'hit' ? 'Right: ' : st.marks[i] === 'skip' ? '' : 'Not it: ', 'tl-sr'));
            return li;
        }));
        tried.hidden = st.used === 0;
        $('play').hidden = false;
        form.hidden = st.done;
        $('count').textContent = st.done ? '' : `Guess ${st.used + 1} of ${max}`;
        if (st.done) result(st, focusResult);
        else $('result').hidden = true;
    }

    function result(st, focus) {
        const g = game();
        if (!g.done) {
            g.done = 1; g.won = st.won ? 1 : 0;
            if (daily) state.stats = R.addResult(state.stats, no, st.won, st.used);   // a past puzzle changes no statistics
            save(state);
            h.used('finish');
        }
        const a = answer;
        $('verdict').textContent = st.won ? (st.used === 1 ? 'Solved on the first guess.' : `Solved in ${st.used} of ${max}.`) : 'Not this time. The answer:';
        $('title').textContent = a.title;
        $('by').textContent = `${a.author} · ${a.when} · ${a.kind} · ${a.country}`;
        $('fact').textContent = [a.fact, a.note, a.translation ? `The line is from the translation by ${a.translation}.` : ''].filter(Boolean).join(' ');
        const src = $('src');
        const link = (href, text) => { const x = el('a', text); x.href = href; if (!href.startsWith(location.origin)) x.rel = 'noopener'; return x; };
        src.replaceChildren(link(a.source, 'Read the text the line was taken from →'));
        if (a.more) src.append(' · ', link(a.more, 'Our study guide →'));
        const sq = $('squares');
        sq.replaceChildren(...st.marks.map((m) => { const i = el('i', m === 'hit' ? '✓' : m === 'skip' ? '–' : '✕', 'fl-' + m); i.setAttribute('aria-hidden', 'true'); return i; }));
        sq.append(el('span', st.won ? `Solved in ${st.used} of ${max} guesses` : `Not solved in ${max} guesses`, 'tl-sr'));
        // statistics: the day's game only
        const stats = $('stats');
        stats.hidden = !daily;
        if (daily) {
            const s = state.stats;
            $('played').textContent = s.played; $('won').textContent = s.won; $('streak').textContent = R.liveStreak(s, no); $('best').textContent = s.best;
            const top = Math.max(1, ...s.dist);
            $('dist').replaceChildren(...s.dist.map((n, i) => {
                const li = el('li', null, st.won && i === st.used - 1 || !st.won && i === 5 ? 'fl-mine' : '');
                const bar = el('b', String(n)); bar.style.width = Math.max(8, Math.round((n / top) * 100)) + '%';
                li.append(el('span', i === 5 ? '✕' : String(i + 1)), bar);
                li.setAttribute('aria-label', `${i === 5 ? 'Not solved' : i + 1 + (i ? ' guesses' : ' guess')}: ${n}`);
                return li;
            }));
        }
        $('next').hidden = !daily;
        $('archive-note').hidden = daily;
        $('result').hidden = false;
        if (daily) tick();
        crowd(st);
        if (focus) $('result').focus({ preventScroll: false });
    }

    // ---------- how other players did: one small POST, an answer only once enough have played ----------
    let asked = 0;
    function crowd(st) {
        const line = $('crowd');
        if (asked === no || window.hpBot) return;
        asked = no;
        line.hidden = true;
        fetch('/first-lines/tally', { method: 'POST', credentials: 'omit', headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ n: no, g: st.won ? st.used : max + 1 }) })
            .then((r) => (r.ok ? r.json() : null))
            .then((j) => { const t = j && R.crowdLine(j.counts, j.total, st.won, st.used); if (t) { line.textContent = t; line.hidden = false; } })
            .catch(() => { /* offline: the game does not need it */ });
    }

    // ---------- the countdown to midnight in New York ----------
    let timer = null;
    function tick() {
        const out = $('countdown');
        const show = () => {
            if (R.todayNo(epoch) > no) {   // the day has turned while the page was open
                clearInterval(timer); timer = null;
                const a = el('a', 'A new line is ready: play it →'); a.href = home;
                $('next').replaceChildren(a);
                return;
            }
            out.textContent = R.clock(R.secondsToNext());
        };
        show();
        timer ??= setInterval(show, 1000);
    }

    // ---------- guessing ----------
    function guess(text) {
        const g = game();
        if (R.standing(g.g, answer, max).done) return;
        if (text !== '') {
            const t = R.known(text, titles, answer);
            if (!t) { say(R.norm(text) ? 'Pick a title from the list: the answer is always one of them.' : 'Type a title first.'); return; }
            if (g.g.some((x) => x !== '' && R.norm(x) === R.norm(t))) { say('You already tried that one.'); return; }
            text = t;
        }
        if (!g.g.length) h.used('start');
        g.g.push(text);
        save(state);
        input.value = ''; closeList(); say('');
        const st = R.standing(g.g, answer, max);
        draw(true);
        if (!st.done) {
            say(text === '' ? 'Skipped. A new clue is above.' : `Not “${text}”. A new clue is above.`);
            input.focus();
        }
    }
    form.addEventListener('submit', (e) => { e.preventDefault(); const on = active(); guess(on && !R.known(input.value, titles, answer) ? on.textContent : input.value); });
    $('skip').addEventListener('click', () => guess(''));

    // the suggestions: a small listbox under the box (arrow keys, Enter, tap)
    let at = -1;
    const active = () => (at >= 0 ? list.children[at] ?? null : null);
    function closeList() { list.hidden = true; list.replaceChildren(); at = -1; input.setAttribute('aria-expanded', 'false'); input.removeAttribute('aria-activedescendant'); }
    function mark(i) {
        at = i;
        [...list.children].forEach((li, k) => li.setAttribute('aria-selected', k === i ? 'true' : 'false'));
        const on = active();
        if (on) { input.setAttribute('aria-activedescendant', on.id); on.scrollIntoView({ block: 'nearest' }); } else input.removeAttribute('aria-activedescendant');
    }
    function openList() {
        const found = R.suggest(input.value, titles);
        if (!found.length) { closeList(); return; }
        list.replaceChildren(...found.map((t, i) => { const li = el('li', t); li.id = 'fl-opt-' + i; li.setAttribute('role', 'option'); li.setAttribute('aria-selected', 'false'); return li; }));
        list.hidden = false; at = -1;
        input.setAttribute('aria-expanded', 'true');
    }
    const pick = (li) => { input.value = li.textContent; closeList(); input.focus(); };
    input.addEventListener('input', () => { say(''); openList(); });
    input.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            if (list.hidden) openList();
            const n = list.children.length;
            if (n) { e.preventDefault(); mark(e.key === 'ArrowDown' ? (at + 1) % n : (at - 1 + n) % n); }
        } else if (e.key === 'Enter' && active()) { e.preventDefault(); pick(active()); }
        else if (e.key === 'Escape' && !list.hidden) { e.preventDefault(); closeList(); }
    });
    list.addEventListener('pointerdown', (e) => { const li = e.target.closest('li'); if (li) { e.preventDefault(); pick(li); } });
    input.addEventListener('blur', () => setTimeout(closeList, 120));

    // ---------- sharing: the squares and the page's address, never the answer ----------
    const text = () => (window.hpTag ? window.hpTag : (t) => t)(R.shareText(no, R.standing(game().g, answer, max).marks, home));   // D520: the page's hashtags last
    const shareMsg = $('sharemsg');
    const copyText = async () => {
        try { await navigator.clipboard.writeText(text()); shareMsg.textContent = 'Copied. Paste it anywhere.'; }
        catch (e) { shareMsg.textContent = text(); }   // no clipboard: the words are shown to copy by hand
        h.used('copy');
    };
    $('copy').addEventListener('click', copyText);
    $('share').addEventListener('click', async () => {
        h.used('share');
        if (navigator.share) {
            try { await navigator.share({ text: text() }); return; } catch (e) { if (e && e.name === 'AbortError') return; }
        }
        copyText();
    });

    // ---------- start: the day's puzzle, also when a cache handed out yesterday's page ----------
    function start() {
        try { answer = R.unseal(box.dataset.seal, no); } catch (e) { say('This puzzle could not be opened. Please reload the page.'); $('play').hidden = false; return; }
        draw();
    }
    const now = R.todayNo(epoch);
    if (daily && now > no) {
        fetch(`${home}${now}/data/`, { credentials: 'omit', headers: { Accept: 'application/json' } })
            .then((r) => (r.ok ? r.json() : null))
            .then((j) => {
                if (j && j.no === now && j.seal) {
                    no = j.no; box.dataset.no = String(no); box.dataset.seal = j.seal;
                    $('no').textContent = 'No. ' + no; $('day').textContent = j.day;
                    $('line').textContent = j.line + (j.cut ? ' …' : '');
                    const prev = $('prev'); if (prev) prev.href = `${home}${no - 1}/`;
                }
            })
            .catch(() => { /* play the puzzle the page came with */ })
            .finally(start);
    } else start();
}
