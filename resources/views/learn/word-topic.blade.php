{{-- One topic of Bengali words for English speakers (App\Support\BengaliWords). Ads: after the first group when there are several, and at the end. --}}
@php
    $U = fn ($p) => \App\Support\Url::to($p);
    $C = \App\Support\LearnCourse::class;
    $W = \App\Support\BengaliWords::class;
    [$prev, $next] = $W::neighbours($slug);
    $groups = count($t['words']);
@endphp
<x-layouts.app :seo="$seo">
    <article class="relative mx-auto max-w-[900px] px-5 py-8" lang="en">
        <x-side-ad />
        <nav aria-label="Breadcrumb" class="text-sm text-ink2"><a href="{{ $C::url() }}" class="inline-flex min-h-11 items-center underline">বাংলা শিখি</a> › <a href="{{ $C::url('english') }}" class="inline-flex min-h-11 items-center underline">Learn Bengali (English)</a> › <a href="{{ $W::url() }}" class="inline-flex min-h-11 items-center underline">Bengali words</a> › <span>{{ $t['name'] }}</span></nav>
        <h1 class="mt-2 font-display text-4xl font-extrabold leading-tight sm:text-5xl">{{ $t['h1'] }}</h1>
        <p class="mt-3 max-w-[62ch] font-serif text-lg leading-relaxed text-ink2">{{ $t['intro'] }}</p>

        @foreach ($t['words'] as $group => $rows)
            @if ($groups > 1)<h2 class="mt-8 font-display text-2xl font-extrabold">{{ $group }}</h2>@endif
            <div class="{{ $groups > 1 ? 'mt-3' : 'mt-6' }} overflow-x-auto" tabindex="0" role="region" aria-label="{{ $group }}">
            <table class="w-full text-left">
                <thead><tr class="border-b-2 border-navy text-sm text-ink2"><th scope="col" class="py-2 pr-3 font-bold">Bengali</th><th scope="col" class="py-2 pr-3 font-bold">Sounds like</th><th scope="col" class="py-2 font-bold">Meaning</th></tr></thead>
                <tbody>
                    @foreach ($rows as [$bn, $say, $en, $note])
                        <tr class="border-b border-rule align-top">
                            <td class="py-2 pr-3 font-serif text-2xl" lang="bn">{{ $bn }}</td>
                            <td class="py-2 pr-3 text-ink2">{{ $say }}</td>
                            <td class="py-2"><span class="font-bold">{{ $en }}</span>@if ($note)<span class="mt-1 block text-sm text-ink2">{{ $note }}</span>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            </div>
            @if ($loop->first && $groups > 1)<x-ad-slot spot="english" :height="250" />@endif
        @endforeach

        @if ($t['examples'])
            <section class="mt-10 rounded-3xl bg-sky-tint p-5 text-sky-night">
                <h2 class="font-display text-2xl font-extrabold">In a sentence</h2>
                <ul class="mt-3 space-y-3">
                    @foreach ($t['examples'] as [$bn, $say, $en])
                        <li><span class="block font-serif text-2xl" lang="bn">{{ $bn }}</span><span class="block">{{ $say }}</span><span class="block font-bold">{{ $en }}</span></li>
                    @endforeach
                </ul>
            </section>
        @endif
        <x-ad-slot spot="english" :height="250" />

        <nav aria-label="More Bengali words" class="mt-6">
            <h2 class="font-display text-2xl font-extrabold">More Bengali words</h2>
            <div class="mt-2 flex flex-wrap gap-2">
                @if ($prev)<a href="{{ $W::url($prev) }}" class="inline-flex min-h-11 items-center rounded-full border-2 border-navy px-4 font-bold hover:bg-peach-light">← {{ $W::TOPICS[$prev]['name'] }}</a>@endif
                @if ($next)<a href="{{ $W::url($next) }}" class="inline-flex min-h-11 items-center rounded-full border-2 border-navy px-4 font-bold hover:bg-peach-light">{{ $W::TOPICS[$next]['name'] }} →</a>@endif
                <a href="{{ $W::url() }}" class="inline-flex min-h-11 items-center rounded-full border-2 border-navy px-4 font-bold hover:bg-peach-light">All topics</a>
            </div>
        </nav>
        <div class="mt-4 flex flex-wrap gap-x-4">
            <a href="{{ $C::url('numbers') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Bengali numbers 1 to 100 →</a>
            <a href="{{ $C::url('phrases') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Everyday Bengali phrases →</a>
            <a href="{{ $C::url('english') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Learn to read Bengali, free →</a>
        </div>
    </article>
</x-layouts.app>
