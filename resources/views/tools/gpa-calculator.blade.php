{{-- D380/D433 জিপিএ ক্যালকুলেটর: worked out in the reader's browser (resources/js/tools/gpa.js, tested in tests/js/gpa.check.mjs;
     the page script is resources/js/tools/gpa-page.js, its look resources/css/tools/gpa.css). The marks stay in this browser.
     The grade tables below are the same rules, server-rendered for readers and search: SSC/HSC from The Daily Star (4 Jan
     2003), the university scale from the UGC uniform grading. D433: the result is a slip lying on the mat (the GPA, the
     grade and the working); one primary action, copy. --}}
@php
    use App\Support\Bn;
    $ssc = [['৮০–১০০', 'A+', '5.00', '3.00'], ['৭০–৭৯', 'A', '4.00', '2.00'], ['৬০–৬৯', 'A-', '3.50', '1.50'], ['৫০–৫৯', 'B', '3.00', '1.00'],
        ['৪০–৪৯', 'C', '2.00', '0'], ['৩৩–৩৯', 'D', '1.00', '0'], ['০–৩২', 'F', '0.00', '0']];
    $ugc = [['৮০ বা বেশি', 'A+', '4.00'], ['৭৫ থেকে ৮০-এর কম', 'A', '3.75'], ['৭০ থেকে ৭৫-এর কম', 'A-', '3.50'], ['৬৫ থেকে ৭০-এর কম', 'B+', '3.25'],
        ['৬০ থেকে ৬৫-এর কম', 'B', '3.00'], ['৫৫ থেকে ৬০-এর কম', 'B-', '2.75'], ['৫০ থেকে ৫৫-এর কম', 'C+', '2.50'], ['৪৫ থেকে ৫০-এর কম', 'C', '2.25'],
        ['৪০ থেকে ৪৫-এর কম', 'D', '2.00'], ['৪০-এর কম', 'F', '0.00']];
    // gp-in: scroll margin (UX review) so a field the phone scrolls to stays clear of the print bar at the bottom
    $field = 'tl-input gp-in aria-[invalid=true]:border-red';
@endphp
<x-layouts.app :seo="$seo" :share-tags="\App\Support\ShareTags::line('tool')">
    @vite('resources/js/tools.js')
    <article class="tl-page" data-tool="gpa" @isset($preset['mode']) data-gpa-preset="{{ $preset['mode'] }}" @endisset>   {{-- D455: the SSC, HSC or CGPA page opens on its own kind --}}
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['h1More' => 'এসএসসি, এইচএসসি ও সিজিপিএ',
            'lead' => 'প্রতিটি বিষয়ের নম্বর বা গ্রেড দিন: জিপিএ সঙ্গে সঙ্গে, চতুর্থ বিষয়ের বাড়তি পয়েন্টসহ। বিশ্ববিদ্যালয়ের সিজিপিএ ক্রেডিট ধরে।',
            'leadEn' => 'GPA calculator for SSC, HSC and university CGPA.',
            'facts' => [['৫.০০', 'এসএসসি ও এইচএসসি'], ['৪.০০', 'ইউজিসির সিজিপিএ'], ['বিনামূল্যে', 'নম্বর ফোনেই থাকে']]])

        <x-tool.bench>
            <x-slot:desk>
                <x-tool.mat label="আপনার ফলের হিসাব">
                    <div class="tl-behind tl-paper gp-slip gp-behind" aria-hidden="true"></div>
                    <section id="gpa-result" tabindex="-1" class="tl-front tl-paper gp-slip" aria-labelledby="gpa-result-h">
                        <p class="gp-kick">ফলাফলের হিসাব</p>
                        <h2 id="gpa-result-h" class="gp-label" data-gpa-label>আপনার জিপিএ</h2>
                        <p class="gp-value" data-gpa-value>–</p>
                        <p class="gp-grade" data-gpa-grade>নম্বর বা গ্রেড দিলে এখানে ফল দেখাবে।</p>
                        <ul class="gp-work" data-gpa-work></ul>
                        <p class="gp-credit">hatpakha.com</p>
                    </section>
                </x-tool.mat>
                <x-tool.print-bar>
                    <x-slot:mini><b><span data-gpa-mini-label>জিপিএ</span> <span data-gpa-mini-value>–</span></b><span data-gpa-mini-sub>নম্বর দিন</span></x-slot:mini>
                    <x-tool.print-button icon="none" data-gpa-copy>ফল কপি করুন</x-tool.print-button>
                    <button type="button" class="tl-textbtn" data-gpa-reset>সব মুছে নতুন করে</button>
                </x-tool.print-bar>
                <p class="gp-msg" role="status" data-gpa-msg></p>
                <p class="gp-note" data-gpa-note>নিয়ম ঠিক করে শিক্ষা বোর্ড। সরকারি ফল আপনার বোর্ডের ফলাফলেই মিলিয়ে নিন।</p>
            </x-slot:desk>

            <noscript><p class="font-bold text-red">এই হিসাব আপনার ব্রাউজারে হয়; জাভাস্ক্রিপ্ট চালু করুন। নিচের গ্রেডের তালিকা দেখে হাতেও হিসাব করা যায়।</p></noscript>

            <x-tool.segmented name="gpa-mode" label="কোন হিসাব" :options="['ssc' => 'এসএসসি / এইচএসসি', 'uni' => 'বিশ্ববিদ্যালয়']" :value="$preset['mode'] ?? 'ssc'" data-gpa-mode />

            {{-- SSC / HSC --}}
            <div data-gpa-panel="ssc" @if (($preset['mode'] ?? 'ssc') !== 'ssc') hidden @endif>
                <x-tool.section n="১" title="আবশ্যিক বিষয়">
                    <p class="tl-hint mb-3">প্রতিটি বিষয়ে নম্বর (০–১০০) লিখুন, নয়তো গ্রেড বেছে নিন। নম্বর দিলে গ্রেড নিজে বসে যায়। বিষয় কম-বেশি হলে সারি যোগ করুন বা বাদ দিন।</p>
                    <div aria-hidden="true" class="gp-cols gp-ssc"><span>বিষয়</span><span>নম্বর</span><span>গ্রেড</span></div>
                    <ol class="gp-rows" data-gpa-rows="ssc"></ol>
                    <button type="button" class="tl-textbtn" data-gpa-add="ssc">+ আরেকটি বিষয়</button>
                </x-tool.section>
                <x-tool.section n="২" title="চতুর্থ (ঐচ্ছিক) বিষয়">
                    <x-tool.switch id="gpa-fourth-on" label="আমার চতুর্থ বিষয় আছে" hint="চতুর্থ বিষয়ে ২-এর বেশি যা পয়েন্ট, শুধু সেটুকু যোগ হয় (A+ পেলে ৩, A পেলে ২)। এই বিষয়ে F হলে অকৃতকার্য হয় না, শুধু কিছু যোগ হয় না।" data-gpa-fourth-on :checked="true" />
                    <ul data-gpa-fourth class="gp-fourth"></ul>
                </x-tool.section>
            </div>

            {{-- University --}}
            <div data-gpa-panel="uni" @if (($preset['mode'] ?? 'ssc') !== 'uni') hidden @endif>
                <x-tool.section n="১" title="এই সেমিস্টারের কোর্স">
                    <p class="tl-hint mb-3">প্রতিটি কোর্সের ক্রেডিট আর নম্বর (শতকরা, ০–১০০) বা গ্রেড দিন। কোর্সের নাম না দিলেও চলে।</p>
                    <ol class="gp-rows" data-gpa-rows="uni"></ol>
                    <button type="button" class="tl-textbtn" data-gpa-add="uni">+ আরেকটি কোর্স</button>
                </x-tool.section>
                <x-tool.section n="২" title="আগের সেমিস্টার মিলিয়ে">
                    <p class="tl-hint mb-3">না দিলেও চলে। দিলে মোট সিজিপিএ দেখাবে।</p>
                    <div class="tl-row2 tl-keep">
                        <x-tool.field for="gpa-prev-cgpa" label="আগের সিজিপিএ">
                            <input id="gpa-prev-cgpa" data-gpa-prev="cgpa" type="text" inputmode="decimal" autocomplete="off" placeholder="০ থেকে ৪" class="{{ $field }}"></x-tool.field>
                        <x-tool.field for="gpa-prev-credits" label="আগের মোট ক্রেডিট">
                            <input id="gpa-prev-credits" data-gpa-prev="credits" type="text" inputmode="decimal" autocomplete="off" placeholder="মোট ক্রেডিট" class="{{ $field }}"></x-tool.field>
                    </div>
                </x-tool.section>
            </div>
            <x-tool.privacy>নম্বরগুলো আমাদের কাছে আসে না: হিসাব আপনার ব্রাউজারেই হয়, আর লেখা নম্বর শুধু এই ব্রাউজারেই থেকে যায়।</x-tool.privacy>
            <x-tool.more-actions>
                <button type="button" class="tl-textbtn" data-gpa-reset>সব মুছে নতুন করে</button>
            </x-tool.more-actions>
        </x-tool.bench>

        {{-- one row, filled in by gpa-page.js (ids and labels are set there) --}}
        <template data-gpa-tpl="ssc">
            <li class="gp-row gp-ssc">
                <div class="gp-name"><label class="gp-l" data-gpa-l="name">বিষয়ের নাম</label>
                    <input type="text" data-gpa-f="name" autocomplete="off" maxlength="40" class="{{ $field }}"></div>
                <div><label class="gp-l" data-gpa-l="marks">নম্বর</label>
                    <input type="text" inputmode="decimal" data-gpa-f="marks" autocomplete="off" maxlength="6" placeholder="০–১০০" class="{{ $field }}"></div>
                <div><label class="gp-l" data-gpa-l="grade">গ্রেড</label>
                    <select data-gpa-f="grade" class="{{ $field }}"><option value="">বাছুন</option>
                        @foreach ($ssc as [, $g, $p])<option value="{{ $g }}">{{ $g }} ({{ Bn::num($p) }})</option>@endforeach</select></div>
                <button type="button" data-gpa-del class="gp-del" aria-label="এই বিষয় বাদ দিন">×</button>
            </li>
        </template>
        <template data-gpa-tpl="uni">
            <li class="gp-row gp-uni">
                <div class="gp-name"><label class="gp-l" data-gpa-l="name">কোর্স <span class="tl-opt">(না দিলেও চলে)</span></label>
                    <input type="text" data-gpa-f="name" autocomplete="off" maxlength="40" class="{{ $field }}"></div>
                <button type="button" data-gpa-del class="gp-del" aria-label="এই কোর্স বাদ দিন">×</button>
                <div><label class="gp-l" data-gpa-l="credit">ক্রেডিট</label>
                    <input type="text" inputmode="decimal" data-gpa-f="credit" autocomplete="off" maxlength="5" placeholder="৩" class="{{ $field }}"></div>
                <div><label class="gp-l" data-gpa-l="marks">নম্বর %</label>
                    <input type="text" inputmode="decimal" data-gpa-f="marks" autocomplete="off" maxlength="6" placeholder="০–১০০" class="{{ $field }}"></div>
                <div><label class="gp-l" data-gpa-l="grade">গ্রেড</label>
                    <select data-gpa-f="grade" class="{{ $field }}"><option value="">বাছুন</option>
                        @foreach ($ugc as [, $g, $p])<option value="{{ $g }}">{{ $g }} ({{ Bn::num($p) }})</option>@endforeach</select></div>
            </li>
        </template>

        @include('tools.partials.guide')

        <section aria-labelledby="gpa-scales">
            <h2 id="gpa-scales" class="tl-h2">গ্রেড আর পয়েন্টের তালিকা</h2>
            <div class="gp-scales">
                <div class="min-w-0">
                    <h3 class="tl-h3 mt-0">এসএসসি ও এইচএসসি (বাংলাদেশ)</h3>
                    <div class="gp-table-wrap">
                        <table class="gp-table">
                            <caption class="sr-only">এসএসসি ও এইচএসসির নম্বর, গ্রেড ও পয়েন্ট</caption>
                            <thead><tr><th scope="col">নম্বর</th><th scope="col">গ্রেড</th><th scope="col">পয়েন্ট</th><th scope="col">চতুর্থ বিষয়ে বাড়তি</th></tr></thead>
                            <tbody>
                                @foreach ($ssc as [$m, $g, $p, $b])
                                    <tr><td>{{ $m }}</td><th scope="row">{{ $g }}</th><td>{{ Bn::num($p) }}</td><td>{{ Bn::num($b) }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="tl-prose mt-4">জিপিএ = আবশ্যিক বিষয়গুলোর পয়েন্টের যোগফল, সঙ্গে চতুর্থ বিষয়ের বাড়তি পয়েন্ট, ভাগ আবশ্যিক বিষয়ের সংখ্যা। জিপিএ ৫.০০-এর বেশি হয় না। কোনো আবশ্যিক বিষয়ে F পেলে পুরো ফল অকৃতকার্য।</p>
                </div>
                <div class="min-w-0">
                    <h3 class="tl-h3 mt-0">বিশ্ববিদ্যালয় (ইউজিসির অভিন্ন গ্রেড)</h3>
                    <div class="gp-table-wrap">
                        <table class="gp-table">
                            <caption class="sr-only">বিশ্ববিদ্যালয়ের শতকরা নম্বর, গ্রেড ও পয়েন্ট</caption>
                            <thead><tr><th scope="col">নম্বর (%)</th><th scope="col">গ্রেড</th><th scope="col">পয়েন্ট</th></tr></thead>
                            <tbody>
                                @foreach ($ugc as [$m, $g, $p])
                                    <tr><td>{{ $m }}</td><th scope="row">{{ $g }}</th><td>{{ Bn::num($p) }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="tl-prose mt-4">সিজিপিএ সাধারণত এভাবে হয়: প্রতিটি কোর্সের ক্রেডিট × পয়েন্ট যোগ করে, মোট ক্রেডিট দিয়ে ভাগ। কিছু বেসরকারি বিশ্ববিদ্যালয়ের নিজস্ব গ্রেড আছে; নিজের বিশ্ববিদ্যালয়ের নিয়ম মিলিয়ে নিন।</p>
                </div>
            </div>
            <p class="tl-note-box">সূত্র: এসএসসি ও এইচএসসির গ্রেড, <a href="https://www.thedailystar.net/news/hsc-goes-under-new-grade-system" rel="noopener" class="underline" lang="en">The Daily Star, 4 January 2003</a>;
                বিশ্ববিদ্যালয়ের গ্রেড (ইউজিসির সুপারিশ, ২০০৬-০৭ থেকে), <a href="https://www.ru.ac.bd/oia/?p=917" rel="noopener" class="underline">রাজশাহী বিশ্ববিদ্যালয়ের পাতা</a>।</p>
        </section>

        @include('tools.partials.faq')
    </article>
</x-layouts.app>
