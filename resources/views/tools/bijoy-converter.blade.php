{{-- D376 বিজয় ⇄ ইউনিকোড: its own page (it used to be two tabs of বাংলা টাইপিং, D360). Text and files are converted in the
     reader's browser (resources/js/tools.js, the MIT package unicode2ascii); nothing is uploaded. Ads only after the tool. --}}
@php
    $btn = 'flex min-h-11 items-center justify-center rounded-full border-2 border-navy px-4 font-extrabold hover:bg-paper disabled:opacity-40';
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    {{-- D380: the same page serves /unicode-to-bijoy/, opened the other way round, with its own heading --}}
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" data-tool="bijoy" @if (($start ?? null) === 'unicode') data-start-dir="unicode" @endif>
        <x-side-ad :wide="true" />
        @if (($start ?? null) === 'unicode')
            @include('tools.partials.head', ['h1' => 'ইউনিকোড থেকে বিজয় কনভার্টার', 'lead' => 'অভ্র, ফোন বা ফেসবুকের ইউনিকোড বাংলা পেস্ট করুন, বিজয় (SutonnyMJ) পাবেন: ছাপাখানা, ইলাস্ট্রেটর, ফটোশপ আর পুরোনো ফাইলের জন্য। পুরো Word ফাইলও দিতে পারেন।', 'leadEn' => 'Unicode to Bijoy (SutonnyMJ), text or Word files.'])
        @else
            @include('tools.partials.head', ['h1' => 'বিজয় ⇄ ইউনিকোড কনভার্টার', 'lead' => 'বিজয়ে (SutonnyMJ) লেখা পেস্ট করুন, ইউনিকোড বাংলা পাবেন: ফেসবুক, ই-মেল আর ওয়েবসাইটে চলবে। উল্টোটাও হয়। পুরো Word ফাইলও দিতে পারেন।', 'leadEn' => 'Bijoy to Unicode and Unicode to Bijoy, text or Word files.'])
        @endif

        <div class="mt-5 flex flex-wrap items-center gap-2" role="group" aria-label="কোন দিকে বদলাবেন">
            <button type="button" data-dir="bijoy" aria-pressed="true" class="min-h-11 rounded-full border-2 border-navy px-4 font-bold aria-pressed:bg-navy aria-pressed:text-white">বিজয় → ইউনিকোড</button>
            <button type="button" data-dir="unicode" aria-pressed="false" class="min-h-11 rounded-full border-2 border-navy px-4 font-bold aria-pressed:bg-navy aria-pressed:text-white">ইউনিকোড → বিজয়</button>
            <button type="button" data-swap class="inline-flex min-h-11 items-center gap-1 rounded-full px-3 font-bold text-sky-night underline">⇄ ফলটা উল্টো দিকে আবার বদলান</button>
        </div>

        <div class="mt-3 grid grid-cols-1 overflow-hidden rounded-3xl border-2 border-navy bg-white shadow-[4px_4px_0_#13212C] md:grid-cols-2">
            <div class="grid grid-rows-[auto_1fr] gap-2 p-4">
                <label for="tool-in" class="text-sm font-extrabold text-ink2" data-in-label>বিজয়ের লেখা এখানে পেস্ট করুন</label>
                <textarea id="tool-in" data-in rows="4" autocapitalize="off" autocomplete="off" autocorrect="off" spellcheck="false" lang="en"
                    placeholder="Avwg evsjvq Mvb MvB" class="min-h-28 w-full resize-y rounded-xl border-2 border-rule bg-paper p-3 text-lg leading-relaxed focus:border-sky-deep focus:bg-white md:min-h-56"></textarea>
            </div>
            <div class="grid grid-rows-[auto_1fr_auto] gap-2 border-t-2 border-rule p-4 md:border-l-2 md:border-t-0">
                <span class="text-sm font-extrabold text-ink2" id="tool-out-h" data-out-label>ইউনিকোড বাংলা</span>
                <div data-out lang="bn" role="region" aria-labelledby="tool-out-h" tabindex="0"
                    class="max-h-[28rem] min-h-28 overflow-auto whitespace-pre-wrap break-words font-serif text-xl leading-relaxed md:min-h-56">
                    <noscript><span class="text-base text-ink2">এই টুলটি চালাতে ব্রাউজারে জাভাস্ক্রিপ্ট চালু থাকা দরকার।</span></noscript>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="mr-auto text-sm text-ink2" data-count></span>
                    <button type="button" data-copy class="flex min-h-11 items-center rounded-full bg-red px-5 font-extrabold text-white disabled:opacity-40">কপি করুন</button>
                    <button type="button" data-save="docx" class="{{ $btn }}">Word ফাইল নামান</button>
                    <button type="button" data-save="txt" class="{{ $btn }}">টেক্সট ফাইল নামান</button>
                    <button type="button" data-clear class="{{ $btn }}">মুছে দিন</button>
                </div>
            </div>
            {{-- a file: chosen or dropped; read here, never uploaded (after the result, so on a phone the result shows first) --}}
            <div class="border-t-2 border-rule p-4 md:col-span-2">
                <label data-drop class="flex min-h-16 cursor-pointer flex-wrap items-center gap-x-3 gap-y-1 rounded-xl border-2 border-dashed border-navy/50 p-3 hover:bg-paper focus-within:border-sky-deep">
                    <input type="file" data-file class="sr-only" accept=".docx,.txt,.srt,.csv,.md,application/vnd.openxmlformats-officedocument.wordprocessingml.document,text/plain">
                    <span class="flex min-h-11 items-center rounded-full bg-navy px-4 font-extrabold text-white">ফাইল বেছে নিন</span>
                    <span class="text-sm text-ink2">বা এখানে টেনে আনুন · Word (.docx), টেক্সট (.txt), সাবটাইটেল (.srt) · ২০ MB পর্যন্ত</span>
                </label>
            </div>
        </div>

        {{-- after a file: what happened, and its own download --}}
        <div data-file-result hidden class="mt-3 flex flex-wrap items-center gap-3 rounded-2xl border-2 border-navy bg-paper p-4">
            <p class="mr-auto min-w-0 flex-1 basis-64" data-file-msg></p>
            <button type="button" data-file-all hidden class="{{ $btn }}">ফন্ট যা-ই হোক, সব লেখা বদলান</button>
            <button type="button" data-file-save class="flex min-h-11 items-center rounded-full bg-red px-5 font-extrabold text-white">রূপান্তর করা ফাইল নামান</button>
        </div>
        <p class="mt-2 text-sm text-ink2" data-msg role="status">আপনার লেখা বা ফাইল আমাদের কাছে আসে না: সবটাই আপনার ফোন বা কম্পিউটারে হয়।</p>

        @include('tools.partials.guide')

        <h2 class="mt-10 font-display text-3xl font-extrabold">কেন এই কনভার্টার</h2>
        <ul class="mt-3 grid gap-3 font-serif text-lg leading-relaxed sm:grid-cols-2">
            <li class="rounded-2xl border-2 border-rule bg-white p-4"><b class="font-sans">লেখা কোথাও যায় না।</b> রূপান্তর আপনার ফোন বা কম্পিউটারেই হয়; অফিসের কাগজও নিশ্চিন্তে দিতে পারেন।</li>
            <li class="rounded-2xl border-2 border-rule bg-white p-4"><b class="font-sans">Word ফাইলের সাজসজ্জা থাকে।</b> শুধু বিজয় ফন্টের লেখা বদলায়; ইংরেজি, ছবি, টেবিল যেমন ছিল।</li>
            <li class="rounded-2xl border-2 border-rule bg-white p-4"><b class="font-sans">দুই দিকেই।</b> বিজয় থেকে ইউনিকোড, ইউনিকোড থেকে বিজয়; টেক্সট বা Word ফাইল হিসেবে নামানো যায়।</li>
            <li class="rounded-2xl border-2 border-rule bg-white p-4"><b class="font-sans">ফোনেও চলে।</b> কিছু ইনস্টল করতে হয় না, অ্যাকাউন্টও লাগে না।</li>
        </ul>

        <x-ad-slot spot="tool_faq" :height="250" />   {{-- D379: a long page; between reading sections, far from the tool --}}
        <h2 class="mt-10 font-display text-3xl font-extrabold">বিজয় আর ইউনিকোড: তফাত কী</h2>
        <div class="mt-3 grid gap-3 font-serif text-lg leading-relaxed md:grid-cols-2">
            <p>বিজয় পুরোনো পদ্ধতি। কম্পিউটার আসলে ইংরেজি অক্ষরই রাখে, আর SutonnyMJ-এর মতো বিশেষ ফন্ট সেগুলোকে বাংলার মতো আঁকে। তাই সেই ফন্ট না থাকলে, বা ফেসবুকে পেস্ট করলে, লেখা “Avwg evsjvq”-এর মতো হিজিবিজি দেখায়।</p>
            <p>ইউনিকোডে প্রতিটা বাংলা অক্ষরের নিজের জায়গা আছে, তাই যেকোনো ফোন, কম্পিউটার, ওয়েবসাইট বা ই-মেলে বাংলা বাংলাই দেখায়, খোঁজাও যায়। এখন লেখা রাখার জন্য ইউনিকোডই ঠিক; বিজয় লাগে শুধু যেখানে পুরোনো সফটওয়্যার বা ছাপাখানা চায়।</p>
        </div>
        <div class="mt-3 grid grid-cols-1 items-center gap-2 rounded-2xl border-2 border-rule bg-white p-4 sm:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)]">
            <code class="font-mono text-lg [overflow-wrap:anywhere]" lang="en">Avwg evsjvq Mvb MvB</code><span class="text-xl font-extrabold text-red" aria-hidden="true">→</span><span class="font-serif text-xl" lang="bn">আমি বাংলায় গান গাই</span>
        </div>
        <p class="mt-2 text-sm text-ink2">রূপান্তর করে মুক্ত সফটওয়্যার unicode2ascii (MIT লাইসেন্স); Word ফাইল খোলা আর বানানো হাতপাখার নিজের কোড। সবই আপনার ব্রাউজারে চলে।</p>

        @include('tools.partials.faq')
    </article>
</x-layouts.app>
