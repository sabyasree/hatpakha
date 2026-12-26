{{-- D393/D433: the English printables' hub. D484 (UX review 2026-12-24): one find box that reads the same index as the
     children's page (App\Support\PrintableCards), a count from that index, and the page in the order people look:
     a fixed "popular now" shelf (chosen by hand, no counts), Kids second (it was ninth, after 67 bingo links), what is
     in season across the families, the bingo makers as picture cards and the bingo themes as four named lists that a
     phone starts folded (every link is in the page), then calendars, school and the rest. The cards are the shared
     picture card (printables.partials.card); a strip of repeats (data-lf-shelf) steps aside while the box is in use.
     The ItemList data comes from the controller. --}}
@php
    $P = \App\Support\Printables::class;
    $PC = \App\Support\PrintableCards::class;
    $K = \App\Support\KidsHub::class;
    // a fixed list, the first four from the Keyword Planner check of 15 Dec 2026; a phone shows the first four
    $popular = ['bingo-card-generator' => 'Numbers or your own words', 'raffle-ticket-generator' => 'Numbered, with a stub', 'printable-calendar' => 'A year or a month a page', 'seating-chart-maker' => 'Rows or groups, mixed at random',
        'first-lines' => 'A new book puzzle every day', 'word-search-maker' => 'Your words, with an answer key', 'name-tracing-worksheet' => 'A child\'s name in dotted letters', 'printable-mazes' => 'Easy, medium and hard'];
    $groups = collect($P::LIST)->groupBy('group', true);
    $id = fn ($g) => 'g-'.\Illuminate\Support\Str::slug($g);
    $cardsOf = fn (string $g) => $groups->get($g, collect())->keys()->map(fn ($s) => $PC::printable($s))->filter()->values()->all();
    // the bingo themes: a list of names each (what each makes is in the find box's words and on its own page)
    $themes = ['Holidays and seasons' => 'Bingo for the year\'s occasions', 'Parties and gatherings' => 'Bingo for showers, reunions and groups', 'Classroom bingo' => 'Reading, math and first words', 'South Asian celebrations' => 'Bingo for weddings and festivals'];
    // the children's section (/kids/): its way in, its age pages, the main families as cards, and every other page by name
    $kidsMore = \App\Support\EnglishMenu::kidsOnHub();
    $kidsAll = collect(rescue(fn () => $PC::landing(), [], false));
    $byKey = collect(rescue(fn () => $K::catalogue(), [], false))->keyBy('key');
    $hubCard = function (string $slug, string $title, string $blurb, string $of, array $types) use ($K, $PC, $byKey) {
        $h = rescue(fn () => $K::hub($slug), null, false);

        return $h ? ['previewOf' => $of] + $PC::plain('hub-'.$slug, $h['url'], $title, $blurb, $byKey[$of]['art'] ?? ['kind' => 'paper'], [$h['count'].' printables'], $title.' kids children worksheets', $types) : null;
    };
    $kidsCards = array_values(array_filter([
        $kidsAll->firstWhere('key', \App\Support\ColoringPages::HUB),
        $hubCard('tracing-worksheets', 'Tracing worksheets', 'Letters, numbers, lines and a child\'s own name', 'alphabet-tracing-worksheets', ['tracing', 'worksheets']),
        $hubCard('math-worksheets-for-kids', 'Math worksheets', 'Counting, sums, tables and telling time', 'addition-worksheets', ['worksheets']),
        $kidsAll->firstWhere('key', \App\Support\ActivityPacks::HUB),
        isset($byKey['reward-chart-printable']) && $kidsMore['home'] ? ['previewOf' => 'reward-chart-printable'] + $PC::plain('kids-makers', $kidsMore['home'].'#type=makers', 'Charts and makers', 'Reward, chore and routine charts, certificates, name tags', $byKey['reward-chart-printable']['art'], ['Make your own'], 'charts makers reward chore routine certificate kids', ['makers']) : null,
        $hubCard('teacher-printables', 'Teacher printables', 'Forms, plans and classroom makers', 'attendance-sheet-printable', ['teachers']),
        ...$cardsOf('Kids'),
    ]));
    $shown = collect([...$kidsCards, ...$cardsOf('Bingo and word games'), ...$cardsOf('Calendars'), ...$cardsOf('School'), ...$cardsOf('Events'), ...$cardsOf('Everyday'), ...$cardsOf('Reading')])->pluck('url')->flip();
    // "Bingo cards for showers" and the rest are in the lists below; the other kids pages by name, so the box finds what /kids/ finds
    $kidsRest = $kidsAll->reject(fn ($c) => isset($shown[$c['url']]) || (str_contains($c['url'], '#') && ! str_starts_with($c['key'], 'coloring-group-')) || in_array($c['key'], $P::BINGO_THEMES, true))->values();   // the coloring groups are here by name, so "dinosaur" and "christmas" find them
    $season = rescue(fn () => \App\Support\Occasions::inSeason(now('America/New_York')), [], false);
    $packs = collect(\App\Support\ActivityPacks::slugs())->mapWithKeys(fn ($s) => [$s => \App\Support\ActivityPacks::load($s)['name']]);
    $total = $PC::count();
    $jump = array_filter(['g-kids' => $kidsCards ? 'Kids' : null, 'g-bingo-and-word-games' => 'Bingo', 'g-calendars' => 'Calendars', 'g-school' => 'School', 'g-more' => 'Events and reading', 'g-bengali' => 'In Bengali']);
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => null])
    <article class="tl-page" lang="en" data-tl-hub>
        <x-tool.head :crumbs="[\App\Support\KidsDoor::root(), ['Free Printables', $P::url()]]" h1="Free Printables & Calculators"
            lead="Bingo cards for showers and classrooms, raffle tickets, seating charts, calendars with US holidays, school calculators and worksheets for kids. Free, and what you type into a tool stays in your browser."
            :facts="[[number_format($total), 'free printables'], ['Letter & A4', 'paper sizes'], ['In your browser', 'what you type into a tool is not sent to us']]" />
        @include('printables.partials.filter-bar', ['lfId' => 'hub-find', 'lfLabel' => 'Find a printable', 'lfPlaceholder' => 'Find: bingo, tracing, christmas, GPA…', 'lfSticky' => true,
            'lfTotal' => number_format($total).' printables, coloring pictures included', 'lfFacets' => []])
        {{-- D485: the "nothing matches" card sits right under the count (it was at the foot of the lists, a screen and a half of blank below on a phone) --}}
        @include('printables.partials.filter-empty', ['feCards' => array_map(fn ($s) => ['tags' => []] + $PC::printable($s), array_slice(array_keys($popular), 0, 4)), 'feSearch' => \App\Support\Url::to('/search').'?en=1&q='])
        <nav aria-label="Groups" data-lf-shelf><ul class="lf-links">@foreach ($jump as $jId => $jName)<li><a href="#{{ $jId }}">{{ $jName }}</a></li>@endforeach</ul></nav>

        {{-- the most used ones, chosen by hand: repeats of cards further down --}}
        <section class="tl-group" aria-labelledby="popular-h" data-lf-shelf>
            <h2 id="popular-h" class="tl-group-h">Popular now</h2>
            <ul class="pc-grid pc-grid-dense pc-grid-first4">
                @foreach ($popular as $s => $line)
                    @include('printables.partials.card', ['card' => ['tags' => []] + $PC::printable($s, $line), 'pcShelf' => true, 'pcEager' => $loop->index < 2, 'pcHref' => null])
                @endforeach
            </ul>
        </section>

        {{-- Kids second (D484): the way into the children's section, its age pages as chips that wrap, the main families as cards --}}
        @if ($kidsCards)
            <section class="tl-group" id="g-kids" aria-labelledby="g-kids-h" data-tl-group>
                <h2 class="tl-group-h" id="g-kids-h">Kids <small>Worksheets, tracing, coloring and charts</small></h2>
                @if ($kidsMore['home'])
                    <p class="en-kids-lead" data-tl-item data-words="everything for kids children preschool kindergarten nursery lkg ukg worksheets age skill activity daycare all"><a href="{{ $kidsMore['home'] }}"><b>Everything for kids:</b> by age, skill and activity&nbsp;<span aria-hidden="true">→</span></a></p>
                @endif
                @if ($kidsMore['hubs'])
                    <ul class="lf-links" aria-label="Kids printables by age and grade">
                        @foreach ($kidsMore['hubs'] as [$hubName, $hubUrl])
                            <li data-tl-item data-words="{{ strtolower($hubName) }} kids worksheets by age grade class"><a href="{{ $hubUrl }}">{{ $hubName }}</a></li>
                        @endforeach
                    </ul>
                @endif
                <ul class="pc-grid pc-grid-5 pc-grid-dense kd-top">
                    @foreach ($kidsCards as $card)
                        @include('printables.partials.card', ['card' => $card, 'pcShelf' => false, 'pcEager' => false, 'pcHref' => null])
                    @endforeach
                </ul>
                @if ($kidsRest->isNotEmpty())
                    <div class="lf-folds">
                        <details class="lf-fold" id="g-kids-all" open data-lf-fold>
                            <summary><span class="lf-fold-h"><b>More kids printables, by name</b><small>Math sheets, charts, bingo, forms for teachers</small></span><span class="lf-fold-n">{{ $kidsRest->count() }}</span></summary>
                            <ul class="lf-names">
                                @foreach ($kidsRest as $c)
                                    <li data-tl-item data-words="{{ $c['words'] }}" @if ($c['age']) data-age="{{ $c['age'] }}" @endif><a href="{{ $c['url'] }}" @if ($c['lang']) lang="{{ $c['lang'] }}" @endif>{{ $c['title'] }}</a></li>
                                @endforeach
                            </ul>
                        </details>
                    </div>
                @endif
            </section>
        @endif

        {{-- what is in season, across the families (App\Support\Occasions): a coloring set, a pack, a bingo page --}}
        @if ($season)
            <section class="pc-band" aria-labelledby="season-h" data-lf-shelf>
                <h2 class="pc-band-h" id="season-h">In season <small>To color, to solve and to play</small></h2>
                <ul class="pc-grid pc-grid-dense">
                    @foreach ($season as $card)
                        @include('printables.partials.card', ['card' => $card, 'pcShelf' => true, 'pcEager' => false, 'pcHref' => null])
                    @endforeach
                </ul>
            </section>
        @endif
        <x-tool.ad spot="english" />

        {{-- bingo: the makers and the best-known sets as cards, then every theme by name in four lists --}}
        <section class="tl-group" id="{{ $id('Bingo and word games') }}" aria-labelledby="g-bingo-h" data-tl-group>
            <h2 class="tl-group-h" id="g-bingo-h">Bingo and word games <small>A different card for every player</small></h2>
            <ul class="pc-grid pc-grid-dense">
                @foreach ($cardsOf('Bingo and word games') as $card)
                    @include('printables.partials.card', ['card' => $card, 'pcShelf' => false, 'pcEager' => false, 'pcHref' => null])
                @endforeach
            </ul>
            <div class="lf-folds lf-folds-2">
                @foreach ($themes as $g => $line)
                    @continue(! $groups->has($g))
                    <details class="lf-fold" id="{{ $id($g) }}" open data-lf-fold>
                        <summary><span class="lf-fold-h"><h3>{{ $g }}</h3><small>{{ $line }}</small></span><span class="lf-fold-n">{{ count($groups[$g]) }}</span></summary>
                        <ul class="lf-names">
                            @foreach ($groups[$g] as $s => $t)
                                <li data-tl-item data-words="{{ $PC::printableWords($s) }}"><a href="{{ $P::link($s) }}">{{ $t['short'] }}</a></li>
                            @endforeach
                        </ul>
                    </details>
                @endforeach
            </div>
        </section>

        {{-- the activity packs (App\Support\ActivityPacks): sheets to do with a pencil and crayons, one pack per occasion --}}
        <section class="tl-group" id="g-activity-packs" aria-labelledby="g-activity-packs-h" data-tl-group>
            <h2 class="tl-group-h" id="g-activity-packs-h">Activity packs <small>Word search, maze and coloring sheets for each occasion</small></h2>
            <ul class="lf-links" aria-label="Activity packs by occasion">
                @foreach ($packs as $packSlug => $packName)
                    <li data-tl-item data-words="{{ isset($byKey[$packSlug]) ? $PC::words($byKey[$packSlug], 'activity pack sheets word search maze coloring') : strtolower($packName.' activity pack') }}"><a href="{{ \App\Support\ActivityPacks::url($packSlug) }}">{{ $packName }}</a></li>
                @endforeach
            </ul>
        </section>

        @foreach (['Calendars' => 'With US holidays', 'School' => 'Grades and classrooms'] as $g => $line)
            <section class="tl-group" id="{{ $id($g) }}" aria-labelledby="{{ $id($g) }}-h" data-tl-group>
                <h2 class="tl-group-h" id="{{ $id($g) }}-h">{{ $g }} <small>{{ $line }}</small></h2>
                <ul class="pc-grid pc-grid-dense">
                    @foreach ($cardsOf($g) as $card)
                        @include('printables.partials.card', ['card' => $card, 'pcShelf' => false, 'pcEager' => false, 'pcHref' => null])
                    @endforeach
                </ul>
                @if ($g === 'Calendars')
                    <ul class="lf-links" aria-label="Calendars by year">
                        @foreach ($P::YEARS as $y)
                            <li><a href="{{ $P::url('printable-calendar-'.$y) }}">{{ $y }} calendar</a></li>
                            <li><a href="{{ $P::url('federal-holidays-'.$y) }}">{{ $y }} federal holidays</a></li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endforeach
        <section class="tl-group" id="g-more" aria-labelledby="g-more-h" data-tl-group>
            <h2 class="tl-group-h" id="g-more-h">Events, photos and reading <small>Raffles, passport photos, study guides</small></h2>
            <ul class="pc-grid pc-grid-dense">
                @foreach ([...$cardsOf('Events'), ...$cardsOf('Everyday'), ...$cardsOf('Reading')] as $card)
                    @include('printables.partials.card', ['card' => $card, 'pcShelf' => false, 'pcEager' => false, 'pcHref' => null])
                @endforeach
            </ul>
        </section>

        {{-- D433: the other hub: Bengali writing tools, and learning Bengali --}}
        <section class="tl-group" id="g-bengali" aria-labelledby="bn-h" data-lf-shelf>
            <h2 class="tl-group-h" id="bn-h">In Bengali <small>For people who write or learn Bengali</small></h2>
            <ul class="pc-grid pc-grid-dense">
                @foreach ([
                    $PC::plain('bn-tools', \App\Support\Tools::url(), 'Bengali writing tools', 'Bijoy to Unicode, Bengali typing, Bengali dates, application letters and more (in Bengali).', ['kind' => 'swap']),
                    $PC::plain('bn-learn', \App\Support\Url::to('/janun/learn-bengali/english'), 'Learn Bengali', 'The Bengali alphabet, words and phrases, explained in English.', ['kind' => 'handwriting']),
                    $PC::plain('bn-name', \App\Support\Url::to('/your-name-in-bengali'), 'Your name in Bengali', 'See how your name is written in Bengali script.', ['kind' => 'letter']),
                ] as $card)
                    @include('printables.partials.card', ['card' => $card, 'pcShelf' => true, 'pcEager' => false, 'pcHref' => null])
                @endforeach
            </ul>
        </section>
        @include('printables.partials.about')
    </article>
</x-layouts.app>
