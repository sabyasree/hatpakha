{{-- D487: the cross-link boxes, one partial for every page that has them (App\Support\CrossLinks builds the links and
     shows only pages that exist): under a piece, on a tool, on a game, on the English printable and children's pages.
     A few links, the door's name beside each. Never on paper (print:hidden and the rule in platform.css).
     Needs $xl: the list of boxes (empty: nothing is drawn). --}}
@foreach ($xl ?? [] as $xlBox)
    <aside class="xl xl-{{ $xlBox['key'] }} print:hidden" aria-labelledby="xl-{{ $xlBox['key'] }}-h" data-cross-links="{{ $xlBox['key'] }}" data-md-skip @if ($xlBox['lang'] === 'en') lang="en" @endif>
        <div class="xl-box">
            <h2 class="xl-h" id="xl-{{ $xlBox['key'] }}-h">{{ $xlBox['title'] }}</h2>
            <ul class="xl-list">
                @foreach ($xlBox['links'] as $xlLink)
                    <li><a href="{{ $xlLink['url'] }}" @if ($xlLink['lang']) lang="{{ $xlLink['lang'] }}" @endif @if ($xlLink['hreflang'] ?? null) hreflang="{{ $xlLink['hreflang'] }}" @endif><b>{{ $xlLink['label'] }}</b><span class="xl-door">{{ $xlLink['door'] }}</span></a></li>
                @endforeach
            </ul>
        </div>
    </aside>
@endforeach
