{{-- D448: hatpakha.com/@আপনার-নাম and /@your-name, the sample addresses printed on /lekhoker-pata/ and /author-profile/.
     People type them; instead of "not found" they see what the address is, a labelled drawing of a writer's page (no
     writer shown, real or invented) and real writers' pages with their own short addresses. Not for search. --}}
@php
    use App\Support\Url;
    $t = $en ? [
        'home' => '← Hatpakha home', 'other' => 'বাংলায় পড়ুন', 'otherUrl' => Url::to('/@আপনার-নাম'), 'otherLang' => 'bn',
        'kick' => 'A sample address',
        'h1' => 'This address can be yours',
        'lead' => 'You have opened <b>hatpakha.com/@your-name</b>. It is a sample: no writer lives here. When a piece of yours is published in Hatpakha, a page is made in your name, free, and <b>@ followed by your name</b> becomes its short address.',
        'send' => 'Send your writing', 'how' => 'How to get the page',
        'demoH' => 'A sample: what your page will look like',
        'realH' => 'Real writers, real addresses', 'realP' => 'These pages belong to Hatpakha writers. Tap one to open it.',
        'see' => 'Open the page →', 'photoAlt' => 'Photo of ',
        'all' => 'All writers, A to Z →', 'more' => 'Everything about the author page →', 'guide' => Url::to('/author-profile'),
        'factsH' => 'Three things to know',
        'facts' => [['Free', 'Sending, publishing, the certificate and the page cost nothing.'], ['Made by itself', 'The page appears when your first piece is published. You do not have to ask.'], ['Yours to arrange', 'Photo, a line from your own writing, three favourite pieces, your books: change them any time.']],
        'drawing' => [
            'digits' => ['1', '2', '3', '4'], 'address' => 'hatpakha.com/@your-name', 'name' => 'Your name', 'photo' => 'Your photo',
            'kick' => 'From my writing', 'line' => 'A line you choose from your own published piece',
            'tabs' => ['Writing', 'Journey', 'Books & list', 'About'],
            'rows' => [['Poem', 'Date published'], ['Story', 'Date published'], ['Essay', 'Date published']],
            'caption' => 'Your name and photo on top, a line from your writing under them, then four sections. A drawing to explain the parts, not a real writer\'s page.',
        ],
    ] : [
        'home' => '← প্রথম পাতা', 'other' => 'Read in English', 'otherUrl' => Url::to('/@your-name'), 'otherLang' => 'en',
        'kick' => 'একটি নমুনা ঠিকানা',
        'h1' => 'এই ঠিকানাটি আপনার হতে পারে',
        'lead' => 'আপনি খুলেছেন <b>hatpakha.com/@আপনার-নাম</b>। এটি একটি নমুনা, এখানে কোনো লেখক থাকেন না। হাতপাখায় আপনার একটি লেখা প্রকাশ হলেই আপনার নামে একটি পাতা তৈরি হয়, বিনামূল্যে; আর <b>@ তারপর আপনার নাম</b> হয়ে যায় সেই পাতার ছোট ঠিকানা।',
        'send' => 'লেখা পাঠান', 'how' => 'পাতা কীভাবে পাবেন',
        'demoH' => 'নমুনা: আপনার পাতা দেখতে এমন হবে',
        'realH' => 'আসল লেখক, আসল ঠিকানা', 'realP' => 'এই পাতাগুলো হাতপাখার লেখকদের। টিপে খুলে দেখুন।',
        'see' => 'পাতাটি দেখুন →', 'photoAlt' => '',
        'all' => 'সব লেখক, অ থেকে হ →', 'more' => 'লেখকের পাতার সব কথা →', 'guide' => Url::to('/lekhoker-pata'),
        'factsH' => 'তিনটি কথা',
        'facts' => [['বিনামূল্যে', 'লেখা পাঠানো, প্রকাশ, শংসাপত্র আর পাতা, কোনোটিতেই টাকা লাগে না।'], ['আপনা থেকেই তৈরি', 'প্রথম লেখা প্রকাশ হলেই পাতা তৈরি হয়। আলাদা করে চাইতে হয় না।'], ['নিজের মতো সাজান', 'ছবি, নিজের লেখার একটি লাইন, প্রিয় তিনটি লেখা, নিজের বই: যখন খুশি বদলান।']],
        'drawing' => [
            'digits' => ['১', '২', '৩', '৪'], 'address' => 'hatpakha.com/@আপনার-নাম', 'name' => 'আপনার নাম', 'photo' => 'আপনার ছবি',
            'kick' => 'আমার লেখা থেকে', 'line' => 'আপনার নিজের লেখা থেকে বেছে নেওয়া একটি লাইন',
            'tabs' => ['লেখা', 'জীবনপথ', 'বই ও তালিকা', 'পরিচয়'],
            'rows' => [['কবিতা', 'প্রকাশের তারিখ'], ['গল্প', 'প্রকাশের তারিখ'], ['প্রবন্ধ', 'প্রকাশের তারিখ']],
            'caption' => 'উপরে আপনার নাম আর ছবি, তার নিচে আপনার লেখা থেকে একটি লাইন; তারপর চারটি ভাগ। ছবিটি বোঝানোর জন্য আঁকা, কোনো লেখকের পাতা নয়।',
        ],
    ];
@endphp
<x-layouts.app :seo="$seo">
    @include('partials.ghor-guide-style')
    <section class="mx-auto max-w-[760px] px-5 pb-16 pt-8" @if ($en) lang="en" @endif data-writer-demo>
        <nav class="flex flex-wrap items-center justify-between gap-2 text-base text-ink2">
            <a href="{{ Url::to('/') }}" class="inline-flex min-h-11 items-center hover:text-red">{{ $t['home'] }}</a>
            <a href="{{ $t['otherUrl'] }}" lang="{{ $t['otherLang'] }}" class="inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-4 font-bold hover:text-red">{{ $t['other'] }}</a>
        </nav>
        <div class="{{ $en ? 'text-lg font-bold' : 'font-hand text-2xl' }} text-red">{{ $t['kick'] }}</div>
        <h1 class="font-display text-4xl font-extrabold leading-tight sm:text-5xl" style="font-stretch: 80%">{{ $t['h1'] }}</h1>
        <p class="mt-3 font-serif text-lg leading-relaxed">{!! $t['lead'] !!}</p>
        <div class="mt-5 flex flex-col gap-3 sm:flex-row">
            <a href="{{ Url::to('/submit') }}" class="flex h-14 items-center justify-center rounded-full bg-red px-8 text-lg font-bold text-white shadow-[3px_3px_0_#13212C]">{{ $t['send'] }}</a>
            <a href="{{ $t['guide'] }}#kivabe" class="flex h-14 items-center justify-center rounded-full border-2 border-navy bg-white px-8 text-lg font-bold">{{ $t['how'] }}</a>
        </div>

        <h2 class="mt-12 font-display text-3xl font-extrabold">{{ $t['demoH'] }}</h2>
        @include('partials.ghor-drawing', ['l' => $t['drawing']])

        <h2 class="mt-12 font-display text-3xl font-extrabold">{{ $t['factsH'] }}</h2>
        <ul class="mt-4 grid gap-3 sm:grid-cols-3">
            @foreach ($t['facts'] as [$h, $d])
                <li class="rounded-2xl border-2 border-navy bg-white p-4"><b class="block font-display text-xl font-extrabold text-red">{{ $h }}</b><span class="font-serif text-lg leading-relaxed">{{ $d }}</span></li>
            @endforeach
        </ul>

        @if ($examples->isNotEmpty())
            <h2 class="mt-12 font-display text-3xl font-extrabold">{{ $t['realH'] }}</h2>
            <p class="mt-2 font-serif text-lg">{{ $t['realP'] }}</p>
            <ul class="mt-4 grid gap-3 sm:grid-cols-3" data-examples>
                @foreach ($examples as $a)
                    <li>
                        <a href="{{ $a->url() }}" class="flex h-full gap-4 rounded-2xl border-2 border-navy bg-white p-4 shadow-[3px_3px_0_#13212C] hover:bg-peach-light sm:flex-col sm:gap-0">
                            <img src="{{ $a->avatar_path }}" alt="{{ $en ? $t['photoAlt'].$a->publicName() : $a->publicName().'-এর ছবি' }}" width="80" height="80" loading="lazy" class="aspect-square w-20 flex-none rounded-full border-2 border-navy object-cover">
                            <span class="flex min-w-0 flex-1 flex-col" lang="bn">
                                <b class="font-display text-xl font-extrabold sm:mt-3">{{ $a->publicName() }}</b>
                                <span class="mt-1 break-all text-base font-bold text-ink2">hatpakha.com/&#64;{{ $a->slug }}</span>
                                <span class="mt-1 line-clamp-3 font-hand text-xl leading-snug text-red">{{ $a->home_line }}</span>
                                <span class="mt-auto pt-3 font-bold underline" @if ($en) lang="en" @endif>{{ $t['see'] }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <p class="mt-3"><a href="{{ Url::to('/lekhok') }}" class="inline-flex min-h-11 items-center font-bold text-red underline">{{ $t['all'] }}</a></p>
        @endif

        <p class="mt-8"><a href="{{ $t['guide'] }}" class="inline-flex min-h-11 items-center font-bold text-red underline">{{ $t['more'] }}</a></p>
    </section>
</x-layouts.app>
