{{-- D393: high school GPA calculator, weighted and unweighted. Worked out in the reader's browser
     (resources/js/tools/us-gpa.js, tested in tests/js/us-gpa.check.mjs; the page script is resources/js/tools/us-gpa-page.js).
     The scale below is the same one the script uses (us-gpa.js SCALE): the common College Board-style plus/minus 4.0
     conversion. Weighting (honors +0.5, AP / IB / dual enrollment +1.0) is the most common US practice, not a rule; every
     school sets its own, so the reader can change the amounts. --}}
@php
    $scale = [['A+', '97–100', '4.0'], ['A', '93–96', '4.0'], ['A-', '90–92', '3.7'], ['B+', '87–89', '3.3'], ['B', '83–86', '3.0'], ['B-', '80–82', '2.7'],
        ['C+', '77–79', '2.3'], ['C', '73–76', '2.0'], ['C-', '70–72', '1.7'], ['D+', '67–69', '1.3'], ['D', '65–66', '1.0'], ['F', 'Below 65', '0.0']];
    $field = 'mt-1 min-h-12 w-full rounded-xl border-2 border-rule bg-paper px-3 text-base focus:border-sky-deep focus:bg-white aria-[invalid=true]:border-red';
    $small = 'text-sm font-extrabold text-ink2';
    $btn = 'flex min-h-11 items-center justify-center rounded-full border-2 border-navy px-4 font-extrabold hover:bg-paper';
    $th = 'border-2 border-rule bg-peach-light px-3 py-2 text-left font-extrabold';
    $td = 'border-2 border-rule px-3 py-2';
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" data-tool="us-gpa" data-gpa-kind="hs" lang="en">
        <x-side-ad :wide="true" />
        @include('printables.partials.head', ['lead' => 'Type each class\'s grade as a letter or a percent and pick the class type. Your unweighted and weighted GPA show as you type, and you can add your earlier GPA to get your new cumulative GPA. Free, no sign-up.'])

        <div class="mt-5 grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="min-w-0 rounded-3xl border-2 border-navy bg-white p-3 shadow-[4px_4px_0_#13212C] sm:p-5">
                <noscript><p class="font-bold text-red">This calculator works in your browser; please turn on JavaScript. You can also work it out by hand with the table below.</p></noscript>
                <h2 class="font-display text-xl font-extrabold">Your classes</h2>
                <p class="text-sm text-ink2">Grade: a letter (A, B+, C-) or a percent (92). Credits: 1 for a full-year class, 0.5 for a semester class.</p>
                <div aria-hidden="true" class="mt-3 hidden grid-cols-[minmax(0,1fr)_6rem_9.5rem_5rem_3rem] gap-2 {{ $small }} sm:grid"><span>Class (optional)</span><span>Grade</span><span>Type</span><span>Credits</span></div>
                <ol class="mt-3 grid gap-2 sm:mt-1" data-gpa-rows></ol>
                <button type="button" class="{{ $btn }} mt-3" data-gpa-add>+ Add a class</button>

                <details class="mt-5 rounded-2xl border-2 border-rule p-3" data-gpa-rules>
                    <summary class="flex min-h-11 cursor-pointer items-center font-display text-lg font-extrabold">Your school's rules <span class="ml-2 font-sans text-sm font-normal text-ink2">(optional)</span></summary>
                    <p class="mt-1 text-sm text-ink2">Set as most US high schools do. If your school uses other amounts, change them here.</p>
                    <div class="mt-2 grid grid-cols-3 items-end gap-3">
                        <div><label for="hs-b-honors" class="{{ $small }}">Honors bonus</label>
                            <input id="hs-b-honors" data-gpa-bonus="honors" type="text" inputmode="decimal" autocomplete="off" maxlength="4" class="{{ $field }}"></div>
                        <div><label for="hs-b-ap" class="{{ $small }}">AP / IB bonus</label>
                            <input id="hs-b-ap" data-gpa-bonus="ap" type="text" inputmode="decimal" autocomplete="off" maxlength="4" class="{{ $field }}"></div>
                        <div><label for="hs-b-dual" class="{{ $small }}">Dual enr. bonus</label>
                            <input id="hs-b-dual" data-gpa-bonus="dual" type="text" inputmode="decimal" autocomplete="off" maxlength="4" class="{{ $field }}"></div>
                    </div>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <div><label for="hs-aplus" class="{{ $small }}">An A+ counts as</label>
                            <select id="hs-aplus" data-gpa-opt="aPlus" class="{{ $field }}"><option value="4">4.0 (most schools)</option><option value="4.3">4.3</option></select></div>
                        <label class="flex min-h-11 items-center gap-3 self-end font-bold"><input type="checkbox" data-gpa-opt="plusMinus" class="size-5" checked> My school uses + and − grades</label>
                    </div>
                    <p class="mt-2 text-sm text-ink2">Most schools add no bonus to an F, so an F counts 0 in both GPAs.</p>
                </details>

                <fieldset class="mt-4 rounded-2xl border-2 border-rule p-3">
                    <legend class="px-1 font-display text-lg font-extrabold">Add your earlier GPA <span class="font-sans text-sm font-normal text-ink2">(optional)</span></legend>
                    <p class="text-sm text-ink2">From your report card or transcript, to get your new cumulative GPA.</p>
                    <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        <div><label for="hs-prev-gpa" class="{{ $small }}">Cumulative GPA</label>
                            <input id="hs-prev-gpa" data-gpa-prev="gpa" type="text" inputmode="decimal" autocomplete="off" maxlength="5" placeholder="e.g. 3.45" class="{{ $field }}"></div>
                        <div><label for="hs-prev-credits" class="{{ $small }}">Credits so far</label>
                            <input id="hs-prev-credits" data-gpa-prev="credits" type="text" inputmode="decimal" autocomplete="off" maxlength="6" placeholder="e.g. 14" class="{{ $field }}"></div>
                        <div class="col-span-2 sm:col-span-1"><label for="hs-prev-kind" class="{{ $small }}">That GPA is</label>
                            <select id="hs-prev-kind" data-gpa-prev="kind" class="{{ $field }}"><option value="unweighted">Unweighted</option><option value="weighted">Weighted</option></select></div>
                    </div>
                </fieldset>

                <a href="#gpa-result" data-gpa-mini class="sticky bottom-[calc(4.25rem+env(safe-area-inset-bottom))] z-30 md:bottom-2 mt-4 flex min-h-12 items-center justify-between gap-3 rounded-full bg-navy px-5 font-extrabold text-white lg:hidden">
                    <span>GPA <span data-gpa-mini-value class="text-xl">–</span></span><span>Details ↓</span></a>
            </div>

            <aside id="gpa-result" tabindex="-1" class="scroll-mt-24 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] lg:sticky lg:top-24" aria-labelledby="gpa-result-h">
                <h2 id="gpa-result-h" class="font-display text-xl font-extrabold">Your GPA</h2>
                <div class="mt-2 grid grid-cols-2 gap-3">
                    <div><p class="{{ $small }}">Unweighted</p><p class="font-display text-5xl font-extrabold leading-none text-red" data-gpa-value="unweighted">–</p><p class="text-sm text-ink2">out of 4.0</p></div>
                    <div><p class="{{ $small }}">Weighted</p><p class="font-display text-5xl font-extrabold leading-none text-navy" data-gpa-value="weighted">–</p><p class="text-sm text-ink2" data-gpa-max>out of 5.0</p></div>
                </div>
                <p class="mt-3 text-lg font-extrabold" data-gpa-line>Type a grade to see your GPA.</p>
                <ul class="mt-3 space-y-1 border-t-2 border-rule pt-3 text-base" data-gpa-work></ul>
                <div class="mt-4 grid gap-2">
                    <button type="button" class="flex min-h-11 items-center justify-center rounded-full bg-red px-5 font-extrabold text-white" data-gpa-copy>Copy result</button>
                    <button type="button" class="{{ $btn }}" data-gpa-reset>Clear all</button>
                </div>
                <p class="mt-2 min-h-6 text-sm font-bold text-ink2" role="status" data-gpa-msg></p>
                <p class="mt-2 text-sm text-ink2">Every school sets its own rules. Your official GPA is the one on your transcript.</p>
            </aside>
        </div>
        <p class="mt-2 text-sm text-ink2">Your grades are not sent to us: the sums are done in your browser, and what you type stays in this browser only.</p>

        <template data-gpa-tpl>
            <li class="grid grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] items-end gap-2 rounded-2xl border-2 border-rule p-2 sm:grid-cols-[minmax(0,1fr)_6rem_9.5rem_5rem_auto] sm:border-0 sm:p-0">
                <div class="col-span-2 sm:col-span-1"><label class="{{ $small }} sm:sr-only" data-gpa-l="name">Class</label>
                    <input type="text" data-gpa-f="name" autocomplete="off" maxlength="40" class="{{ $field }}"></div>
                <button type="button" data-gpa-del class="col-start-3 row-start-1 flex size-12 items-center justify-center self-end rounded-full border-2 border-navy text-xl font-extrabold hover:bg-paper sm:col-start-5" aria-label="Remove this class">×</button>
                <div><label class="{{ $small }} sm:sr-only" data-gpa-l="grade">Grade</label>
                    <input type="text" data-gpa-f="grade" autocomplete="off" autocapitalize="characters" maxlength="5" placeholder="A or 92" class="{{ $field }}"></div>
                <div><label class="{{ $small }} sm:sr-only" data-gpa-l="type">Type</label>
                    <select data-gpa-f="type" class="{{ $field }}"><option value="regular">Regular</option><option value="honors">Honors</option><option value="ap">AP</option><option value="ib">IB</option><option value="dual">Dual enrollment</option></select></div>
                <div class="w-20 sm:w-auto"><label class="{{ $small }} sm:sr-only" data-gpa-l="credits">Credits</label>
                    <input type="text" inputmode="decimal" data-gpa-f="credits" autocomplete="off" maxlength="4" class="{{ $field }}"></div>
                <p class="col-span-3 text-sm text-ink2 empty:hidden sm:col-span-5" data-gpa-hint></p>
            </li>
        </template>

        @include('printables.partials.guide')

        <section class="mt-10" aria-labelledby="hs-scale">
            <h2 id="hs-scale" class="font-display text-3xl font-extrabold">Letter grades, percents and GPA points</h2>
            <div class="mt-4 grid gap-6 lg:grid-cols-[minmax(0,22rem)_minmax(0,1fr)]">
                <div class="min-w-0 overflow-x-auto">
                    <table class="w-full border-collapse bg-white text-base">
                        <caption class="sr-only">Letter grade, percent and points on the 4.0 scale</caption>
                        <thead><tr><th scope="col" class="{{ $th }}">Letter</th><th scope="col" class="{{ $th }}">Percent</th><th scope="col" class="{{ $th }}">4.0 scale</th></tr></thead>
                        <tbody>
                            @foreach ($scale as [$l, $p, $g])
                                <tr><th scope="row" class="{{ $td }} text-left font-extrabold">{{ $l }}</th><td class="{{ $td }}">{{ $p }}</td><td class="{{ $td }}">{{ $g }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                    <p class="mt-2 text-sm text-ink2">A common scale, used by many US high schools. Some schools set the cutoffs differently (for example A = 90–100, B = 80–89), and some count an A+ as 4.3.</p>
                </div>
                <div class="min-w-0 font-serif text-lg leading-relaxed">
                    <h3 class="font-display text-xl font-extrabold">Unweighted GPA</h3>
                    <p class="mt-1">Every class counts the same: an A is 4.0 whether the class is regular or AP. Add up each class's points times its credits, then divide by the total credits. The highest unweighted GPA is 4.0.</p>
                    <h3 class="mt-4 font-display text-xl font-extrabold">Weighted GPA</h3>
                    <p class="mt-1">Harder classes earn extra points. The most common practice adds 0.5 for an honors class and 1.0 for an AP, IB or dual enrollment class, so an A in AP counts 5.0 and a B in honors 3.5. Schools differ: some add 1.0 for honors too, some weight only AP, and some don't weight at all.</p>
                    <h3 class="mt-4 font-display text-xl font-extrabold">The 5.0 scale</h3>
                    <p class="mt-1">When people say "a 5.0 scale," they usually mean a weighted GPA where an A in an AP or IB class is worth 5.0. Only straight A's in weighted classes reach 5.0. Colleges see your transcript, and many recalculate your GPA their own way, so take the classes that suit you rather than chasing the number.</p>
                </div>
            </div>
        </section>

        @include('printables.partials.faq')
    </article>
</x-layouts.app>
