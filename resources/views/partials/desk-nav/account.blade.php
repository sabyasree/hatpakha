{{-- The computer's "আমার হাতপাখা" menu (board DNav4), right-aligned under the account button: the same rows as the phone's
     আরও sheet (D369), and ডেস্ক for editors and above. Needs $dnAcct (AccountMenu::for) from partials/desk-nav/header. --}}
@php
    use App\Support\Url;
    $acRow = 'flex min-h-11 items-center justify-between gap-2 border-b border-rule py-1 text-[17px] font-semibold hover:text-red';
@endphp
<section id="dnav-account" data-dnav-panel data-dnav-anchor="right" hidden aria-labelledby="dnav-account-h"
    class="absolute right-5 top-full z-10 mt-2 w-72 overflow-y-auto overscroll-contain rounded-[18px] border-2 border-navy bg-white px-[1.125rem] py-3.5 text-navy shadow-[5px_5px_0_#13212C]">
    <h2 id="dnav-account-h" class="mb-1.5 text-lg font-extrabold">{{ __('নমস্কার, :name', ['name' => $dnAcct['first']]) }}</h2>
    <ul>
        @if ($dnAcct['writer'])
            <li><a href="{{ Url::to('/account/writings') }}{{ $dnAcct['act'] > 0 ? '?status=action' : '' }}" class="{{ $acRow }}">{{ __('আমার জমা দেওয়া লেখা') }}
                @if ($dnAcct['act'] > 0)<span class="flex-none rounded-full bg-red px-2 text-sm font-extrabold text-white">{{ \App\Support\Bn::num((string) $dnAcct['act']) }}<span class="sr-only"> {{ __('টি লেখায় সম্পাদকের নতুন কথা') }}</span></span>@endif</a></li>
        @endif
        <li><a href="{{ Url::to('/account/reading') }}#saved" class="{{ $acRow }}">{{ __('সেভ করা লেখা') }}</a></li>
        <li><a href="{{ Url::to('/account/reading') }}#history" class="{{ $acRow }}">{{ __('পড়ার ইতিহাস') }}</a></li>
        @if ($dnAcct['reviewer'])
            <li><a href="{{ Url::to('/account/review') }}" class="{{ $acRow }}"><span>{{ __('রিভিউ করার লেখা') }}@if ($dnAcct['toReview'])<span class="block text-[13px] font-medium text-ink2">{{ __(':countটি লেখা পড়া বাকি', ['count' => \App\Support\Bn::num((string) $dnAcct['toReview'])]) }}</span>@endif</span></a></li>
        @endif
        <li><a href="{{ Url::to('/account/settings') }}" class="{{ $acRow }}">{{ __('প্রোফাইল ও সেটিংস') }}</a></li>
        @if (auth()->user()->hasRole(\App\Enums\Role::Editor))
            <li><a href="{{ url('/desk') }}" class="{{ $acRow }}">{{ __('ডেস্ক') }}</a></li>
        @endif
    </ul>
    <form method="POST" action="{{ Url::to('/logout') }}" class="mt-1.5 border-t-2 border-navy">@csrf<button class="flex min-h-11 w-full items-center text-left text-[17px] font-semibold hover:text-red">{{ __('লগ আউট') }}</button></form>
</section>
