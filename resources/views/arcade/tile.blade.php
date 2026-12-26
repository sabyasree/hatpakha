{{-- D494, D504: a game's tile: its own small drawing (scripts/arcade-tiles.mjs → public/images/arcade/tiles/{slug}.svg)
     on the shelf's ground colour. The drawing is 180 x 120 with the picture in the middle square, so a square tile
     crops the sides. It is fetched only when the tile comes near the screen (the small script below, once a page; D506: until then the
     tile is written as its name only);
     $inline puts the drawing into the page itself (the first screen of the games home), $eager fetches it at once,
     $ref points at a drawing an $inline tile of the same game has put into this page.
     A game that has no drawing yet keeps the older tile: its letters on its colour. Needs $g (a registry entry). --}}
@php
    $arcTiles = app()->bound('arcade.tiles') ? app('arcade.tiles') : tap(require resource_path('arcade/tiles.php'), fn ($t) => app()->instance('arcade.tiles', $t));
    $arcGround = $arcTiles['ground'][$g['slug']] ?? null;
    $arcArt_html = '';
    if ($arcGround && ! empty($inline)) {
        // the file is ours (written by the script, checked by ArcadeTilesTest): its one group, under a name of its own in this page (a second tile of the same game on the page points at it: $ref)
        $arcArt_html = preg_replace('/^<svg[^>]*>|<\/svg>\s*$/', '', str_replace('<g id="t"', '<g id="t-'.$g['slug'].'"', (string) @file_get_contents(public_path('images/arcade/tiles/'.$g['slug'].'.svg'))));
    }
@endphp
@if ($arcGround && ! empty($ref))
{{-- the drawing already stands in this page (an $inline tile of the same game): point at it, fetch nothing --}}
<span class="hp-arc-tile is-art" style="background:{{ $arcGround }}" aria-hidden="true"><svg class="hp-arc-art" viewBox="0 0 180 120" preserveAspectRatio="xMidYMid slice" focusable="false"><use href="#t-{{ $g['slug'] }}"/></svg></span>
@elseif ($arcGround)
@if ($arcArt_html !== '' || ! empty($eager))
<span class="hp-arc-tile is-art" style="background:{{ $arcGround }}" aria-hidden="true"><svg class="hp-arc-art" viewBox="0 0 180 120" preserveAspectRatio="xMidYMid slice" focusable="false">@if ($arcArt_html !== ''){!! $arcArt_html !!}@else<use href="/images/arcade/tiles/{{ $g['slug'] }}.svg?v={{ $arcTiles['v'] }}#t"/>@endif</svg></span>
@else
{{-- D506: a tile below the first screen is written as its name only (a page with a hundred games stays small); the
     script below draws it from its file when it nears the screen. Each drawing is defined once, in its own file. --}}
<span class="hp-arc-tile is-art" style="background:{{ $arcGround }}" data-art="{{ $g['slug'] }}" aria-hidden="true"></span>
@endif
@once
    @push('head')
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        /* the tiles' drawings come when a tile nears the screen */
        (function () {
            var NS = 'http://www.w3.org/2000/svg', v = @json($arcTiles['v']);
            var set = function (t) {
                if (!t.hasAttribute('data-art')) return;
                var s = document.createElementNS(NS, 'svg'), u = document.createElementNS(NS, 'use');
                s.setAttribute('class', 'hp-arc-art'); s.setAttribute('viewBox', '0 0 180 120'); s.setAttribute('preserveAspectRatio', 'xMidYMid slice'); s.setAttribute('focusable', 'false');
                u.setAttribute('href', '/images/arcade/tiles/' + t.getAttribute('data-art') + '.svg?v=' + v + '#t');
                t.removeAttribute('data-art'); s.appendChild(u); t.appendChild(s);
            };
            var go = function () {
                var all = [].slice.call(document.querySelectorAll('[data-art]'));
                if (!('IntersectionObserver' in window)) return all.forEach(set);
                var io = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { io.unobserve(e.target); set(e.target); } }); }, { rootMargin: '160px 200px' });
                all.forEach(function (t) { io.observe(t); });
            };
            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', go); else go();
        })();
        </script>
    @endpush
@endonce
@else
<span class="hp-arc-tile" style="background:{{ \App\Support\Arcade::COLOURS[$g['colour']][0] }};color:{{ \App\Support\Arcade::COLOURS[$g['colour']][1] }}" aria-hidden="true">
    <svg viewBox="0 0 40 40" class="hp-arc-tile-fan" focusable="false"><path d="M40 40V12A28 28 0 0 0 12 40Z" fill="currentColor" opacity=".16"/><path d="M40 40 40 12M40 40 29.3 14.1M40 40 20.2 20.2M40 40 14.1 29.3M40 40 12 40" stroke="currentColor" stroke-width="1" opacity=".3"/></svg>
    <span class="hp-arc-tile-t" @if (preg_match('/^[\x20-\x7E]+$/', $g['tile'])) lang="en" @endif>{{ $g['tile'] }}</span>
</span>
@endif
