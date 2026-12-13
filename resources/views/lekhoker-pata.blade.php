{{-- লেখকের পাতা (D422): what a writer's own page on Hatpakha (লেখকের ঘর, D337) is, that it is free, how to get it and
     how it looks. Every line is a fact about the page as it works today. "How it looks" is a labelled drawing (no writer
     shown) and links to real writers' filled-in pages. English twin: /author-profile/ (hreflang pair). --}}
@php
    use App\Support\Bn;
    use App\Support\Url;
    $box = 'rounded-2xl border-2 border-navy bg-white p-5';
    $drawing = [
        'digits' => ['১', '২', '৩', '৪'],
        'address' => 'hatpakha.com/@আপনার-নাম',
        'line' => 'আপনার নিজের লেখা থেকে বেছে নেওয়া একটি লাইন',
        'name' => 'আপনার নাম',
        'photo' => 'আপনার ছবি',
        'tabs' => ['লেখা', 'জীবনপথ', 'বই ও তালিকা', 'পরিচয়'],
        'rows' => [['কবিতা', 'প্রকাশের তারিখ'], ['গল্প', 'প্রকাশের তারিখ'], ['প্রবন্ধ', 'প্রকাশের তারিখ']],
        'caption' => 'লেখকের পাতা দেখতে এমন: উপরে আপনার লাইন, নাম আর ছবি; নিচে চারটি ভাগ। ছবিটি বোঝানোর জন্য আঁকা, কোনো লেখকের পাতা নয়।',
    ];
    $parts = [
        ['১', 'আপনার লাইন', 'আপনার প্রকাশিত কোনো লেখা থেকে একটি লাইন বেছে নেন, সেটি পাতার মাথায় বড় করে থাকে। লাইনটি লেখা থেকেই হুবহু নেওয়া হয়, আলাদা করে টাইপ করা যায় না।'],
        ['২', 'আপনার নাম', 'বাংলায়, আর চাইলে ইংরেজি হরফেও।'],
        ['৩', 'আপনার ছবি', 'নিজের একটি ছবি দিন। হাতপাখায় পাওয়া কোনো সম্মান থাকলে তার ছাপও এখানে দেখায়।'],
        ['৪', 'চারটি ভাগ', 'লেখা, জীবনপথ, বই ও তালিকা, পরিচয়। নিচে প্রতিটি ভাগের কথা।'],
    ];
    $sections = [
        ['লেখা', 'আপনার বেছে নেওয়া প্রিয় তিনটি লেখা উপরে, তার নিচে সব প্রকাশিত লেখা, বইয়ের সূচিপত্রের মতো।'],
        ['জীবনপথ', 'হাতপাখায় আপনার পথ: প্রথম লেখা কবে, তারপর কী কী। হাতপাখার নিজের খাতা থেকে তৈরি, আপনাকে কিছু লিখতে হয় না।'],
        ['বই ও তালিকা', 'আপনার ছাপা বই (কোথায় কেনা যায় তার লিংকসহ) আর অন্য পত্রিকায় প্রকাশিত লেখা, সম্পাদক একবার দেখে নেওয়ার পরে। সঙ্গে হাতপাখায় প্রকাশিত লেখার তালিকা, ISSN 2321-3035 আর শংসাপত্রের নম্বরসহ: চাকরি বা পুরস্কারের ফর্মে কাজে লাগে; কপি করা, ইংরেজিতে দেখা আর ছাপা যায়।'],
        ['পরিচয়', 'নিজের কথা কয়েক লাইনে, আপনার ওয়েবসাইট, ফেসবুক, ইনস্টাগ্রাম, X বা টেলিগ্রামের লিংক, আর হাতপাখায় পাওয়া ব্যাজ।'],
    ];
    $extras = [
        ['ছোট ঠিকানা', 'hatpakha.com/@ তারপর আপনার নাম: বন্ধুদের বলা আর মনে রাখা সহজ।'],
        ['শংসাপত্র', 'প্রতিটি প্রকাশিত লেখার জন্য, যে কেউ অনলাইনে যাচাই করতে পারেন।'],
        ['ভিজিটিং কার্ড', 'নিজের নাম আর QR কোডসহ কার্ড, এক A4 পাতায় দশটি, বাড়িতেই ছেপে নিন।'],
        ['লেখক-পরিচিতি', 'আপনার লেখা, শংসাপত্র আর সম্মান এক পাতায়, ছাপার মতো করে।'],
        ['শেয়ারের ছবি', 'ফেসবুক বা হোয়াটসঅ্যাপে দেওয়ার মতো ছবি, ফোনেই তৈরি হয়।'],
        ['পাঠকের অনুসরণ', 'পাঠকেরা আপনাকে অনুসরণ করলে আপনার নতুন লেখা বেরোলেই তাঁরা ই-মেলে খবর পান।'],
        ['দিন বা রাত', 'পাতার রং দিনের মতো হালকা বা রাতের মতো গাঢ়, যেমন চান। চাইলে ইংরেজি তারিখের পাশে বাংলা তারিখ (বাংলাদেশ বা পশ্চিমবঙ্গের)।'],
    ];
    $faq = [
        ['লেখকের পাতার জন্য কি টাকা লাগে?', 'না। লেখা পাঠানো, প্রকাশ, শংসাপত্র আর লেখকের পাতা, সবই বিনামূল্যে।'],
        ['লেখা প্রকাশের আগেই কি পাতা পাব?', 'না। হাতপাখায় আপনার প্রথম লেখা প্রকাশ হলে পাতাটি নিজে থেকেই তৈরি হয়। আলাদা করে কিছু চাইতে হয় না।'],
        ['পাতা সাজাব কোথায়?', 'নিজের অ্যাকাউন্টে ঢুকে “প্রোফাইল” খুলুন। সেখানে ছয়টি ধাপ, একবারে একটি: ছবি ও নাম, উপরের লাইন, প্রিয় তিনটি লেখা, রং ও তারিখ, বই ও অন্যত্র লেখা, আর শেয়ার। প্রতিটি ধাপ আলাদা করে রাখা যায়।'],
        ['পরে কি বদলানো যায়?', 'হ্যাঁ, যখন খুশি। ছবি, লাইন, প্রিয় লেখা, রং, সব।'],
        ['আমার পাতা কে দেখতে পান?', 'সবাই। পাতাটি খোলা, লিংক পেলে যে কেউ পড়তে পারেন, অ্যাকাউন্ট লাগে না।'],
        ['বইয়ের কথা লিখলে কি সঙ্গে সঙ্গে দেখাবে?', 'সম্পাদক একবার দেখে নেওয়ার পরে দেখাবে। পরে বদলালে আবার একবার দেখে নেওয়া হয়।'],
    ];
@endphp
<x-layouts.app :seo="$seo">
    <section class="mx-auto max-w-[760px] px-5 pb-16 pt-8">
        <nav aria-label="অবস্থান" class="flex flex-wrap items-center justify-between gap-2 text-sm text-ink2">
            <a href="{{ Url::to('/') }}" class="inline-flex min-h-11 items-center hover:text-red">← প্রথম পাতা</a>
            <a href="{{ Url::to('/author-profile') }}" lang="en" hreflang="en" class="inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-4 font-bold hover:text-red">Read in English</a>
        </nav>
        <div class="font-hand text-2xl text-red">লেখকদের জন্য</div>
        <h1 class="font-display text-5xl font-extrabold leading-tight" style="font-stretch: 80%">লেখকের পাতা: আপনার নিজের ছোট্ট ওয়েবসাইট</h1>
        <p class="mt-3 font-serif text-lg leading-relaxed">হাতপাখায় আপনার একটি লেখা প্রকাশ হলেই আপনার নামে একটি পাতা তৈরি হয়ে যায়। আমরা একে বলি <b>লেখকের ঘর</b>। আপনার সব লেখা, ছবি, পরিচয় আর শংসাপত্র এক জায়গায়, নিজের ঠিকানায়।</p>

        <ul class="mt-6 grid gap-3 sm:grid-cols-3" data-facts>
            <li class="rounded-2xl border-2 border-navy bg-peach-light p-4 text-center"><span class="block font-display text-3xl font-extrabold">বিনামূল্যে</span><span class="font-bold">কোনো টাকা লাগে না</span></li>
            <li class="rounded-2xl border-2 border-navy bg-sky-tint p-4 text-center"><span class="block font-display text-3xl font-extrabold">নিজে থেকেই</span><span class="font-bold">প্রথম লেখা প্রকাশ হলে</span></li>
            <li class="rounded-2xl border-2 border-navy bg-white p-4 text-center"><span class="block font-display text-3xl font-extrabold">{{ Bn::num(number_format($writers)) }}</span><span class="font-bold">জন লেখকের পাতা আছে</span></li>
        </ul>

        <h2 class="mt-12 font-display text-3xl font-extrabold">দেখতে কেমন</h2>
        @include('partials.ghor-drawing', ['l' => $drawing])
        <ol class="mt-5 space-y-3">
            @foreach ($parts as [$n, $t, $d])
                <li class="flex gap-3"><span class="hp-gd-n mt-1">{{ $n }}</span><span class="font-serif text-lg leading-relaxed"><b class="font-sans">{{ $t }}।</b> {{ $d }}</span></li>
            @endforeach
        </ol>

        <h2 class="mt-12 font-display text-3xl font-extrabold">চারটি ভাগে কী থাকে</h2>
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach ($sections as [$t, $d])
                <div class="{{ $box }}"><h3 class="font-display text-2xl font-extrabold text-red">{{ $t }}</h3><p class="mt-1 font-serif text-lg leading-relaxed">{{ $d }}</p></div>
            @endforeach
        </div>

        @if ($examples->isNotEmpty())
            <h2 class="mt-12 font-display text-3xl font-extrabold">আসল লেখকের পাতা দেখুন</h2>
            <p class="mt-2 font-serif text-lg">হাতপাখার লেখকদের নিজেদের সাজানো পাতা। টিপে খুলে দেখুন।</p>
            <ul class="mt-4 grid gap-3 sm:grid-cols-3" data-examples>
                @foreach ($examples as $a)
                    <li>
                        <a href="{{ $a->url() }}" class="flex h-full flex-col rounded-2xl border-2 border-navy bg-white p-4 shadow-[3px_3px_0_#13212C] hover:bg-peach-light">
                            <img src="{{ $a->avatar_path }}" alt="{{ $a->publicName() }}-এর ছবি" loading="lazy" class="aspect-square w-20 rounded-full border-2 border-navy object-cover">
                            <b class="mt-3 font-display text-xl font-extrabold">{{ $a->publicName() }}</b>
                            <span class="mt-1 line-clamp-3 font-hand text-xl leading-snug text-red">{{ $a->home_line }}</span>
                            <span class="mt-auto pt-3 font-bold underline">পাতাটি দেখুন →</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <p class="mt-3"><a href="{{ Url::to('/lekhok') }}" class="inline-flex min-h-11 items-center font-bold text-red underline">সব লেখক, অ থেকে হ →</a></p>
        @endif

        <h2 class="mt-12 font-display text-3xl font-extrabold">সঙ্গে আরও যা পাবেন</h2>
        <ul class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach ($extras as [$t, $d])
                <li class="rounded-2xl border-2 border-navy bg-sky-tint p-4"><b class="block text-lg">{{ $t }}</b><span class="font-serif text-lg leading-relaxed">{{ $d }}</span></li>
            @endforeach
        </ul>

        <h2 class="mt-12 font-display text-3xl font-extrabold">কীভাবে পাবেন: চার ধাপ</h2>
        <ol class="mt-4 space-y-3">
            <li class="{{ $box }}"><b class="font-display text-xl">১. অ্যাকাউন্ট খুলুন।</b> Google দিয়ে এক টিপে, বা যে কোনো ই-মেলে।</li>
            <li class="{{ $box }}"><b class="font-display text-xl">২. একটি লেখা পাঠান।</b> গল্প, কবিতা, প্রবন্ধ, যা লেখেন। “লেখা পাঠান” ফর্মে লিখুন বা কপি করে বসান।</li>
            <li class="{{ $box }}"><b class="font-display text-xl">৩. সম্পাদক পড়বেন।</b> {{ \App\Support\Review::REPLY_TEXT }} ই-মেলে জানাবেন। লেখা প্রকাশ হলেই আপনার পাতা তৈরি।</li>
            <li class="{{ $box }}"><b class="font-display text-xl">৪. পাতা সাজান।</b> অ্যাকাউন্টের “প্রোফাইল”-এ ছয়টি সহজ ধাপ, একবারে একটি।</li>
        </ol>

        <div class="mt-8 rounded-2xl border-2 border-navy bg-peach-light p-5">
            <p class="text-xl font-bold">আজই প্রথম লেখাটি পাঠান। পাতা আপনার অপেক্ষায়।</p>
            <div class="mt-4 flex flex-col gap-3 sm:flex-row">
                <a href="{{ Url::to('/submit') }}" class="flex h-14 items-center justify-center rounded-full bg-red px-8 text-lg font-bold text-white shadow-[3px_3px_0_#13212C]">লেখা পাঠান</a>
                <a href="{{ Url::to('/account/profile') }}" class="flex h-14 items-center justify-center rounded-full border-2 border-navy bg-white px-8 text-lg font-bold">আমার পাতা সাজাই</a>
            </div>
            <p class="mt-3 text-ink2">লেখা আগেই প্রকাশ হয়েছে? “আমার পাতা সাজাই” টিপে অ্যাকাউন্টে ঢুকুন।</p>
        </div>

        <h2 class="mt-12 font-display text-3xl font-extrabold">প্রশ্ন ও উত্তর</h2>
        <div class="mt-4 space-y-3">
            @foreach ($faq as [$q, $a])
                <details class="{{ $box }}" @if ($loop->first) open @endif>
                    <summary class="cursor-pointer font-display text-xl font-extrabold">{{ $q }}</summary>
                    <p class="mt-2 font-serif text-lg leading-relaxed">{{ $a }}</p>
                </details>
            @endforeach
        </div>
        <p class="mt-6"><a href="{{ Url::to('/golpo-kobita-likhun') }}" class="inline-flex min-h-11 items-center font-bold text-red underline">লেখা পাঠানোর সব কথা →</a></p>
    </section>
</x-layouts.app>
