{{-- D376/D433 বাংলা টুলস: the most used tools first on the desk, then every tool by the job it does, each with a small drawing
     of what it makes; a filter box; every letter the letters tool writes (each has its own page); the English printables.
     The ItemList data comes from the controller. --}}
@php
    $T = \App\Support\Tools::class;
    $L = \App\Support\Dorkhasto::class;
    $popular = ['bijoy-converter' => 'বিজয় ⇄ ইউনিকোড, Word ফাইলও', 'bangla-typing' => 'ইংরেজি অক্ষরে লিখুন', 'bangla-application-letter' => 'ছুটির দরখাস্ত থেকে চাকরির আবেদন', 'gpa-calculator' => 'এসএসসি, এইচএসসি, সিজিপিএ'];
    // every tool in one group, by the job it does (a tool added to Tools::LIST later shows under "আরও")
    $groups = [
        'লেখা ও টাইপিং' => ['bangla-typing', 'bijoy-converter', 'unicode-to-bijoy', 'bangla-text-fixer', 'bangla-word-counter', 'bangla-typing-test'],
        'চিঠি, কার্ড ও ছাপার পাতা' => ['bangla-application-letter', 'bangla-invitation-card', 'bangla-text-on-photo', 'bangla-handwriting-sheet', 'bangla-calendar-pdf'],
        'হিসাব, তারিখ ও ফর্ম' => ['gpa-calculator', 'bangla-date-converter', 'bangla-age-calculator', 'bangla-number-to-words', 'land-measurement-converter', 'photo-signature-resizer'],
    ];
    $rest = array_diff(array_keys($T::LIST), array_merge(...array_values($groups)));
    if ($rest) {
        $groups['আরও'] = array_values($rest);
    }
    $ids = ['লেখা ও টাইপিং' => 'lekha', 'চিঠি, কার্ড ও ছাপার পাতা' => 'chhapa', 'হিসাব, তারিখ ও ফর্ম' => 'hisab', 'আরও' => 'aro'];
    $purposes = collect($L::PURPOSES)->groupBy('group', true);
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    <article class="tl-page" data-tl-hub>
        @include('tools.partials.bar', ['here' => null])
        <x-tool.head crumb-label="ব্রেডক্রাম্ব" :crumbs="[['হাতপাখা', \App\Support\Url::to('/')], ['বাংলা টুলস', $T::url()]]" h1="বাংলা টুলস"
            lead="বাংলায় লেখার রোজকার কাজের জন্য: বিনামূল্যে, কিছু ইনস্টল করতে হয় না, আর আপনার লেখা আমাদের কাছে আসে না।" lead-en="Free Bengali writing tools."
            :facts="[[\App\Support\Bn::num((string) count($T::LIST)).'টি', 'বিনামূল্যে টুল'], [\App\Support\Bn::num((string) count($L::PURPOSES)).'টি', 'দরখাস্ত ও চিঠি'], ['সাইন-আপ নেই', 'লেখা আপনার কাছেই']]">
            <div class="tl-search">
                <label for="hub-find" class="tl-sr">টুল খুঁজুন</label>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                <input id="hub-find" type="search" class="tl-input" placeholder="খুঁজুন: বিজয়, জিপিএ, দরখাস্ত, bijoy…" autocomplete="off" data-tl-filter aria-describedby="hub-find-n">
            </div>
            <p id="hub-find-n" class="tl-hint" role="status" data-tl-filter-note></p>
            <nav aria-label="টুলের ভাগ"><ul class="tl-jump">@foreach ($groups as $g => $s)<li><a href="#{{ $ids[$g] }}">{{ $g }}</a></li>@endforeach<li><a href="#dorkhasto">সব দরখাস্ত ও চিঠি</a></li><li><a href="#english" lang="en">English printables</a></li></ul></nav>
        </x-tool.head>

        {{-- UX review: the navy mat is kept for a tool's product preview; the most used ones are paper cards on the page --}}
        <section class="tl-popular" aria-labelledby="popular-h" data-tl-group>
            <h2 id="popular-h" class="tl-group-h">সবচেয়ে বেশি খোঁজা</h2>
            <ul class="tl-shelf">
                @foreach ($popular as $s => $line)
                    @php($t = $T::LIST[$s])
                    <li data-tl-item data-words="{{ mb_strtolower($t['name'].' '.$t['short'].' '.$t['what'].' '.$t['en']) }}"><a href="{{ $T::url($s) }}"><x-tool.picture :slug="$s" /><b>{{ $t['short'] }}</b><span>{{ $line }}</span></a></li>
                @endforeach
            </ul>
        </section>

        @foreach ($groups as $g => $slugs)
            <section class="tl-group" id="{{ $ids[$g] }}" aria-labelledby="{{ $ids[$g] }}-h" data-tl-group>
                <h2 class="tl-group-h" id="{{ $ids[$g] }}-h">{{ $g }}</h2>
                <ul class="tl-tiles">
                    @foreach ($slugs as $s)
                        @php($t = $T::LIST[$s])
                        <li data-tl-item data-words="{{ mb_strtolower($t['name'].' '.$t['short'].' '.$t['what'].' '.$t['en'].' '.$g) }}"><a href="{{ $T::url($s) }}" class="tl-tile"><x-tool.picture :slug="$s" />
                            <span><b>{{ $t['name'] }}</b><span>{{ $t['what'] }}</span><span class="tl-tile-sub" lang="en">{{ $t['en'] }}</span></span></a></li>
                    @endforeach
                    @if ($ids[$g] === 'chhapa')
                        {{-- UX review 2026-12-22: the alphabet tracing sheet is a TracingSheets page, not in Tools::LIST; listed here so the Bengali side finds it --}}
                        <li data-tl-item data-words="বাংলা বর্ণমালা লেখার পাতা স্বরবর্ণ ব্যঞ্জনবর্ণ সংখ্যা অক্ষর হাতের লেখা bengali alphabet tracing worksheet bornomala {{ $g }}"><a href="{{ \App\Support\TracingSheets::url(\App\Support\TracingSheets::BENGALI_BN) }}" class="tl-tile"><x-tool.picture kind="handwriting" />
                            <span><b>বাংলা বর্ণমালা লেখার পাতা</b><span>স্বরবর্ণ, ব্যঞ্জনবর্ণ, সংখ্যা: ফুটকি ধরে লেখা</span><span class="tl-tile-sub" lang="en">Bengali alphabet tracing worksheet</span></span></a></li>
                    @endif
                </ul>
            </section>
            @if ($loop->index === 1)<x-tool.ad spot="tool" />@endif
        @endforeach
        <p class="tl-hint mt-6" data-tl-filter-empty hidden>এই কথায় কোনো টুল মিলল না। “বিজয়”, “তারিখ” বা “দরখাস্ত” লিখে দেখুন, বা বাক্সটা খালি করুন।</p>

        {{-- D433: every letter the letters tool writes has its own page; listed here so it is found in one tap --}}
        <section class="tl-group" id="dorkhasto" aria-labelledby="dorkhasto-h" data-tl-group>
            <h2 class="tl-group-h" id="dorkhasto-h">দরখাস্ত ও চিঠি: কোনটা লিখবেন <small>নমুনাসহ, বাংলাদেশ ও পশ্চিমবঙ্গের নিয়মে</small></h2>
            <div class="grid gap-x-8 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($L::GROUPS as $key => $gname)
                    @if ($purposes->has($key))
                        <div class="border-t border-rule pt-3">
                            <h3 class="font-display text-base font-bold text-ink2">{{ $gname }}</h3>
                            <ul class="mt-1">
                                @foreach ($purposes[$key] as $ps => $p)
                                    <li data-tl-item data-words="{{ mb_strtolower($p['name'].' দরখাস্ত চিঠি আবেদন application letter') }}"><a href="{{ $L::url($ps) }}" class="tl-next">{{ $p['name'] }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endforeach
            </div>
        </section>

        {{-- D432/D433: the English tools are a hub of their own; readers here look for them too --}}
        <section class="tl-group" id="english" lang="en" aria-labelledby="en-h">
            <h2 class="tl-group-h" id="en-h">Free printables in English <small>Bingo, raffle tickets, seating charts, calendars</small></h2>
            <ul class="tl-tiles">
                @foreach (['bingo-card-generator', 'raffle-ticket-generator', 'seating-chart-maker'] as $s)
                    <li><a href="{{ \App\Support\Printables::link($s) }}" class="tl-tile"><x-tool.picture :slug="$s" /><span><b>{{ \App\Support\Printables::LIST[$s]['name'] }}</b><span>{{ \App\Support\Printables::LIST[$s]['what'] }}</span></span></a></li>
                @endforeach
                <li><a href="{{ \App\Support\KidsHub::url() }}" class="tl-tile"><x-tool.picture kind="tracing" /><span><b lang="bn">ছোটদের ছাপার পাতা (ইংরেজিতে)</b><span>Coloring, tracing, worksheets</span></span></a></li>
            </ul>
            <a href="{{ \App\Support\Printables::url() }}" class="tl-all">All free printables in English →</a>
        </section>

        <a href="{{ \App\Support\Url::to('/submit') }}" class="tl-invite mt-12">
            <span><b>কবিতা বা গল্প লেখেন?</b>হাতপাখায় পাঠান। ছাপা হলে শংসাপত্র আর আপনার নিজের লেখকের পাতা।</span>
            <span class="tl-invite-go">লেখা পাঠান →</span></a>
    </article>
</x-layouts.app>
