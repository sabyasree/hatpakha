{{-- D484: the one picture card of the list pages (/kids/ and its hubs, /free-printables/, /printable-activities/, /tools/,
     the library): the picture of the page's first sheet on a peach mat (scripts/make-list-previews.cjs; without a file,
     the builder's own drawing as before), the name on two lines at most, one line about it, and small tags (ages, kind,
     country). The whole card is one link. Its data- attributes are what the filter bar reads in the browser
     (resources/js/tools/list-filter.js); the words come from the one index (App\Support\PrintableCards).
     Needs $card (PrintableCards::card / plain / printable). Optional: $pcEager (a first-row picture loads at once),
     $pcShelf (a repeat in a strip: not counted, not a list item of its own), $pcHref (another address, e.g. with a key).
     (Named so that a page's own $href or $eager can never leak in through @include.)
     The SVG drawings are static markup written in the builders' catalogues, never a reader's text. --}}
@php
    $pcPrev = \App\Support\PrintableCards::preview($card['previewOf'] ?? $card['key']);   // a hub's card shows one of its pages' sheets
    $pcArt = $card['art'] ?? [];
    $pcWide = $pcPrev && $pcPrev[1] > $pcPrev[2];
@endphp
<li class="pc" @if (empty($pcShelf)) data-tl-item @endif data-words="{{ $card['words'] }}" @if (! empty($card['age'])) data-age="{{ $card['age'] }}" @endif @if (! empty($card['types'])) data-type="{{ implode(' ', $card['types']) }}" @endif @if (! empty($card['skills'])) data-skill="{{ implode(' ', $card['skills']) }}" @endif @if (! empty($card['bands'])) data-band="{{ implode(' ', $card['bands']) }}" @endif @if (! empty($card['group'])) data-group="{{ \Illuminate\Support\Str::slug($card['group']) }}" @endif>
    <a href="{{ $pcHref ?? $card['url'] }}" class="pc-a" @if (! empty($card['lang'])) lang="{{ $card['lang'] }}" @endif>
        <span class="pc-art" aria-hidden="true">
            @if ($pcPrev)
                <span class="pc-paper pc-paper-img {{ $pcWide ? 'pc-paper-wide' : '' }}"><img src="{{ $pcPrev[0] }}" alt="" width="{{ $pcPrev[1] }}" height="{{ $pcPrev[2] }}" loading="{{ empty($pcEager) ? 'lazy' : 'eager' }}" decoding="async"></span>
            @elseif (! empty($pcArt['img']))
                <span class="pc-paper pc-paper-img"><img src="{{ $pcArt['img'] }}" alt="" width="400" height="518" loading="{{ empty($pcEager) ? 'lazy' : 'eager' }}" decoding="async"></span>
            @elseif (! empty($pcArt['svg']))
                <span class="pc-paper pc-paper-wide pc-paper-draw">{!! $pcArt['svg'] !!}</span>
            @elseif (! empty($pcArt['shape']))
                <span class="pc-paper pc-paper-wide pc-paper-draw"><svg viewBox="-6 -6 112 112" fill="none" stroke="currentColor" stroke-width="4" stroke-linejoin="round" stroke-linecap="round"><path d="{{ $pcArt['shape'] }}"/></svg></span>
            @elseif (! empty($pcArt['pic']))
                <x-tool.picture :slug="$pcArt['pic']" />
            @else
                <x-tool.picture :kind="$pcArt['kind'] ?? 'paper'" />
            @endif
            @if (! empty($card['new']))<span class="pc-new">{{ $card['new'] }}</span>@endif
        </span>
        <b class="pc-t">{{ $card['title'] }}</b>
        @if (($card['blurb'] ?? '') !== '')<span class="pc-b">{{ $card['blurb'] }}</span>@endif
        @if (! empty($card['sub']))<span class="pc-b pc-sub" lang="en">{{ $card['sub'] }}</span>@endif
        @if (! empty($card['tags']))<span class="pc-tags">@foreach ($card['tags'] as $pcTag)<span>{{ $pcTag }}</span>@endforeach</span>@endif
    </a>
</li>
