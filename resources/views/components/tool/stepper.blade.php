@props(['id', 'label', 'min' => 0, 'max' => 9999, 'step' => 1, 'value' => null, 'less' => 'Less', 'more' => 'More', 'hint' => null])
{{-- D433: a count: [− | value | +], 44px end buttons. The buttons move by "step" (use 10 for "how many") and fire an
     "input" event on the field, so the page script only listens to the field. Extra attributes go on the <input>. --}}
<div class="tl-f">
    <label for="{{ $id }}" class="tl-label">{{ $label }}</label>
    <div class="tl-step">
        <button type="button" data-tl-step="-{{ $step }}" aria-controls="{{ $id }}" aria-label="{{ $less }}">−</button>
        <input id="{{ $id }}" type="number" inputmode="numeric" min="{{ $min }}" max="{{ $max }}" @if ($value !== null) value="{{ $value }}" @endif {{ $attributes->merge(['class' => 'tl-input']) }}>
        <button type="button" data-tl-step="{{ $step }}" aria-controls="{{ $id }}" aria-label="{{ $more }}">+</button>
    </div>
    @if ($hint)<p class="tl-hint">{{ $hint }}</p>@endif
</div>
