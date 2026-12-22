{{-- One English piece on the English home page (english-home.blade.php): $p, and $as = 'lead' (the newest, large),
     'row' (a list line with a small cover) or 'card' (cover on top). Title, writer, section, date and an opening line;
     the cover is the piece's own picture or its title card. English words and Latin digits throughout. --}}
@php
    $epWriter = $p->authors->first()?->publicName();
    $epKind = \App\Support\EnglishHome::KINDS[$p->section?->slug][0] ?? null;
    $epDate = $p->published_at?->copy()->timezone('Asia/Kolkata')->format('j F Y');
    $epMeta = implode(' · ', array_filter([$epWriter, ($showKind ?? true) ? $epKind : null, $epDate]));
    $epLine = \App\Support\EnglishHome::line($p, $as === 'lead' ? 220 : 120);
@endphp
@if ($as === 'lead')
    <a href="{{ $p->url() }}" class="group block" data-en-piece>
        <x-title-card :post="$p" class="border-2 border-navy" />
        <span class="mt-3 block font-display text-3xl font-extrabold leading-tight group-hover:text-red sm:text-4xl">{{ $p->title }}</span>
        @if ($epLine !== '')<span class="mt-2 block font-serif text-lg leading-relaxed text-ink2">{{ $epLine }}</span>@endif
        <span class="mt-2 block text-base font-semibold text-ink2">{{ $epMeta }}</span>
    </a>
@elseif ($as === 'row')
    <a href="{{ $p->url() }}" class="group flex items-start gap-4 py-4" data-en-piece>
        @if ($p->hasCardImage())
            <picture class="contents">{!! \App\Support\Images::source($p->featured_image_path, '88px') !!}<img src="{{ asset($p->featured_image_path) }}" alt="" loading="lazy" width="88" height="88" class="h-[88px] w-[88px] flex-none rounded-xl border-2 border-navy object-cover"></picture>
        @else
            <x-title-card :post="$p" size="sm" class="h-[88px] w-[88px] flex-none !aspect-square !rounded-xl border-2 border-navy" />
        @endif
        <span class="min-w-0">
            <span class="block font-serif text-xl font-bold leading-snug group-hover:text-red">{{ $p->title }}</span>
            @if ($epLine !== '')<span class="mt-0.5 line-clamp-2 font-serif text-base leading-snug text-ink2">{{ $epLine }}</span>@endif
            <span class="mt-1 block text-base text-ink2">{{ $epMeta }}</span>
        </span>
    </a>
@else
    <a href="{{ $p->url() }}" class="group flex h-full flex-col" data-en-piece>
        <x-title-card :post="$p" class="border-2 border-navy" />
        @if ($p->hasCardImage())<span class="mt-2 block font-serif text-xl font-bold leading-snug group-hover:text-red">{{ $p->title }}</span>@endif
        @if ($epLine !== '')<span class="mt-1 line-clamp-3 font-serif text-base leading-snug text-ink2">{{ $epLine }}</span>@endif
        <span class="mt-1 block text-base font-semibold text-ink2">{{ $epMeta }}</span>
    </a>
@endif
