{{-- Site search (D64). $english (UX review 2026-12-22): the search was started from an English page (en=1), so the
     labels are English, the printables' menu is under the header and the magazine-only filters are left out. --}}
@php
    $sEn = (bool) ($english ?? false);
    $sGo = fn (string $words) => \App\Support\Url::to('/search').'?q='.rawurlencode($words).($sEn ? '&en=1' : '');
@endphp
<x-layouts.app :seo="$seo">
    @if ($sEn)
        @include('printables.partials.bar', ['slug' => 'search'])
    @endif
    <section class="mx-auto max-w-[900px] px-5 pb-16 pt-8" @if ($sEn) lang="en" @endif>
        <h1 class="font-display text-4xl font-extrabold">{{ $sEn ? 'Search' : 'খুঁজুন' }}</h1>
        <form method="GET" action="{{ \App\Support\Url::to('/search') }}" role="search" class="mt-4 flex gap-2">
            <label for="q" class="sr-only">{{ $sEn ? 'What are you looking for?' : 'কী খুঁজছেন' }}</label>
            <input id="q" name="q" type="search" value="{{ $q }}" maxlength="80" autofocus placeholder="{{ $sEn ? 'Search printables, worksheets, coloring pages' : 'লেখা, লেখক, বিষয় বা কবিতার একটি লাইন' }}"
                class="h-12 min-w-0 flex-1 rounded-full border-2 border-navy bg-white px-5 text-lg">
            @foreach (array_filter($filters) as $fk => $fv)<input type="hidden" name="{{ $fk }}" value="{{ $fv }}">@endforeach
            @if ($sEn)<input type="hidden" name="en" value="1">@endif
            <button class="h-12 flex-none rounded-full bg-red px-6 font-bold text-white">{{ $sEn ? 'Search' : 'খুঁজুন' }}</button>
        </form>
        @if ($posts && ! $sEn)
            {{-- C5: filters as chips (plain links: work without JavaScript; filtered results stay noindex like every search page) --}}
            @php
                $chipUrl = fn (array $change) => \App\Support\Url::to('/search').'?'.http_build_query(array_filter(array_merge(['q' => $q], $filters, $change), fn ($v) => $v !== null && $v !== ''));
                $chip = 'inline-flex min-h-11 flex-none items-center whitespace-nowrap rounded-full border-2 px-4 font-bold';
                $on = 'border-navy bg-navy text-white';
                $off = 'border-navy bg-white hover:bg-peach-light';
            @endphp
            <div data-search-filters class="mt-4 grid gap-2">
                <div class="-mx-5 flex gap-2 overflow-x-auto px-5 pb-1" role="group" aria-label="বিভাগ">
                    <a href="{{ $chipUrl(['section' => null]) }}" class="{{ $chip }} {{ $filters['section'] ? $off : $on }}" @if (! $filters['section']) aria-current="true" @endif>সব বিভাগ</a>
                    @foreach ($sections as $slug => $name)
                        <a href="{{ $chipUrl(['section' => $slug]) }}" rel="nofollow" class="{{ $chip }} {{ $filters['section'] === $slug ? $on : $off }}" @if ($filters['section'] === $slug) aria-current="true" @endif>{{ $name }}</a>
                    @endforeach
                </div>
                <div class="flex flex-wrap gap-2" role="group" aria-label="দৈর্ঘ্য">
                    @foreach (\App\Http\Controllers\SearchController::LENGTHS as $k => $label)
                        <a href="{{ $chipUrl(['length' => $filters['length'] === $k ? null : $k]) }}" rel="nofollow" class="{{ $chip }} {{ $filters['length'] === $k ? $on : $off }}" @if ($filters['length'] === $k) aria-current="true" @endif>{{ $label }}</a>
                    @endforeach
                </div>
                <div class="flex flex-wrap gap-2" role="group" aria-label="ক্রম">
                    @foreach ([null => 'সবচেয়ে প্রাসঙ্গিক'] + \App\Http\Controllers\SearchController::SORTS as $k => $label)
                        <a href="{{ $chipUrl(['sort' => $k ?: null]) }}" rel="nofollow" class="{{ $chip }} {{ $filters['sort'] === ($k ?: null) ? $on : $off }}" @if ($filters['sort'] === ($k ?: null)) aria-current="true" @endif>{{ $label }}</a>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($q !== '' && mb_strlen($q) < 2)
            <p class="mt-6 text-ink2">{{ $sEn ? 'Type at least two letters.' : 'অন্তত দুটি অক্ষর লিখুন।' }}</p>
        @elseif ($posts)
            @if ($authors->isNotEmpty())
                <h2 class="mt-8 text-sm font-extrabold uppercase tracking-wide text-ink2">{{ $sEn ? 'Writers' : 'লেখক' }}</h2>
                <ul class="mt-3 flex flex-wrap gap-2">
                    @foreach ($authors as $a)
                        <li><a href="{{ $a->url() }}" class="flex h-11 items-center gap-2 rounded-full border-2 border-navy bg-white px-4 font-bold hover:bg-peach-light">
                            @if ($a->avatar_path)<img src="{{ $a->avatar_path }}" alt="" class="h-7 w-7 rounded-full object-cover">@endif
                            {{ $a->publicName() }} <span class="text-sm font-semibold text-ink2">{{ $sEn ? $a->published_count : \App\Support\Bn::num((string) $a->published_count) }}</span></a></li>
                    @endforeach
                </ul>
            @endif
            @if ($janun->isNotEmpty())
                {{-- D413: reference pages (জেনে রাখুন) that match --}}
                <h2 class="mt-8 text-sm font-extrabold uppercase tracking-wide text-ink2" lang="bn">জেনে রাখুন</h2>
                <ul class="mt-3 divide-y divide-rule rounded-2xl border-2 border-rule bg-white px-4">
                    @foreach ($janun as $jp)
                        <li><a href="{{ $jp->url() }}" class="flex min-h-12 flex-col justify-center py-2 hover:text-red"><span class="text-lg font-bold leading-snug">{{ $jp->title }}</span><span class="text-base text-ink2">{{ $jp->sectionName() }}</span></a></li>
                    @endforeach
                </ul>
            @endif
            @if ($pages !== [])
                {{-- the pages that are not pieces: kids' printables, coloring pages, tools, and (D485) the games, the Bengali calendar, serials, genre and topic pages, Gitanjali; each under its own name, in its own language --}}
                <h2 class="mt-8 text-sm font-extrabold uppercase tracking-wide text-ink2">{{ $sEn ? 'Pages, printables and tools' : __('পাতা, খেলা ও টুল') }}</h2>
                <ul data-search-pages class="mt-3 divide-y divide-rule rounded-2xl border-2 border-rule bg-white px-4">
                    @foreach ($pages as $pg)
                        <li @if ($pg['en']) lang="en" @elseif ($sEn) lang="bn" @endif><a href="{{ $pg['url'] }}" class="flex min-h-12 flex-col justify-center py-2 hover:text-red"><span class="text-lg font-bold leading-snug">{{ $pg['title'] }}</span>@if ($pg['line'] !== '')<span class="text-base text-ink2">{{ $pg['line'] }}</span>@endif</a></li>
                    @endforeach
                </ul>
            @endif
            @if ($pages === [] || $posts->total() > 0)
            <h2 class="mt-8 text-sm font-extrabold uppercase tracking-wide text-ink2">@if ($sEn)From the magazine · {{ $posts->total() }}@elseলেখা · {{ \App\Support\Bn::num((string) $posts->total()) }}টি@endif</h2>
            {{-- UX review: say so when the spelling was forgiven, so readers trust the results --}}
            @if ($posts->total() > 0 && $authors->isEmpty() && $posts->getCollection()->every(fn ($p) => mb_stripos($p->title.' '.$p->search_snippet, $q) === false))
                <p class="mt-2 text-sm text-ink2">{{ $sEn ? 'Pieces with a close spelling are shown too.' : 'বানান একটু আলাদা হলেও কাছাকাছি বানানের লেখাগুলোও দেখানো হচ্ছে।' }}</p>
            @endif
            @forelse ($posts as $p)
                <a href="{{ $p->url() }}" @if ($sEn && ! \App\Support\EnglishMenu::isEnglishSection($p->section?->slug)) lang="bn" @endif class="mt-3 flex gap-4 rounded-2xl border-2 border-rule bg-white p-3 hover:border-navy">
                    @if ($p->featured_image_path)
                        @php $v = \App\Support\Images::variants($p->featured_image_path); @endphp
                        <img src="{{ $v ? reset($v) : asset(ltrim($p->featured_image_path, '/')) }}" alt="{{ $p->title }}" loading="lazy" width="112" height="80" class="h-20 w-28 flex-none rounded-xl object-cover">
                    @endif
                    <span class="min-w-0">
                        <span class="block font-serif text-lg font-bold leading-snug">{{ $p->title }}</span>
                        <span class="text-base text-ink2">{{ $p->authors->first()?->publicName() }} · {{ $p->section?->name_bn }} · {{ \App\Support\Bn::date($p->published_at) }}</span>
                        @if ($p->search_snippet)<span class="mt-1 block border-l-2 border-red pl-2 font-serif text-ink2">“{{ $p->search_snippet }}”</span>@endif
                    </span>
                </a>
                @if ($loop->iteration % 10 === 0 && $loop->remaining > 2)<x-ad-slot spot="list" :height="250" />@endif {{-- D167 --}}
            @empty
                @if ($sEn)
                    <div class="mt-4 rounded-2xl border-2 border-dashed border-navy p-6 text-center">
                        <p>Nothing found for "{{ $q }}".</p>
                        @if ($suggest)
                            <p class="mt-3 text-lg">Did you mean: <a href="{{ $sGo($suggest) }}" class="font-bold text-sky-night underline">{{ $suggest }}</a>?</p>
                        @else
                            <p class="mt-2 text-ink2">Try fewer words, such as "bingo", "coloring" or "calendar".</p>
                        @endif
                        <p class="mt-3"><a href="{{ \App\Support\Printables::url() }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">All free printables →</a></p>
                    </div>
                @else
                <div class="mt-4 rounded-2xl border-2 border-dashed border-navy p-6 text-center">
                    <p>"{{ $q }}" দিয়ে কিছু পাওয়া গেল না।</p>
                    @if (array_filter($filters))<p class="mt-3"><a href="{{ \App\Support\Url::to('/search') }}?q={{ rawurlencode($q) }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">বাছাই সরিয়ে সব লেখায় খুঁজুন</a></p>@endif
                    @if ($suggest)
                        <p class="mt-3 text-lg">আপনি কি খুঁজছিলেন: <a href="{{ \App\Support\Url::to('/search') }}?q={{ rawurlencode($suggest) }}" class="font-bold text-sky-night underline">{{ $suggest }}</a>?</p>
                    @else
                        <p class="mt-2 text-ink2">কম শব্দে খুঁজে দেখুন, যেমন শুধু লেখকের নাম বা কবিতার একটি লাইনের দুটি শব্দ।</p>
                    @endif
                </div>
                @if ($authors->isEmpty())@include('partials.read-next', ['heading' => 'এগুলো পড়ে দেখতে পারেন'])@endif
                @endif
            @endforelse
            @endif
            @if ($posts->count() >= 5)<x-ad-slot spot="list" :height="250" />@endif
            <div class="mt-8">{{ $posts->links('pagination.hatpakha', ['en' => $sEn]) }}</div>
        @elseif ($sEn)
            <h2 class="mt-8 text-sm font-extrabold text-ink2">Try one of these</h2>
            <ul class="mt-3 flex flex-wrap gap-2">
                @foreach (['coloring pages', 'tracing', 'bingo', 'calendar', 'worksheets', 'multiplication'] as $idea)
                    <li><a href="{{ $sGo($idea) }}" rel="nofollow" class="flex h-11 items-center rounded-full border-2 border-navy bg-white px-4 font-bold hover:bg-peach-light">{{ $idea }}</a></li>
                @endforeach
            </ul>
            <p class="mt-6"><a href="{{ \App\Support\Printables::url() }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">All free printables →</a></p>
        @else
            {{-- Not a dead end (mobile UX review): ideas to search, and every section. --}}
            <h2 class="mt-8 text-sm font-extrabold text-ink2">খুঁজে দেখুন</h2>
            <ul class="mt-3 flex flex-wrap gap-2">
                @foreach (['বর্ষা', 'পুজো', 'মা', 'বৃষ্টি', 'শীত', 'ভ্রমণ', 'প্রেম', 'রবীন্দ্রনাথ'] as $idea)
                    <li><a href="{{ \App\Support\Url::to('/search') }}?q={{ rawurlencode($idea) }}" class="flex h-11 items-center rounded-full border-2 border-navy bg-white px-4 font-bold hover:bg-peach-light">{{ $idea }}</a></li>
                @endforeach
            </ul>
            <h2 class="mt-8 text-sm font-extrabold text-ink2">বিভাগ</h2>
            <ul class="mt-3 flex flex-wrap gap-2">
                @foreach (\App\Models\Section::allLinks() as [$name, $href])
                    <li><a href="{{ $href }}" class="flex h-11 items-center rounded-full bg-peach-light px-4 font-bold hover:bg-peach">{{ $name }}</a></li>
                @endforeach
            </ul>
        @endif
    </section>
</x-layouts.app>
