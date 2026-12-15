@props(['links' => [], 'copy' => null, 'copyLabel' => 'Copy link', 'copied' => '✓ Copied', 'label' => null])
{{-- D433: "send it to a friend" as one quiet line of links (app.js copies [data-copy]). links: [[label, href, aria-label?], ...] --}}
<div {{ $attributes->merge(['class' => 'tl-share']) }} data-tool-share>
    @if ($label)<span>{{ $label }}</span>@endif
    @foreach ($links as $l)<a href="{{ $l[1] }}" @if (! str_starts_with($l[1], 'mailto:')) rel="noopener" target="_blank" @endif @if (isset($l[2])) aria-label="{{ $l[2] }}" @endif>{{ $l[0] }}</a>@endforeach
    @if ($copy)<button type="button" data-copy="{{ $copy }}" data-copied="{{ $copied }}">{{ $copyLabel }}</button>@endif
</div>
