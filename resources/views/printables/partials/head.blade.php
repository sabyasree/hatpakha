{{-- D393/D433: an English printable's top: where it sits, its name at the tool scale, what it does. Optional: $h1More (the
     second half of a long h1, shown as a sub-line), $facts ([['1–1,000', 'tickets, numbered'], ...], wide screens). --}}
<x-tool.head :crumbs="$crumbs" :h1="$h1 ?? $tool['name']" :h1-more="$h1More ?? null" :lead="$lead ?? $tool['what']" :facts="$facts ?? []" />
