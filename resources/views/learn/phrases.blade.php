{{-- D359: everyday Bengali phrases for English speakers, with the small customs behind them. Ads: after the first group and at the end. --}}
@php
    $U = fn ($p) => \App\Support\Url::to($p);
    $C = \App\Support\LearnCourse::class;
@endphp
<x-layouts.app :seo="$seo">
    <article class="relative mx-auto max-w-[860px] px-5 py-8" lang="en">
        <x-side-ad />
        <nav aria-label="Breadcrumb" class="text-sm text-ink2"><a href="{{ $C::url() }}" class="inline-flex min-h-11 items-center underline">বাংলা শিখি</a> › <a href="{{ $C::url('english') }}" class="inline-flex min-h-11 items-center underline">Learn Bengali (English)</a> › <span>Everyday phrases</span></nav>
        <h1 class="mt-2 font-display text-4xl font-extrabold leading-tight sm:text-5xl">Everyday Bengali phrases</h1>
        <p class="mt-3 max-w-[62ch] font-serif text-lg leading-relaxed text-ink2">The words you need on a first visit to a Bengali home, or to surprise a Bengali friend. Each comes with how it sounds and, where it matters, how people really use it.</p>
        @foreach (\App\Support\BengaliBasics::PHRASES as $group => $rows)
            <h2 class="mt-8 font-display text-2xl font-extrabold">{{ $group }}</h2>
            <dl class="mt-3 divide-y divide-rule rounded-2xl border-2 border-rule">
                @foreach ($rows as [$en, $bn, $say, $note])
                    <div class="grid gap-1 p-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)] sm:gap-4">
                        <dt class="font-bold">{{ $en }}</dt>
                        <dd><span class="block font-serif text-2xl" lang="bn">{{ $bn }}</span><span class="block text-ink2">{{ $say }}</span>@if ($note)<span class="mt-1 block text-sm text-ink2">{{ $note }}</span>@endif</dd>
                    </div>
                @endforeach
            </dl>
            @if ($loop->first)<x-ad-slot spot="english" :height="250" />@endif
        @endforeach
        <x-ad-slot spot="english" :height="250" />
        <div class="mt-4 flex flex-wrap gap-x-4">
            <a href="{{ $C::url('numbers') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Bengali numbers 1 to 100 →</a>
            <a href="{{ \App\Support\BengaliWords::url() }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Bengali words by topic →</a>
            <a href="{{ $U('/your-name-in-bengali') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Your name in Bengali →</a>
            <a href="{{ $C::url('english') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Learn to read Bengali, free →</a>
        </div>
    </article>
</x-layouts.app>
