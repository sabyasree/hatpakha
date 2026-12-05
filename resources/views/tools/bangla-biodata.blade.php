{{-- D378 জীবনবৃত্তান্ত ও বায়োডাটা: the form is built from templates in resources/js/tools/biodata.js, filled and
     printed in the reader's browser; the answers stay in their own browser (never sent), the photo is not kept. --}}
@php
    $chip = 'min-h-11 rounded-full border-2 border-navy px-4 font-bold aria-pressed:bg-navy aria-pressed:text-white';
    $btn = 'flex min-h-11 items-center justify-center rounded-full border-2 border-navy px-4 font-extrabold hover:bg-paper';
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" data-tool="biodata">
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['lead' => 'চাকরির আবেদনের জীবনবৃত্তান্ত (সিভি) বা বিয়ের বায়োডাটা, বাংলায়, তৈরি ফরম্যাটে: ঘর ভরুন, ছবি দিন, ছাপুন বা PDF রাখুন।', 'leadEn' => 'Bengali CV (jibonbrittanto) and marriage biodata maker.'])

        <div class="mt-5 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] sm:p-6">
            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="কী বানাবেন">
                <button type="button" data-tpl="job" aria-pressed="true" class="{{ $chip }}">চাকরির জীবনবৃত্তান্ত</button>
                <button type="button" data-tpl="marriage" aria-pressed="false" class="{{ $chip }}">বিয়ের বায়োডাটা</button>
                {{-- D379 (UX review): on a phone the page and its print button are below a long form --}}
                <a href="#bio-page" class="inline-flex min-h-11 items-center font-bold text-sky-night underline lg:hidden">দেখুন কেমন হচ্ছে, ছাপুন ↓</a>
            </div>
            <div class="mt-5 grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
                <form data-bio-form class="flex min-w-0 flex-col gap-5" autocomplete="on" novalidate>
                    <noscript><p class="text-ink2">এই টুলটি চালাতে ব্রাউজারে জাভাস্ক্রিপ্ট চালু থাকা দরকার।</p></noscript>
                </form>
                <div id="bio-page" class="flex min-w-0 scroll-mt-20 flex-col gap-3 lg:sticky lg:top-20 lg:self-start">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" data-bio-print class="flex min-h-11 items-center rounded-full bg-red px-5 font-extrabold text-white">ছাপুন বা PDF রাখুন</button>
                        <button type="button" data-bio-word class="{{ $btn }}">Word ফাইল (.docx)</button>
                        <button type="button" data-bio-wipe class="{{ $btn }}">সব মুছে দিন</button>
                    </div>
                    <p class="text-sm text-ink2" data-msg role="status">লেখা শুধু এই যন্ত্রের ব্রাউজারে থাকে, আমাদের কাছে আসে না। ছবি রাখা হয় না।</p>
                    <div data-bio-box class="overflow-hidden rounded-2xl border-2 border-rule bg-paper p-2">
                        <div data-bio-scale class="origin-top-left">
                            <div data-bio-sheet lang="bn" role="region" aria-label="পাতার নমুনা" class="bg-white text-navy"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @include('tools.partials.guide')
        <p class="mt-6"><a href="{{ \App\Support\Tools::url('bangla-typing') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">বাংলা কিবোর্ড নেই? ইংরেজি অক্ষরে লিখে বাংলা পান →</a></p>
        @include('tools.partials.faq')
    </article>
</x-layouts.app>
