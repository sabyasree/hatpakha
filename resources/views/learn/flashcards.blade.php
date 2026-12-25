{{-- US readers plan, item 1: Bengali alphabet flashcards, made only from the course's own letters, words and pictures
     (LearnCourse::flashcards). The cards are shown on the page; the printable (12 a page, cut lines, US Letter and A4) is
     /charts/flashcards/print/, saved as PDF by the deploy job. Ads: after the vowels and at the end, never in the printed copy. --}}
@php
    $U = fn ($p) => \App\Support\Url::to($p);
    $C = \App\Support\LearnCourse::class;
    $L = \App\Http\Controllers\LearnController::class;
    $groups = ['vowels' => 'Vowels', 'consonants' => 'Consonants', 'signs' => 'Small signs'];
    $pages = (int) ceil(count($cards) / 12);
@endphp
<x-layouts.app :seo="$seo">
    <article class="relative mx-auto max-w-[900px] px-5 py-8" lang="en">
        <x-side-ad />
        <nav aria-label="Breadcrumb" class="text-sm text-ink2 print:hidden"><a href="{{ $C::url() }}" class="inline-flex min-h-11 items-center underline">বাংলা শিখি</a> › <a href="{{ $C::url('english') }}" class="inline-flex min-h-11 items-center underline">Learn Bengali (English)</a> › <span aria-current="page">Flashcards</span></nav>
        <h1 class="mt-2 font-display text-4xl font-extrabold leading-tight sm:text-5xl">Bengali alphabet flashcards (printable PDF)</h1>
        <p class="mt-3 max-w-[62ch] font-serif text-lg leading-relaxed text-ink2">{{ count($cards) }} free flashcards, one for every letter of the Bengali alphabet: the letter big, its reading in English letters, and a word from our children's course with its picture, its English meaning and how to say it. Print them on US Letter or A4, cut along the dashed lines, and play.</p>

        <section aria-labelledby="dl" class="mt-6 rounded-2xl border-2 border-navy p-4 print:hidden">
            <h2 id="dl" class="font-display text-2xl font-extrabold">Download the flashcards (PDF, {{ $pages }} pages)</h2>
            @if ($img = $L::preview('chart-flashcards'))<img src="{{ $img }}" alt="Bengali alphabet flashcards, printable PDF: the first page" width="794" height="1000" loading="lazy" class="mt-2 h-auto w-full max-w-60 rounded-lg border border-rule">@endif
            <p class="mt-1 text-base text-ink2">12 cards a page, with cut lines. Card stock or thick paper lasts longest; they print fine in black and white too.</p>
            <div class="mt-3 flex flex-wrap gap-2">
                <a href="{{ $C::url('pdf/chart-flashcards-letter') }}" rel="nofollow" class="flex min-h-11 items-center rounded-full bg-navy px-4 font-bold text-white">US Letter PDF</a>
                <a href="{{ $C::url('pdf/chart-flashcards-a4') }}" rel="nofollow" class="flex min-h-11 items-center rounded-full border-2 border-navy px-4 font-bold">A4 PDF</a>
            </div>
            <p class="mt-3 text-base">Or <a href="{{ $C::url('charts/flashcards/print').'?size=letter' }}" class="inline-flex min-h-11 items-center font-bold underline">open the print page</a> and print straight from your browser.</p>
        </section>

        @foreach ($groups as $g => $title)
            <h2 class="mt-8 font-display text-3xl font-extrabold">{{ $title }}</h2>
            <ul data-cards class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                @foreach (array_filter($cards, fn ($c) => $c['group'] === $g) as $c)
                    <li class="flex flex-col items-center rounded-2xl border-2 border-dashed border-ink2 bg-paper p-3 text-center">
                        <span class="font-display text-6xl font-extrabold text-red" lang="bn">{{ $c['letter'] }}</span>
                        <b class="text-lg">{{ $c['roman'] }}</b>
                        @if ($w = $c['word'])
                            @if (($w[3] ?? '') !== '')<span class="mt-1 text-3xl" aria-hidden="true">{{ $w[3] }}</span>@endif
                            <span class="font-display text-2xl font-extrabold" lang="bn">{{ $w[0] }}</span>
                            <span class="text-base text-ink2">{{ $w[1] }} · {{ $w[2] }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
            @if ($g === 'vowels')<div class="print:hidden"><x-ad-slot spot="english" :height="250" /></div>@endif
        @endforeach

        <section class="mt-10 rounded-3xl bg-sky-tint p-5 text-sky-night print:hidden">
            <h2 class="font-display text-2xl font-extrabold">Games to play with the cards</h2>
            <ul class="mt-2 list-disc space-y-2 pl-5 font-serif text-lg">
                <li><b>Start small.</b> Take out five cards the child knows and one new one. Add a card when the new one is easy.</li>
                <li><b>Say it, find it:</b> lay out four cards, say a sound ("ma"), and let the child pick the card.</li>
                <li><b>Two piles:</b> sort the cards into vowels and consonants (the small word at the top of each card helps).</li>
                <li><b>Cover and guess:</b> cover the letter with a thumb, show the picture, and ask which letter the word starts with.</li>
                <li><b>Memory:</b> print two sets and play pairs, face down.</li>
            </ul>
            <p class="mt-3 font-serif text-lg">The words come from our free course, where each one is read and built letter by letter. A few letters only appear inside a word (ঙ in ব্যাঙ, ং in রং), so their card shows that word.</p>
        </section>

        <section class="mt-8 print:hidden">
            <h2 class="font-display text-2xl font-extrabold">More free printables and lessons</h2>
            <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                <li><a href="{{ $C::url('alphabet-chart') }}" class="flex min-h-11 items-center rounded-xl border-2 border-navy px-3 py-2 font-bold hover:bg-peach-light">Bengali alphabet chart with English (PDF)</a></li>
                <li><a href="{{ $C::url('worksheets') }}" class="flex min-h-11 items-center rounded-xl border-2 border-navy px-3 py-2 font-bold hover:bg-peach-light">Alphabet worksheets and practice sheets (PDF)</a></li>
                <li><a href="{{ $C::url('english') }}" class="flex min-h-11 items-center rounded-xl border-2 border-navy px-3 py-2 font-bold hover:bg-peach-light">Learn to read Bengali: the free course</a></li>
                <li><a href="{{ $C::url('numbers') }}" class="flex min-h-11 items-center rounded-xl border-2 border-navy px-3 py-2 font-bold hover:bg-peach-light">Bengali numbers 1 to 100</a></li>
                <li><a href="{{ \App\Support\BengaliWords::url() }}" class="flex min-h-11 items-center rounded-xl border-2 border-navy px-3 py-2 font-bold hover:bg-peach-light">Bengali words by topic</a></li>
                <li><a href="{{ $U('/bornomala') }}" class="flex min-h-11 items-center rounded-xl border-2 border-navy px-3 py-2 font-bold hover:bg-peach-light">The alphabet with pictures <span lang="bn" class="ml-1">(বর্ণমালা)</span></a></li>
            </ul>
        </section>
        <div class="print:hidden"><x-ad-slot spot="english" :height="250" /></div>
    </article>
    @include('learn.partials.pdf-gate', ['plLang' => 'en'])   {{-- D491: the e-mail box before a PDF --}}
</x-layouts.app>
