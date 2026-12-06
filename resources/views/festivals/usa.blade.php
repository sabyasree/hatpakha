{{-- US readers plan (docs/US-READERS-PLAN.md, item 2): this year's and next year's Bengali festivals with their checked times
     in US Eastern time, each linking to its festival page (which has all four US zones). One page, no page per city.
     Ads: after the first year and at the end, as on /festivals/. --}}
@php
    $E = \App\Support\FestivalEnglish::class;
    $U = fn ($p) => \App\Support\Url::to($p);
@endphp
<x-layouts.app :seo="$seo">
    <article class="relative mx-auto max-w-[860px] px-5 py-8" lang="en">
        <x-side-ad />
        <nav aria-label="Breadcrumb" class="text-sm text-ink2"><a href="{{ $U('/') }}" class="inline-flex min-h-11 items-center underline">Hatpakha</a> › <a href="{{ $E::url() }}" class="inline-flex min-h-11 items-center underline">Bengali festivals</a> › <span>In the USA</span></nav>
        <h1 class="mt-2 font-display text-4xl font-extrabold leading-tight sm:text-5xl">Bengali festivals {{ $span }} in the USA</h1>
        <p class="mt-3 max-w-[62ch] font-serif text-lg leading-relaxed text-ink2">Durga Puja, Lakshmi Puja, Kali Puja, Saraswati Puja and the other Bengali festivals, in date order, with the tithi times in US Eastern time (New York, New Jersey). Open a festival for Central, Mountain and Pacific time too. Every time is checked against published almanacs.</p>
        <p class="mt-3 max-w-[62ch] rounded-2xl bg-peach-light p-4 font-serif leading-relaxed">A tithi begins at one moment all over the world, so in the US it often starts the day before India's date. US puja committees often hold the puja on the nearest weekend: check the day and time with your local committee or priest.</p>
        @foreach ($items as $year => $list)
            <h2 class="mt-8 font-display text-3xl font-extrabold">{{ $year }}</h2>
            <ol class="mt-3 grid gap-2">
                @foreach ($list as $f)
                    <li><a href="{{ $f['url'] }}" class="flex min-h-14 flex-col justify-center rounded-2xl border-2 border-navy px-4 py-2 hover:bg-peach-light">
                        <span class="font-extrabold">{{ $f['name'] }} {{ $year }}</span>
                        @if ($f['from'] && $f['to'])
                            <span class="text-sm">US Eastern: {{ $E::us($f['from']) }} to {{ $E::us($f['to']) }}</span>
                        @endif
                        @if ($f['day'])<span class="text-sm text-ink2">In Kolkata: {{ $E::show($f['day'], false) }}</span>@endif
                    </a></li>
                @endforeach
            </ol>
            @if ($loop->first)<x-ad-slot spot="english" :height="250" />@endif
        @endforeach
        <p class="mt-6 text-sm text-ink2">Times follow the Bishuddha Siddhanta almanac (Kolkata), checked against published sources. A festival appears here once its times are checked.</p>
        <x-ad-slot spot="english" :height="250" />
        <div class="mt-4 flex flex-wrap gap-x-4">
            @if (\App\Support\FestivalPlan::pageLive())<a href="{{ $U('/festivals/puja-time') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Puja time in your time zone →</a>@endif
            <a href="{{ $E::url() }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">All Bengali festivals →</a>
            <a href="{{ \App\Support\LearnCourse::url('english') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Learn to read Bengali, free →</a>
        </div>
    </article>
</x-layouts.app>
