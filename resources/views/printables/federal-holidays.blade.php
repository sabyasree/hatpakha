{{-- D393/D433 US federal holidays of a year, with the observed day off (App\Support\UsHolidays), then popular days. In the
     tool pages' look: the list is a sheet of paper on the navy mat, and "Print this list" prints that sheet alone (one
     Letter or A4 page, site fonts, the 7pt credit), with a tiny script of its own (the page loads no tool script). --}}
@php
    $moved = array_values(array_filter($federal, fn ($h) => ! $h['observed']->eq($h['date'])));
    $intoThisYear = array_values(array_filter($next, fn ($h) => $h['observed']->year === $year));
    $cal = \App\Support\Printables::url('printable-calendar-'.$year);
    $th = 'border-b border-navy py-2 pr-3 text-left align-bottom text-sm font-bold text-ink2';
    $td = 'border-b border-rule py-3 pr-3 align-top';
    $nonce = \Illuminate\Support\Facades\Vite::cspNonce();
@endphp
<x-layouts.app :seo="$seo">
    @include('printables.partials.bar', ['slug' => $slug])
    <style nonce="{{ $nonce }}">
        .fh-sheet { position: relative; background: #fff; color: #13212C; padding: 22px 18px 30px; filter: var(--tl-paper-shadow); font-variant-numeric: tabular-nums lining-nums; }
        @media (min-width: 640px) { .fh-sheet { padding: 32px 36px 36px; transform: rotate(-.5deg); } }
        .fh-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; padding-bottom: 10px; border-bottom: 1.5px solid #13212C; }
        .fh-year { font: 800 2.6rem/.85 var(--font-display); font-stretch: 75%; color: #13212C; }
        .fh-kick { display: block; font: 800 .72rem/1.2 var(--font-display); letter-spacing: .22em; text-transform: uppercase; color: #CB1B32; }
        .fh-sub { font: 400 .95rem/1.3 var(--font-display); color: #4D5A63; }
        .fh-sheet table { width: 100%; border-collapse: collapse; }
        .fh-sheet th, .fh-sheet td { padding: 10px 10px 10px 0; border-bottom: 1px solid #E8DCCB; text-align: left; vertical-align: top; }
        .fh-sheet thead th { padding-top: 12px; border-bottom-color: #13212C; font: 700 .8rem/1.2 var(--font-display); color: #4D5A63; }
        .fh-name { font: 700 1.0625rem/1.3 var(--font-serif); }
        .fh-small { display: block; margin-top: 2px; font-weight: 400; font-size: .875rem; line-height: 1.4; color: #4D5A63; }
        .fh-date { white-space: nowrap; font-weight: 700; }
        .fh-date i { display: inline-grid; place-items: center; width: 1.9em; height: 1.9em; margin-right: .45em; border-radius: 50%; background: #CB1B32; color: #fff; font-style: normal; font-weight: 800; font-size: .85em; }
        .fh-off { color: #7A1022; font-weight: 700; }
        .fh-credit { position: absolute; left: 0; right: 0; bottom: 8px; text-align: center; font: 400 .66rem/1 var(--font-display); color: #4D5A63; }
        @media (max-width: 639px) { .fh-col-off { display: none; } }
        /* a phone: the date may break after the weekday instead of running off the sheet (2026-12-22) */
        @media (max-width: 639px) { .fh-sheet tbody th { width: 44%; } .fh-date { display: flex; align-items: flex-start; white-space: normal; line-height: 1.3; } .fh-date i { flex: none; margin-top: -.15em; } }
        @media (min-width: 640px) { .fh-off-inline { display: none; } }
        @media print {
            @page { margin: 11mm; }
            /* 2026-12-22 (the year calendar printed with an empty band on top): the copy stands first in the page, and what
               will not hide (an ad that sets its own "display") keeps no room either; as printOnly in tools.js */
            html.fh-printing body > *:not([data-print-copy]) { display: none !important; visibility: hidden !important; position: absolute !important; height: 0 !important; min-height: 0 !important; max-height: 0 !important; margin: 0 !important; padding: 0 !important; border: 0 !important; overflow: hidden !important; }
            html.fh-printing, html.fh-printing body { background: #fff !important; margin: 0 !important; padding: 0 !important; height: auto !important; min-height: 0 !important; }
            [data-print-copy] { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            [data-print-copy] .fh-sheet { filter: none; transform: none; padding: 0 0 12mm; font-size: 10.5pt; }
            [data-print-copy] .fh-col-off { display: table-cell !important; }
            [data-print-copy] .fh-off-inline, [data-print-copy] .fh-noprint { display: none !important; }
            [data-print-copy] .fh-sheet th, [data-print-copy] .fh-sheet td { padding: 2.2mm 3mm 2.2mm 0; }
            [data-print-copy] .fh-credit { bottom: 0; font-size: 7pt; }
        }
    </style>
    <article class="tl-page" lang="en">
        <x-side-ad :wide="true" />
        @include('printables.partials.head', ['h1' => 'US Federal Holidays '.$year, 'h1More' => 'List with Observed Days Off',
            'lead' => 'All '.count($federal).' federal holidays in '.$year.', with the weekday and the day off when a holiday falls on a weekend. Print the list, or a whole calendar.',
            'facts' => [[(string) count($federal), 'federal holidays'], [(string) (count($moved) + count($intoThisYear)), 'moved to a weekday'], ['Free', 'printable list']]])

        <x-tool.mat label="US federal holidays {{ $year }}" :inches="10">
            <div class="fh-sheet" data-fh-sheet>
                <div class="fh-head">
                    <div><span class="fh-kick">US federal holidays</span><span class="fh-year">{{ $year }}</span></div>
                    <span class="fh-sub">5 U.S.C. 6103</span>
                </div>
                <table>
                    <caption class="sr-only">US federal holidays {{ $year }}</caption>
                    <thead><tr><th scope="col">Holiday</th><th scope="col">Date</th><th scope="col" class="fh-col-off">Day off (observed)</th></tr></thead>
                    <tbody>
                        @foreach ($federal as $h)
                            <tr>
                                <th scope="row"><span class="fh-name">{{ $h['name'] }}</span>@if ($h['legal'])<span class="fh-small">Official name: {{ $h['legal'] }}</span>@endif<span class="fh-small fh-noprint">{{ $h['rule'] }}</span></th>
                                <td><span class="fh-date"><i aria-hidden="true">{{ $h['date']->format('j') }}</i>{{ $h['date']->format('l, F j') }}</span>@if (! $h['observed']->eq($h['date']))<span class="fh-small fh-off-inline">Day off: <b class="fh-off">{{ $h['observed']->format('l, F j, Y') }}</b></span>@endif</td>
                                <td class="fh-col-off">@if ($h['observed']->eq($h['date']))<span class="text-ink2">Same day</span>@else<b class="fh-off">{{ $h['observed']->format('l, F j, Y') }}</b>@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="fh-credit" aria-hidden="true">hatpakha.com</p>
            </div>
        </x-tool.mat>
        <div class="flex flex-wrap items-center gap-x-6 gap-y-2 pt-4 print:hidden">
            <x-tool.print-button data-fh-print>Print this list</x-tool.print-button>
            <a href="{{ $cal }}" class="tl-textbtn">Print a {{ $year }} calendar with these holidays</a>
        </div>
        <script nonce="{{ $nonce }}">
            (() => {
                const sheet = document.querySelector('[data-fh-sheet]');
                let copy = null;
                addEventListener('beforeprint', () => {
                    copy?.remove();
                    copy = document.createElement('div');
                    copy.setAttribute('data-print-copy', '');
                    copy.append(sheet.cloneNode(true));
                    document.body.prepend(copy);
                    document.documentElement.classList.add('fh-printing');
                });
                addEventListener('afterprint', () => { copy?.remove(); copy = null; document.documentElement.classList.remove('fh-printing'); });
                document.querySelector('[data-fh-print]').addEventListener('click', () => window.print());
            })();
        </script>

        @include('printables.partials.guide', ['h1' => 'US Federal Holidays '.$year])

        @if ($moved || $intoThisYear)
            <h2 class="tl-h2">Holidays on a weekend in {{ $year }}</h2>
            <ul class="tl-prose list-disc pl-6">
                @foreach ($moved as $h)
                    <li>{{ $h['name'] }} falls on a {{ $h['date']->format('l') }}, so the day off for federal employees is {{ $h['observed']->format('l, F j') }}.</li>
                @endforeach
                @foreach ($intoThisYear as $h)
                    <li>{{ $h['name'] }} {{ $h['date']->year }} falls on a Saturday, so it is observed on {{ $h['observed']->format('l, F j, Y') }}, in this year.</li>
                @endforeach
            </ul>
        @endif

        <h2 class="tl-h2">Other popular days in {{ $year }}</h2>
        <p class="tl-hint -mt-3 mb-3">Not federal holidays: offices stay open.</p>
        <div class="max-w-[46rem]">
            <table class="w-full border-collapse text-left">
                <caption class="sr-only">Other popular days in {{ $year }}</caption>
                <thead><tr><th scope="col" class="{{ $th }}">Day</th><th scope="col" class="{{ $th }}">Date</th><th scope="col" class="{{ $th }} hidden sm:table-cell">How the date is set</th></tr></thead>
                <tbody>
                    @foreach ($other as $h)
                        <tr><th scope="row" class="{{ $td }} font-bold">{{ $h['name'] }}<span class="block text-sm font-normal text-ink2 sm:hidden">{{ $h['rule'] }}</span></th><td class="{{ $td }} tabular-nums sm:whitespace-nowrap">{{ $h['date']->format('l, F j') }}</td><td class="{{ $td }} hidden text-ink2 sm:table-cell">{{ $h['rule'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h2 class="tl-h2">Other years</h2>
        <ul class="flex flex-wrap gap-x-6">
            @foreach (\App\Support\Printables::YEARS as $y)
                @if ($y !== $year)
                    <li><a href="{{ \App\Support\Printables::url('federal-holidays-'.$y) }}" class="tl-next">Federal holidays {{ $y }}</a></li>
                @endif
            @endforeach
        </ul>

        @include('printables.partials.faq')
    </article>
</x-layouts.app>
