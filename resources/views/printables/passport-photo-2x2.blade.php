{{-- D393 US passport photo 2x2: the reader's photo is cropped under a head-size guide, saved as a 2 x 2 inch photo, a 4 x 6
     print and a Letter sheet, all in their own browser (resources/js/tools/passport-page.js; geometry in passport.js,
     tested by tests/js/passport.check.mjs). The photo is never uploaded and never kept.
     The rules below were checked on 2026-12-06. travel.state.gov answers this server with 403, so its wording was read
     through search-engine copies of its passport photo page, its online renewal "upload a digital photo" page and its visa
     photo pages, and through the Swiss FDFA page that quotes the US rules (schweiz-iran.eda.admin.ch/en/us-passport-photo-
     requirements, 2026-04-27). Sizes and percentages: see the comment at the top of passport.js. Glasses: not allowed since
     1 November 2016 unless they cannot be removed for medical reasons, with a signed doctor's statement. Head coverings:
     only worn daily for religious reasons (signed statement) or for medical reasons (signed doctor's statement), with the
     full face visible and no shadows. Expression: neutral, or a natural smile (online renewal page), both eyes open. No
     filters or edits; taken in the last six months; plain white or off-white background; even lighting, no shadows; someone
     else takes it (online renewal page: no selfies). Visa photos are the same 2 x 2 inch size and head size (visa photo
     composition template). --}}
@php
    $btn = 'flex min-h-11 items-center justify-center rounded-full border-2 border-navy bg-white px-4 font-extrabold hover:bg-paper';
    $chip = 'flex min-h-11 items-center rounded-full border-2 border-navy px-4 font-bold hover:bg-paper aria-pressed:bg-navy aria-pressed:text-white';
    $small = 'text-sm font-extrabold text-ink2';
    $th = 'border-2 border-rule bg-peach-light px-3 py-2 text-left font-extrabold';
    $td = 'border-2 border-rule px-3 py-2';
    $rules = [
        ['Size', '2 x 2 inches (51 x 51 mm), in color.'],
        ['Head size', 'From the bottom of the chin to the top of the head (hair included): 1 to 1 3/8 inches (25 to 35 mm), which is 50% to 69% of the photo.'],
        ['Background', 'Plain white or off-white, with no shadows, texture or objects.'],
        ['Recent', 'Taken in the last 6 months, so it looks like you do now.'],
        ['No glasses', 'Take your glasses off. If you cannot for medical reasons, send a signed statement from your doctor.'],
        ['Expression', 'A neutral expression or a natural smile, with both eyes open.'],
        ['Face', 'Full face, looking straight at the camera.'],
        ['Lighting', 'Even light on your face, with no shadows on your face or behind you.'],
        ['No filters', 'The original photo: no filters, beauty modes or other edits.'],
        ['Hats and head coverings', 'Not allowed, except one you wear daily for religious reasons (send a signed statement) or for medical reasons (send a signed doctor\'s statement). Your full face must show, and it must not cast shadows on your face.'],
        ['Someone else takes it', 'Ask someone else to take the photo: the State Department does not accept selfies for online renewal.'],
        ['Paper', 'Printed on photo-quality paper (a regular 4 x 6 photo print is), not plain paper. Not a copy or scan of a photo from a driver\'s license or other ID.'],
    ];
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" data-tool="passport" lang="en">
        <x-side-ad :wide="true" />
        @include('printables.partials.head', ['lead' => 'Crop your photo to the 2 x 2 inch US passport size with a head-size guide, then save it or print six on one 4 x 6 photo. Your photo is never uploaded: everything happens on your phone or computer.'])

        <p class="mt-4 max-w-[75ch] rounded-2xl border-2 border-red bg-peach-light p-4" data-pp-disclaimer>
            <b>Please note:</b> this tool helps you crop and print your photo at the right size. It cannot check every rule (light, shadows, expression, background),
            and the U.S. Department of State decides whether a photo is accepted. Check your photo against the list below before you use it.</p>

        <div class="mt-5 grid gap-5 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] sm:p-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
            <noscript><p class="font-bold text-red">This tool works in your browser: please turn on JavaScript.</p></noscript>
            <div class="flex min-w-0 flex-col gap-4">
                <div class="flex flex-wrap items-center gap-2">
                    <label class="flex min-h-11 cursor-pointer items-center rounded-full bg-red px-5 font-extrabold text-white focus-within:ring-4 focus-within:ring-sky-deep">
                        <input type="file" data-pp-file accept="image/*" class="sr-only"> Choose a photo</label>
                    <label class="flex min-h-11 cursor-pointer items-center rounded-full bg-navy px-5 font-extrabold text-white focus-within:ring-4 focus-within:ring-sky-deep sm:hidden">
                        <input type="file" data-pp-file accept="image/*" capture="environment" class="sr-only"> Take a photo</label>
                </div>
                <p class="text-sm text-ink2">Stand in front of a plain white or off-white wall in even daylight, glasses off, and ask someone to take the photo straight on, with your head and shoulders in the picture.</p>

                {{-- the crop: the photo moves under a fixed square frame; the ovals show the smallest and largest head allowed --}}
                <div data-pp-crop hidden class="flex flex-col gap-3">
                    <span class="{{ $small }}">Line up your face</span>
                    <canvas data-pp-view tabindex="0" role="img" aria-label="Your photo in the 2 x 2 inch frame, with the head-size guide" aria-describedby="pp-how"
                        class="mx-auto block aspect-square w-full max-w-[440px] cursor-grab touch-none rounded-xl border-2 border-navy bg-white"></canvas>
                    <ul class="grid gap-1 text-sm" aria-label="What the guide shows">
                        <li class="flex items-center gap-2"><span aria-hidden="true" class="inline-block h-1 w-6 border-t-[3px] border-dashed border-sky-deep"></span> Smallest head allowed (1 inch)</li>
                        <li class="flex items-center gap-2"><span aria-hidden="true" class="inline-block h-1 w-6 border-t-[3px] border-red"></span> Largest head allowed (1 3/8 inch)</li>
                        <li class="flex items-center gap-2"><span aria-hidden="true" class="inline-block h-3 w-6 bg-sky-tint ring-2 ring-navy"></span> Your eyes go inside this band</li>
                    </ul>
                    <p id="pp-how" class="text-sm text-ink2">Drag the photo with your finger or mouse; pinch or use the slider to zoom. Your chin and the top of your hair should sit between the two ovals, with your eyes in the band.
                        On a keyboard: arrow keys move, + and − zoom.</p>
                    <label class="{{ $small }}" for="pp-zoom">Zoom</label>
                    <div class="flex items-center gap-2">
                        <button type="button" data-pp-zoom="out" class="{{ $btn }} min-w-11 text-2xl" aria-label="Zoom out">−</button>
                        <input id="pp-zoom" type="range" min="0" max="100" step="0.1" value="20" data-pp-slider class="min-h-11 w-full min-w-0 accent-red">
                        <button type="button" data-pp-zoom="in" class="{{ $btn }} min-w-11 text-2xl" aria-label="Zoom in">+</button>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" data-pp-rotate class="{{ $btn }}">Rotate 90°</button>
                        <button type="button" data-pp-zoom="reset" class="{{ $btn }}">Start over</button>
                    </div>
                </div>
            </div>

            <div class="flex min-w-0 flex-col items-center gap-3 lg:sticky lg:top-24 lg:self-start">
                {{-- before a photo is chosen: what the guide will look like (the same geometry as passport.js guide(), in a 200 x 200 box) --}}
                <figure data-pp-empty class="flex flex-col items-center gap-2 text-center">
                    <svg viewBox="0 0 200 200" width="200" height="200" class="h-auto w-40 sm:w-48" aria-hidden="true">
                        <rect x="1" y="1" width="198" height="198" rx="6" fill="#FFFBF4" stroke="#13212C" stroke-width="2"/>
                        <rect x="2" y="62" width="196" height="26" fill="#DDF1FA"/>
                        <path d="M40 200 C44 160 66 150 100 150 C134 150 156 160 160 200 Z" fill="#E8DCCB"/>
                        <ellipse cx="100" cy="84" rx="42" ry="57" fill="#E8DCCB"/>
                        <ellipse cx="100" cy="80" rx="37" ry="50" fill="none" stroke="#1A86C2" stroke-width="2.5" stroke-dasharray="7 5"/>
                        <ellipse cx="100" cy="81.9" rx="51" ry="69" fill="none" stroke="#CB1B32" stroke-width="2.5"/>
                    </svg>
                    <figcaption class="max-w-[30ch] text-sm text-ink2"><b class="text-navy">2 x 2 inches.</b> Your head, from chin to the top of your hair, fits between the two ovals: 1 to 1 3/8 inches.</figcaption>
                </figure>
                <div data-pp-result hidden class="flex w-full flex-col gap-4 rounded-2xl bg-paper p-4">
                    <section class="flex flex-col items-center gap-2" aria-labelledby="pp-one">
                        <h2 id="pp-one" class="font-display text-xl font-extrabold">Your 2 x 2 photo</h2>
                        <img data-pp-out alt="Your passport photo, 2 x 2 inches" width="600" height="600" class="h-auto w-48 border-2 border-rule bg-white">
                        <div role="group" aria-label="Pixel size of the digital photo" class="flex flex-wrap justify-center gap-2">
                            <button type="button" data-pp-px="600" aria-pressed="true" class="{{ $chip }} text-sm">600 x 600 px</button>
                            <button type="button" data-pp-px="1200" aria-pressed="false" class="{{ $chip }} text-sm">1200 x 1200 px</button>
                        </div>
                        <p class="text-center text-sm text-ink2" data-pp-info></p>
                        <button type="button" data-pp-save class="flex min-h-11 items-center rounded-full bg-red px-5 font-extrabold text-white">Download 2 x 2 photo (JPEG)</button>
                    </section>
                    <section class="flex flex-col items-center gap-2 border-t-2 border-rule pt-4" aria-labelledby="pp-print">
                        <h2 id="pp-print" class="font-display text-xl font-extrabold">Print it</h2>
                        <img data-pp-sheet-out alt="A 4 x 6 inch print with your passport photos" width="1800" height="1200" class="h-auto w-full max-w-[360px] border-2 border-rule bg-white">
                        <div role="group" aria-label="Photos on the 4 x 6 print" class="flex flex-wrap justify-center gap-2">
                            <button type="button" data-pp-layout="six" aria-pressed="true" class="{{ $chip }} text-sm">6 photos</button>
                            <button type="button" data-pp-layout="two" aria-pressed="false" class="{{ $chip }} text-sm">2 photos, easy to cut</button>
                        </div>
                        <div class="flex flex-wrap justify-center gap-2">
                            <button type="button" data-pp-sheet class="flex min-h-11 items-center rounded-full bg-red px-5 font-extrabold text-white">Download 4 x 6 print (JPEG)</button>
                            <button type="button" data-pp-letter class="{{ $btn }}">Print on Letter paper</button>
                        </div>
                        <p class="text-center text-sm text-ink2">Order the 4 x 6 file as a regular 4 x 6 photo print at a photo counter (CVS, Walgreens, Walmart and others), then cut along the lines.
                            On a home printer, use photo paper and print at 100% (“Actual size”), not “Fit to page”.</p>
                    </section>
                    <button type="button" data-pp-again class="{{ $btn }} self-center">Use another photo</button>
                </div>
                <p class="text-center text-sm text-ink2" data-pp-msg role="status">Your photo stays on your device: it is not uploaded, sent or kept anywhere.</p>
            </div>
        </div>

        @include('printables.partials.guide')

        <h2 class="mt-10 font-display text-3xl font-extrabold" id="rules">US passport photo rules: a checklist</h2>
        <p class="mt-2 max-w-[75ch] text-lg">The U.S. Department of State's rules for passport photos, in short. Tick each one before you print. The tool takes care of the size; the rest is up to the photo itself.</p>
        <ul class="mt-4 grid gap-2 sm:grid-cols-2">
            @foreach ($rules as [$name, $text])
                <li><label class="flex h-full gap-3 rounded-2xl border-2 border-rule bg-white p-3"><input type="checkbox" class="mt-1">
                    <span><b>{{ $name }}.</b> {{ $text }}</span></label></li>
            @endforeach
        </ul>

        <h2 class="mt-10 font-display text-3xl font-extrabold">Passport photo size at a glance</h2>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[320px] border-collapse bg-white text-left">
                <tbody>
                    <tr><th scope="row" class="{{ $th }}">Printed photo</th><td class="{{ $td }}">2 x 2 inches (51 x 51 mm)</td></tr>
                    <tr><th scope="row" class="{{ $th }}">Head, chin to top of hair</th><td class="{{ $td }}">1 to 1 3/8 inches (25 to 35 mm), 50% to 69% of the photo's height</td></tr>
                    <tr><th scope="row" class="{{ $th }}">Eyes, from the bottom of the photo</th><td class="{{ $td }}">About 1 1/8 to 1 3/8 inches (56% to 69% of the height), from the State Department's photo template</td></tr>
                    <tr><th scope="row" class="{{ $th }}">Digital photo</th><td class="{{ $td }}">Square, from 600 x 600 to 1200 x 1200 pixels, JPEG</td></tr>
                    <tr><th scope="row" class="{{ $th }}">At 300 dots per inch</th><td class="{{ $td }}">2 x 2 inches = 600 x 600 pixels; a 4 x 6 print = 1800 x 1200 pixels, room for six</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mt-3 max-w-[75ch] text-lg">A US visa photo has the same 2 x 2 inch size and head size, so the same crop works for a visa application. Rules can change: the State Department's
            passport and visa photo pages at travel.state.gov have the final word.</p>

        @include('printables.partials.faq')
    </article>
</x-layouts.app>
