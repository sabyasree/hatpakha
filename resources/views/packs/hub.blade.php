{{-- The activity packs' hub (/printable-activities/): every pack by time of year, the season we are in first (D484), each as the shared picture card (its first sheet, or its shape as a line drawing).
     The ItemList data comes from the controller. data-tool="pack" brings the packs' styles (resources/css/tools/packs.css). --}}
@php
    $A = \App\Support\ActivityPacks::class;
    $P = \App\Support\Printables::class;
    $PC = \App\Support\PrintableCards::class;
    // D484: the season we are in comes first, then the year in its order from there (the page opened on January in December)
    $month = (int) now('America/New_York')->format('n');
    $nowSeason = $month === 12 ? 'December' : ($month <= 2 ? 'Winter' : ($month <= 5 ? 'Spring' : ($month <= 8 ? 'Summer' : 'Fall')));
    $names = array_keys($A::SEASONS);
    $at = (int) array_search($nowSeason, $names, true);
    $seasons = [];
    foreach ([...array_slice($names, $at), ...array_slice($names, 0, $at)] as $name) {
        $seasons[$name] = $A::SEASONS[$name];
    }
    $byKey = collect(rescue(fn () => \App\Support\KidsHub::catalogue(), [], false))->keyBy('key');
    $notes = ['Winter' => 'January and February', 'Spring' => 'March to the last day of school', 'Summer' => 'June to the first day back', 'Fall' => 'September to November', 'December' => 'The holidays'];
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $A::HUB])
    <article class="tl-page" lang="en" data-tool="pack">
        <x-tool.head :crumbs="$crumbs" h1="Printable Activity Sheets for Kids" h1-more="Free Packs for Every Season and Holiday"
            lead="A pack for each occasion in the school year: a word search, a maze, a picture to color by number, a secret message, a word scramble and big letters to color. All black and white, drawn fresh each time you press New puzzles. Free, no sign-up needed.">
            <nav aria-label="Seasons" class="tl-chips-nav"><ul class="tl-jump tl-chips">@foreach ($seasons as $g => $list)<li><a href="#s-{{ strtolower($g) }}">{{ $g }}</a></li>@endforeach</ul></nav>
        </x-tool.head>

        @foreach ($seasons as $g => $list)
            <section class="tl-group" id="s-{{ strtolower($g) }}" aria-labelledby="s-{{ strtolower($g) }}-h">
                <h2 class="tl-group-h" id="s-{{ strtolower($g) }}-h">{{ $g }} <small>{{ $notes[$g] }}</small></h2>
                <ul class="pc-grid pc-grid-dense">
                    @foreach ($list as $s)
                        @php
                            $o = $packs[$s];
                            $card = isset($byKey[$s])
                                ? $PC::card($byKey[$s], ['name' => $o['h1'], 'blurb' => $o['what']])
                                : $PC::plain($s, $A::url($s), $o['h1'], $o['what'], ['shape' => $A::SHAPES[$o['shape']]]);
                        @endphp
                        @include('printables.partials.card', ['card' => $card, 'pcShelf' => false, 'pcEager' => $loop->parent->first && $loop->index < 2, 'pcHref' => null])
                    @endforeach
                </ul>
            </section>
            @if ($loop->index === 1)<x-tool.ad spot="english" />@endif
        @endforeach

        <h2 class="tl-h2" id="what">What every pack has</h2>
        <ul class="pk-in">
            @foreach ($A::SHEETS as [$label, $what])
                <li><b>{{ $label }}</b>{{ ucfirst($what) }}.</li>
            @endforeach
            <li><b>Answer pages</b>The word search key, the maze's way through, and the answers to the scramble and the code, on their own pages at the end.</li>
        </ul>
        <p class="tl-steps-p">Each pack has three levels. Easy has a maze of 8 by 10 squares and eight words that run across and down; Medium has 14 by 18 squares and twelve words; Hard has 22 by 28 squares and sixteen words hidden every way. The sheets print on US Letter or A4, one to a page, on any black-and-white printer.</p>

        <h2 class="tl-h2" id="goes-with">Make your own</h2>
        <ul class="pk-links">
            <li><a href="{{ $P::url('printable-mazes') }}"><b>Printable mazes</b><span>One to six different mazes, easy, medium or hard, with solutions.</span></a></li>
            <li><a href="{{ $P::url('color-by-number') }}"><b>Color by number</b><span>Every pack's picture and twelve more, or a blank grid.</span></a></li>
            <li><a href="{{ $P::url('word-scramble-maker') }}"><b>Word scramble maker</b><span>Your own words mixed up, with an answer key.</span></a></li>
            <li><a href="{{ $P::url('word-search-maker') }}"><b>Word search maker</b><span>Your own words in a puzzle with an answer key.</span></a></li>
            <li><a href="{{ $P::url('bingo-card-generator') }}"><b>Bingo card generator</b><span>A different card for every player, for a class or a party.</span></a></li>
            <li><a href="{{ $P::url('name-tracing-worksheet') }}"><b>Name tracing worksheet</b><span>A child's name in dotted letters on handwriting lines.</span></a></li>
        </ul>
        <a href="{{ $P::url() }}" class="tl-all">See all free printables →</a>
        @include('printables.partials.about')
    </article>
</x-layouts.app>
