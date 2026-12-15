{{-- D432/D433 Seating chart maker: a class list seated in rows, at tables or in a U-shape, in the browser (rules in
     resources/js/tools/seating.js, checked by tests/js/seating.check.mjs; the page script is resources/js/tools/seating-page.js,
     the chart's look resources/css/tools/seating.css). With a random name picker and a random group maker on the same list.
     Nothing typed is sent anywhere: classes are kept in this browser only. Nothing is pre-filled: with no class list the chart
     is a room of numbered blank desks that prints with a line on each desk to write a name (direction.md §7.3). --}}
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="tl-page" data-tool="seating" lang="en">
        <x-side-ad :wide="true" />
        @include('printables.partials.head', ['h1' => $words['h1'], 'h1More' => $words['h1More'], 'lead' => $words['lead'],
            'facts' => [['Up to 60', 'students a class'], ['Rows, tables, U', 'room layouts'], ['Free', 'nothing is sent to us']]])

        <x-tool.bench :wide="true">
            <x-slot:desk>
                <x-tool.mat label="Your seating chart">
                    <p class="sc-scrollhint" data-st-scroll hidden>This room is wide: scroll sideways to see all of it →</p>
                    <div class="sc-scroll" data-st-stage>
                        <div class="tl-behind tl-paper sc-sheet" data-st-behind aria-hidden="true"></div>
                        {{-- the space is kept before the script draws the chart (no layout shift) --}}
                        <div class="tl-front tl-paper sc-sheet" data-st-chart role="group" aria-label="Seating chart: tap a student, then another seat, to swap them" style="aspect-ratio: 279.4 / 215.9"></div>
                    </div>
                    <div class="sc-matbar">
                        <button type="button" class="sc-matbtn" data-st-mix><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 3h5v5M4 20 21 3M21 16v5h-5M15 15l6 6M4 4l5 5"/></svg>Mix seats</button>
                        <button type="button" class="sc-matbtn" data-st-alpha>Alphabetical</button>
                        <p class="sc-seltext" data-st-sel-text aria-live="polite"></p>
                        <div class="sc-selbtns">
                            <button type="button" class="sc-matbtn" data-st-lock hidden>Lock in this seat</button>
                            <button type="button" class="sc-matbtn" data-st-cancel hidden>Cancel</button>
                        </div>
                    </div>
                </x-tool.mat>
                <p class="sc-msg" data-st-msg role="status"></p>
                <x-tool.print-bar>
                    <x-slot:mini><b data-st-mini>30 desks</b><span data-st-mini-sub>1 sheet, US Letter</span></x-slot:mini>
                    <x-tool.print-button data-st-print>Print seating chart</x-tool.print-button>
                    <x-slot:note>Prints sideways on one sheet. To keep a PDF, choose “Save as PDF” as the printer; set the scale to 100%.</x-slot:note>
                </x-tool.print-bar>
            </x-slot:desk>

            <noscript><p class="font-bold text-red">The chart is made in your browser: please turn on JavaScript.</p></noscript>

            <x-tool.section n="1" title="Your class">
                <x-tool.field for="st-class" label="Class" hint="Keep several classes here, each with its own list and chart.">
                    <div class="sc-classrow">
                        <select id="st-class" data-st-class aria-describedby="st-class-hint" class="tl-input"></select>
                        <button type="button" class="tl-textbtn" data-st-add>New class</button>
                        <button type="button" class="tl-textbtn" data-st-del>Delete</button>
                    </div>
                </x-tool.field>
                <x-tool.field for="st-list" label="Class list" hint="One name per line, up to 60. A column copied from a spreadsheet or your gradebook works too.">
                    <textarea id="st-list" data-st-list rows="7" maxlength="3000" spellcheck="false" autocomplete="off" placeholder="One name per line"
                              aria-describedby="st-list-hint st-count" class="tl-input"></textarea>
                    <p class="sc-count" id="st-count" data-st-count aria-live="polite"></p>
                </x-tool.field>
                <div class="tl-row2">
                    <x-tool.field for="st-name" label="Class name" optional="(the title)">
                        <input id="st-name" data-st-name type="text" maxlength="50" autocomplete="off" class="tl-input">
                    </x-tool.field>
                    <x-tool.field for="st-period" label="Period or time" optional="(optional)">
                        <input id="st-period" data-st-period type="text" maxlength="30" autocomplete="off" class="tl-input">
                    </x-tool.field>
                </div>
            </x-tool.section>

            <x-tool.section n="2" title="The room">
                <x-tool.picker name="st-kind" label="Layout">
                    @foreach (['rows' => 'Rows', 'groups' => 'Tables', 'ushape' => 'U-shape'] as $k => $l)
                        <x-tool.pick :value="$k" :label="$l" :checked="$k === 'rows'"><div class="sc-thumbwrap" data-st-thumb="{{ $k }}"></div></x-tool.pick>
                    @endforeach
                </x-tool.picker>
                <div data-st-for="rows">
                    <div class="tl-row2 tl-keep">
                        <x-tool.stepper id="st-rows" label="Rows" :min="1" :max="10" value="5" less="One row fewer" more="One more row" data-st-num="rows" />
                        <x-tool.stepper id="st-cols" label="Desks per row" :min="1" :max="10" value="6" less="One desk fewer" more="One more desk" data-st-num="cols" />
                    </div>
                    <div>
                        <x-tool.switch id="st-pairs" label="Desks in pairs" hint="Two desks side by side, then a gap." data-st-check="pairs" />
                        <x-tool.switch id="st-aisle" label="Aisle in the middle" hint="A wider gap down the middle of the room." data-st-check="aisle" />
                    </div>
                </div>
                <div data-st-for="groups" hidden>
                    <div class="tl-row2 tl-keep">
                        <x-tool.stepper id="st-tables" label="Tables" :min="1" :max="12" value="6" less="One table fewer" more="One more table" data-st-num="tables" />
                        <x-tool.segmented name="st-size" label="Seats per table" :options="[4 => '4', 5 => '5', 6 => '6']" :value="4" />
                    </div>
                </div>
                <div data-st-for="ushape" hidden>
                    <x-tool.stepper id="st-useats" label="Seats" :min="4" :max="60" value="24" less="One seat fewer" more="One more seat" data-st-num="useats" />
                    <x-tool.switch id="st-inner" label="A second, inner U" hint="For a big class: a smaller U inside the first." data-st-check="inner" />
                </div>
                <div class="pt-4">
                    <x-tool.segmented name="st-teacher" label="Teacher's desk" :options="['left' => 'Left', 'center' => 'Middle', 'right' => 'Right', 'none' => 'None']" value="center" />
                    <x-tool.segmented name="st-door" label="Door" :options="['left' => 'Left', 'right' => 'Right', 'none' => 'None']" value="left"
                                      hint="Left and right as you stand at the front, facing the class." />
                </div>
                <p class="sc-seats" data-st-seats aria-live="polite"></p>
                <button type="button" class="tl-textbtn" data-st-fit hidden>Add seats for everyone</button>
            </x-tool.section>

            <x-tool.section n="3" title="Mixing the seats">
                <div>
                    <x-tool.switch id="st-back" label="Empty seats at the back" hint="With more seats than students, Mix seats leaves the back seats free." data-st-back :checked="true" />
                </div>
                <x-tool.field for="st-sort" label="Alphabetical by">
                    <select id="st-sort" data-st-sort class="tl-input">
                        <option value="first">First name</option>
                        <option value="last">Last name</option>
                    </select>
                </x-tool.field>
                <div class="tl-f">
                    <span class="tl-label" id="st-apart-l">Keep apart</span>
                    <p class="tl-hint" id="st-apart-hint">Mix seats and the group maker keep these two out of neighboring seats and groups.</p>
                    <div class="sc-apart-in" role="group" aria-labelledby="st-apart-l" aria-describedby="st-apart-hint">
                        <label for="st-apart-a" class="tl-sr">First student</label>
                        <select id="st-apart-a" data-st-apart-a class="tl-input"></select>
                        <label for="st-apart-b" class="tl-sr">Second student</label>
                        <select id="st-apart-b" data-st-apart-b class="tl-input"></select>
                    </div>
                    <div><button type="button" class="sc-outline" data-st-apart-add>Keep these two apart</button></div>
                    <ul class="sc-apart-list" data-st-apart-list aria-label="Pairs kept apart"></ul>
                </div>
            </x-tool.section>

            <x-tool.section n="4" title="Paper">
                <x-tool.segmented name="st-view" label="View" :options="['teacher' => ['Teacher\'s view', 'front at the bottom'], 'student' => ['Students\' view', 'front at the top']]" value="teacher" />
                <div class="tl-row2 tl-keep">
                    <x-tool.segmented name="st-paper" label="Paper" :options="['letter' => 'Letter', 'a4' => 'A4']" value="letter" />
                    <x-tool.field for="st-date" label="Date" optional="(optional)"><input id="st-date" data-st-date type="date" class="tl-input"></x-tool.field>
                </div>
                <x-tool.field for="st-teacher-name" label="Teacher's name" optional="(optional)" hint="Left empty, the chart has a line to write it on.">
                    <input id="st-teacher-name" data-st-teacher-name type="text" maxlength="40" autocomplete="off" aria-describedby="st-teacher-name-hint" class="tl-input">
                </x-tool.field>
                <div>
                    <x-tool.switch id="st-ink" label="Ink saver" hint="Lines only: no colour on the teacher's desk and the tables." data-st-ink />
                </div>
                <x-tool.privacy>Your class lists stay in this browser on this device. Nothing you type is sent to us or anyone else.</x-tool.privacy>
            </x-tool.section>
        </x-tool.bench>

        {{-- the same class list, two more classroom tools --}}
        <section class="sc-more print:hidden" aria-label="Name picker and group maker">
            <div role="tablist" aria-label="More tools for this class" class="sc-tabs">
                <button type="button" role="tab" id="st-tab-pick" aria-controls="st-pick" aria-selected="true" data-st-tab="pick">Random name picker</button>
                <button type="button" role="tab" id="st-tab-groups" aria-controls="st-groups" aria-selected="false" tabindex="-1" data-st-tab="groups">Random group maker</button>
            </div>

            <div role="tabpanel" id="st-pick" aria-labelledby="st-tab-pick" class="sc-panel">
                <div>
                    <h2 class="tl-h2">Random name picker</h2>
                    <p class="sc-panel-text">Pick a student to answer, read or go first. No one is picked twice until everyone has had a turn. It uses the class list above.</p>
                    <div class="sc-btnrow">
                        <button type="button" class="sc-go" data-pk-go>Pick a name</button>
                        <button type="button" class="tl-textbtn" data-pk-reset>Start over</button>
                    </div>
                    <p class="tl-label mt-5" id="st-picked-l">Picked so far</p>
                    <ol class="sc-picked" data-pk-list aria-labelledby="st-picked-l"></ol>
                    <p class="tl-hint" data-pk-none>Nobody yet in this round.</p>
                </div>
                <x-tool.mat label="The picked name" :ruler="false">
                    <div class="sc-slip tl-paper"><span data-pk-name aria-live="polite">?</span></div>
                    <p class="sc-info" data-pk-info></p>
                </x-tool.mat>
            </div>

            <div role="tabpanel" id="st-groups" aria-labelledby="st-tab-groups" class="sc-panel" hidden>
                <div>
                    <h2 class="tl-h2">Random group maker</h2>
                    <p class="sc-panel-text">Split the class into random groups for projects, labs or stations. Group sizes stay within one student of each other.</p>
                    <x-tool.segmented name="gr-by" label="Make" :options="['size' => 'Groups of a size', 'count' => 'A number of groups']" value="size" />
                    <div class="max-w-48"><x-tool.stepper id="st-gn" label="Students per group" :min="2" :max="15" value="4" less="One fewer" more="One more" data-gr-n /></div>
                    <div>
                        <x-tool.switch id="gr-apart" label="Keep apart the pairs from the chart" hint="The pairs under Keep apart go to different groups." data-gr-apart :checked="true" />
                    </div>
                    <div class="sc-btnrow mt-4">
                        <button type="button" class="sc-go" data-gr-go>Make groups</button>
                        <button type="button" class="tl-textbtn" data-gr-copy disabled>Copy groups</button>
                        <button type="button" class="tl-textbtn" data-gr-print disabled>Print groups</button>
                    </div>
                    <p class="sc-msg" data-gr-msg role="status"></p>
                </div>
                <x-tool.mat label="Your groups" :ruler="false">
                    <div class="sc-cards" data-gr-out></div>
                    <p class="sc-empty" data-gr-empty>Your groups appear here, ready to copy or print.</p>
                </x-tool.mat>
            </div>
        </section>

        @include('printables.partials.guide', ['h1' => $words['h1']])

        <h2 class="tl-h2">Tips for a seating chart that works</h2>
        <div class="tl-prose">
            @foreach ($words['tips'] as [$head, $text])
                <h3 class="tl-h3">{{ $head }}</h3>
                <p>{{ $text }}</p>
            @endforeach
        </div>

        @include('printables.partials.faq')
    </article>
</x-layouts.app>
