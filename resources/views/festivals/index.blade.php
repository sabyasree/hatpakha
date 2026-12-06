{{-- D359: every Bengali festival with checked dates, in English. Ads: after the first year and at the end. --}}
@php
    $E = \App\Support\FestivalEnglish::class;
    $U = fn ($p) => \App\Support\Url::to($p);
@endphp
<x-layouts.app :seo="$seo">
    <article class="relative mx-auto max-w-[860px] px-5 py-8" lang="en">
        <x-side-ad />
        <nav aria-label="Breadcrumb" class="text-sm text-ink2"><a href="{{ $U('/') }}" class="inline-flex min-h-11 items-center underline">Hatpakha</a> › <span>Bengali festivals</span></nav>
        <h1 class="mt-2 font-display text-4xl font-extrabold leading-tight sm:text-5xl">Bengali festivals: dates and times</h1>
        <p class="mt-3 max-w-[62ch] font-serif text-lg leading-relaxed text-ink2">Durga Puja, Kali Puja, Saraswati Puja, Poila Boishakh and more: the day each falls on, and the tithi times in India, Bangladesh, the UK, the US, Canada and Australia. Every time is checked against published almanacs. <a href="{{ $U('/janun/puja') }}" lang="bn" class="underline">বাংলায় পড়ুন</a></p>
        @if ($usaHub || $timesPage)
            <div class="mt-4 flex flex-wrap gap-2">
                @if ($usaHub)<a href="{{ $U('/festivals/usa') }}" class="flex min-h-12 items-center rounded-2xl border-2 border-navy bg-sky-tint px-4 font-bold">In the USA: dates and puja times →</a>@endif
                @if ($timesPage)<a href="{{ $U('/festivals/puja-time') }}" class="flex min-h-12 items-center rounded-2xl border-2 border-navy px-4 font-bold">Puja time in your time zone →</a>@endif
            </div>
        @endif
        @foreach ($items as $year => $list)
            <h2 class="mt-8 font-display text-3xl font-extrabold">{{ $year }}</h2>
            <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                @foreach ($list as $f)
                    <li><a href="{{ $f['url'] }}" class="flex min-h-14 flex-col justify-center rounded-2xl border-2 border-navy px-4 py-2 hover:bg-peach-light">
                        <span class="font-extrabold">{{ $f['name'] }}</span>@if ($f['day'])<span class="text-sm text-ink2">{{ $E::show($f['day'], false) }}</span>@endif</a></li>
                @endforeach
            </ul>
            @if ($loop->first)<x-ad-slot spot="english" :height="250" />@endif
        @endforeach
        <x-ad-slot spot="english" :height="250" />
        <div class="mt-4 flex flex-wrap gap-x-4">
            <a href="{{ $U('/your-name-in-bengali') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Your name in Bengali →</a>
            <a href="{{ \App\Support\LearnCourse::url('english') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Learn to read Bengali, free →</a>
        </div>
    </article>
</x-layouts.app>
