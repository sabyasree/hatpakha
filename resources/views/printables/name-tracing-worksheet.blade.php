{{-- D393/D433 Name tracing worksheet maker, in the tool pages' look ("quiet bench, loud paper"). Everything happens in the
     reader's browser: resources/js/tools/name-tracing-page.js draws one SVG page per name (look in
     resources/css/tools/name-tracing.css); the letters and the layout are resources/js/tools/name-tracing.js, checked by
     tests/js/name-tracing.check.mjs. The letters are our own single-line ball-and-stick print letters, so a tracing row
     prints as dots along the middle of each stroke. Nothing is pre-filled: with no name typed the sheet is plain handwriting
     practice paper (the same lines, ready to print). Cursive is left out: the site has no cursive handwriting font. --}}
@php
    $th = 'border-b border-navy py-2 pr-3 text-left align-bottom text-sm font-bold text-ink2';
    $td = 'border-b border-rule py-3 pr-3 align-top tabular-nums';
    // the writing space (top line to baseline) of each size, as in name-tracing.js SIZES; rows that fit with the Name/Date line
    $sizes = [['Large', 'ages 3–4, first tries', 24, 5, 6], ['Medium', 'ages 4–5', 18, 7, 8], ['Small', 'ages 5–6 and up', 13, 10, 11]];
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="tl-page" data-tool="name-tracing" lang="en">
        <x-side-ad :wide="true" />
        @include('printables.partials.head', ['h1' => 'Name Tracing Worksheet Maker', 'h1More' => 'Free Printable for Preschool and Kindergarten',
            'lead' => 'Type a child\'s name, or a whole class list, and print dotted letters to trace on handwriting lines, with a solid model row on top.',
            'facts' => [['1–40', 'names, a page each'], ['3', 'letter sizes'], ['Free', 'names stay on your device']]])

        <x-tool.bench>
            <x-slot:desk>
                <x-tool.mat label="Preview of the worksheet">
                    <div class="nt-desk">
                        <div class="nt-stack" data-nt-stack style="--nt-ar: .773">
                            <div class="tl-behind tl-paper nt-sheet" data-nt-behind aria-hidden="true" hidden></div>
                            <div class="tl-front tl-paper nt-sheet" data-nt-pages style="aspect-ratio: 215.9 / 279.4"></div>
                        </div>
                        <div class="nt-aside">
                            <div class="tl-sheet nt-mini" data-nt-mini aria-hidden="true"></div>
                            <p class="tl-count" data-nt-count aria-live="polite">Handwriting practice paper</p>
                            <p class="tl-count-sub" data-nt-count-sub>Type a name to trace. Left empty, the sheet prints as handwriting lines to write on.</p>
                        </div>
                    </div>
                </x-tool.mat>
                <x-tool.print-bar>
                    <x-slot:mini><b data-nt-mini-b>1 page</b><span data-nt-mini-sub>US Letter</span></x-slot:mini>
                    <x-tool.print-button data-nt-print><span data-nt-print-label>Print practice paper</span></x-tool.print-button>
                    <x-slot:status><span data-nt-msg></span></x-slot:status>
                    <x-slot:note>To keep a PDF, choose “Save as PDF” as the printer. Leave the scale at 100% so the letters keep their size.</x-slot:note>
                </x-tool.print-bar>
            </x-slot:desk>

            <noscript><p class="font-bold text-red">This worksheet is drawn in your browser. Please turn on JavaScript to make one.</p></noscript>

            <x-tool.section n="1" title="The name">
                <x-tool.field for="nt-names" label="Child's name" hint="For a class, type one name per line: each name gets its own page (up to 40).">
                    <textarea id="nt-names" data-nt-names rows="3" maxlength="1500" autocomplete="off" autocapitalize="words" spellcheck="false" aria-describedby="nt-names-hint"
                        placeholder="First name, or one name per line" class="tl-input"></textarea>
                </x-tool.field>
                <p class="tl-hint -mt-2 mb-0" data-nt-note aria-live="polite"></p>
            </x-tool.section>

            <x-tool.section n="2" title="Letters">
                <x-tool.segmented name="nt-case" label="Capitals" :options="['cap' => ['Name', 'capital first'], 'upper' => ['NAME', 'all capitals'], 'lower' => ['name', 'all small']]" value="cap" />
                <x-tool.segmented name="nt-size" label="Letter size" :options="['large' => ['Large', 'ages 3–4'], 'medium' => ['Medium', 'ages 4–5'], 'small' => ['Small', '5 and up']]" value="large" />
                <x-tool.switch id="nt-start" label="Starting dots" hint="A red dot where each stroke begins, so the pencil starts in the right place." data-nt-start :checked="true" />
            </x-tool.section>

            <x-tool.section n="3" title="Page and paper">
                <div class="tl-row2 tl-keep">
                    <x-tool.field for="nt-rows" label="Rows per page">
                        <select id="nt-rows" data-nt-rows class="tl-input">
                            <option value="fill">As many as fit</option>
                            @foreach ([4, 5, 6, 7, 8] as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach
                        </select>
                    </x-tool.field>
                    <x-tool.segmented name="nt-blank" label="Blank rows at the end" :options="['0' => 'None', '1' => '1', '2' => '2']" value="1" data-nt-blank />
                </div>
                <x-tool.segmented name="nt-paper" label="Paper" :options="['letter' => 'US Letter', 'a4' => 'A4']" value="letter" data-nt-paper />
                <div>
                    <x-tool.switch id="nt-header" label="Name and date line" hint="A line at the top for the child to write their name and the date." data-nt-header :checked="true" />
                    <x-tool.switch id="nt-ink" label="Ink saver" hint="Grey lines instead of the coloured top line and red baseline." data-nt-ink />
                </div>
                <x-tool.privacy>The names stay in this browser for your next visit. They are never sent to us.</x-tool.privacy>
            </x-tool.section>
        </x-tool.bench>

        @include('printables.partials.guide')

        <h2 class="tl-h2" id="sizes">Which letter size to pick</h2>
        <div class="tl-prose">
            <p>Each row has the three lines of primary writing paper: a top line, a dashed midline and a baseline. Capitals and tall letters (b, d, h, k, l) touch the top line, small letters reach the midline, and the tails of g, j, p, q and y hang below the baseline. The sizes are the space from the top line to the baseline.</p>
        </div>
        <div class="max-w-[46rem] overflow-x-auto">
            <table class="w-full border-collapse text-left">
                <caption class="sr-only">Letter sizes and rows per page</caption>
                <thead><tr><th scope="col" class="{{ $th }}">Size</th><th scope="col" class="{{ $th }}">Good for</th><th scope="col" class="{{ $th }}">Writing space</th><th scope="col" class="{{ $th }}">Rows on US Letter</th><th scope="col" class="{{ $th }}">Rows on A4</th></tr></thead>
                <tbody>
                    @foreach ($sizes as [$name, $who, $mm, $letter, $a4])
                        <tr><th scope="row" class="{{ $td }} font-bold">{{ $name }}</th><td class="{{ $td }}">{{ $who }}</td>
                            <td class="{{ $td }}">{{ $mm }} mm (about {{ number_format($mm / 25.4, 2) }} in)</td><td class="{{ $td }}">{{ $letter }}</td><td class="{{ $td }}">{{ $a4 }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="tl-note-box">Rows counted with the Name and Date line at the top. The ages are a rough guide: go by how big your child writes now, and move to a smaller size when the letters look easy.</p>

        @include('printables.partials.faq')
    </article>
</x-layouts.app>
