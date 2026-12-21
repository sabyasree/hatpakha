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
    :items="collect(array_slice(\App\Support\Tools::others($slug), 0, 4, true))->map(fn ($t, $s) => ['slug' => $s, 'href' => \App\Support\Tools::url($s), 'name' => $t['name'], 'what' => $t['what']])->values()->all()" />
@endif
