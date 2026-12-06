{{-- D376 সংখ্যা কথায়: the words 1–99 are App\Support\BengaliBasics (checked by hand, D359); the rest is arithmetic in
     resources/js/tools/number-words.js (tested in tests/js/tools.check.mjs). The 1–100 table is real text for search too. --}}
@php
    $copyBtn = 'flex min-h-11 shrink-0 items-center rounded-full border-2 border-navy px-4 font-extrabold hover:bg-paper';
    $rows = [['words', 'কথায়'], ['money', 'চেক বা রসিদে লেখার মতো'], ['moneyEn', 'ইংরেজিতে (চেকের মতো)'], ['digitsBn', 'বাংলা অঙ্কে'], ['digitsEn', 'ইংরেজি অঙ্কে']];
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" data-tool="number">
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['lead' => 'অঙ্কটা লিখুন, বাংলা কথায় পাবেন: চেক, রসিদ, দলিল বা ফর্মে যেমন লেখা হয়। লক্ষ-কোটি, পয়সা, ইংরেজিতেও।', 'leadEn' => 'Amount in words in Bengali and English (lakh, crore).'])
        <script type="application/json" data-ones>@json(['wb' => $ones, 'bd' => $onesBd])</script>

        <div class="mt-5 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] sm:p-6">
            <div class="flex flex-wrap items-end gap-3">
                <div class="min-w-0 flex-1 basis-64">
                    <label for="num-in" class="text-sm font-extrabold text-ink2">সংখ্যা (বাংলা বা ইংরেজি অঙ্কে)</label>
                    <input id="num-in" data-in type="text" inputmode="decimal" autocomplete="off" maxlength="40" placeholder="১২৫০০"
                        class="mt-1 w-full rounded-xl border-2 border-rule bg-paper p-3 font-serif text-3xl focus:border-sky-deep focus:bg-white">
                </div>
                <div class="flex flex-wrap items-center gap-2" role="group" aria-labelledby="num-where">
                    <span id="num-where" class="w-full text-sm font-extrabold text-ink2">বানান আর মুদ্রা কোন দেশের মতো</span>
                    <button type="button" data-where="wb" aria-pressed="true" class="min-h-11 rounded-full border-2 border-navy px-4 font-bold aria-pressed:bg-navy aria-pressed:text-white">পশ্চিমবঙ্গ</button>
                    <button type="button" data-where="bd" aria-pressed="false" class="min-h-11 rounded-full border-2 border-navy px-4 font-bold aria-pressed:bg-navy aria-pressed:text-white">বাংলাদেশ</button>
                </div>
            </div>
            <p data-bad hidden class="mt-3 font-bold text-red" role="alert">শুধু অঙ্ক দিন (কমা আর একটা দশমিক চলবে), ১৫ অঙ্ক পর্যন্ত।</p>
            <dl data-result hidden class="mt-4 divide-y-2 divide-rule" aria-live="polite">
                @foreach ($rows as [$k, $label])
                    <div class="flex flex-wrap items-center gap-3 py-3">
                        <dt class="w-full text-sm font-extrabold text-ink2 sm:w-44">{{ $label }}</dt>
                        <dd class="flex min-w-0 flex-1 basis-56 items-center gap-3">
                            <span data-r="{{ $k }}" class="min-w-0 flex-1 break-words {{ in_array($k, ['moneyEn', 'digitsEn']) ? 'text-lg' : 'font-serif text-xl' }}" @if (in_array($k, ['moneyEn', 'digitsEn'])) lang="en" @endif></span>
                            <button type="button" data-copy-r="{{ $k }}" aria-label="{{ $label }}: কপি করুন" class="{{ $copyBtn }}">কপি</button></dd>
                    </div>
                @endforeach
            </dl>
            <p data-cut hidden class="text-sm text-ink2">পয়সার হিসাবে দশমিকের পরের দুই ঘর নেওয়া হয়েছে, বাকিটা বাদ।</p>
            {{-- UX review: the examples sit under the answer, so on a phone the answer comes straight under the box --}}
            <p class="mt-3 flex flex-wrap items-center gap-2 text-sm text-ink2">যেমন:
                @foreach (['৫০০', '১২৫০০', '১০০০০০', '২৫৭৫০.৫০', '১০০০০০০০'] as $e)
                    <button type="button" data-example="{{ $e }}" class="min-h-11 rounded-full border-2 border-rule px-3 font-serif text-base hover:border-navy">{{ $e }}</button>
                @endforeach
            </p>
        </div>
        <p class="mt-2 text-sm text-ink2" data-msg role="status">সংখ্যাটা আমাদের কাছে আসে না: হিসাব আপনার ব্রাউজারেই হয়।</p>

        @include('tools.partials.guide')

        <h2 class="mt-10 font-display text-3xl font-extrabold">বড় সংখ্যার একক</h2>
        <div class="mt-3 overflow-x-auto">
            <table class="w-full min-w-[20rem] border-collapse text-left">
                <thead><tr class="border-b-2 border-navy"><th class="p-2">একক</th><th class="p-2">অঙ্কে</th><th class="p-2" lang="en">English</th></tr></thead>
                <tbody class="font-serif text-lg">
                    @foreach ([['শত', '১০০', 'hundred'], ['হাজার', '১,০০০', 'thousand'], ['লক্ষ (লাখ)', '১,০০,০০০', 'lakh (100 thousand)'], ['কোটি', '১,০০,০০,০০০', 'crore (10 million)']] as [$a, $b, $c])
                        <tr class="border-b border-rule"><td class="p-2 font-bold">{{ $a }}</td><td class="p-2">{{ $b }}</td><td class="p-2 font-sans text-base" lang="en">{{ $c }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <x-ad-slot spot="tool_faq" :height="250" />   {{-- D379: a long page; between reading sections, far from the tool --}}
        <h2 class="mt-10 font-display text-3xl font-extrabold">১ থেকে ১০০ বাংলা সংখ্যা কথায়</h2>
        <p class="mt-2 text-ink2">পশ্চিমবঙ্গের বানানে; যেখানে বাংলাদেশে আলাদা চলে, পাশে দেওয়া আছে।</p>
        <ol class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ($hundred as $n => $w)
                <li class="flex min-h-11 items-baseline gap-2 rounded-xl border-2 border-rule bg-white px-3 py-1">
                    <span class="w-9 shrink-0 font-display font-extrabold text-red">{{ \App\Support\Bn::num($n) }}</span>
                    <span class="font-serif text-lg">{{ $w }}@if (isset($bd[$n]))<span class="text-sm text-ink2"> / {{ $bd[$n] }}</span>@endif</span>
                </li>
            @endforeach
        </ol>
        <p class="mt-3"><a href="{{ \App\Support\Url::to('/janun/learn-bengali/numbers') }}" lang="en" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">Bengali numbers 1 to 100, with how to say them (in English) →</a></p>

        @include('tools.partials.faq')
    </article>
</x-layouts.app>
