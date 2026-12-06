{{-- Bengali words by topic, for English speakers: the hub. Ads: after the first row of topics and at the end. --}}
@php
    $U = fn ($p) => \App\Support\Url::to($p);
    $C = \App\Support\LearnCourse::class;
    $W = \App\Support\BengaliWords::class;
@endphp
<x-layouts.app :seo="$seo">
    <article class="relative mx-auto max-w-[900px] px-5 py-8" lang="en">
        <x-side-ad />
        <nav aria-label="Breadcrumb" class="text-sm text-ink2"><a href="{{ $C::url() }}" class="inline-flex min-h-11 items-center underline">বাংলা শিখি</a> › <a href="{{ $C::url('english') }}" class="inline-flex min-h-11 items-center underline">Learn Bengali (English)</a> › <span>Bengali words</span></nav>
        <h1 class="mt-2 font-display text-4xl font-extrabold leading-tight sm:text-5xl">Bengali words by topic</h1>
        <p class="mt-3 max-w-[62ch] font-serif text-lg leading-relaxed text-ink2">Everyday Bengali words, one topic at a time, each with how it sounds and what it means. Where West Bengal and Bangladesh say it differently, both are given, so they work for every Bengali family.</p>
        <ul class="mt-6 grid gap-3 sm:grid-cols-2">
            @foreach ($W::TOPICS as $slug => $t)
                <li>
                    <a href="{{ $W::url($slug) }}" class="flex h-full flex-col rounded-2xl border-2 border-navy bg-paper p-4 hover:bg-peach-light">
                        <span class="font-display text-2xl font-extrabold">{{ $t['name'] }}</span>
                        <span class="text-sm text-ink2">{{ $W::count($slug) }} words</span>
                        <span class="mt-2 font-serif text-xl" lang="bn">{{ implode(' · ', array_column($W::samples($slug), 0)) }} …</span>
                    </a>
                </li>
                @if ($loop->index === 5)</ul><x-ad-slot spot="english" :height="250" /><ul class="mt-3 grid gap-3 sm:grid-cols-2">@endif
            @endforeach
        </ul>
        <x-ad-slot spot="english" :height="250" />
        <div class="mt-4 flex flex-wrap gap-x-4">
            <a href="{{ $C::url('numbers') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Bengali numbers 1 to 100 →</a>
            <a href="{{ $C::url('alphabet-chart') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Alphabet chart with English (PDF) →</a>
            <a href="{{ $C::url('flashcards') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Alphabet flashcards (PDF) →</a>
            <a href="{{ $C::url('phrases') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Everyday Bengali phrases →</a>
            <a href="{{ $U('/your-name-in-bengali') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Your name in Bengali →</a>
            <a href="{{ $C::url('english') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Learn to read Bengali, free →</a>
        </div>
    </article>
</x-layouts.app>
