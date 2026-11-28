{{-- হাতপাখায় কী কী আছে (owner, 2026-11-29: "one page where it says what a writer gets, what Hatpakha offers… add the
     reader view"; reviewed by UX, marketing and SEO, D336). Every card is a feature that is live today; the numbers
     come from the database and a missing one is not shown. First screen: "who are you?" tiles. Writers see the three
     steps, then four things they get; the rest of each list folds into <details> (still in the page for search and
     screen readers). A card with a link is one tap target with its own link words; a card without one has no border
     and says where it is found. --}}
@php
    use App\Support\Bn;
    use App\Support\Url;
    $years = Bn::num((string) (now('Asia/Kolkata')->year - 2012));
    $icon = fn (string $d, string $size = 'h-6 w-6') => '<svg class="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$d.'</svg>';
    $I = [
        'pen' => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M13.5 6.5l4 4"/>',
        'bell' => '<path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4z"/><path d="M10 20a2 2 0 0 0 4 0"/>',
        'person' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4.5-6 8-6s7 2 8 6"/>',
        'heart' => '<path d="M12 20s-7-4.5-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.5-7 10-7 10z"/>',
        'mic' => '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/>',
        'stack' => '<path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5"/>',
        'issue' => '<rect x="5" y="3" width="14" height="18" rx="1.5"/><path d="M8 7h8M8 11h8M8 15h5"/>',
        'chat' => '<path d="M4 5h16v11H8l-4 4z"/><path d="M8 9h8M8 12h5"/>',
        'archive' => '<rect x="3" y="4" width="18" height="5" rx="1"/><path d="M5 9v10h14V9M10 13h4"/>',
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
    // [icon, title, text, link or null, link words, where it is found (for a card without a link)]
    $writerSteps = [
        ['পাঠান', 'কবিতা, গল্প, প্রবন্ধ, ভ্রমণ, অনুবাদ, ধারাবাহিক। এখানেই লিখুন বা Word ফাইল দিন; লেখা নিজে থেকে সেভ হয়।'],
        ['সম্পাদক পড়ে উত্তর দেন', 'প্রতিটি লেখা একজন সম্পাদক পড়েন, '.\App\Support\Review::REPLY_TEXT.' ই-মেলে জানান। লেখা কোথায় আছে, অ্যাকাউন্টে দেখা যায়।'],
        ['প্রকাশ, খবর, শংসাপত্র', 'প্রকাশের দিনই ই-মেলে আর ফোনে খবর, বন্ধুদের পাঠানোর তৈরি বার্তা, আর QR কোডসহ শংসাপত্র, যা যে কেউ যাচাই করতে পারেন।'],
    ];
    $writer = [
        ['person', 'আপনার নিজের পাতা', 'আপনার সব লেখা, ছবি আর পরিচয় এক জায়গায়, সঙ্গে এক পাতার লেখক-পরিচিতি; লিংক পাঠিয়ে যে কাউকে দেখান।', '/lekhok', 'লেখকদের পাতা দেখুন', null],
        ['heart', 'নিজের পাঠক গড়ে উঠবে', 'পাঠক আপনাকে অনুসরণ করলে নতুন লেখার খবর তাঁদের কাছে যায়। কতবার পড়া হলো, কতজন ভালো বললেন, নিজেই দেখবেন; মন্তব্য এলে ই-মেলে জানবেন।', null, null, 'আপনার অ্যাকাউন্টে'],
        ['star', 'সংখ্যা, সম্মান, প্রতিযোগিতা', 'ভালো লেখা জায়গা পায় মাসের সংখ্যায়। আছে মাসের লেখক, প্রতিযোগিতা, পরের সংখ্যার লেখার ডাক।', '/lekhar-dak', 'লেখার ডাক দেখুন', null],
        ['stack', 'ধারাবাহিক লিখুন', 'উপন্যাস বা বড় গল্প পর্ব ধরে প্রকাশ করুন; পাঠকেরা অনুসরণ করে নতুন পর্বের খবর পান।', '/dharabahik', 'সব ধারাবাহিক', null],
        ['mic', 'নিজের কণ্ঠে পাঠ', 'লেখার সঙ্গে নিজের গলায় পড়া জুড়ে দিন। পাঠক পড়বেনও, শুনবেনও।', null, null, 'প্রকাশের পর, অ্যাকাউন্টে'],
        ['chat', 'পাঠকের কলম', 'প্রতি সপ্তাহে একটা বিষয়, কয়েক লাইন লিখুন। বাছাই হলে প্রকাশ হবে, আপনাকে জানানো হবে।', '/kolom', 'এ সপ্তাহের বিষয়', null],
    ];
    $reader = [
        ['archive', $years.' বছরের লেখা', '২০১২ থেকে গল্প, কবিতা, প্রবন্ধ, ভ্রমণ। সাল ধরে, লেখক ধরে, বিভাগ ধরে খুঁজুন।', '/archive', 'আর্কাইভ খুলুন', null],
        ['issue', 'মাসের সংখ্যা', 'প্রতি মাসের সংখ্যা, বইয়ের মতো পাতা উল্টে পড়া যায়।', '/sonkha', 'সব সংখ্যা', null],
        ['stack', 'ধারাবাহিক', 'সপ্তাহে সপ্তাহে নতুন পর্ব। অনুসরণ করলে পর্ব এলেই খবর।', '/dharabahik', 'সব ধারাবাহিক', null],
        ['tag', 'বিষয় ধরে পড়ুন', 'ভূতের গল্প, প্রেমের কবিতা, পাহাড়ের ভ্রমণ… আর বিষয় ধরে বাছাই করা সংকলন।', '/bishoy', 'বিষয়গুলো দেখুন', null],
        ['save', 'নিজের লাইব্রেরি', 'পছন্দের লেখা রেখে দিন, পরে পড়ুন। যেখানে থেমেছিলেন, সেখান থেকেই আবার শুরু; টানা পড়ার হিসাবও।', null, null, 'অ্যাকাউন্ট খুললে'],
        ['heart', 'প্রিয় লেখককে অনুসরণ', 'প্রিয় লেখক বা ধারাবাহিক অনুসরণ করুন; নতুন লেখা এলেই খবর।', '/lekhok', 'লেখকেরা', null],
        ['chat', 'মন্তব্য ও উত্তর', 'লেখা নিয়ে দু-কথা লিখুন; উত্তর এলে ই-মেলে জানবেন। অ্যাকাউন্ট না থাকলেও জানাতে পারেন কেমন লাগল।', null, null, 'প্রতিটি লেখার নিচে'],
        ['star', 'পাঠকের পছন্দ', 'পাঠকেরা যে লেখাগুলো সবচেয়ে বেশি মনে রেখেছেন, প্রতি মাসে।', '/pathoker-pochhondo', 'পাঠকের পছন্দ দেখুন', null],
        ['phone', 'ফোনে অ্যাপ', 'হাতপাখাকে ফোনের অ্যাপের মতো রাখুন; চাইলে সন্ধ্যায় সেদিনের নতুন লেখার খবর।', '/app', 'ফোনে রাখুন', null],
        ['mail', 'সাপ্তাহিক চিঠি', 'সপ্তাহের বাছাই লেখা, এক চিঠিতে, ই-মেলে।', null, null, 'পাতার নিচে ই-মেল লিখে'],
    ];
    $family = [
        ['abc', 'বাংলা শিখি', 'বিদেশে থেকেও ছোটরা বাংলা পড়বে। অক্ষর থেকে প্রথম গল্প, ৭২টি খেলার মতো পাঠ; ছাপার ওয়ার্কশিট আর বাবা-মায়ের গাইড।', '/janun/learn-bengali', 'প্রথম পাঠ শুরু করুন', null],
        ['child', 'ছোটদের হাতপাখা', 'বয়স ধরে ছোটদের গল্প-কবিতা, কঠিন শব্দের মানে সহ।', '/category/'.\App\Models\Section::KIDS, 'ছোটদের লেখা পড়ুন', null],
        ['bulb', 'জেনে রাখুন', 'প্রবাদ ও বাগধারা, পুজোর তিথি ও সময়, বাংলা ক্যালেন্ডার, ছুটির তালিকা, শুভেচ্ছা বার্তা, নামের মানে।', '/janun', 'জেনে রাখুন খুলুন', null],
    ];
    $games = [['শব্দ-খেলা', '/khela'], ['ধাঁধা', '/khela/dhadha'], ['শব্দজব্দ', '/khela/shobdojobdo'], ['অক্ষরজাল', '/khela/akshorjal'],
        ['প্রবাদ পূরণ', '/khela/probad'], ['বানান-যাচাই', '/khela/banan'], ['এক শব্দে প্রকাশ', '/khela/ek-shobde'], ['পত্রিকা-কুইজ', '/khela/quiz']];
    $tiles = [
        ['#writer', 'লিখি', 'বিনামূল্যে প্রকাশ, শংসাপত্র, পাঠক', 'bg-red text-white', 'pen'],
        ['#reader', 'পড়ি', '২০১২ থেকে সব লেখা', 'bg-navy text-white', 'issue'],
        ['#khela', 'খেলি', 'রোজ '.Bn::num((string) count($games)).' রকম খেলা', 'border-2 border-navy bg-peach-light text-navy', 'game'],
        ['#family', 'ছোটদের জন্য', 'বাংলা শিখি, ৭২টি পাঠ', 'bg-sky text-navy', 'abc'],
    ];
    $share = 'হাতপাখায় কী কী আছে, এক পাতায়: বিনামূল্যে লেখা প্রকাশ, ২০১২ থেকে গল্প-কবিতা, রোজের বাংলা খেলা, ছোটদের বাংলা শেখা। '.Url::to('/hatpakhay-ki-ache');
    $red = 'flex h-14 items-center justify-center rounded-full bg-red px-8 text-lg font-bold text-white shadow-[3px_3px_0_#13212C]';
    $white = 'flex h-14 items-center justify-center rounded-full border-2 border-navy bg-white px-8 text-lg font-bold';
@endphp
<x-layouts.app :seo="$seo">
    <section class="mx-auto max-w-[1100px] px-5 pb-16 pt-8">
        <nav aria-label="অবস্থান" class="text-sm text-ink2"><ol class="flex flex-wrap items-center gap-1">
            <li><a href="{{ Url::to('/') }}" class="inline-flex min-h-11 items-center hover:text-red">হাতপাখা</a></li>
            <li aria-hidden="true">›</li><li aria-current="page">হাতপাখায় কী কী আছে</li>
        </ol></nav>
        <div class="tilt-a inline-block font-hand text-2xl text-red">এক পাতায় সব</div>
        <h1 class="font-display text-4xl font-extrabold leading-tight sm:text-5xl" style="font-stretch: 80%">হাতপাখায় কী কী আছে</h1>
        <p class="mt-1 font-display text-xl font-extrabold leading-snug text-red sm:text-3xl">লিখুন, পড়ুন, খেলুন: সবই বাংলায়, সবই বিনামূল্যে</p>

        <nav aria-label="আপনি কী করতে চান" class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-4" data-jump>
            @foreach ($tiles as [$href, $t, $line, $cls, $ic])
                <a href="{{ $href }}" class="flex min-h-24 flex-col justify-between gap-2 rounded-2xl p-4 shadow-[3px_3px_0_#13212C] {{ $cls }}">
                    <span class="flex items-center justify-between"><span class="font-display text-2xl font-extrabold">{{ $t }}</span>{!! $icon($I[$ic]) !!}</span>
                    <span class="text-base font-bold leading-snug">{{ $line }} ↓</span>
                </a>
            @endforeach
        </nav>

        <p class="mt-4 flex flex-wrap gap-x-4 gap-y-1 text-base font-bold text-ink2" data-facts>
            {{-- a count that is not there yet is not shown (never "০ জন লেখক") --}}
            @if ($pieces)<span>{{ Bn::num(number_format($pieces)) }} প্রকাশিত লেখা</span>@endif
            @if ($writers)<span>{{ Bn::num(number_format($writers)) }} জন লেখক</span>@endif
            <span>২০১২ থেকে</span><span>ISSN 2321-3035</span>
        </p>
        <p class="mt-3 max-w-[760px] font-serif text-lg leading-relaxed">হাতপাখা (Hatpakha) ২০১২ থেকে চলা একটি অনলাইন বাংলা সাহিত্য পত্রিকা: লেখকের জন্য বিনামূল্যে লেখা প্রকাশ, পাঠকের জন্য বাংলা গল্প-কবিতা আর রোজের খেলা, পরিবারের জন্য ছোটদের বাংলা শেখা।</p>

        {{-- লেখকদের জন্য: the three steps, the button, then what they get --}}
        <section id="writer" class="mt-12 scroll-mt-24" aria-labelledby="writer-h">
            <div class="rounded-2xl bg-red px-5 py-4 text-white">
                <h2 id="writer-h" class="font-display text-3xl font-extrabold">লেখকদের জন্য: বিনামূল্যে লেখা প্রকাশ</h2>
                <p class="mt-1 text-lg">লিখে পাঠান, বাকিটা আমরা দেখি।</p>
            </div>
            <ol class="mt-4 grid gap-3 md:grid-cols-3" data-steps>
                @foreach ($writerSteps as $n => [$t, $text])
                    <li class="rounded-2xl border-2 border-navy bg-white p-4">
                        <span class="font-display text-4xl font-extrabold text-red">{{ Bn::num((string) ($n + 1)) }}</span>
                        <h3 class="font-display text-xl font-extrabold leading-snug">{{ $t }}</h3>
                        <p class="mt-1 text-base leading-normal text-ink2">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
            <div class="mt-4 flex flex-col gap-3 sm:flex-row">
                <a href="{{ Url::to('/submit') }}" class="{{ $red }}">লেখা পাঠান</a>
                <a href="{{ Url::to('/golpo-kobita-likhun') }}" class="{{ $white }}">কীভাবে পাঠাবেন</a>
            </div>
            <h3 class="mt-8 font-display text-2xl font-extrabold">প্রকাশের পর যা পান</h3>
            @include('partials.feature-cards', ['cards' => array_slice($writer, 0, 4), 'tone' => 'bg-peach-light text-red'])
            <details class="mt-3">
                <summary class="inline-flex min-h-11 cursor-pointer items-center rounded-full border-2 border-navy bg-white px-4 font-bold">লেখকদের জন্য আরও {{ Bn::num((string) (count($writer) - 4)) }}টি</summary>
                @include('partials.feature-cards', ['cards' => array_slice($writer, 4), 'tone' => 'bg-peach-light text-red'])
            </details>
        </section>

        <section id="reader" class="mt-12 scroll-mt-24" aria-labelledby="reader-h">
            <div class="rounded-2xl bg-navy px-5 py-4 text-white">
                <h2 id="reader-h" class="font-display text-3xl font-extrabold">পাঠকদের জন্য: বাংলা গল্প, কবিতা, ধারাবাহিক</h2>
                <p class="mt-1 text-lg">{{ $years }} বছরের বাংলা লেখা, রোজ নতুন কিছু, আর নিজের মতো করে পড়ার ব্যবস্থা।</p>
            </div>
            @include('partials.feature-cards', ['cards' => array_slice($reader, 0, 4), 'tone' => 'bg-sky-tint text-navy'])
            <details class="mt-3">
                <summary class="inline-flex min-h-11 cursor-pointer items-center rounded-full border-2 border-navy bg-white px-4 font-bold">পাঠকদের জন্য আরও {{ Bn::num((string) (count($reader) - 4)) }}টি</summary>
                @include('partials.feature-cards', ['cards' => array_slice($reader, 4), 'tone' => 'bg-sky-tint text-navy'])
            </details>
            <a href="{{ $issue ? $issue->url() : Url::to('/sonkha') }}" class="mt-4 flex min-h-14 items-center justify-center rounded-full bg-navy px-8 py-2 text-center text-lg font-bold text-white shadow-[3px_3px_0_#CB1B32] sm:inline-flex">
                {{ $issue ? 'পড়ুন: '.$issue->title : 'সব সংখ্যা পড়ুন' }}
            </a>
        </section>

        <section id="khela" class="mt-12 scroll-mt-24 rounded-2xl border-2 border-navy bg-peach-light p-5" aria-labelledby="khela-h">
            <div class="flex items-center gap-3">
                <span class="flex h-12 w-12 flex-none items-center justify-center rounded-full bg-red text-white">{!! $icon($I['game'], 'h-7 w-7') !!}</span>
                <h2 id="khela-h" class="font-display text-3xl font-extrabold">রোজের বাংলা খেলা (শব্দজব্দ, ধাঁধা)</h2>
            </div>
            <p class="mt-2 text-lg">রোজ রাত বারোটায় নতুন খেলা, {{ Bn::num((string) count($games)) }} রকমের। একা খেলুন, বন্ধুকে লড়াইয়ে ডাকুন, বা পরিবারের দল বেঁধে সপ্তাহের সেরা হোন।</p>
            <ul class="mt-3 flex flex-wrap gap-2">
                @foreach ($games as [$g, $href])<li><a href="{{ Url::to($href) }}" class="inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-4 font-bold hover:bg-peach">{{ $g }}</a></li>@endforeach
            </ul>
            <a href="{{ Url::to('/khela/aaj') }}" class="mt-4 inline-flex h-14 items-center justify-center rounded-full bg-red px-8 text-lg font-bold text-white shadow-[3px_3px_0_#13212C]">আজকের খেলা খেলুন</a>
        </section>

        <section id="family" class="mt-12 scroll-mt-24" aria-labelledby="family-h">
            <div class="rounded-2xl bg-sky px-5 py-4 text-navy">
                <h2 id="family-h" class="font-display text-3xl font-extrabold">পরিবার ও ছোটদের জন্য: বাংলা শেখা</h2>
                <p class="mt-1 text-lg">দেশে হোক বা বিদেশে, ছোটদের বাংলা পড়া শেখা আর রোজকার কাজের তথ্য।</p>
            </div>
            @include('partials.feature-cards', ['cards' => $family, 'tone' => 'bg-sky-tint text-navy', 'cols' => 'md:grid-cols-3'])
        </section>

        <div class="mt-12 rounded-2xl border-2 border-navy bg-white p-5 text-center" data-share>
            <p class="text-lg font-bold">যে বন্ধু লেখেন, বা যাঁর ছেলেমেয়ে বিদেশে বাংলা শিখছে, তাঁকে পাঠিয়ে দিন।</p>
            <a href="https://wa.me/?text={{ rawurlencode($share) }}" target="_blank" rel="noopener" class="mt-3 inline-flex h-12 items-center rounded-full bg-red px-6 font-bold text-white shadow-[3px_3px_0_#13212C]">হোয়াটসঅ্যাপে পাঠান</a>
        </div>

        <div class="relative mt-6 overflow-hidden rounded-2xl border-2 border-navy bg-sky-tint p-5 pt-14 text-center">
            <x-fan class="absolute left-1/2 top-0 w-24 -translate-x-1/2 rotate-180 opacity-80" :hub="null" />
            <p class="font-display text-2xl font-extrabold">লিখতে, পড়তে, খেলতে: হাতপাখা আপনার জন্য খোলা।</p>
            <div class="mt-4 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ Url::to('/submit') }}" class="{{ $red }}">লেখা পাঠান</a>
                <a href="{{ Url::to('/') }}" class="{{ $white }}">পড়া শুরু করুন</a>
                <a href="{{ Url::to('/khela/aaj') }}" class="{{ $white }}">খেলুন</a>
            </div>
        </div>
    </section>
</x-layouts.app>
