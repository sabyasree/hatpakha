{{-- D393/D433 Bingo card generator: classic 1-75 bingo or the reader's own words, made in the browser (rules and the sheet
     layout in resources/js/tools/bingo.js, checked by tests/js/bingo.check.mjs; the page script is
     resources/js/tools/bingo-page.js, the card's look resources/css/tools/bingo.css). Nothing typed is sent anywhere.
     The column ranges below are the standard US 75-ball game: B 1-15, I 16-30, N 31-45, G 46-60, O 61-75.
     D432: the themed pages (/bridal-shower-bingo/ and others, App\Support\Printables::OWN_WORDS) render this same view with
     their own words file as $words: they open in "My own words" with the theme's 'start' list in the box, show the theme's
     lists first, its h1, lead and guide. D433: the page in the tool pages' new look ("quiet bench, loud paper"). --}}
@php
    $lists = (require resource_path('printables/bingo-card-generator.php'))['lists'];
    $themes = \App\Support\Printables::BINGO_THEMES;
    $theme = in_array($slug, $themes, true) ? $words : null;
    if ($theme) {
        // the theme's own lists, then the generator's lists it names ('first'), then the rest; its start list leads
        $lists = ($theme['lists'] ?? []) + array_intersect_key($lists, array_flip($theme['first'] ?? [])) + $lists;
        $lists = [$theme['start'] => $lists[$theme['start']]] + $lists;
        $start = $lists[$theme['start']];
        $startTitle = $start[2] ?? ucwords($start[0]).' Bingo';
    }
    $listTitle = fn ($k, $list) => $list[2] ?? (in_array($k, ['preprimer', 'primer'], true) ? 'Sight Word Bingo' : ucwords($list[0]).' Bingo');
    $mode = $theme ? 'words' : 'classic';
    $count = $theme['count'] ?? 12;
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => $slug])
    <article class="tl-page" data-tool="bingo" lang="en"
        @if ($theme) data-bg-theme="{{ $slug }}" data-bg-start="{{ $theme['start'] }}" data-bg-cards="{{ $count }}" @endif>
        <x-side-ad :wide="true" />
        @include('printables.partials.head', $theme
            ? ['h1' => $theme['h1'], 'lead' => $theme['lead'], 'facts' => [['1–100', 'cards, all different'], ['1, 2 or 4', 'to a page'], ['Free', 'nothing is sent to us']]]
            : ['h1' => 'Bingo Card Generator', 'h1More' => 'Free Printable Bingo Cards',
                'lead' => 'Numbers 1–75 or your own words for a baby shower, classroom or party: every card different, with a caller\'s sheet.',
                'facts' => [['1–100', 'cards, all different'], ['75 numbers', 'or your own words'], ['Free', 'nothing is sent to us']]])

        <x-tool.bench>
            <x-slot:desk>
                <x-tool.mat label="Preview of your bingo cards">
                    <div class="tl-behind tl-paper bc-w bc-behind" data-bg-behind aria-hidden="true"></div>
                    {{-- the space is kept before the script draws the card (no layout shift) --}}
                    <div class="tl-front tl-paper bc-w bc-front" data-bg-front style="aspect-ratio: 0.8"></div>
                    <x-slot:sheet>
                        <div class="tl-sheet is-land" data-bg-sheet aria-hidden="true"></div>
                        <div>
                            <p class="tl-count" data-bg-count-line aria-live="polite">{{ $count }} cards, all different</p>
                            <p class="tl-count-sub" data-bg-count-sub></p>
                        </div>
                    </x-slot:sheet>
                </x-tool.mat>
                <x-tool.print-bar>
                    <x-slot:mini><b data-bg-mini>{{ $count }} cards</b><span data-bg-mini-sub></span></x-slot:mini>
                    <x-tool.print-button data-bg-print><span data-bg-print-label>Print {{ $count }} cards</span></x-tool.print-button>
                    <button type="button" class="tl-textbtn" data-bg-print-caller>Print the caller's sheet only</button>
                    <x-slot:note>To keep a PDF, choose “Save as PDF” as the printer. Set the scale to 100% and turn off headers and footers.</x-slot:note>
                </x-tool.print-bar>
            </x-slot:desk>

            <noscript><p class="font-bold text-red">The cards are made in your browser: please turn on JavaScript.</p></noscript>

            <x-tool.section n="1" title="What goes on the cards">
                <x-tool.segmented name="bg-mode" label="Squares" :options="['classic' => 'Numbers 1–75', 'words' => 'My own words']" :value="$mode" />

                <div data-bg-words @unless ($theme) hidden @endunless class="bc-words">
                    <x-tool.field for="bg-lists" label="Start from a list" hint="Then change the words in the box as you like.">
                        <div class="flex flex-wrap items-center gap-x-5 gap-y-1">
                            <select id="bg-lists" data-bg-lists aria-describedby="bg-lists-hint" class="tl-input min-w-0 flex-1 basis-56">
                                @foreach ($lists as $k => $list)
                                    <option value="{{ $k }}" data-bg-list="{{ $k }}" data-title="{{ $listTitle($k, $list) }}" data-words="{{ implode('|', $list[1]) }}">{{ $list[0] }} ({{ count($list[1]) }})</option>
                                @endforeach
                            </select>
                            <button type="button" class="tl-textbtn" data-bg-use>Use this list</button>
                        </div>
                    </x-tool.field>
                    <x-tool.field for="bg-in" label="Your words" optional="(one per line)">
                        <textarea id="bg-in" data-bg-in rows="7" maxlength="12000" spellcheck="true" aria-describedby="bg-in-count" placeholder="One word or short phrase on each line" class="tl-input bc-text">{{ $theme ? implode("\n", $start[1]) : '' }}</textarea>
                        <p id="bg-in-count" data-bg-count class="tl-hint" aria-live="polite"></p>
                        <p data-bg-msg class="tl-hint font-bold text-red" role="status"></p>
                        <p data-bg-long class="tl-hint" aria-live="polite"></p>
                    </x-tool.field>
                    <x-tool.segmented name="bg-size" label="Card size" :options="[5 => '5 × 5', 4 => '4 × 4', 3 => '3 × 3']" :value="5" hint="5 × 5 needs 24 words with the FREE square, 4 × 4 needs 16, 3 × 3 needs 8." />
                </div>

                <x-tool.field for="bg-title" label="Title on each card" optional="(optional)" hint="Left empty, the cards say “Bingo”.">
                    <input id="bg-title" data-bg-title type="text" maxlength="40" autocomplete="off" placeholder="Printed at the top of every card" aria-describedby="bg-title-hint" @if ($theme) value="{{ $startTitle }}" @endif class="tl-input">
                </x-tool.field>
            </x-tool.section>

            <x-tool.section n="2" title="How many">
                <div class="tl-row2">
                    <x-tool.stepper id="bg-count" label="Number of cards" :min="1" :max="100" :step="10" :value="$count" less="Ten fewer" more="Ten more" data-bg-count-in />
                    <x-tool.field for="bg-seed" label="Set number">
                        <div class="flex items-center gap-4">
                            <input id="bg-seed" data-bg-seed type="text" inputmode="numeric" maxlength="6" autocomplete="off" aria-describedby="bg-seed-hint" class="tl-input tl-num min-w-0 flex-1">
                            <button type="button" class="tl-textbtn" data-bg-new aria-label="New set of cards">New set</button>
                        </div>
                    </x-tool.field>
                </div>
                <p class="tl-hint -mt-2" id="bg-seed-hint">It is printed on every card. The same set number with the same words prints the same cards again.</p>
            </x-tool.section>

            <x-tool.section n="3" title="Look and paper">
                <x-tool.picker name="bg-style" label="Design">
                    @foreach (['color' => 'Color', 'ink' => 'Ink saver'] as $k => $l)
                        <x-tool.pick :value="$k" :label="$l" :checked="$k === 'color'"><div class="bc-w" data-bg-thumb="{{ $k }}" style="aspect-ratio: 0.8"></div></x-tool.pick>
                    @endforeach
                </x-tool.picker>
                <div class="tl-row2 tl-keep">
                    <x-tool.segmented name="bg-per" label="Cards per page" :options="[1 => '1', 2 => '2', 4 => '4']" :value="2" />
                    <x-tool.segmented name="bg-paper" label="Paper" :options="['letter' => 'Letter', 'a4' => 'A4']" value="letter" />
                </div>
                <p class="tl-hint -mt-2 mb-2">2 to a page prints sideways, one card on each half. 1 to a page gives big squares for young children.</p>
                <div>
                    {{-- large print: one card to a page, bigger and bolder; the caller's sheet too (bingo-page.js) --}}
                    <x-tool.switch id="bg-large" label="Large print" hint="Bigger, bolder words and numbers, one card to a page. Easier to read for seniors and players with low vision." data-bg-large>
                        <p data-bg-large-note class="tl-hint" hidden>Large print always prints 1 card to a page. For the biggest words, choose a 3 × 3 or 4 × 4 card.</p>
                    </x-tool.switch>
                    <x-tool.switch id="bg-free" label="FREE square in the middle" hint="The center square counts for every player." data-bg-free :checked="true">
                        <p data-bg-free-note class="tl-hint" hidden>A 4 × 4 card has no middle square, so it has no FREE square.</p>
                    </x-tool.switch>
                    <x-tool.switch id="bg-caller" label="Caller's sheet after the cards" hint="Every number or word with a box to tick, in slips you can cut apart." data-bg-caller :checked="true" />
                </div>
                <x-tool.privacy>Your words stay in this browser for your next visit. Nothing is sent to us.</x-tool.privacy>
                <x-tool.more-actions>
                    <button type="button" class="tl-textbtn" data-bg-print-caller>Print the caller's sheet only</button>
                </x-tool.more-actions>
            </x-tool.section>
        </x-tool.bench>

        {{-- The caller on screen (bingo-page.js): the list above, shuffled once, one word at a time, for a TV or projector.
             Under the print controls and before the reading part, so no ad stands beside its buttons. Nothing is sent anywhere. --}}
        <section class="bc-caller print:hidden" aria-labelledby="bg-call-h">
            <h2 class="tl-h2" id="bg-call-h">Call the game</h2>
            <p class="bc-caller-lede">No slips to cut: this page calls the {{ $theme ? 'words' : 'numbers or words' }} above in a mixed-up order, one at a time. Press “Full screen” to show it on a TV or projector.</p>
            <div class="bc-call-stage" data-bg-call-stage>
                <p class="bc-call-count"><span class="sr-only">Called: </span><b data-bg-call-count>0 of 0</b></p>
                <p class="bc-call-now" data-bg-call-now aria-live="polite" aria-atomic="true"></p>
                <p class="bc-call-hint" data-bg-call-hint></p>
                <div class="bc-call-btns">
                    <button type="button" class="bc-call-next" data-bg-call-next>{{ $theme ? 'Next word' : 'Next number' }}</button>
                    <button type="button" class="tl-textbtn" data-bg-call-reset>Start over</button>
                    <button type="button" class="tl-textbtn" data-bg-call-full aria-pressed="false">Full screen</button>
                </div>
                <p class="bc-call-note" data-bg-call-note role="status"></p>
                <div class="bc-call-called" data-bg-call-called hidden>
                    <h3 id="bg-call-list-h">Already called</h3>
                    <ul data-bg-call-list aria-labelledby="bg-call-list-h"></ul>
                </div>
            </div>
            <p class="tl-hint bc-caller-foot">In full screen, the space bar or the right arrow key calls the next one. The game stays in this browser, so it is still here if the page reloads. Nothing is sent to us.</p>
        </section>

        {{-- D432: the ready-made themes, so readers of any bingo page find them. D457: with 71 themes, the tiles are the ones
             nearest this page (its own group, or the most used on the generator); every theme is then a link, by group. --}}
        @php
            $PL = \App\Support\Printables::LIST;
            $near = $theme
                ? collect($themes)->filter(fn ($t) => $t !== $slug && $PL[$t]['group'] === $PL[$slug]['group'])->take(8)
                : collect(['bridal-shower-bingo', 'baby-shower-bingo', 'christmas-bingo', 'classroom-bingo', 'human-bingo', 'music-bingo', 'birthday-bingo', 'senior-bingo'])->intersect($themes);
            $byGroup = collect($themes)->reject(fn ($t) => $t === $slug)->groupBy(fn ($t) => in_array($PL[$t]['group'], ['Bingo and word games', 'Events', 'School'], true) ? 'Popular' : $PL[$t]['group']);
        @endphp
        <nav aria-labelledby="bg-themes" class="bc-themes print:hidden">
            <x-tool.related :heading="$theme ? 'More bingo themes' : 'Ready-made themes'" heading-id="bg-themes"
                :items="$near->map(fn ($t) => ['slug' => $t, 'href' => \App\Support\Printables::url($t), 'name' => $PL[$t]['name'], 'what' => $PL[$t]['what']])
                    ->when($theme, fn ($c) => $c->push(['slug' => 'bingo-card-generator', 'href' => \App\Support\Printables::url('bingo-card-generator'), 'name' => 'Any words or numbers 1–75', 'what' => 'The bingo card generator: classic number bingo, or any word list of your own.']))->values()->all()" />
            <h3 class="tl-h3 mt-6">All bingo themes</h3>
            @foreach ($byGroup as $g => $ts)
                <p class="tl-hint mt-3 font-bold">{{ $g }}</p>
                <ul class="tl-jump" data-all-themes>@foreach ($ts as $t)<li><a href="{{ \App\Support\Printables::url($t) }}">{{ $PL[$t]['short'] }}</a></li>@endforeach</ul>
            @endforeach
        </nav>

        @if ($theme)
            @include('printables.partials.more-for', ['mfKind' => 'bingo', 'mfSlug' => $slug])
        @endif

        @include('printables.partials.guide', ['h1' => $theme['h1'] ?? 'Bingo Card Generator'])

        @if ($theme)
            @foreach ($theme['guide'] as [$heading, $paras, $items])
                <h2 class="tl-h2">{{ $heading }}</h2>
                <div class="tl-prose">
                    @foreach ($paras as $para)<p>{{ $para }}</p>@endforeach
                    @if ($items)
                        <ul>@foreach ($items as [$b, $text])<li><b>{{ $b }}:</b> {{ $text }}</li>@endforeach</ul>
                    @endif
                </div>
            @endforeach
        @else
            <h2 class="tl-h2">The numbers on a classic bingo card</h2>
            <div class="tl-prose">
                <p>American bingo halls and home sets use 75 balls. Each column of the card draws its five numbers from its own range, so a caller says the letter with the number ("B 7", "O 68") and players know where to look.</p>
            </div>
            <div class="bc-table">
                <table>
                    <thead><tr><th scope="col">Column</th><th scope="col">Numbers</th><th scope="col">On each card</th></tr></thead>
                    <tbody>
                        @foreach ([['B', 1, 15], ['I', 16, 30], ['N', 31, 45], ['G', 46, 60], ['O', 61, 75]] as [$l, $a, $b])
                            <tr><td><b>{{ $l }}</b></td><td class="tl-num">{{ $a }}–{{ $b }}</td><td>{{ $l === 'N' ? '4 numbers and the FREE space' : '5 numbers' }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="tl-prose">
                <h3 class="tl-h3">Ways to win</h3>
                <ul>
                    <li><b>A line:</b> five in a row across, down or corner to corner. The FREE space counts.</li>
                    <li><b>Four corners:</b> the four corner squares.</li>
                    <li><b>Blackout</b> (or cover-all): every square on the card. It takes the longest, so it suits a last game or a big prize.</li>
                </ul>
                <p>Agree on the pattern before you start. For a classroom or a baby shower, a line is quick and keeps everyone playing.</p>
            </div>
        @endif

        @include('printables.partials.faq')
    </article>
</x-layouts.app>
