{{-- D494: the খেলাঘর's shelves on the games home (/khela/aaj/): চালিয়ে যান (from this browser), the filter chips, নতুন,
     জনপ্রিয় (real counts, or not shown), a shelf for each group, this week's champions, and one ad place after the
     second shelf. Every number is a real one; a shelf with nothing on it is not drawn. Nothing about membership is
     shown while the locks are off. --}}
@php
    use App\Support\Arcade;
    use App\Support\ArcadeScores;
    use App\Support\Bn;
    $arcShelves = Arcade::shelves();
    $arcReady = Arcade::ready();
    $arcNew = array_values(array_filter($arcReady, fn ($g) => Arcade::isNew($g)));
    $arcCounts = ArcadeScores::popular();
    // "জনপ্রিয়" only when real players have made a real order: three games with a count that may be told
    $arcPopular = array_values(array_filter(array_map(fn ($slug) => $arcReady[$slug] ?? null, array_keys(array_filter($arcCounts, fn ($n) => $n >= Arcade::TELL_FROM)))));
    $arcChamps = array_slice(ArcadeScores::champions(), 0, 6);
    $arcLevels = [];
    foreach ($arcReady as $arcGame) {
        foreach (array_filter(Arcade::levels($arcGame)) as $arcLevel) {
            $arcLevels[$arcLevel] = true;
        }
    }
    $arcShelfNo = 0;
@endphp
<section class="mx-auto max-w-[1040px] px-5 pb-4" data-arc-hub aria-label="সব খেলা">
    <div class="hp-arc-shelf" data-arc-continue hidden>
        <h2>চালিয়ে যান</h2>
        <div class="hp-arc-run" data-arc-continue-run></div>
    </div>

    <div class="hp-arc-shelf">
        @if (filled(config('arcade.opened')) && now('Asia/Kolkata')->toDateString() <= \Illuminate\Support\Carbon::parse((string) config('arcade.opened'))->addDays(29)->toDateString())
            {{-- PLAN 4 (10): for the first 30 days --}}
            <p class="mb-3 font-bold" data-arc-where>পুরোনো খেলাগুলো কোথায়? <a href="#ajker-khela" class="text-sky-night underline">সবার উপরে, "আজকের খেলা"-য়: আগের মতোই ↑</a></p>
        @endif
        <h2 id="shob-khela" class="scroll-mt-24">সব খেলা <small>{{ Bn::num((string) count($arcReady)) }}টি</small></h2>
        <div class="hp-arc-filters" role="group" aria-label="খেলা বাছুন" data-arc-filters>
            <button type="button" data-filter="" aria-pressed="true">সব</button>
            <button type="button" data-filter="rhythm:daily" aria-pressed="false">দৈনিক</button>
            <button type="button" data-filter="rhythm:endless" aria-pressed="false">অফুরান</button>
            @foreach (Arcade::LEVELS as $arcKey => $arcLevel)
                @if (isset($arcLevels[$arcKey]))<button type="button" data-filter="level:{{ $arcKey }}" aria-pressed="false">{{ $arcLevel[0] }}</button>@endif
            @endforeach
            @foreach ($arcShelves as $arcKey => $arcGames)
                <button type="button" data-filter="group:{{ $arcKey }}" aria-pressed="false" @if ($arcKey === 'english') lang="en" @endif>{{ Arcade::GROUPS[$arcKey][0] }}</button>
            @endforeach
        </div>
        <p class="mt-3 hidden font-bold" data-arc-none>এই বাছাইয়ে এখন কোনো খেলা নেই।</p>
    </div>

    @if ($arcNew)
        <div class="hp-arc-shelf" data-arc-shelf>
            <h2>নতুন</h2>
            <div class="hp-arc-run">
                @foreach ($arcNew as $arcGame)
                    @include('arcade.card', ['g' => $arcGame, 'lang' => 'bn'])
                @endforeach
            </div>
        </div>
    @endif
    @if (count($arcPopular) >= 3)
        <div class="hp-arc-shelf" data-arc-shelf>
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
        <div class="hp-arc-shelf {{ $arcKey === 'kids' ? 'is-kids' : '' }}" data-arc-shelf data-arc-group="{{ $arcKey }}">
            <h2 @if ($arcKey === 'english') lang="en" @endif>{{ Arcade::GROUPS[$arcKey][0] }} <small>{{ Bn::num((string) count($arcGames)) }}টি</small></h2>
            <div class="hp-arc-run">
                @foreach ($arcGames as $arcGame)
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
        <div class="hp-arc-shelf">
            <h2>এ সপ্তাহে এগিয়ে <small><a href="{{ \App\Support\Url::to('/khela/board') }}" class="underline">সেরাদের মঞ্চ →</a></small></h2>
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
</section>
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
(function () {
    var hub = document.querySelector('[data-arc-hub]');
    if (!hub) return;
    var read = function (k) { try { return JSON.parse(localStorage.getItem(k)) || {}; } catch (e) { return {}; } };
    var cards = [].slice.call(document.querySelectorAll('[data-arc-card]'));
    var today = @json(ArcadeScores::day());
    cards.forEach(function (c) {
        var s = read('hp.arc.' + c.dataset.arcCard), d = s.day;
        // today's daily puzzles already finished in this browser get their tick; a game's mastery (its stars) its ring
        if (d && d.date === today && d.levels && Object.keys(d.levels).length) c.setAttribute('data-done', '');
        if (s.mastery) { c.style.setProperty('--arc-mastery', Math.min(100, s.mastery) + '%'); c.setAttribute('data-mastery', s.mastery >= 100 ? 'full' : 'some'); }
    });
    var recent = (read('hp.arc').recent || []).slice(0, 4), run = hub.querySelector('[data-arc-continue-run]');
    recent.forEach(function (slug) { var c = hub.querySelector('[data-arc-shelf] [data-arc-card="' + slug + '"]'); if (c) run.appendChild(c.cloneNode(true)); });
    if (run.children.length) hub.querySelector('[data-arc-continue]').hidden = false;
    var buttons = [].slice.call(hub.querySelectorAll('[data-arc-filters] button')), none = hub.querySelector('[data-arc-none]');
    buttons.forEach(function (b) {
        b.addEventListener('click', function () {
            buttons.forEach(function (o) { o.setAttribute('aria-pressed', String(o === b)); });
            var f = b.dataset.filter.split(':'), shown = 0;
            [].slice.call(hub.querySelectorAll('[data-arc-shelf]')).forEach(function (shelf) {
                var any = 0;
                [].slice.call(shelf.querySelectorAll('[data-arc-card]')).forEach(function (c) {
                    var ok = !f[0] || (f[0] === 'group' && c.dataset.group === f[1]) || (f[0] === 'rhythm' && c.dataset.rhythm === f[1]) || (f[0] === 'level' && (' ' + c.dataset.levels + ' ').indexOf(' ' + f[1] + ' ') > -1);
                    c.hidden = !ok; if (ok) any++;
                });
                // with a filter on, each game is listed once: the group shelves only
                shelf.hidden = !any || (f[0] && !shelf.hasAttribute('data-arc-group'));
                if (!shelf.hidden) shown += any;
            });
            none.classList.toggle('hidden', shown > 0);
        });
    });
})();
</script>
