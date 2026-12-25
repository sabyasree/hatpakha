{{-- D487 (UX reviews, decision 5): the language link in the computer's header. Pages stay in one language, so for a
     reader it is never a toggle:
       - the page has a twin in the other language (the same pairs as hreflang: $seo->alternates) → two real links,
         "বাংলা" and "English", the page's own marked aria-current;
       - no twin → what partials/language-switch has shown since 2026-12-22, unchanged: a guest on a Bengali page gets
         the plain link "English pages", an English page gets "বাংলা পত্রিকা" (each to the other side's front door); the
         sign-in, register and account pages, and a signed-in reader on a Bengali page, keep their interface-language
         switch (D169, D460).
     $langWhere: 'header' (a pill) or 'panel' (a row inside the "আরও" panel under 1024px). --}}
@php
    $lgEn = (bool) ($hpEnglish ?? false);
    $lgOther = $lgEn ? 'bn' : 'en';
    $lgTwin = $seo->alternates[$lgOther] ?? null;
    $lgOwn = request()->is(...\App\Http\Middleware\SiteLocale::OWN_PAGES);
    $lgPill = 'inline-flex h-11 flex-none items-center whitespace-nowrap px-3 text-[15px] font-bold';
@endphp
@if ($lgTwin && ! $lgOwn)
    <span data-lang-twin class="inline-flex flex-none overflow-hidden rounded-full border-2 border-navy bg-white" role="group" aria-label="{{ $lgEn ? 'Language' : __('ভাষা') }}">
        <a href="{{ $lgEn ? $lgTwin : $seo->canonical }}" lang="bn" hreflang="bn" @unless ($lgEn) aria-current="page" @endunless class="{{ $lgPill }} {{ $lgEn ? 'hover:bg-peach-light' : 'bg-navy text-white' }}">বাংলা</a>
        <a href="{{ $lgEn ? $seo->canonical : $lgTwin }}" lang="en" hreflang="en" @if ($lgEn) aria-current="page" @endif class="{{ $lgPill }} {{ $lgEn ? 'bg-navy text-white' : 'hover:bg-peach-light' }}">English</a>
    </span>
@else
    @include('partials.language-switch', ['class' => ($langWhere ?? 'header') === 'header' ? $lgPill.' gap-1.5 rounded-full hover:bg-peach-light' : 'inline-flex min-h-11 items-center gap-1.5 font-bold hover:text-red'])
@endif
