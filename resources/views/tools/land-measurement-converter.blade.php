{{-- D380 জমির মাপ: converted in the reader's browser (resources/js/tools/land.js + land-page.js). Only the fixed unit sizes
     carry a number (App\Support\LandUnits, with sources); the বিঘা and the কানি differ by area, so the reader sets their own. --}}
@php
    use App\Support\LandUnits;
    $n = fn ($x, $p = 4) => \App\Support\Bn::num(rtrim(rtrim(number_format($x, $p, '.', ','), '0'), '.'));
    $field = 'mt-1 w-full rounded-xl border-2 border-rule bg-paper px-3 py-2 text-lg font-bold focus:border-sky-deep focus:bg-white';
    $fixed = array_filter(LandUnits::UNITS, fn ($u) => $u[2] !== null);
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" data-tool="land">
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['lead' => 'যে মাপটা জানেন সেটা লিখুন: শতক, কাঠা, বিঘা, একর, বর্গফুট বা বর্গমিটার। বাকি সব মাপ সঙ্গে সঙ্গে দেখাবে।', 'leadEn' => 'Convert shatak (decimal), katha, bigha, acre, square feet and more.'])

        <script type="application/json" data-land-units>@json(LandUnits::UNITS)</script>
        <div class="mt-5 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] sm:p-6">
            <p class="font-extrabold text-ink2">যেকোনো একটা ঘরে লিখুন</p>
            <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                @foreach (LandUnits::UNITS as $k => [$bnName, $en, $sqft, $group])
                    <div data-land-row="{{ $k }}" class="flex flex-col justify-end" @if ($group === 'kani') hidden @endif>   {{-- UX review: a two-line name must not push its box below its neighbour's --}}
                        <label for="land-{{ $k }}" class="text-sm font-extrabold">{{ $bnName }} <span lang="en" class="font-normal text-ink2">{{ $en }}</span></label>
                        <input id="land-{{ $k }}" data-land="{{ $k }}" type="text" inputmode="decimal" autocomplete="off" class="{{ $field }}">
                    </div>
                @endforeach
            </div>
            <p class="mt-4 rounded-2xl bg-paper p-3 text-lg font-bold" data-land-break aria-live="polite">যেমন ৩৩ শতক লিখলে দেখবেন কত কাঠা, কত বিঘা।</p>
            <div class="mt-3 flex flex-wrap gap-2">
                <button type="button" data-land-copy class="flex min-h-11 items-center rounded-full bg-red px-5 font-extrabold text-white">ফল কপি করুন</button>
                <button type="button" data-land-clear class="flex min-h-11 items-center rounded-full border-2 border-navy px-5 font-extrabold hover:bg-paper">মুছে দিন</button>
            </div>

            <details class="mt-5 rounded-2xl border-2 border-rule p-4" data-land-local>
                <summary class="min-h-11 cursor-pointer font-extrabold">আপনার এলাকার বিঘা বা কানির মাপ (ঐচ্ছিক)</summary>
                <p class="mt-2 text-ink2">বিঘা আর কানির মাপ সব জায়গায় এক নয়। আপনার এলাকায় কত শতকে এক বিঘা বা এক কানি ধরা হয়, জানা থাকলে লিখুন; হিসাব সেই মাপে হবে। না লিখলে বিঘা ধরা হয় ২০ কাঠা = ১৪,৪০০ বর্গফুট (প্রায় ৩৩ শতক)।</p>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <div><label for="land-bigha-local" class="text-sm font-extrabold">১ বিঘা = কত শতক</label>
                        <input id="land-bigha-local" data-land-set="bighaShatak" type="text" inputmode="decimal" placeholder="না জানলে ফাঁকা রাখুন" class="{{ $field }}">
                        <p class="mt-1 text-sm text-ink2">কাঠা আর ছটাকও এই মাপে বদলাবে (২০ কাঠায় বিঘা, ১৬ ছটাকে কাঠা)।</p></div>
                    <div><label for="land-kani-local" class="text-sm font-extrabold">১ কানি = কত শতক</label>
                        <input id="land-kani-local" data-land-set="kaniShatak" type="text" inputmode="decimal" placeholder="যেমন আপনার দলিলে যা লেখা" class="{{ $field }}">
                        <p class="mt-1 text-sm text-ink2">কানি এলাকাভেদে খুব আলাদা। লিখলে কানি, গণ্ডা (কানির ২০ ভাগের ১) আর কড়া (গণ্ডার ৪ ভাগের ১) দেখাবে।</p></div>
                </div>
            </details>
            <p class="mt-3 text-sm text-ink2" data-msg role="status">হিসাব আপনার ফোন বা কম্পিউটারেই হয়। জমি কেনাবেচা বা দলিলের কাজে সরকারি জরিপ বা দলিলের মাপই চূড়ান্ত।</p>
        </div>

        @include('tools.partials.guide')

        <h2 class="mt-10 font-display text-3xl font-extrabold">জমির মাপের একক: কোনটা কত</h2>
        <div class="mt-3 overflow-x-auto rounded-2xl border-2 border-rule bg-white">
            <table class="w-full text-left text-lg">
                <thead class="bg-paper"><tr><th class="p-3">একক</th><th class="p-3">বর্গফুট</th><th class="p-3">শতক</th></tr></thead>
                <tbody>
                    @foreach ($fixed as $k => [$bnName, $en, $sqft])
                        <tr class="border-t-2 border-rule"><td class="p-3 font-bold">১ {{ $bnName }}</td><td class="p-3">{{ $n($sqft) }}</td><td class="p-3">{{ $n($sqft / 435.6) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <ul class="mt-3 list-disc space-y-1 pl-6 font-serif text-lg leading-relaxed">
            <li>১০০ শতক = ১ একর; ১০০ অযুতাংশ = ১ শতক; ১০০০ বর্গলিংক = ১ শতক।</li>
            <li>১৬ ছটাক = ১ কাঠা; ২০ কাঠা = ১ বিঘা (এখানে কাঠা ৭২০ বর্গফুট ধরে, যেভাবে বাংলাদেশ আর পশ্চিমবঙ্গের কাগজপত্রে চলে)।</li>
            <li>কানি, গণ্ডা, কড়ার মাপ এলাকাভেদে আলাদা: ১ কানি = ২০ গণ্ডা, ১ গণ্ডা = ৪ কড়া, কিন্তু এক কানিতে কত শতক তা জায়গা অনুযায়ী বদলায়।</li>
        </ul>
        <p class="mt-2 text-sm text-ink2">সূত্র: একর ৪৩,৫৬০ বর্গফুট (আন্তর্জাতিক মাপ), ১ মিটার = ৩.২৮০৮৪ ফুট; শতক, কাঠা, বিঘা, ছটাক, অযুতাংশ ও লিংকের মাপ শিক্ষক বাতায়ন ও আইনি সহায়তার সাইটে প্রকাশিত তালিকা মিলিয়ে।</p>

        @include('tools.partials.faq')
    </article>
</x-layouts.app>
