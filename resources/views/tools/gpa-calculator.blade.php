{{-- D380 জিপিএ ক্যালকুলেটর: worked out in the reader's browser (resources/js/tools/gpa.js, tested in tests/js/gpa.check.mjs;
     the page script is resources/js/tools/gpa-page.js). The marks stay in this browser. The grade tables below are the same rules,
     server-rendered for readers and search: SSC/HSC from The Daily Star (4 Jan 2003), the university scale from the UGC uniform grading. --}}
@php
    use App\Support\Bn;
    $ssc = [['৮০–১০০', 'A+', '5.00', '3.00'], ['৭০–৭৯', 'A', '4.00', '2.00'], ['৬০–৬৯', 'A-', '3.50', '1.50'], ['৫০–৫৯', 'B', '3.00', '1.00'],
        ['৪০–৪৯', 'C', '2.00', '0'], ['৩৩–৩৯', 'D', '1.00', '0'], ['০–৩২', 'F', '0.00', '0']];
    $ugc = [['৮০ বা বেশি', 'A+', '4.00'], ['৭৫ থেকে ৮০-এর কম', 'A', '3.75'], ['৭০ থেকে ৭৫-এর কম', 'A-', '3.50'], ['৬৫ থেকে ৭০-এর কম', 'B+', '3.25'],
        ['৬০ থেকে ৬৫-এর কম', 'B', '3.00'], ['৫৫ থেকে ৬০-এর কম', 'B-', '2.75'], ['৫০ থেকে ৫৫-এর কম', 'C+', '2.50'], ['৪৫ থেকে ৫০-এর কম', 'C', '2.25'],
        ['৪০ থেকে ৪৫-এর কম', 'D', '2.00'], ['৪০-এর কম', 'F', '0.00']];
    $field = 'mt-1 min-h-12 w-full scroll-mb-36 rounded-xl border-2 border-rule bg-paper px-3 text-base focus:border-sky-deep focus:bg-white aria-[invalid=true]:border-red';
    // scroll-mb-36 (UX review): a field the phone scrolls to stays clear of the sticky GPA bar at the bottom
    $small = 'text-sm font-extrabold text-ink2';
    $chip = 'flex min-h-11 items-center rounded-full border-2 border-navy px-4 font-extrabold hover:bg-paper aria-pressed:bg-navy aria-pressed:text-white';
    $btn = 'flex min-h-11 items-center justify-center rounded-full border-2 border-navy px-4 font-extrabold hover:bg-paper';
    $th = 'border-2 border-rule bg-peach-light px-3 py-2 text-left font-extrabold';
    $td = 'border-2 border-rule px-3 py-2';
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" data-tool="gpa">
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['lead' => 'এসএসসি বা এইচএসসির প্রতিটি বিষয়ের নম্বর বা গ্রেড দিন: জিপিএ সঙ্গে সঙ্গে, চতুর্থ বিষয়ের বাড়তি পয়েন্টসহ। বিশ্ববিদ্যালয়ের সিজিপিএ ক্রেডিট ধরে, আগের সেমিস্টার মিলিয়ে।', 'leadEn' => 'GPA calculator for SSC, HSC and university CGPA.'])

        <div class="mt-5 flex flex-wrap gap-2" role="group" aria-label="কোন হিসাব">
            <button type="button" class="{{ $chip }}" data-gpa-mode="ssc" aria-pressed="true">এসএসসি / এইচএসসি</button>
            <button type="button" class="{{ $chip }}" data-gpa-mode="uni" aria-pressed="false">বিশ্ববিদ্যালয় (সিজিপিএ)</button>
        </div>

        <div class="mt-3 grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="min-w-0 rounded-3xl border-2 border-navy bg-white p-3 shadow-[4px_4px_0_#13212C] sm:p-5">
                <noscript><p class="font-bold text-red">এই হিসাব আপনার ব্রাউজারে হয়; জাভাস্ক্রিপ্ট চালু করুন। নিচের গ্রেডের তালিকা দেখে হাতেও হিসাব করা যায়।</p></noscript>

                {{-- SSC / HSC --}}
                <section data-gpa-panel="ssc" aria-labelledby="gpa-ssc-h">
                    <h2 id="gpa-ssc-h" class="font-display text-xl font-extrabold">আবশ্যিক বিষয়</h2>
                    <p class="text-sm text-ink2">প্রতিটি বিষয়ে নম্বর (০–১০০) লিখুন, নয়তো গ্রেড বেছে নিন। নম্বর দিলে গ্রেড নিজে বসে যায়। আপনার বিষয় কম-বেশি হলে সারি যোগ করুন বা বাদ দিন।</p>
                    <div aria-hidden="true" class="mt-3 hidden grid-cols-[minmax(0,1fr)_7rem_8rem_3rem] gap-2 {{ $small }} sm:grid"><span>বিষয়ের নাম</span><span>নম্বর</span><span>গ্রেড</span></div>
                    <ol class="mt-3 grid gap-2 sm:mt-1" data-gpa-rows="ssc"></ol>
                    <button type="button" class="{{ $btn }} mt-3" data-gpa-add="ssc">+ আরেকটি বিষয়</button>

                    <fieldset class="mt-5 rounded-2xl border-2 border-rule p-3">
                        <legend class="px-1 font-display text-lg font-extrabold">চতুর্থ (ঐচ্ছিক) বিষয়</legend>
                        <label class="flex min-h-11 items-center gap-3 font-bold"><input type="checkbox" data-gpa-fourth-on checked> আমার চতুর্থ বিষয় আছে</label>
                        <div data-gpa-fourth class="mt-2"></div>
                        <p class="mt-2 text-sm text-ink2">চতুর্থ বিষয়ে ২-এর বেশি যা পয়েন্ট, শুধু সেটুকু যোগ হয় (A+ পেলে ৩, A পেলে ২)। এই বিষয়ে F হলে অকৃতকার্য হয় না, শুধু কিছু যোগ হয় না।</p>
                    </fieldset>
                </section>

                {{-- University --}}
                <section data-gpa-panel="uni" aria-labelledby="gpa-uni-h" hidden>
                    <h2 id="gpa-uni-h" class="font-display text-xl font-extrabold">এই সেমিস্টারের কোর্স</h2>
                    <p class="text-sm text-ink2">প্রতিটি কোর্সের ক্রেডিট আর নম্বর (শতকরা, ০–১০০) বা গ্রেড দিন। কোর্সের নাম না দিলেও চলে।</p>
                    <div aria-hidden="true" class="mt-3 hidden grid-cols-[minmax(0,1fr)_5.5rem_6.5rem_8rem_3rem] gap-2 {{ $small }} sm:grid"><span>কোর্স (ঐচ্ছিক)</span><span>ক্রেডিট</span><span>নম্বর %</span><span>গ্রেড</span></div>
                    <ol class="mt-3 grid gap-2 sm:mt-1" data-gpa-rows="uni"></ol>
                    <button type="button" class="{{ $btn }} mt-3" data-gpa-add="uni">+ আরেকটি কোর্স</button>

                    <fieldset class="mt-5 rounded-2xl border-2 border-rule p-3">
                        <legend class="px-1 font-display text-lg font-extrabold">আগের সেমিস্টার মিলিয়ে <span class="font-sans text-sm font-normal">(ঐচ্ছিক)</span></legend>
                        <div class="grid grid-cols-2 gap-3">
                            <div><label for="gpa-prev-cgpa" class="{{ $small }}">আগের সিজিপিএ</label>
                                <input id="gpa-prev-cgpa" data-gpa-prev="cgpa" type="text" inputmode="decimal" autocomplete="off" placeholder="যেমন ৩.৪৫" class="{{ $field }}"></div>
                            <div><label for="gpa-prev-credits" class="{{ $small }}">আগের মোট ক্রেডিট</label>
                                <input id="gpa-prev-credits" data-gpa-prev="credits" type="text" inputmode="decimal" autocomplete="off" placeholder="যেমন ৬০" class="{{ $field }}"></div>
                        </div>
                    </fieldset>
                </section>

                {{-- on a phone the result is far below; this line keeps it in sight while typing --}}
                <a href="#gpa-result" data-gpa-mini class="sticky bottom-[calc(4.25rem+env(safe-area-inset-bottom))] z-30 md:bottom-2 mt-4 flex min-h-12 items-center justify-between gap-3 rounded-full bg-navy px-5 font-extrabold text-white lg:hidden">
                    <span><span data-gpa-mini-label>জিপিএ</span> <span data-gpa-mini-value class="text-xl">–</span></span><span>বিস্তারিত ↓</span></a>
            </div>

            <aside id="gpa-result" tabindex="-1" class="scroll-mt-24 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] lg:sticky lg:top-24" aria-labelledby="gpa-result-h">
                <h2 id="gpa-result-h" class="{{ $small }}" data-gpa-label>আপনার জিপিএ</h2>
                <p class="mt-1 font-display text-6xl font-extrabold leading-none text-red" data-gpa-value>–</p>
                <p class="mt-2 text-lg font-extrabold" data-gpa-grade>নম্বর বা গ্রেড দিলে এখানে ফল দেখাবে।</p>
                <ul class="mt-3 space-y-1 border-t-2 border-rule pt-3 text-base" data-gpa-work></ul>
                <div class="mt-4 grid gap-2">
                    <button type="button" class="flex min-h-11 items-center justify-center rounded-full bg-red px-5 font-extrabold text-white" data-gpa-copy>ফল কপি করুন</button>
                    <button type="button" class="{{ $btn }}" data-gpa-reset>সব মুছে নতুন করে</button>
                </div>
                <p class="mt-2 min-h-6 text-sm font-bold text-ink2" role="status" data-gpa-msg></p>
                <p class="mt-2 text-sm text-ink2" data-gpa-note>নিয়ম ঠিক করে শিক্ষা বোর্ড। সরকারি ফল আপনার বোর্ডের ফলাফলেই মিলিয়ে নিন।</p>
            </aside>
        </div>
        <p class="mt-2 text-sm text-ink2">নম্বরগুলো আমাদের কাছে আসে না: হিসাব আপনার ব্রাউজারেই হয়, আর লেখা নম্বর শুধু এই ব্রাউজারেই থেকে যায়।</p>

        {{-- one row, filled in by gpa-page.js (ids and labels are set there) --}}
        <template data-gpa-tpl="ssc">
            <li class="grid grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] items-end gap-2 rounded-2xl border-2 border-rule p-2 sm:grid-cols-[minmax(0,1fr)_7rem_8rem_auto] sm:border-0 sm:p-0">
                <div class="col-span-2 sm:col-span-1"><label class="{{ $small }} sm:sr-only" data-gpa-l="name">বিষয়ের নাম</label>
                    <input type="text" data-gpa-f="name" autocomplete="off" maxlength="40" class="{{ $field }}"></div>
                <button type="button" data-gpa-del class="col-start-3 row-start-1 flex size-12 items-center justify-center self-end rounded-full border-2 border-navy text-xl font-extrabold hover:bg-paper sm:col-start-4" aria-label="এই বিষয় বাদ দিন">×</button>
                <div><label class="{{ $small }} sm:sr-only" data-gpa-l="marks">নম্বর</label>
                    <input type="text" inputmode="decimal" data-gpa-f="marks" autocomplete="off" maxlength="6" placeholder="০–১০০" class="{{ $field }}"></div>
                <div class="col-span-2 sm:col-span-1"><label class="{{ $small }} sm:sr-only" data-gpa-l="grade">গ্রেড</label>
                    <select data-gpa-f="grade" class="{{ $field }}"><option value="">বাছুন</option>
                        @foreach ($ssc as [, $g, $p])<option value="{{ $g }}">{{ $g }} ({{ Bn::num($p) }})</option>@endforeach</select></div>
            </li>
        </template>
        <template data-gpa-tpl="uni">
            <li class="grid grid-cols-3 items-end gap-2 rounded-2xl border-2 border-rule p-2 sm:grid-cols-[minmax(0,1fr)_5.5rem_6.5rem_8rem_auto] sm:border-0 sm:p-0">
                <div class="col-span-2 sm:col-span-1"><label class="{{ $small }} sm:sr-only" data-gpa-l="name">কোর্স <span class="font-normal">(ঐচ্ছিক)</span></label>
                    <input type="text" data-gpa-f="name" autocomplete="off" maxlength="40" class="{{ $field }}"></div>
                <button type="button" data-gpa-del class="col-start-3 row-start-1 flex size-12 items-center justify-center justify-self-end self-end rounded-full border-2 border-navy text-xl font-extrabold hover:bg-paper sm:col-start-5" aria-label="এই কোর্স বাদ দিন">×</button>
                <div><label class="{{ $small }} sm:sr-only" data-gpa-l="credit">ক্রেডিট</label>
                    <input type="text" inputmode="decimal" data-gpa-f="credit" autocomplete="off" maxlength="5" placeholder="৩" class="{{ $field }}"></div>
                <div><label class="{{ $small }} sm:sr-only" data-gpa-l="marks">নম্বর %</label>
                    <input type="text" inputmode="decimal" data-gpa-f="marks" autocomplete="off" maxlength="6" placeholder="০–১০০" class="{{ $field }}"></div>
                <div><label class="{{ $small }} sm:sr-only" data-gpa-l="grade">গ্রেড</label>
                    <select data-gpa-f="grade" class="{{ $field }}"><option value="">বাছুন</option>
                        @foreach ($ugc as [, $g, $p])<option value="{{ $g }}">{{ $g }} ({{ Bn::num($p) }})</option>@endforeach</select></div>
            </li>
        </template>

        @include('tools.partials.guide')

        <section class="mt-10" aria-labelledby="gpa-scales">
            <h2 id="gpa-scales" class="font-display text-3xl font-extrabold">গ্রেড আর পয়েন্টের তালিকা</h2>
            <div class="mt-4 grid gap-6 lg:grid-cols-2">
                <div class="min-w-0">
                    <h3 class="font-display text-xl font-extrabold">এসএসসি ও এইচএসসি (বাংলাদেশ)</h3>
                    <div class="mt-2 overflow-x-auto">
                        <table class="w-full border-collapse bg-white text-base">
                            <caption class="sr-only">এসএসসি ও এইচএসসির নম্বর, গ্রেড ও পয়েন্ট</caption>
                            <thead><tr><th scope="col" class="{{ $th }}">নম্বর</th><th scope="col" class="{{ $th }}">গ্রেড</th><th scope="col" class="{{ $th }}">পয়েন্ট</th><th scope="col" class="{{ $th }}">চতুর্থ বিষয়ে বাড়তি</th></tr></thead>
                            <tbody>
                                @foreach ($ssc as [$m, $g, $p, $b])
                                    <tr><td class="{{ $td }}">{{ $m }}</td><th scope="row" class="{{ $td }} font-extrabold">{{ $g }}</th><td class="{{ $td }}">{{ Bn::num($p) }}</td><td class="{{ $td }}">{{ Bn::num($b) }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-2 font-serif text-lg leading-relaxed">জিপিএ = আবশ্যিক বিষয়গুলোর পয়েন্টের যোগফল, সঙ্গে চতুর্থ বিষয়ের বাড়তি পয়েন্ট, ভাগ আবশ্যিক বিষয়ের সংখ্যা। জিপিএ ৫.০০-এর বেশি হয় না। কোনো আবশ্যিক বিষয়ে F পেলে পুরো ফল অকৃতকার্য।</p>
                </div>
                <div class="min-w-0">
                    <h3 class="font-display text-xl font-extrabold">বিশ্ববিদ্যালয় (ইউজিসির অভিন্ন গ্রেড)</h3>
                    <div class="mt-2 overflow-x-auto">
                        <table class="w-full border-collapse bg-white text-base">
                            <caption class="sr-only">বিশ্ববিদ্যালয়ের শতকরা নম্বর, গ্রেড ও পয়েন্ট</caption>
                            <thead><tr><th scope="col" class="{{ $th }}">নম্বর (%)</th><th scope="col" class="{{ $th }}">গ্রেড</th><th scope="col" class="{{ $th }}">পয়েন্ট</th></tr></thead>
                            <tbody>
                                @foreach ($ugc as [$m, $g, $p])
                                    <tr><td class="{{ $td }}">{{ $m }}</td><th scope="row" class="{{ $td }} font-extrabold">{{ $g }}</th><td class="{{ $td }}">{{ Bn::num($p) }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-2 font-serif text-lg leading-relaxed">সিজিপিএ সাধারণত এভাবে হয়: প্রতিটি কোর্সের ক্রেডিট × পয়েন্ট যোগ করে, মোট ক্রেডিট দিয়ে ভাগ। কিছু বেসরকারি বিশ্ববিদ্যালয়ের নিজস্ব গ্রেড আছে; নিজের বিশ্ববিদ্যালয়ের নিয়ম মিলিয়ে নিন।</p>
                </div>
            </div>
            <p class="mt-4 text-sm text-ink2">সূত্র: এসএসসি ও এইচএসসির গ্রেড, <a href="https://www.thedailystar.net/news/hsc-goes-under-new-grade-system" rel="noopener" class="underline" lang="en">The Daily Star, 4 January 2003</a>;
                বিশ্ববিদ্যালয়ের গ্রেড (ইউজিসির সুপারিশ, ২০০৬-০৭ থেকে), <a href="https://www.ru.ac.bd/oia/?p=917" rel="noopener" class="underline">রাজশাহী বিশ্ববিদ্যালয়ের পাতা</a>।</p>
        </section>

        @include('tools.partials.faq')
    </article>
</x-layouts.app>
