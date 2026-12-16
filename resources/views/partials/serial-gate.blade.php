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
</section>
