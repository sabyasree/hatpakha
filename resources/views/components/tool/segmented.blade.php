@props(['name', 'label', 'options' => [], 'value' => null, 'hint' => null])
{{-- D433: an exclusive choice of 2–4 short options. Real radios (name=…); extra attributes (data-x) go on every radio.
     options: [value => label] or [value => [label, small line]]. The page script reads input[name=…]:checked. --}}
<div class="tl-f">
    <span class="tl-label" id="{{ $name }}-l">{{ $label }}</span>
    <div class="tl-seg" role="radiogroup" aria-labelledby="{{ $name }}-l">
        @foreach ($options as $v => $o)
            <label><input type="radio" name="{{ $name }}" value="{{ $v }}" {{ $attributes }} @checked((string) $v === (string) $value)>{{ is_array($o) ? $o[0] : $o }}@if (is_array($o) && isset($o[1]))<small>{{ $o[1] }}</small>@endif</label>
        @endforeach
    </div>
    @if ($hint)<p class="tl-hint">{{ $hint }}</p>@endif
    {{ $slot }}
</div>
