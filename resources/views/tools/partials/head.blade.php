{{-- D376/D433: a tool page's top: where it sits, its name at the tool scale, what it does in one line (and in English), and,
     optionally, $h1More and $facts as on the English pages. $crumbs may be given (a purpose page of the letters tool). --}}
<x-tool.head crumb-label="ব্রেডক্রাম্ব" :crumbs="$crumbs ?? [['হাতপাখা', \App\Support\Url::to('/')], ['বাংলা টুলস', \App\Support\Tools::url()], [$tool['short'], \App\Support\Tools::url($slug)]]"
    :h1="$h1 ?? $tool['name']" :h1-more="$h1More ?? null" :lead="$lead ?? $tool['what']" :lead-en="$leadEn ?? null" :facts="$facts ?? []" />
