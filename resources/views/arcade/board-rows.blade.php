{{-- D494: the rows of one game's weekly board. Only signed-in players who have not hidden themselves are named.
     Needs $board (ArcadeScores::board), $g, $lang. --}}
@php
    $rowsEn = $lang === 'en';
@endphp
@if ($board['rows'])
    <ol class="hp-arc-rows">
        @foreach ($board['rows'] as $r)
            <li class="{{ $r['me'] ? 'is-me' : '' }} {{ $r['rank'] <= 3 ? 'is-top' : '' }}">
                <span class="hp-arc-rank">{{ $rowsEn ? $r['rank'] : \App\Support\Bn::num((string) $r['rank']) }}</span>
                <span class="hp-arc-who">{{ $r['name'] }}@if ($r['level'] !== '') <span class="hp-arc-lv">{{ \App\Support\Arcade::LEVELS[$r['level']][$rowsEn ? 1 : 0] }}</span>@endif</span>
                <span class="hp-arc-pts">{{ \App\Support\ArcadeScores::say($g, $r['score'], $lang) }}</span>
            </li>
        @endforeach
    </ol>
    @if ($board['mine'] && $board['mine']['rank'] > count($board['rows']))
        <p class="hp-arc-mine">{{ $rowsEn ? 'You are number '.$board['mine']['rank'].' this week' : 'এ সপ্তাহে আপনি '.\App\Support\Bn::num((string) $board['mine']['rank']).' নম্বরে' }} · {{ \App\Support\ArcadeScores::say($g, $board['mine']['score'], $lang) }}</p>
    @elseif ($board['mine'] && $board['mine']['rank'] === 0)
        <p class="hp-arc-mine">{{ $rowsEn ? 'Your name is hidden from the boards. Your score this week: ' : 'আপনার নাম তালিকায় লুকোনো। এ সপ্তাহে আপনার স্কোর: ' }}{{ \App\Support\ArcadeScores::say($g, $board['mine']['score'], $lang) }}</p>
    @endif
@else
    <p class="hp-arc-empty">{{ $rowsEn ? 'Nobody is on this week\'s board yet. The first name could be yours.' : 'এ সপ্তাহে এখনও কারও নাম ওঠেনি। প্রথম নামটা আপনার হোক।' }}</p>
@endif
