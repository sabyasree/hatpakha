{{-- One coloring picture (/coloring-pages/animals/elephant-coloring-page/). The picture large, then Print and Download.
     Print sends only the picture, filling the page, with a small hatpakha.com line at the foot (resources/css/tools/
     coloring.css). Our line art is an SVG: Download makes a full-page PNG from it in the reader's browser
     (resources/js/tools/coloring-page.js) and, without JavaScript, gives the SVG itself. The text is written from the
     stored title, subject and age band only. The first ad comes after the text, well below the two buttons. --}}
@php
    $C = \App\Support\ColoringPages::class;
@endphp
<x-layouts.app :seo="$seo">
    @vite(['resources/css/tools/coloring.css', 'resources/js/tools.js'])
    @include('printables.partials.bar', ['slug' => $C::HUB])
    <article class="tl-page cl-page" lang="en" data-tool="coloring">
        <x-tool.head :crumbs="$crumbs" :h1="$p->title" h1-more="Free Printable"
            :lead="ucfirst(rtrim($p->subject, '. ')).'. '.$p->ageLabel().'.'" />

        <div class="cl-show">
            <figure class="cl-sheet" data-cl-sheet>
                @if ($p->isArt())
                    <img src="{{ $p->png() }}" alt="{{ $p->alt() }}" width="850" height="1100" fetchpriority="high" decoding="async" @if ($clPin = $p->shareImage('pin')) data-pin-media="{{ $clPin }}" data-pin-description="{{ \App\Support\ShareTags::add($p->title.': free printable coloring page', 'coloring') }}" @endif>
                    <span class="cl-foot" aria-hidden="true">hatpakha.com</span>
                @else
                    <img src="{{ $p->webp(900) }}" data-cl-full="{{ $p->png() }}" alt="{{ $p->alt() }}" width="900" height="1165" fetchpriority="high" decoding="async" @if ($clPin = $p->shareImage('pin')) data-pin-media="{{ $clPin }}" data-pin-description="{{ \App\Support\ShareTags::add($p->title.': free printable coloring page', 'coloring') }}" @endif>
                @endif
            </figure>
            <div class="cl-actions">
                <x-tool.print-button data-cl-print>Print this page</x-tool.print-button>
                <a href="{{ $p->png() }}" download="{{ $p->slug }}.{{ $p->isArt() ? 'svg' : 'png' }}" class="cl-download" data-cl-download @if ($p->isArt()) data-cl-png="{{ $p->slug }}.png" @endif>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg>
                    <span>Download{{ $p->isArt() ? '' : ' (PNG)' }}</span>
                </a>
            </div>
            @if (($previous ?? null) || ($next ?? null))
                {{-- UX review 2026-12-22: the picture before and after this one in its set, without going back to the list --}}
                <nav class="cl-step" aria-label="More {{ $c['name'] }} pictures" data-cl-step>
                    @if ($previous ?? null)<a href="{{ $previous->url() }}" class="cl-step-prev"><span aria-hidden="true">← </span><span class="tl-sr">Previous: </span>{{ $previous->name() }}</a>@else<span></span>@endif
                    @if ($next ?? null)<a href="{{ $next->url() }}" class="cl-step-next"><span class="tl-sr">Next: </span>{{ $next->name() }}<span aria-hidden="true"> →</span></a>@endif
                </nav>
            @endif
            {{-- D469 (UX review): the usual landing page from a search or a pin: one line to the whole set. To the category's
                 e-mail block, or straight to the pack when this browser holds a key (resources/js/tools/printables-list.js). --}}
            @if (($total ?? 0) > 1)
                <a href="{{ $C::url($category) }}#pack" class="cl-all-link" data-pl-pack-link data-pl-url="{{ \App\Support\PrintablesList::packUrl($category) }}">Get all {{ $total }} pictures in one go: {{ $c['title'] }} →</a>
            @endif
        </div>

        <div class="cl-about">
            <h2 class="tl-h2" id="about">About this picture</h2>
            @foreach ($about as $para)<p>{{ $para }}</p>@endforeach
            <p class="cl-credit">@if ($p->isArt())Original line art by Hatpakha. Free to print for home and classroom use.@else Drawn with the help of an AI image model and checked by a person at Hatpakha before it was published.@endif</p>
        </div>

        <x-tool.ad spot="english" />

        @if ($related->isNotEmpty())
            <h2 class="tl-h2" id="more">More {{ $c['name'] }} coloring pages</h2>
            <ul class="cl-grid">
                @foreach ($related as $o)
                    <li><a href="{{ $o->url() }}" class="cl-tile">
                        <span class="cl-paper"><img src="{{ $o->webp(400) }}" alt="{{ $o->alt() }}" width="425" height="550" loading="lazy" decoding="async"></span>
                        <b>{{ $o->name() }}</b>
                        <small>{{ $o->ageLabel() }}</small>
                    </a></li>
                @endforeach
            </ul>
            <x-tool.ad spot="tool_faq" />
        @endif

        @include('printables.partials.more-for', ['mfKind' => 'coloring', 'mfSlug' => $category])
        <p class="cl-back"><a href="{{ $C::url($category) }}" class="tl-all">All {{ $c['title'] }} →</a> <a href="{{ $C::url() }}" class="tl-all">All coloring pages →</a></p>
        @include('partials.cross-links', ['xl' => \App\Support\CrossLinks::forEnglish('coloring', $category)])   {{-- D487 --}}
        @include('printables.partials.about')
    </article>
</x-layouts.app>
