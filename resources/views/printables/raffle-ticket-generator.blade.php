{{-- D432/D433 Raffle ticket generator, the reference build of the tool pages' new look ("quiet bench, loud paper"):
     numbered tickets with a stub, drawn in the browser (rules in resources/js/tools/raffle.js, checked by
     tests/js/raffle.check.mjs; the page script is resources/js/tools/raffle-page.js, the ticket's look
     resources/css/tools/raffle.css). Nothing typed is sent anywhere. Nothing is pre-filled: an empty ticket prints as a
     usable generic ticket with lines to write on. --}}
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="tl-page" data-tool="raffle" lang="en">
        <x-side-ad :wide="true" />
        @include('printables.partials.head', ['h1' => 'Raffle Ticket Generator', 'h1More' => 'Printable Numbered Tickets',
            'lead' => 'Type your event and prize, choose a look, and print numbered tickets with a tear-off stub for the buyer\'s name and phone.',
            'facts' => [['1–1,000', 'tickets, numbered'], ['8, 10 or 12', 'to a sheet'], ['Free', 'nothing is sent to us']]])

        <x-tool.bench>
            <x-slot:desk>
                <x-tool.mat label="Preview of your ticket">
                    <div class="tl-behind tl-paper rt-w" data-rf-behind aria-hidden="true"></div>
                    {{-- the space is kept before the script draws the ticket (no layout shift) --}}
                    <div class="tl-front tl-paper rt-w" data-rf-front style="min-height: 1px; aspect-ratio: 2.65"></div>
                    <x-slot:sheet>
                        <div class="tl-sheet is-land" data-rf-sheet aria-hidden="true"></div>
                        <div>
                            <p class="tl-count" data-rf-count aria-live="polite">100 tickets, 0001 to 0100</p>
                            <p class="tl-count-sub" data-rf-count-sub></p>
                        </div>
                    </x-slot:sheet>
                </x-tool.mat>
                <x-tool.print-bar>
                    <x-slot:mini><b data-rf-mini>0001–0100</b><span data-rf-mini-sub></span></x-slot:mini>
                    <x-tool.print-button data-rf-print><span data-rf-print-label>Print 100 tickets</span></x-tool.print-button>
                    <button type="button" class="tl-textbtn" data-rf-print-slips>Print draw slips only</button>
                    <x-slot:note>To keep a PDF, choose “Save as PDF” as the printer. Set the scale to 100% and turn off headers and footers.</x-slot:note>
                </x-tool.print-bar>
            </x-slot:desk>

            <noscript><p class="font-bold text-red">The tickets are made in your browser: please turn on JavaScript.</p></noscript>

            <x-tool.section n="1" title="What the ticket says">
                <x-tool.field for="rf-event" label="Event name">
                    <input id="rf-event" data-rf="event" type="text" maxlength="70" autocomplete="off" placeholder="The name buyers know it by" class="tl-input">
                </x-tool.field>
                <x-tool.field for="rf-prize" label="Prize" optional="(optional)" hint="Left empty, the ticket gets a line to write the prize by hand.">
                    <input id="rf-prize" data-rf="prize" type="text" maxlength="90" autocomplete="off" aria-describedby="rf-prize-hint" class="tl-input">
                </x-tool.field>
                <div class="tl-row2 tl-keep">
                    <x-tool.field for="rf-date" label="Draw date"><input id="rf-date" data-rf="date" type="date" class="tl-input"></x-tool.field>
                    <x-tool.field for="rf-time" label="Time"><input id="rf-time" data-rf="time" type="time" class="tl-input"></x-tool.field>
                </div>
                <div class="tl-row2">
                    <x-tool.field for="rf-price" label="Price" optional="(optional)">
                        <div class="tl-joined">
                            <select data-rf="currency" aria-label="Currency" class="tl-input">@foreach (['$', '£', '€', 'C$', 'A$', '₹', '৳', ''] as $c)<option value="{{ $c }}">{{ $c === '' ? 'none' : $c }}</option>@endforeach</select>
                            <input id="rf-price" data-rf="price" type="text" inputmode="decimal" maxlength="20" autocomplete="off" class="tl-input">
                        </div>
                    </x-tool.field>
                    <x-tool.field for="rf-place" label="Place" optional="(optional)">
                        <input id="rf-place" data-rf="place" type="text" maxlength="60" autocomplete="off" class="tl-input">
                    </x-tool.field>
                </div>
                <x-tool.field for="rf-org" label="Organizer or contact" optional="(optional)">
                    <input id="rf-org" data-rf="org" type="text" maxlength="70" autocomplete="off" placeholder="Who runs it, or a phone or email for questions" class="tl-input">
                </x-tool.field>
                <x-tool.field for="rf-small" label="Small print" optional="(optional)">
                    <input id="rf-small" data-rf="small" type="text" maxlength="80" autocomplete="off" class="tl-input">
                    <x-tool.suggest for="rf-small" :items="['Need not be present to win', 'Must be present to win', 'Thank you for your support!']" />
                </x-tool.field>
            </x-tool.section>

            <x-tool.section n="2" title="Numbers">
                <div class="tl-row2 tl-keep">
                    <x-tool.stepper id="rf-start" label="First number" :min="0" :max="99999" :step="1" value="1" less="One less" more="One more" data-rf-start />
                    <x-tool.stepper id="rf-count" label="How many" :min="1" :max="1000" :step="10" value="100" less="Ten fewer" more="Ten more" data-rf-count-in />
                </div>
                <p class="tl-hint -mt-2 mb-4 font-bold text-red" data-rf-msg role="status"></p>
                <x-tool.segmented name="rf-pad" label="Number looks like" :options="[0 => '1', 3 => '001', 4 => '0001', 5 => '00001']" :value="4">
                    <p class="tl-range">Your tickets run <b data-rf-range>0001 – 0100</b></p>
                </x-tool.segmented>
                <x-tool.field for="rf-prefix" label="Letters before the number" optional="(optional)" hint="For a second batch on other paper: A-, B-…">
                    <input id="rf-prefix" data-rf="prefix" type="text" maxlength="6" autocomplete="off" aria-describedby="rf-prefix-hint" class="tl-input max-w-40">
                </x-tool.field>
                <div class="tl-f">
                    <span class="tl-label" id="rf-lines-l">Lines on the stub</span>
                    <div class="tl-checks" role="group" aria-labelledby="rf-lines-l">
                        @foreach (['name' => 'Name', 'phone' => 'Phone', 'email' => 'Email', 'address' => 'Address'] as $k => $l)
                            <x-tool.check :label="$l" data-rf-line="{{ $k }}" :checked="in_array($k, ['name', 'phone'], true)" />
                        @endforeach
                    </div>
                </div>
            </x-tool.section>

            <x-tool.section n="3" title="Look and paper">
                <x-tool.picker name="rf-style" label="Design">
                    @foreach (['classic' => 'Classic', 'bold' => 'Bold', 'festive' => 'Festive', 'minimal' => 'Ink saver'] as $k => $l)
                        <x-tool.pick :value="$k" :label="$l" :checked="$k === 'classic'"><div class="rt-w" data-rf-thumb="{{ $k }}" style="aspect-ratio: 2.65"></div></x-tool.pick>
                    @endforeach
                </x-tool.picker>
                <div class="tl-row2 tl-keep">
                    <x-tool.segmented name="rf-per" label="Per sheet" :options="[8 => '8', 10 => '10', 12 => '12']" :value="8" />
                    <x-tool.segmented name="rf-paper" label="Paper" :options="['letter' => 'Letter', 'a4' => 'A4']" value="letter" />
                </div>
                <p class="tl-hint -mt-2 mb-2">8 to a sheet prints sideways, so each ticket keeps the usual long ticket shape.</p>
                <div>
                    <x-tool.switch id="rf-slips" label="Draw slips after the tickets" hint="Small slips with only the number, to fold into the drum." data-rf-slips />
                    <x-tool.switch id="rf-stack" label="Number down the stack" hint="Cut the whole pile at once; each pile comes out in order." data-rf-stack />
                    <x-tool.switch id="rf-back" label="Print a back side" hint="For double-sided printing: rules, a thank-you, where to collect the prize." data-rf-back>
                        <div data-rf-backbox hidden>
                            <x-tool.field for="rf-backtext" label="Text on the back">
                                <textarea id="rf-backtext" data-rf="back" rows="3" maxlength="300" class="tl-input"></textarea>
                            </x-tool.field>
                        </div>
                    </x-tool.switch>
                </div>
                <x-tool.privacy>What you type stays in this browser for your next visit. Nothing is sent to us.</x-tool.privacy>
                <x-tool.more-actions>
                    <button type="button" class="tl-textbtn" data-rf-print-slips>Print draw slips only</button>
                </x-tool.more-actions>
                <button type="button" class="tl-textbtn mt-2" data-rf-reset>Start again with a blank ticket</button>
            </x-tool.section>
        </x-tool.bench>

        @include('printables.partials.guide', ['h1' => 'Raffle Ticket Generator'])

        <h2 class="tl-h2">How to run a raffle with these tickets</h2>
        <div class="tl-prose">
            @foreach ($words['guide'] as [$heading, $paras])
                <h3 class="tl-h3">{{ $heading }}</h3>
                @foreach ($paras as $p)<p>{{ $p }}</p>@endforeach
            @endforeach
        </div>
        <p class="tl-note-box">{{ $words['rules'] }}</p>

        @include('printables.partials.faq')
    </article>
</x-layouts.app>
