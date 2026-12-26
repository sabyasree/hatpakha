{{-- Part D: "আমার বছর" (App\Support\MyYear). Only the person sees it (noindex, signed in). Counted, never made up:
     a line with nothing behind it is left out, and a quiet year gets a kind page, not a row of zeros. --}}
@php
    use App\Support\Bn;
    use App\Support\Url;
    $tile = 'rounded-2xl border-2 border-navy bg-white p-4';
    $quiet = ! $y['reader'] && ! $y['writer'];
@endphp
<x-layouts.app :seo="$seo" :share-tags="\App\Support\ShareTags::line('reader')">
    <x-account-shell tab="reading" :user="$user" :author="$author" :counts="$counts" :two-factor-on="$twoFactorOn" :cert-count="$certCount">
        <div data-my-year>
        <p class="font-hand text-2xl text-red">{{ __('শুধু আপনার জন্য') }}</p>
        <h2 class="font-display text-3xl font-extrabold">{{ __('আমার :year হাতপাখায়', ['year' => Bn::num((string) $y['year'])]) }}</h2>
        @if (count($years) > 1)
            <p class="mt-2 flex flex-wrap gap-2" role="group" aria-label="{{ __('কোন বছর') }}">
                @foreach ($years as $yr)
                    <a href="{{ Url::to('/account/bochhor') }}?y={{ $yr }}" @if ($yr === $y['year']) aria-current="page" @endif
                        class="flex min-h-11 items-center rounded-full border-2 border-navy px-4 font-bold {{ $yr === $y['year'] ? 'bg-navy text-white' : 'bg-white text-navy' }}">{{ Bn::num((string) $yr) }}</a>
                @endforeach
            </p>
        @endif

        @if ($quiet)
            <div class="mt-5 rounded-3xl border-2 border-navy bg-peach-light p-5">
                <p class="font-serif text-xl leading-relaxed">{{ __('এ বছরের খাতা এখনও প্রায় সাদা। তাতে কিছু যায় আসে না: একটি লেখা পড়লেই প্রথম লাইনটি লেখা হয়ে যাবে।') }}</p>
                @if ($y['since'])<p class="mt-2 text-navy">{{ __('আপনি হাতপাখায় আছেন :date থেকে।', ['date' => Bn::date($y['since'])]) }}</p>@endif
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ \App\Support\Morning::url() }}" class="flex h-12 items-center rounded-full bg-red px-5 font-bold text-white shadow-[3px_3px_0_#13212C]">{{ __('আজকের লেখা পড়ুন') }}</a>
                    <a href="{{ Url::to('/khela/aaj') }}" class="flex h-12 items-center rounded-full border-2 border-navy bg-white px-5 font-bold text-navy">{{ __('আজকের খেলা') }}</a>
                </div>
            </div>
        @endif

        @if ($y['writer'])
            <h3 class="mt-6 text-lg font-extrabold">{{ __('লেখক হিসেবে') }}</h3>
            <dl class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach ($y['writer'] as [$label, $value])
                    <div class="{{ $tile }}"><dt class="text-sm text-ink2">{{ __($label) }}</dt><dd class="mt-1 font-display text-2xl font-extrabold leading-tight tabular-nums">{{ $value }}</dd></div>
                @endforeach
            </dl>
            @if ($y['best'])
                <p class="mt-3 rounded-2xl bg-navy p-4 text-white"><span class="block text-sm font-bold text-white">{{ __('এ বছর সবচেয়ে বেশি পড়া হয়েছে') }}</span>
                    <a href="{{ $y['best']->url() }}" class="font-serif text-xl font-bold text-white underline underline-offset-4">{{ $y['best']->title }}</a></p>
            @endif
        @elseif ($y['isWriter'] && ! $quiet)
            <p class="mt-6 rounded-2xl bg-peach-light p-4 text-navy">{{ __('এ বছর আপনার কোনো লেখা এখনও বেরোয়নি। যখন মন চায়, পাঠান; আমরা অপেক্ষায় আছি।') }} <a href="{{ Url::to('/submit') }}" class="font-bold underline underline-offset-4">{{ __('লেখা পাঠান') }} →</a></p>
        @endif

        @if ($y['reader'])
            <h3 class="mt-6 text-lg font-extrabold">{{ __('পাঠক হিসেবে') }}</h3>
            <dl class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach ($y['reader'] as [$label, $value])
                    <div class="{{ $tile }}"><dt class="text-sm text-ink2">{{ __($label) }}</dt><dd class="mt-1 font-display text-2xl font-extrabold leading-tight tabular-nums">{{ $value }}</dd></div>
                @endforeach
            </dl>
            <p class="mt-2 text-sm text-ink2">{{ __('পড়ার হিসাব এক বছর রাখা হয়, আর “পড়ার ইতিহাস” চালু থাকলে তবেই; তাই সংখ্যাগুলো আসলের চেয়ে কম হতে পারে।') }}</p>
        @endif

        <h3 class="mt-8 text-lg font-extrabold">{{ __('বন্ধুদের দেখান') }}</h3>
        @include('partials.my-card', ['card' => $y['card'], 'text' => $y['text']])
        <p class="mt-6"><a href="{{ Url::to('/account/soptaho') }}" class="inline-flex min-h-11 items-center font-bold text-sky-night underline underline-offset-4">{{ __('আমার সপ্তাহ') }} →</a></p>
        </div>
    </x-account-shell>
</x-layouts.app>
