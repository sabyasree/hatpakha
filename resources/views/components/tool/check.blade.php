@props(['label', 'checked' => false])
{{-- D433: one checkbox without an explanation, inside <div class="tl-checks"> (2 columns, 44px rows). Attributes go on the input. --}}
<label class="tl-check"><input type="checkbox" {{ $attributes }} @checked($checked)>{{ $label }}</label>
