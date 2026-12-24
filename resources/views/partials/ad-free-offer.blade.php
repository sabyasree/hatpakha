{{-- D477: "বিজ্ঞাপন ছাড়া হাতপাখা" on the support page (#adfree). Reading stays free with ads; this takes the ads away
     for the signed-in account: a month at a time, or a year in one payment. Prices and the year's saving are counted
     from App\Support\AdFree::PRICES (no saving line when the year is not cheaper). A guest sees the same prices and is
     sent to sign in first (the page of a guest is the same for every guest). Only while Razorpay's keys are set. --}}
@php
    $afUser = auth()->user();
    $afOn = \App\Support\AdFree::free($afUser);
    $afSub = $afUser ? \App\Support\AdFree::subscription($afUser) : null;
    $afSave = \App\Support\AdFree::saving();
    $afN = fn ($v) => \App\Support\Bn::num((string) $v);
    $afMonthly = \App\Support\AdFree::monthly();
    $afPill = 'flex min-h-14 cursor-pointer flex-col justify-center rounded-2xl border-2 border-navy bg-white px-4 py-2 has-[:checked]:bg-navy has-[:checked]:text-white has-[:focus-visible]:outline has-[:focus-visible]:outline-[3px] has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-sky-deep';
@endphp
@if (\App\Support\AdFree::available() || $afOn)
    <div id="adfree" class="mt-6 scroll-mt-24 rounded-2xl border-2 border-navy bg-white p-5 shadow-[4px_4px_0_#13212C]" data-ad-free-offer>
        <h2 class="font-display text-2xl font-extrabold">বিজ্ঞাপন ছাড়া হাতপাখা</h2>
        <p class="mt-1 text-ink2">হাতপাখা পড়া সবার জন্য বিনামূল্যে, বিজ্ঞাপন সহ। চাইলে অল্প টাকায় বিজ্ঞাপন সরিয়ে পড়তে পারেন: নিজের অ্যাকাউন্টে ঢুকে থাকলে কোনো পাতায় কোনো বিজ্ঞাপন দেখাবে না।</p>
        @if ($afOn)
            <p role="status" class="mt-4 rounded-xl bg-peach-light p-4 text-lg font-bold" data-ad-free-status>আপনার অ্যাকাউন্টে {{ \App\Support\Bn::date($afUser->ad_free_until) }} পর্যন্ত বিজ্ঞাপন দেখাবে না।</p>
            @if ($afSub)
                <p class="mt-3 text-ink2">প্রতি মাসে {{ $afN(\App\Support\Payments::rupees($afSub->amount_paise)) }} কাটছে; প্রতিবার মেয়াদ এক মাস করে বাড়ে। <a href="{{ \App\Support\Supporters::stopUrl($afSub) }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline underline-offset-4">মাসিক টাকা কাটা বন্ধ করুন</a></p>
            @endif
        @endif
        @if (\App\Support\AdFree::available() && ! ($afOn && $afSub))
            @if ($afUser)
                <form method="post" action="{{ \App\Support\Url::to('/pay/adfree') }}" class="mt-4" data-pay data-pay-lang="bn">
                    <input type="hidden" name="_token" value="" autocomplete="off">
            @else
                <div class="mt-4">
            @endif
                    <fieldset class="min-w-0">
                        <legend class="font-bold">{{ $afOn ? 'মেয়াদ বাড়ান' : 'কীভাবে নেবেন' }}</legend>
                        <div class="mt-2 grid gap-2 sm:grid-cols-2">
                            @if ($afMonthly)
                                <label class="{{ $afPill }}">
                                    <input type="radio" name="plan" value="month" class="sr-only" checked @disabled(! $afUser) required>
                                    <span class="font-display text-xl font-extrabold">মাসে ₹{{ $afN(\App\Support\AdFree::PRICES['month']) }}</span>
                                    <span class="text-sm">প্রতি মাসে নিজে থেকে কাটে; যে দিন খুশি বন্ধ</span>
                                </label>
                            @endif
                            <label class="{{ $afPill }}">
                                <input type="radio" name="plan" value="year" class="sr-only" @checked(! $afMonthly) @disabled(! $afUser) required>
                                <span class="font-display text-xl font-extrabold">এক বছর
                                    @if ($afSave)
                                        <s aria-hidden="true" class="font-sans text-base font-semibold opacity-80">₹{{ $afN($afSave['full']) }}</s>
                                        <span class="sr-only">আগে ₹{{ $afN($afSave['full']) }}, এখন</span>
                                    @endif
                                    ₹{{ $afN(\App\Support\AdFree::PRICES['year']) }}</span>
                                <span class="text-sm">একবারের টাকা; নিজে থেকে আর কিছু কাটে না</span>
                                @if ($afSave)
                                    <span class="text-sm font-bold" data-ad-free-saving>বছরে ₹{{ $afN($afSave['full']) }}-এর বদলে ₹{{ $afN($afSave['year']) }} · ₹{{ $afN($afSave['save']) }} সাশ্রয় ({{ $afN($afSave['percent']) }}%)</span>
                                @endif
                            </label>
                        </div>
                    </fieldset>
            @if ($afUser)
                    <p class="mt-3 text-sm text-ink2">অ্যাকাউন্ট: <strong class="text-navy">{{ $afUser->email }}</strong>। রসিদ এই ঠিকানায় যাবে।</p>
                    <div aria-hidden="true" class="absolute -left-[9999px] h-px w-px overflow-hidden"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                    <x-turnstile action="newsletter" class="mt-2" :lazy="true" appearance="interaction-only" />
                    <button data-pay-button class="mt-3 flex min-h-12 w-full items-center justify-center rounded-full bg-red px-6 text-lg font-bold text-white shadow-[3px_3px_0_#13212C] disabled:opacity-60">বিজ্ঞাপন ছাড়া পড়ুন</button>
                    <p data-pay-status role="status" aria-live="polite" class="mt-2 min-h-6 text-center font-bold text-sky-night"></p>
                    <noscript><p class="mt-2 font-bold text-red-dark">টাকা দেওয়ার জানলার জন্য জাভাস্ক্রিপ্ট চালু থাকতে হবে।</p></noscript>
                </form>
                <p data-pay-done hidden tabindex="-1" role="status" class="mt-4 rounded-xl bg-peach-light p-4 text-lg font-bold"></p>
            @else
                    <p class="mt-3 text-ink2">বিজ্ঞাপন ছাড়া পড়া একটি অ্যাকাউন্টের সঙ্গে থাকে, তাই আগে ঢুকতে হবে। ঢোকার পরে এই পাতাতেই ফিরে আসবেন।</p>
                    <a href="{{ \App\Support\Url::to('/login') }}?next={{ rawurlencode('/pashe-thakun#adfree') }}" rel="nofollow" class="mt-3 flex min-h-12 w-full items-center justify-center rounded-full bg-red px-6 text-lg font-bold text-white shadow-[3px_3px_0_#13212C]">ঢুকে বিজ্ঞাপন ছাড়া পড়ুন</a>
                </div>
            @endif
        @endif
        <ul class="mt-4 list-disc space-y-1 ps-6 text-sm text-ink2">
            <li>পাতার বিজ্ঞাপন, নিজে থেকে আসা বিজ্ঞাপন আর "সৌজন্যে" জায়গা, কোনোটাই দেখাবে না। লেখা সবার জন্য যা, আপনার জন্যও তা-ই।</li>
            <li>যে ফোন বা কম্পিউটারে অ্যাকাউন্টে ঢুকে আছেন, সেখানেই বিজ্ঞাপন সরে; না ঢুকলে বিজ্ঞাপন দেখা যাবে।</li>
            <li>টাকা নেয় Razorpay: ভারতের UPI, কার্ড বা নেট ব্যাংকিং। <a href="{{ \App\Support\Url::to('/refund-policy') }}" class="font-bold text-sky-night underline underline-offset-4">টাকা ফেরতের নিয়ম</a></li>
        </ul>
    </div>
@endif
