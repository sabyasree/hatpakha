{{-- D506: the site's stylesheet (app.css) is the same file as before the খেলাঘর, to the byte, so no reader fetches it
     again for the games. Three of its rules were used only by the earlier build of this page and the games home; they
     are named here so the build keeps them:
     border-x-2 max-w-[1040px] lg:grid-cols-[minmax(0,560px)_minmax(0,1fr)]
     Drop this note the next time app.css changes for any other reason. --}}
{{-- D177, D243 (owner: "show those badges at the top of the leaderboard, so people will chase them"; with a game
     designer and a UX designer). From the top: the reigning বছরের সেরা, who is ahead this month, last month's first
     three; then today / this month / this year / the roll of honour. A signed-in player's own place stays in sight.
     Names only of signed-in players who have not hidden theirs. --}}
@php
    use App\Support\Bn;
    use App\Support\GameScores;
    use App\Support\GameTitles;
    use App\Support\Url;
    $now = now('Asia/Kolkata');
    $tabs = ['today' => 'আজ', 'sweek' => 'এ সপ্তাহ', 'month' => 'এ মাস', 'year' => 'এ বছর', 'hall' => 'সম্মান-ফলক'];
    $weekStart = \Illuminate\Support\Carbon::parse(\App\Support\WeeklyQuiz::week(), 'Asia/Kolkata');
    $weekLeft = 6 - (int) $now->dayOfWeek;   // days after today till Saturday
    $lead = $boards['month']['rows'][0] ?? null;
    $left = (int) $now->daysInMonth - (int) $now->day;
    $judged = $now->format('Y-m') >= GameTitles::FIRST_MONTH;
    $n = fn ($x) => Bn::num(number_format((int) $x));
    $notes = [
        'today' => 'আজকের পয়েন্ট। প্রতিটি খেলা ১০০, দিনের সেরা তিনটে খেলা গোনা হয়: পুরো দিন ৩০০।',
        'sweek' => 'রবিবার থেকে শনিবার (ভারতের সময়)। সপ্তাহের সেরা '.Bn::num((string) GameScores::WEEK_DAYS).' দিনের পয়েন্ট গোনা হয়, তাই এক দিন বাদ গেলে ক্ষতি নেই। সপ্তাহের সেরা হতে অন্তত '.Bn::num((string) GameScores::WEEK_MIN_DAYS).' দিন খেলতে হয়।',
        'month' => 'মাসের সেরা '.Bn::num((string) GameScores::MONTH_DAYS).' দিনের পয়েন্ট গোনা হয়, তাই এক-আধ দিন বাদ গেলেও ক্ষতি নেই। মাসের সেরা হতে অন্তত '.Bn::num((string) GameScores::MONTH_MIN_DAYS).' দিন খেলতে হয়।',
        'year' => 'বছরের সেরা '.Bn::num((string) GameScores::YEAR_MONTHS).' মাসের পয়েন্ট গোনা হয়। বছরের সেরা হতে অন্তত '.Bn::num((string) GameScores::YEAR_MIN_MONTHS).' মাস নিয়মিত খেলতে হয়।',
    ];
    $mine = $boards['month']['mine'];
    $podium = array_slice($boards['sweek']['rows'], 0, 3);
    // D495: a time is shown only beside scores that are level with a neighbour's
    $tied = fn (array $rows, int $i) => (isset($rows[$i - 1]) && $rows[$i - 1]['points'] === $rows[$i]['points']) || (isset($rows[$i + 1]) && $rows[$i + 1]['points'] === $rows[$i]['points']);
    $tiedAny = fn (array $rows) => (bool) array_filter(array_keys($rows), fn ($i) => $tied($rows, $i));
    $clock = fn (int $secs) => $secs >= 3600 ? Bn::num((string) intdiv($secs, 3600)).' ঘ '.Bn::num((string) intdiv($secs % 3600, 60)).' মি' : Bn::num(intdiv($secs, 60).':'.str_pad((string) ($secs % 60), 2, '0', STR_PAD_LEFT));
    $desk = (bool) $me?->hasRole(\App\Enums\Role::Admin);   // D245: the owner goes from a name to that player in the desk
@endphp
<x-layouts.app :seo="$seo">
    @push('head')
        @vite('resources/css/arcade.css')
    @endpush
    <div class="hp-kg-page pt-6">
        @include('partials.game-nav', ['on' => 'board'])
        {{-- D495 (owner: "show the winner and other recognition players properly… people should feel proud"): সেরাদের মঞ্চ.
             The week's first three of the league stand on top; the league itself is right under it, as players know it. --}}
        <div class="hp-stage-hero" data-stage-hero>
            <h1><span>সেরাদের তালিকা</span></h1>
            {{-- on a phone the three parts stand one under another: a line that wrapped differently once the Bengali font came moved the words across the screen --}}
            <p class="hp-stage-week"><span>সেরাদের মঞ্চ: এ সপ্তাহে এগিয়ে</span><i aria-hidden="true"> · </i><b>{{ GameTitles::label('week', $weekStart->toDateString()) }}</b><i aria-hidden="true"> · </i><span>{{ $weekLeft ? 'আর '.Bn::num((string) $weekLeft).' দিন বাকি' : 'আজই শেষ দিন' }}</span></p>
            @if ($podium)
                <ol class="hp-stage-podium" data-stage-podium>
                    @foreach ($podium as $r)
                        <li class="is-{{ $r['rank'] }}">
                            {!! GameTitles::svg('week', $r['rank'], $r['rank'] === 1 ? 64 : 48) !!}
                            <b class="hp-stage-name" @if (mb_strlen($r['name']) > 12) data-long @endif>{{ $r['name'] }}</b>
                            <span class="hp-stage-pts">{{ $n($r['points']) }} পয়েন্ট</span>
                            <span class="hp-stage-block" aria-hidden="true">{{ Bn::num((string) $r['rank']) }}</span>
                        </li>
                    @endforeach
                </ol>
            @else
                <p class="hp-stage-none">এ সপ্তাহে এখনও কেউ নেই। প্রথম নামটা আপনার হোক।</p>
            @endif
            <p class="hp-stage-note">শনিবার রাতে সপ্তাহ শেষ। সেরা তিন জন পান সপ্তাহের সেরার খেতাব আর নিজের বিজয়ীর পাতা।</p>
        </div>
        {{-- on a phone the four links are a fixed two-by-two grid: a wrapping row changed its lines when the font arrived and pushed the page down --}}
        <p class="mt-3 grid grid-cols-2 gap-2 text-[15px] font-bold sm:flex sm:flex-wrap" data-stage-jump>
            <a href="#talika" class="flex min-h-11 items-center justify-center rounded-full border-2 border-navy bg-white px-2 text-center leading-tight sm:px-4">সব খেলা মিলিয়ে</a>
            <a href="#khela-dhore" class="flex min-h-11 items-center justify-center rounded-full border-2 border-navy bg-white px-2 text-center leading-tight sm:px-4">প্রতিটি খেলার সেরা</a>
            <a href="#goto-sera" class="flex min-h-11 items-center justify-center rounded-full border-2 border-navy bg-white px-2 text-center leading-tight sm:px-4">আগের বিজয়ীরা</a>
            <a href="#hall" class="flex min-h-11 items-center justify-center rounded-full border-2 border-navy bg-white px-2 text-center leading-tight sm:px-4" data-stage-hall-link>সম্মান-ফলক</a>
            @auth
                {{-- the player's own page (collection, medals, own best), by name --}}
                <a href="{{ Url::to('/account/profile') }}#songroho" class="col-span-2 flex min-h-11 items-center justify-center rounded-full border-2 border-navy bg-navy px-4 text-center leading-tight text-white" data-arc-mine-link>আমার খেলা: সংগ্রহ, পদক, নিজের সেরা →</a>
            @endauth
        </p>
    </div>
    <div class="hp-kg-page hp-kg-board">
    <section class="min-w-0 pb-12 pt-2" data-board>
        <h2 id="talika" class="mt-4 scroll-mt-24 font-display text-2xl font-extrabold leading-tight">সব খেলা মিলিয়ে <span class="block text-base font-bold text-ink2">রোজ ৩০০ পয়েন্টের লিগ: দিন, সপ্তাহ, মাস, বছর</span></h2>

        @if ($hall['year'])
            <div class="mt-3 flex items-center gap-3 rounded-2xl bg-navy px-4 py-2.5 text-white">
                {!! GameTitles::svg('year', 1, 46, Bn::year((int) $hall['year']['period'])) !!}
                <div class="min-w-0"><p class="text-sm font-bold text-peach">বছরের সেরা {{ $hall['year']['label'] }}</p><p class="truncate font-serif text-xl font-bold">{{ $hall['year']['name'] }}</p></div>
            </div>
        @endif

        {{-- who is ahead this month --}}
        <div class="mt-3 flex items-center gap-3 rounded-3xl border-2 border-navy bg-red p-4 text-white shadow-[4px_4px_0_#13212C]">
            <div class="min-w-0 flex-1">
                <p class="font-hand text-2xl leading-tight">এ মাসে এগিয়ে</p>
                @if ($lead)
                    <p class="truncate font-serif text-[26px] font-bold leading-tight">{{ $lead['name'] }}</p>
                    <p class="text-lg font-extrabold">{{ $n($lead['points']) }} পয়েন্ট</p>
                @else
                    <p class="font-serif text-2xl font-bold leading-tight">এখনও কেউ নেই</p>
                    <p class="text-lg font-bold">প্রথম নামটা আপনার হোক</p>
                @endif
                <p class="mt-1 text-sm font-semibold">@if ($judged){{ Bn::MONTHS[$now->month - 1] }} শেষ হতে আর {{ Bn::num((string) $left) }} দিন। সেরা তিন জন খেতাব পাবেন।@else মাসের সেরার খেতাব দেওয়া শুরু হবে {{ GameTitles::label('month', GameTitles::FIRST_MONTH) }} থেকে।@endif</p>
            </div>
            @if ($judged){!! GameTitles::svg('month', 1, 84, Bn::MONTHS[$now->month - 1]) !!}@endif
        </div>

        {{-- the four lists; without the script all four simply show, one under the other --}}
        {{-- D330: a title needs a checked e-mail; say so to a player who would otherwise be passed over without knowing --}}
        @if ($me && ! $me->hasVerifiedEmail() && ($boards['sweek']['mine']['rank'] ?? 0) >= 1 && $boards['sweek']['mine']['rank'] <= 3)
            <p class="mt-3 rounded-2xl border-2 border-red bg-white p-3 font-bold">আপনি এ সপ্তাহের সেরা তিনে! খেতাব পেতে <a href="{{ Url::to('/email/verify') }}" class="text-sky-night underline">ই-মেল যাচাই করুন</a>।</p>
        @endif
        <div class="mt-5 grid grid-cols-[1fr_1.25fr_1.1fr_1.1fr_1.6fr] overflow-hidden rounded-2xl border-2 border-navy bg-white text-center font-bold" role="tablist" aria-label="কোন তালিকা" data-board-tabs hidden>
            @foreach ($tabs as $key => $label)
                <button type="button" role="tab" data-tab="{{ $key }}" aria-selected="{{ $key === 'sweek' ? 'true' : 'false' }}" class="min-h-12 px-0.5 text-[14px] leading-tight {{ $loop->first ? '' : 'border-l-2 border-navy' }} aria-selected:bg-navy aria-selected:text-white">{{ $label }}</button>
            @endforeach
        </div>

        @foreach (['today', 'sweek', 'month', 'year'] as $key)
            @php
                $b = $boards[$key];
                $few = count($b['rows']) < 5;
            @endphp
            <div data-panel="{{ $key }}" class="mt-4">
                <h2 class="font-display text-2xl font-extrabold" data-panel-title>{{ $tabs[$key] }}</h2>
                <p class="mt-1 text-ink2">{{ $notes[$key] }}</p>
                @if (empty($b['rows']))
                    <div class="mt-3 rounded-3xl border-2 border-navy bg-white p-5">
                        <p class="text-lg font-bold">এখনও কেউ খেলেননি। প্রথম নামটা আপনার হোক।</p>
                        <a href="{{ Url::to('/khela/aaj') }}" class="mt-3 flex h-12 items-center justify-center rounded-full bg-red px-6 font-bold text-white shadow-[3px_3px_0_#13212C]">খেলুন</a>
                    </div>
                @else
                    @if ($few)<p class="mt-3 rounded-2xl bg-peach-light px-4 py-3 font-bold">এখনও অল্প কয়েকজন খেলেছেন। এই বেলা নাম তুলে ফেলুন।</p>@endif
                    <ol class="mt-3 overflow-hidden rounded-3xl border-2 border-navy bg-white">
                        @foreach ($b['rows'] as $r)
                            <li class="flex min-h-[3.75rem] items-center gap-2.5 border-b border-rule px-3.5 py-1.5 last:border-b-0 {{ $r['me'] ? 'bg-sky-tint' : '' }}">
                                <span class="flex h-8 w-8 flex-none items-center justify-center rounded-full font-extrabold {{ [1 => 'bg-red text-white', 2 => 'bg-navy text-white', 3 => 'bg-sky'][$r['rank']] ?? 'bg-peach-light' }}">{{ Bn::num((string) $r['rank']) }}</span>
                                <span class="min-w-0 flex-1 leading-tight">
                                    <span class="flex items-center gap-1.5"><span class="truncate font-serif text-lg font-semibold">{{ $r['name'] }}</span>@foreach ($marks[$r['user_id']] ?? [] as $m){!! GameTitles::mark($m) !!}@endforeach @if ($r['me'])<span class="flex-none text-sm font-bold text-ink2">(আপনি)</span>@endif @if ($desk)<a href="{{ url('/desk/users/'.$r['user_id'].'/edit') }}" class="flex-none text-sm font-bold text-sky-night underline">ডেস্ক</a>@endif</span>
                                    <span class="block text-[15px] text-ink2">{{ $levels[$r['user_id']] ?? GameScores::LEVELS[0][1] }}@if ($key === 'month' || $key === 'sweek') · {{ Bn::num((string) $r['days']) }} দিন খেলেছেন@elseif ($key === 'year') · {{ Bn::num((string) $r['months']) }} মাস নিয়মিত@endif</span>
                                </span>
                                {{-- D495 (PLAN 2, A5): where points are level, each player's time is shown. The order is not changed by it (D330). --}}
                                <span class="flex-none text-right text-lg font-extrabold leading-tight">{{ $n($r['points']) }}@if ($tied($b['rows'], $loop->index))<span class="block text-[13px] font-bold text-ink2" data-tie-time>{{ $clock($r['seconds']) }}</span>@endif</span>
                            </li>
                        @endforeach
                    </ol>
                    @if ($tiedAny($b['rows']))<p class="mt-2 text-sm text-ink2" data-tie-note>সমান পয়েন্টে নামের পাশে খেলার মোট সময় দেখানো হল। ক্রম ঠিক হয় বেশি দিন খেলা, বেশি খেলা শেষ করা আর আগে শুরু করা দিয়ে; সময় দিয়ে নয়।</p>@endif
                    @if ($b['count'] > count($b['rows']))<p class="mt-2 text-sm text-ink2">প্রথম {{ Bn::num((string) count($b['rows'])) }} জন দেখানো হল; মোট {{ Bn::num((string) $b['count']) }} জন খেলেছেন।</p>@endif
                @endif
                @if ($marks && ! empty($b['rows']))<p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-[15px] text-ink2"><span class="flex items-center gap-1">{!! GameTitles::mark('w') !!} গত সপ্তাহের সেরা</span><span class="flex items-center gap-1">{!! GameTitles::mark('m') !!} মাসের সেরা হয়েছেন</span><span class="flex items-center gap-1">{!! GameTitles::mark('y') !!} বছরের সেরা</span><span class="flex items-center gap-1">{!! GameTitles::mark('yy') !!} একাধিক বছর</span></p>@endif
                @if ($key === 'sweek' && $newcomers['count'] >= 2)
                    {{-- D450: new players have their own race this week --}}
                    <div class="mt-4 rounded-2xl border-2 border-navy bg-sky-tint px-3 py-2.5" data-newcomers>
                        <p class="text-sm font-extrabold">নতুন খেলোয়াড়দের সেরা (এ সপ্তাহ)</p>
                        <p class="text-sm text-ink2">যাঁরা গত {{ Bn::num((string) GameScores::NEW_DAYS) }} দিনের মধ্যে প্রথম খেলেছেন।@if ($newcomers['mine']) আপনি {{ Bn::num((string) $newcomers['mine']['rank']) }} নম্বরে।@endif</p>
                        <ol class="mt-1 grid gap-1">
                            @foreach ($newcomers['rows'] as $w)
                                <li class="flex items-center gap-2 font-serif text-lg font-semibold {{ $w['me'] ? 'text-red' : '' }}"><span class="w-6 flex-none font-sans text-base font-extrabold">{{ Bn::num((string) $w['rank']) }}</span><span class="min-w-0 flex-1 truncate">{{ $w['name'] }}</span><span class="font-sans text-base font-extrabold">{{ $n($w['points']) }}</span></li>
                            @endforeach
                        </ol>
                    </div>
                @endif
                @if (! empty($b['near']))
                    {{-- D331: the player's own neighbourhood on the list --}}
                    <p class="mt-4 font-bold">আপনার আশেপাশে</p>
                    <ol class="mt-1 overflow-hidden rounded-2xl border-2 border-navy bg-white">
                        @foreach ($b['near'] as $r)
                            <li class="flex min-h-12 items-center gap-2.5 border-b border-rule px-3.5 py-1 last:border-b-0 {{ $r['me'] ? 'bg-sky-tint font-extrabold' : '' }}">
                                <span class="flex h-8 min-w-8 flex-none items-center justify-center rounded-full bg-peach-light px-1 font-extrabold">{{ Bn::num((string) $r['rank']) }}</span>
                                <span class="min-w-0 flex-1 truncate font-serif text-lg">{{ $r['name'] }}@if ($r['me']) <span class="font-sans text-sm text-ink2">(আপনি)</span>@endif</span>
                                <span class="flex-none font-extrabold">{{ $n($r['points']) }}</span>
                            </li>
                        @endforeach
                    </ol>
                @elseif ($b['mine'] && ! collect($b['rows'])->contains('me', true))
                    <p class="mt-2 rounded-2xl border-2 border-navy bg-sky-tint px-4 py-3 font-bold">আপনি: {{ $b['mine']['rank'] ? Bn::num((string) $b['mine']['rank']).' নম্বরে · ' : 'নাম লুকোনো আছে · ' }}{{ $n($b['mine']['points']) }} পয়েন্ট</p>
                @endif
            </div>
        @endforeach

        @guest
            <p class="mt-4 rounded-2xl border-2 border-navy bg-white p-4 text-lg"><a href="{{ Url::to('/login') }}?next={{ rawurlencode('/khela/board/') }}" class="font-bold text-sky-night underline">সাইন ইন</a> করে খেললে আপনার নামও এখানে উঠবে। নতুন? <a href="{{ Url::to('/register') }}?next={{ rawurlencode('/khela/aaj/') }}" class="font-bold text-sky-night underline">অ্যাকাউন্ট খুলুন</a></p>
        @endguest

        {{-- the roll of honour: every past month and year, kept for good --}}
        <div data-panel="hall" id="hall" class="mt-6 scroll-mt-24">
            <h2 class="font-display text-2xl font-extrabold" data-panel-title>সম্মান-ফলক</h2>
            <p class="mt-1 text-ink2">প্রতি সপ্তাহের, প্রতি মাসের আর প্রতি বছরের সেরা তিন জনের নাম এখানে থেকে যায় (সপ্তাহের নাম গত আট সপ্তাহের)। দু বছর বছরের সেরা হলে <b class="text-navy">{{ GameTitles::MULTI[2] }}</b>, তিন বছর বা বেশি হলে <b class="text-navy">{{ GameTitles::MULTI[3] }}</b>।</p>
            <div class="mt-3 grid grid-cols-4 items-end gap-1 rounded-3xl border-2 border-navy bg-peach-light px-1 py-4 text-center">
                <div class="flex flex-col items-center justify-end">{!! GameTitles::svg('week', 1, 54, 'সপ্তাহ') !!}<p class="mt-1 text-sm font-extrabold leading-tight">সপ্তাহের সেরা</p></div>
                <div class="flex flex-col items-center justify-end">{!! GameTitles::svg('month', 1, 66, 'মাস') !!}<p class="mt-1 text-sm font-extrabold leading-tight">মাসের সেরা</p></div>
                <div class="flex flex-col items-center justify-end">{!! GameTitles::svg('year', 1, 78, 'বছর') !!}<p class="mt-1 text-sm font-extrabold leading-tight">বছরের সেরা</p></div>
                <div class="flex flex-col items-center justify-end">{!! GameTitles::svg('multi', 1, 90, 'রত্ন') !!}<p class="mt-1 text-sm font-extrabold leading-tight">{{ GameTitles::MULTI[2] }}<span class="block">{{ GameTitles::MULTI[3] }}</span></p></div>
            </div>
            @if (! $hall['months'] && ! $hall['years'] && ! $hall['weeks'])
                <p class="mt-3 rounded-2xl border-2 border-dashed border-navy bg-white p-4 text-lg">ফলক এখনও ফাঁকা। প্রথম নাম উঠবে <b>{{ GameTitles::label('week', GameTitles::FIRST_WEEK) }}</b> সপ্তাহের সেরা তিন জনের, সপ্তাহ শেষ হলেই।</p>
            @endif
            @foreach ([['years', 'বছরের সেরা', 'year'], ['months', 'মাসের সেরা', 'month'], ['weeks', 'সপ্তাহের সেরা', 'week']] as [$set, $title, $kind])
                @if ($hall[$set])
                    <h3 class="mt-5 font-display text-xl font-extrabold">{{ $title }}</h3>
                    <ul class="mt-2 overflow-hidden rounded-3xl border-2 border-navy bg-white">
                        @foreach (collect($hall[$set])->groupBy('period') as $period => $winners)
                            <li class="border-b border-rule px-4 py-2.5 last:border-b-0">
                                <p class="text-sm font-extrabold text-red">{{ $winners[0]['label'] }}</p>
                                @foreach ($winners as $w)
                                    <p class="flex items-center gap-2 font-serif {{ $w['place'] === 1 ? 'text-lg font-bold' : 'text-base' }}">{!! GameTitles::svg($kind, $w['place'], 26) !!}<span class="min-w-0 flex-1 truncate">{{ $w['name'] }}</span><span class="font-sans text-sm font-bold text-ink2">{{ $n($w['points']) }}</span></p>
                                @endforeach
                            </li>
                        @endforeach
                    </ul>
                @endif
            @endforeach
        </div>

        {{-- the winners of the week and month just ended: under the league they come from --}}
        @include('arcade.stage-past')
    </section>
    <div class="min-w-0 pb-12 lg:pt-2" data-stage-side>
        @include('arcade.stage-games')
        {{-- one ad, under the lists (nothing to tap beside it) --}}
        {{-- D487: after the game, a way into reading, learning and the children's pages --}}
        @include('partials.cross-links', ['xl' => \App\Support\CrossLinks::forGame()])
        <x-ad-slot spot="games" :height="250" class="!mt-12" />
        <p class="mt-6 text-sm text-ink2">সেরাদের তালিকায় নাম দেখাতে না চাইলে <a href="{{ Url::to('/account/settings') }}#games" class="font-bold underline">সেটিংস</a>-এ গিয়ে বন্ধ করুন। খেলা আর ব্যাজ তাতে বন্ধ হবে না, তবে খেতাব পাওয়া যাবে না।</p>
    </div>
    </div>

    @auth
        {{-- the player's own place, always in sight above the phone's bottom menu --}}
        <div class="sticky bottom-[calc(3.75rem+env(safe-area-inset-bottom))] z-30 mx-auto flex min-h-[3.75rem] max-w-[640px] items-center gap-3 bg-navy px-4 py-2 text-white md:bottom-0 md:rounded-t-2xl">
            <span class="flex h-9 min-w-9 flex-none items-center justify-center rounded-full bg-white px-1 font-extrabold text-navy">{{ $mine && $mine['rank'] ? Bn::num((string) $mine['rank']) : '–' }}</span>
            <span class="min-w-0 flex-1 leading-tight"><span class="block font-bold">এ মাসে আপনি · {{ $n($mine['points'] ?? 0) }} পয়েন্ট</span>
                <span class="block text-sm font-semibold text-peach">@if (! $mine)আজ খেললেই নাম উঠবে@elseif (! $mine['rank'])নাম লুকোনো আছে@elseif ($mine['rank'] === 1)আপনিই সবার আগে@elseif ($mine['gap'])আর {{ $n($mine['gap']) }} পয়েন্ট পেলে {{ Bn::num((string) ($mine['rank'] - 1)) }} নম্বরে@endif</span></span>
            <a href="{{ Url::to('/khela/aaj') }}" class="flex h-11 flex-none items-center rounded-full bg-red px-4 font-bold text-white">খেলুন</a>
        </div>
    @endauth
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    (function () { var root = document.querySelector('[data-board]'); var bar = root && root.querySelector('[data-board-tabs]'); if (!bar) return;
      var show = function (key) { root.querySelectorAll('[data-panel]').forEach(function (p) { p.hidden = p.dataset.panel !== key; });
        bar.querySelectorAll('[data-tab]').forEach(function (t) { t.setAttribute('aria-selected', t.dataset.tab === key ? 'true' : 'false'); }); };
      bar.hidden = false; root.querySelectorAll('[data-panel-title]').forEach(function (h) { h.classList.add('sr-only'); });
      bar.addEventListener('click', function (e) { var t = e.target.closest('[data-tab]'); if (t) { show(t.dataset.tab); try { history.replaceState(null, '', '#' + t.dataset.tab); } catch (x) {} } });
      var want = location.hash.slice(1); show(bar.querySelector('[data-tab="' + want + '"]') ? want : 'sweek');
      // D495: the links to the roll of honour open its tab
      window.addEventListener('hashchange', function () { var k = location.hash.slice(1); if (bar.querySelector('[data-tab="' + k + '"]')) { show(k); bar.scrollIntoView({ block: 'start' }); } }); })();
    </script>
</x-layouts.app>
