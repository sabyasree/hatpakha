{{-- D243: today's games in one place (with a game designer and a UX designer): what is done, what is left, today's
     points and who is ahead this month. A guest sees which games are open and which need an account. --}}
@php
    use App\Support\Bn;
    use App\Support\GameScores;
    use App\Support\Url;
    use App\Support\WordGame;
    $day = now('Asia/Kolkata')->toDateString();
    $got = $today['games'] ?? [];
    $cards = [
        ['word', 'অক্ষর সাজাও', 'অক্ষর সাজিয়ে পাঁচটা শব্দ', Url::to('/khela'), 100, true, ['শ', 'ব্দ']],
        ['riddle', 'ধাঁধা', 'রোজ দুটো: সহজ আর কঠিন', Url::to('/khela/dhadha'), 100, true, ['ধাঁ', 'ধা']],
        ['cross', 'শব্দজব্দ', 'সূত্র দেখে ছক ভরুন, তিন স্তর', WordGame::crosswordUrl($me ? 'medium' : 'easy'), 100, true, ['ছ', 'ক']],
        ['probad', 'প্রবাদ পূরণ', 'চারটে প্রবাদ, একটা করে শব্দ নেই', Url::to('/khela/probad'), 100, false, ['প্র', 'বা']],
    ];
    if (\App\Support\WordChoice::open()) {   // D328
        $cards[] = ['banan', 'বানান যাচাই', 'চারটে বানানের কোনটা ঠিক?', Url::to('/khela/banan'), 100, true, ['বা', 'ন']];
        $cards[] = ['ekshobde', 'এক কথায় প্রকাশ', 'পাঁচটা কথা, এক শব্দে বলুন', Url::to('/khela/ek-shobde'), 100, false, ['এ', 'ক']];
        $cards[] = ['jal', 'অক্ষরজাল', 'তিন মিনিটে যত শব্দ পান', Url::to('/khela/akshorjal'), 100, false, ['জা', 'ল']];
    }
    // D330: today's three on top, the rest below
    $three = GameScores::suggest($me);
    $byKey = collect($cards)->keyBy(0);
    $top = collect($three)->map(fn ($k) => $byKey[$k] ?? null)->filter()->values()->all();
    $others = collect($cards)->reject(fn ($c) => in_array($c[0], $three, true))->values()->all();
    $isDoneKey = fn ($k) => (bool) (collect($today['groups'] ?? [])->firstWhere('key', $k)['done'] ?? false);
    $top = collect($top)->sortBy(fn ($c) => $isDoneKey($c[0]) ? 1 : 0)->values()->all();   // the ones still to play first
    // D508 (owner, 2026-12-25): "আজকের তিন" are three featured daily games of the খেলাঘর (Arcade::three): শব্দপাখা, এক টানে
    // and one that changes with the day. A member's finished ones are ticked from the account, a guest's by the page's
    // script from this browser. The older daily games stand one tap below ("আজকের সব খেলা").
    $hubThree = \App\Support\Arcade::three($day);
    $hubThreeDone = $me ? array_keys(array_intersect_key(\App\Support\ArcadeScores::today($me, $day), array_flip(array_column($hubThree, 'slug')))) : [];
    $hubSurprise = \App\Support\Arcade::surprise($day);
    $startAt = collect($hubThree)->first(fn ($g) => ! in_array($g['slug'], $hubThreeDone, true));
    $doneCount = collect($today['groups'] ?? [])->where('done', true)->count();
    $quiz = \App\Support\WeeklyQuiz::live();
    $quizDone = $me && $quiz && \App\Support\WeeklyQuiz::played($me, $day);
    $groups = collect($today['groups'] ?? [])->keyBy('key');
    $lead = $month['rows'][0] ?? null;
    $wk = GameScores::board('sweek', $me, 1);   // D329
    $wlead = $wk['rows'][0] ?? null;
    $mine = $month['mine'] ?? null;
@endphp
<x-layouts.app :seo="$seo">
    @push('head')
        @vite('resources/css/arcade.css')
    @endpush
    {{-- D494, D499, D504: the games home is the খেলাঘর. One page on the header's own grid, from the top: the sign beside
         today's games (side by side on a wide screen, so the day's games are in the first screen for a guest and a
         member alike; one under the other on a phone), a row of shelf chips that stays under the site's header while
         the page is read, the player's own games (or, on a first visit, six to start with), what is new today, then
         one row a shelf. The count is of the games that can be played NOW, never of the planned ones. --}}
    @php
        $hubAll = \App\Support\Arcade::all();
        $hubOld = ['word' => 'shobdo', 'riddle' => 'dhadha', 'cross' => 'shobdojobdo', 'probad' => 'probad', 'banan' => 'banan', 'ekshobde' => 'ek-shobde', 'jal' => 'akshorjal', 'quiz' => 'quiz'];
        $hubCount = Bn::num((string) count(\App\Support\Arcade::ready()));
    @endphp
    <div class="hp-kg" data-arc-hub>
        <div class="hp-kg-top">
            <div class="hp-kg-nav">@include('partials.game-nav', ['on' => 'hub', 'welcome' => false, 'festival' => false])</div>
            <div class="hp-kg-hero">
                <p class="font-hand hp-kg-hero-k">রোজ নতুন খেলা</p>
                <h1><span>খেলাঘর</span></h1>
                <p class="hp-kg-hero-n" data-arc-count>{{ $hubCount }}টি খেলা: শব্দ, অঙ্ক, বুদ্ধি; বাংলায় আর ইংরেজিতে।</p>
                @if ($playedToday >= \App\Support\Arcade::TELL_FROM)<p class="hp-kg-hero-t" data-arc-today>আজ {{ Bn::num(number_format($playedToday)) }} বার খেলা শুরু হয়েছে</p>@endif
                {{-- three tiles fly out of the fan (wide screens only; a phone never fetches them) --}}
                <span class="hp-kg-hero-fly" aria-hidden="true">
                    {{-- D506: three of today's games, whose drawings stand in the page already (below): nothing more is fetched --}}
                    @foreach (['dhadha', 'shobdojobdo', 'quiz'] as $flySlug)
                        @if (isset($hubAll[$flySlug]))@include('arcade.tile', ['g' => $hubAll[$flySlug], 'ref' => true])@endif
                    @endforeach
                </span>
            </div>
            <div class="hp-kg-day" data-arc-spy="day">
                <div class="hp-kg-dayhead">
                    <h2 id="ajker-khela">আজকের খেলা</h2>
                    @if ($startAt)<a href="{{ $startAt['url'] }}" class="hp-kg-daygo" data-three-go>{{ $hubThreeDone ? 'পরেরটা খেলুন →' : 'শুরু করুন →' }}</a>@endif
                </div>
                {{-- D506: where the day stands, in one line: under the heading on a wide screen, under the games on a phone (the games come first there) --}}
                <p class="hp-kg-daysub">@if ($doneCount >= 3 && ($today['total'] ?? 0) >= GameScores::DAY_MAX)আজকের দিন পূর্ণ ✓ পুরো ৩০০; আরও খেললে শুধু মজা @elseif ($doneCount >= 3)আজকের দিন পূর্ণ ✓ আরও খেললে সেরা তিনটে বদলাতে পারে @elseif ($doneCount)আর {{ Bn::num((string) (3 - $doneCount)) }}টা খেললেই পুরো দিন @else তিনটে খেললেই পুরো দিন, সাত-আট মিনিটে @endif</p>

                {{-- D508: আজকের তিন: three cards, each with its drawing in the page; ticked when done; the rule of the
                     league in one plain line; "হঠাৎ খেলা" opens a game by chance (without JavaScript: the day's own pick) --}}
                <div class="hp-kg-three" data-arc-three data-day="{{ $day }}">
                    <h3>আজকের তিন <span data-three-n>{{ Bn::num('3') }}-এর মধ্যে {{ Bn::num((string) count($hubThreeDone)) }}টা হল</span></h3>
                    <ul class="hp-kg-old is-three">
                        @foreach ($hubThree as $g3)
                            @php $g3Done = in_array($g3['slug'], $hubThreeDone, true); @endphp
                            <li>
                                <a href="{{ $g3['url'] }}" class="{{ $g3Done ? 'is-done' : '' }}" data-three="{{ $g3['slug'] }}">
                                    @include('arcade.tile', ['g' => $g3, 'inline' => true])
                                    <span class="hp-kg-old-b">
                                        <b>{{ $g3['bn'] }}</b>
                                        <span>{{ $g3['pitch'] }}</span>
                                    </span>
                                    <span class="hp-kg-old-ok" @unless ($g3Done) hidden @endunless><span class="sr-only">হয়ে গেছে</span><span aria-hidden="true">✓</span></span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <p class="hp-kg-three-r">দিনের সেরা তিনটে খেলার পয়েন্টই ধরা হয়।</p>
                    @if ($hubSurprise)<a href="{{ $hubSurprise['url'] }}" class="hp-kg-rand" data-arc-random><span aria-hidden="true">⚄</span> হঠাৎ খেলা</a>@endif
                </div>
                <details class="hp-kg-alltoday" data-arc-alltoday>
                    <summary>আজকের সব খেলা <small>পুরোনো {{ Bn::num((string) (count($cards) + 1)) }}টা খেলা এখানে</small></summary>
                {{-- PLAN 4 (2): every older daily game, under its own name, before anything new: today's three (★) first,
                     then the rest, then the weekly quiz. Two to a row on a phone, three from a tablet up. Each has its
                     drawing in the page itself (the first screen never waits for a picture). --}}
                <ul class="hp-kg-old" data-arc-dailies>
                    @foreach (array_merge(array_map(fn ($c) => [$c, true], $top), array_map(fn ($c) => [$c, false], $others)) as [[$key, $name, $line, $href, $max, $open, $tiles], $isTop])
                        @php
                            $g = $groups[$key] ?? null;
                            $isDone = (bool) ($g['done'] ?? false);
                            $needsAccount = ! $me && ! $open;
                            // ধাঁধা and শব্দজব্দ have more than one part a day: say how much is still to be had
                            $more = $isDone && $g['points'] < 100 && in_array($key, ['riddle', 'cross'], true)
                                && count(array_intersect_key($got, array_flip(GameScores::GROUPS[$key][1]))) < count(GameScores::GROUPS[$key][1]);
                        @endphp
                        <li>
                            <a href="{{ $href }}" class="{{ $isDone && ! $more ? 'is-done' : '' }} {{ $isTop ? 'is-top' : '' }}" data-old="{{ $key }}">
                                @include('arcade.tile', ['g' => $hubAll[$hubOld[$key]], 'inline' => true])
                                <span class="hp-kg-old-b">
                                    <b>{{ $name }}</b>@if ($was = \App\Support\Arcade::wasNote($hubOld[$key]))<small class="hp-kg-was">(আগে: {{ $was }})</small>@endif
                                    <span>@if ($isDone)হয়ে গেছে · {{ Bn::num((string) $g['points']) }} পয়েন্ট@if ($more) · আরও বাকি@endif @elseif ($needsAccount)@include('partials.lock-icon') সাইন ইন লাগে @else{{ \App\Support\Arcade::short($hubOld[$key]) }}@endif</span>
                                </span>
                                @if ($isDone && ! $more)<span class="hp-kg-old-ok" aria-hidden="true">✓</span>@endif
                            </a>
                        </li>
                    @endforeach
                    {{-- D328: the weekly quiz --}}
                    <li>
                        <a href="{{ Url::to('/khela/quiz') }}" class="is-week {{ $quizDone ? 'is-done' : '' }}" data-old="quiz">
                            @include('arcade.tile', ['g' => $hubAll['quiz'], 'inline' => true])
                            <span class="hp-kg-old-b">
                                <b>পত্রিকার কুইজ</b>
                                <span>@if ($quizDone)এ সপ্তাহে হয়ে গেছে @elseif ($quiz){{ \App\Support\Arcade::short('quiz') }} @else রবিবার নতুন কুইজ @endif</span>
                            </span>
                            @if ($quizDone)<span class="hp-kg-old-ok" aria-hidden="true">✓</span>@endif
                        </a>
                    </li>
                </ul>
                </details>
                @if ($me)
                    <div class="hp-kg-me">
                        <a href="{{ Url::to('/account/profile') }}#songroho" class="hp-kg-me-n" data-arc-mine-link>
                            @php
                                $weekDays = GameScores::weekDays($me);
                            @endphp
                            @if ($streak['now'] >= 2)
                                <span><b>{{ Bn::num((string) $streak['now']) }}</b><small>দিন টানা খেলছেন</small></span>
                            @else
                                {{-- D330: no "০ দিন টানা": the week's days instead --}}
                                <span><b>{{ Bn::num((string) count(array_filter($weekDays))) }}</b><small>দিন এ সপ্তাহে</small></span>
                            @endif
                            <span><b class="text-red">{{ Bn::num((string) $today['total']) }}<i> / {{ Bn::num((string) GameScores::DAY_MAX) }}</i></b><small>আজকের পয়েন্ট</small></span>
                            <span><b class="is-word">{{ $level['name'] }}</b><small>আপনার স্তর</small></span>
                            <span class="hp-kg-me-go">আমার খেলা <span aria-hidden="true">→</span></span>
                        </a>
                        <div class="hp-kg-me-w">@include('partials.game-week', ['days' => $weekDays])</div>
                    </div>
                    @if (now('Asia/Kolkata')->day <= 7)
                        @include('partials.game-month', ['user' => $me])
                    @endif
                    @if ($streak['mend'])
                        {{-- D330: an offer, never "your streak is lost" --}}
                        <p class="mt-3 rounded-2xl bg-sky-tint px-4 py-3 font-bold text-sky-night">কাল খেলা হয়নি। আজ {{ Bn::num((string) GameScores::MEND_GAMES) }}টা খেলা খেললেই টানা {{ Bn::num((string) $streak['now']) }} দিনের ধারা জোড়া লাগবে।</p>
                    @endif
                @endif
                {{-- D506: the one-time welcome line and a festival's line stand UNDER today's games: nothing that comes late
                     pushes the games down (a member's phone: the games were at 757 of 844, layout shift 0.17) --}}
                <div class="hp-kg-daynotes">
                    @include('arcade.welcome', ['arcWelcomeTop' => false])
                    @include('partials.game-festival')
                </div>
                @guest
                    <p class="hp-kg-dayfoot">সহজ খেলাগুলো অ্যাকাউন্ট ছাড়াই খেলা যায় (ধাঁধা আর শব্দজব্দের সহজটাও)। পয়েন্ট, সেরাদের তালিকা আর খেতাবের জন্য অ্যাকাউন্ট লাগে (বিনামূল্যে)।</p>
                @endguest
            </div>
        </div>

        {{-- D499, D504: the shelves, one tap away from the first screen. The row is one line at every width, scrolls
             sideways with faded edges, and stays under the site's small header while the page is read (the script
             below follows that header as it comes and goes). --}}
        <div class="hp-kg-jump" data-arc-jumpbar>
            {{-- for a mouse: the row moves a step (keys reach every chip by Tab, a finger by sliding) --}}
            <button type="button" class="hp-kg-jump-b is-l" data-arc-jump-by="-1" tabindex="-1" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg></button>
            <button type="button" class="hp-kg-jump-b is-r" data-arc-jump-by="1" tabindex="-1" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5l7 7-7 7"/></svg></button>
            <nav class="hp-kg-jump-in" data-arc-jump aria-label="খেলার তাক">
                <a href="#ajker-khela" class="is-day" data-arc-jump-to="day"><i aria-hidden="true">★</i>আজকের</a>
                @foreach (\App\Support\Arcade::hubShelves() as $jumpKey => $jumpGames)
                    @php $jump = \App\Support\Arcade::HUB[$jumpKey] ?? [\App\Support\Arcade::GROUPS[$jumpKey][0], '', 'paper']; @endphp
                    <a href="#tak-{{ $jumpKey }}" data-arc-jump-to="{{ $jumpKey }}" @if ($jumpKey === 'english') lang="en" @endif><i aria-hidden="true" lang="bn" style="background:{{ \App\Support\Arcade::COLOURS[$jump[2]][0] }};color:{{ \App\Support\Arcade::COLOURS[$jump[2]][1] }}">{{ $jump[1] }}</i>{{ $jump[0] }}</a>
                @endforeach
                <a href="#shob-khela" class="is-all" data-arc-jump-to="all">সব {{ $hubCount }}টি খেলা</a>
                <a href="#shob-khela" class="is-find" data-arc-find><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5 21 21"/></svg>খুঁজুন</a>
            </nav>
        </div>

        {{-- PLAN 4 (3), D499: "আপনার খেলা" right under today's games, for a player with a history (the account's scores,
             or marks in this browser): the last one played first, then the most played, then two to try next. A first
             visit shows six games to start with instead, one from each of six shelves. The page is the same for every
             guest (it is kept by the CDN); the browser decides which of the two rows is shown, before the first paint. --}}
        @php
            $mineTiles = app()->bound('arcade.tiles') ? app('arcade.tiles') : require resource_path('arcade/tiles.php');
            $mineGames = [];
            foreach ($yours['games'] as $mineKey => [$mineName, $mineUrl]) {
                $mineG = $hubAll[$hubOld[$mineKey] ?? $mineKey] ?? null;
                if ($mineG) {
                    // D506: short rows (the page carries a hundred of them): [name, tile ground, shelf]; an older daily game
                    // (its own address, a key that is not its slug) adds [address, slug]. The script below fills in the rest.
                    $mineGames[$mineKey] = array_merge([$mineName, $mineTiles['ground'][$mineG['slug']] ?? \App\Support\Arcade::COLOURS[$mineG['colour']][0], $mineG['kids'] ? 'kids' : $mineG['group']],
                        isset($hubOld[$mineKey]) || $mineUrl !== Url::to('/khela/'.$mineG['slug']) ? [$mineUrl, $mineG['slug']] : []);
                }
            }
            $starters = \App\Support\Arcade::starters();
        @endphp
        <div class="hp-kg-shelf hp-kg-yours" data-arc-yours data-played="{{ json_encode($yours['played']) }}" hidden>
            <h2>আপনার খেলা <small>চালিয়ে যান @auth · <a href="{{ Url::to('/account/profile') }}#songroho" class="underline" data-arc-mine-link>আমার খেলা: সংগ্রহ, পদক, নিজের সেরা →</a>@endauth</small></h2>
            <div class="hp-kg-own" data-arc-yours-run data-arc-continue></div>
        </div>
        @if ($starters)
            {{-- the welcome line's "নতুন কী দেখুন" lands here (#notun); for a player with a history the row is hidden and the anchor's box stays, right above the new games --}}
            <div id="notun" class="hp-kg-anchor">
                <div class="hp-kg-shelf hp-kg-starter" data-arc-starter @if ($yours['played']) hidden @endif>
                    <h2>নতুন? এখান থেকে শুরু <small>ছ'রকম ছ'টা খেলা</small></h2>
                    <div class="hp-kg-run is-big is-six">
                        @foreach ($starters as $arcGame)
                            @include('arcade.card', ['g' => $arcGame, 'lang' => 'bn'])
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
        <script type="application/json" data-arc-yours-games>{!! json_encode($mineGames, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        (function () {
            var box = document.querySelector('[data-arc-yours]'), games = JSON.parse(document.querySelector('[data-arc-yours-games]').textContent), n = JSON.parse(box.dataset.played) || {};
            // a row as the rest of this script reads it: [name, address, slug, ground, '', shelf, older game?]
            Object.keys(games).forEach(function (k) { var g = games[k]; games[k] = [g[0], g[3] || @json(Url::to('/khela')) + k + '/', g[4] || k, g[1], '', g[2], g[3] ? 1 : 0]; });
            var get = function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } };
            // the older games REALLY played in this browser count for a guest (window.hpArc.played, from arcade.marks:
            // an answer given, a day finished; a page merely opened does not, so a newcomer keeps the starter row)
            var a = {}, bySlug = @json(array_flip($hubOld));
            Object.keys((window.hpArc && window.hpArc.played) || {}).forEach(function (slug) { var k = bySlug[slug] || slug; if (games[k]) n[k] = (n[k] || 0) + 1; });
            try { a = JSON.parse(get('hp.arc') || '{}') || {}; Object.keys(a.plays || {}).forEach(function (k) { n[k] = (n[k] || 0) + a.plays[k]; }); } catch (e) { a = {}; }
            var last = (a.recent || []).filter(function (k) { return games[k]; })[0];
            var keys = Object.keys(n).filter(function (k) { return games[k] && k !== last; }).sort(function (x, y) { return n[y] - n[x]; });
            if (last) keys.unshift(last);
            keys = keys.slice(0, 8);
            if (!keys.length) return;
            var run = box.querySelector('[data-arc-yours-run]'), NS = 'http://www.w3.org/2000/svg', v = @json($mineTiles['v']);
            var add = function (k, note) {
                var g = games[k], l = document.createElement('a'), t = document.createElement('span'), b = document.createElement('b'), svg = document.createElementNS(NS, 'svg'), use = document.createElementNS(NS, 'use');
                l.href = g[1]; t.className = 'hp-arc-tile is-art'; t.style.background = g[3]; t.setAttribute('aria-hidden', 'true');
                svg.setAttribute('class', 'hp-arc-art'); svg.setAttribute('viewBox', '0 0 180 120'); svg.setAttribute('preserveAspectRatio', 'xMidYMid slice');
                use.setAttribute('href', '/images/arcade/tiles/' + g[2] + '.svg?v=' + v + '#t'); svg.appendChild(use); t.appendChild(svg);
                b.textContent = g[0]; l.appendChild(t); l.appendChild(b);
                if (note) { var s = document.createElement('small'); s.textContent = note; b.appendChild(s); l.className = 'is-next'; l.setAttribute('data-arc-suggest', ''); }
                run.appendChild(l);
            };
            keys.forEach(function (k) { add(k, ''); });
            // PLAN 3 (6): "এরপর এটা": one from the shelf this player finishes most, one from a shelf they have not tried
            var taste = a.taste || {}, mine = {}, shelves = Object.keys(taste).sort(function (x, y) { return taste[y] - taste[x]; });
            Object.keys(n).forEach(function (k) { mine[k] = 1; }); (a.recent || []).forEach(function (k) { mine[k] = 1; });
            if (shelves.length) {
                var day = Math.floor(Date.now() / 864e5), pick = function (ok) { var list = Object.keys(games).filter(function (k) { return !games[k][6] && games[k][5] !== 'kids' && !mine[k] && ok(games[k]); }); return list.length ? list[day % list.length] : null; };
                var known = pick(function (g) { return g[5] === shelves[0]; }), fresh = pick(function (g) { return !taste[g[5]]; });
                if (known) add(known, 'এরপর এটা'); if (fresh) add(fresh, 'নতুন তাক');
            }
            box.hidden = false;
            var st = document.querySelector('[data-arc-starter]'); if (st) st.hidden = true;
        })();
        </script>

        @include('arcade.hub-shelves')

        {{-- under the shelves, on the same grid: playing with others and the rules; who is ahead; the day's talk --}}
        <div class="hp-kg-foot">
            <div class="hp-kg-foot-a">
                <div class="grid grid-cols-2 gap-3">
                    <a href="{{ Url::to('/khela/lorai') }}" class="rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C]">
                        <span class="block font-display text-xl font-extrabold">সাপ্তাহিক লড়াই</span>
                        <span class="mt-1 block text-ink2">দশ প্রশ্ন খেলে বন্ধুদের লিঙ্ক পাঠান</span>
                    </a>
                    <a href="{{ Url::to('/khela/dol') }}" class="rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C]">
                        <span class="block font-display text-xl font-extrabold">পাড়ার দল</span>
                        <span class="block mt-1 text-ink2">স্কুল, ক্লাব, পরিবার: দল বেঁধে পয়েন্ট</span>
                    </a>
                </div>
                <p class="mt-4 rounded-2xl bg-white px-4 py-3 text-ink2"><b class="text-navy">পয়েন্টের নিয়ম:</b> প্রতিটি খেলায় দিনে ১০০ পর্যন্ত। দিনের সেরা তিনটে খেলা মিলে ৩০০। সপ্তাহে সেরা ছ'দিন গোনা হয়। যেগুলো ভালো লাগে, সেগুলোই খেলুন।</p>
                <p class="mt-4 font-bold">নতুন খেলা আসে রোজ রাত বারোটায় (ভারতের সময়)।</p>
                <a href="{{ Url::to('/khela/purono') }}" class="mt-1 flex min-h-11 w-fit items-center font-bold text-sky-night underline">কোনো দিন বাদ গেছে? পুরোনো খেলা, অনুশীলনের জন্য →</a>
            </div>

            <div class="hp-kg-foot-b">
                {{-- who is ahead this month --}}
                <div class="rounded-3xl border-2 border-navy bg-sky-tint p-4">
                    @if ($lead)
                        <p class="font-hand text-2xl text-red-dark">এ মাসে এগিয়ে</p>
                        <p class="flex items-center gap-2 font-serif text-xl font-bold"><span class="flex h-8 w-8 flex-none items-center justify-center rounded-full bg-red font-sans text-base font-extrabold text-white">১</span> <span class="min-w-0 break-words">{{ $lead['name'] }}</span> <span class="flex-none font-sans text-base font-extrabold">· {{ Bn::num(number_format($lead['points'])) }}</span></p>
                        @if ($mine && $mine['rank'] > 1)<p class="mt-1 text-lg">আপনি {{ Bn::num((string) $mine['rank']) }} নম্বরে@if ($mine['gap'])। আর {{ Bn::num(number_format($mine['gap'])) }} পয়েন্ট পেলে {{ Bn::num((string) ($mine['rank'] - 1)) }} নম্বরে@endif।</p>
                        @elseif ($mine && $mine['rank'] === 1)<p class="mt-1 text-lg font-bold">আপনিই সবার আগে।</p>@endif
                    @else
                        <p class="font-hand text-2xl text-red-dark">এ মাসে এখনও কেউ খেলেননি</p>
                        <p class="text-lg">প্রথম নামটা আপনার হোক।</p>
                    @endif
                    @if ($wlead)
                        <p class="mt-3 border-t-2 border-dashed border-navy pt-3 text-lg"><b>এ সপ্তাহে এগিয়ে:</b> {{ $wlead['name'] }} · {{ Bn::num(number_format($wlead['points'])) }}@if (($wk['mine']['rank'] ?? 0) > 1)। আপনি {{ Bn::num((string) $wk['mine']['rank']) }} নম্বরে@endif</p>
                        <p class="text-sm text-ink2">প্রতি রবিবার সপ্তাহের সেরা তিন জন খেতাব পান।</p>
                    @endif
                    @php $hpNew = $me ? GameScores::newcomers($me) : null; @endphp
                    @if ($hpNew && $hpNew['mine'] && $hpNew['count'] >= 2)
                        {{-- D450: a newcomer's own race --}}
                        <p class="mt-2 rounded-xl bg-white px-3 py-2 text-lg font-bold" data-newcomer-line>নতুন খেলোয়াড়দের মধ্যে আপনি এ সপ্তাহে {{ Bn::num((string) $hpNew['mine']['rank']) }} নম্বরে ({{ Bn::num((string) $hpNew['count']) }} জনের মধ্যে)।</p>
                    @endif
                    <a href="{{ Url::to('/khela/board') }}" class="mt-3 flex min-h-12 items-center justify-center rounded-full border-2 border-navy bg-white px-6 text-center font-bold">সেরাদের তালিকা: কারা এগিয়ে দেখুন</a>
                </div>

                @guest
                    <div class="mt-4 rounded-3xl border-2 border-navy bg-peach-light p-4">
                        <p class="text-lg font-bold">অ্যাকাউন্ট খুললে সব খেলাই খোলে, পয়েন্ট জমে, সেরাদের তালিকায় নাম ওঠে।</p>
                        <a href="{{ Url::to('/register') }}?next={{ rawurlencode('/khela/aaj/') }}" class="mt-3 flex h-14 items-center justify-center rounded-full bg-red px-6 text-lg font-bold text-white shadow-[3px_3px_0_#13212C]">বিনামূল্যে অ্যাকাউন্ট খুলুন</a>
                        <p class="mt-2 text-center"><a href="{{ Url::to('/login') }}?next={{ rawurlencode('/khela/aaj/') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">আগে থেকে আছে? সাইন ইন</a></p>
                    </div>
                @endguest
            </div>

            {{-- D331: today's talk, open to those who have played today (so answers spoil nothing); the AI reads every message --}}
            @php
                $played = $me && \App\Support\GameCommunity::playedToday($me);
                $talk = $played ? \App\Support\GameCommunity::today($me) : [];
            @endphp
            <div id="adda" class="hp-kg-foot-c scroll-mt-24 rounded-3xl border-2 border-navy bg-white p-4">
                <h2 class="font-display text-2xl font-extrabold">আজকের আড্ডা</h2>
                @if (session('adda'))<p class="mt-2 rounded-xl bg-sky-tint px-3 py-2 font-bold text-sky-night" role="status">{{ session('adda') }}</p>@endif
                @if (! $me)
                    <p class="mt-1 text-ink2">আজকের খেলা নিয়ে গল্প: কোনটা কঠিন লাগল, কোন শব্দটা মনে পড়ছিল না। সাইন ইন করে আজকের একটা খেলা খেললেই আড্ডা খোলে।</p>
                @elseif (! $played)
                    <p class="mt-1 text-ink2">আজকের একটা খেলা খেললেই আড্ডা খুলবে। (যাতে কেউ না খেলে উত্তর জেনে না ফেলেন।)</p>
                @else
                    <form method="POST" action="{{ route('game.talk') }}" class="mt-2">@csrf
                        <label for="hp-adda" class="sr-only">আড্ডায় লিখুন</label>
                        <textarea id="hp-adda" name="body" rows="2" maxlength="300" required class="w-full rounded-2xl border-2 border-navy bg-paper p-3 text-lg" placeholder="আজকের খেলা কেমন লাগল?"></textarea>
                        <button class="mt-2 flex h-12 items-center justify-center rounded-full bg-red px-6 font-bold text-white">লিখুন</button>
                    </form>
                    <ul class="mt-3 divide-y divide-rule">
                        @forelse ($talk as $t)
                            <li class="py-2"><p class="text-sm font-bold text-ink2">{{ $t['name'] }} · {{ Bn::num($t['at']) }}@if ($t['waiting']) · <span class="text-red">শুধু আপনি দেখছেন</span>@endif</p><p class="text-lg">{{ $t['body'] }}</p></li>
                        @empty
                            <li class="py-2 text-ink2">আজ এখনও কেউ লেখেননি। প্রথম কথাটা আপনার হোক।</li>
                        @endforelse
                    </ul>
                @endif
            </div>
        </div>
        {{-- D487: after the game, a way into reading, learning and the children's pages --}}
        @include('partials.cross-links', ['xl' => \App\Support\CrossLinks::forGame()])
        {{-- one ad, under everything a player taps --}}
        <x-ad-slot spot="games" :height="250" class="!mt-12" />
    </div>
</x-layouts.app>
