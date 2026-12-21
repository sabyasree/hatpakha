{{-- D420: লেখকের আড্ডা, the writers-only room. Built for a phone and for older writers: one clear box to write in, big
     buttons, plain words, the newest talk first. No script is needed for anything here. --}}
@php
    use App\Support\Bn;
    use App\Support\Url;
    use App\Support\WritersRoom;
    $chip = 'flex min-h-11 flex-none items-center rounded-full border-2 border-navy px-4 font-bold';
    $oldTopic = old('topic', $topic ?? 'alap');
    $callBits = array_filter([
        $calls['issues'] ? Bn::num((string) $calls['issues']).'টি সামনের সংখ্যা' : null,
        $calls['contests'] ? Bn::num((string) $calls['contests']).'টি প্রতিযোগিতা' : null,
        $calls['kolom'] ? 'এ সপ্তাহের পাঠকের কলম' : null,
    ]);
@endphp
<x-layouts.app :seo="$seo">
    <section class="mx-auto max-w-[760px] px-5 pb-16 pt-6">
        <nav aria-label="অবস্থান"><a href="{{ Url::to('/adda') }}" class="inline-flex min-h-11 items-center text-lg font-bold text-sky-night hover:text-red">← হাতপাখা আড্ডা (সবার খোলা ঘর)</a></nav>
        <div class="font-hand text-2xl text-red">শুধু হাতপাখার লেখকদের জন্য</div>
        <h1 class="font-display text-4xl font-extrabold leading-tight sm:text-5xl" style="font-stretch: 80%">লেখকের আড্ডা</h1>
        <p class="mt-2 text-lg text-ink2">লেখকেরা এখানে একে অন্যের সঙ্গে কথা বলেন। যা লিখবেন, শুধু হাতপাখার লেখকেরা দেখবেন।</p>

        @if ($first)
            <div class="mt-5 rounded-3xl border-2 border-navy bg-peach-light p-5" data-adda-welcome>
                <h2 class="font-display text-2xl font-extrabold">স্বাগত! আড্ডায় আপনার প্রথম দিন</h2>
                <p class="mt-1 text-lg">নিচের বাক্সে নিজের পরিচয় দিয়ে দু’লাইন লিখে শুরু করতে পারেন: কী লেখেন, কোথা থেকে লেখেন। অন্যের কথার নিচে “উত্তর দিন” টিপলে উত্তর দেওয়া যায়।</p>
            </div>
        @endif

        @include('adda._flash')

        {{-- write --}}
        <div id="likhun" class="mt-5 scroll-mt-24 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] sm:p-5">
            @if ($left > 0)
                {{-- UX review: the talk comes first. The box is open on a first visit, in an empty room and after a mistake; otherwise one big button opens it. --}}
                <details class="group/write" @if ($first || $threads->isEmpty() || $errors->any() || old('body')) open @endif>
                <summary class="flex min-h-14 cursor-pointer list-none items-center justify-center gap-2 rounded-full bg-red px-8 text-xl font-bold text-white group-open/write:hidden [&::-webkit-details-marker]:hidden"><span aria-hidden="true">✎</span><span>নতুন কথা লিখুন</span></summary>
                <form method="POST" action="{{ Url::to('/adda/lekhok') }}">@csrf
                    <label for="adda-body" class="block font-display text-2xl font-extrabold">কী বলতে চান?</label>
                    <textarea id="adda-body" name="body" rows="4" maxlength="{{ WritersRoom::MAX }}" required class="mt-2 block w-full rounded-2xl border-2 border-navy bg-paper p-3 text-lg leading-relaxed" placeholder="এখানে লিখুন…">{{ old('body') }}</textarea>
                    <p class="mt-1 text-ink2">ছোট করে লিখুন: ৬০০ অক্ষর পর্যন্ত, মোটামুটি একশো শব্দ।</p>
                    <fieldset class="mt-3">
                        <legend class="text-lg font-bold">কথাটা কী নিয়ে?</legend>
                        <div class="mt-2 grid gap-2 sm:grid-cols-2">
                            @foreach (WritersRoom::TOPICS as $key => $name)
                                <label class="flex min-h-14 cursor-pointer items-center gap-2 rounded-2xl border-2 border-navy px-3 py-2 has-[:checked]:bg-sky-tint">
                                    <input type="radio" name="topic" value="{{ $key }}" @checked($oldTopic === $key) class="h-5 w-5 flex-none accent-red">
                                    <span class="leading-tight"><span class="block text-lg font-bold">{{ $name }}</span><span class="block text-base text-ink2">{{ WritersRoom::TOPIC_HINTS[$key] }}</span></span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    <button class="mt-4 flex min-h-14 w-full items-center justify-center rounded-full bg-red px-8 text-xl font-bold text-white sm:w-auto">আড্ডায় পাঠান</button>
                </form>
                <details class="group mt-3 border-t border-rule pt-2">
                    <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between font-bold text-sky-night [&::-webkit-details-marker]:hidden"><span class="underline">আড্ডার নিয়ম (পাঁচটি ছোট কথা)</span><span class="transition group-open:rotate-180" aria-hidden="true">▾</span></summary>
                    @include('adda._rules')
                </details>
                </details>
            @else
                <p class="text-lg font-bold">আজ পাঁচটা কথা শুরু করেছেন। কাল আবার লিখুন।</p>
                <p class="mt-1 text-lg text-ink2">অন্যদের কথায় উত্তর আজও দিতে পারেন।</p>
            @endif
        </div>

        {{-- the talk --}}
        <h2 id="kotha" class="mt-9 scroll-mt-24 font-display text-3xl font-extrabold">আড্ডার কথা</h2>
        <nav aria-label="বিষয় বেছে দেখুন" class="mt-3 flex flex-wrap items-center gap-2">
            <span class="w-full text-lg font-bold text-ink2 sm:w-auto">বেছে দেখুন:</span>
            <a href="{{ Url::to('/adda/lekhok') }}#kotha" @if (! $topic) aria-current="true" @endif class="{{ $chip }} {{ $topic ? 'bg-white' : 'bg-navy text-white' }}">সব</a>
            @foreach (WritersRoom::TOPICS as $key => $name)
                <a href="{{ Url::to('/adda/lekhok') }}?bishoy={{ $key }}#kotha" @if ($topic === $key) aria-current="true" @endif class="{{ $chip }} {{ $topic === $key ? 'bg-navy text-white' : 'bg-white' }}">{{ $name }}</a>
            @endforeach
        </nav>

        <ul class="mt-3 space-y-4">
            @forelse ($threads as $t)
                <li class="rounded-3xl border-2 border-navy bg-white p-4 sm:p-5" data-adda-thread="{{ $t->id }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0 flex-1">@include('adda._who', ['who' => $people[$t->user_id], 'at' => $t->created_at])</div>
                        <span class="flex flex-none flex-col items-end gap-1">
                            <span class="rounded-full bg-peach-light px-3 py-1 text-sm font-bold">{{ WritersRoom::TOPICS[$t->topic] ?? WritersRoom::TOPICS['alap'] }}</span>
                            @if ($t->status === 'shown' && $seenAt && $t->last_at && $t->last_at->gt($seenAt) && $t->replies_count > 0)<span class="rounded-full bg-red px-3 py-1 text-sm font-bold text-white">নতুন উত্তর</span>@endif
                        </span>
                    </div>
                    @include('adda._waiting', ['p' => $t])
                    <p class="mt-3 whitespace-pre-line break-words font-serif text-xl leading-relaxed">{{ mb_strlen($t->body) > 320 ? rtrim(mb_substr($t->body, 0, 300)).'…' : $t->body }}</p>
                    @if ($t->status === 'shown')
                        <a href="{{ $t->url() }}{{ $t->replies_count > 0 ? '' : '#uttor' }}" class="mt-4 flex min-h-12 w-full items-center justify-center gap-2 rounded-full bg-navy px-6 text-lg font-bold text-white hover:bg-sky-night sm:w-fit">
                            <span>{{ $t->replies_count > 0 ? Bn::num((string) $t->replies_count).'টি উত্তর পড়ুন' : 'উত্তর দিন' }}</span><span aria-hidden="true">›</span>
                        </a>
                    @else
                        <a href="{{ $t->url() }}" class="mt-4 flex min-h-12 w-full items-center justify-center gap-2 rounded-full border-2 border-navy px-6 text-lg font-bold hover:bg-peach-light sm:w-fit"><span>কথাটা খুলুন</span><span aria-hidden="true">›</span></a>
                    @endif
                </li>
            @empty
                <li class="rounded-3xl border-2 border-dashed border-navy bg-white p-6 text-center">
                    <p class="font-display text-2xl font-extrabold">{{ $topic ? 'এই বিষয়ে এখনও কেউ লেখেননি' : 'আড্ডা সবে খুলেছে' }}</p>
                    <p class="mt-1 text-lg text-ink2">প্রথম কথাটা আপনার হোক।</p>
                    <a href="#likhun" class="mx-auto mt-4 flex min-h-12 w-fit items-center rounded-full bg-navy px-6 text-lg font-bold text-white">উপরের বাক্সে লিখুন</a>
                </li>
            @endforelse
        </ul>

        @if ($threads->hasPages())
            <nav aria-label="আরও কথা" class="mt-6 flex items-center justify-between gap-3">
                @if ($threads->onFirstPage())<span></span>@else<a href="{{ $threads->previousPageUrl() }}#kotha" class="flex min-h-12 items-center rounded-full border-2 border-navy px-5 text-lg font-bold">‹ নতুন কথা</a>@endif
                @if ($threads->hasMorePages())<a href="{{ $threads->nextPageUrl() }}#kotha" class="flex min-h-12 items-center rounded-full border-2 border-navy px-5 text-lg font-bold">আগের কথা ›</a>@endif
            </nav>
        @endif

        {{-- what Hatpakha is asking for now --}}
        <a href="{{ Url::to('/lekhar-dak') }}" class="mt-9 flex items-center gap-3 rounded-2xl border-2 border-navy bg-sky-tint p-4 hover:bg-white" data-adda-calls>
            <span class="min-w-0 flex-1"><span class="block text-xl font-extrabold">লেখার ডাক</span><span class="block text-ink2">{{ $callBits ? 'এখন চলছে: '.implode(', ', $callBits) : 'হাতপাখা এখন কী লেখা খুঁজছে, দেখুন' }}</span></span>
            <span class="text-2xl" aria-hidden="true">›</span>
        </a>

        {{-- new this month --}}
        @if ($newWriters->isNotEmpty())
            <h2 class="mt-10 font-display text-3xl font-extrabold">এ মাসে নতুন লেখক</h2>
            <p class="mt-1 text-lg text-ink2">এ মাসে এঁদের প্রথম লেখা হাতপাখায় বেরিয়েছে। এঁদের লেখা পড়ে দেখুন।</p>
            <ul class="mt-3 grid gap-2 sm:grid-cols-2" data-adda-new>
                @foreach ($newWriters as $a)
                    <li><a href="{{ $a->url() }}" class="flex min-h-16 items-center gap-3 rounded-2xl border-2 border-navy bg-white p-3 hover:bg-peach-light">
                        @if ($a->avatar_path)
                            <img src="{{ $a->avatar_path }}" alt="" loading="lazy" class="h-12 w-12 flex-none rounded-full object-cover outline outline-2 outline-navy">
                        @else
                            <span class="flex h-12 w-12 flex-none items-center justify-center rounded-full bg-sky-tint font-display text-xl font-extrabold text-sky-night outline outline-2 outline-navy" aria-hidden="true">{{ $a->initial() }}</span>
                        @endif
                        <span class="min-w-0 flex-1 truncate text-lg font-bold">{{ $a->publicName() }}</span><span aria-hidden="true">›</span>
                    </a></li>
                @endforeach
            </ul>
        @endif

        <p class="mt-10 text-ink2">উত্তর এলে ই-মেলে জানাই। না চাইলে <a href="{{ Url::to('/account/settings') }}#letters" class="font-bold text-sky-night underline">সেটিংসে</a> বন্ধ করা যায়।</p>
    </section>
</x-layouts.app>
