{{-- D453: opens the share card for one picked entry of পাঠকের কলম (partials/kolom-share-dialog). Without script it is a
     link to the entry's own page, which has every way to share. Needs $e (with its prompt), $theme; $dark on navy. --}}
<a href="{{ $e->url() }}" data-kolom-share data-theme="{{ $theme }}" data-body="{{ trim($e->body) }}" data-name="{{ $e->shownName() }}" data-url="{{ $e->url() }}"
    class="flex min-h-11 items-center gap-1.5 rounded-full border-2 px-4 font-bold {{ ($dark ?? false) ? 'border-white bg-navy text-white' : 'border-navy bg-white text-navy' }}">
    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15V3M7 8l5-5 5 5M5 13v6h14v-6"/></svg>শেয়ার করুন</a>
