{{-- D380 নিমন্ত্রণপত্র: the card is drawn on a canvas in the reader's browser (resources/js/tools/invitation-page.js; wording
     and text arithmetic in invitation.js, tested by tests/js/invitation.check.mjs). Nothing is sent; the draft stays in
     this browser. Designs use the logo palette only; no "made with" mark (owner's decision). --}}
@php
    $chip = 'min-h-11 rounded-full border-2 border-navy px-4 font-bold aria-pressed:bg-navy aria-pressed:text-white';
    $btn = 'flex min-h-11 items-center justify-center rounded-full border-2 border-navy px-4 font-extrabold hover:bg-paper';
    $field = 'mt-1 w-full rounded-xl border-2 border-rule bg-paper p-3 text-lg focus:border-sky-deep focus:bg-white';
    $occasions = ['biye' => 'বিয়ে', 'bouvat' => 'বৌভাত', 'annaprashan' => 'অন্নপ্রাশন', 'jonmodin' => 'জন্মদিন', 'pujo' => 'পুজো', 'grihoprobesh' => 'গৃহপ্রবেশ', 'akika' => 'আকিকা', 'onno' => 'অন্য অনুষ্ঠান'];
    $designs = ['kagoj' => ['কাগজে লাল', '#FFFBF4', '#CB1B32'], 'lal' => ['লাল', '#CB1B32', '#FBEBD8'], 'raat' => ['রাতের নীল', '#13212C', '#EFC08D'], 'akash' => ['আকাশি', '#DDF1FA', '#1A86C2']];
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" data-tool="invitation">
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['lead' => 'বিয়ে, বৌভাত, অন্নপ্রাশন, জন্মদিন, পুজো, গৃহপ্রবেশ বা আকিকার নিমন্ত্রণপত্র বাংলায়: অনুষ্ঠান বেছে নাম, দিন আর ঠিকানা লিখুন, তারপর WhatsApp-এ পাঠান বা ছাপুন।', 'leadEn' => 'Bengali invitation card maker.'])

        <div class="mt-5 grid gap-5 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] sm:p-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
            {{-- on a phone the card comes right after the first fields, so typing visibly works; on a computer it stays in view --}}
            <div class="flex min-w-0 flex-col gap-4 lg:col-start-1 lg:row-start-1">
                <div role="group" aria-labelledby="inv-occ" class="flex flex-wrap gap-2">
                    <span id="inv-occ" class="w-full text-sm font-extrabold text-ink2">কোন অনুষ্ঠান</span>
                    @foreach ($occasions as $k => $label)
                        <button type="button" data-inv-occasion="{{ $k }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" class="{{ $chip }}">{{ $label }}</button>
                    @endforeach
                </div>
                <div>
                    <label for="inv-names" class="text-sm font-extrabold text-ink2" data-inv-names-label>পাত্র ও পাত্রীর নাম</label>
                    <input id="inv-names" data-inv-field="names" type="text" maxlength="120" lang="bn" autocomplete="off" class="{{ $field }} font-serif">
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="inv-date" class="text-sm font-extrabold text-ink2">তারিখ</label>
                        <input id="inv-date" data-inv-field="date" type="date" class="{{ $field }} min-h-[3.25rem]">
                    </div>
                    <div>
                        <label for="inv-time" class="text-sm font-extrabold text-ink2">সময়</label>
                        <input id="inv-time" data-inv-field="time" type="text" maxlength="80" lang="bn" placeholder="যেমন: সন্ধ্যা ৭টা" class="{{ $field }}">
                    </div>
                </div>
            </div>

            <div class="row-start-2 flex min-w-0 flex-col items-center gap-3 lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:sticky lg:top-24 lg:self-start">
                <canvas data-inv-canvas width="1080" height="1528" role="img" aria-label="আপনার নিমন্ত্রণপত্র" class="h-auto max-h-[75vh] w-auto max-w-full rounded-xl border-2 border-rule shadow-[3px_3px_0_#E8DCCB]"></canvas>
                <div class="flex flex-wrap justify-center gap-2">
                    <button type="button" data-inv-share class="flex min-h-11 items-center rounded-full bg-red px-5 font-extrabold text-white">শেয়ার করুন</button>
                    <button type="button" data-inv-save class="{{ $btn }}">ছবি নামান</button>
                    <button type="button" data-inv-print class="{{ $btn }}">ছাপুন</button>
                </div>
                <p class="text-center text-sm text-ink2" data-inv-msg role="status">যা লেখেন তা আমাদের কাছে আসে না: কার্ড আপনার ফোন বা কম্পিউটারেই তৈরি হয়, খসড়া থাকে শুধু এই ব্রাউজারে।</p>
            </div>

            <div class="flex min-w-0 flex-col gap-4 lg:col-start-1 lg:row-start-2">
                <div>
                    <label for="inv-heading" class="text-sm font-extrabold text-ink2">শিরোনাম</label>
                    <input id="inv-heading" data-inv-field="heading" type="text" maxlength="60" lang="bn" class="{{ $field }} font-hand text-2xl">
                </div>
                <div>
                    <label for="inv-text" class="text-sm font-extrabold text-ink2">আমন্ত্রণের কথা <span class="font-normal">(বদলে নিজের মতো লিখতে পারেন)</span></label>
                    <textarea id="inv-text" data-inv-field="text" rows="4" maxlength="400" lang="bn" class="{{ $field }} resize-y font-serif leading-relaxed"></textarea>
                </div>
                <div>
                    <label for="inv-venue" class="text-sm font-extrabold text-ink2">স্থান</label>
                    <textarea id="inv-venue" data-inv-field="venue" rows="2" maxlength="200" lang="bn" placeholder="অনুষ্ঠানবাড়ির নাম ও ঠিকানা" class="{{ $field }} resize-y"></textarea>
                </div>
                <div>
                    <label for="inv-from" class="text-sm font-extrabold text-ink2">নিবেদক <span class="font-normal">(যাঁরা নিমন্ত্রণ করছেন)</span></label>
                    <textarea id="inv-from" data-inv-field="from" rows="2" maxlength="200" lang="bn" class="{{ $field }} resize-y"></textarea>
                </div>
                <div>
                    <label for="inv-phone" class="text-sm font-extrabold text-ink2">যোগাযোগের ফোন <span class="font-normal">(ঐচ্ছিক)</span></label>
                    <input id="inv-phone" data-inv-field="phone" type="tel" maxlength="40" autocomplete="off" class="{{ $field }}">
                </div>
                <div role="group" aria-labelledby="inv-design" class="flex flex-wrap gap-2">
                    <span id="inv-design" class="w-full text-sm font-extrabold text-ink2">নকশা</span>
                    @foreach ($designs as $k => [$label, $bg, $fg])
                        <button type="button" data-inv-design="{{ $k }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                            class="flex min-h-11 items-center gap-2 rounded-full border-2 border-navy px-3 font-bold aria-pressed:ring-4 aria-pressed:ring-sky-deep">
                            <span aria-hidden="true" class="h-6 w-6 rounded-full border-4" style="background: {{ $bg }}; border-color: {{ $fg }}"></span>{{ $label }}</button>
                    @endforeach
                </div>
                <div role="group" aria-labelledby="inv-size" class="flex flex-wrap gap-2">
                    <span id="inv-size" class="w-full text-sm font-extrabold text-ink2">মাপ</span>
                    <button type="button" data-inv-size="card" aria-pressed="true" class="{{ $chip }}">কার্ড (লম্বা)</button>
                    <button type="button" data-inv-size="square" aria-pressed="false" class="{{ $chip }}">চৌকো</button>
                </div>
                <div role="group" aria-labelledby="inv-paper" class="flex flex-wrap gap-2">
                    <span id="inv-paper" class="w-full text-sm font-extrabold text-ink2">ছাপার কাগজ</span>
                    <button type="button" data-inv-paper="a5" aria-pressed="true" class="{{ $chip }}">A5 (কার্ডের মাপ)</button>
                    <button type="button" data-inv-paper="a4" aria-pressed="false" class="{{ $chip }}">A4</button>
                </div>
                <button type="button" data-inv-reset class="{{ $btn }} self-start">সব মুছে নতুন করে</button>
            </div>
        </div>

        @include('tools.partials.guide')
        @include('tools.partials.faq')
    </article>
</x-layouts.app>
