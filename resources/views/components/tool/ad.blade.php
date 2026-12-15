@props(['spot', 'height' => 250])
{{-- D433: an ad in a tool page's reading part (the existing <x-ad-slot>: reserved height, lazy, labelled). Where it may go:
     after the tool and its result (first in-content ad, spot english|tool), between the guide and the FAQ (spot tool_faq).
     Never between the controls and the Print button, never above the h1 on a phone, never in print (print:hidden). --}}
<div class="tl-ad print:hidden">
    <x-ad-slot :spot="$spot" :height="$height" />
</div>
