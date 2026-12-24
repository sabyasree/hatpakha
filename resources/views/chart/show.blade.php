{{-- A printable maker for parents and teachers (App\Support\ChartMakers; the page's words and fields in
     resources/chart/{slug}.php), in the English tool pages' look (D433). The sheet is drawn in the browser by
     resources/js/tools/chart-page.js (drawing in chart-sheets.js, rules in chart-rules.js, checked by
     tests/js/chart.check.mjs; the printed look in resources/css/tools/chart.css) from what the reader types. There is no
     form and no field has a name that could be posted: nothing typed is sent to the server. The JSON block holds the
     page's own starting values and nothing from a reader. Ads come only after the tool and its controls (D379). --}}
@php
    $C = \App\Support\ChartMakers::class;
    $P = \App\Support\Printables::class;
    $url = $C::url($slug);
    $tag = fn (string $src) => $url.'?'.http_build_query(['utm_source' => $src, 'utm_medium' => 'tool-share', 'utm_campaign' => $slug]);
    $line = $p['h1'].': free, no sign-up';
    $n = 0;
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="tl-page" data-tool="chart" data-chart="{{ $p['kind'] }}" lang="en">
        <x-side-ad :wide="true" />
        <x-tool.head :crumbs="$crumbs" :h1="$p['h1']" :h1-more="$p['h1More']" :lead="$p['lead'].(stripos($p['lead'], 'free') === false ? ' Free to print or save as PDF, no sign-up needed.' : '')">
            {{-- UX review 2026-12-22: the way to the next maker, seen before the tool (the same link is repeated after it) --}}
            <p class="tl-step"><a href="{{ $C::url($p['next']) }}">Next: {{ $C::PAGES[$p['next']]['title'] }} →</a></p>
        </x-tool.head>
        <script type="application/json" data-chart-data>@json($C::forScript($p), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP)</script>

        <x-tool.bench>
            <x-slot:desk>
                <x-tool.mat :label="$p['preview']">
                    <div class="pk-desk">
                        <div class="pk-stack" data-chart-box style="aspect-ratio: 192 / 254; --pk-ar: .756">
                            <div class="tl-front tl-paper pk-sheet" data-chart-preview></div>
                        </div>
                        <div class="pk-aside">
                            <p class="tl-count" data-chart-info aria-live="polite">{{ $p['title'] }}</p>
                            <p class="tl-count-sub" data-chart-info-sub></p>
                        </div>
                    </div>
                    <div class="pk-nav" data-chart-nav hidden>
                        <button type="button" data-chart-step="-1" aria-label="Show the sheet before"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
                        <p data-chart-where aria-live="polite"></p>
                        <button type="button" data-chart-step="1" aria-label="Show the next sheet"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
                    </div>
                </x-tool.mat>
                <x-tool.print-bar>
                    <x-slot:mini><b data-chart-mini-b>{{ $p['title'] }}</b><span data-chart-mini-sub></span></x-slot:mini>
                    <x-tool.print-button data-chart-print><span data-chart-print-label>{{ $p['print'] }}</span></x-tool.print-button>
                    <button type="button" class="tl-textbtn ch-clear" data-chart-clear>Clear</button>
                    <x-slot:status><span data-chart-msg></span></x-slot:status>
                    <x-slot:note>To keep a PDF, choose “Save as PDF” as the printer. Turn off the browser's own headers and footers for a clean page.</x-slot:note>
                </x-tool.print-bar>
            </x-slot:desk>

            <noscript><p class="font-bold text-red">The sheet is drawn in your browser: please turn on JavaScript.</p></noscript>

            @foreach ($p['sections'] as $sec)
                <x-tool.section :n="++$n" :title="$sec['title']">
                    @foreach ($sec['fields'] as $f)
                        @include('chart.field', ['f' => $f])
                    @endforeach
                </x-tool.section>
            @endforeach

            <x-tool.section :n="++$n" title="Paper and ink">
                <x-tool.segmented name="ch-paper" label="Paper" :options="['letter' => ['Letter', 'USA, Canada'], 'a4' => ['A4', 'India, UK']]" :value="$p['country'] === 'in' ? 'a4' : 'letter'" />
                <x-tool.segmented name="ch-accent" label="Ink" :options="['black' => 'Black only', 'red' => 'One red accent']" value="black" hint="The red prints as a mid gray on a black-and-white printer, so either choice is safe." />
                <p data-chart-warn class="tl-hint ch-warn" role="alert" hidden></p>
                <x-tool.privacy>{{ $p['privacy'] }}</x-tool.privacy>
                <x-tool.more-actions>
                    <button type="button" class="tl-textbtn ch-clear" data-chart-clear>Clear</button>
                </x-tool.more-actions>
            </x-tool.section>
        </x-tool.bench>

        {{-- the reading part: send it on, the first ad (after the tool and its controls), then the guide --}}
        <div class="tl-after print:hidden">
            <div class="tl-onward">
                <a href="{{ $C::url($p['next']) }}" class="tl-next">Next: {{ $C::PAGES[$p['next']]['title'] }} →</a>
                <x-tool.share label="Send it to a friend:" :copy="$tag('copy')" copy-label="Copy link" copied="✓ Copied" :links="[
                    ['Facebook', 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($tag('facebook')), 'Share on Facebook'],
                    ['Pinterest', 'https://pinterest.com/pin/create/button/?url='.rawurlencode($tag('pinterest')).'&description='.rawurlencode($line), 'Save to Pinterest'],
                    ['Email', 'mailto:?subject='.rawurlencode($line).'&body='.rawurlencode($tag('email')), 'Send by email'],
                ]" />
            </div>
        </div>

        <x-tool.ad spot="english" />

        <x-tool.steps :steps="[[null, $p['steps']]]" heading="How to make it" />

        @include('partials.kids-preview', ['slug' => $p['slug'], 'name' => $p['h1']])
        <h2 class="tl-h2" id="guide">{{ $p['guideTitle'] }}</h2>
        <div class="pk-ideas">
            @foreach ($p['guide'] as [$h, $text])
                <section><h3>{{ $h }}</h3><p>{{ $text }}</p></section>
            @endforeach
        </div>

        @isset($p['table'])
            <h2 class="tl-h2" id="sizes">{{ $p['table']['title'] }}</h2>
            <div class="ch-rows-wrap">
                <table class="ch-rows">
                    <thead><tr>@foreach ($p['table']['head'] as $th)<th scope="col">{{ $th }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach ($p['table']['rows'] as $row)
                            <tr>@foreach ($row as $i => $cell)@if ($i === 0)<th scope="row">{{ $cell }}</th>@else<td>{{ $cell }}</td>@endif @endforeach</tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endisset

        <h2 class="tl-h2" id="goes-with">Goes well with</h2>
        <ul class="pk-links">
            @foreach ($p['with'] as [$to, $name, $what])
                <li><a href="{{ isset(\App\Support\Printables::LIST[$to]) ? \App\Support\Printables::link($to) : \App\Support\Url::to('/'.$to) }}"><b>{{ $name }}</b><span>{{ $what }}</span></a></li>
            @endforeach
        </ul>

        <x-tool.ad spot="tool_faq" />

        <x-tool.faq :faq="$p['faq']" heading="Questions and answers" />

        <h2 class="tl-h2" id="more">More printable makers</h2>
        <ul class="tl-tiles">
            @foreach ($p['more'] as $s)
                <li><a href="{{ $C::url($s) }}" class="tl-tile"><span class="ch-pic" aria-hidden="true">{!! $C::thumb($C::PAGES[$s]['thumb']) !!}</span><span><b>{{ $C::PAGES[$s]['title'] }}</b><span>{{ $C::PAGES[$s]['blurb'] }}</span></span></a></li>
            @endforeach
        </ul>
        <a href="{{ $P::url() }}" class="tl-all">See all free printables →</a>
        @include('printables.partials.about')
    </article>
</x-layouts.app>
