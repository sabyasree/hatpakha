@props(['for' => null, 'label', 'optional' => null, 'hint' => null])
{{-- D433: one field: label (navy 700), the control (default slot), a hint (14px, never bold). Give the control
     aria-describedby="{for}-hint" when there is a hint. "optional" is the words shown after the label: "(optional)", "(না দিলেও চলে)". --}}
<div {{ $attributes->merge(['class' => 'tl-f']) }}>
    @if ($for)<label for="{{ $for }}" class="tl-label">{{ $label }}@if ($optional) <span class="tl-opt">{{ $optional }}</span>@endif</label>
    @else<span class="tl-label">{{ $label }}@if ($optional) <span class="tl-opt">{{ $optional }}</span>@endif</span>@endif
    {{ $slot }}
    @if ($hint)<p class="tl-hint" @if ($for) id="{{ $for }}-hint" @endif>{{ $hint }}</p>@endif
</div>
