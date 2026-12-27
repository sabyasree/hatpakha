{{-- D527: every kind of sheet a page prints, as a picture (App\Support\SheetPictures; scripts/make-sheet-pictures.cjs). The
     sheets are drawn in the reader's browser, so without these image search sees none of them. Never printed.
     Needs $sheets (SheetPictures::for), $name (the page's heading); $lang 'bn' on the Bengali page. --}}
@php
    $sgBn = ($lang ?? 'en') === 'bn';
    $sgPin = \App\Support\PinterestPrintables::picture($slug);   // the tall picture Pinterest should save, where one is made
@endphp
<section class="sg print:hidden" aria-labelledby="sheets-h" data-sheet-gallery>
    <h2 class="tl-h2" id="sheets-h">{{ $sgBn ? 'পাতাগুলো দেখতে এমন' : 'See the sheets' }}</h2>
    <ul>
        @foreach ($sheets as [$src, $w, $h, $label])
            <li><figure><img src="{{ $src }}" width="{{ $w }}" height="{{ $h }}" loading="lazy" decoding="async" alt="{{ $sgBn ? $name.': '.$label : $label.': '.$name.', free printable sheet' }}" @if ($sgPin) data-pin-media="{{ $sgPin }}" data-pin-description="{{ $name }}: free printable" @endif><figcaption>{{ $label }}</figcaption></figure></li>
        @endforeach
    </ul>
</section>
