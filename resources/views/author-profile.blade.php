{{-- Author profile page (D422): the English twin of /lekhoker-pata/. The same facts about a writer's own page
     (লেখকের ঘর, D337), written for English readers; Bengali words are marked lang="bn". Same order and look as the
     Bengali page after the UX review. --}}
@php
    use App\Support\Url;
    use App\Support\Review;
    use App\Support\WriterHome;
    $box = 'rounded-2xl border-2 border-navy bg-white p-5';
    $fact = 'flex items-baseline gap-3 rounded-2xl border-2 border-navy px-4 py-3 sm:block sm:p-4 sm:text-center';
    $showCount = $writers >= 50;
    $drawing = [
        'digits' => ['1', '2', '3', '4'],
        'address' => 'hatpakha.com/@your-name',
        'name' => 'Your name',
        'photo' => 'Your photo',
        'kick' => 'From my writing',
        'line' => 'A line you choose from your own published piece',
        'tabs' => ['Writing', 'Journey', 'Books & list', 'About'],
        'rows' => [['Poem', 'Date published'], ['Story', 'Date published'], ['Essay', 'Date published']],
        'caption' => 'What an author page looks like: your name and photo on top, a line from your writing under them, then four sections. A drawing to explain the parts, not a real writer\'s page.',
    ];
    $parts = [
        ['1', 'Your name', 'In Bengali, and in English letters too if you like.'],
        ['2', 'Your photo', 'Add a photo of yourself. If you have won an honour on Hatpakha, its stamp shows here too.'],
        ['3', 'Your line', 'Pick one line from any of your published pieces; it sits large under your name. It is taken word for word from your piece, so it cannot be typed in separately.'],
        ['4', 'Four sections', 'Writing, Journey, Books & list, About. More on each below.'],
    ];
    $sections = [
        ['Writing', ['The three pieces you choose as favourites come first, then every piece you have published, laid out like the contents page of a book.']],
        ['Journey', ['Your path on Hatpakha: your first piece and what came after. Built from Hatpakha\'s own records, so you do not have to write anything.']],
        ['Books & list', ['Your printed books, with links to where they can be bought, and pieces published in other magazines. These show once an editor has had a look.', 'A list of all your pieces in Hatpakha, with ISSN 2321-3035 and certificate numbers. Handy for job and award forms. You can copy it, see it in English and print it.']],
        ['About', ['A few lines about you, links to your website, Facebook, Instagram, X or Telegram, and the badges you have earned on Hatpakha.']],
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
    $steps = [
        ['1', 'Make an account', 'One tap with Google, or with any e-mail address.'],
        ['2', 'Send a piece', 'A story, a poem, an essay, whatever you write. Type it or paste it into the <a href="'.e(Url::to('/submit')).'" class="font-bold text-red underline"><span lang="bn">“লেখা পাঠান”</span> (send your writing) form</a>.'],
        ['3', 'An editor reads it', 'You hear back by e-mail, usually within '.intdiv(Review::REPLY_DAYS_MIN, 7).' to '.intdiv(Review::REPLY_DAYS_MAX, 7).' weeks. Once it is published, your page is made.'],
        ['4', 'Set up your page', 'Six easy steps under <a href="'.e(Url::to('/account/profile')).'" class="font-bold text-red underline">"Profile" in your account</a>, one at a time.'],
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
    @include('partials.ghor-guide-style')
    <section class="mx-auto max-w-[760px] px-5 pb-16 pt-8" lang="en">
        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center justify-between gap-2 text-base text-ink2">
            <a href="{{ Url::to('/') }}" class="inline-flex min-h-11 items-center hover:text-red">← Hatpakha home</a>
            <a href="{{ Url::to('/lekhoker-pata') }}" lang="bn" hreflang="bn" class="inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-4 font-bold hover:text-red">বাংলায় পড়ুন</a>
        </nav>
        <div class="text-lg font-bold text-red">For writers</div>
        <h1 class="font-display text-4xl font-extrabold leading-tight sm:text-5xl" style="font-stretch: 80%">Your free author profile page: a little website of your own</h1>
        <p class="mt-3 font-serif text-lg leading-relaxed">When a piece of yours is published in Hatpakha (<span lang="bn">হাতপাখা</span>), a free page in your name is made for you. Hatpakha is a Bengali literary web magazine, published since 2012 (ISSN 2321-3035). We call the page the writer's home, <span lang="bn">লেখকের ঘর</span>: all your writing, your photo, a few words about you and your certificates in one place, at your own address.</p>

        <ul class="mt-6 grid gap-3 {{ $showCount ? 'sm:grid-cols-3' : 'sm:grid-cols-2' }}" data-facts>
            <li class="{{ $fact }} bg-peach-light"><span class="block font-display text-2xl font-extrabold sm:text-3xl">Free</span><span class="font-bold">No payment asked</span></li>
            <li class="{{ $fact }} bg-sky-tint"><span class="block font-display text-2xl font-extrabold sm:text-3xl">Automatic</span><span class="font-bold">Made when your first piece is out</span></li>
            @if ($showCount)<li class="{{ $fact }} bg-white"><span class="block font-display text-2xl font-extrabold sm:text-3xl">{{ number_format($writers) }}</span><span class="font-bold">writers already have one</span></li>@endif
        </ul>
        <div class="mt-5 flex flex-col gap-3 sm:flex-row">
            <a href="{{ Url::to('/submit') }}" class="flex h-14 items-center justify-center rounded-full bg-red px-8 text-lg font-bold text-white shadow-[3px_3px_0_#13212C]">Send your writing</a>
            <a href="#how" class="flex h-14 items-center justify-center rounded-full border-2 border-navy bg-white px-8 text-lg font-bold">How to get yours ↓</a>
        </div>

        <h2 id="how" class="mt-12 scroll-mt-20 font-display text-3xl font-extrabold">How to get yours: four steps</h2>
        <ol class="mt-4 space-y-3">
            @foreach ($steps as [$n, $t, $d])
                <li class="{{ $box }} flex gap-4"><span class="hp-gd-n hp-gd-big mt-1">{{ $n }}</span><div><b class="block font-display text-xl">{{ $t }}</b><p class="mt-1 font-serif text-lg leading-relaxed">{!! $d !!}</p></div></li>
            @endforeach
        </ol>

        <h2 class="mt-12 font-display text-3xl font-extrabold">What it looks like</h2>
        @include('partials.ghor-drawing', ['l' => $drawing])
        <ol class="mt-5 space-y-3">
            @foreach ($parts as [$n, $t, $d])
                <li class="flex gap-3"><span class="hp-gd-n mt-1">{{ $n }}</span><span class="font-serif text-lg leading-relaxed"><b class="font-sans">{{ $t }}.</b> {{ $d }}</span></li>
            @endforeach
        </ol>

        @if ($examples->isNotEmpty())
            <h2 class="mt-12 font-display text-3xl font-extrabold">See real author pages</h2>
            <p class="mt-2 font-serif text-lg">Pages set up by Hatpakha's own writers. Tap one to open it (the pages are in Bengali).</p>
            <ul class="mt-4 grid gap-3 sm:grid-cols-3" data-examples>
                @foreach ($examples as $a)
                    @php $latin = WriterHome::hasLatinName($a) ? WriterHome::latinName($a) : null; @endphp
                    <li>
                        <a href="{{ $a->url() }}" class="flex h-full gap-4 rounded-2xl border-2 border-navy bg-white p-4 shadow-[3px_3px_0_#13212C] hover:bg-peach-light sm:flex-col sm:gap-0">
                            <img src="{{ $a->avatar_path }}" alt="Photo of {{ $latin ?? $a->publicName() }}" width="80" height="80" loading="lazy" class="aspect-square w-20 flex-none rounded-full border-2 border-navy object-cover">
                            <span class="flex min-w-0 flex-1 flex-col">
                                <b class="font-display text-xl font-extrabold sm:mt-3" lang="bn">{{ $a->publicName() }}</b>
                                @if ($latin)<span class="text-ink2">{{ $latin }}</span>@endif
                                <span class="mt-1 line-clamp-3 font-hand text-xl leading-snug text-red" lang="bn">{{ $a->home_line }}</span>
                                <span class="mt-auto pt-3 font-bold underline">Open the page →</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif

        <h2 class="mt-12 font-display text-3xl font-extrabold">What is in the four sections</h2>
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach ($sections as [$t, $ps])
                <div class="{{ $box }}"><h3 class="font-display text-2xl font-extrabold text-red">{{ $t }}</h3>@foreach ($ps as $p)<p class="mt-1 font-serif text-lg leading-relaxed">{{ $p }}</p>@endforeach</div>
            @endforeach
        </div>

        <h2 class="mt-12 font-display text-3xl font-extrabold">What else you get</h2>
        <ul class="mt-4 divide-y-2 divide-rule overflow-hidden rounded-2xl border-2 border-navy bg-white sm:grid sm:grid-cols-2 sm:gap-px sm:divide-y-0 sm:bg-rule">
            @foreach ($extras as [$t, $d])
                <li class="bg-white p-4"><b class="block text-lg text-red">{{ $t }}</b><span class="font-serif text-lg leading-relaxed">{{ $d }}</span></li>
            @endforeach
        </ul>

        <div class="mt-10 rounded-2xl border-2 border-navy bg-peach-light p-5">
            <p class="text-xl font-bold">Send your first piece today. Your page is waiting.</p>
            <a href="{{ Url::to('/submit') }}" class="mt-4 flex h-14 items-center justify-center rounded-full bg-red px-8 text-lg font-bold text-white shadow-[3px_3px_0_#13212C] sm:inline-flex">Send your writing</a>
            <p class="mt-5 text-lg font-bold">Already published with us?</p>
            <a href="{{ Url::to('/account/profile') }}" class="mt-2 flex min-h-14 items-center justify-center rounded-full border-2 border-navy bg-white px-8 py-2 text-center text-lg font-bold sm:inline-flex">Set up my page</a>
        </div>

        <h2 class="mt-12 font-display text-3xl font-extrabold">Questions and answers</h2>
        <div class="mt-4 space-y-3">
            @foreach ($faq as [$q, $a])
                <details class="{{ $box }} hp-gd-faq" @if ($loop->first) open @endif>
                    <summary class="flex min-h-11 cursor-pointer items-start justify-between gap-3 font-display text-xl font-extrabold"><span>{{ $q }}</span><span class="hp-gd-plus text-3xl leading-none text-red" aria-hidden="true">+</span></summary>
                    <p class="mt-2 font-serif text-lg leading-relaxed">{{ $a }}</p>
                </details>
            @endforeach
        </div>
        <p class="mt-6"><a href="{{ Url::to('/category/english') }}" class="inline-flex min-h-11 items-center font-bold text-red underline">Read the pieces in our English section →</a></p>
        {{-- D490: the English Write door opens this page; the full rules are a Bengali page, and the link says so --}}
        <p class="mt-2"><a href="{{ Url::to('/submissions') }}" hreflang="bn" class="inline-flex min-h-11 items-center font-bold text-red underline" data-rules-bn>The rules for sending writing (page in Bengali) →</a></p>
    </section>
</x-layouts.app>
