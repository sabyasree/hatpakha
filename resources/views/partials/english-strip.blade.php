{{-- The small English menu under the header of an English page that has no menu of its own (the English section and its
     pieces, Gitanjali, Learn Bengali in English, "Your name in Bengali", a Bengali tool's English page): drawn by the layout
     (2026-12-22). The same build, look and behaviour as the printables' bar (printables/partials/bar, resources/css/english.css,
     resources/js/en-nav.js); "Bengali tools" opens the list of the tools that have an English page. --}}
@php
    $enItems = \App\Support\EnglishMenu::magazine();
    $enHere = collect($enItems)->search(fn ($item) => $item['on'] !== [] && request()->is(...$item['on']));
    $enNow = rtrim(url()->current(), '/').'/';
    $enCaret = '<svg class="en-nav-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6"/></svg>';
@endphp
<nav aria-label="Hatpakha in English" lang="en" class="en-nav en-mag print:hidden" data-en-nav>
    <div class="en-nav-row">
        {{-- the row was opened scrolled to the reader's own item: the same cue on the left says there is more before it --}}
        <button type="button" class="en-nav-more en-nav-back" data-en-nav-back tabindex="-1" aria-hidden="true" hidden>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M15 6l-6 6 6 6"/></svg>
        </button>
        <ul class="en-nav-items" data-en-nav-scroll>
            @foreach ($enItems as $enKey => $enItem)
                <li>
                    @if (empty($enItem['links']))
                        <a href="{{ $enItem['href'] }}" class="en-nav-item" data-en-nav-item @if ($enHere === $enKey) aria-current="{{ $enItem['href'] === $enNow ? 'page' : 'true' }}" @endif>{{ $enItem['label'] }}</a>
                    @else
                        <a href="{{ $enItem['href'] }}" class="en-nav-item en-nav-nojs" @if ($enHere === $enKey) aria-current="true" @endif>{{ $enItem['label'] }}</a>
                        <button type="button" class="en-nav-item en-nav-js" data-en-nav-item data-en-nav-trigger aria-expanded="false" aria-controls="en-mag-{{ $enKey }}" @if ($enHere === $enKey) aria-current="true" @endif>{{ $enItem['label'] }}{!! $enCaret !!}</button>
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
        <div id="en-mag-{{ $enKey }}" class="en-nav-panel" data-en-nav-panel hidden>
            <ul class="en-nav-links {{ count($enItem['links']) > 6 ? 'en-nav-links-2' : '' }}">
                @foreach ($enItem['links'] as [$enName, $enHref, $enSlug])
                    <li><a href="{{ $enHref }}" @if ($enHref === $enNow) aria-current="page" @endif>{{ $enName }}</a></li>
                @endforeach
            </ul>
        </div>
    @endforeach
</nav>
