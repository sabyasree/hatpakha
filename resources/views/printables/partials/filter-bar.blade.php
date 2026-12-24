{{-- D484: the list pages' find box and filter chips (behaviour: resources/js/tools/list-filter.js; look:
     resources/css/tools/cards.css). On a phone: one row, the box and a "Filter" button that opens the chips as a sheet;
     from 700px the chips are in the page. The chips are buttons with aria-pressed; the count is a role="status" line.
     Hidden without JavaScript (the page is then the plain list). The page's article needs data-tl-hub.
     Needs $lfId; optional $lfLabel, $lfPlaceholder, $lfFacets ([key => [heading, [value => label | [label, small]], link?]]),
     $lfTotal (the count line as the page arrives), $lfClear, $lfSticky (a phone keeps the row at the top while the list scrolls). --}}
@php
    $lfFacets = array_filter($lfFacets ?? [], fn ($f) => ! empty($f[1]));
    $lfBn = ($lfLang ?? 'en') === 'bn';
@endphp
<div class="lf {{ ($lfSticky ?? false) ? 'lf-sticky' : '' }}" data-lf>
    <div class="lf-row">
        @if ($lfFind ?? true)
            <div class="tl-search tl-search-big lf-find">
                <label for="{{ $lfId }}" class="tl-sr">{{ $lfLabel ?? 'Find a printable' }}</label>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                <input id="{{ $lfId }}" type="search" class="tl-input" placeholder="{{ $lfPlaceholder ?? 'Find a printable' }}" autocomplete="off" enterkeyhint="search" data-tl-filter aria-describedby="{{ $lfId }}-n">
            </div>
        @endif
        @if ($lfFacets)
            <button type="button" class="lf-open" data-lf-open aria-expanded="false" aria-controls="{{ $lfId }}-panel">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4"/></svg>
                <span>{{ $lfBn ? 'বাছুন' : 'Filter' }}</span><span class="lf-on" data-lf-on hidden></span>
            </button>
        @endif
    </div>
    @if ($lfFacets)
        <div class="lf-panel" id="{{ $lfId }}-panel" data-lf-panel>
            <div class="lf-panel-head">
                <p>{{ $lfBn ? 'বাছুন' : 'Filter' }}</p>
                <button type="button" class="lf-x" data-lf-close aria-label="{{ $lfBn ? 'বন্ধ করুন' : 'Close the filters' }}">✕</button>
            </div>
            @foreach ($lfFacets as $lfKey => $lfFacet)
                <div class="lf-facet" role="group" aria-labelledby="{{ $lfId }}-{{ $lfKey }}">
                    <p class="lf-facet-h" id="{{ $lfId }}-{{ $lfKey }}">{{ $lfFacet[0] }}</p>
                    <div class="lf-chips">
                        @foreach ($lfFacet[1] as $lfV => $lfName)
                            <button type="button" class="lf-chip" data-lf-chip data-lf-facet="{{ $lfKey }}" data-lf-v="{{ $lfV }}" aria-pressed="false">@if (is_array($lfName)){{ $lfName[0] }} <small>{{ $lfName[1] }}</small>@else{{ $lfName }}@endif</button>
                        @endforeach
                    </div>
                </div>
            @endforeach
            <button type="button" class="lf-done" data-lf-close>{{ $lfBn ? 'দেখুন' : 'Show' }} <span data-lf-count></span></button>
        </div>
    @endif
    <p class="lf-status"><span id="{{ $lfId }}-n" role="status" data-tl-filter-note>{{ $lfTotal ?? '' }}</span> <button type="button" class="lf-clear" data-lf-clear hidden>{{ $lfBn ? 'সব দেখান' : 'Clear all' }}</button></p>
</div>
