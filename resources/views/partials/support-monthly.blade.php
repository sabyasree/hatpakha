{{-- D476: "প্রতি মাসে পাশে থাকুন" on the support page, under the one-time UPI block (D237), which stays as it is.
     Shown only while Razorpay's keys are set and Razorpay has not refused subscriptions. It unlocks nothing. Prices come
     from App\Support\Supporters::TIERS. The thank-you list shows only names whose owners ticked the box, and is not
     shown while it is empty. D477: five amounts as a wrapping row of pills; from ₹29 the account also reads without ads.
     Under it, the ad-free offer (partials/ad-free-offer). --}}
@if (\App\Support\Supporters::available())
    <div id="monthly" class="mt-6 scroll-mt-24 rounded-2xl border-2 border-navy bg-white p-5 shadow-[4px_4px_0_#13212C]" data-support-monthly>
        <h2 class="font-display text-2xl font-extrabold">প্রতি মাসে পাশে থাকুন</h2>
        <p class="mt-1 text-ink2">উপরের UPI একবার পাঠানোর জন্য। চাইলে প্রতি মাসে অল্প করে দিতে পারেন: টাকা নিজে থেকে কাটে, আর যে দিন খুশি বন্ধ করা যায়।</p>
        <form method="post" action="{{ \App\Support\Url::to('/pay/supporter') }}" class="relative mt-4" data-pay data-pay-lang="bn">
            <input type="hidden" name="_token" value="" autocomplete="off">
            <div aria-hidden="true" class="absolute -left-[9999px] h-px w-px overflow-hidden"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
            <fieldset class="min-w-0">
                <legend class="font-bold">মাসে কত দেবেন</legend>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach (\App\Support\Supporters::TIERS as $tier => $rupees)
                        <label class="flex min-h-12 min-w-[4.75rem] flex-1 cursor-pointer items-center justify-center rounded-full border-2 border-navy bg-white px-4 text-center has-[:checked]:bg-navy has-[:checked]:text-white has-[:focus-visible]:outline has-[:focus-visible]:outline-[3px] has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-sky-deep">
                            <input type="radio" name="tier" value="{{ $tier }}" class="sr-only" @checked($tier === \App\Support\Supporters::PRESELECTED) required>
                            <span class="font-display text-xl font-extrabold">₹{{ \App\Support\Bn::num($rupees) }}</span>
                        </label>
                    @endforeach
                </div>
                <p class="mt-2 text-sm text-ink2">মাসে ₹{{ \App\Support\Bn::num(\App\Support\AdFree::SUPPORT_MIN) }} বা তার বেশি দিলে, ধন্যবাদ হিসেবে, যতদিন সাহায্য চলছে এই ই-মেলের অ্যাকাউন্টে ঢুকে পড়লে বিজ্ঞাপন দেখাবে না।</p>
            </fieldset>
            <label class="mt-4 block font-bold" for="sm-email">আপনার ই-মেল <span class="block text-sm font-medium text-ink2">রসিদ আর বন্ধ করার লিংক এখানে যাবে।</span></label>
            <input id="sm-email" name="email" type="email" required maxlength="190" autocomplete="email" autocapitalize="off" spellcheck="false" placeholder="name@example.com"
                class="mt-1 block h-12 w-full rounded-xl border-2 border-navy bg-white px-4 text-lg focus:border-sky-deep">
            <label class="mt-4 block font-bold" for="sm-name">আপনার নাম <span class="font-medium text-ink2">(না দিলেও চলে)</span></label>
            <input id="sm-name" name="name" type="text" maxlength="40" autocomplete="name" class="mt-1 block h-12 w-full rounded-xl border-2 border-navy bg-white px-4 text-lg focus:border-sky-deep">
            <label class="mt-3 flex min-h-11 cursor-pointer items-center gap-3"><input type="checkbox" name="show_name" value="1"><span>ধন্যবাদের তালিকায় আমার নাম দেখান</span></label>
            <x-turnstile action="newsletter" class="mt-2" :lazy="true" appearance="interaction-only" />
            <button data-pay-button class="mt-4 flex min-h-12 w-full items-center justify-center rounded-full bg-red px-6 text-lg font-bold text-white shadow-[3px_3px_0_#13212C] disabled:opacity-60">প্রতি মাসে দিন</button>
            <p data-pay-status role="status" aria-live="polite" class="mt-2 min-h-6 text-center font-bold text-sky-night"></p>
            <noscript><p class="mt-2 font-bold text-red-dark">মাসিক ব্যবস্থার জন্য জাভাস্ক্রিপ্ট চালু থাকতে হবে। উপরের UPI ঠিকানায় জাভাস্ক্রিপ্ট ছাড়াও পাঠানো যায়।</p></noscript>
        </form>
        <p data-pay-done hidden tabindex="-1" role="status" class="mt-4 rounded-xl bg-peach-light p-4 text-lg font-bold"></p>
        <ul class="mt-4 list-disc space-y-1 ps-6 text-sm text-ink2">
            <li>টাকা নেয় Razorpay: ভারতের UPI, ডেবিট বা ক্রেডিট কার্ডে চলে। কার্ড বা ব্যাংকের তথ্য হাতপাখার কাছে আসে না।</li>
            <li>পড়া আর লেখা সবার জন্য বিনামূল্যেই থাকে; টাকা দিলে কোনো লেখা বাড়তি খোলে না।</li>
            <li>প্রতি মাসের রসিদে বন্ধ করার লিংক থাকে। বন্ধ করলে পরের মাস থেকে আর কাটে না; চলতি মাসের টাকা ফেরত হয় না। <a href="{{ \App\Support\Url::to('/refund-policy') }}" class="font-bold text-sky-night underline underline-offset-4">টাকা ফেরতের নিয়ম</a></li>
        </ul>
    </div>
    @if ($supporterNames = \App\Support\Supporters::names())
        <div class="mt-6" data-supporter-names>
            <h2 class="font-display text-2xl font-extrabold">যাঁরা প্রতি মাসে পাশে আছেন</h2>
            <p class="mt-1 text-ink2">যাঁরা নাম দেখাতে বলেছেন, শুধু তাঁদের নাম। ধন্যবাদ।</p>
            <ul class="mt-3 flex flex-wrap gap-2">
                @foreach ($supporterNames as $supporterName)<li class="rounded-full bg-peach-light px-4 py-1.5 font-bold">{{ $supporterName }}</li>@endforeach
            </ul>
        </div>
    @endif
@endif
@include('partials.ad-free-offer')   {{-- D477 --}}
@if (\App\Support\Razorpay::enabled())
    @include('partials.pay-checkout')
@endif
