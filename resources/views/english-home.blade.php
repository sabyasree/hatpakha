{{-- /english/: the English home page (EnglishHomeController, App\Support\EnglishHome; owner 2026-12-22). Top to bottom:
     what Hatpakha is, the newest English pieces, a block for each kind that has pieces, the way to all English writing,
     the other English pages, an invitation to write, and the way back to the Bengali magazine. A block with nothing in
     it is not drawn. Ads (D111, D361): never above the first list, two at most. --}}
@php
    $U = fn (string $p) => \App\Support\Url::to($p);
    $h2 = 'font-display text-[28px] font-extrabold leading-tight md:text-4xl';
    $allLink = 'inline-flex min-h-11 flex-none items-center font-bold text-red-dark underline underline-offset-4 hover:text-red';
    $lead = $latest->first();
    $rest = $latest->slice(1)->values();
@endphp
<x-layouts.app :seo="$seo">
    <div lang="en" data-english-home>
        <header class="relative overflow-hidden border-b-2 border-navy bg-peach-light">
            <x-fan class="pointer-events-none absolute -right-12 bottom-0 w-48 opacity-30 sm:right-6 sm:w-80 lg:w-[420px]" :hub="null" />
            <div class="relative mx-auto max-w-[1320px] px-5 py-10 sm:py-14">
                <p class="text-sm font-bold uppercase tracking-wide text-red-dark">A Bengali literary magazine · Since 2012</p>
                {{-- its size is the English magazine pages' one heading scale (resources/css/english.css) --}}
                <h1 class="mt-2 font-display font-extrabold" style="font-stretch: 78%">Hatpakha in English</h1>
                <p class="mt-4 max-w-[60ch] font-serif text-xl leading-relaxed">Hatpakha (<span lang="bn">হাতপাখা</span>) is an online Bengali literary magazine, published since 2012 (ISSN 2321-3035). This is where its poems, stories and essays in English are kept.</p>
                @if ($kinds || ($any && $allUrl))
                    <nav aria-label="Kinds of writing" class="mt-6 flex flex-wrap gap-2">
                        @foreach ($kinds as $slug => $k)
                            <a href="#{{ $slug }}" class="inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-5 font-bold hover:bg-navy hover:text-white">{{ $k['name'] }}</a>
                        @endforeach
                        @if ($any && $allUrl)<a href="{{ $allUrl }}" class="inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-navy px-5 font-bold text-white hover:bg-red">All English writing</a>@endif
                    </nav>
                @endif
            </div>
        </header>

        {{-- D487: the six doors, the same as on the Bengali home page, in English (App\Support\Doors) --}}
        @include('partials.home-doors', ['drLang' => 'en'])

        <div class="mx-auto max-w-[1320px] px-5 pb-16">
            @if ($lead)
                <section class="pt-10" aria-labelledby="en-latest-h" data-en-block="latest">
                    <p class="font-hand text-2xl text-red" aria-hidden="true">New</p>
                    <h2 id="en-latest-h" class="{{ $h2 }}">Latest</h2>
                    <div class="mt-5 grid gap-x-10 gap-y-2 lg:grid-cols-12">
                        <div class="{{ $rest->isNotEmpty() ? 'lg:col-span-6' : 'max-w-[720px] lg:col-span-12' }}">@include('partials.english-piece', ['p' => $lead, 'as' => 'lead'])</div>
                        @if ($rest->isNotEmpty())
                            <ul class="mt-4 divide-y divide-rule border-y border-rule lg:col-span-6 lg:mt-0">
                                @foreach ($rest as $p)
                                    <li>@include('partials.english-piece', ['p' => $p, 'as' => 'row'])</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </section>
                @if ($kinds)<x-ad-slot spot="english" :height="250" lang="en" />@endif
            @else
                {{-- nothing to list yet: the same invitation an empty English section gives (archive.blade.php) --}}
                <div class="mt-10 max-w-[720px] rounded-3xl border-2 border-dashed border-navy p-6 sm:p-8" data-en-block="empty">
                    <p class="font-hand text-3xl text-red">New</p>
                    <p class="mt-2 font-serif text-xl">Let the first piece in English be yours.</p>
                    <a href="{{ $U('/submit') }}" class="mt-5 inline-flex h-12 items-center rounded-full bg-red px-6 font-bold text-white shadow-[3px_3px_0_#13212C]">Send your writing</a>
                </div>
            @endif

            @foreach ($kinds as $slug => $k)
                <section id="{{ $slug }}" class="scroll-mt-24 pt-12" aria-labelledby="{{ $slug }}-h" data-en-block="{{ $slug }}">
                    <div class="flex flex-wrap items-end justify-between gap-x-6 border-b-2 border-navy pb-2">
                        <h2 id="{{ $slug }}-h" class="{{ $h2 }}">{{ $k['name'] }}</h2>
                        <a href="{{ $k['url'] }}" class="{{ $allLink }}">{{ $k['all'] }} →</a>
                    </div>
                    {{-- phones: one readable list; wider screens: cards --}}
                    <ul class="divide-y divide-rule border-b border-rule sm:hidden">
                        @foreach ($k['pieces'] as $p)
                            <li>@include('partials.english-piece', ['p' => $p, 'as' => 'row', 'showKind' => false])</li>
                        @endforeach
                    </ul>
                    <ul class="mt-6 hidden gap-x-6 gap-y-8 sm:grid sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($k['pieces'] as $p)
                            <li>@include('partials.english-piece', ['p' => $p, 'as' => 'card', 'showKind' => false])</li>
                        @endforeach
                    </ul>
                </section>
            @endforeach

            @if ($any && $allUrl)
                <p class="mt-10"><a href="{{ $allUrl }}" class="inline-flex min-h-12 items-center rounded-full border-2 border-navy bg-white px-6 font-bold shadow-[3px_3px_0_#13212C] hover:bg-peach-light" data-en-all>All English writing →</a></p>
            @endif

            @if ($lead)<x-ad-slot spot="english" :height="250" lang="en" />@endif

            @if ($more)
                <section class="pt-12" aria-labelledby="en-also-h" data-en-block="also">
                    <h2 id="en-also-h" class="{{ $h2 }}">Also in English</h2>
                    <ul class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($more as $m)
                            <li><a href="{{ $m['href'] }}" class="flex h-full min-h-11 flex-col rounded-2xl border-2 border-navy bg-white p-4 hover:bg-sky-tint">
                                <b class="font-display text-xl leading-snug">{{ $m['label'] }} →</b>
                                @if ($m['about'])<span class="mt-1 font-serif text-base leading-snug text-ink2">{{ $m['about'] }}</span>@endif
                            </a></li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section class="relative mt-12 overflow-hidden rounded-3xl bg-navy p-6 text-white sm:p-8" aria-labelledby="en-write-h" data-en-block="write">
                <h2 id="en-write-h" class="font-display text-3xl font-extrabold leading-tight">Write for Hatpakha</h2>
                <p class="mt-2 max-w-[56ch] font-serif text-lg leading-relaxed">Hatpakha reads poems, stories and essays written in English too. Sending your writing is free.</p>
                <a href="{{ $U('/submit') }}" class="mt-5 inline-flex h-12 items-center rounded-full bg-red px-6 font-bold text-white shadow-[3px_3px_0_#EFC08D]">Send your writing</a>
            </section>

            <p class="mt-8"><a href="{{ $U('/') }}" lang="bn" class="inline-flex min-h-11 items-center font-bold text-sky-night underline underline-offset-4">বাংলা পত্রিকা: হাতপাখার প্রথম পাতা →</a></p>
        </div>
    </div>
</x-layouts.app>
