{{-- D177, D243, D328: the games, today's page, the board and playing with others, one tap apart. Eight games no
     longer fit a grid of tabs: the three places on top, every game in a row below that scrolls sideways on a phone
     (the one open is marked and scrolled into view).
     $on: hub | board | social | word | riddle | cross | probad | banan | ekshobde | jal | quiz --}}
@php
    use App\Support\Url;
    $top = ['hub' => ['খেলাঘর', Url::to('/khela/aaj')], 'board' => ['সেরাদের তালিকা', Url::to('/khela/board')], 'social' => ['লড়াই ও দল', Url::to('/khela/lorai')]];
    // D494: one new first item, the খেলাঘর (every game); the rest is where it always was
    // 2026-12-25: it lands on the new games (#notun), not on the closed "সব খেলা" list where no game was in view;
    // "← আজকের খেলা" beside it goes to the top of the same page, the player's own dailies
    // the third value keeps a chip as wide as it is once the Bengali font has come (measured, in em), so the row does not
    // slide sideways when the font arrives (a layout shift on a slow line)
    $games = ['arcade' => ['খেলাঘর', Url::to('/khela/aaj').'#notun', 'min-w-[5.8em]'], 'word' => ['অক্ষর সাজাও', Url::to('/khela'), 'min-w-[6.65em]'], 'riddle' => ['ধাঁধা', Url::to('/khela/dhadha'), 'min-w-[4.3em]'],
        'cross' => ['শব্দজব্দ', \App\Support\WordGame::crosswordUrl(auth()->check() ? 'medium' : 'easy'), 'min-w-[6.1em]'], 'probad' => ['প্রবাদ পূরণ', Url::to('/khela/probad'), 'min-w-[6.8em]']];
    if (\App\Support\WordChoice::open()) {
        $games += ['banan' => ['বানান যাচাই', Url::to('/khela/banan'), 'min-w-[7.65em]'], 'ekshobde' => ['এক কথায় প্রকাশ', Url::to('/khela/ek-shobde'), 'min-w-[9.05em]'], 'jal' => ['অক্ষরজাল', Url::to('/khela/akshorjal'), 'min-w-[7.1em]']];
    }
    $games['quiz'] = ['পত্রিকার কুইজ', Url::to('/khela/quiz'), 'min-w-[8em]'];
@endphp
@if (! in_array($on, ['hub', 'board', 'social'], true))
    {{-- D330 (UX panel): on a game's own page, one slim row, so the game starts above the fold --}}
    <nav aria-label="খেলা" class="mb-3 flex items-center justify-between gap-1 text-[15px] font-bold max-[359px]:flex-wrap min-[400px]:gap-2">
        <a href="{{ $top['hub'][1] }}" class="flex min-h-11 flex-none items-center gap-1 whitespace-nowrap rounded-full border-2 border-navy bg-white px-3 hover:bg-peach-light min-[400px]:px-4"><span aria-hidden="true">←</span> খেলাঘর</a>
        {{-- D507: one name for one place: the games home is "খেলাঘর" here, on its own tab and on its sign ("আজকের খেলা" is the row of the day's games on it) --}}
        <a href="{{ $top['hub'][1] }}#ajker-khela" class="flex min-h-11 items-center whitespace-nowrap px-1 text-sky-night underline min-[400px]:px-2">আজকের খেলা</a>
        <a href="{{ $top['board'][1] }}" class="flex min-h-11 items-center whitespace-nowrap px-1 text-sky-night underline min-[400px]:px-2">সেরাদের তালিকা</a>
    </nav>
    @if ($on === 'word')
        {{-- D499: /khela/ is অক্ষর সাজাও, as it always was; the খেলাঘর (every game) lives at /khela/aaj/. Someone who lands
             here looking for "the games" is told so in one line. --}}
        <a href="{{ $top['hub'][1] }}" class="mb-3 flex min-h-11 items-center justify-between gap-2 rounded-2xl border-2 border-navy bg-sky-light px-3 py-1 text-[15px] font-bold leading-tight" data-arc-door>
            <span><span class="me-1 inline-block -rotate-2 rounded-lg bg-red px-2 py-0.5 text-white">খেলাঘর</span> সব {{ \App\Support\Bn::num((string) count(\App\Support\Arcade::ready())) }}টি খেলা এক জায়গায়</span>
            <span class="flex-none whitespace-nowrap underline">দেখুন →</span>
        </a>
    @endif
    {{-- once a player taps inside the game, the site's bottom bar steps aside (it covered the letter keys) --}}
    <style>html[data-playing] [data-bottom-nav] { display: none; }</style>
    {{-- D507: an older game's page on the grid of the new games' pages: from 1024px the game on the left (the same
         706px column), how to play and the ways on beside it; one column below that, as it always was. Written here
         (not in app.css, which stays the file of before the খেলাঘর). --}}
    <style>@media (min-width: 1024px) { section[data-oldgame] { display: flow-root; max-width: 1320px; padding-inline: 20px; }
        section[data-oldgame] > :not([data-old-side]) { float: left; clear: left; width: min(706px, calc(100% - 380px)); box-sizing: border-box; }
        section[data-oldgame] > nav, section[data-oldgame] > a { display: flex; }
        section[data-oldgame] > [data-old-side] { margin-left: calc(min(706px, 100% - 380px) + 40px); }
        section[data-oldgame] > [data-old-side] > :first-child { margin-top: 0; } }</style>
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">document.addEventListener('pointerdown', function (e) { if (e.target.closest && e.target.closest('[data-khela],[data-jobdo],[data-probad],[data-choice],[data-jal]')) document.documentElement.dataset.playing = '1'; });</script>
@else
<nav aria-label="খেলা" class="mb-5">
    <div class="grid grid-cols-3 overflow-hidden rounded-3xl border-2 border-navy bg-white text-center text-[15px] font-bold">
        @foreach ($top as $key => [$label, $href])
            <a href="{{ $href }}" @if ($on === $key) aria-current="page" @endif class="flex min-h-12 items-center justify-center px-1 leading-tight {{ $on === $key ? 'bg-navy text-white' : 'hover:bg-peach-light' }} {{ $loop->index ? 'border-l-2 border-navy' : '' }}">{{ $label }}</a>
        @endforeach
    </div>
    {{-- D499: on the games home the same games stand right below as "আজকের খেলা", and the row under the sign is the shelves' --}}
    @if ($on !== 'hub')
    <ul class="-mx-5 mt-2 flex gap-2 overflow-x-auto px-5 pb-1 text-[15px] font-bold [scrollbar-width:none] md:mx-0 md:flex-wrap md:overflow-visible md:px-0" aria-label="সব খেলা">
        @foreach ($games as $key => [$label, $href, $wide])
            <li class="flex-none"><a href="{{ $href }}" @if ($on === $key) aria-current="page" data-nav-on @endif class="flex min-h-11 {{ $wide }} items-center justify-center whitespace-nowrap rounded-full border-2 border-navy px-4 {{ $on === $key ? 'bg-red text-white border-red' : 'bg-white hover:bg-peach-light' }}">{{ $label }}</a></li>
        @endforeach
    </ul>
    @endif
</nav>
@endif
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">(function(){var a=document.querySelector('[data-nav-on]');if(!a)return;var u=a.closest('ul');u.scrollLeft=a.parentElement.offsetLeft-u.clientWidth/2+a.offsetWidth/2;})();</script>
{{-- 2026-12-25: the welcome line never stands above a game: an older game's page prints it under the game itself
     (@include('arcade.welcome') before the cross links). The games home, the board and the "with others" pages keep it
     here, slim, unless the page places it itself (['welcome' => false]). The browser's older marks are read on every
     page (window.hpArc). --}}
@include('arcade.marks')
@if (in_array($on, ['hub', 'board', 'social'], true) && ($welcome ?? true))
    @include('arcade.welcome', ['arcWelcomeTop' => true])
@endif
{{-- D506: the games home prints the festival's line itself, under today's games (['festival' => false]) --}}
@if ($festival ?? true)
    @include('partials.game-festival')
@endif
{{-- D450: the game's steps as totals (opened, started, finished, shared); guests too --}}
<script src="{{ asset('js/hp-count.js') }}?v=1" defer></script>
