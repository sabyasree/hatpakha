{{-- D433: one group of the English hub (/free-printables/): its tools, each with a drawing of what it makes. Needs $g, $tools, $order, $id, $P. --}}
<section class="tl-group" id="{{ $id($g) }}" aria-labelledby="{{ $id($g) }}-h" data-tl-group>
    <h2 class="tl-group-h" id="{{ $id($g) }}-h">{{ $g }} @isset($order[$g])<small>{{ $order[$g] }}</small>@endisset</h2>
    <ul class="tl-tiles">
        @foreach ($tools as $s => $t)
            <li data-tl-item data-words="{{ strtolower($t['name'].' '.$t['short'].' '.$t['what'].' '.$g) }}"><a href="{{ $P::link($s) }}" class="tl-tile"><x-tool.picture :slug="$s" /><span><b>{{ $t['name'] }}</b><span>{{ $t['what'] }}</span></span></a></li>
        @endforeach
    </ul>
    @if ($g === 'Calendars')
        <ul class="tl-chiplinks" aria-label="Calendars by year">
            @foreach ($P::YEARS as $y)
                <li><a href="{{ $P::url('printable-calendar-'.$y) }}">{{ $y }} calendar</a></li>
                <li><a href="{{ $P::url('federal-holidays-'.$y) }}">{{ $y }} federal holidays</a></li>
            @endforeach
        </ul>
    @endif
</section>
