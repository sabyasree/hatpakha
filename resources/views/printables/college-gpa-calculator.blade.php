{{-- D393: college GPA calculator: semester GPA, new cumulative GPA, and the average needed to reach a target. Worked out in the
     reader's browser (resources/js/tools/us-gpa.js, tested in tests/js/us-gpa.check.mjs; page script resources/js/tools/us-gpa-page.js).
     Points: the usual US plus/minus 4.0 scale (A 4.0, A- 3.7 … D- 0.7, F 0); P/NP and W do not count in the GPA.
     Colleges differ (A+ = 4.33 at some), so the page says to check the college's catalog. --}}
@php
    $points = [['A+', '4.0 (4.33 at some colleges)'], ['A', '4.0'], ['A-', '3.7'], ['B+', '3.3'], ['B', '3.0'], ['B-', '2.7'], ['C+', '2.3'], ['C', '2.0'],
        ['C-', '1.7'], ['D+', '1.3'], ['D', '1.0'], ['D-', '0.7'], ['F', '0.0'], ['P / NP', 'Not counted'], ['W', 'Not counted']];
    $field = 'mt-1 min-h-12 w-full rounded-xl border-2 border-rule bg-paper px-3 text-base focus:border-sky-deep focus:bg-white aria-[invalid=true]:border-red';
    $small = 'text-sm font-extrabold text-ink2';
    $btn = 'flex min-h-11 items-center justify-center rounded-full border-2 border-navy px-4 font-extrabold hover:bg-paper';
    $th = 'border-2 border-rule bg-peach-light px-3 py-2 text-left font-extrabold';
    $td = 'border-2 border-rule px-3 py-2';
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" data-tool="us-gpa" data-gpa-kind="college" lang="en">
        <x-side-ad :wide="true" />
        @include('printables.partials.head', ['lead' => 'Enter each course\'s credit hours and letter grade to get your semester GPA. Add your cumulative GPA so far to see your new one, and find the average you need to reach a target GPA. Free, no sign-up.'])

        <div class="mt-5 grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="min-w-0 rounded-3xl border-2 border-navy bg-white p-3 shadow-[4px_4px_0_#13212C] sm:p-5">
                <noscript><p class="font-bold text-red">This calculator works in your browser; please turn on JavaScript. You can also work it out by hand with the table below.</p></noscript>
                <h2 class="font-display text-xl font-extrabold">This semester's courses</h2>
                <p class="text-sm text-ink2">Credit hours are on your schedule or in the course catalog (most courses are 3). Pass/no pass and withdrawn courses don't count in your GPA.</p>
                <div aria-hidden="true" class="mt-3 hidden grid-cols-[minmax(0,1fr)_6rem_9rem_3rem] gap-2 {{ $small }} sm:grid"><span>Course (optional)</span><span>Credits</span><span>Grade</span></div>
                <ol class="mt-3 grid gap-2 sm:mt-1" data-gpa-rows></ol>
                <button type="button" class="{{ $btn }} mt-3" data-gpa-add>+ Add a course</button>

                <div class="mt-4 max-w-xs"><label for="col-aplus" class="{{ $small }}">At my college an A+ counts as</label>
                    <select id="col-aplus" data-gpa-opt="aPlus" class="{{ $field }}"><option value="4">4.0 (most colleges)</option><option value="4.33">4.33</option></select></div>

                <fieldset class="mt-4 rounded-2xl border-2 border-rule p-3">
                    <legend class="px-1 font-display text-lg font-extrabold">Add your earlier semesters <span class="font-sans text-sm font-normal text-ink2">(optional)</span></legend>
                    <p class="text-sm text-ink2">From your transcript or student portal: your cumulative GPA and the credits that count in it.</p>
                    <div class="mt-2 grid grid-cols-2 gap-3">
                        <div><label for="col-prev-gpa" class="{{ $small }}">Cumulative GPA</label>
                            <input id="col-prev-gpa" data-gpa-prev="gpa" type="text" inputmode="decimal" autocomplete="off" maxlength="5" placeholder="e.g. 3.25" class="{{ $field }}"></div>
                        <div><label for="col-prev-credits" class="{{ $small }}">GPA credits so far</label>
                            <input id="col-prev-credits" data-gpa-prev="credits" type="text" inputmode="decimal" autocomplete="off" maxlength="6" placeholder="e.g. 45" class="{{ $field }}"></div>
                    </div>
                </fieldset>

                <fieldset class="mt-4 rounded-2xl border-2 border-sky bg-sky-tint p-3">
                    <legend class="px-1 font-display text-lg font-extrabold">Target GPA <span class="font-sans text-sm font-normal text-ink2">(optional)</span></legend>
                    <p class="text-sm text-sky-night">What average do you need from here on to reach a cumulative GPA?</p>
                    <div class="mt-2 grid grid-cols-2 gap-3">
                        <div><label for="col-target" class="{{ $small }} text-sky-night">Target GPA</label>
                            <input id="col-target" data-gpa-target="gpa" type="text" inputmode="decimal" autocomplete="off" maxlength="5" placeholder="e.g. 3.5" class="{{ $field }} bg-white"></div>
                        <div><label for="col-more" class="{{ $small }} text-sky-night">Credits still to take</label>
                            <input id="col-more" data-gpa-target="more" type="text" inputmode="decimal" autocomplete="off" maxlength="5" placeholder="e.g. 30" class="{{ $field }} bg-white"></div>
                    </div>
                    <p class="mt-3 min-h-6 font-bold text-sky-night" data-gpa-target-out>Fill in this semester or your earlier GPA, then a target.</p>
                </fieldset>

                <a href="#gpa-result" data-gpa-mini class="sticky bottom-[calc(4.25rem+env(safe-area-inset-bottom))] z-30 md:bottom-2 mt-4 flex min-h-12 items-center justify-between gap-3 rounded-full bg-navy px-5 font-extrabold text-white lg:hidden">
                    <span>GPA <span data-gpa-mini-value class="text-xl">–</span></span><span>Details ↓</span></a>
            </div>

            <aside id="gpa-result" tabindex="-1" class="scroll-mt-24 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] lg:sticky lg:top-24" aria-labelledby="gpa-result-h">
                <h2 id="gpa-result-h" class="font-display text-xl font-extrabold">Your GPA</h2>
                <div class="mt-2 grid grid-cols-2 gap-3">
                    <div><p class="{{ $small }}">Semester</p><p class="font-display text-5xl font-extrabold leading-none text-red" data-gpa-value="term">–</p></div>
                    <div><p class="{{ $small }}">Cumulative</p><p class="font-display text-5xl font-extrabold leading-none text-navy" data-gpa-value="cumulative">–</p></div>
                </div>
                <p class="mt-3 text-lg font-extrabold" data-gpa-line>Pick a grade to see your GPA.</p>
                <ul class="mt-3 space-y-1 border-t-2 border-rule pt-3 text-base" data-gpa-work></ul>
                <div class="mt-4 grid gap-2">
                    <button type="button" class="flex min-h-11 items-center justify-center rounded-full bg-red px-5 font-extrabold text-white" data-gpa-copy>Copy result</button>
                    <button type="button" class="{{ $btn }}" data-gpa-reset>Clear all</button>
                </div>
                <p class="mt-2 min-h-6 text-sm font-bold text-ink2" role="status" data-gpa-msg></p>
                <p class="mt-2 text-sm text-ink2">Colleges differ on A+, repeated courses and transfer credit. Your official GPA is the one on your transcript.</p>
            </aside>
        </div>
        <p class="mt-2 text-sm text-ink2">Your grades are not sent to us: the sums are done in your browser, and what you type stays in this browser only.</p>

        <template data-gpa-tpl>
            <li class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)_auto] items-end gap-2 rounded-2xl border-2 border-rule p-2 sm:grid-cols-[minmax(0,1fr)_6rem_9rem_auto] sm:border-0 sm:p-0">
                <div class="col-span-2 sm:col-span-1"><label class="{{ $small }} sm:sr-only" data-gpa-l="name">Course</label>
                    <input type="text" data-gpa-f="name" autocomplete="off" maxlength="40" class="{{ $field }}"></div>
                <button type="button" data-gpa-del class="col-start-3 row-start-1 flex size-12 items-center justify-center self-end rounded-full border-2 border-navy text-xl font-extrabold hover:bg-paper sm:col-start-4" aria-label="Remove this course">×</button>
                <div><label class="{{ $small }} sm:sr-only" data-gpa-l="credits">Credits</label>
                    <input type="text" inputmode="decimal" data-gpa-f="credits" autocomplete="off" maxlength="4" class="{{ $field }}"></div>
                <div class="col-span-2 sm:col-span-1"><label class="{{ $small }} sm:sr-only" data-gpa-l="grade">Grade</label>
                    <select data-gpa-f="grade" class="{{ $field }}"><option value="">Pick</option>
                        @foreach (['A+', 'A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'C-', 'D+', 'D', 'D-', 'F'] as $g)<option value="{{ $g }}">{{ $g }}</option>@endforeach
                        <option value="P">P (pass)</option><option value="NP">NP (no pass)</option><option value="W">W (withdrawn)</option></select></div>
            </li>
        </template>

        @include('printables.partials.guide')

        <section class="mt-10" aria-labelledby="col-scale">
            <h2 id="col-scale" class="font-display text-3xl font-extrabold">How college GPA is worked out</h2>
            <div class="mt-4 grid gap-6 lg:grid-cols-[minmax(0,22rem)_minmax(0,1fr)]">
                <div class="min-w-0 overflow-x-auto">
                    <table class="w-full border-collapse bg-white text-base">
                        <caption class="sr-only">College letter grades and grade points</caption>
                        <thead><tr><th scope="col" class="{{ $th }}">Grade</th><th scope="col" class="{{ $th }}">Points</th></tr></thead>
                        <tbody>
                            @foreach ($points as [$g, $p])
                                <tr><th scope="row" class="{{ $td }} text-left font-extrabold">{{ $g }}</th><td class="{{ $td }}">{{ $p }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="min-w-0 font-serif text-lg leading-relaxed">
                    <p>For each course, multiply the grade points by the credit hours: a B+ (3.3) in a 3-credit course is 9.9 quality points. Add up the quality points of all your courses and divide by the credit hours that carry a grade. That is your semester GPA.</p>
                    <p class="mt-3"><b>Example:</b> B+ in 3 credits (9.9), A- in 4 credits (14.8) and C in 3 credits (6.0) make 30.7 quality points over 10 credits, a GPA of 3.07.</p>
                    <p class="mt-3">Your <b>cumulative GPA</b> is the same sum over every semester: your earlier GPA times its credits, plus this semester's quality points, divided by all the credits together. That is why one semester moves a long record only a little.</p>
                    <p class="mt-3">This is the usual plus/minus scale at US colleges. Some colleges don't give D- or A+, some count A+ as 4.33, and repeated courses, transfer credit and pass/fail rules vary. Your college's catalog has its own rules.</p>
                </div>
            </div>
        </section>

        @include('printables.partials.faq')
    </article>
</x-layouts.app>
