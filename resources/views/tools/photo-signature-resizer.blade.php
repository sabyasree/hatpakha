{{-- D380 ছবি ও স্বাক্ষর রিসাইজ: the reader's photo is cropped, resized and squeezed under the portal's size limit in their
     own browser (resources/js/tools/resizer-page.js, arithmetic in resize.js, tested by tests/js/resizer.check.mjs).
     The photo is never sent anywhere and never kept. Sizes from real circulars only (see the note on the page). --}}
@php
    $chip = 'min-h-11 rounded-full border-2 border-navy px-4 font-bold aria-pressed:bg-navy aria-pressed:text-white';
    $btn = 'flex min-h-11 items-center justify-center rounded-full border-2 border-navy px-4 font-extrabold hover:bg-paper';
    $field = 'mt-1 w-full rounded-xl border-2 border-rule bg-paper p-3 text-lg focus:border-sky-deep focus:bg-white';
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" data-tool="resizer">
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['lead' => 'চাকরির অনলাইন আবেদনের ছবি ৩০০×৩০০ পিক্সেল (১০০ KB-র মধ্যে) আর স্বাক্ষর ৩০০×৮০ পিক্সেল (৬০ KB-র মধ্যে): ছবি দিন, ঠিক জায়গাটা বেছে নিন, নামিয়ে নিন।', 'leadEn' => 'Resize a photo and signature for job applications.'])

        <div class="mt-5 grid gap-5 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] sm:p-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
            <div class="flex min-w-0 flex-col gap-4">
                <div role="group" aria-labelledby="rs-kind" class="flex flex-wrap gap-2">
                    <span id="rs-kind" class="w-full text-sm font-extrabold text-ink2">কী বানাবেন</span>
                    <button type="button" data-rs-preset="photo" aria-pressed="true" class="{{ $chip }}">চাকরির ছবি ৩০০×৩০০ (১০০ KB)</button>
                    <button type="button" data-rs-preset="sign" aria-pressed="false" class="{{ $chip }}">স্বাক্ষর ৩০০×৮০ (৬০ KB)</button>
                    <button type="button" data-rs-preset="custom" aria-pressed="false" class="{{ $chip }}">নিজের মাপ</button>
                </div>
                <fieldset data-rs-custom hidden class="grid grid-cols-2 gap-3 rounded-2xl border-2 border-rule p-3">
                    <legend class="px-1 text-sm font-extrabold text-ink2">আপনার বিজ্ঞপ্তিতে যে মাপ চেয়েছে</legend>
                    <label class="text-sm font-extrabold text-ink2">চওড়া (পিক্সেল)
                        <input data-rs-w type="text" inputmode="numeric" maxlength="5" value="300" class="{{ $field }}"></label>
                    <label class="text-sm font-extrabold text-ink2">উচ্চতা (পিক্সেল)
                        <input data-rs-h type="text" inputmode="numeric" maxlength="5" value="300" class="{{ $field }}"></label>
                    <label class="text-sm font-extrabold text-ink2">সবচেয়ে বেশি (KB)
                        <input data-rs-max type="text" inputmode="decimal" maxlength="6" value="100" class="{{ $field }}"></label>
                    <label class="text-sm font-extrabold text-ink2">সবচেয়ে কম (KB) <span class="font-normal">(ঐচ্ছিক)</span>
                        <input data-rs-min type="text" inputmode="decimal" maxlength="6" class="{{ $field }}"></label>
                </fieldset>
                <div class="flex flex-wrap items-center gap-2">
                    <label class="flex min-h-11 cursor-pointer items-center rounded-full bg-red px-5 font-extrabold text-white focus-within:ring-4 focus-within:ring-sky-deep">
                        <input type="file" data-rs-file accept="image/*" class="sr-only"> <span data-rs-pick>ছবি বেছে নিন</span></label>
                    <label class="flex min-h-11 cursor-pointer items-center rounded-full bg-navy px-5 font-extrabold text-white focus-within:ring-4 focus-within:ring-sky-deep">
                        <input type="file" data-rs-file accept="image/*" capture="environment" class="sr-only"> ক্যামেরায় তুলুন</label>
                </div>
                <p class="text-sm text-ink2" data-rs-tip>পরিষ্কার আলোয়, সাদা বা হালকা রঙের দেওয়ালের সামনে তোলা ছবি সবচেয়ে ভালো হয়।</p>

                {{-- the crop: the photo moves under a fixed frame of the output's shape --}}
                <div data-rs-crop hidden class="flex flex-col gap-2">
                    <span class="text-sm font-extrabold text-ink2">কোন অংশটা থাকবে</span>
                    <canvas data-rs-view tabindex="0" role="img" aria-label="ছবির যে অংশ থাকবে" aria-describedby="rs-how"
                        class="block w-full cursor-grab touch-none rounded-xl border-2 border-navy bg-white"></canvas>
                    <p id="rs-how" class="text-sm text-ink2">আঙুল বা মাউস দিয়ে ছবিটা টেনে সরান। কি-বোর্ডে তীর-চিহ্ন দিয়ে সরান, + আর − দিয়ে কাছে-দূরে।</p>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" data-rs-zoom="out" class="{{ $btn }} min-w-11 text-2xl" aria-label="দূরে">−</button>
                        <button type="button" data-rs-zoom="in" class="{{ $btn }} min-w-11 text-2xl" aria-label="কাছে">+</button>
                        <button type="button" data-rs-zoom="fit" class="{{ $btn }}">পুরো ছবি</button>
                        <button type="button" data-rs-zoom="reset" class="{{ $btn }}">আবার শুরু থেকে</button>
                    </div>
                    <label data-rs-whiten-row class="flex min-h-11 items-center gap-3 text-base font-bold"><input type="checkbox" data-rs-whiten> সাদা কাগজ আরও সাদা করুন</label>
                </div>
            </div>

            <div class="flex min-w-0 flex-col items-center gap-3 lg:sticky lg:top-24 lg:self-start">
                <div data-rs-result hidden class="flex w-full flex-col items-center gap-3 rounded-2xl bg-paper p-4">
                    <span class="text-sm font-extrabold text-ink2">তৈরি ছবি</span>
                    <img data-rs-out alt="তৈরি ছবি" class="h-auto max-w-full border-2 border-rule bg-white" width="300" height="300">
                    <p class="text-center text-lg font-extrabold" data-rs-info></p>
                    <div class="flex flex-wrap justify-center gap-2">
                        <button type="button" data-rs-save class="flex min-h-11 items-center rounded-full bg-red px-5 font-extrabold text-white">নামিয়ে নিন</button>
                        <button type="button" data-rs-again class="{{ $btn }}">আরেকটা</button>
                    </div>
                </div>
                <p class="text-center text-sm text-ink2" data-rs-msg role="status">ছবি আপনার ফোন বা কম্পিউটারেই তৈরি হয়: আমাদের কাছে আসে না, কোথাও রাখা হয় না।</p>
            </div>
        </div>

        <aside class="mt-5 rounded-2xl border-2 border-rule bg-peach-light p-4">
            <h2 class="font-display text-xl font-extrabold">মাপগুলো কোথা থেকে</h2>
            <p class="mt-2 font-serif text-lg leading-relaxed">টেলিটকের মাধ্যমে নেওয়া সরকারি চাকরির আবেদনে সাধারণত ছবি ৩০০×৩০০ পিক্সেল আর স্বাক্ষর ৩০০×৮০ পিক্সেল চাওয়া হয়। যেমন প্রাথমিক শিক্ষা অধিদপ্তরের নির্দেশনায় আছে “ছবি সাইজ (300 x 300 Pixel) এবং স্বাক্ষর সাইজ (300 x 80 Pixel)”, আর খাদ্য অধিদপ্তরের বিজ্ঞপ্তির শর্ত ৯-খ-তে আছে “ছবির সাইজ সর্বোচ্চ 100KB ও স্বাক্ষরের সাইজ সর্বোচ্চ 60KB”
                (<a href="http://dgfood.teletalk.com.bd/docs/DGFOOD.pdf" rel="nofollow noopener" class="text-sky-night underline">বিজ্ঞপ্তি, PDF</a>)।</p>
            <p class="mt-2 font-serif text-lg leading-relaxed"><b>এক বিজ্ঞপ্তি থেকে আরেক বিজ্ঞপ্তিতে মাপ বদলায়।</b> আবেদনের আগে আপনার বিজ্ঞপ্তিটা পড়ে নিন; অন্য মাপ চাইলে “নিজের মাপ” বেছে সেটাই লিখুন।</p>
        </aside>

        @include('tools.partials.guide')
        @include('tools.partials.faq')
    </article>
</x-layouts.app>
