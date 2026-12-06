{{-- D301: one "জেনে রাখুন" page: list (প্রবাদ, শব্দ…), guide (পুজো, বানানের নিয়ম) or study (ভাবসম্প্রসারণ, রচনা).
     The look of a reference page, not a literary piece. Ads only between groups and sections, never inside a mantra,
     a step list or an answer (UX review, 2026-11-25). --}}
@php
    $U = fn ($p) => \App\Support\Url::to($p);
    $crumbs = [['হাতপাখা', $U('/')], ['জেনে রাখুন', $U('/janun')], [$p->sectionName(), $U('/janun/'.$p->section)], [$p->title, '']];
    $trust = ($p->kind === 'list' ? \App\Support\Bn::num((string) count((array) ($b['entries'] ?? []))).'টি · ' : '').'শেষ যাচাই: '.\App\Support\Bn::date($p->modifiedAt());
    $sections = collect((array) ($b['sections'] ?? []))->filter(fn ($s) => ! empty($s['paragraphs']) || ! empty($s['steps']) || ! empty($s['mantras']) || (($preview ?? false) && ! empty($s['unchecked'])))->values();
@endphp
<x-layouts.app :seo="$seo">
    <article class="mx-auto max-w-[760px] px-5 py-8">
        @include('janun.partials.head', ['crumbs' => $crumbs, 'kicker' => 'জেনে রাখুন · '.$p->sectionName(), 'title' => $p->title, 'trust' => $trust, 'trustBy' => $deskUrl ?? null])

        @if ($p->kind === 'study' && ! empty($b['summary']))
            <div class="mt-5 rounded-2xl border-l-4 border-sky-deep bg-sky-tint p-4 font-serif text-lg leading-relaxed"><b class="font-display">এক নজরে:</b> {{ $b['summary'] }}</div>
        @elseif (! empty($b['intro']))
            <p class="mt-5 font-serif text-lg leading-relaxed">{{ $b['intro'] }}</p>
        @endif

        @if ($p->kind === 'list')
            @php($groups = collect((array) ($b['entries'] ?? []))->groupBy(fn ($e) => mb_substr(trim((string) $e['term']), 0, 1)))
            <div class="sticky top-0 z-10 -mx-5 mt-6 bg-paper px-5 pb-2 pt-2">
            <div data-janun-search hidden>
            <label for="janun-q" class="block font-bold">খুঁজুন</label>
            <input id="janun-q" type="search" data-janun-q autocomplete="off" class="mt-1 block min-h-12 w-full rounded-xl border-2 border-navy bg-white px-4 text-lg" placeholder="যেমন: লোভ">
            <p data-janun-count role="status" aria-live="polite" class="mt-1 min-h-5 text-sm text-ink2"></p>
            </div>
            <nav aria-label="অক্ষর ধরে" class="mt-2 flex flex-nowrap gap-2 overflow-x-auto pb-1">
                @foreach ($groups->keys() as $l)<a href="#l-{{ $loop->index }}" data-janun-letter class="grid h-11 w-11 flex-none place-items-center rounded-xl border-2 border-navy bg-white font-bold hover:bg-peach-light">{{ $l }}</a>@endforeach
            </nav>
            </div>
            @php($seen = 0)
            @foreach ($groups as $letter => $entries)
                <h2 id="l-{{ $loop->index }}" data-janun-group class="mt-8 scroll-mt-48 inline-block border-b-2 border-red font-display text-2xl font-extrabold text-red">{{ $letter }}</h2>
                @foreach ($entries as $e)
                    <div data-janun-item class="border-b border-rule py-3">
                        <h3 class="font-display text-lg font-extrabold">{{ $e['term'] }}</h3>
                        <p class="mt-1 font-serif text-base leading-relaxed"><b>অর্থ:</b> {{ $e['meaning'] }}</p>
                        @if (filled($e['example'] ?? ''))<p class="mt-1 font-serif text-base italic leading-relaxed text-ink2">উদাহরণ: {{ $e['example'] }}</p>@endif
                    </div>
                @endforeach
                @php($before = $seen)
                @php($seen += $entries->count())
                @if (($before < 15 && $seen >= 15) || ($before >= 15 && intdiv($seen - 15, 25) > intdiv($before - 15, 25)))<div data-janun-ad><x-ad-slot spot="reference" :height="250" /></div>@endif
            @endforeach
            <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
                (() => {
                    const q = document.querySelector('[data-janun-q]'), out = document.querySelector('[data-janun-count]');
                    const items = [...document.querySelectorAll('[data-janun-item]')], groups = [...document.querySelectorAll('[data-janun-group]')];
                    const ads = [...document.querySelectorAll('[data-janun-ad]')], letters = [...document.querySelectorAll('[data-janun-letter]')];
                    const bn = (n) => String(n).replace(/\d/g, (d) => '০১২৩৪৫৬৭৮৯'[d]);
                    // য়/ড়/ঢ় come as one character from some keyboards and as two from others: compare in one form (UX review)
                    const norm = (s) => s.normalize('NFC').replace(/[\u200c\u200d]/g, '');
                    items.forEach((el) => { el.dataset.t = norm(el.textContent); });
                    document.querySelector('[data-janun-search]')?.removeAttribute('hidden');   // without JavaScript the box would do nothing
                    q?.addEventListener('input', () => {
                        // typing far down a long list: bring the box and the first answers back into view (UX review)
                        const bar = q.closest('.sticky');
                        if (bar && bar.parentElement.getBoundingClientRect().top < 0) bar.parentElement.scrollIntoView({ block: 'start' });
                        const t = norm(q.value.trim());
                        let n = 0;
                        items.forEach((el) => { const hit = !t || el.dataset.t.includes(t); el.hidden = !hit; n += hit ? 1 : 0; });
                        groups.forEach((g) => { let s = g.nextElementSibling, any = false; while (s && !s.matches('[data-janun-group]')) { if (s.matches('[data-janun-item]') && !s.hidden) any = true; s = s.nextElementSibling; } g.hidden = !any; });
                        groups.forEach((g, i) => { if (letters[i]) letters[i].hidden = g.hidden; });
                        ads.forEach((a) => { a.hidden = !!t; });   // no ad beside a search answer
                        out.textContent = !t ? '' : (n ? bn(n) + 'টি মিলেছে' : 'কিছু মেলেনি। অন্য কোনো শব্দে খুঁজে দেখুন।');
                    });
                })();
            </script>
        @elseif ($p->kind === 'poem')
            {{-- D302: the poem (checked letter for letter on two pages), its Roman reading, our English translation, the hard words --}}
            <figure class="mt-6 rounded-2xl bg-peach-light p-5">
                <figcaption class="text-sm font-bold text-ink2">{{ $b['poet'] ?? '' }}@if (filled($b['book'] ?? '')) · {{ $b['book'] }}@endif</figcaption>
                <p class="mt-2 whitespace-pre-line font-serif text-xl leading-loose">{{ trim((string) $b['text']) }}</p>
                @if (! empty($b['text_checked_on']))
                    <p class="mt-3 text-sm text-ink2">মূল লেখার সঙ্গে মিলিয়ে দেখা হয়েছে:
                        @foreach ((array) $b['text_checked_on'] as $i => $site)@if (! $loop->first), @endif @if (filled($b['text_checked_urls'][$i] ?? null))<a href="{{ $b['text_checked_urls'][$i] }}" rel="nofollow noopener" target="_blank" class="underline">{{ $site }}</a>@else{{ $site }}@endif @endforeach
                    </p>
                @endif
            </figure>
            <section lang="en" class="mt-6 rounded-2xl border-2 border-navy p-5">
                <h2 class="font-display text-xl font-extrabold"><span lang="bn">ইংরেজি অনুবাদ</span> · English translation</h2>
                <p class="mt-2 whitespace-pre-line text-lg leading-relaxed">{{ trim((string) ($b['english'] ?? '')) }}</p>
                <p class="mt-2 text-sm text-ink2"><span lang="bn">অনুবাদ: হাতপাখা ডেস্ক</span> · Translated by Hatpakha</p>
            </section>
            @if (filled($b['roman'] ?? ''))
                <details class="mt-4 rounded-2xl border-2 border-rule p-4">
                    <summary class="flex min-h-11 cursor-pointer items-center font-bold">রোমান হরফে পড়ুন · Read in Roman letters</summary>
                    <p lang="bn-Latn" class="mt-2 whitespace-pre-line text-lg italic leading-relaxed">{{ trim((string) $b['roman']) }}</p>
                </details>
            @endif
            @if (! empty($b['words']))
                <h2 class="mt-8 font-display text-2xl font-extrabold">কঠিন শব্দের মানে</h2>
                <dl class="mt-3 divide-y divide-rule">
                    @foreach ($b['words'] as $w)<div class="py-2"><dt class="font-bold">{{ $w['term'] }}</dt><dd class="font-serif">{{ $w['meaning'] }} <span lang="en" class="text-ink2">· {{ $w['english'] }}</span></dd></div>@endforeach
                </dl>
            @endif
            @if (! empty($b['about']))
                <h2 class="mt-8 font-display text-2xl font-extrabold">কবিতাটি নিয়ে</h2>
                @foreach ($b['about'] as $para)<p class="mt-3 font-serif text-lg leading-relaxed">{{ $para }}</p>@endforeach
                <x-ad-slot spot="article_mid" :height="250" />
            @endif
        @else
            @if ($p->kind === 'guide' && ! empty($b['facts']))
                <dl class="mt-5 grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 rounded-2xl border-l-4 border-sky-deep bg-sky-tint p-4">
                    @foreach ($b['facts'] as $f)<dt class="text-ink2">{{ $f['label'] }}</dt><dd class="font-bold">{{ $f['value'] }}</dd>@endforeach
                </dl>
            @endif
            @if (isset($times) && $times->isNotEmpty())
                @include('janun.partials.times', ['festivals' => $times, 'heading' => 'এবারের তিথি ও সময়', 'links' => false])
                <a href="{{ \App\Support\Url::to('/janun/puja/pujor-somoy') }}" class="mt-2 inline-flex min-h-11 items-center font-bold text-sky-night underline">সব পুজোর তিথি ও সময় →</a>
            @endif
            @if ($printable ?? false)
                <a href="{{ \App\Support\Url::to('/janun/puja/'.$p->slug.'/chhapun') }}" class="mt-4 flex min-h-12 items-center justify-center gap-2 rounded-xl border-2 border-navy px-4 font-bold hover:bg-peach-light">ছাপার পুস্তিকা: {{ \App\Ai\JanunDesk::mantraCount($b) > 0 ? 'মন্ত্র, অর্থ ও নিয়ম' : 'নিয়ম ও সময়' }} (বিনামূল্যে)</a>
            @endif
            @if ($sections->count() > 2)
                <details class="mt-5 rounded-2xl border-2 border-navy p-4" open>
                    <summary class="flex min-h-11 cursor-pointer items-center font-bold">এই লেখায়</summary>
                    <ol class="mt-1 list-decimal pl-6">@foreach ($sections as $s)<li><a href="#s-{{ $loop->index }}" class="block py-2 underline">{{ $s['heading'] }}</a></li>@endforeach</ol>
                </details>
            @endif
            @foreach ($sections as $s)
                <h2 id="s-{{ $loop->index }}" class="mt-8 scroll-mt-24 font-display text-2xl font-extrabold">{{ $s['heading'] }}</h2>
                @foreach ((array) ($s['paragraphs'] ?? []) as $para)<p class="mt-3 font-serif text-lg leading-relaxed">{{ $para }}</p>@endforeach
                @if (! empty($s['steps']))
                    <ol class="mt-4 space-y-3">
                        @foreach ($s['steps'] as $step)<li class="flex gap-3"><span class="grid h-8 w-8 flex-none place-items-center rounded-full bg-red font-bold text-white">{{ \App\Support\Bn::num((string) $loop->iteration) }}</span><span class="font-serif text-lg leading-relaxed">{{ $step }}</span></li>@endforeach
                    </ol>
                @endif
                @foreach ((array) ($s['mantras'] ?? []) as $m)
                    <div class="mt-4 rounded-2xl bg-peach-light p-4">
                        <div class="text-sm font-bold text-ink2">{{ $m['name'] }}</div>
                        <p lang="sa" class="mt-1 whitespace-pre-line font-serif text-xl font-bold leading-relaxed">{{ $m['text'] }}</p>
                        @if (filled($m['roman'] ?? ''))<p lang="sa-Latn" class="mt-1 text-base italic text-ink2">{{ $m['roman'] }}</p>@endif
                        <p class="mt-2 font-serif text-base leading-relaxed"><b>অর্থ:</b> {{ $m['meaning'] }}</p>
                        @if (filled($m['english'] ?? ''))<p lang="en" class="mt-1 text-base leading-relaxed text-ink2">{{ $m['english'] }}</p>@endif
                        @if (! empty($m['checked_on']))
                            <p class="mt-1 text-sm text-ink2">মিলিয়ে দেখা হয়েছে:
                                @foreach ((array) $m['checked_on'] as $i => $site)@if (! $loop->first), @endif @if (filled($m['checked_urls'][$i] ?? null))<a href="{{ $m['checked_urls'][$i] }}" rel="nofollow noopener" target="_blank" class="underline">{{ $site }}</a>@else{{ $site }}@endif @endforeach
                            </p>
                        @endif
                    </div>
                @endforeach
                @if ($preview ?? false)
                    @foreach ((array) ($s['unchecked'] ?? []) as $m)
                        {{-- desk preview only: a mantra that did not pass the two-page check, for the owner to read before deciding --}}
                        <div class="mt-4 rounded-2xl border-2 border-dashed border-red bg-white p-4">
                            <div class="text-sm font-bold text-red">যাচাইয়ে টেকেনি: আপনি প্রকাশ করলে এভাবেই দেখাবে · {{ $m['name'] }}</div>
                            <p lang="sa" class="mt-1 whitespace-pre-line font-serif text-xl font-bold leading-relaxed">{{ $m['text'] }}</p>
                            @if (filled($m['roman'] ?? ''))<p lang="sa-Latn" class="mt-1 text-base italic text-ink2">{{ $m['roman'] }}</p>@endif
                            <p class="mt-2 font-serif text-base leading-relaxed"><b>অর্থ:</b> {{ $m['meaning'] ?? '' }}</p>
                            @if (filled($m['english'] ?? ''))<p lang="en" class="mt-1 text-base leading-relaxed text-ink2">{{ $m['english'] }}</p>@endif
                            @php($why = collect((array) (((array) $p->check)['mantras'] ?? []))->where('name', $m['name'])->last())
                            @if ($why)
                                <p class="mt-2 text-sm text-ink2">যা পাওয়া গেছে: @if (! empty($why['sites'])) সূত্রে হুবহু ({{ implode(', ', (array) $why['sites']) }}) @elseif (! empty($why['seen_on'])) খোলা গেছে {{ implode(', ', (array) $why['seen_on']) }}, কিন্তু অক্ষরে অক্ষরে মেলেনি @else কোনো খোলা যায় এমন সূত্রে মেলেনি @endif @if (filled($why['note'] ?? ''))· {{ $why['note'] }}@endif</p>
                            @endif
                        </div>
                    @endforeach
                @endif
                @if (empty($s['mantras']) && str_contains((string) $s['heading'], 'মন্ত্র'))
                    {{-- 2026-12-01, D392: a mantra is shown only once a well-known page gives it letter for letter; until then the page says so plainly, never an empty promise --}}
                    <p class="mt-4 rounded-2xl border-2 border-dashed border-rule p-4 font-serif text-base leading-relaxed text-ink2">মন্ত্রটি আমরা পরিচিত নির্ভরযোগ্য সূত্রের সঙ্গে অক্ষরে অক্ষরে মিলিয়ে তবেই এখানে দিই। এই মন্ত্রের যাচাই এখনও শেষ হয়নি। ততদিন পরিবারের পুরোহিত যেভাবে পড়ান, সেভাবেই বলুন।</p>
                @endif
                @if (($loop->iteration === 1 || ($loop->iteration === 3 && $loop->remaining > 0)) && empty($s['steps']) && empty($s['mantras']))<x-ad-slot spot="article_mid" :height="250" />@endif
            @endforeach
        @endif

        @if (! empty($b['faq']))
            <h2 class="mt-10 font-display text-2xl font-extrabold">প্রশ্নোত্তর</h2>
            @foreach ($b['faq'] as $f)
                <details class="mt-2 rounded-xl border-2 border-rule p-3"><summary class="flex min-h-11 cursor-pointer items-center font-bold">{{ $f['q'] }}</summary><p class="mt-2 font-serif leading-relaxed">{{ $f['a'] }}</p></details>
            @endforeach
        @endif
        @if (! empty($b['sources']))
            <h2 class="mt-8 text-sm font-bold text-ink2">সূত্র</h2>
            <ul class="mt-1 list-disc pl-5 text-sm text-ink2">@foreach ($b['sources'] as $src)<li>{{ $src }}</li>@endforeach</ul>
        @endif
        <x-ad-slot spot="reference" :height="250" />
        @if ($siblings->isNotEmpty())
            <h2 class="mt-8 font-display text-xl font-extrabold">আরও পড়ুন</h2>
            <ul class="mt-3 grid gap-2">@foreach ($siblings as $sib)<li><a href="{{ $sib->url() }}" class="flex min-h-11 items-center rounded-xl border-2 border-navy px-4 font-bold hover:bg-peach-light">{{ $sib->title }}</a></li>@endforeach</ul>
        @endif
        <a href="{{ $U('/janun/'.$p->section) }}" class="mt-4 inline-flex min-h-11 items-center font-bold text-sky-night underline">{{ $p->sectionName() }}: সব পাতা →</a>
    </article>
</x-layouts.app>
