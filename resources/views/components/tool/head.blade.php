@props(['crumbs' => [], 'h1', 'h1More' => null, 'lead' => null, 'leadEn' => null, 'facts' => [], 'crumbLabel' => null])
{{-- D433: a tool page's head: breadcrumb, the h1 at the tool scale (the second half of a long SEO h1 goes in h1More, shown as a
     sub-line; a hidden ": " keeps the phrase whole for search and screen readers), the lede, and on wide screens a row of
     small facts ([['1–1,000', 'tickets, numbered'], ...]): the hubs only, since
     the UX review (tool pages pass none). On a phone the trail stays on one line (tools.css). The visible breadcrumb matches the page's BreadcrumbList. --}}
<nav aria-label="{{ $crumbLabel ?? 'Breadcrumb' }}" class="tl-crumbs">
    <ol>
        @foreach ($crumbs as [$name, $href])
            <li>@if ($loop->last)<span aria-current="page" title="{{ $name }}">{{ $name }}</span>@else<a href="{{ $href }}" title="{{ $name }}">{{ $name }}</a>@endif</li>
        @endforeach
    </ol>
</nav>
<header {{ $attributes->merge(['class' => 'tl-intro']) }}>
    <h1 class="tl-h1">{{ $h1 }}@if ($h1More)<span class="tl-sr">: </span><span class="tl-h1-more">{{ $h1More }}</span>@endif</h1>
    @if ($lead || $leadEn)
        <p class="tl-lede">{{ $lead }}@if ($leadEn) <span class="tl-lede-en" lang="en">{{ $leadEn }}</span>@endif</p>
    @endif
    @if ($facts)
        <ul class="tl-facts">
            @foreach ($facts as [$big, $small])<li><b>{{ $big }}</b>{{ $small }}</li>@endforeach
        </ul>
    @endif
    {{-- D488: an English printable, coloring or kids page (its controller called App\Support\KidsDoor::mark): what is known
         about the sheet (ages, grade, skill, paper), then one line that says who makes it and how it may be used --}}
    @if ($kd = request()->attributes->get(\App\Support\KidsDoor::MARK))
        @if ($kd['facts'])
            <dl class="kd-facts" data-kd-facts>
                @foreach ($kd['facts'] as [$kdLabel, $kdValue])<div><dt>{{ $kdLabel }}</dt><dd>{{ $kdValue }}</dd></div>@endforeach
            </dl>
        @endif
        @if (empty($kd['quiet']))<p class="kd-trust" data-kd-trust>{{ \App\Support\KidsDoor::TRUST }} <a href="{{ \App\Support\KidsDoor::termsUrl() }}">About these printables</a></p>@endif
    @endif
    {{ $slot }}
</header>
