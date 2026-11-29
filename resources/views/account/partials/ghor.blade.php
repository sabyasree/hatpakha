{{-- লেখকের ঘর সাজান (D337), the writer's side, on their profile. Owner, 2026-11-28: "make it very simple, users should
     not get confused". So: six numbered cards, one open at a time (the first one not done yet); each closed card says
     in one line what is set; each card has its own save button and saves only itself. (১) photo, names, a few lines
     (the profile form), (২) the line on top, tapped from one of their own published pieces, (৩) the three favourite
     pieces, (৪) day or night and the Bengali date, (৫) books and pieces published elsewhere (shown once an editor has
     looked), (৬) share: the address, the pictures, the visiting card, the লেখক-পরিচিতি. Works without JavaScript except
     the piece-to-lines switch and drawing the pictures (public/js/hp-ghor.js). --}}
@php
    use App\Support\Bn;
    use App\Support\Url;
    use App\Support\WriterHome;
    $mine = \App\Models\Post::published()->whereHas('authors', fn ($q) => $q->whereKey($author->id))->with('section')->latest('published_at')->limit(80)->get(['posts.id', 'posts.title', 'posts.body_html', 'posts.published_at', 'posts.section_id']);
    $chosenPiece = $mine->firstWhere('id', (int) old('home_line_post_id', $author->home_line_post_id)) ?? $author->pinnedPosts()->first() ?? $mine->first();
    $lines = $chosenPiece ? WriterHome::lines($chosenPiece) : [];
    $current = (string) $author->home_line;
    $look = $author->home_look === 'night' ? 'night' : 'day';
    $books = $author->books()->orderBy('sort')->orderByDesc('year')->get();
    $elsewhere = $author->elsewhere()->orderByDesc('year')->get();
    $status = ['pending' => ['সম্পাদক দেখবেন', 'bg-peach-light text-navy'], 'approved' => ['ঘরে দেখাচ্ছে', 'bg-sky-tint text-sky-night'], 'rejected' => ['দেখানো হচ্ছে না', 'bg-white text-ink2 border border-rule']];
    $box = 'rounded-xl border-2 border-navy bg-white';
    $gin = 'mt-1 block min-h-12 w-full rounded-xl border-2 border-navy bg-white px-4 text-lg';
    $pinCount = count(array_filter((array) $author->pinned_post_ids));
    $short = preg_replace('~^https?://~', '', $author->shortUrl());

    // what each step says when closed, and whether it is done
    $missing = array_filter([$author->avatar_path ? null : __('ছবি'), filled($author->bio) ? null : __('নিজের কথা')]);
    $done = [
        1 => ! $missing,
        2 => $current !== '',
        3 => $pinCount > 0,
        4 => true,
        5 => $books->isNotEmpty() || $elsewhere->isNotEmpty(),
    ];
    // open: the step with an error, else the first of ১-৩ not done yet; the rest stay closed
    $errorStep = match (true) {
        $errors->hasAny(['name_bn', 'name', 'bio', 'avatar', 'city', 'website', 'facebook', 'instagram', 'cover']) && ! old('magazine') && ! old('publisher') => 1,
        $errors->has('home_line') => 2,
        $errors->has('pins') => 3,
        $errors->hasAny(['title', 'isbn', 'links', 'link', 'magazine', 'year', 'place', 'kind', 'publisher']) => 5,
        default => null,
    };
    $openStep = $errorStep ?? collect([1, 2, 3])->first(fn ($i) => ! $done[$i]);
@endphp
<section id="ghor" class="max-w-xl scroll-mt-24" aria-labelledby="ghor-h" data-ghor>
    <h2 id="ghor-h" class="font-display text-3xl font-extrabold">{{ __('লেখকের ঘর সাজান') }}</h2>
    <p class="mt-1 text-lg text-ink2">{{ __('একটা একটা করে। যেটা টিপবেন সেটা খুলবে; সেভ করে পরেরটায় যান। যা ইচ্ছে, পরে বদলানো যায়।') }}</p>
    <a href="{{ $author->url() }}" class="mt-3 flex min-h-14 items-center justify-between gap-3 rounded-xl bg-navy px-4 py-2 font-bold text-white">
        <span>{{ __('আমার ঘর দেখুন') }}<span class="block break-words text-base font-medium" lang="en">{!! str_replace('/@', '/<wbr>@', e($short)) !!}</span></span><span aria-hidden="true">›</span></a>
</section>

{{-- ১. photo, names, a few lines --}}
<x-ghor-step id="ghor-porichoy" n="১" :title="__('ছবি, নাম আর নিজের কথা')" :done="$done[1]" :open="$openStep === 1"
    :status="$done[1] ? __('দেওয়া আছে') : __('বাকি: :what', ['what' => implode(', ', $missing)])">
    <p class="text-ink2">{{ __('পাঠকেরা আপনার ঘরে আর প্রতিটি লেখার নিচে এগুলো দেখেন।') }}</p>
    @include('account.partials.profile-form')
</x-ghor-step>

{{-- ২. the line on top --}}
<x-ghor-step id="ghor-line" n="২" :title="__('ঘরের ওপরে আপনার একটা লাইন')" :done="$done[2]" :open="$openStep === 2"
    :status="$done[2] ? '“'.\Illuminate\Support\Str::limit($current, 46).'”' : __('এখনো বাছা হয়নি')">
    <p class="text-lg">{{ __('নিজের একটা লেখা বাছুন, তারপর তার যে লাইনটা সবচেয়ে প্রিয়, সেটা টিপুন। ঘরের একদম ওপরে বড় করে থাকবে।') }}</p>
    @error('home_line')<p class="mt-3 font-bold text-red" role="alert">{{ $message }}</p>@enderror
    <form method="POST" action="{{ Url::to('/account/home') }}" class="mt-3">
        @csrf
        <label class="block"><span class="text-lg font-bold">{{ __('কোন লেখা থেকে') }}</span>
            <select name="home_line_post_id" class="{{ $gin }}" data-ghor-piece data-lines-url="{{ Url::to('/account/home/lines') }}">
                @foreach ($mine as $p)<option value="{{ $p->id }}" @selected($chosenPiece?->id === $p->id)>{{ $p->title }} ({{ $p->section?->name_bn }})</option>@endforeach
            </select></label>
        <p class="mt-4 text-lg font-bold">{{ __('লাইনটা টিপুন') }}</p>
        <div class="mt-1 max-h-[26rem] divide-y divide-rule overflow-y-auto {{ $box }}" data-ghor-lines role="radiogroup" aria-label="{{ __('লাইন বাছুন') }}">
            @foreach ($lines as $l)
                <label class="flex min-h-12 cursor-pointer items-start gap-3 px-4 py-3 has-[:checked]:bg-peach-light">
                    <input type="radio" name="home_line" value="{{ $l }}" @checked(WriterHome::norm($l) === WriterHome::norm($current)) class="mt-1.5 h-5 w-5 flex-none accent-red">
                    <span class="font-serif text-lg leading-relaxed">{{ $l }}</span>
                </label>
            @endforeach
        </div>
        <button class="mt-4 h-14 w-full rounded-full bg-red text-lg font-bold text-white shadow-[3px_3px_0_#13212C]">{{ __('এই লাইনটা রাখুন') }}</button>
        <details class="mt-4" @if (old('home_line') === '__own') open @endif>
            <summary class="inline-flex min-h-11 cursor-pointer items-center text-base font-bold text-sky-night underline underline-offset-4">{{ __('তালিকায় লাইনটা ঠিক মতো নেই? নিজে লিখে দিন') }}</summary>
            <label class="mt-2 flex items-start gap-3"><input type="radio" name="home_line" value="__own" class="mt-4 h-5 w-5 accent-red">
                <span class="flex-1"><textarea name="home_line_own" rows="2" maxlength="{{ WriterHome::LINE_MAX }}" class="block w-full rounded-xl border-2 border-navy bg-white p-3 text-lg">{{ old('home_line_own') }}</textarea>
                    <span class="mt-1 block text-base text-ink2">{{ __('ওপরে বাছা লেখায় যেমন আছে, ঠিক তেমন লিখুন। তারপর “এই লাইনটা রাখুন” টিপুন।') }}</span></span></label>
        </details>
        @if ($current !== '')
            <label class="mt-1 flex min-h-11 items-center gap-3 text-base text-ink2"><input type="radio" name="home_line" value="__none" class="h-5 w-5 accent-red"> {{ __('কোনো লাইন দেখাবেন না') }}</label>
        @endif
    </form>
</x-ghor-step>

{{-- ৩. the three favourite pieces --}}
<x-ghor-step id="pins" n="৩" :title="__('নির্বাচিত লেখা: প্রিয় তিনটি')" :done="$done[3]" :open="$openStep === 3"
    :status="$done[3] ? __(':nটি বাছা আছে', ['n' => Bn::num((string) $pinCount)]) : __('এখনো বাছা হয়নি')">
    @include('account.partials.pins', ['author' => $author, 'bare' => true])
</x-ghor-step>

{{-- ৪. day or night, the Bengali date --}}
<x-ghor-step id="ghor-look" n="৪" :title="__('দেখতে কেমন হবে')" :done="true" :open="false"
    :status="__(WriterHome::LOOKS[$look]).' · '.($author->bangla_date ? __('বাংলা তারিখ: :c', ['c' => __(WriterHome::CALENDARS[$author->bangla_date])]) : __('বাংলা তারিখ নেই'))">
    <form method="POST" action="{{ Url::to('/account/home') }}">
        @csrf
        <fieldset>
            <legend class="text-lg font-bold">{{ __('রং') }}</legend>
            <div class="mt-2 grid grid-cols-2 gap-3">
                @foreach (WriterHome::LOOKS as $k => $name)
                    <label class="flex cursor-pointer flex-col overflow-hidden rounded-xl border-2 border-navy bg-white text-center has-[:checked]:border-4 has-[:checked]:border-red">
                        <input type="radio" name="home_look" value="{{ $k }}" @checked($look === $k) class="peer sr-only">
                        <span class="block h-10 {{ $k === 'night' ? 'bg-navy' : 'bg-peach-light' }}" aria-hidden="true"></span>
                        <span class="whitespace-nowrap px-2 pt-2 text-lg font-extrabold">{{ __($name) }}</span>
                        <span class="invisible min-h-9 px-2 pb-2 text-base font-bold text-red peer-checked:visible">✓ {{ __('এটা বাছা আছে') }}</span></label>
                @endforeach
            </div>
        </fieldset>
        <fieldset class="mt-5">
            <legend class="text-lg font-bold">{{ __('ইংরেজি তারিখের পাশে বাংলা তারিখ') }}</legend>
            <div class="mt-2 grid grid-cols-3 gap-2">
                @foreach (WriterHome::CALENDARS + ['none' => 'দেখাবেন না'] as $k => $name)
                    <label class="flex min-h-14 cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-navy bg-white p-2 text-center font-bold leading-snug has-[:checked]:border-4 has-[:checked]:border-red">
                        <input type="radio" name="bangla_date" value="{{ $k }}" @checked(($author->bangla_date ?? 'none') === $k) class="peer sr-only">
                        {{ __($name) }}<span class="hidden text-red peer-checked:block" aria-hidden="true">✓</span></label>
                @endforeach
            </div>
            <p class="mt-2 text-base text-ink2">{{ __('পশ্চিমবঙ্গের তারিখ শুধু সেই দিনগুলোর দেখায়, যা ছাপা পঞ্জিকার সঙ্গে মিলিয়ে দেখা হয়েছে।') }}</p>
        </fieldset>
        <button class="mt-5 h-14 w-full rounded-full bg-red text-lg font-bold text-white shadow-[3px_3px_0_#13212C]">{{ __('সেভ করুন') }}</button>
    </form>
</x-ghor-step>

{{-- ৫. books and pieces published elsewhere --}}
<x-ghor-step id="ghor-boi" n="৫" :title="__('আপনার বই আর অন্য পত্রিকার লেখা')" :done="$done[5]" :open="$openStep === 5"
    :status="$done[5] ? __(':b বই, :e অন্য জায়গার লেখা', ['b' => Bn::num((string) $books->count()).'টি', 'e' => Bn::num((string) $elsewhere->count()).'টি']) : __('ইচ্ছে হলে')">
    <p class="text-ink2">{{ __('যা দেবেন, সম্পাদক একবার মিলিয়ে দেখার পর ঘরে দেখাবে।') }}</p>

    <h3 id="boi" class="mt-4 scroll-mt-24 text-xl font-extrabold">{{ __('ছাপা বই') }}</h3>
    @error('isbn')<p class="mt-2 font-bold text-red" role="alert">{{ $message }}</p>@enderror
    @error('links')<p class="mt-2 font-bold text-red" role="alert">{{ $message }}</p>@enderror
    @foreach ($books as $b)
        <details class="mt-2 {{ $box }}">
            <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-3 px-4 py-2 [&::-webkit-details-marker]:hidden">
                <span class="font-bold">{{ $b->title }} <span class="font-normal text-ink2">{{ $b->year ? '· '.Bn::num((string) $b->year) : '' }}</span></span>
                <span class="flex-none rounded-full px-3 py-1 text-base font-bold {{ $status[$b->status][1] }}">{{ __($status[$b->status][0]) }}</span></summary>
            <div class="border-t-2 border-rule p-4">
                @include('account.partials.book-form', ['book' => $b])
                <form method="POST" action="{{ Url::to('/account/books/'.$b->id.'/delete') }}" class="mt-3">@csrf
                    <button class="min-h-11 font-bold text-red underline">{{ __('বইটি সরিয়ে দিন') }}</button></form>
            </div>
        </details>
    @endforeach
    <details class="mt-2 rounded-xl border-2 border-dashed border-navy bg-white" @if ($errors->hasAny(['title', 'isbn', 'links', 'cover', 'publisher']) && ! old('magazine')) open @endif>
        <summary class="flex min-h-14 cursor-pointer list-none items-center px-4 text-lg font-bold [&::-webkit-details-marker]:hidden">+ {{ __('একটা বই যোগ করুন') }}</summary>
        <div class="border-t-2 border-rule p-4">@include('account.partials.book-form', ['book' => null])</div>
    </details>

    <h3 id="onyotro" class="mt-6 scroll-mt-24 text-xl font-extrabold">{{ __('অন্য পত্রিকা বা সংকলনে বেরোনো লেখা') }}</h3>
    @error('link')<p class="mt-2 font-bold text-red" role="alert">{{ $message }}</p>@enderror
    @foreach ($elsewhere as $e)
        <details class="mt-2 {{ $box }}">
            <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-3 px-4 py-2 [&::-webkit-details-marker]:hidden">
                <span class="font-bold">“{{ $e->title }}” <span class="font-normal text-ink2">· {{ $e->magazine }}</span></span>
                <span class="flex-none rounded-full px-3 py-1 text-base font-bold {{ $status[$e->status][1] }}">{{ __($status[$e->status][0]) }}</span></summary>
            <div class="border-t-2 border-rule p-4">
                @include('account.partials.elsewhere-form', ['item' => $e])
                <form method="POST" action="{{ Url::to('/account/elsewhere/'.$e->id.'/delete') }}" class="mt-3">@csrf
                    <button class="min-h-11 font-bold text-red underline">{{ __('সরিয়ে দিন') }}</button></form>
            </div>
        </details>
    @endforeach
    <details class="mt-2 rounded-xl border-2 border-dashed border-navy bg-white" @if (old('magazine')) open @endif>
        <summary class="flex min-h-14 cursor-pointer list-none items-center px-4 text-lg font-bold [&::-webkit-details-marker]:hidden">+ {{ __('একটা লেখা যোগ করুন') }}</summary>
        <div class="border-t-2 border-rule p-4">@include('account.partials.elsewhere-form', ['item' => null])</div>
    </details>
</x-ghor-step>

{{-- ৬. share --}}
<x-ghor-step id="ghor-share" n="৬" :title="__('সবাইকে জানান')" :done="false" :open="false" :status="__('ঠিকানা, ছবি, ভিজিটিং কার্ড, লেখক-পরিচিতি')">
    <p class="text-lg font-bold">{{ __('আপনার ঘরের ঠিকানা') }}</p>
    <div class="mt-1 flex flex-wrap items-center gap-2 rounded-xl border-2 border-dashed border-peach-deep bg-white p-3">
        <span class="min-w-0 flex-1 break-words text-lg font-bold" lang="en">{!! str_replace('/@', '/<wbr>@', e($short)) !!}</span>
        <button type="button" class="min-h-12 rounded-full border-2 border-navy px-4 font-bold" data-copy="{{ $author->shortUrl() }}" data-done="{{ __('কপি হল') }}">{{ __('কপি করুন') }}</button>
    </div>
    <p class="mt-5 text-lg font-bold">{{ __('শেয়ারের ছবি') }}</p>
    <p class="text-base text-ink2">{{ __('আপনার লাইন, নাম আর ঠিকানা দিয়ে ফোনেই তৈরি হয়। টিপলেই ছবি পাবেন।') }}</p>
    @if ($current === '')<p class="mt-1 text-base font-bold text-red">{{ __('আগে ২ নম্বর ধাপে একটা লাইন বেছে নিন।') }}</p>@endif
    <div class="mt-2 grid gap-2" data-ghor-draw data-line="{{ $current }}" data-name="{{ $author->publicName() }}"
        data-sub="{{ __('হাতপাখায় আমার ঘর') }}" data-url="{{ $short }}" data-logo="{{ asset('images/logo-wordmark.png') }}" data-file="{{ $author->slug }}" data-qr="{{ implode(',', WriterHome::qrRows($author->url())) }}">
        <button type="button" class="min-h-14 rounded-xl border-2 border-navy bg-white px-4 text-left text-lg font-bold" data-draw="story">{{ __('স্ট্যাটাস বা স্টোরির লম্বা ছবি') }}</button>
        <button type="button" class="min-h-14 rounded-xl border-2 border-navy bg-white px-4 text-left text-lg font-bold" data-draw="square">{{ __('ফেসবুক পোস্টের চৌকো ছবি') }}</button>
    </div>
    <p class="mt-5 text-lg font-bold">{{ __('ছাপার জন্য') }}</p>
    <div class="mt-2 grid gap-2">
        <a href="{{ Url::to('/lekhok-porichiti/'.rawurlencode($author->slug).'/card') }}" class="flex min-h-14 items-center justify-between gap-3 rounded-xl border-2 border-navy bg-white px-4 py-2 font-bold">
            <span>{{ __('ভিজিটিং কার্ড') }}<span class="block text-base font-medium text-ink2">{{ __('এক পাতায় দশটা, পেছনে ঘরের QR কোড') }}</span></span><span aria-hidden="true">›</span></a>
        <a href="{{ Url::to('/lekhok-porichiti/'.rawurlencode($author->slug)) }}" class="flex min-h-14 items-center justify-between gap-3 rounded-xl border-2 border-navy bg-white px-4 py-2 font-bold">
            <span>{{ __('লেখক-পরিচিতি (PDF)') }}<span class="block text-base font-medium text-ink2">{{ __('আপনার সব প্রকাশিত লেখা, শংসাপত্র আর সম্মান এক পাতায়।') }}</span></span><span aria-hidden="true">›</span></a>
    </div>
</x-ghor-step>
<script src="{{ asset('js/hp-ghor.js') }}?v=2" defer></script>
