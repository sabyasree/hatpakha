{{-- D399: a new Google account says yes to the terms and the privacy policy before it is made. --}}
<x-layouts.app :seo="$seo">
    <x-form-card :title="__('একটি শেষ ধাপ')" :subtitle="__('Google থেকে আপনার নাম আর ই-মেল এসেছে। অ্যাকাউন্ট খোলার আগে নিচের ঘরে টিক দিন।')">
        <p class="mb-5 rounded-lg bg-peach-light p-4"><strong>{{ $who['name'] }}</strong><br>{{ $who['email'] }}</p>
        <form method="POST" action="{{ \App\Support\Url::to('/login/google/agree') }}">
            @csrf
            @include('partials.terms-box')
            <button class="h-12 w-full rounded-full bg-red font-bold text-white">{{ __('অ্যাকাউন্ট খুলুন') }}</button>
        </form>
        <p class="mt-6 text-center"><a href="{{ \App\Support\Url::to('/login') }}" class="inline-flex min-h-11 items-center underline">{{ __('এখন নয়, ফিরে যান') }}</a></p>
    </x-form-card>
</x-layouts.app>
