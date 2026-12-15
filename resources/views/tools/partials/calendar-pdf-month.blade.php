{{-- D388/D433 one printed month page of /bangla-calendar-pdf/ (the print template and the preview on the mat). Takes the
     page's own variables, plus $m, $g and $idx (the month's place in $months). --}}
@php use App\Support\BanglaDate; @endphp
@php $moons = $g ? collect($g['days'])->contains(fn ($d) => $moon($d)) : false; @endphp
<section class="pc-page">
    <header>
        <div class="pc-head">
            {!! $medallion() !!}
            <div class="pc-title">
                <h2 class="pc-month-name pc-hand">{{ BanglaDate::MONTHS[$m - 1] }}</h2>
                <p class="pc-sub">{{ BanglaDate::SEASONS[$m - 1] }} ঋতু @if ($g)· <b>{{ $span($g) }}</b> · {{ $N(count($g['days'])) }} দিন @endif</p>
            </div>
            <div class="pc-year"><div class="pc-y">{{ $N($year) }}</div><div class="pc-yl">বঙ্গাব্দ</div><span class="pc-where">{{ $where }}</span></div>
        </div>
        <div class="pc-head-rule">{!! $strip() !!}</div>
    </header>
    @if ($g)
        @php $events = collect($g['days'])->filter(fn ($d) => $d['events']); @endphp
        <div class="pc-grid">
            @foreach (BanglaDate::WEEKDAYS as $i => $w)<div class="pc-wd {{ $i === $hol ? 'pc-hol' : '' }}">{{ $w }}</div>@endforeach
            @php
                $weeks = $cellsOf($g);
                $lead = $g['lead'];
                $trail = 7 - count(array_filter(end($weeks)));
                $prev = $idx > 0 ? $months[$idx - 1] : null;
                $next = $months[$idx + 1] ?? null;
            @endphp
            @foreach ($weeks as $w => $week)
                @foreach ($week as $i => $d)
                    @if (! $d && $w === 0 && $i === 0 && $lead >= 2 && $prev && $prev['grid'])
                        <div class="pc-blank" style="grid-column: span {{ $lead }}">{!! $mini($prev, 'আগের মাস') !!}</div>
                    @elseif (! $d && $w === 0 && $lead >= 2 && $prev && $prev['grid'])
                    @elseif (! $d && $w === count($weeks) - 1 && $trail >= 2 && $next && $next['grid'] && $i === 7 - $trail)
                        <div class="pc-blank" style="grid-column: span {{ $trail }}">{!! $mini($next, 'পরের মাস') !!}</div>
                    @elseif (! $d && $w === count($weeks) - 1 && $trail >= 2 && $next && $next['grid'])
                    @elseif ($d)
                        <div class="pc-day {{ $i === $hol ? 'pc-hol' : '' }} {{ $d['events'] ? 'pc-fest' : '' }}">
                            <span class="pc-bn">{{ $N($d['n']) }}</span><span class="pc-en" lang="en">{{ $enDay($d) }}</span>
                            @if ($moon($d)){!! $moonSvg($moon($d)) !!}@endif
                            @if ($d['events'])<span class="pc-ev">{{ collect($d['events'])->pluck(0)->join(', ') }}</span>@endif
                        </div>
                    @else
                        <div class="pc-blank"></div>
                    @endif
                @endforeach
            @endforeach
        </div>
        @if ($events->isNotEmpty())
            <div class="pc-fests"><h3>এ মাসের পার্বণ</h3>
                <ul>@foreach ($events as $d)<li><b>{{ $N($d['n']) }} {{ BanglaDate::MONTHS[$m - 1] }}</b> <span>({{ $N($d['g']->day) }} {{ $EN[$d['g']->month - 1] }}, {{ $WD[$d['g']->dayOfWeek] }})</span> {{ collect($d['events'])->pluck(0)->join(', ') }}</li>@endforeach</ul>
            </div>
        @endif
        {!! $key($moons) !!}
    @else
        <p class="pc-none">{{ $where }}ের এই মাস এখনও প্রকাশিত পঞ্জিকার সঙ্গে মেলানো হয়নি।<br>মেলানো হলে এই পাতায় তারিখ আসবে: {{ $site }}</p>
    @endif
    {!! $foot !!}
</section>
