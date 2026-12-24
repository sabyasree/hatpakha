{{-- D484: "More for Christmas": the other families' pages for the same occasion (a coloring set, an activity pack, a
     bingo page), from the one map App\Support\Occasions::MAP. Only pages that exist; no row when there is none.
     Needs $mfKind ('coloring' | 'pack' | 'bingo') and $mfSlug. --}}
@php
    $mf = \App\Support\Occasions::moreFor($mfKind, $mfSlug);
@endphp
@if ($mf)
    <section class="oc print:hidden" aria-labelledby="oc-h" data-more-for="{{ $mf['key'] }}" lang="en">
        <h2 class="oc-h" id="oc-h">More for {{ $mf['name'] }}</h2>
        <ul class="pc-grid pc-grid-dense">
            @foreach ($mf['cards'] as $card)
                @include('printables.partials.card', ['card' => $card, 'pcShelf' => true, 'pcEager' => false, 'pcHref' => null])
            @endforeach
        </ul>
    </section>
@endif
