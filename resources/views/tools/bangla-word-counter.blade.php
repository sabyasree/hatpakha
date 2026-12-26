{{-- D376/D433 শব্দ গণনা: counted in the reader's browser (resources/js/tools/counter.js, tested in tests/js/tools.check.mjs);
     the unfinished text stays only in this browser. D433 look: the text on the bench, the counts as a tally card on the mat. --}}
@php
    $stats = [['words', 'শব্দ'], ['graphemes', 'অক্ষর (যুক্তাক্ষর এক)'], ['chars', 'ক্যারেক্টার (স্পেসসহ)'], ['charsNoSpace', 'ক্যারেক্টার (স্পেস ছাড়া)'], ['sentences', 'বাক্য'], ['lines', 'লাইন'], ['paragraphs', 'অনুচ্ছেদ']];
@endphp
<x-layouts.app :seo="$seo" :share-tags="\App\Support\ShareTags::line('tool')">
    @vite('resources/js/tools.js')
    <article class="tl-page" data-tool="counter">
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['lead' => 'লেখাটা পেস্ট করুন: কটা শব্দ, অক্ষর, বাক্য আর লাইন, সঙ্গে সঙ্গে দেখুন। কোন শব্দ বারবার এসেছে তাও।', 'leadEn' => 'Bengali word and character counter.',
            'facts' => [['৭ রকম', 'হিসাব একসঙ্গে'], ['যুক্তাক্ষর', 'এক অক্ষর ধরে'], ['বিনামূল্যে', 'লেখা আমাদের কাছে আসে না']]])

        <x-tool.bench class="tx-bench tx-in-first">
            <x-slot:desk>
                <x-tool.mat label="লেখার হিসাব" :inches="8">
                    <div class="tx-sheet">
                        <p class="tx-sheet-h"><b>লেখার হিসাব</b></p>
                        <dl class="tx-tally">
                            @foreach ($stats as [$k, $label])
                                <div><dt>{{ $label }}</dt><dd data-c="{{ $k }}">০</dd></div>
                            @endforeach
                        </dl>
                    </div>
                    <div class="tx-sheet is-peach">
                        <h2 class="tx-sheet-h" id="count-freq-h"><b>বারবার এসেছে যে শব্দ</b></h2>
                        <ul data-frequent class="tx-freq" aria-labelledby="count-freq-h"></ul>
                        <p data-frequent-none hidden class="tl-hint">কোনো শব্দ দু’বার বা তার বেশি আসেনি।</p>
                    </div>
                </x-tool.mat>
            </x-slot:desk>

            <div class="tl-f">
                <div class="tx-in-head">
                    <label for="count-in" class="tl-label">আপনার লেখা</label>
                    {{-- UX review: on a phone the full counts are below the keyboard, so the two that matter sit here too --}}
                    <p class="tx-mini-count" aria-hidden="true">শব্দ <b data-c="words">০</b> · অক্ষর <b data-c="graphemes">০</b></p>
                    <button type="button" data-clear class="tl-textbtn">মুছে দিন</button>
                </div>
                <textarea id="count-in" data-in rows="10" lang="bn" placeholder="এখানে লেখা পেস্ট করুন বা লিখুন…" class="tl-input tx-in"></textarea>
            </div>
            <p class="sr-only" aria-live="polite" data-say></p>
            <p class="tl-hint" role="status" data-status></p>
            <div class="tx-late"><x-tool.privacy>আপনার লেখা আমাদের কাছে আসে না: গোনা আপনার ব্রাউজারেই হয়, আর অসমাপ্ত লেখা শুধু এই ব্রাউজারেই থেকে যায়।</x-tool.privacy></div>
        </x-tool.bench>

        @include('tools.partials.guide')
        @include('tools.partials.faq')
    </article>
</x-layouts.app>
