{{-- D494: a game's card on the hub and under a game: tile, name, one line, how long a round takes, daily or endless.
     Needs $g; $lang (bn|en) for the words on it. Nothing about membership is drawn while the locks are off. --}}
@php
    $cardEn = ($lang ?? 'bn') === 'en';
    $cardName = $cardEn ? $g['en'] : $g['bn'];
    $cardLevels = array_values(array_filter(\App\Support\Arcade::levels($g)));
@endphp
<a href="{{ $g['url'] }}" class="hp-arc-card" data-arc-card="{{ $g['slug'] }}" data-group="{{ $g['group'] }}" data-rhythm="{{ $g['kind'] === 'versus' ? 'versus' : $g['rhythm'] }}" data-levels="{{ implode(' ', $cardLevels) }}" @if ($g['lang'] === 'en') lang="en" @endif>
    @include('arcade.tile', ['g' => $g])
    <span class="hp-arc-card-b">
        <span class="hp-arc-card-n">{{ $g['lang'] === 'en' ? $g['en'] : $cardName }}@if (\App\Support\Arcade::isNew($g)) <span class="hp-arc-new">{{ $cardEn ? 'New' : 'নতুন' }}</span>@endif</span>
        <span class="hp-arc-card-p">{{ $g['lang'] === 'en' || $cardEn ? ($g['pitch_en'] ?: $g['pitch']) : $g['pitch'] }}</span>
        <span class="hp-arc-card-m"><span class="hp-arc-chip">{{ \App\Support\Arcade::chip($g, $g['lang'] === 'en' || $cardEn ? 'en' : 'bn') }}</span>@if (! $g['classic'])<span>{{ $g['lang'] === 'en' || $cardEn ? $g['minutes'].' min' : \App\Support\Bn::num((string) $g['minutes']).' মিনিট' }}</span>@endif @if (\App\Support\Arcade::locked($g, auth()->user()))<span class="hp-arc-chip">{{ $cardEn ? 'Members' : 'সদস্যদের' }}</span>@endif</span>
    </span>
</a>
