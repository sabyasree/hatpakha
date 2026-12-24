{{-- D480: a printable page asks for the box shown before a print or download (printables.partials.gate). The layout
     draws it once, after the page's content. $plLang: 'bn' on a Bengali page; otherwise the page's own language. --}}
@php
    request()->attributes->set('hp.pl-gate', $plLang ?? (app()->getLocale() === 'en' ? 'en' : 'bn'));
@endphp
