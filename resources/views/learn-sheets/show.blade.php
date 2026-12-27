{{-- A maths worksheet page or a teachers' form (App\Support\KidsLearning; the page's words and controls in
     resources/learn/{slug}.php), in the English tool pages' look (D433). The sheets are drawn in the browser by
     resources/js/tools/learn-page.js (maths rules in learn-math.js, checked by tests/js/learn.check.mjs; drawing in
     learn-sheets.js and learn-forms.js; printed look in resources/css/tools/learn.css). Every control is a plain field
     marked data-ln-k; the JSON block holds the page's fixed data and nothing from a reader. Ads come only after the tool
     and its controls (D379). --}}
@php
    $K = $catalogue ?? \App\Support\KidsLearning::class;   // the print-and-play pages (App\Support\KidsPlay, D483) use this view with their own catalogue
    $P = \App\Support\Printables::class;
    $family = $K::family($slug);
    $url = $K::url($slug);
    $tag = fn (string $src) => $url.'?'.http_build_query(['utm_source' => $src, 'utm_medium' => 'tool-share', 'utm_campaign' => $slug]);
    $line = $p['h1'].': free to print';
    $random = $p['random'] ?? false;
    $related = array_map(fn ($s) => $K::load($s), $p['related']);
    $n = 0;
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="tl-page" data-tool="learn-sheet" data-ln-family="{{ $family }}" data-ln-kind="{{ $K::kind($slug) }}" data-ln-slug="{{ $slug }}" data-ln-paper="{{ $p['country'] === 'in' ? 'a4' : 'letter' }}" lang="en">
        <x-side-ad :wide="true" />
        <x-tool.head :crumbs="$crumbs" :h1="$p['h1']" :h1-more="$p['h1More']" :lead="$p['lead'].(stripos($p['lead'], 'free') === false ? ' Free to print or save as PDF.' : '')">
            {{-- UX review 2026-12-22: the way to the next sheet, seen before the tool (the same link is repeated after it) --}}
            <p class="tl-seq"><a href="{{ $K::url($p['related'][0]) }}">Next: {{ $related[0]['short'] }} →</a></p>
            @if (($p['screen'] ?? null) === 'lists')
                {{-- D525: someone who came to read a table gets to it from the top of the page --}}
                <nav class="ln-jump" aria-label="Read a table now">@for ($t = 2; $t <= 20; $t++)<a href="#table-{{ $t }}">{{ $t }}</a>@endfor</nav>
            @endif
        </x-tool.head>
        <script type="application/json" data-ln-data>@json($K::forScript($p), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP)</script>

        <x-tool.bench id="tool">
            <x-slot:desk>
                <x-tool.mat :label="'Preview of the '.($family === 'forms' ? 'form' : ($family === 'play' ? 'sheet' : 'worksheet'))">
                    <div class="pk-desk">
                        <div class="pk-stack ln-stack" data-ln-box style="aspect-ratio: 192 / 254; --pk-ar: .756">
                            <div class="tl-front tl-paper pk-sheet" data-ln-preview></div>
                        </div>
                        <div class="pk-aside">
                            <p class="tl-count" data-ln-info aria-live="polite">{{ $p['short'] }}</p>
                            <p class="tl-count-sub" data-ln-info-sub></p>
                        </div>
                    </div>
                    <div class="pk-nav">
                        <button type="button" data-ln-step="-1" aria-label="Show the page before"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
                        <p data-ln-where aria-live="polite"></p>
                        <button type="button" data-ln-step="1" aria-label="Show the next page"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
                    </div>
                </x-tool.mat>
                <x-tool.print-bar>
                    <x-slot:mini><b data-ln-mini-b>{{ $p['short'] }}</b><span data-ln-mini-sub></span></x-slot:mini>
                    <x-tool.print-button data-ln-print><span data-ln-print-label>Print</span></x-tool.print-button>
                    @if ($random)<button type="button" class="tl-textbtn" data-ln-new>New sheet</button>@endif
                    <x-slot:status><span data-ln-msg></span></x-slot:status>
                    <x-slot:note>To keep a PDF, choose “Save as PDF” as the printer. Turn off the browser's own headers and footers for a clean page.</x-slot:note>
                </x-tool.print-bar>
            </x-slot:desk>

            <noscript><p class="font-bold text-red">The sheets are drawn in your browser: please turn on JavaScript.</p></noscript>

            @foreach ($p['sections'] as [$secTitle, $controls])
                @php($n++)
                <x-tool.section :n="$n" :title="$secTitle">
                    @foreach ($controls as $c)
                        @php($id = 'ln-'.$c['k'])
                        @if (! empty($c['when']))<div class="ln-when" data-ln-when="{{ $c['when'] }}">@endif
                        @switch($c['t'])
                            @case('seg')
                                <x-tool.segmented :name="$id" :label="$c['label']" :options="$c['options']" :value="$c['value']" :hint="$c['hint'] ?? null" data-ln-k="{{ $c['k'] }}" />
                                @break
                            @case('select')
                                <x-tool.field :for="$id" :label="$c['label']" :hint="$c['hint'] ?? null">
                                    <select id="{{ $id }}" class="tl-input" data-ln-k="{{ $c['k'] }}" @if (! empty($c['hint'])) aria-describedby="{{ $id }}-hint" @endif>
                                        @foreach ($c['options'] as $v => $label)<option value="{{ $v }}" @selected((string) $v === (string) $c['value'])>{{ $label }}</option>@endforeach
                                    </select>
                                </x-tool.field>
                                @break
                            @case('step')
                                <x-tool.stepper :id="$id" :label="$c['label']" :min="$c['min']" :max="$c['max']" :value="$c['value']" less="One fewer" more="One more" :hint="$c['hint'] ?? null" data-ln-k="{{ $c['k'] }}" />
                                @break
                            @case('switch')
                                <div><x-tool.switch :id="$id" :label="$c['label']" :hint="$c['hint'] ?? null" :checked="$c['value']" data-ln-k="{{ $c['k'] }}" /></div>
                                @break
                            @case('text')
                                <x-tool.field :for="$id" :label="$c['label']" optional="(optional)" :hint="$c['hint'] ?? null">
                                    <input id="{{ $id }}" type="text" class="tl-input" maxlength="{{ $c['max'] ?? 60 }}" autocomplete="off" value="{{ $c['value'] ?? '' }}" @if (! empty($c['placeholder'])) placeholder="{{ $c['placeholder'] }}" @endif data-ln-k="{{ $c['k'] }}" @if (! empty($c['hint'])) aria-describedby="{{ $id }}-hint" @endif>
                                </x-tool.field>
                                @break
                            @case('area')
                                <x-tool.field :for="$id" :label="$c['label']" :hint="$c['hint'] ?? null">
                                    <textarea id="{{ $id }}" class="tl-input" rows="{{ $c['rows'] ?? 6 }}" maxlength="{{ $c['max'] ?? 3000 }}" spellcheck="{{ ($c['spell'] ?? true) ? 'true' : 'false' }}" autocomplete="off" @if (! empty($c['placeholder'])) placeholder="{{ $c['placeholder'] }}" @endif data-ln-k="{{ $c['k'] }}" @if (! empty($c['hint'])) aria-describedby="{{ $id }}-hint" @endif>{{ $c['value'] ?? '' }}</textarea>
                                    @if (! empty($c['value']))<button type="button" class="tl-textbtn ln-reset" data-ln-reset="{{ $c['k'] }}">Put the usual list back</button>@endif
                                </x-tool.field>
                                @break
                            @case('checks')
                                <div class="tl-f">
                                    <span class="tl-label" id="{{ $id }}-l">{{ $c['label'] }}</span>
                                    <div class="tl-checks" role="group" aria-labelledby="{{ $id }}-l">
                                        @foreach ($c['options'] as $v => $label)
                                            <label class="tl-check"><input type="checkbox" value="{{ $v }}" data-ln-k="{{ $c['k'] }}" @checked(in_array($v, $c['value'], true))>{{ $label }}</label>
                                        @endforeach
                                    </div>
                                    @if (! empty($c['hint']))<p class="tl-hint">{{ $c['hint'] }}</p>@endif
                                </div>
                                @break
                        @endswitch
                        @if (! empty($c['when']))</div>@endif
                    @endforeach
                </x-tool.section>
            @endforeach

            @php($n++)
            <x-tool.section :n="$n" title="Paper">
                <x-tool.segmented name="ln-paper" label="Paper" :options="['letter' => 'Letter', 'a4' => 'A4']" :value="$p['country'] === 'in' ? 'a4' : 'letter'" hint="Letter for the USA and Canada, A4 for India and most other countries." />
                <x-tool.privacy>{{ $family === 'math' ? 'Nothing to type and nothing is sent to us: the sheets are made in this browser.' : ($family === 'play' ? 'Nothing is sent to us: the sheets are made in this browser, and a title you type stays in it.' : 'What you type stays in this browser. It is never sent to us or saved on our server.') }}</x-tool.privacy>
                @if ($random)
                    <x-tool.more-actions>
                        <button type="button" class="tl-textbtn" data-ln-new>New sheet</button>
                    </x-tool.more-actions>
                @endif
            </x-tool.section>
        </x-tool.bench>

        {{-- the reading part: send it on, the first ad (after the tool and its controls), then what the page prints --}}
        <div class="tl-after print:hidden">
            {{-- D471: the full pack (these sheets across the levels with answer keys, or every form) comes by e-mail; this page's single sheets stay free --}}
            @include('printables.partials.pack-teaser', ['plPackId' => $K::packFor($slug)])
            <div class="tl-onward">
                <a href="{{ $K::url($p['related'][0]) }}" class="tl-next">Next: {{ $related[0]['short'] }} →</a>
                <x-tool.share label="Send it to a friend:" :copy="$tag('copy')" copy-label="Copy link" copied="✓ Copied" :links="[
                    ['Facebook', \App\Support\ShareTags::facebook($tag('facebook')), 'Share on Facebook'],
                    ['Pinterest', 'https://pinterest.com/pin/create/button/?url='.rawurlencode($tag('pinterest')).'&description='.rawurlencode(\App\Support\ShareTags::add($line, 'learn-en')), 'Save to Pinterest'],
                    ['WhatsApp', \App\Support\ShareTags::whatsapp($line.' '.$tag('whatsapp'), 'learn-en'), 'Send on WhatsApp'],
                    ['Email', 'mailto:?subject='.rawurlencode($line).'&body='.rawurlencode($tag('email')), 'Send by email'],
                ]" />
            </div>
        </div>

        <x-tool.ad spot="english" />

        @if (($p['screen'] ?? null) === 'grid')
            {{-- the chart itself, to read on a phone without printing: worked out here, 1 × 1 to 12 × 12 --}}
            <h2 class="tl-h2" id="chart">{{ $p['screenTitle'] }}</h2>
            <p class="tl-lede">{{ $p['screenLead'] }}</p>
            <div class="ln-chart-wrap">
                <table class="ln-chart">
                    <caption class="tl-sr">Multiplication chart, 1 to 12</caption>
                    <thead><tr><th scope="col" aria-label="times">×</th>@for ($c = 1; $c <= 12; $c++)<th scope="col">{{ $c }}</th>@endfor</tr></thead>
                    <tbody>
                        @for ($r = 1; $r <= 12; $r++)
                            <tr><th scope="row">{{ $r }}</th>@for ($c = 1; $c <= 12; $c++)@if ($r === $c)<td class="is-sq">@else<td>@endif{{ $r * $c }}</td>@endfor</tr>
                        @endfor
                    </tbody>
                </table>
            </div>
        @elseif (($p['screen'] ?? null) === 'lists')
            @isset($p['gridTitle'])
                {{-- D525: every table in one chart; 2 to 20 down the side, 1 to 10 along the top, so it fits a phone --}}
                <h2 class="tl-h2" id="chart">{{ $p['gridTitle'] }}</h2>
                <p class="tl-lede">{{ $p['gridLead'] }}</p>
                <div class="ln-chart-wrap">
                    <table class="ln-chart">
                        <caption class="tl-sr">{{ $p['gridTitle'] }}</caption>
                        <thead><tr><th scope="col" aria-label="times">×</th>@for ($c = 1; $c <= 10; $c++)<th scope="col">{{ $c }}</th>@endfor</tr></thead>
                        <tbody>
                            @for ($r = 2; $r <= 20; $r++)
                                <tr><th scope="row">{{ $r }}</th>@for ($c = 1; $c <= 10; $c++)<td>{{ $r * $c }}</td>@endfor</tr>
                            @endfor
                        </tbody>
                    </table>
                </div>
            @endisset
            {{-- the tables themselves, written out, to read on a phone without printing --}}
            <h2 class="tl-h2" id="tables">{{ $p['screenTitle'] }}</h2>
            <p class="tl-lede">{{ $p['screenLead'] }}</p>
            <nav class="ln-jump" aria-label="Jump to a table">@for ($t = 2; $t <= 20; $t++)<a href="#table-{{ $t }}">{{ $t }}</a>@endfor</nav>
            <div class="ln-tables">
                @for ($t = 2; $t <= 20; $t++)
                    <section id="table-{{ $t }}">
                        <h3>Table of {{ $t }}</h3>
                        <ol>@for ($i = 1; $i <= 10; $i++)<li>{{ $t }} × {{ $i }} = <b>{{ $t * $i }}</b></li>@endfor</ol>
                    </section>
                @endfor
            </div>
            @isset($p['tricks'])
                <h2 class="tl-h2" id="tricks">{{ $p['tricksTitle'] }}</h2>
                <p class="tl-lede">{{ $p['tricksLead'] }}</p>
                <ul class="ln-tricks">
                    @foreach ($p['tricks'] as $t => [$how, $eg])<li><b>{{ $t }}</b><span>{{ $how }}<small>{{ $eg }}</small></span></li>@endforeach
                </ul>
                {{-- the test (resources/js/tools/tables-quiz.js): made in this browser, nothing is kept or sent --}}
                <section class="ln-quiz" data-tq hidden>
                    <h2 class="tl-h2" id="test">{{ $p['quizTitle'] }}</h2>
                    <p class="tl-lede">{{ $p['quizLead'] }}</p>
                    <div class="ln-quiz-pick" role="group" aria-label="Which tables">
                        @foreach (['2-10' => '2 to 10', '11-20' => '11 to 20', '2-20' => '2 to 20'] as $v => $label)<button type="button" data-tq-range="{{ $v }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $label }}</button>@endforeach
                    </div>
                    <div class="ln-quiz-card">
                        <p data-tq-where></p>
                        <p class="ln-quiz-q" data-tq-q tabindex="-1"></p>
                        <div class="ln-quiz-a" data-tq-a></div>
                        <p data-tq-say role="status"></p>
                        <button type="button" class="tl-textbtn" data-tq-next hidden>Next question</button>
                    </div>
                </section>
            @endisset
        @endif

        @isset($p['topics'])
            {{-- one named section for each thing the page makes a sheet of (a shape), with links that jump to it and a link that sets the tool --}}
            <h2 class="tl-h2" id="topics">{{ $p['topicsTitle'] }}</h2>
            <p class="tl-lede">{{ $p['topicsLead'] }}</p>
            <nav class="ln-jump ln-jump-words" aria-label="{{ $p['topicsTitle'] }}">@foreach ($p['topics'] as $t)<a href="#{{ $t['id'] }}">{{ $t['name'] }}</a>@endforeach</nav>
            <div class="ln-topics">
                @foreach ($p['topics'] as $t)
                    <section id="{{ $t['id'] }}">
                        <h3>{{ $t['h'] }}</h3>
                        <p>{{ $t['text'] }}</p>
                        <a href="#tool" data-ln-set="{{ $t['set'] }}">{{ $t['go'] }} ↑</a>
                    </section>
                @endforeach
            </div>
        @endisset

        <h2 class="tl-h2" id="inside">{{ $p['insideTitle'] }}</h2>
        <p class="tl-lede">{{ $p['insideLead'] }}</p>
        <ul class="pk-in">
            @foreach ($p['inside'] as [$b, $text])
                <li><b>{{ $b }}</b>{{ $text }}</li>
            @endforeach
        </ul>

        <x-tool.steps :steps="[[null, $p['steps']]]" :heading="$family === 'play' ? 'How to make it' : 'How to print it'" />

        @isset($p['script']['bank'])
            {{-- the remarks themselves, as text on the page: the same sentences the sheet prints --}}
            <h2 class="tl-h2" id="bank">{{ $p['bankTitle'] }}</h2>
            <p class="tl-lede">{{ $p['bankLead'] }}</p>
            <div class="ln-bank">
                @foreach ($p['script']['bank'] as $g)
                    <section>
                        <h3>{{ $g['band'] }}: {{ $g['area'] }}</h3>
                        <ul>@foreach ($g['list'] as $s)<li>{{ $s }}</li>@endforeach</ul>
                    </section>
                @endforeach
            </div>
        @endisset

        @include('partials.kids-preview', ['slug' => $p['slug'], 'name' => $p['h1']])
        <h2 class="tl-h2" id="guide">{{ $p['guideTitle'] }}</h2>
        <div class="pk-ideas ln-guide">
            @foreach ($p['guide'] as [$h, $text])
                <section><h3>{{ $h }}</h3><p>{{ $text }}</p></section>
            @endforeach
        </div>

        <x-tool.ad spot="tool_faq" />

        <x-tool.faq :faq="$p['faq']" heading="Questions and answers" />

        <h2 class="tl-h2" id="more">{{ $family === 'play' ? 'More to print and play' : ($family === 'math' ? 'More worksheets and forms' : 'More forms and worksheets') }}</h2>
        <ul class="tl-tiles">
            @foreach ($related as $o)
                <li><a href="{{ $K::url($o['slug']) }}" class="tl-tile"><span class="pk-pic ln-pic" aria-hidden="true">{!! $K::thumb($o['thumb']) !!}</span><span><b>{{ $o['short'] }}</b><span>{{ $o['blurb'] }}</span></span></a></li>
            @endforeach
        </ul>
        <a href="{{ $P::url() }}" class="tl-all">See all free printables →</a>
        @include('printables.partials.about', ['plNoJoin' => $K::packFor($slug) !== null])   {{-- a page with no pack of its own gets the list's small card (D469) --}}
    </article>
</x-layouts.app>
