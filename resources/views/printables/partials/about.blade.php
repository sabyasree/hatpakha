{{-- D393/D433: who makes these pages, in a line, for readers who have never heard of a Bengali magazine. D469: above it,
     the page asks for the small e-mail card of the printables list, shown only after a print or a download (not where
     the page has its own pack block: plNoJoin). --}}
@if (! ($plNoJoin ?? false))@include('printables.partials.join')@endif
<p class="tl-about">These free tools are made by <b>Hatpakha</b>, an online literary magazine published since 2012 (ISSN 2321-3035). What you type into a tool or upload stays in your browser; nothing of it is sent to us.
    <a href="{{ \App\Support\Url::to('/tagore/gitanjali') }}">Read Tagore's Gitanjali in English →</a></p>
