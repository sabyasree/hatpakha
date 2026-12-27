{{-- D522: the magazine's address on paper. Hidden on the screen, one quiet line at the end of what is printed
     (.hp-print-credit in resources/css/app.css). The site layout ends every page with it; a print view of its own
     includes it where its sheet has no address. PrintLabelTest checks every print output for the address. --}}
<p {{ $attributes->class('hp-print-credit') }} data-print-credit aria-hidden="true" lang="en">hatpakha.com</p>
