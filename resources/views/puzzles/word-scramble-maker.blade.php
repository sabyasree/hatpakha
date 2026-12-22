{{-- Word scramble maker (/word-scramble-maker/, App\Support\PuzzlePages): the reader's own words mixed up on a worksheet,
     with a word box and an answer key. Everything happens in the browser (the mixing in resources/js/tools/pack.js, the
     sheet in pack-sheets.js, the controls in puzzle-page.js): there is no form, and the typed words are never sent to
     the server. The ready-made lists are the activity packs' own scramble words. A first visit shows an empty sheet,
     never invented words (D433). Ads come only after the tool and its controls. --}}
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="tl-page" data-tool="puzzle" data-pz="scramble" lang="en">
        <x-side-ad :wide="true" />
        <x-tool.head :crumbs="$crumbs" :h1="$w['h1']" :h1-more="$w['h1More']" :lead="$w['lead']" />

        <x-tool.bench>
            <x-slot:desk>@include('puzzles.partials.desk', ['label' => 'Preview of your worksheet', 'print' => 'Print the worksheet', 'new' => 'Mix again'])</x-slot:desk>

            <noscript><p class="font-bold text-red">The worksheet is made in your browser: please turn on JavaScript.</p></noscript>

            <x-tool.section n="1" title="Title and words">
                <x-tool.field for="pz-in" label="Your words" optional="(one per line, up to 30)">
                    <textarea id="pz-in" data-pz-in rows="7" maxlength="3000" spellcheck="true" autocomplete="off" aria-describedby="pz-words-n pz-warn" class="tl-input pz-words"></textarea>
                    <p id="pz-words-n" data-pz-words-n class="tl-hint" aria-live="polite"></p>
                    <p id="pz-warn" data-pz-warn class="tl-hint pz-warn" role="alert" hidden></p>
                    <button type="button" class="tl-textbtn pz-clear" data-pz-clear>Clear the words</button>
                </x-tool.field>
                <x-tool.field for="pz-title" label="Title" optional="(optional)">
                    <input id="pz-title" data-pz-title type="text" maxlength="40" autocomplete="off" placeholder="Word Scramble" class="tl-input">
                </x-tool.field>
                <x-tool.field for="pz-lists" label="Or start from a list" optional="(then change it as you like)">
                    <div class="pz-listrow">
                        <select id="pz-lists" data-pz-lists class="tl-input">
                            @foreach (\App\Support\PuzzlePages::wordLists() as [$name, $words])
                                <option data-title="{{ $name }} Word Scramble" data-words="{{ implode('|', $words) }}">{{ $name }} ({{ count($words) }} words)</option>
                            @endforeach
                        </select>
                        <button type="button" class="tl-textbtn" data-pz-use>Use this list</button>
                    </div>
                </x-tool.field>
            </x-tool.section>

            <x-tool.section n="2" title="Pages and paper">
                <div>
                    <x-tool.switch id="pz-wordbox" label="Word box under the list" hint="The answers in ABC order, for younger children to choose from." data-pz-wordbox />
                    <x-tool.switch id="pz-answers" label="Answer key on the last page" hint="Each mixed-up word beside the word it was, to keep for yourself." data-pz-answers :checked="true" />
                </div>
                <x-tool.segmented name="pz-paper" label="Paper" :options="['letter' => 'Letter', 'a4' => 'A4']" value="letter" />
                <x-tool.privacy>Your words stay in this browser for your next visit. Nothing is sent to us.</x-tool.privacy>
                <x-tool.more-actions>
                    <button type="button" class="tl-textbtn" data-pz-new>Mix again</button>
                </x-tool.more-actions>
            </x-tool.section>
        </x-tool.bench>

        @include('puzzles.partials.after', ['h1' => $w['h1']])
    </article>
</x-layouts.app>
