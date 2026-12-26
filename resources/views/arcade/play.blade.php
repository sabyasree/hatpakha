{{-- D494: one game of the খেলাঘর on the shared shell (docs/ARCADE.md). The stage comes first on a phone; how to play and
     the questions are plain server HTML (for readers, search engines and AI answers); the week's board names only
     signed-in players who have not hidden themselves; a children's game has no board, no ad, no reminder, no sign-in prompt.
     An English game's page is in English (the layout gives it the English look); every other game's in Bengali. --}}
@php
    use App\Support\Arcade;
    use App\Support\Bn;
    use App\Support\Url;
    $t = fn (string $bn, string $english) => $en ? $english : $bn;
    $num = fn ($n) => $en ? (string) $n : Bn::num((string) $n);
    $group = Arcade::GROUPS[$g['group']];
    $hasBoard = Arcade::hasBoard($g);
    $how = array_values(array_filter((array) $g['how']));
    $levelNotes = array_filter($g['levels'] ?? []);
    $hasPath = ! empty($config['stages']) || ! empty($config['path']);
    // D505: a member's own name for the share card (the name the boards show); a guest has none, and none is invented
    if ($me && ! $g['kids']) {
        $config['me'] = (string) ($me->author?->display_name_bn ?: $me->name);
    }
@endphp
<x-layouts.app :seo="$seo" :share-tags="\App\Support\ShareTags::line($en ? 'game-en' : 'game')">
    @push('head')
        @vite('resources/css/arcade.css')
        {{-- a phone's first screen belongs to the game: the site's header (and the English menu under it) steps aside; the
             way back is the bar's arrow, and the bottom bar returns with the result or below the stage --}}
        <style>@media (max-width: 767px) { header[data-dnav], nav.en-nav[data-en-nav] { display: none; } }
            /* D505: a computer zoomed in (a narrow window with a mouse) keeps the site's header; a phone on its side gives the screen to the game */
            @media (max-width: 767px) and (hover: hover) and (pointer: fine) { header[data-dnav] { display: block; } }
            @media (max-height: 480px) and (pointer: coarse) { header[data-dnav], nav.en-nav[data-en-nav] { display: none; } }</style>
    @endpush
    <div class="hp-arc-page" lang="{{ $lang }}">
        {{-- D505: on a wide screen two columns: this one (the stage) on the left, .hp-arc-side (how to play, the player's
             bests, the game's board) beside it; one column on a phone, the stage first --}}
        <div class="hp-arc-main">
        {{-- Stage first on a phone (the owner's mockup): one slim bar (back, the game's name, the score or the best, digits,
             sound), one row for the level and the mode, then the stage, all inside the first 110px. The site's header
             steps aside on a phone (the style in the head); the bottom bar steps aside while a round is on the screen
             (the shell) and comes back with the result or when the page is scrolled past the stage. --}}
        <section id="hp-arcade" class="hp-arc" data-arcade="{{ json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}" aria-label="{{ $name }}">
            <div class="hp-arc-top" data-arc-bar>
                <a class="hp-arc-back" href="{{ Url::to('/khela/aaj') }}{{ $en ? '#tak-english' : '' }}" aria-label="{{ $t('খেলাঘর: সব খেলা', 'All games') }}">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
                    <span>{{ $t('খেলাঘর', 'All games') }}</span>
                </a>
                <div class="hp-arc-top-n">
                    <h1 data-arc-keep>{{ $name }}</h1>
                    {{-- D509: an English game's page says in Bengali what the game is (the card's own line), small, under its English name --}}
                    @if ($en && preg_match('/\p{Bengali}/u', $hintBn = Arcade::hintBn($g)))<p class="hp-arc-bnhint" lang="bn" data-arc-bnhint>{{ $hintBn }}</p>@endif
                    <p class="hp-arc-pitch">{{ Arcade::pitch($g) }}</p>
                </div>
                <span class="hp-arc-score" data-arc-score aria-hidden="true"></span>
                <span class="hp-arc-topbest" data-arc-best hidden></span>
                @unless ($g['kids'])<a class="hp-arc-minelink" data-arc-minelink href="{{ Url::to('/account/profile') }}#songroho" @guest hidden @endguest>{{ $t('আমার খেলা', 'My games') }}</a>@endunless
                <span class="hp-arc-tools">
                    @if ($g['lang'] === 'both'){{-- D507: a switch of two parts: both kinds of digits stand on it and the one in use is filled (one button showing "the other kind" was read as the kind in use) --}}<button type="button" class="hp-arc-dg" data-arc-digits data-on="{{ $en ? 'en' : 'bn' }}" aria-pressed="false" aria-label="{{ $t('সংখ্যা: বাংলা', 'Digits: English') }}"><span data-d="bn" aria-hidden="true">১২</span><span data-d="en" aria-hidden="true">12</span></button>@endif
                    <button type="button" data-arc-sound aria-pressed="false" aria-label="{{ $t('আওয়াজ', 'Sound') }}"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9v6h4l5 4V5L8 9z"/><path class="hp-arc-snd-on" d="M16.5 8.5a5 5 0 0 1 0 7M19 6a8.5 8.5 0 0 1 0 12"/><path class="hp-arc-snd-off" d="m17 9 5 6m0-6-5 6"/></svg></button>
                </span>
            </div>
            @if (count($levels) > 1 || $hasPath)
                <div class="hp-arc-ctl">
                    @if (count($levels) > 1)
                        <div class="hp-arc-levels" role="group" aria-label="{{ $t('কতটা কঠিন', 'Level') }}" data-arc-levels>
                            @foreach ($levels as $l)
                                <button type="button" data-level="{{ $l }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ Arcade::LEVELS[$l][$en ? 1 : 0] }}</button>
                            @endforeach
                        </div>
                    @endif
                    @if ($hasPath)
                        {{-- PLAN 3: a game with a পথ: today's puzzle (or the run) | the path of stages with stars. A short word on a phone. --}}
                        <div class="hp-arc-levels hp-arc-modes" role="group" aria-label="{{ $t('কী খেলবেন', 'What to play') }}" data-arc-modes>
                            @if ($g['kind'] === 'daily')
                                <button type="button" data-mode="daily" aria-pressed="true" aria-label="{{ $t('আজকের খেলা', "Today's game") }}"><span class="hp-arc-wide">{{ $t('আজকের খেলা', "Today's game") }}</span><span class="hp-arc-slim" aria-hidden="true">{{ $t('আজ', 'Today') }}</span></button>
                            @else
                                <button type="button" data-mode="daily" aria-pressed="true">{{ $t('খেলা', 'Play') }}</button>
                            @endif
                            <button type="button" data-mode="path" aria-pressed="false" aria-label="{{ $t('পথ: ধাপে ধাপে', 'The path of stages') }}"><span class="hp-arc-wide">{{ $t('পথ ★', 'The path ★') }}</span><span class="hp-arc-slim" aria-hidden="true">{{ $t('পথ ★', 'Path ★') }}</span></button>
                        </div>
                    @endif
                </div>
            @endif
            <div class="hp-arc-stage" data-arc-stage>
                <div class="hp-arc-start" data-arc-startcard>
                    <p class="hp-arc-start-how">{{ $how[0] ?? Arcade::pitch($g) }}</p>
                    <p class="hp-arc-challenge" data-arc-challenge hidden></p>
                    <button type="button" class="hp-arc-go" data-arc-start disabled>{{ $g['kids'] ? $t('খেলো', 'Play') : $t('খেলুন', 'Play') }}</button>
                </div>
            </div>
            <div class="hp-arc-sheet" data-arc-sheet hidden tabindex="-1" role="region" aria-labelledby="hp-arc-sheet-h"></div>
            <p class="sr-only" aria-live="polite" data-arc-live></p>
            <noscript><p class="hp-arc-noscript">{{ $t('এই খেলাটা চালাতে ব্রাউজারে জাভাস্ক্রিপ্ট চালু থাকা দরকার।', 'This game needs JavaScript switched on in your browser.') }}</p></noscript>
            @if (! $g['kids'] && \App\Support\WebPush::publicKey())
                {{-- the ask comes only after a finished game (the shell shows it in the result sheet); a browser's own choice, topic "games" (D128) --}}
                <div class="hp-arc-remind" data-arc-remind hidden>
                    <p>{{ $g['kind'] === 'daily' ? $t('কাল নতুন খেলা। মনে করিয়ে দেব?', 'A new game tomorrow. Shall we remind you?') : $t('রোজকার খেলার কথা মনে করিয়ে দেব?', 'Shall we remind you of the daily games?') }}</p>
                    <x-push-button topic="games" :off="$t('🔔 ফোনে জানান', '🔔 Notify me')" :on="$t('✓ ফোনে জানাব', '✓ We will notify you')" />
                </div>
            @endif
        </section>

        @if (Arcade::hasAds($g))
            {{-- one ad place under the result, never before the first round is over (the shell un-hides it), never on a children's game --}}
            <div data-arc-ad hidden><x-ad-slot spot="games" :height="250" :lang="$lang" /></div>
        @endif
        </div>

        <div class="hp-arc-side">

        <section class="hp-arc-sec" aria-labelledby="hp-arc-how-h">
            <h2 id="hp-arc-how-h">{{ $t($g['kids'] ? 'কীভাবে খেলবে' : 'কীভাবে খেলবেন', 'How to play') }}</h2>
            <p class="hp-arc-pitch-b">{{ Arcade::pitch($g) }}</p>
            <ol class="hp-arc-how">
                @foreach ($how as $step)
                    <li>{{ $step }}</li>
                @endforeach
            </ol>
            @if ($levelNotes)
                <dl class="hp-arc-lvnotes">
                    @foreach ($levelNotes as $l => $note)
                        <div><dt>{{ Arcade::LEVELS[$l][$en ? 1 : 0] }}</dt><dd>{{ $note }}</dd></div>
                    @endforeach
                </dl>
            @endif
        </section>

        @unless ($g['kids'] || $g['kind'] === 'versus')
            {{-- this player's own marks in this game, kept in their browser: the shell fills and shows it once there is something to show --}}
            <section class="hp-arc-sec hp-arc-mybest" aria-labelledby="hp-arc-mine-h" data-arc-mine hidden>
                <h2 id="hp-arc-mine-h">{{ $t('আপনার সেরা', 'Your best') }} <a data-arc-minelink href="{{ Url::to('/account/profile') }}#songroho" @guest hidden @endguest>{{ $t('আমার খেলা', 'My games') }} →</a></h2>
                <div class="hp-arc-mybest-b" data-arc-mine-b></div>
            </section>
        @endunless

        @if ($hasBoard)
            <section class="hp-arc-sec" aria-labelledby="hp-arc-board-h">
                <h2 id="hp-arc-board-h">{{ $t('এ সপ্তাহের সেরা', 'This week\'s best') }} <span data-arc-keep>· {{ $name }}</span></h2>
                <div data-arc-board>@include('arcade.board-rows', ['board' => $board, 'g' => $g, 'lang' => $lang])</div>
                <p class="hp-arc-note">{{ $t('তালিকা প্রতি রবিবার নতুন করে শুরু হয়।', 'The board starts afresh every Sunday.') }} @guest {{ $t('নাম তুলতে সাইন ইন করুন (বিনামূল্যে); না করলেও খেলা যায়, আপনার সেরা এই ফোন বা কম্পিউটারেই থাকে।', 'Sign in (free) to put your name on it; without an account your best stays on this device.') }} <a href="{{ Url::to('/login') }}?next={{ rawurlencode('/khela/'.$g['slug'].'/') }}">{{ $t('সাইন ইন', 'Sign in') }}</a>@endguest</p>
                <p class="hp-arc-all"><a href="{{ Url::to('/khela/board') }}">{{ $t('সেরাদের তালিকা: সব খেলার সেরারা', 'The leaderboard: the best of every game') }} →</a></p>
            </section>
        @endif
        </div>

        @if ($qa)
            <section class="hp-arc-sec" aria-labelledby="hp-arc-qa-h">
                <h2 id="hp-arc-qa-h">{{ $t('প্রশ্ন ও উত্তর', 'Questions and answers') }}</h2>
                <dl class="hp-arc-qa">
                    @foreach ($qa as [$q, $a])
                        <div><dt>{{ $q }}</dt><dd>{{ $a }}</dd></div>
                    @endforeach
                </dl>
            </section>
        @endif

        @if ($next)
            <section class="hp-arc-sec" aria-labelledby="hp-arc-next-h">
                <h2 id="hp-arc-next-h">{{ $t($g['kids'] ? 'এবার এটা খেলো' : 'এবার এটা খেলুন', 'Play this next') }}</h2>
                <div class="hp-arc-grid" data-arc-keep>
                    @foreach ($next as $o)
                        @include('arcade.card', ['g' => $o, 'lang' => $lang])
                    @endforeach
                </div>
                <p class="hp-arc-all"><a href="{{ Url::to('/khela/aaj') }}">{{ $t('খেলাঘর: সব খেলা', 'All the games') }} →</a></p>
            </section>
        @endif
    </div>
    @vite('resources/js/arcade/shell.js')
</x-layouts.app>
