{{-- D474: স্পনসর: the bookings, those waiting for the owner first. Each with its words as readers see them, its days,
     its payment and its counts. Approve and decline are the owner's clicks. Admins only. --}}
@php
    $n = fn ($v) => \App\Support\Bn::num((string) $v);
    $status = \App\Support\Lang::t(\App\Models\SponsorBooking::STATUS);
    $mark = ['paid_waiting' => 'bad', 'paid_late' => 'bad', 'scheduled' => 'wait', 'live' => 'ok', 'ended' => 'off', 'declined' => 'off'];
    $waiting = $bookings->whereIn('status', ['paid_waiting', 'paid_late'])->count();
@endphp
<x-filament-panels::page>
    <style>
        .hp-s-cards { display: grid; gap: .75rem; grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr)); }
        .hp-s-card { border: 1px solid rgba(127,127,127,.22); border-radius: .9rem; padding: .9rem 1rem; }
        .hp-s-card b { display: block; font-size: 1.6rem; line-height: 1.25; }
        .hp-s-need { border: 2px solid #CB1B32; }
        .hp-s-muted { font-size: .875rem; opacity: .75; }
        .hp-s-item { border: 1px solid rgba(127,127,127,.22); border-radius: .9rem; padding: 1rem; margin-bottom: .75rem; scroll-margin-top: 5rem; }
        .hp-s-head { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; justify-content: space-between; }
        .hp-s-mark { display: inline-block; border-radius: 999px; padding: .1rem .6rem; font-size: .8rem; font-weight: 700; white-space: nowrap; }
        .hp-s-ok { background: #13212C; color: #FFFFFF; }
        .hp-s-wait { background: #FBEBD8; color: #13212C; }
        .hp-s-bad { background: #CB1B32; color: #FFFFFF; }
        .hp-s-off { background: #E8DCCB; color: #13212C; }
        .hp-s-preview { background: #FFFFFF; color: #13212C; border: 2px solid #E8DCCB; border-radius: .9rem; padding: .75rem 1rem; margin: .6rem 0; max-width: 40rem; }
        .hp-s-preview img { display: block; width: 100%; max-width: 20rem; border-radius: .5rem; margin-bottom: .5rem; }
        .hp-s-grid { display: grid; gap: .25rem 1.5rem; grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr)); font-size: .92rem; }
        .hp-s-acts { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: .75rem; }
    </style>

    <div class="hp-s-cards">
        <div class="hp-s-card {{ $waiting ? 'hp-s-need' : '' }}"><b>{{ $n($waiting) }}</b>{{ __('আপনার দেখার অপেক্ষায়') }}</div>
        <div class="hp-s-card"><b>{{ $n($bookings->where('status', 'live')->count()) }}</b>{{ __('এখন চলছে') }}</div>
        <div class="hp-s-card"><b>{{ $n($bookings->where('status', 'scheduled')->count()) }}</b>{{ __('দিন ঠিক, শুরু হয়নি') }}</div>
        <div class="hp-s-card"><b>{{ $n($unpaid) }}</b>{{ __('ফর্ম ভরেছেন, টাকা দিচ্ছেন') }}</div>
    </div>
    <p class="hp-s-muted">{{ $auto ? __('নিজে থেকে চলা কাজ চালু: যে লেখা পরিষ্কার নিয়মের মধ্যে, তা নিজের দিনে নিজে বসে। ছবি থাকলে বা সন্দেহ থাকলে এখানে অপেক্ষা করে।') : __('নিজে থেকে চলা কাজ বন্ধ: প্রতিটি বুকিং আপনার অনুমোদনের অপেক্ষায় থাকে।') }}
        {{ __('ফিরিয়ে দিলে পুরো টাকা ফেরত যায়, আর স্পনসর ই-মেল পান।') }}</p>
    @unless ($on)<p class="hp-s-muted">{{ __('Razorpay-এর চাবি দেওয়া নেই, তাই বিজ্ঞাপনের পাতায় বুকিংয়ের ফর্ম দেখানো হচ্ছে না। টাকা-পয়সা পাতায় দেখুন কী যোগ করতে হবে।') }}</p>@endunless

    @forelse ($bookings as $b)
        <div class="hp-s-item" id="b{{ $b->id }}" wire:key="sb-{{ $b->id }}">
            <div class="hp-s-head">
                <strong>{{ $b->sponsor }} · {{ __(\App\Support\Sponsors::PLACES[$b->placement]['name'] ?? $b->placement) }}</strong>
                <span class="hp-s-mark hp-s-{{ $mark[$b->status] ?? 'wait' }}">{{ $status[$b->status] ?? $b->status }}</span>
            </div>
            <div class="hp-s-preview">
                @if ($b->imageUrl())<img src="{{ $b->imageUrl() }}" alt="">@endif
                <span class="hp-s-muted">{{ __('সৌজন্যে') }}</span><br>
                <strong>{{ $b->sponsor }}</strong>: {{ $b->text }}<br>
                <a href="{{ $b->url }}" target="_blank" rel="noopener nofollow" style="text-decoration:underline; word-break: break-all">{{ $b->url }}</a>
            </div>
            @php
                [$why, $detail] = \App\Support\Sponsors::waits($b);
                $plan = $b->status === 'paid_waiting' ? \App\Support\Sponsors::plan($b) : null;
                $whyText = ['late' => __('টাকা দেরিতে এসেছে: বেছে নেওয়া দিনগুলো আর ধরে রাখা ছিল না।'), 'clash' => __('এই দিনগুলোতে একই জায়গায় অন্য একটি বুকিং আছে।'),
                    'picture' => __('ছবি আছে: ছবি এআই দেখে না, একজন মানুষের চোখ দরকার।'), 'flagged' => __('পড়ে সন্দেহ হয়েছে:'), 'ai_off' => __('এআই বন্ধ বা পড়তে পারেনি, তাই কেউ পড়েনি: নিজে পড়ে নিন।'),
                    'unread' => __('এআই এখনও পড়েনি; দশ মিনিটের মধ্যে পড়বে।')][$why] ?? null;
            @endphp
            @if ($whyText)<p data-sp-why="{{ $why }}"><strong>{{ __('কেন অপেক্ষায়:') }}</strong> {{ $whyText }} @if ($why === 'flagged'){{ $detail }}@endif</p>
            @elseif ($b->screen_reason)<p><strong>{{ $b->screen === 'ok' ? __('এআই বলছে ঠিক আছে:') : __('কেন অপেক্ষায়:') }}</strong> {{ $b->screen_reason }}</p>@endif
            @if ($plan && $plan['clash'])<p data-sp-clash><strong>{{ __('অনুমোদন করা যাবে না:') }}</strong> {{ $plan['next'] ? __('পরের ফাঁকা দিন:').' '.\App\Support\Bn::date($plan['next']).' '.__('থেকে').' '.\App\Support\Bn::date($plan['next']->copy()->addDays((int) $b->days - 1)) : __('সামনের তিন মাসে ফাঁকা দিন নেই; ফিরিয়ে দিলে টাকা ফেরত যাবে।') }}</p>
            @elseif ($plan && $plan['moved'])<p data-sp-moved><strong>{{ __('শুরুর দিন পেরিয়ে গেছে:') }}</strong> {{ __('এখন অনুমোদন দিলে পুরো সময়টাই চলবে:') }} {{ \App\Support\Bn::date($plan['from']) }} {{ __('থেকে') }} {{ \App\Support\Bn::date($plan['to']) }}</p>@endif
            <div class="hp-s-grid">
                <div><span class="hp-s-muted">{{ __('কবে') }}:</span> {{ $b->placement === 'letter' ? ($b->newsletter_id ? __('চিঠিতে গেছে') : __('পরের ফাঁকা সাপ্তাহিক চিঠিতে')) : \App\Support\Sponsors::dates($b) }}</div>
                <div><span class="hp-s-muted">{{ __('টাকা') }}:</span> {{ $b->payment ? $n($b->payment->rupees()).' · '.$b->payment->receipt() : '—' }}</div>
                <div><span class="hp-s-muted">{{ __('যোগাযোগ') }}:</span> {{ $b->contact_name }}, {{ $b->email }}@if ($b->phone), {{ $b->phone }}@endif</div>
                <div><span class="hp-s-muted">{{ __('দেখা · চাপা') }}:</span> {{ $n($b->views) }} · {{ $n($b->clicks) }}</div>
            </div>
            @if (in_array($b->status, ['paid_waiting', 'paid_late', 'scheduled', 'live'], true))
                <div class="hp-s-acts">
                    @if ($b->status === 'paid_waiting' && ! $plan['clash'])<x-filament::button size="sm" wire:click="approve({{ $b->id }})">{{ __('অনুমোদন দিন') }}</x-filament::button>@endif
                    @if ($b->status === 'paid_late' || ($plan && $plan['clash'] && $plan['next']))<x-filament::button size="sm" wire:click="nextFree({{ $b->id }})" wire:confirm="{{ __('বুকিংটি পরের ফাঁকা দিনগুলো পাবে, অনুমোদিত হবে, আর স্পনসর ই-মেলে নতুন দিন জানবেন। দেবেন?') }}">{{ __('পরের ফাঁকা দিন দিন ও অনুমোদন করুন') }}</x-filament::button>@endif
                    <x-filament::button size="sm" color="danger" outlined wire:click="decline({{ $b->id }})" wire:confirm="{{ __('বুকিংটি বাতিল হবে, পুরো টাকা ফেরত যাবে আর স্পনসর ই-মেল পাবেন। ফিরিয়ে দেবেন?') }}">{{ in_array($b->status, ['paid_waiting', 'paid_late'], true) ? __('ফিরিয়ে দিন ও টাকা ফেরত দিন') : __('বন্ধ করুন ও টাকা ফেরত দিন') }}</x-filament::button>
                </div>
            @endif
        </div>
    @empty
        <x-filament::section>
            <p class="hp-s-muted">{{ __('এখনও কোনো বুকিং নেই। কেউ বিজ্ঞাপনের পাতা থেকে জায়গা নিয়ে টাকা দিলে এখানে দেখা যাবে: কী লিখেছেন, কোন দিন, কত টাকা।') }}</p>
        </x-filament::section>
    @endforelse
</x-filament-panels::page>
