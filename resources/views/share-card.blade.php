{{-- D252, D374: a piece's share kit, for the writer (from the "your piece is live" e-mail) or anyone: no sign-in,
     nothing private on it (title, writer, section, link). The picture is drawn on the phone in four sizes; nothing is
     uploaded. Every link here is the writer's counted link (/l/{post}/{w|f|i|l}/). --}}
@php
    use App\Support\ShareKit;
    $sizes = ['post' => ['সাধারণ', 'ফেসবুক, হোয়াটসঅ্যাপ'], 'square' => ['বর্গ', 'ইনস্টাগ্রাম'], 'tall' => ['লম্বা', 'স্ট্যাটাস, স্টোরি'], 'wide' => ['চওড়া', 'ফেসবুক পোস্ট']];
    $text = ShareKit::text($post, 'l');
@endphp
<x-layouts.app :seo="$seo" :share-tags="\App\Support\ShareTags::line($post)">
    <section class="mx-auto max-w-[560px] px-5 pb-12 pt-8" data-kit data-title="{{ $post->title }}" data-by="{{ $by }}" data-section="{{ $post->section?->name_bn }}"
        data-size="{{ $size }}" data-to="{{ $to }}" data-text="{{ $text }}" data-ig-link="{{ ShareKit::link($post, 'i') }}"
        @if ($post->featured_image_path) data-cover="{{ asset($post->featured_image_path) }}" @endif>
        <p class="font-hand text-2xl text-red">লেখার ছবি ও শেয়ার</p>
        <h1 class="font-display text-3xl font-extrabold leading-tight">“{{ $post->title }}”</h1>
        @if ($to === 'ig')
            <p class="mt-2 rounded-2xl bg-peach-light p-4 text-lg"><b>ইনস্টাগ্রামে দিতে:</b> নিচের “ছবিটি শেয়ার করুন” টিপে ইনস্টাগ্রাম বেছে নিন। ইনস্টাগ্রামের পোস্টে লিংক খোলে না, তাই লেখার লিংকটি আমরা কপি করে রাখব: স্টোরির লিংক-স্টিকারে বা বায়োতে বসিয়ে দেবেন।</p>
        @else
            <p class="mt-2 text-lg">মাপ বেছে নিন, তারপর ছবিটি শেয়ার করুন বা নামিয়ে নিন। সঙ্গে লেখার লিংকটিও দিন।</p>
        @endif

        <div class="mt-5 grid grid-cols-2 gap-2 sm:grid-cols-4" role="group" aria-label="ছবির মাপ">
            @foreach ($sizes as $k => [$a, $b])
                <button type="button" data-kit-size="{{ $k }}" data-label="{{ $a }}" aria-pressed="{{ $k === $size ? 'true' : 'false' }}"
                    class="min-h-14 rounded-2xl border-2 border-navy bg-white px-2 py-1.5 text-center font-bold leading-tight aria-pressed:bg-navy aria-pressed:text-white">{{ $a }}<span class="block text-xs font-semibold opacity-80">{{ $b }}</span></button>
            @endforeach
        </div>

        <canvas data-kit-canvas width="1080" height="1350" class="mx-auto mt-4 block h-auto max-h-[70vh] w-auto max-w-full rounded-xl border border-rule" role="img" aria-label="লেখার ছবি"></canvas>

        <div class="mt-4 grid gap-2">
            <button type="button" data-kit-share hidden class="flex h-14 items-center justify-center rounded-full bg-red px-6 text-lg font-bold text-white shadow-[3px_3px_0_#13212C]">{{ $to === 'ig' ? 'ছবিটি শেয়ার করুন (ইনস্টাগ্রাম)' : 'ছবিটি শেয়ার করুন' }}</button>
            <button type="button" data-kit-download class="flex h-12 items-center justify-center rounded-full bg-navy px-6 font-bold text-white">ছবিটি নামিয়ে নিন</button>
            <div class="grid grid-cols-2 gap-2">
                <a href="{{ ShareKit::whatsapp($post) }}" target="_blank" rel="noopener" class="flex h-12 items-center justify-center rounded-full border-2 border-navy bg-white px-3 font-bold">হোয়াটসঅ্যাপে লিংক</a>
                <a href="{{ ShareKit::facebook($post) }}" target="_blank" rel="noopener" class="flex h-12 items-center justify-center rounded-full border-2 border-navy bg-white px-3 font-bold">ফেসবুকে দিন</a>
            </div>
        </div>
        <p data-kit-msg class="mt-2 min-h-6 text-center text-sm font-bold text-sky-night" role="status"></p>

        <h2 class="mt-6 text-lg font-extrabold">নিজে লিখে দিতে চাইলে</h2>
        <p class="mt-2 rounded-2xl border-2 border-dashed border-peach bg-white p-4 text-lg leading-relaxed">{{ $text }}</p>
        <div class="mt-2 grid grid-cols-2 gap-2">
            <button type="button" data-kit-copy="{{ $text }}" data-done="লেখাটি কপি হয়েছে।" class="h-12 rounded-full border-2 border-navy bg-white font-bold">লেখাটি কপি করুন</button>
            <button type="button" data-kit-copy="{{ ShareKit::link($post, 'l') }}" data-done="লিংক কপি হয়েছে।" class="h-12 rounded-full border-2 border-navy bg-white font-bold">শুধু লিংক কপি</button>
        </div>

        <a href="{{ $post->url() }}" class="mt-6 flex min-h-11 items-center justify-center font-bold text-sky-night underline">লেখাটি পড়ুন →</a>
    </section>
    <script src="{{ asset('js/hp-share-card.js') }}?v=5" defer></script>
</x-layouts.app>
