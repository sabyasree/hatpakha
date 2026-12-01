{{-- D359: one Bengali festival's year in English, the twin of /janun/puja/{slug}-{year}/. Dates and times are the checked ones
     (D302/D308); the words come from App\Support\FestivalEnglish. Ads: after the first time table and at the end, never at the top. --}}
@php
    $E = \App\Support\FestivalEnglish::class;
    $F = \App\Support\FestivalPlan::class;
    $U = fn ($p) => \App\Support\Url::to($p);
@endphp
<x-layouts.app :seo="$seo">
    <article class="relative mx-auto max-w-[760px] px-5 py-8" lang="en">
        <x-side-ad />
        <nav aria-label="Breadcrumb" class="text-sm text-ink2"><a href="{{ $U('/') }}" class="inline-flex min-h-11 items-center underline">Hatpakha</a> › <a href="{{ $E::url() }}" class="inline-flex min-h-11 items-center underline">Bengali festivals</a> › <span>{{ $title }}</span></nav>
        <h1 class="mt-2 font-display text-4xl font-extrabold leading-tight sm:text-5xl">{{ $title }}: date and time</h1>
        <p class="mt-1 text-sm text-ink2">Last checked {{ \Carbon\Carbon::parse($rows->max('updated_at'))->format('j M Y') }} · <a href="{{ $F::pageUrl($key, $year) }}" lang="bn" class="underline">বাংলায় পড়ুন</a></p>

        @if ($day)
            <p class="mt-4 rounded-2xl bg-peach-light p-4 font-serif text-xl leading-relaxed">
                In {{ $year }}, {{ $en }} falls on <b>{{ $E::show($day, false) }}</b>.
                @if ($first) {{ $E::label($first->label) }} begins on {{ $E::show($first->starts_at) }} and ends on {{ $E::show($first->ends_at) }}, India time.@endif
            </p>
        @endif

        <p class="mt-5 font-serif text-lg leading-relaxed">{{ $E::ABOUT[$key] }}</p>

        @foreach ($timed as $t)
            <h2 class="mt-8 font-display text-2xl font-extrabold">{{ $E::label($t->label) }}: time in your city</h2>
            <div class="mt-2 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead><tr class="border-b-2 border-navy"><th class="py-2 pr-2">City</th><th class="py-2 pr-2">Begins</th><th class="py-2">Ends</th></tr></thead>
                    <tbody>
                        @foreach ($E::CITIES as $zone => $city)
                            <tr class="border-b border-rule"><th scope="row" class="py-2 pr-2 font-bold">{{ $city }}</th><td class="py-2 pr-2">{{ $E::show($t->starts_at, true, $zone) }}</td><td class="py-2">{{ $E::show($t->ends_at, true, $zone) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($loop->first)<x-ad-slot spot="english" :height="250" />@endif
        @endforeach
        @if ($timed->isEmpty() && $day)
            <p class="mt-6 text-ink2">This is kept as a day, not by tithi times.</p>
        @endif

        <h2 class="mt-10 font-display text-2xl font-extrabold">Questions</h2>
        @if ($day)
            <details class="mt-2 rounded-xl border-2 border-rule p-3"><summary class="flex min-h-11 cursor-pointer items-center font-bold">When is {{ $title }}?</summary>
                <p class="mt-2 font-serif leading-relaxed">{{ $E::show($day, false) }}, as kept in Kolkata.</p></details>
        @endif
        @if ($first)
            <details class="mt-2 rounded-xl border-2 border-rule p-3"><summary class="flex min-h-11 cursor-pointer items-center font-bold">Why is the time different in the US, the UK or Australia?</summary>
                <p class="mt-2 font-serif leading-relaxed">A tithi (lunar day) begins at the same moment all over the world, so the clock time depends on where you are. In New York it begins {{ $E::show($first->starts_at, true, 'America/New_York') }}; in London {{ $E::show($first->starts_at, true, 'Europe/London') }}.</p></details>
        @endif
        <p class="mt-4 text-sm text-ink2">Times follow the Bishuddha Siddhanta almanac (Kolkata), checked against published sources.</p>

        @if ($years->count() > 1)
            <h2 class="mt-8 font-display text-lg font-extrabold">{{ $en }} in other years</h2>
            <div class="mt-2 flex flex-wrap gap-2">@foreach ($years as $y)@if ($y !== $year)<a href="{{ $E::url($key, $y) }}" class="flex min-h-11 items-center rounded-full border-2 border-navy px-4 font-bold">{{ $en }} {{ $y }}</a>@endif @endforeach</div>
        @endif
        @if ($others->isNotEmpty())
            <h2 class="mt-8 font-display text-lg font-extrabold">Other Bengali festivals in {{ $year }}</h2>
            <ul class="mt-2 grid gap-2 sm:grid-cols-2">@foreach ($others as [$k, $y])<li><a href="{{ $E::url($k, $y) }}" class="flex min-h-11 items-center rounded-xl border-2 border-navy px-4 font-bold hover:bg-peach-light">{{ $F::PAGES[$k][1] }} {{ $y }}</a></li>@endforeach</ul>
        @endif

        <x-ad-slot spot="english" :height="250" />
        <div class="mt-4 flex flex-wrap gap-x-4">
            <a href="{{ $E::url() }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">All Bengali festivals →</a>
            <a href="{{ $U('/your-name-in-bengali') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Your name in Bengali →</a>
            <a href="{{ \App\Support\LearnCourse::url('english') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Learn to read Bengali, free →</a>
        </div>
    </article>
</x-layouts.app>
