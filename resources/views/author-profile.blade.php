{{-- Author profile page (D422): the English twin of /lekhoker-pata/. The same facts about a writer's own page
     (লেখকের ঘর, D337), written for English readers; Bengali words are marked lang="bn". --}}
@php
    use App\Support\Url;
    $box = 'rounded-2xl border-2 border-navy bg-white p-5';
    $drawing = [
        'digits' => ['1', '2', '3', '4'],
        'address' => 'hatpakha.com/@your-name',
        'line' => 'A line you choose from your own published piece',
        'name' => 'Your name',
        'photo' => 'Your photo',
        'tabs' => ['Writing', 'Journey', 'Books & list', 'About'],
        'rows' => [['Poem', 'Date published'], ['Story', 'Date published'], ['Essay', 'Date published']],
        'caption' => 'What an author page looks like: your line, name and photo on top, then four sections. A drawing to explain the parts, not a real writer\'s page.',
    ];
    $parts = [
        ['1', 'Your line', 'Pick one line from any of your published pieces; it sits large at the top of your page. It is taken word for word from your piece, so it cannot be typed in separately.'],
        ['2', 'Your name', 'In Bengali, and in English letters too if you like.'],
        ['3', 'Your photo', 'Add a photo of yourself. If you have won an honour on Hatpakha, its stamp shows here too.'],
        ['4', 'Four sections', 'Writing, Journey, Books & list, About. More on each below.'],
    ];
    $sections = [
        ['Writing', 'The three pieces you choose as favourites come first, then every piece you have published, laid out like the contents page of a book.'],
        ['Journey', 'Your path on Hatpakha: your first piece and what came after. Built from Hatpakha\'s own records, so you do not have to write anything.'],
        ['Books & list', 'Your printed books (with links to where they can be bought) and pieces published in other magazines, shown once an editor has had a look. Also a list of your pieces in Hatpakha with ISSN 2321-3035 and certificate numbers, handy for job and award forms; you can copy it, see it in English and print it.'],
        ['About', 'A few lines about you, links to your website, Facebook, Instagram, X or Telegram, and the badges you have earned on Hatpakha.'],
    ];
    $extras = [
        ['A short address', 'hatpakha.com/@ followed by your name: easy to tell friends and to remember.'],
        ['Certificates', 'One for every published piece, which anyone can check online.'],
        ['Visiting cards', 'Cards with your name and a QR code, ten to an A4 sheet, ready to print at home.'],
        ['A one-page portfolio', 'Your pieces, certificates and honours on one printable page.'],
        ['Pictures to share', 'Images for Facebook or WhatsApp, made right on your phone.'],
        ['Followers', 'Readers can follow you; when a new piece of yours comes out, they get an e-mail.'],
        ['Day or night', 'A light or a dark look for your page, as you like, and if you want, the Bengali date (Bangladesh or West Bengal) beside the English one.'],
    ];
    $faq = [
        ['Does the author page cost anything?', 'No. Sending your writing, publication, certificates and your author page are all free.'],
        ['Do I get a page before my writing is published?', 'No. Your page is made by itself as soon as your first piece is published in Hatpakha. You do not need to ask for it.'],
        ['Where do I set up my page?', 'Sign in and open "Profile" in your account. There are six steps, one at a time: photo and name, the line on top, three favourite pieces, look and date, books and pieces elsewhere, and sharing. Each step saves on its own.'],
        ['Can I change it later?', 'Yes, whenever you like: the photo, the line, the favourites, the look, everything.'],
        ['Who can see my page?', 'Everyone. The page is open; anyone with the link can read it, no account needed.'],
        ['Do I have to write in Bengali?', 'Hatpakha is a Bengali magazine and most pieces are in Bengali. It also has an English section for pieces written in English.'],
    ];
@endphp
<x-layouts.app :seo="$seo">
    <section class="mx-auto max-w-[760px] px-5 pb-16 pt-8" lang="en">
        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center justify-between gap-2 text-sm text-ink2">
            <a href="{{ Url::to('/') }}" class="inline-flex min-h-11 items-center hover:text-red">← Hatpakha home</a>
            <a href="{{ Url::to('/lekhoker-pata') }}" lang="bn" hreflang="bn" class="inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-4 font-bold hover:text-red">বাংলায় পড়ুন</a>
        </nav>
        <div class="text-lg font-bold text-red">For writers</div>
        <h1 class="font-display text-5xl font-extrabold leading-tight" style="font-stretch: 80%">Your free author profile page: a little website of your own</h1>
        <p class="mt-3 font-serif text-lg leading-relaxed">Hatpakha (<span lang="bn">হাতপাখা</span>) is a Bengali literary web magazine, published since 2012 (ISSN 2321-3035). When a piece of yours is published here, a page in your name is made for you. We call it the writer's home, <span lang="bn">লেখকের ঘর</span>: all your writing, your photo, a few words about you and your certificates in one place, at your own address.</p>

        <ul class="mt-6 grid gap-3 sm:grid-cols-3" data-facts>
            <li class="rounded-2xl border-2 border-navy bg-peach-light p-4 text-center"><span class="block font-display text-3xl font-extrabold">Free</span><span class="font-bold">No payment asked</span></li>
            <li class="rounded-2xl border-2 border-navy bg-sky-tint p-4 text-center"><span class="block font-display text-3xl font-extrabold">Automatic</span><span class="font-bold">Made when your first piece is out</span></li>
            <li class="rounded-2xl border-2 border-navy bg-white p-4 text-center"><span class="block font-display text-3xl font-extrabold">{{ number_format($writers) }}</span><span class="font-bold">writers already have one</span></li>
        </ul>

        <h2 class="mt-12 font-display text-3xl font-extrabold">What it looks like</h2>
        @include('partials.ghor-drawing', ['l' => $drawing])
        <ol class="mt-5 space-y-3">
            @foreach ($parts as [$n, $t, $d])
                <li class="flex gap-3"><span class="hp-gd-n mt-1">{{ $n }}</span><span class="font-serif text-lg leading-relaxed"><b class="font-sans">{{ $t }}.</b> {{ $d }}</span></li>
            @endforeach
        </ol>

        <h2 class="mt-12 font-display text-3xl font-extrabold">What is in the four sections</h2>
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach ($sections as [$t, $d])
                <div class="{{ $box }}"><h3 class="font-display text-2xl font-extrabold text-red">{{ $t }}</h3><p class="mt-1 font-serif text-lg leading-relaxed">{{ $d }}</p></div>
            @endforeach
        </div>

        @if ($examples->isNotEmpty())
            <h2 class="mt-12 font-display text-3xl font-extrabold">See real author pages</h2>
            <p class="mt-2 font-serif text-lg">Pages set up by Hatpakha's own writers. Tap one to open it (the pages are in Bengali).</p>
            <ul class="mt-4 grid gap-3 sm:grid-cols-3" data-examples>
                @foreach ($examples as $a)
                    <li>
                        <a href="{{ $a->url() }}" class="flex h-full flex-col rounded-2xl border-2 border-navy bg-white p-4 shadow-[3px_3px_0_#13212C] hover:bg-peach-light">
                            <img src="{{ $a->avatar_path }}" alt="Photo of {{ \App\Support\WriterHome::hasLatinName($a) ? \App\Support\WriterHome::latinName($a) : $a->publicName() }}" loading="lazy" class="aspect-square w-20 rounded-full border-2 border-navy object-cover">
                            <b class="mt-3 font-display text-xl font-extrabold" lang="bn">{{ $a->publicName() }}</b>
                            @if (\App\Support\WriterHome::hasLatinName($a))<span class="text-ink2">{{ \App\Support\WriterHome::latinName($a) }}</span>@endif
                            <span class="mt-1 line-clamp-3 font-hand text-xl leading-snug text-red" lang="bn">{{ $a->home_line }}</span>
                            <span class="mt-auto pt-3 font-bold underline">Open the page →</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif

        <h2 class="mt-12 font-display text-3xl font-extrabold">What else you get</h2>
        <ul class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach ($extras as [$t, $d])
                <li class="rounded-2xl border-2 border-navy bg-sky-tint p-4"><b class="block text-lg">{{ $t }}</b><span class="font-serif text-lg leading-relaxed">{{ $d }}</span></li>
            @endforeach
        </ul>

        <h2 class="mt-12 font-display text-3xl font-extrabold">How to get yours: four steps</h2>
        <ol class="mt-4 space-y-3">
            <li class="{{ $box }}"><b class="font-display text-xl">1. Make an account.</b> One tap with Google, or with any e-mail address.</li>
            <li class="{{ $box }}"><b class="font-display text-xl">2. Send a piece.</b> A story, a poem, an essay, whatever you write. Type it or paste it into the <span lang="bn">“লেখা পাঠান”</span> (send your writing) form.</li>
            <li class="{{ $box }}"><b class="font-display text-xl">3. An editor reads it.</b> You hear back by e-mail, usually within two to three weeks. Once it is published, your page is made.</li>
            <li class="{{ $box }}"><b class="font-display text-xl">4. Set up your page.</b> Six easy steps under "Profile" in your account, one at a time.</li>
        </ol>

        <div class="mt-8 rounded-2xl border-2 border-navy bg-peach-light p-5">
            <p class="text-xl font-bold">Send your first piece today. Your page is waiting.</p>
            <div class="mt-4 flex flex-col gap-3 sm:flex-row">
                <a href="{{ Url::to('/submit') }}" class="flex h-14 items-center justify-center rounded-full bg-red px-8 text-lg font-bold text-white shadow-[3px_3px_0_#13212C]">Send your writing</a>
                <a href="{{ Url::to('/account/profile') }}" class="flex h-14 items-center justify-center rounded-full border-2 border-navy bg-white px-8 text-lg font-bold">Set up my page</a>
            </div>
            <p class="mt-3 text-ink2">Already published with us? Tap "Set up my page" and sign in.</p>
        </div>

        <h2 class="mt-12 font-display text-3xl font-extrabold">Questions and answers</h2>
        <div class="mt-4 space-y-3">
            @foreach ($faq as [$q, $a])
                <details class="{{ $box }}" @if ($loop->first) open @endif>
                    <summary class="cursor-pointer font-display text-xl font-extrabold">{{ $q }}</summary>
                    <p class="mt-2 font-serif text-lg leading-relaxed">{{ $a }}</p>
                </details>
            @endforeach
        </div>
        <p class="mt-6"><a href="{{ Url::to('/category/english') }}" class="inline-flex min-h-11 items-center font-bold text-red underline">Read the pieces in our English section →</a></p>
    </section>
</x-layouts.app>
