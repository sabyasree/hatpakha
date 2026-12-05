{{-- D378 হাতের লেখার পাতা: any letters, words or a name made into a handwriting sheet in the reader's browser
     (resources/js/tools.js): see it, write over the grey, write alone; printed or saved as PDF from the print dialog.
     The fixed lesson sheets stay at /janun/learn-bengali/worksheets/ (D321). --}}
@php
    $chip = 'min-h-11 rounded-full border-2 border-navy px-4 font-bold aria-pressed:bg-navy aria-pressed:text-white';
    $field = 'mt-1 min-h-11 w-full rounded-xl border-2 border-rule bg-paper px-3 text-base font-bold';
    $lists = [
        'swar' => ['স্বরবর্ণ', 'অ আ ই ঈ উ ঊ ঋ এ ঐ ও ঔ'],
        'byanjan' => ['ব্যঞ্জনবর্ণ', 'ক খ গ ঘ ঙ চ ছ জ ঝ ঞ ট ঠ ড ঢ ণ ত থ দ ধ ন প ফ ব ভ ম য র ল শ ষ স হ ড় ঢ় য় ৎ ং ঃ'],
        'onko' => ['বাংলা অঙ্ক', '০ ১ ২ ৩ ৪ ৫ ৬ ৭ ৮ ৯'],
        'kar' => ['কার-চিহ্ন', 'কা কি কী কু কূ কৃ কে কৈ কো কৌ'],
    ];
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" data-tool="sheet">
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['lead' => 'ছোটদের নাম, বানানের শব্দ, কবিতার লাইন বা যেকোনো অক্ষর দিয়ে হাতের লেখার পাতা বানান: দেখে লেখা, ধূসরের ওপর বোলানো, তারপর নিজে লেখা। ছাপুন বা PDF রাখুন।', 'leadEn' => 'Make a Bengali handwriting practice sheet from any letters or words.'])

        <div class="mt-5 grid gap-5 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] sm:p-6 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
            <div class="flex min-w-0 flex-col gap-4">
                <div>
                    <label for="sh-in" class="text-sm font-extrabold text-ink2">কী লেখা অনুশীলন হবে <span class="font-normal">(প্রতি লাইনে একটা অক্ষর, শব্দ বা নাম)</span></label>
                    <textarea id="sh-in" data-in rows="5" lang="bn" maxlength="2000" placeholder="মা&#10;বাবা&#10;আমার নাম" class="mt-1 w-full resize-y rounded-xl border-2 border-rule bg-paper p-3 font-serif text-xl leading-relaxed focus:border-sky-deep focus:bg-white"></textarea>
                    <label class="flex min-h-11 items-center gap-3 text-base font-bold"><input type="checkbox" data-phonetic class="h-6 w-6"> ইংরেজি অক্ষরে লিখছি (ma → মা)</label>
                    <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-ink2">তৈরি তালিকা:
                        @foreach ($lists as $k => [$label, $items])
                            <button type="button" data-preset="{{ $items }}" class="min-h-11 rounded-full border-2 border-rule px-3 font-bold text-navy hover:border-navy">{{ $label }}</button>
                        @endforeach
                    </p>
                </div>
                <div>
                    <label for="sh-title" class="text-sm font-extrabold text-ink2">পাতার ওপরে <span class="font-normal">(ঐচ্ছিক)</span></label>
                    <input id="sh-title" data-title type="text" maxlength="60" lang="bn" placeholder="হাতের লেখা অনুশীলন" class="mt-1 w-full rounded-xl border-2 border-rule bg-paper p-3 text-lg focus:border-sky-deep focus:bg-white">
                    <label class="flex min-h-11 items-center gap-2 text-sm font-bold"><input type="checkbox" data-namebox checked> নাম আর তারিখ লেখার জায়গা</label>
                </div>
                <div role="group" aria-labelledby="sh-size" class="flex flex-wrap gap-2">
                    <span id="sh-size" class="w-full text-sm font-extrabold text-ink2">অক্ষরের মাপ</span>
                    <button type="button" data-size="big" aria-pressed="true" class="{{ $chip }}">বড় (ছোটদের)</button>
                    <button type="button" data-size="mid" aria-pressed="false" class="{{ $chip }}">মাঝারি</button>
                    <button type="button" data-size="small" aria-pressed="false" class="{{ $chip }}">ছোট</button>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <label class="text-sm font-extrabold text-ink2">বোলানোর লাইন
                        <select data-trace class="{{ $field }}">@foreach ([1, 2, 3, 4] as $n)<option value="{{ $n }}" @selected($n === 2)>{{ \App\Support\Bn::num((string) $n) }}</option>@endforeach</select></label>
                    <label class="text-sm font-extrabold text-ink2">নিজে লেখার লাইন
                        <select data-blank class="{{ $field }}">@foreach ([0, 1, 2, 3] as $n)<option value="{{ $n }}" @selected($n === 1)>{{ \App\Support\Bn::num((string) $n) }}</option>@endforeach</select></label>
                </div>
                <div role="group" aria-labelledby="sh-style" class="flex flex-wrap gap-2">
                    <span id="sh-style" class="w-full text-sm font-extrabold text-ink2">বোলানোর অক্ষর</span>
                    <button type="button" data-style="grey" aria-pressed="true" class="{{ $chip }}">হালকা ধূসর</button>
                    <button type="button" data-style="outline" aria-pressed="false" class="{{ $chip }}">শুধু রেখা</button>
                </div>
                <div role="group" aria-labelledby="sh-font" class="flex flex-wrap gap-2">
                    <span id="sh-font" class="w-full text-sm font-extrabold text-ink2">অক্ষরের ধরন</span>
                    <button type="button" data-font="sans" aria-pressed="true" class="{{ $chip }} font-sans">সোজা</button>
                    <button type="button" data-font="serif" aria-pressed="false" class="{{ $chip }} font-serif">বইয়ের মতো</button>
                </div>
                <div role="group" aria-labelledby="sh-paper" class="flex flex-wrap gap-2">
                    <span id="sh-paper" class="w-full text-sm font-extrabold text-ink2">কাগজ</span>
                    <button type="button" data-paper="a4" aria-pressed="true" class="{{ $chip }}">A4</button>
                    <button type="button" data-paper="letter" aria-pressed="false" class="{{ $chip }}" lang="en">US Letter</button>
                </div>
            </div>
            <div class="flex min-w-0 flex-col gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" data-print class="flex min-h-11 items-center rounded-full bg-red px-5 font-extrabold text-white">ছাপুন বা PDF রাখুন</button>
                    <span class="text-sm text-ink2" data-msg role="status">ছাপার জানলায় “Save as PDF” বেছে নিলে PDF হয়।</span>
                </div>
                <div data-hw-box class="overflow-hidden rounded-2xl border-2 border-rule bg-paper p-2">
                    <div data-hw-scale class="origin-top-left">
                        <div data-hw-sheet lang="bn" aria-label="পাতার নমুনা" role="region" class="bg-white text-navy"></div>
                    </div>
                </div>
            </div>
        </div>

        @include('tools.partials.guide')
        <p class="mt-6"><a href="{{ \App\Support\LearnCourse::url('worksheets') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">বাংলা শিখির তৈরি ওয়ার্কশিট আর চার্ট (PDF) →</a></p>
        @include('tools.partials.faq')
    </article>
</x-layouts.app>
