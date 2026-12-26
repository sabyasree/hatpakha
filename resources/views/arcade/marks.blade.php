{{-- 2026-12-25 (UX reviews): what this browser tells about the OLDER games, read once a page and kept in
     `window.hpArc` for the welcome line and the games home:
       old     a guest (or member) really played an older game in this browser (a page merely opened does not count);
       before  … and did so before the খেলাঘর opened (config arcade.opened), or the account did: the welcome line is
               for these people only. Remembered in `hp.arc.before`, because an older game's script starts a new
               store each day and the old date is gone after the first visit;
       played  which older games were really played here, by their names in App\Support\Arcade (the games home's
               "আপনার খেলা" row);
       done    the older games finished TODAY in this browser, by their names in App\Support\Arcade (for the day's
               ছাপের কাজ: a guest's older games are known to the browser only).
     Every older game's key is in Arcade::OLD_KEYS; a key that starts "hp-c-" is a choice game too. --}}
@once
@php
    $arcOpenedDay = \App\Support\Arcade::opened();
    // an account that played before the opening; asked only while the welcome line can still show
    $arcBeforeAccount = $arcOpenedDay !== '' && \App\Support\Arcade::welcoming() && auth()->check() && ! auth()->user()->arcade_welcomed_at && \App\Support\ArcadeMine::firstDay(auth()->user());
    $arcMarks = ['keys' => \App\Support\Arcade::OLD_KEYS, 'today' => \App\Support\ArcadeScores::day(), 'opened' => $arcOpenedDay,
        'openedMs' => $arcOpenedDay !== '' ? \Illuminate\Support\Carbon::parse($arcOpenedDay, 'Asia/Kolkata')->getTimestampMs() : 0,
        'firstLines' => $arcOpenedDay !== '' ? \App\Support\FirstLines::today(\Illuminate\Support\Carbon::parse($arcOpenedDay.' 12:00:00', 'Asia/Kolkata')) : 0,
        'account' => $arcBeforeAccount];
@endphp
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
window.hpArc = (function (c) {
    var out = { old: false, before: !!c.account, done: [], played: {} }, s, seen = {};
    try { s = window.localStorage; s.getItem('hp.arc'); } catch (e) { return out; }
    var ist = function (ms) { try { return new Date(ms + 19800000).toISOString().slice(0, 10); } catch (e) { return ''; } };
    var keys = Object.keys(c.keys);
    try { for (var i = 0; i < s.length; i++) { var k = s.key(i); if (k && k.indexOf('hp-c-') === 0 && k.indexOf('-practice') < 0 && keys.indexOf(k) < 0) keys.push(k); } } catch (e) { /* the named keys are enough */ }
    keys.forEach(function (key) {
        var raw = s.getItem(key), st;
        if (raw === null) return;
        try { st = JSON.parse(raw); } catch (e) { return; }
        if (!st || typeof st !== 'object') return;
        var day = st.day && typeof st.day === 'object' ? st.day : {}, n = function (a) { return a && a.length ? a.length : 0; };
        var lines = key === 'hp.firstlines';
        // really played: an answer given, a letter placed, a clock started, a day finished
        var played = lines ? !!((st.stats && st.stats.played > 0) || Object.keys(st.games || {}).some(function (g) { return n((st.games[g] || {}).g) > 0; }))
            : !!(st.streak || n(day.results) || n(st.found) || (st.fill && Object.keys(st.fill).length) || st.end || st.ended || (key === 'hp-jal' && st.start));
        if (!played) return;
        out.old = true;
        if (c.keys[key]) out.played[c.keys[key]] = 1;
        // before the opening: a day or a clock time in the store that is older than the opening day
        if (c.opened && !out.before) {
            if (lines) out.before = Object.keys(st.games || {}).some(function (g) { return +g > 0 && +g < c.firstLines; }) || !!(st.stats && st.stats.last > 0 && st.stats.last < c.firstLines);
            else out.before = (raw.match(/\d{4}-\d{2}-\d{2}/g) || []).some(function (d) { return d < c.opened; }) || (raw.match(/\b1\d{12}\b/g) || []).some(function (t) { return +t < c.openedMs; });
        }
        // finished today
        var slug = c.keys[key], end = day.end || st.end;
        var done = lines ? false : (st.ended === true && st.date === c.today) || (!!end && (day.date === c.today || st.date === c.today || (typeof end === 'number' && ist(end) === c.today)));
        if (done && slug && !seen[slug]) { seen[slug] = 1; out.done.push(slug); }
    });
    try { if (out.before) s.setItem('hp.arc.before', '1'); else if (s.getItem('hp.arc.before')) out.before = true; } catch (e) { /* private window */ }
    if (out.before) out.old = true;
    // a guest's older games finished today go into the day's log the games home ticks its tasks from (hp.arc → log,
    // the same place a new game writes to): the server knows an older game's finish only for an account
    if (out.done.length) {
        try {
            var all = JSON.parse(s.getItem('hp.arc')) || {}, log = all.log && all.log.date === c.today ? all.log : (all.log = { date: c.today, games: {} }), changed = false;
            out.done.forEach(function (g) { if (!log.games[g]) { log.games[g] = { n: 1 }; changed = true; } });
            if (changed) s.setItem('hp.arc', JSON.stringify(all));
        } catch (e) { /* private window */ }
    }
    return out;
})(@json($arcMarks));
</script>
@endonce
