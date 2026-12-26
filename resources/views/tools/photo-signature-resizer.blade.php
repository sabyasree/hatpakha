{{-- D380/D433 ছবি ও স্বাক্ষর রিসাইজ: the reader's photo is cropped, resized and squeezed under the portal's size limit in their
     own browser (resources/js/tools/resizer-page.js, arithmetic in resize.js, tested by tests/js/resizer.check.mjs; the
     page's look in resources/css/tools/resizer.css). The photo is never sent anywhere and never kept. D386: any size the
     reader types; a few common sizes fill the boxes. D433: the photo lies on the mat in the frame of the size asked for
     (empty: the blank frame, with the size written in it); the finished picture is a small print beside it; one primary
     action, download. --}}
@php
    $presets = ['sq300' => '৩০০×৩০০ পিক্সেল · ১০০ KB', 'pass' => '৩.৫×৪.৫ সেমি (৪১৩×৫৩১) · ২০০ KB', 'sq600' => '২×২ ইঞ্চি (৬০০×৬০০) · ২০০ KB', 'sign' => 'স্বাক্ষর ৩০০×৮০ · ৬০ KB', 'sign2' => 'স্বাক্ষর ১৪০×৬০ · ২০ KB'];
@endphp
<x-layouts.app :seo="$seo" :share-tags="\App\Support\ShareTags::line('tool')">
    @vite('resources/js/tools.js')
    <article class="tl-page" data-tool="resizer">
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['h1More' => 'যেকোনো মাপ, যত KB চান',
            'lead' => 'মাপ লিখুন বা চেনা মাপ বেছে নিন, ছবি দিন, ঠিক অংশটা ফ্রেমে রেখে নামিয়ে নিন।',
            'leadEn' => 'Resize a photo or signature to any size and KB limit.',
            'facts' => [['পিক্সেল আর KB', 'যা চাওয়া হয়েছে'], ['JPG', 'সাদা পটে'], ['বিনামূল্যে', 'ছবি আপনার ফোনেই থাকে']]])

        <x-tool.bench>
            <x-slot:desk>
                <x-tool.mat label="ছবির ফ্রেম আর তৈরি ছবি" :ruler="true">
                    <div class="rs-mat-in">
                    <div class="rs-stage">
                        {{-- empty: the frame of the size asked for, blank, with the size in it; then the photo under the frame --}}
                        <div class="rs-frame tl-front tl-paper" data-rs-empty style="aspect-ratio: 1">
                            <svg class="rs-sil" data-rs-sil="photo" viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="38" r="17" fill="none" stroke="#E8DCCB" stroke-width="2.2"/><path d="M18 96c3-20 16-30 32-30s29 10 32 30" fill="none" stroke="#E8DCCB" stroke-width="2.2"/></svg>
                            <svg class="rs-sil" data-rs-sil="sign" hidden viewBox="0 0 200 60" aria-hidden="true"><path d="M20 44h160" stroke="#E8DCCB" stroke-width="1.6"/><path d="M26 38c14-22 22-26 24-18s-8 18 4 14 12-20 22-16 0 14 12 12 18-14 26-8" fill="none" stroke="#E8DCCB" stroke-width="2.4" stroke-linecap="round"/></svg>
                            <p class="rs-frame-size" data-rs-empty-size>৩০০×৩০০ পিক্সেল</p>
                            <div class="rs-picks">
                                <label class="rs-pick">
                                    <input type="file" data-rs-file accept="image/*" class="sr-only"> <span data-rs-pick>ছবি বেছে নিন</span></label>
                                <label class="rs-pick rs-pick-2">
                                    <input type="file" data-rs-file accept="image/*" capture="environment" class="sr-only"> ক্যামেরায় তুলুন</label>
                            </div>
                        </div>
                        <div class="rs-viewbox" data-rs-viewbox hidden>
                            <canvas data-rs-view tabindex="0" role="img" aria-label="ছবির যে অংশ থাকবে" aria-describedby="rs-how" class="rs-view tl-front tl-paper"></canvas>
                        </div>
                    </div>
                    {{-- the finished picture: a small print lying on the mat, with its size and weight --}}
                    <div class="rs-outrow" data-rs-result hidden>
                        <div class="rs-print tl-paper"><img data-rs-out alt="তৈরি ছবি" width="300" height="300"></div>
                        <div>
                            <p class="tl-count" data-rs-info aria-live="polite"></p>
                            <p class="tl-count-sub">এই ছবিটাই নামবে: ঠিক এই মাপে, JPG।</p>
                        </div>
                    </div>
                    </div>
                </x-tool.mat>
                <x-tool.print-bar>
                    <x-slot:mini><b data-rs-mini>৩০০×৩০০</b><span data-rs-mini-sub>আগে ছবি দিন</span></x-slot:mini>
                    <x-tool.print-button icon="download" data-rs-save disabled>নামিয়ে নিন</x-tool.print-button>
                    <button type="button" class="tl-textbtn" data-rs-again hidden>আরেকটা ছবি</button>
                </x-tool.print-bar>
                <p class="rs-msg" data-rs-msg role="status">ছবি আপনার ফোন বা কম্পিউটারেই তৈরি হয়: আমাদের কাছে আসে না, কোথাও রাখা হয় না।</p>
            </x-slot:desk>

            <noscript><p class="font-bold text-red">ছবি আপনার ব্রাউজারেই তৈরি হয়: জাভাস্ক্রিপ্ট চালু করুন।</p></noscript>

            <x-tool.section n="১" title="কী বানাবেন">
                <x-tool.segmented name="rs-kind" label="ছবি না স্বাক্ষর" :options="['photo' => 'ছবি', 'sign' => 'স্বাক্ষর']" value="photo" data-rs-kind />
                <p class="tl-hint -mt-2 mb-2" data-rs-tip>পরিষ্কার আলোয়, সাদা বা হালকা রঙের দেওয়ালের সামনে তোলা ছবি সবচেয়ে ভালো হয়।</p>
            </x-tool.section>

            {{-- D386: the size is the reader's; the ready sizes only fill these boxes --}}
            <x-tool.section n="২" title="কোন মাপে চাই">
                <x-tool.field for="rs-ready" label="চেনা মাপ" hint="বাছলে নিচের ঘরগুলো ভরে যায়; তারপরও বদলানো যায়। ফর্মে যে মাপ চাওয়া আছে, সেটাই লিখুন।">
                    <select id="rs-ready" data-rs-ready aria-describedby="rs-ready-hint" class="tl-input">
                        <option value="">নিজের মাপ (নিচে লিখুন)</option>
                        @foreach ($presets as $k => $label)<option value="{{ $k }}" data-rs-preset="{{ $k }}" @selected($k === 'sq300')>{{ $label }}</option>@endforeach
                    </select>
                </x-tool.field>
                <div class="tl-row2 tl-keep">
                    <x-tool.field for="rs-w" label="চওড়া" optional="(পিক্সেল)"><input id="rs-w" data-rs-w type="text" inputmode="numeric" maxlength="5" value="300" autocomplete="off" class="tl-input"></x-tool.field>
                    <x-tool.field for="rs-h" label="উচ্চতা" optional="(পিক্সেল)"><input id="rs-h" data-rs-h type="text" inputmode="numeric" maxlength="5" value="300" autocomplete="off" class="tl-input"></x-tool.field>
                </div>
                <div class="tl-row2 tl-keep">
                    <x-tool.field for="rs-max" label="সবচেয়ে বেশি" optional="(KB)"><input id="rs-max" data-rs-max type="text" inputmode="decimal" maxlength="6" value="100" autocomplete="off" aria-describedby="rs-kb-hint" class="tl-input"></x-tool.field>
                    <x-tool.field for="rs-min" label="সবচেয়ে কম" optional="(KB, না দিলেও চলে)"><input id="rs-min" data-rs-min type="text" inputmode="decimal" maxlength="6" autocomplete="off" aria-describedby="rs-kb-hint" class="tl-input"></x-tool.field>
                </div>
                <p class="tl-hint -mt-2 mb-2" id="rs-kb-hint">“সবচেয়ে বেশি” খালি রাখলে কোনো সীমা থাকে না।</p>
            </x-tool.section>

            {{-- the crop: the photo moves under a fixed frame of the output's shape (the frame is on the mat) --}}
            <x-tool.section n="৩" title="কোন অংশটা থাকবে">
                <p class="tl-hint" data-rs-crop-wait>ছবি দিলে এখানে কাছে-দূরে করার বোতাম আসবে।</p>
                <div data-rs-crop hidden>
                    <p id="rs-how" class="tl-hint mb-3">আঙুল বা মাউস দিয়ে ফ্রেমের ভেতরে ছবিটা টেনে সরান। কি-বোর্ডে তীর-চিহ্ন দিয়ে সরান, + আর − দিয়ে কাছে-দূরে।</p>
                    <div class="rs-zoom" role="group" aria-label="কাছে-দূরে">
                        <button type="button" data-rs-zoom="out" aria-label="দূরে">−</button>
                        <button type="button" data-rs-zoom="in" aria-label="কাছে">+</button>
                        <button type="button" data-rs-zoom="fit">পুরো ছবি</button>
                        <button type="button" data-rs-zoom="reset">আবার মাঝখানে</button>
                    </div>
                    <div data-rs-whiten-row class="mt-3">
                        <x-tool.switch id="rs-whiten" label="সাদা কাগজ আরও সাদা করুন" hint="স্বাক্ষরের ছবিতে কাগজের ছায়া আর হলদেটে ভাব সরিয়ে কালি গাঢ় করে।" data-rs-whiten />
                    </div>
                </div>
                <x-tool.privacy>ছবি আপনার ফোন বা কম্পিউটারেই তৈরি হয়: আমাদের কাছে আসে না, কোথাও রাখা হয় না।</x-tool.privacy>
                <x-tool.more-actions>
                    <button type="button" class="tl-textbtn" data-rs-again hidden>আরেকটা ছবি</button>
                </x-tool.more-actions>
            </x-tool.section>
        </x-tool.bench>

        @include('tools.partials.guide')
        @include('tools.partials.faq')
    </article>
</x-layouts.app>
