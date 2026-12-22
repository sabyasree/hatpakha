{{-- The coloring pages' hub (/coloring-pages/, App\Support\ColoringPages). With approved pictures: a seasonal strip and
     large picture tiles by category, grouped. Without any listed category (the state right after a release): no empty
     grid; the page offers the site's own code-drawn coloring sheets (color by number, each activity pack's letters to
     color) and says plainly that the illustrated pictures are on their way. Ads sit between groups, never in the head. --}}
@php
    $C = \App\Support\ColoringPages::class;
    $A = \App\Support\ActivityPacks::class;
    $P = \App\Support\Printables::class;
    $has = $listed !== [];
@endphp
<x-layouts.app :seo="$seo">
    @vite(['resources/css/tools/coloring.css', 'resources/js/tools.js'])
    @include('printables.partials.bar', ['slug' => $C::HUB])
    <article class="tl-page cl-page" lang="en">
        <x-tool.head :crumbs="$crumbs" h1="Free Printable Coloring Pages for Kids" h1-more="Coloring Sheets by Theme and Holiday"
            :lead="$has
                ? 'Black-and-white coloring sheets to print: '.$total.' pictures so far, in '.count($listed).' '.\Illuminate\Support\Str::plural('set', count($listed)).'. Each one prints alone on a full page, on US Letter or A4. Free, with no sign-up.'
                : 'Our illustrated coloring pictures are being drawn and checked one at a time, and each set appears here when it is ready. Until then, these coloring sheets of ours are ready to print today, free and with no sign-up.'">
            @if ($has && count($groups) > 1)
                <nav aria-label="Kinds of pictures"><ul class="tl-jump">@foreach ($groups as $g => $list)<li><a href="#g-{{ \Illuminate\Support\Str::slug($g) }}">{{ $g }}</a></li>@endforeach</ul></nav>
            @endif
        </x-tool.head>

        @if ($has)
            @if ($seasonal)
                <section class="cl-season" aria-labelledby="cl-season-h">
                    <h2 class="cl-season-h" id="cl-season-h">In season now</h2>
                    <ul class="cl-strip">
                        @foreach ($seasonal as $s)
                            <li><a href="{{ $C::url($s) }}"><img src="{{ $covers[$s]->webp(400) }}" alt="" width="425" height="550" loading="lazy" decoding="async"><b>{{ $cats[$s]['name'] }}</b></a></li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @foreach ($groups as $g => $list)
                <section class="tl-group" id="g-{{ \Illuminate\Support\Str::slug($g) }}" aria-labelledby="g-{{ \Illuminate\Support\Str::slug($g) }}-h">
                    <h2 class="tl-group-h" id="g-{{ \Illuminate\Support\Str::slug($g) }}-h">{{ $g }}</h2>
                    <ul class="cl-cats">
                        @foreach ($list as $s)
                            <li><a href="{{ $C::url($s) }}" class="cl-cat">
                                <span class="cl-paper"><img src="{{ $covers[$s]->webp(400) }}" alt="{{ $covers[$s]->alt() }}" width="425" height="550" loading="{{ $loop->parent->first && $loop->index < 2 ? 'eager' : 'lazy' }}" decoding="async"></span>
                                <b>{{ $cats[$s]['title'] }}</b>
                                <small>{{ $listed[$s] }} pictures</small>
                            </a></li>
                        @endforeach
                    </ul>
                </section>
                {{-- an ad after the first group and after every second one from there, never after the last --}}
                @if (! $loop->last && $loop->index % 2 === 0)<x-tool.ad spot="english" />@endif
            @endforeach
        @else
            <section class="tl-group" aria-labelledby="cl-now-h">
                <h2 class="tl-group-h" id="cl-now-h">Ready to print today</h2>
                <ul class="cl-links">
                    <li><a href="{{ $P::url('color-by-number') }}"><b>Color by number</b><span>{{ count(\App\Support\PuzzlePages::pictures()) }} pictures that appear as the numbered squares are colored, or a blank grid for a child's own.</span></a></li>
                    <li><a href="{{ $A::url() }}"><b>Activity packs for every season</b><span>Each pack ends with a greeting in big hollow letters to color, beside its puzzles.</span></a></li>
                    <li><a href="{{ $P::url('name-tracing-worksheet') }}"><b>Name tracing worksheet</b><span>A child's own name in dotted letters to trace, then color.</span></a></li>
                </ul>
            </section>
            @foreach ($A::SEASONS as $g => $list)
                <section class="tl-group" aria-labelledby="cl-pk-{{ strtolower($g) }}">
                    <h2 class="tl-group-h" id="cl-pk-{{ strtolower($g) }}">{{ $g }} <small>letters to color and a color by number in each pack</small></h2>
                    <ul class="tl-tiles">
                        @foreach ($list as $s)
                            @php($o = $A::load($s))
                            <li><a href="{{ $A::url($s) }}" class="tl-tile"><span class="cl-pic" aria-hidden="true"><svg viewBox="-4 -4 108 108"><path d="{{ $A::SHAPES[$o['shape']] }}"/></svg></span><span><b>{{ $o['h1'] }}</b><span>{{ $o['what'] }}</span></span></a></li>
                        @endforeach
                    </ul>
                </section>
                @if ($loop->index === 1)<x-tool.ad spot="english" />@endif
            @endforeach
        @endif

        <h2 class="tl-h2" id="guide">For parents and teachers</h2>
        <div class="cl-ideas">
            @foreach (\App\Http\Controllers\ColoringPagesController::GUIDE as [$h, $text])
                <section><h3>{{ $h }}</h3><p>{{ $text }}</p></section>
            @endforeach
        </div>

        <x-tool.ad spot="tool_faq" />
        <x-tool.faq :faq="\App\Http\Controllers\ColoringPagesController::FAQ" heading="Questions and answers" />

        @if ($has)
            <h2 class="tl-h2" id="goes-with">More to color and do</h2>
            <ul class="cl-links">
                <li><a href="{{ $P::url('color-by-number') }}"><b>Color by number</b><span>Pictures that appear as the numbered squares are colored.</span></a></li>
                <li><a href="{{ $A::url() }}"><b>Activity packs for every season</b><span>A word search, a maze, a secret code and letters to color for each occasion.</span></a></li>
                <li><a href="{{ $P::url('printable-mazes') }}"><b>Printable mazes</b><span>One to six different mazes a page, easy to hard, with solutions.</span></a></li>
            </ul>
        @endif
        <a href="{{ $P::url() }}" class="tl-all">See all free printables →</a>
        @include('printables.partials.about')
    </article>
</x-layouts.app>
