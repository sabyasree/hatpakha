<x-layouts.app :seo="$seo">
    @if ($resume)
        {{-- C1: a signed-in reader with a reading history goes back to where they stopped (app.js opens it there, #resume-N) --}}
        <section class="border-b-2 border-navy bg-peach-light" aria-labelledby="resume-h">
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

    {{-- D288: one home page for everyone; on a phone the poster is a compact band (partials.hero) --}}
    @include('partials.hero')

    @if ($bnToday = rescue(fn () => \App\Http\Controllers\BanglaCalendarController::todayLine(), null, false))
    {{-- D303: today's Bengali date, a slim line under the poster --}}
    <a href="{{ \App\Support\BanglaDate::url() }}" class="block border-b-2 border-navy bg-peach-light">
        <span class="mx-auto flex min-h-11 max-w-[1320px] items-center gap-2 px-5 text-sm font-bold"><svg aria-hidden="true" viewBox="0 0 24 24" class="h-5 w-5 flex-none" fill="none" stroke="#13212C" stroke-width="2"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg> {{ $bnToday[0] }} <span class="hidden font-semibold sm:inline">{{ $bnToday[1] }}</span> <span class="ml-auto whitespace-nowrap text-sky-night underline">ক্যালেন্ডার →</span></span>
    </a>
    @endif

    @if ($issue)
    {{-- The month's issue, as a magazine on the stand: cover, name, editorial, and "পত্রিকা খুলুন" (owner, 2026-11-12) --}}
    <section class="border-b-2 border-navy bg-navy text-paper" aria-labelledby="issue-h">
        <div class="mx-auto flex max-w-[1320px] flex-wrap items-center gap-5 px-5 py-6 sm:flex-nowrap">
            <a href="{{ \App\Support\Url::to('/sonkha/'.$issue->slug.'/boi') }}" class="relative block aspect-[1/1.41] w-24 flex-none overflow-hidden rounded-md border-2 border-paper bg-navy shadow-[4px_4px_0_#CB1B32] sm:w-28" aria-hidden="true" tabindex="-1">
                @if ($issue->cover_path)<picture class="contents">{!! \App\Support\Images::source($issue->cover_path, '112px') !!}<img src="{{ asset(ltrim($issue->cover_path, '/')) }}" alt="{{ $issue->title }}" class="absolute inset-0 h-full w-full object-cover" loading="lazy"></picture>@else<x-fan class="absolute -bottom-3 -right-6 w-28" stroke="#FFFBF4" />@endif
                <span class="absolute left-1.5 top-1 font-hand text-lg text-paper [text-shadow:0_1px_3px_#13212C]">হাতপাখা</span>
            </a>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-bold text-peach">এই মাসের সংখ্যা</p>
                <h2 id="issue-h" class="font-display text-3xl font-extrabold leading-tight">{{ $issue->title }}</h2>
                <p class="mt-1 text-peach-light">{{ \App\Support\Bn::num((string) $issueCount) }}টি লেখা@if ($issueEditorial) · সম্পাদকীয়: {{ $issueEditorial->title }}@endif</p>
            </div>
            <div class="flex w-full flex-wrap gap-3 sm:w-auto">
                <a href="{{ \App\Support\Url::to('/sonkha/'.$issue->slug.'/boi') }}" class="flex h-12 items-center rounded-full bg-red px-6 font-bold text-white">পত্রিকা খুলুন</a>
                <a href="{{ $issue->url() }}" class="flex h-12 items-center rounded-full border-2 border-paper px-5 font-bold text-paper">সূচি দেখুন</a>
            </div>
        </div>
    </section>
    @endif

    {{-- D232: last month's readers' choice, while it is news --}}
    @if ($readersChoice)
    <section class="border-b-2 border-dashed border-navy bg-peach-light">
        <div class="mx-auto flex max-w-[1320px] flex-wrap items-center gap-x-4 gap-y-2 px-5 py-4">
            <span class="font-hand text-2xl text-red">পাঠকের পছন্দ, {{ \App\Support\Feelings::monthLabel($readersChoice->readers_choice) }}</span>
            <span class="text-lg"><a href="{{ $readersChoice->url() }}" class="border-b-2 border-red font-serif font-bold">“{{ $readersChoice->title }}”</a> — <x-byline :post="$readersChoice" /></span>
            <a href="{{ \App\Support\Url::to('/pathoker-pochhondo') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">সব পছন্দ দেখুন</a>
        </div>
    </section>
    @endif

    @if ($onThisDay)
    <section class="border-b-2 border-dashed border-navy">
        <div class="mx-auto flex max-w-[1320px] flex-wrap items-center gap-x-4 gap-y-2 px-5 py-4">
            <span class="font-hand text-2xl text-red">এই দিনে, {{ \App\Support\Bn::num(now()->year - $onThisDay->published_at->year) }} বছর আগে</span>
            <span class="text-lg">হাতপাখায় ছাপা হয়েছিল <a href="{{ $onThisDay->url() }}" class="border-b-2 border-red font-serif font-bold">“{{ $onThisDay->title }}”</a> — <x-byline :post="$onThisDay" /></span>
        </div>
    </section>
    @endif

    {{-- D174: the daily word game, one tap from the front page --}}
    <section class="border-b-2 border-navy bg-peach-light">
        {{-- D330 (UX panel): to the games' own page, not one game; a signed-in player sees how today stands --}}
        @php
            $gToday = auth()->check() ? \App\Support\GameScores::today(auth()->user()) : null;
            $gDone = $gToday ? collect($gToday['groups'])->where('done', true)->count() : 0;
        @endphp
        <a href="{{ \App\Support\Url::to('/khela/aaj') }}" class="mx-auto flex max-w-[1320px] flex-wrap items-center justify-between gap-x-4 gap-y-3 px-5 py-4 hover:bg-white sm:flex-nowrap">
            <span class="flex flex-none gap-1" aria-hidden="true">@foreach (['খে', 'লা'] as $t)<span class="flex h-11 w-11 items-center justify-center rounded-xl border-2 border-navy bg-white font-serif text-lg font-bold shadow-[2px_2px_0_#13212C] {{ $loop->even ? '-rotate-3' : 'rotate-2' }}">{{ $t }}</span>@endforeach</span>
            <span class="order-last min-w-0 basis-full sm:order-none sm:flex-1 sm:basis-0"><span class="block text-lg font-extrabold leading-tight">আজকের খেলা</span>
                <span class="block text-sm text-ink2">@if ($gToday && $gDone >= 3)আজকের দিন পূর্ণ ✓ · {{ \App\Support\Bn::num((string) $gToday['total']) }} / ৩০০ @elseif ($gToday && $gDone)আজ {{ \App\Support\Bn::num((string) $gToday['total']) }} / ৩০০ · আর {{ \App\Support\Bn::num((string) (3 - $gDone)) }}টা খেলা বাকি @else রোজ নতুন শব্দ-খেলা, ধাঁধা, শব্দজব্দ, বানান আর আরও কয়েকটা খেলা। মিনিট দশেক লাগে।@endif</span></span>
            <span class="flex h-11 flex-none items-center rounded-full bg-red px-5 font-bold text-white">খেলুন</span>
        </a>
    </section>

    {{-- D175: পাঠকের কলম. D266 (UX reviews): two states. While the week's picks are fresh (Sunday 8am to Monday
         afternoon) the best one is quoted with "দশটি লেখা পড়ুন"; the rest of the week the theme invites with its deadline. --}}
    @php
        $kolom = \App\Models\ReaderPrompt::current();
        $kolomLast = \App\Models\ReaderPrompt::where('status', 'published')->where('published_at', '>', now()->subHours(30))->latest('published_at')->first();
        $kolomTop = $kolomLast?->picked()->first();
    @endphp
    @if ($kolomTop)
    <section class="border-b-2 border-navy bg-sky-tint">
        <a href="{{ $kolomLast->url() }}" class="mx-auto block max-w-[1320px] px-5 py-5 hover:bg-white">
            <span class="font-hand text-2xl text-red">পাঠকের কলম · এ সপ্তাহের সেরা</span>
            <span class="mt-2 block font-serif text-xl leading-relaxed sm:text-2xl">“{{ \Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', $kolomTop->body), 70) }}”</span>
            <span class="mt-1 block text-base font-bold">— {{ $kolomTop->shownName() }}</span>
            <span class="mt-3 inline-flex h-12 items-center rounded-full bg-red px-6 text-lg font-bold text-white shadow-[3px_3px_0_#13212C]">দশটি লেখা পড়ুন →</span>
        </a>
    </section>
    @elseif ($kolom && $kolom->isOpen())
    <section class="border-b-2 border-navy bg-peach-light">
        <a href="{{ \App\Support\Url::to('/kolom') }}#form" class="mx-auto block max-w-[1320px] px-5 py-5 hover:bg-peach">
            <span class="flex flex-wrap items-center justify-between gap-2">
                <span class="font-hand text-2xl text-red">পাঠকের কলম</span>
                @if ($kolom->closes_at)<span class="rounded-full bg-navy px-3 py-1 text-sm font-bold text-white">শেষ {{ \App\Support\Bn::date($kolom->closes_at->copy()->setTimezone('Asia/Kolkata')) }}, সন্ধ্যা ৬টা</span>@endif
            </span>
            <span class="mt-1 block font-serif text-3xl font-extrabold leading-tight">“{{ $kolom->title }}”</span>
            <span class="mt-1 block text-lg text-navy">{{ \App\Models\ReaderPrompt::KINDS[$kolom->kind] }}। এ সপ্তাহের বিষয়ে এক মিনিটে লিখুন, সেরা দশটি রবিবার ছাপা হবে।</span>
            <span class="mt-3 inline-flex h-12 items-center rounded-full bg-red px-6 text-lg font-bold text-white shadow-[3px_3px_0_#13212C]">এক মিনিটে লিখুন →</span>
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
        $debutIds = rescue(fn () => \App\Support\Debut::ids(), [], false);
    @endphp

    @if ($poemOfDay)
        @php
            $pk = $poemOfDay;
            $why = $isPick && $pickNote ? $pickNote : null;
            $pkOpen = $why ? null : $opening($pk, 200);
            $pkImg = $pk->hasCardImage();
        @endphp
        {{-- সম্পাদকের পছন্দ: the owner's weekly pick (D48, D78: with the editor's reason), else the piece of the day --}}
        <section class="mx-auto max-w-[1320px] px-4 pb-6 pt-10 sm:px-5 md:pt-14" aria-labelledby="pick-h" data-home="pick">
            <h2 id="pick-h" class="font-hand text-2xl text-red md:text-3xl">{{ $isPick ? 'সম্পাদকের পছন্দ' : 'আজকের '.$pk->kindLabel() }}</h2>
            <a href="{{ $pk->url() }}" class="group mt-3 flex flex-col overflow-hidden rounded-[22px] border-2 border-navy bg-white shadow-[5px_5px_0_#13212C] {{ $pkImg ? 'md:grid md:grid-cols-2' : '' }}">
                @if ($pkImg)
                    @include('partials.home-cover', ['path' => $pk->featured_image_path, 'w' => $pk->featured_image_width, 'h' => $pk->featured_image_height, 'alt' => $pk->featured_image_alt ?: $pk->title,
                        'sizes' => '(max-width: 768px) 100vw, 660px', 'class' => 'block h-[190px] w-full border-b-2 border-navy object-cover sm:h-[300px] md:h-full md:min-h-[360px] md:border-b-0 md:border-r-2'])
                @endif
                <span class="flex flex-col gap-2 px-[18px] pb-[18px] pt-4 md:justify-center md:p-9">
                    <span class="flex flex-wrap items-center gap-1.5"><span class="text-sm font-bold text-red">@if ($pk->section){{ $pk->section->name_bn }} · @endif{{ \App\Support\Bn::num((string) $pk->reading_minutes) }} মিনিটের পাঠ</span>@if (in_array($pk->id, $debutIds, true))<span class="inline-block rounded-full bg-sky-tint px-2 py-px text-xs font-bold text-sky-night" data-debut>নতুন কলম</span>@endif</span>
                    <span class="font-serif text-[28px] font-bold leading-tight group-hover:text-red md:text-4xl">{{ $pk->title }}</span>
                    <span class="text-[15px] text-ink2">{{ $byline($pk) }}</span>
                    @if ($why)
                        <span class="mt-1 block border-l-[3px] border-red pl-3">
                            <span class="block text-sm font-bold text-red">কেন পছন্দ</span>
                            <span class="block font-serif text-[17px] leading-relaxed">{{ $why }}</span>
                        </span>
                    @elseif ($pkOpen)
                        <span class="mt-1 block border-l-[3px] border-red pl-3 font-serif text-[17px] leading-relaxed">{{ $pkOpen }}</span>
                    @endif
                    <span class="mt-1 inline-flex min-h-[46px] items-center self-start rounded-full bg-red px-5 font-bold text-white">পুরো {{ $pk->kindLabel() }} পড়ুন →</span>
                </span>
            </a>
        </section>
    @endif

    @php
        $todayPieces = $newest->reject(fn ($p) => $p->id === $poemOfDay?->id)->take(4)->values();
    @endphp
    @if ($todayPieces->isNotEmpty())
        {{-- আজকের লেখা (D288): the newest pieces, the first large with its opening line; "নতুন কলম" marks a first piece --}}
        <section class="mx-auto max-w-[1320px] px-4 py-6 sm:px-5" aria-labelledby="today-h" data-home="today">
            <div class="flex items-baseline justify-between gap-3">
                <h2 id="today-h" class="font-display text-[26px] font-extrabold md:text-4xl">আজকের লেখা</h2>
                <a href="{{ \App\Support\Url::to('/archive') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night" aria-label="সব নতুন লেখা">সব →</a>
            </div>
            <div class="mt-3 grid gap-4 md:grid-cols-[1.15fr_1fr] md:items-start md:gap-8">
                @php $f = $todayPieces->first(); @endphp
                <a href="{{ $f->url() }}" class="group flex flex-col overflow-hidden rounded-[18px] border-2 border-navy bg-white hover:shadow-[4px_4px_0_#13212C]">
                    @if ($f->hasCardImage())
                        @include('partials.home-cover', ['path' => $f->featured_image_path, 'w' => $f->featured_image_width, 'h' => $f->featured_image_height, 'alt' => $f->featured_image_alt ?: $f->title,
                            'sizes' => '(max-width: 768px) 100vw, 640px', 'class' => 'block h-[200px] w-full border-b-2 border-navy object-cover sm:h-[280px]'])
                    @endif
                    <span class="flex flex-col gap-1 px-4 py-3.5">
                        <span class="flex flex-wrap items-center gap-1.5"><span class="text-sm font-bold text-red">@if ($f->section){{ $f->section->name_bn }} · @endif{{ \App\Support\Bn::num((string) $f->reading_minutes) }} মিনিট</span>@if (in_array($f->id, $debutIds, true))<span class="inline-block rounded-full bg-sky-tint px-2 py-px text-xs font-bold text-sky-night" data-debut>নতুন কলম</span>@endif</span>
                        <span class="font-serif text-[22px] font-bold leading-snug group-hover:text-red md:text-[26px]">{{ $f->title }}</span>
                        @if ($fOpen = $opening($f))<span class="line-clamp-3 font-serif text-[15px] leading-relaxed text-ink2">{{ $fOpen }}</span>@endif
                        <span class="text-sm font-bold">{{ $byline($f) }}</span>
                    </span>
                </a>
                @if ($todayPieces->count() > 1)
                    <ul class="flex flex-col gap-4">
                        @foreach ($todayPieces->slice(1) as $p)
                            <li>
                                <a href="{{ $p->url() }}" class="group flex items-center gap-3">
                                    @if ($p->hasCardImage())
                                        @include('partials.home-cover', ['path' => $p->featured_image_path, 'w' => 112, 'h' => 84, 'alt' => '', 'sizes' => '112px',
                                            'class' => 'h-[84px] w-[112px] flex-none rounded-xl border-2 border-navy object-cover'])
                                    @else
                                        <x-title-card :post="$p" size="sm" class="h-[84px] w-[112px] flex-none !aspect-auto !rounded-xl border-2 border-navy" />
                                    @endif
                                    <span class="flex min-w-0 flex-col gap-0.5">
                                        <span class="flex flex-wrap items-center gap-1.5">@if ($p->section)<span class="text-sm font-bold text-red">{{ $p->section->name_bn }}</span>@endif @if (in_array($p->id, $debutIds, true))<span class="inline-block rounded-full bg-sky-tint px-2 py-px text-xs font-bold text-sky-night" data-debut>নতুন কলম</span>@endif</span>
                                        <span class="line-clamp-2 font-serif text-lg font-bold leading-snug group-hover:text-red">{{ $p->title }}</span>
                                        <span class="text-sm text-ink2">{{ $byline($p) }} · {{ \App\Support\Bn::num((string) $p->reading_minutes) }} মিনিট</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    @endif

    {{-- D361 (B1): the third ad, about three phone screens down, between two whole sections --}}
    <x-ad-slot spot="home_3" :height="250" class="mx-auto max-w-[1100px] px-5" />

    @if ($serials->isNotEmpty())
        {{-- D108: running serials, each card straight to its newest episode; a row to swipe on a phone --}}
        <section class="mx-auto max-w-[1320px] py-6 pl-4 sm:px-5" aria-labelledby="serials-h" data-home="serials">
            <div class="flex items-baseline justify-between gap-3 pr-4 sm:pr-0">
                <h2 id="serials-h" class="font-display text-[26px] font-extrabold md:text-4xl">ধারাবাহিক</h2>
                <a href="{{ \App\Support\Url::to('/dharabahik') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night" aria-label="সব ধারাবাহিক">সব →</a>
            </div>
            <p class="pr-4 text-sm text-ink2">সপ্তাহে একটি করে নতুন পর্ব<span class="sm:hidden"> · পাশে সরিয়ে দেখুন</span></p>
            <ul class="mt-3 flex snap-x gap-3 overflow-x-auto pb-3 pr-4 pt-0.5 sm:grid sm:grid-cols-2 sm:gap-5 sm:overflow-visible sm:pr-0 lg:grid-cols-3">
                @foreach ($serials as $s)
                    @php $ep = $s->latestEpisode(); @endphp
                    <li class="w-[250px] flex-none snap-start sm:w-auto">
                        <a href="{{ $ep?->url() ?? $s->url() }}" class="group flex h-full flex-col overflow-hidden rounded-[18px] border-2 border-navy bg-white shadow-[4px_4px_0_#13212C]">
                            @if ($s->cover_path)
                                @include('partials.home-cover', ['path' => $s->cover_path, 'w' => $s->cover_width, 'h' => $s->cover_height, 'alt' => '', 'sizes' => '(max-width: 640px) 250px, 420px',
                                    'class' => 'block h-[150px] w-full border-b-2 border-navy object-cover sm:h-[200px]'])
                            @endif
                            <span class="flex flex-1 flex-col gap-1 px-3.5 py-3">
                                @if ($ep && $ep->published_at->gt(now()->subDays(7)))<span class="self-start rounded-full bg-red px-2 py-0.5 text-xs font-bold text-white">নতুন পর্ব</span>@endif
                                <span class="text-sm font-bold text-red">{{ $s->genre }} · প্রতি {{ $s->dayName() }}</span>
                                <span class="font-serif text-xl font-bold leading-snug group-hover:text-red">{{ $s->title }}</span>
                                @if ($ep)<span class="line-clamp-1 text-sm text-ink2">{{ $ep->episodeLabel() }}</span>@endif
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- কী পড়বেন আজ? (D368): picture tiles to the sections, live topics and the children's pages, then topic chips --}}
    @php
        $topicsLive = \App\Support\Topics::live();
        $chips = collect(['bhuter-golpo', 'birohor-kobita'])->filter(fn ($t) => isset($topicsLive[$t]))->map(fn ($t) => [\App\Support\Topics::name($t), \App\Support\Topics::url($t)])->values();
        $debutFirst = $debutIds ? \App\Models\Post::published()->whereKey($debutIds[0])->first() : null;
        $tileTints = ['bg-sky-tint', 'bg-peach-light', 'bg-sky-light', 'bg-pink/25', 'bg-peach', 'bg-sky-tint'];
    @endphp
    <section class="mx-auto max-w-[1320px] px-4 py-6 sm:px-5" aria-labelledby="choose-h" data-home="choose">
        <h2 id="choose-h" class="font-display text-[26px] font-extrabold md:text-4xl">কী পড়বেন আজ?</h2>
        @if ($tiles)
            <ul class="mt-3 grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-5">
                @foreach ($tiles as $i => $t)
                    <li>
                        <a href="{{ $t['url'] }}" class="group flex h-full flex-col overflow-hidden rounded-2xl border-2 border-navy bg-white hover:shadow-[4px_4px_0_#13212C]">
                            @if ($t['img'])
                                @include('partials.home-cover', ['path' => $t['img'][0], 'w' => $t['img'][1], 'h' => $t['img'][2], 'alt' => '', 'sizes' => '(max-width: 768px) 50vw, 420px',
                                    'class' => 'block h-24 w-full border-b-2 border-navy object-cover md:h-40'])
                            @else
                                <span class="relative block h-24 overflow-hidden border-b-2 border-navy md:h-40 {{ $tileTints[$i % 6] }}" aria-hidden="true"><x-fan class="absolute -bottom-6 -right-6 w-28 opacity-30 md:w-40" :colors="['#13212C', '#CB1B32']" :hub="null" /></span>
                            @endif
                            <span class="px-3 py-2 text-lg font-extrabold group-hover:text-red">{{ $t['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach ($chips as [$name, $url])
                <a href="{{ $url }}" class="inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-3.5 font-bold hover:bg-peach-light">{{ $name }}</a>
            @endforeach
            @if ($debutFirst)
                <a href="{{ $debutFirst->url() }}" class="inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-3.5 font-bold hover:bg-peach-light" title="{{ $debutFirst->title }}">নতুন কলম</a>
            @endif
            <a href="{{ \App\Support\Url::to('/bishoy') }}" class="inline-flex min-h-11 items-center rounded-full bg-navy px-3.5 font-bold text-white">সব বিষয় →</a>
        </div>
    </section>

    @if ($collection && $collectionPosts->isNotEmpty())
        {{-- D97: the collection in season. D289: three of a pool shown per visit; the first of them large (D368). --}}
        <section class="mx-auto max-w-[1320px] px-4 py-6 sm:px-5" aria-labelledby="col-h" data-home="collection">
            <div class="flex flex-col gap-3 rounded-[22px] border-2 border-navy bg-peach-light p-[18px] md:p-8">
                <div>
                    <p class="font-hand text-[22px] text-red">সংকলন</p>
                    <h2 id="col-h" class="font-display text-[28px] font-extrabold leading-tight md:text-4xl"><a href="{{ $collection->url() }}" class="hover:text-red">{{ $collection->title }}</a></h2>
                    @if ($collection->intro)<p class="mt-1 line-clamp-2 max-w-[65ch] font-serif text-ink2">{{ \Illuminate\Support\Str::limit($collection->intro, 220) }}</p>@endif
                </div>
                <ul class="flex flex-col gap-3 md:grid md:grid-cols-2 md:gap-x-6" data-rotate="3" data-shelf="col">
                    @foreach ($collectionPosts as $i => $p)
                        @php $meta = $byline($p).($p->section ? ' · '.$p->section->name_bn : ''); @endphp
                        <li data-pid="{{ $p->id }}" @if ($i === 0) data-first @endif @if ($i >= 3) hidden @endif class="group md:data-[first]:row-span-2">
                            <a href="{{ $p->url() }}" class="hidden flex-col overflow-hidden rounded-2xl border-2 border-navy bg-white hover:shadow-[4px_4px_0_#13212C] group-data-[first]:flex">
                                @if ($p->hasCardImage())
                                    @include('partials.home-cover', ['path' => $p->featured_image_path, 'w' => $p->featured_image_width, 'h' => $p->featured_image_height, 'alt' => '', 'sizes' => '(max-width: 768px) 100vw, 600px',
                                        'class' => 'block h-[170px] w-full border-b-2 border-navy object-cover md:h-[240px]'])
                                @endif
                                <span class="flex flex-col gap-0.5 px-3.5 py-3">
                                    <span class="font-serif text-xl font-bold leading-snug">{{ $p->title }}</span>
                                    <span class="text-sm text-ink2">{{ $meta }}</span>
                                </span>
                            </a>
                            <a href="{{ $p->url() }}" class="flex items-center gap-3 group-data-[first]:hidden">
                                @if ($p->hasCardImage())
                                    @include('partials.home-cover', ['path' => $p->featured_image_path, 'w' => 84, 'h' => 64, 'alt' => '', 'sizes' => '84px',
                                        'class' => 'h-16 w-[84px] flex-none rounded-[10px] border-2 border-navy object-cover'])
                                @else
                                    <x-title-card :post="$p" size="sm" class="h-16 w-[84px] flex-none !aspect-auto !rounded-[10px] border-2 border-navy" />
                                @endif
                                <span class="flex min-w-0 flex-col"><span class="line-clamp-2 font-serif text-[17px] font-bold leading-snug">{{ $p->title }}</span><span class="text-sm text-ink2">{{ $meta }}</span></span>
                            </a>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ $collection->url() }}" class="inline-flex min-h-[46px] items-center self-start rounded-full bg-navy px-[18px] font-bold text-white">পুরো সংকলন ({{ \App\Support\Bn::num((string) count((array) $collection->post_ids)) }}টি লেখা) →</a>
            </div>
        </section>
    @endif

    <x-ad-slot spot="home" :height="250" class="mx-auto max-w-[1100px] px-5" />

    @php
        $ms = $milestones->reject(fn ($m) => $spotlight && $m->author_id === $spotlight->id)->values();
        $firsts = $ms->where('kind', 'first')->values();
        $others = $ms->where('kind', '!=', 'first')->values();
        $msLink = fn ($m) => $m->post?->isLive() ? $m->post->url() : $m->author->url();
    @endphp
    @if ($spotlight || $ms->isNotEmpty())
        {{-- লেখকদের কথা (D66, D78): the month's honoured writer, then the writers' milestones the owner approved, in one line --}}
        <section class="mx-auto max-w-[1320px] px-4 py-6 sm:px-5" aria-labelledby="writers-h" data-home="writers">
            <h2 id="writers-h" class="font-display text-[26px] font-extrabold md:text-4xl">লেখকদের কথা</h2>
            <div class="mt-3 grid gap-3 md:grid-cols-[1.4fr_1fr] md:items-start md:gap-6">
                @if ($sp = $spotlight)
                    <div class="flex flex-col gap-2.5 rounded-[22px] bg-navy p-[18px] text-white md:p-8">
                        <span class="text-sm font-bold text-peach-light"><span aria-hidden="true">★</span> {{ $sp->honour_label }}</span>
                        <div class="flex items-center gap-3.5">
                            @if ($sp->avatar_path)
                                <img src="{{ $sp->avatar_path }}" alt="{{ $sp->publicName() }}" width="72" height="72" loading="lazy" decoding="async" class="h-[72px] w-[72px] flex-none rounded-full border-[3px] border-red object-cover">
                            @else
                                <span class="flex h-[72px] w-[72px] flex-none items-center justify-center rounded-full border-[3px] border-red bg-peach font-display text-3xl font-extrabold text-navy" aria-hidden="true">{{ $sp->initial() }}</span>
                            @endif
                            <a href="{{ $sp->url() }}" class="font-display text-2xl font-extrabold leading-tight text-white hover:underline">{{ $sp->publicName() }}</a>
                        </div>
                        @if ($sp->honour_note)
                            <blockquote class="font-serif text-base leading-relaxed md:text-lg">“{{ $sp->honour_note }}”</blockquote>
                        @endif
                        @php
                            // D78: an exact line from the piece (checked when given); one that stops at a comma is shown as cut, never completed
                            $quote = $sp->honour_quote && $spotlightPost && $sp->honour_post_id === $spotlightPost->id ? $sp->honour_quote : null;
                            $quote = $quote && preg_match('/[,;:—–-]$/u', $quote) ? $quote.' …' : $quote;
                        @endphp
                        @if ($quote)
                            <figure class="border-l-[3px] border-red pl-3">
                                <blockquote class="font-serif text-base leading-relaxed text-white">“{{ $quote }}”</blockquote>
                                <figcaption class="mt-1 text-sm text-peach-light">“{{ $spotlightPost->title }}” থেকে</figcaption>
                            </figure>
                        @endif
                        @if ($spotlightPost)
                            <a href="{{ $spotlightPost->url() }}" class="inline-flex min-h-[46px] items-center self-start rounded-full bg-red px-[18px] font-bold text-white">“{{ \Illuminate\Support\Str::limit($spotlightPost->title, 40) }}” পড়ুন</a>
                        @endif
                    </div>
                @endif
                <div class="flex flex-col gap-3">
                    @if ($ms->isNotEmpty())
                        <div class="flex flex-col gap-1 rounded-2xl border-2 border-dashed border-red px-4 py-3.5" data-milestones>
                            <span class="font-hand text-xl text-red">অভিনন্দন!</span>
                            @if ($firsts->isNotEmpty())
                                <span>প্রথম লেখা প্রকাশিত: @foreach ($firsts as $m)<a href="{{ $msLink($m) }}" class="font-bold hover:text-red">{{ $m->author->publicName() }}</a>@if (! $loop->last), @endif @endforeach</span>
                            @endif
                            @foreach ($others as $m)
                                <span><a href="{{ $msLink($m) }}" class="font-bold hover:text-red">{{ $m->author->publicName() }}</a>: {{ $m->label }} {{ str_starts_with($m->kind, 'pieces_') ? 'প্রকাশিত' : 'পূর্ণ' }}</span>
                            @endforeach
                        </div>
                    @endif
                    <a href="{{ \App\Support\Url::to('/lekhok') }}" class="inline-flex min-h-11 items-center self-start font-bold text-sky-night">সব লেখক →</a>
                </div>
            </div>
        </section>
    @endif

    @if ($letters->isNotEmpty())
        {{-- Reader letters: real comments, opt-out respected (docs/SECURITY.md §8). D289 pool; D368: two shown. --}}
        <section class="mx-auto max-w-[1320px] px-4 py-6 sm:px-5" aria-labelledby="letters-h" data-home="letters">
            <p class="font-hand text-[22px] text-red">ডাকবাক্স থেকে</p>
            <div class="flex flex-wrap items-end justify-between gap-3">
                <h2 id="letters-h" class="font-display text-[26px] font-extrabold md:text-4xl">পাঠকের চিঠি</h2>
                @if ($letters->count() > 2)<button type="button" data-reshuffle="letters" class="inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-4 font-bold">নতুন করে দেখান ↻</button>@endif
            </div>
            <div class="mt-4 grid gap-5 md:grid-cols-2 md:gap-7" data-rotate="2" data-shelf="letters" data-no-read aria-live="polite">
                @foreach ($letters as $i => $letter)
                    <figure data-pid="c{{ $letter->id }}" @if ($i >= 2) hidden @endif class="lined relative m-0 rounded-md border-[1.5px] border-navy bg-white p-[18px] shadow-[4px_5px_0_#13212C]">
                        <blockquote class="font-serif text-base leading-relaxed md:text-lg">“{{ $letter->body }}”</blockquote>
                        <figcaption class="mt-2 text-sm text-ink2">— {{ $letter->author_name }}@if ($letter->post), “{{ $letter->post->title }}” পড়ে@endif</figcaption>
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    {{-- D111: the second home ad, after the letters --}}
    <x-ad-slot spot="home_2" :height="250" class="mx-auto max-w-[1100px] px-5" />

    <div class="mx-auto grid max-w-[1320px] gap-8 px-4 pb-12 pt-6 sm:px-5 md:grid-cols-2 md:items-start">
        <x-newsletter-signup variant="home" />
        {{-- D311: জেনে রাখুন near the end, after the literature (D368: a short list) --}}
        @include('partials.home-janun')
    </div>
</x-layouts.app>
