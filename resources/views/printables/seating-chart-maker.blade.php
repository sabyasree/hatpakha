{{-- D432 Seating chart maker: a class list seated in rows, at tables or in a U-shape, in the browser (resources/js/tools/seating.js,
     checked by tests/js/seating.check.mjs; the page script is resources/js/tools/seating-page.js). With a random name picker
     and a random group maker on the same list. Nothing typed is sent anywhere: classes are kept in this browser only. --}}
@php
    $h1 = $words['h1'];
    $chip = 'flex min-h-11 items-center rounded-full border-2 border-navy px-4 font-bold hover:bg-paper aria-pressed:bg-navy aria-pressed:text-white';
    $field = 'mt-1 min-h-11 w-full rounded-xl border-2 border-rule bg-paper px-3 text-base focus:border-sky-deep focus:bg-white';
    $label = 'text-sm font-extrabold text-ink2';
    $btn = 'flex min-h-11 items-center justify-center rounded-full border-2 border-navy px-4 font-extrabold hover:bg-paper disabled:opacity-40';
    $red = 'flex min-h-11 items-center justify-center rounded-full bg-red px-5 font-extrabold text-white hover:bg-red-deep';
    $box = 'rounded-2xl border-2 border-rule p-3';
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" data-tool="seating" lang="en">
        <x-side-ad :wide="true" />
        @include('printables.partials.head', ['lead' => $words['lead']])

        <section aria-label="Seating chart" class="mt-5 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] sm:p-6">
            <noscript><p class="font-bold text-red">The chart is made in your browser: please turn on JavaScript.</p></noscript>
            {{-- the class: several can be kept, each with its own list and chart --}}
            <div class="grid gap-3 sm:grid-cols-[minmax(0,1.2fr)_minmax(0,1.5fr)_minmax(0,1fr)]">
                <div>
                    <label for="st-class" class="{{ $label }}">Class</label>
                    <div class="flex gap-2">
                        <select id="st-class" data-st-class class="{{ $field }}"></select>
                        <button type="button" data-st-add class="{{ $btn }} mt-1 shrink-0" title="Start a new class">+ New</button>
                        <button type="button" data-st-del class="{{ $btn }} mt-1 shrink-0" title="Delete this class">Delete</button>
                    </div>
                </div>
                <div>
                    <label for="st-name" class="{{ $label }}">Class name <span class="font-normal">(printed as the title)</span></label>
                    <input id="st-name" data-st-name type="text" maxlength="50" placeholder="Room 12 Math" class="{{ $field }}">
                </div>
                <div>
                    <label for="st-period" class="{{ $label }}">Period or time</label>
                    <input id="st-period" data-st-period type="text" maxlength="30" placeholder="Period 3" class="{{ $field }}">
                </div>
            </div>

            <div class="mt-5 grid gap-5 lg:grid-flow-dense lg:grid-cols-[minmax(0,330px)_minmax(0,1fr)] lg:grid-rows-[auto_auto_1fr]">
                <div class="min-w-0 lg:col-start-1">
                    <label for="st-list" class="{{ $label }}">Class list <span class="font-normal">(one name per line, up to 60)</span></label>
                    <textarea id="st-list" data-st-list rows="8" maxlength="3000" spellcheck="false" autocomplete="off"
                              placeholder="Ava&#10;Ben&#10;Carlos&#10;Diya&#10;Ethan&#10;Fatima&#10;…"
                              class="mt-1 w-full resize-y rounded-xl border-2 border-rule bg-paper p-3 text-base leading-relaxed focus:border-sky-deep focus:bg-white"></textarea>
                    <p data-st-count class="text-sm font-bold text-ink2" aria-live="polite"></p>
                </div>

                {{-- the chart: on a phone it comes right under the list, on a wide screen beside everything else --}}
                <div class="min-w-0 lg:col-start-2 lg:row-span-3 lg:row-start-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" data-st-mix class="{{ $red }}">Mix seats</button>
                        <button type="button" data-st-alpha class="{{ $btn }}">Alphabetical</button>
                        <label for="st-sort" class="sr-only">Sort alphabetically by</label>
                        <select id="st-sort" data-st-sort class="min-h-11 rounded-xl border-2 border-rule bg-paper px-2 text-base">
                            <option value="first">by first name</option>
                            <option value="last">by last name</option>
                        </select>
                        <label class="flex min-h-11 items-center gap-2 text-sm font-bold"><input type="checkbox" data-st-back checked> Empty seats at the back</label>
                    </div>
                    <p data-st-msg class="mt-2 min-h-6 font-bold text-red" role="status"></p>
                    <p data-st-scroll hidden class="text-right text-sm font-bold text-sky-night">This room is wide: scroll sideways to see it all →</p>
                    <div data-st-chart-box class="mt-1 overflow-x-auto rounded-2xl border-2 border-rule bg-paper p-2">
                        <div data-st-chart class="relative mx-auto" role="group" aria-label="Seating chart: tap a student, then another seat, to swap"></div>
                    </div>
                    <div data-st-sel class="mt-2 flex min-h-11 flex-wrap items-center gap-2 rounded-2xl bg-sky-tint p-2 text-sky-night">
                        <p data-st-sel-text class="grow px-2 font-bold" aria-live="polite">Tap a student, then another seat, to swap them.</p>
                        <button type="button" data-st-lock hidden class="{{ $btn }} bg-white">Lock in this seat</button>
                        <button type="button" data-st-cancel hidden class="{{ $btn }} bg-white">Cancel</button>
                    </div>

                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <div role="group" aria-labelledby="st-view-l">
                            <span id="st-view-l" class="{{ $label }}">View</span>
                            <div class="mt-1 flex flex-wrap gap-2">
                                <button type="button" data-st-view="teacher" aria-pressed="true" class="{{ $chip }}">Teacher's view</button>
                                <button type="button" data-st-view="student" aria-pressed="false" class="{{ $chip }}">Students' view</button>
                            </div>
                            <p data-st-view-note class="mt-1 text-sm text-ink2"></p>
                        </div>
                        <div class="grid grid-cols-[auto_minmax(0,1fr)] gap-3">
                            <div role="group" aria-labelledby="st-paper-l">
                                <span id="st-paper-l" class="{{ $label }}">Paper</span>
                                <div class="mt-1 flex flex-wrap gap-2">
                                    <button type="button" data-st-paper="letter" aria-pressed="true" class="{{ $chip }}">Letter</button>
                                    <button type="button" data-st-paper="a4" aria-pressed="false" class="{{ $chip }}">A4</button>
                                </div>
                            </div>
                            <div>
                                <label for="st-date" class="{{ $label }}">Date <span class="font-normal">(optional)</span></label>
                                <input id="st-date" data-st-date type="date" class="{{ $field }}">
                            </div>
                        </div>
                    </div>
                    <div class="mt-3 grid gap-2 sm:grid-cols-2">
                        <button type="button" data-st-print class="{{ $red }}">Print seating chart</button>
                        <p class="self-center text-sm text-ink2">Prints landscape on one page. To keep a PDF, choose <b>Save as PDF</b> as the printer.</p>
                    </div>
                </div>

                <div class="min-w-0 lg:col-start-1">
                    <div role="group" aria-labelledby="st-kind-l">
                        <span id="st-kind-l" class="{{ $label }}">Room layout</span>
                        <div class="mt-1 flex flex-wrap gap-2">
                            <button type="button" data-st-kind="rows" aria-pressed="true" class="{{ $chip }}">Rows</button>
                            <button type="button" data-st-kind="groups" aria-pressed="false" class="{{ $chip }}">Tables</button>
                            <button type="button" data-st-kind="ushape" aria-pressed="false" class="{{ $chip }}">U-shape</button>
                        </div>
                    </div>
                    <div data-st-for="rows" class="mt-3 {{ $box }}">
                        <div class="grid grid-cols-2 gap-3">
                            <div><label for="st-rows" class="{{ $label }}">Rows</label>
                                <select id="st-rows" data-st-num="rows" class="{{ $field }}">@for ($n = 1; $n <= 10; $n++)<option value="{{ $n }}">{{ $n }}</option>@endfor</select></div>
                            <div><label for="st-cols" class="{{ $label }}">Desks per row</label>
                                <select id="st-cols" data-st-num="cols" class="{{ $field }}">@for ($n = 1; $n <= 10; $n++)<option value="{{ $n }}">{{ $n }}</option>@endfor</select></div>
                        </div>
                        <label class="mt-2 flex min-h-11 items-center gap-3 font-bold"><input type="checkbox" data-st-check="pairs"> Desks in pairs</label>
                        <label class="flex min-h-11 items-center gap-3 font-bold"><input type="checkbox" data-st-check="aisle"> Aisle in the middle</label>
                    </div>
                    <div data-st-for="groups" hidden class="mt-3 {{ $box }}">
                        <div class="grid grid-cols-2 gap-3">
                            <div><label for="st-tables" class="{{ $label }}">Tables</label>
                                <select id="st-tables" data-st-num="tables" class="{{ $field }}">@for ($n = 1; $n <= 12; $n++)<option value="{{ $n }}">{{ $n }}</option>@endfor</select></div>
                            <div><label for="st-size" class="{{ $label }}">Seats per table</label>
                                <select id="st-size" data-st-num="size" class="{{ $field }}">@foreach ([4, 5, 6] as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach</select></div>
                        </div>
                    </div>
                    <div data-st-for="ushape" hidden class="mt-3 {{ $box }}">
                        <label for="st-useats" class="{{ $label }}">Seats</label>
                        <select id="st-useats" data-st-num="useats" class="{{ $field }}">@for ($n = 4; $n <= 60; $n++)<option value="{{ $n }}">{{ $n }}</option>@endfor</select>
                        <label class="mt-2 flex min-h-11 items-center gap-3 font-bold"><input type="checkbox" data-st-check="inner"> A second, inner U</label>
                    </div>
                    <div role="group" aria-labelledby="st-teacher-l" class="mt-3">
                        <span id="st-teacher-l" class="{{ $label }}">Teacher's desk at the front</span>
                        <div class="mt-1 flex flex-wrap gap-2">
                            <button type="button" data-st-teacher="left" aria-pressed="false" class="{{ $chip }}">Left</button>
                            <button type="button" data-st-teacher="center" aria-pressed="true" class="{{ $chip }}">Middle</button>
                            <button type="button" data-st-teacher="right" aria-pressed="false" class="{{ $chip }}">Right</button>
                            <button type="button" data-st-teacher="none" aria-pressed="false" class="{{ $chip }}">None</button>
                        </div>
                    </div>
                    <p data-st-seats class="mt-3 text-sm font-bold text-ink2" aria-live="polite"></p>
                    <button type="button" data-st-fit hidden class="{{ $btn }} mt-1 w-full">Add seats for everyone</button>
                </div>

                <div class="min-w-0 lg:col-start-1">
                    <p id="st-apart-l" class="{{ $label }}">Keep apart <span class="font-normal">(Mix seats and the group maker keep these pairs out of neighboring seats)</span></p>
                    <div class="mt-1 grid grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] gap-2" role="group" aria-labelledby="st-apart-l">
                        <label for="st-apart-a" class="sr-only">First student</label>
                        <select id="st-apart-a" data-st-apart-a class="min-h-11 w-full rounded-xl border-2 border-rule bg-paper px-2 text-base"></select>
                        <label for="st-apart-b" class="sr-only">Second student</label>
                        <select id="st-apart-b" data-st-apart-b class="min-h-11 w-full rounded-xl border-2 border-rule bg-paper px-2 text-base"></select>
                        <button type="button" data-st-apart-add class="{{ $btn }}">Add</button>
                    </div>
                    <ul data-st-apart-list class="mt-2 flex flex-wrap gap-2"></ul>
                </div>
            </div>
            <p class="mt-4 text-sm text-ink2">Your class lists stay in this browser on this device. Nothing you type is sent to us or anyone else.</p>
        </section>

        {{-- the same class list, two more classroom tools --}}
        <section class="mt-6 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] sm:p-6" aria-label="Name picker and group maker">
            <div role="tablist" aria-label="More tools for this class" class="flex flex-wrap gap-2">
                <button type="button" role="tab" id="st-tab-pick" aria-controls="st-pick" aria-selected="true" data-st-tab="pick" class="min-h-11 rounded-full border-2 border-navy px-4 font-bold aria-selected:bg-navy aria-selected:text-white">Random name picker</button>
                <button type="button" role="tab" id="st-tab-groups" aria-controls="st-groups" aria-selected="false" tabindex="-1" data-st-tab="groups" class="min-h-11 rounded-full border-2 border-navy px-4 font-bold aria-selected:bg-navy aria-selected:text-white">Random group maker</button>
            </div>

            <div role="tabpanel" id="st-pick" aria-labelledby="st-tab-pick" class="mt-4">
                <h2 class="font-display text-2xl font-extrabold">Random name picker</h2>
                <p class="mt-1 max-w-[65ch] text-ink2">Pick a student to answer, read or go first. No one is picked twice until everyone has had a turn. It uses the class list above.</p>
                <div data-pk-name class="mt-3 flex min-h-36 items-center justify-center rounded-2xl border-2 border-navy bg-peach-light p-4 text-center font-display text-4xl font-extrabold break-words sm:text-6xl" aria-live="polite">?</div>
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <button type="button" data-pk-go class="{{ $red }}">Pick a name</button>
                    <button type="button" data-pk-reset class="{{ $btn }}">Start over</button>
                    <p data-pk-info class="px-2 text-sm font-bold text-ink2"></p>
                </div>
                <p class="mt-3 {{ $label }}">Picked so far</p>
                <ol data-pk-list class="mt-1 flex flex-wrap gap-2 text-sm"></ol>
            </div>

            <div role="tabpanel" id="st-groups" aria-labelledby="st-tab-groups" hidden class="mt-4">
                <h2 class="font-display text-2xl font-extrabold">Random group maker</h2>
                <p class="mt-1 max-w-[65ch] text-ink2">Split the class into random groups for projects, labs or stations. Group sizes stay within one student of each other.</p>
                <div class="mt-3 flex flex-wrap items-end gap-3">
                    <div role="group" aria-labelledby="st-gby-l">
                        <span id="st-gby-l" class="{{ $label }}">Make</span>
                        <div class="mt-1 flex flex-wrap gap-2">
                            <button type="button" data-gr-by="size" aria-pressed="true" class="{{ $chip }}">Groups of</button>
                            <button type="button" data-gr-by="count" aria-pressed="false" class="{{ $chip }}">Number of groups</button>
                        </div>
                    </div>
                    <div>
                        <label for="st-gn" class="{{ $label }}" data-gr-n-label>Students per group</label>
                        <select id="st-gn" data-gr-n class="{{ $field }} w-24">@for ($n = 2; $n <= 15; $n++)<option value="{{ $n }}">{{ $n }}</option>@endfor</select>
                    </div>
                    <label class="flex min-h-11 items-center gap-2 font-bold"><input type="checkbox" data-gr-apart checked> Keep apart the pairs above</label>
                </div>
                <div class="mt-3 flex flex-wrap gap-2">
                    <button type="button" data-gr-go class="{{ $red }}">Make groups</button>
                    <button type="button" data-gr-copy class="{{ $btn }}" disabled>Copy groups</button>
                    <button type="button" data-gr-print class="{{ $btn }}" disabled>Print groups</button>
                </div>
                <p data-gr-msg class="mt-2 min-h-6 font-bold text-red" role="status"></p>
                <div data-gr-out class="mt-1 grid gap-3 sm:grid-cols-2 lg:grid-cols-4"></div>
            </div>
        </section>

        @include('printables.partials.guide')

        <h2 class="mt-10 font-display text-3xl font-extrabold">Tips for a seating chart that works</h2>
        <ul class="mt-3 grid gap-3 sm:grid-cols-2">
            @foreach ($words['tips'] as [$head, $text])
                <li class="rounded-2xl border-2 border-rule bg-white p-4"><b class="font-display text-xl">{{ $head }}</b><p class="mt-1 font-serif text-lg leading-relaxed">{{ $text }}</p></li>
            @endforeach
        </ul>

        @include('printables.partials.faq')
    </article>
</x-layouts.app>
