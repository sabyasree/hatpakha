{{-- D359: Bengali numbers 1 to 100 for English speakers. Ads: after 1–30 and at the end, never at the top. Prints cleanly. --}}
@php
    $U = fn ($p) => \App\Support\Url::to($p);
    $C = \App\Support\LearnCourse::class;
    $B = \App\Support\BengaliBasics::class;
@endphp
<x-layouts.app :seo="$seo">
    <article class="relative mx-auto max-w-[900px] px-5 py-8" lang="en">
        <x-side-ad />
        <nav aria-label="Breadcrumb" class="text-sm text-ink2 print:hidden"><a href="{{ $C::url() }}" class="inline-flex min-h-11 items-center underline">বাংলা শিখি</a> › <a href="{{ $C::url('english') }}" class="inline-flex min-h-11 items-center underline">Learn Bengali (English)</a> › <span>Numbers 1 to 100</span></nav>
        <h1 class="mt-2 font-display text-4xl font-extrabold leading-tight sm:text-5xl">Bengali numbers 1 to 100</h1>
        <p class="mt-3 max-w-[62ch] font-serif text-lg leading-relaxed text-ink2">Bengali has its own ten digits, used exactly like ours: ১ is 1, ১০ is 10, ১০০ is 100. The words for 1 to 100 are worth learning one by one: most of them are not built from the ones before, the way "twenty-one" is in English.</p>

        <div role="group" class="mt-6 grid grid-cols-5 gap-2 rounded-2xl bg-peach-light p-4 text-center sm:grid-cols-10" aria-label="The ten digits">
            @foreach (range(0, 9) as $d)<div><span class="block font-serif text-4xl font-bold" lang="bn">{{ \App\Support\Bn::num((string) $d) }}</span><span class="text-sm text-ink2">{{ $d }}</span></div>@endforeach
        </div>

        @foreach (array_chunk($B::NUMBERS, 30, true) as $chunk)
            <div class="mt-6 overflow-x-auto" tabindex="0" role="region" aria-label="Numbers {{ array_key_first($chunk) }} to {{ array_key_last($chunk) }}">
            <table class="w-full text-left">
                <thead class="sr-only"><tr><th>Number</th><th>Bengali digit</th><th>Word</th><th>Sounds like</th></tr></thead>
                <tbody>
                    @foreach ($chunk as $n => $word)
                        <tr class="border-b border-rule">
                            <td class="w-10 py-2 pr-2 tabular-nums text-ink2">{{ $n }}</td>
                            <td class="w-14 py-2 pr-2 font-serif text-2xl font-bold" lang="bn">{{ \App\Support\Bn::num((string) $n) }}</td>
                            <td class="py-2 pr-2 font-serif text-xl" lang="bn">{{ $word }}@if (isset($B::NUMBERS_BD[$n]))<span class="block text-sm text-ink2" lang="en">Bangladesh: <span lang="bn">{{ $B::NUMBERS_BD[$n] }}</span></span>@endif</td>
                            <td class="py-2 text-ink2">{{ $B::NUMBERS_SAY[$n] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            </div>
            @if ($loop->first)<div class="print:hidden"><x-ad-slot spot="english" :height="250" /></div>@endif
        @endforeach

        <section class="mt-10 rounded-3xl bg-sky-tint p-5 text-sky-night print:hidden">
            <h2 class="font-display text-2xl font-extrabold">A few patterns that help</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5 font-serif text-lg">
                <li>Numbers ending in 9 count back from the next ten with ঊন (un, "one less"): ঊনত্রিশ (29) is "one less than thirty".</li>
                <li>Bengalis often count in twenties, কুড়ি (kuri): two কুড়ি is forty.</li>
                <li>Prices, dates and phone numbers are often written with English digits too; both are read the same.</li>
            </ul>
        </section>
        <div class="print:hidden"><x-ad-slot spot="english" :height="250" /></div>
        <div class="mt-4 flex flex-wrap gap-x-4 print:hidden">
            <a href="{{ $C::url('phrases') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Everyday Bengali phrases →</a>
            <a href="{{ $U('/your-name-in-bengali') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Your name in Bengali →</a>
            <a href="{{ $C::url('english') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Learn to read Bengali, free →</a>
        </div>
    </article>
</x-layouts.app>
