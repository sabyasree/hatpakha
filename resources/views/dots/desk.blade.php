{{-- The desk of the three pages of App\Support\DotsAndDays: the sheet on the mat with the arrows that move through the
     pages, and the print bar; the page puts it in the bench's desk slot. The page script fills the rest (dots-page.js). Needs $p. --}}
<x-tool.mat :label="$p['preview']">
    <div class="pk-desk">
        <div class="pk-stack" data-dt-box style="aspect-ratio: 192 / 254; --pk-ar: .756">
            <div class="tl-front tl-paper pk-sheet" data-dt-preview></div>
        </div>
        <div class="pk-aside">
            <p class="tl-count" data-dt-info aria-live="polite">{{ $p['title'] }}</p>
            <p class="tl-count-sub" data-dt-info-sub></p>
        </div>
    </div>
    <div class="pk-nav">
        <button type="button" data-dt-step="-1" aria-label="Show the page before"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
        <p data-dt-where aria-live="polite"></p>
        <button type="button" data-dt-step="1" aria-label="Show the next page"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
    </div>
</x-tool.mat>
<x-tool.print-bar>
    <x-slot:mini><b data-dt-mini-b>{{ $p['title'] }}</b><span data-dt-mini-sub></span></x-slot:mini>
    <x-tool.print-button data-dt-print><span data-dt-print-label>{{ $p['print'] }}</span></x-tool.print-button>
    <x-slot:status><span data-dt-msg></span></x-slot:status>
    <x-slot:note>To keep a PDF, choose “Save as PDF” as the printer. Turn off the browser's own headers and footers for a clean page.</x-slot:note>
</x-tool.print-bar>
