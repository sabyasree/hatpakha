{{-- D471: a puzzle pack for a subscriber of the printables list: every dot-to-dot picture with the finished pictures
     (/printables/pack/dot-to-dot-printables/), mazes of three sizes with their solutions (…/printable-mazes/), every
     color-by-number picture (…/color-by-number/). Drawn in the browser by the page's own script in pack mode
     (resources/js/tools/dots-page.js, puzzle-page.js) from the JSON block, which holds nothing from a reader, and
     printed in one go, one sheet to a page (sheet-fit). Only the paper is chosen here. (The Print button carries both
     scripts' marks: a component tag cannot take a made-up attribute name.) Needs $pre ('dt' | 'pz'), $tool,
     $mode, $script, $random. Never indexed, never kept by a shared cache; no ads on this page. --}}
@php
    $crumbs = [['Hatpakha', \App\Support\Url::to('/')], [$pack['name'], $pack['page']], ['Full pack', \App\Support\PrintablesList::packUrl($pack['id'])]];
    $note = 'To keep the whole pack as one PDF file, choose “Save as PDF” as the printer. To print only some sheets, give the page numbers there.';
@endphp
<x-layouts.app :seo="$seo">
    @vite('resources/js/tools.js')
    @include('printables.partials.bar', ['slug' => null])
    <article class="tl-page pl-sheets" data-tool="{{ $tool }}" @if ($pre === 'dt') data-dots="{{ $mode }}" @else data-pz="{{ $mode }}" @endif lang="en"
        data-pl-token="{{ $token }}" data-pl-sheets="{{ $pack['count'] }}" data-pl-keys="{{ $pack['keys'] }}">
        <x-tool.head :crumbs="$crumbs" :h1="$pack['name']" h1-more="The full pack" :lead="$pack['what'].' Press Print once for the whole pack, one sheet to a page.'" />
        <script type="application/json" data-{{ $pre }}-data>@json($script, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP)</script>

        <x-tool.bench id="tool">
            <x-slot:desk>
                <x-tool.mat label="Preview of the pack">
                    <div class="pk-desk">
                        <div class="pk-stack" data-{{ $pre }}-box style="aspect-ratio: 192 / 254; --pk-ar: .756">
                            <div class="tl-front tl-paper pk-sheet" data-{{ $pre }}-preview></div>
                        </div>
                        <div class="pk-aside">
                            <p class="tl-count" data-{{ $pre }}-info aria-live="polite">{{ $pack['name'] }}</p>
                            <p class="tl-count-sub" data-{{ $pre }}-info-sub></p>
                        </div>
                    </div>
                    <div class="pk-nav">
                        <button type="button" data-{{ $pre }}-step="-1" aria-label="Show the page before"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
                        <p data-{{ $pre }}-where aria-live="polite"></p>
                        <button type="button" data-{{ $pre }}-step="1" aria-label="Show the next page"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
                    </div>
                </x-tool.mat>
                <x-tool.print-bar>
                    <x-slot:mini><b data-{{ $pre }}-mini-b>{{ $pack['name'] }}</b><span data-{{ $pre }}-mini-sub></span></x-slot:mini>
                    <x-tool.print-button data-dt-print data-pz-print><span data-{{ $pre }}-print-label>Print all</span></x-tool.print-button>
                    @if ($random)<button type="button" class="tl-textbtn" data-{{ $pre }}-new>New mazes</button>@endif
                    <x-slot:status><span data-{{ $pre }}-msg></span></x-slot:status>
                    <x-slot:note>{{ $note }}</x-slot:note>
                </x-tool.print-bar>
            </x-slot:desk>

            <noscript><p class="font-bold text-red">The sheets are drawn in your browser: please turn on JavaScript.</p></noscript>

            <x-tool.section n="1" title="Paper">
                <x-tool.segmented name="{{ $pre }}-paper" label="Paper" :options="['letter' => 'Letter', 'a4' => 'A4']" value="letter" hint="Letter for the USA and Canada, A4 for India and most other countries." />
                <p class="tl-hint">{{ $note }}</p>
                @if ($random)
                    <p class="tl-hint">The mazes stay the same all day, so a second print matches the first. Tomorrow's pack is new; “New mazes” makes another one now.</p>
                    <x-tool.more-actions>
                        <button type="button" class="tl-textbtn" data-{{ $pre }}-new>New mazes</button>
                    </x-tool.more-actions>
                @endif
            </x-tool.section>
        </x-tool.bench>

        <div class="tl-after print:hidden">
            <h2 class="tl-h2" id="more">More packs</h2>
            <p class="tl-lede">{{ ($bought ?? false) ? 'Your bundles page lists every set you bought. The link in your e-mail opens it any time.' : 'Your printables library lists every pack. The link in your e-mail opens it any time.' }}</p>
            <p class="pl-back"><a href="{{ $library }}" class="tl-all">{{ ($bought ?? false) ? 'Back to your bundles →' : 'Open your printables library →' }}</a> <a href="{{ $pack['page'] }}" class="tl-all">Pick single sheets on the {{ $pack['name'] }} page →</a></p>
        </div>
    </article>
</x-layouts.app>
