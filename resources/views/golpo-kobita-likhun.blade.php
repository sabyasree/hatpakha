{{-- গল্প-কবিতা লিখুন (owner, 2026-11-28: a search for "golpo lekhar website" did not find Hatpakha). For people looking
     for a place to write and publish. Every line is a fact about how Hatpakha works today; the numbers come from the
     database. The questions are visible text only (no FAQPage markup, as on জেনে রাখুন). --}}
@php
    use App\Support\Bn;
    use App\Support\Url;
    $box = 'rounded-2xl border-2 border-navy bg-white p-5';
    $faq = [
        ['গল্প বা কবিতা লেখার জন্য কোন ওয়েবসাইট ভালো?', 'যেখানে লেখা কেউ পড়ে দেখেন আর পাঠক আছেন। হাতপাখা ২০১২ থেকে চলা বাংলা অনলাইন সাহিত্য পত্রিকা (ISSN 2321-3035): প্রতিটি লেখা সম্পাদক পড়েন, প্রকাশিত লেখা পত্রিকার পাতায় আর মাসের সংখ্যায় থাকে।'],
        ['হাতপাখায় লেখা পাঠাতে কি টাকা লাগে?', 'না। লেখা পাঠানো, প্রকাশ আর শংসাপত্র, সবই বিনামূল্যে।'],
        ['গল্প বা কবিতা প্রকাশ করতে চাই। লেখা পাঠানোর ঠিকানা কী?', 'hatpakha.com/submit। এটাই হাতপাখায় লেখা পাঠানোর একমাত্র ঠিকানা: অ্যাকাউন্টে ঢুকে “লেখা পাঠান” ফর্মে লেখা জমা দিন।'],
        ['কীভাবে লেখা পাঠাব?', 'একটা অ্যাকাউন্ট খুলুন (Google দিয়ে বা যে কোনো ই-মেলে), তারপর “লেখা পাঠান” ফর্মে লেখাটা লিখুন বা কপি করে বসান। ই-মেল, ফেসবুক বা হোয়াটসঅ্যাপে পাঠানো লেখা নেওয়া হয় না।'],
        ['কত দিনে উত্তর পাব?', 'সম্পাদক পড়ে '.\App\Support\Review::REPLY_TEXT.' ই-মেলে জানান। লেখাটা কোন অবস্থায় আছে, নিজের অ্যাকাউন্টে “আমার লেখা” অংশে দেখা যায়।'],
        ['নতুন লেখক হলেও কি পাঠাতে পারি?', 'হ্যাঁ। নতুন লেখকদের লেখা বিশেষ যত্ন নিয়ে পড়া হয়। লেখাটা শুধু আপনার নিজের হতে হবে।'],
        ['ধারাবাহিক উপন্যাস বা বড় গল্প পাঠানো যায়?', 'যায়। ফর্মে “ধারাবাহিক” বেছে নিয়ে পর্ব ধরে পাঠান; প্রকাশ হলে পাঠকেরা ধারাবাহিকটি অনুসরণ করে নতুন পর্বের খবর পান।'],
    ];
@endphp
<x-layouts.app :seo="$seo">
    <section class="mx-auto max-w-[760px] px-5 pb-16 pt-8">
        <nav aria-label="অবস্থান" class="text-sm text-ink2"><a href="{{ Url::to('/') }}" class="inline-flex min-h-11 items-center hover:text-red">← প্রথম পাতা</a></nav>
        <div class="font-hand text-2xl text-red">লেখকদের জন্য</div>
        <h1 class="font-display text-5xl font-extrabold leading-tight" style="font-stretch: 80%">গল্প, কবিতা লিখুন, হাতপাখায় প্রকাশ করুন</h1>
        <p class="mt-3 font-serif text-lg leading-relaxed">নিজের লেখা গল্প, কবিতা, প্রবন্ধ বা ধারাবাহিক কোথায় প্রকাশ করবেন খুঁজছেন? হাতপাখা ২০১২ থেকে চলা বাংলা অনলাইন সাহিত্য পত্রিকা। এখানে লেখা পাঠানো বিনামূল্যে, আর প্রতিটি লেখা একজন সম্পাদক পড়েন।</p>

        <ul class="mt-6 grid gap-3 sm:grid-cols-3" data-facts>
            <li class="rounded-2xl border-2 border-navy bg-peach-light p-4 text-center"><span class="block font-display text-4xl font-extrabold">{{ Bn::num(number_format($pieces)) }}</span><span class="font-bold">প্রকাশিত লেখা</span></li>
            <li class="rounded-2xl border-2 border-navy bg-sky-tint p-4 text-center"><span class="block font-display text-4xl font-extrabold">{{ Bn::num(number_format($writers)) }}</span><span class="font-bold">জন লেখক</span></li>
            <li class="rounded-2xl border-2 border-navy bg-white p-4 text-center"><span class="block font-display text-4xl font-extrabold">২০১২</span><span class="font-bold">থেকে, ISSN 2321-3035</span></li>
        </ul>

        <h2 class="mt-10 font-display text-3xl font-extrabold">কী লেখা যায়</h2>
        <p class="mt-3 font-serif text-lg leading-relaxed">কবিতা, শের-ও-শায়েরি, ছোটগল্প, অণুগল্প, ধারাবাহিক, প্রবন্ধ, বই নিয়ে লেখা, ভ্রমণকথা, অনুবাদ, আর সমাজ ও জীবন নিয়ে ভাবনা। কী ধরনের লেখা ছাপা হয়, পড়ে দেখুন:</p>
        <p class="mt-3 flex flex-wrap gap-2 font-bold">
            <a href="{{ Url::to('/category/short-stories') }}" class="rounded-full border-2 border-navy bg-white px-4 py-2 hover:text-red">বাংলা গল্প</a>
            <a href="{{ Url::to('/category/poetry') }}" class="rounded-full border-2 border-navy bg-white px-4 py-2 hover:text-red">বাংলা কবিতা</a>
            <a href="{{ Url::to('/dharabahik') }}" class="rounded-full border-2 border-navy bg-white px-4 py-2 hover:text-red">ধারাবাহিক</a>
            <a href="{{ Url::to('/category/literature') }}" class="rounded-full border-2 border-navy bg-white px-4 py-2 hover:text-red">প্রবন্ধ</a>
            <a href="{{ Url::to('/category/travel') }}" class="rounded-full border-2 border-navy bg-white px-4 py-2 hover:text-red">ভ্রমণকথা</a>
            <a href="{{ Url::to('/bishoy') }}" class="rounded-full border-2 border-navy bg-white px-4 py-2 hover:text-red">বিষয় ধরে</a>
        </p>

        <h2 class="mt-10 font-display text-3xl font-extrabold">তিন ধাপে লেখা পাঠান</h2>
        <ol class="mt-4 space-y-3">
            <li class="{{ $box }}"><b class="font-display text-xl">১. অ্যাকাউন্ট খুলুন।</b> Google দিয়ে এক টিপে, বা যে কোনো ই-মেলে।</li>
            <li class="{{ $box }}"><b class="font-display text-xl">২. লেখা বসান।</b> বিভাগ বেছে নিন, শিরোনাম দিন, লেখাটা টাইপ করুন বা কপি করে বসান। লেখা নিজে থেকে সেভ হয়।</li>
            <li class="{{ $box }}"><b class="font-display text-xl">৩. জমা দিন।</b> সম্পাদক পড়ে {{ \App\Support\Review::REPLY_TEXT }} ই-মেলে জানাবেন।</li>
        </ol>

        <h2 class="mt-10 font-display text-3xl font-extrabold">লেখা প্রকাশ হলে</h2>
        <ul class="mt-4 list-disc space-y-2 ps-6 font-serif text-lg">
            <li>লেখা প্রকাশ হলেই ই-মেলে খবর পাবেন।</li>
            <li>প্রকাশিত লেখার জন্য শংসাপত্র, যা যে কেউ অনলাইনে যাচাই করতে পারেন।</li>
            <li>আপনার নামে লেখকের নিজের পাতা, যেখানে আপনার সব লেখা এক জায়গায় থাকে। <a href="{{ Url::to('/lekhoker-pata') }}" class="font-bold text-red underline">দেখতে কেমন →</a></li>
            <li>পাঠকেরা আপনাকে অনুসরণ করলে আপনার নতুন লেখার খবর তাঁদের কাছে পৌঁছয়।</li>
            <li>বাছাই করা লেখা মাসের সংখ্যায় জায়গা পায়।</li>
        </ul>
        <p class="mt-3"><a href="{{ Url::to('/hatpakhay-ki-ache') }}" class="inline-flex min-h-11 items-center font-bold text-red underline">লেখক আর পাঠকের জন্য হাতপাখায় কী কী আছে, এক পাতায় দেখুন →</a></p>

        <div class="mt-10 rounded-2xl border-2 border-navy bg-sky-tint p-5">
            <p class="text-lg font-bold">আজই প্রথম লেখাটা পাঠান।</p>
            <div class="mt-4 flex flex-col gap-3 sm:flex-row">
                <a href="{{ Url::to('/submit') }}" class="flex h-14 items-center justify-center rounded-full bg-red px-8 text-lg font-bold text-white shadow-[3px_3px_0_#13212C]">লেখা পাঠান</a>
                <a href="{{ Url::to('/submissions') }}" class="flex h-14 items-center justify-center rounded-full border-2 border-navy bg-white px-8 text-lg font-bold">লেখা পাঠানোর নিয়ম</a>
            </div>
            <p class="mt-3 text-ink2">কী লিখবেন ভাবছেন? <a href="{{ Url::to('/lekhar-dak') }}" class="font-bold underline">লেখার ডাক</a> দেখুন, বা এ সপ্তাহের <a href="{{ Url::to('/kolom') }}" class="font-bold underline">পাঠকের কলম</a>-এ লিখুন।</p>
        </div>

        <h2 class="mt-10 font-display text-3xl font-extrabold">প্রশ্ন ও উত্তর</h2>
        <div class="mt-4 space-y-3">
            @foreach ($faq as [$q, $a])
                <details class="{{ $box }}" @if ($loop->first) open @endif>
                    <summary class="cursor-pointer font-display text-xl font-extrabold">{{ $q }}</summary>
                    <p class="mt-2 font-serif text-lg leading-relaxed">{{ $a }}</p>
                </details>
            @endforeach
        </div>
    </section>
</x-layouts.app>
