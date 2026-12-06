{{-- D393 Word search maker: the reader's words hidden in a grid in the browser (resources/js/tools/word-search.js, checked by
     tests/js/word-search.check.mjs; the page script is resources/js/tools/word-search-page.js). Nothing typed is sent anywhere. --}}
@php
    $lists = (require resource_path('printables/word-search-maker.php'))['lists'];
    $chip = 'flex min-h-11 items-center rounded-full border-2 border-navy px-4 font-bold hover:bg-paper aria-pressed:bg-navy aria-pressed:text-white';
    $field = 'mt-1 min-h-11 w-full rounded-xl border-2 border-rule bg-paper px-3 text-base focus:border-sky-deep focus:bg-white';
    $label = 'text-sm font-extrabold text-ink2';
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" data-tool="word-search" lang="en">
        <x-side-ad :wide="true" />
        @include('printables.partials.head', ['lead' => 'Type your words and print a word search puzzle with a word bank and an answer key. Easy, medium or hard, 10 to 20 squares a side, on Letter or A4 paper.'])

        <div class="mt-5 grid gap-5 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] sm:p-6 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
            <div class="flex min-w-0 flex-col gap-4">
                <noscript><p class="font-bold text-red">The puzzle is made in your browser: please turn on JavaScript.</p></noscript>
                <div>
                    <label for="ws-title" class="{{ $label }}">Title</label>
                    <input id="ws-title" data-ws-title type="text" maxlength="50" placeholder="Thanksgiving Word Search" class="{{ $field }}">
                </div>
                <div>
                    <p class="{{ $label }}">Start from a list <span class="font-normal">(then change it as you like)</span></p>
                    <div class="mt-1 flex flex-wrap gap-2">
                        @foreach ($lists as $k => [$name, $words])
                            <button type="button" data-ws-list="{{ $k }}" data-title="{{ $name === 'US states' ? 'US States' : $name }} Word Search" data-words="{{ implode('|', $words) }}" class="min-h-11 rounded-full border-2 border-rule px-3 text-sm font-bold text-navy hover:border-navy">{{ $name }}</button>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label for="ws-in" class="{{ $label }}">Your words <span class="font-normal">(one per line, up to 40)</span></label>
                    <textarea id="ws-in" data-ws-in rows="7" maxlength="4000" spellcheck="true" placeholder="TURKEY&#10;PUMPKIN&#10;HARVEST" class="mt-1 w-full resize-y rounded-xl border-2 border-rule bg-paper p-3 text-base uppercase leading-relaxed focus:border-sky-deep focus:bg-white"></textarea>
                    <p data-ws-count class="text-sm font-bold text-ink2" aria-live="polite"></p>
                </div>
                <div role="group" aria-labelledby="ws-level" class="flex flex-wrap gap-2">
                    <span id="ws-level" class="w-full {{ $label }}">Level</span>
                    <button type="button" data-ws-level="easy" aria-pressed="false" class="{{ $chip }}">Easy</button>
                    <button type="button" data-ws-level="medium" aria-pressed="true" class="{{ $chip }}">Medium</button>
                    <button type="button" data-ws-level="hard" aria-pressed="false" class="{{ $chip }}">Hard</button>
                    <p data-ws-level-note class="w-full text-sm text-ink2"></p>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="ws-size" class="{{ $label }}">Grid size</label>
                        <select id="ws-size" data-ws-size class="{{ $field }}">
                            @for ($n = 10; $n <= 20; $n++)<option value="{{ $n }}" @selected($n === 15)>{{ $n }} × {{ $n }}</option>@endfor
                        </select>
                    </div>
                    <div role="group" aria-labelledby="ws-paper">
                        <span id="ws-paper" class="{{ $label }}">Paper</span>
                        <div class="mt-1 flex flex-wrap gap-2">
                            <button type="button" data-ws-paper="letter" aria-pressed="true" class="{{ $chip }}">Letter</button>
                            <button type="button" data-ws-paper="a4" aria-pressed="false" class="{{ $chip }}">A4</button>
                        </div>
                    </div>
                </div>
                <div>
                    <label class="flex min-h-11 items-center gap-3 font-bold"><input type="checkbox" data-ws-key checked class="h-6 w-6"> Print the answer key on page 2</label>
                    <label class="flex min-h-11 items-center gap-3 font-bold"><input type="checkbox" data-ws-name checked class="h-6 w-6"> Name and date lines</label>
                </div>
            </div>

            <div class="flex min-w-0 flex-col gap-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="{{ $label }}" data-ws-info aria-live="polite">Preview</p>
                    <label class="flex min-h-11 items-center gap-2 text-sm font-bold"><input type="checkbox" data-ws-show class="h-5 w-5"> Show the answers</label>
                </div>
                <div data-ws-box class="overflow-hidden rounded-2xl border-2 border-rule bg-paper p-2">
                    <div data-ws-scale class="origin-top-left"><div data-ws-preview></div></div>
                </div>
                <p data-ws-msg class="min-h-6 font-bold text-red" role="status"></p>
                <div class="grid gap-2 sm:grid-cols-2">
                    <button type="button" data-ws-print class="flex min-h-11 items-center justify-center rounded-full bg-red px-5 font-extrabold text-white">Print puzzle</button>
                    <button type="button" data-ws-new class="flex min-h-11 items-center justify-center rounded-full border-2 border-navy px-4 font-extrabold hover:bg-paper">New puzzle</button>
                </div>
                <p class="text-sm text-ink2">To keep a PDF, choose <b>Save as PDF</b> as the printer. Turn off the browser's own headers and footers in the print window for a clean page.</p>
            </div>
        </div>

        @include('printables.partials.guide')

        <h2 class="mt-10 font-display text-3xl font-extrabold">Which level to choose</h2>
        <ul class="mt-3 grid gap-3 sm:grid-cols-3">
            <li class="rounded-2xl border-2 border-rule bg-white p-4"><b class="font-display text-xl">Easy</b><p class="mt-1 font-serif text-lg leading-relaxed">Words read left to right and top to bottom only. Good for early readers: they can follow a word with a finger.</p></li>
            <li class="rounded-2xl border-2 border-rule bg-white p-4"><b class="font-display text-xl">Medium</b><p class="mt-1 font-serif text-lg leading-relaxed">Adds words running diagonally down to the right. Still never backwards.</p></li>
            <li class="rounded-2xl border-2 border-rule bg-white p-4"><b class="font-display text-xl">Hard</b><p class="mt-1 font-serif text-lg leading-relaxed">All eight directions: across, down, up, diagonal, and backwards. Words can cross and share letters.</p></li>
        </ul>

        @include('printables.partials.faq')
    </article>
</x-layouts.app>
