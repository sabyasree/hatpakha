{{-- D376 শব্দ গণনা: counted in the reader's browser (resources/js/tools/counter.js, tested in tests/js/tools.check.mjs);
     the unfinished text stays only in this browser. --}}
@php
    $stats = [['words', 'শব্দ'], ['graphemes', 'অক্ষর (যুক্তাক্ষর এক)'], ['chars', 'ক্যারেক্টার (স্পেসসহ)'], ['charsNoSpace', 'ক্যারেক্টার (স্পেস ছাড়া)'], ['sentences', 'বাক্য'], ['lines', 'লাইন'], ['paragraphs', 'অনুচ্ছেদ']];
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" data-tool="counter">
        <x-side-ad :wide="true" />
        @include('tools.partials.head', ['lead' => 'লেখাটা পেস্ট করুন: কটা শব্দ, অক্ষর, বাক্য আর লাইন, সঙ্গে সঙ্গে দেখুন। কোন শব্দ বারবার এসেছে তাও।', 'leadEn' => 'Bengali word and character counter.'])

        <div class="mt-5 grid grid-cols-1 overflow-hidden rounded-3xl border-2 border-navy bg-white shadow-[4px_4px_0_#13212C] lg:grid-cols-[minmax(0,1fr)_18rem]">
            <div class="grid gap-2 p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="count-in" class="text-sm font-extrabold text-ink2">আপনার লেখা</label>
                    {{-- UX review: on a phone the full counts are below the keyboard, so the two that matter sit here too --}}
                    <p class="text-sm font-extrabold text-ink2 lg:hidden" aria-hidden="true">শব্দ <b class="text-red" data-c="words">০</b> · অক্ষর <b data-c="graphemes">০</b></p>
                    <button type="button" data-clear class="flex min-h-11 items-center rounded-full border-2 border-navy px-4 font-extrabold hover:bg-paper">মুছে দিন</button>
                </div>
                <textarea id="count-in" data-in rows="10" lang="bn" placeholder="এখানে লেখা পেস্ট করুন বা লিখুন…"
                    class="min-h-40 w-full resize-y rounded-xl border-2 border-rule bg-paper p-3 font-serif text-lg leading-relaxed focus:border-sky-deep focus:bg-white md:min-h-80"></textarea>
            </div>
            <dl class="grid grid-cols-2 gap-px border-t-2 border-rule bg-rule lg:grid-cols-1 lg:border-l-2 lg:border-t-0">
                @foreach ($stats as [$k, $label])
                    <div class="flex flex-col justify-center bg-white px-4 py-3 {{ $loop->first ? 'col-span-2 lg:col-span-1' : '' }}">
                        <dt class="text-sm font-bold text-ink2">{{ $label }}</dt>
                        <dd data-c="{{ $k }}" class="font-display {{ $loop->first ? 'text-5xl text-red' : 'text-2xl' }} font-extrabold">০</dd>
                    </div>
                @endforeach
            </dl>
        </div>
        <h2 class="mt-5 font-display text-xl font-extrabold">বারবার এসেছে যে শব্দ</h2>
        <ul data-frequent class="mt-2 flex flex-wrap gap-2"></ul>
        <p data-frequent-none hidden class="mt-2 text-sm text-ink2">কোনো শব্দ দু’বার বা তার বেশি আসেনি।</p>
        <p class="sr-only" aria-live="polite" data-say></p>
        <p class="mt-2 text-sm font-bold text-ink2" role="status" data-status></p>
        <p class="mt-1 text-sm text-ink2">আপনার লেখা আমাদের কাছে আসে না: গোনা আপনার ব্রাউজারেই হয়, আর অসমাপ্ত লেখা শুধু এই ব্রাউজারেই থেকে যায়।</p>

        @include('tools.partials.guide')
        @include('tools.partials.faq')
    </article>
</x-layouts.app>
