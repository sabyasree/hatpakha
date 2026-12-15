@props(['faq' => [], 'heading', 'id' => 'faq'])
{{-- D433: the questions, word for word as in the page's FAQPage data: <details> with hairlines, the first one open.
     The question stays an <h3 class="text-lg"> (tests across the tools look for exactly that). --}}
@if ($faq)
    <h2 class="tl-h2" id="{{ $id }}">{{ $heading }}</h2>
    <div {{ $attributes->merge(['class' => 'tl-faq']) }}>
        @foreach ($faq as [$q, $a])
            <details @if ($loop->first) open @endif>
                <summary><h3 class="text-lg">{{ $q }}</h3></summary>
                <p>{{ $a }}</p>
            </details>
        @endforeach
    </div>
@endif
