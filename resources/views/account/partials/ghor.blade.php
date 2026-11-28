{{-- লেখকের ঘর (D337), the writer's side, on their profile: (১) their own line, tapped from one of their own published
     pieces (or typed, still checked word for word), (২) photo, English name and place are in the form above, (৩) day
     or night; the Bengali calendar for dates; the share pictures and the visiting card; their books and pieces
     published elsewhere (shown once an editor has looked). Works without JavaScript except the piece-to-lines switch
     and drawing the pictures (public/js/hp-ghor.js). --}}
@php
    use App\Support\Url;
    use App\Support\WriterHome;
    $mine = \App\Models\Post::published()->whereHas('authors', fn ($q) => $q->whereKey($author->id))->with('section')->latest('published_at')->limit(80)->get(['posts.id', 'posts.title', 'posts.body_html', 'posts.published_at', 'posts.section_id']);
    $chosenPiece = $mine->firstWhere('id', (int) old('home_line_post_id', $author->home_line_post_id)) ?? $author->pinnedPosts()->first() ?? $mine->first();
    $lines = $chosenPiece ? WriterHome::lines($chosenPiece) : [];
    $current = (string) $author->home_line;
    $look = $author->home_look === 'night' ? 'night' : 'day';
    $box = 'rounded-xl border-2 border-navy bg-white';
    $books = $author->books()->orderBy('sort')->orderByDesc('year')->get();
    $elsewhere = $author->elsewhere()->orderByDesc('year')->get();
    $status = ['pending' => ['দেখা বাকি', 'bg-peach-light text-navy'], 'approved' => ['ঘরে দেখাচ্ছে', 'bg-sky-tint text-sky-night'], 'rejected' => ['দেখানো হচ্ছে না', 'bg-white text-ink2 border border-rule']];
    $in = 'mt-1 block min-h-12 w-full rounded-xl border-2 border-navy bg-white px-4 text-lg';
@endphp
@if ($mine->isNotEmpty())
<section id="ghor" class="mt-10 max-w-xl scroll-mt-24" aria-labelledby="ghor-h" data-ghor>
    <h2 id="ghor-h" class="font-display text-3xl font-extrabold">{{ __('লেখকের ঘর সাজান') }}</h2>
    <p class="mt-1 text-lg text-ink2">{{ __('তিনটে ধাপ, দু-মিনিট। বাকিটা হাতপাখার খাতা থেকে নিজে নিজে।') }}</p>
    <div class="mt-3 flex flex-wrap items-center gap-2 rounded-xl border-2 border-dashed border-peach-deep bg-white p-3">
        <span class="min-w-0 flex-1 break-all font-bold" lang="en">{{ preg_replace('~^https?://~', '', $author->shortUrl()) }}</span>
        <button type="button" class="min-h-11 rounded-full border-2 border-navy px-4 font-bold" data-copy="{{ $author->shortUrl() }}" data-done="{{ __('কপি হল') }}">{{ __('ঠিকানা কপি') }}</button>
        <a href="{{ $author->url() }}" class="flex min-h-11 items-center rounded-full bg-navy px-4 font-bold text-white">{{ __('ঘর দেখুন') }}</a>
    </div>

    @error('home_line')<p class="mt-3 font-bold text-red" role="alert">{{ $message }}</p>@enderror
    <form method="POST" action="{{ Url::to('/account/home') }}" class="mt-4">
        @csrf
        {{-- ১. the line --}}
        <fieldset class="mt-2">
            <legend class="flex items-baseline gap-3"><span class="font-hand text-3xl text-red">১</span><span class="text-xl font-extrabold">{{ __('নিজের একটা লাইন') }}</span></legend>
            <p class="mt-1 text-ink2">{{ __('যে লাইনটা টিপবেন, সেটা আপনার ঘরের একদম ওপরে বড় করে থাকবে।') }}</p>
            <label class="mt-3 block"><span class="font-bold">{{ __('কোন লেখা থেকে') }}</span>
                <select name="home_line_post_id" class="{{ $in }}" data-ghor-piece data-lines-url="{{ Url::to('/account/home/lines') }}">
                    @foreach ($mine as $p)<option value="{{ $p->id }}" @selected($chosenPiece?->id === $p->id)>{{ $p->title }} ({{ $p->section?->name_bn }})</option>@endforeach
                </select></label>
            <label class="mt-3 block"><span class="sr-only">{{ __('লেখার মধ্যে খুঁজুন') }}</span>
                <input type="search" class="{{ $in }}" placeholder="{{ __('লেখার মধ্যে খুঁজুন…') }}" data-ghor-search></label>
            <div class="mt-3 max-h-[26rem] divide-y divide-rule overflow-y-auto {{ $box }}" data-ghor-lines role="radiogroup" aria-label="{{ __('লাইন বাছুন') }}">
                @foreach ($lines as $l)
                    <label class="flex min-h-12 cursor-pointer items-start gap-3 px-4 py-3 has-[:checked]:bg-peach-light">
                        <input type="radio" name="home_line" value="{{ $l }}" @checked(WriterHome::norm($l) === WriterHome::norm($current)) class="mt-1.5 h-5 w-5 flex-none accent-red">
                        <span class="font-serif text-lg leading-relaxed">{{ $l }}</span>
                    </label>
                @endforeach
            </div>
            <details class="mt-3" @if (old('home_line') === '__own') open @endif>
                <summary class="inline-flex min-h-11 cursor-pointer items-center font-bold underline underline-offset-4">{{ __('লাইনটা নিজে লিখে দিন') }}</summary>
                <label class="mt-2 flex items-start gap-3"><input type="radio" name="home_line" value="__own" class="mt-4 h-5 w-5 accent-red">
                    <span class="flex-1"><textarea name="home_line_own" rows="2" maxlength="300" class="block w-full rounded-xl border-2 border-navy bg-white p-3 text-lg">{{ old('home_line_own') }}</textarea>
                        <span class="mt-1 block text-sm text-ink2">{{ __('বাছা লেখায় হুবহু থাকতে হবে।') }}</span></span></label>
            </details>
            @if ($current !== '')
                <label class="mt-2 flex min-h-11 items-center gap-3 text-ink2"><input type="radio" name="home_line" value="__none" class="h-5 w-5 accent-red"> {{ __('কোনো লাইন দেখাবেন না') }}</label>
            @endif
        </fieldset>

        {{-- ২. photo, English name, place: in the form above --}}
        <div class="mt-6 flex items-baseline gap-3"><span class="font-hand text-3xl text-red">২</span><span class="text-xl font-extrabold">{{ __('ছবি আর পরিচয়') }}</span></div>
        <p class="mt-1 text-ink2">{{ __('ছবি, ইংরেজিতে নাম আর কোথায় থাকেন, এই পাতার ওপরের অংশে দিন।') }} <a href="#top" class="font-bold underline">{{ __('ওপরে যান') }}</a></p>

        {{-- ৩. day or night --}}
        <fieldset class="mt-6">
            <legend class="flex items-baseline gap-3"><span class="font-hand text-3xl text-red">৩</span><span class="text-xl font-extrabold">{{ __('দিন না রাত?') }}</span></legend>
            <div class="mt-3 grid grid-cols-2 gap-3">
                @foreach (WriterHome::LOOKS as $k => $name)
                    <label class="flex min-h-16 cursor-pointer items-center justify-center gap-2 border-2 border-navy p-3 text-center font-extrabold has-[:checked]:outline has-[:checked]:outline-4 has-[:checked]:outline-offset-2 has-[:checked]:outline-red {{ $k === 'night' ? 'bg-navy text-white' : 'bg-peach-light' }}">
                        <input type="radio" name="home_look" value="{{ $k }}" @checked($look === $k) class="h-5 w-5 accent-red"> {{ __($name) }}</label>
                @endforeach
            </div>
        </fieldset>

        <fieldset class="mt-6">
            <legend class="text-xl font-extrabold">{{ __('বাংলা তারিখ') }}</legend>
            <p class="mt-1 text-ink2">{{ __('ঘরে ইংরেজি তারিখের পাশে বাংলা তারিখও দেখাতে চান?') }}</p>
            <div class="mt-3 grid grid-cols-3 gap-2">
                @foreach (WriterHome::CALENDARS + ['none' => 'দেখাবেন না'] as $k => $name)
                    <label class="flex min-h-14 cursor-pointer items-center justify-center gap-2 border-2 border-navy bg-white p-2 text-center font-bold has-[:checked]:bg-navy has-[:checked]:text-white">
                        <input type="radio" name="bangla_date" value="{{ $k }}" @checked(($author->bangla_date ?? 'none') === $k) class="sr-only"> {{ __($name) }}</label>
                @endforeach
            </div>
            <p class="mt-2 text-sm text-ink2">{{ __('পশ্চিমবঙ্গের তারিখ শুধু সেই দিনগুলোর দেখায়, যা ছাপা পঞ্জিকার সঙ্গে মিলিয়ে দেখা হয়েছে।') }}</p>
        </fieldset>

        <button class="mt-6 h-14 w-full rounded-full bg-red text-lg font-bold text-white shadow-[3px_3px_0_#13212C]">{{ __('সেভ করে ঘর দেখুন') }}</button>
    </form>

    {{-- the pictures to share and the card --}}
    <h3 class="mt-10 font-display text-2xl font-extrabold">{{ __('শেয়ারের ছবি আর কার্ড') }}</h3>
    <p class="mt-1 text-ink2">{{ __('আপনার লাইন, নাম আর ঘরের ঠিকানা দিয়ে, ফোনেই তৈরি হয়।') }}</p>
    <div class="mt-3 grid gap-2 sm:grid-cols-3" data-ghor-draw data-line="{{ $current }}" data-name="{{ $author->publicName() }}"
        data-sub="{{ __('হাতপাখায় আমার ঘর') }}" data-url="{{ preg_replace('~^https?://~', '', $author->shortUrl()) }}" data-logo="{{ asset('images/logo-wordmark.png') }}" data-file="{{ $author->slug }}" data-qr="{{ implode(',', WriterHome::qrRows($author->url())) }}">
        <button type="button" class="min-h-12 rounded-full border-2 border-navy bg-white px-4 font-bold" data-draw="story">{{ __('স্টোরি ছবি (৯:১৬)') }}</button>
        <button type="button" class="min-h-12 rounded-full border-2 border-navy bg-white px-4 font-bold" data-draw="square">{{ __('চৌকো ছবি (১:১)') }}</button>
        <a href="{{ Url::to('/lekhok-porichiti/'.rawurlencode($author->slug).'/card') }}" class="flex min-h-12 items-center justify-center rounded-full border-2 border-navy bg-white px-4 font-bold">{{ __('ভিজিটিং কার্ড') }}</a>
    </div>
    @if ($current === '')<p class="mt-2 text-sm text-ink2">{{ __('ছবিতে আপনার লাইন থাকে; আগে ওপরে একটা লাইন বেছে নিন।') }}</p>@endif
</section>

{{-- আমার বই --}}
<section id="boi" class="mt-10 max-w-xl scroll-mt-24" aria-labelledby="boi-h">
    <h2 id="boi-h" class="font-display text-2xl font-extrabold">{{ __('আমার বই') }}</h2>
    <p class="mt-1 text-ink2">{{ __('আপনার ছাপা বই। সম্পাদক লিংক মিলিয়ে দেখলেই ঘরে দেখাবে।') }}</p>
    @error('isbn')<p class="mt-2 font-bold text-red" role="alert">{{ $message }}</p>@enderror
    @error('links')<p class="mt-2 font-bold text-red" role="alert">{{ $message }}</p>@enderror
    @foreach ($books as $b)
        <details class="mt-3 {{ $box }}">
            <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-3 px-4 py-2">
                <span class="font-bold">{{ $b->title }} <span class="font-normal text-ink2">{{ $b->year ? '· '.\App\Support\Bn::num((string) $b->year) : '' }}</span></span>
                <span class="rounded-full px-3 py-1 text-sm font-bold {{ $status[$b->status][1] }}">{{ __($status[$b->status][0]) }}</span></summary>
            <div class="border-t-2 border-rule p-4">
                @include('account.partials.book-form', ['book' => $b])
                <form method="POST" action="{{ Url::to('/account/books/'.$b->id.'/delete') }}" class="mt-3">@csrf
                    <button class="min-h-11 font-bold text-red underline">{{ __('বইটি সরিয়ে দিন') }}</button></form>
            </div>
        </details>
    @endforeach
    <details class="mt-3 rounded-xl border-2 border-dashed border-navy bg-white" @if ($errors->hasAny(['title', 'isbn', 'links', 'cover']) && ! old('magazine')) open @endif>
        <summary class="flex min-h-14 cursor-pointer list-none items-center px-4 font-bold">+ {{ __('বই যোগ করুন') }}</summary>
        <div class="border-t-2 border-rule p-4">@include('account.partials.book-form', ['book' => null])</div>
    </details>
</section>

{{-- অন্যত্র প্রকাশিত --}}
<section id="onyotro" class="mt-10 max-w-xl scroll-mt-24" aria-labelledby="onyotro-h">
    <h2 id="onyotro-h" class="font-display text-2xl font-extrabold">{{ __('অন্যত্র প্রকাশিত') }}</h2>
    <p class="mt-1 text-ink2">{{ __('অন্য পত্রিকা, কাগজ বা সংকলনে বেরোনো লেখা। সম্পাদক লিংক মিলিয়ে দেখলেই ঘরে দেখাবে।') }}</p>
    @error('link')<p class="mt-2 font-bold text-red" role="alert">{{ $message }}</p>@enderror
    @foreach ($elsewhere as $e)
        <details class="mt-3 {{ $box }}">
            <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-3 px-4 py-2">
                <span class="font-bold">“{{ $e->title }}” <span class="font-normal text-ink2">· {{ $e->magazine }}</span></span>
                <span class="rounded-full px-3 py-1 text-sm font-bold {{ $status[$e->status][1] }}">{{ __($status[$e->status][0]) }}</span></summary>
            <div class="border-t-2 border-rule p-4">
                @include('account.partials.elsewhere-form', ['item' => $e])
                <form method="POST" action="{{ Url::to('/account/elsewhere/'.$e->id.'/delete') }}" class="mt-3">@csrf
                    <button class="min-h-11 font-bold text-red underline">{{ __('সরিয়ে দিন') }}</button></form>
            </div>
        </details>
    @endforeach
    <details class="mt-3 rounded-xl border-2 border-dashed border-navy bg-white" @if (old('magazine')) open @endif>
        <summary class="flex min-h-14 cursor-pointer list-none items-center px-4 font-bold">+ {{ __('লেখা যোগ করুন') }}</summary>
        <div class="border-t-2 border-rule p-4">@include('account.partials.elsewhere-form', ['item' => null])</div>
    </details>
</section>
<script src="{{ asset('js/hp-ghor.js') }}?v=1" defer></script>
@endif
