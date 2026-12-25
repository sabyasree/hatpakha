{{-- D494: a game's drawn tile: its own colour pair from the logo palette, its letters, a fan in the corner. No image to download.
     Needs $g (a registry entry). --}}
<span class="hp-arc-tile" style="background:{{ \App\Support\Arcade::COLOURS[$g['colour']][0] }};color:{{ \App\Support\Arcade::COLOURS[$g['colour']][1] }}" aria-hidden="true">
    <svg viewBox="0 0 40 40" class="hp-arc-tile-fan" focusable="false"><path d="M40 40V12A28 28 0 0 0 12 40Z" fill="currentColor" opacity=".16"/><path d="M40 40 40 12M40 40 29.3 14.1M40 40 20.2 20.2M40 40 14.1 29.3M40 40 12 40" stroke="currentColor" stroke-width="1" opacity=".3"/></svg>
    <span class="hp-arc-tile-t" @if (preg_match('/^[\x20-\x7E]+$/', $g['tile'])) lang="en" @endif>{{ $g['tile'] }}</span>
</span>
