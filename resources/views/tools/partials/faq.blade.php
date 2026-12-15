{{-- D376/D433: one more ad (between the guide and the questions), the questions people ask (the same words feed the page's
     FAQPage data), and the other tools with a picture of each. --}}
<x-tool.ad spot="tool_faq" />

<x-tool.faq :faq="$faq ?? []" heading="সাধারণ প্রশ্ন" id="prosno" />

<x-tool.related heading="আরও বাংলা টুল" :all="\App\Support\Tools::url()" all-label="সব বাংলা টুল দেখুন →"
    :items="collect(array_slice(\App\Support\Tools::others($slug), 0, 4, true))->map(fn ($t, $s) => ['slug' => $s, 'href' => \App\Support\Tools::url($s), 'name' => $t['name'], 'what' => $t['what']])->values()->all()" />
