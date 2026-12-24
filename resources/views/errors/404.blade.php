@php
    // D482: an address under the English printables, coloring pages, children's section, Gitanjali or the English
    // festival and name pages gets this page in English; every other address the Bengali one, as before.
    $en = request()->is('free-printables/*', 'coloring-pages/*', 'kids/*', 'printables/*', 'tagore/*', 'festivals/*', 'bengali-baby-names/*', 'english/*');
    // D485: under the printables, the children's section or coloring pages the page brings the printables' own menu
    // (it showed the English-reading strip); Gitanjali, festival and name addresses keep the small magazine menu.
    $enPrint = $en && request()->is('free-printables/*', 'coloring-pages/*', 'kids/*', 'printables/*');
    $seo = $en ? new \App\Seo\Seo(title: '404 · Page not found', noindex: true, canonical: null, usa: true)
        : new \App\Seo\Seo(title: '404 · এই পাতাটি খুঁজে পাওয়া গেল না।', noindex: true, canonical: null);
    $suggest = $en ? collect() : \App\Models\Post::published()->with('authors', 'section')->where('language', 'bn')
        ->whereHas('section', fn ($q) => $q->whereIn('slug', ['poetry', 'short-stories']))->latest('published_at')->limit(4)->get();
@endphp
<x-layouts.app :seo="$seo">
    @if ($en)
    @if ($enPrint)
        @include('printables.partials.bar', ['slug' => '404'])
    @endif
    <section class="mx-auto max-w-[760px] px-5 pb-10 pt-14 text-center" lang="en">
        <div class="font-display text-7xl font-extrabold text-red md:text-8xl">404</div>
        <h1 class="mt-3 font-display text-3xl font-extrabold">This page could not be found.</h1>
        <p class="mt-3 text-lg text-ink2">The address may have changed, or the link may have a mistake in it. Try a search, or start from one of these pages.</p>
        <form method="GET" action="{{ \App\Support\Url::to('/search') }}" role="search" class="mx-auto mt-6 flex max-w-[480px] gap-2">
            <label for="q404" class="sr-only">What are you looking for?</label>
            <input id="q404" name="q" type="search" maxlength="80" placeholder="Search Hatpakha" class="h-12 min-w-0 flex-1 rounded-full border-2 border-navy bg-white px-5 text-lg">
            <input type="hidden" name="en" value="1">
            <button class="h-12 flex-none rounded-full bg-red px-5 font-bold text-white">Search</button>
        </form>
        <div class="mt-7 flex flex-wrap justify-center gap-3">
            <a href="{{ \App\Support\Printables::url() }}" class="inline-flex h-12 items-center rounded-full bg-navy px-6 font-bold text-paper">Free printables</a>
            @if (\App\Support\KidsHub::live(\App\Support\KidsHub::url()))<a href="{{ \App\Support\KidsHub::url() }}" class="inline-flex h-12 items-center rounded-full border-2 border-navy px-6 font-bold">Kids</a>@endif
            @if (\App\Support\ColoringPages::listed() !== [])<a href="{{ \App\Support\ColoringPages::url() }}" class="inline-flex h-12 items-center rounded-full border-2 border-navy px-6 font-bold">Coloring pages</a>@endif
            <a href="{{ \App\Support\Url::to('/') }}" class="inline-flex h-12 items-center rounded-full border-2 border-navy px-6 font-bold">Hatpakha home</a>
        </div>
    </section>
    @else
    <section class="mx-auto max-w-[760px] px-5 pb-10 pt-14 text-center">
        <div class="font-display text-7xl font-extrabold text-red md:text-8xl">404</div>
        <h1 class="mt-3 font-display text-3xl font-extrabold">এই পাতাটি খুঁজে পাওয়া গেল না।</h1>
        <p class="mt-3 font-serif text-lg text-ink2">ঠিকানাটা হয়তো বদলে গেছে, বা লিংকে ভুল আছে। নিচের লেখাগুলো পড়ে দেখতে পারেন।</p>
        <form method="GET" action="{{ \App\Support\Url::to('/search') }}" role="search" class="mx-auto mt-6 flex max-w-[480px] gap-2">
            <label for="q404" class="sr-only">কী খুঁজছেন</label>
            <input id="q404" name="q" type="search" maxlength="80" placeholder="লেখা, লেখক বা বিষয়" class="h-12 min-w-0 flex-1 rounded-full border-2 border-navy bg-white px-5 text-lg">
            <button class="h-12 flex-none rounded-full bg-red px-5 font-bold text-white">খুঁজুন</button>
        </form>
        <div class="mt-7 flex flex-wrap justify-center gap-3">
            <a href="{{ url('/') }}/" class="inline-flex h-12 items-center rounded-full bg-navy px-6 font-bold text-paper">প্রথম পাতায় ফিরুন</a>
            <a href="{{ \App\Support\Url::to('/category/poetry') }}" class="inline-flex h-12 items-center rounded-full border-2 border-navy px-6 font-bold">কবিতা</a>
            <a href="{{ \App\Support\Url::to('/category/short-stories') }}" class="inline-flex h-12 items-center rounded-full border-2 border-navy px-6 font-bold">গল্প</a>
            {{-- D485: more than reading: today's games, the tools, search, and the page that lists everything here --}}
            <a href="{{ \App\Support\Url::to('/khela/aaj') }}" class="inline-flex h-12 items-center rounded-full border-2 border-navy px-6 font-bold">আজকের খেলা</a>
            <a href="{{ \App\Support\Tools::url() }}" class="inline-flex h-12 items-center rounded-full border-2 border-navy px-6 font-bold">বাংলা টুলস</a>
            <a href="{{ \App\Support\Url::to('/search') }}" class="inline-flex h-12 items-center rounded-full border-2 border-navy px-6 font-bold">খুঁজুন</a>
            <a href="{{ \App\Support\Url::to('/hatpakhay-ki-ache') }}" class="inline-flex h-12 items-center rounded-full border-2 border-navy px-6 font-bold">হাতপাখায় কী আছে</a>
        </div>
    </section>
    @endif
    @if ($suggest->isNotEmpty())
        <section class="mx-auto max-w-[1100px] px-5 pb-6">
            <h2 class="mb-4 font-display text-2xl font-extrabold">সাম্প্রতিক কবিতা ও গল্প</h2>
            <ul class="divide-y divide-rule border-y border-rule">
                @foreach ($suggest as $p)
                    <li><x-post-row :post="$p" /></li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layouts.app>
