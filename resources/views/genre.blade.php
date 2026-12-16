{{-- D435: one genre page (/bhuter-golpo/…): the serials of this kind, their newest episodes, single stories from the
     archive, the other genres and a few questions. Every word of copy comes from App\Support\Genres; every title, count
     and date from the database. --}}
@php
    use App\Support\Bn;
    use App\Support\Genres;
    use App\Support\Url;
    $others = Genres::links($genre['slug']);
    $topicsLive = \App\Support\Topics::live();
    $topic = collect($genre['topics'])->first(fn ($t) => isset($topicsLive[$t]));
@endphp
<x-layouts.app :seo="$seo">
    <div class="mx-auto max-w-[1100px] px-5 pb-16 pt-6">
        <nav aria-label="অবস্থান" class="flex flex-wrap items-center gap-x-2 text-sm text-ink2">
            <a href="{{ Url::to('/') }}" class="inline-flex min-h-11 items-center hover:text-red">হাতপাখা</a><span aria-hidden="true">›</span>
            <a href="{{ Url::to('/dharabahik') }}" class="inline-flex min-h-11 items-center hover:text-red">ধারাবাহিক</a><span aria-hidden="true">›</span>
            <span class="font-bold text-navy">{{ $genre['name'] }}</span>
        </nav>

        <header>
            <div class="font-hand text-2xl text-red">{{ $genre['kicker'] }}</div>
            <h1 class="font-display text-5xl font-extrabold leading-tight md:text-6xl" style="font-stretch: 80%">{{ $genre['h1'] }}</h1>
            @foreach ($genre['intro'] as $para)
                <p class="mt-3 max-w-[62ch] font-serif text-lg leading-relaxed text-ink2">{{ $para }}</p>
            @endforeach
        </header>

        @if ($empty)
            <p class="mt-8 max-w-[62ch] rounded-2xl border-2 border-navy bg-peach-light p-4 font-serif text-lg" role="status">এই ধরনের গল্প এখনও এখানে ওঠেনি। শুরু হলে এই পাতাতেই পাবেন।</p>
        @endif

        @if ($serials->isNotEmpty())
            <section class="mt-8" aria-labelledby="genre-serials-h">
                <h2 id="genre-serials-h" class="font-display text-3xl font-extrabold">{{ $genre['name'] }}: ধারাবাহিক</h2>
                <ul class="mt-4 grid gap-6 sm:grid-cols-2 lg:grid-cols-3" data-genre-serials>
                    @foreach ($serials as $s)
                        @php $pic = $s->picture(); $ep1 = $first->get($s->id); @endphp
                        <li class="flex flex-col overflow-hidden rounded-2xl border-2 border-navy bg-white">
                            @if ($pic)
                                <a href="{{ $s->url() }}" tabindex="-1" aria-hidden="true"><picture class="contents">{!! \App\Support\Images::source($pic['path'], '(max-width: 640px) 100vw, 420px') !!}<img src="{{ asset($pic['path']) }}" alt="" width="{{ $pic['width'] }}" height="{{ $pic['height'] }}" @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif class="aspect-[3/2] w-full border-b-2 border-navy object-cover"></picture></a>
                            @endif
                            <div class="flex flex-1 flex-col p-4">
                                <p class="text-sm font-bold text-red">{{ Genres::rhythm($s) }} · {{ Bn::num((string) $s->live_count) }}টি পর্ব</p>
                                <h3 class="mt-1 font-display text-2xl font-extrabold leading-tight"><a href="{{ $s->url() }}" class="hover:text-red">{{ $s->title }}</a></h3>
                                @if ($s->logline)<p class="mt-2 line-clamp-3 font-serif text-ink2">{{ $s->logline }}</p>@endif
                                <div class="mt-auto flex flex-wrap items-center gap-x-4 gap-y-2 pt-4">
                                    @if ($ep1)
                                        <a href="{{ $ep1->url() }}" class="inline-flex min-h-11 items-center rounded-full bg-navy px-5 font-bold text-white hover:bg-red-dark" aria-label="{{ $s->title }}: প্রথম পর্ব থেকে পড়ুন">প্রথম পর্ব থেকে পড়ুন</a>
                                    @endif
                                    <a href="{{ $s->url() }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline underline-offset-4" aria-label="{{ $s->title }}: সব পর্ব">সব পর্ব →</a>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- D111: never on the first screen; one slot after the serial cards --}}
            <x-ad-slot spot="list" :height="250" />
        @endif

        @if ($episodes->isNotEmpty())
            <section class="mt-10" aria-labelledby="genre-new-h">
                <h2 id="genre-new-h" class="font-display text-3xl font-extrabold">নতুন পর্ব</h2>
                <ol class="mt-3 divide-y divide-rule border-y-2 border-navy sm:grid sm:grid-cols-2 sm:gap-x-8 sm:divide-y-0" data-genre-episodes>
                    @foreach ($episodes as $e)
                        <li class="sm:border-b sm:border-rule"><a href="{{ $e->url() }}" class="flex min-h-14 items-center justify-between gap-3 py-3 hover:text-red">
                            <span class="min-w-0"><span class="block text-sm font-bold text-ink2">{{ $e->serial->title }} · {{ Bn::date($e->published_at) }}</span>
                                <span class="block font-serif text-lg font-bold leading-snug">{{ $e->episodeLabel() }}</span></span><span aria-hidden="true">→</span></a></li>
                    @endforeach
                </ol>
            </section>
        @endif

        @if ($stories->isNotEmpty())
            <section class="mt-10" aria-labelledby="genre-stories-h">
                <h2 id="genre-stories-h" class="font-display text-3xl font-extrabold">এক বসায় পড়ার {{ $genre['name'] }}</h2>
                <p class="mt-1 text-ink2">হাতপাখার লেখকদের ছোটগল্প, পাঠকের পছন্দ ধরে সাজানো।</p>
                <ul class="mt-3 divide-y divide-rule border-y border-rule sm:grid sm:grid-cols-2 sm:gap-x-8" data-genre-stories>
                    @foreach ($stories as $p)
                        <li><x-post-row :post="$p" /></li>
                    @endforeach
                </ul>
                @if ($topic)
                    <a href="{{ \App\Support\Topics::url($topic) }}" class="mt-3 inline-flex min-h-11 items-center font-bold text-sky-night underline underline-offset-4">আরও {{ \App\Support\Topics::name($topic) }} →</a>
                @endif
            </section>
        @endif

        <nav class="mt-10" aria-labelledby="genre-more-h" data-genre-links>
            <h2 id="genre-more-h" class="font-display text-3xl font-extrabold">অন্য ধরনের গল্প</h2>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($others as $slug => $name)
                    <a href="{{ Genres::url($slug) }}" class="inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-4 font-bold hover:bg-peach-light">{{ $name }}</a>
                @endforeach
                <a href="{{ Url::to('/dharabahik') }}" class="inline-flex min-h-11 items-center rounded-full bg-navy px-4 font-bold text-white hover:bg-red-dark">সব ধারাবাহিক →</a>
            </div>
        </nav>

        @if ($empty)
            @include('partials.read-next', ['heading' => 'ততক্ষণ এগুলো পড়ুন'])
        @endif

        <section class="mt-10 max-w-[760px]" aria-labelledby="genre-faq-h">
            <h2 id="genre-faq-h" class="font-display text-3xl font-extrabold">প্রশ্ন ও উত্তর</h2>
            <div class="mt-3 divide-y divide-rule border-y-2 border-navy" data-genre-faq>
                @foreach ($faq as [$q, $a])
                    <details class="group py-1">
                        <summary class="flex min-h-12 cursor-pointer items-center justify-between gap-3 font-bold"><h3 class="text-lg">{{ $q }}</h3><span class="flex-none text-red group-open:rotate-45" aria-hidden="true">+</span></summary>
                        <p class="pb-3 font-serif text-lg leading-relaxed">{{ $a }}</p>
                    </details>
                @endforeach
            </div>
            <p class="mt-3 flex flex-wrap gap-x-5">
                <a href="{{ Url::to('/submit') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline underline-offset-4">লেখা পাঠান →</a>
                <a href="{{ Url::to('/app') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline underline-offset-4">হাতপাখা অ্যাপ →</a>
            </p>
        </section>
    </div>
</x-layouts.app>
