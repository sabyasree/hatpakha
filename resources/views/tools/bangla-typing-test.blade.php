{{-- D377/D433 বাংলা টাইপিং স্পিড টেস্ট: runs in the reader's browser (resources/js/tools.js, scoring in tools/typing-test.js).
     Any Bengali keyboard; Bijoy typed in its old ANSI mode is turned into Unicode before comparing; or English letters
     through our phonetic rules (D360). Passages: App\Support\TypingPassages, written for this page. D433 look: the passage
     lies as a sheet on the mat with the clock above it and the typing box under it; the settings sit quietly on the bench. --}}
<x-layouts.app :seo="$seo" :share-tags="\App\Support\ShareTags::line('tool')">
    @vite('resources/js/tools.js')
    <article class="tl-page" data-tool="typing-test">
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['lead' => 'মিনিটে কটা বাংলা শব্দ টাইপ করেন, আর কত নির্ভুল, দেখে নিন। অভ্র, বিজয়, ফোনের কিবোর্ড, বা ইংরেজি অক্ষরে: যেভাবে লেখেন সেভাবেই।', 'leadEn' => 'Bangla typing speed test: words per minute and accuracy.',
            'facts' => [['১ থেকে ১০', 'মিনিটের টেস্ট'], ['যেকোনো কিবোর্ড', 'অভ্র, বিজয়, ফোন'], ['বিনামূল্যে', 'লেখা আমাদের কাছে আসে না']]])
        <script type="application/json" data-passages>{!! $passagesJson !!}</script>

        <x-tool.bench class="tx-bench">
            <x-slot:desk>
                <x-tool.mat label="টাইপিং টেস্ট" :inches="8">
                    <dl class="tt-stats" aria-hidden="true">
                        <div><dt>সময় বাকি</dt><dd data-left>১:০০</dd></div>
                        <div><dt>মিনিটে শব্দ</dt><dd data-wpm>০</dd></div>
                        <div><dt>নির্ভুল</dt><dd data-acc>–</dd></div>
                    </dl>
                    <div class="tx-sheet is-peach">
                        <p class="tx-sheet-h" id="tt-text-h"><b>এই লেখাটা দেখে টাইপ করুন</b></p>
                        <div data-text lang="bn" aria-labelledby="tt-text-h" role="region" tabindex="0" class="tt-text"><noscript><span class="text-base text-ink2">এই টেস্ট চালাতে ব্রাউজারে জাভাস্ক্রিপ্ট চালু থাকা দরকার।</span></noscript></div>
                    </div>
                    <div class="tt-type">
                        <label for="tt-type" data-type-label>এখানে টাইপ করুন: প্রথম অক্ষরেই ঘড়ি চালু হবে</label>
                        <textarea id="tt-type" data-type rows="3" lang="bn" autocapitalize="off" autocomplete="off" autocorrect="off" spellcheck="false" class="tl-input"></textarea>
                        <p data-preview hidden lang="bn" class="tt-preview" aria-live="off"></p>
                    </div>
                    <div class="tt-bar">
                        <button type="button" data-restart class="tl-textbtn">আবার শুরু করুন</button>
                        <span data-msg role="status"></span>
                    </div>
                </x-tool.mat>
            </x-slot:desk>

            <div class="tl-f">
                <span class="tl-label" id="tt-how">কীভাবে টাইপ করবেন</span>
                <div class="tx-seg" role="group" aria-labelledby="tt-how">
                    <button type="button" data-mode="own" aria-pressed="true">বাংলা কিবোর্ডে</button>
                    <button type="button" data-mode="phonetic" aria-pressed="false">ইংরেজি অক্ষরে</button>
                </div>
                <p data-phonetic-help hidden class="tl-hint">{{-- D379 (UX review): the common mix-ups, checked against our own converter --}}
                    অভ্রের নিয়মে লিখুন: <b lang="en">ca</b> → চা, <b lang="en">cha</b> → ছা, <b lang="en">Dhaka</b> → ঢাকা, <b lang="en">sokal</b> → সকাল (<b lang="en">sh</b> দিলে শ), দুটো অক্ষর জুড়ে যাওয়া আটকাতে মাঝে <b lang="en">`</b> (<b lang="en">jan`lar</b> → জানলার)।
                    পুরো তালিকা <a href="{{ \App\Support\Tools::url('bangla-typing') }}" class="font-bold text-sky-night underline">বাংলা টাইপিং</a> পাতায়।</p>
            </div>
            <div class="tl-f">
                <span class="tl-label" id="tt-time">সময়</span>
                <div class="tx-seg" role="group" aria-labelledby="tt-time">
                    @foreach ([1, 2, 5, 10] as $m)
                        <button type="button" data-time="{{ $m * 60 }}" aria-pressed="{{ $m === 1 ? 'true' : 'false' }}">{{ \App\Support\Bn::num((string) $m) }} মিনিট</button>
                    @endforeach
                </div>
            </div>
            <x-tool.field for="tt-passage" label="অনুচ্ছেদ">
                <select id="tt-passage" data-passage class="tl-input">
                    @foreach ($passages as $k => [$title, $level])<option value="{{ $k }}">{{ $title }} ({{ $level }})</option>@endforeach
                </select>
            </x-tool.field>
            {{-- D379: the speed the reader's own job circular asks for (circulars differ by post, so we never assume one) --}}
            <x-tool.field for="tt-goal" label="লক্ষ্য (মিনিটে শব্দ)" optional="(না দিলেও চলে)" hint="চাকরির বিজ্ঞপ্তিতে যে গতি চেয়েছে, সেটা দিন: শেষে মিলিয়ে দেখাবে।">
                <input id="tt-goal" data-goal type="text" inputmode="numeric" maxlength="3" aria-describedby="tt-goal-hint" class="tl-input max-w-40">
            </x-tool.field>
            <x-tool.privacy>আপনার টাইপ করা লেখা আমাদের কাছে আসে না: টেস্ট পুরোটাই আপনার ব্রাউজারে চলে।</x-tool.privacy>
        </x-tool.bench>

        {{-- the result, after the time is up or the passage is done --}}
        <section data-result hidden tabindex="-1" class="tt-result" aria-labelledby="tt-result-h">
            <div>
                <h2 id="tt-result-h">আপনার ফল</h2>
                <p class="tt-big"><span data-r-wpm></span><small>শব্দ প্রতি মিনিটে</small></p>
                <p class="tt-line" data-r-line></p>
                <p class="tt-line font-bold" data-r-goal hidden></p>
                <div data-r-history hidden>
                    <p class="tt-sub">এই যন্ত্রে আপনার আগের চেষ্টা (সবচেয়ে ভালো: <span data-r-best></span>)</p>
                    <ol class="tt-chips" data-r-tries></ol>
                    <p class="tl-hint mt-2">রোজ একবার করলে গতি বাড়ে। কাল আবার দেখুন।</p>
                </div>
                <div data-r-wrong hidden>
                    <h3 class="tt-sub">যে শব্দগুলো মেলেনি</h3>
                    <ul class="tt-chips" data-r-list></ul>
                </div>
                <div class="tx-actions px-0">
                    <x-tool.print-button icon="download" data-r-share>ছবি শেয়ার বা নামান</x-tool.print-button>
                    <button type="button" data-r-copy class="tl-textbtn">ফল কপি করুন</button>
                    <button type="button" data-restart class="tl-textbtn">আবার চেষ্টা করুন</button>
                </div>
            </div>
            <div class="tl-mat tt-mat">
                <canvas data-card width="1080" height="1080" role="img" aria-label="ফলের ছবি"></canvas>
            </div>
        </section>

        @include('tools.partials.guide')
        @include('tools.partials.faq')
    </article>
</x-layouts.app>
