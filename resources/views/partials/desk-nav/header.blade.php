{{-- The computer's navigation (owner, 2026-12-02: "ok with these, build all of it"; boards DNav1–DNav4), md and up. Phones keep
     their own header and the bottom bar (D369).
     D487 (owner, 2026-12-25; three UX reviews): the six doors of App\Support\Doors, each a disclosure button (aria-expanded)
     that opens its panel on a click or a key, never by hovering. D492: they are a row of their own under the logo. From
     1024px all six show; under it পড়ুন, লেখা ও আড্ডা, খেলুন and "আরও", which opens the other three doors side by side (the
     same three panels, drawn once). Row 1 keeps the search field, the language link (partials/doors/lang), the account and the red "লেখা পাঠান". The panels' links are in
     the page (hidden until opened) so search engines see them. Without JavaScript each button is a plain link to its
     door's hub (the .hp-js class on <html> swaps them). Behaviour: resources/js/desk-nav.js; layout: resources/css/doors.css.
     Needs from the layout: $menu (Section::menu()), $hpReading, $hpGameDot, $hpIssue. --}}
@php
    use App\Support\Url;
    // D484 (UX review 2026-12-24): on an English page the magazine's menus are one item, the search box names what it
    // finds there, and a printable page has no "Send writing" (the layout sets $hpEnglish and $hpOwnEnNav)
    $dnEnglish = (bool) ($hpEnglish ?? false);
    $dnGames = $dnEnglish && request()->is('khela/*', 'first-lines', 'first-lines/*');   // D506
    $dnPrintable = (bool) ($hpOwnEnNav ?? false);
    $dnSearchWords = $dnGames ? 'Search games and printables' : ($dnEnglish ? 'Search printables' : null) ?? __('লেখা, লেখক বা বিষয় খুঁজুন');
    $dnMe = auth()->user();
    $dnAcct = $dnMe ? \App\Support\AccountMenu::for($dnMe) : null;
    // one top item: a pill; open = navy with white text; the door the reader is in is underlined in red
    $dnItem = 'dn-item group flex h-11 flex-none items-center gap-1.5 whitespace-nowrap rounded-full px-3 text-[17px] font-bold hover:bg-peach-light lg:text-lg xl:px-3.5 aria-expanded:bg-navy aria-expanded:text-white aria-[current]:rounded-none aria-[current]:shadow-[inset_0_-3px_0_#CB1B32] aria-expanded:aria-[current]:rounded-full aria-expanded:aria-[current]:shadow-none';
    $dnJsOnly = 'hidden [.hp-js_&]:flex';   // a button that only works with JavaScript
    $dnNoJs = '[.hp-js_&]:hidden';           // its plain link for a browser without
    $dnCaret = '<svg class="h-3 w-3 flex-none transition-transform group-aria-expanded:rotate-180 motion-reduce:transition-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>';
    $dnSearchIcon = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>';
    $dnAvatar = fn (string $size) => $dnAcct ? ($dnAcct['avatar']
        ? '<img src="'.e($dnAcct['avatar']).'" alt="" class="'.$size.' flex-none rounded-full border-2 border-navy object-cover">'
        : '<span class="flex '.$size.' flex-none items-center justify-center rounded-full border-2 border-navy bg-sky font-extrabold text-navy" aria-hidden="true">'.e($dnAcct['initial']).'</span>') : '';
    // D487: the six doors; names and hubs only from App\Support\Doors. পড়ুন and লেখা ও আড্ডা keep their drawn panels.
    $dnDoors = collect(\App\Support\Doors::list())->keyBy('key');
    $dnPanel = ['read' => 'dnav-porun', 'write' => 'dnav-likhun', 'play' => 'dnav-door-play', 'learn' => 'dnav-door-learn', 'make' => 'dnav-door-make', 'kids' => 'dnav-door-kids'];
    $dnOn = [
        'read' => (bool) $hpReading,
        'write' => request()->is('submit*', 'submissions*', 'golpo-kobita-likhun*', 'lekhar-dak*', 'kolom*', 'adda*'),
        'play' => request()->is('khela*'),
        'learn' => request()->is('janun*', 'bornomala*'),
        'make' => request()->is('tools'),
        'kids' => request()->is('category/'.\App\Models\Section::KIDS.'*'),
    ];
    // one door: its plain link (no JavaScript) and its button
    $dnDoor = function (string $k, bool $compact) use ($dnDoors, $dnPanel, $dnOn, $dnItem, $dnNoJs, $dnJsOnly, $hpGameDot) {
        $d = $dnDoors[$k];
        $dot = $k === 'play' && $hpGameDot ? '<span data-game-dot class="h-2 w-2 flex-none rounded-full bg-red" aria-hidden="true"></span><span class="sr-only">'.e(__('আজকের খেলা বাকি')).'</span>' : '';

        return '<a href="'.e($d['url']).'" class="'.$dnItem.' '.$dnNoJs.'"'.($dnOn[$k] ? ' aria-current="true"' : '').'>'.e(__($d['name'])).$dot.'</a>'
            .'<button type="button" id="'.$dnPanel[$k].'-btn'.($compact ? '-c' : '').'" data-dnav-item data-dnav-trigger data-dnav-door="'.$k.'" aria-expanded="false" aria-controls="'.$dnPanel[$k].'"'
            .($dnOn[$k] ? ' aria-current="true"' : '').' class="'.$dnItem.' '.$dnJsOnly.'">'.e(__($d['name'])).$dot.'</button>';
    };
    // under 1024px: "আরও" opens the other three doors together
    $dnRest = fn (bool $compact) => '<a href="'.e(Url::to('/hatpakhay-ki-ache')).'" class="'.$dnItem.' '.$dnNoJs.'">'.e(__('আরও'))
        // "More" alone tells a search engine or a screen reader nothing: name where it leads
        .'<span class="sr-only"> — '.e(__(\App\Support\Doors::nav('/hatpakhay-ki-ache'))).'</span></a>'
        .'<button type="button" id="dnav-rest-btn'.($compact ? '-c' : '').'" data-dnav-item data-dnav-trigger aria-expanded="false" aria-controls="dnav-rest" class="'.$dnItem.' '.$dnJsOnly.'">'.e(__('আরও')).$dnCaret.'</button>';
    $dnBar = fn (bool $compact) => $dnDoor('read', $compact).$dnDoor('write', $compact).$dnDoor('play', $compact)
        .'<span class="hidden lg:contents">'.$dnDoor('learn', $compact).$dnDoor('make', $compact).$dnDoor('kids', $compact).'</span>'
        .'<span class="contents lg:hidden">'.$dnRest($compact).'</span>';
    // search as a round button (UX review: 44×44, named "খুঁজুন") where the field has no room, and in the small bar; it opens the search row under the header
    $dnSearch = fn (string $size) => '<a href="'.e(Url::to('/search').($dnEnglish ? '?en=1' : '')).'" data-dnav-item data-dnav-trigger data-dnav-search aria-expanded="false" aria-controls="dnav-search" class="flex '.$size.' flex-none items-center justify-center rounded-full border-2 border-navy bg-white hover:bg-peach-light aria-expanded:bg-navy aria-expanded:text-white" aria-label="'.e(__('খুঁজুন')).'" title="'.e(__('খুঁজুন')).' ( / )">'.$dnSearchIcon.'</a>';
@endphp
{{-- the full header: stays where it is at the top of the page. D492 (owner, 2026-12-25: "an extra navigation bar below the
     top bar, below the logo, so the space will not be a problem"): two rows. Row 1: the logo, the search field, the
     language link, the account and the red "লেখা পাঠান". Row 2 (Bengali pages): the six doors, from the logo's left edge.
     An English page has its own second row (partials/english-strip), of the same height. --}}
<div data-dnav-full class="hidden md:block">
<div data-dnav-row="1" class="mx-auto flex h-[4.5rem] max-w-[1320px] items-center gap-2 px-5 lg:gap-3">
    <button type="button" data-back data-app-back hidden aria-label="{{ __('ফিরে যান') }}" class="-mr-2 flex h-11 w-11 flex-none items-center justify-center rounded-full border-2 border-navy bg-paper">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
    </button>
    <a href="{{ $hpLogoHref }}" class="relative flex flex-none flex-col items-end" aria-label="{{ $hpLogoLabel }}" data-logo>
        <img src="{{ asset('images/logo-wordmark.png') }}" alt="Hatpakha" width="367" height="90" class="h-9 w-auto lg:h-12"><span class="absolute -right-3 top-0 text-[10px] font-bold leading-none" aria-hidden="true">™</span>
        <span class="-mt-1 text-[11px] font-bold">ISSN: 2321-3035</span>
    </a>
    @if ($dnEnglish)
        {{-- D484: an English page carries its own English menu under the header. D487: the one item here opens the six
             doors in English (a plain link to /explore/ without JavaScript) --}}
        <nav aria-label="Hatpakha" data-dnav-bar class="flex min-w-0 items-center gap-0.5 lg:gap-1">
            {{-- D506: on an English game's page (and First Lines) the header names the English games: the খেলাঘর's English shelf --}}
            @if ($dnGames)<a href="{{ Url::to('/khela/aaj') }}#tak-english" data-dnav-games class="{{ $dnItem }}">Games</a>@endif
            <a href="{{ Url::to('/explore') }}" data-dnav-magazine class="{{ $dnItem }} {{ $dnNoJs }}">All of Hatpakha</a>
            <button type="button" id="dnav-all-en-btn" data-dnav-item data-dnav-trigger aria-expanded="false" aria-controls="dnav-all-en" class="{{ $dnItem }} {{ $dnJsOnly }}">All of Hatpakha{!! $dnCaret !!}</button>
            @include('partials.desk-nav.all-en')
        </nav>
    @endif
    <div class="ml-auto flex min-w-0 flex-none items-center gap-1.5 lg:gap-2.5">
        <button type="button" data-app-share hidden class="flex h-11 w-11 flex-none items-center justify-center rounded-full hover:bg-peach-light" aria-label="{{ __('শেয়ার') }}">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 8l5-5 5 5"/><path d="M5 13v7h14v-7"/></svg>
        </button>
        {{-- D492: the search field itself, where the row has room ("/" goes to it); under that the round button opens the search row --}}
        <form method="GET" action="{{ Url::to('/search') }}" role="search" data-dnav-inline-search class="relative hidden {{ $dnEnglish ? 'xl:block' : 'lg:block' }}">
            <label for="dnav-q" class="sr-only">{{ __('খুঁজুন') }}</label>
            <input id="dnav-q" name="q" type="search" data-dnav-q value="{{ request()->is('search') && is_string(request()->query('q')) ? request()->query('q') : '' }}" placeholder="{{ $dnSearchWords }}" title="{{ __('খুঁজুন') }} ( / )" class="h-11 w-[17rem] rounded-full border-2 border-navy bg-white pl-4 pr-11 text-base outline-none placeholder:text-ink2 focus:ring-0 focus-visible:outline-[3px] focus-visible:outline-offset-2 focus-visible:outline-sky-deep xl:w-[19rem] min-[1440px]:w-[23rem]">
            @if ($dnEnglish)<input type="hidden" name="en" value="1">@endif
            <button class="absolute right-0 top-0 flex h-11 w-11 items-center justify-center rounded-full hover:bg-peach-light" aria-label="{{ __('খুঁজুন') }}">{!! $dnSearchIcon !!}</button>
        </form>
        <span class="contents {{ $dnEnglish ? 'xl:hidden' : 'lg:hidden' }}">{!! $dnSearch('h-11 w-11') !!}</span>
        <div id="dnav-search" data-dnav-panel hidden class="absolute inset-x-0 top-full z-10 mt-0.5 border-b-2 border-navy bg-paper shadow-[0_6px_0_rgb(19_33_44/0.12)]">
            <form method="GET" action="{{ Url::to('/search') }}" role="search" class="mx-auto flex max-w-[1320px] items-center gap-3 px-5 py-4">
                <label for="dnav-q2" class="sr-only">{{ __('খুঁজুন') }}</label>
                <input id="dnav-q2" name="q" type="search" data-dnav-q placeholder="{{ $dnSearchWords }}" class="h-12 min-w-0 flex-1 rounded-full border-2 border-navy bg-white px-5 text-lg outline-none focus:ring-0">
                @if ($hpEnglish ?? false)<input type="hidden" name="en" value="1">@endif
                <button class="h-12 flex-none rounded-full bg-navy px-6 font-bold text-white">{{ __('খুঁজুন') }}</button>
            </form>
        </div>
        {{-- D487: the language link from 1024px (under it: in the "আরও" panel) --}}
        <div class="hidden lg:block">@include('partials.doors.lang', ['langWhere' => 'header'])</div>
        @if ($dnAcct)
            <a href="{{ Url::to('/account') }}" class="{{ $dnNoJs }} flex h-11 flex-none items-center gap-2 rounded-full border-2 border-navy bg-white pl-1 pr-1 font-bold hover:bg-peach-light" aria-label="{{ __('আমার হাতপাখা') }}">{!! $dnAvatar('h-8 w-8') !!}</a>
            <button type="button" id="dnav-account-btn" data-dnav-item data-dnav-trigger aria-expanded="false" aria-controls="dnav-account" aria-label="{{ __('আমার হাতপাখা') }}"
                class="group {{ $dnJsOnly }} h-11 flex-none items-center gap-2 rounded-full border-2 border-navy bg-white pl-1 pr-3 font-bold hover:bg-peach-light aria-expanded:bg-navy aria-expanded:text-white {{ request()->is('account*') ? 'shadow-[inset_0_-3px_0_#CB1B32]' : '' }}">
                {!! $dnAvatar('h-8 w-8') !!}<span class="hidden whitespace-nowrap xl:inline" aria-hidden="true">{{ __('আমার হাতপাখা') }}</span>{!! $dnCaret !!}   {{-- D492: the words are back where the row has room (1280px up) --}}
            </button>
            @include('partials.desk-nav.account')
        @else
            <a href="{{ Url::to('/login') }}" class="flex h-11 flex-none items-center whitespace-nowrap rounded-full border-2 border-navy bg-white px-3 font-bold hover:bg-peach-light lg:px-4">{{ __('সাইন ইন') }}</a>
        @endif
        @unless ($dnPrintable)
        <a href="{{ Url::to('/submit') }}" class="flex h-11 flex-none items-center whitespace-nowrap rounded-full border-2 border-navy bg-red px-3 font-bold text-white shadow-[4px_4px_0_#13212C] lg:px-5">{{ __('লেখা পাঠান') }}</a>
        @endunless
    </div>
</div>
@unless ($dnEnglish)
{{-- row 2: the door bar. All six doors from 1024px; under it পড়ুন, লেখা ও আড্ডা, খেলুন and "আরও" (the other three together) --}}
<nav aria-label="{{ __('প্রধান মেনু') }}" data-dnav-bar data-dnav-doors class="border-t border-navy">
    <div data-dnav-row="2" class="mx-auto flex h-[3.25rem] max-w-[1320px] items-center gap-1 px-5 lg:gap-2 [&>.dn-item:nth-child(-n+2)]:-ml-3 xl:[&>.dn-item:nth-child(-n+2)]:-ml-3.5">
        {!! $dnBar(false) !!}
    </div>
        @include('partials.desk-nav.porun')
        @include('partials.desk-nav.likhun')
        @include('partials.desk-nav.door', ['doorKey' => 'play', 'doorSub' => false])
        {{-- the other three doors: one panel each from 1024px (its own button), all three together under "আরও" below that --}}
        <div id="dnav-rest" data-dnav-panel hidden class="absolute inset-x-0 top-full z-10 mt-0.5 overflow-y-auto overscroll-contain border-b-2 border-navy bg-paper text-navy shadow-[0_6px_0_rgb(19_33_44/0.12)]">
            <div class="dn-rest">
                @foreach (['learn', 'make', 'kids'] as $dnKey)
                    @include('partials.desk-nav.door', ['doorKey' => $dnKey, 'doorSub' => true])
                @endforeach
            </div>
            {{-- under 1024px the header has no room for the language link: it is here --}}
            <p class="dn-rest-foot lg:hidden">@include('partials.doors.lang', ['langWhere' => 'panel'])</p>
        </div>
    </nav>
@endunless
</div>

{{-- the small bar: once the header has scrolled away, it slides in when the reader scrolls up (on a piece only after a deliberate
     scroll up), and away again on the way down. Fixed, so nothing on the page moves. The same menus open under it. --}}
<div data-dnav-compact inert aria-hidden="true" class="fixed inset-x-0 top-0 z-20 hidden h-14 -translate-y-full border-b-2 border-navy bg-paper transition-transform duration-200 ease-out motion-reduce:transition-none data-[shown]:translate-y-0 md:block">
    <div class="mx-auto flex h-full max-w-[1320px] items-center gap-3 px-5 lg:gap-5">
        <a href="{{ $hpLogoHref }}" class="relative flex-none" aria-label="{{ $hpLogoLabel }}" data-logo><img src="{{ asset('images/logo-wordmark.png') }}" alt="Hatpakha" width="367" height="90" class="h-7 w-auto"><span class="absolute -right-3 top-0 text-[10px] font-bold leading-none" aria-hidden="true">™</span></a>
        @if ($dnEnglish)
            <nav aria-label="Hatpakha" data-dnav-bar class="flex min-w-0 items-center gap-0.5 lg:gap-1 [&_.dn-item]:h-10">
                @if ($dnGames)<a href="{{ Url::to('/khela/aaj') }}#tak-english" data-dnav-games class="{{ $dnItem }}">Games</a>@endif
                <a href="{{ \App\Support\Printables::url() }}" data-dnav-item class="{{ $dnItem }}">Free printables</a>
                <a href="{{ Url::to('/explore') }}" class="{{ $dnItem }} {{ $dnNoJs }}">All of Hatpakha</a>
                <button type="button" data-dnav-item data-dnav-trigger aria-expanded="false" aria-controls="dnav-all-en" class="{{ $dnItem }} {{ $dnJsOnly }}">All of Hatpakha{!! $dnCaret !!}</button>
            </nav>
        @else
        <nav aria-label="{{ __('প্রধান মেনু') }}" data-dnav-bar class="flex min-w-0 items-center gap-0.5 xl:gap-1 [&_.dn-item]:h-10 [&_.dn-item]:px-2.5 [&_.dn-item]:text-[17px]">
            {!! $dnBar(true) !!}
        </nav>
        @endif
        <div class="ml-auto flex flex-none items-center gap-2">
            {!! $dnSearch('h-11 w-11') !!}
            @if ($dnAcct)
                <a href="{{ Url::to('/account') }}" class="{{ $dnNoJs }} flex-none" aria-label="{{ __('আমার হাতপাখা') }}">{!! $dnAvatar('h-9 w-9') !!}</a>
                <button type="button" data-dnav-item data-dnav-trigger aria-expanded="false" aria-controls="dnav-account" aria-label="{{ __('আমার হাতপাখা') }}" class="{{ $dnJsOnly }} h-10 w-10 flex-none items-center justify-center rounded-full aria-expanded:bg-navy">{!! $dnAvatar('h-9 w-9') !!}</button>
            @else
                <a href="{{ Url::to('/login') }}" class="{{ $dnEnglish ? 'flex' : 'hidden xl:flex' }} h-[2.375rem] flex-none items-center whitespace-nowrap rounded-full border-2 border-navy bg-white px-4 font-bold hover:bg-peach-light">{{ __('সাইন ইন') }}</a>
            @endif
            @unless ($dnPrintable)
            <a href="{{ Url::to('/submit') }}" class="{{ $dnEnglish ? 'flex' : 'hidden xl:flex' }} h-[2.375rem] flex-none items-center whitespace-nowrap rounded-full bg-red px-4 font-bold text-white">{{ __('লেখা পাঠান') }}</a>   {{-- D492: with six doors in the small bar, the two buttons show from 1280px --}}
            @endunless
        </div>
    </div>
</div>
