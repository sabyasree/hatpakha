{{-- D433 (UX review): the Bengali tools' own menu strip, the twin of the English printables' bar (printables/partials/bar):
     বাংলা টুলস and the nine most used tools (fits 1280px; narrower screens scroll it), the page's own one underlined in red (aria-current). Drawn by the head partial at the
     top of the page's article, so it is full width by CSS (.tl-bar.tl-bar-in). $here: the page's slug, or null on the hub. --}}
@php
    $T = \App\Support\Tools::class;
    $here = ['unicode-to-bijoy' => 'bijoy-converter', 'bangla-typing-test' => 'bangla-typing'][$here ?? ''] ?? ($here ?? null);
    $items = ['bijoy-converter' => 'বিজয় ⇄ ইউনিকোড', 'bangla-application-letter' => 'দরখাস্ত ও চিঠি', 'bangla-typing' => 'বাংলা টাইপিং',
        'bangla-invitation-card' => 'নিমন্ত্রণপত্র', 'gpa-calculator' => 'জিপিএ', 'bangla-date-converter' => 'বাংলা তারিখ',
        'photo-signature-resizer' => 'ছবি রিসাইজ', 'bangla-number-to-words' => 'সংখ্যা কথায়', 'bangla-handwriting-sheet' => 'হাতের লেখা'];
@endphp
{{-- 2026-12-22: a tool's English page has the English menu under the header instead (partials/english-strip, drawn by the layout) --}}
@if ((($variant ?? null)['lang'] ?? 'bn') !== 'en')
<nav aria-label="বাংলা টুলস" class="tl-bar tl-bar-in print:hidden">
    <div>
        <a href="{{ $T::url() }}" class="tl-bar-home"{!! $here === null ? ' aria-current="page"' : '' !!}>বাংলা টুলস</a>
        @foreach ($items as $s => $label)
            @isset($T::LIST[$s])<a href="{{ $T::url($s) }}"{!! $here === $s ? ' aria-current="page"' : '' !!}>{{ $label }}</a>@endisset
        @endforeach
    </div>
</nav>
@endif
