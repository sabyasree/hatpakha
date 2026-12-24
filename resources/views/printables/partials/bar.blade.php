{{-- The English section's own menu, under the site header on every English printable page (D393/D433; redrawn 2026-12-22,
     owner: "the top menu is not looking good"): seven top items at most (App\Support\EnglishMenu), each a plain link or a
     small menu (Kids: a panel in three named groups, D484). A menu is a disclosure button (aria-expanded + aria-controls), opened by a click or a key, never by
     hovering; its links are in the page, hidden until opened, so search engines see them. Without JavaScript each button
     is a plain link instead (the .hp-js class on <html> swaps them). On a phone the items are a row of chips that
     scrolls sideways, with a fade and an arrow while there is more, and the reader's own item brought into view.
     Behaviour: resources/js/en-nav.js. Look: resources/css/english.css. $slug: the page's slug, or null on the hub. --}}
@php
    $enItems = \App\Support\EnglishMenu::bar();
    [$enHere, $enMark] = \App\Support\EnglishMenu::place($slug ?? null);
    $enNow = rtrim(url()->current(), '/').'/';
    $enCaret = '<svg class="en-nav-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6"/></svg>';
@endphp
<nav aria-label="Free printables" lang="en" class="en-nav print:hidden" data-en-nav>
    <div class="en-nav-row">
        {{-- the row was opened scrolled to the reader's own item: the same cue on the left says there is more before it --}}
        <button type="button" class="en-nav-more en-nav-back" data-en-nav-back tabindex="-1" aria-hidden="true" hidden>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M15 6l-6 6 6 6"/></svg>
        </button>
        <ul class="en-nav-items" data-en-nav-scroll>
            @foreach ($enItems as $enKey => $enItem)
                <li>
                    @if (empty($enItem['links']))
                        <a href="{{ $enItem['href'] }}" class="en-nav-item {{ $enKey === 'all' ? 'en-nav-home' : '' }}" data-en-nav-item @if ($enHere === $enKey) aria-current="page" @endif>{{ $enItem['label'] }}</a>
                    @else
                        <a href="{{ $enItem['href'] }}" class="en-nav-item en-nav-nojs" @if ($enHere === $enKey) aria-current="true" @endif>{{ $enItem['label'] }}</a>
                        <button type="button" class="en-nav-item en-nav-js" data-en-nav-item data-en-nav-trigger aria-expanded="false" aria-controls="en-nav-{{ $enKey }}" @if ($enHere === $enKey) aria-current="true" @endif>{{ $enItem['label'] }}{!! $enCaret !!}</button>
                    @endif
                </li>
            @endforeach
        </ul>
        <button type="button" class="en-nav-more" data-en-nav-more tabindex="-1" aria-hidden="true" hidden>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M9 6l6 6-6 6"/></svg>
        </button>
    </div>
    @foreach ($enItems as $enKey => $enItem)
        @continue(empty($enItem['links']))
        <div id="en-nav-{{ $enKey }}" class="en-nav-panel" data-en-nav-panel hidden>
            @if (! empty($enItem['groups']))
                {{-- D484: a panel in short named groups (Kids: by age, by kind, make your own); the names are not headings (docs/SEO.md: none before the h1) --}}
                <ul class="en-nav-groups">
                    @foreach ($enItem['groups'] as [$enHead, $enLinks])
                        <li class="{{ $enHead === null ? 'en-nav-group-first' : '' }}">
                            @if ($enHead !== null)<p class="en-nav-group-h" id="en-nav-{{ $enKey }}-{{ $loop->index }}">{{ $enHead }}</p>@endif
                            <ul class="en-nav-links" @if ($enHead !== null) aria-labelledby="en-nav-{{ $enKey }}-{{ $loop->index }}" @endif>
                                @foreach ($enLinks as [$enName, $enHref, $enSlug])
                                    <li><a href="{{ $enHref }}" @if ($enSlug !== null && $enSlug === $enMark) aria-current="{{ $enHref === $enNow ? 'page' : 'true' }}" @endif>{{ $enName }}</a></li>
                                @endforeach
                            </ul>
                        </li>
                    @endforeach
                </ul>
            @else
            <ul class="en-nav-links {{ count($enItem['links']) > 6 ? 'en-nav-links-2' : '' }}">
                @foreach ($enItem['links'] as [$enName, $enHref, $enSlug])
                    <li><a href="{{ $enHref }}" @if ($enSlug !== null && $enSlug === $enMark) aria-current="{{ $enHref === $enNow ? 'page' : 'true' }}" @endif>{{ $enName }}</a></li>
                @endforeach
            </ul>
            @endif
        </div>
    @endforeach
</nav>
