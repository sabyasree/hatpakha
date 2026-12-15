@props(['icon' => 'print'])
{{-- D433: the page's one primary action (red). The label says the result: "Print 100 tickets", "২০টি কার্ড ছাপুন". --}}
<button type="button" {{ $attributes->merge(['class' => 'tl-print']) }}>
    @if ($icon === 'print')<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4v-7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v7h-2"/><path d="M7 14h10v7H7z"/></svg>
    @elseif ($icon === 'download')<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg>
    @endif
    <span>{{ $slot }}</span>
</button>
