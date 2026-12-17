{{-- D438: a writer says how sending a piece went. Opened from the receipt e-mail; saved only when the button is pressed. --}}
<x-layouts.app :seo="$seo">
    <section class="mx-auto max-w-[640px] px-5 py-12">
        <div class="font-hand text-2xl text-red">হাতপাখা</div>
        @if ($done)
            <h1 class="font-display text-4xl font-extrabold leading-tight">ধন্যবাদ</h1>
            <div class="mt-6 rounded-2xl border-2 border-navy bg-sky-tint p-5" role="status">
                <p class="font-bold">আপনার উত্তর পেয়েছি।</p>
                <p class="mt-1">লেখা পাঠানোর পথটা আরও সহজ করতে এই উত্তরগুলো আমরা পড়ি।</p>
            </div>
            <p class="mt-6"><a href="{{ \App\Support\Url::to('/account/writings') }}" class="inline-flex min-h-12 items-center rounded-full bg-navy px-6 font-bold text-white">আমার লেখা</a></p>
        @else
            <h1 class="font-display text-4xl font-extrabold leading-tight">লেখা পাঠাতে কেমন লাগল?</h1>
            <p class="mt-3 font-serif text-lg leading-relaxed text-ink2">একটি উত্তর বেছে নিন। চাইলে নিচে দু'কথা লিখুন: কী হলে আরও সহজ হত।</p>
            <form method="POST" action="{{ $action }}" class="mt-6">
                @csrf
                @error('answer')<p class="mb-3 font-semibold text-red" role="alert">একটি উত্তর বেছে নিন।</p>@enderror
                <fieldset class="grid gap-3">
                    <legend class="sr-only">লেখা পাঠাতে কেমন লাগল?</legend>
                    @foreach (\App\Support\ReaderSignals::WRITER as $key => $label)
                        <label class="flex min-h-14 cursor-pointer items-center gap-3 rounded-2xl border-2 border-navy px-4 text-lg font-bold has-[:checked]:bg-peach-light">
                            <input type="radio" name="answer" value="{{ $key }}" class="h-5 w-5 accent-[#13212C]" @checked(old('answer', $chosen) === $key) required>
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </fieldset>
                <label for="wf-note" class="mt-6 block font-bold">কী হলে আরও ভাল হত? <span class="font-normal text-ink2">(না লিখলেও চলে)</span></label>
                <textarea id="wf-note" name="note" rows="3" maxlength="{{ \App\Support\ReaderSignals::NOTE_MAX }}" class="mt-2 w-full rounded-2xl border-2 border-navy bg-white p-3 text-lg">{{ old('note') }}</textarea>
                <button type="submit" class="mt-5 inline-flex min-h-14 items-center rounded-full bg-red px-8 text-lg font-bold text-white">উত্তর পাঠান</button>
            </form>
        @endif
    </section>
</x-layouts.app>
