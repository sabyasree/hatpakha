@props(['steps' => [], 'heading' => null, 'id' => 'how'])
{{-- D433: "How to use it": columns with a hairline on top and a big condensed red numeral (Bengali numerals on Bengali
     pages); no bordered cards. steps: [[heading|null, [step, ...]], ...] as in resources/printables/*.php and Tools::steps(). --}}
@if ($steps)
    @if ($heading)<h2 class="tl-h2" id="{{ $id }}">{{ $heading }}</h2>@endif
    <ol {{ $attributes->merge(['class' => 'tl-steps '.(count($steps) === 2 ? 'tl-cols-2' : (count($steps) > 2 ? 'tl-cols-3' : ''))]) }}>
        @foreach ($steps as [$h, $list])
            <li>
                @if ($h)<h3>{{ $h }}</h3>@endif
                <ul>@foreach ($list as $s)<li>{{ $s }}</li>@endforeach</ul>
            </li>
        @endforeach
    </ol>
@endif
