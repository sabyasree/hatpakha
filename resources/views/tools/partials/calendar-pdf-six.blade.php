{{-- D388/D433 one printed sheet of six months of /bangla-calendar-pdf/ (the print template and the preview on the mat). Takes
     the page's own variables, plus $half (six of $months). --}}
@php use App\Support\BanglaDate; @endphp
@php $anyMoon = collect($half)->contains(fn ($x) => $x['grid'] && collect($x['grid']['days'])->contains(fn ($d) => $moon($d))); @endphp
<section class="pc-page">
    <header class="pc-shead">
        {!! $medallion() !!}
        <h2>বাংলা ক্যালেন্ডার {{ $N($year) }}<small>বঙ্গাব্দ · {{ $gyBn }} খ্রিস্টাব্দ · {{ $where }}</small></h2>
        <span class="pc-range pc-hand">{{ BanglaDate::MONTHS[$half[0]['month'] - 1] }} – {{ BanglaDate::MONTHS[end($half)['month'] - 1] }}</span>
    </header>
    <div class="pc-head-rule">{!! $strip() !!}</div>
    <div class="pc-six">
        @foreach ($half as ['month' => $m, 'grid' => $g])
            <div class="pc-mini">
                <h3><b class="pc-hand">{{ BanglaDate::MONTHS[$m - 1] }}</b>@if ($g)<span>{{ $span($g) }}</span>@endif</h3>
                @if ($g)
                    <div class="pc-mgrid">
                        @foreach ($WD as $i => $w)<div class="pc-wd {{ $i === $hol ? 'pc-hol' : '' }}">{{ $w }}</div>@endforeach
                        @foreach ($cellsOf($g) as $week)
                            @foreach ($week as $i => $d)
                                @if ($d)
                                    <div class="pc-day {{ $i === $hol ? 'pc-hol' : '' }} {{ $d['events'] ? 'pc-fest' : '' }}"><span class="pc-bn">{{ $N($d['n']) }}</span><span class="pc-en" lang="en">{{ $enDay($d) }}</span>@if ($moon($d)){!! $moonSvg($moon($d)) !!}@endif</div>
                                @else
                                    <div class="pc-blank"></div>
                                @endif
                            @endforeach
                        @endforeach
                    </div>
                @else
                    <p class="pc-none">এখনও প্রকাশিত পঞ্জিকার সঙ্গে মেলানো হয়নি</p>
                @endif
            </div>
        @endforeach
    </div>
    <div class="pc-sfests">
        @foreach ($half as ['month' => $m, 'grid' => $g])
            @php $events = $g ? collect($g['days'])->filter(fn ($d) => $d['events']) : collect(); @endphp
            @if ($events->isNotEmpty())
                <p><b>{{ BanglaDate::MONTHS[$m - 1] }}:</b> @foreach ($events as $d){{ $N($d['n']) }} ({{ $N($d['g']->day) }} {{ $EN[$d['g']->month - 1] }}) {{ collect($d['events'])->pluck(0)->join(', ') }}@if (! $loop->last) · @endif @endforeach</p>
            @endif
        @endforeach
    </div>
    {!! $key($anyMoon) !!}
    {!! $foot !!}
</section>
