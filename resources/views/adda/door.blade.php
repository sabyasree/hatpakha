{{-- D420: লেখকের আড্ডা, seen from outside: what the room is and how to get in. Three visitors: not signed in, signed in
     without a published piece yet, and a writer the editor has shut out for now. --}}
@php
    use App\Support\Url;
    $btn = 'flex min-h-14 items-center justify-center rounded-full px-7 text-lg font-bold';
@endphp
<x-layouts.app :seo="$seo">
    <section class="mx-auto max-w-[680px] px-5 pb-16 pt-8">
        <nav aria-label="অবস্থান" class="text-base font-bold text-sky-night"><a href="{{ Url::to('/adda') }}" class="inline-flex min-h-11 items-center hover:text-red">← হাতপাখা আড্ডা (সবার খোলা ঘর)</a></nav>
        <div class="font-hand text-2xl text-red">শুধু হাতপাখার লেখকদের জন্য</div>
        <h1 class="font-display text-5xl font-extrabold leading-tight" style="font-stretch: 80%">লেখকের আড্ডা</h1>
        <p class="mt-3 font-serif text-xl leading-relaxed">হাতপাখার লেখকদের নিজেদের ঘর। এখানে লেখকেরা একে অন্যের সঙ্গে কথা বলেন: কী লিখছেন, লেখা নিয়ে প্রশ্ন, বইয়ের খবর, ভালো লাগা লেখার জন্য অভিনন্দন।</p>

        <div class="mt-8 rounded-3xl border-2 border-navy bg-white p-6 shadow-[4px_4px_0_#13212C]" data-adda-door>
            @if ($blocked)
                <h2 class="font-display text-2xl font-extrabold">আড্ডা আপনার জন্য আপাতত বন্ধ</h2>
                <p class="mt-2 text-lg">সম্পাদক আপাতত আপনার জন্য আড্ডা বন্ধ রেখেছেন। এ নিয়ে কথা বলতে চাইলে আমাদের লিখুন।</p>
                <a href="{{ Url::to('/contact-us') }}" class="{{ $btn }} mt-5 w-full bg-navy text-white sm:w-auto">সম্পাদককে লিখুন</a>
            @elseif ($user)
                <h2 class="font-display text-2xl font-extrabold">আপনার প্রথম লেখা প্রকাশিত হলেই দরজা খুলবে</h2>
                <p class="mt-2 text-lg">যাঁদের অন্তত একটি লেখা হাতপাখায় বেরিয়েছে, আড্ডা তাঁদের জন্য। লেখা পাঠাতে টাকা লাগে না। সম্পাদক পড়ে ই-মেলে জানাবেন।</p>
                <ol class="mt-4 space-y-2 text-lg">
                    <li class="flex gap-3"><span class="flex h-8 w-8 flex-none items-center justify-center rounded-full bg-red font-bold text-white" aria-hidden="true">১</span><span>লেখা পাঠান</span></li>
                    <li class="flex gap-3"><span class="flex h-8 w-8 flex-none items-center justify-center rounded-full bg-red font-bold text-white" aria-hidden="true">২</span><span>সম্পাদক পড়ে প্রকাশ করেন</span></li>
                    <li class="flex gap-3"><span class="flex h-8 w-8 flex-none items-center justify-center rounded-full bg-red font-bold text-white" aria-hidden="true">৩</span><span>সেদিন থেকেই আড্ডা আপনার জন্য খোলা</span></li>
                </ol>
                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="{{ Url::to('/submit') }}" class="{{ $btn }} w-full bg-red text-white sm:w-auto">লেখা পাঠান</a>
                    <a href="{{ Url::to('/account/writings') }}" class="{{ $btn }} w-full border-2 border-navy sm:w-auto">আমার পাঠানো লেখা</a>
                </div>
            @else
                <h2 class="font-display text-2xl font-extrabold">ভিতরে যেতে সাইন ইন করুন</h2>
                <p class="mt-2 text-lg">হাতপাখায় আপনার লেখা প্রকাশিত হয়ে থাকলে, সাইন ইন করলেই আড্ডা খুলে যাবে।</p>
                <a href="{{ Url::to('/login') }}?next=/adda/lekhok/" class="{{ $btn }} mt-5 w-full bg-red text-white sm:w-auto">সাইন ইন করুন</a>
                <p class="mt-6 border-t border-rule pt-4 text-lg">এখনও হাতপাখায় লেখেননি? লেখা পাঠান। প্রথম লেখা বেরোলেই আড্ডা আপনার জন্য খুলে যাবে।</p>
                <a href="{{ Url::to('/submit') }}" class="mt-1 inline-flex min-h-11 items-center text-lg font-bold text-sky-night underline">লেখা পাঠানোর পাতা ›</a>
            @endif
        </div>

        <h2 class="mt-10 font-display text-2xl font-extrabold">ভিতরে কী আছে</h2>
        <ul class="mt-3 list-disc space-y-2 ps-6 text-lg">
            @foreach (\App\Support\WritersRoom::TOPICS as $key => $name)
                <li><strong>{{ $name }}:</strong> {{ \App\Support\WritersRoom::TOPIC_HINTS[$key] }}</li>
            @endforeach
        </ul>
        <p class="mt-6 text-lg text-ink2">আড্ডার কথা শুধু লেখকেরা দেখেন। গুগলে বা বাইরে দেখা যায় না, কারও ফোন নম্বর বা ই-মেল দেখানো হয় না।</p>
    </section>
</x-layouts.app>
