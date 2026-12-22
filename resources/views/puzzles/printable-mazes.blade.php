{{-- Printable mazes (/printable-mazes/, App\Support\PuzzlePages): the activity packs' maze as a tool of its own, in the
     English tool pages' look (D433). The mazes are made and drawn in the browser (rules in resources/js/tools/pack.js,
     drawing in pack-sheets.js, this page's controls in puzzle-page.js); the JSON block holds the shapes for the start
     and finish (ActivityPacks::SHAPES) and nothing from a reader. Ads come only after the tool and its controls. --}}
@php($A = \App\Support\ActivityPacks::class)
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="tl-page" data-tool="puzzle" data-pz="maze" lang="en">
        <x-side-ad :wide="true" />
        <x-tool.head :crumbs="$crumbs" :h1="$w['h1']" :h1-more="$w['h1More']" :lead="$w['lead']" />
        <script type="application/json" data-pz-data>@json($A::SHAPES, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP)</script>

        <x-tool.bench>
            <x-slot:desk>@include('puzzles.partials.desk', ['label' => 'Preview of the mazes', 'print' => 'Print the mazes', 'new' => 'New mazes'])</x-slot:desk>

            <noscript><p class="font-bold text-red">The mazes are drawn in your browser: please turn on JavaScript.</p></noscript>

            <x-tool.section n="1" title="The mazes">
                <x-tool.segmented name="pz-level" label="Size" :options="['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard']" value="medium">
                    <p data-pz-level-note class="tl-hint"></p>
                </x-tool.segmented>
                <x-tool.stepper id="pz-count" label="How many mazes" min="1" max="6" value="2" less="One maze fewer" more="One maze more" hint="1 to 6, each one different, one to a page." data-pz-count aria-describedby="pz-count-hint" />
            </x-tool.section>

            <x-tool.section n="2" title="Start and finish">
                <div class="tl-f">
                    <span class="tl-label" id="pz-shape-l">Shape at the start and the finish</span>
                    <div class="pz-shapes" role="radiogroup" aria-labelledby="pz-shape-l">
                        @foreach ($A::SHAPES as $name => $d)
                            <label title="{{ ucfirst($name) }}"><input type="radio" name="pz-shape" value="{{ $name }}" @checked($name === 'star')><svg viewBox="-4 -4 108 108" aria-hidden="true"><path d="{{ $d }}"/></svg><span class="tl-sr">{{ ucfirst($name) }}</span></label>
                        @endforeach
                    </div>
                </div>
            </x-tool.section>

            <x-tool.section n="3" title="Pages and paper">
                <div>
                    <x-tool.switch id="pz-answers" label="Solution pages at the end" hint="Each maze again, with the way through marked." data-pz-answers :checked="true" />
                </div>
                <x-tool.segmented name="pz-paper" label="Paper" :options="['letter' => 'Letter', 'a4' => 'A4']" value="letter" />
                <x-tool.privacy>Nothing to type and nothing is sent to us: the mazes are made in this browser.</x-tool.privacy>
                <x-tool.more-actions>
                    <button type="button" class="tl-textbtn" data-pz-new>New mazes</button>
                </x-tool.more-actions>
            </x-tool.section>
        </x-tool.bench>

        @include('puzzles.partials.after', ['h1' => $w['h1']])
    </article>
</x-layouts.app>
