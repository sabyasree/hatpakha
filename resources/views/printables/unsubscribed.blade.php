{{-- D469: after the unsubscribe link of the printables list. English, or Bengali for a Bengali subscriber. --}}
<x-layouts.app :seo="$seo">
    <section class="mx-auto max-w-[640px] px-5 py-16 text-center" lang="{{ $bn ? 'bn' : 'en' }}">
        <h1 class="font-display text-4xl font-extrabold">{{ $bn ? 'ই-মেল বন্ধ হয়েছে' : 'You are unsubscribed' }}</h1>
        <p class="mt-4 text-lg text-ink2">{{ $bn ? 'ছাপার পাতার খবর এই ঠিকানায় আর যাবে না। প্রতিটি পাতা আগের মতোই বিনামূল্যে ছাপা যাবে।' : 'No more e-mail about free printables will come to this address. Every single page stays free to print, as before.' }}</p>
        <a href="{{ $bn ? \App\Support\Tools::url() : \App\Support\Printables::url() }}" class="mt-8 inline-flex h-12 items-center rounded-full bg-red px-6 font-bold text-white">{{ $bn ? 'ছাপার পাতায় ফিরুন' : 'Back to the free printables' }}</a>
    </section>
</x-layouts.app>
