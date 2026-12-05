{{-- D377 বাংলা টাইপিং স্পিড টেস্ট: runs in the reader's browser (resources/js/tools.js, scoring in tools/typing-test.js).
     Any Bengali keyboard; Bijoy typed in its old ANSI mode is turned into Unicode before comparing; or English letters
     through our phonetic rules (D360). Passages: App\Support\TypingPassages, written for this page. --}}
@php
    $chip = 'min-h-11 rounded-full border-2 border-navy px-4 font-bold aria-pressed:bg-navy aria-pressed:text-white';
    $stat = 'rounded-2xl border-2 border-rule bg-paper px-3 py-2 text-center';
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" data-tool="typing-test">
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['lead' => 'মিনিটে কটা বাংলা শব্দ টাইপ করেন, আর কত নির্ভুল, দেখে নিন। অভ্র, বিজয়, ফোনের কিবোর্ড, বা ইংরেজি অক্ষরে: যেভাবে লেখেন সেভাবেই।', 'leadEn' => 'Bangla typing speed test: words per minute and accuracy.'])
        <script type="application/json" data-passages>{!! $passagesJson !!}</script>

        <div class="mt-5 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] sm:p-6">
            <div class="flex flex-wrap items-end gap-x-6 gap-y-3">
                <div role="group" aria-labelledby="tt-how" class="flex flex-wrap gap-2">
                    <span id="tt-how" class="w-full text-sm font-extrabold text-ink2">কীভাবে টাইপ করবেন</span>
                    <button type="button" data-mode="own" aria-pressed="true" class="{{ $chip }}">বাংলা কিবোর্ডে</button>
                    <button type="button" data-mode="phonetic" aria-pressed="false" class="{{ $chip }}">ইংরেজি অক্ষরে</button>
                </div>
                <div role="group" aria-labelledby="tt-time" class="flex flex-wrap gap-2">
                    <span id="tt-time" class="w-full text-sm font-extrabold text-ink2">সময়</span>
                    @foreach ([1, 2, 5, 10] as $m)
                        <button type="button" data-time="{{ $m * 60 }}" aria-pressed="{{ $m === 1 ? 'true' : 'false' }}" class="{{ $chip }}">{{ \App\Support\Bn::num((string) $m) }} মিনিট</button>
                    @endforeach
                </div>
                {{-- D379: the speed the reader's own job circular asks for (circulars differ by post, so we never assume one) --}}
                <div class="w-36">
                    <label for="tt-goal" class="text-sm font-extrabold text-ink2">লক্ষ্য (মিনিটে শব্দ)</label>
                    <input id="tt-goal" data-goal type="text" inputmode="numeric" maxlength="3" placeholder="যেমন ২০" class="mt-1 min-h-11 w-full rounded-xl border-2 border-rule bg-paper px-3 text-lg font-bold">
                </div>
                <div class="min-w-0 flex-1 basis-48">
                    <label for="tt-passage" class="text-sm font-extrabold text-ink2">অনুচ্ছেদ</label>
                    <select id="tt-passage" data-passage class="mt-1 min-h-11 w-full rounded-xl border-2 border-rule bg-paper px-3 font-bold">
                        @foreach ($passages as $k => [$title, $level])<option value="{{ $k }}">{{ $title }} ({{ $level }})</option>@endforeach
                    </select>
                </div>
            </div>

            <div class="mt-4 grid grid-cols-3 gap-2" aria-hidden="true">
                <div class="{{ $stat }}"><span class="block text-sm font-extrabold text-ink2">সময় বাকি</span><span class="font-display text-2xl font-extrabold" data-left>১:০০</span></div>
                <div class="{{ $stat }}"><span class="block text-sm font-extrabold text-ink2">মিনিটে শব্দ</span><span class="font-display text-2xl font-extrabold" data-wpm>০</span></div>
                <div class="{{ $stat }}"><span class="block text-sm font-extrabold text-ink2">নির্ভুল</span><span class="font-display text-2xl font-extrabold" data-acc>–</span></div>
            </div>

            <p class="sr-only" id="tt-text-h">এই লেখাটা দেখে টাইপ করুন</p>
            <div data-text lang="bn" aria-labelledby="tt-text-h" role="region" tabindex="0"
                class="mt-4 max-h-48 overflow-y-auto rounded-2xl border-2 border-rule bg-paper p-4 font-serif text-2xl leading-loose sm:max-h-56">
                <noscript><span class="text-base text-ink2">এই টেস্ট চালাতে ব্রাউজারে জাভাস্ক্রিপ্ট চালু থাকা দরকার।</span></noscript>
            </div>

            <label for="tt-type" class="mt-4 block text-sm font-extrabold text-ink2" data-type-label>এখানে টাইপ করুন: প্রথম অক্ষরেই ঘড়ি চালু হবে</label>
            <textarea id="tt-type" data-type rows="3" lang="bn" autocapitalize="off" autocomplete="off" autocorrect="off" spellcheck="false"
                class="mt-1 w-full resize-y rounded-xl border-2 border-navy bg-white p-3 font-serif text-xl leading-relaxed focus:border-sky-deep"></textarea>
            <p data-preview hidden lang="bn" class="mt-2 min-h-8 rounded-xl bg-sky-tint px-3 py-1 font-serif text-xl text-sky-night" aria-live="off"></p>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <button type="button" data-restart class="flex min-h-11 items-center rounded-full border-2 border-navy px-5 font-extrabold hover:bg-paper">আবার শুরু করুন</button>
                <span class="text-sm text-ink2" data-msg role="status"></span>
            </div>
            <p data-phonetic-help hidden class="mt-2 text-base text-ink2">{{-- D379 (UX review): the common mix-ups, checked against our own converter --}}
                অভ্রের নিয়মে লিখুন: <b lang="en">ca</b> → চা, <b lang="en">cha</b> → ছা, <b lang="en">Dhaka</b> → ঢাকা, <b lang="en">sokal</b> → সকাল (<b lang="en">sh</b> দিলে শ), দুটো অক্ষর জুড়ে যাওয়া আটকাতে মাঝে <b lang="en">`</b> (<b lang="en">jan`lar</b> → জানলার)।
                পুরো তালিকা <a href="{{ \App\Support\Tools::url('bangla-typing') }}" class="font-bold text-sky-night underline">বাংলা টাইপিং</a> পাতায়।</p>
        </div>

        {{-- the result, after the time is up or the passage is done --}}
        <section data-result hidden tabindex="-1" class="mt-4 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] sm:p-6" aria-labelledby="tt-result-h">
            <h2 id="tt-result-h" class="font-display text-2xl font-extrabold">আপনার ফল</h2>
            <p class="mt-2 font-display text-5xl font-extrabold text-red"><span data-r-wpm></span> <span class="text-2xl text-navy">শব্দ প্রতি মিনিটে</span></p>
            <p class="mt-1 text-lg" data-r-line></p>
            <p class="mt-1 text-lg font-extrabold" data-r-goal hidden></p>
            <div data-r-history hidden class="mt-3 rounded-2xl bg-paper p-3">
                <p class="text-sm font-extrabold text-ink2">এই যন্ত্রে আপনার আগের চেষ্টা (সবচেয়ে ভালো: <span data-r-best></span>)</p>
                <ol class="mt-1 flex flex-wrap gap-2 text-lg" data-r-tries></ol>
                <p class="mt-1 text-sm text-ink2">রোজ একবার করলে গতি বাড়ে। কাল আবার দেখুন।</p>
            </div>
            <div data-r-wrong hidden class="mt-3">
                <h3 class="font-extrabold">যে শব্দগুলো মেলেনি</h3>
                <ul class="mt-1 flex flex-wrap gap-2 font-serif text-lg" data-r-list></ul>
            </div>
            <canvas data-card width="1080" height="1080" class="mt-4 w-full max-w-xs rounded-2xl border-2 border-rule" role="img" aria-label="ফলের ছবি"></canvas>
            <div class="mt-3 flex flex-wrap gap-2">
                <button type="button" data-r-share class="flex min-h-11 items-center rounded-full bg-red px-5 font-extrabold text-white">ছবি শেয়ার বা নামান</button>
                <button type="button" data-r-copy class="flex min-h-11 items-center rounded-full border-2 border-navy px-5 font-extrabold hover:bg-paper">ফল কপি করুন</button>
                <button type="button" data-restart class="flex min-h-11 items-center rounded-full border-2 border-navy px-5 font-extrabold hover:bg-paper">আবার চেষ্টা করুন</button>
            </div>
        </section>
        <p class="mt-2 text-sm text-ink2">আপনার টাইপ করা লেখা আমাদের কাছে আসে না: টেস্ট পুরোটাই আপনার ব্রাউজারে চলে।</p>

        @include('tools.partials.guide')
        @include('tools.partials.faq')
    </article>
</x-layouts.app>
