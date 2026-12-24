{{-- The computer's "আরও" menu (board DNav3): the phone's আরও sheet in four groups (D484: the children's pages and the pages to print have their own). Search and the account have their own places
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
            [Url::to('/poribar'), __('পরিবারের হাতপাখা'), __('ছোট-বড় সবাই মিলে, প্রতি সপ্তাহে')],
        ],
        // D484 (UX review 2026-12-24): the children's pages and the pages to print were the sixth and seventh rows of a
        // column about reference pages; they get a column of their own, the kids' pages first
        __('ছোটদের ও ছাপার পাতা') => array_values(array_filter([
            [\App\Support\KidsHub::url(), __('ছোটদের ছাপার পাতা'), __('রং করা, অক্ষর লেখা, অঙ্ক · ইংরেজিতে')],
            \App\Support\EnglishMenu::live('/'.\App\Support\ColoringPages::HUB) ? [\App\Support\ColoringPages::url(), __('রং করার পাতা'), __('পশুপাখি, উৎসব, ঋতু · ছবি ছেপে রং করুন')] : null,
            [Url::to('/janun/learn-bengali/worksheets'), __('বাংলা ওয়ার্কশিট'), __('বর্ণ, কার, যুক্তাক্ষর লেখার পাতা')],
            [\App\Support\Printables::url(), 'Free printables', 'Bingo, calendars, raffle tickets · in English'],
            [\App\Support\Tools::url(), __('বাংলা টুলস'), __('বিজয় ⇄ ইউনিকোড, সংখ্যা কথায়, শব্দ গণনা')],   // D376
        ])),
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
    <div class="mx-auto grid max-w-[1320px] grid-cols-2 gap-6 px-5 pb-8 pt-7 lg:grid-cols-4 lg:gap-8">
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
                    {{-- D484: the way to the English pages is a row like the others, third in the column (it was a small last line) --}}
                    @if ($loop->index === 1)<li>@include('partials.language-switch', ['class' => $aoLink.' gap-1.5'])</li>@endif
                @endforeach
                <li data-app-link><a href="{{ Url::to('/app') }}" class="{{ $aoLink }}">{{ __('ফোনে হাতপাখা') }}</a></li>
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
