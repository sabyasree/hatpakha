{{-- Color by number (/color-by-number/, App\Support\PuzzlePages): every picture of the activity packs and the pictures of
     resources/puzzles/pictures.php, to print one at a time, with numbers or as a blank grid. Drawn in the browser by the
     packs' own code (pack-sheets.js; this page's controls in puzzle-page.js) from the JSON block, which holds the pictures
     and nothing from a reader. A picture's button shows its outline in navy on white: the logo palette only (the crayon
     colors are the child's). Ads come only after the tool and its controls. --}}
@php
    $pics = \App\Support\PuzzlePages::pictures();
    $first = array_key_first($pics);
    // for the page script: the pictures alone (static data of the site, nothing from a reader), safe inside a script block
    $forScript = array_values(array_map(fn ($p) => \Illuminate\Support\Arr::only($p, ['id', 'title', 'name', 'key', 'rows']), $pics));
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="tl-page" data-tool="puzzle" data-pz="color" lang="en">
        <x-side-ad :wide="true" />
        <x-tool.head :crumbs="$crumbs" :h1="$w['h1']" :h1-more="$w['h1More']" :lead="$w['lead']" />
        <script type="application/json" data-pz-data>@json($forScript, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP)</script>

        <x-tool.bench>
            <x-slot:desk>@include('puzzles.partials.desk', ['label' => 'Preview of the sheet', 'print' => 'Print the sheet'])</x-slot:desk>

            <noscript><p class="font-bold text-red">The sheet is drawn in your browser: please turn on JavaScript.</p></noscript>

            <x-tool.section n="1" title="Pick a picture">
                <div class="tl-f">
                    <span class="tl-label" id="pz-pic-l">{{ count($pics) }} pictures</span>
                    <div class="pz-gallery" role="radiogroup" aria-labelledby="pz-pic-l">
                        @foreach ($pics as $id => $pic)
                            <label><input type="radio" name="pz-pic" value="{{ $id }}" @checked($id === $first)><span class="pz-thumb" data-pz-thumb="{{ $id }}" aria-hidden="true"></span><span class="pz-name">{{ $pic['title'] }}</span><small>{{ count(array_diff($pic['key'], ['white'])) }} colors</small></label>
                        @endforeach
                    </div>
                </div>
            </x-tool.section>

            <x-tool.section n="2" title="Sheet and paper">
                <x-tool.segmented name="pz-kind" label="What to print" :options="['numbers' => 'Numbers', 'blank' => 'Blank grid']" value="numbers" hint="Numbers: the picture to color with its key. Blank grid: the same squares left empty, for a child's own picture." />
                <x-tool.segmented name="pz-paper" label="Paper" :options="['letter' => 'Letter', 'a4' => 'A4']" value="letter" />
                <x-tool.privacy>Nothing to type and nothing is sent to us: the sheet is drawn in this browser.</x-tool.privacy>
            </x-tool.section>
        </x-tool.bench>

        @include('puzzles.partials.after', ['h1' => $w['h1']])

        <h2 class="tl-h2" id="pictures">Every picture, with the pack it comes from</h2>
        <ul class="pz-list">
            @foreach ($pics as $pic)
                <li><b>{{ $pic['title'] }}</b> {{ strlen($pic['rows'][0]) }} by {{ count($pic['rows']) }} squares, in {{ \Illuminate\Support\Arr::join(array_values(array_diff($pic['key'], ['white'])), ', ', ' and ') }}.@if ($pic['pack']) <a href="{{ \App\Support\ActivityPacks::url($pic['pack']) }}">{{ \App\Support\ActivityPacks::load($pic['pack'])['name'] }} pack</a>@endif</li>
            @endforeach
        </ul>
    </article>
</x-layouts.app>
