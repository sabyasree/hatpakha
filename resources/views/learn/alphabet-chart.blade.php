{{-- US readers plan, item 1: the Bengali alphabet chart in English, for parents, Saturday-school teachers and learners in the
     US and elsewhere. The chart is on the page; the printable (US Letter and A4, colour or black and white) is the print page
     /charts/alphabet-english/print/, saved as PDF by the deploy job. Ads: after the vowels and at the end, never in the
     printed copy (print:hidden here, and the print page has no layout). --}}
@php
    $U = fn ($p) => \App\Support\Url::to($p);
    $C = \App\Support\LearnCourse::class;
    $L = \App\Http\Controllers\LearnController::class;
    $groups = ['vowels' => ['Vowels', 'স্বরবর্ণ', 'At the start of a word a vowel is written as a full letter; after a consonant it becomes a sign (see the vowel signs below).'],
        'consonants' => ['Consonants', 'ব্যঞ্জনবর্ণ', 'Each consonant is read with an "o" after it unless a sign says otherwise: ক is "ko", কা is "ka".'],
        'signs' => ['Small signs', 'চিহ্ন', 'Four small signs that add a sound to the letter before them.']];
    $dl = [['chart-alphabet-english', 'Colour'], ['chart-alphabet-english-bw', 'Black and white']];
@endphp
<x-layouts.app :seo="$seo">
    <article class="relative mx-auto max-w-[900px] px-5 py-8" lang="en">
        <x-side-ad />
        <nav aria-label="Breadcrumb" class="text-sm text-ink2 print:hidden"><a href="{{ $C::url() }}" class="inline-flex min-h-11 items-center underline">বাংলা শিখি</a> › <a href="{{ $C::url('english') }}" class="inline-flex min-h-11 items-center underline">Learn Bengali (English)</a> › <span aria-current="page">Alphabet chart</span></nav>
        <h1 class="mt-2 font-display text-4xl font-extrabold leading-tight sm:text-5xl">Bengali alphabet chart with English pronunciation</h1>
        <p class="mt-3 max-w-[62ch] font-serif text-lg leading-relaxed text-ink2">All {{ count($sounds['vowels']) }} vowels, {{ count($sounds['consonants']) }} consonants and the small signs of the Bengali alphabet (<span lang="bn">বর্ণমালা</span>, bornomala), each with its reading in English letters and how it sounds, plus the vowel signs (kar). Free to print for home or a Bengali school, on US Letter or A4.</p>

        <section aria-labelledby="dl" class="mt-6 rounded-2xl border-2 border-navy p-4 print:hidden">
            <h2 id="dl" class="font-display text-2xl font-extrabold">Download the chart (PDF, 2 pages)</h2>
            <p class="mt-1 text-base text-ink2">Page 1: every letter with its English reading. Page 2: the vowel signs and how each letter sounds.</p>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                @foreach ($dl as [$file, $label])
                    <div>
                        @if ($img = $L::preview($file))<img src="{{ $img }}" alt="Bengali alphabet chart with English pronunciation ({{ strtolower($label) }}), printable PDF" width="794" height="1000" loading="lazy" class="mb-2 h-auto w-full max-w-60 rounded-lg border border-rule">@endif
                        <p class="font-bold">{{ $label }}</p>
                        <div class="mt-1 flex flex-wrap gap-2">
                            <a href="{{ $C::url('pdf/'.$file.'-letter') }}" rel="nofollow" class="flex min-h-11 items-center rounded-full bg-navy px-4 font-bold text-white">US Letter PDF</a>
                            <a href="{{ $C::url('pdf/'.$file.'-a4') }}" rel="nofollow" class="flex min-h-11 items-center rounded-full border-2 border-navy px-4 font-bold">A4 PDF</a>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="mt-3 text-base">Or <a href="{{ $C::url('charts/alphabet-english/print').'?size=letter' }}" class="inline-flex min-h-11 items-center font-bold underline">open the print page</a> and print straight from your browser.</p>
        </section>

        @foreach ($groups as $g => [$en, $bn, $note])
            <h2 class="mt-8 font-display text-3xl font-extrabold">{{ $en }} <span lang="bn">({{ $bn }})</span></h2>
            <p class="mt-1 font-serif text-lg text-ink2">{{ $note }}</p>
            <ul data-chart="{{ $g }}" class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($sounds[$g] as $l => [$roman, $hint])
                    <li class="rounded-2xl border-2 {{ $g === 'vowels' ? 'border-peach-deep bg-peach-light' : 'border-rule' }} p-3">
                        <span class="flex items-baseline gap-3"><span class="font-display text-5xl font-extrabold {{ $g === 'vowels' ? 'text-red' : '' }}" lang="bn">{{ $l }}</span><b class="text-xl">{{ $roman }}</b></span>
                        <span class="mt-1 block text-base leading-snug text-ink2">{{ $hint }}</span>
                    </li>
                @endforeach
            </ul>
            @if ($g === 'vowels')<div class="print:hidden"><x-ad-slot spot="english" :height="250" /></div>@endif
        @endforeach

        <h2 id="kar" class="mt-8 scroll-mt-20 font-display text-3xl font-extrabold">Vowel signs <span lang="bn">(কার)</span></h2>
        <p class="mt-1 font-serif text-lg text-ink2">After a consonant, a vowel is written as a small sign around it. Some signs come after the letter, some under it, and ি, ে, ৈ are written <em>before</em> it although they are said after. Each sign is shown here with ক (k).</p>
        <div class="mt-3 overflow-x-auto" tabindex="0" role="region" aria-label="Vowel signs">
            <table data-chart="kar" class="w-full text-left">
                <thead><tr class="border-b-2 border-navy text-sm"><th class="py-2 pr-3">With ক</th><th class="py-2 pr-3">Reads</th><th class="py-2 pr-3">Vowel → sign</th><th class="py-2">Example</th></tr></thead>
                <tbody>
                    @foreach ($kar as [$v, $sign, $name, $rname, $ka, $kaRoman, $ex])
                        <tr class="border-b border-rule"><th scope="row" class="py-2 pr-3 font-display text-4xl font-extrabold" lang="bn">{{ $ka }}</th><td class="py-2 pr-3 text-lg font-bold">{{ $kaRoman }}</td><td class="py-2 pr-3 text-lg"><span lang="bn">{{ $v }} → {{ $sign }}</span> {{ $rname }}</td><td class="py-2 text-lg"><span lang="bn" class="font-display text-2xl font-extrabold">{{ $ex[0] }}</span> {{ $ex[1] }}, “{{ $ex[2] }}”</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-2 text-base"><a href="{{ $U('/janun/learn-bengali/kar') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Every consonant with every sign (the full kar chart) →</a></p>

        <section class="mt-10 rounded-3xl bg-sky-tint p-5 text-sky-night print:hidden">
            <h2 class="font-display text-2xl font-extrabold">How to use the chart with a child</h2>
            <ul class="mt-2 list-disc space-y-2 pl-5 font-serif text-lg">
                <li><b>Hang it at a child's eye level</b>, near where homework or meals happen, so it is seen every day.</li>
                <li><b>Don't teach it in chart order.</b> Children read sooner with a few useful letters first (ম, ব, ক and the আ sign make মা, বাবা, কাকা). Our <a href="{{ $C::url('english') }}" class="underline">free course</a> goes in that order, a few letters a lesson.</li>
                <li><b>Say the sound, not a name:</b> "ko", "kho", "go". Point, say it, let the child say it back.</li>
                <li><b>Play "find it":</b> say a sound and let the child point to the letter, then swap roles.</li>
                <li><b>In a Saturday class:</b> give each child the black-and-white copy to colour the letters learnt that week.</li>
                <li><b>The Roman readings are a help for grown-ups</b>, in the simple spelling our course uses (not a formal transliteration). Let children read the Bengali letters, not the English.</li>
            </ul>
        </section>

        <section class="mt-8 print:hidden">
            <h2 class="font-display text-2xl font-extrabold">More free printables and lessons</h2>
            <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                <li><a href="{{ $C::url('flashcards') }}" class="flex min-h-11 items-center rounded-xl border-2 border-navy px-3 py-2 font-bold hover:bg-peach-light">Bengali alphabet flashcards (PDF)</a></li>
                <li><a href="{{ $C::url('worksheets') }}" class="flex min-h-11 items-center rounded-xl border-2 border-navy px-3 py-2 font-bold hover:bg-peach-light">Alphabet worksheets and practice sheets (PDF)</a></li>
                <li><a href="{{ $C::url('pdf/chart-alphabet-tracing-letter') }}" rel="nofollow" class="flex min-h-11 items-center rounded-xl border-2 border-navy px-3 py-2 font-bold hover:bg-peach-light">Alphabet tracing sheet (US Letter PDF)</a></li>
                <li><a href="{{ \App\Support\Tools::url('bangla-handwriting-sheet') }}" class="flex min-h-11 items-center rounded-xl border-2 border-navy px-3 py-2 font-bold hover:bg-peach-light">Make your own handwriting sheet</a></li>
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
