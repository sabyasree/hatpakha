{{-- D393/D433: under every English tool, the reading part begins (one navy rule): the next step and a way to send it on,
     the first in-content ad (after the tool and its result, never between the controls and Print), then how to use it. --}}
@php
    $u = $shareUrl ?? \App\Support\Printables::url($slug);
    $tag = fn (string $src) => $u.'?'.http_build_query(['utm_source' => $src, 'utm_medium' => 'tool-share', 'utm_campaign' => $slug]);
    $line = ($h1 ?? $tool['name']).': free';
    $nextSlug = (\App\Support\Printables::RELATED[$slug] ?? [])[0] ?? null;
@endphp
<div class="tl-after print:hidden">
    <div class="tl-onward">
        @if ($nextSlug)<a href="{{ \App\Support\Printables::link($nextSlug) }}" class="tl-next">Next: {{ \App\Support\Printables::LIST[$nextSlug]['name'] }} →</a>@endif
        <x-tool.share label="Send it to a friend:" :copy="$tag('copy')" copy-label="Copy link" copied="✓ Copied" :links="[
            ['Facebook', \App\Support\ShareTags::facebook($tag('facebook')), 'Share on Facebook'],
            ['Pinterest', 'https://pinterest.com/pin/create/button/?url='.rawurlencode($tag('pinterest')).'&description='.rawurlencode(\App\Support\ShareTags::add($line, 'printable')), 'Save to Pinterest'],
            ['Email', 'mailto:?subject='.rawurlencode($line).'&body='.rawurlencode($tag('email')), 'Send by email'],
        ]" />
    </div>
</div>

<x-tool.ad spot="english" />

<x-tool.steps :steps="$steps ?? []" heading="How to use it" />
