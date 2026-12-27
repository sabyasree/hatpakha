{{-- A national day of India to draw and colour (/republic-day-drawing/ and /independence-day-drawing/,
     App\Support\DotsAndDays; the page's words in resources/dots/{slug}.php). The sheets are drawn in the browser by
     resources/js/tools/dots-page.js (dots-sheets.js; the flag's measures and the wheel's 24 spokes in dots-rules.js,
     checked by tests/js/dots.check.mjs) from the JSON block, which holds the page's own words and nothing from a reader.
     On screen the flag is an outline in the logo palette; the colours are named, and are the child's to put on paper.
     Ads come only after the tool and its controls (D379). --}}
@php
    $C = \App\Support\DotsAndDays::class;
    $other = $slug === $C::REPUBLIC ? $C::INDEPENDENCE : $C::REPUBLIC;
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="tl-page" data-tool="dots" data-dots="day" lang="en-IN">
        <x-side-ad :wide="true" />
        <x-tool.head :crumbs="$crumbs" :h1="$p['h1']" :h1-more="$p['h1More']" :lead="$p['lead'].(stripos($p['lead'], 'free') === false ? ' Free to print or save as PDF.' : '')" />
        <script type="application/json" data-dt-data>@json($C::forScript($p), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP)</script>

        <x-tool.bench>
            <x-slot:desk>@include('dots.desk')</x-slot:desk>

            <noscript><p class="font-bold text-red">The sheets are drawn in your browser: please turn on JavaScript.</p></noscript>

            <x-tool.section n="1" title="Choose the sheets">
                <div class="tl-f">
                    <span class="tl-label" id="dt-sheets-l">{{ count($p['sheets']) }} sheets, one to a page</span>
                    <div class="tl-checks pk-sheets" role="group" aria-labelledby="dt-sheets-l">
                        @foreach ($p['sheets'] as $id)
                            <label class="tl-check"><input type="checkbox" data-dt-sheet value="{{ $id }}" @checked(! str_starts_with($id, 'draw-'))><span>{{ $C::SHEETS[$id][0] }}<small>{{ $C::SHEETS[$id][1] }}</small></span></label>
                        @endforeach
                    </div>
                </div>
            </x-tool.section>

            <x-tool.section n="2" title="Poster line and paper">
                <div class="tl-f">
                    <label class="tl-label" for="dt-caption">The line at the foot of the poster</label>
                    <select id="dt-caption" class="tl-input" data-dt-caption>
                        @foreach ($p['captions'] as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach
                    </select>
                </div>
                <x-tool.segmented name="dt-paper" label="Paper" :options="['a4' => ['A4', 'India, UK'], 'letter' => ['Letter', 'USA, Canada']]" value="a4" />
                <x-tool.privacy>{{ $p['privacy'] }}</x-tool.privacy>
            </x-tool.section>
        </x-tool.bench>

        @include('dots.after', ['next' => $other])

        @includeWhen(! empty($p['lessons']), 'dots.lessons')

        <h2 class="tl-h2" id="about">{{ $p['aboutTitle'] }}</h2>
        @foreach ($p['about'] as $para)<p class="dy-p">{{ $para }}</p>@endforeach

        <h2 class="tl-h2" id="flag">{{ $p['factsTitle'] }}</h2>
        <ul class="dy-facts">
            @foreach ($p['facts'] as [$h, $text])<li><b>{{ $h }}.</b> {{ $text }}</li>@endforeach
        </ul>

        <h2 class="tl-h2" id="ideas">{{ $p['ideasTitle'] }}</h2>
        <ol class="dy-ideas">
            @foreach ($p['ideas'] as $idea)<li>{{ $idea }}</li>@endforeach
        </ol>

        <h2 class="tl-h2" id="lines">{{ $p['linesTitle'] }}</h2>
        <p class="dy-p">{{ $p['linesNote'] }}</p>
        <ul class="dy-lines">
            @foreach ($p['captions'] as $c)<li>{{ $c }}</li>@endforeach
            @foreach ($p['hindi'] as $c)<li lang="hi">{{ $c }}</li>@endforeach
        </ul>

        @include('partials.kids-preview', ['slug' => $p['slug'], 'name' => $p['h1']])
        <h2 class="tl-h2" id="guide">{{ $p['guideTitle'] }}</h2>
        <div class="pk-ideas">
            @foreach ($p['guide'] as [$h, $text])
                <section><h3>{{ $h }}</h3><p>{{ $text }}</p></section>
            @endforeach
        </div>

        @include('dots.end')
    </article>
</x-layouts.app>
