{{-- D436: under a serial episode, two or three other serials readers can start ($moreSerials from PostController). --}}
@if (! empty($moreSerials) && $moreSerials->isNotEmpty())
    <section class="mb-8" aria-labelledby="more-serials-h" data-more-serials>
        <h2 id="more-serials-h" class="font-display text-2xl font-extrabold">আরও ধারাবাহিক</h2>
        <ul class="mt-2 divide-y divide-rule border-y-2 border-navy">
            @foreach ($moreSerials as $s)
                <li><a href="{{ $s->url() }}" class="flex min-h-14 items-center justify-between gap-3 py-3 hover:text-red">
                    <span><span class="block font-serif text-lg font-bold">{{ $s->title }}</span>
                        <span class="block text-sm text-ink2">{{ \App\Support\SerialSeo::kind($s) }}</span></span><span aria-hidden="true">→</span></a></li>
            @endforeach
        </ul>
        @unless ($post->isLastEpisode())<a href="{{ \App\Support\Url::to('/dharabahik') }}" class="mt-2 inline-flex min-h-11 items-center font-bold underline">সব ধারাবাহিক দেখুন</a>@endunless
    </section>
@endif
