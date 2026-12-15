@props(['n' => null, 'title'])
{{-- D433: a numbered part of the form ("1 What the ticket says"): a fieldset, divided from the next by a hairline, no box. --}}
<fieldset {{ $attributes->merge(['class' => 'tl-sec']) }}>
    <legend class="tl-legend">@if ($n !== null)<span class="tl-n" aria-hidden="true">{{ $n }}</span>@endif {{ $title }}</legend>
    {{ $slot }}
</fieldset>
