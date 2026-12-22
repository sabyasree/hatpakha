{{-- One picture tile of the children's section: the item's drawing, its name, one line, and a small line under it (the
     ages it suits, or a count worked out from the catalogue). Needs $it (App\Support\KidsHub::item); optional $name
     (another label), $sub (the small line), $for ('us' or 'in': a country word), $more (extra words for the filter). --}}
@php
    $kdSub = $sub ?? ($it['from'] === null ? 'For teachers and staff' : 'Ages '.$it['from'].'–'.$it['to']);
    $kdFor = ['us' => 'USA', 'in' => 'India'][$for ?? ''] ?? null;
@endphp
<li data-tl-item data-words="{{ \App\Support\KidsHub::findWords($it, ($name ?? '').' '.($more ?? '').' '.($kdFor ?? '')) }}">
    <a href="{{ $it['url'] }}" class="kd-tile">
        @include('kids.partials.art', ['art' => $it['art']])
        <span class="kd-tile-text">
            @if ($it['lang'] && empty($name))<b lang="{{ $it['lang'] }}">{{ $it['title'] }}</b>@else<b>{{ $name ?? $it['title'] }}</b>@endif
            @if (! empty($name) && $it['blurb'] === '' && stripos($name, $it['title']) === false)<span>{{ $it['title'] }}</span>@elseif ($it['blurb'] !== '')<span @if ($it['lang']) lang="{{ $it['lang'] }}" @endif>{{ $it['blurb'] }}</span>@endif
            <small>{{ $kdSub }}@if ($kdFor) · {{ $kdFor }}@endif</small>
        </span>
    </a>
</li>
