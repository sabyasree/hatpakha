{{-- D166, redesigned by D369 (owner, 2026-12-02, "build all of it" after a UX review): "আরও" in the phone's bottom bar.
     Search first (topic chips: people tap more readily than they type Bengali), then the writing cards (লেখা পাঠান beside
     লেখার ডাক), this week's three things, three short groups of at most five rows, every section folded under
     "সব বিভাগ", and last "আমার হাতপাখা": nothing on the way says an account is needed. Replaces D166's account-first
     order and brings back the writing entry D287 took out. Closes with ✕, the dim area, Esc, the phone's back, or "আরও". --}}
@php
    use App\Support\Url;
    $me = auth()->user();
    $acct = $me ? \App\Support\AccountMenu::for($me) : null;
    $issue = \App\Models\Issue::latestLive();
    $path = '/'.trim(request()->path(), '/');
    $icon = fn (string $d) => '<svg class="h-6 w-6 flex-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$d.'</svg>';
    $I = [
        'pen' => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M13.5 6.5l4 4"/>',
        'book' => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 19V5"/>',
        'person' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4.5-6 8-6s7 2 8 6"/>',
        'key' => '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M17 6l3 3M15 8l2 2"/>',
        'out' => '<path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/>',
        'serial' => '<path d="M4 5h16M4 12h16M4 19h10"/>',
        'grid' => '<path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z"/>',
        'print' => '<path d="M7 9V3h10v6M7 17H4v-8h16v8h-3"/><path d="M7 14h10v7H7z"/>',   // D433
        'heart' => '<path d="M12 20s-7-4.5-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.5-7 10-7 10z"/>',
        'archive' => '<rect x="3" y="4" width="18" height="5" rx="1"/><path d="M5 9v10h14V9M10 13h4"/>',
        'chat' => '<path d="M4 4h16v12H8l-4 4z"/>',
        'help' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .8-1 1.5V14M12 17h.01"/>',
        'star' => '<path d="M12 3l2.5 5.5L20 9l-4 4 1 6-5-3-5 3 1-6-4-4 5.5-.5z"/>',
        'cal' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'note' => '<path d="M5 4h11l3 3v13H5z"/><path d="M9 11h6M9 15h6"/>',
        'cap' => '<path d="M4 6l8-3 8 3-8 3z"/><path d="M7 8v5c0 2 2.5 3 5 3s5-1 5-3V8"/>',
        'save' => '<path d="M6 3h12v18l-6-4-6 4z"/>',
        'clock' => '<path d="M4 12a8 8 0 1 0 2.3-5.6L4 9"/><path d="M4 4v5h5M12 8v4l3 2"/>',
        'phone' => '<rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/>',
    ];
    $row = 'flex min-h-14 items-center gap-3 border-b border-rule px-1 py-2 hover:bg-peach-light';
    $rowLink = fn (string $href, string $ic, string $label, ?string $sub = null) => '<a href="'.e($href).'" class="'.$row.'"'.($path === '/'.trim(parse_url($href, PHP_URL_PATH) ?? '', '/') ? ' aria-current="page"' : '').'>'.$icon($I[$ic]).'<span class="min-w-0 flex-1 text-lg font-bold">'.e($label).($sub ? '<span class="block text-sm font-medium text-ink2">'.e($sub).'</span>' : '').'</span><span class="text-ink2" aria-hidden="true">›</span></a>';
    $topicsLive = \App\Support\Topics::liveIn();
    $bnToday = rescue(fn () => \App\Http\Controllers\BanglaCalendarController::todayLine(), null, false);
    $loginTo = fn (string $next) => Url::to('/login').'?next='.rawurlencode($next);
@endphp
<div data-sheet="more" data-more-sheet hidden class="md:hidden">
    <button type="button" data-sheet-close class="fixed inset-0 z-30 block h-full w-full cursor-default bg-navy/55" aria-label="{{ __('মেনু বন্ধ করুন') }}" tabindex="-1"></button>
    <section id="more-sheet" role="dialog" aria-modal="true" aria-labelledby="more-sheet-h"
        class="fixed inset-x-0 bottom-[calc(4rem+env(safe-area-inset-bottom))] z-[35] flex max-h-[calc(100dvh-9rem-env(safe-area-inset-bottom))] flex-col rounded-t-3xl border-t-2 border-navy bg-paper">
        <div class="flex flex-none items-center justify-between px-4 pb-2 pt-3">
            <h2 id="more-sheet-h" class="font-display text-2xl font-extrabold">{{ __('আরও') }}</h2>
            <button type="button" data-sheet-close class="flex h-11 w-11 items-center justify-center rounded-full border-2 border-navy bg-white text-lg font-extrabold" aria-label="{{ __('বন্ধ করুন') }}">✕</button>
        </div>
        <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-4 pb-5">
            @include('partials.doors.tiles')   {{-- D487: the doors without a tab of their own --}}
            <form method="GET" action="{{ Url::to('/search') }}" role="search" class="mt-3 flex min-h-12 items-center gap-2 rounded-2xl border-2 border-navy bg-white px-3">
                <svg class="h-5 w-5 flex-none text-ink2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
                <label for="more-q" class="sr-only">{{ __('খুঁজুন') }}</label>
                <input id="more-q" name="q" type="search" enterkeyhint="search" placeholder="{{ __('লেখা, লেখক বা বিষয় খুঁজুন') }}" class="min-w-0 flex-1 border-0 bg-transparent py-2 text-base outline-none focus:ring-0">
                @if ($hpEnglish ?? false)<input type="hidden" name="en" value="1">@endif
            </form>
            @if ($topicsLive)
                <div class="mt-2 flex flex-wrap gap-1.5">
                    @foreach (array_slice($topicsLive, 0, 4, true) as $tSlug => $tName)
                        <a href="{{ \App\Support\Topics::url($tSlug) }}" class="inline-flex min-h-10 items-center rounded-full bg-peach-light px-3 text-sm font-bold">{{ $tName }}</a>
                    @endforeach
                </div>
            @endif

            <div class="mt-4 grid grid-cols-2 gap-2.5">
                <a href="{{ Url::to('/submit') }}" class="flex min-h-24 flex-col justify-end gap-0.5 rounded-2xl bg-red p-3 text-white shadow-[3px_3px_0_#13212C]">{!! $icon($I['pen']) !!}<span class="text-lg font-extrabold">{{ __(\App\Support\Doors::nav('/submit')) }}</span><span class="text-sm">{{ __('গল্প, কবিতা, প্রবন্ধ · বিনামূল্যে') }}</span></a>
                <a href="{{ Url::to('/lekhar-dak') }}" class="flex min-h-24 flex-col justify-end gap-0.5 rounded-2xl border-2 border-navy bg-sky-tint p-3 text-sky-night">{!! $icon('<path d="M4 6h16v12H4z"/><path d="M4 7l8 6 8-6"/>') !!}<span class="text-lg font-extrabold">{{ __(\App\Support\Doors::nav('/lekhar-dak')) }}</span><span class="text-sm">{{ __('চলতি বিষয় ও আহ্বান') }}</span></a>
            </div>
            {{-- Signed in (UX review, 2026-12-02): "আমার হাতপাখা" right under the writing cards, not at the bottom. --}}
            @auth
                <section aria-labelledby="mine-h" class="mt-3 rounded-2xl bg-peach-light px-3">
                    <div class="flex items-center gap-3 border-b border-rule py-2.5">
                        @if ($acct['avatar'])<img src="{{ $acct['avatar'] }}" alt="" class="h-11 w-11 flex-none rounded-full border-2 border-navy object-cover">
                        @else<span class="flex h-11 w-11 flex-none items-center justify-center rounded-full border-2 border-navy bg-white text-lg font-extrabold" aria-hidden="true">{{ $acct['initial'] }}</span>@endif
                        <span class="min-w-0 flex-1"><span id="mine-h" class="block text-sm font-bold text-ink2">{{ __('আমার হাতপাখা') }}</span><span class="block text-lg font-extrabold">{{ __('নমস্কার, :name', ['name' => $acct['first']]) }}</span></span>
                    </div>
                    @if ($acct['writer'])
                        <a href="{{ Url::to('/account/writings') }}{{ $acct['act'] > 0 ? '?status=action' : '' }}" class="{{ $row }}">{!! $icon('<path d="M4 12l16-8-6 16-2-6z"/>') !!}<span class="min-w-0 flex-1 text-lg font-bold">{{ __('আমার জমা দেওয়া লেখা') }}</span>
                            @if ($acct['act'] > 0)<span class="flex-none rounded-full bg-red px-2 text-sm font-extrabold text-white">{{ \App\Support\Bn::num((string) $acct['act']) }}<span class="sr-only"> {{ __('টি লেখায় সম্পাদকের নতুন কথা') }}</span></span>@else<span class="text-ink2" aria-hidden="true">›</span>@endif</a>
                    @endif
                    {!! $rowLink(Url::to('/account/reading').'#saved', 'save', __('সেভ করা লেখা')) !!}
                    {!! $rowLink(Url::to('/account/reading').'#history', 'clock', __('পড়ার ইতিহাস')) !!}
                    @if ($acct['reviewer']){!! $rowLink(Url::to('/account/review'), 'book', __('রিভিউ করার লেখা'), $acct['toReview'] ? __(':countটি লেখা পড়া বাকি', ['count' => \App\Support\Bn::num((string) $acct['toReview'])]) : null) !!}@endif
                    <a href="{{ Url::to('/account/settings') }}" class="{{ $row }} border-b-0">{!! $icon($I['person']) !!}<span class="flex-1 text-lg font-bold">{{ __('প্রোফাইল ও সেটিংস') }}</span><span class="text-ink2" aria-hidden="true">›</span></a>
                </section>
            @endauth
            <div class="mt-2.5 grid grid-cols-3 gap-2">
                {{-- D453 (UX review): the adda takes this tile; পাঠকের কলম keeps its row below (it was listed twice) --}}
                <a href="{{ Url::to('/adda') }}" class="relative flex min-h-16 flex-col justify-center rounded-2xl bg-peach-light px-2.5 py-2" data-news-item="adda-2026-12" data-news-until="2027-01-31" data-news-path="/adda"><span class="text-xs font-bold text-ink2">{{ __('সবাই মিলে') }}</span><span class="font-extrabold leading-tight">{{ __(\App\Support\Doors::nav('/adda')) }}</span><span data-news-pill hidden class="absolute -top-2 right-2 rounded-full bg-red px-2 text-xs font-extrabold text-white">{{ __('নতুন') }}</span></a>
                <a href="{{ \App\Support\BanglaDate::url() }}" data-nav-other class="flex min-h-16 flex-col justify-center rounded-2xl bg-peach-light px-2.5 py-2"><span class="text-xs font-bold text-ink2">{{ __('আজ') }}</span><span class="font-extrabold leading-tight">{{ $bnToday ? preg_replace('/^আজ\s*/u', '', \Illuminate\Support\Str::before($bnToday[0], ' (')) : __('বাংলা ক্যালেন্ডার') }}</span></a>
                @if ($issue)
                    <a href="{{ $issue->url() }}" class="flex min-h-16 flex-col justify-center rounded-2xl bg-peach-light px-2.5 py-2"><span class="text-xs font-bold text-ink2">{{ __('এই মাসের') }}</span><span class="font-extrabold leading-tight">{{ \Illuminate\Support\Str::limit($issue->title, 18) }}</span></a>
                @else
                    <a href="{{ Url::to('/sonkha') }}" class="flex min-h-16 flex-col justify-center rounded-2xl bg-peach-light px-2.5 py-2"><span class="text-xs font-bold text-ink2">{{ __('সব') }}</span><span class="font-extrabold leading-tight">{{ __('সংখ্যা') }}</span></a>
                @endif
            </div>

            {{-- D433 (UX review): the free tools on the first screen of the sheet, not twelve rows down --}}
            {{-- D484 (UX review 2026-12-24): three tiles; the children's pages were three taps and two scrolls away, inside the closed "সব বিভাগ" list --}}
            <div class="mt-2.5 grid grid-cols-3 gap-2" data-more-tools>
                <a href="{{ \App\Support\Tools::url() }}" class="flex min-h-[4.5rem] flex-col justify-center gap-0.5 rounded-2xl border-2 border-navy bg-white px-2.5 py-2 hover:bg-peach-light"><span class="block font-extrabold leading-tight">{{ __(\App\Support\Doors::nav('/tools')) }}</span><span class="block text-xs font-bold leading-tight text-ink2">{{ __('বিজয়, দরখাস্ত, টাইপিং') }}</span></a>
                <a href="{{ \App\Support\KidsHub::url() }}" class="flex min-h-[4.5rem] flex-col justify-center gap-0.5 rounded-2xl border-2 border-navy bg-white px-2.5 py-2 hover:bg-peach-light"><span class="block font-extrabold leading-tight">{{ __('ছোটদের ছাপার পাতা') }}</span><span class="block text-xs font-bold leading-tight text-ink2">{{ __('রং করা, লেখা, অঙ্ক') }}</span></a>
                <a href="{{ \App\Support\Printables::url() }}" lang="en" class="flex min-h-[4.5rem] flex-col justify-center gap-0.5 rounded-2xl border-2 border-navy bg-white px-2.5 py-2 hover:bg-peach-light"><span class="block font-extrabold leading-tight">Free printables</span><span class="block text-xs font-bold leading-tight text-ink2">Bingo, calendars, kids</span></a>
            </div>

            <p class="mt-5 text-sm font-bold text-ink2">{{ __('পড়ুন ও খুঁজুন') }}</p>
            {!! $rowLink(Url::to('/dharabahik'), 'serial', __(\App\Support\Doors::nav('/dharabahik')), __('পর্বে পর্বে গল্প ও উপন্যাস')) !!}
            @if ($genreLinks = \App\Support\Genres::links())
                {{-- D435: the genre pages --}}
                <div class="flex flex-wrap gap-1.5 border-b border-rule py-2" data-more-genres>
                    @foreach ($genreLinks as $gSlug => $gName)<a href="{{ \App\Support\Genres::url($gSlug) }}" class="inline-flex min-h-11 items-center rounded-full bg-peach-light px-3 text-sm font-bold">{{ $gName }}</a>@endforeach
                </div>
            @endif
            @if ($topicsLive){!! $rowLink(Url::to('/bishoy'), 'grid', __(\App\Support\Doors::nav('/bishoy')), __('ভূতের গল্প, প্রেমের কবিতা…')) !!}@endif
            {!! $rowLink(Url::to('/lekhok'), 'person', __(\App\Support\Doors::nav('/lekhok')), __('সব লেখক, নাম ধরে')) !!}
            {!! $rowLink(Url::to('/pathoker-pochhondo'), 'heart', __(\App\Support\Doors::nav('/pathoker-pochhondo')), __('পাঠকের ভালো লাগা লেখা')) !!}
            {!! $rowLink(Url::to('/notun-lekha'), 'archive', __(\App\Support\Doors::nav('/notun-lekha')), __('গত পাঁচ দিনের, দিন ধরে')) !!}
            {!! $rowLink(Url::to('/archive'), 'archive', __(\App\Support\Doors::nav('/archive')), __(':year থেকে, সংখ্যা ও সংকলন সহ', ['year' => \App\Support\Bn::year(2012)])) !!}

            <p class="mt-5 text-sm font-bold text-ink2">{{ __(\App\Support\Doors::ALL['write'][0]) }}</p>   {{-- D493: a group that is a door carries the door's name --}}
            {{-- D484: the adda has its tile above; its second row here is gone --}}
            {!! $rowLink(Url::to('/kolom'), 'note', __(\App\Support\Doors::nav('/kolom')), __('প্রতি সপ্তাহে নতুন বিষয়')) !!}
            {!! $rowLink(Url::to('/submissions'), 'help', __(\App\Support\Doors::nav('/submissions')), __('বিষয়, মাপ, কী ছাপা হয়')) !!}
            {!! $rowLink(Url::to('/hatpakhay-ki-ache'), 'star', __(\App\Support\Doors::nav('/hatpakhay-ki-ache')), __('পড়া, লেখা, খেলা, টুলস: এক পাতায়')) !!}
            @if (filled(config('services.support.upi'))){!! $rowLink(Url::to('/pashe-thakun'), 'heart', __(\App\Support\Doors::nav('/pashe-thakun')), __('ভালো লাগলে, নিজের ইচ্ছেমতো')) !!}@endif   {{-- D454 --}}

            {{-- D506: the খেলাঘর and its shelves by name (App\Support\Doors::arcade); the bar's "খেলুন" opens the same page --}}
            @php $msArcade = \App\Support\Doors::arcade(); @endphp
            <p class="mt-5 text-sm font-bold text-ink2">{{ __(\App\Support\Doors::ALL['play'][0]) }}</p>
            {!! $rowLink($msArcade[0][1], 'grid', $msArcade[0][0], __(\App\Support\Doors::nav('/khela/aaj')).', '.__(\App\Support\Doors::nav('/khela/board'))) !!}
            <div class="flex flex-wrap gap-1.5 border-b border-rule py-2" data-more-arcade>
                @foreach (array_slice($msArcade, 1) as [$msName, $msHref, $msLang])<a href="{{ $msHref }}" @if ($msLang === 'en') lang="en" @endif class="inline-flex min-h-11 items-center rounded-full bg-peach-light px-3 text-sm font-bold">{{ $msName }}</a>@endforeach
            </div>

            <p class="mt-5 text-sm font-bold text-ink2">{{ __(\App\Support\Doors::ALL['learn'][0]) }}</p>
            {!! $rowLink(Url::to('/aaj'), 'clock', __(\App\Support\Doors::nav('/aaj')), __('আজকের লেখা, তারিখ, খেলা, এক পাতায়')) !!}
            {!! $rowLink(\App\Support\BanglaDate::url(), 'cal', __(\App\Support\Doors::nav('/janun/bangla-calendar')), __('তারিখ, উৎসব, সময়')) !!}
            {!! $rowLink(Url::to('/janun'), 'note', __(\App\Support\Doors::nav('/janun')), __('মন্ত্র, প্রবাদ, বানান')) !!}
            {!! $rowLink(Url::to('/janun/learn-bengali'), 'cap', __(\App\Support\Doors::nav('/janun/learn-bengali')), __('ছোটদের জন্য, বিনামূল্যে')) !!}
            {!! $rowLink(Url::to('/poribar'), 'person', __(\App\Support\Doors::nav('/poribar')), __('ছোট-বড় সবাই মিলে, প্রতি সপ্তাহে')) !!}
            @if (\App\Support\EnglishMenu::live('/'.\App\Support\ColoringPages::HUB)){!! $rowLink(\App\Support\ColoringPages::url(), 'star', __('রং করার পাতা'), __('ছোটদের জন্য, ছেপে রং করুন · ইংরেজিতে')) !!}@endif
            {{-- D484: the English pages are a full row (they were a small link in the last line) --}}
            <a href="{{ \App\Support\EnglishMenu::englishHome() }}" lang="en" class="{{ $row }}">{!! $icon('<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3.5 3 14.5 0 18M12 3c-3 3.5-3 14.5 0 18"/>') !!}<span class="min-w-0 flex-1 text-lg font-bold">English Pages<span class="block text-sm font-medium text-ink2">Poems, stories, Gitanjali, Learn Bengali</span></span><span class="text-ink2" aria-hidden="true">›</span></a>

            <details class="mt-5 rounded-2xl border-2 border-navy px-3">
                <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between font-extrabold [&::-webkit-details-marker]:hidden">{{ __('সব বিভাগ') }} <span aria-hidden="true">▾</span></summary>
                @foreach ($menu['groups'] as $g)
                    <p class="pb-1 pt-2 text-sm font-extrabold text-ink2">{{ __(\App\Support\Doors::menuWord($g['label'])) }}</p>
                    <ul class="grid grid-cols-2 gap-1.5 pb-2">
                        @foreach ($g['links'] as [$name, $href, $lang])
                            @continue(rtrim($href, '/') === rtrim(\App\Support\KidsHub::url(), '/'))   {{-- D484: it has its tile above --}}
                            <li><a href="{{ $href }}" @if ($lang === 'en') lang="en" @endif class="flex min-h-12 items-center rounded-xl border border-rule bg-white px-3 font-bold leading-tight hover:bg-peach-light">{{ $name }}</a></li>
                        @endforeach
                    </ul>
                @endforeach
                @if (\App\Models\Collection::live())
                    <a href="{{ Url::to('/sonkolon') }}" class="mb-3 flex min-h-12 items-center rounded-xl border border-rule bg-white px-3 font-bold">{{ __(\App\Support\Doors::nav('/sonkolon')) }} · {{ __('বিষয় ধরে বাছাই করা লেখা') }}</a>
                @endif
            </details>

            {{-- Guest (UX review, 2026-12-02): one compact box near the end; the reason to sign in is told here once. --}}
            @guest
                <section aria-labelledby="mine-h" class="mt-5 rounded-2xl bg-peach-light p-4">
                    <h3 id="mine-h" class="text-lg font-extrabold">{{ __('আমার হাতপাখা') }}</h3>
                    <p class="mt-1 text-sm text-ink2">{{ __('প্রিয় লেখা সেভ করুন, পড়ার ইতিহাস রাখুন ও নিজের লেখা পরিচালনা করুন।') }}</p>
                    <p class="mt-1"><a href="{{ Url::to('/login') }}" class="inline-flex min-h-11 items-center font-extrabold text-red">{{ __('সাইন ইন') }}</a> <span class="text-red" aria-hidden="true">/</span> <a href="{{ Url::to('/register') }}" class="inline-flex min-h-11 items-center font-extrabold text-red">{{ __('নতুন অ্যাকাউন্ট') }}</a></p>
                </section>
            @endguest
            <p class="mt-3 flex flex-wrap items-center gap-x-1 text-sm text-ink2">
                @auth
                    <form method="POST" action="{{ Url::to('/logout') }}" class="inline">@csrf<button class="inline-flex min-h-11 items-center underline-offset-2 hover:underline">{{ __('লগ আউট') }}</button></form><span aria-hidden="true">·</span>
                @endauth
                {{-- D484: a guest on a public page has the "English pages" row above; the real switch stays for signed-in people and on the sign-in pages --}}
                @if (auth()->check() || request()->is(...\App\Http\Middleware\SiteLocale::OWN_PAGES))
                    @include('partials.language-switch', ['class' => 'inline-flex min-h-11 items-center gap-1 underline-offset-2 hover:underline'])<span aria-hidden="true">·</span>
                @endif
                <a href="{{ Url::to('/contact-us') }}" class="inline-flex min-h-11 items-center underline-offset-2 hover:underline">{{ __(\App\Support\Doors::nav('/contact-us')) }}</a><span data-app-link aria-hidden="true">·</span>
                <a href="{{ Url::to('/app') }}" data-app-link class="inline-flex min-h-11 items-center underline-offset-2 hover:underline">{{ __(\App\Support\Doors::nav('/app')) }}</a>
            </p>
        </div>
    </section>
</div>
