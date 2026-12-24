{{-- D476: the page behind the "stop monthly support" link of every receipt (signed link, never indexed or cached).
     One button; a mail program that only opens the link changes nothing. --}}
<x-layouts.app :seo="$seo">
    <section class="mx-auto max-w-[680px] px-5 pb-16 pt-10">
        <h1 class="font-display text-4xl font-extrabold leading-tight" style="font-stretch: 85%">{{ $supporter->kind === 'adfree' ? 'বিজ্ঞাপন ছাড়া হাতপাখা' : 'মাসিক সাহায্য' }}</h1>
        @if ($done)
            <p role="status" class="mt-4 rounded-2xl bg-peach-light p-5 text-lg font-bold">মাসিক টাকা কাটা বন্ধ হয়েছে। আর কোনো টাকা কাটবে না।</p>
            <p class="mt-4 text-lg">এতদিন পাশে থাকার জন্য ধন্যবাদ। হাতপাখা পড়া আর লেখা আগের মতোই আপনার জন্য খোলা।</p>
            <a href="{{ \App\Support\Url::to('/') }}" class="mt-6 inline-flex min-h-12 items-center rounded-full bg-navy px-6 font-bold text-white">প্রথম পাতায় যান</a>
        @else
            <p class="mt-4 text-lg">আপনি প্রতি মাসে {{ \App\Support\Bn::num(\App\Support\Payments::rupees($supporter->amount_paise)) }} {{ $supporter->kind === 'adfree' ? 'দিয়ে বিজ্ঞাপন ছাড়া পড়ছেন।' : 'দিয়ে হাতপাখার পাশে আছেন।' }} নিচের বোতামে চাপলে এটা বন্ধ হবে, আর কোনো টাকা কাটবে না। কারণ জানাতে হবে না।@if ($supporter->kind === 'adfree' || $supporter->amount_paise >= \App\Support\AdFree::SUPPORT_MIN * 100) যে মাসের টাকা দেওয়া আছে, তার শেষ পর্যন্ত বিজ্ঞাপন ছাড়াই পড়তে পারবেন।@endif</p>
            @if ($failed)<p role="alert" class="mt-4 rounded-xl border-2 border-red p-3 font-bold text-red-dark">এই মুহূর্তে বন্ধ করা গেল না। একটু পরে আবার চেষ্টা করুন, বা যোগাযোগের পাতায় আমাদের লিখুন; আমরা বন্ধ করে দেব।</p>@endif
            <form method="POST" action="{{ $action }}" class="mt-6">
                @csrf
                <button class="flex min-h-12 w-full items-center justify-center rounded-full bg-red px-6 text-lg font-bold text-white shadow-[3px_3px_0_#13212C] sm:w-auto">{{ $supporter->kind === 'adfree' ? 'মাসিক টাকা কাটা বন্ধ করুন' : 'মাসিক সাহায্য বন্ধ করুন' }}</button>
            </form>
            <p class="mt-4 text-ink2">বন্ধ করতে না চাইলে এই পাতাটা বন্ধ করে দিন; কিছু বদলাবে না।</p>
        @endif
    </section>
</x-layouts.app>
