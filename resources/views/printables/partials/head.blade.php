{{-- D393: an English printable's top: where it sits, its name, and what it does --}}
<nav aria-label="Breadcrumb" class="text-sm text-ink2">
    @foreach ($crumbs as [$name, $href])
        @if ($loop->last)<span aria-current="page">{{ $name }}</span>
        @else<a href="{{ $href }}" class="inline-flex min-h-11 items-center underline hover:text-navy">{{ $name }}</a> <span aria-hidden="true">›</span>@endif
    @endforeach
</nav>
<h1 class="mt-1 font-display text-3xl font-extrabold leading-tight sm:text-5xl">{{ $h1 ?? $tool['name'] }}</h1>
<p class="mt-2 max-w-[70ch] text-lg text-ink2">{{ $lead ?? $tool['what'] }}</p>
