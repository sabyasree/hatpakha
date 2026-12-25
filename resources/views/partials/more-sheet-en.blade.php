{{-- D484 (UX review 2026-12-24): the phone's "All" sheet (D487; it was "More") on an English page: search, what is in season, the families
     the bottom bar does not reach in one tap, and the way to the Bengali magazine. Built from App\Support\EnglishMenu,
     so it never disagrees with the menu under the header. The same build and behaviour as the Bengali sheet
     (partials/more-sheet; resources/js/app.js opens and closes it): ✕, the dim area, Esc, the phone's back, or "More". --}}
@php
    $enSeason = (array) rescue(fn () => \App\Support\KidsHub::seasonal(now('America/New_York')), [], false);
    $enRows = \App\Support\EnglishMenu::phoneSheet();
@endphp
<div data-sheet="more" data-more-sheet hidden class="md:hidden" lang="en">
    <button type="button" data-sheet-close class="fixed inset-0 z-30 block h-full w-full cursor-default bg-navy/55" aria-label="Close the menu" tabindex="-1"></button>
    <section id="more-sheet" role="dialog" aria-modal="true" aria-labelledby="more-sheet-h"
        class="fixed inset-x-0 bottom-[calc(4rem+env(safe-area-inset-bottom))] z-[35] flex max-h-[calc(100dvh-9rem-env(safe-area-inset-bottom))] flex-col rounded-t-3xl border-t-2 border-navy bg-paper">
        <div class="flex flex-none items-center justify-between px-4 pb-2 pt-3">
            <p id="more-sheet-h" class="font-display text-2xl font-extrabold">All of Hatpakha</p>
            <button type="button" data-sheet-close class="flex h-11 w-11 items-center justify-center rounded-full border-2 border-navy bg-white text-lg font-extrabold" aria-label="Close">✕</button>
        </div>
        <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-4 pb-5">
            {{-- D487: the six doors in English (App\Support\Doors), each to its front page; /explore/ lists what is behind each --}}
            <ul class="dn-tiles" data-door-tiles aria-label="The six doors of Hatpakha">
                @foreach (\App\Support\KidsDoor::doors(\App\Support\Doors::list('en')) as $enDoor)   {{-- D488: on a kids page, Kids and Make & print first --}}
                    <li class="dn-tile"><a href="{{ $enDoor['url'] }}" class="flex min-h-[4.5rem] flex-col justify-center gap-0.5 rounded-[0.875rem] px-3 py-2 hover:bg-peach-light"><span class="dn-tile-name">{{ $enDoor['name'] }}</span><span class="dn-tile-line">{{ $enDoor['line'] }}</span></a></li>
                @endforeach
            </ul>
            <form method="GET" action="{{ \App\Support\Url::to('/search') }}" role="search" class="mt-3 flex min-h-12 items-center gap-2 rounded-2xl border-2 border-navy bg-white px-3">
                <svg class="h-5 w-5 flex-none text-ink2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
                <label for="more-q" class="sr-only">Search</label>
                <input id="more-q" name="q" type="search" enterkeyhint="search" placeholder="{{ request()->is('khela/*', 'first-lines', 'first-lines/*') ? 'Search games and printables' : 'Search printables' }}" class="min-w-0 flex-1 border-0 bg-transparent py-2 text-base outline-none focus:ring-0">
                <input type="hidden" name="en" value="1">
            </form>
            @if ($enSeason)
                <p class="mt-4 text-sm font-bold text-ink2" id="more-season-h">Coming up</p>
                <ul class="mt-1 flex flex-wrap gap-1.5" aria-labelledby="more-season-h">
                    @foreach ($enSeason as $enIt)
                        <li><a href="{{ $enIt['url'] }}" class="inline-flex min-h-11 items-center rounded-full bg-peach-light px-3.5 text-[15px] font-bold">{{ $enIt['label'] }}</a></li>
                    @endforeach
                </ul>
            @endif
            <ul class="mt-3">
                @foreach ($enRows as [$enName, $enLine, $enHref])
                    <li><a href="{{ $enHref }}" class="flex min-h-14 items-center gap-3 border-b border-rule px-1 py-2 hover:bg-peach-light">
                        <span class="min-w-0 flex-1 text-lg font-bold">{{ $enName }}@if ($enLine)<span class="block text-sm font-medium text-ink2">{{ $enLine }}</span>@endif</span><span class="text-ink2" aria-hidden="true">›</span></a></li>
                @endforeach
                <li><a href="{{ \App\Support\Url::to(auth()->check() ? '/account' : '/login') }}" class="flex min-h-14 items-center gap-3 border-b border-rule px-1 py-2 hover:bg-peach-light">
                    <span class="min-w-0 flex-1 text-lg font-bold">{{ auth()->check() ? 'My account' : 'Sign in' }}</span><span class="text-ink2" aria-hidden="true">›</span></a></li>
                <li><a href="{{ \App\Support\Url::to('/contact-us') }}" class="flex min-h-14 items-center gap-3 px-1 py-2 hover:bg-peach-light">
                    <span class="min-w-0 flex-1 text-lg font-bold">Help and contact</span><span class="text-ink2" aria-hidden="true">›</span></a></li>
            {{-- the language entry, as on every English page: to the Bengali magazine (NavigationFlowTest). D487: a full row, not a small line --}}
            <li class="border-t border-rule">@include('partials.language-switch', ['class' => 'flex min-h-14 items-center gap-2 px-1 py-2 text-lg font-bold hover:bg-peach-light'])</li>
            </ul>
        </div>
    </section>
</div>
