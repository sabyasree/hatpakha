{{-- D376 বাংলা টুলস: every tool, one card each, linking to its own page --}}
<x-layouts.app :seo="$seo">
    <article class="relative mx-auto max-w-[1120px] px-5 py-6">
        <nav aria-label="ব্রেডক্রাম্ব" class="text-sm text-ink2">
            <a href="{{ \App\Support\Url::to('/') }}" class="inline-flex min-h-11 items-center underline hover:text-navy">হাতপাখা</a> <span aria-hidden="true">›</span> <span aria-current="page">বাংলা টুলস</span>
        </nav>
        <h1 class="mt-1 font-display text-4xl font-extrabold leading-tight sm:text-5xl">বাংলা টুলস</h1>
        <p class="mt-2 max-w-[70ch] text-ink2">বাংলায় লেখার রোজকার কাজের জন্য: বিনামূল্যে, কিছু ইনস্টল করতে হয় না, আর আপনার লেখা আমাদের কাছে আসে না। <span lang="en">Free Bengali writing tools.</span></p>
        {{-- UX review: sixteen cards are a long scroll on a phone; the short names first, so a reader who knows what they want taps once --}}
        <nav aria-label="সব টুল এক নজরে" class="mt-4">
            <ul class="flex flex-wrap gap-2">
                @foreach (\App\Support\Tools::LIST as $s => $t)
                    <li><a href="{{ \App\Support\Tools::url($s) }}" class="flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-3 text-sm font-bold hover:bg-paper">{{ $t['short'] }}</a></li>
                @endforeach
            </ul>
        </nav>
        <ul class="mt-6 grid gap-4 sm:grid-cols-2">
            @foreach (\App\Support\Tools::LIST as $s => $t)
                <li><a href="{{ \App\Support\Tools::url($s) }}" class="flex h-full min-h-11 flex-col gap-1 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] hover:bg-paper">
                    <h2 class="flex items-baseline justify-between gap-2 font-display text-2xl font-extrabold">{{ $t['name'] }}<span aria-hidden="true" class="shrink-0 text-base text-red">খুলুন →</span></h2>
                    <span class="font-serif text-lg leading-relaxed">{{ $t['what'] }}</span>
                    <span class="mt-auto hidden pt-1 text-sm text-ink2 sm:block" lang="en">{{ $t['en'] }}</span></a></li>
            @endforeach
        </ul>
        {{-- D432: the English tools are a page of their own; readers here look for them too --}}
        <a href="{{ \App\Support\Printables::url() }}" lang="en" class="mt-6 flex min-h-11 flex-wrap items-center justify-between gap-2 rounded-2xl border-2 border-navy bg-peach-light p-4 hover:bg-paper">
            <span><b class="block font-display text-xl">Free printables in English</b>Bingo cards, raffle tickets, seating charts, calendars and GPA calculators.</span>
            <span class="font-extrabold text-red">Open →</span></a>
        <x-ad-slot spot="tool" :height="250" />
        <a href="{{ \App\Support\Url::to('/submit') }}" class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-sky-tint p-4 text-sky-night">
            <span><b class="block text-lg">কবিতা বা গল্প লেখেন?</b>হাতপাখায় পাঠান। ছাপা হলে শংসাপত্র আর আপনার নিজের লেখকের পাতা।</span>
            <span class="flex min-h-11 items-center rounded-full bg-red px-5 font-extrabold text-white">লেখা পাঠান →</span></a>
    </article>
</x-layouts.app>
