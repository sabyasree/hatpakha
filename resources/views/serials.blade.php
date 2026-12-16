{{-- D108: all serials, newest episode first. --}}
<x-layouts.app :seo="$seo">
    <section class="mx-auto max-w-[1100px] px-5 pb-16 pt-10">
        <div class="font-hand text-2xl text-red">রোজ সকালে নতুন পর্ব</div>
        <h1 class="font-display text-5xl font-extrabold md:text-6xl" style="font-stretch: 80%">ধারাবাহিক</h1>
        <p class="mt-3 max-w-[60ch] font-serif text-lg text-ink2">রহস্য, অলৌকিক, প্রেম আর সম্পর্কের গল্প। হাতপাখা ডেস্কের ধারাবাহিকে রোজ সকালে নতুন পর্ব, লেখকদের ধারাবাহিকে প্রতি শনিবার। আগের পর্ব ভুলে গেলে গল্পের পাতাতেই সব পর্ব আছে।</p>
        @include('partials.genre-chips', ['heading' => 'ধরন বেছে নিন'])   {{-- D435 --}}
        @if ($serials->isEmpty())
            <p class="mt-8 font-serif text-lg">প্রথম ধারাবাহিক শিগগির শুরু হচ্ছে।</p>
            @include('partials.read-next', ['heading' => 'ততক্ষণ এগুলো পড়ুন'])
        @else
            <ul class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($serials as $s)
                    <li><a href="{{ $s->url() }}" class="lift block overflow-hidden rounded-2xl border-2 border-navy bg-white hover:bg-peach-light">
                        @if ($pic = $s->picture())
                            <picture class="contents">{!! \App\Support\Images::source($pic['path'], '(max-width: 640px) 100vw, 420px') !!}<img src="{{ asset($pic['path']) }}" alt="{{ $s->title }}" width="{{ $pic['width'] }}" height="{{ $pic['height'] }}" loading="lazy" class="aspect-[3/2] w-full object-cover"></picture>
                        @endif
                        <span class="block p-4">
                            <span class="text-sm font-bold text-red">{{ filled($s->genre) ? $s->genre.' · ' : '' }}{{ $s->status === 'finished' ? 'সমাপ্ত' : $s->cadenceShort() }}</span>
                            <span class="mt-1 block font-display text-2xl font-extrabold leading-tight">{{ $s->title }}</span>
                            @if ($s->logline)<span class="mt-2 line-clamp-3 block font-serif text-ink2">{{ $s->logline }}</span>@endif
                            <span class="mt-2 block text-sm font-bold">{{ \App\Support\Bn::num((string) $s->liveEpisodes()->count()) }}টি পর্ব</span>
                        </span></a></li>
                @endforeach
            </ul>
        @endif
        <x-ad-slot spot="list" :height="250" />   {{-- D361 (B3): this page had no ad --}}
    </section>
</x-layouts.app>
