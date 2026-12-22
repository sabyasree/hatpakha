@props(['post', 'line' => true, 'meta' => null, 'tile' => true])
{{-- One piece as a compact row (mobile UX review): picture or the small title card (A7), title, writer, a first line to invite the tap. --}}
@php
    $p = $post;
    $first = $line ? \Illuminate\Support\Str::limit(trim(html_entity_decode(strip_tags(\App\Support\Excerpt::lines((string) $p->body_html, 1)), ENT_QUOTES | ENT_HTML5)), 90) : null;
@endphp
<a href="{{ $p->url() }}" {{ $attributes->merge(['class' => 'flex items-center gap-4 py-3 hover:bg-peach-light/60']) }}>
    @if ($p->hasCardImage())
        <picture class="contents">{!! \App\Support\Images::source($p->featured_image_path, '88px') !!}<img src="{{ asset($p->featured_image_path) }}" alt="{{ $p->title }}" loading="lazy" width="88" height="88" class="h-[88px] w-[88px] flex-none rounded-xl border-2 border-navy object-cover"></picture>
    @elseif ($tile)
        <x-title-card :post="$p" size="sm" class="h-[88px] w-[88px] flex-none !aspect-square !rounded-xl border-2 border-navy" />
    @endif
    <span class="min-w-0">
        @if (\App\Support\Debut::is($p))<span class="mb-0.5 inline-block rounded-full border border-red bg-peach-light px-2 text-xs font-bold text-red-dark" data-debut>{{ \App\Support\EnglishMenu::isEnglishSection($p->section?->slug) ? 'New writer' : 'নতুন কলম' }}</span>@endif
        <span class="block font-serif text-[19px] font-bold leading-snug">{{ $p->title }}</span>
        @if ($first && $first !== $p->title)<span class="mt-0.5 line-clamp-2 font-serif text-[15px] leading-snug text-ink2">{{ $first }}</span>@endif
        <span class="mt-0.5 block text-base text-ink2">{{ $meta ?? (($p->authors->first()?->publicName() ?? '').($p->published_at ? ' · '.\App\Support\Bn::num((string) $p->published_at->year) : '')) }}</span>
    </span>
</a>
