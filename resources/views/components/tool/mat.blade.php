@props(['label', 'ruler' => true, 'inches' => 11])
{{-- D433: the desk, a navy cutting mat with a ruler. The default slot is the stage (the product lying on the mat); the
     "sheet" slot is the row under it (a small real sheet + a sentence in white, then one in sky-light), wide screens only. --}}
<section {{ $attributes->merge(['class' => 'tl-mat']) }} aria-label="{{ $label }}">
    @if ($ruler)
        <div class="tl-ruler" aria-hidden="true">@for ($i = 1; $i <= $inches; $i++)<span style="left: {{ $i * 120 + 3 }}px">{{ $i }}</span>@endfor</div>
    @endif
    <div class="tl-stage">{{ $slot }}</div>
    @isset($sheet)
        <div class="tl-sheetrow">{{ $sheet }}</div>
    @endisset
</section>
