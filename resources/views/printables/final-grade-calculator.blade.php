{{-- D393/D433 Final grade calculator: the score needed on the final, from the current grade and the final's weight, in the
     tool pages' look: the result is a "final exam plan" on the mat (the score needed, a bar of what is already earned and
     what the final can add, the A/B/C/D table), printable on one sheet.
     needed = (desired − current × (1 − w)) / w, with w the final's weight as a fraction; the reverse is
     grade = current × (1 − w) + final × w. Worked out in the reader's browser (resources/js/tools/us-gpa.js, tested in
     tests/js/us-gpa.check.mjs; page script resources/js/tools/us-gpa-page.js, look resources/css/tools/us-gpa.css). The
     A/B/C/D rows use the plain 90/80/70/60 cutoffs; schools differ, and the page says so. Nothing is pre-filled: an empty
     plan prints with lines to write on. --}}
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="tl-page" data-tool="us-gpa" data-gpa-kind="final" lang="en">
        <x-side-ad :wide="true" />
        @include('printables.partials.head', ['h1' => 'Final Grade Calculator', 'h1More' => 'What Do I Need on My Final?',
            'lead' => 'Enter your grade now, how much the final counts and the grade you want. See the score you need, and your grade with any score.',
            'facts' => [['A, B, C, D', 'all at once'], ['Any score', 'what you\'d finish with'], ['Free', 'nothing is sent to us']]])

        <x-tool.bench>
            <x-slot:desk>
                <x-tool.mat label="Your final exam plan" class="gr-stage">
                    {{-- the plan: drawn here empty (lines to write on), filled by the page script as the reader types --}}
                    <div class="tl-front tl-paper gr-w" data-gpa-sheet>
                        <div class="gr" data-gpa-paper>
                            <div class="gr-head">
                                <div><div class="gr-kick">Final exam plan</div><div class="gr-title is-sm" data-gpa-title>What I need on the final</div></div>
                                <div class="gr-who"><div class="gr-wl">Name <span data-gpa-who></span></div><div class="gr-wl">Exam date <span></span></div></div>
                            </div>
                            <div class="gr-need">
                                <div class="gr-box is-main"><b>You need</b><span class="gr-big is-empty" data-gpa-value="needed"></span></div>
                                <p class="gr-say" data-gpa-line>Fill in the three boxes to see the score you need.</p>
                            </div>
                            <div class="gr-bar is-empty" data-gpa-bar aria-hidden="true">
                                <i class="have"></i><i class="can"></i><i class="goal"><span></span></i><i class="score"><span></span></i>
                                <span class="gr-scale"><span>0%</span><span>50%</span><span>100%</span></span>
                            </div>
                            <div class="gr-cols">
                                <table class="gr-cuts">
                                    <caption class="tl-sr">Score needed on the final for each letter grade</caption>
                                    <thead><tr><th scope="col">To finish with</th><th scope="col">You need on the final</th></tr></thead>
                                    <tbody data-gpa-cuts>
                                        @foreach ([['A', 90], ['B', 80], ['C', 70], ['D', 60]] as [$l, $c])
                                            <tr><th scope="row">{{ $l }} ({{ $c }}%)</th><td data-gpa-cut="{{ $c }}"><span class="gr-blank"></span></td></tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                <div>
                                    <div class="gr-if"><b>If I get this on the final</b><span data-gpa-reverse>…your grade will be shown here.</span></div>
                                    <ul class="gr-work mt-2" data-gpa-work></ul>
                                </div>
                            </div>
                            <p class="gr-facts" data-gpa-facts>Grade now <span class="gr-blank"></span> · Final counts <span class="gr-blank"></span> · Goal <span class="gr-blank"></span></p>
                            <p class="gr-rules">A, B, C and D on the common 90 / 80 / 70 / 60 scale. This assumes your current grade already counts everything except the final.</p>
                        </div>
                    </div>
                </x-tool.mat>
                <x-tool.print-bar>
                    <x-slot:mini><b data-gpa-mini-value>You need –</b><span data-gpa-mini-sub>on the final</span></x-slot:mini>
                    <x-tool.print-button data-gpa-print><span>Print my exam plan</span></x-tool.print-button>
                    <button type="button" class="tl-textbtn" data-gpa-copy>Copy result</button>
                    <button type="button" class="tl-textbtn" data-gpa-reset>Clear all</button>
                    <x-slot:note>One sheet. To keep a PDF, choose “Save as PDF” as the printer.</x-slot:note>
                </x-tool.print-bar>
            </x-slot:desk>

            <noscript><p class="font-bold text-red">This calculator works in your browser; please turn on JavaScript. The formula below works by hand too.</p></noscript>
            <p class="tl-sr" aria-live="polite" data-gpa-say></p>

            <x-tool.section n="1" title="Your class">
                <x-tool.field for="fg-current" label="Current grade" hint="The one in your school's grade portal, before the final.">
                    <div class="tl-joined"><input id="fg-current" data-gpa-in="current" type="text" inputmode="decimal" autocomplete="off" maxlength="6" aria-describedby="fg-current-hint" class="tl-input"><span class="gr-unit" aria-hidden="true">%</span></div>
                </x-tool.field>
                <x-tool.field for="fg-weight" label="Final exam is worth" hint="From the syllabus (“Final exam: 20%”).">
                    <div class="tl-joined"><input id="fg-weight" data-gpa-in="weight" type="text" inputmode="decimal" autocomplete="off" maxlength="5" aria-describedby="fg-weight-hint" class="tl-input"><span class="gr-unit" aria-hidden="true">%</span></div>
                    <x-tool.suggest for="fg-weight" :items="['10', '15', '20', '25', '30', '40']" label="Use:" />
                </x-tool.field>
                <x-tool.field for="fg-desired" label="Grade I want">
                    <div class="tl-joined"><input id="fg-desired" data-gpa-in="desired" type="text" inputmode="decimal" autocomplete="off" maxlength="6" class="tl-input"><span class="gr-unit" aria-hidden="true">%</span></div>
                    <div class="tl-suggest"><span aria-hidden="true">Use:</span>
                        @foreach ([['A', 90], ['B', 80], ['C', 70], ['D', 60]] as [$l, $c])<button type="button" data-tl-suggest="fg-desired" data-value="{{ $c }}" aria-label="Use: {{ $c }}% for {{ $l === 'A' ? 'an' : 'a' }} {{ $l }}">{{ $l }} {{ $c }}</button>@endforeach
                    </div>
                </x-tool.field>
            </x-tool.section>

            <x-tool.section n="2" title="If I get this on the final…">
                <x-tool.field for="fg-score" label="Final exam score" optional="(optional)">
                    <div class="tl-joined"><input id="fg-score" data-gpa-in="score" type="text" inputmode="decimal" autocomplete="off" maxlength="6" class="tl-input"><span class="gr-unit" aria-hidden="true">%</span></div>
                </x-tool.field>
                <p class="gr-out" data-gpa-reverse-form>Fill in your current grade and the final's weight first.</p>
            </x-tool.section>

            <x-tool.section n="3" title="On the sheet">
                <div class="tl-row2">
                    <x-tool.field for="fg-class" label="Class" optional="(optional)">
                        <input id="fg-class" data-gpa-meta="class" type="text" maxlength="40" autocomplete="off" placeholder="The subject" class="tl-input">
                    </x-tool.field>
                    <x-tool.field for="fg-name" label="Your name" optional="(optional)">
                        <input id="fg-name" data-gpa-meta="name" type="text" maxlength="60" autocomplete="off" class="tl-input">
                    </x-tool.field>
                </div>
                <x-tool.segmented name="fg-paper" label="Paper" :options="['letter' => 'Letter', 'a4' => 'A4']" value="letter" data-gpa-meta="paper" />
                <div>
                    <x-tool.switch id="fg-ink" label="Ink saver" hint="No coloured fills: black lines on white paper." data-gpa-meta="ink" />
                </div>
                <x-tool.privacy>Your grades are not sent to us: the sums are done in your browser, and what you type stays in this browser only.</x-tool.privacy>
                <x-tool.more-actions>
                    <button type="button" class="tl-textbtn" data-gpa-copy>Copy result</button>
                    <button type="button" class="tl-textbtn" data-gpa-reset>Clear all</button>
                </x-tool.more-actions>
                <p class="gr-msg" role="status" data-gpa-msg></p>
            </x-tool.section>
        </x-tool.bench>

        @include('printables.partials.guide', ['h1' => 'Final Grade Calculator'])

        <h2 class="tl-h2" id="fg-formula">The formula</h2>
        <div class="tl-prose">
            <p>Your final grade is a mix of what you have now and the final exam, in the proportion the syllabus sets. With <i>w</i> the final's weight as a decimal (20% = 0.2):</p>
            <p class="gr-formula">final grade = current × (1 − w) + final exam × w</p>
            <p>Turn it around to find the score you need:</p>
            <p class="gr-formula">needed = (desired − current × (1 − w)) ÷ w</p>
            <p><b>Example:</b> you have an 85%, the final is worth 20%, and you want an 80%. 85 × 0.8 = 68, so the final has to bring 80 − 68 = 12 points; 12 ÷ 0.2 = 60. You need a 60% on the final. For a 90% you would need (90 − 68) ÷ 0.2 = 110%, which is only possible with extra credit.</p>
            <p>The A, B, C and D rows use the common 90 / 80 / 70 / 60 cutoffs. Many schools draw them elsewhere (an A from 93%, a D from 65%); type your school's cutoff as the grade you want to get its exact number.</p>
        </div>
        <p class="tl-note-box">This assumes your current grade already counts everything except the final. If more work is still to be graded, ask your teacher.</p>

        @include('printables.partials.faq')
    </article>
</x-layouts.app>
