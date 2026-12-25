{{-- Part D: the writers' wall of honour (App\Support\WallOfHonour). Names only, অ to হ inside each group; no counts
     beside a name and no ranking. Every group comes from the site's own records. With nothing to show, it says so. --}}
@php
    use App\Support\Url;
@endphp
<x-layouts.app :seo="$seo">
    <section class="mx-auto max-w-[1120px] px-5 pb-16 pt-6" data-wall>
        <nav aria-label="অবস্থান" class="flex flex-wrap items-center text-base text-ink2"><a href="{{ url('/') }}/" class="inline-flex min-h-11 items-center hover:text-red">হাতপাখা</a><span class="px-1" aria-hidden="true">›</span><a href="{{ Url::to('/lekhok') }}" class="inline-flex min-h-11 items-center hover:text-red">লেখকেরা</a></nav>
        <p class="font-hand text-2xl text-red">অভিনন্দন</p>
        <h1 class="font-display text-4xl font-extrabold leading-tight md:text-5xl">লেখকদের সম্মান-ফলক</h1>
        <p class="mt-3 max-w-[46rem] font-serif text-lg leading-relaxed">হাতপাখা দাঁড়িয়ে আছে তার লেখকদের উপর। যাঁরা অনেক দিন ধরে লিখছেন, যাঁরা অনেক লিখেছেন, আর যাঁরা সদ্য শুরু করলেন, সবার নাম এখানে। প্রতিটি ভাগে নাম অ থেকে হ; কে আগে কে পরে, তার কোনো মানে নেই।</p>

        @forelse ($groups as $g)
            <section class="mt-8" aria-labelledby="wall-{{ $g['key'] }}" data-wall-group="{{ $g['key'] }}">
                <h2 id="wall-{{ $g['key'] }}" class="border-b-2 border-navy pb-2 font-display text-3xl font-extrabold">{{ $g['title'] }}</h2>
                <p class="mt-2 text-ink2">{{ $g['note'] }}</p>
                <ul class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($g['writers'] as $w)
                        @if ($a = $authors[$w['id']] ?? null)
                            <li><a href="{{ $a->url() }}" class="flex min-h-14 items-center gap-3 rounded-2xl border-2 border-navy bg-white px-3 py-2 hover:bg-peach-light">
                                @if ($a->avatar_path)<img src="{{ asset($a->avatar_path) }}" alt="" loading="lazy" width="40" height="40" class="h-10 w-10 flex-none rounded-full border-2 border-navy object-cover">
                                @else<span aria-hidden="true" class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-peach font-display text-lg font-extrabold text-navy">{{ mb_substr($w['name'], 0, 1) }}</span>@endif
                                <span class="min-w-0"><span class="block font-serif text-lg font-bold leading-snug">{{ $w['name'] }}</span>
                                    @if (! empty($w['label']))<span class="block text-sm text-ink2">{{ $w['label'] }}</span>@endif</span>
                            </a></li>
                        @endif
                    @endforeach
                </ul>
            </section>
        @empty
            <p class="mt-8 rounded-2xl border-2 border-dashed border-navy p-6 text-lg">এই পাতায় এখনও কোনো নাম ওঠেনি। লেখকদের লেখা প্রকাশিত হতে থাকলে এখানে নাম উঠবে।</p>
        @endforelse

        <p class="mt-10 max-w-[46rem] text-ink2">এই তালিকা হাতপাখার নিজের খাতা থেকে তৈরি: কার কটি লেখা প্রকাশিত, প্রথম লেখা কবে। নিজের নাম এখানে না রাখতে চাইলে <a href="{{ Url::to('/contact-us') }}" class="font-bold text-navy underline underline-offset-4">আমাদের জানান</a>।</p>
        <div class="mt-4 flex flex-wrap gap-3">
            <a href="{{ Url::to('/lekhok') }}" class="flex h-12 items-center rounded-full border-2 border-navy bg-white px-6 font-bold text-navy">সব লেখক, অ থেকে হ</a>
            <a href="{{ \App\Support\WriterPromise::url() }}" class="flex h-12 items-center rounded-full border-2 border-navy bg-white px-6 font-bold text-navy">লেখকদের কাছে আমাদের কথা</a>
        </div>
    </section>
</x-layouts.app>
