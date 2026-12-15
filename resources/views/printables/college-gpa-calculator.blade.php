{{-- D393/D433 College GPA calculator: semester GPA, new cumulative GPA, and the average needed to reach a target, in the tool
     pages' look: the result is a GPA report on the mat, printable as a one-page report. Worked out in the reader's browser
     (resources/js/tools/us-gpa.js, tested in tests/js/us-gpa.check.mjs; page script resources/js/tools/us-gpa-page.js, the
     report's look resources/css/tools/us-gpa.css). Points: the usual US plus/minus 4.0 scale (A 4.0, A- 3.7 … D- 0.7, F 0);
     P/NP and W do not count in the GPA. Colleges differ (A+ = 4.33 at some), so the page says to check the college's catalog.
     Nothing is pre-filled: an empty report prints as a blank worksheet. --}}
@php
    $points = [['A+', '4.0 (4.33 at some colleges)'], ['A', '4.0'], ['A-', '3.7'], ['B+', '3.3'], ['B', '3.0'], ['B-', '2.7'], ['C+', '2.3'], ['C', '2.0'],
        ['C-', '1.7'], ['D+', '1.3'], ['D', '1.0'], ['D-', '0.7'], ['F', '0.0'], ['P / NP', 'Not counted'], ['W', 'Not counted']];
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="tl-page" data-tool="us-gpa" data-gpa-kind="college" lang="en">
        <x-side-ad :wide="true" />
        @include('printables.partials.head', ['h1' => 'College GPA Calculator', 'h1More' => 'Semester and Cumulative',
            'lead' => 'Enter each course\'s credit hours and letter grade. See your semester and cumulative GPA, and the average you need for a target.',
            'facts' => [['4.0', 'plus/minus scale'], ['P, NP, W', 'left out'], ['Free', 'nothing is sent to us']]])

        <x-tool.bench>
            <x-slot:desk>
                <x-tool.mat label="Your GPA report" class="gr-stage">
                    <div class="tl-behind tl-paper gr-w" aria-hidden="true"><div class="gr"></div></div>
                    {{-- the report: drawn here empty (a blank worksheet), filled by the page script as the reader types --}}
                    <div class="tl-front tl-paper gr-w" data-gpa-sheet>
                        <div class="gr" data-gpa-paper>
                            <div class="gr-head">
                                <div><div class="gr-kick">GPA report</div><div class="gr-title">College GPA<small data-gpa-sub>Semester and cumulative, on the 4.0 scale</small></div></div>
                                <div class="gr-who"><div class="gr-wl">Name <span data-gpa-who></span></div><div class="gr-wl">Term <span></span></div></div>
                            </div>
                            <div class="gr-res">
                                <div class="gr-box is-main"><b>Semester</b><span class="gr-big is-empty" data-gpa-value="term"></span></div>
                                <div class="gr-box"><b>Cumulative</b><span class="gr-big is-empty" data-gpa-value="cumulative"></span></div>
                                <div class="gr-side"><ul class="gr-work" data-gpa-work></ul><p class="gr-goal" data-gpa-goal></p></div>
                            </div>
                            <table class="gr-tab">
                                <thead><tr><th class="n" scope="col">#</th><th class="c" scope="col">Course</th><th class="g" scope="col">Grade</th><th class="k" scope="col">Credits</th><th class="p" scope="col">Points</th><th class="w" scope="col">Quality</th></tr></thead>
                                <tbody data-gpa-tbody>
                                    @for ($i = 1; $i <= 5; $i++)<tr><td class="n">{{ $i }}</td><td class="c gap"></td><td class="g gap"></td><td class="k gap"></td><td class="p"></td><td class="w"></td></tr>@endfor
                                </tbody>
                                <tfoot><tr><td colspan="6" data-gpa-line>Pick a grade to see your GPA.</td></tr></tfoot>
                            </table>
                            <p class="gr-rules" data-gpa-rules>Plus/minus 4.0 scale, A+ counts 4.0. P, NP and W are not in the GPA. Your official GPA is the one on your transcript.</p>
                        </div>
                    </div>
                </x-tool.mat>
                <x-tool.print-bar>
                    <x-slot:mini><b data-gpa-mini-value>GPA –</b><span data-gpa-mini-sub>semester · cumulative</span></x-slot:mini>
                    <x-tool.print-button data-gpa-print><span>Print GPA report</span></x-tool.print-button>
                    <button type="button" class="tl-textbtn" data-gpa-copy>Copy result</button>
                    <button type="button" class="tl-textbtn" data-gpa-reset>Clear all</button>
                    <x-slot:note>One sheet: the report and the scale it used. To keep a PDF, choose “Save as PDF” as the printer.</x-slot:note>
                </x-tool.print-bar>
            </x-slot:desk>

            <noscript><p class="font-bold text-red">This calculator works in your browser; please turn on JavaScript. You can also work it out by hand with the table below.</p></noscript>
            <p class="tl-sr" aria-live="polite" data-gpa-say></p>

            <x-tool.section n="1" title="This semester's courses">
                <ol class="gr-rows" data-gpa-rows aria-label="Courses"></ol>
                <button type="button" class="gr-add" data-gpa-add><span aria-hidden="true">+</span> Add a course</button>
                <p class="tl-hint mt-3">Credit hours are on your schedule or in the course catalog (most courses are 3). Pass/no pass and withdrawn courses don't count in your GPA.</p>
                <p class="gr-msg" role="status" data-gpa-msg></p>
                <div class="mt-4">
                    <x-tool.segmented name="col-aplus" label="At my college an A+ counts as" :options="['4' => ['4.0', 'most colleges'], '4.33' => '4.33']" value="4" data-gpa-opt="aPlus" />
                </div>
            </x-tool.section>

            <x-tool.section n="2" title="Your earlier semesters">
                <p class="tl-hint -mt-2 mb-3">Optional. From your transcript or student portal: your cumulative GPA and the credits that count in it.</p>
                <div class="tl-row2 tl-keep">
                    <x-tool.field for="col-prev-gpa" label="Cumulative GPA">
                        <input id="col-prev-gpa" data-gpa-prev="gpa" type="text" inputmode="decimal" autocomplete="off" maxlength="5" class="tl-input">
                    </x-tool.field>
                    <x-tool.field for="col-prev-credits" label="GPA credits so far">
                        <input id="col-prev-credits" data-gpa-prev="credits" type="text" inputmode="decimal" autocomplete="off" maxlength="6" class="tl-input">
                    </x-tool.field>
                </div>
            </x-tool.section>

            <x-tool.section n="3" title="Target GPA">
                <p class="tl-hint -mt-2 mb-3">Optional. What average do you need from here on to reach a cumulative GPA?</p>
                <div class="tl-row2 tl-keep">
                    <x-tool.field for="col-target" label="Target GPA">
                        <input id="col-target" data-gpa-target="gpa" type="text" inputmode="decimal" autocomplete="off" maxlength="5" class="tl-input">
                    </x-tool.field>
                    <x-tool.field for="col-more" label="Credits still to take">
                        <input id="col-more" data-gpa-target="more" type="text" inputmode="decimal" autocomplete="off" maxlength="5" class="tl-input">
                    </x-tool.field>
                </div>
                <p class="gr-out" data-gpa-target-out>Fill in this semester or your earlier GPA, then a target.</p>
            </x-tool.section>

            <x-tool.section n="4" title="On the report">
                <div class="tl-row2">
                    <x-tool.field for="col-name" label="Your name" optional="(optional)">
                        <input id="col-name" data-gpa-meta="name" type="text" maxlength="60" autocomplete="off" class="tl-input">
                    </x-tool.field>
                    <x-tool.field for="col-term" label="Term" optional="(optional)">
                        <input id="col-term" data-gpa-meta="term" type="text" maxlength="30" autocomplete="off" placeholder="Which semester" class="tl-input">
                    </x-tool.field>
                </div>
                <p class="tl-hint -mt-2 mb-4">Left empty, the report has lines to write them on.</p>
                <x-tool.segmented name="col-paper" label="Paper" :options="['letter' => 'Letter', 'a4' => 'A4']" value="letter" data-gpa-meta="paper" />
                <div>
                    <x-tool.switch id="col-ink" label="Ink saver" hint="No coloured fills: black lines on white paper." data-gpa-meta="ink" />
                </div>
                <x-tool.privacy>Your grades are not sent to us: the sums are done in your browser, and what you type stays in this browser only.</x-tool.privacy>
                <x-tool.more-actions>
                    <button type="button" class="tl-textbtn" data-gpa-copy>Copy result</button>
                    <button type="button" class="tl-textbtn" data-gpa-reset>Clear all</button>
                </x-tool.more-actions>
            </x-tool.section>
        </x-tool.bench>

        {{-- one row of the form (cloned by the page script, which gives each field its id and label) --}}
        <template data-gpa-tpl>
            <li class="gr-row">
                <div class="gr-name"><b data-gpa-n aria-hidden="true">1</b><label class="tl-sr" data-gpa-l="name">Course</label>
                    <input type="text" data-gpa-f="name" autocomplete="off" maxlength="40"></div>
                <button type="button" data-gpa-del class="gr-del" aria-label="Remove this course">×</button>
                <div class="gr-fields is-col">
                    <div class="tl-f"><label class="tl-label" data-gpa-l="credits">Credits</label>
                        <div class="tl-step"><button type="button" data-gpa-step="-1" aria-label="One credit less">−</button><input type="text" inputmode="decimal" data-gpa-f="credits" autocomplete="off" maxlength="4" class="tl-input"><button type="button" data-gpa-step="1" aria-label="One credit more">+</button></div></div>
                    <div class="tl-f"><label class="tl-label" data-gpa-l="grade">Grade</label>
                        <select data-gpa-f="grade" class="tl-input"><option value="">Pick</option>
                            @foreach (['A+', 'A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'C-', 'D+', 'D', 'D-', 'F'] as $g)<option value="{{ $g }}">{{ $g }}</option>@endforeach
                            <option value="P">P (pass)</option><option value="NP">NP (no pass)</option><option value="W">W (withdrawn)</option></select></div>
                </div>
                <p class="gr-hint" data-gpa-hint></p>
            </li>
        </template>

        @include('printables.partials.guide', ['h1' => 'College GPA Calculator'])

        <h2 class="tl-h2" id="col-scale">How college GPA is worked out</h2>
        <div class="gr-twocol">
            <div class="min-w-0 overflow-x-auto">
                <table class="gr-ref">
                    <caption>College letter grades and grade points</caption>
                    <thead><tr><th scope="col">Grade</th><th scope="col">Points</th></tr></thead>
                    <tbody>
                        @foreach ($points as [$g, $p])
                            <tr><th scope="row">{{ $g }}</th><td>{{ $p }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="tl-prose min-w-0">
                <p>For each course, multiply the grade points by the credit hours: a B+ (3.3) in a 3-credit course is 9.9 quality points. Add up the quality points of all your courses and divide by the credit hours that carry a grade. That is your semester GPA.</p>
                <p><b>Example:</b> B+ in 3 credits (9.9), A- in 4 credits (14.8) and C in 3 credits (6.0) make 30.7 quality points over 10 credits, a GPA of 3.07.</p>
                <p>Your <b>cumulative GPA</b> is the same sum over every semester: your earlier GPA times its credits, plus this semester's quality points, divided by all the credits together. That is why one semester moves a long record only a little.</p>
                <p>This is the usual plus/minus scale at US colleges. Some colleges don't give D- or A+, some count A+ as 4.33, and repeated courses, transfer credit and pass/fail rules vary. Your college's catalog has its own rules.</p>
            </div>
        </div>
        <p class="tl-note-box">Colleges differ on A+, repeated courses and transfer credit. Your official GPA is the one on your transcript.</p>

        @include('printables.partials.faq')
    </article>
</x-layouts.app>
