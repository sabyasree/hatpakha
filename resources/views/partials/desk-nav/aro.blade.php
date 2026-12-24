{{-- The computer's "আরও" menu (board DNav3): the phone's আরও sheet in three groups. Search and the account have their own places
     in the header, so they are not repeated here. --}}
@php
    use App\Support\Url;
    $aoToday = rescue(fn () => \App\Http\Controllers\BanglaCalendarController::todayLine(), null, false);
    $aoGroups = [
        __('জেনে রাখুন ও শিখুন') => [
            [Url::to('/aaj'), __('আজকের হাতপাখা'), __('আজকের লেখা, তারিখ, খেলা, এক পাতায়')],
            [\App\Support\BanglaDate::url(), __('বাংলা ক্যালেন্ডার ও পুজোর তিথি'), $aoToday ? $aoToday[0] : __('তারিখ, উৎসব, সময়')],
            [Url::to('/janun'), __('জেনে রাখুন'), implode(' · ', array_map(fn ($s) => __($s[0]), \App\Support\JanunPlan::SECTIONS))],
            [Url::to('/janun/learn-bengali'), __('বাংলা শিখি'), __('ছোটদের জন্য, বিনামূল্যে')],
            [\App\Support\Tools::url(), __('বাংলা টুলস'), __('বিজয় ⇄ ইউনিকোড, সংখ্যা কথায়, শব্দ গণনা')],   // D376
            // UX review 2026-12-22: the phone sheet's printables tile was never carried over to the computer
            [\App\Support\KidsHub::url(), __('ছোটদের ছাপার পাতা'), __('রং করা, অক্ষর লেখা, অঙ্ক · ইংরেজিতে')],
            [\App\Support\Printables::url(), 'Free printables', 'Bingo, calendars, raffle tickets · in English'],
            [Url::to('/poribar'), __('পরিবারের হাতপাখা'), __('ছোট-বড় সবাই মিলে, প্রতি সপ্তাহে')],
        ],
        __('অংশ নিন') => array_merge(
            [[Url::to('/adda'), __('হাতপাখা আড্ডা'), __('সবাই পড়তে পারেন, লিখতে সাইন ইন')], [Url::to('/kolom'), __('পাঠকের কলম'), __('প্রতি সপ্তাহে নতুন বিষয়')], [Url::to('/khela/aaj'), __('আজকের খেলা'), __('শব্দ-খেলা, ধাঁধা, শব্দজব্দ')]],
            \Illuminate\Support\Facades\Route::has('game.practice') ? [[Url::to('/khela/purono'), __('পুরনো খেলা'), __('আগের দিনের খেলাগুলো')]] : [],
        ),
    ];
    $aoHome = array_merge(
        [[Url::to('/about-hatpakha'), __('আমাদের কথা')], [Url::to('/hatpakhay-ki-ache'), __('হাতপাখায় কী কী আছে')], [Url::to('/contact-us'), __('সাহায্য ও যোগাযোগ')], [Url::to('/advertise'), __('বিজ্ঞাপন')]],
        filled(config('services.support.upi')) ? [[Url::to('/pashe-thakun'), __('পাশে থাকুন')]] : [],
    );
    $aoHead = 'mb-1.5 border-b-2 border-navy pb-2 text-sm font-extrabold text-ink2';
    $aoLink = 'flex min-h-11 items-center border-b border-rule py-1 text-[17px] font-semibold leading-snug hover:text-red';
@endphp
<section id="dnav-aro" data-dnav-panel hidden aria-labelledby="dnav-aro-h"
    class="absolute inset-x-0 top-full z-10 mt-0.5 overflow-y-auto overscroll-contain border-b-2 border-navy bg-paper text-navy shadow-[0_6px_0_rgb(19_33_44/0.12)]">
    <p id="dnav-aro-h" class="sr-only">{{ __('আরও') }}</p>
    <div class="mx-auto grid max-w-[1320px] grid-cols-3 gap-6 px-5 pb-8 pt-7 lg:gap-10">
        @foreach ($aoGroups as $head => $links)
            <div>
                <p class="{{ $aoHead }}">{{ $head }}</p>
                <ul aria-label="{{ $head }}">
                    @foreach ($links as [$href, $name, $sub])
                        <li><a href="{{ $href }}" class="{{ $aoLink }} {{ $loop->last ? 'border-b-0' : '' }}"><span>{{ $name }}<span class="block text-[13px] font-medium text-ink2">{{ $sub }}</span></span></a></li>
                    @endforeach
                </ul>
            </div>
        @endforeach
        <div>
            <p class="{{ $aoHead }}">{{ __('হাতপাখা') }}</p>
            <ul aria-label="{{ __('হাতপাখা') }}">
                @foreach ($aoHome as [$href, $name])
                    <li><a href="{{ $href }}" class="{{ $aoLink }}">{{ $name }}</a></li>
                @endforeach
                <li data-app-link><a href="{{ Url::to('/app') }}" class="{{ $aoLink }}">{{ __('ফোনে হাতপাখা') }}</a></li>
                <li>@include('partials.language-switch', ['class' => 'flex min-h-11 items-center gap-1.5 py-1 text-[17px] font-semibold hover:text-red'])</li>
            </ul>
            @guest
                <div class="mt-3 rounded-2xl bg-peach-light px-4 py-3">
                    <p class="text-sm font-extrabold">{{ __('আমার হাতপাখা') }}</p>
                    <p class="flex flex-wrap items-center gap-x-1.5"><a href="{{ Url::to('/login') }}" class="inline-flex min-h-11 items-center font-extrabold text-red">{{ __('সাইন ইন') }}</a><span class="text-red" aria-hidden="true">/</span><a href="{{ Url::to('/register') }}" class="inline-flex min-h-11 items-center font-extrabold text-red">{{ __('নতুন অ্যাকাউন্ট') }}</a></p>
                </div>
            @endguest
        </div>
    </div>
</section>
