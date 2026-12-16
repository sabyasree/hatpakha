{{-- D435: links to the genre pages that have something to read (App\Support\Genres::links). $heading; $class (optional). --}}
@php $genreLinks = \App\Support\Genres::links(); @endphp
@if ($genreLinks)
    <nav class="{{ $class ?? 'mt-5' }}" aria-label="{{ $heading }}" data-genre-chips>
        <p class="text-sm font-bold text-ink2">{{ $heading }}</p>
        <div class="mt-2 flex flex-wrap gap-2">
            @foreach ($genreLinks as $gSlug => $gName)
                <a href="{{ \App\Support\Genres::url($gSlug) }}" class="inline-flex min-h-11 items-center rounded-full border-2 border-navy bg-white px-4 font-bold hover:bg-peach-light">{{ $gName }}</a>
            @endforeach
        </div>
    </nav>
@endif
