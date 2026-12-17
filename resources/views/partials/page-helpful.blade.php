{{-- D439 (owner: "what about other pages like janun?"): one question at the end of a reference page or a tool. Yes is
     one tap; No opens one optional line. Drawn hidden and shown by the script, so without JavaScript nothing dead shows. --}}
@php
    $i = $en ? 1 : 0;
@endphp
<section data-helpful hidden @if ($en) lang="en" @endif aria-labelledby="helpful-h" class="mx-auto mb-2 mt-8 max-w-[760px] px-5">
    <div class="rounded-2xl border-2 border-navy bg-sky-tint p-4 sm:p-5">
        <div data-helpful-ask class="flex flex-wrap items-center gap-3">
            <h2 id="helpful-h" class="font-display text-xl font-extrabold">{{ $en ? 'Did this page help?' : 'এই পাতা কাজে লাগল?' }}</h2>
            <div class="flex gap-2" role="group" aria-labelledby="helpful-h">
                @foreach (\App\Support\ReaderSignals::PAGE as $key => $label)
                    <button type="button" data-helpful-a="{{ $key }}" aria-pressed="false" class="min-h-11 min-w-20 rounded-full border-2 border-navy bg-white px-5 font-bold hover:bg-peach-light aria-pressed:bg-navy aria-pressed:text-white">{{ $label[$i] }}</button>
                @endforeach
            </div>
        </div>
        <div data-helpful-more hidden class="mt-3">
            <label for="helpful-note" class="font-bold">{{ $en ? 'What were you looking for?' : 'কী খুঁজছিলেন?' }} <span class="font-normal text-ink2">{{ $en ? '(optional)' : '(না লিখলেও চলে)' }}</span></label>
            <textarea id="helpful-note" rows="2" maxlength="{{ \App\Support\ReaderSignals::NOTE_MAX }}" class="mt-1 w-full rounded-xl border-2 border-navy bg-white p-2"></textarea>
            <button type="button" data-helpful-send class="mt-2 min-h-11 rounded-full bg-navy px-5 font-bold text-white">{{ $en ? 'Send' : 'পাঠান' }}</button>
        </div>
        <p data-helpful-thanks hidden class="font-bold" role="status">{{ $en ? 'Thank you. Noted.' : 'ধন্যবাদ, জানলাম।' }}</p>
    </div>
</section>
