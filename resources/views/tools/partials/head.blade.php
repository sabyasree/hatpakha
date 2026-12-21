{{-- D376/D433: a tool page's top: the Bengali tools' own menu strip (as the English printables have), where it sits, its name
     at the tool scale, what it does in one line (and in English), and optionally $h1More. $crumbs may be given (a purpose
     page of the letters tool). A page's $facts are no longer shown (UX review: the same chips on every page read as a template). --}}
@include('tools.partials.bar', ['here' => $slug ?? null])
{{-- D455: another page of the same tool (App\Support\ToolPage) brings its own heading and lead; they win over the view's --}}
<x-tool.head :crumb-label="($variant['lang'] ?? 'bn') === 'en' ? 'Breadcrumb' : 'ব্রেডক্রাম্ব'" :crumbs="$crumbs ?? [['হাতপাখা', \App\Support\Url::to('/')], ['বাংলা টুলস', \App\Support\Tools::url()], [$tool['short'], \App\Support\Tools::url($slug)]]"
    :h1="$variant['h1'] ?? $h1 ?? $tool['name']" :h1-more="isset($variant['h1']) ? null : ($h1More ?? null)" :lead="$variant['lead'] ?? $lead ?? $tool['what']" :lead-en="isset($variant['lead']) ? null : ($leadEn ?? null)" />
