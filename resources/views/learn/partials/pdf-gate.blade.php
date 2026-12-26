{{-- D491 (owner, 2026-12-25: the বাংলা শিখি PDFs "directly open the pdf, but not asking for email"): a page for parents
     and teachers that links to the saved PDFs asks for the same box as the printable pages (D480): a click on a PDF
     link is held, the box asks for an e-mail for the parents-and-teachers list, and the PDF opens once an
     address is given (D511: there is no "no thanks" any more) (resources/js/tools/printables-list.js, PDF_LINK). The links stay plain links: without JavaScript, for
     staff and programs, and when a PDF is opened by its own address, nothing is asked. Not on a page a child uses
     alone (the lessons, the map, the certificate). $plLang: 'bn' or 'en', the page's language. --}}
@include('printables.partials.gate-ask', ['plLang' => $plLang])
@vite('resources/js/learn-gate.js')
