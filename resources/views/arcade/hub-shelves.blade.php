{{-- D494, D495: the খেলাঘর's shelves on the games home (/khela/aaj/). From the top: what is new today (the day's
     special, three small tasks with the month's stamp card, the mix when five games offer a short round), চালিয়ে যান
     (from this browser), the search box and the filter chips (দৈনিক/অফুরান, level, language, shelf), every game in
     one compact grid when a filter is on, then নতুন, সবাই খেলছে (real counts, or not shown), a shelf for each group,
     and the week's leaders. Every number is a real one; a shelf with nothing on it is not drawn. Nothing about
     membership is shown while the locks are off. Built to stay light with all hundred games ready: shelves below
     the fold are drawn by the browser only when they come near (content-visibility), a long shelf shows its first
     cards and the rest sit in the compact grid. --}}
@php
    use App\Support\Arcade;
    use App\Support\ArcadeDaily;
    use App\Support\ArcadeScores;
    use App\Support\Bn;
    use App\Support\Url;
    $arcShelves = Arcade::shelves();
    $arcReady = Arcade::ready();
    $arcToday = ArcadeScores::day();
    $arcNew = array_values(array_filter($arcReady, fn ($g) => Arcade::isNew($g)));
    usort($arcNew, fn ($a, $b) => [$b['since'], crc32($arcToday.$a['slug'])] <=> [$a['since'], crc32($arcToday.$b['slug'])]);
    $arcCounts = ArcadeScores::popular();
    // "জনপ্রিয়" only when real players have made a real order: three games with a count that may be told
    $arcPopular = array_values(array_filter(array_map(fn ($slug) => $arcReady[$slug] ?? null, array_keys(array_filter($arcCounts, fn ($n) => $n >= Arcade::TELL_FROM)))));
    $arcChamps = array_slice(ArcadeScores::champions(), 0, 6);
    $arcLevels = $arcLangs = $arcRhythms = [];
    foreach ($arcReady as $arcGame) {
        foreach (array_filter(Arcade::levels($arcGame)) as $arcLevel) {
            $arcLevels[$arcLevel] = true;
        }
        $arcLangs[$arcGame['lang']] = true;
        $arcRhythms[$arcGame['kind'] === 'versus' ? 'versus' : $arcGame['rhythm']] = true;
    }
    $arcShelfNo = 0;
    $arcSpecial = ArcadeDaily::special($arcToday);
    $arcTasks = ArcadeDaily::tasks($arcToday);
    $arcFacts = ArcadeDaily::facts(auth()->user(), $arcToday);
    $arcStamps = auth()->check() ? ArcadeDaily::stamps(auth()->user(), $arcToday) : null;
    $arcMonth = \Illuminate\Support\Carbon::parse($arcToday);
    $arcMix = ArcadeDaily::mix($arcToday);
    // a shelf shows this many cards; the rest are one tap away in the compact grid
    $arcShelfMax = 12;
@endphp
<section class="mx-auto max-w-[1040px] px-5 pb-4" data-arc-hub aria-label="সব খেলা">
    @if ($arcSpecial || $arcTasks || $arcMix)
        <div class="hp-arc-shelf" data-arc-today-box>
            <h2 id="aj-khelaghore" class="scroll-mt-24">আজ খেলাঘরে <small>{{ Bn::date($arcMonth) }}</small></h2>
            <div class="hp-arc-day">
                @if ($arcSpecial)
                    <a href="{{ $arcSpecial['url'] }}" class="hp-arc-special" data-arc-special="{{ $arcSpecial['slug'] }}" @if ($arcSpecial['lang'] === 'en') lang="en" @endif>
                        @include('arcade.tile', ['g' => $arcSpecial])
                        <span class="min-w-0 flex-1">
                            <span class="hp-arc-special-k" lang="bn">আজকের বিশেষ · আজ তারা দ্বিগুণ</span>
                            <b>{{ Arcade::name($arcSpecial) }}</b>
                            <span class="hp-arc-special-p">{{ Arcade::pitch($arcSpecial) }}</span>
                        </span>
                        <span class="hp-arc-special-go" lang="bn">খেলুন</span>
                    </a>
                @endif
                @if ($arcMix)
                    <a href="{{ Url::to('/khela/'.ArcadeDaily::MIX) }}" class="hp-arc-special is-mix" data-arc-mix>
                        <span class="hp-arc-tile" style="background:#CB1B32;color:#fff" aria-hidden="true"><span class="hp-arc-tile-t">৫</span></span>
                        <span class="min-w-0 flex-1">
                            <span class="hp-arc-special-k">পাঁচমিশালি · পাঁচ মিনিট</span>
                            <b>পাঁচটা খেলা, পাঁচটা ছোট দান</b>
                            <span class="hp-arc-special-p">আজ: {{ implode(', ', array_map(fn ($g) => Arcade::name($g), $arcMix)) }}</span>
                        </span>
                        <span class="hp-arc-special-go">খেলুন</span>
                    </a>
                @endif
                @if ($arcTasks)
                    <div class="hp-arc-tasks" data-arc-tasks data-facts="{{ json_encode($arcFacts, JSON_UNESCAPED_SLASHES) }}" data-month="{{ substr($arcToday, 0, 7) }}"
                        @auth data-stamp="{{ route('arcade.stamp') }}" data-csrf="{{ csrf_token() }}" data-stamped="{{ $arcStamps['today'] ? '1' : '0' }}" data-stamps="{{ json_encode($arcStamps['days']) }}" @endauth>
                        <h3>আজকের তিন কাজ <small data-arc-tasks-n>তিনটে হলে আজকের ছাপ</small></h3>
                        <ol>
                            @foreach ($arcTasks as $arcTask)
                                <li data-arc-task="{{ $arcTask['key'] }}"><a href="{{ $arcTask['url'] }}"><span class="hp-arc-task-box" aria-hidden="true"></span><span>{{ $arcTask['text'] }}</span></a></li>
                            @endforeach
                        </ol>
                        <p class="hp-arc-stamps-h">{{ Bn::MONTHS[$arcMonth->month - 1] }}-এর ছাপের খাতা <span data-arc-stamps-n>{{ $arcStamps ? Bn::num((string) $arcStamps['count']).'টি ছাপ' : '' }}</span></p>
                        <ol class="hp-arc-stamps" aria-label="এ মাসের ছাপ" data-arc-stamps>
                            @for ($arcD = 1; $arcD <= $arcMonth->daysInMonth; $arcD++)
                                <li data-d="{{ $arcD }}" class="{{ $arcStamps && in_array($arcD, $arcStamps['days'], true) ? 'is-on' : '' }} {{ $arcD === $arcMonth->day ? 'is-today' : '' }}">{{ Bn::num((string) $arcD) }}</li>
                            @endfor
                        </ol>
                        <p class="hp-arc-note">কাজগুলো রোজ বদলায়, সবার একই। ছাপের খাতা মাসের প্রথম দিনে নতুন করে শুরু হয়। @guest ছাপ থাকে এই ফোনেই। @endguest</p>
                    </div>
                @endif
            </div>
        </div>
    @endif

    <div class="hp-arc-shelf hp-arc-continue" data-arc-continue hidden>
        <h2>চালিয়ে যান</h2>
        <div class="hp-arc-run" data-arc-continue-run></div>
    </div>
    <div class="hp-arc-shelf" data-arc-suggest hidden>
        <h2>এরপর এটা <small>আপনার পছন্দের তাক থেকে একটা, নতুন তাক থেকে একটা</small></h2>
        <div class="hp-arc-run" data-arc-suggest-run></div>
    </div>

    <div class="hp-arc-shelf">
        @if (filled(config('arcade.opened')) && now('Asia/Kolkata')->toDateString() <= \Illuminate\Support\Carbon::parse((string) config('arcade.opened'))->addDays(29)->toDateString())
            {{-- PLAN 4 (10): for the first 30 days --}}
            <p class="mb-3 font-bold" data-arc-where>পুরোনো খেলাগুলো কোথায়? <a href="#ajker-khela" class="text-sky-night underline">সবার উপরে, "আজকের খেলা"-য়: আগের মতোই ↑</a></p>
        @endif
        <h2 id="shob-khela" class="scroll-mt-24">সব খেলা <small>{{ Bn::num((string) count($arcReady)) }}টি</small></h2>
        <form class="hp-arc-search" role="search" data-arc-search>
            <label for="hp-arc-q" class="sr-only">খেলা খুঁজুন</label>
            <input id="hp-arc-q" type="search" inputmode="search" autocomplete="off" placeholder="খেলার নাম লিখুন: বাংলায় বা ইংরেজিতে" maxlength="40">
        </form>
        <div class="hp-arc-filters" role="group" aria-label="খেলা বাছুন" data-arc-filters>
            <button type="button" data-filter="" aria-pressed="true">সব</button>
            @foreach (['daily' => 'দৈনিক', 'endless' => 'অফুরান', 'versus' => 'দু\'জনে'] as $arcKey => $arcLabel)
                @if (isset($arcRhythms[$arcKey]))<button type="button" data-filter="rhythm:{{ $arcKey }}" aria-pressed="false">{{ $arcLabel }}</button>@endif
            @endforeach
            @foreach (Arcade::LEVELS as $arcKey => $arcLevel)
                @if (isset($arcLevels[$arcKey]))<button type="button" data-filter="level:{{ $arcKey }}" aria-pressed="false">{{ $arcLevel[0] }}</button>@endif
            @endforeach
            @if (isset($arcLangs['en']) && count($arcLangs) > 1)
                <button type="button" data-filter="lang:bn" aria-pressed="false">বাংলা</button>
                <button type="button" data-filter="lang:en" aria-pressed="false" lang="en">English</button>
            @endif
        </div>
        <div class="hp-arc-filters" role="group" aria-label="শ্রেণি" data-arc-filters>
            @foreach ($arcShelves as $arcKey => $arcGames)
                <button type="button" data-filter="group:{{ $arcKey }}" aria-pressed="false" @if ($arcKey === 'english') lang="en" @endif>{{ Arcade::GROUPS[$arcKey][0] }} <small>{{ Bn::num((string) count($arcGames)) }}</small></button>
            @endforeach
        </div>
        <p class="mt-3"><button type="button" class="hp-arc-allbtn" data-arc-all-toggle aria-expanded="false" aria-controls="hp-arc-all">সব {{ Bn::num((string) count($arcReady)) }}টি খেলা এক নজরে</button></p>
        {{-- every game once, small: what the search box and the chips filter --}}
        <div id="hp-arc-all" class="hp-arc-compact" data-arc-all hidden>
            @foreach ($arcReady as $arcGame)
                @php
                    $arcLv = implode(' ', array_filter(Arcade::levels($arcGame)));
                    $arcQ = mb_strtolower($arcGame['bn'].' '.$arcGame['en'].' '.Arcade::GROUPS[$arcGame['group']][0].' '.Arcade::GROUPS[$arcGame['group']][1].' '.str_replace('-', ' ', $arcGame['slug']));
                @endphp
                <a href="{{ $arcGame['url'] }}" data-arc-mini="{{ $arcGame['slug'] }}" data-group="{{ $arcGame['group'] }}" data-rhythm="{{ $arcGame['kind'] === 'versus' ? 'versus' : $arcGame['rhythm'] }}" data-levels="{{ $arcLv }}" data-lang="{{ $arcGame['lang'] }}" data-q="{{ $arcQ }}" @if ($arcGame['lang'] === 'en') lang="en" @endif>
                    @include('arcade.tile', ['g' => $arcGame])
                    <span><b>{{ Arcade::name($arcGame) }}</b><small lang="bn">{{ Arcade::chip($arcGame) }}@if ($arcLv) · {{ implode(' ', array_map(fn ($l) => Arcade::LEVELS[$l][0], array_filter(Arcade::levels($arcGame)))) }}@endif</small></span>
                </a>
            @endforeach
        </div>
        <p class="mt-3 hidden font-bold" data-arc-none>এই বাছাইয়ে এখন কোনো খেলা নেই। <button type="button" class="text-sky-night underline" data-arc-clear>সব খেলা দেখান</button></p>
    </div>

    <div data-arc-shelves>
    @if ($arcNew)
        <div class="hp-arc-shelf" data-arc-shelf>
            <h2>নতুন <small>{{ count($arcNew) > $arcShelfMax ? Bn::num((string) count($arcNew)).'টির মধ্যে '.Bn::num((string) $arcShelfMax).'টি' : Bn::num((string) count($arcNew)).'টি' }}</small></h2>
            <div class="hp-arc-run">
                @foreach (array_slice($arcNew, 0, $arcShelfMax) as $arcGame)
                    @include('arcade.card', ['g' => $arcGame, 'lang' => 'bn'])
                @endforeach
            </div>
        </div>
    @endif
    @if (count($arcPopular) >= 3)
        <div class="hp-arc-shelf" data-arc-shelf data-arc-popular>
            <h2>সবাই খেলছে <small>এ সপ্তাহে সবচেয়ে বেশি খেলা হয়েছে</small></h2>
            <div class="hp-arc-run">
                @foreach (array_slice($arcPopular, 0, 6) as $arcGame)
                    @include('arcade.card', ['g' => $arcGame, 'lang' => 'bn'])
                @endforeach
            </div>
        </div>
    @endif

    @foreach ($arcShelves as $arcKey => $arcGames)
        @php
            $arcShelfNo++;
        @endphp
        <div class="hp-arc-shelf {{ $arcKey === 'kids' ? 'is-kids' : '' }} {{ $arcShelfNo > 1 ? 'is-lazy' : '' }}" id="tak-{{ $arcKey }}" data-arc-shelf data-arc-group="{{ $arcKey }}">
            <h2 @if ($arcKey === 'english') lang="en" @endif>{{ Arcade::GROUPS[$arcKey][0] }} <small lang="bn">@if (count($arcGames) > $arcShelfMax)<button type="button" class="underline" data-arc-more="{{ $arcKey }}">সব {{ Bn::num((string) count($arcGames)) }}টি দেখুন →</button>@else{{ Bn::num((string) count($arcGames)) }}টি@endif</small></h2>
            <div class="hp-arc-run">
                @foreach (array_slice($arcGames, 0, $arcShelfMax) as $arcGame)
                    @include('arcade.card', ['g' => $arcGame, 'lang' => 'bn'])
                @endforeach
            </div>
        </div>
        @if ($arcShelfNo === 2)
            {{-- one ad place, after the second shelf (D111 rules: the component shows nothing off the live site or without a slot) --}}
            <x-ad-slot spot="games" :height="250" class="!my-10" />
        @endif
    @endforeach

    @if ($arcChamps)
        <div class="hp-arc-shelf is-lazy">
            <h2>এ সপ্তাহে এগিয়ে <small><a href="{{ Url::to('/khela/board') }}#khela-dhore" class="underline">সেরাদের মঞ্চ →</a></small></h2>
            <ul class="hp-arc-champs">
                @foreach ($arcChamps as $arcChamp)
                    <li class="hp-arc-champ">
                        @include('arcade.tile', ['g' => $arcChamp['game']])
                        <span><b>{{ $arcChamp['name'] }}</b><span>{{ $arcChamp['game']['bn'] }} · {{ ArcadeScores::say($arcChamp['game'], $arcChamp['score']) }}</span></span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
    </div>
</section>
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
(function () {
    var hub = document.querySelector('[data-arc-hub]');
    if (!hub) return;
    var read = function (k) { try { return JSON.parse(localStorage.getItem(k)) || {}; } catch (e) { return {}; } };
    var write = function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) { /* a private window */ } };
    var all = read('hp.arc');
    var cards = [].slice.call(document.querySelectorAll('[data-arc-card]'));
    var today = @json($arcToday);
    cards.forEach(function (c) {
        var s = read('hp.arc.' + c.dataset.arcCard), d = s.day;
        // today's daily puzzles already finished in this browser get their tick; a game's mastery (its stars) its ring
        if (d && d.date === today && d.levels && Object.keys(d.levels).length) c.setAttribute('data-done', '');
        if (s.mastery) { c.style.setProperty('--arc-mastery', Math.min(100, s.mastery) + '%'); c.setAttribute('data-mastery', s.mastery >= 100 ? 'full' : 'some'); }
    });
    // a card for any ready game, made from its small tile in the compact grid (a shelf shows only its first cards)
    var mini = function (slug) { return hub.querySelector('[data-arc-mini="' + slug + '"]'); };
    var cardOf = function (slug) {
        var c = hub.querySelector('[data-arc-shelf] [data-arc-card="' + slug + '"]');
        if (c) return c.cloneNode(true);
        var m = mini(slug); if (!m) return null;
        var a = document.createElement('a'); a.href = m.href; a.className = 'hp-arc-card'; if (m.lang) a.lang = m.lang;
        a.appendChild(m.querySelector('.hp-arc-tile').cloneNode(true));
        var b = document.createElement('span'); b.className = 'hp-arc-card-b';
        var n = document.createElement('span'); n.className = 'hp-arc-card-n'; n.textContent = m.querySelector('b').textContent; b.appendChild(n);
        a.appendChild(b); return a;
    };
    var recent = (all.recent || []).slice(0, 4), run = hub.querySelector('[data-arc-continue-run]');
    recent.forEach(function (slug) { var c = cardOf(slug); if (c) run.appendChild(c); });
    if (run.children.length) hub.querySelector('[data-arc-continue]').hidden = false;

    // PLAN 3 (6): "এরপর এটা": one from the shelf this player finishes most, one from a shelf they have not tried
    (function () {
        var taste = all.taste || {}, minis = [].slice.call(hub.querySelectorAll('[data-arc-mini]')), played = {};
        (all.recent || []).forEach(function (s) { played[s] = 1; });
        Object.keys(all.log && all.log.games || {}).forEach(function (s) { played[s] = 1; });
        var groups = Object.keys(taste).sort(function (a, b) { return taste[b] - taste[a]; });
        if (!groups.length) return;
        var pick = function (ok) { var list = minis.filter(function (m) { return m.dataset.group !== 'kids' && !played[m.dataset.arcMini] && ok(m); }); return list.length ? list[(Date.parse(today) / 864e5 | 0) % list.length] : null; };
        var known = pick(function (m) { return m.dataset.group === groups[0]; });
        var fresh = pick(function (m) { return !taste[m.dataset.group]; });
        var box = hub.querySelector('[data-arc-suggest-run]');
        [known, fresh].forEach(function (m) { var c = m && cardOf(m.dataset.arcMini); if (c) box.appendChild(c); });
        if (box.children.length) hub.querySelector('[data-arc-suggest]').hidden = false;
    })();

    // ---- the search box and the chips: each chip narrows its own kind (rhythm, level, language, shelf); they add up
    var buttons = [].slice.call(hub.querySelectorAll('[data-arc-filters] button')), none = hub.querySelector('[data-arc-none]');
    var grid = hub.querySelector('[data-arc-all]'), shelves = hub.querySelector('[data-arc-shelves]'), q = hub.querySelector('#hp-arc-q'), toggle = hub.querySelector('[data-arc-all-toggle]');
    var minis = [].slice.call(grid.querySelectorAll('[data-arc-mini]')), on = {}, open = false;
    var apply = function () {
        var text = (q.value || '').trim().toLowerCase(), any = text !== '' || Object.keys(on).length > 0, shown = 0;
        minis.forEach(function (m) {
            var ok = (!on.group || m.dataset.group === on.group) && (!on.rhythm || m.dataset.rhythm === on.rhythm)
                && (!on.level || (' ' + m.dataset.levels + ' ').indexOf(' ' + on.level + ' ') > -1)
                && (!on.lang || m.dataset.lang === on.lang || m.dataset.lang === 'both')
                && (!text || m.dataset.q.indexOf(text) > -1);
            m.hidden = !ok; if (ok) shown++;
        });
        grid.hidden = !(any || open);
        shelves.hidden = any;
        none.classList.toggle('hidden', !any || shown > 0);
        toggle.setAttribute('aria-expanded', String(!grid.hidden));
        buttons.forEach(function (b) { var f = b.dataset.filter.split(':'); b.setAttribute('aria-pressed', String(f[0] ? on[f[0]] === f[1] : !any)); });
    };
    var clear = function () { on = {}; q.value = ''; apply(); };
    buttons.forEach(function (b) {
        b.addEventListener('click', function () {
            var f = b.dataset.filter.split(':');
            if (!f[0]) return clear();
            if (on[f[0]] === f[1]) delete on[f[0]]; else on[f[0]] = f[1];
            apply();
        });
    });
    q.addEventListener('input', apply);
    hub.querySelector('[data-arc-search]').addEventListener('submit', function (e) { e.preventDefault(); var first = minis.filter(function (m) { return !m.hidden; })[0]; if (first && q.value.trim()) location.href = first.href; });
    toggle.addEventListener('click', function () { open = grid.hidden; apply(); });
    hub.querySelector('[data-arc-clear]').addEventListener('click', clear);
    [].forEach.call(hub.querySelectorAll('[data-arc-more]'), function (b) { b.addEventListener('click', function () { on = { group: b.dataset.arcMore }; q.value = ''; apply(); document.getElementById('shob-khela').scrollIntoView(); }); });
    // a link to a kind from elsewhere on the page: #doinik shows the daily games
    [].forEach.call(document.querySelectorAll('[data-arc-show]'), function (a) { a.addEventListener('click', function () { var f = a.dataset.arcShow.split(':'); on = {}; on[f[0]] = f[1]; q.value = ''; apply(); }); });

    // ---- আজকের তিন কাজ: ticked from what this browser (and, signed in, the account) finished today
    var box = hub.querySelector('[data-arc-tasks]');
    if (box) {
        var facts = JSON.parse(box.dataset.facts), log = all.log && all.log.date === facts.day ? all.log.games || {} : {}, done = {};
        Object.keys(log).forEach(function (s) { if (facts.games[s]) done[s] = log[s]; });
        facts.done.forEach(function (s) { if (!done[s]) done[s] = { n: 1 }; });
        var slugs = Object.keys(done);
        var is = function (key) {
            var f = key.split(':');
            if (f[0] === 'shelf') return slugs.some(function (s) { return facts.games[s][0] === f[1]; });
            if (f[0] === 'special') return !!done[facts.special];
            if (f[0] === 'daily') return slugs.some(function (s) { return facts.games[s][1] === 1; });
            if (f[0] === 'three') return slugs.length >= 3;
            if (f[0] === 'new') return slugs.some(function (s) { return done[s].first; });
            return false;
        };
        var items = [].slice.call(box.querySelectorAll('[data-arc-task]')), n = 0;
        items.forEach(function (li) { if (is(li.dataset.arcTask)) { li.classList.add('is-done'); n++; } });
        var bn = function (x) { return String(x).replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }); };
        var month = box.dataset.month, day = parseInt(facts.day.slice(8), 10);
        var mine = all.stamps && all.stamps.month === month ? all.stamps.days || [] : [];
        var server = box.dataset.stamps ? JSON.parse(box.dataset.stamps) : [];
        if (n === items.length && items.length) {
            if (mine.indexOf(day) < 0) { mine.push(day); all = read('hp.arc'); all.stamps = { month: month, days: mine }; write('hp.arc', all); }
            box.querySelector('[data-arc-tasks-n]').textContent = 'আজকের ছাপ পেয়ে গেছেন ✓';
            if (box.dataset.stamp && box.dataset.stamped === '0') {
                fetch(box.dataset.stamp, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': box.dataset.csrf, Accept: 'application/json' } }).catch(function () {});
            }
        } else if (n) box.querySelector('[data-arc-tasks-n]').textContent = bn(n) + 'টি হয়েছে, আর ' + bn(items.length - n) + 'টি';
        var have = {}; mine.concat(server).forEach(function (d) { have[d] = 1; });
        [].forEach.call(box.querySelectorAll('[data-arc-stamps] li'), function (li) { if (have[li.dataset.d]) li.classList.add('is-on'); });
        box.querySelector('[data-arc-stamps-n]').textContent = Object.keys(have).length ? bn(Object.keys(have).length) + 'টি ছাপ' : '';
    }
})();
</script>
