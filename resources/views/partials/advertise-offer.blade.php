{{-- D454: the offer on /advertise/: who reads Hatpakha (counts from the database, nothing invented), the places a sponsor
     can take, how it goes, and the rules. Without Razorpay's keys no prices are shown and the owner sends a proposal
     after the form; with them (D474) three places are booked here at the prices of App\Support\Sponsors. --}}
@php
    [$adPieces, $adWriters] = \Illuminate\Support\Facades\Cache::remember('hp.features.counts', 86400, fn () => [
        \App\Models\Post::published()->count(),
        \App\Models\Author::where('published_count', '>', 0)->count(),
        \App\Models\Serial::live()->count(),
    ]);
    $adBook = \App\Support\Sponsors::enabled();   // D474
    $adPlaces = [
        ['পাঠকের কলম', 'প্রতি সপ্তাহে একটি বিষয়ে পাঠকেরা লেখেন, শনিবার বাছাই লেখা বেরোয়। এক সপ্তাহের বিষয়ের পাশে আপনার নাম, বা বাছাই লেখকদের জন্য আপনার দেওয়া বই।', 'sponsor_kolom'],
        ['একটি ধারাবাহিক', 'রোজ বা প্রতি সপ্তাহে একটি পর্ব বেরোয়, পাঠক ফিরে ফিরে আসেন। একটি ধারাবাহিকের সব পর্বে আপনার নাম।', 'sponsor_serial'],
        ['মাসিক বা উৎসব সংখ্যা', 'পুজো, বইমেলা, নববর্ষ বা যে কোনো মাসের সংখ্যার পাতায় আপনার নাম।', 'sponsor_issue'],
        ['খেলা ও কুইজ', 'রোজকার বাংলা শব্দের খেলা আর সাপ্তাহিক পত্রিকা-কুইজ। বিজয়ীদের পুরস্কার আপনার তরফে: বই বা উপহার।', 'sponsor_contest'],
        ['বইপ্রকাশ ও অনুষ্ঠানের খবর', 'নতুন বই, সাহিত্যসভা বা কর্মশালার খবর পাঠকের কাছে, "বিজ্ঞাপন" চিহ্ন দিয়ে।', 'book_event'],
    ];
@endphp
<div class="mt-8" data-advertise-offer>
    <h2 class="font-display text-2xl font-extrabold">হাতপাখা এক নজরে</h2>
    <dl class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-2xl bg-peach-light p-4"><dt class="text-sm font-bold text-ink2">প্রকাশ হচ্ছে</dt><dd class="font-display text-2xl font-extrabold">{{ \App\Support\Bn::year(2012) }} থেকে</dd></div>
        <div class="rounded-2xl bg-peach-light p-4"><dt class="text-sm font-bold text-ink2">প্রকাশিত লেখা</dt><dd class="font-display text-2xl font-extrabold">{{ \App\Support\Bn::num($adPieces) }}</dd></div>
        <div class="rounded-2xl bg-peach-light p-4"><dt class="text-sm font-bold text-ink2">লেখক</dt><dd class="font-display text-2xl font-extrabold">{{ \App\Support\Bn::num($adWriters) }}</dd></div>
        <div class="rounded-2xl bg-peach-light p-4"><dt class="text-sm font-bold text-ink2">ISSN</dt><dd class="font-display text-2xl font-extrabold">2321-3035</dd></div>
    </dl>
    <p class="mt-3 text-ink2">পাঠক আর দেখার সাম্প্রতিক হিসেব চাইলে ফর্মে লিখুন; প্রস্তাবের সঙ্গে পাঠাই।</p>

    {{-- D474: with Razorpay's keys set, three places are booked and paid for here; the bigger ones below still go by a proposal --}}
    @includeWhen($adBook, 'partials.sponsor-book')

    <h2 class="mt-8 font-display text-2xl font-extrabold">{{ $adBook ? 'আরও বড় সহযোগিতা, প্রস্তাব পাঠিয়ে' : 'কোথায় আপনার নাম থাকতে পারে' }}</h2>
    <ul class="mt-3 grid gap-3 sm:grid-cols-2">
        @foreach ($adPlaces as [$adTitle, $adLine, $adTopic])
            <li class="rounded-2xl border-2 border-navy bg-white p-4">
                <h3 class="font-display text-xl font-extrabold">{{ $adTitle }}</h3>
                <p class="mt-1">{{ $adLine }}</p>
                <a href="#form" data-ad-topic="{{ $adTopic }}" class="mt-2 inline-flex min-h-11 items-center font-bold text-red-dark underline underline-offset-4">এটা নিয়ে লিখুন →</a>
            </li>
        @endforeach
    </ul>

    <h2 class="mt-8 font-display text-2xl font-extrabold">{{ $adBook ? 'প্রস্তাব পাঠালে কীভাবে এগোয়' : 'কীভাবে এগোয়' }}</h2>
    <ol class="mt-3 list-decimal space-y-1 ps-6 text-lg">
        <li>নিচের ফর্মে জানান কোন জায়গা, কোন সময়ে চান।</li>
        <li>আমরা জায়গা, সময় আর খরচ লিখে প্রস্তাব পাঠাই। ছোট প্রকাশনা বা উদ্যোগের জন্য এক সপ্তাহের ছোট ব্যবস্থাও হয়।</li>
        <li>রাজি হলে ঠিক করা দিনে আপনার নাম আর লিংক "সৌজন্যে" লেখা দিয়ে বসে।</li>
    </ol>

    <h2 class="mt-8 font-display text-2xl font-extrabold">আমাদের নীতি</h2>
    <ul class="mt-3 list-disc space-y-1 ps-6 text-lg">
        <li>টাকা বা উপহারের বিনিময়ে যা বসে, তাতে সবসময় স্পষ্ট করে "সৌজন্যে" বা "বিজ্ঞাপন" লেখা থাকে; লেখার ভেতরে মিশিয়ে দেওয়া হয় না।</li>
        <li>কোন লেখা ছাপা হবে বা কীভাবে সম্পাদনা হবে, তাতে বিজ্ঞাপনদাতার কোনো হাত থাকে না।</li>
        <li>বিভ্রান্তিকর, জুয়া বা নেশা-সংক্রান্ত বিজ্ঞাপন আমরা নিই না।</li>
        <li>পড়া আর লেখা পাঠানো সবার জন্য বিনামূল্যে, আর তা-ই থাকবে।</li>
    </ul>
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        document.querySelectorAll('[data-ad-topic]').forEach((a) => a.addEventListener('click', () => {
            const r = document.querySelector('#form input[name="topic"][value="' + a.dataset.adTopic + '"]'); if (r) r.checked = true;
        }));
    </script>
</div>
