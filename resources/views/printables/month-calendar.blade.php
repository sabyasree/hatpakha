{{-- D452 One month to a page (/january-2027-calendar/): the printable calendar's month page, drawn and printed by the same
     script as the year calendar (resources/js/tools/us-calendar-page.js, told the month in the page's JSON). The month's
     holidays and the checked Bengali festival days (App\Support\Printables::festivalDays) are listed below the tool for
     search and for readers without JavaScript; the questions are worked out in PrintablesController::monthFacts. --}}
@php
    $P = \App\Support\Printables::class;
    $th = 'border-b border-navy py-2 pr-3 text-left align-bottom text-sm font-bold text-ink2';
    $td = 'border-b border-rule py-3 pr-3 align-top';
    $monthName = $first->format('F');
    $fedCount = count($federal);
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="tl-page" data-tool="us-calendar" data-uc-month="{{ $month }}" lang="en">
        <x-side-ad :wide="true" />
        @include('printables.partials.head', ['h1' => $name.' Calendar', 'h1More' => 'Printable, with Holidays',
            'lead' => 'Print '.$name.' on one page with room to write in every day. '.($fedCount ? 'The federal holiday'.($fedCount > 1 ? 's are' : ' is').' marked' : 'Holidays are marked').($festivals ? ', and so are the Bengali festival days.' : '.')])

        <x-tool.bench>
            <x-slot:desk>
                <x-tool.mat label="Preview of your calendar">
                    <div class="uc-desk">
                        <div class="uc-stack is-land" data-uc-stack style="aspect-ratio: 254 / 192; --uc-ar: 1.3229">
                            <div class="tl-behind tl-paper uc-sheet" data-uc-behind aria-hidden="true" hidden></div>
                            <div class="tl-front tl-paper uc-sheet" data-uc-front></div>
                        </div>
                        <div class="uc-aside">
                            <div class="tl-sheet" data-uc-mini aria-hidden="true"></div>
                            <p class="tl-count" data-uc-count aria-live="polite">1 page: {{ $name }}</p>
                            <p class="tl-count-sub" data-uc-count-sub>US Letter, printed sideways, with room to write in every day.</p>
                        </div>
                    </div>
                </x-tool.mat>
                <x-tool.print-bar>
                    <x-slot:mini><b>{{ $name }}</b><span data-uc-mini-sub>1 page, Letter</span></x-slot:mini>
                    <x-tool.print-button data-uc-print><span data-uc-print-label>Print {{ $name }}</span></x-tool.print-button>
                    <x-slot:note>To keep a PDF, choose “Save as PDF” as the printer. Set the scale to 100% and turn off headers and footers.</x-slot:note>
                </x-tool.print-bar>
            </x-slot:desk>

            <noscript><p class="font-bold text-red">The page is drawn in your browser: please turn on JavaScript to print it. The month's days are listed below.</p></noscript>

            <x-tool.section n="1" title="Weeks and holidays">
                <x-tool.segmented name="uc-week" label="Week starts on" :options="['0' => 'Sunday', '1' => 'Monday']" value="0" />
                <x-tool.segmented name="uc-marks" label="Mark these days" :options="['federal' => 'Holidays', 'all' => '+ Popular', 'none' => 'Blank']" value="federal"
                    hint="Holidays: federal days off{{ $festivals ? ' and Bengali festival days' : '' }}. + Popular adds days such as Easter, Mother's Day and Halloween. Blank marks nothing." />
            </x-tool.section>

            <x-tool.section n="2" title="Paper">
                <x-tool.segmented name="uc-paper" label="Paper size" :options="['letter' => 'US Letter', 'a4' => 'A4']" value="letter" />
                <x-tool.switch id="uc-ink" label="Ink saver" hint="No coloured fills: holidays are circled in outline, for a black-and-white printer." data-uc-ink />
            </x-tool.section>

            <x-tool.section n="3" title="Another month">
                <nav class="tl-f" aria-label="Other months" data-month-nav>
                    <p class="flex flex-wrap gap-x-5 gap-y-2">
                        @if ($prev)<a href="{{ $P::url($prev[2]) }}" class="tl-next" rel="prev">← {{ \Carbon\CarbonImmutable::create($prev[0], $prev[1], 1)->format('F Y') }}</a>@endif
                        @if ($next)<a href="{{ $P::url($next[2]) }}" class="tl-next" rel="next">{{ \Carbon\CarbonImmutable::create($next[0], $next[1], 1)->format('F Y') }} →</a>@endif
                    </p>
                    <p class="mt-2"><a href="{{ $P::url('printable-calendar-'.$year) }}" class="tl-next">All of {{ $year }} on one page →</a></p>
                </nav>
            </x-tool.section>
        </x-tool.bench>

        <x-tool.ad spot="english" />

        <h2 class="tl-h2" id="days">Holidays and festival days in {{ $name }}</h2>
        @if ($federal || $other || $festivals)
            <div class="max-w-[46rem] overflow-x-auto">
                <table class="w-full border-collapse text-left" data-month-days>
                    <caption class="sr-only">Holidays and festival days in {{ $name }}</caption>
                    <thead><tr><th scope="col" class="{{ $th }}">Day</th><th scope="col" class="{{ $th }}">Date</th><th scope="col" class="{{ $th }}">What it is</th></tr></thead>
                    <tbody>
                        @foreach ($federal as $h)
                            <tr>
                                <th scope="row" class="{{ $td }} font-bold">{{ $h['name'] }}</th>
                                <td class="{{ $td }} tabular-nums">{{ $h['date']->format('l, F j') }}</td>
                                <td class="{{ $td }}">Federal holiday @if (! $h['observed']->eq($h['date']))<b class="text-red-dark">(day off: {{ $h['observed']->format('l, F j, Y') }})</b>@endif</td>
                            </tr>
                        @endforeach
                        @foreach ($festivals as [$day, $festival, $festivalUrl])
                            <tr>
                                <th scope="row" class="{{ $td }} font-bold"><a href="{{ $festivalUrl }}" class="underline decoration-rule underline-offset-4 hover:text-red-dark">{{ $festival }}</a></th>
                                <td class="{{ $td }} tabular-nums">{{ $day->format('l, F j') }}</td>
                                <td class="{{ $td }}">Bengali festival (the day in Kolkata)</td>
                            </tr>
                        @endforeach
                        @foreach ($other as $h)
                            <tr>
                                <th scope="row" class="{{ $td }} font-bold">{{ $h['name'] }}</th>
                                <td class="{{ $td }} tabular-nums">{{ $h['date']->format('l, F j') }}</td>
                                <td class="{{ $td }} text-ink2">Popular day, offices open</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="max-w-[46rem]">There is no federal holiday in {{ $name }}.</p>
        @endif
        @if ($festivals)
            <p class="tl-hint mt-3 max-w-[46rem]">Bengali festival days are the days in Kolkata, India, from our checked festival pages. In the USA the puja time can begin on the evening before: open the festival's page for the time in your zone.</p>
        @endif
        <p class="mt-3"><a href="{{ $P::url('federal-holidays-'.$year) }}" class="tl-next">All {{ $year }} federal holidays →</a></p>

        <h2 class="tl-h2" id="months">{{ $year }} calendar, month by month</h2>
        <ul class="flex max-w-[46rem] flex-wrap gap-x-5 gap-y-2" data-month-list>
            @for ($m = 1; $m <= 12; $m++)
                <li>@if ($m === $month)<b aria-current="page">{{ $monthName }}</b>@else<a href="{{ $P::url($P::monthSlug($year, $m)) }}" class="underline decoration-rule underline-offset-4 hover:text-red-dark">{{ \Carbon\CarbonImmutable::create($year, $m, 1)->format('F') }}</a>@endif</li>
            @endfor
        </ul>

        @include('printables.partials.faq')

        <script type="application/json" data-uc-data>{!! json_encode(['year' => $year, 'month' => $month, 'days' => $days], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) !!}</script>
    </article>
</x-layouts.app>
