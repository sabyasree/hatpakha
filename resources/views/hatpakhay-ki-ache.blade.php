{{-- হাতপাখায় কী কী আছে (owner, 2026-11-29): one page with everything Hatpakha offers, for writers, readers and
     families. Every card is a feature that is live today, with a link to where it is; the numbers come from the
     database. No promise of anything that is not built (D42: nothing is claimed for the future). --}}
@php
    use App\Support\Bn;
    use App\Support\Url;
    $icon = fn (string $d) => '<svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$d.'</svg>';
    $I = [
        'pen' => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M13.5 6.5l4 4"/>',
        'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'bell' => '<path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4z"/><path d="M10 20a2 2 0 0 0 4 0"/>',
        'award' => '<circle cx="12" cy="9" r="6"/><path d="M8.5 14L7 22l5-3 5 3-1.5-8"/>',
        'person' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4.5-6 8-6s7 2 8 6"/>',
        'heart' => '<path d="M12 20s-7-4.5-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.5-7 10-7 10z"/>',
        'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'mic' => '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/>',
        'stack' => '<path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5"/>',
        'issue' => '<rect x="5" y="3" width="14" height="18" rx="1.5"/><path d="M8 7h8M8 11h8M8 15h5"/>',
        'chat' => '<path d="M4 5h16v11H8l-4 4z"/><path d="M8 9h8M8 12h5"/>',
        'archive' => '<rect x="3" y="4" width="18" height="5" rx="1"/><path d="M5 9v10h14V9M10 13h4"/>',
        'book' => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 19V5"/>',
        'tag' => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.5"/>',
        'save' => '<path d="M6 3h12v18l-6-4-6 4z"/>',
        'phone' => '<rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'game' => '<rect x="3" y="7" width="18" height="11" rx="4"/><path d="M8 11v4M6 13h4M15 12h.01M18 14h.01"/>',
        'star' => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
        'abc' => '<path d="M4 18l4-12 4 12M5.5 14h5M14 6v12h3.5a3 3 0 0 0 0-6H14h3a3 3 0 0 0 0-6z"/>',
        'child' => '<circle cx="12" cy="6" r="3"/><path d="M12 9v7M8 12h8M9 21l3-5 3 5"/>',
        'bulb' => '<path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.5 10.9c.5.4.5 1 .5 1.6V16h6v-.5c0-.6 0-1.2.5-1.6A6 6 0 0 0 12 3z"/>',
    ];
    $groups = [
        'writer' => ['লেখকদের জন্য', 'আপনার লেখা যত্নে পড়া হয়, প্রকাশ হলে পাঠকের কাছে পৌঁছয়, আর তার হিসাবও পান।', 'bg-red text-white', [
            ['pen', 'বিনামূল্যে লেখা পাঠান', 'কবিতা, গল্প, প্রবন্ধ, ভ্রমণকথা, অনুবাদ বা ধারাবাহিক। ফর্মে লিখুন বা Word ফাইল তুলুন; লেখা নিজে থেকে সেভ হয়।', '/golpo-kobita-likhun'],
            ['eye', 'সম্পাদক পড়েন, উত্তর দেন', 'প্রতিটি লেখা একজন সম্পাদক পড়েন, '.\App\Support\Review::REPLY_TEXT.' ই-মেলে জানান। লেখা কোথায় আছে, অ্যাকাউন্টে দেখা যায়।', '/submissions'],
            ['bell', 'প্রকাশের দিনই খবর', 'লেখা প্রকাশ হলে ই-মেল আর ফোনে খবর, সঙ্গে বন্ধুদের হোয়াটসঅ্যাপে পাঠানোর তৈরি বার্তা।', null],
            ['award', 'প্রকাশনা শংসাপত্র', 'প্রকাশিত লেখার শংসাপত্র, QR কোডসহ। যে কেউ অনলাইনে যাচাই করতে পারেন; ছবি বা PDF করে রাখা যায়।', null],
            ['person', 'নিজের লেখক-পাতা', 'আপনার সব লেখা এক পাতায়, ছবি আর নিজের কথা সহ; সঙ্গে এক পাতার লেখক-পরিচিতি, যা কাউকে দেখানো যায়।', '/lekhok'],
            ['heart', 'পাঠক আপনাকে অনুসরণ করেন', 'পাঠকেরা আপনাকে অনুসরণ করলে আপনার নতুন লেখার খবর ই-মেলে আর ফোনে তাঁদের কাছে পৌঁছয়।', null],
            ['chart', 'আমার পাঠক', 'প্রতিটি লেখা কতবার পড়া হচ্ছে, কতজন ভালো বলছেন, কতজন আপনাকে অনুসরণ করছেন; সঙ্গে শেয়ার কার্ড। মন্তব্য এলে ই-মেলে জানানো হয়।', null],
            ['mic', 'নিজের কণ্ঠে পাঠ', 'প্রকাশিত লেখার সঙ্গে নিজের পড়া অডিও জুড়ে দিন; পাঠকেরা “লেখকের কণ্ঠে” শুনবেন।', null],
            ['stack', 'ধারাবাহিক লিখুন', 'উপন্যাস বা বড় গল্প পর্ব ধরে প্রকাশ করুন; পাঠকেরা ধারাবাহিকটি অনুসরণ করে নতুন পর্বের খবর পান।', '/dharabahik'],
            ['star', 'সংখ্যা, সম্মান, প্রতিযোগিতা', 'বাছাই লেখা মাসের সংখ্যায়; মাসের লেখক ও অন্য সম্মান; প্রতিযোগিতা আর সামনের সংখ্যার ডাক।', '/lekhar-dak'],
            ['chat', 'পাঠকের কলম', 'প্রতি সপ্তাহে একটা বিষয়ে ছোট লেখা। বাছাই হলে প্রকাশ হয়, আর আপনাকে জানানো হয়।', '/kolom'],
        ]],
        'reader' => ['পাঠকদের জন্য', 'চোদ্দো বছরের বাংলা লেখা, রোজ নতুন কিছু, আর নিজের মতো করে পড়ার সব ব্যবস্থা।', 'bg-navy text-white', [
            ['archive', 'চোদ্দো বছরের লেখা', '২০১২ থেকে গল্প, কবিতা, প্রবন্ধ, ভ্রমণ। সাল ধরে, লেখক ধরে, বিভাগ ধরে খুঁজুন।', '/archive'],
            ['issue', 'মাসের সংখ্যা', 'প্রতি মাসের সংখ্যা, বইয়ের মতো পাতা উল্টে পড়া যায়।', '/sonkha'],
            ['stack', 'ধারাবাহিক', 'সপ্তাহে নতুন পর্ব। 🔔 টিপলে নতুন পর্বের খবর ফোনে আসে।', '/dharabahik'],
            ['tag', 'বিষয় ধরে পড়ুন', 'ভূতের গল্প, প্রেমের কবিতা, পাহাড়ের ভ্রমণ… আর বিষয় ধরে বাছাই করা সংকলন।', '/bishoy'],
            ['save', 'নিজের লাইব্রেরি', 'পরে পড়ার জন্য রাখুন, ভালো লাগা লেখা, যেখানে থেমেছিলেন সেখান থেকে পড়া, টানা পড়ার হিসাব।', null],
            ['heart', 'প্রিয় লেখককে অনুসরণ', 'প্রিয় লেখক বা ধারাবাহিক অনুসরণ করুন; নতুন লেখা এলেই খবর।', '/lekhok'],
            ['chat', 'মন্তব্য ও উত্তর', 'লেখা নিয়ে মন্তব্য করুন; লেখক বা কেউ উত্তর দিলে ই-মেলে খবর। অ্যাকাউন্ট ছাড়াও লেখাটা কেমন লাগল জানানো যায়।', null],
            ['star', 'পাঠকের পছন্দ', 'পাঠকেরা যে লেখাগুলো সবচেয়ে বেশি মনে রেখেছেন, প্রতি মাসে।', '/pathoker-pochhondo'],
            ['phone', 'ফোনে অ্যাপ', 'হাতপাখাকে ফোনের অ্যাপের মতো রাখুন; চাইলে সন্ধ্যায় সেদিনের নতুন লেখার খবর।', '/app'],
            ['mail', 'সাপ্তাহিক চিঠি', 'সপ্তাহের বাছাই লেখা, এক চিঠিতে, ই-মেলে।', null],
        ]],
        'family' => ['পরিবার ও ছোটদের জন্য', 'দেশে হোক বা বিদেশে, ছোটদের বাংলা পড়া শেখা আর রোজকার কাজের তথ্য।', 'bg-sky text-navy', [
            ['abc', 'বাংলা শিখি', 'অক্ষর থেকে প্রথম গল্প পর্যন্ত ৭২টি পাঠ, ফোনে খেলার মতো। ছাপার ওয়ার্কশিট আর বাবা-মায়ের জন্য গাইড।', '/janun/learn-bengali'],
            ['child', 'ছোটদের হাতপাখা', 'বয়স ধরে ছোটদের গল্প-কবিতা, কঠিন শব্দের মানে সহ।', '/category/'.\App\Models\Section::KIDS],
            ['bulb', 'জেনে রাখুন', 'প্রবাদ ও বাগধারা, পুজোর তিথি ও সময়, বাংলা ক্যালেন্ডার, ছুটির তালিকা, শুভেচ্ছা বার্তা, নামের মানে।', '/janun'],
        ]],
    ];
    $games = ['শব্দ-খেলা', 'ধাঁধা', 'শব্দজব্দ', 'অক্ষরজাল', 'প্রবাদ পূরণ', 'বানান-যাচাই', 'এক শব্দে প্রকাশ', 'পত্রিকা-কুইজ'];
    $chip = 'inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-4 font-bold hover:bg-peach-light';
@endphp
<x-layouts.app :seo="$seo">
    <section class="mx-auto max-w-[1100px] px-5 pb-16 pt-8">
        <nav aria-label="অবস্থান" class="text-sm text-ink2"><a href="{{ Url::to('/') }}" class="inline-flex min-h-11 items-center hover:text-red">← প্রথম পাতা</a></nav>
        <div class="font-hand text-2xl text-red">২০১২ থেকে, ISSN 2321-3035</div>
        <h1 class="font-display text-5xl font-extrabold leading-tight" style="font-stretch: 80%">হাতপাখায় কী কী আছে</h1>
        <p class="mt-3 max-w-[720px] font-serif text-lg leading-relaxed">হাতপাখা একটি বাংলা অনলাইন সাহিত্য পত্রিকা। লেখকের জন্য বিনামূল্যে প্রকাশ আর পাঠক, পাঠকের জন্য গল্প-কবিতা আর রোজের খেলা, পরিবারের জন্য ছোটদের বাংলা শেখা। কোনোটাতেই খরচ নেই।</p>

        <ul class="mt-6 grid grid-cols-3 gap-3" data-facts>
            {{-- a count that is not there yet is not shown (never "০ জন লেখক") --}}
            @if ($pieces)<li class="rounded-2xl border-2 border-navy bg-peach-light p-3 text-center"><span class="block font-display text-3xl font-extrabold sm:text-4xl">{{ Bn::num(number_format($pieces)) }}</span><span class="text-sm font-bold sm:text-base">প্রকাশিত লেখা</span></li>@endif
            @if ($writers)<li class="rounded-2xl border-2 border-navy bg-sky-tint p-3 text-center"><span class="block font-display text-3xl font-extrabold sm:text-4xl">{{ Bn::num(number_format($writers)) }}</span><span class="text-sm font-bold sm:text-base">জন লেখক</span></li>@endif
            <li class="rounded-2xl border-2 border-navy bg-white p-3 text-center"><span class="block font-display text-3xl font-extrabold sm:text-4xl">{{ Bn::num((string) count($games)) }}</span><span class="text-sm font-bold sm:text-base">রকম রোজের খেলা</span></li>
        </ul>

        <nav aria-label="কার জন্য" class="mt-6 flex flex-wrap gap-2" data-jump>
            <a href="#writer" class="{{ $chip }}">✍️ লেখকদের জন্য</a>
            <a href="#reader" class="{{ $chip }}">📖 পাঠকদের জন্য</a>
            <a href="#khela" class="{{ $chip }}">🎯 খেলা</a>
            <a href="#family" class="{{ $chip }}">👨‍👩‍👧 পরিবার ও ছোটরা</a>
        </nav>

        @foreach (['writer', 'reader'] as $key)
            @php [$head, $intro, $band, $cards] = $groups[$key]; @endphp
            <section id="{{ $key }}" class="mt-12 scroll-mt-24" aria-labelledby="{{ $key }}-h">
                <div class="rounded-2xl {{ $band }} px-5 py-4">
                    <h2 id="{{ $key }}-h" class="font-display text-3xl font-extrabold">{{ $head }}</h2>
                    <p class="mt-1 text-lg">{{ $intro }}</p>
                </div>
                <ul class="mt-4 grid gap-3 md:grid-cols-2">
                    @foreach ($cards as [$ic, $title, $text, $link])
                        <li class="flex gap-4 rounded-2xl border-2 border-navy bg-white p-4" data-feature>
                            <span class="flex h-12 w-12 flex-none items-center justify-center rounded-full {{ $key === 'writer' ? 'bg-peach-light text-red' : 'bg-sky-tint text-navy' }}">{!! $icon($I[$ic]) !!}</span>
                            <div>
                                <h3 class="font-display text-xl font-extrabold leading-snug">{{ $title }}</h3>
                                <p class="mt-1 leading-relaxed text-ink2">{{ $text }}</p>
                                @if ($link)<a href="{{ Url::to($link) }}" class="mt-1 inline-flex min-h-11 items-center font-bold text-red hover:underline">দেখুন →</a>@endif
                            </div>
                        </li>
                    @endforeach
                </ul>
                @if ($key === 'writer')
                    <div class="mt-4 flex flex-col gap-3 sm:flex-row">
                        <a href="{{ Url::to('/submit') }}" class="flex h-14 items-center justify-center rounded-full bg-red px-8 text-lg font-bold text-white shadow-[3px_3px_0_#13212C]">লেখা পাঠান</a>
                        <a href="{{ Url::to('/golpo-kobita-likhun') }}" class="flex h-14 items-center justify-center rounded-full border-2 border-navy bg-white px-8 text-lg font-bold">কীভাবে পাঠাবেন</a>
                    </div>
                @endif
            </section>
        @endforeach

        <section id="khela" class="mt-12 scroll-mt-24 rounded-2xl border-2 border-navy bg-peach-light p-5" aria-labelledby="khela-h">
            <div class="flex items-center gap-3">
                <span class="flex h-12 w-12 flex-none items-center justify-center rounded-full bg-red text-white">{!! $icon($I['game']) !!}</span>
                <h2 id="khela-h" class="font-display text-3xl font-extrabold">রোজের বাংলা খেলা</h2>
            </div>
            <p class="mt-2 text-lg">একটা নয়, {{ Bn::num((string) count($games)) }} রকম খেলা, রোজ রাত বারোটায় নতুন। বন্ধুদের লড়াইয়ে ডাকুন, পরিবার বা পাড়ার দল বেঁধে খেলুন, সপ্তাহের সেরা আর মাসের সেরা হোন।</p>
            <p class="mt-3 flex flex-wrap gap-2">
                @foreach ($games as $g)<span class="rounded-full border-2 border-navy bg-white px-3 py-1 font-bold">{{ $g }}</span>@endforeach
            </p>
            <a href="{{ Url::to('/khela/aaj') }}" class="mt-4 inline-flex h-14 items-center justify-center rounded-full bg-red px-8 text-lg font-bold text-white shadow-[3px_3px_0_#13212C]">আজকের খেলা খেলুন</a>
        </section>

        @php [$head, $intro, $band, $cards] = $groups['family']; @endphp
        <section id="family" class="mt-12 scroll-mt-24" aria-labelledby="family-h">
            <div class="rounded-2xl {{ $band }} px-5 py-4">
                <h2 id="family-h" class="font-display text-3xl font-extrabold">{{ $head }}</h2>
                <p class="mt-1 text-lg">{{ $intro }}</p>
            </div>
            <ul class="mt-4 grid gap-3 md:grid-cols-3">
                @foreach ($cards as [$ic, $title, $text, $link])
                    <li class="flex gap-4 rounded-2xl border-2 border-navy bg-white p-4 md:flex-col" data-feature>
                        <span class="flex h-12 w-12 flex-none items-center justify-center rounded-full bg-sky-tint text-navy">{!! $icon($I[$ic]) !!}</span>
                        <div>
                            <h3 class="font-display text-xl font-extrabold leading-snug">{{ $title }}</h3>
                            <p class="mt-1 leading-relaxed text-ink2">{{ $text }}</p>
                            <a href="{{ Url::to($link) }}" class="mt-1 inline-flex min-h-11 items-center font-bold text-red hover:underline">দেখুন →</a>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>

        <div class="mt-12 rounded-2xl border-2 border-navy bg-sky-tint p-5 text-center">
            <p class="font-display text-2xl font-extrabold">সবই বিনামূল্যে। শুরু করুন আজই।</p>
            <div class="mt-4 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ Url::to('/submit') }}" class="flex h-14 items-center justify-center rounded-full bg-red px-8 text-lg font-bold text-white shadow-[3px_3px_0_#13212C]">লেখা পাঠান</a>
                <a href="{{ Url::to('/') }}" class="flex h-14 items-center justify-center rounded-full border-2 border-navy bg-white px-8 text-lg font-bold">পড়া শুরু করুন</a>
                <a href="{{ Url::to('/khela/aaj') }}" class="flex h-14 items-center justify-center rounded-full border-2 border-navy bg-white px-8 text-lg font-bold">খেলুন</a>
            </div>
        </div>
    </section>
</x-layouts.app>
