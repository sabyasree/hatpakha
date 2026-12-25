{{-- The জেনে রাখুন hub, redesigned 2026-12-11 with a UX panel (findability; phone and accessibility; brand). First screen
     on a phone: heading, one-line intro, search, today's date and the first tools. Tools share one look (the words say
     what they are, not the colour); each part shows its real count and at most five pages, then "see all", so the hub
     keeps its length as pages are added. Ads never on the first screen. Data comes from JanunController::index. --}}
@php
    $U = fn ($p) => \App\Support\Url::to($p);
    $n = fn ($x) => \App\Support\Bn::num((string) $x);
    $fans = ['bhasha' => ['#2DAAE2', '#1A86C2'], 'puja' => ['#CB1B32', '#F08D90'], 'chhora' => ['#EFC08D', '#F08D90'], 'sahityo' => ['#13212C', '#2DAAE2'], 'pathshala' => ['#CB1B32', '#EFC08D']];
    $shelves = collect($sections);
@endphp
<x-layouts.app :seo="$seo">
    <div class="mx-auto max-w-[1000px] px-5 py-8 sm:py-10">
        <div class="relative">
            @include('janun.partials.head', ['crumbs' => [['হাতপাখা', $U('/')], ['জেনে রাখুন', '']], 'title' => 'জেনে রাখুন'])
            <x-fan class="pointer-events-none absolute bottom-1 right-0 w-16 sm:w-24" />
        </div>
        <p class="mt-3 max-w-[640px] font-serif text-lg leading-relaxed">তারিখ, ছুটি আর পুজোর সময় থেকে প্রবাদ, ছন্দ আর রচনা: কাজের জিনিস এক জায়গায়। সব হাতপাখা ডেস্কের লেখা, তথ্য যাচাই করা।@if ($total) <span class="tilt-a ml-1 inline-block rounded-md bg-peach px-2 py-0.5 font-display text-base font-bold text-navy">এখন {{ $n($total) }}টি পাতা</span>@endif</p>

        {{-- D490: the door "জানুন ও শিখুন" opens this page, so what its line names (বাংলা শিখি, বর্ণমালা, পঞ্জিকা, উৎসব) is one tap
             from the top: the first links of the door's own groups (App\Support\DoorsMenu), only pages that open today --}}
        @php
            $doorGroups = rescue(fn () => \App\Support\DoorsMenu::groups('learn'), [], false);
            $doorRow = array_values(array_filter([...array_slice($doorGroups[0][1] ?? [], 0, 3), ...($doorGroups[1][1] ?? [])], fn ($x) => ! str_ends_with(rtrim($x[1], '/'), '/aaj')));
        @endphp
        @if ($doorRow)
            <nav aria-label="বাংলা শিখি, বর্ণমালা, ক্যালেন্ডার" class="mt-4" data-door-row="learn">
                <ul class="flex flex-wrap gap-2">
                    @foreach ($doorRow as [$drName, $drHref])
                        <li><a href="{{ $drHref }}" class="inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-4 font-bold hover:bg-peach-light">{{ $drName }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif

        <form role="search" method="get" action="{{ $U('/janun') }}" class="mt-5 max-w-[640px]">
            <label for="janun-hub-q" class="block font-bold">জেনে রাখুন-এ খুঁজুন</label>
            <div class="mt-1 flex gap-2">
                <input id="janun-hub-q" name="q" type="search" value="{{ $q }}" maxlength="60" autocomplete="off" placeholder="যেমন: ছন্দ, বাগধারা"
                    class="block min-h-12 w-full min-w-0 rounded-xl border-2 border-navy bg-white px-4 text-lg">
                <button type="submit" class="min-h-12 flex-none rounded-xl bg-red px-5 font-bold text-white hover:bg-red-deep">খুঁজুন</button>
            </div>
        </form>

        @if ($results !== null)
            <section aria-labelledby="h-results" class="mt-6 rounded-2xl border-2 border-navy bg-white p-4">
                <h2 id="h-results" class="font-display text-xl font-extrabold">‘{{ $q }}’: {{ $results->isEmpty() ? 'কিছু পাওয়া যায়নি' : $n($results->count()).'টি পাওয়া গেছে' }}</h2>
                @if ($results->isEmpty())
                    <p class="mt-2 font-serif text-lg leading-relaxed">এই নামে কোনো পাতা এখনও নেই। নিচের বিষয়গুলো দেখুন, অথবা <a href="{{ $U('/search') }}?q={{ urlencode($q) }}" class="font-bold underline">পুরো হাতপাখায় খুঁজুন</a>।</p>
                @else
                    <ul class="mt-2 divide-y divide-rule">
                        @foreach ($results as $r)
                            <li><a href="{{ $r['url'] }}" class="flex min-h-12 flex-col justify-center py-2 hover:text-red"><span class="text-lg font-bold leading-snug">{{ $r['title'] }}</span><span class="text-base text-ink2">{{ $r['where'] }}</span></a></li>
                        @endforeach
                    </ul>
                @endif
                <a href="{{ $U('/janun') }}" class="mt-2 inline-flex min-h-11 items-center font-bold underline">খোঁজা মুছে সব দেখুন</a>
            </section>
        @endif

        <div class="mt-6 grid gap-4 md:grid-cols-3">
            {{-- D303: today's Bengali date and the next festival: the reason to come back --}}
            <section aria-labelledby="h-today" class="rounded-2xl bg-navy p-4 text-white shadow-[4px_4px_0_#CB1B32]">
                <h2 id="h-today" class="text-base font-bold">বাংলা ক্যালেন্ডার</h2>
                <p class="mt-1 font-display text-xl font-extrabold leading-snug">{{ $today[0] }}</p>
                @if ($today[1])<p class="mt-1 text-base">{{ \App\Support\Bn::ltrim($today[1], '· ') }}</p>@endif
                @if ($next)<p class="mt-3 border-t border-dashed border-white/40 pt-3 text-base">সামনে: <a href="{{ $next[2] }}" class="font-bold underline">{{ $next[0] }}</a> · {{ \App\Support\Bn::date($next[1]) }}</p>@endif
                <a href="{{ \App\Support\BanglaDate::url() }}" class="mt-1 inline-flex min-h-11 items-center font-bold underline">পুরো ক্যালেন্ডার →</a>
            </section>
            <section aria-labelledby="h-tools" class="md:col-span-2">
                <h2 id="h-tools" class="font-display text-xl font-extrabold">কাজের জিনিস</h2>
                <ul class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($tools as $t)
                        <li><a href="{{ $t['url'] }}" class="flex h-full min-h-[88px] flex-col justify-center rounded-2xl border-2 border-navy bg-white p-3 shadow-[3px_3px_0_#13212C] hover:bg-peach-light"><span class="text-sm font-bold text-red">{{ $t['kicker'] }}</span><span class="mt-1 font-display text-lg font-extrabold leading-snug">{{ $t['label'] }}</span></a></li>
                    @endforeach
                </ul>
            </section>
        </div>

        @if ($shelves->count() > 1)
            <nav aria-labelledby="h-topics" class="mt-8">
                <h2 id="h-topics" class="font-display text-xl font-extrabold">বিষয় দেখুন</h2>
                <ul class="mt-2 flex flex-wrap gap-2">
                    @foreach ($shelves as $key => $s)
                        <li><a href="#s-{{ $key }}" class="inline-flex min-h-11 items-center gap-2 rounded-full bg-sky-tint px-4 font-bold text-sky-night hover:bg-peach-light">{{ $s['name'] }} <span class="rounded-full bg-white px-2 text-sm">{{ $n($s['pages']->count()) }}</span></a></li>
                    @endforeach
                </ul>
            </nav>
        @endif

        @if ($fresh->isNotEmpty())
            <section aria-labelledby="h-fresh" class="lined mt-8 rounded-2xl bg-peach-light p-4 sm:p-5">
                <h2 id="h-fresh" class="font-display text-xl font-extrabold">এ সপ্তাহে নতুন</h2>
                <ul class="mt-2">
                    @foreach ($fresh as $pg)
                        <li><a href="{{ $pg->url() }}" class="flex min-h-12 flex-col justify-center py-1 hover:text-red"><span class="text-lg font-bold leading-snug"><span class="ghor-new text-red" aria-hidden="true"></span>{{ $pg->title }}</span><span class="text-base text-ink2">{{ $pg->sectionName() }}</span></a></li>
                    @endforeach
                </ul>
            </section>
        @endif

        @foreach ($shelves->chunk(2) as $row)
            <div class="mt-8 grid gap-5 md:grid-cols-2">
                @foreach ($row as $key => $s)
                    @php($count = $s['pages']->count())
                    <section id="s-{{ $key }}" aria-labelledby="h-{{ $key }}" class="relative scroll-mt-24 overflow-hidden rounded-2xl border-2 border-navy bg-white p-4 sm:p-5">
                        <x-fan :colors="$fans[$key] ?? ['#CB1B32', '#F08D90']" :hub="null" class="pointer-events-none absolute -right-3 -top-1 w-20 opacity-30" />
                        <h2 id="h-{{ $key }}" class="pr-16 font-display text-2xl font-extrabold"><a href="{{ $U('/janun/'.$key) }}" class="hover:underline">{{ $s['name'] }}</a></h2>
                        <p class="mt-1 text-base text-ink2">{{ $s['kicker'] }} · <span class="font-bold text-navy">{{ $n($count) }}টি পাতা</span></p>
                        <ul class="mt-2 divide-y divide-rule border-t border-rule">
                            @foreach ($s['pages']->take(5) as $pg)
                                <li><a href="{{ $pg->url() }}" class="flex min-h-12 items-center py-2 text-lg font-bold leading-snug hover:text-red">{{ $pg->title }}</a></li>
                            @endforeach
                        </ul>
                        <a href="{{ $U('/janun/'.$key) }}" class="mt-2 inline-flex min-h-11 items-center font-bold text-red underline">{{ $s['name'] }}: {{ $count > 5 ? 'সব '.$n($count).'টি পাতা' : 'পুরো বিভাগ' }} →</a>
                    </section>
                @endforeach
            </div>
            @if ($loop->first && ! $loop->last)<x-ad-slot spot="reference" :height="250" />@endif   {{-- D361: not on the first screen --}}
        @endforeach
        @if ($total >= 6)<x-ad-slot spot="reference" :height="250" />@endif   {{-- at the end, once the hub has a few pages (owner, 2026-11-27) --}}
    </div>
</x-layouts.app>
