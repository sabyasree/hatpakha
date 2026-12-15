@props(['wide' => false])
{{-- D433: the bench (the controls, default slot) beside the desk (named slot "desk": the mat and the print bar).
     Phone: the desk first (CSS order), full-bleed, and the print bar fixed above the site's bottom menu while the bench
     is on screen. Desktop (≥1024): controls 400px on the left, the desk sticky on the right. The controls come first in
     the HTML, so the keyboard reaches the fields before the Print button. tools.js wires [data-tl-bench]. --}}
<div {{ $attributes->merge(['class' => 'tl-bench'.($wide ? ' tl-wide' : '')]) }} data-tl-bench>
    <div class="tl-panel">{{ $slot }}</div>
    <div class="tl-desk-col">{{ $desk }}</div>
</div>
