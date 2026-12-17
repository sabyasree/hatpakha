{{-- D436 (owner: "to read more than 3 episodes, they need to login. Payment not required"): shown to a guest in place of
     the rest of an episode after the third. The text above it was cut on the server (App\Support\SerialGate); no ad sits
     inside this box. After signing in (or opening an account) the reader comes back to this episode (?next=). --}}
@php
    $gateNext = rawurlencode(\App\Support\SerialGate::next($post));
@endphp
<section id="porte-thakun" data-serial-gate aria-labelledby="serial-gate-h" class="my-8 rounded-2xl border-2 border-navy bg-peach-light p-5 text-center shadow-[4px_4px_0_#13212C] sm:p-7">
    <h2 id="serial-gate-h" class="font-display text-3xl font-extrabold leading-tight">বাকিটা পড়তে সাইন ইন করুন</h2>
    <p class="mx-auto mt-3 max-w-[46ch] text-lg leading-relaxed">হাতপাখায় পড়া সবসময় বিনামূল্যে। এই ধারাবাহিকের চতুর্থ পর্ব থেকে পড়তে শুধু একবার সাইন ইন করুন, বা বিনামূল্যে অ্যাকাউন্ট খুলুন।</p>
    <div class="mx-auto mt-5 grid max-w-[420px] gap-3">
        @if (\App\Auth\GoogleSignIn::ready())
            <a href="{{ \App\Support\Url::to('/login/google') }}?next={{ $gateNext }}" rel="nofollow" class="flex min-h-14 items-center justify-center gap-3 rounded-full border-2 border-navy bg-white px-5 text-lg font-bold hover:bg-sky-tint">
                <span aria-hidden="true" class="flex h-8 w-8 items-center justify-center rounded-full bg-navy font-display text-lg font-extrabold text-white">G</span>
                <span>Google দিয়ে ঢুকুন</span></a>
        @endif
        <a href="{{ \App\Support\Url::to('/login') }}?next={{ $gateNext }}" rel="nofollow" class="flex min-h-14 items-center justify-center rounded-full bg-navy px-5 text-lg font-bold text-white">সাইন ইন করুন</a>
        <a href="{{ \App\Support\Url::to('/register') }}?next={{ $gateNext }}" rel="nofollow" class="flex min-h-14 items-center justify-center rounded-full bg-red px-5 text-lg font-bold text-white">বিনামূল্যে অ্যাকাউন্ট খুলুন</a>
    </div>
    <p class="mt-4 text-sm font-semibold text-ink2">টাকা লাগে না। সাইন ইন করার পরে এই পর্বেই ফিরে আসবেন।</p>
    @if ($post->serial?->isPublic())
        <p class="mt-1 text-sm"><a href="{{ $post->serial->url() }}" class="inline-flex min-h-11 items-center font-bold underline">প্রথম তিনটি পর্ব সবার জন্য খোলা: সব পর্ব দেখুন</a></p>
    @endif
    {{-- D438: one question for a guest who stays at the box without signing in (shown by the script after a while, or
         when they come back to the tab). One tap; a few words if they like. Nothing about the reader is kept. --}}
    <div data-gate-why="{{ $post->id }}" hidden class="mx-auto mt-5 max-w-[460px] border-t border-rule pt-4 text-left">
        <p class="font-bold" id="gate-why-h">সাইন ইন করছেন না? কেন, এক চাপে জানাবেন?</p>
        <div class="mt-3 flex flex-wrap gap-2" role="group" aria-labelledby="gate-why-h">
            @foreach (\App\Support\ReaderSignals::GATE as $key => $label)
                <button type="button" data-why="{{ $key }}" aria-pressed="false" class="min-h-11 rounded-full border-2 border-navy bg-white px-4 text-sm font-bold hover:bg-sky-tint aria-pressed:bg-navy aria-pressed:text-white">{{ $label }}</button>
            @endforeach
        </div>
        <div data-why-more hidden class="mt-3">
            <label for="gate-why-note" class="text-sm font-bold">চাইলে দু'কথা লিখুন <span class="font-normal text-ink2">(না লিখলেও চলে)</span></label>
            <textarea id="gate-why-note" rows="2" maxlength="{{ \App\Support\ReaderSignals::NOTE_MAX }}" class="mt-1 w-full rounded-xl border-2 border-navy bg-white p-2"></textarea>
            <button type="button" data-why-send class="mt-2 min-h-11 rounded-full bg-navy px-5 text-sm font-bold text-white">পাঠান</button>
        </div>
        <p data-why-thanks hidden class="mt-3 font-bold" role="status">ধন্যবাদ, জানলাম।</p>
    </div>
</section>
