{{-- D377 ছবিতে বাংলা লেখা: the reader's words drawn on a canvas in their browser with real Bengali fonts (the browser
     shapes conjuncts; image AIs and many apps break them). Their photo never leaves the device. Colours: logo palette. --}}
@php
    $chip = 'min-h-11 rounded-full border-2 border-navy px-4 font-bold aria-pressed:bg-navy aria-pressed:text-white';
    $themes = [
        'kagoj' => ['কাগজ', '#FBEBD8', '#13212C'], 'raat' => ['রাত', '#13212C', '#FFFFFF'], 'lal' => ['লাল', '#CB1B32', '#FFFFFF'],
        'akash' => ['আকাশ', '#DDF1FA', '#12304A'], 'golapi' => ['গোলাপি', '#F08D90', '#13212C'], 'peach' => ['পিচ', '#EFC08D', '#13212C'],
    ];
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" data-tool="photo">
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['lead' => 'বাংলা লেখা দিয়ে স্ট্যাটাস, পোস্ট বা কভারের ছবি বানান, চাইলে নিজের ছবির ওপরে। যুক্তাক্ষর ঠিকঠাক থাকে, অক্ষর ভাঙে না।', 'leadEn' => 'Bengali text on a picture, with conjuncts drawn right.'])

        <div class="mt-5 grid gap-5 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] sm:p-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
            {{-- D379 (UX review): on a phone the picture comes straight after the words, so typing visibly works; the options follow.
                 On a computer the picture stays in view (sticky) beside both parts. --}}
            <div class="flex min-w-0 flex-col gap-4 lg:col-start-1 lg:row-start-1">
                <div>
                    <label for="ph-in" class="text-sm font-extrabold text-ink2">লেখা</label>
                    <textarea id="ph-in" data-in rows="4" lang="bn" maxlength="400" placeholder="আজ আকাশ ভরা মেঘ, মনটা ভালো নেই…"
                        class="mt-1 w-full resize-y rounded-xl border-2 border-rule bg-paper p-3 font-serif text-xl leading-relaxed focus:border-sky-deep focus:bg-white"></textarea>
                    <label class="mt-1 flex min-h-11 items-center gap-3 text-base font-bold"><input type="checkbox" data-phonetic class="h-6 w-6"> ইংরেজি অক্ষরে লিখছি (ami → আমি)</label>
                </div>
                <div>
                    <label for="ph-by" class="text-sm font-extrabold text-ink2">নিচে নাম বা সূত্র <span class="font-normal">(ঐচ্ছিক)</span></label>
                    <input id="ph-by" data-by type="text" maxlength="60" lang="bn" class="mt-1 w-full rounded-xl border-2 border-rule bg-paper p-3 text-lg focus:border-sky-deep focus:bg-white">
                </div>
            </div>
            <div class="flex min-w-0 flex-col gap-4 lg:col-start-1 lg:row-start-2">
                <div role="group" aria-labelledby="ph-size" class="flex flex-wrap gap-2">
                    <span id="ph-size" class="w-full text-sm font-extrabold text-ink2">মাপ</span>
                    <button type="button" data-size="square" aria-pressed="true" class="{{ $chip }}">চৌকো পোস্ট</button>
                    <button type="button" data-size="story" aria-pressed="false" class="{{ $chip }}">স্টোরি / স্ট্যাটাস</button>
                    <button type="button" data-size="cover" aria-pressed="false" class="{{ $chip }}">ফেসবুক কভার</button>
                </div>
                <div role="group" aria-labelledby="ph-theme" class="flex flex-wrap gap-2">
                    <span id="ph-theme" class="w-full text-sm font-extrabold text-ink2">রং</span>
                    @foreach ($themes as $k => [$label, $bg, $fg])
                        <button type="button" data-theme="{{ $k }}" data-bg="{{ $bg }}" data-fg="{{ $fg }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                            class="flex min-h-11 items-center gap-2 rounded-full border-2 border-navy px-3 font-bold aria-pressed:ring-4 aria-pressed:ring-sky-deep">
                            <span aria-hidden="true" class="h-6 w-6 rounded-full border-2 border-navy" style="background: {{ $bg }}"></span>{{ $label }}</button>
                    @endforeach
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <label class="flex min-h-11 cursor-pointer items-center rounded-full bg-navy px-4 font-extrabold text-white focus-within:ring-4 focus-within:ring-sky-deep">
                        <input type="file" data-photo accept="image/*" class="sr-only"> নিজের ছবি দিন</label>
                    <button type="button" data-photo-clear hidden class="flex min-h-11 items-center rounded-full border-2 border-navy px-4 font-bold">ছবি সরান</button>
                </div>
                <div role="group" aria-labelledby="ph-font" class="flex flex-wrap gap-2">
                    <span id="ph-font" class="w-full text-sm font-extrabold text-ink2">অক্ষর</span>
                    <button type="button" data-font="serif" aria-pressed="true" class="{{ $chip }} font-serif">বইয়ের মতো</button>
                    <button type="button" data-font="sans" aria-pressed="false" class="{{ $chip }} font-sans">সোজা</button>
                    <button type="button" data-font="hand" aria-pressed="false" class="{{ $chip }} font-hand">হাতের লেখা</button>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="text-sm font-extrabold text-ink2">লেখার মাপ
                        <input type="range" data-scale min="60" max="140" value="100" class="mt-2 block w-full accent-red"></label>
                    <div role="group" aria-labelledby="ph-align" class="flex flex-wrap gap-2">
                        <span id="ph-align" class="w-full text-sm font-extrabold text-ink2">লেখা বসবে</span>
                        <button type="button" data-align="center" aria-pressed="true" class="{{ $chip }}">মাঝখানে</button>
                        <button type="button" data-align="left" aria-pressed="false" class="{{ $chip }}">বাঁ দিকে</button>
                    </div>
                </div>
                <label class="flex min-h-11 items-center gap-2 text-sm font-bold"><input type="checkbox" data-mark checked> নিচে ছোট করে hatpakha.com থাকুক</label>
            </div>
            <div class="row-start-2 flex min-w-0 flex-col items-center gap-3 lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:sticky lg:top-24 lg:self-start">
                <canvas data-canvas width="1080" height="1080" role="img" aria-label="আপনার ছবি" class="h-auto max-h-[70vh] w-auto max-w-full rounded-2xl border-2 border-rule"></canvas>
                <div class="flex flex-wrap justify-center gap-2">
                    <button type="button" data-photo-share class="flex min-h-11 items-center rounded-full bg-red px-5 font-extrabold text-white">শেয়ার করুন</button>
                    <button type="button" data-save class="flex min-h-11 items-center rounded-full border-2 border-navy px-5 font-extrabold hover:bg-paper">ছবি নামান</button>
                </div>
                <p class="text-center text-sm text-ink2" data-msg role="status">আপনার লেখা আর ছবি আমাদের কাছে আসে না: ছবি আপনার ফোন বা কম্পিউটারেই তৈরি হয়।</p>
            </div>
        </div>

        @include('tools.partials.guide')
        @include('tools.partials.faq')
    </article>
</x-layouts.app>
