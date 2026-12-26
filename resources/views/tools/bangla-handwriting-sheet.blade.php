{{-- D378/D433 হাতের লেখার পাতা: any letters, words or a name made into a handwriting sheet in the reader's browser
     (resources/js/tools.js): see it, write over the grey, write alone; printed or saved as PDF from the print dialog.
     The fixed lesson sheets stay at /janun/learn-bengali/worksheets/ (D321).
     D433: the sheet lies on the mat (first page in view, the rest scrolls inside the paper); one primary action, print.
     The script presses buttons (data-size, data-style, data-font, data-paper) and reads the two selects on "change";
     the look is in resources/css/tools/bn-pages.css. --}}
@php
    $lists = [
        'swar' => ['স্বরবর্ণ', 'অ আ ই ঈ উ ঊ ঋ এ ঐ ও ঔ'],
        'byanjan' => ['ব্যঞ্জনবর্ণ', 'ক খ গ ঘ ঙ চ ছ জ ঝ ঞ ট ঠ ড ঢ ণ ত থ দ ধ ন প ফ ব ভ ম য র ল শ ষ স হ ড় ঢ় য় ৎ ং ঃ'],
        'onko' => ['বাংলা অঙ্ক', '০ ১ ২ ৩ ৪ ৫ ৬ ৭ ৮ ৯'],
        'kar' => ['কার-চিহ্ন', 'কা কি কী কু কূ কৃ কে কৈ কো কৌ'],
    ];
@endphp
<x-layouts.app :seo="$seo" :share-tags="\App\Support\ShareTags::line('tool')">
    @vite('resources/js/tools.js')
    <article class="tl-page" data-tool="sheet">
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['h1More' => 'দেখে লেখা, বোলানো, নিজে লেখা',
            'lead' => 'ছোটদের নাম, বানানের শব্দ, কবিতার লাইন বা যেকোনো অক্ষর দিয়ে হাতের লেখার পাতা বানান: দেখে লেখা, ধূসরের ওপর বোলানো, তারপর নিজে লেখা। ছাপুন বা PDF রাখুন।',
            'leadEn' => 'Make a Bengali handwriting practice sheet from any letters or words.',
            'facts' => [['৪টি তৈরি তালিকা', 'স্বর, ব্যঞ্জন, অঙ্ক, কার'], ['A4 বা Letter', 'ছাপুন বা PDF'], ['বিনামূল্যে', 'পাতা ফোনেই তৈরি হয়']]])

        <x-tool.bench>
            <x-slot:desk>
                <x-tool.mat label="পাতার নমুনা">
                    <div class="sh-stage">
                        <div class="tl-front tl-paper sh-front">
                            <div data-hw-box class="sh-box" tabindex="0" role="group" aria-label="পাতার নমুনা: পুরো পাতা দেখতে এর ভেতরে নামুন">
                                <div data-hw-scale class="sh-scale">
                                    <div data-hw-sheet lang="bn" aria-label="পাতার নমুনা" role="region" class="bg-white text-navy"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </x-tool.mat>
                <x-tool.print-bar>
                    <x-tool.print-button icon="print" data-print>ছাপুন বা PDF রাখুন</x-tool.print-button>
                    <x-slot:note>ছাপার জানলায় “Save as PDF” বেছে নিলে PDF হয়।</x-slot:note>
                </x-tool.print-bar>
                <p class="bn-msg" data-msg role="status"></p>
            </x-slot:desk>

            <noscript><p class="font-bold text-red">পাতা আপনার ব্রাউজারেই তৈরি হয়: জাভাস্ক্রিপ্ট চালু করুন।</p></noscript>

            <x-tool.section n="১" title="কী লেখা অনুশীলন হবে">
                <div class="tl-f">
                    <span class="tl-label" id="sh-lists">তৈরি তালিকা</span>
                    <div class="sh-lists" role="group" aria-labelledby="sh-lists">
                        @foreach ($lists as $k => [$label, $items])
                            <button type="button" data-preset="{{ $items }}" class="sh-preset">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
                <x-tool.field for="sh-in" label="অথবা নিজে লিখুন" hint="প্রতি লাইনে একটা অক্ষর, শব্দ বা নাম।">
                    <textarea id="sh-in" data-in rows="4" lang="bn" maxlength="2000" placeholder="প্রতি লাইনে একটা শব্দ" class="tl-input font-serif sh-area"></textarea>
                </x-tool.field>
                <x-tool.switch id="sh-phonetic" label="ইংরেজি অক্ষরে লিখছি" hint="ma লিখলে মা হবে: বাংলা কি-বোর্ড না থাকলে।" data-phonetic />
            </x-tool.section>

            <x-tool.section n="২" title="লাইন আর অক্ষর">
                <div class="tl-f">
                    <span class="tl-label" id="sh-size">অক্ষরের মাপ</span>
                    <div class="tl-seg bn-seg" role="group" aria-labelledby="sh-size">
                        <button type="button" data-size="big" aria-pressed="true">বড়<small>ছোটদের</small></button>
                        <button type="button" data-size="mid" aria-pressed="false">মাঝারি</button>
                        <button type="button" data-size="small" aria-pressed="false">ছোট</button>
                    </div>
                </div>
                <div class="tl-row2 tl-keep">
                    <x-tool.field for="sh-trace" label="বোলানোর লাইন">
                        <select id="sh-trace" data-trace class="tl-input">@foreach ([1, 2, 3, 4] as $n)<option value="{{ $n }}" @selected($n === 2)>{{ \App\Support\Bn::num((string) $n) }}</option>@endforeach</select>
                    </x-tool.field>
                    <x-tool.field for="sh-blank" label="নিজে লেখার লাইন">
                        <select id="sh-blank" data-blank class="tl-input">@foreach ([0, 1, 2, 3] as $n)<option value="{{ $n }}" @selected($n === 1)>{{ \App\Support\Bn::num((string) $n) }}</option>@endforeach</select>
                    </x-tool.field>
                </div>
                <div class="tl-row2 tl-keep">
                    <div class="tl-f">
                        <span class="tl-label" id="sh-style">বোলানোর অক্ষর</span>
                        <div class="tl-seg bn-seg" role="group" aria-labelledby="sh-style">
                            <button type="button" data-style="grey" aria-pressed="true">হালকা ধূসর</button>
                            <button type="button" data-style="outline" aria-pressed="false">শুধু রেখা</button>
                        </div>
                    </div>
                    <div class="tl-f">
                        <span class="tl-label" id="sh-font">অক্ষরের ধরন</span>
                        <div class="tl-seg bn-seg" role="group" aria-labelledby="sh-font">
                            <button type="button" data-font="sans" aria-pressed="true" class="font-sans">সোজা</button>
                            <button type="button" data-font="serif" aria-pressed="false" class="font-serif">বইয়ের মতো</button>
                        </div>
                    </div>
                </div>
            </x-tool.section>

            <x-tool.section n="৩" title="পাতা">
                <x-tool.field for="sh-title" label="পাতার ওপরে" optional="(না দিলে “হাতের লেখা অনুশীলন”)">
                    <input id="sh-title" data-title type="text" maxlength="60" lang="bn" class="tl-input">
                </x-tool.field>
                <x-tool.switch id="sh-namebox" label="নাম আর তারিখ লেখার জায়গা" :checked="true" data-namebox />
                <div class="tl-f">
                    <span class="tl-label" id="sh-paper">কাগজ</span>
                    <div class="tl-seg bn-seg" role="group" aria-labelledby="sh-paper">
                        <button type="button" data-paper="a4" aria-pressed="true">A4</button>
                        <button type="button" data-paper="letter" aria-pressed="false" lang="en">US Letter</button>
                    </div>
                </div>
                <x-tool.privacy>আপনার লেখা আমাদের কাছে আসে না: পাতা আপনার ফোন বা কম্পিউটারেই তৈরি হয়।</x-tool.privacy>
            </x-tool.section>
        </x-tool.bench>

        @include('tools.partials.guide')
        <p class="mt-4"><a href="{{ \App\Support\LearnCourse::url('worksheets') }}" class="tl-next">বাংলা শিখির তৈরি ওয়ার্কশিট আর চার্ট (PDF) →</a></p>
        @include('tools.partials.faq')
    </article>
</x-layouts.app>
