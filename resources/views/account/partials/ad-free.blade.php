{{-- D477: "বিজ্ঞাপন ছাড়া পড়া" in the account's settings: whether this account reads without ads, until when, where
     it came from, the link that stops a monthly charge, and the way to the offer (prices are on the support page). --}}
@php
    $afUser = auth()->user();
    $afOn = \App\Support\AdFree::free($afUser);
    $afSub = $afUser ? \App\Support\AdFree::subscription($afUser) : null;
    $afMine = $afUser ? rescue(fn () => \App\Support\Supporters::forUser($afUser), collect(), false) : collect();
    $afRs = fn (int $paise) => \App\Support\Payments::rupees($paise, true);
@endphp
{{-- D476 (UX review): every monthly payment of this account that runs, whatever its amount and whether or not it takes
     the ads away: how much, since when, the last charge, how it stands, and the link that stops it. --}}
@if ($afMine->isNotEmpty())
    <h2 id="monthly" class="mt-8 scroll-mt-24 font-display text-2xl font-extrabold">{{ __('আপনার মাসিক সাহায্য') }}</h2>
    @foreach ($afMine as $afS)
        <div class="mt-3 rounded-2xl border-2 border-navy bg-white p-4" data-account-monthly="{{ $afS->id }}">
            <p class="text-lg font-bold">{{ $afS->kind === 'adfree' ? __('বিজ্ঞাপন ছাড়া হাতপাখা') : __('হাতপাখার পাশে') }}: {{ __('প্রতি মাসে') }} {{ $afRs($afS->amount_paise) }}</p>
            <p class="mt-1 text-ink2">{{ __('শুরু:') }} <strong class="text-navy">{{ \App\Support\Bn::date($afS->started_at) }}</strong> · {{ __('শেষ টাকা কাটা:') }} <strong class="text-navy">{{ \App\Support\Bn::date($afS->last_charged_at) }}</strong></p>
            <p class="mt-1 text-ink2">{{ $afS->status === 'halted' ? __('এখন টাকা কাটা যাচ্ছে না; ব্যাংক বা UPI অ্যাপে অনুমতিটি দেখে নিন।') : __('চলছে।') }}
                @if ($afS->kind !== 'adfree'){{ $afS->amount_paise >= \App\Support\AdFree::SUPPORT_MIN * 100 ? __('ধন্যবাদ হিসেবে এই অ্যাকাউন্টে বিজ্ঞাপন দেখানো হয় না।') : __('এই সাহায্যের সঙ্গে বিজ্ঞাপন বন্ধ হয় না।') }}@endif</p>
            <a href="{{ \App\Support\Supporters::stopUrl($afS) }}" class="mt-2 inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-5 font-bold hover:bg-peach-light">{{ $afS->kind === 'adfree' ? __('মাসিক টাকা কাটা বন্ধ করুন') : __('মাসিক সাহায্য বন্ধ করুন') }}</a>
        </div>
    @endforeach
@endif
@if ($afOn || \App\Support\AdFree::available())
    <h2 id="adfree" class="mt-8 scroll-mt-24 font-display text-2xl font-extrabold">{{ __('বিজ্ঞাপন ছাড়া পড়া') }}</h2>
    <div class="mt-3 rounded-2xl border-2 border-navy bg-white p-4" data-account-ad-free>
        @if ($afOn)
            <p class="text-lg font-bold">{{ __('এই অ্যাকাউন্টে বিজ্ঞাপন দেখানো হয় না।') }}</p>
            <p class="mt-1 text-ink2">{{ __('মেয়াদ:') }} <strong class="text-navy">{{ \App\Support\Bn::date($afUser->ad_free_until) }}</strong> · {{ __(\App\Support\AdFree::SOURCES[$afUser->ad_free_source] ?? 'ডেস্ক থেকে দেওয়া') }}</p>
            @if ($afSub)
                <p class="mt-2 text-ink2">{{ __('প্রতি মাসে টাকা কাটলে মেয়াদ এক মাস করে বাড়ে। মাসিক টাকার কথা উপরে আছে।') }}</p>
            @elseif (\App\Support\AdFree::available())
                <a href="{{ \App\Support\AdFree::url() }}" class="mt-2 inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-5 font-bold hover:bg-peach-light">{{ __('মেয়াদ বাড়ান') }}</a>
            @endif
        @else
            <p>{{ __('হাতপাখা পড়া বিনামূল্যে, বিজ্ঞাপন সহ। চাইলে অল্প টাকায় এই অ্যাকাউন্ট থেকে বিজ্ঞাপন সরানো যায়।') }}</p>
            <a href="{{ \App\Support\AdFree::url() }}" class="mt-3 inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-peach-light px-5 font-bold hover:bg-peach">{{ __('বিজ্ঞাপন ছাড়া হাতপাখা') }}</a>
        @endif
    </div>
@endif
