{{-- D108: one serial: poster, the story in a line, every episode, and "tell me when the next one comes". --}}
@php
    // D281: read marks and "where you stopped" only from a signed-in reader's own reading history
    $read = \App\Support\EpisodeNav::readMap(auth()->user(), $episodes);
    $resume = \App\Support\EpisodeNav::resume($episodes, $read);
@endphp
<x-layouts.app :seo="$seo">
    <div class="h-1 bg-gradient-to-r from-pink via-red to-peach" aria-hidden="true"></div>
    <article class="mx-auto max-w-[820px] px-5 pb-16 pt-8">
        <nav aria-label="অবস্থান" class="text-sm text-ink2">
            <a href="{{ \App\Support\Url::to('/dharabahik') }}" class="inline-flex min-h-11 items-center hover:text-red">← সব ধারাবাহিক</a>
        </nav>
        @unless ($serial->isPublic())
            <p class="mt-3 rounded-xl border-2 border-red bg-peach-light p-3 font-bold" role="status">প্রস্তাব: এখনও শুরু হয়নি। শুধু সম্পাদকেরা দেখতে পাচ্ছেন।</p>
        @endunless
        @if ($serial->cover_path)
            <picture class="contents">{!! \App\Support\Images::source($serial->cover_path, '(max-width: 760px) 100vw, 720px') !!}<img src="{{ asset($serial->cover_path) }}" alt="{{ $serial->title }}" width="{{ $serial->cover_width }}" height="{{ $serial->cover_height }}" fetchpriority="high" class="mt-4 block h-auto max-h-[70vh] w-full rounded-2xl object-cover"></picture>
            <p class="mt-1 text-right text-[11px] leading-none text-ink2">ছবি: এআই</p>
        @endif
        <div class="mt-4 flex flex-wrap items-center gap-2 text-sm font-bold">
            <span class="rounded-full bg-red px-3 py-1 text-white">ধারাবাহিক</span>
            @if ($serial->genre)<span class="rounded-full border-2 border-navy px-3 py-0.5">{{ $serial->genre }}</span>@endif
            <span class="text-ink2">{{ $serial->status === 'finished' ? 'সমাপ্ত' : 'প্রতি '.$serial->dayName().' নতুন পর্ব' }}</span>
        </div>
        <h1 class="mt-3 font-display text-5xl font-extrabold leading-tight md:text-6xl" style="font-stretch: 85%">{{ $serial->title }}</h1>
        @if ($serial->logline)<p class="mt-4 font-serif text-xl leading-relaxed">{{ $serial->logline }}</p>@endif
        @if ($episodes->isNotEmpty())<p class="mt-2 font-bold text-ink2">{{ \App\Support\Bn::num((string) $episodes->count()) }}টি পর্ব বেরিয়েছে{{ $serial->status === 'active' ? ' · প্রতি '.$serial->dayName().' নতুন পর্ব' : '' }}</p>@endif

        @if (session('serial_status'))<p class="mt-4 rounded-2xl bg-sky-tint p-3 font-semibold" role="status">{{ session('serial_status') }}</p>@endif
        <div class="mt-5 flex flex-wrap gap-3">
            @if ($episodes->isNotEmpty())
                <a href="{{ $episodes->first()->url() }}" class="inline-flex min-h-14 w-full flex-col items-center justify-center rounded-full bg-navy px-6 py-1 text-lg font-bold leading-snug text-white sm:w-auto">পর্ব ১ থেকে পড়া শুরু করুন →<span class="text-sm font-semibold text-peach">{{ $episodes->first()->episodeLabel() }}</span></a>
                @if ($resume)
                    <a href="{{ $resume[1]->url() }}" class="inline-flex min-h-14 w-full items-center justify-center rounded-full border-2 border-navy bg-white px-6 text-lg font-bold sm:w-auto">{{ $resume[0] }}: পর্ব {{ \App\Support\Bn::num((string) $resume[1]->episode_no) }} →</a>
                @endif
            @endif
            @if ($serial->status !== 'finished')
                @include('serial-follow')
            @endif
        </div>

        <h2 class="mt-10 font-display text-3xl font-extrabold">সব পর্ব</h2>
        @if ($episodes->isEmpty())
            <p class="mt-3 text-ink2">প্রথম পর্ব শিগগির আসছে।</p>
        @else
            <ol class="mt-3 divide-y divide-rule border-y-2 border-navy">
                @foreach ($episodes as $e)
                    <li><a href="{{ $e->url() }}" class="flex min-h-14 items-center justify-between gap-3 py-3 hover:text-red">
                        <span><span class="block font-serif text-lg font-bold">{{ $e->episodeLabel() }}@if ($loop->first && $episodes->count() > 1) <span class="ml-1 rounded-full bg-red px-2 align-middle font-sans text-xs text-white">শুরু এখান থেকে</span>@endif</span>
                            <span class="block text-sm text-ink2">{{ \App\Support\Bn::date($e->published_at) }}</span></span>@if ($m = \App\Support\EpisodeNav::mark($read, $e->id))<span class="flex-none text-sm font-bold {{ $m === 'অর্ধেক পড়া' ? 'text-red' : 'text-ink2' }}">{{ $m }}</span>@else<span aria-hidden="true">→</span>@endif</a></li>
                    @if ($loop->iteration === 8 && $loop->remaining >= 2)<li class="list-none"><x-ad-slot spot="list" :height="250" /></li>@endif   {{-- D361 (B4): a long serial gets a second ad --}}
                @endforeach
            </ol>
            @if ($serial->status === 'active')
                @if ($teaser = $episodes->last()?->episode_teaser)
                    <p class="mt-4 rounded-xl border-2 border-navy bg-sky-tint p-3 font-serif text-lg"><strong class="font-sans text-sm text-red">পরের পর্বে</strong><br>{{ $teaser }}</p>
                @endif
                <p class="mt-3 font-bold text-ink2">পরের পর্ব আসবে {{ $serial->dayName() }}।</p>
            @endif
            @include('case-guess', ['serial' => $serial])
            <x-ad-slot spot="list" :height="250" />
        @endif
    </article>
</x-layouts.app>
