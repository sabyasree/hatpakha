{{-- D376/D433: one more ad (between the guide and the questions), the questions people ask (the same words feed the page's
     FAQPage data), and the other tools with a picture of each. --}}
<x-tool.ad spot="tool_faq" />

@php($tpEn = ($variant['lang'] ?? 'bn') === 'en')
<x-tool.faq :faq="$faq ?? []" :heading="$tpEn ? 'Common questions' : 'সাধারণ প্রশ্ন'" id="prosno" />

@if ($tpEn)
<x-tool.related heading="More Bangla tools" :all="\App\Support\Tools::url()" all-label="All Bangla tools →"
    :items="collect(array_slice(\App\Support\Tools::others($slug), 0, 4, true))->map(fn ($t, $s) => ['slug' => $s, 'href' => \App\Support\ToolsEnglish::has($s) ? \App\Support\ToolsEnglish::url($s) : \App\Support\Tools::url($s), 'name' => ucfirst($t['en']), 'what' => $t['name']])->values()->all()" />
@else
<x-tool.related heading="আরও বাংলা টুল" :all="\App\Support\Tools::url()" all-label="সব বাংলা টুল দেখুন →"
    :items="collect(array_slice(\App\Support\Tools::others($slug), 0, 4, true))->map(fn ($t, $s) => ['slug' => $s, 'href' => \App\Support\Tools::url($s), 'name' => $t['name'], 'what' => $t['what']])->values()
        ->when($slug === 'bangla-handwriting-sheet', fn ($c) => $c->prepend(['slug' => 'bengali-alphabet', 'href' => \App\Support\TracingSheets::url(\App\Support\TracingSheets::BENGALI_BN), 'name' => 'বাংলা বর্ণমালা লেখার পাতা', 'what' => 'স্বরবর্ণ, ব্যঞ্জনবর্ণ, সংখ্যা: ফুটকি ধরে লেখা'])->take(4))->all()" />
@endif
{{-- D487: from a tool into the other doors (reading, learning, the children's pages); the English version of a tool gets the English box --}}
@include('partials.cross-links', ['xl' => $tpEn ? \App\Support\CrossLinks::forEnglish('tool', $slug ?? null) : \App\Support\CrossLinks::forTool($slug ?? '')])
{{-- D469: the Bengali tools that end in a printed sheet get the small e-mail card of the printables list (shown after a print or download) --}}
@if (! $tpEn && in_array($slug ?? '', ['bangla-handwriting-sheet', 'bangla-calendar-pdf', 'bangla-invitation-card', 'bangla-application-letter'], true))
    {{-- D485: these four are for everyone: the box does not speak of parents, teachers or children's pages --}}
    @php(request()->attributes->set('hp.pl-for', 'all'))
    @include('printables.partials.join', ['plLang' => 'bn'])
    @include('printables.partials.gate-ask', ['plLang' => 'bn'])   {{-- D480 (owner, 2026-12-24: "add the popup on the Bengali tools too"): the box before a print or download --}}
@endif
