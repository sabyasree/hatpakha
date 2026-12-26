{{-- Part D: a person's own picture card ("আমার বছর", "আমার সপ্তাহ"), drawn on the phone like the piece cards (D374:
     Bengali letters join correctly only in a browser), nothing uploaded. Needs $card (title, name, lines, foot, file)
     and $text (the words to send with it). --}}
<div class="mt-6 max-w-xl" data-my-card='@json($card, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP)' data-text="{{ $text }}">
    <canvas data-my-canvas width="1080" height="1080" class="block h-auto w-full max-w-[420px] rounded-xl border border-rule" role="img" aria-label="{{ $card['title'] }}: {{ implode(', ', $card['lines']) }}"></canvas>
    <div class="mt-3 flex flex-wrap gap-2">
        <button type="button" data-my-share hidden class="flex h-12 items-center rounded-full bg-red px-5 font-bold text-white shadow-[3px_3px_0_#13212C]">{{ __('ছবিটি শেয়ার করুন') }}</button>
        <button type="button" data-my-download class="flex h-12 items-center rounded-full bg-navy px-5 font-bold text-white">{{ __('ছবিটি নামিয়ে নিন') }}</button>
        <a href="{{ \App\Support\ShareTags::whatsapp($text, 'reader') }}" target="_blank" rel="noopener" class="flex h-12 items-center rounded-full border-2 border-navy bg-white px-5 font-bold text-navy">{{ __('হোয়াটসঅ্যাপে লিখে পাঠান') }}</a>
    </div>
    <p data-my-msg class="mt-2 min-h-6 text-sm font-bold text-sky-night" role="status"></p>
    <p class="mt-1 text-sm text-ink2">{{ __('ছবিটি আপনার ফোনেই তৈরি হয়। আপনি নিজে না পাঠালে কেউ দেখে না।') }}</p>
</div>
@once<script src="{{ asset('js/hp-my-card.js') }}?v=3" defer></script>@endonce
