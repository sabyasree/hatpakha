{{-- D469: the small card of the parents-and-teachers list on printable pages. Hidden until the visitor has printed or
     downloaded (resources/js/tools/printables-list.js shows it then); never a popup, never before the print, never on
     paper. After the form is sent the page comes back with the card open and the answer in it. English on English pages,
     Bengali on Bengali ones ($plLang). Drawn by the layout after the page's own content (a printable page asks for it
     with printables.partials.join), so the tool's <article> never holds a form: what is typed into a tool is not sent. --}}
@php
    $plLang = in_array($plLang ?? null, \App\Support\PrintablesList::LANGS, true) ? $plLang : 'en';
    $plBn = $plLang === 'bn';
    $plOpen = session('printables_list') || $errors->printables->any();
@endphp
<div class="pl-join-wrap">
<aside id="pl-join" class="pl-join" lang="{{ $plLang }}" data-pl-join data-pl-library="{{ \App\Support\PrintablesList::libraryUrl() }}" aria-labelledby="pl-join-h" @if (! $plOpen) hidden @endif>
    <div class="pl-join-say">
        <h2 id="pl-join-h">{{ $plBn ? 'নতুন ছাপার পাতা, ই-মেলে' : 'New free printables, by e-mail' }}</h2>
        <p>{{ \App\Support\PrintablesList::forAll($plLang) ? \App\Support\PrintablesList::FOR_ALL['p'] : ($plBn ? 'মাসে মোটামুটি দু’বার: নতুন লেখার পাতা, চার্ট আর রং করার ছবি। বিনামূল্যে।' : 'About twice a month: new worksheets, charts and coloring pages. Free.') }}</p>
    </div>
    <div class="pl-join-do">
        <div data-pl-have hidden>
            <a href="{{ \App\Support\PrintablesList::libraryUrl() }}" class="tl-all" data-pl-open>{{ $plBn ? 'আপনার ছাপার পাতার তালিকা →' : 'Open your printables library →' }}</a>
        </div>
        <div data-pl-ask>
            @if (session('printables_list'))<p class="pl-done" role="status">✓ {{ session('printables_list') }}</p>@endif
            @include('printables.partials.list-form', ['plKind' => 'card', 'plLang' => $plLang, 'plButton' => $plBn ? 'পাঠান' : 'Sign me up'])
        </div>
    </div>
</aside>
</div>
