{{-- D432 Raffle ticket generator: numbered tickets with a stub, drawn in the browser (rules in resources/js/tools/raffle.js, checked by
     tests/js/raffle.check.mjs; the page script is resources/js/tools/raffle-page.js). Nothing typed is sent anywhere.
     The sample words in the fields are obviously sample; the reader types their own. --}}
@php
    $chip = 'flex min-h-11 items-center rounded-full border-2 border-navy px-4 font-bold hover:bg-paper aria-pressed:bg-navy aria-pressed:text-white';
    $field = 'mt-1 min-h-11 w-full rounded-xl border-2 border-rule bg-paper px-3 text-base focus:border-sky-deep focus:bg-white';
    $label = 'text-sm font-extrabold text-ink2';
    $box = 'rounded-2xl border-2 border-rule p-3';
    $legend = 'px-1 font-display text-lg font-extrabold';
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="relative mx-auto max-w-[1120px] px-5 py-6" data-tool="raffle" lang="en">
        <x-side-ad :wide="true" />
        @include('printables.partials.head', ['h1' => 'Raffle Ticket Generator: Printable Numbered Tickets',
            'lead' => 'Type your event, prize, draw date and price, and print numbered raffle tickets with a matching stub for the buyer\'s name and phone. Up to 1,000 tickets, 8, 10 or 12 to a page, with cut lines.'])

        <div class="mt-5 grid gap-5 rounded-3xl border-2 border-navy bg-white p-4 shadow-[4px_4px_0_#13212C] sm:p-6 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
            {{-- the preview comes first on a phone, so the ticket is the first thing seen; on a wide screen it stays in view on the right --}}
            <div class="flex min-w-0 flex-col gap-3 lg:sticky lg:top-4 lg:order-2 lg:self-start">
                {{-- until the reader edits a field (or has saved settings) the ticket is the sample, and says so --}}
                <p class="{{ $label }}" data-rf-label>Sample — type your details below</p>
                <div data-rf-box class="overflow-hidden rounded-2xl border-2 border-rule bg-paper p-2">
                    <div data-rf-scale class="origin-top-left"><div data-rf-preview></div></div>
                </div>
                <div class="flex items-start gap-3">
                    <div data-rf-pagebox class="w-28 shrink-0 overflow-hidden rounded-lg border-2 border-rule bg-white sm:w-36" aria-hidden="true">
                        <div data-rf-pagescale class="origin-top-left"><div data-rf-page></div></div>
                    </div>
                    <p data-rf-info class="text-sm font-bold" aria-live="polite"></p>
                </div>
                <p data-rf-msg class="min-h-6 font-bold text-red" role="status"></p>
                {{-- on a phone these sit under the form instead (below), so the sample is not printed by mistake --}}
                <div class="hidden gap-2 sm:grid-cols-2 lg:grid">
                    <button type="button" data-rf-print class="flex min-h-11 items-center justify-center rounded-full bg-red px-5 font-extrabold text-white">Print tickets</button>
                    <button type="button" data-rf-print-slips class="flex min-h-11 items-center justify-center rounded-full border-2 border-navy px-4 font-extrabold hover:bg-paper">Print draw slips only</button>
                </div>
                <p class="hidden text-sm text-ink2 lg:block">To keep a PDF, choose <b>Save as PDF</b> as the printer. In the print window set the scale to 100% (or "Actual size") and turn off the browser's headers and footers.</p>
            </div>

            <div class="flex min-w-0 flex-col gap-4 lg:order-1">
                <noscript><p class="font-bold text-red">The tickets are made in your browser: please turn on JavaScript.</p></noscript>

                <fieldset class="{{ $box }} flex flex-col gap-3">
                    <legend class="{{ $legend }}">On the ticket</legend>
                    <div>
                        <label for="rf-event" class="{{ $label }}">Event name</label>
                        <input id="rf-event" data-rf="event" type="text" maxlength="70" placeholder="Spring Fundraiser Raffle" class="{{ $field }}">
                    </div>
                    <div>
                        <label for="rf-prize" class="{{ $label }}">Prize or prizes <span class="font-normal">(optional)</span></label>
                        <input id="rf-prize" data-rf="prize" type="text" maxlength="90" placeholder="Grand prize: Gift basket" class="{{ $field }}">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="rf-date" class="{{ $label }}">Draw date</label>
                            <input id="rf-date" data-rf="date" type="date" class="{{ $field }}">
                        </div>
                        <div>
                            <label for="rf-time" class="{{ $label }}">Time</label>
                            <input id="rf-time" data-rf="time" type="time" class="{{ $field }}">
                        </div>
                    </div>
                    <div>
                        <label for="rf-place" class="{{ $label }}">Place of the draw <span class="font-normal">(optional)</span></label>
                        <input id="rf-place" data-rf="place" type="text" maxlength="60" placeholder="School gym" class="{{ $field }}">
                    </div>
                    <div class="grid grid-cols-[5rem_minmax(0,1fr)] gap-3">
                        <div>
                            <label for="rf-cur" class="{{ $label }}">Currency</label>
                            <input id="rf-cur" data-rf="currency" type="text" maxlength="4" autocomplete="off" class="{{ $field }} text-center">
                        </div>
                        <div>
                            <label for="rf-price" class="{{ $label }}">Price per ticket <span class="font-normal">(optional)</span></label>
                            <input id="rf-price" data-rf="price" type="text" maxlength="20" placeholder="5 or 5 for $20" class="{{ $field }}">
                        </div>
                    </div>
                    <div>
                        <label for="rf-org" class="{{ $label }}">Organizer or contact <span class="font-normal">(optional)</span></label>
                        <input id="rf-org" data-rf="org" type="text" maxlength="70" placeholder="Organized by the PTA" class="{{ $field }}">
                    </div>
                    <div>
                        <label for="rf-small" class="{{ $label }}">Small print <span class="font-normal">(optional)</span></label>
                        <input id="rf-small" data-rf="small" type="text" maxlength="80" class="{{ $field }}">
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach (['Need not be present to win', 'Must be present to win', 'Thank you for your support!'] as $s)
                                <button type="button" data-rf-small="{{ $s }}" class="min-h-11 rounded-full border-2 border-rule px-3 text-sm font-bold text-navy hover:border-navy">{{ $s }}</button>
                            @endforeach
                        </div>
                    </div>
                </fieldset>

                <fieldset class="{{ $box }} flex flex-col gap-3">
                    <legend class="{{ $legend }}">Numbers</legend>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="rf-start" class="{{ $label }}">First number</label>
                            <input id="rf-start" data-rf-start type="number" inputmode="numeric" min="0" max="99999" class="{{ $field }}">
                        </div>
                        <div>
                            <label for="rf-count" class="{{ $label }}">How many tickets</label>
                            <input id="rf-count" data-rf-count type="number" inputmode="numeric" min="1" max="1000" class="{{ $field }}">
                        </div>
                    </div>
                    <div role="group" aria-labelledby="rf-pad" class="flex flex-wrap gap-2">
                        <span id="rf-pad" class="w-full {{ $label }}">Leading zeros</span>
                        @foreach ([0 => '1', 3 => '001', 4 => '0001', 5 => '00001'] as $n => $show)
                            <button type="button" data-rf-pad="{{ $n }}" aria-pressed="false" class="{{ $chip }}">{{ $show }}</button>
                        @endforeach
                    </div>
                    <div>
                        <label for="rf-prefix" class="{{ $label }}">Letters before the number <span class="font-normal">(optional, e.g. A- for a second color)</span></label>
                        <input id="rf-prefix" data-rf="prefix" type="text" maxlength="6" autocomplete="off" placeholder="A-" class="{{ $field }} max-w-40">
                    </div>
                    <div>
                        <p class="{{ $label }}">Lines on the stub for the buyer</p>
                        <div class="flex flex-wrap gap-x-5">
                            @foreach (['name' => 'Name', 'phone' => 'Phone', 'email' => 'Email', 'address' => 'Address'] as $k => $l)
                                <label class="flex min-h-11 items-center gap-2 font-bold"><input type="checkbox" data-rf-line="{{ $k }}" class="h-6 w-6"> {{ $l }}</label>
                            @endforeach
                        </div>
                    </div>
                </fieldset>

                <fieldset class="{{ $box }} flex flex-col gap-3">
                    <legend class="{{ $legend }}">Design and printing</legend>
                    <div role="group" aria-labelledby="rf-style" class="flex flex-wrap gap-2">
                        <span id="rf-style" class="w-full {{ $label }}">Design</span>
                        @foreach (['classic' => 'Classic', 'bold' => 'Bold', 'festive' => 'Festive', 'minimal' => 'Ink saver'] as $k => $l)
                            <button type="button" data-rf-style="{{ $k }}" aria-pressed="false" class="{{ $chip }}">{{ $l }}</button>
                        @endforeach
                    </div>
                    <div role="group" aria-labelledby="rf-per" class="flex flex-wrap gap-2">
                        <span id="rf-per" class="w-full {{ $label }}">Tickets per page</span>
                        @foreach ([8, 10, 12] as $n)
                            <button type="button" data-rf-per="{{ $n }}" aria-pressed="false" class="{{ $chip }}">{{ $n }}</button>
                        @endforeach
                    </div>
                    <div role="group" aria-labelledby="rf-paper" class="flex flex-wrap gap-2">
                        <span id="rf-paper" class="w-full {{ $label }}">Paper</span>
                        <button type="button" data-rf-paper="letter" aria-pressed="false" class="{{ $chip }}">US Letter</button>
                        <button type="button" data-rf-paper="a4" aria-pressed="false" class="{{ $chip }}">A4</button>
                    </div>
                    <div>
                        <label class="flex min-h-11 items-center gap-3 font-bold"><input type="checkbox" data-rf-slips class="h-6 w-6"> Add draw slips after the tickets</label>
                        <p class="pl-9 text-sm text-ink2">Small slips with just the number, to fold into the drum if you keep the stubs with you.</p>
                        <label class="flex min-h-11 items-center gap-3 font-bold"><input type="checkbox" data-rf-stack class="h-6 w-6"> Number down the stack</label>
                        <p class="pl-9 text-sm text-ink2">For cutting a whole pile of sheets at once: each pile of tickets then comes out in order.</p>
                        <label class="flex min-h-11 items-center gap-3 font-bold"><input type="checkbox" data-rf-back class="h-6 w-6"> Print a back side (double-sided)</label>
                        <div data-rf-backbox hidden class="pl-9">
                            <label for="rf-backtext" class="{{ $label }}">Text on the back <span class="font-normal">(rules, thank-you, where to collect the prize)</span></label>
                            <textarea id="rf-backtext" data-rf="back" rows="3" maxlength="300" placeholder="Winners will be called by phone. Prizes must be collected within 30 days." class="mt-1 w-full resize-y rounded-xl border-2 border-rule bg-paper p-3 text-base leading-relaxed focus:border-sky-deep focus:bg-white"></textarea>
                            <p class="text-sm text-ink2">Each sheet of tickets is followed by its back. Print on both sides, flipping on the long edge.</p>
                        </div>
                    </div>
                </fieldset>
                <p class="text-sm text-ink2">Everything you type stays in this browser and is kept for your next visit. Nothing is sent to us.</p>
                {{-- on a phone the print buttons come here, after the form --}}
                <div class="grid gap-2 sm:grid-cols-2 lg:hidden">
                    <button type="button" data-rf-print class="flex min-h-11 items-center justify-center rounded-full bg-red px-5 font-extrabold text-white">Print tickets</button>
                    <button type="button" data-rf-print-slips class="flex min-h-11 items-center justify-center rounded-full border-2 border-navy px-4 font-extrabold hover:bg-paper">Print draw slips only</button>
                    <p class="text-sm text-ink2 sm:col-span-2">To keep a PDF, choose <b>Save as PDF</b> as the printer. In the print window set the scale to 100% (or "Actual size") and turn off the browser's headers and footers.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" data-rf-reset class="min-h-11 rounded-full border-2 border-rule px-4 text-sm font-bold hover:border-navy">Start again with the sample</button>
                </div>
            </div>
        </div>

        @include('printables.partials.guide', ['h1' => 'Raffle Ticket Generator'])

        <h2 class="mt-10 font-display text-3xl font-extrabold">How to run a raffle with these tickets</h2>
        @foreach ($words['guide'] as [$heading, $paras])
            <h3 class="mt-6 font-display text-2xl font-extrabold">{{ $heading }}</h3>
            @foreach ($paras as $p)
                <p class="mt-2 max-w-[70ch] font-serif text-lg leading-relaxed">{{ $p }}</p>
            @endforeach
        @endforeach
        <p class="mt-6 max-w-[70ch] rounded-2xl border-2 border-rule bg-peach-light p-4 text-base">{{ $words['rules'] }}</p>

        @include('printables.partials.faq')
    </article>
</x-layouts.app>
