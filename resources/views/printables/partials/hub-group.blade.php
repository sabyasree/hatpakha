{{-- D433: one group of the English hub (/free-printables/): its tools, each with a drawing of what it makes. A group of ten
     tools or more is a tight list (the name beside a small drawing; what each makes is in the filter's words and on its
     own page). The Kids group also
     leads into the children's section: a link to /kids/, its hubs as chips and the main page of each family ($kidsMore,
     App\Support\EnglishMenu::kidsOnHub()). Needs $g, $tools, $order, $id, $P. --}}
@php
    $hgKids = $g === 'Kids' ? ($kidsMore ?? null) : null;
    $hgTight = count($tools) + count($hgKids['tiles'] ?? []) >= 10;
@endphp
<section class="tl-group" id="{{ $id($g) }}" aria-labelledby="{{ $id($g) }}-h" data-tl-group>
    <h2 class="tl-group-h" id="{{ $id($g) }}-h">{{ $g }} @isset($order[$g])<small>{{ $order[$g] }}</small>@endisset</h2>
    @if ($hgKids['home'] ?? null)
        <p class="en-kids-lead" data-tl-item data-words="everything for kids children preschool kindergarten nursery lkg ukg worksheets age skill activity daycare"><a href="{{ $hgKids['home'] }}"><b>Everything for kids:</b> by age, skill and activity&nbsp;<span aria-hidden="true">→</span></a></p>
    @endif
    @if ($hgKids['hubs'] ?? null)
        <ul class="tl-chiplinks tl-chips tl-chips-row" aria-label="Kids printables by age and grade">
            @foreach ($hgKids['hubs'] as [$hubName, $hubUrl])
                <li data-tl-item data-words="{{ strtolower($hubName) }} kids worksheets"><a href="{{ $hubUrl }}">{{ $hubName }}</a></li>
            @endforeach
        </ul>
    @endif
    <ul class="tl-tiles {{ $hgTight ? 'tl-tiles-tight' : '' }}">
        @foreach ($tools as $s => $t)
            <li data-tl-item data-words="{{ strtolower($t['name'].' '.$t['short'].' '.$t['what'].' '.$g) }}"><a href="{{ $P::link($s) }}" class="tl-tile"><x-tool.picture :slug="$s" /><span><b>{{ $t['name'] }}</b>@if (! $hgTight)<span>{{ $t['what'] }}</span>@endif</span></a></li>
        @endforeach
        @foreach ($hgKids['tiles'] ?? [] as $it)
            {{-- the drawing is the builder's own static markup (KidsHub::item 'art'), never a reader's text --}}
            <li data-tl-item data-words="{{ \App\Support\KidsHub::findWords($it, 'kids') }}"><a href="{{ $it['url'] }}" class="tl-tile">@if (! empty($it['art']['svg']))<span class="tl-pic en-art" aria-hidden="true">{!! $it['art']['svg'] !!}</span>@elseif (! empty($it['art']['img']))<span class="tl-pic en-art" aria-hidden="true"><img src="{{ $it['art']['img'] }}" alt="" width="44" height="33" loading="lazy" decoding="async"></span>@else<x-tool.picture :kind="$it['art']['kind'] ?? 'paper'" />@endif<span><b>{{ $it['title'] }}</b></span></a></li>
        @endforeach
    </ul>
    @if ($g === 'Calendars')
        <ul class="tl-chiplinks tl-chips" aria-label="Calendars by year">
            @foreach ($P::YEARS as $y)
                <li><a href="{{ $P::url('printable-calendar-'.$y) }}">{{ $y }} calendar</a></li>
                <li><a href="{{ $P::url('federal-holidays-'.$y) }}">{{ $y }} federal holidays</a></li>
            @endforeach
        </ul>
    @endif
</section>
