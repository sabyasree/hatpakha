@props(['items' => [], 'heading', 'all' => null, 'allLabel' => null, 'headingId' => 'more'])
{{-- D433: related tools with a small drawn picture of each product (not a plain link list).
     items: [['slug' => …, 'href' => …, 'name' => …, 'what' => …], ...]; the picture comes from <x-tool.picture :slug>. --}}
<h2 class="tl-h2" id="{{ $headingId }}">{{ $heading }}</h2>
<ul {{ $attributes->merge(['class' => 'tl-related']) }}>
    @foreach ($items as $it)
        <li><a href="{{ $it['href'] }}"><x-tool.picture :slug="$it['slug']" /><span><b>{{ $it['name'] }}</b><span>{{ $it['what'] }}</span></span></a></li>
    @endforeach
</ul>
@if ($all)<a href="{{ $all }}" class="tl-all">{{ $allLabel }}</a>@endif
