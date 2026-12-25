{{-- A category of coloring pages (/coloring-pages/animals/): approved pictures only, 24 a page, in rows with an ad
     between every twelve and one after the grid. Page 2 onward has its own address (?page=2) and says noindex, follow
     (docs/SEO.md). The first row loads at once; the rest are lazy, all with width and height set. --}}
@php
    $C = \App\Support\ColoringPages::class;
    $P = \App\Support\Printables::class;
@endphp
<x-layouts.app :seo="$seo">
    @vite(['resources/css/tools/coloring.css', 'resources/js/tools.js'])
    @include('printables.partials.bar', ['slug' => $C::HUB])
    <article class="tl-page cl-page" lang="en">
        <x-tool.head :crumbs="$crumbs" :h1="$c['title']" :h1-more="'Free Printable'.($page > 1 ? ', page '.$page : '')"
            :lead="$c['lead'].' '.$total.' '.\Illuminate\Support\Str::plural('picture', $total).', each on its own full page. Free to print or download.'" />
        {{-- D469: the whole set at once is sent by e-mail; the block is under the pictures --}}
        <p class="pl-jump"><a href="#pack">Want all {{ $total }} at once? Get the full pack ↓</a></p>

        @foreach ($pics->chunk(12) as $chunk)
            <ul class="cl-grid">
                @foreach ($chunk as $p)
                    <li><a href="{{ $p->url() }}" class="cl-tile">
                        <span class="cl-paper"><img src="{{ $p->webp(400) }}" alt="{{ $p->alt() }}" width="425" height="550" loading="{{ $loop->parent->first && $loop->index < 4 ? 'eager' : 'lazy' }}" decoding="async"></span>
                        <b>{{ $p->name() }}</b>
                        <small>{{ $p->ageLabel() }}</small>
                    </a></li>
                @endforeach
            </ul>
            @if (! $loop->last)<x-tool.ad spot="english" />@endif
        @endforeach

        @if ($pages > 1)
            <nav class="cl-pager" aria-label="Pages of {{ $c['name'] }}">
                @if ($page > 1)<a href="{{ $C::url($category, null, $page - 1) }}" rel="prev">← Previous</a>@endif
                <ol>
                    @for ($i = 1; $i <= $pages; $i++)
                        <li>@if ($i === $page)<span aria-current="page">{{ $i }}</span>@else<a href="{{ $C::url($category, null, $i) }}">{{ $i }}</a>@endif</li>
                    @endfor
                </ol>
                @if ($page < $pages)<a href="{{ $C::url($category, null, $page + 1) }}" rel="next">Next →</a>@endif
            </nav>
        @endif

        @include('printables.partials.pack-ask', ['plPack' => ['count' => $total] + \App\Support\PrintablesList::pack($category)])

        <x-tool.ad spot="english" />

        <h2 class="tl-h2" id="guide">For parents and teachers</h2>
        <p class="tl-steps-p cl-idea">{{ $c['idea'] }}</p>
        <p class="tl-steps-p cl-idea">Open a picture and press Print: the picture alone goes to the printer, on US Letter or A4. The {{ $c['name'] }} pictures are marked by age, so a sheet can be matched to the child in front of you.</p>

        @if ($others)
            <h2 class="tl-h2" id="more">More coloring pages</h2>
            <ul class="cl-links">
                @foreach (array_slice($others, 0, 6) as $s)
                    <li><a href="{{ $C::url($s) }}"><b>{{ $cats[$s]['title'] }}</b><span>{{ $cats[$s]['lead'] }}</span></a></li>
                @endforeach
            </ul>
        @endif
        @include('printables.partials.more-for', ['mfKind' => 'coloring', 'mfSlug' => $category])
        <a href="{{ $C::url() }}" class="tl-all">All coloring pages →</a>
        @include('partials.cross-links', ['xl' => \App\Support\CrossLinks::forEnglish('coloring', $category)])   {{-- D487 --}}
        @include('printables.partials.about', ['plNoJoin' => true])
    </article>
</x-layouts.app>
