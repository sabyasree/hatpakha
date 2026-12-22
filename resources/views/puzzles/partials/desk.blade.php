{{-- The puzzle pages' desk (mazes, color by number, word scramble): the sheet on the mat with the arrows that move through
 the pages, and the print bar; the page puts it in the bench's desk slot. Needs $label (what the preview is), $print (the button's first words), and, for the pages
 with something random, $new (the words of the "make again" button). The page script fills the rest (puzzle-page.js). --}}
<x-tool.mat :label="$label">
    <div class="pk-desk">
        <div class="pk-stack" data-pz-box style="aspect-ratio: 192 / 254; --pk-ar: .756">
            <div class="tl-front tl-paper pk-sheet" data-pz-preview></div>
        </div>
        <div class="pk-aside">
            <p class="tl-count" data-pz-info aria-live="polite">{{ $tool['short'] }}</p>
            <p class="tl-count-sub" data-pz-info-sub></p>
        </div>
    </div>
    <div class="pk-nav">
        <button type="button" data-pz-step="-1" aria-label="Show the page before"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
        <p data-pz-where aria-live="polite"></p>
        <button type="button" data-pz-step="1" aria-label="Show the next page"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
    </div>
</x-tool.mat>
<x-tool.print-bar>
    <x-slot:mini><b data-pz-mini-b>{{ $tool['short'] }}</b><span data-pz-mini-sub></span></x-slot:mini>
    <x-tool.print-button data-pz-print><span data-pz-print-label>{{ $print }}</span></x-tool.print-button>
    @isset($new)<button type="button" class="tl-textbtn" data-pz-new>{{ $new }}</button>@endisset
    <x-slot:status><span data-pz-msg></span></x-slot:status>
    <x-slot:note>To keep a PDF, choose “Save as PDF” as the printer. Turn off the browser's own headers and footers for a clean page.</x-slot:note>
</x-tool.print-bar>
