{{-- Part D: "আমার সপ্তাহ" as a picture card (D184 kept it as words; "a picture card can follow"). The last seven days,
     counted; a quiet week still gets a card that says the person reads Hatpakha. Only the person sees the page. --}}
@php
    use App\Support\Url;
@endphp
<x-layouts.app :seo="$seo" :share-tags="\App\Support\ShareTags::line('reader')">
    <x-account-shell tab="reading" :user="$user" :author="$author" :counts="$counts" :two-factor-on="$twoFactorOn" :cert-count="$certCount">
        <div data-my-week>
        <p class="font-hand text-2xl text-red">{{ __('শুধু আপনার জন্য') }}</p>
        <h2 class="font-display text-3xl font-extrabold">{{ __('আমার সপ্তাহ') }}</h2>
        <p class="mt-1 text-ink2">{{ __('গত সাত দিনে হাতপাখায় আপনি যা করেছেন।') }}</p>
        @if ($w['facts'])
            <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach ($w['facts'] as [$label, $value])
                    <div class="rounded-2xl border-2 border-navy bg-white p-4"><dt class="text-sm text-ink2">{{ __($label) }}</dt><dd class="mt-1 font-display text-2xl font-extrabold leading-tight tabular-nums">{{ $value }}</dd></div>
                @endforeach
            </dl>
        @else
            <p class="mt-4 rounded-2xl bg-peach-light p-4 font-serif text-lg text-navy">{{ __('এ সপ্তাহটা চুপচাপ গেছে। আজ একটি লেখা পড়লে বা একটি খেলা খেললেই কার্ডে তা উঠে আসবে।') }}
                <a href="{{ \App\Support\Morning::url() }}" class="font-sans font-bold underline underline-offset-4">{{ __('আজকের হাতপাখা') }} →</a></p>
        @endif
        @include('partials.my-card', ['card' => $w['card'], 'text' => $w['text']])
        <p class="mt-6"><a href="{{ Url::to('/account/bochhor') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline underline-offset-4">{{ __('আমার বছর') }} →</a></p>
        </div>
    </x-account-shell>
</x-layouts.app>
