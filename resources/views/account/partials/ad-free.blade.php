{{-- D477: "বিজ্ঞাপন ছাড়া পড়া" in the account's settings: whether this account reads without ads, until when, where
     it came from, the link that stops a monthly charge, and the way to the offer (prices are on the support page). --}}
@php
    $afUser = auth()->user();
    $afOn = \App\Support\AdFree::free($afUser);
    $afSub = $afUser ? \App\Support\AdFree::subscription($afUser) : null;
@endphp
@if ($afOn || \App\Support\AdFree::available())
    <h2 id="adfree" class="mt-8 scroll-mt-24 font-display text-2xl font-extrabold">{{ __('বিজ্ঞাপন ছাড়া পড়া') }}</h2>
    <div class="mt-3 rounded-2xl border-2 border-navy bg-white p-4" data-account-ad-free>
        @if ($afOn)
            <p class="text-lg font-bold">{{ __('এই অ্যাকাউন্টে বিজ্ঞাপন দেখানো হয় না।') }}</p>
            <p class="mt-1 text-ink2">{{ __('মেয়াদ:') }} <strong class="text-navy">{{ \App\Support\Bn::date($afUser->ad_free_until) }}</strong> · {{ __(\App\Support\AdFree::SOURCES[$afUser->ad_free_source] ?? 'ডেস্ক থেকে দেওয়া') }}</p>
            @if ($afSub)
                {{-- UX review: say what is being paid each month, and name the stop button after it (support is not "ad-free") --}}
                <p class="mt-2 text-ink2">{{ $afSub->kind === 'adfree' ? __('বিজ্ঞাপন ছাড়া পড়ার জন্য প্রতি মাসে কাটে:') : __('হাতপাখার পাশে থাকতে প্রতি মাসে দিচ্ছেন:') }} <strong class="text-navy">{{ \App\Support\Bn::num(\App\Support\Payments::rupees($afSub->amount_paise)) }}</strong>। {{ __('প্রতি মাসে টাকা কাটলে মেয়াদ এক মাস করে বাড়ে।') }}</p>
                <a href="{{ \App\Support\Supporters::stopUrl($afSub) }}" class="mt-2 inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-5 font-bold hover:bg-peach-light">{{ $afSub->kind === 'adfree' ? __('মাসিক টাকা কাটা বন্ধ করুন') : __('মাসিক সাহায্য বন্ধ করুন') }}</a>
            @elseif (\App\Support\AdFree::available())
                <a href="{{ \App\Support\AdFree::url() }}" class="mt-2 inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-5 font-bold hover:bg-peach-light">{{ __('মেয়াদ বাড়ান') }}</a>
            @endif
        @else
            <p>{{ __('হাতপাখা পড়া বিনামূল্যে, বিজ্ঞাপন সহ। চাইলে অল্প টাকায় এই অ্যাকাউন্ট থেকে বিজ্ঞাপন সরানো যায়।') }}</p>
            <a href="{{ \App\Support\AdFree::url() }}" class="mt-3 inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-peach-light px-5 font-bold hover:bg-peach">{{ __('বিজ্ঞাপন ছাড়া হাতপাখা') }}</a>
        @endif
    </div>
@endif
