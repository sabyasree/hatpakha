{{-- First Lines (/first-lines/ and /first-lines/{number}/): the daily game of opening lines, in the English tool pages' look.
     The page is the same for every guest and carries no cookie; the player's guesses, streak and statistics stay in their
     browser (resources/js/tools/first-lines-page.js; rules in first-lines.js, checked by tests/js/first-lines.check.mjs;
     look in resources/css/tools/first-lines.css). The answer is in the page only sealed (App\Support\FirstLines::seal:
     light obfuscation, this is a game, not a secret), so it cannot be read in the source; a past puzzle also carries its
     answer in plain words under "Show the answer". Ads: none beside or inside the game; the first one comes after the game
     and "How to play". No book is named in the page's own words: any title could be the day's answer. --}}
@php
    $FL = \App\Support\FirstLines::class;
    $dayLabel = $p['date']->format('l, F j, Y');
    $titles = $FL::titles();
    $past = $today > 1 ? range($today - 1, max(1, $today - 400)) : [];
@endphp
<x-layouts.app :seo="$seo" :share-tags="\App\Support\ShareTags::line('game-en')">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="tl-page fl-page" data-tool="first-lines" lang="en">
        @include('printables.partials.head', ['h1' => $daily ? 'First Lines' : 'First Lines No. '.$no, 'h1More' => $daily ? 'Guess the Classic Book from Its Opening Line' : 'The line of '.$p['date']->format('F j, Y'),
            'lead' => $daily
                ? 'One opening line a day. Name the book in five guesses; each miss brings a clue. Free, no sign-up needed, the same line for everyone.'
                : 'A past puzzle from the daily game. Name the book in five guesses; each miss brings a clue.'])

        {{-- D509: the Bengali line of the game's card, small, under the English name (as on every English game's page) --}}
        <p class="fl-bn" lang="bn" data-arc-bnhint>{{ \App\Support\Arcade::hintBn(\App\Support\Arcade::all()['first-lines']) }}</p>

        <section class="fl-game" data-fl data-no="{{ $no }}" data-daily="{{ $daily ? '1' : '0' }}" data-epoch="{{ $FL::data()['epoch'] }}" data-max="{{ $FL::GUESSES }}"
            data-seal="{{ $FL::seal($answer, $no) }}" data-cut="{{ empty($p['cut']) ? '0' : '1' }}" data-home="{{ $FL::url() }}" data-titles="{{ json_encode($titles, JSON_UNESCAPED_UNICODE) }}"
            aria-labelledby="fl-h">
            <div class="fl-top">
                <h2 id="fl-h" class="fl-no"><span data-fl-no>No. {{ $no }}</span> <small data-fl-day>{{ $dayLabel }}</small></h2>
                <button type="button" class="fl-project" data-fl-project aria-pressed="false">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="1.5"/><path d="M12 16v4M8 20h8"/></svg>
                    <span>Project view</span>
                </button>
            </div>

            <figure class="fl-paper">
                <figcaption class="fl-kicker">The opening line</figcaption>
                <blockquote class="fl-line" data-fl-line>{{ $p['line'] }}@if (! empty($p['cut'])) …@endif</blockquote>
            </figure>

            <noscript><p class="fl-msg">The game runs in your browser: please turn on JavaScript to guess.@if (! $daily) The answer is below.@endif</p></noscript>

            <div class="fl-play" data-fl-play hidden>
                <ol class="fl-clues" data-fl-clues aria-label="Clues" aria-live="polite"></ol>
                <ol class="fl-guesses" data-fl-guesses aria-label="Your guesses"></ol>
                <form class="fl-form" data-fl-form autocomplete="off" novalidate>
                    <label for="fl-guess" class="tl-label">Which book opens with this line? <span class="fl-count" data-fl-count></span></label>
                    <div class="fl-row">
                        <div class="fl-combo">
                            <input id="fl-guess" type="text" class="tl-input" data-fl-input role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="fl-list"
                                placeholder="Type a title, then pick it" maxlength="80" autocapitalize="words" spellcheck="false" enterkeyhint="go">
                            <ul id="fl-list" class="fl-list" role="listbox" aria-label="Titles" data-fl-list hidden></ul>
                        </div>
                        <button type="submit" class="tl-print fl-guess-btn"><span>Guess</span></button>
                    </div>
                    <p class="fl-msg" data-fl-msg role="status"></p>
                    <button type="button" class="tl-textbtn" data-fl-skip>Skip: show me the next clue</button>
                </form>
            </div>

            <div class="fl-result" data-fl-result hidden tabindex="-1">
                <p class="fl-verdict" data-fl-verdict></p>
                <div class="fl-answer">
                    <p class="fl-title" data-fl-title></p>
                    <p class="fl-by" data-fl-by></p>
                    <p class="fl-fact" data-fl-fact></p>
                    <p class="fl-src" data-fl-src></p>
                </div>
                <div class="fl-sharebox">
                    <p class="fl-squares" data-fl-squares></p>
                    <div class="fl-row">
                        <button type="button" class="tl-print" data-fl-share><span>Share</span></button>
                        <button type="button" class="tl-textbtn" data-fl-copy>Copy result</button>
                    </div>
                    <p class="fl-msg" data-fl-sharemsg role="status"></p>
                    <p class="fl-crowd" data-fl-crowd hidden></p>
                </div>
                <div class="fl-stats" data-fl-stats hidden>
                    <h3 class="fl-h3">Your statistics</h3>
                    <dl class="fl-nums">
                        <div><dt>Played</dt><dd data-fl-played>0</dd></div>
                        <div><dt>Solved</dt><dd data-fl-won>0</dd></div>
                        <div><dt>Streak</dt><dd data-fl-streak>0</dd></div>
                        <div><dt>Best streak</dt><dd data-fl-best>0</dd></div>
                    </dl>
                    <ol class="fl-dist" data-fl-dist aria-label="Guesses you needed"></ol>
                </div>
                <p class="fl-next" data-fl-next hidden>Next line in <b data-fl-countdown>--:--:--</b></p>
                <p class="fl-next" data-fl-archive-note hidden>This is a past puzzle, so it does not change your streak. <a href="{{ $FL::url() }}">Play today's line →</a></p>
            </div>

            <nav class="fl-links" aria-label="More puzzles">
                @if ($no > 1)<a href="{{ $FL::url($no - 1) }}" data-fl-prev>{{ $daily ? 'Yesterday\'s line' : '← No. '.($no - 1) }}</a>@endif
                @if (! $daily)
                    @if ($no + 1 < $today)<a href="{{ $FL::url($no + 1) }}">No. {{ $no + 1 }} →</a>@endif
                    <a href="{{ $FL::url() }}">Today's line</a>
                @endif
                @if ($past)<a href="#archive">All past lines</a>@endif
            </nav>
        </section>

        @unless ($daily)
            {{-- a past puzzle's answer, in plain words: for readers without JavaScript and for search --}}
            <details class="fl-reveal">
                <summary>Show the answer to No. {{ $no }}</summary>
                <p><b>{{ $answer['title'] }}</b> by {{ $answer['author'] }} ({{ $answer['when'] }}), {{ $answer['kind'] }}, {{ $answer['country'] }}. {{ $answer['fact'] }}</p>
                @isset($answer['note'])<p>{{ $answer['note'] }}</p>@endisset
                @isset($answer['translation'])<p>The line is from the translation by {{ $answer['translation'] }}.</p>@endisset
                <p><a href="{{ $answer['source'] }}" rel="noopener">Read the text the line was taken from →</a>@isset($answer['more']) · <a href="{{ $answer['more'] }}">Our study guide →</a>@endisset</p>
            </details>
        @endunless

        <div class="tl-after fl-after print:hidden">
            <x-tool.steps :steps="$steps ?? []" heading="How to play" />
            <h2 class="tl-h2" id="why">Why first lines?</h2>
            <div class="tl-prose">@foreach ($words['why'] ?? [] as $para)<p>{{ $para }}</p>@endforeach</div>
        </div>

        {{-- the first ad: after the game, its buttons and the two reading parts above (never within 150px of the game) --}}
        <x-tool.ad spot="english" />

        @if ($past)
            <h2 class="tl-h2" id="archive">Past lines</h2>
            <ol class="fl-archive" reversed>
                @foreach ($past as $n)
                    <li><a href="{{ $FL::url($n) }}" @if ($n === $no) aria-current="page" @endif><b>No. {{ $n }}</b> <span>{{ $FL::dateOf($n)->format('M j, Y') }}</span></a></li>
                @endforeach
            </ol>
        @endif

        {{-- D490: the Play door's line names the Bengali word games, so its hub links them, and says what language they are in --}}
        <p class="tl-prose print:hidden" data-play-also>Read Bengali? <a href="{{ \App\Support\Url::to('/khela/aaj') }}" hreflang="bn">Hatpakha's daily Bengali word games (in Bengali) →</a></p>
        @include('printables.partials.faq')
    </article>
</x-layouts.app>
