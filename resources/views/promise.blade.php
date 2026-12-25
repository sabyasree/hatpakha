{{-- Part D: "লেখকদের কাছে আমাদের কথা". Seven short promises, each a fact about how the site works today
     (App\Support\WriterPromise names where each comes from). The reply-time figure is computed, and shown only when
     there are enough decisions to count. The wording is a draft for the owner. --}}
@php
    use App\Support\Bn;
    use App\Support\Url;
@endphp
<x-layouts.app :seo="$seo">
    <article class="mx-auto max-w-[760px] px-5 pb-16 pt-6" data-promise>
        <nav aria-label="অবস্থান" class="flex flex-wrap items-center text-base text-ink2"><a href="{{ url('/') }}/" class="inline-flex min-h-11 items-center hover:text-red">হাতপাখা</a><span class="px-1" aria-hidden="true">›</span><a href="{{ Url::to('/submissions') }}" class="inline-flex min-h-11 items-center hover:text-red">লেখা পাঠান</a></nav>
        <p class="font-hand text-2xl text-red">লেখকদের জন্য</p>
        <h1 class="font-display text-4xl font-extrabold leading-tight md:text-5xl">লেখকদের কাছে আমাদের কথা</h1>
        <p class="mt-3 font-serif text-xl leading-relaxed">আপনি লেখা পাঠালে হাতপাখা কী করে, আর কী করে না: সাতটি কথা, সোজা ভাষায়।</p>

        <ol class="mt-6 grid gap-3">
            @foreach ($points as $i => [$head, $text, $ask])
                <li class="flex gap-4 rounded-2xl border-2 border-navy bg-white p-4 md:p-5">
                    <span aria-hidden="true" class="flex h-11 w-11 flex-none items-center justify-center rounded-full bg-navy font-display text-xl font-extrabold text-white">{{ Bn::num((string) ($i + 1)) }}</span>
                    <div class="min-w-0">
                        <p class="text-base font-bold text-red-dark">{{ $head }}</p>
                        <h2 class="font-display text-2xl font-extrabold leading-snug">{{ $ask }}</h2>
                        <p class="mt-1 font-serif text-lg leading-relaxed">{{ $text }}</p>
                        @if ($i === 0 && $replyLine)<p class="mt-2 rounded-xl bg-sky-tint px-3 py-2 font-bold text-sky-night" data-reply-time>{{ $replyLine }}।</p>@endif
                    </div>
                </li>
            @endforeach
        </ol>

        <div class="mt-8 rounded-2xl bg-peach-light p-5">
            <p class="font-serif text-lg leading-relaxed">কোনো কথা আমরা রাখতে না পারলে আমাদের জানান। আমরা শুধরে নেব।</p>
            <div class="mt-4 flex flex-wrap gap-3">
                <a href="{{ Url::to('/submit') }}" class="flex h-12 items-center rounded-full bg-red px-6 text-lg font-bold text-white shadow-[3px_3px_0_#13212C]">লেখা পাঠান</a>
                <a href="{{ Url::to('/submissions') }}" class="flex h-12 items-center rounded-full border-2 border-navy bg-white px-6 font-bold text-navy">লেখা পাঠানোর নিয়ম</a>
                <a href="{{ Url::to('/contact-us') }}" class="flex h-12 items-center px-2 font-bold text-navy underline underline-offset-4">যোগাযোগ</a>
            </div>
        </div>
        <p class="mt-6"><a href="{{ \App\Support\WallOfHonour::url() }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline underline-offset-4">হাতপাখার লেখকদের সম্মান-ফলক →</a></p>
    </article>
</x-layouts.app>
