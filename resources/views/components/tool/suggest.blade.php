@props(['for', 'items' => [], 'label' => 'Use:'])
{{-- D433: fill a field with a common phrase: "Use: Need not be present to win · Must be present to win". tools.js puts the
     words in #{for} and fires "input" on it. --}}
<div class="tl-suggest"><span aria-hidden="true">{{ $label }}</span>
    @foreach ($items as $s)<button type="button" data-tl-suggest="{{ $for }}" data-value="{{ $s }}" aria-label="{{ $label }} {{ $s }}">{{ $s }}</button>@endforeach
</div>
