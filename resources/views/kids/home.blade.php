{{-- The children's section's landing page /kids/ (App\Support\KidsHub, KidsHubController::home): a calm catalogue for
     adults. Almost no text above the first grid; then the age row, what is next in the calendar, the sheets by skill, the
     activities, the makers, the teachers' block, and at the end the page's own words and questions. The filter box hides
     the tiles that do not match, in the browser (resources/js/tools/bench.js, hubFilter); without JavaScript the page is
     the same list with no box. Ads sit between sections, never in a grid and never above the first one.
     Look: resources/css/tools/kids.css. --}}
@php
    $K = \App\Support\KidsHub::class;
    $skillNotes = [
        'letters' => 'Trace the alphabet, one letter, or a name',
        'numbers' => 'Count, write numbers, sums, tables and time',
        'strokes' => 'Lines to trace, lines to cut, ways through a maze',
        'shapes' => 'Name the shapes, color the pictures',
        'reading' => 'Word puzzles and reading games',
        'scripts' => 'Varnamala and বর্ণমালা to trace and learn',
    ];
    $letters = $K::singles('letter');
    $numbers = $K::singles('number');
    $n = fn (int $c) => $c.' '.($c === 1 ? 'printable' : 'printables');
@endphp
<x-layouts.app :seo="$seo">
    @vite(['resources/css/tools/kids.css', 'resources/js/tools.js'])
    @include('printables.partials.bar', ['slug' => $K::HOME])
    <article class="tl-page kd" lang="en" data-tl-hub>
        <x-tool.head :crumbs="$crumbs" :h1="$w['h1']" :h1-more="$w['h1More']" :lead="$w['lead']">
            <div class="tl-search tl-search-big kd-find">
                <label for="kd-find" class="tl-sr">Find a printable for kids</label>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                <input id="kd-find" type="search" class="tl-input" placeholder="Find: tracing, tables, reward chart…" autocomplete="off" data-tl-filter aria-describedby="kd-find-n">
            </div>
            <p id="kd-find-n" class="tl-hint kd-find-n" role="status" data-tl-filter-note></p>
            {{-- UX review 2026-12-22: the page is long; one row of ways down to its sections (only the ones drawn today) --}}
            <nav aria-label="On this page" class="tl-chips-nav"><ul class="tl-jump tl-chips">
                @if ($ages)<li><a href="#ages">By age</a></li>@endif
                @if ($skills)<li><a href="#skills">By skill</a></li>@endif
                @if ($activities)<li><a href="#activities">By activity</a></li>@endif
                @if ($makers)<li><a href="#makers">Make your own</a></li>@endif
                @if ($teachers)<li><a href="#teachers">For teachers</a></li>@endif
            </ul></nav>
        </x-tool.head>

        {{-- (a) by age or class: one card a band, with both countries' names; each link is a hub that exists --}}
        @if ($ages)
            <section class="kd-sec kd-sec-first" id="ages" aria-labelledby="ages-h" data-tl-group>
                <h2 class="kd-h2" id="ages-h">By age or class</h2>
                <ul class="kd-ages">
                    @foreach ($ages as $a)
                        <li class="kd-age" data-tl-item data-words="{{ strtolower($a['label'].' age '.implode(' ', range($a['ages'][0], $a['ages'][1])).' '.implode(' ', array_column($a['links'], 'name'))) }}">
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

        {{-- (b) what is next in the calendar, for the USA and India (KidsHub::SEASON) --}}
        @if ($season)
            <section class="kd-sec kd-season" id="season" aria-labelledby="season-h" data-tl-group>
                <h2 class="kd-h2" id="season-h">Coming up <small>In the USA and in India</small></h2>
                <ul class="kd-grid kd-grid-4">
                    @foreach ($season as $it)
                        @include('kids.partials.tile', ['it' => $it, 'name' => $it['label'], 'for' => $it['for'], 'sub' => $it['from'] === null ? 'For teachers' : 'Ages '.$it['from'].'–'.$it['to'], 'more' => 'season holiday'])
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- (c) by skill --}}
        @if ($skills)
            <section class="kd-sec" id="skills" aria-labelledby="skills-h">
                <h2 class="kd-h2" id="skills-h">By skill</h2>
                <nav aria-label="Skills"><ul class="tl-jump kd-jump">@foreach ($skills as $key => [$heading]) <li><a href="#skill-{{ $key }}">{{ $heading }}</a></li>@endforeach</ul></nav>
                @foreach ($skills as $key => [$heading, $items])
                    <section class="kd-sub" id="skill-{{ $key }}" aria-labelledby="skill-{{ $key }}-h" data-tl-group>
                        <h3 class="kd-h3" id="skill-{{ $key }}-h">{{ $heading }} <small>{{ $skillNotes[$key] }} · {{ $n(count($items)) }}</small></h3>
                        <ul class="kd-grid">
                            @foreach ($items as $it)
                                @include('kids.partials.tile', ['it' => $it, 'name' => null, 'for' => $it['country'] === 'in' ? 'in' : null, 'sub' => null, 'more' => $heading])
                            @endforeach
                        </ul>
                        @if ($key === 'letters' && $letters)
                            <ul class="kd-chips" aria-label="A tracing page for each letter">
                                @foreach ($letters as [$short, $href, $full])<li data-tl-item data-words="{{ strtolower($full) }} tracing letters alphabet"><a href="{{ $href }}" title="{{ $full }}"><span class="tl-sr">Letter </span>{{ $short }}</a></li>@endforeach
                            </ul>
                        @elseif ($key === 'numbers' && $numbers)
                            <ul class="kd-chips" aria-label="A worksheet page for each number">
                                @foreach ($numbers as [$short, $href, $full])<li data-tl-item data-words="{{ strtolower($full) }} tracing numbers counting"><a href="{{ $href }}" title="{{ $full }}"><span class="tl-sr">Number </span>{{ $short }}</a></li>@endforeach
                            </ul>
                        @elseif ($key === 'scripts' && ($bengali = $K::bengaliLinks()))
                            <p class="kd-chips-h" id="bn-kids">Also on Hatpakha, in Bengali</p>
                            <ul class="tl-chiplinks kd-pages" aria-labelledby="bn-kids">
                                @foreach ($bengali as [$bnName, $bnWhat, $bnHref])<li><a href="{{ $bnHref }}"><span lang="bn">{{ $bnName }}</span>: {{ $bnWhat }}</a></li>@endforeach
                            </ul>
                        @endif
                    </section>
                    {{-- a long section: one ad between two skills (never inside a grid), about halfway --}}
                    @if ($loop->iteration === 2 && count($skills) > 3)<x-tool.ad spot="english" />@endif
                @endforeach
            </section>
        @endif

        {{-- (d) by activity: one large tile each, with a count worked out from the catalogue --}}
        @if ($activities)
            <section class="kd-sec" id="activities" aria-labelledby="activities-h" data-tl-group>
                <h2 class="kd-h2" id="activities-h">By activity <small>Crayons, pencils and scissors</small></h2>
                <ul class="kd-grid kd-grid-4">
                    @foreach ($activities as [$heading, $it, $count])
                        @include('kids.partials.tile', ['it' => $it, 'name' => $heading, 'for' => $it['country'] === 'in' ? 'in' : null, 'sub' => $count ?? 'Ages '.$it['from'].'–'.$it['to'], 'more' => 'activity '.$it['blurb']])
                    @endforeach
                </ul>
                @if ($packs)
                    <p class="kd-chips-h kd-packs-h" id="packs-each">An activity pack for each occasion</p>
                    <ul class="tl-chiplinks tl-chips kd-packs" aria-labelledby="packs-each">
                        @foreach ($packs as $p)
                            <li data-tl-item data-words="{{ strtolower($p['title'].' activity pack sheets word search maze coloring') }}"><a href="{{ $p['url'] }}">{{ $p['title'] }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </section>
            <x-tool.ad spot="tool" />
        @endif

        {{-- (e) the makers: type a name, a list or a goal --}}
        @if ($makers)
            <section class="kd-sec" id="makers" aria-labelledby="makers-h" data-tl-group>
                <h2 class="kd-h2" id="makers-h">Make your own <small>Type a name, a list or a goal, then print</small></h2>
                <ul class="kd-grid">
                    @foreach ($makers as $it)
                        @include('kids.partials.tile', ['it' => $it, 'name' => null, 'for' => $it['country'] === 'in' ? 'in' : null, 'sub' => null, 'more' => 'make your own maker personalized'])
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- (f) for teachers, daycare and preschool --}}
        @if ($teachers)
            <section class="kd-sec kd-teach" id="teachers" aria-labelledby="teachers-h" data-tl-group>
                <h2 class="kd-h2" id="teachers-h">For teachers, daycare and preschool <small>Forms, plans and classroom makers</small></h2>
                <ul class="kd-grid">
                    @foreach ($teachers as $it)
                        @include('kids.partials.tile', ['it' => $it, 'name' => null, 'for' => $it['country'] === 'in' ? 'in' : null, 'sub' => $it['from'] === null ? 'To fill in and print' : 'For a class or a group', 'more' => 'teacher teachers daycare preschool classroom forms'])
                    @endforeach
                </ul>
                @if ($K::hub('teacher-printables'))<a href="{{ $K::url('teacher-printables') }}" class="tl-all">All teacher printables, with a guide →</a>@endif
            </section>
            <x-tool.ad spot="tool_faq" />
        @endif
        <p class="tl-hint kd-none" data-tl-filter-empty hidden>Nothing matches those words. Try "tracing", "chart" or "bingo", or clear the box.</p>

        {{-- (g) the page's own words: who it is for, questions, how printing works --}}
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
        @include('bundles.door')   {{-- D475 --}}
        @include('printables.partials.about')
    </article>
</x-layouts.app>
