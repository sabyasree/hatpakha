{{-- D494, D504: a game's card on the hub and under a game: its drawn tile, name, one line, daily or endless, how long a
     round takes, and (filled in by the page's script from this browser's marks) the stars earned in it.
     Needs $g; $lang (bn|en) for the words on it; $inline, $eager for the tile (arcade.tile). Nothing about membership
     is drawn while the locks are off. --}}
@php
    $cardEn = ($lang ?? 'bn') === 'en';
    $cardName = $cardEn ? $g['en'] : $g['bn'];
    $cardLevels = array_values(array_filter(\App\Support\Arcade::levels($g)));
@endphp
<a href="{{ $g['url'] }}" class="hp-arc-card" data-arc-card="{{ $g['slug'] }}" data-group="{{ $g['group'] }}" data-rhythm="{{ $g['kind'] === 'versus' ? 'versus' : $g['rhythm'] }}" data-levels="{{ implode(' ', $cardLevels) }}" @if ($g['lang'] === 'en') lang="en" @endif>
    @include('arcade.tile', ['g' => $g, 'inline' => $inline ?? false, 'eager' => $eager ?? false])
    <span class="hp-arc-card-b">
        <span class="hp-arc-card-n">{{ $g['lang'] === 'en' ? $g['en'] : $cardName }}@if (\App\Support\Arcade::isNew($g)) <span class="hp-arc-new">{{ $cardEn ? 'New' : 'নতুন' }}</span>@endif</span>
        <span class="hp-arc-card-p" @if ($g['lang'] === 'en' && ! $cardEn) lang="bn" @endif>{{ $cardEn ? ($g['pitch_en'] ?: $g['pitch']) : ($g['lang'] === 'en' ? \App\Support\Arcade::hintBn($g) : $g['pitch']) }}</span>
        <span class="hp-arc-card-m"><span class="hp-arc-chip">{{ \App\Support\Arcade::chip($g, $g['lang'] === 'en' || $cardEn ? 'en' : 'bn') }}</span>@if (! $g['classic'])<span>{{ $g['lang'] === 'en' || $cardEn ? $g['minutes'].' min' : \App\Support\Bn::num((string) $g['minutes']).' মিনিট' }}</span>@endif<span class="hp-arc-stars" data-arc-stars hidden><i>★</i><i>★</i><i>★</i><span class="sr-only"></span></span> @if (\App\Support\Arcade::locked($g, auth()->user()))<span class="hp-arc-chip">{{ $cardEn ? 'Members' : 'সদস্যদের' }}</span>@endif</span>
    </span>
</a>
