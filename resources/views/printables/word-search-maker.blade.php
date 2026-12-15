{{-- D393/D433 Word search maker, in the tool pages' look ("quiet bench, loud paper"): the reader's words hidden in a grid in
     the browser (rules in resources/js/tools/word-search.js, checked by tests/js/word-search.check.mjs; the page script is
     resources/js/tools/word-search-page.js, the printed page's look resources/css/tools/word-search.css). The pages are
     drawn in mm with an SVG grid in the site's fonts; the preview on the mat is the same page, scaled. Nothing typed is sent
     anywhere. A first visit starts from the ready-made list of the season, chosen in the list box, never invented words. --}}
@php
    $lists = (require resource_path('printables/word-search-maker.php'))['lists'];
    $season = match ((int) now('America/New_York')->format('n')) { 11 => 'thanksgiving', 12 => 'christmas', 1, 2 => 'winter', default => 'animals' };
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="tl-page" data-tool="word-search" lang="en">
        <x-side-ad :wide="true" />
        @include('printables.partials.head', ['h1' => 'Word Search Maker', 'h1More' => 'Printable Puzzle with Answer Key',
            'lead' => 'Type your words and print a word search with a word bank and an answer key. Easy, medium or hard, 10 to 20 squares a side.',
            'facts' => [['10–20', 'squares a side'], ['Up to 40', 'words'], ['Free', 'with an answer key']]])

        <x-tool.bench>
            <x-slot:desk>
                <x-tool.mat label="Preview of your puzzle">
                    <div class="ws-desk">
                        <div class="ws-stack" data-ws-box style="aspect-ratio: 192 / 254; --ws-ar: .756">
                            <div class="tl-behind tl-paper ws-sheet" data-ws-behind aria-hidden="true" hidden></div>
                            <div class="tl-front tl-paper ws-sheet" data-ws-preview></div>
                        </div>
                        <div class="ws-aside">
                            <div class="tl-sheet ws-mini" data-ws-mini aria-hidden="true"></div>
                            <p class="tl-count" data-ws-info aria-live="polite">Word search</p>
                            <p class="tl-count-sub" data-ws-info-sub></p>
                        </div>
                    </div>
                </x-tool.mat>
                <x-tool.print-bar>
                    <x-slot:mini><b data-ws-mini-b>Word search</b><span data-ws-mini-sub></span></x-slot:mini>
                    <x-tool.print-button data-ws-print><span data-ws-print-label>Print puzzle and answer key</span></x-tool.print-button>
                    <button type="button" class="tl-textbtn" data-ws-new>New puzzle</button>
                    <x-slot:status><span data-ws-msg></span></x-slot:status>
                    <x-slot:note>To keep a PDF, choose “Save as PDF” as the printer. Turn off the browser's own headers and footers for a clean page.</x-slot:note>
                </x-tool.print-bar>
            </x-slot:desk>

            <noscript><p class="font-bold text-red">The puzzle is made in your browser: please turn on JavaScript.</p></noscript>

            <x-tool.section n="1" title="Title and words">
                <x-tool.field for="ws-lists" label="Start from a list" optional="(then change it as you like)">
                    <div class="ws-listrow">
                        <select id="ws-lists" data-ws-lists class="tl-input">
                            @foreach ($lists as $k => [$name, $words])
                                <option value="{{ $k }}" data-title="{{ $name === 'US states' ? 'US States' : $name }} Word Search" data-words="{{ implode('|', $words) }}" @selected($k === $season)>{{ $name }} ({{ count($words) }} words)</option>
                            @endforeach
                        </select>
                        <button type="button" class="tl-textbtn" data-ws-use>Use this list</button>
                    </div>
                </x-tool.field>
                <x-tool.field for="ws-title" label="Title" optional="(optional)">
                    <input id="ws-title" data-ws-title type="text" maxlength="50" autocomplete="off" placeholder="What the puzzle is about" class="tl-input">
                </x-tool.field>
                <x-tool.field for="ws-in" label="Your words" optional="(one per line, up to 40)">
                    <textarea id="ws-in" data-ws-in rows="7" maxlength="4000" spellcheck="true" aria-describedby="ws-count ws-warn" class="tl-input ws-words"></textarea>
                    <p id="ws-count" data-ws-count class="tl-hint" aria-live="polite"></p>
                    <p id="ws-warn" data-ws-warn class="tl-hint ws-warn" role="alert" hidden></p>
                </x-tool.field>
            </x-tool.section>

            <x-tool.section n="2" title="The puzzle">
                <x-tool.segmented name="ws-level" label="Level" :options="['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard']" value="medium" data-ws-level>
                    <p data-ws-level-note class="tl-hint"></p>
                </x-tool.segmented>
                <div class="tl-row2 tl-keep">
                    <x-tool.field for="ws-size" label="Grid size">
                        <select id="ws-size" data-ws-size class="tl-input">
                            @for ($n = 10; $n <= 20; $n++)<option value="{{ $n }}" @selected($n === 15)>{{ $n }} × {{ $n }}</option>@endfor
                        </select>
                    </x-tool.field>
                    <x-tool.segmented name="ws-paper" label="Paper" :options="['letter' => 'Letter', 'a4' => 'A4']" value="letter" data-ws-paper />
                </div>
            </x-tool.section>

            <x-tool.section n="3" title="Pages">
                <div>
                    <x-tool.switch id="ws-key" label="Answer key on page 2" hint="Every hidden word marked in the grid, to keep for yourself." data-ws-key :checked="true" />
                    <x-tool.switch id="ws-name" label="Name and date lines" hint="Lines at the top for a class or a group." data-ws-name :checked="true" />
                    <x-tool.switch id="ws-show" label="Show the answers in the preview" data-ws-show />
                    <x-tool.switch id="ws-ink" label="Ink saver" hint="Black and grey only: no red title line or coloured answer bands." data-ws-ink />
                </div>
                <x-tool.privacy>Your words stay in this browser for your next visit. Nothing is sent to us.</x-tool.privacy>
                <x-tool.more-actions>
                    <button type="button" class="tl-textbtn" data-ws-new>New puzzle</button>
                </x-tool.more-actions>
            </x-tool.section>
        </x-tool.bench>

        @include('printables.partials.guide')

        <h2 class="tl-h2">Which level to choose</h2>
        <ol class="tl-steps tl-cols-3">
            <li><h3>Easy</h3><ul><li>Words read left to right and top to bottom only. Good for early readers: they can follow a word with a finger.</li></ul></li>
            <li><h3>Medium</h3><ul><li>Adds words running diagonally down to the right. Still never backwards.</li></ul></li>
            <li><h3>Hard</h3><ul><li>All eight directions: across, down, up, diagonal, and backwards. Words can cross and share letters.</li></ul></li>
        </ol>

        @include('printables.partials.faq')
    </article>
</x-layouts.app>
