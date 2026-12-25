{{-- D108: follow a serial for an e-mail when a new episode comes out. Guests are sent to sign in and come back.
     D128: or, with no account, a notification on this phone. --}}
<div class="flex flex-wrap gap-2">
@auth
    <form method="POST" action="{{ route('serial.follow', $serial) }}">@csrf
        <button class="inline-flex h-12 items-center rounded-full {{ $following ? 'border-2 border-navy bg-white' : 'bg-red text-white' }} px-6 font-bold" aria-pressed="{{ $following ? 'true' : 'false' }}">
            {{ $following ? '✓ নতুন পর্বের খবর পাচ্ছেন' : 'নতুন পর্ব এলে জানান' }}</button>
    </form>
@else
    <a href="{{ \App\Support\Url::to('/login') }}?next={{ rawurlencode(parse_url($serial->url(), PHP_URL_PATH)) }}" class="inline-flex h-12 items-center rounded-full bg-red px-6 font-bold text-white">নতুন পর্ব এলে জানান</a>
@endauth
    <x-push-button :topic="'serial:'.$serial->id" off="🔔 নতুন পর্ব এলে ফোনে জানান" on="✓ নতুন পর্ব এলে ফোনে জানাব" />
</div>
{{-- Part D: without an account, by e-mail (shown only while the owner's switch is on; the address is confirmed first) --}}
@guest
    @if (\App\Support\SerialMail::on())
        <details id="serial-mail" class="group mt-2 scroll-mt-24" data-serial-mail @if (session('serial_mail') || $errors->serialMail->any()) open @endif>
            <summary class="inline-flex min-h-11 cursor-pointer list-none items-center gap-1 font-bold text-sky-night underline [&::-webkit-details-marker]:hidden">অ্যাকাউন্ট ছাড়া, ই-মেলে খবর চান? <span class="transition group-open:rotate-90" aria-hidden="true">›</span></summary>
            @if (session('serial_mail'))
                <p class="mt-2 rounded-xl bg-sky-tint p-3 font-semibold text-sky-night" role="status">{{ session('serial_mail') }}</p>
            @else
                <form method="POST" action="{{ route('serial.mail', $serial) }}" class="mt-2 max-w-md">
                    @csrf
                    <div aria-hidden="true" class="absolute -left-[9999px] h-px w-px overflow-hidden"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                    <label class="block"><span class="mb-1 block font-bold">আপনার ই-মেল</span>
                        <input type="email" name="email" required maxlength="190" autocomplete="email" value="{{ old('email') }}" class="block h-12 w-full rounded-xl border-2 border-navy bg-white px-4 text-lg"></label>
                    @if ($errors->serialMail->has('email'))<p class="mt-2 font-semibold text-red" role="alert">{{ $errors->serialMail->first('email') }}</p>@endif
                    <x-turnstile action="newsletter" class="mt-2" :lazy="true" appearance="interaction-only" />
                    <button class="mt-2 flex h-12 items-center rounded-full bg-navy px-6 font-bold text-white">নতুন পর্ব এলে ই-মেলে জানান</button>
                    <p class="mt-2 text-sm text-ink2">শুধু এই ধারাবাহিকের নতুন পর্বের খবর যাবে। প্রথমে একটি লিংক পাঠাব, তাতে টিপে ঠিকানাটি নিশ্চিত করবেন। যে কোনো চিঠি থেকে এক টোকায় বন্ধ করা যায়।</p>
                </form>
            @endif
        </details>
    @endif
@endguest
