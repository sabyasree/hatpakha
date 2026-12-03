{{-- 2026-12-02 (outside review: "বাংলা ধাঁধা উত্তর সহ" is searched for): the riddles of days that are over, each answer behind
     a tap (works without JavaScript). Today's riddle is a game, so its answer is never here. Ads between groups, never
     inside a riddle (D361). --}}
@php
    use App\Support\Bn;
    use App\Support\Url;
@endphp
<x-layouts.app :seo="$seo">
    <section class="mx-auto max-w-[640px] px-5 pb-12 pt-6">
        @include('partials.game-nav', ['on' => 'hub'])
        <p class="font-hand text-2xl text-red">ভাবুন, তারপর দেখুন</p>
        <h1 class="font-display text-4xl font-extrabold leading-tight">বাংলা ধাঁধা, উত্তর সহ</h1>
        <p class="mt-2 text-lg text-ink2">হাতপাখার রোজকার ধাঁধা থেকে {{ Bn::num((string) count($rows)) }}টি, নতুন আগে। আগে নিজে ভাবুন, বাড়ির সবাইকে জিজ্ঞেস করুন, তারপর “উত্তর দেখুন” টিপুন।</p>
        <a href="{{ Url::to('/khela/dhadha') }}" class="mt-4 flex min-h-12 items-center justify-center rounded-full bg-red px-6 text-center text-lg font-bold text-white shadow-[3px_3px_0_#13212C]">আজকের ধাঁধা খেলুন</a>

        <ol class="mt-8 grid gap-4">
            @foreach ($rows as $r)
                @if ($loop->iteration === 9 && $loop->remaining >= 4)
                    <li class="list-none"><x-ad-slot spot="games" :height="250" /></li>
                @endif
                <li class="rounded-2xl border-2 border-navy bg-white p-4">
                    <p class="text-sm font-bold text-ink2">{{ Bn::num((string) $loop->iteration) }} · {{ $r['hard'] ? 'কঠিন' : 'সহজ' }}</p>
                    <p class="mt-1 font-serif text-xl leading-relaxed">{{ $r['clue'] }}</p>
                    <details class="mt-2">
                        <summary class="flex min-h-11 cursor-pointer items-center font-bold text-red">উত্তর দেখুন</summary>
                        <p class="font-serif text-2xl font-bold">{{ $r['answer'] }}</p>
                    </details>
                </li>
            @endforeach
        </ol>

        <x-ad-slot spot="games" :height="250" />
        <section class="rounded-2xl bg-peach-light p-5">
            <h2 class="font-display text-2xl font-extrabold">রোজ নতুন ধাঁধা</h2>
            <p class="mt-1 text-lg">প্রতিদিন রাত বারোটায় একটা সহজ আর একটা কঠিন ধাঁধা আসে। অক্ষর সাজিয়ে উত্তর মিলিয়ে দেখুন, বন্ধুদের পাঠান।</p>
            <div class="mt-3 flex flex-wrap gap-3">
                <a href="{{ Url::to('/khela/dhadha') }}" class="inline-flex min-h-12 items-center rounded-full bg-red px-5 font-bold text-white">সহজ ধাঁধা</a>
                <a href="{{ Url::to('/khela/dhadha/kothin') }}" class="inline-flex min-h-12 items-center rounded-full border-2 border-navy bg-white px-5 font-bold">কঠিন ধাঁধা</a>
            </div>
        </section>
    </section>
</x-layouts.app>
