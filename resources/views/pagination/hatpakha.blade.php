{{-- Page links (mobile UX review): big pills, "পাতা ২ / ১৮"; with ['en' => true] in English ("Page 2 / 18"). --}}
{{-- D485: the page links keep the trailing slash (docs/SEO.md §1). Laravel's paginator drops it from the address it
     starts from ("/category/english?page=2", a redirect), so the path is set again here, for every list that uses this view. --}}
@php $paginator->setPath(\App\Support\Url::to(parse_url($paginator->path(), PHP_URL_PATH) ?: '/')); @endphp
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ ($en ?? false) ? 'Pages' : 'পাতা' }}" class="flex flex-wrap items-center justify-between gap-3">
        @if ($paginator->onFirstPage())
            <span class="flex h-11 items-center rounded-full border-2 border-rule px-5 font-bold text-ink2 opacity-60" aria-disabled="true">{{ ($en ?? false) ? '← Previous' : '← আগের পাতা' }}</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="flex h-11 items-center rounded-full border-2 border-navy bg-white px-5 font-bold hover:bg-peach-light">{{ ($en ?? false) ? '← Previous' : '← আগের পাতা' }}</a>
        @endif
        <span class="text-sm font-bold text-ink2">@if ($en ?? false)Page {{ $paginator->currentPage() }}@if (method_exists($paginator, 'lastPage')) / {{ $paginator->lastPage() }}@endif @else পাতা {{ \App\Support\Bn::num((string) $paginator->currentPage()) }}@if (method_exists($paginator, 'lastPage')) / {{ \App\Support\Bn::num((string) $paginator->lastPage()) }}@endif@endif</span>
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="flex h-11 items-center rounded-full bg-navy px-5 font-bold text-white">{{ ($en ?? false) ? 'Next →' : 'পরের পাতা →' }}</a>
        @else
            <span class="flex h-11 items-center rounded-full border-2 border-rule px-5 font-bold text-ink2 opacity-60" aria-disabled="true">{{ ($en ?? false) ? 'Next →' : 'পরের পাতা →' }}</span>
        @endif
    </nav>
@endif
