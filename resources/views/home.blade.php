<x-layouts.app :seo="$seo">
    {{-- Two arrangements, one markup. Below 1024px the phone order of D368, top to bottom as written here. From 1024px
         (owner-approved computer layout, 2026-12-02) a 12-column grid: the poster, one dateline, the front grid (the pick,
         the issue, a rail of small cards), then bands in their own order (lg:order-*). Wrappers are `contents` on a phone,
         so they change nothing there. --}}
    @if ($resume)
        {{-- C1: a signed-in reader with a reading history goes back to where they stopped (app.js opens it there, #resume-N).
             On a computer the same link sits at the top of the front grid's rail (below). --}}
        <section class="border-b-2 border-navy bg-peach-light lg:hidden" aria-labelledby="resume-h">
            <a href="{{ $resume->url() }}#resume-{{ $resume->progress }}" class="mx-auto flex max-w-[1320px] items-center gap-4 px-5 py-4 hover:bg-white">
                <span class="min-w-0 flex-1">
                    <span id="resume-h" class="block font-hand text-xl text-red">যেখানে থেমেছিলেন</span>
                    <span class="block font-serif text-xl font-bold leading-snug">{{ $resume->title }}</span>
                    <span class="block text-sm text-ink2">{{ $resume->authors->first()?->publicName() }} · {{ \App\Support\Bn::num((string) $resume->progress) }}% পড়েছেন</span>
                    <span class="mt-1.5 block h-2 max-w-[20rem] overflow-hidden rounded-full bg-white" aria-hidden="true"><span class="block h-full rounded-full bg-red" style="width: {{ $resume->progress }}%"></span></span>
                </span>
                <span class="flex h-12 flex-none items-center rounded-full bg-navy px-5 font-bold text-white">পড়া চালান →</span>
            </a>
        </section>
    @endif

    {{-- D288: one home page for everyone; on a phone the poster is a compact band (partials.home-hero) --}}
    @include('partials.home-hero')

    @php
        $bnToday = rescue(fn () => \App\Http\Controllers\BanglaCalendarController::todayLine(), null, false);
        $hasDateline = $bnToday || $onThisDay;
        // the front grid's columns on a computer: the pick 1–8 and the rail 9–12; from 1280px with an issue: pick 1–6, issue 7–9, rail 10–12
        $pickCols = $issue ? 'lg:col-span-8 xl:col-span-6' : 'lg:col-span-8';
        $rail = $issue ? 'lg:col-[9/13] xl:col-[10/13]' : 'lg:col-[9/13]';
        if ($issue) {
            $nowIn = now('Asia/Kolkata');
            $issueAt = $issue->published_at?->copy()->setTimezone('Asia/Kolkata');
            if (preg_match('/^(\d{4})-(\d{2})$/', $issue->slug, $ym)) {
                [$iy, $im] = [(int) $ym[1], (int) $ym[2]];
            } else {
                [$iy, $im] = $issueAt ? [(int) $issueAt->year, (int) $issueAt->month] : [0, 0];
            }
            // an issue comes out once a month (mid-month, D267): it is "this month's" until the next one, i.e. for about a month
            $issueThisMonth = $issueAt ? $issueAt->gte($nowIn->copy()->subDays(35)) : ($iy === (int) $nowIn->year && $im === (int) $nowIn->month);
            $issueMonth = $iy ? \App\Support\Bn::MONTHS[$im - 1].' '.\App\Support\Bn::year($iy) : null;
        }
    @endphp

    <div class="lg:overflow-x-clip">
    <div class="contents lg:mx-auto lg:grid lg:max-w-[1320px] lg:grid-cols-12 lg:grid-rows-[auto_auto_auto_auto_auto_auto_auto_1fr_auto] lg:gap-x-5 lg:px-8 xl:gap-x-6 xl:px-10 {{ $hasDateline ? 'lg:before:col-span-full lg:before:row-start-2 lg:before:-mx-[50vw] lg:before:mb-7 lg:before:h-0.5 lg:before:bg-navy' : 'lg:pt-7' }}" data-home="front">

    @if ($bnToday)
    {{-- D303: today's Bengali date, a slim line under the poster (a computer: one dateline with এই দিনে) --}}
    <a href="{{ \App\Support\BanglaDate::url() }}" class="block border-b-2 border-navy bg-peach-light lg:row-start-1 lg:border-0 lg:bg-transparent {{ $onThisDay ? 'lg:col-span-5 xl:col-span-4' : 'lg:col-span-12' }}" data-home="date">
        <span class="mx-auto flex min-h-11 max-w-[1320px] items-center gap-2 px-5 text-sm font-bold lg:min-h-[50px] lg:max-w-none lg:gap-2.5 lg:px-0 lg:text-[15px]"><svg aria-hidden="true" viewBox="0 0 24 24" class="h-5 w-5 flex-none" fill="none" stroke="#13212C" stroke-width="2"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg> <span class="lg:truncate">{{ $bnToday[0] }}</span> <span class="hidden font-semibold sm:inline lg:hidden">{{ $bnToday[1] }}</span> <span class="ml-auto whitespace-nowrap text-sky-night underline lg:ml-0">ক্যালেন্ডার →</span></span>
    </a>
    @endif

    @if ($issue)
    {{-- The month's issue, as a magazine on the stand: cover, name, editorial, and "পত্রিকা খুলুন" (owner, 2026-11-12).
         A computer: a navy card in the front grid (columns 7–9), at 1024px a slim strip under the pick. --}}
    <section class="border-b-2 border-navy bg-navy text-paper lg:col-span-12 lg:row-start-9 lg:mt-5 lg:rounded-2xl lg:border-0 xl:col-[7/10] xl:row-[4/9] xl:mt-0 xl:rounded-[18px]" aria-labelledby="issue-h" data-home="issue">
        <div class="mx-auto flex max-w-[1320px] flex-wrap items-center gap-5 px-5 py-6 sm:flex-nowrap lg:max-w-none lg:gap-4 lg:px-[18px] lg:py-3.5 xl:h-full xl:flex-wrap xl:content-between xl:items-start xl:gap-3.5 xl:p-[18px]">
            <a href="{{ \App\Support\Url::to('/sonkha/'.$issue->slug.'/boi') }}" class="relative block aspect-[1/1.41] w-24 flex-none overflow-hidden rounded-md border-2 border-paper bg-navy shadow-[4px_4px_0_#CB1B32] sm:w-28 lg:hidden xl:block xl:w-[100px]" aria-hidden="true" tabindex="-1">
                @if ($issue->cover_path)<picture class="contents">{!! \App\Support\Images::source($issue->cover_path, '112px') !!}<img src="{{ asset(ltrim($issue->cover_path, '/')) }}" alt="{{ $issue->title }}" class="absolute inset-0 h-full w-full object-cover" loading="lazy"></picture>@else<x-fan class="absolute -bottom-3 -right-6 w-28" stroke="#FFFBF4" />@endif
                <span class="absolute left-1.5 top-1 font-hand text-lg text-paper [text-shadow:0_1px_3px_#13212C]">হাতপাখা</span>
            </a>
            <div class="min-w-0 flex-1 lg:flex lg:items-baseline lg:gap-4 xl:block">
                <p class="text-sm font-bold text-peach lg:flex-none">{{ $issueThisMonth ? 'এই মাসের সংখ্যা' : 'সাম্প্রতিক সংখ্যা' }}</p>
                <h2 id="issue-h" class="font-display text-3xl font-extrabold leading-tight lg:text-xl xl:mt-1 xl:text-2xl">{{ $issue->title }}</h2>
                <p class="mt-1 text-peach-light lg:mt-0 lg:truncate lg:text-sm xl:mt-1 xl:whitespace-normal">@if ($issueMonth && ! str_contains($issue->title, \App\Support\Bn::year($iy)))<span class="hidden lg:inline">{{ $issueMonth }} · </span>@endif{{ \App\Support\Bn::num((string) $issueCount) }}টি লেখা@if ($issueEditorial)<span class="lg:hidden"> · সম্পাদকীয়: {{ $issueEditorial->title }}</span>@endif</p>
            </div>
            <div class="flex w-full flex-wrap gap-3 sm:w-auto lg:flex-none lg:gap-2 xl:w-full xl:flex-auto">
                <a href="{{ \App\Support\Url::to('/sonkha/'.$issue->slug.'/boi') }}" class="flex h-12 items-center rounded-full bg-red px-6 font-bold text-white lg:h-10 lg:px-4 lg:text-[15px]">পত্রিকা খুলুন</a>
                <a href="{{ $issue->url() }}" class="flex h-12 items-center rounded-full border-2 border-paper px-5 font-bold text-paper lg:h-10 lg:px-4 lg:text-[15px]">সূচি দেখুন</a>
            </div>
        </div>
    </section>
    @endif

    {{-- D232: last month's readers' choice, while it is news (a computer: one line at the foot of the rail) --}}
    @if ($readersChoice)
    <section class="border-b-2 border-dashed border-navy bg-peach-light {{ $rail }} lg:row-start-7 lg:mb-3 lg:rounded-2xl lg:border-2 lg:border-solid lg:bg-white" data-home="readers-choice">
        <div class="mx-auto flex max-w-[1320px] flex-wrap items-center gap-x-4 gap-y-2 px-5 py-4 lg:max-w-none lg:flex-col lg:items-start lg:gap-0 lg:px-3.5 lg:py-2.5">
            <span class="font-hand text-2xl text-red lg:font-sans lg:text-[13px] lg:font-extrabold">পাঠকের পছন্দ, {{ \App\Support\Feelings::monthLabel($readersChoice->readers_choice) }}</span>
            <span class="text-lg lg:line-clamp-1 lg:text-base"><a href="{{ $readersChoice->url() }}" class="border-b-2 border-red font-serif font-bold lg:border-0">“{{ $readersChoice->title }}”</a> — <x-byline :post="$readersChoice" /></span>
            <a href="{{ \App\Support\Url::to('/pathoker-pochhondo') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline lg:hidden">সব পছন্দ দেখুন</a>
        </div>
    </section>
    @endif

    @if ($onThisDay)
    <section class="border-b-2 border-dashed border-navy lg:row-start-1 lg:border-0 {{ $bnToday ? 'lg:col-span-7 xl:col-span-8' : 'lg:col-span-12' }}" data-home="on-this-day">
        <div class="mx-auto flex max-w-[1320px] flex-wrap items-center gap-x-4 gap-y-2 px-5 py-4 lg:min-h-[50px] lg:max-w-none lg:flex-nowrap lg:gap-x-2.5 lg:py-0 lg:pr-0 {{ $bnToday ? 'lg:border-l lg:border-rule lg:pl-6' : 'lg:pl-0' }}">
            <span class="font-hand text-2xl text-red lg:flex-none lg:text-[19px]">এই দিনে, {{ \App\Support\Bn::num(now()->year - $onThisDay->published_at->year) }} বছর আগে</span>
            <span class="text-lg lg:min-w-0 lg:truncate lg:text-[15px]">হাতপাখায় ছাপা হয়েছিল <a href="{{ $onThisDay->url() }}" class="border-b-2 border-red font-serif font-bold lg:border-b">“{{ $onThisDay->title }}”</a> — <x-byline :post="$onThisDay" /></span>
        </div>
    </section>
    @endif

    {{-- the rail's top line up with the pick's card (below its label) --}}
    <span class="hidden lg:block lg:h-12 lg:row-start-3 {{ $rail }}" aria-hidden="true"></span>

    @if ($resume)
        {{-- C1 on a computer: the top of the rail --}}
        <a href="{{ $resume->url() }}#resume-{{ $resume->progress }}" class="hidden hover:bg-white lg:row-start-4 lg:mb-3 lg:flex lg:flex-col lg:gap-0.5 lg:rounded-2xl lg:border-2 lg:border-navy lg:bg-peach-light lg:px-3.5 lg:py-3 {{ $rail }}" data-home="resume-rail">
            <span class="text-[13px] font-extrabold text-red">যেখানে থেমেছিলেন</span>
            <span class="line-clamp-1 font-serif text-lg font-bold leading-snug">{{ $resume->title }}</span>
            <span class="text-sm text-ink2">{{ $resume->authors->first()?->publicName() }} · {{ \App\Support\Bn::num((string) $resume->progress) }}% পড়েছেন</span>
            <span class="mt-1 block h-1.5 overflow-hidden rounded-full bg-white" aria-hidden="true"><span class="block h-full rounded-full bg-red" style="width: {{ $resume->progress }}%"></span></span>
        </a>
    @endif

    {{-- D174: the daily word game, one tap from the front page (a computer: one compact row in the rail) --}}
    <section class="border-b-2 border-navy bg-peach-light {{ $rail }} lg:row-start-6 lg:mb-3 lg:overflow-hidden lg:rounded-2xl lg:border-2" data-home="game">
        {{-- D330 (UX panel): to the games' own page, not one game; a signed-in player sees how today stands --}}
        @php
            $gToday = auth()->check() ? \App\Support\GameScores::today(auth()->user()) : null;
            $gDone = $gToday ? collect($gToday['groups'])->where('done', true)->count() : 0;
        @endphp
        <a href="{{ \App\Support\Url::to('/khela/aaj') }}" class="mx-auto flex max-w-[1320px] flex-wrap items-center justify-between gap-x-4 gap-y-3 px-5 py-4 hover:bg-white sm:flex-nowrap lg:max-w-none lg:gap-x-2.5 lg:px-3.5 lg:py-2.5">
            {{-- D485: beside this month's cover the rail is three columns wide from 1280px: the two tiles, the label and the
                 button did not fit and "খেলুন" sat on the label. The tiles (decoration) step aside there. --}}
            <span class="flex flex-none gap-1 {{ $issue ? 'xl:hidden' : '' }}" aria-hidden="true" data-game-tiles>@foreach (['খে', 'লা'] as $t)<span class="flex h-11 w-11 items-center justify-center rounded-xl border-2 border-navy bg-white font-serif text-lg font-bold shadow-[2px_2px_0_#13212C] lg:h-[34px] lg:w-[34px] lg:rounded-lg lg:text-base {{ $loop->even ? '-rotate-3' : 'rotate-2' }}">{{ $t }}</span>@endforeach</span>
            <span class="order-last min-w-0 basis-full sm:order-none sm:flex-1 sm:basis-0"><span class="block text-lg font-extrabold leading-tight lg:whitespace-nowrap lg:text-base">আজকের খেলা</span>
                @if ($gToday && $gDone)<span class="block text-sm text-ink2 lg:text-xs">@if ($gDone >= 3)আজকের দিন পূর্ণ ✓ · {{ \App\Support\Bn::num((string) $gToday['total']) }} / ৩০০ @else আজ {{ \App\Support\Bn::num((string) $gToday['total']) }} / ৩০০ · আর {{ \App\Support\Bn::num((string) (3 - $gDone)) }}টা খেলা বাকি @endif</span>
                @else<span class="block text-sm text-ink2 lg:hidden">রোজ নতুন শব্দ-খেলা, ধাঁধা, শব্দজব্দ, বানান আর আরও কয়েকটা খেলা। মিনিট দশেক লাগে।</span>@endif</span>
            <span class="flex h-11 flex-none items-center rounded-full bg-red px-5 font-bold text-white lg:h-[38px] lg:px-4">খেলুন</span>
        </a>
    </section>

    {{-- D175: পাঠকের কলম. D266 (UX reviews): two states. While the week's picks are fresh (Sunday 8am to Monday
         afternoon) the best one is quoted with "দশটি লেখা পড়ুন"; the rest of the week the theme invites with its deadline.
         A computer: a sky card in the rail. --}}
    @php
        $kolom = \App\Models\ReaderPrompt::current();
        $kolomLast = \App\Models\ReaderPrompt::where('status', 'published')->where('published_at', '>', now()->subHours(30))->latest('published_at')->first();
        $kolomTop = $kolomLast?->picked()->first();
        $kolomRail = $rail.' lg:row-start-5 lg:mb-3 lg:overflow-hidden lg:rounded-2xl lg:border-2 lg:bg-sky-tint';
    @endphp
    @if ($kolomTop)
    <section class="border-b-2 border-navy bg-sky-tint {{ $kolomRail }}" data-home="kolom">
        <a href="{{ $kolomLast->url() }}" class="mx-auto block max-w-[1320px] px-5 py-5 hover:bg-white lg:max-w-none lg:px-4 lg:py-3.5">
            <span class="font-hand text-2xl text-red lg:font-sans lg:text-[13px] lg:font-extrabold">পাঠকের কলম · এ সপ্তাহের সেরা</span>
            <span class="mt-2 block font-serif text-xl leading-relaxed sm:text-2xl lg:mt-1 lg:line-clamp-3 lg:text-lg">“{{ \Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', $kolomTop->body), 70) }}”</span>
            <span class="mt-1 block text-base font-bold lg:text-sm">— {{ $kolomTop->shownName() }}</span>
            <span class="mt-3 inline-flex h-12 items-center rounded-full bg-red px-6 text-lg font-bold text-white shadow-[3px_3px_0_#13212C] lg:mt-2.5 lg:h-10 lg:px-4 lg:text-base lg:shadow-none">দশটি লেখা পড়ুন →</span>
        </a>
    </section>
    @elseif ($kolom && $kolom->isOpen())
    <section class="border-b-2 border-navy bg-peach-light {{ $kolomRail }}" data-home="kolom">
        <a href="{{ \App\Support\Url::to('/kolom') }}#form" class="mx-auto block max-w-[1320px] px-5 py-5 hover:bg-peach lg:max-w-none lg:px-4 lg:py-3.5 lg:hover:bg-white">
            <span class="flex flex-wrap items-center justify-between gap-2">
                <span class="font-hand text-2xl text-red lg:font-sans lg:text-[13px] lg:font-extrabold">পাঠকের কলম</span>
                @if ($kolom->closes_at)<span class="rounded-full bg-navy px-3 py-1 text-sm font-bold text-white lg:px-2 lg:py-0.5 lg:text-xs">শেষ {{ $kolom->deadlineLabel() }}</span>@endif
            </span>
            <span class="mt-1 block font-serif text-3xl font-extrabold leading-tight lg:line-clamp-2 lg:text-xl">“{{ $kolom->title }}”</span>
            <span class="mt-1 block text-lg text-navy lg:line-clamp-2 lg:text-sm">{{ \App\Models\ReaderPrompt::KINDS[$kolom->kind] }}। এ সপ্তাহের বিষয়ে এক মিনিটে লিখুন, সেরা দশটি {{ \App\Support\Kolom::RESULT_WHEN }} ছাপা হবে।</span>
            <span class="mt-3 inline-flex h-12 items-center rounded-full bg-red px-6 text-lg font-bold text-white shadow-[3px_3px_0_#13212C] lg:mt-2.5 lg:h-10 lg:px-4 lg:text-base lg:shadow-none">এক মিনিটে লিখুন →</span>
        </a>
    </section>
    @else
    {{-- D449: Saturday evening to Monday morning, when the week's theme is closed and no fresh picks are out, the slot
         was empty (a computer: the rail held only the game). It now says when the next theme comes and, when an earlier
         week has chosen entries, quotes the best one. Real entries only. --}}
    @php
        $kolomPast = \App\Models\ReaderPrompt::where('status', 'published')->latest('published_at')->first();
        $kolomPastTop = $kolomPast?->picked()->first();
    @endphp
    <section class="border-b-2 border-navy bg-sky-tint {{ $kolomRail }}" data-home="kolom" data-kolom="between">
        <a href="{{ $kolomPastTop ? $kolomPast->url() : \App\Support\Url::to('/kolom') }}" class="mx-auto block max-w-[1320px] px-5 py-5 hover:bg-white lg:max-w-none lg:px-4 lg:py-3.5">
            <span class="flex flex-wrap items-center justify-between gap-2">
                <span class="font-hand text-2xl text-red lg:font-sans lg:text-[13px] lg:font-extrabold">পাঠকের কলম</span>
                <span class="rounded-full bg-navy px-3 py-1 text-sm font-bold text-white lg:px-2 lg:py-0.5 lg:text-xs">নতুন বিষয় সোমবার সকালে</span>
            </span>
            @if ($kolomPastTop)
                <span class="mt-2 block font-serif text-xl leading-relaxed sm:text-2xl lg:mt-1 lg:line-clamp-3 lg:text-lg">“{{ \Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', $kolomPastTop->body), 70) }}”</span>
                <span class="mt-1 block text-base font-bold lg:text-sm">— {{ $kolomPastTop->shownName() }} · “{{ $kolomPast->title }}”</span>
                <span class="mt-3 inline-flex h-12 items-center rounded-full bg-red px-6 text-lg font-bold text-white shadow-[3px_3px_0_#13212C] lg:mt-2.5 lg:h-10 lg:px-4 lg:text-base lg:shadow-none">পাঠকদের লেখা পড়ুন →</span>
            @else
                <span class="mt-1 block font-serif text-3xl font-extrabold leading-tight lg:text-xl">এ সপ্তাহের লেখা নেওয়া শেষ</span>
                <span class="mt-1 block text-lg text-navy lg:text-sm">প্রতি সোমবার একটি নতুন বিষয়। এক মিনিটে লিখুন, লগ-ইন লাগে না।</span>
                <span class="mt-3 inline-flex h-12 items-center rounded-full bg-red px-6 text-lg font-bold text-white shadow-[3px_3px_0_#13212C] lg:mt-2.5 lg:h-10 lg:px-4 lg:text-base lg:shadow-none">পাঠকের কলম দেখুন →</span>
            @endif
        </a>
    </section>
    @endif

    {{-- D368 (owner approved the phone mock-up, "build all of it", 2026-12-02): everything below পাঠকের কলম is built
         with pictures, in this order: the pick, today's pieces, an ad, serials, "কী পড়বেন আজ?", the collection, an ad,
         the writers, readers' letters, an ad, the e-mail letter and জেনে রাখুন. --}}
    @php
        // the first line of a piece, as plain text (for the cards: never HTML)
        $opening = function ($p, int $chars = 170) {
            $html = $p->isPoem() ? \App\Support\Excerpt::lines((string) $p->body_html, 2) : \App\Support\Excerpt::prose((string) $p->body_html, $chars);
            $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(preg_replace('~<br\s*/?>|</p>~i', ' ', $html)), ENT_QUOTES | ENT_HTML5)));

            return $text !== '' && $text !== $p->title ? \Illuminate\Support\Str::limit($text, $chars) : null;
        };
        $byline = fn ($p) => $p->authors->map(fn ($a) => $a->publicName())->filter()->join(', ');
        // D485: an episode after the free ones stops a signed-out visitor at the sign-in box (D436). For that visitor a
        // home card that would open such an episode leads to the serial's own page instead, and says so: the serial's
        // name and "প্রথম পর্ব থেকে পড়ুন". Signed-in readers go to the episode as before. The wall itself is unchanged.
        $hpGuest = ! auth()->check();
        $fromStart = fn ($p) => $hpGuest && $p && $p->serial_id && \App\Support\SerialGate::inRange($p) ? $p->serial : null;
        $fromStartLine = 'ধারাবাহিক · প্রথম পর্ব থেকে পড়ুন';
        $debutIds = rescue(fn () => \App\Support\Debut::ids(), [], false);
        // a computer: the band heading sits on a 2px navy rule, "সব →" on the right
        $bandHead = 'lg:mb-5 lg:border-t-2 lg:border-navy lg:pt-3';
        $bandH2 = 'lg:text-[32px] lg:leading-tight';
    @endphp

    @if ($poemOfDay)
        @php
            $pk = $poemOfDay;
            $why = $isPick && $pickNote ? $pickNote : null;
            $pkOpen = $why ? null : $opening($pk, 200);
            $pkImg = $pk->hasCardImage();
        @endphp
        {{-- সম্পাদকের পছন্দ: the owner's weekly pick (D48, D78: with the editor's reason), else the piece of the day --}}
        <section class="mx-auto max-w-[1320px] px-4 pb-6 pt-10 sm:px-5 md:pt-14 lg:col-start-1 lg:row-[3/9] lg:mx-0 lg:max-w-none lg:p-0 {{ $pickCols }}" aria-labelledby="pick-h" data-home="pick">
            <h2 id="pick-h" class="font-hand text-2xl text-red md:text-3xl lg:text-2xl lg:leading-9">{{ $isPick ? 'সম্পাদকের পছন্দ' : 'আজকের '.$pk->kindLabel() }}</h2>
            <a href="{{ $pk->url() }}" class="group mt-3 flex flex-col overflow-hidden rounded-[22px] border-2 border-navy bg-white shadow-[5px_5px_0_#13212C] lg:min-h-[300px] lg:rounded-[18px] xl:min-h-[360px] {{ $pkImg ? 'md:grid md:grid-cols-2' : '' }}">
                @if ($pkImg)
                    @include('partials.home-cover', ['path' => $pk->featured_image_path, 'w' => $pk->featured_image_width, 'h' => $pk->featured_image_height, 'alt' => $pk->featured_image_alt ?: $pk->title,
                        'sizes' => '(max-width: 768px) 100vw, 660px', 'class' => 'block h-[190px] w-full border-b-2 border-navy object-cover sm:h-[300px] md:h-full md:min-h-[360px] md:border-b-0 md:border-r-2 lg:h-0 lg:min-h-full'])
                @endif
                <span class="flex flex-col gap-2 px-[18px] pb-[18px] pt-4 md:justify-center md:p-9 lg:p-[22px]">
                    <span class="flex flex-wrap items-center gap-1.5"><span class="text-sm font-bold text-red lg:text-[13px] lg:font-extrabold">@if ($pk->section){{ $pk->section->name_bn }} · @endif{{ \App\Support\Bn::num((string) $pk->reading_minutes) }} মিনিটের পাঠ</span>@if (in_array($pk->id, $debutIds, true))<span class="inline-block rounded-full bg-sky-tint px-2 py-px text-xs font-bold text-sky-night" data-debut>নতুন কলম</span>@endif</span>
                    <span class="font-serif text-[28px] font-bold leading-tight group-hover:text-red md:text-4xl lg:line-clamp-3 lg:text-[28px] lg:leading-[1.25] xl:text-[32px]">{{ $pk->title }}</span>
                    <span class="text-[15px] text-ink2 lg:text-sm">{{ $byline($pk) }}</span>
                    @if ($why)
                        <span class="mt-1 block border-l-[3px] border-red pl-3">
                            <span class="block text-sm font-bold text-red lg:text-[13px] lg:font-extrabold">কেন পছন্দ</span>
                            <span class="block font-serif text-[17px] leading-relaxed lg:line-clamp-4 lg:text-base lg:leading-[1.7]">{{ $why }}</span>
                        </span>
                    @elseif ($pkOpen)
                        <span class="mt-1 block border-l-[3px] border-red pl-3 font-serif text-[17px] leading-relaxed lg:line-clamp-4 lg:text-base lg:leading-[1.7]">{{ $pkOpen }}</span>
                    @endif
                    <span class="mt-1 inline-flex min-h-[46px] items-center self-start rounded-full bg-red px-5 font-bold text-white lg:min-h-11">পুরো {{ $pk->kindLabel() }} পড়ুন →</span>
                </span>
            </a>
        </section>
    @endif

    </div>{{-- the front grid --}}
    </div>

    @php
        // D485: for a guest, two gated episodes of one serial would be two cards with the same name and link: one card a serial
        $todayPieces = $newest->reject(fn ($p) => $p->id === $poemOfDay?->id)
            ->unique(fn ($p) => ($sr = $fromStart($p)) ? 'serial-'.$sr->id : 'piece-'.$p->id)->take(4)->values();
    @endphp
    <div class="contents lg:mx-auto lg:mt-16 lg:grid lg:max-w-[1320px] lg:grid-cols-12 lg:gap-x-5 lg:gap-y-16 lg:px-8 lg:pb-4 xl:gap-x-6 xl:px-10" data-home="bands">
    @if ($todayPieces->isNotEmpty())
        {{-- আজকের লেখা (D288): the newest pieces, the first large with its opening line; "নতুন কলম" marks a first piece.
             A computer: columns 1–8 beside ধারাবাহিক (full width at 1024px) --}}
        <section class="mx-auto max-w-[1320px] px-4 py-6 sm:px-5 lg:order-1 lg:col-span-12 lg:mx-0 lg:max-w-none lg:p-0 {{ $serials->isNotEmpty() ? 'xl:col-span-8' : '' }}" aria-labelledby="today-h" data-home="today">
            <div class="flex items-baseline justify-between gap-3 {{ $bandHead }}">
                <h2 id="today-h" class="font-display text-[26px] font-extrabold md:text-4xl {{ $bandH2 }}">আজকের লেখা</h2>
                <a href="{{ \App\Support\Url::to('/notun-lekha') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night" aria-label="গত পাঁচ দিনের সব নতুন লেখা">সব নতুন লেখা →</a>
            </div>
            <div class="mt-3 grid gap-4 md:grid-cols-[1.15fr_1fr] md:items-start md:gap-8 lg:mt-0 lg:grid-cols-[5fr_3fr] lg:gap-6">
                @php $f = $todayPieces->first(); $fS = $fromStart($f); @endphp
                <a href="{{ $fS ? $fS->url() : $f->url() }}" @if ($fS) data-from-start @endif class="group flex flex-col overflow-hidden rounded-[18px] border-2 border-navy bg-white hover:shadow-[4px_4px_0_#13212C] lg:overflow-visible lg:rounded-none lg:border-0 lg:bg-transparent lg:hover:shadow-none">
                    @if ($f->hasCardImage())
                        @include('partials.home-cover', ['path' => $f->featured_image_path, 'w' => $f->featured_image_width, 'h' => $f->featured_image_height, 'alt' => $f->featured_image_alt ?: $f->title,
                            'sizes' => '(max-width: 768px) 100vw, 640px', 'class' => 'block h-[200px] w-full border-b-2 border-navy object-cover sm:h-[280px] lg:aspect-[3/2] lg:h-auto lg:rounded-2xl lg:border-2'])
                    @endif
                    <span class="flex flex-col gap-1 px-4 py-3.5 lg:px-0 lg:pb-0 lg:pt-3">
                        <span class="flex flex-wrap items-center gap-1.5"><span class="text-sm font-bold text-red">@if ($f->section){{ $f->section->name_bn }} · @endif{{ \App\Support\Bn::num((string) $f->reading_minutes) }} মিনিট</span>@if (in_array($f->id, $debutIds, true))<span class="inline-block rounded-full bg-sky-tint px-2 py-px text-xs font-bold text-sky-night" data-debut>নতুন কলম</span>@endif</span>
                        <span class="font-serif text-[22px] font-bold leading-snug group-hover:text-red md:text-[26px] xl:text-[28px]">{{ $fS ? $fS->title : $f->title }}</span>
                        @if ($fS)<span class="font-serif text-[15px] leading-relaxed text-ink2 lg:text-base">{{ $fromStartLine }} <span aria-hidden="true">→</span></span>
                        @elseif ($fOpen = $opening($f))<span class="line-clamp-3 font-serif text-[15px] leading-relaxed text-ink2 lg:text-base">{{ $fOpen }}</span>@endif
                        <span class="text-sm font-bold">{{ $byline($f) }}</span>
                    </span>
                </a>
                @if ($todayPieces->count() > 1)
                    <ul class="flex flex-col gap-4 lg:gap-0 lg:divide-y lg:divide-rule">
                        @foreach ($todayPieces->slice(1) as $p)
                            @php $pS = $fromStart($p); @endphp
                            <li class="lg:py-3 lg:first:pt-0">
                                <a href="{{ $pS ? $pS->url() : $p->url() }}" @if ($pS) data-from-start @endif class="group flex items-center gap-3 lg:items-start lg:gap-3.5">
                                    @if ($p->hasCardImage())
                                        @include('partials.home-cover', ['path' => $p->featured_image_path, 'w' => 112, 'h' => 84, 'alt' => '', 'sizes' => '112px',
                                            'class' => 'h-[84px] w-[112px] flex-none rounded-xl border-2 border-navy object-cover'])
                                    @else
                                        <x-title-card :post="$p" size="sm" class="h-[84px] w-[112px] flex-none !aspect-auto !rounded-xl border-2 border-navy" />
                                    @endif
                                    <span class="flex min-w-0 flex-col gap-0.5">
                                        <span class="flex flex-wrap items-center gap-1.5">@if ($p->section)<span class="text-sm font-bold text-red">{{ $p->section->name_bn }}</span>@endif @if (in_array($p->id, $debutIds, true))<span class="inline-block rounded-full bg-sky-tint px-2 py-px text-xs font-bold text-sky-night" data-debut>নতুন কলম</span>@endif</span>
                                        <span class="line-clamp-2 font-serif text-lg font-bold leading-snug group-hover:text-red">{{ $pS ? $pS->title : $p->title }}</span>
                                        <span class="text-sm text-ink2">@if ($pS){{ $fromStartLine }}@else{{ $byline($p) }} · {{ \App\Support\Bn::num((string) $p->reading_minutes) }} মিনিট@endif</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    @endif

    {{-- D361 (B1): the third ad, about three phone screens down, between two whole sections (a computer: its own row after the first band) --}}
    <x-ad-slot spot="home_3" :height="250" class="mx-auto max-w-[1100px] px-5 lg:order-3 lg:col-span-12 lg:my-0 lg:w-full lg:max-w-[970px] lg:px-0" />

    @if ($serials->isNotEmpty())
        {{-- D108: running serials, each card straight to its newest episode; a row to swipe on a phone, three rows beside
             আজকের লেখা on a computer (a row of three cards at 1024px) --}}
        <section class="mx-auto max-w-[1320px] py-6 pl-4 sm:px-5 lg:order-2 lg:col-span-12 lg:mx-0 lg:max-w-none lg:p-0 {{ $todayPieces->isNotEmpty() ? 'xl:col-span-4' : '' }}" aria-labelledby="serials-h" data-home="serials">
            <div class="flex items-baseline justify-between gap-3 pr-4 sm:pr-0 lg:border-t-2 lg:border-navy lg:pt-3">
                <h2 id="serials-h" class="font-display text-[26px] font-extrabold md:text-4xl {{ $bandH2 }}">ধারাবাহিক</h2>
                <a href="{{ \App\Support\Url::to('/dharabahik') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night" aria-label="সব ধারাবাহিক">সব →</a>
            </div>
            <p class="pr-4 text-sm text-ink2 lg:mb-3">রোজ সকালে নতুন পর্ব<span class="sm:hidden"> · পাশে সরিয়ে দেখুন</span></p>
            <ul class="mt-3 flex snap-x gap-3 overflow-x-auto pb-3 pr-4 pt-0.5 sm:grid sm:grid-cols-2 sm:gap-5 sm:overflow-visible sm:pr-0 lg:grid-cols-3 xl:mt-0 xl:flex xl:flex-col xl:gap-0 xl:divide-y xl:divide-rule xl:p-0">
                @foreach ($serials as $s)
                    @php $ep = $s->latestEpisode(); $pic = $s->picture(); $sS = $fromStart($ep); @endphp
                    <li class="w-[250px] flex-none snap-start sm:w-auto">
                        <a href="{{ $sS ? $s->url() : ($ep?->url() ?? $s->url()) }}" @if ($sS) data-from-start @endif class="group flex h-full flex-col overflow-hidden rounded-[18px] border-2 border-navy bg-white shadow-[4px_4px_0_#13212C] xl:flex-row xl:items-center xl:gap-3.5 xl:overflow-visible xl:rounded-none xl:border-0 xl:bg-transparent xl:py-3 xl:shadow-none">
                            @if ($pic)
                                @include('partials.home-cover', ['path' => $pic['path'], 'w' => $pic['width'], 'h' => $pic['height'], 'alt' => '', 'sizes' => '(max-width: 640px) 250px, 420px',
                                    'class' => 'block h-[150px] w-full border-b-2 border-navy object-cover sm:h-[200px] xl:h-[90px] xl:w-[120px] xl:flex-none xl:rounded-xl xl:border-2'])
                            @endif
                            <span class="flex flex-1 flex-col gap-1 px-3.5 py-3 xl:min-w-0 xl:gap-0.5 xl:p-0">
                                @if ($ep && $ep->published_at->gt(now()->subDays(7)))<span class="self-start rounded-full bg-red px-2 py-0.5 text-xs font-bold text-white">নতুন পর্ব</span>@endif
                                <span class="text-sm font-bold text-red xl:text-ink2">{{ filled($s->genre) ? $s->genre.' · ' : '' }}{{ $s->cadenceShort() }}</span>
                                <span class="font-serif text-xl font-bold leading-snug group-hover:text-red xl:text-[19px]">{{ $s->title }}</span>
                                @if ($sS)<span class="line-clamp-1 text-sm text-ink2">প্রথম পর্ব থেকে পড়ুন · {{ \App\Support\Bn::num((string) $ep->episode_no) }}টি পর্ব বেরিয়েছে</span>
                                @elseif ($ep)<span class="line-clamp-1 text-sm text-ink2">{{ $ep->episodeLabel() }}</span>@endif
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- কী পড়বেন আজ? (D368): picture tiles to the sections, live topics and the children's pages, then topic chips
         (a computer: the chips on the heading row, the tiles in one row) --}}
    @php
        $topicsLive = \App\Support\Topics::live();
        $chips = collect(['bhuter-golpo', 'birohor-kobita'])->filter(fn ($t) => isset($topicsLive[$t]))->map(fn ($t) => [\App\Support\Topics::name($t), \App\Support\Topics::url($t)])->values();
        $debutFirst = $debutIds ? \App\Models\Post::published()->whereKey($debutIds[0])->first() : null;
        $tileTints = ['bg-sky-tint', 'bg-peach-light', 'bg-sky-light', 'bg-pink/25', 'bg-peach', 'bg-sky-tint'];
        // one row of tiles from 1280px: six tiles take two columns each, fewer tiles widen
        $tileCols = [1 => 'xl:grid-cols-1', 2 => 'xl:grid-cols-2', 3 => 'xl:grid-cols-3', 4 => 'xl:grid-cols-4', 5 => 'xl:grid-cols-5', 6 => 'xl:grid-cols-6'][min(6, max(1, count($tiles)))];
    @endphp
    <section class="mx-auto max-w-[1320px] px-4 py-6 sm:px-5 lg:order-4 lg:col-span-12 lg:mx-0 lg:grid lg:max-w-none lg:grid-cols-[1fr_auto] lg:items-baseline lg:gap-x-6 lg:border-t-2 lg:border-navy lg:p-0 lg:pt-3" aria-labelledby="choose-h" data-home="choose">
        <h2 id="choose-h" class="font-display text-[26px] font-extrabold md:text-4xl lg:col-start-1 lg:row-start-1 {{ $bandH2 }}">কী পড়বেন আজ?</h2>
        @if ($tiles)
            <ul class="mt-3 grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-5 lg:col-span-2 lg:row-start-2 lg:mt-5 {{ $tileCols }}">
                @foreach ($tiles as $i => $t)
                    <li>
                        <a href="{{ $t['url'] }}" class="group flex h-full flex-col overflow-hidden rounded-2xl border-2 border-navy bg-white hover:shadow-[4px_4px_0_#13212C]">
                            @if ($t['img'])
                                @include('partials.home-cover', ['path' => $t['img'][0], 'w' => $t['img'][1], 'h' => $t['img'][2], 'alt' => '', 'sizes' => '(max-width: 768px) 50vw, 420px',
                                    'class' => 'block h-24 w-full border-b-2 border-navy object-cover md:h-40 lg:aspect-[4/3] lg:h-auto'])
                            @else
                                <span class="relative block h-24 overflow-hidden border-b-2 border-navy md:h-40 lg:aspect-[4/3] lg:h-auto {{ $tileTints[$i % 6] }}" aria-hidden="true"><x-fan class="absolute -bottom-6 -right-6 w-28 opacity-30 md:w-40" :colors="['#13212C', '#CB1B32']" :hub="null" /></span>
                            @endif
                            <span class="px-3 py-2 text-lg font-extrabold group-hover:text-red lg:px-3.5 lg:py-2.5 lg:text-[19px]">{{ $t['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
        <div class="mt-3 flex flex-wrap gap-2 lg:col-start-2 lg:row-start-1 lg:mt-0 lg:justify-end">
            @foreach ($chips as [$name, $url])
                <a href="{{ $url }}" class="inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-3.5 font-bold hover:bg-peach-light lg:text-[15px]">{{ $name }}</a>
            @endforeach
            @if ($debutFirst)
                <a href="{{ ($dS = $fromStart($debutFirst)) ? $dS->url() : $debutFirst->url() }}" class="inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-3.5 font-bold hover:bg-peach-light lg:text-[15px]" title="{{ $dS ? $dS->title : $debutFirst->title }}">নতুন কলম</a>
            @endif
            <a href="{{ \App\Support\Url::to('/bishoy') }}" class="inline-flex min-h-11 items-center rounded-full bg-navy px-3.5 font-bold text-white lg:text-[15px]">সব বিষয় →</a>
        </div>
    </section>

    @include('partials.home-tools')

    @if ($collection && $collectionPosts->isNotEmpty())
        {{-- D97: the collection in season. D289: three of a pool shown per visit; the first of them large (D368).
             A computer: one peach panel in three parts (about it, the first piece large, two rows). --}}
        <section class="mx-auto max-w-[1320px] px-4 py-6 sm:px-5 lg:order-5 lg:col-span-12 lg:mx-0 lg:max-w-none lg:p-0" aria-labelledby="col-h" data-home="collection">
            <div class="flex flex-col gap-3 rounded-[22px] border-2 border-navy bg-peach-light p-[18px] md:p-8 lg:grid lg:grid-cols-3 lg:grid-rows-[auto_1fr] lg:items-start lg:gap-x-7 lg:gap-y-[18px] lg:rounded-3xl">
                <div class="lg:col-start-1 lg:row-start-1">
                    <p class="font-hand text-[22px] text-red">সংকলন</p>
                    <h2 id="col-h" class="font-display text-[28px] font-extrabold leading-tight md:text-4xl lg:text-[34px]"><a href="{{ $collection->url() }}" class="hover:text-red">{{ $collection->title }}</a></h2>
                    @if ($collection->intro)<p class="mt-1 line-clamp-2 max-w-[65ch] font-serif text-ink2 lg:mt-2.5 lg:line-clamp-5 lg:leading-[1.75] lg:text-navy">{{ \Illuminate\Support\Str::limit($collection->intro, 220) }}</p>@endif
                </div>
                <ul class="flex flex-col gap-3 md:grid md:grid-cols-2 md:gap-x-6 lg:col-span-2 lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:grid-rows-[auto_1fr] lg:items-start lg:gap-x-7 lg:gap-y-0" data-rotate="3" data-shelf="col">
                    @foreach ($collectionPosts as $i => $p)
                        @php $meta = $byline($p).($p->section ? ' · '.$p->section->name_bn : ''); @endphp
                        <li data-pid="{{ $p->id }}" @if ($i === 0) data-first @endif @if ($i >= 3) hidden @endif class="group md:data-[first]:row-span-2 lg:nth-2:pb-3 lg:nth-3:border-t lg:nth-3:border-rule lg:nth-3:pt-3">
                            <a href="{{ $p->url() }}" class="hidden flex-col overflow-hidden rounded-2xl border-2 border-navy bg-white hover:shadow-[4px_4px_0_#13212C] group-data-[first]:flex lg:overflow-visible lg:rounded-none lg:border-0 lg:bg-transparent lg:hover:shadow-none">
                                @if ($p->hasCardImage())
                                    @include('partials.home-cover', ['path' => $p->featured_image_path, 'w' => $p->featured_image_width, 'h' => $p->featured_image_height, 'alt' => '', 'sizes' => '(max-width: 768px) 100vw, 600px',
                                        'class' => 'block h-[170px] w-full border-b-2 border-navy object-cover md:h-[240px] lg:aspect-[3/2] lg:h-auto lg:rounded-2xl lg:border-2'])
                                @endif
                                <span class="flex flex-col gap-0.5 px-3.5 py-3 lg:px-0 lg:pb-0 lg:pt-2.5">
                                    <span class="font-serif text-xl font-bold leading-snug lg:text-[22px]">{{ $p->title }}</span>
                                    <span class="text-sm text-ink2">{{ $meta }}</span>
                                </span>
                            </a>
                            <a href="{{ $p->url() }}" class="flex items-center gap-3 group-data-[first]:hidden lg:items-start lg:gap-3.5">
                                @if ($p->hasCardImage())
                                    @include('partials.home-cover', ['path' => $p->featured_image_path, 'w' => 84, 'h' => 64, 'alt' => '', 'sizes' => '(max-width: 1023px) 84px, 112px',
                                        'class' => 'h-16 w-[84px] flex-none rounded-[10px] border-2 border-navy object-cover lg:h-[84px] lg:w-[112px] lg:rounded-xl'])
                                @else
                                    <x-title-card :post="$p" size="sm" class="h-16 w-[84px] flex-none !aspect-auto !rounded-[10px] border-2 border-navy lg:h-[84px] lg:w-[112px] lg:!rounded-xl" />
                                @endif
                                <span class="flex min-w-0 flex-col"><span class="line-clamp-2 font-serif text-[17px] font-bold leading-snug lg:text-lg">{{ $p->title }}</span><span class="text-sm text-ink2">{{ $meta }}</span></span>
                            </a>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ $collection->url() }}" class="inline-flex min-h-[46px] items-center self-start rounded-full bg-navy px-[18px] font-bold text-white lg:col-start-1 lg:row-start-2 lg:justify-self-start">পুরো সংকলন ({{ \App\Support\Bn::num((string) count((array) $collection->post_ids)) }}টি লেখা) →</a>
            </div>
        </section>
    @endif

    <x-ad-slot spot="home" :height="250" class="mx-auto max-w-[1100px] px-5 lg:order-6 lg:col-span-12 lg:my-0 lg:w-full lg:max-w-[970px] lg:px-0" />

    @php
        $ms = $milestones->reject(fn ($m) => $spotlight && $m->author_id === $spotlight->id)->values();
        $firsts = $ms->where('kind', 'first')->values();
        $others = $ms->where('kind', '!=', 'first')->values();
        $msLink = fn ($m) => $m->post?->isLive() ? $m->post->url() : $m->author->url();
        $hasWriters = $spotlight || $ms->isNotEmpty();
    @endphp
    @if ($hasWriters)
        {{-- লেখকদের কথা (D66, D78): the month's honoured writer, then the writers' milestones the owner approved, in one line
             (a computer: columns 1–7, beside পাঠকের চিঠি) --}}
        <section class="mx-auto max-w-[1320px] px-4 py-6 sm:px-5 lg:order-7 lg:mx-0 lg:max-w-none lg:p-0 {{ $letters->isNotEmpty() ? 'lg:col-span-7' : 'lg:col-span-12' }}" aria-labelledby="writers-h" data-home="writers">
            <div class="flex items-baseline justify-between gap-3 {{ $bandHead }}">
                <h2 id="writers-h" class="font-display text-[26px] font-extrabold md:text-4xl {{ $bandH2 }}">লেখকদের কথা</h2>
                <a href="{{ \App\Support\Url::to('/lekhok') }}" class="hidden min-h-11 items-center font-bold text-sky-night lg:inline-flex">সব লেখক →</a>
            </div>
            <div class="mt-3 grid gap-3 md:grid-cols-[1.4fr_1fr] md:items-start md:gap-6 lg:mt-0 lg:grid-cols-1 lg:gap-3.5">
                @if ($sp = $spotlight)
                    @php
                        // D78: an exact line from the piece (checked when given); one that stops at a comma is shown as cut, never completed
                        $quote = $sp->honour_quote && $spotlightPost && $sp->honour_post_id === $spotlightPost->id ? $sp->honour_quote : null;
                        $quote = $quote && preg_match('/[,;:—–-]$/u', $quote) ? $quote.' …' : $quote;
                        // a computer: the picture on the left beside every line of the card
                        $spRows = [2 => 'lg:row-span-2', 3 => 'lg:row-span-3', 4 => 'lg:row-span-4', 5 => 'lg:row-span-5'][2 + ($sp->honour_note ? 1 : 0) + ($quote ? 1 : 0) + ($spotlightPost ? 1 : 0)];
                    @endphp
                    <div class="flex flex-col gap-2.5 rounded-[22px] bg-navy p-[18px] text-white md:p-8 lg:grid lg:grid-cols-[84px_1fr] lg:content-start lg:gap-x-5 lg:gap-y-2 lg:p-[26px]">
                        <span class="text-sm font-bold text-peach-light lg:col-start-2 lg:font-extrabold"><span aria-hidden="true">★</span> {{ $sp->honour_label }}</span>
                        <div class="flex items-center gap-3.5 lg:contents">
                            @if ($sp->avatar_path)
                                <img src="{{ $sp->avatar_path }}" alt="{{ $sp->publicName() }}" width="72" height="72" loading="lazy" decoding="async" class="h-[72px] w-[72px] flex-none rounded-full border-[3px] border-red object-cover lg:col-start-1 lg:row-start-1 lg:h-[84px] lg:w-[84px] {{ $spRows }}">
                            @else
                                <span class="flex h-[72px] w-[72px] flex-none items-center justify-center rounded-full border-[3px] border-red bg-peach font-display text-3xl font-extrabold text-navy lg:col-start-1 lg:row-start-1 lg:h-[84px] lg:w-[84px] {{ $spRows }}" aria-hidden="true">{{ $sp->initial() }}</span>
                            @endif
                            <a href="{{ $sp->url() }}" class="font-display text-2xl font-extrabold leading-tight text-white hover:underline lg:col-start-2 lg:text-[26px]">{{ $sp->publicName() }}</a>
                        </div>
                        @if ($sp->honour_note)
                            <blockquote class="font-serif text-base leading-relaxed md:text-lg lg:col-start-2 lg:text-base lg:leading-[1.7]">“{{ $sp->honour_note }}”</blockquote>
                        @endif
                        @if ($quote)
                            <figure class="border-l-[3px] border-red pl-3 lg:col-start-2">
                                <blockquote class="font-serif text-base leading-relaxed text-white">“{{ $quote }}”</blockquote>
                                <figcaption class="mt-1 text-sm text-peach-light">“{{ $spotlightPost->title }}” থেকে</figcaption>
                            </figure>
                        @endif
                        @if ($spotlightPost)
                            <a href="{{ $spotlightPost->url() }}" class="inline-flex min-h-[46px] items-center self-start rounded-full bg-red px-[18px] font-bold text-white lg:col-start-2 lg:mt-1.5 lg:justify-self-start">“{{ \Illuminate\Support\Str::limit($spotlightPost->title, 40) }}” পড়ুন</a>
                        @endif
                    </div>
                @endif
                <div class="flex flex-col gap-3">
                    @if ($ms->isNotEmpty())
                        <div class="flex flex-col gap-1 rounded-2xl border-2 border-dashed border-red px-4 py-3.5 lg:flex-row lg:flex-wrap lg:items-baseline lg:gap-x-3 lg:border-0 lg:p-0" data-milestones>
                            <span class="font-hand text-xl text-red lg:font-sans lg:text-base lg:font-bold">অভিনন্দন!</span>
                            @if ($firsts->isNotEmpty())
                                <span>প্রথম লেখা প্রকাশিত: @foreach ($firsts as $m)<a href="{{ $msLink($m) }}" class="font-bold hover:text-red">{{ $m->author->publicName() }}</a>@if (! $loop->last), @endif @endforeach</span>
                            @endif
                            @foreach ($others as $m)
                                <span><a href="{{ $msLink($m) }}" class="font-bold hover:text-red">{{ $m->author->publicName() }}</a>: {{ $m->label }} {{ str_starts_with($m->kind, 'pieces_') ? 'প্রকাশিত' : 'পূর্ণ' }}</span>
                            @endforeach
                        </div>
                    @endif
                    <a href="{{ \App\Support\Url::to('/lekhok') }}" class="inline-flex min-h-11 items-center self-start font-bold text-sky-night lg:hidden">সব লেখক →</a>
                </div>
            </div>
        </section>
    @endif

    @if ($letters->isNotEmpty())
        {{-- Reader letters: real comments, opt-out respected (docs/SECURITY.md §8). D289 pool; D368: two shown.
             A computer: columns 8–12, the two postcards stacked and a little tilted. --}}
        <section class="mx-auto max-w-[1320px] px-4 py-6 sm:px-5 lg:order-8 lg:mx-0 lg:max-w-none lg:p-0 {{ $hasWriters ? 'lg:col-span-5' : 'lg:col-span-12' }}" aria-labelledby="letters-h" data-home="letters">
            <p class="font-hand text-[22px] text-red lg:border-t-2 lg:border-navy lg:pt-3 lg:text-xl">ডাকবাক্স থেকে</p>
            <div class="flex flex-wrap items-end justify-between gap-3">
                <h2 id="letters-h" class="font-display text-[26px] font-extrabold md:text-4xl {{ $bandH2 }}">পাঠকের চিঠি</h2>
                @if ($letters->count() > 2)<button type="button" data-reshuffle="letters" class="inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-4 font-bold lg:text-sm">নতুন করে দেখান ↻</button>@endif
            </div>
            <div class="mt-4 grid gap-5 md:grid-cols-2 md:gap-7 {{ $hasWriters ? 'lg:grid-cols-1 lg:gap-[18px] lg:px-1' : '' }}" data-rotate="2" data-shelf="letters" data-no-read aria-live="polite">
                @foreach ($letters as $i => $letter)
                    <figure data-pid="c{{ $letter->id }}" @if ($i >= 2) hidden @endif class="lined relative m-0 rounded-md border-[1.5px] border-navy bg-white p-[18px] shadow-[4px_5px_0_#13212C] lg:border-2 lg:shadow-[3px_3px_0_#13212C] lg:odd:-rotate-1 lg:even:rotate-1">
                        <blockquote class="font-serif text-base leading-relaxed md:text-lg lg:text-base lg:leading-[1.7]">“{{ $letter->body }}”</blockquote>
                        <figcaption class="mt-2 text-sm text-ink2">— {{ $letter->author_name }}@if ($letter->post), “{{ $letter->post->title }}” পড়ে@endif</figcaption>
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    {{-- D111: the second home ad, after the letters --}}
    <x-ad-slot spot="home_2" :height="250" class="mx-auto max-w-[1100px] px-5 lg:order-9 lg:col-span-12 lg:my-0 lg:w-full lg:max-w-[970px] lg:px-0" />

    <div class="mx-auto grid max-w-[1320px] gap-8 px-4 pb-12 pt-6 sm:px-5 md:grid-cols-2 md:items-start lg:contents">
        <div class="min-w-0 lg:order-10 lg:col-span-7 lg:self-start lg:[&>*]:mt-0"><x-newsletter-signup variant="home" /></div>
        {{-- D311: জেনে রাখুন near the end, after the literature (D368: a short list) --}}
        @include('partials.home-janun')
    </div>
    </div>{{-- the bands --}}
</x-layouts.app>
