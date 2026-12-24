{{-- D393/D433 Printable calendar with US holidays, in the tool pages' look ("quiet bench, loud paper"). The year's
     holidays come from App\Support\UsHolidays (the rules of 5 U.S.C. 6103) in the page's JSON; the page script
     (resources/js/tools/us-calendar-page.js, look in resources/css/tools/us-calendar.css) draws the printed pages in mm,
     in the site's fonts: the year on one page and/or a landscape page per month with room to write. The preview on the mat
     is the same drawing, scaled. The holiday table below the tool carries the dates for search and for readers without
     JavaScript. --}}
@php
    $h1 = $year.' Printable Calendar';
    $yearUrl = \App\Support\Printables::url('printable-calendar-'.$year);
    $th = 'border-b border-navy py-2 pr-3 text-left align-bottom text-sm font-bold text-ink2';
    $td = 'border-b border-rule py-3 pr-3 align-top';
    $fedCount = count($federal);
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="tl-page" data-tool="us-calendar" lang="en">
        <x-side-ad :wide="true" />
        @include('printables.partials.head', ['h1' => $h1, 'h1More' => 'with US Holidays',
            'lead' => 'Print '.$year.' on one page, or a page for every month with room to write. Federal holidays are marked, with the day off when one falls on a weekend.',
            'facts' => [['1 or 12', 'pages: the year or each month'], [(string) $fedCount, 'federal holidays marked'], ['Free', 'Letter or A4, no sign-up needed']]])

        <x-tool.bench>
            <x-slot:desk>
                <x-tool.mat label="Preview of your calendar">
                    {{-- the pages are drawn by the script; the space is kept first (no layout shift). On a wide screen the
                         count sits beside the page (a portrait page leaves room), not under it, so Print stays in view. --}}
                    <div class="uc-desk">
                        <div class="uc-stack" data-uc-stack style="aspect-ratio: 192 / 254; --uc-ar: .756">
                            <div class="tl-behind tl-paper uc-sheet" data-uc-behind aria-hidden="true" hidden></div>
                            <div class="tl-front tl-paper uc-sheet" data-uc-front></div>
                        </div>
                        <div class="uc-aside">
                            <div class="tl-sheet" data-uc-mini aria-hidden="true"></div>
                            <p class="tl-count" data-uc-count aria-live="polite">1 page: all of {{ $year }}</p>
                            <p class="tl-count-sub" data-uc-count-sub>US Letter, portrait. Federal holidays are filled in red; a red ring marks the day off when a holiday falls on a weekend.</p>
                        </div>
                    </div>
                </x-tool.mat>
                <x-tool.print-bar>
                    <x-slot:mini><b>{{ $year }}</b><span data-uc-mini-sub>1 page, Letter</span></x-slot:mini>
                    <x-tool.print-button data-uc-print><span data-uc-print-label>Print the {{ $year }} calendar</span></x-tool.print-button>
                    <x-slot:note>To keep a PDF, choose “Save as PDF” as the printer. Set the scale to 100% and turn off headers and footers.</x-slot:note>
                </x-tool.print-bar>
            </x-slot:desk>

            <noscript><p class="font-bold text-red">The pages are drawn in your browser: please turn on JavaScript to print them. The holidays are listed below.</p></noscript>

            <x-tool.section n="1" title="What to print">
                <x-tool.picker name="uc-layout" label="Pages" class="uc-picks3">
                    @foreach (['year' => 'Year on one page', 'months' => '12 months', 'both' => 'Both'] as $k => $l)
                        <x-tool.pick :value="$k" :label="$l" :checked="$k === 'year'" data-uc-layout><div class="uc-thumb" data-uc-thumb="{{ $k }}"></div></x-tool.pick>
                    @endforeach
                </x-tool.picker>
                <nav class="tl-f" aria-labelledby="uc-years-l">
                    <span class="tl-label" id="uc-years-l">Year</span>
                    <ul class="uc-years">
                        @foreach (\App\Support\Printables::YEARS as $y)
                            <li>@if ($y === $year)<span aria-current="page">{{ $y }}</span>@else<a href="{{ \App\Support\Printables::url('printable-calendar-'.$y) }}" aria-label="{{ $y }} printable calendar">{{ $y }}</a>@endif</li>
                        @endforeach
                    </ul>
                </nav>
            </x-tool.section>

            <x-tool.section n="2" title="Weeks and holidays">
                <x-tool.segmented name="uc-week" label="Week starts on" :options="['0' => 'Sunday', '1' => 'Monday']" value="0" />
                <x-tool.segmented name="uc-marks" label="Mark these days" :options="['federal' => 'Federal', 'all' => '+ Popular', 'none' => 'Blank']" value="federal"
                    hint="Federal: the {{ $fedCount }} days off. + Popular adds days such as Easter, Mother's Day and Halloween. Blank marks nothing." />
            </x-tool.section>

            <x-tool.section n="3" title="Paper">
                <x-tool.segmented name="uc-paper" label="Paper size" :options="['letter' => 'US Letter', 'a4' => 'A4']" value="letter" />
                <x-tool.switch id="uc-ink" label="Ink saver" hint="No colored fills: holidays are circled in outline, for a black-and-white printer." data-uc-ink />
            </x-tool.section>
        </x-tool.bench>

        @include('printables.partials.guide', ['shareUrl' => $yearUrl, 'h1' => $year.' Printable Calendar with US Holidays'])

        <h2 class="tl-h2" id="holidays">US federal holidays {{ $year }}</h2>
        <div class="max-w-[46rem] overflow-x-auto">
            <table class="w-full border-collapse text-left">
                <caption class="sr-only">US federal holidays {{ $year }}, with the day off when a holiday falls on a weekend</caption>
                <thead><tr><th scope="col" class="{{ $th }}">Holiday</th><th scope="col" class="{{ $th }}">Date</th><th scope="col" class="{{ $th }}">Day off (observed)</th></tr></thead>
                <tbody>
                    @foreach ($federal as $h)
                        <tr>
                            <th scope="row" class="{{ $td }} font-bold">{{ $h['name'] }}</th>
                            <td class="{{ $td }} tabular-nums">{{ $h['date']->format('l, F j') }}</td>
                            <td class="{{ $td }} tabular-nums">@if ($h['observed']->eq($h['date']))<span class="text-ink2">Same day</span>@else<b class="text-red-dark">{{ $h['observed']->format('l, F j, Y') }}</b>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-3"><a href="{{ \App\Support\Printables::url('federal-holidays-'.$year) }}" class="tl-next">All {{ $year }} holidays, with Easter, Mother's Day and more →</a></p>

        {{-- D452: a page for each month, for people who want one month only --}}
        <h2 class="tl-h2" id="months">{{ $year }} calendar, month by month</h2>
        <ul class="flex max-w-[46rem] flex-wrap gap-x-5 gap-y-2" data-month-list>
            @for ($m = 1; $m <= 12; $m++)
                <li><a href="{{ \App\Support\Printables::url(\App\Support\Printables::monthSlug($year, $m)) }}" class="underline decoration-rule underline-offset-4 hover:text-red-dark">{{ \Carbon\CarbonImmutable::create($year, $m, 1)->format('F') }}</a></li>
            @endfor
        </ul>

        @include('printables.partials.faq')

        <script type="application/json" data-uc-data>{!! json_encode(['year' => $year, 'days' => $days], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) !!}</script>
    </article>
</x-layouts.app>
