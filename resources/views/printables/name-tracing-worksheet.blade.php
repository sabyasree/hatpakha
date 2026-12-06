{{-- D393: name tracing worksheet maker. Everything happens in the reader's browser (resources/js/tools/name-tracing-page.js draws
     an SVG page per name; the letters and the layout are resources/js/tools/name-tracing.js, checked by
     tests/js/name-tracing.check.mjs). The letters are our own single-line ball-and-stick print letters, so a tracing row prints
     as dots along the middle of each stroke. Cursive is left out: the site has no cursive handwriting font, and we add none. --}}
@php
    $chip = 'flex min-h-11 items-center justify-center rounded-full border-2 border-navy px-4 font-extrabold hover:bg-paper aria-pressed:bg-navy aria-pressed:text-white';
    $label = 'text-sm font-extrabold text-ink2';
    $field = 'mt-1 min-h-11 w-full rounded-xl border-2 border-rule bg-paper px-3 text-base focus:border-sky-deep focus:bg-white';
    $th = 'border-2 border-rule bg-peach-light px-3 py-2 text-left font-extrabold';
    $td = 'border-2 border-rule px-3 py-2';
    // the writing space (top line to baseline) of each size, as in name-tracing.js SIZES; rows that fit with the Name/Date line
    $sizes = [['Large', 'ages 3–4, first tries', 24, 5, 6], ['Medium', 'ages 4–5', 18, 7, 8], ['Small', 'ages 5–6 and up', 13, 10, 11]];
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" data-tool="name-tracing" lang="en">
        <x-side-ad :wide="true" />
        @include('printables.partials.head', ['lead' => 'Type a child\'s name, or a whole class list, and print a tracing sheet: the name in solid letters to look at, then dotted letters to trace on handwriting lines. Free, no sign-up.'])

        <noscript><p class="mt-4 font-bold text-red">This worksheet is drawn in your browser. Please turn on JavaScript to make one.</p></noscript>

        <div class="mt-5 grid grid-cols-1 items-start gap-5 lg:grid-cols-[22rem_minmax(0,1fr)]" data-nt-tools hidden>
            <div class="min-w-0 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] print:hidden">
                <label for="nt-names" class="{{ $label }}">Name <span class="font-normal">(for a class: one name per line, one page each)</span></label>
                <textarea id="nt-names" data-nt-names rows="3" maxlength="1500" autocomplete="off" autocapitalize="words" spellcheck="false" placeholder="Emma" class="{{ $field }} py-2 text-lg"></textarea>
                <p class="mt-1 text-sm text-ink2">Names stay in this browser; they are never sent to us.</p>

                <div role="group" aria-labelledby="nt-l-case" class="mt-4"><p id="nt-l-case" class="{{ $label }}">Letters</p>
                    <div class="mt-1 flex flex-wrap gap-2">
                        <button type="button" class="{{ $chip }}" data-nt-case="cap" aria-pressed="true">Emma</button>
                        <button type="button" class="{{ $chip }}" data-nt-case="upper" aria-pressed="false">EMMA</button>
                        <button type="button" class="{{ $chip }}" data-nt-case="lower" aria-pressed="false">emma</button>
                    </div></div>

                <div role="group" aria-labelledby="nt-l-size" class="mt-4"><p id="nt-l-size" class="{{ $label }}">Letter size</p>
                    <div class="mt-1 flex flex-wrap gap-2">
                        <button type="button" class="{{ $chip }}" data-nt-size="large" aria-pressed="true">Large</button>
                        <button type="button" class="{{ $chip }}" data-nt-size="medium" aria-pressed="false">Medium</button>
                        <button type="button" class="{{ $chip }}" data-nt-size="small" aria-pressed="false">Small</button>
                    </div></div>

                <div class="mt-4 grid grid-cols-2 gap-3">
                    <div><label for="nt-rows" class="{{ $label }}">Rows per page</label>
                        <select id="nt-rows" data-nt-rows class="{{ $field }}">
                            <option value="fill">As many as fit</option>
                            @foreach ([4, 5, 6, 7, 8] as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach
                        </select></div>
                    <div><label for="nt-blank" class="{{ $label }}">Blank rows at the end</label>
                        <select id="nt-blank" data-nt-blank class="{{ $field }}">
                            <option value="0">None</option><option value="1">1</option><option value="2">2</option>
                        </select></div>
                </div>

                <label class="mt-3 flex min-h-11 items-center gap-3 font-bold"><input type="checkbox" data-nt-header checked class="size-5"> "Name" and "Date" line at the top</label>

                <div role="group" aria-labelledby="nt-l-paper" class="mt-2"><p id="nt-l-paper" class="{{ $label }}">Paper</p>
                    <div class="mt-1 flex flex-wrap gap-2">
                        <button type="button" class="{{ $chip }}" data-nt-paper="letter" aria-pressed="true">US Letter</button>
                        <button type="button" class="{{ $chip }}" data-nt-paper="a4" aria-pressed="false">A4</button>
                    </div></div>

                <button type="button" class="mt-5 flex min-h-12 w-full items-center justify-center rounded-full bg-red px-6 text-lg font-extrabold text-white" data-nt-print>Print / Save as PDF</button>
                <p class="mt-2 min-h-6 text-sm font-bold text-red-dark" role="status" data-nt-msg></p>
                <p class="text-sm text-ink2">In the print window, pick <b>Save as PDF</b> to keep a file. Leave scale at <b>100%</b> so the letters keep their size.</p>
            </div>

            <section class="min-w-0" aria-labelledby="nt-preview-h">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="nt-preview-h" class="font-display text-xl font-extrabold">Preview <span class="text-base font-normal text-ink2">(prints exactly like this)</span></h2>
                    <p class="text-sm font-bold text-ink2" data-nt-count></p>
                </div>
                <p class="mt-1 min-h-5 text-sm text-ink2" data-nt-note aria-live="polite"></p>
                <div class="mx-auto mt-2 grid max-w-[640px] gap-6" data-nt-pages></div>
            </section>
        </div>

        @include('printables.partials.guide')

        <section class="mt-10" aria-labelledby="nt-sizes">
            <h2 id="nt-sizes" class="font-display text-3xl font-extrabold">Which letter size to pick</h2>
            <p class="mt-2 max-w-[70ch] font-serif text-lg leading-relaxed">Each row has the three lines of primary writing paper: a solid top line, a dashed midline and a solid baseline. Capitals and tall letters (b, d, h, k, l) touch the top line, small letters reach the midline, and the tails of g, j, p, q and y hang below the baseline. The sizes are the space from the top line to the baseline.</p>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full border-collapse bg-white text-base">
                    <caption class="sr-only">Letter sizes and rows per page</caption>
                    <thead><tr><th scope="col" class="{{ $th }}">Size</th><th scope="col" class="{{ $th }}">Good for</th><th scope="col" class="{{ $th }}">Writing space</th><th scope="col" class="{{ $th }}">Rows on US Letter</th><th scope="col" class="{{ $th }}">Rows on A4</th></tr></thead>
                    <tbody>
                        @foreach ($sizes as [$name, $who, $mm, $letter, $a4])
                            <tr><th scope="row" class="{{ $td }} font-extrabold">{{ $name }}</th><td class="{{ $td }}">{{ $who }}</td>
                                <td class="{{ $td }}">{{ $mm }} mm (about {{ number_format($mm / 25.4, 2) }} in)</td><td class="{{ $td }}">{{ $letter }}</td><td class="{{ $td }}">{{ $a4 }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-2 text-sm text-ink2">Rows counted with the Name and Date line at the top. The ages are a rough guide: go by how big your child writes now, and move to a smaller size when the letters look easy.</p>
        </section>

        @include('printables.partials.faq')
    </article>
</x-layouts.app>
