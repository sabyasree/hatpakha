{{-- D376/D433 বিজয় ⇄ ইউনিকোড: its own page (it used to be two tabs of বাংলা টাইপিং, D360). Text and files are converted in the
     reader's browser (resources/js/tools.js, the MIT package unicode2ascii); nothing is uploaded. D433 look: the text you
     paste on the bench, the converted text as a sheet on the mat (resources/css/tools/text.css). Ads only after the tool. --}}
@php($uni = ($start ?? null) === 'unicode')
<x-layouts.app :seo="$seo" :share-tags="\App\Support\ShareTags::line('tool')">
    @vite('resources/js/tools.js')
    {{-- D380: the same page serves /unicode-to-bijoy/, opened the other way round, with its own heading --}}
    <article class="tl-page" data-tool="bijoy" @if ($uni) data-start-dir="unicode" @endif>
        <x-side-ad :wide="true" />
        @if ($uni)
            @include('tools.partials.head', ['h1' => 'ইউনিকোড থেকে বিজয় কনভার্টার', 'lead' => 'অভ্র, ফোন বা ফেসবুকের ইউনিকোড বাংলা পেস্ট করুন, বিজয় (SutonnyMJ) পাবেন: ছাপাখানা, ইলাস্ট্রেটর আর পুরোনো ফাইলের জন্য। পুরো Word ফাইলও দিতে পারেন।', 'leadEn' => 'Unicode to Bijoy (SutonnyMJ), text or Word files.',
                'facts' => [['SutonnyMJ', 'ফন্টে বসানো Word ফাইল'], ['দুই দিকেই', 'উল্টোটাও হয়'], ['বিনামূল্যে', 'লেখা আমাদের কাছে আসে না']]])
        @else
            @include('tools.partials.head', ['h1' => 'বিজয় ⇄ ইউনিকোড কনভার্টার', 'lead' => 'বিজয়ে (SutonnyMJ) লেখা পেস্ট করুন, ইউনিকোড বাংলা পাবেন: ফেসবুক, ই-মেল আর ওয়েবসাইটে চলবে। উল্টোটাও হয়। পুরো Word ফাইলও দিতে পারেন।', 'leadEn' => 'Bijoy to Unicode and Unicode to Bijoy, text or Word files.',
                'facts' => [['দুই দিকেই', 'বিজয় ⇄ ইউনিকোড'], ['Word ফাইল', 'সাজসজ্জা ঠিক রেখে'], ['বিনামূল্যে', 'লেখা আমাদের কাছে আসে না']]])
        @endif

        <x-tool.bench class="tx-bench tx-in-first">
            <x-slot:desk>
                <x-tool.mat label="রূপান্তর করা লেখা" :inches="8">
                    <div class="tx-sheet">
                        <p class="tx-sheet-h"><b id="tool-out-h" data-out-label>ইউনিকোড বাংলা</b><span data-count></span></p>
                        <div data-out lang="bn" role="region" aria-labelledby="tool-out-h" tabindex="0" data-empty="ওপরে বা বাঁ দিকের ঘরে লেখা দিলেই রূপান্তর এখানে আসবে।"
                            class="tx-out font-serif text-xl"><noscript><span class="text-base text-ink2">এই টুলটি চালাতে ব্রাউজারে জাভাস্ক্রিপ্ট চালু থাকা দরকার।</span></noscript></div>
                    </div>
                </x-tool.mat>
                <div class="tx-actions">
                    <x-tool.print-button icon="none" data-copy disabled>কপি করুন</x-tool.print-button>
                    <button type="button" data-save="docx" class="tl-textbtn">Word ফাইল নামান</button>
                    <button type="button" data-save="txt" class="tl-textbtn">টেক্সট ফাইল নামান</button>
                    <p class="tx-msg" data-msg role="status"></p>
                </div>
                {{-- after a file: what happened, and its own download --}}
                <div data-file-result hidden class="tx-file">
                    <p data-file-msg></p>
                    <button type="button" data-file-all hidden class="tx-btn2">ফন্ট যা-ই হোক, সব লেখা বদলান</button>
                    <button type="button" data-file-save class="tx-btn-navy">রূপান্তর করা ফাইল নামান</button>
                </div>
            </x-slot:desk>

            <div class="tl-f">
                <span class="tl-label" id="bj-dir-l">কোন দিকে বদলাবেন</span>
                <div class="tx-seg" role="group" aria-labelledby="bj-dir-l">
                    <button type="button" data-dir="bijoy" aria-pressed="{{ $uni ? 'false' : 'true' }}">বিজয় → ইউনিকোড</button>
                    <button type="button" data-dir="unicode" aria-pressed="{{ $uni ? 'true' : 'false' }}">ইউনিকোড → বিজয়</button>
                </div>
                <div class="tx-quiet"><button type="button" data-swap class="tl-textbtn">⇄ ফলটা উল্টো দিকে আবার বদলান</button></div>
            </div>
            <div class="tl-f">
                <div class="tx-in-head">
                    <label for="tool-in" class="tl-label" data-in-label>বিজয়ের লেখা এখানে পেস্ট করুন</label>
                    <button type="button" data-clear class="tl-textbtn">মুছে দিন</button>
                </div>
                <textarea id="tool-in" data-in rows="6" autocapitalize="off" autocomplete="off" autocorrect="off" spellcheck="false" lang="en"
                    placeholder="Avwg evsjvq Mvb MvB" class="tl-input tx-in"></textarea>
            </div>
            {{-- a file: chosen or dropped; read here, never uploaded --}}
            <div class="tl-f tx-late">
                <span class="tl-label">অথবা পুরো ফাইল</span>
                <label data-drop class="tx-drop">
                    <input type="file" data-file class="sr-only" accept=".docx,.txt,.srt,.csv,.md,application/vnd.openxmlformats-officedocument.wordprocessingml.document,text/plain">
                    <span class="tx-drop-go">ফাইল বেছে নিন</span>
                    <span class="tl-hint">বা এখানে টেনে আনুন · Word (.docx), টেক্সট (.txt), সাবটাইটেল (.srt) · ২০ MB পর্যন্ত</span>
                </label>
            </div>
            <div class="tx-late"><x-tool.privacy>আপনার লেখা বা ফাইল আমাদের কাছে আসে না: সবটাই আপনার ফোন বা কম্পিউটারে হয়।</x-tool.privacy></div>
        </x-tool.bench>

        @include('tools.partials.guide')

        <h2 class="tl-h2">কেন এই কনভার্টার</h2>
        <ul class="tx-points">
            <li><b>লেখা কোথাও যায় না।</b> রূপান্তর আপনার ফোন বা কম্পিউটারেই হয়; অফিসের কাগজও নিশ্চিন্তে দিতে পারেন।</li>
            <li><b>Word ফাইলের সাজসজ্জা থাকে।</b> শুধু বিজয় ফন্টের লেখা বদলায়; ইংরেজি, ছবি, টেবিল যেমন ছিল।</li>
            <li><b>দুই দিকেই।</b> বিজয় থেকে ইউনিকোড, ইউনিকোড থেকে বিজয়; টেক্সট বা Word ফাইল হিসেবে নামানো যায়।</li>
            <li><b>ফোনেও চলে।</b> কিছু ইনস্টল করতে হয় না, অ্যাকাউন্টও লাগে না।</li>
        </ul>

        <h2 class="tl-h2">বিজয় আর ইউনিকোড: তফাত কী</h2>
        <div class="tl-prose">
            <p>বিজয় পুরোনো পদ্ধতি। কম্পিউটার আসলে ইংরেজি অক্ষরই রাখে, আর SutonnyMJ-এর মতো বিশেষ ফন্ট সেগুলোকে বাংলার মতো আঁকে। তাই সেই ফন্ট না থাকলে, বা ফেসবুকে পেস্ট করলে, লেখা “Avwg evsjvq”-এর মতো হিজিবিজি দেখায়।</p>
            <p>ইউনিকোডে প্রতিটা বাংলা অক্ষরের নিজের জায়গা আছে, তাই যেকোনো ফোন, কম্পিউটার, ওয়েবসাইট বা ই-মেলে বাংলা বাংলাই দেখায়, খোঁজাও যায়। এখন লেখা রাখার জন্য ইউনিকোডই ঠিক; বিজয় লাগে শুধু যেখানে পুরোনো সফটওয়্যার বা ছাপাখানা চায়।</p>
        </div>
        <div class="tx-sample">
            <code lang="en">Avwg evsjvq Mvb MvB</code><b aria-hidden="true">→</b><span lang="bn">আমি বাংলায় গান গাই</span>
        </div>
        <p class="tl-note-box">রূপান্তর করে মুক্ত সফটওয়্যার unicode2ascii (MIT লাইসেন্স); Word ফাইল খোলা আর বানানো হাতপাখার নিজের কোড। সবই আপনার ব্রাউজারে চলে।</p>

        @include('tools.partials.faq')
    </article>
</x-layouts.app>
