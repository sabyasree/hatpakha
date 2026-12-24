{{-- D474: the self-serve booking on /advertise/ (only while Razorpay's keys are set): the rate card, then three steps:
     place and days → the words with a preview drawn by the very partial readers will see → who you are, the rules, pay.
     Prices, lengths and the first free day come from App\Support\Sponsors; the server checks everything again and makes
     the order with its own price. Without JavaScript the steps show as one long form and the pay button says why it
     needs JavaScript (Razorpay Checkout does). --}}
@php
    request()->attributes->set('hp.pay', true);   // the security headers let Razorpay Checkout load on this page only
    $spN = fn ($v) => \App\Support\Bn::num((string) $v);
    $spPlaces = [];
    foreach (\App\Support\Sponsors::PLACES as $spKey => $spSpec) {
        $spFree = [];
        foreach (array_keys($spSpec['prices']) as $spDays) {
            $spFree[$spDays] = $spDays ? \App\Support\Sponsors::firstFree($spKey, $spDays)?->toDateString() : null;
        }
        $spPlaces[$spKey] = ['name' => $spSpec['name'], 'max' => $spSpec['max'], 'image' => $spSpec['image'], 'prices' => $spSpec['prices'], 'free' => $spFree,
            'taken' => $spKey === 'letter' ? [] : array_map(fn ($r) => \App\Support\Bn::date($r[0]).' থেকে '.\App\Support\Bn::date($r[1]), \App\Support\Sponsors::taken($spKey))];
    }
    $spAhead = \App\Support\Sponsors::lettersAhead();
    $spLetterFull = $spAhead >= \App\Support\Sponsors::LETTER_QUEUE;
    $spMin = \App\Support\Sponsors::today()->addDay()->toDateString();
    $spMax = \App\Support\Sponsors::today()->addDays(\App\Support\Sponsors::AHEAD_DAYS)->toDateString();
    $spInput = 'mt-1 block h-12 w-full rounded-xl border-2 border-navy bg-white px-4 text-lg focus:border-sky-deep';
    $spChip = 'flex min-h-14 cursor-pointer flex-col justify-center rounded-xl border-2 border-navy bg-white px-4 py-2 has-[:checked]:bg-navy has-[:checked]:text-white has-[:focus-visible]:outline has-[:focus-visible]:outline-[3px] has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-sky-deep';
@endphp
<section id="book" class="mt-8 scroll-mt-24" data-sponsor-book>
    <h2 class="font-display text-2xl font-extrabold">এখনই জায়গা নিন</h2>
    <p class="mt-2 text-lg">তিনটি জায়গা নিজেই নেওয়া যায়, কাউকে লিখতে হয় না। প্রতিটি জায়গায় এক সময়ে একজনই থাকেন, আর সবসময় "সৌজন্যে" লেখা থাকে। শুরুর দাম কম রাখা হয়েছে।</p>
    <p class="mt-2 text-ink2">টাকা দেওয়ার পরে আপনার লেখা আমাদের নিয়মের সঙ্গে মিলিয়ে দেখা হয়। ঠিক থাকলে নিজের দিনে বসে, আর ই-মেলে খবর যায়; না নেওয়া হলে পুরো টাকা ফেরত।</p>
    <ul class="mt-4 grid gap-3 sm:grid-cols-3" data-rate-card>
        @foreach ($spPlaces as $spKey => $spPlace)
            <li class="rounded-2xl border-2 border-navy bg-white p-4">
                <h3 class="font-display text-xl font-extrabold">{{ $spPlace['name'] }}</h3>
                <p class="mt-1 text-ink2">{{ \App\Support\Sponsors::PLACES[$spKey]['what'] }}</p>
                <ul class="mt-2 space-y-0.5 font-bold">
                    @foreach ($spPlace['prices'] as $spDays => $spRupees)
                        <li>{{ $spDays ? $spN($spDays).' দিন' : 'একটি চিঠি' }}: ₹{{ $spN($spRupees) }}</li>
                    @endforeach
                </ul>
                <p class="mt-2 text-sm text-ink2">
                    @if ($spKey === 'letter')
                        {{ $spLetterFull ? 'সামনের চিঠিগুলো এখন ভরা।' : ($spAhead ? 'আপনার আগে '.$spN($spAhead).'টি চিঠির জায়গা নেওয়া আছে।' : 'পরের চিঠিতেই জায়গা আছে।') }}
                    @else
                        {{ ($spFirst = $spPlace['free'][7] ?? null) ? 'প্রথম ফাঁকা দিন: '.\App\Support\Bn::date(\Illuminate\Support\Carbon::parse($spFirst)) : 'সামনের তিন মাস ভরা।' }}
                    @endif
                </p>
            </li>
        @endforeach
    </ul>

    <div class="mt-6 rounded-3xl border-2 border-navy bg-white p-5 shadow-[4px_4px_0_#13212C] sm:p-7">
        <form method="post" action="{{ \App\Support\Url::to('/sponsor/book') }}" enctype="multipart/form-data" class="relative" data-pay data-pay-lang="bn" data-sp-form novalidate>
            <input type="hidden" name="_token" value="" autocomplete="off">
            <div aria-hidden="true" class="absolute -left-[9999px] h-px w-px overflow-hidden"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
            <script type="application/json" data-sp-data>@json(['places' => $spPlaces, 'min' => $spMin, 'max' => $spMax], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP)</script>
            <ol class="mb-4 flex gap-2 text-sm font-bold" data-sp-steps aria-label="ধাপ" hidden>
                @foreach (['জায়গা ও দিন', 'লেখা ও নমুনা', 'আপনি ও টাকা'] as $spI => $spStep)
                    <li data-sp-step-mark="{{ $spI + 1 }}" class="flex-1 rounded-full border-2 border-navy px-2 py-1.5 text-center aria-[current=step]:bg-navy aria-[current=step]:text-white">{{ $spN($spI + 1) }}. {{ $spStep }}</li>
                @endforeach
            </ol>

            <fieldset data-sp-step="1" class="min-w-0">
                <legend class="font-display text-xl font-extrabold">১. কোন জায়গা, কত দিন</legend>
                <div class="mt-3 grid gap-2">
                    @foreach ($spPlaces as $spKey => $spPlace)
                        <label class="{{ $spChip }}">
                            <input type="radio" name="placement" value="{{ $spKey }}" class="sr-only" @checked($loop->first) @disabled($spKey === 'letter' && $spLetterFull)>
                            <span class="font-bold">{{ $spPlace['name'] }}</span>
                            <span class="text-sm">{{ collect($spPlace['prices'])->map(fn ($r, $d) => ($d ? $spN($d).' দিন' : 'একটি চিঠি').' ₹'.$spN($r))->implode(' · ') }}</span>
                        </label>
                    @endforeach
                </div>
                <div data-sp-dated class="mt-4">
                    <p class="font-bold" id="sp-days-label">কত দিন</p>
                    <div class="mt-2 grid grid-cols-2 gap-2" role="radiogroup" aria-labelledby="sp-days-label">
                        @foreach ([7, 30] as $spDays)
                            <label class="{{ $spChip }} items-center text-center">
                                <input type="radio" name="days" value="{{ $spDays }}" class="sr-only" @checked($loop->first)>
                                <span class="font-bold">{{ $spN($spDays) }} দিন</span>
                                <span class="text-sm" data-sp-price="{{ $spDays }}"></span>
                            </label>
                        @endforeach
                    </div>
                    <label class="mt-4 block font-bold" for="sp-start">শুরুর দিন <span class="block text-sm font-medium text-ink2" data-sp-first></span></label>
                    <input id="sp-start" name="starts_on" type="date" min="{{ $spMin }}" max="{{ $spMax }}" value="{{ $spPlaces['line']['free'][7] ?? $spMin }}" class="{{ $spInput }}">
                    <p class="mt-1 text-sm text-ink2" data-sp-taken></p>
                </div>
                <p data-sp-undated hidden class="mt-4 rounded-xl bg-peach-light p-3">পরের যে সাপ্তাহিক চিঠিতে এখনও কারও নাম নেই, তাতে আপনার লাইন যাবে। চিঠি যে দিন যাবে, আপনাকে ই-মেলে জানাব।</p>
            </fieldset>

            <fieldset data-sp-step="2" class="mt-8 min-w-0">
                <legend class="font-display text-xl font-extrabold">২. আপনার লেখা</legend>
                <label class="mt-3 block font-bold" for="sp-sponsor">যে নামে দেখাবে <span class="font-medium text-ink2">(আপনার বা প্রতিষ্ঠানের নাম)</span></label>
                <input id="sp-sponsor" name="sponsor" type="text" required maxlength="{{ \App\Support\Sponsors::SPONSOR_MAX }}" class="{{ $spInput }}">
                <label class="mt-4 block font-bold" for="sp-text"><span data-sp-text-label>এক বাক্য</span> <span class="font-medium text-ink2">(<span data-sp-left></span>)</span></label>
                <input id="sp-text" name="text" type="text" required maxlength="90" class="{{ $spInput }}">
                <label class="mt-4 block font-bold" for="sp-url">লিংক <span class="font-medium text-ink2">(https:// দিয়ে শুরু)</span></label>
                <input id="sp-url" name="url" type="url" required maxlength="300" inputmode="url" autocapitalize="off" spellcheck="false" placeholder="https://" class="{{ $spInput }}">
                <div data-sp-image-field hidden>
                    <label class="mt-4 block font-bold" for="sp-image">ছবি <span class="block text-sm font-medium text-ink2">JPG, PNG বা WebP, অন্তত ৬০০ পিক্সেল চওড়া। আড়াআড়ি ১৬:৯ মাপে কেটে বসানো হয়। ছবি একজন মানুষ দেখে নেন, তারপর চালু হয়।</span></label>
                    <input id="sp-image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="mt-1 block min-h-12 w-full rounded-xl border-2 border-navy bg-white p-2 file:me-3 file:min-h-9 file:rounded-full file:border-0 file:bg-peach-light file:px-4 file:font-bold">
                </div>
                <p class="mt-5 font-bold">পাঠক ঠিক এভাবে দেখবেন</p>
                <div class="mt-2 rounded-2xl bg-peach-light p-3" data-sp-preview aria-live="polite">
                    <div data-sp-preview-for="line">@include('partials.sponsor-slot', ['spPlace' => 'line', 'spPreview' => true, 'spClass' => ''])</div>
                    <div data-sp-preview-for="home" hidden>@include('partials.sponsor-slot', ['spPlace' => 'home', 'spPreview' => true, 'spClass' => ''])</div>
                </div>
            </fieldset>

            <fieldset data-sp-step="3" class="mt-8 min-w-0">
                <legend class="font-display text-xl font-extrabold">৩. আপনি কে, আর নিয়ম</legend>
                <label class="mt-3 block font-bold" for="sp-contact">আপনার নাম</label>
                <input id="sp-contact" name="contact_name" type="text" required maxlength="80" autocomplete="name" class="{{ $spInput }}">
                <label class="mt-4 block font-bold" for="sp-email">ই-মেল <span class="block text-sm font-medium text-ink2">রসিদ আর চালু হওয়ার খবর এখানে যাবে।</span></label>
                <input id="sp-email" name="email" type="email" required maxlength="190" autocomplete="email" autocapitalize="off" spellcheck="false" class="{{ $spInput }}">
                <label class="mt-4 block font-bold" for="sp-phone">ফোন নম্বর <span class="block text-sm font-medium text-ink2">দরকার পড়লে তবেই ফোন করব; কাউকে দেওয়া হয় না।</span></label>
                <input id="sp-phone" name="phone" type="tel" required maxlength="18" autocomplete="tel" inputmode="tel" class="{{ $spInput }}">
                <div class="mt-5 rounded-2xl border-2 border-rule p-4">
                    <p class="font-bold">যা নেওয়া হয় না</p>
                    <ul class="mt-2 list-disc space-y-0.5 ps-6">
                        @foreach (\App\Support\Sponsors::RULES as $spRule)<li>{{ $spRule }}</li>@endforeach
                    </ul>
                    <label class="mt-3 flex min-h-11 cursor-pointer items-center gap-3 font-bold"><input type="checkbox" name="rules" value="1" required><span>আমার লেখা, লিংক আর ছবি এই নিয়ম মেনে চলে</span></label>
                </div>
                <p class="mt-4 rounded-xl bg-peach-light p-3 text-lg font-bold" data-sp-total aria-live="polite"></p>
                <x-turnstile action="newsletter" class="mt-2" :lazy="true" appearance="interaction-only" />
                <button data-pay-button class="mt-4 flex min-h-12 w-full items-center justify-center rounded-full bg-red px-6 text-lg font-bold text-white shadow-[3px_3px_0_#13212C] disabled:opacity-60">টাকা দিয়ে জায়গা নিন</button>
                <p class="mt-2 text-sm text-ink2">টাকা নেয় Razorpay: ভারতের UPI, কার্ড বা নেট ব্যাংকিং। টাকা দেওয়ার পরে লেখাটি নিয়মের সঙ্গে মিলিয়ে দেখা হয়; ঠিক থাকলে নিজের দিনে নিজে থেকেই বসে। জায়গা না দেওয়া হলে পুরো টাকা ফেরত। <a href="{{ \App\Support\Url::to('/refund-policy') }}" class="font-bold text-sky-night underline underline-offset-4">টাকা ফেরতের নিয়ম</a></p>
                <noscript><p class="mt-2 font-bold text-red-dark">টাকা দেওয়ার জানলার জন্য জাভাস্ক্রিপ্ট চালু থাকতে হবে। না থাকলে নিচের ফর্মে লিখুন।</p></noscript>
            </fieldset>

            <p data-pay-status role="status" aria-live="polite" class="mt-3 min-h-6 font-bold text-sky-night"></p>
            <div class="mt-2 flex gap-3" data-sp-nav hidden>
                <button type="button" data-sp-back class="flex min-h-12 flex-1 items-center justify-center rounded-full border-2 border-navy bg-white px-5 font-bold">← আগের ধাপ</button>
                <button type="button" data-sp-next class="flex min-h-12 flex-1 items-center justify-center rounded-full bg-navy px-5 font-bold text-white">পরের ধাপ →</button>
            </div>
        </form>
        <p data-pay-done hidden tabindex="-1" role="status" class="rounded-xl bg-peach-light p-4 text-lg font-bold"></p>
    </div>
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        (() => {
            const form = document.querySelector('[data-sp-form]');
            if (!form) return;
            const data = JSON.parse(form.querySelector('[data-sp-data]').textContent);
            const bn = (v) => String(v).replace(/[0-9]/g, (d) => '০১২৩৪৫৬৭৮৯'[d]);
            const $ = (s) => form.querySelector(s);
            const steps = [...form.querySelectorAll('[data-sp-step]')];
            let step = 1;
            const place = () => form.elements.placement.value || 'line';
            const days = () => (place() === 'letter' ? 0 : Number(form.elements.days.value || 7));
            const price = () => data.places[place()].prices[days()];
            const show = () => {
                const said = form.querySelector('[data-pay-status]'); if (said && form.getAttribute('aria-busy') !== 'true' && Number(said.dataset.spAt || step) !== step) said.textContent = '';
                if (said) said.dataset.spAt = step;
                steps.forEach((f) => { f.hidden = Number(f.dataset.spStep) !== step; f.classList.remove('mt-8'); });
                form.querySelectorAll('[data-sp-step-mark]').forEach((m) => { if (Number(m.dataset.spStepMark) === step) m.setAttribute('aria-current', 'step'); else m.removeAttribute('aria-current'); });
                $('[data-sp-back]').hidden = step === 1;
                $('[data-sp-next]').hidden = step === 3;
            };
            const words = () => {
                const p = data.places[place()];
                const text = $('#sp-text').value.slice(0, p.max);
                $('[data-sp-left]').textContent = 'আর ' + bn(p.max - text.length) + ' অক্ষর';
                let host = 'example.com';
                try { host = new URL($('#sp-url').value).hostname.replace(/^www\./, '') || host; } catch (e) {}
                form.querySelectorAll('[data-sp-preview] [data-sp-name]').forEach((el) => { el.textContent = $('#sp-sponsor').value.trim() || 'আপনার নাম'; });
                form.querySelectorAll('[data-sp-preview] [data-sp-text]').forEach((el) => { el.textContent = text.trim() || (p.image ? 'আপনার শিরোনাম এখানে' : 'আপনার এক বাক্য এখানে দেখা যাবে।'); });
                form.querySelectorAll('[data-sp-preview] [data-sp-host]').forEach((el) => { el.textContent = host; });
            };
            const paint = () => {
                const p = data.places[place()];
                const dated = place() !== 'letter';
                $('[data-sp-dated]').hidden = !dated;
                $('[data-sp-undated]').hidden = dated;
                form.elements.starts_on.disabled = !dated;
                form.querySelectorAll('[data-sp-price]').forEach((el) => { const r = p.prices[el.dataset.spPrice]; el.textContent = r ? '₹' + bn(r) : ''; });
                const first = dated ? p.free[days()] : null;
                $('[data-sp-first]').textContent = dated ? (first ? 'প্রথম ফাঁকা দিন বসানো আছে; পরের যে কোনো ফাঁকা দিনও নিতে পারেন।' : 'সামনের তিন মাসে এত দিনের ফাঁকা জায়গা নেই।') : '';
                $('[data-sp-taken]').textContent = dated && p.taken.length ? 'আগে থেকে নেওয়া: ' + p.taken.join('; ') + '।' : '';
                $('#sp-text').maxLength = p.max;
                $('[data-sp-text-label]').textContent = p.image ? 'শিরোনাম' : 'এক বাক্য';
                $('[data-sp-image-field]').hidden = !p.image;
                $('#sp-image').required = !!p.image;
                $('#sp-image').disabled = !p.image;
                form.querySelectorAll('[data-sp-preview-for]').forEach((el) => { el.hidden = el.dataset.spPreviewFor !== (p.image ? 'home' : 'line'); });
                $('[data-sp-total]').textContent = p.name + (dated ? ', ' + bn(days()) + ' দিন' : '') + ': মোট ₹' + bn(price());
                words();
            };
            let startTouched = false;
            form.elements.starts_on.addEventListener('change', () => { startTouched = true; });
            form.addEventListener('change', (e) => {
                if (e.target.name === 'placement' || e.target.name === 'days') {
                    const first = place() !== 'letter' ? data.places[place()].free[days()] : null;
                    if (first && (!startTouched || e.target.name === 'placement')) { form.elements.starts_on.value = first; startTouched = false; }
                }
                if (e.target.name === 'image') {
                    const file = e.target.files[0];
                    const img = form.querySelector('[data-sp-image]');
                    if (file && img) { const r = new FileReader(); r.onload = () => { img.src = r.result; img.hidden = false; }; r.readAsDataURL(file); }
                }
                paint();
            });
            form.addEventListener('input', words);
            const valid = () => [...steps[step - 1].querySelectorAll('input')].every((i) => i.disabled || i.closest('[hidden]') || i.reportValidity());
            $('[data-sp-next]').addEventListener('click', () => { if (valid() && step < 3) { step++; show(); form.scrollIntoView({ block: 'start', behavior: 'smooth' }); } });
            $('[data-sp-back]').addEventListener('click', () => { if (step > 1) { step--; show(); } });
            // the server said which field is wrong: open its step
            form.addEventListener('pay:refused', (e) => {
                const field = e.detail && e.detail.field ? form.elements[e.detail.field] : null;
                const el = field && !field.tagName && field.length ? field[0] : field;
                const at = el && el.closest ? el.closest('[data-sp-step]') : null;
                if (at) { step = Number(at.dataset.spStep); const said = form.querySelector('[data-pay-status]'); if (said) said.dataset.spAt = step; show(); el.focus(); }
            });
            // Enter in an earlier step moves on; the form is sent whole from the last step
            form.addEventListener('submit', (e) => { if (step < 3) { e.preventDefault(); e.stopImmediatePropagation(); $('[data-sp-next]').click(); } }, true);
            $('[data-sp-steps]').hidden = false;
            $('[data-sp-nav]').hidden = false;
            paint();
            show();
        })();
    </script>
    @include('partials.pay-checkout')
</section>
