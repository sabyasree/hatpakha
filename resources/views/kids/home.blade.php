{{-- The children's section's landing page /kids/ (App\Support\KidsHub, KidsHubController::home): a calm catalogue for
     adults. D484 (UX review 2026-12-24: the page was 22 phone screens and listed word search four times): the find box
     and the filter chips first, the age row (the links to the age pages), what is next in the calendar, then ONE grid
     with each page once (App\Support\PrintableCards::landing), the single letters, numbers and packs as rows of
     chips, and at the end the page's own words and questions. The box and the chips hide what does not match, in the
     browser (resources/js/tools/list-filter.js); every card is in the page, and without JavaScript the page is the
     plain list. A phone starts the grid short ("Show all"). Ads sit between sections, never in a grid and never above
     the first one. Look: resources/css/tools/kids.css and tools/cards.css. --}}
@php
    $K = \App\Support\KidsHub::class;
    $PC = \App\Support\PrintableCards::class;
    $letters = $K::singles('letter');
    $numbers = $K::singles('number');
    $n = fn (int $c) => $c.' '.($c === 1 ? 'printable' : 'printables');
    $total = count($cards) + count($letters) + count($numbers) + count($packs);
    $ageChips = [];
    foreach ($PC::ageChips() as $v => $label) {
        $ageChips[$v] = [str_replace('-', '–', $v), $label];
    }
    $types = array_filter($PC::TYPES, fn ($k) => collect($cards)->contains(fn ($c) => in_array($k, $c['types'], true)) || ($k === 'packs' && $packs), ARRAY_FILTER_USE_KEY);
    $skills = array_filter($K::SKILLS, fn ($k) => collect($cards)->contains(fn ($c) => in_array($k, $c['skills'], true)), ARRAY_FILTER_USE_KEY);
    $bengali = $K::bengaliLinks();
    // D488: the other ways in (App\Support\KidsDoor): by skill, for teachers and daycare, by season or holiday
    $waySkills = \App\Support\KidsDoor::skills($cards);
    $wayDaycare = \App\Support\KidsDoor::daycare();
    $waySeasons = \App\Support\KidsDoor::seasons(now('America/New_York'));
    $popular = array_slice(array_values(array_filter($cards, fn ($c) => ! str_contains($c['url'], '#'))), 0, 4);
@endphp
<x-layouts.app :seo="$seo">
    @vite(['resources/css/tools/kids.css', 'resources/js/tools.js'])
    @include('printables.partials.bar', ['slug' => $K::HOME])
    <article class="tl-page kd" lang="en" data-tl-hub>
        <x-tool.head :crumbs="$crumbs" :h1="$w['h1']" :h1-more="$w['h1More']" :lead="$w['lead']" />
        @include('printables.partials.filter-bar', ['lfId' => 'kd-find', 'lfLabel' => 'Find a printable for kids', 'lfPlaceholder' => 'Find: tracing, kindergarten, christmas…', 'lfSticky' => true, 'lfTotal' => $n($total),
            'lfFacets' => ['age' => ['Age', $ageChips], 'type' => ['Type', $types], 'skill' => ['Skill', $skills]]])
        {{-- D485: the "nothing matches" card sits right under the count (it was at the foot of the lists, a screen and a half of blank below on a phone) --}}
        @include('printables.partials.filter-empty', ['feCards' => $popular, 'feSearch' => \App\Support\Url::to('/search').'?en=1&q='])

        {{-- (a) by age or class: one card a band, with both countries' names; each link is a hub that exists --}}
        @if ($ages)
            <section class="kd-sec kd-sec-first" id="ages" aria-labelledby="ages-h" data-tl-group>
                <h2 class="kd-h2" id="ages-h">By age or class</h2>
                <ul class="kd-ages">
                    @foreach ($ages as $a)
                        <li class="kd-age" data-tl-item data-words="{{ strtolower($a['label'].' age '.implode(' ', range($a['ages'][0], $a['ages'][1])).' '.implode(' ', array_column($a['links'], 'name'))) }} all pages by age">
                            <p class="kd-age-n"><span class="tl-sr">Ages </span>{{ $a['ages'][0] }}–{{ $a['ages'][1] }}<small aria-hidden="true">years</small></p>
                            <h3 class="kd-age-h">@foreach (explode(' / ', preg_replace('/(\d)-(\d)/', '$1–$2', $a['label'])) as $part)<span>{{ $part }}</span>@endforeach</h3>
                            <ul>
                                @foreach ($a['links'] as $l)
                                    <li><a href="{{ $l['url'] }}"><span>{{ $l['name'] }}</span><small>{{ $n($l['count']) }}@if ($l['country'] === 'in') · India @elseif ($l['country'] === 'us' && count($a['links']) > 1) · USA @endif</small></a></li>
                                @endforeach
                            </ul>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- (b) what is next in the calendar, for the USA and India (KidsHub::SEASON): a strip of repeats, away while a filter is on --}}
        @if ($season)
            <section class="pc-band" id="season" aria-labelledby="season-h" data-lf-shelf>
                <h2 class="pc-band-h" id="season-h">Coming up <small>In the USA and in India</small></h2>
                <ul class="pc-grid pc-grid-dense">
                    @foreach ($season as $it)
                        @include('printables.partials.card', ['card' => $PC::card($it, ['name' => $it['label'], 'tags' => array_values(array_filter([$PC::ageTag($it), ['us' => 'USA', 'in' => 'India'][$it['for']] ?? null]))]), 'pcShelf' => true, 'pcEager' => false, 'pcHref' => null])
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- D488: the ways in a searcher looks for, beside "by age" above: by skill (sets the filter of the list below), for
             teachers and daycare (the forms by name), and by season or holiday (packs, bingo and the themed sheets of each,
             the next one first). Links to pages and named parts of pages that exist (App\Support\KidsDoor); away while a filter is on. --}}
        @if ($waySkills || $wayDaycare || $waySeasons)
            <section class="kd-sec" id="browse" aria-labelledby="browse-h" data-lf-shelf data-kd-ways>
                <h2 class="kd-h2" id="browse-h">Browse another way <small>By skill, for a classroom, by season</small></h2>
                <div class="kd-ways">
                    @if ($waySkills)
                        <div class="kd-way" data-kd-way="skill">
                            <h3 id="way-skill">By skill</h3>
                            <p>Shows the matching sheets in the list below.</p>
                            <ul class="kd-way-links" aria-labelledby="way-skill">
                                @foreach ($waySkills as [$wsName, $wsHref])<li><a href="{{ $wsHref }}">{{ $wsName }}</a></li>@endforeach
                            </ul>
                        </div>
                    @endif
                    @if ($wayDaycare)
                        <div class="kd-way kd-way-teach" data-kd-way="daycare">
                            <h3 id="way-daycare">For teachers and daycare</h3>
                            <p>Forms to fill in by hand or on screen, black and white, ready to copy.</p>
                            <ul class="kd-way-links" aria-labelledby="way-daycare">
                                @foreach ($wayDaycare as [$wdName, $wdHref])<li><a href="{{ $wdHref }}">{{ $wdName }}</a></li>@endforeach
                            </ul>
                        </div>
                    @endif
                    @if ($waySeasons)
                        <div class="kd-way kd-way-wide" data-kd-way="season">
                            <h3 id="way-season">By season and holiday</h3>
                            <p>What is coming next is first. Each link opens a page, or the part of a page, made for that day.</p>
                            <ul class="kd-seasons" aria-labelledby="way-season">
                                @foreach (array_slice($waySeasons, 0, 5) as $ws)
                                    <li><b>{{ $ws['name'] }}</b><ul aria-label="{{ $ws['name'] }}">@foreach ($ws['links'] as [$wlName, $wlHref, $wlFull])<li><a href="{{ $wlHref }}">{{ $wlFull }}</a></li>@endforeach</ul></li>
                                @endforeach
                            </ul>
                            @if (count($waySeasons) > 5)
                                <details class="kd-seasons-more">
                                    <summary>The rest of the year ({{ count($waySeasons) - 5 }} more)</summary>
                                    <ul class="kd-seasons" aria-label="The rest of the year">
                                        @foreach (array_slice($waySeasons, 5) as $ws)
                                            <li><b>{{ $ws['name'] }}</b><ul aria-label="{{ $ws['name'] }}">@foreach ($ws['links'] as [$wlName, $wlHref, $wlFull])<li><a href="{{ $wlHref }}">{{ $wlFull }}</a></li>@endforeach</ul></li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endif
                        </div>
                    @endif
                </div>
            </section>
        @endif

        {{-- (c) every page once: the main page of each family first, then by skill, the makers, and last the pages for teachers --}}
        <section class="kd-sec" id="all" aria-labelledby="all-h" data-tl-group>
            <h2 class="kd-h2" id="all-h">All printables for kids <small>Worksheets, coloring, puzzles, charts and forms</small></h2>
            <ul class="pc-grid pc-grid-5 pc-grid-dense" id="kd-list" data-lf-limit="20" data-kd-list>
                @foreach ($cards as $card)
                    @include('printables.partials.card', ['card' => $card, 'pcEager' => $loop->index < 2, 'pcShelf' => false, 'pcHref' => null])
                @endforeach
            </ul>
            <button type="button" class="lf-more" data-lf-more="kd-list" hidden>Show all {{ count($cards) }} in this list</button>
            @if ($K::hub('teacher-printables'))<a href="{{ $K::url('teacher-printables') }}" class="tl-all">All teacher printables, with a guide →</a>@endif
        </section>
        <x-tool.ad spot="english" />

        {{-- (d) one page at a time: a letter, a number, a pack for an occasion (each is a page; found by the box and the chips too) --}}
        @if ($letters || $numbers || $packs)
            <section class="kd-sec" id="each" aria-labelledby="each-h" data-tl-group data-kd-list>
                <h2 class="kd-h2" id="each-h">One page at a time <small>A letter, a number, or a pack for an occasion</small></h2>
                @if ($letters)
                    <p class="kd-chips-h" id="each-letters">A tracing page for each letter</p>
                    <ul class="kd-chips" aria-labelledby="each-letters">
                        @foreach ($letters as [$short, $href, $full])<li data-tl-item data-age="3-6" data-type="tracing worksheets" data-skill="letters" data-words="{{ strtolower($full) }} tracing letters alphabet age 3 4 5 6 preschool pre-k kindergarten"><a href="{{ $href }}" title="{{ $full }}"><span class="tl-sr">Letter </span>{{ $short }}</a></li>@endforeach
                    </ul>
                @endif
                @if ($numbers)
                    <p class="kd-chips-h" id="each-numbers">A worksheet page for each number</p>
                    <ul class="kd-chips" aria-labelledby="each-numbers">
                        @foreach ($numbers as [$short, $href, $full])<li data-tl-item data-age="3-6" data-type="tracing worksheets" data-skill="numbers" data-words="{{ strtolower($full) }} tracing numbers counting age 3 4 5 6 preschool pre-k kindergarten"><a href="{{ $href }}" title="{{ $full }}"><span class="tl-sr">Number </span>{{ $short }}</a></li>@endforeach
                    </ul>
                @endif
                @if ($packs)
                    <p class="kd-chips-h" id="packs-each">An activity pack for each occasion</p>
                    <ul class="lf-links kd-packs" aria-labelledby="packs-each">
                        @foreach ($packs as $p)
                            <li data-tl-item data-age="{{ $p['from'] }}-{{ $p['to'] }}" data-type="packs puzzles" data-words="{{ $PC::words($p, 'activity pack sheets word search maze coloring') }}"><a href="{{ $p['url'] }}">{{ $p['title'] }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif
        @if ($bengali)
            <section class="kd-sec" aria-labelledby="bn-kids">
                <h2 class="kd-h2" id="bn-kids">Also on Hatpakha, in Bengali</h2>
                <ul class="tl-chiplinks kd-pages">
                    @foreach ($bengali as [$bnName, $bnWhat, $bnHref])<li><a href="{{ $bnHref }}"><span><span lang="bn">{{ $bnName }}</span>: {{ $bnWhat }}</span></a></li>@endforeach
                </ul>
            </section>
        @endif
        <x-tool.ad spot="tool_faq" />

        {{-- (e) the page's own words: who it is for, questions, how printing works --}}
        <section class="kd-sec kd-words" id="about" aria-labelledby="about-h">
            <h2 class="tl-h2" id="about-h">For parents and teachers</h2>
            @foreach ($w['intro'] as $para)<p class="tl-body-p">{{ $para }}</p>@endforeach
            <p class="kd-print">{{ $w['print'] }}</p>
            <x-tool.faq :faq="$w['faq']" heading="Questions and answers" />
        </section>

        @if ($hubs)
            <nav class="kd-sec" aria-labelledby="pages-h">
                <h2 class="tl-h2" id="pages-h">All the kids pages</h2>
                <ul class="tl-chiplinks kd-pages">
                    @foreach ($hubs as $l)<li><a href="{{ $l['url'] }}">{{ $l['name'] }}</a></li>@endforeach
                    <li><a href="{{ \App\Support\Printables::url() }}">All free printables</a></li>
                </ul>
            </nav>
        @endif
        @include('partials.cross-links', ['xl' => \App\Support\CrossLinks::forEnglish('kids')])   {{-- D487 --}}
        @include('printables.partials.about')
    </article>
</x-layouts.app>
