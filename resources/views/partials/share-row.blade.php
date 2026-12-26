{{-- Sending the piece on (desktop reading, owner-approved 2026-12; was a stack of full-width buttons in after-piece, D241):
     the same actions as one compact row that wraps, straight under the response card on every screen. A red outline on
     WhatsApp, so the one solid red button on screen stays "মতামত পাঠান". The rail's and the top's share icon scroll here on a
     computer (app.js, data-share-block). $post, $saved. --}}
@php
    use App\Support\Url;
    $kids = $post->isKids();
    $saved ??= auth()->check() && \Illuminate\Support\Facades\DB::table('saved_posts')->where(['user_id' => auth()->id(), 'post_id' => $post->id])->exists();
    $loginNext = Url::to('/login').'?next='.rawurlencode(parse_url($post->url(), PHP_URL_PATH).'#reactions');
    $btn = 'flex min-h-11 items-center justify-center gap-1.5 rounded-full border-2 px-4 font-bold';
@endphp
<div data-md-skip id="share" data-share-block class="mb-8 scroll-mt-24 rounded-2xl transition-shadow">
    <p class="text-center text-sm font-bold text-ink2">{{ __('ভালো লাগলে বন্ধুকে পাঠান') }}</p>
    <div class="mt-2 flex flex-wrap items-center justify-center gap-2" data-share-row>
        <a href="https://wa.me/?text={{ rawurlencode(($post->share_text ?: $post->title).' — '.$post->url()) }}" rel="noopener" target="_blank" class="{{ $btn }} border-red bg-white text-red" aria-label="{{ __('হোয়াটসঅ্যাপে পাঠান') }}">{{ __('হোয়াটসঅ্যাপ') }}</a>
        <a href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($post->url()) }}" rel="noopener" target="_blank" class="{{ $btn }} border-navy bg-white" aria-label="{{ __('ফেসবুকে শেয়ার') }}">{{ __('ফেসবুক') }}</a>
        {{-- D391: Telegram, read a lot in Bangladesh --}}
        <a href="https://t.me/share/url?url={{ rawurlencode($post->url()) }}&amp;text={{ rawurlencode($post->share_text ?: $post->title) }}" rel="noopener" target="_blank" class="{{ $btn }} border-navy bg-white" aria-label="{{ __('টেলিগ্রামে পাঠান') }}">{{ __('টেলিগ্রাম') }}</a>
        @auth
            <form method="POST" action="{{ route('save', $post) }}" data-toggle="save">@csrf
                <button class="{{ $btn }} border-navy {{ $saved ? 'bg-navy text-white' : 'bg-white' }}" aria-pressed="{{ $saved ? 'true' : 'false' }}"
                    data-on="{{ __('✓ তালিকায় আছে') }}" data-off="{{ __('পরে পড়ব') }}">{{ $saved ? __('✓ তালিকায় আছে') : __('পরে পড়ব') }}</button>
            </form>
        @else
            <a href="{{ $loginNext }}" class="{{ $btn }} border-navy bg-white">{{ __('পরে পড়ব') }}</a>
        @endauth
        {{-- D362: the piece as an A4 sheet to save as PDF or print (logo, ISSN, the writer's card and QR codes) --}}
        @if ($post->isLive())
            <a href="{{ route('piece.print', ['slug' => $post->slug]) }}/" rel="nofollow" class="{{ $btn }} border-navy bg-white" title="{{ __('PDF হিসেবে রাখুন বা ছাপুন') }}">{{ __('PDF / ছাপুন') }}</a>
        @endif
        <button type="button" data-copy="{{ $post->url() }}" data-copied="{{ __('✓ কপি হয়েছে') }}" class="{{ $btn }} border-navy bg-white">{{ __('লিংক কপি') }}</button>
    </div>
    @if ($post->isLive() && ! $kids)
        <p class="mt-3 text-center text-sm text-ink2"><span aria-hidden="true" class="font-serif text-lg text-red">❝</span> {{ __('কোনো লাইন ভালো লাগল? আঙুল চেপে ধরে লাইনটা বেছে নিন, তারপর “এই লাইন শেয়ার করুন” টিপুন। হাতপাখার কার্ড হয়ে যাবে।') }}</p>
    @endif
    <div class="mt-1 flex flex-wrap items-center justify-center gap-x-5">
        <a href="{{ Url::to('/pathoker-pochhondo') }}" class="flex min-h-11 w-fit items-center font-bold text-sky-night underline">{{ __('পাঠকের পছন্দের লেখা দেখুন') }}</a>
        {{-- D330 (UX panel): one quiet way from a piece into the games --}}
        @unless ($kids)
            @php
                $hpQuiz = \App\Support\WeeklyQuiz::live();
            @endphp
            <a href="{{ Url::to($hpQuiz ? '/khela/quiz' : '/khela/dhadha') }}" class="flex min-h-11 w-fit items-center text-center font-bold text-sky-night underline" data-share-last>{{ $hpQuiz ? __('এ সপ্তাহের লেখা থেকে পাঁচটা প্রশ্ন: পত্রিকার কুইজ →') : __('পড়া শেষ? আজকের ধাঁধাটা একবার দেখবেন? →') }}</a>
        @endunless
    </div>
</div>
