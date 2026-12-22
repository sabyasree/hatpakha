{{-- The picture of a children's printable as it prints (App\Support\KidsPreviews; made by scripts/make-kids-previews.cjs).
     The sheets are drawn in the browser, so without this a search engine sees no picture of them (Google Images, Bing
     Images, a page preview with JavaScript off). Shown only when the file is there; never printed.
     @include('partials.kids-preview', ['slug' => $p['slug'], 'name' => $p['h1']]) --}}
@php
    $kpSrc = \App\Support\KidsPreviews::image($slug);
    $kpSize = $kpSrc ? \App\Support\KidsPreviews::size($slug) : null;
@endphp
@if ($kpSrc && $kpSize)
    <figure data-kids-preview class="mx-auto mt-6 max-w-md rounded-2xl border-2 border-rule bg-white p-2 print:hidden">
        <img src="{{ $kpSrc }}" alt="{{ \App\Support\KidsPreviews::alt($name) }}" width="{{ $kpSize[0] }}" height="{{ $kpSize[1] }}" loading="lazy" decoding="async" class="block h-auto w-full">
        <figcaption class="mt-2 text-center text-sm text-ink2">{{ $name }}: {{ ($lang ?? 'en') === 'bn' ? 'ছাপলে পাতাটি এমন দেখায়' : 'what the printed sheet looks like' }}</figcaption>
    </figure>
@endif
