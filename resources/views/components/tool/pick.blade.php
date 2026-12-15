@aware(['name'])
@props(['value', 'label', 'checked' => false])
{{-- D433: one option of <x-tool.picker>: the default slot is the thumbnail (decorative; the name is the label). --}}
<label class="tl-pick"><input type="radio" name="{{ $name }}" value="{{ $value }}" {{ $attributes }} @checked($checked)><div class="tl-pick-art" aria-hidden="true">{{ $slot }}</div><span class="tl-pick-name">{{ $label }}</span></label>
