{{-- D376/D433 সংখ্যা কথায়: the words 1–99 are App\Support\BengaliBasics (checked by hand, D359); the rest is arithmetic in
     resources/js/tools/number-words.js (tested in tests/js/tools.check.mjs). The 1–100 table is real text for search too.
     D433 look: the number on the bench, the answer as a cheque-like sheet on the mat; with nothing typed the sheet shows
     its rows with write-in lines (no invented amount). --}}
@php
    $rows = [['words', 'কথায়'], ['money', 'চেক বা রসিদে লেখার মতো'], ['moneyEn', 'ইংরেজিতে (চেকের মতো)'], ['digitsBn', 'বাংলা অঙ্কে'], ['digitsEn', 'ইংরেজি অঙ্কে']];
@endphp
<x-layouts.app :seo="$seo" :share-tags="\App\Support\ShareTags::line('tool')">
    @vite('resources/js/tools.js')
    <article class="tl-page" data-tool="number">
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['lead' => 'অঙ্কটা লিখুন, বাংলা কথায় পাবেন: চেক, রসিদ, দলিল বা ফর্মে যেমন লেখা হয়। লক্ষ-কোটি, পয়সা, ইংরেজিতেও।', 'leadEn' => 'Amount in words in Bengali and English (lakh, crore).',
            'facts' => [['১৫ অঙ্ক', 'পর্যন্ত, পয়সাসহ'], ['দুই বানান', 'পশ্চিমবঙ্গ ও বাংলাদেশ'], ['বিনামূল্যে', 'সংখ্যা আমাদের কাছে আসে না']]])
        <script type="application/json" data-ones>@json(['wb' => $ones, 'bd' => $onesBd])</script>

        <x-tool.bench class="tx-bench tx-in-first">
            <x-slot:desk>
                <x-tool.mat label="কথায় লেখা সংখ্যা" :inches="8">
                    <div class="tx-sheet is-peach">
                        <p class="tx-sheet-h"><b>সংখ্যা কথায়</b></p>
                        <dl data-result hidden class="nw-rows nw-res" aria-live="polite">
                            @foreach ($rows as [$k, $label])
                                <div>
                                    <dt>{{ $label }}</dt>
                                    <dd><span data-r="{{ $k }}" @if (in_array($k, ['moneyEn', 'digitsEn'])) lang="en" @endif></span>
                                        <button type="button" data-copy-r="{{ $k }}" aria-label="{{ $label }}: কপি করুন" class="tl-textbtn">কপি</button></dd>
                                </div>
                            @endforeach
                        </dl>
                        {{-- nothing typed yet: the same rows, with lines (CSS hides this once the answer shows) --}}
                        <dl class="nw-rows nw-empty" aria-hidden="true">
                            @foreach (array_slice($rows, 0, 3) as [$k, $label])
                                <div><dt>{{ $label }}</dt><dd><i></i></dd></div>
                            @endforeach
                        </dl>
                        <p data-cut hidden class="tl-hint relative">পয়সার হিসাবে দশমিকের পরের দুই ঘর নেওয়া হয়েছে, বাকিটা বাদ।</p>
                    </div>
                </x-tool.mat>
                <p class="tx-msg px-4 pt-3 lg:px-0" data-msg role="status"></p>
            </x-slot:desk>

            <x-tool.field for="num-in" label="সংখ্যা (বাংলা বা ইংরেজি অঙ্কে)" hint="কমা দিলেও চলবে; পয়সা থাকলে দশমিক দিন।">
                <input id="num-in" data-in type="text" inputmode="decimal" autocomplete="off" maxlength="40" aria-describedby="num-in-hint" class="tl-input nw-in">
                {{-- UX review: the examples sit under the box, so on a phone the answer comes straight after --}}
                <div class="tl-suggest"><span>যেমন:</span>
                    @foreach (['৫০০', '১২৫০০', '১০০০০০', '২৫৭৫০.৫০', '১০০০০০০০'] as $e)
                        <button type="button" data-example="{{ $e }}" class="font-serif">{{ $e }}</button>
                    @endforeach
                </div>
            </x-tool.field>
            <p data-bad hidden class="tl-hint font-bold text-red" role="alert">শুধু অঙ্ক দিন (কমা আর একটা দশমিক চলবে), ১৫ অঙ্ক পর্যন্ত।</p>
            <div class="tl-f">
                <span class="tl-label" id="num-where">বানান আর মুদ্রা কোন দেশের মতো</span>
                <div class="tx-seg" role="group" aria-labelledby="num-where">
                    <button type="button" data-where="wb" aria-pressed="true">পশ্চিমবঙ্গ</button>
                    <button type="button" data-where="bd" aria-pressed="false">বাংলাদেশ</button>
                </div>
                <p class="tl-hint">চোদ্দো/চৌদ্দ, কুড়ি/বিশ, লক্ষ/লাখ, টাকা/রুপি: এগুলো দুই জায়গায় আলাদা।</p>
            </div>
            <div class="tx-late"><x-tool.privacy>সংখ্যাটা আমাদের কাছে আসে না: হিসাব আপনার ব্রাউজারেই হয়।</x-tool.privacy></div>
        </x-tool.bench>

        @include('tools.partials.guide')

        <h2 class="tl-h2">বড় সংখ্যার একক</h2>
        <div class="tx-scroll">
            <table class="tx-table min-w-[20rem]">
                <thead><tr><th>একক</th><th>অঙ্কে</th><th lang="en">English</th></tr></thead>
                <tbody>
                    @foreach ([['শত', '১০০', 'hundred'], ['হাজার', '১,০০০', 'thousand'], ['লক্ষ (লাখ)', '১,০০,০০০', 'lakh (100 thousand)'], ['কোটি', '১,০০,০০,০০০', 'crore (10 million)']] as [$a, $b, $c])
                        <tr><td class="font-bold">{{ $a }}</td><td>{{ $b }}</td><td class="font-sans text-base" lang="en">{{ $c }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <x-tool.ad spot="tool" />   {{-- D379: a long page; one more ad between two reading sections, far from the tool --}}
        <h2 class="tl-h2">১ থেকে ১০০ বাংলা সংখ্যা কথায়</h2>
        <p class="tl-hint -mt-3 mb-4">পশ্চিমবঙ্গের বানানে; যেখানে বাংলাদেশে আলাদা চলে, পাশে দেওয়া আছে।</p>
        <ol class="tx-keys">
            @foreach ($hundred as $n => $w)
                <li class="justify-start"><b class="w-9 shrink-0 font-display font-extrabold text-red" style="font-stretch: 75%">{{ \App\Support\Bn::num($n) }}</b>
                    <span class="font-serif text-lg">{{ $w }}@if (isset($bd[$n]))<span class="text-sm text-ink2"> / {{ $bd[$n] }}</span>@endif</span></li>
            @endforeach
        </ol>
        <p class="mt-4"><a href="{{ \App\Support\Url::to('/janun/learn-bengali/numbers') }}" lang="en" class="tl-next">Bengali numbers 1 to 100, with how to say them (in English) →</a></p>

        @include('tools.partials.faq')
    </article>
</x-layouts.app>
