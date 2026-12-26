{{-- D441: আজকের হাতপাখা, /aaj/. Today's date, piece, episodes, games and a piece from this week in an earlier year,
     each drawn from what the site already has (App\Support\Morning). A part with nothing today is left out. --}}
@php
    use App\Support\Bn;
    use App\Support\Url;
    use App\Http\Controllers\BanglaCalendarController as Cal;
    $h2 = 'font-display text-2xl font-extrabold';
    $card = 'rounded-2xl border-2 border-navy bg-white p-4 md:p-5';
    $more = 'inline-flex min-h-11 items-center font-bold text-sky-night hover:text-red';
    $shareText = 'আজকের হাতপাখা: আজকের লেখা, ধারাবাহিক, বাংলা তারিখ আর খেলা — '.\App\Support\Morning::url();
@endphp
<x-layouts.app :seo="$seo">
    <div class="mx-auto max-w-[760px] px-5 pb-12 pt-6" data-morning>
        <header class="border-b-2 border-navy pb-4">
            <p class="font-bold text-red">{{ $weekday }}, {{ Cal::short($day) }} {{ Bn::num((string) $day->year) }}</p>
            <h1 class="mt-1 font-display text-4xl font-extrabold leading-tight md:text-5xl">আজকের হাতপাখা</h1>
            @if ($line)
                <p class="mt-2 font-serif text-lg leading-relaxed"><a href="{{ \App\Support\BanglaDate::url() }}" class="font-bold underline decoration-red underline-offset-4">{{ $line[0] }}</a> @if (! empty($line[1]))<span class="text-ink2">{{ $line[1] }}</span>@endif</p>
            @endif
            @if ($tithi)<p class="mt-1" data-morning="tithi"><b>তিথি:</b> {{ $tithi->text() }} <span class="text-ink2">(ভারতের সময়)</span></p>@endif
            @if ($festival)<p class="mt-1 text-ink2">সামনে: <a href="{{ $festival[2] }}" class="font-bold text-ink underline underline-offset-4">{{ $festival[0] }}</a>, {{ Cal::short($festival[1]) }}</p>@endif
        </header>

        @include('partials.since-last')

        @if ($piece)
            <section aria-labelledby="aaj-lekha" class="mt-6" data-morning="piece">
                <h2 id="aaj-lekha" class="{{ $h2 }}">আজকের লেখা</h2>
                <div class="mt-2 {{ $card }} !p-2"><x-post-row :post="$piece" /></div>
            </section>
        @endif

        @if ($episodes->isNotEmpty())
            <section aria-labelledby="aaj-porbo" class="mt-8" data-morning="episodes">
                <div class="flex items-baseline justify-between gap-3">
                    <h2 id="aaj-porbo" class="{{ $h2 }}">আজকের পর্ব</h2>
                    <a href="{{ Url::to('/dharabahik') }}" class="{{ $more }}" aria-label="সব ধারাবাহিক">সব ধারাবাহিক →</a>
                </div>
                <ul class="mt-2 divide-y divide-rule {{ $card }} !py-1">
                    @foreach ($episodes as $ep)
                        <li><a href="{{ $ep->url() }}" class="flex min-h-14 items-center justify-between gap-3 py-2 hover:text-red">
                            <span class="min-w-0"><span class="block font-bold">{{ $ep->serial->title }}</span><span class="block truncate text-ink2">{{ $ep->episodeLabel() }}</span></span>
                            <span aria-hidden="true" class="font-bold text-red">পড়ুন →</span>
                        </a></li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($fresh->isNotEmpty())
            <section aria-labelledby="aaj-notun" class="mt-8" data-morning="fresh">
                <h2 id="aaj-notun" class="{{ $h2 }}">নতুন লেখা</h2>
                <div class="mt-2 divide-y divide-rule {{ $card }} !p-2">
                    @foreach ($fresh as $p)<x-post-row :post="$p" :line="false" />@endforeach
                </div>
            </section>
        @endif

        <section aria-labelledby="aaj-khela" class="mt-8" data-morning="games">
            <h2 id="aaj-khela" class="{{ $h2 }}">আজকের খেলা</h2>
            <a href="{{ Url::to('/khela/aaj') }}" class="mt-2 flex min-h-16 items-center justify-between gap-3 rounded-2xl border-2 border-navy bg-sky-tint p-4 hover:bg-peach-light">
                <span><span class="block text-lg font-bold">{{ $games ? implode(' · ', $games) : 'রোজকার বাংলা খেলা' }}</span><span class="block text-ink2">রোজ নতুন, দু-তিন মিনিটের</span></span>
                <span aria-hidden="true" class="font-bold text-red">খেলুন →</span>
            </a>
        </section>

        @if ($onThisDay)
            <section aria-labelledby="aaj-eidine" class="mt-8" data-morning="on-this-day">
                <h2 id="aaj-eidine" class="{{ $h2 }}">এই দিনে, {{ Bn::num((string) $onThisDay->published_at->year) }} সালে</h2>
                <div class="mt-2 {{ $card }} !p-2"><x-post-row :post="$onThisDay" /></div>
            </section>
        @endif

        <section aria-labelledby="aaj-bari" class="mt-8" data-morning="family">
            <h2 id="aaj-bari" class="{{ $h2 }}">বাড়ির সবার জন্য</h2>
            <div class="mt-2 grid gap-3 sm:grid-cols-2">
                <a href="{{ \App\Support\FamilyPack::url() }}" class="flex min-h-16 items-center justify-between gap-3 {{ $card }} hover:bg-peach-light"><span><span class="block font-bold">পরিবারের হাতপাখা</span><span class="block text-ink2">ছোটদের পাঠ, সবার পড়া</span></span><span aria-hidden="true" class="font-bold text-red">→</span></a>
                <a href="{{ Url::to('/janun') }}" class="flex min-h-16 items-center justify-between gap-3 {{ $card }} hover:bg-peach-light"><span><span class="block font-bold">জেনে রাখুন</span><span class="block text-ink2">ক্যালেন্ডার, পুজোর সময়, ভাষা</span></span><span aria-hidden="true" class="font-bold text-red">→</span></a>
            </div>
        </section>

        <section aria-labelledby="aaj-roj" class="mt-8 rounded-2xl border-2 border-navy bg-peach-light p-4 md:p-5" data-morning="daily">
            <h2 id="aaj-roj" class="font-display text-xl font-extrabold">রোজ সকালে এই পাতা</h2>
            <p class="mt-1 text-ink2">এই পাতাটি রোজ নতুন হয়। ফোনে খবর চালু রাখুন, বা বাড়ির কাউকে পাঠিয়ে দিন।</p>
            <div class="mt-3 flex flex-wrap gap-2">
                <x-push-button topic="daily" off="🔔 রোজ ফোনে জানান" on="✓ রোজ ফোনে জানাব" />
                <a href="{{ \App\Support\ShareTags::whatsapp($shareText, 'piece') }}" rel="noopener" target="_blank" class="inline-flex h-12 items-center justify-center rounded-full border-2 border-red bg-white px-5 font-bold text-red">হোয়াটসঅ্যাপে পাঠান</a>
            </div>
        </section>
    </div>
</x-layouts.app>
