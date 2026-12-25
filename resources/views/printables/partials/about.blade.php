{{-- D393/D433: who makes these pages, in a line, for readers who have never heard of a Bengali magazine. D469: above it,
     the page asks for the small e-mail card of the printables list, shown only after a print or a download (not where
     the page has its own pack block: plNoJoin). --}}
@if (! ($plNoJoin ?? false) && ! request()->attributes->get('hp.pl-pack'))@include('printables.partials.join')@endif   {{-- D471: a page with a full-pack block (pack-teaser) has that in place of the card --}}
{{-- D480: every printable page also asks for the box shown before a print or download (printables.partials.gate, drawn by the layout) --}}
@include('printables.partials.gate-ask')
{{-- D488: the line ends with the page that says who makes the printables and how they may be used (it ended with Gitanjali, which is in the footer's Hatpakha column) --}}
<p class="tl-about">These free tools are made by <b>Hatpakha</b>, an online literary magazine published since 2012 (ISSN 2321-3035). What you type into a tool or upload stays in your browser; nothing of it is sent to us.
    <a href="{{ \App\Support\KidsDoor::termsUrl() }}">About these printables and how you may use them →</a></p>
