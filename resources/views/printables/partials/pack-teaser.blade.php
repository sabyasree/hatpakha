{{-- D471: under a tracing or worksheet tool: one line that says there is a full pack, and asks the layout to draw the
     pack block (printables.partials.pack-ask) under the page, outside the tool's <article>, which never holds a form.
     For a visitor whose browser holds a key the line opens the pack itself (resources/js/tools/printables-list.js).
     Needs $plPackId (a pack of App\Support\PrintablesList::pack()). --}}
@php
    $plTeaser = \App\Support\PrintablesList::pack($plPackId);
    if ($plTeaser) {
        request()->attributes->set('hp.pl-pack', $plTeaser['id']);
        $plTeaserW = \App\Support\PrintablesList::askWords($plTeaser);
    }
@endphp
@if ($plTeaser)
    <p class="pl-jump pl-teaser" lang="{{ $plTeaser['lang'] === 'bn' ? 'bn' : 'en' }}"><a href="#pack" data-pl-pack-link data-pl-url="{{ \App\Support\PrintablesList::packUrl($plTeaser['id']) }}" data-pl-have-text="{{ $plTeaserW['open'] }}">{{ $plTeaserW['hint'] }}</a></p>
@endif
