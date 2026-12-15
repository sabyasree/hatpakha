@props(['id', 'label', 'hint' => null, 'checked' => false])
{{-- D433: a setting with an explanation: label, hint, a switch on the right (a real checkbox, role=switch). The default
     slot is shown under the row (e.g. a text box that only matters when the switch is on). Extra attributes go on the checkbox. --}}
<div class="tl-switch-row">
    <label for="{{ $id }}" class="tl-label">{{ $label }}</label>
    <span class="tl-switch"><input id="{{ $id }}" type="checkbox" role="switch" @if ($hint) aria-describedby="{{ $id }}-hint" @endif {{ $attributes }} @checked($checked)><i aria-hidden="true"></i></span>
    @if ($hint)<p class="tl-hint" id="{{ $id }}-hint">{{ $hint }}</p>@endif
    @if (trim((string) $slot) !== '')<div class="tl-more">{{ $slot }}</div>@endif
</div>
