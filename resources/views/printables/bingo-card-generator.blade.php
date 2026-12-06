{{-- D393 Bingo card generator: classic 1-75 bingo or the reader's own words, made in the browser (resources/js/tools/bingo.js,
     checked by tests/js/bingo.check.mjs; the page script is resources/js/tools/bingo-page.js). Nothing typed is sent anywhere.
     The column ranges below are the standard US 75-ball game: B 1-15, I 16-30, N 31-45, G 46-60, O 61-75. --}}
@php
    $lists = (require resource_path('printables/bingo-card-generator.php'))['lists'];
    $chip = 'flex min-h-11 items-center rounded-full border-2 border-navy px-4 font-bold hover:bg-paper aria-pressed:bg-navy aria-pressed:text-white';
    $field = 'mt-1 min-h-11 w-full rounded-xl border-2 border-rule bg-paper px-3 text-base focus:border-sky-deep focus:bg-white';
    $label = 'text-sm font-extrabold text-ink2';
    $th = 'border-2 border-rule bg-peach-light px-3 py-2 text-left font-extrabold';
    $td = 'border-2 border-rule px-3 py-2';
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" data-tool="bingo" lang="en">
        <x-side-ad :wide="true" />
        @include('printables.partials.head', ['lead' => 'Print bingo cards with numbers 1–75 or your own words: baby shower, classroom sight words, Christmas, road trip or any party. Up to 100 cards, every one different, with a caller\'s sheet.'])

        <div class="mt-5 grid gap-5 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] sm:p-6 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
            <div class="flex min-w-0 flex-col gap-4">
                <noscript><p class="font-bold text-red">The cards are made in your browser: please turn on JavaScript.</p></noscript>
                <div role="group" aria-labelledby="bg-mode" class="flex flex-wrap gap-2">
                    <span id="bg-mode" class="w-full {{ $label }}">What goes on the cards</span>
                    <button type="button" data-bg-mode="classic" aria-pressed="true" class="{{ $chip }}">Numbers 1–75</button>
                    <button type="button" data-bg-mode="words" aria-pressed="false" class="{{ $chip }}">My own words</button>
                </div>

                <div data-bg-words hidden class="flex flex-col gap-3">
                    <div>
                        <p class="{{ $label }}">Start from a list <span class="font-normal">(then change it as you like)</span></p>
                        <div class="mt-1 flex flex-wrap gap-2">
                            @foreach ($lists as $k => [$name, $words])
                                <button type="button" data-bg-list="{{ $k }}" data-title="{{ in_array($k, ['preprimer', 'primer']) ? 'Sight Word Bingo' : ucwords($name).' Bingo' }}" data-words="{{ implode('|', $words) }}" class="min-h-11 rounded-full border-2 border-rule px-3 text-sm font-bold text-navy hover:border-navy">{{ $name }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label for="bg-in" class="{{ $label }}">Your words <span class="font-normal">(one per line)</span></label>
                        <textarea id="bg-in" data-bg-in rows="7" maxlength="12000" spellcheck="true" placeholder="Diapers&#10;Baby bottle&#10;Rattle" class="mt-1 w-full resize-y rounded-xl border-2 border-rule bg-paper p-3 text-base leading-relaxed focus:border-sky-deep focus:bg-white"></textarea>
                        <p data-bg-count class="text-sm font-bold" aria-live="polite"></p>
                    </div>
                    <div role="group" aria-labelledby="bg-size" class="flex flex-wrap gap-2">
                        <span id="bg-size" class="w-full {{ $label }}">Card size</span>
                        @foreach ([5, 4, 3] as $n)
                            <button type="button" data-bg-size="{{ $n }}" aria-pressed="{{ $n === 5 ? 'true' : 'false' }}" class="{{ $chip }}">{{ $n }} × {{ $n }}</button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label for="bg-title" class="{{ $label }}">Title on each card <span class="font-normal">(optional)</span></label>
                    <input id="bg-title" data-bg-title type="text" maxlength="40" placeholder="Baby Shower Bingo" class="{{ $field }}">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="bg-count" class="{{ $label }}">Number of cards</label>
                        <input id="bg-count" data-bg-count-in type="number" inputmode="numeric" min="1" max="100" value="12" class="{{ $field }}">
                    </div>
                    <div>
                        <label for="bg-seed" class="{{ $label }}">Set number</label>
                        <div class="flex gap-2">
                            <input id="bg-seed" data-bg-seed type="text" inputmode="numeric" maxlength="6" autocomplete="off" class="{{ $field }} min-w-0">
                            <button type="button" data-bg-new class="mt-1 min-h-11 shrink-0 rounded-full border-2 border-navy px-3 text-sm font-bold hover:bg-paper" aria-label="New set of cards">New</button>
                        </div>
                    </div>
                </div>
                <div role="group" aria-labelledby="bg-per" class="flex flex-wrap gap-2">
                    <span id="bg-per" class="w-full {{ $label }}">Cards per page</span>
                    @foreach ([1, 2, 4] as $n)
                        <button type="button" data-bg-per="{{ $n }}" aria-pressed="{{ $n === 2 ? 'true' : 'false' }}" class="{{ $chip }}">{{ $n }}</button>
                    @endforeach
                </div>
                <div role="group" aria-labelledby="bg-paper" class="flex flex-wrap gap-2">
                    <span id="bg-paper" class="w-full {{ $label }}">Paper</span>
                    <button type="button" data-bg-paper="letter" aria-pressed="true" class="{{ $chip }}">US Letter</button>
                    <button type="button" data-bg-paper="a4" aria-pressed="false" class="{{ $chip }}">A4</button>
                </div>
                <div>
                    <label class="flex min-h-11 items-center gap-3 font-bold"><input type="checkbox" data-bg-free checked class="h-6 w-6"> FREE space in the middle</label>
                    <p data-bg-free-note class="text-sm text-ink2" hidden>A 4 × 4 card has no middle square, so it has no free space.</p>
                    <label class="flex min-h-11 items-center gap-3 font-bold"><input type="checkbox" data-bg-caller checked class="h-6 w-6"> Add the caller's sheet after the cards</label>
                </div>
            </div>

            <div class="flex min-w-0 flex-col gap-3">
                <p class="{{ $label }}" data-bg-info aria-live="polite">Preview</p>
                <div data-bg-box class="overflow-hidden rounded-2xl border-2 border-rule bg-paper p-2">
                    <div data-bg-scale class="origin-top-left"><div data-bg-preview></div></div>
                </div>
                <p data-bg-msg class="min-h-6 font-bold text-red" role="status"></p>
                <div class="grid gap-2 sm:grid-cols-2">
                    <button type="button" data-bg-print class="flex min-h-11 items-center justify-center rounded-full bg-red px-5 font-extrabold text-white">Print cards</button>
                    <button type="button" data-bg-print-caller class="flex min-h-11 items-center justify-center rounded-full border-2 border-navy px-4 font-extrabold hover:bg-paper">Print caller's sheet only</button>
                </div>
                <p class="text-sm text-ink2">To keep a PDF, choose <b>Save as PDF</b> as the printer. Turn off the browser's own headers and footers in the print window for a clean page.</p>
            </div>
        </div>

        @include('printables.partials.guide')

        <h2 class="mt-10 font-display text-3xl font-extrabold">The numbers on a classic bingo card</h2>
        <p class="mt-2 max-w-[70ch] font-serif text-lg leading-relaxed">American bingo halls and home sets use 75 balls. Each column of the card draws its five numbers from its own range, so a caller says the letter with the number ("B 7", "O 68") and players know where to look.</p>
        <div class="mt-3 overflow-x-auto">
            <table class="w-full max-w-xl border-collapse bg-white text-base">
                <thead><tr><th class="{{ $th }}">Column</th><th class="{{ $th }}">Numbers</th><th class="{{ $th }}">On each card</th></tr></thead>
                <tbody>
                    @foreach ([['B', 1, 15], ['I', 16, 30], ['N', 31, 45], ['G', 46, 60], ['O', 61, 75]] as [$l, $a, $b])
                        <tr><td class="{{ $td }} font-extrabold">{{ $l }}</td><td class="{{ $td }}">{{ $a }}–{{ $b }}</td><td class="{{ $td }}">{{ $l === 'N' ? '4 numbers and the FREE space' : '5 numbers' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <h3 class="mt-6 font-display text-2xl font-extrabold">Ways to win</h3>
        <ul class="mt-2 max-w-[70ch] list-disc space-y-1 pl-6 font-serif text-lg leading-relaxed">
            <li><b>A line:</b> five in a row across, down or corner to corner. The FREE space counts.</li>
            <li><b>Four corners:</b> the four corner squares.</li>
            <li><b>Blackout</b> (or cover-all): every square on the card. It takes the longest, so it suits a last game or a big prize.</li>
        </ul>
        <p class="mt-2 max-w-[70ch] font-serif text-lg leading-relaxed">Agree on the pattern before you start. For a classroom or a baby shower, a line is quick and keeps everyone playing.</p>

        @include('printables.partials.faq')
    </article>
</x-layouts.app>
