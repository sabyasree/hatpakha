{{-- The reading part's first lines on the three pages of App\Support\DotsAndDays, after the tool: send it on, then the
     first ad (after the tool and its controls, D379), then how to use it. Needs $p, $slug, $next (a slug of these pages). --}}
@php
    $C = \App\Support\DotsAndDays::class;
    $tag = fn (string $src) => $C::url($slug).'?'.http_build_query(['utm_source' => $src, 'utm_medium' => 'tool-share', 'utm_campaign' => $slug]);
    $line = $p['h1'].': free to print, no sign-up';
@endphp
<div class="tl-after print:hidden">
    {{-- D471: every dot-to-dot picture in one print job comes by e-mail; the sheets picked here stay free (the national-day pages have no pack: the page prints its whole kit) --}}
    @include('printables.partials.pack-teaser', ['plPackId' => in_array($slug, \App\Support\PrintablesList::PUZZLE_PACKS, true) ? $slug : null])
    <div class="tl-onward">
        <a href="{{ $C::url($next) }}" class="tl-next">Next: {{ $C::PAGES[$next]['title'] }} →</a>
        <x-tool.share label="Send it to a friend:" :copy="$tag('copy')" copy-label="Copy link" copied="✓ Copied" :links="[
            ['WhatsApp', 'https://wa.me/?text='.rawurlencode($line.' '.$tag('whatsapp')), 'Send on WhatsApp'],
            ['Facebook', 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($tag('facebook')), 'Share on Facebook'],
            ['Pinterest', 'https://pinterest.com/pin/create/button/?url='.rawurlencode($tag('pinterest')).'&description='.rawurlencode($line), 'Save to Pinterest'],
        ]" />
    </div>
</div>

<x-tool.ad spot="english" />

<x-tool.steps :steps="[[null, $p['steps']]]" heading="How to print" />
