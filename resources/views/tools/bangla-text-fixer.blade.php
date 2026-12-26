{{-- D378/D433 ভাঙা বাংলা লেখা ঠিক করা: text copied from PDFs put right in the reader's browser (resources/js/tools/fixer.js).
     Each fix can be switched off; what was changed is counted; letters a PDF never gave as text are reported, not guessed.
     D433 look: the broken text and the fixes on the bench, the mended text as a sheet on the mat. --}}
@php
    $opts = ['order' => 'উল্টো জায়গার ি-কার, ে-কার, ৈ-কার', 'spaces' => 'কার-চিহ্নের আগের বাড়তি ফাঁকা', 'lines' => 'অনুচ্ছেদের মাঝের ভাঙা লাইন জোড়া', 'invisible' => 'চোখে না-দেখা চিহ্ন', 'dari' => 'দাঁড়ির আগের ফাঁকা, | থেকে ।'];
@endphp
<x-layouts.app :seo="$seo" :share-tags="\App\Support\ShareTags::line('tool')">
    @vite('resources/js/tools.js')
    <article class="tl-page" data-tool="fixer">
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['lead' => 'PDF বা পুরোনো ওয়েবসাইট থেকে কপি করা বাংলায় “িক” লেখা আসছে “কি”-র জায়গায়, ো-কার ভেঙে যাচ্ছে, প্রতিটা লাইন ছিঁড়ে যাচ্ছে? এখানে পেস্ট করুন।', 'leadEn' => 'Fix Bengali text broken by copying from a PDF.',
            'facts' => [['৫ রকম', 'ভুল একবারে'], ['কী বদলাল', 'তার হিসাব'], ['বিনামূল্যে', 'লেখা আমাদের কাছে আসে না']]])

        <x-tool.bench class="tx-bench tx-in-first">
            <x-slot:desk>
                <x-tool.mat label="ঠিক করা লেখা" :inches="8">
                    <div class="tx-sheet">
                        <p class="tx-sheet-h"><b id="fx-out-h">ঠিক করা লেখা</b></p>
                        <div data-out lang="bn" role="region" aria-labelledby="fx-out-h" tabindex="0" class="tx-out font-serif" data-empty="পেস্ট করলেই ঠিক করা লেখা এখানে আসবে।"><noscript><span class="text-base text-ink2">এই টুলটি চালাতে ব্রাউজারে জাভাস্ক্রিপ্ট চালু থাকা দরকার।</span></noscript></div>
                    </div>
                </x-tool.mat>
                <div class="tx-actions">
                    <x-tool.print-button icon="none" data-copy-out>কপি করুন</x-tool.print-button>
                    <button type="button" data-save class="tl-textbtn">টেক্সট ফাইল নামান</button>
                    <p class="tx-msg" data-msg role="status"></p>
                </div>
            </x-slot:desk>

            <div class="tl-f">
                <div class="tx-in-head">
                    <label for="fx-in" class="tl-label">কপি করা লেখা এখানে পেস্ট করুন</label>
                    <button type="button" data-clear class="tl-textbtn">মুছে দিন</button>
                </div>
                <textarea id="fx-in" data-in rows="6" lang="bn" spellcheck="false" placeholder="যে লেখা ভেঙে এসেছে, সেটা এখানে" class="tl-input tx-in"></textarea>
            </div>
            <p data-ansi hidden class="tx-callout">এটা মনে হচ্ছে বিজয়ে (ANSI) লেখা, ভাঙা ইউনিকোড নয়। <a href="{{ \App\Support\Tools::url('bijoy-converter') }}">বিজয় থেকে ইউনিকোড কনভার্টারে দিন →</a></p>
            <p data-unknown hidden class="tx-callout is-red"></p>
            <fieldset class="tl-sec tx-late mt-2">
                <legend class="tl-legend">কী কী ঠিক করব</legend>
                @foreach ($opts as $k => $label)
                    <label class="tl-check"><input type="checkbox" data-opt="{{ $k }}" checked> <span>{{ $label }} <span class="text-ink2" data-n="{{ $k }}"></span></span></label>
                @endforeach
            </fieldset>
            <div class="tx-late"><x-tool.privacy>আপনার লেখা আমাদের কাছে আসে না: সবটাই আপনার ব্রাউজারে হয়।</x-tool.privacy></div>
        </x-tool.bench>

        @include('tools.partials.guide')
        <h2 class="tl-h2">কেমন ভুল ঠিক হয়</h2>
        <div class="tx-scroll">
            <table class="tx-table min-w-[20rem]">
                <thead><tr><th>কপি করে যা আসে</th><th>ঠিক করার পর</th></tr></thead>
                <tbody>
                    @foreach ([['আিম েতামােক ভােলাবািস', 'আমি তোমাকে ভালোবাসি'], ['িবেকেল মােঠ েখলেত যাব', 'বিকেলে মাঠে খেলতে যাব'], ['আম ার বাড়ি ফির ে এলাম', 'আমার বাড়ি ফিরে এলাম'], ["প্রথম লাইনের লেখা\nপরের লাইনে চলে গেল।", 'প্রথম লাইনের লেখা পরের লাইনে চলে গেল।'], ['শেষ হল |', 'শেষ হল।']] as [$a, $b])
                        <tr><td class="whitespace-pre-line">{{ $a }}</td><td>{{ $b }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('tools.partials.faq')
    </article>
</x-layouts.app>
