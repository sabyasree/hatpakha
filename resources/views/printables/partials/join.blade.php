{{-- D469: a printable page asks for the small e-mail card of the printables list (printables.partials.join-card). The
     layout draws it after the page's content, outside the tool's <article>. $plLang: 'bn' on a Bengali page; otherwise
     the page's own language. --}}
@php
    request()->attributes->set('hp.pl-join', $plLang ?? (app()->getLocale() === 'en' ? 'en' : 'bn'));
@endphp
