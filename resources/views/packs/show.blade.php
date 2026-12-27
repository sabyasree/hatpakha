{{-- An activity pack (App\Support\ActivityPacks; the pack's words in resources/packs/{slug}.php), in the English tool
     pages' look (D433). The sheets are drawn in the browser by resources/js/tools/pack-page.js (rules in pack.js, checked by
     tests/js/pack.check.mjs; the printed look in resources/css/tools/packs.css) from the JSON block below, which holds the
     pack's own words and nothing from a reader. Ads come only after the tool and its controls. --}}
@php
    $A = \App\Support\ActivityPacks::class;
    $P = \App\Support\Printables::class;
    $url = $A::url($slug);
    $tag = fn (string $src) => $url.'?'.http_build_query(['utm_source' => $src, 'utm_medium' => 'tool-share', 'utm_campaign' => $slug]);
    $line = $p['h1'].': free printables';
    $season = collect($A::SEASONS)->search(fn ($list) => in_array($slug, $list, true));
    // the packs nearest in the year: the rest of this season first, then the ones that follow
    $all = $A::slugs();
    $at = array_search($slug, $all, true);
    $near = array_slice(array_values(array_unique([...array_diff($A::SEASONS[$season], [$slug]), ...array_slice($all, $at + 1), ...array_slice($all, 0, $at)])), 0, 4);
    $pic = $p['picture'] ?: null;
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $A::HUB])
    <article class="tl-page" data-tool="pack" lang="en">
        <x-side-ad :wide="true" />
        <x-tool.head :crumbs="$crumbs" :h1="$p['h1']" :h1-more="$p['h1More']" :lead="$p['lead']" />
        <script type="application/json" data-pk-data>@json($A::forScript($p), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP)</script>

        <x-tool.bench>
            <x-slot:desk>
                <x-tool.mat label="Preview of the sheets">
                    <div class="pk-desk">
                        <div class="pk-stack" data-pk-box style="aspect-ratio: 192 / 254; --pk-ar: .756">
                            <div class="tl-front tl-paper pk-sheet" data-pk-preview></div>
                        </div>
                        <div class="pk-aside">
                            <p class="tl-count" data-pk-info aria-live="polite">{{ $p['name'] }} pack</p>
                            <p class="tl-count-sub" data-pk-info-sub></p>
                        </div>
                    </div>
                    <div class="pk-nav">
                        <button type="button" data-pk-step="-1" aria-label="Show the page before"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
                        <p data-pk-where aria-live="polite"></p>
                        <button type="button" data-pk-step="1" aria-label="Show the next page"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
                    </div>
                </x-tool.mat>
                <x-tool.print-bar>
                    <x-slot:mini><b data-pk-mini-b>{{ $p['name'] }}</b><span data-pk-mini-sub></span></x-slot:mini>
                    <x-tool.print-button data-pk-print><span data-pk-print-label>Print the sheets</span></x-tool.print-button>
                    <button type="button" class="tl-textbtn" data-pk-new>New puzzles</button>
                    <x-slot:status><span data-pk-msg></span></x-slot:status>
                    <x-slot:note>To keep a PDF, choose “Save as PDF” as the printer. Turn off the browser's own headers and footers for a clean page.</x-slot:note>
                </x-tool.print-bar>
            </x-slot:desk>

            <noscript><p class="font-bold text-red">The sheets are drawn in your browser: please turn on JavaScript.</p></noscript>

            <x-tool.section n="1" title="Sheets to print">
                <div class="tl-checks pk-sheets">
                    @foreach ($A::SHEETS as $k => [$label, $what])
                        @continue($k === 'color' && ! $pic)
                        <label class="tl-check"><input type="checkbox" data-pk-sheet="{{ $k }}" data-pk-label="{{ $label }}" checked><span>{{ $label }}<small>{{ $k === 'color' ? ucfirst($pic['name']).', '.count(array_diff($pic['key'], ['white'])).' colors' : ucfirst($what) }}</small></span></label>
                    @endforeach
                </div>
            </x-tool.section>

            <x-tool.section n="2" title="Level and paper">
                <x-tool.segmented name="pk-level" label="Level" :options="['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard']" value="medium" data-pk-level>
                    <p data-pk-level-note class="tl-hint"></p>
                </x-tool.segmented>
                <x-tool.segmented name="pk-paper" label="Paper" :options="['letter' => 'Letter', 'a4' => 'A4']" value="letter" data-pk-paper />
                <div>
                    <x-tool.switch id="pk-answers" label="Answer pages at the end" hint="The word search key, the maze's way through, and the answers to the scramble and the code." data-pk-answers :checked="true" />
                </div>
                <x-tool.privacy>Nothing to type and nothing is sent to us: the sheets are drawn in this browser.</x-tool.privacy>
                <x-tool.more-actions>
                    <button type="button" class="tl-textbtn" data-pk-new>New puzzles</button>
                </x-tool.more-actions>
            </x-tool.section>
        </x-tool.bench>

        {{-- the reading part: send it on, the first ad (after the tool and its controls), then what is in the pack --}}
        <div class="tl-after print:hidden">
            <div class="tl-onward">
                <a href="{{ $P::url($p['bingo']) }}" class="tl-next">Next: {{ $P::LIST[$p['bingo']]['name'] }} →</a>
                <x-tool.share label="Send it to a friend:" :copy="$tag('copy')" copy-label="Copy link" copied="✓ Copied" :links="[
                    ['Facebook', \App\Support\ShareTags::facebook($tag('facebook')), 'Share on Facebook'],
                    ['Pinterest', 'https://pinterest.com/pin/create/button/?url='.rawurlencode($tag('pinterest')).'&description='.rawurlencode(\App\Support\ShareTags::add($line, 'printable')), 'Save to Pinterest'],
                    ['Email', 'mailto:?subject='.rawurlencode($line).'&body='.rawurlencode($tag('email')), 'Send by email'],
                ]" />
            </div>
        </div>

        <x-tool.ad spot="english" />

        <h2 class="tl-h2" id="inside">What is in the {{ $p['name'] }} pack</h2>
        <p class="tl-lede">{{ $p['when'] }}</p>
        {{-- D527: each sheet as it prints, and a button that prints that one --}}
        @php($shots = \App\Support\SheetPictures::for($slug))
        <ul class="pk-in">
            <li>@include('packs.sheet', ['k' => 'wordsearch'])<div><b>Word search</b>{{ count($p['words']) }} words on Hard, 12 on Medium, 8 on Easy: {{ \Illuminate\Support\Str::title(implode(', ', $p['words'])) }}.<button type="button" class="tl-textbtn" data-pk-only="wordsearch">Print this sheet<span class="tl-sr">: Word search</span></button></div></li>
            <li>@include('packs.sheet', ['k' => 'maze'])<div><b>Maze</b>From one {{ str_replace('-', ' ', $p['shape']) }} to another. Easy is 8 by 10 squares, Medium 14 by 18, Hard 22 by 28; each has one way through, shown on its solution page.<button type="button" class="tl-textbtn" data-pk-only="maze">Print this sheet<span class="tl-sr">: Maze</span></button></div></li>
            @if ($pic)<li>@include('packs.sheet', ['k' => 'color'])<div><b>Color by number</b>{{ ucfirst($pic['name']) }} on a grid of {{ strlen($pic['rows'][0]) }} by {{ count($pic['rows']) }} squares, in {{ \Illuminate\Support\Arr::join(array_values(array_diff($pic['key'], ['white'])), ', ', ' and ') }}.<button type="button" class="tl-textbtn" data-pk-only="color">Print this sheet<span class="tl-sr">: Color by number</span></button></div></li>@endif
            <li>@include('packs.sheet', ['k' => 'code'])<div><b>Crack the code</b>A short message in 26 signs with the key printed above it. The key changes with every new set, so the message cannot be copied from a friend.<button type="button" class="tl-textbtn" data-pk-only="code">Print this sheet<span class="tl-sr">: Crack the code</span></button></div></li>
            <li>@include('packs.sheet', ['k' => 'scramble'])<div><b>Word scramble</b>{{ count($p['scramble']) }} mixed-up words, with a word box on Easy and the answers on the last page.<button type="button" class="tl-textbtn" data-pk-only="scramble">Print this sheet<span class="tl-sr">: Word scramble</span></button></div></li>
            <li>@include('packs.sheet', ['k' => 'makewords'])<div><b>How many words?</b>Small words from the letters of {{ $p['make'] }}, on ruled lines.<button type="button" class="tl-textbtn" data-pk-only="makewords">Print this sheet<span class="tl-sr">: How many words?</span></button></div></li>
            <li>@include('packs.sheet', ['k' => 'letters'])<div><b>Letters to color</b>“{{ implode(' ', $p['greeting']) }}” in big hollow letters inside a border of {{ ['leaf' => 'leaves', 'shamrock' => 'shamrocks'][$p['shape']] ?? str_replace('-', ' ', $p['shape']).'s' }}.<button type="button" class="tl-textbtn" data-pk-only="letters">Print this sheet<span class="tl-sr">: Letters to color</span></button></div></li>
        </ul>

        <h2 class="tl-h2" id="how">How to print the sheets</h2>
        <ol class="tl-steps-ol">
            <li>Tick the sheets you want. The preview shows each page; the arrows under it move through them.</li>
            <li>Choose the level and the paper, Letter for the USA and Canada or A4.</li>
            <li>Press Print. Each sheet comes on its own page, in black and white, with the answer pages last.</li>
        </ol>

        <h2 class="tl-h2" id="ideas">Ways to use them</h2>
        <div class="pk-ideas">
            @foreach ($p['ideas'] as [$h, $text])
                <section><h3>{{ $h }}</h3><p>{{ $text }}</p></section>
            @endforeach
        </div>

        <h2 class="tl-h2" id="goes-with">Goes well with</h2>
        <ul class="pk-links">
            <li><a href="{{ $P::url($p['bingo']) }}"><b>{{ $P::LIST[$p['bingo']]['name'] }}</b><span>{{ $P::LIST[$p['bingo']]['what'] }}</span></a></li>
            <li><a href="{{ $P::url('printable-mazes') }}"><b>More mazes</b><span>Up to six different mazes in one print, easy to hard, each with its solution.</span></a></li>
            <li><a href="{{ $P::url('color-by-number') }}"><b>More pictures to color by number</b><span>A butterfly, a rocket, a sailboat and the pictures of every other pack.</span></a></li>
            <li><a href="{{ $P::url('word-scramble-maker') }}"><b>Word scramble with your own words</b><span>The week's spelling list mixed up, with a word box and an answer key.</span></a></li>
            <li><a href="{{ $P::url('word-search-maker') }}"><b>Word search with your own words</b><span>Type the class's names or this week's spelling list and print a puzzle with its answer key.</span></a></li>
            <li><a href="{{ $P::url('name-tracing-worksheet') }}"><b>Name tracing worksheet</b><span>A child's name in dotted letters on handwriting lines, one page per child.</span></a></li>
        </ul>

        <x-tool.ad spot="tool_faq" />

        <x-tool.faq :faq="$p['faq']" heading="Questions and answers" />

        <h2 class="tl-h2" id="more">More activity packs</h2>
        <ul class="tl-tiles">
            @foreach ($near as $s)
                @php($o = $A::load($s))
                <li><a href="{{ $A::url($s) }}" class="tl-tile"><span class="pk-pic" aria-hidden="true"><svg viewBox="-4 -4 108 108"><path d="{{ $A::SHAPES[$o['shape']] }}"/></svg></span><span><b>{{ $o['h1'] }}</b><span>{{ $o['what'] }}</span></span></a></li>
            @endforeach
        </ul>
        @include('printables.partials.more-for', ['mfKind' => 'pack', 'mfSlug' => $slug])
        <a href="{{ $A::url() }}" class="tl-all">See all activity packs →</a>
        @include('partials.cross-links', ['xl' => \App\Support\CrossLinks::forEnglish('pack', $slug)])   {{-- D487 --}}
        @include('printables.partials.about')
    </article>
</x-layouts.app>
