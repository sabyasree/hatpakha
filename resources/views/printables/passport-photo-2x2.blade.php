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
     composition template).
     D433: in the tool pages' look. The crop square lies on the navy mat (not tilted: it is dragged); the 4 x 6 print and the
     Letter sheet (exact 2 x 2 inch photos with crop marks and a 1 inch check line) are made in passport-page.js. --}}
@php
    $th = 'border-b border-rule py-3 pr-4 text-left align-top font-bold';
    $td = 'border-b border-rule py-3 pr-3 align-top';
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
    <article class="tl-page" data-tool="passport" lang="en">
        <x-side-ad :wide="true" />
        @include('printables.partials.head', ['h1' => 'US Passport Photo Maker', 'h1More' => '2 x 2 Inches, Print Six on a 4 x 6',
            'lead' => 'Crop your photo to the 2 x 2 inch US passport size with a head-size guide, then save it or print six on one 4 x 6 photo. Your photo is never uploaded.',
            'facts' => [['2 x 2 in', '600 to 1200 pixels'], ['6', 'photos on one 4 x 6'], ['Private', 'never leaves your device']]])

        <x-tool.bench>
            <x-slot:desk>
                <x-tool.mat label="Your photo in the 2 x 2 inch frame" :inches="6">
                    <div class="pp-desk">
                        {{-- before a photo is chosen: what the guide will look like (the same geometry as passport.js guide(), in a 200 x 200 box) --}}
                        <figure data-pp-empty class="pp-photo tl-paper pp-tilt">
                            <svg viewBox="0 0 200 200" width="200" height="200" aria-hidden="true">
                                <rect width="200" height="200" fill="#FFFBF4"/>
                                <rect x="0" y="62" width="200" height="26" fill="#DDF1FA"/>
                                <path d="M40 200 C44 160 66 150 100 150 C134 150 156 160 160 200 Z" fill="#E8DCCB"/>
                                <ellipse cx="100" cy="84" rx="42" ry="57" fill="#E8DCCB"/>
                                <ellipse cx="100" cy="80" rx="37" ry="50" fill="none" stroke="#1A86C2" stroke-width="2.5" stroke-dasharray="7 5"/>
                                <ellipse cx="100" cy="81.9" rx="51" ry="69" fill="none" stroke="#CB1B32" stroke-width="2.5"/>
                            </svg>
                            <figcaption class="sr-only">2 x 2 inches. Your head, from chin to the top of your hair, fits between the two ovals: 1 to 1 3/8 inches.</figcaption>
                        </figure>
                        {{-- the crop: the photo moves under a fixed square frame; the ovals show the smallest and largest head allowed --}}
                        <div data-pp-crop hidden class="pp-photo">
                            <canvas data-pp-view tabindex="0" role="img" aria-label="Your photo in the 2 x 2 inch frame, with the head-size guide" aria-describedby="pp-how" width="440" height="440"></canvas>
                        </div>
                        <ul class="pp-key" aria-label="What the guide shows">
                            <li><i class="is-small" aria-hidden="true"></i> Smallest head allowed (1 inch)</li>
                            <li><i class="is-large" aria-hidden="true"></i> Largest head allowed (1 3/8 inch)</li>
                            <li><i class="is-eyes" aria-hidden="true"></i> Your eyes go inside this band</li>
                        </ul>
                    </div>
                </x-tool.mat>
                <x-tool.print-bar>
                    <x-slot:mini><b data-pp-mini>2 x 2 in</b><span data-pp-mini-sub>No photo yet</span></x-slot:mini>
                    <x-tool.print-button icon="download" data-pp-sheet><span data-pp-main-label>Choose a photo</span></x-tool.print-button>
                    <button type="button" class="tl-textbtn" data-pp-save data-pp-needs aria-describedby="pp-need">Save the 2 x 2 photo</button>
                    <button type="button" class="tl-textbtn" data-pp-letter data-pp-needs aria-describedby="pp-need">Print on Letter paper</button>
                    <span id="pp-need" class="pp-need" data-pp-need>Choose a photo first to save or print it.</span>
                    <x-slot:note>The 4 x 6 file prints as a regular photo at any photo counter. At home, use photo paper and print at 100% (“Actual size”).</x-slot:note>
                </x-tool.print-bar>
            </x-slot:desk>

            <noscript><p class="font-bold text-red">This tool works in your browser: please turn on JavaScript.</p></noscript>

            <x-tool.section n="1" title="Your photo">
                <p class="pp-note" data-pp-disclaimer><b>Please note:</b> this tool helps you crop and print your photo at the right size. It cannot check every rule (light, shadows, expression, background),
                    and the U.S. Department of State decides whether a photo is accepted. Check your photo against the <a href="#rules">list of rules</a> before you use it.</p>
                <div class="pp-files">
                    <label class="pp-pick"><input type="file" data-pp-file accept="image/*" class="sr-only">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-9 9"/></svg>Choose a photo</label>
                    <label class="pp-pick pp-take"><input type="file" data-pp-file accept="image/*" capture="environment" class="sr-only">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>Take a photo</label>
                </div>
                <p class="tl-hint">Stand in front of a plain white or off-white wall in even daylight, glasses off, and ask someone to take the photo straight on, with your head and shoulders in the picture.</p>
            </x-tool.section>

            <x-tool.section n="2" title="Line up your face">
                <p id="pp-how" class="tl-hint mb-4">Drag the photo with your finger or mouse; pinch or use the slider to zoom. Your chin and the top of your hair should sit between the two ovals, with your eyes in the band.
                    On a keyboard: arrow keys move, + and − zoom.</p>
                <x-tool.field for="pp-zoom" label="Zoom">
                    <div class="pp-zoom">
                        <button type="button" data-pp-zoom="out" aria-label="Zoom out">−</button>
                        <input id="pp-zoom" type="range" min="0" max="100" step="0.1" value="20" data-pp-slider>
                        <button type="button" data-pp-zoom="in" aria-label="Zoom in">+</button>
                    </div>
                </x-tool.field>
                <div class="flex flex-wrap gap-x-6">
                    <button type="button" class="tl-textbtn" data-pp-rotate>Rotate 90°</button>
                    <button type="button" class="tl-textbtn" data-pp-zoom="reset">Fit the photo again</button>
                </div>
            </x-tool.section>

            <x-tool.section n="3" title="Save or print">
                <p class="tl-hint" data-pp-wait>Choose a photo first: your 2 x 2 photo and the 4 x 6 print appear here.</p>
                <div data-pp-result hidden class="pp-result">
                    <div class="pp-outs">
                        <figure><img data-pp-out alt="Your passport photo, 2 x 2 inches" width="600" height="600" class="pp-out-1"><figcaption class="tl-hint" data-pp-info></figcaption></figure>
                        <figure><img data-pp-sheet-out alt="A 4 x 6 inch print with your passport photos" width="1800" height="1200" class="pp-out-6"><figcaption class="tl-hint">4 x 6 inch print</figcaption></figure>
                    </div>
                    <div class="tl-row2">
                        <x-tool.segmented name="pp-px" label="Digital photo" :options="['600' => '600 px', '1200' => '1200 px']" value="600" />
                        <x-tool.segmented name="pp-layout" label="On the 4 x 6" :options="['six' => '6 photos', 'two' => ['2 photos', 'easy to cut']]" value="six" />
                    </div>
                    <p class="tl-hint">Order the 4 x 6 file as a regular 4 x 6 photo print at a photo counter (CVS, Walgreens, Walmart and others), then cut along the lines.
                        On a home printer, use photo paper and print at 100% (“Actual size”), not “Fit to page”.</p>
                    <x-tool.more-actions>
                        <button type="button" class="tl-textbtn" data-pp-save>Save the 2 x 2 photo</button>
                        <button type="button" class="tl-textbtn" data-pp-letter>Print on Letter paper</button>
                    </x-tool.more-actions>
                    <button type="button" class="tl-textbtn" data-pp-again>Use another photo</button>
                </div>
                <p class="tl-hint pp-msg" data-pp-msg role="status"></p>
                <x-tool.privacy>Your photo is opened on this device only: it is not uploaded, sent or kept anywhere.</x-tool.privacy>
            </x-tool.section>
        </x-tool.bench>

        @include('printables.partials.guide')

        <h2 class="tl-h2" id="rules">US passport photo rules: a checklist</h2>
        <p class="tl-prose">The U.S. Department of State's rules for passport photos, in short. Tick each one before you print. The tool takes care of the size; the rest is up to the photo itself.</p>
        <ul class="pp-rules">
            @foreach ($rules as [$name, $text])
                <li><label><input type="checkbox"><span><b>{{ $name }}.</b> {{ $text }}</span></label></li>
            @endforeach
        </ul>

        <h2 class="tl-h2">Passport photo size at a glance</h2>
        <div class="max-w-[46rem]">
            <table class="w-full border-collapse text-left">
                <tbody>
                    <tr><th scope="row" class="{{ $th }}">Printed photo</th><td class="{{ $td }}">2 x 2 inches (51 x 51 mm)</td></tr>
                    <tr><th scope="row" class="{{ $th }}">Head, chin to top of hair</th><td class="{{ $td }}">1 to 1 3/8 inches (25 to 35 mm), 50% to 69% of the photo's height</td></tr>
                    <tr><th scope="row" class="{{ $th }}">Eyes, from the bottom of the photo</th><td class="{{ $td }}">About 1 1/8 to 1 3/8 inches (56% to 69% of the height), from the State Department's photo template</td></tr>
                    <tr><th scope="row" class="{{ $th }}">Digital photo</th><td class="{{ $td }}">Square, from 600 x 600 to 1200 x 1200 pixels, JPEG</td></tr>
                    <tr><th scope="row" class="{{ $th }}">At 300 dots per inch</th><td class="{{ $td }}">2 x 2 inches = 600 x 600 pixels; a 4 x 6 print = 1800 x 1200 pixels, room for six</td></tr>
                </tbody>
            </table>
        </div>
        <p class="tl-note-box">A US visa photo has the same 2 x 2 inch size and head size, so the same crop works for a visa application. Rules can change: the State Department's
            passport and visa photo pages at travel.state.gov have the final word.</p>

        @include('printables.partials.faq')
    </article>
</x-layouts.app>
