{{-- D376/D433: under every tool, the reading part begins (one navy rule): the next step and a way to send it on (D379), the
     invitation to send writing, the daily games, the first in-content ad (after the tool, never beside its buttons), how to use it. --}}
@php
    $nextSlug = (\App\Support\Tools::RELATED[$slug] ?? [])[0] ?? null;
    $variant ??= null;
    $tpEn = ($variant['lang'] ?? 'bn') === 'en';   // D455: the tool's English page
@endphp
<div class="tl-after print:hidden">
    <div class="tl-onward">
        @if ($nextSlug && $tpEn)<a href="{{ \App\Support\ToolsEnglish::has($nextSlug) ? \App\Support\ToolsEnglish::url($nextSlug) : \App\Support\Tools::url($nextSlug) }}" class="tl-next">Next: {{ \App\Support\Tools::LIST[$nextSlug]['en'] }} →</a>
        @elseif ($nextSlug)<a href="{{ \App\Support\Tools::url($nextSlug) }}" class="tl-next">এর পরে: {{ \App\Support\Tools::LIST[$nextSlug]['name'] }} →</a>@endif
        @include('tools.partials.share')
    </div>
    @if ($tpEn)
        <a href="{{ \App\Support\Tools::url($slug) }}" class="tl-invite" hreflang="bn">
            <span><b>এই পাতাটি বাংলায়</b>The same tool with its guide in Bengali.</span>
            <span class="tl-invite-go">বাংলায় দেখুন →</span></a>
        <a href="{{ \App\Support\Url::to('/english') }}" class="tl-next mt-2">Hatpakha is a Bengali literary magazine, since 2012. Read the English section →</a>
    @else
    <a href="{{ \App\Support\Url::to('/submit') }}" class="tl-invite">
        <span><b>কবিতা বা গল্প লেখেন?</b>হাতপাখায় পাঠান। ছাপা হলে শংসাপত্র আর আপনার নিজের লেখকের পাতা।</span>
        <span class="tl-invite-go">লেখা পাঠান →</span></a>
    {{-- D379 (marketing review): tool visitors are mostly not writers; the daily games give them a reason to come back --}}
    <a href="{{ \App\Support\Url::to('/khela/aaj') }}" class="tl-next mt-2">একটু বিরতি? আজকের বাংলা শব্দের খেলা আর ধাঁধা →</a>
    @if (! $variant && \App\Support\ToolsEnglish::has($slug))<a href="{{ \App\Support\ToolsEnglish::url($slug) }}" class="tl-next mt-2" hreflang="en" lang="en">This page in English →</a>@endif
    @endif
</div>

<x-tool.ad spot="tool" />

{{-- D455: a page for one occasion, unit pair or exam says its own thing first --}}
@foreach ($variant['body'] ?? [] as [$tpHead, $tpParas])
    <h2 class="tl-h2">{{ $tpHead }}</h2>
    @foreach ($tpParas as $tpPara)
        @if (is_array($tpPara))<ul class="tl-body-list">@foreach ($tpPara as $tpItem)<li>{{ $tpItem }}</li>@endforeach</ul>
        @else<p class="tl-body-p">{{ $tpPara }}</p>@endif
    @endforeach
@endforeach

{{-- D455: the tool's pages (App\Support\ToolLandings): on the tool's own page all of them, on one of them the tool and its neighbours --}}
@php
    $tpHere = $variant ? \App\Support\ToolLandings::pageOf($slug, $variant['url'] ?? null) : null;
    $tpLinks = ($variant && ! $tpHere) ? [] : \App\Support\ToolLandings::links($slug, $tpHere);
@endphp
@if ($tpLinks)
    <nav class="tl-pages" aria-labelledby="tl-pages-h">
        <h2 class="tl-h2" id="tl-pages-h">{{ $tpHere ? 'আরও দেখুন' : 'এই টুলের পাতাগুলো' }}</h2>
        <ul>
            @if ($tpHere)<li><a href="{{ \App\Support\Tools::url($slug) }}">{{ $tool['name'] }}</a></li>@endif
            @foreach ($tpLinks as [$tpName, $tpUrl])<li><a href="{{ $tpUrl }}">{{ $tpName }}</a></li>@endforeach
        </ul>
    </nav>
@endif

<x-tool.steps :steps="$steps ?? []" :heading="$tpEn ? 'How to use it' : 'কীভাবে ব্যবহার করবেন'" />
