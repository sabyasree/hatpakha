@props(['name', 'label'])
{{-- D433: a choice whose options look different (ticket design, card style): radio cards in 2 columns, each showing the
     product itself. Children: <x-tool.pick>. --}}
<div class="tl-f">
    <span class="tl-label" id="{{ $name }}-l">{{ $label }}</span>
    <div {{ $attributes->merge(['class' => 'tl-picks']) }} role="radiogroup" aria-labelledby="{{ $name }}-l">{{ $slot }}</div>
</div>
