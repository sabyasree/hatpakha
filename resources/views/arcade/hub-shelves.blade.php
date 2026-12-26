{{-- D494, D495, D499: the খেলাঘর's shelves on the games home (/khela/aaj/), inside the hub's own wrapper. From the
     top: what is new today (the day's special, the mix when five games offer a short round, three small tasks with the
     month's stamp card folded away), the new daily puzzles as one row, then ONE ROW A SHELF (the first cards and
     "সব দেখুন"), সবাই খেলছে (real counts, or not shown), the week's leaders, and last "সব খেলা": the search box, the
     filter chips (দৈনিক/অফুরান, level, language, shelf) and every game in one compact grid. Every number is a real
     one; a shelf with nothing on it is not drawn. Nothing about membership is shown while the locks are off. Built
     to stay light with all hundred games ready: shelves below the fold are drawn by the browser only when they come
     near (content-visibility). --}}
@php
    use App\Support\Arcade;
    use App\Support\ArcadeDaily;
    use App\Support\ArcadeScores;
    use App\Support\Bn;
    use App\Support\Url;
    $arcShelves = Arcade::hubShelves();
    $arcReady = Arcade::ready();
    $arcToday = ArcadeScores::day();
    $arcNew = array_values(array_filter($arcReady, fn ($g) => Arcade::isNew($g)));
    usort($arcNew, fn ($a, $b) => [$b['since'], crc32($arcToday.$a['slug'])] <=> [$a['since'], crc32($arcToday.$b['slug'])]);
    $arcCounts = ArcadeScores::popular();
    // "জনপ্রিয়" only when real players have made a real order: three games with a count that may be told
    $arcPopular = array_values(array_filter(array_map(fn ($slug) => $arcReady[$slug] ?? null, array_keys(array_filter($arcCounts, fn ($n) => $n >= Arcade::TELL_FROM)))));
    // D507: nobody "leads" a game with nothing: a lost day's 0 points is not shown here (a time, where less is better, always is)
    $arcChamps = array_slice(array_values(array_filter(ArcadeScores::champions(), fn ($c) => $c['score'] > 0 || ($c['game']['score']['dir'] ?? 'high') === 'low')), 0, 6);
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
    @if ($arcSpecial || $arcTasks || $arcMix)
        <div class="hp-kg-shelf" data-arc-today-box>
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
                        <h3>ছাপের কাজ <small data-arc-tasks-n>তিনটে হলে আজকের ছাপ</small></h3>
                        <ol>
                            @foreach ($arcTasks as $arcTask)
                                <li data-arc-task="{{ $arcTask['key'] }}"><a href="{{ $arcTask['url'] }}"><span class="hp-arc-task-box" aria-hidden="true"></span><span>{{ $arcTask['text'] }}</span></a></li>
                            @endforeach
                        </ol>
                        <details class="hp-arc-stampbook">
                            <summary>{{ Bn::MONTHS[$arcMonth->month - 1] }}-এর ছাপের খাতা <span data-arc-stamps-n>{{ $arcStamps ? Bn::num((string) $arcStamps['count']).'টি ছাপ' : '' }}</span></summary>
                            <ol class="hp-arc-stamps" aria-label="এ মাসের ছাপ" data-arc-stamps>
                                @for ($arcD = 1; $arcD <= $arcMonth->daysInMonth; $arcD++)
                                    <li data-d="{{ $arcD }}" class="{{ $arcStamps && in_array($arcD, $arcStamps['days'], true) ? 'is-on' : '' }} {{ $arcD === $arcMonth->day ? 'is-today' : '' }}">{{ Bn::num((string) $arcD) }}</li>
                                @endfor
                            </ol>
                            <p class="hp-arc-note">কাজগুলো রোজ বদলায়, সবার একই। ছাপের খাতা মাসের প্রথম দিনে নতুন করে শুরু হয়। এগুলো আজকের তিন খেলার বাইরে, বাড়তি। @guest ছাপ থাকে এই ফোন বা কম্পিউটারেই। @endguest</p>
                        </details>
                    </div>
                @endif
            </div>
        </div>
    @endif

    <div data-arc-shelves>
    @if (! empty($arcadeDaily))
        {{-- D494: the new daily puzzles: one more way to a full day (each is worth 100 a day in the league, like every
             game). D495: with many of them, six a day here in turn (every one has its days); the rest one tap away. --}}
        <div class="hp-kg-shelf" data-arc-shelf>
            <h2><span><i class="hp-kg-shelf-i" style="background:#CB1B32;color:#fff" aria-hidden="true">১</i>নতুন দৈনিক খেলা</span> <small><span class="max-[479px]:hidden">রোজ একটা করে, সবার একই · </span><a href="#shob-khela" class="underline" data-arc-show="rhythm:daily">সব {{ Bn::num((string) count($arcadeDaily)) }}টি →</a></small></h2>
            <div class="hp-kg-run is-big" data-arc-daily>
                @foreach (array_slice($arcadeDaily, 0, 6) as $arcGame)
                    @include('arcade.card', ['g' => $arcGame, 'lang' => 'bn'])
                @endforeach
            </div>
        </div>
    @endif
    @if ($arcNew && count($arcNew) <= $arcShelfMax)
        {{-- a "new" shelf only while a few games are new: on the opening month nearly every game is, and each card says so --}}
        <div class="hp-kg-shelf" data-arc-shelf>
            <h2>নতুন <small>{{ count($arcNew) > $arcShelfMax ? Bn::num((string) count($arcNew)).'টির মধ্যে '.Bn::num((string) $arcShelfMax).'টি' : Bn::num((string) count($arcNew)).'টি' }}</small></h2>
            <div class="hp-kg-run">
                @foreach (array_slice($arcNew, 0, $arcShelfMax) as $arcGame)
                    @include('arcade.card', ['g' => $arcGame, 'lang' => 'bn'])
                @endforeach
            </div>
        </div>
    @endif
    @if (count($arcPopular) >= 3)
        <div class="hp-kg-shelf" data-arc-shelf data-arc-popular>
            <h2>সবাই খেলছে <small>এ সপ্তাহে সবচেয়ে বেশি খেলা হয়েছে</small></h2>
            <div class="hp-kg-run">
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
        @php $arcHub = Arcade::HUB[$arcKey] ?? [Arcade::GROUPS[$arcKey][0], '', 'paper']; @endphp
        <div class="hp-kg-shelf {{ $arcKey === 'kids' ? 'is-kids' : '' }} {{ $arcShelfNo > 1 ? 'is-lazy' : '' }}" id="tak-{{ $arcKey }}" data-arc-shelf data-arc-group="{{ $arcKey }}">
            <h2><span @if ($arcKey === 'english') lang="en" @endif><i class="hp-kg-shelf-i" lang="bn" style="background:{{ Arcade::COLOURS[$arcHub[2]][0] }};color:{{ Arcade::COLOURS[$arcHub[2]][1] }}" aria-hidden="true">{{ $arcHub[1] }}</i>{{ Arcade::GROUPS[$arcKey][0] }}</span> <small lang="bn"><button type="button" class="underline" data-arc-more="{{ $arcKey }}">সব {{ Bn::num((string) count($arcGames)) }}টি দেখুন →</button></small></h2>
            <div class="hp-kg-run">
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

    </div>

    <div class="hp-kg-shelf hp-kg-all" data-arc-spy="all">
        @if (filled(config('arcade.opened')) && now('Asia/Kolkata')->toDateString() <= \Illuminate\Support\Carbon::parse((string) config('arcade.opened'))->addDays(29)->toDateString())
            {{-- PLAN 4 (10): for the first 30 days --}}
            <p class="mb-3 font-bold" data-arc-where>পুরোনো খেলাগুলো কোথায়? <a href="#ajker-khela" class="inline-flex min-h-11 items-center text-sky-night underline">সবার উপরে, "আজকের খেলা"-য়: আগের মতোই ↑</a></p>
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
        <p class="mt-3"><button type="button" class="hp-arc-allbtn" data-arc-all-toggle aria-expanded="false" aria-controls="hp-arc-all" data-open="সব {{ Bn::num((string) count($arcReady)) }}টি খেলা এক নজরে" data-shut="তালিকা গুটিয়ে রাখুন">সব {{ Bn::num((string) count($arcReady)) }}টি খেলা এক নজরে</button></p>
        {{-- every game once, small: what the search box and the chips filter --}}
        <div id="hp-arc-all" class="hp-arc-compact" data-arc-all hidden>
            {{-- D506: written tight (no indentation inside the loop): a hundred entries of leading spaces were 24 KB of the page.
                 A game's own names and lines stand in data-q, already folded; what a whole shelf or rhythm is found by
                 stands once in the script (Arcade::searchShared). --}}
@foreach ($arcReady as $arcGame)
@php $arcLv = implode(' ', array_filter(Arcade::levels($arcGame))); @endphp
<a href="{{ $arcGame['url'] }}" data-arc-mini="{{ $arcGame['slug'] }}" data-group="{{ $arcGame['group'] }}" data-rhythm="{{ $arcGame['kind'] === 'versus' ? 'versus' : $arcGame['rhythm'] }}" data-levels="{{ $arcLv }}" data-lang="{{ $arcGame['lang'] }}" data-q="{{ Arcade::searchOwn($arcGame) }}" @if ($arcGame['lang'] === 'en') lang="en" @endif>@include('arcade.tile', ['g' => $arcGame])<span><b>{{ Arcade::name($arcGame) }}</b><small lang="bn">{{ Arcade::chip($arcGame) }}@if ($arcLv) · {{ implode(' ', array_map(fn ($l) => Arcade::LEVELS[$l][0], array_filter(Arcade::levels($arcGame)))) }}@endif</small></span></a>
            @endforeach
        </div>
        <p class="mt-3 hidden font-bold" data-arc-none><span data-arc-none-text>এই বাছাইয়ে এখন কোনো খেলা নেই।</span> <button type="button" class="inline-flex min-h-11 items-center text-sky-night underline" data-arc-clear>সব খেলা দেখান</button><span class="mt-1 hidden font-normal text-ink2" data-arc-none-old>পুরোনো খেলাগুলো আছে সবার উপরে, "আজকের খেলা"-য়। <a href="#ajker-khela" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">উপরে যান ↑</a></span></p>
    </div>
    {{-- D499, D504: the week's leaders stand after the shelves and the list of every game: each game's first name
         with a medal mark, the player's initial, and the game's own drawing --}}
    @if ($arcChamps)
        <div class="hp-kg-shelf is-lazy" data-arc-champs>
            <h2>এ সপ্তাহে এগিয়ে <small><a href="{{ Url::to('/khela/board') }}#khela-dhore" class="underline">সেরাদের তালিকা →</a></small></h2>
            <ul class="hp-kg-champs">
                @foreach ($arcChamps as $arcChamp)
                    <li class="hp-kg-champ">
                        <span class="hp-kg-champ-a" aria-hidden="true">{{ mb_substr($arcChamp['name'], 0, 1) }}<i>১</i></span>
                        <span class="hp-kg-champ-b"><b>{{ $arcChamp['name'] }}</b><span @if ($arcChamp['game']['lang'] === 'en') lang="en" @endif>{{ Arcade::name($arcChamp['game']) }}</span><span class="hp-kg-champ-s">{{ ArcadeScores::say($arcChamp['game'], $arcChamp['score']) }}</span></span>
                        @include('arcade.tile', ['g' => $arcChamp['game']])
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
(function () {
    var hub = document.querySelector('[data-arc-hub]');
    if (!hub) return;
    var read = function (k) { try { return JSON.parse(localStorage.getItem(k)) || {}; } catch (e) { return {}; } };
    var write = function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) { /* a private window */ } };
    var bn = function (x) { return String(x).replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }); };
    var all = read('hp.arc');
    var cards = [].slice.call(document.querySelectorAll('[data-arc-card]'));
    var today = @json($arcToday);
    // D507: the levels a member has played, from the account (so the dots are right on a new phone too); a guest's from this browser
    var played = @json(auth()->check() ? array_map('array_keys', ArcadeScores::bests(auth()->user())) : (object) []);
    // D508: আজকের তিন: a game finished in this browser today gets its tick (a member's come ticked from the account);
    // the count and the "start" button follow. "হঠাৎ খেলা" opens a game by chance, not one played today where it can.
    var three = [].slice.call(hub.querySelectorAll('[data-three]')), doneToday = function (slug) { var d = read('hp.arc.' + slug).day; return !!(d && d.date === today && d.levels && Object.keys(d.levels).length); };
    if (three.length) {
        var n = 0, next = null;
        three.forEach(function (a) {
            if (doneToday(a.dataset.three)) { a.classList.add('is-done'); a.querySelector('.hp-kg-old-ok').hidden = false; }
            if (a.classList.contains('is-done')) n++; else if (!next) next = a;
        });
        var count = hub.querySelector('[data-three-n]'), go = hub.querySelector('[data-three-go]');
        if (count) count.textContent = bn(three.length) + '-এর মধ্যে ' + bn(n) + 'টা হল';
        if (go) { if (next) { go.href = next.href; if (n) go.textContent = 'পরেরটা খেলুন →'; } else go.hidden = true; }
    }
    var rand = hub.querySelector('[data-arc-random]');
    if (rand) rand.addEventListener('click', function (e) {
        var pool = [].slice.call(hub.querySelectorAll('[data-arc-mini]')).filter(function (m) { return m.dataset.lang !== 'en' && m.dataset.group !== 'kids' && m.dataset.rhythm !== 'versus' && m.getAttribute('href').indexOf('/khela/') > -1; });
        var fresh = pool.filter(function (m) { return !doneToday(m.dataset.arcMini) && !(all.day === today && all.todayPlays && all.todayPlays[m.dataset.arcMini]); });
        var list = fresh.length ? fresh : pool;
        if (!list.length) return;
        e.preventDefault(); location.href = list[Math.floor(Math.random() * list.length)].href;
    });
    // the older daily games stand open beside the sign on a wide screen; on a phone they are one tap away
    var allToday = hub.querySelector('[data-arc-alltoday]');
    if (allToday && ((window.matchMedia && matchMedia('(min-width: 768px)').matches) || location.hash === '#ajker-shob')) allToday.open = true;
    cards.forEach(function (c) {
        var s = read('hp.arc.' + c.dataset.arcCard), d = s.day;
        // today's daily games already finished in this browser get their tick; a game's mastery shows as one to three stars
        if (d && d.date === today && d.levels && Object.keys(d.levels).length) c.setAttribute('data-done', '');
        // D506: "নতুন" only on a game this browser has not played yet
        var tag = c.querySelector('.hp-arc-new'); if (tag && (Object.keys(s).length || (all.plays && all.plays[c.dataset.arcCard]))) tag.remove();
        if (s.mastery) {
            var k = s.mastery >= 100 ? 3 : s.mastery >= 50 ? 2 : 1, st = c.querySelector('[data-arc-stars]');
            c.setAttribute('data-mastery', s.mastery >= 100 ? 'full' : 'some');
            if (st) { st.setAttribute('data-n', k); st.lastElementChild.textContent = 'তিনটে তারার ' + bn(k) + 'টা পেয়েছেন'; st.hidden = false; }
        }
        // D507: a dot for each level of the game, filled for the levels played (only once one has been)
        var lv = (c.dataset.levels || '').split(' ').filter(Boolean), got = lv.filter(function (l) { return (s.best && s.best[l] !== undefined) || (played[c.dataset.arcCard] || []).indexOf(l) > -1; });
        var meta = c.querySelector('.hp-arc-card-m');
        if (lv.length > 1 && got.length && meta) {
            var dots = document.createElement('span'); dots.className = 'hp-arc-lv'; dots.setAttribute('data-arc-lv', '');
            lv.forEach(function (l) { var i = document.createElement('i'); if (got.indexOf(l) > -1) i.className = 'is-on'; dots.appendChild(i); });
            var sr = document.createElement('span'); sr.className = 'sr-only'; sr.textContent = bn(lv.length) + 'টা স্তরের ' + bn(got.length) + 'টা খেলেছেন'; dots.appendChild(sr);
            meta.appendChild(dots);
        }
    });
    // … and on six cards a shelf at most
    [].forEach.call(hub.querySelectorAll('[data-arc-shelf], [data-arc-starter]'), function (sh) { [].slice.call(sh.querySelectorAll('.hp-arc-new'), 6).forEach(function (t) { t.remove(); }); });
    // ---- the search box and the chips: each chip narrows its own kind (rhythm, level, language, shelf); they add up
    // the same folding as App\Support\Arcade::fold() (ArcadeUxFixTest runs both on the same words)
    var fold = {!! Arcade::FOLD_JS !!};
    // the words a whole shelf, a rhythm or every game is found by (written once, not on each tile)
    var shared = @json(Arcade::searchShared());
    var buttons = [].slice.call(hub.querySelectorAll('[data-arc-filters] button')), rows = [].slice.call(hub.querySelectorAll('[data-arc-filters]')), none = hub.querySelector('[data-arc-none]');
    var grid = hub.querySelector('[data-arc-all]'), q = hub.querySelector('#hp-arc-q'), toggle = hub.querySelector('[data-arc-all-toggle]');
    // from a laptop up the whole list is open, as it is for a visitor who came for it (#shob-khela)
    var minis = [].slice.call(grid.querySelectorAll('[data-arc-mini]')), on = {}, open = (window.matchMedia && matchMedia('(min-width: 1024px)').matches) || location.hash === '#shob-khela';
    var apply = function () {
        var text = fold(q.value).replace(/\|/g, ''), any = text !== '' || Object.keys(on).length > 0, shown = 0;
        minis.forEach(function (m) {
            var ok = (!on.group || m.dataset.group === on.group) && (!on.rhythm || m.dataset.rhythm === on.rhythm)
                && (!on.level || (' ' + m.dataset.levels + ' ').indexOf(' ' + on.level + ' ') > -1)
                && (!on.lang || m.dataset.lang === on.lang || m.dataset.lang === 'both')
                && (!text || m.dataset.q.indexOf(text) > -1 || (shared.group[m.dataset.group] || '').indexOf(text) > -1 || (shared.rhythm[m.dataset.rhythm] || '').indexOf(text) > -1 || shared.all.indexOf(text) > -1);
            m.hidden = !ok; if (ok) shown++;
        });
        grid.hidden = !(any || open);
        none.classList.toggle('hidden', !any || shown > 0);
        // a typed name that finds nothing is not a matter of the chips: say so, and say where the older games are
        none.querySelector('[data-arc-none-text]').textContent = text ? 'এই নামে কোনো খেলা পাইনি।' : 'এই বাছাইয়ে এখন কোনো খেলা নেই।';
        none.querySelector('[data-arc-none-old]').classList.toggle('hidden', !text);
        none.querySelector('[data-arc-none-old]').classList.toggle('block', !!text);
        // while a name is being typed the chip rows step aside, so the results stand right under the box (a phone's keyboard leaves little room)
        rows.forEach(function (r) { r.hidden = text !== ''; });
        toggle.parentNode.hidden = text !== '';
        toggle.setAttribute('aria-expanded', String(!grid.hidden));
        toggle.textContent = grid.hidden ? toggle.dataset.open : toggle.dataset.shut;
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
    q.addEventListener('keydown', function (e) { if (e.key === 'Escape' && q.value) { e.preventDefault(); q.value = ''; apply(); } });
    hub.querySelector('[data-arc-search]').addEventListener('submit', function (e) { e.preventDefault(); var first = minis.filter(function (m) { return !m.hidden; })[0]; if (first && q.value.trim()) location.href = first.href; });
    toggle.addEventListener('click', function () { open = grid.hidden; apply(); });
    hub.querySelector('[data-arc-clear]').addEventListener('click', clear);
    [].forEach.call(hub.querySelectorAll('[data-arc-more]'), function (b) { b.addEventListener('click', function () { on = { group: b.dataset.arcMore }; q.value = ''; apply(); document.getElementById('shob-khela').scrollIntoView(); }); });
    apply();
    // ---- D499, D504: the chip row. It stays under the site's small header (which comes and goes with the scrolling:
    // the row follows it), scrolls sideways with faded edges, and marks the shelf being read
    var bar = hub.querySelector('[data-arc-jumpbar]'), jump = hub.querySelector('[data-arc-jump]');
    if (jump) {
        jump.querySelector('.is-all').addEventListener('click', function () { open = true; apply(); });
        jump.querySelector('[data-arc-find]').addEventListener('click', function (e) { e.preventDefault(); open = true; apply(); document.getElementById('shob-khela').scrollIntoView(); q.focus({ preventScroll: true }); });
        var compact = document.querySelector('[data-dnav-compact]');
        var stick = function () { bar.style.setProperty('--kg-top', (compact && compact.hasAttribute('data-shown') && compact.offsetHeight ? compact.offsetHeight : 0) + 'px'); };
        if (compact && 'MutationObserver' in window) { new MutationObserver(stick).observe(compact, { attributes: true, attributeFilter: ['data-shown'] }); window.addEventListener('resize', stick); }
        stick();
        var edges = function () { bar.toggleAttribute('data-more-left', jump.scrollLeft > 6); bar.toggleAttribute('data-more-right', jump.scrollLeft + jump.clientWidth < jump.scrollWidth - 6); };
        jump.addEventListener('scroll', edges, { passive: true }); window.addEventListener('resize', edges); edges();
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(edges);
        [].forEach.call(bar.querySelectorAll('[data-arc-jump-by]'), function (b) { b.addEventListener('click', function () { jump.scrollBy({ left: Number(b.dataset.arcJumpBy) * jump.clientWidth * .7, behavior: 'smooth' }); }); });
        if ('IntersectionObserver' in window) {
            var chips = {}, seen = {}, order = [];
            [].forEach.call(jump.querySelectorAll('[data-arc-jump-to]'), function (c) { chips[c.dataset.arcJumpTo] = c; order.push(c.dataset.arcJumpTo); });
            var mark = function () {
                // between two shelves the last one stays marked; at the top of the page it is today's games
                var now = order.filter(function (k) { return seen[k]; })[0] || (window.scrollY < 200 ? 'day' : null);
                if (!now) return;
                order.forEach(function (k) {
                    if (k === now) { if (!chips[k].hasAttribute('aria-current')) { chips[k].setAttribute('aria-current', 'true'); jump.scrollTo({ left: chips[k].offsetLeft - jump.clientWidth / 2 + chips[k].offsetWidth / 2, behavior: 'smooth' }); } }
                    else chips[k].removeAttribute('aria-current');
                });
            };
            // a shelf is "being read" while it crosses a band under the pinned row
            var io = new IntersectionObserver(function (es) { es.forEach(function (e) { seen[e.target.dataset.arcGroup || e.target.dataset.arcSpy] = e.isIntersecting; }); mark(); }, { rootMargin: '-144px 0px -55% 0px' });
            [].forEach.call(hub.querySelectorAll('[data-arc-group], [data-arc-spy]'), function (sh) { io.observe(sh); });
        }
    }
    // a link to a kind from elsewhere on the page: #doinik shows the daily games
    [].forEach.call(document.querySelectorAll('[data-arc-show]'), function (a) { a.addEventListener('click', function () { var f = a.dataset.arcShow.split(':'); on = {}; on[f[0]] = f[1]; q.value = ''; apply(); }); });
    // a search starts from every game: a chip left on from before does not hide what is typed (it did: "গোলক" found nothing under দু'জনে)
    q.addEventListener('focus', function () { if (Object.keys(on).length && !q.value) { on = {}; apply(); } });

    // ---- ছাপের কাজ: ticked from what this browser (and, signed in, the account) finished today
    var box = hub.querySelector('[data-arc-tasks]');
    if (box) {
        var facts = JSON.parse(box.dataset.facts), log = all.log && all.log.date === facts.day ? all.log.games || {} : {}, done = {};
        Object.keys(log).forEach(function (s) { if (facts.games[s]) done[s] = log[s]; });
        facts.done.forEach(function (s) { if (!done[s]) done[s] = { n: 1 }; });
        // the older games' pages write a guest's finished games of today here (hp.arc.old: {date, done: [slug…]})
        var was = read('hp.arc.old');
        if (was.date === facts.day) (was.done || []).forEach(function (s) { if (facts.games[s] && !done[s]) done[s] = { n: 1 }; });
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
        var month = box.dataset.month, day = parseInt(facts.day.slice(8), 10);
        var mine = all.stamps && all.stamps.month === month ? all.stamps.days || [] : [];
        var server = box.dataset.stamps ? JSON.parse(box.dataset.stamps) : [];
        if (n === items.length && items.length) {
            if (mine.indexOf(day) < 0) { mine.push(day); all = read('hp.arc'); all.stamps = { month: month, days: mine }; write('hp.arc', all); }
            box.querySelector('[data-arc-tasks-n]').textContent = 'আজকের ছাপ পেয়ে গেছেন ✓';
            if (box.dataset.stamp && box.dataset.stamped === '0') {
                fetch(box.dataset.stamp, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': box.dataset.csrf, Accept: 'application/json' } }).catch(function () {});
            }
        } else if (n) box.querySelector('[data-arc-tasks-n]').textContent = bn(n) + ' / ' + bn(items.length) + ' হয়েছে';
        var have = {}; mine.concat(server).forEach(function (d) { have[d] = 1; });
        [].forEach.call(box.querySelectorAll('[data-arc-stamps] li'), function (li) { if (have[li.dataset.d]) li.classList.add('is-on'); });
        box.querySelector('[data-arc-stamps-n]').textContent = Object.keys(have).length ? bn(Object.keys(have).length) + 'টি ছাপ' : '';
    }
})();
</script>
