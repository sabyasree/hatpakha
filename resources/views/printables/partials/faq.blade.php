{{-- D393/D433: one more ad (between the guide and the questions), the questions people ask (the same words feed the page's
     FAQPage data), the other printables with a picture of each, and who makes them. --}}
<x-tool.ad spot="tool_faq" />

<x-tool.faq :faq="$faq ?? []" heading="Questions and answers" />

<x-tool.related heading="More free printables" :all="\App\Support\Printables::url()" all-label="See all free printables →"
    :items="collect(array_slice(\App\Support\Printables::others($slug), 0, 4, true))->map(fn ($t, $s) => ['slug' => $s, 'href' => \App\Support\Printables::link($s), 'name' => $t['name'], 'what' => $t['what']])->values()->all()" />
<x-tool.season :skip="$slug ?? null" />
{{-- D487: "More for you": learning Bengali, the book puzzle, the English writing, the Bengali twin where there is one --}}
@include('partials.cross-links', ['xl' => \App\Support\CrossLinks::forEnglish('printable', $slug ?? null)])
@include('printables.partials.about')
