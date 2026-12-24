{{-- The computer's navigation (owner, 2026-12-02: "ok with these, build all of it"; boards DNav1–DNav4), md and up. Phones keep
     their own header and the bottom bar (D369). Logo, then পড়ুন ▾ · লিখুন ▾ · খেলা · আরও ▾ at every width; search, the account and
     the red "লেখা পাঠান" on the right. The menus are disclosure buttons (aria-expanded), opened by a click or a key, never by
     hovering; their links are in the page (hidden until opened) so search engines see them. Without JavaScript each button is a
     plain link instead (the .hp-js class on <html> swaps them). Behaviour: resources/js/desk-nav.js.
     Needs from the layout: $menu (Section::menu()), $hpReading, $hpGameDot, $hpIssue.
     2026-12-22: between 768px and 1024px the items, the gaps and the two buttons take a little less side room: with the English
     labels ("More", "Sign in", "Send writing") the last menu item ran under the search icon up to about 790px. --}}
@php
    use App\Support\Url;
    // D484 (UX review 2026-12-24): on an English page the magazine's menus are one link, the search box names what it
    // finds there, and a printable page has no "Send writing" (the layout sets $hpEnglish and $hpOwnEnNav)
    $dnEnglish = (bool) ($hpEnglish ?? false);
    $dnPrintable = (bool) ($hpOwnEnNav ?? false);
    $dnSearchWords = $dnEnglish ? 'Search printables' : __('লেখা, লেখক বা বিষয় খুঁজুন');
    $dnMe = auth()->user();
    $dnAcct = $dnMe ? \App\Support\AccountMenu::for($dnMe) : null;
    // one top item: a pill; open = navy with white text; the reading pages underline পড়ুন in red
    $dnItem = 'group flex h-11 flex-none items-center gap-1.5 whitespace-nowrap rounded-full px-2 text-lg font-bold hover:bg-peach-light lg:px-3.5 aria-expanded:bg-navy aria-expanded:text-white aria-[current]:rounded-none aria-[current]:shadow-[inset_0_-3px_0_#CB1B32] aria-expanded:aria-[current]:rounded-full aria-expanded:aria-[current]:shadow-none';
    $dnJsOnly = 'hidden [.hp-js_&]:flex';   // a button that only works with JavaScript
    $dnNoJs = '[.hp-js_&]:hidden';           // its plain link for a browser without
    $dnCaret = '<svg class="h-3 w-3 flex-none transition-transform group-aria-expanded:rotate-180 motion-reduce:transition-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>';
    $dnSearchIcon = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>';
    $dnAvatar = fn (string $size) => $dnAcct ? ($dnAcct['avatar']
        ? '<img src="'.e($dnAcct['avatar']).'" alt="" class="'.$size.' flex-none rounded-full border-2 border-navy object-cover">'
        : '<span class="flex '.$size.' flex-none items-center justify-center rounded-full border-2 border-navy bg-sky font-extrabold text-navy" aria-hidden="true">'.e($dnAcct['initial']).'</span>') : '';
    // where each menu leads without JavaScript
    $dnFallback = ['porun' => Url::to('/archive'), 'likhun' => Url::to('/golpo-kobita-likhun'), 'aro' => Url::to('/hatpakhay-ki-ache')];
    $dnLabels = ['porun' => __('পড়ুন'), 'likhun' => __('লিখুন'), 'aro' => __('আরও')];
    $dnGame = function (bool $compact) use ($dnItem, $hpGameDot) {
        $on = request()->is('khela*');

        return '<a href="'.e(Url::to('/khela/aaj')).'" data-dnav-item class="relative '.$dnItem.'"'.($on ? ' aria-current="page"' : '').'>'.e(__('খেলা'))
            .($hpGameDot ? '<span data-game-dot class="h-2 w-2 flex-none rounded-full bg-red" aria-hidden="true"></span><span class="sr-only">'.e(__('আজকের খেলা বাকি')).'</span>' : '').'</a>';
    };
    $dnTrigger = fn (string $k, bool $compact) => '<a href="'.e($dnFallback[$k]).'" class="'.$dnItem.' '.$dnNoJs.'">'.e($dnLabels[$k])
        // "More" alone tells a search engine or a screen reader nothing: name where it leads
        .($k === 'aro' ? '<span class="sr-only"> — '.e(__('হাতপাখায় কী কী আছে')).'</span>' : '').'</a>'
        .'<button type="button" id="dnav-'.$k.'-btn'.($compact ? '-c' : '').'" data-dnav-item data-dnav-trigger aria-expanded="false" aria-controls="dnav-'.$k.'"'
        .($k === 'porun' && $hpReading ? ' aria-current="true"' : '').' class="'.$dnItem.' '.$dnJsOnly.'">'.e($dnLabels[$k]).$dnCaret.'</button>';
@endphp
{{-- the full header: stays where it is at the top of the page --}}
<div data-dnav-full class="mx-auto hidden h-[5.25rem] max-w-[1320px] items-center gap-2 px-5 md:flex lg:gap-6">
    <button type="button" data-back data-app-back hidden aria-label="{{ __('ফিরে যান') }}" class="-mr-2 flex h-11 w-11 flex-none items-center justify-center rounded-full border-2 border-navy bg-paper">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
    </button>
    <a href="{{ url('/') }}/" class="relative flex flex-none flex-col items-end" aria-label="{{ __('হাতপাখা — প্রথম পাতা') }}">
        <img src="{{ asset('images/logo-wordmark.png') }}" alt="Hatpakha" width="367" height="90" class="h-9 w-auto lg:h-12"><span class="absolute -right-3 top-0 text-[10px] font-bold leading-none" aria-hidden="true">™</span>
        <span class="-mt-1 text-[11px] font-bold">ISSN: 2321-3035</span>
    </a>
    @if ($dnEnglish)
        {{-- D484: an English page carries its own English menu under the header; the magazine's menus are one link here --}}
        <nav aria-label="Hatpakha" data-dnav-bar class="flex min-w-0 items-center gap-0.5 lg:gap-1">
            <a href="{{ url('/') }}/" data-dnav-item data-dnav-magazine class="{{ $dnItem }}">Bengali magazine</a>
        </nav>
    @else
    <nav aria-label="{{ __('প্রধান মেনু') }}" data-dnav-bar class="flex min-w-0 items-center gap-0.5 lg:gap-1">
        {!! $dnTrigger('porun', false) !!}
        @include('partials.desk-nav.porun')
        {!! $dnTrigger('likhun', false) !!}
        @include('partials.desk-nav.likhun')
        {!! $dnGame(false) !!}
        {!! $dnTrigger('aro', false) !!}
        @include('partials.desk-nav.aro')
    </nav>
    @endif
    <div class="ml-auto flex flex-none items-center gap-1.5 lg:gap-3">
        <button type="button" data-app-share hidden class="flex h-11 w-11 flex-none items-center justify-center rounded-full hover:bg-peach-light" aria-label="{{ __('শেয়ার') }}">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 8l5-5 5 5"/><path d="M5 13v7h14v-7"/></svg>
        </button>
        {{-- a wide screen shows the search box itself; "/" puts the cursor in it --}}
        <form method="GET" action="{{ Url::to('/search') }}" role="search" class="hidden h-11 w-64 items-center gap-2 rounded-full border-2 border-navy bg-white pl-3.5 pr-2 xl:flex">
            {!! $dnSearchIcon !!}
            <label for="dnav-q" class="sr-only">{{ __('খুঁজুন') }}</label>
            <input id="dnav-q" name="q" type="search" data-dnav-q placeholder="{{ $dnSearchWords }}" class="min-w-0 flex-1 border-0 bg-transparent p-0 text-sm outline-none placeholder:text-ink2 focus:ring-0">
            @if ($hpEnglish ?? false)<input type="hidden" name="en" value="1">@endif
            <kbd class="flex-none rounded-md border-[1.5px] border-rule px-1.5 text-xs text-ink2" aria-hidden="true">/</kbd>
        </form>
        <a href="{{ Url::to('/search') }}{{ ($hpEnglish ?? false) ? '?en=1' : '' }}" data-dnav-item data-dnav-trigger aria-expanded="false" aria-controls="dnav-search" class="flex h-11 w-11 flex-none items-center justify-center rounded-full hover:bg-peach-light aria-expanded:bg-navy aria-expanded:text-white xl:hidden" aria-label="{{ __('খুঁজুন') }}" title="{{ __('খুঁজুন') }}">{!! $dnSearchIcon !!}</a>
        <div id="dnav-search" data-dnav-panel hidden class="absolute inset-x-0 top-full z-10 mt-0.5 border-b-2 border-navy bg-paper shadow-[0_6px_0_rgb(19_33_44/0.12)]">
            <form method="GET" action="{{ Url::to('/search') }}" role="search" class="mx-auto flex max-w-[1320px] items-center gap-3 px-5 py-4">
                <label for="dnav-q2" class="sr-only">{{ __('খুঁজুন') }}</label>
                <input id="dnav-q2" name="q" type="search" placeholder="{{ $dnSearchWords }}" class="h-12 min-w-0 flex-1 rounded-full border-2 border-navy bg-white px-5 text-lg outline-none focus:ring-0">
                @if ($hpEnglish ?? false)<input type="hidden" name="en" value="1">@endif
                <button class="h-12 flex-none rounded-full bg-navy px-6 font-bold text-white">{{ __('খুঁজুন') }}</button>
            </form>
        </div>
        @if ($dnAcct)
            <a href="{{ Url::to('/account') }}" class="{{ $dnNoJs }} flex h-11 flex-none items-center gap-2 rounded-full border-2 border-navy bg-white pl-1 pr-1 font-bold hover:bg-peach-light xl:pr-4">{!! $dnAvatar('h-8 w-8') !!}<span class="hidden xl:inline">{{ __('আমার হাতপাখা') }}</span></a>
            <button type="button" id="dnav-account-btn" data-dnav-item data-dnav-trigger aria-expanded="false" aria-controls="dnav-account" aria-label="{{ __('আমার হাতপাখা') }}"
                class="group {{ $dnJsOnly }} h-11 flex-none items-center gap-2 rounded-full border-2 border-navy bg-white pl-1 pr-3 font-bold hover:bg-peach-light aria-expanded:bg-navy aria-expanded:text-white {{ request()->is('account*') ? 'shadow-[inset_0_-3px_0_#CB1B32]' : '' }}">
                {!! $dnAvatar('h-8 w-8') !!}<span class="hidden xl:inline" aria-hidden="true">{{ __('আমার হাতপাখা') }}</span>{!! $dnCaret !!}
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

{{-- the small bar: once the header has scrolled away, it slides in when the reader scrolls up (on a piece only after a deliberate
     scroll up), and away again on the way down. Fixed, so nothing on the page moves. The same menus open under it. --}}
<div data-dnav-compact inert aria-hidden="true" class="fixed inset-x-0 top-0 z-20 hidden h-14 -translate-y-full border-b-2 border-navy bg-paper transition-transform duration-200 ease-out motion-reduce:transition-none data-[shown]:translate-y-0 md:block">
    <div class="mx-auto flex h-full max-w-[1320px] items-center gap-3 px-5 lg:gap-5">
        <a href="{{ url('/') }}/" class="relative flex-none" aria-label="{{ __('হাতপাখা — প্রথম পাতা') }}"><img src="{{ asset('images/logo-wordmark.png') }}" alt="Hatpakha" width="367" height="90" class="h-7 w-auto"><span class="absolute -right-3 top-0 text-[10px] font-bold leading-none" aria-hidden="true">™</span></a>
        @if ($dnEnglish)
            <nav aria-label="Hatpakha" data-dnav-bar class="flex min-w-0 items-center gap-0.5 lg:gap-1 [&_[data-dnav-item]]:h-10">
                <a href="{{ \App\Support\Printables::url() }}" data-dnav-item class="{{ $dnItem }}">Free printables</a>
                <a href="{{ url('/') }}/" data-dnav-item class="{{ $dnItem }}">Bengali magazine</a>
            </nav>
        @else
        <nav aria-label="{{ __('প্রধান মেনু') }}" data-dnav-bar class="flex min-w-0 items-center gap-0.5 lg:gap-1 [&_[data-dnav-item]]:h-10">
            {!! $dnTrigger('porun', true) !!}
            {!! $dnTrigger('likhun', true) !!}
            {!! $dnGame(true) !!}
            {!! $dnTrigger('aro', true) !!}
        </nav>
        @endif
        <div class="ml-auto flex flex-none items-center gap-2">
            <a href="{{ Url::to('/search') }}{{ ($hpEnglish ?? false) ? '?en=1' : '' }}" data-dnav-item data-dnav-trigger aria-expanded="false" aria-controls="dnav-search" class="flex h-10 w-10 flex-none items-center justify-center rounded-full hover:bg-peach-light aria-expanded:bg-navy aria-expanded:text-white" aria-label="{{ __('খুঁজুন') }}">{!! $dnSearchIcon !!}</a>
            @if ($dnAcct)
                <a href="{{ Url::to('/account') }}" class="{{ $dnNoJs }} flex-none" aria-label="{{ __('আমার হাতপাখা') }}">{!! $dnAvatar('h-9 w-9') !!}</a>
                <button type="button" data-dnav-item data-dnav-trigger aria-expanded="false" aria-controls="dnav-account" aria-label="{{ __('আমার হাতপাখা') }}" class="{{ $dnJsOnly }} h-10 w-10 flex-none items-center justify-center rounded-full aria-expanded:bg-navy">{!! $dnAvatar('h-9 w-9') !!}</button>
            @else
                <a href="{{ Url::to('/login') }}" class="flex h-[2.375rem] flex-none items-center whitespace-nowrap rounded-full border-2 border-navy bg-white px-4 font-bold hover:bg-peach-light">{{ __('সাইন ইন') }}</a>
            @endif
            @unless ($dnPrintable)
            <a href="{{ Url::to('/submit') }}" class="flex h-[2.375rem] flex-none items-center whitespace-nowrap rounded-full bg-red px-4 font-bold text-white">{{ __('লেখা পাঠান') }}</a>
            @endunless
        </div>
    </div>
</div>
