{{-- D393/D433 High school GPA calculator, weighted and unweighted, in the tool pages' look ("quiet bench, loud paper"): the
     result is a GPA report on the mat, printable as a neat one-page report. Worked out in the reader's browser
     (resources/js/tools/us-gpa.js, tested in tests/js/us-gpa.check.mjs; the page script is resources/js/tools/us-gpa-page.js,
     the report's look resources/css/tools/us-gpa.css). The scale below is the same one the script uses (us-gpa.js SCALE):
     the common College Board-style plus/minus 4.0 conversion. Weighting (honors +0.5, AP / IB / dual enrollment +1.0) is the
     most common US practice, not a rule; every school sets its own, so the reader can change the amounts. Nothing is
     pre-filled: an empty report prints as a blank GPA worksheet with lines to write on. --}}
@php
    $scale = [['A+', '97–100', '4.0'], ['A', '93–96', '4.0'], ['A-', '90–92', '3.7'], ['B+', '87–89', '3.3'], ['B', '83–86', '3.0'], ['B-', '80–82', '2.7'],
        ['C+', '77–79', '2.3'], ['C', '73–76', '2.0'], ['C-', '70–72', '1.7'], ['D+', '67–69', '1.3'], ['D', '65–66', '1.0'], ['F', 'Below 65', '0.0']];
    $bonus = ['0' => '0', '0.5' => '+0.5', '1' => '+1.0'];
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="tl-page" data-tool="us-gpa" data-gpa-kind="hs" lang="en">
        <x-side-ad :wide="true" />
        @include('printables.partials.head', ['h1' => 'High School GPA Calculator', 'h1More' => 'Weighted and Unweighted',
            'lead' => 'Type each class\'s grade as a letter or a percent and pick its type. Your GPA shows as you type, on a report you can print.',
            'facts' => [['4.0 and 5.0', 'scales'], ['Honors, AP, IB', 'weighted'], ['Free', 'nothing is sent to us']]])

        <x-tool.bench>
            <x-slot:desk>
                <x-tool.mat label="Your GPA report" class="gr-stage">
                    <div class="tl-behind tl-paper gr-w" aria-hidden="true"><div class="gr"></div></div>
                    {{-- the report: drawn here empty (a blank worksheet), filled by the page script as the reader types --}}
                    <div class="tl-front tl-paper gr-w" data-gpa-sheet>
                        <div class="gr" data-gpa-paper>
                            <div class="gr-head">
                                <div><div class="gr-kick">GPA report</div><div class="gr-title">High School GPA<small data-gpa-sub>Unweighted and weighted, on the 4.0 scale</small></div></div>
                                <div class="gr-who"><div class="gr-wl">Name <span data-gpa-who></span></div><div class="gr-wl">Date <span></span></div></div>
                            </div>
                            <div class="gr-res">
                                <div class="gr-box is-main"><b>Unweighted</b><span class="gr-big is-empty" data-gpa-value="unweighted"></span></div>
                                <div class="gr-box"><b>Weighted</b><span class="gr-big is-empty" data-gpa-value="weighted"></span></div>
                                <div class="gr-side"><ul class="gr-work" data-gpa-work></ul></div>
                            </div>
                            <table class="gr-tab">
                                <thead><tr><th class="n" scope="col">#</th><th class="c" scope="col">Class</th><th class="t" scope="col">Type</th><th class="g" scope="col">Grade</th><th class="k" scope="col">Credits</th><th class="p" scope="col">Points</th><th class="w" scope="col">Weighted</th></tr></thead>
                                <tbody data-gpa-tbody>
                                    @for ($i = 1; $i <= 6; $i++)<tr><td class="n">{{ $i }}</td><td class="c gap"></td><td class="t gap"></td><td class="g gap"></td><td class="k gap"></td><td class="p"></td><td class="w"></td></tr>@endfor
                                </tbody>
                                <tfoot><tr><td colspan="7" data-gpa-line>Type a grade to see your GPA.</td></tr></tfoot>
                            </table>
                            <p class="gr-rules" data-gpa-rules>Weighting: Honors +0.5 · AP and IB +1.0 · Dual enrollment +1.0 · A+ counts 4.0. Your official GPA is the one on your transcript.</p>
                        </div>
                    </div>
                </x-tool.mat>
                <x-tool.print-bar>
                    <x-slot:mini><b data-gpa-mini-value>GPA –</b><span data-gpa-mini-sub>unweighted · weighted</span></x-slot:mini>
                    <x-tool.print-button data-gpa-print><span>Print GPA report</span></x-tool.print-button>
                    <button type="button" class="tl-textbtn" data-gpa-copy>Copy result</button>
                    <button type="button" class="tl-textbtn" data-gpa-reset>Clear all</button>
                    <x-slot:note>One sheet: the report and the scale it used. To keep a PDF, choose “Save as PDF” as the printer.</x-slot:note>
                </x-tool.print-bar>
            </x-slot:desk>

            <noscript><p class="font-bold text-red">This calculator works in your browser; please turn on JavaScript. You can also work it out by hand with the table below.</p></noscript>
            <p class="tl-sr" aria-live="polite" data-gpa-say></p>

            <x-tool.section n="1" title="Your classes">
                <ol class="gr-rows" data-gpa-rows aria-label="Classes"></ol>
                <button type="button" class="gr-add" data-gpa-add><span aria-hidden="true">+</span> Add a class</button>
                <p class="tl-hint mt-3">Grade: a letter (A, B+, C-) or a percent (92). Credits: 1 for a full-year class, 0.5 for a semester class.</p>
                <p class="gr-msg" role="status" data-gpa-msg></p>
            </x-tool.section>

            <x-tool.section n="2" title="Your school's rules">
                <p class="tl-hint -mt-2 mb-3">Set as most US high schools do. If yours adds other amounts, change them here.</p>
                <x-tool.segmented name="hs-b-honors" label="Honors bonus" :options="$bonus" value="0.5" data-gpa-bonus="honors" />
                <x-tool.segmented name="hs-b-ap" label="AP and IB bonus" :options="$bonus" value="1" data-gpa-bonus="ap" />
                <x-tool.segmented name="hs-b-dual" label="Dual enrollment bonus" :options="$bonus" value="1" data-gpa-bonus="dual" />
                <x-tool.segmented name="hs-aplus" label="An A+ counts as" :options="['4' => ['4.0', 'most schools'], '4.3' => '4.3']" value="4" data-gpa-opt="aPlus" />
                <div>
                    <x-tool.switch id="hs-pm" label="My school uses + and − grades" hint="Off: A- and A+ count as A, B+ as B, and so on." data-gpa-opt="plusMinus" :checked="true" />
                </div>
                <p class="tl-hint mt-2">Most schools add no bonus to an F, so an F counts 0 in both GPAs.</p>
            </x-tool.section>

            <x-tool.section n="3" title="Your GPA so far">
                <p class="tl-hint -mt-2 mb-3">Optional. From your report card or transcript, to get your new cumulative GPA.</p>
                <div class="tl-row2 tl-keep">
                    <x-tool.field for="hs-prev-gpa" label="Cumulative GPA">
                        <input id="hs-prev-gpa" data-gpa-prev="gpa" type="text" inputmode="decimal" autocomplete="off" maxlength="5" class="tl-input">
                    </x-tool.field>
                    <x-tool.field for="hs-prev-credits" label="Credits so far">
                        <input id="hs-prev-credits" data-gpa-prev="credits" type="text" inputmode="decimal" autocomplete="off" maxlength="6" class="tl-input">
                    </x-tool.field>
                </div>
                <x-tool.segmented name="hs-prev-kind" label="That GPA is" :options="['unweighted' => 'Unweighted', 'weighted' => 'Weighted']" value="unweighted" data-gpa-prev="kind" />
            </x-tool.section>

            <x-tool.section n="4" title="On the report">
                <x-tool.field for="hs-name" label="Student's name" optional="(optional)" hint="Printed at the top. Left empty, the report has a line to write it on.">
                    <input id="hs-name" data-gpa-meta="name" type="text" maxlength="60" autocomplete="off" aria-describedby="hs-name-hint" class="tl-input">
                </x-tool.field>
                <x-tool.segmented name="hs-paper" label="Paper" :options="['letter' => 'Letter', 'a4' => 'A4']" value="letter" data-gpa-meta="paper" />
                <div>
                    <x-tool.switch id="hs-ink" label="Ink saver" hint="No coloured fills: black lines on white paper." data-gpa-meta="ink" />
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
                <div class="gr-name"><b data-gpa-n aria-hidden="true">1</b><label class="tl-sr" data-gpa-l="name">Class</label>
                    <input type="text" data-gpa-f="name" autocomplete="off" maxlength="40"></div>
                <button type="button" data-gpa-del class="gr-del" aria-label="Remove this class">×</button>
                <div class="gr-fields is-hs">
                    <div class="tl-f"><label class="tl-label" data-gpa-l="grade">Grade</label>
                        <input type="text" data-gpa-f="grade" autocomplete="off" autocapitalize="characters" maxlength="5" class="tl-input"></div>
                    <div class="tl-f"><label class="tl-label" data-gpa-l="type">Type</label>
                        <select data-gpa-f="type" class="tl-input"><option value="regular">Regular</option><option value="honors">Honors</option><option value="ap">AP</option><option value="ib">IB</option><option value="dual">Dual enrollment</option></select></div>
                    <div class="tl-f"><label class="tl-label" data-gpa-l="credits">Credits</label>
                        <div class="tl-step"><button type="button" data-gpa-step="-0.5" aria-label="Half a credit less">−</button><input type="text" inputmode="decimal" data-gpa-f="credits" autocomplete="off" maxlength="4" class="tl-input"><button type="button" data-gpa-step="0.5" aria-label="Half a credit more">+</button></div></div>
                </div>
                <p class="gr-hint" data-gpa-hint></p>
            </li>
        </template>

        @include('printables.partials.guide', ['h1' => 'High School GPA Calculator'])

        <h2 class="tl-h2" id="hs-scale">Letter grades, percents and GPA points</h2>
        <div class="gr-twocol">
            <div class="min-w-0 overflow-x-auto">
                <table class="gr-ref">
                    <caption>Letter grade, percent and points on the 4.0 scale</caption>
                    <thead><tr><th scope="col">Letter</th><th scope="col">Percent</th><th scope="col">4.0 scale</th></tr></thead>
                    <tbody>
                        @foreach ($scale as [$l, $p, $g])
                            <tr><th scope="row">{{ $l }}</th><td>{{ $p }}</td><td>{{ $g }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="tl-hint mt-2">A common scale, used by many US high schools. Some schools set the cutoffs differently (for example A = 90–100, B = 80–89), and some count an A+ as 4.3.</p>
            </div>
            <div class="tl-prose min-w-0">
                <h3 class="tl-h3 mt-0">Unweighted GPA</h3>
                <p>Every class counts the same: an A is 4.0 whether the class is regular or AP. Add up each class's points times its credits, then divide by the total credits. The highest unweighted GPA is 4.0.</p>
                <h3 class="tl-h3">Weighted GPA</h3>
                <p>Harder classes earn extra points. The most common practice adds 0.5 for an honors class and 1.0 for an AP, IB or dual enrollment class, so an A in AP counts 5.0 and a B in honors 3.5. Schools differ: some add 1.0 for honors too, some weight only AP, and some don't weight at all.</p>
                <h3 class="tl-h3">The 5.0 scale</h3>
                <p>When people say "a 5.0 scale," they usually mean a weighted GPA where an A in an AP or IB class is worth 5.0. Only straight A's in weighted classes reach 5.0. Colleges see your transcript, and many recalculate your GPA their own way, so take the classes that suit you rather than chasing the number.</p>
            </div>
        </div>
        <p class="tl-note-box">Every school sets its own rules. Your official GPA is the one on your transcript.</p>

        @include('printables.partials.faq')
    </article>
</x-layouts.app>
