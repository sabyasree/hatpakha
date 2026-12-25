{{-- THE BANNER (D242, redrawn for the six doors, D487). The fan and the open book stay as they were; five turns, one for
     the site as a whole and one for each thing people do here. Each turn has its own words, its own two buttons (real
     links) and its own things rising out of the book: pages, a pen and a written sheet, letter tiles, the letters
     অ আ ক খ, printed sheets. Drawn by the page itself: no image files, no library.
     Rules (the three UX reviews, SPEC decisions 6 to 8):
       - the <h1> is the searched words "বাংলা অনলাইন সাহিত্য পত্রিকা" (D406), the start of the proof line; it never turns
       - the five slides sit in ONE grid cell, so the banner is the same height on every turn
       - a slide that is not showing is inert and hidden from screen readers; nothing is announced while it turns
       - the pause button comes first, then five dot buttons (44px to tap); they are the way to turn without a swipe
       - it turns every 7 seconds and stops for good on pause, a dot, a swipe, focus coming in, a hidden tab, or after
         one full round (resources/js/home-banner.js, rules in banner-turns.js); with "reduce motion" or without
         scripts it is turn 1, still
       - words on the blue are navy only. The look is in resources/css/platform.css. --}}
@php
    $U = fn (string $p) => \App\Support\Url::to($p);
    $hpDoors = collect(\App\Support\Doors::list())->keyBy('key');
    $hpTurns = [
        ['pages', 'হাতপাখা', 'বাংলা ভাষার', 'নতুন হাওয়া', 'পড়ুন, লিখুন, খেলুন, শিখুন: বাংলায়, এক জায়গায়।',
            ['ঘুরে দেখুন', '#ja-ache'], ['আজ হাতপাখায়', '#aaj']],
        ['pen', 'পড়ুন ও লিখুন', 'পড়ুন মন খুলে,', 'লিখুন প্রাণ খুলে', \App\Support\Bn::moreThan((int) $counts['pieces']).' গল্প-কবিতা পড়ুন। প্রকাশ করুন নিজের লেখা।',
            ['পড়া শুরু করুন', $hpDoors['read']['url']], ['লেখা পাঠান', $hpDoors['write']['url']]],
        ['tiles', 'খেলুন', 'শব্দ নিয়ে', 'খেলুন রোজ', 'শব্দজব্দ, ধাঁধা আর বুদ্ধির খেলা। রোজ নতুন।',
            ['এখনই খেলুন', $U('/khela')], ['সব খেলা', $hpDoors['play']['url']]],
        ['abc', 'শিখুন', 'বাংলা শিখুন,', 'শেখান ছোটদের', 'অক্ষর থেকে গল্প, ধাপে ধাপে বাংলা শেখা।',
            ['শেখা শুরু করুন', \App\Support\LearnCourse::url()], ['ছোটদের জন্য', $hpDoors['kids']['url']]],
        ['sheets', 'বানিয়ে ছাপুন', 'নিজের হাতে,', 'নিজের মতো', 'নিমন্ত্রণপত্র, ক্যালেন্ডার আর ছাপার পাতা বানিয়ে নিন।',
            ['বানানো শুরু করুন', \App\Support\Tools::url('bangla-invitation-card')], ['সব টুলস', $hpDoors['make']['url']]],
    ];
    $hpN = \App\Support\Bn::num((string) count($hpTurns));
    // the fan: sixteen blades, each with its angle and when it opens (the middle ones first)
    $hpBlades = array_map(fn (int $b) => [-84.375 + 11.25 * $b, round(0.006 + 0.012 * floor(abs(-84.375 + 11.25 * $b) / 11.25), 3)], range(0, 15));
@endphp
<section class="hp" data-hero data-turn="0" aria-labelledby="hp-h1">
    <div class="hp-stage">
        <div class="halftone absolute inset-0" aria-hidden="true"></div>
        <div class="hp-in">
            <p class="hp-sticker">বাংলার নিজের ঠিকানা · ২০১২ থেকে</p>
            {{-- first in the tab order: stop it, or turn it by hand --}}
            <div class="hp-ctl" role="group" aria-label="ব্যানারের পাতা" data-hero-ctl>
                <button type="button" class="hp-pause" data-hero-pause aria-pressed="false" aria-label="ব্যানার থামান"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path class="hp-i-pause" d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z" fill="currentColor"/><path class="hp-i-play" d="M8 5v14l11-7z" fill="currentColor"/></svg></button>
                @foreach ($hpTurns as $i => $t)
                    <button type="button" class="hp-dot" data-hero-dot="{{ $i }}" aria-label="{{ \App\Support\Bn::num((string) ($i + 1)) }} / {{ $hpN }}: {{ $t[1] }}" @if ($i === 0) aria-current="true" @endif><span aria-hidden="true"></span></button>
                @endforeach
            </div>
            <div class="hp-slides">
                @foreach ($hpTurns as $i => $t)
                    <div class="hp-slide{{ $i === 0 ? ' is-on' : '' }}" data-hero-slide="{{ $i }}" @if ($i > 0) inert aria-hidden="true" @endif>
                        <p class="hp-head"><b class="l1">{{ $t[2] }}</b> <b class="l2">{{ $t[3] }}</b></p>
                        <p class="hp-say">{{ $t[4] }}</p>
                        <p class="hp-go"><a href="{{ $t[5][1] }}" class="hp-btn hp-btn-red">{{ $t[5][0] }}</a><a href="{{ $t[6][1] }}" class="hp-btn hp-btn-navy">{{ $t[6][0] }}</a></p>
                    </div>
                @endforeach
            </div>
        </div>
        {{-- D492 (owner: "the banner right side image went too far"): the scene sits in a box of the page's own width, so on a wide
             screen its right edge is the content's right edge; the blue and the dots still run to both sides --}}
        <div class="hp-scene-box" data-hero-scene>
        <svg class="hp-scene" viewBox="130 80 690 580" aria-hidden="true" focusable="false">
<g class="book"><polygon points="152,652 480,640 808,652 808,662 152,662" fill="#CB1B32" stroke="#13212C" stroke-width="2" stroke-linejoin="round"/><polygon points="160,642 480,630 800,642 800,652 480,640 160,652" fill="#FBEBD8" stroke="#13212C" stroke-width="2" stroke-linejoin="round"/><polygon points="176,566 480,552 480,630 160,642" fill="#FFFBF4" stroke="#13212C" stroke-width="2" stroke-linejoin="round"/><path d="M200 584 L440 574" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/><path d="M200 599 L440 589" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/><path d="M200 614 L440 604" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/><path d="M200 629 L440 619" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/><polygon points="480,552 784,566 800,642 480,630" fill="#FFFBF4" stroke="#13212C" stroke-width="2" stroke-linejoin="round"/><path d="M520 574 L760 584" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/><path d="M520 589 L760 599" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/><path d="M520 604 L760 614" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/><path d="M520 619 L760 629" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/><path d="M480 552V630" stroke="#13212C" stroke-width="2"/><polygon points="474,630 486,630 486,656 480,650 474,656" fill="#CB1B32" stroke="#13212C" stroke-width="2" stroke-linejoin="round"/></g>
<g class="pop"><g class="rock">@foreach ($hpBlades as $b => [$a, $bd])<polygon class="blade" points="469,484 491,484 511,278 449,278" fill="{{ $b % 2 ? '#F08D90' : '#CB1B32' }}" stroke="#13212C" stroke-width="2" stroke-linejoin="round" style="--a:{{ $a }}deg;--bd:{{ $bd }}"/>@endforeach<path d="M368 596 A112 112 0 0 1 592 596 Z" fill="#EFC08D" stroke="#13212C" stroke-width="2" stroke-linejoin="round"/></g></g>
{{-- turn 1: pages --}}
<g class="fx fx0">
<g class="fly" style="--d:1"><g transform="translate(330 215) rotate(-14)"><g class="bob" style="--t:6s"><rect x="-26" y="-36" width="64" height="84" rx="3" fill="#13212C"/><rect x="-32" y="-42" width="64" height="84" rx="3" fill="#FFFBF4" stroke="#13212C" stroke-width="2" stroke-linejoin="round"/><path d="M-22 -28H22" stroke="#CB1B32" stroke-width="3" stroke-linecap="round"/><path d="M-22 -12H22" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/><path d="M-22 1H22" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/><path d="M-22 14H22" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/><path d="M-22 27H6" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/></g></g></g>
<g class="fly" style="--d:2"><g transform="translate(505 130) rotate(9)"><g class="bob" style="--t:7s"><rect x="-26" y="-36" width="64" height="84" rx="3" fill="#13212C"/><rect x="-32" y="-42" width="64" height="84" rx="3" fill="#FFFBF4" stroke="#13212C" stroke-width="2" stroke-linejoin="round"/><path d="M-22 -28H22" stroke="#CB1B32" stroke-width="3" stroke-linecap="round"/><path d="M-22 -12H22" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/><path d="M-22 1H22" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/><path d="M-22 14H22" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/><path d="M-22 27H6" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/></g></g></g>
<g class="fly" style="--d:3"><g transform="translate(660 210) rotate(-6)"><g class="bob" style="--t:8s"><rect x="-26" y="-36" width="64" height="84" rx="3" fill="#13212C"/><rect x="-32" y="-42" width="64" height="84" rx="3" fill="#FFFBF4" stroke="#13212C" stroke-width="2" stroke-linejoin="round"/><path d="M-22 -28H22" stroke="#CB1B32" stroke-width="3" stroke-linecap="round"/><path d="M-22 -12H22" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/><path d="M-22 1H22" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/><path d="M-22 14H22" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/><path d="M-22 27H6" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/></g></g></g>
</g>
{{-- turn 2: a pen and a written sheet --}}
<g class="fx fx1">
<g class="fly" style="--d:1"><g transform="translate(362 268) rotate(48) scale(.72)"><g class="bob" style="--t:7s"><rect x="-11" y="-262" width="34" height="190" rx="6" fill="#13212C"/><rect x="-17" y="-266" width="34" height="190" rx="6" fill="#CB1B32" stroke="#13212C" stroke-width="2" stroke-linejoin="round"/><rect x="-17" y="-150" width="34" height="14" fill="#EFC08D" stroke="#13212C" stroke-width="2" stroke-linejoin="round"/><polygon points="-11,-40 11,-40 17,-76 -17,-76" fill="#13212C" stroke="#13212C" stroke-width="2" stroke-linejoin="round"/><polygon points="-11,-40 11,-40 0,0" fill="#EFC08D" stroke="#13212C" stroke-width="2" stroke-linejoin="round"/><path d="M0 -30V-4" stroke="#13212C" stroke-width="2"/></g></g></g>
<g class="fly" style="--d:3"><g transform="translate(640 182) rotate(8)"><g class="bob" style="--t:6s"><rect x="-49" y="-66" width="110" height="144" rx="5" fill="#13212C"/><rect x="-55" y="-72" width="110" height="144" rx="5" fill="#FFFBF4" stroke="#13212C" stroke-width="2" stroke-linejoin="round"/><path d="M-38 -50H22" stroke="#13212C" stroke-width="7" stroke-linecap="round"/><path d="M-38 -26H38M-38 -6H38M-38 14H38M-38 34H38" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/><path d="M-38 -28c8 -9 12 6 20 -2s10 6 18 -1 10 5 16 0M-38 -8c8 -9 12 6 20 -2s10 6 18 -1M-38 12c8 -9 12 6 20 -2s10 6 18 -1 10 5 20 0" fill="none" stroke="#13212C" stroke-width="2.5" stroke-linecap="round"/><path d="M-38 54H-4" stroke="#CB1B32" stroke-width="3" stroke-linecap="round"/></g></g></g>
</g>
{{-- turn 3: letter tiles --}}
<g class="fx fx2">
@foreach ([[330, 222, -12, 'শ', 0], [452, 140, 6, 'ব্দ', 0], [575, 150, -5, '?', 1], [668, 232, 11, 'খে', 0]] as $k => [$x, $y, $r, $ch, $red])
<g class="fly" style="--d:{{ $k + 1 }}"><g transform="translate({{ $x }} {{ $y }}) rotate({{ $r }})"><g class="bob" style="--t:{{ 6 + $k }}s"><rect x="-33" y="-35" width="78" height="82" rx="15" fill="#13212C"/><rect x="-39" y="-41" width="78" height="82" rx="15" fill="{{ $red ? '#CB1B32' : '#FFFFFF' }}" stroke="#13212C" stroke-width="3" stroke-linejoin="round"/><text x="0" y="16" text-anchor="middle" class="hp-tile-t" fill="{{ $red ? '#FFFFFF' : '#13212C' }}">{{ $ch }}</text></g></g></g>
@endforeach
</g>
{{-- turn 4: the letters অ আ ক খ --}}
<g class="fx fx3">
@foreach ([[330, 240, -10, 'অ'], [455, 172, 5, 'আ'], [580, 180, -4, 'ক'], [676, 262, 10, 'খ']] as $k => [$x, $y, $r, $ch])
<g class="fly" style="--d:{{ $k + 1 }}"><g transform="translate({{ $x }} {{ $y }}) rotate({{ $r }})"><g class="bob" style="--t:{{ 6 + $k }}s"><text x="0" y="0" text-anchor="middle" class="hp-abc-t">{{ $ch }}</text></g></g></g>
@endforeach
</g>
{{-- turn 5: printed sheets (a card, a calendar, a ruled sheet) --}}
<g class="fx fx4">
<g class="fly" style="--d:1"><g transform="translate(345 208) rotate(-12)"><g class="bob" style="--t:6s"><rect x="-44" y="-58" width="100" height="128" rx="5" fill="#13212C"/><rect x="-50" y="-64" width="100" height="128" rx="5" fill="#FFFBF4" stroke="#13212C" stroke-width="2" stroke-linejoin="round"/><rect x="-40" y="-54" width="80" height="108" rx="3" fill="none" stroke="#CB1B32" stroke-width="2"/><path d="M-22 -4 A22 22 0 0 1 22 -4 Z" fill="#F08D90" stroke="#13212C" stroke-width="2" stroke-linejoin="round"/><path d="M-26 14H26" stroke="#13212C" stroke-width="5" stroke-linecap="round"/><path d="M-18 30H18M-12 42H12" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/></g></g></g>
<g class="fly" style="--d:2"><g transform="translate(505 138) rotate(4)"><g class="bob" style="--t:7s"><rect x="-49" y="-58" width="110" height="128" rx="5" fill="#13212C"/><rect x="-55" y="-64" width="110" height="128" rx="5" fill="#FFFBF4" stroke="#13212C" stroke-width="2" stroke-linejoin="round"/><rect x="-55" y="-64" width="110" height="30" rx="5" fill="#CB1B32" stroke="#13212C" stroke-width="2" stroke-linejoin="round"/><path d="M-55 -10H55M-55 14H55M-55 38H55M-28 -34V64M0 -34V64M28 -34V64" stroke="#13212C" stroke-width="1.5"/><rect x="2" y="16" width="24" height="20" fill="#EFC08D"/></g></g></g>
<g class="fly" style="--d:3"><g transform="translate(662 214) rotate(12)"><g class="bob" style="--t:8s"><rect x="-44" y="-58" width="100" height="128" rx="5" fill="#13212C"/><rect x="-50" y="-64" width="100" height="128" rx="5" fill="#FFFBF4" stroke="#13212C" stroke-width="2" stroke-linejoin="round"/><path d="M-34 -44H10" stroke="#13212C" stroke-width="7" stroke-linecap="round"/><path d="M-34 -20H34M-34 -2H34M-34 16H34M-34 34H34M-34 52H8" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/></g></g></g>
</g>
<g class="turn"><polygon points="480,552 784,566 800,642 480,630" fill="#FFFBF4" stroke="#13212C" stroke-width="2" stroke-linejoin="round"/><path d="M520 574 L760 584" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/><path d="M520 589 L760 599" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/><path d="M520 604 L760 614" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/><path d="M520 619 L760 629" stroke="#EFC08D" stroke-width="3" stroke-linecap="round"/></g>
        </svg>
        </div>
    </div>
    {{-- the proof line: what it is (the page's one heading, D406), then the live numbers --}}
    <div class="hp-proof"><div class="hp-proof-in"><h1 id="hp-h1" class="hp-h1">বাংলা অনলাইন সাহিত্য পত্রিকা</h1> <span>· ISSN 2321-3035 · {{ \App\Support\Bn::num($counts['writers']) }} জন লেখক, {{ \App\Support\Bn::num($counts['pieces']) }}টি লেখা · পড়া ও লেখা প্রকাশ বিনামূল্যে</span></div></div>
</section>
