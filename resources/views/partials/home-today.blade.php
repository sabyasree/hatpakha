{{-- D487: "আজ হাতপাখায়", right under the banner: the date and four picture cards from live data (App\Support\HomeToday):
       1. the day's piece (the newest one from today; on a day with nothing new yet the newest piece, labelled "নতুন লেখা")
       2. the day's games (what the games box said, D174/D330: a signed-in player sees how today stands)
       3. পাঠকের কলম in its three states (what the কলম box said, D175/D266/D449)
       4. the day's lesson of বাংলা শিখি
     The heading leads to /aaj/ (D441), the date to the calendar. A phone: a 2 by 2 grid, all four in sight (UX review).
     Needs $htPiece (HomeToday::piece) from the home page. The look: resources/css/platform.css (.pf). --}}
@php
    use App\Support\Bn;
    use App\Support\HomeToday;
    $htP = $htPiece['post'] ?? null;
    // D485: an episode behind the sign-in box opens the serial's own page for a guest
    $htSerial = $htP && ! auth()->check() && $htP->serial_id && \App\Support\SerialGate::inRange($htP) ? $htP->serial : null;
    $htGames = HomeToday::games(auth()->user());
    $htKolom = HomeToday::kolom();
    $htLesson = HomeToday::lesson();
    $htDate = HomeToday::dateLine();
@endphp
<section class="pf" id="aaj" aria-labelledby="aaj-h" data-home="aaj">
    <div class="pf-in">
        <div class="pf-head">
            <h2 class="pf-h" id="aaj-h"><a href="{{ \App\Support\Morning::url() }}">আজ হাতপাখায়</a></h2>
            <a href="{{ \App\Support\BanglaDate::url() }}" class="pf-date" data-home="date"><svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg><span>@if ($htDate['bn']){{ $htDate['bn'] }} @if ($htDate['other'])<span class="max-sm:hidden">{{ $htDate['other'] }}</span> @endif· @endif{{ $htDate['day'] }}</span><span class="sr-only">: বাংলা ক্যালেন্ডার</span></a>
        </div>
        <ul class="pf-row">
            @if ($htP)
                <li>
                    <a href="{{ $htSerial ? $htSerial->url() : $htP->url() }}" class="pf-c" data-today-card="piece" data-today-fresh="{{ $htPiece['today'] ? '1' : '0' }}" @if ($htSerial) data-from-start @endif>
                        <span class="pf-art {{ $htP->hasCardImage() ? '' : 'pf-art-title' }}">
                            @if ($htP->hasCardImage())
                                <picture class="contents">{!! \App\Support\Images::source($htP->featured_image_path, '(max-width: 899px) 50vw, 320px') !!}<img src="{{ asset(ltrim($htP->featured_image_path, '/')) }}" alt="" width="{{ $htP->featured_image_width ?: 600 }}" height="{{ $htP->featured_image_height ?: 400 }}" fetchpriority="high" decoding="async"></picture>
                            @else
                                <x-fan class="absolute -bottom-4 -right-6 w-32 opacity-40" :colors="['#13212C', '#CB1B32']" :hub="null" />
                            @endif
                            @if ($htPiece['today'])<span class="pf-stamp">নতুন</span>@endif
                        </span>
                        <span class="pf-b">
                            <span class="pf-k">{{ $htPiece['label'] }}</span>
                            <span class="pf-t">{{ $htSerial ? $htSerial->title : $htP->title }}</span>
                            <span class="pf-s">@if ($htSerial)ধারাবাহিক · প্রথম পর্ব থেকে পড়ুন@else{{ $htP->authors->map(fn ($a) => $a->publicName())->filter()->join(', ') }}@if ($htP->section) · {{ $htP->section->name_bn }}@endif @endif</span>
                            <span class="pf-cta">পড়ুন <span aria-hidden="true">→</span></span>
                        </span>
                    </a>
                </li>
            @endif
            <li>
                <a href="{{ \App\Support\Url::to('/khela/aaj') }}" class="pf-c" data-today-card="games" data-home="game">
                    <span class="pf-art pf-art-peach" aria-hidden="true"><span class="pf-tiles"><span class="pf-tile">খে</span><span class="pf-tile">লা</span><span class="pf-tile pf-tile-red">?</span></span></span>
                    <span class="pf-b">
                        <span class="pf-k">খেলাঘর · আজকের খেলা</span>
                        <span class="pf-t">{{ implode(', ', $htGames['names']) }}</span>
                        <span class="pf-s">@if ($htGames['total'] !== null && $htGames['done'])@if ($htGames['done'] >= 3)আজকের দিন পূর্ণ ✓ · {{ Bn::num((string) $htGames['total']) }} / ৩০০ @else আজ {{ Bn::num((string) $htGames['total']) }} / ৩০০ · আর {{ Bn::num((string) (3 - $htGames['done'])) }}টা খেলা বাকি @endif @else রোজ নতুন, মিনিট দশেক লাগে। খেলাঘরে মোট {{ Bn::num((string) count(\App\Support\Arcade::ready())) }}টি খেলা।@endif</span>
                        <span class="pf-cta">খেলুন <span aria-hidden="true">→</span></span>
                    </span>
                </a>
            </li>
            <li>
                <a href="{{ $htKolom['url'] }}" class="pf-c" data-today-card="kolom" data-home="kolom" data-kolom="{{ $htKolom['state'] }}">
                    <span class="pf-art pf-art-lined">
                        @if ($htKolom['quote'])<span class="pf-quote">“{{ $htKolom['quote'] }}”</span>@else<span class="pf-quote" aria-hidden="true">পাঠকের কলম</span>@endif
                        @if ($htKolom['pill'])<span class="pf-pill">@if ($htKolom['pillShort'] ?? null)<span class="max-sm:hidden">{{ $htKolom['pill'] }}</span><span class="sm:hidden">{{ $htKolom['pillShort'] }}</span>@else{{ $htKolom['pill'] }}@endif</span>@endif
                    </span>
                    <span class="pf-b">
                        <span class="pf-k">{{ $htKolom['label'] }}</span>
                        <span class="pf-t">{{ $htKolom['title'] }}</span>
                        @if ($htKolom['state'] === 'open')<span class="pf-s">সেরা দশটি {{ \App\Support\Kolom::RESULT_WHEN }} ছাপা হবে।</span>@elseif ($htKolom['state'] === 'between' && ! $htKolom['quote'])<span class="pf-s">প্রতি সোমবার একটি নতুন বিষয়। লগ-ইন লাগে না।</span>@endif
                        <span class="pf-cta">{{ $htKolom['cta'] }} <span aria-hidden="true">→</span></span>
                    </span>
                </a>
            </li>
            <li>
                <a href="{{ $htLesson['url'] ?? \App\Support\LearnCourse::url() }}" class="pf-c" data-today-card="lesson">
                    <span class="pf-art pf-art-sky" aria-hidden="true"><span class="pf-big">{{ $htLesson && $htLesson['letters'] ? implode(' ', $htLesson['letters']) : 'অ আ' }}</span></span>
                    <span class="pf-b">
                        <span class="pf-k">আজকের পাঠ · বাংলা শিখি</span>
                        <span class="pf-t">{{ $htLesson ? $htLesson['unit'].': '.$htLesson['title'] : 'অক্ষর থেকে প্রথম গল্প' }}</span>
                        <span class="pf-s">ছোটদের বাংলা পড়া, ধাপে ধাপে।</span>
                        <span class="pf-cta">শিখুন <span aria-hidden="true">→</span></span>
                    </span>
                </a>
            </li>
        </ul>
    </div>
</section>
