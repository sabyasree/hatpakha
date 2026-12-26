{{-- D360/D433 বাংলা টাইপিং (owner approved the mockup): type with English letters, get Bengali to copy. All in the browser
     (resources/js/typing.js); the draft stays only in this browser. D433 look: what you type on the bench, the Bengali as a
     sheet on the mat (resources/css/tools/text.css). Ads: after the tool and the invitation, never on the first screen. --}}
@php
    $U = fn ($p) => \App\Support\Url::to($p);
    $keys = [['k', 'ক'], ['kh', 'খ'], ['g', 'গ'], ['gh', 'ঘ'], ['c', 'চ'], ['ch', 'ছ'], ['j', 'জ'], ['jh', 'ঝ'], ['T', 'ট'], ['Th', 'ঠ'], ['D', 'ড'], ['Dh', 'ঢ'],
        ['t', 'ত'], ['th', 'থ'], ['d', 'দ'], ['dh', 'ধ'], ['n', 'ন'], ['N', 'ণ'], ['p', 'প'], ['ph / f', 'ফ'], ['b', 'ব'], ['bh / v', 'ভ'], ['m', 'ম'], ['z', 'য'],
        ['r', 'র'], ['l', 'ল'], ['sh', 'শ'], ['Sh', 'ষ'], ['s', 'স'], ['h', 'হ'], ['R', 'ড়'], ['y', 'য় / ্য'], ['w', '্ব'], ['ng', 'ং'], ['^', 'ঁ'], ['t``', 'ৎ'],
        ['a', 'া / আ'], ['i', 'ি / ই'], ['I', 'ী / ঈ'], ['u', 'ু / উ'], ['U', 'ূ / ঊ'], ['rri', 'ৃ / ঋ'], ['e', 'ে / এ'], ['OI', 'ৈ / ঐ'], ['O', 'ো / ও'], ['OU', 'ৌ / ঔ'], ['.', '।'], ['$', '৳']];
@endphp
<x-layouts.app :seo="$seo" :share-tags="\App\Support\ShareTags::line('tool')">
    @vite('resources/js/typing.js')
    <article class="tl-page" data-typing data-tool="typing">
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['h1' => 'বাংলা টাইপিং', 'lead' => 'ইংরেজি অক্ষরে লিখুন, বাংলা হয়ে যাবে: ami → আমি। কিছু ইনস্টল করতে হয় না।', 'leadEn' => 'Type Bengali with English letters.',
            'facts' => [['ami → আমি', 'যেমন বলেন তেমন লিখুন'], ['যুক্তাক্ষর', 'নিজে থেকেই'], ['বিনামূল্যে', 'লেখা আমাদের কাছে আসে না']]])

        <x-tool.bench class="tx-bench tx-in-first">
            <x-slot:desk>
                <x-tool.mat label="বাংলা লেখা" :inches="8">
                    <div class="tx-sheet">
                        <p class="tx-sheet-h"><b id="typing-out-h" data-typing-out-label>বাংলা</b><span data-typing-count></span></p>
                        <div data-typing-out lang="bn" role="region" aria-labelledby="typing-out-h" aria-live="polite" class="tx-out font-serif" data-empty="ইংরেজি অক্ষরে লিখলেই বাংলা এখানে আসবে।"><noscript><span class="text-base text-ink2">এই টুলটি চালাতে ব্রাউজারে জাভাস্ক্রিপ্ট চালু থাকা দরকার।</span></noscript></div>
                    </div>
                </x-tool.mat>
                <div class="tx-actions">
                    <x-tool.print-button icon="none" data-typing-copy>কপি করুন</x-tool.print-button>
                    <p class="tx-msg" data-typing-msg role="status"></p>
                </div>
            </x-slot:desk>

            <div class="tl-f">
                <div class="tx-in-head">
                    <label for="typing-in" class="tl-label" data-typing-in-label>আপনি লিখছেন (ইংরেজি অক্ষরে)</label>
                    <button type="button" data-typing-clear class="tl-textbtn">মুছে দিন</button>
                </div>
                <textarea id="typing-in" data-typing-in rows="6" autocapitalize="off" autocomplete="off" autocorrect="off" spellcheck="false" lang="en"
                    placeholder="ami banglay gan gai" aria-describedby="typing-in-hint" class="tl-input tx-in"></textarea>
                <p class="tl-hint" id="typing-in-hint">বড় হাতের অক্ষরে শক্ত উচ্চারণ: t → ত, T → ট। পুরো তালিকা নিচে।</p>
                <div class="tl-suggest" data-typing-alts aria-live="polite"></div>
            </div>
            <div class="tx-late"><x-tool.privacy>আপনার লেখা আমাদের কাছে আসে না: সবটাই আপনার ফোন বা কম্পিউটারে হয়, আর অসমাপ্ত লেখা শুধু এই ব্রাউজারেই থেকে যায়।</x-tool.privacy></div>
            {{-- D376: the Bijoy converter has its own page now (/bijoy-converter/) --}}
            <p class="tl-hint tx-late mt-4">বিজয়ের (SutonnyMJ) লেখা ইউনিকোডে বদলাতে চান? <a href="{{ $U('/bijoy-converter') }}" class="tl-next">বিজয় থেকে ইউনিকোড কনভার্টার →</a></p>
        </x-tool.bench>

        <div class="tl-after print:hidden">
            <div class="tl-onward">
                <a href="{{ \App\Support\Tools::url('bangla-typing-test') }}" class="tl-next">এর পরে: বাংলা টাইপিং স্পিড টেস্ট →</a>
                @include('tools.partials.share')
            </div>
            <a href="{{ $U('/submit') }}" class="tl-invite">
                <span><b>কবিতা বা গল্প লিখছেন?</b>শেষ হলে হাতপাখায় পাঠান। ছাপা হলে শংসাপত্র আর আপনার নিজের লেখকের পাতা।</span>
                <span class="tl-invite-go">লেখা পাঠান →</span></a>
        </div>

        {{-- D360: the first ad only after the tool and the invitation --}}
        <x-tool.ad spot="tool" />

        <h2 class="tl-h2">কোন অক্ষর কীভাবে লিখবেন</h2>
        <ul class="tx-keys">
            @foreach ($keys as [$k, $b])
                <li><code>{{ $k }}</code><b lang="bn">{{ $b }}</b></li>
            @endforeach
        </ul>
        <div class="tl-prose mt-6">
            <p>বড় হাতের অক্ষরে শক্ত উচ্চারণ: t → ত, T → ট; n → ন, N → ণ। ফোনে লিখলে প্রথম অক্ষর যেন নিজে থেকে বড় না হয়ে যায়, খেয়াল রাখবেন।</p>
            <p>দুটো ব্যঞ্জন পাশাপাশি লিখলে যুক্তাক্ষর হয়: kSh → ক্ষ, ndr → ন্দ্র। আলাদা রাখতে মাঝে o দিন (kolokata → কলকাতা), অথবা ` চিহ্ন (kol`kata)।</p>
            <p>যে শব্দটা লিখছেন, তার অন্য বানানগুলো লেখার ঘরের নিচে দেখা যায় (রুপা / রূপা)। একবার বেছে নিলে পরের বারও সেটাই থাকবে।</p>
            <p>সংখ্যা বাংলায় হয়ে যায়: 2026 → ২০২৬। দাঁড়ি পেতে একটা ফুলস্টপ (.), ইংরেজি ফুলস্টপ পেতে দুটো (..)।</p>
        </div>

        <div class="tx-links">
            <a href="{{ $U('/your-name-in-bengali') }}" lang="en" class="tl-next">Your name in Bengali →</a>
            <a href="{{ \App\Support\LearnCourse::url() }}" class="tl-next">বাংলা শিখি (ছোটদের জন্য) →</a>
            <a href="{{ $U('/khela') }}" class="tl-next">বাংলা শব্দের খেলা →</a>
        </div>
        @include('tools.partials.faq')
    </article>
</x-layouts.app>
