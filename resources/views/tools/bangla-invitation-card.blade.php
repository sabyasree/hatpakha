{{-- D380/D433 নিমন্ত্রণপত্র: the card is drawn on a canvas in the reader's browser (resources/js/tools/invitation-page.js; wording
     and text arithmetic in invitation.js, tested by tests/js/invitation.check.mjs; the page's look in
     resources/css/tools/invitation.css). Nothing is sent; the draft stays in this browser. D387: sixteen designs drawn as paths
     (invitation-designs.js), logo palette only, each shown in the design picker as a real small picture of the reader's own
     card; a small "hatpakha.com" line inside the design (owner, D387). D433: the card lies on the mat; one primary action
     (send the picture), printing as a visible second button (the note says both work), saving as a text button. --}}
@php
    $occasions = ['biye' => 'বিয়ে', 'bouvat' => 'বৌভাত', 'annaprashan' => 'অন্নপ্রাশন', 'upanayan' => 'উপনয়ন', 'sadh' => 'সাধভক্ষণ', 'jonmodin' => 'জন্মদিন', 'pujo' => 'পুজো', 'grihoprobesh' => 'গৃহপ্রবেশ', 'akika' => 'আকিকা', 'onno' => 'অন্য অনুষ্ঠান'];
    // the same keys and names as invitation-designs.js (ToolsTest checks)
    // in the order of POPULAR in invitation.js; the page puts the occasion's own designs first (D390)
    $designs = ['topor' => 'টোপর', 'shubho' => 'লাল-সোনা', 'jora' => 'জোড়া মাছ', 'shankha' => 'শাঁখা-পলা', 'benarasi' => 'বেনারসি', 'alpana' => 'আলপনা', 'pot' => 'পটচিত্র', 'kantha' => 'কাঁথা', 'terracotta' => 'টেরাকোটা', 'toran' => 'তোরণ', 'ghot' => 'মঙ্গলঘট', 'jolrong' => 'জলরঙা ফুল', 'utsav' => 'বেলুন', 'mihrab' => 'মেহরাব', 'kolkata' => 'কলকাতা', 'saral' => 'সরল আধুনিক'];
@endphp
<x-layouts.app :seo="$seo" :share-tags="\App\Support\ShareTags::line('tool')">
    @vite('resources/js/tools.js')
    <article class="tl-page" data-tool="invitation" @isset($preset['occasion']) data-inv-preset="{{ $preset['occasion'] }}" @endisset>   {{-- D455: a page for one occasion opens with it chosen --}}
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['h1More' => 'বিয়ে, অন্নপ্রাশন, জন্মদিনের কার্ড',
            'lead' => 'অনুষ্ঠান বেছে নাম, দিন আর ঠিকানা লিখুন, পছন্দের নকশা নিন: কার্ডের ছবি WhatsApp-এ পাঠান বা ছেপে নিন।',
            'leadEn' => 'Bengali invitation card maker.',
            'facts' => [['১৬টি', 'বাংলা নকশা'], ['A5 বা A4', 'ছাপার কাগজ'], ['বিনামূল্যে', 'কিছুই আমাদের কাছে আসে না']]])

        <x-tool.bench>
            <x-slot:desk>
                <x-tool.mat label="আপনার কার্ডের নমুনা" :inches="7">
                    <div class="inv-stage">
                        <div class="inv-cardbox">
                            {{-- a second card behind (many cards, without words); the script copies the card onto it --}}
                            <canvas class="tl-behind tl-paper inv-behind" data-inv-behind width="270" height="382" aria-hidden="true"></canvas>
                            <div class="tl-front tl-paper inv-front">
                                <canvas data-inv-canvas width="1080" height="1528" role="img" aria-label="আপনার নিমন্ত্রণপত্র" class="inv-canvas"></canvas>
                            </div>
                        </div>
                        <div class="inv-side">
                            <div class="tl-sheet is-a4 inv-sheet" data-inv-sheet aria-hidden="true"><i></i></div>
                            <div>
                                <p class="tl-count" data-inv-count aria-live="polite">নকশা: টোপর</p>
                                <p class="tl-count-sub" data-inv-count-sub>ছবি ১০৮০×১৫২৮ পিক্সেল, WhatsApp-এ পাঠানোর মাপ। ছাপা হবে A5 কাগজে।</p>
                            </div>
                        </div>
                    </div>
                </x-tool.mat>
                <x-tool.print-bar>
                    <x-slot:mini><b data-inv-mini>নকশা: টোপর</b><span data-inv-mini-sub>লম্বা কার্ড · A5</span></x-slot:mini>
                    <x-tool.print-button icon="none" data-inv-share><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/></svg>কার্ড পাঠান</x-tool.print-button>
                    <button type="button" class="inv-btn2" data-inv-print><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4v-7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v7h-2"/><path d="M7 14h10v7H7z"/></svg><span>ছাপুন</span></button>
                    <button type="button" class="tl-textbtn" data-inv-save>ছবি নামান</button>
                    <x-slot:note>ছবি পাঠানো আর কাগজে ছাপা, দুটোই হয়। ফোনে “কার্ড পাঠান” টিপলে WhatsApp বা অন্য অ্যাপ খোলে; কম্পিউটারে ছবিটা নেমে আসে। “ছাপুন” টিপলে A5 বা A4 কাগজে ছাপা যায়।</x-slot:note>
                </x-tool.print-bar>
                <p class="inv-msg" data-inv-msg role="status"></p>
            </x-slot:desk>

            <noscript><p class="font-bold text-red">কার্ড আপনার ব্রাউজারেই আঁকা হয়: জাভাস্ক্রিপ্ট চালু করুন।</p></noscript>

            <x-tool.section n="১" title="অনুষ্ঠান আর নাম">
                <x-tool.field for="inv-occasion" label="কোন অনুষ্ঠান">
                    <select id="inv-occasion" data-inv-occasion-select class="tl-input">
                        @foreach ($occasions as $k => $label)<option value="{{ $k }}" data-inv-occasion="{{ $k }}" @selected(isset($preset['occasion']) ? $k === $preset['occasion'] : $loop->first)>{{ $label }}</option>@endforeach
                    </select>
                </x-tool.field>
                <x-tool.field for="inv-names" label="পাত্র ও পাত্রীর নাম" data-inv-names-field>
                    <input id="inv-names" data-inv-field="names" type="text" maxlength="120" lang="bn" autocomplete="off" class="tl-input font-serif">
                </x-tool.field>
                <div class="tl-row2">
                    <x-tool.field for="inv-date" label="তারিখ"><input id="inv-date" data-inv-field="date" type="date" aria-describedby="inv-date-bn" class="tl-input"><p class="tl-hint inv-date-bn" id="inv-date-bn" data-inv-date-bn lang="bn"></p></x-tool.field>
                    <x-tool.field for="inv-time" label="সময়"><input id="inv-time" data-inv-field="time" type="text" maxlength="80" lang="bn" placeholder="বেলা আর সময়" class="tl-input"></x-tool.field>
                </div>
            </x-tool.section>

            <x-tool.section n="২" title="নকশা">
                <div class="tl-f">
                    <span class="tl-label" id="inv-design-l">কার্ডের নকশা <span class="tl-opt">(অনুষ্ঠানের সঙ্গে মানানসইগুলো আগে)</span></span>
                    <div class="tl-picks inv-picks" role="radiogroup" aria-labelledby="inv-design-l" data-inv-designs>
                        @foreach ($designs as $k => $label)
                            <label class="tl-pick"><input type="radio" name="inv-design" value="{{ $k }}" data-inv-design="{{ $k }}" @checked($loop->first)><div class="tl-pick-art" aria-hidden="true"><canvas data-inv-thumb="{{ $k }}" width="240" height="340" class="inv-thumb"></canvas></div><span class="tl-pick-name">{{ $label }}</span><span data-inv-suits hidden class="inv-suits">মানানসই</span></label>
                        @endforeach
                    </div>
                </div>
            </x-tool.section>

            <x-tool.section n="৩" title="কার্ডের কথা">
                <x-tool.field for="inv-heading" label="শিরোনাম">
                    <input id="inv-heading" data-inv-field="heading" type="text" maxlength="60" lang="bn" class="tl-input font-hand inv-hand">
                </x-tool.field>
                <x-tool.field for="inv-text" label="আমন্ত্রণের কথা" hint="অনুষ্ঠান বাছলে চেনা কথা বসে যায়; বদলে নিজের মতো লিখতে পারেন।">
                    <textarea id="inv-text" data-inv-field="text" rows="4" maxlength="400" lang="bn" aria-describedby="inv-text-hint" class="tl-input font-serif inv-area"></textarea>
                </x-tool.field>
                <x-tool.field for="inv-venue" label="স্থান">
                    <textarea id="inv-venue" data-inv-field="venue" rows="2" maxlength="200" lang="bn" placeholder="অনুষ্ঠানবাড়ির নাম ও ঠিকানা" class="tl-input inv-area"></textarea>
                </x-tool.field>
                <x-tool.field for="inv-from" label="নিবেদক" optional="(যাঁরা নিমন্ত্রণ করছেন)">
                    <textarea id="inv-from" data-inv-field="from" rows="2" maxlength="200" lang="bn" class="tl-input inv-area"></textarea>
                </x-tool.field>
                <x-tool.field for="inv-phone" label="যোগাযোগের ফোন" optional="(না দিলেও চলে)">
                    <input id="inv-phone" data-inv-field="phone" type="tel" maxlength="40" autocomplete="off" class="tl-input">
                </x-tool.field>
            </x-tool.section>

            <x-tool.section n="৪" title="মাপ আর কাগজ">
                <div class="tl-row2 tl-keep">
                    <x-tool.segmented name="inv-size" label="কার্ডের মাপ" :options="['card' => 'লম্বা', 'square' => 'চৌকো']" value="card" data-inv-size />
                    <x-tool.segmented name="inv-paper" label="ছাপার কাগজ" :options="['a5' => 'A5', 'a4' => 'A4']" value="a5" data-inv-paper />
                </div>
                <p class="tl-hint -mt-2">A5 হল কার্ডের সাধারণ মাপ (A4-এর অর্ধেক)। প্রিন্টারে A5 না থাকলে A4-এ ছেপে কেটে নিন।</p>
                <x-tool.privacy>যা লেখেন তা আমাদের কাছে আসে না: কার্ড আপনার ফোন বা কম্পিউটারেই তৈরি হয়, খসড়া থাকে শুধু এই ব্রাউজারে।</x-tool.privacy>
                <x-tool.more-actions>
                    <button type="button" class="inv-btn2" data-inv-print><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4v-7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v7h-2"/><path d="M7 14h10v7H7z"/></svg><span>কাগজে ছাপুন</span></button>
                    <button type="button" class="tl-textbtn" data-inv-save>ছবি নামান</button>
                </x-tool.more-actions>
                <button type="button" class="tl-textbtn mt-2" data-inv-reset>সব মুছে নতুন করে</button>
            </x-tool.section>
        </x-tool.bench>

        @include('tools.partials.guide')
        @include('tools.partials.faq')
    </article>
</x-layouts.app>
