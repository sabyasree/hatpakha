{{-- D484: what a list page says when the find box and the chips leave nothing: the words that were tried, a way to
     clear them, a few of the page's main cards (repeats: not counted) and the site's own search with the words filled in
     (resources/js/tools/list-filter.js fills both). Needs $feCards (cards) and $feSearch (the search address up to "q="). --}}
<div class="lf-empty" data-tl-filter-empty hidden>
    <p class="lf-empty-p">No printable matches<span hidden> “<span data-lf-q></span>”</span>. <button type="button" class="lf-clear" data-lf-clear>Clear filters</button></p>
    @if (! empty($feCards))
        <ul class="pc-grid pc-grid-dense" aria-label="Popular printables">
            @foreach ($feCards as $card)
                @include('printables.partials.card', ['card' => $card, 'pcShelf' => true, 'pcEager' => false, 'pcHref' => null])
            @endforeach
        </ul>
    @endif
    <p class="lf-empty-p lf-empty-more">Or <a href="{{ $feSearch }}" data-lf-search="{{ $feSearch }}">search all of Hatpakha for these words →</a></p>
</div>
