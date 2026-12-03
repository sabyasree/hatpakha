{{-- D360 বাংলা টাইপিং (owner approved the mockup): type with English letters, get Bengali to copy. All in the browser
     (resources/js/typing.js); the draft stays only in this browser. Ads: after the tool and the invitation, never on the first screen. --}}
@php
    $U = fn ($p) => \App\Support\Url::to($p);
    $keys = [['k', 'ক'], ['kh', 'খ'], ['g', 'গ'], ['gh', 'ঘ'], ['c', 'চ'], ['ch', 'ছ'], ['j', 'জ'], ['jh', 'ঝ'], ['T', 'ট'], ['Th', 'ঠ'], ['D', 'ড'], ['Dh', 'ঢ'],
        ['t', 'ত'], ['th', 'থ'], ['d', 'দ'], ['dh', 'ধ'], ['n', 'ন'], ['N', 'ণ'], ['p', 'প'], ['ph / f', 'ফ'], ['b', 'ব'], ['bh / v', 'ভ'], ['m', 'ম'], ['z', 'য'],
        ['r', 'র'], ['l', 'ল'], ['sh', 'শ'], ['Sh', 'ষ'], ['s', 'স'], ['h', 'হ'], ['R', 'ড়'], ['y', 'য় / ্য'], ['w', '্ব'], ['ng', 'ং'], ['^', 'ঁ'], ['t``', 'ৎ'],
        ['a', 'া / আ'], ['i', 'ি / ই'], ['I', 'ী / ঈ'], ['u', 'ু / উ'], ['U', 'ূ / ঊ'], ['rri', 'ৃ / ঋ'], ['e', 'ে / এ'], ['OI', 'ৈ / ঐ'], ['O', 'ো / ও'], ['OU', 'ৌ / ঔ'], ['.', '।'], ['$', '৳']];
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/typing.js')
    <article class="relative mx-auto max-w-[1120px] px-5 py-8" data-typing>
        <x-side-ad :wide="true" />
        <h1 class="font-display text-4xl font-extrabold leading-tight sm:text-5xl">বাংলা টাইপিং</h1>
        <p class="mt-2 text-ink2">ইংরেজি অক্ষরে লিখুন, বাংলা হয়ে যাবে। <span lang="en">Type Bengali with English letters.</span></p>

        {{-- D360: three ways to use the desk; the Bijoy converter (MIT package unicode2ascii) loads only when its tab is opened --}}
        <div class="mt-5 flex flex-wrap gap-2" role="group" aria-label="কী করবেন">
            <button type="button" data-typing-mode="phonetic" aria-pressed="true" class="min-h-11 rounded-full border-2 border-navy px-4 font-bold aria-pressed:bg-navy aria-pressed:text-white">ইংরেজি অক্ষরে বাংলা</button>
            <button type="button" data-typing-mode="bijoy" aria-pressed="false" class="min-h-11 rounded-full border-2 border-navy px-4 font-bold aria-pressed:bg-navy aria-pressed:text-white">বিজয় → ইউনিকোড</button>
            <button type="button" data-typing-mode="unicode" aria-pressed="false" class="min-h-11 rounded-full border-2 border-navy px-4 font-bold aria-pressed:bg-navy aria-pressed:text-white">ইউনিকোড → বিজয়</button>
        </div>
        <div class="mt-3 grid grid-cols-1 overflow-hidden rounded-3xl border-2 border-navy bg-white shadow-[4px_4px_0_#13212C] md:grid-cols-2">
            <div class="grid grid-rows-[auto_1fr_auto] gap-2 p-4">
                <label for="typing-in" class="text-sm font-extrabold text-ink2" data-typing-in-label>আপনি লিখছেন (ইংরেজি অক্ষরে)</label>
                <textarea id="typing-in" data-typing-in rows="4" autocapitalize="off" autocomplete="off" autocorrect="off" spellcheck="false" lang="en"
                    placeholder="ami banglay gan gai" class="min-h-28 w-full resize-y rounded-xl md:min-h-48 border-2 border-rule bg-paper p-3 text-lg leading-relaxed focus:border-sky-deep focus:bg-white"></textarea>
                <div class="flex min-h-11 flex-wrap items-center gap-2 text-sm text-ink2" data-typing-alts aria-live="polite"></div>
            </div>
            <div class="grid grid-rows-[auto_1fr_auto] gap-2 border-t-2 border-rule p-4 md:border-l-2 md:border-t-0">
                <span class="text-sm font-extrabold text-ink2" id="typing-out-h" data-typing-out-label>বাংলা</span>
                <div data-typing-out lang="bn" role="region" aria-labelledby="typing-out-h" aria-live="polite" class="min-h-24 whitespace-pre-wrap md:min-h-48 break-words font-serif text-2xl leading-relaxed">
                    <noscript><span class="text-base text-ink2">এই টুলটি চালাতে ব্রাউজারে জাভাস্ক্রিপ্ট চালু থাকা দরকার।</span></noscript>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-sm text-ink2" data-typing-count></span>
                    <div class="flex gap-2">
                        <button type="button" data-typing-copy class="flex min-h-11 items-center rounded-full bg-red px-5 font-extrabold text-white">কপি করুন</button>
                        <button type="button" data-typing-clear class="flex min-h-11 items-center rounded-full border-2 border-navy px-4 font-extrabold">মুছে দিন</button>
                    </div>
                </div>
            </div>
        </div>
        <p class="mt-2 text-sm text-ink2" data-typing-msg role="status">আপনার লেখা আমাদের কাছে আসে না: সবটাই আপনার ফোন বা কম্পিউটারে হয়, আর অসমাপ্ত লেখা শুধু এই ব্রাউজারেই থেকে যায়।</p>

        <a href="{{ $U('/submit') }}" class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-sky-tint p-4 text-sky-night">
            <span><b class="block text-lg">কবিতা বা গল্প লিখছেন?</b>শেষ হলে হাতপাখায় পাঠান। ছাপা হলে শংসাপত্র আর আপনার নিজের লেখকের পাতা।</span>
            <span class="flex min-h-11 items-center rounded-full bg-red px-5 font-extrabold text-white">লেখা পাঠান →</span></a>

        {{-- D360: the first ad only after the tool and the invitation --}}
        <x-ad-slot spot="typing" :height="250" />

        <h2 class="mt-10 font-display text-3xl font-extrabold">কোন অক্ষর কীভাবে লিখবেন</h2>
        <ul class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-6">
            @foreach ($keys as [$k, $b])
                <li class="flex min-h-11 items-center justify-between gap-2 rounded-xl border-2 border-rule bg-white px-3"><code class="font-mono text-ink2">{{ $k }}</code><b class="font-serif text-xl" lang="bn">{{ $b }}</b></li>
            @endforeach
        </ul>
        <div class="mt-4 grid gap-3 font-serif text-lg leading-relaxed sm:grid-cols-2">
            <p>বড় হাতের অক্ষরে শক্ত উচ্চারণ: t → ত, T → ট; n → ন, N → ণ। ফোনে লিখলে প্রথম অক্ষর যেন নিজে থেকে বড় না হয়ে যায়, খেয়াল রাখবেন।</p>
            <p>দুটো ব্যঞ্জন পাশাপাশি লিখলে যুক্তাক্ষর হয়: kSh → ক্ষ, ndr → ন্দ্র। আলাদা রাখতে মাঝে o দিন (kolokata → কলকাতা), অথবা ` চিহ্ন (kol`kata)।</p>
            <p>যে শব্দটা লিখছেন, তার অন্য বানানগুলো বাঁ দিকে লেখার নিচে দেখা যায় (রুপা / রূপা)। একবার বেছে নিলে পরের বারও সেটাই থাকবে।</p>
            <p>সংখ্যা বাংলায় হয়ে যায়: 2026 → ২০২৬। দাঁড়ি পেতে একটা ফুলস্টপ (.), ইংরেজি ফুলস্টপ পেতে দুটো (..)।</p>
        </div>

        <h2 class="mt-10 font-display text-3xl font-extrabold">বিজয়ের লেখা ইউনিকোডে</h2>
        <p class="mt-2 font-serif text-lg leading-relaxed">পুরোনো অফিসের ফাইল বা বিজয়ে টাইপ করা লেখা (SutonnyMJ ফন্টে) “বিজয় → ইউনিকোড” ঘরে পেস্ট করুন: ফেসবুক, ই-মেল আর ওয়েবসাইটে চলবে এমন বাংলা পাবেন। উল্টোটাও হয়: ইউনিকোড বাংলা দিলে বিজয়ের লেখা পাবেন, যা ওয়ার্ডে SutonnyMJ ফন্ট বেছে নিলে ঠিকঠাক দেখাবে।</p>
        <div class="mt-3 grid grid-cols-1 items-center gap-2 rounded-2xl border-2 border-rule bg-white p-4 sm:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)]">
            <code class="font-mono text-lg [overflow-wrap:anywhere]" lang="en">Avwg evsjvq Mvb MvB</code><span class="text-xl font-extrabold text-red" aria-hidden="true">→</span><span class="font-serif text-xl" lang="bn">আমি বাংলায় গান গাই</span>
        </div>
        <p class="mt-2 text-sm text-ink2">রূপান্তর করে মুক্ত সফটওয়্যার unicode2ascii (MIT লাইসেন্স); এটাও আপনার ব্রাউজারেই চলে।</p>

        <x-ad-slot spot="typing" :height="250" />
        <div class="mt-4 flex flex-wrap gap-x-4">
            <a href="{{ $U('/your-name-in-bengali') }}" lang="en" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Your name in Bengali →</a>
            <a href="{{ \App\Support\LearnCourse::url() }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">বাংলা শিখি (ছোটদের জন্য) →</a>
            <a href="{{ $U('/khela') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">বাংলা শব্দের খেলা →</a>
        </div>
    </article>
</x-layouts.app>
