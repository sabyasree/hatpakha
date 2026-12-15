{{-- D376/D433: a tool page's top: the Bengali tools' own menu strip (as the English printables have), where it sits, its name
     at the tool scale, what it does in one line (and in English), and optionally $h1More. $crumbs may be given (a purpose
     page of the letters tool). A page's $facts are no longer shown (UX review: the same chips on every page read as a template). --}}
@include('tools.partials.bar', ['here' => $slug ?? null])
<x-tool.head crumb-label="ব্রেডক্রাম্ব" :crumbs="$crumbs ?? [['হাতপাখা', \App\Support\Url::to('/')], ['বাংলা টুলস', \App\Support\Tools::url()], [$tool['short'], \App\Support\Tools::url($slug)]]"
    :h1="$h1 ?? $tool['name']" :h1-more="$h1More ?? null" :lead="$lead ?? $tool['what']" :lead-en="$leadEn ?? null" />
