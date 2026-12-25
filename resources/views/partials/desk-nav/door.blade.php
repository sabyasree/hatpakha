{{-- D487: the panel of one door in the computer's header (খেলুন, জানুন ও শিখুন, টুলস ও ছাপার পাতা, ছোটদের জন্য): three or four link
     groups from App\Support\DoorsMenu, one live item on the right where a real one exists, and the door's own last line (Doors::ALL_LINK) to its hub.
     $doorKey: the door; $doorSub: true when it sits inside the "আরও" panel (#dnav-rest) with the other two.
     A disclosure region, not a menu: plain lists of links. Layout: resources/css/doors.css. --}}
@php
    $dd = collect(\App\Support\Doors::list())->firstWhere('key', $doorKey);
    $ddGroups = \App\Support\DoorsMenu::groups($doorKey);
    $ddLive = \App\Support\DoorsMenu::liveItem($doorKey);
    $ddHead = 'mb-1.5 border-b-2 border-navy pb-2 text-sm font-extrabold text-ink2';
    $ddLink = 'flex min-h-11 items-center border-b border-rule py-1 text-[17px] font-semibold leading-snug last:border-b-0 hover:text-red';
@endphp
<section id="dnav-door-{{ $doorKey }}" aria-labelledby="dnav-door-{{ $doorKey }}-h"
    @if ($doorSub) data-dnav-sub class="dn-door"
    @else data-dnav-panel hidden class="dn-door absolute inset-x-0 top-full z-10 mt-0.5 overflow-y-auto overscroll-contain border-b-2 border-navy bg-paper text-navy shadow-[0_6px_0_rgb(19_33_44/0.12)]" @endif>
    <div class="dn-door-in">
        <p id="dnav-door-{{ $doorKey }}-h" class="dn-door-name"><a href="{{ $dd['url'] }}" class="hover:text-red">{{ __($dd['name']) }}</a></p>
        <div class="dn-door-grid dn-cols-{{ count($ddGroups) }} {{ $ddLive ? 'dn-has-live' : '' }}">
            @foreach ($ddGroups as [$ddName, $ddLinks])
                <div>
                    <p class="{{ $ddHead }}" @if (preg_match('/^[\x20-\x7e]+$/', $ddName)) lang="en" @endif>{{ __($ddName) }}</p>
                    <ul aria-label="{{ __($ddName) }}">
                        @foreach ($ddLinks as [$ddText, $ddHref, $ddLang])
                            <li><a href="{{ $ddHref }}" @if ($ddLang === 'en') lang="en" @endif class="{{ $ddLink }}">{{ $ddLang === 'en' ? $ddText : __($ddText) }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
            @if ($ddLive)
                <a href="{{ $ddLive['url'] }}" data-door-live="{{ $doorKey }}" class="dn-live">
                    <span class="block text-[13px] font-extrabold text-peach">{{ __($ddLive['kicker']) }}</span>
                    <span class="mt-1 block text-xl font-extrabold leading-tight" @if ($ddLive['lang'] === 'en') lang="en" @endif>{{ $ddLive['title'] }}</span>
                    @if (filled($ddLive['sub']))<span class="mt-1 block text-sm">{{ $ddLive['sub'] }}</span>@endif
                    <span class="mt-2 block font-bold underline underline-offset-2" aria-hidden="true">{{ __('দেখুন') }} →</span>
                </a>
            @endif
        </div>
        <p class="dn-door-all"><a href="{{ $dd['url'] }}" class="inline-flex min-h-11 items-center font-extrabold text-red hover:underline">{{ __($dd['all']) }} →</a></p>
    </div>
</section>
