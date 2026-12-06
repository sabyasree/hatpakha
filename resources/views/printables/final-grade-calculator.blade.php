{{-- D393: final grade calculator: the score needed on the final, from the current grade and the final's weight.
     needed = (desired − current × (1 − w)) / w, with w the final's weight as a fraction; the reverse is
     grade = current × (1 − w) + final × w. Worked out in the reader's browser (resources/js/tools/us-gpa.js, tested in
     tests/js/us-gpa.check.mjs; page script resources/js/tools/us-gpa-page.js). The A/B/C/D rows use the plain
     90/80/70/60 cutoffs; schools differ, and the page says so. --}}
@php
    $field = 'mt-1 min-h-12 w-full rounded-xl border-2 border-rule bg-paper px-3 text-lg focus:border-sky-deep focus:bg-white aria-[invalid=true]:border-red';
    $small = 'text-sm font-extrabold text-ink2';
    $btn = 'flex min-h-11 items-center justify-center rounded-full border-2 border-navy px-4 font-extrabold hover:bg-paper';
    $th = 'border-2 border-rule bg-peach-light px-3 py-2 text-left font-extrabold';
    $td = 'border-2 border-rule px-3 py-2';
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" data-tool="us-gpa" data-gpa-kind="final" lang="en">
        <x-side-ad :wide="true" />
        @include('printables.partials.head', ['lead' => 'Enter your grade in the class now, how much the final exam counts, and the grade you want. See the score you need on the final, what you need for an A, B, C or D, and what your grade will be with any score. Free, no sign-up.'])

        <div class="mt-5 grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <div class="min-w-0 rounded-3xl border-2 border-navy bg-white p-3 shadow-[4px_4px_0_#13212C] sm:p-5">
                <noscript><p class="font-bold text-red">This calculator works in your browser; please turn on JavaScript. The formula below works by hand too.</p></noscript>
                <h2 class="font-display text-xl font-extrabold">Your class</h2>
                <div class="mt-3 grid gap-3 sm:grid-cols-3">
                    <div><label for="fg-current" class="{{ $small }}">Current grade (%)</label>
                        <input id="fg-current" data-gpa-in="current" type="text" inputmode="decimal" autocomplete="off" maxlength="6" placeholder="e.g. 85" class="{{ $field }}"></div>
                    <div><label for="fg-weight" class="{{ $small }}">Final exam is worth (%)</label>
                        <input id="fg-weight" data-gpa-in="weight" type="text" inputmode="decimal" autocomplete="off" maxlength="5" placeholder="e.g. 20" class="{{ $field }}"></div>
                    <div><label for="fg-desired" class="{{ $small }}">Grade I want (%)</label>
                        <input id="fg-desired" data-gpa-in="desired" type="text" inputmode="decimal" autocomplete="off" maxlength="6" placeholder="e.g. 90" class="{{ $field }}"></div>
                </div>
                <p class="mt-2 text-sm text-ink2">The final's weight is in your syllabus ("Final exam: 20%"). Your current grade is the one in your school's grade portal, before the final.</p>

                <h3 class="mt-5 font-display text-lg font-extrabold">What you need for each grade</h3>
                <div class="mt-2 overflow-x-auto">
                    <table class="w-full border-collapse bg-white text-base">
                        <caption class="sr-only">Score needed on the final for each letter grade</caption>
                        <thead><tr><th scope="col" class="{{ $th }}">To finish with</th><th scope="col" class="{{ $th }}">You need on the final</th></tr></thead>
                        <tbody data-gpa-cuts>
                            @foreach ([['A', 90], ['B', 80], ['C', 70], ['D', 60]] as [$l, $c])
                                <tr><th scope="row" class="{{ $td }} text-left font-extrabold">{{ $l }} ({{ $c }}%)</th><td class="{{ $td }}" data-gpa-cut="{{ $c }}">–</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <fieldset class="mt-5 rounded-2xl border-2 border-sky bg-sky-tint p-3">
                    <legend class="px-1 font-display text-lg font-extrabold">If I get this on the final…</legend>
                    <div class="grid gap-3 sm:grid-cols-[minmax(0,10rem)_minmax(0,1fr)] sm:items-end">
                        <div><label for="fg-score" class="{{ $small }} text-sky-night">Final exam score (%)</label>
                            <input id="fg-score" data-gpa-in="score" type="text" inputmode="decimal" autocomplete="off" maxlength="6" placeholder="e.g. 75" class="{{ $field }} bg-white"></div>
                        <p class="font-bold text-sky-night sm:min-h-12" data-gpa-reverse>…your grade will be shown here.</p>
                    </div>
                </fieldset>

                <a href="#gpa-result" data-gpa-mini class="sticky bottom-[calc(4.25rem+env(safe-area-inset-bottom))] z-30 md:bottom-2 mt-4 flex min-h-12 items-center justify-between gap-3 rounded-full bg-navy px-5 font-extrabold text-white lg:hidden">
                    <span>You need <span data-gpa-mini-value class="text-xl">–</span></span><span>Details ↓</span></a>
            </div>

            <aside id="gpa-result" tabindex="-1" class="scroll-mt-24 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] lg:sticky lg:top-24" aria-labelledby="gpa-result-h">
                <h2 id="gpa-result-h" class="{{ $small }}">You need on the final</h2>
                <p class="mt-1 font-display text-6xl font-extrabold leading-none text-red" data-gpa-value="needed">–</p>
                <p class="mt-3 text-lg font-extrabold" data-gpa-line>Fill in the three boxes to see the score you need.</p>
                <ul class="mt-3 space-y-1 border-t-2 border-rule pt-3 text-base" data-gpa-work></ul>
                <div class="mt-4 grid gap-2">
                    <button type="button" class="flex min-h-11 items-center justify-center rounded-full bg-red px-5 font-extrabold text-white" data-gpa-copy>Copy result</button>
                    <button type="button" class="{{ $btn }}" data-gpa-reset>Clear all</button>
                </div>
                <p class="mt-2 min-h-6 text-sm font-bold text-ink2" role="status" data-gpa-msg></p>
                <p class="mt-2 text-sm text-ink2">This assumes your current grade already counts everything except the final. If more work is still to be graded, ask your teacher.</p>
            </aside>
        </div>
        <p class="mt-2 text-sm text-ink2">Your grades are not sent to us: the sums are done in your browser, and what you type stays in this browser only.</p>

        @include('printables.partials.guide')

        <section class="mt-10 font-serif text-lg leading-relaxed" aria-labelledby="fg-formula">
            <h2 id="fg-formula" class="font-display text-3xl font-extrabold">The formula</h2>
            <p class="mt-3">Your final grade is a mix of what you have now and the final exam, in the proportion the syllabus sets. With <i>w</i> the final's weight as a decimal (20% = 0.2):</p>
            <p class="mt-3 overflow-x-auto rounded-2xl border-2 border-rule bg-white p-4 font-sans font-extrabold">final grade = current × (1 − w) + final exam × w</p>
            <p class="mt-3">Turn it around to find the score you need:</p>
            <p class="mt-3 overflow-x-auto rounded-2xl border-2 border-rule bg-white p-4 font-sans font-extrabold">needed = (desired − current × (1 − w)) ÷ w</p>
            <p class="mt-3"><b>Example:</b> you have an 85%, the final is worth 20%, and you want an 80%. 85 × 0.8 = 68, so the final has to bring 80 − 68 = 12 points; 12 ÷ 0.2 = 60. You need a 60% on the final. For a 90% you would need (90 − 68) ÷ 0.2 = 110%, which is only possible with extra credit.</p>
            <p class="mt-3">The A, B, C and D rows use the common 90 / 80 / 70 / 60 cutoffs. Many schools draw them elsewhere (an A from 93%, a D from 65%); type your school's cutoff as the grade you want to get its exact number.</p>
        </section>

        @include('printables.partials.faq')
    </article>
</x-layouts.app>
