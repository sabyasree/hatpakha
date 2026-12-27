@php
    // the English section reads English (its name, the phone notice, the empty card); every other section is unchanged
    $arEn = \App\Support\EnglishMenu::isEnglishSection(($section ?? null)?->slug);
    // an English section sits under the English home page; "All English writing" also names its kinds that have pieces
    $arKinds = $arEn && $section->slug === \App\Support\EnglishHome::ALL
        ? \App\Models\Section::where('is_active', true)->whereIn('slug', array_keys(\App\Support\EnglishHome::KINDS))->whereHas('posts', fn ($q) => $q->published())->orderBy('sort')->get() : collect();
    $arUp = $arEn ? array_slice(\App\Http\Controllers\ArchiveController::sectionCrumbs($section), 1, -1) : [];
    $arDate = fn ($p) => $arEn ? (string) $p->published_at?->copy()->timezone('Asia/Kolkata')->format('j F Y') : \App\Support\Bn::date($p->published_at);
@endphp
<x-layouts.app :seo="$seo">
    <section class="mx-auto max-w-[1320px] px-5 py-12">
        @if ($arUp)
            <nav aria-label="Breadcrumb" lang="en" class="mb-2 flex flex-wrap items-center gap-x-2 text-base text-ink2">
                @foreach ($arUp as [$arName, $arHref])<a href="{{ $arHref }}" class="inline-flex min-h-11 items-center font-bold underline underline-offset-4">{{ $arName }}</a><span aria-hidden="true">›</span>@endforeach
            </nav>
        @endif
        @if ($kicker)<div class="font-hand text-2xl text-red">{{ $arEn ? 'Section' : $kicker }}</div>@endif
        <h1 class="font-display text-6xl font-extrabold leading-none" style="font-stretch: 78%">{{ $title }}</h1>
        @if (($section ?? null)?->about)<p class="mt-4 max-w-[720px] font-serif text-lg leading-relaxed text-ink2">{{ $section->about }}</p>@endif
        @if ($intro ?? null)<p class="mt-4 max-w-[720px] font-serif text-lg leading-relaxed text-ink2">{{ $intro }}</p>@endif
        @if ($collection ?? null)<p class="mt-3"><a href="{{ $collection->url() }}" class="inline-flex min-h-11 items-center font-bold text-red underline underline-offset-4">সম্পাদকের বাছাই: {{ $collection->title }} সংকলন →</a></p>@endif
        @if (($shelf ?? null) && $posts->total() === 0)
            {{-- C4: a shelf with nothing on it yet (no reader has answered in 90 days) still leads somewhere (A8) --}}
            <p class="mt-6 font-serif text-lg">এই তাকে এখনও কোনো লেখা ওঠেনি। লেখার নিচে "পড়ে কেমন লাগল?" ছুঁয়ে আপনিও জানাতে পারেন।</p>
            <div class="max-w-[720px]">@include('partials.read-next')</div>
        @endif
        @if (($section ?? null) && ($tg = \App\Support\Topics::groupForSection($section->slug)))
            @include('partials.topic-chips', ['topics' => \App\Support\Topics::liveIn($tg), 'heading' => 'বিষয় ধরে পড়ুন'])
        @endif
        @if ($section ?? null)
            {{-- D132: every new piece of this section, on the phone (no account needed) --}}
            <div class="mt-4"><x-push-button :topic="'section:'.$section->id" :off="$arEn ? '🔔 '.$section->name_bn.': tell me on my phone when a new piece comes' : '🔔 '.$section->name_bn.': নতুন লেখা এলে ফোনে জানান'" :on="$arEn ? '✓ '.$section->name_bn.': we will tell you on your phone' : '✓ '.$section->name_bn.': নতুন লেখা এলে ফোনে জানাব'" /></div>
        @endif
        @if ($arKinds->isNotEmpty())
            <nav aria-label="Kinds of writing" lang="en" class="mt-4 flex flex-wrap gap-2" data-en-kinds>
                @foreach ($arKinds as $arKind)
                    <a href="{{ $arKind->url() }}" class="inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-4 font-bold hover:bg-peach-light">{{ \App\Support\EnglishHome::KINDS[$arKind->slug][0] }}</a>
                @endforeach
            </nav>
        @endif
        @if (($section ?? null)?->slug === \App\Models\Section::KIDS)
            {{-- D488: the ছোটদের door leads here, so the page opens with everything the site has for children --}}
            @if (! ($age ?? null) && $posts->currentPage() === 1)@include('partials.kids-tiles', ['ktSection' => $section->url()])@endif
            {{-- D101: by age, and the alphabet --}}
            <nav class="mt-6 flex flex-wrap items-center gap-2" aria-label="বয়স ধরে">
                <a href="{{ $section->url() }}" class="flex min-h-11 items-center rounded-full border-2 border-navy px-4 font-bold {{ ! ($age ?? null) ? 'bg-navy text-white' : 'hover:bg-peach-light' }}" @if (! ($age ?? null)) aria-current="page" @endif>সব বয়স</a>
                @foreach (\App\Ai\KidsTeacher::AGES as $band => $label)
                    <a href="{{ $section->url() }}?age={{ $band }}" class="flex min-h-11 items-center rounded-full border-2 border-navy px-4 font-bold {{ ($age ?? null) === $band ? 'bg-navy text-white' : 'hover:bg-peach-light' }}" @if (($age ?? null) === $band) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
                <a href="{{ \App\Support\Url::to('/bornomala') }}" class="flex min-h-11 items-center rounded-full bg-sky px-4 font-bold text-navy hover:bg-sky-light">অ আ ক খ — বর্ণমালা →</a>
            </nav>
            {{-- UX review 2026-12-22: the way from the children's reading to the pages to print --}}
            <p class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-base">
                <a href="{{ \App\Support\KidsHub::url() }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">ছাপার পাতা: রং করা, অক্ষর লেখা, অঙ্ক (ইংরেজিতে) →</a>
                <a href="{{ \App\Support\TracingSheets::url(\App\Support\TracingSheets::BENGALI_BN) }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline">বর্ণমালা লেখার পাতা →</a>
            </p>
            @if (($age ?? null) && $posts->total() === 0)
                <p class="mt-6 font-serif text-lg text-ink2">এই বয়সের লেখা এখনও নেই। <a href="{{ $section->url() }}" class="font-bold text-sky-night underline">সব বয়সের লেখা দেখুন</a></p>
            @endif
        @endif
        @if (($section ?? null) && $posts->total() === 0 && ! ($age ?? null))
            {{-- D96: a new section waiting for its first piece --}}
            @if ($arEn)
                <div lang="en" class="mt-8 max-w-[720px] rounded-3xl border-2 border-dashed border-navy p-6 sm:p-8">
                    <p class="font-hand text-3xl text-red">New section</p>
                    <p class="mt-2 font-serif text-xl">Let the first piece in English be yours.</p>
                    <a href="{{ \App\Support\Url::to('/submit') }}?section={{ $section->slug }}" class="mt-5 inline-flex h-12 items-center rounded-full bg-red px-6 font-bold text-white shadow-[3px_3px_0_#13212C]">Send your writing</a>
                </div>
                <section lang="en" class="mt-8 max-w-[720px] rounded-3xl border-2 border-navy bg-white p-5 sm:p-6" aria-labelledby="en-next-h">
                    <h2 id="en-next-h" class="font-display text-2xl font-extrabold">Meanwhile, read these in English</h2>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach (\Illuminate\Support\Arr::except(\App\Support\EnglishMenu::magazine(), ['english', 'tools']) as $m)
                            <a href="{{ $m['href'] }}" class="inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-4 font-bold hover:bg-peach-light">{{ $m['label'] }} →</a>
                        @endforeach
                    </div>
                </section>
            @else
            <div class="mt-8 max-w-[720px] rounded-3xl border-2 border-dashed border-navy p-6 sm:p-8">
                <p class="font-hand text-3xl text-red">নতুন বিভাগ</p>
                <p class="mt-2 font-serif text-xl">এই বিভাগে প্রথম লেখাটি আপনার হোক।</p>
                <a href="{{ \App\Support\Url::to('/submit') }}?section={{ $section->slug }}" class="mt-5 inline-flex h-12 items-center rounded-full bg-red px-6 font-bold text-white shadow-[3px_3px_0_#13212C]">এই বিভাগে লেখা পাঠান</a>
            </div>
            <div class="max-w-[720px]">@include('partials.read-next', ['heading' => 'ততক্ষণ অন্য বিভাগের লেখা পড়ুন'])</div>
            @endif
        @endif
        @if (($shelves ?? collect())->isNotEmpty())
            {{-- D526: to the shelves under the list; the kinds have their own chips above --}}
            <nav class="mt-4 flex flex-wrap gap-x-5 gap-y-1" aria-label="এই পাতায়">
                @foreach ($shelves->whereNull(2) as [$sid, $heading])<a href="#tak-{{ $sid }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline underline-offset-4">{{ $heading }} ↓</a>@endforeach
            </nav>
        @endif
        {{-- Phones: one readable list (mobile UX review); wider screens: the card grid. --}}
        <span id="lekha" class="block scroll-mt-24"></span>   {{-- D488: where the children's first tile ("গল্প ও ছড়া") lands --}}
        <ul class="mt-6 divide-y divide-rule border-y border-rule sm:hidden">
            @foreach ($posts as $p)
                <li>@if ($arEn)<x-post-row :post="$p" :meta="implode(' · ', array_filter([$p->authors->first()?->publicName(), $arDate($p)]))" />@else<x-post-row :post="$p" />@endif</li>
                @if ($loop->iteration % 10 === 0 && $loop->remaining > 2)<li class="list-none"><x-ad-slot spot="list" :height="250" /></li>@endif
            @endforeach
        </ul>
        <div class="mt-8 hidden gap-6 sm:grid sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($posts as $p)
                <a href="{{ $p->url() }}" class="block"><x-title-card :post="$p" />@if ($p->hasCardImage())<span class="mt-2 block font-serif text-base font-bold leading-snug sm:text-lg">{{ $p->title }}</span>@endif<span class="mt-1 block text-base font-semibold text-ink2">{{ $p->authors->first()?->publicName() }} · {{ $arDate($p) }}</span></a>
                @if ($loop->iteration % 8 === 0 && $loop->remaining > 2)<div class="col-span-full"><x-ad-slot spot="list" :height="250" /></div>@endif
            @endforeach
        </div>
        @if ($posts->count() >= 6)<x-ad-slot spot="list" :height="250" />@endif
        <div class="mt-10">{{ $posts->links('pagination.hatpakha', ['en' => $arEn]) }}</div>
        @if ($shelfFaq ?? [])
            @include('partials.story-shelves')
        @endif
        @if (($topic ?? null) === 'pujor-lekha' && \App\Http\Controllers\JanunController::anyLive() && \App\Models\JanunPage::live()->where('section', 'puja')->exists())
            {{-- D301: from the puja stories to the puja rules and mantras --}}
            <a href="{{ \App\Support\Url::to('/janun/puja') }}" class="mt-8 flex min-h-11 items-center rounded-xl border-2 border-navy px-4 font-bold hover:bg-peach-light">পুজোর নিয়ম, উপকরণ ও মন্ত্র (অর্থসহ): জেনে রাখুন →</a>
        @endif
        @if ($topic ?? null)
            {{-- D293: from one topic to the others --}}
            @include('partials.topic-chips', ['topics' => \App\Support\Topics::liveIn(), 'heading' => 'আরও বিষয়', 'current' => $topic, 'class' => 'mt-10'])
            <a href="{{ \App\Support\Url::to('/bishoy') }}" class="mt-4 inline-flex min-h-11 items-center font-bold text-sky-night underline">সব বিষয় →</a>
        @endif
    </section>
</x-layouts.app>
