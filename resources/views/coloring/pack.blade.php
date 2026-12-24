{{-- D469: a whole category of coloring pages for a subscriber of the printables list (/coloring-pages/animals/all/?k=…).
     Every picture is a sheet of its own ([data-cl-sheet]); the print rules in resources/css/tools/coloring.css send the
     sheets alone, one picture to a page. "Download all" makes a ZIP of full-page PNG files here in the browser
     (resources/js/tools/coloring-pack-page.js). Never indexed, never kept by a shared cache; no ads on this page. --}}
@php
    $C = \App\Support\ColoringPages::class;
    $n = $pics->count();
@endphp
<x-layouts.app :seo="$seo">
    @vite(['resources/css/tools/coloring.css', 'resources/js/tools.js'])
    @include('printables.partials.bar', ['slug' => $C::HUB])
    <article class="tl-page cl-page" lang="en" data-tool="coloring-pack" data-pl-token="{{ $token }}" data-pl-zip="{{ $category }}-coloring-pages.zip">
        <x-tool.head :crumbs="$crumbs" :h1="$c['title']" h1-more="The full pack"
            :lead="'All '.$n.' '.\Illuminate\Support\Str::plural('picture', $n).' on one page. Print them in one go, one picture to a sheet, or download them together.'" />

        <div class="cl-pack-bar">
            <x-tool.print-button data-cl-print-all>Print all ({{ $n }} {{ \Illuminate\Support\Str::plural('sheet', $n) }})</x-tool.print-button>
            <button type="button" class="cl-pack-zip" data-cl-zip>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg>
                <span>Download all (ZIP)</span>
            </button>
            <p class="cl-pack-msg" role="status" data-cl-pack-msg></p>
        </div>
        <p class="cl-pack-tip">In the print window choose black and white, and "Fit to page" if your printer cuts the edges. To print only some, give the page numbers there: picture 1 is page 1.</p>

        <ol class="cl-pack-grid" data-cl-pack>
            @foreach ($pics as $p)
                <li>
                    <figure class="cl-pack-sheet" data-cl-sheet>
                        <img src="{{ $p->isArt() ? $p->png() : $p->webp(900) }}" @if (! $p->isArt()) data-cl-full="{{ $p->png() }}" @endif alt="{{ $p->alt() }}" width="850" height="1100" decoding="async"
                            data-cl-file="{{ $p->png() }}" data-cl-name="{{ sprintf('%02d', $loop->iteration) }}-{{ $p->slug }}" data-cl-art="{{ $p->isArt() ? '1' : '' }}">
                        @if ($p->isArt())<span class="cl-foot" aria-hidden="true">hatpakha.com</span>@endif
                    </figure>
                    <a href="{{ $p->url() }}" class="cl-pack-name">{{ $loop->iteration }}. {{ $p->name() }}</a>
                </li>
            @endforeach
        </ol>

        <h2 class="tl-h2" id="more">More packs</h2>
        <p class="tl-steps-p cl-idea">{{ ($bought ?? false) ? 'Your bundles page lists every set you bought. The link in your e-mail opens it any time.' : 'Your printables library lists every coloring pack, and it grows as new pictures are drawn. The link in your e-mail opens it any time.' }}</p>
        <p class="cl-back"><a href="{{ $library }}" class="tl-all">{{ ($bought ?? false) ? 'Back to your bundles →' : 'Open your printables library →' }}</a> <a href="{{ $C::url($category) }}" class="tl-all">Back to {{ $c['title'] }} →</a></p>
    </article>
</x-layouts.app>
