{{-- D380/D433 জমির মাপ: converted in the reader's browser (resources/js/tools/land.js + land-page.js; the page's look in
     resources/css/tools/land.css). Only the fixed unit sizes carry a number (App\Support\LandUnits, with sources); the বিঘা
     and the কানি differ by area, so the reader sets their own. D433: the answer is written on a ruled slip lying on the mat
     (empty: the slip carries the usual sums, from the same units); one primary action, copy. --}}
@php
    use App\Support\LandUnits;
    $n = fn ($x, $p = 4) => \App\Support\Bn::num(rtrim(rtrim(number_format($x, $p, '.', ','), '0'), '.'));
    $fixed = array_filter(LandUnits::UNITS, fn ($u) => $u[2] !== null);
    $U = LandUnits::UNITS;
    $first = ['shatak', 'katha', 'bigha', 'acre'];   // the four people ask about most come first
    if (isset($preset['from'], $preset['to'])) {   // D455: a page for one pair of units puts those two first
        $first = array_values(array_unique([$preset['from'], $preset['to'], ...$first]));
    }
    $order = array_merge($first, array_values(array_diff(array_keys($U), $first)));
@endphp
<x-layouts.app :seo="$seo" :share-tags="\App\Support\ShareTags::line('tool')">
    @vite('resources/js/tools.js')
    <article class="tl-page" data-tool="land" @isset($preset['from']) data-land-from="{{ $preset['from'] }}" data-land-to="{{ $preset['to'] }}" data-land-value="{{ $preset['value'] }}" @endisset>
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['h1More' => 'বর্গফুট, বর্গমিটার আর কানি-গণ্ডাও',
            'lead' => 'যে মাপটা জানেন সেটা লিখুন: শতক, কাঠা, বিঘা, একর, বর্গফুট বা বর্গমিটার। বাকি সব মাপ সঙ্গে সঙ্গে দেখাবে।',
            'leadEn' => 'Convert shatak (decimal), katha, bigha, acre, square feet and more.',
            'facts' => [['১১টি', 'মাপের একক'], ['নিজের এলাকার', 'বিঘা আর কানি'], ['বিনামূল্যে', 'হিসাব ফোনেই হয়']]])

        <script type="application/json" data-land-units>@json(LandUnits::UNITS)</script>
        <x-tool.bench>
            <x-slot:desk>
                <x-tool.mat label="হিসাবের চিরকুট" :ruler="true">
                    <div class="tl-behind tl-paper ld-slip ld-behind" aria-hidden="true"></div>
                    <div class="tl-front tl-paper ld-slip">
                        <p class="ld-slip-h">জমির মাপের হিসাব</p>
                        {{-- the answer; with nothing typed, the usual sums (from the same unit sizes) --}}
                        <div class="ld-break" data-land-break aria-live="polite">
                            <p class="ld-head ld-quiet">যেমন ৩৩ শতক লিখলে দেখবেন কত কাঠা, কত বিঘা।</p>
                        </div>
                        <ul class="ld-rules" data-land-rules>
                            <li>১ বিঘা = ২০ কাঠা = {{ $n($U['bigha'][2] / $U['shatak'][2], 2) }} শতক</li>
                            <li>১ কাঠা = ১৬ ছটাক = {{ $n($U['katha'][2]) }} বর্গফুট</li>
                            <li>১ একর = ১০০ শতক = {{ $n($U['acre'][2]) }} বর্গফুট</li>
                            <li>১ শতক = {{ $n($U['shatak'][2]) }} বর্গফুট</li>
                        </ul>
                        <p class="ld-credit">hatpakha.com</p>
                    </div>
                </x-tool.mat>
                <x-tool.print-bar>
                    <x-slot:mini><b data-land-mini>জমির মাপ</b><span data-land-mini-sub>যেকোনো ঘরে লিখুন</span></x-slot:mini>
                    <x-tool.print-button icon="none" data-land-copy>ফল কপি করুন</x-tool.print-button>
                    <button type="button" class="tl-textbtn" data-land-clear>মুছে দিন</button>
                </x-tool.print-bar>
                <p class="ld-msg" data-msg role="status">হিসাব আপনার ফোন বা কম্পিউটারেই হয়। জমি কেনাবেচা বা দলিলের কাজে সরকারি জরিপ বা দলিলের মাপই চূড়ান্ত।</p>
            </x-slot:desk>

            <x-tool.section n="১" title="যে মাপটা জানেন, সেই ঘরে লিখুন">
                <div class="ld-grid">
                    @foreach ($order as $k)
                        @php [$bnName, $en, $sqft, $group] = $U[$k]; @endphp
                        <div data-land-row="{{ $k }}" class="tl-f ld-f" @if ($group === 'kani') hidden @endif>   {{-- UX review: a two-line name must not push its box below its neighbour's --}}
                            <label for="land-{{ $k }}" class="tl-label">{{ $bnName }} <span lang="en" class="tl-opt">{{ $en }}</span></label>
                            <input id="land-{{ $k }}" data-land="{{ $k }}" type="text" inputmode="decimal" autocomplete="off" class="tl-input ld-input">
                        </div>
                    @endforeach
                </div>
            </x-tool.section>

            <x-tool.section n="২" title="আপনার এলাকার বিঘা বা কানি">
                <p class="tl-hint mb-4">বিঘা আর কানির মাপ সব জায়গায় এক নয়। আপনার এলাকায় কত শতকে এক বিঘা বা এক কানি ধরা হয়, জানা থাকলে লিখুন; হিসাব সেই মাপে হবে। না লিখলে বিঘা ধরা হয় ২০ কাঠা = ১৪,৪০০ বর্গফুট (প্রায় ৩৩ শতক)।</p>
                <x-tool.field for="land-bigha-local" label="১ বিঘা = কত শতক" optional="(না দিলেও চলে)" hint="কাঠা আর ছটাকও এই মাপে বদলাবে (২০ কাঠায় বিঘা, ১৬ ছটাকে কাঠা)।">
                    <input id="land-bigha-local" data-land-set="bighaShatak" type="text" inputmode="decimal" autocomplete="off" placeholder="না জানলে ফাঁকা রাখুন" aria-describedby="land-bigha-local-hint" class="tl-input">
                </x-tool.field>
                <x-tool.field for="land-kani-local" label="১ কানি = কত শতক" optional="(না দিলেও চলে)" hint="কানি এলাকাভেদে খুব আলাদা। লিখলে কানি, গণ্ডা (কানির ২০ ভাগের ১) আর কড়া (গণ্ডার ৪ ভাগের ১) দেখাবে।">
                    <input id="land-kani-local" data-land-set="kaniShatak" type="text" inputmode="decimal" autocomplete="off" placeholder="আপনার দলিলে যা লেখা" aria-describedby="land-kani-local-hint" class="tl-input">
                </x-tool.field>
                <x-tool.privacy>হিসাব আপনার ফোন বা কম্পিউটারেই হয়; লেখা মাপ শুধু এই ব্রাউজারে থাকে।</x-tool.privacy>
                <x-tool.more-actions>
                    <button type="button" class="tl-textbtn" data-land-clear>মুছে দিন</button>
                </x-tool.more-actions>
            </x-tool.section>
        </x-tool.bench>

        @include('tools.partials.guide')

        <h2 class="tl-h2">জমির মাপের একক: কোনটা কত</h2>
        <div class="ld-table-wrap">
            <table class="ld-table">
                <caption class="sr-only">জমির মাপের প্রতিটি একক বর্গফুট আর শতকে</caption>
                <thead><tr><th scope="col">একক</th><th scope="col">বর্গফুট</th><th scope="col">শতক</th></tr></thead>
                <tbody>
                    @foreach ($fixed as $k => [$bnName, $en, $sqft])
                        <tr><th scope="row">১ {{ $bnName }}</th><td>{{ $n($sqft) }}</td><td>{{ $n($sqft / 435.6) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <ul class="tl-prose ld-list">
            <li>১০০ শতক = ১ একর; ১০০ অযুতাংশ = ১ শতক; ১০০০ বর্গলিংক = ১ শতক।</li>
            <li>১৬ ছটাক = ১ কাঠা; ২০ কাঠা = ১ বিঘা (এখানে কাঠা ৭২০ বর্গফুট ধরে, যেভাবে বাংলাদেশ আর পশ্চিমবঙ্গের কাগজপত্রে চলে)।</li>
            <li>কানি, গণ্ডা, কড়ার মাপ এলাকাভেদে আলাদা: ১ কানি = ২০ গণ্ডা, ১ গণ্ডা = ৪ কড়া, কিন্তু এক কানিতে কত শতক তা জায়গা অনুযায়ী বদলায়।</li>
        </ul>
        <p class="tl-note-box">সূত্র: একর ৪৩,৫৬০ বর্গফুট (আন্তর্জাতিক মাপ), ১ মিটার = ৩.২৮০৮৪ ফুট; শতক, কাঠা, বিঘা, ছটাক, অযুতাংশ ও লিংকের মাপ শিক্ষক বাতায়ন ও আইনি সহায়তার সাইটে প্রকাশিত তালিকা মিলিয়ে।</p>

        @include('tools.partials.faq')
    </article>
</x-layouts.app>
