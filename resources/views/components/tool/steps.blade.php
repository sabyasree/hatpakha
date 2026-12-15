@props(['steps' => [], 'heading' => null, 'id' => 'how'])
{{-- D433 (UX review): "How to use it", told the way a person would tell it, not as a template. steps: [[heading|null,
     [step, ...]], ...] as in resources/printables/*.php and Tools::steps(); the words are kept as they are.
     A part with one or two steps reads as one short paragraph; three or more are a quiet numbered list (small navy
     numerals, Bengali digits on Bengali pages). Several parts sit side by side under their own small headings. --}}
@if ($steps)
    @if ($heading)<h2 class="tl-h2" id="{{ $id }}">{{ $heading }}</h2>@endif
    @php($many = count($steps) > 1)
    <div {{ $attributes->merge(['class' => 'tl-steps'.($many ? ' tl-steps-parts '.(count($steps) === 2 ? 'tl-cols-2' : 'tl-cols-3') : '')]) }}>
        @foreach ($steps as [$h, $list])
            @if ($many)<section class="tl-steps-part">@endif
                @if ($h)<h3>{{ $h }}</h3>@endif
                @if (count($list) <= 2)
                    <p class="tl-steps-p">{{ implode(' ', $list) }}</p>
                @else
                    <ol class="tl-steps-ol">@foreach ($list as $s)<li>{{ $s }}</li>@endforeach</ol>
                @endif
            @if ($many)</section>@endif
        @endforeach
    </div>
@endif
