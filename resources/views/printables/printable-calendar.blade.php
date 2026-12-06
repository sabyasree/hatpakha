{{-- D393: printable calendar with US holidays. The year is drawn here (Sunday start, federal holidays and observed days),
     so it shows and prints without JavaScript and search sees the dates. With JavaScript (resources/js/tools/us-calendar-page.js)
     the reader picks the week start, which days to mark, the layout and the paper, and "Print" prints only the designed
     sheets: the year on one page (portrait), and/or one landscape page per month with room to write. Holidays come from
     App\Support\UsHolidays (worked out from the rules in 5 U.S.C. 6103). --}}
@php
    use Carbon\CarbonImmutable;
    $months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    $btn = 'flex min-h-11 items-center justify-center rounded-full border-2 border-navy px-4 font-extrabold hover:bg-paper aria-pressed:bg-navy aria-pressed:text-white';
    $federalDays = collect($days)->map(fn ($list) => collect($list)->filter(fn ($d) => $d[1] !== 'other')->values()->all())->filter()->all();
    $h1 = $year.' Printable Calendar with US Holidays';
    $yearUrl = \App\Support\Printables::url('printable-calendar-'.$year);
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <style>
        .uc-m { break-inside: avoid; }
        .uc-g { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); text-align: center; }
        .uc-g > span { padding: .15rem 0; font-variant-numeric: tabular-nums; }
        .uc-g .uc-wd { font-size: .75rem; font-weight: 800; color: var(--color-ink2); }
        .uc-g .uc-fed { background: var(--color-red); color: #fff; border-radius: 9999px; font-weight: 800; }
        .uc-g .uc-obs { outline: 2px solid var(--color-red); outline-offset: -2px; border-radius: 9999px; font-weight: 800; }
        .uc-g .uc-fed, .uc-g .uc-obs { justify-self: center; box-sizing: border-box; min-width: 1.9em; padding-inline: .15em; }
        .uc-g .uc-oth { text-decoration: underline; text-decoration-color: var(--color-sky-deep); text-decoration-thickness: 2px; text-underline-offset: 3px; }
        @media screen { [data-print-copy].ucp { display: none !important; } }
    </style>
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" data-tool="us-calendar" lang="en">
        <x-side-ad :wide="true" />
        @include('printables.partials.head', ['h1' => $h1, 'lead' => 'Print the whole '.$year.' calendar on one page, or a page for every month with room to write. US federal holidays are marked, with the day off when a holiday falls on a weekend. Free, no sign-up.'])

        <div class="mt-5 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] print:hidden" data-uc-controls hidden>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div role="group" aria-labelledby="uc-l-layout"><p id="uc-l-layout" class="text-sm font-extrabold text-ink2">What to print</p>
                    <div class="mt-1 flex flex-wrap gap-2">
                        <button type="button" class="{{ $btn }}" data-uc-layout="year" aria-pressed="true">Year on one page</button>
                        <button type="button" class="{{ $btn }}" data-uc-layout="months" aria-pressed="false">12 monthly pages</button>
                        <button type="button" class="{{ $btn }}" data-uc-layout="both" aria-pressed="false">Both</button>
                    </div></div>
                <div role="group" aria-labelledby="uc-l-week"><p id="uc-l-week" class="text-sm font-extrabold text-ink2">Week starts on</p>
                    <div class="mt-1 flex flex-wrap gap-2">
                        <button type="button" class="{{ $btn }}" data-uc-week="0" aria-pressed="true">Sunday</button>
                        <button type="button" class="{{ $btn }}" data-uc-week="1" aria-pressed="false">Monday</button>
                    </div></div>
                <div role="group" aria-labelledby="uc-l-marks"><p id="uc-l-marks" class="text-sm font-extrabold text-ink2">Mark these days</p>
                    <div class="mt-1 flex flex-wrap gap-2">
                        <button type="button" class="{{ $btn }}" data-uc-marks="federal" aria-pressed="true">Federal holidays</button>
                        <button type="button" class="{{ $btn }}" data-uc-marks="all" aria-pressed="false">+ Popular days</button>
                        <button type="button" class="{{ $btn }}" data-uc-marks="none" aria-pressed="false">Blank</button>
                    </div></div>
                <div role="group" aria-labelledby="uc-l-paper"><p id="uc-l-paper" class="text-sm font-extrabold text-ink2">Paper</p>
                    <div class="mt-1 flex flex-wrap gap-2">
                        <button type="button" class="{{ $btn }}" data-uc-paper="letter" aria-pressed="true">US Letter</button>
                        <button type="button" class="{{ $btn }}" data-uc-paper="a4" aria-pressed="false">A4</button>
                    </div></div>
            </div>
            <div class="mt-4 flex flex-wrap items-center gap-3">
                <button type="button" class="flex min-h-12 items-center rounded-full bg-red px-6 text-lg font-extrabold text-white" data-uc-print>Print or save as PDF</button>
                <p class="text-sm text-ink2">In the print window, choose <b>Save as PDF</b> to keep a PDF. Set margins to <b>Default</b> and scale to <b>100%</b>.</p>
            </div>
        </div>

        {{-- the year on screen (also what prints without JavaScript) --}}
        <section class="mt-6" aria-labelledby="uc-year-h" data-uc-sheet>
            <h2 id="uc-year-h" class="font-display text-3xl font-extrabold">{{ $year }} calendar</h2>
            <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4" data-uc-screen>
                @foreach ($months as $mi => $mName)
                    @php($first = CarbonImmutable::create($year, $mi + 1, 1, 0, 0, 0, 'UTC'))
                    <div class="uc-m rounded-2xl border-2 border-rule bg-white p-2">
                        <h3 class="text-center font-display text-lg font-extrabold">{{ $mName }}</h3>
                        <div class="uc-g mt-1 text-sm">
                            @foreach (['S', 'M', 'T', 'W', 'T', 'F', 'S'] as $wd)<span class="uc-wd" aria-hidden="true">{{ $wd }}</span>@endforeach
                            @for ($i = 0; $i < $first->dayOfWeek; $i++)<span></span>@endfor
                            @for ($d = 1; $d <= $first->daysInMonth; $d++)
                                @php($key = $first->setDay($d)->toDateString())
                                @php($marks = $federalDays[$key] ?? [])
                                <span @class(['uc-fed' => collect($marks)->contains(fn ($x) => $x[1] === 'federal'), 'uc-obs' => $marks && collect($marks)->every(fn ($x) => $x[1] === 'observed')])
                                      @if ($marks) title="{{ collect($marks)->pluck(0)->join(', ') }}" @endif>{{ $d }}</span>
                            @endfor
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-sm text-ink2">
                <span><span class="inline-block h-3 w-3 rounded-full bg-red align-middle"></span> Federal holiday</span>
                <span><span class="inline-block h-3 w-3 rounded-full border-2 border-red align-middle"></span> Observed day off (the holiday falls on a weekend)</span>
            </p>
        </section>

        <h2 class="mt-8 font-display text-3xl font-extrabold">US federal holidays {{ $year }}</h2>
        <div class="mt-3 overflow-x-auto">
            <table class="w-full border-collapse text-left">
                <thead><tr><th class="border-2 border-rule bg-peach-light px-3 py-2 font-extrabold">Holiday</th><th class="border-2 border-rule bg-peach-light px-3 py-2 font-extrabold">Date</th><th class="border-2 border-rule bg-peach-light px-3 py-2 font-extrabold">Day off (observed)</th></tr></thead>
                <tbody>
                    @foreach ($federal as $h)
                        <tr>
                            <td class="border-2 border-rule px-3 py-2 font-bold">{{ $h['name'] }}</td>
                            <td class="border-2 border-rule px-3 py-2">{{ $h['date']->format('l, F j') }}</td>
                            <td class="border-2 border-rule px-3 py-2">{{ $h['observed']->eq($h['date']) ? 'Same day' : $h['observed']->format('l, F j, Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-2"><a href="{{ \App\Support\Printables::url('federal-holidays-'.$year) }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">All {{ $year }} holidays, with Easter, Mother's Day and more →</a></p>

        @include('printables.partials.guide', ['shareUrl' => $yearUrl])

        <h2 class="mt-10 font-display text-2xl font-extrabold">Other years</h2>
        <ul class="mt-3 flex flex-wrap gap-2">
            @foreach (\App\Support\Printables::YEARS as $y)
                @if ($y !== $year)
                    <li><a href="{{ \App\Support\Printables::url('printable-calendar-'.$y) }}" class="flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-4 font-bold hover:bg-paper">{{ $y }} printable calendar</a></li>
                @endif
            @endforeach
        </ul>

        @include('printables.partials.faq')

        <script type="application/json" data-uc-data>{!! json_encode(['year' => $year, 'days' => $days, 'site' => 'hatpakha.com', 'url' => $yearUrl, 'logo' => asset('images/logo-wordmark.png')], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) !!}</script>
    </article>
</x-layouts.app>
