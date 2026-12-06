{{-- D393: US federal holidays of a year, with the observed day off (App\Support\UsHolidays), then popular days. --}}
@php
    $th = 'border-2 border-rule bg-peach-light px-3 py-2 text-left font-extrabold';
    $td = 'border-2 border-rule px-3 py-2';
    $moved = array_values(array_filter($federal, fn ($h) => ! $h['observed']->eq($h['date'])));
    $intoThisYear = array_values(array_filter($next, fn ($h) => $h['observed']->year === $year));
    $cal = \App\Support\Printables::url('printable-calendar-'.$year);
@endphp
<x-layouts.app :seo="$seo">
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" lang="en">
        <x-side-ad :wide="true" />
        @include('printables.partials.head', ['h1' => 'US Federal Holidays '.$year, 'lead' => 'All eleven federal holidays in '.$year.', with the day off when a holiday falls on a weekend.'])

        {{-- on a phone the "day off" column folds under the date, so nothing is cut off at the right --}}
        <div class="mt-5 overflow-x-auto">
            <table class="w-full border-collapse bg-white sm:min-w-[34rem]">
                <caption class="sr-only">US federal holidays {{ $year }}</caption>
                <thead><tr><th class="{{ $th }}">Holiday</th><th class="{{ $th }}">Date</th><th class="{{ $th }} hidden sm:table-cell">Day off (observed)</th></tr></thead>
                <tbody>
                    @foreach ($federal as $h)
                        <tr>
                            <td class="{{ $td }}"><b>{{ $h['name'] }}</b>@if ($h['legal'])<span class="block text-sm text-ink2">Official name: {{ $h['legal'] }}</span>@endif<span class="block text-sm text-ink2">{{ $h['rule'] }}</span></td>
                            <td class="{{ $td }} sm:whitespace-nowrap"><span class="font-bold sm:font-normal">{{ $h['date']->format('l, F j') }}</span>@if (! $h['observed']->eq($h['date']))<span class="mt-1 block text-sm sm:hidden">Day off: <b class="text-red">{{ $h['observed']->format('l, F j, Y') }}</b></span>@endif</td>
                            <td class="{{ $td }} hidden sm:table-cell">@if ($h['observed']->eq($h['date']))Same day @else<b class="text-red">{{ $h['observed']->format('l, F j, Y') }}</b>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($moved || $intoThisYear)
            <h2 class="mt-8 font-display text-2xl font-extrabold">Holidays on a weekend in {{ $year }}</h2>
            <ul class="mt-3 list-disc space-y-2 pl-6 font-serif text-lg leading-relaxed">
                @foreach ($moved as $h)
                    <li>{{ $h['name'] }} falls on a {{ $h['date']->format('l') }}, so the day off for federal employees is {{ $h['observed']->format('l, F j') }}.</li>
                @endforeach
                @foreach ($intoThisYear as $h)
                    <li>{{ $h['name'] }} {{ $h['date']->year }} falls on a Saturday, so it is observed on {{ $h['observed']->format('l, F j, Y') }}, in this year.</li>
                @endforeach
            </ul>
        @endif

        <a href="{{ $cal }}" class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] hover:bg-paper">
            <span><b class="block font-display text-xl">Print a {{ $year }} calendar with these holidays</b><span class="text-ink2">The year on one page, or a page for every month. Free.</span></span>
            <span class="flex min-h-11 items-center rounded-full bg-red px-5 font-extrabold text-white">Printable calendar →</span></a>

        <x-ad-slot spot="english" :height="250" />

        <h2 class="mt-10 font-display text-2xl font-extrabold">Other popular days in {{ $year }}</h2>
        <p class="mt-1 text-ink2">Not federal holidays: offices stay open.</p>
        <div class="mt-3 overflow-x-auto">
            <table class="w-full border-collapse bg-white sm:min-w-[30rem]">
                <thead><tr><th class="{{ $th }}">Day</th><th class="{{ $th }}">Date</th><th class="{{ $th }} hidden sm:table-cell">How the date is set</th></tr></thead>
                <tbody>
                    @foreach ($other as $h)
                        <tr><td class="{{ $td }}"><b>{{ $h['name'] }}</b><span class="block text-sm text-ink2 sm:hidden">{{ $h['rule'] }}</span></td><td class="{{ $td }} sm:whitespace-nowrap">{{ $h['date']->format('l, F j') }}</td><td class="{{ $td }} hidden text-ink2 sm:table-cell">{{ $h['rule'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h2 class="mt-10 font-display text-2xl font-extrabold">Other years</h2>
        <ul class="mt-3 flex flex-wrap gap-2">
            @foreach (\App\Support\Printables::YEARS as $y)
                @if ($y !== $year)
                    <li><a href="{{ \App\Support\Printables::url('federal-holidays-'.$y) }}" class="flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-4 font-bold hover:bg-paper">Federal holidays {{ $y }}</a></li>
                @endif
            @endforeach
        </ul>

        @include('printables.partials.faq')
    </article>
</x-layouts.app>
