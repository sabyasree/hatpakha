{{-- D377/D433 ছবিতে বাংলা লেখা: the reader's words drawn on a canvas in their browser with real Bengali fonts (the browser
     shapes conjuncts; image AIs and many apps break them). Their photo never leaves the device. Colours: logo palette.
     The script is the photo part of resources/js/tools.js (it presses buttons: data-size, data-theme, data-font, data-align);
     the look is in resources/css/tools/bn-pages.css. D433: the picture lies on the mat; one primary action, share (it saves
     the picture where sharing is not offered); "ছবি নামান" stays beside it, also on a phone. --}}
@php
    $themes = [
        'kagoj' => ['কাগজ', '#FBEBD8', '#13212C'], 'raat' => ['রাত', '#13212C', '#FFFFFF'], 'lal' => ['লাল', '#CB1B32', '#FFFFFF'],
        'akash' => ['আকাশ', '#DDF1FA', '#12304A'], 'golapi' => ['গোলাপি', '#F08D90', '#13212C'], 'peach' => ['পিচ', '#EFC08D', '#13212C'],
    ];
@endphp
<x-layouts.app :seo="$seo" :share-tags="\App\Support\ShareTags::line('tool')">
    @vite('resources/js/tools.js')
    <article class="tl-page" data-tool="photo">
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['h1More' => 'স্ট্যাটাস, পোস্ট আর কভারের ছবি',
            'lead' => 'বাংলা লেখা দিয়ে স্ট্যাটাস, পোস্ট বা কভারের ছবি বানান, চাইলে নিজের ছবির ওপরে। যুক্তাক্ষর ঠিকঠাক থাকে, অক্ষর ভাঙে না।',
            'leadEn' => 'Bengali text on a picture, with conjuncts drawn right.',
            'facts' => [['৩টি মাপ', 'পোস্ট, স্টোরি, কভার'], ['৬টি রং', 'বা নিজের ছবি'], ['বিনামূল্যে', 'ছবি ফোনেই তৈরি হয়']]])

        <x-tool.bench>
            <x-slot:desk>
                <x-tool.mat label="আপনার ছবির নমুনা">
                    <div class="ph-stage">
                        <div class="tl-front tl-paper ph-front">
                            <canvas data-canvas width="1080" height="1080" role="img" aria-label="আপনার ছবি" class="ph-canvas"></canvas>
                        </div>
                    </div>
                </x-tool.mat>
                <x-tool.print-bar class="ph-bar">
                    <x-tool.print-button icon="none" data-photo-share><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/></svg>ছবি শেয়ার করুন</x-tool.print-button>
                    <button type="button" class="tl-textbtn ph-keep" data-save>ছবি নামান</button>
                    <x-slot:note>ফোনে “শেয়ার” টিপলে WhatsApp, ফেসবুক বা অন্য অ্যাপ খোলে; কম্পিউটারে ছবিটা নেমে আসে (PNG)।</x-slot:note>
                </x-tool.print-bar>
                <p class="bn-msg" data-msg role="status"></p>
            </x-slot:desk>

            <noscript><p class="font-bold text-red">ছবি আপনার ব্রাউজারেই আঁকা হয়: জাভাস্ক্রিপ্ট চালু করুন।</p></noscript>

            <x-tool.section n="১" title="লেখা">
                <x-tool.field for="ph-in" label="ছবিতে কী লেখা থাকবে">
                    <textarea id="ph-in" data-in rows="4" lang="bn" maxlength="400" placeholder="কবিতার লাইন, শুভেচ্ছা বা মনের কথা" class="tl-input font-serif ph-area"></textarea>
                </x-tool.field>
                <x-tool.switch id="ph-phonetic" label="ইংরেজি অক্ষরে লিখছি" hint="ami লিখলে আমি হবে: বাংলা কি-বোর্ড না থাকলে।" data-phonetic />
                <x-tool.field for="ph-by" label="নিচে নাম বা সূত্র" optional="(না দিলেও চলে)" class="mt-3">
                    <input id="ph-by" data-by type="text" maxlength="60" lang="bn" class="tl-input">
                </x-tool.field>
            </x-tool.section>

            <x-tool.section n="২" title="মাপ আর রং">
                <div class="tl-f">
                    <span class="tl-label" id="ph-size">কোথায় দেবেন</span>
                    <div class="tl-seg bn-seg" role="group" aria-labelledby="ph-size">
                        <button type="button" data-size="square" aria-pressed="true">পোস্ট<small>চৌকো</small></button>
                        <button type="button" data-size="story" aria-pressed="false">স্টোরি<small>স্ট্যাটাস</small></button>
                        <button type="button" data-size="cover" aria-pressed="false">কভার<small>ফেসবুক</small></button>
                    </div>
                </div>
                <div class="tl-f">
                    <span class="tl-label" id="ph-theme">রং</span>
                    <div class="bn-picks" role="group" aria-labelledby="ph-theme">
                        @foreach ($themes as $k => [$label, $bg, $fg])
                            <button type="button" class="bn-pick" data-theme="{{ $k }}" data-bg="{{ $bg }}" data-fg="{{ $fg }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"><span class="ph-swatch" aria-hidden="true" style="background: {{ $bg }}; color: {{ $fg }}">অ আ</span><span class="bn-pick-name">{{ $label }}</span></button>
                        @endforeach
                    </div>
                </div>
                <div class="tl-f">
                    <span class="tl-label" id="ph-own">নিজের ছবি <span class="tl-opt">(না দিলেও চলে)</span></span>
                    <div class="ph-own" role="group" aria-labelledby="ph-own">
                        <label class="ph-file"><input type="file" data-photo accept="image/*" class="sr-only"> ছবি বেছে নিন</label>
                        <button type="button" class="tl-textbtn" data-photo-clear hidden>ছবি সরান</button>
                    </div>
                    <p class="tl-hint">ছবি দিলে লেখা সাদা হয়ে ছবির ওপরে বসবে। ছবি আপনার ফোনেই থাকে।</p>
                </div>
            </x-tool.section>

            <x-tool.section n="৩" title="অক্ষর">
                <div class="tl-f">
                    <span class="tl-label" id="ph-font">অক্ষরের ধরন</span>
                    <div class="tl-seg bn-seg" role="group" aria-labelledby="ph-font">
                        <button type="button" data-font="serif" aria-pressed="true" class="font-serif">বইয়ের মতো</button>
                        <button type="button" data-font="sans" aria-pressed="false">সোজা</button>
                        <button type="button" data-font="hand" aria-pressed="false" class="font-hand">হাতের লেখা</button>
                    </div>
                </div>
                <div class="tl-row2 tl-keep">
                    <div class="tl-f">
                        <span class="tl-label" id="ph-align">লেখা বসবে</span>
                        <div class="tl-seg bn-seg" role="group" aria-labelledby="ph-align">
                            <button type="button" data-align="center" aria-pressed="true">মাঝখানে</button>
                            <button type="button" data-align="left" aria-pressed="false">বাঁ দিকে</button>
                        </div>
                    </div>
                    <x-tool.field for="ph-scale" label="লেখার মাপ">
                        <input id="ph-scale" type="range" data-scale min="60" max="140" value="100" class="ph-range">
                    </x-tool.field>
                </div>
                <x-tool.switch id="ph-mark" label="নিচে ছোট করে hatpakha.com" :checked="true" data-mark />
                <x-tool.privacy>আপনার লেখা আর ছবি আমাদের কাছে আসে না: ছবি আপনার ফোন বা কম্পিউটারেই তৈরি হয়।</x-tool.privacy>
            </x-tool.section>
        </x-tool.bench>

        @include('tools.partials.guide')
        @include('tools.partials.faq')
    </article>
</x-layouts.app>
