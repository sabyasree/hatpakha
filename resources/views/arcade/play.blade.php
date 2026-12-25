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
@endphp
<x-layouts.app :seo="$seo">
    @push('head')
        @vite('resources/css/arcade.css')
    @endpush
    <div class="hp-arc-page" lang="{{ $lang }}">
        <nav aria-label="{{ $t('খেলা', 'Games') }}" class="hp-arc-crumb">
            <a href="{{ Url::to('/khela/aaj') }}"><span aria-hidden="true">←</span> {{ $t('খেলাঘর', 'All games') }}</a>
            @if ($hasBoard)<a href="{{ Url::to('/khela/board') }}" class="hp-arc-crumb-2">{{ $t('সেরাদের মঞ্চ', 'Champions') }}</a>@endif
        </nav>
        <header class="hp-arc-head">
            @include('arcade.tile', ['g' => $g])
            <div>
                <h1>{{ $name }}</h1>
                <p>{{ Arcade::pitch($g) }}</p>
            </div>
        </header>

        <section id="hp-arcade" class="hp-arc" data-arcade="{{ json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}" aria-label="{{ $name }}">
            @if (count($levels) > 1)
                <div class="hp-arc-levels" role="group" aria-label="{{ $t('কতটা কঠিন', 'Level') }}" data-arc-levels>
                    @foreach ($levels as $l)
                        <button type="button" data-level="{{ $l }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ Arcade::LEVELS[$l][$en ? 1 : 0] }}</button>
                    @endforeach
                </div>
            @endif
            @if (! empty($config['stages']) || ! empty($config['path']))
                {{-- PLAN 3: a game with a পথ: today's puzzle (or the run) | the path of stages with stars --}}
                <div class="hp-arc-levels hp-arc-modes" role="group" aria-label="{{ $t('কী খেলবেন', 'What to play') }}" data-arc-modes>
                    <button type="button" data-mode="daily" aria-pressed="true">{{ $g['kind'] === 'daily' ? $t('আজকের ধাঁধা', "Today's puzzle") : $t('খেলা', 'Play') }}</button>
                    <button type="button" data-mode="path" aria-pressed="false">{{ $t('পথ ★', 'The path ★') }}</button>
                </div>
            @endif
            <div class="hp-arc-bar" data-arc-bar>
                <span class="hp-arc-score" data-arc-score aria-hidden="true"></span>
                <span class="hp-arc-tools">
                    @if ($g['lang'] === 'both')<button type="button" data-arc-digits aria-pressed="false" title="{{ $t('ইংরেজি সংখ্যা', 'Bengali digits') }}">{{ $t('123', '১২৩') }}</button>@endif
                    <button type="button" data-arc-sound aria-pressed="false" aria-label="{{ $t('শব্দ', 'Sound') }}"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9v6h4l5 4V5L8 9z"/><path class="hp-arc-snd-on" d="M16.5 8.5a5 5 0 0 1 0 7M19 6a8.5 8.5 0 0 1 0 12"/><path class="hp-arc-snd-off" d="m17 9 5 6m0-6-5 6"/></svg></button>
                </span>
            </div>
            <div class="hp-arc-stage" data-arc-stage>
                <div class="hp-arc-start" data-arc-startcard>
                    <p class="hp-arc-start-how">{{ $how[0] ?? Arcade::pitch($g) }}</p>
                    <p class="hp-arc-challenge" data-arc-challenge hidden></p>
                    <button type="button" class="hp-arc-go" data-arc-start disabled>{{ $t('খেলুন', 'Play') }}</button>
                    <p class="hp-arc-start-best" data-arc-best hidden></p>
                </div>
            </div>
            <div class="hp-arc-sheet" data-arc-sheet hidden tabindex="-1"></div>
            <p class="sr-only" aria-live="polite" data-arc-live></p>
            <noscript><p class="hp-arc-noscript">{{ $t('এই খেলাটা চালাতে ব্রাউজারে জাভাস্ক্রিপ্ট চালু থাকা দরকার।', 'This game needs JavaScript switched on in your browser.') }}</p></noscript>
            @if (! $g['kids'] && \App\Support\WebPush::publicKey())
                {{-- the ask comes only after a finished game (the shell shows it in the result sheet); a browser's own choice, topic "games" (D128) --}}
                <div class="hp-arc-remind" data-arc-remind hidden>
                    <p>{{ $g['kind'] === 'daily' ? $t('কাল নতুন ধাঁধা। মনে করিয়ে দেব?', 'A new puzzle tomorrow. Shall we remind you?') : $t('রোজকার খেলার কথা মনে করিয়ে দেব?', 'Shall we remind you of the daily games?') }}</p>
                    <x-push-button topic="games" :off="$t('🔔 ফোনে জানান', '🔔 Notify me')" :on="$t('✓ ফোনে জানাব', '✓ We will notify you')" />
                </div>
            @endif
        </section>

        @if (Arcade::hasAds($g))
            {{-- one ad place under the result, never before the first round is over (the shell un-hides it), never on a children's game --}}
            <div data-arc-ad hidden><x-ad-slot spot="games" :height="250" :lang="$lang" /></div>
        @endif

        @if ($hasBoard)
            <section class="hp-arc-sec" aria-labelledby="hp-arc-board-h">
                <h2 id="hp-arc-board-h">{{ $t('এ সপ্তাহের সেরা', 'This week\'s best') }} <span>· {{ $name }}</span></h2>
                <div data-arc-board>@include('arcade.board-rows', ['board' => $board, 'g' => $g, 'lang' => $lang])</div>
                <p class="hp-arc-note">{{ $t('তালিকা প্রতি রবিবার নতুন করে শুরু হয়।', 'The board starts afresh every Sunday.') }} @guest {{ $t('নাম তুলতে সাইন ইন করুন (বিনামূল্যে); না করলেও খেলা যায়, সেরা স্কোর এই ফোনেই থাকে।', 'Sign in (free) to put your name on it; without an account your best stays on this phone.') }} <a href="{{ Url::to('/login') }}?next={{ rawurlencode('/khela/'.$g['slug'].'/') }}">{{ $t('সাইন ইন', 'Sign in') }}</a>@endguest</p>
            </section>
        @endif

        <section class="hp-arc-sec" aria-labelledby="hp-arc-how-h">
            <h2 id="hp-arc-how-h">{{ $t('কীভাবে খেলবেন', 'How to play') }}</h2>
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
                <h2 id="hp-arc-next-h">{{ $t('এবার এটা খেলুন', 'Play this next') }}</h2>
                <div class="hp-arc-grid">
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
