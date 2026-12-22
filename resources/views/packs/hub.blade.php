{{-- The activity packs' hub (/printable-activities/): every pack by time of year, each with its shape as a line drawing.
     The ItemList data comes from the controller. data-tool="pack" brings the packs' styles (resources/css/tools/packs.css). --}}
@php
    $A = \App\Support\ActivityPacks::class;
    $P = \App\Support\Printables::class;
    $notes = ['Winter' => 'January and February', 'Spring' => 'March to the last day of school', 'Summer' => 'June to the first day back', 'Fall' => 'September to November', 'December' => 'The holidays'];
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $A::HUB])
    <article class="tl-page" lang="en" data-tool="pack">
        <x-tool.head :crumbs="$crumbs" h1="Printable Activity Sheets for Kids" h1-more="Free Packs for Every Season and Holiday"
            lead="A pack for each occasion in the school year: a word search, a maze, a picture to color by number, a secret message, a word scramble and big letters to color. All black and white, drawn fresh each time you press New puzzles. Free, no sign-up.">
            <nav aria-label="Seasons" class="tl-chips-nav"><ul class="tl-jump tl-chips">@foreach ($A::SEASONS as $g => $list)<li><a href="#s-{{ strtolower($g) }}">{{ $g }}</a></li>@endforeach</ul></nav>
        </x-tool.head>

        @foreach ($A::SEASONS as $g => $list)
            <section class="tl-group" id="s-{{ strtolower($g) }}" aria-labelledby="s-{{ strtolower($g) }}-h">
                <h2 class="tl-group-h" id="s-{{ strtolower($g) }}-h">{{ $g }} <small>{{ $notes[$g] }}</small></h2>
                <ul class="tl-tiles">
                    @foreach ($list as $s)
                        @php($o = $packs[$s])
                        <li><a href="{{ $A::url($s) }}" class="tl-tile"><span class="pk-pic" aria-hidden="true"><svg viewBox="-4 -4 108 108"><path d="{{ $A::SHAPES[$o['shape']] }}"/></svg></span><span><b>{{ $o['h1'] }}</b><span>{{ $o['what'] }}</span></span></a></li>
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
